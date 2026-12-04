<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;


class Classes extends Model
{
  use HasFactory, SoftDeletes;
  use \App\Traits\AuditsChanges;

  /** Audit trail settings, read by AuditsChanges. */
  protected array $auditLog = ['name' => 'classes'];

  /**
   * Education level mapping based on class level
   */
  public const EDUCATION_LEVELS = [
    'nursery' => [1, 2, 3],           // Baby, Middle, Top
    'primary' => [4, 5, 6, 7, 8, 9, 10], // P1-P7
    'o_level' => [11, 12, 13, 14],    // S1-S4
    'a_level' => [15, 16],            // S5-S6
  ];
  protected $table = 'classes';
  protected $fillable = [
    'school_id',
    'name',
    'level',
    'order',
    'active',
    'class_teacher_id',
    'building',
    'room',
    'capacity',
    'description',
  ];
  protected $dates = ['deleted_at'];
  /**
   * Append computed attributes to JSON serialization
   */
  protected $appends = ['level_name', 'name_level'];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);

    static::addGlobalScope('active', function (Builder $builder) {
      $builder->where('active', true);
    });
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function classTeacher(): BelongsTo
  {
    return $this->belongsTo(Teacher::class, 'class_teacher_id');
  }

  public function feesStructure(): HasOne
  {
    return $this->hasOne(FeesStructure::class, 'class_level', 'level');
  }

  /**
   * All subjects (including inactive) assigned to this class
   */
  public function allSubjects(): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'class_subject', 'class_id', 'subject_id')
      ->withPivot(['is_compulsory', 'periods_per_week', 'stream', 'sort_order', 'is_active'])
      ->orderByPivot('sort_order')
      ->withTimestamps();
  }

  /**
   * Compulsory subjects for this class
   */
  public function compulsorySubjects(): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'class_subject', 'class_id', 'subject_id')
      ->withPivot(['is_compulsory', 'periods_per_week', 'stream', 'sort_order', 'is_active'])
      ->wherePivot('is_active', true)
      ->wherePivot('is_compulsory', true)
      ->orderByPivot('sort_order')
      ->withTimestamps();
  }

  /**
   * Elective subjects for this class
   */
  public function electiveSubjects(): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'class_subject', 'class_id', 'subject_id')
      ->withPivot(['is_compulsory', 'periods_per_week', 'stream', 'sort_order', 'is_active'])
      ->wherePivot('is_active', true)
      ->wherePivot('is_compulsory', false)
      ->orderByPivot('sort_order')
      ->withTimestamps();
  }

  /**
   * Subjects for a specific stream in this class
   */
  public function subjectsByStream(string $stream): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'class_subject', 'class_id', 'subject_id')
      ->withPivot(['is_compulsory', 'periods_per_week', 'stream', 'sort_order', 'is_active'])
      ->wherePivot('is_active', true)
      ->wherePivot('stream', $stream)
      ->orderByPivot('sort_order')
      ->withTimestamps();
  }

  /**
   * Teacher assignments for this class
   */
  public function teacherAssignments(): HasMany
  {
    return $this->hasMany(TeacherAssignment::class, 'class_id');
  }

  public function getLevelNameAttribute(): string
  {
    $levelToName = [
      1 => 'Baby',
      2 => 'Middle',
      3 => 'Top',
      4 => 'P1',
      5 => 'P2',
      6 => 'P3',
      7 => 'P4',
      8 => 'P5',
      9 => 'P6',
      10 => 'P7',
      11 => 'S1',
      12 => 'S2',
      13 => 'S3',
      14 => 'S4',
      15 => 'S5',
      16 => 'S6',
      17 => 'First Year',
      18 => 'Second Year',
      19 => 'Third Year',
      20 => 'Fourth Year',
    ];
    return $levelToName[$this->level] ?? 'Unknown';
  }

  /** "S3", or "S2 Winners" when the class has a real stream name. */
  public function getDisplayNameAttribute(): string
  {
    $stream = trim((string) $this->name);
    $hasStream = $stream !== '' && !in_array(strtolower($stream), ['n/a', 'na', 'none', '-'], true);
    return trim($this->level_name . ($hasStream ? ' ' . $stream : ''));
  }

  public function getNameLevelAttribute(): string
  {
    return $this->level_name . ' - ' . $this->name;
  }

  /**
   * Get the education level for this class
   */
  public function getEducationLevelAttribute(): ?string
  {
    foreach (self::EDUCATION_LEVELS as $level => $classLevels) {
      if (in_array($this->level, $classLevels)) {
        return $level;
      }
    }
    return null;
  }

  public function students(): HasMany
  {
    return $this->hasMany(Student::class, 'class_id');
  }

  public function scopeWithDeactivated($query)
  {
    return $query->withoutGlobalScope('active');
  }

  public function scopeDeactivated($query)
  {
    return $query->withoutGlobalScope('active')->where('active', false);
  }

  /**
   * Scope to filter by education level
   */
  public function scopeForEducationLevel($query, string $educationLevel)
  {
    $levels = self::EDUCATION_LEVELS[$educationLevel] ?? [];
    return $query->whereIn('level', $levels);
  }

  /**
   * Check if subjects have been assigned to this class
   */
  public function hasSubjectsAssigned(): bool
  {
    return $this->subjects()->exists();
  }

  /**
   * Subjects assigned to this class
   */
  public function subjects(): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'class_subject', 'class_id', 'subject_id')
      ->withPivot(['is_compulsory', 'periods_per_week', 'stream', 'sort_order', 'is_active'])
      ->wherePivot('is_active', true)
      ->orderByPivot('sort_order')
      ->withTimestamps();
  }

  /**
   * Get available streams for this class
   */
  public function getAvailableStreams(): array
  {
    return $this->subjects()
      ->whereNotNull('class_subject.stream')
      ->distinct()
      ->pluck('class_subject.stream')
      ->toArray();
  }
}
