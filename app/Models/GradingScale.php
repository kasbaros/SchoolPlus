<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScale extends Model
{
  use HasFactory;

  /**
   * Grading scale types
   */
  public const TYPES = [
    'cbc' => 'Competency-Based (CBC)',
    'legacy' => 'Legacy (D1-F9)',
    'ple' => 'PLE Divisions',
    'alevel' => 'A-Level',
    'nursery' => 'Nursery Progress',
    'custom' => 'Custom',
  ];
  /**
   * Default grading scales for Uganda
   */
  public const DEFAULT_SCALES = [
    // ============================================
    // NURSERY - Developmental Progress
    // ============================================
    'nursery_progress' => [
      'name' => 'Nursery Progress Scale',
      'code' => 'NURSERY',
      'education_level' => 'nursery',
      'type' => 'nursery',
      'description' => 'Developmental progress indicators for pre-primary learners',
      'boundaries' => [
        ['grade' => 'E', 'label' => 'Excelling', 'min' => 80, 'max' => 100, 'descriptor' => 'Consistently demonstrates mastery beyond expectations', 'color' => '#10b981'],
        ['grade' => 'A', 'label' => 'Achieved', 'min' => 60, 'max' => 79.99, 'descriptor' => 'Has fully achieved the expected developmental milestone', 'color' => '#3b82f6'],
        ['grade' => 'P', 'label' => 'Progressing', 'min' => 40, 'max' => 59.99, 'descriptor' => 'Making good progress towards the milestone', 'color' => '#f59e0b'],
        ['grade' => 'D', 'label' => 'Developing', 'min' => 0, 'max' => 39.99, 'descriptor' => 'Beginning to show signs of development', 'color' => '#ef4444'],
      ],
    ],

    // ============================================
    // PRIMARY - PLE Grading
    // ============================================
    'ple_subjects' => [
      'name' => 'Primary Subject Grading',
      'code' => 'PLE_SUBJ',
      'education_level' => 'primary',
      'type' => 'ple',
      'description' => 'Subject grading for Primary (P1-P7) - each subject graded 1-9',
      'boundaries' => [
        ['grade' => '1', 'label' => 'Distinction 1', 'min' => 90, 'max' => 100, 'points' => 1, 'color' => '#10b981'],
        ['grade' => '2', 'label' => 'Distinction 2', 'min' => 80, 'max' => 89.99, 'points' => 2, 'color' => '#22c55e'],
        ['grade' => '3', 'label' => 'Credit 3', 'min' => 70, 'max' => 79.99, 'points' => 3, 'color' => '#3b82f6'],
        ['grade' => '4', 'label' => 'Credit 4', 'min' => 60, 'max' => 69.99, 'points' => 4, 'color' => '#6366f1'],
        ['grade' => '5', 'label' => 'Credit 5', 'min' => 55, 'max' => 59.99, 'points' => 5, 'color' => '#8b5cf6'],
        ['grade' => '6', 'label' => 'Credit 6', 'min' => 50, 'max' => 54.99, 'points' => 6, 'color' => '#a855f7'],
        ['grade' => '7', 'label' => 'Pass 7', 'min' => 40, 'max' => 49.99, 'points' => 7, 'color' => '#f59e0b'],
        ['grade' => '8', 'label' => 'Pass 8', 'min' => 30, 'max' => 39.99, 'points' => 8, 'color' => '#f97316'],
        ['grade' => '9', 'label' => 'Fail', 'min' => 0, 'max' => 29.99, 'points' => 9, 'color' => '#ef4444'],
      ],
    ],

    'ple_divisions' => [
      'name' => 'PLE Division Grading',
      'code' => 'PLE_DIV',
      'education_level' => 'primary',
      'type' => 'ple',
      'description' => 'Overall PLE result divisions based on aggregate of 4 subjects',
      'boundaries' => [
        ['grade' => 'Div 1', 'label' => 'Division One', 'min' => 4, 'max' => 12, 'descriptor' => 'Aggregate 4-12', 'color' => '#10b981'],
        ['grade' => 'Div 2', 'label' => 'Division Two', 'min' => 13, 'max' => 23, 'descriptor' => 'Aggregate 13-23', 'color' => '#3b82f6'],
        ['grade' => 'Div 3', 'label' => 'Division Three', 'min' => 24, 'max' => 29, 'descriptor' => 'Aggregate 24-29', 'color' => '#f59e0b'],
        ['grade' => 'Div 4', 'label' => 'Division Four', 'min' => 30, 'max' => 34, 'descriptor' => 'Aggregate 30-34', 'color' => '#f97316'],
        ['grade' => 'U', 'label' => 'Ungraded', 'min' => 35, 'max' => 36, 'descriptor' => 'Aggregate 35+', 'color' => '#ef4444'],
      ],
    ],

    // ============================================
    // O-LEVEL - CBC Grading (New from 2024)
    // ============================================
    'cbc_olevel' => [
      'name' => 'CBC O-Level Grading',
      'code' => 'CBC_OLEVEL',
      'education_level' => 'o_level',
      'type' => 'cbc',
      'description' => 'New Competency-Based Curriculum grading for O-Level (S1-S4) - effective from 2024 UCE',
      'boundaries' => [
        ['grade' => 'A', 'label' => 'Exceptional', 'min' => 80, 'max' => 100, 'points' => 1, 'descriptor' => 'Demonstrates extraordinary level of competency with innovative application', 'color' => '#10b981'],
        ['grade' => 'B', 'label' => 'Outstanding', 'min' => 65, 'max' => 79.99, 'points' => 2, 'descriptor' => 'Demonstrates high level of competency with effective application', 'color' => '#3b82f6'],
        ['grade' => 'C', 'label' => 'Satisfactory', 'min' => 50, 'max' => 64.99, 'points' => 3, 'descriptor' => 'Demonstrates adequate competency in familiar situations', 'color' => '#f59e0b'],
        ['grade' => 'D', 'label' => 'Basic', 'min' => 35, 'max' => 49.99, 'points' => 4, 'descriptor' => 'Demonstrates minimum level of competency with basic application', 'color' => '#f97316'],
        ['grade' => 'E', 'label' => 'Elementary', 'min' => 0, 'max' => 34.99, 'points' => 5, 'descriptor' => 'Below minimum expected level of competency', 'color' => '#ef4444'],
      ],
    ],

    // ============================================
    // O-LEVEL - Legacy Grading (Pre-2024)
    // ============================================
    'legacy_olevel' => [
      'name' => 'Legacy O-Level Grading',
      'code' => 'LEGACY_OLEVEL',
      'education_level' => 'o_level',
      'type' => 'legacy',
      'description' => 'Traditional O-Level grading system (D1-F9) - for historical records',
      'boundaries' => [
        ['grade' => 'D1', 'label' => 'Distinction 1', 'min' => 90, 'max' => 100, 'points' => 1, 'color' => '#10b981'],
        ['grade' => 'D2', 'label' => 'Distinction 2', 'min' => 80, 'max' => 89.99, 'points' => 2, 'color' => '#22c55e'],
        ['grade' => 'C3', 'label' => 'Credit 3', 'min' => 70, 'max' => 79.99, 'points' => 3, 'color' => '#3b82f6'],
        ['grade' => 'C4', 'label' => 'Credit 4', 'min' => 60, 'max' => 69.99, 'points' => 4, 'color' => '#6366f1'],
        ['grade' => 'C5', 'label' => 'Credit 5', 'min' => 55, 'max' => 59.99, 'points' => 5, 'color' => '#8b5cf6'],
        ['grade' => 'C6', 'label' => 'Credit 6', 'min' => 50, 'max' => 54.99, 'points' => 6, 'color' => '#a855f7'],
        ['grade' => 'P7', 'label' => 'Pass 7', 'min' => 40, 'max' => 49.99, 'points' => 7, 'color' => '#f59e0b'],
        ['grade' => 'P8', 'label' => 'Pass 8', 'min' => 30, 'max' => 39.99, 'points' => 8, 'color' => '#f97316'],
        ['grade' => 'F9', 'label' => 'Fail', 'min' => 0, 'max' => 29.99, 'points' => 9, 'color' => '#ef4444'],
      ],
    ],

    // ============================================
    // A-LEVEL - Principal Subjects
    // ============================================
    'alevel_principal' => [
      'name' => 'A-Level Principal Grading',
      'code' => 'ALEVEL_PRIN',
      'education_level' => 'a_level',
      'type' => 'alevel',
      'description' => 'A-Level grading for principal subjects (3 subjects, max 6 points each)',
      'boundaries' => [
        ['grade' => 'A', 'label' => 'Excellent', 'min' => 80, 'max' => 100, 'points' => 6, 'color' => '#10b981'],
        ['grade' => 'B', 'label' => 'Very Good', 'min' => 70, 'max' => 79.99, 'points' => 5, 'color' => '#22c55e'],
        ['grade' => 'C', 'label' => 'Good', 'min' => 60, 'max' => 69.99, 'points' => 4, 'color' => '#3b82f6'],
        ['grade' => 'D', 'label' => 'Satisfactory', 'min' => 50, 'max' => 59.99, 'points' => 3, 'color' => '#8b5cf6'],
        ['grade' => 'E', 'label' => 'Pass', 'min' => 40, 'max' => 49.99, 'points' => 2, 'color' => '#f59e0b'],
        ['grade' => 'O', 'label' => 'Subsidiary Pass', 'min' => 30, 'max' => 39.99, 'points' => 1, 'color' => '#f97316'],
        ['grade' => 'F', 'label' => 'Fail', 'min' => 0, 'max' => 29.99, 'points' => 0, 'color' => '#ef4444'],
      ],
    ],

    // ============================================
    // A-LEVEL - Subsidiary Subjects
    // ============================================
    'alevel_subsidiary' => [
      'name' => 'A-Level Subsidiary Grading',
      'code' => 'ALEVEL_SUB',
      'education_level' => 'a_level',
      'type' => 'alevel',
      'description' => 'A-Level grading for subsidiary subjects (GP, Sub-Math, etc.). UNEB passes at C6, 60%.',
      'boundaries' => [
        ['grade' => 'O1', 'label' => 'Distinction', 'min' => 80, 'max' => 100, 'points' => 1, 'color' => '#10b981'],
        ['grade' => 'O2', 'label' => 'Credit', 'min' => 65, 'max' => 79.99, 'points' => 1, 'color' => '#3b82f6'],
        ['grade' => 'O3', 'label' => 'Pass', 'min' => 60, 'max' => 64.99, 'points' => 1, 'color' => '#f59e0b'],
        ['grade' => 'F', 'label' => 'Fail', 'min' => 0, 'max' => 59.99, 'points' => 0, 'color' => '#ef4444'],
      ],
    ],
  ];
  protected $fillable = [
    'school_id',
    'name',
    'code',
    'education_level',
    'type',
    'description',
    'is_default',
    'is_active',
  ];
  protected $casts = [
    'is_default' => 'boolean',
    'is_active' => 'boolean',
  ];

  /**
   * Seed default grading scales for a school based on its school_type
   */
  public static function seedDefaultScalesForSchool(int $schoolId): array
  {
    $school = School::find($schoolId);

    if (!$school) {
      return ['count' => 0, 'scales' => [], 'error' => 'School not found'];
    }

    // Check both school_type and type fields (for compatibility)
    $schoolType = $school->school_type ?: $school->type;

    if (!$schoolType) {
      return [
        'count' => 0,
        'scales' => [],
        'school_type' => null,
        'error' => 'School type not set. Please update your school profile with the correct school type.'
      ];
    }

    $educationLevels = Subject::getEducationLevelsForSchoolType($schoolType);

    if (empty($educationLevels)) {
      return [
        'count' => 0,
        'scales' => [],
        'school_type' => $schoolType,
        'error' => "Unknown school type: {$schoolType}"
      ];
    }

    $result = self::seedDefaultScales($schoolId, $educationLevels);
    $result['school_type'] = $schoolType;
    $result['levels'] = array_map(fn($l) => Subject::EDUCATION_LEVELS[$l] ?? $l, $educationLevels);
    $result['error'] = null;

    return $result;
  }

  /**
   * Seed default grading scales for a school (with specific education levels)
   */
  public static function seedDefaultScales(int $schoolId, ?array $educationLevels = null): array
  {
    $count = 0;
    $scales = [];

    foreach (self::DEFAULT_SCALES as $key => $scaleData) {
      // Skip if not applicable for the school's education levels
      if ($educationLevels && !in_array($scaleData['education_level'], $educationLevels)) {
        continue;
      }

      // Check if scale already exists
      $existing = self::withoutGlobalScope(SchoolScope::class)
        ->where('school_id', $schoolId)
        ->where('code', $scaleData['code'])
        ->first();

      if ($existing) {
        continue;
      }

      // Determine if this should be the default
      $isDefault = in_array($key, ['nursery_progress', 'ple_subjects', 'cbc_olevel', 'alevel_principal']);

      // Create the grading scale
      $scale = self::create([
        'school_id' => $schoolId,
        'name' => $scaleData['name'],
        'code' => $scaleData['code'],
        'education_level' => $scaleData['education_level'],
        'type' => $scaleData['type'],
        'description' => $scaleData['description'],
        'is_default' => $isDefault,
        'is_active' => true,
      ]);

      // Create boundaries
      $sortOrder = 0;
      foreach ($scaleData['boundaries'] as $boundary) {
        GradeBoundary::create([
          'grading_scale_id' => $scale->id,
          'grade' => $boundary['grade'],
          'grade_label' => $boundary['label'],
          'min_score' => $boundary['min'],
          'max_score' => $boundary['max'],
          'points' => $boundary['points'] ?? null,
          'competency_descriptor' => $boundary['descriptor'] ?? null,
          'color' => $boundary['color'],
          'sort_order' => $sortOrder++,
        ]);
      }

      $scales[] = $scale->name;
      $count++;
    }

    return [
      'count' => $count,
      'scales' => $scales,
    ];
  }

  // ==========================================
  // RELATIONSHIPS
  // ==========================================

  /**
   * Get default scale for an education level
   */
  public static function getDefaultForLevel(int $schoolId, string $educationLevel): ?self
  {
    return self::withoutGlobalScope(SchoolScope::class)
      ->where('school_id', $schoolId)
      ->where('education_level', $educationLevel)
      ->where('is_default', true)
      ->where('is_active', true)
      ->first();
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);

    // When setting a scale as default, unset others for same education level
    static::saving(function ($scale) {
      if ($scale->is_default && $scale->isDirty('is_default')) {
        self::withoutGlobalScope(SchoolScope::class)
          ->where('school_id', $scale->school_id)
          ->where('education_level', $scale->education_level)
          ->where('id', '!=', $scale->id ?? 0)
          ->update(['is_default' => false]);
      }
    });
  }

  // ==========================================
  // SCOPES
  // ==========================================

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function scopeActive(Builder $query): Builder
  {
    return $query->where('is_active', true);
  }

  public function scopeDefault(Builder $query): Builder
  {
    return $query->where('is_default', true);
  }

  // ==========================================
  // ACCESSORS
  // ==========================================

  public function scopeForEducationLevel(Builder $query, string $level): Builder
  {
    return $query->where(function ($q) use ($level) {
      $q->where('education_level', $level)
        ->orWhere('education_level', 'all');
    });
  }

  // ==========================================
  // HELPER METHODS
  // ==========================================

  public function getTypeLabelAttribute(): string
  {
    return self::TYPES[$this->type] ?? 'Unknown';
  }

  /**
   * Calculate grade and return details
   */
  public function calculateGrade(float $score): array
  {
    $boundary = $this->getGradeForScore($score);

    if (!$boundary) {
      return [
        'grade' => 'N/A',
        'label' => 'Not Graded',
        'points' => null,
        'color' => '#6b7280',
        'descriptor' => null,
      ];
    }

    return [
      'grade' => $boundary->grade,
      'label' => $boundary->grade_label,
      'points' => $boundary->points,
      'color' => $boundary->color,
      'descriptor' => $boundary->competency_descriptor,
    ];
  }

  /**
   * Get grade for a given score
   */
  /**
   * The band a percentage falls in. Boundaries are stored as percentages with
   * gaps such as 79.99 → 80, so take the highest band whose minimum the
   * percentage reaches rather than requiring it to sit between min and max.
   */
  public function getGradeForScore(float $percent): ?GradeBoundary
  {
    $percent = max(0.0, min(100.0, $percent));
    $bands = $this->relationLoaded('boundaries') ? $this->boundaries : $this->boundaries()->get();

    return $bands->sortByDesc(fn($b) => (float) $b->min_score)
      ->first(fn($b) => round($percent, 2) >= (float) $b->min_score)
      ?? $bands->sortBy(fn($b) => (float) $b->min_score)->first();
  }

  /** Competency-based (new curriculum) scales give a level only: no points, aggregates or divisions. */
  public function isCompetencyBased(): bool
  {
    return $this->type === 'cbc';
  }

  public function boundaries(): HasMany
  {
    return $this->hasMany(GradeBoundary::class)->orderBy('sort_order');
  }
}
