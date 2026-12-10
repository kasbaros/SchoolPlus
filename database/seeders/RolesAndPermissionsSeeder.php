<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
  public function run()
  {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    // Define permissions organized by module
    $permissionGroups = [
      // User Management
      'users' => [
        'manage users',
        'invite users',
        'view users',
        'create users',
        'edit users',
        'delete users',
        'deactivate users',
        'reactivate users',
      ],

      // Role Management
      'roles' => [
        'manage roles',
        'view roles',
        'create roles',
        'edit roles',
        'delete roles',
        'assign roles',
      ],

      // Student Management (enhanced)
      'students' => [
        'manage students',
        'view students',
        'create students',
        'edit students',
        'delete students',
        'enroll students',
        'transfer students',
        'promote students',
        'demote students',
        'view student records',
        'deactivate students',
        'reactivate students',
        'manage student medical records',
        'manage student transport records',
        'view student statements',
        'manage siblings',
      ],

      // Teacher Management (enhanced)
      'teachers' => [
        'manage teachers',
        'view teachers',
        'create teachers',
        'edit teachers',
        'delete teachers',
        'assign teachers',
        'deactivate teachers',
        'reactivate teachers',
        'manage teacher assignments',
        'manage departments',
        'assign department heads',
      ],

      // Class Management
      'classes' => [
        'view classes',
        'create classes',
        'edit classes',
        'delete classes',
        'activate classes',
        'deactivate classes',
        'assign students to classes',
        'assign teachers to classes',
      ],

      // Subject Management
      'subjects' => [
        'view subjects',
        'create subjects',
        'edit subjects',
        'delete subjects',
        'assign subjects',
      ],

      // Academic Management (Grades & Assessments)
      'academics' => [
        'view grading-scales',
        'create grading-scales',
        'edit grading-scales',
        'delete grading-scales',
        'verify grading-scales',
        'publish grading-scales',
        'view assessments',
        'create assessments',
        'edit assessments',
        'delete assessments',
      ],

      // Academic Interventions
      'interventions' => [
        'view interventions',
        'create interventions',
        'edit interventions',
        'delete interventions',
        'assign interventions',
        'review interventions',
        'log intervention progress',
        'complete interventions',
      ],

      // Attendance Management (enhanced)
      'attendance' => [
        'view attendance',
        'mark attendance',
        'edit attendance',
        'delete attendance',
        'approve attendance',
        'view attendance plans',
        'create attendance plans',
        'edit attendance plans',
        'manage attendance check-ins',
        'view attendance reports',
      ],

      // Fee Management
      'fees' => [
        'manage payments',
        'view fees',
        'create fees',
        'edit fees',
        'delete fees',
        'collect payments',
        'record payments',
        'void payments',
        'issue receipts',
        'manage fee structures',
        'manage fee adjustments',
        'upload bulk payments',
        'view payment plans',
        'create payment plans',
        'edit payment plans',
        'manage installments',
      ],

      // Financial Management
      'Financial' => [
        'view-financial-reports',
        'view-fee-collection-reports',
        'view financial reports',
        'view expense reports',
        'manage expenses',
        'approve expenses',
        'view revenue reports',
        'view student statements',
        'manage term fees history',
      ],

      // Report Management
      'reports' => [
        'view reports',
        'view-academic-reports',
        'view-attendance-reports',
        'view-administrative-reports',
        'export-reports',
        'manage-custom-reports',
        'create custom reports',
        'schedule reports',
        'view report templates',
        'create report templates',
        'edit report templates',
        'delete report templates',
      ],

      // Communication & Notifications
      'communication' => [
        'send announcements',
        'send notifications',
        'view messages',
        'send messages',
        'send sms',
        'send emails',
        'contact parents',
        'view student contacts',
        'manage student contacts',
      ],

      // School Settings (enhanced)
      'settings' => [
        'manage school',
        'view school settings',
        'edit school settings',
        'manage academic year',
        'manage terms',
        'manage holidays',
        'view setup progress',
        'manage setup tokens',
      ],

      // Activity Logs & Audit
      'audit' => [
        'view activity logs',
        'view deactivation logs',
        'export activity logs',
      ],

      // Promotions & Demotions
      'promotions' => [
        'view promotions',
        'create promotions',
        'approve promotions',
        'view demotions',
        'create demotions',
      ],

      // Invitations
      'invitations' => [
        'view invitations',
        'create invitations',
        'resend invitations',
        'cancel invitations',
      ],
    ];

    // Create all permissions
    foreach ($permissionGroups as $group => $permissions) {
      foreach ($permissions as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
      }
    }

    // Define roles and their permissions
    $this->createSuperAdminRole();
    $this->createSchoolAdminRole($permissionGroups);
    $this->createTeacherRole();
    $this->createAccountantRole();
    $this->createHeadTeacherRole();

    // Module permissions the routes and menu check (subjects, exams, accounting, financial aid, ...)
    $this->call(ModulePermissionsSeeder::class);
  }

  private function createSuperAdminRole()
  {
    $role = Role::firstOrCreate(['name' => 'super-admin']);
    $role->givePermissionTo(Permission::all());
  }

  private function createSchoolAdminRole($permissionGroups)
  {
    $role = Role::firstOrCreate(['name' => 'admin']);

    // School admin gets all permissions except super-admin specific ones
    $permissions = collect($permissionGroups)->flatten()->all();
    $role->givePermissionTo($permissions);
  }

  private function createTeacherRole()
  {
    $role = Role::firstOrCreate(['name' => 'teacher']);

    $role->givePermissionTo([
      // Students
      'view students',
      'view student records',

      // Classes
      'view classes',

      // Subjects
      'view subjects',

      // Academics
      'view grading-scales',
      'create grading-scales',
      'edit grading-scales',
      'view assessments',
      'create assessments',
      'edit assessments',
      'delete assessments',

      // Interventions
      'view interventions',
      'create interventions',
      'edit interventions',
      'log intervention progress',

      // Attendance
      'view attendance',
      'mark attendance',
      'edit attendance',
      'view attendance plans',
      'create attendance plans',
      'manage attendance check-ins',

      // Reports
      'view reports',
      'view-academic-reports',
      'view-attendance-reports',
      'export-reports',

      // Communication
      'send announcements',
      'send notifications',
      'view messages',
      'send messages',
      'contact parents',
      'view student contacts',
    ]);
  }

  private function createAccountantRole()
  {
    $role = Role::firstOrCreate(['name' => 'accountant']);

    $role->givePermissionTo([
      // View students for fee management
      'view students',

      // Fee Management
      'manage payments',
      'view fees',
      'create fees',
      'edit fees',
      'collect payments',
      'record payments',
      'void payments',
      'issue receipts',
      'manage fee structures',
      'manage fee adjustments',
      'upload bulk payments',
      'view payment plans',
      'create payment plans',
      'edit payment plans',
      'manage installments',

      // Financial Management
      'view-financial-reports',
      'view-fee-collection-reports',
      'view financial reports',
      'view expense reports',
      'manage expenses',
      'view revenue reports',
      'view student statements',
      'manage term fees history',

      // Reports
      'view reports',
      'export-reports',

      // Communication
      'send notifications',
      'contact parents',
    ]);
  }

  private function createHeadTeacherRole()
  {
    $role = Role::firstOrCreate(['name' => 'head-teacher']);

    $role->givePermissionTo([
      // Students
      'view students',
      'create students',
      'edit students',
      'view student records',
      'promote students',
      'demote students',
      'view student statements',

      // Teachers
      'view teachers',
      'assign teachers',
      'manage teacher assignments',

      // Classes & Subjects
      'view classes',
      'create classes',
      'edit classes',
      'assign students to classes',
      'assign teachers to classes',
      'view subjects',
      'create subjects',

      // Academics
      'view grading-scales',
      'verify grading-scales',
      'publish grading-scales',
      'view assessments',

      // Interventions
      'view interventions',
      'create interventions',
      'edit interventions',
      'assign interventions',
      'review interventions',

      // Attendance
      'view attendance',
      'approve attendance',
      'view attendance plans',
      'create attendance plans',
      'edit attendance plans',

      // Promotions
      'view promotions',
      'create promotions',
      'approve promotions',
      'view demotions',
      'create demotions',

      // Reports
      'view reports',
      'view-academic-reports',
      'view-attendance-reports',
      'view-administrative-reports',
      'export-reports',
      'create custom reports',

      // Communication
      'send announcements',
      'send notifications',
      'send messages',
      'contact parents',

      // Audit
      'view activity logs',
      'view deactivation logs',
    ]);
  }
}
