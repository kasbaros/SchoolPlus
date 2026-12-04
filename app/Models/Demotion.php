<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Demotion extends Model
{
  use HasFactory;

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  protected $fillable = [
    'student_id',
    'from_class_id',
    'to_class_id',
    'school_id',
    'reason',
    'status',
    'demoted_at',
    'academic_year',
    'issued_by',
    'notes',
  ];



  public function student()
  {
    return $this->belongsTo(Student::class);
  }



  public function fromClass()
  {
    return $this->belongsTo(Classes::class, 'from_class_id');
  }



  public function toClass()
  {
    return $this->belongsTo(Classes::class, 'to_class_id');
  }



  public function issuedBy()
  {
    return $this->belongsTo(User::class, 'issued_by');
  }
}
