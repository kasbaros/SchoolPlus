<?php

namespace App\Services\exams;

use App\Models\Classes;
use App\Models\Exam;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The standard O-level assessments for a term: activities of integration
 * A1–A3 (config assessment.o_level.activities_per_term) and one end-of-term
 * exam. Creating them twice adds nothing; only what's missing is made.
 */
class TermAssessmentSetup
{
  /** What a term has and what setting it up would add. */
  public function plan(int $schoolId, Term $term): array
  {
    $existing = Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('term_id', $term->id)
      ->where('education_level', 'o_level')
      ->get(['id', 'name', 'type']);

    $activities = $existing->where('type', 'activity_of_integration');
    $hasExam = $existing->where('type', 'term_assessment')->isNotEmpty();
    $want = max(0, (int) config('assessment.o_level.activities_per_term', 3));

    $names = $activities->pluck('name')->map(fn($n) => strtoupper(trim((string) $n)))->all();
    $add = [];
    for ($n = 1; $n <= $want; $n++) {
      if (!in_array('A' . $n, $names, true)) {
        $add[] = 'A' . $n;
      }
    }
    // Activities with other names still count towards the slots.
    $add = array_slice($add, 0, max(0, $want - $activities->count()));

    return [
      'activities' => $activities->pluck('name')->values()->all(),
      'has_exam' => $hasExam,
      'add_activities' => $add,
      'add_exam' => !$hasExam,
      'classes' => $this->classes($schoolId)->count(),
      'subjects' => $this->subjects($schoolId)->count(),
    ];
  }

  /** Create what plan() says is missing. Returns the names created. */
  public function apply(int $schoolId, Term $term): array
  {
    $plan = $this->plan($schoolId, $term);
    $classIds = $this->classes($schoolId)->pluck('id')->all();
    $subjectIds = $this->subjects($schoolId)->pluck('id')->all();
    if (!$classIds || !$subjectIds) {
      return [];
    }

    $start = Carbon::parse($term->start_date ?? now());
    $end = Carbon::parse($term->end_date ?? $start->copy()->addWeeks(12));
    $year = (string) ($term->academic_year ?: $start->year);
    $examStart = $end->copy()->subDays(6)->max($start);

    $created = [];
    DB::transaction(function () use ($plan, $schoolId, $term, $classIds, $subjectIds, $start, $end, $year, $examStart, &$created) {
      foreach ($plan['add_activities'] as $name) {
        $created[] = $this->make($schoolId, $term, $year, 'activity_of_integration', $name, AssessmentRules::ACTIVITY_MAX, $start, $end, $classIds, $subjectIds);
      }
      if ($plan['add_exam']) {
        $created[] = $this->make($schoolId, $term, $year, 'term_assessment', 'End of term exam', (float) config('assessment.o_level.term_exam_max', 100), $examStart, $end, $classIds, $subjectIds);
      }
    });

    return $created;
  }

  private function make(int $schoolId, Term $term, string $year, string $type, string $name, float $max, Carbon $from, Carbon $to, array $classIds, array $subjectIds): string
  {
    $data = AssessmentRules::applyFormat(['education_level' => 'o_level', 'type' => $type, 'name' => $name, 'term_id' => $term->id, 'max_score' => $max], $schoolId);
    $exam = Exam::create([
      'school_id' => $schoolId,
      'term_id' => $term->id,
      'name' => $data['name'],
      'code' => Exam::generateCode($type, $year, $schoolId),
      'type' => $type,
      'education_level' => 'o_level',
      'academic_year' => $year,
      'start_date' => $from->toDateString(),
      'end_date' => $to->toDateString(),
      'status' => $from->isFuture() ? 'scheduled' : 'draft',
      'max_score' => $data['max_score'],
      'pass_score' => 0,
      'weight' => $data['weight'] ?? 100,
      'is_active' => true,
    ]);
    $exam->updateStatusFromDates();
    $exam->classes()->attach($classIds);
    foreach (array_values($subjectIds) as $i => $sid) {
      $exam->subjects()->attach($sid, ['sort_order' => $i]);
    }
    return $exam->name;
  }

  /** O-level classes (S1–S4). */
  private function classes(int $schoolId)
  {
    // Active classes only (the model's 'active' scope), any school context.
    return Classes::withoutGlobalScope(\App\Models\Scopes\SchoolScope::class)->where('school_id', $schoolId)->whereBetween('level', [11, 14])->get(['id']);
  }

  /** Active O-level subjects, in the school's order. */
  private function subjects(int $schoolId)
  {
    return Subject::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)
      ->whereIn('education_level', ['o_level', 'all'])->ordered()->get(['id']);
  }
}
