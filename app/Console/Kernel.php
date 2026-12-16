<?php
//
//namespace App\Console;
//
//use App\Console\Commands\CheckSetupAssistants;
//use App\Console\Commands\MigrateStudentCodes;
//use App\Console\Commands\RunTermUpdateChain;
//use App\Console\Commands\UpdateSchoolActiveStatus;
//use Illuminate\Console\Scheduling\Schedule;
//use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
//
//class Kernel extends ConsoleKernel
//{
//  protected $commands = [
//    RunTermUpdateChain::class,
//    UpdateSchoolActiveStatus::class,
//    MigrateStudentCodes::class,
//    CheckSetupAssistants::class,
//  ];
//
//  protected function schedule(Schedule $schedule): void
//  {
//    $schedule->command('school:update-active-status')
//      ->yearlyOn(1, 1, '01:00')
//      ->withoutOverlapping()
//      ->appendOutputTo(storage_path('logs/school-status-yearly.log'));
//
//    $schedule->command('setup:check-assistants --force')
//      ->dailyAt('01:00')
//      ->withoutOverlapping()
//      ->environments(['production'])
//      ->appendOutputTo(storage_path('logs/setup-assistants.log'));
//
//    $schedule->command('term:update-chain')
//      ->everyFiveMinutes()
//      ->withoutOverlapping()
//      ->appendOutputTo(storage_path('logs/term-update-chain-monthly.log'));
//
//    $schedule->command('fees:refresh-data')
//      ->everySixHours()
//      ->withoutOverlapping()
//      ->appendOutputTo(storage_path('logs/fees-refresh-data-monthly.log'));
//
//    // Run daily audit of current term fees (detection only, no auto-fix)
//    // Results saved to storage/app/audit_results/ for manual review
//    $schedule->command('fees:audit --current-term-only --export=json')
//      ->dailyAt('02:00')
//      ->withoutOverlapping()
//      ->appendOutputTo(storage_path('logs/fees-audit-daily.log'));
//
//    // Automatically fix safe issues after audit (30 minutes later)
//    // Only fixes: incorrect balances, sequence breaks, negative balances
//    // Requires manual review for: duplicates, orphans, cross-term issues
//    $schedule->command('fees:auto-fix-from-audit --max-issues=50')
//      ->dailyAt('02:30')
//      ->withoutOverlapping()
//      ->appendOutputTo(storage_path('logs/fees-auto-fix-daily.log'));
//  }
//
//  protected function commands(): void
//  {
//    $this->load(__DIR__ . '/Commands');
//    require base_path('routes/console.php');
//  }
//}


namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
  /**
   * Define the application's command schedule.
   *
   * CRITICAL: This is the proper way to register scheduled tasks in Laravel 10.
   * The previous approach in AppServiceProvider with (new Schedule) created a local
   * object that was NOT connected to Laravel's scheduler.
   */
  protected function schedule(Schedule $schedule): void
  {
    // General ledger catch-up: posts any fee line the automatic posting missed.
    $schedule->command('gl:post-fees')->dailyAt('02:30')->withoutOverlapping()->runInBackground();

    // Duty roster: remind next week's teams (Friday) and weekend teams (Wednesday).
    $schedule->command('duty:remind', ['--rotation' => 'weekly'])->weeklyOn(5, '14:00')->withoutOverlapping()->runInBackground();
    $schedule->command('duty:remind', ['--rotation' => 'weekend'])->weeklyOn(3, '14:00')->withoutOverlapping()->runInBackground();

    // Early warning: saved balances that differ from a fresh calculation, and charges the
    // calculation ignores. Read-only; writes storage/app/reports/fees-drift-latest.json.
    $schedule->command('fees:check-drift')->dailyAt('03:00')->withoutOverlapping()->runInBackground();

    // =====================================================================
    // TERM MANAGEMENT SCHEDULER - PRIMARY (1:00 AM Daily)
    // =====================================================================
    // This handles:
    // - Syncing current term status based on dates
    // - Transitioning to next term after grace period expires
    // - Duplicating fee structures for new terms
    // - Applying fees and carrying forward balances
    // =====================================================================
    $schedule->command('school:manage-terms', [
      '--school-id' => 'all',
      '--chunk' => 100,
    ])
      ->dailyAt('01:00')
      ->withoutOverlapping(60)
      ->runInBackground()
      ->appendOutputTo(storage_path('logs/term-management.log'))
      ->onFailure(function () {
        Log::error('Scheduled term management command failed at 01:00');
      })
      ->onSuccess(function () {
        Log::info('Scheduled term management command completed successfully at 01:00');
      });

    // =====================================================================
    // TERM MANAGEMENT SCHEDULER - BACKUP (12:00 PM Daily)
    // =====================================================================
    $schedule->command('school:manage-terms', [
      '--school-id' => 'all',
      '--chunk' => 100,
    ])
      ->dailyAt('12:00')
      ->withoutOverlapping(60)
      ->runInBackground()
      ->appendOutputTo(storage_path('logs/term-management.log'));

    // =====================================================================
    // TELESCOPE PRUNING (Hourly)
    // =====================================================================
    $schedule->command('telescope:prune', ['--hours' => 48])
      ->hourly()
      ->runInBackground();

    // =====================================================================
    // HORIZON SNAPSHOT (Every 5 minutes)
    // =====================================================================
    $schedule->command('horizon:snapshot')
      ->everyFiveMinutes()
      ->runInBackground();


    // ========================================================================
    // RUN SCHOOL UPDATING COMMAND
    // ========================================================================
    // In App\Console\Kernel.php inside schedule()

    $schedule->command('school:update-active-status')
      ->dailyAt('03:00')
      ->withoutOverlapping()
      ->appendOutputTo(storage_path('logs/school-status-update.log'));

  }


  /**
   * Register the commands for the application.
   */
  protected function commands(): void
  {
    $this->load(__DIR__ . '/Commands');

    require base_path('routes/console.php');
  }
}
