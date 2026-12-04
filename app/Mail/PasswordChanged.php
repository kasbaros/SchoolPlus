<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordChanged extends Mailable
{
  use Queueable, SerializesModels;

  public $user;



  public function __construct(User $user)
  {
    $this->user = $user;
  }



  public function build(): self
  {
    return $this->subject('Password Change Notification')
      ->markdown('email.password-changed');
  }
}
