<?php

namespace App\Services\attendance;

use App\Models\Attendance;
use App\Models\AttendanceCheckIn;
use App\Models\AttendancePlan;
use App\Models\Classes;
use App\Models\School;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What the attendance pages show: today's registers, a class register and plan follow-ups.
 * Term-aware: a day outside every term is a holiday, so no class is judged on it.
 * "In school" means present, late or half day.
 */
class AttendanceBoard
{
  public const IN_SCHOOL = [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_HALF_DAY];

  /** The school's term that covers $day, if any. */
  public function termFor(int $schoolId, Carbon $day): ?Term
  {
    return Term::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereDate('start_date', '<=', $day)->whereDate('end_date', '>=', $day)
      ->orderByDesc('start_date')->first();
  }

  public function nextTerm(int $schoolId, Carbon $day): ?Term
  {
    return Term::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereDate('start_date', '>', $day)->orderBy('start_date')->first();
  }

  public function lastTermBefore(int $schoolId, Carbon $day): ?Term
  {
    return Term::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereDate('end_date', '<', $day)->orderByDesc('end_date')->first();
  }

  /**
   * Why attendance can't be recorded for $day, or null when it can. Registers are open only
   * while the school is in term, and only for days of the current term up to today.
   */
  public function closedReason(int $schoolId, Carbon $day): ?string
  {
    $today = now()->startOfDay();
    $day = $day->copy()->startOfDay();
    if ($day->gt($today)) {
      return "You can't take a register for a day that hasn't happened yet.";
    }
    $current = $this->termFor($schoolId, $today);
    if (!$current) {
      $next = $this->nextTerm($schoolId, $today);
      return 'The school is on holiday, so registers are closed.'
        . ($next ? ' They open again on ' . Carbon::parse($next->start_date)->format('l j F Y') . '.' : '');
    }
    if ($day->lt(Carbon::parse($current->start_date)->startOfDay())) {
      return 'That day is before this term started on ' . Carbon::parse($current->start_date)->format('j F Y') . '.';
    }
    return null;
  }

  /** Classes that have active students, in level order, with their head count. */
  public function classes(int $schoolId, ?Collection $onlyIds = null): Collection
  {
    return Classes::withoutGlobalScopes()->where('school_id', $schoolId)->whereNull('deleted_at')
      ->when($onlyIds, fn ($q) => $q->whereIn('id', $onlyIds))
      ->withCount(['students as size' => fn ($q) => $q->where('deactivated', false)])
      ->orderBy('level')->orderBy('name')->get()
      ->filter(fn ($c) => $c->size > 0)->values();
  }

  /** One row per class register taken on $day: counts by status, who took it and when. */
  public function registersOn(int $schoolId, Carbon $day): Collection
  {
    $rows = Attendance::withoutGlobalScopes()->where('school_id', $schoolId)->whereDate('date', $day)
      ->selectRaw('class_id, status, count(*) n, min(created_at) first_at, max(updated_at) last_at, max(marked_by) by_id')
      ->groupBy('class_id', 'status')->get();

    $names = $this->userNames($rows->pluck('by_id'));

    return $rows->groupBy('class_id')->map(function ($g) use ($names) {
      $n = fn ($s) => (int) $g->whereIn('status', (array) $s)->sum('n');
      $first = Carbon::parse($g->min('first_at'));
      $last = Carbon::parse($g->max('last_at'));
      return [
        'recorded' => (int) $g->sum('n'),
        'in' => $n(self::IN_SCHOOL),
        'present' => $n(Attendance::STATUS_PRESENT),
        'absent' => $n(Attendance::STATUS_ABSENT),
        'late' => $n(Attendance::STATUS_LATE),
        'excused' => $n(Attendance::STATUS_EXCUSED),
        'half' => $n(Attendance::STATUS_HALF_DAY),
        'by' => $names[$g->max('by_id')] ?? 'Someone',
        'at' => $first,
        'changed' => $last->gt($first->copy()->addMinutes(2)),
      ];
    });
  }

