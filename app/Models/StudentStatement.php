<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


class StudentStatement extends Model
{
  use HasFactory;
  use \App\Traits\AuditsChanges;

  /** Audit trail settings, read by AuditsChanges. */
  protected array $auditLog = ['name' => 'payments', 'except' => ['balance'], 'needs_user' => true];

  /**
   * Transaction categories for classification
   */
  /**
   * Reference prefixes of fee adjustments: a debit raises what the term owes, a credit
   * reduces it. They are never money received. This is the one list the fee
   * calculation, the ledger posting and receipts all read, so a new kind of
   * adjustment only has to be added here. fees:check-drift reports any debit whose
   * reference the fee calculation does not recognise.
   */
  public const ADJUSTMENT_PREFIXES = [
    'FEES_ADJUSTMENT_',
    'BULK_FEES_ADJUSTMENT_',
    'BULK_ADJUSTMENT_CUSTOM',
    'CUSTOM_ADJUSTMENT_',
    'FEES_STRUCTURE_ADJUSTMENT_',
  ];

  /** Debit references the fee calculation counts: billing, carry-over, adjustments, aid reversals. */
  public const COUNTED_DEBIT_PREFIXES = [
    'TERM_FEES_', 'TERM_TRANSITION_', 'BULK_UPLOAD_FEES', 'REV-AID-', 'REVERSAL_',
  ];

  public static function isAdjustment(?string $reference): bool
  {
    foreach (self::ADJUSTMENT_PREFIXES as $p) {
      if (str_starts_with(strtoupper((string) $reference), $p)) {
        return true;
      }
    }
    return false;
  }

  /** Limit a query to adjustment rows. */
  public static function whereAdjustment($query)
  {
    return $query->where(function ($q) {
      foreach (self::ADJUSTMENT_PREFIXES as $p) {
        $q->orWhere('reference', 'like', $p . '%');
      }
    });
  }

  /** Leave adjustment rows out of a query. */
  public static function whereNotAdjustment($query)
  {
    foreach (self::ADJUSTMENT_PREFIXES as $p) {
      $query->where('reference', 'not like', $p . '%');
    }
    return $query;
  }

  public const CATEGORIES = [
    'fee_charge' => 'Fee Charge',
    'payment' => 'Payment',
    'scholarship' => 'Scholarship',
    'bursary' => 'Bursary',
    'discount' => 'Discount',
    'waiver' => 'Fee Waiver',
    'sponsorship' => 'Sponsorship',
    'refund' => 'Refund',
    'adjustment' => 'Adjustment',
    'carried_forward' => 'Carried Forward',
    'other' => 'Other',
  ];

  /**
   * Category colors for UI
   */
  public const CATEGORY_COLORS = [
    'fee_charge' => '#dc2626',      // Red (debit)
    'payment' => '#16a34a',         // Green
    'scholarship' => '#7c3aed',     // Purple
    'bursary' => '#2563eb',         // Blue
    'discount' => '#16a34a',        // Green
    'waiver' => '#ea580c',          // Orange
    'sponsorship' => '#0891b2',     // Cyan
    'refund' => '#d97706',          // Amber
    'adjustment' => '#6b7280',      // Gray
    'carried_forward' => '#64748b', // Slate
    'other' => '#9ca3af',           // Light Gray
  ];

  /**
   * Categories that represent credits (reduce balance)
   */
  public const CREDIT_CATEGORIES = [
    'payment',
    'scholarship',
    'bursary',
    'discount',
    'waiver',
    'sponsorship',
  ];

  /**
   * Categories that represent debits (increase balance)
   */
  public const DEBIT_CATEGORIES = [
    'fee_charge',
    'carried_forward',
  ];

  protected $fillable = [
    'student_id',
    'transaction_date',
    'transaction_type',
    'category',
    'description',
    'amount',
    'balance',
    'narration',
    'reference',
    'school_id',
    'term_id',
  ];

  protected $casts = [
    'transaction_date' => SafeDateCast::class,
    'amount' => 'decimal:2',
    'balance' => 'decimal:2',
  ];

  protected $attributes = [
    'category' => 'other',
  ];

