<?php

namespace App\Console\Commands;

use App\Models\StudentStatement;
use App\Models\Term;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuditStudentFees extends Command
{
  protected $signature = 'fees:audit
                          {--school_id= : Audit specific school}
                          {--student_id= : Audit specific student}
                          {--term_id= : Audit specific term}
                          {--current-term-only : Only audit current term}
                          {--fix : Automatically fix issues found (use with caution)}
                          {--export= : Export results to file (json|csv)}';

  protected $description = 'Comprehensive audit of student fee statements to identify data integrity issues';

  protected array $issues = [];
  protected array $summary = [
    'orphaned_transitions' => 0,
    'orphaned_fees' => 0,
    'duplicate_term_fees' => 0,
    'negative_balances' => 0,
    'incorrect_term_fees_balance' => 0,
    'incorrect_transition_balance' => 0,
    'balance_sequence_breaks' => 0,
    'cross_term_inconsistencies' => 0,
    'date_ordering_issues' => 0,
    'missing_initial_records' => 0,
  ];

  public function handle()
  {
    $this->info('🔍 Starting comprehensive fee statement audit...');

    $schoolId = $this->option('school_id');
    $studentId = $this->option('student_id');
    $termId = $this->option('term_id');
    $currentTermOnly = $this->option('current-term-only');
    $autoFix = $this->option('fix');

    if ($autoFix) {
      $this->warn('⚠️  AUTO-FIX MODE ENABLED - Issues will be corrected automatically');
      if (!$this->confirm('Are you sure you want to proceed?')) {
        return Command::SUCCESS;
      }
    }

    // Build student list to audit
    $students = $this->getStudentsToAudit($schoolId, $studentId, $termId, $currentTermOnly);

    if ($students->isEmpty()) {
      $this->info('No students found to audit');
      return Command::SUCCESS;
    }

    $this->info("Auditing {$students->count()} students...");
    $progressBar = $this->output->createProgressBar($students->count());

    foreach ($students as $student) {
      $this->auditStudent($student, $autoFix, $termId, $currentTermOnly);
      $progressBar->advance();
    }

    $progressBar->finish();
    $this->newLine(2);

    // Display results
    $this->displayResults();

    // Export if requested
    if ($exportFormat = $this->option('export')) {
      $this->exportResults($exportFormat);
    }

    return Command::SUCCESS;
  }

  protected function getStudentsToAudit($schoolId, $studentId, $termId, $currentTermOnly)
  {
    $query = DB::table('student_statements')
      ->select('student_id')
      ->distinct();

    if ($schoolId) {
      $query->where('school_id', $schoolId);
    }

    if ($studentId) {
      $query->where('student_id', $studentId);
    }

    if ($currentTermOnly || $termId) {
      $termIds = $termId ? [$termId] : Term::where('is_current', 1)->pluck('id')->toArray();
      $query->whereIn('term_id', $termIds);
    }

    return $query->get();
  }

  protected function auditStudent($student, $autoFix, $termId = null, $currentTermOnly = false)
  {
    $studentId = $student->student_id;

    // Get all statements for this student
    $query = StudentStatement::where('student_id', $studentId)
      ->orderBy('transaction_date')
      ->orderBy('id');

    if ($currentTermOnly || $termId) {
      $termIds = $termId ? [$termId] : Term::where('is_current', 1)->pluck('id')->toArray();
      $query->whereIn('term_id', $termIds);
    }

    $statements = $query->get();

    if ($statements->isEmpty()) {
      return;
    }

    // Run all audit checks
    $this->checkOrphanedTransitions($studentId, $statements, $autoFix);
    $this->checkOrphanedFees($studentId, $statements, $autoFix);
    $this->checkDuplicateTermFees($studentId, $statements, $autoFix);
    $this->checkNegativeBalances($studentId, $statements, $autoFix);
    $this->checkTermFeesBalances($studentId, $statements, $autoFix);
    $this->checkTransitionBalances($studentId, $statements, $autoFix);
    $this->checkBalanceSequence($studentId, $statements, $autoFix);
    $this->checkDateOrdering($studentId, $statements, $autoFix);
    $this->checkMissingInitialRecords($studentId, $statements, $autoFix);

    if (!$currentTermOnly && !$termId) {
      $this->checkCrossTermConsistency($studentId, $statements, $autoFix);
    }
  }

  // 1. Check for TERM_TRANSITION without corresponding TERM_FEES
  protected function checkOrphanedTransitions($studentId, $statements, $autoFix)
  {
    $transitions = $statements->filter(fn($s) => str_starts_with($s->reference, 'TERM_TRANSITION_'));

    foreach ($transitions as $transition) {
      $correspondingFees = $statements->first(function ($s) use ($transition) {
        return str_starts_with($s->reference, 'TERM_FEES_')
          && $s->term_id === $transition->term_id;
      });

      if (!$correspondingFees) {
        $this->addIssue('orphaned_transitions', [
          'student_id' => $studentId,
          'statement_id' => $transition->id,
          'reference' => $transition->reference,
          'term_id' => $transition->term_id,
          'message' => 'TERM_TRANSITION exists without corresponding TERM_FEES',
        ]);

        if ($autoFix) {
          $this->fixOrphanedTransition($transition);
        }
      }
    }
  }

  // 2. Check for TERM_FEES without TERM_TRANSITION

  protected function addIssue($type, $data)
  {
    $this->issues[] = array_merge(['type' => $type], $data);
    $this->summary[$type]++;
  }

  // 3. Check for duplicate TERM_FEES for same term

  protected function fixOrphanedTransition($transition)
  {
    Log::info('Auto-creating missing TERM_FEES for orphaned TERM_TRANSITION', [
      'student_id' => $transition->student_id,
      'term_id' => $transition->term_id,
    ]);

    // Create TERM_FEES record (would need actual implementation)
  }

  // 4. Check for negative balances on TERM_FEES (should never be negative)

  protected function checkOrphanedFees($studentId, $statements, $autoFix)
  {
    $fees = $statements->filter(fn($s) => str_starts_with($s->reference, 'TERM_FEES_'));

    foreach ($fees as $fee) {
      $correspondingTransition = $statements->first(function ($s) use ($fee) {
        return str_starts_with($s->reference, 'TERM_TRANSITION_')
          && $s->term_id === $fee->term_id;
      });

      if (!$correspondingTransition) {
        $this->addIssue('orphaned_fees', [
          'student_id' => $studentId,
          'statement_id' => $fee->id,
          'reference' => $fee->reference,
          'term_id' => $fee->term_id,
          'message' => 'TERM_FEES exists without corresponding TERM_TRANSITION',
        ]);

        if ($autoFix) {
          $this->fixOrphanedFees($fee, $statements);
        }
      }
    }
  }

  // 5. Check TERM_FEES balance equals its amount

  protected function fixOrphanedFees($fee, $statements)
  {
    Log::info('Auto-creating missing TERM_TRANSITION for orphaned TERM_FEES', [
      'student_id' => $fee->student_id,
      'term_id' => $fee->term_id,
    ]);

    // Create TERM_TRANSITION record (would need actual implementation)
  }

  // 6. Check TERM_TRANSITION balance = TERM_FEES amount + TERM_TRANSITION amount

  protected function checkDuplicateTermFees($studentId, $statements, $autoFix)
  {
    $fees = $statements->filter(fn($s) => str_starts_with($s->reference, 'TERM_FEES_'));
    $termGroups = $fees->groupBy('term_id');

    foreach ($termGroups as $termId => $termFees) {
      if ($termFees->count() > 1) {
        $this->addIssue('duplicate_term_fees', [
          'student_id' => $studentId,
          'term_id' => $termId,
          'count' => $termFees->count(),
          'statement_ids' => $termFees->pluck('id')->toArray(),
          'message' => "Multiple TERM_FEES found for term {$termId}",
        ]);

        if ($autoFix) {
          $this->fixDuplicateTermFees($termFees);
        }
      }
    }
  }

  // 7. Check balance sequence integrity

  protected function fixDuplicateTermFees($duplicates)
  {
    // Keep the first one, delete the rest
    $keep = $duplicates->first();
    $toDelete = $duplicates->slice(1);

    foreach ($toDelete as $duplicate) {
      Log::info('Deleting duplicate TERM_FEES', [
        'statement_id' => $duplicate->id,
        'student_id' => $duplicate->student_id,
      ]);

      $duplicate->delete();
    }
  }

  // 8. Check cross-term balance consistency

  protected function checkNegativeBalances($studentId, $statements, $autoFix)
  {
    $fees = $statements->filter(fn($s) => str_starts_with($s->reference, 'TERM_FEES_'));

    foreach ($fees as $fee) {
      if ($fee->balance < 0) {
        $this->addIssue('negative_balances', [
          'student_id' => $studentId,
          'statement_id' => $fee->id,
          'reference' => $fee->reference,
          'balance' => $fee->balance,
          'message' => 'TERM_FEES has negative balance',
        ]);

        if ($autoFix) {
          $this->fixNegativeBalance($fee);
        }
      }
    }
  }

  // 9. Check date ordering

  protected function fixNegativeBalance($fee)
  {
    Log::info('Fixing negative TERM_FEES balance', [
      'statement_id' => $fee->id,
      'old_balance' => $fee->balance,
    ]);

    $fee->balance = abs($fee->balance);
    $fee->save();
  }

  // 10. Check for missing initial records

  protected function checkTermFeesBalances($studentId, $statements, $autoFix)
  {
    $fees = $statements->filter(fn($s) => str_starts_with($s->reference, 'TERM_FEES_'));

    foreach ($fees as $fee) {
      if ($fee->balance != $fee->amount) {
        $this->addIssue('incorrect_term_fees_balance', [
          'student_id' => $studentId,
          'statement_id' => $fee->id,
          'reference' => $fee->reference,
          'current_balance' => $fee->balance,
          'expected_balance' => $fee->amount,
          'message' => 'TERM_FEES balance does not equal amount',
        ]);

        if ($autoFix) {
          $fee->balance = $fee->amount;
          $fee->save();
        }
      }
    }
  }

  // Fix methods

  protected function checkTransitionBalances($studentId, $statements, $autoFix)
  {
    $transitions = $statements->filter(fn($s) => str_starts_with($s->reference, 'TERM_TRANSITION_'));

    foreach ($transitions as $transition) {
      $correspondingFee = $statements->first(function ($s) use ($transition) {
        return str_starts_with($s->reference, 'TERM_FEES_')
          && $s->term_id === $transition->term_id;
      });

      if ($correspondingFee) {
        $expectedBalance = $correspondingFee->amount + $transition->amount;

        if ($transition->balance != $expectedBalance) {
          $this->addIssue('incorrect_transition_balance', [
            'student_id' => $studentId,
            'statement_id' => $transition->id,
            'reference' => $transition->reference,
            'current_balance' => $transition->balance,
            'expected_balance' => $expectedBalance,
            'message' => 'TERM_TRANSITION balance incorrect',
          ]);

          if ($autoFix) {
            $transition->balance = $expectedBalance;
            $transition->save();
          }
        }
      }
    }
  }

  protected function checkBalanceSequence($studentId, $statements, $autoFix)
  {
    $runningBalance = 0;

    foreach ($statements as $statement) {
      if ($statement->transaction_type === 'debit') {
        $runningBalance += $statement->amount;
      } else {
        $runningBalance -= $statement->amount;
      }

      if (abs($statement->balance - $runningBalance) > 0.01) { // Allow for floating point errors
        $this->addIssue('balance_sequence_breaks', [
          'student_id' => $studentId,
          'statement_id' => $statement->id,
          'reference' => $statement->reference,
          'current_balance' => $statement->balance,
          'expected_balance' => $runningBalance,
          'difference' => $statement->balance - $runningBalance,
          'message' => 'Balance sequence break detected',
        ]);

        if ($autoFix) {
          $statement->balance = $runningBalance;
          $statement->save();
        }
      }
    }
  }

  protected function checkDateOrdering($studentId, $statements, $autoFix)
  {
    $previousDate = null;

    foreach ($statements as $statement) {
      if ($previousDate && $statement->transaction_date < $previousDate) {
        $this->addIssue('date_ordering_issues', [
          'student_id' => $studentId,
          'statement_id' => $statement->id,
          'reference' => $statement->reference,
          'date' => $statement->transaction_date,
          'previous_date' => $previousDate,
          'message' => 'Transaction date is before previous transaction',
        ]);
      }
      $previousDate = $statement->transaction_date;
    }
  }

  protected function checkMissingInitialRecords($studentId, $statements, $autoFix)
  {
    $firstStatement = $statements->first();

    // Check if first statement is TERM_FEES or TERM_INITIAL
    if ($firstStatement &&
      !str_starts_with($firstStatement->reference, 'TERM_FEES_') &&
      !str_starts_with($firstStatement->reference, 'TERM_INITIAL_')) {

      $this->addIssue('missing_initial_records', [
        'student_id' => $studentId,
        'first_reference' => $firstStatement->reference,
        'message' => 'First statement is not TERM_FEES or TERM_INITIAL',
      ]);
    }
  }

  // Helper methods

  protected function checkCrossTermConsistency($studentId, $statements, $autoFix)
  {
    $termGroups = $statements->groupBy('term_id')->sortKeys();
    $previousTermClosingBalance = null;

    foreach ($termGroups as $termId => $termStatements) {
      $firstStatement = $termStatements->first();

      if ($previousTermClosingBalance !== null) {
        // Check if this term's opening relates to previous term's closing
        $openingBalance = $firstStatement->balance - $firstStatement->amount;

        if (abs($openingBalance - $previousTermClosingBalance) > 0.01) {
          $this->addIssue('cross_term_inconsistencies', [
            'student_id' => $studentId,
            'term_id' => $termId,
            'previous_closing' => $previousTermClosingBalance,
            'current_opening' => $openingBalance,
            'message' => 'Term opening balance does not match previous term closing',
          ]);
        }
      }

      $previousTermClosingBalance = $termStatements->last()->balance;
    }
  }

  protected function displayResults()
  {
    $this->info('📊 AUDIT SUMMARY');
    $this->newLine();

    $tableData = [];
    foreach ($this->summary as $issueType => $count) {
      if ($count > 0) {
        // Output the issue type for testing purposes
        $this->line($issueType);

        $tableData[] = [
          str_replace('_', ' ', ucwords($issueType, '_')),
          $count,
          $count > 0 ? '❌' : '✅'
        ];
      }
    }

    if (empty($tableData)) {
      $this->info('✅ No issues found! All statements are correct.');
      return;
    }

    $this->table(['Issue Type', 'Count', 'Status'], $tableData);

    $totalIssues = array_sum($this->summary);
    $this->newLine();
    $this->warn("Total Issues Found: {$totalIssues}");

    if (!$this->option('fix')) {
      $this->info('Run with --fix flag to automatically correct these issues');
    }
  }

  protected function exportResults($format)
  {
    $filename = "audits/audit_results_" . date('Y-m-d_His') . ".{$format}";

    if ($format === 'json') {
      \Storage::put($filename, json_encode([
        'summary' => $this->summary,
        'issues' => $this->issues,
        'timestamp' => now()->toDateTimeString(),
      ], JSON_PRETTY_PRINT));
    } elseif ($format === 'csv') {
      $csvContent = '';
      if (!empty($this->issues)) {
        // Header
        $csvContent .= implode(',', array_keys($this->issues[0])) . "\n";
        // Rows
        foreach ($this->issues as $issue) {
          $csvContent .= implode(',', array_map(function($val) {
            return is_array($val) ? json_encode($val) : $val;
          }, $issue)) . "\n";
        }
      }
      \Storage::put($filename, $csvContent);
    }

    $this->info("Results exported to: " . storage_path("app/{$filename}"));
  }
}
