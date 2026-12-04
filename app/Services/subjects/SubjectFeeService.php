<?php

namespace App\Services\subjects;

use App\Models\SchoolSubjectSetting;
use App\Models\Student;
use App\Models\SubjectCombination;
use Illuminate\Support\Collection;

/**
 * Expected per-term subject charges for a student. Preview only: nothing here
 * writes to student_statements or any other ledger.
 *
 * A combination fee covers the subjects the combination brings in. Every other
 * subject the student takes (compulsory, elective, subsidiary, manual) adds its
 * own fee when it has one. If the combination has no fee, its subjects charge
 * their own fees instead.
 */
class SubjectFeeService
{
  public function __construct(protected EnrolmentService $enrolment)
  {
  }

  public function enabled(int $schoolId): bool
  {
    return (bool) SchoolSubjectSetting::forSchool($schoolId)->subject_fees_enabled;
  }

  /**
   * @param Collection|null $activeRows active student_subjects rows (with subject) for the year, if already loaded
   * @return array{enabled:bool, items:array<int, array{label:string, kind:string, amount:float}>, total:float}
   */
  public function expectedFor(Student $student, ?Collection $activeRows = null, ?SubjectCombination $combination = null): array
  {
    $schoolId = (int) $student->school_id;
    if (!$this->enabled($schoolId)) {
      return ['enabled' => false, 'items' => [], 'total' => 0.0];
    }

    $rows = $activeRows ?? $this->enrolment->activeRows($student, $this->enrolment->currentYear($schoolId));
    if ($combination === null && $student->combination_id) {
      $combination = SubjectCombination::forSchool($schoolId)->withTrashed()->find($student->combination_id);
    }

    $items = [];
    $coveredByCombination = $combination && $combination->fee_per_term !== null;
    if ($coveredByCombination) {
      $items[] = ['label' => $combination->code . ' combination', 'kind' => 'combination', 'amount' => (float) $combination->fee_per_term];
    }

    foreach ($rows as $row) {
      $subject = $row->subject;
      if (!$subject || $subject->fee_per_term === null) {
        continue;
      }
      if ($coveredByCombination && $row->source === 'combination') {
        continue;
      }
      $items[] = ['label' => $subject->name, 'kind' => $row->source, 'amount' => (float) $subject->fee_per_term];
    }

    return ['enabled' => true, 'items' => $items, 'total' => array_sum(array_column($items, 'amount'))];
  }
}