  public function overview(School $school, ?string $date = null): array
  {
    $today = now()->startOfDay();
    $asked = $date ? Carbon::parse($date)->startOfDay() : null;
    $term = $this->termFor($school->id, $asked ?? $today);
    $holiday = !$asked && !$term;

    // On a holiday, show the last day registers were taken, so the page still has something true to say.
    $day = $asked ?? $today;
    if ($holiday) {
      $last = Attendance::withoutGlobalScopes()->where('school_id', $school->id)->whereDate('date', '<=', $today)->max('date');
      $day = $last ? Carbon::parse($last)->startOfDay() : null;
      $term = $day ? ($this->termFor($school->id, $day) ?? $this->lastTermBefore($school->id, $today)) : $this->lastTermBefore($school->id, $today);
    }

    $classes = $this->classes($school->id);
    $taken = $day ? $this->registersOn($school->id, $day) : collect();

    $registers = $classes->map(fn ($c) => [
      'id' => $c->id,
      'name' => $c->display_name,
      'size' => $c->size,
      'reg' => $taken->get($c->id),
    ]);

    $sum = fn ($k) => (int) $taken->sum($k);
    $noReason = $day ? Attendance::withoutGlobalScopes()->where('school_id', $school->id)->whereDate('date', $day)
      ->where('status', Attendance::STATUS_ABSENT)
      ->where(fn ($q) => $q->whereNull('absence_reason')->orWhere('absence_reason', ''))->count() : 0;

    return [
      'today' => $today,
      'day' => $day,
      'isToday' => $day && $day->isSameDay($today),
      'holiday' => $holiday,
      'term' => $term,
      'nextTerm' => $holiday ? $this->nextTerm($school->id, $today) : null,
      'registers' => $registers,
      'summary' => [
        'classes' => $classes->count(),
        'taken' => $taken->count(),
        'todo' => $registers->whereNull('reg')->pluck('name')->values(),
        'recorded' => $sum('recorded'),
        'in' => $sum('in'),
        'absent' => $sum('absent'),
        'late' => $sum('late'),
        'noReason' => $noReason,
      ],
      'watch' => $term ? $this->missingALot($school->id, $term, $day ?? $today) : collect(),
      'trend' => $term ? $this->trend($school->id, $term, $day ?? $today) : collect(),
      'recent' => $this->recentRegisters($school->id),
      'activePlans' => AttendancePlan::forSchool($school->id)->active()->count(),
    ];
  }

  /** Students absent on 3 or more school days of the term up to $upTo. */
  public function missingALot(int $schoolId, Term $term, Carbon $upTo, int $min = 3, int $limit = 6): Collection
  {
    $days = Attendance::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereDate('date', '>=', $term->start_date)->whereDate('date', '<=', $upTo)
      ->distinct()->count(DB::raw('DATE(date)'));

    $rows = Attendance::withoutGlobalScopes()->where('attendance.school_id', $schoolId)
      ->whereDate('date', '>=', $term->start_date)->whereDate('date', '<=', $upTo)
      ->where('status', Attendance::STATUS_ABSENT)
      ->join('students', 'students.id', '=', 'attendance.student_id')
      ->where('students.deactivated', false)
      ->selectRaw('attendance.student_id, students.first_name, students.surname, students.class_id, count(distinct DATE(attendance.date)) absent_days')
      ->groupBy('attendance.student_id', 'students.first_name', 'students.surname', 'students.class_id')
      ->having('absent_days', '>=', $min)->orderByDesc('absent_days')->limit($limit)->get();

    $onPlan = AttendancePlan::forSchool($schoolId)->active()->whereIn('student_id', $rows->pluck('student_id'))->pluck('student_id')->flip();
    $classNames = Classes::withoutGlobalScopes()->whereIn('id', $rows->pluck('class_id'))->get()->mapWithKeys(fn ($c) => [$c->id => $c->display_name]);

    return $rows->map(fn ($r) => [
      'id' => $r->student_id,
      'name' => trim($r->first_name . ' ' . $r->surname),
      'class' => $classNames[$r->class_id] ?? '',
      'absent' => (int) $r->absent_days,
      'of' => $days,
      'onPlan' => isset($onPlan[$r->student_id]),
    ]);
  }

  /** In-school rate for the last school days of the term (days that had registers), oldest first. */
  public function trend(int $schoolId, Term $term, Carbon $upTo, int $days = 10): Collection
  {
    $in = "'" . implode("','", self::IN_SCHOOL) . "'";
    return Attendance::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereDate('date', '>=', $term->start_date)->whereDate('date', '<=', $upTo)
      ->selectRaw("DATE(date) d, count(*) n, sum(status in ($in)) inn")
      ->groupBy('d')->orderByDesc('d')->limit($days)->get()
      ->reverse()->values()
      ->map(fn ($r) => ['day' => Carbon::parse($r->d), 'rate' => $r->n ? round($r->inn * 100 / $r->n, 1) : 0, 'n' => (int) $r->n]);
  }

