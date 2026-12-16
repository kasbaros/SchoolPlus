<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Term;
use App\Services\duty\DutyRoster;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Teachers → Duty roster: who is on duty each turn of the term, and the daily duty report. */
class DutyController extends Controller
{
  public function __construct(private DutyRoster $roster)
  {
  }

  public function index(Request $request): View
  {
    $schoolId = $this->schoolId();
    $types = $this->roster->types($schoolId);
    $type = $types->firstWhere('id', (int) $request->query('type')) ?? $types->first();
    $terms = $this->roster->terms($schoolId);
    $term = $terms->firstWhere('id', (int) $request->query('term')) ?? $this->roster->defaultTerm($schoolId);
    if ($term && !$terms->contains('id', $term->id)) {
      $terms->push($term);
    }

    $turns = $term ? $this->roster->turns($type, $term) : collect();
    $teachers = $this->roster->teachers($schoolId);
    $counts = $this->roster->turnCounts($turns, $teachers);
    $now = $turns->firstWhere('state', 'now');
    $next = $turns->first(fn($s) => $s->state === 'future');

    // Last week's handover note, if the previous turn sent one.
    $handover = null;
    if ($now && $type->has_report) {
      $prev = $turns->firstWhere('n', $now->n - 1);
      if ($prev) {
        $data = DB::table('duty_reports')->where('duty_type_id', $type->id)->where('status', 'submitted')
          ->whereBetween('report_date', [$prev->from->toDateString(), $prev->to->toDateString()])
          ->orderByDesc('report_date')->pluck('data')
          ->map(fn($d) => json_decode((string) $d, true)['handover'] ?? '')->first(fn($h) => trim($h) !== '');
        $handover = $data ?: null;
      }
    }

    $user = $request->user();
    $me = $this->roster->teacherIdOf($user);
    $today = now()->startOfDay();
    $todayOpen = $now && $type->has_report && !$this->roster->reportClosedReason($schoolId, $type, $today)
      && $this->roster->canWrite($user, $type, $today, $me);

    return view('content.duty.index', [
      'types' => $types,
      'type' => $type,
      'terms' => $terms->sortBy('start_date')->values(),
      'term' => $term,
      'turns' => $turns,
      'teachers' => $teachers,
      'counts' => $counts,
      'now' => $now,
      'next' => $next,
      'handover' => $handover,
      'todayOpen' => $todayOpen,
      'missingWeeks' => $turns->filter(fn($s) => $s->missing->isNotEmpty())->count(),
      'emptyTurns' => $turns->filter(fn($s) => $s->team->isEmpty())->count(),
      'canEdit' => $user->can('edit teachers'),
      'me' => $me,
    ]);
  }

  public function addType(Request $request): RedirectResponse
  {
    $data = $request->validate([
      'name' => ['required', 'string', 'max:60'],
      'rotation' => ['required', 'in:weekly,weekend'],
      'per_turn' => ['required', 'integer', 'min:1', 'max:6'],
      'has_report' => ['nullable', 'boolean'],
    ]);
    $schoolId = $this->schoolId();
    if ($problem = $this->roster->addType($schoolId, $data['name'], $data['rotation'], (int) $data['per_turn'], $request->boolean('has_report'), $request->user())) {
      return back()->with('error', $problem);
    }
    $id = DB::table('duty_types')->where('school_id', $schoolId)->where('name', trim(preg_replace('/\s+/', ' ', $data['name'])))->value('id');
    return redirect()->route('duty.index', ['type' => $id, 'term' => $request->input('term')])
      ->with('success', 'Added ' . trim($data['name']) . '. Use “Fill the term” to hand out turns.');
  }

  public function fill(Request $request): RedirectResponse
  {
    $data = $request->validate([
      'type' => ['required', 'integer'],
      'term' => ['required', 'integer'],
      'per_turn' => ['required', 'integer', 'min:1', 'max:6'],
      'order' => ['required', 'in:continue,alpha,mix'],
      'leave_out' => ['array'],
      'leave_out.*' => ['integer'],
    ]);
    [$type, $term] = $this->typeAndTerm((int) $data['type'], (int) $data['term']);
    $n = $this->roster->fill($this->schoolId(), $type, $term, (int) $data['per_turn'], $data['order'],
      $data['leave_out'] ?? [], $request->boolean('keep'), $request->user());

    return redirect()->route('duty.index', ['type' => $type->id, 'term' => $term->id])
      ->with($n ? 'success' : 'error', $n
        ? ($n === 1 ? 'Filled 1 week.' : "Filled {$n} " . ($type->rotation === 'weekend' ? 'weekends.' : 'weeks.'))
        : 'Nothing filled: every turn already has a team, or no teacher is left to take turns.');
  }

