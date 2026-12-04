<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\GradeBoundary;
use App\Models\GradingScale;
use App\Models\School;
use App\Models\Subject;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class GradingScaleController extends Controller
{
  /**
   * Display grading scales index page
   */
  public function index(Request $request)
  {
    $schoolId = Auth::user()->school_id;
    $school = School::find($schoolId);

    // Get school's applicable education levels
    // Check both school_type and type fields (for compatibility)
    $schoolType = $school->school_type ?: $school->type ?: '';
    $schoolEducationLevels = Subject::getEducationLevelsForSchoolType($schoolType);

    if (empty($schoolEducationLevels)) {
      $schoolEducationLevels = ['nursery', 'primary', 'o_level', 'a_level'];
    }

    // Get grading scales with boundaries
    $gradingScales = GradingScale::with('boundaries')
      ->where('school_id', $schoolId)
      ->orderBy('education_level')
      ->orderBy('is_default', 'desc')
      ->orderBy('name')
      ->get();

    // Group by education level
    $groupedScales = $gradingScales->groupBy('education_level');

    // Stats
    $stats = [
      'total' => $gradingScales->count(),
      'active' => $gradingScales->where('is_active', true)->count(),
    ];

    // Education levels for UI
    $educationLevelLabels = Subject::EDUCATION_LEVELS;
    $scaleTypes = GradingScale::TYPES;

    // School info
    $schoolInfo = [
      'type' => $schoolType ?: 'unknown',
      'levels' => $schoolEducationLevels,
      'level_labels' => array_map(fn($l) => Subject::EDUCATION_LEVELS[$l] ?? $l, $schoolEducationLevels),
    ];

    return view('content.grading-scales.index', compact(
      'gradingScales',
      'groupedScales',
      'stats',
      'educationLevelLabels',
      'scaleTypes',
      'schoolInfo',
      'schoolEducationLevels'
    ));
  }

  /**
   * Get a single grading scale with boundaries
   */
  public function show(GradingScale $gradingScale): JsonResponse
  {
    $gradingScale->load('boundaries');

    return response()->json([
      'success' => true,
      'scale' => $gradingScale
    ]);
  }

  /**
   * Store a new grading scale
   */
  public function store(Request $request): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    $validated = $request->validate([
      'name' => ['required', 'string', 'max:255'],
      'code' => [
        'required',
        'string',
        'max:20',
        Rule::unique('grading_scales')->where(fn($query) => $query->where('school_id', $schoolId))
      ],
      'education_level' => ['required', Rule::in(['nursery', 'primary', 'o_level', 'a_level', 'all'])],
      'type' => ['required', Rule::in(array_keys(GradingScale::TYPES))],
      'description' => ['nullable', 'string', 'max:500'],
      'is_default' => ['boolean'],
      'boundaries' => ['required', 'array', 'min:1'],
      'boundaries.*.grade' => ['required', 'string', 'max:10'],
      'boundaries.*.grade_label' => ['nullable', 'string', 'max:50'],
      'boundaries.*.min_score' => ['required', 'numeric', 'min:0', 'max:100'],
      'boundaries.*.max_score' => ['required', 'numeric', 'min:0', 'max:100'],
      'boundaries.*.points' => ['nullable', 'integer'],
      'boundaries.*.competency_descriptor' => ['nullable', 'string', 'max:255'],
      'boundaries.*.color' => ['nullable', 'string', 'max:7'],
    ]);

    try {
      DB::beginTransaction();

      $scale = GradingScale::create([
        'school_id' => $schoolId,
        'name' => $validated['name'],
        'code' => $validated['code'],
        'education_level' => $validated['education_level'],
        'type' => $validated['type'],
        'description' => $validated['description'] ?? null,
        'is_default' => $validated['is_default'] ?? false,
        'is_active' => true,
      ]);

      // Create boundaries
      foreach ($validated['boundaries'] as $index => $boundary) {
        GradeBoundary::create([
          'grading_scale_id' => $scale->id,
          'grade' => $boundary['grade'],
          'grade_label' => $boundary['grade_label'] ?? null,
          'min_score' => $boundary['min_score'],
          'max_score' => $boundary['max_score'],
          'points' => $boundary['points'] ?? null,
          'competency_descriptor' => $boundary['competency_descriptor'] ?? null,
          'color' => $boundary['color'] ?? '#6b7280',
          'sort_order' => $index,
        ]);
      }

      DB::commit();

      return response()->json([
        'success' => true,
        'message' => 'Grading scale created successfully',
        'scale' => $scale->load('boundaries')
      ]);

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Grading scale creation failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to create grading scale: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Set a scale as the default for its education level
   */
  public function setDefault(GradingScale $gradingScale): JsonResponse
  {
    try {
      $gradingScale->update(['is_default' => true]);

      return response()->json([
        'success' => true,
        'message' => "{$gradingScale->name} is now the default for " . Subject::EDUCATION_LEVELS[$gradingScale->education_level]
      ]);

    } catch (Exception $e) {
      Log::error('Set default grading scale failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to set default'
      ], 500);
    }
  }

  /**
   * Update a grading scale
   */
  public function update(Request $request, GradingScale $gradingScale): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    $validated = $request->validate([
      'name' => ['required', 'string', 'max:255'],
      'code' => [
        'required',
        'string',
        'max:20',
        Rule::unique('grading_scales')
          ->where(fn($query) => $query->where('school_id', $schoolId))
          ->ignore($gradingScale->id)
      ],
      'education_level' => ['required', Rule::in(['nursery', 'primary', 'o_level', 'a_level', 'all'])],
      'type' => ['required', Rule::in(array_keys(GradingScale::TYPES))],
      'description' => ['nullable', 'string', 'max:500'],
      'is_default' => ['boolean'],
      'boundaries' => ['required', 'array', 'min:1'],
      'boundaries.*.id' => ['nullable', 'integer'],
      'boundaries.*.grade' => ['required', 'string', 'max:10'],
      'boundaries.*.grade_label' => ['nullable', 'string', 'max:50'],
      'boundaries.*.min_score' => ['required', 'numeric', 'min:0', 'max:100'],
      'boundaries.*.max_score' => ['required', 'numeric', 'min:0', 'max:100'],
      'boundaries.*.points' => ['nullable', 'integer'],
      'boundaries.*.competency_descriptor' => ['nullable', 'string', 'max:255'],
      'boundaries.*.color' => ['nullable', 'string', 'max:7'],
    ]);

    try {
      DB::beginTransaction();

      $gradingScale->update([
        'name' => $validated['name'],
        'code' => $validated['code'],
        'education_level' => $validated['education_level'],
        'type' => $validated['type'],
        'description' => $validated['description'] ?? null,
        'is_default' => $validated['is_default'] ?? false,
      ]);

      // Delete existing boundaries and recreate
      $gradingScale->boundaries()->delete();

      foreach ($validated['boundaries'] as $index => $boundary) {
        GradeBoundary::create([
          'grading_scale_id' => $gradingScale->id,
          'grade' => $boundary['grade'],
          'grade_label' => $boundary['grade_label'] ?? null,
          'min_score' => $boundary['min_score'],
          'max_score' => $boundary['max_score'],
          'points' => $boundary['points'] ?? null,
          'competency_descriptor' => $boundary['competency_descriptor'] ?? null,
          'color' => $boundary['color'] ?? '#6b7280',
          'sort_order' => $index,
        ]);
      }

      DB::commit();

      return response()->json([
        'success' => true,
        'message' => 'Grading scale updated successfully',
        'scale' => $gradingScale->fresh()->load('boundaries')
      ]);

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Grading scale update failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to update grading scale: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Toggle active status
   */
  public function toggleStatus(GradingScale $gradingScale): JsonResponse
  {
    try {
      $gradingScale->update(['is_active' => !$gradingScale->is_active]);

      return response()->json([
        'success' => true,
        'message' => $gradingScale->is_active ? 'Grading scale activated' : 'Grading scale deactivated',
        'is_active' => $gradingScale->is_active
      ]);

    } catch (Exception $e) {
      Log::error('Toggle grading scale status failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to update status'
      ], 500);
    }
  }

  /**
   * Delete a grading scale
   */
  public function destroy(GradingScale $gradingScale): JsonResponse
  {
    try {
      // TODO: Check if scale is in use by any grading-scales

      $gradingScale->delete();

      return response()->json([
        'success' => true,
        'message' => 'Grading scale deleted successfully'
      ]);

    } catch (Exception $e) {
      Log::error('Grading scale deletion failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to delete grading scale'
      ], 500);
    }
  }

  /**
   * Seed default grading scales for the school
   */
  public function seedDefaults(): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    try {
      $result = GradingScale::seedDefaultScalesForSchool($schoolId);

      if ($result['error']) {
        return response()->json([
          'success' => false,
          'message' => $result['error']
        ], 422);
      }

      $levelsText = implode(', ', $result['levels'] ?? []);

      if ($result['count'] === 0) {
        return response()->json([
          'success' => true,
          'message' => "All default grading scales for {$levelsText} already exist.",
          'count' => 0
        ]);
      }

      return response()->json([
        'success' => true,
        'message' => "Successfully imported {$result['count']} grading scales for {$levelsText}",
        'count' => $result['count'],
        'scales' => $result['scales']
      ]);

    } catch (Exception $e) {
      Log::error('Grading scale seeding failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to import grading scales: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Calculate grade for a score (API endpoint)
   */
  public function calculateGrade(Request $request): JsonResponse
  {
    $validated = $request->validate([
      'score' => ['required', 'numeric', 'min:0', 'max:100'],
      'grading_scale_id' => ['required', 'integer', 'exists:grading_scales,id'],
    ]);

    $scale = GradingScale::find($validated['grading_scale_id']);
    $result = $scale->calculateGrade($validated['score']);

    return response()->json([
      'success' => true,
      'score' => $validated['score'],
      'result' => $result
    ]);
  }

  /**
   * Get grading scales for a specific education level (API)
   */
  public function forEducationLevel(Request $request): JsonResponse
  {
    $level = $request->get('education_level');
    $schoolId = Auth::user()->school_id;

    $scales = GradingScale::with('boundaries')
      ->where('school_id', $schoolId)
      ->where('is_active', true)
      ->forEducationLevel($level)
      ->orderBy('is_default', 'desc')
      ->get();

    return response()->json([
      'success' => true,
      'scales' => $scales
    ]);
  }
}
