@extends('layouts/contentNavbarLayout')
@section('title', 'Attendance plans')

@section('vendor-style')
  @include('content.attendance._styles')
@endsection

@php
  $states = [
    'good' => ['Going well', 'ok'], 'behind' => ['Behind the goal', 'bad'], 'review' => ['Time to look again', 'warn'],
    'paused' => ['Paused', 'muted'], 'done' => ['Finished', 'muted'],
  ];
  $canStart = auth()->user()->can('create attendance plans');
  $pct = fn ($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
  $openForm = $startStudent || $errors->any();
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
<div class="sp-page at">

  <x-sp.page-header title="Attendance plans" lede="A plan is for a student who keeps missing school: a goal, a day to look again, and someone who checks on them. Figures come from the class registers.">
    <x-slot:actions>
      @can('manage attendance check-ins')<a href="{{ route('attendance.daily-check-in') }}" class="sp-button sp-quiet">Plan follow-ups</a>@endcan
      @if ($canStart)<button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#startPlan"><i class="bx bx-plus" aria-hidden="true"></i> Start a plan</button>@endif
    </x-slot:actions>
  </x-sp.page-header>

  @if (session('error'))<div class="at-note is-warn" role="alert"><i class="bx bx-error" aria-hidden="true"></i><div><strong>{{ session('error') }}</strong></div></div>@endif

  <nav class="at-tabs" aria-label="Show plans">
    @foreach ($tabs as $k => $label)
      <a href="{{ route('attendance.plans.index', ['show' => $k]) }}" @if ($tab === $k) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$k] }}</span></a>
    @endforeach
  </nav>

  <section class="at-card">
    @if ($rows->isEmpty())
      <x-sp.empty icon="bx-user-check" :title="$counts['all'] ? 'No plans here' : 'No attendance plans yet'"
        :text="$counts['all'] ? 'Try another tab above.' : 'Start one for a student who keeps missing school. It takes a minute.'" />
    @else
      <div class="table-responsive">
      <table class="at-t">
        <thead><tr>
          <th scope="col">Student</th><th scope="col">Goal</th><th scope="col" style="width: 260px">Since the plan started</th>
          <th scope="col">Look again</th><th scope="col">Followed up by</th><th scope="col">How it's going</th>
        </tr></thead>
        <tbody>
        @foreach ($rows as $r)
          @php $f = $r['f']; $p = $r['plan']; $st = $states[$f['state']]; $rate = $f['rate']; @endphp
          <tr>
            <td>
              <a href="{{ route('attendance.plans.show', $p->id) }}" class="at-cls" style="color: var(--tk-ink)">{{ trim($r['student']->first_name . ' ' . $r['student']->surname) }}</a>
              <div class="at-muted" style="font-size: .75rem">{{ $r['class'] }}</div>
            </td>
            <td style="min-width: 170px">{{ $f['goal'] }}</td>
            <td>
              @if ($f['of'])
                <div style="display: flex; justify-content: space-between; font-size: .8125rem"><strong class="num">{{ $f['in'] }} of {{ $f['of'] }} {{ \Illuminate\Support\Str::plural('day', $f['of']) }}</strong><span class="at-muted num">{{ $pct($rate) }}%</span></div>
                <div class="at-prog" role="img" aria-label="{{ $pct($rate) }}% in school; goal {{ $pct($f['target']) }}%">
                  <span class="st-{{ $f['state'] }}" style="width: {{ min(100, $rate) }}%"></span><i style="left: calc({{ min(100, $f['target']) }}% - 1px)"></i>
                </div>
              @else
                <span class="at-muted" style="font-size: .8125rem">No registers since it started</span>
              @endif
            </td>
            <td>
              @if ($f['state'] === 'done')<span class="at-muted">Finished {{ $p->end_date ? \Carbon\Carbon::parse($p->end_date)->format('j M Y') : '' }}</span>
              @elseif ($f['review'])<span @if ($f['state'] === 'review') style="font-weight: 700; color: var(--tk-warn)" @endif>{{ $f['review']->isToday() ? 'Today' : ($f['review']->isPast() ? 'Since ' . $f['review']->format('j M') : $f['review']->format('D j M')) }}</span>
              @else<span class="at-muted">Not set</span>@endif
            </td>
            <td style="white-space: nowrap">{{ $f['owner'] ?? $p->createdBy?->name ?? '–' }}</td>
            <td>
              <span class="at-pill {{ $st[1] }}">{{ $f['state'] === 'done' && $f['of'] ? ($f['met'] ? 'Finished · goal met' : 'Finished · goal not met') : $st[0] }}</span>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
      </div>
      <p class="at-sub" style="padding: .75rem 1.1rem; margin: 0; border-top: 1px solid var(--tk-border)">The line on each bar marks the goal. Days count when the class had a register; late counts as in school, excused days are left out.</p>
    @endif
  </section>

  @if ($canStart && $mightNeed->isNotEmpty())
    <section class="at-card" style="margin-top: 1rem" aria-labelledby="need-h">
      <header><div><h2 id="need-h">Might need a plan</h2><p class="at-sub">Missed 4 or more days this term and have no running plan.</p></div></header>
      <ul class="at-list">
        @foreach ($mightNeed as $w)
          <li>
            <div class="who"><b>{{ $w['name'] }}</b><span>{{ $w['class'] }} · absent {{ $w['absent'] }} of {{ $w['of'] }} days</span></div>
            <a class="sp-button sp-quiet sp-sm" href="{{ route('attendance.plans.index', ['start' => $w['id']]) }}">Start a plan</a>
          </li>
        @endforeach
      </ul>
    </section>
  @endif

