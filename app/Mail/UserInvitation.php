<?php

namespace App\Mail;

use App\Models\Invitation;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class UserInvitation extends Mailable
{
  use Queueable, SerializesModels;

  public Invitation $invitation;

  public function __construct(Invitation $invitation)
  {
    $this->invitation = $invitation;
  }

  public function build(): UserInvitation
  {
    try {
      $acceptUrl = route('invitation.show', ['token' => $this->invitation->token]);

      Log::debug('Building invitation email', [
        'invitation_id' => $this->invitation->id,
        'recipient' => $this->invitation->email,
        'accept_url' => $acceptUrl,
        'token' => $this->invitation->token,
        'route_name' => 'invitation.show',
        'expires_at' => $this->invitation->expires_at->format('F j, Y'),
      ]);

      return $this->markdown('email.invitation')
        ->subject('You have been invited to join SchoolPlus')
        ->with([
          'acceptUrl' => $acceptUrl,
          'expiresAt' => $this->invitation->expires_at->format('F j, Y'),
        ]);
    } catch (Exception $e) {
      Log::error('Failed to build invitation email', [
        'message' => $e->getMessage(),
        'invitation_id' => $this->invitation->id,
        'trace' => $e->getTraceAsString()
      ]);
      throw $e;
    }
  }
}
