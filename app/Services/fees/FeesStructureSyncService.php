<?php

namespace App\Services\fees;

use App\Models\Classes;
use App\Models\Fees;
use App\Models\FeesStructure;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeesStructureSyncService
{
  /**
   * Reference prefix for fees structure adjustments
   */
  public const ADJUSTMENT_REFERENCE = 'FEES_STRUCTURE_ADJUSTMENT';

  /**
   * Sync fees structure for multiple students
   *
   * @param array $studentIds
   * @param int $termId
   * @param int $userId
   * @param string|null $reason
   * @return array Results summary
   */
  public function syncMultipleStudents(array $studentIds, int $termId, int $userId, ?string $reason = null): array
  {
    $results = [
      'success_count' => 0,
      'failed_count' => 0,
      'skipped_count' => 0,
      'total_adjustment' => 0,
      'details' => [],
    ];

    foreach ($studentIds as $studentId) {
      $student = Student::find($studentId);
      if (!$student) {
        $results['failed_count']++;
        $results['details'][] = [
          'student_id' => $studentId,
          'success' => false,
          'message' => 'Student not found',
        ];
        continue;
      }

      // Calculate what adjustment is needed
      $discrepancy = $this->getStudentDiscrepancy($studentId, $termId);

      if (!$discrepancy || abs($discrepancy['difference']) < 1) {
        $results['skipped_count']++;
        $results['details'][] = [
          'student_id' => $studentId,
          'success' => true,
          'message' => 'No adjustment needed',
          'skipped' => true,
        ];
        continue;
      }

      $result = $this->applyAdjustment($studentId, $termId, $discrepancy['difference'], $userId, $reason);

      if ($result['success']) {
        $results['success_count']++;
        $results['total_adjustment'] += $discrepancy['difference'];
      } else {
        $results['failed_count']++;
      }

      $results['details'][] = array_merge(['student_id' => $studentId], $result);
    }

    Log::info('Bulk fees structure sync completed', [
      'term_id' => $termId,
      'user_id' => $userId,
      'success' => $results['success_count'],
      'failed' => $results['failed_count'],
      'skipped' => $results['skipped_count'],
    ]);

    return $results;
  }

  /**
   * Get discrepancy details for a single student
   */
  public function getStudentDiscrepancy(int $studentId, int $termId): ?array
  {
    $student = Student::with('class')->find($studentId);
    if (!$student || !$student->class) {
      return null;
    }

    $section = strtolower($student->section ?? 'day');
    $studentType = $student->student_type ?? 'Default';

    $feesStructure = $this->getFeesStructure(
      $student->school_id,
      $termId,
      $student->class->level,
      $section,
      $studentType
    );

    if (!$feesStructure) {
      return null;
    }

    $expectedAmount = (float)$feesStructure->amount;
    $termFeesAmount = $this->getStudentTermFeesAmount($studentId, $termId);
    $existingAdjustment = $this->getExistingAdjustmentTotal($studentId, $termId);
    $totalCharged = $termFeesAmount + $existingAdjustment;
    $difference = $expectedAmount - $totalCharged;

    return [
      'student_id' => $studentId,
      'expected_amount' => $expectedAmount,
      'term_fees_amount' => $termFeesAmount,
      'existing_adjustments' => $existingAdjustment,
      'total_charged' => $totalCharged,
      'difference' => $difference,
      'fees_structure_id' => $feesStructure->id,
    ];
  }

  /**
   * Get the fees structure for a specific combination
   */
  public function getFeesStructure(int $schoolId, int $termId, string $classLevel, string $section, string $studentType): ?FeesStructure
  {
    $query = FeesStructure::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('term_id', $termId)
      ->where('class_level', $classLevel)
      ->where('scholar_type', $section);

    // Try with specific student type first
    $structure = (clone $query)->where('scholar_segment', $studentType)->first();

    // Fall back to 'Default' if not found
    if (!$structure && $studentType !== 'Default') {
      $structure = (clone $query)->where('scholar_segment', 'Default')->first();
    }

    // Fall back to null scholar_segment
    if (!$structure) {
      $structure = (clone $query)->whereNull('scholar_segment')->first();
    }

    return $structure;
  }

  /**
   * Get the TERM_FEES amount for a student in a term
   */
  public function getStudentTermFeesAmount(int $studentId, int $termId): float
  {
    $term = Term::find($termId);
    if (!$term) {
      return 0.0;
    }

    $termFeesReference = 'TERM_FEES_' . $term->type . '_' . $term->academic_year;

    $termFeesStatement = StudentStatement::withoutGlobalScopes()
      ->where('student_id', $studentId)
      ->where('term_id', $termId)
      ->where('reference', $termFeesReference)
      ->first();

    return $termFeesStatement ? (float)$termFeesStatement->amount : 0.0;
  }

  /**
   * Get total of existing FEES_STRUCTURE_ADJUSTMENT for a student in a term
   */
  public function getExistingAdjustmentTotal(int $studentId, int $termId): float
  {
    $adjustments = StudentStatement::withoutGlobalScopes()
      ->where('student_id', $studentId)
      ->where('term_id', $termId)
      ->where('reference', 'like', self::ADJUSTMENT_REFERENCE . '%')
      ->get();

    $total = 0.0;
    foreach ($adjustments as $adj) {
      if ($adj->transaction_type === 'debit') {
        $total += (float)$adj->amount;
      } else {
        $total -= (float)$adj->amount;
      }
    }

    return $total;
  }

  /**
   * Apply fees structure adjustment for a single student
   *
   * @param int $studentId
   * @param int $termId
   * @param float $adjustmentAmount (positive = increase, negative = decrease)
   * @param int $userId User performing the sync
   * @param string|null $reason Optional reason for the adjustment
   * @return array Result of the operation
   */
  public function applyAdjustment(int $studentId, int $termId, float $adjustmentAmount, int $userId, ?string $reason = null): array
  {
    if (abs($adjustmentAmount) < 1) {
      return ['success' => false, 'message' => 'Adjustment amount too small'];
    }

    try {
      return DB::transaction(function () use ($studentId, $termId, $adjustmentAmount, $userId, $reason) {
        $student = Student::find($studentId);
        if (!$student) {
          throw new Exception("Student not found: {$studentId}");
        }

        $term = Term::find($termId);
        if (!$term) {
          throw new Exception("Term not found: {$termId}");
        }

        // Get current balance (chronologically latest statement)
        $currentBalance = $this->getStudentCurrentBalance($studentId, $termId);

        // Calculate new balance
        $newBalance = $currentBalance + $adjustmentAmount;
        if ($newBalance < 0) {
          // Allow negative adjustments but don't go below 0
          $newBalance = 0;
        }

        $transactionType = $adjustmentAmount >= 0 ? 'debit' : 'credit';
        $description = $adjustmentAmount >= 0
          ? 'Fees structure increase adjustment'
          : 'Fees structure decrease adjustment';

        if ($reason) {
          $description .= " - {$reason}";
        }

        // Create the adjustment statement
        $reference = self::ADJUSTMENT_REFERENCE . '_' . $term->type . '_' . $term->academic_year;

        $statement = StudentStatement::create([
          'school_id' => $student->school_id,
          'student_id' => $studentId,
          'term_id' => $termId,
          'transaction_date' => now()->toDateString(),
          'transaction_type' => $transactionType,
          'amount' => abs($adjustmentAmount),
          'balance' => $newBalance,
          'reference' => $reference,
          'description' => $description,
          'narration' => "Fees structure sync: " . ($adjustmentAmount >= 0 ? '+' : '') . number_format($adjustmentAmount) . " UGX. Synced by user #{$userId}.",
          'category' => 'adjustment',
        ]);

        // Update the fees record
        $fees = Fees::where('student_id', $studentId)
          ->where('term_id', $termId)
          ->first();

        if ($fees) {
          $fees->amount_due = $newBalance;
          $fees->expected_amount = ($fees->expected_amount ?? 0) + $adjustmentAmount;
          $fees->save();
        }

        Log::info('Fees structure adjustment applied', [
          'student_id' => $studentId,
          'term_id' => $termId,
          'adjustment' => $adjustmentAmount,
          'new_balance' => $newBalance,
          'user_id' => $userId,
          'statement_id' => $statement->id,
        ]);

        return [
          'success' => true,
          'statement_id' => $statement->id,
          'adjustment' => $adjustmentAmount,
          'new_balance' => $newBalance,
        ];
      });
    } catch (Exception $e) {
      Log::error('Failed to apply fees structure adjustment', [
        'student_id' => $studentId,
        'term_id' => $termId,
        'adjustment' => $adjustmentAmount,
        'error' => $e->getMessage(),
      ]);

      return [
        'success' => false,
        'message' => $e->getMessage(),
      ];
    }
  }

  /**
   * Get student's current balance for a term
   */
  public function getStudentCurrentBalance(int $studentId, int $termId): float
  {
    $latestStatement = StudentStatement::withoutGlobalScopes()
      ->where('student_id', $studentId)
      ->where('term_id', $termId)
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc')
      ->first();

    return $latestStatement ? (float)$latestStatement->balance : 0.0;
  }

  /**
   * Check if any discrepancies exist for a school/term (for notifications)
   */
  public function hasDiscrepancies(int $schoolId, int $termId): bool
  {
    $result = $this->findDiscrepancies($schoolId, $termId);
    return ($result['summary']['total_affected'] ?? 0) > 0;
  }

  /**
   * Find all discrepancies between current fees structures and student TERM_FEES statements
   *
   * @param int $schoolId
   * @param int $termId
   * @return array
   */
  public function findDiscrepancies(int $schoolId, int $termId): array
  {
    $term = Term::find($termId);
    if (!$term) {
      return ['error' => 'Term not found', 'discrepancies' => []];
    }

    $discrepancies = [];
    $totalAffected = 0;
    $totalDifference = 0;

    // Get all classes for this school
    $classes = Classes::where('school_id', $schoolId)
      ->where('active', 1)
      ->orderBy('level')
      ->orderBy('name')
      ->get();

    foreach ($classes as $class) {
      // Get students in this class
      $students = Student::where('school_id', $schoolId)
        ->where('class_id', $class->id)
        ->where('deactivated', 0)
        ->where('alumni', 0)
        ->get();

      if ($students->isEmpty()) {
        continue;
      }

      // Group students by their fees structure match (section + student_type)
      $groupedStudents = $students->groupBy(function ($student) {
        $section = strtolower($student->section ?? 'day');
        $studentType = $student->student_type ?? 'Default';
        return "{$section}|{$studentType}";
      });

      foreach ($groupedStudents as $groupKey => $studentsInGroup) {
        [$section, $studentType] = explode('|', $groupKey);

        // Find the current fees structure for this group
        $feesStructure = $this->getFeesStructure($schoolId, $termId, $class->level, $section, $studentType);

        if (!$feesStructure) {
          continue; // No structure defined, skip
        }

        $expectedAmount = (float)$feesStructure->amount;

        // Check each student for discrepancy
        $affectedStudents = [];

        foreach ($studentsInGroup as $student) {
          $termFeesAmount = $this->getStudentTermFeesAmount($student->id, $termId);

          // Check if already synced (has FEES_STRUCTURE_ADJUSTMENT for this term)
          $existingAdjustment = $this->getExistingAdjustmentTotal($student->id, $termId);

          // Total charged = TERM_FEES + any previous adjustments
          $totalCharged = $termFeesAmount + $existingAdjustment;

          $difference = $expectedAmount - $totalCharged;

          // Only flag if there's a meaningful difference (> 1 to avoid floating point issues)
          if (abs($difference) > 1) {
            $affectedStudents[] = [
              'id' => $student->id,
              'student_code' => $student->student_code,
              'name' => $student->first_name . ' ' . $student->surname,
              'term_fees_amount' => $termFeesAmount,
              'previous_adjustments' => $existingAdjustment,
              'total_charged' => $totalCharged,
              'expected_amount' => $expectedAmount,
              'difference' => $difference,
              'current_balance' => $this->getStudentCurrentBalance($student->id, $termId),
            ];

            $totalAffected++;
            $totalDifference += $difference;
          }
        }

        if (!empty($affectedStudents)) {
          $discrepancyKey = "{$class->id}_{$section}_{$studentType}";

          $discrepancies[$discrepancyKey] = [
            'class_id' => $class->id,
            'class_name' => $class->name_level,
            'class_level' => $class->level,
            'section' => $section,
            'student_type' => $studentType,
            'fees_structure_id' => $feesStructure->id,
            'expected_amount' => $expectedAmount,
            'affected_count' => count($affectedStudents),
            'total_difference' => collect($affectedStudents)->sum('difference'),
            'students' => $affectedStudents,
          ];
        }
      }
    }

    return [
      'term' => [
        'id' => $term->id,
        'name' => $term->type . ' ' . $term->academic_year,
      ],
      'summary' => [
        'total_affected' => $totalAffected,
        'total_difference' => $totalDifference,
        'groups_with_discrepancies' => count($discrepancies),
      ],
      'discrepancies' => $discrepancies,
    ];
  }

  /**
   * Get a quick count of affected students (lighter than full discrepancy check)
   */
  public function getAffectedCount(int $schoolId, int $termId): int
  {
    $result = $this->findDiscrepancies($schoolId, $termId);
    return $result['summary']['total_affected'] ?? 0;
  }
}
