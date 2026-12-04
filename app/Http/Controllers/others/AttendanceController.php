<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCheckIn;
use App\Models\AttendancePlan;
use App\Models\Classes;
use App\Models\Student;
use App\Models\StudentContact;
use App\Models\Teacher;
use App\Services\SMS\SMSService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AttendanceController extends Controller
{
  protected SMSService $smsService;

  public function __construct(SMSService $smsService)
  {
    $this->smsService = $smsService;
  }

  public function index(Request $request): View
  {
    $school = Auth::user()->school;

    // Get today's attendance stats
    $todayStats = $this->getTodayAttendanceStats($school->id);

    // Get class-wise attendance
    $classAttendance = $this->getClassAttendanceStats($school->id);

    // Get recent activities
    $recentActivities = $this->getRecentActivities($school->id);

    // Get attendance plan stats
    $stats = $this->getAttendancePlanStats($school->id);
    $improvementStats = $this->getImprovementStats($school->id);

    // Get weekly trend data for chart
    $weeklyTrend = $this->getWeeklyAttendanceTrend($school->id);

    return view('content.attendance.index', compact(
      'todayStats',
      'classAttendance',
      'recentActivities',
      'stats',
      'improvementStats',
      'weeklyTrend'
    ));
  }

  private function getTodayAttendanceStats($schoolId): array
  {
    $today = now()->toDateString();

    $totalStudents = Student::where('school_id', $schoolId)
      ->where('deactivated', false)
      ->count();

    $attendance = Attendance::where('school_id', $schoolId)
      ->whereDate('date', $today)
      ->get();

    $present = $attendance->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();
    $absent = $attendance->where('status', Attendance::STATUS_ABSENT)->count();

    return [
      'total_students' => $totalStudents,
      'present' => $present,
      'absent' => $absent,
      'attendance_rate' => $totalStudents > 0 ? round(($present / $totalStudents) * 100, 1) : 0,
    ];
  }

  private function getClassAttendanceStats($schoolId): array
  {
    $classes = Classes::where('school_id', $schoolId)
      ->with(['students' => fn($q) => $q->where('deactivated', false)])
      ->orderBy('level')
      ->orderBy('name')
      ->get();

    $today = now()->toDateString();

    return $classes->map(function ($class) use ($today) {
      $totalStudents = $class->students->count();

      $attendance = Attendance::where('class_id', $class->id)
        ->whereDate('date', $today)
        ->get();

      $present = $attendance->where('status', Attendance::STATUS_PRESENT)->count();
      $late = $attendance->where('status', Attendance::STATUS_LATE)->count();
      $absent = $attendance->where('status', Attendance::STATUS_ABSENT)->count();
      $excused = $attendance->where('status', Attendance::STATUS_EXCUSED)->count();

      // For attendance rate, count present + late as "attended"
      $attended = $present + $late;
      $rate = $totalStudents > 0 ? round(($attended / $totalStudents) * 100, 1) : 0;

      return [
        'id' => $class->id,
        'name' => $class->name,
        'level' => $class->level_name ?? $class->level,
        'total_students' => $totalStudents,
        'present' => $present,
        'late' => $late,
        'absent' => $absent,
        'excused' => $excused,
        'rate' => $rate,
      ];
    })->toArray();
  }

  private function getRecentActivities($schoolId): array
  {
    $activities = [];

    // Get recent check-ins
    $recentCheckIns = AttendanceCheckIn::whereHas('student', function ($q) use ($schoolId) {
      $q->where('school_id', $schoolId);
    })
      ->with(['student', 'checkedBy'])
      ->orderBy('created_at', 'desc')
      ->limit(5)
      ->get();

    foreach ($recentCheckIns as $checkIn) {
      $activities[] = [
        'type' => 'check-in',
        'title' => 'Daily Check-in',
        'description' => "{$checkIn->student->first_name} {$checkIn->student->surname} - {$checkIn->status}",
        'time' => $checkIn->created_at->diffForHumans(),
        'timestamp' => $checkIn->created_at,
      ];
    }

    // Get recent attendance results
    $recentAttendance = Attendance::where('school_id', $schoolId)
      ->with(['student', 'class'])
      ->orderBy('created_at', 'desc')
      ->limit(10)
      ->get();

    foreach ($recentAttendance as $attendance) {
      $statusLabel = ucfirst($attendance->status);
      $className = $attendance->class->name ?? 'Unknown';

      $activities[] = [
        'type' => 'attendance',
        'title' => "Attendance Marked - {$className}",
        'description' => "{$attendance->student->first_name} {$attendance->student->surname} marked as {$statusLabel}",
        'time' => $attendance->created_at->diffForHumans(),
        'timestamp' => $attendance->created_at,
      ];
    }

    // Sort by timestamp descending and take top 10
    usort($activities, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

    // Remove timestamp from final output and limit to 10
    return array_map(function ($activity) {
      unset($activity['timestamp']);
      return $activity;
    }, array_slice($activities, 0, 10));
  }

  private function getAttendancePlanStats($schoolId): array
  {
    $plans = AttendancePlan::forSchool($schoolId);

    return [
      'total_plans' => $plans->count(),
      'active_plans' => $plans->active()->count(),
      'overdue_plans' => $plans->overdue()->count(),
      'requiring_review' => $plans->requiringReview()->count(),
      'avg_current_rate' => round($plans->avg('current_attendance_rate') ?: 0, 2),
      'avg_target_rate' => round($plans->avg('target_attendance_rate') ?: 0, 2),
    ];
  }

  private function getImprovementStats($schoolId, Carbon $startDate = null): array
  {
    $startDate = $startDate ?: now()->subMonths(3);

    $plans = AttendancePlan::forSchool($schoolId)
      ->where('created_at', '>=', $startDate)
      ->get();

    $totalImprovement = 0;
    $plansWithImprovement = 0;

    foreach ($plans as $plan) {
      $currentRate = $plan->getCurrentAttendanceRate();
      $improvement = $currentRate - $plan->current_attendance_rate;

      if ($improvement > 0) {
        $totalImprovement += $improvement;
        $plansWithImprovement++;
      }
    }

    return [
      'total_plans' => $plans->count(),
      'plans_with_improvement' => $plansWithImprovement,
      'avg_improvement' => $plansWithImprovement > 0 ?
        round($totalImprovement / $plansWithImprovement, 2) : 0,
      'success_rate' => $plans->count() > 0 ?
        round(($plansWithImprovement / $plans->count()) * 100, 2) : 0,
    ];
  }

  /**
   * Get weekly attendance trend for charts
   */
  private function getWeeklyAttendanceTrend($schoolId): array
  {
    $days = [];
    $presentData = [];
    $absentData = [];

    // Get last 7 days
    for ($i = 6; $i >= 0; $i--) {
      $date = now()->subDays($i);
      $days[] = $date->format('D'); // Mon, Tue, etc.

      $totalStudents = Student::where('school_id', $schoolId)
        ->where('deactivated', false)
        ->count();

      $attendance = Attendance::where('school_id', $schoolId)
        ->whereDate('date', $date->toDateString())
        ->get();

      $present = $attendance->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();
      $absent = $attendance->where('status', Attendance::STATUS_ABSENT)->count();

      // Calculate percentages
      $presentData[] = $totalStudents > 0 ? round(($present / $totalStudents) * 100, 1) : 0;
      $absentData[] = $totalStudents > 0 ? round(($absent / $totalStudents) * 100, 1) : 0;
    }

    return [
      'days' => $days,
      'present' => $presentData,
      'absent' => $absentData,
    ];
  }

  /**
   * Show attendance marking interface for teachers
   */
  public function markAttendance(Request $request): View
  {
    $school = Auth::user()->school;
    $user = Auth::user();

    // Get classes this user can mark attendance for
    $classes = $this->getUserClasses($user, $school);

    $selectedClassId = $request->get('class_id', $classes->first()?->id);
    $selectedDate = $request->get('date', now()->toDateString());
    $selectedSession = $request->get('session', Attendance::SESSION_FULL_DAY);

    $attendanceData = [];
    $selectedClass = null;

    if ($selectedClassId) {
      $selectedClass = $classes->firstWhere('id', $selectedClassId);
      $attendanceData = Attendance::getClassAttendanceForDate(
        $selectedClassId,
        $selectedDate,
        $selectedSession
      );
    }

    $stats = $this->getAttendanceStats($selectedClassId, $selectedDate, $selectedSession);

    return view('content.attendance.mark', compact(
      'classes',
      'selectedClass',
      'selectedClassId',
      'selectedDate',
      'selectedSession',
      'attendanceData',
      'stats'
    ));
  }

  /**
   * Get classes a user can mark attendance for
   */
  private function getUserClasses($user, $school)
  {
    if ($user->hasRole(['admin', 'super-admin'])) {
      return Classes::where('school_id', $school->id)
        ->with(['students' => fn($q) => $q->where('deactivated', false)])
        ->orderBy('level')
        ->orderBy('name')
        ->get();
    }

    // If user is a teacher, get their assigned classes
    $teacher = Teacher::where('email', $user->email)
      ->where('school_id', $school->id)
      ->first();

    if ($teacher) {
      return Classes::whereHas('students', function ($q) {
        $q->where('deactivated', false);
      })
        ->whereIn('id', function ($query) use ($teacher) {
          $query->select('class_id')
            ->from('teacher_assignments')
            ->where('teacher_id', $teacher->id)
            ->where('status', 'active');
        })
        ->with(['students' => fn($q) => $q->where('deactivated', false)])
        ->orderBy('level')
        ->orderBy('name')
        ->get();
    }

    return collect();
  }

  /**
   * Get attendance stats for a class
   */
  private function getAttendanceStats($classId, $date, $session): array
  {
    if (!$classId) {
      return [
        'total' => 0,
        'present' => 0,
        'absent' => 0,
        'late' => 0,
        'excused' => 0,
        'unmarked' => 0,
        'attendance_rate' => 0,
      ];
    }

    $totalStudents = Student::where('class_id', $classId)
      ->where('deactivated', false)
      ->count();

    $markedAttendance = Attendance::where('class_id', $classId)
      ->whereDate('date', $date)
      ->where('session', $session)
      ->get();

    $present = $markedAttendance->where('status', Attendance::STATUS_PRESENT)->count();
    $absent = $markedAttendance->where('status', Attendance::STATUS_ABSENT)->count();
    $late = $markedAttendance->where('status', Attendance::STATUS_LATE)->count();
    $excused = $markedAttendance->where('status', Attendance::STATUS_EXCUSED)->count();
    $marked = $markedAttendance->count();
    $unmarked = $totalStudents - $marked;

    return [
      'total' => $totalStudents,
      'present' => $present,
      'absent' => $absent,
      'late' => $late,
      'excused' => $excused,
      'unmarked' => $unmarked,
      'marked' => $marked,
      'attendance_rate' => $totalStudents > 0 ? round(($present / $totalStudents) * 100, 1) : 0,
    ];
  }

  /**
   * Store bulk attendance
   */
  public function storeBulkAttendance(Request $request): JsonResponse
  {
    $validated = $request->validate([
      'class_id' => 'required|exists:classes,id',
      'date' => 'required|date',
      'session' => 'required|in:morning,afternoon,full_day',
      'attendance' => 'required|array',
      'attendance.*.student_id' => 'required|exists:students,id',
      'attendance.*.status' => 'required|in:present,absent,late,excused,half_day',
      'attendance.*.remarks' => 'nullable|string|max:500',
      'attendance.*.absence_reason' => 'nullable|string|max:500',
    ]);

    try {
      $school = Auth::user()->school;
      $class = Classes::where('school_id', $school->id)
        ->findOrFail($validated['class_id']);

      // Get or create teacher_id - MUST have a valid teacher_id
      $teacherId = $this->getTeacherIdForUser(Auth::user(), $school);

      if (!$teacherId) {
        return response()->json([
          'success' => false,
          'message' => 'No teacher found. Please add at least one teacher to the school before marking attendance.'
        ], 422);
      }

      $attendanceData = collect($validated['attendance'])->map(function ($item) use ($validated, $class, $school, $teacherId) {
        return [
          'student_id' => $item['student_id'],
          'class_id' => $class->id,
          'teacher_id' => $teacherId,
          'date' => $validated['date'],
          'session' => $validated['session'],
          'status' => $item['status'],
          'remarks' => $item['remarks'] ?? null,
          'absence_reason' => $item['absence_reason'] ?? null,
          'school_id' => $school->id,
          'marked_by' => Auth::id(),
          'is_approved' => true,
        ];
      })->toArray();

      $results = Attendance::markBulkAttendance($attendanceData);

      // Check if any failed
      if (count($results['failed']) > 0) {
        Log::warning('Some attendance records failed to save', [
          'failed' => $results['failed'],
          'class_id' => $validated['class_id']
        ]);
      }

      // Send notifications for absences
      $this->sendAbsenceNotifications($results['success'], $validated['date']);

      return response()->json([
        'success' => true,
        'message' => 'Attendance marked successfully',
        'data' => [
          'marked' => count($results['success']),
          'failed' => count($results['failed']),
        ]
      ]);

    } catch (Exception $e) {
      Log::error('Failed to mark bulk attendance', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'class_id' => $validated['class_id'] ?? null
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Failed to mark attendance: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Get teacher ID for current user
   */
  private function getTeacherIdForUser($user, $school): ?int
  {
    $teacher = Teacher::where('email', $user->email)
      ->where('school_id', $school->id)
      ->first();

    if ($teacher) {
      return $teacher->id;
    }

    // If admin, try to get first teacher, or return null
    $firstTeacher = Teacher::where('school_id', $school->id)->first();
    return $firstTeacher?->id;
  }

  /**
   * Send absence notifications
   */
  private function sendAbsenceNotifications(array $attendances, string $date): void
  {
    foreach ($attendances as $attendance) {
      if ($attendance->status === Attendance::STATUS_ABSENT && $attendance->student) {
        $this->sendAbsenceNotificationToParent($attendance->student, $attendance, $date);
      }
    }
  }

  private function sendAbsenceNotificationToParent(Student $student, Attendance $attendance, string $date): void
  {
    if (!$student->parent_guardian_contact) {
      return;
    }

    $dateFormatted = Carbon::parse($date)->format('M d, Y');
    $message = "ABSENCE ALERT: {$student->first_name} {$student->surname} was marked absent on {$dateFormatted}.";

    if ($attendance->absence_reason) {
      $message .= " Reason: {$attendance->absence_reason}.";
    }

    $message .= " Please contact the school if needed. - {$student->school->name}";

    try {
      $contact = StudentContact::create([
        'school_id' => $student->school_id,
        'student_id' => $student->id,
        'contact_type' => 'sms',
        'recipient_phone' => $student->parent_guardian_contact,
        'message' => $message,
        'status' => 'pending',
        'sent_by' => Auth::id(),
      ]);

      $result = $this->smsService->send($student->parent_guardian_contact, $message);

      if ($result['success']) {
        $contact->markAsSent($result['sid']);
      } else {
        $contact->markAsFailed($result['error']);
      }

    } catch (Exception $e) {
      Log::error('Failed to send absence notification', [
        'student_id' => $student->id,
        'error' => $e->getMessage()
      ]);
    }
  }

  /**
   * Quick mark all present
   */
  public function quickMarkAllPresent(Request $request): JsonResponse
  {
    $validated = $request->validate([
      'class_id' => 'required|exists:classes,id',
      'date' => 'required|date',
      'session' => 'required|in:morning,afternoon,full_day',
    ]);

    try {
      $school = Auth::user()->school;
      $class = Classes::where('school_id', $school->id)
        ->findOrFail($validated['class_id']);

      $students = Student::where('class_id', $class->id)
        ->where('deactivated', false)
        ->get();

      $teacherId = $this->getTeacherIdForUser(Auth::user(), $school);

      $attendanceData = $students->map(function ($student) use ($validated, $class, $school, $teacherId) {
        return [
          'student_id' => $student->id,
          'class_id' => $class->id,
          'teacher_id' => $teacherId,
          'date' => $validated['date'],
          'session' => $validated['session'],
          'status' => Attendance::STATUS_PRESENT,
          'school_id' => $school->id,
          'marked_by' => Auth::id(),
          'is_approved' => true,
        ];
      })->toArray();

      $results = Attendance::markBulkAttendance($attendanceData);

      return response()->json([
        'success' => true,
        'message' => 'All students marked present',
        'data' => [
          'marked' => count($results['success']),
        ]
      ]);

    } catch (Exception $e) {
      Log::error('Failed to quick mark all present', [
        'error' => $e->getMessage(),
        'class_id' => $validated['class_id']
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Failed to mark attendance: ' . $e->getMessage()
      ], 500);
    }
  }

  public function plan($id): View
  {
    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)->findOrFail($id);

    $existingPlans = AttendancePlan::forStudent($student->id)
      ->with(['createdBy', 'updatedBy'])
      ->orderBy('created_at', 'desc')
      ->take(5)
      ->get();

    $attendanceStats = $this->calculateStudentAttendanceStats($student->id, 30);

    $strategies = AttendancePlan::getCommonStrategies();
    $supportTypes = AttendancePlan::getSupportTypes();
    $planTypes = AttendancePlan::getPlanTypes();

    return view('content.attendance.plan', compact(
      'student',
      'existingPlans',
      'attendanceStats',
      'strategies',
      'supportTypes',
      'planTypes'
    ));
  }

  private function calculateStudentAttendanceStats($studentId, $days = 30): array
  {
    $startDate = now()->subDays($days);

    $records = Attendance::where('student_id', $studentId)
      ->where('date', '>=', $startDate)
      ->get();

    $totalDays = $records->count();
    $presentDays = $records->whereIn('status', ['present', 'late'])->count();
    $absentDays = $records->where('status', 'absent')->count();
    $excusedDays = $records->where('status', 'excused')->count();

    return [
      'total_days' => $totalDays,
      'present_days' => $presentDays,
      'absent_days' => $absentDays,
      'excused_days' => $excusedDays,
      'attendance_rate' => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0,
      'period_days' => $days,
    ];
  }

  public function createPlan(Request $request, $id): RedirectResponse
  {
    $validated = $request->validate([
      'current_attendance_rate' => 'required|numeric|min:0|max:100',
      'target_attendance_rate' => 'required|numeric|min:0|max:100|gt:current_attendance_rate',
      'plan_type' => 'required|in:improvement,monitoring,intervention,reintegration,early_warning',
      'issues_identified' => 'required|string|max:2000',
      'strategies' => 'nullable|array',
      'support_required' => 'nullable|array',
      'parent_contacted' => 'boolean',
      'contact_method' => 'nullable|in:phone,email,meeting,home_visit,letter',
      'contact_date' => 'nullable|date',
      'follow_up_required' => 'boolean',
      'next_review_date' => 'required|date|after:today',
      'start_date' => 'required|date',
      'end_date' => 'nullable|date|after:start_date',
      'notes' => 'nullable|string|max:500'
    ]);

    try {
      $school = Auth::user()->school;
      $student = Student::where('school_id', $school->id)->findOrFail($id);

      $plan = AttendancePlan::create([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'current_attendance_rate' => $validated['current_attendance_rate'],
        'target_attendance_rate' => $validated['target_attendance_rate'],
        'plan_type' => $validated['plan_type'],
        'issues_identified' => $validated['issues_identified'],
        'strategies' => $validated['strategies'] ?? [],
        'support_required' => $validated['support_required'] ?? [],
        'parent_contacted' => $validated['parent_contacted'] ?? false,
        'contact_method' => $validated['contact_method'] ?? null,
        'contact_date' => $validated['contact_date'] ?? null,
        'follow_up_required' => $validated['follow_up_required'] ?? true,
        'next_review_date' => $validated['next_review_date'],
        'start_date' => $validated['start_date'],
        'end_date' => $validated['end_date'] ?? null,
        'progress_notes' => $validated['notes'] ?? null,
        'status' => 'active',
        'created_by' => Auth::id(),
      ]);

      if ($validated['current_attendance_rate'] < 75) {
        $this->sendAttendanceConcernNotification($student, $plan);
      }

      Log::info('Attendance plan created', [
        'student_id' => $student->id,
        'plan_id' => $plan->id,
        'target_rate' => $validated['target_attendance_rate']
      ]);

      return redirect()
        ->route('students.attendance.plan', $student->id)
        ->with('success', 'Attendance improvement plan created successfully for ' . $student->first_name . ' ' . $student->surname);

    } catch (Exception $e) {
      Log::error('Error creating attendance plan', [
        'error' => $e->getMessage(),
        'student_id' => $id
      ]);

      return redirect()
        ->back()
        ->withInput()
        ->with('error', 'Failed to create attendance plan. Please try again.');
    }
  }

  private function sendAttendanceConcernNotification(Student $student, AttendancePlan $plan): void
  {
    if (!$student->parent_guardian_contact) {
      return;
    }

    $message = "ATTENDANCE CONCERN: {$student->first_name} {$student->surname}'s attendance rate is {$plan->current_attendance_rate}%. We have created an improvement plan. Please contact the school for details. - {$student->school->name}";

    try {
      $contact = StudentContact::create([
        'school_id' => $student->school_id,
        'student_id' => $student->id,
        'contact_type' => 'sms',
        'recipient_phone' => $student->parent_guardian_contact,
        'message' => $message,
        'status' => 'pending',
        'sent_by' => Auth::id(),
      ]);

      $result = $this->smsService->send($student->parent_guardian_contact, $message);

      if ($result['success']) {
        $contact->markAsSent($result['sid']);
      } else {
        $contact->markAsFailed($result['error']);
      }

    } catch (Exception $e) {
      Log::error('Failed to send attendance concern notification', [
        'student_id' => $student->id,
        'error' => $e->getMessage()
      ]);
    }
  }

  public function dailyCheckIn(Request $request): View
  {
    $school = Auth::user()->school;
    $date = $request->get('date', now()->toDateString());

    $studentsWithPlans = AttendancePlan::forSchool($school->id)
      ->active()
      ->with(['student.class'])
      ->get()
      ->map(function ($plan) use ($date) {
        $existingCheckIn = AttendanceCheckIn::where('attendance_plan_id', $plan->id)
          ->forDate(Carbon::parse($date))
          ->first();

        $plan->today_check_in = $existingCheckIn;
        return $plan;
      });

    return view('content.attendance.daily-check-in', compact('studentsWithPlans', 'date'));
  }


  public function storeCheckIn(Request $request): JsonResponse
  {
    $validated = $request->validate([
      'plan_id' => 'required|exists:attendance_plans,id',
      'status' => 'required|in:present,absent,late,excused',
      'check_in_time' => 'nullable|date_format:H:i',
      'reason_for_absence' => 'nullable|string|max:500',
      'follow_up_action' => 'nullable|in:none,parent_call,home_visit,counseling,meeting,support_services,send_sms,counselor_referral',
      'notes' => 'nullable|string|max:1000',
    ]);

    // Default follow_up_action if not provided
    $validated['follow_up_action'] = $validated['follow_up_action'] ?? 'none';

    try {
      $school = Auth::user()->school;
      $plan = AttendancePlan::forSchool($school->id)->findOrFail($validated['plan_id']);

      $existingCheckIn = AttendanceCheckIn::where('attendance_plan_id', $validated['plan_id'])
        ->forDate(now())
        ->first();

      $checkInData = [
        'attendance_plan_id' => $validated['plan_id'],
        'student_id' => $plan->student_id,
        'check_in_date' => now()->toDateString(),
        'status' => $validated['status'],
        'reason_for_absence' => $validated['reason_for_absence'],
        'follow_up_action' => $validated['follow_up_action'],
        'notes' => $validated['notes'],
        'checked_by' => Auth::id(),
      ];

      if ($validated['check_in_time']) {
        $checkInData['check_in_time'] = now()->toDateString() . ' ' . $validated['check_in_time'];
      }

      if ($existingCheckIn) {
        $existingCheckIn->update($checkInData);
        $checkIn = $existingCheckIn;
      } else {
        $checkIn = AttendanceCheckIn::create($checkInData);
      }

      $this->syncWithExistingAttendance($plan->student, $validated);

      if ($validated['status'] === 'absent' && $validated['follow_up_action'] !== 'none') {
        $this->sendAbsenceNotification($plan->student, $checkIn);
      }

      return response()->json([
        'success' => true,
        'message' => 'Check-in recorded successfully',
        'checkIn' => $checkIn->load(['checkedBy'])
      ]);

    } catch (Exception $e) {
      Log::error('Failed to record attendance check-in', [
        'error' => $e->getMessage(),
        'plan_id' => $validated['plan_id']
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Failed to record check-in: ' . $e->getMessage()
      ], 500);
    }
  }

  private function syncWithExistingAttendance(Student $student, array $checkInData): void
  {
    Attendance::updateOrCreate(
      [
        'student_id' => $student->id,
        'date' => now()->toDateString(),
        'school_id' => $student->school_id,
      ],
      [
        'class_id' => $student->class_id,
        'teacher_id' => $student->class->teachers()->first()?->id,
        'status' => $checkInData['status'],
        'check_in_time' => $checkInData['check_in_time'] ?
          Carbon::parse($checkInData['check_in_time'])->format('H:i:s') : null,
        'remarks' => $checkInData['notes'],
        'absence_reason' => $checkInData['reason_for_absence'],
        'marked_by' => Auth::id(),
        'updated_by' => Auth::id(),
      ]
    );
  }

  private function sendAbsenceNotification(Student $student, AttendanceCheckIn $checkIn): void
  {
    if (!$student->parent_guardian_contact) {
      return;
    }

    $message = "ABSENCE ALERT: {$student->first_name} {$student->surname} was absent from school today (" . now()->format('M d, Y') . ").";

    if ($checkIn->reason_for_absence) {
      $message .= " Reason: {$checkIn->reason_for_absence}.";
    }

    $message .= " Please contact the school if this is unexpected. - {$student->school->name}";

    try {
      $contact = StudentContact::create([
        'school_id' => $student->school_id,
        'student_id' => $student->id,
        'contact_type' => 'sms',
        'recipient_phone' => $student->parent_guardian_contact,
        'message' => $message,
        'status' => 'pending',
        'sent_by' => Auth::id(),
      ]);

      $result = $this->smsService->send($student->parent_guardian_contact, $message);

      if ($result['success']) {
        $contact->markAsSent($result['sid']);
      } else {
        $contact->markAsFailed($result['error']);
      }

    } catch (Exception $e) {
      Log::error('Failed to send absence notification', [
        'student_id' => $student->id,
        'error' => $e->getMessage()
      ]);
    }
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

    $planStats = $this->getAttendancePlanStats($school->id);
    $improvementStats = $this->getImprovementStats($school->id, $startDate);

    $overallStats = $this->getOverallAttendanceStats($school->id, $startDate);

    return response()->json([
      'plans' => $planStats,
      'improvement' => $improvementStats,
      'overall' => $overallStats,
      'period' => $period
    ]);
  }

  private function getOverallAttendanceStats($schoolId, Carbon $startDate): array
  {
    $totalRecords = Attendance::where('school_id', $schoolId)
      ->where('date', '>=', $startDate)
      ->count();

    $presentRecords = Attendance::where('school_id', $schoolId)
      ->where('date', '>=', $startDate)
      ->whereIn('status', ['present', 'late'])
      ->count();

    return [
      'total_records' => $totalRecords,
      'present_records' => $presentRecords,
      'overall_rate' => $totalRecords > 0 ?
        round(($presentRecords / $totalRecords) * 100, 2) : 0,
    ];
  }

  // ============================================
  // CALENDAR VIEW METHODS
  // ============================================

  /**
   * Calendar view page
   */
  public function calendar(): View
  {
    $school = Auth::user()->school;

    $classes = Classes::where('school_id', $school->id)
      ->orderBy('level')
      ->orderBy('name')
      ->get();

    return view('content.attendance.calender', compact('classes'));
  }

  /**
   * Get calendar data for date range
   */
  public function calendarData(Request $request): JsonResponse
  {
    $school = Auth::user()->school;
    $startDate = $request->get('start');
    $endDate = $request->get('end');
    $classId = $request->get('class_id', 'all');

    $data = [];
    $current = Carbon::parse($startDate);
    $end = Carbon::parse($endDate);

    while ($current->lte($end)) {
      // Skip weekends
      if ($current->isWeekend()) {
        $current->addDay();
        continue;
      }

      $query = Attendance::where('school_id', $school->id)
        ->whereDate('date', $current->toDateString());

      if ($classId !== 'all') {
        $query->where('class_id', $classId);
      }

      $attendance = $query->get();
      $total = $attendance->count();
      $present = $attendance->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();

      if ($total > 0) {
        $data[] = [
          'date' => $current->toDateString(),
          'total' => $total,
          'present' => $present,
          'absent' => $attendance->where('status', Attendance::STATUS_ABSENT)->count(),
          'rate' => round(($present / $total) * 100, 1),
        ];
      }

      $current->addDay();
    }

    return response()->json($data);
  }

  /**
   * Get day details for calendar modal
   */
  public function calendarDay(Request $request): JsonResponse
  {
    $school = Auth::user()->school;
    $date = $request->get('date');
    $classFilter = $request->get('class_id', 'all');

    $query = Attendance::where('school_id', $school->id)
      ->whereDate('date', $date);

    if ($classFilter !== 'all') {
      $query->where('class_id', $classFilter);
    }

    $attendance = $query->get();

    $total = $attendance->count();
    $present = $attendance->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();
    $absent = $attendance->where('status', Attendance::STATUS_ABSENT)->count();

    // Get class breakdown
    $classes = Classes::where('school_id', $school->id)
      ->orderBy('level')
      ->orderBy('name')
      ->get()
      ->map(function ($class) use ($date) {
        $classAttendance = Attendance::where('class_id', $class->id)
          ->whereDate('date', $date)
          ->get();

        $classTotal = $classAttendance->count();
        $classPresent = $classAttendance->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();
        $classAbsent = $classAttendance->where('status', Attendance::STATUS_ABSENT)->count();

        return [
          'id' => $class->id,
          'name' => $class->level_name . ' ' . $class->name,
          'total' => $classTotal,
          'present' => $classPresent,
          'absent' => $classAbsent,
          'rate' => $classTotal > 0 ? round(($classPresent / $classTotal) * 100, 1) : 0,
        ];
      })
      ->filter(fn($c) => $c['total'] > 0)
      ->values();

    return response()->json([
      'date' => $date,
      'total' => $total,
      'present' => $present,
      'absent' => $absent,
      'rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
      'classes' => $classes,
    ]);
  }

  /**
   * Get month summary for calendar sidebar
   */
  public function calendarSummary(Request $request): JsonResponse
  {
    $school = Auth::user()->school;
    $startDate = $request->get('start');
    $endDate = $request->get('end');
    $classId = $request->get('class_id', 'all');

    $query = Attendance::where('school_id', $school->id)
      ->whereBetween('date', [$startDate, $endDate]);

    if ($classId !== 'all') {
      $query->where('class_id', $classId);
    }

    $attendance = $query->get();

    // Group by date to calculate daily rates
    $dailyData = $attendance->groupBy(fn($a) => $a->date->format('Y-m-d'))
      ->map(function ($dayRecords) {
        $total = $dayRecords->count();
        $present = $dayRecords->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();
        return $total > 0 ? round(($present / $total) * 100, 1) : 0;
      });

    $schoolDays = $dailyData->count();
    $avgRate = $schoolDays > 0 ? round($dailyData->avg(), 1) : 0;
    $perfectDays = $dailyData->filter(fn($rate) => $rate >= 95)->count();
    $lowDays = $dailyData->filter(fn($rate) => $rate < 80 && $rate > 0)->count();

    return response()->json([
      'school_days' => $schoolDays,
      'avg_rate' => $avgRate,
      'perfect_days' => $perfectDays,
      'low_days' => $lowDays,
    ]);
  }

  /**
   * Get attendance alerts for calendar sidebar
   */
  public function calendarAlerts(): JsonResponse
  {
    $school = Auth::user()->school;
    $alerts = [];

    // Check for classes with low attendance today
    $today = now()->toDateString();
    $classes = Classes::where('school_id', $school->id)->get();

    foreach ($classes as $class) {
      $attendance = Attendance::where('class_id', $class->id)
        ->whereDate('date', $today)
        ->get();

      $total = $attendance->count();
      if ($total > 0) {
        $present = $attendance->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();
        $rate = round(($present / $total) * 100, 1);

        if ($rate < 80) {
          $alerts[] = [
            'type' => 'danger',
            'icon' => 'bx-error',
            'title' => $class->level_name . ' ' . $class->name,
            'message' => "Low attendance today: {$rate}%",
          ];
        }
      }
    }

    // Check for students with chronic absence
    $chronicAbsent = AttendancePlan::forSchool($school->id)
      ->active()
      ->where('current_attendance_rate', '<', 75)
      ->count();

    if ($chronicAbsent > 0) {
      $alerts[] = [
        'type' => 'warning',
        'icon' => 'bx-user-x',
        'title' => 'Chronic Absenteeism',
        'message' => "{$chronicAbsent} students with attendance below 75%",
      ];
    }

    // Check for plans requiring review
    $reviewDue = AttendancePlan::forSchool($school->id)
      ->active()
      ->where('next_review_date', '<=', now()->toDateString())
      ->count();

    if ($reviewDue > 0) {
      $alerts[] = [
        'type' => 'info',
        'icon' => 'bx-calendar-check',
        'title' => 'Reviews Due',
        'message' => "{$reviewDue} attendance plans need review",
      ];
    }

    return response()->json(['alerts' => $alerts]);
  }

}
