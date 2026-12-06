<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\term\ReonboardingImportService;
use Illuminate\Console\Command;

/**
 * Fixes schools re-onboarded before 2026-12-06, when "Balance now" was read as owed before the
 * term's fees and the fees were billed on top of it a second time.
 */
class ReonboardingRepairOpening extends Command
{
  protected $signature = 'school:reonboard-repair-opening
    {school : School ID}
    {--apply : Make the changes; without it only the preview is shown}';

  protected $description = 'Re-open re-onboarding ledgers that billed the term\'s fees twice';

  public function handle(ReonboardingImportService $import): int
  {
    $school = School::find($this->argument('school'));
    if (!$school) {
      $this->error('School not found.');
      return self::FAILURE;
    }

    $apply = (bool) $this->option('apply');
    $result = $import->repairOpening($school, $apply);
    if (!$result['term']) {
      $this->info("{$school->name}: no double-billed re-onboarding openings.");
      return self::SUCCESS;
    }

    $students = collect($result['students']);
    $this->line("<options=bold>{$school->name}</>, {$result['term']->type} {$result['term']->academic_year}");
    $this->table(['Code', 'Name', 'Term fees', 'Balance now (file)', 'Balance before', 'Balance after'],
      $students->take(15)->map(fn ($s) => [$s['code'], $s['name'], number_format($s['fees']),
        number_format($s['balance_now']), number_format($s['before']), number_format($s['after'])])->all());
    if ($students->count() > 15) {
      $this->line('... and ' . ($students->count() - 15) . ' more.');
    }
    $this->line(($apply ? 'Repaired ' : 'Would repair ') . $students->count() . ' students; balances go from '
      . number_format($students->sum('before')) . ' to ' . number_format($students->sum('after'))
      . ' (' . number_format($students->sum('before') - $students->sum('after')) . ' billed twice).');
    foreach ($result['skipped'] as $why) {
      $this->warn("Skipped {$why}");
    }
    if (!$apply) {
      $this->comment('Preview only. Run again with --apply to make the changes.');
    }

    return self::SUCCESS;
  }
}
