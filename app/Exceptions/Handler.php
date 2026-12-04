<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Laravel\Passport\Exceptions\AuthenticationException;
use Throwable;

class Handler extends ExceptionHandler
{


  protected $dontFlash = [
    'current_password',
    'password',
    'password_confirmation',
  ];

  public function register(): void
  {
    $this->reportable(function (Throwable $e) {
    });
  }

  protected function unauthenticated($request, AuthenticationException|\Illuminate\Auth\AuthenticationException $exception): Response|JsonResponse|RedirectResponse
  {
    if ($request->expectsJson()) {
      return response()->json(['error' => 'Unauthenticated.'], 401);
    }

    return redirect()->guest(route('auth-login-basic'))->with('error', 'You must be logged in to view this page.');
  }
}
