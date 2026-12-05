<?php

namespace App\Console\Commands;

use App\Exports\ReonboardingRosterExport;
use App\Models\School;
use App\Services\term\ReonboardingRosterService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ReonboardingRoster extends Command
{
  protected $signature = 'school:reonboard-roster {school : School ID} {--path= : Where to save the workbook}';

  protected $description = 'Write the class list a returning school confirms before it is re-onboarded';

  public function handle(ReonboardingRosterService $roster): int
  {
    $school = School::find($this->argument('school'));
    if (!$school) {
      $this->error('School not found.');
      return self::FAILURE;
    }

    $data = $roster->build($school);
    if (!$data['check']) {
      $this->warn("{$school->name} does not need re-onboarding; writing the list anyway.");
    }

    $path = $this->option('path')
      ?: storage_path('app/reonboarding/' . Str::slug($school->name) . '-class-list-' . now()->format('Ymd') . '.xlsx');
    (new ReonboardingRosterExport($data))->save($path);

    $rows = collect($data['rows']);
    $this->table(['Suggestion', 'Students'], $rows->groupBy(fn ($r) => $r['suggested_status'] ?? 'Needs a decision')
      ->map(fn ($g, $k) => [$k, $g->count()])->values()->all());
    $this->info("Saved {$path}");

    return self::SUCCESS;
  }
}
