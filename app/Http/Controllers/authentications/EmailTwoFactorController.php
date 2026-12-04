<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Models\TwoFactorAuthentication;
use App\Models\User;
use App\Services\twoFactor\EmailTwoFactor;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Email 2FA. Codes live only in two_factor_attempts (hashed, 6 digits,
 * 10-minute expiry) via EmailTwoFactor. Codes are never written to the log.
 */
class EmailTwoFactorController extends Controller
{
  private const MAX_ATTEMPTS = 5;
  private const TIMEOUT_MINUTES = 30;

  /** Send a login code for the user's enabled email 2FA. */
  public function sendCode(Request $request): RedirectResponse
  {
    $user = $request->user();

    if ($this->isInTimeout($user)) {
      return redirect()->back()
        ->with('error', 'Too many attempts. Please try again after ' . self::TIMEOUT_MINUTES . ' minutes.');
    }

    $twoFactor = $this->emailRow($user);
    if (!$twoFactor) {
      return redirect()->back()->with('error', 'Email two-step verification is not set up for this account.');
    }

    if (!EmailTwoFactor::sendLoginCode($request, $user, $twoFactor)) {
      return redirect()->back()->with('error', 'Failed to send verification code. Please try again.');
    }

    return redirect()
      ->route('2fa.email.entry')
      ->with('success', 'Verification code has been sent to your email. Get it and enter it below.')
      ->with('2fa_code_sent', true);
  }

  /** Resend from the challenge page. */
  public function resend(Request $request): RedirectResponse
  {
    $user = $request->user();

    if ($this->isInTimeout($user)) {
      return redirect()->back()
        ->with('error', 'Too many attempts. Please try again after ' . self::TIMEOUT_MINUTES . ' minutes.');
    }

    $twoFactor = $this->emailRow($user);
    if (!$twoFactor) {
      return redirect()->back()->with('error', 'Email two-step verification is not set up for this account.');
    }

    $sentAt = (int) $request->session()->get('2fa_email_sent_at', 0);
    if ($sentAt && now()->timestamp - $sentAt < 60) {
      return redirect()->back()->with('info', 'A code was sent less than a minute ago. Check your inbox, then try again.');
    }

    $sent = EmailTwoFactor::sendLoginCode($request, $user, $twoFactor);

    return redirect()->back()->with(
      $sent ? 'success' : 'error',
      $sent ? 'A new code is on its way.' : 'Failed to send verification code. Please try again.'
    );
  }

  /** Setup: confirm the emailed code, then turn email 2FA on. */
  public function verify(Request $request): RedirectResponse
  {
    $request->validate([
      'code' => ['required', 'string', 'size:6', 'regex:/^\d{6}$/'],
    ]);

    $user = $request->user();

    if ($this->isInTimeout($user)) {
      return redirect()->back()
        ->with('error', 'Too many attempts. Please try again after ' . self::TIMEOUT_MINUTES . ' minutes.');
    }

    $twoFactor = TwoFactorAuthentication::where('user_id', $user->id)->where('method', 'email')->first();
    if (!$twoFactor) {
      return redirect()->back()->with('error', 'No authentication method found.')->with('code_invalid', true);
    }

    if (!(new EmailTwoFactor($request, $user, $twoFactor))->validate($request->input('code'))) {
      $this->incrementAttempts($user);
      return redirect()->back()->withErrors(['code' => 'Invalid or expired verification code.']);
    }

    $this->clearAttempts($user);

    $settings = $twoFactor->settings ?? [];
    $settings['setup_complete'] = true;
    $twoFactor->update([
      'settings' => $settings,
      'is_enabled' => true,
      'enabled_at' => now(),
    ]);

    Log::info('Email 2FA enabled', ['user_id' => $user->id]);

    return redirect()->route('profile.index')
      ->with('success', 'Email Two-factor authentication has been enabled successfully.');
  }

  /** Login challenge: check the emailed code and let the user on. */
  public function verifyEmailLoginCode(Request $request): RedirectResponse
  {
    if (!$request->filled('code') && $request->filled('2fa_code')) {
      $request->merge(['code' => $request->input('2fa_code')]);
    }
    $request->validate([
      'code' => 'required|string|size:6',
    ]);

    $user = $request->user();
    $method = 'email';

    try {
      if ($this->isInTimeout($user)) {
        return redirect()->back()
          ->withErrors(['code' => 'Too many attempts. Please try again after ' . self::TIMEOUT_MINUTES . ' minutes.']);
      }

      $twoFactor = $this->emailRow($user);
      if (!$twoFactor) {
        Log::error('No enabled email 2FA found for user.', ['user_id' => $user->id]);
        return redirect()->back()->withErrors(['code' => 'No authentication method found.']);
      }

      if ((new EmailTwoFactor($request, $user, $twoFactor))->validate($request->input('code'))) {
        $this->clearAttempts($user);
        $request->session()->put('2fa_passed', true);

        Log::info('2FA code verified successfully for user.', ['user_id' => $user->id]);
        \App\Services\audit\AuditTrail::record('auth', '2fa-passed', 'passed two-step verification', $user, ['method' => $method] + \App\Services\audit\AuditTrail::requestContext(), $user);

        return redirect()->intended('partials/school-partials')
          ->with('success', 'Login successful with 2FA.');
      }

      // Codes are never written to the log.
      $this->incrementAttempts($user);
      Log::error('Invalid verification code entered.', ['user_id' => $user->id]);
      \App\Services\audit\AuditTrail::record('auth', '2fa-failed', 'entered a wrong two-step code', $user, ['method' => $method] + \App\Services\audit\AuditTrail::requestContext(), $user);

      return redirect()->back()->withErrors(['code' => 'Invalid or expired verification code.']);
    } catch (Exception $e) {
      Log::error('Exception in verifyEmailLoginCode', [
        'user_id' => $user->id,
        'error' => $e->getMessage(),
      ]);
      return redirect()->back()->withErrors(['code' => 'An error occurred during verification.']);
    }
  }

  private function emailRow(User $user): ?TwoFactorAuthentication
  {
    return TwoFactorAuthentication::where('user_id', $user->id)
      ->where('method', 'email')
      ->where('is_enabled', true)
      ->first();
  }

  private function isInTimeout(User $user): bool
  {
    $attempts = Cache::get($this->getAttemptsKey($user), 0);
    $lastAttemptTime = Cache::get($this->getLastAttemptKey($user));

    if ($attempts >= self::MAX_ATTEMPTS && $lastAttemptTime) {
      return Carbon::now()->lt(Carbon::parse($lastAttemptTime)->addMinutes(self::TIMEOUT_MINUTES));
    }

    return false;
  }

  private function incrementAttempts(User $user): void
  {
    $attempts = Cache::get($this->getAttemptsKey($user), 0) + 1;
    Cache::put($this->getAttemptsKey($user), $attempts, now()->addMinutes(self::TIMEOUT_MINUTES));
    Cache::put($this->getLastAttemptKey($user), now(), now()->addMinutes(self::TIMEOUT_MINUTES));
  }

  private function clearAttempts(User $user): void
  {
    Cache::forget($this->getAttemptsKey($user));
    Cache::forget($this->getLastAttemptKey($user));
  }

  private function getAttemptsKey(User $user): string
  {
    return "2fa_login_attempts_{$user->id}";
  }

  private function getLastAttemptKey(User $user): string
  {
    return "2fa_login_last_attempt_{$user->id}";
  }
}
