<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invitation extends Model
{
  protected $fillable = [
    'school_id',
    'teacher_id',
    'email',
    'role_id',
    'token',
    'expires_at',
    'accepted_at'
  ];

  protected $casts = [
    'expires_at' => 'datetime',
    'accepted_at' => 'datetime'
  ];

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function teacher(): BelongsTo
  {
    return $this->belongsTo(Teacher::class);
  }

  public function role(): BelongsTo
  {
    return $this->belongsTo(Role::class);
  }

  public function isExpired(): bool
  {
    return $this->expires_at->isPast();
  }

  public function isAccepted(): bool
  {
    return $this->accepted_at !== null;
  }
}
