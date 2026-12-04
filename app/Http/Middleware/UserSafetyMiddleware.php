<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class UserSafetyMiddleware
{
  public function handle(Request $request, Closure $next)
  {
    if (in_array($request->route()->getActionMethod(), ['destroy', 'deactivate'])) {
      Log::info('Critical user operation attempted', [
        'action' => $request->route()->getActionMethod(),
        'target_user' => $request->route('user')?->id,
        'performed_by' => auth()->id(),
        'ip' => $request->ip(),
        'user_agent' => $request->userAgent()
      ]);
    }

    return $next($request);
  }
}
