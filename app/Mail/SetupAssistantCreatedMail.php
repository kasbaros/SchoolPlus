<?php

namespace App\Mail;

use App\Models\School;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SetupAssistantCreatedMail extends Mailable
{
  use Queueable, SerializesModels;

  public $school;
  public $setupAssistant;
  public $username;
  public $password;
  public $expirationDate;



  public function __construct(
    School $school,
    User   $setupAssistant,
    string $username,
    string $password,
    string $expirationDate
  )
  {
    $this->school = $school;
    $this->setupAssistant = $setupAssistant;
    $this->username = $username;
    $this->password = $password;
    $this->expirationDate = $expirationDate;
  }



  public function build()
  {
    return $this->subject('Setup Assistant Account Created for ' . $this->school->name)
      ->markdown('email.setup_assistant_email')
      ->with([
        'school' => $this->school,
        'username' => $this->username,
        'password' => $this->password,
        'expirationDate' => $this->expirationDate,
        'loginUrl' => route('auth-login-basic'),
      ]);
  }
}
