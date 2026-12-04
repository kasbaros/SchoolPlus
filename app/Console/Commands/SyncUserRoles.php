<?php

namespace App\Console\Commands;

use App\Models\User;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

class SyncUserRoles extends Command
{
  protected $signature = 'users:sync-roles
        {--force : Force synchronization even if roles are already assigned}
        {--dry-run : Simulate the synchronization without making changes}';

  protected $description = 'Synchronize existing users\' role column with Spatie permissions efficiently';

  public function handle(): int
  {
    $force = $this->option('force');
    $dryRun = $this->option('dry-run');

    $this->info('Starting user role synchronization...');
    Log::info('User role synchronization started', ['force' => $force, 'dry_run' => $dryRun]);

    $totalUsers = User::count();
    if ($totalUsers === 0) {
      $this->warn('No users found to synchronize.');
      return self::SUCCESS;
    }

    $progressBar = $this->output->createProgressBar($totalUsers);
    $progressBar->start();

    $successCount = 0;
    $errorCount = 0;

    DB::beginTransaction();
    try {
      User::query()
        ->whereNotNull('role')
        ->chunkById(100, function ($users) use ($force, $dryRun, &$successCount, &$errorCount, $progressBar) {
          foreach ($users as $user) {
            try {
              if (!$force && $user->roles->isNotEmpty()) {
                $this->line("Skipping user {$user->id}: already has roles.");
                continue;
              }

              $role = trim($user->role);
              if (empty($role)) {
                continue;
              }

              if (!$dryRun) {
                $user->syncRoles([$role]);
              }

              $successCount++;
              $this->line("Synced user {$user->id} with role '{$role}'" . ($dryRun ? ' (dry run)' : ''));
              Log::info("Synced user {$user->id}", ['role' => $role]);
            } catch (RoleDoesNotExist $e) {
              $errorCount++;
              $this->error("Failed to sync user {$user->id}: Role '{$role}' does not exist.");
              Log::warning("Role not found for user {$user->id}", ['role' => $role]);
            } catch (Exception $e) {
              $errorCount++;
              $this->error("Failed to sync user {$user->id}: {$e->getMessage()}");
              Log::error("Error syncing user {$user->id}", ['error' => $e->getMessage()]);
            } finally {
              $progressBar->advance();
            }
          }
        }, 'id');

      if (!$dryRun) {
        DB::commit();
        $this->info("Role synchronization completed! Synced: {$successCount}, Errors: {$errorCount}");
        Log::info('Synchronization completed', ['synced' => $successCount, 'errors' => $errorCount]);
      } else {
        DB::rollBack();
        $this->info("Dry run completed! Simulated syncing: {$successCount}, Errors: {$errorCount}");
      }
    } catch (Exception $e) {
      DB::rollBack();
      $this->error("Synchronization failed: {$e->getMessage()}");
      Log::error('Synchronization failed', ['error' => $e->getMessage()]);
      return self::FAILURE;
    } finally {
      $progressBar->finish();
      $this->newLine();
    }

    return self::SUCCESS;
  }
}
