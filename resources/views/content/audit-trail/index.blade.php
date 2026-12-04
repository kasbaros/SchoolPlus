@extends('layouts/contentNavbarLayout')

@section('title', 'Audit trail')

@section('page-style')
  <style>
    .atr-views { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-bottom: .75rem; }
    .atr-views .sp-seg { max-width: 100%; overflow-x: auto; }
    .atr-views .sp-seg a { white-space: nowrap; }
    .atr-filters { margin-bottom: 1.25rem; }
    .atr-filters .sp-search { flex: 1 1 240px; }
    .atr-filters input[type="date"] { width: auto; }
    .atr-filters .atr-range { display: inline-flex; align-items: center; gap: .35rem; color: var(--tk-ink-3); font-size: .8125rem; }

    .atr-day { margin-bottom: 1.25rem; }
    .atr-day > h2 { position: sticky; top: 0; z-index: 1; margin: 0 0 .5rem; padding: .35rem 0; font-size: .75rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--tk-ink-3); background: var(--tk-surface); }
    .atr-day > h2 .n { font-weight: 500; letter-spacing: 0; text-transform: none; margin-left: .35rem; }
    .atr-list { list-style: none; margin: 0; padding: 0; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); overflow: hidden; }
    .atr-item { border-top: 1px solid var(--tk-border); }
    .atr-item:first-child { border-top: 0; }

    .atr-row { display: grid; grid-template-columns: 36px 1fr auto; gap: .75rem; align-items: start; padding: .75rem 1rem; }
    .atr-row .sp-ava { width: 36px; height: 36px; font-size: .75rem; }
    .atr-main { min-width: 0; }
    .atr-line { margin: 0; color: var(--tk-ink-2); line-height: 1.45; overflow-wrap: anywhere; }
    .atr-line strong { color: var(--tk-ink); font-weight: 600; }
    .atr-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .6rem; margin-top: .3rem; font-size: .75rem; color: var(--tk-ink-3); }
    .atr-meta .sp-chip { font-size: .7rem; }
    .atr-meta i { font-size: .9rem; vertical-align: -2px; }
    .atr-side { display: flex; flex-direction: column; align-items: flex-end; gap: .3rem; white-space: nowrap; }
    .atr-time { font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
    .atr-tag { display: inline-flex; align-items: center; gap: .25rem; font-size: .7rem; color: var(--tk-ink-3); }

    details.atr-more > summary { list-style: none; cursor: pointer; display: inline-flex; align-items: center; gap: .2rem; margin-top: .35rem; font-size: .75rem; font-weight: 600; color: var(--tk-primary-ink); border-radius: 6px; }
    details.atr-more > summary::-webkit-details-marker { display: none; }
    details.atr-more > summary i { transition: transform 160ms var(--tk-ease); }
    details.atr-more[open] > summary i { transform: rotate(90deg); }
    details.atr-more > summary:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

    .atr-diff { width: 100%; margin-top: .5rem; border-collapse: collapse; font-size: .8125rem; border: 1px solid var(--tk-border); border-radius: 8px; overflow: hidden; }
    .atr-diff th, .atr-diff td { padding: .4rem .6rem; text-align: left; vertical-align: top; border-top: 1px solid var(--tk-border); overflow-wrap: anywhere; }
    .atr-diff thead th { border-top: 0; background: var(--tk-surface-2); font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--tk-ink-3); }
    .atr-diff td:first-child { color: var(--tk-ink-2); width: 30%; }
    .atr-diff .old { color: var(--tk-ink-3); text-decoration: line-through; text-decoration-color: color-mix(in srgb, var(--tk-bad) 50%, transparent); }
    .atr-diff .new { color: var(--tk-ink); font-weight: 500; }

    .atr-kids { list-style: none; margin: .5rem 0 0; padding: 0 0 0 .75rem; border-left: 2px solid var(--tk-border); }
    .atr-kids li { padding: .35rem 0; }
    .atr-kids .atr-line { font-size: .8125rem; }

    .atr-foot { margin-top: .5rem; }
    .atr-note { font-size: .75rem; color: var(--tk-ink-3); margin: .75rem 0 0; }

    @media (max-width: 991.98px) {
      .atr-filters .sp-search { flex-basis: 100%; }
    }
    @media (max-width: 575.98px) {
      .atr-row { grid-template-columns: 32px 1fr; padding: .7rem .8rem; }
      .atr-row .sp-ava { width: 32px; height: 32px; }
      .atr-side { grid-column: 2; flex-direction: row; align-items: center; justify-content: flex-start; order: -1; }
      .atr-filters > * { flex: 1 1 100%; }
      .atr-filters .atr-range { flex-wrap: wrap; }
      .atr-filters input[type="date"] { flex: 1 1 0; min-width: 0; }
      .atr-diff td:first-child { width: 36%; }
    }
  </style>
