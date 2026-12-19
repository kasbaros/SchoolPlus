@extends('layouts/contentNavbarLayout')

@section('title', 'Dashboard')

@php
  use Carbon\Carbon;
  use Illuminate\Support\Str;

  $tz = config('app.timezone');
  $today = now($tz);
  $hour = $today->hour;
  $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
  $firstName = Str::of($user->name)->explode(' ')->first();
  $schoolName = $user->school ? $user->school->name : 'No school assigned';

  // Students
  $maleStudents = (int)($studentStatistics['maleStudents'] ?? 0);
  $femaleStudents = (int)($studentStatistics['femaleStudents'] ?? 0);
  $genderTotal = max($maleStudents + $femaleStudents, 1);
  $malePct = round($maleStudents / $genderTotal * 100);

  // Staff
  $maleTeachers = (int)($teacherStatistics['maleTeachers'] ?? 0);
  $femaleTeachers = (int)($teacherStatistics['femaleTeachers'] ?? 0);
  $totalTeachers = (int)($teacherStatistics['totalTeachers'] ?? 0);
  $activeTeachers = (int)($teacherStatistics['activeTeachers'] ?? $totalTeachers);
  $totalClasses = (int)($attendances['totalClasses'] ?? 0);
  $totalStreams = (int)($attendances['totalStreams'] ?? 0);
  $perTeacher = $totalTeachers > 0 ? round($totalStudents / $totalTeachers) : null;
  $perClass = $totalClasses > 0 ? round($totalStudents / $totalClasses) : null;

  $qualifications = collect($qualificationDistribution ?? [])->filter()->sortDesc();
  $qualMax = max($qualifications->max() ?? 0, 1);
  $departments = collect($departmentSizeDistribution ?? [])->sortDesc();
  $deptMax = max($departments->max() ?? 0, 1);
  $deptTotal = (int)($departmentStatistics['total_departments'] ?? $departments->count());
  $deptWithHod = (int)($departmentStatistics['departments_with_hod'] ?? 0);
  $experience = collect($experienceLevels ?? []);
  $hasExperience = $experience->sum() > 0;

  // Fees (current term, from the controller)
  $fc = $feesComparison ?? [];
  $fcExpected = array_sum(array_map('floatval', $fc['expected'] ?? []));
  $fcCollected = array_sum(array_map('floatval', $fc['collected'] ?? []));
  $fcBalance = array_sum(array_map('floatval', $fc['balance'] ?? []));
  $fcRate = $fcExpected > 0 ? round($fcCollected / $fcExpected * 100) : null;
  $short = function ($n) {
    $a = abs($n);
    if ($a >= 1e9) return rtrim(rtrim(number_format($n / 1e9, 1), '0'), '.') . 'B';
    if ($a >= 1e6) return rtrim(rtrim(number_format($n / 1e6, 1), '0'), '.') . 'M';
    if ($a >= 1e3) return rtrim(rtrim(number_format($n / 1e3, 1), '0'), '.') . 'K';
    return (string) round($n);
  };

  // Enrolment by class level: every active class level, boys and girls
  $levelName = function ($level) {
    $c = new \App\Models\Classes();
    $c->level = $level;
    try { return $c->level_name ?: 'Level ' . $level; } catch (\Throwable $e) { return 'Level ' . $level; }
  };
  $byLevel = [];
  foreach (\App\Models\Classes::orderBy('level')->pluck('level')->unique() as $lvl) {
    $byLevel[$lvl] = ['name' => $levelName($lvl), 'm' => 0, 'f' => 0];
  }
  foreach (($genderLevelRatio ?? []) as $row) {
    $row = (array) $row;
    $lvl = $row['level'];
    $byLevel[$lvl] ??= ['name' => $levelName($lvl), 'm' => 0, 'f' => 0];
    $byLevel[$lvl][strtolower($row['gender'] ?? '') === 'female' ? 'f' : 'm'] += (int) $row['total'];
  }
  ksort($byLevel);
  $levelMax = max(1, ...array_map(fn ($r) => max($r['m'], $r['f']), $byLevel ?: [['m' => 0, 'f' => 0]]));

  // Terms: DATE columns read raw so they stay on the school's calendar day
  $terms = \App\Models\Term::where('school_id', $user->school_id)->orderBy('start_date')->get()->map(function ($t) use ($tz) {
    $s = Carbon::parse($t->getRawOriginal('start_date'), $tz)->startOfDay();
    $e = Carbon::parse($t->getRawOriginal('end_date'), $tz)->endOfDay();
    return (object) [
      'name' => $t->type ?? 'Term',
      'year' => $t->academic_year ?: $s->year,
      'start' => $s, 'end' => $e, 'current' => (bool) $t->is_current,
    ];
  });
  $cur = $terms->firstWhere('current', true);
  $termState = null;
  if ($cur) {
    $termState = $today->lt($cur->start) ? 'upcoming' : ($today->gt($cur->end) ? 'ended' : 'live');
    $termDays = $cur->start->diffInDays($cur->end) + 1;
    $termWeeks = (int) ceil($termDays / 7);
    $termWeek = min($termWeeks, (int) floor($cur->start->diffInDays($today) / 7) + 1);
    $termLeft = $today->diffInDays($cur->end);
    $termSince = $cur->end->diffInDays($today);
    $termPct = $termState === 'live' ? round(($cur->start->diffInDays($today) + 1) / $termDays * 100) : ($termState === 'ended' ? 100 : 0);
  }
  $nextTerm = $terms->first(fn ($t) => $t->start->gt($today));

  // Timeline window: Jan of the current term's year to Dec of this year
  $tlYear = $cur ? $cur->start->year : $today->year;
  $tlStart = Carbon::create($tlYear, 1, 1, 0, 0, 0, $tz);
  $tlEnd = Carbon::create(max($tlYear, $today->year), 12, 31, 23, 59, 59, $tz);
  $tlSpan = $tlStart->diffInSeconds($tlEnd);
  $pos = fn ($d) => max(0, min(100, $tlStart->diffInSeconds($d, false) / $tlSpan * 100));
  $tlTerms = $terms->filter(fn ($t) => $t->end->gte($tlStart) && $t->start->lte($tlEnd))->values();
  $tlMonths = [];
  for ($m = $tlStart->copy(); $m->lte($tlEnd); $m->addMonth()) {
    $tlMonths[] = ['label' => $m->format('M'), 'year' => $m->month === 1 ? $m->year : null, 'left' => $pos($m), 'minor' => !in_array($m->month, [1, 4, 7, 10])];
  }
  $lastEnd = $tlTerms->max('end');
  $gapFrom = $lastEnd && $today->gt($lastEnd) && !$nextTerm ? $pos($lastEnd) : null;

  $calTerms = $terms->map(fn ($t) => ['name' => $t->name . ' ' . $t->year, 'start' => $t->start->toDateString(), 'end' => $t->end->toDateString(), 'current' => $t->current])->values();
  $calFocus = $cur ? ($termState === 'ended' ? $cur->end : ($termState === 'upcoming' ? $cur->start : $today)) : $today;
@endphp

