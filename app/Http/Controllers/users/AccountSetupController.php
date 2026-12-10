<?php

namespace App\Http\Controllers\users;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\users\StaffAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Public page where a newly added staff member chooses their password from the emailed link. */
class AccountSetupController extends Controller
{
  public function __construct(private StaffAccountService $accounts)
  {
  }

  public function show(string $token): View|RedirectResponse
  {
    $link = $this->accounts->findOpenLink($token);
    $user = $link ? User::withoutGlobalScopes()->where('email', $link->email)->first() : null;

    if (!$link || !$user) {
      return view('content.authentications.account-setup-expired');
    }

    return view('content.authentications.account-setup', [
      'token' => $token,
      'user' => $user,
      'schoolName' => $user->school?->name,
      'expiresAt' => $link->expires_at,
      // Someone else is signed in on this browser (an admin testing the link, say): their session is left alone.
      'signedInAs' => Auth::check() && Auth::id() !== $user->id ? Auth::user()->name : null,
    ]);
  }

  public function store(Request $request, string $token): RedirectResponse
  {
    $link = $this->accounts->findOpenLink($token);
    $user = $link ? User::withoutGlobalScopes()->where('email', $link->email)->first() : null;

    if (!$link || !$user) {
      return redirect()->route('account.setup', $token);
    }

    $request->validate([
      'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
    ], [], ['password' => 'password']);

    DB::transaction(function () use ($user, $link, $request) {
      $user->forceFill([
        'password' => $request->input('password'),
        // The link reached their inbox, so the address is confirmed.
        'email_verified_at' => $user->email_verified_at ?? now(),
      ])->save();
      $link->update(['accepted_at' => now()]);
    });

    Log::info('Staff account set up', ['user_id' => $user->id]);

    return redirect()->route('auth-login-basic')
      ->withInput(['email-username' => $user->email])
      ->with('success', 'Your password is set. Sign in to start using SchoolPlus.');
  }
}
