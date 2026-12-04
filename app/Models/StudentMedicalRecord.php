<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentMedicalRecord extends Model
{
  use HasFactory;

  protected $fillable = [
    'school_id',
    'student_id',
    'student_code',
    'medical_history',
    'allergies',
    'current_medication',
  ];

  public function school()
  {
    return $this->belongsTo(School::class);
  }

  public function student()
  {
    return $this->belongsTo(Student::class);
  }
}