  public function setTurn(Request $request): RedirectResponse
  {
    $data = $request->validate([
      'type' => ['required', 'integer'],
      'term' => ['required', 'integer'],
      'starts_on' => ['required', 'date'],
      'teachers' => ['array'],
      'teachers.*' => ['nullable', 'integer'],
    ]);
    [$type, $term] = $this->typeAndTerm((int) $data['type'], (int) $data['term']);
    $back = redirect()->to(route('duty.index', ['type' => $type->id, 'term' => $term->id]) . '#turn-' . $data['starts_on']);
    if ($problem = $this->roster->setTurn($this->schoolId(), $type, $term, Carbon::parse($data['starts_on'])->toDateString(), $data['teachers'] ?? [], $request->user())) {
      return $back->with('error', $problem);
    }
    return $back->with('success', 'Saved the week of ' . Carbon::parse($data['starts_on'])->format('j M') . '.');
  }

  public function report(Request $request): View|RedirectResponse
  {
    $schoolId = $this->schoolId();
    $type = $this->type((int) $request->query('type'));
    $date = $this->date((string) $request->query('date', ''));
    $user = $request->user();

    $closed = $this->roster->reportClosedReason($schoolId, $type, $date);
    $report = $this->roster->report($type, $date);
    if ($closed && !$report) {
      return redirect()->route('duty.index', ['type' => $type->id])->with('error', $closed);
    }

    $turn = $this->roster->turnOn($type, $date);
    $me = $this->roster->teacherIdOf($user);
    $canWrite = !$closed && $this->roster->canWrite($user, $type, $date, $me)
      && !($report && $report->status === 'submitted' && now()->gt(($turn?->to ?? $date)->copy()->endOfDay()) && !$user->can('edit teachers'));
    if ($report) {
      $this->roster->markSeen($report, $user);
    }

    // The turn's days with their report state, for the day switcher.
    $days = $turn ? $this->roster->days($turn->from, $turn->to) : collect([$date]);
    $states = DB::table('duty_reports')->where('duty_type_id', $type->id)
      ->whereBetween('report_date', [$days->first()->toDateString(), $days->last()->toDateString()])
      ->pluck('status', 'report_date')->mapWithKeys(fn($s, $d) => [Carbon::parse($d)->toDateString() => $s]);

    // The latest earlier sent report in this turn, shown on the side.
    $earlier = DB::table('duty_reports')->where('duty_type_id', $type->id)->where('status', 'submitted')
      ->where('report_date', '<', $date->toDateString())
      ->when($turn, fn($q) => $q->where('report_date', '>=', $turn->from->toDateString()))
      ->orderByDesc('report_date')->first();
    if ($earlier) {
      $earlier->data = json_decode((string) $earlier->data, true) ?: [];
      $earlier->incidents = json_decode((string) $earlier->incidents, true) ?: [];
      $earlier->seen_name = $earlier->seen_by ? DB::table('users')->where('id', $earlier->seen_by)->value('name') : null;
    }

    $nextTeam = null;
    if ($turn) {
      $nextTurn = $this->roster->turnOn($type, $turn->to->copy()->addDays($type->rotation === 'weekend' ? 7 : 3));
      $nextTeam = $nextTurn?->team->pluck('name')->implode(' and ');
    }

    return view('content.duty.report', [
      'type' => $type,
      'date' => $date,
      'turn' => $turn,
      'days' => $days,
      'states' => $states,
      'report' => $report,
      'data' => $report->data ?? [],
      'incidents' => $report->incidents ?? [],
      'registers' => $this->roster->registers($schoolId, $date),
      'canWrite' => $canWrite,
      'closed' => $closed,
      'earlier' => $earlier,
      'nextTeam' => $nextTeam,
      'isLastDay' => $turn ? $date->isSameDay($turn->to) : true,
      'writer' => $report && $report->written_by ? DB::table('users')->where('id', $report->written_by)->value('name') : null,
      'seenBy' => $report && $report->seen_by ? DB::table('users')->where('id', $report->seen_by)->value('name') : null,
    ]);
  }

