<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TermFeesFixCompleted extends Notification
{
  use Queueable;

  protected int $totalProcessed;
  protected int $fixedCount;
  protected int $skippedCount;
  protected int $errorCount;
  protected bool $isDryRun;
  protected array $metadata;

  public function __construct(
    int $totalProcessed,
    int $fixedCount,
    int $skippedCount,
    int $errorCount,
    bool $isDryRun = false,
    array $metadata = []
  )
  {
    $this->totalProcessed = $totalProcessed;
    $this->fixedCount = $fixedCount;
    $this->skippedCount = $skippedCount;
    $this->errorCount = $errorCount;
    $this->isDryRun = $isDryRun;
    $this->metadata = $metadata;
  }

  public function via($notifiable): array
  {
    return ['database'];
  }

  public function toArray($notifiable): array
  {
    // Determine status
    if ($this->errorCount > 0 && $this->fixedCount === 0) {
      $status = 'failed';
    } elseif ($this->errorCount > 0) {
      $status = 'partial';
    } elseif ($this->fixedCount === 0 && !$this->isDryRun) {
      $status = 'no_issues';
    } else {
      $status = 'success';
    }

    // Build message
    $message = $this->buildMessage();

    // Determine type for UI styling
    $typeMap = [
      'success' => 'success',
      'partial' => 'warning',
      'failed' => 'danger',
      'no_issues' => 'info',
    ];

    return [
      'title' => $this->isDryRun ? 'Term Fees Balance Check (Dry Run)' : 'Term Fees Balance Fix Completed',
      'message' => $message,
      'status' => $status,
      'type' => $typeMap[$status] ?? 'info',
      'stats' => [
        'total_processed' => $this->totalProcessed,
        'fixed' => $this->fixedCount,
        'skipped' => $this->skippedCount,
        'errors' => $this->errorCount,
      ],
      'is_dry_run' => $this->isDryRun,
      'metadata' => $this->metadata,
    ];
  }

  protected function buildMessage(): string
  {
    if ($this->isDryRun) {
      if ($this->fixedCount === 0) {
        return "Dry run completed: All {$this->totalProcessed} records are correct.";
      }
      return "Dry run completed: Found {$this->fixedCount} record(s) that need fixing out of {$this->totalProcessed} processed.";
    }

    if ($this->fixedCount === 0 && $this->errorCount === 0) {
      return "All {$this->totalProcessed} term fees records are correct. No fixes needed.";
    }

    $parts = [];

    if ($this->fixedCount > 0) {
      $parts[] = "Fixed {$this->fixedCount} record(s)";
    }

    if ($this->skippedCount > 0) {
      $parts[] = "{$this->skippedCount} already correct";
    }

    if ($this->errorCount > 0) {
      $parts[] = "{$this->errorCount} error(s)";
    }

    $message = implode(', ', $parts);

    // Add scope information if available
    if (isset($this->metadata['student_id'])) {
      $message .= " for student ID {$this->metadata['student_id']}";
    } elseif (isset($this->metadata['school_id'])) {
      $message .= " for school ID {$this->metadata['school_id']}";
    }

    $message .= ". Total processed: {$this->totalProcessed}.";

    return $message;
  }
}
