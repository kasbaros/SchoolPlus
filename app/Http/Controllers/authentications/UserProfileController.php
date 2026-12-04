<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Mail\EmailChanged;
use App\Mail\PasswordChanged;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class UserProfileController extends Controller
{
  public function index(Request $request): Factory|View|Application
  {
    $user = $request->user();

    $enabled2FAMethods = DB::table('two_factor_authentications')
      ->where('user_id', $user->id)
      ->where('is_enabled', true)
      ->pluck('method');

    return view('content.profile.index', compact('user', 'enabled2FAMethods'));
  }

  public function updatePassword(Request $request): RedirectResponse
  {
    $request->validate([
      'current_password' => 'required',
      'new_password' => 'required|string|min:8|confirmed',
    ]);

    $user = $request->user();

    if (!Hash::check($request->current_password, $user->password)) {
      return redirect()->route('profile.index')->withErrors(['current_password' => 'Current password is incorrect']);
    }

    try {
      $user->update(['password' => Hash::make($request->new_password)]);

      Mail::to($user->email)->send(new PasswordChanged($user));

      auth()->logout();

      return redirect()->route('auth-login-basic')->with('status', 'Password updated successfully. Please log in with your new password.');
    } catch (Exception $e) {
      return redirect()->route('profile.index')->withErrors(['error' => 'An error occurred while updating the password. Please try again.']);
    }
  }

  public function deactivateAccount(Request $request): RedirectResponse
  {
    $user = $request->user();

    $user->update(['deactivated_at' => now()]);

    $user->save();

    auth()->logout();

    return redirect()->route('auth-login-basic')->with('status', 'Your account has been deactivated successfully. If you will require its reactivation, please contact support after a period of 30 days!');
  }

  public function updateEmail(Request $request): RedirectResponse
  {
    $request->validate([
      'new_email' => 'required|email|unique:users,email',
      'confirm_password' => 'required',
    ]);

    $user = $request->user();

    if (!Hash::check($request->confirm_password, $user->password)) {
      return redirect()->route('profile.index')->withErrors(['confirm_password' => 'Password is incorrect']);
    }

    try {
      $user->update(['email' => $request->new_email]);

      Mail::to($request->new_email)->send(new EmailChanged($user));

      Log::info('EmailChanged Mail sent to ' . $request->new_email . ' for user ID ' . $user->id);

      auth()->logout();

      Log::info('User with ID ' . $user->id . ' logged out.');

      return redirect()->route('auth-login-basic')->with('status', 'Email updated successfully. Please log in with your new email.');
    } catch (Exception $e) {
      Log::error('Failed to send EmailChanged Mail: ' . $e->getMessage());
      return redirect()->route('profile.index')->withErrors(['error' => 'An error occurred while updating the email. Please try again.']);
    }
  }

}
