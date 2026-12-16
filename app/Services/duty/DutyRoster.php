<?php

namespace App\Services\duty;

use App\Models\Term;
use App\Models\User;
use App\Notifications\DutyNotice;
use App\Services\attendance\AttendanceBoard;
use App\Services\audit\AuditTrail;
use App\Services\SMS\SMSService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Duty roster: kinds of duty, turns per term, fair filling, daily duty reports.
 *
 * Rules
 *  - A turn is a school week (Mon–Fri) for a weekly duty, or a Saturday–Sunday for a
 *    weekend duty, clipped to the term's dates. Turns only exist inside terms, so there
 *    is no duty (and no report) in the holidays.
 *  - The first teacher on a turn leads it; the rest assist.
 *  - "Fill the term" hands out turns in order so everyone gets the same number,
 *    keeping turns already set unless told otherwise.
 *  - Reports are for one duty day; only days that have happened, inside a term. The team
 *    on duty, or anyone who can edit teachers, writes them. Ticking "the head teacher
 *    needs to see this today" sends an in-app notice to school leaders on submit.
 */
class DutyRoster
{
  public const ROTATIONS = ['weekly' => 'Weekly (Mon–Fri)', 'weekend' => 'Weekends (Sat–Sun)'];
  public const GROUNDS = ['compound' => 'Compound', 'classrooms' => 'Classrooms', 'toilets' => 'Toilets', 'dining' => 'Dining hall'];
  public const RATINGS = ['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'];
  public const LATE_ACTIONS = ['' => 'Not recorded', 'warned' => 'Warned', 'work' => 'Kept for work duty', 'guardians' => 'Guardians called', 'nothing' => 'Nothing'];

  public function __construct(private AttendanceBoard $board)
  {
  }

  // ---------- Kinds of duty ----------

  /** The school's duties; "Teacher on duty" is created the first time. */
  public function types(int $schoolId): Collection
  {
    if (!DB::table('duty_types')->where('school_id', $schoolId)->exists()) {
      DB::table('duty_types')->insert([
        'school_id' => $schoolId, 'name' => 'Teacher on duty', 'rotation' => 'weekly', 'per_turn' => 2,
        'has_report' => true, 'is_active' => true, 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now(),
      ]);
    }
    return DB::table('duty_types')->where('school_id', $schoolId)->where('is_active', true)
      ->orderBy('sort_order')->orderBy('id')->get();
  }

  public function addType(int $schoolId, string $name, string $rotation, int $perTurn, bool $hasReport, ?User $by = null): ?string
  {
    $name = trim(preg_replace('/\s+/', ' ', $name));
    if ($name === '') {
      return 'Give the duty a name.';
    }
    if (DB::table('duty_types')->where('school_id', $schoolId)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
      return "There is already a duty called {$name}.";
    }
    $id = DB::table('duty_types')->insertGetId([
      'school_id' => $schoolId, 'name' => $name, 'rotation' => isset(self::ROTATIONS[$rotation]) ? $rotation : 'weekly',
      'per_turn' => max(1, min(6, $perTurn)), 'has_report' => $hasReport, 'is_active' => true,
      'sort_order' => (int) DB::table('duty_types')->where('school_id', $schoolId)->max('sort_order') + 1,
      'created_at' => now(), 'updated_at' => now(),
    ]);
    AuditTrail::record('duty', 'duty_type_added', "added the duty {$name}", null, ['duty_type_id' => $id], $by, $schoolId);
    return null;
  }

  // ---------- Terms and turns ----------

  /** Terms worth showing: this year's and later, newest last; at least the latest. */
  public function terms(int $schoolId): Collection
  {
    $terms = Term::withoutGlobalScopes()->where('school_id', $schoolId)->orderBy('start_date')->get();
    $current = $this->board->termFor($schoolId, now()) ?? $this->board->nextTerm($schoolId, now()) ?? $terms->last();
    return $terms->filter(fn($t) => $current && $t->start_date >= Carbon::parse($current->start_date)->subYear())->values();
  }

  /** The term to open on: the one running today, else the next, else the latest. */
  public function defaultTerm(int $schoolId): ?Term
  {
    return $this->board->termFor($schoolId, now()) ?? $this->board->nextTerm($schoolId, now())
      ?? Term::withoutGlobalScopes()->where('school_id', $schoolId)->orderByDesc('start_date')->first();
  }

