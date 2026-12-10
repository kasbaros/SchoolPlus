<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A learner's 1–3 score on one topic in one term. */
class TopicScore extends Model
{
  protected $fillable = ['school_id', 'topic_id', 'student_id', 'class_id', 'term_id', 'score', 'entered_by'];

  protected $casts = ['score' => 'integer'];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function topic(): BelongsTo
  {
    return $this->belongsTo(AssessmentTopic::class, 'topic_id');
  }
}
