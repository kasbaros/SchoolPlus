<?php


namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Teacher;
use App\Models\User;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Log;

class TeacherController extends Controller
{


  public function index(Request $request): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $school_id = auth()->user()->school_id;
    $query = Teacher::with('departments')->where('school_id', $school_id);

    if ($request->search) {
      $query->where(function ($q) use ($request) {
        $q->where('first_name', 'LIKE', "%{$request->search}%")
          ->orWhere('last_name', 'LIKE', "%{$request->search}%")
          ->orWhere('email', 'LIKE', "%{$request->search}%");
      });
    }

    if ($request->department_id) {
      $query->whereHas('departments', function ($q) use ($request, $school_id) {
        $q->where('departments.id', $request->department_id)
          ->where('departments.school_id', $school_id);
      });
    }

    if ($request->status === 'inactive') {
      $query->where('status', 'inactive');
    } else {
      $query->active();
    }

    $teachers = $query->latest()->paginate(10);

    $statistics = $this->getTeacherStatistics();

    $qualificationInsights = $this->getQualificationInsights();

    $departments = Department::where('school_id', $school_id)->get();

    // Calculate pagination variables for departments multiselect
    $itemsPerPage = 5; // Items per page for department dropdown
    $totalPages = ceil($departments->count() / $itemsPerPage);


    if ($departments->count() > 0) {
      $firstDept = $departments->first();

      if ($departments->count() > 1) {
        $secondDept = $departments->skip(1)->first();
      }
    }

    $iterationCount = 0;
    foreach ($departments as $index => $dept) {
      if ($iterationCount < 3) {
        Log::info("Department[$index]: " . gettype($dept) . ' - ID: ' . ($dept->id ?? 'no id') . ' - Name: ' . ($dept->name ?? 'no name'));
      }
      $iterationCount++;
    }

    $compactResult = compact('teachers', 'departments');

    $mergeResult = array_merge(
      compact('teachers', 'departments'),
      $statistics,
      $qualificationInsights
    );

