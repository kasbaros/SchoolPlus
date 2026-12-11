<?php

namespace App\Services\exams;

use App\Models\Exam;
use App\Models\Result;
use App\Models\Term;
use App\Services\subjects\EnrolmentService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How far marks entry has got for one exam: every class against every subject.
 * Counts follow marks entry exactly (results stored for that class, learners
 * who take the subject), so a square and the page it opens always agree.
 */
class ResultsBoard
{
  /** Terms that have exams, newest first, plus the current term. */
  public function terms(int $schoolId): Collection
  {
    $withExams = Exam::where('school_id', $schoolId)->where('is_active', true)->distinct()->pluck('term_id');

    return Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where(fn($q) => $q->whereIn('id', $withExams)->orWhere('is_current', true))
      ->orderByDesc('start_date')
      ->get();
  }

  public function exams(int $schoolId, int $termId): Collection
  {
    return Exam::where('school_id', $schoolId)
      ->where('term_id', $termId)
      ->where('is_active', true)
      ->orderBy('start_date')
      ->orderBy('id')
      ->get();
  }

  /**
   * @return array{classes: array, subjects: Collection, entered: int, expected: int, complete: int, untouched: int}
   */
  public function board(Exam $exam): array
  {
    $subjects = $exam->subjects()->get(['subjects.id', 'subjects.name', 'subjects.code']);
    $classes = $exam->classes()->withCount(['students' => fn($q) => $q->where('deactivated', 0)])
      ->orderBy('level')->orderBy('name')->get();

    // Learners with a mark, per class and subject: one query for the whole exam.
    $marked = DB::table('results')
      ->where('exam_id', $exam->id)
      ->whereNotNull('score')
      ->get(['class_id', 'subject_id', 'student_id'])
      ->groupBy(fn($r) => $r->class_id . ':' . $r->subject_id);

    $rows = [];
    $entered = $expected = $complete = $untouched = 0;
    foreach ($classes as $class) {
      [, $map] = Result::roster($exam->id, $class->id);
      $cells = [];
      $rowEntered = $rowExpected = 0;
      foreach ($subjects as $subject) {
        $take = Result::enrolledCount($map, $subject->id);
        if ($take === 0) {
          $cells[$subject->id] = null;
          continue;
        }
        $have = collect($marked->get($class->id . ':' . $subject->id, []))
          ->filter(fn($r) => isset($map[(int) $r->student_id]) && EnrolmentService::takes($map, (int) $r->student_id, $subject->id))
          ->pluck('student_id')->unique()->count();
        $have = min($have, $take);
        $state = $have === 0 ? 'none' : ($have >= $take ? 'done' : 'part');
        $cells[$subject->id] = ['have' => $have, 'take' => $take, 'state' => $state];
        $rowEntered += $have;
        $rowExpected += $take;
        $state === 'done' ? $complete++ : ($state === 'none' ? $untouched++ : null);
      }
      $states = collect($cells)->filter()->countBy('state');
      $rows[] = [
        'class' => $class,
        'learners' => (int) $class->students_count,
        'cells' => $cells,
        'entered' => $rowEntered,
        'expected' => $rowExpected,
        'pct' => $rowExpected ? (int) floor($rowEntered / $rowExpected * 100) : null,
        'started' => $rowEntered > 0,
        'done' => $states->get('done', 0),
        'part' => $states->get('part', 0),
        'none' => $states->get('none', 0),
        'subjects' => collect($cells)->filter()->count(),
      ];
      $entered += $rowEntered;
      $expected += $rowExpected;
    }

    return [
      'classes' => $rows,
      'subjects' => $subjects,
      'entered' => $entered,
      'expected' => $expected,
      'complete' => $complete,
      'untouched' => $untouched,
    ];
  }

  /**
   * What is left, most work first: one line per class that isn't finished,
   * naming the subjects already started but not finished.
   */
  public function todo(array $board): array
  {
    $names = $board['subjects']->keyBy('id');

    return collect($board['classes'])
      ->filter(fn($r) => $r['expected'] > 0 && $r['entered'] < $r['expected'])
      ->sortByDesc(fn($r) => $r['expected'] - $r['entered'])
      ->map(function ($r) use ($names) {
        $part = collect($r['cells'])->filter(fn($c) => $c && $c['state'] === 'part')
          ->map(fn($c, $sid) => ($names[$sid]->name ?? '?') . ' ' . $c['have'] . '/' . $c['take']);
        $first = collect($r['cells'])->filter(fn($c) => $c && $c['state'] !== 'done')
          ->sortByDesc(fn($c) => $c['have'])->keys()->first();

        return [
          'class' => $r['class'],
          'left' => $r['expected'] - $r['entered'],
          'none' => $r['none'],
          'part' => $part->values()->all(),
          'next_subject' => $first,
        ];
      })
      ->values()->all();
  }
}
