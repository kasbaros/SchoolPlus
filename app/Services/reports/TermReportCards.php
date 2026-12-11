<?php

namespace App\Services\reports;

use App\Models\Classes;
use App\Models\Exam;
use App\Models\GradingScale;
use App\Models\ReportCardIssue;
use App\Models\ReportCardRemark;
use App\Models\Result;
use App\Models\ResultSummary;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Services\exams\AssessmentRules;
use App\Services\exams\ExamWeights;
use App\Services\exams\OLevelTermReport;
use App\Services\subjects\EnrolmentService;
use App\Services\subjects\UnebGrader;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Term report cards for every level, one shape for all of them.
 *
 * Each card has the shared parts (school, learner, attendance, comments,
 * next term, fees balance, verification) and a level part:
 *  - o_level: activities on the 1–3 scale, CA out of 20, end of term out of
 *    80, total, A–E level and descriptor; no positions.
 *  - a_level: papers under each subject with their D1–F9 grades, the subject
 *    letter and points; principal and subsidiary subjects apart.
 *  - primary: each exam of the term, the final mark, D1–F9 grade, the
 *    aggregate of the four core subjects, division and position.
 */
class TermReportCards
{
  /** PLE core subjects, by code. */
  private const PRIMARY_CORE = ['ENG', 'MTC', 'MAT', 'MATH', 'SCI', 'SST'];

  private const PRIMARY_SCALE = [
    ['grade' => 'D1', 'label' => 'Distinction', 'min' => 90, 'points' => 1],
    ['grade' => 'D2', 'label' => 'Distinction', 'min' => 80, 'points' => 2],
    ['grade' => 'C3', 'label' => 'Credit', 'min' => 70, 'points' => 3],
    ['grade' => 'C4', 'label' => 'Credit', 'min' => 60, 'points' => 4],
    ['grade' => 'C5', 'label' => 'Credit', 'min' => 55, 'points' => 5],
    ['grade' => 'C6', 'label' => 'Credit', 'min' => 50, 'points' => 6],
    ['grade' => 'P7', 'label' => 'Pass', 'min' => 45, 'points' => 7],
    ['grade' => 'P8', 'label' => 'Pass', 'min' => 40, 'points' => 8],
    ['grade' => 'F9', 'label' => 'Fail', 'min' => 0, 'points' => 9],
  ];

  public function __construct(private OLevelTermReport $oLevel, private EnrolmentService $enrol)
  {
  }

  /** Terms that have any marks, newest first. */
  public function terms(int $schoolId): Collection
  {
    $withMarks = Exam::withoutGlobalScopes()->where('school_id', $schoolId)->whereNotNull('term_id')->distinct()->pluck('term_id')
      ->unique();

    return Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where(fn($q) => $q->whereIn('id', $withMarks)->orWhere('is_current', true))
      ->orderByDesc('start_date')
      ->get();
  }

  public function classes(int $schoolId): Collection
  {
    return Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where(fn($q) => $q->where('active', true)->orWhereNull('active'))
      ->whereBetween('level', [4, 16])
      ->withCount(['students' => fn($q) => $q->where('deactivated', false)])
      ->orderBy('level')
      ->orderBy('name')
      ->get();
  }

  public static function levelOf(?Classes $class): ?string
  {
    return AssessmentRules::levelForClassLevel($class ? (int) $class->level : null);
  }

  /** One learner's card (positions need the class, so the class is worked out too when they show). */
  public function card(int $schoolId, int $termId, int $studentId): array
  {
    $student = Student::withoutGlobalScopes()->with('class')->where('school_id', $schoolId)->findOrFail($studentId);
    $cards = $this->classCards($schoolId, $termId, (int) $student->class_id, [$studentId], true);

    return $cards[0];
  }

