<?php

namespace App\Jobs;

use App\Mail\ScheduledReport;
use App\Models\Report;
use App\Services\reports\FeesReportService;
use App\Services\reports\StudentAttendanceReportService;
use App\Services\reports\StudentPerformanceReportService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class GenerateScheduledReport implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable;

  protected $report;

  public function __construct(Report $report)
  {
    $this->report = $report;
  }

  public function handle()
  {
    $service = match ($this->report->type) {
      'fee-collection' => app(FeesReportService::class),
      'student-performance' => app(StudentPerformanceReportService::class),
      'student-attendance' => app(StudentAttendanceReportService::class),
      default => throw new Exception('Invalid report type.'),
    };

    $data = $service->generate($this->report->filters, true);
    $pdf = $service->export($data, 'pdf');

    Mail::to($this->report->user->email)->send(new ScheduledReport($this->report, $pdf));

    $this->report->update(['status' => 'generated', 'generated_at' => now()]);
  }
}
