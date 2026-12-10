<?php
//
//
//namespace App\Services\fees;
//
//use App\Exceptions\FeesCalculationException;
//use App\Models\Fees;
//use App\Models\FeesStructure;
//use App\Models\School;
//use App\Models\Student;
//use App\Models\StudentStatement;
//use App\Models\Term;
//use Carbon\Carbon;
//use Exception;
//use Illuminate\Support\Facades\Cache;
//use Illuminate\Support\Facades\DB;
//use Illuminate\Support\Facades\Log;
//use Throwable;
//
//class FeesCalculationService
//{
//  private const LEVEL_MAPPINGS = [
//    'Baby' => 1, 'Middle' => 2, 'Top' => 3,
//    'P1' => 4, 'P2' => 5, 'P3' => 6, 'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10,
//    'S1' => 11, 'S2' => 12, 'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16,
//    'First Year' => 17, 'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20
//  ];
//
//  private const BULK_UPLOAD_PREFIX = 'BULK_UPLOAD_FEES_';
//  private const DEFAULT_SCHOLAR_SEGMENTS = ['Default', 'default'];
//
//
//  public function processPayment(
//    Student $student,
//    float   $amount,
//    string  $reference,
//    string  $narration,
//    ?Term   $term = null,
//    string  $transactionDate
//  ): array
//  {
//    try {
//      $term = $term ?? $this->getCurrentTerm($student->school_id);
//      if (!$term) {
//        throw new FeesCalculationException('No active term found for the school.');
//      }
//
//      // Get current term fees for term-specific tracking
//      $termFees = $this->calculateTermFees($student, $term);
//      $currentTermBalance = $termFees['live_balance_due'];
//      $staticBalance = $termFees['static_total_amount_due'];
//      $currentExcessAmount = $termFees['excess_carried_forward'];
//
//      // CRITICAL FIX: Get the TRUE cumulative balance from the latest statement
//      $latestStatement = StudentStatement::where('student_id', $student->id)
//        ->orderBy('transaction_date', 'desc')
//        ->orderBy('id', 'desc')
//        ->first();
//
//      // Use cumulative balance, not just current term balance
//      $cumulativeBalance = $latestStatement ? $latestStatement->balance : $currentTermBalance;
//
//      Log::info('Payment processing - balance check', [
//        'student_id' => $student->id,
//        'current_term_balance' => $currentTermBalance,
//        'cumulative_balance' => $cumulativeBalance,
//        'latest_statement_id' => $latestStatement?->id,
//        'payment_amount' => $amount
//      ]);
//
//      $excessAmount = 0.0;
//      $currentPayment = $amount;
//
//      // Apply payment to the CUMULATIVE balance
//      $newCumulativeBalance = $cumulativeBalance - $currentPayment;
//      if ($newCumulativeBalance < 0) {
//        $excessAmount = abs($newCumulativeBalance);
//        $currentPayment -= $excessAmount;
//        $newCumulativeBalance = 0.0;
//      }
//
//      // Add any new excess to existing excess
//      $totalExcess = $currentExcessAmount + $excessAmount;
//
//      // Update the "paid" value on student record
//      $student->update([
//        'paid' => DB::raw('paid + ' . $amount),
//      ]);
//
//      // Calculate how much of the payment applies to current term (for return value only)
//      $paymentForCurrentTerm = min($currentPayment, $currentTermBalance);
//      $newTermBalance = max($currentTermBalance - $paymentForCurrentTerm, 0);
//
//      // Update student balances with CUMULATIVE balance
//      $this->updateStudentRecord($student, $newCumulativeBalance, $totalExcess);
//
//      // Create payment statement with CUMULATIVE balance
//      $transactionDateFormatted = $transactionDate ? Carbon::parse($transactionDate)->toDateString() : now()->toDateString();
//      $existingStatement = StudentStatement::where('student_id', $student->id)
//        ->where('term_id', $term->id)
//        ->where('transaction_date', $transactionDateFormatted)
//        ->where('amount', $amount)
//        ->where('reference', $reference)
//        ->where('transaction_type', 'credit')
//        ->first();
//
//      $statement = null;
//
//      if (!$existingStatement) {
//        Log::info('Creating new payment statement', [
//          'student_id' => $student->id,
//          'term_id' => $term->id,
//          'amount' => $amount,
//          'payment_for_current_term' => $paymentForCurrentTerm,
//          'cumulative_balance' => $newCumulativeBalance,
//          'reference' => $reference,
//          'transaction_date' => $transactionDateFormatted,
//        ]);
//
//        $statement = StudentStatement::create([
//          'school_id' => $student->school_id,
//          'student_id' => $student->id,
//          'term_id' => $term->id,
//          'transaction_date' => $transactionDate ?? now(),
//          'transaction_type' => 'credit',
//          'amount' => $currentPayment,
//          'balance' => $newCumulativeBalance, // ← CUMULATIVE balance, not term balance
//          'reference' => $reference,
//          'description' => $reference,
//          'narration' => $narration,
//        ]);
//      }
//
//      // Handle excess amount separately
//      if ($excessAmount > 0) {
//        StudentStatement::create([
//          'school_id' => $student->school_id,
//          'student_id' => $student->id,
//          'term_id' => $term->id,
//          'transaction_type' => 'credit',
//          'transaction_date' => $transactionDate ?? now(),
//          'amount' => $excessAmount,
//          'balance' => 0.0, // Balance is already 0 after excess
//          'reference' => $reference . '_EXCESS',
//          'description' => 'Excess payment carried forward from ' . $reference,
//          'narration' => $narration,
//        ]);
//      }
//
//      // ✅ FIX: Recalculate fees from statements and update fees table
//      // This ensures fees table is always in sync with statements after payment
//      $updatedTermFees = $this->calculateTermFees($student, $term);
//
//      // Use the new optimized cache clearing
//      app(FeesCacheService::class)->clearTransactionRelatedCaches(
//        $student->school_id,
//        $student->id,
//        'payment'
//      );
//
//      return [
//        'total_amount_due' => $staticBalance,
//        'current_due_amount' => $currentTermBalance,
//        'cumulative_balance' => $cumulativeBalance,
//        'total_paid' => $amount,
//        'current_payment' => $currentPayment,
//        'new_balance' => $newCumulativeBalance,
//        'new_term_balance' => $newTermBalance,
//        'payment_for_current_term' => $paymentForCurrentTerm,
//        'excess_amount' => $totalExcess,
//        'adjustments' => $updatedTermFees['adjustments'],
//        'statement' => $statement,
//      ];
//    } catch (Exception $e) {
//      Log::error('Payment processing failed', [
//        'student_id' => $student->id,
//        'amount' => $amount,
//        'reference' => $reference,
//        'error' => $e->getMessage(),
//        'trace' => $e->getTraceAsString()
//      ]);
//      throw new FeesCalculationException('Failed to process payment: ' . $e->getMessage());
//    }
//  }
//
//
//  public function getCurrentTerm(int $schoolId): ?Term
//  {
//    return Term::where('school_id', $schoolId)
//      ->where(function ($query) {
//        $query->where('is_current', 1)
//          ->orWhere(function ($query) {
//            $query->where('start_date', '<=', now())
//              ->where('end_date', '>=', now());
//          });
//      })
//      ->first();
//  }
//
//  public function calculateTermFees(Student $student, Term $term): array
//  {
//    $result = [
//      'static_total_amount_due' => 0.0,
//      'live_balance_due' => 0.0,
//      'carried_forward' => 0.0,
//      'term_specific_fees' => 0.0,
//      'excess_carried_forward' => 0.0,
//      'adjustments' => [],
//      'payments' => 0.0,
//      'total_paid' => 0.0,
//      'excess_amount_used' => 0.0,
//      'term_debits' => 0.0,
//      'pre_term_payments' => 0.0,
//      'requires_student_type_update' => false,
//    ];
//
//    $schoolType = $student->school->type;
//    if (!$student->student_type && $schoolType !== 'nursery-primary' && $schoolType !== 'primary') {
//      Log::warning('Student type not set', [
//        'student_id' => $student->id,
//        'term_id' => $term->id,
//      ]);
//      $result['requires_student_type_update'] = true;
//      $this->updateTermFeeSummary($student, $term, $result);
//      return $result;
//    }
//
//    $termStartDate = $term->start_date;
//
//    // Get the true balance from the end of the previous term. This is the correct carried-forward amount.
//    $lastStatement = StudentStatement::where('student_id', $student->id)
//      ->where('transaction_date', '<', $termStartDate)
//      ->latest('transaction_date')
//      ->first();
//    $carriedForward = $lastStatement?->balance ?? 0.0;
//
//    // Get the standard fees for this term from the fees structure.
//    $feesStructureQuery = FeesStructure::where('school_id', $student->school_id)
//      ->where('term_id', $term->id)
//      ->where('class_level', $student->currentClass->level)
//      ->where('scholar_type', strtolower($student->section ?? ''));
//
//    if ($schoolType === 'nursery-primary' || $schoolType === 'primary') {
//      $feesStructureQuery->where('scholar_segment', 'Default');
//    } else {
//      $feesStructureQuery->where('scholar_segment', $student->student_type);
//    }
//    $feesStructure = $feesStructureQuery->first();
//    $termSpecificFees = $feesStructure?->amount ?? 0.0;
//
//    // Check for a bulk upload, which might override the standard fees.
//    $bulkUploadStatement = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where('reference', 'like', 'BULK_UPLOAD_FEES%')
//      ->first();
//    $baseTermFees = $bulkUploadStatement ? $bulkUploadStatement->amount : $termSpecificFees;
//
//    // Calculate the sum of all adjustments (increments and decrements).
//    $regularAdjustments = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where(function ($query) {
//        $query->where('reference', 'like', 'FEES_ADJUSTMENT_%')
//          ->orWhere('reference', 'like', 'BULK_FEES_ADJUSTMENT_%')
//          ->orWhere('reference', 'like', 'CUSTOM_ADJUSTMENT_%');
//      })
//      ->get();
//
//    $reversalStatements = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where('reference', 'like', 'REVERSAL_%')
//      ->orderBy('created_at', 'desc')
//      ->get();
//
//    $reversedStatementIds = [];
//    foreach ($reversalStatements as $reversal) {
//      if (preg_match('/REVERSAL_(\d+)_/', $reversal->reference, $matches)) {
//        $originalId = $matches[1];
//        if (!isset($reversedStatementIds[$originalId])) {
//          $reversedStatementIds[$originalId] = $reversal;
//        }
//      }
//    }
//
//    $netAdjustments = 0;
//    foreach ($regularAdjustments as $adjustment) {
//      if (!isset($reversedStatementIds[$adjustment->id])) {
//        $netAdjustments += ($adjustment->transaction_type === 'debit' ? $adjustment->amount : -$adjustment->amount);
//      }
//    }
//    $termAdjustments = $regularAdjustments->concat($reversalStatements);
//
//    // Calculate the total amount paid by the student for the term.
//    $previousTerm = Term::where('school_id', $student->school_id)
//      ->where('end_date', '<', $termStartDate)
//      ->orderBy('end_date', 'desc')
//      ->first();
//    $paymentStartDate = $previousTerm ? $previousTerm->end_date : Carbon::parse($termStartDate)->subWeek()->toDateString();
//
//    $termPayments = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%_EXCESS')
//      ->where('reference', 'not like', 'EXCESS_USED_%')
//      ->where('reference', 'not like', 'FEES_ADJUSTMENT_%')
//      ->where('reference', 'not like', 'BULK_FEES_ADJUSTMENT_%')
//      ->where('reference', 'not like', 'PRE_TERM_PAYMENTS_%')
//      ->where('reference', 'not like', 'CUSTOM_ADJUSTMENT_%')
//      ->sum('amount');
//
//    $preTermPayments = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where('transaction_type', 'credit')
//      ->where('transaction_date', '<', $termStartDate)
//      ->where('transaction_date', '>=', $paymentStartDate)
//      ->where('reference', 'not like', '%_EXCESS')
//      ->where('reference', 'not like', 'EXCESS_USED_%')
//      ->where('reference', 'not like', 'FEES_ADJUSTMENT_%')
//      ->where('reference', 'not like', 'BULK_FEES_ADJUSTMENT_%')
//      ->where('reference', 'not like', 'PRE_TERM_PAYMENTS_%')
//      ->where('reference', 'not like', 'CUSTOM_ADJUSTMENT_%')
//      ->sum('amount');
//
//    $excessUsed = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'like', 'EXCESS_USED_%')
//      ->sum('amount');
//
//    $totalPaid = $termPayments + $preTermPayments + $excessUsed;
//
//    // Calculate Total Billed: Previous Balance + Current Term Fees + Adjustments.
//    $staticTotalAmount = $carriedForward + $baseTermFees + $netAdjustments;
//
//    // Calculate Outstanding Balance: Total Billed - Total Paid.
//    $liveBalanceDue = max($staticTotalAmount - $totalPaid, 0.0);
//
//    // Calculate any new excess amount to be carried forward.
//    $excessAmount = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'like', '%_EXCESS')
//      ->sum('amount');
//    $excessCarriedForward = max($excessAmount - $excessUsed, 0.0);
//
//    if ($excessCarriedForward > $staticTotalAmount * 10) {
//      Log::warning('Excess amount capped', [
//        'student_id' => $student->id,
//        'term_id' => $term->id,
//        'original_excess' => $excessCarriedForward,
//        'capped_excess' => 0,
//      ]);
//      $excessCarriedForward = 0.0;
//    }
//
//    $termDebits = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where('transaction_type', 'debit')
//      ->sum('amount');
//
//    Log::debug('Term fees calculated', [
//      'student_id' => $student->id,
//      'term_id' => $term->id,
//      'term_specific_fees' => $termSpecificFees,
//      'net_adjustments' => $netAdjustments,
//      'bulk_upload_amount' => $bulkUploadStatement ? $bulkUploadStatement->amount : 0,
//      'carried_forward' => $carriedForward,
//      'total_paid' => $totalPaid,
//      'excess_used' => $excessUsed,
//      'live_balance_due' => $liveBalanceDue,
//      'static_total_amount_due' => $staticTotalAmount,
//      'statement_count' => StudentStatement::where('student_id', $student->id)->where('term_id', $term->id)->count(),
//    ]);
//
//    $result = [
//      'static_total_amount_due' => $staticTotalAmount,
//      'live_balance_due' => $liveBalanceDue,
//      'carried_forward' => $carriedForward,
//      'term_specific_fees' => $termSpecificFees,
//      'excess_carried_forward' => $excessCarriedForward,
//      'adjustments' => $termAdjustments->map(function ($adjustment) {
//        return [
//          'amount' => $adjustment->amount,
//          'type' => $adjustment->transaction_type === 'debit' ? 'increment' : 'decrement',
//          'description' => $adjustment->description,
//          'date' => $adjustment->transaction_date,
//          'source' => str_contains($adjustment->reference, 'BULK') ? 'bulk' : 'individual',
//        ];
//      })->toArray(),
//      'payments' => $totalPaid,
//      'total_paid' => $totalPaid,
//      'excess_amount_used' => $excessUsed,
//      'term_debits' => $termDebits,
//      'pre_term_payments' => $preTermPayments,
//    ];
//
//    $this->updateTermFeeSummary($student, $term, $result);
//    return $result;
//  }
//
//  private function updateTermFeeSummary(Student $student, Term $term, array $calculatedValues): void
//  {
//    try {
//      Fees::where([
//        'student_id' => $student->id,
//        'school_id' => $student->school_id,
//        'term_id' => $term->id,
//      ])->lockForUpdate()->updateOrCreate(
//        [
//          'student_id' => $student->id,
//          'school_id' => $student->school_id,
//          'term_id' => $term->id,
//        ],
//        [
//          'fees_structure_id' => $this->getFeesStructure($student, $term, $student->class)?->id,
//          'expected_amount' => $calculatedValues['static_total_amount_due'],
//          'amount_due' => $calculatedValues['live_balance_due'],
//          'amount_paid' => $calculatedValues['total_paid'],
//          'excess_amount' => $calculatedValues['excess_carried_forward'],
//          'payment_date' => now()->toDateString(),
//        ]
//      );
//      Log::debug('Fees updated in updateTermFeeSummary:', [
//        'student_id' => $student->id,
//        'term_id' => $term->id,
//        'calculated_values' => $calculatedValues
//      ]);
//    } catch (Exception $e) {
//      Log::error('Failed to update fees in updateTermFeeSummary:', [
//        'error' => $e->getMessage(),
//        'student_id' => $student->id,
//        'term_id' => $term->id
//      ]);
//      throw $e;
//    }
//  }
//
//  public function getFeesStructure(Student $student, Term $term, mixed $studentClass): ?FeesStructure
//  {
//    $classLevel = is_object($studentClass) ? $studentClass->level : $studentClass;
//    $studentType = $student->student_type ?? 'Default';
//
//    $query = FeesStructure::where([
//      'school_id' => $student->school_id,
//      'term_id' => $term->id,
//      'class_level' => $classLevel,
//    ]);
//
//    $query->where(function ($query) use ($student) {
//      $query->where('scholar_type', strtolower($student->section ?? ''));
//    });
//
//    if ($student->school->type === 'secondary') {
//      $query->whereRaw('LOWER(scholar_segment) = ?', [strtolower($studentType)]);
//    } else {
//      $query->whereIn('scholar_segment', self::DEFAULT_SCHOLAR_SEGMENTS);
//    }
//
//    $result = $query->orderBy('scholar_type', 'desc')->first();
//
//    if (!$result) {
//      Log::warning('No fee structure found for student', [
//        'student_id' => $student->id,
//        'term_id' => $term->id,
//        'section' => $student->section,
//        'class_level' => $classLevel,
//        'scholar_segment' => $studentType,
//        'school_type' => $student->school->type,
//      ]);
//    } elseif ($result->amount <= 0) {
//      Log::warning('Fee structure found with zero or negative amount', [
//        'student_id' => $student->id,
//        'term_id' => $term->id,
//        'fees_structure_id' => $result->id,
//        'amount' => $result->amount,
//      ]);
//    }
//
//    return $result;
//  }
//
//  public function updateStudentRecord(Student $student, float $newBalance, float $excessAmount): void
//  {
//    $student->update([
//      'current_amount_due' => $newBalance,
////      'excess_amount' => $excessAmount,
//    ]);
//  }
//
//  /**
//   * Clear all fee-related caches after a transaction
//   *
//   * @param int $schoolId
//   * @param int|null $studentId
//   * @return void
//   */
//  public function clearFeesRelatedCaches(int $schoolId, ?int $studentId = null): void
//  {
//    $cacheKeys = [
//      "current_term_{$schoolId}",
//      "adjustment_options_{$schoolId}",
//      "classes_dropdown_{$schoolId}",
//      "students_fees_data_{$schoolId}",
//    ];
//
//    // Add student-specific cache keys if a student ID is provided
//    if ($studentId) {
//      $cacheKeys[] = "student_fees_{$studentId}";
//      $cacheKeys[] = "student_statements_{$studentId}";
//    }
//
//    foreach ($cacheKeys as $key) {
//      Cache::forget($key);
//    }
//
//    Log::info('Fee-related caches cleared', [
//      'school_id' => $schoolId,
//      'student_id' => $studentId,
//      'cleared_keys' => $cacheKeys
//    ]);
//  }
//
//  public function prepareStudentsData($students)
//  {
//    return $students->map(function ($student) {
//      if (!$student) return null;
//
//      try {
//        $currentTerm = $this->getCurrentTerm($student->school_id);
//        if (!$currentTerm) {
//          throw new FeesCalculationException('No active term found for the school.');
//        }
//
//        $classNameAndLevel = $student->class->name_level ?? 'Unknown';
//
//        $termFees = $this->calculateTermFees($student, $currentTerm);
//
//        $dueAmount = $termFees['live_balance_due'];
//
//        return [
//          'student' => $student,
//          'student_code' => $student->student_code ?? 'N/A',
//          'level' => $classNameAndLevel,
//          'class_name' => $classNameAndLevel,
//          'term' => $currentTerm->type,
//          'term_specific_fees' => $termFees['term_specific_fees'],
//          'carried_forward_amount' => $termFees['carried_forward'],
//          'total_amount_due' => $termFees['static_total_amount_due'],
//          'paid_amount' => $termFees['payments'],
//          'due_amount' => max($dueAmount, 0),
//          'adjustments' => $termFees['adjustments'],
//        ];
//      } catch (Exception $e) {
//        $this->logError($student, $e);
//        return null;
//      }
//    })->filter();
//  }
//
//  private function logError(Student $student, Exception $e): void
//  {
//    Log::error('Error preparing student data', [
//      'student_id' => $student->id ?? 'unknown',
//      'error' => $e->getMessage(),
//      'trace' => $e->getTraceAsString()
//    ]);
//  }
//
//  /**
//   * Apply next-term fees for all students during manual term override
//   *
//   * This is a safe, standalone version used only by forceSetCurrent / syncSchoolToTerm
//   * Does NOT touch the command's logic
//   */
//  public function applyNextTermFeesForManualOverride(School $school, Term $nextTerm, ?Term $previousTerm = null): void
//  {
//    $previousTerm = $previousTerm ?? Term::where('school_id', $school->id)
//      ->where('end_date', '<', $nextTerm->start_date)
//      ->orderBy('end_date', 'desc')
//      ->first();
//
//    // CRITICAL FIX: Handle first term scenario (no previous term)
//    if (!$previousTerm) {
//      Log::info('No previous term found - treating as first term initialization', [
//        'school_id' => $school->id,
//        'next_term_id' => $nextTerm->id,
//      ]);
//
//      // Apply first-term fees (no carry forward needed)
//      $this->applyFirstTermFeesForAllStudents($school, $nextTerm);
//      return;
//    }
//
//    $chunkSize = 100;
//    $processed = 0;
//    $errors = 0;
//    $affectedStudentIds = [];
//
//    Log::info('Starting manual bulk fee application (override)', [
//      'school_id' => $school->id,
//      'previous_term_id' => $previousTerm->id,
//      'next_term_id' => $nextTerm->id,
//    ]);
//
//    Student::where('school_id', $school->id)
//      ->where('deactivated', 0)
//      ->chunk($chunkSize, function ($students) use ($previousTerm, $nextTerm, &$processed, &$errors, &$affectedStudentIds) {
//        foreach ($students as $student) {
//          try {
//            $this->applyNextTermFees($student, $previousTerm, $nextTerm, dryRun: false);
//            $processed++;
//            $affectedStudentIds[] = $student->id;
//          } catch (Throwable $e) {
//            $errors++;
//            Log::error('Manual override: Failed applying fees for student', [
//              'student_id' => $student->id,
//              'from_term_id' => $previousTerm->id,
//              'to_term_id' => $nextTerm->id,
//              'error' => $e->getMessage(),
//            ]);
//          }
//        }
//      });
//
//    // Clear caches after successful processing
//    if ($processed > 0) {
//      app(FeesCacheService::class)->handleBatchOperation($school->id, $affectedStudentIds);
//      Log::info("Manual override: Cleared caches for {$processed} students", [
//        'school_id' => $school->id,
//      ]);
//    }
//
//    Log::info('Manual bulk fee application completed', [
//      'school_id' => $school->id,
//      'next_term_id' => $nextTerm->id,
//      'processed' => $processed,
//      'errors' => $errors,
//    ]);
//  }
//
//  /**
//   * Apply first term fees for all students (no previous term)
//   *
//   * This handles the scenario where a school is setting up their very first term
//   * and there's no balance to carry forward.
//   */
//  private function applyFirstTermFeesForAllStudents(School $school, Term $term): void
//  {
//    $chunkSize = 100;
//    $processed = 0;
//    $errors = 0;
//    $affectedStudentIds = [];
//
//    Log::info('Starting first-term fee initialization', [
//      'school_id' => $school->id,
//      'term_id' => $term->id,
//    ]);
//
//    Student::where('school_id', $school->id)
//      ->where('deactivated', 0)
//      ->chunk($chunkSize, function ($students) use ($term, &$processed, &$errors, &$affectedStudentIds) {
//        foreach ($students as $student) {
//          try {
//            $this->applyFirstTermFees($student, $term);
//            $processed++;
//            $affectedStudentIds[] = $student->id;
//          } catch (Throwable $e) {
//            $errors++;
//            Log::error('First term: Failed applying fees for student', [
//              'student_id' => $student->id,
//              'term_id' => $term->id,
//              'error' => $e->getMessage(),
//            ]);
//          }
//        }
//      });
//
//    // Clear caches after successful processing
//    if ($processed > 0) {
//      app(FeesCacheService::class)->handleBatchOperation($school->id, $affectedStudentIds);
//      Log::info("First term: Cleared caches for {$processed} students", [
//        'school_id' => $school->id,
//      ]);
//    }
//
//    Log::info('First-term fee initialization completed', [
//      'school_id' => $school->id,
//      'term_id' => $term->id,
//      'processed' => $processed,
//      'errors' => $errors,
//    ]);
//  }
//
//  /**
//   * Apply fees for a student's first term (no carry forward)
//   */
//  private function applyFirstTermFees(Student $student, Term $term): void
//  {
//    // Check if fees already exist
//    $existingFees = Fees::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->first();
//
//    $existingBaseStatement = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $term->id)
//      ->where('reference', 'like', 'TERM_FEES_%')
//      ->first();
//
//    if ($existingFees && $existingBaseStatement) {
//      Log::info("First term fees already exist", [
//        'student_id' => $student->id,
//        'term_id' => $term->id
//      ]);
//      return;
//    }
//
//    // Get fee structure for this student
//    $feesStructure = $this->getFeesStructure($student, $term, $student->currentClass);
//
//    if (!$feesStructure) {
//      Log::warning("No fee structure found for first term student", [
//        'student_id' => $student->id,
//        'term_id' => $term->id,
//        'class_level' => $student->currentClass->level ?? 'unknown',
//      ]);
//      return; // Skip gracefully for first term
//    }
//
//    $termAmount = $feesStructure->amount;
//
//    DB::beginTransaction();
//    try {
//      // Update student record
//      $this->updateStudentRecord($student, $termAmount, 0);
//
//      // Create Fees record
//      if (!$existingFees) {
//        Fees::create([
//          'student_id' => $student->id,
//          'school_id' => $student->school_id,
//          'term_id' => $term->id,
//          'fees_structure_id' => $feesStructure->id,
//          'amount_paid' => 0,
//          'amount_due' => $termAmount,
//          'expected_amount' => $termAmount,
//          'excess_amount' => 0,
//          'payment_date' => $term->start_date,
//        ]);
//      }
//
//      // Create statement
//      if (!$existingBaseStatement) {
//        StudentStatement::create([
//          'school_id' => $student->school_id,
//          'student_id' => $student->id,
//          'term_id' => $term->id,
//          'transaction_date' => $term->start_date,
//          'transaction_type' => 'debit',
//          'amount' => $termAmount,
//          'balance' => $termAmount,
//          'reference' => 'TERM_FEES_' . $term->type . '_' . $term->academic_year,
//          'description' => "Term fees for {$term->type} {$term->academic_year}",
//          'narration' => 'System generated term fees entry (first term)',
//        ]);
//      }
//
//      Log::info("Applied first term fees", [
//        'student_id' => $student->id,
//        'term_id' => $term->id,
//        'term_amount' => $termAmount,
//      ]);
//
//      DB::commit();
//    } catch (Exception $e) {
//      DB::rollBack();
//      Log::error("Error applying first term fees: " . $e->getMessage(), [
//        'student_id' => $student->id,
//        'term_id' => $term->id,
//        'trace' => $e->getTraceAsString(),
//      ]);
//      throw new FeesCalculationException("Failed to apply first term fees: " . $e->getMessage());
//    }
//  }
//
//  public function applyNextTermFees(Student $student, Term $previousTerm, Term $nextTerm, bool $dryRun = false): void
//  {
//    $existingFees = Fees::where('student_id', $student->id)
//      ->where('term_id', $nextTerm->id)
//      ->first();
//
//    // Check for existing base statement to enhance idempotency.
//    $existingBaseStatement = StudentStatement::where('student_id', $student->id)
//      ->where('term_id', $nextTerm->id)
//      ->where('reference', 'like', 'TERM_FEES_%')
//      ->first();
//
//    // Only return early if BOTH Fees record AND base statement exist
//    if ($existingFees && $existingBaseStatement) {
//      Log::info("Fees and base statement already exist for term", [
//        'student_id' => $student->id,
//        'term_id' => $nextTerm->id
//      ]);
//      return;
//    }
//
//    // Log what we're going to create/fix
//    if ($existingFees && !$existingBaseStatement) {
//      Log::info("Fees exist but statements missing - creating statements", [
//        'student_id' => $student->id,
//        'term_id' => $nextTerm->id
//      ]);
//    } else if (!$existingFees && $existingBaseStatement) {
//      Log::info("Statements exist but Fees missing - creating Fees record", [
//        'student_id' => $student->id,
//        'term_id' => $nextTerm->id
//      ]);
//    } else {
//      Log::info("Creating complete term transition", [
//        'student_id' => $student->id,
//        'term_id' => $nextTerm->id
//      ]);
//    }
//
//    if (!$student->student_type && $student->school->type !== 'nursery-primary' && $student->school->type !== 'primary') {
//      Log::warning("Cannot apply next term fees - student type not set", [
//        'student_id' => $student->id,
//        'term_id' => $nextTerm->id,
//      ]);
//      throw new FeesCalculationException("Student type not set for student {$student->id}");
//    }
//
//    $previousFees = $this->calculateTermFees($student, $previousTerm);
//    $outstandingBalance = $previousFees['live_balance_due'] ?? 0;
//    $excessAmount = $previousFees['excess_carried_forward'] ?? 0;
//
//    // CRITICAL: Check for gap period adjustments (statements made after previous term ended but before next term starts)
//    // These adjustments may have been assigned to a different term_id or made during the inter-term gap
//    $gapPeriodAdjustment = $this->calculateGapPeriodAdjustments($student, $previousTerm, $nextTerm);
//    if ($gapPeriodAdjustment !== 0.0) {
//      Log::info('Gap period adjustments found', [
//        'student_id' => $student->id,
//        'previous_term_id' => $previousTerm->id,
//        'next_term_id' => $nextTerm->id,
//        'gap_adjustment_amount' => $gapPeriodAdjustment,
//        'original_outstanding_balance' => $outstandingBalance,
//        'new_outstanding_balance' => $outstandingBalance + $gapPeriodAdjustment,
//      ]);
//      $outstandingBalance += $gapPeriodAdjustment;
//    }
//
//    $feesStructure = $this->getFeesStructure($student, $nextTerm, $student->currentClass);
//
//    if (!$feesStructure) {
//      Log::warning("DATA ISSUE - ADMIN ACTION REQUIRED: Student missing fees structure", [
//        'student_id' => $student->id,
//        'student_code' => $student->student_code ?? 'unknown',
//        'student_name' => $student->first_name . ' ' . $student->surname,
//        'next_term_id' => $nextTerm->id,
//        'term_name' => $nextTerm->type . ' ' . $nextTerm->academic_year,
//        'class_level' => $student->currentClass->level ?? 'unknown',
//        'class_name' => $student->currentClass->name ?? 'unknown',
//        'scholar_type' => $student->section ?? 'MISSING - NEEDS ADMIN ASSIGNMENT',
//        'scholar_segment' => $student->student_type ?? 'Default',
//        'issue_type' => empty($student->section) ? 'MISSING_SECTION' : 'NO_FEES_STRUCTURE_FOR_LEVEL',
//        'admin_action' => empty($student->section)
//          ? 'Assign proper section (boarding/day) to student'
//          : 'Create fees structure for class level ' . ($student->currentClass->level ?? 'unknown'),
//      ]);
//
//      // If there's an existing Fees record, don't create statements but don't fail either
//      if ($existingFees) {
//        Log::info("Skipping statement creation - awaiting admin data fix", [
//          'student_id' => $student->id,
//          'student_code' => $student->student_code ?? 'unknown',
//          'fees_id' => $existingFees->id,
//          'term_id' => $nextTerm->id,
//          'message' => 'Student will get statements once data issues are resolved'
//        ]);
//        return; // Skip this student gracefully
//      }
//
//      // If no existing Fees record either, this is a bigger issue
//      throw new FeesCalculationException("No fee structure found for term {$nextTerm->type} {$nextTerm->academic_year} for student {$student->id} ({$student->student_code})");
//    }
//
//    if ($feesStructure->amount <= 0) {
//      Log::error("Fee structure has zero or negative amount", [
//        'student_id' => $student->id,
//        'fees_structure_id' => $feesStructure->id,
//        'term_id' => $nextTerm->id,
//        'amount' => $feesStructure->amount,
//      ]);
//      throw new FeesCalculationException("Invalid fee structure amount for term {$nextTerm->type} {$nextTerm->academic_year}");
//    }
//
//    $newTermAmount = $feesStructure->amount;
//
//    if ($dryRun) {
//      $initialAmountDue = $newTermAmount + $outstandingBalance;
//      $finalAmountDue = max($initialAmountDue - $excessAmount, 0);
//      $remainingExcess = $excessAmount > $initialAmountDue ? $excessAmount - $initialAmountDue : 0;
//
//      Log::info("[Dry Run] Would apply next term fees", [
//        'student_id' => $student->id,
//        'from_term_id' => $previousTerm->id,
//        'to_term_id' => $nextTerm->id,
//        'new_term_amount' => $newTermAmount,
//        'outstanding_balance' => $outstandingBalance,
//        'excess_amount' => $excessAmount,
//        'final_amount_due' => $finalAmountDue,
//        'remaining_excess' => $remainingExcess,
//      ]);
//      return;
//    }
//
//    DB::beginTransaction();
//    try {
//      $initialAmountDue = $newTermAmount + $outstandingBalance;
//      $finalAmountDue = max($initialAmountDue - $excessAmount, 0);
//      $remainingExcess = $excessAmount > $initialAmountDue ? $excessAmount - $initialAmountDue : 0;
//
//      Log::info("Calculating fees for next term", [
//        'student_id' => $student->id,
//        'new_term_amount' => $newTermAmount,
//        'outstanding_balance' => $outstandingBalance,
//        'excess_amount' => $excessAmount,
//        'final_amount_due' => $finalAmountDue,
//        'remaining_excess' => $remainingExcess,
//      ]);
//
//      $this->updateStudentRecord($student, $finalAmountDue, $remainingExcess);
//
//      // Create or update Fees record
//      if ($existingFees) {
//        // Update existing Fees record with correct values
//        $existingFees->update([
//          'fees_structure_id' => $feesStructure->id,
//          'amount_due' => $finalAmountDue,
//          'expected_amount' => $newTermAmount,
//          'excess_amount' => $remainingExcess,
//          'payment_date' => $nextTerm->start_date,
//        ]);
//        Log::info("Updated existing Fees record", [
//          'student_id' => $student->id,
//          'term_id' => $nextTerm->id,
//          'fees_id' => $existingFees->id
//        ]);
//      } else {
//        // Create new Fees record
//        Fees::create([
//          'student_id' => $student->id,
//          'school_id' => $student->school_id,
//          'term_id' => $nextTerm->id,
//          'fees_structure_id' => $feesStructure->id,
//          'amount_paid' => 0,
//          'amount_due' => $finalAmountDue,
//          'expected_amount' => $newTermAmount,
//          'excess_amount' => $remainingExcess,
//          'payment_date' => $nextTerm->start_date,
//        ]);
//      }
//
//      // Only create statements if they don't exist
//      $statementsCreated = false;
//
//      // CRITICAL: Check for pre-existing statements in the new term (e.g., adjustments made before term officially started)
//      $preExistingNewTermBalance = $this->getPreExistingNewTermBalance($student->id, $nextTerm);
//
//      if (!$existingBaseStatement) {
//        // Determine TERM_FEES balance based on whether TERM_TRANSITION will exist
//        // - If TERM_TRANSITION will exist (has carried forward): TERM_FEES = just term amount
//        // - If no TERM_TRANSITION (no carried forward): TERM_FEES = term amount + pre-existing adjustments
//        $termFeesBalance = ($outstandingBalance > 0)
//          ? $newTermAmount  // Has carried forward, so just term amount here
//          : $newTermAmount + $preExistingNewTermBalance;  // No carried forward, include adjustments
//
//        StudentStatement::create([
//          'school_id' => $student->school_id,
//          'student_id' => $student->id,
//          'term_id' => $nextTerm->id,
//          'transaction_date' => $nextTerm->start_date,
//          'transaction_type' => 'debit',
//          'amount' => $newTermAmount,
//          'balance' => $termFeesBalance,
//          'reference' => 'TERM_FEES_' . $nextTerm->type . '_' . $nextTerm->academic_year,
//          'description' => "Term fees for {$nextTerm->type} {$nextTerm->academic_year}",
//          'narration' => 'System generated term fees entry',
//        ]);
//
//        if ($preExistingNewTermBalance > 0 && $outstandingBalance <= 0) {
//          Log::info('TERM_FEES includes pre-existing adjustments (no carried forward)', [
//            'student_id' => $student->id,
//            'term_id' => $nextTerm->id,
//            'pre_existing_balance' => $preExistingNewTermBalance,
//            'new_term_amount' => $newTermAmount,
//            'term_fees_balance' => $termFeesBalance,
//          ]);
//        }
//
//        $statementsCreated = true;
//      }
//
//      if ($outstandingBalance > 0) {
//        $existingTransitionStatement = StudentStatement::where('student_id', $student->id)
//          ->where('term_id', $nextTerm->id)
//          ->where('reference', 'like', 'TERM_TRANSITION_%')
//          ->first();
//
//        if (!$existingTransitionStatement) {
//          // TERM_TRANSITION: Balance = TERM_FEES + carried forward + pre-existing adjustments
//          $carryBalance = $newTermAmount + $outstandingBalance + $preExistingNewTermBalance;
//          StudentStatement::create([
//            'school_id' => $student->school_id,
//            'student_id' => $student->id,
//            'term_id' => $nextTerm->id,
//            'transaction_date' => $nextTerm->start_date,
//            'transaction_type' => 'debit',
//            'amount' => $outstandingBalance,
//            'balance' => $carryBalance,  // Cumulative: TERM_FEES + carried forward + pre-existing
//            'reference' => 'TERM_TRANSITION_' . $nextTerm->type . '_' . $nextTerm->academic_year,
//            'description' => 'Balance carried forward from previous term',
//            'narration' => 'System generated entry for term transition',
//          ]);
//
//          if ($preExistingNewTermBalance > 0) {
//            Log::info('TERM_TRANSITION includes pre-existing adjustments', [
//              'student_id' => $student->id,
//              'term_id' => $nextTerm->id,
//              'pre_existing_balance' => $preExistingNewTermBalance,
//              'new_term_amount' => $newTermAmount,
//              'outstanding_balance' => $outstandingBalance,
//              'carry_balance' => $carryBalance,
//            ]);
//          }
//
//          $statementsCreated = true;
//        }
//      }
//
//      // CRITICAL FIX: If we created new statements, recalculate balances from TERM_TRANSITION onwards
//      // This handles the scenario where statements are created AFTER payments already exist
//      if ($statementsCreated) {
//        $this->recalculateBalancesFromTermTransition($student->id, $nextTerm);
//      }
//
//      // =====================================================================
//      // CRITICAL FIX: Initialize $latestBalance before using it
//      // This was causing "Undefined variable $latestBalance" errors
//      // =====================================================================
//      $latestBalance = $initialAmountDue; // Default to initial amount due
//
//      // Get the actual latest balance from the most recent statement we created
//      $lastCreatedStatement = StudentStatement::where('student_id', $student->id)
//        ->where('term_id', $nextTerm->id)
//        ->whereIn('reference', [
//          'TERM_FEES_' . $nextTerm->type . '_' . $nextTerm->academic_year,
//          'TERM_TRANSITION_' . $nextTerm->type . '_' . $nextTerm->academic_year
//        ])
//        ->orderBy('id', 'desc')
//        ->first();
//
//      if ($lastCreatedStatement) {
//        $latestBalance = $lastCreatedStatement->balance;
//      }
//
//      Log::debug('Calculated latestBalance for excess application', [
//        'student_id' => $student->id,
//        'term_id' => $nextTerm->id,
//        'initial_amount_due' => $initialAmountDue,
//        'latest_balance' => $latestBalance,
//        'from_statement' => $lastCreatedStatement ? $lastCreatedStatement->reference : 'default',
//      ]);
//      // =====================================================================
//      // END OF $latestBalance FIX
//      // =====================================================================
//
//      if ($excessAmount > 0) {
//        // Check if excess statement already exists
//        $existingExcessStatement = StudentStatement::where('student_id', $student->id)
//          ->where('term_id', $nextTerm->id)
//          ->where('reference', 'like', 'EXCESS_APPLICATION_%')
//          ->first();
//
//        if (!$existingExcessStatement) {
//          $appliedExcess = min($excessAmount, $initialAmountDue);
//          $excessBalance = $latestBalance - $appliedExcess;
//          StudentStatement::create([
//            'school_id' => $student->school_id,
//            'student_id' => $student->id,
//            'term_id' => $nextTerm->id,
//            'transaction_date' => $nextTerm->start_date,
//            'transaction_type' => 'credit',
//            'amount' => $appliedExcess,
//            'balance' => $excessBalance,
//            'reference' => 'EXCESS_APPLICATION_' . $nextTerm->type . '_' . $nextTerm->academic_year,
//            'description' => 'Excess amount applied from previous term',
//            'narration' => 'System generated entry for excess application',
//          ]);
//          $latestBalance = $excessBalance;
//        } else {
//          $latestBalance = $existingExcessStatement->balance;
//        }
//      }
//
//      Log::info("Applied next term fees", [
//        'student_id' => $student->id,
//        'term_id' => $nextTerm->id,
//        'new_term_amount' => $newTermAmount,
//        'outstanding_balance' => $outstandingBalance,
//        'excess_amount' => $excessAmount,
//        'final_amount_due' => $finalAmountDue,
//        'remaining_excess' => $remainingExcess,
//      ]);
//
//      DB::commit();
//    } catch (Exception $e) {
//      DB::rollBack();
//      Log::error("Error applying next term fees: " . $e->getMessage(), [
//        'student_id' => $student->id,
//        'next_term_id' => $nextTerm->id,
//        'trace' => $e->getTraceAsString(),
//      ]);
//      throw new FeesCalculationException("Failed to apply next term fees: " . $e->getMessage());
//    }
//  }
//
//  /**
//   * Calculate adjustments made during the gap period between terms.
//   *
//   * Gap period = After (previousTerm->end_date + grace period) AND before nextTerm->start_date
//   *
//   * This handles the scenario where:
//   * 1. Previous term ends
//   * 2. Grace period passes
//   * 3. User makes an adjustment during the gap
//   * 4. New term starts
//   *
//   * Without this, adjustments in the gap period would be missed during term transition.
//   *
//   * @param Student $student
//   * @param Term $previousTerm
//   * @param Term $nextTerm
//   * @return float Net adjustment amount (positive = increase balance, negative = decrease)
//   */
//  private function calculateGapPeriodAdjustments(Student $student, Term $previousTerm, Term $nextTerm): float
//  {
//    $gracePeriodDays = (int)env('TERM_TRANSITION_GRACE_PERIOD_DAYS', 5);
//    $gapStartDate = $previousTerm->end_date->copy()->addDays($gracePeriodDays)->startOfDay();
//    $gapEndDate = $nextTerm->start_date->copy()->startOfDay();
//
//    // If gap period is invalid (next term starts before/on grace period end), no gap adjustments possible
//    if ($gapEndDate->lte($gapStartDate)) {
//      return 0.0;
//    }
//
//    Log::debug('Checking for gap period adjustments', [
//      'student_id' => $student->id,
//      'previous_term_end' => $previousTerm->end_date->toDateString(),
//      'grace_period_days' => $gracePeriodDays,
//      'gap_start_date' => $gapStartDate->toDateString(),
//      'gap_end_date' => $gapEndDate->toDateString(),
//    ]);
//
//    // Find all adjustment statements in the gap period
//    // These may have been assigned to ANY term_id (or even the new term's ID if someone pre-assigned it)
//    // CRITICAL: We EXCLUDE adjustments assigned to nextTerm because those are already counted
//    // in the next term's calculations. We only want truly "orphaned" adjustments.
//    $gapStatements = StudentStatement::where('student_id', $student->id)
//      ->where('transaction_date', '>=', $gapStartDate)
//      ->where('transaction_date', '<', $gapEndDate)
//      ->where(function ($query) {
//        $query->where('reference', 'like', 'FEES_ADJUSTMENT_%')
//          ->orWhere('reference', 'like', 'BULK_FEES_ADJUSTMENT_%')
//          ->orWhere('reference', 'like', 'CUSTOM_ADJUSTMENT_%');
//      })
//      // Only capture truly orphaned adjustments:
//      // - NOT assigned to previous term (already counted there)
//      // - NOT assigned to next term (already counted there)
//      // - OR assigned to null (truly orphaned)
//      ->where(function ($query) use ($previousTerm, $nextTerm) {
//        $query->whereNull('term_id')
//          ->orWhere(function ($q) use ($previousTerm, $nextTerm) {
//            $q->where('term_id', '!=', $previousTerm->id)
//              ->where('term_id', '!=', $nextTerm->id);
//          });
//      })
//      ->get();
//
//    if ($gapStatements->isEmpty()) {
//      Log::debug('No gap period adjustments found', ['student_id' => $student->id]);
//      return 0.0;
//    }
//
//    // Calculate net adjustment: debits increase balance, credits decrease
//    $netAdjustment = 0.0;
//    foreach ($gapStatements as $statement) {
//      if ($statement->transaction_type === 'debit') {
//        $netAdjustment += $statement->amount;
//      } else {
//        $netAdjustment -= $statement->amount;
//      }
//    }
//
//    Log::info('Gap period adjustments calculated', [
//      'student_id' => $student->id,
//      'gap_statements_count' => $gapStatements->count(),
//      'net_adjustment' => $netAdjustment,
//      'statements' => $gapStatements->map(fn($s) => [
//        'id' => $s->id,
//        'reference' => $s->reference,
//        'type' => $s->transaction_type,
//        'amount' => $s->amount,
//        'date' => $s->transaction_date,
//        'term_id' => $s->term_id,
//      ])->toArray(),
//    ]);
//
//    return $netAdjustment;
//  }
//
//  /**
//   * Get the balance from pre-existing statements in the new term.
//   *
//   * This handles the case where adjustments were made and assigned to the new term
//   * BEFORE the term officially started and the term transition job ran.
//   *
//   * Example scenario:
//   * 1. Previous term ends, student balance is 0
//   * 2. Adjustment of 10k made, assigned to new term (term_id = new term)
//   * 3. Term transition job runs, creates TERM_FEES
//   * 4. TERM_FEES should know about the 10k and set balance = 10k + term fees
//   *
//   * @param int $studentId
//   * @param Term $newTerm
//   * @return float The balance from pre-existing statements, or 0 if none
//   */
//  private function getPreExistingNewTermBalance(int $studentId, Term $newTerm): float
//  {
//    // Find statements that:
//    // 1. Are assigned to the new term
//    // 2. Were created BEFORE the term start date (pre-term adjustments)
//    // 3. Are NOT system-generated term statements (TERM_FEES, TERM_TRANSITION, etc.)
//    $preExistingStatements = StudentStatement::where('student_id', $studentId)
//      ->where('term_id', $newTerm->id)
//      ->where('transaction_date', '<', $newTerm->start_date)
//      ->where('reference', 'not like', 'TERM_FEES_%')
//      ->where('reference', 'not like', 'TERM_TRANSITION_%')
//      ->where('reference', 'not like', 'EXCESS_APPLICATION_%')
//      ->where('reference', 'not like', 'GAP_ADJUSTMENT_CARRY_%')
//      ->orderBy('transaction_date', 'desc')
//      ->orderBy('id', 'desc')
//      ->get();
//
//    if ($preExistingStatements->isEmpty()) {
//      return 0.0;
//    }
//
//    // Calculate net balance from pre-existing statements
//    // Debits increase balance, credits decrease
//    $netBalance = 0.0;
//    foreach ($preExistingStatements as $statement) {
//      if ($statement->transaction_type === 'debit') {
//        $netBalance += $statement->amount;
//      } else {
//        $netBalance -= $statement->amount;
//      }
//    }
//
//    Log::debug('Pre-existing new term balance calculated', [
//      'student_id' => $studentId,
//      'term_id' => $newTerm->id,
//      'pre_existing_statements_count' => $preExistingStatements->count(),
//      'net_balance' => $netBalance,
//      'statements' => $preExistingStatements->map(fn($s) => [
//        'id' => $s->id,
//        'reference' => $s->reference,
//        'type' => $s->transaction_type,
//        'amount' => $s->amount,
//        'date' => $s->transaction_date,
//      ])->toArray(),
//    ]);
//
//    return max($netBalance, 0.0);
//  }
//
//  /**
//   * Recalculate balances from TERM_TRANSITION onwards
//   * Uses TERM_TRANSITION balance as the starting point (which is correct)
//   * Only recalculates statements that come AFTER it chronologically
//   */
//  private function recalculateBalancesFromTermTransition(int $studentId, Term $term): void
//  {
//    try {
//      // Find TERM_TRANSITION statement for this term
//      $termTransition = StudentStatement::where('student_id', $studentId)
//        ->where('term_id', $term->id)
//        ->where('reference', 'like', 'TERM_TRANSITION_%')
//        ->first();
//
//      if (!$termTransition) {
//        Log::info('No TERM_TRANSITION found, skipping balance recalculation', [
//          'student_id' => $studentId,
//          'term_id' => $term->id
//        ]);
//        return;
//      }
//
//      // Get all statements AFTER the TERM_TRANSITION (by transaction_date)
//      $statementsAfter = StudentStatement::where('student_id', $studentId)
//        ->where(function ($query) use ($termTransition) {
//          $query->where('transaction_date', '>', $termTransition->transaction_date)
//            ->orWhere(function ($q) use ($termTransition) {
//              $q->where('transaction_date', '=', $termTransition->transaction_date)
//                ->where('id', '>', $termTransition->id);
//            });
//        })
//        ->orderBy('transaction_date', 'asc')
//        ->orderBy('id', 'asc')
//        ->get();
//
//      if ($statementsAfter->isEmpty()) {
//        Log::info('No statements after TERM_TRANSITION', [
//          'student_id' => $studentId,
//          'term_id' => $term->id
//        ]);
//        return;
//      }
//
//      Log::info('Starting balance recalculation from TERM_TRANSITION', [
//        'student_id' => $studentId,
//        'term_id' => $term->id,
//        'transition_balance' => $termTransition->balance,
//        'statements_to_update' => $statementsAfter->count()
//      ]);
//
//      // Use TERM_TRANSITION balance as starting point
//      $runningBalance = $termTransition->balance;
//      $updatedCount = 0;
//
//      foreach ($statementsAfter as $statement) {
//        $oldBalance = $statement->balance;
//
//        // Calculate new running balance
//        if ($statement->transaction_type === 'debit') {
//          $runningBalance += $statement->amount;
//        } else {
//          $runningBalance -= $statement->amount;
//        }
//
//        // Update balance if changed
//        if ($statement->balance != $runningBalance) {
//          $statement->balance = $runningBalance;
//          $statement->save();
//          $updatedCount++;
//        }
//      }
//
//      Log::info('Balance recalculation from TERM_TRANSITION completed', [
//        'student_id' => $studentId,
//        'term_id' => $term->id,
//        'statements_updated' => $updatedCount,
//        'final_balance' => $runningBalance
//      ]);
//    } catch (Exception $e) {
//      Log::error('Error recalculating balances from TERM_TRANSITION', [
//        'student_id' => $studentId,
//        'term_id' => $term->id,
//        'error' => $e->getMessage(),
//        'trace' => $e->getTraceAsString()
//      ]);
//      throw new FeesCalculationException("Failed to recalculate balances: " . $e->getMessage());
//    }
//  }
//
//}


