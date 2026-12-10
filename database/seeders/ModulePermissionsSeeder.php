<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every permission that routes/web.php and the side menu check, and
 * hands the module permissions to the roles that use those pages.
 *
 * Safe to run again: permissions use firstOrCreate and roles only gain
 * permissions (nothing is revoked).
 *
 *   php artisan db:seed --class=ModulePermissionsSeeder
 *   php artisan permission:cache-reset
 */
class ModulePermissionsSeeder extends Seeder
{
  /** Every permission a route guard or menu entry refers to, by module. */
  public const PERMISSIONS = [
    'students' => [
      'view students', 'create students', 'edit students', 'delete students', 'upload students',
      'deactivate students', 'reactivate students', 'promote students', 'demote students',
      'view student statements', 'view student contacts', 'contact parents',
    ],
    'stream moves' => ['manage stream moves'],
    'teachers' => ['view teachers', 'create teachers', 'edit teachers', 'delete teachers', 'deactivate teachers'],
    'departments' => ['view departments', 'manage departments'],
    'classes' => [
      'view classes', 'create classes', 'edit classes', 'delete classes', 'activate classes', 'deactivate classes',
    ],
    'subjects' => [
      'view subjects', 'create subjects', 'edit subjects', 'delete subjects',
      'manage subject combinations', 'approve subject changes',
    ],
    'exams' => ['view exams', 'manage exams', 'publish exam results'],
    'results' => ['view results', 'enter marks', 'view report cards'],
    'grading scales' => ['view grading-scales', 'create grading-scales', 'edit grading-scales', 'delete grading-scales'],
    'interventions' => ['view interventions', 'create interventions', 'edit interventions', 'complete interventions'],
    'attendance' => [
      'view attendance', 'mark attendance', 'manage attendance check-ins',
      'view attendance plans', 'create attendance plans', 'edit attendance plans',
    ],
    'calendar' => ['view terms', 'create terms', 'edit terms', 'reonboard school', 'view academic years', 'close academic years'],
    'fees' => [
      'view fees', 'manage fees', 'collect payments', 'upload bulk payments', 'manage fee adjustments',
      'view fee structures', 'create fee structures', 'edit fee structures',
      'view payment plans', 'create payment plans', 'view reports',
      'view receipts', 'print receipts', 'cancel receipts',
    ],
    'accounting' => ['view accounting', 'manage accounting'],
    'financial aid' => ['view financial aid', 'manage financial aid', 'disburse financial aid'],
    'settings' => ['edit school settings'],
    'users' => [
      'view users', 'create users', 'edit users', 'delete users', 'invite users', 'deactivate users', 'reactivate users',
    ],
    'roles' => ['view roles', 'create roles', 'edit roles', 'delete roles', 'assign roles', 'manage roles'],
    'audit' => ['view activity logs'],
  ];

  /** Academic leaders: could open the (unguarded) academic pages before, keep them. */
  private const ACADEMIC = [
    'view subjects', 'create subjects', 'edit subjects', 'delete subjects',
    'view exams', 'manage exams', 'publish exam results',
    'view results', 'enter marks', 'view report cards',
    'view grading-scales', 'create grading-scales', 'edit grading-scales', 'delete grading-scales',
  ];

  private const CLASS_TEACHER = ['view results', 'enter marks', 'view report cards'];

  private const BURSAR = ['view accounting', 'view financial aid', 'view fees'];

  /** Anyone who takes payments or reads statements can see and print receipts. */
  private const RECEIPT_READERS_NEED_ANY = ['collect payments', 'view student statements'];
  private const RECEIPT_READ = ['view receipts', 'print receipts'];

  /** Cancelling a receipt reverses the payment, so only admin and the bursar/accountant. */
  private const RECEIPT_CANCEL_ROLE = '/^(bursar|accountant)(\s*\d+)?$/i';

  public function run(): void
  {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    $all = collect(self::PERMISSIONS)->flatten()->unique()->values();
    foreach ($all as $name) {
      Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    foreach (Role::where('guard_name', 'web')->get() as $role) {
      $grant = match (true) {
        in_array(strtolower($role->name), ['admin', 'super-admin'], true) => $all->all(),
        (bool) preg_match('/^(dos|head|headmaster|head teacher|head of academics|director of studies)$/i', trim($role->name)) => self::ACADEMIC,
        (bool) preg_match('/class teacher/i', $role->name) => self::CLASS_TEACHER,
        (bool) preg_match('/bursar/i', $role->name) => self::BURSAR,
        default => [],
      };
      if ($grant) {
        $role->givePermissionTo($grant);
        $this->command?->info(sprintf('%s (school %s): %d permissions', $role->name, $role->school_id ?? '-', count($grant)));
      }
    }

    // Receipts: decided after the grants above, from what each role can already do.
    foreach (Role::where('guard_name', 'web')->with('permissions')->get() as $role) {
      $receipts = [];
      if ($role->permissions->pluck('name')->intersect(self::RECEIPT_READERS_NEED_ANY)->isNotEmpty()) {
        $receipts = self::RECEIPT_READ;
      }
      if (preg_match(self::RECEIPT_CANCEL_ROLE, trim($role->name))) {
        // Whoever may cancel must also be able to open and print the receipt.
        $receipts = [...self::RECEIPT_READ, 'cancel receipts'];
      }
      if ($receipts) {
        $role->givePermissionTo($receipts);
        $this->command?->info(sprintf('%s (school %s): receipts %s', $role->name, $role->school_id ?? '-', implode(', ', $receipts)));
      }
    }

    app()[PermissionRegistrar::class]->forgetCachedPermissions();
  }
}
