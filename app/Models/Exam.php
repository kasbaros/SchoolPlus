<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Casts\SafeDateTimeCast;
use App\Models\Scopes\SchoolScope;
use App\Services\exams\AssessmentRules;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
  use HasFactory;

  /**
   * Exam types (key => label). The levels each one applies to live in
   * App\Services\exams\AssessmentRules.
   */
  public const TYPES = [
    'activity_of_integration' => 'Activity of integration',
    'project_work' => 'Project work',
    'term_assessment' => 'End-of-term exam',
    'bot' => 'Beginning of Term',
    'mid_term' => 'Mid-Term',
    'eot' => 'End of Term',
    'mock' => 'Mock Exam',
    'ple' => 'PLE',
    'uce' => 'UCE',
    'uace' => 'UACE',
    'assessment' => 'Continuous Assessment',
    'other' => 'Other',
  ];
  /**
   * Exam Statuses
   */
  public const STATUSES = [
    'draft' => 'Draft',
    'scheduled' => 'Scheduled',
    'in_progress' => 'In Progress',
    'marking' => 'Marking',
    'completed' => 'Completed',
    'results_released' => 'Results Released',
  ];
  /**
   * Status Colors for UI
   */
  public const STATUS_COLORS = [
    'draft' => '#6b7280',
    'scheduled' => '#3b82f6',
    'in_progress' => '#f59e0b',
    'marking' => '#8b5cf6',
    'completed' => '#10b981',
    'results_released' => '#059669',
  ];
  protected $fillable = [
    'school_id',
    'term_id',
    'grading_scale_id',
    'name',
    'code',
    'type',
    'education_level',
    'academic_year',
    'start_date',
    'end_date',
    'status',
    'max_score',
    'pass_score',
    'weight',
    'description',
    'instructions',
    'is_published',
    'published_at',
    'published_by',
    'reopened_until',
    'reopened_by',
    'reopen_reason',
    'is_active',
  ];
  protected $casts = [
    'start_date' => SafeDateCast::class,
    'end_date' => SafeDateCast::class,
    'published_at' => SafeDateTimeCast::class,
    'reopened_until' => 'datetime',
    'max_score' => 'decimal:2',
    'pass_score' => 'decimal:2',
    'weight' => 'decimal:2',
    'is_published' => 'boolean',
    'is_active' => 'boolean',
  ];

  /**
   * Generate a unique exam code
   */
  public static function generateCode(string $type, string $academicYear, int $schoolId): string
  {
    $prefix = [
      'activity_of_integration' => 'AOI',
      'project_work' => 'PRJ',
      'term_assessment' => 'ETA',
    ][$type] ?? strtoupper(substr($type, 0, 3));
    $yearSuffix = substr($academicYear, -4);

    $count = self::withoutGlobalScope(SchoolScope::class)
      ->where('school_id', $schoolId)
      ->where('academic_year', $academicYear)
      ->where('type', $type)
      ->count();

    return "{$prefix}-{$yearSuffix}-" . str_pad($count + 1, 2, '0', STR_PAD_LEFT);
  }

  // ==========================================
  // RELATIONSHIPS
  // ==========================================

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function gradingScale(): BelongsTo
  {
    return $this->belongsTo(GradingScale::class);
  }

  public function publishedByUser(): BelongsTo
  {
    return $this->belongsTo(User::class, 'published_by');
  }

  public function results(): HasMany
  {
    return $this->hasMany(Result::class);
  }

  public function scopeActive(Builder $query): Builder
  {
    return $query->where('is_active', true);
  }

  // ==========================================
  // SCOPES
  // ==========================================

  public function scopePublished(Builder $query): Builder
  {
    return $query->where('is_published', true);
  }

  public function scopeForTerm(Builder $query, int $termId): Builder
  {
    return $query->where('term_id', $termId);
  }

  public function scopeForAcademicYear(Builder $query, string $year): Builder
  {
    return $query->where('academic_year', $year);
  }

  public function scopeForEducationLevel(Builder $query, string $level): Builder
  {
    return $query->where(function ($q) use ($level) {
      $q->where('education_level', $level)
        ->orWhere('education_level', 'all');
    });
  }

  public function scopeOfType(Builder $query, string $type): Builder
  {
    return $query->where('type', $type);
  }

  public function scopeWithStatus(Builder $query, string $status): Builder
  {
    return $query->where('status', $status);
  }

  public function scopeUpcoming(Builder $query): Builder
  {
    return $query->where('start_date', '>', Carbon::today())
      ->whereIn('status', ['draft', 'scheduled']);
  }

  public function scopeOngoing(Builder $query): Builder
  {
    return $query->where('start_date', '<=', Carbon::today())
      ->where('end_date', '>=', Carbon::today())
      ->whereIn('status', ['scheduled', 'in_progress']);
  }

  public function scopePast(Builder $query): Builder
  {
    return $query->where('end_date', '<', Carbon::today());
  }

  public function scopeOrdered(Builder $query): Builder
  {
    return $query->orderBy('start_date', 'desc')->orderBy('name');
  }

  public function getTypeLabelAttribute(): string
  {
    return self::TYPES[$this->type] ?? 'Unknown';
  }

  // ==========================================
  // ACCESSORS
  // ==========================================

  public function getTypeIconAttribute(): string
  {
    return AssessmentRules::icon($this->type);
  }

  public function getStatusLabelAttribute(): string
  {
    return self::STATUSES[$this->status] ?? 'Unknown';
  }

  public function getStatusColorAttribute(): string
  {
    return self::STATUS_COLORS[$this->status] ?? '#6b7280';
  }

  public function getEducationLevelLabelAttribute(): string
  {
    return Subject::EDUCATION_LEVELS[$this->education_level] ?? 'Unknown';
  }

  public function getDateRangeAttribute(): string
  {
    if (!$this->start_date || !$this->end_date) {
      return 'Dates not set';
    }

    if ($this->start_date->eq($this->end_date)) {
      return $this->start_date->format('M d, Y');
    }
    return $this->start_date->format('M d') . ' - ' . $this->end_date->format('M d, Y');
  }

  public function getDurationDaysAttribute(): int
  {
    if (!$this->start_date || !$this->end_date) {
      return 0;
    }
    return $this->start_date->diffInDays($this->end_date) + 1;
  }

  public function getIsUpcomingAttribute(): bool
  {
    if (!$this->start_date) {
      return false;
    }
    return $this->start_date->gt(Carbon::today());
  }

  public function getIsOngoingAttribute(): bool
  {
    if (!$this->start_date || !$this->end_date) {
      return false;
    }
    $today = Carbon::today();
    return $this->start_date->lte($today) && $this->end_date->gte($today);
  }

  public function getIsPastAttribute(): bool
  {
    if (!$this->end_date) {
      return false;
    }
    return $this->end_date->lt(Carbon::today());
  }

  /**
   * Update status based on dates
   */
  public function updateStatusFromDates(): void
  {
    if (!$this->start_date || !$this->end_date) {
      return;
    }

    $today = Carbon::today();

    // Don't auto-update if already in marking, completed, or results_released
    if (in_array($this->status, ['marking', 'completed', 'results_released'])) {
      return;
    }

    $newStatus = $this->status;

    if ($this->start_date->gt($today)) {
      $newStatus = 'scheduled';
    } elseif ($this->start_date->lte($today) && $this->end_date->gte($today)) {
      $newStatus = 'in_progress';
    } elseif ($this->end_date->lt($today)) {
      $newStatus = 'marking';
    }

    // Only save if status actually changed
    if ($newStatus !== $this->status) {
      $this->status = $newStatus;
      $this->save();
    }
  }

  // ==========================================
  // HELPER METHODS
  // ==========================================

  /**
   * Publish results
   */
  public function publishResults(int $userId): void
  {
    $this->update([
      'is_published' => true,
      'published_at' => now(),
      'published_by' => $userId,
      'status' => 'results_released',
    ]);
  }

  /**
   * Unpublish results
   */
  public function unpublishResults(): void
  {
    $this->update([
      'is_published' => false,
      'published_at' => null,
      'published_by' => null,
      'status' => 'completed',
    ]);
  }

  /**
   * Attach subjects from a class's curriculum
   */
  public function attachSubjectsForClasses(): int
  {
    $classIds = $this->classes->pluck('id');

    if ($classIds->isEmpty()) {
      return 0;
    }

    // Get unique subjects for the education level
    $subjects = Subject::where('school_id', $this->school_id)
      ->where('is_active', true)
      ->forEducationLevel($this->education_level)
      ->get();

    $count = 0;
    foreach ($subjects as $subject) {
      if (!$this->subjects->contains($subject->id)) {
        $this->subjects()->attach($subject->id, [
          'sort_order' => $count
        ]);
        $count++;
      }
    }

    return $count;
  }

  public function subjects(): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'exam_subject')
      ->withPivot([
        'exam_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'max_score',
        'venue',
        'notes',
        'sort_order'
      ])
      ->orderByPivot('sort_order')
      ->withTimestamps();
  }

  /**
   * Get exam statistics
   */
  public function getStatistics(): array
  {
    return [
      'classes_count' => $this->classes()->count(),
      'subjects_count' => $this->subjects()->count(),
      'duration_days' => $this->duration_days,
      'is_published' => $this->is_published,
    ];
  }

  public function classes(): BelongsToMany
  {
    return $this->belongsToMany(Classes::class, 'exam_class', 'exam_id', 'class_id')
      ->withTimestamps();
  }

  /**
   * Check if exam can be deleted
   */
  public function canBeDeleted(): bool
  {
    // TODO: Check if there are any grades/results associated
    return in_array($this->status, ['draft', 'scheduled']);
  }

  /**
   * Get available next statuses
   */
  public function getAvailableStatusTransitions(): array
  {
    $transitions = [
      'draft' => ['scheduled'],
      'scheduled' => ['draft', 'in_progress'],
      'in_progress' => ['marking'],
      'marking' => ['in_progress', 'completed'],
      'completed' => ['marking', 'results_released'],
      'results_released' => ['completed'],
    ];

    return $transitions[$this->status] ?? [];
  }
}
