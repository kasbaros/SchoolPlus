<?php

namespace App\Services\term;

use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Support\Carbon;

/**
 * Decides whether a school has been away from the system long enough that its
 * records no longer describe the school, so it must be re-onboarded instead of
 * moved to the next term.
 *
 * A normal term change bills every student in the class they were in last
 * term. After a whole term (or year) with nothing recorded, students have
 * moved up, left or joined, and the balances have changed outside the
 * system, so billing from the old records would be wrong.
 *
 * The state is worked out from the terms each time; nothing is stored. Once
 * the school is re-onboarded its current term is live again and the check
 * clears by itself.
 */
class ReonboardingService
{
  /** Rough length of one term plus its holiday, used when no later term exists. */
  private const TERM_CYCLE_DAYS = 120;

  /**
   * Null when the school can carry on normally; otherwise what was missed:
   * last_term, resume_term (may be null), missed (labels), missed_count, days_away.
   */
  public function check(School|int $school): ?array
  {
    $schoolId = $school instanceof School ? $school->id : $school;
    $today = Carbon::today();

    $lastTerm = Term::where('school_id', $schoolId)->where('is_current', 1)->first()
      ?? Term::where('school_id', $schoolId)
        ->where('end_date', '<', $today)
        ->orderBy('end_date', 'desc')
        ->first();

    if (!$lastTerm || !$lastTerm->end_date || !$lastTerm->end_date->lt($today)) {
      return null;
    }

    // A school with nobody on its books has nothing to re-onboard.
    if (!Student::withoutGlobalScopes()->where('school_id', $schoolId)->where('deactivated', 0)->exists()) {
      return null;
    }

    $sequence = $this->sequenceFor($lastTerm->type);
    $nextTerm = Term::where('school_id', $schoolId)
      ->where('start_date', '>', $lastTerm->end_date)
      ->orderBy('start_date')
      ->first();

    $missed = [];

    // Terms that should sit between the last term and the next one on record
    // but were never created (a skipped term or a whole skipped year).
    if ($sequence && $nextTerm && in_array($nextTerm->type, $sequence, true)) {
      foreach ($this->slotsBetween($sequence, $lastTerm, $nextTerm) as $label) {
        $missed[] = $label;
      }
    }

    // Terms that exist but started and ended with the school still on the old term.
    Term::where('school_id', $schoolId)
      ->where('start_date', '>', $lastTerm->end_date)
      ->where('end_date', '<', $today)
      ->orderBy('start_date')
      ->get()
      ->each(function (Term $term) use (&$missed) {
        $missed[] = "{$term->type} {$this->yearOf($term)}";
      });

    $daysAway = (int) $lastTerm->end_date->diffInDays($today);

    // No later term on record: judge by time away.
    if (!$nextTerm && $sequence) {
      $slots = intdiv($daysAway, self::TERM_CYCLE_DAYS);
      $type = $lastTerm->type;
      $year = $this->yearOf($lastTerm);
      for ($i = 0; $i < $slots; $i++) {
        [$type, $year] = $this->nextSlot($sequence, $type, $year);
        $missed[] = "{$type} {$year}";
      }
    }

    $missed = array_values(array_unique($missed));
    if (count($missed) < max(1, (int) config('fees.reonboard_min_missed_terms', 1))) {
      return null;
    }

    $resumeTerm = Term::where('school_id', $schoolId)
      ->where('start_date', '>', $lastTerm->end_date)
      ->where('end_date', '>=', $today)
      ->orderBy('start_date')
      ->first();

    return [
      'last_term' => $lastTerm,
      'resume_term' => $resumeTerm,
      'missed' => $missed,
      'missed_count' => count($missed),
      'days_away' => $daysAway,
    ];
  }

  public function needsReonboarding(School|int $school): bool
  {
    return $this->check($school) !== null;
  }

  /** One sentence for toasts, logs and notifications. */
  public function message(array $check): string
  {
    $last = $check['last_term'];
    $missed = $check['missed'];
    $list = count($missed) > 3
      ? implode(', ', array_slice($missed, 0, 3)) . ' and ' . (count($missed) - 3) . ' more'
      : implode(', ', $missed);

    return "This school has not used the system since {$last->type} {$this->yearOf($last)}"
      . " (missed: {$list}). Moving to a new term would bill students in their old classes"
      . " with out-of-date balances, so it is blocked until the school is re-onboarded"
      . " from a current class list and balances.";
  }

  /** The term's year, falling back to its start date when academic_year is blank. */
  public function yearOf(Term $term): int
  {
    $year = (int) $term->academic_year;
    return $year >= 2000 ? $year : (int) ($term->start_date?->year ?? $term->end_date?->year ?? 0);
  }

  private function sequenceFor(string $type): ?array
  {
    foreach (NextYearTermsService::SEQUENCES as $sequence) {
      if (in_array($type, $sequence, true)) {
        return $sequence;
      }
    }
    return null;
  }

  private function nextSlot(array $sequence, string $type, int $year): array
  {
    $index = array_search($type, $sequence, true);
    return $index === count($sequence) - 1
      ? [$sequence[0], $year + 1]
      : [$sequence[$index + 1], $year];
  }

  /** Labels of the term slots strictly between two terms. */
  private function slotsBetween(array $sequence, Term $from, Term $to): array
  {
    $labels = [];
    $type = $from->type;
    $year = $this->yearOf($from);
    $toYear = $this->yearOf($to);

    // Bounded: never walk more than ten years of terms.
    for ($i = 0; $i < count($sequence) * 10; $i++) {
      [$type, $year] = $this->nextSlot($sequence, $type, $year);
      if ($year > $toYear || ($type === $to->type && $year === $toYear)) {
        break;
      }
      $labels[] = "{$type} {$year}";
    }

    return $labels;
  }
}