</div>
</div>

@if ($canStart)
<div class="modal fade sp-dialog" id="startPlan" tabindex="-1" aria-labelledby="startPlanTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <form method="POST" action="{{ route('attendance.plans.store') }}" id="startForm">
        @csrf
        <div class="modal-header">
          <div>
            <h5 class="modal-title" id="startPlanTitle">Start a plan</h5>
            <p class="text-muted mb-0" style="font-size: .8125rem">Five questions are enough to start. Add more detail now on a full page, or later from the plan.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body" style="display: flex; flex-direction: column; gap: .9rem">
          <div>
            <label class="form-label" for="planStudent">Student</label>
            <select class="sp-ctl" id="planStudent" name="student_id" required>
              <option value="">Pick a student…</option>
              @foreach ($students as $cls => $list)
                <optgroup label="{{ $cls }}">
                  @foreach ($list as $s)
                    <option value="{{ $s->id }}" @selected((int) old('student_id', $startStudent?->id) === $s->id)>{{ trim($s->first_name . ' ' . $s->surname) }}{{ $s->student_code ? ' · ' . $s->student_code : '' }}</option>
                  @endforeach
                </optgroup>
              @endforeach
            </select>
            @error('student_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            <div class="at-rec mt-2" id="planRecord" role="status" @if (!$startRecord) hidden @endif>
              @if ($startRecord)
                {{ $startRecord['term'] }} so far: in school {{ $startRecord['in'] }} of {{ $startRecord['of'] }} {{ \Illuminate\Support\Str::plural('day', $startRecord['of']) }}{{ $startRecord['rate'] !== null ? ' (' . $pct($startRecord['rate']) . '%)' : '' }}. Absent {{ $startRecord['absent'] }}, late {{ $startRecord['late'] }}.{{ $startRecord['lastAway'] ? ' Last absent ' . $startRecord['lastAway']->format('l j F') . '.' : '' }}
              @endif
            </div>
          </div>
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label" for="planGoal">Goal</label>
              <select class="sp-ctl" id="planGoal" name="target">
                @foreach ($goals as $t => $label)<option value="{{ $t }}" @selected((int) old('target', 90) === $t)>{{ $label }}</option>@endforeach
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="planReview">Look again on</label>
              <input class="sp-ctl" type="date" id="planReview" name="next_review_date" required min="{{ now()->addDay()->toDateString() }}" value="{{ old('next_review_date', now()->addDays(14)->toDateString()) }}">
              @error('next_review_date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
          </div>
          <div>
            <label class="form-label" for="planWhy">Why are we starting it?</label>
            <textarea class="sp-ctl" id="planWhy" name="why" rows="3" required maxlength="2000" placeholder="What you know so far, e.g. Misses Mondays; lives far and walks alone">{{ old('why') }}</textarea>
            @error('why')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>
          <div>
            <label class="form-label" for="planOwner">Who follows up</label>
            <input class="sp-ctl" id="planOwner" name="owner" list="planStaff" maxlength="120" value="{{ old('owner', auth()->user()->name) }}" placeholder="A name, or e.g. Class teacher">
            <datalist id="planStaff">
              <option value="Class teacher"></option>
              @foreach ($staff as $name)<option value="{{ $name }}"></option>@endforeach
            </datalist>
          </div>
          <label style="display: flex; gap: .5rem; align-items: center; font-size: .875rem">
            <input type="checkbox" name="parent_contacted" value="1" @checked(old('parent_contacted')) style="width: 16px; height: 16px"> I've spoken to the guardian about it
          </label>
          <a href="{{ route('attendance.plans.create') }}" id="planFull" style="font-size: .875rem; font-weight: 600">Add more detail on a full page: what we'll do, support, guardian, causes</a>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="sp-button sp-go">Start plan</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endif
@endsection

@section('page-script')
<script>
(function () {
  const modal = document.getElementById('startPlan');
  if (!modal) return;
  @if ($openForm)
    document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(modal).show());
  @endif
  const pick = document.getElementById('planStudent'), out = document.getElementById('planRecord');
  // The full page link carries the student already picked.
  const full = document.getElementById('planFull'), fullBase = full.href;
  const syncFull = () => { full.href = pick.value ? fullBase + '?student_id=' + pick.value : fullBase; };
  pick.addEventListener('change', syncFull); syncFull();
  const url = @json(route('attendance.plans.record', ['student' => '__ID__']));
  pick.addEventListener('change', async () => {
    out.hidden = true; out.classList.remove('bad');
    if (!pick.value) return;
    try {
      const res = await fetch(url.replace('__ID__', pick.value), { headers: { Accept: 'application/json' } });
      const d = await res.json(), r = d.record;
      if (d.openPlan) {
        out.innerHTML = 'This student already has a running plan. <a href="' + d.openPlan + '">Open it</a> to add to it instead.';
        out.classList.add('bad'); out.hidden = false; return;
      }
      if (!r) return;
      const fmt = n => (Math.round(n * 10) / 10).toString();
      const last = r.lastAway ? ' Last absent ' + new Date(r.lastAway).toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' }) + '.' : '';
      out.textContent = r.term + ' so far: in school ' + r.in + ' of ' + r.of + (r.of === 1 ? ' day' : ' days') + (r.rate !== null ? ' (' + fmt(r.rate) + '%)' : '') + '. Absent ' + r.absent + ', late ' + r.late + '.' + last;
      if (r.rate !== null && r.rate < 90) out.classList.add('bad');
      out.hidden = false;
    } catch (e) { /* the record is a help, not required */ }
  });
})();
</script>
@endsection
