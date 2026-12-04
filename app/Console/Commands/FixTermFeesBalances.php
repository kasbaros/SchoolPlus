<?php

namespace App\Console\Commands;

use App\Models\StudentStatement;
use App\Models\Term;
use App\Traits\LogsFeesAudit;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FixTermFeesBalances extends Command
{
  use LogsFeesAudit;

  protected $signature = 'fees:fix-term-balances
                          {--school_id= : Only fix balances for a specific school}
                          {--student_id= : Only fix balances for a specific student}
                          {--term_id= : Only fix balances for a specific term}
                          {--all-terms : Process all terms instead of just current term}
                          {--dry-run : Run without making changes}';

  protected $description = 'Fix incorrect TERM_FEES_ and TERM_TRANSITION_ statement balances (current term by default)';

  public function handle()
  {
    $isDryRun = $this->option('dry-run');
    $schoolId = $this->option('school_id');
    $studentId = $this->option('student_id');
    $termId = $this->option('term_id');
    $allTerms = $this->option('all-terms');

    if ($isDryRun) {
      $this->warn('🔍 DRY RUN MODE - No changes will be made');
    }

    $scopeMessage = $allTerms ? 'ALL TERMS' : 'CURRENT TERM ONLY';
    $this->info("🔄 Starting TERM_FEES_ balance correction ({$scopeMessage})...");

    $query = StudentStatement::where('reference', 'like', 'TERM_FEES_%')
      ->orderBy('school_id')
      ->orderBy('student_id')
      ->orderBy('transaction_date')
      ->orderBy('id');

    if ($schoolId) {
      $query->where('school_id', $schoolId);
      $this->info("Filtering by school_id: {$schoolId}");
    }

    if ($studentId) {
      $query->where('student_id', $studentId);
      $this->info("Filtering by student_id: {$studentId}");
    }

    // Handle term filtering
    if (!$allTerms && !$termId) {
      $currentTermsQuery = Term::where('is_current', 1);

      if ($schoolId) {
        $currentTermsQuery->where('school_id', $schoolId);
      }

      $termIds = $currentTermsQuery->pluck('id')->toArray();

      if (empty($termIds)) {
        $this->error('❌ No current terms found!');
        return Command::FAILURE;
      }

      $query->whereIn('term_id', $termIds);
      $this->info("Processing current terms: " . implode(', ', $termIds));
    } elseif ($termId) {
      $query->where('term_id', $termId);
      $this->info("Filtering by term_id: {$termId}");
    }

    $termFeesStatements = $query->get();

    if ($termFeesStatements->isEmpty()) {
      $this->warn('⚠️  No TERM_FEES_ statements found to process');
      return Command::SUCCESS;
    }

    $this->info("Found {$termFeesStatements->count()} TERM_FEES_ statements to process");

    $fixedCount = 0;
    $errorCount = 0;
    $skippedCount = 0;

    DB::beginTransaction();
    try {
      foreach ($termFeesStatements as $termFeesStatement) {
        try {
          $expectedBalance = $termFeesStatement->amount;

          // Check TERM_TRANSITION first to see if anything needs fixing
          $termTransitionStatement = StudentStatement::where('student_id', $termFeesStatement->student_id)
            ->where('term_id', $termFeesStatement->term_id)
            ->where('reference', 'like', 'TERM_TRANSITION_%')
            ->first();

          $termFeesNeedsFix = $termFeesStatement->balance != $expectedBalance;
          $transitionNeedsFix = false;

          if ($termTransitionStatement) {
            $expectedTransitionBalance = $expectedBalance + $termTransitionStatement->amount;
            $transitionNeedsFix = $termTransitionStatement->balance != $expectedTransitionBalance;
          }

          // Skip if both are correct
          if (!$termFeesNeedsFix && !$transitionNeedsFix) {
            $this->line("✓ Student {$termFeesStatement->student_id} - {$termFeesStatement->reference} already correct");
            $skippedCount++;
            continue;
          }

          // Fix TERM_FEES if needed
          if ($termFeesNeedsFix) {
            $oldBalance = $termFeesStatement->balance;
            $this->warn("⚠ Student {$termFeesStatement->student_id} - {$termFeesStatement->reference}");
            $this->line("  Old: {$oldBalance} → New: {$expectedBalance}");

            if (!$isDryRun) {
              $termFeesStatement->balance = $expectedBalance;
              $termFeesStatement->save();
            }
          }

          // Fix TERM_TRANSITION if needed
          $lastFixedStatement = $termFeesStatement;

          if ($termTransitionStatement && $transitionNeedsFix) {
            $expectedTransitionBalance = $expectedBalance + $termTransitionStatement->amount;
            $oldTransitionBalance = $termTransitionStatement->balance;

            $this->line("  TERM_TRANSITION: {$oldTransitionBalance} → {$expectedTransitionBalance}");

            if (!$isDryRun) {
              $termTransitionStatement->balance = $expectedTransitionBalance;
              $termTransitionStatement->save();
            }

            // Use TERM_TRANSITION as the starting point for recalculation
            $lastFixedStatement = $termTransitionStatement;
          }

          // Recalculate subsequent balances
          $this->recalculateSubsequentBalances(
            $lastFixedStatement->student_id,
            $lastFixedStatement->transaction_date,
            $lastFixedStatement->id,
            $isDryRun
          );

          $fixedCount++;
        } catch (Exception $e) {
          $this->error("✗ Error fixing student {$termFeesStatement->student_id}: {$e->getMessage()}");
          Log::error('Error in FixTermFeesBalances command', [
            'student_id' => $termFeesStatement->student_id,
            'statement_id' => $termFeesStatement->id,
            'error' => $e->getMessage(),
          ]);
          $errorCount++;
        }
      }

      if (!$isDryRun) {
        DB::commit();
        $this->info('✅ Changes committed to database');
      } else {
        DB::rollBack();
        $this->info('🔍 Dry run completed - no changes made');
      }

      $this->newLine();
      $this->info('📊 Summary:');
      $this->table(
        ['Status', 'Count'],
        [
          ['Fixed', $fixedCount],
          ['Already Correct', $skippedCount],
          ['Errors', $errorCount],
          ['Total Processed', $termFeesStatements->count()],
        ]
      );

      if ($isDryRun) {
        $this->warn('⚠️  This was a dry run. Run without --dry-run to apply changes.');
      }

      return Command::SUCCESS;
    } catch (Exception $e) {
      DB::rollBack();
      $this->error("Fatal error: {$e->getMessage()}");
      Log::error('Fatal error in FixTermFeesBalances command', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);
      return Command::FAILURE;
    }
  }

  private function recalculateSubsequentBalances(int $studentId, string $afterDate, int $afterStatementId, bool $isDryRun): void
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
    $this->line("  → Recalculating {$subsequentStatements->count()} subsequent statements...");

    foreach ($subsequentStatements as $statement) {
      if ($statement->transaction_type === 'debit') {
        $runningBalance += $statement->amount;
      } else {
        $runningBalance -= $statement->amount;
      }

      if ($statement->balance != $runningBalance) {
        $this->line("    {$statement->reference}: {$statement->balance} → {$runningBalance}");
        if (!$isDryRun) {
          $statement->balance = $runningBalance;
          $statement->save();
        }
      }
    }
  }
}
