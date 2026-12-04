<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TwoFactorAttempt extends Model
{
  protected $fillable = [
    'two_factor_authentication_id',
    'code',
    'used',
    'expires_at'
  ];

  protected $casts = [
    'used' => 'boolean',
    'expires_at' => 'datetime',
  ];

  public function twoFactorAuth(): BelongsTo
  {
    return $this->belongsTo(TwoFactorAuthentication::class, 'two_factor_authentication_id');
  }

  public function isValid(): bool
  {
    return !$this->used && !$this->isExpired();
  }

  public function isExpired()
  {
    return $this->expires_at->isPast();
  }
}
