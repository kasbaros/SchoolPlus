<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UpdateSchoolActiveStatus extends Command
{
  private const INACTIVITY_THRESHOLD_MONTHS = 6;
  private const LOCK_TIMEOUT = 300;
  protected $signature = 'school:update-active-status';
  protected $description = 'Update school active status based on recent activity';

  public function handle(): int
  {
    $lockKey = 'school_active_status_update_lock';
    if (!Cache::add($lockKey, true, self::LOCK_TIMEOUT)) {
      $this->error('Another instance of this command is already running.');
      return 1;
    }

    try {
      DB::beginTransaction();

      $currentDate = now();
      $inactivityThreshold = $currentDate->copy()->subMonths(self::INACTIVITY_THRESHOLD_MONTHS);

      $activeSchoolIds = DB::table('schools as s')
        ->select('s.id')
        ->where(function ($query) use ($inactivityThreshold, $currentDate) {
          $query->whereExists(function ($q) use ($inactivityThreshold) {
            $q->select(DB::raw(1))
              ->from('fees')
              ->whereColumn('fees.school_id', 's.id')
              ->where('fees.payment_date', '>=', $inactivityThreshold);
          })
            ->orWhereExists(function ($q) use ($currentDate) {
              $q->select(DB::raw(1))
                ->from('terms')
                ->whereColumn('terms.school_id', 's.id')
                ->where('terms.end_date', '>=', $currentDate);
            });
        })
        ->pluck('id');

      $updatedActive = DB::table('schools')
        ->whereIn('id', $activeSchoolIds)
        ->update(['is_active' => true]);

      $updatedInactive = DB::table('schools')
        ->whereNotIn('id', $activeSchoolIds)
        ->update(['is_active' => false]);

      DB::commit();

      Log::info('School active status update completed', [
        'active_schools' => count($activeSchoolIds),
        'updated_to_active' => $updatedActive,
        'updated_to_inactive' => $updatedInactive,
        'threshold_date' => $inactivityThreshold->toDateString()
      ]);

      $this->info("Update completed: {$updatedActive} schools marked active, {$updatedInactive} marked inactive");
      return 0;

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Failed to update school active status', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      $this->error('Error updating school status: ' . $e->getMessage());
      return 1;
    } finally {
      Cache::forget($lockKey);
    }
  }
}
