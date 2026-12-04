<?php

namespace App\Services\emailing;

use App\Mail\TwoFactorEmail;
use Illuminate\Support\Facades\Mail;

class EmailService
{
  public function sendTwoFactorCode($user, $secret): void
  {
    Mail::to($user->email)->send(new TwoFactorEmail($user, $secret));
  }
}
