<?php

namespace App\Services\exams;

use App\Models\Classes;
use App\Models\Exam;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The standard exams of a term, for each section the school has:
 *  - O-level: activities of integration A1–A3 (assessment.o_level
 *    .activities_per_term) and one end-of-term exam; an S4 mock on request.
 *  - Nursery, primary, A-level: the term exams in assessment.sections
 *    (Beginning, Mid-term, End of term …), plus optional mocks.
 * Running it twice adds nothing; only what a term is missing is made.
 */
class TermAssessmentSetup
{
  public const ORDER = ['nursery', 'primary', 'o_level', 'a_level'];

  /**
   * What each section has and what setting it up would add. Items carry a
   * key ("primary:eot", "o_level:A2") to pick them with apply().
   */
  public function plan(int $schoolId, Term $term): array
  {
    $existing = Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('term_id', $term->id)
      ->get(['id', 'name', 'type', 'education_level'])
      ->groupBy('education_level');

    $sections = [];
    foreach (self::ORDER as $level) {
      $classes = $this->classes($schoolId, $level);
      $subjects = $this->subjects($schoolId, $level);
      if ($classes->isEmpty()) {
        continue;
      }
      $have = $existing[$level] ?? collect();
      $items = $level === 'o_level' ? $this->oLevelItems($have) : $this->sectionItems($level, $have);
      // An item limited to some classes (a P7 mock) is only offered when the school has them.
      $items = array_values(array_filter($items, fn($i) => $classes->contains(fn($c) => !$i['classes'] || in_array((int) $c->level, $i['classes'], true))));
      foreach ($items as &$i) {
        $i['class_count'] = $classes->filter(fn($c) => !$i['classes'] || in_array((int) $c->level, $i['classes'], true))->count();
        unset($i['classes']);
      }
      unset($i);

      $sections[] = [
        'level' => $level,
        'label' => Subject::EDUCATION_LEVELS[$level] ?? $level,
        'classes' => $classes->count(),
        'subjects' => $subjects->count(),
        'have' => $have->sortBy('id')->pluck('name')->values()->all(),
        'add' => $items,
        'guide' => $level === 'o_level'
          ? 'O-level: A1–A3 are scored 0.9–3.0 and make the 20%; the end-of-term exam makes the 80% (UNEB).'
          : (string) config("assessment.sections.$level.guide", ''),
      ];
    }

    return ['sections' => $sections];
  }

  /**
   * Create the picked items ($keys), or every standard item that's missing
   * when $keys is null. Returns the names created, by section label.
   */
  public function apply(int $schoolId, Term $term, ?array $keys = null): array
  {
    $plan = $this->plan($schoolId, $term);

    $start = Carbon::parse($term->start_date ?? now())->startOfDay();
    $end = Carbon::parse($term->end_date ?? $start->copy()->addWeeks(12))->startOfDay();
    $year = (string) ($term->academic_year ?: $start->year);

    $created = [];
    DB::transaction(function () use ($plan, $keys, $schoolId, $term, $start, $end, $year, &$created) {
      foreach ($plan['sections'] as $section) {
        $level = $section['level'];
        $classes = $this->classes($schoolId, $level);
        $subjectIds = $this->subjects($schoolId, $level)->pluck('id')->all();
        if (!$subjectIds) {
          continue;
        }
        foreach ($section['add'] as $item) {
          $picked = $keys === null ? !$item['optional'] : in_array($item['key'], $keys, true);
          if (!$picked) {
            continue;
          }
          $only = $this->itemClasses($level, $item);
          $classIds = $classes->filter(fn($c) => !$only || in_array((int) $c->level, $only, true))->pluck('id')->all();
          if (!$classIds) {
            continue;
          }
          [$from, $to] = $this->dates($item['when'], $start, $end);
          $created[$section['label']][] = $this->make($schoolId, $term, $year, $level, $item['type'], $item['name'], (float) $item['max'], $from, $to, $classIds, $subjectIds);
        }
      }
    });

    return $created;
  }

  // ------------------------------------------------------------------ items

