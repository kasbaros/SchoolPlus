<?php

namespace App\Services\jobs;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JobMonitoringService
{

  /**
   * Check if there are pending term update jobs that are recent (within timeout window)
   *
   * @param int $timeoutMinutes Jobs older than this are considered stale
   * @param bool $autoCleanupStale Whether to auto-cleanup stale jobs first
   * @return bool True if there are recent pending jobs that should block a new run
   */
  public function hasPendingTermUpdateJobs(int $timeoutMinutes = 10, bool $autoCleanupStale = true): bool
  {
    // Use Unix timestamp since the jobs table stores created_at as unsignedInteger
    $cutoffTimestamp = Carbon::now()->subMinutes($timeoutMinutes)->getTimestamp();

    if ($autoCleanupStale) {
      $removedCount = $this->clearStaleTermUpdateJobs($timeoutMinutes);
      if ($removedCount > 0) {
        Log::info("Auto-cleaned {$removedCount} stale term update jobs", [
          'older_than_minutes' => $timeoutMinutes
        ]);
      }
    }

    // Check for jobs that are:
    // 1. Created within the timeout window (recent, not stale)
    // 2. Related to term update operations
    $hasPending = DB::table('jobs')
      ->where('created_at', '>=', $cutoffTimestamp)
      ->where(function ($query) {
        $query->where('payload', 'like', '%RunManageTermsCommandJob%')
          ->orWhere('payload', 'like', '%UpdateTermStatusJob%')
          ->orWhere('payload', 'like', '%UpdateStudentTermDetailsJob%')
          ->orWhere('payload', 'like', '%SyncUserRolesJob%')
          ->orWhere('payload', 'like', '%term-update-chain%');
      })
      ->exists();

    if ($hasPending) {
      Log::debug('Found pending term update jobs within timeout window', [
        'cutoff_timestamp' => $cutoffTimestamp,
        'cutoff_datetime' => Carbon::createFromTimestamp($cutoffTimestamp)->toDateTimeString(),
      ]);
    }

    return $hasPending;
  }


  /**
   * Clear stale term update jobs that are older than the specified time
   * These are jobs that got stuck and should be removed to prevent blocking new runs
   *
   * @param int $olderThanMinutes Jobs older than this will be deleted
   * @return int Number of jobs deleted
   */
  public function clearStaleTermUpdateJobs(int $olderThanMinutes = 60): int
  {
    // Use Unix timestamp since the jobs table stores created_at as unsignedInteger
    $cutoffTimestamp = Carbon::now()->subMinutes($olderThanMinutes)->getTimestamp();

    $deletedCount = DB::table('jobs')
      ->where('created_at', '<', $cutoffTimestamp)
      ->where(function ($query) {
        $query->where('payload', 'like', '%RunManageTermsCommandJob%')
          ->orWhere('payload', 'like', '%UpdateTermStatusJob%')
          ->orWhere('payload', 'like', '%UpdateStudentTermDetailsJob%')
          ->orWhere('payload', 'like', '%SyncUserRolesJob%')
          ->orWhere('payload', 'like', '%term-update-chain%');
      })
      ->delete();

    if ($deletedCount > 0) {
      Log::info("Cleared {$deletedCount} stale term update jobs", [
        'older_than_minutes' => $olderThanMinutes,
        'cutoff_timestamp' => $cutoffTimestamp,
      ]);
    }

    return $deletedCount;
  }

  /**
   * Get count of pending term update jobs for debugging
   */
  public function getPendingTermUpdateJobsCount(): array
  {
    $now = Carbon::now()->getTimestamp();
    $tenMinutesAgo = Carbon::now()->subMinutes(10)->getTimestamp();
    $sixtyMinutesAgo = Carbon::now()->subMinutes(60)->getTimestamp();

    $recentCount = DB::table('jobs')
      ->where('created_at', '>=', $tenMinutesAgo)
      ->where(function ($query) {
        $query->where('payload', 'like', '%RunManageTermsCommandJob%')
          ->orWhere('payload', 'like', '%UpdateTermStatusJob%')
          ->orWhere('payload', 'like', '%UpdateStudentTermDetailsJob%')
          ->orWhere('payload', 'like', '%SyncUserRolesJob%')
          ->orWhere('payload', 'like', '%term-update-chain%');
      })
      ->count();

    $staleCount = DB::table('jobs')
      ->where('created_at', '<', $tenMinutesAgo)
      ->where(function ($query) {
        $query->where('payload', 'like', '%RunManageTermsCommandJob%')
          ->orWhere('payload', 'like', '%UpdateTermStatusJob%')
          ->orWhere('payload', 'like', '%UpdateStudentTermDetailsJob%')
          ->orWhere('payload', 'like', '%SyncUserRolesJob%')
          ->orWhere('payload', 'like', '%term-update-chain%');
      })
      ->count();

    return [
      'recent_pending' => $recentCount,
      'stale_pending' => $staleCount,
      'total' => $recentCount + $staleCount,
    ];
  }
}
