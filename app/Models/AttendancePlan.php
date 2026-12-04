<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendancePlan extends Model
{
  use HasFactory;

  protected $fillable = [
    'school_id',
    'student_id',
    'current_attendance_rate',
    'target_attendance_rate',
    'plan_type',
    'issues_identified',
    'strategies',
    'support_required',
    'parent_contacted',
    'contact_method',
    'contact_date',
    'follow_up_required',
    'next_review_date',
    'status',
    'progress_notes',
    'start_date',
    'end_date',
    'created_by',
    'updated_by',
  ];

  protected $casts = [
    'strategies' => 'array',
    'support_required' => 'array',
    'parent_contacted' => 'boolean',
    'follow_up_required' => 'boolean',
    'contact_date' => SafeDateCast::class,
    'next_review_date' => SafeDateCast::class,
    'start_date' => SafeDateCast::class,
    'end_date' => SafeDateCast::class,
    'current_attendance_rate' => 'decimal:2',
    'target_attendance_rate' => 'decimal:2',
  ];


  public static function getPlanTypes(): array
  {
    return [
      'improvement' => 'Attendance Improvement',
      'monitoring' => 'Close Monitoring',
      'intervention' => 'Intensive Intervention',
      'reintegration' => 'Reintegration Support',
      'early_warning' => 'Early Warning System',
    ];
  }

  public static function getCommonStrategies(): array
  {
    return [
      'daily_check_in' => 'Daily Check-in with Student',
      'parent_meeting' => 'Regular Parent Meetings',
      'peer_support' => 'Peer Support System',
      'schedule_adjustment' => 'Schedule Adjustment',
      'transport_support' => 'Transportation Support',
      'counseling' => 'Counseling Services',
      'reward_system' => 'Attendance Reward System',
      'mentoring' => 'Staff Mentoring',
      'home_visits' => 'Home Visits',
      'flexible_timing' => 'Flexible Timing Arrangements',
    ];
  }

  public static function getSupportTypes(): array
  {
    return [
      'academic_support' => 'Academic Support',
      'emotional_support' => 'Emotional Support',
      'financial_assistance' => 'Financial Assistance',
      'transport_assistance' => 'Transport Assistance',
      'health_support' => 'Health Support',
      'family_support' => 'Family Support Services',
      'career_guidance' => 'Career Guidance',
      'social_services' => 'Social Services Referral',
    ];
  }

  public static function getSchoolStats($schoolId): array
  {
    // A fresh query per figure: scopes change the builder they are called on, so reusing one compounds the filters.
    $base = fn () => self::forSchool($schoolId);

    return [
      'total_plans' => $base()->count(),
      'active_plans' => $base()->active()->count(),
      'overdue_plans' => $base()->overdue()->count(),
      'requiring_review' => $base()->active()->requiringReview()->count(),
      'avg_current_rate' => round($base()->avg('current_attendance_rate') ?: 0, 2),
      'avg_target_rate' => round($base()->avg('target_attendance_rate') ?: 0, 2),
    ];
  }

  public static function getImprovementStats($schoolId, Carbon $startDate = null): array
  {
    $startDate = $startDate ?: now()->subMonths(3);

    $plans = self::forSchool($schoolId)
      ->where('created_at', '>=', $startDate)
      ->get();

    // One grouped query for every plan's attendance since its start date, instead of two queries per plan.
    $counts = collect();
    if ($plans->isNotEmpty()) {
      $counts = DB::table('attendance_plans as p')
        ->join('attendance as a', function ($join) {
          $join->on('a.student_id', '=', 'p.student_id')
            ->on('a.school_id', '=', 'p.school_id')
            ->whereColumn('a.date', '>=', 'p.start_date')
            ->where('a.date', '<=', now())
            ->whereNull('a.deleted_at');
        })
        ->whereIn('p.id', $plans->pluck('id'))
        ->groupBy('p.id')
        ->selectRaw("p.id, COUNT(a.id) as total, SUM(a.status IN ('present','late')) as attended")
        ->get()
        ->keyBy('id');
    }

    $totalImprovement = 0;
    $plansWithImprovement = 0;

    foreach ($plans as $plan) {
      $row = $counts->get($plan->id);
      $currentRate = ($plan->start_date && $row && $row->total > 0)
        ? round(($row->attended / $row->total) * 100, 2)
        : (float)$plan->current_attendance_rate;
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

  public function getCurrentAttendanceRate(): float
  {
    if (!$this->start_date) {
      return $this->current_attendance_rate;
    }

    $totalDays = Attendance::where('student_id', $this->student_id)
      ->where('school_id', $this->school_id)
      ->where('date', '>=', $this->start_date)
      ->where('date', '<=', now())
      ->count();

    $presentDays = Attendance::where('student_id', $this->student_id)
      ->where('school_id', $this->school_id)
      ->where('date', '>=', $this->start_date)
      ->where('date', '<=', now())
      ->whereIn('status', ['present', 'late'])
      ->count();

    if ($totalDays == 0) {
      return $this->current_attendance_rate;
    }

    return round(($presentDays / $totalDays) * 100, 2);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function createdBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'created_by');
  }

  public function updatedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'updated_by');
  }

  public function attendanceRecords(): HasMany
  {
    return $this->hasMany(Attendance::class, 'student_id', 'student_id');
  }

  public function getAttendanceStats($days = 30): array
  {
    $startDate = now()->subDays($days);

    $records = Attendance::where('student_id', $this->student_id)
      ->where('school_id', $this->school_id)
      ->where('date', '>=', $startDate)
      ->get();

    $totalDays = $records->count();
    $presentDays = $records->whereIn('status', ['present', 'late'])->count();
    $absentDays = $records->whereIn('status', ['absent'])->count();
    $excusedDays = $records->whereIn('status', ['excused'])->count();

    return [
      'total_days' => $totalDays,
      'present_days' => $presentDays,
      'absent_days' => $absentDays,
      'excused_days' => $excusedDays,
      'attendance_rate' => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0,
    ];
  }

  public function scopeForSchool($query, $schoolId)
  {
    return $query->where('school_id', $schoolId);
  }

  public function scopeForStudent($query, $studentId)
  {
    return $query->where('student_id', $studentId);
  }

  public function scopeActive($query)
  {
    return $query->where('status', 'active');
  }

  public function scopeRequiringReview($query)
  {
    return $query->where('next_review_date', '<=', now());
  }

  public function scopeOverdue($query)
  {
    return $query->where('next_review_date', '<', now())
      ->where('status', 'active');
  }

  public function getStatusBadgeAttribute(): string
  {
    $badges = [
      'active' => 'bg-primary',
      'completed' => 'bg-success',
      'paused' => 'bg-warning',
      'cancelled' => 'bg-danger',
    ];

    return $badges[$this->status] ?? 'bg-secondary';
  }

  /**
   * Aggregate per-plan statistics used by the plan details page.
   *
   * Returns an array with keys:
   * - total_checkins
   * - present_days
   * - late_days
   * - absent_days
   * - excused_days
   * - current_rate (percentage, 0-100 with 1 decimal)
   */
  public function getStatistics(): array
  {
    // Scope to the timeframe of the plan if available
    $from = $this->start_date ? Carbon::parse($this->start_date) : null;
    $to = $this->end_date ? Carbon::parse($this->end_date) : now();

    $checkInsQuery = $this->checkIns();
    if ($from) {
      $checkInsQuery->where('check_in_date', '>=', $from->toDateString());
    }
    if ($to) {
      $checkInsQuery->where('check_in_date', '<=', $to->toDateString());
    }

    $checkIns = $checkInsQuery->get();

    $total = $checkIns->count();
    $present = $checkIns->where('status', 'present')->count();
    $late = $checkIns->where('status', 'late')->count();
    $absent = $checkIns->where('status', 'absent')->count();
    $excused = $checkIns->where('status', 'excused')->count();

    // Treat 'late' as present for rate calculation (consistent with Attendance model usage)
    $effectivePresent = $present + $late;
    $rate = $total > 0 ? round(($effectivePresent / $total) * 100, 1) : (float)($this->current_attendance_rate ?? 0);

    return [
      'total_checkins' => $total,
      'present_days' => $present,
      'late_days' => $late,
      'absent_days' => $absent,
      'excused_days' => $excused,
      'current_rate' => $rate,
    ];
  }

  public function checkIns(): HasMany
  {
    return $this->hasMany(AttendanceCheckIn::class);
  }

  /**
   * Build simple chart data for the plan details page.
   *
   * @param int $days Number of days to include ending today (default 30).
   * @return array{dates: array<int,string>, rates: array<int,float>}
   */
  public function getChartData(int $days = 30): array
  {
    $start = now()->subDays($days - 1)->startOfDay();
    $end = now()->endOfDay();

    // Fetch relevant check-ins once
    $checkIns = $this->checkIns()
      ->whereBetween('check_in_date', [$start->toDateString(), $end->toDateString()])
      ->orderBy('check_in_date')
      ->get()
      ->groupBy(function ($ci) {
        // Group by date string YYYY-MM-DD
        return Carbon::parse($ci->check_in_date)->toDateString();
      });

    $dates = [];
    $rates = [];

    // Running rate across the window's check-ins. Days before the first check-in stay null (a gap, not a
    // made-up value); after that the line holds the rate as of the latest check-in.
    $seen = 0;
    $attended = 0;

    $cursor = $start->copy();
    while ($cursor->lte($end)) {
      $dateStr = $cursor->toDateString();
      $dates[] = $dateStr;

      $dayGroup = $checkIns->get($dateStr, collect());
      $seen += $dayGroup->count();
      $attended += $dayGroup->whereIn('status', ['present', 'late'])->count();
      $rates[] = $seen ? round($attended / $seen * 100, 1) : null;

      $cursor->addDay();
    }

    return [
      'dates' => $dates,
      'rates' => $rates,
    ];
  }

  public function getPriorityLevelAttribute(): string
  {
    if ($this->current_attendance_rate < 60) {
      return 'critical';
    } elseif ($this->current_attendance_rate < 75) {
      return 'high';
    } elseif ($this->current_attendance_rate < 85) {
      return 'medium';
    }
    return 'low';
  }

  public function markAsCompleted(string $completionNotes = null): bool
  {
    return $this->update([
      'status' => 'completed',
      'end_date' => now(),
      'progress_notes' => $completionNotes ?
        ($this->progress_notes ? $this->progress_notes . "\n\n" . $completionNotes : $completionNotes) :
        $this->progress_notes,
      'updated_by' => auth()->id(),
    ]);
  }

  public function updateProgress(string $notes, ?Carbon $nextReviewDate = null): bool
  {
    $updateData = [
      'progress_notes' => $this->progress_notes ?
        $this->progress_notes . "\n\n[" . now()->format('Y-m-d H:i') . "] " . $notes :
        "[" . now()->format('Y-m-d H:i') . "] " . $notes,
      'updated_by' => auth()->id(),
    ];

    if ($nextReviewDate) {
      $updateData['next_review_date'] = $nextReviewDate;
    }

    return $this->update($updateData);
  }
}
