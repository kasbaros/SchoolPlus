<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Casts\SafeDateTimeCast;
use App\Models\Scopes\DeactivatedUserScope;
use App\Models\Scopes\SchoolScope;
use App\Notifications\CustomVerifyEmail;
use Exception;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use PragmaRX\Google2FA\Exceptions\IncompatibleWithGoogleAuthenticatorException;
use PragmaRX\Google2FA\Exceptions\InvalidCharactersException;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;
use Throwable;


class User extends Authenticatable implements MustVerifyEmail
{
  use HasApiTokens, HasFactory, Notifiable, CanResetPasswordTrait, LogsActivity, SoftDeletes;
  use HasRoles {
    hasPermissionViaRole as spatieHasPermissionViaRole;
  }


  protected $fillable = [
    'role',
    'name',
    'username',
    'email',
    'password',
    'email_verification_token',
    'email_verified_at',
    'is_developer',
    'isTwoFactorEnabled',
    'two_factor_secret',
    'two_factor_confirmed_at',
    'two_factor_recovery_codes',
    'school_id', 'verify_token',
    'verify_token_expires_at',
    'deactivated_at',
    'last_login_ip',
    'last_active_at',
    'locked_at',
    'lock_reason',
    'login_count',
    'gender',
    'phone_number',
    'date_of_birth',
    'address',
    'is_teacher',
    'teacher_id'
  ];


  protected $hidden = [
    'password',
    'remember_token',
  ];


  protected $casts = [
    'email_verified_at' => SafeDateTimeCast::class,
    'password' => 'hashed',
    'two_factor_confirmed_at' => SafeDateTimeCast::class,
    'two_factor_enabled' => 'boolean',
    'two_factor_recovery_codes' => 'array',
    'deactivated_at' => SafeDateTimeCast::class,
    'last_active_at' => SafeDateTimeCast::class,
    'locked_at' => SafeDateTimeCast::class,
    'date_of_birth' => SafeDateCast::class,
    'is_teacher' => 'boolean'
  ];


  public static function withoutGlobalScopes(): Builder
  {
    return (new static)->newQueryWithoutScopes();
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }


  protected static function boot()
  {
    parent::boot();

    static::deleting(function ($user) {
      if (auth()->check() && auth()->id() === $user->id) {
        Log::critical('Attempted self-deletion blocked at model level', [
          'user_id' => $user->id,
          'attempted_by' => auth()->id()
        ]);

        throw new Exception('Self-deletion is not allowed for security reasons.');
      }
    });
  }


  public function isDeactivated(): bool
  {
    return !is_null($this->deactivated_at);
  }

  public function scopeWithDeactivated($query)
  {
    return $query->withoutGlobalScope(DeactivatedUserScope::class);
  }

  public function scopeDeactivated($query)
  {
    return $query->withoutGlobalScope(DeactivatedUserScope::class)->whereNotNull('deactivated_at');
  }


  public function getActivitylogOptions(): LogOptions
  {
    return LogOptions::defaults()
      ->useLogName('access')
      ->logOnly(['name', 'email', 'username', 'role', 'deactivated_at'])
      ->logOnlyDirty()
      ->dontSubmitEmptyLogs();
  }


  public function email_verification_expired(): bool
  {
    return $this->created_at->addDays(config('auth.verification.expire', 1))->isPast();
  }


  public function sendEmailVerificationNotification(): void
  {
    if ($this->hasVerifiedEmail()) {
      return;
    }

    $verificationUrl = URL::temporarySignedRoute(
      'verification.verify',
      now()->addMinutes(Config::get('auth.verification.expire', 60)),
      [
        'id' => $this->getKey(),
        'hash' => sha1($this->getEmailForVerification()),
      ]
    );

    Log::info('Sending verification email', ['user_id' => $this->id]);

    try {
      $this->notify(new CustomVerifyEmail($verificationUrl));
      Log::info('Verification email sent successfully', ['user_id' => $this->id]);
    } catch (Exception $e) {
      Log::error('Failed to send verification email', ['user_id' => $this->id, 'error' => $e->getMessage()]);
    }
  }


