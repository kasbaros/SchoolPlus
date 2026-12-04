<?php

namespace App\Providers;

use App\Listeners\LogVerifiedUser;
use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{


  protected $listen = [
    Registered::class => [
      SendEmailVerificationNotification::class,
    ],
    Verified::class => [
      LogVerifiedUser::class,
    ]
  ];

  protected $subscribe = [
    \App\Listeners\AuditTrailSubscriber::class,
  ];



  public function boot(): void
  {
    User::observe(UserObserver::class);
  }



  public function shouldDiscoverEvents(): bool
  {
    return false;
  }
}
