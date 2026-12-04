<?php

use App\Models\Fees;
use App\Models\StudentStatement;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration {

  public function up()
  {
    DB::beginTransaction();
    try {
      $customAdjustments = StudentStatement::where('reference', 'like', 'CUSTOM_ADJUSTMENT_%')
        ->orderBy('student_id')
        ->orderBy('term_id')
        ->orderBy('transaction_date')
        ->orderBy('id')
        ->get();

      foreach ($customAdjustments as $adjustment) {
        $studentId = $adjustment->student_id;
        $termId = $adjustment->term_id;
        $adjustmentAmount = $adjustment->amount;
        $transactionDate = $adjustment->transaction_date;
        $reference = $adjustment->reference;
        $isIncrement = $adjustment->transaction_type === 'debit';

        $fees = Fees::where('student_id', $studentId)
          ->where('term_id', $termId)
          ->lockForUpdate()
          ->first();

        if (!$fees) {
          Log::warning('No Fees record found for adjustment:', [
            'student_id' => $studentId,
            'term_id' => $termId,
            'reference' => $reference
          ]);
          continue;
        }

        if ($isIncrement) {
          $excessUsed = StudentStatement::where('student_id', $studentId)
            ->where('term_id', $termId)
            ->where('reference', 'EXCESS_USED_' . substr($reference, strpos($reference, 'custom_')))
            ->exists();

          if ($excessUsed) {
            Log::info('Excess already applied for increment adjustment:', [
              'student_id' => $studentId,
              'reference' => $reference
            ]);
            continue;
          }

          $currentExcess = $fees->excess_amount ?? 0;

          if ($currentExcess <= 0) {
            Log::warning('No excess available for increment adjustment:', [
              'student_id' => $studentId,
              'reference' => $reference,
              'excess_amount' => $currentExcess
            ]);
            continue;
          }

          $excessToUse = min($currentExcess, $adjustmentAmount);
          Log::info('Applying excess retroactively for increment:', [
            'student_id' => $studentId,
            'reference' => $reference,
            'excess_to_use' => $excessToUse,
            'adjustment_amount' => $adjustmentAmount
          ]);

          $originalBalance = $adjustment->balance;
          $newBalance = max(0, $originalBalance - $excessToUse);

          if ($originalBalance - $excessToUse < 0) {
            Log::warning('Negative balance detected for increment, capping at 0:', [
              'student_id' => $studentId,
              'reference' => $reference,
              'original_balance' => $originalBalance,
              'excess_to_use' => $excessToUse
            ]);
          }

          StudentStatement::create([
            'school_id' => $fees->school_id,
            'student_id' => $studentId,
            'term_id' => $termId,
            'transaction_date' => $transactionDate,
            'transaction_type' => 'credit',
            'amount' => $excessToUse,
            'balance' => $newBalance,
            'reference' => 'EXCESS_USED_' . substr($reference, strpos($reference, 'custom_')),
            'description' => "Retroactive excess usage for {$adjustment->description}",
            'narration' => 'System correction for custom increment',
            'created_at' => now(),
            'updated_at' => now(),
          ]);

          $fees->excess_amount = max(0, $fees->excess_amount - $excessToUse);

          $subsequentStatements = StudentStatement::where('student_id', $studentId)
            ->where('term_id', $termId)
            ->where('transaction_date', '>=', $transactionDate)
            ->where('id', '>', $adjustment->id)
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

          $runningBalance = $newBalance;
          foreach ($subsequentStatements as $statement) {
            $runningBalance += ($statement->transaction_type === 'debit' ? $statement->amount : -$statement->amount);
            $statement->balance = max(0, $runningBalance);
            $statement->save();
            Log::debug('Updated subsequent statement balance for increment:', [
              'statement_id' => $statement->id,
              'new_balance' => $statement->balance
            ]);
          }

          $fees->amount_due = max(0, $runningBalance);

        } else {
          $previousStatement = StudentStatement::where('student_id', $studentId)
            ->where('term_id', $termId)
            ->where('transaction_date', '<=', $transactionDate)
            ->where('id', '<', $adjustment->id)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->first();

          $previousBalance = $previousStatement ? $previousStatement->balance : 0;
          $correctBalance = max(0, $previousBalance - $adjustmentAmount);

          if (abs($adjustment->balance - $correctBalance) > 0.01) {
            Log::info('Correcting decrement adjustment balance:', [
              'student_id' => $studentId,
              'reference' => $reference,
              'current_balance' => $adjustment->balance,
              'correct_balance' => $correctBalance
            ]);

            $adjustment->balance = $correctBalance;
            $adjustment->save();

            $subsequentStatements = StudentStatement::where('student_id', $studentId)
              ->where('term_id', $termId)
              ->where('transaction_date', '>=', $transactionDate)
              ->where('id', '>', $adjustment->id)
              ->orderBy('transaction_date', 'asc')
              ->orderBy('id', 'asc')
              ->get();

            $runningBalance = $correctBalance;
            foreach ($subsequentStatements as $statement) {
              $runningBalance += ($statement->transaction_type === 'debit' ? $statement->amount : -$statement->amount);
              $statement->balance = max(0, $runningBalance);
              $statement->save();
              Log::debug('Updated subsequent statement balance for decrement:', [
                'statement_id' => $statement->id,
                'new_balance' => $statement->balance
              ]);
            }

            $fees->amount_due = max(0, $runningBalance);
            $fees->expected_amount = max(0, $fees->expected_amount - $adjustmentAmount);
          } else {
            Log::info('Decrement adjustment balance correct:', [
              'student_id' => $studentId,
              'reference' => $reference,
              'balance' => $adjustment->balance
            ]);
          }

          if ($previousBalance - $adjustmentAmount < 0) {
            Log::warning('Negative balance detected for decrement, capping at 0:', [
              'student_id' => $studentId,
              'reference' => $reference,
              'previous_balance' => $previousBalance,
              'adjustment_amount' => $adjustmentAmount
            ]);
          }
        }

        try {
          $fees->amount_due = max(0, $fees->amount_due ?? 0);
          $fees->expected_amount = max(0, $fees->expected_amount ?? 0);
          $fees->excess_amount = max(0, $fees->excess_amount ?? 0);

          $fees->save();
          Log::info('Fees updated for adjustment:', [
            'student_id' => $studentId,
            'term_id' => $termId,
            'excess_amount' => $fees->excess_amount,
            'amount_due' => $fees->amount_due,
            'expected_amount' => $fees->expected_amount
          ]);
        } catch (Exception $e) {
          Log::error('Failed to save Fees record:', [
            'student_id' => $studentId,
            'reference' => $reference,
            'error' => $e->getMessage()
          ]);
          throw $e;
        }
      }

      DB::commit();
      Log::info('Custom adjustments correction (increments and decrements) completed successfully.');
    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Error correcting custom adjustments:', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      throw $e;
    }
  }

  public function down()
  {
    Log::warning('Rollback of custom adjustments correction not implemented. Manual intervention required.');
  }
}

?>
