<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SetupAssistantRoleSeeder extends Seeder
{


  public function run()
  {
    $setupAssistantRole = Role::firstOrCreate(['name' => 'setup_assistant']);

    // If an admin role exists, mirror all its permissions for the setup assistant.
    $adminRole = Role::where('name', 'admin')->first();
    if ($adminRole) {
      $setupAssistantRole->syncPermissions($adminRole->permissions);
      $this->command->info('Setup Assistant role synced with all Admin permissions.');
      return;
    }

    // Fallback: ensure a sensible baseline if admin role is not present yet.
    $setupPermissions = [
      'upload students',
      'view students',
      'create students',
      'edit students',

      'view classes',
      'create classes',
      'edit classes',

      'view terms',
      'create terms',
      'edit terms',

      'view financial reports',
      'view-financial-reports',

      'view fee structures',
      'create fee structures',
      'edit fee structures',

      'view school settings',
    ];

    foreach ($setupPermissions as $permissionName) {
      $permission = Permission::firstOrCreate(['name' => $permissionName]);
      $setupAssistantRole->givePermissionTo($permission);
    }

    $this->command->info('Setup Assistant role created with baseline permissions (admin role not found).');
  }
}
