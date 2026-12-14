<?php

namespace App\Jobs;

use App\Models\StudentStatement;
use App\Models\Term;
use App\Models\User;
use App\Notifications\TermFeesFixCompleted;
use App\Traits\LogsFeesAudit;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FixTermFeesBalancesJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
  use LogsFeesAudit;

  public int $timeout = 3600; // 1 hour timeout
  public int $tries = 3;

  protected ?int $schoolId;
  protected ?int $studentId;
  protected ?int $termId;
  protected bool $currentTermOnly;
  protected bool $isDryRun;
  protected ?int $notifyUserId;

  /**
   * Create a new job instance.
   */
  public function __construct(
    ?int $schoolId = null,
    ?int $studentId = null,
    ?int $termId = null,
    bool $currentTermOnly = true,
    bool $isDryRun = false,
    ?int $notifyUserId = null
  )
  {
    $this->schoolId = $schoolId;
    $this->studentId = $studentId;
    $this->termId = $termId;
    $this->currentTermOnly = $currentTermOnly;
    $this->isDryRun = $isDryRun;
    $this->notifyUserId = $notifyUserId;
  }

  /**
   * Execute the job.
   */
  public function handle(): void
  {
    Log::info('FixTermFeesBalancesJob started', [
      'school_id' => $this->schoolId,
      'student_id' => $this->studentId,
      'term_id' => $this->termId,
      'current_term_only' => $this->currentTermOnly,
      'dry_run' => $this->isDryRun,
    ]);

    $query = StudentStatement::where('reference', 'like', 'TERM_FEES_%')
      ->orderBy('school_id')
      ->orderBy('student_id')
      ->orderBy('transaction_date')
      ->orderBy('id');

    if ($this->schoolId) {
      $query->where('school_id', $this->schoolId);
    }

    if ($this->studentId) {
      $query->where('student_id', $this->studentId);
    }

    // If currentTermOnly is true, only process current term statements
    if ($this->currentTermOnly && !$this->termId) {
      $currentTermIds = Term::where('is_current', 1);

      if ($this->schoolId) {
        $currentTermIds->where('school_id', $this->schoolId);
      }

      $termIds = $currentTermIds->pluck('id')->toArray();

      if (empty($termIds)) {
        Log::warning('No current terms found');
        return;
      }

      $query->whereIn('term_id', $termIds);
      Log::info('Processing current terms only', ['term_ids' => $termIds]);
    } elseif ($this->termId) {
      $query->where('term_id', $this->termId);
    }

    $termFeesStatements = $query->get();

    if ($termFeesStatements->isEmpty()) {
      Log::info('No TERM_FEES statements found to process');
      return;
    }

    $fixedCount = 0;
    $errorCount = 0;
    $skippedCount = 0;

    DB::beginTransaction();
    try {
      foreach ($termFeesStatements as $termFeesStatement) {
        try {
          $result = $this->fixTermFeesStatement($termFeesStatement);

          if ($result === 'fixed') {
            $fixedCount++;
          } elseif ($result === 'skipped') {
            $skippedCount++;
          }
        } catch (Exception $e) {
          $errorCount++;
          Log::error('Error fixing term fees statement', [
            'student_id' => $termFeesStatement->student_id,
            'statement_id' => $termFeesStatement->id,
            'reference' => $termFeesStatement->reference,
            'error' => $e->getMessage(),
          ]);
        }
      }

      if (!$this->isDryRun) {
        DB::commit();
      } else {
        DB::rollBack();
      }

      Log::info('FixTermFeesBalancesJob completed', [
        'total_processed' => $termFeesStatements->count(),
        'fixed' => $fixedCount,
        'skipped' => $skippedCount,
        'errors' => $errorCount,
        'dry_run' => $this->isDryRun,
      ]);

      // Send notification if requested
      if ($this->notifyUserId) {
        $this->notifyUser($termFeesStatements->count(), $fixedCount, $skippedCount, $errorCount);
      }
    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Fatal error in FixTermFeesBalancesJob', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);
      throw $e;
    }
  }

  /**
   * Fix a single TERM_FEES statement
   */
  private function fixTermFeesStatement(StudentStatement $termFeesStatement): string
  {
    $expectedBalance = $termFeesStatement->amount;

    if ($termFeesStatement->balance == $expectedBalance) {
      return 'skipped';
    }

    Log::info('Fixing TERM_FEES balance', [
      'student_id' => $termFeesStatement->student_id,
      'reference' => $termFeesStatement->reference,
      'old_balance' => $termFeesStatement->balance,
      'new_balance' => $expectedBalance,
    ]);

    if (!$this->isDryRun) {
      $termFeesStatement->balance = $expectedBalance;
      $termFeesStatement->save();
    }

    // Fix corresponding TERM_TRANSITION
    $termTransitionStatement = StudentStatement::where('student_id', $termFeesStatement->student_id)
      ->where('term_id', $termFeesStatement->term_id)
      ->where('reference', 'like', 'TERM_TRANSITION_%')
      ->first();

    if ($termTransitionStatement) {
      $expectedTransitionBalance = $expectedBalance + ($termTransitionStatement->transaction_type === 'credit'
        ? -$termTransitionStatement->amount
        : $termTransitionStatement->amount);

      if ($termTransitionStatement->balance != $expectedTransitionBalance) {
        Log::info('Fixing TERM_TRANSITION balance', [
          'student_id' => $termTransitionStatement->student_id,
          'reference' => $termTransitionStatement->reference,
          'old_balance' => $termTransitionStatement->balance,
          'new_balance' => $expectedTransitionBalance,
        ]);

        if (!$this->isDryRun) {
          $oldBalance = $termFeesStatement->balance;
          $termTransitionStatement->balance = $expectedTransitionBalance;
          $termTransitionStatement->save();

          $this->logTermFeesFix($termFeesStatement, $oldBalance, $expectedBalance, false);
        }
      }
    }

    // Recalculate subsequent balances
    $this->recalculateSubsequentBalances(
      $termFeesStatement->student_id,
      $termFeesStatement->transaction_date,
      $termFeesStatement->id
    );

    return 'fixed';
  }

  /**
   * Recalculate all statement balances after a specific date for a student
   */
  private function recalculateSubsequentBalances(int $studentId, string $afterDate, int $afterStatementId): void
  {
    $subsequentStatements = StudentStatement::where('student_id', $studentId)
      ->where(function ($query) use ($afterDate, $afterStatementId) {
        $query->where('transaction_date', '>', $afterDate)
          ->orWhere(function ($q) use ($afterDate, $afterStatementId) {
            $q->where('transaction_date', '=', $afterDate)
              ->where('id', '>', $afterStatementId);
          });
      })
      ->orderBy('transaction_date')
      ->orderBy('id')
      ->get();

    if ($subsequentStatements->isEmpty()) {
      return;
    }

    $previousBalance = StudentStatement::where('student_id', $studentId)
      ->where(function ($query) use ($afterDate, $afterStatementId) {
        $query->where('transaction_date', '<', $afterDate)
          ->orWhere(function ($q) use ($afterDate, $afterStatementId) {
            $q->where('transaction_date', '=', $afterDate)
              ->where('id', '<=', $afterStatementId);
          });
      })
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc')
      ->first()?->balance ?? 0;

    $runningBalance = $previousBalance;
    $recalculatedCount = 0;

    foreach ($subsequentStatements as $statement) {
      if ($statement->transaction_type === 'debit') {
        $runningBalance += $statement->amount;
      } else {
        $runningBalance -= $statement->amount;
      }

      if ($statement->balance != $runningBalance) {
        $recalculatedCount++;

        if (!$this->isDryRun) {
          $statement->balance = $runningBalance;
          $statement->save();
        }
      }
    }

    if ($recalculatedCount > 0) {
      Log::info('Recalculated subsequent balances', [
        'student_id' => $studentId,
        'statements_updated' => $recalculatedCount,
      ]);
    }
  }

  /**
   * Send notification to user about the fix results
   */
  private function notifyUser(int $totalProcessed, int $fixedCount, int $skippedCount, int $errorCount): void
  {
    try {
      $user = User::find($this->notifyUserId);

      if (!$user) {
        Log::warning('Cannot send notification - user not found', [
          'user_id' => $this->notifyUserId,
        ]);
        return;
      }

      $metadata = [
        'school_id' => $this->schoolId,
        'student_id' => $this->studentId,
        'term_id' => $this->termId,
        'current_term_only' => $this->currentTermOnly,
        'timestamp' => now()->toDateTimeString(),
      ];

      $user->notify(new TermFeesFixCompleted(
        totalProcessed: $totalProcessed,
        fixedCount: $fixedCount,
        skippedCount: $skippedCount,
        errorCount: $errorCount,
        isDryRun: $this->isDryRun,
        metadata: $metadata
      ));

      Log::info('Fix notification sent to user', [
        'user_id' => $this->notifyUserId,
        'total_processed' => $totalProcessed,
        'fixed_count' => $fixedCount,
      ]);
    } catch (Exception $e) {
      Log::error('Failed to send fix notification', [
        'user_id' => $this->notifyUserId,
        'error' => $e->getMessage(),
      ]);
    }
  }
}
