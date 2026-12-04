<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

class SetPermissionTeamContext
{
  public function handle(Request $request, Closure $next)
  {
    if (auth()->check() && auth()->user()->school_id) {
      app()[PermissionRegistrar::class]->setPermissionsTeamId(
        auth()->user()->school_id
      );
    }

    return $next($request);
  }
}
