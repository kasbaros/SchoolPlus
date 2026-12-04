<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Services\accounting\CashReceiptsBookService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class PaymentPlan extends Model
{
  use HasFactory;

  protected $fillable = [
    'school_id',
    'student_id',
    'total_amount',
    'installment_amount',
    'installment_frequency',
    'start_date',
    'end_date',
    'notes',
    'status',
    'amount_paid',
    'payments_made',
    'last_payment_date',
    'next_payment_due',
    'created_by',
    'updated_by',
  ];

  protected $casts = [
    'start_date' => SafeDateCast::class,
    'end_date' => SafeDateCast::class,
    'last_payment_date' => SafeDateCast::class,
    'next_payment_due' => SafeDateCast::class,
    'total_amount' => 'decimal:2',
    'installment_amount' => 'decimal:2',
    'amount_paid' => 'decimal:2',
    'payments_made' => 'integer',
  ];


  protected static function boot()
  {
    parent::boot();

    static::creating(function ($paymentPlan) {
      if (!$paymentPlan->next_payment_due) {
        $paymentPlan->next_payment_due = $paymentPlan->start_date;
      }

      if (!$paymentPlan->end_date) {
        $paymentPlan->end_date = $paymentPlan->calculateEstimatedEndDate();
      }
    });

    static::updating(function ($paymentPlan) {
      if (auth()->check()) {
        $paymentPlan->updated_by = auth()->id();
      }
    });
  }

  public function calculateEstimatedEndDate(): ?Carbon
  {
    if ($this->installment_amount <= 0 || !$this->start_date) {
      return null;
    }

    $totalPayments = ceil($this->total_amount / $this->installment_amount);

    switch ($this->installment_frequency) {
      case 'weekly':
        return $this->start_date->copy()->addWeeks($totalPayments - 1);
      case 'monthly':
        return $this->start_date->copy()->addMonths($totalPayments - 1);
      case 'quarterly':
        return $this->start_date->copy()->addMonths(($totalPayments - 1) * 3);
      default:
        return null;
    }
  }


  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function createdBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'created_by');
  }

  public function updatedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'updated_by');
  }


  public function scopeActive($query)
  {
    return $query->where('status', 'active');
  }

  public function scopeOverdue($query)
  {
    return $query->where('status', 'active')
      ->where('next_payment_due', '<', now()->toDateString());
  }

  public function scopeForSchool($query, $schoolId)
  {
    return $query->where('school_id', $schoolId);
  }


  public function getRemainingAmountAttribute(): float
  {
    return $this->total_amount - $this->amount_paid;
  }

  public function getProgressPercentageAttribute(): int
  {
    if ($this->total_amount <= 0) {
      return 0;
    }

    return (int)round(($this->amount_paid / $this->total_amount) * 100);
  }

  public function getEstimatedPaymentsRemainingAttribute(): int
  {
    if ($this->installment_amount <= 0) {
      return 0;
    }

    return (int)ceil($this->remaining_amount / $this->installment_amount);
  }

  public function getIsOverdueAttribute(): bool
  {
    return $this->status === 'active' &&
      $this->next_payment_due &&
      // Due today is not late yet; matches scopeOverdue (date < today).
      $this->next_payment_due->copy()->startOfDay()->lt(today());
  }

  public function getDaysOverdueAttribute(): int
  {
    if (!$this->is_overdue) {
      return 0;
    }

    return (int) $this->next_payment_due->copy()->startOfDay()->diffInDays(today());
  }

  /**
   * Recompute progress from the student's ledger. Safe to call any number of
   * times: it counts every receipt recorded since the plan was made, so a payment
   * that is added, edited or removed is always reflected.
   */
  public function syncFromPayments(): bool
  {
    if (!in_array($this->status, ['active', 'paused', 'completed'], true) || !$this->created_at) {
      return false;
    }

    $receipts = DB::table('student_statements as ss')
      ->where('ss.student_id', $this->student_id)
      ->where('ss.school_id', $this->school_id)
      ->where('ss.transaction_type', 'credit')
      ->whereRaw(CashReceiptsBookService::receiptSql())
      ->where('ss.created_at', '>=', $this->created_at)
      ->selectRaw("COALESCE(SUM(ss.amount), 0) AS paid,
        SUM(UPPER(COALESCE(ss.reference, '')) NOT LIKE '%\\_EXCESS') AS receipts,
        MAX(ss.transaction_date) AS last_date")
      ->first();

    $this->amount_paid = (float) $receipts->paid;
    $this->payments_made = (int) $receipts->receipts;
    $this->last_payment_date = $receipts->last_date ? Carbon::parse($receipts->last_date) : null;

    if ($this->amount_paid >= (float) $this->total_amount) {
      $this->status = 'completed';
      $this->end_date = $this->end_date ?: ($this->last_payment_date ?: today());
      $this->next_payment_due = null;
    } else {
      if ($this->status === 'completed') {
        // A receipt was reversed after the plan finished: reopen it.
        $this->status = 'active';
        $this->end_date = null;
      }
      $this->next_payment_due = $this->calculateNextPaymentDate();
    }

    return $this->isDirty() ? $this->save() : true;
  }

  /** Re-sync every open plan a student has. */
  public static function syncForStudent(int $studentId): void
  {
    static::query()
      ->where('student_id', $studentId)
      ->whereIn('status', ['active', 'paused', 'completed'])
      ->get()
      ->each->syncFromPayments();
  }

  /**
   * The due date of the first installment not yet covered. Paying early or
   * paying more than one installment moves it forward; paying late does not.
   */
  public function calculateNextPaymentDate(): ?Carbon
  {
    if (!$this->start_date || (float) $this->installment_amount <= 0) {
      return null;
    }

    $covered = (int) floor(((float) $this->amount_paid + 0.005) / (float) $this->installment_amount);
    $start = Carbon::parse($this->start_date)->startOfDay();

    return match ($this->installment_frequency) {
      'weekly' => $start->addWeeks($covered),
      'monthly' => $start->addMonthsNoOverflow($covered),
      'quarterly' => $start->addMonthsNoOverflow($covered * 3),
      default => null,
    };
  }

  public function pause(?string $reason = null): bool
  {
    $this->status = 'paused';
    if ($reason) {
      $this->notes = ($this->notes ? $this->notes . "\n\n" : '') . "Paused: " . $reason;
    }

    return $this->save();
  }

  public function resume(): bool
  {
    $this->status = 'active';
    $this->next_payment_due = $this->calculateNextPaymentDate();

    return $this->save();
  }

  public function cancel(?string $reason = null): bool
  {
    $this->status = 'cancelled';
    $this->next_payment_due = null;

    if ($reason) {
      $this->notes = ($this->notes ? $this->notes . "\n\n" : '') . "Cancelled: " . $reason;
    }

    return $this->save();
  }
}
