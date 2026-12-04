<?php

namespace App\Http\Controllers\users;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptInvitationRequest;
use App\Models\User;
use App\Services\invitations\UserInvitationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class InvitationController extends Controller
{
  protected UserInvitationService $invitationService;

  public function __construct(UserInvitationService $invitationService)
  {
    $this->invitationService = $invitationService;
  }

  public function accept(string $token): View|RedirectResponse
  {
    Log::debug("Invitation accept called with token: $token");

    Log::debug("Accept method reached successfully");

    $invitation = $this->invitationService->validateInvitation($token);

    Log::debug("Invitation validate result:", ['invitation' => $invitation]);

    if (!$invitation) {
      Log::debug("No valid invitation found, redirecting to login");
      return redirect()->route('auth-login-basic')
        ->with('error', 'This invitation is invalid or has expired.');
    }

    Log::debug("Returning view with invitation data");
    return view('content.authentications.accept-invitation', [
      'invitation' => $invitation,
      'email' => $invitation->email
    ]);
  }


  public function register(AcceptInvitationRequest $request, string $token): RedirectResponse
  {
    $invitation = $this->invitationService->validateInvitation($token);

    if (!$invitation) {
      return redirect()->route('login')
        ->with('error', 'This invitation is invalid or has expired.');
    }

    try {
      DB::beginTransaction();

      $fullName = trim($request->first_name . ' ' . $request->last_name);

      Log::info('Creating user with fullName: ' . $fullName);

      $role = $invitation->role_id ? Role::findById($invitation->role_id) : null;
      $roleName = $role ? $role->name : null;

      $user = User::create([
        'name' => $fullName,
        'email' => $invitation->email,
        'password' => Hash::make($request->password),
        'school_id' => $invitation->school_id,
        'is_teacher' => true,
        'teacher_id' => $invitation->teacher_id,
        'gender' => $request->gender,
        'phone_number' => $request->phone_number,
        'date_of_birth' => $request->date_of_birth,
        'address' => $request->address,
        'email_verified_at' => now(),
        'role' => $roleName,
      ]);

      Log::info('User created successfully! User ID: ' . $user->id);

      $invitation->update(['accepted_at' => now()]);

      if ($role) {
        $user->assignRole($role);
      } else {
        $user->assignDefaultRole();
      }

      DB::commit();

      auth()->login($user);

      return redirect()->route('auth-login-basic')
        ->with('success', 'Great having you onboard! Try logging in and if you fail, please verify your email address using the link that comes up.');
    } catch (Exception $e) {
      Log::error('Error creating user: ' . $e->getMessage());
      DB::rollBack();
      return back()->with('error', 'An error occurred while creating your account. Please try again.');
    }
  }

}
