<?php

namespace App\Services\users;

use App\Models\Invitation;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\AccountSetupNotification;
use App\Services\SMS\SMSService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Creates staff accounts and their one-time set-up links.
 *
 * Nobody ever sees or logs a password: the account starts with a random hash, and the person
 * chooses their own password through a link that is stored only as a SHA-256 hash in `invitations`.
 */
class StaffAccountService
{
  public const LINK_HOURS = 72;

  /**
   * Create an account (or link an existing one to a teacher record) and send the set-up link.
   *
   * @return array{user: User, linked: bool, link_sent: bool, sms_sent: bool, expires_at: ?Carbon, roles: array}
   */
  public function add(array $data, array $roleIds, ?Teacher $teacher, bool $sendSms = false): array
  {
    $schoolId = auth()->user()->school_id;
    $roles = $this->schoolRoles($roleIds, $schoolId);

    $existing = User::withoutGlobalScopes()->where('email', $data['email'])->first();

    // A teacher who already has a login in this school (from before teacher records were linked).
    if ($existing && $teacher && (int) $existing->school_id === (int) $schoolId) {
      DB::transaction(function () use ($existing, $teacher, $roles, $schoolId) {
        $existing->forceFill(['teacher_id' => $teacher->id, 'is_teacher' => true])->save();
        $this->attachRoles($existing, $roles, $schoolId, keepExisting: true);
      });

      Log::info('Existing user linked to teacher', [
        'user_id' => $existing->id, 'teacher_id' => $teacher->id, 'by' => auth()->id(),
      ]);

      return [
        'user' => $existing->fresh(), 'linked' => true, 'link_sent' => false, 'sms_sent' => false,
        'expires_at' => null, 'roles' => $existing->fresh()->roles->pluck('name')->all(),
      ];
    }

    $user = DB::transaction(function () use ($data, $roles, $teacher, $schoolId) {
      $user = new User();
      $user->forceFill([
        'name' => $data['name'],
        'email' => $data['email'],
        'phone_number' => $data['phone_number'] ?? null,
        'gender' => $data['gender'] ?? null,
        // Unusable until the person sets their own through the link.
        'password' => Hash::make(Str::random(64)),
        'school_id' => $schoolId,
        'teacher_id' => $teacher?->id,
        'is_teacher' => (bool) $teacher,
        'email_verified_at' => null,
      ])->save();

      $this->attachRoles($user, $roles, $schoolId);

      return $user;
    });

    Log::info('Staff account created', [
      'user_id' => $user->id, 'teacher_id' => $teacher?->id, 'roles' => $roles->pluck('name')->all(), 'by' => auth()->id(),
    ]);

    $link = $this->sendSetupLink($user);
    $smsSent = $sendSms && $user->phone_number ? $this->sendSmsNotice($user) : false;

    return [
      'user' => $user, 'linked' => false, 'link_sent' => $link['sent'], 'sms_sent' => $smsSent,
      'expires_at' => $link['expires_at'], 'roles' => $roles->pluck('name')->all(),
    ];
  }

  /**
   * Replace any open link for this user with a new one and email it.
   *
   * @return array{sent: bool, expires_at: Carbon}
   */
  public function sendSetupLink(User $user): array
  {
    $plain = Str::random(48);
    $expiresAt = now()->addHours(self::LINK_HOURS);

    DB::transaction(function () use ($user, $plain, $expiresAt) {
      // Only one live link at a time: older ones stop working.
      Invitation::where('email', $user->email)->whereNull('accepted_at')->where('expires_at', '>', now())
        ->update(['expires_at' => now()]);

      Invitation::create([
        'school_id' => $user->school_id,
        'teacher_id' => $user->teacher_id,
        'email' => $user->email,
        'role_id' => $user->roles()->value('roles.id'),
        'token' => hash('sha256', $plain),
        'expires_at' => $expiresAt,
      ]);
    });

    try {
      $user->notify(new AccountSetupNotification(
        route('account.setup', ['token' => $plain]),
        $expiresAt,
        $user->school?->name ?? config('app.name'),
        auth()->user()?->name,
        // Accounts added through this flow stay unconfirmed until set up; a confirmed one existed before
        // (for example from the old "Add a teacher" flow), so the email shouldn't call it new.
        existingAccount: (bool) $user->email_verified_at,
      ));
      $sent = true;
    } catch (Throwable $e) {
      Log::error('Could not queue the account set-up email', ['user_id' => $user->id, 'error' => $e->getMessage()]);
      $sent = false;
    }

    return ['sent' => $sent, 'expires_at' => $expiresAt];
  }

  /** The open set-up link for a token, or null when it is unknown, used or expired. */
  public function findOpenLink(string $plainToken): ?Invitation
  {
    return Invitation::where('token', hash('sha256', $plainToken))
      ->whereNull('accepted_at')
      ->where('expires_at', '>', now())
      ->first();
  }

  /** Latest set-up link per email, for showing "Invited" status on the users list. */
  public function latestLinks(Collection $emails): Collection
  {
    if ($emails->isEmpty()) {
      return collect();
    }

    return Invitation::whereIn('email', $emails)->orderByDesc('id')->get()->unique('email')->keyBy('email');
  }

  private function sendSmsNotice(User $user): bool
  {
    // Deliberately no link: the SMS driver writes every message to the log.
    $school = $user->school?->name ?? 'your school';
    $result = app(SMSService::class)->send(
      $user->phone_number,
      "Hello {$user->name}, {$school} has created your SchoolPlus account. Check your email ({$user->email}) for the link to set your password."
    );

    return (bool) ($result['success'] ?? false);
  }

  private function schoolRoles(array $roleIds, int $schoolId): Collection
  {
    $roles = Role::whereIn('id', $roleIds)->where('school_id', $schoolId)->orderBy('name')->get();
    abort_if($roles->isEmpty(), 422, 'Pick at least one of your school\'s roles.');

    return $roles;
  }

  private function attachRoles(User $user, Collection $roles, int $schoolId, bool $keepExisting = false): void
  {
    $pivot = $roles->mapWithKeys(fn ($r) => [$r->id => ['school_id' => $schoolId]])->all();
    $keepExisting ? $user->roles()->syncWithoutDetaching($pivot) : $user->roles()->sync($pivot);

    // Keep the legacy column in step. saveQuietly: UserObserver would re-sync roles by name and drop the others.
    if (empty($user->role)) {
      $user->forceFill(['role' => $roles->first()->name])->saveQuietly();
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();
  }
}
