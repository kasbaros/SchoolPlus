<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Term;
use App\Services\fees\FeesStructureSyncService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class FeesStructureSyncController extends Controller
{
  protected FeesStructureSyncService $syncService;

  public function __construct(FeesStructureSyncService $syncService)
  {
    $this->syncService = $syncService;
  }

  /**
   * Display the fees structure sync dashboard
   */
  public function index(Request $request): View
  {
    $schoolId = auth()->user()->school_id;

    // Get current term or selected term
    $termId = $request->input('term_id');
    $currentTerm = $termId
      ? Term::where('school_id', $schoolId)->find($termId)
      : Term::where('school_id', $schoolId)->where('is_current', 1)->first();

    $terms = Term::where('school_id', $schoolId)
      ->orderBy('start_date', 'desc')
      ->get();

    $discrepancies = [];
    $summary = [
      'total_affected' => 0,
      'total_difference' => 0,
      'groups_with_discrepancies' => 0,
    ];

    if ($currentTerm) {
      $result = $this->syncService->findDiscrepancies($schoolId, $currentTerm->id);
      $discrepancies = $result['discrepancies'] ?? [];
      $summary = $result['summary'] ?? $summary;
    }

    return view('content.fees.structure-sync', [
      'terms' => $terms,
      'currentTerm' => $currentTerm,
      'discrepancies' => $discrepancies,
      'summary' => $summary,
    ]);
  }

  /**
   * Preview sync for selected students/groups
   */
  public function preview(Request $request): JsonResponse
  {
    $request->validate([
      'term_id' => 'required|exists:terms,id',
      'student_ids' => 'required|array',
      'student_ids.*' => 'exists:students,id',
    ]);

    $schoolId = auth()->user()->school_id;
    $termId = $request->input('term_id');

    // Verify term belongs to school
    $term = Term::where('school_id', $schoolId)->find($termId);
    if (!$term) {
      return response()->json(['error' => 'Invalid term'], 403);
    }

    $preview = [];
    $totalIncrease = 0;
    $totalDecrease = 0;

    foreach ($request->input('student_ids') as $studentId) {
      $student = Student::where('school_id', $schoolId)->find($studentId);
      if (!$student) {
        continue;
      }

      $discrepancy = $this->syncService->getStudentDiscrepancy($studentId, $termId);

      if ($discrepancy && abs($discrepancy['difference']) > 1) {
        $preview[] = [
          'student_id' => $studentId,
          'student_code' => $student->student_code,
          'name' => $student->first_name . ' ' . $student->surname,
          'class' => $student->class->name ?? 'N/A',
          'current_charged' => $discrepancy['total_charged'],
          'expected' => $discrepancy['expected_amount'],
          'adjustment' => $discrepancy['difference'],
          'type' => $discrepancy['difference'] >= 0 ? 'increase' : 'decrease',
        ];

        if ($discrepancy['difference'] >= 0) {
          $totalIncrease += $discrepancy['difference'];
        } else {
          $totalDecrease += abs($discrepancy['difference']);
        }
      }
    }

    return response()->json([
      'preview' => $preview,
      'summary' => [
        'count' => count($preview),
        'total_increase' => $totalIncrease,
        'total_decrease' => $totalDecrease,
        'net_change' => $totalIncrease - $totalDecrease,
      ],
    ]);
  }

  /**
   * Apply sync for selected students
   */
  public function sync(Request $request): RedirectResponse
  {
    $request->validate([
      'term_id' => 'required|exists:terms,id',
      'student_ids' => 'required|array',
      'student_ids.*' => 'exists:students,id',
      'reason' => 'nullable|string|max:255',
    ]);

    $schoolId = auth()->user()->school_id;
    $userId = auth()->id();
    $termId = $request->input('term_id');

    // Verify term belongs to school
    $term = Term::where('school_id', $schoolId)->find($termId);
    if (!$term) {
      return redirect()->back()->with('error', 'Invalid term selected.');
    }

    // Verify students belong to school
    $validStudentIds = Student::where('school_id', $schoolId)
      ->whereIn('id', $request->input('student_ids'))
      ->pluck('id')
      ->toArray();

    if (empty($validStudentIds)) {
      return redirect()->back()->with('error', 'No valid students selected.');
    }

    try {
      $result = $this->syncService->syncMultipleStudents(
        $validStudentIds,
        $termId,
        $userId,
        $request->input('reason')
      );

      $message = sprintf(
        'Fees structure sync completed: %d adjusted, %d skipped, %d failed. Net adjustment: %s UGX',
        $result['success_count'],
        $result['skipped_count'],
        $result['failed_count'],
        number_format($result['total_adjustment'])
      );

      if ($result['failed_count'] > 0) {
        return redirect()->back()
          ->with('warning', $message)
          ->with('sync_details', $result['details']);
      }

      return redirect()->back()->with('success', $message);

    } catch (Exception $e) {
      Log::error('Fees structure sync failed', [
        'error' => $e->getMessage(),
        'term_id' => $termId,
        'user_id' => $userId,
      ]);

      return redirect()->back()->with('error', 'Sync failed: ' . $e->getMessage());
    }
  }

  /**
   * Sync all students in a group (class + section + student_type)
   */
  public function syncGroup(Request $request): RedirectResponse
  {
    $request->validate([
      'term_id' => 'required|exists:terms,id',
      'class_id' => 'required|exists:classes,id',
      'section' => 'required|string',
      'student_type' => 'required|string',
      'reason' => 'nullable|string|max:255',
    ]);

    $schoolId = auth()->user()->school_id;
    $userId = auth()->id();
    $termId = $request->input('term_id');

    // Get all students in this group
    $students = Student::where('school_id', $schoolId)
      ->where('class_id', $request->input('class_id'))
      ->where('deactivated', 0)
      ->where('alumni', 0)
      ->get()
      ->filter(function ($student) use ($request) {
        $section = strtolower($student->section ?? 'day');
        $studentType = $student->student_type ?? 'Default';
        return $section === $request->input('section')
          && $studentType === $request->input('student_type');
      });

    if ($students->isEmpty()) {
      return redirect()->back()->with('error', 'No students found in this group.');
    }

    $studentIds = $students->pluck('id')->toArray();

    try {
      $result = $this->syncService->syncMultipleStudents(
        $studentIds,
        $termId,
        $userId,
        $request->input('reason')
      );

      $message = sprintf(
        'Group sync completed: %d adjusted, %d skipped, %d failed.',
        $result['success_count'],
        $result['skipped_count'],
        $result['failed_count']
      );

      return redirect()->back()->with('success', $message);

    } catch (Exception $e) {
      Log::error('Group fees structure sync failed', [
        'error' => $e->getMessage(),
        'class_id' => $request->input('class_id'),
        'term_id' => $termId,
      ]);

      return redirect()->back()->with('error', 'Sync failed: ' . $e->getMessage());
    }
  }

  /**
   * Sync a single student
   */
  public function syncStudent(Request $request, int $studentId): RedirectResponse
  {
    $schoolId = auth()->user()->school_id;
    $userId = auth()->id();

    $student = Student::where('school_id', $schoolId)->find($studentId);
    if (!$student) {
      return redirect()->back()->with('error', 'Student not found.');
    }

    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', 1)
      ->first();

    if (!$currentTerm) {
      return redirect()->back()->with('error', 'No active term found.');
    }

    $discrepancy = $this->syncService->getStudentDiscrepancy($studentId, $currentTerm->id);

    if (!$discrepancy || abs($discrepancy['difference']) < 1) {
      return redirect()->back()->with('info', 'Student fees are already in sync with the structure.');
    }

    $result = $this->syncService->applyAdjustment(
      $studentId,
      $currentTerm->id,
      $discrepancy['difference'],
      $userId,
      $request->input('reason', 'Manual sync from statement page')
    );

    if ($result['success']) {
      $adjType = $discrepancy['difference'] >= 0 ? 'increased' : 'decreased';
      return redirect()->back()->with('success',
        "Fees {$adjType} by " . number_format(abs($discrepancy['difference'])) . " UGX. New balance: " . number_format($result['new_balance']) . " UGX"
      );
    }

    return redirect()->back()->with('error', 'Failed to sync: ' . ($result['message'] ?? 'Unknown error'));
  }

  /**
   * API endpoint to check for discrepancies (for auto-detection)
   */
  public function checkDiscrepancies(Request $request): JsonResponse
  {
    $schoolId = auth()->user()->school_id;

    $termId = $request->input('term_id');
    if (!$termId) {
      $currentTerm = Term::where('school_id', $schoolId)
        ->where('is_current', 1)
        ->first();
      $termId = $currentTerm?->id;
    }

    if (!$termId) {
      return response()->json(['has_discrepancies' => false, 'count' => 0]);
    }

    $count = $this->syncService->getAffectedCount($schoolId, $termId);

    return response()->json([
      'has_discrepancies' => $count > 0,
      'count' => $count,
      'term_id' => $termId,
    ]);
  }

  /**
   * Sync all discrepancies for a term
   */
  public function syncAll(Request $request): RedirectResponse
  {
    $request->validate([
      'term_id' => 'required|exists:terms,id',
      'reason' => 'nullable|string|max:255',
    ]);

    $schoolId = auth()->user()->school_id;
    $userId = auth()->id();
    $termId = $request->input('term_id');

    // Verify term belongs to school
    $term = Term::where('school_id', $schoolId)->find($termId);
    if (!$term) {
      return redirect()->back()->with('error', 'Invalid term selected.');
    }

    // Get all discrepancies
    $result = $this->syncService->findDiscrepancies($schoolId, $termId);

    if (empty($result['discrepancies'])) {
      return redirect()->back()->with('info', 'No discrepancies found. All students are in sync.');
    }

    // Collect all affected student IDs
    $allStudentIds = [];
    foreach ($result['discrepancies'] as $group) {
      foreach ($group['students'] as $student) {
        $allStudentIds[] = $student['id'];
      }
    }

    if (empty($allStudentIds)) {
      return redirect()->back()->with('info', 'No students need adjustment.');
    }

    try {
      $syncResult = $this->syncService->syncMultipleStudents(
        $allStudentIds,
        $termId,
        $userId,
        $request->input('reason', 'Bulk sync all discrepancies')
      );

      $message = sprintf(
        'Bulk sync completed: %d students adjusted, %d skipped, %d failed. Total adjustment: %s UGX',
        $syncResult['success_count'],
        $syncResult['skipped_count'],
        $syncResult['failed_count'],
        number_format($syncResult['total_adjustment'])
      );

      return redirect()->back()->with('success', $message);

    } catch (Exception $e) {
      Log::error('Bulk fees structure sync failed', [
        'error' => $e->getMessage(),
        'term_id' => $termId,
        'user_id' => $userId,
      ]);

      return redirect()->back()->with('error', 'Bulk sync failed: ' . $e->getMessage());
    }
  }
}
