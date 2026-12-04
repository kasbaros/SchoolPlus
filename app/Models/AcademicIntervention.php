<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicIntervention extends Model
{

  protected $fillable = [
    'school_id',
    'student_id',
    'intervention_type',
    'priority_level',
    'status',
    'identified_issues',
    'affected_subjects',
    'current_performance',
    'target_performance',
    'intervention_description',
    'strategies',
    'resources_needed',
    'stakeholders',
    'start_date',
    'expected_end_date',
    'actual_end_date',
    'milestone_dates',
    'progress_notes',
    'progress_percentage',
    'progress_history',
    'final_performance',
    'outcome_notes',
    'success_level',
    'created_by',
    'assigned_to',
    'last_reviewed_at',
    'last_reviewed_by',
  ];

  protected $casts = [
    'affected_subjects' => 'array',
    'strategies' => 'array',
    'resources_needed' => 'array',
    'stakeholders' => 'array',
    'milestone_dates' => 'array',
    'progress_history' => 'array',
    'start_date' => 'date',
    'expected_end_date' => 'date',
    'actual_end_date' => 'date',
    'last_reviewed_at' => 'datetime',
    'current_performance' => 'decimal:2',
    'target_performance' => 'decimal:2',
    'progress_percentage' => 'decimal:2',
    'final_performance' => 'decimal:2',
  ];


  public static function getInterventionTypes(): array
  {
    return [
      'academic_support' => 'Academic Support',
      'behavior_modification' => 'Behavior Modification',
      'attendance_improvement' => 'Attendance Improvement',
      'study_skills' => 'Study Skills Development',
      'peer_tutoring' => 'Peer Tutoring',
      'parent_engagement' => 'Parent Engagement',
      'counseling' => 'Counseling Support',
      'resource_provision' => 'Resource Provision',
      'mentorship' => 'Mentorship Program',
      'modified_curriculum' => 'Modified Curriculum',
      'other' => 'Other',
    ];
  }

  public static function getCommonStrategies(): array
  {
    return [
      'one_on_one_tutoring' => 'One-on-one Tutoring',
      'small_group_sessions' => 'Small Group Sessions',
      'modified_assignments' => 'Modified Assignments',
      'extended_time' => 'Extended Time for Tasks',
      'frequent_feedback' => 'Frequent Feedback',
      'visual_aids' => 'Visual Learning Aids',
      'hands_on_activities' => 'Hands-on Activities',
      'peer_collaboration' => 'Peer Collaboration',
      'technology_integration' => 'Technology Integration',
      'parent_homework_support' => 'Parent Homework Support',
      'regular_check_ins' => 'Regular Check-ins',
      'goal_setting' => 'Goal Setting Exercises',
    ];
  }

  public static function getSuccessMetrics($schoolId, $dateFrom = null, $dateTo = null): array
  {
    $query = self::where('school_id', $schoolId)
      ->where('status', 'completed');

    if ($dateFrom) {
      $query->where('actual_end_date', '>=', $dateFrom);
    }

    if ($dateTo) {
      $query->where('actual_end_date', '<=', $dateTo);
    }

    $interventions = $query->get();

    $total = $interventions->count();
    if ($total === 0) {
      return [
        'total_completed' => 0,
        'success_rate' => 0,
        'average_improvement' => 0,
        'by_success_level' => [],
        'by_intervention_type' => [],
      ];
    }

    $successful = $interventions->whereIn('success_level', ['successful', 'highly_successful'])->count();
    $successRate = ($successful / $total) * 100;

    $improvements = $interventions->filter(function ($intervention) {
      return $intervention->current_performance && $intervention->final_performance;
    })->map(function ($intervention) {
      return $intervention->final_performance - $intervention->current_performance;
    });

    $averageImprovement = $improvements->average() ?? 0;

    $bySuccessLevel = $interventions->groupBy('success_level')->map->count();
    $byInterventionType = $interventions->groupBy('intervention_type')->map->count();

    return [
      'total_completed' => $total,
      'success_rate' => round($successRate, 2),
      'average_improvement' => round($averageImprovement, 2),
      'by_success_level' => $bySuccessLevel,
      'by_intervention_type' => $byInterventionType,
    ];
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

  public function assignedTo(): BelongsTo
  {
    return $this->belongsTo(User::class, 'assigned_to');
  }

  public function lastReviewedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'last_reviewed_by');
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
    return $query->whereIn('status', ['planned', 'active']);
  }

  public function scopeByStatus($query, $status)
  {
    return $query->where('status', $status);
  }

  public function scopeByPriority($query, $priority)
  {
    return $query->where('priority_level', $priority);
  }

  public function scopeOverdue($query)
  {
    return $query->where('expected_end_date', '<', now())
      ->whereIn('status', ['planned', 'active']);
  }

  public function scopeDueSoon($query, $days = 7)
  {
    return $query->whereBetween('expected_end_date', [now(), now()->addDays($days)])
      ->whereIn('status', ['planned', 'active']);
  }


  public function getIsOverdueAttribute(): bool
  {
    return $this->expected_end_date < now() && in_array($this->status, ['planned', 'active']);
  }

  public function getIsDueSoonAttribute(): bool
  {
    return $this->expected_end_date <= now()->addDays(7) &&
      $this->expected_end_date >= now() &&
      in_array($this->status, ['planned', 'active']);
  }

  public function getDaysRemainingAttribute(): int
  {
    if (!in_array($this->status, ['planned', 'active'])) {
      return 0;
    }

    return max(0, now()->diffInDays($this->expected_end_date, false));
  }

  public function getTotalDurationAttribute(): int
  {
    return $this->start_date->diffInDays($this->expected_end_date);
  }

  public function getElapsedDaysAttribute(): int
  {
    if ($this->start_date > now()) {
      return 0;
    }

    $endDate = $this->actual_end_date ?? now();
    return $this->start_date->diffInDays($endDate);
  }

  public function getStatusBadgeClassAttribute(): string
  {
    return match ($this->status) {
      'planned' => 'bg-info',
      'active' => 'bg-primary',
      'completed' => 'bg-success',
      'cancelled' => 'bg-secondary',
      'on_hold' => 'bg-warning',
      default => 'bg-secondary'
    };
  }

  public function getPriorityBadgeClassAttribute(): string
  {
    return match ($this->priority_level) {
      'low' => 'bg-success',
      'medium' => 'bg-warning',
      'high' => 'bg-danger',
      'critical' => 'bg-dark',
      default => 'bg-secondary'
    };
  }


  public function updateProgress(float $percentage, string $notes, User $user): bool
  {
    $oldProgress = $this->progress_percentage;

    $history = $this->progress_history ?? [];
    $history[] = [
      'date' => now()->toDateString(),
      'progress' => $percentage,
      'notes' => $notes,
      'updated_by' => $user->id,
      'updated_by_name' => $user->name,
    ];

    $this->update([
      'progress_percentage' => $percentage,
      'progress_notes' => $notes,
      'progress_history' => $history,
      'last_reviewed_at' => now(),
      'last_reviewed_by' => $user->id,
    ]);

    $this->progressLogs()->create([
      'log_date' => now()->toDateString(),
      'log_type' => 'progress_update',
      'notes' => "Progress updated from {$oldProgress}% to {$percentage}%: {$notes}",
      'performance_score' => $percentage,
      'logged_by' => $user->id,
    ]);

    return true;
  }

  public function progressLogs(): HasMany
  {
    return $this->hasMany(InterventionProgressLog::class, 'intervention_id');
  }

  public function markAsCompleted(float $finalPerformance, string $outcomeNotes, string $successLevel, User $user): bool
  {
    $this->update([
      'status' => 'completed',
      'actual_end_date' => now(),
      'final_performance' => $finalPerformance,
      'outcome_notes' => $outcomeNotes,
      'success_level' => $successLevel,
      'progress_percentage' => 100,
      'last_reviewed_at' => now(),
      'last_reviewed_by' => $user->id,
    ]);

    $this->progressLogs()->create([
      'log_date' => now()->toDateString(),
      'log_type' => 'other',
      'notes' => "Intervention completed. Final performance: {$finalPerformance}%. Success level: {$successLevel}. {$outcomeNotes}",
      'performance_score' => $finalPerformance,
      'logged_by' => $user->id,
    ]);

    return true;
  }

  public function addMilestone(string $title, Carbon $date, string $description): bool
  {
    $milestones = $this->milestone_dates ?? [];
    $milestones[] = [
      'title' => $title,
      'date' => $date->toDateString(),
      'description' => $description,
      'completed' => false,
      'completed_at' => null,
    ];

    $this->update(['milestone_dates' => $milestones]);

    return true;
  }

  public function completeMilestone(int $milestoneIndex, User $user): bool
  {
    $milestones = $this->milestone_dates ?? [];

    if (isset($milestones[$milestoneIndex])) {
      $milestones[$milestoneIndex]['completed'] = true;
      $milestones[$milestoneIndex]['completed_at'] = now()->toDateString();

      $this->update(['milestone_dates' => $milestones]);

      $this->progressLogs()->create([
        'log_date' => now()->toDateString(),
        'log_type' => 'milestone_reached',
        'notes' => "Milestone completed: {$milestones[$milestoneIndex]['title']}",
        'logged_by' => $user->id,
      ]);

      return true;
    }

    return false;
  }
}