  /**
   * Cards for a class. $only limits which learners come back (ranking still
   * uses the whole class). With $withEmpty, learners with no marks get a card too.
   */
  public function classCards(int $schoolId, int $termId, int $classId, ?array $only = null, bool $withEmpty = false): array
  {
    $school = School::findOrFail($schoolId);
    $term = Term::withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($termId);
    $class = Classes::withoutGlobalScopes()->with('classTeacher')->where('school_id', $schoolId)->findOrFail($classId);
    $level = self::levelOf($class);
    abort_unless(in_array($level, ['primary', 'o_level', 'a_level'], true), 422, 'Report cards are for primary and secondary classes.');

    $settings = ReportCardSettings::for($school);
    $year = (string) ($term->academic_year ?: $this->enrol->currentYear($schoolId));

    $learners = Student::withoutGlobalScopes()
      ->with('class')
      ->where('school_id', $schoolId)
      ->where('class_id', $classId)
      ->where('deactivated', false)
      ->orderBy('first_name')
      ->orderBy('surname')
      ->get();
    $ids = $learners->pluck('id')->all();
    $map = $this->enrol->subjectMap($schoolId, $ids, $year);

    $exams = $this->examsFor($schoolId, $termId, $level);
    $subjects = Subject::withoutGlobalScopes()->where('school_id', $schoolId)->get()->keyBy('id');
    $initials = $this->initials($schoolId, $classId, $year);

    // The level part, per learner.
    $parts = match ($level) {
      'o_level' => $this->oLevelParts($schoolId, $term, $classId, $learners, $map, $subjects),
      'a_level' => $this->aLevelParts($schoolId, $exams, $learners, $map, $subjects, ExamWeights::for($school, 'a_level')),
      'primary' => $this->primaryParts($schoolId, $exams, $learners, $map, $subjects, ExamWeights::for($school, 'primary')),
    };

    // Positions (never for the competence-based O-level).
    $ranked = $level !== 'o_level' && $settings['show_positions'];
    $positions = $ranked ? $this->positions($parts) : [];

    $remarks = ReportCardRemark::withoutGlobalScopes()
      ->where('school_id', $schoolId)->where('term_id', $termId)->whereIn('student_id', $ids)
      ->get()->keyBy('student_id');
    $attendance = $settings['show_attendance'] ? $this->attendance($schoolId, $term, $ids) : [];
    $nextTerm = Term::withoutGlobalScopes()->where('school_id', $schoolId)
      ->where('start_date', '>', $term->end_date ?? $term->start_date)->orderBy('start_date')->first();
    $classTeacher = $class->classTeacher ? trim($class->classTeacher->first_name . ' ' . $class->classTeacher->last_name) : '';

    $cards = [];
    foreach ($learners as $learner) {
      if ($only !== null && !in_array($learner->id, $only)) {
        continue;
      }
      $part = $parts[$learner->id];
      if (!$withEmpty && !$part['assessed']) {
        continue;
      }
      // Subjects with no marks show as "not assessed", never as zeros.
      foreach ($this->takenSubjects($map, $learner->id, $level, (int) $class->level, $subjects) as $sid => $subject) {
        if (!in_array($sid, $part['subject_ids'], true)) {
          $part['not_assessed'][] = $subject->name;
        }
      }
      foreach ($part['rows'] as &$row) {
        $row['initials'] = $initials[$row['subject_id']] ?? '';
      }
      unset($row);

      $first = trim((string) $learner->first_name);
      $suggested = RemarkWriter::suggest($level, $part, Str::title(Str::lower($first)));
      $saved = $remarks[$learner->id] ?? null;

      $cards[] = $part + [
        'level' => $level,
        'school' => $school,
        'settings' => $settings,
        'term' => $term,
        'termLabel' => trim(($term->type ?? 'Term') . ' ' . ($term->academic_year ?? '')),
        'student' => $learner,
        'name' => Str::upper(trim(implode(' ', array_filter([$learner->first_name, $learner->other_names, $learner->surname])))),
        'class' => $class,
        'classLabel' => $class->display_name,
        'photo' => $settings['show_photo'] ? $this->photoPath($learner) : null,
        'position' => $positions[$learner->id] ?? null,
        'classSize' => $ranked ? count($positions) : count(array_filter($parts, fn($p) => $p['assessed'])),
        'attendance' => $attendance[$learner->id] ?? null,
        'remarks' => [
          'class' => filled($saved?->class_teacher_comment) ? $saved->class_teacher_comment : $suggested['class'],
          'head' => filled($saved?->head_teacher_comment) ? $saved->head_teacher_comment : $suggested['head'],
          'conduct' => $saved?->conduct,
          'class_saved' => filled($saved?->class_teacher_comment),
          'head_saved' => filled($saved?->head_teacher_comment),
          'suggested' => $suggested,
        ],
        'classTeacher' => $classTeacher,
        'headTeacher' => $settings['head_teacher_name'],
        'nextTerm' => $nextTerm,
        'feesBalance' => $settings['show_fees_balance'] ? (float) $learner->fees_balance : null,
        'verify' => null,
      ];
    }

    return $cards;
  }

