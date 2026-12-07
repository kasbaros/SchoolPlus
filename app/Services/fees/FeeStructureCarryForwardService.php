<?php

namespace App\Services\fees;

use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Term;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Makes sure a term has fee structures before students are billed for it.
 *
 * When a term with no fee structures becomes current (term transition,
 * "Refresh Current Term Status", "Force Set Current"), the structures of the
 * most recent earlier term that has any are copied into it. This also covers
 * schools that skipped one or more terms: the copy comes from the last term
 * the school actually used, not just the term immediately before.
 */
class FeeStructureCarryForwardService
{
  public const STATUS_EXISTING = 'existing';
  public const STATUS_COPIED = 'copied';
  public const STATUS_NO_SOURCE = 'no_source';

  /**
   * @return array{status: string, count: int, source_term: ?Term}
   */
  public function ensureForTerm(School $school, Term $term, bool $dryRun = false): array
  {
    $existing = FeesStructure::withoutGlobalScopes()
      ->whereNull('deleted_at')
      ->where('school_id', $school->id)
      ->where('term_id', $term->id)
      ->count();

    if ($existing > 0) {
      return ['status' => self::STATUS_EXISTING, 'count' => $existing, 'source_term' => null];
    }

    $sourceTerm = $this->findSourceTerm($school, $term);

    if (!$sourceTerm) {
      Log::warning('FeeStructureCarryForward: no earlier term with fee structures to copy from', [
        'school_id' => $school->id,
        'term_id' => $term->id,
      ]);
      return ['status' => self::STATUS_NO_SOURCE, 'count' => 0, 'source_term' => null];
    }

    $sourceStructures = FeesStructure::withoutGlobalScopes()
      ->whereNull('deleted_at')
      ->where('school_id', $school->id)
      ->where('term_id', $sourceTerm->id)
      ->get();

    if ($dryRun) {
      return ['status' => self::STATUS_COPIED, 'count' => $sourceStructures->count(), 'source_term' => $sourceTerm];
    }

    $year = $this->yearForTerm($term);

    DB::transaction(function () use ($sourceStructures, $term, $year) {
      foreach ($sourceStructures as $structure) {
        $copy = $structure->replicate();
        $copy->term_id = $term->id;
        $copy->year = $year;
        // Copied amounts are last term's prices: a draft until someone confirms them.
        // The source's confirmation belongs to the source, not to the copy.
        $copy->needs_review = true;
        $copy->reviewed_at = null;
        $copy->reviewed_by = null;
        $copy->reopened_at = null;
        $copy->reopened_by = null;
        $copy->reopen_reason = null;
        $copy->save();
      }
    });

    Log::info('FeeStructureCarryForward: copied fee structures', [
      'school_id' => $school->id,
      'from_term_id' => $sourceTerm->id,
      'to_term_id' => $term->id,
      'count' => $sourceStructures->count(),
      'year' => $year,
    ]);

    return ['status' => self::STATUS_COPIED, 'count' => $sourceStructures->count(), 'source_term' => $sourceTerm];
  }

  /**
   * The most recent term that started before $term and has fee structures.
   */
  public function findSourceTerm(School $school, Term $term): ?Term
  {
    return Term::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('id', '!=', $term->id)
      ->where('start_date', '<', $term->start_date)
      ->whereExists(function ($query) {
        $query->select(DB::raw(1))
          ->from('fees_structures')
          ->whereColumn('fees_structures.term_id', 'terms.id')
          ->whereNull('fees_structures.deleted_at');
      })
      ->orderBy('start_date', 'desc')
      ->first();
  }

  /**
   * The year stamped on fee structures: the term's academic year, falling
   * back to the year the term starts in.
   */
  public function yearForTerm(Term $term): int
  {
    if (preg_match('/^\d{4}/', (string) $term->academic_year, $matches)) {
      return (int) $matches[0];
    }

    return (int) $term->start_date->format('Y');
  }

  /**
   * A short sentence for the result messages shown in the app.
   */
  public function describe(array $result, Term $term): ?string
  {
    $termName = trim("{$term->type} {$term->academic_year}");

    return match ($result['status']) {
      self::STATUS_COPIED => "Copied {$result['count']} fee structures into {$termName} from "
        . trim("{$result['source_term']->type} {$result['source_term']->academic_year}"),
      self::STATUS_NO_SOURCE => "{$termName} has no fee structures and no earlier term has any to copy. Add them on the Fees Structures page, then refresh.",
      default => null,
    };
  }
}
