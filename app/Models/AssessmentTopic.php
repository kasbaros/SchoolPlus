<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A topic a school teaches in one subject, class (S1–S4) and term. */
class AssessmentTopic extends Model
{
  protected $fillable = ['school_id', 'subject_id', 'class_level', 'term_number', 'name', 'sort_order'];

  protected $casts = [
    'class_level' => 'integer',
    'term_number' => 'integer',
    'sort_order' => 'integer',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function subject(): BelongsTo
  {
    return $this->belongsTo(Subject::class);
  }

  public function scores(): HasMany
  {
    return $this->hasMany(TopicScore::class, 'topic_id');
  }
}
