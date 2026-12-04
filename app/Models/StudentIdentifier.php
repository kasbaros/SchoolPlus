<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentIdentifier extends Model
{
  protected $fillable = [
    'student_id', 'school_id', 'type', 'code', 'source',
    'active', 'metadata', 'preferred_display'
  ];

  public function student()
  {
    return $this->belongsTo(Student::class);
  }

  public function school()
  {
    return $this->belongsTo(School::class);
  }
}
