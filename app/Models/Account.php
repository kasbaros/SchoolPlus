<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
  use SoftDeletes;

  public const TYPES = [
    'asset' => 'Assets',
    'liability' => 'Liabilities',
    'equity' => 'Equity',
    'income' => 'Income',
    'expense' => 'Expenses',
  ];

  /** The side that increases each type. */
  public const NORMAL_BALANCE = [
    'asset' => 'debit',
    'liability' => 'credit',
    'equity' => 'credit',
    'income' => 'credit',
    'expense' => 'debit',
  ];

  protected $fillable = [
    'school_id', 'code', 'name', 'type', 'parent_id', 'normal_balance',
    'description', 'is_system', 'is_active', 'created_by',
  ];

  protected $casts = [
    'is_system' => 'boolean',
    'is_active' => 'boolean',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  /** Explicit school filter that does not depend on the session tenant. */
  public function scopeForSchool($query, int $schoolId)
  {
    return $query->withoutGlobalScope(SchoolScope::class)->where('accounts.school_id', $schoolId);
  }

  public function parent(): BelongsTo
  {
    return $this->belongsTo(Account::class, 'parent_id');
  }

  public function children(): HasMany
  {
    return $this->hasMany(Account::class, 'parent_id');
  }

  /** Ids of this account and everything nested under it (to stop a parent loop). */
  public function selfAndDescendantIds(): array
  {
    $ids = [$this->id];
    $frontier = [$this->id];
    while ($frontier) {
      $frontier = static::withoutGlobalScopes()->where('school_id', $this->school_id)
        ->whereIn('parent_id', $frontier)->pluck('id')->all();
      $frontier = array_diff($frontier, $ids);
      $ids = array_merge($ids, $frontier);
    }
    return $ids;
  }
}
