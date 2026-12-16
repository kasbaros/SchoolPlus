@extends('layouts/contentNavbarLayout')

@section('title', 'Duty report · ' . $date->format('j M Y'))

@section('content')
<style>
  .drp-days { display: flex; gap: .25rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: 10px; padding: .25rem; }
  .drp-days a, .drp-days span { padding: .45rem .75rem; border-radius: 7px; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-3); text-decoration: none; white-space: nowrap; }
  .drp-days a.sent { color: var(--tk-ok); }
  .drp-days a.draft { color: var(--tk-warn); }
  .drp-days a[aria-current] { background: var(--tk-primary); color: #fff; }
  .drp-layout { display: flex; flex-wrap: wrap; gap: 1.25rem; align-items: flex-start; }
  .drp-form { flex: 999 1 32rem; min-width: 0; display: flex; flex-direction: column; gap: 1rem; }
  .drp-side { flex: 1 1 15rem; max-width: 19rem; display: flex; flex-direction: column; gap: 1rem; }
  .drp-sec { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: .85rem; }
  .drp-sec h2 { margin: 0; font-size: 1rem; font-weight: 700; color: var(--tk-ink); }
  .drp-sec .hint { font-size: .8125rem; color: var(--tk-ink-3); }
  .drp-head { display: flex; justify-content: space-between; align-items: baseline; gap: .75rem; flex-wrap: wrap; }
  .drp-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: .75rem; }
  .drp-f { display: flex; flex-direction: column; gap: .35rem; font-size: .8125rem; font-weight: 500; color: var(--tk-ink-2); }
  .drp-f textarea.sp-ctl { min-height: 4.5rem; resize: vertical; }
  .drp-reg { display: flex; gap: .75rem; align-items: flex-start; background: var(--tk-primary-soft, var(--tk-surface-2)); border-radius: 10px; padding: .75rem .9rem; font-size: .875rem; line-height: 1.5; }
  .drp-reg i { font-size: 1.15rem; color: var(--tk-primary-strong, var(--tk-primary)); margin-top: .1rem; }
  .drp-reg span { color: var(--tk-ink-2); }
  .drp-inc { border: 1px solid var(--tk-border); border-radius: 10px; padding: .85rem; display: flex; flex-direction: column; gap: .7rem; }
  .drp-inc-head { display: flex; justify-content: space-between; align-items: center; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-3); }
  .drp-check { display: flex; gap: .55rem; align-items: center; font-size: .875rem; }
  .drp-check input { width: 18px; height: 18px; accent-color: var(--tk-primary); }
  .drp-rate { display: grid; grid-template-columns: repeat(auto-fit, minmax(17rem, 1fr)); gap: .6rem 1.5rem; }
  .drp-rate fieldset { border: 0; margin: 0; padding: 0; display: flex; justify-content: space-between; align-items: center; gap: .5rem; flex-wrap: wrap; }
  .drp-rate legend { float: left; font-size: .875rem; font-weight: 500; padding: 0; margin: 0; color: var(--tk-ink); }
  .drp-seg { display: inline-flex; gap: .3rem; }
  .drp-seg input { position: absolute; opacity: 0; width: 1px; height: 1px; }
  .drp-seg label { min-height: 36px; display: inline-flex; align-items: center; padding: 0 .75rem; border-radius: 8px; border: 1px solid var(--tk-border); font-size: .8125rem; font-weight: 500; color: var(--tk-ink-2); cursor: pointer; }
  .drp-seg input:checked + label { background: var(--tk-primary-soft, var(--brand-50)); border-color: var(--tk-primary); color: var(--tk-primary-strong, var(--tk-primary)); }
  .drp-seg input:focus-visible + label { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .drp-foot { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; justify-content: flex-end; }
  .drp-foot .note { margin-right: auto; font-size: .8125rem; color: var(--tk-ink-2); }
  .drp-side ul { list-style: none; margin: 0; padding: 0; font-size: .8125rem; color: var(--tk-ink-2); display: flex; flex-direction: column; gap: .35rem; line-height: 1.45; }
  .drp-side p { margin: 0; font-size: .8125rem; color: var(--tk-ink-2); line-height: 1.5; }
  .drp-ok { font-size: .75rem; color: var(--tk-ok); }
  .drp-read dt { font-size: .75rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--tk-ink-3); }
  .drp-read dd { margin: .15rem 0 .75rem; font-size: .875rem; color: var(--tk-ink); white-space: pre-line; }
  .drp-urgent { display: inline-block; padding: .1rem .5rem; border-radius: 999px; background: var(--tk-warn-soft); color: var(--tk-warn); font-size: .75rem; font-weight: 600; }
  @media print { .layout-menu, .layout-navbar, .content-footer, .drp-days, .drp-foot, .drp-side, .sp-head-actions { display: none !important; } }
