<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SubsidiaryRule extends Model
{
  public const CONDITIONS = [
    'has_principal_math' => 'Takes Principal Mathematics',
    'is_science' => 'Is a science combination',
    'has_economics' => 'Takes Economics',
    'otherwise' => 'Any other combination',
  ];

  public const RESULTS = [
    'sub_ict' => 'Subsidiary ICT',
    'sub_math' => 'Subsidiary Mathematics',
    'choice' => 'Student chooses',
  ];

  /** The UNEB default, seeded per school in this order. */
  public const DEFAULTS = [
    ['condition' => 'has_principal_math', 'result' => 'sub_ict'],
    ['condition' => 'is_science', 'result' => 'sub_math'],
    ['condition' => 'has_economics', 'result' => 'sub_math'],
    ['condition' => 'otherwise', 'result' => 'choice'],
  ];

  protected $fillable = ['school_id', 'condition', 'result', 'sort_order', 'is_active'];

  protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function scopeForSchool(Builder $q, int $schoolId): Builder
  {
    return $q->withoutGlobalScope(SchoolScope::class)->where('subsidiary_rules.school_id', $schoolId);
  }

  public function getConditionLabelAttribute(): string
  {
    return self::CONDITIONS[$this->condition] ?? $this->condition;
  }

  public function getResultLabelAttribute(): string
  {
    return self::RESULTS[$this->result] ?? $this->result;
  }
}
