<?php

namespace App\Services\term;

use App\Models\School;
use App\Models\Term;
use App\Models\User;
use App\Services\audit\AuditTrail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Set up the year's terms": the school picks a year, sees suggested dates
 * for every term of that year, changes what it needs and saves them in one go.
 *
 * Suggestions come from the school's own dates for the same term in an
 * earlier year, else the official calendar in config/school_calendar.php,
 * else the typical dates there. Nothing is written until the school saves,
 * and the saved terms are confirmed (the school has just looked at them).
 *
 * The usual term rules still apply: no term may start before today, no two
 * terms overlap, and each term appears once per year.
 */
class TermSetupService
{
  /** The ordered term types for this school. */
  public function sequence(School $school): array
  {
    return $school->type === 'tertiary'
      ? ['1st Semester', '2nd Semester']
      : ['1st Term', '2nd Term', '3rd Term'];
  }

  /** Years the school may set up: this year and next. */
  public function years(): array
  {
    $year = Carbon::today()->year;
    return [$year, $year + 1];
  }

  /** The year to open with: this year while a term of it can still be added, else next year. */
  public function defaultYear(School $school): int
  {
    [$thisYear, $nextYear] = $this->years();
    foreach ($this->suggest($school, $thisYear) as $row) {
      if ($row['state'] === 'ready') {
        return $thisYear;
      }
    }
    return $nextYear;
  }

  /** True when the year has at least one term the school could still add. */
  public function hasRoom(School $school, int $year): bool
  {
    return collect($this->suggest($school, $year))->contains(fn ($r) => $r['state'] === 'ready');
  }

  /**
   * One row per term of the year:
   * type, start, end (Y-m-d), source (own|official|typical|existing), source_label,
   * state (ready|exists|started), term (the existing Term or null), note.
   */
  public function suggest(School $school, int $year): array
  {
    $today = Carbon::today();
    $rows = [];

    $existing = Term::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('academic_year', (string) $year)
      ->get()
      ->keyBy('type');

    foreach ($this->sequence($school) as $type) {
      if ($term = $existing->get($type)) {
        $rows[] = [
          'type' => $type,
          'start' => $term->start_date?->toDateString(),
          'end' => $term->end_date?->toDateString(),
          'source' => 'existing',
          'source_label' => $term->is_provisional ? 'Already added, dates not confirmed' : 'Already added',
          'state' => 'exists',
          'term' => $term,
          'note' => null,
        ];
        continue;
      }

      [$start, $end, $source, $label] = $this->datesFor($school, $type, $year);

      $state = 'ready';
      $note = null;
      if ($start->lt($today)) {
        $state = 'started';
        $note = 'Would have started on ' . $start->format('j M Y') . '. New terms must start today or later.';
      }

      $rows[] = [
        'type' => $type,
        'start' => $start->toDateString(),
        'end' => $end->toDateString(),
        'source' => $source,
        'source_label' => $label,
        'state' => $state,
        'term' => null,
        'note' => $note,
      ];
    }

    return $rows;
  }

  /** @return array{0: Carbon, 1: Carbon, 2: string, 3: string} */
  private function datesFor(School $school, string $type, int $year): array
  {
    // 1. The school's own dates for this term in an earlier year.
    $past = Term::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('type', $type)
      ->whereNotNull('start_date')
      ->whereNotNull('end_date')
      ->where('academic_year', '<', (string) $year)
      ->where('academic_year', '!=', '')
      ->orderByDesc('start_date')
      ->first();

    if ($past && ($pastYear = NextYearTermsService::yearOf($past)) && $pastYear < $year) {
      $shift = $year - $pastYear;
      $start = $this->nearestWeekday(Carbon::parse($past->start_date)->addYearsNoOverflow($shift), Carbon::MONDAY);
      $end = $this->nearestWeekday(Carbon::parse($past->end_date)->addYearsNoOverflow($shift), Carbon::FRIDAY);
      if ($end->gt($start)) {
        return [$start, $end, 'own', 'Based on your ' . $type . ' ' . $pastYear . ' dates'];
      }
    }

    // 2. The official calendar for the year.
    $official = config("school_calendar.years.{$year}.{$type}");
    if (is_array($official) && count($official) === 2) {
      return [Carbon::parse($official[0]), Carbon::parse($official[1]), 'official', 'Official ' . $year . ' calendar'];
    }

    // 3. Typical dates.
    [$s, $e] = config("school_calendar.typical.{$type}", ['02-02', '05-01']);
    $start = $this->nearestWeekday(Carbon::parse("{$year}-{$s}"), Carbon::MONDAY);
    $end = $this->nearestWeekday(Carbon::parse("{$year}-{$e}"), Carbon::FRIDAY);
    return [$start, $end, 'typical', 'Typical dates, check the Ministry calendar'];
  }

  /** Move a date to the closest given weekday (at most 3 days either way). */
  private function nearestWeekday(Carbon $date, int $weekday): Carbon
  {
    $date = $date->copy()->startOfDay();
    $forward = ($weekday - $date->dayOfWeek + 7) % 7;
    return $forward <= 3 ? $date->addDays($forward) : $date->subDays(7 - $forward);
  }

