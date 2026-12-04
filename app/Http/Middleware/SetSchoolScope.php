<?php

namespace App\Http\Middleware;

use Closure;

class SetSchoolScope
{
  public function handle($request, Closure $next)
  {
    if (auth()->check()) {
      // Store in config for this request cycle
      config(['app.current_school_id' => auth()->user()->school_id]);
    }

    return $next($request);
  }
}
