<?php

namespace App\Services\departments;

use App\Models\Department;
use App\Models\Subject;
use App\Models\Teacher;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class DepartmentService
{
  /**
   * Minimum number of active teachers required to create a department
   */
  public const MIN_TEACHERS_TO_CREATE_DEPT = 5;

  /**
   * Common department names with their codes
   * Used for dropdown suggestions in the UI
   */
  public const COMMON_DEPARTMENTS = [
    'Sciences' => 'SCI',
    'Mathematics' => 'MATH',
    'Languages' => 'LANG',
    'Humanities' => 'HUM',
    'Arts & Design' => 'ARTS',
    'Physical Education' => 'PE',
    'Religious Studies' => 'REL',
    'Vocational Studies' => 'VOC',
    'ICT & Computing' => 'ICT',
    'Business Studies' => 'BUS',
    'Agriculture' => 'AGRI',
    'Home Economics' => 'HEC',
    'Music & Performing Arts' => 'MPA',
  ];

  /**
   * Get teachers remaining (active teachers needed to meet minimum)
   */
  public function getTeachersDeficit(): int
  {
    $active = $this->getActiveTeachersCount();
    return max(0, self::MIN_TEACHERS_TO_CREATE_DEPT - $active);
  }

  /**
   * Get count of active teachers
   */
  public function getActiveTeachersCount(): int
  {
    return Teacher::where('status', 1)->count();
  }

  /**
   * Get teachers eligible to be HOD for a department
   * Rules:
   * - Must be active
   * - Must be a member of the department
   * - Must not be HOD of another department
   */
  public function getEligibleHODs(Department $department): Collection
  {
    // Get teacher IDs in this department
    $departmentTeacherIds = $department->teachers()->pluck('teachers.id');

    if ($departmentTeacherIds->isEmpty()) {
      return collect();
    }

    return Teacher::where('status', 1)
      ->whereIn('id', $departmentTeacherIds)
      ->where(function ($query) use ($department) {
        // Not HOD of any department, OR is current HOD of THIS department
        $query->whereDoesntHave('departmentAsHead')
          ->orWhereHas('departmentAsHead', function ($q) use ($department) {
            $q->where('id', $department->id);
          });
      })
      ->orderBy('first_name')
      ->get();
  }

  /**
   * Get all teachers eligible to be HOD (for new department or general listing)
   * Only checks if they're not already HOD elsewhere
   */
  public function getEligibleHODsGeneral(?int $excludeDepartmentId = null): Collection
  {
    return Teacher::where('status', 1)
      ->where(function ($query) use ($excludeDepartmentId) {
        $query->whereDoesntHave('departmentAsHead');

        if ($excludeDepartmentId) {
          $query->orWhereHas('departmentAsHead', function ($q) use ($excludeDepartmentId) {
            $q->where('id', $excludeDepartmentId);
          });
        }
      })
      ->orderBy('first_name')
      ->get();
  }

  /**
   * Get subjects that can be assigned to a department
   * - Active subjects
   * - Not already assigned to another department
   */
  public function getAssignableSubjects(?int $currentDepartmentId = null): Collection
  {
    return Subject::where('is_active', true)
      ->where(function ($query) use ($currentDepartmentId) {
        $query->whereNull('department_id');

        if ($currentDepartmentId) {
          $query->orWhere('department_id', $currentDepartmentId);
        }
      })
      ->orderBy('name')
      ->get();
  }

  /**
   * Get subjects not yet assigned to any department
   */
  public function getUnassignedSubjects(): Collection
  {
    return Subject::where('is_active', true)
      ->whereNull('department_id')
      ->orderBy('name')
      ->get();
  }

  /**
   * Assign subjects to a department
   */
  public function assignSubjects(Department $department, array $subjectIds): int
  {
    if (empty($subjectIds)) {
      return 0;
    }

    // Only assign subjects that are not already assigned elsewhere
    $count = Subject::whereIn('id', $subjectIds)
      ->where(function ($query) use ($department) {
        $query->whereNull('department_id')
          ->orWhere('department_id', $department->id);
      })
      ->update(['department_id' => $department->id]);

    return $count;
  }

  /**
   * Remove a subject from department (sets department_id to null)
   */
  public function removeSubject(Department $department, int $subjectId): bool
  {
    return Subject::where('id', $subjectId)
        ->where('department_id', $department->id)
        ->update(['department_id' => null]) > 0;
  }

  /**
   * Add teachers to a department
   */
  public function addTeachers(Department $department, array $teacherIds, ?string $position = null): int
  {
    $added = 0;

    foreach ($teacherIds as $teacherId) {
      // Check if already in department
      if (!$department->teachers()->where('teachers.id', $teacherId)->exists()) {
        $department->teachers()->attach($teacherId, [
          'position' => $position,
          'is_active' => true,
          'joined_at' => now(),
        ]);
        $added++;
      }
    }

    return $added;
  }

  /**
   * Remove a teacher from department
   * Also clears HOD if this teacher was the HOD
   */
  public function removeTeacher(Department $department, int $teacherId): bool
  {
    // If this teacher is the HOD, clear the HOD first
    if ($department->head_of_department_id === $teacherId) {
      $department->update(['head_of_department_id' => null]);
    }

    return $department->teachers()->detach($teacherId) > 0;
  }

  /**
   * Handle teacher deactivation
   * Called when a teacher is deactivated - clears their HOD status
   */
  public function handleTeacherDeactivation(Teacher $teacher): ?Department
  {
    // Find if this teacher is HOD of any department
    $department = Department::where('head_of_department_id', $teacher->id)->first();

    if ($department) {
      $department->update(['head_of_department_id' => null]);

      // Log this event for admin notification
      Log::info("HOD cleared for department {$department->name} due to teacher {$teacher->full_name} deactivation", [
        'department_id' => $department->id,
        'teacher_id' => $teacher->id,
      ]);

      return $department;
    }

    return null;
  }

  /**
   * Get department statistics
   */
  public function getDepartmentStats(Department $department): array
  {
    return [
      'teachers_count' => $department->teachers()->count(),
      'active_teachers_count' => $department->teachers()->where('status', 1)->count(),
      'subjects_count' => $department->subjects()->count(),
      'has_hod' => !is_null($department->head_of_department_id),
      'hod_name' => $department->headOfDepartment?->full_name,
    ];
  }

  /**
   * Get overall statistics for all departments
   */
  public function getOverallStats(): array
  {
    $departments = Department::withCount(['teachers', 'subjects'])->get();

    return [
      'total_departments' => $departments->count(),
      'active_departments' => $departments->where('is_active', true)->count(),
      'inactive_departments' => $departments->where('is_active', false)->count(),
      'departments_with_hod' => $departments->whereNotNull('head_of_department_id')->count(),
      'departments_without_hod' => $departments->whereNull('head_of_department_id')->count(),
      'total_teachers' => Teacher::count(),
      'active_teachers' => Teacher::where('status', 1)->count(),
      'assigned_subjects' => Subject::whereNotNull('department_id')->count(),
      'unassigned_subjects' => Subject::whereNull('department_id')->count(),
    ];
  }

  /**
   * Create a department with validation
   */
  public function createDepartment(array $data): Department
  {
    if (!$this->canCreateDepartment()) {
      throw new Exception(
        "Cannot create department. Minimum " . self::MIN_TEACHERS_TO_CREATE_DEPT .
        " active teachers required. Currently have " . $this->getActiveTeachersCount() . "."
      );
    }

    return Department::create([
      'school_id' => $data['school_id'],
      'name' => $data['name'],
      'code' => $data['code'] ?? null,
      'description' => $data['description'] ?? null,
      'head_of_department_id' => null, // HOD assigned after teachers are added
      'is_active' => $data['is_active'] ?? true,
    ]);
  }

  /**
   * Check if school can create a new department
   * Requires minimum number of active teachers
   */
  public function canCreateDepartment(): bool
  {
    return $this->getActiveTeachersCount() >= self::MIN_TEACHERS_TO_CREATE_DEPT;
  }

  /**
   * Update a department
   */
  public function updateDepartment(Department $department, array $data): Department
  {
    $updateData = [
      'name' => $data['name'] ?? $department->name,
      'code' => $data['code'] ?? $department->code,
      'description' => $data['description'] ?? $department->description,
      'is_active' => $data['is_active'] ?? $department->is_active,
    ];

    // Handle HOD assignment if provided
    if (array_key_exists('head_of_department_id', $data)) {
      $this->assignHOD($department, $data['head_of_department_id']);
    }

    $department->update($updateData);
    return $department->fresh();
  }

  /**
   * Assign a teacher as HOD with validation
   *
   * @throws Exception if validation fails
   */
  public function assignHOD(Department $department, ?int $teacherId): void
  {
    if (is_null($teacherId)) {
      // Removing HOD is always allowed
      $department->update(['head_of_department_id' => null]);
      return;
    }

    $teacher = Teacher::findOrFail($teacherId);

    // Rule 1: Teacher must be active
    if (!$teacher->status) {
      throw new Exception("Cannot assign inactive teacher as Head of Department.");
    }

    // Rule 2: Teacher must be a member of this department
    $isMember = $department->teachers()->where('teachers.id', $teacherId)->exists();
    if (!$isMember) {
      throw new Exception("Teacher must be a member of this department before being assigned as HOD.");
    }

    // Rule 3: Teacher cannot be HOD of another department
    $existingDept = Department::where('head_of_department_id', $teacherId)
      ->where('id', '!=', $department->id)
      ->first();

    if ($existingDept) {
      throw new Exception("This teacher is already Head of {$existingDept->name}. A teacher can only lead one department.");
    }

    $department->update(['head_of_department_id' => $teacherId]);
  }

  /**
   * Delete a department
   * Subjects will have department_id set to null (handled by FK constraint)
   */
  public function deleteDepartment(Department $department): bool
  {
    // Detach all teachers first
    $department->teachers()->detach();

    // Delete the department (subjects will be unassigned via FK nullOnDelete)
    return $department->delete();
  }

  /**
   * Get common department names for dropdown
   */
  public function getCommonDepartmentNames(): array
  {
    return self::COMMON_DEPARTMENTS;
  }

  /**
   * Get suggested code for a department name
   */
  public function getSuggestedCode(string $name): ?string
  {
    // Check if it's a known department
    if (isset(self::COMMON_DEPARTMENTS[$name])) {
      return self::COMMON_DEPARTMENTS[$name];
    }

    // Generate a code from the name (first 3-4 letters uppercase)
    $words = explode(' ', $name);
    if (count($words) > 1) {
      // Use first letter of each word
      $code = '';
      foreach ($words as $word) {
        $code .= strtoupper(substr($word, 0, 1));
      }
      return substr($code, 0, 4);
    }

    // Single word - use first 4 letters
    return strtoupper(substr($name, 0, 4));
  }
}
