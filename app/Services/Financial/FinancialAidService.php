<?php

namespace App\Services\Financial;

use App\Models\FeeComponent;
use App\Models\FeesStructure;
use App\Models\FinancialAidDisbursement;
use App\Models\FinancialAidProgram;
use App\Models\FinancialAidSponsor;
use App\Models\SponsorContribution;
use App\Models\Student;
use App\Models\StudentFinancialAid;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Models\User;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FinancialAidService
{
  /**
   * Award financial aid to a student from a program
   */
  public function awardFromProgram(
    FinancialAidProgram $program,
    Student             $student,
    User                $creator,
    array               $options = []
  ): StudentFinancialAid
  {
    if (!$program->is_active) {
      throw new RuntimeException("Program '{$program->name}' is inactive, so it can't take new awards.");
    }

    $currentTerm = $this->currentTermFor($student->school_id);
    // A year-limited program stops taking awards once that year is over.
    // Term-limited programs may still award ahead of their chosen terms.
    if ($currentTerm && empty($program->applicable_terms) && !empty($program->academic_year)
      && !$program->coversTerm($currentTerm)) {
      throw new RuntimeException("Program '{$program->name}' is for {$program->academic_year} only.");
    }

    $remaining = $program->remaining_budget;
    if ($remaining !== null && $remaining <= 0) {
      throw new RuntimeException("Program '{$program->name}' has used up its budget.");
    }

    // Check if program can accept more recipients
    if (!$program->canAcceptMoreRecipients()) {
      throw new RuntimeException("Program '{$program->name}' has reached its maximum number of recipients.");
    }

    // Check for existing active award from same program
    $existingAward = StudentFinancialAid::where('student_id', $student->id)
      ->where('financial_aid_program_id', $program->id)
      ->whereIn('status', ['pending', 'approved', 'active'])
      ->first();

    if ($existingAward) {
      throw new RuntimeException("Student already has an active award from '{$program->name}'.");
    }

    // Who the program is for, and one live award per student.
    app(AidEligibilityService::class)->assertCanAward($program, $student);

    return StudentFinancialAid::createFromProgram($program, $student, $creator, $options);
  }

  /**
   * Create a custom (ad-hoc) financial aid award
   */
  public function createCustomAward(
    Student $student,
    User    $creator,
    array   $data
  ): StudentFinancialAid
  {
    $required = ['name', 'type', 'coverage_type'];
    foreach ($required as $field) {
      if (empty($data[$field])) {
        throw new RuntimeException("Field '{$field}' is required for custom awards.");
      }
    }

    app(AidEligibilityService::class)->assertNotStacked($student);

    return StudentFinancialAid::create([
      'school_id' => $student->school_id,
      'student_id' => $student->id,
      'financial_aid_program_id' => null,
      'name' => $data['name'],
      'type' => $data['type'],
      'coverage_type' => $data['coverage_type'],
      'coverage_value' => $data['coverage_value'] ?? null,
      'covered_components' => $data['covered_components'] ?? null,
      'awarded_amount' => $data['awarded_amount'] ?? null,
      'applicable_terms' => $data['applicable_terms'] ?? null,
      'start_term_id' => $data['start_term_id'] ?? null,
      'end_term_id' => $data['end_term_id'] ?? null,
      'auto_apply' => $data['auto_apply'] ?? false,
      'renewable' => $data['renewable'] ?? false,
      'auto_renew' => $data['auto_renew'] ?? false,
      'renewal_criteria' => $data['renewal_criteria'] ?? null,
      'conditions' => $data['conditions'] ?? null,
      'notes' => $data['notes'] ?? null,
      'status' => $data['status'] ?? 'pending',
      'award_date' => $data['award_date'] ?? now()->toDateString(),
      'effective_date' => $data['effective_date'] ?? null,
      'expiry_date' => $data['expiry_date'] ?? null,
      'created_by' => $creator->id,
    ]);
  }

  /**
   * Auto-apply financial aid when fees are charged
   */
  public function autoApplyAidForStudent(Student $student, Term $term, User $systemUser): Collection
  {
    $disbursements = collect();

    // Get all active, auto-apply aid for this student
    $eligibleAid = $student->autoApplyFinancialAid()
      ->applicableToTerm($term->id)
      ->get();

    foreach ($eligibleAid as $aid) {
      try {
        $amount = $this->calculateAidAmountForTerm($aid, $term);

        if ($amount > 0) {
          $disbursement = $this->applyAid(
            $aid,
            $term,
            $systemUser,
            $amount,
            null,
            'Auto-applied when fees charged'
          );
          $disbursements->push($disbursement);

          Log::info("Auto-applied financial aid", [
            'student_id' => $student->id,
            'aid_id' => $aid->id,
            'term_id' => $term->id,
            'amount' => $amount,
          ]);
        }
      } catch (Exception $e) {
        Log::error("Failed to auto-apply financial aid", [
          'student_id' => $student->id,
          'aid_id' => $aid->id,
          'error' => $e->getMessage(),
        ]);
      }
    }

    return $disbursements;
  }

  /** The school's current term, or null. */
  public function currentTermFor(int $schoolId): ?Term
  {
    return Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('is_current', true)
      ->first();
  }

  /**
   * What would happen if this award were applied to the current term now.
   * The keys are state (ready|applied|not_charged|no_term|not_active|not_applicable|zero),
   * term, amount and message (plain language).
   */
  public function currentTermPreview(StudentFinancialAid $aid): array
  {
    $term = $this->currentTermFor($aid->school_id ?? $aid->student->school_id);
    $base = ['term' => $term, 'amount' => 0.0];

    if (!$term) {
      return $base + ['state' => 'no_term', 'message' => 'There is no current term, so there is nothing to apply it to yet.'];
    }
    $label = self::termLabel($term);
    if (!$aid->isApplicableToTerm($term->id)) {
      return $base + ['state' => 'not_applicable', 'message' => "This award does not cover {$label}."];
    }

    $existing = $aid->disbursements()->where('term_id', $term->id)->where('is_reversed', false)->sum('amount');
    if ($existing > 0) {
      return ['term' => $term, 'amount' => (float) $existing, 'state' => 'applied',
        'message' => 'Already taken off ' . $label . ' fees: UGX ' . number_format($existing) . '.'];
    }

    $amount = $this->calculateAidAmountForTerm($aid, $term);
    if ($aid->awarded_amount) {
      $amount = min($amount, $aid->remaining_amount);
    }
    $base['amount'] = $amount;

    if (!$this->termFeesCharged($aid->student_id, $term)) {
      return $base + ['state' => 'not_charged',
        'message' => "{$label} fees are not charged yet. The award will come off automatically when they are."];
    }
    if ($amount <= 0) {
      return $base + ['state' => 'zero', 'message' => 'No amount to take off: no matching fee structure or nothing left on the award.'];
    }
    if (!$aid->canBeApplied()) {
      return $base + ['state' => 'not_active',
        'message' => 'Once the award is active, UGX ' . number_format($amount) . " can come off {$label} fees."];
    }

    return $base + ['state' => 'ready',
      'message' => 'UGX ' . number_format($amount) . " will come off {$label} fees."];
  }

  /** "3rd Term 2026" (terms have type + academic_year, no name column). */
  public static function termLabel(?Term $term): string
  {
    return $term ? trim(($term->type ?? 'Term') . ' ' . ($term->academic_year ?? '')) : '';
  }

  /** True when the student already has fee debits on this term. */
  public function termFeesCharged(int $studentId, Term $term): bool
  {
    return StudentStatement::withoutGlobalScopes()
      ->where('student_id', $studentId)
      ->where('term_id', $term->id)
      ->where('transaction_type', 'debit')
      ->exists();
  }

  /**
   * Apply the award to the current term if its fees are already charged and
   * it hasn't been applied there yet. Returns null when there is nothing to do.
   */
  public function applyToCurrentTerm(StudentFinancialAid $aid, User $user, ?string $notes = null): ?FinancialAidDisbursement
  {
    $preview = $this->currentTermPreview($aid);
    if ($preview['state'] !== 'ready') {
      return null;
    }

    $disbursement = $this->applyAid($aid, $preview['term'], $user, $preview['amount'], null, $notes ?: 'Applied to the current term when the award became active');
    $this->refreshStudentBalance((int) $aid->student_id, (int) $aid->school_id);

    return $disbursement;
  }

  /**
   * Calculate the aid amount for a specific term based on fee structure
   * Uses the same lookup logic as FeesCalculationService for consistency
   */
  public function calculateAidAmountForTerm(StudentFinancialAid $aid, Term $term): float
  {
    $student = $aid->student;

    // Get the fee structure using the same logic as FeesCalculationService
    $feeStructure = $this->getStudentFeeStructure($student, $term);

    if (!$feeStructure) {
      Log::warning("No fee structure found for financial aid calculation", [
        'student_id' => $student->id,
        'aid_id' => $aid->id,
        'term_id' => $term->id,
        'class_level' => $student->currentClass->level ?? 'unknown',
        'section' => $student->section ?? 'unknown',
        'student_type' => $student->student_type ?? 'Default',
      ]);
      return 0;
    }

    $totalFees = $feeStructure->amount;

    // Get component amounts if needed for specific component coverage
    $componentAmounts = null;
    if ($aid->coverage_type === 'specific_components') {
      $componentAmounts = $feeStructure->components()
        ->get()
        ->pluck('amount', 'type')
        ->toArray();
    }

    return $aid->calculateAidAmount($totalFees, $componentAmounts);
  }

  /**
   * Get fee structure for a student (mirrors FeesCalculationService logic)
   */
  protected function getStudentFeeStructure(Student $student, Term $term): ?FeesStructure
  {
    $classLevel = $student->currentClass->level ?? null;
    if (!$classLevel) {
      return null;
    }

    $studentType = $student->student_type ?? 'Default';
    $schoolType = $student->school->type ?? null;

    $query = FeesStructure::where([
      'school_id' => $student->school_id,
      'term_id' => $term->id,
      'class_level' => $classLevel,
    ]);

    // Match scholar_type (boarding/day)
    $query->where('scholar_type', strtolower($student->section ?? ''));

    // Match scholar_segment based on school type
    if ($schoolType === 'secondary') {
      $query->whereRaw('LOWER(scholar_segment) = ?', [strtolower($studentType)]);
    } else {
      $query->whereIn('scholar_segment', ['Default', 'default']);
    }

    return $query->orderBy('scholar_type', 'desc')->first();
  }

  /**
   * Apply financial aid to a student's account for a specific term
   */
  public function applyAid(
    StudentFinancialAid $aid,
    Term                $term,
    User                $disburser,
    ?float              $amount = null,
    ?FeeComponent       $component = null,
    ?string             $notes = null
  ): FinancialAidDisbursement
  {
    // Validate aid can be applied
    if (!$aid->canBeApplied()) {
      throw new RuntimeException("Financial aid '{$aid->name}' cannot be applied. Status: {$aid->status}");
    }

    if (!$aid->isApplicableToTerm($term->id)) {
      throw new RuntimeException("Financial aid '{$aid->name}' is not applicable to this term.");
    }

    // Calculate amount if not provided
    if ($amount === null) {
      $amount = $this->calculateAidAmountForTerm($aid, $term);
    }

    // Never spend past the program's budget.
    $remaining = $aid->program?->remaining_budget;
    if ($remaining !== null) {
      if ($remaining <= 0) {
        throw new RuntimeException("Program '{$aid->program->name}' has used up its budget.");
      }
      $amount = min($amount, (float) $remaining);
    }

    if ($amount <= 0) {
      throw new RuntimeException("Aid amount must be greater than zero.");
    }

    return FinancialAidDisbursement::createWithStatement(
      $aid,
      $term,
      $amount,
      $disburser,
      $component,
      $notes
    );
  }

  /**
   * Approve a pending financial aid award
   */
  public function approveAward(
    StudentFinancialAid $aid,
    User                $approver,
    ?string             $notes = null,
    bool                $activateImmediately = false
  ): StudentFinancialAid
  {
    // The student or the program may have changed since the award was made.
    $eligibility = app(AidEligibilityService::class);
    if ($aid->student) {
      $aid->program
        ? $eligibility->assertCanAward($aid->program, $aid->student, $aid->id)
        : $eligibility->assertNotStacked($aid->student, $aid->id);
    }

    if (!$aid->approve($approver, $notes)) {
      throw new RuntimeException("Failed to approve financial aid. Current status: {$aid->status}");
    }

    if ($activateImmediately) {
      $aid->activate();
    }

    return $aid->fresh();
  }

  /**
   * Suspend a financial aid award
   */
  public function suspendAward(StudentFinancialAid $aid, ?string $reason = null): StudentFinancialAid
  {
    if (!$aid->suspend($reason)) {
      throw new RuntimeException("Failed to suspend financial aid. Current status: {$aid->status}");
    }

    return $aid->fresh();
  }

  /**
   * Revoke a financial aid award
   */
  public function revokeAward(StudentFinancialAid $aid, ?string $reason = null): StudentFinancialAid
  {
    if (!$aid->revoke($reason)) {
      throw new RuntimeException("Failed to revoke financial aid.");
    }

    return $aid->fresh();
  }

  /**
   * Get financial aid summary for a student
   */
  public function getStudentAidSummary(Student $student, ?Term $term = null): array
  {
    $query = $student->financialAid();

    $activeAwards = $student->activeFinancialAid()->count();

    $disbursementsQuery = $student->financialAidDisbursements()
      ->where('is_reversed', false);

    if ($term) {
      $disbursementsQuery->where('term_id', $term->id);
    }

    $totalDisbursed = $disbursementsQuery->sum('amount');

    $byType = $student->financialAid()
      ->selectRaw('type, COUNT(*) as count')
      ->groupBy('type')
      ->pluck('count', 'type')
      ->toArray();

    return [
      'total_awards' => $query->count(),
      'active_awards' => $activeAwards,
      'pending_awards' => $student->financialAid()->pending()->count(),
      'total_disbursed' => (float)$totalDisbursed,
      'formatted_disbursed' => 'UGX ' . number_format($totalDisbursed),
      'by_type' => $byType,
      'term_id' => $term?->id,
    ];
  }

  /**
   * Get financial aid summary for a school
   */
  public function getSchoolAidSummary(int $schoolId, ?Term $term = null): array
  {
    $programsQuery = FinancialAidProgram::where('school_id', $schoolId);
    $awardsQuery = StudentFinancialAid::where('school_id', $schoolId);
    $disbursementsQuery = FinancialAidDisbursement::where('school_id', $schoolId)
      ->where('is_reversed', false);

    if ($term) {
      $disbursementsQuery->where('term_id', $term->id);
    }

    $totalDisbursed = $disbursementsQuery->sum('amount');

    $byType = FinancialAidDisbursement::getSummaryByType($schoolId, $term?->id);

    return [
      'total_programs' => $programsQuery->count(),
      'active_programs' => $programsQuery->active()->count(),
      'total_awards' => $awardsQuery->count(),
      'active_awards' => $awardsQuery->active()->count(),
      'pending_awards' => $awardsQuery->pending()->count(),
      'total_disbursed' => (float)$totalDisbursed,
      'formatted_disbursed' => 'UGX ' . number_format($totalDisbursed),
      'by_type' => $byType,
      'term_id' => $term?->id,
    ];
  }

  /**
   * Process renewal for awards due for review
   */
  public function processRenewals(int $schoolId, User $processor): array
  {
    $results = [
      'renewed' => 0,
      'failed' => 0,
      'skipped' => 0,
      'details' => [],
    ];

    $dueForRenewal = StudentFinancialAid::where('school_id', $schoolId)
      ->dueForRenewal()
      ->with(['student', 'program'])
      ->get();

    foreach ($dueForRenewal as $aid) {
      try {
        $meetscrtieria = $this->checkRenewalCriteria($aid);
        // A student who no longer fits the program's rules is not renewed.
        $reasons = ($aid->program && $aid->student)
          ? app(AidEligibilityService::class)->reasons($aid->program, $aid->student)
          : [];

        if ($meetscrtieria && !$reasons) {
          $this->renewAward($aid);
          $results['renewed']++;
          $results['details'][] = [
            'aid_id' => $aid->id,
            'student_id' => $aid->student_id,
            'status' => 'renewed',
          ];
        } else {
          // Mark for manual review
          $update = [
            'conditions_met' => false,
            'next_review_date' => now()->toDateString(),
          ];
          if ($reasons) {
            $line = now()->toDateString() . ': not renewed, ' . implode('; ', $reasons) . '.';
            $update['notes'] = trim(($aid->notes ? $aid->notes . "\n" : '') . $line);
          }
          $aid->update($update);
          $results['skipped']++;
          $results['details'][] = [
            'aid_id' => $aid->id,
            'student_id' => $aid->student_id,
            'status' => 'criteria_not_met',
            'reasons' => $reasons,
          ];
        }
      } catch (Exception $e) {
        $results['failed']++;
        $results['details'][] = [
          'aid_id' => $aid->id,
          'student_id' => $aid->student_id,
          'status' => 'error',
          'error' => $e->getMessage(),
        ];
        Log::error("Renewal processing failed", [
          'aid_id' => $aid->id,
          'error' => $e->getMessage(),
        ]);
      }
    }

    return $results;
  }

  /**
   * Check if a student meets renewal criteria
   */
  protected function checkRenewalCriteria(StudentFinancialAid $aid): bool
  {
    $criteria = $aid->renewal_criteria ?? $aid->program?->renewal_criteria;

    if (empty($criteria)) {
      return true; // No criteria means auto-pass
    }

    $student = $aid->student;

    // Check minimum attendance
    if (isset($criteria['min_attendance'])) {
      // TODO: Implement attendance check when attendance module is integrated
      // For now, we assume criteria is met
    }

    // Check minimum average
    if (isset($criteria['min_average'])) {
      // TODO: Implement grade check when grades module is integrated
      // For now, we assume criteria is met
    }

    // Check fee compliance
    if (isset($criteria['fee_compliance']) && $criteria['fee_compliance']) {
      // Check if student has significant outstanding balance
      $lastStatement = StudentStatement::where('student_id', $student->id)
        ->orderBy('transaction_date', 'desc')
        ->orderBy('id', 'desc')
        ->first();

      if ($lastStatement && $lastStatement->balance > 0) {
        // Student has outstanding balance - could fail compliance
        // For now, we're lenient and don't fail based on this
      }
    }

    return true;
  }

  /**
   * Renew a financial aid award
   */
  protected function renewAward(StudentFinancialAid $aid): void
  {
    $currentTerm = Term::where('school_id', $aid->school_id)
      ->where('is_current', true)
      ->first();

    $aid->update([
      'last_renewal_date' => now()->toDateString(),
      'next_renewal_date' => $currentTerm
        ? $currentTerm->end_date
        : now()->addMonths(3)->toDateString(),
      'conditions_met' => true,
    ]);

    Log::info("Financial aid renewed", [
      'aid_id' => $aid->id,
      'student_id' => $aid->student_id,
    ]);
  }

  /**
   * Create a new sponsor
   */
  public function createSponsor(int $schoolId, User $creator, array $data): FinancialAidSponsor
  {
    return FinancialAidSponsor::create([
      'school_id' => $schoolId,
      'name' => $data['name'],
      'code' => $data['code'] ?? null,
      'type' => $data['type'] ?? 'organization',
      'contact_person' => $data['contact_person'] ?? null,
      'email' => $data['email'] ?? null,
      'phone' => $data['phone'] ?? null,
      'address' => $data['address'] ?? null,
      'agreement_start_date' => $this->cleanDate($data['agreement_start_date'] ?? null),
      'agreement_end_date' => $this->cleanDate($data['agreement_end_date'] ?? null),
      'agreement_reference' => $data['agreement_reference'] ?? null,
      'notes' => $data['notes'] ?? null,
      'is_active' => $data['is_active'] ?? true,
      'created_by' => $creator->id,
    ]);
  }

  /**
   * Clean a date value - converts empty strings to null
   */
  protected function cleanDate(mixed $value): ?string
  {
    if ($value === null || $value === '' || (is_string($value) && trim($value) === '')) {
      return null;
    }
    return $value;
  }

  // =========================================================================
  // SPONSOR MANAGEMENT
  // =========================================================================

  /**
   * Record a commitment from a sponsor
   */
  public function recordCommitment(
    FinancialAidSponsor $sponsor,
    User                $receiver,
    array               $data
  ): SponsorContribution
  {
    $contribution = SponsorContribution::create([
      'school_id' => $sponsor->school_id,
      'sponsor_id' => $sponsor->id,
      'financial_aid_program_id' => $data['program_id'] ?? null,
      'contribution_type' => 'commitment',
      'amount' => $data['amount'],
      'currency' => $data['currency'] ?? 'UGX',
      'contribution_date' => $this->cleanDate($data['contribution_date'] ?? null) ?? now()->toDateString(),
      'academic_year' => $data['academic_year'] ?? null,
      'term_id' => $data['term_id'] ?? null,
      'description' => $data['description'] ?? null,
      'notes' => $data['notes'] ?? null,
      'received_by' => $receiver->id,
    ]);

    Log::info("Sponsor commitment recorded", [
      'sponsor_id' => $sponsor->id,
      'amount' => $data['amount'],
      'contribution_id' => $contribution->id,
    ]);

    return $contribution;
  }

  /**
   * Record a payment received from a sponsor
   */
  public function recordPayment(
    FinancialAidSponsor $sponsor,
    User                $receiver,
    array               $data
  ): SponsorContribution
  {
    // Validate sponsor has sufficient commitment if tracking strictly
    // For flexibility, we allow payments even without prior commitment

    $contribution = SponsorContribution::create([
      'school_id' => $sponsor->school_id,
      'sponsor_id' => $sponsor->id,
      'financial_aid_program_id' => $data['program_id'] ?? null,
      'contribution_type' => 'payment',
      'amount' => $data['amount'],
      'currency' => $data['currency'] ?? 'UGX',
      'contribution_date' => $this->cleanDate($data['contribution_date'] ?? null) ?? now()->toDateString(),
      'payment_method' => $data['payment_method'] ?? null,
      'reference_number' => $data['reference_number'] ?? null,
      'bank_name' => $data['bank_name'] ?? null,
      'account_number' => $data['account_number'] ?? null,
      'academic_year' => $data['academic_year'] ?? null,
      'term_id' => $data['term_id'] ?? null,
      'receipt_number' => $data['receipt_number'] ?? null,
      'attachment_path' => $data['attachment_path'] ?? null,
      'description' => $data['description'] ?? null,
      'notes' => $data['notes'] ?? null,
      'received_by' => $receiver->id,
    ]);

    Log::info("Sponsor payment recorded", [
      'sponsor_id' => $sponsor->id,
      'amount' => $data['amount'],
      'contribution_id' => $contribution->id,
      'payment_method' => $data['payment_method'] ?? null,
    ]);

    return $contribution;
  }

  /**
   * Get sponsor summary for a school
   */
  public function getSponsorSummary(int $schoolId): array
  {
    $sponsors = FinancialAidSponsor::where('school_id', $schoolId)
      ->withCount(['programs', 'activePrograms'])
      ->get();

    $totals = [
      'total_sponsors' => $sponsors->count(),
      'active_sponsors' => $sponsors->where('is_active', true)->count(),
      'total_committed' => $sponsors->sum('total_committed'),
      'total_received' => $sponsors->sum('total_received'),
      // Live from awards; percentage awards have no fixed amount (see live_allocated).
      'total_allocated' => $sponsors->sum(fn($s) => $s->live_allocated),
      // Live from disbursements on sponsored programs; the stored sponsor totals lag.
      'total_disbursed' => (float)FinancialAidDisbursement::where('is_reversed', false)
        ->whereHas('studentAid.program', fn($q) => $q->whereIn('sponsor_id', $sponsors->pluck('id')))
        ->sum('amount'),
    ];

    $totals['formatted_committed'] = 'UGX ' . number_format($totals['total_committed']);
    $totals['formatted_received'] = 'UGX ' . number_format($totals['total_received']);
    $totals['formatted_allocated'] = 'UGX ' . number_format($totals['total_allocated']);
    $totals['formatted_disbursed'] = 'UGX ' . number_format($totals['total_disbursed']);
    // Same rule as the per-sponsor rows: money received that has not been paid out yet.
    $totals['available_balance'] = max(0, $totals['total_received'] - $totals['total_disbursed']);
    $totals['formatted_available'] = 'UGX ' . number_format($totals['available_balance']);

    return $totals;
  }

  /**
   * Get detailed sponsor report
   */
  public function getSponsorReport(FinancialAidSponsor $sponsor): array
  {
    $beneficiaries = $this->sponsorBeneficiaryRows($sponsor);

    return [
      'sponsor' => $sponsor,
      'financial_summary' => $sponsor->getFinancialSummary(),
      'beneficiary_count' => $sponsor->beneficiary_count,
      'beneficiaries' => $beneficiaries,
      'contribution_history' => $sponsor->getContributionHistory(),
      'programs' => $sponsor->programs()->with('awards')->get(),
    ];
  }

  /**
   * Students funded through a sponsor's programs, with the amount actually
   * paid out to each award so far (all terms, reversals left out).
   */
  protected function sponsorBeneficiaryRows(FinancialAidSponsor $sponsor): Collection
  {
    $programIds = $sponsor->programs()->pluck('id');

    $paidByAward = FinancialAidDisbursement::whereHas('studentAid', function ($q) use ($programIds) {
      $q->whereIn('financial_aid_program_id', $programIds);
    })
      ->where('is_reversed', false)
      ->get(['student_financial_aid_id', 'amount'])
      ->groupBy('student_financial_aid_id')
      ->map->sum('amount');

    return StudentFinancialAid::whereIn('financial_aid_program_id', $programIds)
      ->whereIn('status', ['active', 'completed'])
      ->with([
        'student' => fn($q) => $q->withoutGlobalScopes()->with(['class' => fn($c) => $c->withoutGlobalScopes()]),
        'program:id,name',
      ])
      ->get()
      ->map(fn(StudentFinancialAid $award) => [
        'award_id' => $award->id,
        'student_id' => $award->student_id,
        'student_name' => $award->student?->full_name ?: 'Student #' . $award->student_id,
        'student_code' => $award->student?->student_code,
        'class_name' => $award->student?->class?->display_name,
        'program_name' => $award->program?->name ?? $award->name,
        'coverage' => $award->coverage_description,
        'status' => $award->status,
        'disbursed' => (float)($paidByAward[$award->id] ?? 0),
      ])
      ->sortBy('student_name', SORT_NATURAL | SORT_FLAG_CASE)
      ->values();
  }

  /**
   * Get sponsor utilization report for a term
   */
  public function getSponsorUtilizationReport(int $schoolId, ?int $termId = null): Collection
  {
    $query = FinancialAidSponsor::where('school_id', $schoolId)
      ->where('is_active', true)
      ->with(['programs']);

    return $query->get()->map(function ($sponsor) use ($termId) {
      $programIds = $sponsor->programs->pluck('id');

      // Live disbursements for this sponsor's programs (the stored sponsor
      // total is not kept in step with disbursements, so it is not trusted here).
      $disbursements = FinancialAidDisbursement::whereHas('studentAid', function ($q) use ($programIds) {
        $q->whereIn('financial_aid_program_id', $programIds);
      })
        ->where('is_reversed', false)
        ->get(['student_financial_aid_id', 'term_id', 'amount']);

      $termDisbursements = $termId ? $disbursements->where('term_id', (int)$termId) : $disbursements;
      $totalDisbursed = (float)$disbursements->sum('amount');
      $termDisbursed = (float)$termDisbursements->sum('amount');
      $paidByAward = $termDisbursements->groupBy('student_financial_aid_id')->map->sum('amount');

      // Beneficiaries: an award with no listed terms covers every term.
      $awards = StudentFinancialAid::whereIn('financial_aid_program_id', $programIds)
        ->whereIn('status', ['active', 'completed'])
        ->when($termId, fn($q) => $q->applicableToTerm((int)$termId))
        ->with([
          'student' => fn($q) => $q->withoutGlobalScopes()->with(['class' => fn($c) => $c->withoutGlobalScopes()]),
          'program:id,name',
        ])
        ->get();

      $beneficiaries = $awards
        ->map(fn(StudentFinancialAid $award) => [
          'award_id' => $award->id,
          'student_id' => $award->student_id,
          'student_name' => $award->student?->full_name ?: 'Student #' . $award->student_id,
          'student_code' => $award->student?->student_code,
          'class_name' => $award->student?->class?->display_name,
          'program_name' => $award->program?->name ?? $award->name,
          'coverage' => $award->coverage_description,
          'status' => $award->status,
          'disbursed' => (float)($paidByAward[$award->id] ?? 0),
        ])
        ->sortBy('student_name', SORT_NATURAL | SORT_FLAG_CASE)
        ->values();

      $received = (float)$sponsor->total_received;

      return [
        'sponsor_id' => $sponsor->id,
        'sponsor_name' => $sponsor->name,
        'sponsor_code' => $sponsor->code,
        'sponsor_type' => $sponsor->type,
        'total_committed' => (float)$sponsor->total_committed,
        'total_received' => $received,
        'total_disbursed' => $totalDisbursed,
        'term_disbursed' => $termDisbursed,
        'available_balance' => max(0, $received - $totalDisbursed),
        'utilization_rate' => $received > 0 ? round(($totalDisbursed / $received) * 100, 1) : 0,
        'beneficiary_count' => $beneficiaries->pluck('student_id')->unique()->count(),
        'beneficiaries' => $beneficiaries,
        'programs_count' => $sponsor->programs->count(),
      ];
    });
  }

  /**
   * Check if sponsor has sufficient funds for a new allocation
   */
  public function checkSponsorFunds(FinancialAidProgram $program, float $amount): bool
  {
    if (!$program->sponsor_id) {
      return true; // School-funded, no sponsor check needed
    }

    return $program->sponsor->hasSufficientFunds($amount);
  }

  /**
   * Reverse a financial aid disbursement
   */
  public function reverseDisbursement(
    FinancialAidDisbursement $disbursement,
    User                     $user,
    string                   $reason
  ): bool
  {
    if ($disbursement->is_reversed) {
      throw new RuntimeException("This disbursement has already been reversed.");
    }

    $done = $disbursement->reverse($user, $reason);
    $this->refreshStudentBalance((int) $disbursement->student_id, (int) $disbursement->school_id);

    return $done;
  }

  /**
   * Recalculate the student's current term so the headline balance (and the
   * fees row) include the aid just applied or reversed.
   */
  private function refreshStudentBalance(int $studentId, int $schoolId): void
  {
    $term = $this->currentTermFor($schoolId);
    $student = Student::withoutGlobalScopes()->find($studentId);
    if ($term && $student) {
      app(\App\Services\fees\FeesCalculationService::class)->calculateTermFees($student, $term);
    }
  }
}
