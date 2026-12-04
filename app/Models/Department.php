<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Department extends Model
{
  protected $fillable = [
    'school_id',
    'name',
    'code',
    'description',
    'head_of_department_id',
    'is_active',
  ];
  protected $casts = [
    'is_active' => 'boolean',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
  ];

  protected static function booted()
  {
    static::addGlobalScope('school', function (Builder $builder) {
      if (Auth::check() && Auth::user()->school_id) {
        $builder->where('departments.school_id', Auth::user()->school_id);
      }
    });
  }

  /* =====================================================
   * RELATIONSHIPS
   * ===================================================== */

  /**
   * Active teachers in this department
   */
  public function activeTeachers(): BelongsToMany
  {
    return $this->belongsToMany(Teacher::class, 'department_teacher')
      ->withPivot(['joined_at', 'position', 'is_active'])
      ->wherePivot('is_active', true)
      ->withTimestamps();
  }

  /**
   * Active subjects under this department
   */
  public function activeSubjects(): HasMany
  {
    return $this->hasMany(Subject::class)->where('is_active', true);
  }

  /**
   * Scope to only active departments
   */
  public function scopeActive(Builder $query): Builder
  {
    return $query->where('is_active', true);
  }

  /**
   * Scope to only inactive departments
   */
  public function scopeInactive(Builder $query): Builder
  {
    return $query->where('is_active', false);
  }

  /**
   * Scope to include counts for listing
   */
  public function scopeWithCounts(Builder $query): Builder
  {
    return $query->withCount(['teachers', 'subjects']);
  }

  /* =====================================================
   * SCOPES
   * ===================================================== */

  /**
   * Scope departments that have an HOD
   */
  public function scopeWithHod(Builder $query): Builder
  {
    return $query->whereNotNull('head_of_department_id');
  }

  /**
   * Scope departments without an HOD
   */
  public function scopeWithoutHod(Builder $query): Builder
  {
    return $query->whereNull('head_of_department_id');
  }

  /**
   * Get HOD full name
   */
  public function getHodNameAttribute(): ?string
  {
    return $this->headOfDepartment?->full_name;
  }

  /**
   * Check if department has an HOD assigned
   */
  public function getHasHodAttribute(): bool
  {
    return !is_null($this->head_of_department_id);
  }

  /**
   * Get status label for display
   */
  public function getStatusLabelAttribute(): string
  {
    return $this->is_active ? 'Active' : 'Inactive';
  }

  /* =====================================================
   * ACCESSORS
   * ===================================================== */

  /**
   * Check if a teacher is in this department
   */
  public function hasTeacher(int $teacherId): bool
  {
    return $this->teachers()->where('teachers.id', $teacherId)->exists();
  }

  /**
   * All teachers in this department (via pivot table)
   */
  public function teachers(): BelongsToMany
  {
    return $this->belongsToMany(Teacher::class, 'department_teacher')
      ->withPivot(['joined_at', 'position', 'is_active'])
      ->withTimestamps();
  }

  /**
   * Check if a teacher is the HOD of this department
   */
  public function isHeadedBy(int $teacherId): bool
  {
    return $this->head_of_department_id === $teacherId;
  }

  /* =====================================================
   * METHODS
   * ===================================================== */

  /**
   * Check if a subject belongs to this department
   */
  public function hasSubject(int $subjectId): bool
  {
    return $this->subjects()->where('id', $subjectId)->exists();
  }

  /**
   * Subjects under this department
   */
  public function subjects(): HasMany
  {
    return $this->hasMany(Subject::class);
  }

  /**
   * @deprecated Use headOfDepartment() instead
   */
  public function head(): BelongsTo
  {
    return $this->headOfDepartment();
  }

  /* =====================================================
   * LEGACY COMPATIBILITY (for gradual migration)
   * Remove these after full migration
   * ===================================================== */

  /**
   * Head of Department (Teacher)
   */
  public function headOfDepartment(): BelongsTo
  {
    return $this->belongsTo(Teacher::class, 'head_of_department_id');
  }

  /**
   * @deprecated Use headOfDepartment() instead
   */
  public function teacher(): BelongsTo
  {
    return $this->headOfDepartment();
  }

  /**
   * Compatibility accessor for old 'status' field
   * @deprecated Use is_active instead
   */
  public function getStatusAttribute(): string
  {
    return $this->is_active ? 'active' : 'inactive';
  }
}
