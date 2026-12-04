<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SponsorContribution extends Model
{
  use HasFactory;

  /**
   * Contribution types
   */
  public const CONTRIBUTION_TYPES = [
    'commitment' => 'Commitment/Pledge',
    'payment' => 'Payment Received',
  ];

  /**
   * Payment methods
   */
  public const PAYMENT_METHODS = [
    'bank_transfer' => 'Bank Transfer',
    'cheque' => 'Cheque',
    'cash' => 'Cash',
    'mobile_money' => 'Mobile Money',
    'other' => 'Other',
  ];

  protected $fillable = [
    'school_id',
    'sponsor_id',
    'financial_aid_program_id',
    'contribution_type',
    'amount',
    'currency',
    'contribution_date',
    'payment_method',
    'reference_number',
    'bank_name',
    'account_number',
    'academic_year',
    'term_id',
    'receipt_number',
    'attachment_path',
    'description',
    'notes',
    'is_fulfilled',
    'fulfilled_amount',
    'received_by',
  ];

  protected $casts = [
    'amount' => 'decimal:2',
    'fulfilled_amount' => 'decimal:2',
    'contribution_date' => SafeDateCast::class,
    'is_fulfilled' => 'boolean',
  ];

  /**
   * Get contribution type options for dropdowns
   */
  public static function getContributionTypeOptions(): array
  {
    return self::CONTRIBUTION_TYPES;
  }

  // =========================================================================
  // RELATIONSHIPS
  // =========================================================================

  /**
   * Get payment method options for dropdowns
   */
  public static function getPaymentMethodOptions(): array
  {
    return self::PAYMENT_METHODS;
  }

  /**
   * Get summary by sponsor for a school
   */
  public static function getSummaryBySponsor(int $schoolId, ?string $academicYear = null): array
  {
    $query = self::query()
      ->select('sponsor_id')
      ->selectRaw("SUM(CASE WHEN contribution_type = 'commitment' THEN amount ELSE 0 END) as total_committed")
      ->selectRaw("SUM(CASE WHEN contribution_type = 'payment' THEN amount ELSE 0 END) as total_received")
      ->where('school_id', $schoolId)
      ->groupBy('sponsor_id')
      ->with('sponsor:id,name,code,type');

    if ($academicYear) {
      $query->where('academic_year', $academicYear);
    }

    return $query->get()->map(function ($item) {
      return [
        'sponsor_id' => $item->sponsor_id,
        'sponsor_name' => $item->sponsor->name ?? 'Unknown',
        'sponsor_code' => $item->sponsor->code ?? null,
        'sponsor_type' => $item->sponsor->type ?? null,
        'total_committed' => (float)$item->total_committed,
        'total_received' => (float)$item->total_received,
        'formatted_committed' => 'UGX ' . number_format($item->total_committed),
        'formatted_received' => 'UGX ' . number_format($item->total_received),
      ];
    })->toArray();
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);

    // Update sponsor totals when contribution is created
    static::created(function (SponsorContribution $contribution) {
      $contribution->updateSponsorTotals('add');
    });

    // Update sponsor totals when contribution is deleted
    static::deleted(function (SponsorContribution $contribution) {
      $contribution->updateSponsorTotals('subtract');
    });

    // Handle updates
    static::updated(function (SponsorContribution $contribution) {
      if ($contribution->wasChanged('amount') || $contribution->wasChanged('contribution_type')) {
        // Recalculate sponsor totals
        $contribution->sponsor->recalculateTotals();
      }
    });
  }

  /**
   * Update sponsor totals when contribution changes
   */
  protected function updateSponsorTotals(string $operation): void
  {
    if (!$this->sponsor) {
      return;
    }

    $amount = $this->amount;

    if ($operation === 'subtract') {
      $amount = -$amount;
    }

    if ($this->contribution_type === 'commitment') {
      $this->sponsor->increment('total_committed', $amount);
    } else {
      $this->sponsor->increment('total_received', $amount);
    }
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  // =========================================================================
  // ACCESSORS
  // =========================================================================

  public function sponsor(): BelongsTo
  {
    return $this->belongsTo(FinancialAidSponsor::class, 'sponsor_id');
  }

  public function program(): BelongsTo
  {
    return $this->belongsTo(FinancialAidProgram::class, 'financial_aid_program_id');
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function receivedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'received_by');
  }

  public function getContributionTypeLabelAttribute(): string
  {
    return self::CONTRIBUTION_TYPES[$this->contribution_type] ?? ucfirst($this->contribution_type);
  }

  public function getPaymentMethodLabelAttribute(): string
  {
    if (!$this->payment_method) {
      return '-';
    }
    return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst($this->payment_method);
  }

  public function getFormattedAmountAttribute(): string
  {
    return $this->currency . ' ' . number_format($this->amount);
  }

  public function getIsCommitmentAttribute(): bool
  {
    return $this->contribution_type === 'commitment';
  }

  // =========================================================================
  // QUERY SCOPES
  // =========================================================================

  public function getIsPaymentAttribute(): bool
  {
    return $this->contribution_type === 'payment';
  }

  /**
   * For commitments: remaining amount to be fulfilled
   */
  public function getRemainingAmountAttribute(): float
  {
    if (!$this->is_commitment) {
      return 0;
    }
    return max(0, $this->amount - $this->fulfilled_amount);
  }

  public function getFormattedRemainingAmountAttribute(): string
  {
    return $this->currency . ' ' . number_format($this->remaining_amount);
  }

  /**
   * For commitments: fulfillment percentage
   */
  public function getFulfillmentPercentageAttribute(): float
  {
    if (!$this->is_commitment || $this->amount <= 0) {
      return 0;
    }
    return round(($this->fulfilled_amount / $this->amount) * 100, 1);
  }

  public function scopeCommitments($query)
  {
    return $query->where('contribution_type', 'commitment');
  }

  public function scopePayments($query)
  {
    return $query->where('contribution_type', 'payment');
  }

  public function scopeForSponsor($query, int $sponsorId)
  {
    return $query->where('sponsor_id', $sponsorId);
  }

  // =========================================================================
  // HELPER METHODS
  // =========================================================================

  public function scopeForAcademicYear($query, string $year)
  {
    return $query->where('academic_year', $year);
  }

  public function scopeForTerm($query, int $termId)
  {
    return $query->where('term_id', $termId);
  }

  public function scopeUnfulfilled($query)
  {
    return $query->where('contribution_type', 'commitment')
      ->where('is_fulfilled', false);
  }

  // =========================================================================
  // STATIC HELPERS
  // =========================================================================

  public function scopeInDateRange($query, $startDate, $endDate)
  {
    return $query->whereBetween('contribution_date', [$startDate, $endDate]);
  }

  /**
   * Create a payment contribution linked to this commitment
   */
  public function createPayment(array $data): self
  {
    if (!$this->is_commitment) {
      throw new RuntimeException('Can only create payments from commitments.');
    }

    return DB::transaction(function () use ($data) {
      // Create the payment
      $payment = self::create([
        'school_id' => $this->school_id,
        'sponsor_id' => $this->sponsor_id,
        'financial_aid_program_id' => $this->financial_aid_program_id,
        'contribution_type' => 'payment',
        'amount' => $data['amount'],
        'currency' => $this->currency,
        'contribution_date' => $data['contribution_date'] ?? now()->toDateString(),
        'payment_method' => $data['payment_method'] ?? null,
        'reference_number' => $data['reference_number'] ?? null,
        'bank_name' => $data['bank_name'] ?? null,
        'account_number' => $data['account_number'] ?? null,
        'academic_year' => $this->academic_year,
        'term_id' => $data['term_id'] ?? $this->term_id,
        'receipt_number' => $data['receipt_number'] ?? null,
        'attachment_path' => $data['attachment_path'] ?? null,
        'description' => $data['description'] ?? "Payment against commitment #{$this->id}",
        'notes' => $data['notes'] ?? null,
        'received_by' => $data['received_by'],
      ]);

      // Update this commitment's fulfilled amount
      $this->recordPaymentAgainstCommitment($data['amount']);

      return $payment;
    });
  }

  /**
   * Record payment against a commitment
   */
  public function recordPaymentAgainstCommitment(float $amount): void
  {
    if (!$this->is_commitment) {
      throw new RuntimeException('Can only record payments against commitments.');
    }

    $this->increment('fulfilled_amount', $amount);

    // Check if fully fulfilled
    if ($this->fulfilled_amount >= $this->amount) {
      $this->update(['is_fulfilled' => true]);
    }
  }
}
