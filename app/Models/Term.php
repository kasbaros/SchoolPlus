<?php


namespace App\Models;

use App\Casts\SafeDateCast;
use App\Models\Scopes\SchoolScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;


class Term extends Model
{
  use HasFactory;
  use \App\Traits\AuditsChanges;

  /** Audit trail settings, read by AuditsChanges. */
  protected array $auditLog = ['name' => 'terms'];

  public static $skipValidation = false;

  protected $fillable = [
    'school_id',
    'start_date',
    'end_date',
    'type',
    'academic_year',
    'is_current',
    'is_provisional'
  ];

  protected $casts = [
    'start_date' => SafeDateCast::class,
    'end_date' => SafeDateCast::class,
    'is_current' => 'boolean',
    'is_provisional' => 'boolean'
  ];

  public static function currentTerm($schoolId)
  {
    return self::where('school_id', $schoolId)
      ->where('is_current', true)
      ->orderBy('end_date', 'desc');
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);

    static::creating(function ($term) {
      // Skip all validation if explicitly disabled (e.g., in tests)
      if (static::$skipValidation) {
        return;
      }

      // Skip validation when running tests to allow creating test data with past dates
      if (!app()->runningUnitTests() && $term->start_date->lt(Carbon::today())) {
        $validator = validator([], []);
        $validator->errors()->add('start_date', 'Start date cannot be in the past for new terms.');
        throw new ValidationException($validator);
      }

      if ($term->end_date->lt($term->start_date)) {
        $validator = validator([], []);
        $validator->errors()->add('end_date', 'End date must be after or equal to start date.');
        throw new ValidationException($validator);
      }

      // Check for duplicate term type in the same academic year
      $duplicateType = static::where('school_id', $term->school_id)
        ->where('academic_year', $term->academic_year)
        ->where('type', $term->type)
        ->exists();

      if ($duplicateType) {
        $validator = validator([], []);
        $validator->errors()->add('type', "A {$term->type} term already exists for academic year {$term->academic_year}.");
        throw new ValidationException($validator);
      }

      // Check maximum 3 terms per academic year
      $termCount = static::where('school_id', $term->school_id)
        ->where('academic_year', $term->academic_year)
        ->count();

      if ($termCount >= 3) {
        $validator = validator([], []);
        $validator->errors()->add('academic_year', "Maximum of 3 terms allowed per academic year. Academic year {$term->academic_year} already has {$termCount} terms.");
        throw new ValidationException($validator);
      }

      $overlapping = static::where('school_id', $term->school_id)
        ->where('academic_year', $term->academic_year)
        ->where(function ($query) use ($term) {
          $query->whereBetween('start_date', [$term->start_date, $term->end_date])
            ->orWhereBetween('end_date', [$term->start_date, $term->end_date])
            ->orWhere(function ($q) use ($term) {
              $q->where('start_date', '<=', $term->start_date)
                ->where('end_date', '>=', $term->end_date);
            });
        })->exists();

      if ($overlapping) {
        $validator = validator([], []);
        $validator->errors()->add('dates', 'The term dates overlap with an existing term.');
        throw new ValidationException($validator);
      }
    });

    static::updating(function ($term) {
      if ($term->end_date->lt($term->start_date)) {
        $validator = validator([], []);
        $validator->errors()->add('end_date', 'End date must be after or equal to start date.');
        throw new ValidationException($validator);
      }

      // Check for duplicate term type in the same academic year (excluding current term)
      $duplicateType = static::where('school_id', $term->school_id)
        ->where('academic_year', $term->academic_year)
        ->where('type', $term->type)
        ->where('id', '!=', $term->id)
        ->exists();

      if ($duplicateType) {
        $validator = validator([], []);
        $validator->errors()->add('type', "A {$term->type} term already exists for academic year {$term->academic_year}.");
        throw new ValidationException($validator);
      }

      // Check maximum 3 terms per academic year (excluding current term if academic year changed)
      if ($term->isDirty('academic_year')) {
        $termCount = static::where('school_id', $term->school_id)
          ->where('academic_year', $term->academic_year)
          ->where('id', '!=', $term->id)
          ->count();

        if ($termCount >= 3) {
          $validator = validator([], []);
          $validator->errors()->add('academic_year', "Maximum of 3 terms allowed per academic year. Academic year {$term->academic_year} already has {$termCount} terms.");
          throw new ValidationException($validator);
        }
      }

      $overlapping = static::where('school_id', $term->school_id)
        ->where('academic_year', $term->academic_year)
        ->where('id', '!=', $term->id)
        ->where(function ($query) use ($term) {
          $query->whereBetween('start_date', [$term->start_date, $term->end_date])
            ->orWhereBetween('end_date', [$term->start_date, $term->end_date])
            ->orWhere(function ($q) use ($term) {
              $q->where('start_date', '<=', $term->start_date)
                ->where('end_date', '>=', $term->end_date);
            });
        })->exists();

      if ($overlapping) {
        $validator = validator([], []);
        $validator->errors()->add('dates', 'The term dates overlap with an existing term.');
        throw new ValidationException($validator);
      }
    });
  }


  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function fees(): HasMany
  {
    return $this->hasMany(Fees::class);
  }

  public function feesStructures(): HasMany
  {
    return $this->hasMany(FeesStructure::class);
  }

  public function scopeCurrentTerm($query, $schoolId)
  {
    return $query->where('school_id', $schoolId)
      ->where('start_date', '<=', today())
      ->where('end_date', '>=', today());
  }

  public function scopeActive(Builder $query): Builder
  {
    return $query->where('end_date', '>=', Carbon::today());
  }

  public function scopeFuture(Builder $query): Builder
  {
    return $query->where('start_date', '>', Carbon::today());
  }

  public function scopePast(Builder $query): Builder
  {
    return $query->where('end_date', '<', Carbon::today());
  }

  public function isActive(): bool
  {
    return $this->end_date->gte(Carbon::today());
  }

  public function save(array $options = [])
  {
    $result = parent::save($options);
    if ($this->wasChanged('is_current')) {
      Cache::forget("current_term_{$this->school_id}");
    }
    return $result;
  }

}