  /**
   * Record the cards as issued and attach their QR codes. A learner keeps the
   * same code for the term, so a reprint still verifies; the summary updates.
   */
  public function issue(array $cards, ?int $userId): array
  {
    foreach ($cards as &$card) {
      if (!$card['settings']['show_qr'] || !$card['assessed']) {
        continue;
      }
      $summary = [
        'name' => $card['name'],
        'student_code' => $card['student']->student_code,
        'class' => $card['classLabel'],
        'term' => $card['termLabel'],
        'level' => $card['level'],
        'overall' => $card['overall']['headline'] ?? null,
        'position' => $card['position'] ? $card['position'] . ' of ' . $card['classSize'] : null,
        'subjects' => count($card['rows']),
      ];
      $issue = ReportCardIssue::withoutGlobalScopes()->firstOrNew([
        'school_id' => $card['school']->id,
        'student_id' => $card['student']->id,
        'term_id' => $card['term']->id,
      ]);
      if (!$issue->exists) {
        do {
          $code = Str::upper(Str::random(10));
        } while (ReportCardIssue::withoutGlobalScopes()->where('code', $code)->exists());
        $issue->code = $code;
      }
      $issue->fill(['summary' => $summary, 'issued_by' => $userId, 'issued_at' => now()])->save();

      $url = route('report-card-verify', $issue->code);
      $card['verify'] = ['code' => $issue->code, 'url' => $url, 'qr' => QrPng::dataUri($url)];
    }

    return $cards;
  }

  /** Readiness of each learner in a class, for the page (no PDFs). */
  public function status(int $schoolId, int $termId, int $classId): array
  {
    return $this->classCards($schoolId, $termId, $classId, null, true);
  }

  // ---------------------------------------------------------------- O-level

