<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailBase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class CustomVerifyEmail extends VerifyEmailBase implements ShouldQueue
{
  use Queueable;

  protected $verificationUrl;

  public function __construct(string $verificationUrl)
  {
    $this->verificationUrl = $verificationUrl;
  }

  public function via($notifiable)
  {
    return ['mail'];
  }

  public function toMail($notifiable): MailMessage
  {
    return (new MailMessage)
      ->subject('Verify Email Address')
      ->markdown('content.authentications.verify-email', ['verificationUrl' => $this->verificationUrl]);
  }
}
