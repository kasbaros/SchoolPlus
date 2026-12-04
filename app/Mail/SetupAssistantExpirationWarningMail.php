<?php

namespace App\Mail;

use App\Models\School;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SetupAssistantExpirationWarningMail extends Mailable
{
  use Queueable, SerializesModels;

  public $school;
  public $assistant;
  public $expiresAt;



  public function __construct(School $school, User $assistant, Carbon $expiresAt)
  {
    $this->school = $school;
    $this->assistant = $assistant;
    $this->expiresAt = $expiresAt;
  }



  public function build()
  {
    return $this->subject('Setup Assistant Expiration Warning')
      ->view('emails.setup_assistant_expiration_warning')
      ->with([
        'schoolName' => $this->school->name,
        'assistantUsername' => $this->assistant->username,
        'expirationDate' => $this->expiresAt->toFormattedDateString(),
      ]);
  }
}