  private function oLevelParts(int $schoolId, Term $term, int $classId, Collection $learners, array $map, Collection $subjects): array
  {
    $reports = [];
    foreach ($learners as $learner) {
      $reports[$learner->id] = $this->oLevel->build($schoolId, (int) $term->id, (int) $learner->id);
    }
    // Activity columns: as many as the busiest subject in the class has.
    $activityCols = 0;
    $hasTopics = false;
    foreach ($reports as $r) {
      foreach ($r['subjects'] as $s) {
        $activityCols = max($activityCols, count($s['activities']));
        $hasTopics = $hasTopics || $s['topics'];
      }
    }
    $activityCols = min($activityCols, 6);
    $weights = AssessmentRules::oLevelWeights();

    $parts = [];
    foreach ($reports as $id => $r) {
      $rows = [];
      foreach ($r['subjects'] as $s) {
        $acts = array_map(fn($a) => round($a['pct'] / 100 * 3, 2), array_slice($s['activities'], 0, $activityCols));
        $avg = $s['ca_pct'] !== null ? $s['ca_pct'] / 100 * 3 : null;
        $rows[] = [
          'subject_id' => $s['subject_id'],
          'name' => $s['name'],
          'code' => $s['code'],
          'activities' => array_pad($acts, $activityCols, null),
          'topics' => $s['topics']['average'] ?? null,
          'avg' => $avg !== null ? round($avg, 2) : null,
          'avg_label' => $avg !== null ? AssessmentRules::topicBand($avg) : null,
          'out_of_20' => $s['ca_pct'] !== null ? round($s['ca_pct'] * $weights['ca_pct'] / 100, 1) : null,
          'exam_pct' => $s['exam_pct'] !== null ? round($s['exam_pct'], 1) : null,
          'out_of_80' => $s['exam_pct'] !== null ? round($s['exam_pct'] * $weights['exam_pct'] / 100, 1) : null,
          'total' => $s['final'],
          'grade' => $s['level']['grade'],
          'descriptor' => $s['level']['label'],
          'color' => $s['level']['color'] ?? null,
          'comment' => $s['comment'],
          'blended' => $s['ca_points'] !== null,
        ];
      }

      $assessed = (bool) $rows;
      $avgTotal = $assessed ? array_sum(array_column($rows, 'total')) / count($rows) : null;
      $overallLevel = $avgTotal !== null ? $this->oLevel->levelFor($avgTotal, $r['levels']) : null;
      $ca20 = array_filter(array_column($rows, 'out_of_20'), fn($v) => $v !== null);
      $ex80 = array_filter(array_column($rows, 'out_of_80'), fn($v) => $v !== null);

      $parts[$id] = [
        'assessed' => $assessed,
        'subject_ids' => array_column($rows, 'subject_id'),
        'rows' => $rows,
        'not_assessed' => [],
        'columns' => ['activities' => $activityCols, 'topics' => $hasTopics],
        'overall' => [
          'pct' => $avgTotal !== null ? round($avgTotal, 1) : null,
          'grade' => $overallLevel['grade'] ?? null,
          'descriptor' => $overallLevel['label'] ?? null,
          'out_of_20' => $ca20 ? round(array_sum($ca20) / count($ca20), 1) : null,
          'out_of_80' => $ex80 ? round(array_sum($ex80) / count($ex80), 1) : null,
          'headline' => $avgTotal !== null ? number_format($avgTotal, 1) . '% · ' . ($overallLevel['grade'] ?? '') . ' ' . ($overallLevel['label'] ?? '') : null,
        ],
        'levelCounts' => $r['levelCounts'],
        'key' => array_map(fn($l) => ['grade' => $l['grade'], 'label' => $l['label'], 'range' => $this->rangeText($l, $r['levels']), 'color' => $l['color'] ?? null], $r['levels']),
        'project' => $r['project'],
        'projectsDue' => $r['projectsDue'],
        'projectPhases' => $r['projectPhases'],
        'projectLevels' => $r['projectLevels'],
        'projectStages' => $r['projectStages'],
        'weights' => $r['weights'],
        'rank_value' => null,
        'broadsheet' => [
          'out_of_20' => $ca20 ? round(array_sum($ca20) / count($ca20), 1) : null,
          'out_of_80' => $ex80 ? round(array_sum($ex80) / count($ex80), 1) : null,
          'total' => $avgTotal !== null ? round($avgTotal, 1) : null,
          'grade' => $overallLevel['grade'] ?? null,
          'descriptor' => $overallLevel['label'] ?? null,
          'counts' => $r['levelCounts'],
          'by_subject' => collect($rows)->mapWithKeys(fn($x) => [$x['subject_id'] => $x['grade']])->all(),
        ],
      ];
    }

    return $parts;
  }

  private function rangeText(array $level, array $levels): string
  {
    $i = array_search($level, $levels, true);
    $upper = $i > 0 ? $levels[$i - 1]['min'] - 0.1 : 100;

    return rtrim(rtrim(number_format($level['min'], 1), '0'), '.') . '–' . rtrim(rtrim(number_format($upper, 1), '0'), '.');
  }

  // ---------------------------------------------------------------- A-level

