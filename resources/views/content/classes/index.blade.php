@extends('layouts/contentNavbarLayout')

@section('title', 'Classes')

@section('page-style')
<style>
  .sp-page.cls-hub { max-width: none; }
  .cls-term { color: var(--tk-ink-3); }

  /* Level cards, each holding its streams */
  .cls-levels { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; align-items: start; }
  .cls-level { position: relative; display: flex; flex-direction: column; gap: .85rem; padding: 1.1rem 1.1rem .6rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: 20px; }
  .cls-level-head { display: flex; align-items: flex-start; justify-content: space-between; gap: .75rem; }
  .cls-level-name { margin: 0; font-size: 2rem; font-weight: 800; line-height: 1; letter-spacing: -.03em; color: var(--hue-ink); overflow-wrap: anywhere; }
  .cls-level-meta { margin: .4rem 0 0; font-size: .8125rem; color: var(--tk-ink-2); font-variant-numeric: tabular-nums; }
  .cls-chip { flex-shrink: 0; display: inline-flex; flex-direction: column; align-items: flex-end; padding: .4rem .65rem; border-radius: 12px; background: var(--tk-surface-2); font-variant-numeric: tabular-nums; }
  .cls-chip .n { font-size: 1.05rem; font-weight: 700; line-height: 1.15; color: var(--tk-ink); }
  .cls-chip .n.muted { font-size: .8125rem; font-weight: 600; color: var(--tk-ink-3); }
  .cls-chip .l { font-size: .6875rem; color: var(--tk-ink-3); }
  .cls-level .sp-split { margin-top: 0; }

  /* Inset tray of stream tiles */
  .cls-streams { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .5rem; margin: 0 -.5rem; padding: .5rem; border-radius: 16px; background: color-mix(in srgb, var(--hue) 9%, var(--tk-surface-2)); }
  .cls-stream { position: relative; display: flex; flex-direction: column; gap: .5rem; min-width: 0; padding: .75rem .75rem .7rem; border-radius: 12px; background: var(--tk-surface); border: 1px solid color-mix(in srgb, var(--hue) 14%, var(--tk-border)); transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease; }
  .cls-stream:hover { border-color: color-mix(in srgb, var(--hue) 55%, var(--tk-border)); box-shadow: 0 6px 16px rgba(15, 23, 42, .08); transform: translateY(-1px); }
  .cls-stream:active { transform: translateY(0) scale(.99); }
  .cls-stream:has(.cls-stream-name a:focus-visible) { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .cls-stream-top { display: flex; align-items: flex-start; gap: .25rem; }
  .cls-stream-name { flex: 1; min-width: 0; margin: 0; font-size: .875rem; font-weight: 700; line-height: 1.3; color: var(--tk-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .cls-stream-name a { color: inherit; text-decoration: none; }
  .cls-stream-name a::after { content: ""; position: absolute; inset: 0; border-radius: inherit; }
  .cls-stream-name a:focus-visible { outline: none; }
  .cls-stream-name .single { color: var(--tk-ink-2); font-weight: 600; }
  .cls-edit { position: relative; z-index: 1; flex-shrink: 0; width: 28px; height: 28px; margin: -.3rem -.35rem 0 0; display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 8px; background: transparent; color: var(--tk-ink-3); transition: background-color 160ms ease, color 160ms ease; }
  .cls-edit:hover { background: var(--tk-surface-2); color: var(--tk-ink); }
  .cls-edit:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 1px; }
  .cls-edit i { font-size: 1.1rem; }
  .cls-count { display: flex; align-items: baseline; gap: .3rem; font-variant-numeric: tabular-nums; }
  .cls-count .n { font-size: 1.6rem; font-weight: 800; line-height: 1; letter-spacing: -.02em; color: var(--tk-ink); }
  .cls-count .l { font-size: .75rem; color: var(--tk-ink-3); }
  .cls-stream .sp-split { height: 4px; margin-top: 0; }
  .cls-facts { display: grid; gap: .2rem; margin: 0; padding: 0; list-style: none; font-size: .75rem; color: var(--tk-ink-2); }
  .cls-facts li { display: flex; align-items: center; gap: .35rem; min-width: 0; }
  .cls-facts li span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .cls-facts i { flex-shrink: 0; font-size: .9rem; color: var(--tk-ink-3); }
  .cls-facts .none { color: var(--tk-ink-3); font-style: italic; }
  .cls-att.good { color: var(--tk-ok); }
  .cls-att.mid { color: var(--tk-warn); }
  .cls-att.low { color: var(--tk-bad); }
  .cls-stream.is-off { background: var(--tk-surface-2); border-style: dashed; }
  .cls-stream.is-off .cls-count .n { color: var(--tk-ink-2); }
  .cls-off-tag { align-self: flex-start; font-size: .6875rem; font-weight: 600; padding: .1rem .45rem; border-radius: 999px; background: var(--tk-surface); color: var(--tk-ink-3); border: 1px solid var(--tk-border); }

  /* Rebalance streams link, levels with 2+ streams */
  .cls-rebalance { align-self: flex-start; display: inline-flex; align-items: center; gap: .35rem; margin: -.15rem 0 .25rem; padding: .35rem .6rem; border-radius: 9px; font-size: .8125rem; font-weight: 600; color: var(--hue-ink); text-decoration: none; transition: background-color 160ms ease, transform 160ms ease; }
  .cls-rebalance i { font-size: 1.05rem; }
  .cls-rebalance:hover { background: color-mix(in srgb, var(--hue) 10%, var(--tk-surface)); color: var(--hue-ink); }
  .cls-rebalance:active { transform: scale(.97); }
  .cls-rebalance:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  /* Add-stream tile */
  .cls-add { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .3rem; width: 100%; height: 100%; min-height: 110px; padding: .75rem; border-radius: 12px; border: 1.5px dashed color-mix(in srgb, var(--hue) 40%, var(--tk-border)); background: transparent; color: var(--hue-ink); font-size: .8125rem; font-weight: 600; transition: background-color 160ms ease, transform 160ms ease; }
  .cls-add i { font-size: 1.35rem; }
  .cls-add:hover { background: color-mix(in srgb, var(--hue) 10%, var(--tk-surface)); }
  .cls-add:active { transform: scale(.98); }
  .cls-add:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  .cls-gender { display: flex; justify-content: space-between; font-size: .75rem; color: var(--tk-ink-2); font-variant-numeric: tabular-nums; margin-top: .4rem; }
  .cls-gender .dot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; margin-right: .3rem; vertical-align: 1px; }
  .cls-gender .dot.m { background: var(--brand); }
  .cls-gender .dot.f { background: #0d9488; }
  body[data-theme="dark"] .cls-gender .dot.m { background: var(--brand-400); }
  body[data-theme="dark"] .cls-gender .dot.f { background: #2dd4bf; }

  /* Level hues: fixed order, by level number */
  .cls-level.t0 { --hue: var(--brand); --hue-ink: var(--brand-700); }
  .cls-level.t1 { --hue: #0d9488; --hue-ink: #0f766e; }
  .cls-level.t2 { --hue: #d97706; --hue-ink: #b45309; }
  .cls-level.t3 { --hue: #db2777; --hue-ink: #be185d; }
  .cls-level.t4 { --hue: #0284c7; --hue-ink: #0369a1; }
  .cls-level.t5 { --hue: #65a30d; --hue-ink: #4d7c0f; }
  .cls-level.is-off { --hue: #94a3b8; --hue-ink: #64748b; }
  body[data-theme="dark"] .cls-level.t0 { --hue: var(--brand-400); --hue-ink: var(--brand-300); }
  body[data-theme="dark"] .cls-level.t1 { --hue: #2dd4bf; --hue-ink: #5eead4; }
  body[data-theme="dark"] .cls-level.t2 { --hue: #fbbf24; --hue-ink: #fcd34d; }
  body[data-theme="dark"] .cls-level.t3 { --hue: #f472b6; --hue-ink: #f9a8d4; }
  body[data-theme="dark"] .cls-level.t4 { --hue: #38bdf8; --hue-ink: #7dd3fc; }
  body[data-theme="dark"] .cls-level.t5 { --hue: #a3e635; --hue-ink: #bef264; }
  body[data-theme="dark"] .cls-stream:hover { box-shadow: 0 6px 16px rgba(0, 0, 0, .35); }
  @media (min-width: 992px) {
    .cls-level.is-wide { grid-column: span 2; }
  }

  /* Summary strip */
  .cls-note { display: block; margin-top: .35rem; font-size: .75rem; line-height: 1.35; color: var(--tk-ink-2); overflow-wrap: anywhere; }
  .cls-note.warn { color: var(--tk-warn); }
  .cls-summary .cls-gender { margin-top: .3rem; }

  /* Side panel */
  .cls-panel.offcanvas { width: min(440px, 100vw); border-left: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink); }
  .cls-panel .offcanvas-header { padding: 1.1rem 1.25rem; border-bottom: 1px solid var(--tk-border); align-items: flex-start; }
  .cls-panel .offcanvas-title { font-size: 1.05rem; font-weight: 700; margin: 0; }
  .cls-panel .cls-panel-sub { margin: .15rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }
  .cls-panel .offcanvas-body { padding: 1.25rem; display: flex; flex-direction: column; gap: 1.5rem; }
  .cls-panel form.cls-form { display: grid; gap: 1rem; }
  .cls-panel .cls-two { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
  .cls-panel .cls-actions { display: flex; gap: .5rem; justify-content: flex-end; padding-top: .25rem; }
  .cls-panel .cls-zone { border-top: 1px solid var(--tk-border); padding-top: 1.25rem; display: grid; gap: .9rem; }
  .cls-panel .cls-zone h3 { font-size: .8125rem; font-weight: 700; margin: 0; color: var(--tk-ink); }
  .cls-panel .cls-zone-row { display: flex; gap: .75rem; align-items: flex-start; justify-content: space-between; }
  .cls-panel .cls-zone-row p { margin: 0; font-size: .8125rem; color: var(--tk-ink-2); max-width: 30ch; }
  .cls-panel .cls-zone-row form { margin: 0; flex-shrink: 0; }
  .cls-panel .btn-close { margin: 0 0 0 auto; }
  body[data-theme="dark"] .cls-panel .btn-close { filter: invert(1) grayscale(1); }

  @media (max-width: 575.98px) {
    .cls-levels { grid-template-columns: 1fr; }
    .cls-level-name { font-size: 1.75rem; }
    .cls-panel .cls-two { grid-template-columns: 1fr; }
    .cls-panel .cls-zone-row { flex-direction: column; }
  }
  @media (prefers-reduced-motion: reduce) {
    .cls-stream, .cls-edit, .cls-add { transition: none; }
  }
</style>
@endsection

@section('content')
@php
  $canCreate = auth()->user()->can('create classes');
  $canEdit = auth()->user()->can('edit classes');
  $canDelete = auth()->user()->can('delete classes');
  $canDeactivate = auth()->user()->can('deactivate classes');
  $canActivate = auth()->user()->can('activate classes');
  $showPanelTools = $canEdit || $canDelete || $canDeactivate || $canActivate;

  $totalStudents = $classes->sum('students_count');
  $totalBoys = (int) $classes->sum('male_count');
  $totalGirls = (int) $classes->sum('female_count');
  $noTeacher = $classes->whereNull('class_teacher_id')->count();
  $marked = $classes->map(fn ($c) => $attendanceRates[$c->id] ?? null)->filter(fn ($v) => $v !== null);
  $avgAtt = $marked->isNotEmpty() ? $marked->avg() : null;
  $largest = $classes->sortByDesc('students_count')->first();
  $fmtPct = fn ($v) => rtrim(rtrim(number_format($v, 1), '0'), '.') . '%';
  $termLabel = $currentTerm ? trim(ucfirst((string) $currentTerm->type) . ' ' . $currentTerm->academic_year) : null;

  $baseQuery = array_filter(['search' => $search !== '' ? $search : null, 'sortField' => $sortField !== 'level' ? $sortField : null, 'sortDirection' => $sortDirection !== 'asc' ? $sortDirection : null]);
@endphp

<div class="sp-page cls-hub">
  <x-sp.page-header eyebrow="Academics" title="Classes">
    <p class="sp-lede">
      @if ($showDeactivated)
        Deactivated classes keep their history. Reactivate one to use it again.
      @else
        {{ number_format($classes->count()) }} {{ Str::plural('class', $classes->count()) }} · {{ number_format($totalStudents) }} {{ Str::plural('student', $totalStudents) }}
        @if ($termLabel)<span class="cls-term"> · {{ $termLabel }}</span>@endif
      @endif
    </p>
    @if ($canCreate && !$showDeactivated)
    <x-slot:actions>
      <button type="button" class="sp-button sp-go" data-cls-open="create"><i class="bx bx-plus" aria-hidden="true"></i> New class</button>
    </x-slot:actions>
    @endif
  </x-sp.page-header>


  @if (!$showDeactivated && $classes->isNotEmpty())
    <section class="sp-stats cls-summary" aria-label="Summary">
      <x-sp.stat :value="number_format($totalStudents)" label="Students in these classes">
        @if ($totalBoys + $totalGirls > 0)
          <div class="sp-split mt-2" role="img" aria-label="{{ $totalBoys }} boys, {{ $totalGirls }} girls">
            @if ($totalBoys)<span class="m" style="width: {{ round($totalBoys / ($totalBoys + $totalGirls) * 100, 1) }}%"></span>@endif
            @if ($totalGirls)<span class="f" style="width: {{ round($totalGirls / ($totalBoys + $totalGirls) * 100, 1) }}%"></span>@endif
          </div>
          <div class="cls-gender" aria-hidden="true">
            <span><span class="dot m"></span>{{ number_format($totalBoys) }} {{ Str::plural('boy', $totalBoys) }}</span>
            <span><span class="dot f"></span>{{ number_format($totalGirls) }} {{ Str::plural('girl', $totalGirls) }}</span>
          </div>
        @endif
      </x-sp.stat>
      <x-sp.stat :value="number_format($classes->count())" :label="Str::plural('Class', $classes->count())">
        <span class="cls-note {{ $noTeacher ? 'warn' : '' }}">{{ $noTeacher ? $noTeacher . ' without a class teacher' : 'Every class has a teacher' }}</span>
      </x-sp.stat>
      <x-sp.stat :value="$avgAtt !== null ? $fmtPct($avgAtt) : '—'" label="Average attendance, last 30 days">
        <span class="cls-note">Marked in {{ $marked->count() }} of {{ $classes->count() }}</span>
      </x-sp.stat>
      <x-sp.stat :value="$largest ? number_format($largest->students_count) : '—'" label="Largest class">
        @if ($largest)<span class="cls-note">{{ trim($largest->level_name . ' ' . $largest->name) }}</span>@endif
      </x-sp.stat>
    </section>
  @endif

  <form class="sp-filters" method="GET" action="{{ route('classes.index') }}" role="search">
    @if ($showDeactivated)<input type="hidden" name="show" value="deactivated">@endif
    <label class="sp-search">
      <span class="visually-hidden">Search classes</span>
      <i class="bx bx-search" aria-hidden="true"></i>
      <input type="search" name="search" class="sp-ctl" value="{{ $search }}" placeholder="Search by stream or level, e.g. P4 or East">
    </label>
    <label class="visually-hidden" for="cls-sort">Sort classes</label>
    <select id="cls-sort" name="sortField" class="sp-ctl" data-cls-autosubmit>
      <option value="level" @selected($sortField === 'level')>Sort by level</option>
      <option value="name" @selected($sortField === 'name')>Sort by stream name</option>
      <option value="students_count" @selected($sortField === 'students_count')>Sort by size</option>
    </select>
    <input type="hidden" name="sortDirection" value="{{ $sortField === 'students_count' ? 'desc' : 'asc' }}">
    <nav class="sp-seg" aria-label="Class status">
      <a href="{{ route('classes.index', $baseQuery) }}" @if (!$showDeactivated) aria-current="page" @endif>Active <span class="n">{{ number_format($activeCount) }}</span></a>
      <a href="{{ route('classes.index', $baseQuery + ['show' => 'deactivated']) }}" @if ($showDeactivated) aria-current="page" @endif>Deactivated <span class="n">{{ number_format($deactivatedCount) }}</span></a>
    </nav>
    <button type="submit" class="visually-hidden">Search</button>
  </form>

  @if ($classes->isEmpty())
    @if ($search !== '')
      <x-sp.empty icon="bx-search" title="No classes match “{{ $search }}”" text="Try a level such as P4, or part of a stream name.">
        <a href="{{ route('classes.index', $showDeactivated ? ['show' => 'deactivated'] : []) }}" class="sp-button sp-quiet">Clear search</a>
      </x-sp.empty>
    @elseif ($showDeactivated)
      <x-sp.empty icon="bx-archive" title="No deactivated classes" text="When you deactivate a class it moves here, with its students and history kept.">
        <a href="{{ route('classes.index') }}" class="sp-button sp-quiet">Back to active classes</a>
      </x-sp.empty>
    @else
      <x-sp.empty icon="bx-chalkboard" title="No classes yet" text="Create a class for each level and stream, then add students to it.">
        @if ($canCreate)
          <button type="button" class="sp-button sp-go" data-cls-open="create"><i class="bx bx-plus" aria-hidden="true"></i> New class</button>
        @endif
      </x-sp.empty>
    @endif
  @else

    @php
      $bySize = $sortField === 'students_count';
      $levels = $classes->groupBy(fn ($c) => (string) $c->level)
        ->map(function ($streams) use ($bySize) {
          return $bySize
            ? $streams->sortByDesc('students_count')->values()
            : $streams->sort(fn ($a, $b) => strnatcasecmp((string) $a->name, (string) $b->name))->values();
        });
      $levels = $bySize
        ? $levels->sortByDesc(fn ($s) => $s->sum('students_count'))
        : $levels->sortBy(fn ($s, $k) => (int) $k);
    @endphp
    <div class="cls-levels">
      @foreach ($levels as $levelKey => $streams)
        @php
          $first = $streams->first();
          $lvN = (int) $streams->sum('students_count');
          $lvM = (int) $streams->sum('male_count');
          $lvF = (int) $streams->sum('female_count');
          $lvKnown = $lvM + $lvF;
          $lvAtt = $streams->map(fn ($c) => $attendanceRates[$c->id] ?? null)->filter(fn ($v) => $v !== null);
          $lvAvg = $lvAtt->isNotEmpty() ? $lvAtt->avg() : null;
          $lvAttClass = $lvAvg === null ? '' : ($lvAvg >= 90 ? 'good' : ($lvAvg >= 75 ? 'mid' : 'low'));
          $tint = $showDeactivated ? 'is-off' : 't' . (abs((int) $levelKey) % 6);
          $addTile = $canCreate && !$showDeactivated;
          $wide = $streams->count() + ($addTile ? 1 : 0) >= 4;
        @endphp
        <article class="cls-level {{ $tint }} {{ $wide ? 'is-wide' : '' }}" aria-labelledby="lvl-{{ $loop->index }}">
          <header class="cls-level-head">
            <div>
              <h3 class="cls-level-name" id="lvl-{{ $loop->index }}">{{ $first->level_name }}</h3>
              <p class="cls-level-meta">{{ $streams->count() }} {{ Str::plural('stream', $streams->count()) }} · {{ number_format($lvN) }} {{ Str::plural('student', $lvN) }}</p>
            </div>
            @if (!$showDeactivated)
              <div class="cls-chip">
                @if ($lvAvg !== null)
                  <span class="n cls-att {{ $lvAttClass }}">{{ $fmtPct($lvAvg) }}</span>
                @else
                  <span class="n muted">Not marked</span>
                @endif
                <span class="l">attendance, 30 days</span>
              </div>
            @endif
          </header>

          @if ($lvKnown > 0)
            <div>
              <div class="sp-split" role="img" aria-label="{{ $lvM }} boys, {{ $lvF }} girls in {{ $first->level_name }}">
                @if ($lvM)<span class="m" style="width: {{ round($lvM / $lvKnown * 100, 1) }}%"></span>@endif
                @if ($lvF)<span class="f" style="width: {{ round($lvF / $lvKnown * 100, 1) }}%"></span>@endif
              </div>
              <div class="cls-gender" aria-hidden="true">
                <span><span class="dot m"></span>{{ number_format($lvM) }} {{ Str::plural('boy', $lvM) }}</span>
                <span><span class="dot f"></span>{{ number_format($lvF) }} {{ Str::plural('girl', $lvF) }}</span>
              </div>
            </div>
          @endif

          <div class="cls-streams" role="list" aria-label="Streams in {{ $first->level_name }}">
            @foreach ($streams as $class)
              @php
                $n = (int) $class->students_count;
                $m = (int) $class->male_count;
                $f = (int) $class->female_count;
                $known = $m + $f;
                $att = $attendanceRates[$class->id] ?? null;
                $attClass = $att === null ? '' : ($att >= 90 ? 'good' : ($att >= 75 ? 'mid' : 'low'));
                $teacher = $class->classTeacher;
                $label = trim($class->level_name . ' ' . $class->name);
              @endphp
              <div class="cls-stream {{ $class->active ? '' : 'is-off' }}" role="listitem">
                <div class="cls-stream-top">
                  <h4 class="cls-stream-name">
                    <a href="{{ route('classes.show', $class->id) }}" aria-label="Open {{ $label }}">
                      @if (trim((string) $class->name) === '')<span class="single">No stream name</span>@else{{ $class->name }}@endif
                    </a>
                  </h4>
                  @if ($showPanelTools)
                    <button type="button" class="cls-edit" aria-label="Manage {{ $label }}" title="Manage class"
                      data-cls-open="edit"
                      data-id="{{ $class->id }}"
                      data-label="{{ $label }}"
                      data-level="{{ $class->level_name }}"
                      data-name="{{ $class->name }}"
                      data-teacher="{{ $class->class_teacher_id }}"
                      data-building="{{ $class->building }}"
                      data-room="{{ $class->room }}"
                      data-capacity="{{ $class->capacity }}"
                      data-active="{{ $class->active ? 1 : 0 }}"
                      data-students="{{ $n }}">
                      <i class="bx bx-dots-horizontal-rounded" aria-hidden="true"></i>
                    </button>
                  @endif
                </div>

                <div class="cls-count">
                  <span class="n">{{ number_format($n) }}</span>
                  <span class="l">{{ Str::plural('student', $n) }}@if ($class->capacity) of {{ number_format($class->capacity) }}@endif</span>
                </div>

                @if ($known > 0)
                  <div class="sp-split" role="img" aria-label="{{ $m }} boys, {{ $f }} girls">
                    @if ($m)<span class="m" style="width: {{ round($m / $known * 100, 1) }}%"></span>@endif
                    @if ($f)<span class="f" style="width: {{ round($f / $known * 100, 1) }}%"></span>@endif
                  </div>
                @endif

                <ul class="cls-facts">
                  <li>
                    <i class="bx bx-user" aria-hidden="true"></i>
                    @if ($teacher)<span>{{ $teacher->name }}</span>@else<span class="none">No class teacher</span>@endif
                  </li>
                  <li>
                    <i class="bx bx-calendar-check" aria-hidden="true"></i>
                    @if ($att !== null)
                      <span><strong class="cls-att {{ $attClass }}">{{ $fmtPct($att) }}</strong> attendance</span>
                    @else
                      <span class="none">Attendance not marked</span>
                    @endif
                  </li>
                  @if ($class->building || $class->room)
                    <li><i class="bx bx-building" aria-hidden="true"></i><span>{{ collect([$class->building, $class->room])->filter()->implode(' · ') }}</span></li>
                  @endif
                </ul>

                @unless ($class->active)<span class="cls-off-tag">Deactivated</span>@endunless
              </div>
            @endforeach

            @if ($addTile)
              <div role="listitem">
                <button type="button" class="cls-add" data-cls-open="create" data-level="{{ $first->level_name }}">
                  <i class="bx bx-plus" aria-hidden="true"></i>
                  Add a stream
                </button>
              </div>
            @endif
          </div>

          @if (!$showDeactivated && in_array((string) $levelKey, $streamLevels ?? [], true))
            <a class="cls-rebalance" href="{{ route('streams.index', ['level' => $levelKey]) }}">
              <i class="bx bx-transfer-alt" aria-hidden="true"></i>
              Rebalance streams
            </a>
          @endif
        </article>
      @endforeach
    </div>
  @endif
</div>

{{-- Side panel: create, and edit / deactivate / reactivate / delete --}}
@if ($canCreate || $showPanelTools)
<div class="offcanvas offcanvas-end sp-dialog cls-panel" tabindex="-1" id="clsPanel" aria-labelledby="clsPanelTitle">
  <div class="offcanvas-header">
    <div>
      <h2 class="offcanvas-title" id="clsPanelTitle">New class</h2>
      <p class="cls-panel-sub" id="clsPanelSub"></p>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    @if ($canCreate)
      <div data-cls-mode="create" hidden>
        @include('content.classes._create_classes_form')
      </div>
    @endif
    @if ($showPanelTools)
      <div data-cls-mode="edit" hidden>
        @if ($canEdit)
          <div data-cls-when="active">
            @include('content.classes._edit_classes_form')
          </div>
        @endif

        <section class="cls-zone">
          <h3>Class status</h3>
          @if ($canDeactivate)
            <div class="cls-zone-row" data-cls-when="active">
              <p>Hide this stream from new admissions. Its students move to another stream at the same level.</p>
              <form method="POST" data-cls-action="{{ route('classes.deactivate', '__ID__') }}" data-cls-confirm="deactivate">
                @csrf @method('PATCH')
                <button type="submit" class="sp-button sp-quiet sp-sm"><i class="bx bx-archive-in" aria-hidden="true"></i> Deactivate</button>
              </form>
            </div>
          @endif
          @if ($canActivate)
            <div class="cls-zone-row" data-cls-when="inactive">
              <p>Make this class available again for admissions, marks and attendance.</p>
              <form method="POST" data-cls-action="{{ route('classes.reactivate', '__ID__') }}">
                @csrf @method('PATCH')
                <button type="submit" class="sp-button sp-go sp-sm"><i class="bx bx-archive-out" aria-hidden="true"></i> Reactivate</button>
              </form>
            </div>
          @endif
          @if ($canDelete)
            <div class="cls-zone-row">
              <p>Only for a class created by mistake. Classes with students or marks can't be deleted.</p>
              <button type="button" class="sp-button sp-danger sp-sm" id="clsDelete" data-url="{{ route('classes.destroy', '__ID__') }}"><i class="bx bx-trash" aria-hidden="true"></i> Delete</button>
            </div>
            <div class="sp-inline-alert" id="clsDeleteError" role="alert" hidden><i class="bx bx-error-circle" aria-hidden="true"></i><span></span></div>
          @endif
        </section>
      </div>
    @endif
  </div>
</div>
@endif
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Sort select submits on change
  document.querySelectorAll('[data-cls-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () {
      var dir = el.form.querySelector('[name="sortDirection"]');
      if (dir) dir.value = el.value === 'students_count' ? 'desc' : 'asc';
      el.form.submit();
    });
  });

  var panelEl = document.getElementById('clsPanel');
  if (!panelEl || !window.bootstrap) return;
  var panel = bootstrap.Offcanvas.getOrCreateInstance(panelEl);
  var title = document.getElementById('clsPanelTitle');
  var sub = document.getElementById('clsPanelSub');
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content
    || (panelEl.querySelector('input[name="_token"]') || {}).value || '';
  var current = null;

  function setMode(mode) {
    panelEl.querySelectorAll('[data-cls-mode]').forEach(function (el) { el.hidden = el.dataset.clsMode !== mode; });
  }
  function showError(box, msg) {
    if (!box) return;
    var span = box.querySelector('span:not(.visually-hidden)') || box;
    span.textContent = msg;
    box.hidden = false;
    box.style.display = '';
  }
  function hideError(box) { if (box) { box.hidden = true; box.style.display = 'none'; } }
  function busy(btn, on) { if (btn) { btn.disabled = on; btn.setAttribute('aria-busy', on ? 'true' : 'false'); } }

  function firstError(data, fallback) {
    if (data && data.errors) { var k = Object.keys(data.errors)[0]; if (k) return [].concat(data.errors[k])[0]; }
    return (data && data.message) || fallback;
  }

  function send(url, method, body) {
    return fetch(url, {
      method: method,
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: body,
      credentials: 'same-origin'
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) { return { ok: r.ok, data: data }; });
    });
  }

  function openCreate(level) {
    current = null;
    var lv = document.getElementById('create-level');
    if (lv && level && Array.prototype.some.call(lv.options, function (o) { return o.value === level; })) lv.value = level;
    title.textContent = 'New class';
    sub.textContent = 'Pick a level and name the stream.';
    setMode('create');
    panel.show();
  }

  function openEdit(d) {
    current = d;
    title.textContent = d.label;
    sub.textContent = d.active === '1'
      ? d.students + (d.students === '1' ? ' student' : ' students')
      : 'Deactivated';
    setMode('edit');
    panelEl.querySelectorAll('[data-cls-when]').forEach(function (el) {
      el.hidden = el.dataset.clsWhen !== (d.active === '1' ? 'active' : 'inactive');
    });
    panelEl.querySelectorAll('form[data-cls-action]').forEach(function (f) {
      f.action = f.dataset.clsAction.replace('__ID__', encodeURIComponent(d.id));
    });
    var ef = document.getElementById('editClassForm');
    if (ef) {
      ef.action = @json(route('classes.update', '__ID__')).replace('__ID__', encodeURIComponent(d.id));
      var set = function (id, v) { var el = document.getElementById(id); if (el) el.value = v || ''; };
      set('edit-level', d.level); set('edit-name', d.name); set('edit-class-teacher', d.teacher);
      set('edit-building', d.building); set('edit-room', d.room); set('edit-capacity', d.capacity);
      hideError(document.getElementById('editFormErrors'));
    }
    hideError(document.getElementById('clsDeleteError'));
    panel.show();
  }

  document.querySelectorAll('[data-cls-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (btn.dataset.clsOpen === 'create') openCreate(btn.dataset.level); else openEdit(btn.dataset);
    });
  });

  // Create
  var cf = document.getElementById('createClassForm');
  if (cf) {
    cf.addEventListener('submit', function (e) {
      e.preventDefault();
      var box = document.getElementById('createFormErrors');
      var btn = cf.querySelector('[type="submit"]');
      hideError(box); busy(btn, true);
      send(cf.action, 'POST', new FormData(cf)).then(function (res) {
        if (res.ok && res.data.success !== false) { window.location.href = res.data.redirect || window.location.href; return; }
        showError(box, firstError(res.data, 'The class could not be created.'));
        busy(btn, false);
      }).catch(function () { showError(box, 'Network error. Check your connection and try again.'); busy(btn, false); });
    });
  }

  // Edit
  var ef = document.getElementById('editClassForm');
  if (ef) {
    ef.addEventListener('submit', function (e) {
      e.preventDefault();
      var box = document.getElementById('editFormErrors');
      var btn = ef.querySelector('[type="submit"]');
      hideError(box); busy(btn, true);
      send(ef.action, 'POST', new FormData(ef)).then(function (res) {
        if (res.ok && res.data.success !== false) { window.location.reload(); return; }
        showError(box, firstError(res.data, 'The changes could not be saved.'));
        busy(btn, false);
      }).catch(function () { showError(box, 'Network error. Check your connection and try again.'); busy(btn, false); });
    });
  }

  // Deactivate asks first
  panelEl.querySelectorAll('form[data-cls-confirm="deactivate"]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!current) { e.preventDefault(); return; }
      if (f._ok) { f._ok = false; return; }
      e.preventDefault();
      window.spConfirm({ title: 'Deactivate ' + current.label + '?', message: 'Its students will move to another stream at the same level.', confirmText: 'Deactivate' })
        .then(function (ok) { if (!ok) return; f._ok = true; if (f.requestSubmit) f.requestSubmit(); else f.submit(); });
    });
  });

  // Delete
  var del = document.getElementById('clsDelete');
  if (del) {
    del.addEventListener('click', async function () {
      if (!current) return;
      if (!(await window.spConfirm({ level: 'danger', title: 'Delete ' + current.label + '?', message: 'This cannot be undone.', confirmText: 'Delete class' }))) return;
      var box = document.getElementById('clsDeleteError');
      hideError(box); busy(del, true);
      var body = new FormData(); body.append('_method', 'DELETE');
      send(del.dataset.url.replace('__ID__', encodeURIComponent(current.id)), 'POST', body).then(function (res) {
        if (res.ok && res.data.success) { window.location.href = res.data.redirect || window.location.href; return; }
        showError(box, firstError(res.data, 'The class could not be deleted.'));
        busy(del, false);
      }).catch(function () { showError(box, 'Network error. Check your connection and try again.'); busy(del, false); });
    });
  }

  // Deep links: ?panel=create or ?edit=<id>
  var q = new URLSearchParams(window.location.search);
  if (q.get('panel') === 'create' && cf) openCreate();
  else if (q.get('edit')) {
    var b = document.querySelector('[data-cls-open="edit"][data-id="' + CSS.escape(q.get('edit')) + '"]');
    if (b) openEdit(b.dataset);
  }
  @if ($errors->any() && old('_token'))
    if (cf) openCreate();
  @endif
});
</script>
@endsection
