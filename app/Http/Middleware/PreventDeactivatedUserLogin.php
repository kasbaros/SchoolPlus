<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PreventDeactivatedUserLogin
{
  public function handle(Request $request, Closure $next)
  {
    $user = Auth::user();

    if ($user && $user->isDeactivated()) {
      Auth::logout();
      return redirect()->route('auth-login-basic')->with('error', 'Your account has been deactivated. If you did not deactivate it yourself, please contact the School Plus support for help.');
    }

    return $next($request);
  }
}
