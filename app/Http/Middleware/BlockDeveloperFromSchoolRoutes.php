<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class BlockDeveloperFromSchoolRoutes
{
  /**
   * Handle an incoming request.
   *
   * @param Closure(Request): (Response) $next
   */
  public function handle(Request $request, Closure $next): Response
  {
    // Ensure user is authenticated
    if (!auth()->check()) {
      return redirect()->route('auth-login-basic')
        ->with('error', 'Please login to continue.');
    }

    $user = auth()->user();

    // Block developers from accessing school routes
    if ($user->is_developer) {
      Log::warning('Developer blocked from school route', [
        'user_id' => $user->id,
        'attempted_url' => $request->url(),
        'ip' => $request->ip(),
      ]);

      return redirect()
        ->route('developer.dashboard')
        ->with('error', 'Developers do not have access to school management features.');
    }

    // Ensure school user has a school_id
    if (!$user->school_id) {
      Log::error('User without school_id attempting school access', [
        'user_id' => $user->id,
        'email' => $user->email,
        'url' => $request->url(),
      ]);

      auth()->logout();
      return redirect()->route('auth-login-basic')
        ->with('error', 'Your account is not assigned to a school. Please contact the administrator.');
    }

    // CRITICAL: Ensure school context is set for every request
    // This is a safety net in case the login didn't set it or session was lost
    $sessionSchoolId = session('tenant_school_id');
    $configSchoolId = config('app.current_school_id');

    if ($sessionSchoolId !== $user->school_id || $configSchoolId !== $user->school_id) {
      session(['tenant_school_id' => $user->school_id]);
      config(['app.current_school_id' => $user->school_id]);

    }

    return $next($request);
  }
}