  /**
   * Save the ticked terms. $rows is keyed by term type, each with
   * include (bool), start and end (Y-m-d). All or nothing.
   *
   * @return Term[] the terms created, in date order
   * @throws ValidationException
   */
  public function create(School $school, int $year, array $rows, User $by): array
  {
    if (!in_array($year, $this->years(), true)) {
      throw ValidationException::withMessages(['setup' => 'Terms can be set up for ' . implode(' or ', $this->years()) . ' only.']);
    }

    $today = Carbon::today();
    $suggested = collect($this->suggest($school, $year))->keyBy('type');
    $wanted = [];
    $errors = [];

    foreach ($this->sequence($school) as $type) {
      $row = $rows[$type] ?? null;
      if (!$row || empty($row['include'])) {
        continue;
      }

      if ($suggested[$type]['state'] === 'exists') {
        $errors["rows.{$type}"] = "{$type} {$year} is already set up.";
        continue;
      }

      $start = $this->parseDate($row['start'] ?? null);
      $end = $this->parseDate($row['end'] ?? null);
      if (!$start || !$end) {
        $errors["rows.{$type}"] = "Give {$type} a start and an end date.";
        continue;
      }
      if ($start->lt($today)) {
        $errors["rows.{$type}"] = "{$type} can't start before today.";
        continue;
      }
      if (!$end->gt($start)) {
        $errors["rows.{$type}"] = "{$type} must end after it starts.";
        continue;
      }
      if ($start->year !== $year && $end->year !== $year) {
        $errors["rows.{$type}"] = "{$type} {$year} should fall in {$year}.";
        continue;
      }

      $wanted[$type] = [$start, $end];
    }

    if (!$wanted && !$errors) {
      $errors['setup'] = 'Tick at least one term to add.';
    }

    // Terms must follow each other in order without overlapping, both among
    // the new ones and against terms already on record.
    if (!$errors) {
      $all = collect($wanted)->map(fn ($d, $type) => ['type' => $type, 'start' => $d[0], 'end' => $d[1], 'new' => true]);
      foreach ($suggested as $type => $s) {
        if ($s['state'] === 'exists' && $s['start'] && $s['end']) {
          $all[$type] = ['type' => $type, 'start' => Carbon::parse($s['start']), 'end' => Carbon::parse($s['end']), 'new' => false];
        }
      }
      $order = array_flip($this->sequence($school));
      $sorted = $all->sortBy(fn ($r) => $order[$r['type']])->values();
      for ($i = 1; $i < $sorted->count(); $i++) {
        $prev = $sorted[$i - 1];
        $cur = $sorted[$i];
        if (!$cur['start']->gt($prev['end'])) {
          $key = $cur['new'] ? $cur['type'] : $prev['type'];
          $errors["rows.{$key}"] = "{$cur['type']} must start after {$prev['type']} ends ({$prev['end']->format('j M Y')}).";
        }
      }

      $clash = Term::withoutGlobalScopes()
        ->where('school_id', $school->id)
        ->where('academic_year', '!=', (string) $year)
        ->get()
        ->first(function (Term $t) use ($wanted) {
          foreach ($wanted as [$s, $e]) {
            if ($t->start_date && $t->end_date && $t->start_date->lte($e) && $t->end_date->gte($s)) {
              return true;
            }
          }
          return false;
        });
      if ($clash) {
        $errors['setup'] = "The dates overlap {$clash->type} {$clash->academic_year} ({$clash->start_date->format('j M Y')} – {$clash->end_date->format('j M Y')}).";
      }
    }

    if ($errors) {
      throw ValidationException::withMessages($errors);
    }

    $isFirstEver = !Term::withoutGlobalScopes()->where('school_id', $school->id)->exists();

    return DB::transaction(function () use ($school, $year, $wanted, $by, $isFirstEver) {
      $created = [];
      uasort($wanted, fn ($a, $b) => $a[0] <=> $b[0]);

      foreach ($wanted as $type => [$start, $end]) {
        $term = new Term([
          'school_id' => $school->id,
          'type' => $type,
          'academic_year' => (string) $year,
          'start_date' => $start->toDateString(),
          'end_date' => $end->toDateString(),
          // Like the New term form: a school's very first term becomes current.
          'is_current' => $isFirstEver && !$created,
          'is_provisional' => false,
        ]);
        $term->save();
        $created[] = $term;
      }

      AuditTrail::record(
        'terms',
        'setup',
        'Set up ' . count($created) . ' ' . ($school->type === 'tertiary' ? 'semester(s)' : 'term(s)') . ' for ' . $year,
        null,
        [
          'year' => $year,
          'terms' => collect($created)->map(fn (Term $t) => [
            'id' => $t->id,
            'type' => $t->type,
            'start' => $t->start_date->toDateString(),
            'end' => $t->end_date->toDateString(),
          ])->all(),
        ],
        $by,
        $school->id
      );

      return $created;
    });
  }

  private function parseDate($value): ?Carbon
  {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return null;
    }
    try {
      return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
    } catch (\Throwable) {
      return null;
    }
  }
}
