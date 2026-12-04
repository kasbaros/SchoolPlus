<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
  use HasFactory;

  /**
   * Education level options
   */
  public const EDUCATION_LEVELS = [
    'nursery' => 'Pre-Primary (Nursery)',
    'primary' => 'Primary (P1-P7)',
    'o_level' => 'O-Level (S1-S4)',
    'a_level' => 'A-Level (S5-S6)',
    'all' => 'All Levels',
  ];
  /**
   * Category options
   */
  public const CATEGORIES = [
    'compulsory' => 'Compulsory',
    'elective' => 'Elective',
    'core' => 'Core',
    'learning_area' => 'Learning Area',
  ];
  /**
   * Type/Department options
   */
  public const TYPES = [
    'science' => 'Science',
    'humanities' => 'Humanities',
    'language' => 'Language',
    'practical' => 'Practical/Skills',
    'arts' => 'Arts',
    'religious' => 'Religious Education',
    'physical' => 'Physical Education',
    'vocational' => 'Vocational',
    'learning_area' => 'Learning Area',
  ];
  /**
   * Class level mapping (matches Classes model)
   */
  public const CLASS_LEVELS = [
    // Nursery
    1 => ['name' => 'Baby Class', 'education_level' => 'nursery'],
    2 => ['name' => 'Middle Class', 'education_level' => 'nursery'],
    3 => ['name' => 'Top Class', 'education_level' => 'nursery'],
    // Primary
    4 => ['name' => 'P1', 'education_level' => 'primary'],
    5 => ['name' => 'P2', 'education_level' => 'primary'],
    6 => ['name' => 'P3', 'education_level' => 'primary'],
    7 => ['name' => 'P4', 'education_level' => 'primary'],
    8 => ['name' => 'P5', 'education_level' => 'primary'],
    9 => ['name' => 'P6', 'education_level' => 'primary'],
    10 => ['name' => 'P7', 'education_level' => 'primary'],
    // O-Level
    11 => ['name' => 'S1', 'education_level' => 'o_level'],
    12 => ['name' => 'S2', 'education_level' => 'o_level'],
    13 => ['name' => 'S3', 'education_level' => 'o_level'],
    14 => ['name' => 'S4', 'education_level' => 'o_level'],
    // A-Level
    15 => ['name' => 'S5', 'education_level' => 'a_level'],
    16 => ['name' => 'S6', 'education_level' => 'a_level'],
  ];
  /**
   * Default subjects for Uganda curriculum
   */
  public const DEFAULT_SUBJECTS = [
    // Nursery Learning Areas (7)
    'nursery' => [
      ['name' => 'Language & Literacy', 'code' => 'LIT', 'type' => 'learning_area', 'category' => 'learning_area', 'color' => '#3b82f6', 'icon' => 'bx-book-open'],
      ['name' => 'Mathematical Concepts', 'code' => 'MAT', 'type' => 'learning_area', 'category' => 'learning_area', 'color' => '#8b5cf6', 'icon' => 'bx-calculator'],
      ['name' => 'Environmental Awareness', 'code' => 'ENV', 'type' => 'learning_area', 'category' => 'learning_area', 'color' => '#10b981', 'icon' => 'bx-leaf'],
      ['name' => 'Creative Arts', 'code' => 'ART', 'type' => 'learning_area', 'category' => 'learning_area', 'color' => '#f59e0b', 'icon' => 'bx-palette'],
      ['name' => 'Physical Development', 'code' => 'PHD', 'type' => 'learning_area', 'category' => 'learning_area', 'color' => '#ef4444', 'icon' => 'bx-run'],
      ['name' => 'Social & Emotional Development', 'code' => 'SED', 'type' => 'learning_area', 'category' => 'learning_area', 'color' => '#ec4899', 'icon' => 'bx-heart'],
      ['name' => 'Life Skills', 'code' => 'LFS', 'type' => 'learning_area', 'category' => 'learning_area', 'color' => '#14b8a6', 'icon' => 'bx-bulb'],
    ],
    // Primary Core Subjects (PLE)
    'primary' => [
      ['name' => 'English Language', 'code' => 'ENG', 'type' => 'language', 'category' => 'core', 'color' => '#3b82f6', 'icon' => 'bx-book'],
      ['name' => 'Mathematics', 'code' => 'MAT', 'type' => 'science', 'category' => 'core', 'color' => '#8b5cf6', 'icon' => 'bx-calculator'],
      ['name' => 'Science', 'code' => 'SCI', 'type' => 'science', 'category' => 'core', 'color' => '#10b981', 'icon' => 'bx-atom'],
      ['name' => 'Social Studies', 'code' => 'SST', 'type' => 'humanities', 'category' => 'core', 'color' => '#f59e0b', 'icon' => 'bx-globe'],
      ['name' => 'Religious Education', 'code' => 'RE', 'type' => 'religious', 'category' => 'compulsory', 'color' => '#6366f1', 'icon' => 'bx-church'],
      ['name' => 'Physical Education', 'code' => 'PE', 'type' => 'physical', 'category' => 'compulsory', 'color' => '#ef4444', 'icon' => 'bx-football'],
      ['name' => 'Creative Arts & Music', 'code' => 'CAM', 'type' => 'arts', 'category' => 'compulsory', 'color' => '#ec4899', 'icon' => 'bx-music'],
      ['name' => 'Kiswahili', 'code' => 'KIS', 'type' => 'language', 'category' => 'compulsory', 'color' => '#14b8a6', 'icon' => 'bx-conversation'],
    ],
    // O-Level Subjects (S1-S4)
    'o_level' => [
      // Compulsory for S1-S2
      ['name' => 'English Language', 'code' => 'ENG', 'type' => 'language', 'category' => 'compulsory', 'color' => '#3b82f6', 'icon' => 'bx-book', 'papers' => 2],
      ['name' => 'Mathematics', 'code' => 'MAT', 'type' => 'science', 'category' => 'compulsory', 'color' => '#8b5cf6', 'icon' => 'bx-calculator', 'papers' => 2],
      ['name' => 'Biology', 'code' => 'BIO', 'type' => 'science', 'category' => 'compulsory', 'color' => '#10b981', 'icon' => 'bx-dna', 'papers' => 2],
      ['name' => 'Chemistry', 'code' => 'CHE', 'type' => 'science', 'category' => 'compulsory', 'color' => '#f59e0b', 'icon' => 'bx-test-tube', 'papers' => 2],
      ['name' => 'Physics', 'code' => 'PHY', 'type' => 'science', 'category' => 'compulsory', 'color' => '#6366f1', 'icon' => 'bx-atom', 'papers' => 2],
      ['name' => 'Geography', 'code' => 'GEO', 'type' => 'humanities', 'category' => 'compulsory', 'color' => '#22c55e', 'icon' => 'bx-map', 'papers' => 2],
      ['name' => 'History & Political Education', 'code' => 'HIS', 'type' => 'humanities', 'category' => 'compulsory', 'color' => '#a855f7', 'icon' => 'bx-history', 'papers' => 2],
      ['name' => 'Religious Education', 'code' => 'RE', 'type' => 'religious', 'category' => 'compulsory', 'color' => '#0ea5e9', 'icon' => 'bx-church', 'papers' => 2],
      ['name' => 'Kiswahili', 'code' => 'KIS', 'type' => 'language', 'category' => 'compulsory', 'color' => '#14b8a6', 'icon' => 'bx-conversation', 'papers' => 2],
      ['name' => 'Physical Education', 'code' => 'PE', 'type' => 'physical', 'category' => 'compulsory', 'color' => '#ef4444', 'icon' => 'bx-football', 'papers' => 1],
      ['name' => 'Entrepreneurship', 'code' => 'ENT', 'type' => 'practical', 'category' => 'compulsory', 'color' => '#f97316', 'icon' => 'bx-briefcase', 'papers' => 2],
      // Electives
      ['name' => 'Agriculture', 'code' => 'AGR', 'type' => 'practical', 'category' => 'elective', 'color' => '#84cc16', 'icon' => 'bx-leaf', 'papers' => 2],
      ['name' => 'ICT', 'code' => 'ICT', 'type' => 'practical', 'category' => 'elective', 'color' => '#06b6d4', 'icon' => 'bx-laptop', 'papers' => 2],
      ['name' => 'Literature in English', 'code' => 'LIT', 'type' => 'language', 'category' => 'elective', 'color' => '#8b5cf6', 'icon' => 'bx-book-reader', 'papers' => 2],
      ['name' => 'Art & Design', 'code' => 'ART', 'type' => 'arts', 'category' => 'elective', 'color' => '#ec4899', 'icon' => 'bx-palette', 'papers' => 2],
      ['name' => 'Performing Arts', 'code' => 'PAR', 'type' => 'arts', 'category' => 'elective', 'color' => '#d946ef', 'icon' => 'bx-music', 'papers' => 2],
      ['name' => 'Technology & Design', 'code' => 'TED', 'type' => 'practical', 'category' => 'elective', 'color' => '#64748b', 'icon' => 'bx-cog', 'papers' => 2],
      ['name' => 'Nutrition & Food Technology', 'code' => 'NFT', 'type' => 'practical', 'category' => 'elective', 'color' => '#fb923c', 'icon' => 'bx-food-menu', 'papers' => 2],
      ['name' => 'French', 'code' => 'FRE', 'type' => 'language', 'category' => 'elective', 'color' => '#0284c7', 'icon' => 'bx-globe', 'papers' => 2],
    ],
    // A-Level Subjects (S5-S6)
    'a_level' => [
      // Principal Subjects
      ['name' => 'Mathematics', 'code' => 'MAT', 'type' => 'science', 'category' => 'elective', 'is_principal' => true, 'color' => '#8b5cf6', 'icon' => 'bx-calculator', 'papers' => 2],
      ['name' => 'Physics', 'code' => 'PHY', 'type' => 'science', 'category' => 'elective', 'is_principal' => true, 'color' => '#6366f1', 'icon' => 'bx-atom', 'papers' => 3],
      ['name' => 'Chemistry', 'code' => 'CHE', 'type' => 'science', 'category' => 'elective', 'is_principal' => true, 'color' => '#f59e0b', 'icon' => 'bx-test-tube', 'papers' => 3],
      ['name' => 'Biology', 'code' => 'BIO', 'type' => 'science', 'category' => 'elective', 'is_principal' => true, 'color' => '#10b981', 'icon' => 'bx-dna', 'papers' => 3],
      ['name' => 'Geography', 'code' => 'GEO', 'type' => 'humanities', 'category' => 'elective', 'is_principal' => true, 'color' => '#22c55e', 'icon' => 'bx-map', 'papers' => 3],
      ['name' => 'History', 'code' => 'HIS', 'type' => 'humanities', 'category' => 'elective', 'is_principal' => true, 'color' => '#a855f7', 'icon' => 'bx-history', 'papers' => 3],
      ['name' => 'Economics', 'code' => 'ECO', 'type' => 'humanities', 'category' => 'elective', 'is_principal' => true, 'color' => '#0ea5e9', 'icon' => 'bx-trending-up', 'papers' => 2],
      ['name' => 'Literature in English', 'code' => 'LIT', 'type' => 'language', 'category' => 'elective', 'is_principal' => true, 'color' => '#8b5cf6', 'icon' => 'bx-book-reader', 'papers' => 3],
      ['name' => 'Divinity', 'code' => 'DIV', 'type' => 'religious', 'category' => 'elective', 'is_principal' => true, 'color' => '#14b8a6', 'icon' => 'bx-church', 'papers' => 2],
      ['name' => 'Entrepreneurship', 'code' => 'ENT', 'type' => 'practical', 'category' => 'elective', 'is_principal' => true, 'color' => '#f97316', 'icon' => 'bx-briefcase', 'papers' => 2],
      ['name' => 'Art', 'code' => 'ART', 'type' => 'arts', 'category' => 'elective', 'is_principal' => true, 'color' => '#ec4899', 'icon' => 'bx-palette', 'papers' => 3],
      ['name' => 'Agriculture', 'code' => 'AGR', 'type' => 'practical', 'category' => 'elective', 'is_principal' => true, 'color' => '#84cc16', 'icon' => 'bx-leaf', 'papers' => 3],
      ['name' => 'Computer Science', 'code' => 'CSC', 'type' => 'science', 'category' => 'elective', 'is_principal' => true, 'color' => '#06b6d4', 'icon' => 'bx-code-alt', 'papers' => 2],
      // Subsidiary Subjects
      ['name' => 'General Paper', 'code' => 'GP', 'type' => 'humanities', 'category' => 'compulsory', 'is_subsidiary' => true, 'color' => '#64748b', 'icon' => 'bx-edit', 'papers' => 1],
      ['name' => 'Subsidiary Mathematics', 'code' => 'SM', 'type' => 'science', 'category' => 'elective', 'is_subsidiary' => true, 'color' => '#a855f7', 'icon' => 'bx-math', 'papers' => 1],
      ['name' => 'Subsidiary ICT', 'code' => 'SICT', 'type' => 'practical', 'category' => 'elective', 'is_subsidiary' => true, 'color' => '#0284c7', 'icon' => 'bx-laptop', 'papers' => 1],
    ],
  ];
  /**
   * Map school types to education levels
   */
  public const SCHOOL_TYPE_LEVELS = [
    'nursery' => ['nursery'],
    'primary' => ['primary'],
    'nursery-primary' => ['nursery', 'primary'],
    'secondary' => ['o_level', 'a_level'],
    'o_level' => ['o_level'],
    'a_level' => ['a_level'],
    'primary-secondary' => ['primary', 'o_level', 'a_level'],
    'nursery-primary-secondary' => ['nursery', 'primary', 'o_level', 'a_level'],
    'all' => ['nursery', 'primary', 'o_level', 'a_level'],
  ];
  protected $fillable = [
    'school_id',
    'department_id',
    'name',
    'code',
    'short_name',
    'education_level',
    'category',
    'type',
    'is_principal',
    'is_subsidiary',
    'papers_count',
    'max_score',
    'pass_score',
    'fee_per_term',
    'applicable_levels',
    'description',
    'color',
    'icon',
    'sort_order',
    'is_active',
  ];
  protected $casts = [
    'is_principal' => 'boolean',
    'is_subsidiary' => 'boolean',
    'is_active' => 'boolean',
    'applicable_levels' => 'array',
    'max_score' => 'decimal:2',
    'pass_score' => 'decimal:2',
    'fee_per_term' => 'decimal:2',
  ];

  // ==========================================
  // RELATIONSHIPS
  // ==========================================

  /**
   * Seed default subjects for a school based on its school_type
   */
  public static function seedDefaultSubjectsForSchool(int $schoolId): array
  {
    $school = School::find($schoolId);

    if (!$school) {
      return ['count' => 0, 'levels' => [], 'error' => 'School not found'];
    }

    // Check both school_type and type fields (for compatibility)
    $schoolType = $school->school_type ?: $school->type;

    if (!$schoolType) {
      return [
        'count' => 0,
        'levels' => [],
        'school_type' => null,
        'error' => 'School type not set. Please update your school profile with the correct school type.'
      ];
    }

    $educationLevels = self::getEducationLevelsForSchoolType($schoolType);

    if (empty($educationLevels)) {
      return [
        'count' => 0,
        'levels' => [],
        'school_type' => $schoolType,
        'error' => "Unknown school type: {$schoolType}"
      ];
    }

    $count = 0;
    $importedLevels = [];

    foreach ($educationLevels as $level) {
      $subjects = self::DEFAULT_SUBJECTS[$level] ?? [];
      $applicableLevels = self::getLevelsForEducation($level);
      $sortOrder = self::where('school_id', $schoolId)
        ->where('education_level', $level)
        ->max('sort_order') ?? 0;

      foreach ($subjects as $subject) {
        $sortOrder++;
        $created = self::firstOrCreate(
          [
            'school_id' => $schoolId,
            'code' => $subject['code'],
            'education_level' => $level,
          ],
          [
            'name' => $subject['name'],
            'short_name' => $subject['name'],
            'category' => $subject['category'],
            'type' => $subject['type'],
            'is_principal' => $subject['is_principal'] ?? false,
            'is_subsidiary' => $subject['is_subsidiary'] ?? false,
            'papers_count' => $subject['papers'] ?? 1,
            'color' => $subject['color'],
            'icon' => $subject['icon'],
            'applicable_levels' => $applicableLevels,
            'sort_order' => $sortOrder,
            'is_active' => true,
          ]
        );

        if ($created->wasRecentlyCreated) {
          $count++;
        }
      }

      $importedLevels[] = self::EDUCATION_LEVELS[$level] ?? $level;
    }

    return [
      'count' => $count,
      'levels' => $importedLevels,
      'school_type' => $schoolType,
      'error' => null
    ];
  }

  /**
   * Get education levels for a school type
   */
  public static function getEducationLevelsForSchoolType(string $schoolType): array
  {
    return self::SCHOOL_TYPE_LEVELS[$schoolType] ?? [];
  }

  /**
   * Get levels for an education level
   */
  public static function getLevelsForEducation(string $educationLevel): array
  {
    return collect(self::CLASS_LEVELS)
      ->filter(fn($info) => $info['education_level'] === $educationLevel)
      ->keys()
      ->toArray();
  }

  // ==========================================
  // SCOPES
  // ==========================================

  /**
   * Seed default subjects for a school (legacy method - kept for compatibility)
   */
  public static function seedDefaultSubjects(int $schoolId, ?string $educationLevel = null): int
  {
    $count = 0;
    $levels = $educationLevel ? [$educationLevel] : array_keys(self::DEFAULT_SUBJECTS);

    foreach ($levels as $level) {
      $subjects = self::DEFAULT_SUBJECTS[$level] ?? [];
      $applicableLevels = self::getLevelsForEducation($level);
      $sortOrder = 0;

      foreach ($subjects as $subject) {
        $sortOrder++;
        self::firstOrCreate(
          [
            'school_id' => $schoolId,
            'code' => $subject['code'],
            'education_level' => $level,
          ],
          [
            'name' => $subject['name'],
            'short_name' => $subject['name'],
            'category' => $subject['category'],
            'type' => $subject['type'],
            'is_principal' => $subject['is_principal'] ?? false,
            'is_subsidiary' => $subject['is_subsidiary'] ?? false,
            'papers_count' => $subject['papers'] ?? 1,
            'color' => $subject['color'],
            'icon' => $subject['icon'],
            'applicable_levels' => $applicableLevels,
            'sort_order' => $sortOrder,
            'is_active' => true,
          ]
        );
        $count++;
      }
    }

    return $count;
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  /**
   * Department this subject belongs to
   */
  public function department(): BelongsTo
  {
    return $this->belongsTo(Department::class);
  }

  /**
   * Teachers who teach this subject (via pivot table)
   */
  public function teachers(): BelongsToMany
  {
    return $this->belongsToMany(Teacher::class, 'subject_teacher')
      ->withPivot(['class_id', 'role', 'academic_year', 'is_active'])
      ->withTimestamps();
  }

  /**
   * Active teacher assignments for this subject
   */
  public function activeTeachers(): BelongsToMany
  {
    return $this->belongsToMany(Teacher::class, 'subject_teacher')
      ->withPivot(['class_id', 'role', 'academic_year', 'is_active'])
      ->wherePivot('is_active', true)
      ->withTimestamps();
  }

  public function teacherAssignments(): HasMany
  {
    return $this->hasMany(TeacherAssignment::class);
  }

  public function grades(): HasMany
  {
    return $this->hasMany(Grade::class);
  }

  /**
   * Classes that have this subject assigned
   */
  public function classes(): BelongsToMany
  {
    return $this->belongsToMany(Classes::class, 'class_subject', 'subject_id', 'class_id')
      ->withPivot(['is_compulsory', 'periods_per_week', 'stream', 'sort_order', 'is_active'])
      ->wherePivot('is_active', true)
      ->withTimestamps();
  }

  /**
   * All classes (including inactive assignments)
   */
  public function allClasses(): BelongsToMany
  {
    return $this->belongsToMany(Classes::class, 'class_subject', 'subject_id', 'class_id')
      ->withPivot(['is_compulsory', 'periods_per_week', 'stream', 'sort_order', 'is_active'])
      ->withTimestamps();
  }

  public function scopeActive(Builder $query): Builder
  {
    return $query->where('is_active', true);
  }

  /**
   * Subjects assigned to a specific department
   */
  public function scopeByDepartment(Builder $query, int $departmentId): Builder
  {
    return $query->where('department_id', $departmentId);
  }

  /**
   * Subjects not assigned to any department
   */
  public function scopeUnassigned(Builder $query): Builder
  {
    return $query->whereNull('department_id');
  }

  /**
   * Subjects available for assignment (not assigned or assigned to specific dept)
   */
  public function scopeAssignableTo(Builder $query, ?int $departmentId = null): Builder
  {
    return $query->where(function ($q) use ($departmentId) {
      $q->whereNull('department_id');
      if ($departmentId) {
        $q->orWhere('department_id', $departmentId);
      }
    });
  }

  public function scopeForEducationLevel(Builder $query, string $level): Builder
  {
    return $query->where(function ($q) use ($level) {
      $q->where('education_level', $level)
        ->orWhere('education_level', 'all');
    });
  }

  public function scopeForClassLevel(Builder $query, int $classLevel): Builder
  {
    return $query->where(function ($q) use ($classLevel) {
      $q->whereNull('applicable_levels')
        ->orWhereJsonContains('applicable_levels', $classLevel);
    });
  }

  // ==========================================
  // ACCESSORS
  // ==========================================

  public function scopeCompulsory(Builder $query): Builder
  {
    return $query->whereIn('category', ['compulsory', 'core']);
  }

  public function scopeElective(Builder $query): Builder
  {
    return $query->where('category', 'elective');
  }

  public function scopePrincipal(Builder $query): Builder
  {
    return $query->where('is_principal', true);
  }

  public function scopeSubsidiary(Builder $query): Builder
  {
    return $query->where('is_subsidiary', true);
  }

  public function scopeOrdered(Builder $query): Builder
  {
    return $query->orderBy('sort_order')->orderBy('name');
  }

  // ==========================================
  // HELPER METHODS
  // ==========================================

  public function getEducationLevelLabelAttribute(): string
  {
    return self::EDUCATION_LEVELS[$this->education_level] ?? 'Unknown';
  }

  public function getCategoryLabelAttribute(): string
  {
    return self::CATEGORIES[$this->category] ?? 'Unknown';
  }

  public function getTypeLabelAttribute(): string
  {
    return self::TYPES[$this->type] ?? 'Unknown';
  }

  public function getDisplayNameAttribute(): string
  {
    if ($this->code) {
      return "{$this->name} ({$this->code})";
    }
    return $this->name;
  }

  /**
   * Get department name if assigned
   */
  public function getDepartmentNameAttribute(): ?string
  {
    return $this->department?->name;
  }

  /**
   * Check if subject is assigned to a department
   */
  public function getIsAssignedAttribute(): bool
  {
    return !is_null($this->department_id);
  }

  public function getApplicableLevelNamesAttribute(): array
  {
    if (empty($this->applicable_levels)) {
      return [];
    }

    return collect($this->applicable_levels)
      ->map(fn($level) => self::CLASS_LEVELS[$level]['name'] ?? "Level {$level}")
      ->toArray();
  }

  /**
   * Check if subject applies to a specific class level
   */
  public function appliesToClassLevel(int $classLevel): bool
  {
    if (empty($this->applicable_levels)) {
      // Check based on education_level
      $levelInfo = self::CLASS_LEVELS[$classLevel] ?? null;
      if (!$levelInfo) return false;

      return $this->education_level === 'all' ||
        $this->education_level === $levelInfo['education_level'];
    }

    return in_array($classLevel, $this->applicable_levels);
  }
}