@endsection

@php
  $qs = fn (array $over) => url('/audit-trail').'?'.http_build_query(array_filter(array_merge(request()->except('page'), $over), fn ($v) => $v !== null && $v !== ''));
@endphp

@section('content')
<div class="sp-page">
  <x-sp.page-header eyebrow="Users & access" title="Audit trail"
                    lede="Who did what, and when. Every change, sign-in and access decision in your school." />

  <section class="sp-stats" aria-label="Summary">
    <x-sp.stat :value="number_format($stats['today'])" label="Actions today" />
    <x-sp.stat :value="number_format($stats['week'])" label="Last 7 days" />
    <x-sp.stat :value="number_format($stats['signins'])" label="Sign-ins, 7 days" />
    <x-sp.stat :value="number_format($stats['failed'])" label="Failed attempts, 7 days" />
  </section>

  <div class="atr-views">
    <nav class="sp-seg" aria-label="Show">
      @foreach ($views as $key => [$label, $n])
        <a href="{{ $qs(['view' => $key === 'all' ? null : $key]) }}" @if ($f['view'] === $key) aria-current="page" @endif>
          {{ $label }} <span class="n">{{ number_format($n) }}</span>
        </a>
      @endforeach
    </nav>
  </div>

  <form method="get" action="{{ url('/audit-trail') }}" class="sp-filters atr-filters" role="search" aria-label="Filter the audit trail">
    @if ($f['view'] !== 'all')<input type="hidden" name="view" value="{{ $f['view'] }}">@endif
    <label class="sp-search">
      <i class="bx bx-search" aria-hidden="true"></i>
      <span class="visually-hidden">Search</span>
      <input type="search" name="q" class="sp-ctl" value="{{ $f['q'] }}" placeholder="Search names, students, amounts…">
    </label>
    <label class="visually-hidden" for="atrWho">Who</label>
    <select id="atrWho" name="who" class="sp-ctl">
      <option value="">Anyone</option>
      @foreach ($people as $id => $name)
        <option value="{{ $id }}" @selected($f['who'] == $id)>{{ $name }}</option>
      @endforeach
    </select>
    <label class="visually-hidden" for="atrArea">Area</label>
    <select id="atrArea" name="area" class="sp-ctl">
      <option value="">All areas</option>
      @foreach ($areas as $log => $a)
        <option value="{{ $log }}" @selected($f['area'] === $log)>{{ $a['label'] }} ({{ number_format($a['n']) }})</option>
      @endforeach
    </select>
    <label class="visually-hidden" for="atrEvent">Action</label>
    <select id="atrEvent" name="event" class="sp-ctl">
      <option value="">All actions</option>
      @foreach ($events as $key => $label)
        <option value="{{ $key }}" @selected($f['event'] === $key)>{{ $label }}</option>
      @endforeach
    </select>
    <span class="atr-range">
      <label class="visually-hidden" for="atrFrom">From</label>
      <input id="atrFrom" type="date" name="from" class="sp-ctl" value="{{ $f['from'] }}">
      <span aria-hidden="true">to</span>
      <label class="visually-hidden" for="atrTo">To</label>
      <input id="atrTo" type="date" name="to" class="sp-ctl" value="{{ $f['to'] }}">
    </span>
    <button type="submit" class="sp-button sp-go">Apply</button>
    @if ($filtered)
      <a class="sp-button sp-quiet" href="{{ $qs(['q' => null, 'who' => null, 'area' => null, 'event' => null, 'from' => null, 'to' => null]) }}">Clear</a>
    @endif
  </form>

  @if ($page->isEmpty())
    <x-sp.empty icon="bx-history"
                :title="$filtered || $f['view'] !== 'all' ? 'Nothing matches these filters' : 'No activity yet'"
                :text="$filtered || $f['view'] !== 'all' ? 'Try a wider date range or clear the filters.' : 'Changes, sign-ins and access decisions will show up here as people use the system.'" />
  @else
    @foreach ($days as $day)
      <section class="atr-day" aria-label="{{ $day['label'] }}">
        <h2>{{ $day['label'] }}</h2>
        <ul class="atr-list">
          @foreach ($day['items'] as $e)
            <li class="atr-item">
              @include('content.audit-trail._entry', ['e' => $e])
            </li>
          @endforeach
        </ul>
      </section>
    @endforeach

    <div class="atr-foot"><x-sp.pager :paginator="$page" /></div>
  @endif

  <p class="atr-note"><i class="bx bx-info-circle" aria-hidden="true"></i> Saves that changed nothing are hidden. Nothing here can be edited or deleted.</p>
</div>
@endsection
