@extends('layouts/contentNavbarLayout')

@section('title', 'Duty roster')

@section('content')
<style>
  .dty-tabs { display: flex; gap: .4rem; flex-wrap: wrap; margin-bottom: 1rem; }
  .dty-tabs a, .dty-tabs button { display: inline-flex; align-items: center; min-height: 36px; padding: .35rem .9rem; border-radius: 999px; border: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink-2); font-size: .8125rem; font-weight: 600; text-decoration: none; cursor: pointer; }
  .dty-tabs a[aria-current] { background: var(--tk-primary); border-color: var(--tk-primary); color: #fff; }
  .dty-tabs button { border-style: dashed; border-color: var(--tk-primary); background: transparent; color: var(--tk-primary-strong, var(--tk-primary)); }
  .dty-tabs small { font-weight: 400; opacity: .8; margin-left: .35rem; }

  .dty-top { display: flex; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem; }
  .dty-card { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: .8rem; min-width: 0; }
  .dty-card h2 { margin: 0; font-size: 1rem; font-weight: 700; color: var(--tk-ink); }
  .dty-card p { margin: 0; font-size: .875rem; color: var(--tk-ink-2); line-height: 1.5; }
  .dty-now { flex: 2 1 26rem; }
  .dty-fair { flex: 1 1 15rem; }
  .dty-row { display: flex; justify-content: space-between; align-items: baseline; gap: .75rem; flex-wrap: wrap; }
  .dty-row small { font-size: .8125rem; color: var(--tk-ink-2); }
  .dty-team { display: flex; gap: 1.5rem; flex-wrap: wrap; }
  .dty-person { display: flex; align-items: center; gap: .6rem; min-width: 0; }
  .dty-person b { display: block; font-weight: 600; color: var(--tk-ink); }
  .dty-person small { display: block; font-size: .8125rem; color: var(--tk-ink-3); }
  .dty-ava { width: 36px; height: 36px; flex: none; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 600; background: var(--tk-primary-soft, var(--brand-50)); color: var(--tk-primary-strong, var(--tk-primary)); }
  .dty-ava.lead { background: var(--tk-primary); color: #fff; }
  .dty-ava.sm { width: 28px; height: 28px; font-size: .6875rem; }
  .dty-days { display: flex; gap: .35rem; list-style: none; margin: 0; padding: 0; }
  .dty-days li { flex: 1; }
  .dty-days a, .dty-days span { display: block; text-align: center; padding: .45rem 0; border-radius: 8px; font-size: .75rem; font-weight: 600; background: var(--tk-surface-2); color: var(--tk-ink-3); text-decoration: none; }
  .dty-days .sent { background: var(--tk-ok-soft, var(--tk-surface-2)); color: var(--tk-ok); }
  .dty-days .miss { background: var(--tk-warn-soft); color: var(--tk-warn); }
  .dty-days .today { outline: 2px solid var(--tk-primary); color: var(--tk-primary-strong, var(--tk-primary)); background: var(--tk-primary-soft, var(--brand-50)); }
  .dty-handover { font-size: .8125rem; color: var(--tk-ink-2); }
  .dty-fair ul { list-style: none; margin: 0; padding: 0; font-size: .8125rem; color: var(--tk-ink-2); display: flex; flex-direction: column; gap: .3rem; }

  .dty-wrap { overflow-x: auto; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .dty-table { width: 100%; min-width: 44rem; border-collapse: collapse; }
  .dty-table th, .dty-table td { padding: .6rem 1rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; font-size: .875rem; text-align: left; }
  .dty-table thead th { background: var(--tk-surface-2); font-size: .75rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .dty-table tbody tr:last-child > * { border-bottom: 0; }
  .dty-table tbody th { font-weight: 600; color: var(--tk-ink); white-space: nowrap; }
  .dty-table tbody th small { display: block; font-weight: 400; font-size: .75rem; color: var(--tk-ink-3); }
  .dty-table tr.is-now { background: var(--tk-primary-soft, var(--brand-50)); }
  .dty-table tr:target { outline: 2px solid var(--tk-primary); outline-offset: -2px; }
  .dty-table .dty-person b { font-weight: 500; white-space: nowrap; }
  .dty-table .act { text-align: right; white-space: nowrap; }
  .dty-gap { color: var(--tk-warn); font-weight: 500; }
  .dty-tag { display: inline-flex; align-items: center; gap: .3rem; padding: .15rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 500; white-space: nowrap; }
  .dty-tag.ok { color: var(--tk-ok); background: var(--tk-ok-soft, transparent); }
  .dty-tag.warn { color: var(--tk-warn); background: var(--tk-warn-soft); }
  .dty-tag.now { color: var(--tk-primary-strong, var(--tk-primary)); font-weight: 600; }
  .dty-tag.muted { color: var(--tk-ink-3); }
  .dty-link { background: none; border: 0; padding: .4rem .5rem; min-height: 36px; color: var(--tk-primary-strong, var(--tk-primary)); font-size: .8125rem; font-weight: 500; cursor: pointer; text-decoration: none; }
  .dty-link:hover { text-decoration: underline; }

  .dty-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; border: 0; border-radius: 14px; padding: 0; width: min(34rem, calc(100vw - 2rem)); max-height: calc(100vh - 2rem); background: var(--tk-raised, var(--tk-surface)); color: var(--tk-ink); box-shadow: 0 16px 40px rgba(17,24,39,.22); }
  .dty-dialog::backdrop { background: rgba(17,24,39,.45); }
  .dty-dialog form { display: flex; flex-direction: column; max-height: calc(100vh - 2rem); }
  .dty-dialog header { padding: 1.1rem 1.4rem .6rem; }
  .dty-dialog h2 { margin: 0; font-size: 1.125rem; font-weight: 700; }
  .dty-dialog header p { margin: .25rem 0 0; font-size: .875rem; color: var(--tk-ink-2); line-height: 1.5; }
  .dty-dialog .body { padding: .5rem 1.4rem 1rem; display: flex; flex-direction: column; gap: 1rem; overflow-y: auto; }
  .dty-dialog footer { padding: .85rem 1.4rem; border-top: 1px solid var(--tk-border); display: flex; justify-content: flex-end; gap: .5rem; }
  .dty-field { display: flex; flex-direction: column; gap: .35rem; font-size: .875rem; font-weight: 500; }
  .dty-field small, .dty-choice small { font-weight: 400; font-size: .8125rem; color: var(--tk-ink-3); }
  .dty-inline { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
  .dty-inline .sp-ctl { width: 6rem; }
  .dty-choice { display: flex; gap: .6rem; align-items: flex-start; font-size: .875rem; line-height: 1.45; }
  .dty-choice input { width: 18px; height: 18px; margin: .1rem 0 0; flex: none; accent-color: var(--tk-primary); }
  .dty-choice span small { display: block; }
  .dty-dialog fieldset { border: 0; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .5rem; }
  .dty-dialog legend { font-size: .875rem; font-weight: 500; padding: 0; margin-bottom: .5rem; }
  .dty-leave { max-height: 11rem; overflow-y: auto; border: 1px solid var(--tk-border); border-radius: 8px; padding: .5rem .75rem; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .35rem .75rem; }
  .dty-sum { background: var(--tk-primary-soft, var(--tk-surface-2)); border-radius: 10px; padding: .7rem .9rem; font-size: .875rem; line-height: 1.5; }

  @media print {
    .layout-menu, .layout-navbar, .content-footer, .sp-head-actions, .dty-tabs, .dty-top, .dty-table .act, .dty-dialog { display: none !important; }
    .dty-wrap { border: 0; overflow: visible; }
    .dty-table { min-width: 0; }
    .dty-table tr.is-now { background: none; }
  }
</style>

@php
  $unit = $type->rotation === 'weekend' ? 'weekend' : 'week';
  $dateRange = fn($s) => $s->from->isSameDay($s->to) ? $s->from->format('j M') : $s->from->format('j M') . ' – ' . $s->to->format('j M');
  $active = $teachers->count();
  $turnsTotal = $turns->count() * $type->per_turn;
  $assigned = $counts->filter()->count();
  $max = $counts->max() ?? 0;
  $min = $counts->min() ?? 0;
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Teachers · Duty" title="Duty roster"
    lede="Who is on duty each {{ $unit }} of the term. {{ $type->has_report ? 'The team on duty writes a short report each day and hands over to the next team at the end of the ' . $unit . '.' : '' }}">
    <x-slot:actions>
      <form method="GET" action="{{ route('duty.index') }}" class="d-flex gap-2 align-items-center">
        <input type="hidden" name="type" value="{{ $type->id }}">
        <label for="dtyTerm" class="small text-muted">Term</label>
        <select id="dtyTerm" name="term" class="sp-ctl" style="width:auto" onchange="this.form.submit()">
          @foreach ($terms as $t)
            <option value="{{ $t->id }}" @selected($term && $t->id === $term->id)>{{ $t->type }} {{ $t->academic_year }}</option>
          @endforeach
        </select>
        <noscript><button class="sp-button sp-quiet">Show</button></noscript>
      </form>
      @if ($turns->isNotEmpty())
        <button type="button" class="sp-button sp-quiet" onclick="window.print()"><i class="bx bx-printer" aria-hidden="true"></i> Print roster</button>
      @endif
      @if ($canEdit && $term && $turns->isNotEmpty())
        <button type="button" class="sp-button sp-go" data-open="dtyFill">Fill the term</button>
      @endif
    </x-slot:actions>
  </x-sp.page-header>

  <nav class="dty-tabs" aria-label="Duties">
    @foreach ($types as $t)
      <a href="{{ route('duty.index', ['type' => $t->id, 'term' => $term?->id]) }}" @if ($t->id === $type->id) aria-current="page" @endif>
        {{ $t->name }}<small>{{ $t->rotation === 'weekend' ? 'weekends' : 'weekly' }}</small>
      </a>
    @endforeach
    @if ($canEdit)
      <button type="button" data-open="dtyAdd">+ Add a duty</button>
    @endif
  </nav>

  @if (!$term)
    <x-sp.box title="Terms">
      <x-sp.empty icon="bx-calendar" title="No term set up yet"
        text="Duty runs inside terms. Add this year’s terms first, then come back to fill the roster.">
        <a href="{{ url('/terms') }}" class="sp-button sp-go">Go to Terms</a>
      </x-sp.empty>
    </x-sp.box>
  @else

  <div class="dty-top">
    <section class="dty-card dty-now" aria-labelledby="dtyNowH">
      @if ($now)
        <div class="dty-row"><h2 id="dtyNowH">On duty this {{ $unit }}</h2><small>{{ ucfirst($unit) }} {{ $now->n }} · {{ $dateRange($now) }}</small></div>
        @if ($now->team->isEmpty())
          <p class="dty-gap">Nobody is set for this {{ $unit }}.@if ($canEdit) Use Swap in the table below, or Fill the term.@endif</p>
        @else
          <div class="dty-team">
            @foreach ($now->team as $p)
              <div class="dty-person"><span class="dty-ava {{ $p->lead ? 'lead' : '' }}" aria-hidden="true">{{ $p->initials }}</span><span><b>{{ $p->name }}</b><small>{{ $p->lead ? 'Lead' : 'Assisting' }}{{ $p->phone ? ' · ' . $p->phone : '' }}</small></span></div>
            @endforeach
          </div>
        @endif
        @if ($type->has_report)
          <ul class="dty-days" aria-label="Reports this {{ $unit }}">
            @foreach ($now->days as $d)
              @php
                $isToday = $d->isToday();
                $sentDay = $now->sent->contains($d->toDateString());
                $cls = $sentDay ? 'sent' : ($isToday ? 'today' : ($d->isPast() ? 'miss' : ''));
                $label = $d->format('D') . ($sentDay ? ' ✓' : ($isToday ? ' · today' : ''));
              @endphp
              <li>
                @if ($d->lte(now()))
                  <a class="{{ $cls }}" href="{{ route('duty.report', ['type' => $type->id, 'date' => $d->toDateString()]) }}" @if ($isToday) aria-current="date" @endif>{{ $label }}</a>
                @else
                  <span>{{ $label }}</span>
                @endif
              </li>
            @endforeach
          </ul>
          <div class="d-flex gap-3 flex-wrap align-items-center">
            @if ($todayOpen)
              <a class="sp-button sp-go" href="{{ route('duty.report', ['type' => $type->id, 'date' => now()->toDateString()]) }}">Write today’s report</a>
            @endif
            @if ($handover)
              <span class="dty-handover">Last {{ $unit }}’s handover: “{{ \Illuminate\Support\Str::limit($handover, 160) }}”</span>
            @endif
          </div>
        @endif
      @elseif ($next)
        <div class="dty-row"><h2 id="dtyNowH">Next on duty</h2><small>{{ ucfirst($unit) }} {{ $next->n }} · {{ $dateRange($next) }}</small></div>
        @if ($next->team->isEmpty())
          <p>Nobody is set yet.@if ($canEdit) Use “Fill the term” to hand out turns.@endif</p>
        @else
          <div class="dty-team">
            @foreach ($next->team as $p)
              <div class="dty-person"><span class="dty-ava {{ $p->lead ? 'lead' : '' }}" aria-hidden="true">{{ $p->initials }}</span><span><b>{{ $p->name }}</b><small>{{ $p->lead ? 'Lead' : 'Assisting' }}</small></span></div>
            @endforeach
          </div>
        @endif
      @else
        <h2 id="dtyNowH">This term is over</h2>
        <p>{{ $term->type }} {{ $term->academic_year }} ended on {{ \Carbon\Carbon::parse($term->end_date)->format('j F Y') }}. Pick another term above.</p>
      @endif
    </section>

    <section class="dty-card dty-fair" aria-labelledby="dtyFairH">
      <h2 id="dtyFairH">Fair turns</h2>
      @if ($assigned === 0)
        <p>No turns handed out yet. {{ $turns->count() }} {{ \Illuminate\Support\Str::plural($unit, $turns->count()) }} × {{ $type->per_turn }} = {{ $turnsTotal }} turns for {{ $active }} active teachers.</p>
      @else
        <p><b>{{ $assigned }} of {{ $active }} teachers</b> have a turn this term{{ $max === $min ? ', ' . $max . ' each' : ', ' . $min . ' to ' . $max . ' each' }}.</p>
        <ul>
          @if ($assigned < $active)<li>{{ $active - $assigned }} {{ \Illuminate\Support\Str::plural('teacher', $active - $assigned) }} with no turn.</li>@endif
          @if ($emptyTurns)<li class="dty-gap">{{ $emptyTurns }} {{ \Illuminate\Support\Str::plural($unit, $emptyTurns) }} still need someone.</li>@endif
          @if ($missingWeeks && $type->has_report)<li>{{ $missingWeeks }} {{ \Illuminate\Support\Str::plural($unit, $missingWeeks) }} with a missing report.</li>@endif
          @if ($next && $next->team->isNotEmpty())<li>Next: {{ $next->team->pluck('name')->implode(' and ') }} get a reminder before their {{ $unit }} starts.</li>@endif
        </ul>
      @endif
    </section>
  </div>

  <section aria-labelledby="dtyTermH">
    <div class="dty-row mb-2">
      <h2 id="dtyTermH" class="m-0" style="font-size:1.125rem;font-weight:700">{{ $type->name }} · {{ $term->type }} {{ $term->academic_year }} · {{ $turns->count() }} {{ \Illuminate\Support\Str::plural($unit, $turns->count()) }}</h2>
      <small>{{ \Carbon\Carbon::parse($term->start_date)->format('j F') }} – {{ \Carbon\Carbon::parse($term->end_date)->format('j F Y') }}</small>
    </div>
    <div class="dty-wrap">
      <table class="dty-table">
        <thead>
          <tr>
            <th scope="col" style="width:17%">{{ ucfirst($unit) }}</th>
            <th scope="col" style="width:27%">Lead</th>
            <th scope="col" style="width:27%">Assisting</th>
            <th scope="col" style="width:19%">{{ $type->has_report ? 'Reports' : '' }}</th>
            <th scope="col" style="width:10%"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($turns as $s)
            @php $lead = $s->team->firstWhere('lead', true); $rest = $s->team->where('lead', false); @endphp
            <tr id="turn-{{ $s->key }}" class="{{ $s->state === 'now' ? 'is-now' : '' }}">
              <th scope="row">{{ ucfirst($unit) }} {{ $s->n }}<small>{{ $dateRange($s) }}</small></th>
              <td>
                @if ($lead)
                  <div class="dty-person"><span class="dty-ava sm" aria-hidden="true">{{ $lead->initials }}</span><b>{{ $lead->name }}</b>@if (!$lead->active)<span class="dty-tag warn">left</span>@endif</div>
                @else
                  <span class="dty-gap">Needs someone</span>
                @endif
              </td>
              <td>
                @forelse ($rest as $p)
                  <div class="dty-person"><span class="dty-ava sm" aria-hidden="true">{{ $p->initials }}</span><b>{{ $p->name }}</b>@if (!$p->active)<span class="dty-tag warn">left</span>@endif</div>
                @empty
                  <span class="text-muted">—</span>
                @endforelse
              </td>
              <td>
                @if ($type->has_report)
                  @if ($s->state === 'future')
                    <span class="dty-tag muted">Not started</span>
                  @elseif ($s->state === 'now')
                    <span class="dty-tag now">This {{ $unit }} · {{ $s->done }} of {{ $s->days->count() }} so far</span>
                  @elseif ($s->missing->isEmpty())
                    <span class="dty-tag ok"><i class="bx bx-check" aria-hidden="true"></i> {{ $s->done }} of {{ $s->days->count() }} reports</span>
                  @else
                    <span class="dty-tag warn">{{ $s->done }} of {{ $s->days->count() }} · {{ $s->missing->implode(', ') }} missing</span>
                  @endif
                @endif
              </td>
              <td class="act">
                @if ($type->has_report && $s->state !== 'future')
                  <a class="dty-link" href="{{ route('duty.report', ['type' => $type->id, 'date' => ($s->state === 'now' ? now()->min($s->to) : $s->from)->toDateString()]) }}">Reports</a>
                @endif
                @if ($canEdit && $s->state !== 'past')
                  <button type="button" class="dty-link" data-swap="{{ $s->key }}" data-label="{{ ucfirst($unit) }} {{ $s->n }} · {{ $dateRange($s) }}" data-team="{{ $s->team->pluck('id')->implode(',') }}">{{ $s->team->isEmpty() ? 'Set' : 'Swap' }}</button>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
  @endif
</div>

@if ($canEdit && $term)
  {{-- Fill the term --}}
  <dialog class="dty-dialog sp-dialog" id="dtyFill" aria-labelledby="dtyFillH">
    <form method="POST" action="{{ route('duty.fill') }}">
      @csrf
      <input type="hidden" name="type" value="{{ $type->id }}">
      <input type="hidden" name="term" value="{{ $term->id }}">
      <header>
        <h2 id="dtyFillH">Fill {{ $term->type }} {{ $term->academic_year }}</h2>
        <p>{{ $turns->count() }} {{ \Illuminate\Support\Str::plural($unit, $turns->count()) }} of {{ $type->name }}. Teachers take turns in order, so everyone gets the same number.</p>
      </header>
      <div class="body">
        <div class="dty-inline">
          <label for="dtyPer" class="dty-field" style="flex-direction:row">Teachers on duty each {{ $unit }}</label>
          <input id="dtyPer" type="number" name="per_turn" min="1" max="6" value="{{ $type->per_turn }}" class="sp-ctl" data-sum>
        </div>
        <fieldset>
          <legend>Order</legend>
          <label class="dty-choice"><input type="radio" name="order" value="continue" checked><span>Carry on from last term<small>Starts after whoever was last on this duty</small></span></label>
          <label class="dty-choice"><input type="radio" name="order" value="alpha"><span>Alphabetical</span></label>
          <label class="dty-choice"><input type="radio" name="order" value="mix"><span>Mix them up</span></label>
        </fieldset>
        <fieldset>
          <legend>Leave out <small class="text-muted fw-normal">(head teacher, DOS, anyone on leave)</small></legend>
          <div class="dty-leave">
            @foreach ($teachers as $t)
              <label class="dty-choice"><input type="checkbox" name="leave_out[]" value="{{ $t->id }}" data-sum><span>{{ $t->name }}</span></label>
            @endforeach
          </div>
        </fieldset>
        <label class="dty-choice"><input type="checkbox" name="keep" value="1" checked><span>Keep {{ $unit }}s already set<small>Only empty {{ $unit }}s are filled</small></span></label>
        <div class="dty-sum" id="dtySum" data-turns="{{ $turns->count() }}" data-active="{{ $active }}" data-unit="{{ $unit }}" aria-live="polite"></div>
        <p class="small text-muted m-0">Each team gets a text and an in-app reminder a few days before their {{ $unit }} starts.</p>
      </div>
      <footer>
        <button type="button" class="sp-button sp-quiet" data-close>Cancel</button>
        <button type="submit" class="sp-button sp-go">Fill the term</button>
      </footer>
    </form>
  </dialog>

  {{-- Swap / set one turn --}}
  <dialog class="dty-dialog sp-dialog" id="dtySwap" aria-labelledby="dtySwapH">
    <form method="POST" action="{{ route('duty.turn') }}">
      @csrf
      <input type="hidden" name="type" value="{{ $type->id }}">
      <input type="hidden" name="term" value="{{ $term->id }}">
      <input type="hidden" name="starts_on" id="dtySwapKey">
      <header>
        <h2 id="dtySwapH">Who is on duty</h2>
        <p id="dtySwapLabel"></p>
      </header>
      <div class="body">
        @for ($i = 0; $i < $type->per_turn; $i++)
          <label class="dty-field">{{ $i === 0 ? 'Lead' : 'Assisting' }}
            <select name="teachers[]" class="sp-ctl" data-slot="{{ $i }}">
              <option value="">— Nobody —</option>
              @foreach ($teachers as $t)
                <option value="{{ $t->id }}">{{ $t->name }} ({{ $counts[$t->id] ?? 0 }} this term)</option>
              @endforeach
            </select>
          </label>
        @endfor
        <p class="small text-muted m-0">The number after each name is how many turns they already have this term.</p>
      </div>
      <footer>
        <button type="button" class="sp-button sp-quiet" data-close>Cancel</button>
        <button type="submit" class="sp-button sp-go">Save</button>
      </footer>
    </form>
  </dialog>
@endif

@if ($canEdit)
  {{-- Add a duty --}}
  <dialog class="dty-dialog sp-dialog" id="dtyAdd" aria-labelledby="dtyAddH">
    <form method="POST" action="{{ route('duty.types.add') }}">
      @csrf
      <input type="hidden" name="term" value="{{ $term?->id }}">
      <header>
        <h2 id="dtyAddH">Add a duty</h2>
        <p>For example Weekend duty, Evening prep, Games or Dining hall. Each duty has its own roster.</p>
      </header>
      <div class="body">
        <label class="dty-field">Name<input type="text" name="name" class="sp-ctl" maxlength="60" required placeholder="e.g. Weekend duty"></label>
        <fieldset>
          <legend>When it runs</legend>
          <label class="dty-choice"><input type="radio" name="rotation" value="weekly" checked><span>Weekly, Monday to Friday</span></label>
          <label class="dty-choice"><input type="radio" name="rotation" value="weekend"><span>Weekends, Saturday and Sunday</span></label>
        </fieldset>
        <div class="dty-inline">
          <label for="dtyAddPer" class="dty-field" style="flex-direction:row">Teachers each turn</label>
          <input id="dtyAddPer" type="number" name="per_turn" min="1" max="6" value="2" class="sp-ctl">
        </div>
        <input type="hidden" name="has_report" value="0">
        <label class="dty-choice"><input type="checkbox" name="has_report" value="1" checked><span>The team writes a daily report</span></label>
      </div>
      <footer>
        <button type="button" class="sp-button sp-quiet" data-close>Cancel</button>
        <button type="submit" class="sp-button sp-go">Add duty</button>
      </footer>
    </form>
  </dialog>
@endif

<script>
  (function () {
    document.querySelectorAll('[data-open]').forEach(function (b) {
      b.addEventListener('click', function () { var d = document.getElementById(b.dataset.open); if (d && d.showModal) d.showModal(); });
    });
    document.querySelectorAll('.dty-dialog').forEach(function (d) {
      d.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', function () { d.close(); }); });
      d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
    });

    var swap = document.getElementById('dtySwap');
    document.querySelectorAll('[data-swap]').forEach(function (b) {
      b.addEventListener('click', function () {
        document.getElementById('dtySwapKey').value = b.dataset.swap;
        document.getElementById('dtySwapLabel').textContent = b.dataset.label;
        var team = b.dataset.team ? b.dataset.team.split(',') : [];
        swap.querySelectorAll('select[data-slot]').forEach(function (s) { s.value = team[+s.dataset.slot] || ''; });
        swap.showModal();
      });
    });

    var sum = document.getElementById('dtySum');
    if (sum) {
      var form = sum.closest('form');
      var update = function () {
        var per = Math.max(1, parseInt(form.per_turn.value, 10) || 1);
        var out = form.querySelectorAll('input[name="leave_out[]"]:checked').length;
        var people = +sum.dataset.active - out, turns = +sum.dataset.turns, slots = turns * per, unit = sum.dataset.unit;
        if (people <= 0) { sum.textContent = 'Nobody is left to take turns.'; return; }
        var each = Math.floor(slots / people), extra = slots % people;
        sum.innerHTML = '<b>' + turns + ' ' + unit + 's × ' + per + ' = ' + slots + ' turns for ' + people + ' teachers.</b> ' +
          (each === 0 ? (slots + ' of them get 1 ' + unit + '; the rest get none this term.')
            : extra === 0 ? ('Everyone gets ' + each + ' ' + unit + (each === 1 ? '' : 's') + '.')
            : (extra + ' get ' + (each + 1) + ', the rest get ' + each + '.'));
      };
      form.addEventListener('input', update);
      update();
    }
  })();
</script>
@endsection
