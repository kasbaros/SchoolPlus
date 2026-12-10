<?php

namespace App\Services\exams;

use App\Models\Classes;
use App\Models\LearnerProject;
use App\Models\Student;
use App\Models\User;
use App\Services\subjects\EnrolmentService;
use Illuminate\Support\Collection;

/**
 * The integrated UCE project each S3–S4 learner does on UNEB's theme.
 * A project belongs to the learner's cohort (their S3 year), so it follows
 * them from S3 into S4.
 */
class ProjectService
{
  public function __construct(private EnrolmentService $enrol)
  {
  }

  public function currentYear(int $schoolId): string
  {
    return $this->enrol->currentYear($schoolId);
  }

  /** The cohort (S3 year) of a learner in a class level during a year. */
  public static function cohortYear(int $classLevel, string $year): ?string
  {
    if (!is_numeric($year)) {
      return null;
    }
    return match ($classLevel) {
      13 => (string) (int) $year,
      14 => (string) ((int) $year - 1),
      default => null,
    };
  }

  /** S3 and S4 classes with learner counts. */
  public function classes(int $schoolId): Collection
  {
    return Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('active', true)
      ->whereIn('level', [13, 14])
      ->withCount(['students' => fn($q) => $q->where('deactivated', false)])
      ->orderBy('level')
      ->orderBy('name')
      ->get();
  }

  /** Learners in a class with their project for the class's cohort (or null). */
  public function roster(int $schoolId, Classes $class, string $year): Collection
  {
    $cohort = self::cohortYear((int) $class->level, $year);

    $students = Student::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('class_id', $class->id)
      ->where('deactivated', false)
      ->orderBy('first_name')
      ->orderBy('surname')
      ->get(['id', 'first_name', 'surname', 'student_code']);

    $projects = LearnerProject::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('cohort_year', $cohort)
      ->whereIn('student_id', $students->pluck('id'))
      ->with('supervisor:id,name')
      ->get()
      ->keyBy('student_id');

    return $students->map(fn($s) => ['student' => $s, 'project' => $projects[$s->id] ?? null]);
  }

  /** The learner's project for the cohort that matches their class this year. */
  public function forStudent(int $schoolId, int $studentId, int $classLevel, string $year): ?LearnerProject
  {
    $cohort = self::cohortYear($classLevel, $year);
    if (!$cohort) {
      return null;
    }

    return LearnerProject::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('student_id', $studentId)
      ->where('cohort_year', $cohort)
      ->first();
  }

  /** Staff who can supervise. */
  public function supervisors(int $schoolId): Collection
  {
    return User::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereNotNull('name')
      ->orderBy('name')
      ->get(['id', 'name']);
  }
}
