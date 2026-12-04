<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use View;

class MenuServiceProvider extends ServiceProvider
{


  public function register(): void
  {
  }


  public function boot(): void
  {
    $verticalMenuJson = file_get_contents(base_path('resources/menu/verticalMenu.json'));
    $verticalMenuData = json_decode($verticalMenuJson);

    View::share('menuData', [$verticalMenuData]);
  }
}
