<?php

namespace App\Console\Commands;

use App\Mail\SetupAssistantExpirationWarningMail;
use App\Models\School;
use App\Models\SetupProgress;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckSetupAssistants extends Command
{


  protected $signature = 'setup:check-assistants {--force : Force deactivation of setup assistants that meet deactivation criteria}';



  protected $description = 'Check setup assistants and deactivate expired or completed ones';



  public function handle()
  {
    $this->info('Checking setup assistants...');


    $lock = Cache::lock('setup:check-assistants', 10);

    if (!$lock->get()) {
      $this->error('Another instance of the command is running. Aborting.');
      return 1;
    }

    try {
      $setupProgresses = SetupProgress::whereNull('completed_at')
        ->with(['school', 'setupAssistant'])
        ->get();

      if ($setupProgresses->isEmpty()) {
        $this->info('No active setup assistants found.');
        return 0;
      }

      $this->info('Found ' . $setupProgresses->count() . ' active setup assistants.');

      $force = $this->option('force');
      $deactivatedCount = 0;
      $reportData = [];

      foreach ($setupProgresses as $progress) {
        $school = $progress->school;
        $assistant = $progress->setupAssistant;

        if (!$school || !$assistant) {
          $this->warn("Invalid setup progress record ID: {$progress->id} - missing school or assistant");
          $reportData[] = [
            'School' => 'N/A',
            'Assistant ID' => $progress->setup_assistant_id ?? 'N/A',
            'Status' => 'Invalid',
            'Reasons' => 'Missing school or assistant',
            'Progress' => '0%',
          ];
          continue;
        }

        $this->info("Checking setup assistant for school: {$school->name} ({$school->id})");

        if (!$progress->hasExpired() && $progress->expires_at->diffInDays(Carbon::now()) <= 2) {
          $this->warn("Setup assistant for {$school->name} is nearing expiration ({$progress->remaining_time}).");
          $this->sendExpirationWarning($school, $assistant, $progress);
        }

        $shouldDeactivate = SetupAssistantManager::isSetupComplete($school);
        $reasons = [];

        if ($shouldDeactivate) {
          if ($progress->allTasksComplete()) {
            $reasons[] = 'All tasks completed';
          }
          if ($progress->hasExpired()) {
            $reasons[] = 'Account expired';
          }
          if ($progress->isInactiveFor(3)) {
            $reasons[] = 'Inactive for 3+ days';
          }

          $reasonText = implode(', ', $reasons);
          $this->warn("Setup assistant for {$school->name} should be deactivated: {$reasonText}");

          if ($force) {
            $this->info("Deactivating setup assistant for {$school->name}...");
            DB::transaction(function () use ($school, &$deactivatedCount) {
              if (SetupAssistantManager::deactivateSetupAssistant($school)) {
                $this->info("Successfully deactivated setup assistant for {$school->name}");
                $deactivatedCount++;
              } else {
                $this->error("Failed to deactivate setup assistant for {$school->name}");
              }
            });
          }

          $reportData[] = [
            'School' => $school->name,
            'Assistant ID' => $assistant->id,
            'Status' => $force ? 'Deactivated' : 'Pending Deactivation',
            'Reasons' => $reasonText,
            'Progress' => "{$progress->completion_percentage}%",
          ];
        } else {
          $tasks = [];
          if (!$progress->students_uploaded) $tasks[] = 'Students upload';
          if (!$progress->classes_created) $tasks[] = 'Classes creation';
          if (!$progress->terms_setup) $tasks[] = 'Terms setup';
          if (!$progress->fees_structure_setup) $tasks[] = 'Fees structure setup';

          $this->info("Setup assistant for {$school->name} is still active and needed. Progress: {$progress->completion_percentage}%.");
          $this->info("Pending tasks: " . (empty($tasks) ? 'None' : implode(', ', $tasks)));
          $this->info("Time remaining: {$progress->remaining_time}");

          $reportData[] = [
            'School' => $school->name,
            'Assistant ID' => $assistant->id,
            'Status' => 'Active',
            'Reasons' => 'Setup incomplete',
            'Progress' => "{$progress->completion_percentage}%",
          ];
        }
      }

      if (!empty($reportData)) {
        $this->table(
          ['School', 'Assistant ID', 'Status', 'Reasons', 'Progress'],
          $reportData
        );
      }

      if ($force) {
        $this->info("Deactivated {$deactivatedCount} setup assistants.");
      } else {
        $this->info("Run with --force to deactivate the identified setup assistants.");
      }

      return 0;
    } finally {
      $lock->release();
    }
  }



  private function sendExpirationWarning(School $school, User $assistant, SetupProgress $progress): void
  {
    try {
      $admin = User::where('school_id', $school->id)
        ->whereHas('roles', function ($query) {
          $query->where('name', 'admin');
        })
        ->first();

      if ($admin) {
        Mail::to($admin->email)->send(
          new SetupAssistantExpirationWarningMail($school, $assistant, $progress->expires_at)
        );
        $this->info("Sent expiration warning to admin for {$school->name}.");
      } else {
        $this->warn("No admin found for {$school->name}. Could not send expiration warning.");
      }
    } catch (Exception $e) {
      Log::error('Failed to send expiration warning', [
        'school_id' => $school->id,
        'error' => $e->getMessage(),
      ]);
      $this->error("Failed to send expiration warning for {$school->name}.");
    }
  }
}
