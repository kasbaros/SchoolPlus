<?php


namespace App\Traits;

use App\Models\FeesAuditLog;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;

trait LogsFeesAudit
{
  /**
   * Log TERM_FEES balance fix
   */
  protected function logTermFeesFix(
    $statement,
    float $oldBalance,
    float $newBalance,
    bool $isDryRun = false
  ): void
  {
    $this->logAuditOperation([
      'school_id' => $statement->school_id,
      'student_id' => $statement->student_id,
      'term_id' => $statement->term_id,
      'statement_id' => $statement->id,
      'operation_type' => 'fix_term_fees',
      'issue_type' => 'incorrect_term_fees_balance',
      'reference' => $statement->reference,
      'old_balance' => $oldBalance,
      'new_balance' => $newBalance,
      'description' => "Fixed TERM_FEES balance from {$oldBalance} to {$newBalance}",
      'was_auto_fixed' => !$isDryRun,
      'was_dry_run' => $isDryRun,
    ]);
  }

  /**
   * Log a fees audit operation
   */
  protected function logAuditOperation(array $data): void
  {
    FeesAuditLog::create(array_merge([
      'performed_via' => $this->getPerformedVia(),
      'performed_at' => now(),
    ], $data));
  }

  /**
   * Get the context for how the operation was performed
   */
  protected function getPerformedVia(): string
  {
    if ($this instanceof Command) {
      return 'command';
    } elseif ($this instanceof ShouldQueue) {
      return 'job';
    }

    return 'api';
  }

  /**
   * Log TERM_TRANSITION balance fix
   */
  protected function logTransitionFix(
    $statement,
    float $oldBalance,
    float $newBalance,
    bool $isDryRun = false
  ): void
  {
    $this->logAuditOperation([
      'school_id' => $statement->school_id,
      'student_id' => $statement->student_id,
      'term_id' => $statement->term_id,
      'statement_id' => $statement->id,
      'operation_type' => 'fix_transition',
      'issue_type' => 'incorrect_transition_balance',
      'reference' => $statement->reference,
      'old_balance' => $oldBalance,
      'new_balance' => $newBalance,
      'description' => "Fixed TERM_TRANSITION balance from {$oldBalance} to {$newBalance}",
      'was_auto_fixed' => !$isDryRun,
      'was_dry_run' => $isDryRun,
    ]);
  }

  /**
   * Log balance sequence fix
   */
  protected function logBalanceSequenceFix(
    $statement,
    float $oldBalance,
    float $newBalance,
    bool $isDryRun = false
  ): void
  {
    $this->logAuditOperation([
      'school_id' => $statement->school_id,
      'student_id' => $statement->student_id,
      'term_id' => $statement->term_id,
      'statement_id' => $statement->id,
      'operation_type' => 'fix_balance_sequence',
      'issue_type' => 'balance_sequence_breaks',
      'reference' => $statement->reference,
      'old_balance' => $oldBalance,
      'new_balance' => $newBalance,
      'description' => "Fixed balance sequence from {$oldBalance} to {$newBalance}",
      'was_auto_fixed' => !$isDryRun,
      'was_dry_run' => $isDryRun,
    ]);
  }

  /**
   * Log audit issue detection
   */
  protected function logIssueDetection(
    string $issueType,
    int    $studentId,
    array  $metadata = []
  ): void
  {
    $this->logAuditOperation([
      'student_id' => $studentId,
      'school_id' => $metadata['school_id'] ?? null,
      'term_id' => $metadata['term_id'] ?? null,
      'statement_id' => $metadata['statement_id'] ?? null,
      'operation_type' => 'audit',
      'issue_type' => $issueType,
      'reference' => $metadata['reference'] ?? null,
      'description' => $metadata['description'] ?? "Detected {$issueType} issue",
      'metadata' => $metadata,
      'was_dry_run' => true,
    ]);
  }

  /**
   * Log duplicate deletion
   */
  protected function logDuplicateDeletion(
    $statement,
    bool $isDryRun = false
  ): void
  {
    $this->logAuditOperation([
      'school_id' => $statement->school_id,
      'student_id' => $statement->student_id,
      'term_id' => $statement->term_id,
      'statement_id' => $statement->id,
      'operation_type' => 'delete_duplicate',
      'issue_type' => 'duplicate_term_fees',
      'reference' => $statement->reference,
      'description' => "Deleted duplicate TERM_FEES record",
      'was_auto_fixed' => !$isDryRun,
      'was_dry_run' => $isDryRun,
    ]);
  }
}
