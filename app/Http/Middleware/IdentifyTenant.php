<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IdentifyTenant
{
  public function handle(Request $request, Closure $next)
  {
    if (Auth::check()) {
      $user = Auth::user();
      if ($user->school_id) {
        session(['tenant_school_id' => $user->school_id]);
      }
    }

    return $next($request);
  }
}
