<?php
//
//namespace App\Http\Controllers\users;
//
//use App\Http\Controllers\Controller;
//use App\Http\Requests\BulkTeacherInviteRequest;
//use App\Http\Requests\UserStoreRequest;
//use App\Models\Teacher;
//use App\Models\User;
//use App\Services\invitations\UserInvitationService;
//use Exception;
//use Illuminate\Contracts\View\View;
//use Illuminate\Http\RedirectResponse;
//use Illuminate\Http\Request;
//use Illuminate\Support\Facades\Hash;
//use Illuminate\Support\Facades\Log;
//use Illuminate\Support\Str;
//use Spatie\Permission\Models\Role;
//
//class UserController extends Controller
//{
//  protected UserInvitationService $invitationService;
//
//  public function __construct(UserInvitationService $invitationService)
//  {
//    $this->invitationService = $invitationService;
//  }
//
//  public function index(Request $request): View
//  {
//    $search = $request->input('search');
//    $sort_by = $request->input('sort_by', 'id');
//    $sort_order = $request->input('sort_order', 'asc');
//
//    $currentSchoolId = auth()->user()->school_id;
//
//    if (!$currentSchoolId) {
//      Log::warning('User attempted to access users index without a school_id', [
//        'user_id' => auth()->id(),
//        'user_email' => auth()->user()->email,
//        'ip_address' => $request->ip(),
//      ]);
//
//      return view('content.users.index', [
//        'users' => collect([])->paginate(10),
//        'roles' => Role::all(),
//        'teachers' => collect([]),
//        'search' => $search,
//        'sort_by' => $sort_by,
//        'sort_order' => $sort_order,
//      ])->with('error', 'Your account is not associated with any school. Please contact the system administrator for assistance.');
//    }
//
//    $users = User::query()
//      ->when($search, function ($query, $search) {
//        $query->where('name', 'like', "%{$search}%")
//          ->orWhere('email', 'like', "%{$search}%")
//          ->orWhereHas('roles', function ($query) use ($search) {
//            $query->where('name', 'like', "%{$search}%");
//          });
//      })
//      ->with('roles')
//      ->where('school_id', $currentSchoolId)
//      ->orderBy($sort_by, $sort_order)
//      ->paginate(10)
//      ->appends(['search' => $search, 'sort_by' => $sort_by, 'sort_order' => $sort_order]);
//
//    $teachers = Teacher::select('id', 'first_name', 'last_name', 'email', 'status', 'school_id')
//      ->where('school_id', $currentSchoolId)
//      ->whereNotIn('id', User::whereNotNull('teacher_id')
//        ->where('school_id', $currentSchoolId)
//        ->pluck('teacher_id'))
//      ->where('status', 'active')
//      ->orderBy('first_name', 'asc')
//      ->orderBy('last_name', 'asc')
//      ->get();
//
//    Log::info('Fetched unassigned teachers for school', [
//      'school_id' => $currentSchoolId,
//      'user_id' => auth()->id(),
//      'teacher_count' => $teachers->count(),
//    ]);
//
//    return view('content.users.index', compact(
//      'users',
//      'teachers',
//      'search',
//      'sort_by',
//      'sort_order'
//    ))->with('roles', Role::all());
//  }
//
//  public function invite(Request $request): RedirectResponse
//  {
//    Log::debug('Starting invite process', [
//      'email' => $request->email,
//      'role_id' => $request->role_id
//    ]);
//
//    try {
//      $request->validate([
//        'email' => [
//          'required',
//          'email',
//          \Illuminate\Validation\Rule::unique('users', 'email')->where(function ($query) {
//            return $query->where('school_id', auth()->user()->school_id);
//          })
//        ],
//        'role_id' => 'required|exists:roles,id'
//      ]);
//
//      Log::debug('Validation passed, proceeding with invitation');
//
//      if (!method_exists($this->invitationService, 'inviteTeacher')) {
//        Log::error('Method inviteTeacher does not exist in invitationService');
//        return back()->with('error', 'We encountered a system configuration issue. Please try again or contact support if the problem persists.');
//      }
//
//      $invitation = $this->invitationService->inviteTeacher(
//        $request->email,
//        $request->role_id
//      );
//
//      Log::debug('Invitation response received', ['invitation' => $invitation ? 'created' : 'null']);
//
//      if (!$invitation) {
//        Log::warning('Invitation not created', [
//          'email' => $request->email,
//          'role_id' => $request->role_id
//        ]);
//        return back()->with('error', 'An invitation has already been sent to this email address. Please check if the user has already received an invitation.');
//      }
//
//      Log::info('Invitation sent successfully', [
//        'email' => $request->email,
//        'invitation_id' => $invitation->id ?? 'No ID available'
//      ]);
//
//      return redirect()->route('users.index')->with('success', 'Invitation sent successfully to ' . $request->email);
//    } catch (Exception $e) {
//      Log::error('Exception in invite method', [
//        'message' => $e->getMessage(),
//        'trace' => $e->getTraceAsString()
//      ]);
//
//      return back()->with('error', 'We encountered an issue while sending the invitation. Please try again in a few moments.');
//    }
//  }
//
//  public function store(UserStoreRequest $request): RedirectResponse
//  {
//    try {
//      $validated = $request->validated();
//
//      $user = User::create([
//        'name' => $validated['name'],
//        'email' => $validated['email'],
//        'password' => Hash::make($validated['password'] ?? Str::random(10)),
//        'school_id' => auth()->user()->school_id,
//        'gender' => $validated['gender'],
//        'phone_number' => $validated['phone_number'],
//        'date_of_birth' => $validated['date_of_birth'],
//        'address' => $validated['address'],
//      ]);
//
//      $user->assignDefaultRole();
//      $user->sendEmailVerificationNotification();
//
//      return redirect()->route('users.index')->with('success', 'User created successfully!');
//    } catch (Exception $e) {
//      Log::error('Error creating user', [
//        'message' => $e->getMessage(),
//        'trace' => $e->getTraceAsString()
//      ]);
//
//      // Handle specific database errors
//      if (str_contains($e->getMessage(), 'Duplicate entry') && str_contains($e->getMessage(), 'users_email_unique')) {
//        return back()->with('error', 'This email address is already registered in the system. Please use a different email address or check if the user already exists.');
//      }
//
//      if (str_contains($e->getMessage(), 'Integrity constraint violation')) {
//        return back()->with('error', 'We encountered a data conflict. This may happen if the information provided conflicts with existing records. Please verify the details and try again.');
//      }
//
//      return back()->with('error', 'We encountered an issue while creating the user. Please check the information and try again.');
//    }
//  }
//
//  public function bulkInviteTeachers(BulkTeacherInviteRequest $request): RedirectResponse
//  {
//    try {
//      $invitations = $this->invitationService->inviteTeachers($request->teacher_ids);
//      return redirect()->route('users.index')->with('success', count($invitations) . ' invitations sent successfully!');
//    } catch (Exception $e) {
//      Log::error('Error in bulk teacher invitation', [
//        'message' => $e->getMessage(),
//        'trace' => $e->getTraceAsString()
//      ]);
//
//      return back()->with('error', 'We encountered an issue while sending some invitations. Please try again or contact support if the problem continues.');
//    }
//  }
//
//  public function assignTeacherToUser(Request $request): RedirectResponse
//  {
//    try {
//      $currentSchoolId = auth()->user()->school_id;
//      if (!$currentSchoolId) {
//        Log::warning('User attempted to assign teacher without a school_id', [
//          'user_id' => auth()->id(),
//          'user_email' => auth()->user()->email,
//          'ip_address' => $request->ip(),
//        ]);
//        return back()->with('error', 'Your account is not associated with any school. Please contact the system administrator for assistance.');
//      }
//
//      $request->validate([
//        'teacher_id' => [
//          'required',
//          'exists:teachers,id',
//          function ($attribute, $value, $fail) use ($currentSchoolId) {
//            $teacher = Teacher::find($value);
//            if ($teacher && $teacher->school_id !== $currentSchoolId) {
//              $fail('The selected teacher is not associated with your school.');
//            }
//            if ($teacher && $teacher->status !== 'active') {
//              $fail('The selected teacher account is not currently active.');
//            }
//          },
//        ],
//        'roles' => 'required|array',
//        'roles.*' => 'exists:roles,id',
//      ]);
//
//      $teacher = Teacher::where('id', $request->teacher_id)
//        ->where('school_id', $currentSchoolId)
//        ->firstOrFail();
//
//      // Check for existing user with this email in the same school
//      $existingUser = User::where('email', $teacher->email)->where('school_id', $currentSchoolId)->first();
//      if ($existingUser) {
//        return back()->with('error', 'A user account already exists for this teacher\'s email address in your school.');
//      }
//
//      $plainPassword = Str::random(8);
//
//      $user = User::create([
//        'name' => $teacher->name,
//        'email' => $teacher->email,
//        'password' => bcrypt($plainPassword),
//        'gender' => $teacher->gender,
//        'phone_number' => $teacher->phone_number,
//        'date_of_birth' => $teacher->date_of_birth,
//        'address' => $teacher->address,
//        'teacher_id' => $teacher->id,
//        'is_teacher' => true,
//        'school_id' => $currentSchoolId,
//        'email_verified_at' => now(),
//      ]);
//
//      $user->roles()->attach($request->roles);
//
//      Log::info('Teacher assigned to user', [
//        'user_id' => $user->id,
//        'teacher_id' => $teacher->id,
//        'school_id' => $currentSchoolId,
//        'roles' => $request->roles,
//        'created_by' => auth()->id(),
//      ]);
//
//      return redirect()->route('users.index')->with('user_created_success', [
//        'title' => 'User Account Created Successfully!',
//        'message' => "A user account has been created for {$teacher->first_name} {$teacher->last_name}.",
//        'details' => [
//          'teacher_name' => "{$teacher->first_name} {$teacher->last_name}",
//          'email' => $teacher->email,
//          'initial_password' => $plainPassword,
//          'role' => $user->roles->first()->name,
//        ],
//        'admin_instructions' => [
//          'Send the login credentials to the teacher via secure communication (phone call, in-person, or encrypted email)',
//          'Inform them that they must change their password on first login',
//          'Ensure they understand their role and permissions within the system',
//          'Provide them with the system URL and basic usage guidelines'
//        ],
//        'user_instructions' => [
//          'Login using your email address and the temporary password provided',
//          'You will be required to change your password immediately after first login by going to your profile page and change password',
//          'Complete your profile information under the Profile tab',
//          'Contact the administrator if you experience any login issues',
//          'Keep your login credentials secure and do not share them with others'
//        ],
//        'security_note' => 'For security reasons, ensure the temporary password is communicated through a secure channel and changed promptly.'
//      ]);
//
//    } catch (Exception $e) {
//      Log::error('Error assigning teacher to user', [
//        'message' => $e->getMessage(),
//        'trace' => $e->getTraceAsString(),
//        'school_id' => auth()->user()->school_id,
//        'user_id' => auth()->id(),
//      ]);
//
//      // Handle specific error cases
//      if (str_contains($e->getMessage(), 'Duplicate entry') && str_contains($e->getMessage(), 'users_email_unique')) {
//        return back()->with('error', 'This email address is already registered in the system. A user account may already exist for this teacher.');
//      }
//
//      if (str_contains($e->getMessage(), 'Integrity constraint violation')) {
//        return back()->with('error', 'We encountered a data conflict while creating the user account. This may happen if the teacher information conflicts with existing records.');
//      }
//
//      return back()->with('error', 'We encountered an issue while creating the user account. Please try again or contact support if the problem continues.');
//    }
//  }
//
//  public function editRole(User $user): View
//  {
//    $roles = Role::all();
//    $assigned_roles = $user->roles->pluck('id')->toArray();
//    return view('content.users.editRole', compact('user', 'roles', 'assigned_roles'));
//  }
//
//  public function updateRole(Request $request, User $user): RedirectResponse
//  {
//    try {
//      $request->validate([
//        'roles' => 'required|array',
//        'roles.*' => 'exists:roles,id',
//      ]);
//
//      $user->roles()->sync($request->roles);
//
//      return redirect()->route('users.index')->with('success', 'User roles updated successfully!');
//    } catch (Exception $e) {
//      Log::error('Error updating user roles', [
//        'user_id' => $user->id,
//        'message' => $e->getMessage(),
//        'trace' => $e->getTraceAsString()
//      ]);
//      return back()->with('error', 'We were unable to update the user roles. Please try again.');
//    }
//  }
//
//  public function destroy(User $user): RedirectResponse
//  {
//    if (auth()->id() === $user->id) {
//      return redirect()->route('users.index')
//        ->with('error', 'For security reasons, you cannot delete your own account.');
//    }
//
//    if ($user->hasRole(['super-admin', 'admin'])) {
//      $adminCount = User::role(['super-admin', 'admin'])->count();
//      if ($adminCount <= 1) {
//        return redirect()->route('users.index')
//          ->with('error', 'Cannot delete this account as it is the last administrator account in the system.');
//      }
//    }
//
//    if ($this->isUserActiveElsewhere($user)) {
//      return redirect()->route('users.index')
//        ->with('warning', 'This user appears to be currently active. For safety, consider deactivating the account instead of deleting it.');
//    }
//
//    if ($user->isTeacher() && $this->teacherHasCriticalData($user)) {
//      return redirect()->route('users.index')
//        ->with('error', 'This teacher account contains important data (students, classes, grading-scales, etc.). To preserve this information, please deactivate the account instead of deleting it.');
//    }
//
//    Log::warning('User deletion executed', [
//      'deleted_user_id' => $user->id,
//      'deleted_user_email' => $user->email,
//      'deleted_user_roles' => $user->roles->pluck('name')->toArray(),
//      'deleted_by_user_id' => auth()->id(),
//      'deleted_by_user_email' => auth()->user()->email,
//      'ip_address' => request()->ip(),
//      'user_agent' => request()->userAgent(),
//      'is_teacher' => $user->isTeacher(),
//      'teacher_id' => $user->teacher_id,
//    ]);
//
//    $user->roles()->detach();
//    $user->twoFactorAuthentications()->delete();
//    $user->delete();
//
//    return redirect()->route('users.index')
//      ->with('success', 'User account has been successfully deleted!');
//  }
//
//  private function isUserActiveElsewhere(User $user): bool
//  {
//    return $user->last_active_at && $user->last_active_at->gt(now()->subMinutes(5));
//  }
//
//  private function teacherHasCriticalData(User $user): bool
//  {
//    if (!$user->isTeacher() || !$user->teacher) {
//      return false;
//    }
//
//    return $user->teacher->students()->exists() ||
//      $user->teacher->classes()->exists() ||
//      $user->teacher->assignments()->exists() ||
//      $user->teacher->grading-scales()->exists();
//  }
//
//  public function restore($id): RedirectResponse
//  {
//    try {
//      $user = User::withTrashed()->findOrFail($id);
//      $user->restore();
//
//      return redirect()->route('users.index')->with('success', 'User account has been successfully restored!');
//    } catch (Exception $e) {
//      Log::error('Error restoring user', [
//        'user_id' => $id,
//        'message' => $e->getMessage()
//      ]);
//      return back()->with('error', 'We were unable to restore the user account. Please try again.');
//    }
//  }
//
//  public function deactivate(User $user): RedirectResponse
//  {
//    if (auth()->id() === $user->id) {
//      return redirect()->route('users.index')
//        ->with('error', 'You cannot deactivate your own account.');
//    }
//
//    if ($user->hasRole(['super-admin', 'admin'])) {
//      $activeAdminCount = User::role(['super-admin', 'admin'])
//        ->whereNull('deactivated_at')
//        ->count();
//
//      if ($activeAdminCount <= 1) {
//        return redirect()->route('users.index')
//          ->with('error', 'Cannot deactivate this account as it is the last active administrator account.');
//      }
//    }
//
//    $user->update(['deactivated_at' => now()]);
//
//    Log::info('User deactivated', [
//      'deactivated_user_id' => $user->id,
//      'deactivated_by' => auth()->id(),
//      'reason' => 'Manual deactivation'
//    ]);
//
//    return redirect()->route('users.index')
//      ->with('success', 'User account has been deactivated successfully!');
//  }
//
//  public function activate(User $user): RedirectResponse
//  {
//    $user->update(['deactivated_at' => null]);
//
//    Log::info('User activated', [
//      'activated_user_id' => $user->id,
//      'activated_by' => auth()->id()
//    ]);
//
//    return redirect()->route('users.index')
//      ->with('success', 'User account has been activated successfully!');
//  }
//}


