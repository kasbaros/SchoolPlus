<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Casts\SafeDateTimeCast;
use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFinancialAid extends Model
{
  use HasFactory;

  /**
   * Status definitions
   */
  public const STATUSES = [
    'pending' => 'Pending Approval',
    'approved' => 'Approved',
    'active' => 'Active',
    'suspended' => 'Suspended',
    'completed' => 'Completed',
    'revoked' => 'Revoked',
    'expired' => 'Expired',
  ];
  /**
   * Status colors for UI
   */
  public const STATUS_COLORS = [
    'pending' => '#d97706',    // Amber
    'approved' => '#2563eb',   // Blue
    'active' => '#16a34a',     // Green
    'suspended' => '#dc2626',  // Red
    'completed' => '#6b7280',  // Gray
    'revoked' => '#991b1b',    // Dark Red
    'expired' => '#9ca3af',    // Light Gray
  ];
  protected $table = 'student_financial_aid';
  protected $fillable = [
    'school_id',
    'student_id',
    'financial_aid_program_id',
    'name',
    'type',
    'coverage_type',
    'coverage_value',
    'covered_components',
    'awarded_amount',
    'applied_amount',
    'applicable_terms',
    'start_term_id',
    'end_term_id',
    'status',
    'auto_apply',
    'renewable',
    'auto_renew',
    'renewal_criteria',
    'last_renewal_date',
    'next_renewal_date',
    'award_date',
    'effective_date',
    'expiry_date',
    'approved_by',
    'approved_at',
    'approval_notes',
    'conditions',
    'conditions_met',
    'last_review_date',
    'next_review_date',
    'notes',
    'created_by',
  ];

  protected $casts = [
    'covered_components' => 'array',
    'applicable_terms' => 'array',
    'renewal_criteria' => 'array',
    'coverage_value' => 'decimal:2',
    'awarded_amount' => 'decimal:2',
    'applied_amount' => 'decimal:2',
    'auto_apply' => 'boolean',
    'renewable' => 'boolean',
    'auto_renew' => 'boolean',
    'conditions_met' => 'boolean',
    'award_date' => SafeDateCast::class,
    'effective_date' => SafeDateCast::class,
    'expiry_date' => SafeDateCast::class,
    'last_renewal_date' => SafeDateCast::class,
    'next_renewal_date' => SafeDateCast::class,
    'last_review_date' => SafeDateCast::class,
    'next_review_date' => SafeDateCast::class,
    'approved_at' => SafeDateTimeCast::class,
  ];

  /**
   * Default attribute values - conditions_met defaults to true for new awards
   */
  protected $attributes = [
    'conditions_met' => true,
    'applied_amount' => 0,
  ];

  /**
   * Get status options for dropdowns
   */
  public static function getStatusOptions(): array
  {
    return self::STATUSES;
  }

  // =========================================================================
  // RELATIONSHIPS
  // =========================================================================

  /**
   * Create from a program template
   */
  public static function createFromProgram(
    FinancialAidProgram $program,
    Student             $student,
    User                $creator,
    array               $overrides = []
  ): self
  {
    $data = array_merge([
      'school_id' => $program->school_id,
      'student_id' => $student->id,
      'financial_aid_program_id' => $program->id,
      'name' => $program->name,
      'type' => $program->type,
      'coverage_type' => $program->coverage_type,
      'coverage_value' => $program->coverage_value,
      'covered_components' => $program->covered_components,
      'applicable_terms' => $program->applicable_terms,
      'auto_apply' => $program->auto_apply,
      'renewable' => $program->renewable,
      'auto_renew' => $program->auto_renew,
      'renewal_criteria' => $program->renewal_criteria,
      'status' => $program->requires_approval ? 'pending' : 'approved',
      'award_date' => now()->toDateString(),
      'created_by' => $creator->id,
    ], $overrides);

    if (!$program->requires_approval) {
      $data['approved_by'] = $creator->id;
      $data['approved_at'] = now();
    }

    return self::create($data);
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function program(): BelongsTo
  {
    return $this->belongsTo(FinancialAidProgram::class, 'financial_aid_program_id');
  }

  public function startTerm(): BelongsTo
  {
    return $this->belongsTo(Term::class, 'start_term_id');
  }

  public function endTerm(): BelongsTo
  {
    return $this->belongsTo(Term::class, 'end_term_id');
  }

  public function approver(): BelongsTo
  {
    return $this->belongsTo(User::class, 'approved_by');
  }

  public function creator(): BelongsTo
  {
    return $this->belongsTo(User::class, 'created_by');
  }

  // =========================================================================
  // ACCESSORS
  // =========================================================================

  public function getStatusLabelAttribute(): string
  {
    return self::STATUSES[$this->status] ?? ucfirst($this->status);
  }

  public function getStatusColorAttribute(): string
  {
    return self::STATUS_COLORS[$this->status] ?? '#6b7280';
  }

  public function getTypeLabelAttribute(): string
  {
    return FinancialAidProgram::TYPES[$this->type] ?? ucfirst($this->type);
  }

  public function getTypeColorAttribute(): string
  {
    return FinancialAidProgram::TYPE_COLORS[$this->type] ?? '#6b7280';
  }

  public function getTypeIconAttribute(): string
  {
    return FinancialAidProgram::TYPE_ICONS[$this->type] ?? 'bx-help-circle';
  }

  public function getCoverageDescriptionAttribute(): string
  {
    return match ($this->coverage_type) {
      'percentage' => (0 + $this->coverage_value) . '% of fees',
      'fixed_amount' => 'UGX ' . number_format($this->coverage_value),
      'full' => '100% coverage',
      'specific_components' => 'Selected components',
      default => 'Custom coverage',
    };
  }

  public function getFormattedAwardedAmountAttribute(): ?string
  {
    return $this->awarded_amount ? 'UGX ' . number_format($this->awarded_amount) : null;
  }

  public function getFormattedAppliedAmountAttribute(): string
  {
    return 'UGX ' . number_format($this->applied_amount);
  }

  public function getRemainingAmountAttribute(): float
  {
    if (!$this->awarded_amount) {
      return 0;
    }
    return max(0, $this->awarded_amount - $this->applied_amount);
  }

  public function getFormattedRemainingAmountAttribute(): string
  {
    return 'UGX ' . number_format($this->remaining_amount);
  }

  // =========================================================================
  // QUERY SCOPES
  // =========================================================================

  public function scopeActive($query)
  {
    return $query->where('status', 'active');
  }

  public function scopePending($query)
  {
    return $query->where('status', 'pending');
  }

  public function scopeApproved($query)
  {
    return $query->whereIn('status', ['approved', 'active']);
  }

  public function scopeForStudent($query, int $studentId)
  {
    return $query->where('student_id', $studentId);
  }

  public function scopeOfType($query, string $type)
  {
    return $query->where('type', $type);
  }

  public function scopeAutoApply($query)
  {
    return $query->where('auto_apply', true);
  }

  public function scopeApplicableToTerm($query, int $termId)
  {
    return $query->where(function ($q) use ($termId) {
      $q->whereNull('applicable_terms')
        ->orWhereJsonContains('applicable_terms', $termId);
    });
  }

  public function scopeDueForRenewal($query)
  {
    return $query->where('auto_renew', true)
      ->where('status', 'active')
      ->where('next_renewal_date', '<=', now()->toDateString());
  }

  // =========================================================================
  // STATUS MANAGEMENT
  // =========================================================================

  public function approve(User $approver, ?string $notes = null): bool
  {
    if ($this->status !== 'pending') {
      return false;
    }

    return $this->update([
      'status' => 'approved',
      'approved_by' => $approver->id,
      'approved_at' => now(),
      'approval_notes' => $notes,
    ]);
  }

  public function activate(): bool
  {
    if (!in_array($this->status, ['approved', 'suspended'])) {
      return false;
    }

    return $this->update([
      'status' => 'active',
      'effective_date' => $this->effective_date ?? now()->toDateString(),
    ]);
  }

  public function suspend(?string $reason = null): bool
  {
    if ($this->status !== 'active') {
      return false;
    }

    $notes = $this->notes;
    if ($reason) {
      $notes = ($notes ? $notes . "\n\n" : '') . "[Suspended " . now()->format('Y-m-d') . "]: " . $reason;
    }

    return $this->update([
      'status' => 'suspended',
      'notes' => $notes,
    ]);
  }

  public function revoke(?string $reason = null): bool
  {
    $notes = $this->notes;
    if ($reason) {
      $notes = ($notes ? $notes . "\n\n" : '') . "[Revoked " . now()->format('Y-m-d') . "]: " . $reason;
    }

    return $this->update([
      'status' => 'revoked',
      'notes' => $notes,
    ]);
  }

  public function complete(): bool
  {
    return $this->update([
      'status' => 'completed',
    ]);
  }

  public function markExpired(): bool
  {
    return $this->update([
      'status' => 'expired',
    ]);
  }

  // =========================================================================
  // HELPER METHODS
  // =========================================================================

  /**
   * Check if this aid is applicable to a specific term
   */
  public function isApplicableToTerm(int $termId): bool
  {
    // If no specific terms defined, it's applicable to all
    if (empty($this->applicable_terms)) {
      return true;
    }

    return in_array($termId, $this->applicable_terms);
  }

  /**
   * Check if this aid is currently active and can be applied
   */
  public function canBeApplied(): bool
  {
    if ($this->status !== 'active') {
      return false;
    }

    // expiry_date is already a Carbon instance via SafeDateCast
    if ($this->expiry_date && $this->expiry_date->isPast()) {
      return false;
    }

    if (!$this->conditions_met) {
      return false;
    }

    return true;
  }

  /**
   * Calculate the aid amount for a given fee amount
   */
  public function calculateAidAmount(float $feeAmount, ?array $componentAmounts = null): float
  {
    return match ($this->coverage_type) {
      'percentage' => $feeAmount * ($this->coverage_value / 100),
      'fixed_amount' => min($this->coverage_value, $feeAmount),
      'full' => $feeAmount,
      'specific_components' => $this->calculateComponentCoverage($componentAmounts),
      default => 0,
    };
  }

  /**
   * Calculate coverage for specific components
   */
  protected function calculateComponentCoverage(?array $componentAmounts): float
  {
    if (!$componentAmounts || !$this->covered_components) {
      return 0;
    }

    $total = 0;
    foreach ($this->covered_components as $componentType) {
      if (isset($componentAmounts[$componentType])) {
        $total += $componentAmounts[$componentType];
      }
    }

    return $total;
  }

  /**
   * Get total disbursed amount
   */
  public function getTotalDisbursedAttribute(): float
  {
    return (float)$this->activeDisbursements()->sum('amount');
  }

  public function activeDisbursements(): HasMany
  {
    return $this->disbursements()->where('is_reversed', false);
  }

  public function disbursements(): HasMany
  {
    return $this->hasMany(FinancialAidDisbursement::class, 'student_financial_aid_id');
  }

  /**
   * Check if needs renewal review
   */
  public function needsRenewalReview(): bool
  {
    if (!$this->renewable || !$this->next_renewal_date) {
      return false;
    }

    // next_renewal_date is already a Carbon instance via SafeDateCast
    return $this->next_renewal_date->lte(now());
  }
}
