<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Exam;
use App\Models\Result;
use App\Models\ResultSummary;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Services\exams\OLevelTermReport;
use App\Services\subjects\EnrolmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ReportCardController extends Controller
{
  /**
   * Display the report card management page
   */
  public function index(Request $request): Factory|View
  {
    $schoolId = Auth::user()->school_id;

    // O-level reports by term (competence-based), so its single exams aren't listed here.
    $exams = Exam::where('school_id', $schoolId)
      ->where('is_active', true)
      ->where('education_level', '!=', 'o_level')
      ->with('term:id,type,academic_year')
      ->orderBy('start_date', 'desc')
      ->get();

    $oLevelTerms = app(OLevelTermReport::class)->termsWithAssessments((int) $schoolId);

    $classes = Classes::where('school_id', $schoolId)
      ->where('active', true)
      ->withCount('students')
      ->orderBy('level')
      ->orderBy('name')
      ->get();

    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', true)
      ->first();

    return view('content.report-cards.index', compact('exams', 'classes', 'currentTerm', 'oLevelTerms'));
  }

  /**
   * Preview report card for a single student
   */
  public function preview(Request $request): Factory|View
  {
    $request->validate([
      'exam_id' => 'required|exists:exams,id',
      'student_id' => 'required|exists:students,id'
    ]);

    $data = $this->getReportCardData($request->exam_id, $request->student_id);

    return view('content.report-cards.preview', $data);
  }

  /**
   * Get all data needed for a student's report card
   * NOTE: Carefully structured to avoid lazy loading that can cause infinite loops
   */
  private function getReportCardData(int $examId, int $studentId): array
  {
    $schoolId = Auth::user()->school_id;

    // Load all required data upfront
    $school = School::findOrFail($schoolId);
    $student = Student::with('class')->findOrFail($studentId);
    $exam = Exam::with(['term', 'gradingScale.boundaries'])->findOrFail($examId);
    $classId = $student->class_id;

    // Get student's results - only load subject relationship
    // IMPORTANT: Don't load 'exam' relationship to avoid potential loops
    $results = Result::where('exam_id', $examId)
      ->where('student_id', $studentId)
      ->where('results.school_id', $schoolId)
      ->with('subject')
      ->orderBy('subject_id')
      ->get();

    // Only the subjects the student takes this year (old marks for dropped
    // subjects stay on record). Compulsory first, then electives/principals,
    // then subsidiaries.
    $enrol = app(EnrolmentService::class);
    $map = $enrol->subjectMap((int) $schoolId, [$studentId], (string) ($exam->academic_year ?: $enrol->currentYear((int) $schoolId)));
    $results = $results
      ->filter(fn($r) => EnrolmentService::takes($map, $studentId, (int) $r->subject_id))
      ->sortBy(fn($r) => [
        $r->subject?->is_subsidiary ? 2 : (($r->subject?->category ?? '') === 'compulsory' ? 0 : 1),
        (string) ($r->subject?->name ?? ''),
      ])
      ->values();

    // Get result summary if exists
    $summary = ResultSummary::where('exam_id', $examId)
      ->where('student_id', $studentId)
      ->where('school_id', $schoolId)
      ->first();

    // Calculate aggregates if summary doesn't exist
    if (!$summary) {
      $totalScore = $results->sum('score');
      $subjectCount = $results->count();
      $average = $subjectCount > 0 ? round($totalScore / $subjectCount, 1) : 0;
      $classRank = $this->calculateClassRank($examId, $classId, $studentId);
    } else {
      $totalScore = $summary->total_marks;
      $average = $summary->average;
      $classRank = $summary->class_rank;
    }

    // Get class statistics
    $classStats = $this->getClassStatistics($examId, $classId);

    // Get grading scale - use exam's or default
    $gradingScale = $exam->gradingScale ?? $this->getDefaultGradingScale($school);

    // Pre-calculate ALL subject class averages in one query
    $subjectIds = $results->pluck('subject_id')->unique()->toArray();
    $subjectAverages = [];
    if (!empty($subjectIds)) {
      $avgResults = Result::where('exam_id', $examId)
        ->where('class_id', $classId)
        ->whereIn('subject_id', $subjectIds)
        ->selectRaw('subject_id, AVG(score) as avg_score')
        ->groupBy('subject_id')
        ->pluck('avg_score', 'subject_id')
        ->toArray();

      foreach ($avgResults as $subjectId => $avg) {
        $subjectAverages[$subjectId] = round($avg, 1);
      }
    }

    // Build subjects data - use ONLY already-loaded data, NO lazy loading
    $subjectsData = [];
    foreach ($results as $result) {
      // Get raw attribute values to avoid any accessors
      $score = (float)$result->getRawOriginal('score') ?? 0;
      $storedGrade = $result->getRawOriginal('grade');
      $storedRemarks = $result->getRawOriginal('remarks');
      $storedPoints = $result->getRawOriginal('points') ?? 0;

      // Calculate color based on score
      $color = '#ffc107'; // Default yellow
      if ($score >= 80) $color = '#12b886';
      elseif ($score >= 60) $color = '#228be6';
      elseif ($score < 40) $color = '#fa5252';

      // Use stored grade or calculate inline (Uganda grading)
      $grade = $storedGrade;
      if (!$grade) {
        if ($score >= 80) $grade = 'D1';
        elseif ($score >= 70) $grade = 'D2';
        elseif ($score >= 60) $grade = 'C3';
        elseif ($score >= 55) $grade = 'C4';
        elseif ($score >= 50) $grade = 'C5';
        elseif ($score >= 45) $grade = 'C6';
        elseif ($score >= 40) $grade = 'P7';
        elseif ($score >= 35) $grade = 'P8';
        else $grade = 'F9';
      }

      // Use stored remarks or calculate inline
      $remarks = $storedRemarks;
      if (!$remarks) {
        if ($score >= 80) $remarks = 'Excellent';
        elseif ($score >= 70) $remarks = 'Very Good';
        elseif ($score >= 60) $remarks = 'Good';
        elseif ($score >= 50) $remarks = 'Fair';
        elseif ($score >= 40) $remarks = 'Pass';
        else $remarks = 'Needs Work';
      }

      // Access subject via already-loaded relationship
      $subjectName = $result->relationLoaded('subject') && $result->subject
        ? $result->subject->name
        : 'Unknown';
      $subjectCode = $result->relationLoaded('subject') && $result->subject
        ? $result->subject->code
        : '';

      $subjectsData[] = [
        'name' => $subjectName,
        'code' => $subjectCode,
        'group' => $result->subject?->is_subsidiary ? 'subsidiary' : (($result->subject?->category ?? '') === 'compulsory' ? 'compulsory' : ($result->subject?->is_principal ? 'principal' : 'elective')),
        'score' => $score,
        'grade' => $grade,
        'points' => $storedPoints,
        'color' => $color,
        'remarks' => $remarks,
        'subject_rank' => $result->getRawOriginal('subject_rank'),
        'class_average' => $subjectAverages[$result->subject_id] ?? 0
      ];
    }

    // Calculate overall grade
    $overallGrade = $summary?->overall_grade;
    if (!$overallGrade) {
      if ($average >= 80) $overallGrade = 'Excellent';
      elseif ($average >= 70) $overallGrade = 'Very Good';
      elseif ($average >= 60) $overallGrade = 'Good';
      elseif ($average >= 50) $overallGrade = 'Fair';
      elseif ($average >= 40) $overallGrade = 'Pass';
      else $overallGrade = 'Needs Improvement';
    }

    return [
      'school' => $school,
      'student' => $student,
      'exam' => $exam,
      'term' => $exam->term,
      'class' => $student->class,
      'results' => $results,
      'subjects' => $subjectsData,
      'summary' => [
        'total_score' => $totalScore,
        'average' => $average,
        'class_rank' => $classRank,
        'total_students' => $classStats['total_students'],
        'class_average' => $classStats['class_average'],
        'highest_average' => $classStats['highest_average'],
        'lowest_average' => $classStats['lowest_average'],
        'overall_grade' => $overallGrade,
        'division' => $summary?->division ?? null,
        'uace_summary' => $summary?->uace_summary ?? null,
        'teacher_remarks' => $summary?->teacher_remarks ?? '',
        'head_teacher_remarks' => $summary?->head_teacher_remarks ?? '',
      ],
      'grading_scale' => $gradingScale,
      'generated_at' => now(),
    ];
  }

  /**
   * Calculate class rank for a student
   */
  private function calculateClassRank(int $examId, int $classId, int $studentId): int
  {
    $schoolId = Auth::user()->school_id;

    // Get all students' averages in the class
    $averages = Result::where('exam_id', $examId)
      ->where('class_id', $classId)
      ->where('school_id', $schoolId)
      ->selectRaw('student_id, AVG(score) as average')
      ->groupBy('student_id')
      ->orderByDesc('average')
      ->pluck('average', 'student_id');

    $rank = 1;
    foreach ($averages as $sid => $avg) {
      if ($sid == $studentId) {
        return $rank;
      }
      $rank++;
    }

    return $rank;
  }

  /**
   * Get class statistics for an exam
   */
  private function getClassStatistics(int $examId, int $classId): array
  {
    $schoolId = Auth::user()->school_id;

    $stats = Result::where('exam_id', $examId)
      ->where('class_id', $classId)
      ->where('school_id', $schoolId)
      ->selectRaw('
                COUNT(DISTINCT student_id) as total_students,
                AVG(score) as class_average
            ')
      ->first();

    // Get highest and lowest averages
    $studentAverages = Result::where('exam_id', $examId)
      ->where('class_id', $classId)
      ->where('school_id', $schoolId)
      ->selectRaw('student_id, AVG(score) as avg')
      ->groupBy('student_id')
      ->pluck('avg');

    return [
      'total_students' => $stats->total_students ?? 0,
      'class_average' => round($stats->class_average ?? 0, 1),
      'highest_average' => round($studentAverages->max() ?? 0, 1),
      'lowest_average' => round($studentAverages->min() ?? 0, 1),
    ];
  }

  /**
   * Get default grading scale
   */
  private function getDefaultGradingScale(School $school): array
  {
    return [
      ['min' => 80, 'max' => 100, 'grade' => 'D1', 'points' => 1, 'remark' => 'Excellent'],
      ['min' => 70, 'max' => 79, 'grade' => 'D2', 'points' => 2, 'remark' => 'Very Good'],
      ['min' => 60, 'max' => 69, 'grade' => 'C3', 'points' => 3, 'remark' => 'Good'],
      ['min' => 55, 'max' => 59, 'grade' => 'C4', 'points' => 4, 'remark' => 'Good'],
      ['min' => 50, 'max' => 54, 'grade' => 'C5', 'points' => 5, 'remark' => 'Credit'],
      ['min' => 45, 'max' => 49, 'grade' => 'C6', 'points' => 6, 'remark' => 'Credit'],
      ['min' => 40, 'max' => 44, 'grade' => 'P7', 'points' => 7, 'remark' => 'Pass'],
      ['min' => 35, 'max' => 39, 'grade' => 'P8', 'points' => 8, 'remark' => 'Pass'],
      ['min' => 0, 'max' => 34, 'grade' => 'F9', 'points' => 9, 'remark' => 'Fail'],
    ];
  }

  /**
   * Get all data needed for a student's report card
   */

  /**
   * Generate PDF report card for a single student
   */
  public function generateSingle(Request $request): Response
  {
    $request->validate([
      'exam_id' => 'required|exists:exams,id',
      'student_id' => 'required|exists:students,id'
    ]);

    try {
      $data = $this->getReportCardData($request->exam_id, $request->student_id);

      $pdf = Pdf::loadView('content.report-cards.pdf-template', $data);
      $pdf->setPaper('A4', 'portrait');

      $filename = $this->generateFilename($data['student'], $data['exam']);

      return $pdf->download($filename);

    } catch (Exception $e) {
      Log::error('Report card generation failed: ' . $e->getMessage());
      return response()->json(['error' => 'Failed to generate report card'], 500);
    }
  }

  /**
   * Generate filename for report card
   */
  private function generateFilename(Student $student, Exam $exam): string
  {
    $studentName = str_replace(' ', '_', $student->first_name . '_' . $student->surname);
    $examName = str_replace(' ', '_', $exam->name);

    return sprintf(
      'Report_Card_%s_%s_%s.pdf',
      $studentName,
      $examName,
      now()->format('Y-m-d')
    );
  }

  /**
   * Generate PDF report cards for an entire class (bulk)
   */
//  public function generateBulk(Request $request): Response|JsonResponse
//  {
//    $request->validate([
//      'exam_id' => 'required|exists:exams,id',
//      'class_id' => 'required|exists:classes,id'
//    ]);
//
//    $schoolId = Auth::user()->school_id;
//    $examId = $request->exam_id;
//    $classId = $request->class_id;
//
//    try {
//      // Get all students in the class who have results
//      $studentIds = Result::where('exam_id', $examId)
//        ->where('class_id', $classId)
//        ->where('school_id', $schoolId)
//        ->distinct()
//        ->pluck('student_id');
//
//      if ($studentIds->isEmpty()) {
//        return response()->json(['error' => 'No results found for this class'], 404);
//      }
//
//      $exam = Exam::findOrFail($examId);
//      $class = Classes::findOrFail($classId);
//
//      // Generate merged PDF for all students
//      $allPagesHtml = '';
//
//      foreach ($studentIds as $index => $studentId) {
//        $data = $this->getReportCardData($examId, $studentId);
//        $html = view('content.report-cards.pdf-template', $data)->render();
//
//        // Add page break between students (except for the last one)
//        if ($index < $studentIds->count() - 1) {
//          $html .= '<div style="page-break-after: always;"></div>';
//        }
//
//        $allPagesHtml .= $html;
//      }
//
//      // Wrap in full HTML document
//      $fullHtml = $this->wrapInDocument($allPagesHtml, $exam, $class);
//
//      $pdf = Pdf::loadHTML($fullHtml);
//      $pdf->setPaper('A4', 'portrait');
//
//      $filename = sprintf(
//        'Report_Cards_%s_%s_%s.pdf',
//        str_replace(' ', '_', $class->name),
//        str_replace(' ', '_', $exam->name),
//        now()->format('Y-m-d')
//      );
//
//      return $pdf->download($filename);
//
//    } catch (Exception $e) {
//      Log::error('Bulk report card generation failed: ' . $e->getMessage());
//      return response()->json(['error' => 'Failed to generate report cards: ' . $e->getMessage()], 500);
//    }
//  }

  public function generateBulk(Request $request): Response|JsonResponse
  {
    $request->validate([
      'exam_id' => 'required|exists:exams,id',
      'class_id' => 'required|exists:classes,id'
    ]);

    $schoolId = Auth::user()->school_id;
    $examId = $request->exam_id;
    $classId = $request->class_id;

    try {
      // Get all students in the class who have results
      $studentIds = Result::where('exam_id', $examId)
        ->where('class_id', $classId)
        ->where('school_id', $schoolId)
        ->distinct()
        ->pluck('student_id')
        ->take(5); // TEMPORARY LIMIT for testing

      if ($studentIds->isEmpty()) {
        return response()->json(['error' => 'No results found for this class'], 404);
      }

      $exam = Exam::without('gradingScale')->findOrFail($examId); // Remove gradingScale
      $class = Classes::findOrFail($classId);

      // Generate merged PDF for all students
      $allPagesHtml = '';
      $processed = 0;
      $maxStudents = 10; // Safety limit

      foreach ($studentIds as $index => $studentId) {
        if ($processed >= $maxStudents) {
          Log::warning('Reached maximum student limit to prevent infinite loop');
          break;
        }

        // Clear all relationships before each call to prevent memory buildup
        if ($exam->relationLoaded('gradingScale')) {
          $exam->unsetRelation('gradingScale');
        }

        $data = $this->getReportCardData($examId, $studentId);
        $html = view('content.report-cards.pdf-template', $data)->render();

        // Add page break between students (except for the last one)
        if ($index < $studentIds->count() - 1) {
          $html .= '<div style="page-break-after: always;"></div>';
        }

        $allPagesHtml .= $html;
        $processed++;

        // Clear memory periodically
        if ($processed % 3 === 0) {
          gc_collect_cycles();
        }
      }

      // Wrap in full HTML document
      $fullHtml = $this->wrapInDocument($allPagesHtml, $exam, $class);

      $pdf = Pdf::loadHTML($fullHtml);
      $pdf->setPaper('A4', 'portrait');

      $filename = sprintf(
        'Report_Cards_%s_%s_%s.pdf',
        str_replace(' ', '_', $class->name),
        str_replace(' ', '_', $exam->name),
        now()->format('Y-m-d')
      );

      return $pdf->download($filename);

    } catch (Exception $e) {
      Log::error('Bulk report card generation failed: ' . $e->getMessage());
      return response()->json(['error' => 'Failed to generate report cards: ' . $e->getMessage()], 500);
    }
  }

  /**
   * Wrap HTML content in full document for bulk PDF
   */
  private function wrapInDocument(string $content, Exam $exam, Classes $class): string
  {
    return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Report Cards - {$class->name} - {$exam->name}</title>
    <style>
        @page { margin: 10mm; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11px; line-height: 1.4; }
    </style>
</head>
<body>
{$content}
</body>
</html>
HTML;
  }

  /**
   * Stream individual report card (for inline viewing)
   */
  public function stream(Request $request): Response
  {
    $request->validate([
      'exam_id' => 'required|exists:exams,id',
      'student_id' => 'required|exists:students,id'
    ]);

    $data = $this->getReportCardData($request->exam_id, $request->student_id);

    $pdf = Pdf::loadView('content.report-cards.pdf-template', $data);
    $pdf->setPaper('A4', 'portrait');

    return $pdf->stream('report_card.pdf');
  }

  /**
   * Get class report card status (how many ready vs pending)
   */
  public function classStatus(Request $request): JsonResponse
  {
    $request->validate([
      'exam_id' => 'required|exists:exams,id',
      'class_id' => 'required|exists:classes,id'
    ]);

    $schoolId = Auth::user()->school_id;
    $examId = $request->exam_id;
    $classId = $request->class_id;

    // Total students in class
    $totalStudents = Student::where('class_id', $classId)
      ->where('school_id', $schoolId)
      ->where('deactivated', false)
      ->count();

    // Students with results
    $studentsWithResults = Result::where('exam_id', $examId)
      ->where('class_id', $classId)
      ->where('school_id', $schoolId)
      ->distinct()
      ->count('student_id');

    // Get subjects for this exam/class
    $subjectCount = Result::where('exam_id', $examId)
      ->where('class_id', $classId)
      ->where('school_id', $schoolId)
      ->distinct()
      ->count('subject_id');

    return response()->json([
      'success' => true,
      'total_students' => $totalStudents,
      'students_with_results' => $studentsWithResults,
      'subjects_entered' => $subjectCount,
      'completion_percentage' => $totalStudents > 0
        ? round(($studentsWithResults / $totalStudents) * 100)
        : 0,
      'is_ready' => $studentsWithResults > 0
    ]);
  }

  /**
   * Get subject class average
   */
  private function getSubjectClassAverage(int $examId, int $subjectId, int $classId): float
  {
    $avg = Result::where('exam_id', $examId)
      ->where('subject_id', $subjectId)
      ->where('class_id', $classId)
      ->avg('score');

    return round($avg ?? 0, 1);
  }

  /**
   * Calculate grade from score (Uganda grading)
   */
  private function calculateGrade(float $score): string
  {
    if ($score >= 80) return 'D1';
    if ($score >= 70) return 'D2';
    if ($score >= 60) return 'C3';
    if ($score >= 55) return 'C4';
    if ($score >= 50) return 'C5';
    if ($score >= 45) return 'C6';
    if ($score >= 40) return 'P7';
    if ($score >= 35) return 'P8';
    return 'F9';
  }

  /**
   * Calculate overall grade from average
   */
  private function calculateOverallGrade(float $average): string
  {
    if ($average >= 80) return 'Excellent';
    if ($average >= 70) return 'Very Good';
    if ($average >= 60) return 'Good';
    if ($average >= 50) return 'Fair';
    if ($average >= 40) return 'Pass';
    return 'Needs Improvement';
  }

  /**
   * Get remark for score
   */
  private function getRemarkForScore(float $score): string
  {
    if ($score >= 80) return 'Excellent';
    if ($score >= 70) return 'Very Good';
    if ($score >= 60) return 'Good';
    if ($score >= 50) return 'Fair';
    if ($score >= 40) return 'Pass';
    return 'Needs Work';
  }

  // ==========================================
  // O-LEVEL TERM REPORT (competence-based)
  // ==========================================

  /** Screen view of one learner's O-level term report. */
  public function termPreview(Request $request, OLevelTermReport $reports)
  {
    $data = $request->validate([
      'term_id' => 'required|integer',
      'student_id' => 'required|integer',
    ]);

    return view('content.report-cards.term-report', [
      'reports' => [$reports->build((int) Auth::user()->school_id, (int) $data['term_id'], (int) $data['student_id'])],
      'pdf' => false,
      'downloadUrl' => route('report-cards.term.download', $data),
    ]);
  }

  /** PDF of one learner's term report, inline or as a download. */
  public function termPdf(Request $request, OLevelTermReport $reports)
  {
    $data = $request->validate([
      'term_id' => 'required|integer',
      'student_id' => 'required|integer',
    ]);

    $report = $reports->build((int) Auth::user()->school_id, (int) $data['term_id'], (int) $data['student_id']);
    $pdf = Pdf::loadView('content.report-cards.term-report', ['reports' => [$report], 'pdf' => true])
      ->setPaper('A4', 'portrait');

    $filename = sprintf(
      'Term_Report_%s_%s.pdf',
      str_replace(' ', '_', trim($report['student']->first_name . ' ' . $report['student']->surname)),
      str_replace(' ', '_', $report['termLabel'])
    );

    return $request->routeIs('report-cards.term.download') ? $pdf->download($filename) : $pdf->stream($filename);
  }

  /** One PDF with the term report of every learner in a class who has scores. */
  public function termBulk(Request $request, OLevelTermReport $reports)
  {
    $data = $request->validate([
      'term_id' => 'required|integer',
      'class_id' => 'required|integer',
    ]);

    $schoolId = (int) Auth::user()->school_id;
    $class = Classes::where('school_id', $schoolId)->findOrFail($data['class_id']);
    $all = $reports->buildForClass($schoolId, (int) $data['term_id'], (int) $class->id);

    if (!$all) {
      return response()->json(['error' => 'No assessment scores for this class this term'], 404);
    }

    $pdf = Pdf::loadView('content.report-cards.term-report', ['reports' => $all, 'pdf' => true])
      ->setPaper('A4', 'portrait');

    return $pdf->download(sprintf(
      'Term_Reports_%s_%s.pdf',
      str_replace(' ', '_', $class->name),
      str_replace(' ', '_', $all[0]['termLabel'])
    ));
  }

  /** How many learners in a class have O-level scores this term. */
  public function termStatus(Request $request, OLevelTermReport $reports): JsonResponse
  {
    $data = $request->validate([
      'term_id' => 'required|integer',
      'class_id' => 'required|integer',
    ]);

    $schoolId = (int) Auth::user()->school_id;
    $examIds = $reports->examsFor($schoolId, (int) $data['term_id'])->pluck('id');

    // Learners in the class now (scores keep the class they were entered under).
    $studentIds = Student::where('class_id', $data['class_id'])
      ->where('school_id', $schoolId)
      ->where('deactivated', false)
      ->pluck('id');
    $totalStudents = $studentIds->count();

    $scored = Result::where('school_id', $schoolId)
      ->whereIn('exam_id', $examIds)
      ->whereIn('student_id', $studentIds);

    $topicRows = \App\Models\TopicScore::withoutGlobalScopes()
      ->from('topic_scores as ts')
      ->join('assessment_topics as t', 't.id', '=', 'ts.topic_id')
      ->where('ts.school_id', $schoolId)
      ->where('ts.term_id', $data['term_id'])
      ->whereIn('ts.student_id', $studentIds);

    $withScores = (clone $scored)->distinct()->pluck('student_id')
      ->merge((clone $topicRows)->distinct()->pluck('ts.student_id'))->unique()->count();
    $subjects = (clone $scored)->distinct()->pluck('subject_id')
      ->merge((clone $topicRows)->distinct()->pluck('t.subject_id'))->unique()->count();

    return response()->json([
      'success' => true,
      'total_students' => $totalStudents,
      'students_with_results' => $withScores,
      'subjects_entered' => $subjects,
      'completion_percentage' => $totalStudents > 0 ? round($withScores / $totalStudents * 100) : 0,
      'is_ready' => $withScores > 0,
    ]);
  }
}
