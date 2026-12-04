<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;


class TwoFactorAuthentication extends Model
{
  use \App\Traits\AuditsChanges;

  /** Audit trail settings, read by AuditsChanges. */
  protected array $auditLog = ['name' => 'auth', 'only' => ['method', 'is_enabled', 'trusted_devices_enabled'], 'needs_user' => true];
  protected $fillable = [
    'user_id',
    'method',
    'is_enabled',
    'settings',
    'backup_codes',
    'recovery_email',
    'trusted_devices_enabled',
    'enabled_at'
  ];

  protected $casts = [
    'is_enabled' => 'boolean',
    'settings' => 'array',
    'backup_codes' => 'array',
    'trusted_devices_enabled' => 'boolean',
    'enabled_at' => 'datetime',
  ];

  public function user()
  {
    return $this->belongsTo(User::class);
  }

  public function attempts()
  {
    return $this->hasMany(TwoFactorAttempt::class);
  }

  public function generateBackupCodes()
  {
    $codes = collect();
    for ($i = 0; $i < 8; $i++) {
      $codes->push(Str::random(10));
    }
    $this->backup_codes = $codes->toArray();
    $this->save();
    return $codes;
  }

  public function validateBackupCode($code)
  {
    $codes = collect($this->backup_codes);
    if ($codes->contains($code)) {
      $this->backup_codes = $codes->filter(function ($c) use ($code) {
        return $c !== $code;
      })->values()->toArray();
      $this->save();
      return true;
    }
    return false;
  }

  public function validateCode(string $code): bool
  {
    return $this->settings['code'] === $code;
  }

  public function markAsVerified()
  {
    $this->update(['is_enabled' => true, 'enabled_at' => now()]);
  }

  public function setCode(string $code)
  {
    $settings = $this->settings;
    $settings['code'] = $code;
    $this->update(['settings' => $settings]);
  }
}
