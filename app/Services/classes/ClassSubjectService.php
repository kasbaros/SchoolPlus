<?php

namespace App\Services\classes;

use App\Models\Classes;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Collection;

class ClassSubjectService
{
  /**
   * Get subjects for a student based on their class
   *
   * @param Student $student
   * @param bool $includeElectives Include elective subjects
   * @return array{subjects: Collection, warning: string|null, source: string}
   */
  public function getSubjectsForStudent(Student $student, bool $includeElectives = true): array
  {
    if (!$student->class) {
      return $this->getAllSchoolSubjects($student->school_id);
    }

    return $this->getSubjectsForClass($student->class, $includeElectives);
  }

  /**
   * Fallback: Get all active subjects for a school
   */
  private function getAllSchoolSubjects(int $schoolId): array
  {
    $subjects = Subject::where('school_id', $schoolId)
      ->where('is_active', true)
      ->orderBy('name')
      ->get();

    return [
      'subjects' => $subjects,
      'warning' => 'Unable to determine class-specific subjects. Showing all school subjects.',
      'source' => 'school_fallback',
    ];
  }

  /**
   * Get subjects for a specific class
   *
   * @param Classes $class
   * @param bool $includeElectives Include elective subjects
   * @return array{subjects: Collection, warning: string|null, source: string}
   */
  public function getSubjectsForClass(Classes $class, bool $includeElectives = true): array
  {
    // First try: Get subjects from class_subject pivot
    $query = $class->subjects();

    if (!$includeElectives) {
      $query->wherePivot('is_compulsory', true);
    }

    $subjects = $query->orderBy('name')->get();

    if ($subjects->isNotEmpty()) {
      return [
        'subjects' => $subjects,
        'warning' => null,
        'source' => 'class_assignment',
      ];
    }

    // Second try: Get subjects by education level
    $educationLevel = $class->education_level;

    if ($educationLevel) {
      $subjects = Subject::where('school_id', $class->school_id)
        ->where('is_active', true)
        ->where(function ($q) use ($educationLevel) {
          $q->where('education_level', $educationLevel)
            ->orWhere('education_level', 'all');
        })
        ->when(!$includeElectives, function ($q) {
          $q->whereIn('category', ['compulsory', 'core', 'learning_area']);
        })
        ->orderBy('name')
        ->get();

      if ($subjects->isNotEmpty()) {
        return [
          'subjects' => $subjects,
          'warning' => "Subjects not configured for {$class->name}. Showing {$educationLevel} level subjects.",
          'source' => 'education_level',
        ];
      }
    }

    // Final fallback: All school subjects
    return $this->getAllSchoolSubjects($class->school_id);
  }

  /**
   * Get compulsory subjects for a class
   */
  public function getCompulsorySubjects(Classes $class): Collection
  {
    $result = $this->getSubjectsForClass($class, false);
    return $result['subjects'];
  }

  /**
   * Get elective subjects for a class
   */
  public function getElectiveSubjects(Classes $class): Collection
  {
    // First check if class has subjects assigned
    $electiveSubjects = $class->electiveSubjects()->get();

    if ($electiveSubjects->isNotEmpty()) {
      return $electiveSubjects;
    }

    // Fallback by education level
    $educationLevel = $class->education_level;

    if ($educationLevel) {
      return Subject::where('school_id', $class->school_id)
        ->where('is_active', true)
        ->where('category', 'elective')
        ->where(function ($q) use ($educationLevel) {
          $q->where('education_level', $educationLevel)
            ->orWhere('education_level', 'all');
        })
        ->orderBy('name')
        ->get();
    }

    return collect();
  }

  /**
   * Get subjects by stream for A-Level classes
   */
  public function getSubjectsByStream(Classes $class, string $stream): Collection
  {
    return $class->subjectsByStream($stream)->get();
  }

  /**
   * Get available streams for a class
   */
  public function getAvailableStreams(Classes $class): array
  {
    return $class->getAvailableStreams();
  }

  /**
   * Check if subjects are configured for a class
   */
  public function hasSubjectsConfigured(Classes $class): bool
  {
    return $class->hasSubjectsAssigned();
  }

  /**
   * Remove a subject from a class
   */
  public function removeSubjectFromClass(Classes $class, int $subjectId): void
  {
    $class->subjects()->detach($subjectId);
  }

  /**
   * Update subject assignment for a class
   */
  public function updateSubjectAssignment(Classes $class, int $subjectId, array $pivotData): void
  {
    $class->subjects()->updateExistingPivot($subjectId, $pivotData);
  }

  /**
   * Auto-assign subjects based on education level
   */
  public function autoAssignSubjects(Classes $class, bool $overwrite = false): int
  {
    if ($class->hasSubjectsAssigned() && !$overwrite) {
      return 0;
    }

    if ($overwrite) {
      $class->subjects()->detach();
    }

    $educationLevel = $class->education_level;

    if (!$educationLevel) {
      return 0;
    }

    $subjects = Subject::where('school_id', $class->school_id)
      ->where('is_active', true)
      ->where(function ($q) use ($educationLevel) {
        $q->where('education_level', $educationLevel)
          ->orWhere('education_level', 'all');
      })
      ->get();

    $subjectData = [];
    $sortOrder = 0;

    foreach ($subjects as $subject) {
      $sortOrder++;
      $isCompulsory = in_array($subject->category, ['compulsory', 'core', 'learning_area']);

      $subjectData[$subject->id] = [
        'is_compulsory' => $isCompulsory,
        'periods_per_week' => $this->getDefaultPeriods($subject->category),
        'stream' => $this->determineStream($subject, $educationLevel),
        'sort_order' => $sortOrder,
      ];
    }

    $this->assignSubjectsToClass($class, $subjectData);

    return count($subjectData);
  }

  /**
   * Get default periods per week based on category
   */
  private function getDefaultPeriods(string $category): int
  {
    return match ($category) {
      'core' => 6,
      'compulsory' => 5,
      'learning_area' => 5,
      'elective' => 4,
      default => 4,
    };
  }

  /**
   * Determine stream for A-Level subjects
   */
  private function determineStream(Subject $subject, string $educationLevel): ?string
  {
    if ($educationLevel !== 'a_level' || !$subject->is_principal) {
      return null;
    }

    if ($subject->type === 'science') {
      return 'Science';
    }

    if (in_array($subject->type, ['humanities', 'language', 'arts', 'religious'])) {
      return 'Arts';
    }

    return null;
  }

  /**
   * Assign subjects to a class
   *
   * @param Classes $class
   * @param array $subjectData Array of ['subject_id' => [...pivot data]]
   * @param bool $sync Whether to sync (replace all) or just attach new
   */
  public function assignSubjectsToClass(Classes $class, array $subjectData, bool $sync = false): void
  {
    $pivotData = [];

    foreach ($subjectData as $subjectId => $data) {
      $pivotData[$subjectId] = [
        'school_id' => $class->school_id,
        'is_compulsory' => $data['is_compulsory'] ?? true,
        'periods_per_week' => $data['periods_per_week'] ?? null,
        'stream' => $data['stream'] ?? null,
        'sort_order' => $data['sort_order'] ?? 0,
        'is_active' => $data['is_active'] ?? true,
      ];
    }

    if ($sync) {
      $class->subjects()->sync($pivotData);
    } else {
      foreach ($pivotData as $subjectId => $pivot) {
        $class->subjects()->attach($subjectId, $pivot);
      }
    }
  }
}
