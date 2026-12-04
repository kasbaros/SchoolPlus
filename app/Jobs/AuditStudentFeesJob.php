<?php

namespace App\Jobs;

use App\Models\StudentStatement;
use App\Models\Term;
use App\Models\User;
use App\Notifications\FeesAuditCompleted;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AuditStudentFeesJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public $timeout = 7200; // 2 hours
  public $tries = 2;

  protected ?int $schoolId;
  protected ?int $studentId;
  protected ?int $termId;
  protected bool $currentTermOnly;
  protected bool $autoFix;
  protected ?int $notifyUserId;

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

  public function __construct(
    ?int $schoolId = null,
    ?int $studentId = null,
    ?int $termId = null,
    bool $currentTermOnly = true,
    bool $autoFix = false,
    ?int $notifyUserId = null
  )
  {
    $this->schoolId = $schoolId;
    $this->studentId = $studentId;
    $this->termId = $termId;
    $this->currentTermOnly = $currentTermOnly;
    $this->autoFix = $autoFix;
    $this->notifyUserId = $notifyUserId;
  }

  public function handle(): void
  {
    Log::info('AuditStudentFeesJob started', [
      'school_id' => $this->schoolId,
      'student_id' => $this->studentId,
      'term_id' => $this->termId,
      'current_term_only' => $this->currentTermOnly,
      'auto_fix' => $this->autoFix,
    ]);

    try {
      $students = $this->getStudentsToAudit();

      if ($students->isEmpty()) {
        Log::warning('No students found to audit');
        return;
      }

      foreach ($students as $student) {
        $this->auditStudent($student->student_id);
      }

      // Save results
      $this->saveAuditResults();

      // Send notification if requested
      if ($this->notifyUserId) {
        $this->notifyUser();
      }

      Log::info('AuditStudentFeesJob completed', [
        'students_audited' => $students->count(),
        'total_issues' => array_sum($this->summary),
        'auto_fix' => $this->autoFix,
      ]);
    } catch (Exception $e) {
      Log::error('Error in AuditStudentFeesJob', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);
      throw $e;
    }
  }

  protected function getStudentsToAudit()
  {
    $query = DB::table('student_statements')
      ->select('student_id')
      ->distinct();

    if ($this->schoolId) {
      $query->where('school_id', $this->schoolId);
    }

    if ($this->studentId) {
      $query->where('student_id', $this->studentId);
    }

    if ($this->currentTermOnly || $this->termId) {
      $termIds = $this->termId
        ? [$this->termId]
        : Term::where('is_current', 1)
          ->when($this->schoolId, fn($q) => $q->where('school_id', $this->schoolId))
          ->pluck('id')
          ->toArray();

      if (!empty($termIds)) {
        $query->whereIn('term_id', $termIds);
      }
    }

    return $query->get();
  }

  protected function auditStudent(int $studentId): void
  {
    $query = StudentStatement::where('student_id', $studentId)
      ->orderBy('transaction_date')
      ->orderBy('id');

    if ($this->currentTermOnly || $this->termId) {
      $termIds = $this->termId
        ? [$this->termId]
        : Term::where('is_current', 1)
          ->when($this->schoolId, fn($q) => $q->where('school_id', $this->schoolId))
          ->pluck('id')
          ->toArray();

      if (!empty($termIds)) {
        $query->whereIn('term_id', $termIds);
      }
    }

    $statements = $query->get();

    if ($statements->isEmpty()) {
      return;
    }

    // Run all audit checks
    $this->checkOrphanedTransitions($studentId, $statements);
    $this->checkOrphanedFees($studentId, $statements);
    $this->checkDuplicateTermFees($studentId, $statements);
    $this->checkNegativeBalances($studentId, $statements);
    $this->checkTermFeesBalances($studentId, $statements);
    $this->checkTransitionBalances($studentId, $statements);
    $this->checkBalanceSequence($studentId, $statements);
    $this->checkDateOrdering($studentId, $statements);
    $this->checkMissingInitialRecords($studentId, $statements);

    if (!$this->currentTermOnly && !$this->termId) {
      $this->checkCrossTermConsistency($studentId, $statements);
    }
  }

  protected function checkOrphanedTransitions(int $studentId, $statements): void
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
        ]);
      }
    }
  }

  protected function addIssue(string $type, array $data): void
  {
    $this->issues[] = array_merge(['type' => $type, 'timestamp' => now()], $data);
    $this->summary[$type]++;
  }

  protected function checkOrphanedFees(int $studentId, $statements): void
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
        ]);
      }
    }
  }

  protected function checkDuplicateTermFees(int $studentId, $statements): void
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
        ]);

        if ($this->autoFix) {
          $this->fixDuplicateTermFees($termFees);
        }
      }
    }
  }

  protected function fixDuplicateTermFees($duplicates): void
  {
    $keep = $duplicates->first();
    $toDelete = $duplicates->slice(1);

    DB::beginTransaction();
    try {
      foreach ($toDelete as $duplicate) {
        Log::info('Deleting duplicate TERM_FEES', [
          'statement_id' => $duplicate->id,
          'student_id' => $duplicate->student_id,
        ]);

        $duplicate->delete();
      }
      DB::commit();
    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Failed to delete duplicate TERM_FEES', [
        'error' => $e->getMessage(),
      ]);
    }
  }

  protected function checkNegativeBalances(int $studentId, $statements): void
  {
    $fees = $statements->filter(fn($s) => str_starts_with($s->reference, 'TERM_FEES_'));

    foreach ($fees as $fee) {
      if ($fee->balance < 0) {
        $this->addIssue('negative_balances', [
          'student_id' => $studentId,
          'statement_id' => $fee->id,
          'reference' => $fee->reference,
          'balance' => $fee->balance,
        ]);

        if ($this->autoFix) {
          $fee->balance = abs($fee->balance);
          $fee->save();
        }
      }
    }
  }

  protected function checkTermFeesBalances(int $studentId, $statements): void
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
        ]);

        if ($this->autoFix) {
          $fee->balance = $fee->amount;
          $fee->save();
        }
      }
    }
  }

  protected function checkTransitionBalances(int $studentId, $statements): void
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
          ]);

          if ($this->autoFix) {
            $transition->balance = $expectedBalance;
            $transition->save();
          }
        }
      }
    }
  }

  protected function checkBalanceSequence(int $studentId, $statements): void
  {
    $runningBalance = 0;

    foreach ($statements as $statement) {
      if ($statement->transaction_type === 'debit') {
        $runningBalance += $statement->amount;
      } else {
        $runningBalance -= $statement->amount;
      }

      if (abs($statement->balance - $runningBalance) > 0.01) {
        $this->addIssue('balance_sequence_breaks', [
          'student_id' => $studentId,
          'statement_id' => $statement->id,
          'reference' => $statement->reference,
          'current_balance' => $statement->balance,
          'expected_balance' => $runningBalance,
          'difference' => $statement->balance - $runningBalance,
        ]);

        if ($this->autoFix) {
          $statement->balance = $runningBalance;
          $statement->save();
        }
      }
    }
  }

  protected function checkDateOrdering(int $studentId, $statements): void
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
        ]);
      }
      $previousDate = $statement->transaction_date;
    }
  }

  protected function checkMissingInitialRecords(int $studentId, $statements): void
  {
    $firstStatement = $statements->first();

    if ($firstStatement &&
      !str_starts_with($firstStatement->reference, 'TERM_FEES_') &&
      !str_starts_with($firstStatement->reference, 'TERM_INITIAL_')) {

      $this->addIssue('missing_initial_records', [
        'student_id' => $studentId,
        'first_reference' => $firstStatement->reference,
      ]);
    }
  }

  protected function checkCrossTermConsistency(int $studentId, $statements): void
  {
    $termGroups = $statements->groupBy('term_id')->sortKeys();
    $previousTermClosingBalance = null;

    foreach ($termGroups as $termId => $termStatements) {
      $firstStatement = $termStatements->first();

      if ($previousTermClosingBalance !== null) {
        $openingBalance = $firstStatement->balance - $firstStatement->amount;

        if (abs($openingBalance - $previousTermClosingBalance) > 0.01) {
          $this->addIssue('cross_term_inconsistencies', [
            'student_id' => $studentId,
            'term_id' => $termId,
            'previous_closing' => $previousTermClosingBalance,
            'current_opening' => $openingBalance,
          ]);
        }
      }

      $previousTermClosingBalance = $termStatements->last()->balance;
    }
  }

  protected function saveAuditResults(): void
  {
    $filename = 'audit_results/fees_audit_' . date('Y-m-d_His') . '.json';

    $results = [
      'summary' => $this->summary,
      'issues' => $this->issues,
      'metadata' => [
        'timestamp' => now()->toDateTimeString(),
        'school_id' => $this->schoolId,
        'student_id' => $this->studentId,
        'term_id' => $this->termId,
        'current_term_only' => $this->currentTermOnly,
        'auto_fix' => $this->autoFix,
        'total_issues' => array_sum($this->summary),
      ],
    ];

    Storage::put($filename, json_encode($results, JSON_PRETTY_PRINT));

    Log::info('Audit results saved', ['filename' => $filename]);
  }

  protected function notifyUser(): void
  {
    try {
      $user = User::find($this->notifyUserId);

      if (!$user) {
        Log::warning('Cannot send notification - user not found', [
          'user_id' => $this->notifyUserId,
        ]);
        return;
      }

      // Get the saved report path
      $reportPath = 'audit_results/fees_audit_' . date('Y-m-d_His') . '.json';

      $metadata = [
        'school_id' => $this->schoolId,
        'student_id' => $this->studentId,
        'term_id' => $this->termId,
        'current_term_only' => $this->currentTermOnly,
        'timestamp' => now()->toDateTimeString(),
      ];

      $user->notify(new FeesAuditCompleted(
        summary: $this->summary,
        autoFixed: $this->autoFix,
        reportPath: $reportPath,
        metadata: $metadata
      ));

      Log::info('Audit notification sent to user', [
        'user_id' => $this->notifyUserId,
        'total_issues' => array_sum($this->summary),
      ]);
    } catch (Exception $e) {
      Log::error('Failed to send audit notification', [
        'user_id' => $this->notifyUserId,
        'error' => $e->getMessage(),
      ]);
    }
  }
}
