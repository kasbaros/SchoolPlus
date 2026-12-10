<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalLine extends Model
{
  protected $fillable = ['journal_entry_id', 'line_no', 'account_id', 'debit', 'credit', 'student_id', 'sponsor_id', 'memo'];

  protected $casts = [
    'debit' => 'decimal:2',
    'credit' => 'decimal:2',
  ];

  public function entry(): BelongsTo
  {
    return $this->belongsTo(JournalEntry::class, 'journal_entry_id')->withoutGlobalScopes();
  }

  public function account(): BelongsTo
  {
    return $this->belongsTo(Account::class)->withoutGlobalScopes()->withTrashed();
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class)->withoutGlobalScopes();
  }
}
