<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
  public function apply(Builder $builder, Model $model): void
  {
    // ALWAYS skip during authentication contexts
    if ($this->shouldSkipScope()) {
      return;
    }

    $schoolId = $this->getSchoolId();

    if ($schoolId) {
      $builder->where($model->getTable() . '.school_id', $schoolId);
    }
  }

  protected function shouldSkipScope(): bool
  {
    $request = request();
    $routeName = $request->route()?->getName();
    $path = $request->path();

    // Skip for ALL auth-related route names
    $authRoutePatterns = [
      'auth-login-',
      'auth-register-',
      'auth-reset-password-',
      'auth-forgot-password-',
      'password.',
      'verification.',
      'register',
      'invitation.',
      'admin.setup',
      '2fa.',
    ];

    if ($routeName) {
      foreach ($authRoutePatterns as $pattern) {
        if (str_contains($routeName, $pattern) || str_starts_with($routeName, $pattern)) {
          return true;
        }
      }
    }

    // Skip for auth URL paths
    $authPathPatterns = [
      'auth/login',
      'auth/register',
      'auth/forgot-password',
      'reset-password',
      'password/',
      'email/verify',
      'register',
      'invitation',
      'admin-setup',
      '2fa/',
    ];

    foreach ($authPathPatterns as $pattern) {
      if (str_starts_with($path, $pattern) || str_contains($path, $pattern)) {
        return true;
      }
    }

    // Skip in console
    if (app()->runningInConsole() && !app()->runningUnitTests()) {
      return true;
    }

    return false;
  }

  protected function getSchoolId(): ?int
  {
    return config('app.current_school_id') ?? session('tenant_school_id');
  }

  public function extend(Builder $builder): void
  {
    $builder->macro('withoutSchoolScope', function (Builder $builder) {
      return $builder->withoutGlobalScope($this);
    });

    $builder->macro('forSchool', function (Builder $builder, int $schoolId) {
      return $builder->withoutGlobalScope($this)
        ->where($builder->getModel()->getTable() . '.school_id', $schoolId);
    });

    $builder->macro('includingDevelopers', function (Builder $builder) {
      return $builder->withoutGlobalScope($this);
    });
  }
}
