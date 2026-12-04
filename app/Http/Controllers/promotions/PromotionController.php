<?php

namespace App\Http\Controllers\promotions;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Models\PromotionRun;
use App\Services\promotions\PromotionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Year-end promotion: plan the class moves, review each student, run once,
 * and undo the latest run if needed. The school always comes from the
 * signed-in user, never from the URL.
 */
class PromotionController extends Controller
{
  public function __construct(private PromotionService $service)
  {
  }

  /** Step 1: the plan (class → next class), plus past runs. */
  public function index(): View
  {
    $schoolId = $this->schoolId();
    $window = $this->service->window($schoolId);
    $classes = $this->service->classes($schoolId);
    $plan = $this->service->suggestedPlan($schoolId, $classes);

    $counts = $this->service->students($schoolId, $classes->pluck('id')->all())->countBy('class_id');
    $done = $window['to_year'] ? $this->service->alreadyMoved($schoolId, $window['to_year']) : collect();
    $doneByClass = $done->isEmpty() ? collect() : Promotion::withoutGlobalScopes()
      ->where('school_id', $schoolId)->where('academic_year', $window['to_year'])
      ->selectRaw('from_class_id, count(*) as n')->groupBy('from_class_id')->pluck('n', 'from_class_id');

    $runs = PromotionRun::withoutGlobalScopes()->with(['runner:id,name', 'undoer:id,name'])
      ->where('school_id', $schoolId)->latest('id')->limit(10)->get();

    return view('content.promotions.index', [
      'window' => $window,
      'classes' => $classes,
      'plan' => $plan,
      'counts' => $counts,
      'doneByClass' => $doneByClass,
      'doneTotal' => $done->count(),
      'runs' => $runs,
      'undoable' => $this->service->undoable($schoolId),
    ]);
  }

  /** Step 2: every student in the planned classes, with a choice each. */
  public function review(Request $request): View|RedirectResponse
  {
    $schoolId = $this->schoolId();
    $window = $this->service->window($schoolId);
    if (!$window['open']) {
      return redirect()->route('promotions.index')->with('error', $window['reason']);
    }

    $classes = $this->service->classes($schoolId);
    $input = array_filter((array) $request->input('plan', []), fn($v) => $v !== '' && $v !== 'skip');

    try {
      $plan = $this->service->cleanPlan($schoolId, $input, $classes);
    } catch (RuntimeException $e) {
      return redirect()->route('promotions.index')->with('error', $e->getMessage());
    }
    if (!$plan) {
      return redirect()->route('promotions.index')->with('error', 'Choose a next step for at least one class.');
    }

    $byId = $classes->keyBy('id');
    $students = $this->service->students($schoolId, array_keys($plan))->groupBy('class_id');
    $done = $this->service->alreadyMoved($schoolId, $window['to_year']);

    $groups = collect($plan)->map(function ($to, $fromId) use ($byId, $students, $done) {
      $list = $students->get($fromId, collect());
      return [
        'from' => $byId[$fromId],
        'to' => $to === PromotionService::GRADUATE ? null : $byId[$to],
        'graduate' => $to === PromotionService::GRADUATE,
        // Exam classes that move up (S4 → S5) can still let some students finish and leave.
        'exit' => $to === PromotionService::GRADUATE ? null : $this->service->exitLabel((int) $byId[$fromId]->level),
        'students' => $list->reject(fn($s) => $done->has($s->id))->values(),
        'done' => $list->filter(fn($s) => $done->has($s->id))->count(),
      ];
    })->filter(fn($g) => $g['students']->isNotEmpty() || $g['done'] > 0)->values();

    return view('content.promotions.review', [
      'window' => $window,
      'plan' => $plan,
      'groups' => $groups,
    ]);
  }

  /** Step 3: the confirmed run, in one transaction. */
  public function run(Request $request): RedirectResponse
  {
    $data = $request->validate([
      'plan' => ['required', 'array'],
      'choice' => ['nullable', 'array'],
      'choice.*' => ['in:promote,repeat,graduate,exclude'],
      'confirm' => ['accepted'],
    ], ['confirm.accepted' => 'Tick the box to confirm before running the promotion.']);

    $schoolId = $this->schoolId();

    try {
      $run = $this->service->run($schoolId, $data['plan'], $data['choice'] ?? [], Auth::id());
    } catch (RuntimeException $e) {
      return redirect()->route('promotions.index')->with('error', $e->getMessage());
    } catch (Throwable $e) {
      Log::error('Promotion run failed', ['school_id' => $schoolId, 'error' => $e->getMessage()]);
      return redirect()->route('promotions.index')->with('error', 'The promotion could not be saved. Nothing was changed.');
    }

    $parts = array_filter([
      $run->promoted_count ? $run->promoted_count . ' promoted' : null,
      $run->retained_count ? $run->retained_count . ' repeating' : null,
      $run->graduated_count ? $run->graduated_count . ' graduated' : null,
    ]);

    return redirect()->route('promotions.runs.show', $run)
      ->with('success', 'Promotion to ' . $run->to_year . ' done: ' . implode(', ', $parts) . '.');
  }

  /** A past run and everyone in it. */
  public function show(int $run): View
  {
    $schoolId = $this->schoolId();
    $run = PromotionRun::withoutGlobalScopes()->with(['runner:id,name', 'undoer:id,name'])
      ->where('school_id', $schoolId)->findOrFail($run);

    $rows = Promotion::withoutGlobalScopes()
      ->where('promotions.school_id', $schoolId)
      ->where('promotion_run_id', $run->id)
      ->join('students', 'students.id', '=', 'promotions.student_id')
      ->orderBy('promotions.from_class_id')->orderBy('students.first_name')
      ->get(['promotions.*', 'students.first_name', 'students.surname', 'students.student_code', 'students.legacy_code']);

    return view('content.promotions.run', [
      'run' => $run,
      'rows' => $rows,
      'classes' => $this->service->classes($schoolId)->keyBy('id'),
      'undoable' => $this->service->undoable($schoolId),
      // Levels students moved into that have 2+ streams, so they can be rebalanced
      'rebalance' => $run->undone_at ? collect() : app(\App\Services\students\StreamMoveService::class)->levels($schoolId)
        ->filter(fn ($streams) => $streams->pluck('id')->intersect($rows->where('status', 'promoted')->pluck('to_class_id'))->isNotEmpty())
        ->keys(),
    ]);
  }

  public function undo(int $run): RedirectResponse
  {
    $schoolId = $this->schoolId();

    try {
      $result = $this->service->undo($schoolId, $run, Auth::id());
    } catch (RuntimeException $e) {
      return back()->with('error', $e->getMessage());
    } catch (Throwable $e) {
      Log::error('Promotion undo failed', ['school_id' => $schoolId, 'run' => $run, 'error' => $e->getMessage()]);
      return back()->with('error', 'The run could not be undone. Nothing was changed.');
    }

    $msg = 'Run undone. ' . $result['restored'] . ' ' . ($result['restored'] === 1 ? 'student is' : 'students are') . ' back where they were.';
    if ($result['skipped']) {
      $msg .= ' ' . $result['skipped'] . ' had been moved since, so they were left as they are.';
    }

    return redirect()->route('promotions.index')->with('success', $msg);
  }

  private function schoolId(): int
  {
    $id = Auth::user()?->school_id;
    abort_unless($id, 403, 'Your account is not linked to a school.');
    return (int) $id;
  }
}
