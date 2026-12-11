<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use App\Services\subjects\EnrolmentService;
use App\Services\subjects\UnebGrader;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Result extends Model
{
  use HasFactory;

  const STATUSES = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'approved' => 'Approved',
  ];
  protected $fillable = [
    'school_id',
    'exam_id',
    'student_id',
    'subject_id',
    'class_id',
    'score',
    'grade',
    'grade_label',
    'points',
    'color',
    'subject_rank',
    'subject_total_students',
    'status',
    'remarks',
    'entered_by',
    'entered_at',
    'approved_by',
    'approved_at',
  ];
  protected $casts = [
    'score' => 'decimal:2',
    'points' => 'integer',
    'subject_rank' => 'integer',
    'subject_total_students' => 'integer',
    'entered_at' => 'datetime',
    'approved_at' => 'datetime',
  ];

  /**
   * Calculate rankings for all subjects in a class/exam
   */
  public static function calculateAllSubjectRankings(int $examId, int $classId): void
  {
    $subjectIds = self::forExam($examId)
      ->forClass($classId)
      ->distinct()
      ->pluck('subject_id');

    foreach ($subjectIds as $subjectId) {
      self::calculateSubjectRankings($examId, $classId, $subjectId);
    }
  }

  // ==========================================
  // RELATIONSHIPS
  // ==========================================

  /**
   * Calculate and update subject rankings for a class/exam/subject
   */
  public static function calculateSubjectRankings(int $examId, int $classId, int $subjectId): void
  {
    $results = self::forExam($examId)
      ->forClass($classId)
      ->forSubject($subjectId)
      ->withScores()
      ->orderByDesc('score')
      ->get();

    $totalStudents = $results->count();
    $rank = 0;
    $prevScore = null;
    $sameRankCount = 0;

    foreach ($results as $result) {
      if ($result->score !== $prevScore) {
        $rank += $sameRankCount + 1;
        $sameRankCount = 0;
      } else {
        $sameRankCount++;
      }

      $result->update([
        'subject_rank' => $rank,
        'subject_total_students' => $totalStudents,
      ]);

      $prevScore = $result->score;
    }
  }

  /**
   * Bulk save results (for results entry grid)
   */
  public static function bulkSave(int $examId, int $classId, int $subjectId, array $marksData, int $schoolId): array
  {
    $saved = 0;
    $errors = [];
    [$students, $map] = self::roster($examId, $classId);
    $names = $students->keyBy('id');
    $subjectName = Subject::withoutGlobalScopes()->whereKey($subjectId)->value('name') ?? 'this subject';

    $paperMode = self::paperMode($examId, $subjectId);
    $subject = $paperMode ? Subject::withoutGlobalScopes()->find($subjectId) : null;
    $exam = Exam::withoutGlobalScopes()->find($examId);

    DB::beginTransaction();
    try {
      foreach ($marksData as $data) {
        $studentId = $data['student_id'];
        $score = $data['score'] ?? null;
        $papers = null;

        // Paper mode: the subject score is the average of the papers entered.
        if ($paperMode && is_array($data['papers'] ?? null)) {
          $papers = [];
          foreach ($data['papers'] as $no => $value) {
            $no = (int) $no;
            if ($no < 1 || $no > $paperMode || $value === '' || $value === null) {
              continue;
            }
            if (!is_numeric($value) || $value < 0 || $value > 100) {
              $errors[] = "Invalid paper {$no} score for student ID {$studentId}";
              continue 2;
            }
            $papers[$no] = (float) $value;
          }
          $score = $papers ? round(array_sum($papers) / count($papers), 2) : null;
        }

        // Skip if score is empty/null
        if ($score === '' || $score === null) {
          // Delete existing result if score cleared
          self::where('exam_id', $examId)
            ->where('student_id', $studentId)
            ->where('subject_id', $subjectId)
            ->delete();
          continue;
        }

        // Only students who take the subject can get a mark for it.
        if (!EnrolmentService::takes($map, (int) $studentId, $subjectId)) {
          $who = $names->get((int) $studentId);
          $errors[] = ($who ? self::studentName($who) : "Student {$studentId}") . " doesn't take {$subjectName}, so the mark was not saved.";
          continue;
        }

        // Validate score against what the exam is out of (papers are out of 100).
        $outOf = $paperMode ? 100.0 : (float) ($exam?->max_score ?: 100);
        if (!is_numeric($score) || $score < 0 || $score > $outOf) {
          $who = isset($names[$studentId]) ? self::studentName($names[$studentId]) : "learner {$studentId}";
          $errors[] = "{$who}'s mark must be between 0 and " . rtrim(rtrim(number_format($outOf, 2), '0'), '.') . '.';
          continue;
        }

        // Update or create result
        $result = self::updateOrCreate(
          [
            'exam_id' => $examId,
            'student_id' => $studentId,
            'subject_id' => $subjectId,
          ],
          [
            'school_id' => $schoolId,
            'class_id' => $classId,
            'score' => $score,
            'remarks' => $data['remarks'] ?? null,
            'status' => 'draft',
          ]
        );

        if ($papers !== null) {
          self::applyPapers($result, $papers, $subject, $paperMode);
        }

        $saved++;
      }

      // Calculate rankings after bulk save
      self::calculateSubjectRankings($examId, $classId, $subjectId);

      DB::commit();

      return [
        'success' => true,
        'saved' => $saved,
        'errors' => $errors,
      ];
    } catch (Exception $e) {
      DB::rollBack();
      return [
        'success' => false,
        'saved' => 0,
        'errors' => [$e->getMessage()],
      ];
    }
  }

  /**
   * Number of papers to enter for this exam and subject, or 0 when the subject
   * takes a single mark. Only A-level subjects with two or more papers use papers.
   */
  public static function paperMode(int $examId, int $subjectId): int
  {
    $level = Exam::withoutGlobalScopes()->whereKey($examId)->value('education_level');
    if ($level !== 'a_level') {
      return 0;
    }
    $subject = Subject::withoutGlobalScopes()->select('papers_count', 'is_subsidiary')->find($subjectId);
    $count = (int) ($subject?->papers_count ?? 1);

    return ($subject && !$subject->is_subsidiary && $count > 1) ? $count : 0;
  }

  /** Colours for the UNEB letters, matching the A-level principal scale. */
  public const UNEB_COLORS = [
    'A' => '#16a34a', 'B' => '#22c55e', 'C' => '#0ea5e9', 'D' => '#6366f1',
    'E' => '#f59e0b', 'O' => '#f97316', 'F' => '#ef4444',
  ];

  /**
   * Store the paper marks and set the subject letter from the UNEB rules.
   * With papers still missing the grade stays empty.
   *
   * @param array<int, float> $papers paper_no => score
   */
  protected static function applyPapers(self $result, array $papers, ?Subject $subject, int $papersCount): void
  {
    $outcome = UnebGrader::grade($papers, $papersCount, false, ($subject?->type ?? null) === 'science');

    ResultPaper::where('result_id', $result->id)->whereNotIn('paper_no', array_keys($papers))->delete();
    foreach ($outcome['papers'] as $no => $paper) {
      ResultPaper::updateOrCreate(
        ['result_id' => $result->id, 'paper_no' => $no],
        ['school_id' => $result->school_id, 'score' => $paper['score'], 'paper_grade' => $paper['grade']]
      );
    }

    $result->forceFill([
      'grade' => $outcome['grade'],
      'grade_label' => $outcome['label'],
      'points' => $outcome['points'],
      'color' => $outcome['grade'] ? (self::UNEB_COLORS[$outcome['grade']] ?? null) : '#94a3b8',
    ])->saveQuietly();
  }

  /**
   * Get results entry data for a class/exam/subject
   */
  public static function getMarksEntryData(int $examId, int $classId, int $subjectId): array
  {
    [$students, $map] = self::roster($examId, $classId);

    // Get existing results
    $paperMode = self::paperMode($examId, $subjectId);
    $existingResults = self::forExam($examId)
      ->forClass($classId)
      ->forSubject($subjectId)
      ->when($paperMode, fn($q) => $q->with('papers'))
      ->get()
      ->keyBy('student_id');

    $data = [];
    foreach ($students as $student) {
      $result = $existingResults->get($student->id);
      $takes = EnrolmentService::takes($map, $student->id, $subjectId);

      // Students who don't take the subject only show when they already have a mark.
      if (!$takes && !$result) {
        continue;
      }

      $data[] = [
        'student_id' => $student->id,
        'student_name' => self::studentName($student),
        'admission_no' => $student->admission_number ?? $student->id,
        'student_code' => $student->student_code,
        'score' => $result?->score,
        'grade' => $result?->grade,
        'grade_label' => $result?->grade_label,
        'points' => $result?->points,
        'color' => $result?->color,
        'rank' => $result?->subject_rank,
        'total_students' => $result?->subject_total_students,
        'remarks' => $result?->remarks,
        'status' => $result?->status ?? 'draft',
        'enrolment' => $takes ? 'taking' : (EnrolmentService::dropped($map, $student->id, $subjectId) ? 'dropped' : 'not_taking'),
        'papers' => $paperMode
          ? collect(range(1, $paperMode))->mapWithKeys(function ($no) use ($result) {
            $paper = $result?->papers->firstWhere('paper_no', $no);
            return [$no => $paper ? ['score' => (float) $paper->score, 'grade' => $paper->paper_label] : null];
          })->all()
          : null,
      ];
    }

    return $data;
  }

  /**
   * Active students in the class plus who takes what in the exam's year.
   *
   * @return array{0: \Illuminate\Support\Collection, 1: array}
   */
  public static function roster(int $examId, int $classId): array
  {
    $students = Student::where('class_id', $classId)
      ->where('deactivated', 0)
      ->orderBy('first_name')
      ->get();

    $exam = Exam::find($examId);
    $service = app(EnrolmentService::class);
    $schoolId = (int) ($exam?->school_id ?? Auth::user()?->school_id);
    $year = (string) ($exam?->academic_year ?: $service->currentYear($schoolId));
    $map = $service->subjectMap($schoolId, $students->pluck('id')->all(), $year);

    return [$students, $map];
  }

  /** How many of the class take the subject. */
  public static function enrolledCount(array $map, int $subjectId): int
  {
    $n = 0;
    foreach (array_keys($map) as $studentId) {
      if (EnrolmentService::takes($map, $studentId, $subjectId)) {
        $n++;
      }
    }

    return $n;
  }

  public static function studentName($student): string
  {
    return trim(preg_replace('/\s+/', ' ', $student->first_name . ' ' . ($student->other_names ?? '') . ' ' . $student->surname));
  }

  /**
   * Get subject statistics for a class/exam
   */
  public static function getSubjectStats(int $examId, int $classId, int $subjectId): array
  {
    $results = self::forExam($examId)
      ->forClass($classId)
      ->forSubject($subjectId)
      ->withScores()
      ->get();

    [, $map] = self::roster($examId, $classId);
    $enrolled = self::enrolledCount($map, $subjectId);
    // Only learners on the class list now count: marks stored for the class by
    // learners who have since moved class stay out of the figures.
    $results = $results->filter(fn($r) => isset($map[(int) $r->student_id]))->values();
    // Only marks for students who take the subject count towards progress.
    $enteredTaking = $results->filter(fn($r) => EnrolmentService::takes($map, (int) $r->student_id, $subjectId))->count();

    if ($results->isEmpty()) {
      return [
        'total_students' => $enrolled,
        'entered' => 0,
        'pending' => $enrolled,
        'highest' => null,
        'lowest' => null,
        'average' => null,
        'pass_count' => 0,
        'fail_count' => 0,
        'pass_rate' => 0,
      ];
    }

    $scores = $results->pluck('score');
    $exam = Exam::find($examId);
    $passScore = $exam?->pass_score ?? 40;

    $passCount = $results->where('score', '>=', $passScore)->count();
    $totalWithScores = $results->count();

    return [
      'total_students' => $enrolled,
      'entered' => $enteredTaking,
      'pending' => max(0, $enrolled - $enteredTaking),
      'highest' => $scores->max(),
      'lowest' => $scores->min(),
      'average' => round($scores->avg(), 2),
      'pass_count' => $passCount,
      'fail_count' => $totalWithScores - $passCount,
      'pass_rate' => $totalWithScores > 0 ? round(($passCount / $totalWithScores) * 100, 1) : 0,
    ];
  }

  /**
   * Get grade distribution for a class/exam/subject
   */
  public static function getGradeDistribution(int $examId, int $classId, int $subjectId): array
  {
    return self::forExam($examId)
      ->forClass($classId)
      ->forSubject($subjectId)
      ->withScores()
      ->select('grade', DB::raw('COUNT(*) as count'))
      ->groupBy('grade')
      ->orderBy('grade')
      ->pluck('count', 'grade')
      ->toArray();
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);

    // Auto-calculate grade when score changes
    static::saving(function ($result) {
      if ($result->isDirty('score') && $result->score !== null) {
        $result->calculateGrade();
      }

      // Set entered_by and entered_at on first save
      if (!$result->exists && !$result->entered_by) {
        $result->entered_by = Auth::id();
        $result->entered_at = now();
      }
    });
  }

  /**
   * Calculate and set grade based on score
   */
  public function calculateGrade(): void
  {
    if ($this->score === null) {
      $this->grade = null;
      $this->grade_label = null;
      $this->points = null;
      $this->color = null;
      return;
    }

    // An O-level activity of integration gets a descriptor, not a grade:
    // A–E belongs to the term's 100% total (UNEB format).
    if ($this->exam && \App\Services\exams\AssessmentRules::isActivity($this->exam->education_level, $this->exam->type)) {
      $label = \App\Services\exams\AssessmentRules::activityDescriptor((float) $this->score);
      $this->grade = null;
      $this->grade_label = $label;
      $this->points = null;
      $this->color = ['Outstanding' => '#16a34a', 'Moderate' => '#0ea5e9', 'Basic' => '#f59e0b'][$label] ?? '#94a3b8';
      return;
    }

    // Get grading scale from exam or default for education level
    $gradingScale = $this->getGradingScale();

    if (!$gradingScale) {
      return;
    }

    // Scales are in percent: a mark out of 20 is graded on its share of 20.
    $gradeData = $gradingScale->calculateGrade($this->percentage());

    if ($gradeData) {
      $this->grade = $gradeData['grade'];
      $this->grade_label = $gradeData['label'];
      // The new curriculum has levels only; points would feed old-style aggregates.
      $this->points = $gradingScale->isCompetencyBased() ? null : $gradeData['points'];
      $this->color = $gradeData['color'];
    }
  }

  /**
   * The mark as a percentage of what it was out of: the exam's maximum, or
   * 100 for A-level subjects marked paper by paper (papers are out of 100).
   */
  public function percentage(): ?float
  {
    if ($this->score === null) {
      return null;
    }
    $exam = $this->exam;
    $outOf = self::outOf($exam, (int) $this->subject_id);

    return round((float) $this->score / $outOf * 100, 2);
  }

  /** What a mark in this exam and subject is out of. */
  public static function outOf(?Exam $exam, int $subjectId): float
  {
    if (!$exam) {
      return 100.0;
    }
    if (self::paperMode((int) $exam->id, $subjectId)) {
      return 100.0;
    }
    $max = (float) $exam->max_score;

    return $max > 0 ? $max : 100.0;
  }

  // ==========================================
  // SCOPES
  // ==========================================

  /**
   * Get the grading scale for this result
   */
  protected function getGradingScale(): ?GradingScale
  {
    // A-level subsidiaries (GP, Sub-Math, Sub-ICT) use their own scale: O = 1 point, F = 0.
    if ($this->exam && $this->exam->education_level === 'a_level') {
      $isSubsidiary = (bool) Subject::withoutGlobalScopes()->whereKey($this->subject_id)->value('is_subsidiary');
      if ($isSubsidiary) {
        $subsidiary = GradingScale::withoutGlobalScopes()
          ->where('school_id', $this->school_id ?: $this->exam->school_id)
          ->where('education_level', 'a_level')
          ->where('code', 'ALEVEL_SUB')
          ->where('is_active', true)
          ->first();
        if ($subsidiary) {
          return $subsidiary;
        }
      }
    }

    // First try exam's assigned grading scale
    if ($this->exam && $this->exam->grading_scale_id) {
      return $this->exam->gradingScale;
    }

    // Otherwise get default for education level
    if ($this->exam) {
      return GradingScale::getDefaultForLevel(
        $this->school_id,
        $this->exam->education_level
      );
    }

    return null;
  }

  public function papers(): HasMany
  {
    return $this->hasMany(ResultPaper::class)->orderBy('paper_no');
  }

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

  public function subject(): BelongsTo
  {
    return $this->belongsTo(Subject::class);
  }

  public function class(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'class_id');
  }

  // ==========================================
  // GRADE CALCULATION
  // ==========================================

  public function enteredByUser(): BelongsTo
  {
    return $this->belongsTo(User::class, 'entered_by');
  }

  public function approvedByUser(): BelongsTo
  {
    return $this->belongsTo(User::class, 'approved_by');
  }

  // ==========================================
  // RANKING METHODS
  // ==========================================

  public function scopeForExam(Builder $query, int $examId): Builder
  {
    return $query->where('exam_id', $examId);
  }

  public function scopeForClass(Builder $query, int $classId): Builder
  {
    return $query->where('class_id', $classId);
  }

  // ==========================================
  // BULK OPERATIONS
  // ==========================================

  public function scopeForSubject(Builder $query, int $subjectId): Builder
  {
    return $query->where('subject_id', $subjectId);
  }

  public function scopeForStudent(Builder $query, int $studentId): Builder
  {
    return $query->where('student_id', $studentId);
  }

  // ==========================================
  // STATISTICS
  // ==========================================

  public function scopeWithScores(Builder $query): Builder
  {
    return $query->whereNotNull('score');
  }

  public function scopeStatus(Builder $query, string $status): Builder
  {
    return $query->where('status', $status);
  }
}
