<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Models\SetupToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AdminSetupController extends Controller
{
  public function setup(Request $request, string $token)
  {
    $token = trim($token);
    Log::info("Attempting setup with token: $token", [
      'length' => strlen($token),
      'hex' => unpack('H*', $token)[1]
    ]);

    $originalSchoolId = session('tenant_school_id');
    session()->forget('tenant_school_id');

    try {
      $setupToken = $this->getSetupToken($token);

      if (!$setupToken) {
        Log::warning("School ID not found for token: $token");
        return redirect()->route('auth-login-basic')->withErrors(['token' => 'Token not found or expired.']);
      }

      $expiresAt = Carbon::parse($setupToken->expires_at);
      Log::info("Token expiration details", [
        'current_time' => Carbon::now()->toDateTimeString(),
        'expires_at' => $expiresAt->toDateTimeString()
      ]);

      if ($expiresAt < Carbon::now()) {
        Log::warning("Setup token expired for token: {$token}");
        return redirect()->route('auth-login-basic')->withErrors(['token' => 'Token expired. Please request a new setup link.']);
      }

      $user = User::withoutGlobalScopes()->find($setupToken->user_id);

      if (!$user) {
        Log::warning("Setup token not found: $token");
        return redirect()->route('auth-login-basic')->withErrors(['token' => 'Token not found or expired.']);
      }

      Log::info("Valid setup token accessed for user ID: {$user->id}", [
        'school_id' => $user->school_id
      ]);

      if ($user->email_verified_at !== null) {
        return redirect()->route('login')->withErrors(['token' => 'This setup link has already been used.']);
      }

      session(['tenant_school_id' => $user->school_id]);

      return view('content.authentications.admin-setup', compact('user', 'token'));
    } finally {
      if ($originalSchoolId) {
        session(['tenant_school_id' => $originalSchoolId]);
      }
    }
  }

  private function getSetupToken(string $token): ?SetupToken
  {
    $hashedToken = hash('sha256', $token);
    return SetupToken::where('token', $hashedToken)
      ->where('expires_at', '>', Carbon::now())
      ->first();
  }


  public function completeSetup(Request $request)
  {
    $request->validate([
      'password' => ['required', 'string', 'min:8', 'confirmed'],
      'one_time_password' => ['required', 'string'],
    ]);


    $token = trim($request->input('token'));
    Log::info("Attempting to complete setup with token: $token", [
      'length' => strlen($token),
      'hex' => unpack('H*', $token)[1]
    ]);

    $originalSchoolId = session('tenant_school_id');
    session()->forget('tenant_school_id');

    try {
      $setupToken = $this->getSetupToken($token);

      if (!$setupToken) {
        Log::warning("School ID not found for token: $token");
        return redirect()->route('auth-login-basic')->withErrors(['token' => 'Token not found or expired.']);
      }

      $expiresAt = Carbon::parse($setupToken->expires_at);
      Log::info("Token expiration details", [
        'current_time' => Carbon::now()->toDateTimeString(),
        'expires_at' => $expiresAt->toDateTimeString()
      ]);

      if ($expiresAt < Carbon::now()) {
        Log::warning("Setup token expired for token: {$token}");
        return redirect()->route('auth-login-basic')->withErrors(['token' => 'Token expired. Please request a new setup link.']);
      }

      $user = User::withoutGlobalScopes()->find($setupToken->user_id);

      if (!$user) {
        Log::warning("User not found on completeSetup: $token");
        return redirect()->route('auth-login-basic')->withErrors(['user' => 'User not found.']);
      }


      Log::info("Valid completion setup for user ID: {$user->id}", [
        'school_id' => $user->school_id
      ]);

      if (Hash::check($request->one_time_password, $user->password)) {
        $user->password = Hash::make($request->password);
        $user->email_verified_at = Carbon::now();
        $user->save();

        $setupToken->delete();

        return redirect()->route('auth-login-basic')->with('status', 'Account has been verified. Use your new password to login.');
      } else {
        return back()->withErrors(['one_time_password' => 'Invalid temporary password provided.']);
      }


    } finally {
      if ($originalSchoolId) {
        session(['tenant_school_id' => $originalSchoolId]);
      }
    }
  }


}
