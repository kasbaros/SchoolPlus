<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A receipt for one payment. Numbers are per school, gap-free and never reused;
 * a cancelled receipt keeps its number and is stamped CANCELLED.
 * Issued by App\Services\receipts\ReceiptService.
 */
class Receipt extends Model
{
  protected $guarded = ['id'];

  protected $casts = [
    'amount' => 'decimal:2',
    'excess_amount' => 'decimal:2',
    'balance_after' => 'decimal:2',
    'paid_on' => 'date',
    'issued_at' => 'datetime',
    'cancelled_at' => 'datetime',
    'last_printed_at' => 'datetime',
    'issued_late' => 'boolean',
    'reversal_statement_ids' => 'array',
  ];

  public const METHODS = [
    'cash' => 'Cash',
    'bank' => 'Bank deposit',
    'sacco' => 'Paid at SACCO',
    'msacco' => 'MSACCO mobile',
    'bulk' => 'Bulk upload',
    'other' => 'Other',
  ];

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class)->withoutGlobalScopes();
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class)->withoutGlobalScopes();
  }

  public function receiver(): BelongsTo
  {
    return $this->belongsTo(User::class, 'received_by');
  }

  public function canceller(): BelongsTo
  {
    return $this->belongsTo(User::class, 'cancelled_by');
  }

  public function isCancelled(): bool
  {
    return $this->status === 'cancelled';
  }

  public function getMethodNameAttribute(): string
  {
    return self::METHODS[$this->method] ?? ($this->method_label ?: 'Other');
  }

  /** "Received by" as printed: the user's name, or the channel for API payments. */
  public function getReceivedByNameAttribute(): string
  {
    return $this->received_by_label ?: ($this->receiver?->name ?? '—');
  }
}