</style>

@php
  $v = fn($k, $d = '') => old($k, $data[$k] ?? $d);
  $g = fn($k) => old('grounds.' . $k, $data['grounds'][$k] ?? '');
  $sent = $report && $report->status === 'submitted';
  $team = $turn ? $turn->team : collect();
  $teamText = $team->map(fn($p) => $p->name . ($p->lead && $team->count() > 1 ? ' (lead)' : ''))->implode(' and ');
  $incidentRows = old('incidents', $incidents ?: [[]]);
  $none = fn($x) => ($x === null || $x === '' ? 'Nothing to report' : $x);
@endphp

<div class="sp-page">
  <p class="mb-2"><a href="{{ route('duty.index', ['type' => $type->id]) }}" class="small">← Duty roster</a></p>

  <x-sp.page-header eyebrow="{{ $type->name }}" title="Duty report · {{ $date->format('l j F') }}"
    lede="{{ $teamText ? $teamText . '. ' : 'Nobody was set for this day. ' }}{{ $canWrite ? 'Note what happened today. A section left empty is saved as “nothing to report”.' : '' }}">
    <x-slot:actions>
      <nav class="drp-days" aria-label="Days this turn">
        @foreach ($days as $d)
          @php $k = $d->toDateString(); $st = $states[$k] ?? null; @endphp
          @if ($d->lte(now()))
            <a href="{{ route('duty.report', ['type' => $type->id, 'date' => $k]) }}" class="{{ $st === 'submitted' ? 'sent' : ($st ? 'draft' : '') }}" @if ($d->isSameDay($date)) aria-current="page" @endif>{{ $d->format('D') }}{{ $st === 'submitted' ? ' ✓' : '' }}</a>
          @else
            <span>{{ $d->format('D') }}</span>
          @endif
        @endforeach
      </nav>
    </x-slot:actions>
  </x-sp.page-header>

  <div class="drp-layout">
  @if ($canWrite)
    <form method="POST" action="{{ route('duty.report.save') }}" class="drp-form" id="drpForm">
      @csrf
      <input type="hidden" name="type" value="{{ $type->id }}">
      <input type="hidden" name="date" value="{{ $date->toDateString() }}">

      <section class="drp-sec" aria-labelledby="drpMorning">
        <h2 id="drpMorning">Morning</h2>
        <div class="drp-grid">
          <label class="drp-f">Assembly started<input type="time" name="assembly_at" class="sp-ctl" value="{{ $v('assembly_at') }}"></label>
          <label class="drp-f">Led by<input type="text" name="assembly_by" class="sp-ctl" maxlength="120" value="{{ $v('assembly_by') }}" placeholder="Name or class"></label>
          <label class="drp-f">Prefects present<input type="text" name="prefects" class="sp-ctl" maxlength="200" value="{{ $v('prefects') }}" placeholder="All, or who was missing"></label>
        </div>
        <div class="drp-reg">
          <i class="bx bx-list-check" aria-hidden="true"></i>
          <div>
            @if ($registers['taken'] === 0)
              <b>No class register taken yet {{ $date->isToday() ? 'today' : 'that day' }}.</b>
              <span class="d-block">Late-comers come straight from the registers, so nobody lists them twice.</span>
            @else
              <b>From the registers: {{ $registers['late'] }} late, {{ $registers['absent'] }} absent</b>
              <span class="d-block">Taken in {{ $registers['taken'] }} of {{ $registers['classes'] }} classes. Late-comers come straight from the registers, so nobody lists them twice.</span>
            @endif
            @if (Route::has('attendance.index'))<a href="{{ route('attendance.index', ['date' => $date->toDateString()]) }}" class="small">See registers</a>@endif
          </div>
        </div>
        <label class="drp-f">What was done about late-comers
          <select name="late_action" class="sp-ctl">
            @foreach (\App\Services\duty\DutyRoster::LATE_ACTIONS as $k => $label)
              <option value="{{ $k }}" @selected($v('late_action') === $k)>{{ $label }}</option>
            @endforeach
          </select>
        </label>
      </section>

      <section class="drp-sec" aria-labelledby="drpInc">
        <div class="drp-head"><h2 id="drpInc">Incidents</h2><span class="hint">Fights, injuries, damage, discipline</span></div>
        <div id="drpIncList" class="d-flex flex-column gap-3">
          @foreach ($incidentRows as $i => $inc)
            <div class="drp-inc" data-inc>
              <div class="drp-inc-head"><span>Incident <span data-n>{{ $loop->iteration }}</span></span><button type="button" class="sp-button sp-quiet sp-sm" data-remove>Remove</button></div>
              <label class="drp-f">What happened<textarea name="incidents[{{ $i }}][what]" class="sp-ctl" rows="2" maxlength="1500" placeholder="Where, when, what happened">{{ $inc['what'] ?? '' }}</textarea></label>
              <div class="drp-grid">
                <label class="drp-f">Learners involved<input type="text" name="incidents[{{ $i }}][who]" class="sp-ctl" maxlength="300" value="{{ $inc['who'] ?? '' }}" placeholder="Names or numbers"></label>
                <label class="drp-f">Action taken<input type="text" name="incidents[{{ $i }}][action]" class="sp-ctl" maxlength="300" value="{{ $inc['action'] ?? '' }}" placeholder="e.g. sent to the deputy"></label>
              </div>
              <label class="drp-check"><input type="checkbox" name="incidents[{{ $i }}][urgent]" value="1" @checked(!empty($inc['urgent']))>The head teacher needs to see this today</label>
            </div>
          @endforeach
        </div>
        <button type="button" class="sp-button sp-quiet align-self-start" id="drpAddInc">+ Add another incident</button>
      </section>

      <section class="drp-sec" aria-labelledby="drpSick">
        <h2 id="drpSick">Sick bay and visitors</h2>
        <div class="drp-grid">
          <label class="drp-f">Learners seen<input type="number" min="0" name="sick_seen" class="sp-ctl" value="{{ $v('sick_seen') }}"></label>
          <label class="drp-f">Sent home<input type="number" min="0" name="sick_home" class="sp-ctl" value="{{ $v('sick_home') }}"></label>
          <label class="drp-f">Visitors<input type="text" name="visitors" class="sp-ctl" maxlength="500" value="{{ $v('visitors') }}" placeholder="Who and why"></label>
        </div>
        <label class="drp-f">Sick bay notes<input type="text" name="sick_notes" class="sp-ctl" maxlength="500" value="{{ $v('sick_notes') }}" placeholder="Supplies running low, learners to follow up"></label>
      </section>

      <section class="drp-sec" aria-labelledby="drpGrounds">
        <h2 id="drpGrounds">School grounds</h2>
        <div class="drp-rate">
          @foreach (\App\Services\duty\DutyRoster::GROUNDS as $gk => $glabel)
            <fieldset>
              <legend>{{ $glabel }}</legend>
              <span class="drp-seg">
                @foreach (\App\Services\duty\DutyRoster::RATINGS as $rk => $rlabel)
                  <input type="radio" id="g-{{ $gk }}-{{ $rk }}" name="grounds[{{ $gk }}]" value="{{ $rk }}" @checked($g($gk) === $rk)><label for="g-{{ $gk }}-{{ $rk }}">{{ $rlabel }}</label>
                @endforeach
              </span>
            </fieldset>
          @endforeach
        </div>
        <label class="drp-f">What needs fixing<input type="text" name="fix" class="sp-ctl" maxlength="500" value="{{ $v('fix') }}" placeholder="e.g. toilet doors, broken window in S2"></label>
      </section>

      <section class="drp-sec" aria-labelledby="drpGen">
        <h2 id="drpGen">Staff and general remarks</h2>
        <label class="drp-f">Teachers absent or late<input type="text" name="staff_absent" class="sp-ctl" maxlength="500" value="{{ $v('staff_absent') }}" placeholder="Names"></label>
        <label class="drp-f">General remarks<textarea name="remarks" class="sp-ctl" rows="3" maxlength="3000" placeholder="Anything else the head teacher should know">{{ $v('remarks') }}</textarea></label>
        @if ($isLastDay)
          <label class="drp-f">Handover to the next team{{ $nextTeam ? ' (' . $nextTeam . ')' : '' }}<textarea name="handover" class="sp-ctl" rows="2" maxlength="1500" placeholder="What the next team should know">{{ $v('handover') }}</textarea></label>
        @endif
      </section>

      <div class="drp-foot">
        <span class="note">
          @if ($sent)
            Sent {{ \Carbon\Carbon::parse($report->submitted_at)->format('D j M, H:i') }}{{ $writer ? ' by ' . $writer : '' }}. You can still correct it until the end of the {{ $type->rotation === 'weekend' ? 'weekend' : 'week' }}.
          @elseif ($report)
            Draft saved {{ \Carbon\Carbon::parse($report->updated_at)->diffForHumans() }}. Not sent yet.
          @else
            Save a draft as you go; send it at the end of the day.
          @endif
        </span>
        @unless ($sent)
          <button type="submit" class="sp-button sp-quiet" name="send" value="0">Save draft</button>
        @endunless
        <button type="submit" class="sp-button sp-go" name="send" value="1">{{ $sent ? 'Save correction' : 'Send today’s report' }}</button>
      </div>
    </form>
  @else
    {{-- Read-only view --}}
    <div class="drp-form">
      @if (!$report)
        <x-sp.box title="No report">
          <x-sp.empty icon="bx-notepad" title="No report for this day"
            text="{{ $closed ?: 'The team on duty hasn’t written one. Only the team on duty, or someone who manages teachers, can write it.' }}" />
        </x-sp.box>
      @else
        <section class="drp-sec">
          <div class="drp-head">
            <h2>{{ $sent ? 'Sent report' : 'Draft (not sent yet)' }}</h2>
            <span class="hint">{{ $writer ? 'By ' . $writer : '' }}{{ $sent ? ' · ' . \Carbon\Carbon::parse($report->submitted_at)->format('D j M, H:i') : '' }}{{ $seenBy ? ' · Seen by ' . $seenBy : '' }}</span>
          </div>
          <dl class="drp-read m-0">
            <dt>Morning</dt>
            <dd>Assembly {{ $data['assembly_at'] ?? '—' }}{{ !empty($data['assembly_by']) ? ', led by ' . $data['assembly_by'] : '' }}. Prefects: {{ $data['prefects'] ?? '—' }}.
