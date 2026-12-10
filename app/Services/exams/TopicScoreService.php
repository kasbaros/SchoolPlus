<?php

namespace App\Services\exams;

use App\Models\AssessmentTopic;
use App\Models\Classes;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TopicScore;
use App\Services\subjects\EnrolmentService;
use Illuminate\Support\Collection;

/**
 * O-level topic-by-topic continuous assessment: the topics a school teaches
 * per subject, class and term, and each learner's 1–3 score on them.
 */
class TopicScoreService
{
  public function __construct(private EnrolmentService $enrol)
  {
  }

  /** S1–S4 classes, in order. */
  public function classes(int $schoolId): Collection
  {
    return Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('active', true)
      ->whereBetween('level', [11, 14])
      ->withCount(['students' => fn($q) => $q->where('deactivated', false)])
      ->orderBy('level')
      ->orderBy('name')
      ->get();
  }

  /** O-level subjects, compulsory first. */
  public function subjects(int $schoolId): Collection
  {
    return Subject::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('is_active', true)
      ->whereIn('education_level', ['o_level', 'all'])
      ->orderByRaw("CASE WHEN category = 'compulsory' THEN 0 ELSE 1 END")
      ->orderBy('name')
      ->get();
  }

  /** Terms of the current and previous academic year, newest first. */
  public function terms(int $schoolId): Collection
  {
    return Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('start_date', '<=', now()->addMonths(1))
      ->orderByDesc('start_date')
      ->limit(6)
      ->get();
  }

  public function topics(int $schoolId, int $subjectId, int $classLevel, int $termNumber): Collection
  {
    return AssessmentTopic::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('subject_id', $subjectId)
      ->where('class_level', $classLevel)
      ->where('term_number', $termNumber)
      ->orderBy('sort_order')
      ->orderBy('id')
      ->get();
  }

  /** Learners in the class who take the subject this year. */
  public function learners(int $schoolId, Classes $class, int $subjectId, string $year): Collection
  {
    $students = Student::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('class_id', $class->id)
      ->where('deactivated', false)
      ->orderBy('first_name')
      ->orderBy('surname')
      ->get(['id', 'first_name', 'surname', 'student_code']);

    $map = $this->enrol->subjectMap($schoolId, $students->pluck('id')->all(), $year);

    return $students->filter(fn($s) => EnrolmentService::takes($map, (int) $s->id, $subjectId))->values();
  }

  /** [student_id][topic_id] => score for the given topics and term. */
  public function grid(int $schoolId, Collection $topicIds, int $termId): array
  {
    $grid = [];
    TopicScore::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('term_id', $termId)
      ->whereIn('topic_id', $topicIds)
      ->get(['topic_id', 'student_id', 'score'])
      ->each(function ($row) use (&$grid) {
        $grid[$row->student_id][$row->topic_id] = (int) $row->score;
      });

    return $grid;
  }

  /**
   * Each learner's topic scores in a term, by subject:
   * [student_id][subject_id] => ['average' => 2.4, 'count' => 5, 'topics' => [[name, score], ...]]
   */
  public function termSummary(int $schoolId, int $termId, array $studentIds): array
  {
    if (!$studentIds) {
      return [];
    }

    $rows = TopicScore::withoutGlobalScopes()
      ->from('topic_scores as ts')
      ->join('assessment_topics as t', 't.id', '=', 'ts.topic_id')
      ->where('ts.school_id', $schoolId)
      ->where('ts.term_id', $termId)
      ->whereIn('ts.student_id', $studentIds)
      ->orderBy('t.sort_order')
      ->orderBy('t.id')
      ->get(['ts.student_id', 't.subject_id', 't.name', 'ts.score']);

    $out = [];
    foreach ($rows as $row) {
      $out[$row->student_id][$row->subject_id]['topics'][] = ['name' => $row->name, 'score' => (int) $row->score];
    }
    foreach ($out as &$subjects) {
      foreach ($subjects as &$entry) {
        $scores = array_column($entry['topics'], 'score');
        $entry['count'] = count($scores);
        $entry['average'] = array_sum($scores) / count($scores);
      }
    }

    return $out;
  }
}
