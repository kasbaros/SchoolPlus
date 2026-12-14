@extends('layouts/contentNavbarLayout')
@section('title', 'Take a register')

@section('vendor-style')
  @include('content.attendance._styles')
@endsection

@php
  $statuses = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'excused' => 'Excused', 'half_day' => 'Half day'];
  $isToday = $date->isToday();
  $wasTaken = $takenBy !== null;
  $smsOn = \App\Services\SMS\SMSService::isConnected();
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
<div class="sp-page at">

  <x-sp.page-header title="Take a register">
    <p class="sp-lede"><a href="{{ route('attendance.index') }}">Attendance</a> · {{ $date->format('l j F Y') }} · {{ $sessions[$session] ?? 'Full day' }}</p>
    <x-slot:actions>
      <form method="get" action="{{ route('attendance.mark') }}" id="pick" style="display: flex; gap: .5rem; align-items: flex-end; flex-wrap: wrap">
        @if ($selectedClass)<input type="hidden" name="class_id" value="{{ $selectedClass->id }}">@endif
        <label style="display: flex; flex-direction: column; gap: .25rem; font-size: .75rem; font-weight: 600; color: var(--tk-ink-2)">Day
          <input class="sp-ctl" type="date" name="date" value="{{ $date->toDateString() }}" max="{{ $maxDate }}" @if ($minDate) min="{{ $minDate }}" @endif style="height: 40px">
        </label>
        <label style="display: flex; flex-direction: column; gap: .25rem; font-size: .75rem; font-weight: 600; color: var(--tk-ink-2)">Session
          <select class="sp-ctl" name="session" style="height: 40px">
            @foreach ($sessions as $k => $label)<option value="{{ $k }}" @selected($k === $session)>{{ $label }}</option>@endforeach
          </select>
        </label>
        <noscript><button class="sp-button sp-quiet">Show</button></noscript>
      </form>
    </x-slot:actions>
  </x-sp.page-header>

  @if ($closed)
    <div class="at-note is-warn" role="status">
      <i class="bx {{ $holiday ? 'bx-sun' : 'bx-lock-alt' }}" aria-hidden="true"></i>
      <div>
        <strong>{{ $closed }}</strong>
        <p>{{ $wasTaken ? 'This register is shown read-only.' : 'Nothing can be marked for this day.' }}</p>
      </div>
    </div>
  @endif

  @if ($classes->isEmpty())
    <x-sp.empty icon="bx-group" title="No classes to register" text="You can take a register for classes you teach. Ask an admin to assign you a class, or add students to a class first." />
  @else
    <nav class="at-tiles" aria-label="Classes">
      @foreach ($classes as $c)
        @php $t = $taken->get($c->id); @endphp
        <a class="at-tile" href="{{ route('attendance.mark', ['class_id' => $c->id, 'date' => $date->toDateString(), 'session' => $session]) }}" @if ($selectedClass && $selectedClass->id === $c->id) aria-current="page" @endif>
          <b>{{ $c->display_name }}</b>
          @if ($t)<span class="c-ok">Taken {{ $t['at']->format('H:i') }}</span>
          @else<span class="{{ $closed ? 'at-muted' : 'c-late' }}">{{ $closed ? 'No register' : 'To do' }}</span>@endif
        </a>
      @endforeach
    </nav>

    @if ($selectedClass)
      <section class="at-card" aria-labelledby="cls-h">
        <header>
          <div>
            <h2 id="cls-h">{{ $selectedClass->display_name }} <span class="at-muted" style="font-weight: 500">· {{ count($roster) }} students</span></h2>
            <p class="at-sub">
              @if ($wasTaken)
                Taken by {{ $takenBy['name'] }} at {{ $takenBy['at']->format('H:i') }}@if ($takenBy['changedAt']), changed at {{ $takenBy['changedAt']->format('H:i') }}@endif.
                @unless ($closed) Saving again updates it. @endunless
              @elseif (!$closed)
                Not taken yet. Nothing is saved until you press Save register.
              @endif
            </p>
          </div>
          <div style="display: flex; gap: .5rem; flex-wrap: wrap">
            <div class="sp-search" style="flex: 0 1 240px">
              <i class="bx bx-search" aria-hidden="true"></i>
              <input type="search" class="sp-ctl" id="find" placeholder="Find a student" aria-label="Find a student">
            </div>
            @unless ($closed)<button type="button" class="sp-button sp-quiet" id="allIn">Everyone present</button>@endunless
          </div>
        </header>

        @if (empty($roster))
          <p class="at-empty">This class has no active students.</p>
        @elseif ($closed && !$wasTaken)
          <p class="at-empty">No register was taken for {{ $selectedClass->display_name }} on {{ $date->format('l j F') }}.</p>
        @else
          @unless ($closed)
            <p class="at-hint">Everyone starts as present. Change only the students who are absent, late, excused or in for half the day. With a row selected, the keys P, A, L, E and H set its mark.</p>
          @endunless
          <form id="reg" data-class="{{ $selectedClass->id }}" data-date="{{ $date->toDateString() }}" data-session="{{ $session }}">
            <fieldset @disabled($closed) style="border: 0; margin: 0; padding: 0; min-width: 0">
              <legend class="visually-hidden">Marks for {{ $selectedClass->display_name }}</legend>
              <div role="list">
              @foreach ($roster as $r)
                @php
                  $st = $r['student'];
                  $id = $st['id'];
                  $name = trim(($st['first_name'] ?? '') . ' ' . ($st['surname'] ?? ''));
                  $mark = $r['status'] ?? 'present';
                  $ini = collect(preg_split('/\s+/', $name))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('');
                @endphp
                <div class="at-row" role="listitem" data-s="{{ $mark }}" data-id="{{ $id }}" data-name="{{ strtolower($name . ' ' . ($st['student_code'] ?? '')) }}">
                  <span class="at-av" aria-hidden="true">{{ $ini }}</span>
                  <div class="at-who">
                    <b>{{ $name }}
                      @if (isset($onPlan[$id]))<span class="at-pill plan">On a plan</span>@endif
                      @if ($wasTaken && !$r['is_marked'])<span class="at-pill warn">Not on the saved register</span>@endif
                    </b>
                    <span>{{ $st['student_code'] ?: 'No code' }}@if (!empty($st['gender'])) · {{ ucfirst(strtolower($st['gender'])) }}@endif</span>
                  </div>
                  <fieldset class="at-st" aria-label="Mark for {{ $name }}">
                    @foreach ($statuses as $k => $label)
                      <input type="radio" name="s{{ $id }}" id="s{{ $id }}-{{ $k }}" value="{{ $k }}" @checked($mark === $k)>
                      <label for="s{{ $id }}-{{ $k }}">{{ $label }}</label>
                    @endforeach
                  </fieldset>
                  <input class="sp-ctl at-why" name="w{{ $id }}" value="{{ $r['absence_reason'] }}" maxlength="500"
                    aria-label="Reason for {{ $name }}" placeholder="{{ $mark === 'excused' ? 'Excused for… (e.g. sports trip)' : 'Why absent? Optional, e.g. sick, sent home' }}"
                    @if (!in_array($mark, ['absent', 'excused'], true)) hidden @endif>
                </div>
              @endforeach
              </div>
            </fieldset>

            @unless ($closed)
              <div class="at-save" role="region" aria-label="Save register">
                <div>
                  <div class="counts" aria-live="polite">
                    <span><strong class="num" data-c="present">0</strong> present</span>
                    <span><strong class="num" data-c="absent">0</strong> absent</span>
                    <span><strong class="num" data-c="late">0</strong> late</span>
                    <span><strong class="num" data-c="other">0</strong> excused or half day</span>
                  </div>
                  <div class="msg" id="msg">{{ $smsOn ? 'Guardians of students newly marked absent get a text.' : '' }}</div>
                </div>
                <button type="submit" class="sp-button" id="save">{{ $wasTaken ? 'Update register' : 'Save register' }}</button>
              </div>
            @endunless
          </form>
        @endif
      </section>
    @endif
  @endif

