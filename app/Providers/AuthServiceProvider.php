<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{


  protected $policies = [
  ];



  public function boot(): void
  {
    $this->registerPolicies();

    // Grant full access to admin and setup_assistant upfront so all `can:` gates pass.
    // This centralizes the temporary parity requirement and avoids cache/seed ordering issues.
    Gate::before(function ($user, $ability) {
      if ($user->hasRole('admin') || $user->hasRole('setup_assistant')) {
        return true;
      }
      return null; // Defer to normal permission checks for other roles
    });

    VerifyEmail::toMailUsing(function ($notifiable, $url) {
      return (new MailMessage)
        ->subject('Verify Email Address')
        ->line('Click the button below to verify your email address.')
        ->action('Verify Email Address', $url);
    });

    Event::listen(Attempting::class, function ($event) {
      $user = User::where('email', $event->credentials['email'])->first();

      if ($user && $user->isDeactivated()) {
        abort(403, 'Your account has been deactivated. If you did not deactivate yourself, please contact the School Plus team ...');
      }
    });

    $checkDualPermission = function ($user, $permission) {
      if ($user->hasPermissionTo($permission)) {
        return true;
      }

      $rolePermissionMap = [
        'admin' => [
          '*'
        ],
        'teacher' => [
          'view reports',
          'view-academic-reports',
          'view-attendance-reports',
          'view-student-performance-reports',
          'view-student-attendance-reports'
        ],
        'student' => [
        ]
      ];

      if (isset($rolePermissionMap[$user->role]) && in_array('*', $rolePermissionMap[$user->role])) {
        return true;
      }

      return isset($rolePermissionMap[$user->role]) &&
        in_array($permission, $rolePermissionMap[$user->role]);
    };

    Gate::define('view-reports', function ($user) {
      return $user->hasPermissionTo('view reports');
    });

    Gate::define('view-financial-reports', function ($user) {
      return $user->hasPermissionTo('view-financial-reports');
    });

    Gate::define('view-academic-reports', function ($user) {
      return $user->hasPermissionTo('view-academic-reports');
    });

    Gate::define('view-attendance-reports', function ($user) {
      return $user->hasPermissionTo('view-attendance-reports');
    });

    Gate::define('export-reports', function ($user) {
      return $user->hasPermissionTo('export-reports');
    });
  }

}
