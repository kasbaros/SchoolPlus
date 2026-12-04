<?php

namespace App\Mail;

use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SchoolOnboardingMail extends Mailable
{
  use Queueable, SerializesModels;

  public $school;
  public $tempPassword;
  public $verifyToken;
  public $expiration;

  public function __construct(School $school, $tempPassword, $verifyToken, $expiration)
  {
    $this->school = $school;
    $this->tempPassword = $tempPassword;
    $this->verifyToken = $verifyToken;
    $this->expiration = $expiration;
  }

  public function build()
  {
    return $this->markdown('email.school_onboarding')
      ->with([
        'school' => $this->school,
        'tempPassword' => $this->tempPassword,
        'verifyToken' => $this->verifyToken,
        'expiration' => $this->expiration,
      ]);
  }
}