Registers: {{ $registers['late'] }} late, {{ $registers['absent'] }} absent. Late-comers: {{ \App\Services\duty\DutyRoster::LATE_ACTIONS[$data['late_action'] ?? ''] ?? '—' }}.</dd>
            <dt>Incidents</dt>
            <dd>
              @forelse ($incidents as $inc)
                <div class="mb-2">@if (!empty($inc['urgent']))<span class="drp-urgent">Head teacher</span> @endif{{ $inc['what'] }}@if ($inc['who'])<br><small>Learners: {{ $inc['who'] }}</small>@endif @if ($inc['action'])<br><small>Action: {{ $inc['action'] }}</small>@endif</div>
              @empty
                Nothing to report
              @endforelse
            </dd>
            <dt>Sick bay and visitors</dt>
            <dd>{{ (int) ($data['sick_seen'] ?? 0) }} seen, {{ (int) ($data['sick_home'] ?? 0) }} sent home.{{ !empty($data['sick_notes']) ? ' ' . $data['sick_notes'] : '' }}
Visitors: {{ $none($data['visitors'] ?? null) }}</dd>
            <dt>School grounds</dt>
            <dd>{{ collect(\App\Services\duty\DutyRoster::GROUNDS)->map(fn($l, $k) => $l . ': ' . (\App\Services\duty\DutyRoster::RATINGS[$data['grounds'][$k] ?? ''] ?? '—'))->implode(' · ') }}{{ !empty($data['fix']) ? "\nTo fix: " . $data['fix'] : '' }}</dd>
            <dt>Staff absent or late</dt>
            <dd>{{ $none($data['staff_absent'] ?? null) }}</dd>
            <dt>General remarks</dt>
            <dd>{{ $none($data['remarks'] ?? null) }}</dd>
            @if (!empty($data['handover']))
              <dt>Handover</dt>
              <dd>{{ $data['handover'] }}</dd>
            @endif
          </dl>
        </section>
      @endif
    </div>
  @endif

    <aside class="drp-side">
      @if ($earlier)
        <section class="drp-sec" aria-labelledby="drpEarlier">
          <h2 id="drpEarlier" style="font-size:.9375rem">{{ \Carbon\Carbon::parse($earlier->report_date)->format('l') }}, already sent</h2>
          <ul>
            <li>Assembly {{ $earlier->data['assembly_at'] ?? '—' }}</li>
            <li>{{ count($earlier->incidents) ? count($earlier->incidents) . ' ' . \Illuminate\Support\Str::plural('incident', count($earlier->incidents)) : 'No incidents' }}</li>
            <li>Sick bay: {{ (int) ($earlier->data['sick_seen'] ?? 0) }} seen, {{ (int) ($earlier->data['sick_home'] ?? 0) }} sent home</li>
            @foreach ($earlier->data['grounds'] ?? [] as $gk => $rating)
              @if ($rating === 'poor')<li>{{ \App\Services\duty\DutyRoster::GROUNDS[$gk] ?? $gk }}: poor</li>@endif
            @endforeach
          </ul>
          @if ($earlier->seen_name)<span class="drp-ok">Seen by {{ $earlier->seen_name }}</span>@endif
        </section>
      @endif
      <section class="drp-sec" aria-labelledby="drpWho">
        <h2 id="drpWho" style="font-size:.9375rem">Who reads it</h2>
        <p>The head teacher and anyone who manages teachers can read each report once it’s sent. Ticking “needs to see this today” on an incident sends them a notice straight away.</p>
      </section>
    </aside>
  </div>