  public function getEmailForVerification(): string
  {
    return $this->email;
  }


  public function generateTwoFactorSecret(): void
  {
    $google2fa = new Google2FA();
    try {
      $this->two_factor_secret = $google2fa->generateSecretKey();
    } catch (IncompatibleWithGoogleAuthenticatorException|InvalidCharactersException $e) {

    }
    $this->save();
  }


  public function generateRecoveryCodes(): array
  {
    $recoveryCodes = [];
    for ($i = 0; $i < 8; $i++) {
      $recoveryCodes[] = Str::random(10);
    }
    $this->two_factor_recovery_codes = json_encode($recoveryCodes);
    $this->save();

    return $recoveryCodes;
  }


  public function getRecoveryCodes(): array
  {
    return json_decode($this->two_factor_recovery_codes, true);
  }


  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function hasTwoFactor(string $method = null): bool
  {
    $query = $this->twoFactorAuthentications()->where('is_enabled', true);

    if ($method) {
      $query->where('method', $method);
    }

    return $query->exists();
  }

  public function twoFactorAuthentications(): HasMany
  {
    return $this->hasMany(TwoFactorAuthentication::class);
  }

  public function twoFactorAuth(): HasOne
  {
    return $this->hasOne(TwoFactorAuthentication::class);
  }

  public function scopeLocked($query)
  {
    return $query->whereNotNull('locked_at');
  }

  public function scopeActive($query)
  {
    return $query->whereNull('deactivated_at');
  }

  public function isLocked(): bool
  {
    return $this->locked_at || ($this->lock_until && now()->lessThan($this->lock_until));
  }


  public function lockFor(int $minutes): void
  {
    $this->lock_until = now()->addMinutes($minutes);
    $this->save();
  }


  public function teacher(): BelongsTo
  {
    return $this->belongsTo(Teacher::class);
  }


  public function getFullNameAttribute(): string
  {
    return $this->name;
  }

  public function getAgeAttribute(): ?int
  {
    return $this->date_of_birth ? $this->date_of_birth->age : null;
  }

  public function assignDefaultRole(): void
  {
    if ($this->hasAnyRole()) {
      return;
    }

    $invitation = Invitation::where('email', $this->email)
      ->orderBy('created_at', 'desc')
      ->first();

    Log::info('Assigning role to user', [
      'user_id' => $this->id,
      'user_email' => $this->email,
      'invitation_found' => $invitation ? 'yes' : 'no',
      'invitation_role_id' => $invitation?->role_id ?? 'none'
    ]);

    if ($invitation && $invitation->role_id) {
      try {
        $role = Role::findById($invitation->role_id);

        if ($role) {
          Log::info('Found role from invitation', [
            'role_id' => $invitation->role_id,
            'role_name' => $role->name
          ]);

          $this->assignRole($role);

          Log::info('Role assigned successfully', [
            'user_id' => $this->id,
            'role_id' => $role->id,
            'role_name' => $role->name
          ]);
          return;
        }

        Log::warning('Role not found for given role_id', [
          'invitation_role_id' => $invitation->role_id
        ]);
      } catch (Exception $e) {
        Log::error('Error assigning role from invitation', [
          'error' => $e->getMessage(),
          'user_id' => $this->id,
          'invitation_role_id' => $invitation->role_id
        ]);
      }
    }

    Log::info('Falling back to default teacher role', ['user_id' => $this->id]);
    $this->assignRole('teacher');
  }


  public function hasPermissionTo($permission, $guardName = null): bool
  {
    try {
      $result = parent::hasPermissionTo($permission, $guardName);
      if ($result) {
        return true;
      }
    } catch (Exception $e) {
    }

    return $this->hasPermissionViaRole($permission);
  }