namespace App\Http\Controllers\users;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkTeacherInviteRequest;
use App\Http\Requests\UserStoreRequest;
use App\Models\Teacher;
use App\Models\User;
use App\Services\invitations\UserInvitationService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
  protected UserInvitationService $invitationService;

  public function __construct(UserInvitationService $invitationService)
  {
    $this->invitationService = $invitationService;
  }

  public function index(Request $request): View
  {
    $search = $request->input('search');
    $sort_by = $request->input('sort_by', 'id');
    $sort_order = $request->input('sort_order', 'asc');

    $currentSchoolId = auth()->user()->school_id;

    if (!$currentSchoolId) {
      Log::warning('User attempted to access users index without a school_id', [
        'user_id' => auth()->id(),
        'user_email' => auth()->user()->email,
        'ip_address' => $request->ip(),
      ]);

      return view('content.users.index', [
        'users' => collect([])->paginate(10),
        'roles' => collect([]),
        'schoolRoles' => collect([]),
        'teachers' => collect([]),
        'search' => $search,
        'sort_by' => $sort_by,
        'sort_order' => $sort_order,
      ])->with('error', 'Your account is not associated with any school.');
    }

    // DON'T eager load roles with constraints - load them normally
    $users = User::query()
      ->when($search, function ($query, $search) {
        $query->where('users.name', 'like', "%{$search}%")
          ->orWhere('users.email', 'like', "%{$search}%");
      })
      ->with('roles') // Simple eager load without constraints
      ->where('users.school_id', $currentSchoolId)
      ->orderBy($sort_by, $sort_order)
      ->paginate(10)
      ->appends(['search' => $search, 'sort_by' => $sort_by, 'sort_order' => $sort_order]);

    $teachers = Teacher::select('id', 'first_name', 'last_name', 'email', 'status', 'school_id')
      ->where('teachers.school_id', $currentSchoolId)
      ->whereNotIn('id', User::whereNotNull('teacher_id')
        ->where('users.school_id', $currentSchoolId)
        ->pluck('teacher_id'))
      ->where('status', 'active')
      ->orderBy('first_name', 'asc')
      ->orderBy('last_name', 'asc')
      ->get();

    $schoolRoles = $this->getSchoolRoles();

    return view('content.users.index', compact(
      'users',
      'teachers',
      'search',
      'sort_by',
      'sort_order',
      'schoolRoles'
    ))->with('roles', $schoolRoles);
  }

  /**
   * Get roles scoped to the current school
   * Only fetch roles that belong to the authenticated user's school
   */
  private function getSchoolRoles()
  {
    $currentSchoolId = auth()->user()->school_id;

    if (!$currentSchoolId) {
      return collect([]);
    }

    // Fetch ONLY roles that belong to the current school
    return Role::where('school_id', $currentSchoolId)
      ->orderBy('name')
      ->get();
  }

  public function invite(Request $request): RedirectResponse
  {
    Log::debug('Starting invite process', [
      'email' => $request->email,
      'role_id' => $request->role_id
    ]);

    try {
      $currentSchoolId = auth()->user()->school_id;

      $request->validate([
        'email' => [
          'required',
          'email',
          Rule::unique('users', 'email')->where(function ($query) use ($currentSchoolId) {
            return $query->where('school_id', $currentSchoolId);
          })
        ],
        'role_id' => [
          'required',
          'exists:roles,id',
          function ($attribute, $value, $fail) use ($currentSchoolId) {
            $role = Role::find($value);
            // CRITICAL: Ensure role belongs to the current school
            if (!$role || $role->school_id != $currentSchoolId) {
              $fail('The selected role does not belong to your school.');
            }
          }
        ]
      ]);

      Log::debug('Validation passed, proceeding with invitation');

      if (!method_exists($this->invitationService, 'inviteTeacher')) {
        Log::error('Method inviteTeacher does not exist in invitationService');
        return back()->with('error', 'We encountered a system configuration issue. Please try again or contact support if the problem persists.');
      }

      $invitation = $this->invitationService->inviteTeacher(
        $request->email,
        $request->role_id
      );

      Log::debug('Invitation response received', ['invitation' => $invitation ? 'created' : 'null']);

      if (!$invitation) {
        Log::warning('Invitation not created', [
          'email' => $request->email,
          'role_id' => $request->role_id
        ]);
        return back()->with('error', 'An invitation has already been sent to this email address. Please check if the user has already received an invitation.');
      }

      Log::info('Invitation sent successfully', [
        'email' => $request->email,
        'invitation_id' => $invitation->id ?? 'No ID available',
        'school_id' => $currentSchoolId,
      ]);

      return redirect()->route('users.index')->with('success', 'Invitation sent successfully to ' . $request->email);
    } catch (Exception $e) {
      Log::error('Exception in invite method', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);

      return back()->with('error', 'We encountered an issue while sending the invitation. Please try again in a few moments.');
    }
  }

  public function store(UserStoreRequest $request): RedirectResponse
  {
    try {
      $validated = $request->validated();

      $user = User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'password' => Hash::make($validated['password'] ?? Str::random(10)),
        'school_id' => auth()->user()->school_id,
        'gender' => $validated['gender'],
        'phone_number' => $validated['phone_number'],
        'date_of_birth' => $validated['date_of_birth'],
        'address' => $validated['address'],
      ]);

      $user->assignDefaultRole();
      $user->sendEmailVerificationNotification();

      return redirect()->route('users.index')->with('success', 'User created successfully!');
    } catch (Exception $e) {
      Log::error('Error creating user', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);

      if (str_contains($e->getMessage(), 'Duplicate entry') && str_contains($e->getMessage(), 'users_email_unique')) {
        return back()->with('error', 'This email address is already registered in the system. Please use a different email address or check if the user already exists.');
      }

      if (str_contains($e->getMessage(), 'Integrity constraint violation')) {
        return back()->with('error', 'We encountered a data conflict. This may happen if the information provided conflicts with existing records. Please verify the details and try again.');
      }

      return back()->with('error', 'We encountered an issue while creating the user. Please check the information and try again.');
    }
  }

  public function bulkInviteTeachers(BulkTeacherInviteRequest $request): RedirectResponse
  {
    try {
      $invitations = $this->invitationService->inviteTeachers($request->teacher_ids);
      return redirect()->route('users.index')->with('success', count($invitations) . ' invitations sent successfully!');
    } catch (Exception $e) {
      Log::error('Error in bulk teacher invitation', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);

      return back()->with('error', 'We encountered an issue while sending some invitations. Please try again or contact support if the problem continues.');
    }
  }

  public function assignTeacherToUser(Request $request): RedirectResponse
  {
    try {
      $currentSchoolId = auth()->user()->school_id;
      if (!$currentSchoolId) {
        Log::warning('User attempted to assign teacher without a school_id', [
          'user_id' => auth()->id(),
          'user_email' => auth()->user()->email,
          'ip_address' => $request->ip(),
        ]);
        return back()->with('error', 'Your account is not associated with any school. Please contact the system administrator for assistance.');
      }

      $request->validate([
        'teacher_id' => [
          'required',
          'exists:teachers,id',
          function ($attribute, $value, $fail) use ($currentSchoolId) {
            $teacher = Teacher::find($value);
            if ($teacher && $teacher->school_id !== $currentSchoolId) {
              $fail('The selected teacher is not associated with your school.');
            }
            if ($teacher && $teacher->status !== 'active') {
              $fail('The selected teacher account is not currently active.');
            }
          },
        ],
        'roles' => 'required|array',
        'roles.*' => [
          'exists:roles,id',
          function ($attribute, $value, $fail) use ($currentSchoolId) {
            $role = Role::find($value);
            // CRITICAL: Ensure each role belongs to the current school
            if (!$role || $role->school_id != $currentSchoolId) {
              $fail('One or more selected roles do not belong to your school.');
            }
          }
        ],
      ]);

      $teacher = Teacher::where('id', $request->teacher_id)
        ->where('school_id', $currentSchoolId)
        ->firstOrFail();

      $existingUser = User::where('email', $teacher->email)->where('school_id', $currentSchoolId)->first();
      if ($existingUser) {
        return back()->with('error', 'A user account already exists for this teacher\'s email address in your school.');
      }

      $plainPassword = Str::random(8);

      $user = User::create([
        'name' => $teacher->name,
        'email' => $teacher->email,
        'password' => bcrypt($plainPassword),
        'gender' => $teacher->gender,
        'phone_number' => $teacher->phone_number,
        'date_of_birth' => $teacher->date_of_birth,
        'address' => $teacher->address,
        'teacher_id' => $teacher->id,
        'is_teacher' => true,
        'school_id' => $currentSchoolId,
        'email_verified_at' => now(),
      ]);

      $user->roles()->attach($request->roles);

      Log::info('Teacher assigned to user', [
        'user_id' => $user->id,
        'teacher_id' => $teacher->id,
        'school_id' => $currentSchoolId,
        'roles' => $request->roles,
        'role_names' => Role::whereIn('id', $request->roles)->pluck('name')->toArray(),
        'created_by' => auth()->id(),
      ]);

      return redirect()->route('users.index')->with('user_created_success', [
        'title' => 'User Account Created Successfully!',
        'message' => "A user account has been created for {$teacher->first_name} {$teacher->last_name}.",
        'details' => [
          'teacher_name' => "{$teacher->first_name} {$teacher->last_name}",
          'email' => $teacher->email,
          'initial_password' => $plainPassword,
          'role' => $user->roles->first()->name,
        ],
        'admin_instructions' => [
          'Send the login credentials to the teacher via secure communication (phone call, in-person, or encrypted email)',
          'Inform them that they must change their password on first login',
          'Ensure they understand their role and permissions within the system',
          'Provide them with the system URL and basic usage guidelines'
        ],
        'user_instructions' => [
          'Login using your email address and the temporary password provided',
          'You will be required to change your password immediately after first login by going to your profile page and change password',
          'Complete your profile information under the Profile tab',
          'Contact the administrator if you experience any login issues',
          'Keep your login credentials secure and do not share them with others'
        ],
        'security_note' => 'For security reasons, ensure the temporary password is communicated through a secure channel and changed promptly.'
      ]);

    } catch (Exception $e) {
      Log::error('Error assigning teacher to user', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'school_id' => auth()->user()->school_id,
        'user_id' => auth()->id(),
      ]);

      if (str_contains($e->getMessage(), 'Duplicate entry') && str_contains($e->getMessage(), 'users_email_unique')) {
        return back()->with('error', 'This email address is already registered in the system. A user account may already exist for this teacher.');
      }

      if (str_contains($e->getMessage(), 'Integrity constraint violation')) {
        return back()->with('error', 'We encountered a data conflict while creating the user account. This may happen if the teacher information conflicts with existing records.');
      }

      return back()->with('error', 'We encountered an issue while creating the user account. Please try again or contact support if the problem continues.');
    }
  }

  public function editRole(User $user): View
  {
    $schoolRoles = $this->getSchoolRoles();
    $assigned_roles = $user->roles->pluck('id')->toArray();

    return view('content.users.editRole', compact('user', 'schoolRoles', 'assigned_roles'));
  }

  public function updateRole(Request $request, User $user): RedirectResponse
  {
    // Prevent users from modifying their own roles (except super-admin)
    if (auth()->id() === $user->id && !auth()->user()->hasRole('super-admin')) {
      return back()->with('error', 'You cannot modify your own roles for security reasons.');
    }

    // Ensure user belongs to the same school
    if ($user->school_id !== auth()->user()->school_id) {
      Log::warning('Attempt to modify user from different school', [
        'actor_user_id' => auth()->id(),
        'target_user_id' => $user->id,
        'actor_school_id' => auth()->user()->school_id,
        'target_school_id' => $user->school_id,
      ]);
      return back()->with('error', 'You can only modify users from your own school.');
    }

    try {
      $currentSchoolId = auth()->user()->school_id;

      $request->validate([
        'roles' => 'required|array|min:1',
        'roles.*' => [
          'exists:roles,id',
          function ($attribute, $value, $fail) use ($currentSchoolId) {
            $role = Role::find($value);
            // CRITICAL: Validate that each role belongs to the current school
            if (!$role || $role->school_id != $currentSchoolId) {
              $fail('One or more selected roles do not belong to your school.');
            }
          }
        ],
      ], [
        'roles.required' => 'Please select at least one role.',
        'roles.min' => 'Please select at least one role.',
      ]);

      $oldRoles = $user->roles->pluck('name')->toArray();

      // Sync roles - this will only attach roles from the current school
      $user->roles()->sync($request->roles);

      $newRoles = $user->fresh()->roles->pluck('name')->toArray();

      Log::info('User roles updated', [
        'user_id' => $user->id,
        'user_email' => $user->email,
        'old_roles' => $oldRoles,
        'new_roles' => $newRoles,
        'updated_by' => auth()->id(),
        'school_id' => $currentSchoolId,
      ]);

      return redirect()->route('users.index')->with('success', 'User roles updated successfully!');
    } catch (ValidationException $e) {
      return back()->withErrors($e->errors())->withInput();
    } catch (Exception $e) {
      Log::error('Error updating user roles', [
        'user_id' => $user->id,
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      return back()->with('error', 'We were unable to update the user roles. Please try again.');
    }
  }

  public function destroy(User $user): RedirectResponse
  {
    if (auth()->id() === $user->id) {
      return redirect()->route('users.index')
        ->with('error', 'For security reasons, you cannot delete your own account.');
    }

    if ($user->hasRole(['super-admin', 'admin'])) {
      $adminCount = User::role(['super-admin', 'admin'])->count();
      if ($adminCount <= 1) {
        return redirect()->route('users.index')
          ->with('error', 'Cannot delete this account as it is the last administrator account in the system.');
      }
    }

    if ($this->isUserActiveElsewhere($user)) {
      return redirect()->route('users.index')
        ->with('warning', 'This user appears to be currently active. For safety, consider deactivating the account instead of deleting it.');
    }

    if ($user->isTeacher() && $this->teacherHasCriticalData($user)) {
      return redirect()->route('users.index')
        ->with('error', 'This teacher account contains important data (students, classes, grading-scales, etc.). To preserve this information, please deactivate the account instead of deleting it.');
    }

    Log::warning('User deletion executed', [
      'deleted_user_id' => $user->id,
      'deleted_user_email' => $user->email,
      'deleted_user_roles' => $user->roles->pluck('name')->toArray(),
      'deleted_by_user_id' => auth()->id(),
      'deleted_by_user_email' => auth()->user()->email,
      'ip_address' => request()->ip(),
      'user_agent' => request()->userAgent(),
      'is_teacher' => $user->isTeacher(),
      'teacher_id' => $user->teacher_id,
    ]);

    $user->roles()->detach();
    $user->twoFactorAuthentications()->delete();
    $user->delete();

    return redirect()->route('users.index')
      ->with('success', 'User account has been successfully deleted!');
  }

  private function isUserActiveElsewhere(User $user): bool
  {
    return $user->last_active_at && $user->last_active_at->gt(now()->subMinutes(5));
  }

  private function teacherHasCriticalData(User $user): bool
  {
    if (!$user->isTeacher() || !$user->teacher) {
      return false;
    }

    return $user->teacher->students()->exists() ||
      $user->teacher->classes()->exists() ||
      $user->teacher->assignments()->exists() ||
      $user->teacher->grades()->exists();
  }

  public function restore($id): RedirectResponse
  {
    try {
      $user = User::withTrashed()->findOrFail($id);
      $user->restore();

      return redirect()->route('users.index')->with('success', 'User account has been successfully restored!');
    } catch (Exception $e) {
      Log::error('Error restoring user', [
        'user_id' => $id,
        'message' => $e->getMessage()
      ]);
      return back()->with('error', 'We were unable to restore the user account. Please try again.');
    }
  }

  public function deactivate(User $user): RedirectResponse
  {
    if (auth()->id() === $user->id) {
      return redirect()->route('users.index')
        ->with('error', 'You cannot deactivate your own account.');
    }

    if ($user->hasRole(['super-admin', 'admin'])) {
      $activeAdminCount = User::role(['super-admin', 'admin'])
        ->whereNull('deactivated_at')
        ->count();

      if ($activeAdminCount <= 1) {
        return redirect()->route('users.index')
          ->with('error', 'Cannot deactivate this account as it is the last active administrator account.');
      }
    }

    $user->update(['deactivated_at' => now()]);

    Log::info('User deactivated', [
      'deactivated_user_id' => $user->id,
      'deactivated_by' => auth()->id(),
      'reason' => 'Manual deactivation'
    ]);

    return redirect()->route('users.index')
      ->with('success', 'User account has been deactivated successfully!');
  }

  public function activate(User $user): RedirectResponse
  {
    $user->update(['deactivated_at' => null]);

    Log::info('User activated', [
      'activated_user_id' => $user->id,
      'activated_by' => auth()->id()
    ]);

    return redirect()->route('users.index')
      ->with('success', 'User account has been activated successfully!');
  }
}
