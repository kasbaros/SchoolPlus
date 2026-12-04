<?php
//namespace App\Http\Middleware;

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTwoFactorAuthenticated
{
  public function handle(Request $request, Closure $next)
  {
    $user = Auth::user();

    if ($user && $user->twoFactorAuthentication) {
      $twoFactor = $user->twoFactorAuthentication;
      if ($twoFactor->is_enabled && !$request->session()->get('2fa_passed', false)) {
        return redirect()->route('2fa.show');
      }
    }

    return $next($request);
  }
}
