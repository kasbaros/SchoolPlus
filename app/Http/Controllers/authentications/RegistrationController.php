<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\School;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class RegistrationController extends Controller
{
  public function showRegistrationForm($token): View|\Illuminate\Foundation\Application|Factory|RedirectResponse|Application
  {
    $invitation = Invitation::where('token', $token)->firstOrFail();
    Log::info('Token:', ['token' => $token]);

    if ($invitation->expires_at < Carbon::now()) {
      return redirect()->route('login')->withErrors(['token' => 'Invitation has expired.']);
    }

    return view('content.authentications.first_time_registration', compact('invitation'));
  }

  public function register(Request $request)
  {
    $invitation = Invitation::where('token', $request->input('token'))->firstOrFail();

    if ($invitation->expires_at < Carbon::now()) {
      return redirect()->route('login')->withErrors(['token' => 'Invitation has expired.']);
    }

    $user = User::create([
      'name' => $request->input('name'),
      'email' => $request->input('email'),
      'password' => Hash::make($request->input('password')),
      'email_verified_at' => Carbon::now(),
      'school_id' => $invitation->school_id,
    ]);

    $school = School::findOrFail($invitation->school_id);
    $school->update(['status' => 'active']);


    return redirect()->route('login')->with('status', 'Registration successful. Please login.');
  }
}
