@php
  use App\Models\Term;
  use Carbon\Carbon;

  $today = Carbon::today();
  $isTertiary = ($schoolType ?? null) === 'tertiary';
  $typeOptions = $isTertiary ? ['1st Semester', '2nd Semester'] : ['1st Term', '2nd Term', '3rd Term'];
  $periodWord = $isTertiary ? 'semester' : 'term';

  $currentTerm = $terms->first(fn ($t) => (bool) $t->is_current)
    ?? Term::where('school_id', auth()->user()->school->id)->where('is_current', 1)->first();

  // Hero numbers for the current term.
  $hero = null;
  if ($currentTerm && $currentTerm->start_date && $currentTerm->end_date) {
    $s = Carbon::parse($currentTerm->start_date)->startOfDay();
    $e = Carbon::parse($currentTerm->end_date)->startOfDay();
    $totalDays = max(1, $s->diffInDays($e) + 1);
    $elapsed = $today->lt($s) ? 0 : min($totalDays, $s->diffInDays($today) + 1);
    $hero = [
      'start' => $s,
      'end' => $e,
      'state' => $today->lt($s) ? 'upcoming' : ($today->gt($e) ? 'ended' : 'running'),
      'pct' => (int) round($elapsed / $totalDays * 100),
      'week' => max(1, (int) ceil($elapsed / 7)),
      'weeks' => (int) ceil($totalDays / 7),
      'left' => $today->gt($e) ? 0 : ($today->lt($s) ? $totalDays : $today->diffInDays($e)),
      'startsIn' => $today->lt($s) ? $today->diffInDays($s) : 0,
      'endedAgo' => $today->gt($e) ? $e->diffInDays($today) : 0,
    ];
  }

  // Which panel to reopen after a failed save.
  $oldPanel = (string) old('_panel', '');
  $editOld = str_starts_with($oldPanel, 'edit:');
  $editOldId = $editOld ? (int) substr($oldPanel, 5) : null;
  $reopen = $errors->any() && old('_token') && $editOld ? 'edit' : null;

  $updateUrlTemplate = route('terms.update', '__ID__');

  // "Set up the year's terms"
  $setupErrors = $errors->getBag('setup');
  $setupReopen = $setupErrors->any();
  $setupReady = fn ($rows) => collect($rows)->where('state', 'ready')->count();
  $periodPlural = Str::plural($periodWord);
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Academic Terms')

