{{-- Start a plan with details, or edit a running plan's details. One page for both. --}}
@extends('layouts/contentNavbarLayout')
@php
  $editing = $plan !== null;
  $name = $student ? trim($student->first_name . ' ' . $student->surname) : null;
  $title = $editing ? 'Plan details for ' . \Illuminate\Support\Str::title(mb_strtolower($name)) : 'Start a plan with details';
  $pct = fn ($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
  $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->toDateString() : '';
  // Ticked: what was posted back after an error, else what the plan holds (by key, or by label for old free-text entries).
  $ticked = function ($field, $key, $label) use ($plan) {
    if (old('_token')) return in_array($key, old($field, []), true);
    return collect($plan?->{$field} ?? [])->contains(fn ($v) => $v === $key || strcasecmp((string) $v, $label) === 0);
  };
  $legacy = fn ($field, $list) => collect($plan?->{$field} ?? [])->reject(fn ($v) => array_key_exists($v, $list) || in_array(mb_strtolower((string) $v), array_map('mb_strtolower', $list), true))->values();
  $methods = ['phone' => 'Phone call', 'meeting' => 'Meeting at school', 'home_visit' => 'Home visit', 'letter' => 'Letter', 'email' => 'Email'];
@endphp
@section('title', $title)

@section('vendor-style')
  @include('content.attendance._styles')
  <style>
    .pf { display: grid; grid-template-columns: 380px minmax(0, 1fr); gap: 1rem; align-items: start; }
    @media (max-width: 1100px) { .pf { grid-template-columns: 1fr; } }
    .pf-left { position: sticky; top: 1rem; padding: 1.1rem; display: flex; flex-direction: column; gap: .9rem; }
    @media (max-width: 1100px) { .pf-left { position: static; } }
    .pf-right { display: flex; flex-direction: column; gap: 1rem; min-width: 0; }
    .pf-two { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .pf-three { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: .75rem; }
    .pf-guard { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .75rem; align-items: start; }
    .pf-guard .wide { grid-column: 1 / -1; }
    @media (max-width: 900px) { .pf-two, .pf-three { grid-template-columns: 1fr; } }
    .pf .at-card.pad { padding: 1rem 1.1rem; }
    .pf h2 { margin: 0; font-size: .9375rem; font-weight: 700; color: var(--tk-ink); }
    .pf h2 small { font-weight: 500; font-size: .8125rem; color: var(--tk-ink-3); margin-left: .35rem; }
    .pf .hint { margin: .15rem 0 .65rem; font-size: .8125rem; color: var(--tk-ink-3); }
    .pf label.f { display: flex; flex-direction: column; gap: .3rem; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-2); margin: 0; }
    .pf label.f .opt { font-weight: 400; color: var(--tk-ink-3); }
    .pf .err { font-size: .8125rem; color: var(--tk-bad); font-weight: 500; }
    .pf .chips { display: flex; flex-wrap: wrap; gap: .4rem; border: 0; margin: 0; padding: 0; min-width: 0; }
    .pf .chips input { position: absolute; opacity: 0; pointer-events: none; }
    .pf .chips label { display: inline-flex; align-items: center; gap: .35rem; height: 32px; padding: 0 .75rem; border-radius: 99px; border: 1px solid var(--tk-border-strong); background: var(--tk-surface); color: var(--tk-ink-2); font-size: .8125rem; font-weight: 600; cursor: pointer; user-select: none; transition: background-color 120ms ease, border-color 120ms ease, color 120ms ease; }
    .pf .chips label:hover { color: var(--tk-ink); }
    .pf .chips input:checked + label { background: var(--tk-primary-soft); border-color: var(--tk-primary); color: var(--tk-primary); }
    .pf .chips input:checked + label::before { content: "\2713"; font-size: .75rem; }
    .pf .chips input:focus-visible + label { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
    .pf-bar { position: sticky; bottom: 0; z-index: 6; margin-top: 1rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; padding: .75rem 1.1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius) var(--tk-radius) 0 0; background: var(--tk-surface); box-shadow: 0 -8px 24px rgba(15, 23, 42, .08); }
    .pf-bar span { font-size: .8125rem; color: var(--tk-ink-2); }
  </style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
<div class="sp-page at">
  <x-sp.page-header :title="$title">
    <p class="sp-lede">
      <a href="{{ $editing ? route('attendance.plans.show', $plan->id) : route('attendance.plans.index') }}">{{ $editing ? 'Back to the plan' : 'Attendance plans' }}</a> ·
      {{ $editing ? 'Change anything below; changes are kept in the plan\'s history.' : 'Only the left column is needed. Fill in the rest now or come back to it; nothing is pre-filled.' }}
    </p>
  </x-sp.page-header>

  @if ($errors->any())
    <div class="at-note is-warn" role="alert"><i class="bx bx-error" aria-hidden="true"></i><div><strong>Check the highlighted answers.</strong><p>{{ $errors->first() }}</p></div></div>
  @endif

  <form method="POST" action="{{ $editing ? route('attendance.plans.update-details', $plan->id) : route('attendance.plans.store') }}" class="pf-form" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="pf">
      <section class="at-card pf-left" aria-labelledby="pf-plan">
        <h2 id="pf-plan">The plan</h2>
        @if ($editing)
          <div><div class="at-lbl" style="margin: 0">Student</div><strong>{{ $name }}</strong></div>
        @else
          <label class="f">Student
            <select class="sp-ctl" name="student_id" id="pfStudent" required>
              <option value="">Pick a student…</option>
              @foreach ($students as $cls => $list)
                <optgroup label="{{ $cls }}">
                  @foreach ($list as $s)<option value="{{ $s->id }}" @selected((int) old('student_id', $student?->id) === $s->id)>{{ trim($s->first_name . ' ' . $s->surname) }}{{ $s->student_code ? ' · ' . $s->student_code : '' }}</option>@endforeach
                </optgroup>
              @endforeach
            </select>
            @error('student_id')<span class="err">{{ $message }}</span>@enderror
          </label>
        @endif
        <div class="at-rec {{ $record && $record['rate'] !== null && $record['rate'] < 90 ? 'bad' : '' }}" id="pfRecord" role="status" @if (!$record) hidden @endif
          style="padding: .6rem .75rem; border-radius: 10px; font-size: .8125rem; background: {{ $record && $record['rate'] !== null && $record['rate'] < 90 ? 'var(--tk-bad-soft)' : 'var(--tk-surface-2)' }}">
          @if ($record){{ $record['term'] }} so far: in school {{ $record['in'] }} of {{ $record['of'] }} {{ \Illuminate\Support\Str::plural('day', $record['of']) }}{{ $record['rate'] !== null ? ' (' . $pct($record['rate']) . '%)' : '' }}. Absent {{ $record['absent'] }}, late {{ $record['late'] }}.{{ $record['lastAway'] ? ' Last absent ' . $record['lastAway']->format('l j F') . '.' : '' }}@endif
        </div>
        <label class="f">Goal
          <select class="sp-ctl" name="target">
            @foreach ($goals as $t => $label)<option value="{{ $t }}" @selected((int) old('target', $plan ? round((float) $plan->target_attendance_rate) : 90) === $t)>{{ $label }}</option>@endforeach
          </select>
        </label>
        <div class="pf-two" style="gap: .6rem">
          <label class="f">Look again on
            <input class="sp-ctl" type="date" name="next_review_date" @unless ($editing) required min="{{ now()->addDay()->toDateString() }}" @endunless value="{{ old('next_review_date', $plan ? $date($plan->next_review_date) : now()->addDays(14)->toDateString()) }}">
            @error('next_review_date')<span class="err">{{ $message }}</span>@enderror
          </label>
          <label class="f">Plan ends on <span class="opt">optional</span>
            <input class="sp-ctl" type="date" name="end_date" min="{{ now()->toDateString() }}" value="{{ old('end_date', $plan ? $date($plan->end_date) : '') }}">
            @error('end_date')<span class="err">{{ $message }}</span>@enderror
          </label>
        </div>
        <label class="f">Why are we starting it?
          <textarea class="sp-ctl @error('why') is-bad @enderror" name="why" rows="3" maxlength="2000" @unless ($editing) required @endunless placeholder="e.g. Misses Mondays; lives far and walks alone">{{ old('why', $plan?->issues_identified) }}</textarea>
          @error('why')<span class="err">{{ $message }}</span>@enderror
        </label>
        <label class="f">Who follows up
          <input class="sp-ctl" name="owner" list="pfStaff" maxlength="120" value="{{ old('owner', $editing ? ($owner ?? '') : auth()->user()->name) }}" placeholder="A name, or Class teacher">
          <datalist id="pfStaff"><option value="Class teacher"></option>@foreach ($staff as $s)<option value="{{ $s }}"></option>@endforeach</datalist>
        </label>
        <label class="f">Kind of plan
          <select class="sp-ctl" name="plan_type">
            @foreach ($planTypes as $k => $label)<option value="{{ $k }}" @selected(old('plan_type', $plan?->plan_type ?? 'improvement') === $k)>{{ $label }}</option>@endforeach
          </select>
        </label>
      </section>

      <div class="pf-right">
        <div class="pf-two">
          @foreach ([['strategies', "What we'll do", $strategies], ['support_required', 'Support needed', $supportTypes]] as [$field, $heading, $list])
            <section class="at-card pad" aria-labelledby="pf-{{ $field }}">
              <h2 id="pf-{{ $field }}">{{ $heading }} <small class="js-count" data-for="{{ $field }}"></small></h2>
              <p class="hint">Tick all that apply.</p>
              <fieldset class="chips" aria-labelledby="pf-{{ $field }}">
                @foreach ($list as $k => $label)
                  <input type="checkbox" id="pf-{{ $field }}-{{ $k }}" name="{{ $field }}[]" value="{{ $k }}" @checked($ticked($field, $k, $label))>
                  <label for="pf-{{ $field }}-{{ $k }}">{{ $label }}</label>
                @endforeach
                @foreach ($legacy($field, $list) as $i => $v)
                  {{-- Saved by the old form in its own words: kept ticked so saving doesn't drop it. --}}
                  <input type="checkbox" id="pf-{{ $field }}-old{{ $i }}" name="{{ $field }}[]" value="{{ $v }}" @checked(!old('_token') || in_array($v, old($field, []), true))>
                  <label for="pf-{{ $field }}-old{{ $i }}">{{ $v }}</label>
                @endforeach
              </fieldset>
            </section>
          @endforeach
        </div>

        <section class="at-card pad" aria-labelledby="pf-guardian">
          <h2 id="pf-guardian" style="margin-bottom: .65rem">The guardian</h2>
          <div class="pf-guard">
            <label class="f">Contacted by
              <select class="sp-ctl" name="contact_method">
                <option value="">Not yet</option>
                @foreach ($methods as $k => $label)<option value="{{ $k }}" @selected(old('contact_method', $plan?->contact_method) === $k)>{{ $label }}</option>@endforeach
              </select>
            </label>
            <label class="f">On
              <input class="sp-ctl" type="date" name="contact_date" max="{{ now()->toDateString() }}" value="{{ old('contact_date', $plan ? $date($plan->contact_date) : '') }}">
              @error('contact_date')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label class="f wide">How the guardian will help
              <input class="sp-ctl" name="parent_involvement" maxlength="2000" value="{{ old('parent_involvement', $detail['parent_involvement'] ?? '') }}" placeholder="e.g. Will call the class teacher on any day the student stays home">
            </label>
          </div>
        </section>

        <section class="at-card pad" aria-labelledby="pf-understand">
          <h2 id="pf-understand" style="margin-bottom: .65rem">Understanding it</h2>
          <div class="pf-three">
            @foreach (['root_causes' => ['What seems to be behind it', 'e.g. Helps at the family stall on market days'], 'barriers_to_attendance' => ['What gets in the way', 'e.g. Lives 6 km away, no transport when it rains'], 'success_criteria' => ['What success looks like', 'e.g. No Monday absences for four weeks']] as $field => [$label, $hint])
              <label class="f">{{ $label }}
                <textarea class="sp-ctl" name="{{ $field }}" rows="4" maxlength="2000" placeholder="{{ $hint }}">{{ old($field, $detail[$field] ?? '') }}</textarea>
              </label>
            @endforeach
          </div>
        </section>
      </div>
    </div>

    <div class="pf-bar">
      <span>{{ $editing ? 'Changes to the written parts are kept as a dated note.' : 'In a hurry? The Start a plan box on the plans list asks only the essentials.' }}</span>
      <div style="display: flex; gap: .5rem">
        <a href="{{ $editing ? route('attendance.plans.show', $plan->id) : route('attendance.plans.index') }}" class="sp-button sp-quiet">Cancel</a>
        <button type="submit" class="sp-button sp-go">{{ $editing ? 'Save details' : 'Start plan' }}</button>
      </div>
    </div>
  </form>
</div>
</div>
@endsection

@section('page-script')
<script>
(function () {
  const form = document.querySelector('.pf-form');
  // After a failed save, go to the first answer that needs fixing.
  const firstErr = form.querySelector('.err');
  if (firstErr) {
    const field = firstErr.closest('label')?.querySelector('input, select, textarea');
    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
    (field || firstErr).scrollIntoView({ block: 'center' });
    field?.focus({ preventScroll: true });
  }
  const counts = () => form.querySelectorAll('.js-count').forEach(el => {
    const n = form.querySelectorAll(`input[name="${el.dataset.for}[]"]:checked`).length;
    el.textContent = n ? n + ' ticked' : '';
  });
  form.addEventListener('change', counts); counts();

  let dirty = false;
  form.addEventListener('input', () => dirty = true);
  form.addEventListener('submit', () => dirty = false);
  window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  const pick = document.getElementById('pfStudent'), out = document.getElementById('pfRecord');
  if (!pick) return;
  const url = @json(route('attendance.plans.record', ['student' => '__ID__']));
  pick.addEventListener('change', async () => {
    out.hidden = true;
    if (!pick.value) return;
    try {
      const d = await (await fetch(url.replace('__ID__', pick.value), { headers: { Accept: 'application/json' } })).json(), r = d.record;
      const bad = d.openPlan || (r && r.rate !== null && r.rate < 90);
      out.style.background = bad ? 'var(--tk-bad-soft)' : 'var(--tk-surface-2)';
      if (d.openPlan) { out.innerHTML = 'This student already has a running plan. <a href="' + d.openPlan + '">Open it</a> to add to it instead.'; out.hidden = false; return; }
      if (!r) return;
      const last = r.lastAway ? ' Last absent ' + new Date(r.lastAway).toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' }) + '.' : '';
      out.textContent = r.term + ' so far: in school ' + r.in + ' of ' + r.of + (r.of === 1 ? ' day' : ' days') + (r.rate !== null ? ' (' + Math.round(r.rate * 10) / 10 + '%)' : '') + '. Absent ' + r.absent + ', late ' + r.late + '.' + last;
      out.hidden = false;
    } catch (e) { /* the record is a help, not required */ }
  });
})();
</script>
@endsection
