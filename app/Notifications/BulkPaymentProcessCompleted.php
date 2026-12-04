<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BulkPaymentProcessCompleted extends Notification
{
  use Queueable;

  protected int $successCount;
  protected int $totalRows;
  protected array $failedRows;
  protected ?string $errorMessage;



  public function __construct(int $successCount, int $totalRows, array $failedRows, string $errorMessage = null)
  {
    $this->successCount = $successCount;
    $this->totalRows = $totalRows;
    $this->failedRows = $failedRows;
    $this->errorMessage = $errorMessage;
  }



  public function via($notifiable)
  {
    return ['database'];
  }



  public function toArray($notifiable)
  {
    if ($this->errorMessage) {
      return [
        'title' => 'Bulk Payment Processing Failed',
        'message' => $this->errorMessage,
        'status' => 'error',
        'type' => 'danger',
      ];
    }

    $failedCount = count($this->failedRows);
    $status = $failedCount > 0 ? ($this->successCount > 0 ? 'partial' : 'failed') : 'success';
    $message = "Processed {$this->successCount} out of {$this->totalRows} payments.";
    if ($failedCount > 0) {
      $message .= " {$failedCount} rows failed.";
    }

    $typeMap = [
      'success' => 'success',
      'partial' => 'warning',
      'failed' => 'danger',
    ];

    return [
      'title' => 'Bulk Payment Processing Complete',
      'message' => $message,
      'status' => $status,
      'type' => $typeMap[$status] ?? 'info',
      'failed_rows' => $this->failedRows,
    ];
  }
}
