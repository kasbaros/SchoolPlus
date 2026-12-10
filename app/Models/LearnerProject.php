<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A learner's integrated UCE project (S3–S4). */
class LearnerProject extends Model
{
  protected $fillable = [
    'school_id', 'student_id', 'class_id', 'cohort_year', 'theme', 'title', 'group_name',
    'supervisor_id', 'stage', 'phase_scores', 'achievement', 'notes', 'assessed_at', 'updated_by',
  ];

  protected $casts = [
    'phase_scores' => 'array',
    'achievement' => 'decimal:2',
    'assessed_at' => 'datetime',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function supervisor(): BelongsTo
  {
    return $this->belongsTo(User::class, 'supervisor_id');
  }

  /** Percent from the phase scores (each out of the top level), or null until every phase is scored. */
  public static function achievementFrom(array $scores): ?float
  {
    $phases = array_keys(config('assessment.o_level.project.phases', []));
    $top = max(array_keys(config('assessment.o_level.project.levels', [4 => ''])));
    if (!$phases) {
      return null;
    }
    $total = 0;
    foreach ($phases as $key) {
      $v = (int) ($scores[$key] ?? 0);
      if ($v < 1) {
        return null;
      }
      $total += $v;
    }
    return round($total / (count($phases) * $top) * 100, 2);
  }
}
