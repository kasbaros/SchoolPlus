<?php

namespace App\Services\term;

use App\Models\Fees;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Services\fees\FeesCacheService;
use App\Services\fees\FeesCalculationService;
use App\Services\fees\FeeStructureCarryForwardService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Service to sync term-related data when a term changes.
 *
 * IMPORTANT: This service does NOT create fees records or student statements directly.
 * For fees/statements, it delegates to FeesCalculationService which handles:
 * - TERM_FEES statements
 * - TERM_TRANSITION statements
 * - Balance carry-forward
 * - Gap period adjustments
 * - Excess amount handling
 */
class TermSyncService
{
  protected FeesCalculationService $feesService;
  protected FeesCacheService $cacheService;

  public function __construct(FeesCalculationService $feesService, FeesCacheService $cacheService)
  {
    $this->feesService = $feesService;
    $this->cacheService = $cacheService;
  }

  /**
   * Quick sync - ONLY updates student current_term_id values.
   * This is SAFE and has no financial impact.
   * Use this when you just need to fix student term references.
   */
  public function quickSyncStudents(School $school): array
  {
    $currentTerm = Term::where('school_id', $school->id)
      ->where('is_current', 1)
      ->first();

    if (!$currentTerm) {
      return [
        'success' => false,
        'error' => 'No current term is set for this school.',
      ];
    }

    Log::info('TermSyncService: Starting quick sync (students only)', [
      'school_id' => $school->id,
      'term_id' => $currentTerm->id,
      'term_name' => "{$currentTerm->type} {$currentTerm->academic_year}",
    ]);

    $termNumber = $this->extractTermNumber($currentTerm->type);

    // Update all active students' current_term_id
    $studentsUpdated = Student::where('school_id', $school->id)
      ->where('deactivated', 0)
      ->where('alumni', 0)
      ->where(function ($query) use ($currentTerm) {
        $query->where('current_term_id', '!=', $currentTerm->id)
          ->orWhereNull('current_term_id');
      })
      ->update([
        'current_term_id' => $currentTerm->id,
        'current_study_term' => $termNumber,
      ]);

    Log::info('TermSyncService: Quick sync completed', [
      'school_id' => $school->id,
      'term_id' => $currentTerm->id,
      'students_updated' => $studentsUpdated,
    ]);

    return [
      'success' => true,
      'term' => [
        'id' => $currentTerm->id,
        'name' => "{$currentTerm->type} {$currentTerm->academic_year}",
      ],
      'students_updated' => $studentsUpdated,
    ];
  }

  /**
   * Extract term number from term type string (e.g., "1st Term" -> 1)
   */
  protected function extractTermNumber(string $termType): int
  {
    if (preg_match('/(\d+)/', $termType, $matches)) {
      return (int)$matches[1];
    }
    return 1;
  }