  /** The latest registers, one line each (class, day, session). */
  public function recentRegisters(int $schoolId, int $limit = 6): Collection
  {
    $rows = Attendance::withoutGlobalScopes()->where('school_id', $schoolId)
      ->selectRaw("class_id, DATE(date) d, session, count(*) n, sum(status = 'absent') absent, sum(status = 'late') late, min(created_at) first_at, max(updated_at) last_at, max(marked_by) by_id")
      ->groupBy('class_id', 'd', 'session')->orderByDesc('last_at')->limit($limit)->get();

    $names = $this->userNames($rows->pluck('by_id'));
    $classNames = Classes::withoutGlobalScopes()->whereIn('id', $rows->pluck('class_id'))->get()->mapWithKeys(fn ($c) => [$c->id => $c->display_name]);

    return $rows->map(function ($r) use ($names, $classNames) {
      $first = Carbon::parse($r->first_at);
      return [
        'class' => $classNames[$r->class_id] ?? 'A class',
        'day' => Carbon::parse($r->d),
        'session' => $r->session,
        'n' => (int) $r->n,
        'absent' => (int) $r->absent,
        'late' => (int) $r->late,
        'by' => $names[$r->by_id] ?? 'Someone',
        'at' => Carbon::parse($r->last_at),
        'changed' => Carbon::parse($r->last_at)->gt($first->copy()->addMinutes(2)),
      ];
    });
  }

  /** Active plans with the student's record since the plan began and today's register answer. */
  public function followUps(School $school, Carbon $day): Collection
  {
    $plans = AttendancePlan::forSchool($school->id)->active()
      ->with(['student' => fn ($q) => $q->withoutGlobalScopes()])->orderBy('start_date')->get()
      ->filter(fn ($p) => $p->student);

    $ids = $plans->pluck('student_id');
    $classNames = Classes::withoutGlobalScopes()->whereIn('id', $plans->pluck('student.class_id'))->get()->mapWithKeys(fn ($c) => [$c->id => $c->display_name]);

    $history = Attendance::withoutGlobalScopes()->whereIn('student_id', $ids)->whereDate('date', '<=', $day)
      ->orderBy('date')->get(['student_id', 'date', 'status', 'absence_reason'])->groupBy('student_id');

    $checkIns = AttendanceCheckIn::whereIn('attendance_plan_id', $plans->pluck('id'))->whereDate('check_in_date', $day)
      ->get()->keyBy('attendance_plan_id');

    return $plans->map(function ($p) use ($history, $checkIns, $classNames, $day) {
      $since = Carbon::parse($p->start_date ?? $p->created_at)->startOfDay();
      $rows = ($history[$p->student_id] ?? collect())->filter(fn ($a) => Carbon::parse($a->date)->gte($since));
      // One mark per day; a day with two sessions counts by its worst answer.
      $byDay = $rows->groupBy(fn ($a) => Carbon::parse($a->date)->toDateString())->map(function ($g) {
        $s = $g->pluck('status');
        return $s->contains('absent') ? 'absent' : ($s->contains('late') ? 'late' : ($s->contains('excused') ? 'excused' : 'present'));
      });
      $todayRow = $rows->first(fn ($a) => Carbon::parse($a->date)->isSameDay($day));
      return [
        'plan' => $p,
        'student' => $p->student,
        'class' => $classNames[$p->student->class_id] ?? '',
        'target' => $p->target_attendance_rate,
        'days' => $byDay->take(-12),
        'inDays' => $byDay->filter(fn ($s) => in_array($s, ['present', 'late'], true))->count(),
        'allDays' => $byDay->count(),
        'today' => $todayRow?->status,
        'todayReason' => $todayRow?->absence_reason,
        'checkIn' => $checkIns->get($p->id),
      ];
    })->values();
  }

  /** Goals offered when starting a plan: target share of school days in school. */
  public const GOALS = [
    95 => 'In school 19 of every 20 days',
    90 => 'In school 9 of every 10 days',
    85 => 'In school 17 of every 20 days',
    80 => 'In school 4 of every 5 days',
  ];

