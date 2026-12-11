@extends('layouts/contentNavbarLayout')

@section('title', 'Assign subjects - Subjects')

@section('content')
<style>
  .asg-classes { margin-bottom: 1rem; overflow-x: auto; scrollbar-width: none; }
  .asg-classes::-webkit-scrollbar { display: none; }
  .asg-classes .sp-seg { flex-wrap: wrap; }
  .asg-classes .lvl { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; color: var(--tk-primary); }
  .sp-page > .sp-note { margin-bottom: 1rem; }
  .asg-skipped { margin: .35rem 0 0; padding-left: 1.1rem; color: var(--tk-ink-2); }
  .asg-classes .open { width: 6px; height: 6px; border-radius: 50%; background: var(--tk-warn); }

  .asg-todo { display: grid; gap: .6rem; }
  .asg-todo > h2 { margin: 0; font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .asg-todo .lvl-badge { width: 40px; height: 40px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 700; background: var(--tk-primary-soft); color: var(--tk-primary-strong); }
  body[data-theme="dark"] .asg-todo .lvl-badge { color: var(--brand-200); }
  @media (max-width: 575.98px) { .asg-todo .sp-row .sp-pill.warn { display: inline-flex; } }

  .asg-grid { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 1rem; align-items: start; }
  .asg-sticky { position: sticky; top: 84px; }
  .asg-sticky .sp-sect > .sp-hint { margin: 0 0 .75rem; }
  .asg-tags { display: flex; flex-wrap: wrap; gap: .35rem; }
  .asg-pick-name { min-width: 0; display: grid; gap: .1rem; }
  .asg-pick-name .meta { font-size: .75rem; font-weight: 500; color: var(--tk-ink-3); }
  .sp-pick:has(input:disabled) { opacity: .55; }
  .sp-pick:has(input:disabled) .sp-pick-head { cursor: not-allowed; }
  .sp-pick-head .sub.is-full { color: var(--tk-bad); font-weight: 600; }
  .asg-count { margin-top: .6rem; font-size: .8125rem; color: var(--tk-ink-2); }
  .asg-count:empty { display: none; }
  .asg-count.is-bad { color: var(--tk-bad); }
  #asg-subsidiary { margin-top: .9rem; }

  .asg-who .sp-box-body { padding: 0; }
  .asg-who > header p { margin: .15rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }
  .asg-who .sp-check { height: auto; font-size: .8125rem; }
  .asg-list { margin: 0; font-size: .875rem; }
  .asg-list th, .asg-list td { padding: .55rem 1rem; vertical-align: middle; }
  .asg-list th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .asg-list .chk { width: 40px; padding-right: 0; }
  .asg-list .chk input { width: 16px; height: 16px; accent-color: var(--tk-primary); vertical-align: middle; }
  .asg-list .who a, .asg-list .who label { display: block; margin: 0; font-weight: 600; color: var(--tk-ink); text-decoration: none; cursor: pointer; }
  .asg-list .who a:hover { color: var(--tk-primary); }
  .asg-list tr.is-set .who a { color: var(--tk-ink-2); }
  .asg-list .code-col { color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }

  @media (max-width: 991.98px) {
    .asg-grid { grid-template-columns: 1fr; }
    .asg-sticky { position: static; }
  }
  @media (max-width: 575.98px) {
    .asg-classes .sp-seg { width: auto; }
    .asg-classes .sp-seg a { flex: 0 0 auto; }
    .asg-list .code-col { display: none; }
    .asg-list th, .asg-list td { padding: .55rem .75rem; }
    .asg-who > header { flex-wrap: wrap; }
  }
</style>

@php
  $levelName = fn($lvl) => trim(\App\Models\Subject::CLASS_LEVELS[(int) $lvl]['name'] ?? ('Level ' . $lvl));
  $levelShort = [13 => 'S3', 14 => 'S4', 15 => 'S5', 16 => 'S6'];
  $setLookup = array_flip($setIds);
  $setCount = $class ? $students->filter(fn($s) => isset($setLookup[$s->id]))->count() : 0;
  $open = $class ? $students->count() - $setCount : 0;
  $oldStudents = array_map('intval', old('student_ids', []));
  $oldSubjects = array_map('intval', old('subject_ids', []));
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Subjects · {{ $year }}" title="Assign subjects" lede="Set up a whole class at once: electives for S3 and S4, combinations for S5 and S6. Students already set up are left as they are; changes go through the DOS.">
    <x-slot:actions>
      <a href="{{ route('subjects.changes') }}" class="sp-button sp-quiet"><i class="bx bx-check-shield" aria-hidden="true"></i> Approvals @if ($pendingCount)<span class="sp-pill warn">{{ $pendingCount }}</span>@endif</a>
      <a href="{{ route('subjects.combinations.index') }}" class="sp-button sp-plain"><i class="bx bx-layer" aria-hidden="true"></i> Combinations</a>
    </x-slot:actions>
  </x-sp.page-header>

  @if (session('skipped'))
    <div class="sp-note" role="status"><i class="bx bx-info-circle" aria-hidden="true"></i>
      <div>
        <strong>{{ count(session('skipped')) }} {{ str('student')->plural(count(session('skipped'))) }} skipped</strong>
        <ul class="asg-skipped">
          @foreach (session('skipped') as $line)<li>{{ $line }}</li>@endforeach
        </ul>
      </div>
    </div>
  @endif

  @if ($classes->isEmpty())
    <x-sp.empty icon="bx-buildings" title="No S3 to S6 classes yet" text="Electives and combinations start at S3. Add those classes first." />
  @else
    <div class="asg-classes">
      <nav class="sp-seg" aria-label="Pick a class">
        @foreach ($classes as $k)
          <a href="{{ route('subjects.assign', ['class' => $k->id]) }}" @if ($class && $class->id === $k->id) aria-current="page" @endif>
            <span class="lvl">{{ $levelShort[(int) $k->level] ?? $k->level }}</span>
            {{ trim(\Illuminate\Support\Str::after($k->display_name, $k->level_name)) ?: $k->display_name }}
            <span class="n">{{ number_format($k->students_count) }}</span>
            @if (($openCounts[$k->id] ?? 0) > 0)<span class="open" title="{{ $openCounts[$k->id] }} not set up"></span><span class="visually-hidden">, {{ $openCounts[$k->id] }} not set up</span>@endif
          </a>
        @endforeach
      </nav>
    </div>

    @if (!$class)
      @php $todo = $classes->filter(fn($k) => ($openCounts[$k->id] ?? 0) > 0); @endphp
      @if ($todo->isEmpty())
        <x-sp.empty icon="bx-check-circle" title="Everyone is set up" text="Every S3 to S6 student has their electives or a combination for {{ $year }}. Pick a class to review it." />
      @else
        <section class="asg-todo" aria-labelledby="asgTodoH">
          <h2 id="asgTodoH">Still to set up</h2>
          <ul class="sp-list">
            @foreach ($todo as $k)
              @php
                $n = $openCounts[$k->id];
                $isCombo = $k->level >= 15;
              @endphp
              <li>
                <a class="sp-row" href="{{ route('subjects.assign', ['class' => $k->id]) }}">
                  <span class="lvl-badge" aria-hidden="true">{{ $levelShort[(int) $k->level] ?? $k->level }}</span>
                  <span>
                    <span class="sp-rowname">{{ $k->display_name }}</span>
                    <span class="sp-meta">{{ $isCombo ? 'Need a combination' : 'Need electives' }}@if ((int) $k->level === 15) · new A-level students arrive here from S4 @endif</span>
                  </span>
                  <span class="sp-end">
                    <span class="sp-pill warn">{{ number_format($n) }} of {{ number_format($k->students_count) }}</span>
                    <i class="bx bx-chevron-right" aria-hidden="true"></i>
                  </span>
                </a>
              </li>
            @endforeach
          </ul>
        </section>
      @endif
    @elseif ($students->isEmpty())
      <x-sp.empty icon="bx-user-x" :title="'No students in ' . $class->display_name" text="Add students to this class, then come back to set their subjects." />
    @else
      <form method="POST" action="{{ route('subjects.assign.store', $class->id) }}" id="asg-form">
        @csrf
        <div class="asg-grid">
          {{-- What they take --}}
          <div class="asg-sticky">
            @if ($stage === 'electives')
              @php $min = (int) ($rule['min'] ?? 0); $max = (int) ($rule['max'] ?? 0); @endphp
              <x-sp.box :title="'Electives for ' . $levelName($class->level)" id="asgWhatH" class="asg-what">
                <p class="sp-hint mt-0">
                  @if ($max > 0)
                    Pick {{ $min === $max ? $min : $min . ' to ' . $max }} {{ str('elective')->plural($max) }}. Everyone ticked gets the same ones; adjust a single student on their profile.
                  @else
                    No elective count is set for this level. Set one under Combinations → O-level electives.
                  @endif
                </p>

                @if ($offered['compulsory']->isNotEmpty())
                  <div class="sp-sect px-0 pb-2">
                    <h3>Everyone takes</h3>
                    <div class="asg-tags">
                      @foreach ($offered['compulsory'] as $s)
                        <span class="sp-chip">{{ $s->name }}</span>
                      @endforeach
                    </div>
                  </div>
                @endif

                <div class="sp-sect px-0 pb-0">
                  <h3>Electives</h3>
                  @if ($offered['electives']->isEmpty())
                    <p class="sp-hint mb-0">No elective subjects are set up for this level.</p>
                  @else
                    <div class="sp-picks" data-min="{{ $min }}" data-max="{{ $max }}" id="asg-electives">
                      @foreach ($offered['electives'] as $s)
                        <div class="sp-pick">
                          <label class="sp-pick-head">
                            <input type="checkbox" name="subject_ids[]" value="{{ $s->id }}" {{ in_array($s->id, $oldSubjects, true) ? 'checked' : '' }}>
                            <span>{{ $s->name }}</span>
                            @if ($s->code)<span class="sub">{{ strtoupper(trim($s->code)) }}</span>@endif
                          </label>
                        </div>
                      @endforeach
                    </div>
                    <div class="asg-count" id="asg-elective-count" aria-live="polite"></div>
                  @endif
                </div>
              </x-sp.box>
            @else
              <x-sp.box :title="'Combination for ' . $levelName($class->level)" id="asgWhatH" class="asg-what">
                <p class="sp-hint mt-0">Everyone ticked goes on the same combination. General Paper and the class's compulsory subjects come with it.</p>

                @if ($combinations->isEmpty())
                  <p class="sp-hint mb-0">No combinations are open for this class. Add one under <a href="{{ route('subjects.combinations.index') }}">Settings › Subjects setup</a>.</p>
                @else
                  <div class="sp-picks" id="asg-combos">
                    @foreach ($combinations as $c)
                      @php $full = $c->places_left !== null && $c->places_left <= 0; @endphp
                      <div class="sp-pick">
                        <label class="sp-pick-head">
                          <input type="radio" name="combination_id" value="{{ $c->id }}" data-subsidiary="{{ $c->subsidiary }}" data-left="{{ $c->places_left ?? '' }}" {{ (int) old('combination_id') === $c->id ? 'checked' : '' }} {{ $full ? 'disabled' : '' }}>
                          <span class="asg-pick-name">
                            <span>{{ $c->code }} <span class="meta">{{ $c->subjects->where('pivot.role', 'principal')->pluck('name')->join(', ') }}</span></span>
                            <span class="meta">+ {{ $c->subsidiary_label }}</span>
                          </span>
                          <span class="sub {{ $full ? 'is-full' : '' }}">{{ $c->places_left === null ? 'Open' : ($full ? 'Full' : $c->places_left . ' left') }}</span>
                        </label>
                      </div>
                    @endforeach
                  </div>

                  <div class="sp-fld" id="asg-subsidiary" hidden>
                    <label for="asg-subsidiary-select">Second subsidiary <span class="req" aria-hidden="true">*</span></label>
                    <select class="sp-ctl" name="subsidiary_id" id="asg-subsidiary-select">
                      <option value="">Pick one</option>
                      @foreach ($subsidiaryChoices as $s)
                        <option value="{{ $s->id }}" {{ (int) old('subsidiary_id') === $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                      @endforeach
                    </select>
                    <span class="sp-hint">This combination lets the student choose. Everyone ticked gets this one.</span>
                  </div>
                  <div class="asg-count" id="asg-places" aria-live="polite"></div>
                @endif
              </x-sp.box>
            @endif
          </div>

          {{-- Who --}}
          <section class="sp-box asg-who" aria-labelledby="asgWhoH">
            <header>
              <div>
                <h2 id="asgWhoH">{{ $class->display_name }}</h2>
                <p>{{ $setCount }} of {{ $students->count() }} set up for {{ $year }}</p>
              </div>
              @if ($open > 0)
                <label class="sp-check"><input type="checkbox" id="asg-all"> Select all not set up</label>
              @endif
            </header>
            <div class="sp-box-body">
              <div class="table-responsive">
                <table class="table sp-table asg-list">
                  <thead>
                    <tr><th class="chk"><span class="visually-hidden">Pick</span></th><th>Student</th><th class="code-col">Code</th><th>{{ $stage === 'electives' ? 'Electives' : 'Combination' }}</th></tr>
                  </thead>
                  <tbody>
                    @foreach ($students as $st)
                      @php
                        $isSet = isset($setLookup[$st->id]);
                        $name = trim($st->first_name . ' ' . $st->surname);
                      @endphp
                      <tr class="{{ $isSet ? 'is-set' : '' }}">
                        <td class="chk">
                          <input type="checkbox" class="asg-student" name="student_ids[]" value="{{ $st->id }}" id="st-{{ $st->id }}" aria-label="Pick {{ $name }}" {{ $isSet ? 'disabled' : '' }} {{ !$isSet && in_array($st->id, $oldStudents, true) ? 'checked' : '' }}>
                        </td>
                        <td class="who">
                          @if ($isSet)
                            <a href="{{ route('students.show', $st->id) }}#subjects">{{ $name }}</a>
                          @else
                            <label for="st-{{ $st->id }}">{{ $name }}</label>
                          @endif
                        </td>
                        <td class="code-col">{{ $st->student_code ?: '—' }}</td>
                        <td>
                          @if ($stage === 'combination' && $st->combination)
                            <span class="sp-pill on">{{ $st->combination->code }}</span>
                          @elseif ($isSet)
                            <span class="sp-pill on">Set</span>
                          @else
                            <span class="sp-pill off">Not set</span>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          </section>
        </div>

        <div class="sp-formbar">
          <span class="sp-hint" id="asg-picked" aria-live="polite">No students ticked</span>
          <button type="submit" class="sp-button sp-go" id="asg-submit" disabled><i class="bx bx-check" aria-hidden="true"></i> <span>Set up students</span></button>
        </div>
      </form>
    @endif
  @endif
</div>

<script>
  (function () {
    const form = document.getElementById('asg-form');
    if (!form) return;
    const boxes = [...form.querySelectorAll('.asg-student:not(:disabled)')];
    const all = document.getElementById('asg-all');
    const picked = document.getElementById('asg-picked');
    const submit = document.getElementById('asg-submit');
    const electives = document.getElementById('asg-electives');
    const combos = document.getElementById('asg-combos');
    const subField = document.getElementById('asg-subsidiary');
    const subSelect = document.getElementById('asg-subsidiary-select');

    function electiveState() {
      if (!electives) return { ok: true };
      const n = electives.querySelectorAll('input:checked').length;
      const min = +electives.dataset.min, max = +electives.dataset.max;
      const out = document.getElementById('asg-elective-count');
      let msg = n + ' picked', ok = true;
      if (max > 0 && n > max) { msg += ' — at most ' + max; ok = false; }
      else if (n < min) { msg += ' — at least ' + min; ok = false; }
      out.textContent = msg;
      out.classList.toggle('is-bad', !ok && n > 0);
      return { ok };
    }

    function comboState(students) {
      if (!combos) return { ok: !!electives || true };
      const c = combos.querySelector('input:checked');
      const choice = !!(c && c.dataset.subsidiary === 'choice');
      subField.hidden = !choice;
      subSelect.required = choice;
      const out = document.getElementById('asg-places');
      let ok = !!c && (!choice || !!subSelect.value);
      out.textContent = '';
      out.classList.remove('is-bad');
      if (c && c.dataset.left !== '' && students > +c.dataset.left) {
        out.textContent = 'Only ' + c.dataset.left + ' places left. The rest will be skipped.';
        out.classList.add('is-bad');
      }
      return { ok };
    }

    function refresh() {
      const n = boxes.filter(b => b.checked).length;
      picked.textContent = n ? n + ' of ' + boxes.length + ' ticked' : 'No students ticked';
      submit.querySelector('span').textContent = n ? 'Set up ' + n + ' ' + (n === 1 ? 'student' : 'students') : 'Set up students';
      if (all) {
        all.checked = n > 0 && n === boxes.length;
        all.indeterminate = n > 0 && n < boxes.length;
      }
      const ok = electives ? electiveState().ok : comboState(n).ok;
      submit.disabled = !n || !ok;
    }

    all && all.addEventListener('change', () => { boxes.forEach(b => b.checked = all.checked); refresh(); });
    form.addEventListener('change', refresh);
    form.addEventListener('submit', () => { submit.disabled = true; });
    refresh();
  })();
</script>
@endsection
