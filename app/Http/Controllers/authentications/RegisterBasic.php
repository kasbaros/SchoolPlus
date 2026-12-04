<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\School;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class RegisterBasic extends Controller
{
  public function index()
  {
    return view('content.authentications.auth-register-basic');
  }

  public function register(Request $request): RedirectResponse
  {
    $validator = Validator::make($request->all(), [
      'name' => 'required|string|max:255',
      'email' => 'required|email|max:255|unique:users',
      'password' => 'required|string|min:8|confirmed',
      'terms' => 'required|accepted',
    ]);

    if ($validator->fails()) {
      return redirect()->route('auth-register-basic')
        ->withErrors($validator)
        ->withInput();
    }

    $token = $request->input('token');

    if ($token) {
      $invitation = Invitation::where('token', $token)->first();

      if (!$invitation || $invitation->expires_at < Carbon::now()) {
        return redirect()->route('auth-register-basic')
          ->withErrors(['token' => 'Invalid or expired invitation token.'])
          ->withInput();
      }

      $school_id = $invitation->school_id;
    } else {
      $school_id = null;
    }

    try {
      $user = User::create([
        'name' => $request['name'],
        'email' => $request['email'],
        'password' => Hash::make($request['password']),
        'isTwoFactorEnabled' => false,
        'school_id' => $school_id,
        'email_verified_at' => Carbon::now(),
      ]);

      $defaultRole = Role::where('name', 'default')->first();
      $user->roles()->attach($defaultRole);

      if ($school_id) {
        School::where('id', $school_id)->update(['status' => 'active']);
      }

      event(new Registered($user));

      Auth::guard()->logout();

      return redirect()->route('auth-login-basic')
        ->with('success', 'Your account has been created. Please check your email to verify your account.');
    } catch (Exception $e) {
      Log::error('User registration failed: ' . $e->getMessage());
      return back()
        ->with('error', 'An error occurred during registration. Please try again.')
        ->withInput();
    }
  }
}
