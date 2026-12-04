<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubjectCombination extends Model
{
  use SoftDeletes;

  protected $fillable = [
    'school_id', 'code', 'name', 'is_science', 'capacity', 'fee_per_term', 'subsidiary', 'subsidiary_rule_id',
    'subsidiary_overridden', 'override_reason', 'description', 'sort_order', 'is_active', 'created_by',
  ];

  protected $casts = [
    'is_science' => 'boolean',
    'subsidiary_overridden' => 'boolean',
    'is_active' => 'boolean',
    'capacity' => 'integer',
    'fee_per_term' => 'decimal:2',
    'sort_order' => 'integer',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function scopeForSchool(Builder $q, int $schoolId): Builder
  {
    return $q->withoutGlobalScope(SchoolScope::class)->where('subject_combinations.school_id', $schoolId);
  }

  public function scopeActive(Builder $q): Builder
  {
    return $q->where('subject_combinations.is_active', true);
  }

  public function subjects(): BelongsToMany
  {
    return $this->belongsToMany(Subject::class, 'combination_subject', 'combination_id', 'subject_id')
      ->withPivot(['role', 'sort_order'])
      ->withTimestamps()
      ->orderBy('combination_subject.sort_order');
  }

  public function principals(): BelongsToMany
  {
    return $this->subjects()->wherePivot('role', 'principal');
  }

  public function classes(): BelongsToMany
  {
    return $this->belongsToMany(Classes::class, 'class_combination', 'combination_id', 'class_id')
      ->withPivot(['school_id', 'capacity'])
      ->withTimestamps();
  }

  public function students(): HasMany
  {
    return $this->hasMany(Student::class, 'combination_id');
  }

  public function rule(): BelongsTo
  {
    return $this->belongsTo(SubsidiaryRule::class, 'subsidiary_rule_id');
  }

  public function getSubsidiaryLabelAttribute(): string
  {
    return SubsidiaryRule::RESULTS[$this->subsidiary] ?? $this->subsidiary;
  }
}