</div>

@if ($canWrite)
<template id="drpIncTpl">
  <div class="drp-inc" data-inc>
    <div class="drp-inc-head"><span>Incident <span data-n></span></span><button type="button" class="sp-button sp-quiet sp-sm" data-remove>Remove</button></div>
    <label class="drp-f">What happened<textarea data-name="what" class="sp-ctl" rows="2" maxlength="1500" placeholder="Where, when, what happened"></textarea></label>
    <div class="drp-grid">
      <label class="drp-f">Learners involved<input type="text" data-name="who" class="sp-ctl" maxlength="300" placeholder="Names or numbers"></label>
      <label class="drp-f">Action taken<input type="text" data-name="action" class="sp-ctl" maxlength="300" placeholder="e.g. sent to the deputy"></label>
    </div>
    <label class="drp-check"><input type="checkbox" data-name="urgent" value="1">The head teacher needs to see this today</label>
  </div>
</template>
<script>
  (function () {
    var list = document.getElementById('drpIncList'), tpl = document.getElementById('drpIncTpl'), seq = list.children.length;
    var renumber = function () {
      list.querySelectorAll('[data-inc]').forEach(function (el, i) { el.querySelector('[data-n]').textContent = i + 1; });
    };
    document.getElementById('drpAddInc').addEventListener('click', function () {
      var node = tpl.content.firstElementChild.cloneNode(true), i = seq++;
      node.querySelectorAll('[data-name]').forEach(function (f) { f.name = 'incidents[' + i + '][' + f.dataset.name + ']'; });
      list.appendChild(node); renumber(); node.querySelector('textarea').focus();
    });
    list.addEventListener('click', function (e) {
      var b = e.target.closest('[data-remove]'); if (!b) return;
      var box = b.closest('[data-inc]');
      if (list.children.length > 1) { box.remove(); } else { box.querySelectorAll('input,textarea').forEach(function (f) { f.type === 'checkbox' ? (f.checked = false) : (f.value = ''); }); }
      renumber();
    });
  })();
</script>
@endif
@endsection