  private function oLevelItems(Collection $have): array
  {
    $items = [];
    $activities = $have->where('type', 'activity_of_integration');
    $want = max(0, (int) config('assessment.o_level.activities_per_term', 3));
    $names = $activities->pluck('name')->map(fn($n) => strtoupper(trim((string) $n)))->all();
    $missing = [];
    for ($n = 1; $n <= $want; $n++) {
      if (!in_array('A' . $n, $names, true)) {
        $missing[] = 'A' . $n;
      }
    }
    // Activities with other names still count towards the slots.
    foreach (array_slice($missing, 0, max(0, $want - $activities->count())) as $name) {
      $items[] = ['key' => "o_level:$name", 'type' => 'activity_of_integration', 'name' => $name, 'max' => AssessmentRules::ACTIVITY_MAX, 'when' => 'term', 'optional' => false, 'classes' => []];
    }
    if ($have->where('type', 'term_assessment')->isEmpty()) {
      $items[] = ['key' => 'o_level:exam', 'type' => 'term_assessment', 'name' => 'End of term exam', 'max' => (float) config('assessment.o_level.term_exam_max', 100), 'when' => 'end', 'optional' => false, 'classes' => []];
    }
    if ($have->where('type', 'mock')->isEmpty()) {
      $items[] = ['key' => 'o_level:mock', 'type' => 'mock', 'name' => 'S4 mock', 'max' => 100, 'when' => 'before_end', 'optional' => true, 'classes' => [14]];
    }
    return $items;
  }

  private function sectionItems(string $level, Collection $have): array
  {
    $items = [];
    $cfg = config("assessment.sections.$level", []);
    foreach ([false => $cfg['term_exams'] ?? [], true => $cfg['optional'] ?? []] as $optional => $list) {
      foreach ($list as $e) {
        if ($have->where('type', $e['type'])->isNotEmpty()) {
          continue;
        }
        $items[] = [
          'key' => "$level:{$e['type']}",
          'type' => $e['type'],
          'name' => $e['name'],
          'max' => (float) ($e['max'] ?? 100),
          'when' => $e['when'] ?? 'end',
          'optional' => (bool) $optional,
          'classes' => $e['classes'] ?? AssessmentRules::classLimit($level, $e['type']) ?? [],
        ];
      }
    }
    return $items;
  }

  /** The class levels an item is limited to (empty = all the section's classes). */
  private function itemClasses(string $level, array $item): array
  {
    if ($level === 'o_level') {
      return $item['type'] === 'mock' ? [14] : [];
    }
    foreach (array_merge(config("assessment.sections.$level.term_exams", []), config("assessment.sections.$level.optional", [])) as $e) {
      if ($e['type'] === $item['type']) {
        return $e['classes'] ?? AssessmentRules::classLimit($level, $e['type']) ?? [];
      }
    }
    return [];
  }

  /** Where in the term an exam sits. */
  private function dates(string $when, Carbon $start, Carbon $end): array
  {
    $clamp = fn(Carbon $d) => $d->copy()->max($start)->min($end);
    $mid = $start->copy()->addDays(intdiv((int) $start->diffInDays($end), 2));
    return match ($when) {
      'start' => [$start->copy(), $clamp($start->copy()->addDays(4))],
      'middle' => [$clamp($mid->copy()->subDays(2)), $clamp($mid->copy()->addDays(2))],
      'before_end' => [$clamp($end->copy()->subDays(20)), $clamp($end->copy()->subDays(14))],
      'end' => [$clamp($end->copy()->subDays(6)), $end->copy()],
      default => [$start->copy(), $end->copy()], // the whole term (activities)
    };
  }

  private function make(int $schoolId, Term $term, string $year, string $level, string $type, string $name, float $max, Carbon $from, Carbon $to, array $classIds, array $subjectIds): string
  {
    $data = AssessmentRules::applyFormat(['education_level' => $level, 'type' => $type, 'name' => $name, 'term_id' => $term->id, 'max_score' => $max], $schoolId);
    $exam = Exam::create([
      'school_id' => $schoolId,
      'term_id' => $term->id,
      'name' => $data['name'],
      'code' => Exam::generateCode($type, $year, $schoolId),
      'type' => $type,
      'education_level' => $level,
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

  // ------------------------------------------------------------------ scope

  /** The section's active classes, any school context. */
  private function classes(int $schoolId, string $level): Collection
  {
    return Classes::withoutGlobalScope(\App\Models\Scopes\SchoolScope::class)->where('school_id', $schoolId)
      ->whereIn('level', Classes::EDUCATION_LEVELS[$level] ?? [])->get(['id', 'level']);
  }

  /** The section's active subjects, in the school's order. */
  private function subjects(int $schoolId, string $level): Collection
  {
    return Subject::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)
      ->whereIn('education_level', [$level, 'all'])->ordered()->get(['id']);
  }
}
