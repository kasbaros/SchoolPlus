<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Notifications\StudentCodeMigrationNotification;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateStudentCodes extends Command
{
  protected $signature = 'students:migrate-codes
        {--school= : The ID of the school to migrate codes for}
        {--dry-run : Run without making changes}';

  protected $description = 'Migrate 4-digit student codes to 5-digit format';

  public function handle(): int
  {
    $this->info('Starting student code migration...');

    $schoolId = $this->option('school');
    if ($schoolId) {
      $school = School::find($schoolId);
      if (!$school) {
        $this->error("School with ID {$schoolId} not found.");
        return 1;
      }
      $this->info("Processing for school: {$school->name}");
    }

    $recordsToProcess = DB::table('students')
      ->select(['id', 'student_code', 'school_id'])
      ->whereRaw("student_code REGEXP '^[A-Za-z]+[0-9]{4}$'")
      ->whereRaw("student_code NOT REGEXP '^[A-Za-z]+[0-9]{5}$'")
      ->when($schoolId, function ($query) use ($schoolId) {
        return $query->where('school_id', $schoolId);
      })
      ->get();

    $totalRecords = $recordsToProcess->count();

    if ($totalRecords === 0) {
      $this->info('No records found that need migration.');
      return 0;
    }

    $this->info("Found {$totalRecords} records to migrate.");

    if ($this->option('dry-run')) {
      $this->warn('DRY RUN MODE - No changes will be made');
    } elseif (!$this->confirm('Do you wish to continue with the migration?')) {
      $this->info('Migration cancelled.');
      return 0;
    }

    $bar = $this->output->createProgressBar($totalRecords);
    $bar->start();

    $migrated = 0;
    $failed = 0;
    $errors = [];
    $unprocessed = [];

    $recordsToProcess->chunk(100)->each(function ($chunk) use (&$migrated, &$failed, &$errors, &$unprocessed, &$bar) {
      foreach ($chunk as $record) {
        try {
          if (!preg_match('/^([A-Za-z]+)(\d{4})$/', $record->student_code, $matches)) {
            $unprocessed[] = [
              'id' => $record->id,
              'code' => $record->student_code,
              'school_id' => $record->school_id,
              'reason' => 'Invalid code format'
            ];
            continue;
          }

          $prefix = $matches[1];
          $number = $matches[2];
          $newCode = $prefix . sprintf('%05d', intval($number));

          $duplicateExists = DB::table('students')
            ->where('student_code', $newCode)
            ->where('id', '!=', $record->id)
            ->exists();

          if ($duplicateExists) {
            $unprocessed[] = [
              'id' => $record->id,
              'code' => $record->student_code,
              'school_id' => $record->school_id,
              'reason' => 'Duplicate new code'
            ];
            continue;
          }

          if (!$this->option('dry-run')) {
            DB::table('students')
              ->where('id', $record->id)
              ->update(['student_code' => $newCode]);

            $student = Student::find($record->id);

            $administrators = User::role('admin')
              ->where('school_id', $student->school_id)
              ->get();

            foreach ($administrators as $admin) {
              $admin->notify(new StudentCodeMigrationNotification(
                $record->student_code,
                $newCode,
                $student->full_name,
                $student->school->name
              ));
            }
          }

          $migrated++;
        } catch (Exception $e) {
          $failed++;
          $errors[] = [
            'id' => $record->id,
            'code' => $record->student_code,
            'school_id' => $record->school_id,
            'error' => $e->getMessage()
          ];
        }

        $bar->advance();
      }
    });

    $bar->finish();
    $this->newLine(2);

    $this->info('Migration Summary:');
    $this->table(
      ['Metric', 'Count'],
      [
        ['Total Records', $totalRecords],
        ['Successfully Migrated', $migrated],
        ['Failed', $failed],
        ['School ID', $schoolId ?? 'All Schools'],
      ]
    );

    if (!empty($errors)) {
      $this->error('Errors encountered:');
      $this->table(
        ['ID', 'Code', 'School ID', 'Error'],
        collect($errors)->map(fn($error) => [
          $error['id'],
          $error['code'],
          $error['school_id'],
          $error['error'],
        ])->toArray()
      );
    }

    if (!empty($unprocessed)) {
      $this->warn('Unprocessed Records:');
      $this->table(
        ['ID', 'Code', 'School ID', 'Reason'],
        collect($unprocessed)->map(fn($record) => [
          $record['id'],
          $record['code'],
          $record['school_id'],
          $record['reason'],
        ])->toArray()
      );
    }


    if ($this->option('dry-run')) {
      $this->warn('This was a dry run - no changes were made to the database');
    }

    return 0;
  }
}
