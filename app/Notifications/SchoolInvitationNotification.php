<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SchoolInvitationNotification extends Notification
{
  use Queueable;

  protected $token;

  public function __construct($token)
  {
    $this->token = $token;
  }

  public function via($notifiable)
  {
    return ['mail'];
  }

  public function toMail($notifiable): MailMessage
  {
    return (new MailMessage)
      ->subject('Invitation to Register')
      ->line('You have been invited to register.')
      ->action('Register Now', route('register-form', ['token' => $this->token]))
      ->line('Thank you for using our application!');
  }
}
