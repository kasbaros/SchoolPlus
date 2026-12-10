<?php

namespace App\Http\Controllers\users;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserStoreRequest;
use App\Models\Invitation;
use App\Models\Teacher;
use App\Models\User;
use App\Services\users\StaffAccountService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
  /** Legacy `users.role` values that grant everything through the old fallback. */
  private const LEGACY_ADMIN_ROLES = ['admin', 'super-admin'];

  public function __construct(private StaffAccountService $accounts)
  {
  }

  public function index(Request $request): View
  {
    $schoolId = auth()->user()->school_id;
    $search = trim((string) $request->input('search', ''));
    $status = in_array($request->input('status'), ['invited', 'active', 'deactivated'], true) ? $request->input('status') : 'all';
    $sortBy = $request->input('sort_by') === 'name' ? 'name' : 'created_at';
    $sortOrder = $request->input('sort_order') === 'asc' ? 'asc' : 'desc';
    if ($request->input('sort_by') === 'name' && !$request->filled('sort_order')) {
      $sortOrder = 'asc';
    }

    if (!$schoolId) {
      abort(403, 'Your account is not linked to a school.');
    }

    $base = User::query()->where('users.school_id', $schoolId);

    $counts = [
      'all' => (clone $base)->count(),
      'invited' => $this->scopeStatus(clone $base, 'invited')->count(),
      'active' => $this->scopeStatus(clone $base, 'active')->count(),
      'deactivated' => $this->scopeStatus(clone $base, 'deactivated')->count(),
    ];

    $users = $this->scopeStatus(clone $base, $status)
      ->when($search !== '', function (Builder $q) use ($search) {
        $q->where(function (Builder $q) use ($search) {
          $q->where('users.name', 'like', "%{$search}%")
            ->orWhere('users.email', 'like', "%{$search}%")
            ->orWhere('users.phone_number', 'like', "%{$search}%")
            ->orWhereHas('roles', fn ($r) => $r->where('roles.name', 'like', "%{$search}%"));
        });
      })
      ->with(['roles', 'teacher:id,first_name,last_name,subject_specialization'])
      ->orderBy("users.{$sortBy}", $sortOrder)
      ->paginate(15)
      ->withQueryString();

    $links = $this->accounts->latestLinks($users->getCollection()->pluck('email'));

    // Active teachers without a linked login. A teacher whose email already has a login here gets linked on save.
    $linkedTeacherIds = User::where('users.school_id', $schoolId)->whereNotNull('teacher_id')->pluck('teacher_id');
    $existingEmails = User::where('users.school_id', $schoolId)->pluck('email')->map(fn ($e) => strtolower($e))->flip();
    $teachers = Teacher::select('id', 'first_name', 'last_name', 'email', 'phone_number', 'subject_specialization')
      ->where('teachers.school_id', $schoolId)
      ->where('status', 'active')
      ->whereNotIn('id', $linkedTeacherIds)
      ->orderBy('first_name')->orderBy('last_name')
      ->get()
      ->each(function ($t) use ($existingEmails) {
        $t->has_login = $t->email && $existingEmails->has(strtolower($t->email));
      });

    $roles = $this->schoolRoles();

    return view('content.users.index', [
      'users' => $users,
      'links' => $links,
      'teachers' => $teachers,
      'roles' => $roles,
      'counts' => $counts,
      'status' => $status,
      'search' => $search,
      'sort_by' => $sortBy,
      'sort_order' => $sortOrder,
      'linkHours' => StaffAccountService::LINK_HOURS,
    ]);
  }

  /** Add a person: create (or link) the account, give it roles, email a set-up link. */
  public function store(UserStoreRequest $request): RedirectResponse
  {
    $schoolId = auth()->user()->school_id;
    $data = $request->validated();
    $teacher = null;

    if ($data['source'] === 'teacher') {
      $teacher = Teacher::where('school_id', $schoolId)->findOrFail($data['teacher_id']);
      if (User::where('users.school_id', $schoolId)->where('teacher_id', $teacher->id)->exists()) {
        throw ValidationException::withMessages(['teacher_id' => "{$teacher->name} already has an account."]);
      }
      if (!$teacher->email) {
        throw ValidationException::withMessages([
          'teacher_id' => "{$teacher->name} has no email on their teacher record. Add one on the Teachers page first.",
        ]);
      }
      $data['name'] = trim("{$teacher->first_name} {$teacher->last_name}");
      $data['email'] = strtolower(trim($teacher->email));
      $data['phone_number'] = $data['phone_number'] ?? $teacher->phone_number;
      $data['gender'] = $teacher->gender;
    }

    $existing = User::withoutGlobalScopes()->where('email', $data['email'])->first();
    if ($existing && (int) $existing->school_id !== (int) $schoolId) {
      throw ValidationException::withMessages([
        $teacher ? 'teacher_id' : 'email' => 'That email is already used by an account at another school. Use a different address.',
      ]);
    }
    if ($existing && !$teacher) {
      throw ValidationException::withMessages(['email' => "{$existing->name} already has an account with that email."]);
    }

    try {
      $result = $this->accounts->add($data, $data['roles'], $teacher, (bool) ($data['send_sms'] ?? false));
    } catch (Exception $e) {
      Log::error('Adding a staff account failed', ['error' => $e->getMessage(), 'by' => auth()->id()]);

      return back()->withInput()->with('error', 'The account could not be created. Nothing was saved; please try again.');
    }

    /** @var User $user */
    $user = $result['user'];

    return redirect()->route('users.index')->with('account_added', [
      'user_id' => $user->id,
      'name' => $user->name,
      'email' => $user->email,
      'phone' => $user->phone_number,
      'roles' => $result['roles'],
      'linked' => $result['linked'],
      'link_sent' => $result['link_sent'],
      'sms_sent' => $result['sms_sent'],
      'expires_at' => $result['expires_at']?->toIso8601String(),
      'is_teacher' => (bool) $teacher,
    ]);
  }

  /** Email a fresh set-up link; any older link stops working. */
  public function resendSetup(User $user): RedirectResponse
  {
    $this->ensureSameSchool($user);

    if ($user->isDeactivated()) {
      return back()->with('error', "{$user->name} is deactivated. Reactivate them before sending a link.");
    }

    $hasOpenLink = Invitation::where('email', $user->email)->whereNull('accepted_at')->exists();
    // A set-up link replaces the password, so only for people who have never signed in
    // (including accounts from the old flow, whose password nobody ever saw).
    if ($user->email_verified_at && !$hasOpenLink && !$user->hasNeverSignedIn()) {
      return back()->with('info', "{$user->name} has signed in before. If they've forgotten their password, they can use “Forgot password” on the sign-in page.");
    }

    $link = $this->accounts->sendSetupLink($user);
    Log::info('Set-up link resent', ['user_id' => $user->id, 'by' => auth()->id()]);

    if (!$link['sent']) {
      return back()->with('error', "The email to {$user->email} could not be queued. Check the mail settings and try again.");
    }

    return back()->with('success', "A new set-up link is on its way to {$user->email}. It expires " . $link['expires_at']->diffForHumans() . '. Older links no longer work.');
  }

  public function updateRole(Request $request, User $user): RedirectResponse
  {
    $this->ensureSameSchool($user);

    if (auth()->id() === $user->id && !auth()->user()->hasRole('super-admin')) {
      return back()->with('error', 'You cannot change your own roles. Ask another administrator.');
    }

    $schoolId = auth()->user()->school_id;
    $request->validate([
      'roles' => ['required', 'array', 'min:1'],
      'roles.*' => ['integer', \Illuminate\Validation\Rule::exists('roles', 'id')->where('school_id', $schoolId)],
    ], [
      'roles.required' => 'Pick at least one role.',
      'roles.*.exists' => 'One of the roles does not belong to your school.',
    ]);

    $oldRoles = $user->roles->pluck('name')->all();
    $schoolRoles = Role::whereIn('id', $request->roles)->where('school_id', $schoolId)->orderBy('name')->get();

    DB::transaction(function () use ($user, $schoolRoles, $schoolId) {
      // Keep roles this page does not manage (the system-wide admin role), replace the school's roles.
      $keep = $user->roles->filter(fn ($r) => (int) $r->school_id !== (int) $schoolId)
        ->mapWithKeys(fn ($r) => [$r->id => ['school_id' => $r->pivot->school_id]]);
      $new = $schoolRoles->mapWithKeys(fn ($r) => [$r->id => ['school_id' => $schoolId]]);
      $user->roles()->sync($keep->union($new)->all());

      // The legacy column still grants permissions through the old fallback, so keep it in step,
      // except for administrators, whose admin access this page cannot grant or remove.
      if (!in_array($user->role, self::LEGACY_ADMIN_ROLES, true)) {
        $user->forceFill(['role' => $schoolRoles->first()->name])->saveQuietly(); // quiet: UserObserver would re-sync roles by name
      }
    });

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Log::info('User roles updated', [
      'user_id' => $user->id, 'old_roles' => $oldRoles, 'new_roles' => $schoolRoles->pluck('name')->all(),
      'by' => auth()->id(), 'school_id' => $schoolId,
    ]);

    return redirect()->route('users.index', $request->only('status', 'search', 'page'))
      ->with('success', "{$user->name} now has: " . $schoolRoles->pluck('name')->join(', ', ' and ') . '.');
  }

  public function destroy(User $user): RedirectResponse
  {
    $this->ensureSameSchool($user);

    if (auth()->id() === $user->id) {
      return back()->with('error', 'You cannot delete your own account.');
    }

    if ($this->isAdmin($user) && $this->adminCount() <= 1) {
      return back()->with('error', 'This is the school’s last administrator, so it cannot be deleted.');
    }

    if ($user->last_active_at && $user->last_active_at->gt(now()->subMinutes(5))) {
      return back()->with('warning', "{$user->name} was active in the last few minutes. Deactivate the account instead, or try again later.");
    }

    if ($this->teacherHasRecords($user)) {
      return back()->with('error', "{$user->name}’s teacher record has subjects, assignments or a department. Deactivate the account instead so that history is kept.");
    }

    Log::warning('User deleted', [
      'deleted_user_id' => $user->id, 'roles' => $user->roles->pluck('name')->all(),
      'teacher_id' => $user->teacher_id, 'by' => auth()->id(), 'ip' => request()->ip(),
    ]);

    DB::transaction(function () use ($user) {
      Invitation::where('email', $user->email)->whereNull('accepted_at')->update(['expires_at' => now()]);
      $user->roles()->detach();
      $user->twoFactorAuthentications()->delete();
      $user->delete();
    });

    return back()->with('success', "{$user->name}’s account was deleted. Their teacher record, if any, is unchanged.");
  }

  public function deactivate(User $user): RedirectResponse
  {
    $this->ensureSameSchool($user);

    if (auth()->id() === $user->id) {
      return back()->with('error', 'You cannot deactivate your own account.');
    }

    if ($this->isAdmin($user) && $this->adminCount(activeOnly: true) <= 1) {
      return back()->with('error', 'This is the school’s last active administrator, so it cannot be deactivated.');
    }

    $user->update(['deactivated_at' => now()]);
    Invitation::where('email', $user->email)->whereNull('accepted_at')->update(['expires_at' => now()]);

    Log::info('User deactivated', ['user_id' => $user->id, 'by' => auth()->id()]);

    return back()->with('success', "{$user->name} can no longer sign in. Reactivate them any time.");
  }

  public function activate(User $user): RedirectResponse
  {
    $this->ensureSameSchool($user);

    $user->update(['deactivated_at' => null]);
    Log::info('User activated', ['user_id' => $user->id, 'by' => auth()->id()]);

    return back()->with('success', "{$user->name} can sign in again.");
  }

  // ------------------------------------------------------------------

  private function scopeStatus(Builder $q, string $status): Builder
  {
    $openInvite = fn ($sub) => $sub->select(DB::raw(1))->from('invitations')
      ->whereColumn('invitations.email', 'users.email')->whereNull('invitations.accepted_at');

    return match ($status) {
      'invited' => $q->whereNull('users.deactivated_at')->whereNull('users.email_verified_at')->whereExists($openInvite),
      'active' => $q->whereNull('users.deactivated_at')->where(fn ($q) => $q->whereNotNull('users.email_verified_at')->orWhereNotExists($openInvite)),
      'deactivated' => $q->whereNotNull('users.deactivated_at'),
      default => $q,
    };
  }

  private function schoolRoles()
  {
    return Role::where('school_id', auth()->user()->school_id)->withCount('permissions')->orderBy('name')->get();
  }

  private function ensureSameSchool(User $user): void
  {
    abort_unless((int) $user->school_id === (int) auth()->user()->school_id, 404);
  }

  private function isAdmin(User $user): bool
  {
    return $user->hasRole(['super-admin', 'admin']) || in_array($user->role, self::LEGACY_ADMIN_ROLES, true);
  }

  private function adminCount(bool $activeOnly = false): int
  {
    return User::where('users.school_id', auth()->user()->school_id)
      ->when($activeOnly, fn ($q) => $q->whereNull('users.deactivated_at'))
      ->where(fn ($q) => $q->whereIn('users.role', self::LEGACY_ADMIN_ROLES)
        ->orWhereHas('roles', fn ($r) => $r->whereIn('roles.name', self::LEGACY_ADMIN_ROLES)))
      ->count();
  }

  private function teacherHasRecords(User $user): bool
  {
    $teacher = $user->teacher;
    if (!$teacher) {
      return false;
    }

    return $teacher->subjects()->exists()
      || $teacher->assignments()->exists()
      || $teacher->departmentAsHead()->exists();
  }
}
