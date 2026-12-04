<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ElectiveRule extends Model
{
  /** O-level defaults: S3–S4 take two electives, three by exception. */
  public const DEFAULTS = [
    ['level' => 13, 'min_electives' => 2, 'max_electives' => 2, 'max_with_exception' => 3],
    ['level' => 14, 'min_electives' => 2, 'max_electives' => 2, 'max_with_exception' => 3],
  ];

  protected $fillable = ['school_id', 'level', 'min_electives', 'max_electives', 'max_with_exception'];

  protected $casts = [
    'level' => 'integer',
    'min_electives' => 'integer',
    'max_electives' => 'integer',
    'max_with_exception' => 'integer',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function scopeForSchool(Builder $q, int $schoolId): Builder
  {
    return $q->withoutGlobalScope(SchoolScope::class)->where('elective_rules.school_id', $schoolId);
  }

  public function getLevelLabelAttribute(): string
  {
    return Subject::CLASS_LEVELS[$this->level]['name'] ?? ('Level ' . $this->level);
  }
}
