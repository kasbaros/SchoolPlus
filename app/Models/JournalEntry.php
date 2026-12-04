<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
  public const STATUSES = [
    'draft' => 'Draft',
    'posted' => 'Posted',
    'void' => 'Void',
  ];

  public const SOURCES = [
    'manual' => 'Manual entry',
    'reversal' => 'Reversal',
    'opening' => 'Opening balances',
    'student_statement' => 'Student ledger',
  ];

  protected $fillable = [
    'school_id', 'entry_no', 'entry_date', 'term_id', 'memo', 'reference',
    'source_type', 'source_id', 'status', 'total', 'reverses_id', 'reversed_by_id',
    'posted_at', 'posted_by', 'created_by',
  ];

  protected $casts = [
    'entry_date' => 'date',
    'posted_at' => 'datetime',
    'total' => 'decimal:2',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function scopeForSchool($query, int $schoolId)
  {
    return $query->withoutGlobalScope(SchoolScope::class)->where('journal_entries.school_id', $schoolId);
  }

  public function lines(): HasMany
  {
    return $this->hasMany(JournalLine::class)->orderBy('line_no');
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function reverses(): BelongsTo
  {
    return $this->belongsTo(JournalEntry::class, 'reverses_id')->withoutGlobalScopes();
  }

  public function reversedBy(): BelongsTo
  {
    return $this->belongsTo(JournalEntry::class, 'reversed_by_id')->withoutGlobalScopes();
  }

  public function poster(): BelongsTo
  {
    return $this->belongsTo(User::class, 'posted_by');
  }

  public function creator(): BelongsTo
  {
    return $this->belongsTo(User::class, 'created_by');
  }

  public function isDraft(): bool
  {
    return $this->status === 'draft';
  }

  public function isPosted(): bool
  {
    return $this->status === 'posted';
  }
}