  public function saveReport(Request $request): RedirectResponse
  {
    $data = $request->validate([
      'type' => ['required', 'integer'],
      'date' => ['required', 'date'],
      'send' => ['nullable', 'boolean'],
      'assembly_at' => ['nullable', 'date_format:H:i'],
      'assembly_by' => ['nullable', 'string', 'max:120'],
      'prefects' => ['nullable', 'string', 'max:200'],
      'late_action' => ['nullable', 'string', 'max:20'],
      'sick_seen' => ['nullable', 'integer', 'min:0', 'max:9999'],
      'sick_home' => ['nullable', 'integer', 'min:0', 'max:9999'],
      'visitors' => ['nullable', 'string', 'max:500'],
      'sick_notes' => ['nullable', 'string', 'max:500'],
      'grounds' => ['array'],
      'grounds.*' => ['nullable', 'in:good,fair,poor'],
      'fix' => ['nullable', 'string', 'max:500'],
      'staff_absent' => ['nullable', 'string', 'max:500'],
      'remarks' => ['nullable', 'string', 'max:3000'],
      'handover' => ['nullable', 'string', 'max:1500'],
      'incidents' => ['array', 'max:30'],
      'incidents.*.what' => ['nullable', 'string', 'max:1500'],
      'incidents.*.who' => ['nullable', 'string', 'max:300'],
      'incidents.*.action' => ['nullable', 'string', 'max:300'],
      'incidents.*.urgent' => ['nullable', 'boolean'],
    ]);
    $schoolId = $this->schoolId();
    $type = $this->type((int) $data['type']);
    $date = $this->date($data['date']);
    $user = $request->user();
    $back = redirect()->route('duty.report', ['type' => $type->id, 'date' => $date->toDateString()]);

    if (!$this->roster->canWrite($user, $type, $date, $this->roster->teacherIdOf($user))) {
      return $back->with('error', 'Only the team on duty that day, or someone who manages teachers, can write this report.');
    }

    $fields = collect($data)->only(['assembly_at', 'assembly_by', 'prefects', 'late_action', 'sick_seen', 'sick_home', 'visitors', 'sick_notes', 'fix', 'staff_absent', 'remarks', 'handover'])
      ->map(fn($v) => is_string($v) ? trim($v) : $v)->filter(fn($v) => $v !== null && $v !== '')->all();
    $fields['grounds'] = array_filter(array_intersect_key($data['grounds'] ?? [], DutyRoster::GROUNDS));

    $send = $request->boolean('send');
    if ($problem = $this->roster->saveReport($schoolId, $type, $date, $fields, $data['incidents'] ?? [], $send, $user)) {
      return $back->withInput()->with('error', $problem);
    }
    return $back->with('success', $send ? 'Report sent to the head teacher.' : 'Draft saved.');
  }

  // ---------- helpers ----------

  private function type(int $id): object
  {
    $type = DB::table('duty_types')->where('school_id', $this->schoolId())->where('id', $id)->first()
      ?? $this->roster->types($this->schoolId())->first();
    abort_unless($type, 404);
    return $type;
  }

  /** @return array{0: object, 1: Term} */
  private function typeAndTerm(int $typeId, int $termId): array
  {
    $type = DB::table('duty_types')->where('school_id', $this->schoolId())->where('id', $typeId)->first();
    $term = Term::withoutGlobalScopes()->where('school_id', $this->schoolId())->find($termId);
    abort_unless($type && $term, 404);
    return [$type, $term];
  }

  private function date(string $value): Carbon
  {
    try {
      return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::parse($value)->startOfDay() : now()->startOfDay();
    } catch (\Throwable) {
      return now()->startOfDay();
    }
  }

  private function schoolId(): int
  {
    $id = Auth::user()?->school_id;
    abort_unless($id, 403, 'Your account is not linked to a school.');
    return (int) $id;
  }
}
