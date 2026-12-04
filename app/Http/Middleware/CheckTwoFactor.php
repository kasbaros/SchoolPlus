<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\twoFactor\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Please turn on 2FA" nudge, alias check.twofactor. Runs after StartSession
 * (route middleware), shows the notice once per session to users with 5+
 * logins and no enabled 2FA, then lets them carry on.
 */
class CheckTwoFactor
{
  protected TwoFactorService $twoFactorService;

  public function __construct(TwoFactorService $twoFactorService)
  {
    $this->twoFactorService = $twoFactorService;
  }

  public function handle(Request $request, Closure $next)
  {
    if (
      Auth::check()
      && $request->isMethod('GET')
      && !$request->expectsJson()
      && !$request->session()->get('2fa_nudged')
      && !$request->routeIs('2fa.*', 'two-factor.*', 'logout')
      && $this->requiresTwoFactor(Auth::user())
    ) {
      $request->session()->put('2fa_nudged', true);
      $request->session()->put('url.intended', $request->fullUrl());
      return redirect()->route('2fa.notice');
    }

    return $next($request);
  }

  protected function requiresTwoFactor(User $user): bool
  {
    $loginCount = $this->twoFactorService->getLoginCount($user);
    $isTwoFactorEnabled = $this->twoFactorService->isTwoFactorEnabled($user);

    return ($loginCount >= 5) && (!$isTwoFactorEnabled);
  }
}
