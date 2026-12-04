<?php

namespace App\Http\Middleware;

use App\Models\TwoFactorAuthentication;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Alias "2fa". A user with an enabled two_factor_authentications row who has
 * passed the password step but not the code step (session 2fa_passed !== true)
 * is sent to the challenge for their method.
 */
class TwoFactorMiddleware
{
  /** Routes a user must reach while the challenge is pending. */
  private const ALLOWED_ROUTES = [
    '2fa.select',
    '2fa.choose',
    '2fa.authenticate',
    '2fa.show',
    '2fa.email',
    '2fa.verify',
    '2fa.email.send',
    '2fa.email.verify',
    '2fa.email.resend',
    '2fa.email.entry',
    'logout',
  ];

  public function handle(Request $request, Closure $next)
  {
    $user = Auth::user();

    if (!$user || $request->session()->get('2fa_passed') === true || $request->routeIs(...self::ALLOWED_ROUTES)) {
      return $next($request);
    }

    $available = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('is_enabled', true)
      ->orderByRaw("method = 'qr' desc")
      ->pluck('method')
      ->unique()
      ->values()
      ->all();

    if (!$available) {
      $request->session()->put('2fa_passed', true);
      return $next($request);
    }

    $request->session()->put('2fa_passed', false);
    $request->session()->put('2fa_methods', $available);

    if ($request->expectsJson()) {
      return response()->json(['message' => 'Two-step verification required.'], 403);
    }

    // Keep the method the user already picked; with several and no pick yet, ask.
    $chosen = $request->session()->get('2fa_method');
    if (!in_array($chosen, $available, true)) {
      if (count($available) > 1) {
        $request->session()->forget('2fa_method');
        return redirect()->route('2fa.select');
      }
      $chosen = $available[0];
      $request->session()->put('2fa_method', $chosen);
    }

    return redirect()->route($chosen === 'email' ? '2fa.email' : '2fa.show');
  }
}