</div>
</div>
@endsection

@section('page-script')
<script>
(function () {
  const pick = document.getElementById('pick');
  pick?.querySelectorAll('input, select').forEach(el => el.addEventListener('change', () => pick.submit()));

  const form = document.getElementById('reg');
  if (!form) return;
  const rows = [...form.querySelectorAll('.at-row')];
  const hints = { absent: 'Why absent? Optional, e.g. sick, sent home', excused: 'Excused for… (e.g. sports trip)' };
  let dirty = false;

  function count() {
    const c = { present: 0, absent: 0, late: 0, other: 0 };
    rows.forEach(r => { const s = r.dataset.s; c[s in c ? s : 'other']++; });
    form.querySelectorAll('[data-c]').forEach(el => el.textContent = c[el.dataset.c]);
  }
  function apply(row, s) {
    row.dataset.s = s;
    const why = row.querySelector('.at-why');
    const ask = s === 'absent' || s === 'excused';
    why.hidden = !ask;
    if (ask) why.placeholder = hints[s];
  }
  rows.forEach(row => row.addEventListener('change', e => {
    if (e.target.type === 'radio') { apply(row, e.target.value); dirty = true; count(); }
    if (e.target.classList.contains('at-why')) dirty = true;
  }));
  count();

  // P/A/L/E/H set the mark of the row that has focus.
  const keys = { p: 'present', a: 'absent', l: 'late', e: 'excused', h: 'half_day' };
  form.addEventListener('keydown', e => {
    if (e.target.matches('input:not([type=radio])') || e.ctrlKey || e.metaKey || e.altKey) return;
    const s = keys[e.key.toLowerCase()]; const row = e.target.closest('.at-row');
    if (!s || !row) return;
    e.preventDefault();
    const radio = row.querySelector(`input[value="${s}"]`);
    radio.checked = true; radio.focus(); apply(row, s); dirty = true; count();
  });

  document.getElementById('allIn')?.addEventListener('click', () => {
    rows.forEach(row => { row.querySelector('input[value="present"]').checked = true; apply(row, 'present'); });
    dirty = true; count();
  });

  document.getElementById('find')?.addEventListener('input', e => {
    const q = e.target.value.trim().toLowerCase();
    rows.forEach(r => r.hidden = q && !r.dataset.name.includes(q));
  });

  window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('save'), msg = document.getElementById('msg');
    btn.disabled = true; btn.textContent = 'Saving…';
    const attendance = rows.map(r => ({
      student_id: +r.dataset.id,
      status: r.dataset.s,
      absence_reason: (r.dataset.s === 'absent' || r.dataset.s === 'excused') ? (r.querySelector('.at-why').value.trim() || null) : null,
    }));
    try {
      const res = await fetch(@json(route('attendance.store-bulk')), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
        body: JSON.stringify({ class_id: +form.dataset.class, date: form.dataset.date, session: form.dataset.session, attendance }),
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.success) throw new Error(data.message || 'The register could not be saved. Try again.');
      dirty = false;
      msg.textContent = data.message + (data.saved_at ? ' ' + data.saved_at : '');
      btn.textContent = 'Saved';
      setTimeout(() => location.reload(), 700);
    } catch (err) {
      msg.textContent = err.message;
      btn.disabled = false; btn.textContent = 'Try again';
    }
  });
})();
</script>
@endsection
