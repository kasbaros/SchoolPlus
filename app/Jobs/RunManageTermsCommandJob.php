<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

class RunManageTermsCommandJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

  protected mixed $schoolId;
  protected bool $dryRun;
  protected bool $detailed;
  protected int $chunkSize;
  protected mixed $allowFuture;

  public function __construct(
    $schoolId = null,
    bool $dryRun = false,
    bool $detailed = false,
    int $chunkSize = 100,
    ?bool $allowFuture = null
  )
  {
    $this->schoolId = $schoolId;
    $this->dryRun = $dryRun;
    $this->detailed = $detailed;
    $this->chunkSize = $chunkSize;
    $this->allowFuture = $allowFuture ?? env('ALLOW_FUTURE_TERM_AS_CURRENT', true);
  }

  public function handle(): void
  {
    $options = [];
    if ($this->schoolId) {
      $options['--school-id'] = $this->schoolId;
    }
    if ($this->dryRun) {
      $options['--dry-run'] = true;
    }
    if ($this->detailed) {
      $options['--detailed'] = true;
    }
    $options['--chunk'] = $this->chunkSize;
    $options['--allow-future'] = $this->allowFuture;

    $exitCode = Artisan::call('school:manage-terms', $options);

    if ($exitCode !== 0) {
      Log::error('school:manage-terms command failed', [
        'school_id' => $this->schoolId,
        'exit_code' => $exitCode,
        'options' => $options,
      ]);
    }
  }


  public function failed(Throwable $exception): void
  {
    Log::error('ManageTerms command failed in batch job', [
      'exception' => $exception->getMessage(),
      'school_id' => $this->schoolId,
      'trace' => $exception->getTraceAsString()
    ]);
  }
}

