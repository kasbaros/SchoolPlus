<?php

namespace App\Http\Controllers\roles_and_permissions;

use App\Http\Controllers\Controller;
use App\Mail\UserInvitation;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Mail;

class InvitationController extends Controller
{
  public function __construct()
  {
    $this->middleware(['auth', 'permission:invite users']);
  }

  public function store(Request $request)
  {
    $request->validate([
      'email' => [
        'required',
        'email',
        \Illuminate\Validation\Rule::unique('users', 'email')->where(function ($query) {
          return $query->where('school_id', auth()->user()->school_id);
        })
      ],
      'role_id' => 'required|exists:roles,id'
    ]);

    $invitation = Invitation::create([
      'school_id' => auth()->user()->school_id,
      'token' => Str::random(32),
      'role_id' => $request->role_id,
      'expires_at' => now()->addDays(7)
    ]);

    Mail::to($request->email)->send(new UserInvitation($invitation));

    return response()->json([
      'message' => 'Invitation sent successfully'
    ]);
  }
}
