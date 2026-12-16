<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only with the right key in the X-Api-Key header
 * (or a Bearer token). Used for the outside callers: the MSACCO bank
 * (`api.key:partner`) and the V1 migration export (`api.key:migration`).
 *
 * Keys live in config/services.php (`api_keys`), set from the environment.
 * When a key is not set:
 *  - partner: requests still pass, with a warning in the log, so bank
 *    payments keep flowing until the key has been shared with MSACCO;
 *  - migration: requests are refused, because that export holds every
 *    school's data, staff included.
 */
class RequireApiKey
{
  /** Callers that may pass while no key is configured. */
  private const OPEN_UNTIL_CONFIGURED = ['partner'];

  public function handle(Request $request, Closure $next, string $caller = 'partner'): Response
  {
    $expected = (string) config("services.api_keys.{$caller}", '');

    if ($expected === '') {
      if (in_array($caller, self::OPEN_UNTIL_CONFIGURED, true)) {
        Log::warning("API call without a configured {$caller} key; set it to require one.", [
          'path' => $request->path(),
          'ip' => $request->ip(),
        ]);
        return $next($request);
      }
      return response()->json(['message' => 'This API is switched off.'], 403);
    }

    $given = (string) ($request->header('X-Api-Key') ?: $request->bearerToken() ?: '');
    if ($given === '' || !hash_equals($expected, $given)) {
      Log::warning("API call refused: wrong or missing {$caller} key.", [
        'path' => $request->path(),
        'ip' => $request->ip(),
      ]);
      return response()->json(['message' => 'A valid API key is required.'], 401);
    }

    return $next($request);
  }
}
