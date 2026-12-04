<?php

namespace App\Console\Commands;

use App\Jobs\RefreshStudentFeesJob;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Console\Command;
use Symfony\Component\Console\Command\Command as CommandAlias;

class RefreshFeesData extends Command
{
  /**
   * The name and signature of the console command.
   *
   * @var string
   */
  protected $signature = 'fees:refresh-data';

  /**
   * The console command description.
   *
   * @var string
   */
  protected $description = 'Dispatch jobs to refresh the fees table data for all active students in the current term.';

  /**
   * Execute the console command.
   */
  public function handle(): int
  {
    $this->info('Starting to dispatch fees refresh jobs for all schools...');

    // Assuming a multi-school setup, we iterate through each school.
    // If it's a single-school app, this loop will simply run once.
    $schools = School::where('is_active', 1)->get();

    foreach ($schools as $school) {
      $currentTerm = Term::where('school_id', $school->id)->where('is_current', 1)->first();

      if (!$currentTerm) {
        $this->warn("School '{$school->name}' (ID: {$school->id}) has no current term. Skipping.");
        continue;
      }

      $this->line("Processing School: {$school->name} | Current Term: {$currentTerm->type} {$currentTerm->academic_year}");

      $query = Student::where('school_id', $school->id)->where('deactivated', 0);

      $studentCount = $query->count();
      if ($studentCount === 0) {
        $this->line("No active students found for this school. Moving to the next.");
        continue;
      }

      $chunkSize = 500; // Process 1000 students per job.
      $progressBar = $this->output->createProgressBar($studentCount);

      $query->select('id')->chunk($chunkSize, function ($students) use ($currentTerm, $progressBar) {
        $studentIds = $students->pluck('id')->toArray();
        RefreshStudentFeesJob::dispatch($studentIds, $currentTerm->id);
        $progressBar->advance(count($studentIds));
      });

      $progressBar->finish();
      $this->info("\nDispatched all jobs for school '{$school->name}'.");
    }

    $this->info('Successfully dispatched all fees refresh jobs.');
    return CommandAlias::SUCCESS;
  }
}
