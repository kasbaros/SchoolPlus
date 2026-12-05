<?php

namespace App\Jobs;

use App\Models\School;
use App\Models\User;
use App\Services\term\ReonboardingImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Applies an uploaded re-onboarding class list in the background. Billing every
 * student takes minutes for a big school, longer than a web request may run.
 *
 * The page follows progress through status(): running, done (with the counts) or
 * failed (with the reason). Failures are caught and recorded, not retried: apply()
 * runs in one transaction, so a failure has already undone everything.
 */
class ApplyReonboardingJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable;

  /** Longer than the worker's default 60 seconds; a school of ~750 students takes ~2 minutes. */
  public int $timeout = 900;

  /**
   * Extra attempts only cover the database queue handing the job out again while it
   * is still running (retry_after is 90s); WithoutOverlapping drops those copies.
   */
  public int $tries = 3;

  public function __construct(
    public int $schoolId,
    public int $userId,
    public string $path,
  ) {
  }

  public static function statusKey(int $schoolId): string
  {
    return "reonboarding_status_{$schoolId}";
  }

  /** @return array{state: string, at: string, by?: int, message?: string, result?: array}|null */
  public static function status(int $schoolId): ?array
  {
    return Cache::get(self::statusKey($schoolId));
  }

  public static function setStatus(int $schoolId, array $status): void
  {
    Cache::put(self::statusKey($schoolId), $status + ['at' => now()->toDateTimeString()], now()->addDay());
  }

  public function middleware(): array
  {
    return [(new WithoutOverlapping("reonboarding-{$this->schoolId}"))->dontRelease()->expireAfter($this->timeout + 60)];
  }

  public function handle(ReonboardingImportService $import): void
  {
    $school = School::findOrFail($this->schoolId);
    $user = User::findOrFail($this->userId);
    Auth::setUser($user);

    try {
      // Read again: the file and the school's terms are checked at the moment of applying.
      $plan = $import->read($school, $this->path);
      if ($plan['errors']) {
        throw new \RuntimeException('The class list has errors. Fix them in the file and upload it again.');
      }
      $result = $import->apply($plan, $user);
    } catch (Throwable $e) {
      Log::error('Re-onboarding apply failed', ['school' => $school->id, 'user' => $user->id, 'error' => $e->getMessage()]);
      self::setStatus($school->id, ['state' => 'failed', 'by' => $user->id, 'message' => $e->getMessage()]);
      return;
    }

    $term = $result['term'];
    Log::info('School re-onboarded', ['school' => $school->id, 'user' => $user->id, 'term' => $term->id]
      + array_intersect_key($result, array_flip(['moved', 'deactivated', 'added', 'billed'])));

    self::setStatus($school->id, [
      'state' => 'done',
      'by' => $user->id,
      'result' => ['term' => "{$term->type} {$term->academic_year}"]
        + array_intersect_key($result, array_flip(['moved', 'deactivated', 'added', 'billed'])),
    ]);
  }

  /** Only reached if the worker itself died (timeout, crash); the transaction rolled back. */
  public function failed(Throwable $e): void
  {
    Log::error('Re-onboarding job died', ['school' => $this->schoolId, 'error' => $e->getMessage()]);
    self::setStatus($this->schoolId, [
      'state' => 'failed',
      'by' => $this->userId,
      'message' => 'The background job stopped before finishing.',
    ]);
  }
}
