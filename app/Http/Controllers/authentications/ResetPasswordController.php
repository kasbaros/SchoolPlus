<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
  public function showResetForm(Request $request, $token)
  {
    return view('content.authentications.reset-password', ['token' => $token, 'email' => $request->email]);
  }

  public function reset(Request $request)
  {
    $request->validate([
      'token' => 'required',
      'email' => 'required|email',
      'password' => 'required|min:8|confirmed',
    ]);

    Log::info('Password reset attempt', [
      'email' => $request->email,
      'token' => $request->token
    ]);

    try {
      $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
          $user->forceFill([
            'password' => Hash::make($password)
          ])->setRememberToken(Str::random(60));

          $user->save();

          event(new PasswordReset($user));
        }
      );

      $tokenStored = DB::table('password_resets')->where('token', $request->token)->exists();

      Log::info('Password reset successful', [
        'email' => $request->email,
        'status' => $status,
        'token_stored' => $tokenStored
      ]);
    } catch (Exception $e) {
      Log::error('Password reset failed', ['exception' => $e->getMessage()]);
      return back()->withErrors(['email' => [__('Password reset failed')]]);
    }

    return $status === Password::PASSWORD_RESET
      ? redirect()->route('auth-login-basic')->with('status', __($status))
      : back()->withErrors(['email' => [__($status)]]);
  }
}
