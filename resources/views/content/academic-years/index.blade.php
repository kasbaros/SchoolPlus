@php
  use Carbon\Carbon;
  use Illuminate\Support\Str;

  $today = Carbon::today();
  $isAdmin = in_array(Auth::user()->role, ['admin', 'super_admin'], true);

  // Newest year first: the current and upcoming years are the ones people act on.
  $allYears = $years->sortByDesc('year')->values();
  $openCount = $allYears->where('status', 'active')->count();
  $closedCount = $allYears->where('status', 'closed')->count();
  $provisionalCount = $allYears->sum(fn ($y) => collect($y['terms'])->where('is_provisional', true)->count());

  $show = in_array(request('show'), ['open', 'closed'], true) ? request('show') : 'all';
  $shown = match ($show) {
    'open' => $allYears->where('status', 'active')->values(),
    'closed' => $allYears->where('status', 'closed')->values(),
    default => $allYears,
  };

  $fmt = fn ($d) => $d ? $d->format('j M Y') : null;
  $short = fn ($d) => $d ? $d->format('j M') : null;

  /*
   * Lay one year's terms out on a strip. The strip runs January to December of the
   * year; if a term was dated outside it (it happens with older data) the strip widens
   * to whole months so nothing is cut off. Overlapping terms go on separate lanes.
   */
  $layout = function (array $y) use ($today) {
    $terms = collect($y['terms']);
    $dated = $terms->filter(fn ($t) => $t->start_date && $t->end_date);
    $starts = $dated->map(fn ($t) => $t->start_date->copy()->startOfDay());
    $ends = $dated->map(fn ($t) => $t->end_date->copy()->startOfDay());

    if (preg_match('/^\d{4}$/', (string) $y['year'])) {
      $from = Carbon::create((int) $y['year'], 1, 1);
      $to = Carbon::create((int) $y['year'], 12, 31);
    } else {
      $from = $starts->min() ?? $today->copy()->startOfYear();
      $to = $ends->max() ?? $today->copy()->endOfYear();
    }
    if ($starts->isNotEmpty() && $starts->min()->lt($from)) $from = $starts->min()->copy();
    if ($ends->isNotEmpty() && $ends->max()->gt($to)) $to = $ends->max()->copy();
    $from = $from->copy()->startOfMonth();
    $to = $to->copy()->endOfMonth()->startOfDay();
    $span = max(1, $from->diffInDays($to) + 1);
    $pct = fn (Carbon $d) => max(0, min(100, $from->diffInDays($d, false) / $span * 100));

    $months = [];
    $cursor = $from->copy();
    $many = $from->diffInMonths($to) >= 12;
    while ($cursor->lte($to)) {
      $months[] = [
        'left' => $pct($cursor),
        'label' => $many ? ($cursor->month % 3 === 1 ? $cursor->format('M y') : '') : $cursor->format('M'),
      ];
      $cursor->addMonth();
    }

    $lanesEnd = [];
    $bars = [];
    foreach ($dated as $t) {
      $s = $t->start_date->copy()->startOfDay();
      $e = $t->end_date->copy()->startOfDay();
      $lane = 0;
      while (isset($lanesEnd[$lane]) && $lanesEnd[$lane]->gte($s)) $lane++;
      $lanesEnd[$lane] = $e;
      $left = $pct($s);
      $bars[] = [
        'term' => $t,
        'left' => $left,
        'width' => max(1.5, $pct($e->copy()->addDay()) - $left),
        'lane' => $lane,
      ];
    }

    $todayPct = $today->betweenIncluded($from, $to) ? $pct($today) : null;

    return ['months' => $months, 'bars' => $bars, 'lanes' => max(1, count($lanesEnd)), 'today' => $todayPct];
  };

  $termState = function ($t) use ($today) {
    if ($t->is_current) return ['now', 'Current'];
    if ($t->is_provisional) return ['prov', 'Provisional'];
    if ($t->end_date && $t->end_date->copy()->startOfDay()->lt($today)) return ['past', 'Ended'];
    if ($t->start_date && $t->start_date->copy()->startOfDay()->gt($today)) return ['next', 'Upcoming'];
    if (!$t->start_date || !$t->end_date) return ['past', 'No dates'];
    return ['next', 'In session'];
  };

  $yearState = function (array $y) use ($today) {
    $terms = collect($y['terms']);
    if ($y['status'] === 'closed') return ['off', 'Closed', 'bx-lock-alt'];
    if ($terms->contains('is_current', true)) return ['on', 'Current year', null];
    if ($terms->isNotEmpty() && $terms->every(fn ($t) => $t->is_provisional)) return ['warn', 'Provisional', null];
    if ($terms->isNotEmpty() && $terms->every(fn ($t) => $t->start_date && $t->start_date->gt($today))) return ['info', 'Upcoming', null];
    return ['open', 'Open', null];
  };

  $ct = $currentTerm ?? null;
  $ctDaysLeft = ($ct && $ct->end_date) ? (int) $today->diffInDays($ct->end_date->copy()->startOfDay(), false) : null;
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Academic Years')

