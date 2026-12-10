<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\departments\DepartmentMatcher;
use App\Services\departments\DepartmentService;
use App\Services\teachers\TeacherStatisticsService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
  protected TeacherStatisticsService $teacherStatisticsService;
  protected DepartmentService $departmentService;

  public function __construct(
    TeacherStatisticsService $teacherStatisticsService,
    DepartmentService        $departmentService
  )
  {
    $this->middleware('auth');
    $this->teachersStatisticsService = $teacherStatisticsService;
    $this->departmentService = $departmentService;
  }


  /**
   * Display the departments hub.
   */
  public function index(): View
  {
    $school_id = auth()->user()->school_id;

    $departments = Department::withCount(['teachers', 'subjects'])
      ->with(['headOfDepartment', 'teachers'])
      ->paginate(15);

    $teachersStats = $this->teachersStatisticsService->calculateTeacherStatistics($school_id);

    // Get all active teachers for modals
    $allTeachers = Teacher::where('status', 1)
      ->orderBy('first_name')
      ->orderBy('last_name')
      ->get();

    // Get subjects for assignment
    $allSubjects = Subject::where('is_active', true)
      ->orderBy('name')
      ->get();

    // Service data for business rules
    $canCreateDepartment = $this->departmentService->canCreateDepartment();
    $minTeachersRequired = DepartmentService::MIN_TEACHERS_TO_CREATE_DEPT;
    $activeTeachersCount = $this->departmentService->getActiveTeachersCount();
    $teachersDeficit = $this->departmentService->getTeachersDeficit();
    $commonDepartments = $this->departmentService->getCommonDepartmentNames();

    return view('content.departments.index', compact(
      'departments',
      'teachersStats',
      'allTeachers',
      'allSubjects',
      'canCreateDepartment',
      'minTeachersRequired',
      'activeTeachersCount',
      'teachersDeficit',
      'commonDepartments'
    ));
  }


  /**
   * Store a newly created department.
   */
  public function store(Request $request): JsonResponse|RedirectResponse
  {
    $school_id = auth()->user()->school_id;

    if (!$school_id) {
      return $this->errorResponse($request, 'School ID is required but not found for your account.', 422);
    }

    // Check business rule: minimum teachers
    if (!$this->departmentService->canCreateDepartment()) {
      $deficit = $this->departmentService->getTeachersDeficit();
      return $this->errorResponse(
        $request,
        "Cannot create department. You need at least " . DepartmentService::MIN_TEACHERS_TO_CREATE_DEPT .
        " active teachers. Please add {$deficit} more teacher(s) first.",
        422
      );
    }

    $validated = $request->validate([
      'name' => 'required|string|max:255',
      'code' => 'nullable|string|max:10',
      'description' => 'nullable|string',
      'is_active' => 'boolean',
    ]);

    try {
      $department = $this->departmentService->createDepartment([
        'school_id' => $school_id,
        'name' => $validated['name'],
        'code' => $validated['code'] ?? $this->departmentService->getSuggestedCode($validated['name']),
        'description' => $validated['description'] ?? null,
        'is_active' => $validated['is_active'] ?? true,
      ]);

      return $this->successResponse($request, 'Department created successfully', $department, 'departments.index');
    } catch (Exception $e) {
      return $this->errorResponse($request, $e->getMessage(), 422);
    }
  }

  /**
   * Helper: Return error response.
   */
  private function errorResponse(Request $request, string $message, int $code = 422): JsonResponse|RedirectResponse
  {
    if ($request->ajax() || $request->wantsJson()) {
      return response()->json([
        'success' => false,
        'message' => $message,
      ], $code);
    }

    return redirect()->back()->with('error', $message)->withInput();
  }

  /**
   * Helper: Return success response.
   */
  private function successResponse(Request $request, string $message, $data = null, string $route = null): JsonResponse|RedirectResponse
  {
    if ($request->ajax() || $request->wantsJson()) {
      return response()->json([
        'success' => true,
        'message' => $message,
        'data' => $data,
      ]);
    }

    return redirect()->route($route ?? 'departments.index')->with('success', $message);
  }

  /**
   * Display department details (JSON for hub, full view for direct access).
   */
  public function show(Request $request, Department $department): View|JsonResponse
  {
    $department->load([
      'headOfDepartment',
      'teachers' => fn($q) => $q->orderBy('first_name')->orderBy('last_name'),
      'subjects' => fn($q) => $q->where('is_active', true)->orderBy('name'),
    ]);

    // Return JSON for AJAX (hub detail panel)
    if ($request->ajax() || $request->wantsJson()) {
      return response()->json([
        'success' => true,
        'department' => [
          'id' => $department->id,
          'name' => $department->name,
          'code' => $department->code,
          'description' => $department->description,
          'head_of_department_id' => $department->head_of_department_id,
          'head_of_department' => $department->headOfDepartment ? [
            'id' => $department->headOfDepartment->id,
            'full_name' => $department->headOfDepartment->full_name,
            'profile_photo' => $department->headOfDepartment->profile_photo,
          ] : null,
          'is_active' => $department->is_active,
          'status' => $department->status,
          'teachers_count' => $department->teachers->count(),
          'subjects_count' => $department->subjects->count(),
          'teachers' => $department->teachers->map(fn($t) => [
            'id' => $t->id,
            'first_name' => $t->first_name,
            'last_name' => $t->last_name,
            'full_name' => $t->full_name,
            'profile_photo' => $t->profile_photo,
            'gender' => $t->gender,
            'pivot' => $t->pivot,
          ]),
          'subjects' => $department->subjects->map(fn($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'code' => $s->code,
            'color' => $s->color,
            'icon' => $s->icon,
          ]),
          'created_at' => $department->created_at,
          'updated_at' => $department->updated_at,
        ],
      ]);
    }

    // Full page view for direct access
    $allTeachers = Teacher::where('status', 1)->orderBy('first_name')->get();
    return view('content.departments.show', compact('department', 'allTeachers'));
  }

  /**
   * Update the specified department.
   */
  public function update(Request $request, Department $department): RedirectResponse|JsonResponse
  {
    $validated = $request->validate([
      'name' => 'required|string|max:255',
      'code' => 'nullable|string|max:10',
      'description' => 'nullable|string',
      'head_of_department_id' => 'nullable|exists:teachers,id',
      'is_active' => 'boolean',
    ]);

    try {
      $this->departmentService->updateDepartment($department, $validated);

      return $this->successResponse($request, 'Department updated successfully', $department->fresh(), 'departments.index');
    } catch (Exception $e) {
      return $this->errorResponse($request, $e->getMessage(), 422);
    }
  }

  /**
   * Remove the specified department.
   */
  public function destroy(Request $request, Department $department): RedirectResponse|JsonResponse
  {
    try {
      $this->departmentService->deleteDepartment($department);

      return $this->successResponse($request, 'Department deleted successfully', null, 'departments.index');
    } catch (Exception $e) {
      return $this->errorResponse($request, 'Unable to delete department: ' . $e->getMessage(), 500);
    }
  }

  /**
   * Add teachers to a department.
   */
  public function addTeachers(Request $request, Department $department): RedirectResponse|JsonResponse
  {
    $validated = $request->validate([
      'teachers' => 'required|array',
      'teachers.*' => 'exists:teachers,id',
    ]);

    try {
      $count = $this->departmentService->addTeachers($department, $validated['teachers']);

      return $this->successResponse(
        $request,
        "{$count} teacher(s) added to department successfully!",
        $department->fresh(['teachers']),
        'departments.index'
      );
    } catch (Exception $e) {
      return $this->errorResponse($request, $e->getMessage(), 422);
    }
  }

  /**
   * Remove a teacher from a department.
   */
  public function removeTeacher(Request $request, Department $department, Teacher $teacher): RedirectResponse|JsonResponse
  {
    try {
      $this->departmentService->removeTeacher($department, $teacher->id);

      return $this->successResponse($request, 'Teacher removed from department successfully!', null, 'departments.index');
    } catch (Exception $e) {
      return $this->errorResponse($request, $e->getMessage(), 422);
    }
  }

  /**
   * Assign HOD to a department.
   */
  public function assignHod(Request $request, Department $department): RedirectResponse|JsonResponse
  {
    $validated = $request->validate([
      'teacher_id' => 'nullable|exists:teachers,id',
    ]);

    try {
      $this->departmentService->assignHOD($department, $validated['teacher_id']);

      $message = $validated['teacher_id']
        ? 'Head of Department assigned successfully!'
        : 'Head of Department removed successfully!';

      return $this->successResponse($request, $message, $department->fresh(['headOfDepartment']), 'departments.index');
    } catch (Exception $e) {
      return $this->errorResponse($request, $e->getMessage(), 422);
    }
  }

  /**
   * Get eligible HODs for a department.
   */
  public function getEligibleHods(Department $department): JsonResponse
  {
    $eligibleHods = $this->departmentService->getEligibleHODs($department);

    return response()->json([
      'success' => true,
      'teachers' => $eligibleHods->map(fn($t) => [
        'id' => $t->id,
        'full_name' => $t->full_name,
        'is_current_hod' => $department->head_of_department_id === $t->id,
      ]),
    ]);
  }

  /**
   * Assign subjects to a department.
   */
  public function assignSubjects(Request $request, Department $department): RedirectResponse|JsonResponse
  {
    $validated = $request->validate([
      'subject_ids' => 'required|array',
      'subject_ids.*' => 'exists:subjects,id',
    ]);

    try {
      $count = $this->departmentService->assignSubjects($department, $validated['subject_ids']);

      return $this->successResponse(
        $request,
        "{$count} subject(s) assigned to department successfully!",
        $department->fresh(['subjects']),
        'departments.index'
      );
    } catch (Exception $e) {
      return $this->errorResponse($request, $e->getMessage(), 422);
    }
  }

  /**
   * Remove a subject from a department.
   */
  public function removeSubject(Request $request, Department $department, Subject $subject): RedirectResponse|JsonResponse
  {
    try {
      $this->departmentService->removeSubject($department, $subject->id);

      return $this->successResponse($request, 'Subject removed from department successfully!', null, 'departments.index');
    } catch (Exception $e) {
      return $this->errorResponse($request, $e->getMessage(), 422);
    }
  }

  /**
   * Get assignable subjects for a department.
   */
  public function getAssignableSubjects(Department $department): JsonResponse
  {
    $subjects = $this->departmentService->getAssignableSubjects($department->id);

    // Which subjects usually belong here, so the picker can list them first.
    $matcher = app(DepartmentMatcher::class);
    $areas = $matcher->departmentAreas($department);
    $others = Department::where('school_id', $department->school_id)->orderBy('name')->get(['id', 'name', 'code']);

    return response()->json([
      'success' => true,
      'has_areas' => (bool) $areas,
      'subjects' => $subjects->map(function ($s) use ($department, $matcher, $areas, $others) {
        $sAreas = $matcher->subjectAreas($s);
        $fits = $matcher->fits($areas, $sAreas);
        return [
          'id' => $s->id,
          'name' => $s->name,
          'code' => $s->code,
          'level' => isset(Subject::EDUCATION_LEVELS[$s->education_level]) ? preg_replace('/\s*\(.*\)$/', '', Subject::EDUCATION_LEVELS[$s->education_level]) : null,
          'is_assigned' => $s->department_id === $department->id,
          'suggested' => $fits,
          'usual' => $fits ? null : $matcher->usualHome($sAreas, $others, $department->id),
        ];
      }),
    ]);
  }

  /**
   * Search departments.
   */
  public function search(Request $request): JsonResponse
  {
    $term = $request->get('term', '');

    $departments = Department::where(function ($query) use ($term) {
      $query->where('name', 'like', "%{$term}%")
        ->orWhere('code', 'like', "%{$term}%")
        ->orWhere('description', 'like', "%{$term}%");
    })
      ->withCount(['teachers', 'subjects'])
      ->with('headOfDepartment')
      ->get();

    return response()->json(['departments' => $departments]);
  }
}
