<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolSubjectSetting;
use App\Models\Subject;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
  /**
   * Display subjects index page
   */
  public function index(Request $request)
  {
    $schoolId = Auth::user()->school_id;
    $school = School::find($schoolId);

    // Get school's applicable education levels
    // Check both school_type and type fields (for compatibility)
    $schoolType = $school->school_type ?: $school->type ?: '';
    $schoolEducationLevels = Subject::getEducationLevelsForSchoolType($schoolType);

    // Fallback: if no levels found, show all levels
    if (empty($schoolEducationLevels)) {
      $schoolEducationLevels = ['nursery', 'primary', 'o_level', 'a_level'];
    }

    // Get filter parameters
    $educationLevel = $request->get('education_level');
    $category = $request->get('category');
    $type = $request->get('type');
    $search = $request->get('search');
    $showInactive = $request->boolean('show_inactive');

    // Build query
    $query = Subject::query()->where('school_id', $schoolId);

    if (!$showInactive) {
      $query->active();
    }

    if ($educationLevel) {
      $query->forEducationLevel($educationLevel);
    }

    if ($category) {
      $query->where('category', $category);
    }

    if ($type) {
      $query->where('type', $type);
    }

    if ($search) {
      $query->where(function ($q) use ($search) {
        $q->where('name', 'like', "%{$search}%")
          ->orWhere('code', 'like', "%{$search}%")
          ->orWhere('short_name', 'like', "%{$search}%");
      });
    }

    $subjects = $query->ordered()->get();

    // Group subjects by education level
    $groupedSubjects = $subjects->groupBy('education_level');

    // Get statistics
    $stats = [
      'total' => Subject::where('school_id', $schoolId)->count(),
      'active' => Subject::where('school_id', $schoolId)->active()->count(),
      'nursery' => Subject::where('school_id', $schoolId)->active()->forEducationLevel('nursery')->count(),
      'primary' => Subject::where('school_id', $schoolId)->active()->forEducationLevel('primary')->count(),
      'o_level' => Subject::where('school_id', $schoolId)->active()->forEducationLevel('o_level')->count(),
      'a_level' => Subject::where('school_id', $schoolId)->active()->forEducationLevel('a_level')->count(),
    ];

    // Education levels for dropdowns - only show what's applicable for this school
    $allEducationLevels = Subject::EDUCATION_LEVELS;
    $educationLevels = [];
    foreach ($schoolEducationLevels as $level) {
      if (isset($allEducationLevels[$level])) {
        $educationLevels[$level] = $allEducationLevels[$level];
      }
    }

    $categories = Subject::CATEGORIES;
    $types = Subject::TYPES;
    $classLevels = Subject::CLASS_LEVELS;

    // School info for import
    $schoolInfo = [
      'type' => $schoolType ?: 'unknown',
      'levels' => $schoolEducationLevels,
      'level_labels' => array_map(fn($l) => Subject::EDUCATION_LEVELS[$l] ?? $l, $schoolEducationLevels),
    ];

    $settings = SchoolSubjectSetting::forSchool($schoolId);

    return view('content.subjects.index', compact(
      'subjects',
      'groupedSubjects',
      'stats',
      'educationLevels',
      'categories',
      'types',
      'classLevels',
      'educationLevel',
      'category',
      'type',
      'search',
      'showInactive',
      'schoolInfo',
      'schoolEducationLevels',
      'settings'
    ));
  }

  /**
   * Store a new subject
   */
  public function store(Request $request): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    $validated = $request->validate([
      'name' => ['required', 'string', 'max:255'],
      'code' => [
        'nullable',
        'string',
        'max:10',
        Rule::unique('subjects')->where(function ($query) use ($schoolId, $request) {
          return $query->where('school_id', $schoolId)
            ->where('education_level', $request->education_level);
        })
      ],
      'short_name' => ['nullable', 'string', 'max:50'],
      'education_level' => ['required', Rule::in(array_keys(Subject::EDUCATION_LEVELS))],
      'category' => ['required', Rule::in(array_keys(Subject::CATEGORIES))],
      'type' => ['required', Rule::in(array_keys(Subject::TYPES))],
      'is_principal' => ['boolean'],
      'is_subsidiary' => ['boolean'],
      'papers_count' => ['integer', 'min:1', 'max:5'],
      'max_score' => ['numeric', 'min:0', 'max:1000'],
      'pass_score' => ['numeric', 'min:0'],
      'fee_per_term' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
      'applicable_levels' => ['nullable', 'array'],
      'applicable_levels.*' => ['integer', 'min:1', 'max:20'],
      'description' => ['nullable', 'string', 'max:1000'],
      'color' => ['nullable', 'string', 'max:7'],
      'icon' => ['nullable', 'string', 'max:50'],
    ]);

    try {
      // Set school_id
      $validated['school_id'] = $schoolId;

      // Set defaults
      $validated['short_name'] = $validated['short_name'] ?? $validated['name'];
      $validated['is_active'] = true;

      // Get max sort order
      $maxOrder = Subject::where('school_id', $schoolId)
        ->where('education_level', $validated['education_level'])
        ->max('sort_order') ?? 0;
      $validated['sort_order'] = $maxOrder + 1;

      // If applicable_levels not set, use default for education level
      if (empty($validated['applicable_levels'])) {
        $validated['applicable_levels'] = Subject::getLevelsForEducation($validated['education_level']);
      }

      $subject = Subject::create($validated);

      return response()->json([
        'success' => true,
        'message' => 'Subject created successfully',
        'subject' => $subject
      ]);

    } catch (Exception $e) {
      Log::error('Subject creation failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to create subject: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Get a single subject for editing
   */
  public function show(Subject $subject): JsonResponse
  {
    return response()->json([
      'success' => true,
      'subject' => $subject
    ]);
  }

  /**
   * Toggle subject active status
   */
  public function toggleStatus(Subject $subject): JsonResponse
  {
    try {
      $subject->update(['is_active' => !$subject->is_active]);

      return response()->json([
        'success' => true,
        'message' => $subject->is_active ? 'Subject activated' : 'Subject deactivated',
        'is_active' => $subject->is_active
      ]);

    } catch (Exception $e) {
      Log::error('Subject status toggle failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to update subject status'
      ], 500);
    }
  }

  /**
   * Update a subject
   */
  public function update(Request $request, Subject $subject): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    $validated = $request->validate([
      'name' => ['required', 'string', 'max:255'],
      'code' => [
        'nullable',
        'string',
        'max:10',
        Rule::unique('subjects')->where(function ($query) use ($schoolId, $request) {
          return $query->where('school_id', $schoolId)
            ->where('education_level', $request->education_level);
        })->ignore($subject->id)
      ],
      'short_name' => ['nullable', 'string', 'max:50'],
      'education_level' => ['required', Rule::in(array_keys(Subject::EDUCATION_LEVELS))],
      'category' => ['required', Rule::in(array_keys(Subject::CATEGORIES))],
      'type' => ['required', Rule::in(array_keys(Subject::TYPES))],
      'is_principal' => ['boolean'],
      'is_subsidiary' => ['boolean'],
      'papers_count' => ['integer', 'min:1', 'max:5'],
      'max_score' => ['numeric', 'min:0', 'max:1000'],
      'pass_score' => ['numeric', 'min:0'],
      'fee_per_term' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
      'applicable_levels' => ['nullable', 'array'],
      'applicable_levels.*' => ['integer', 'min:1', 'max:20'],
      'description' => ['nullable', 'string', 'max:1000'],
      'color' => ['nullable', 'string', 'max:7'],
      'icon' => ['nullable', 'string', 'max:50'],
    ]);

    try {
      $validated['short_name'] = $validated['short_name'] ?? $validated['name'];

      $subject->update($validated);

      return response()->json([
        'success' => true,
        'message' => 'Subject updated successfully',
        'subject' => $subject->fresh()
      ]);

    } catch (Exception $e) {
      Log::error('Subject update failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to update subject: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Delete a subject
   */
  public function destroy(Subject $subject): JsonResponse
  {
    try {
      // Check if subject has grading-scales
      if ($subject->grades()->exists()) {
        return response()->json([
          'success' => false,
          'message' => 'Cannot delete subject with existing grading-scales. Deactivate it instead.'
        ], 422);
      }

      $subject->delete();

      return response()->json([
        'success' => true,
        'message' => 'Subject deleted successfully'
      ]);

    } catch (Exception $e) {
      Log::error('Subject deletion failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to delete subject'
      ], 500);
    }
  }

  /**
   * Seed default subjects for the school (auto-detects school type)
   */
  public function seedDefaults(Request $request): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    try {
      $result = Subject::seedDefaultSubjectsForSchool($schoolId);

      if ($result['error']) {
        return response()->json([
          'success' => false,
          'message' => $result['error']
        ], 422);
      }

      $levelsText = implode(', ', $result['levels']);

      if ($result['count'] === 0) {
        return response()->json([
          'success' => true,
          'message' => "All default subjects for {$levelsText} already exist.",
          'count' => 0,
          'levels' => $result['levels']
        ]);
      }

      return response()->json([
        'success' => true,
        'message' => "Successfully imported {$result['count']} subjects for {$levelsText}",
        'count' => $result['count'],
        'levels' => $result['levels']
      ]);

    } catch (Exception $e) {
      Log::error('Subject seeding failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to import subjects: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Get school info for subjects context
   */
  public function getSchoolInfo(): JsonResponse
  {
    $school = School::find(Auth::user()->school_id);

    if (!$school) {
      return response()->json(['success' => false, 'message' => 'School not found'], 404);
    }

    // Check both school_type and type fields (for compatibility)
    $schoolType = $school->school_type ?: $school->type;
    $educationLevels = Subject::getEducationLevelsForSchoolType($schoolType);
    $levelLabels = array_map(fn($l) => Subject::EDUCATION_LEVELS[$l] ?? $l, $educationLevels);

    return response()->json([
      'success' => true,
      'school_type' => $schoolType,
      'education_levels' => $educationLevels,
      'level_labels' => $levelLabels,
      'levels_range' => $school->levels
    ]);
  }

  /**
   * Reorder subjects
   */
  public function reorder(Request $request): JsonResponse
  {
    $validated = $request->validate([
      'subjects' => ['required', 'array'],
      'subjects.*.id' => ['required', 'integer', 'exists:subjects,id'],
      'subjects.*.sort_order' => ['required', 'integer', 'min:0'],
    ]);

    try {
      foreach ($validated['subjects'] as $item) {
        Subject::where('id', $item['id'])
          ->where('school_id', Auth::user()->school_id)
          ->update(['sort_order' => $item['sort_order']]);
      }

      return response()->json([
        'success' => true,
        'message' => 'Subjects reordered successfully'
      ]);

    } catch (Exception $e) {
      Log::error('Subject reorder failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to reorder subjects'
      ], 500);
    }
  }

  /**
   * Get subjects for a specific class level (API endpoint)
   */
  public function forClass(Request $request): JsonResponse
  {
    $classLevel = $request->get('class_level');
    $schoolId = Auth::user()->school_id;

    $subjects = Subject::where('school_id', $schoolId)
      ->active()
      ->forClassLevel($classLevel)
      ->ordered()
      ->get();

    return response()->json([
      'success' => true,
      'subjects' => $subjects
    ]);
  }

  /**
   * Get subjects grouped by category for a class
   */
  public function forClassGrouped(Request $request): JsonResponse
  {
    $classLevel = $request->get('class_level');
    $schoolId = Auth::user()->school_id;

    $subjects = Subject::where('school_id', $schoolId)
      ->active()
      ->forClassLevel($classLevel)
      ->ordered()
      ->get()
      ->groupBy('category');

    return response()->json([
      'success' => true,
      'subjects' => $subjects
    ]);
  }
}
