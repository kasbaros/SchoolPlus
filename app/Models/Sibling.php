<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sibling extends Model
{
  protected $fillable = [
    'student_id',
    'sibling_id',
    'class_id',
    'first_name',
    'school_id',
  ];

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function class(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'class_id');
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }
}
