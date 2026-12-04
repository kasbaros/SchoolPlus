<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectChangeRequest extends Model
{
  public const TYPES = [
    'add' => 'Add subject',
    'drop' => 'Drop subject',
    'swap' => 'Swap subject',
    'combination' => 'Change combination',
  ];

  protected $fillable = [
    'school_id', 'student_id', 'academic_year', 'type', 'from_subject_id', 'to_subject_id',
    'from_combination_id', 'to_combination_id', 'reason', 'effective_date', 'status',
    'requested_by', 'reviewed_by', 'reviewed_at', 'review_note',
  ];

  protected $casts = ['effective_date' => 'date', 'reviewed_at' => 'datetime'];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function scopePending(Builder $q): Builder
  {
    return $q->where('subject_change_requests.status', 'pending');
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function fromSubject(): BelongsTo
  {
    return $this->belongsTo(Subject::class, 'from_subject_id');
  }

  public function toSubject(): BelongsTo
  {
    return $this->belongsTo(Subject::class, 'to_subject_id');
  }

  public function fromCombination(): BelongsTo
  {
    return $this->belongsTo(SubjectCombination::class, 'from_combination_id');
  }

  public function toCombination(): BelongsTo
  {
    return $this->belongsTo(SubjectCombination::class, 'to_combination_id');
  }

  public function requester(): BelongsTo
  {
    return $this->belongsTo(User::class, 'requested_by');
  }

  public function reviewer(): BelongsTo
  {
    return $this->belongsTo(User::class, 'reviewed_by');
  }
}