@section('page-style')
<style>
  .sp-page.trm-hub { max-width: none; }

  /* Hero */
  .trm-hero { position: relative; overflow: hidden; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 1.25rem 2rem; align-items: end; padding: 1.5rem 1.6rem; margin-bottom: 1rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .trm-hero::before { content: ""; position: absolute; inset: 0 auto 0 0; width: 4px; background: var(--tk-primary); }
  .trm-hero-kicker { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; margin: 0 0 .5rem; font-size: .75rem; font-weight: 600; letter-spacing: .02em; color: var(--tk-ink-3); }
  .trm-hero-name { margin: 0; font-size: clamp(1.6rem, 1.1rem + 1.8vw, 2.4rem); font-weight: 750; letter-spacing: -.02em; line-height: 1.05; color: var(--tk-ink); }
  .trm-hero-name span { color: var(--tk-ink-3); font-weight: 600; }
  .trm-hero-dates { margin: .55rem 0 0; color: var(--tk-ink-2); font-size: .875rem; display: flex; align-items: center; gap: .4rem; flex-wrap: wrap; }
  .trm-hero-figs { display: flex; gap: 1.75rem; }
  .trm-fig { text-align: right; }
  .trm-fig b { display: block; font-size: 1.9rem; font-weight: 750; line-height: 1; letter-spacing: -.02em; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .trm-fig small { display: block; margin-top: .3rem; font-size: .75rem; color: var(--tk-ink-3); }
  .trm-progress { grid-column: 1 / -1; }
  .trm-progress-track { height: 8px; border-radius: 999px; background: var(--tk-surface-2); overflow: hidden; }
  .trm-progress-fill { height: 100%; border-radius: 999px; background: var(--tk-primary); transform-origin: left; animation: trm-grow .7s var(--tk-ease) both; }
  .trm-progress-meta { display: flex; justify-content: space-between; gap: 1rem; margin-top: .5rem; font-size: .75rem; color: var(--tk-ink-3); }
  @keyframes trm-grow { from { transform: scaleX(0); } to { transform: scaleX(1); } }

  .trm-hero.is-warn::before { background: var(--tk-warn); }
  .trm-hero.is-warn .trm-progress-fill { background: var(--tk-warn); }
  .trm-hero.is-empty { grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; }
  .trm-hero.is-empty::before { background: var(--tk-warn); }
  .trm-hero-ico { width: 44px; height: 44px; border-radius: 11px; display: grid; place-items: center; background: var(--tk-warn-soft); color: var(--tk-warn); font-size: 1.4rem; }
  .trm-hero.is-empty h2 { margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--tk-ink); }
  .trm-hero.is-empty p { margin: .2rem 0 0; color: var(--tk-ink-2); font-size: .875rem; }

  /* Layout */
  .trm-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 1rem; align-items: start; }
  .trm-card { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .trm-card-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: 1rem 1.15rem; border-bottom: 1px solid var(--tk-border); }
  .trm-card-head h2 { margin: 0; font-size: .95rem; font-weight: 700; color: var(--tk-ink); }
  .trm-card-head p { margin: .1rem 0 0; font-size: .75rem; color: var(--tk-ink-3); }

  /* Timeline */
  .trm-year + .trm-year { border-top: 1px solid var(--tk-border); }
  .trm-year-head { display: flex; align-items: baseline; gap: .6rem; padding: .9rem 1.15rem .35rem; }
  .trm-year-head h3 { margin: 0; font-size: 1.15rem; font-weight: 750; letter-spacing: -.01em; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .trm-year-head span { font-size: .75rem; color: var(--tk-ink-3); }
  .trm-list { list-style: none; margin: 0; padding: .25rem 1.15rem 1rem 2.1rem; position: relative; }
  .trm-list::before { content: ""; position: absolute; left: 1.45rem; top: .5rem; bottom: 1.4rem; width: 2px; background: var(--tk-border); border-radius: 2px; }
  .trm-item { position: relative; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .35rem 1rem; align-items: center; padding: .75rem .9rem; margin-top: .5rem; border: 1px solid var(--tk-border); border-radius: 10px; background: var(--tk-surface); transition: border-color .15s ease; }
  .trm-item:hover { border-color: var(--tk-border-strong); }
  .trm-item::before { content: ""; position: absolute; left: -.95rem; top: 1.05rem; width: 10px; height: 10px; border-radius: 50%; background: var(--tk-surface); border: 2px solid var(--tk-border-strong); }
  .trm-item.is-current { border-color: var(--tk-primary); box-shadow: 0 0 0 3px var(--tk-primary-soft); }
  .trm-item.is-current::before { background: var(--tk-primary); border-color: var(--tk-primary); box-shadow: 0 0 0 3px var(--tk-primary-soft); }
  .trm-item.is-upcoming::before { border-color: var(--tk-primary); }
  .trm-item-main { min-width: 0; }
  .trm-item-top { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
  .trm-item-name { margin: 0; font-size: .9375rem; font-weight: 650; color: var(--tk-ink); }
  .trm-item-dates { margin: .2rem 0 0; font-size: .8125rem; color: var(--tk-ink-2); font-variant-numeric: tabular-nums; }
  .trm-item-dates .sep { color: var(--tk-ink-3); margin: 0 .25rem; }
  .trm-item-len { color: var(--tk-ink-3); }
  .trm-bar { grid-column: 1 / -1; height: 4px; border-radius: 999px; background: var(--tk-surface-2); overflow: hidden; }
  .trm-bar i { display: block; height: 100%; border-radius: 999px; background: var(--tk-ink-3); opacity: .45; }
  .trm-item.is-current .trm-bar i { background: var(--tk-primary); opacity: 1; }
  .trm-item-acts { display: flex; gap: .35rem; }
  .trm-lock { display: inline-flex; align-items: center; gap: .3rem; font-size: .78rem; font-weight: 500; color: var(--tk-ink-3); padding: .3rem .55rem; border-radius: 999px; border: 1px dashed var(--tk-border-strong); white-space: nowrap; }

  /* Controls */
  .trm-controls { position: sticky; top: 1rem; }
  .trm-ctl-body { padding: 1rem 1.15rem 1.15rem; display: grid; gap: 1.1rem; }
  .trm-ctl-row { display: flex; flex-direction: column; align-items: stretch; gap: .6rem; }
  .trm-ctl-row .sp-button { justify-content: center; }
  .trm-ctl-row p { margin: 0; font-size: .75rem; color: var(--tk-ink-3); }
  .trm-ctl-row p strong { display: block; color: var(--tk-ink-2); font-weight: 600; font-size: .8125rem; }
  .trm-rec { padding: 1rem; border-radius: 10px; background: var(--tk-primary-soft); }
  .trm-rec h3 { margin: 0; font-size: .875rem; font-weight: 700; color: var(--tk-ink); display: flex; align-items: center; gap: .4rem; }
  .trm-rec .tag { font-size: .6875rem; font-weight: 600; color: var(--tk-primary-strong); background: var(--tk-surface); padding: .1rem .45rem; border-radius: 999px; }
  .trm-checks { list-style: none; margin: .65rem 0 .9rem; padding: 0; display: grid; gap: .35rem; }
  .trm-checks li { display: flex; gap: .45rem; font-size: .8125rem; line-height: 1.4; color: var(--tk-ink-2); }
  .trm-checks li i { color: var(--tk-primary); font-size: 1rem; flex-shrink: 0; margin-top: .05rem; }
  .trm-rec .sp-button { width: 100%; justify-content: center; }
  .trm-rec-foot { margin: .55rem 0 0; font-size: .75rem; color: var(--tk-ink-3); text-align: center; }

  .trm-danger { border: 1px solid color-mix(in srgb, var(--tk-bad) 35%, transparent); border-radius: 10px; }
  .trm-danger > summary { list-style: none; cursor: pointer; display: flex; align-items: center; gap: .5rem; padding: .7rem .85rem; font-size: .8125rem; font-weight: 650; color: var(--tk-bad); border-radius: 10px; }
  .trm-danger > summary::-webkit-details-marker { display: none; }
  .trm-danger > summary .chev { margin-left: auto; transition: transform .2s var(--tk-ease); }
  .trm-danger[open] > summary .chev { transform: rotate(180deg); }
  .trm-danger > summary:focus-visible { outline: 2px solid var(--tk-bad); outline-offset: 2px; }
  .trm-danger-body { padding: 0 .85rem .9rem; display: grid; gap: .75rem; }
  .trm-danger-body > p { margin: 0; font-size: .8125rem; color: var(--tk-ink-2); line-height: 1.45; }
  .trm-danger-list { margin: 0; padding: .65rem .75rem .65rem 1.9rem; border-radius: 8px; background: var(--tk-bad-soft); font-size: .75rem; line-height: 1.5; color: var(--tk-ink-2); }
  .trm-danger .sp-button { width: 100%; justify-content: center; }
  .trm-danger .sp-button:disabled { opacity: .45; cursor: not-allowed; }

  /* Panel */
  .trm-panel.offcanvas { width: min(440px, 100vw); border-left: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink); }
  .trm-panel .offcanvas-header { padding: 1.1rem 1.25rem; border-bottom: 1px solid var(--tk-border); align-items: flex-start; }
  .trm-panel .offcanvas-title { font-size: 1.05rem; font-weight: 700; margin: 0; }
  .trm-panel .trm-panel-sub { margin: .15rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }
  .trm-panel .offcanvas-body { padding: 1.25rem; display: flex; flex-direction: column; gap: 1.5rem; }
  .trm-panel form { display: grid; gap: 1rem; }
  .trm-panel .trm-two { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
  .trm-panel .trm-actions { display: flex; gap: .5rem; justify-content: flex-end; padding-top: .25rem; }
  .trm-panel .btn-close { margin: 0 0 0 auto; }
  .trm-panel .sp-err { font-size: .75rem; color: var(--tk-bad); margin: 0; }
  .trm-formerr { display: flex; gap: .5rem; padding: .7rem .8rem; border-radius: 9px; background: var(--tk-bad-soft); color: var(--tk-bad); font-size: .8125rem; }
  .trm-howto { border-top: 1px solid var(--tk-border); padding-top: 1.1rem; }
  .trm-howto > summary { cursor: pointer; list-style: none; display: flex; align-items: center; gap: .45rem; font-size: .8125rem; font-weight: 650; color: var(--tk-ink-2); }
  .trm-howto > summary::-webkit-details-marker { display: none; }
  .trm-howto > summary .chev { margin-left: auto; transition: transform .2s var(--tk-ease); }
  .trm-howto[open] > summary .chev { transform: rotate(180deg); }
  .trm-howto-body { margin-top: .75rem; display: grid; gap: .6rem; font-size: .8125rem; line-height: 1.5; color: var(--tk-ink-2); }
  .trm-howto-body p, .trm-howto-body ul { margin: 0; }
  .trm-howto-body ul { padding-left: 1.1rem; }
  body[data-theme="dark"] .trm-panel .btn-close { filter: invert(1) grayscale(1); }

  .trm-pager { padding: .75rem 1.15rem; border-top: 1px solid var(--tk-border); }
  .trm-pager .pagination { margin: 0; flex-wrap: wrap; }

  .sp-button.is-busy { pointer-events: none; opacity: .75; }

  @media (max-width: 1199.98px) {
    .trm-layout { grid-template-columns: 1fr; }
    .trm-controls { position: static; order: -1; }
  }
  @media (max-width: 575.98px) {
    .trm-hero { grid-template-columns: 1fr; padding: 1.25rem; }
    .trm-hero.is-empty { grid-template-columns: auto minmax(0, 1fr); }
    .trm-hero.is-empty .sp-button { grid-column: 1 / -1; justify-content: center; }
    .trm-hero-figs { justify-content: flex-start; }
    .trm-fig { text-align: left; }
    .trm-list { padding-right: .75rem; }
    .trm-item { grid-template-columns: 1fr; }
    .trm-item-acts { justify-content: flex-start; }
    .trm-panel .trm-two { grid-template-columns: 1fr; }
  }
  @media (prefers-reduced-motion: reduce) {
    .trm-progress-fill { animation: none; }
  }
  /* Add terms dialog */
  .trm-setup { position: fixed; inset: 0; margin: auto; height: fit-content; border: 0; border-radius: 14px; padding: 0; width: min(46rem, calc(100vw - 2rem)); max-height: calc(100vh - 2rem); background: var(--tk-raised, var(--tk-surface)); color: var(--tk-ink); box-shadow: 0 16px 40px rgba(17,24,39,.22); }
  .trm-setup::backdrop { background: rgba(17,24,39,.45); }
  .trm-setup form { display: flex; flex-direction: column; max-height: calc(100vh - 2rem); }
  .trm-setup header { display: flex; gap: 1rem; align-items: flex-start; padding: 1.1rem 1.4rem .75rem; }
  .trm-setup header h2 { margin: 0; font-size: 1.125rem; font-weight: 700; }
  .trm-setup header p { margin: .25rem 0 0; font-size: .875rem; color: var(--tk-ink-2); line-height: 1.5; }
  .trm-setup header .btn-close { margin-left: auto; flex-shrink: 0; }
  .trm-setup .body { padding: .25rem 1.4rem 1rem; display: flex; flex-direction: column; gap: 1rem; overflow-y: auto; }
  .trm-setup footer { padding: .85rem 1.4rem; border-top: 1px solid var(--tk-border); display: flex; align-items: center; justify-content: flex-end; gap: .5rem; }
  .trm-setup footer .sum { margin-right: auto; font-size: .8125rem; color: var(--tk-ink-2); }
  .trm-yr { display: inline-flex; padding: 3px; gap: 2px; border-radius: 10px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); align-self: flex-start; }
  .trm-yr input { position: absolute; opacity: 0; width: 1px; height: 1px; }
  .trm-yr label { display: inline-flex; align-items: center; gap: .4rem; height: 34px; padding: 0 .9rem; border-radius: 7px; font-weight: 600; font-size: .875rem; color: var(--tk-ink-2); cursor: pointer; font-variant-numeric: tabular-nums; }
  .trm-yr label small { font-weight: 500; font-size: .75rem; color: var(--tk-ink-3); }
  .trm-yr input:checked + label { background: var(--tk-raised, var(--tk-surface)); color: var(--tk-ink); box-shadow: 0 1px 2px rgba(15,23,42,.08); }
  .trm-yr input:focus-visible + label { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .trm-srows { display: grid; gap: .5rem; margin: 0; padding: 0; list-style: none; }
  .trm-srow { display: grid; grid-template-columns: 1.5rem minmax(0, 1fr) 9.5rem 9.5rem 3.5rem; gap: .35rem .75rem; align-items: center; padding: .7rem .85rem; border: 1px solid var(--tk-border); border-radius: 10px; }
  .trm-srow.is-off { background: var(--tk-surface-2); }
  .trm-srow.is-off .trm-sname, .trm-srow.is-off .trm-swk { color: var(--tk-ink-3); }
  .trm-srow input[type=checkbox] { width: 1.05rem; height: 1.05rem; accent-color: var(--tk-primary); }
  .trm-sname { font-weight: 650; font-size: .9375rem; color: var(--tk-ink); }
  .trm-ssrc { display: block; font-size: .75rem; font-weight: 400; color: var(--tk-ink-3); margin-top: .1rem; }
  .trm-srow .sp-ctl { height: 36px; font-size: .8125rem; font-variant-numeric: tabular-nums; }
  .trm-swk { font-size: .8125rem; color: var(--tk-ink-2); text-align: right; font-variant-numeric: tabular-nums; }
  .trm-sfix { grid-column: 2 / -1; display: flex; align-items: center; gap: .5rem; font-size: .8125rem; color: var(--tk-ink-2); }
  .trm-serr { grid-column: 2 / -1; margin: 0; font-size: .78rem; color: var(--tk-bad); }
  .trm-shead { display: grid; grid-template-columns: 1.5rem minmax(0, 1fr) 9.5rem 9.5rem 3.5rem; gap: .75rem; padding: 0 .85rem; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); }
  .trm-shead span:last-child { text-align: right; }
  .trm-snote { display: flex; gap: .55rem; padding: .7rem .85rem; border-radius: 9px; background: var(--tk-surface-2); font-size: .8125rem; line-height: 1.5; color: var(--tk-ink-2); }
  .trm-snote i { font-size: 1.05rem; flex-shrink: 0; margin-top: .1rem; color: var(--tk-ink-3); }
  .trm-snote.is-warn { background: var(--tk-warn-soft); }
  .trm-snote.is-warn i { color: var(--tk-warn); }
  body[data-theme="dark"] .trm-setup .btn-close { filter: invert(1) grayscale(1); }
  @media (max-width: 640px) {
    .trm-shead { display: none; }
    .trm-srow { grid-template-columns: 1.5rem 1fr 1fr; }
    .trm-srow .trm-sname { grid-column: 2 / -1; }
    .trm-srow .sp-ctl:first-of-type { grid-column: 2; }
    .trm-swk { display: none; }
  }

  .trm-prov { background:#fdecea; color:#b42318; border:1px solid #f5c2bd; display:inline-flex; align-items:center; gap:3px; }
</style>
@endsection

@section('content')
<div class="container-fluid">
<div class="sp-page trm-hub">
  <x-sp.page-header eyebrow="Academic" title="Academic Terms"
    lede="Plan the school calendar and control which {{ $periodWord }} is current. Fees, attendance and reports all follow the current {{ $periodWord }}.">
    @can('create terms')
      <x-slot:actions>
        <button type="button" class="sp-button sp-go" data-trm-setup><i class="bx bx-plus" aria-hidden="true"></i> Add {{ $periodPlural }}</button>
      </x-slot:actions>
    @endcan
  </x-sp.page-header>

  @if (!empty($reonboardCheck))
    @can('edit terms')
      <section class="trm-hero is-empty trm-reonboard" aria-label="Re-onboarding needed">
        <div class="trm-hero-ico"><i class="bx bx-time-five" aria-hidden="true"></i></div>
        <div>
          <h2>This school needs re-onboarding</h2>
          <p>No term has been used since {{ $reonboardSince }}, and {{ $reonboardCheck['missed_count'] }} {{ \Illuminate\Support\Str::plural('term', $reonboardCheck['missed_count']) }} went by. Moving on would bill students in last year's classes, so term updates are paused until you bring the school back from a current class list.</p>
        </div>
        <a href="{{ route('terms.reonboarding.show') }}" class="sp-button sp-go"><i class="bx bx-list-check" aria-hidden="true"></i> Re-onboard school</a>
      </section>
    @endcan
  @endif

  @if ($setupNeeded)
    @can('create terms')
      <section class="trm-hero is-empty trm-setup-nudge" aria-label="No {{ $periodPlural }} ahead">
        <div class="trm-hero-ico"><i class="bx bx-calendar-plus" aria-hidden="true"></i></div>
        <div>
          <h2>No {{ $periodPlural }} ahead</h2>
          <p>Every {{ $periodWord }} on record has ended. Set up {{ $setupDefault }} in one go: we suggest the dates, you check and change them before anything is saved.</p>
        </div>
        <button type="button" class="sp-button sp-go" data-trm-setup><i class="bx bx-plus" aria-hidden="true"></i> Add {{ $setupDefault }} {{ $periodPlural }}</button>
      </section>
    @endcan
  @endif

  {{-- Current term hero --}}
  @if ($currentTerm && $hero)
    <section class="trm-hero {{ $hero['state'] === 'ended' ? 'is-warn' : '' }}" aria-label="Current {{ $periodWord }}">
      <div>
        <p class="trm-hero-kicker">
          @if ($hero['state'] === 'ended')
            <span class="sp-pill warn">Ended · in grace period</span>
          @elseif ($hero['state'] === 'upcoming')
            <span class="sp-pill info">Current · starts soon</span>
          @else
            <span class="sp-pill on">Current {{ $periodWord }}</span>
          @endif
        </p>
        <h2 class="trm-hero-name">{{ $currentTerm->type }} <span>{{ $currentTerm->academic_year }}</span></h2>
        <p class="trm-hero-dates"><i class="bx bx-calendar" aria-hidden="true"></i> {{ $hero['start']->format('D, M j') }} – {{ $hero['end']->format('D, M j, Y') }}</p>
      </div>
      <div class="trm-hero-figs">
        @if ($hero['state'] === 'running')
          <div class="trm-fig"><b>{{ $hero['week'] }}<small style="display:inline;font-size:1rem;color:var(--tk-ink-3)">/{{ $hero['weeks'] }}</small></b><small>Week</small></div>
          <div class="trm-fig"><b>{{ $hero['left'] }}</b><small>{{ Str::plural('day', $hero['left']) }} left</small></div>
        @elseif ($hero['state'] === 'upcoming')
          <div class="trm-fig"><b>{{ $hero['startsIn'] }}</b><small>{{ Str::plural('day', $hero['startsIn']) }} to start</small></div>
          <div class="trm-fig"><b>{{ $hero['weeks'] }}</b><small>{{ Str::plural('week', $hero['weeks']) }} long</small></div>
        @else
          <div class="trm-fig"><b>{{ $hero['endedAgo'] }}</b><small>{{ Str::plural('day', $hero['endedAgo']) }} since it ended</small></div>
        @endif
      </div>
      <div class="trm-progress">
        <div class="trm-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $hero['pct'] }}" aria-label="{{ ucfirst($periodWord) }} progress">
          <div class="trm-progress-fill" style="width: {{ $hero['pct'] }}%"></div>
        </div>
        <div class="trm-progress-meta">
          <span>
            @if ($hero['state'] === 'running') Week {{ $hero['week'] }} of {{ $hero['weeks'] }} · {{ $hero['pct'] }}% through
            @elseif ($hero['state'] === 'upcoming') Not started yet
            @else The automatic update will move to the next {{ $periodWord }} after the grace period
            @endif
          </span>
          <span>{{ $hero['weeks'] }} {{ Str::plural('week', $hero['weeks']) }}</span>
        </div>
      </div>
    </section>
  @else
    <section class="trm-hero is-empty" aria-label="Current {{ $periodWord }}">
      <div class="trm-hero-ico"><i class="bx bx-error" aria-hidden="true"></i></div>
      <div>
        <h2>No current {{ $periodWord }} is set</h2>
        <p>Fees and attendance need a current {{ $periodWord }}. Run the term update or set one by hand.</p>
      </div>
      @can('edit terms')
        <a href="#trmControls" class="sp-button sp-quiet" data-trm-jump><i class="bx bx-slider-alt" aria-hidden="true"></i> Open term controls</a>
      @endcan
    </section>
  @endif

  <div class="trm-layout">
    {{-- Timeline --}}
    <section class="trm-card" aria-labelledby="trmTimelineTitle">
      <div class="trm-card-head">
        <div>
          <h2 id="trmTimelineTitle">All {{ Str::plural($periodWord) }}</h2>
          <p>{{ $terms->total() }} {{ Str::plural($periodWord, $terms->total()) }} · grouped by academic year</p>
        </div>
      </div>

      @if ($terms->count())
        @foreach ($terms->groupBy('academic_year') as $year => $yearTerms)
          <div class="trm-year">
            <div class="trm-year-head">
              <h3>{{ filled($year) ? $year : "Year not set" }}</h3>
              <span>{{ $yearTerms->count() }} {{ Str::plural($periodWord, $yearTerms->count()) }}</span>
            </div>
            <ol class="trm-list">
              @foreach ($yearTerms->sortBy(fn ($t) => $t->start_date ? Carbon::parse($t->start_date)->timestamp : 0) as $term)
                @php
                  $ts = $term->start_date ? Carbon::parse($term->start_date)->startOfDay() : null;
                  $te = $term->end_date ? Carbon::parse($term->end_date)->startOfDay() : null;
                  $len = ($ts && $te) ? $ts->diffInDays($te) + 1 : null;
                  if ($term->is_current) { $st = 'current'; }
                  elseif ($ts && $ts->gt($today)) { $st = 'upcoming'; }
                  elseif ($te && $te->lt($today)) { $st = 'past'; }
                  else { $st = 'idle'; }
                  $fill = 0;
                  if ($ts && $te && $len) {
                    $fill = $today->lt($ts) ? 0 : ($today->gt($te) ? 100 : (int) round(($ts->diffInDays($today) + 1) / $len * 100));
                  }
                @endphp
                <li class="trm-item is-{{ $st }}">
                  <div class="trm-item-main">
                    <div class="trm-item-top">
                      <h4 class="trm-item-name">{{ $term->type }}</h4>
                      @if ($st === 'current')<span class="sp-pill on">Current</span>
                      @elseif ($st === 'upcoming')<span class="sp-pill info">Upcoming</span>
                      @elseif ($st === 'past')<span class="sp-pill off">Ended</span>
                      @else<span class="sp-pill off">Not current</span>
                      @endif
                      @if ($term->is_provisional)
                        <span class="sp-pill trm-prov" title="These dates were copied from last year. Check them with the school calendar.">
                          Provisional
                        </span>
                      @endif
                    </div>
                    <p class="trm-item-dates">
                      {{ $ts ? $ts->format('M j, Y') : '—' }}<span class="sep">→</span>{{ $te ? $te->format('M j, Y') : '—' }}
                      @if ($len)<span class="trm-item-len"> · {{ (int) ceil($len / 7) }} wks</span>@endif
                    </p>
                  </div>
                  @if ($st === 'past')
                    <div class="trm-item-acts">
                      <span class="trm-lock" title="Ended {{ Str::plural($periodWord) }} are kept as a record and can't be changed">
                        <i class="bx bx-lock-alt" aria-hidden="true"></i> Read-only
                      </span>
                    </div>
                  @else
                  @can('edit terms')
                    <div class="trm-item-acts">
                      <button type="button" class="sp-button sp-quiet sp-sm" data-trm-open="edit"
                        data-id="{{ $term->id }}"
                        data-year="{{ $term->academic_year }}"
                        data-type="{{ $term->type }}"
                        data-start="{{ $ts ? $ts->format('Y-m-d') : '' }}"
                        data-end="{{ $te ? $te->format('Y-m-d') : '' }}"
                        data-label="{{ $term->type }} {{ $term->academic_year }}"
                        aria-label="Edit {{ $term->type }} {{ $term->academic_year }}">
                        <i class="bx bx-edit-alt" aria-hidden="true"></i> Edit
                      </button>
                      @if ($term->is_provisional)
                        <form method="POST" action="{{ route('terms.confirm', $term) }}" class="d-inline"
                              onsubmit="return confirm('Keep {{ $ts ? $ts->format('j M Y') : '' }} to {{ $te ? $te->format('j M Y') : '' }} as the dates for {{ $term->type }} {{ $term->academic_year }}?');">
                          @csrf
                          <button type="submit" class="sp-button sp-go sp-sm">
                            <i class="bx bx-check" aria-hidden="true"></i> Confirm dates
                          </button>
                        </form>
                      @endif
                    </div>
                  @endcan
                  @endif
                  <div class="trm-bar" aria-hidden="true"><i style="width: {{ $fill }}%"></i></div>
                </li>
              @endforeach
            </ol>
          </div>
        @endforeach

        @if ($terms->hasPages())
          <div class="trm-pager">{{ $terms->links('vendor.pagination.bootstrap-5') }}</div>
        @endif
      @else
        <x-sp.empty icon="bx-calendar" title="Add your first {{ Str::plural($periodWord) }}"
          text="Set up a year's {{ Str::plural($periodWord) }} in one go. The first {{ $periodWord }} becomes the current one.">
          @can('create terms')
            <button type="button" class="sp-button sp-go" data-trm-setup><i class="bx bx-plus" aria-hidden="true"></i> Add {{ Str::plural($periodWord) }}</button>
          @endcan
        </x-sp.empty>
      @endif
    </section>

    {{-- Term controls --}}
    @can('edit terms')
      <aside class="trm-card trm-controls" id="trmControls" aria-labelledby="trmControlsTitle" tabindex="-1">
        <div class="trm-card-head">
          <div>
            <h2 id="trmControlsTitle">Term controls</h2>
            <p>Today is {{ $today->format('M j, Y') }}</p>
          </div>
        </div>
        <div class="trm-ctl-body">
          <div class="trm-ctl-row">
            <p>Last automatic update<strong>{{ $lastTermUpdateRun ?? 'Not recorded' }}</strong></p>
            <button type="button" class="sp-button sp-btn-ghost sp-sm" id="refreshCurrentTerm" data-url="{{ route('terms.refresh-status') }}">
              <i class="bx bx-refresh" aria-hidden="true"></i> <span>Refresh status</span>
            </button>
          </div>

          <div class="trm-rec">
            <h3>Run full term update <span class="tag">Recommended</span></h3>
            <ul class="trm-checks">
              <li><i class="bx bx-check" aria-hidden="true"></i> Checks whether the {{ $periodWord }} has ended and the grace period has passed</li>
              <li><i class="bx bx-check" aria-hidden="true"></i> Moves to the next {{ $periodWord }} (e.g. 3rd Term → 1st Term next year)</li>
              <li><i class="bx bx-check" aria-hidden="true"></i> Copies fee structures and syncs students</li>
              <li><i class="bx bx-check" aria-hidden="true"></i> Applies next-{{ $periodWord }} fees and carries balances forward</li>
            </ul>
            <button type="button" class="sp-button sp-go" id="runTermUpdateNow" data-url="{{ route('terms.run-update-job') }}">
              <i class="bx bx-play" aria-hidden="true"></i> <span>Run full term update</span>
            </button>
            <p class="trm-rec-foot">Safe to run any time. It respects the 5-day grace period.</p>
          </div>

          <details class="trm-danger">
            <summary><i class="bx bx-error-alt" aria-hidden="true"></i> Danger zone <i class="bx bx-chevron-down chev" aria-hidden="true"></i></summary>
            <div class="trm-danger-body">
              <p>Force a {{ $periodWord }} to be current only when the wrong one is active, you need to roll back, or the automatic update is stuck.</p>
              <ul class="trm-danger-list">
                <li>Ignores the grace period and date checks</li>
                <li>Makes the {{ $periodWord }} current straight away</li>
                <li>Syncs every student</li>
                <li>Applies fees and carries balances forward</li>
              </ul>
              <div class="sp-fld">
                <label for="forceCurrentTermSelect">{{ ucfirst($periodWord) }} to make current</label>
                <select id="forceCurrentTermSelect" class="sp-ctl">
                  <option value="">Choose a {{ $periodWord }}…</option>
                  @foreach ($terms->sortByDesc('created_at') as $t)
                    <option value="{{ $t->id }}" data-label="{{ $t->type }} {{ $t->academic_year }}">
                      {{ $t->type }} {{ $t->academic_year }}
                      @if ($t->start_date && $t->end_date)
                        ({{ Carbon::parse($t->start_date)->format('M d') }} – {{ Carbon::parse($t->end_date)->format('M d, Y') }})
                      @endif
                      {{ $t->is_current ? '· current' : '' }}
                    </option>
                  @endforeach
                </select>
              </div>
              <button type="button" class="sp-button sp-danger-solid" id="forceSetCurrentBtn" data-url="{{ route('terms.force-current', ':id') }}" disabled>
                <i class="bx bx-target-lock" aria-hidden="true"></i> <span>Force set current {{ $periodWord }}</span>
              </button>
            </div>
          </details>
        </div>
      </aside>
    @endcan
  </div>
</div>
</div>

{{-- Add terms dialog --}}
@can('create terms')
<dialog class="trm-setup sp-dialog" id="trmSetup" aria-labelledby="trmSetupH">
  <form method="POST" action="{{ route('terms.setup') }}" novalidate>
    @csrf
    <header>
      <div>
        <h2 id="trmSetupH">Add {{ $periodPlural }}</h2>
        <p>Check the suggested dates against your school calendar and change any that differ. Nothing is saved until you add them.</p>
      </div>
      <button type="button" class="btn-close" data-trm-setup-close aria-label="Close"></button>
    </header>

    <div class="body">
      <div class="trm-yr" role="radiogroup" aria-label="Academic year">
        @foreach ($setupYears as $y => $rows)
          @php $n = $setupReady($rows); @endphp
          <input type="radio" name="setup_year" id="trmYr{{ $y }}" value="{{ $y }}" @checked($y === $setupDefault)>
          <label for="trmYr{{ $y }}">{{ $y }} <small>{{ $n ? $n . ' to add' : 'nothing to add' }}</small></label>
        @endforeach
      </div>

      @if ($setupErrors->has('setup'))
        <div class="trm-formerr" role="alert"><i class="bx bx-error-circle" aria-hidden="true"></i> {{ $setupErrors->first('setup') }}</div>
      @endif

      @foreach ($setupYears as $y => $rows)
        @php
          $isOpen = $y === $setupDefault;
          $useOld = $setupReopen && (int) old('setup_year') === $y;
        @endphp
        <div class="trm-syear" data-year="{{ $y }}" @unless($isOpen) hidden @endunless>
          @if ($setupReady($rows))
            <div class="trm-shead" aria-hidden="true"><span></span><span>{{ ucfirst($periodWord) }}</span><span>Starts</span><span>Ends</span><span>Length</span></div>
          @endif
          <ul class="trm-srows">
            @foreach ($rows as $r)
              @php
                $key = $r['type'];
                $err = $setupErrors->first('rows.' . $key);
                $on = $r['state'] === 'ready' && ($useOld ? (bool) old('rows.' . $key . '.include') : true);
                $start = $useOld ? old('rows.' . $key . '.start', $r['start']) : $r['start'];
                $end = $useOld ? old('rows.' . $key . '.end', $r['end']) : $r['end'];
                $fid = 'trmS' . $y . preg_replace('/\W/', '', $key);
              @endphp
              <li class="trm-srow {{ $on ? '' : 'is-off' }}" data-srow data-type="{{ $key }}" @if($r['state'] === 'exists') data-fixed-start="{{ $r['start'] }}" data-fixed-end="{{ $r['end'] }}" @endif>
                @if ($r['state'] === 'ready')
                  <input type="hidden" name="rows[{{ $key }}][include]" value="0" @disabled(!$isOpen)>
                  <input type="checkbox" name="rows[{{ $key }}][include]" value="1" id="{{ $fid }}" @checked($on) @disabled(!$isOpen) data-sinc>
                  <label for="{{ $fid }}" class="trm-sname">{{ $key }} <span class="trm-ssrc">{{ $r['source_label'] }}</span></label>
                  <input type="date" class="sp-ctl" name="rows[{{ $key }}][start]" value="{{ $start }}" min="{{ $today->toDateString() }}" aria-label="{{ $key }} starts" @disabled(!$isOpen) data-sstart>
                  <input type="date" class="sp-ctl" name="rows[{{ $key }}][end]" value="{{ $end }}" aria-label="{{ $key }} ends" @disabled(!$isOpen) data-send>
                  <span class="trm-swk" data-swk></span>
                @else
                  <i class="bx {{ $r['state'] === 'exists' ? 'bx-check-circle' : 'bx-minus-circle' }}" aria-hidden="true" style="font-size:1.15rem;color:var(--tk-ink-3)"></i>
                  <span class="trm-sname">{{ $key }}
                    <span class="trm-ssrc">
                      @if ($r['state'] === 'exists')
                        {{ $r['source_label'] }} · {{ Carbon::parse($r['start'])->format('j M') }} – {{ Carbon::parse($r['end'])->format('j M Y') }}
                      @else
                        {{ $r['note'] }}
                      @endif
                    </span>
                  </span>
                @endif
                @if ($err)<p class="trm-serr" role="alert">{{ $err }}</p>@endif
                <p class="trm-serr" data-swarn hidden></p>
              </li>
            @endforeach
          </ul>
          @unless ($setupReady($rows))
            <div class="trm-snote" style="margin-top:.75rem"><i class="bx bx-info-circle" aria-hidden="true"></i>
              <span>Every {{ $periodWord }} of {{ $y }} is already set up or has started. Change dates with Edit on the timeline.</span>
            </div>
          @endunless
        </div>
      @endforeach

      @if (collect($setupYears)->flatten(1)->contains(fn ($r) => $r['source'] === 'typical'))
        <div class="trm-snote"><i class="bx bx-info-circle" aria-hidden="true"></i>
          <span>Where there are no dates of yours to copy, the suggestion uses typical dates. Check them against the Ministry of Education calendar.</span>
        </div>
      @endif
      @if (!empty($reonboardCheck))
        <div class="trm-snote is-warn"><i class="bx bx-time-five" aria-hidden="true"></i>
          <span>This school needs re-onboarding. Adding {{ $periodPlural }} doesn't bill anyone. Re-onboard afterwards so the new {{ $periodWord }} starts from a current class list.</span>
        </div>
      @endif
    </div>

    <footer>
      <span class="sum" data-ssum aria-live="polite"></span>
      <button type="button" class="sp-button sp-quiet" data-trm-setup-close>Cancel</button>
      <button type="submit" class="sp-button sp-go" data-ssubmit><i class="bx bx-plus" aria-hidden="true"></i> Add {{ $periodPlural }}</button>
    </footer>
  </form>
</dialog>
@endcan

{{-- Edit panel --}}
@can('edit terms')
<div class="offcanvas offcanvas-end sp-dialog trm-panel" tabindex="-1" id="trmPanel" aria-labelledby="trmPanelTitle">
  <div class="offcanvas-header">
    <div>
      <h2 class="offcanvas-title" id="trmPanelTitle">Edit <span id="trmEditLabel">{{ $periodWord }}</span></h2>
      <p class="trm-panel-sub">Dates can't overlap another {{ $periodWord }}.</p>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    @if ($reopen && $errors->has('error'))
      <div class="trm-formerr" role="alert"><i class="bx bx-error-circle" aria-hidden="true"></i> {{ $errors->first('error') }}</div>
    @endif


    @can('edit terms')
      <form action="{{ $editOld ? route('terms.update', $editOldId) : '#' }}" method="POST" id="editTermForm" data-action-template="{{ $updateUrlTemplate }}" novalidate>
        @csrf
        @method('PUT')
        <input type="hidden" name="_panel" id="editPanelField" value="{{ $editOld ? $oldPanel : '' }}">
        <div class="trm-two">
          <div class="sp-fld">
            <label for="edit_type">{{ ucfirst($periodWord) }}<span class="req">*</span></label>
            <select id="edit_type" name="type" class="sp-ctl" required>
              @foreach ($typeOptions as $opt)
                <option value="{{ $opt }}" @selected($editOld && old('type') === $opt)>{{ $opt }}</option>
              @endforeach
            </select>
            @if ($reopen === 'edit') @error('type')<p class="sp-err">{{ $message }}</p>@enderror @endif
          </div>
          <div class="sp-fld">
            <label for="edit_academic_year">Academic year<span class="req">*</span></label>
            <input type="text" id="edit_academic_year" name="academic_year" class="sp-ctl" maxlength="9" value="{{ $editOld ? old('academic_year') : '' }}" required>
            @if ($reopen === 'edit') @error('academic_year')<p class="sp-err">{{ $message }}</p>@enderror @endif
          </div>
        </div>
        <div class="trm-two">
          <div class="sp-fld">
            <label for="edit_start_date">Starts<span class="req">*</span></label>
            <input type="date" id="edit_start_date" name="start_date" class="sp-ctl" value="{{ $editOld ? old('start_date') : '' }}" required>
            @if ($reopen === 'edit') @error('start_date')<p class="sp-err">{{ $message }}</p>@enderror @endif
          </div>
          <div class="sp-fld">
            <label for="edit_end_date">Ends<span class="req">*</span></label>
            <input type="date" id="edit_end_date" name="end_date" class="sp-ctl" value="{{ $editOld ? old('end_date') : '' }}" required>
            @if ($reopen === 'edit') @error('end_date')<p class="sp-err">{{ $message }}</p>@enderror @endif
          </div>
        </div>
        <p class="sp-hint">Changing the dates of the current {{ $periodWord }} doesn't move fees. Run the term update afterwards if needed.</p>
        <div class="trm-actions">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="offcanvas">Cancel</button>
          <button type="submit" class="sp-button sp-go"><i class="bx bx-check" aria-hidden="true"></i> Save changes</button>
        </div>
      </form>
    @endcan

    <details class="trm-howto">
      <summary><i class="bx bx-help-circle" aria-hidden="true"></i> How {{ Str::plural($periodWord) }} work <i class="bx bx-chevron-down chev" aria-hidden="true"></i></summary>
      <div class="trm-howto-body">
        <p>Terms are the periods of an academic year when classes are in session. They organise the school calendar, attendance, assessments and fees.</p>
        <ul>
          <li><strong>Terms</strong> are used by primary and secondary schools (1st, 2nd, 3rd Term).</li>
          <li><strong>Semesters</strong> are used by tertiary institutions (1st, 2nd Semester).</li>
        </ul>
        <p>Only one {{ $periodWord }} is current at a time. When it ends, the automatic update waits 5 days, then moves to the next one and carries balances forward.</p>
      </div>
    </details>
  </div>
</div>
@endcan
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const today = new Date().toISOString().split('T')[0];
  const panelEl = document.getElementById('trmPanel');
  const panel = panelEl && window.bootstrap ? bootstrap.Offcanvas.getOrCreateInstance(panelEl) : null;
  const editForm = document.getElementById('editTermForm');
  const editLabel = document.getElementById('trmEditLabel');

  function notify(type, message) { window.spToast && window.spToast({ danger: 'error', fail: 'error', warn: 'warning' }[type] || type, message); }

  function fillEdit(btn) {
    if (!editForm) return;
    const id = btn.dataset.id;
    editForm.action = editForm.dataset.actionTemplate.replace('__ID__', encodeURIComponent(id));
    document.getElementById('editPanelField').value = 'edit:' + id;
    document.getElementById('edit_academic_year').value = btn.dataset.year || '';
    document.getElementById('edit_type').value = btn.dataset.type || '';
    document.getElementById('edit_start_date').value = btn.dataset.start || '';
    const end = document.getElementById('edit_end_date');
    end.value = btn.dataset.end || '';
    end.min = btn.dataset.start || '';
    editForm.querySelectorAll('.sp-err').forEach(function (e) { e.remove(); });
    if (editLabel) editLabel.textContent = btn.dataset.label || '';
  }

  document.querySelectorAll('[data-trm-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      fillEdit(btn);
      if (panel) panel.show();
    });
  });

  // Jump from the "no current term" hero to the controls.
  document.querySelectorAll('[data-trm-jump]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      const target = document.getElementById('trmControls');
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      target.focus({ preventScroll: true });
    });
  });

  // Reopen after a failed save. The old ?panel=create link opens "Add terms".
  const reopen = @json($reopen);
  const params = new URLSearchParams(window.location.search);
  if (reopen && panel) {
    if (reopen === 'edit' && editLabel) {
      const id = @json($editOldId);
      const src = document.querySelector('[data-trm-open="edit"][data-id="' + id + '"]');
      if (src) editLabel.textContent = src.dataset.label || '';
    }
    panel.show();
  } else if (params.get('panel') === 'create') {
    const add = document.querySelector('[data-trm-setup]');
    if (add) add.click();
  }

  // Date rules.
  function linkDates(startEl, endEl) {
    if (!startEl || !endEl) return;
    startEl.addEventListener('change', function () {
      endEl.min = startEl.value;
      if (endEl.value && endEl.value < startEl.value) {
        endEl.value = '';
        notify('warning', 'End date must be after start date');
      }
    });
  }
  linkDates(document.getElementById('edit_start_date'), document.getElementById('edit_end_date'));

  if (editForm) {
    editForm.addEventListener('submit', function (e) {
      const s = document.getElementById('edit_start_date').value;
      const en = document.getElementById('edit_end_date').value;
      if (!document.getElementById('edit_academic_year').value.trim() || !s || !en) {
        e.preventDefault(); notify('error', 'Please fill in all required fields.');
      } else if (s >= en) {
        e.preventDefault(); notify('error', 'End date must be after start date.');
      }
    });
  }

  // Term controls.
  async function apiPost(url) {
    const response = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' } });
    if (response.status === 419) throw new Error('Session expired. Please refresh the page and try again.');
    let json = {};
    try { json = await response.json(); } catch (err) { json = {}; }
    if (!response.ok) throw new Error(json.message || 'Request failed (' + response.status + ').');
    return json;
  }

  function setBusy(btn, busy, busyText) {
    const icon = btn.querySelector('i');
    const label = btn.querySelector('span');
    if (busy) {
      btn.dataset.icon = icon ? icon.className : '';
      btn.dataset.text = label ? label.textContent : '';
      if (icon) icon.className = 'bx bx-loader-alt bx-spin';
      if (label) label.textContent = busyText;
      btn.classList.add('is-busy');
      btn.disabled = true;
    } else {
      if (icon) icon.className = btn.dataset.icon;
      if (label) label.textContent = btn.dataset.text;
      btn.classList.remove('is-busy');
      btn.disabled = false;
    }
  }

  function wire(btn, busyText, getUrl, before) {
    if (!btn) return;
    btn.addEventListener('click', async function () {
      if (before && !(await before())) return;
      const url = getUrl();
      if (!url) return;
      setBusy(btn, true, busyText);
      try {
        const data = await apiPost(url);
        if (data.success === false) throw new Error(data.message || 'Something went wrong.');
        notify('success', data.message || 'Done.');
        setTimeout(function () { window.location.reload(); }, 2000);
      } catch (err) {
        notify('error', err.message);
        setBusy(btn, false);
      }
    });
  }

  const refreshBtn = document.getElementById('refreshCurrentTerm');
  wire(refreshBtn, 'Refreshing…', function () { return refreshBtn.dataset.url; });

  const runBtn = document.getElementById('runTermUpdateNow');
  wire(runBtn, 'Running update…', function () { return runBtn.dataset.url; });

  const forceSel = document.getElementById('forceCurrentTermSelect');
  const forceBtn = document.getElementById('forceSetCurrentBtn');
  if (forceSel && forceBtn) {
    forceSel.addEventListener('change', function () { forceBtn.disabled = !forceSel.value; });
    wire(forceBtn, 'Setting…',
      function () { return forceSel.value ? forceBtn.dataset.url.replace(':id', encodeURIComponent(forceSel.value)) : ''; },
      function () {
        const opt = forceSel.options[forceSel.selectedIndex];
        const name = opt ? (opt.dataset.label || '') : '';
        return window.spConfirm({
          level: 'strong', title: 'Make ' + name + ' the current term?', confirmText: 'Force current term',
          summary: [['Term', name], ['Grace period', 'Ignored'], ['Students', 'All synced'], ['Balances', 'Carried forward']],
          note: 'Fees are applied straight away. This is hard to undo.'
        });
      });
  }
});

