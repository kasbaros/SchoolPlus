<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Casts\SafeDateTimeCast;
use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
  use HasFactory;

  protected $table = 'grading-scales';
  protected $fillable = [
    'student_id', 'class_id', 'teacher_id', 'subject_id', 'subject',
    'grade', 'max_grade', 'min_passing_grade', 'letter_grade', 'gpa_value',
    'grade_type', 'assessment_type', 'assessment_date',
    'grading_period_start', 'grading_period_end', 'academic_year',
    'semester', 'is_final', 'is_published', 'remarks',
    'improvement_areas', 'strengths', 'supporting_document',
    'school_id', 'graded_by', 'verified_by', 'verified_at'
  ];
  protected $casts = [
    'assessment_date' => SafeDateCast::class,
    'grading_period_start' => SafeDateCast::class,
    'grading_period_end' => SafeDateCast::class,
    'verified_at' => SafeDateTimeCast::class,
    'is_final' => 'boolean',
    'is_published' => 'boolean',
    'grade' => 'decimal:2',
    'max_grade' => 'decimal:2',
    'min_passing_grade' => 'decimal:2',
    'gpa_value' => 'decimal:2',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }
}
