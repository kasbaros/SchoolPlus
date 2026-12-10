<?php

namespace App\Jobs;

use App\Services\accounting\GlPostingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Ledger setup work that is too slow for a page request, because every student's
 * balance is recalculated first: working out the opening balances (read-only, the
 * recalculation is rolled back) and starting the books.
 *
 * Runs once only: the queue hands a job out again after retry_after, so $tries is
 * 1 and a per-school lock stops a second copy from doing the work twice.
 */
class GlLedgerJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public int $tries = 1;
  public int $timeout = 1800;

  public function __construct(
    public int $schoolId,
    public string $action, // preview | start
    public string $startDate,
    public array $accounts = [],
    public array $cash = [],
    public ?int $userId = null,
  ) {
  }

  public static function statusKey(int $schoolId): string
  {
    return 'gl-job:' . $schoolId;
  }

  public static function previewKey(int $schoolId, string $start): string
  {
    return 'gl-preview:' . $schoolId . ':' . $start;
  }

  /** Mark the job as queued and send it, unless one is already under way for this school. */
  public static function enqueue(int $schoolId, string $action, string $start, array $accounts = [], array $cash = [], ?int $userId = null): bool
  {
    $status = Cache::get(self::statusKey($schoolId));
    if (self::isRunning($status)) {
      return false;
    }
    Cache::put(self::statusKey($schoolId), ['action' => $action, 'state' => 'running', 'start' => $start, 'queued_at' => now()->toIso8601String()], now()->addDay());
    try {
      self::dispatch($schoolId, $action, $start, $accounts, $cash, $userId);
    } catch (\Throwable $e) {
      Cache::forget(self::statusKey($schoolId)); // don't leave the page stuck on "working…"
      throw $e;
    }

    return true;
  }

  /** Running, and not abandoned (a job killed mid-way would otherwise look busy forever). */
  public static function isRunning(?array $status): bool
  {
    return ($status['state'] ?? null) === 'running'
      && now()->diffInMinutes(\Carbon\Carbon::parse($status['queued_at'] ?? now())) < 40;
  }

  public function handle(GlPostingService $gl): void
  {
    $lock = Cache::lock('gl-job-lock:' . $this->schoolId, $this->timeout + 60);
    if (!$lock->get()) {
      return; // another copy is already doing it
    }

    @set_time_limit($this->timeout);
    try {
      if ($this->action === 'preview') {
        $preview = $gl->openingPreview($this->schoolId, $this->startDate) + ['computed_at' => now()->toIso8601String()];
        Cache::put(self::previewKey($this->schoolId, $this->startDate), $preview, now()->addDay());
        $this->finish('done', null);
      } else {
        $r = $gl->start($this->schoolId, $this->startDate, $this->accounts, $this->cash, (int) $this->userId);
        $this->finish('done', sprintf(
          'The books have started. Opening balances posted and %s fee %s added to the ledger.%s',
          number_format($r['posted']), $r['posted'] === 1 ? 'line' : 'lines',
          $r['review'] ? ' ' . $r['review'] . ' ' . ($r['review'] === 1 ? 'line needs' : 'lines need') . ' a look before they can post.' : ''
        ));
      }
    } catch (\Throwable $e) {
      Log::error('GL ' . $this->action . ' failed for school ' . $this->schoolId . ': ' . $e->getMessage());
      $this->finish('failed', $e instanceof \RuntimeException ? $e->getMessage() : 'Something went wrong. Nothing was posted. Please try again.');
    } finally {
      $lock->release();
    }
  }

  private function finish(string $state, ?string $message): void
  {
    $status = Cache::get(self::statusKey($this->schoolId), []);
    Cache::put(self::statusKey($this->schoolId), array_merge($status, [
      'action' => $this->action, 'state' => $state, 'message' => $message, 'finished_at' => now()->toIso8601String(),
    ]), now()->addDay());
  }
}
