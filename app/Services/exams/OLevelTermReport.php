<?php

namespace App\Services\exams;

use App\Models\Exam;
use App\Models\GradingScale;
use App\Models\Result;
use App\Models\ResultSummary;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Services\subjects\EnrolmentService;
use Illuminate\Support\Collection;

/**
 * The O-level (lower secondary, competence-based) term report.
 *
 * For each subject it combines the term's continuous assessment (activities
 * of integration and topic scores) with the school's end-of-term
 * assessment, using the 20/80 weights in config/assessment.php, and gives an
 * achievement level A–E with its descriptor. Without an end-of-term
 * assessment the level comes from continuous assessment alone. There are no
 * positions, totals or divisions: the curriculum reports by competence.
 */
class OLevelTermReport
{
  /** Used when a school has no CBC scale of its own (NCDC/UNEB levels). */
  private const FALLBACK_LEVELS = [
    ['grade' => 'A', 'label' => 'Exceptional', 'min' => 80, 'color' => '#10b981',
      'descriptor' => 'Demonstrates an extraordinary level of competency with innovative application'],
    ['grade' => 'B', 'label' => 'Outstanding', 'min' => 65, 'color' => '#3b82f6',
      'descriptor' => 'Demonstrates a high level of competency with effective application'],
    ['grade' => 'C', 'label' => 'Satisfactory', 'min' => 50, 'color' => '#f59e0b',
      'descriptor' => 'Demonstrates adequate competency in familiar situations'],
    ['grade' => 'D', 'label' => 'Basic', 'min' => 35, 'color' => '#f97316',
      'descriptor' => 'Demonstrates a minimum level of competency with basic application'],
    ['grade' => 'E', 'label' => 'Elementary', 'min' => 0, 'color' => '#ef4444',
      'descriptor' => 'Demonstrates below the basic level of competency'],
  ];

  /** The term's O-level exams that feed the report, oldest first. */
  public function examsFor(int $schoolId, int $termId): Collection
  {
    $kinds = array_keys(array_filter(AssessmentRules::TYPES, fn($t) => $t['part'] !== null));

    return Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('term_id', $termId)
      ->whereIn('education_level', ['o_level', 'all'])
      ->where('is_active', true)
      ->whereIn('type', $kinds)
      ->with('subjects:id')
      ->orderBy('end_date')
      ->orderBy('id')
      ->get();
  }

  /** Terms with at least one O-level assessment, newest first, for pickers. */
  public function termsWithAssessments(int $schoolId): Collection
  {
    $kinds = array_keys(array_filter(AssessmentRules::TYPES, fn($t) => $t['part'] !== null));
    $termIds = Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('education_level', ['o_level', 'all'])
      ->where('is_active', true)
      ->whereIn('type', $kinds)
      ->whereNotNull('term_id')
      ->distinct()
      ->pluck('term_id')
      ->merge(\App\Models\TopicScore::withoutGlobalScopes()->where('school_id', $schoolId)->distinct()->pluck('term_id'))
      ->unique();

    return Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('id', $termIds)
      ->orderByDesc('start_date')
      ->get();
  }

  public function build(int $schoolId, int $termId, int $studentId): array
  {
    $school = School::findOrFail($schoolId);
    $term = Term::withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($termId);
    $student = Student::withoutGlobalScopes()->with('class')->where('school_id', $schoolId)->findOrFail($studentId);
    $exams = $this->examsFor($schoolId, $termId);

    return $this->assemble($school, $term, $student, $exams, $this->levels($schoolId));
  }

