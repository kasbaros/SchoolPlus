<?php

namespace App\Services\dashboard;

use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Result;
use App\Models\Student;
use App\Models\Term;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentMetricsService
{
  protected int $schoolId;
  protected ?Term $currentTerm;

  public function __construct()
  {
    $this->schoolId = Auth::user()->school_id ?? 0;
    $this->currentTerm = Term::where('school_id', $this->schoolId)
      ->where('is_current', true)
      ->first();
  }

  /**
   * Set school ID (useful for testing or explicit context)
   */
  public function setSchoolId(int $schoolId): self
  {
    $this->schoolId = $schoolId;
    $this->currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', true)
      ->first();
    return $this;
  }

  /**
   * Get today's attendance percentage (legacy method name for backward compatibility)
   */
  public function attendancePercentage(): float
  {
    return $this->todayAttendancePercentage();
  }

  /**
   * Get today's attendance percentage
   */
  public function todayAttendancePercentage(): float
  {
    $totalStudents = $this->totalStudents();

    if ($totalStudents === 0) {
      return 0;
    }

    $presentToday = Attendance::where('school_id', $this->schoolId)
      ->whereDate('date', Carbon::today())
      ->whereIn('status', [
        Attendance::STATUS_PRESENT,
        Attendance::STATUS_LATE
      ])
      ->distinct('student_id')
      ->count('student_id');

    return round(($presentToday / $totalStudents) * 100, 1);
  }

  /**
   * Get total active students count
   */
  public function totalStudents(): int
  {
    return Student::where('school_id', $this->schoolId)
      ->where('deactivated', 0)
      ->where(function ($query) {
        $query->where('alumni', 0)
          ->orWhereNull('alumni');
      })
      ->count();
  }

  /**
   * Get class-specific metrics
   */
  public function classMetrics(int $classId): array
  {
    $class = Classes::withCount([
      'students',
      'students as male_count' => fn($q) => $q->where('gender', 'Male')->where('deactivated', 0),
      'students as female_count' => fn($q) => $q->where('gender', 'Female')->where('deactivated', 0),
    ])->find($classId);

    if (!$class) {
      return [];
    }

    // Get attendance stats for this class (last 30 days)
    $attendanceStats = $this->getClassAttendanceStats($classId, 30);

    // Get today's attendance by gender
    $todayByGender = $this->classAttendanceByGender($classId);

    // Get subject performance for this class
    $subjectPerformance = $this->subjectPerformance(null, $classId);

    // Get most absent students in this class
    $mostAbsent = $this->mostAbsentStudents(30, $classId, 5);

    // Get at-risk students in this class
    $atRisk = $this->studentsAtRisk(75, 30, $classId, 5);

    return [
      'class' => [
        'id' => $class->id,
        'name' => $class->name_level ?? $class->name,
        'total_students' => $class->students_count,
        'males' => $class->male_count,
        'females' => $class->female_count,
      ],
      'attendance' => array_merge($attendanceStats, [
        'today_by_gender' => $todayByGender,
      ]),
      'performance' => $subjectPerformance,
      'most_absent' => $mostAbsent,
      'at_risk' => $atRisk,
    ];
  }

  /**
   * Get class attendance statistics
   */
  public function getClassAttendanceStats(int $classId, int $days = 30): array
  {
    $startDate = Carbon::now()->subDays($days);

    $stats = Attendance::where('class_id', $classId)
      ->where('school_id', $this->schoolId)
      ->where('date', '>=', $startDate)
      ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused
            ")
      ->first();

    $rate = ($stats->total ?? 0) > 0
      ? round((($stats->present ?? 0) / $stats->total) * 100, 1)
      : 0;

    return [
      'rate' => $rate,
      'total_records' => (int)($stats->total ?? 0),
      'present' => (int)($stats->present ?? 0),
      'absent' => (int)($stats->absent ?? 0),
      'late' => (int)($stats->late ?? 0),
      'excused' => (int)($stats->excused ?? 0),
      'period_days' => $days,
    ];
  }

  /**
   * Get today's attendance by gender for a specific class
   */
  public function classAttendanceByGender(int $classId): array
  {
    $attendance = Attendance::where('attendance.class_id', $classId)
      ->where('attendance.school_id', $this->schoolId)
      ->whereDate('attendance.date', Carbon::today())
      ->whereIn('attendance.status', [
        Attendance::STATUS_PRESENT,
        Attendance::STATUS_LATE
      ])
      ->join('students', 'attendance.student_id', '=', 'students.id')
      ->selectRaw("students.gender, COUNT(DISTINCT attendance.student_id) as count")
      ->groupBy('students.gender')
      ->pluck('count', 'gender')
      ->toArray();

    // Get class totals by gender
    $totals = Student::where('class_id', $classId)
      ->where('deactivated', false)
      ->selectRaw("
                SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male,
                SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female
            ")
      ->first();

    $maleTotal = (int)($totals->male ?? 0);
    $femaleTotal = (int)($totals->female ?? 0);
    $malePresent = $attendance['Male'] ?? 0;
    $femalePresent = $attendance['Female'] ?? 0;

    return [
      'male' => [
        'present' => $malePresent,
        'total' => $maleTotal,
        'percentage' => $maleTotal > 0
          ? round(($malePresent / $maleTotal) * 100, 1)
          : 0
      ],
      'female' => [
        'present' => $femalePresent,
        'total' => $femaleTotal,
        'percentage' => $femaleTotal > 0
          ? round(($femalePresent / $femaleTotal) * 100, 1)
          : 0
      ],
      'is_marked' => ($malePresent + $femalePresent) > 0
    ];
  }

  /**
   * Get best and worst performing subjects
   */
  public function subjectPerformance(?int $examId = null, ?int $classId = null): array
  {
    $grades = $this->averageGrades($examId, $classId);

    if ($grades->isEmpty()) {
      return [
        'best' => null,
        'worst' => null,
        'all' => []
      ];
    }

    $best = $grades->first();
    $worst = $grades->last();

    return [
      'best' => [
        'subject_id' => $best->subject_id,
        'name' => $best->subject,
        'code' => $best->subject_code,
        'average' => (float)$best->avg_score,
      ],
      'worst' => [
        'subject_id' => $worst->subject_id,
        'name' => $worst->subject,
        'code' => $worst->subject_code,
        'average' => (float)$worst->avg_score,
      ],
      'all' => $grades->map(function ($g) {
        return [
          'subject_id' => $g->subject_id,
          'name' => $g->subject,
          'code' => $g->subject_code,
          'average' => (float)$g->avg_score,
          'entries' => $g->entries,
        ];
      })->values()->all()
    ];
  }

  /**
   * Get average grades by subject (replaces old averageGrades method)
   * Uses results table instead of grading_scales
   */
  public function averageGrades(?int $examId = null, ?int $classId = null): Collection
  {
    $query = Result::where('results.school_id', $this->schoolId)
      ->whereNotNull('results.score')
      ->join('subjects', 'results.subject_id', '=', 'subjects.id');

    if ($examId) {
      $query->where('results.exam_id', $examId);
    }

    if ($classId) {
      $query->where('results.class_id', $classId);
    }

    return $query->select([
      'subjects.id as subject_id',
      'subjects.name as subject',
      'subjects.code as subject_code',
      DB::raw('ROUND(AVG(results.score), 1) as avg_score'),
      DB::raw('COUNT(*) as entries')
    ])
      ->groupBy('subjects.id', 'subjects.name', 'subjects.code')
      ->orderByDesc('avg_score')
      ->get();
  }

  /**
   * Get most absent students (school-wide or by class)
   */
  public function mostAbsentStudents(int $days = 30, ?int $classId = null, int $limit = 5): Collection
  {
    $startDate = Carbon::now()->subDays($days);

    $query = DB::table('attendance')
      ->join('students', 'attendance.student_id', '=', 'students.id')
      ->where('attendance.school_id', $this->schoolId)
      ->where('attendance.date', '>=', $startDate)
      ->where('students.deactivated', false);

    if ($classId) {
      $query->where('attendance.class_id', $classId);
    }

    return $query->select([
      'students.id',
      'students.first_name',
      'students.surname',
      'students.student_code',
      DB::raw('COUNT(*) as total_days'),
      DB::raw("SUM(CASE WHEN attendance.status = 'absent' THEN 1 ELSE 0 END) as absent_days"),
      DB::raw("SUM(CASE WHEN attendance.status IN ('present', 'late') THEN 1 ELSE 0 END) as present_days")
    ])
      ->groupBy('students.id', 'students.first_name', 'students.surname', 'students.student_code')
      ->havingRaw('SUM(CASE WHEN attendance.status = \'absent\' THEN 1 ELSE 0 END) > 0')
      ->orderByDesc('absent_days')
      ->limit($limit)
      ->get()
      ->map(function ($student) {
        $attendanceRate = $student->total_days > 0
          ? round(($student->present_days / $student->total_days) * 100, 1)
          : 0;

        return [
          'id' => $student->id,
          'name' => $student->first_name . ' ' . $student->surname,
          'code' => $student->student_code,
          'absent_days' => (int)$student->absent_days,
          'attendance_rate' => $attendanceRate,
        ];
      });
  }

  /**
   * Get students at risk (attendance below threshold)
   */
  public function studentsAtRisk(float $threshold = 75, int $days = 30, ?int $classId = null, int $limit = 5): Collection
  {
    $startDate = Carbon::now()->subDays($days);

    $query = DB::table('attendance')
      ->join('students', 'attendance.student_id', '=', 'students.id')
      ->where('attendance.school_id', $this->schoolId)
      ->where('attendance.date', '>=', $startDate)
      ->where('students.deactivated', false);

    if ($classId) {
      $query->where('attendance.class_id', $classId);
    }

    return $query->select([
      'students.id',
      'students.first_name',
      'students.surname',
      'students.student_code',
      DB::raw('COUNT(*) as total_days'),
      DB::raw("SUM(CASE WHEN attendance.status IN ('present', 'late') THEN 1 ELSE 0 END) as present_days")
    ])
      ->groupBy('students.id', 'students.first_name', 'students.surname', 'students.student_code')
      ->havingRaw('COUNT(*) > 0 AND (SUM(CASE WHEN attendance.status IN (\'present\', \'late\') THEN 1 ELSE 0 END) * 100.0 / COUNT(*)) < ?', [$threshold])
      ->orderByRaw('(SUM(CASE WHEN attendance.status IN (\'present\', \'late\') THEN 1 ELSE 0 END) * 100.0 / COUNT(*)) ASC')
      ->limit($limit)
      ->get()
      ->map(function ($student) {
        $attendanceRate = $student->total_days > 0
          ? round(($student->present_days / $student->total_days) * 100, 1)
          : 0;

        return [
          'id' => $student->id,
          'name' => $student->first_name . ' ' . $student->surname,
          'code' => $student->student_code,
          'attendance_rate' => $attendanceRate,
        ];
      });
  }

  /**
   * Get dashboard summary (all key metrics)
   */
  public function dashboardSummary(): array
  {
    return [
      'students' => [
        'total' => $this->totalStudents(),
        'by_gender' => $this->studentsByGender(),
      ],
      'attendance' => [
        'today_percentage' => $this->todayAttendancePercentage(),
        'today_breakdown' => $this->todayAttendanceBreakdown(),
        'today_by_gender' => $this->todayAttendanceByGender(),
        'term_rate' => $this->termAttendanceRate(),
      ],
      'performance' => $this->subjectPerformance(),
      'alerts' => [
        'most_absent' => $this->mostAbsentStudents(30, null, 5),
        'at_risk' => $this->studentsAtRisk(75, 30, null, 5),
      ],
      'term' => $this->currentTerm ? [
        'id' => $this->currentTerm->id,
        'name' => $this->currentTerm->name,
      ] : null,
    ];
  }

  /**
   * Get students by gender
   */
  public function studentsByGender(): array
  {
    $counts = Student::where('school_id', $this->schoolId)
      ->where('deactivated', false)
      ->where(function ($query) {
        $query->where('alumni', false)->orWhereNull('alumni');
      })
      ->selectRaw("
                SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male,
                SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female
            ")
      ->first();

    return [
      'male' => (int)($counts->male ?? 0),
      'female' => (int)($counts->female ?? 0),
    ];
  }

  /**
   * Get today's attendance breakdown by status
   */
  public function todayAttendanceBreakdown(): array
  {
    $attendance = Attendance::where('school_id', $this->schoolId)
      ->whereDate('date', Carbon::today())
      ->selectRaw("status, COUNT(DISTINCT student_id) as count")
      ->groupBy('status')
      ->pluck('count', 'status')
      ->toArray();

    return [
      'present' => $attendance[Attendance::STATUS_PRESENT] ?? 0,
      'absent' => $attendance[Attendance::STATUS_ABSENT] ?? 0,
      'late' => $attendance[Attendance::STATUS_LATE] ?? 0,
      'excused' => $attendance[Attendance::STATUS_EXCUSED] ?? 0,
    ];
  }

  /**
   * Get today's attendance by gender
   */
  public function todayAttendanceByGender(): array
  {
    $attendance = Attendance::where('attendance.school_id', $this->schoolId)
      ->whereDate('attendance.date', Carbon::today())
      ->whereIn('attendance.status', [
        Attendance::STATUS_PRESENT,
        Attendance::STATUS_LATE
      ])
      ->join('students', 'attendance.student_id', '=', 'students.id')
      ->selectRaw("students.gender, COUNT(DISTINCT attendance.student_id) as count")
      ->groupBy('students.gender')
      ->pluck('count', 'gender')
      ->toArray();

    $totalByGender = $this->studentsByGender();

    return [
      'male' => [
        'present' => $attendance['Male'] ?? 0,
        'total' => $totalByGender['male'],
        'percentage' => $totalByGender['male'] > 0
          ? round((($attendance['Male'] ?? 0) / $totalByGender['male']) * 100, 1)
          : 0
      ],
      'female' => [
        'present' => $attendance['Female'] ?? 0,
        'total' => $totalByGender['female'],
        'percentage' => $totalByGender['female'] > 0
          ? round((($attendance['Female'] ?? 0) / $totalByGender['female']) * 100, 1)
          : 0
      ],
      'is_marked' => ($attendance['Male'] ?? 0) + ($attendance['Female'] ?? 0) > 0
    ];
  }

  /**
   * Get term attendance rate
   */
  public function termAttendanceRate(): float
  {
    if (!$this->currentTerm) {
      return 0;
    }

    $totalRecords = Attendance::where('school_id', $this->schoolId)
      ->whereBetween('date', [
        $this->currentTerm->start_date,
        $this->currentTerm->end_date ?? Carbon::today()
      ])
      ->count();

    if ($totalRecords === 0) {
      return 0;
    }

    $presentRecords = Attendance::where('school_id', $this->schoolId)
      ->whereBetween('date', [
        $this->currentTerm->start_date,
        $this->currentTerm->end_date ?? Carbon::today()
      ])
      ->whereIn('status', [
        Attendance::STATUS_PRESENT,
        Attendance::STATUS_LATE
      ])
      ->count();

    return round(($presentRecords / $totalRecords) * 100, 1);
  }
}
