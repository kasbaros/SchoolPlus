<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCheckIn;
use App\Models\AttendancePlan;
use App\Models\Student;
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

    $status = $request->get('status', 'all');
    $priority = $request->get('priority', 'all');
    $planType = $request->get('plan_type', 'all');

    $query = AttendancePlan::forSchool($school->id)
      ->with(['student', 'createdBy', 'updatedBy']);

    if ($status !== 'all') {
      $query->where('status', $status);
    }

    if ($planType !== 'all') {
      $query->where('plan_type', $planType);
    }

    if ($priority !== 'all') {
      switch ($priority) {
        case 'critical':
          $query->where('current_attendance_rate', '<', 60);
          break;
        case 'high':
          $query->whereBetween('current_attendance_rate', [60, 74.99]);
          break;
        case 'medium':
          $query->whereBetween('current_attendance_rate', [75, 84.99]);
          break;
        case 'low':
          $query->where('current_attendance_rate', '>=', 85);
          break;
      }
    }

    $plans = $query->orderBy('created_at', 'desc')->paginate(15);

    $stats = AttendancePlan::getSchoolStats($school->id);
    $improvementStats = AttendancePlan::getImprovementStats($school->id);

    return view('content.attendance.plans.index', compact(
      'plans',
      'stats',
      'improvementStats',
      'status',
      'priority',
      'planType'
    ));
  }
  

  public function store(Request $request): RedirectResponse
  {
    $validated = $request->validate([
      'student_id' => 'required|exists:students,id',
      'current_attendance_rate' => 'required|numeric|min:0|max:100',
      'target_attendance_rate' => 'required|numeric|min:0|max:100|gt:current_attendance_rate',
      'plan_type' => 'required|in:improvement,monitoring,intervention,reintegration,early_warning',
      'issues_identified' => 'required|string|max:2000',
      'strategies' => 'nullable|string',
      'support_required' => 'nullable|string',
      'parent_contacted' => 'nullable|boolean',
      'contact_method' => 'nullable|in:phone,email,meeting,home_visit,letter',
      'contact_date' => 'nullable|date_format:Y-m-d',
      'follow_up_required' => 'nullable|boolean',
      'review_frequency' => 'required|in:daily,weekly,biweekly,monthly',
      'next_review_date' => 'nullable|date_format:Y-m-d|after:today',
      'start_date' => 'required|date_format:Y-m-d',
      // Validate format only here; compare against start_date manually to avoid Carbon trying to parse literal "start_date"
      'end_date' => 'nullable|date_format:Y-m-d',
      // Extra planning fields from the form. There are no columns for them, so they are kept in progress_notes.
      'root_causes' => 'nullable|string|max:2000',
      'barriers_to_attendance' => 'nullable|string|max:2000',
      'responsible_staff' => 'nullable|array',
      'responsible_staff.*' => 'integer',
      'parent_involvement' => 'nullable|string|max:2000',
      'success_criteria' => 'nullable|string|max:2000',
      'weekly_goal' => 'nullable|string|max:500',
      'monthly_goal' => 'nullable|string|max:500',
      'improvement_timeline' => 'nullable|string|max:255',
    ]);

    try {
      $school = Auth::user()->school;

      // Verify student belongs to school
      $student = Student::where('school_id', $school->id)
        ->findOrFail($validated['student_id']);

      // Parse JSON arrays for strategies and support
      $strategies = null;
      if (!empty($validated['strategies'])) {
        $decoded = json_decode($validated['strategies'], true);
        $strategies = is_array($decoded) ? $decoded : $this->splitList($validated['strategies']);
      }

      $support = null;
      if (!empty($validated['support_required'])) {
        $decoded = json_decode($validated['support_required'], true);
        $support = is_array($decoded) ? $decoded : $this->splitList($validated['support_required']);
      }

      // Safely compare dates: ensure end_date is after start_date if provided
      if (!empty($validated['end_date'])) {
        try {
          $startForCompare = Carbon::createFromFormat('Y-m-d', $validated['start_date']);
          $endForCompare = Carbon::createFromFormat('Y-m-d', $validated['end_date']);
        } catch (Throwable $e) {
          // If parsing fails here, surface a validation error rather than a crash
          throw ValidationException::withMessages([
            'end_date' => ['Invalid end date. Please use the format YYYY-MM-DD.']
          ]);
        }
        if ($endForCompare->lte($startForCompare)) {
          throw ValidationException::withMessages([
            'end_date' => ['The end date must be after the start date.']
          ]);
        }
      }

      // Compute next_review_date when not supplied (auto-calc from frequency)
      $nextReviewDate = $validated['next_review_date'] ?? null;
      if (!$nextReviewDate && !empty($validated['review_frequency'])) {
        try {
          $start = Carbon::createFromFormat('Y-m-d', $validated['start_date']);
        } catch (Throwable $e) {
          // Fallback to today if start_date somehow malformed (shouldn’t happen after validation)
          $start = now();
        }

        $intervalDays = match ($validated['review_frequency']) {
          'daily' => 1,
          'weekly' => 7,
          'biweekly' => 14,
          'monthly' => 30,
          default => 7,
        };

        $candidate = $start->copy()->addDays($intervalDays);
        // Ensure it’s after today to satisfy validation intent even when start_date is in the past
        if ($candidate->lte(now())) {
          $candidate = now()->addDay();
        }
        $nextReviewDate = $candidate->format('Y-m-d');
      }

      // Prepare data for creation
      $planData = [
        'school_id' => $school->id,
        'student_id' => $validated['student_id'],
        'plan_type' => $validated['plan_type'],
        'current_attendance_rate' => $validated['current_attendance_rate'],
        'target_attendance_rate' => $validated['target_attendance_rate'],
        'issues_identified' => $validated['issues_identified'],
        'strategies' => $strategies,
        'support_required' => $support,
        'parent_contacted' => (bool)($validated['parent_contacted'] ?? false),
        'contact_method' => $validated['contact_method'] ?? null,
        'contact_date' => $validated['contact_date'] ?? null,
        'follow_up_required' => (bool)($validated['follow_up_required'] ?? false),
        'next_review_date' => $nextReviewDate,
        'start_date' => $validated['start_date'],
        'end_date' => $validated['end_date'] ?? null,
        'status' => 'active',
        'progress_notes' => $this->planDetailsNote($validated, $school),
        'created_by' => Auth::id(),
      ];

      $plan = AttendancePlan::create($planData);

      return redirect()
        ->route('attendance.plans.show', $plan->id)
        ->with('success', 'Attendance plan created successfully!');

    } catch (ValidationException $e) {
      return redirect()
        ->back()
        ->withInput()
        ->withErrors($e->errors())
        ->with('error', 'Please correct the errors below.');

    } catch (Exception $e) {
      return redirect()
        ->back()
        ->withInput()
        ->with('error', 'Failed to create attendance plan: ' . $e->getMessage());
    }
  }


  public function create(Request $request): View
  {
    $school = Auth::user()->school;
    $studentId = $request->get('student_id');

    $student = null;
    if ($studentId) {
      $student = Student::where('school_id', $school->id)->find($studentId);
    }

    $strategies = AttendancePlan::getCommonStrategies();
    $supportTypes = AttendancePlan::getSupportTypes();
    $planTypes = AttendancePlan::getPlanTypes();

    // Any user with a role at this school can own a plan. The old filter looked for roles that do not exist here.
    $staffMembers = $school->users()
      ->whereHas('roles')
      ->with('roles:id,name')
      ->orderBy('name')
      ->get();

    return view('content.attendance.plans.create', compact(
      'student',
      'strategies',
      'supportTypes',
      'planTypes',
      'staffMembers'
    ));
  }


  public function show($id): View
  {
    $school = Auth::user()->school;

    $plan = AttendancePlan::forSchool($school->id)
      ->with(['student', 'createdBy', 'updatedBy', 'checkIns' => function ($query) {
        $query->orderBy('check_in_date', 'desc')->limit(10);
      }])
      ->findOrFail($id);

    $recentCheckIns = AttendanceCheckIn::where('student_id', $plan->student_id)
      ->where('check_in_date', '>=', now()->subDays(30))
      ->orderBy('check_in_date')
      ->get()
      ->groupBy('check_in_date')
      ->map(function ($checkIns, $date) {
        return $checkIns->first();
      });

    $attendanceTrend = $this->calculateAttendanceTrend($plan);

    return view('content.attendance.plans.show', compact(
      'plan',
      'recentCheckIns',
      'attendanceTrend'
    ));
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
    ]);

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

      $plan->markAsCompleted($validated['completion_notes'] ?? null);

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
          $plan->progress_notes . "\n\n[" . now()->format('Y-m-d H:i') . "] Status changed to {$validated['status']}: {$validated['reason']}" :
          "[" . now()->format('Y-m-d H:i') . "] Status changed to {$validated['status']}: {$validated['reason']}";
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


  public function checkIn($planId): View
  {
    $school = Auth::user()->school;

    $plan = AttendancePlan::forSchool($school->id)
      ->with(['student'])
      ->findOrFail($planId);

    // One check-in per student per day (unique index), so look it up by student, not by plan.
    $date = $this->checkInDate(request('date'));
    $todayCheckIn = AttendanceCheckIn::where('student_id', $plan->student_id)
      ->forDate($date)
      ->first();

    return view('content.attendance.plans.check-in', compact('plan', 'todayCheckIn'));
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
