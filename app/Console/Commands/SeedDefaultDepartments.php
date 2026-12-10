<?php

namespace App\Console\Commands;

use App\Models\School;
use Database\Seeders\DefaultDepartmentsSeeder;
use Illuminate\Console\Command;

/**
 * Adds the usual departments for each school's type; see DefaultDepartmentsSeeder.
 * Only adds what is missing, never renames or deletes.
 */
class SeedDefaultDepartments extends Command
{
  protected $signature = 'departments:seed-defaults
    {--school=* : School id(s); all schools when left out}
    {--dry-run : Show what would be added without writing}';

  protected $description = 'Give schools the usual departments for their type (adds only what is missing)';

  public function handle(DefaultDepartmentsSeeder $seeder): int
  {
    $ids = array_filter(array_map('intval', (array) $this->option('school')));
    $dry = (bool) $this->option('dry-run');

    $schools = School::withoutGlobalScopes()
      ->when($ids, fn ($q) => $q->whereIn('id', $ids))
      ->orderBy('id')
      ->get();

    if ($ids && $schools->count() !== count($ids)) {
      $missing = array_diff($ids, $schools->pluck('id')->all());
      $this->error('No school with id ' . implode(', ', $missing));
      return self::FAILURE;
    }

    $total = 0;
    $touched = 0;
    $rows = [];
    foreach ($schools as $school) {
      $names = $dry ? array_column($seeder->plan($school), 'name') : $seeder->apply($school);
      $type = $school->type ?: '—';
      if (!$names && !isset(DefaultDepartmentsSeeder::BY_TYPE[strtolower(trim((string) $school->type))])) {
        $rows[] = [$school->id, trim($school->name), $type, 'no list for this type'];
        continue;
      }
      $rows[] = [$school->id, trim($school->name), $type, $names ? implode(', ', $names) : 'has them all'];
      $total += count($names);
      $touched += $names ? 1 : 0;
    }

    $this->table(['ID', 'School', 'Type', $dry ? 'Would add' : 'Added'], $rows);
    $this->info(($dry ? 'Dry run: would add ' : 'Added ') . "{$total} department(s) across {$touched} school(s).");

    return self::SUCCESS;
  }
}