namespace App\Services\fees;

use App\Exceptions\FeesCalculationException;
use App\Models\Fees;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Models\User;
use App\Services\Financial\FinancialAidService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class FeesCalculationService
{
  private const LEVEL_MAPPINGS = [
    'Baby' => 1, 'Middle' => 2, 'Top' => 3,
    'P1' => 4, 'P2' => 5, 'P3' => 6, 'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10,
    'S1' => 11, 'S2' => 12, 'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16,
    'First Year' => 17, 'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20
  ];

  private const BULK_UPLOAD_PREFIX = 'BULK_UPLOAD_FEES_';
  private const DEFAULT_SCHOLAR_SEGMENTS = ['Default', 'default'];


  public function processPayment(
    Student $student,
    float   $amount,
    string  $reference,
    string  $narration,
    ?Term   $term = null,
    string  $transactionDate,
    array   $receiptContext = []
  ): array
  {
    try {
      $term = $term ?? $this->getCurrentTerm($student->school_id);
      if (!$term) {
        throw new FeesCalculationException('No active term found for the school.');
      }

      // Get current term fees for term-specific tracking
      $termFees = $this->calculateTermFees($student, $term);
      $currentTermBalance = $termFees['live_balance_due'];
      $staticBalance = $termFees['static_total_amount_due'];
      $currentExcessAmount = $termFees['excess_carried_forward'];

      // CRITICAL FIX: Get the TRUE cumulative balance from the latest statement
      $latestStatement = StudentStatement::where('student_id', $student->id)
        ->orderBy('transaction_date', 'desc')
        ->orderBy('id', 'desc')
        ->first();

      // Use cumulative balance, not just current term balance
      $cumulativeBalance = $latestStatement ? $latestStatement->balance : $currentTermBalance;

      Log::info('Payment processing - balance check', [
        'student_id' => $student->id,
        'current_term_balance' => $currentTermBalance,
        'cumulative_balance' => $cumulativeBalance,
        'latest_statement_id' => $latestStatement?->id,
        'payment_amount' => $amount
      ]);

      $excessAmount = 0.0;
      $currentPayment = $amount;

      // Apply payment to the CUMULATIVE balance
      $newCumulativeBalance = $cumulativeBalance - $currentPayment;
      if ($newCumulativeBalance < 0) {
        $excessAmount = abs($newCumulativeBalance);
        $currentPayment -= $excessAmount;
        $newCumulativeBalance = 0.0;
      }

      // Add any new excess to existing excess
      $totalExcess = $currentExcessAmount + $excessAmount;

      // Update the "paid" value on student record
      $student->update([
        'paid' => DB::raw('paid + ' . $amount),
      ]);

      // Calculate how much of the payment applies to current term (for return value only)
      $paymentForCurrentTerm = min($currentPayment, $currentTermBalance);
      $newTermBalance = max($currentTermBalance - $paymentForCurrentTerm, 0);

      // Update student balances with CUMULATIVE balance
      $this->updateStudentRecord($student, $newCumulativeBalance, $totalExcess);

      // Create payment statement with CUMULATIVE balance
      $transactionDateFormatted = $transactionDate ? Carbon::parse($transactionDate)->toDateString() : now()->toDateString();
      $existingStatement = StudentStatement::where('student_id', $student->id)
        ->where('term_id', $term->id)
        ->where('transaction_date', $transactionDateFormatted)
        ->where('amount', $amount)
        ->where('reference', $reference)
        ->where('transaction_type', 'credit')
        ->first();

      $statement = null;

      if (!$existingStatement) {
        Log::info('Creating new payment statement', [
          'student_id' => $student->id,
          'term_id' => $term->id,
          'amount' => $amount,
          'payment_for_current_term' => $paymentForCurrentTerm,
          'cumulative_balance' => $newCumulativeBalance,
          'reference' => $reference,
          'transaction_date' => $transactionDateFormatted,
        ]);

        $statement = StudentStatement::create([
          'school_id' => $student->school_id,
          'student_id' => $student->id,
          'term_id' => $term->id,
          'transaction_date' => $transactionDate ?? now(),
          'transaction_type' => 'credit',
          'amount' => $currentPayment,
          'balance' => $newCumulativeBalance, // ← CUMULATIVE balance, not term balance
          'reference' => $reference,
          'description' => $reference,
          'narration' => $narration,
        ]);
      }

      // Handle excess amount separately
      $excessStatement = null;
      if ($excessAmount > 0) {
        $excessStatement = StudentStatement::create([
          'school_id' => $student->school_id,
          'student_id' => $student->id,
          'term_id' => $term->id,
          'transaction_type' => 'credit',
          'transaction_date' => $transactionDate ?? now(),
          'amount' => $excessAmount,
          'balance' => 0.0, // Balance is already 0 after excess
          'reference' => $reference . '_EXCESS',
          'description' => 'Excess payment carried forward from ' . $reference,
          'narration' => $narration,
        ]);
      }

      // Every payment gets a numbered receipt, in this same transaction: desk, MSACCO
      // API and bulk uploads alike. A duplicate (no new statement) gets none.
      $receipt = $statement && \App\Services\receipts\ReceiptService::enabled()
        ? app(\App\Services\receipts\ReceiptService::class)->issueForPayment($student, $term, $statement, $excessStatement, $receiptContext)
        : null;

      // ✅ FIX: Recalculate fees from statements and update fees table
      // This ensures fees table is always in sync with statements after payment
      $updatedTermFees = $this->calculateTermFees($student, $term);

      // Use the new optimized cache clearing
      app(FeesCacheService::class)->clearTransactionRelatedCaches(
        $student->school_id,
        $student->id,
        'payment'
      );

      return [
        'total_amount_due' => $staticBalance,
        'current_due_amount' => $currentTermBalance,
        'cumulative_balance' => $cumulativeBalance,
        'total_paid' => $amount,
        'current_payment' => $currentPayment,
        'new_balance' => $newCumulativeBalance,
        'new_term_balance' => $newTermBalance,
        'payment_for_current_term' => $paymentForCurrentTerm,
        'excess_amount' => $totalExcess,
        'adjustments' => $updatedTermFees['adjustments'],
        'statement' => $statement,
        'receipt' => $receipt,
      ];
    } catch (Exception $e) {
      Log::error('Payment processing failed', [
        'student_id' => $student->id,
        'amount' => $amount,
        'reference' => $reference,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      throw new FeesCalculationException('Failed to process payment: ' . $e->getMessage());
    }
  }


  public function getCurrentTerm(int $schoolId): ?Term
  {
    return Term::where('school_id', $schoolId)
      ->where(function ($query) {
        $query->where('is_current', 1)
          ->orWhere(function ($query) {
            $query->where('start_date', '<=', now())
              ->where('end_date', '>=', now());
          });
      })
      ->first();
  }

  public function calculateTermFees(Student $student, Term $term): array
  {
    $result = [
      'static_total_amount_due' => 0.0,
      'live_balance_due' => 0.0,
      'carried_forward' => 0.0,
      'term_specific_fees' => 0.0,
      'excess_carried_forward' => 0.0,
      'adjustments' => [],
      'payments' => 0.0,
      'total_paid' => 0.0,
      'excess_amount_used' => 0.0,
      'term_debits' => 0.0,
      'pre_term_payments' => 0.0,
      'requires_student_type_update' => false,
    ];

    $schoolType = $student->school->type;
    if (!$student->student_type && $schoolType !== 'nursery-primary' && $schoolType !== 'primary') {
      Log::warning('Student type not set', [
        'student_id' => $student->id,
        'term_id' => $term->id,
      ]);
      $result['requires_student_type_update'] = true;
      $this->updateTermFeeSummary($student, $term, $result);
      return $result;
    }

    $termStartDate = $term->start_date;

    // Get the true balance from the end of the previous term. This is the correct carried-forward amount.
    $lastStatement = StudentStatement::where('student_id', $student->id)
      ->where('transaction_date', '<', $termStartDate)
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc') // same-day rows (TERM_FEES then TERM_TRANSITION): the later row holds the true running balance
      ->first();
    $carriedForward = $lastStatement?->balance ?? 0.0;

    // When this term already has its TERM_TRANSITION row, that row's amount is exactly what was
    // carried in. Prefer it over the previous running balance, which can be inflated by an older
    // double-counted TERM_FEES row and would make the term look owed twice.
    $transitionStatement = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('reference', 'like', 'TERM_TRANSITION_%')
      ->orderBy('id')
      ->first();
    if ($transitionStatement) {
      $carriedForward = (float) $transitionStatement->amount;
    }

    // Get the standard fees for this term from the fees structure.
    $feesStructureQuery = FeesStructure::where('school_id', $student->school_id)
      ->where('term_id', $term->id)
      ->where('class_level', $student->currentClass->level)
      ->where('scholar_type', strtolower($student->section ?? ''));

    if ($schoolType === 'nursery-primary' || $schoolType === 'primary') {
      $feesStructureQuery->whereIn('scholar_segment', self::DEFAULT_SCHOLAR_SEGMENTS);
    } else {
      // Case-insensitive match for secondary school scholar_segment
      $feesStructureQuery->whereRaw('LOWER(scholar_segment) = ?', [strtolower($student->student_type ?? 'Default')]);
    }
    $feesStructure = $feesStructureQuery->first();
    $termSpecificFees = $feesStructure?->amount ?? 0.0;

    // What the student was actually billed wins over today's structure amount.
    // The structure can be edited after billing (or the student can change
    // class), and recomputing from it would invent or erase a balance.
    $billedTermFees = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('reference', 'like', 'TERM_FEES\_%')
      ->where('transaction_type', 'debit')
      ->orderBy('id')
      ->value('amount');
    if ($billedTermFees !== null) {
      $termSpecificFees = (float) $billedTermFees;
    }

    // Check for a bulk upload, which might override the standard fees.
    $bulkUploadStatement = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('reference', 'like', 'BULK_UPLOAD_FEES%')
      ->first();
    $baseTermFees = $bulkUploadStatement ? $bulkUploadStatement->amount : $termSpecificFees;

    // Calculate the sum of all adjustments (increments and decrements).
    // FEES_STRUCTURE_ADJUSTMENT rows are what a structure edit after billing charged
    // on top of the billed TERM_FEES row, so they belong with the adjustments now that
    // the billed amount (not today's structure) is the base.
    $regularAdjustments = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where(function ($query) {
        $query->where('reference', 'like', 'FEES_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'BULK_FEES_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'CUSTOM_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'FEES_STRUCTURE_ADJUSTMENT_%');
      })
      ->get();

    $reversalStatements = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('reference', 'like', 'REVERSAL_%')
      ->orderBy('created_at', 'desc')
      ->get();

    $reversedStatementIds = [];
    foreach ($reversalStatements as $reversal) {
      if (preg_match('/REVERSAL_(\d+)_/', $reversal->reference, $matches)) {
        $originalId = $matches[1];
        if (!isset($reversedStatementIds[$originalId])) {
          $reversedStatementIds[$originalId] = $reversal;
        }
      }
    }

    // A cancelled receipt reverses its payment lines (REVERSAL_<id>_PAYMENT); those
    // payments and their _EXCESS splits no longer count as paid.
    $reversedIds = array_map('intval', array_keys($reversedStatementIds));

    $netAdjustments = 0;
    foreach ($regularAdjustments as $adjustment) {
      if (!isset($reversedStatementIds[$adjustment->id])) {
        $netAdjustments += ($adjustment->transaction_type === 'debit' ? $adjustment->amount : -$adjustment->amount);
      }
    }
    $termAdjustments = $regularAdjustments->concat($reversalStatements);

    // Calculate the total amount paid by the student for the term.
    $previousTerm = Term::where('school_id', $student->school_id)
      ->where('end_date', '<', $termStartDate)
      ->orderBy('end_date', 'desc')
      ->first();
    $paymentStartDate = $previousTerm ? $previousTerm->end_date : Carbon::parse($termStartDate)->subWeek()->toDateString();

    $termPayments = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%_EXCESS')
      ->where('reference', 'not like', 'EXCESS_USED_%')
      ->where('reference', 'not like', 'FEES_ADJUSTMENT_%')
      ->where('reference', 'not like', 'BULK_FEES_ADJUSTMENT_%')
      ->where('reference', 'not like', 'PRE_TERM_PAYMENTS_%')
      ->where('reference', 'not like', 'CUSTOM_ADJUSTMENT_%')
      ->where('reference', 'not like', 'FEES_STRUCTURE_ADJUSTMENT_%')
      ->whereNotIn('id', $reversedIds)
      ->sum('amount');

    $preTermPayments = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('transaction_type', 'credit')
      ->where('transaction_date', '<', $termStartDate)
      ->where('transaction_date', '>=', $paymentStartDate)
      ->where('reference', 'not like', '%_EXCESS')
      ->where('reference', 'not like', 'EXCESS_USED_%')
      ->where('reference', 'not like', 'FEES_ADJUSTMENT_%')
      ->where('reference', 'not like', 'BULK_FEES_ADJUSTMENT_%')
      ->where('reference', 'not like', 'PRE_TERM_PAYMENTS_%')
      ->where('reference', 'not like', 'CUSTOM_ADJUSTMENT_%')
      ->where('reference', 'not like', 'FEES_STRUCTURE_ADJUSTMENT_%')
      ->whereNotIn('id', $reversedIds)
      ->sum('amount');

    $excessUsed = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('transaction_type', 'credit')
      ->where('reference', 'like', 'EXCESS_USED_%')
      ->sum('amount');

    // Financial aid counts as money received (its AID-… line is a credit), so a reversed
    // award (REV-AID-… debit) takes that amount back off what has been received.
    $aidReversed = (float) StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('transaction_type', 'debit')
      ->where('reference', 'like', 'REV-AID-%')
      ->sum('amount');

    $totalPaid = $termPayments + $preTermPayments + $excessUsed - $aidReversed;

    // Calculate Total Billed: Previous Balance + Current Term Fees + Adjustments.
    $staticTotalAmount = $carriedForward + $baseTermFees + $netAdjustments;

    // Calculate Outstanding Balance: Total Billed - Total Paid.
    $liveBalanceDue = max($staticTotalAmount - $totalPaid, 0.0);

    // Calculate any new excess amount to be carried forward.
    $excessAmount = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('transaction_type', 'credit')
      ->where('reference', 'like', '%_EXCESS')
      ->whereNotIn('id', $reversedIds)
      ->sum('amount');
    $excessCarriedForward = max($excessAmount - $excessUsed, 0.0);

    if ($excessCarriedForward > $staticTotalAmount * 10) {
      Log::warning('Excess amount capped', [
        'student_id' => $student->id,
        'term_id' => $term->id,
        'original_excess' => $excessCarriedForward,
        'capped_excess' => 0,
      ]);
      $excessCarriedForward = 0.0;
    }

    $termDebits = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $term->id)
      ->where('transaction_type', 'debit')
      ->sum('amount');

    Log::debug('Term fees calculated', [
      'student_id' => $student->id,
      'term_id' => $term->id,
      'term_specific_fees' => $termSpecificFees,
      'net_adjustments' => $netAdjustments,
      'bulk_upload_amount' => $bulkUploadStatement ? $bulkUploadStatement->amount : 0,
      'carried_forward' => $carriedForward,
      'total_paid' => $totalPaid,
      'excess_used' => $excessUsed,
      'live_balance_due' => $liveBalanceDue,
      'static_total_amount_due' => $staticTotalAmount,
      'statement_count' => StudentStatement::where('student_id', $student->id)->where('term_id', $term->id)->count(),
    ]);

    $result = [
      'static_total_amount_due' => $staticTotalAmount,
      'live_balance_due' => $liveBalanceDue,
      'carried_forward' => $carriedForward,
      'term_specific_fees' => $termSpecificFees,
      'excess_carried_forward' => $excessCarriedForward,
      'adjustments' => $termAdjustments->map(function ($adjustment) {
        return [
          'amount' => $adjustment->amount,
          'type' => $adjustment->transaction_type === 'debit' ? 'increment' : 'decrement',
          'description' => $adjustment->description,
          'date' => $adjustment->transaction_date,
          'source' => str_contains($adjustment->reference, 'BULK') ? 'bulk' : 'individual',
        ];
      })->toArray(),
      'payments' => $totalPaid,
      'total_paid' => $totalPaid,
      'excess_amount_used' => $excessUsed,
      'term_debits' => $termDebits,
      'pre_term_payments' => $preTermPayments,
    ];

    $this->updateTermFeeSummary($student, $term, $result);
    return $result;
  }

  private function updateTermFeeSummary(Student $student, Term $term, array $calculatedValues): void
  {
    try {
      Fees::where([
        'student_id' => $student->id,
        'school_id' => $student->school_id,
        'term_id' => $term->id,
      ])->lockForUpdate()->updateOrCreate(
        [
          'student_id' => $student->id,
          'school_id' => $student->school_id,
          'term_id' => $term->id,
        ],
        [
          'fees_structure_id' => $this->getFeesStructure($student, $term, $student->class)?->id,
          'expected_amount' => $calculatedValues['static_total_amount_due'],
          'amount_due' => $calculatedValues['live_balance_due'],
          'amount_paid' => $calculatedValues['total_paid'],
          'excess_amount' => $calculatedValues['excess_carried_forward'],
          'payment_date' => now()->toDateString(),
        ]
      );
      $this->syncStudentBalance($student, $term, $calculatedValues);
      Log::debug('Fees updated in updateTermFeeSummary:', [
        'student_id' => $student->id,
        'term_id' => $term->id,
        'calculated_values' => $calculatedValues
      ]);
    } catch (Exception $e) {
      Log::error('Failed to update fees in updateTermFeeSummary:', [
        'error' => $e->getMessage(),
        'student_id' => $student->id,
        'term_id' => $term->id
      ]);
      throw $e;
    }
  }

  public function getFeesStructure(Student $student, Term $term, mixed $studentClass): ?FeesStructure
  {
    $classLevel = is_object($studentClass) ? $studentClass->level : $studentClass;
    $studentType = $student->student_type ?? 'Default';

    $query = FeesStructure::where([
      'school_id' => $student->school_id,
      'term_id' => $term->id,
      'class_level' => $classLevel,
    ]);

    $query->where(function ($query) use ($student) {
      $query->where('scholar_type', strtolower($student->section ?? ''));
    });

    if ($student->school->type === 'secondary') {
      $query->whereRaw('LOWER(scholar_segment) = ?', [strtolower($studentType)]);
    } else {
      $query->whereIn('scholar_segment', self::DEFAULT_SCHOLAR_SEGMENTS);
    }

    $result = $query->orderBy('scholar_type', 'desc')->first();

    if (!$result) {
      Log::warning('No fee structure found for student', [
        'student_id' => $student->id,
        'term_id' => $term->id,
        'section' => $student->section,
        'class_level' => $classLevel,
        'scholar_segment' => $studentType,
        'school_type' => $student->school->type,
      ]);
    } elseif ($result->amount <= 0) {
      Log::warning('Fee structure found with zero or negative amount', [
        'student_id' => $student->id,
        'term_id' => $term->id,
        'fees_structure_id' => $result->id,
        'amount' => $result->amount,
      ]);
    }

    return $result;
  }

  /**
   * Keep the student's headline balance in step with their latest term.
   * fees_balance > 0 is money owed; < 0 is an overpayment held on account (monitoring reads it that way).
   * Earlier terms are recalculated during transitions, so they must not overwrite the headline.
   */
  private function syncStudentBalance(Student $student, Term $term, array $calculatedValues): void
  {
    if (!empty($calculatedValues['requires_student_type_update'])) {
      return;
    }

    $laterTermStarted = Term::where('school_id', $student->school_id)
      ->where('start_date', '>', $term->start_date)
      ->where('start_date', '<=', now())
      ->exists();
    if ($laterTermStarted) {
      return;
    }

    $due = (float) ($calculatedValues['live_balance_due'] ?? 0);
    $excess = (float) ($calculatedValues['excess_carried_forward'] ?? 0);

    Student::withoutGlobalScopes()->whereKey($student->id)->update([
      'current_amount_due' => $due,
      'fees_balance' => $due > 0 ? $due : -$excess,
    ]);
  }

  public function updateStudentRecord(Student $student, float $newBalance, float $excessAmount): void
  {
    $student->update([
      'current_amount_due' => $newBalance,
      'excess_amount' => $excessAmount,
    ]);
  }

  /**
   * Clear all fee-related caches after a transaction
   *
   * @param int $schoolId
   * @param int|null $studentId
   * @return void
   */
  public function clearFeesRelatedCaches(int $schoolId, ?int $studentId = null): void
  {
    $cacheKeys = [
      "current_term_{$schoolId}",
      "adjustment_options_{$schoolId}",
      "classes_dropdown_{$schoolId}",
      "students_fees_data_{$schoolId}",
    ];

    // Add student-specific cache keys if a student ID is provided
    if ($studentId) {
      $cacheKeys[] = "student_fees_{$studentId}";
      $cacheKeys[] = "student_statements_{$studentId}";
    }

    foreach ($cacheKeys as $key) {
      Cache::forget($key);
    }

    Log::info('Fee-related caches cleared', [
      'school_id' => $schoolId,
      'student_id' => $studentId,
      'cleared_keys' => $cacheKeys
    ]);
  }

  public function prepareStudentsData($students)
  {
    return $students->map(function ($student) {
      if (!$student) return null;

      try {
        $currentTerm = $this->getCurrentTerm($student->school_id);
        if (!$currentTerm) {
          throw new FeesCalculationException('No active term found for the school.');
        }

        $classNameAndLevel = $student->class->name_level ?? 'Unknown';

        $termFees = $this->calculateTermFees($student, $currentTerm);

        $dueAmount = $termFees['live_balance_due'];

        return [
          'student' => $student,
          'student_code' => $student->student_code ?? 'N/A',
          'level' => $classNameAndLevel,
          'class_name' => $classNameAndLevel,
          'term' => $currentTerm->type,
          'term_specific_fees' => $termFees['term_specific_fees'],
          'carried_forward_amount' => $termFees['carried_forward'],
          'total_amount_due' => $termFees['static_total_amount_due'],
          'paid_amount' => $termFees['payments'],
          'due_amount' => max($dueAmount, 0),
          'adjustments' => $termFees['adjustments'],
        ];
      } catch (Exception $e) {
        $this->logError($student, $e);
        return null;
      }
    })->filter();
  }

  private function logError(Student $student, Exception $e): void
  {
    Log::error('Error preparing student data', [
      'student_id' => $student->id ?? 'unknown',
      'error' => $e->getMessage(),
      'trace' => $e->getTraceAsString()
    ]);
  }

  /**
   * Apply next-term fees for all students during manual term override
   *
   * This is a safe, standalone version used only by forceSetCurrent / syncSchoolToTerm
   * Does NOT touch the command's logic
   */
  public function applyNextTermFeesForManualOverride(School $school, Term $nextTerm, ?Term $previousTerm = null): array
  {
    $previousTerm = $previousTerm ?? Term::where('school_id', $school->id)
      ->where('end_date', '<', $nextTerm->start_date)
      ->orderBy('end_date', 'desc')
      ->first();

    if (!$previousTerm) {
      Log::info('No previous term found during manual override - skipping fee application', [
        'school_id' => $school->id,
        'next_term_id' => $nextTerm->id,
      ]);
      return ['processed' => 0, 'errors' => 0, 'skipped_no_previous_term' => true];
    }

    $chunkSize = 100;
    $processed = 0;
    $errors = 0;
    $affectedStudentIds = [];

    Log::info('Starting manual bulk fee application (override)', [
      'school_id' => $school->id,
      'previous_term_id' => $previousTerm->id,
      'next_term_id' => $nextTerm->id,
    ]);

    Student::where('school_id', $school->id)
      ->where('deactivated', 0)
      ->chunk($chunkSize, function ($students) use ($previousTerm, $nextTerm, &$processed, &$errors, &$affectedStudentIds) {
        foreach ($students as $student) {
          try {
            $this->applyNextTermFees($student, $previousTerm, $nextTerm, dryRun: false);
            $processed++;
            $affectedStudentIds[] = $student->id;
          } catch (Throwable $e) {
            $errors++;
            Log::error('Manual override: Failed applying fees for student', [
              'student_id' => $student->id,
              'from_term_id' => $previousTerm->id,
              'to_term_id' => $nextTerm->id,
              'error' => $e->getMessage(),
            ]);
          }
        }
      });

    // Clear caches after successful processing
    if ($processed > 0) {
      app(FeesCacheService::class)->handleBatchOperation($school->id, $affectedStudentIds);
      Log::info("Manual override: Cleared caches for {$processed} students", [
        'school_id' => $school->id,
      ]);
    }

    Log::info('Manual bulk fee application completed', [
      'school_id' => $school->id,
      'next_term_id' => $nextTerm->id,
      'processed' => $processed,
      'errors' => $errors,
    ]);

    return ['processed' => $processed, 'errors' => $errors, 'skipped_no_previous_term' => false];
  }

  public function applyNextTermFees(Student $student, Term $previousTerm, Term $nextTerm, bool $dryRun = false): void
  {
    $existingFees = Fees::where('student_id', $student->id)
      ->where('term_id', $nextTerm->id)
      ->first();

    // Check for existing base statement to enhance idempotency.
    $existingBaseStatement = StudentStatement::where('student_id', $student->id)
      ->where('term_id', $nextTerm->id)
      ->where('reference', 'like', 'TERM_FEES_%')
      ->first();

    // Only return early if BOTH Fees record AND base statement exist
    if ($existingFees && $existingBaseStatement) {
      Log::info("Fees and base statement already exist for term", [
        'student_id' => $student->id,
        'term_id' => $nextTerm->id
      ]);
      return;
    }

    // Log what we're going to create/fix
    if ($existingFees && !$existingBaseStatement) {
      Log::info("Fees exist but statements missing - creating statements", [
        'student_id' => $student->id,
        'term_id' => $nextTerm->id
      ]);
    } else if (!$existingFees && $existingBaseStatement) {
      Log::info("Statements exist but Fees missing - creating Fees record", [
        'student_id' => $student->id,
        'term_id' => $nextTerm->id
      ]);
    } else {
      Log::info("Creating complete term transition", [
        'student_id' => $student->id,
        'term_id' => $nextTerm->id
      ]);
    }

    if (!$student->student_type && $student->school->type !== 'nursery-primary' && $student->school->type !== 'primary') {
      Log::warning("Cannot apply next term fees - student type not set", [
        'student_id' => $student->id,
        'term_id' => $nextTerm->id,
      ]);
      throw new FeesCalculationException("Student type not set for student {$student->id}");
    }

    $previousFees = $this->calculateTermFees($student, $previousTerm);
    $outstandingBalance = $previousFees['live_balance_due'] ?? 0;
    $excessAmount = $previousFees['excess_carried_forward'] ?? 0;

    // CRITICAL: Check for gap period adjustments (statements made after previous term ended but before next term starts)
    // These adjustments may have been assigned to a different term_id or made during the inter-term gap
    $gapPeriodAdjustment = $this->calculateGapPeriodAdjustments($student, $previousTerm, $nextTerm);
    if ($gapPeriodAdjustment !== 0.0) {
      Log::info('Gap period adjustments found', [
        'student_id' => $student->id,
        'previous_term_id' => $previousTerm->id,
        'next_term_id' => $nextTerm->id,
        'gap_adjustment_amount' => $gapPeriodAdjustment,
        'original_outstanding_balance' => $outstandingBalance,
        'new_outstanding_balance' => $outstandingBalance + $gapPeriodAdjustment,
      ]);
      $outstandingBalance += $gapPeriodAdjustment;
    }

    $feesStructure = $this->getFeesStructure($student, $nextTerm, $student->currentClass);

    if (!$feesStructure) {
      Log::warning("DATA ISSUE - ADMIN ACTION REQUIRED: Student missing fees structure", [
        'student_id' => $student->id,
        'student_code' => $student->student_code ?? 'unknown',
        'student_name' => $student->first_name . ' ' . $student->surname,
        'next_term_id' => $nextTerm->id,
        'term_name' => $nextTerm->type . ' ' . $nextTerm->academic_year,
        'class_level' => $student->currentClass->level ?? 'unknown',
        'class_name' => $student->currentClass->name ?? 'unknown',
        'scholar_type' => $student->section ?? 'MISSING - NEEDS ADMIN ASSIGNMENT',
        'scholar_segment' => $student->student_type ?? 'Default',
        'issue_type' => empty($student->section) ? 'MISSING_SECTION' : 'NO_FEES_STRUCTURE_FOR_LEVEL',
        'admin_action' => empty($student->section)
          ? 'Assign proper section (boarding/day) to student'
          : 'Create fees structure for class level ' . ($student->currentClass->level ?? 'unknown'),
      ]);

      // If there's an existing Fees record, don't create statements but don't fail either
      if ($existingFees) {
        Log::info("Skipping statement creation - awaiting admin data fix", [
          'student_id' => $student->id,
          'student_code' => $student->student_code ?? 'unknown',
          'fees_id' => $existingFees->id,
          'term_id' => $nextTerm->id,
          'message' => 'Student will get statements once data issues are resolved'
        ]);
        return; // Skip this student gracefully
      }

      // If no existing Fees record either, this is a bigger issue
      throw new FeesCalculationException("No fee structure found for term {$nextTerm->type} {$nextTerm->academic_year} for student {$student->id} ({$student->student_code})");
    }

    if ($feesStructure->amount <= 0) {
      Log::error("Fee structure has zero or negative amount", [
        'student_id' => $student->id,
        'fees_structure_id' => $feesStructure->id,
        'term_id' => $nextTerm->id,
        'amount' => $feesStructure->amount,
      ]);
      throw new FeesCalculationException("Invalid fee structure amount for term {$nextTerm->type} {$nextTerm->academic_year}");
    }

    $newTermAmount = $feesStructure->amount;

    if ($dryRun) {
      $initialAmountDue = $newTermAmount + $outstandingBalance;
      $finalAmountDue = max($initialAmountDue - $excessAmount, 0);
      $remainingExcess = $excessAmount > $initialAmountDue ? $excessAmount - $initialAmountDue : 0;

      Log::info("[Dry Run] Would apply next term fees", [
        'student_id' => $student->id,
        'from_term_id' => $previousTerm->id,
        'to_term_id' => $nextTerm->id,
        'new_term_amount' => $newTermAmount,
        'outstanding_balance' => $outstandingBalance,
        'excess_amount' => $excessAmount,
        'final_amount_due' => $finalAmountDue,
        'remaining_excess' => $remainingExcess,
      ]);
      return;
    }

    DB::beginTransaction();
    try {
      $initialAmountDue = $newTermAmount + $outstandingBalance;
      $finalAmountDue = max($initialAmountDue - $excessAmount, 0);
      $remainingExcess = $excessAmount > $initialAmountDue ? $excessAmount - $initialAmountDue : 0;

      Log::info("Calculating fees for next term", [
        'student_id' => $student->id,
        'new_term_amount' => $newTermAmount,
        'outstanding_balance' => $outstandingBalance,
        'excess_amount' => $excessAmount,
        'final_amount_due' => $finalAmountDue,
        'remaining_excess' => $remainingExcess,
      ]);

      $this->updateStudentRecord($student, $finalAmountDue, $remainingExcess);

      // Create or update Fees record
      if ($existingFees) {
        // Update existing Fees record with correct values
        $existingFees->update([
          'fees_structure_id' => $feesStructure->id,
          'amount_due' => $finalAmountDue,
          'expected_amount' => $newTermAmount,
          'excess_amount' => $remainingExcess,
          'payment_date' => $nextTerm->start_date,
        ]);
        Log::info("Updated existing Fees record", [
          'student_id' => $student->id,
          'term_id' => $nextTerm->id,
          'fees_id' => $existingFees->id
        ]);
      } else {
        // Create new Fees record
        Fees::create([
          'student_id' => $student->id,
          'school_id' => $student->school_id,
          'term_id' => $nextTerm->id,
          'fees_structure_id' => $feesStructure->id,
          'amount_paid' => 0,
          'amount_due' => $finalAmountDue,
          'expected_amount' => $newTermAmount,
          'excess_amount' => $remainingExcess,
          'payment_date' => $nextTerm->start_date,
        ]);
      }

      // Only create statements if they don't exist
      $statementsCreated = false;

      // CRITICAL: Check for pre-existing statements in the new term (e.g., adjustments made before term officially started)
      $preExistingNewTermBalance = $this->getPreExistingNewTermBalance($student->id, $nextTerm);

      if (!$existingBaseStatement) {
        // Determine TERM_FEES balance based on whether TERM_TRANSITION will exist
        // - If TERM_TRANSITION will exist (has carried forward): TERM_FEES = just term amount
        // - If no TERM_TRANSITION (no carried forward): TERM_FEES = term amount + pre-existing adjustments
        $termFeesBalance = ($outstandingBalance > 0)
          ? $newTermAmount  // Has carried forward, so just term amount here
          : $newTermAmount + $preExistingNewTermBalance;  // No carried forward, include adjustments

        StudentStatement::create([
          'school_id' => $student->school_id,
          'student_id' => $student->id,
          'term_id' => $nextTerm->id,
          'transaction_date' => $nextTerm->start_date,
          'transaction_type' => 'debit',
          'amount' => $newTermAmount,
          'balance' => $termFeesBalance,
          'reference' => 'TERM_FEES_' . $nextTerm->type . '_' . $nextTerm->academic_year,
          'description' => "Term fees for {$nextTerm->type} {$nextTerm->academic_year}",
          'narration' => 'System generated term fees entry',
        ]);

        if ($preExistingNewTermBalance > 0 && $outstandingBalance <= 0) {
          Log::info('TERM_FEES includes pre-existing adjustments (no carried forward)', [
            'student_id' => $student->id,
            'term_id' => $nextTerm->id,
            'pre_existing_balance' => $preExistingNewTermBalance,
            'new_term_amount' => $newTermAmount,
            'term_fees_balance' => $termFeesBalance,
          ]);
        }

        $statementsCreated = true;
      }

      if ($outstandingBalance > 0) {
        $existingTransitionStatement = StudentStatement::where('student_id', $student->id)
          ->where('term_id', $nextTerm->id)
          ->where('reference', 'like', 'TERM_TRANSITION_%')
          ->first();

        if (!$existingTransitionStatement) {
          // TERM_TRANSITION: Balance = TERM_FEES + carried forward + pre-existing adjustments
          $carryBalance = $newTermAmount + $outstandingBalance + $preExistingNewTermBalance;
          StudentStatement::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'term_id' => $nextTerm->id,
            'transaction_date' => $nextTerm->start_date,
            'transaction_type' => 'debit',
            'amount' => $outstandingBalance,
            'balance' => $carryBalance,  // Cumulative: TERM_FEES + carried forward + pre-existing
            'reference' => 'TERM_TRANSITION_' . $nextTerm->type . '_' . $nextTerm->academic_year,
            'description' => 'Balance carried forward from previous term',
            'narration' => 'System generated entry for term transition',
          ]);

          if ($preExistingNewTermBalance > 0) {
            Log::info('TERM_TRANSITION includes pre-existing adjustments', [
              'student_id' => $student->id,
              'term_id' => $nextTerm->id,
              'pre_existing_balance' => $preExistingNewTermBalance,
              'new_term_amount' => $newTermAmount,
              'outstanding_balance' => $outstandingBalance,
              'carry_balance' => $carryBalance,
            ]);
          }

          $statementsCreated = true;
        }
      }

      // CRITICAL FIX: If we created new statements, recalculate balances from TERM_TRANSITION onwards
      // This handles the scenario where statements are created AFTER payments already exist
      if ($statementsCreated) {
        $this->recalculateBalancesFromTermTransition($student->id, $nextTerm);
      }

      if ($excessAmount > 0) {
        // Check if excess statement already exists
        $existingExcessStatement = StudentStatement::where('student_id', $student->id)
          ->where('term_id', $nextTerm->id)
          ->where('reference', 'like', 'EXCESS_APPLICATION_%')
          ->first();

        if (!$existingExcessStatement) {
          // Running balance just before the excess credit: the latest row on or
          // before the term start (the TERM_FEES / TERM_TRANSITION rows above).
          $openingStatement = StudentStatement::where('student_id', $student->id)
            ->where('transaction_date', '<=', $nextTerm->start_date)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->first();
          $latestBalance = $openingStatement ? (float) $openingStatement->balance : (float) $initialAmountDue;

          $appliedExcess = min($excessAmount, $initialAmountDue);
          $excessBalance = $latestBalance - $appliedExcess;
          $excessStatement = StudentStatement::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'term_id' => $nextTerm->id,
            'transaction_date' => $nextTerm->start_date,
            'transaction_type' => 'credit',
            'amount' => $appliedExcess,
            'balance' => $excessBalance,
            'reference' => 'EXCESS_APPLICATION_' . $nextTerm->type . '_' . $nextTerm->academic_year,
            'description' => 'Excess amount applied from previous term',
            'narration' => 'System generated entry for excess application',
          ]);
          $latestBalance = $excessBalance;

          // Rows dated after the term start (e.g. early payments) were balanced
          // without this credit; carry it through them.
          $this->rebalanceStatementsAfter($excessStatement);
        } else {
          $latestBalance = $existingExcessStatement->balance;
        }
      }

      Log::info("Applied next term fees", [
        'student_id' => $student->id,
        'term_id' => $nextTerm->id,
        'new_term_amount' => $newTermAmount,
        'outstanding_balance' => $outstandingBalance,
        'excess_amount' => $excessAmount,
        'final_amount_due' => $finalAmountDue,
        'remaining_excess' => $remainingExcess,
      ]);

      DB::commit();

      // Auto-apply financial aid after term fees are charged
      $this->autoApplyFinancialAid($student, $nextTerm);
    } catch (Exception $e) {
      DB::rollBack();
      Log::error("Error applying next term fees: " . $e->getMessage(), [
        'student_id' => $student->id,
        'next_term_id' => $nextTerm->id,
        'trace' => $e->getTraceAsString(),
      ]);
      throw new FeesCalculationException("Failed to apply next term fees: " . $e->getMessage());
    }
  }

  /**
   * Calculate adjustments made during the gap period between terms.
   *
   * Gap period = After (previousTerm->end_date + grace period) AND before nextTerm->start_date
   *
   * This handles the scenario where:
   * 1. Previous term ends
   * 2. Grace period passes
   * 3. User makes an adjustment during the gap
   * 4. New term starts
   *
   * Without this, adjustments in the gap period would be missed during term transition.
   *
   * @param Student $student
   * @param Term $previousTerm
   * @param Term $nextTerm
   * @return float Net adjustment amount (positive = increase balance, negative = decrease)
   */
  private function calculateGapPeriodAdjustments(Student $student, Term $previousTerm, Term $nextTerm): float
  {
    $gracePeriodDays = (int)env('TERM_TRANSITION_GRACE_PERIOD_DAYS', 5);
    $gapStartDate = $previousTerm->end_date->copy()->addDays($gracePeriodDays)->startOfDay();
    $gapEndDate = $nextTerm->start_date->copy()->startOfDay();

    // If gap period is invalid (next term starts before/on grace period end), no gap adjustments possible
    if ($gapEndDate->lte($gapStartDate)) {
      return 0.0;
    }

    Log::debug('Checking for gap period adjustments', [
      'student_id' => $student->id,
      'previous_term_end' => $previousTerm->end_date->toDateString(),
      'grace_period_days' => $gracePeriodDays,
      'gap_start_date' => $gapStartDate->toDateString(),
      'gap_end_date' => $gapEndDate->toDateString(),
    ]);

    // Find all adjustment statements in the gap period
    // These may have been assigned to ANY term_id (or even the new term's ID if someone pre-assigned it)
    // CRITICAL: We EXCLUDE adjustments assigned to nextTerm because those are already counted
    // in the next term's calculations. We only want truly "orphaned" adjustments.
    $gapStatements = StudentStatement::where('student_id', $student->id)
      ->where('transaction_date', '>=', $gapStartDate)
      ->where('transaction_date', '<', $gapEndDate)
      ->where(function ($query) {
        $query->where('reference', 'like', 'FEES_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'BULK_FEES_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'CUSTOM_ADJUSTMENT_%');
      })
      // Only capture truly orphaned adjustments:
      // - NOT assigned to previous term (already counted there)
      // - NOT assigned to next term (already counted there)
      // - OR assigned to null (truly orphaned)
      ->where(function ($query) use ($previousTerm, $nextTerm) {
        $query->whereNull('term_id')
          ->orWhere(function ($q) use ($previousTerm, $nextTerm) {
            $q->where('term_id', '!=', $previousTerm->id)
              ->where('term_id', '!=', $nextTerm->id);
          });
      })
      ->get();

    if ($gapStatements->isEmpty()) {
      Log::debug('No gap period adjustments found', ['student_id' => $student->id]);
      return 0.0;
    }

    // Calculate net adjustment: debits increase balance, credits decrease
    $netAdjustment = 0.0;
    foreach ($gapStatements as $statement) {
      if ($statement->transaction_type === 'debit') {
        $netAdjustment += $statement->amount;
      } else {
        $netAdjustment -= $statement->amount;
      }
    }

    Log::info('Gap period adjustments calculated', [
      'student_id' => $student->id,
      'gap_statements_count' => $gapStatements->count(),
      'net_adjustment' => $netAdjustment,
      'statements' => $gapStatements->map(fn($s) => [
        'id' => $s->id,
        'reference' => $s->reference,
        'type' => $s->transaction_type,
        'amount' => $s->amount,
        'date' => $s->transaction_date,
        'term_id' => $s->term_id,
      ])->toArray(),
    ]);

    return $netAdjustment;
  }

  /**
   * Get the balance from pre-existing statements in the new term.
   *
   * This handles the case where adjustments were made and assigned to the new term
   * BEFORE the term officially started and the term transition job ran.
   *
   * Example scenario:
   * 1. Previous term ends, student balance is 0
   * 2. Adjustment of 10k made, assigned to new term (term_id = new term)
   * 3. Term transition job runs, creates TERM_FEES
   * 4. TERM_FEES should know about the 10k and set balance = 10k + term fees
   *
   * @param int $studentId
   * @param Term $newTerm
   * @return float The balance from pre-existing statements, or 0 if none
   */
  private function getPreExistingNewTermBalance(int $studentId, Term $newTerm): float
  {
    // Find statements that:
    // 1. Are assigned to the new term
    // 2. Were created BEFORE the term start date (pre-term adjustments)
    // 3. Are NOT system-generated term statements (TERM_FEES, TERM_TRANSITION, etc.)
    $preExistingStatements = StudentStatement::where('student_id', $studentId)
      ->where('term_id', $newTerm->id)
      ->where('transaction_date', '<', $newTerm->start_date)
      ->where('reference', 'not like', 'TERM_FEES_%')
      ->where('reference', 'not like', 'TERM_TRANSITION_%')
      ->where('reference', 'not like', 'EXCESS_APPLICATION_%')
      ->where('reference', 'not like', 'GAP_ADJUSTMENT_CARRY_%')
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc')
      ->get();

    if ($preExistingStatements->isEmpty()) {
      return 0.0;
    }

    // Calculate net balance from pre-existing statements
    // Debits increase balance, credits decrease
    $netBalance = 0.0;
    foreach ($preExistingStatements as $statement) {
      if ($statement->transaction_type === 'debit') {
        $netBalance += $statement->amount;
      } else {
        $netBalance -= $statement->amount;
      }
    }

    Log::debug('Pre-existing new term balance calculated', [
      'student_id' => $studentId,
      'term_id' => $newTerm->id,
      'pre_existing_statements_count' => $preExistingStatements->count(),
      'net_balance' => $netBalance,
      'statements' => $preExistingStatements->map(fn($s) => [
        'id' => $s->id,
        'reference' => $s->reference,
        'type' => $s->transaction_type,
        'amount' => $s->amount,
        'date' => $s->transaction_date,
      ])->toArray(),
    ]);

    return max($netBalance, 0.0);
  }

  /**
   * Recalculate balances from TERM_TRANSITION onwards
   * Uses TERM_TRANSITION balance as the starting point (which is correct)
   * Only recalculates statements that come AFTER it chronologically
   */
  /**
   * Recompute the stored running balance of the statements in the same term
   * that come after $anchor (ordered by transaction_date, id), starting from
   * $anchor->balance. Later terms are left alone: their TERM_FEES /
   * TERM_TRANSITION rows restate the balance themselves.
   */
  private function rebalanceStatementsAfter(StudentStatement $anchor): void
  {
    $runningBalance = (float) $anchor->balance;

    $statementsAfter = StudentStatement::where('student_id', $anchor->student_id)
      ->where('term_id', $anchor->term_id)
      ->where(function ($query) use ($anchor) {
        $query->where('transaction_date', '>', $anchor->transaction_date)
          ->orWhere(function ($q) use ($anchor) {
            $q->where('transaction_date', '=', $anchor->transaction_date)
              ->where('id', '>', $anchor->id);
          });
      })
      ->orderBy('transaction_date', 'asc')
      ->orderBy('id', 'asc')
      ->get();

    foreach ($statementsAfter as $statement) {
      $runningBalance += $statement->transaction_type === 'debit'
        ? (float) $statement->amount
        : -(float) $statement->amount;

      if ((float) $statement->balance != $runningBalance) {
        $statement->balance = $runningBalance;
        $statement->save();
      }
    }
  }

  private function recalculateBalancesFromTermTransition(int $studentId, Term $term): void
  {
    try {
      // Find TERM_TRANSITION statement for this term
      $termTransition = StudentStatement::where('student_id', $studentId)
        ->where('term_id', $term->id)
        ->where('reference', 'like', 'TERM_TRANSITION_%')
        ->first();

      if (!$termTransition) {
        Log::info('No TERM_TRANSITION found, skipping balance recalculation', [
          'student_id' => $studentId,
          'term_id' => $term->id
        ]);
        return;
      }

      // Get all statements AFTER the TERM_TRANSITION (by transaction_date)
      $statementsAfter = StudentStatement::where('student_id', $studentId)
        ->where(function ($query) use ($termTransition) {
          $query->where('transaction_date', '>', $termTransition->transaction_date)
            ->orWhere(function ($q) use ($termTransition) {
              $q->where('transaction_date', '=', $termTransition->transaction_date)
                ->where('id', '>', $termTransition->id);
            });
        })
        ->orderBy('transaction_date', 'asc')
        ->orderBy('id', 'asc')
        ->get();

      if ($statementsAfter->isEmpty()) {
        Log::info('No statements after TERM_TRANSITION', [
          'student_id' => $studentId,
          'term_id' => $term->id
        ]);
        return;
      }

      Log::info('Starting balance recalculation from TERM_TRANSITION', [
        'student_id' => $studentId,
        'term_id' => $term->id,
        'transition_balance' => $termTransition->balance,
        'statements_to_update' => $statementsAfter->count()
      ]);

      // Use TERM_TRANSITION balance as starting point
      $runningBalance = $termTransition->balance;
      $updatedCount = 0;

      foreach ($statementsAfter as $statement) {
        $oldBalance = $statement->balance;

        // Calculate new running balance
        if ($statement->transaction_type === 'debit') {
          $runningBalance += $statement->amount;
        } else {
          $runningBalance -= $statement->amount;
        }

        // Update balance if changed
        if ($statement->balance != $runningBalance) {
          $statement->balance = $runningBalance;
          $statement->save();
          $updatedCount++;
        }
      }

      Log::info('Balance recalculation from TERM_TRANSITION completed', [
        'student_id' => $studentId,
        'term_id' => $term->id,
        'statements_updated' => $updatedCount,
        'final_balance' => $runningBalance
      ]);
    } catch (Exception $e) {
      Log::error('Error recalculating balances from TERM_TRANSITION', [
        'student_id' => $studentId,
        'term_id' => $term->id,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      throw new FeesCalculationException("Failed to recalculate balances: " . $e->getMessage());
    }
  }

  /**
   * Auto-apply financial aid for a student when fees are charged
   *
   * This integrates with the Financial Aid module to automatically apply
   * scholarships, bursaries, and discounts that have auto_apply enabled.
   *
   * @param Student $student
   * @param Term $term
   * @return void
   */
  protected function autoApplyFinancialAid(Student $student, Term $term): void
  {
    try {
      // Check if student has any auto-apply financial aid
      $eligibleAid = $student->autoApplyFinancialAid()
        ->where('status', 'active')
        ->where(function ($query) use ($term) {
          $query->whereNull('applicable_terms')
            ->orWhereJsonContains('applicable_terms', $term->id);
        })
        ->get();

      if ($eligibleAid->isEmpty()) {
        return;
      }

      Log::info("Auto-applying financial aid for student", [
        'student_id' => $student->id,
        'term_id' => $term->id,
        'eligible_aid_count' => $eligibleAid->count(),
      ]);

      // Get the financial aid service
      $financialAidService = app(FinancialAidService::class);

      // Get or create a system user for auto-apply
      $systemUser = User::where('email', 'system@schoolplus.ug')
        ->orWhere('is_super_admin', true)
        ->first();

      if (!$systemUser) {
        Log::warning("No system user found for financial aid auto-apply", [
          'student_id' => $student->id,
        ]);
        return;
      }

      foreach ($eligibleAid as $aid) {
        try {
          // Check if already disbursed for this term
          $existingDisbursement = $aid->disbursements()
            ->where('term_id', $term->id)
            ->where('is_reversed', false)
            ->exists();

          if ($existingDisbursement) {
            Log::debug("Financial aid already disbursed for term", [
              'aid_id' => $aid->id,
              'term_id' => $term->id,
            ]);
            continue;
          }

          // Calculate and apply the aid
          $amount = $financialAidService->calculateAidAmountForTerm($aid, $term);

          if ($amount > 0) {
            $financialAidService->applyAid(
              $aid,
              $term,
              $systemUser,
              $amount,
              null,
              'Auto-applied when term fees charged'
            );

            Log::info("Auto-applied financial aid", [
              'student_id' => $student->id,
              'aid_id' => $aid->id,
              'aid_name' => $aid->name,
              'term_id' => $term->id,
              'amount' => $amount,
            ]);
          }
        } catch (Exception $e) {
          Log::error("Failed to auto-apply financial aid", [
            'student_id' => $student->id,
            'aid_id' => $aid->id,
            'error' => $e->getMessage(),
          ]);
          // Continue with other aid - don't fail the whole process
        }
      }
    } catch (Exception $e) {
      Log::error("Error in financial aid auto-apply", [
        'student_id' => $student->id,
        'term_id' => $term->id,
        'error' => $e->getMessage(),
      ]);
      // Don't throw - financial aid is supplementary, shouldn't fail fees processing
    }
  }

}
