<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportTemplate extends Model
{

  protected $fillable = [
    'school_id',
    'user_id',
    'name',
    'type',
    'group_by',
    'metrics',
    'filters',
  ];

  protected $casts = [
    'metrics' => 'array',
    'filters' => 'array',
  ];

  public function school()
  {
    return $this->belongsTo(School::class);
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }
}