  private function aLevelParts(int $schoolId, Collection $exams, Collection $learners, array $map, Collection $subjects, array $weights): array
  {
    $ids = $learners->pluck('id')->all();
    $results = Result::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('exam_id', $exams->pluck('id'))
      ->whereIn('student_id', $ids)
      ->whereNotNull('score')
      ->with('papers')
      ->get()
      ->groupBy('student_id');
    $examOrder = $exams->sortBy(fn($e) => [$e->end_date?->timestamp ?? 0, $e->id])->pluck('id')->values()->all();
    // Mid-term marks show beside the end-of-term papers when the term has them.
    $midIds = $exams->whereIn('type', ['mid_term', 'bot'])->pluck('id')->all();

    $parts = [];
    foreach ($learners as $learner) {
      $mine = ($results[$learner->id] ?? collect())
        ->filter(fn($r) => EnrolmentService::takes($map, $learner->id, (int) $r->subject_id) && isset($subjects[$r->subject_id]));
      $rows = [];
      foreach ($mine->groupBy('subject_id') as $sid => $list) {
        $subject = $subjects[$sid];
        // The term's exams combine by the school's weights (Exams → Term mark
        // weights), paper by paper; with none of the weighted exams sat, the
        // latest exam stands in. Earlier mid-term marks sit beside it.
        $sorted = $list->sortBy(fn($r) => array_search($r->exam_id, $examOrder));
        $counted = $sorted->filter(fn($r) => (float) ($weights[$exams[$r->exam_id]->type ?? ''] ?? 0) > 0);
        if ($counted->isEmpty()) {
          $counted = collect([$sorted->last()]);
        }
        $main = $counted->last();
        $mid = $sorted->filter(fn($r) => in_array($r->exam_id, $midIds) && !$counted->contains('id', $r->id))->last();

        // Each result's weight; several exams of one kind share it.
        $kindCount = $counted->countBy(fn($r) => $exams[$r->exam_id]->type ?? '')->all();
        $paperPct = [];
        $totalPct = [];
        $totalOnly = [];
        foreach ($counted as $r) {
          $kind = $exams[$r->exam_id]->type ?? '';
          $w = $counted->count() === 1 ? 1.0 : (float) ($weights[$kind] ?? 0) / max(1, $kindCount[$kind] ?? 1);
          $mx = $this->maxScore($exams[$r->exam_id] ?? null, (int) $sid);
          $totalPct[] = [$w, (float) $r->score / $mx * 100];
          if ($r->papers->isNotEmpty()) {
            foreach ($r->papers as $p) {
              $paperPct[(int) $p->paper_no][] = [$w, (float) $p->score / $mx * 100];
            }
          } else {
            $totalOnly[] = [$w, (float) $r->score / $mx * 100];
          }
        }
        // An exam marked as one total counts towards every paper.
        foreach (array_keys($paperPct) as $no) {
          $paperPct[$no] = array_merge($paperPct[$no], $totalOnly);
        }
        ksort($paperPct);
        $avg = fn(array $pairs) => array_sum(array_map(fn($x) => $x[0] * $x[1], $pairs)) / (array_sum(array_column($pairs, 0)) ?: 1);
        $max = 100.0;
        $paperScores = array_map($avg, $paperPct);
        $papersCount = max(1, (int) ($subject->papers_count ?: 1));
        $scores = $paperScores ?: [1 => $avg($totalPct)];
        $graded = UnebGrader::grade($scores, $paperScores ? $papersCount : 1, (bool) $subject->is_subsidiary, ($subject->type ?? null) === 'science', $max);
        $letter = $graded['grade'] ?: ($counted->count() === 1 && in_array($main->grade, array_keys(UnebGrader::POINTS), true) ? $main->grade : null);
        $pct = max(0, min(100, $avg($totalPct)));

        $rows[] = [
          'subject_id' => (int) $sid,
          'name' => $subject->name,
          'code' => $subject->code,
          'subsidiary' => (bool) $subject->is_subsidiary,
          'mid' => $mid ? round((float) $mid->score / $this->maxScore($exams[$mid->exam_id] ?? null, (int) $sid) * 100, 1) : null,
          'papers' => collect($graded['papers'])->map(fn($p, $no) => [
            'label' => ($subject->code ? $subject->code . '/' : 'P') . $no,
            'score' => round($p['score'] / $max * 100, 1),
            'grade' => $p['label'],
          ])->values()->all(),
          'mark' => round($pct, 1),
          'grade' => $letter,
          'points' => $letter !== null ? UnebGrader::POINTS[$letter] : null,
          'descriptor' => $letter !== null ? (UnebGrader::LABELS[$letter] ?? '') : ($graded['label'] ?? 'Incomplete'),
          'complete' => $letter !== null,
          'comment' => $main->remarks,
        ];
      }
      usort($rows, fn($a, $b) => [$a['subsidiary'] ? 1 : 0, $a['name']] <=> [$b['subsidiary'] ? 1 : 0, $b['name']]);

      $principals = collect($rows)->where('subsidiary', false)->sortByDesc('points')->take(3);
      $subs = collect($rows)->where('subsidiary', true)->sortByDesc('points')->take(2);
      $points = $principals->sum('points') + $subs->sum('points');
      $assessed = (bool) $rows;
      $average = $assessed ? array_sum(array_column($rows, 'mark')) / count($rows) : null;
      $principalPasses = $principals->filter(fn($r) => in_array($r['grade'], ['A', 'B', 'C', 'D', 'E'], true))->count();

      $parts[$learner->id] = [
        'assessed' => $assessed,
        'subject_ids' => array_column($rows, 'subject_id'),
        'rows' => $rows,
        'not_assessed' => [],
        'columns' => ['mid' => collect($rows)->contains(fn($r) => $r['mid'] !== null), 'weights' => ExamWeights::describe($weights)],
        'overall' => [
          'points' => $assessed ? $points : null,
          'max_points' => 20,
          'average' => $average !== null ? round($average, 1) : null,
          'principal_passes' => $principalPasses,
          'headline' => $assessed ? "{$points} points · {$principalPasses} principal " . Str::plural('pass', $principalPasses) : null,
        ],
        'key' => [
          'papers' => [['D1', '85–100'], ['D2', '80–84'], ['C3', '75–79'], ['C4', '70–74'], ['C5', '65–69'], ['C6', '60–64'], ['P7', '50–59'], ['P8', '40–49'], ['F9', '0–39']],
          'letters' => collect(UnebGrader::POINTS)->map(fn($p, $l) => ['grade' => $l, 'points' => $p, 'label' => UnebGrader::LABELS[$l]])->values()->all(),
        ],
        'rank_value' => $assessed ? [$points, $average] : null,
        'broadsheet' => [
          'by_subject' => collect($rows)->mapWithKeys(fn($x) => [$x['subject_id'] => $x['grade'] ?? '·'])->all(),
          'points' => $assessed ? $points : null,
          'average' => $average !== null ? round($average, 1) : null,
          'principal_passes' => $principalPasses,
        ],
      ];
    }

    return $parts;
  }

