<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Mail\TwoFactorCode;
use App\Models\TwoFactorAuthentication;
use App\Models\User;
use App\Services\twoFactor\EmailTwoFactor;
use Illuminate\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginBasic extends Controller
{
  public function index(): View
  {
    return view('content.authentications.auth-login-basic');
  }

  public function logout(Request $request): RedirectResponse
  {
    // Clear school context before logout
    session()->forget('tenant_school_id');
    session()->forget(['2fa_passed', '2fa_method']);
    config(['app.current_school_id' => null]);

    Auth::logout();

    $request->session()->invalidate();

    $request->session()->regenerateToken();

    return redirect('/');
  }

  private function handleFailedLogin(): RedirectResponse
  {
    return redirect()
      ->back()
      ->withErrors([
        'login' => 'The provided credentials are incorrect.',
      ])
      ->withInput();
  }

  public function login(Request $request): RedirectResponse
  {
    $request->validate([
      'email-username' => ['required', 'string', 'max:255'],
      'password' => ['required', 'string', 'min:8'],
      'remember-me' => ['sometimes'],
    ]);

    $fieldType = filter_var($request->get('email-username'), FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

    $loginKey = strtolower("login_{$request->get('email-username')}_{$request->ip()}");

    if (RateLimiter::tooManyAttempts($loginKey, 5)) {
      $seconds = RateLimiter::availableIn($loginKey);
      return redirect()->back()->withErrors([
        'login' => "Too many login attempts. Please try again after {$seconds} seconds.",
      ]);
    }

    $user = User::where($fieldType, $request->get('email-username'))->first();

    if (!$user || !Hash::check($request->get('password'), $user->password)) {
      RateLimiter::hit($loginKey);
      Log::warning('Failed login attempt', [
        'context' => 'authentication',
        'field_type' => $fieldType,
        'value_hash' => hash('sha256', $request->get('email-username')),
        'ip' => $request->ip(),
        'user_agent' => $request->userAgent(),
        'timestamp' => now()->toIso8601String(),
        'attempt_count' => RateLimiter::attempts($loginKey),
      ]);
      return redirect()->back()->withErrors([
        'login' => 'Invalid credentials. Please try again.',
      ])->withInput();
    }

    if ($user->locked_at || ($user->lock_until && now()->lessThan($user->lock_until))) {
      return redirect()->back()->withErrors([
        'login' => 'Your account is temporarily locked. Please wait or contact support.',
      ]);
    }

    if ($user->isDeactivated()) {
      return redirect()->back()->withErrors([
        'login' => 'Your account is deactivated. Please contact the administrator.',
      ]);
    }

    if (!$user->hasVerifiedEmail()) {
      $user->sendEmailVerificationNotification();
      return redirect()->back()->with('unverified', "Your email address isn't verified yet. We've just sent you a new verification link. Open it, then sign in again.")->withInput();
    }

    $response = $this->handleSuccessfulLogin($request, $user);

    return $this->startTwoFactorChallenge($request, $user, $response);
  }

  private function handleSuccessfulLogin(Request $request, User $user): RedirectResponse
  {
    Auth::login($user, $request->has('remember-me'));
    $request->session()->regenerate();

    $user->update([
      'last_login_ip' => $request->ip(),
      'last_active_at' => now(),
      'login_count' => $user->login_count + 1
    ]);

    $user->refresh();

    Log::info("Incrementing login count for user {$user->id}. Current count: {$user->login_count}");

    RateLimiter::clear(strtolower("login_{$user->email}_{$request->ip()}"));

    Log::info('User successfully logged in', [
      'user_id' => $user->id,
      'email' => $user->email,
      'ip' => $request->ip(),
      'login_count' => $user->login_count,
      'is_developer' => $user->is_developer ?? false,
    ]);

    // ============================================
    // SET SCHOOL CONTEXT
    // ============================================
    if ($user->school_id) {
      session(['tenant_school_id' => $user->school_id]);
      config(['app.current_school_id' => $user->school_id]);

      Log::info('School context set on login', [
        'user_id' => $user->id,
        'school_id' => $user->school_id,
      ]);
    } else {
      // Clear school context for developers/system users
      session()->forget('tenant_school_id');
      config(['app.current_school_id' => null]);

      Log::info('School context cleared for developer', [
        'user_id' => $user->id,
        'is_developer' => $user->is_developer,
      ]);
    }
    // ============================================

    // Check if user is a developer and redirect to developer dashboard
    if ($user->is_developer) {
      return redirect()
        ->route('developer.dashboard')
        ->with('status', 'Welcome to Developer Monitoring Dashboard!');
    }

    return redirect()
      ->intended('partials/school-partials')
      ->with('status', 'Welcome. Login successful!');
  }

  /**
   * Password is OK. If the user has an enabled 2FA row, hold them at the
   * challenge (2fa_passed=false) until the TwoFactorMiddleware lets them on.
   */
  private function startTwoFactorChallenge(Request $request, User $user, RedirectResponse $default): RedirectResponse
  {
    $methods = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('is_enabled', true)
      ->orderByRaw("method = 'qr' desc")
      ->get();

    if ($methods->isEmpty()) {
      $request->session()->put('2fa_passed', true);
      return $default;
    }

    $request->session()->put('2fa_passed', false);
    $available = $methods->pluck('method')->unique()->values()->all();
    $request->session()->put('2fa_methods', $available);
    $request->session()->forget(['2fa_method', '2fa_email_sent_at']);
    // Keep where the login would have gone, so the challenge can continue there.
    $request->session()->put('url.intended', $default->getTargetUrl());

    Log::info('2FA challenge started', ['user_id' => $user->id, 'methods' => $methods->pluck('method')->all()]);

    // More than one method: let the user pick. No email goes out until they choose it.
    if (count($available) > 1) {
      return redirect()->route('2fa.select');
    }

    $twoFactor = $methods->first();
    $request->session()->put('2fa_method', $twoFactor->method);

    if ($twoFactor->method === 'email') {
      $sent = EmailTwoFactor::sendLoginCode($request, $user, $twoFactor);
      return redirect()->route('2fa.email')->with(
        $sent ? 'success' : 'error',
        $sent ? 'We emailed you a 6-digit code.' : 'We could not send the code. Use Resend to try again.'
      );
    }

    return redirect()->route('2fa.show');
  }

  private function setRememberToken($user): void
  {
    $token = Str::random(60);
    $user->remember_token = $token;
    $user->save();

    Cookie::queue('remember_token', $token, 1440);
  }


}