// Add terms dialog
(function () {
  const dlg = document.getElementById('trmSetup');
  if (!dlg) return;
  const word = @json($periodWord), plural = @json($periodPlural);
  const sum = dlg.querySelector('[data-ssum]');
  const submit = dlg.querySelector('[data-ssubmit]');

  function weeks(a, b) {
    if (!a || !b) return '';
    const d = (new Date(b) - new Date(a)) / 86400000 + 1;
    return d > 0 ? Math.ceil(d / 7) + ' wks' : '';
  }
  function openYear() { return dlg.querySelector('.trm-syear:not([hidden])'); }
  function refresh() {
    dlg.querySelectorAll('[data-srow]').forEach(function (row) {
      const inc = row.querySelector('[data-sinc]');
      if (!inc) return;
      const s = row.querySelector('[data-sstart]'), e = row.querySelector('[data-send]');
      row.classList.toggle('is-off', !inc.checked);
      s.disabled = e.disabled = !inc.checked || inc.disabled;
      e.min = s.value || '';
      row.querySelector('[data-swk]').textContent = inc.checked ? weeks(s.value, e.value) : '';
    });
    const yr = openYear();
    // Each term must start after the one before it ends.
    let prev = null, clash = false;
    if (yr) yr.querySelectorAll('[data-srow]').forEach(function (row) {
      const warn = row.querySelector('[data-swarn]');
      const inc = row.querySelector('[data-sinc]');
      let s = null, e = null;
      if (row.dataset.fixedStart) { s = row.dataset.fixedStart; e = row.dataset.fixedEnd; }
      else if (inc && inc.checked) { s = row.querySelector('[data-sstart]').value; e = row.querySelector('[data-send]').value; }
      let msg = '';
      if (inc && inc.checked && s && e && e <= s) msg = 'It must end after it starts.';
      else if (inc && inc.checked && s && prev && s <= prev.end) msg = 'It starts before ' + prev.type + ' ends.';
      if (warn) { warn.textContent = msg; warn.hidden = !msg; }
      if (msg) clash = true;
      if (s && e) prev = { type: row.dataset.type, end: e };
    });
    const n = yr ? yr.querySelectorAll('[data-sinc]:checked').length : 0;
    sum.textContent = n ? n + ' ' + (n === 1 ? word : plural) + ' will be added to ' + yr.dataset.year + '.' : 'Nothing ticked.';
    submit.disabled = n === 0 || clash;
  }
  function showYear(y) {
    dlg.querySelectorAll('.trm-syear').forEach(function (p) {
      const on = p.dataset.year === String(y);
      p.hidden = !on;
      p.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });
    });
    refresh();
  }

  dlg.querySelectorAll('input[name=setup_year]').forEach(function (r) {
    r.addEventListener('change', function () { showYear(r.value); });
  });
  dlg.addEventListener('input', refresh);
  dlg.addEventListener('change', refresh);
  dlg.querySelectorAll('[data-trm-setup-close]').forEach(function (b) { b.addEventListener('click', function () { dlg.close(); }); });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  document.querySelectorAll('[data-trm-setup]').forEach(function (b) {
    b.addEventListener('click', function () { dlg.showModal(); refresh(); });
  });
  dlg.querySelector('form').addEventListener('submit', function () { submit.classList.add('is-busy'); });

  const checked = dlg.querySelector('input[name=setup_year]:checked');
  if (checked) showYear(checked.value);
  if (@json($setupReopen) || new URLSearchParams(window.location.search).has('setup')) dlg.showModal();
})();
</script>
@endsection
