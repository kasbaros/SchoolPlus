<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Log;

class LogVerifiedUser
{
  public function handle(Verified $event): void
  {
    Log::info('User verified their email', ['user_id' => $event->user->id]);
  }
}
