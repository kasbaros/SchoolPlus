<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ScheduledReport extends Mailable
{
  use SerializesModels;

  public $report;
  public $pdf;

  public function __construct($report, $pdf)
  {
    $this->report = $report;
    $this->pdf = $pdf;
  }

  public function build()
  {
    return $this->subject("Scheduled Report: {$this->report->title}")
      ->view('emails.scheduled_report')
      ->attachData($this->pdf, 'report.pdf', ['mime' => 'application/pdf']);
  }
}
