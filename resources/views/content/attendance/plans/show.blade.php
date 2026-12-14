@extends('layouts/contentNavbarLayout')
@php $name = trim($student->first_name . ' ' . $student->surname); $first = \Illuminate\Support\Str::title(mb_strtolower((string) $student->first_name)); @endphp
@section('title', 'Plan for ' . $name)

@section('vendor-style')
  @include('content.attendance._styles')
@endsection

@php
  $states = ['good' => ['Going well', 'ok'], 'behind' => ['Behind the goal', 'bad'], 'review' => ['Time to look again', 'warn'], 'paused' => ['Paused', 'muted'], 'done' => ['Finished', 'muted']];
  $st = $states[$f['state']];
  $pct = fn ($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
  $running = in_array($plan->status, ['active', 'paused'], true);
  $canEdit = auth()->user()->can('edit attendance plans');
  $marks = ['present' => 'In', 'absent' => 'Away', 'late' => 'Late', 'excused' => 'Exc.'];
  $start = \Carbon\Carbon::parse($plan->start_date ?? $plan->created_at);
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
<div class="sp-page at">

  <x-sp.page-header>
    <x-slot:heading>{{ $name }} <span class="at-pill {{ $st[1] }}" style="vertical-align: middle; font-size: .8125rem; height: 26px">{{ $f['state'] === 'done' && $f['of'] ? ($f['met'] ? 'Finished · goal met' : 'Finished · goal not met') : $st[0] }}</span></x-slot:heading>
    <p class="sp-lede">
      <a href="{{ route('attendance.plans.index') }}">Attendance plans</a> ·
      {{ $class }}{{ $student->student_code ? ' · ' . $student->student_code : '' }} ·
      started {{ $start->format('l j F Y') }}{{ $plan->createdBy ? ' by ' . $plan->createdBy->name : '' }}
      @if ($f['owner']) · followed up by {{ $f['owner'] }} @endif
    </p>
    @if ($running && $canEdit)
      <x-slot:actions>
        <button type="button" class="sp-button sp-quiet js-status" data-status="{{ $plan->status === 'paused' ? 'active' : 'paused' }}">{{ $plan->status === 'paused' ? 'Resume plan' : 'Pause plan' }}</button>
        <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#finishPlan">Finish plan</button>
      </x-slot:actions>
    @endif
  </x-sp.page-header>

  @if (session('success'))<div class="at-note is-ok" role="status"><i class="bx bx-check-circle" aria-hidden="true"></i><div><strong>{{ session('success') }}</strong></div></div>@endif
  @if (session('error'))<div class="at-note is-warn" role="alert"><i class="bx bx-info-circle" aria-hidden="true"></i><div><strong>{{ session('error') }}</strong></div></div>@endif
  @if (!$running)
    <div class="at-note" role="status"><i class="bx bx-archive" aria-hidden="true"></i><div><strong>This plan is {{ $plan->status === 'cancelled' ? 'cancelled' : 'finished' }}.</strong><p>It stays here to read. If {{ $first }} starts missing school again, start a new plan; this one is kept as history.</p></div></div>
  @endif

  <div class="at-grid">
    <div style="display: flex; flex-direction: column; gap: 1rem; min-width: 0">
      <section class="at-card at-strip4" aria-label="Figures">
        <div><div class="at-big">{{ $f['in'] }} <small>of {{ $f['of'] }} {{ \Illuminate\Support\Str::plural('day', $f['of']) }}</small></div><div class="at-lbl">In school since the plan started</div></div>
        <div><div class="at-big">{{ $pct($f['target']) }}%</div><div class="at-lbl">Goal: {{ $f['goal'] }}</div></div>
        <div><div class="at-big">{{ $f['beforeRate'] !== null ? $pct($f['beforeRate']) . '%' : '–' }} <small>→ {{ $f['rate'] !== null ? $pct($f['rate']) . '%' : '–' }}</small></div><div class="at-lbl">Before the plan → since</div></div>
        <div>
          @if ($running)
            <div class="at-big" style="{{ $f['state'] === 'review' ? 'color: var(--tk-warn)' : '' }}">{{ $f['review'] ? ($f['review']->isToday() ? 'Today' : $f['review']->format('D j M')) : '–' }}</div><div class="at-lbl">Look again on</div>
          @else
            <div class="at-big">{{ $plan->end_date ? \Carbon\Carbon::parse($plan->end_date)->format('j M Y') : '–' }}</div><div class="at-lbl">Finished on</div>
          @endif
        </div>
      </section>

      <section class="at-card" aria-labelledby="days-h">
        <header><div><h2 id="days-h">School days since the plan started</h2><p class="at-sub">From the class registers. Weekends, holidays and days without a register are left out.</p></div></header>
        @if ($f['days']->isEmpty())
          <p class="at-empty">No register has been taken for {{ $first }} since the plan started.</p>
        @else
          <div class="at-cal">
            @foreach ($f['days'] as $d => $s)
              @php $day = \Carbon\Carbon::parse($d); @endphp
              <div class="{{ $s }}"><b aria-label="{{ $day->format('l j F') }}: {{ $s }}">{{ $marks[$s] ?? $s }}</b><span aria-hidden="true">{{ $day->format('D j') }}</span></div>
            @endforeach
          </div>
        @endif
      </section>

      <section class="at-card" aria-labelledby="notes-h">
        <header><div><h2 id="notes-h">Notes and follow-ups</h2><p class="at-sub">Newest first. Check-ins from Plan follow-ups show here too.</p></div></header>
        @if ($running && $canEdit)
          <form class="js-note" style="display: flex; gap: .5rem; align-items: flex-start; padding: .9rem 1.1rem; border-bottom: 1px solid var(--tk-border)">
            <textarea class="sp-ctl" name="note" rows="2" maxlength="1000" required aria-label="Add a note" placeholder="Add a note, e.g. Met the guardian; she will walk {{ $first }} to school on Mondays" style="flex: 1"></textarea>
            <button type="submit" class="sp-button sp-quiet">Add note</button>
          </form>
        @endif
        @if ($timeline->isEmpty())
          <p class="at-empty">No notes yet.</p>
        @else
          <ol class="at-tl">
            @foreach ($timeline as $n)
              <li>
                <time @if ($n['at']) datetime="{{ $n['at']->toIso8601String() }}" @endif>{{ $n['at'] ? $n['at']->format('D j M') : '' }}</time>
                <div>
                  <p>{{ $n['text'] }}</p>
                  <small>{{ $n['kind'] === 'check-in' ? 'Check-in' . ($n['by'] ? ' · ' . $n['by'] : '') . (!empty($n['called']) ? ' · called the guardian' : '') : ($n['at'] ? $n['at']->format('H:i') : 'From the old plan form') }}</small>
                </div>
              </li>
            @endforeach
          </ol>
        @endif
      </section>
    </div>

    <aside>
      <section class="at-card" style="padding: 1rem 1.1rem; display: flex; flex-direction: column; gap: .75rem">
        <h2>Why the plan started</h2>
        <p style="margin: 0; font-size: .875rem; color: var(--tk-ink-2); white-space: pre-line">{{ $plan->issues_identified ?: 'Not written down.' }}</p>
        <div style="border-top: 1px solid var(--tk-border); padding-top: .75rem; font-size: .875rem; display: flex; flex-direction: column; gap: .2rem">
          <span class="at-lbl" style="margin: 0">Guardian</span>
          <span>{{ $student->parent_guardian ?: 'Name not recorded' }}{{ $student->parent_guardian_contact ? ' · ' . $student->parent_guardian_contact : '' }}</span>
          <span class="at-muted" style="font-size: .8125rem">{{ $plan->parent_contacted ? 'Spoken to' . ($plan->contact_date ? ' on ' . \Carbon\Carbon::parse($plan->contact_date)->format('j F') : '') : 'Not yet spoken to about the plan' }}</span>
        </div>
        @if ($running && $canEdit)
          <form class="js-owner" style="border-top: 1px solid var(--tk-border); padding-top: .75rem; display: flex; flex-direction: column; gap: .4rem">
            <label class="at-lbl" style="margin: 0" for="owner">Followed up by</label>
            <div style="display: flex; gap: .4rem">
              <input class="sp-ctl" id="owner" name="owner" list="ownerStaff" maxlength="120" value="{{ $f['owner'] }}" placeholder="A name, or Class teacher">
              <button class="sp-button sp-quiet sp-sm" style="height: 40px">Change</button>
            </div>
            <datalist id="ownerStaff"><option value="Class teacher"></option>@foreach ($staff as $s)<option value="{{ $s }}"></option>@endforeach</datalist>
          </form>
          <form class="js-review" style="display: flex; flex-direction: column; gap: .4rem">
            <label class="at-lbl" style="margin: 0" for="review">Look again on</label>
            <div style="display: flex; gap: .4rem">
              <input class="sp-ctl" type="date" id="review" name="review" min="{{ now()->addDay()->toDateString() }}" value="{{ $f['review'] && $f['review']->isFuture() ? $f['review']->toDateString() : now()->addDays(14)->toDateString() }}">
              <button class="sp-button sp-quiet sp-sm" style="height: 40px">Set</button>
            </div>
          </form>
        @endif
        <a href="{{ route('students.show', $student->id) }}" style="font-size: .875rem; font-weight: 600">Open student profile</a>
      </section>

      @php
        $label = fn ($list, $map) => collect($list ?? [])->map(fn ($v) => $map[$v] ?? $v)->join(', ');
        $methods = ['phone' => 'phone call', 'meeting' => 'meeting at school', 'home_visit' => 'home visit', 'letter' => 'letter', 'email' => 'email'];
        $rowsD = array_filter([
          'Kind of plan' => $planTypes[$plan->plan_type] ?? null,
          'Plan ends on' => $plan->end_date && $running ? \Carbon\Carbon::parse($plan->end_date)->format('j F Y') : null,
          "What we'll do" => $label($plan->strategies, $strategies) ?: null,
          'Support needed' => $label($plan->support_required, $supportTypes) ?: null,
          'Guardian contacted' => $plan->contact_method ? 'By ' . ($methods[$plan->contact_method] ?? $plan->contact_method) . ($plan->contact_date ? ', ' . \Carbon\Carbon::parse($plan->contact_date)->format('j F') : '') : null,
          'What seems to be behind it' => $detail['root_causes'] ?? null,
          'What gets in the way' => $detail['barriers_to_attendance'] ?? null,
          'How the guardian will help' => $detail['parent_involvement'] ?? null,
          'What success looks like' => $detail['success_criteria'] ?? null,
        ]);
      @endphp
      <section class="at-card" aria-labelledby="det-h">
        <header>
          <div><h2 id="det-h">Plan details</h2></div>
          @if ($running && $canEdit)<a class="sp-button sp-quiet sp-sm" href="{{ route('attendance.plans.edit-details', $plan->id) }}">{{ count($rowsD) > 1 ? 'Edit details' : 'Add details' }}</a>@endif
        </header>
        @if (count($rowsD) <= 1)
          <p class="at-empty">Only the basics so far. Add what you'll do, support needed, guardian contact and causes when you know them.</p>
        @else
          <dl style="margin: 0; padding: .75rem 1.1rem; display: flex; flex-direction: column; gap: .6rem">
            @foreach ($rowsD as $k => $v)
              <div><dt class="at-lbl" style="margin: 0; font-weight: 600">{{ $k }}</dt><dd style="margin: .1rem 0 0; font-size: .875rem; color: var(--tk-ink)">{{ $v }}</dd></div>
            @endforeach
          </dl>
        @endif
      </section>

      <section class="at-card" style="padding: 1rem 1.1rem">
        <h2>Earlier plans</h2>
        @if ($earlier->isEmpty())
          <p class="at-sub">None. This is {{ $first }}'s first plan.</p>
        @else
          <ul class="at-list" style="margin: .5rem -1.1rem -1rem">
            @foreach ($earlier as $e)
              <li><div class="who"><a href="{{ route('attendance.plans.show', $e->id) }}"><b>{{ \Carbon\Carbon::parse($e->start_date)->format('j M Y') }}</b></a><span>{{ ucfirst($e->status) }}</span></div></li>
            @endforeach
          </ul>
        @endif
      </section>
    </aside>
  </div>
  <p class="at-muted" id="planMsg" role="status" style="font-size: .8125rem; margin-top: .75rem"></p>
</div>
</div>

@if ($running && $canEdit)
<div class="modal fade sp-dialog" id="finishPlan" tabindex="-1" aria-labelledby="finishTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form class="js-finish">
        <div class="modal-header"><h5 class="modal-title" id="finishTitle">Finish the plan for {{ $first }}?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
          <p class="text-muted" style="font-size: .875rem">
            @if ($f['of']) In school {{ $f['in'] }} of {{ $f['of'] }} days ({{ $pct($f['rate']) }}%) against a goal of {{ $pct($f['target']) }}%: the goal is {{ $f['met'] ? 'met' : 'not met' }}. @else No register has been taken since the plan started. @endif
            The plan stays readable afterwards.
          </p>
          <label class="form-label" for="finishNote">A last note (optional)</label>
          <textarea class="sp-ctl" id="finishNote" name="note" rows="2" maxlength="1000" placeholder="e.g. Back to coming every day since half term"></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button><button type="submit" class="sp-button sp-go">Finish plan</button></div>
      </form>
    </div>
  </div>
</div>
@endif
@endsection

@section('page-script')
<script>
(function () {
  const msg = document.getElementById('planMsg');
  const send = async (url, body) => {
    const res = await fetch(url, { method: 'PUT', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }, body: JSON.stringify(body) });
    const d = await res.json().catch(() => ({}));
    if (!res.ok || d.success === false) throw new Error(d.message || (d.errors ? Object.values(d.errors)[0][0] : 'That did not save. Try again.'));
    location.reload();
  };
  const progress = @json(route('attendance.plans.update-progress', $plan->id));
  const wire = (sel, fn) => document.querySelectorAll(sel).forEach(f => f.addEventListener(f.tagName === 'FORM' ? 'submit' : 'click', async e => {
    e.preventDefault();
    const b = f.tagName === 'FORM' ? f.querySelector('[type=submit], button:not([type])') : f;
    b.disabled = true;
    try { await fn(f); } catch (err) { msg.textContent = err.message; msg.scrollIntoView({ block: 'nearest' }); b.disabled = false; }
  }));
  wire('.js-note', f => send(progress, { progress_notes: f.note.value.trim() }));
  wire('.js-owner', f => send(progress, { progress_notes: 'Followed up by: ' + (f.owner.value.trim() || 'Not set') }));
  wire('.js-review', f => send(progress, { progress_notes: 'Look again on ' + new Date(f.review.value).toLocaleDateString(undefined, { day: 'numeric', month: 'long', year: 'numeric' }) + '.', next_review_date: f.review.value }));
  wire('.js-status', b => send(@json(route('attendance.plans.change-status', $plan->id)), { status: b.dataset.status, reason: b.dataset.status === 'paused' ? 'Plan paused' : 'Plan resumed' }));
  wire('.js-finish', f => send(@json(route('attendance.plans.complete', $plan->id)), { completion_notes: f.note.value.trim() || null }));
})();
</script>
@endsection
