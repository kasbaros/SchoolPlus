<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherAssignment extends Model
{
  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  protected $fillable = [
    'school_id',
    'teacher_id',
    'class_id',
    'subject_id',
    'academic_year',
    'status'
  ];

  public function teacher(): BelongsTo
  {
    return $this->belongsTo(Teacher::class);
  }

  public function subject(): BelongsTo
  {
    return $this->belongsTo(Subject::class);
  }

  public function class(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'class_id');
  }
}
