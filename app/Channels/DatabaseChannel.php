<?php

namespace App\Channels;

use Illuminate\Notifications\Channels\DatabaseChannel as BaseDatabaseChannel;
use Illuminate\Notifications\Notification;

class DatabaseChannel extends BaseDatabaseChannel
{
  protected function buildPayload($notifiable, Notification $notification): array
  {
    $payload = parent::buildPayload($notifiable, $notification);
    if (isset($notification->deduplicationId)) {
      $payload['dedupe_id'] = $notification->deduplicationId;
    }
    return $payload;
  }
}
