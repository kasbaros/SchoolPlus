<?php

namespace App\Providers;

use App\Services\fees\FeesCalculationService;
use Illuminate\Support\ServiceProvider;



class FeesServiceProvider extends ServiceProvider
{
  public function register(): void
  {
    $this->mergeConfigFrom(
      __DIR__ . '/../../config/fees.php', 'fees'
    );

    $this->app->singleton(FeesCalculationService::class, function ($app) {
      return new FeesCalculationService(
        $app['config']['fees.level_mappings']
      );
    });
  }

  public function boot()
  {
    $this->publishes([
      __DIR__ . '/../../config/fees.php' => config_path('fees.php'),
    ], 'config');
  }
}
