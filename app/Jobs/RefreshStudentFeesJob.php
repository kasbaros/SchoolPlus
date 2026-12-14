<?php

namespace App\Jobs;

use App\Models\Fees;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Services\fees\FeesCalculationService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class RefreshStudentFeesJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  /**
   * The number of times the job may be attempted.
   *
   * @var int
   */
  public $tries = 3;

  protected array $studentIds = [];
  protected int $termId = 0;
  protected int $retryDepth = 0; // Track retry level to prevent loops.

  /**
   * Create a new job instance.
   */
  public function __construct(
    array $studentIds = [],
    int   $termId = 0,
    int   $retryDepth = 0
  )
  {
    $this->studentIds = $studentIds;
    $this->termId = $termId;
    $this->retryDepth = $retryDepth;
  }

  /**
   * Execute the job.
   */
  public function handle(FeesCalculationService $feesCalculationService): void
  {
    $term = Term::find($this->termId);
    if (!$term) {
      throw new Exception("Term not found: {$this->termId}"); // Fail job → auto-retry up to $tries.
    }

    $expectedCount = count($this->studentIds);
    $students = Student::with(['school', 'currentClass'])->whereIn('id', $this->studentIds)->get();
    $loadedCount = $students->count();

    // Batch summary counters
    $stats = [
      'processed' => 0,
      'term_transitions_applied' => 0,
      'initial_records_created' => 0,
      'missing_statements_after_transition' => 0,
      'base_statement_retries' => 0,
      'failed' => 0,
      'failed_student_ids' => [],
    ];

    if ($loadedCount !== $expectedCount) {
      Log::warning('RefreshStudentFeesJob: Loaded fewer students than expected.', [
        'expected' => $expectedCount,
        'loaded' => $loadedCount,
        'term_id' => $term->id,
      ]);
    }

    $failedStudentIds = [];
    foreach ($students as $student) {
      try {
        $stats['processed']++;

        // Check for missing base statement or Fees for current term.
        $hasBaseStatement = StudentStatement::where('student_id', $student->id)
          ->where('term_id', $term->id)
          ->where('reference', 'like', 'TERM_FEES_%')
          ->exists();
        $hasFeesRecord = Fees::where('student_id', $student->id)
          ->where('term_id', $term->id)
          ->exists();

        if (!$hasBaseStatement || !$hasFeesRecord) {

          // Fetch previous term.
          $previousTerm = Term::where('school_id', $student->school_id)
            ->where('end_date', '<', $term->start_date)
            ->latest('end_date')
            ->first();

          if ($previousTerm) {
            // Use the proper transition method that handles all statement types
            $feesCalculationService->applyNextTermFees($student, $previousTerm, $term);
            $stats['term_transitions_applied']++;

            // Verify all expected statements were created
            $missingStatementTypes = $this->verifyTermStatements($student, $term);
            if (!empty($missingStatementTypes)) {
              $stats['missing_statements_after_transition']++;
            }
          } else {
            // No previous: Create complete base record with proper balance chain
            $this->createInitialTermRecord($student, $term, $feesCalculationService);
            $stats['initial_records_created']++;
          }
        }

        // Calculate fees (now on top of created statements).
        $result = $feesCalculationService->calculateTermFees($student, $term);

        // Verify base statement created/updated.
        $hasBaseStatementPost = StudentStatement::where('student_id', $student->id)
          ->where('term_id', $term->id)
          ->where('reference', 'like', 'TERM_FEES_%')
          ->exists();

        if (!$hasBaseStatementPost) {
          $stats['base_statement_retries']++;
          // Re-call to force, or dispatch single retry.
          $feesCalculationService->calculateTermFees($student, $term);
        }
      } catch (Throwable $e) {
        $stats['failed']++;
        $stats['failed_student_ids'][] = $student->id;
        $failedStudentIds[] = $student->id;
        // Continue to the next student.
        continue;
      }
    }

    // Log batch summary only once
    Log::info('RefreshStudentFeesJob completed', [
      'term_id' => $term->id,
      'term' => $term->type . ' ' . $term->academic_year,
      'retry_depth' => $this->retryDepth,
      'students_processed' => $stats['processed'],
      'term_transitions_applied' => $stats['term_transitions_applied'],
      'initial_records_created' => $stats['initial_records_created'],
      'missing_statements_after_transition' => $stats['missing_statements_after_transition'],
      'base_statement_retries' => $stats['base_statement_retries'],
      'failed_count' => $stats['failed'],
    ]);

    // Log errors only if there are failures
    if (!empty($failedStudentIds)) {
      Log::error('RefreshStudentFeesJob: Some students failed processing', [
        'term_id' => $term->id,
        'failed_count' => count($failedStudentIds),
        'failed_student_ids' => $failedStudentIds,
        'retry_depth' => $this->retryDepth,
      ]);
    }

    // If failures, dispatch retry job (but cap depth to avoid loops).
    if (!empty($failedStudentIds) && $this->retryDepth < 2) { // Max 2 retry levels.
      self::dispatch($failedStudentIds, $this->termId, $this->retryDepth + 1);
    } elseif (!empty($failedStudentIds)) {
      Log::error('RefreshStudentFeesJob: Max retries exceeded for students.', [
        'term_id' => $term->id,
        'failed_count' => count($failedStudentIds),
        'failed_ids' => $failedStudentIds
      ]);
    }

  }

  /**
   * What the student brings into $term: the running balance of the last statement from an
   * earlier term (or untagged) dated before $term starts. Rows already tagged to $term, such
   * as early payments, are left out because calculateTermFees counts them as this term's own.
   * (Balances never go below 0 here, so subtracting those rows back out, as this used to,
   * turned an early payment into a debt.) Matches calculateTermFees' fallback.
   */
  private function balanceBroughtForward(int $studentId, Term $term): float
  {
    $last = StudentStatement::withoutGlobalScopes()->where('student_id', $studentId)
      ->where('transaction_date', '<', $term->start_date)
      ->where(fn ($q) => $q->where('term_id', '!=', $term->id)->orWhereNull('term_id'))
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc')
      ->first();

    return $last ? (float) $last->balance : 0.0;
  }

  /**
   * Verify all expected statement types exist for a term
   */
  private function verifyTermStatements(Student $student, Term $term): array
  {
    $expectedTypes = ['TERM_FEES_'];
    $missingTypes = [];

    foreach ($expectedTypes as $type) {
      $exists = StudentStatement::where('student_id', $student->id)
        ->where('term_id', $term->id)
        ->where('reference', 'like', $type . '%')
        ->exists();

      if (!$exists) {
        $missingTypes[] = $type;
      }
    }

    return $missingTypes;
  }

  /**
   * Create initial term record with proper balance chain
   */
  private function createInitialTermRecord(Student $student, Term $term, FeesCalculationService $feesCalculationService): void
  {

    $feesStructure = $feesCalculationService->getFeesStructure($student, $term, $student->currentClass);
    $newTermAmount = $feesStructure?->amount ?? 0;

    // Log warning if no fees structure found - this results in zero fees for the student
    if (!$feesStructure) {
      Log::warning('ZERO FEES ASSIGNED - No fees structure found for student', [
        'student_id' => $student->id,
        'student_code' => $student->student_code,
        'student_name' => $student->first_name . ' ' . $student->surname,
        'term_id' => $term->id,
        'term_name' => $term->type . ' ' . $term->academic_year,
        'class_level' => $student->currentClass?->level,
        'class_name' => $student->currentClass?->name,
        'section' => $student->section ?? 'NOT SET',
        'student_type' => $student->student_type ?? 'Default',
        'action_required' => 'Create fees structure or assign correct section to student',
      ]);
    } elseif ($newTermAmount <= 0) {
      Log::warning('ZERO FEES ASSIGNED - Fees structure has zero amount', [
        'student_id' => $student->id,
        'student_code' => $student->student_code,
        'fees_structure_id' => $feesStructure->id,
        'term_id' => $term->id,
        'amount' => $newTermAmount,
      ]);
    }

    // The balance brought in from before this (first) term. Rows already tagged to this
    // term, such as early payments, their excess lines and adjustments, are counted by
    // calculateTermFees in their own right, so they are taken back out of the running
    // balance here; otherwise a school that collects before the term opens would see
    // every early payment counted twice. The onboarding opening balance stays in.
    $latestBalance = $this->balanceBroughtForward($student->id, $term);

    // This is the carried forward balance (outstanding from previous terms)
    $carriedForwardBalance = $latestBalance;

    DB::beginTransaction();
    try {
      // Same layout as applyNextTermFees: each term's running balance starts at its own
      // fees, and what came in from before sits on its own TERM_TRANSITION row. (This used
      // to start from the carried-forward and then add it again on the transition row.)
      // Step 1: Create base TERM_FEES statement
      $currentBalance = $newTermAmount;
      StudentStatement::create([
        'school_id' => $student->school_id,
        'student_id' => $student->id,
        'term_id' => $term->id,
        'transaction_date' => $term->start_date,
        'transaction_type' => 'debit',
        'amount' => $newTermAmount,
        'balance' => $currentBalance,
        'reference' => 'TERM_FEES_' . $term->type . '_' . $term->academic_year,
        'description' => "Term fees for {$term->type} {$term->academic_year}",
        'narration' => 'System generated term fees entry',
      ]);

      // Step 2: TERM_TRANSITION for whatever came in, owed (debit) or in credit (credit).
      // calculateTermFees reads this row as the carried-forward; without it, a credit was
      // left to an older running balance and could be lost or counted twice.
      if (abs($carriedForwardBalance) >= 0.01) {
        $owed = $carriedForwardBalance > 0;
        $currentBalance += $carriedForwardBalance;
        StudentStatement::create([
          'school_id' => $student->school_id,
          'student_id' => $student->id,
          'term_id' => $term->id,
          'transaction_date' => $term->start_date,
          'transaction_type' => $owed ? 'debit' : 'credit',
          'amount' => abs($carriedForwardBalance),
          'balance' => $currentBalance,
          'reference' => 'TERM_TRANSITION_' . $term->type . '_' . $term->academic_year,
          'description' => $owed ? 'Balance carried forward from previous terms' : 'Credit carried forward from previous terms',
          'narration' => 'System generated entry for term transition',
        ]);
      }

      // Step 3: Create Fees record with correct totals
      $totalAmountDue = $newTermAmount + $carriedForwardBalance;
      Fees::create([
        'student_id' => $student->id,
        'school_id' => $student->school_id,
        'term_id' => $term->id,
        'fees_structure_id' => $feesStructure?->id ?? null,
        'amount_paid' => 0,
        'amount_due' => $totalAmountDue,
        'expected_amount' => $newTermAmount,
        'excess_amount' => 0,
        'payment_date' => $term->start_date,
      ]);

      // Step 4: Update student record
      $feesCalculationService->updateStudentRecord($student, $totalAmountDue, 0);

      DB::commit();

    } catch (Exception $e) {
      DB::rollBack();
      // Error will be logged in batch summary
      throw $e;
    }
  }
}
