<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ReadOnlyMode
{
    /**
     * HTTP methods that modify data and should be blocked
     */
    protected array $blockedMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function handle(Request $request, Closure $next): Response
    {
        // Check if read-only mode is enabled
        $enabled = config('read-only-mode.enabled', false);

        // Debug logging - remove in production after testing
        if ($enabled) {
            Log::debug('ReadOnlyMode: Checking request', [
                'method' => $request->method(),
                'path' => $request->path(),
                'route_name' => $request->route()?->getName(),
                'enabled' => $enabled,
            ]);
        }

        if (!$enabled) {
            return $next($request);
        }

        // Allow GET, HEAD, OPTIONS requests (read operations)
        if (!in_array($request->method(), $this->blockedMethods)) {
            return $next($request);
        }

        // Check if this specific route is allowed (auth routes)
        if ($this->isRouteAllowed($request)) {
            Log::debug('ReadOnlyMode: Allowing auth route', [
                'path' => $request->path(),
                'route_name' => $request->route()?->getName(),
            ]);
            return $next($request);
        }

        // Block the request
        return $this->blockRequest($request);
    }

    /**
     * Check if the route should be allowed even in read-only mode
     */
    protected function isRouteAllowed(Request $request): bool
    {
        $allowedNames = config('read-only-mode.allowed_route_names', []);
        $allowedPatterns = config('read-only-mode.allowed_path_patterns', []);

        // Check by route name
        $routeName = $request->route()?->getName();
        if ($routeName && in_array($routeName, $allowedNames)) {
            return true;
        }

        // Check by path pattern
        $path = $request->path();
        foreach ($allowedPatterns as $pattern) {
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Block the request and return appropriate response
     */
    protected function blockRequest(Request $request): Response
    {
        $this->logBlockedAttempt($request);
        $message = config('read-only-mode.message', 'This system is in read-only mode. You can view data but cannot make changes.');

        // API requests - return JSON
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'error' => 'read_only_mode',
                'message' => $message,
            ], 503);
        }

        // Livewire AJAX requests
        if ($request->hasHeader('X-Livewire')) {
            return response()->json([
                'effects' => [
                    'dispatches' => [[
                        'name' => 'notify',
                        'params' => ['message' => $message, 'type' => 'error']
                    ]]
                ],
                'serverMemo' => []
            ], 503);
        }

        // AJAX requests (jQuery, fetch, etc.)
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'error' => 'read_only_mode',
                'message' => $message,
            ], 503);
        }

        // Regular web form submissions - redirect to static error page
        // This ensures the user sees the error page instead of a blank page
        return response()->file(public_path('errors/503.html'), 503);
    }

    /**
     * Log the blocked attempt for monitoring
     */
    protected function logBlockedAttempt(Request $request): void
    {
        if (!config('read-only-mode.logging_enabled', true)) {
            return;
        }

        Log::warning('Read-only mode BLOCKED request', [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'path' => $request->path(),
            'route' => $request->route()?->getName(),
            'user_id' => auth()->id(),
            'user_email' => auth()->user()?->email,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
