<?php

namespace App\Jobs;

use App\Models\User;
use Exception;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class SyncUserRolesJob implements ShouldQueue
{
  use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  protected bool $force;
  protected bool $dryRun;
  protected bool $createRoles;

  public function __construct(bool $force = false, bool $dryRun = false, bool $createRoles = false)
  {
    $this->force = $force;
    $this->dryRun = $dryRun;
    $this->createRoles = $createRoles;
  }

  public function handle(): void
  {
    Log::info('Starting user role synchronization job', [
      'force' => $this->force,
      'dry_run' => $this->dryRun,
      'create_roles' => $this->createRoles,
    ]);

    $totalUsers = User::whereNotNull('role')->count();
    if ($totalUsers === 0) {
      Log::warning('No users with roles found to synchronize.');
      return;
    }

    $successCount = 0;
    $errorCount = 0;
    $createdRoles = [];

    DB::beginTransaction();
    try {
      User::query()
        ->whereNotNull('role')
        ->chunkById(100, function ($users) use (&$successCount, &$errorCount, &$createdRoles) {
          foreach ($users as $user) {
            try {
              if (!$this->force && $user->roles->isNotEmpty()) {
                Log::info("Skipping user {$user->id}: already has roles.");
                continue;
              }

              $role = strtolower(trim($user->role));
              if (empty($role)) {
                continue;
              }

              if ($this->createRoles && !Role::where('name', $role)->exists()) {
                if (!$this->dryRun) {
                  Role::create(['name' => $role]);
                  $createdRoles[] = $role;
                  Log::info("Created role: '{$role}'");
                } else {
                  Log::info("Would create role: '{$role}' (dry run)");
                }
              }

              if (!$this->dryRun) {
                $user->syncRoles([$role]);
              }

              $successCount++;
              Log::info("Synced user {$user->id} with role '{$role}'" . ($this->dryRun ? ' (dry run)' : ''));
            } catch (Exception $e) {
              $errorCount++;
              Log::error("Failed to sync user {$user->id}: {$e->getMessage()}");
            }
          }
        }, 'id');

      if (!$this->dryRun) {
        DB::commit();
        Log::info("Synchronization completed", [
          'synced' => $successCount,
          'errors' => $errorCount,
          'roles_created' => count($createdRoles),
        ]);
      } else {
        DB::rollBack();
        Log::info("Dry run completed", [
          'simulated_synced' => $successCount,
          'errors' => $errorCount,
        ]);
      }
    } catch (Exception $e) {
      DB::rollBack();
      Log::error("Synchronization job failed", ['error' => $e->getMessage()]);
      $this->fail($e);
    }
  }
}
