<?php

namespace App\Http;

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\BlockDeveloperFromSchoolRoutes;
use App\Http\Middleware\CheckTwoFactor;
use App\Http\Middleware\DeveloperAccess;
use App\Http\Middleware\DualRolePermissionMiddleware;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\EnsureTwoFactorAuthenticated;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\PreventDeactivatedUserLogin;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use App\Http\Middleware\ReadOnlyMode;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\SetPermissionTeamContext;
use App\Http\Middleware\TrimStrings;
use App\Http\Middleware\TrustProxies;
use App\Http\Middleware\TwoFactorMiddleware;
use App\Http\Middleware\ValidateSignature;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Foundation\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

class Kernel extends HttpKernel
{


  protected $middleware = [
    TrustProxies::class,
    HandleCors::class,
    PreventRequestsDuringMaintenance::class,
    ValidatePostSize::class,
    TrimStrings::class,
    ConvertEmptyStringsToNull::class,
    // check.twofactor moved to the protected route group (it needs the session).
  ];


  protected $middlewareGroups = [
    'web' => [
      EncryptCookies::class,
      AddQueuedCookiesToResponse::class,
      StartSession::class,
      ShareErrorsFromSession::class,
      ReadOnlyMode::class,
      VerifyCsrfToken::class,
      SubstituteBindings::class,
      IdentifyTenant::class,
      PreventDeactivatedUserLogin::class,
    ],

    'api' => [
      ThrottleRequests::class . ':api',
      SubstituteBindings::class,
      ReadOnlyMode::class,
      PreventDeactivatedUserLogin::class,
    ],

    'auth.twofactor' => [
      'auth',
      'check.twofactor',
    ],
  ];


  protected $middlewareAliases = [
    'auth' => Authenticate::class,
    'api.key' => \App\Http\Middleware\RequireApiKey::class,
    'auth.basic' => AuthenticateWithBasicAuth::class,
    'auth.session' => AuthenticateSession::class,
    'cache.headers' => SetCacheHeaders::class,
    'can' => Authorize::class,
    'guest' => RedirectIfAuthenticated::class,
    'password.confirm' => RequirePassword::class,
    'precognitive' => HandlePrecognitiveRequests::class,
    'signed' => ValidateSignature::class,
    'throttle' => ThrottleRequests::class,
    'verified' => EnsureEmailIsVerified::class,
  ];


  protected $routeMiddleware = [
    '2fa.setup' => EnsureTwoFactorAuthenticated::class,
    '2fa' => TwoFactorMiddleware::class,
    'prevent-deactivated-user-login' => PreventDeactivatedUserLogin::class,
    'check.twofactor' => CheckTwoFactor::class,
    'role' => RoleMiddleware::class,
    'permission' => PermissionMiddleware::class,
    'dual.permission' => DualRolePermissionMiddleware::class,
    'developer' => DeveloperAccess::class,
    'block.developer' => BlockDeveloperFromSchoolRoutes::class,
    'permission.team' => SetPermissionTeamContext::class,

  ];
}
