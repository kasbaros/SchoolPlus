<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;

/** The class teacher's and head teacher's comments on one learner's term report. */
class ReportCardRemark extends Model
{
  protected $fillable = ['school_id', 'student_id', 'term_id', 'class_teacher_comment', 'head_teacher_comment', 'conduct', 'updated_by'];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }
}
