<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration {
  public function up()
  {
    // Step 1: Identify system roles and orphaned user-created roles
    $systemRoles = DB::table('roles')
      ->whereNull('school_id')
      ->whereNull('created_at')
      ->get(['id', 'name', 'guard_name']);

    $orphanedUserRoles = DB::table('roles')
      ->whereNull('school_id')
      ->whereNotNull('created_at')
      ->get(['id', 'name', 'guard_name', 'created_at', 'updated_at']);

    Log::info('Roles cleanup analysis', [
      'system_roles_count' => $systemRoles->count(),
      'system_roles' => $systemRoles->pluck('name')->toArray(),
      'orphaned_user_roles_count' => $orphanedUserRoles->count(),
      'orphaned_user_roles' => $orphanedUserRoles->map(function ($role) {
        return [
          'id' => $role->id,
          'name' => $role->name,
          'created_at' => $role->created_at
        ];
      })->toArray()
    ]);

    // Step 2: Delete orphaned user-created roles (those with created_at but no school_id)
    $orphanedRoleIds = $orphanedUserRoles->pluck('id')->toArray();

    if (!empty($orphanedRoleIds)) {
      // First, remove from pivot tables
      $deletedPermissions = DB::table('role_has_permissions')
        ->whereIn('role_id', $orphanedRoleIds)
        ->delete();

      $deletedUserRoles = DB::table('model_has_roles')
        ->whereIn('role_id', $orphanedRoleIds)
        ->delete();

      // Then delete the roles themselves
      $deletedRoles = DB::table('roles')
        ->whereIn('id', $orphanedRoleIds)
        ->delete();

      Log::warning('Deleted orphaned user-created roles', [
        'roles_deleted' => $deletedRoles,
        'permissions_removed' => $deletedPermissions,
        'user_role_assignments_removed' => $deletedUserRoles,
        'deleted_role_names' => $orphanedUserRoles->pluck('name')->toArray(),
        'deleted_role_ids' => $orphanedRoleIds
      ]);
    } else {
      Log::info('No orphaned roles found to delete');
    }

    // Step 3: Verify system roles remain intact
    $remainingSystemRoles = DB::table('roles')
      ->whereNull('school_id')
      ->get(['id', 'name']);

    Log::info('System roles preserved', [
      'count' => $remainingSystemRoles->count(),
      'roles' => $remainingSystemRoles->pluck('name')->toArray()
    ]);

    // Step 4: Verify all other roles have school_id
    $rolesWithSchools = DB::table('roles')
      ->whereNotNull('school_id')
      ->count();

    Log::info('School-specific roles verified', [
      'count' => $rolesWithSchools
    ]);

    Log::info('Multi-tenancy cleanup completed successfully', [
      'system_roles_kept' => $systemRoles->count(),
      'orphaned_roles_deleted' => count($orphanedRoleIds),
      'school_scoped_roles' => $rolesWithSchools
    ]);
  }

  public function down()
  {
    // Cannot restore deleted roles, but log the rollback attempt
    Log::warning('Rollback attempted on roles cleanup migration - deleted roles cannot be automatically restored');

    // Note: Manual restoration would require database backup
  }
};
