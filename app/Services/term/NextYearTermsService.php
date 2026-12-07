<?php

namespace App\Services\term;

use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Term;
use App\Services\fees\FeeStructureCarryForwardService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Sets up next academic year's terms once the school is in its last term of
 * the year, so the switch after the 3rd Term always has somewhere to go.
 *
 * Each missing term copies the dates of the most recent term of the same type,
 * moved into the new year, and is marked provisional until someone confirms
 * the dates. The 1st term of the new year also gets this year's fee structures,
 * marked "needs review", so admins can price next year before it starts.
 */
class NextYearTermsService
{
  public const SEQUENCES = [
    ['1st Term', '2nd Term', '3rd Term'],
    ['1st Semester', '2nd Semester'],
  ];

  public function __construct(private FeeStructureCarryForwardService $carryForward)
  {
  }

  /** The ordered term types this term belongs to, or null if unknown. */
  public function sequenceFor(Term $term): ?array
  {
    foreach (self::SEQUENCES as $sequence) {
      if (in_array($term->type, $sequence, true)) {
        return $sequence;
      }
    }
    return null;
  }

  public function isLastOfYear(Term $term): bool
  {
    $sequence = $this->sequenceFor($term);
    return $sequence !== null && end($sequence) === $term->type;
  }

  public static function yearOf(Term $term): ?int
  {
    if (preg_match('/^\d{4}/', (string) $term->academic_year, $m)) {
      return (int) $m[0];
    }
    return $term->start_date ? (int) $term->start_date->format('Y') : null;
  }

  /**
   * Create whatever next-year terms are missing.
   *
   * @return array{target_year: ?int, created: array, existing: array, skipped: array, fees: ?array}
   */
  public function ensure(School $school, Term $lastTerm, bool $dryRun = false): array
  {
    $result = ['target_year' => null, 'created' => [], 'existing' => [], 'skipped' => [], 'fees' => null];

    $sequence = $this->sequenceFor($lastTerm);
    $year = self::yearOf($lastTerm);
    if (!$sequence || !$year || !$this->isLastOfYear($lastTerm)) {
      return $result;
    }

    $target = $year + 1;
    $result['target_year'] = $target;
    $firstTerm = null;

    foreach ($sequence as $type) {
      $found = Term::withoutGlobalScopes()
        ->where('school_id', $school->id)
        ->where('academic_year', (string) $target)
        ->where('type', $type)
        ->first();

      if ($found) {
        $result['existing'][] = $found;
        $firstTerm ??= $type === $sequence[0] ? $found : null;
        continue;
      }

      $source = Term::withoutGlobalScopes()
        ->where('school_id', $school->id)
        ->where('type', $type)
        ->whereNotNull('start_date')
        ->whereNotNull('end_date')
        ->orderByDesc('start_date')
        ->first();

      if (!$source || !($sourceYear = self::yearOf($source))) {
        $result['skipped'][$type] = 'no earlier ' . $type . ' to copy dates from';
        continue;
      }

      $shift = $target - $sourceYear;
      $start = Carbon::parse($source->start_date)->addYearsNoOverflow($shift);
      $end = Carbon::parse($source->end_date)->addYearsNoOverflow($shift);

      if ($start->lte($lastTerm->end_date)) {
        $result['skipped'][$type] = 'copied dates (' . $start->format('j M Y') . ') would start before ' . $lastTerm->type . ' ends';
        continue;
      }

      $term = new Term([
        'school_id' => $school->id,
        'type' => $type,
        'academic_year' => (string) $target,
        'start_date' => $start->toDateString(),
        'end_date' => $end->toDateString(),
        'is_current' => false,
        'is_provisional' => true,
      ]);

      if ($dryRun) {
        $result['created'][] = $term;
        continue;
      }

      try {
        $term->save();
        $result['created'][] = $term;
        $firstTerm ??= $type === $sequence[0] ? $term : null;
        Log::info('NextYearTerms: created provisional term', [
          'school_id' => $school->id,
          'term_id' => $term->id,
          'type' => $type,
          'year' => $target,
          'copied_from' => $source->id,
        ]);
      } catch (ValidationException $e) {
        $result['skipped'][$type] = collect($e->errors())->flatten()->first() ?? 'the dates were rejected';
      } catch (Throwable $e) {
        Log::error('NextYearTerms: could not create term', ['school_id' => $school->id, 'type' => $type, 'error' => $e->getMessage()]);
        $result['skipped'][$type] = 'it could not be saved';
      }
    }

    // Fees are copied into the first term of the new year only; later terms
    // copy theirs when the school reaches them, as they always have.
    if ($firstTerm && !$dryRun) {
      $result['fees'] = $this->carryForward->ensureForTerm($school, $firstTerm);
    }

    return $result;
  }

  /**
   * Provisional terms, and draft fees whose term is billed soon, still waiting
   * on someone. Draft fees stay quiet until review_window_days before billing.
   */
  public function pending(int $schoolId): array
  {
    $terms = Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('is_provisional', true)
      ->orderBy('start_date')
      ->get();

    $today = Carbon::today();
    $window = max(0, (int) config('fees.review_window_days', 21));

    $fees = FeesStructure::withoutGlobalScopes()
      ->whereNull('fees_structures.deleted_at')
      ->where('fees_structures.school_id', $schoolId)
      ->where('fees_structures.needs_review', true)
      ->whereNull('fees_structures.reviewed_at')
      ->join('terms', 'terms.id', '=', 'fees_structures.term_id')
      ->where('terms.is_current', false)
      ->where('terms.start_date', '>', $today->toDateString())
      ->selectRaw('terms.id, terms.type, terms.academic_year, terms.start_date, COUNT(*) as structures')
      ->groupBy('terms.id', 'terms.type', 'terms.academic_year', 'terms.start_date')
      ->orderBy('terms.start_date')
      ->get()
      ->map(function ($row) {
        $term = Term::withoutGlobalScopes()->find($row->id);
        $row->bills_on = $term ? FeesStructure::billingDateFor($term) : null;
        return $row;
      })
      ->filter(fn ($row) => !FeesStructure::termIsBilled(Term::withoutGlobalScopes()->find($row->id))
        && $row->bills_on && $today->gte($row->bills_on->copy()->subDays($window)))
      ->values();

    return ['terms' => $terms, 'fees' => $fees];
  }
}