@section('page-style')
  <style>
    .db {
      --db-ink: #0f172a;
      --db-ink-2: #334155;
      --db-muted: #64748b;
      --db-faint: #94a3b8;
      --db-line: #e6e8ee;
      --db-line-2: #f1f3f7;
      --db-surface: #ffffff;
      --db-sunk: #f7f8fb;
      --db-accent: var(--brand);
      --db-accent-soft: #eef0ff;
      --db-boys: #2a78d6;
      --db-girls: #eb6834;
      --db-good: #0ca30c;
      --db-warn: #fab219;
      --db-serious: #ec835a;
      --db-critical: #d03b3b;
      --db-ease: cubic-bezier(0.23, 1, 0.32, 1);
      --db-radius: 14px;
      color: var(--db-ink-2);
      font-size: .875rem;
    }
    .db ::selection { background: var(--db-accent-soft); color: var(--db-ink); }
    .db :focus-visible { outline: 2px solid var(--db-accent); outline-offset: 2px; border-radius: 6px; }
    .db b, .db strong { font-weight: 600; color: var(--db-ink); }
    .db .num { font-variant-numeric: tabular-nums; }

    /* Layout */
    .db-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 20px; }
    .db-grid + .db-grid { margin-top: 20px; }
    .s-12 { grid-column: span 12; } .s-8 { grid-column: span 8; } .s-7 { grid-column: span 7; }
    .s-6 { grid-column: span 6; } .s-5 { grid-column: span 5; } .s-4 { grid-column: span 4; }
    @media (max-width: 1399.98px) { .s-7, .s-5 { grid-column: span 6; } }
    @media (max-width: 1199.98px) { .s-8, .s-7, .s-6, .s-5, .s-4 { grid-column: span 12; } }

    /* Panels */
    .db-panel { background: var(--db-surface); border: 1px solid var(--db-line); border-radius: var(--db-radius); padding: 20px 22px; min-width: 0; position: relative; }
    .db-panel-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
    .db-h2 { font-size: 1rem; font-weight: 600; color: var(--db-ink); margin: 0; letter-spacing: -.005em; }
    .db-note { color: var(--db-muted); font-size: .8125rem; margin: 2px 0 0; }
    .db-link { color: var(--db-accent); font-weight: 500; font-size: .8125rem; text-decoration: none; display: inline-flex; align-items: center; gap: 2px; }
    .db-link:hover { color: var(--brand-text); text-decoration: underline; text-underline-offset: 3px; }
    .db-divider { border: 0; border-top: 1px solid var(--db-line-2); margin: 20px 0; opacity: 1; }

    /* Header */
    .db-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
    .db-title { font-size: 1.625rem; line-height: 1.2; font-weight: 650; color: var(--db-ink); letter-spacing: -.02em; margin: 0 0 6px; }
    .db-sub { margin: 0; color: var(--db-muted); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .db-sub .dot { width: 3px; height: 3px; border-radius: 50%; background: var(--db-faint); }
    .db-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .db-btn { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px; border-radius: 9px; border: 1px solid var(--db-line); background: var(--db-surface); color: var(--db-ink-2); font-weight: 500; text-decoration: none; transition: border-color 150ms ease, background-color 150ms ease, transform 160ms var(--db-ease); }
    .db-btn:hover { border-color: #cbd0dc; color: var(--db-ink); }
    .db-btn:active { transform: scale(0.97); }
    .db-btn i { font-size: 1.05rem; }
    .db-btn--primary { background: var(--db-accent); border-color: var(--db-accent); color: #fff; }
    .db-btn--primary:hover { background: #5458e8; border-color: #5458e8; color: #fff; }
    .db-icon-btn { width: 32px; height: 32px; padding: 0; justify-content: center; }

    /* Term timeline */
    .db-term { display: grid; grid-template-columns: minmax(220px, 300px) 1fr; gap: 28px; align-items: center; }
    .db-term-state { display: flex; gap: 14px; align-items: center; }
    .db-ring { --p: 0; width: 56px; height: 56px; border-radius: 50%; flex-shrink: 0; background: conic-gradient(var(--db-accent) calc(var(--p) * 1%), var(--db-accent-soft) 0); display: grid; place-items: center; }
    .db-ring span { width: 44px; height: 44px; border-radius: 50%; background: var(--db-surface); display: grid; place-items: center; font-weight: 600; font-size: .75rem; color: var(--db-ink); }
    .db-ring.is-ended { background: conic-gradient(#cbd0dc 100%, #eef0f4 0); }
    .db-term-name { font-size: 1.0625rem; font-weight: 600; color: var(--db-ink); line-height: 1.25; }
    .db-term-meta { color: var(--db-muted); font-size: .8125rem; margin-top: 2px; }
    .db-pill { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: .75rem; font-weight: 500; margin-top: 6px; }
    .db-pill i { font-size: .875rem; }
    .db-pill--warn { background: #fff7e6; color: #8a5a00; }
    .db-pill--good { background: #eaf7ea; color: #0b6b0b; }
    .db-pill--info { background: var(--db-accent-soft); color: var(--brand-700); }

    .db-tl { position: relative; padding-top: 22px; }
    .db-tl-track { position: relative; height: 12px; border-radius: 6px; background: var(--db-line-2); }
    .db-tl-seg { position: absolute; top: 0; bottom: 0; border-radius: 4px; background: #c7cdfb; box-shadow: 0 0 0 2px var(--db-surface); cursor: default; transition: filter 150ms ease; }
    .db-tl-seg.is-current { background: var(--db-accent); }
    .db-tl-seg:hover { filter: brightness(.95); }
    .db-tl-seg-label { position: absolute; bottom: calc(100% + 6px); left: 0; font-size: .6875rem; font-weight: 600; color: var(--db-ink-2); white-space: nowrap; }
    .db-tl-gap { position: absolute; top: 0; bottom: 0; border-radius: 4px; background: repeating-linear-gradient(135deg, #fde7b0 0 4px, #fff6dd 4px 8px); }
    .db-tl-gap-label { position: absolute; bottom: calc(100% + 6px); right: 0; font-size: .6875rem; font-weight: 600; color: #8a5a00; white-space: nowrap; }
    .db-tl-today { position: absolute; top: -6px; bottom: -6px; width: 2px; background: var(--db-ink); border-radius: 1px; transform: translateX(-1px); }
    .db-tl-today::after { content: 'Today'; position: absolute; top: calc(100% + 4px); left: 50%; transform: translateX(-50%); font-size: .6875rem; font-weight: 600; color: var(--db-ink); background: var(--db-surface); padding: 0 4px; }
    .db-tl-months { position: relative; height: 30px; margin-top: 6px; }
    .db-tl-month { position: absolute; top: 0; font-size: .6875rem; color: var(--db-faint); padding-left: 4px; border-left: 1px solid var(--db-line); line-height: 1.3; height: 14px; }
    .db-tl-month em { display: block; font-style: normal; font-weight: 600; color: var(--db-muted); margin-top: 2px; }

    /* KPI band */
    .db-band { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); background: var(--db-surface); border: 1px solid var(--db-line); border-radius: var(--db-radius); margin-top: 20px; }
    .db-kpi { padding: 18px 22px; min-width: 0; }
    .db-kpi + .db-kpi { border-left: 1px solid var(--db-line-2); }
    .db-kpi-label { color: var(--db-muted); font-size: .8125rem; display: flex; align-items: center; gap: 6px; }
    .db-kpi-label i { font-size: 1rem; color: var(--db-faint); }
    .db-kpi-value { font-size: 1.75rem; font-weight: 650; color: var(--db-ink); letter-spacing: -.02em; line-height: 1.15; margin-top: 8px; white-space: nowrap; }
    .db-kpi-value small { font-size: .8125rem; font-weight: 500; color: var(--db-muted); letter-spacing: 0; margin-right: 3px; }
    .db-kpi-foot { color: var(--db-muted); font-size: .8125rem; margin-top: 4px; }
    .db-mini { display: flex; height: 6px; gap: 2px; margin-top: 10px; }
    .db-mini span { border-radius: 3px; }
    .db-band:not(:has(> .db-kpi:nth-child(4))) { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    /* Mid widths: 3 over 2 on a 6-track grid so the second row has no empty cell */
    @media (min-width: 768px) and (max-width: 1399.98px) {
      .db-band { grid-template-columns: repeat(6, minmax(0, 1fr)); }
      .db-kpi { grid-column: span 2; }
      .db-kpi:nth-child(4):nth-last-child(2), .db-kpi:nth-child(5):last-child { grid-column: span 3; }
      .db-kpi:nth-child(4) { border-left: 0; }
      .db-kpi:nth-child(n+4) { border-top: 1px solid var(--db-line-2); }
    }
    @media (max-width: 767.98px) {
      .db-band { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .db-kpi { padding: 16px; } .db-kpi-value { font-size: 1.375rem; }
      .db-kpi:nth-child(n) { border-left: 0; border-top: 1px solid var(--db-line-2); }
      .db-kpi:nth-child(even) { border-left: 1px solid var(--db-line-2); }
      .db-kpi:nth-child(-n+2) { border-top: 0; }
      .db-kpi:last-child:nth-child(odd) { grid-column: span 2; }
    }

    /* Segmented control */
    .db-seg { position: relative; display: inline-flex; padding: 3px; background: var(--db-sunk); border: 1px solid var(--db-line); border-radius: 10px; }
    .db-seg button { position: relative; z-index: 1; border: 0; background: none; padding: 5px 12px; font-size: .8125rem; font-weight: 500; color: var(--db-muted); border-radius: 7px; transition: color 150ms ease; white-space: nowrap; }
    .db-seg button[aria-pressed="true"] { color: var(--db-ink); }
    .db-seg button:active { transform: scale(0.97); }
    .db-seg-thumb { position: absolute; top: 3px; bottom: 3px; left: 0; border-radius: 7px; background: var(--db-surface); box-shadow: 0 1px 2px rgba(15, 23, 42, .08), 0 0 0 1px rgba(15, 23, 42, .04); opacity: 0; }
    .db-seg.is-ready .db-seg-thumb { opacity: 1; }
    .db-seg.is-gliding .db-seg-thumb { transition: transform 220ms var(--db-ease), width 220ms var(--db-ease); }

    /* Fees */
    .db-fees-top { display: grid; grid-template-columns: auto 1fr; gap: 28px; align-items: end; }
    .db-big { font-size: 2.25rem; font-weight: 650; color: var(--db-ink); letter-spacing: -.025em; line-height: 1; }
    .db-big small { font-size: .9375rem; font-weight: 500; color: var(--db-muted); letter-spacing: 0; margin-right: 4px; }
    .db-big-sub { color: var(--db-muted); margin-top: 8px; }
    .db-rate-row { display: flex; justify-content: space-between; font-size: .8125rem; color: var(--db-muted); margin-bottom: 8px; }
    .db-rate-row b { font-size: .9375rem; }
    .db-bar { height: 10px; border-radius: 5px; background: var(--db-line-2); overflow: hidden; display: flex; gap: 2px; }
    .db-bar-fill { --p: 0; height: 100%; width: 100%; border-radius: 4px; background: var(--db-boys); transform-origin: left; transform: scaleX(var(--p)); transition: transform 700ms var(--db-ease); }
    .db-legend { display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: .75rem; color: var(--db-muted); margin-top: 10px; }
    .db-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .db-legend i { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }
    .db-classes { list-style: none; margin: 0; padding: 0; transition: opacity 150ms ease; }
    .is-loading .db-classes { opacity: .45; }
    .db-class { display: grid; grid-template-columns: 56px 1fr 128px; gap: 16px; align-items: center; padding: 10px 0; }
    .db-class + .db-class { border-top: 1px solid var(--db-line-2); }
    .db-class-name { font-weight: 600; color: var(--db-ink); }
    .db-track { height: 8px; border-radius: 4px; background: var(--db-line-2); overflow: hidden; }
    .db-fill { --p: 0; height: 100%; border-radius: 4px; background: var(--db-boys); transform-origin: left; transform: scaleX(var(--p)); transition: transform 700ms var(--db-ease); }
    .db-class-meta { display: flex; justify-content: space-between; font-size: .75rem; color: var(--db-muted); margin-top: 6px; }
    .db-class-owed { text-align: right; line-height: 1.25; }
    .db-class-owed span { display: block; font-size: .75rem; color: var(--db-muted); }
    .db-class-owed.is-clear b { color: #0b6b0b; }

    .db-aged-bar { display: flex; gap: 2px; height: 14px; border-radius: 5px; overflow: hidden; background: var(--db-line-2); }
    .db-aged-bar span { height: 100%; border-radius: 4px; min-width: 0; transition: filter 150ms ease; }
    .db-aged-bar span:hover { filter: brightness(1.08); }
    .db-aged-list { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-top: 14px; }
    .db-aged-item { font-size: .75rem; color: var(--db-muted); min-width: 0; }
    .db-aged-item i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
    .db-aged-item b { display: block; font-size: .875rem; margin-top: 4px; }
    .db-aged-item.is-zero b { color: var(--db-faint); font-weight: 500; }
    .db-callout { display: flex; gap: 10px; align-items: flex-start; padding: 10px 12px; border-radius: 10px; background: #fdf1f1; color: #8f2424; font-size: .8125rem; margin-top: 14px; }
    .db-callout i { font-size: 1.1rem; margin-top: 1px; }
    .db-callout b { color: inherit; }
    @media (max-width: 767.98px) {
      .db-fees-top { grid-template-columns: 1fr; gap: 16px; }
      .db-class { grid-template-columns: 44px 1fr; }
      .db-class-owed { grid-column: 2; text-align: left; display: flex; gap: 6px; align-items: baseline; }
      .db-class-owed span { display: inline; }
      .db-aged-list { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    /* Calendar */
    .db-cal-nav { display: flex; align-items: center; gap: 4px; }
    .db-cal-title { font-weight: 600; color: var(--db-ink); min-width: 118px; text-align: center; }
    .db-cal { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; }
    .db-cal-dow { font-size: .6875rem; color: var(--db-faint); text-align: center; padding-bottom: 4px; font-weight: 500; }
    .db-day { position: relative; aspect-ratio: 1 / 1; border-radius: 8px; display: grid; place-items: center; font-size: .8125rem; color: var(--db-ink-2); background: var(--db-sunk); border: 0; padding: 0; }
    .db-day.is-out { background: transparent; color: #cbd0dc; }
    .db-day.is-term { background: var(--db-accent-soft); }
    .db-day.is-weekend:not(.has-data) { color: var(--db-faint); }
    .db-day.has-data { color: #fff; font-weight: 600; cursor: default; }
    .db-day.has-data.lite { color: var(--db-ink); }
    .db-day.is-today { box-shadow: inset 0 0 0 2px var(--db-ink); }
    .db-day .mk { position: absolute; top: 3px; right: 3px; width: 6px; height: 6px; border-radius: 50%; background: var(--db-accent); box-shadow: 0 0 0 1.5px var(--db-surface); }
    .db-cal-key { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 12px; font-size: .75rem; color: var(--db-muted); }
    .db-ramp { display: inline-flex; align-items: center; gap: 2px; }
    .db-ramp i { width: 14px; height: 10px; border-radius: 2px; display: inline-block; }
    .db-key-sw { display: inline-flex; align-items: center; gap: 6px; }
    .db-key-sw i { width: 10px; height: 10px; border-radius: 3px; background: var(--db-accent-soft); display: inline-block; }
    .db-key-sw .dotk { width: 6px; height: 6px; border-radius: 50%; background: var(--db-accent); }
    .db-cal-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-top: 16px; }
    .db-cal-stat { background: var(--db-sunk); border-radius: 10px; padding: 10px 12px; }
    .db-cal-stat span { display: block; font-size: .75rem; color: var(--db-muted); }
    .db-cal-stat b { font-size: 1.0625rem; }
    .db-alerts { list-style: none; margin: 16px 0 0; padding: 0; display: grid; gap: 8px; }
    .db-alert { display: flex; gap: 10px; align-items: flex-start; padding: 10px 12px; border-radius: 10px; border: 1px solid var(--db-line); }
    .db-alert-ic { width: 28px; height: 28px; border-radius: 8px; display: grid; place-items: center; flex-shrink: 0; font-size: 1rem; }
    .db-alert--warning .db-alert-ic { background: #fff4d9; color: #8a5a00; }
    .db-alert--danger .db-alert-ic { background: #fbe4e4; color: #a32424; }
    .db-alert--info .db-alert-ic { background: var(--db-accent-soft); color: var(--brand-700); }
    .db-alert-t { font-weight: 600; color: var(--db-ink); font-size: .8125rem; }
    .db-alert-m { color: var(--db-muted); font-size: .75rem; }

    /* Tooltip */
    .db-tip { position: fixed; z-index: 2000; pointer-events: none; background: var(--db-ink); color: #fff; font-size: .75rem; line-height: 1.45; padding: 8px 10px; border-radius: 8px; box-shadow: 0 6px 20px rgba(15, 23, 42, .18); opacity: 0; transform: translateY(4px) scale(.98); transform-origin: bottom center; transition: opacity 125ms ease, transform 125ms var(--db-ease); max-width: 240px; }
    .db-tip.is-on { opacity: 1; transform: none; }
    .db-tip b { color: #fff; }
    .db-tip .row { display: flex; justify-content: space-between; gap: 14px; }
    .db-tip .sw { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: 6px; }
    .db-tip .muted { color: #cbd5e1; }

    /* Butterfly */
    .db-fly { display: grid; gap: 0; }
    .db-fly-head, .db-fly-row { display: grid; grid-template-columns: 1fr 72px 1fr; align-items: center; gap: 10px; }
    .db-fly-head { font-size: .75rem; color: var(--db-muted); padding-bottom: 8px; border-bottom: 1px solid var(--db-line-2); }
    .db-fly-head > :first-child { text-align: right; }
    .db-fly-row { padding: 7px 0; cursor: default; border-radius: 8px; transition: background-color 150ms ease; }
    .db-fly-row:hover { background: var(--db-sunk); }
    .db-fly-side { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .db-fly-side.l { flex-direction: row-reverse; }
    .db-fly-bar { height: 12px; border-radius: 4px; min-width: 2px; transition: transform 600ms var(--db-ease); }
    .db-fly-side.l .db-fly-bar { background: var(--db-boys); transform-origin: right; }
    .db-fly-side.r .db-fly-bar { background: var(--db-girls); transform-origin: left; }
    .db-fly-side em { font-style: normal; font-size: .75rem; color: var(--db-ink-2); font-weight: 500; }
    .db-fly-mid { text-align: center; line-height: 1.15; }
    .db-fly-mid b { display: block; }
    .db-fly-mid span { font-size: .6875rem; color: var(--db-faint); }
    .db-fly-row.is-empty .db-fly-mid b { color: var(--db-faint); }
    .db-fly-row.is-empty em { color: var(--db-faint); }
    .db-fly.is-pre .db-fly-bar { transform: scaleX(0); }

    /* Payments */
    .db-feed { list-style: none; margin: 0; padding: 0; }
    .db-pay { display: grid; grid-template-columns: 36px 1fr auto; gap: 12px; align-items: center; padding: 10px 0; }
    .db-pay + .db-pay { border-top: 1px solid var(--db-line-2); }
    .db-avatar { width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; font-size: .75rem; font-weight: 600; background: var(--db-sunk); color: var(--db-ink-2); border: 1px solid var(--db-line); }
    .db-pay-name { font-weight: 600; color: var(--db-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .db-pay-ref { font-size: .75rem; color: var(--db-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .db-pay-who { min-width: 0; }
    .db-pay-amt { text-align: right; line-height: 1.3; }
    .db-pay-amt span { display: block; font-size: .75rem; color: var(--db-muted); }
    .db-chan { margin-bottom: 16px; }
    .db-chan-bar { display: flex; gap: 2px; height: 10px; border-radius: 4px; overflow: hidden; background: var(--db-line-2); }
    .db-chan-bar span { border-radius: 4px; }
    .db-chan-cap { font-size: .75rem; color: var(--db-muted); margin-bottom: 8px; }
    .db-feed-foot { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-top: 12px; font-size: .75rem; color: var(--db-muted); }
    .db-skel { height: 12px; border-radius: 6px; background: linear-gradient(90deg, var(--db-line-2) 25%, #e9ecf2 50%, var(--db-line-2) 75%); background-size: 200% 100%; animation: db-shimmer 1.2s linear infinite; }
    .db-skel.round { width: 36px; height: 36px; border-radius: 10px; }
    @keyframes db-shimmer { to { background-position: -200% 0; } }
    .is-spinning i { animation: db-spin 700ms linear infinite; }
    @keyframes db-spin { to { transform: rotate(360deg); } }
    .db-empty { text-align: center; color: var(--db-muted); padding: 28px 12px; font-size: .8125rem; list-style: none; }
    .db-empty i { display: block; font-size: 1.75rem; color: #cbd0dc; margin-bottom: 8px; }
    .db-empty strong { display: block; color: var(--db-ink-2); margin-bottom: 2px; }

    /* Staff */
    .db-staff { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 28px; }
    .db-staff-col h3 { font-size: .8125rem; font-weight: 600; color: var(--db-ink); margin: 0 0 12px; }
    .db-stat-pair { display: flex; gap: 24px; }
    .db-stat-pair div span { display: block; font-size: .75rem; color: var(--db-muted); }
    .db-stat-pair div b { font-size: 1.375rem; letter-spacing: -.015em; }
    .db-hbars { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
    .db-hbar-top { display: flex; justify-content: space-between; gap: 8px; font-size: .8125rem; margin-bottom: 5px; }
    .db-hbar-top span { color: var(--db-ink-2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .db-tag { display: inline-flex; align-items: center; gap: 3px; font-size: .6875rem; font-weight: 500; color: #0b6b0b; background: #eaf7ea; padding: 1px 6px; border-radius: 999px; margin-left: 6px; }
    @media (max-width: 991.98px) { .db-staff { grid-template-columns: 1fr; gap: 24px; } }

    /* Quick actions */
    .db-quick { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .db-quick a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; border: 1px solid var(--db-line); color: var(--db-ink-2); text-decoration: none; font-weight: 500; font-size: .8125rem; transition: border-color 150ms ease, background-color 150ms ease, transform 160ms var(--db-ease); }
    .db-quick a:hover { border-color: #cbd0dc; background: var(--db-sunk); color: var(--db-ink); }
    .db-quick a:active { transform: scale(0.97); }
    .db-quick i { font-size: 1.125rem; color: var(--db-accent); }

    /* Entrance */
    .db-rise { animation: db-rise 380ms var(--db-ease) both; }
    .db-rise:nth-of-type(2) { animation-delay: 40ms; } .db-rise:nth-of-type(3) { animation-delay: 80ms; }
    @keyframes db-rise { from { opacity: 0; transform: translateY(6px); } }

    @media (max-width: 991.98px) {
      .db-term { grid-template-columns: 1fr; gap: 18px; }
      .db-tl-month.is-minor { font-size: 0; }
      .db-tl-seg-label { display: none; }
    }
    @media (max-width: 575.98px) {
      .db-panel { padding: 16px; }
      .db-title { font-size: 1.375rem; }
      .db-big { font-size: 1.875rem; }
      .db-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
      .db-tl-gap-label { display: none; }
    }
    @media (prefers-reduced-motion: reduce) {
      .db-rise, .db-skel { animation: none; }
      .db-fill, .db-bar-fill, .db-fly-bar, .db-seg-thumb, .db-tip { transition: none !important; }
    }
    /* Kit bridge: the dashboard accent follows the app's indigo --tk-primary. */
    .sp-page.db-hub { max-width: none; }
    html body[data-theme="dark"] .db.sp-page { --db-accent: var(--brand-300); --db-accent-soft: rgba(var(--brand-400-rgb), .14); }
  </style>
@endsection

@section('content')

  <div class="db sp-page db-hub">

    {{-- Header --}}
    <x-sp.page-header class="db-rise" :eyebrow="$today->format('l, j F Y')" :title="$greeting . ', ' . $firstName" :lede="$schoolName">
      <x-slot:actions>
        <a href="{{ route('students.index') }}" class="sp-button sp-quiet"><i class="bx bx-group" aria-hidden="true"></i> Students</a>
        @can('view reports', '')
          <a href="{{ route('fees.all-past-payments') }}" class="sp-button sp-go"><i class="bx bx-receipt" aria-hidden="true"></i> Payments</a>
        @endcan
      </x-slot:actions>
    </x-sp.page-header>

    {{-- Academic calendar --}}
    <section class="db-panel db-rise" aria-label="Academic calendar">
      <div class="db-term">
        <div class="db-term-state">
          @if($cur)
            <div class="db-ring {{ $termState === 'ended' ? 'is-ended' : '' }}" style="--p: {{ $termPct }}"
                 role="img" aria-label="{{ $termPct }}% of the term elapsed"><span>{{ $termPct }}%</span></div>
            <div>
              <div class="db-term-name">{{ $cur->name }} {{ $cur->year }}</div>
              <div class="db-term-meta">{{ $cur->start->format('j M') }} – {{ $cur->end->format('j M Y') }} · {{ $termWeeks }} weeks</div>
              @if($termState === 'live')
                <span class="db-pill db-pill--good"><i class="bx bx-time-five"></i>Week {{ $termWeek }} · {{ $termLeft }} {{ Str::plural('day', $termLeft) }} left</span>
              @elseif($termState === 'upcoming')
                <span class="db-pill db-pill--info"><i class="bx bx-calendar"></i>Starts in {{ $today->diffInDays($cur->start) }} days</span>
              @else
                <span class="db-pill db-pill--warn"><i class="bx bx-error"></i>Ended {{ $termSince }} {{ Str::plural('day', $termSince) }} ago</span>
              @endif
            </div>
          @else
            <div class="db-ring is-ended"><span>—</span></div>
            <div>
              <div class="db-term-name">No current term</div>
              <div class="db-term-meta">Fee and attendance figures need an active term.</div>
            </div>
          @endif
        </div>

        <div>
          <div class="db-tl" id="db-tl">
            <div class="db-tl-track">
              @foreach($tlTerms as $t)
                @php $l = $pos($t->start); $w = max($pos($t->end) - $l, .6); @endphp
                <div class="db-tl-seg {{ $t->current ? 'is-current' : '' }}" style="left: {{ $l }}%; width: {{ $w }}%"
                     data-tip="<b>{{ $t->name }} {{ $t->year }}</b><div class='muted'>{{ $t->start->format('j M') }} – {{ $t->end->format('j M Y') }}</div><div>{{ $t->start->diffInDays($t->end) + 1 }} days{{ $t->current ? ' · current' : '' }}</div>"
                     tabindex="0" aria-label="{{ $t->name }} {{ $t->year }}, {{ $t->start->format('j M') }} to {{ $t->end->format('j M Y') }}">
                  <span class="db-tl-seg-label">{{ Str::of($t->name)->replace(' Term', '') }}</span>
                </div>
              @endforeach
              @if(!is_null($gapFrom))
                <div class="db-tl-gap" style="left: calc({{ $gapFrom }}% + 3px); width: calc({{ $pos($today) - $gapFrom }}% - 3px)"
                     data-tip="<b>No term scheduled</b><div class='muted'>Since {{ $lastEnd->format('j M Y') }}</div>">
                  <span class="db-tl-gap-label">No term scheduled</span>
                </div>
              @endif
              <div class="db-tl-today" style="left: {{ $pos($today) }}%"></div>
            </div>
            <div class="db-tl-months" aria-hidden="true">
              @foreach($tlMonths as $m)
                <span class="db-tl-month {{ $m['minor'] ? 'is-minor' : '' }}" style="left: {{ $m['left'] }}%">{{ $m['label'] }}@if($m['year'])<em>{{ $m['year'] }}</em>@endif</span>
              @endforeach
            </div>
          </div>
          @if($termState === 'ended' && !$nextTerm)
            <div class="d-flex flex-wrap align-items-center gap-2 mt-1" style="font-size:.8125rem">
              <span>The next term hasn't been set up, so dates and fee targets below still refer to {{ $cur->name }} {{ $cur->year }}.</span>
              <a href="{{ route('terms.index', ['setup' => 1]) }}" class="db-link">Set up next term <i class="bx bx-right-arrow-alt"></i></a>
            </div>
          @elseif($nextTerm)
            <div class="db-note mt-1">Next: {{ $nextTerm->name }} {{ $nextTerm->year }} starts {{ $nextTerm->start->format('j M Y') }}</div>
          @endif
        </div>
      </div>
    </section>

    {{-- KPI band --}}
    <section class="db-band db-rise" aria-label="Key figures">
      <div class="db-kpi">
        <div class="db-kpi-label"><i class="bx bx-group"></i>Students</div>
        <div class="db-kpi-value">{{ number_format($totalStudents) }}</div>
        <div class="db-mini" role="img" aria-label="{{ $maleStudents }} boys, {{ $femaleStudents }} girls">
          <span style="flex: {{ max($maleStudents, 0.01) }}; background: var(--db-boys)"></span>
          <span style="flex: {{ max($femaleStudents, 0.01) }}; background: var(--db-girls)"></span>
        </div>
        <div class="db-kpi-foot">{{ number_format($maleStudents) }} boys · {{ number_format($femaleStudents) }} girls</div>
      </div>
      @can('view reports|view-academic-reports')
        <div class="db-kpi">
          <div class="db-kpi-label"><i class="bx bx-wallet"></i>Collected this term</div>
          <div class="db-kpi-value" title="UGX {{ number_format($fcCollected) }}"><small>UGX</small>{{ $short($fcCollected) }}</div>
          <div class="db-kpi-foot">{{ is_null($fcRate) ? 'No fee targets set' : $fcRate . '% of UGX ' . $short($fcExpected) . ' expected' }}</div>
        </div>
        <div class="db-kpi">
          <div class="db-kpi-label"><i class="bx bx-time"></i>Outstanding</div>
          <div class="db-kpi-value" title="UGX {{ number_format($fcBalance) }}"><small>UGX</small>{{ $short($fcBalance) }}</div>
          <div class="db-kpi-foot" id="db-kpi-arrears">Across {{ count($fc['classes'] ?? []) }} {{ Str::plural('class', count($fc['classes'] ?? [])) }}</div>
        </div>
      @endcan
      <div class="db-kpi">
        <div class="db-kpi-label"><i class="bx bx-chalkboard"></i>Teachers</div>
        <div class="db-kpi-value">{{ number_format($totalTeachers) }}</div>
        <div class="db-kpi-foot">{{ $perTeacher ? $perTeacher . ' students per teacher' : 'No teachers added' }}</div>
      </div>
      <div class="db-kpi">
        <div class="db-kpi-label"><i class="bx bx-building-house"></i>Classes</div>
        <div class="db-kpi-value">{{ $totalClasses }}<small style="margin-left:6px">· {{ $totalStreams }} {{ Str::plural('stream', $totalStreams) }}</small></div>
        <div class="db-kpi-foot">{{ $perClass ? 'About ' . $perClass . ' students per class' : 'No classes yet' }}</div>
      </div>
    </section>

    <div class="db-grid" style="margin-top:20px">
      {{-- Fees --}}
      @can('view reports|view-academic-reports')
        <section class="db-panel s-8" id="db-collect" aria-labelledby="db-collect-h">
          <div class="db-panel-head">
            <div>
              <h2 class="db-h2" id="db-collect-h">Fee collection</h2>
              <p class="db-note">Collected against expected fees, by class</p>
            </div>
            <div class="db-seg" role="group" aria-label="Period">
              <span class="db-seg-thumb" aria-hidden="true"></span>
              <button type="button" data-period="current_term" aria-pressed="true">This term</button>
              <button type="button" data-period="last_month" aria-pressed="false">Last month</button>
              <button type="button" data-period="last_quarter" aria-pressed="false">Last quarter</button>
            </div>
          </div>

          <div class="db-fees-top">
            <div>
              <div class="db-big" id="db-collected"><small>UGX</small>—</div>
              <div class="db-big-sub">collected of <b id="db-expected">—</b> expected</div>
            </div>
            <div>
              <div class="db-rate-row"><span>Collection rate</span><b id="db-rate">—</b></div>
              <div class="db-bar" id="db-rate-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Collection rate">
                <div class="db-bar-fill" id="db-rate-fill"></div>
              </div>
              <div class="db-legend"><span><i style="background:var(--db-boys)"></i>Collected</span><span><i style="background:var(--db-line-2);box-shadow:inset 0 0 0 1px var(--db-line)"></i>Still to collect</span></div>
            </div>
          </div>

          <hr class="db-divider">

          <ul class="db-classes" id="db-classes" aria-label="Collection by class"></ul>

          <hr class="db-divider">

          <div id="db-aged">
            <div class="db-panel-head" style="margin-bottom:12px">
              <div>
                <h3 class="db-h2" style="font-size:.9375rem">How old the balances are</h3>
                <p class="db-note" id="db-aged-note">Outstanding fees by days overdue</p>
              </div>
              <a href="{{ route('fee-reports.aged-receivables') }}" class="db-link">Aged receivables <i class="bx bx-right-arrow-alt"></i></a>
            </div>
            <div class="db-aged-bar" id="db-aged-bar" role="img" aria-label="Loading"><span class="db-skel" style="flex:1;height:100%"></span></div>
            <div class="db-aged-list" id="db-aged-list"></div>
            <div id="db-aged-callout"></div>
          </div>
        </section>
      @endcan

      {{-- Right rail: attendance calendar + actions --}}
      <div class="s-4 d-flex flex-column" style="gap:20px; min-width:0">
        @can('view attendance')
          <section class="db-panel" id="db-cal-panel" aria-labelledby="db-cal-h">
            <div class="db-panel-head" style="margin-bottom:14px">
              <div>
                <h2 class="db-h2" id="db-cal-h">Attendance</h2>
                <p class="db-note">Daily rate on recorded days</p>
              </div>
              <a href="{{ route('attendance.calendar') }}" class="db-link">Calendar <i class="bx bx-right-arrow-alt"></i></a>
            </div>
            <div class="d-flex align-items-center justify-content-between mb-2">
              <div class="db-cal-nav">
                <button type="button" class="db-btn db-icon-btn" id="db-cal-prev" aria-label="Previous month"><i class="bx bx-chevron-left"></i></button>
                <span class="db-cal-title" id="db-cal-title" aria-live="polite">—</span>
                <button type="button" class="db-btn db-icon-btn" id="db-cal-next" aria-label="Next month"><i class="bx bx-chevron-right"></i></button>
              </div>
              <button type="button" class="db-btn" id="db-cal-today" style="height:32px;padding:0 10px;font-size:.8125rem">Today</button>
            </div>
            <div class="db-cal" id="db-cal" role="grid" aria-label="Attendance calendar"></div>
            <div class="db-cal-key">
              <span class="db-ramp" aria-label="Attendance rate, lower to higher">Lower
                <i style="background:#cde2fb"></i><i style="background:#86b6ef"></i><i style="background:#3987e5"></i><i style="background:#1c5cab"></i><i style="background:#0d366b"></i> Higher</span>
              <span class="db-key-sw"><i></i>Term days</span>
              <span class="db-key-sw"><span class="dotk"></span>Term starts/ends</span>
            </div>
            <div class="db-cal-stats">
              <div class="db-cal-stat"><span>Days recorded</span><b id="db-cal-days">—</b></div>
              <div class="db-cal-stat"><span>Average rate</span><b id="db-cal-avg">—</b></div>
              <div class="db-cal-stat"><span>Absences</span><b id="db-cal-abs">—</b></div>
            </div>
            <ul class="db-alerts" id="db-alerts" aria-label="Attendance alerts"></ul>
          </section>
        @endcan

      </div>
    </div>

    <div class="db-grid">
      {{-- Enrolment --}}
      <section class="db-panel s-7" aria-labelledby="db-enrol-h">
        <div class="db-panel-head">
          <div>
            <h2 class="db-h2" id="db-enrol-h">Enrolment by class</h2>
            <p class="db-note">{{ number_format($totalStudents) }} students · {{ $malePct }}% boys, {{ 100 - $malePct }}% girls</p>
          </div>
          <div class="db-legend" style="margin:0"><span><i style="background:var(--db-boys)"></i>Boys</span><span><i style="background:var(--db-girls)"></i>Girls</span></div>
        </div>
        @if(count($byLevel))
          <div class="db-fly is-pre" id="db-fly">
            <div class="db-fly-head"><span>Boys</span><span class="text-center">Class</span><span>Girls</span></div>
            @foreach($byLevel as $r)
              @php $tot = $r['m'] + $r['f']; @endphp
              <div class="db-fly-row {{ $tot ? '' : 'is-empty' }}"
                   data-tip="<b>{{ $r['name'] }}</b><div class='row'><span><i class='sw' style='background:#2a78d6'></i>Boys</span><b>{{ $r['m'] }}</b></div><div class='row'><span><i class='sw' style='background:#eb6834'></i>Girls</span><b>{{ $r['f'] }}</b></div><div class='row muted'><span>Total</span><span>{{ $tot }}</span></div>">
                <div class="db-fly-side l"><span class="db-fly-bar" style="width: {{ $r['m'] / $levelMax * 85 }}%"></span><em>{{ $r['m'] ?: '' }}</em></div>
                <div class="db-fly-mid"><b>{{ $r['name'] }}</b><span>{{ $tot ? $tot . ' total' : 'No students' }}</span></div>
                <div class="db-fly-side r"><span class="db-fly-bar" style="width: {{ $r['f'] / $levelMax * 85 }}%"></span><em>{{ $r['f'] ?: '' }}</em></div>
              </div>
            @endforeach
          </div>
        @else
          <div class="db-empty"><i class="bx bx-group"></i><strong>No classes yet</strong>Add classes and students to see enrolment.</div>
        @endif
      </section>

      {{-- Payments --}}
      @can('view reports', '')
        <section class="db-panel s-5" aria-labelledby="db-feed-h">
          <div class="db-panel-head">
            <div>
              <h2 class="db-h2" id="db-feed-h">Recent payments</h2>
              <p class="db-note">Latest fee payments received</p>
            </div>
            <button type="button" class="db-btn db-icon-btn" id="db-feed-refresh" aria-label="Refresh payments"><i class="bx bx-refresh"></i></button>
          </div>
          <div class="db-chan" id="db-chan" hidden>
            <div class="db-chan-cap" id="db-chan-cap">How the last payments came in</div>
            <div class="db-chan-bar" id="db-chan-bar"></div>
            <div class="db-legend" id="db-chan-legend"></div>
          </div>
          <ul class="db-feed" id="db-feed" data-school-id="{{ $user->school_id }}" data-limit="8" aria-live="polite"></ul>
          <div class="db-feed-foot">
            <span id="db-feed-stamp">Loading…</span>
            <a href="{{ route('fees.all-past-payments') }}" class="db-link">All payments <i class="bx bx-right-arrow-alt"></i></a>
          </div>
        </section>
      @endcan
    </div>

    {{-- Staff & departments --}}
    <div class="db-grid">
      <section class="db-panel s-8" aria-labelledby="db-staff-h">
        <div class="db-panel-head">
          <div>
            <h2 class="db-h2" id="db-staff-h">Staff &amp; departments</h2>
            <p class="db-note">{{ $activeTeachers }} of {{ $totalTeachers }} teachers active · {{ $deptWithHod }} of {{ $deptTotal }} departments have a head</p>
          </div>
          <a href="{{ route('teachers.index') }}" class="db-link">Manage teachers <i class="bx bx-right-arrow-alt"></i></a>
        </div>
        <div class="db-staff">
          <div class="db-staff-col">
            <h3>Teaching staff</h3>
            <div class="db-stat-pair">
              <div><span>Male</span><b>{{ $maleTeachers }}</b></div>
              <div><span>Female</span><b>{{ $femaleTeachers }}</b></div>
              <div><span>Students each</span><b>{{ $perTeacher ?? '—' }}</b></div>
            </div>
            <div class="db-mini" style="margin-top:14px" role="img" aria-label="{{ $maleTeachers }} male, {{ $femaleTeachers }} female teachers">
              @if($totalTeachers)
                <span style="flex: {{ max($maleTeachers, 0.0001) }}; background: var(--db-boys)"></span>
                <span style="flex: {{ max($femaleTeachers, 0.0001) }}; background: var(--db-girls)"></span>
              @else
                <span style="flex:1; background: var(--db-line-2)"></span>
              @endif
            </div>
            <div class="db-legend"><span><i style="background:var(--db-boys)"></i>Male</span><span><i style="background:var(--db-girls)"></i>Female</span></div>
            @if($perTeacher && $perTeacher > 40)
              <div class="db-callout" style="background:#fff7e6;color:#8a5a00"><i class="bx bx-error"></i><span><b>{{ $perTeacher }} students per teacher.</b> That is well above a typical 40:1 ratio.</span></div>
            @endif
          </div>

          <div class="db-staff-col">
            <h3>Qualifications</h3>
            @if($qualifications->count())
              <ul class="db-hbars">
                @foreach($qualifications as $q => $n)
                  <li>
                    <div class="db-hbar-top"><span title="{{ $q }}">{{ $q }}</span><b class="num">{{ $n }}</b></div>
                    <div class="db-track"><div class="db-fill" style="--p: {{ $n / $qualMax }}"></div></div>
                  </li>
                @endforeach
              </ul>
            @else
              <div class="db-empty" style="padding:12px 0"><strong>No qualifications recorded</strong></div>
            @endif
            @if($hasExperience)
              <h3 style="margin-top:18px">Experience</h3>
              <ul class="db-hbars">
                @foreach($experience as $lbl => $n)
                  <li><div class="db-hbar-top"><span>{{ $lbl }}</span><b class="num">{{ $n }}</b></div>
                    <div class="db-track"><div class="db-fill" style="--p: {{ $n / max($experience->max(), 1) }}"></div></div></li>
                @endforeach
              </ul>
            @endif
          </div>

          <div class="db-staff-col">
            <h3>Departments <span class="db-note" style="font-weight:400">· by staff</span></h3>
            @if($departments->count())
              <ul class="db-hbars">
                @foreach($departments as $d => $n)
                  <li>
                    <div class="db-hbar-top"><span title="{{ $d }}">{{ $d }}</span><b class="num">{{ $n }}</b></div>
                    <div class="db-track"><div class="db-fill" style="--p: {{ $n / $deptMax }}; background:#6250d6"></div></div>
                  </li>
                @endforeach
              </ul>
              <div class="db-legend">
                @if($deptWithHod >= $deptTotal && $deptTotal > 0)
                  <span><i class="bx bx-check-circle" style="width:auto;height:auto;color:var(--db-good);font-size:.95rem"></i>Every department has a head</span>
                @else
                  <span><i class="bx bx-error" style="width:auto;height:auto;color:#b7791f;font-size:.95rem"></i>{{ $deptTotal - $deptWithHod }} without a head</span>
                @endif
              </div>
            @else
              <div class="db-empty" style="padding:12px 0"><strong>No departments yet</strong></div>
            @endif
          </div>
        </div>
      </section>

      <section class="db-panel s-4" aria-labelledby="db-quick-h">
        <div class="db-panel-head" style="margin-bottom:12px"><h2 class="db-h2" id="db-quick-h">Shortcuts</h2></div>
        <div class="db-quick">
          <a href="{{ route('students.index') }}"><i class="bx bx-user-plus"></i>Students</a>
          <a href="{{ route('classes.index') }}"><i class="bx bx-building-house"></i>Classes</a>
          <a href="{{ route('feesStructures.index') }}"><i class="bx bx-spreadsheet"></i>Fee structures</a>
          <a href="{{ route('terms.index') }}"><i class="bx bx-calendar"></i>Terms</a>
          <a href="{{ route('teachers.index') }}"><i class="bx bx-chalkboard"></i>Teachers</a>
          @can('view attendance')
            <a href="{{ route('attendance.calendar') }}"><i class="bx bx-calendar-check"></i>Attendance</a>
          @endcan
        </div>
      </section>
    </div>

    <div class="db-tip" id="db-tip" role="tooltip"></div>
  </div>
@endsection

@section('page-script')
  <script>
    (function () {
      const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const JSON_HDR = {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}};

      const fmtFull = n => 'UGX ' + Math.round(n).toLocaleString('en-UG');
      const fmtShort = n => {
        const a = Math.abs(n);
        if (a >= 1e9) return (n / 1e9).toFixed(a >= 1e10 ? 0 : 1).replace(/\.0$/, '') + 'B';
        if (a >= 1e6) return (n / 1e6).toFixed(a >= 1e8 ? 0 : 1).replace(/\.0$/, '') + 'M';
        if (a >= 1e3) return (n / 1e3).toFixed(a >= 1e5 ? 0 : 1).replace(/\.0$/, '') + 'K';
        return String(Math.round(n));
      };
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
      const nextFrame = fn => reduceMotion ? fn() : requestAnimationFrame(() => requestAnimationFrame(fn));

      /* ---------- Tooltip (one shared, follows data-tip marks) ---------- */
      const tip = document.getElementById('db-tip');
      let tipTarget = null;
      const placeTip = (x, y) => {
        const r = tip.getBoundingClientRect();
        let left = Math.min(Math.max(8, x - r.width / 2), window.innerWidth - r.width - 8);
        let top = y - r.height - 12;
        if (top < 8) top = y + 18;
        tip.style.left = left + 'px';
        tip.style.top = top + 'px';
      };
      const showTip = (el, x, y) => {
        tipTarget = el;
        tip.innerHTML = el.dataset.tip;
        tip.classList.add('is-on');
        placeTip(x, y);
      };
      const hideTip = () => { tipTarget = null; tip.classList.remove('is-on'); };
      document.addEventListener('pointermove', e => {
        const el = e.target.closest('.db [data-tip]');
        if (!el) { if (tipTarget) hideTip(); return; }
        if (el !== tipTarget) showTip(el, e.clientX, e.clientY); else placeTip(e.clientX, e.clientY);
      });
      document.addEventListener('focusin', e => {
        const el = e.target.closest('.db [data-tip]');
        if (!el) return;
        const r = el.getBoundingClientRect();
        showTip(el, r.left + r.width / 2, r.top);
      });
      document.addEventListener('focusout', hideTip);
      window.addEventListener('scroll', hideTip, {passive: true});

      /* ---------- Butterfly entrance ---------- */
      const fly = document.getElementById('db-fly');
      if (fly) nextFrame(() => fly.classList.remove('is-pre'));

      /* ---------- Fees collection ---------- */
      const collect = document.getElementById('db-collect');

      function renderCollection(data) {
        const list = document.getElementById('db-classes');
        const classes = (data && data.classes) || [];
        const rateFill = document.getElementById('db-rate-fill');

        if (!classes.length) {
          document.getElementById('db-collected').innerHTML = '<small>UGX</small>0';
          document.getElementById('db-expected').textContent = '—';
          document.getElementById('db-rate').textContent = '—';
          rateFill.style.setProperty('--p', 0);
          list.innerHTML = '<li class="db-empty"><i class="bx bx-bar-chart-alt-2"></i><strong>No fees data for this period</strong>No term ran in this period, or nothing was billed for it. Try another period.</li>';
          return;
        }

        const rows = classes.map((name, i) => {
          const expected = Number(data.expected[i]) || 0;
          const collected = Number(data.collected[i]) || 0;
          const balance = data.balance ? Number(data.balance[i]) || 0 : Math.max(expected - collected, 0);
          return {name, expected, collected, balance};
        });
        const tExp = rows.reduce((s, r) => s + r.expected, 0);
        const tCol = rows.reduce((s, r) => s + r.collected, 0);
        const rate = tExp > 0 ? tCol / tExp : 0;

        const colEl = document.getElementById('db-collected');
        colEl.innerHTML = '<small>UGX</small>' + fmtShort(tCol);
        colEl.title = fmtFull(tCol);
        const expEl = document.getElementById('db-expected');
        expEl.textContent = 'UGX ' + fmtShort(tExp);
        expEl.title = fmtFull(tExp);
        document.getElementById('db-rate').textContent = Math.round(rate * 100) + '%';
        document.getElementById('db-rate-bar').setAttribute('aria-valuenow', Math.round(rate * 100));

        rows.sort((a, b) => b.balance - a.balance);
        list.innerHTML = rows.map(r => {
          const p = r.expected > 0 ? Math.min(r.collected / r.expected, 1) : 0;
          const clear = r.balance <= 0;
          const tipHtml = `<b>${esc(r.name)}</b><div class='row'><span><i class='sw' style='background:#2a78d6'></i>Collected</span><span>${fmtFull(r.collected)}</span></div><div class='row'><span>Expected</span><span>${fmtFull(r.expected)}</span></div><div class='row'><span>Balance</span><span>${fmtFull(r.balance)}</span></div>`;
          return `<li class="db-class" data-tip="${esc(tipHtml)}">
            <span class="db-class-name">${esc(r.name)}</span>
            <div>
              <div class="db-track"><div class="db-fill" data-p="${p.toFixed(4)}"></div></div>
              <div class="db-class-meta"><span><b>${fmtShort(r.collected)}</b> of ${fmtShort(r.expected)}</span><span>${Math.round(p * 100)}%</span></div>
            </div>
            <div class="db-class-owed ${clear ? 'is-clear' : ''}"><b>${clear ? 'Cleared' : fmtShort(r.balance)}</b><span>${clear ? 'no balance' : 'outstanding'}</span></div>
          </li>`;
        }).join('');

        const fills = [rateFill, ...list.querySelectorAll('.db-fill')];
        const targets = [rate, ...[...list.querySelectorAll('.db-fill')].map(f => Number(f.dataset.p))];
        nextFrame(() => fills.forEach((f, i) => f.style.setProperty('--p', targets[i])));
      }

      function initSegment(seg, onChange) {
        const thumb = seg.querySelector('.db-seg-thumb');
        const place = () => {
          const active = seg.querySelector('[aria-pressed="true"]');
          if (!active) return;
          thumb.style.width = active.offsetWidth + 'px';
          thumb.style.transform = `translateX(${active.offsetLeft}px)`;
        };
        place();
        seg.classList.add('is-ready');
        requestAnimationFrame(() => seg.classList.add('is-gliding'));
        new ResizeObserver(place).observe(seg);
        seg.addEventListener('click', e => {
          const btn = e.target.closest('button[data-period]');
          if (!btn || btn.getAttribute('aria-pressed') === 'true') return;
          seg.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b === btn)));
          place();
          onChange(btn.dataset.period);
        });
      }

      if (collect) {
        renderCollection({!! json_encode($feesComparison ?? []) !!});
        let req = 0;
        initSegment(collect.querySelector('.db-seg'), period => {
          const id = ++req;
          collect.classList.add('is-loading');
          fetch(`{{ url('/partials/school-partials/fees-comparison') }}/${period}`, JSON_HDR)
            .then(r => r.json())
            .then(json => { if (id === req) renderCollection(json.success ? json.data : null); })
            .catch(() => { if (id === req) renderCollection(null); })
            .finally(() => { if (id === req) collect.classList.remove('is-loading'); });
        });
      }

      /* ---------- Aged receivables ---------- */
      const aged = document.getElementById('db-aged');
      if (aged) {
        // Ordinal blue ramp: older debt is darker
        const RAMP = ['#86b6ef', '#5598e7', '#2a78d6', '#1c5cab', '#0d366b'];
        const bar = document.getElementById('db-aged-bar');
        const listEl = document.getElementById('db-aged-list');
        const callout = document.getElementById('db-aged-callout');
        const fail = msg => {
          bar.innerHTML = '';
          bar.setAttribute('aria-label', msg);
          listEl.innerHTML = `<div class="db-note" style="grid-column:1/-1">${esc(msg)}</div>`;
        };
        fetch(`{{ route('fee-reports.api.aged-receivables-summary') }}`, JSON_HDR)
          .then(r => r.ok ? r.json() : Promise.reject())
          .then(json => {
            const d = json && json.data;
            const buckets = (d && d.bucket_summary) || [];
            if (!buckets.length || !d.total_outstanding) return fail('No outstanding balances. Every student is paid up.');
            const total = Number(d.total_outstanding) || 0;
            const amount = b => Number(String(b.amount).replace(/[^\d.-]/g, '')) || 0;
            bar.innerHTML = buckets.map((b, i) => {
              const a = amount(b);
              if (a <= 0) return '';
              return `<span style="flex:${a};background:${RAMP[i] || RAMP[4]}" data-tip="${esc(`<b>${esc(b.label)}</b><div class='row'><span>Amount</span><span>${fmtFull(a)}</span></div><div class='row'><span>Share</span><span>${Math.round(b.percentage)}%</span></div>`)}"></span>`;
            }).join('');
            bar.setAttribute('aria-label', buckets.map(b => `${b.label}: ${b.amount}`).join('; '));
            listEl.innerHTML = buckets.map((b, i) => {
              const a = amount(b);
              return `<div class="db-aged-item ${a ? '' : 'is-zero'}"><i style="background:${RAMP[i] || RAMP[4]}"></i>${esc(b.label.replace(/\s*\(.*\)/, ''))}<b class="num">${a ? 'UGX ' + fmtShort(a) : '—'}</b></div>`;
            }).join('');
            document.getElementById('db-aged-note').textContent =
              `${fmtFull(total)} owed by ${Number(d.students_count || 0).toLocaleString()} students`;
            const oldest = amount(buckets[buckets.length - 1]);
            if (total > 0 && oldest / total >= 0.5) {
              callout.innerHTML = `<div class="db-callout"><i class="bx bx-error-circle"></i><span><b>${Math.round(oldest / total * 100)}% of the balance is more than 120 days overdue.</b> ${Number(d.high_risk_count || 0).toLocaleString()} students are flagged high risk.</span></div>`;
            }
            const arrears = document.getElementById('db-kpi-arrears');
            if (arrears && d.students_count) arrears.textContent = `${Number(d.students_count).toLocaleString()} students in arrears`;
          })
          .catch(() => fail('Couldn\'t load balance ages.'));
      }

      /* ---------- Attendance calendar ---------- */
      const calEl = document.getElementById('db-cal');
      if (calEl) {
        const TERMS = {!! json_encode($calTerms) !!};
        const TODAY = '{{ $today->toDateString() }}';
        const DOW = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        const HEAT = [[60, '#cde2fb', true], [80, '#86b6ef', true], [90, '#3987e5'], [97, '#1c5cab'], [101, '#0d366b']];
        const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        const title = document.getElementById('db-cal-title');
        const focus = '{{ $calFocus->format('Y-m') }}'.split('-').map(Number);
        let view = new Date(focus[0], focus[1] - 1, 1);
        let req = 0;
        const cache = {};

        const termOn = day => TERMS.find(t => day >= t.start && day <= t.end);
        const edge = day => TERMS.find(t => day === t.start || day === t.end);

        function draw(records) {
          const byDay = {};
          (records || []).forEach(r => { byDay[r.date] = r; });
          const y = view.getFullYear(), m = view.getMonth();
          title.textContent = view.toLocaleDateString(undefined, {month: 'long', year: 'numeric'});
          const first = new Date(y, m, 1);
          const offset = (first.getDay() + 6) % 7;
          const start = new Date(y, m, 1 - offset);
          let html = DOW.map(d => `<div class="db-cal-dow" role="columnheader">${d.slice(0, 2)}</div>`).join('');
          for (let i = 0; i < 42; i++) {
            const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
            if (i >= 35 && d.getMonth() !== m) break;
            const key = iso(d);
            const out = d.getMonth() !== m;
            const rec = !out && byDay[key];
            const term = termOn(key);
            const ed = edge(key);
            const cls = ['db-day'];
            let style = '', tipHtml = '';
            if (out) cls.push('is-out');
            if (!out && term) cls.push('is-term');
            if (d.getDay() === 0 || d.getDay() === 6) cls.push('is-weekend');
            if (key === TODAY) cls.push('is-today');
            const label = d.toLocaleDateString(undefined, {weekday: 'short', day: 'numeric', month: 'short'});
            if (rec) {
              const h = HEAT.find(s => rec.rate < s[0]) || HEAT[HEAT.length - 1];
              cls.push('has-data');
              if (h[2]) cls.push('lite');
              style = `background:${h[1]}`;
              tipHtml = `<b>${esc(label)}</b><div class='row'><span>Rate</span><b>${rec.rate}%</b></div><div class='row'><span>Present</span><span>${rec.present} of ${rec.total}</span></div><div class='row'><span>Absent</span><span>${rec.absent}</span></div>`;
            } else if (!out && term) {
              tipHtml = `<b>${esc(label)}</b><div class='muted'>${esc(term.name)} · no register taken</div>`;
            }
            if (!out && ed) tipHtml += `<div class='muted'>${esc(ed.name)} ${key === ed.start ? 'starts' : 'ends'}</div>`;
            html += `<div class="${cls.join(' ')}" role="gridcell" style="${style}" ${tipHtml ? `data-tip="${esc(tipHtml)}"` : ''} aria-label="${esc(label)}${rec ? ', ' + rec.rate + '% present' : ''}">${out ? '' : d.getDate()}${!out && ed ? '<span class="mk"></span>' : ''}</div>`;
          }
          calEl.innerHTML = html;

          const recs = Object.values(byDay);
          const sumT = recs.reduce((s, r) => s + r.total, 0), sumP = recs.reduce((s, r) => s + r.present, 0);
          document.getElementById('db-cal-days').textContent = recs.length;
          document.getElementById('db-cal-avg').textContent = sumT ? (sumP / sumT * 100).toFixed(1).replace(/\.0$/, '') + '%' : '—';
          document.getElementById('db-cal-abs').textContent = recs.length ? recs.reduce((s, r) => s + r.absent, 0).toLocaleString() : '—';
        }

        function load() {
          const y = view.getFullYear(), m = view.getMonth();
          const key = `${y}-${m}`;
          const id = ++req;
          if (cache[key]) return draw(cache[key]);
          draw([]);
          const s = iso(new Date(y, m, 1)), e = iso(new Date(y, m + 1, 0));
          fetch(`{{ route('attendance.calendar.data') }}?start=${s}&end=${e}`, JSON_HDR)
            .then(r => r.ok ? r.json() : [])
            .then(data => { cache[key] = Array.isArray(data) ? data : []; if (id === req) draw(cache[key]); })
            .catch(() => {});
        }

        document.getElementById('db-cal-prev').addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() - 1, 1); load(); });
        document.getElementById('db-cal-next').addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() + 1, 1); load(); });
        document.getElementById('db-cal-today').addEventListener('click', () => { const t = new Date(); view = new Date(t.getFullYear(), t.getMonth(), 1); load(); });
        load();

        const alertsEl = document.getElementById('db-alerts');
        fetch(`{{ route('attendance.calendar.alerts') }}`, JSON_HDR)
          .then(r => r.ok ? r.json() : {alerts: []})
          .then(json => {
            const alerts = (json && json.alerts) || [];
            if (!alerts.length) {
              alertsEl.innerHTML = '<li class="db-alert db-alert--info"><span class="db-alert-ic"><i class="bx bx-check"></i></span><div><div class="db-alert-t">No attendance alerts</div><div class="db-alert-m">Nobody is below the attendance threshold.</div></div></li>';
              return;
            }
            alertsEl.innerHTML = alerts.map(a => {
              const type = ['warning', 'danger', 'info'].includes(a.type) ? a.type : 'info';
              const icon = /^bx-[\w-]+$/.test(a.icon || '') ? a.icon : 'bx-info-circle';
              return `<li class="db-alert db-alert--${type}"><span class="db-alert-ic"><i class="bx ${icon}"></i></span><div><div class="db-alert-t">${esc(a.title)}</div><div class="db-alert-m">${esc(a.message)}</div></div></li>`;
            }).join('');
          })
          .catch(() => { alertsEl.innerHTML = ''; });
      }

      /* ---------- Recent payments + channel mix ---------- */
      const feed = document.getElementById('db-feed');
      if (feed) {
        const refreshBtn = document.getElementById('db-feed-refresh');
        const stamp = document.getElementById('db-feed-stamp');
        const initials = name => String(name || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase();
        const CHANNELS = [
          ['Cash', '#2a78d6', r => /cash/i.test(r)],
          ['At SACCO', '#eb6834', r => /sacco/i.test(r)],
          ['Bulk upload', '#1baf7a', r => /^bulk/i.test(r)],
          ['Mobile money', '#eda100', r => /^[A-Z0-9.\-]{8,}$/i.test(r) && /\d/.test(r)],
        ];
        const channelOf = ref => (CHANNELS.find(c => c[2](String(ref || '').trim())) || ['Other', '#e87ba4'])[0];

        const skeleton = () => {
          feed.innerHTML = Array.from({length: 5}, () =>
            `<li class="db-pay" aria-hidden="true"><span class="db-skel round"></span>
              <div><div class="db-skel" style="width:55%"></div><div class="db-skel" style="width:35%;margin-top:6px;height:9px"></div></div>
              <div class="db-skel" style="width:70px"></div></li>`).join('');
        };

        const renderMix = items => {
          const box = document.getElementById('db-chan');
          if (items.length < 3) { box.hidden = true; return; }
          const counts = {};
          const sums = {};
          items.forEach(p => { const c = channelOf(p.reference); counts[c] = (counts[c] || 0) + 1; sums[c] = (sums[c] || 0) + (Number(p.amount) || 0); });
          const order = [...CHANNELS.map(c => [c[0], c[1]]), ['Other', '#e87ba4']].filter(c => counts[c[0]]);
          document.getElementById('db-chan-cap').textContent = `How the last ${items.length} payments came in`;
          document.getElementById('db-chan-bar').innerHTML = order.map(([n, col]) =>
            `<span style="flex:${counts[n]};background:${col}" data-tip="${esc(`<b>${n}</b><div class='row'><span>Payments</span><span>${counts[n]}</span></div><div class='row'><span>Value</span><span>${fmtFull(sums[n])}</span></div>`)}"></span>`).join('');
          document.getElementById('db-chan-legend').innerHTML = order.map(([n, col]) =>
            `<span><i style="background:${col}"></i>${n} <b class="num">${counts[n]}</b></span>`).join('');
          box.hidden = false;
        };

        const render = items => {
          if (!items.length) {
            feed.innerHTML = '<li class="db-empty"><i class="bx bx-receipt"></i><strong>No payments yet</strong>New fee payments will show up here.</li>';
            return;
          }
          feed.innerHTML = items.slice(0, Number(feed.dataset.limit)).map(p => {
            const cls = p.class && p.class !== 'N/A' ? esc(p.class) + ' · ' : '';
            const when = p.timestamp ? new Date(p.timestamp).toLocaleString(undefined, {day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit'}) : '';
            return `<li class="db-pay">
              <span class="db-avatar" aria-hidden="true">${esc(initials(p.student_name))}</span>
              <div class="db-pay-who">
                <div class="db-pay-name" title="${esc(p.student_name)}">${esc(p.student_name)}</div>
                <div class="db-pay-ref" title="${esc(p.reference || '')}">${cls}${esc(channelOf(p.reference))}${p.narration ? ' · ' + esc(p.narration) : ''}</div>
              </div>
              <div class="db-pay-amt"><b class="num">${fmtFull(Number(p.amount) || 0)}</b><span title="${esc(when)}">${esc(p.time_ago || when)}</span></div>
            </li>`;
          }).join('');
        };

        let loaded = false;
        const load = () => {
          if (!loaded) skeleton();
          refreshBtn.classList.add('is-spinning');
          refreshBtn.disabled = true;
          fetch(`/api/fees/recent-payments/${feed.dataset.schoolId}/20`, {headers: {'Accept': 'application/json'}})
            .then(r => r.json())
            .then(json => {
              const items = json.success ? json.data || [] : [];
              render(items);
              renderMix(items);
              loaded = true;
              stamp.textContent = 'Updated ' + new Date().toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
            })
            .catch(() => {
              if (!loaded) feed.innerHTML = '<li class="db-empty"><i class="bx bx-wifi-off"></i><strong>Couldn\'t load payments</strong>Check your connection and refresh.</li>';
              stamp.textContent = 'Last refresh failed';
            })
            .finally(() => { refreshBtn.classList.remove('is-spinning'); refreshBtn.disabled = false; });
        };

        refreshBtn.addEventListener('click', load);
        load();
        setInterval(() => { if (!document.hidden) load(); }, 60000);
      }
    })();
  </script>
@endsection
