<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DualRolePermissionMiddleware
{


//  public function handle(Request $request, Closure $next, $permission = null): mixed
//  {
//    if (!Auth::check()) {
//      return redirect()->route('login');
//    }
//
//    $user = Auth::user();
//
//    if ($permission && $user->hasPermissionTo($permission)) {
//      return $next($request);
//    }
//
//    if ($this->checkRoleBasedPermission($user, $permission)) {
//      return $next($request);
//    }
//
//    abort(403, 'Unauthorized action.');
//  }

  public function handle(Request $request, Closure $next, string $permission = null): mixed
  {
    if (!Auth::check()) {
      return redirect()->route('login');
    }

    $user = Auth::user();

    // Allow core admin roles to bypass granular checks
    if (isset($user->role) && in_array($user->role, ['admin', 'super-admin'], true)) {
      return $next($request);
    }

    // Spatie-powered and model-fallback permission check
    if ($permission && $user->hasPermissionTo($permission)) {
      return $next($request);
    }

    // If no specific permission was required, allow authenticated access
    if (!$permission) {
      return $next($request);
    }

    abort(403, 'Unauthorized action.');
  }


//  private function checkRoleBasedPermission($user, $permission): bool
//  {
//    if ($user->role === 'admin') {
//      return true;
//    }
//
//    $rolePermissionMap = [
//      'teacher' => [
//        'view reports',
//        'view-academic-reports',
//        'view-attendance-reports'
//      ],
//      'student' => [
//      ]
//    ];
//
//    return isset($rolePermissionMap[$user->role]) &&
//      in_array($permission, $rolePermissionMap[$user->role]);
//  }
}
