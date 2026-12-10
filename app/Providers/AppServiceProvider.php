<?php

namespace App\Providers;

use App\Models\Classes;
use App\Models\StudentStatement;
use App\Notifications\Channels\CustomDatabaseChannel;
use App\Observers\ClassObserver;
use App\Observers\StudentStatementObserver;
use App\Services\classes\ClassSubjectService;
use App\Services\dashboard\AttendanceMetricsService;
use App\Services\dashboard\FinancialMetricsService;
use App\Services\metrics\AcademicMetricsService;
use App\Services\metrics\BehavioralMetricsService;
use App\Services\metrics\ResourceMetricsService;
use App\Services\audit\AuditTrail;
use App\Services\students\StudentStatisticsService;
use App\Services\twoFactor\TwoFactorService;
use Carbon\Carbon;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{


  public function register(): void
  {
    $this->app->singleton(TwoFactorService::class, function ($app) {
      return new TwoFactorService($app['request']);
    });
    $this->app->singleton(StudentStatisticsService::class, function ($app) {
      return new StudentStatisticsService();
    });
    $this->app->singleton(AcademicMetricsService::class);
    $this->app->singleton(AttendanceMetricsService::class);
    $this->app->singleton(FinancialMetricsService::class);
    $this->app->singleton(BehavioralMetricsService::class);
    $this->app->singleton(ResourceMetricsService::class);
    $this->app->singleton(ClassSubjectService::class);
  }


  public function boot(): void
  {
    Paginator::useBootstrap();
    // Fee lines post themselves to the general ledger once a school has started its books.
    \App\Models\StudentStatement::created(fn ($line) => app(\App\Services\accounting\GlPostingService::class)->postQuietly($line));
    \App\Models\SponsorContribution::created(fn ($c) => app(\App\Services\accounting\GlPostingService::class)->postSponsorQuietly($c));
    Carbon::setLocale(config('app.locale'));
    date_default_timezone_set(config('app.timezone'));
    $this->app->make(ChannelManager::class)->extend('database', function ($app) {
      return new CustomDatabaseChannel();
    });

    // =====================================================================
    // NOTE: Scheduler moved to app/Console/Kernel.php
    // =====================================================================
    // The previous line: (new Schedule)->command('telescope:prune...')->hourly();
    // was creating a local Schedule object NOT connected to Laravel's scheduler.
    // This is why scheduled tasks never ran.
    //
    // All scheduled tasks are now properly defined in app/Console/Kernel.php
    // =====================================================================

    StudentStatement::observe(StudentStatementObserver::class);
    Classes::observe(ClassObserver::class);

    // Audit trail: every activity row belongs to a school.
    Activity::creating(fn(Activity $activity) => AuditTrail::fillSchool($activity));

    // Role and permission definitions (stock Spatie models, so hook them here).
    foreach (['created' => 'created', 'deleted' => 'deleted'] as $hook => $verb) {
      Role::{$hook}(fn(Role $role) => AuditTrail::record('access', $verb, "{$verb} role {$role->name}", $role, ['name' => $role->name]));
      Permission::{$hook}(fn(Permission $p) => AuditTrail::record('access', $verb, "{$verb} permission {$p->name}", $p, ['name' => $p->name]));
    }
  }

}
