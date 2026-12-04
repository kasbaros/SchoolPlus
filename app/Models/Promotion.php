<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
  use HasFactory;

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);

    // S3→S4 and S5→S6 carry subject choices into the new year. A failure is
    // logged and never undoes the promotion.
    static::created(fn(Promotion $promotion) => app(\App\Services\subjects\SubjectPromotionService::class)->safelyHandle($promotion));
  }

  protected $fillable = [
    'student_id',
    'school_id',
    'promotion_run_id',
    'from_class_id',
    'to_class_id',
    'status',
    'promoted_at',
    'academic_year',
  ];

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function fromClass(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'from_class_id');
  }

  public function toClass(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'to_class_id');
  }

  public function run(): BelongsTo
  {
    return $this->belongsTo(PromotionRun::class, 'promotion_run_id');
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

}