  /**
   * Every turn of a term for a duty: dates, label, team and (for reported duties) how
   * many of its days have a sent report.
   */
  public function turns(object $type, Term $term): Collection
  {
    $start = Carbon::parse($term->start_date)->startOfDay();
    $end = Carbon::parse($term->end_date)->startOfDay();
    $slots = collect();
    $monday = $start->copy()->startOfWeek(Carbon::MONDAY);
    $n = 0;
    while ($monday->lte($end)) {
      [$from, $to] = $type->rotation === 'weekend'
        ? [$monday->copy()->addDays(5), $monday->copy()->addDays(6)]
        : [$monday->copy(), $monday->copy()->addDays(4)];
      $from = $from->max($start);
      $to = $to->min($end);
      if ($from->lte($to)) {
        $n++;
        $slots->push((object) ['n' => $n, 'from' => $from, 'to' => $to, 'key' => $from->toDateString()]);
      }
      $monday->addWeek();
    }

    $team = DB::table('duty_assignments as a')->join('teachers as t', 't.id', '=', 'a.teacher_id')
      ->where('a.duty_type_id', $type->id)->where('a.term_id', $term->id)
      ->orderBy('a.position')->get(['a.starts_on', 'a.position', 't.id', 't.first_name', 't.last_name', 't.phone_number', 't.status'])
      ->groupBy(fn($r) => Carbon::parse($r->starts_on)->toDateString());

    $sent = $type->has_report
      ? DB::table('duty_reports')->where('duty_type_id', $type->id)->where('status', 'submitted')
        ->whereBetween('report_date', [$start->toDateString(), $end->toDateString()])->pluck('report_date')
        ->map(fn($d) => Carbon::parse($d)->toDateString())->flip()
      : collect();

    $today = now()->startOfDay();
    return $slots->map(function ($s) use ($team, $sent, $today) {
      $s->team = collect($team->get($s->key, []))->map(fn($r) => (object) [
        'id' => (int) $r->id, 'name' => trim($r->first_name . ' ' . $r->last_name),
        'initials' => mb_strtoupper(mb_substr((string) $r->first_name, 0, 1) . mb_substr((string) $r->last_name, 0, 1)),
        'phone' => $r->phone_number, 'active' => $r->status === 'active', 'lead' => (int) $r->position === 1,
      ])->values();
      $s->days = $this->days($s->from, $s->to);
      $s->sent = $s->days->map(fn($d) => $d->toDateString())->filter(fn($k) => isset($sent[$k]))->values();
      $s->done = $s->sent->count();
      $s->due = $s->days->filter(fn($d) => $d->lt($today))->count(); // days fully gone
      $s->missing = $s->days->filter(fn($d) => $d->lt($today) && !isset($sent[$d->toDateString()]))->map(fn($d) => $d->format('D'))->values();
      $s->state = $s->to->lt($today) ? 'past' : ($s->from->gt($today) ? 'future' : 'now');
      return $s;
    });
  }

