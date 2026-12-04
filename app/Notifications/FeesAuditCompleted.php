<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FeesAuditCompleted extends Notification
{
  use Queueable;

  protected array $summary;
  protected int $totalIssues;
  protected bool $autoFixed;
  protected ?string $reportPath;
  protected array $metadata;

  public function __construct(
    array $summary,
    bool $autoFixed = false,
    ?string $reportPath = null,
    array $metadata = []
  )
  {
    $this->summary = $summary;
    $this->totalIssues = array_sum($summary);
    $this->autoFixed = $autoFixed;
    $this->reportPath = $reportPath;
    $this->metadata = $metadata;
  }

  public function via($notifiable): array
  {
    return ['database'];
  }

  public function toArray($notifiable): array
  {
    // Determine status based on issues found
    $status = $this->totalIssues === 0 ? 'success' : ($this->autoFixed ? 'fixed' : 'warning');

    // Build message
    $message = $this->buildMessage();

    // Determine type for UI styling
    $typeMap = [
      'success' => 'success',
      'fixed' => 'info',
      'warning' => 'warning',
    ];

    return [
      'title' => 'Fees Audit Completed',
      'message' => $message,
      'status' => $status,
      'type' => $typeMap[$status] ?? 'info',
      'total_issues' => $this->totalIssues,
      'summary' => $this->formatSummary(),
      'auto_fixed' => $this->autoFixed,
      'report_path' => $this->reportPath,
      'metadata' => $this->metadata,
    ];
  }

  protected function buildMessage(): string
  {
    if ($this->totalIssues === 0) {
      return 'No issues found. All student fee statements are correct.';
    }

    $message = "Found {$this->totalIssues} issue(s) during the audit";

    if ($this->autoFixed) {
      $message .= ' and automatically fixed them';
    }

    // Add scope information if available
    if (isset($this->metadata['student_id'])) {
      $message .= " for student ID {$this->metadata['student_id']}";
    } elseif (isset($this->metadata['school_id'])) {
      $message .= " for school ID {$this->metadata['school_id']}";
    }

    $message .= '.';

    return $message;
  }

  protected function formatSummary(): array
  {
    $formatted = [];

    foreach ($this->summary as $issueType => $count) {
      if ($count > 0) {
        $formatted[] = [
          'type' => $issueType,
          'label' => $this->formatIssueLabel($issueType),
          'count' => $count,
        ];
      }
    }

    return $formatted;
  }

  protected function formatIssueLabel(string $issueType): string
  {
    return ucwords(str_replace('_', ' ', $issueType));
  }
}
