<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\subjects\EnrolmentService;
use Illuminate\Support\Facades\Schema;

class ResultSummary extends Model
{
  use HasFactory;

  const CONDUCT_OPTIONS = [
    'excellent' => 'Excellent',
    'very_good' => 'Very Good',
    'good' => 'Good',
    'fair' => 'Fair',
    'poor' => 'Poor',
  ];
  const STATUSES = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'approved' => 'Approved',
    'published' => 'Published',
  ];
  /**
   * Division thresholds for different levels
   */
  const DIVISION_THRESHOLDS = [
    'ple' => [
      // PLE: Best 4 subjects (aggregate of 4-36)
      ['max' => 4, 'division' => 'Division 1'],
      ['max' => 12, 'division' => 'Division 1'],
      ['max' => 23, 'division' => 'Division 2'],
      ['max' => 29, 'division' => 'Division 3'],
      ['max' => 34, 'division' => 'Division 4'],
      ['max' => 36, 'division' => 'Ungraded'],
    ],
    'uce' => [
      // UCE: Best 8 subjects (aggregate of 8-72)
      ['max' => 32, 'division' => 'Division 1'],
      ['max' => 45, 'division' => 'Division 2'],
      ['max' => 58, 'division' => 'Division 3'],
      ['max' => 72, 'division' => 'Division 4'],
    ],
  ];
  protected $fillable = [
    'school_id',
    'exam_id',
    'student_id',
    'class_id',
    'subjects_taken',
    'total_marks',
    'average',
    'total_points',
    'overall_grade',
    'division',
    'uace_summary',
    'class_rank',
    'stream_rank',
    'total_in_class',
    'class_teacher_remarks',
    'head_teacher_remarks',
    'conduct',
    'is_promoted',
    'promoted_to',
    'status',
  ];
  protected $casts = [
    'subjects_taken' => 'integer',
    'total_marks' => 'decimal:2',
    'average' => 'decimal:2',
    'total_points' => 'integer',
    'class_rank' => 'integer',
    'stream_rank' => 'integer',
    'total_in_class' => 'integer',
    'is_promoted' => 'boolean',
  ];

  /**
   * Calculate summaries for all students in a class/exam
   */
  public static function calculateForClass(int $examId, int $classId, int $schoolId): int
  {
    $studentIds = Result::forExam($examId)
      ->forClass($classId)
      ->distinct()
      ->pluck('student_id');

    $count = 0;
    foreach ($studentIds as $studentId) {
      if (self::calculateForStudent($examId, $studentId, $schoolId)) {
        $count++;
      }
    }

    // Calculate class rankings
    self::calculateClassRankings($examId, $classId);

    return $count;
  }

  // ==========================================
  // RELATIONSHIPS
  // ==========================================

  /**
   * Calculate and update summary for a student
   */
  public static function calculateForStudent(int $examId, int $studentId, int $schoolId): ?self
  {
    $student = Student::find($studentId);
    if (!$student) {
      return null;
    }

    $exam = Exam::find($examId);
    if (!$exam) {
      return null;
    }

    // Get all results for this student in this exam
    $results = Result::forExam($examId)
      ->forStudent($studentId)
      ->withScores()
      ->get();

    // Marks for subjects the student no longer takes stay on record but don't count.
    $map = app(EnrolmentService::class)->subjectMap(
      (int) $exam->school_id,
      [$studentId],
      (string) ($exam->academic_year ?: app(EnrolmentService::class)->currentYear((int) $exam->school_id))
    );
    $results = $results->filter(fn($r) => EnrolmentService::takes($map, $studentId, (int) $r->subject_id))->values();

    if ($results->isEmpty()) {
      // Delete existing summary if no results
      self::where('exam_id', $examId)
        ->where('student_id', $studentId)
        ->delete();
      return null;
    }

    $subjectsTaken = $results->count();
    $totalMarks = $results->sum('score');
    // The average is a percentage, so exams marked out of 20 and out of 100 read the same.
    $average = $results->avg(fn($r) => $r->setRelation('exam', $exam)->percentage());
    $totalPoints = $results->sum('points');
    $uace = null;
    $scale = self::scaleFor($exam);

    if ($exam->education_level === 'a_level') {
      $uace = self::uace($results);
      $division = $uace['complete'] ? $uace['points'] . ' Points' : 'Incomplete';
      $totalPoints = $uace['points'];
    } elseif ($scale?->isCompetencyBased()) {
      // New curriculum: a level per subject, no points, aggregate or division.
      $division = null;
      $totalPoints = null;
    } else {
      // Calculate division based on education level
      $division = self::calculateDivision($exam->education_level, $results);
    }

    // Calculate overall grade based on average
    $overallGrade = self::calculateOverallGrade($average, $exam);
    if (\App\Services\exams\AssessmentRules::isActivity($exam->education_level, $exam->type)) {
      // Activities carry descriptors only; the A–E level comes from the term total.
      $overallGrade = null;
    }

    $values = [
      'school_id' => $schoolId,
      'class_id' => $student->class_id,
      'subjects_taken' => $subjectsTaken,
      'total_marks' => $totalMarks,
      'average' => round($average, 2),
      'total_points' => $totalPoints,
      'overall_grade' => $overallGrade,
      'division' => $division,
      'status' => 'draft',
    ];
    if (self::hasUaceColumn()) {
      $values['uace_summary'] = $uace['summary'] ?? null;
    }

    // Update or create summary
    return self::updateOrCreate(
      [
        'exam_id' => $examId,
        'student_id' => $studentId,
      ],
      $values
    );
  }

  /**
   * UACE points: best 3 principals (A=6 … F=0) plus General Paper and one
   * other subsidiary (1 point each for a pass), out of 20.
   *
   * @return array{points:int, complete:bool, summary:string, principals:int}
   */
  public static function uace($results): array
  {
    $subjects = Subject::withoutGlobalScopes()
      ->whereIn('id', $results->pluck('subject_id')->unique())
      ->get(['id', 'code', 'is_principal', 'is_subsidiary'])
      ->keyBy('id');

    $principals = $results->filter(fn($r) => (bool) $subjects->get($r->subject_id)?->is_principal)
      ->sortByDesc(fn($r) => [(int) $r->points, (float) $r->score])
      ->take(3)->values();

    $subs = $results->filter(fn($r) => (bool) $subjects->get($r->subject_id)?->is_subsidiary);
    $isGp = fn($r) => strtoupper((string) $subjects->get($r->subject_id)?->code) === 'GP';
    $gp = $subs->first($isGp);
    $otherSub = $subs->reject($isGp)->sortByDesc(fn($r) => (float) $r->score)->first();

    $subPoint = fn($r) => $r && (int) $r->points > 0 ? 1 : 0;
    $points = (int) $principals->sum(fn($r) => (int) $r->points) + $subPoint($gp) + $subPoint($otherSub);

    $letters = $principals->map(fn($r) => strtoupper(substr((string) $r->grade, 0, 1)) ?: '-')->implode('');
    $subLetters = collect([$gp, $otherSub])->filter()->map(fn($r) => $subPoint($r) ? 'O' : 'F')->implode('');
    $complete = $principals->count() >= 3;

    return [
      'points' => $points,
      'principals' => $principals->count(),
      'complete' => $complete,
      'summary' => ($letters ?: '-') . ($subLetters !== '' ? '/' . $subLetters : '') . ' = ' . $points . ' pts' . ($complete ? '' : ' (incomplete)'),
    ];
  }

  protected static ?bool $uaceColumn = null;

  protected static function hasUaceColumn(): bool
  {
    return self::$uaceColumn ??= Schema::hasColumn('result_summaries', 'uace_summary');
  }

  /**
   * Calculate division based on education level and results
   */
  protected static function calculateDivision(string $educationLevel, $results): ?string
  {
    if ($educationLevel === 'primary') {
      // PLE: aggregate of English, Maths, Science and SST when the learner has
      // them all; otherwise the best four, as before.
      $codes = Subject::withoutGlobalScopes()->whereIn('id', $results->pluck('subject_id'))->pluck('code', 'id')
        ->map(fn($c) => strtoupper((string) $c));
      $core = $results->filter(fn($r) => in_array($codes[$r->subject_id] ?? '', ['ENG', 'MTC', 'MAT', 'MATH', 'SCI', 'SST'], true));
      $bestFour = ($core->count() >= 4 ? $core : $results)->sortBy('points')->take(4);
      $aggregate = $bestFour->sum('points');

      foreach (self::DIVISION_THRESHOLDS['ple'] as $threshold) {
        if ($aggregate <= $threshold['max']) {
          return $threshold['division'];
        }
      }
      return 'Ungraded';
    }

    if ($educationLevel === 'o_level') {
      // UCE: Best 8 of the subjects the student takes
      if ($results->count() < 8) {
        return 'Incomplete';
      }
      $aggregate = $results->sortBy('points')->take(8)->sum('points');

      foreach (self::DIVISION_THRESHOLDS['uce'] as $threshold) {
        if ($aggregate <= $threshold['max']) {
          return $threshold['division'];
        }
      }
      return 'Division 4';
    }

    if ($educationLevel === 'a_level') {
      return self::uace($results)['points'] . ' Points';
    }

    return null;
  }

  /**
   * Calculate overall grade based on average
   */
  public static function scaleFor(Exam $exam): ?GradingScale
  {
    return $exam->grading_scale_id
      ? $exam->gradingScale
      : GradingScale::getDefaultForLevel($exam->school_id, $exam->education_level);
  }

  /** $average is a percentage. */
  protected static function calculateOverallGrade(float $average, Exam $exam): ?string
  {
    $gradingScale = self::scaleFor($exam);

    if (!$gradingScale) {
      return null;
    }

    $gradeData = $gradingScale->calculateGrade($average);
    return $gradeData['grade'] ?? null;
  }

  /**
   * Calculate class rankings based on average/total
   */
  public static function calculateClassRankings(int $examId, int $classId): void
  {
    $summaries = self::forExam($examId)
      ->forClass($classId)
      ->orderByDesc('average')
      ->get();

    $totalInClass = $summaries->count();
    $rank = 0;
    $prevAverage = null;
    $sameRankCount = 0;

    foreach ($summaries as $summary) {
      if ($summary->average !== $prevAverage) {
        $rank += $sameRankCount + 1;
        $sameRankCount = 0;
      } else {
        $sameRankCount++;
      }

      $summary->update([
        'class_rank' => $rank,
        'total_in_class' => $totalInClass,
      ]);

      $prevAverage = $summary->average;
    }
  }

  // ==========================================
  // SCOPES
  // ==========================================

  /**
   * Get class results summary (master sheet data)
   */
  public static function getClassMasterSheet(int $examId, int $classId): array
  {
    $summaries = self::forExam($examId)
      ->forClass($classId)
      ->with(['student'])
      ->orderBy('class_rank')
      ->get();

    $subjects = Result::forExam($examId)
      ->forClass($classId)
      ->distinct()
      ->pluck('subject_id');

    $subjectData = Subject::whereIn('id', $subjects)->get()->keyBy('id');

    $exam = Exam::find($examId);
    $enrol = app(EnrolmentService::class);
    $map = $enrol->subjectMap(
      (int) ($exam?->school_id ?? 0),
      $summaries->pluck('student_id')->map(fn($id) => (int) $id)->all(),
      (string) ($exam?->academic_year ?: $enrol->currentYear((int) ($exam?->school_id ?? 0)))
    );

    $data = [];
    foreach ($summaries as $summary) {
      $studentResults = Result::forExam($examId)
        ->forStudent($summary->student_id)
        ->get()
        ->keyBy('subject_id');

      $subjectScores = [];
      foreach ($subjects as $subjectId) {
        $result = $studentResults->get($subjectId);
        $takes = EnrolmentService::takes($map, (int) $summary->student_id, (int) $subjectId);
        $subjectScores[$subjectId] = [
          'takes' => $takes,
          'score' => $takes ? $result?->score : null,
          'grade' => $result?->grade,
          'rank' => $result?->subject_rank,
        ];
      }

      $data[] = [
        'student_id' => $summary->student_id,
        'student_name' => $summary->student ? (Result::studentName($summary->student) ?: 'Unknown') : 'Unknown',
        'admission_no' => $summary->student->admission_number ?? '',
        'subjects' => $subjectScores,
        'total_marks' => $summary->total_marks,
        'average' => $summary->average,
        'overall_grade' => $summary->overall_grade,
        'division' => $summary->division,
        'uace_summary' => $summary->uace_summary ?? null,
        'class_rank' => $summary->class_rank,
        'total_in_class' => $summary->total_in_class,
      ];
    }

    return [
      'students' => $data,
      'subjects' => $subjectData,
      'exam' => $exam,
    ];
  }

  /**
   * Get individual student report card data
   */
  public static function getStudentReportCard(int $examId, int $studentId): ?array
  {
    $summary = self::forExam($examId)
      ->forStudent($studentId)
      ->with(['student', 'exam', 'class'])
      ->first();

    if (!$summary) {
      return null;
    }

    $results = Result::forExam($examId)
      ->forStudent($studentId)
      ->with(['subject'])
      ->orderBy('subject_id')
      ->get();

    // Only the subjects the student takes this year: compulsory first, then
    // electives/principals, then subsidiaries.
    $exam = $summary->exam;
    $enrol = app(EnrolmentService::class);
    $map = $enrol->subjectMap(
      (int) $summary->school_id,
      [$studentId],
      (string) ($exam?->academic_year ?: $enrol->currentYear((int) $summary->school_id))
    );
    $results = $results
      ->filter(fn($r) => EnrolmentService::takes($map, $studentId, (int) $r->subject_id))
      ->sortBy(fn($r) => [
        $r->subject?->is_subsidiary ? 2 : (($r->subject?->category ?? '') === 'compulsory' ? 0 : 1),
        (string) ($r->subject?->name ?? ''),
      ])
      ->values();

    return [
      'student' => $summary->student,
      'exam' => $summary->exam,
      'class' => $summary->class,
      'summary' => $summary,
      'results' => $results,
    ];
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  // ==========================================
  // CALCULATION METHODS
  // ==========================================

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function exam(): BelongsTo
  {
    return $this->belongsTo(Exam::class);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function class(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'class_id');
  }

  public function scopeForExam(Builder $query, int $examId): Builder
  {
    return $query->where('exam_id', $examId);
  }

  // ==========================================
  // REPORT DATA
  // ==========================================

  public function scopeForClass(Builder $query, int $classId): Builder
  {
    return $query->where('class_id', $classId);
  }

  public function scopeForStudent(Builder $query, int $studentId): Builder
  {
    return $query->where('student_id', $studentId);
  }
}
