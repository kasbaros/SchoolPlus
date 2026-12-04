<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorNotification extends Notification implements ShouldQueue
{
  use Queueable;

  public function __construct()
  {
  }

  public function via($notifiable): array
  {
    return ['mail'];
  }

  public function toMail($notifiable): MailMessage
  {
    return (new MailMessage)
      ->line('Your Two-Factor Authentication has been reset.')
      ->action('Login', url('/login'))
      ->line('Thank you for using our application!');
  }

  public function toArray($notifiable): array
  {
    return [
    ];
  }
}
