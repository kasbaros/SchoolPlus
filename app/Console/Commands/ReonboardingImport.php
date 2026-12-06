<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\User;
use App\Services\term\ReonboardingImportService;
use Illuminate\Console\Command;

class ReonboardingImport extends Command
{
  protected $signature = 'school:reonboard-import
    {school : School ID}
    {file : The class list the school filled in (.xlsx)}
    {--apply : Make the changes; without it only the preview is shown}
    {--by= : User ID recorded as making the changes (default: the school\'s admin)}';

  protected $description = 'Preview or apply the class list a returning school sent back';

  public function handle(ReonboardingImportService $import): int
  {
    $school = School::find($this->argument('school'));
    if (!$school) {
      $this->error('School not found.');
      return self::FAILURE;
    }

    $plan = $import->read($school, $this->argument('file'));

    $this->line("<options=bold>{$school->name}</>");
    if ($plan['resume_term']) {
      $this->line('Comes back in ' . $plan['resume_term']->type . ' ' . $plan['resume_term']->academic_year
        . ($plan['fee_source'] ? "; fees from {$plan['fee_source']}" : ''));
    }
    $this->table(['', 'Students'], [
      ['Staying', count($plan['staying'])],
      ['Leaving (left or completed)', count($plan['leaving'])],
      ['New', count($plan['new'])],
      ['Not on the list', count($plan['missing'])],
    ]);
    $this->line('Opening balances (Balance now, including the term\'s fees): owed ' . number_format($plan['totals']['owed'])
      . ' (' . number_format($plan['totals']['carried']) . ' carried from before)'
      . ', credit ' . number_format($plan['totals']['credit']));

    if ($plan['moves']) {
      $rows = [];
      foreach ($plan['moves'] as $from => $tos) {
        foreach ($tos as $to => $n) {
          $rows[] = [$from, $to, $n];
        }
      }
      $this->table(['From', 'To', 'Students'], $rows);
    }

    foreach ($plan['warnings'] as $w) {
      $this->warn("Warning: {$w}");
    }
    if ($plan['errors']) {
      foreach (array_slice($plan['errors'], 0, 50) as $e) {
        $this->error($e);
      }
      if (count($plan['errors']) > 50) {
        $this->error('… and ' . (count($plan['errors']) - 50) . ' more.');
      }
      $this->line('Nothing was changed. Fix the file and run again.');
      return self::FAILURE;
    }

    if (!$this->option('apply')) {
      $this->info('Preview only. Run again with --apply to make these changes.');
      return self::SUCCESS;
    }

    $by = $this->option('by')
      ? User::find($this->option('by'))
      : User::where('school_id', $school->id)->where('role', 'admin')->orderBy('id')->first();
    if (!$by) {
      $this->error('No user to record the changes against. Pass --by=<user id>.');
      return self::FAILURE;
    }
    auth()->setUser($by);

    $result = $import->apply($plan, $by);
    $this->info("Done: {$result['moved']} moved, {$result['deactivated']} deactivated, {$result['added']} added, "
      . "{$result['billed']} billed for {$result['term']->type} {$result['term']->academic_year} "
      . "(fee structures: {$result['fee_copy']['status']}).");

    return self::SUCCESS;
  }
}
