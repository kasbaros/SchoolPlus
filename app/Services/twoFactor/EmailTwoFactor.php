<?php

namespace App\Services\twoFactor;

use App\Mail\TwoFactorCode;
use App\Models\TwoFactorAuthentication;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailTwoFactor extends TwoFactorMethod
{
  public const CODE_EXPIRY_MINUTES = 10;

  /**
   * One store for email codes: two_factor_attempts, holding a hash of a
   * 6-digit numeric code. Older unused codes are retired when a new one is made.
   */
  public function generate(): string
  {
    $code = sprintf('%06d', random_int(0, 999999));

    $this->twoFactorAuth->attempts()->where('used', false)->update(['used' => true]);
    $this->twoFactorAuth->attempts()->create([
      'code' => Hash::make($code),
      'expires_at' => Carbon::now()->addMinutes(self::CODE_EXPIRY_MINUTES),
    ]);

    Log::info('2FA email code generated', ['user_id' => $this->user->id]);

    return $code;
  }

  public function getTwoFactorAuth(): TwoFactorAuthentication
  {
    return $this->twoFactorAuth;
  }

  public function send(string $code): bool
  {
    try {
      $to = $this->twoFactorAuth->recovery_email ?: $this->user->email;
      Mail::to($to)->send(new TwoFactorCode($code, $this->user));
      return true;
    } catch (Exception $e) {
      Log::error('Failed to send 2FA code', [
        'user_id' => $this->user->id,
        'error' => $e->getMessage()
      ]);

      return false;
    }
  }

  public function validate(string $code): bool
  {
    $code = trim($code);
    if (!preg_match('/^\d{6}$/', $code)) {
      return false;
    }

    $attempt = $this->twoFactorAuth->attempts()
      ->where('used', false)
      ->where('expires_at', '>', now())
      ->latest('id')
      ->first();

    if ($attempt && Hash::check($code, $attempt->code)) {
      $attempt->update(['used' => true]);
      return true;
    }

    return false;
  }

  /** Make a fresh code and mail it. Used by login and by Resend. */
  public static function sendLoginCode(Request $request, User $user, TwoFactorAuthentication $twoFactor): bool
  {
    $instance = new self($request, $user, $twoFactor);
    $sent = $instance->send($instance->generate());

    // Lets the challenge page show the code boxes (and time the Resend button)
    // on every reload, not just the first one after a flash.
    if ($sent && $request->hasSession()) {
      $request->session()->put('2fa_email_sent_at', now()->timestamp);
    }

    return $sent;
  }

  public function getSetupData(): array
  {
    return [
      'type' => 'email',
      'requires_verification' => false,
      'additional_fields' => [
        'recovery_email' => [
          'type' => 'email',
          'required' => true,
          'label' => 'Recovery Email'
        ]
      ]
    ];
  }
}
