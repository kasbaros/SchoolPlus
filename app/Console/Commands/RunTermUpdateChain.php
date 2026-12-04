<?php

namespace App\Console\Commands;

use App\Jobs\RunManageTermsCommandJob;
use App\Services\jobs\JobMonitoringService;
use Exception;
use Illuminate\Bus\Batch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Throwable;


class RunTermUpdateChain extends Command
{
  protected $signature = 'term:update-chain
        {--school-id= : Process specific school (use "all" for all schools)}
        {--dry-run : Run the chain in dry-run mode}
        {--detailed : Show detailed information in logs}
        {--ignore-pending : Ignore pending jobs and run anyway}
        {--auto-cleanup=60 : Automatically clean up stale jobs older than X minutes (0 to disable)}
        {--allow-future : Allow setting future terms as current}';

  protected $description = 'Run the term update chain to manage school terms and student updates';

  public function __construct(private readonly JobMonitoringService $jobMonitor)
  {
    parent::__construct();
  }

  public function handle(): void
  {
    $schoolId = $this->option('school-id');
    $dryRun = $this->option('dry-run');
    $detailed = $this->option('detailed');
    $ignorePending = $this->option('ignore-pending');
    $autoCleanup = (int)$this->option('auto-cleanup');
    $allowFuture = $this->option('allow-future') ?? env('ALLOW_FUTURE_TERM_AS_CURRENT', true);

    try {
      if ($autoCleanup > 0) {
        $removedJobs = $this->jobMonitor->clearStaleTermUpdateJobs($autoCleanup);
        if ($removedJobs > 0) {
          $this->info("Cleared {$removedJobs} stale term update jobs older than {$autoCleanup} minutes.");
        }
      }

      if (!$ignorePending && $this->jobMonitor->hasPendingTermUpdateJobs($autoCleanup, false)) {
        $this->warn("Skipping term update chain - previous jobs still pending.");
        return;
      }

      $batch = Bus::batch([
        new RunManageTermsCommandJob(
          schoolId: $schoolId,
          dryRun: $dryRun,
          detailed: $detailed,
          chunkSize: 100,
          allowFuture: $allowFuture
        ),
      ])
        ->then(function (Batch $batch) {
          Log::info('Term update chain completed successfully', [
            'processed_jobs' => $batch->processedJobs(),
            'failed_jobs' => $batch->failedJobs,
          ]);
        })
        ->catch(function (Batch $batch, Throwable $e) {
          Log::error('Term update chain failed', [
            'exception' => $e->getMessage(),
            'failed_jobs' => $batch->failedJobs,
          ]);
        })
        ->allowFailures()
        ->name('term-update-chain')
        ->dispatch();

      $this->info('Term update chain dispatched successfully!');

    } catch (Exception $e) {
      $this->error("Failed to dispatch term update chain: {$e->getMessage()}");
      Log::error('Failed to dispatch term update chain', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);
    }
  }
}
