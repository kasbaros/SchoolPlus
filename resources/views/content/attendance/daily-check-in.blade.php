@extends('layouts/contentNavbarLayout')
@section('title', 'Plan follow-ups')

@section('vendor-style')
  @include('content.attendance._styles')
@endsection

@php
  $todayLabels = ['present' => ['Present', 'c-ok'], 'late' => ['Late', 'c-late'], 'absent' => ['Absent', 'c-bad'], 'excused' => ['Excused', ''], 'half_day' => ['Half day', '']];
  $canPlan = auth()->user()->can('create attendance plans');
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
<div class="sp-page at">

  <x-sp.page-header title="Plan follow-ups" lede="Students on an attendance plan, checked on by whoever follows them up. Today's register answer is filled in; add what you found out.">
    <x-slot:actions>
      <a href="{{ route('attendance.plans.index') }}" class="sp-button sp-quiet">All plans</a>
      @if ($canPlan)<a href="{{ route('attendance.plans.create') }}" class="sp-button sp-go"><i class="bx bx-plus" aria-hidden="true"></i> Start a plan</a>@endif
    </x-slot:actions>
  </x-sp.page-header>

  @if ($closed)
    <div class="at-note is-warn" role="status">
      <i class="bx bx-sun" aria-hidden="true"></i>
      <div><strong>{{ $closed }}</strong><p>Follow-ups are recorded on school days only. Plans and their history are still here to read.</p></div>
    </div>
  @endif

  @if ($followUps->isEmpty())
    <section class="at-card">
      <x-sp.empty icon="bx-user-check" title="Nobody is on an attendance plan" text="A plan is for a student who keeps missing school: it sets a goal and someone checks on them each day." />
      @if ($missing->isNotEmpty())
        <header style="border-top: 1px solid var(--tk-border)"><div><h2>Missing the most days this term</h2><p class="at-sub">Absent 3 or more days. They may need a plan.</p></div></header>
        <ul class="at-list">
          @foreach ($missing as $w)
            <li>
              <div class="who"><b>{{ $w['name'] }}</b><span>{{ $w['class'] }} · absent {{ $w['absent'] }} of {{ $w['of'] }} days</span></div>
              @if ($canPlan)<a class="sp-button sp-quiet sp-sm" href="{{ route('attendance.plans.index', ['start' => $w['id']]) }}">Start plan</a>@endif
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  @else
    <div style="display: flex; flex-direction: column; gap: .75rem">
    @foreach ($followUps as $f)
      @php
        $st = $f['student'];
        $name = trim($st->first_name . ' ' . $st->surname);
        $ci = $f['checkIn'];
        $today = $f['today'];
      @endphp
      <article class="at-card at-plan" aria-labelledby="p{{ $f['plan']->id }}">
        <div style="display: flex; gap: .75rem; align-items: center; min-width: 0">
          <span class="at-av" aria-hidden="true" style="background: var(--at-half-soft); color: var(--at-half)">{{ collect(explode(' ', $name))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('') }}</span>
          <div style="min-width: 0">
            <h2 id="p{{ $f['plan']->id }}" style="font-size: .9375rem"><a href="{{ route('attendance.plans.show', $f['plan']->id) }}" style="color: inherit">{{ $name }}</a></h2>
            <p class="at-sub">{{ $f['class'] }}@if ($f['target']) · goal: in school {{ rtrim(rtrim(number_format($f['target'], 1), '0'), '.') }}% of days @endif</p>
          </div>
        </div>
        <div>
          <div style="display: flex; justify-content: space-between; font-size: .8125rem; color: var(--tk-ink-2)">
            <span>Since the plan started</span>
            <strong class="num" style="color: var(--tk-ink)">{{ $f['allDays'] ? $f['inDays'] . ' of ' . $f['allDays'] . ' days' : 'No registers yet' }}</strong>
          </div>
          @if ($f['days']->isNotEmpty())
            <div class="at-days" role="img" aria-label="Last {{ $f['days']->count() }} school days: {{ $f['days']->values()->join(', ') }}">
              @foreach ($f['days'] as $d => $s)<span class="{{ $s }}" title="{{ \Carbon\Carbon::parse($d)->format('D j M') }}: {{ $s }}"></span>@endforeach
            </div>
          @endif
        </div>
        <div>
          <div class="at-lbl" style="margin: 0 0 .2rem">Today's register</div>
          @if ($today)
            <strong class="{{ $todayLabels[$today][1] ?? '' }}">{{ $todayLabels[$today][0] ?? ucfirst($today) }}</strong>
            @if ($f['todayReason'])<span class="at-muted" style="font-size: .8125rem"> · {{ $f['todayReason'] }}</span>@elseif ($today === 'absent')<span class="at-muted" style="font-size: .8125rem"> · no reason given</span>@endif
          @else
            <strong class="at-muted">Not taken yet</strong>
          @endif
        </div>

        <form class="at-plan-foot js-ci" data-plan="{{ $f['plan']->id }}" data-status="{{ $today }}">
          <fieldset @disabled($closed) style="display: contents">
            @unless ($today)
              <label class="f" style="flex: 0 1 180px">Seen today?
                <select class="sp-ctl" name="status">
                  <option value="present">Present</option><option value="late">Late</option><option value="absent">Absent</option><option value="excused">Excused</option>
                </select>
              </label>
            @endunless
            <label class="f">Follow-up note
              <input class="sp-ctl" name="notes" maxlength="1000" value="{{ $ci?->notes }}" placeholder="{{ $today === 'absent' ? 'e.g. Guardian says she is sick, back Monday' : 'Anything worth remembering about today' }}">
            </label>
            <label class="at-check"><input type="checkbox" name="called" @checked($ci?->follow_up_action === 'parent_call')> Called the guardian</label>
            <button type="submit" class="sp-button {{ $ci ? 'sp-quiet' : 'sp-go' }}">{{ $ci ? 'Update check-in' : 'Check in' }}</button>
            <span class="at-muted js-msg" role="status" style="font-size: .8125rem; align-self: center">@if ($ci) Checked in at {{ $ci->updated_at->format('H:i') }} @endif</span>
          </fieldset>
        </form>
      </article>
    @endforeach
    </div>
  @endif

</div>
</div>
@endsection

@section('page-script')
<script>
document.querySelectorAll('.js-ci').forEach(form => form.addEventListener('submit', async e => {
  e.preventDefault();
  const btn = form.querySelector('button[type=submit]'), msg = form.querySelector('.js-msg');
  const fd = new FormData(form);
  const status = form.dataset.status && form.dataset.status !== 'half_day' ? form.dataset.status : (fd.get('status') || 'present');
  btn.disabled = true; msg.textContent = 'Saving…';
  try {
    const res = await fetch(@json(route('attendance.store-check-in')), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
      body: JSON.stringify({ plan_id: +form.dataset.plan, status, notes: fd.get('notes') || null, follow_up_action: fd.get('called') ? 'parent_call' : 'none' }),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || !data.success) throw new Error(data.message || 'The check-in could not be saved.');
    msg.textContent = 'Checked in just now';
    btn.textContent = 'Update check-in'; btn.classList.replace('sp-go', 'sp-quiet');
  } catch (err) { msg.textContent = err.message; }
  btn.disabled = false;
}));
</script>
@endsection
