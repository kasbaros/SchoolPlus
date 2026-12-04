<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Casts\SafeDateTimeCast;
use App\Services\departments\DepartmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

class Teacher extends Model
{

  protected $fillable = [
    'school_id',
    'first_name',
    'last_name',
    'email',
    'phone_number',
    'address',
    'dob',
    'gender',
    'hire_date',
    'department_id',
    'subject_specialization',
    'qualification',
    'status',
    'profile_photo',
    'photo',
    'deactivated_at',
    'deactivation_reason',
    'reactivation_reason',
    'reactivated_at',
    'deactivated_by',
    'reactivated_by',
  ];
  protected $casts = [
    'dob' => SafeDateCast::class,
    'hire_date' => SafeDateCast::class,
    'deactivated_at' => SafeDateTimeCast::class,
    'reactivated_at' => SafeDateTimeCast::class,
  ];

  protected static function booted()
  {
    static::addGlobalScope('school', function (Builder $builder) {
      if (Auth::check() && Auth::user()->school_id) {
        $builder->where('school_id', Auth::user()->school_id);
      }
    });
  }

  public function getNameAttribute()
  {
    return "{$this->first_name} {$this->last_name}";
  }

  /**
   * Get full name (alias for name attribute)
   */
  public function getFullNameAttribute()
  {
    return "{$this->first_name} {$this->last_name}";
  }

  /**
   * Subjects this teacher teaches (via pivot table)
   */
  public function subjects(): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'subject_teacher')
      ->withPivot(['class_id', 'role', 'academic_year', 'is_active'])
      ->withTimestamps();
  }

  /**
   * Active subject assignments
   */
  public function activeSubjects(): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'subject_teacher')
      ->withPivot(['class_id', 'role', 'academic_year', 'is_active'])
      ->wherePivot('is_active', true)
      ->withTimestamps();
  }

  /**
   * Check if this teacher is a Head of Department
   */
  public function isHeadOfDepartment(): bool
  {
    return $this->departmentAsHead()->exists();
  }

  /**
   * Department where this teacher is the Head of Department
   * A teacher can only be HOD of ONE department
   */
  public function departmentAsHead(): HasOne
  {
    return $this->hasOne(Department::class, 'head_of_department_id');
  }

  /**
   * Check if this teacher is head of a specific department
   */
  public function isHeadOf(Department $department): bool
  {
    return $this->departmentAsHead?->id === $department->id;
  }

  /**
   * Check if teacher can be assigned as HOD (not already HOD elsewhere)
   */
  public function canBeHeadOfDepartment(?int $excludeDepartmentId = null): bool
  {
    $query = Department::where('head_of_department_id', $this->id);

    if ($excludeDepartmentId) {
      $query->where('id', '!=', $excludeDepartmentId);
    }

    return !$query->exists();
  }

  public function scopeActive($query)
  {
    return $query->where('status', 'active');
  }

  public function headedDepartments(): HasMany
  {
    return $this->hasMany(Department::class, 'teacher_id');
  }

  public function assignments(): HasMany
  {
    return $this->hasMany(TeacherAssignment::class);
  }

  /**
   * Get the user who deactivated this teacher
   */
  public function deactivatedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'deactivated_by');
  }

  /**
   * Get the user who reactivated this teacher
   */
  public function reactivatedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'reactivated_by');
  }

  /**
   * Deactivate the teacher with full audit trail
   */
  public function deactivateWithAudit(string $reason, array $metadata = null): bool
  {
    $this->update([
      'status' => 'inactive',
      'deactivated_at' => now(),
      'deactivation_reason' => $reason,
      'deactivated_by' => auth()->id(),
    ]);

    // Clear HOD status if this teacher was a department head
    $departmentService = app(DepartmentService::class);
    $affectedDepartment = $departmentService->handleTeacherDeactivation($this);

    // Update department relationships
    $this->departments()->updateExistingPivot(
      $this->departments->pluck('id')->toArray(),
      ['is_active' => 0, 'updated_at' => now()]
    );

    // Add affected department to metadata for logging
    if ($affectedDepartment) {
      $metadata = $metadata ?? [];
      $metadata['cleared_hod_from'] = $affectedDepartment->name;
    }

    // Log the deactivation
    DeactivationLog::logDeactivation(
      'teacher',
      $this->id,
      $this->name,
      $reason,
      $metadata
    );

    return true;
  }

  public function departments(): BelongsToMany
  {
    return $this->belongsToMany(Department::class, 'department_teacher', 'teacher_id', 'department_id')
      ->withPivot(['joined_at', 'position', 'is_active'])
      ->withTimestamps();
  }

  /**
   * Reactivate the teacher with full audit trail
   */
  public function reactivateWithAudit(string $reason, array $metadata = null): bool
  {
    $this->update([
      'status' => 'active',
      'deactivation_reason' => null,
      'reactivation_reason' => $reason,
      'reactivated_at' => now(),
      'reactivated_by' => auth()->id(),
    ]);

    // Reactivate department relationships if needed
    if ($metadata['reactivate_departments'] ?? true) {
      $this->departments()->updateExistingPivot(
        $this->departments->pluck('id')->toArray(),
        ['is_active' => 1, 'updated_at' => now()]
      );
    }

    // Log the reactivation
    DeactivationLog::logReactivation(
      'teacher',
      $this->id,
      $this->name,
      $reason,
      $metadata
    );

    return true;
  }

  /**
   * Get deactivation status with details
   */
  public function getDeactivationStatusAttribute(): array
  {
    return [
      'is_deactivated' => $this->isDeactivated(),
      'status' => $this->status,
      'deactivated_at' => $this->deactivated_at,
      'deactivation_reason' => $this->deactivation_reason,
      'deactivated_by_name' => $this->deactivatedBy?->name,
      'reactivated_at' => $this->reactivated_at,
      'reactivation_reason' => $this->reactivation_reason,
      'reactivated_by_name' => $this->reactivatedBy?->name,
      'total_deactivations' => $this->deactivationLogs()->count(),
    ];
  }

  /**
   * Check if teacher is deactivated
   */
  public function isDeactivated(): bool
  {
    return $this->status === 'inactive' && $this->deactivated_at !== null;
  }

  /**
   * Get all deactivation logs for this teacher
   */
  public function deactivationLogs(): HasMany
  {
    return $this->hasMany(DeactivationLog::class, 'entity_id')
      ->where('entity_type', 'teacher')
      ->orderBy('performed_at', 'desc');
  }

}
