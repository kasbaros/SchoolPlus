<?php
//namespace App\Console\Commands;


namespace App\Console\Commands;

use App\Models\Fees;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Services\fees\FeesCalculationService;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ReverseFeesAdjustments extends Command
{
  protected $signature = 'fees:reverse-adjustments
                            {school_id : The ID of the school}
                            {date : The date of adjustments to reverse (YYYY-MM-DD)}
                            {--dry-run : Preview changes without executing them}
                            {--backup : Create backup before execution (default: true)}
                            {--no-backup : Skip backup creation}';

  protected $description = 'Reverse fee adjustments made on a specific date for a school by deleting adjustment statements';

  protected $dryRun = false;
  protected $createBackup = true;
  protected $school;
  protected $targetDate;
  protected $affectedStudents = [];
  protected $adjustmentStatements = [];
  protected $backupPath;
  protected $feesCalculationService;

  public function __construct(FeesCalculationService $feesCalculationService)
  {
    parent::__construct();
    $this->feesCalculationService = $feesCalculationService;
  }

  public function handle()
  {
    $this->setupCommand();

    if (!$this->validateInputs()) {
      return Command::FAILURE;
    }

    $this->displayHeader();

    if (!$this->identifyAdjustments()) {
      $this->error('No adjustments found for the specified date.');
      return Command::FAILURE;
    }

    if ($this->createBackup && !$this->dryRun) {
      if (!$this->createDataBackup()) {
        $this->error('Failed to create backup. Aborting operation.');
        return Command::FAILURE;
      }
    }

    if ($this->dryRun) {
      $this->previewDeletion();
    } else {
      if ($this->confirmExecution()) {
        $this->executeDeletion();
      } else {
        $this->info('Operation cancelled by user.');
        return Command::SUCCESS;
      }
    }

    return Command::SUCCESS;
  }

  protected function setupCommand()
  {
    $this->dryRun = $this->option('dry-run');
    $this->createBackup = !$this->option('no-backup');
    $this->targetDate = Carbon::parse($this->argument('date'))->toDateString();
  }

  protected function validateInputs(): bool
  {
    $this->school = School::find($this->argument('school_id'));
    if (!$this->school) {
      $this->error("School with ID {$this->argument('school_id')} not found.");
      return false;
    }

    try {
      Carbon::parse($this->argument('date'));
    } catch (Exception $e) {
      $this->error('Invalid date format. Please use YYYY-MM-DD format.');
      return false;
    }

    if (Carbon::parse($this->targetDate)->isFuture()) {
      $this->error('Cannot reverse adjustments for future dates.');
      return false;
    }

    return true;
  }

  protected function displayHeader()
  {
    $this->info('=== Fees Adjustment Deletion Tool ===');
    $this->info("School: {$this->school->name} (ID: {$this->school->id})");
    $this->info("Target Date: {$this->targetDate}");
    $this->info("Method: DELETION (Clean removal of adjustment statements)");
    $this->info("Mode: " . ($this->dryRun ? 'DRY RUN (Preview Only)' : 'EXECUTION'));
    $this->info("Backup: " . ($this->createBackup && !$this->dryRun ? 'Enabled' : 'Disabled'));
    $this->info('==========================================');
    $this->newLine();
  }

  protected function identifyAdjustments(): bool
  {
    $this->info('🔍 Identifying adjustment statements for deletion...');

    $this->adjustmentStatements = StudentStatement::where('school_id', $this->school->id)
      ->whereDate('transaction_date', $this->targetDate)
      ->where(function ($query) {
        $query->where('reference', 'like', 'FEES_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'BULK_FEES_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'CUSTOM_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'BULK_ADJUSTMENT_%')
          ->orWhere('reference', 'like', 'EXCESS_CREATED_%')
          ->orWhere('reference', 'like', 'EXCESS_USED_%');
      })
      ->orderBy('student_id')
      ->orderBy('created_at')
      ->get();

    if ($this->adjustmentStatements->isEmpty()) {
      return false;
    }

    $this->affectedStudents = $this->adjustmentStatements->groupBy('student_id')
      ->map(function ($statements, $studentId) {
        $student = Student::find($studentId);
        return [
          'student' => $student,
          'statements' => $statements,
          'total_debit_adjustments' => $statements->where('transaction_type', 'debit')->sum('amount'),
          'total_credit_adjustments' => $statements->where('transaction_type', 'credit')->sum('amount'),
          'net_adjustment' => $statements->where('transaction_type', 'debit')->sum('amount') -
            $statements->where('transaction_type', 'credit')->sum('amount')
        ];
      });

    $this->info("✅ Found {$this->adjustmentStatements->count()} adjustment statements affecting {$this->affectedStudents->count()} students.");

    return true;
  }

  protected function createDataBackup(): bool
  {
    $this->info('💾 Creating data backup...');

    try {
      $timestamp = now()->format('Y-m-d_H-i-s');
      $this->backupPath = "backups/fees_adjustment_deletion_{$this->school->id}_{$timestamp}";

      $backupData = [
        'metadata' => [
          'school_id' => $this->school->id,
          'school_name' => $this->school->name,
          'target_date' => $this->targetDate,
          'method' => 'deletion',
          'created_at' => now()->toDateTimeString(),
          'affected_students' => $this->affectedStudents->count(),
          'statements_to_delete' => $this->adjustmentStatements->count()
        ],
        'statements_to_delete' => $this->adjustmentStatements->toArray(),
        'student_data_before' => []
      ];

      foreach ($this->affectedStudents as $studentData) {
        $student = $studentData['student'];

        $fees = Fees::where('student_id', $student->id)
          ->where('school_id', $this->school->id)
          ->get();

        $currentTerm = $this->feesCalculationService->getCurrentTerm($student->school_id);
        $termCalculation = null;
        if ($currentTerm) {
          try {
            $termCalculation = $this->feesCalculationService->calculateTermFees($student, $currentTerm);
          } catch (Exception $e) {
            Log::warning('Could not calculate term fees for backup', [
              'student_id' => $student->id,
              'error' => $e->getMessage()
            ]);
          }
        }

        $backupData['student_data_before'][$student->id] = [
          'student_name' => $student->first_name . ' ' . $student->last_name,
          'student_code' => $student->student_code,
          'fees_records' => $fees->toArray(),
          'term_calculation' => $termCalculation,
          'statements_to_delete' => $studentData['statements']->toArray()
        ];
      }

      Storage::put($this->backupPath . '/backup.json', json_encode($backupData, JSON_PRETTY_PRINT));

      $this->info("✅ Backup created at: storage/app/{$this->backupPath}/backup.json");
      return true;

    } catch (Exception $e) {
      $this->error("Failed to create backup: {$e->getMessage()}");
      Log::error('Backup creation failed', [
        'school_id' => $this->school->id,
        'target_date' => $this->targetDate,
        'error' => $e->getMessage()
      ]);
      return false;
    }
  }

  protected function previewDeletion()
  {
    $this->info('📋 PREVIEW OF DELETION (DRY RUN)');
    $this->info('================================');

    foreach ($this->affectedStudents as $studentData) {
      $student = $studentData['student'];
      $statements = $studentData['statements'];

      $this->info("Student: {$student->first_name} {$student->last_name} ({$student->student_code})");

      $currentTerm = $this->feesCalculationService->getCurrentTerm($student->school_id);
      if ($currentTerm) {
        try {
          $currentFees = $this->feesCalculationService->calculateTermFees($student, $currentTerm);
          $this->line("  Current Total Billed: " . number_format($currentFees['static_total_amount_due'], 2));
          $this->line("  Current Total Paid: " . number_format($currentFees['total_paid'], 2));
          $this->line("  Current Outstanding: " . number_format($currentFees['live_balance_due'], 2));
        } catch (Exception $e) {
          $this->warn("  Could not calculate current fees: {$e->getMessage()}");
        }
      }

      $this->line("  Statements to be deleted:");
      foreach ($statements as $statement) {
        $this->line("    - [{$statement->reference}] {$statement->transaction_date}: {$statement->transaction_type} {$statement->amount}");
        $this->line("      Description: {$statement->description}");
      }

      $balanceBeforeAdjustment = $this->getBalanceBeforeDate($student->id, $this->targetDate);
      $this->line("  Expected state after deletion:");
      $this->line("    Balance will return to: " . number_format($balanceBeforeAdjustment, 2));

      $this->newLine();
    }

    $this->info('SUMMARY:');
    $this->info("- Total statements to delete: {$this->adjustmentStatements->count()}");
    $this->info("- Students affected: {$this->affectedStudents->count()}");
    $this->info("- Method: Clean deletion (no reversal entries created)");

    $this->newLine();
    $this->warn('This is a DRY RUN. No changes have been made.');
    $this->info('To execute the deletion, run the command without the --dry-run flag.');
  }

  protected function getBalanceBeforeDate($studentId, $date)
  {
    $lastStatementBeforeDate = StudentStatement::where('student_id', $studentId)
      ->whereDate('transaction_date', '<', $date)
      ->orderBy('transaction_date', 'desc')
      ->orderBy('created_at', 'desc')
      ->first();

    return $lastStatementBeforeDate ? $lastStatementBeforeDate->balance : 0;
  }

  protected function confirmExecution(): bool
  {
    $this->warn('⚠️  WARNING: This operation will DELETE adjustment statements permanently!');
    $this->info("- {$this->adjustmentStatements->count()} statements will be permanently deleted");
    $this->info("- {$this->affectedStudents->count()} students will be affected");
    $this->info("- Fee calculations will be automatically recalculated");
    if ($this->createBackup) {
      $this->info("- A backup will be created before deletion");
    }
    $this->newLine();

    return $this->confirm('Are you sure you want to proceed with permanent deletion?');
  }

  protected function executeDeletion()
  {
    $this->info('🗑️  Executing fee adjustment deletion...');

    DB::beginTransaction();

    try {
      $deletedCount = 0;
      $errors = [];

      foreach ($this->affectedStudents as $studentData) {
        $student = $studentData['student'];
        $statements = $studentData['statements'];

        $this->info("Processing student: {$student->first_name} {$student->last_name} ({$student->student_code})");

        $balanceBeforeAdjustment = $this->getBalanceBeforeDate($student->id, $this->targetDate);
        $this->line("  Target balance after deletion: " . number_format($balanceBeforeAdjustment, 2));

        foreach ($statements as $statement) {
          try {
            $this->line("    → Deleting: [{$statement->reference}] {$statement->transaction_type} {$statement->amount}");
            $statement->delete();
            $deletedCount++;
          } catch (Exception $e) {
            $errors[] = "Error deleting statement {$statement->id} for student {$student->id}: {$e->getMessage()}";
            Log::error('Statement deletion error', [
              'statement_id' => $statement->id,
              'student_id' => $student->id,
              'error' => $e->getMessage()
            ]);
          }
        }

        $this->recalculateStatementBalances($student);

        $currentTerm = $this->feesCalculationService->getCurrentTerm($student->school_id);
        if ($currentTerm) {
          try {
            $recalculatedFees = $this->feesCalculationService->calculateTermFees($student, $currentTerm);
            $this->line("    → Fees recalculated successfully");
            $this->line("      New Total Billed: " . number_format($recalculatedFees['static_total_amount_due'], 2));
            $this->line("      New Total Paid: " . number_format($recalculatedFees['total_paid'], 2));
            $this->line("      New Outstanding: " . number_format($recalculatedFees['live_balance_due'], 2));
          } catch (Exception $e) {
            $errors[] = "Error recalculating fees for student {$student->id}: {$e->getMessage()}";
            Log::error('Fees recalculation error', [
              'student_id' => $student->id,
              'error' => $e->getMessage()
            ]);
          }
        }
      }

      if (!empty($errors)) {
        $this->warn('Some errors occurred during deletion:');
        foreach ($errors as $error) {
          $this->error($error);
        }
      }

      DB::commit();

      $this->clearRelevantCaches();

      $this->info("✅ Deletion completed successfully!");
      $this->info("- {$deletedCount} adjustment statements permanently deleted");
      $this->info("- All affected student fees automatically recalculated");
      $this->info("- System restored to pre-adjustment state");

      if ($this->createBackup) {
        $this->info("- Backup available at: storage/app/{$this->backupPath}/backup.json");
      }

    } catch (Exception $e) {
      DB::rollBack();

      $this->error("❌ Deletion failed: {$e->getMessage()}");
      Log::error('Fee adjustment deletion failed', [
        'school_id' => $this->school->id,
        'target_date' => $this->targetDate,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);

      if ($this->createBackup && $this->backupPath) {
        $this->info("Backup is still available at: storage/app/{$this->backupPath}/backup.json");
      }

      throw $e;
    }
  }

  protected function recalculateStatementBalances($student)
  {
    $this->line("    → Recalculating statement balances with correct business logic...");

    $statements = StudentStatement::where('student_id', $student->id)
      ->orderBy('transaction_date', 'asc')
      ->orderBy('created_at', 'asc')
      ->get();

    foreach ($statements as $statement) {

      if (str_contains($statement->reference, 'TERM_FEES_')) {
        $statement->balance = $statement->amount;
        $this->line("      → TERM_FEES (record-keeping): Balance = " . number_format($statement->amount, 2));

      } elseif (str_contains($statement->reference, 'TERM_TRANSITION_')) {
        $cumulativeBalance = 0;

        foreach ($statements as $prev) {
          if ($prev->id === $statement->id) {
            break;
          }

          if (!str_contains($prev->reference, 'TERM_TRANSITION_')) {
            if ($prev->transaction_type === 'debit') {
              $cumulativeBalance += $prev->amount;
            } else {
              $cumulativeBalance -= $prev->amount;
            }
          }
        }

        $statement->balance = $cumulativeBalance;

        $this->line("      → TERM_TRANSITION (descriptive): Balance = " . number_format($cumulativeBalance, 2));

      } else {
        $runningBalance = 0;

        foreach ($statements as $prev) {
          if ($prev->id === $statement->id) {
            if ($statement->transaction_type === 'debit') {
              $runningBalance += $statement->amount;
            } else {
              $runningBalance -= $statement->amount;
            }
            break;
          }

          if ($prev->transaction_type === 'debit') {
            $runningBalance += $prev->amount;
          } else {
            $runningBalance -= $prev->amount;
          }
        }

        $statement->balance = max($runningBalance, 0);
        $this->line("      → {$statement->reference}: Balance = " . number_format($runningBalance, 2));
      }

      $statement->save();
    }
  }

  protected function clearRelevantCaches()
  {
    $this->info("🔄 Clearing fee-related caches...");

    $cacheKeys = [
      "current_term_{$this->school->id}",
      "adjustment_options_{$this->school->id}",
      "classes_dropdown_{$this->school->id}"
    ];

    foreach ($cacheKeys as $key) {
      Cache::forget($key);
    }

    Log::info('Cache cleared after fee adjustment deletion', [
      'school_id' => $this->school->id,
      'cleared_keys' => $cacheKeys
    ]);
  }



  protected function isBalanceAffectingStatement($statement): bool
  {
    if (str_contains($statement->reference, 'TERM_TRANSITION_')) {
      return false;
    }

    if (str_contains($statement->reference, 'EXCESS_APPLICATION_')) {
      return false;
    }

    return true;
  }
}
