<?php

namespace App\Http\Controllers\roles_and_permissions;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
  public function __construct()
  {
    $this->middleware(['auth', 'role:admin|super-admin']);
  }

  public function index(Request $request)
  {
    $schoolId = auth()->user()->school_id;

    // Stats (fast queries)
    $totalPermissions = Permission::count();

    $assignedCount = Permission::whereHas('roles', fn($q) => $q->where('school_id', $schoolId))->count();
    $unassignedCount = $totalPermissions - $assignedCount;

    $uniqueRolesWithPermissions = Role::where('school_id', $schoolId)
      ->whereHas('permissions')
      ->count();

    $allRoles = Role::where('school_id', $schoolId)->orderBy('name')->pluck('name', 'name');

    // Main query with filters
    $query = Permission::with(['roles' => fn($q) => $q->where('school_id', $schoolId)])
      ->select('permissions.*');

    // Search
    if ($search = $request->get('search')) {
      $query->where('name', 'like', "%{$search}%");
    }

    // Filter by Role
    if ($role = $request->get('role')) {
      $query->whereHas('roles', fn($q) => $q->where('school_id', $schoolId)->where('name', $role));
    }

    // Filter by Status
    if ($status = $request->get('status')) {
      if ($status === 'assigned') {
        $query->whereHas('roles', fn($q) => $q->where('school_id', $schoolId));
      } elseif ($status === 'unassigned') {
        $query->whereDoesntHave('roles', fn($q) => $q->where('school_id', $schoolId));
      }
    }

    // Order & Paginate
    $permissions = $query->orderBy('name')->paginate(25)->withQueryString();

    // If AJAX request, return partial view
    if ($request->ajax()) {
      return response()->json([
        'table' => view('content.permissions._table', compact('permissions'))->render(),
        'grid' => view('content.permissions._grid', compact('permissions'))->render(),
        'pagination' => view('content.permissions._pagination', compact('permissions'))->render(),
      ]);
    }

    return view('content.permissions.index', compact(
      'permissions',
      'totalPermissions',
      'assignedCount',
      'unassignedCount',
      'uniqueRolesWithPermissions',
      'allRoles'
    ));
  }

  public function show(Permission $permission): JsonResponse
  {
    $schoolId = auth()->user()->school_id;

    // Load only roles belonging to the current school
    $permission->load(['roles' => function ($query) use ($schoolId) {
      $query->where('team_id', $schoolId);
    }]);

    return response()->json([
      'permission' => $permission,
      'assignedRoles' => $permission->roles->pluck('id')
    ]);
  }

  public function getPermissionsByRole(Role $role): JsonResponse
  {
    // Ensure the role belongs to the current school
    $schoolId = auth()->user()->school_id;

    if ($role->team_id !== $schoolId) {
      return response()->json([
        'error' => 'Unauthorized access to this role'
      ], 403);
    }

    return response()->json([
      'role' => $role->name,
      'permissions' => $role->permissions->pluck('name')
    ]);
  }

  public function getGroupedPermissions(): JsonResponse
  {
    $schoolId = auth()->user()->school_id;

    // Load permissions with school-specific roles
    $permissions = Permission::with(['roles' => function ($query) use ($schoolId) {
      $query->where('team_id', $schoolId);
    }])->get();

    $groupedPermissions = $this->getPermissionGroups($permissions);

    return response()->json($groupedPermissions);
  }

  /**
   * Get permissions organized by logical groups
   */
  private function getPermissionGroups($permissions)
  {
    $groups = [
      'User Management' => [
        'manage users', 'invite users', 'view users', 'create users',
        'edit users', 'delete users', 'deactivate users', 'reactivate users'
      ],

      'Role Management' => [
        'manage roles', 'view roles', 'create roles', 'edit roles',
        'delete roles', 'assign roles'
      ],

      'Student Management' => [
        'manage students', 'view students', 'create students', 'edit students',
        'delete students', 'enroll students', 'transfer students',
        'promote students', 'demote students', 'view student records',
        'deactivate students', 'reactivate students', 'manage student medical records',
        'manage student transport records', 'view student statements', 'manage siblings'
      ],

      'Teacher Management' => [
        'manage teachers', 'view teachers', 'create teachers', 'edit teachers',
        'delete teachers', 'assign teachers', 'deactivate teachers',
        'reactivate teachers', 'manage teacher assignments',
        'manage departments', 'assign department heads'
      ],

      'Class Management' => [
        'view classes', 'create classes', 'edit classes', 'delete classes',
        'activate classes', 'deactivate classes', 'assign students to classes',
        'assign teachers to classes'
      ],

      'Subject Management' => [
        'view subjects', 'create subjects', 'edit subjects',
        'delete subjects', 'assign subjects'
      ],

      'Academic Management' => [
        'view grading-scales', 'create grading-scales', 'edit grading-scales', 'delete grading-scales',
        'verify grading-scales', 'publish grading-scales', 'view assessments',
        'create assessments', 'edit assessments', 'delete assessments'
      ],

      'Academic Interventions' => [
        'view interventions', 'create interventions', 'edit interventions',
        'delete interventions', 'assign interventions', 'review interventions',
        'log intervention progress', 'complete interventions'
      ],

      'Attendance Management' => [
        'view attendance', 'mark attendance', 'edit attendance',
        'delete attendance', 'approve attendance', 'view attendance plans',
        'create attendance plans', 'edit attendance plans',
        'manage attendance check-ins', 'view attendance reports'
      ],

      'Fee Management' => [
        'manage payments', 'view fees', 'create fees', 'edit fees',
        'delete fees', 'collect payments', 'record payments',
        'void payments', 'issue receipts', 'manage fee structures',
        'manage fee adjustments', 'upload bulk payments',
        'view payment plans', 'create payment plans',
        'edit payment plans', 'manage installments'
      ],

      'Financial Reports' => [
        'view-financial-reports', 'view-fee-collection-reports',
        'view financial reports', 'view expense reports',
        'manage expenses', 'approve expenses', 'view revenue reports',
        'view student statements', 'manage term fees history'
      ],

      'Report Management' => [
        'view reports', 'view-academic-reports', 'view-attendance-reports',
        'view-administrative-reports', 'export-reports',
        'manage-custom-reports', 'create custom reports',
        'schedule reports', 'view report templates',
        'create report templates', 'edit report templates',
        'delete report templates'
      ],

      'Communication' => [
        'send announcements', 'send notifications', 'view messages',
        'send messages', 'send sms', 'send emails',
        'contact parents', 'view student contacts', 'manage student contacts'
      ],

      'School Settings' => [
        'manage school', 'view school settings', 'edit school settings',
        'manage academic year', 'manage terms', 'manage holidays',
        'view setup progress', 'manage setup tokens'
      ],

      'Audit & Logs' => [
        'view activity logs', 'view deactivation logs', 'export activity logs'
      ],

      'Promotions & Demotions' => [
        'view promotions', 'create promotions', 'approve promotions',
        'view demotions', 'create demotions'
      ],

      'Invitations' => [
        'view invitations', 'create invitations',
        'resend invitations', 'cancel invitations'
      ]
    ];

    $groupedPermissions = [];

    foreach ($groups as $groupName => $permissionNames) {
      $groupPermissions = $permissions->filter(function ($permission) use ($permissionNames) {
        return in_array($permission->name, $permissionNames);
      })->values();

      // Only include groups that have permissions
      if ($groupPermissions->isNotEmpty()) {
        $groupedPermissions[$groupName] = $groupPermissions;
      }
    }

    // Add any ungrouped permissions to "Other"
    $allGroupedPermissionNames = collect($groups)->flatten()->toArray();
    $ungrouped = $permissions->filter(function ($permission) use ($allGroupedPermissionNames) {
      return !in_array($permission->name, $allGroupedPermissionNames);
    })->values();

    if ($ungrouped->isNotEmpty()) {
      $groupedPermissions['Other'] = $ungrouped;
    }

    return $groupedPermissions;
  }

  /**
   * Get permission statistics
   */
  public function getStatistics(): JsonResponse
  {
    $schoolId = auth()->user()->school_id;

    // Get total permissions (system-wide)
    $totalPermissions = Permission::count();

    // Get roles only for current school
    $totalRoles = Role::where('team_id', $schoolId)->count();

    // Get permissions without roles in the current school
    $permissionsWithoutRoles = Permission::whereDoesntHave('roles', function ($query) use ($schoolId) {
      $query->where('team_id', $schoolId);
    })->count();

    // Get role permission counts for current school only
    $rolePermissionCounts = Role::where('team_id', $schoolId)
      ->withCount('permissions')
      ->get()
      ->map(function ($role) {
        return [
          'role' => $role->name,
          'permission_count' => $role->permissions_count
        ];
      });

    return response()->json([
      'total_permissions' => $totalPermissions,
      'total_roles' => $totalRoles,
      'unassigned_permissions' => $permissionsWithoutRoles,
      'role_permission_counts' => $rolePermissionCounts
    ]);
  }

  /**
   * Get all permissions for a specific module/group
   */
  public function getPermissionsByGroup(string $group): JsonResponse
  {
    $schoolId = auth()->user()->school_id;

    // Load permissions with school-specific roles
    $permissions = Permission::with(['roles' => function ($query) use ($schoolId) {
      $query->where('team_id', $schoolId);
    }])->get();

    $groupedPermissions = $this->getPermissionGroups($permissions);

    $groupName = str_replace('-', ' ', $group);
    $groupName = ucwords($groupName);

    if (!isset($groupedPermissions[$groupName])) {
      return response()->json([
        'error' => 'Group not found'
      ], 404);
    }

    return response()->json([
      'group' => $groupName,
      'permissions' => $groupedPermissions[$groupName]
    ]);
  }
}
