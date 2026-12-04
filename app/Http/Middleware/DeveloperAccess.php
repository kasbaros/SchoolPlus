<?php


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeveloperAccess
{
  /**
   * Handle an incoming request.
   *
   * @param Closure(Request): (Response) $next
   */
  public function handle(Request $request, Closure $next): Response
  {
    // Check if user is authenticated and is the developer
    if (!auth()->check()) {
      abort(404);
    }

    $user = auth()->user();
    $developerEmail = config('monitoring.developer_email');

    // Check both email and is_developer flag for security
    if ($user->email !== $developerEmail || !$user->is_developer) {
      abort(404); // Hide existence of dashboard from non-developers
    }

    return $next($request);
  }
}