  // ---------------------------------------------------------------- Primary

  private function primaryParts(int $schoolId, Collection $exams, Collection $learners, array $map, Collection $subjects, array $weights): array
  {
    $ids = $learners->pluck('id')->all();
    $scale = $this->primaryScale($schoolId);
    $ordered = $exams->sortBy(fn($e) => [$e->end_date?->timestamp ?? 0, $e->id])->values();
    $results = Result::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('exam_id', $ordered->pluck('id'))
      ->whereIn('student_id', $ids)
      ->whereNotNull('score')
      ->get()
      ->groupBy('student_id');
    $usedExams = $ordered->filter(fn($e) => $results->flatten()->contains('exam_id', $e->id))->values();
    $columns = $usedExams->map(fn($e) => ['id' => $e->id, 'label' => $this->examShort($e)])->all();
    $typeByExam = $exams->map(fn($e) => $e->type)->all();
    $order = array_column($columns, 'id');

    $parts = [];
    foreach ($learners as $learner) {
      $mine = ($results[$learner->id] ?? collect())
        ->filter(fn($r) => EnrolmentService::takes($map, $learner->id, (int) $r->subject_id) && isset($subjects[$r->subject_id]));
      $rows = [];
      foreach ($mine->groupBy('subject_id') as $sid => $list) {
        $subject = $subjects[$sid];
        $byExam = [];
        foreach ($list as $r) {
          $byExam[$r->exam_id] = round((float) $r->score / $this->maxScore($exams[$r->exam_id] ?? null, (int) $sid) * 100, 1);
        }
        // The term mark, from the school's weights (Exams → Term mark weights).
        $final = ExamWeights::combine($byExam, $typeByExam, $weights, $order);
        $band = $this->band($final, $scale);
        $rows[] = [
          'subject_id' => (int) $sid,
          'name' => $subject->name,
          'code' => $subject->code,
          'core' => in_array(Str::upper((string) $subject->code), self::PRIMARY_CORE, true),
          'exams' => array_map(fn($c) => $byExam[$c['id']] ?? null, $columns),
          'final' => round($final, 1),
          'grade' => $band['grade'],
          'points' => $band['points'],
          'descriptor' => $band['label'],
          'comment' => $list->sortBy('id')->last()?->remarks,
        ];
      }
      usort($rows, fn($a, $b) => [$a['core'] ? 0 : 1, $a['name']] <=> [$b['core'] ? 0 : 1, $b['name']]);

      $assessed = (bool) $rows;
      $core = collect($rows)->where('core', true)->sortBy('points')->take(4);
      $aggregate = $core->count() === 4 ? $core->sum('points') : null;
      $division = $aggregate !== null ? $this->division($aggregate) : null;
      $total = array_sum(array_column($rows, 'final'));
      $average = $assessed ? $total / count($rows) : null;

      $parts[$learner->id] = [
        'assessed' => $assessed,
        'subject_ids' => array_column($rows, 'subject_id'),
        'rows' => $rows,
        'not_assessed' => [],
        'columns' => ['exams' => $columns, 'weights' => ExamWeights::describe($weights)],
        'overall' => [
          'total' => round($total, 1),
          'out_of' => count($rows) * 100,
          'average' => $average !== null ? round($average, 1) : null,
          'aggregate' => $aggregate,
          'division' => $division,
          'headline' => $assessed ? ($aggregate !== null ? "Aggregate {$aggregate} · {$division}" : 'Average ' . number_format($average, 1) . '%') : null,
        ],
        'key' => array_map(function ($b, $i) use ($scale) {
          $upper = $i > 0 ? $scale[$i - 1]['min'] - 1 : 100;
          return ['grade' => $b['grade'], 'label' => $b['label'], 'range' => $b['min'] . '–' . $upper];
        }, $scale, array_keys($scale)),
        // Lower aggregate first, then higher average.
        'rank_value' => $assessed ? [$aggregate !== null ? -$aggregate : -99, $average] : null,
        'broadsheet' => [
          'by_subject' => collect($rows)->mapWithKeys(fn($x) => [$x['subject_id'] => $x['final']])->all(),
          'total' => round($total, 1),
          'average' => $average !== null ? round($average, 1) : null,
          'aggregate' => $aggregate,
          'division' => $division,
        ],
      ];
    }

    return $parts;
  }

