<?php

namespace App\Services\promotions;

use App\Models\Classes;
use App\Models\Promotion;
use App\Models\PromotionRun;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Year-end promotion for a whole school.
 *
 * A run moves every chosen student one step: promoted to the mapped class,
 * retained in the same class, or graduated (marked alumni). Each run is stored
 * so the latest one can be undone. The school always comes from the caller's
 * session, never from the request.
 */
class PromotionService
{
  /** Runs open this many days before the 3rd term ends. */
  public const OPEN_DAYS_BEFORE_END = 14;

  public const GRADUATE = 'graduate';

  /** "graduate" lets one student finish and leave even when the class moves up (e.g. after UCE in S4). */
  public const CHOICES = ['promote', 'repeat', 'graduate', 'exclude'];

  /** National exam levels where some students finish and leave (P7 PLE, S4 UCE, S6 UACE). */
  public const EXIT_EXAMS = [10 => 'PLE', 14 => 'UCE', 16 => 'UACE'];

  /* ---------------------------------------------------------------- window */

  public function currentTerm(int $schoolId): ?Term
  {
    return Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('is_current', true)
      ->orderByDesc('end_date')
      ->first();
  }

  /**
   * Whether a run may happen now, and why not.
   *
   * @return array{open: bool, reason: ?string, term: ?Term, opens_on: ?Carbon, from_year: ?string, to_year: ?string}
   */
  public function window(int $schoolId): array
  {
    $term = $this->currentTerm($schoolId);
    $out = ['open' => false, 'reason' => null, 'term' => $term, 'opens_on' => null, 'from_year' => null, 'to_year' => null];

    if (!$term) {
      $out['reason'] = 'There is no current term. Set one on the Terms page first.';
      return $out;
    }

    $out['from_year'] = (string) $term->academic_year;
    $out['to_year'] = is_numeric($term->academic_year) ? (string) ((int) $term->academic_year + 1) : null;

    if (!$out['to_year']) {
      $out['reason'] = 'The current term has no academic year, so the next year is unknown.';
      return $out;
    }

    if (!$this->isThirdTerm($term)) {
      $out['reason'] = 'Promotion opens in 3rd term. The current term is ' . $term->type . '.';
      return $out;
    }

    $opens = Carbon::parse($term->end_date)->startOfDay()->subDays(self::OPEN_DAYS_BEFORE_END);
    $out['opens_on'] = $opens;
    if (now()->lt($opens)) {
      $out['reason'] = 'Promotion opens on ' . $opens->format('j M Y') . ', two weeks before 3rd term ends.';
      return $out;
    }

    $out['open'] = true;
    return $out;
  }

  public function isThirdTerm(Term $term): bool
  {
    $t = strtolower((string) $term->type);
    return str_contains($t, '3rd') || str_contains($t, 'third') || str_contains($t, 'term 3');
  }

  /* ------------------------------------------------------------------ plan */

  /** The school's highest level number (e.g. S6 = 16), or null when unknown. */
  public function topLevel(int $schoolId): ?int
  {
    $raw = School::withoutGlobalScopes()->whereKey($schoolId)->value('levels');
    if (!$raw) {
      return null;
    }

    $levels = json_decode(stripslashes(trim((string) $raw, '"')), true);
    $max = is_array($levels) ? ($levels['max'] ?? null) : null;
    if (!$max) {
      return null;
    }

    $map = array_flip(array_map('strtolower', $this->levelNames()));
    return $map[strtolower(trim($max))] ?? null;
  }

  /** "Finished S4 (UCE)" style label for a class at an exam level, or null. */
  public function exitLabel(int $level): ?string
  {
    $exam = self::EXIT_EXAMS[$level] ?? null;
    return $exam ? 'Finished ' . ($this->levelNames()[$level] ?? 'level') . ' (' . $exam . ')' : null;
  }

  /** level number => short name (1 => Baby … 16 => S6 …) */
  public function levelNames(): array
  {
    return [
      1 => 'Baby', 2 => 'Middle', 3 => 'Top',
      4 => 'P1', 5 => 'P2', 6 => 'P3', 7 => 'P4', 8 => 'P5', 9 => 'P6', 10 => 'P7',
      11 => 'S1', 12 => 'S2', 13 => 'S3', 14 => 'S4', 15 => 'S5', 16 => 'S6',
      17 => 'First Year', 18 => 'Second Year', 19 => 'Third Year', 20 => 'Fourth Year',
    ];
  }