  public static function goalLabel($target): string
  {
    $t = (int) round((float) $target);
    return self::GOALS[$t] ?? ('In school ' . $t . '% of days');
  }

  /** One mark per school day for each student (worst answer wins when a day has two sessions). */
  public function daysFor(Collection $studentIds, ?Carbon $from = null, ?Carbon $to = null): Collection
  {
    return Attendance::withoutGlobalScopes()->whereIn('student_id', $studentIds)
      ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
      ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
      ->orderBy('date')->get(['student_id', 'date', 'status'])
      ->groupBy('student_id')
      ->map(fn ($rows) => $rows->groupBy(fn ($a) => Carbon::parse($a->date)->toDateString())->map(function ($g) {
        $s = $g->pluck('status');
        return $s->contains('absent') ? 'absent' : ($s->contains('late') ? 'late' : ($s->contains('excused') ? 'excused' : 'present'));
      }));
  }

  /**
   * Figures for a plan, all from the registers: days in school since it started, the rate before it,
   * and how it is going: good, behind, review, paused or done.
   */
  public function planFigures(AttendancePlan $p, ?Collection $days = null): array
  {
    $today = now()->startOfDay();
    $start = Carbon::parse($p->start_date ?? $p->created_at)->startOfDay();
    $open = in_array($p->status, ['active', 'paused'], true);
    $end = !$open && $p->end_date ? Carbon::parse($p->end_date)->startOfDay() : $today;
    $all = $days ?? ($this->daysFor(collect([$p->student_id]))[$p->student_id] ?? collect());

    $since = $all->filter(fn ($s, $d) => $d >= $start->toDateString() && $d <= $end->toDateString());
    $before = $all->filter(fn ($s, $d) => $d < $start->toDateString() && $d >= $start->copy()->subDays(60)->toDateString());
    $in = fn ($c) => $c->filter(fn ($s) => in_array($s, ['present', 'late'], true))->count();
    $counted = fn ($c) => $c->reject(fn ($s) => $s === 'excused')->count();

    $rate = $counted($since) ? round($in($since) * 100 / $counted($since), 1) : null;
    $beforeRate = $counted($before) ? round($in($before) * 100 / $counted($before), 1) : null;
    $target = (float) $p->target_attendance_rate;
    $review = $p->next_review_date ? Carbon::parse($p->next_review_date)->startOfDay() : null;

    $state = match (true) {
      !$open => 'done',
      $p->status === 'paused' => 'paused',
      $review && $review->lte($today) => 'review',
      $rate !== null && $counted($since) >= 3 && $rate < $target => 'behind',
      default => 'good',
    };

    return [
      'days' => $since,
      'in' => $in($since),
      'of' => $counted($since),
      'rate' => $rate,
      'beforeRate' => $beforeRate,
      'target' => $target,
      'goal' => self::goalLabel($target),
      'review' => $review,
      'state' => $state,
      'met' => $rate !== null && $rate >= $target,
      'owner' => $this->planOwner($p),
    ];
  }

  public const DETAIL_LABELS = [
    'root_causes' => 'Root causes',
    'barriers_to_attendance' => 'Barriers to attendance',
    'parent_involvement' => 'Parent involvement',
    'success_criteria' => 'Success criteria',
  ];

  /** The latest "Plan details" note as field => text (also reads notes written by the old long form). */
  public function planDetail(AttendancePlan $p): array
  {
    $chunks = preg_split('/\n\s*\n(?=\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}\])/', trim((string) $p->progress_notes));
    $latest = collect($chunks)->filter(fn ($c) => preg_match('/^\[[^\]]+\]\s*Plan details/', trim($c)))->last();
    if (!$latest) {
      return [];
    }
    $out = [];
    foreach (self::DETAIL_LABELS as $field => $label) {
      // A value runs on until the next "Label:" line, so numbered lists from the old form stay whole.
      if (preg_match('/^' . preg_quote($label, '/') . ':\s*(.+?)(?=\n[A-Z][A-Za-z ]{2,40}:\s|\z)/msi', $latest, $m)) {
        $out[$field] = trim(preg_replace('/\s*\n\s*/', ' ', $m[1]));
      }
    }
    return $out;
  }

  /** Who follows the plan up: the latest "Followed up by:" line in its notes. */
  public function planOwner(AttendancePlan $p): ?string
  {
    return preg_match_all('/^\[[^\]]+\] Followed up by: (.+)$/m', (string) $p->progress_notes, $m) ? trim(end($m[1])) : null;
  }

