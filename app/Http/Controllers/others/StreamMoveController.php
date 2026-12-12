<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\StreamMove;
use App\Services\promotions\PromotionService;
use App\Services\students\StreamMoveService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Moving current students between streams of the same level, one at a time
 * from the profile or many at once from the level page.
 */
class StreamMoveController extends Controller
{
  public function __construct(private StreamMoveService $service)
  {
  }

  /** One level's streams side by side. */
  public function index(Request $request): View
  {
    $schoolId = $this->schoolId();
    $levels = $this->service->levels($schoolId);
    $names = app(PromotionService::class)->levelNames();

    $level = (int) $request->query('level', 0);
    if (!$levels->has($level)) {
      $level = (int) ($levels->keys()->first() ?? 0);
    }

    $streams = $levels->get($level, collect())->values();
    $students = $streams->isEmpty() ? collect() : $this->service->students($schoolId, $streams->pluck('id')->all())->groupBy('class_id');

    $recent = $this->service->recent($schoolId, $level ?: null, 10);

    return view('content.streams.index', [
      'levels' => $levels,
      'names' => $names,
      'level' => $level,
      'streams' => $streams,
      'students' => $students,
      'reasons' => StreamMove::REASONS,
      'recent' => $recent,
      'undoable' => $this->service->undoableIds($schoolId, $recent),
    ]);
  }

  /** Warnings for a planned move; never blocks it. */
  public function check(Request $request): JsonResponse
  {
    $data = $request->validate([
      'to' => ['required', 'integer'],
      'students' => ['required', 'array', 'max:500'],
      'students.*' => ['integer'],
    ]);

    $schoolId = $this->schoolId();
    $to = $this->service->classes($schoolId)->firstWhere('id', (int) $data['to']);
    if (!$to) {
      return response()->json(['warnings' => []], 404);
    }

    return response()->json(['warnings' => $this->service->check($schoolId, $data['students'], $to)]);
  }

  public function move(Request $request): RedirectResponse|JsonResponse
  {
    $data = $request->validate([
      'to' => ['required', 'integer'],
      'students' => ['required', 'array', 'min:1', 'max:500'],
      'students.*' => ['integer'],
      'reason' => ['required', 'string', 'in:' . implode(',', array_keys(StreamMove::REASONS))],
      'note' => ['nullable', 'string', 'max:500'],
    ], [
      'students.required' => 'Tick at least one student to move.',
      'reason.required' => 'Choose a reason for the move.',
      'reason.in' => 'Choose a reason for the move.',
    ]);

    $schoolId = $this->schoolId();

    try {
      $result = $this->service->move($schoolId, $data['students'], (int) $data['to'], $data['reason'], $data['note'] ?? null, (int) Auth::id());
    } catch (RuntimeException $e) {
      return $request->wantsJson() ? response()->json(['message' => $e->getMessage()], 422) : back()->withInput()->with('error', $e->getMessage());
    } catch (Throwable $e) {
      Log::error('Stream move failed', ['school_id' => $schoolId, 'error' => $e->getMessage()]);
      $msg = 'The move could not be saved. Nothing was changed.';
      return $request->wantsJson() ? response()->json(['message' => $msg], 500) : back()->withInput()->with('error', $msg);
    }

    $to = $this->service->classes($schoolId)->firstWhere('id', (int) $data['to']);
    $msg = $result['moved'] === 0
      ? 'Nobody was moved: everyone ticked is already in ' . $to->display_name . '.'
      : ($result['moved'] === 1 ? '1 student moved' : $result['moved'] . ' students moved') . ' to ' . $to->display_name . '.';
    if ($result['moved'] && $result['added']) {
      $msg .= ' ' . $result['added'] . ' compulsory ' . ($result['added'] === 1 ? 'subject was' : 'subjects were') . ' added for the new stream.';
    }

    if ($request->wantsJson()) {
      return response()->json(['moved' => $result['moved'], 'skipped' => $result['skipped'], 'message' => $msg]);
    }

    return back()->with($result['moved'] ? 'success' : 'error', $msg);
  }

  public function undo(int $move): RedirectResponse
  {
    $schoolId = $this->schoolId();

    try {
      $done = $this->service->undo($schoolId, $move, (int) Auth::id());
    } catch (RuntimeException $e) {
      return back()->with('error', $e->getMessage());
    } catch (Throwable $e) {
      Log::error('Stream move undo failed', ['school_id' => $schoolId, 'move' => $move, 'error' => $e->getMessage()]);
      return back()->with('error', 'The move could not be undone. Nothing was changed.');
    }

    $from = $this->service->classes($schoolId)->firstWhere('id', $done->from_class_id);

    return back()->with('success', 'Move undone. The student is back in ' . ($from->display_name ?? 'their old stream') . '.');
  }

  private function schoolId(): int
  {
    $id = Auth::user()?->school_id;
    abort_unless($id, 403, 'Your account is not linked to a school.');
    return (int) $id;
  }
}