  /** One report per student in a class, sharing the lookups. */
  public function buildForClass(int $schoolId, int $termId, int $classId): array
  {
    $school = School::findOrFail($schoolId);
    $term = Term::withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($termId);
    $exams = $this->examsFor($schoolId, $termId);
    $levels = $this->levels($schoolId);

    // Learners in the class now who have any score this term.
    $studentIds = Result::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('exam_id', $exams->pluck('id'))
      ->distinct()
      ->pluck('student_id')
      ->merge(\App\Models\TopicScore::withoutGlobalScopes()->where('school_id', $schoolId)->where('term_id', $termId)->distinct()->pluck('student_id'))
      ->unique();

    return Student::withoutGlobalScopes()
      ->with('class')
      ->where('school_id', $schoolId)
      ->where('class_id', $classId)
      ->where('deactivated', false)
      ->whereIn('id', $studentIds)
      ->orderBy('first_name')
      ->orderBy('surname')
      ->get()
      ->map(fn($student) => $this->assemble($school, $term, $student, $exams, $levels))
      ->all();
  }

  private function assemble(School $school, Term $term, Student $student, Collection $exams, array $levels): array
  {
    $weights = AssessmentRules::oLevelWeights();
    $classLevel = (int) ($student->class?->level ?? 0);
    $projectsDue = in_array($classLevel, [13, 14], true);

    $results = Result::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('student_id', $student->id)
      ->whereIn('exam_id', $exams->pluck('id'))
      ->whereNotNull('score')
      ->with('subject')
      ->get();

    // Only subjects the learner takes this year.
    $enrol = app(EnrolmentService::class);
    $map = $enrol->subjectMap((int) $school->id, [$student->id], (string) ($term->academic_year ?: $enrol->currentYear((int) $school->id)));
    $results = $results->filter(fn($r) => $r->subject && EnrolmentService::takes($map, $student->id, (int) $r->subject_id));

    // Topic-by-topic scores (1–3) for the term, by subject.
    $topicScores = app(TopicScoreService::class)->termSummary((int) $school->id, (int) $term->id, [$student->id])[$student->id] ?? [];
    $topicScores = array_filter($topicScores, fn($v, $sid) => EnrolmentService::takes($map, $student->id, (int) $sid), ARRAY_FILTER_USE_BOTH);

    $subjectModels = Subject::withoutGlobalScopes()
      ->whereIn('id', $results->pluck('subject_id')->merge(array_keys($topicScores))->unique())
      ->get()
      ->keyBy('id');
    $resultsBySubject = $results->groupBy('subject_id');

    $examById = $exams->keyBy('id');
    $subjects = [];

    foreach ($subjectModels as $subjectId => $subject) {
      $subjectResults = $resultsBySubject[$subjectId] ?? collect();
      $topics = $topicScores[$subjectId] ?? null;
      $ca = [];
      $project = [];
      $examPiece = null;
      $comment = null;

      foreach ($subjectResults->sortBy(fn($r) => [$examById[$r->exam_id]->end_date?->timestamp ?? 0, $r->exam_id]) as $r) {
        $exam = $examById[$r->exam_id];
        $max = (float) ($exam->subjects->firstWhere('id', $r->subject_id)?->pivot?->max_score ?: $exam->max_score ?: 100);
        $pct = max(0, min(100, (float) $r->score / $max * 100));
        $piece = ['exam' => $exam->name, 'score' => (float) $r->score, 'max' => $max, 'pct' => $pct];

        match (AssessmentRules::part($exam->type)) {
          'ca' => $ca[] = $piece,
          'project' => $project[] = $piece,
          'exam' => $examPiece = $piece, // the latest one counts
          default => null,
        };
        if (filled($r->remarks)) {
          $comment = $r->remarks;
        }
      }

      // The topic average counts as one continuous assessment piece (average / 3).
      $topicPiece = $topics ? [['exam' => 'Topic scores', 'pct' => $topics['average'] / 3 * 100]] : [];
      $caPieces = array_merge($topicPiece, $ca, $project);
      $caPct = $caPieces ? array_sum(array_column($caPieces, 'pct')) / count($caPieces) : null;
      $examPct = $examPiece['pct'] ?? null;

      if ($caPct !== null && $examPct !== null) {
        $final = $caPct * $weights['ca'] + $examPct * $weights['exam'];
      } else {
        $final = $examPct ?? $caPct;
      }
      if ($final === null) {
        continue;
      }

      $level = $this->levelFor($final, $levels);

      $subjects[] = [
        'name' => $subject->name,
        'code' => $subject->code,
        'compulsory' => ($subject->category ?? '') === 'compulsory',
        'subject_id' => (int) $subjectId,
        'ca_count' => count($ca),
        // Each activity/project mark as a % (the card shows them on the 1–3 scale).
        'activities' => array_map(fn($p) => ['name' => $p['exam'], 'pct' => $p['pct']], array_merge($ca, $project)),
        'topics' => $topics ? [
          'average' => round($topics['average'], 1),
          'band' => AssessmentRules::topicBand($topics['average']),
          'count' => $topics['count'],
          'list' => $topics['topics'],
        ] : null,
        'ca_pct' => $caPct,
        'ca_points' => $caPct !== null && $examPct !== null ? $caPct * $weights['ca'] : null,
        'exam_pct' => $examPct,
        'exam_points' => $caPct !== null && $examPct !== null ? $examPct * $weights['exam'] : null,
        'final' => round($final, 1),
        'level' => $level,
        'comment' => $comment,
      ];
    }

    usort($subjects, fn($a, $b) => [$a['compulsory'] ? 0 : 1, $a['name']] <=> [$b['compulsory'] ? 0 : 1, $b['name']]);

    $levelCounts = [];
    foreach ($levels as $l) {
      $levelCounts[$l['grade']] = 0;
    }
    foreach ($subjects as $s) {
      $levelCounts[$s['level']['grade']] = ($levelCounts[$s['level']['grade']] ?? 0) + 1;
    }

    $summary = ResultSummary::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('student_id', $student->id)
      ->whereIn('exam_id', $exams->pluck('id'))
      ->orderByDesc('id')
      ->get();

    $blended = collect($subjects)->contains(fn($s) => $s['ca_points'] !== null);

    return [
      'school' => $school,
      'term' => $term,
      'termLabel' => trim(($term->type ?? 'Term') . ' ' . ($term->academic_year ?? '')),
      'student' => $student,
      'class' => $student->class,
      'subjects' => $subjects,
      'levels' => $levels,
      'levelCounts' => $levelCounts,
      'weights' => $weights,
      'blended' => $blended,
      'projectsDue' => $projectsDue,
      'project' => $projectsDue
        ? app(ProjectService::class)->forStudent((int) $school->id, (int) $student->id, $classLevel, (string) $term->academic_year)
        : null,
      'projectPhases' => config('assessment.o_level.project.phases'),
      'projectLevels' => config('assessment.o_level.project.levels'),
      'projectStages' => config('assessment.o_level.project.stages'),
      'pieces' => $exams->filter(fn($e) => $results->contains('exam_id', $e->id))
        ->map(fn($e) => ['name' => $e->name, 'kind' => AssessmentRules::label($e->type), 'date' => $e->end_date])
        ->values()->all(),
      'classTeacherRemarks' => $summary->firstWhere(fn($s) => filled($s->class_teacher_remarks))?->class_teacher_remarks,
      'headTeacherRemarks' => $summary->firstWhere(fn($s) => filled($s->head_teacher_remarks))?->head_teacher_remarks,
      'generatedAt' => now(),
    ];
  }

  /** The school's A–E levels, highest first. */
  public function levels(int $schoolId): array
  {
    $scale = GradingScale::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('education_level', 'o_level')
      ->where('type', 'cbc')
      ->where('is_active', true)
      ->orderByDesc('is_default')
      ->with('boundaries')
      ->first();

    if (!$scale || $scale->boundaries->isEmpty()) {
      return self::FALLBACK_LEVELS;
    }

    return $scale->boundaries
      ->sortByDesc('min_score')
      ->map(fn($b) => [
        'grade' => $b->grade,
        'label' => $b->grade_label,
        'min' => (float) $b->min_score,
        'color' => $b->color ?: '#6b7280',
        'descriptor' => $b->competency_descriptor,
      ])
      ->values()
      ->all();
  }

  public function levelFor(float $pct, array $levels): array
  {
    foreach ($levels as $level) {
      if (round($pct, 2) >= $level['min']) {
        return $level;
      }
    }
    return end($levels);
  }
}
