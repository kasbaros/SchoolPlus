<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentSubject extends Model
{
  protected $fillable = [
    'school_id', 'student_id', 'subject_id', 'class_id', 'combination_id', 'academic_year',
    'source', 'status', 'enrolled_at', 'dropped_at', 'change_request_id', 'created_by',
  ];

  protected $casts = ['enrolled_at' => 'date', 'dropped_at' => 'date'];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function scopeActive(Builder $q): Builder
  {
    return $q->where('student_subjects.status', 'active');
  }

  public function scopeForYear(Builder $q, string $year): Builder
  {
    return $q->where('student_subjects.academic_year', $year);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function subject(): BelongsTo
  {
    return $this->belongsTo(Subject::class);
  }

  public function combination(): BelongsTo
  {
    return $this->belongsTo(SubjectCombination::class, 'combination_id');
  }
}
