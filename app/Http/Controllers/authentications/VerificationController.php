<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;


class VerificationController extends Controller
{
  use VerifiesEmails;

  protected $redirectTo = '/two-factor-settings';

  public function __construct()
  {
    $this->middleware('auth');
    $this->middleware('signed')->only('verify');
    $this->middleware('throttle:6,1')->only('verify', 'resend');
  }

  protected function verified(Request $request): \Illuminate\Foundation\Application|Redirector|Application|RedirectResponse
  {
    return redirect($this->redirectPath())->with('verified', true);
  }
}
