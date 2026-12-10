<?php

namespace App\Services\exams;

use App\Models\Classes;
use App\Models\Exam;
use App\Models\LearnerProject;
use App\Models\Result;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\TopicScore;
use App\Services\subjects\EnrolmentService;
use Illuminate\Support\Collection;

/**
 * Everything a school sends UNEB for a UCE cohort's school-based assessment:
 * per subject, the activity-of-integration and topic scores for each of the
 * five CA terms (S3 terms 1–3, S4 terms 1–2), and each learner's project
 * achievement. Also lists what is still missing.
 *
 * UNEB's portal layout isn't published, so this gathers the figures; the
 * export lays them out for copying into the portal or its offline tool.
 */
class UnebCaService
{
  /** The five CA terms, as [S-level label, offset from the S3 year, term number]. */
  public const CA_TERMS = [
    ['S3 T1', 0, 1],
    ['S3 T2', 0, 2],
    ['S3 T3', 0, 3],
    ['S4 T1', 1, 1],
    ['S4 T2', 1, 2],
  ];

  public function __construct(private EnrolmentService $enrol, private ProjectService $projects)
  {
  }

  public function gather(int $schoolId, Classes $class): array
  {
    $school = School::findOrFail($schoolId);
    $year = $this->projects->currentYear($schoolId);
    $cohort = ProjectService::cohortYear((int) $class->level, $year);
    abort_unless($cohort, 422, 'UNEB continuous assessment is for S3 and S4.');

    // The five CA terms, matched to this school's term records.
    $schoolTerms = Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('academic_year', [$cohort, (string) ((int) $cohort + 1)])
      ->get();
    $terms = [];
    foreach (self::CA_TERMS as [$label, $offset, $number]) {
      $t = $schoolTerms->first(fn($t) => (string) $t->academic_year === (string) ((int) $cohort + $offset)
        && AssessmentRules::termNumber($t->type) === $number);
      $terms[$label] = [
        'label' => $label,
        'term' => $t,
        'name' => $t ? trim($t->type . ' ' . $t->academic_year) : ((int) $cohort + $offset) . ' term ' . $number,
        'started' => $t && $t->start_date && \Carbon\Carbon::parse($t->start_date)->lte(now()),
      ];
    }
    $termIds = collect($terms)->pluck('term.id')->filter()->values();
    $labelByTermId = collect($terms)->filter(fn($t) => $t['term'])->mapWithKeys(fn($t, $label) => [$t['term']->id => $label])->all();

    $learners = Student::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('class_id', $class->id)
      ->where('deactivated', false)
      ->orderBy('first_name')
      ->orderBy('surname')
      ->get(['id', 'first_name', 'other_names', 'surname', 'student_code', 'gender', 'LIN']);
    $ids = $learners->pluck('id')->all();

    $subjects = Subject::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('education_level', ['o_level', 'all'])
      ->get()
      ->keyBy('id');

    // Activity-of-integration marks, as a percentage per learner/subject/term.
    $aoi = [];
    $aoiExams = Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('term_id', $termIds)
      ->whereIn('type', ['activity_of_integration', 'assessment'])
      ->where('is_active', true)
      ->with('subjects:id')
      ->get()
      ->keyBy('id');
    Result::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('exam_id', $aoiExams->keys())
      ->whereIn('student_id', $ids)
      ->whereNotNull('score')
      ->get(['exam_id', 'student_id', 'subject_id', 'score'])
      ->each(function ($r) use (&$aoi, $aoiExams, $labelByTermId) {
        $exam = $aoiExams[$r->exam_id];
        $max = (float) ($exam->subjects->firstWhere('id', $r->subject_id)?->pivot?->max_score ?: $exam->max_score ?: 100);
        $aoi[$r->student_id][$r->subject_id][$labelByTermId[$exam->term_id]][] = max(0, min(100, $r->score / $max * 100));
      });

    // Topic scores (1–3), averaged per learner/subject/term.
    $topics = [];
    TopicScore::withoutGlobalScopes()
      ->from('topic_scores as ts')
      ->join('assessment_topics as t', 't.id', '=', 'ts.topic_id')
      ->where('ts.school_id', $schoolId)
      ->whereIn('ts.term_id', $termIds)
      ->whereIn('ts.student_id', $ids)
      ->get(['ts.student_id', 'ts.term_id', 't.subject_id', 'ts.score'])
      ->each(function ($r) use (&$topics, $labelByTermId) {
        $topics[$r->student_id][$r->subject_id][$labelByTermId[$r->term_id]][] = (int) $r->score;
      });

    $projects = LearnerProject::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('cohort_year', $cohort)
      ->whereIn('student_id', $ids)
      ->get()
      ->keyBy('student_id');

    $map = $this->enrol->subjectMap($schoolId, $ids, $year);
    // In S3–S4 only UCE's core subjects are compulsory; the rest are electives.
    $coreCodes = array_map('strtoupper', config('assessment.o_level.uce.compulsory', []));
    $compulsory = $subjects->filter(fn($s) => in_array(strtoupper((string) $s->code), $coreCodes, true) && $s->is_active)->keys()->all();

    $rows = [];
    $gaps = [];
    foreach ($learners as $l) {
      $entry = $map[$l->id] ?? ['set' => false, 'active' => [], 'dropped' => []];
      $taken = array_keys($entry['active']);
      $withData = array_unique(array_merge(array_keys($aoi[$l->id] ?? []), array_keys($topics[$l->id] ?? [])));
      $subjectIds = array_values(array_diff(
        array_unique(array_merge($compulsory, $taken, $withData)),
        array_keys($entry['dropped'])
      ));
      $subjectIds = array_values(array_filter($subjectIds, fn($id) => isset($subjects[$id])));
      usort($subjectIds, fn($a, $b) => [in_array($a, $compulsory, true) ? 0 : 1, $subjects[$a]->name]
        <=> [in_array($b, $compulsory, true) ? 0 : 1, $subjects[$b]->name]);

      $name = trim(implode(' ', array_filter([$l->first_name, $l->other_names, $l->surname])));
      $bySubject = [];
      $complete = 0;

      foreach ($subjectIds as $sid) {
        $perTerm = [];
        $termPcts = [];
        $missing = [];
        foreach ($terms as $label => $t) {
          $a = $aoi[$l->id][$sid][$label] ?? null;
          $tp = $topics[$l->id][$sid][$label] ?? null;
          $aoiPct = $a ? array_sum($a) / count($a) : null;
          $topicAvg = $tp ? array_sum($tp) / count($tp) : null;
          $parts = array_filter([$aoiPct, $topicAvg !== null ? $topicAvg / 3 * 100 : null], fn($v) => $v !== null);
          $termPct = $parts ? array_sum($parts) / count($parts) : null;
          if ($termPct !== null) {
            $termPcts[] = $termPct;
          } elseif ($t['started']) {
            $missing[] = $label;
          }
          $perTerm[$label] = ['aoi' => $aoiPct, 'topics' => $topicAvg, 'pct' => $termPct];
        }
        $caPct = $termPcts ? array_sum($termPcts) / count($termPcts) : null;
        $weight = AssessmentRules::oLevelWeights()['ca_pct'];

        if (!$missing && $caPct !== null) {
          $complete++;
        }
        foreach ($missing as $label) {
          $gaps[] = ['learner' => $name, 'code' => $l->student_code, 'subject' => $subjects[$sid]->name, 'what' => "No CA for {$label} ({$terms[$label]['name']})"];
        }

        $bySubject[$sid] = [
          'subject' => $subjects[$sid],
          'terms' => $perTerm,
          'ca_pct' => $caPct,
          'ca_out_of' => $caPct !== null ? $caPct * $weight / 100 : null,
          'missing' => $missing,
        ];
      }

      // For the page: this learner's gaps in a few lines.
      $byTerm = [];
      foreach ($bySubject as $subjectRow) {
        foreach ($subjectRow['missing'] as $label) {
          $byTerm[$label][] = $subjectRow['subject']->name;
        }
      }
      $summary = [];
      foreach ($byTerm as $label => $names) {
        $summary[] = count($names) === count($bySubject)
          ? "No CA for {$label} in any subject"
          : "No CA for {$label}: " . implode(', ', $names);
      }

      $project = $projects[$l->id] ?? null;
      if (!$project || $project->achievement === null) {
        $summary[] = $project ? 'Project not fully scored' : 'No project recorded';
        $gaps[] = ['learner' => $name, 'code' => $l->student_code, 'subject' => 'Project', 'what' => $project ? 'Project not fully scored' : 'No project recorded'];
      }

      $rows[] = [
        'student' => $l,
        'name' => $name,
        'subjects' => $bySubject,
        'complete' => $complete,
        'project' => $project,
        'gapSummary' => $summary,
        'subjectsSet' => $entry['set'],
      ];
    }

    return [
      'school' => $school,
      'class' => $class,
      'cohort' => $cohort,
      'year' => $year,
      'terms' => $terms,
      'rows' => $rows,
      'subjects' => collect($rows)->flatMap(fn($r) => array_keys($r['subjects']))->unique()
        ->map(fn($id) => $subjects[$id])
        ->sortBy(fn($s) => [in_array($s->id, $compulsory, true) ? 0 : 1, $s->name])->values(),
      'compulsory' => $compulsory,
      'compulsory_names' => $subjects->only($compulsory)->map(fn($s) => $s->name)->all(),
      'gaps' => $gaps,
      'caWeight' => AssessmentRules::oLevelWeights()['ca_pct'],
    ];
  }

  /** S3 and S4 classes. */
  public function classes(int $schoolId): Collection
  {
    return $this->projects->classes($schoolId);
  }
}
