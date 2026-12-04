<?php

namespace App\Services\fees;

use App\Models\FeeComponent;
use App\Models\PaymentAllocation;
use App\Models\SchoolFeeSetting;
use App\Models\Student;
use App\Models\StudentStatement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentAllocationService
{
  /**
   * Reallocate all payments for a student (useful for corrections)
   */
  public function reallocateStudentPayments(int $studentId, int $termId): void
  {
    DB::transaction(function () use ($studentId, $termId) {
      // Delete existing allocations
      PaymentAllocation::where('student_id', $studentId)
        ->where('term_id', $termId)
        ->delete();

      // Get all payment statements
      $statements = StudentStatement::where('student_id', $studentId)
        ->where('term_id', $termId)
        ->where('transaction_type', 'credit')
        ->orderBy('created_at')
        ->get();

      // Re-allocate each one
      foreach ($statements as $statement) {
        $this->allocatePayment($statement);
      }
    });
  }

  /**
   * Allocate a payment to fee components based on school settings
   */
  public function allocatePayment(StudentStatement $statement): Collection
  {
    // Only allocate credit transactions (payments)
    if ($statement->transaction_type !== 'credit') {
      return collect();
    }

    // Skip adjustments
    if ($this->isAdjustment($statement->reference)) {
      return collect();
    }

    $student = Student::find($statement->student_id);
    $settings = $this->getSchoolSettings($student->school_id);

    return match ($settings->allocation_method) {
      'priority' => $this->allocateByPriority($statement, $student, $settings),
      'proportional' => $this->allocateProportionally($statement, $student),
      'oldest_first' => $this->allocateOldestFirst($statement, $student),
      default => $this->allocateByPriority($statement, $student, $settings),
    };
  }

  /**
   * Check if a reference is an adjustment (not a real payment)
   */
  protected function isAdjustment(?string $reference): bool
  {
    if (!$reference) return false;

    return str_starts_with($reference, 'FEES_ADJUSTMENT_')
      || str_starts_with($reference, 'BULK_FEES_ADJUSTMENT_')
      || str_starts_with($reference, 'TERM_FEES_')
      || str_starts_with($reference, 'TERM_TRANSITION_')
      || str_starts_with($reference, 'BULK_UPLOAD_FEES_');
  }

  /**
   * Get school fee settings (with defaults)
   */
  protected function getSchoolSettings(int $schoolId): SchoolFeeSetting
  {
    return SchoolFeeSetting::firstOrCreate(
      ['school_id' => $schoolId],
      [
        'allocation_method' => 'priority',
        'allocation_order' => SchoolFeeSetting::DEFAULT_ALLOCATION_ORDER,
      ]
    );
  }

  /**
   * Priority-based allocation: Pay components in specified order
   */
  protected function allocateByPriority(
    StudentStatement $statement,
    Student          $student,
    SchoolFeeSetting $settings
  ): Collection
  {
    $allocations = collect();
    $remainingAmount = $statement->amount;
    $allocationOrder = $settings->getEffectiveAllocationOrder();

    // Get components for this student's fee structure, ordered by priority
    $components = $this->getStudentComponents($student, $statement->term_id)
      ->sortBy(function ($component) use ($allocationOrder) {
        $index = array_search($component->component_type, $allocationOrder);
        return $index === false ? 999 : $index;
      });

    foreach ($components as $component) {
      if ($remainingAmount <= 0) break;

      // Calculate how much is still owed on this component
      $alreadyPaid = $this->getComponentPaidAmount(
        $student->id,
        $statement->term_id,
        $component->id
      );
      $outstanding = max(0, $component->amount - $alreadyPaid);

      if ($outstanding <= 0) continue;

      // Allocate as much as possible to this component
      $allocationAmount = min($remainingAmount, $outstanding);

      $allocation = PaymentAllocation::create([
        'statement_id' => $statement->id,
        'fee_component_id' => $component->id,
        'student_id' => $student->id,
        'term_id' => $statement->term_id,
        'school_id' => $student->school_id,
        'amount' => $allocationAmount,
        'allocation_type' => 'auto',
      ]);

      $allocations->push($allocation);
      $remainingAmount -= $allocationAmount;
    }

    // Handle overpayment (excess) - allocate to first component or leave unallocated
    if ($remainingAmount > 0) {
      Log::info("Overpayment of {$remainingAmount} for student {$student->id}");
      // You could create an "excess" allocation or handle differently
    }

    return $allocations;
  }

  /**
   * Get fee components applicable to a student
   */
  protected function getStudentComponents(Student $student, int $termId): Collection
  {
    return FeeComponent::query()
      ->join('fees_structures as fs', 'fee_components.fees_structure_id', '=', 'fs.id')
      ->join('fees as f', 'f.fees_structure_id', '=', 'fs.id')
      ->where('f.student_id', $student->id)
      ->where('f.term_id', $termId)
      ->select('fee_components.*')  // This gets all columns including `type` and `name`
      ->get();
  }

  /**
   * Get amount already paid toward a specific component
   */
  protected function getComponentPaidAmount(int $studentId, int $termId, int $componentId): float
  {
    return PaymentAllocation::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->where('fee_component_id', $componentId)
      ->sum('amount');
  }

  /**
   * Proportional allocation: Distribute across all components by their share
   */
  protected function allocateProportionally(
    StudentStatement $statement,
    Student          $student
  ): Collection
  {
    $allocations = collect();
    $components = $this->getStudentComponents($student, $statement->term_id);

    $totalExpected = $components->sum('amount');
    if ($totalExpected <= 0) return $allocations;

    foreach ($components as $component) {
      $proportion = $component->amount / $totalExpected;
      $allocationAmount = round($statement->amount * $proportion, 2);

      $allocation = PaymentAllocation::create([
        'statement_id' => $statement->id,
        'fee_component_id' => $component->id,
        'student_id' => $student->id,
        'term_id' => $statement->term_id,
        'school_id' => $student->school_id,
        'amount' => $allocationAmount,
        'allocation_type' => 'auto',
      ]);

      $allocations->push($allocation);
    }

    return $allocations;
  }

  /**
   * FIFO allocation: Pay oldest outstanding balances first
   */
  protected function allocateOldestFirst(
    StudentStatement $statement,
    Student          $student
  ): Collection
  {
    // Similar to priority but ordered by when charges were created
    $allocations = collect();
    $remainingAmount = $statement->amount;

    $components = $this->getStudentComponents($student, $statement->term_id)
      ->sortBy('created_at');

    foreach ($components as $component) {
      if ($remainingAmount <= 0) break;

      $alreadyPaid = $this->getComponentPaidAmount(
        $student->id,
        $statement->term_id,
        $component->id
      );
      $outstanding = max(0, $component->amount - $alreadyPaid);

      if ($outstanding <= 0) continue;

      $allocationAmount = min($remainingAmount, $outstanding);

      $allocation = PaymentAllocation::create([
        'statement_id' => $statement->id,
        'fee_component_id' => $component->id,
        'student_id' => $student->id,
        'term_id' => $statement->term_id,
        'school_id' => $student->school_id,
        'amount' => $allocationAmount,
        'allocation_type' => 'auto',
      ]);

      $allocations->push($allocation);
      $remainingAmount -= $allocationAmount;
    }

    return $allocations;
  }
}
