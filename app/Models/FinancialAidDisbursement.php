<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Casts\SafeDateTimeCast;
use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class FinancialAidDisbursement extends Model
{
  use HasFactory;

  protected $fillable = [
    'school_id',
    'student_financial_aid_id',
    'student_id',
    'term_id',
    'student_statement_id',
    'amount',
    'fee_component_id',
    'disbursement_date',
    'reference',
    'notes',
    'is_reversed',
    'reversed_at',
    'reversed_by',
    'reversal_reason',
    'reversal_statement_id',
    'disbursed_by',
  ];

  protected $casts = [
    'amount' => 'decimal:2',
    'disbursement_date' => SafeDateCast::class,
    'is_reversed' => 'boolean',
    'reversed_at' => SafeDateTimeCast::class,
  ];

  /**
   * Create a disbursement with associated statement
   */
  public static function createWithStatement(
    StudentFinancialAid $aid,
    Term                $term,
    float               $amount,
    User                $disburser,
    ?FeeComponent       $component = null,
    ?string             $notes = null
  ): self
  {
    return DB::transaction(function () use ($aid, $term, $amount, $disburser, $component, $notes) {
      $student = $aid->student;
      $reference = 'AID-' . $aid->id . '-' . now()->format('YmdHis');

      // Calculate new balance
      $lastStatement = StudentStatement::where('student_id', $student->id)
        ->orderBy('transaction_date', 'desc')
        ->orderBy('id', 'desc')
        ->first();

      $currentBalance = $lastStatement ? $lastStatement->balance : 0;
      $newBalance = $currentBalance - $amount; // Credit reduces balance

      // Create statement entry
      $statement = StudentStatement::create([
        'school_id' => $student->school_id,
        'student_id' => $student->id,
        'term_id' => $term->id,
        'transaction_date' => now()->toDateString(),
        'transaction_type' => 'credit',
        'category' => $aid->type,
        'amount' => $amount,
        'balance' => $newBalance,
        'description' => "{$aid->name} applied",
        'reference' => $reference,
        'narration' => $notes ?? "Financial aid disbursement: {$aid->name}",
      ]);

      // Create disbursement record
      $disbursement = self::create([
        'school_id' => $student->school_id,
        'student_financial_aid_id' => $aid->id,
        'student_id' => $student->id,
        'term_id' => $term->id,
        'student_statement_id' => $statement->id,
        'amount' => $amount,
        'fee_component_id' => $component?->id,
        'disbursement_date' => now()->toDateString(),
        'reference' => $reference,
        'notes' => $notes,
        'disbursed_by' => $disburser->id,
      ]);

      // Update aid applied amount
      $aid->increment('applied_amount', $amount);

      self::adjustSponsorDisbursed($aid, $amount);

      return $disbursement;
    });
  }

  // =========================================================================
  // RELATIONSHIPS
  // =========================================================================

  /**
   * Get summary by type for a school/term
   */
  public static function getSummaryByType(int $schoolId, ?int $termId = null): array
  {
    $query = self::query()
      ->select('student_financial_aid.type')
      ->selectRaw('COUNT(*) as count')
      ->selectRaw('SUM(financial_aid_disbursements.amount) as total_amount')
      ->join('student_financial_aid', 'financial_aid_disbursements.student_financial_aid_id', '=', 'student_financial_aid.id')
      ->where('financial_aid_disbursements.school_id', $schoolId)
      ->where('financial_aid_disbursements.is_reversed', false)
      ->groupBy('student_financial_aid.type');

    if ($termId) {
      $query->where('financial_aid_disbursements.term_id', $termId);
    }

    return $query->get()->map(function ($item) {
      return [
        'type' => $item->type,
        'label' => FinancialAidProgram::TYPES[$item->type] ?? ucfirst($item->type),
        'color' => FinancialAidProgram::TYPE_COLORS[$item->type] ?? '#6b7280',
        'count' => $item->count,
        'total_amount' => (float)$item->total_amount,
        'formatted_amount' => 'UGX ' . number_format($item->total_amount),
      ];
    })->toArray();
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function studentAid(): BelongsTo
  {
    return $this->belongsTo(StudentFinancialAid::class, 'student_financial_aid_id');
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function statement(): BelongsTo
  {
    return $this->belongsTo(StudentStatement::class, 'student_statement_id');
  }

  public function feeComponent(): BelongsTo
  {
    return $this->belongsTo(FeeComponent::class);
  }

  public function disburser(): BelongsTo
  {
    return $this->belongsTo(User::class, 'disbursed_by');
  }

  // =========================================================================
  // ACCESSORS
  // =========================================================================

  public function reverser(): BelongsTo
  {
    return $this->belongsTo(User::class, 'reversed_by');
  }

  public function reversalStatement(): BelongsTo
  {
    return $this->belongsTo(StudentStatement::class, 'reversal_statement_id');
  }

  public function getFormattedAmountAttribute(): string
  {
    return 'UGX ' . number_format($this->amount);
  }

  public function getStatusAttribute(): string
  {
    return $this->is_reversed ? 'reversed' : 'active';
  }

  // =========================================================================
  // QUERY SCOPES
  // =========================================================================

  public function getStatusLabelAttribute(): string
  {
    return $this->is_reversed ? 'Reversed' : 'Active';
  }

  public function getStatusColorAttribute(): string
  {
    return $this->is_reversed ? '#dc2626' : '#16a34a';
  }

  public function scopeActive($query)
  {
    return $query->where('is_reversed', false);
  }

  public function scopeReversed($query)
  {
    return $query->where('is_reversed', true);
  }

  public function scopeForTerm($query, int $termId)
  {
    return $query->where('term_id', $termId);
  }

  // =========================================================================
  // HELPER METHODS
  // =========================================================================

  public function scopeForStudent($query, int $studentId)
  {
    return $query->where('student_id', $studentId);
  }

  public function scopeForAid($query, int $aidId)
  {
    return $query->where('student_financial_aid_id', $aidId);
  }

  /**
   * Reverse this disbursement
   */
  public function reverse(User $user, string $reason): bool
  {
    if ($this->is_reversed) {
      return false;
    }

    return DB::transaction(function () use ($user, $reason) {
      // Create reversal statement (debit to cancel the credit)
      $reversalStatement = StudentStatement::create([
        'school_id' => $this->school_id,
        'student_id' => $this->student_id,
        // Into the current term: a finished term's balance has already been carried
        // forward, so a reversal written there would never reach what the student owes.
        'term_id' => Term::withoutGlobalScopes()->where('school_id', $this->school_id)->where('is_current', 1)->value('id') ?? $this->term_id,
        'transaction_date' => now()->toDateString(),
        'transaction_type' => 'debit',
        'category' => 'adjustment',
        'amount' => $this->amount,
        'description' => "Reversal: {$this->studentAid->name}",
        'reference' => "REV-{$this->reference}",
        'narration' => $reason,
        'balance' => $this->calculateNewBalance(),
      ]);

      // Update this disbursement
      $this->update([
        'is_reversed' => true,
        'reversed_at' => now(),
        'reversed_by' => $user->id,
        'reversal_reason' => $reason,
        'reversal_statement_id' => $reversalStatement->id,
      ]);

      // Update the student aid applied amount
      $this->studentAid->decrement('applied_amount', $this->amount);

      self::adjustSponsorDisbursed($this->studentAid, -(float) $this->amount);

      return true;
    });
  }

  /**
   * Keeps the sponsor's stored total_disbursed in step with payouts and
   * reversals. Runs inside the caller's transaction.
   */
  protected static function adjustSponsorDisbursed(StudentFinancialAid $aid, float $delta): void
  {
    $sponsorId = FinancialAidProgram::withoutGlobalScopes()
      ->whereKey($aid->financial_aid_program_id)
      ->value('sponsor_id');

    if (!$sponsorId || $delta == 0.0) {
      return;
    }

    $query = FinancialAidSponsor::withoutGlobalScopes()->whereKey($sponsorId);
    $delta > 0
      ? $query->increment('total_disbursed', $delta)
      : $query->update(['total_disbursed' => DB::raw('GREATEST(0, total_disbursed - ' . abs($delta) . ')')]);
  }

  /**
   * Calculate new balance after reversal
   */
  protected function calculateNewBalance(): float
  {
    $lastStatement = StudentStatement::where('student_id', $this->student_id)
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc')
      ->first();

    $currentBalance = $lastStatement ? $lastStatement->balance : 0;

    // Add the amount back (debit increases balance owed)
    return $currentBalance + $this->amount;
  }
}