@section('page-style')
<style>
  /* Academic years: one row per year, its terms drawn on a calendar strip. Tokens: --tk-* (glass.css). */
  .ay-page { --ay-lane: 24px; }

  /* Summary */
  .ay-page .sp-stats .sp-num { display: flex; align-items: baseline; gap: .4rem; flex-wrap: wrap; }
  .ay-page .sp-stats .sp-num small { font-weight: 500; }
  .ay-stat-sub { display: block; margin-top: .2rem; font-size: .75rem; color: var(--tk-ink-2); }
  .ay-stat-sub.is-soon { color: var(--tk-warn); font-weight: 600; }

  /* Toolbar */
  .ay-bar-top { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; margin: 0 0 .75rem; }
  .ay-legend { display: flex; flex-wrap: wrap; gap: .35rem 1rem; margin: 0; padding: 0; list-style: none; font-size: .75rem; color: var(--tk-ink-2); }
  .ay-legend li { display: inline-flex; align-items: center; gap: .4rem; }
  .ay-legend i { display: inline-block; width: 18px; height: 8px; border-radius: 3px; }

  /* Year rows */
  .ay-years { list-style: none; margin: 0; padding: 0; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .ay-year { display: grid; grid-template-columns: 168px minmax(0, 1fr) 208px; gap: 1.5rem; padding: 1.25rem 1.25rem 1.1rem; scroll-margin-top: 96px; }
  .ay-year + .ay-year { border-top: 1px solid var(--tk-border); }
  .ay-year.is-closed .ay-num { color: var(--tk-ink-2); }

  .ay-id { min-width: 0; }
  .ay-num { margin: 0 0 .4rem; font-size: 1.6rem; font-weight: 700; line-height: 1; letter-spacing: -.02em; font-variant-numeric: tabular-nums; color: var(--tk-ink); }
  .ay-id .sp-pill { margin-bottom: .45rem; }
  .ay-id .sp-pill.open { background: var(--tk-surface-2); color: var(--tk-ink-2); border: 1px solid var(--tk-border); }
  .ay-id .sp-pill.off::before { display: none; }
  .ay-id .sp-pill .bx { font-size: .85rem; }
  .ay-count { display: block; font-size: .8125rem; color: var(--tk-ink-3); }

  /* Calendar strip */
  .ay-cal { min-width: 0; }
  .ay-track { position: relative; height: calc(var(--lanes, 1) * var(--ay-lane) + 8px); border-radius: 8px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); overflow: hidden; }
  .ay-tick { position: absolute; top: 0; bottom: 0; width: 1px; background: var(--tk-border); }
  .ay-tick:first-child { display: none; }
  .ay-term-bar { position: absolute; top: calc(4px + var(--lane, 0) * var(--ay-lane)); height: calc(var(--ay-lane) - 4px); display: flex; align-items: center; padding: 0 .45rem; border-radius: 5px; font-size: .6875rem; font-weight: 600; line-height: 1; white-space: nowrap; overflow: hidden; text-overflow: clip; transition: filter 160ms ease; }
  .ay-term-bar.past { background: var(--tk-border-strong); color: var(--tk-ink-2); }
  .ay-term-bar.now { background: var(--tk-primary); color: var(--tk-primary-ink); }
  .ay-term-bar.next { background: var(--tk-primary-soft); color: var(--tk-primary-strong); box-shadow: inset 0 0 0 1px var(--tk-primary); }
  .ay-term-bar.prov { background: var(--tk-warn-soft); color: var(--tk-warn); outline: 1px dashed var(--tk-warn); outline-offset: -1px; }
  .ay-today { position: absolute; top: 0; bottom: 0; width: 2px; margin-left: -1px; background: var(--tk-bad); z-index: 2; }
  .ay-today::before { content: ""; position: absolute; top: -1px; left: -3px; width: 8px; height: 8px; border-radius: 50%; background: var(--tk-bad); }
  .ay-months { position: relative; height: 1.1rem; margin-top: .3rem; font-size: .6875rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .ay-months span { position: absolute; top: 0; white-space: nowrap; padding-left: 3px; }
  .ay-legend .past { background: var(--tk-border-strong); }
  .ay-legend .now { background: var(--tk-primary); }
  .ay-legend .next { background: var(--tk-primary-soft); box-shadow: inset 0 0 0 1px var(--tk-primary); }
  .ay-legend .prov { background: var(--tk-warn-soft); outline: 1px dashed var(--tk-warn); outline-offset: -1px; }
  .ay-legend .today { width: 2px; height: 12px; background: var(--tk-bad); border-radius: 1px; }

  /* Term list under the strip */
  .ay-terms { list-style: none; margin: .6rem 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: .35rem 1.25rem; }
  .ay-terms li { display: flex; flex-wrap: wrap; align-items: baseline; column-gap: .5rem; min-width: 0; }
  .ay-term-name { min-width: 0; max-width: 100%; font-weight: 600; color: var(--tk-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .ay-term-when { flex-basis: 100%; font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .ay-tag { font-size: .6875rem; font-weight: 700; letter-spacing: .02em; }
  .ay-tag.now { color: var(--tk-primary-strong); }
  .ay-tag.prov { color: var(--tk-warn); }
  .ay-tag.past, .ay-tag.next { color: var(--tk-ink-3); font-weight: 600; }
  body[data-theme="dark"] .ay-tag.now { color: var(--tk-primary); }
  .ay-none { margin: .6rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }

  /* Right column: closure record + actions */
  .ay-end { display: flex; flex-direction: column; gap: .75rem; min-width: 0; }
  .ay-record { margin: 0; font-size: .8125rem; color: var(--tk-ink-2); line-height: 1.45; }
  .ay-record strong { color: var(--tk-ink); font-weight: 600; }
  .ay-record .sub { display: block; color: var(--tk-ink-3); }
  .ay-actions { display: flex; flex-wrap: wrap; gap: .4rem; }
  .ay-actions .sp-button { flex: 1 1 auto; }
  .ay-page .ay-close { background: var(--tk-warn-soft); color: var(--tk-warn) !important; border-color: color-mix(in srgb, var(--tk-warn) 45%, transparent) !important; }
  .ay-page .ay-close:hover { background: color-mix(in srgb, var(--tk-warn) 16%, var(--tk-warn-soft)); border-color: var(--tk-warn) !important; }
  .ay-page .ay-close:focus-visible { outline: 2px solid var(--tk-warn); outline-offset: 2px; }

  /* Closure result after closing a year */
  .ay-done { margin-bottom: 1rem; }
  .ay-done .sp-box-body { padding-top: .9rem; padding-bottom: .9rem; }
  .ay-done-figs { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .75rem 1rem; margin: 0; }
  .ay-done-figs div { min-width: 0; }
  .ay-done-figs dt { font-size: .75rem; font-weight: 500; color: var(--tk-ink-3); }
  .ay-done-figs dd { margin: .1rem 0 0; font-size: 1.1rem; font-weight: 700; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .ay-done header .bx { color: var(--tk-ok); font-size: 1.2rem; vertical-align: -3px; margin-right: .3rem; }

  .ay-page > .sp-note { margin-bottom: 1rem; }
  .ay-page .sp-note a { color: inherit; font-weight: 700; }

  /* How closing works */
  .ay-help { margin-top: 1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-surface); }
  .ay-help summary { display: flex; align-items: center; gap: .5rem; padding: .85rem 1.25rem; cursor: pointer; font-weight: 600; color: var(--tk-ink); list-style: none; }
  .ay-help summary::-webkit-details-marker { display: none; }
  .ay-help summary .bx-chevron-down { margin-left: auto; color: var(--tk-ink-3); font-size: 1.2rem; transition: transform 200ms var(--tk-ease); }
  .ay-help[open] summary .bx-chevron-down { transform: rotate(180deg); }
  .ay-help summary:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: -2px; border-radius: var(--tk-radius); }
  .ay-help-body { padding: 0 1.25rem 1.1rem; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem 1.5rem; }
  .ay-help-body h3 { font-size: .8125rem; font-weight: 700; margin: 0 0 .25rem; color: var(--tk-ink); }
  .ay-help-body p { margin: 0; color: var(--tk-ink-2); font-size: .8125rem; line-height: 1.5; max-width: 46ch; }

  .ay-page ::selection { background: var(--tk-primary-soft); color: var(--tk-ink); }
  .ay-page a:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  @media (max-width: 1199.98px) {
    .ay-year { grid-template-columns: 140px minmax(0, 1fr); }
    .ay-end { grid-column: 2; flex-direction: row; align-items: center; justify-content: space-between; flex-wrap: wrap; }
    .ay-actions .sp-button { flex: 0 0 auto; }
  }
  @media (max-width: 767.98px) {
    .ay-year { grid-template-columns: minmax(0, 1fr); gap: .9rem; padding: 1rem; }
    .ay-id { display: flex; align-items: center; flex-wrap: wrap; gap: .25rem .6rem; }
    .ay-num { margin: 0; font-size: 1.35rem; }
    .ay-id .sp-pill { margin: 0; }
    .ay-count { margin-left: auto; }
    .ay-end { grid-column: 1; flex-direction: column; align-items: stretch; }
    .ay-actions .sp-button { flex: 1 1 0; }
    .ay-done-figs { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ay-help-body { grid-template-columns: 1fr; }
    .ay-terms { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); }
  }
  @media (max-width: 575.98px) {
    .ay-legend { display: none; }
    .ay-bar-top .sp-seg { width: 100%; }
    .ay-months span:nth-child(even) { display: none; }
  }
  @media (prefers-reduced-motion: reduce) {
    .ay-help summary .bx-chevron-down { transition: none; }
  }
</style>
@endsection

@section('content')
<div class="sp-page ay-page">
  <div class="container-xxl flex-grow-1 container-p-y">

    <x-sp.page-header title="Academic years"
                      lede="Each year is made from its terms. Close a year once its fees are settled; closing saves its final figures.">
      @can('view terms')
        <x-slot:actions>
          <a href="{{ route('terms.index') }}" class="sp-button sp-quiet">
            <i class="bx bx-calendar-edit" aria-hidden="true"></i> Manage terms
          </a>
        </x-slot:actions>
      @endcan
    </x-sp.page-header>

    {{-- Result of a year closure, flashed by closeYear() --}}
    @if (session('closure_summary'))
      @php $summary = session('closure_summary'); @endphp
      <x-sp.box class="ay-done" id="ayDoneH" title="Year closed: final figures">
        <dl class="ay-done-figs">
          <div><dt>Students</dt><dd>{{ number_format($summary['total_students'] ?? 0) }}</dd></div>
          <div><dt>Fees collected</dt><dd>{{ $summary['collection_rate'] ?? 0 }}%</dd></div>
          <div><dt>Promoted</dt><dd>{{ number_format($summary['students_promoted'] ?? 0) }}</dd></div>
          <div><dt>Repeating</dt><dd>{{ number_format($summary['students_retained'] ?? 0) }}</dd></div>
          <div><dt>Graduated</dt><dd>{{ number_format($summary['students_graduated'] ?? 0) }}</dd></div>
        </dl>
      </x-sp.box>
    @endif

    @if (($unassignedTerms ?? 0) > 0)
      <div class="sp-note" role="note">
        <i class="bx bx-error" aria-hidden="true"></i>
        <div>
          <strong>{{ $unassignedTerms }} {{ Str::plural('term', $unassignedTerms) }} {{ $unassignedTerms === 1 ? 'has' : 'have' }} no academic year</strong>
          <p>{{ $unassignedTerms === 1 ? 'It is' : 'They are' }} not counted in any year below.
            @can('view terms') Set the year on <a href="{{ route('terms.index') }}">Terms</a>.@endcan</p>
        </div>
      </div>
    @endif

    @if ($allYears->isEmpty())
      <x-sp.empty icon="bx-calendar" title="No academic years yet"
                  text="A year appears here as soon as it has a term. Add the year's terms and it will show up with them.">
        @can('view terms')
          <a href="{{ route('terms.index', ['setup' => 1]) }}" class="sp-button sp-go"><i class="bx bx-plus" aria-hidden="true"></i> Add terms</a>
        @endcan
      </x-sp.empty>
    @else

      <section class="sp-stats" aria-label="Summary">
        <div class="sp-stat">
          <span class="sp-num">
            @if ($ct)
              {{ $ct->type }} <small>{{ $ct->academic_year }}</small>
            @else
              <small>None set</small>
            @endif
          </span>
          <span class="sp-lbl">Current term</span>
          @if ($ct && $ct->end_date)
            @if ($ctDaysLeft >= 0)
              <span class="ay-stat-sub {{ $ctDaysLeft <= 14 ? 'is-soon' : '' }}">
                Ends {{ $short($ct->end_date) }} · {{ $ctDaysLeft === 0 ? 'today' : $ctDaysLeft . ' ' . Str::plural('day', $ctDaysLeft) . ' left' }}
              </span>
            @else
              <span class="ay-stat-sub is-soon">Ended {{ $fmt($ct->end_date) }}</span>
            @endif
          @endif
        </div>
        <x-sp.stat :value="$openCount" label="Open years" />
        <x-sp.stat :value="$closedCount" label="Closed years" />
        <x-sp.stat :value="$provisionalCount" label="Provisional terms">
          <span class="ay-stat-sub">{{ $provisionalCount ? 'Next year, dates not yet confirmed' : 'Every term is confirmed' }}</span>
        </x-sp.stat>
      </section>

      <div class="ay-bar-top">
        <nav class="sp-seg" aria-label="Show years">
          <a href="{{ route('academic-years.index') }}" @if ($show === 'all') aria-current="page" @endif>All <span class="n">{{ $allYears->count() }}</span></a>
          <a href="{{ route('academic-years.index', ['show' => 'open']) }}" @if ($show === 'open') aria-current="page" @endif>Open <span class="n">{{ $openCount }}</span></a>
          <a href="{{ route('academic-years.index', ['show' => 'closed']) }}" @if ($show === 'closed') aria-current="page" @endif>Closed <span class="n">{{ $closedCount }}</span></a>
        </nav>
        <ul class="ay-legend" aria-label="Key">
          <li><i class="past"></i>Ended</li>
          <li><i class="now"></i>Current</li>
          <li><i class="next"></i>Upcoming</li>
          <li><i class="prov"></i>Provisional</li>
          <li><i class="today"></i>Today</li>
        </ul>
      </div>

      @if ($shown->isEmpty())
        <x-sp.empty icon="bx-filter-alt" title="No {{ $show }} years"
                    text="{{ $show === 'closed' ? 'No year has been closed yet. Close a year from its row once its fees are settled.' : 'Every year is closed.' }}">
          <a href="{{ route('academic-years.index') }}" class="sp-button sp-quiet">Show all years</a>
        </x-sp.empty>
      @else
        <ol class="ay-years">
          @foreach ($shown as $y)
            @php
              $lay = $layout($y);
              [$ysTone, $ysLabel, $ysIcon] = $yearState($y);
              $closed = $y['status'] === 'closed';
              $closedAt = $y['closed_at'] ? Carbon::parse($y['closed_at']) : null;
              $rate = $y['closure_summary']['collection_rate'] ?? null;
            @endphp
            <li class="ay-year {{ $closed ? 'is-closed' : '' }}" id="year-{{ $y['year'] }}" aria-labelledby="year-{{ $y['year'] }}-h">
              <div class="ay-id">
                <h2 class="ay-num" id="year-{{ $y['year'] }}-h">{{ $y['year'] }}</h2>
                <span class="sp-pill {{ $ysTone }}">@if ($ysIcon)<i class="bx {{ $ysIcon }}" aria-hidden="true"></i>@endif{{ $ysLabel }}</span>
                <span class="ay-count">{{ $y['terms_count'] }} {{ Str::plural('term', $y['terms_count']) }}</span>
              </div>

              <div class="ay-cal">
                <div class="ay-track" style="--lanes: {{ $lay['lanes'] }}" aria-hidden="true">
                  @foreach ($lay['months'] as $m)
                    <span class="ay-tick" style="left: {{ round($m['left'], 3) }}%"></span>
                  @endforeach
                  @foreach ($lay['bars'] as $b)
                    @php [$bTone] = $termState($b['term']); @endphp
                    <span class="ay-term-bar {{ $bTone }}"
                          style="left: {{ round($b['left'], 3) }}%; width: {{ round($b['width'], 3) }}%; --lane: {{ $b['lane'] }}"
                          title="{{ $b['term']->type }}: {{ $fmt($b['term']->start_date) }} to {{ $fmt($b['term']->end_date) }}">{{ $b['term']->type }}</span>
                  @endforeach
                  @if (!is_null($lay['today']))
                    <span class="ay-today" style="left: {{ round($lay['today'], 3) }}%"></span>
                  @endif
                </div>
                <div class="ay-months" aria-hidden="true">
                  @foreach ($lay['months'] as $m)
                    @if ($m['label'] !== '')<span style="left: {{ round($m['left'], 3) }}%">{{ $m['label'] }}</span>@endif
                  @endforeach
                </div>

                @if (collect($y['terms'])->isEmpty())
                  <p class="ay-none">No terms in this year.</p>
                @else
                  <ul class="ay-terms" aria-label="Terms in {{ $y['year'] }}">
                    @foreach ($y['terms'] as $t)
                      @php
                        [$tTone, $tLabel] = $termState($t);
                        $weeks = ($t->start_date && $t->end_date) ? max(1, (int) ceil(($t->start_date->diffInDays($t->end_date) + 1) / 7)) : null;
                      @endphp
                      <li>
                        <span class="ay-term-name">{{ $t->type }}</span>
                        <span class="ay-tag {{ $tTone }}">{{ $tLabel }}</span>
                        <span class="ay-term-when">
                          @if ($t->start_date && $t->end_date)
                            {{ $short($t->start_date) }} – {{ $t->start_date->year !== $t->end_date->year ? $fmt($t->end_date) : $short($t->end_date) }}
                            · {{ $weeks }} {{ Str::plural('wk', $weeks) }}
                          @else
                            Dates not set
                          @endif
                        </span>
                      </li>
                    @endforeach
                  </ul>
                @endif
              </div>

              <div class="ay-end">
                @if ($closed)
                  <p class="ay-record">
                    Closed <strong>{{ $closedAt ? $fmt($closedAt) : '' }}</strong>
                    @if ($y['closed_by'])<span class="sub">by {{ $y['closed_by'] }}</span>@endif
                    @if (!is_null($rate))<span class="sub">{{ $rate }}% of fees collected</span>@endif
                  </p>
                @else
                  <p class="ay-record"><span class="sub">Open: final figures not saved yet.</span></p>
                @endif

                <div class="ay-actions">
                  <a href="{{ route('academic-years.show', $y['year']) }}" class="sp-button sp-quiet sp-sm"
                     aria-label="View {{ $y['year'] }} summary">
                    <i class="bx bx-show" aria-hidden="true"></i> View
                  </a>
                  @if (!$closed)
                    <a href="{{ route('academic-years.closure-preview', $y['year']) }}" class="sp-button sp-sm ay-close"
                       aria-label="Close {{ $y['year'] }}: check it first">
                      <i class="bx bx-lock-alt" aria-hidden="true"></i> Close year
                    </a>
                  @elseif ($isAdmin)
                    <button type="button" class="sp-button sp-plain sp-sm"
                            data-bs-toggle="modal" data-bs-target="#ayReopen"
                            data-ay-year="{{ $y['year'] }}"
                            data-ay-action="{{ route('academic-years.reopen', $y['year']) }}"
                            aria-label="Reopen {{ $y['year'] }}">
                      <i class="bx bx-lock-open-alt" aria-hidden="true"></i> Reopen
                    </button>
                  @endif
                </div>
              </div>
            </li>
          @endforeach
        </ol>
      @endif

      <details class="ay-help">
        <summary><i class="bx bx-help-circle" aria-hidden="true"></i> How closing a year works <i class="bx bx-chevron-down" aria-hidden="true"></i></summary>
        <div class="ay-help-body">
          <div>
            <h3>Years come from terms</h3>
            <p>A year is listed once it has at least one term. Next year's terms show as provisional until the school confirms them.</p>
          </div>
          <div>
            <h3>Closing saves final figures</h3>
            <p>Close year first shows a check of terms, balances and promotions. Closing records the year's final figures and who closed it.</p>
          </div>
          <div>
            <h3>Reopening is for admins</h3>
            <p>Only administrators can reopen a closed year, and they must give a reason, which is kept in the log.</p>
          </div>
        </div>
      </details>
    @endif
  </div>
</div>

@if ($isAdmin && $closedCount > 0)
  <div class="modal fade sp-dialog" id="ayReopen" tabindex="-1" aria-labelledby="ayReopenTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="POST" action="" id="ayReopenForm">
        @csrf
        <div class="modal-header">
          <div>
            <h2 class="modal-title" id="ayReopenTitle">Reopen <span data-ay-year-label></span>?</h2>
            <p>It goes back to open, and its saved final figures are replaced when it is closed again.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancel"></button>
        </div>
        <div class="modal-body">
          <div class="sp-fld">
            <label for="ayReopenReason">Why does this year need reopening?<span class="req" aria-hidden="true">*</span></label>
            <textarea class="sp-ctl" id="ayReopenReason" name="reason" rows="4" maxlength="1000" required
                      aria-describedby="ayReopenHint"
                      placeholder="For example: a 3rd Term payment was posted to the wrong student."></textarea>
            <p class="sp-hint" id="ayReopenHint">Saved with the year's history. Up to 1,000 characters.</p>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Keep it closed</button>
          <button type="submit" class="sp-button sp-go"><i class="bx bx-lock-open-alt" aria-hidden="true"></i> Reopen year</button>
        </div>
      </form>
    </div>
  </div>
@endif
@endsection

@section('page-script')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('ayReopen');
    if (!modal) return;
    var form = document.getElementById('ayReopenForm');
    var reason = document.getElementById('ayReopenReason');

    modal.addEventListener('show.bs.modal', function (e) {
      var btn = e.relatedTarget;
      if (!btn) return;
      form.action = btn.getAttribute('data-ay-action');
      modal.querySelectorAll('[data-ay-year-label]').forEach(function (el) { el.textContent = btn.getAttribute('data-ay-year'); });
      reason.value = '';
    });
    modal.addEventListener('shown.bs.modal', function () { reason.focus(); });

    form.addEventListener('submit', function (e) {
      if (!reason.value.trim()) {
        e.preventDefault();
        reason.classList.add('is-bad');
        reason.focus();
        return;
      }
      form.querySelector('[type="submit"]').disabled = true;
    });
    reason.addEventListener('input', function () { reason.classList.remove('is-bad'); });
  });
</script>
@endsection