  private function primaryScale(int $schoolId): array
  {
    $scale = GradingScale::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('education_level', 'primary')
      ->where('is_active', true)
      ->orderByDesc('is_default')
      ->with('boundaries')
      ->first();
    if (!$scale || $scale->boundaries->isEmpty()) {
      return self::PRIMARY_SCALE;
    }

    return $scale->boundaries->sortByDesc('min_score')->map(fn($b) => [
      'grade' => $b->grade, 'label' => $b->grade_label ?: $b->grade, 'min' => (float) $b->min_score, 'points' => (int) $b->points,
    ])->values()->all();
  }

  private function band(float $pct, array $scale): array
  {
    foreach ($scale as $b) {
      if ($pct >= $b['min']) {
        return $b;
      }
    }

    return end($scale);
  }

  private function division(int $aggregate): string
  {
    foreach (ResultSummary::DIVISION_THRESHOLDS['ple'] as $t) {
      if ($aggregate <= $t['max']) {
        return $t['division'];
      }
    }

    return 'Ungraded';
  }

  private function examShort(Exam $exam): string
  {
    return match ($exam->type) {
      'bot' => 'BOT',
      'mid_term' => 'MOT',
      'eot' => 'EOT',
      'mock' => 'Mock',
      default => Str::limit($exam->name, 12, ''),
    };
  }

  // ---------------------------------------------------------------- shared

