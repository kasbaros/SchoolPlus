<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCheckIn;
use App\Models\AttendancePlan;
use App\Models\Student;
use App\Services\attendance\AttendanceBoard;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AttendancePlanController extends Controller
{


  public function index(Request $request): View
  {
    $school = Auth::user()->school;
    $board = app(AttendanceBoard::class);
    $plans = $board->planList($school);

    $tabs = [
      'open' => ['Running', fn ($r) => in_array($r['f']['state'], ['good', 'behind', 'review', 'paused'], true)],
      'behind' => ['Behind the goal', fn ($r) => $r['f']['state'] === 'behind'],
      'review' => ['Time to look again', fn ($r) => $r['f']['state'] === 'review'],
      'done' => ['Finished', fn ($r) => $r['f']['state'] === 'done'],
      'all' => ['All', fn ($r) => true],
    ];
    $tab = array_key_exists($request->get('show'), $tabs) ? $request->get('show') : 'open';
    if ($tab === 'open' && !$request->has('show') && $plans->filter($tabs['open'][1])->isEmpty() && $plans->isNotEmpty()) {
      $tab = 'all';
    }

    // The Start a plan form: pre-pick a student from ?start=ID.
    $start = $request->integer('start') ?: null;
    $startStudent = $start ? Student::where('school_id', $school->id)->find($start) : null;

    return view('content.attendance.plans.index', [
      'rows' => $plans->filter($tabs[$tab][1])->values(),
      'counts' => collect($tabs)->map(fn ($t) => $plans->filter($t[1])->count()),
      'tabs' => collect($tabs)->map(fn ($t) => $t[0]),
      'tab' => $tab,
      'mightNeed' => $board->mightNeedPlan($school),
      'startStudent' => $startStudent,
      'startRecord' => $startStudent ? $board->termRecord($school->id, $startStudent->id) : null,
      'goals' => AttendanceBoard::GOALS,
      'students' => $this->studentOptions($school),
      'staff' => $this->staffOptions($school),
    ] + $this->detailLists());
  }

  /** Active students grouped by class, for the Start a plan picker. */
  private function studentOptions($school)
  {
    $classes = \App\Models\Classes::withoutGlobalScopes()->where('school_id', $school->id)->get()->mapWithKeys(fn ($c) => [$c->id => $c->display_name]);
    return Student::where('school_id', $school->id)->where('deactivated', false)
      ->orderBy('first_name')->orderBy('surname')->get(['id', 'first_name', 'surname', 'student_code', 'class_id'])
      ->groupBy(fn ($s) => $classes[$s->class_id] ?? 'No class')
      ->sortKeys(SORT_NATURAL);
  }

  private function detailLists(): array
  {
    return [
      'strategies' => AttendancePlan::getCommonStrategies(),
      'supportTypes' => AttendancePlan::getSupportTypes(),
      'planTypes' => AttendancePlan::getPlanTypes(),
    ];
  }

  private function staffOptions($school)
  {
    return $school->users()->whereHas('roles')->orderBy('name')->pluck('name', 'users.id');
  }

  /** JSON: a student's record this term, shown in the Start a plan form. */
  public function record($studentId): JsonResponse
  {
    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)->findOrFail($studentId);
    $open = AttendancePlan::forSchool($school->id)->where('student_id', $student->id)->whereIn('status', ['active', 'paused'])->first();
    return response()->json([
      'record' => app(AttendanceBoard::class)->termRecord($school->id, $student->id),
      'openPlan' => $open ? route('attendance.plans.show', $open->id) : null,
    ]);
  }

  public function store(Request $request): RedirectResponse
  {
    $school = Auth::user()->school;
    $validated = $request->validate([
      'student_id' => 'required|integer',
      'target' => 'required|in:' . implode(',', array_keys(AttendanceBoard::GOALS)),
      'next_review_date' => 'required|date_format:Y-m-d|after:today',
      'why' => 'required|string|max:2000',
      'owner' => 'nullable|string|max:120',
      'parent_contacted' => 'nullable|boolean',
    ] + $this->detailRules(), [
      'next_review_date.after' => 'Pick a day after today to look at the plan again.',
      'why.required' => 'Say in a line or two why the plan is starting.',
    ]);

    $student = Student::where('school_id', $school->id)->find($validated['student_id']);
    if (!$student) {
      return back()->withInput()->withErrors(['student_id' => 'Pick a student from the list.']);
    }
    $open = AttendancePlan::forSchool($school->id)->where('student_id', $student->id)->whereIn('status', ['active', 'paused'])->first();
    if ($open) {
      return redirect()->route('attendance.plans.show', $open->id)->with('error', 'This student already has a running plan. Add to it here instead of starting another.');
    }

    $board = app(AttendanceBoard::class);
    $record = $board->termRecord($school->id, $student->id);
    $owner = trim((string) ($validated['owner'] ?? '')) ?: Auth::user()->name;
    $stamp = '[' . now()->format('Y-m-d H:i') . '] ';

    $plan = AttendancePlan::create([
      'school_id' => $school->id,
      'student_id' => $student->id,
      'current_attendance_rate' => $record['rate'] ?? 0,
      'target_attendance_rate' => $validated['target'],
      'issues_identified' => $validated['why'],
      'next_review_date' => $validated['next_review_date'],
      'start_date' => now()->toDateString(),
      'status' => 'active',
      'progress_notes' => $stamp . 'Plan started. Goal: ' . AttendanceBoard::goalLabel($validated['target']) . '.'
        . "\n\n" . $stamp . 'Followed up by: ' . $owner
        . (($note = $this->detailNote($validated, [])) ? "\n\n" . $note : ''),
      'created_by' => Auth::id(),
    ] + $this->detailColumns($validated, $request->boolean('parent_contacted')));

    return redirect()->route('attendance.plans.show', $plan->id)->with('success', 'Plan started.');
  }

  /** Optional details: the useful parts of the old long form. Nothing is required. */
  private function detailRules(): array
  {
    return [
      'plan_type' => 'nullable|in:' . implode(',', array_keys(AttendancePlan::getPlanTypes())),
      'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
      'strategies' => 'nullable|array',
      'strategies.*' => 'string|max:120',
      'support_required' => 'nullable|array',
      'support_required.*' => 'string|max:120',
      'contact_method' => 'nullable|in:phone,email,meeting,home_visit,letter',
      'contact_date' => 'nullable|date_format:Y-m-d|before_or_equal:today',
      'root_causes' => 'nullable|string|max:2000',
      'barriers_to_attendance' => 'nullable|string|max:2000',
      'parent_involvement' => 'nullable|string|max:2000',
      'success_criteria' => 'nullable|string|max:2000',
    ];
  }

  /** Column values for the optional details. A contact method or date counts as the guardian being contacted. */
  private function detailColumns(array $v, bool $spoke): array
  {
    $contacted = $spoke || !empty($v['contact_method']) || !empty($v['contact_date']);
    return [
      'plan_type' => $v['plan_type'] ?? 'improvement',
      'end_date' => $v['end_date'] ?? null,
      'strategies' => array_values($v['strategies'] ?? []) ?: null,
      'support_required' => array_values($v['support_required'] ?? []) ?: null,
      'parent_contacted' => $contacted,
      'contact_method' => $v['contact_method'] ?? null,
      'contact_date' => $v['contact_date'] ?? ($contacted ? now()->toDateString() : null),
    ];
  }

  /** The written details become a dated "Plan details" note, only when something was written or changed. */
  private function detailNote(array $v, array $before): ?string
  {
    $rows = [];
    foreach (AttendanceBoard::DETAIL_LABELS as $field => $label) {
      $text = trim(preg_replace('/\s+/', ' ', (string) ($v[$field] ?? '')));
      if ($text !== '') {
        $rows[$field] = "$label: $text";
      }
    }
    $now = collect($rows)->map(fn ($r) => substr($r, strpos($r, ':') + 2))->all();
    if (!$rows || $now == array_intersect_key($before, $now) && count($before) === count($now)) {
      return null;
    }
    return '[' . now()->format('Y-m-d H:i') . "] Plan details\n" . implode("\n", $rows);
  }

  public function updateDetails(Request $request, $id): RedirectResponse
  {
    $school = Auth::user()->school;
    $plan = AttendancePlan::forSchool($school->id)->findOrFail($id);
    $board = app(AttendanceBoard::class);
    $v = $request->validate($this->detailRules() + [
      'target' => 'nullable|in:' . implode(',', array_keys(AttendanceBoard::GOALS)),
      'next_review_date' => 'nullable|date_format:Y-m-d',
      'why' => 'nullable|string|max:2000',
      'owner' => 'nullable|string|max:120',
    ], ['contact_date.before_or_equal' => "The contact date can't be in the future."]);

    // The essentials from the left column: each change is noted in the plan's history.
    $stamp = '[' . now()->format('Y-m-d H:i') . '] ';
    $notes = [];
    $base = [];
    $oldReview = $plan->next_review_date ? Carbon::parse($plan->next_review_date)->toDateString() : null;
    if (!empty($v['next_review_date']) && $v['next_review_date'] !== $oldReview) {
      if (Carbon::parse($v['next_review_date'])->lte(now()->startOfDay())) {
        throw ValidationException::withMessages(['next_review_date' => 'Pick a day after today to look at the plan again.']);
      }
      $base['next_review_date'] = $v['next_review_date'];
      $notes[] = $stamp . 'Look again on ' . Carbon::parse($v['next_review_date'])->format('j F Y') . '.';
    }
    if (!empty($v['target']) && (int) $v['target'] !== (int) round((float) $plan->target_attendance_rate)) {
      $base['target_attendance_rate'] = $v['target'];
      $notes[] = $stamp . 'Goal changed to: ' . AttendanceBoard::goalLabel($v['target']) . '.';
    }
    if (isset($v['why']) && trim($v['why']) !== '' && trim($v['why']) !== trim((string) $plan->issues_identified)) {
      $base['issues_identified'] = trim($v['why']);
    }
    $owner = trim((string) ($v['owner'] ?? ''));
    if ($owner !== '' && $owner !== $board->planOwner($plan)) {
      $notes[] = $stamp . 'Followed up by: ' . $owner;
    }

    $cols = $base + $this->detailColumns($v, false);
    // Keep an earlier "spoken to" when the form leaves the contact fields empty.
    if (!$cols['parent_contacted'] && $plan->parent_contacted) {
      unset($cols['parent_contacted'], $cols['contact_method'], $cols['contact_date']);
    }
    if ($note = $this->detailNote($v, $board->planDetail($plan))) {
      $notes[] = $note;
    }
    if ($notes) {
      $cols['progress_notes'] = trim(($plan->progress_notes ? $plan->progress_notes . "\n\n" : '') . implode("\n\n", $notes));
    }
    $plan->update($cols + ['updated_by' => Auth::id()]);

    return redirect()->route('attendance.plans.show', $plan->id)->with('success', 'Plan details saved.');
  }

  /** Start a plan with details: the full page. The quick five questions stay on the plans list. */
  public function create(Request $request): View
  {
    $school = Auth::user()->school;
    $student = $request->integer('student_id') ? Student::where('school_id', $school->id)->find($request->integer('student_id')) : null;
    return view('content.attendance.plans.form', [
      'plan' => null,
      'student' => $student,
      'record' => $student ? app(AttendanceBoard::class)->termRecord($school->id, $student->id) : null,
      'detail' => [],
      'students' => $this->studentOptions($school),
      'staff' => $this->staffOptions($school),
      'goals' => AttendanceBoard::GOALS,
    ] + $this->detailLists());
  }

  /** The same page, filled in, for a running plan. */
  public function editDetails($id): View|RedirectResponse
  {
    $school = Auth::user()->school;
    $plan = AttendancePlan::forSchool($school->id)->with(['student' => fn ($q) => $q->withoutGlobalScopes()])->findOrFail($id);
    if (!in_array($plan->status, ['active', 'paused'], true)) {
      return redirect()->route('attendance.plans.show', $plan->id)->with('error', 'This plan is finished, so its details can no longer change.');
    }
    $board = app(AttendanceBoard::class);
    return view('content.attendance.plans.form', [
      'plan' => $plan,
      'student' => $plan->student,
      'record' => $board->termRecord($school->id, $plan->student_id),
      'detail' => $board->planDetail($plan),
      'owner' => $board->planOwner($plan),
      'students' => collect(),
      'staff' => $this->staffOptions($school),
      'goals' => AttendanceBoard::GOALS,
    ] + $this->detailLists());
  }

  public function show($id): View
  {
    $school = Auth::user()->school;
    $plan = AttendancePlan::forSchool($school->id)
      ->with(['student' => fn ($q) => $q->withoutGlobalScopes(), 'createdBy'])
      ->findOrFail($id);
    $board = app(AttendanceBoard::class);

    $earlier = AttendancePlan::forSchool($school->id)->where('student_id', $plan->student_id)
      ->where('id', '!=', $plan->id)->orderByDesc('start_date')->get();

    return view('content.attendance.plans.show', [
      'plan' => $plan,
      'student' => $plan->student,
      'class' => \App\Models\Classes::withoutGlobalScopes()->find($plan->student->class_id)?->display_name,
      'f' => $board->planFigures($plan),
      'timeline' => $board->planTimeline($plan),
      'earlier' => $earlier,
      'staff' => $this->staffOptions($school),
      'detail' => $board->planDetail($plan),
    ] + $this->detailLists());
  }

  private function calculateAttendanceTrend(AttendancePlan $plan): array
  {
    $checkIns = AttendanceCheckIn::where('student_id', $plan->student_id)
      ->where('check_in_date', '>=', $plan->start_date)
      ->orderBy('check_in_date')
      ->get();

    $trend = [];
    $weeklyData = [];
    $currentWeek = null;

    foreach ($checkIns as $checkIn) {
      $week = $checkIn->check_in_date->format('Y-W');

      if ($week !== $currentWeek) {
        if ($currentWeek && !empty($weeklyData)) {
          $presentDays = collect($weeklyData)->whereIn('status', ['present', 'late'])->count();
          $totalDays = count($weeklyData);
          $rate = $totalDays > 0 ? ($presentDays / $totalDays) * 100 : 0;

          $trend[] = [
            'week' => $currentWeek,
            'rate' => round($rate, 2),
            'present' => $presentDays,
            'total' => $totalDays
          ];
        }

        $currentWeek = $week;
        $weeklyData = [];
      }

      $weeklyData[] = $checkIn;
    }

    if ($currentWeek && !empty($weeklyData)) {
      $presentDays = collect($weeklyData)->whereIn('status', ['present', 'late'])->count();
      $totalDays = count($weeklyData);
      $rate = $totalDays > 0 ? ($presentDays / $totalDays) * 100 : 0;

      $trend[] = [
        'week' => $currentWeek,
        'rate' => round($rate, 2),
        'present' => $presentDays,
        'total' => $totalDays
      ];
    }

    return $trend;
  }


  public function updateProgress(Request $request, $id): JsonResponse
  {
    $validated = $request->validate([
      'progress_notes' => 'required|string|max:1000',
      'next_review_date' => 'nullable|date|after:today',
    ], ['next_review_date.after' => 'Pick a day after today.']);

    try {
      $school = Auth::user()->school;
      $plan = AttendancePlan::forSchool($school->id)->findOrFail($id);

      $nextReviewDate = null;
      if (!empty($validated['next_review_date'])) {
        $nextReviewDate = Carbon::parse($validated['next_review_date']);
      }

      $plan->updateProgress($validated['progress_notes'], $nextReviewDate);

      return response()->json([
        'success' => true,
        'message' => 'Progress updated successfully',
        'plan' => $plan->load(['updatedBy'])
      ]);

    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Failed to update progress: ' . $e->getMessage()
      ], 500);
    }
  }


  public function complete(Request $request, $id): JsonResponse
  {
    $validated = $request->validate([
      'completion_notes' => 'nullable|string|max:1000',
    ]);

    try {
      $school = Auth::user()->school;
      $plan = AttendancePlan::forSchool($school->id)->findOrFail($id);

      $f = app(AttendanceBoard::class)->planFigures($plan);
      $note = '[' . now()->format('Y-m-d H:i') . '] Plan finished. '
        . ($f['rate'] !== null ? 'In school ' . $f['in'] . ' of ' . $f['of'] . ' days (' . $f['rate'] . '%); goal ' . rtrim(rtrim(number_format($f['target'], 1), '0'), '.') . '%' . ($f['met'] ? ', met.' : ', not met.') : 'No registers while it ran.')
        . (!empty($validated['completion_notes']) ? ' ' . $validated['completion_notes'] : '');
      $plan->markAsCompleted($note);

      return response()->json([
        'success' => true,
        'message' => 'Attendance plan marked as completed',
        'plan' => $plan
      ]);

    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Failed to complete plan: ' . $e->getMessage()
      ], 500);
    }
  }


  public function changeStatus(Request $request, $id): JsonResponse
  {
    $validated = $request->validate([
      'status' => 'required|in:active,paused,cancelled',
      'reason' => 'nullable|string|max:500',
    ]);

    try {
      $school = Auth::user()->school;
      $plan = AttendancePlan::forSchool($school->id)->findOrFail($id);

      $updateData = [
        'status' => $validated['status'],
        'updated_by' => Auth::id(),
      ];

      if (!empty($validated['reason'])) {
        $updateData['progress_notes'] = $plan->progress_notes ?
          $plan->progress_notes . "\n\n[" . now()->format('Y-m-d H:i') . "] {$validated['reason']}." :
          "[" . now()->format('Y-m-d H:i') . "] {$validated['reason']}.";
      }

      $plan->update($updateData);

      return response()->json([
        'success' => true,
        'message' => 'Plan status updated successfully',
        'plan' => $plan
      ]);

    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Failed to update status: ' . $e->getMessage()
      ], 500);
    }
  }


  /** Check-ins now happen on Plan follow-ups. */
  public function checkIn($planId): RedirectResponse
  {
    return redirect()->route('attendance.daily-check-in');
  }

  public function storeCheckIn(Request $request, $planId): JsonResponse
  {
    $validated = $request->validate([
      'check_in_date' => 'nullable|date_format:Y-m-d|before_or_equal:today',
      'status' => 'required|in:present,absent,late,excused',
      'check_in_time' => 'nullable|date_format:H:i',
      'reason_for_absence' => 'nullable|string|max:500',
      'follow_up_action' => 'nullable|in:' . implode(',', array_keys(self::FOLLOW_UP_MAP)),
      'notes' => 'nullable|string|max:1000',
      'participation_level' => 'nullable|in:excellent,good,fair,poor',
      'mood_level' => 'nullable|in:positive,neutral,withdrawn,disruptive',
      'academic_focus' => 'nullable|in:focused,moderate,distracted,unfocused',
      'goals_met' => 'nullable|boolean',
      'improvement_noted' => 'nullable|boolean',
      'concerns_noted' => 'nullable|boolean',
      'plan_adjustment_needed' => 'nullable|boolean',
      'is_draft' => 'nullable|boolean',
    ]);

    $isDraft = $request->boolean('is_draft', false);

    try {
      $school = Auth::user()->school;
      $why = app(\App\Services\attendance\AttendanceBoard::class)
        ->closedReason($school->id, Carbon::parse($validated['check_in_date'] ?? now()));
      if ($why) {
        return response()->json(['success' => false, 'message' => $why], 422);
      }
      $plan = AttendancePlan::forSchool($school->id)->findOrFail($planId);

      $date = $this->checkInDate($validated['check_in_date'] ?? null);

      // The column only holds the six stored actions; the extra form choices map onto the nearest one.
      $chosen = $validated['follow_up_action'] ?? 'none';
      [$storedAction, $actionLabel] = self::FOLLOW_UP_MAP[$chosen];

      $checkInData = [
        'attendance_plan_id' => $plan->id,
        'student_id' => $plan->student_id,
        'check_in_date' => $date->toDateString(),
        'status' => $validated['status'],
        'check_in_time' => !empty($validated['check_in_time'])
          ? $date->toDateString() . ' ' . $validated['check_in_time']
          : null,
        'reason_for_absence' => $validated['reason_for_absence'] ?? null,
        'follow_up_action' => $storedAction,
        'notes' => $this->checkInNotes($validated, $actionLabel, $storedAction !== $chosen),
        'checked_by' => Auth::id(),
      ];

      // The unique index is (student_id, check_in_date), so a check-in for this day may exist under another plan.
      $existingCheckIn = AttendanceCheckIn::where('student_id', $plan->student_id)
        ->forDate($date)
        ->first();

      if ($existingCheckIn) {
        $existingCheckIn->update($checkInData);
        $checkIn = $existingCheckIn;
      } else {
        $checkIn = AttendanceCheckIn::create($checkInData);
      }

      $message = $isDraft ? 'Draft saved successfully' : 'Check-in recorded successfully';

      return response()->json([
        'success' => true,
        'message' => $message,
        'checkIn' => $checkIn->load(['checkedBy'])
      ]);

    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Failed to record check-in: ' . $e->getMessage()
      ], 500);
    }
  }


  /**
   * Form follow-up choices => [value stored in the enum column, label kept in the notes].
   */
  private const FOLLOW_UP_MAP = [
    'none' => ['none', null],
    'parent_call' => ['parent_call', null],
    'home_visit' => ['home_visit', null],
    'counseling' => ['counseling', null],
    'meeting' => ['meeting', null],
    'support_services' => ['support_services', null],
    'academic_support' => ['support_services', 'Provide academic support'],
    'peer_mentoring' => ['support_services', 'Assign a peer mentor'],
    'send_sms' => ['parent_call', 'Send SMS to parent'],
    'counselor_referral' => ['counseling', 'Refer to counselor'],
  ];


  private function checkInDate(?string $value): Carbon
  {
    if ($value) {
      try {
        $date = Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        if ($date->lte(now())) {
          return $date;
        }
      } catch (Throwable $e) {
        // fall through to today
      }
    }
    return now()->startOfDay();
  }


  private function checkInNotes(array $v, ?string $actionLabel, bool $mapped): ?string
  {
    $lines = [];
    if ($mapped && $actionLabel) {
      $lines[] = 'Follow-up: ' . $actionLabel;
    }

    $observed = array_filter([
      'Participation' => $v['participation_level'] ?? null,
      'Mood' => $v['mood_level'] ?? null,
      'Focus' => $v['academic_focus'] ?? null,
    ]);
    if ($observed) {
      $lines[] = collect($observed)->map(fn ($val, $key) => "$key: " . ucfirst($val))->join(' · ');
    }

    $flags = array_keys(array_filter([
      'Daily goals met' => !empty($v['goals_met']),
      'Improvement noted' => !empty($v['improvement_noted']),
      'New concerns' => !empty($v['concerns_noted']),
      'Plan adjustment may be needed' => !empty($v['plan_adjustment_needed']),
    ]));
    if ($flags) {
      $lines[] = implode(' · ', $flags);
    }

    $notes = trim((string)($v['notes'] ?? ''));
    if ($notes !== '') {
      $lines[] = $notes;
    }

    return $lines ? implode("\n", $lines) : null;
  }


  private function splitList(string $value): array
  {
    return array_values(array_filter(array_map('trim', explode(',', $value)), fn ($x) => $x !== ''));
  }


  private function planDetailsNote(array $v, $school): ?string
  {
    $staff = null;
    if (!empty($v['responsible_staff'])) {
      $staff = $school->users()->whereIn('users.id', $v['responsible_staff'])->orderBy('name')->pluck('name')->join(', ');
    }

    $rows = array_filter([
      'Review frequency' => isset($v['review_frequency']) ? ucfirst($v['review_frequency']) : null,
      'Root causes' => $v['root_causes'] ?? null,
      'Barriers to attendance' => $v['barriers_to_attendance'] ?? null,
      'Responsible staff' => $staff ?: null,
      'Parent involvement' => $v['parent_involvement'] ?? null,
      'Success criteria' => $v['success_criteria'] ?? null,
      'Weekly goal' => $v['weekly_goal'] ?? null,
      'Monthly goal' => $v['monthly_goal'] ?? null,
      'Improvement timeline' => $v['improvement_timeline'] ?? null,
    ], fn ($x) => $x !== null && trim((string)$x) !== '');

    if (!$rows) {
      return null;
    }

    $out = '[' . now()->format('Y-m-d H:i') . "] Plan details\n";
    foreach ($rows as $label => $value) {
      $out .= "$label: " . trim((string)$value) . "\n";
    }
    return rtrim($out);
  }


  public function getAnalytics(Request $request): JsonResponse
  {
    $school = Auth::user()->school;
    $period = $request->get('period', '30days');

    $startDate = match ($period) {
      '7days' => now()->subDays(7),
      '30days' => now()->subDays(30),
      '3months' => now()->subMonths(3),
      '6months' => now()->subMonths(6),
      default => now()->subDays(30)
    };

    $stats = AttendancePlan::getSchoolStats($school->id);
    $improvementStats = AttendancePlan::getImprovementStats($school->id, $startDate);

    $trendData = AttendancePlan::forSchool($school->id)
      ->where('created_at', '>=', $startDate)
      ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
      ->groupBy('date')
      ->orderBy('date')
      ->get()
      ->pluck('count', 'date');

    return response()->json([
      'stats' => $stats,
      'improvement' => $improvementStats,
      'trend' => $trendData,
      'period' => $period
    ]);
  }
}
