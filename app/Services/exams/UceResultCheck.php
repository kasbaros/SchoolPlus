<?php

namespace App\Services\exams;

use App\Models\Exam;
use App\Models\Result;
use App\Models\Term;

/**
 * Which UCE result each candidate is heading for, from what the school has
 * recorded so far. UNEB's rules (config/assessment.php, o_level.uce):
 *  - Result 2 (not graded): a compulsory subject missing, fewer than 8
 *    subjects, or CA/project scores missing.
 *  - Result 3: E in every subject.
 *  - Result 1: at least a D in one subject, with everything submitted.
 *
 * A subject's likely level blends its CA so far with the latest end-of-term
 * assessment or mock (20/80), or uses whichever exists. It is an early
 * warning, not UNEB's grade: the real level comes from UNEB's exam.
 */
class UceResultCheck
{
  public const STATUSES = [
    'result1' => ['label' => 'On track for Result 1', 'pill' => 'on'],
    'result2' => ['label' => 'At risk of Result 2', 'pill' => 'bad'],
    'result3' => ['label' => 'At risk of Result 3', 'pill' => 'warn'],
    'unknown' => ['label' => "Can't tell yet", 'pill' => 'off'],
  ];

  public function __construct(private OLevelTermReport $reports)
  {
  }

  /** Adds 'check' to every row of UnebCaService::gather() output. */
  public function apply(int $schoolId, array $data): array
  {
    $rules = config('assessment.o_level.uce');
    $weights = AssessmentRules::oLevelWeights();
    $levels = $this->reports->levels($schoolId);
    $passRank = array_search($rules['pass_level'] ?? 'D', array_column($levels, 'grade'), true);
    $lowest = end($levels)['grade'];

    $exams = $this->latestExamScores($schoolId, $data);

    foreach ($data['rows'] as &$row) {
      $sid = $row['student']->id;
      $reasons = [];
      $warnings = [];
      $subjectLevels = [];

      foreach ($row['subjects'] as $subjectId => &$entry) {
        $exam = $exams[$sid][$subjectId] ?? null;
        $ca = $entry['ca_pct'];
        $pct = ($ca !== null && $exam !== null)
          ? $ca * $weights['ca'] + $exam * $weights['exam']
          : ($exam ?? $ca);
        $entry['exam_pct'] = $exam;
        $entry['likely_pct'] = $pct;
        $entry['likely_level'] = $pct !== null ? $this->reports->levelFor($pct, $levels) : null;
        if ($entry['likely_level']) {
          $subjectLevels[$entry['subject']->name] = $entry['likely_level']['grade'];
        }
      }
      unset($entry);

      // Result 2 conditions.
      $count = count($row['subjects']);
      $missingCore = array_diff($data['compulsory'], array_keys($row['subjects']));
      if ($missingCore) {
        $names = collect($data['compulsory_names'] ?? [])->only($missingCore)->implode(', ');
        $reasons[] = 'Not taking compulsory ' . ($names ?: count($missingCore) . ' subject(s)');
      }
      if ($count < $rules['min_subjects']) {
        $reasons[] = "Only {$count} subjects; UNEB needs at least {$rules['min_subjects']}";
      }
      $noCa = collect($row['subjects'])->filter(fn($e) => $e['missing'])->count();
      if ($noCa) {
        $reasons[] = "CA missing in {$noCa} " . str('subject')->plural($noCa);
      }
      if ($row['project']?->achievement === null) {
        $reasons[] = $row['project'] ? 'Project not fully scored' : 'No project recorded';
      }

      if ($count > $rules['max_subjects']) {
        $warnings[] = "Taking {$count} subjects; UNEB registers {$rules['min_subjects']} or {$rules['max_subjects']}, so choose which to register";
      }
      if (!$row['subjectsSet']) {
        $warnings[] = 'Subjects not set up for this year; assuming the compulsory ones';
      }

      if ($reasons) {
        $status = 'result2';
      } elseif (!$subjectLevels) {
        $status = 'unknown';
        $warnings[] = 'No marks yet to judge subject levels';
      } elseif (collect($subjectLevels)->every(fn($g) => $g === $lowest)) {
        $status = 'result3';
        $reasons[] = "{$lowest} in every subject so far";
      } elseif (collect($subjectLevels)->contains(fn($g) => array_search($g, array_column($levels, 'grade'), true) <= $passRank)) {
        $status = 'result1';
      } else {
        $status = 'unknown';
      }

      $row['check'] = [
        'status' => $status,
        'label' => self::STATUSES[$status]['label'],
        'pill' => self::STATUSES[$status]['pill'],
        'reasons' => $reasons,
        'warnings' => $warnings,
        'levels' => $subjectLevels,
      ];
    }
    unset($row);

    $data['resultCounts'] = collect($data['rows'])->countBy(fn($r) => $r['check']['status'])->all();

    return $data;
  }

  /** Latest end-of-term assessment or mock %, per learner and subject, over S3–S4. */
  private function latestExamScores(int $schoolId, array $data): array
  {
    $termIds = Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('academic_year', [$data['cohort'], (string) ((int) $data['cohort'] + 1)])
      ->pluck('id');

    $kinds = array_keys(array_filter(AssessmentRules::TYPES, fn($t) => $t['part'] === 'exam'));
    $exams = Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('term_id', $termIds)
      ->whereIn('type', $kinds)
      ->where('is_active', true)
      ->with('subjects:id')
      ->orderBy('end_date')
      ->get()
      ->keyBy('id');

    $out = [];
    $ids = collect($data['rows'])->pluck('student.id');
    Result::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('exam_id', $exams->keys())
      ->whereIn('student_id', $ids)
      ->whereNotNull('score')
      ->get(['exam_id', 'student_id', 'subject_id', 'score'])
      ->sortBy(fn($r) => [$exams[$r->exam_id]->end_date?->timestamp ?? 0, $r->exam_id])
      ->each(function ($r) use (&$out, $exams) {
        $exam = $exams[$r->exam_id];
        $max = (float) ($exam->subjects->firstWhere('id', $r->subject_id)?->pivot?->max_score ?: $exam->max_score ?: 100);
        $out[$r->student_id][$r->subject_id] = max(0, min(100, $r->score / $max * 100)); // later ones overwrite
      });

    return $out;
  }
}