  private function examsFor(int $schoolId, int $termId, string $level): Collection
  {
    return Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('term_id', $termId)
      ->whereIn('education_level', [$level, 'all'])
      ->where('is_active', true)
      ->with('subjects:id')
      ->get()
      ->keyBy('id');
  }

  private function maxScore(?Exam $exam, int $subjectId): float
  {
    return (float) ($exam?->subjects->firstWhere('id', $subjectId)?->pivot?->max_score ?: $exam?->max_score ?: 100) ?: 100;
  }

  /** Subjects a learner takes this year, for the "not assessed" list. */
  private function takenSubjects(array $map, int $studentId, string $level, int $classLevel, Collection $subjects): array
  {
    $entry = $map[$studentId] ?? ['set' => false, 'active' => []];
    if ($entry['set']) {
      return collect($entry['active'])->keys()->filter(fn($id) => isset($subjects[$id]))->mapWithKeys(fn($id) => [$id => $subjects[$id]])->all();
    }
    if ($level === 'o_level') {
      // S1–S2 take every compulsory subject; S3–S4 the seven UCE core subjects.
      $core = array_map('strtoupper', config('assessment.o_level.uce.compulsory', []));
      return $subjects->filter(fn($s) => $s->is_active && in_array($s->education_level, ['o_level', 'all'], true)
        && ($classLevel >= 13 ? in_array(Str::upper((string) $s->code), $core, true) : ($s->category ?? '') === 'compulsory'))->all();
    }

    return [];
  }

  /** "3 / 40" style positions from rank_value (higher is better), ties sharing a place. */
  private function positions(array $parts): array
  {
    $ranked = array_filter($parts, fn($p) => $p['rank_value'] !== null);
    uasort($ranked, fn($a, $b) => $b['rank_value'] <=> $a['rank_value']);
    $out = [];
    $place = 0;
    $prev = null;
    $i = 0;
    foreach ($ranked as $id => $p) {
      $i++;
      if ($p['rank_value'] !== $prev) {
        $place = $i;
        $prev = $p['rank_value'];
      }
      $out[$id] = $place;
    }

    return $out;
  }

  /** Subject teachers' initials for a class, by subject. */
  private function initials(int $schoolId, int $classId, string $year): array
  {
    $rows = DB::table('teacher_assignments as ta')
      ->join('teachers as t', 't.id', '=', 'ta.teacher_id')
      ->where('ta.school_id', $schoolId)->where('ta.class_id', $classId)->where('ta.academic_year', $year)
      ->get(['ta.subject_id', 't.first_name', 't.last_name']);
    if ($rows->isEmpty()) {
      $rows = DB::table('subject_teacher as st')
        ->join('teachers as t', 't.id', '=', 'st.teacher_id')
        ->where('t.school_id', $schoolId)->where('st.class_id', $classId)->where('st.is_active', true)
        ->get(['st.subject_id', 't.first_name', 't.last_name']);
    }

    return $rows->mapWithKeys(fn($r) => [
      (int) $r->subject_id => Str::upper(mb_substr((string) $r->first_name, 0, 1) . mb_substr((string) $r->last_name, 0, 1)),
    ])->all();
  }

  /** Days present and absent in the term, per learner. */
  private function attendance(int $schoolId, Term $term, array $ids): array
  {
    if (!$term->start_date || !$ids) {
      return [];
    }
    $to = $term->end_date && $term->end_date->lt(now()) ? $term->end_date : now();

    return DB::table('attendance')
      ->where('school_id', $schoolId)
      ->whereIn('student_id', $ids)
      ->whereBetween('date', [$term->start_date->toDateString(), $to->toDateString()])
      ->whereNull('deleted_at')
      ->selectRaw("student_id, SUM(status IN ('present','late')) present, SUM(status = 'absent') absent, COUNT(DISTINCT date) days")
      ->groupBy('student_id')
      ->get()
      ->mapWithKeys(fn($r) => [(int) $r->student_id => ['present' => (int) $r->present, 'absent' => (int) $r->absent, 'days' => (int) $r->days]])
      ->all();
  }

  private function photoPath(Student $learner): ?string
  {
    return $learner->photo && Storage::disk('public')->exists($learner->photo) ? $learner->photo : null;
  }
}
