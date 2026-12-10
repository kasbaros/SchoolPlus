<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** "Set up your account" email with a one-time link to choose a password. */
class AccountSetupNotification extends Notification implements ShouldQueue
{
  use Queueable;

  public function __construct(
    public string $setupUrl,
    public Carbon $expiresAt,
    public string $schoolName,
    public ?string $addedBy = null,
  ) {
  }

  public function via($notifiable): array
  {
    return ['mail'];
  }

  public function toMail($notifiable): MailMessage
  {
    return (new MailMessage)
      ->subject("Set up your {$this->schoolName} account on SchoolPlus")
      ->markdown('email.account-setup', [
        'name' => $notifiable->name,
        'email' => $notifiable->email,
        'setupUrl' => $this->setupUrl,
        'expiresAt' => $this->expiresAt->timezone(config('app.timezone'))->format('l j F, g:i a'),
        'schoolName' => $this->schoolName,
        'addedBy' => $this->addedBy,
      ]);
  }
}
