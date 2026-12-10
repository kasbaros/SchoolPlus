<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Gives each school a starting set of the usual departments for its type
 * (schools.type: nursery-primary, primary, secondary, pre-primary).
 *
 * Only adds: a department is skipped when the school already has one with
 * the same name (case and "&"/"and" ignored), a known alias of it (e.g.
 * "Maths" for Mathematics) or the same code. Nothing is renamed or deleted.
 * Schools of a type with no list (e.g. tertiary) are left alone.
 *
 *   php artisan departments:seed-defaults --dry-run            all schools, show only
 *   php artisan departments:seed-defaults --school=72 --dry-run
 *   php artisan departments:seed-defaults --school=72          write
 *   php artisan db:seed --class=DefaultDepartmentsSeeder       all schools, write
 */
class DefaultDepartmentsSeeder extends Seeder
{
  /** name => [code, description, aliases] */
  private const D = [
    'Mathematics' => ['MATH', 'Mathematics at every level.', ['math', 'maths']],
    'Sciences' => ['SCI', 'Biology, Chemistry, Physics and General Science.', ['science', 'natural sciences']],
    'Science' => ['SCI', 'Integrated Science.', ['sciences']],
    'Languages' => ['LANG', 'English, Literature, Kiswahili, local and foreign languages.', ['language', 'english', 'english language']],
    'Humanities' => ['HUM', 'History, Geography and Political Education.', ['social sciences']],
    'Social Studies' => ['SST', 'Social Studies (SST).', ['sst', 'humanities']],
    'Religious Studies' => ['REL', 'CRE and IRE.', ['religious education', 'divinity', 'cre', 'ire']],
    'Religious Education' => ['RE', 'CRE and IRE.', ['religious studies', 'cre', 'ire']],
    'Business Studies' => ['BUS', 'Entrepreneurship, Economics and Commerce.', ['business', 'entrepreneurship', 'commerce']],
    'ICT & Computing' => ['ICT', 'ICT and Computer Studies.', ['ict', 'computer studies', 'computer']],
    'Agriculture' => ['AGRI', 'Agriculture and practical farming.', []],
    'Physical Education' => ['PE', 'PE, games and sports.', ['pe', 'games and sports', 'sports']],
    'Arts & Design' => ['ARTS', 'Art & Design, Technical Drawing and crafts.', ['fine art', 'art', 'art and design']],
    'Creative Arts' => ['CA', 'Music, Art and Craft (CAPE).', ['cape', 'music', 'art and craft']],
    'Lower Primary' => ['LP', 'P1 to P3, thematic curriculum.', ['lower section', 'infant section']],
    'Nursery' => ['NUR', 'Baby, Middle and Top class.', ['nursery section', 'early childhood', 'ecd']],
  ];

  /** schools.type => department names, in the order they are created */
  public const BY_TYPE = [
    'secondary' => [
      'Mathematics', 'Sciences', 'Languages', 'Humanities', 'Religious Studies',
      'Business Studies', 'ICT & Computing', 'Agriculture', 'Physical Education', 'Arts & Design',
    ],
    'primary' => [
      'Mathematics', 'Science', 'Languages', 'Social Studies', 'Religious Education',
      'Physical Education', 'Creative Arts', 'Lower Primary',
    ],
    'nursery-primary' => [
      'Nursery', 'Lower Primary', 'Mathematics', 'Science', 'Languages', 'Social Studies',
      'Religious Education', 'Physical Education', 'Creative Arts',
    ],
    'pre-primary' => ['Nursery'],
  ];

  public function run(): void
  {
    foreach (School::withoutGlobalScopes()->orderBy('id')->get() as $school) {
      $added = $this->apply($school);
      if ($added && $this->command) {
        $this->command->info("{$school->name}: added " . implode(', ', $added));
      }
    }
  }

  /**
   * The departments this school would gain, as [name, code, description] rows.
   * Empty when its type has no list or it already has them all.
   */
  public function plan(School $school): array
  {
    $names = self::BY_TYPE[strtolower(trim((string) $school->type))] ?? [];
    if (!$names) {
      return [];
    }

    $existing = Department::withoutGlobalScopes()->where('school_id', $school->id)->get(['name', 'code']);
    $haveNames = $existing->pluck('name')->map(fn ($n) => self::norm($n))->all();
    $haveCodes = $existing->pluck('code')->filter()->map(fn ($c) => strtoupper(trim($c)))->all();

    $rows = [];
    foreach ($names as $name) {
      [$code, $description, $aliases] = self::D[$name];
      $keys = array_map([self::class, 'norm'], array_merge([$name], $aliases));
      if (array_intersect($keys, $haveNames) || in_array($code, $haveCodes, true)) {
        continue;
      }
      $rows[] = ['name' => $name, 'code' => $code, 'description' => $description];
      // so a later entry in the same list can't duplicate this one
      $haveNames[] = self::norm($name);
      $haveCodes[] = $code;
    }

    return $rows;
  }

  /** Creates the planned departments; returns the names added. */
  public function apply(School $school): array
  {
    $rows = $this->plan($school);
    if (!$rows) {
      return [];
    }

    DB::transaction(function () use ($school, $rows) {
      foreach ($rows as $row) {
        Department::withoutGlobalScopes()->create($row + [
          'school_id' => $school->id,
          'head_of_department_id' => null,
          'is_active' => true,
        ]);
      }
    });

    return array_column($rows, 'name');
  }

  private static function norm(?string $name): string
  {
    $n = strtolower(trim((string) $name));
    $n = str_replace('&', ' and ', $n);
    return preg_replace('/\s+/', ' ', trim($n));
  }
}
