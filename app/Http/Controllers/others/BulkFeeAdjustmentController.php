<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Fees;
use App\Models\FeesAdjustment;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BulkFeeAdjustmentController extends Controller
{

  public function index(Request $request)
  {
    $schoolId = auth()->user()->school_id;

    $feeAdjustments = FeesAdjustment:: where('school_id', $schoolId)->orderBy('id', 'desc')->get();
    $classes = Classes::where('school_id', $schoolId)->get();
    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', 1)->first();

    $students = collect();
    $formSubmitted = $request->has('classes') && $request->has('items');

    $selectedAdjustmentIds = $request->input('items', []);
    $selectedAdjustments = FeesAdjustment::whereIn('id', $selectedAdjustmentIds)->get();


    if ($formSubmitted && $currentTerm) {
      $students = Student::whereIn('class_id', $request->classes)
        ->with(['class'])
        ->get()
        ->map(function ($student) use ($currentTerm, $request) {
          // FIX: Use StudentStatement as single source of truth for balance
          $student->current_balance = $this->getStudentBalance($student->id, $currentTerm->id);

          if ($request->has('items')) {
            $adjustments = DB::table('fee_adjustments')
              ->whereIn('id', $request->items)
              ->get()
              ->toArray();

            $student->adjustments = array_map(function ($adjustment) {
              return [
                'fee_name' => $adjustment->fee_name,
                'amount' => $adjustment->amount,
                'adjustment_type' => ucfirst($adjustment->adjustment_type),
              ];
            }, $adjustments);
          } else {
            $student->adjustments = [];
          }

          return $student;
        });
    }

    return view('content.fees.bulk_adjust_fees', [
      'feeAdjustments' => $feeAdjustments,
      'students' => $students,
      'currentTerm' => $currentTerm,
      'classes' => $classes,
      'selectedClasses' => $request->classes ?? [],
      'selectedAdjustments' => $selectedAdjustments,
      'formSubmitted' => $formSubmitted
    ]);
  }

  /**
   * Get student balance from StudentStatement (single source of truth)
   * Falls back to Fees table only if no statements exist for the term
   */
  private function getStudentBalance(int $studentId, int $termId): float
  {
    // Primary source: Latest StudentStatement for this term
    $latestStatement = StudentStatement::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc')
      ->first();

    if ($latestStatement) {
      return (float)$latestStatement->balance;
    }

    // Fallback: If no statements exist for this term, check fees table
    $fees = Fees::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->first();

    return $fees ? (float)$fees->amount_due : 0;
  }


  public function process(Request $request): RedirectResponse
  {
    // Decode student_ids if it's JSON string
    $studentIds = $request->input('student_ids');
    if (is_string($studentIds)) {
      $studentIds = json_decode($studentIds, true);
      $request->merge(['student_ids' => $studentIds]);
    }

    $validator = Validator::make($request->all(), [
      'student_ids' => 'required|array',
      'student_ids.*' => 'exists:students,id',
      'transaction_type' => 'required|exists:fee_adjustments,id',
      'payment_date' => 'required|date'
    ]);

    if ($validator->fails()) {
      return redirect()->back()
        ->withErrors($validator)
        ->withInput();
    }

    $validatedData = $validator->validated();

    // Verify students belong to the user's school
    $schoolId = auth()->user()->school_id;
    $validStudentIds = Student::where('school_id', $schoolId)
      ->whereIn('id', $validatedData['student_ids'])
      ->pluck('id')
      ->toArray();

    if (count($validStudentIds) !== count($validatedData['student_ids'])) {
      return redirect()->back()
        ->withErrors(['student_ids' => 'Some selected students do not belong to your school.'])
        ->withInput();
    }

    $validatedData['student_ids'] = $validStudentIds;

    Log::info('This is the validated data', ['validatedData' => $validatedData]);

    $successCount = 0;
    $failedStudents = [];

    // One batch id ties every ledger row of this run together in the audit trail.
    \Spatie\Activitylog\Facades\LogBatch::startBatch();

    foreach ($validatedData['student_ids'] as $studentId) {
      try {
        $this->processSingleStudentAdjustment(
          $studentId,
          $validatedData['transaction_type'],
          $validatedData['payment_date']
        );
        $successCount++;
      } catch (Exception $e) {
        $who = Student::select('first_name', 'surname', 'student_code')->find($studentId);
        $failedStudents[] = [
          'student_id' => $studentId,
          'name' => $who ? trim("{$who->first_name} {$who->surname}") . ($who->student_code ? " ({$who->student_code})" : '') : null,
          'error' => $e->getMessage()
        ];
        Log::error('Bulk fee adjustment failed', [
          'student_id' => $studentId,
          'error' => $e->getMessage()
        ]);
      }
    }

    $adjustment = FeesAdjustment::find($validatedData['transaction_type']);
    \App\Services\audit\AuditTrail::record('fee-adjustments', 'bulk-applied', 'applied a bulk fee adjustment', $adjustment, [
      'fee_name' => $adjustment?->fee_name,
      'amount' => $adjustment?->amount,
      'adjustment_type' => $adjustment?->adjustment_type,
      'payment_date' => $validatedData['payment_date'],
      'students' => count($validatedData['student_ids']),
      'succeeded' => $successCount,
      'failed' => count($failedStudents),
    ]);
    \Spatie\Activitylog\Facades\LogBatch::endBatch();

    $term = Term::where('school_id', $schoolId)->where('is_current', 1)->first();
    $note = $term ? $this->movedDateNote($term, $validatedData['payment_date']) : null;
    $redirectResponse = redirect()->route('bulk-fee-adjustments.index')
      ->with('success', "Processed {$successCount} student fee adjustments." . ($note ? " {$note}" : ''));

    if (!empty($failedStudents)) {
      $redirectResponse->with('failed_students', $failedStudents);
    }

    return $redirectResponse;
  }

  public function processSingleStudentAdjustment($studentId, $transactionTypeId, $paymentDate)
  {
    return DB::transaction(function () use ($studentId, $transactionTypeId, $paymentDate) {
      // Get the student to find their school
      $student = Student::find($studentId);
      if (!$student) {
        throw new RuntimeException("Student ID {$studentId} not found.");
      }

      // Get current term for the school FIRST
      $currentTerm = Term::where('school_id', $student->school_id)
        ->where('is_current', 1)
        ->first();

      if (!$currentTerm) {
        Log::warning('No current term found for school', [
          'school_id' => $student->school_id,
          'student_id' => $studentId
        ]);
        throw new RuntimeException("No active term found for the school of student ID {$studentId}.");
      }

      // FIX: Get fees record specifically for the CURRENT TERM, not just the most recent
      $fees = Fees::where('student_id', $studentId)
        ->where('term_id', $currentTerm->id)
        ->lockForUpdate()
        ->first();

      if (!$fees) {
        // Log detailed info for debugging
        $existingTermIds = Fees::where('student_id', $studentId)->pluck('term_id')->toArray();
        Log::warning('No fees record for current term - term sync may be needed', [
          'student_id' => $studentId,
          'student_code' => $student->student_code ?? 'N/A',
          'current_term_id' => $currentTerm->id,
          'current_term' => "{$currentTerm->type} {$currentTerm->academic_year}",
          'school_id' => $student->school_id,
          'existing_fees_term_ids' => $existingTermIds,
        ]);
        throw new RuntimeException(
          "No fees record found for student ID {$studentId} in current term ({$currentTerm->type} {$currentTerm->academic_year}). " .
          "Please run 'Refresh Term Status' or 'Run Full Term Update' from Term Settings."
        );
      }

      $feeAdjustment = DB::table('fee_adjustments')
        ->where('id', $transactionTypeId)
        ->first();

      if (!$feeAdjustment) {
        throw new RuntimeException('Invalid fee adjustment selected.');
      }

      $paymentDate = $this->postingDateFor($currentTerm, $paymentDate);
      $adjustmentAmount = ($feeAdjustment->adjustment_type === 'increment' ? 1 : -1) * $feeAdjustment->amount;
      $transactionType = $feeAdjustment->adjustment_type === 'increment' ? 'debit' : 'credit';
      $reference = 'BULK_FEES_ADJUSTMENT_' . $transactionTypeId;

      // DUPLICATE PREVENTION: Check if an identical adjustment already exists
      $existingAdjustment = DB::table('student_statements')
        ->where('student_id', $studentId)
        ->where('term_id', $currentTerm->id)
        ->where('reference', $reference)
        ->where('transaction_date', $paymentDate)
        ->where('amount', abs($adjustmentAmount))
        ->where('transaction_type', $transactionType)
        ->where('created_at', '>=', now()->subMinutes(5)) // Within 5 minutes
        ->exists();

      if ($existingAdjustment) {
        Log::warning('Duplicate bulk fees adjustment prevented', [
          'student_id' => $studentId,
          'adjustment_id' => $transactionTypeId,
          'amount' => $adjustmentAmount,
          'date' => $paymentDate,
        ]);
        return true; // Skip duplicate, but don't throw error
      }

      // Calculate balance at the given date (chronologically)
      $balanceAtDate = $this->calculateBalanceAtDate($studentId, $paymentDate, $currentTerm->id);
      $this->guardRelief($studentId, $currentTerm->id, (float) $adjustmentAmount, $paymentDate, $balanceAtDate);

      // Calculate new balance based on position in time
      $newBalance = $balanceAtDate + $adjustmentAmount;

      $description = $feeAdjustment->fee_name
        ? "{$feeAdjustment->fee_name} [{$feeAdjustment->adjustment_type}]"
        : 'Fees adjustment made.';

      // Insert with correct balance at chronological position
      $statementId = DB::table('student_statements')->insertGetId([
        'school_id' => $fees->school_id,
        'student_id' => $studentId,
        'transaction_date' => $paymentDate,
        'transaction_type' => $transactionType,
        'amount' => abs($adjustmentAmount),
        'balance' => $newBalance,
        'reference' => $reference,
        'description' => $description,
        'narration' => "Bulk fees adjustment - {$feeAdjustment->fee_name} amounting to UGX {$adjustmentAmount}, applied.",
        'created_at' => now(),
        'updated_at' => now(),
        'term_id' => $currentTerm->id,
      ]);

      // Raw insert skips model events, so post it to the ledger here.
      app(\App\Services\accounting\GlPostingService::class)->postQuietly(StudentStatement::withoutGlobalScopes()->find($statementId));

      Log::info('Bulk fees adjustment statement created', [
        'statement_id' => $statementId,
        'student_id' => $studentId,
        'adjustment_id' => $transactionTypeId,
        'amount' => $adjustmentAmount,
        'balance_at_date' => $balanceAtDate,
        'new_balance' => $newBalance,
        'payment_date' => $paymentDate,
      ]);

      // CRITICAL: Recalculate all statements AFTER this date to maintain correct running balance
      $this->recalculateSubsequentBalances($studentId, $paymentDate, $statementId, $currentTerm->id);

      // Update fees table with the final balance (from latest statement)
      $finalBalance = $this->getStudentBalance($studentId, $currentTerm->id);
      $fees->amount_due = $finalBalance;
      $fees->payment_date = $paymentDate;
      $fees->save();

      // The student's headline balance (search, lists, statements) follows the term balance.
      $this->syncHeadlineBalance($studentId, $finalBalance);

      return true;
    }, 5);
  }

  /** Keep students.fees_balance / current_amount_due in step, as FeesCalculationService does. */
  private function syncHeadlineBalance(int $studentId, float $finalBalance): void
  {
    Student::withoutGlobalScopes()->whereKey($studentId)->update([
      'current_amount_due' => max($finalBalance, 0),
      'fees_balance' => $finalBalance,
    ]);
  }

  /**
   * Where an adjustment goes on the statement. A date before the term starts is
   * moved to the term's first day, so the term's charges come first and the
   * relief or charge follows them instead of sitting in front of them.
   */
  private function postingDateFor(Term $term, string $requested): string
  {
    $requested = \Carbon\Carbon::parse($requested)->toDateString();
    $start = $term->start_date ? \Carbon\Carbon::parse($term->start_date)->toDateString() : null;

    return ($start && $requested < $start) ? $start : $requested;
  }

  /** Plain note for the result message when the posting date was moved, or null. */
  private function movedDateNote(Term $term, string $requested): ?string
  {
    $posted = $this->postingDateFor($term, $requested);
    if ($posted === \Carbon\Carbon::parse($requested)->toDateString()) {
      return null;
    }

    return sprintf('Posted on %s, the first day of %s %s, because %s is before the term starts.',
      \Carbon\Carbon::parse($posted)->format('j M Y'), $term->type, $term->academic_year,
      \Carbon\Carbon::parse($requested)->format('j M Y'));
  }

  /**
   * A relief may not take the student below zero. The test is the student's real
   * balance now (after every charge and payment this term), not the balance on the
   * posting date. The line must also make sense where it sits on the statement.
   */
  private function guardRelief(int $studentId, int $termId, float $signedAmount, string $postingDate, float $balanceAtDate): void
  {
    if ($signedAmount >= 0) {
      return;
    }

    $ugx = fn (float $v) => 'UGX ' . number_format($v, 0);
    $relief = abs($signedAmount);
    $current = $this->getStudentBalance($studentId, $termId);

    if ($current <= 0) {
      throw new RuntimeException('Has no balance to reduce (balance is ' . $ugx(max($current, 0)) . ').');
    }
    if ($current - $relief < 0) {
      throw new RuntimeException(sprintf('Balance is %s; a relief of %s would leave it at -%s.',
        $ugx($current), $ugx($relief), number_format($relief - $current, 0)));
    }
    if ($balanceAtDate - $relief < 0) {
      throw new RuntimeException(sprintf('On %s the balance was only %s (it is %s now). Use a later posting date so the relief comes after the charges.',
        \Carbon\Carbon::parse($postingDate)->format('j M Y'), $ugx($balanceAtDate), $ugx($current)));
    }
  }

  /**
   * Calculate what the balance should be at a specific date: the balance of the
   * last line on or before it. Same-day lines count, because the new line gets a
   * higher id and so sorts after them.
   */
  private function calculateBalanceAtDate(int $studentId, string $targetDate, int $termId): float
  {
    // Get all statements for this student in this term that are BEFORE the target date
    $priorStatements = StudentStatement::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->where('transaction_date', '<=', $targetDate)
      ->orderBy('transaction_date', 'asc')
      ->orderBy('id', 'asc')
      ->get();

    if ($priorStatements->isEmpty()) {
      // No prior statements - balance starts at 0
      return 0.0;
    }

    // Return the balance of the last statement before the target date
    return (float)$priorStatements->last()->balance;
  }

  /**
   * Recalculate balances for all statements AFTER the given date/statement
   * This ensures the running balance is maintained correctly when inserting
   * a statement in the middle of the chronological order
   */
  private function recalculateSubsequentBalances(int $studentId, string $fromDate, int $insertedStatementId, int $termId): void
  {
    // Get the balance of the newly inserted statement (our starting point)
    $insertedStatement = StudentStatement::find($insertedStatementId);
    if (!$insertedStatement) {
      return;
    }

    $runningBalance = (float)$insertedStatement->balance;

    // Get all statements AFTER this one (by date, then by ID for same-date statements)
    $subsequentStatements = StudentStatement::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->where(function ($query) use ($fromDate, $insertedStatementId) {
        $query->where('transaction_date', '>', $fromDate)
          ->orWhere(function ($q) use ($fromDate, $insertedStatementId) {
            $q->where('transaction_date', '=', $fromDate)
              ->where('id', '>', $insertedStatementId);
          });
      })
      ->orderBy('transaction_date', 'asc')
      ->orderBy('id', 'asc')
      ->get();

    if ($subsequentStatements->isEmpty()) {
      Log::debug('No subsequent statements to recalculate', [
        'student_id' => $studentId,
        'from_date' => $fromDate,
      ]);
      return;
    }

    $updatedCount = 0;

    foreach ($subsequentStatements as $statement) {
      // Calculate the new running balance
      if ($statement->transaction_type === 'debit') {
        $runningBalance += (float)$statement->amount;
      } else {
        $runningBalance -= (float)$statement->amount;
      }

      // Update if different
      if (abs($statement->balance - $runningBalance) > 0.01) {
        $oldBalance = $statement->balance;
        $statement->balance = max($runningBalance, 0);
        $statement->save();
        $updatedCount++;

        Log::debug('Recalculated statement balance', [
          'statement_id' => $statement->id,
          'reference' => $statement->reference,
          'old_balance' => $oldBalance,
          'new_balance' => $statement->balance,
          'transaction_date' => $statement->transaction_date,
        ]);
      }
    }

    Log::info('Subsequent balances recalculated', [
      'student_id' => $studentId,
      'term_id' => $termId,
      'statements_updated' => $updatedCount,
      'final_running_balance' => $runningBalance,
    ]);
  }

  public function getStudentsByClasses(Request $request): JsonResponse
  {
    $schoolId = auth()->user()->school_id;

    $validator = Validator::make($request->all(), [
      'classes' => 'required|array',
      'classes.*' => 'exists:classes,id'
    ]);

    if ($validator->fails()) {
      return response()->json(['error' => $validator->errors()->first()], 422);
    }

    // Get current term for the school
    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', 1)
      ->first();

    if (!$currentTerm) {
      return response()->json(['error' => 'No active term found for your school.'], 422);
    }

    // Verify classes belong to the school
    $validClasses = Classes::where('school_id', $schoolId)
      ->whereIn('id', $request->classes)
      ->pluck('id');

    if ($validClasses->isEmpty()) {
      return response()->json(['error' => 'No valid classes found.'], 422);
    }

    $students = Student::whereIn('class_id', $validClasses)
      ->where('school_id', $schoolId)
      ->with(['class'])
      ->get()
      ->map(function ($student) use ($currentTerm) {
        // FIX: Use the helper method for consistent balance sourcing
        $currentBalance = $this->getStudentBalance($student->id, $currentTerm->id);

        // Ensure we always have consistent name fields expected by the frontend
        $firstName = $student->first_name ?? '';
        $surname = $student->surname ?? '';
        $composedFullName = trim($firstName . ' ' . $surname);
        $fullName = $student->name ?: $composedFullName;

        return [
          'id' => $student->id,
          'first_name' => $firstName,
          'surname' => $surname,
          'full_name' => $fullName,
          'student_code' => $student->student_code,
          'class_name' => $student->class->getNameLevelAttribute(),
          'current_balance' => (float)$currentBalance
        ];
      });

    return response()->json(['students' => $students]);
  }

  /**
   * Download CSV template for custom bulk adjustments for a selected class
   */
  public function downloadCustomTemplate(Request $request): StreamedResponse
  {
    $request->validate([
      'class_id' => 'required|integer|exists:classes,id',
    ]);

    $schoolId = auth()->user()->school_id;

    $class = Classes::where('school_id', $schoolId)->findOrFail($request->integer('class_id'));

    $students = Student::query()
      ->where('school_id', $schoolId)
      ->where('class_id', $class->id)
      ->where('deactivated', 0)
      ->where('alumni', 0)
      ->orderBy('surname')
      ->orderBy('first_name')
      ->get(['student_code', 'surname', 'first_name']);

    $headers = [
      'Content-type' => 'text/csv',
      'Content-Disposition' => 'attachment; filename=custom_bulk_adjustments_' . $class->id . '.csv',
      'Pragma' => 'no-cache',
      'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
      'Expires' => '0',
    ];

    $columns = ['student_code', 'surname', 'first_name', 'adjustment_amount'];

    $callback = function () use ($columns, $students) {
      $file = fopen('php://output', 'w');
      fputcsv($file, $columns);
      foreach ($students as $s) {
        fputcsv($file, [
          $s->student_code,
          $s->surname,
          $s->first_name,
          ''
        ]);
      }
      fclose($file);
    };

    return Response::stream($callback, 200, $headers);
  }

  /**
   * Handle upload of custom bulk adjustments CSV and apply per-student adjustments
   */
  public function uploadCustomAdjustments(Request $request): RedirectResponse
  {
    $validator = Validator::make($request->all(), [
      'class_id' => 'required|integer|exists:classes,id',
      'payment_date' => 'required|date',
      'adjustment_type' => 'required|in:increment,decrement',
      'adjustment_file' => 'required|file|mimes:csv,txt|max:10240',
    ]);

    if ($validator->fails()) {
      return redirect()->back()->withErrors($validator)->withInput();
    }

    $schoolId = auth()->user()->school_id;
    $class = Classes::where('school_id', $schoolId)->find($request->integer('class_id'));
    if (!$class) {
      return redirect()->back()->with('error', 'Invalid class for your school.');
    }

    // Ensure current term exists
    $currentTerm = Term::where('school_id', $schoolId)->where('is_current', 1)->first();
    if (!$currentTerm) {
      return redirect()->back()->with('error', 'No active term found for your school.');
    }

    $filePath = $request->file('adjustment_file')->getRealPath();
    $handle = @fopen($filePath, 'r');
    if (!$handle) {
      return redirect()->back()->with('error', 'Could not read the uploaded file.');
    }

    $header = fgetcsv($handle);
    $requiredHeaders = ['student_code', 'surname', 'first_name', 'adjustment_amount'];
    $normalizedHeader = array_map(fn($h) => strtolower(trim($h)), $header ?: []);

    foreach ($requiredHeaders as $col) {
      if (!in_array($col, $normalizedHeader, true)) {
        fclose($handle);
        return redirect()->back()->with('error', "Missing required column: {$col}");
      }
    }

    $idx = array_flip($normalizedHeader);
    $requestedDate = $request->input('payment_date');
    $paymentDate = $this->postingDateFor($currentTerm, $requestedDate);
    $movedNote = $this->movedDateNote($currentTerm, $requestedDate);
    $sign = $request->input('adjustment_type') === 'increment' ? 1 : -1;

    $success = 0;
    $errors = [];

    while (($row = fgetcsv($handle)) !== false) {
      // Skip fully empty rows
      if (count(array_filter($row, fn($cell) => trim((string)$cell) !== '')) === 0) {
        continue;
      }

      $studentCode = trim((string)($row[$idx['student_code']] ?? ''));
      $amountRaw = trim((string)($row[$idx['adjustment_amount']] ?? ''));

      if ($studentCode === '' || $amountRaw === '') {
        $errors[] = "Row with student_code '{$studentCode}' has missing data.";
        continue;
      }

      if (!is_numeric($amountRaw)) {
        $errors[] = "Row with student_code '{$studentCode}' has non-numeric amount.";
        continue;
      }

      $amount = (float)$amountRaw;
      if ($amount < 0) {
        $errors[] = "Row with student_code '{$studentCode}' has negative amount; provide positive amount for {$request->input('adjustment_type')}.";
        continue;
      }

      $student = Student::where('school_id', $schoolId)
        ->where('class_id', $class->id)
        ->where('student_code', $studentCode)
        ->first();

      if (!$student) {
        $errors[] = "Student with code '{$studentCode}' not found in the selected class.";
        continue;
      }

      try {
        $this->applyCustomAdjustment($student->id, $sign * $amount, $paymentDate, $currentTerm->id);
        $success++;
      } catch (Throwable $e) {
        Log::error('Custom bulk fee adjustment failed', [
          'student_code' => $studentCode,
          'error' => $e->getMessage()
        ]);
        $errors[] = "Student '{$studentCode}': " . $e->getMessage();
      }
    }

    fclose($handle);

    $response = redirect()->route('bulk-fee-adjustments.index')
      ->with('success', "Processed {$success} custom fee adjustments." . ($movedNote ? " {$movedNote}" : ''));

    if (!empty($errors)) {
      $response->with('failed_students', $errors);
    }

    return $response;
  }

  /**
   * Apply a signed custom adjustment amount to a student's current term fees
   * Fixed to handle date-ordered balance calculation and prevent duplicates
   */
  private function applyCustomAdjustment(int $studentId, float $signedAmount, string $paymentDate, int $currentTermId): void
  {
    DB::transaction(function () use ($studentId, $signedAmount, $paymentDate, $currentTermId) {
      $fees = Fees::where('student_id', $studentId)
        ->where('term_id', $currentTermId)
        ->lockForUpdate()
        ->first();

      if (!$fees) {
        throw new RuntimeException('No fees record found for current term. Please run term sync first.');
      }

      // DUPLICATE PREVENTION: Check if an identical adjustment already exists
      // within a small time window (same day, same amount, same type)
      $existingAdjustment = DB::table('student_statements')
        ->where('student_id', $studentId)
        ->where('term_id', $currentTermId)
        ->where('reference', 'BULK_ADJUSTMENT_CUSTOM')
        ->where('transaction_date', $paymentDate)
        ->where('amount', abs($signedAmount))
        ->where('transaction_type', $signedAmount >= 0 ? 'debit' : 'credit')
        ->where('created_at', '>=', now()->subMinutes(5)) // Within 5 minutes
        ->exists();

      if ($existingAdjustment) {
        Log::warning('Duplicate bulk adjustment prevented', [
          'student_id' => $studentId,
          'amount' => $signedAmount,
          'date' => $paymentDate,
        ]);
        return; // Skip duplicate insertion
      }

      // Get the balance at the point of insertion (chronologically)
      $balanceAtDate = $this->calculateBalanceAtDate($studentId, $paymentDate, $currentTermId);
      $this->guardRelief($studentId, $currentTermId, $signedAmount, $paymentDate, $balanceAtDate);

      // Calculate what the balance should be after this adjustment
      $newBalance = $balanceAtDate + $signedAmount;

      // Insert the new statement with correct balance at its chronological position
      $statementId = DB::table('student_statements')->insertGetId([
        'school_id' => $fees->school_id,
        'student_id' => $studentId,
        'transaction_date' => $paymentDate,
        'transaction_type' => $signedAmount >= 0 ? 'debit' : 'credit',
        'amount' => abs($signedAmount),
        'balance' => $newBalance,
        'reference' => 'BULK_ADJUSTMENT_CUSTOM',
        'description' => 'Custom bulk fees adjustment',
        'narration' => 'Custom bulk fees adjustment applied.',
        'created_at' => now(),
        'updated_at' => now(),
        'term_id' => $currentTermId,
      ]);

      // Raw insert skips model events, so post it to the ledger here.
      app(\App\Services\accounting\GlPostingService::class)->postQuietly(StudentStatement::withoutGlobalScopes()->find($statementId));

      Log::info('Custom bulk adjustment statement created', [
        'statement_id' => $statementId,
        'student_id' => $studentId,
        'amount' => $signedAmount,
        'balance_at_date' => $balanceAtDate,
        'new_balance' => $newBalance,
        'payment_date' => $paymentDate,
      ]);

      // CRITICAL: Recalculate all statements AFTER this date to maintain correct running balance
      $this->recalculateSubsequentBalances($studentId, $paymentDate, $statementId, $currentTermId);

      // Update fees table with the final balance (from latest statement)
      $finalBalance = $this->getStudentBalance($studentId, $currentTermId);
      $fees->amount_due = $finalBalance;
      $fees->payment_date = $paymentDate;
      $fees->save();

      // The student's headline balance (search, lists, statements) follows the term balance.
      $this->syncHeadlineBalance($studentId, $finalBalance);
    }, 5);
  }

}
