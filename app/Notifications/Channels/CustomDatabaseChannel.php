<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;

class CustomDatabaseChannel extends DatabaseChannel
{


  protected function buildPayload($notifiable, Notification $notification)
  {
    $payload = parent::buildPayload($notifiable, $notification);

    if (isset($payload['data']) && is_array($payload['data']) && isset($payload['data']['school_id'])) {
      $payload['school_id'] = $payload['data']['school_id'];
    }

    return $payload;
  }
}