  /**
   * Get category options for dropdowns
   */
  public static function getCategoryOptions(): array
  {
    return self::CATEGORIES;
  }

  // =========================================================================
  // RELATIONSHIPS
  // =========================================================================

  /**
   * Infer transaction type from category
   */
  public static function inferTransactionType(string $category): string
  {
    if (self::isCreditCategory($category)) {
      return 'credit';
    }
    if (self::isDebitCategory($category)) {
      return 'debit';
    }
    return 'debit'; // Default to debit for unknown categories
  }

  /**
   * Check if category is a credit type
   */
  public static function isCreditCategory(string $category): bool
  {
    return in_array($category, self::CREDIT_CATEGORIES);
  }

  /**
   * Check if category is a debit type
   */
  public static function isDebitCategory(string $category): bool
  {
    return in_array($category, self::DEBIT_CATEGORIES);
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);

    // Stamp the row's kind once the column exists (see LedgerKind). Bulk inserts
    // skip this; `php artisan ledger:fill-kinds --write` catches those.
    static::saving(function (self $line) {
      if (!self::hasKindColumn()) {
        return;
      }
      if ($line->kind === null || $line->isDirty(['reference', 'transaction_type', 'description'])) {
        $line->kind = \App\Support\LedgerKind::classify((string) $line->transaction_type, $line->reference, $line->description);
      }
    });
  }

  private static ?bool $kindColumn = null;

  /** Whether the kind column has been added yet (checked once per process). */
  public static function hasKindColumn(): bool
  {
    return self::$kindColumn ??= \Illuminate\Support\Facades\Schema::hasColumn('student_statements', 'kind');
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  // =========================================================================
  // ACCESSORS
  // =========================================================================

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class, 'term_id');
  }

  public function allocations(): HasMany
  {
    return $this->hasMany(PaymentAllocation::class, 'statement_id');
  }

  /**
   * Get the financial aid disbursement that created this statement (if any)
   */
  public function financialAidDisbursement(): HasOne
  {
    return $this->hasOne(FinancialAidDisbursement::class, 'student_statement_id');
  }

  /**
   * Get reversals that reference this statement
   */
  public function reversals(): HasMany
  {
    return $this->hasMany(FinancialAidDisbursement::class, 'reversal_statement_id');
  }

  public function getCategoryLabelAttribute(): string
  {
    return self::CATEGORIES[$this->category] ?? ucfirst($this->category ?? 'other');
  }

  // =========================================================================
  // QUERY SCOPES
  // =========================================================================

  public function getCategoryColorAttribute(): string
  {
    return self::CATEGORY_COLORS[$this->category] ?? '#9ca3af';
  }

  public function getFormattedAmountAttribute(): string
  {
    $prefix = $this->transaction_type === 'credit' ? '-' : '+';
    return $prefix . ' UGX ' . number_format($this->amount);
  }

  public function getFormattedBalanceAttribute(): string
  {
    return 'UGX ' . number_format($this->balance);
  }

  public function getIsFinancialAidAttribute(): bool
  {
    return in_array($this->category, ['scholarship', 'bursary', 'discount', 'waiver', 'sponsorship']);
  }

  public function scopeCredits($query)
  {
    return $query->where('transaction_type', 'credit');
  }

  public function scopeDebits($query)
  {
    return $query->where('transaction_type', 'debit');
  }

  public function scopeOfCategory($query, string $category)
  {
    return $query->where('category', $category);
  }

  public function scopeFinancialAid($query)
  {
    return $query->whereIn('category', ['scholarship', 'bursary', 'discount', 'waiver', 'sponsorship']);
  }

  // =========================================================================
  // HELPER METHODS
  // =========================================================================

  public function scopePayments($query)
  {
    return $query->where('category', 'payment');
  }

  public function scopeFeeCharges($query)
  {
    return $query->where('category', 'fee_charge');
  }

  public function scopeForTerm($query, int $termId)
  {
    return $query->where('term_id', $termId);
  }

  public function scopeForStudent($query, int $studentId)
  {
    return $query->where('student_id', $studentId);
  }
}