  public function days(Carbon $from, Carbon $to): Collection
  {
    $days = collect();
    for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
      $days->push($d->copy());
    }
    return $days;
  }

  /** Active teachers of the school, by name. */
  public function teachers(int $schoolId): Collection
  {
    return DB::table('teachers')->where('school_id', $schoolId)->where('status', 'active')
      ->orderBy('first_name')->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'phone_number'])
      ->map(fn($t) => (object) ['id' => (int) $t->id, 'name' => trim($t->first_name . ' ' . $t->last_name), 'phone' => $t->phone_number])
      ->keyBy('id');
  }

  /** Turns per active teacher this term (0 for those with none). */
  public function turnCounts(Collection $turns, Collection $teachers): Collection
  {
    $counts = $teachers->map(fn() => 0)->all();
    foreach ($turns as $s) {
      foreach ($s->team as $t) {
        if (isset($counts[$t->id])) {
          $counts[$t->id]++;
        }
      }
    }
    return collect($counts);
  }

  /** Set one turn's team (first = lead). An empty list clears the turn. */
  public function setTurn(int $schoolId, object $type, Term $term, string $startsOn, array $teacherIds, ?User $by = null): ?string
  {
    $slot = $this->turns($type, $term)->firstWhere('key', $startsOn);
    if (!$slot) {
      return 'That week is not part of this term.';
    }
    $ids = collect($teacherIds)->map(fn($id) => (int) $id)->filter()->unique()->values();
    if ($ids->count() > $type->per_turn) {
      return "This duty takes {$type->per_turn} " . ($type->per_turn === 1 ? 'teacher' : 'teachers') . ' a turn.';
    }
    $valid = DB::table('teachers')->where('school_id', $schoolId)->where('status', 'active')->whereIn('id', $ids)->count();
    if ($valid !== $ids->count()) {
      return 'Pick active teachers of this school.';
    }

    DB::transaction(function () use ($schoolId, $type, $term, $slot, $ids, $by) {
      DB::table('duty_assignments')->where('duty_type_id', $type->id)->where('starts_on', $slot->key)->delete();
      DB::table('duty_assignments')->insert($ids->values()->map(fn($id, $i) => [
        'school_id' => $schoolId, 'duty_type_id' => $type->id, 'term_id' => $term->id,
        'starts_on' => $slot->key, 'ends_on' => $slot->to->toDateString(), 'teacher_id' => $id,
        'position' => $i + 1, 'created_by' => $by?->id, 'created_at' => now(), 'updated_at' => now(),
      ])->all());
    });
    AuditTrail::record('duty', 'duty_turn_set', "set {$type->name} for the week of {$slot->from->format('j M Y')}", null,
      ['duty_type_id' => $type->id, 'starts_on' => $slot->key, 'teachers' => $ids->all()], $by, $schoolId);
    return null;
  }

  /**
   * Hand out turns for a whole term.
   *
   * @param string $order continue | alpha | mix
   * @return int how many turns were filled
   */
  public function fill(int $schoolId, object $type, Term $term, int $perTurn, string $order, array $leaveOut, bool $keep, ?User $by = null): int
  {
    $perTurn = max(1, min(6, $perTurn));
    $pool = $this->teachers($schoolId)->except(array_map('intval', $leaveOut))->values();
    if ($pool->isEmpty()) {
      return 0;
    }

    if ($order === 'mix') {
      $pool = $pool->shuffle();
    } elseif ($order === 'continue') {
      // Start after whoever took the most recent turn of this duty before this term.
      $last = DB::table('duty_assignments')->where('duty_type_id', $type->id)->where('starts_on', '<', $term->start_date)
        ->orderByDesc('starts_on')->orderByDesc('position')->value('teacher_id');
      $at = $last ? $pool->search(fn($t) => $t->id === (int) $last) : false;
      if ($at !== false) {
        $pool = $pool->slice($at + 1)->concat($pool->slice(0, $at + 1))->values();
      }
    }

    $turns = $this->turns($type, $term);
    // Teachers already used in kept turns go to the back of the queue.
    $kept = $keep ? $turns->filter(fn($s) => $s->team->isNotEmpty()) : collect();
    $used = $kept->flatMap(fn($s) => $s->team->pluck('id'))->countBy();
    $queue = $pool->sortBy(fn($t, $i) => [($used[$t->id] ?? 0), $i])->values();

    $filled = 0;
    $i = 0;
    DB::transaction(function () use ($schoolId, $type, $term, $turns, $keep, $perTurn, $queue, $by, &$filled, &$i) {
      foreach ($turns as $s) {
        if ($keep && $s->team->isNotEmpty()) {
          continue;
        }
        $team = [];
        for ($k = 0; $k < $perTurn && $k < $queue->count(); $k++) {
          $team[] = $queue[$i % $queue->count()]->id;
          $i++;
        }
        DB::table('duty_assignments')->where('duty_type_id', $type->id)->where('starts_on', $s->key)->delete();
        DB::table('duty_assignments')->insert(collect($team)->unique()->values()->map(fn($id, $p) => [
          'school_id' => $schoolId, 'duty_type_id' => $type->id, 'term_id' => $term->id,
          'starts_on' => $s->key, 'ends_on' => $s->to->toDateString(), 'teacher_id' => $id,
          'position' => $p + 1, 'created_by' => $by?->id, 'created_at' => now(), 'updated_at' => now(),
        ])->all());
        $filled++;
      }
    });

    if ($type->per_turn !== $perTurn) {
      DB::table('duty_types')->where('id', $type->id)->update(['per_turn' => $perTurn, 'updated_at' => now()]);
    }
    AuditTrail::record('duty', 'duty_term_filled', "filled {$type->name} for {$term->type} {$term->academic_year}", null,
      ['duty_type_id' => $type->id, 'term_id' => $term->id, 'turns' => $filled, 'per_turn' => $perTurn, 'order' => $order], $by, $schoolId);
    return $filled;
  }

  /** The teacher record behind a user account: users.teacher_id, else a teacher with the same email. */
  public function teacherIdOf(User $user): ?int
  {
    if ($user->teacher_id) {
      return (int) $user->teacher_id;
    }
    if (!$user->email) {
      return null;
    }
    $id = DB::table('teachers')->where('school_id', $user->school_id)->where('email', $user->email)->value('id');
    return $id ? (int) $id : null;
  }

  // ---------- Daily reports ----------

  /** Why no report can be written for this day, or null. */
  public function reportClosedReason(int $schoolId, object $type, Carbon $day): ?string
  {
    if (!$type->has_report) {
      return "{$type->name} has no daily report.";
    }
    if ($day->copy()->startOfDay()->gt(now()->startOfDay())) {
      return 'That day hasn’t happened yet.';
    }
    if (!$this->board->termFor($schoolId, $day)) {
      return 'The school was on holiday that day, so there is no duty report.';
    }
    $dow = $day->dayOfWeekIso; // 1 Mon … 7 Sun
    if ($type->rotation === 'weekend' ? $dow < 6 : $dow > 5) {
      return $type->rotation === 'weekend' ? 'This duty runs on weekends.' : 'This duty runs Monday to Friday.';
    }
    return null;
  }

  /** The turn (and team) covering a day, if any. */
  public function turnOn(object $type, Carbon $day): ?object
  {
    $rows = DB::table('duty_assignments as a')->join('teachers as t', 't.id', '=', 'a.teacher_id')
      ->where('a.duty_type_id', $type->id)->whereDate('a.starts_on', '<=', $day)->whereDate('a.ends_on', '>=', $day)
      ->orderBy('a.position')->get(['a.starts_on', 'a.ends_on', 'a.position', 't.id', 't.first_name', 't.last_name']);
    if ($rows->isEmpty()) {
      return null;
    }
    return (object) [
      'from' => Carbon::parse($rows->first()->starts_on), 'to' => Carbon::parse($rows->first()->ends_on),
      'team' => $rows->map(fn($r) => (object) ['id' => (int) $r->id, 'name' => trim($r->first_name . ' ' . $r->last_name), 'lead' => (int) $r->position === 1]),
    ];
  }

  public function report(object $type, Carbon $day): ?object
  {
    $r = DB::table('duty_reports')->where('duty_type_id', $type->id)->whereDate('report_date', $day)->first();
    if ($r) {
      $r->data = json_decode((string) $r->data, true) ?: [];
      $r->incidents = json_decode((string) $r->incidents, true) ?: [];
    }
    return $r;
  }

  /** Late and absent learners from that day's class registers. */
  public function registers(int $schoolId, Carbon $day): array
  {
    $rows = $this->board->registersOn($schoolId, $day);
    $classes = $this->board->classes($schoolId)->count();
    return [
      'taken' => $rows->count(), 'classes' => $classes,
      'late' => (int) $rows->sum('late'), 'absent' => (int) $rows->sum('absent'),
    ];
  }

  /** Whether this person may write the day's report: the team on duty, or someone who can edit teachers. */
  public function canWrite(User $user, object $type, Carbon $day, ?int $teacherId): bool
  {
    if ($user->can('edit teachers')) {
      return true;
    }
    $turn = $this->turnOn($type, $day);
    return $turn && $teacherId && $turn->team->contains('id', $teacherId);
  }

  /**
   * Save a day's report as a draft, or send it.
   * A sent report can still be corrected until the end of its turn.
   */
  public function saveReport(int $schoolId, object $type, Carbon $day, array $data, array $incidents, bool $send, User $by): ?string
  {
    if ($problem = $this->reportClosedReason($schoolId, $type, $day)) {
      return $problem;
    }
    $existing = $this->report($type, $day);
    $turn = $this->turnOn($type, $day);
    $lockAfter = ($turn?->to ?? $day)->copy()->endOfDay();
    if ($existing && $existing->status === 'submitted' && now()->gt($lockAfter) && !$by->can('edit teachers')) {
      return 'This report was sent and its week is over, so it can no longer be changed.';
    }

    $incidents = collect($incidents)->map(fn($i) => [
      'what' => trim((string) ($i['what'] ?? '')), 'who' => trim((string) ($i['who'] ?? '')),
      'action' => trim((string) ($i['action'] ?? '')), 'urgent' => !empty($i['urgent']),
    ])->filter(fn($i) => $i['what'] !== '')->values()->all();
    $needsHead = collect($incidents)->contains('urgent', true);

    $term = $this->board->termFor($schoolId, $day);
    $row = [
      'school_id' => $schoolId, 'duty_type_id' => $type->id, 'term_id' => $term?->id,
      'report_date' => $day->toDateString(), 'data' => json_encode($data), 'incidents' => json_encode($incidents),
      'needs_head' => $needsHead, 'written_by' => $by->id, 'updated_at' => now(),
    ];
    $firstSend = $send && (!$existing || $existing->status !== 'submitted');
    if ($send) {
      $row['status'] = 'submitted';
      $row['submitted_at'] = $existing?->submitted_at ?? now();
    }
    if ($existing) {
      DB::table('duty_reports')->where('id', $existing->id)->update($row);
      $id = $existing->id;
    } else {
      $row += ['status' => $send ? 'submitted' : 'draft', 'created_at' => now()];
      $id = DB::table('duty_reports')->insertGetId($row);
    }

    if ($send) {
      AuditTrail::record('duty', $firstSend ? 'duty_report_sent' : 'duty_report_corrected',
        ($firstSend ? 'sent' : 'corrected') . " the {$type->name} report for {$day->format('j M Y')}", null,
        ['duty_report_id' => $id, 'incidents' => count($incidents), 'needs_head' => $needsHead], $by, $schoolId);
    }
    if ($firstSend && $needsHead) {
      $this->notifyLeaders($schoolId, $by, new DutyNotice(
        'Duty report needs your attention',
        "{$by->name} flagged an incident in the {$type->name} report for {$day->format('l j F')}.",
        route('duty.report', ['type' => $type->id, 'date' => $day->toDateString()])
      ));
    }
    return null;
  }

  /** Record that a school leader has read a sent report (the first one to open it). */
  public function markSeen(object $report, User $user): void
  {
    if ($report->status === 'submitted' && !$report->seen_by && $user->id !== (int) $report->written_by && $user->can('edit teachers')) {
      DB::table('duty_reports')->where('id', $report->id)->whereNull('seen_by')->update(['seen_by' => $user->id, 'seen_at' => now()]);
    }
  }

  private function notifyLeaders(int $schoolId, User $except, DutyNotice $notice): void
  {
    $leaders = User::where('school_id', $schoolId)->where('id', '!=', $except->id)->get()
      ->filter(fn($u) => $u->can('edit teachers'));
    if ($leaders->isNotEmpty()) {
      Notification::send($leaders, $notice);
    }
  }

  // ---------- Reminders ----------

  /**
   * Remind every team whose turn starts in the next three days (run on Fridays):
   * a text to the teacher's phone and an in-app notice if they can sign in.
   *
   * @return int teachers reminded
   */
  public function sendReminders(Carbon $today, bool $dryRun = false, ?string $rotation = null): int
  {
    $rows = DB::table('duty_assignments as a')
      ->join('duty_types as d', 'd.id', '=', 'a.duty_type_id')->join('teachers as t', 't.id', '=', 'a.teacher_id')
      ->where('d.is_active', true)->where('t.status', 'active')
      ->when($rotation, fn($q) => $q->where('d.rotation', $rotation))
      ->whereDate('a.starts_on', '>', $today)->whereDate('a.starts_on', '<=', $today->copy()->addDays(3))
      ->get(['a.school_id', 'a.starts_on', 'a.ends_on', 'a.position', 'd.name as duty', 't.id as teacher_id', 't.first_name', 't.last_name', 't.phone_number', 't.email']);

    $sms = app(SMSService::class);
    $n = 0;
    foreach ($rows as $r) {
      $from = Carbon::parse($r->starts_on);
      $to = Carbon::parse($r->ends_on);
      $when = $from->isSameDay($to) ? $from->format('l j F') : $from->format('l j') . ' to ' . $to->format('l j F');
      $msg = "Hello {$r->first_name}, you are on {$r->duty}" . ((int) $r->position === 1 ? ' (leading)' : '') . " from {$when}.";
      $n++;
      if ($dryRun) {
        continue;
      }
      if ($r->phone_number) {
        try {
          $sms->send($r->phone_number, $msg);
        } catch (\Throwable $e) {
          Log::warning('Duty reminder text failed', ['teacher_id' => $r->teacher_id, 'error' => $e->getMessage()]);
        }
      }
      $user = User::where('school_id', $r->school_id)
        ->where(fn($q) => $q->where('teacher_id', $r->teacher_id)->when($r->email, fn($q2) => $q2->orWhere('email', $r->email)))->first();
      $user?->notify(new DutyNotice('You are on duty soon', $msg, route('duty.index')));
    }
    return $n;
  }
}
