<?php

namespace App\Console\Commands;

use App\Mail\SetupAssistantCreatedMail;
use App\Models\Classes;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\SetupProgress;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SetupAssistantManager
{



  public static function createSetupAssistant(School $school, int $expirationDays = 14): User
  {
    $username = 'setup_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $school->prefix)) . '_' . Str::random(5);
    $email = $username . '@setup.schoolsystem.local';
    $password = Str::random(12);
    $now = Carbon::now();
    $expiresAt = $now->addDays($expirationDays);

    Log::debug('Preparing to create setup assistant', [
      'school_id' => $school->id,
      'username' => $username,
      'email' => $email,
      'expires_at' => $expiresAt,
    ]);

    DB::beginTransaction();
    try {
      $setupAssistant = User::create([
        'name' => 'Setup Assistant',
        'email' => $email,
        'username' => $username,
        'password' => Hash::make($password),
        'school_id' => $school->id,
        'email_verified_at' => $now,
        'expires_at' => $expiresAt,
        'created_at' => $now,
        'updated_at' => $now,
      ]);

      Log::debug('Setup assistant user created', [
        'user_id' => $setupAssistant->id,
        'email_verified_at' => $setupAssistant->email_verified_at,
      ]);

      $setupAssistant->assignRole('setup_assistant');

      $setupProgress = SetupProgress::create([
        'school_id' => $school->id,
        'setup_assistant_id' => $setupAssistant->id,
        'students_uploaded' => false,
        'classes_created' => false,
        'terms_setup' => false,
        'fees_structure_setup' => false,
        'last_activity' => $now,
        'expires_at' => $expiresAt,
        'created_at' => $now,
        'updated_at' => $now,
      ]);

      DB::commit();

      Log::info('Setup assistant created', [
        'school_id' => $school->id,
        'setup_assistant_id' => $setupAssistant->id,
        'username' => $username,
        'email' => $email,
        'expires_at' => $expiresAt,
      ]);

      self::sendSetupAssistantCredentials($school, $setupAssistant, $username, $password, $setupProgress->expires_at);

      return $setupAssistant;
    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Failed to create setup assistant', [
        'school_id' => $school->id,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);
      throw $e;
    }
  }




  private static function sendSetupAssistantCredentials(
    School $school,
    User   $setupAssistant,
    string $username,
    string $password,
    Carbon $expiresAt
  ): void
  {

    $notificationEmail = config('setup_assistant.notification_email', 'imuganzi@fltug.com');

    if ($notificationEmail) {
      Mail::to($notificationEmail)->send(
        new SetupAssistantCreatedMail(
          $school,
          $setupAssistant,
          $username,
          $password,
          $expiresAt->toFormattedDateString()
        )
      );
    } else {
      Log::warning('No notification email configured for setup assistant credentials', [
        'school_id' => $school->id,
        'setup_assistant_id' => $setupAssistant->id,
      ]);
    }

  }




  public static function markTaskComplete(School $school, string $task): bool
  {
    $setupProgress = SetupProgress::where('school_id', $school->id)
      ->latest()
      ->first();

    if (!$setupProgress) {
      return false;
    }

    $taskMapping = [
      'students' => 'students_uploaded',
      'classes' => 'classes_created',
      'terms' => 'terms_setup',
      'fees' => 'fees_structure_setup',
    ];

    if (!isset($taskMapping[$task])) {
      return false;
    }

    try {
      $setupProgress->update([
        $taskMapping[$task] => true,
        'last_activity' => Carbon::now(),
      ]);

      if (self::isSetupComplete($school)) {
        self::deactivateSetupAssistant($school);
      }

      return true;
    } catch (Exception $e) {
      Log::error('Failed to update setup progress', [
        'school_id' => $school->id,
        'task' => $task,
        'error' => $e->getMessage(),
      ]);
      return false;
    }
  }



  public static function isSetupComplete(School $school): bool
  {
    $setupProgress = SetupProgress::where('school_id', $school->id)
      ->latest()
      ->first();

    if (!$setupProgress) {
      return false;
    }

    $studentCount = Student::where('school_id', $school->id)->count();
    $classCount = Classes::where('school_id', $school->id)->count();
    $termCount = Term::where('school_id', $school->id)->count();
    $feesCount = FeesStructure::where('school_id', $school->id)->count();

    $thresholds = config('setup_assistant.thresholds');

    $setupProgress->update([
      'students_uploaded' => $studentCount >= $thresholds['students'],
      'classes_created' => $classCount >= $thresholds['classes'],
      'terms_setup' => $termCount >= $thresholds['terms'],
      'fees_structure_setup' => $feesCount >= $thresholds['fees'],
      'last_activity' => Carbon::now(),
    ]);

    $allTasksComplete =
      $setupProgress->students_uploaded &&
      $setupProgress->classes_created &&
      $setupProgress->terms_setup &&
      $setupProgress->fees_structure_setup;

    $hasExpired = $setupProgress->expires_at->isPast();
    $inactiveFor3Days = $setupProgress->last_activity->addDays(3)->isPast();

    return $allTasksComplete || $hasExpired || $inactiveFor3Days;
  }



  public static function deactivateSetupAssistant(School $school): bool
  {
    try {
      return DB::transaction(function () use ($school) {
        $setupProgress = SetupProgress::where('school_id', $school->id)
          ->whereNull('completed_at')
          ->first();

        if (!$setupProgress) {
          return false;
        }

        User::where('id', $setupProgress->setup_assistant_id)
          ->update([
            'status' => 'inactive',
            'deactivated_at' => now()
          ]);

        $setupProgress->update([
          'completed_at' => now(),
          'completion_method' => self::determineCompletionMethod($setupProgress)
        ]);

        Log::info('Setup assistant deactivated', [
          'school_id' => $school->id,
          'setup_assistant_id' => $setupProgress->setup_assistant_id,
          'completion_method' => $setupProgress->completion_method
        ]);

        return true;
      });
    } catch (Exception $e) {
      Log::error('Failed to deactivate setup assistant', [
        'school_id' => $school->id,
        'error' => $e->getMessage()
      ]);
      return false;
    }
  }



  private static function determineCompletionMethod(SetupProgress $setupProgress): string
  {
    $allTasksComplete =
      $setupProgress->students_uploaded &&
      $setupProgress->classes_created &&
      $setupProgress->terms_setup &&
      $setupProgress->fees_structure_setup;

    if ($allTasksComplete) {
      return 'completed';
    }

    if ($setupProgress->expires_at->isPast()) {
      return 'expired';
    }

    if ($setupProgress->last_activity->addDays(3)->isPast()) {
      return 'inactive';
    }

    return 'manual';
  }
}