    return view('content.teachers.index', array_merge(
      compact('teachers', 'departments', 'totalPages', 'itemsPerPage'),
      $statistics,
      $qualificationInsights
    ));
  }


  private function getTeacherStatistics(): array
  {
    $school_id = auth()->user()->school_id;

    $totalTeachers = Teacher::where('school_id', $school_id)->count();
    $totalDepartments = Department::where('school_id', $school_id)->count();
    $maleTeachers = Teacher::where('school_id', $school_id)->where('gender', 'male')->count();
    $femaleTeachers = Teacher::where('school_id', $school_id)->where('gender', 'female')->count();

    $malePercentage = $totalTeachers > 0 ? round(($maleTeachers / $totalTeachers) * 100) : 0;
    $femalePercentage = $totalTeachers > 0 ? round(($femaleTeachers / $totalTeachers) * 100) : 0;

    return compact(
      'totalTeachers',
      'totalDepartments',
      'maleTeachers',
      'femaleTeachers',
      'malePercentage',
      'femalePercentage'
    );
  }


  public function getQualificationInsights(): array
  {
    $school_id = auth()->user()->school_id;

    $qualifications = Teacher::where('school_id', $school_id)
      ->select('qualification')
      ->distinct()
      ->get()
      ->pluck('qualification')
      ->filter();

    $specializations = Teacher::where('school_id', $school_id)
      ->select('subject_specialization')
      ->distinct()
      ->get()
      ->pluck('subject_specialization')
      ->filter();

    $expertiseCategories = $this->categorizeSpecializations($specializations);

    return compact('qualifications', 'expertiseCategories');
  }


  private function categorizeSpecializations($specializations): array
  {
    $categories = [
      'STEM' => [
        'math', 'mathematics', 'science', 'physics', 'chemistry', 'biology',
        'computer', 'technology', 'engineering', 'ict'
      ],
      'Humanities' => [
        'history', 'geography', 'social', 'philosophy', 'psychology',
        'sociology', 'religious', 'ethics'
      ],
      'Languages' => [
        'english', 'language', 'literature', 'french', 'spanish', 'german',
        'chinese', 'swahili', 'arabic', 'latin'
      ],
      'Arts' => [
        'art', 'music', 'drama', 'theatre', 'dance', 'visual', 'creative'
      ],
    ];

    $categoryCounts = array_fill_keys(array_keys($categories), 0);

    foreach ($specializations as $specialization) {
      $spec = strtolower($specialization);
      foreach ($categories as $category => $keywords) {
        foreach ($keywords as $keyword) {
          if (strpos($spec, $keyword) !== false) {
            $categoryCounts[$category]++;
            break;
          }
        }
      }
    }

    return array_filter($categoryCounts, function ($count) {
      return $count > 0;
    });
  }

  public function show(Teacher $teacher): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $this->checkTeacherBelongsToSchool($teacher);

    // Ensure required relations are available
    $teacher->loadMissing('departments');

    if (request()->ajax()) {
      return view('content.teachers._show_partial', compact('teacher'));
    }

    return view('content.teachers._show_partial', compact('teacher'));
  }


  private function checkTeacherBelongsToSchool(Teacher $teacher): void
  {
    $user = auth()->user();
    if (!$user) {
      abort(401, 'Unauthenticated');
    }

    // Allow privileged users (e.g., admin/super-admin) or users with a global permission to bypass school scoping
    if (method_exists($user, 'hasRole') && ($user->hasRole('admin') || $user->hasRole('super-admin'))) {
      return;
    }
    if (method_exists($user, 'can') && $user->can('view any teachers')) {
      return;
    }

    if ((int)$teacher->school_id !== (int)$user->school_id) {
      abort(403, 'Unauthorized access to teacher from another school');
    }
  }

  public function edit(Teacher $teacher): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $this->checkTeacherBelongsToSchool($teacher);

    // Ensure required relations are available
    $teacher->loadMissing('departments');

    if (request()->ajax()) {
      return view('content.teachers._edit_partial', compact('teacher'));
    }

    return view('content.teachers._edit_partial', compact('teacher'));
  }

  public function destroy(Teacher $teacher): RedirectResponse
  {
    $this->checkTeacherBelongsToSchool($teacher);

    try {
      if ($teacher->profile_photo) {
        Storage::disk('public')->delete($teacher->profile_photo);
      }

      $teacher->departments()->detach();
      $teacher->delete();

      return redirect()->route('teachers.index')
        ->with('success', 'Teacher ' . $teacher->first_name . ' ' . $teacher->last_name . ' has been deleted successfully!');
    } catch (Exception $e) {
      return redirect()->route('teachers.index')
        ->with('error', 'Failed to delete teacher. ' . $e->getMessage());
    }
  }

  public function deactivate(Request $request, Teacher $teacher): RedirectResponse
  {
    $this->checkTeacherBelongsToSchool($teacher);

    $request->validate([
      'deactivation_reason' => 'required|string|max:500'
    ]);

    try {
      if ($teacher->isDeactivated()) {
        return redirect()->route('teachers.index')
          ->with('error', 'Teacher is already deactivated.');
      }

      $teacher->deactivateWithAudit(
        $request->deactivation_reason,
        [
          'bulk_operation' => false,
          'user_agent' => $request->header('User-Agent'),
          'ip_address' => $request->ip()
        ]
      );

      return redirect()->route('teachers.index')
        ->with('success', 'Teacher ' . $teacher->first_name . ' ' . $teacher->last_name . ' has been deactivated successfully with audit trail!');
    } catch (Exception $e) {
      Log::error('Error deactivating teacher', [
        'teacher_id' => $teacher->id,
        'error' => $e->getMessage(),
      ]);
      return redirect()->route('teachers.index')
        ->with('error', 'Failed to deactivate teacher. ' . $e->getMessage());
    }
  }

  public function reactivate(Request $request, Teacher $teacher): RedirectResponse
  {
    $this->checkTeacherBelongsToSchool($teacher);

    $request->validate([
      'reactivation_reason' => 'required|string|max:500'
    ]);

    try {
      if (!$teacher->isDeactivated()) {
        return redirect()->route('teachers.index')
          ->with('error', 'Teacher is already active.');
      }

      $teacher->reactivateWithAudit(
        $request->reactivation_reason,
        [
          'bulk_operation' => false,
          'reactivate_departments' => $request->boolean('reactivate_departments', true),
          'user_agent' => $request->header('User-Agent'),
          'ip_address' => $request->ip()
        ]
      );

      return redirect()->route('teachers.index')
        ->with('success', 'Teacher ' . $teacher->first_name . ' ' . $teacher->last_name . ' has been reactivated successfully with audit trail!');
    } catch (Exception $e) {
      Log::error('Error reactivating teacher', [
        'teacher_id' => $teacher->id,
        'error' => $e->getMessage(),
      ]);
      return redirect()->route('teachers.index')
        ->with('error', 'Failed to reactivate teacher. ' . $e->getMessage());
    }
  }

  public function bulkDeactivate(Request $request): RedirectResponse
  {
    $request->validate([
      'teacher_ids' => 'required|array',
      'teacher_ids.*' => 'exists:teachers,id',
      'deactivation_reason' => 'required|string|max:500'
    ]);

    try {
      $teachers = Teacher::whereIn('id', $request->teacher_ids)
        ->where('school_id', auth()->user()->school_id)
        ->get();

      $deactivatedCount = 0;
      $metadata = [
        'bulk_operation' => true,
        'total_teachers' => $teachers->count(),
        'user_agent' => $request->header('User-Agent'),
        'ip_address' => $request->ip()
      ];

      foreach ($teachers as $teacher) {
        if (!$teacher->isDeactivated()) {
          $teacher->deactivateWithAudit($request->deactivation_reason, $metadata);
          $deactivatedCount++;
        }
      }

      if ($deactivatedCount > 0) {
        return redirect()->route('teachers.index')
          ->with('success', "Successfully deactivated {$deactivatedCount} teachers with audit trail");
      } else {
        return redirect()->route('teachers.index')
          ->with('warning', 'No teachers were deactivated (they may already be deactivated)');
      }
    } catch (Exception $e) {
      Log::error('Error in teacher bulk deactivation', [
        'teacher_ids' => $request->teacher_ids,
        'error' => $e->getMessage(),
      ]);
      return redirect()->route('teachers.index')->with('error', 'Failed to deactivate teachers.');
    }
  }

  public function bulkReactivate(Request $request): RedirectResponse
  {
    $request->validate([
      'teacher_ids' => 'required|array',
      'teacher_ids.*' => 'exists:teachers,id',
      'reactivation_reason' => 'required|string|max:500'
    ]);

    try {
      $teachers = Teacher::whereIn('id', $request->teacher_ids)
        ->where('school_id', auth()->user()->school_id)
        ->get();

      $reactivatedCount = 0;
      $metadata = [
        'bulk_operation' => true,
        'total_teachers' => $teachers->count(),
        'reactivate_departments' => $request->boolean('reactivate_departments', true),
        'user_agent' => $request->header('User-Agent'),
        'ip_address' => $request->ip()
      ];

      foreach ($teachers as $teacher) {
        if ($teacher->isDeactivated()) {
          $teacher->reactivateWithAudit($request->reactivation_reason, $metadata);
          $reactivatedCount++;
        }
      }

      if ($reactivatedCount > 0) {
        return redirect()->route('teachers.index')
          ->with('success', "Successfully reactivated {$reactivatedCount} teachers with audit trail");
      } else {
        return redirect()->route('teachers.index')
          ->with('warning', 'No teachers were reactivated (they may already be active)');
      }
    } catch (Exception $e) {
      Log::error('Error in teacher bulk reactivation', [
        'teacher_ids' => $request->teacher_ids,
        'error' => $e->getMessage(),
      ]);
      return redirect()->route('teachers.index')->with('error', 'Failed to reactivate teachers.');
    }
  }

  public function update(Request $request, Teacher $teacher): JsonResponse|RedirectResponse
  {
    $this->checkTeacherBelongsToSchool($teacher);

    $validated = $request->validate([
      'first_name' => 'required|string|max:255',
      'last_name' => 'required|string|max:255',
      'email' => 'required|email|unique:teachers,email,' . $teacher->id . ',id,school_id,' . auth()->user()->school_id, 'phone_number' => 'nullable|string|max:20',
      'address' => 'nullable|string',
      'gender' => 'required|in:male,female,other',
      'dob' => 'required|date',
      'profile_photo' => 'nullable|image|max:2048',
      'hire_date' => 'required|date',
      'qualification' => 'required|string|max:255',
      'subject_specialization' => 'required|string|max:255',
      'other_subjects' => 'nullable|array|max:20',
      'other_subjects.*' => 'nullable|string|max:100',
      'department_ids' => 'nullable|array',
      'department_ids.*' => 'exists:departments,id',
    ]);

    $validated['school_id'] = $teacher->school_id;
    $validated['other_subjects'] = Teacher::cleanOtherSubjects($request->input('other_subjects', []), $validated['subject_specialization']);

    if ($request->hasFile('profile_photo')) {
      if ($teacher->profile_photo) {
        Storage::disk('public')->delete($teacher->profile_photo);
      }
      $path = $request->file('profile_photo')->store('teacher-photos', 'public');
      $validated['profile_photo'] = $path;
    }

    $teacher->update($validated);

    if ($request->filled('department_ids')) {
      $school_id = auth()->user()->school_id;

      $validDepartmentIds = Department::where('school_id', $school_id)
        ->whereIn('id', $request->department_ids)
        ->pluck('id')
        ->toArray();

      $departmentData = [];

      foreach ($validDepartmentIds as $deptId) {
        $departmentData[$deptId] = [
          'joined_at' => $request->joined_at[$deptId] ?? now(),
          'position' => $request->position[$deptId] ?? null,
          'is_active' => isset($request->is_active[$deptId]) ? 1 : 0,
          'updated_at' => now(),
        ];
      }

      $teacher->departments()->sync($departmentData);
    } else {
      $teacher->departments()->detach();
    }

    if ($request->ajax()) {
      return response()->json([
        'success' => true,
        'message' => 'Teacher profile updated successfully'
      ]);
    }

    return redirect()->route('teachers.index')
      ->with('success', 'Teacher profile updated successfully');
  }

  public function store(Request $request): RedirectResponse
  {
    try {
      $validated = $request->validate([
        'first_name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'email' => 'required|email|unique:teachers,email,NULL,id,school_id,' . auth()->user()->school_id, 'phone_number' => 'nullable|string|max:20',
        'address' => 'nullable|string',
        'dob' => 'nullable|date',
        'gender' => 'required|string|in:male,female,other',
        'hire_date' => 'nullable|date',
        'department_id' => 'nullable|exists:departments,id',
        'subject_specialization' => 'nullable|string|max:255',
        'other_subjects' => 'nullable|array|max:20',
        'other_subjects.*' => 'nullable|string|max:100',
        'qualification' => 'nullable|string|max:255',
        'status' => 'nullable|string',
        'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
      ]);

      $validated['school_id'] = auth()->user()->school_id;
      $validated['other_subjects'] = Teacher::cleanOtherSubjects($request->input('other_subjects', []), $validated['subject_specialization'] ?? null);

      if ($request->hasFile('profile_photo')) {
        $profilePhoto = $request->file('profile_photo');
        $profilePhotoName = time() . '_profile_' . $profilePhoto->getClientOriginalName();
        $profilePhoto->storeAs('public/teachers/profile_photos', $profilePhotoName);
        $validated['profile_photo'] = 'teachers/profile_photos/' . $profilePhotoName;
      }

      if ($request->hasFile('photo')) {
        $photo = $request->file('photo');
        $photoName = time() . '_photo_' . $photo->getClientOriginalName();
        $photo->storeAs('public/teachers/photos', $photoName);
        $validated['photo'] = 'teachers/photos/' . $photoName;
      }

      if (!isset($validated['status'])) {
        $validated['status'] = 'active';
      }

      $teacher = Teacher::create($validated);

      if ($request->has('department_ids') && is_array($request->department_ids)) {
        $school_id = auth()->user()->school_id;

        $validDepartmentIds = Department::where('school_id', $school_id)
          ->whereIn('id', $request->department_ids)
          ->pluck('id')
          ->toArray();

        $departmentData = [];

        foreach ($validDepartmentIds as $deptId) {
          $departmentData[$deptId] = [
            'joined_at' => $request->input("department_details.{$deptId}.joined_at") ?? now(),
            'position' => $request->input("department_details.{$deptId}.position") ?? null,
            'is_active' => $request->input("department_details.{$deptId}.is_active") ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
          ];
        }

        $teacher->departments()->attach($departmentData);
      }

      return redirect()->back()
        ->with('success', 'Teacher ' . $teacher->first_name . ' ' . $teacher->last_name . ' has been added successfully!');
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to create teacher. ' . $e->getMessage())
        ->withInput();
    }
  }

  public function create(): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $departments = Department::where('school_id', auth()->user()->school_id)->get();

    return view('content.teachers._create_partial', compact('departments'));
  }

  public function getTeachers(Request $request): JsonResponse
  {
    $school_id = auth()->user()->school_id;

    $teachersFromTeachersTable = Teacher::where('school_id', $school_id)
      ->select('id', 'first_name', 'last_name')
      ->orderBy('last_name')
      ->orderBy('first_name')
      ->get()
      ->map(function ($teacher) {
        return [
          'id' => 'teacher_' . $teacher->id,
          'name' => $teacher->last_name . ', ' . $teacher->first_name . ' (Teacher)'
        ];
      });

    $teachersFromUsersTable = User::where('school_id', $school_id)
      ->where('role', 'teacher')
      ->select('id', 'name')
      ->orderBy('name')
      ->get()
      ->map(function ($user) {
        return [
          'id' => 'user_' . $user->id,
          'name' => $user->name . ' (User)'
        ];
      });

    $allTeachers = $teachersFromTeachersTable->concat((array)$teachersFromUsersTable)
      ->sortBy('name')
      ->values();

    return response()->json($allTeachers);
  }
}



