<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TwoFactorEmail extends Mailable
{
  use Queueable, SerializesModels;

  protected $user;
  protected $secret;



  public function __construct($user, $secret)
  {
    $this->user = $user;
    $this->secret = $secret;
  }



  public function build()
  {
    return $this->view('emails.two-factor')
      ->subject('Your Two-Factor Authentication Code')
      ->with([
        'user' => $this->user,
        'secret' => $this->secret,
      ]);
  }
}
