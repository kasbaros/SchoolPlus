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