  /**
   * Full sync - Updates students AND processes fees using the proper FeesCalculationService.
   *
   * This method:
   * 1. Updates school.current_term_id
   * 2. Updates all students' current_term_id
   * 3. Calls FeesCalculationService::applyNextTermFeesForManualOverride()
   *    which properly handles TERM_FEES and TERM_TRANSITION statements
   */
  public function syncAllToCurrentTerm(School $school): array
  {
    $currentTerm = Term::where('school_id', $school->id)
      ->where('is_current', 1)
      ->first();

    if (!$currentTerm) {
      Log::error('TermSyncService: No current term set for school', ['school_id' => $school->id]);
      return [
        'success' => false,
        'error' => 'No current term is set for this school. Please set a term as current first.',
        'stats' => [],
      ];
    }

    Log::info('TermSyncService: Starting full sync', [
      'school_id' => $school->id,
      'current_term_id' => $currentTerm->id,
      'term_name' => "{$currentTerm->type} {$currentTerm->academic_year}",
    ]);

    $stats = [
      'school_updated' => false,
      'students_synced' => 0,
      'fees_processed' => 0,
      'fees_errors' => 0,
      'fees_skipped_no_previous_term' => false,
      'fee_structures_status' => null,
      'fee_structures_copied' => 0,
      'fee_structures_message' => null,
      'cache_cleared' => false,
    ];

    try {

      // 1. Sync all active students' current_term_id
      $termNumber = $this->extractTermNumber($currentTerm->type);
      $stats['students_synced'] = Student::where('school_id', $school->id)
        ->where('deactivated', 0)
        ->where('alumni', 0)
        ->where(function ($query) use ($currentTerm) {
          $query->where('current_term_id', '!=', $currentTerm->id)
            ->orWhereNull('current_term_id');
        })
        ->update([
          'current_term_id' => $currentTerm->id,
          'current_study_term' => $termNumber,
        ]);

      // 1.5 Make sure the term has fee structures before billing. A term
      // that became current without a transition (refresh, force-set, a
      // school returning after a break) would otherwise bill nobody.
      $carryForward = app(FeeStructureCarryForwardService::class);
      $structures = $carryForward->ensureForTerm($school, $currentTerm);
      $stats['fee_structures_status'] = $structures['status'];
      $stats['fee_structures_copied'] = $structures['status'] === FeeStructureCarryForwardService::STATUS_COPIED ? $structures['count'] : 0;
      $stats['fee_structures_message'] = $carryForward->describe($structures, $currentTerm);

      // 2. Process fees using the PROPER service (handles TERM_FEES, TERM_TRANSITION, etc.)
      $feesResult = $this->processFeesViaCalculationService($school, $currentTerm);
      $stats['fees_processed'] = $feesResult['processed'];
      $stats['fees_errors'] = $feesResult['errors'];
      $stats['fees_skipped_no_previous_term'] = $feesResult['skipped_no_previous_term'];

      // 3. Clear caches
      $this->clearTermCaches($school->id);
      $stats['cache_cleared'] = true;

      Log::info('TermSyncService: Full sync completed', [
        'school_id' => $school->id,
        'term_id' => $currentTerm->id,
        'stats' => $stats,
      ]);

      return [
        'success' => true,
        'term' => [
          'id' => $currentTerm->id,
          'name' => "{$currentTerm->type} {$currentTerm->academic_year}",
        ],
        'stats' => $stats,
      ];

    } catch (Throwable $e) {
      Log::error('TermSyncService: Failed during full sync', [
        'school_id' => $school->id,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return [
        'success' => false,
        'error' => $e->getMessage(),
        'stats' => $stats,
      ];
    }
  }

  /**
   * Process fees using the existing FeesCalculationService.
   * This ensures TERM_FEES and TERM_TRANSITION statements are created correctly.
   */
  protected function processFeesViaCalculationService(School $school, Term $currentTerm): array
  {
    $result = [
      'processed' => 0,
      'errors' => 0,
      'skipped_no_previous_term' => false,
    ];

    // Find the previous term (the one that ended before this term started)
    $previousTerm = Term::where('school_id', $school->id)
      ->where('end_date', '<', $currentTerm->start_date)
      ->orderBy('end_date', 'desc')
      ->first();

    if (!$previousTerm) {
      Log::info('TermSyncService: No previous term found - fees processing skipped', [
        'school_id' => $school->id,
        'current_term_id' => $currentTerm->id,
        'note' => 'This is expected for first term or new schools. Students without fees will need manual setup or wait for proper term transition.',
      ]);
      $result['skipped_no_previous_term'] = true;
      return $result;
    }

    Log::info('TermSyncService: Processing fees via FeesCalculationService', [
      'school_id' => $school->id,
      'previous_term_id' => $previousTerm->id,
      'current_term_id' => $currentTerm->id,
    ]);

    // Use the existing, battle-tested method that handles:
    // - TERM_FEES statements
    // - TERM_TRANSITION statements
    // - Balance carry-forward
    // - Gap period adjustments
    // - Excess amounts
    try {
      $billing = $this->feesService->applyNextTermFeesForManualOverride($school, $currentTerm, $previousTerm);

      // Count how many students have fees for the current term now
      $result['processed'] = Fees::where('school_id', $school->id)
        ->where('term_id', $currentTerm->id)
        ->count();
      $result['errors'] = $billing['errors'] ?? 0;

    } catch (Throwable $e) {
      Log::error('TermSyncService: FeesCalculationService failed', [
        'school_id' => $school->id,
        'error' => $e->getMessage(),
      ]);
      $result['errors'] = 1;
    }

    return $result;
  }

  /**
   * Clear all term-related caches for a school.
   */
  protected function clearTermCaches(int $schoolId): void
  {
    try {
      $this->cacheService->clearAllFeesRelatedCaches($schoolId);
      Log::info('TermSyncService: Cleared school caches', ['school_id' => $schoolId]);
    } catch (Throwable $e) {
      Log::warning('TermSyncService: Failed to clear caches', [
        'school_id' => $schoolId,
        'error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Diagnostic method to check term sync status.
   * Returns detailed information about what's out of sync.
   */
  public function getDiagnostics(School $school): array
  {
    $currentTerm = Term::where('school_id', $school->id)
      ->where('is_current', 1)
      ->first();

    if (!$currentTerm) {
      return [
        'has_current_term' => false,
        'issues' => ['No current term is set for this school.'],
      ];
    }

    $issues = [];

    // Check students with wrong/null current_term_id
    $studentsWithWrongTerm = Student::where('school_id', $school->id)
      ->where('deactivated', 0)
      ->where('alumni', 0)
      ->where(function ($query) use ($currentTerm) {
        $query->where('current_term_id', '!=', $currentTerm->id)
          ->orWhereNull('current_term_id');
      })
      ->count();

    if ($studentsWithWrongTerm > 0) {
      $issues[] = "{$studentsWithWrongTerm} students have mismatched or null current_term_id";
    }

    // Check students without fees for current term
    $activeStudents = Student::where('school_id', $school->id)
      ->where('deactivated', 0)
      ->where('alumni', 0)
      ->count();

    $studentsWithFees = Fees::where('school_id', $school->id)
      ->where('term_id', $currentTerm->id)
      ->distinct('student_id')
      ->count('student_id');

    $studentsWithoutFees = $activeStudents - $studentsWithFees;
    if ($studentsWithoutFees > 0) {
      $issues[] = "{$studentsWithoutFees} students don't have fees records for current term";
    }

    // Check if previous term exists (for fees processing)
    $previousTerm = Term::where('school_id', $school->id)
      ->where('end_date', '<', $currentTerm->start_date)
      ->orderBy('end_date', 'desc')
      ->first();

    $hasPreviousTerm = $previousTerm !== null;
    if (!$hasPreviousTerm && $studentsWithoutFees > 0) {
      $issues[] = "No previous term found - fees must be created manually or via term transition";
    }

    return [
      'has_current_term' => true,
      'current_term' => [
        'id' => $currentTerm->id,
        'name' => "{$currentTerm->type} {$currentTerm->academic_year}",
        'start_date' => $currentTerm->start_date->format('Y-m-d'),
        'end_date' => $currentTerm->end_date->format('Y-m-d'),
      ],
      'active_students' => $activeStudents,
      'students_synced' => $activeStudents - $studentsWithWrongTerm,
      'students_need_sync' => $studentsWithWrongTerm,
      'students_with_fees' => $studentsWithFees,
      'students_without_fees' => $studentsWithoutFees,
      'has_previous_term' => $hasPreviousTerm,
      'previous_term' => $previousTerm ? [
        'id' => $previousTerm->id,
        'name' => "{$previousTerm->type} {$previousTerm->academic_year}",
      ] : null,
      'issues' => $issues,
      'needs_sync' => count($issues) > 0,
      'can_process_fees' => $hasPreviousTerm,
    ];
  }
}