  /** Active classes of the school, lowest level first. */
  public function classes(int $schoolId): Collection
  {
    return Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereNull('deleted_at')
      ->where('active', true)
      ->orderBy('level')
      ->orderBy('name')
      ->get();
  }

  /**
   * The suggested next step for every class: the same stream one level up,
   * else the plain stream, else any class one level up. The top class, or a
   * class with nothing above it, graduates.
   *
   * @return array<int, int|string> class id => next class id | "graduate"
   */
  public function suggestedPlan(int $schoolId, ?Collection $classes = null): array
  {
    $classes ??= $this->classes($schoolId);
    $top = $this->topLevel($schoolId);
    $byLevel = $classes->groupBy(fn($c) => (int) $c->level);
    $plan = [];

    foreach ($classes as $class) {
      $level = (int) $class->level;
      $above = $byLevel->get($level + 1);

      if (($top && $level >= $top) || !$above || $above->isEmpty()) {
        $plan[$class->id] = self::GRADUATE;
        continue;
      }

      $stream = $this->normStream($class->name);
      $match = $above->first(fn($c) => $this->normStream($c->name) === $stream)
        ?? $above->first(fn($c) => $this->normStream($c->name) === '')
        ?? $above->first();

      $plan[$class->id] = $match->id;
    }

    return $plan;
  }

  private function normStream(?string $stream): string
  {
    $s = strtolower(trim((string) $stream));
    return in_array($s, ['', 'n/a', 'na', 'none', '-'], true) ? '' : $s;
  }

  /**
   * Checks a submitted plan against the school's classes.
   *
   * @return array<int, int|string>
   */
  public function cleanPlan(int $schoolId, array $input, Collection $classes): array
  {
    $byId = $classes->keyBy('id');
    $plan = [];

    foreach ($input as $fromId => $to) {
      $from = $byId->get((int) $fromId);
      if (!$from) {
        continue;
      }

      if ($to === self::GRADUATE) {
        $plan[$from->id] = self::GRADUATE;
        continue;
      }

      $target = $byId->get((int) $to);
      if (!$target) {
        throw new RuntimeException('One of the chosen classes is not part of this school.');
      }
      if ((int) $target->level <= (int) $from->level) {
        throw new RuntimeException($from->display_name . ' can only move up a level, not to ' . $target->display_name . '.');
      }

      $plan[$from->id] = $target->id;
    }

    return $plan;
  }

  /* --------------------------------------------------------------- students */

  /** Active (not alumni, not deactivated) students in the given classes. */
  public function students(int $schoolId, array $classIds): Collection
  {
    return Student::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('deactivated', false)
      ->where('alumni', false)
      ->whereIn('class_id', $classIds)
      ->orderBy('first_name')
      ->orderBy('surname')
      ->get(['id', 'school_id', 'class_id', 'student_code', 'legacy_code', 'first_name', 'surname', 'other_names', 'gender', 'fees_balance']);
  }

  /** Student ids that already have a promotion record for the year. */
  public function alreadyMoved(int $schoolId, string $toYear): Collection
  {
    return Promotion::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('academic_year', $toYear)
      ->pluck('student_id')
      ->flip();
  }

  /* -------------------------------------------------------------------- run */