  public function hasPermissionViaRole($permission): bool
  {
    // The roles actually assigned (Spatie) come first. This method replaces Spatie's
    // own role check, so without this line a user's assigned roles never counted and
    // only the legacy users.role column did: a Head Teacher whose legacy role was
    // 'teacher' saw nothing but the dashboard.
    try {
      $model = $permission instanceof \Spatie\Permission\Contracts\Permission ? $permission : $this->filterPermission($permission);
      if ($this->spatieHasPermissionViaRole($model)) {
        return true;
      }
    } catch (Throwable $e) {
      // Unknown permission name: fall through to the legacy column.
    }

    // Allow wildcard for core admin roles when using the simple 'role' column
    if (in_array($this->role, ['super-admin', 'admin'], true)) {
      return true;
    }

    // If a plain-text role is set, try to resolve it via Spatie Role by name
    if (!empty($this->role)) {
      try {
        $roleModel = Role::where('name', $this->role)->first();
        if ($roleModel && method_exists($roleModel, 'hasPermissionTo')) {
          return $roleModel->hasPermissionTo($permission);
        }
      } catch (Throwable $e) {
        // Fallback to false if role lookup fails
      }
    }

    return false;
  }


  public function canBeDeactivated(): bool
  {
    if (auth()->id() === $this->id) {
      return false;
    }

    if ($this->hasRole(['admin'])) {
      $activeAdminCount = static::role(['admin'])
        ->whereNull('deactivated_at')
        ->count();

      if ($activeAdminCount <= 1) {
        return false;
      }
    }

    return true;
  }


  public function getDeletionPreventionReason(): ?string
  {
    if (auth()->id() === $this->id) {
      return 'You cannot delete your own account.';
    }

    if ($this->hasRole(['admin'])) {
      $adminCount = static::role(['admin'])->count();
      if ($adminCount <= 1) {
        return 'Cannot delete the last administrator account.';
      }
    }

    if ($this->isTeacher() && $this->teacher) {
      if ($this->teacher->students()->exists()) {
        return 'This teacher has active students and cannot be deleted.';
      }
      if ($this->teacher->classes()->exists()) {
        return 'This teacher has active classes and cannot be deleted.';
      }
    }

    return null;
  }

  /** Never got past the sign-in page: no recorded login and no activity. */
  public function hasNeverSignedIn(): bool
  {
    return !$this->last_active_at && (int) $this->login_count === 0;
  }

  public function isTeacher(): bool
  {
    return $this->is_teacher;
  }


  public function safeDelete(): bool
  {
    if (!$this->canBeDeleted()) {
      return false;
    }

    Log::warning('User safely deleted', [
      'deleted_user_id' => $this->id,
      'deleted_user_email' => $this->email,
      'deleted_by' => auth()->id(),
    ]);

    $this->roles()->detach();
    $this->twoFactorAuthentications()->delete();

    return $this->delete();
  }


  public function canBeDeleted(): bool
  {
    if (auth()->id() === $this->id) {
      return false;
    }

    if ($this->hasRole(['admin'])) {
      $adminCount = static::role(['admin'])->count();
      if ($adminCount <= 1) {
        return false;
      }
    }

    return true;
  }

  /**
   * Override the roles relationship to handle school_id properly
   * This prevents the ambiguous column error
   */
  public function roles(): BelongsToMany
  {
    return $this->morphToMany(
      config('permission.models.role'),
      'model',
      config('permission.table_names.model_has_roles'),
      config('permission.column_names.model_morph_key'),
      'role_id'
    )->withPivot('school_id');
  }

  /**
   * Get roles scoped to the current user's school
   */
  public function schoolRoles(): BelongsToMany
  {
    return $this->roles()
      ->where('roles.school_id', $this->school_id)
      ->orWhere(function ($query) {
        $query->whereNull('roles.school_id')
          ->whereNull('model_has_roles.school_id');
      });
  }

}
