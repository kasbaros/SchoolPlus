<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Exam;
use App\Models\GradingScale;
use App\Models\Result;
use App\Models\ResultSummary;
use App\Models\Student;
use App\Models\Subject;
use App\Services\exams\ResultsBoard;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ResultController extends Controller
{
  /**
   * The results hub: for the chosen term and exam, how far marks entry has
   * got in every class and subject, and what is left to do.
   */
  public function index(Request $request, ResultsBoard $boards)
  {
    $schoolId = (int) Auth::user()->school_id;
    $terms = $boards->terms($schoolId);

    // An old link may carry only exam_id: take the term from that exam.
    $legacy = $request->filled('exam_id')
      ? Exam::where('school_id', $schoolId)->find((int) $request->get('exam_id'))
      : null;
    $term = $terms->firstWhere('id', (int) ($request->get('term') ?: $legacy?->term_id))
      ?? $terms->firstWhere('is_current', true)
      ?? $terms->first();

    $exams = $term ? $boards->exams($schoolId, $term->id) : collect();
    foreach ($exams as $e) {
      $e->updateStatusFromDates();
    }
    $exam = $exams->firstWhere('id', (int) ($request->get('exam') ?: $legacy?->id)) ?? $exams->last();

    $board = $exam ? $boards->board($exam) : null;
    $todo = $board ? $boards->todo($board) : [];
    $focusClass = (int) $request->get('class_id');

    // How far each exam in the term has got, for the exam picker.
    $progress = [];
    foreach ($exams as $e) {
      $b = $exam && $e->id === $exam->id ? $board : $boards->board($e);
      $progress[$e->id] = $b['expected'] ? (int) floor($b['entered'] / $b['expected'] * 100) : 0;
    }

    $windows = [];
    $entry = app(\App\Services\exams\MarkEntryWindow::class);
    foreach ($exams as $e) {
      $windows[$e->id] = $entry->state($e);
    }

    return view('content.results.index', compact('terms', 'term', 'exams', 'exam', 'board', 'todo', 'focusClass', 'progress', 'windows'));
  }

  /**
   * Get entry status for all subjects in a class/exam
   */
  public function getEntryStatus(int $examId, int $classId): array
  {
    $exam = Exam::with('subjects')->find($examId);
    if (!$exam) {
      return [];
    }

    $status = [];
    [, $map] = Result::roster($examId, $classId);

    foreach ($exam->subjects as $subject) {
      // Progress counts only students who take the subject this year.
      $totalStudents = Result::enrolledCount($map, $subject->id);
      $enteredCount = Result::forExam($examId)
        ->forClass($classId)
        ->forSubject($subject->id)
        ->withScores()
        ->pluck('student_id')
        ->filter(fn($id) => \App\Services\subjects\EnrolmentService::takes($map, (int) $id, $subject->id))
        ->count();

      $status[$subject->id] = [
        'subject_id' => $subject->id,
        'subject_name' => $subject->name,
        'subject_code' => $subject->code,
        'total_students' => $totalStudents,
        'entered' => $enteredCount,
        'pending' => max(0, $totalStudents - $enteredCount),
        'percentage' => $totalStudents > 0 ? round(($enteredCount / $totalStudents) * 100) : 0,
        'is_complete' => $enteredCount >= $totalStudents,
      ];
    }

    return $status;
  }

  /**
   * Get results entry page for specific exam/class/subject
   */
  /** Why marks can't be saved for an exam right now, or null. */
  private function entryProblem($examId): ?string
  {
    $exam = Exam::with('term')->find((int) $examId);
    return $exam ? app(\App\Services\exams\MarkEntryWindow::class)->problem($exam) : null;
  }

  /**
   * Why the signed-in person may not enter this subject's marks (the school's
   * "only the subject teacher" rule, see SubjectTeachers), or null.
   */
  private function teacherProblem($examId, $classId, $subjectId): ?string
  {
    $exam = Exam::with('term')->find((int) $examId);
    return $exam ? app(\App\Services\exams\SubjectTeachers::class)->marksProblem(Auth::user(), $exam, (int) $classId, (int) $subjectId) : null;
  }

  /** The exam and class for whole-class bulk entry, checked to belong together. */
  private function bulkTarget(Request $request): array
  {
    $exam = Exam::with('subjects', 'classes', 'term')->findOrFail((int) $request->input('exam_id'));
    $class = Classes::findOrFail((int) $request->input('class_id'));
    abort_unless($exam->classes->contains('id', $class->id), 404);
    return [$exam, $class];
  }

  /** Excel sheet with every learner and subject in the class, for bulk entry. */
  public function bulkTemplate(Request $request, \App\Services\exams\BulkMarks $bulk)
  {
    [$exam, $class] = $this->bulkTarget($request);
    $book = $bulk->template($exam, $class);
    $name = \Illuminate\Support\Str::slug($exam->name . ' ' . $class->name) . '-marks.xlsx';
    return response()->streamDownload(function () use ($book) {
      (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
    }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
  }

  /** Check a filled bulk sheet (save=0) or save it (save=1). */
  public function bulkImport(Request $request, \App\Services\exams\BulkMarks $bulk): JsonResponse
  {
    $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']]);
    [$exam, $class] = $this->bulkTarget($request);
    try {
      $found = $bulk->read($exam, $class, $request->file('file')->getRealPath());
    } catch (\Throwable $e) {
      return response()->json(['success' => false, 'message' => 'That file could not be read. Use the downloaded sheet, saved as Excel.'], 422);
    }
    if (isset($found['error'])) {
      return response()->json(['success' => false, 'message' => $found['error']], 422);
    }
    if ($problem = app(\App\Services\exams\MarkEntryWindow::class)->problem($exam)) {
      return response()->json(['success' => false, 'message' => $problem], 423);
    }
    // Subjects this person may not enter are left out, and said so.
    $blocked = 0;
    $blockedNames = [];
    foreach (array_keys($found['marks']) as $sid) {
      if ($problem = $this->teacherProblem($exam->id, $class->id, $sid)) {
        unset($found['marks'][$sid]);
        $found['problems'][] = 'Not saved: ' . $problem;
        $blockedNames[] = Subject::whereKey($sid)->value('name');
        $blocked++;
      }
    }
    if ($blocked && isset($found['subjects'])) {
      $found['subjects'] = array_values(array_filter($found['subjects'], fn($s) => !in_array($s['name'], $blockedNames, true)));
    }
    if ($blocked && !$found['marks']) {
      return response()->json(['success' => false, 'message' => implode(' ', array_map(fn($p) => substr($p, 11), array_slice($found['problems'], -$blocked)))], 403);
    }
    if (!$request->boolean('save')) {
      unset($found['marks']);
      return response()->json(['success' => true] + $found);
    }
    $out = $bulk->save($exam, $class, $found['marks'], (int) Auth::user()->school_id);
    return response()->json([
      'success' => true,
      'saved' => $out['saved'],
      'problems' => array_merge($found['problems'], $out['errors']),
    ]);
  }

  public function marksEntry(Request $request)
  {
    $schoolId = Auth::user()->school_id;

    $examId = $request->get('exam_id');
    $classId = $request->get('class_id');
    $subjectId = $request->get('subject_id');

    if (!$examId || !$classId || !$subjectId) {
      return redirect()->route('results.index')
        ->with('error', 'Please select exam, class and subject');
    }

    $exam = Exam::with(['gradingScale', 'term'])->findOrFail($examId);
    $class = Classes::findOrFail($classId);
    $subject = Subject::findOrFail($subjectId);

    if ($problem = $this->teacherProblem($examId, $classId, $subjectId)) {
      return redirect()->route('results.index')->with('error', $problem);
    }

    // Get students with existing results
    $marksData = Result::getMarksEntryData($examId, $classId, $subjectId);

    // Get statistics
    $stats = Result::getSubjectStats($examId, $classId, $subjectId);

    // Get grade distribution
    $gradeDistribution = Result::getGradeDistribution($examId, $classId, $subjectId);

    // Get grading scale for reference
    $gradingScale = $exam->gradingScale ??
      GradingScale::getDefaultForLevel($schoolId, $exam->education_level);

    // A-level subjects with two or more papers are marked per paper (UNEB rules).
    $paperCount = Result::paperMode((int) $examId, (int) $subjectId);

    // The class's other subjects in this exam, with how far each has got, for the switcher.
    $siblings = collect($this->getEntryStatus((int) $examId, (int) $classId))
      ->filter(fn($r) => $r['total_students'] > 0)->values();

    // The term's other exams this class sits in this subject (A1, A2 … end of term).
    $termExams = $exam->term_id
      ? Exam::where('term_id', $exam->term_id)->where('is_active', true)
        ->whereHas('classes', fn($q) => $q->where('classes.id', $classId))
        ->whereHas('subjects', fn($q) => $q->where('subjects.id', $subjectId))
        ->orderBy('start_date')->orderBy('id')->get()
      : collect([$exam]);

    $window = app(\App\Services\exams\MarkEntryWindow::class)->state($exam);

    return view('content.results.results-entry', compact(
      'window',
      'paperCount',
      'siblings',
      'termExams',
      'exam',
      'class',
      'subject',
      'marksData',
      'stats',
      'gradeDistribution',
      'gradingScale'
    ));
  }

  /**
   * Save results (AJAX)
   */
  public function saveMarks(Request $request): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    $validated = $request->validate([
      'exam_id' => ['required', 'exists:exams,id'],
      'class_id' => ['required', 'exists:classes,id'],
      'subject_id' => ['required', 'exists:subjects,id'],
      'results' => ['required', 'array'],
      'results.*.student_id' => ['required', 'exists:students,id'],
      'results.*.score' => ['nullable', 'numeric', 'min:0', 'max:100'],
      'results.*.papers' => ['nullable', 'array', 'max:6'],
      'results.*.papers.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
      'results.*.remarks' => ['nullable', 'string', 'max:500'],
    ]);

    if ($problem = $this->entryProblem($validated['exam_id'])) {
      return response()->json(['success' => false, 'message' => $problem], 423);
    }
    if ($problem = $this->teacherProblem($validated['exam_id'], $validated['class_id'], $validated['subject_id'])) {
      return response()->json(['success' => false, 'message' => $problem], 403);
    }

    try {
      $result = Result::bulkSave(
        $validated['exam_id'],
        $validated['class_id'],
        $validated['subject_id'],
        $validated['results'],
        $schoolId
      );

      if ($result['success']) {
        // Recalculate summaries for affected students
        foreach ($validated['results'] as $mark) {
          ResultSummary::calculateForStudent(
            $validated['exam_id'],
            $mark['student_id'],
            $schoolId
          );
        }

        // Recalculate class rankings
        ResultSummary::calculateClassRankings(
          $validated['exam_id'],
          $validated['class_id']
        );

        $skipped = $result['errors'] ?? [];
        return response()->json([
          'success' => true,
          'message' => "Saved {$result['saved']} results successfully" . ($skipped ? '. ' . implode(' ', $skipped) : ''),
          'skipped' => $skipped,
          'stats' => Result::getSubjectStats(
            $validated['exam_id'],
            $validated['class_id'],
            $validated['subject_id']
          ),
          'gradeDistribution' => Result::getGradeDistribution(
            $validated['exam_id'],
            $validated['class_id'],
            $validated['subject_id']
          ),
        ]);
      }

      return response()->json([
        'success' => false,
        'message' => 'Failed to save results',
        'errors' => $result['errors'],
      ], 500);

    } catch (Exception $e) {
      Log::error('Save results failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Save single mark (for inline editing)
   */
  public function saveSingleMark(Request $request): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    $validated = $request->validate([
      'exam_id' => ['required', 'exists:exams,id'],
      'class_id' => ['required', 'exists:classes,id'],
      'subject_id' => ['required', 'exists:subjects,id'],
      'student_id' => ['required', 'exists:students,id'],
      'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
    ]);

    if ($problem = $this->entryProblem($validated['exam_id'])) {
      return response()->json(['success' => false, 'message' => $problem], 423);
    }
    if ($problem = $this->teacherProblem($validated['exam_id'], $validated['class_id'], $validated['subject_id'])) {
      return response()->json(['success' => false, 'message' => $problem], 403);
    }

    // Subjects marked per paper are saved through the marks grid, never as one score.
    if (Result::paperMode((int) $validated['exam_id'], (int) $validated['subject_id'])) {
      return response()->json([
        'success' => false,
        'message' => 'This subject is marked per paper. Enter each paper in the marks grid.',
      ], 422);
    }

    try {
      if ($validated['score'] === null || $validated['score'] === '') {
        // Delete existing result
        Result::where('exam_id', $validated['exam_id'])
          ->where('student_id', $validated['student_id'])
          ->where('subject_id', $validated['subject_id'])
          ->delete();

        return response()->json([
          'success' => true,
          'message' => 'Mark cleared',
          'result' => null,
        ]);
      }

      // Update or create
      $result = Result::updateOrCreate(
        [
          'exam_id' => $validated['exam_id'],
          'student_id' => $validated['student_id'],
          'subject_id' => $validated['subject_id'],
        ],
        [
          'school_id' => $schoolId,
          'class_id' => $validated['class_id'],
          'score' => $validated['score'],
          'status' => 'draft',
        ]
      );

      // Recalculate rankings
      Result::calculateSubjectRankings(
        $validated['exam_id'],
        $validated['class_id'],
        $validated['subject_id']
      );

      // Refresh result to get updated data
      $result->refresh();

      // Update student summary
      ResultSummary::calculateForStudent(
        $validated['exam_id'],
        $validated['student_id'],
        $schoolId
      );

      return response()->json([
        'success' => true,
        'message' => 'Mark saved',
        'result' => [
          'score' => $result->score,
          'grade' => $result->grade,
          'grade_label' => $result->grade_label,
          'points' => $result->points,
          'color' => $result->color,
          'rank' => $result->subject_rank,
          'total_students' => $result->subject_total_students,
        ],
      ]);

    } catch (Exception $e) {
      Log::error('Save single mark failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to save mark',
      ], 500);
    }
  }

  /**
   * API: Get entry status
   */
  public function apiGetEntryStatus(Request $request): JsonResponse
  {
    $examId = $request->get('exam_id');
    $classId = $request->get('class_id');

    if (!$examId || !$classId) {
      return response()->json(['success' => false, 'message' => 'Missing parameters'], 400);
    }

    $status = $this->getEntryStatus($examId, $classId);

    return response()->json([
      'success' => true,
      'status' => array_values($status),
    ]);
  }

  /**
   * API: Get results data for a subject
   */
  public function apiGetMarksData(Request $request): JsonResponse
  {
    $examId = $request->get('exam_id');
    $classId = $request->get('class_id');
    $subjectId = $request->get('subject_id');

    if (!$examId || !$classId || !$subjectId) {
      return response()->json(['success' => false, 'message' => 'Missing parameters'], 400);
    }

    $marksData = Result::getMarksEntryData($examId, $classId, $subjectId);
    $stats = Result::getSubjectStats($examId, $classId, $subjectId);
    $gradeDistribution = Result::getGradeDistribution($examId, $classId, $subjectId);

    return response()->json([
      'success' => true,
      'results' => $marksData,
      'stats' => $stats,
      'gradeDistribution' => $gradeDistribution,
    ]);
  }

  /**
   * View class results summary (master sheet)
   */
  public function classSummary(Request $request)
  {
    $examId = $request->get('exam_id');
    $classId = $request->get('class_id');

    if (!$examId || !$classId) {
      return redirect()->route('results.index')
        ->with('error', 'Please select exam and class');
    }

    $masterSheet = ResultSummary::getClassMasterSheet($examId, $classId);

    return view('content.results.class-summary', [
      'students' => $masterSheet['students'],
      'subjects' => $masterSheet['subjects'],
      'exam' => $masterSheet['exam'],
      'class' => Classes::find($classId),
    ]);
  }

  /**
   * Recalculate all results for a class/exam
   */
  public function recalculate(Request $request): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    $validated = $request->validate([
      'exam_id' => ['required', 'exists:exams,id'],
      'class_id' => ['required', 'exists:classes,id'],
    ]);

    try {
      // Recalculate all subject rankings
      Result::calculateAllSubjectRankings($validated['exam_id'], $validated['class_id']);

      // Recalculate all summaries
      $count = ResultSummary::calculateForClass(
        $validated['exam_id'],
        $validated['class_id'],
        $schoolId
      );

      return response()->json([
        'success' => true,
        'message' => "Recalculated results for {$count} students",
      ]);

    } catch (Exception $e) {
      Log::error('Recalculate failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Recalculation failed',
      ], 500);
    }
  }

  /**
   * Get subjects for an exam (API)
   */
  public function getExamSubjects(Request $request): JsonResponse
  {
    $examId = $request->get('exam_id');

    if (!$examId) {
      return response()->json(['success' => false, 'subjects' => []]);
    }

    $exam = Exam::with('subjects')->find($examId);

    return response()->json([
      'success' => true,
      'subjects' => $exam?->subjects ?? [],
    ]);
  }

  /**
   * Get classes for an exam (API)
   */
  public function getExamClasses(Request $request): JsonResponse
  {
    $examId = $request->get('exam_id');

    if (!$examId) {
      return response()->json(['success' => false, 'classes' => []]);
    }

    $exam = Exam::with('classes')->find($examId);

    return response()->json([
      'success' => true,
      'classes' => $exam?->classes ?? [],
    ]);
  }
}
