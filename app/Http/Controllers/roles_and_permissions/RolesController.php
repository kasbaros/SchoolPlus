<?php

namespace App\Http\Controllers\roles_and_permissions;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesController extends Controller
{
  public function __construct()
  {
    $this->middleware(['auth', 'permission:manage roles']);
    $this->middleware('permission.team');
  }

  public function index(Request $request): View
  {
    // Set team context first
    if (auth()->check() && auth()->user()->school_id) {
      app()[PermissionRegistrar::class]->setPermissionsTeamId(auth()->user()->school_id);
    }

    $permissions = Permission::where('guard_name', 'web')->get();

    $roles = Role::with('permissions')->where('school_id', auth()->user()->school_id)->paginate(10);

    $editRole = null;
    if ($request->has('edit') && $request->edit) {
      $editRole = Role::with('permissions')
        ->where('id', $request->edit)
        ->where('school_id', auth()->user()->school_id)
        ->first();
    }

    return view('content.roles.index', compact('roles', 'permissions', 'editRole'));
  }


  public function store(Request $request)
  {
    if (!auth()->check() || !auth()->user()->school_id) {
      return $this->handleResponse($request, false, 'Authentication required or invalid school context.', 401);
    }

    $schoolId = auth()->user()->school_id;

    // SET TEAM CONTEXT BEFORE VALIDATION - Critical for Spatie's internal role checks!
    app()[PermissionRegistrar::class]->setPermissionsTeamId($schoolId);

    try {

      $validated = $request->validate([
        'name' => [
          'required',
          'string',
          'min:2',
          'max:50',
          'regex:/^[a-zA-Z0-9\s\-_]+$/',
          Rule::unique('roles', 'name')->where(function ($query) use ($schoolId) {
            return $query->where('school_id', $schoolId);
          }),
          // Also prevent using system role names
          Rule::notIn(DB::table('roles')->whereNull('school_id')->pluck('name')->toArray())

        ],
        'permissions' => 'required|array|min:1|max:100',
        'permissions.*' => 'integer|exists:permissions,id'
      ], [
        'name.required' => 'Role name is required.',
        'name.min' => 'Role name must be at least 2 characters.',
        'name.max' => 'Role name cannot exceed 50 characters.',
        'name.regex' => 'Role name can only contain letters, numbers, spaces, hyphens, and underscores.',
        'name.unique' => 'A role with this name already exists in your school.',
        'permissions.required' => 'At least one permission must be selected.',
        'permissions.min' => 'At least one permission must be selected.',
        'permissions.max' => 'Cannot assign more than 100 permissions to a single role.',
        'permissions.*.exists' => 'One or more selected permissions are invalid.'
      ]);

      $roleName = trim(preg_replace('/\s+/', ' ', $validated['name']));
      $permissionIds = array_unique($validated['permissions']);

      $this->checkRateLimit($request);

      DB::beginTransaction();

      try {
        $existingRole = Role::where('name', $roleName)
          ->where('school_id', $schoolId)
          ->lockForUpdate()
          ->first();

        if ($existingRole) {
          throw new ValidationException(validator([], [])->errors()->add('name', 'A role with this name was just created by another user.'));
        }

        $permissions = Permission::whereIn('id', $permissionIds)
          ->where('guard_name', 'web')
          ->get();

        if ($permissions->count() !== count($permissionIds)) {
          $foundIds = $permissions->pluck('id')->toArray();
          $missingIds = array_diff($permissionIds, $foundIds);
          throw new InvalidArgumentException("Invalid permission IDs: " . implode(', ', $missingIds));
        }

        // Create role using Role::create() instead of new Role()
        $role = Role::create([
          'name' => $roleName,
          'guard_name' => 'web',
          'school_id' => $schoolId,
          'created_by' => auth()->id()
        ]);

        $role->syncPermissions($permissions);

        DB::commit();

        try {
          app()[PermissionRegistrar::class]->forgetCachedPermissions();
        } catch (Exception $cacheException) {
          Log::warning('Failed to clear permission cache after role creation', [
            'role_id' => $role->id,
            'error' => $cacheException->getMessage()
          ]);
        }

        Log::info('Role created successfully', [
          'role_id' => $role->id,
          'role_name' => $role->name,
          'school_id' => $schoolId,
          'permissions_count' => $permissions->count(),
          'created_by' => auth()->id()
        ]);

        return $this->handleResponse(
          $request,
          true,
          "Role '{$role->name}' created successfully with " . $permissions->count() . " permissions.",
          200,
          ['role' => $role->load('permissions')]
        );

      } catch (Exception $transactionException) {
        DB::rollBack();
        throw $transactionException;
      }

    } catch (ValidationException $e) {
      return $this->handleResponse($request, false, 'Validation failed.', 422, null, $e->errors());
    } catch (InvalidArgumentException $e) {
      Log::warning('Invalid role creation attempt', [
        'error' => $e->getMessage(),
        'user_id' => auth()->id(),
        'school_id' => $schoolId,
        'request_data' => $request->only(['name', 'permissions'])
      ]);
      return $this->handleResponse($request, false, $e->getMessage(), 422);
    } catch (QueryException $e) {
      Log::error('Database error during role creation', [
        'error' => $e->getMessage(),
        'code' => $e->getCode(),
        'user_id' => auth()->id(),
        'school_id' => $schoolId
      ]);

      if ($e->getCode() === '23000') {
        return $this->handleResponse($request, false, 'A role with this name already exists.', 422);
      }

      return $this->handleResponse($request, false, 'Database error occurred. Please try again.', 500);
    } catch (Exception $e) {
      Log::error('Unexpected error during role creation', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'user_id' => auth()->id(),
        'school_id' => $schoolId
      ]);

      return $this->handleResponse(
        $request,
        false,
        config('app.debug') ? $e->getMessage() : 'An unexpected error occurred. Please try again.',
        500
      );
    }
  }

  private function handleResponse(Request $request, bool $success, string $message, int $statusCode = 200, ?array $data = null, ?array $errors = null)
  {
    if ($request->ajax() || $request->wantsJson()) {
      $response = [
        'success' => $success,
        'message' => $message
      ];

      if ($data) {
        $response['data'] = $data;
      }

      if ($errors) {
        $response['errors'] = $errors;
      }

      return response()->json($response, $statusCode);
    }

    if ($success) {
      return redirect()->route('roles.index')->with('success', $message);
    }

    if ($errors) {
      return back()->withErrors($errors)->withInput();
    }

    return back()->withErrors(['error' => $message])->withInput();
  }


  private function checkRateLimit(Request $request): void
  {
    $key = 'role_creation_' . auth()->id();
    $attempts = Cache::get($key, 0);

    if ($attempts >= 5) {
      throw new Exception('Too many role creation attempts. Please wait a moment before trying again.');
    }

    Cache::put($key, $attempts + 1, 60);
  }


  public function edit($id): RedirectResponse
  {
    return redirect()->route('roles.index', ['edit' => $id]);
  }

  public function update(Request $request, Role $role)
  {
    try {
      if ($role->school_id !== auth()->user()->school_id) {
        throw new Exception('Unauthorized access to this role.');
      }

      // Set team context
      app()[PermissionRegistrar::class]->setPermissionsTeamId(auth()->user()->school_id);

      $request->validate([
        'name' => 'required|string|unique:roles,name,' . $role->id . ',id,school_id,' . auth()->user()->school_id,
        'permissions' => 'required|array',
        'permissions.*' => 'exists:permissions,id'
      ]);

      DB::beginTransaction();

      $role->update([
        'name' => $request->name
      ]);

      $permissions = Permission::whereIn('id', $request->permissions)
        ->where('guard_name', 'web')
        ->get();

      if ($permissions->count() !== count($request->permissions)) {
        throw new Exception('Some of the selected permissions are invalid.');
      }

      $role->syncPermissions($permissions);

      DB::commit();

      app()[PermissionRegistrar::class]->forgetCachedPermissions();

      if ($request->ajax()) {
        return response()->json([
          'success' => true,
          'message' => 'Role updated successfully.'
        ]);
      }

      return redirect()->route('roles.index')->with('success', 'Role updated successfully.');

    } catch (ValidationException $e) {
      DB::rollBack();

      if ($request->ajax()) {
        return response()->json([
          'error' => 'Validation failed.',
          'errors' => $e->errors()
        ], 422);
      }

      return back()->withErrors($e->errors())->withInput()->with('edit', $role->id);

    } catch (Exception $e) {
      DB::rollBack();

      Log::error('Failed to update role', [
        'role_id' => $role->id,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);

      if ($request->ajax()) {
        return response()->json([
          'error' => 'Failed to update role. ' . (config('app.debug') ? $e->getMessage() : 'Please try again.'),
          'errors' => $e instanceof ValidationException ? $e->errors() : []
        ], 422);
      }

      return back()->withErrors(['error' => 'Failed to update role.'])->withInput()->with('edit', $role->id);
    }
  }

  public function destroy(Role $role): JsonResponse|RedirectResponse
  {
    try {
      if ($role->school_id !== auth()->user()->school_id) {
        throw new Exception('Unauthorized access to this role.');
      }

      if ($role->users()->count() > 0) {
        $errorMessage = 'Cannot delete role that has users assigned to it. Please reassign users first.';

        if (request()->expectsJson()) {
          return response()->json([
            'success' => false,
            'error' => $errorMessage
          ], 422);
        }

        return redirect()->route('roles.index')->with('error', $errorMessage);
      }

      DB::beginTransaction();

      $role->delete();

      DB::commit();

      app()[PermissionRegistrar::class]->forgetCachedPermissions();

      $successMessage = 'Role deleted successfully.';

      if (request()->expectsJson()) {
        return response()->json([
          'success' => true,
          'message' => $successMessage
        ]);
      }

      return redirect()->route('roles.index')->with('success', $successMessage);

    } catch (Exception $e) {
      DB::rollBack();

      Log::error('Failed to delete role', [
        'role_id' => $role->id,
        'error' => $e->getMessage()
      ]);

      $errorMessage = 'Failed to delete role.';

      if (request()->expectsJson()) {
        return response()->json([
          'success' => false,
          'error' => $errorMessage
        ], 500);
      }

      return redirect()->route('roles.index')->with('error', $errorMessage);
    }
  }


  public function getUserRoles(User $user): JsonResponse
  {
    try {
      $user->load('roles');
      $allRoles = Role::where('guard_name', 'web')->where('school_id', auth()->user()->school_id)->get();

      return response()->json([
        'user' => [
          'id' => $user->id,
          'name' => $user->name,
          'email' => $user->email,
          'roles' => $user->roles->pluck('id')->toArray()
        ],
        'available_roles' => $allRoles->map(function ($role) {
          return [
            'id' => $role->id,
            'name' => $role->name
          ];
        })
      ]);
    } catch (Exception $e) {
      Log::error('Failed to get user roles', [
        'user_id' => $user->id,
        'error' => $e->getMessage()
      ]);

      return response()->json([
        'error' => 'Failed to load user roles'
      ], 500);
    }
  }


  public function updateUserRoles(Request $request, User $user): JsonResponse
  {
    try {
      $request->validate([
        'roles' => 'array',
        'roles.*' => 'exists:roles,id'
      ]);

      DB::beginTransaction();

      $roles = Role::whereIn('id', $request->roles ?? [])->where('school_id', auth()->user()->school_id)->get();

      $user->syncRoles($roles);

      DB::commit();

      app()[PermissionRegistrar::class]->forgetCachedPermissions();

      return response()->json([
        'success' => true,
        'message' => 'User roles updated successfully.'
      ]);

    } catch (Exception $e) {
      DB::rollBack();

      Log::error('Failed to update user roles', [
        'user_id' => $user->id,
        'error' => $e->getMessage()
      ]);

      return response()->json([
        'error' => 'Failed to update user roles'
      ], 500);
    }
  }
}
