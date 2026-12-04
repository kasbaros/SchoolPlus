<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use App\Services\fees\FeesCacheService;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

class Fees extends Model
{
  use HasFactory;
  use \App\Traits\AuditsChanges;

  /** Audit trail settings, read by AuditsChanges. */
  protected array $auditLog = ['name' => 'fees', 'needs_user' => true];

  protected $fillable = [
    'school_id',
    'student_id',
    'fees_structure_id',
    'amount_paid',
    'amount_due',
    'expected_amount',
    'excess_amount',
    'payment_date',
    'term_id'
  ];


  protected static function booted()
  {
    static::addGlobalScope(new SchoolScope);

    static::saved(function ($fees) {
      try {
        // Use optimized cache clearing
        app(FeesCacheService::class)->clearTransactionRelatedCaches(
          $fees->school_id,
          $fees->student_id,
          'model_update'
        );
      } catch (Exception $e) {
        Log::error('Error clearing cache after fees update', [
          'error' => $e->getMessage(),
          'school_id' => $fees->school_id,
          'student_id' => $fees->student_id,
        ]);
      }
    });
  }


  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function feesStructure(): BelongsTo
  {
    return $this->belongsTo(FeesStructure::class);
  }

  public function studentStatements(): HasMany
  {
    return $this->hasMany(StudentStatement::class, 'student_id', 'student_id');
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function applyTransaction($transactionType, $amount): void
  {
    try {
      Log::info('Applying transaction in model', [
        'transactionType' => $transactionType,
        'amount' => $amount,
        'studentId' => $this->student_id
      ]);

      $isDebit = true;
      $narration = ucfirst($transactionType);

      $transactionDescriptions = [
        'uniform_fee' => 'School uniform charge',
        'development_fee' => 'Development fee charge',
        'functional_fee' => 'Functional fees charge',
        'bus_contribution' => 'Bus contribution fee',
        'bursary' => 'Bursary award to student',
        'exemptions' => 'Payment exemptions granted',
        'fees_discount' => 'Discount on fees',
        'waiver' => 'Fees waiver',
      ];

      $description = $transactionDescriptions[$transactionType] ?? ucfirst($transactionType);

      switch ($transactionType) {
        case 'uniform_fee':
        case 'development_fee':
        case 'functional_fee':
        case 'bus_contribution':
          $this->expected_amount += $amount;
          $isDebit = true;
          break;
        case 'bursary':
        case 'exemptions':
        case 'fees_discount':
        case 'waiver':
          $this->expected_amount -= $amount;
          $isDebit = false;
          break;
        default:
          $narration = 'Miscellaneous Transaction';
          $description = 'Miscellaneous description';
          break;
      }

      $this->save();

      Log::info('Transaction applied, saving student statement');

      $balance = $this->calculateBalance();
      $transactionTypeForStatement = $isDebit ? 'debit' : 'credit';

      StudentStatement::create([
        'school_id' => $this->school_id,
        'student_id' => $this->student_id,
        'transaction_date' => now(),
        'transaction_type' => $transactionTypeForStatement,
        'amount' => $amount,
        'balance' => $balance,
        'narration' => $narration,
        'description' => $description
      ]);

      Log::info('Student statement recorded');
    } catch (Exception $e) {
      Log::error('Error applying transaction in model', [
        'error' => $e->getMessage(),
        'transactionType' => $transactionType,
        'amount' => $amount,
        'studentId' => $this->student_id
      ]);

      throw $e;
    }
  }


  protected function calculateBalance(): float
  {
    return $this->expected_amount - $this->amount_paid;
  }


  public function recordPayment(float $amount): void
  {
    try {
      Log::info('Recording payment in model', [
        'amount' => $amount,
        'studentId' => $this->student_id
      ]);

      $this->amount_paid += $amount;

      if ($this->amount_paid > $this->expected_amount) {
        $this->excess_amount = $this->amount_paid - $this->expected_amount;
        $this->amount_due = 0;
      } else {
        $this->amount_due = $this->expected_amount - $this->amount_paid;
        $this->excess_amount = 0;
      }

      $this->save();

      Log::info('Payment recorded, saving student statements');

      $balance = $this->calculateBalance();

      StudentStatement::create([
        'school_id' => $this->school_id,
        'student_id' => $this->student_id,
        'transaction_date' => now(),
        'transaction_type' => 'credit',
        'amount' => $amount,
        'balance' => $balance,
        'narration' => 'Fees Payment',
      ]);

      StudentStatement::create([
        'school_id' => $this->school_id,
        'student_id' => $this->student_id,
        'transaction_date' => now(),
        'transaction_type' => 'debit',
        'amount' => $amount,
        'balance' => $balance,
        'narration' => 'Fees Payment',
      ]);

      Log::info('Student statements recorded');
    } catch (Exception $e) {
      Log::error('Error recording payment in model', [
        'error' => $e->getMessage(),
        'amount' => $amount,
        'studentId' => $this->student_id
      ]);

      throw $e;
    }
  }

  public function archive()
  {
    $history = TermFeesHistory::create([
      'student_id' => $this->student_id,
      'term_id' => $this->term_id,
      'school_id' => $this->school_id,
      'fees_structure_id' => $this->fees_structure_id,
      'amount_paid' => $this->amount_paid,
      'amount_due' => $this->amount_due,
      'expected_amount' => $this->expected_amount,
      'excess_amount' => $this->excess_amount,
      'payment_date' => $this->payment_date,
      'term_type' => $this->term->type ?? null,
      'academic_year' => $this->term->academic_year ?? null,
    ]);

    $this->delete();

    return $history;
  }
}
