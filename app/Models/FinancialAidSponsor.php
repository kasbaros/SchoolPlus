<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class FinancialAidSponsor extends Model
{

  /**
   * Sponsor types
   */
  public const TYPES = [
    'individual' => 'Individual Donor',
    'organization' => 'Organization',
    'government' => 'Government',
    'ngo' => 'NGO/Charity',
    'corporate' => 'Corporate',
    'religious' => 'Religious Organization',
    'other' => 'Other',
  ];

  /**
   * Type colors for UI
   */
  public const TYPE_COLORS = [
    'individual' => '#8b5cf6',   // Purple
    'organization' => '#3b82f6', // Blue
    'government' => '#059669',   // Green
    'ngo' => '#f59e0b',          // Amber
    'corporate' => '#6366f1',    // Indigo
    'religious' => '#ec4899',    // Pink
    'other' => '#6b7280',        // Gray
  ];

  /**
   * Type icons (BoxIcons)
   */
  public const TYPE_ICONS = [
    'individual' => 'bx-user',
    'organization' => 'bx-buildings',
    'government' => 'bx-landmark',
    'ngo' => 'bx-heart',
    'corporate' => 'bx-briefcase',
    'religious' => 'bx-church',
    'other' => 'bx-help-circle',
  ];

  protected $fillable = [
    'school_id',
    'name',
    'code',
    'type',
    'contact_person',
    'email',
    'phone',
    'address',
    'total_committed',
    'total_received',
    'total_allocated',
    'total_disbursed',
    'agreement_start_date',
    'agreement_end_date',
    'agreement_reference',
    'is_active',
    'notes',
    'created_by',
  ];

  protected $casts = [
    'total_committed' => 'decimal:2',
    'total_received' => 'decimal:2',
    'total_allocated' => 'decimal:2',
    'total_disbursed' => 'decimal:2',
    'agreement_start_date' => 'date',
    'agreement_end_date' => 'date',
    'is_active' => 'boolean',
  ];

  /**
   * Get type options for dropdowns
   */
  public static function getTypeOptions(): array
  {
    return self::TYPES;
  }

  // =========================================================================
  // RELATIONSHIPS
  // =========================================================================

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function creator(): BelongsTo
  {
    return $this->belongsTo(User::class, 'created_by');
  }

  public function activePrograms(): HasMany
  {
    return $this->programs()->where('is_active', true);
  }

  public function programs(): HasMany
  {
    return $this->hasMany(FinancialAidProgram::class, 'sponsor_id');
  }

  public function getTypeLabelAttribute(): string
  {
    return self::TYPES[$this->type] ?? ucfirst($this->type);
  }

  public function getTypeColorAttribute(): string
  {
    return self::TYPE_COLORS[$this->type] ?? '#6b7280';
  }

  // =========================================================================
  // ACCESSORS
  // =========================================================================

  public function getTypeIconAttribute(): string
  {
    return self::TYPE_ICONS[$this->type] ?? 'bx-help-circle';
  }

  public function getFormattedCommittedAttribute(): string
  {
    return 'UGX ' . number_format($this->total_committed);
  }

  public function getFormattedReceivedAttribute(): string
  {
    return 'UGX ' . number_format($this->total_received);
  }

  public function getFormattedAllocatedAttribute(): string
  {
    return 'UGX ' . number_format($this->live_allocated);
  }

  /** Memo for live_allocated. */
  protected ?float $liveAllocatedCache = null;

  /**
   * Amount promised to students through this sponsor's programs.
   * A fixed award counts at its awarded amount. A percentage award has no
   * fixed amount, so it counts at what has been applied to fees so far.
   */
  public function getLiveAllocatedAttribute(): float
  {
    if ($this->liveAllocatedCache === null) {
      $programIds = $this->programs()->pluck('id');
      $this->liveAllocatedCache = $programIds->isEmpty() ? 0.0 : (float)StudentFinancialAid::whereIn('financial_aid_program_id', $programIds)
        ->whereIn('status', ['approved', 'active', 'completed'])
        ->sum(DB::raw('COALESCE(awarded_amount, applied_amount)'));
    }

    return $this->liveAllocatedCache;
  }

  public function getFormattedDisbursedAttribute(): string
  {
    return 'UGX ' . number_format($this->live_disbursed);
  }

  /** Memo for live_disbursed, so a page reads it once per sponsor. */
  protected ?float $liveDisbursedCache = null;

  /**
   * Amount actually paid out to students through this sponsor's programs
   * (reversals left out). The stored total_disbursed column is not kept in
   * step with disbursements, so displays use this instead.
   */
  public function getLiveDisbursedAttribute(): float
  {
    if ($this->liveDisbursedCache === null) {
      $programIds = $this->programs()->pluck('id');
      $this->liveDisbursedCache = $programIds->isEmpty() ? 0.0 : (float)FinancialAidDisbursement::where('is_reversed', false)
        ->whereHas('studentAid', fn($q) => $q->whereIn('financial_aid_program_id', $programIds))
        ->sum('amount');
    }

    return $this->liveDisbursedCache;
  }

  /**
   * Available balance (received but not yet allocated)
   */
  public function getAvailableBalanceAttribute(): float
  {
    return max(0, $this->total_received - $this->live_allocated);
  }

  public function getFormattedAvailableBalanceAttribute(): string
  {
    return 'UGX ' . number_format($this->available_balance);
  }

  /**
   * Unallocated funds (allocated but not yet disbursed)
   */
  public function getUnDisbursedAmountAttribute(): float
  {
    return max(0, $this->live_allocated - $this->live_disbursed);
  }

  /**
   * Outstanding commitment (committed but not yet received)
   */
  public function getOutstandingCommitmentAttribute(): float
  {
    return max(0, $this->total_committed - $this->total_received);
  }

  public function getFormattedOutstandingCommitmentAttribute(): string
  {
    return 'UGX ' . number_format($this->outstanding_commitment);
  }

  /**
   * Utilization rate (disbursed / received)
   */
  public function getUtilizationRateAttribute(): float
  {
    if ($this->total_received <= 0) {
      return 0;
    }
    return round(($this->live_disbursed / $this->total_received) * 100, 1);
  }

  /**
   * Collection rate (received / committed)
   */
  public function getCollectionRateAttribute(): float
  {
    if ($this->total_committed <= 0) {
      return 0;
    }
    return round(($this->total_received / $this->total_committed) * 100, 1);
  }

  public function scopeActive($query)
  {
    return $query->where('is_active', true);
  }

  public function scopeOfType($query, string $type)
  {
    return $query->where('type', $type);
  }

  // =========================================================================
  // QUERY SCOPES
  // =========================================================================

  public function scopeWithBalance($query)
  {
    return $query->whereRaw('total_received > total_allocated');
  }

  public function scopeWithOutstandingCommitment($query)
  {
    return $query->whereRaw('total_committed > total_received');
  }

  /**
   * Recalculate totals from contributions and disbursements
   * Call this to fix any inconsistencies
   */
  public function recalculateTotals(): void
  {
    $this->total_committed = $this->commitments()->sum('amount');
    $this->total_received = $this->payments()->sum('amount');

    // Calculate allocated from student awards linked to this sponsor's programs
    $programIds = $this->programs()->pluck('id');
    $this->liveAllocatedCache = null;
    $this->total_allocated = $this->live_allocated;

    // Calculate disbursed
    $this->total_disbursed = FinancialAidDisbursement::whereHas('studentAid', function ($q) use ($programIds) {
      $q->whereIn('financial_aid_program_id', $programIds);
    })
      ->where('is_reversed', false)
      ->sum('amount');

    $this->save();
  }

  public function commitments(): HasMany
  {
    return $this->contributions()->where('contribution_type', 'commitment');
  }

  // =========================================================================
  // FINANCIAL OPERATIONS
  // =========================================================================

  public function contributions(): HasMany
  {
    return $this->hasMany(SponsorContribution::class, 'sponsor_id');
  }

  public function payments(): HasMany
  {
    return $this->contributions()->where('contribution_type', 'payment');
  }

  /**
   * Add a commitment
   */
  public function addCommitment(float $amount): void
  {
    $this->increment('total_committed', $amount);
  }

  /**
   * Record a payment received
   */
  public function recordPayment(float $amount): void
  {
    $this->increment('total_received', $amount);
  }

  /**
   * Record allocation to student
   */
  public function recordAllocation(float $amount): void
  {
    $this->increment('total_allocated', $amount);
  }

  /**
   * Record disbursement
   */
  public function recordDisbursement(float $amount): void
  {
    $this->increment('total_disbursed', $amount);
  }

  /**
   * Reverse a disbursement
   */
  public function reverseDisbursement(float $amount): void
  {
    $this->decrement('total_disbursed', $amount);
  }

  // =========================================================================
  // REPORTING
  // =========================================================================

  /**
   * Check if sponsor has sufficient funds for an allocation
   */
  public function hasSufficientFunds(float $amount): bool
  {
    return $this->available_balance >= $amount;
  }

  /**
   * Get comprehensive financial summary
   */
  public function getFinancialSummary(): array
  {
    return [
      'committed' => [
        'amount' => (float)$this->total_committed,
        'formatted' => $this->formatted_committed,
      ],
      'received' => [
        'amount' => (float)$this->total_received,
        'formatted' => $this->formatted_received,
        'collection_rate' => $this->collection_rate,
      ],
      'allocated' => [
        'amount' => $this->live_allocated,
        'formatted' => $this->formatted_allocated,
      ],
      'disbursed' => [
        'amount' => $this->live_disbursed,
        'formatted' => $this->formatted_disbursed,
        'utilization_rate' => $this->utilization_rate,
      ],
      // Money received that has not been paid out yet (same rule as the reports).
      'available_balance' => [
        'amount' => max(0, (float)$this->total_received - $this->live_disbursed),
        'formatted' => 'UGX ' . number_format(max(0, (float)$this->total_received - $this->live_disbursed)),
      ],
      'outstanding_commitment' => [
        'amount' => $this->outstanding_commitment,
        'formatted' => $this->formatted_outstanding_commitment,
      ],
    ];
  }

  /**
   * Get beneficiary count
   */
  public function getBeneficiaryCountAttribute(): int
  {
    $programIds = $this->programs()->pluck('id');
    return StudentFinancialAid::whereIn('financial_aid_program_id', $programIds)
      ->whereIn('status', ['active', 'completed'])
      ->distinct('student_id')
      ->count('student_id');
  }

  /**
   * Get list of beneficiaries
   */
  public function getBeneficiaries()
  {
    $programIds = $this->programs()->pluck('id');

    return StudentFinancialAid::whereIn('financial_aid_program_id', $programIds)
      ->whereIn('status', ['active', 'completed'])
      ->with(['student', 'program'])
      ->get();
  }

  // =========================================================================
  // STATIC HELPERS
  // =========================================================================

  /**
   * Get contribution history
   */
  public function getContributionHistory()
  {
    return $this->contributions()
      ->with(['receivedBy', 'term'])
      ->orderBy('contribution_date', 'desc')
      ->get();
  }
}