  /** The plan's notes, newest first, merged with its follow-up check-ins. */
  public function planTimeline(AttendancePlan $p): Collection
  {
    $notes = collect(preg_split('/\n\s*\n(?=\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}\])/', trim((string) $p->progress_notes)))
      ->filter()
      ->map(function ($chunk) {
        if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2})\]\s*(.*)$/s', trim($chunk), $m)) {
          return ['at' => Carbon::parse($m[1]), 'text' => trim($m[2]), 'kind' => 'note', 'by' => null];
        }
        return ['at' => null, 'text' => trim($chunk), 'kind' => 'note', 'by' => null];
      });

    $checkIns = AttendanceCheckIn::where('attendance_plan_id', $p->id)->with('checkedBy')->get()
      ->map(fn ($c) => [
        'at' => Carbon::parse($c->updated_at),
        'text' => trim(ucfirst(str_replace('_', ' ', $c->status)) . '. ' . ($c->reason_for_absence ? $c->reason_for_absence . '. ' : '') . ($c->notes ?? '')),
        'kind' => 'check-in',
        'called' => $c->follow_up_action === 'parent_call' || $c->parent_notified,
        'by' => $c->checkedBy?->name,
      ]);

    // Newest first; notes written in the same minute keep the order they were written in.
    return $notes->values()->map(fn ($n, $i) => $n + ['seq' => $i])->concat($checkIns->map(fn ($n) => $n + ['seq' => 0]))
      ->sortByDesc(fn ($n) => sprintf('%012d.%06d', $n['at']?->timestamp ?? 0, $n['seq']))->values();
  }

  /** Every plan at the school with its figures, newest first. */
  public function planList(School $school): Collection
  {
    $plans = AttendancePlan::forSchool($school->id)
      ->with(['student' => fn ($q) => $q->withoutGlobalScopes()])
      ->orderByRaw("FIELD(status, 'active', 'paused', 'completed', 'cancelled')")->orderByDesc('start_date')->get()
      ->filter(fn ($p) => $p->student);
    $days = $this->daysFor($plans->pluck('student_id')->unique());
    $classNames = Classes::withoutGlobalScopes()->whereIn('id', $plans->pluck('student.class_id'))->get()->mapWithKeys(fn ($c) => [$c->id => $c->display_name]);

    return $plans->map(fn ($p) => [
      'plan' => $p,
      'student' => $p->student,
      'class' => $classNames[$p->student->class_id] ?? '',
      'f' => $this->planFigures($p, $days[$p->student_id] ?? collect()),
    ])->values();
  }

  /** Students missing a lot this term who have no running plan. */
  public function mightNeedPlan(School $school, int $min = 4): Collection
  {
    $today = now()->startOfDay();
    $term = $this->termFor($school->id, $today) ?? $this->lastTermBefore($school->id, $today);
    return $term ? $this->missingALot($school->id, $term, $today, $min, 12)->reject(fn ($w) => $w['onPlan'])->take(5)->values() : collect();
  }

  /** A student's record this term, shown when starting a plan. */
  public function termRecord(int $schoolId, int $studentId): ?array
  {
    $today = now()->startOfDay();
    $term = $this->termFor($schoolId, $today) ?? $this->lastTermBefore($schoolId, $today);
    if (!$term) {
      return null;
    }
    $days = $this->daysFor(collect([$studentId]), Carbon::parse($term->start_date), $today)[$studentId] ?? collect();
    $counted = $days->reject(fn ($s) => $s === 'excused');
    $in = $counted->filter(fn ($s) => in_array($s, ['present', 'late'], true))->count();
    $lastAway = $days->filter(fn ($s) => $s === 'absent')->keys()->last();
    return [
      'term' => trim($term->type . ' ' . $term->academic_year),
      'in' => $in,
      'of' => $counted->count(),
      'rate' => $counted->count() ? round($in * 100 / $counted->count(), 1) : null,
      'absent' => $days->filter(fn ($s) => $s === 'absent')->count(),
      'late' => $days->filter(fn ($s) => $s === 'late')->count(),
      'lastAway' => $lastAway ? Carbon::parse($lastAway) : null,
    ];
  }

  private function userNames(Collection $ids): array
  {
    return User::whereIn('id', $ids->filter()->unique())->pluck('name', 'id')->all();
  }
}
