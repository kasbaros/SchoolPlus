<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\audit\AuditTrail;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Arr;
use Spatie\Permission\Events\PermissionAttached;
use Spatie\Permission\Events\PermissionDetached;
use Spatie\Permission\Events\RoleAttached;
use Spatie\Permission\Events\RoleDetached;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Sign-ins and access changes for the audit trail. */
class AuditTrailSubscriber
{
  public function onLogin(Login $event): void
  {
    AuditTrail::record('auth', 'signed-in', 'signed in', $event->user, AuditTrail::requestContext(), $event->user);
  }

  public function onLogout(Logout $event): void
  {
    if ($event->user) {
      AuditTrail::record('auth', 'signed-out', 'signed out', $event->user, [], $event->user);
    }
  }

  public function onFailed(Failed $event): void
  {
    // Only the identifier is kept, never the password.
    $identifier = $event->credentials['email'] ?? $event->credentials['username'] ?? null;

    AuditTrail::record(
      'auth',
      'sign-in-failed',
      'failed to sign in',
      $event->user,
      ['identifier' => $identifier] + AuditTrail::requestContext(),
      null,
      $event->user?->school_id
    );
  }

  public function onPasswordReset(PasswordReset $event): void
  {
    AuditTrail::record('auth', 'password-reset', 'reset their password', $event->user, AuditTrail::requestContext(), $event->user);
  }

  public function onRoleAttached(RoleAttached $event): void
  {
    $this->access($event->model, 'role-granted', 'granted role', $this->names($event->rolesOrIds, Role::class));
  }

  public function onRoleDetached(RoleDetached $event): void
  {
    $this->access($event->model, 'role-removed', 'removed role', $this->names($event->rolesOrIds, Role::class));
  }

  public function onPermissionAttached(PermissionAttached $event): void
  {
    $this->access($event->model, 'permission-granted', 'granted permission', $this->names($event->permissionsOrIds, Permission::class));
  }

  public function onPermissionDetached(PermissionDetached $event): void
  {
    $this->access($event->model, 'permission-removed', 'removed permission', $this->names($event->permissionsOrIds, Permission::class));
  }

  private function access($model, string $event, string $verb, array $names): void
  {
    if (empty($names)) {
      return;
    }

    $target = $model instanceof User ? 'user' : 'role';
    AuditTrail::record('access', $event, $verb, $model, ['names' => $names, 'target' => $target]);
  }

  /** Role/permission objects, ids or names in any shape → list of names. */
  private function names(mixed $items, string $class): array
  {
    if ($items instanceof \Illuminate\Support\Collection) {
      $items = $items->all();
    }

    return collect(Arr::wrap($items))
      ->flatten()
      ->map(function ($item) use ($class) {
        if (is_object($item)) {
          return $item->name ?? null;
        }
        return is_numeric($item) ? $class::query()->find($item)?->name : (string) $item;
      })
      ->filter()
      ->values()
      ->all();
  }

  public function subscribe(Dispatcher $events): array
  {
    return [
      Login::class => 'onLogin',
      Logout::class => 'onLogout',
      Failed::class => 'onFailed',
      PasswordReset::class => 'onPasswordReset',
      RoleAttached::class => 'onRoleAttached',
      RoleDetached::class => 'onRoleDetached',
      PermissionAttached::class => 'onPermissionAttached',
      PermissionDetached::class => 'onPermissionDetached',
    ];
  }
}