  /**
   * Runs the promotion in one transaction.
   *
   * @param array<int, int|string> $plan       class id => next class id | "graduate"
   * @param array<int, string>     $choices    student id => promote | repeat | graduate | exclude (default promote)
   */
  public function run(int $schoolId, array $plan, array $choices, ?int $userId): PromotionRun
  {
    $window = $this->window($schoolId);
    if (!$window['open']) {
      throw new RuntimeException($window['reason']);
    }

    $classes = $this->classes($schoolId);
    $plan = $this->cleanPlan($schoolId, $plan, $classes);
    if (!$plan) {
      throw new RuntimeException('The plan has no classes in it.');
    }

    $toYear = $window['to_year'];

    return DB::transaction(function () use ($schoolId, $plan, $choices, $userId, $window, $toYear) {
      // Lock the school's students for the length of the run so two runs cannot overlap.
      $students = Student::withoutGlobalScopes()
        ->where('school_id', $schoolId)
        ->where('deactivated', false)
        ->where('alumni', false)
        ->whereIn('class_id', array_keys($plan))
        ->lockForUpdate()
        ->get(['id', 'class_id']);

      $done = $this->alreadyMoved($schoolId, $toYear);

      $run = PromotionRun::withoutGlobalScopes()->create([
        'school_id' => $schoolId,
        'term_id' => $window['term']?->id,
        'from_year' => $window['from_year'],
        'to_year' => $toYear,
        'plan' => $plan,
        'run_by' => $userId,
      ]);

      $now = now();
      $counts = ['promoted' => 0, 'retained' => 0, 'graduated' => 0];
      $moves = [];      // to class id => [student ids]
      $graduates = [];

      foreach ($students as $student) {
        if ($done->has($student->id)) {
          continue;
        }

        $choice = $choices[$student->id] ?? 'promote';
        if (!in_array($choice, self::CHOICES, true)) {
          $choice = 'promote';
        }
        if ($choice === 'exclude') {
          continue;
        }

        $from = (int) $student->class_id;
        $step = $plan[$from];

        if ($choice === 'repeat') {
          $status = 'retained';
          $to = $from;
        } elseif ($choice === 'graduate' || $step === self::GRADUATE) {
          $status = 'graduated';
          $to = null;
          $graduates[] = $student->id;
        } else {
          $status = 'promoted';
          $to = (int) $step;
          $moves[$to][] = $student->id;
        }

        $counts[$status]++;

        // One row at a time so the subject carry-over hook runs for S3→S4 and S5→S6.
        Promotion::withoutGlobalScopes()->create([
          'student_id' => $student->id,
          'school_id' => $schoolId,
          'promotion_run_id' => $run->id,
          'from_class_id' => $from,
          'to_class_id' => $to,
          'status' => $status,
          'promoted_at' => $now,
          'academic_year' => $toYear,
        ]);
      }

      foreach ($moves as $to => $ids) {
        Student::withoutGlobalScopes()->where('school_id', $schoolId)->whereIn('id', $ids)
          ->update(['class_id' => $to, 'updated_at' => $now]);
      }
      if ($graduates) {
        Student::withoutGlobalScopes()->where('school_id', $schoolId)->whereIn('id', $graduates)
          ->update(['alumni' => true, 'updated_at' => $now]);
      }

      if (array_sum($counts) === 0) {
        throw new RuntimeException('Nobody was left to move. Every student is either excluded or already moved for ' . $toYear . '.');
      }

      $run->update([
        'promoted_count' => $counts['promoted'],
        'retained_count' => $counts['retained'],
        'graduated_count' => $counts['graduated'],
      ]);

      return $run;
    });
  }

  /* ------------------------------------------------------------------- undo */

  /** The run that may be undone: the newest one not yet undone. */
  public function undoable(int $schoolId): ?PromotionRun
  {
    return PromotionRun::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereNull('undone_at')
      ->latest('id')
      ->first();
  }

  /**
   * Reverses a run: students who are still where the run put them go back,
   * graduates become current students again, carried-over subjects for the
   * new year are removed, and the run's promotion records are deleted.
   *
   * @return array{restored: int, skipped: int}
   */
  public function undo(int $schoolId, int $runId, ?int $userId): array
  {
    $run = $this->undoable($schoolId);
    if (!$run || (int) $run->id !== $runId) {
      throw new RuntimeException('Only the latest promotion run can be undone.');
    }

    return DB::transaction(function () use ($schoolId, $run, $userId) {
      $rows = Promotion::withoutGlobalScopes()
        ->where('school_id', $schoolId)
        ->where('promotion_run_id', $run->id)
        ->get();

      $restored = 0;
      $skipped = 0;
      $now = now();

      foreach ($rows as $row) {
        if ($row->status === 'promoted') {
          $n = Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereKey($row->student_id)
            ->where('class_id', $row->to_class_id)
            ->update(['class_id' => $row->from_class_id, 'updated_at' => $now]);
          $n ? $restored++ : $skipped++;

          // Subjects the carry-over copied into the new class for the new year.
          DB::table('student_subjects')
            ->where('school_id', $schoolId)
            ->where('student_id', $row->student_id)
            ->where('class_id', $row->to_class_id)
            ->where('academic_year', $run->to_year)
            ->where('created_at', '>=', $run->created_at)
            ->delete();
        } elseif ($row->status === 'graduated') {
          $n = Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereKey($row->student_id)
            ->where('alumni', true)
            ->update(['alumni' => false, 'updated_at' => $now]);
          $n ? $restored++ : $skipped++;
        } else {
          $restored++;
        }
      }

      Promotion::withoutGlobalScopes()
        ->where('school_id', $schoolId)
        ->where('promotion_run_id', $run->id)
        ->delete();

      $run->update(['undone_at' => $now, 'undone_by' => $userId]);

      return ['restored' => $restored, 'skipped' => $skipped];
    });
  }
}
