<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** In-app notice about duty: an upcoming turn, or a report flagged for the head teacher. */
class DutyNotice extends Notification
{
  use Queueable;

  public function __construct(public string $subject, public string $message, public ?string $url = null)
  {
  }

  public function via(mixed $notifiable): array
  {
    return ['database'];
  }

  public function toArray(mixed $notifiable): array
  {
    return [
      'subject' => $this->subject,
      'message' => $this->message,
      'url' => $this->url,
      'type' => 'primary',
      'school_id' => $notifiable->school_id ?? null,
    ];
  }
}
