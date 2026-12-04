<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One year-end promotion run for a school. */
class PromotionRun extends Model
{
  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  protected $fillable = [
    'school_id',
    'term_id',
    'from_year',
    'to_year',
    'plan',
    'promoted_count',
    'retained_count',
    'graduated_count',
    'run_by',
    'undone_at',
    'undone_by',
  ];

  protected $casts = [
    'plan' => 'array',
    'undone_at' => 'datetime',
  ];

  public function promotions(): HasMany
  {
    return $this->hasMany(Promotion::class);
  }

  public function runner(): BelongsTo
  {
    return $this->belongsTo(User::class, 'run_by');
  }

  public function undoer(): BelongsTo
  {
    return $this->belongsTo(User::class, 'undone_by');
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function getTotalAttribute(): int
  {
    return (int) $this->promoted_count + (int) $this->retained_count + (int) $this->graduated_count;
  }
}
