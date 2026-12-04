<?php


namespace App\Services\term;

use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Services\fees\FeesCalculationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class TermManagementService
{
  public function getEarliestFutureTerm(int $schoolId): ?Term
  {
    return Term::where('school_id', $schoolId)
      ->where('start_date', '>', now())
      ->orderBy('start_date', 'asc')
      ->first();
  }

  /**
   * Updated to allow future terms in gap periods for established schools
   * Only blocks if not in a gap or date too far
   */
  public function canSetTermAsCurrent(School $school, Term $term, bool $isFutureTerm = false): bool
  {
    if ($isFutureTerm) {
      // Allow future term if:
      // - It's the only term (new school) OR
      // - We're clearly in a term gap (no active term today)
      $activeTermToday = $this->getCurrentTerm($school->id);
      $inGapPeriod = !$activeTermToday;

      $otherTermsCount = Term::where('school_id', $school->id)
        ->where('id', '!=', $term->id)
        ->count();

      if ($otherTermsCount > 0 && !$inGapPeriod) {
        Log::warning('Multiple terms exist and not in gap period - blocking future term promotion', [
          'school_id' => $school->id,
          'term_id' => $term->id,
          'term_start_date' => $term->start_date,
        ]);
        return false;
      }

      // Block if too far in future
      if ($term->start_date->diffInDays(now()) > 365) {
        Log::warning('Future term start date too far in the future', [
          'school_id' => $school->id,
          'term_id' => $term->id,
          'start_date' => $term->start_date,
        ]);
        return false;
      }
    }

    // Always block invalid date ranges
    if ($term->start_date->isAfter($term->end_date)) {
      Log::warning('Invalid term dates: start_date after end_date', [
        'school_id' => $school->id,
        'term_id' => $term->id,
      ]);
      return false;
    }

    return true;
  }

  public function getCurrentTerm(int $schoolId): ?Term
  {
    return Term::where('school_id', $schoolId)
      ->where('start_date', '<=', now())
      ->where('end_date', '>=', now())
      ->first();
  }

  /**
   * @throws Throwable
   */
  public function syncSchoolToTerm(School $school, Term $term): bool
  {
    Log::info('Starting syncSchoolToTerm (force override)', [
      'school_id' => $school->id,
      'term_id' => $term->id,
      'term' => "{$term->type} {$term->academic_year}",
    ]);

    return DB::transaction(function () use ($school, $term) {
      // 1. Clear all current flags on terms for this school
      $cleared = Term::where('school_id', $school->id)->update(['is_current' => 0]);
      Log::info('Cleared is_current flags', ['affected_rows' => $cleared]);

      // 2. Set this term as current
      $updated = Term::where('id', $term->id)->update(['is_current' => 1]);
      Log::info('Set is_current = 1 on term', [
        'term_id' => $term->id,
        'updated_rows' => $updated,
      ]);

      // Refresh the model to confirm
      $term->refresh();

      // 3. Sync students - update their current_term_id and current_study_term
      // NOTE: current_term_id is on the STUDENTS table, not the schools table
      $termNumber = preg_match('/(\d+)/', $term->type, $matches) ? (int)$matches[1] : 1;
      $studentsUpdated = Student::where('school_id', $school->id)
        ->where('deactivated', 0)
        ->update([
          'current_term_id' => $term->id,
          'current_study_term' => $termNumber,
        ]);
      Log::info('Synced students to new term', ['updated_count' => $studentsUpdated]);

      // 4. Apply fees via manual override method
      $feesService = app(FeesCalculationService::class);
      $feesService->applyNextTermFeesForManualOverride($school, $term);

      // 5. Clear term cache
      Cache::forget("current_term_{$school->id}");

      Log::info('syncSchoolToTerm completed successfully', [
        'term_id' => $term->id,
        'is_current' => $term->fresh()->is_current,
        'students_synced' => $studentsUpdated,
      ]);

      return true;
    });
  }
}
