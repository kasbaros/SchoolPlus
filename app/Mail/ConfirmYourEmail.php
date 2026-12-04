<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

class ConfirmYourEmail extends Mailable
{
  use Queueable, SerializesModels;

  public $user;



  public function __construct(User $user)
  {
    $this->user = $user;
  }

  public function build()
  {
    $verificationUrl = URL::temporarySignedRoute(
      'verification.verify',
      Carbon::now()->addMinutes(config('auth.verification.expire', 60)),
      ['id' => $this->user->getKey()]
    );

    return $this->view('email.confirmEmail')
      ->with(['verificationUrl' => $verificationUrl]);
  }



  public function envelope(): Envelope
  {
    return new Envelope(
      subject: 'Confirm Your Email',
    );
  }



  public function attachments(): array
  {
    return [];
  }
}
