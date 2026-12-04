<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Department;
use App\Models\FeeComponent;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Teacher;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class MigrationController extends Controller
{
  /**
   * Class level to name mapping for V2 compatibility
   */
  protected array $levelMappings = [
    1 => 'Baby',
    2 => 'Middle',
    3 => 'Top',
    4 => 'P1',
    5 => 'P2',
    6 => 'P3',
    7 => 'P4',
    8 => 'P5',
    9 => 'P6',
    10 => 'P7',
    11 => 'S1',
    12 => 'S2',
    13 => 'S3',
    14 => 'S4',
    15 => 'S5',
    16 => 'S6',
    17 => 'First Year',
    18 => 'Second Year',
    19 => 'Third Year',
    20 => 'Fourth Year',
  ];

  /**
   * GET /api/migration/{school_id}/tenant
   *
   * Returns school info with admin details for tenant creation
   */
  public function tenant(int $schoolId): JsonResponse
  {
    $school = School::findOrFail($schoolId);

    // Find admin user for this school
    $admin = User::where('school_id', $schoolId)
      ->where('role', 'admin')
      ->first();

    return response()->json([
      'success' => true,
      'data' => [
        'id' => $school->id,
        'name' => $school->name,
        'msacco_number' => $school->msacco_number,
        'prefix' => $school->prefix,
        'school_type' => $school->type,
        'admin_name' => $admin?->name,
        'admin_email' => $admin?->email,
        'admin_phone' => $admin?->phone_number,
      ],
      'meta' => [
        'exported_at' => now()->toIso8601String(),
        'source_version' => 'v1',
        'target_version' => 'v2',
      ],
    ]);
  }

  /**
   * GET /api/migration/{school_id}/users
   *
   * Returns all users for the school in V2 format
   */
  public function users(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    $users = User::where('school_id', $schoolId)
      ->whereNull('deleted_at')
      ->with('roles') // Eager load roles
      ->get();

    $transformed = $users->map(function (User $user) {
      // Get the primary role (first assigned role)
      $primaryRole = $user->roles->first();

      return [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'password' => $user->password, // Already hashed, bcrypt compatible
        'active' => $user->status === 'active',
        'phone' => $user->phone_number,
        'email_verified_at' => $user->email_verified_at?->toIso8601String(),
        'role_id' => $primaryRole?->id,
        'role_name' => $primaryRole?->name,
        'role_ids' => $user->roles->pluck('id')->toArray(), // All assigned role IDs
      ];
    });

    return $this->paginatedResponse($transformed, 'users');
  }

  /**
   * Validate that school exists
   */
  protected function validateSchoolExists(int $schoolId): void
  {
    if (!School::where('id', $schoolId)->exists()) {
      abort(404, "School with ID {$schoolId} not found");
    }
  }

  /**
   * Build consistent paginated response
   */
  protected function paginatedResponse($data, string $key): JsonResponse
  {
    return response()->json([
      'success' => true,
      'data' => $data,
      'meta' => [
        'total' => $data->count(),
        'exported_at' => now()->toIso8601String(),
        'source_version' => 'v1',
        'target_version' => 'v2',
      ],
    ]);
  }

  /**
   * GET /api/migration/{school_id}/staff
   *
   * Returns teachers as staff in V2 format
   */
  public function staff(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    $teachers = Teacher::where('school_id', $schoolId)->get();

    $transformed = $teachers->map(function (Teacher $teacher) {
      return [
        'id' => $teacher->id,
        'first_name' => $teacher->first_name,
        'last_name' => $teacher->last_name,
        'photo' => $teacher->profile_photo,
        'gender' => $this->normalizeGender($teacher->gender, 'staff'),
        'dob' => $teacher->dob?->format('Y-m-d'),
        'email' => $teacher->email,
        'phone' => $teacher->phone_number,
        'type' => 'teaching', // V1 teachers are all teaching staff
        'qualifications' => $teacher->qualification,
        'status' => $teacher->status === 'active',
        'department_id' => $teacher->department_id,
        'deactivation_reason' => $teacher->deactivation_reason,
        'deactivated_at' => $teacher->deactivated_at?->toIso8601String(),
        'deactivated_by_id' => $teacher->deactivated_by,
      ];
    });

    return $this->paginatedResponse($transformed, 'staff');
  }

  /**
   * Normalize gender values for V2 compatibility
   *
   * V2 staff expects: 'Male' | 'Female'
   * V2 students expects: 'male' | 'female'
   */
  protected function normalizeGender(?string $gender, string $type): ?string
  {
    if (empty($gender)) {
      return null;
    }

    $normalized = strtolower(trim($gender));

    if (!in_array($normalized, ['male', 'female'])) {
      return null; // Invalid gender
    }

    // Staff needs capitalized, students need lowercase
    return $type === 'staff' ? ucfirst($normalized) : $normalized;
  }

  /**
   * GET /api/migration/{school_id}/departments
   *
   * Returns departments in V2 format
   */
  public function departments(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    $departments = Department::where('school_id', $schoolId)->get();

    $transformed = $departments->map(function (Department $department) {
      return [
        'id' => $department->id,
        'name' => $department->name,
        'code' => $department->code,
        'description' => $department->description,
        'head_of_department_id' => $department->head_of_department_id,
        'status' => $department->is_active,
      ];
    });

    return $this->paginatedResponse($transformed, 'departments');
  }

  /**
   * GET /api/migration/{school_id}/streams
   *
   * Returns classes as streams in V2 format
   */
  public function streams(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    $classes = Classes::where('school_id', $schoolId)
      ->whereNull('deleted_at')
      ->get();

    $transformed = $classes->map(function (Classes $class) {
      return [
        'id' => $class->id,
        'name' => $class->name, // Stream name (e.g., "A", "B", "Blue")
        'status' => (bool)$class->active,
        'class' => $this->levelMappings[$class->level] ?? null, // V2 class name
        'class_level' => $class->level, // Original level for reference
        'class_teacher_id' => $class->class_teacher_id,
        'deactivation_reason' => null, // Not available in V1
      ];
    });

    return $this->paginatedResponse($transformed, 'streams');
  }

  /**
   * GET /api/migration/{school_id}/fee-structures
   *
   * Returns fee structures in V2 format, ordered by most recent first.
   * Includes term metadata to help identify the latest structures.
   */
  public function feeStructures(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    // Get current term for flagging active fee structures
    $currentTerm = Term::withoutGlobalScope(SchoolScope::class)
      ->where('school_id', $schoolId)
      ->where('is_current', true)
      ->first();

    $structures = FeesStructure::withoutGlobalScope(SchoolScope::class)
      ->where('fees_structures.school_id', $schoolId)
      ->whereNull('fees_structures.deleted_at')
      ->join('terms', 'fees_structures.term_id', '=', 'terms.id')
      ->orderByDesc('fees_structures.year')
      ->orderByDesc('terms.start_date')
      ->orderBy('fees_structures.class_level')
      ->select('fees_structures.*')
      ->with('term') // Eager load term for type and dates
      ->get();

    $transformed = $structures->map(function (FeesStructure $structure) use ($currentTerm) {
      return [
        'id' => $structure->id,
        'term_id' => $structure->term_id,
        'class' => $this->levelMappings[$structure->class_level] ?? null,
        'class_level' => $structure->class_level,
        'academic_year' => $structure->year,
        // Term metadata for identifying latest structures
        'term_type' => $structure->term?->type, // "Term 1", "Term 2", "Term 3"
        'term_start_date' => $structure->term?->start_date?->format('Y-m-d'),
        'term_end_date' => $structure->term?->end_date?->format('Y-m-d'),
        'is_current_term' => $currentTerm && $structure->term_id === $currentTerm->id,
        'amount' => (float)$structure->amount,
        'description' => null, // Not available in V1
        'status' => 'active', // Default, V1 doesn't have this
        'section' => $structure->scholar_type,
        'student_type' => $structure->scholar_segment,
      ];
    });

    return $this->paginatedResponse($transformed, 'fee_structures');
  }

  /**
   * GET /api/migration/{school_id}/fee-structure-items
   *
   * Returns fee components as fee structure items in V2 format
   */
  public function feeStructureItems(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    $components = FeeComponent::where('school_id', $schoolId)->get();

    $transformed = $components->map(function (FeeComponent $component) {
      return [
        'id' => $component->id,
        'name' => $component->name,
        'fee_structure_id' => $component->fees_structure_id,
        'fee_type' => $component->type, // Enum string, V2 will map to fee_type_id
        'amount' => (float)$component->amount,
        'recovery_order' => $component->sort_order,
        'description' => $component->description,
      ];
    });

    return $this->paginatedResponse($transformed, 'fee_structure_items');
  }

  /**
   * GET /api/migration/{school_id}/students
   *
   * Returns students in V2 format with calculated fees balances
   */
  public function students(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    $students = Student::where('school_id', $schoolId)->get();

    // Calculate fees balances from statements for all students in one query
    // Balance = sum of debits - sum of credits
    $feesBalances = $this->calculateFeesBalancesFromStatements($schoolId, $students->pluck('id')->toArray());

    $transformed = $students->map(function (Student $student) use ($feesBalances) {
      return [
        'id' => $student->id,
        'first_name' => $student->first_name,
        'surname' => $student->surname,
        'other_names' => $student->other_names,
        'gender' => $this->normalizeGender($student->gender, 'student'),
        'date_of_birth' => $student->date_of_birth?->format('Y-m-d'),
        'nationality' => $student->nationality,
        'status' => $this->mapStudentStatus($student),
        'type' => $student->student_type,
        'student_code' => $student->student_code,
        'legacy_code' => $student->legacy_code,
        'stream_id' => $student->class_id, // V1 class_id becomes V2 stream_id
        'religion' => $student->religion,
        'district' => $student->district,
        'section' => $student->section,
        'house' => $student->house,
        'nin' => $student->NIN,
        'lin' => $student->LIN,
        'parent_guardian' => $student->parent_guardian,
        'parent_guardian_contact' => $student->parent_guardian_contact,
        'deactivation_reason' => $student->deactivation_reason,
        'deactivated_at' => $student->deactivated_at?->toIso8601String(),
        'deactivated_by_id' => $student->deactivated_by,
        // Calculated fees balance from statements (debits - credits)
        'fees_balance' => (float)($feesBalances[$student->id]['balance'] ?? 0.0),
        'fees_balance_date' => $feesBalances[$student->id]['transaction_date'] ?? null,
        'fees_balance_term_id' => $feesBalances[$student->id]['term_id'] ?? null,
      ];
    });

    return $this->paginatedResponse($transformed, 'students');
  }

  /**
   * Get fees balances from the latest student statement for each student
   *
   * This follows the same pattern used in FeesCalculationService and
   * StudentStatementController - the balance field in each statement
   * represents the running/cumulative balance at that point in time.
   * Getting the latest statement's balance gives the current fees balance.
   *
   * Pattern from FeesCalculationService::processPayment():
   *   ->orderBy('transaction_date', 'desc')
   *   ->orderBy('id', 'desc')
   *   ->first()
   *
   * @param int $schoolId
   * @param array $studentIds
   * @return array<int, array{balance: float, transaction_date: string|null, term_id: int|null}> Map of student_id => [balance, transaction_date, term_id]
   */
  protected function calculateFeesBalancesFromStatements(int $schoolId, array $studentIds): array
  {
    if (empty($studentIds)) {
      return [];
    }

    // For each student, get their latest statement balance
    // Using the same ordering as FeesCalculationService: transaction_date DESC, id DESC
    // We fetch all statements and group in PHP for correctness over raw SQL complexity
    $latestStatements = StudentStatement::where('school_id', $schoolId)
      ->whereIn('student_id', $studentIds)
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc')
      ->get(['student_id', 'balance', 'transaction_date', 'term_id']);

    // Group by student and take the first (latest) for each
    $result = [];
    foreach ($latestStatements as $statement) {
      // Only keep the first (latest) statement for each student
      if (!isset($result[$statement->student_id])) {
        $result[$statement->student_id] = [
          'balance' => round((float)$statement->balance, 2),
          'transaction_date' => $statement->transaction_date?->format('Y-m-d'),
          'term_id' => $statement->term_id,
        ];
      }
    }

    return $result;
  }

  /**
   * Map V1 student status fields to V2 status
   */
  protected function mapStudentStatus(Student $student): string
  {
    if ($student->deactivated) {
      return 'inactive';
    }

    if ($student->alumni) {
      return 'alumni';
    }

    // Map new_continuing to status
    return match (strtolower($student->new_continuing ?? '')) {
      'new' => 'new',
      'continuing' => 'continuing',
      default => 'active',
    };
  }

  /**
   * GET /api/migration/{school_id}/roles
   *
   * Returns all roles for the school in V2 format
   */
  public function roles(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    // Get roles that belong to this school or are global (school_id is null)
    $roles = Role::where(function ($query) use ($schoolId) {
      $query->where('school_id', $schoolId)
        ->orWhereNull('school_id');
    })
      ->get();

    $transformed = $roles->map(function (Role $role) use ($schoolId) {
      return [
        'id' => $role->id,
        'name' => $role->name,
        'guard_name' => $role->guard_name,
        'school_id' => $role->school_id,
        'is_global' => is_null($role->school_id),
        'created_at' => $role->created_at?->toIso8601String(),
        'updated_at' => $role->updated_at?->toIso8601String(),
      ];
    });

    return $this->paginatedResponse($transformed, 'roles');
  }

  /**
   * GET /api/migration/{school_id}/permissions
   *
   * Returns all permissions in V2 format
   * Permissions are global (not school-specific)
   */
  public function permissions(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    $permissions = Permission::all();

    $transformed = $permissions->map(function (Permission $permission) {
      return [
        'id' => $permission->id,
        'name' => $permission->name,
        'guard_name' => $permission->guard_name,
        'created_at' => $permission->created_at?->toIso8601String(),
        'updated_at' => $permission->updated_at?->toIso8601String(),
      ];
    });

    return $this->paginatedResponse($transformed, 'permissions');
  }

  /**
   * GET /api/migration/{school_id}/role-permissions
   *
   * Returns role-permission mappings for the school's roles
   */
  public function rolePermissions(int $schoolId): JsonResponse
  {
    $this->validateSchoolExists($schoolId);

    // Get role IDs for this school (including global roles)
    $roleIds = Role::where(function ($query) use ($schoolId) {
      $query->where('school_id', $schoolId)
        ->orWhereNull('school_id');
    })
      ->pluck('id');

    // Get the role_has_permissions mappings
    $rolePermissions = DB::table('role_has_permissions')
      ->whereIn('role_id', $roleIds)
      ->get();

    $transformed = $rolePermissions->map(function ($rp) {
      return [
        'role_id' => $rp->role_id,
        'permission_id' => $rp->permission_id,
      ];
    });

    return $this->paginatedResponse($transformed, 'role_permissions');
  }

  /**
   * GET /api/migration/{school_id}/summary
   *
   * Returns counts and metadata for migration planning
   */
  public function summary(int $schoolId): JsonResponse
  {
    $school = School::findOrFail($schoolId);

    return response()->json([
      'success' => true,
      'data' => [
        'school' => [
          'id' => $school->id,
          'name' => $school->name,
          'msacco_number' => $school->msacco_number,
        ],
        'counts' => [
          'users' => User::where('school_id', $schoolId)->whereNull('deleted_at')->count(),
          'staff' => Teacher::where('school_id', $schoolId)->count(),
          'departments' => Department::where('school_id', $schoolId)->count(),
          'streams' => Classes::where('school_id', $schoolId)->whereNull('deleted_at')->count(),
          'fee_structures' => FeesStructure::where('school_id', $schoolId)->whereNull('deleted_at')->count(),
          'fee_structure_items' => FeeComponent::where('school_id', $schoolId)->count(),
          'students' => Student::where('school_id', $schoolId)->count(),
          'active_students' => Student::where('school_id', $schoolId)->where('deactivated', false)->count(),
          'roles' => Role::where(function ($query) use ($schoolId) {
            $query->where('school_id', $schoolId)->orWhereNull('school_id');
          })->count(),
          'permissions' => Permission::count(),
          'role_permissions' => DB::table('role_has_permissions')
            ->whereIn('role_id', Role::where(function ($query) use ($schoolId) {
              $query->where('school_id', $schoolId)->orWhereNull('school_id');
            })->pluck('id'))
            ->count(),
        ],
        'level_mappings' => $this->levelMappings,
      ],
      'meta' => [
        'exported_at' => now()->toIso8601String(),
        'source_version' => 'v1',
        'target_version' => 'v2',
      ],
    ]);
  }

  /**
   * GET /api/migration/schools
   *
   * Returns list of all schools available for migration
   */
  public function schools(): JsonResponse
  {
    $schools = School::select('id', 'name', 'msacco_number', 'prefix', 'type', 'is_active')
      ->orderBy('name')
      ->get();

    return response()->json([
      'success' => true,
      'data' => $schools,
      'meta' => [
        'total' => $schools->count(),
        'exported_at' => now()->toIso8601String(),
      ],
    ]);
  }

  /**
   * GET /api/migration/schools-with-legacy-codes
   *
   * Returns schools that have students with legacy codes
   */
  public function schoolsWithLegacyCodes(): JsonResponse
  {
    // Get schools that have students with non-null legacy_code
    $schoolsWithLegacyCodes = Student::whereNotNull('legacy_code')
      ->select('school_id', DB::raw('COUNT(*) as students_with_legacy_codes'))
      ->groupBy('school_id')
      ->get();

    // Get school details
    $schoolIds = $schoolsWithLegacyCodes->pluck('school_id')->toArray();
    $schools = School::whereIn('id', $schoolIds)
      ->select('id', 'name', 'msacco_number', 'prefix', 'type', 'is_active')
      ->get()
      ->keyBy('id');

    // Merge the data
    $result = $schoolsWithLegacyCodes->map(function ($item) use ($schools) {
      $school = $schools->get($item->school_id);
      return [
        'school_id' => $item->school_id,
        'school_name' => $school->name ?? null,
        'msacco_number' => $school->msacco_number ?? null,
        'prefix' => $school->prefix ?? null,
        'type' => $school->type ?? null,
        'is_active' => $school->is_active ?? null,
        'students_with_legacy_codes' => $item->students_with_legacy_codes,
      ];
    });

    return response()->json([
      'success' => true,
      'data' => $result,
      'meta' => [
        'total_schools' => $result->count(),
        'total_students_with_legacy_codes' => $schoolsWithLegacyCodes->sum('students_with_legacy_codes'),
        'exported_at' => now()->toIso8601String(),
      ],
    ]);
  }
}
