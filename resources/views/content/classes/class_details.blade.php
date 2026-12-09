@extends('layouts/contentNavbarLayout')

@php
  use Illuminate\Support\Str;
  $classLabel = trim($classroom->level_name . ' ' . $classroom->name);
  $teacher = $classroom->classTeacher;
  $termLabel = $currentTerm ? trim(ucfirst((string) $currentTerm->type) . ' ' . $currentTerm->academic_year) : null;
  $att = is_array($metrics) ? ($metrics['attendance'] ?? null) : null;
  $attMarked = $att && (int) ($att['total_records'] ?? 0) > 0;
  $attRate = $attMarked ? (float) $att['rate'] : null;
  $attClass = $attRate === null ? '' : ($attRate >= 90 ? 'good' : ($attRate >= 75 ? 'mid' : 'low'));
  $perf = is_array($metrics) ? ($metrics['performance'] ?? null) : null;
  $mostAbsent = collect(is_array($metrics) ? ($metrics['most_absent'] ?? []) : [])->filter(fn ($s) => ($s['absent_days'] ?? 0) > 0);
  $atRisk = collect(is_array($metrics) ? ($metrics['at_risk'] ?? []) : []);
  $known = $males + $females;
  $tabs = ['students' => 'Students', 'marks' => 'Marks', 'attendance' => 'Attendance', 'reports' => 'Reports'];
  $tab = request('tab');
  if (!array_key_exists($tab, $tabs)) { $tab = 'students'; }
  $fmtPct = fn ($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.') . '%';
@endphp

@section('title', $classLabel . ' · Class')

@section('page-style')
<style>
  .sp-page.cls-hub { max-width: none; }
  .cls-hub .sp-title .lvl { color: var(--tk-ink-3); font-weight: 600; }
  .cls-hub .cls-lede { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .9rem; margin: .35rem 0 0; color: var(--tk-ink-2); font-size: .875rem; }
  .cls-hub .cls-lede span { display: inline-flex; align-items: center; gap: .35rem; }
  .cls-hub .cls-lede i { color: var(--tk-ink-3); font-size: 1rem; }
  .cls-hub .cls-lede .none { color: var(--tk-ink-3); font-style: italic; }

  .cls-hub .sp-stats { margin-bottom: 1.25rem; }
  .cls-att.good { color: var(--tk-ok); }
  .cls-att.mid { color: var(--tk-warn); }
  .cls-att.low { color: var(--tk-bad); }
  .cls-hub .sp-num.is-empty { font-size: 1rem; font-weight: 600; color: var(--tk-ink-3); }
  .cls-hub .sp-key .m { background: var(--brand); }
  .cls-hub .sp-key .f { background: #0d9488; }
  body[data-theme="dark"] .cls-hub .sp-key .m { background: var(--brand-400); }
  body[data-theme="dark"] .cls-hub .sp-key .f { background: #2dd4bf; }

  /* Tabs: same look as the kit's segmented control, as real buttons */
  .cls-tabs { display: inline-flex; padding: 3px; gap: 2px; border-radius: 10px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); margin-bottom: 1rem; max-width: 100%; overflow-x: auto; }
  .cls-tabs button { display: inline-flex; align-items: center; gap: .35rem; height: 34px; padding: 0 .95rem; border: 0; border-radius: 7px; background: transparent; font-weight: 600; font-size: .8125rem; color: var(--tk-ink-2); white-space: nowrap; transition: background-color 160ms ease, color 160ms ease; }
  .cls-tabs button:hover { color: var(--tk-ink); }
  .cls-tabs button[aria-selected="true"] { background: var(--tk-raised); color: var(--tk-ink); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
  .cls-tabs button:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .cls-tabs .n { font-variant-numeric: tabular-nums; color: var(--tk-ink-3); font-weight: 500; }

  .cls-bar { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; margin-bottom: .9rem; }
  .cls-bar .sp-search { flex: 1 1 260px; max-width: 420px; }
  .cls-bar .grow { flex: 1; }
  .cls-bar select.sp-ctl { width: auto; min-width: 220px; }

  .cls-hub .sp-row .sp-meta .sep { margin: 0 .35rem; color: var(--tk-border-strong); }
  .cls-state { padding: 2rem 1rem; text-align: center; color: var(--tk-ink-3); font-size: .875rem; }
  .cls-state.is-bad { color: var(--tk-bad); }

  .cls-table td.num, .cls-table th.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .cls-table td .g { display: block; font-size: .72rem; color: var(--tk-ink-3); }
  .cls-table td.name { min-width: 180px; }
  .cls-table td.name .code { display: block; font-size: .75rem; color: var(--tk-ink-3); }

  .cls-cols { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem; }
  .cls-tally { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; margin: 0; }
  .cls-tally div { padding: .65rem .75rem; border: 1px solid var(--tk-border); border-radius: 10px; background: var(--tk-surface); }
  .cls-tally dt { font-size: .75rem; font-weight: 500; color: var(--tk-ink-3); }
  .cls-tally dd { margin: .15rem 0 0; font-size: 1.15rem; font-weight: 700; font-variant-numeric: tabular-nums; color: var(--tk-ink); }
  .cls-today { display: grid; gap: .6rem; margin-top: 1rem; font-size: .8125rem; color: var(--tk-ink-2); }
  .cls-today .row { display: grid; grid-template-columns: 56px 1fr auto; align-items: center; gap: .6rem; }
  .cls-meter { height: 6px; border-radius: 3px; background: var(--tk-surface-2); overflow: hidden; }
  .cls-meter span { display: block; height: 100%; border-radius: 3px; }
  .cls-meter .m { background: var(--brand); }
  .cls-meter .f { background: #0d9488; }
  body[data-theme="dark"] .cls-meter .m { background: var(--brand-400); }
  body[data-theme="dark"] .cls-meter .f { background: #2dd4bf; }
  .cls-meter .p { background: var(--tk-primary); }
  .cls-subjects { list-style: none; margin: 0; padding: 0; display: grid; gap: .55rem; font-size: .8125rem; }
  .cls-subjects li { display: grid; grid-template-columns: minmax(90px, 1fr) 2fr auto; gap: .6rem; align-items: center; color: var(--tk-ink-2); }
  .cls-subjects .v { font-variant-numeric: tabular-nums; font-weight: 600; color: var(--tk-ink); }
  .cls-best { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: .9rem; }
  .cls-plain { list-style: none; margin: 0; padding: 0; }
  .cls-plain li { display: flex; justify-content: space-between; gap: .75rem; padding: .5rem 0; border-bottom: 1px solid var(--tk-border); font-size: .8125rem; }
  .cls-plain li:last-child { border-bottom: 0; }
  .cls-plain a { color: var(--tk-ink); font-weight: 600; text-decoration: none; }
  .cls-plain a:hover { color: var(--tk-primary); }
  .cls-plain .code { color: var(--tk-ink-3); font-weight: 400; margin-left: .35rem; }
  .cls-plain .v { font-variant-numeric: tabular-nums; white-space: nowrap; }
  .cls-foot { margin-top: .9rem; font-size: .8125rem; color: var(--tk-ink-3); }

  @media (max-width: 575.98px) {
    .cls-tabs { display: flex; }
    .cls-tabs button { flex: 1 0 auto; justify-content: center; }
    .cls-tally { grid-template-columns: repeat(2, 1fr); }
    .cls-bar select.sp-ctl { min-width: 0; width: 100%; }
    .cls-hub .sp-head-actions { width: 100%; }
    .cls-hub .sp-head-actions .sp-button { flex: 1 1 auto; justify-content: center; }
  }
  @media (prefers-reduced-motion: reduce) {
    .cls-tabs button { transition: none; }
  }
</style>
@endsection

@section('content')
<div class="sp-page cls-hub">
  <a href="{{ route('classes.index') }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> All classes</a>

  <x-sp.page-header :eyebrow="$classroom->active ? 'Class' : 'Class · deactivated'">
    <x-slot:heading><span class="lvl">{{ $classroom->level_name }}</span> {{ $classroom->name }}</x-slot:heading>
    <p class="cls-lede">
      <span><i class="bx bx-user-voice" aria-hidden="true"></i>
        @if ($teacher){{ $teacher->name }}@else<span class="none">No class teacher</span>@endif
      </span>
      @if ($classroom->building || $classroom->room)
        <span><i class="bx bx-building" aria-hidden="true"></i>{{ collect([$classroom->building, $classroom->room])->filter()->implode(' · ') }}</span>
      @endif
      @if ($termLabel)
        <span><i class="bx bx-calendar" aria-hidden="true"></i>{{ $termLabel }}</span>
      @endif
      <span class="sp-pill {{ $classroom->active ? 'on' : 'off' }}">{{ $classroom->active ? 'Active' : 'Deactivated' }}</span>
    </p>
    <x-slot:actions>
      @can('edit classes')
        <a href="{{ route('classes.index', ['edit' => $classroom->id]) }}" class="sp-button sp-quiet"><i class="bx bx-cog" aria-hidden="true"></i> Manage class</a>
      @endcan
      <a href="{{ route('attendance.index', ['class_id' => $classroom->id]) }}" class="sp-button sp-quiet"><i class="bx bx-calendar-check" aria-hidden="true"></i> Mark attendance</a>
      <a href="{{ route('results.index', ['class_id' => $classroom->id]) }}" class="sp-button sp-go"><i class="bx bx-edit" aria-hidden="true"></i> Enter marks</a>
    </x-slot:actions>
  </x-sp.page-header>

  <section class="sp-stats" aria-label="Class summary">
    <x-sp.stat :value="number_format($totalStudents)" :label="Str::plural('Student', $totalStudents) . ($classroom->capacity ? ' of ' . number_format($classroom->capacity) . ' places' : '')" />
    <x-sp.stat :value="$males . ' / ' . $females" label="Boys / girls">
      @if ($known > 0)
        <div class="sp-split" role="img" aria-label="{{ $males }} boys, {{ $females }} girls">
          @if ($males)<span class="m" style="width: {{ round($males / $known * 100, 1) }}%"></span>@endif
          @if ($females)<span class="f" style="width: {{ round($females / $known * 100, 1) }}%"></span>@endif
        </div>
        <div class="sp-key" aria-hidden="true"><span><i class="m"></i>Boys</span><span><i class="f"></i>Girls</span></div>
      @endif
    </x-sp.stat>
    <div class="sp-stat">
      @if ($attRate !== null)
        <span class="sp-num cls-att {{ $attClass }}">{{ $fmtPct($attRate) }}</span>
      @else
        <span class="sp-num is-empty">Not marked yet</span>
      @endif
      <span class="sp-lbl">Attendance, last 30 days</span>
    </div>
    <div class="sp-stat">
      @if ($avgMark !== null)
        <span class="sp-num">{{ rtrim(rtrim(number_format((float) $avgMark, 1), '0'), '.') }}</span>
      @else
        <span class="sp-num is-empty">No marks yet</span>
      @endif
      <span class="sp-lbl">Average mark, all exams</span>
    </div>
  </section>

  <div class="cls-tabs" role="tablist" aria-label="Class sections">
    @foreach ($tabs as $key => $name)
      <button type="button" role="tab" id="clsTab-{{ $key }}" aria-controls="clsPanel-{{ $key }}"
        aria-selected="{{ $tab === $key ? 'true' : 'false' }}" tabindex="{{ $tab === $key ? '0' : '-1' }}" data-tab="{{ $key }}">
        {{ $name }}@if ($key === 'students') <span class="n">{{ number_format($totalStudents) }}</span>@endif
      </button>
    @endforeach
  </div>

  {{-- Students --}}
  <div role="tabpanel" id="clsPanel-students" aria-labelledby="clsTab-students" @if ($tab !== 'students') hidden @endif>
    <form method="GET" action="{{ route('classes.show', $classroom->id) }}" class="cls-bar" role="search">
      <input type="hidden" name="tab" value="students">
      <label class="sp-search">
        <i class="bx bx-search" aria-hidden="true"></i>
        <span class="visually-hidden">Search students in this class</span>
        <input type="search" name="search" class="sp-ctl" value="{{ $searchQuery }}" placeholder="Name, student code or legacy code">
      </label>
      <button type="submit" class="sp-button sp-quiet">Search</button>
      @if ($searchQuery !== '')
        <a href="{{ route('classes.show', ['class' => $classroom->id, 'tab' => 'students']) }}" class="sp-button sp-quiet">Clear</a>
      @endif
    </form>

    @if ($students->count())
      @if ($searchQuery !== '')
        <p class="sp-muted mb-2">{{ number_format($students->total()) }} {{ Str::plural('match', $students->total()) }} for “{{ $searchQuery }}”</p>
      @endif
      <ul class="sp-list">
        @foreach ($students as $student)
          @php
            $full = trim(collect([$student->first_name, $student->surname, $student->other_names])->filter()->implode(' '));
            $initials = Str::upper(Str::substr((string) $student->first_name, 0, 1) . Str::substr((string) $student->surname, 0, 1));
          @endphp
          <li>
            <a class="sp-row" href="{{ route('students.show', $student->id) }}">
              <span class="sp-ava" data-tone="{{ $student->id % 5 }}" aria-hidden="true">{{ $initials ?: '?' }}</span>
              <span>
                <span class="sp-rowname">{{ $full ?: 'Unnamed student' }}</span>
                <span class="sp-meta">
                  {{ $student->student_code ?: 'No code' }}
                  @if ($student->legacy_code)<span class="sep">·</span>{{ $student->legacy_code }}@endif
                  @if ($student->gender)<span class="sep">·</span>{{ ucfirst(strtolower(trim($student->gender))) }}@endif
                </span>
              </span>
              <span class="sp-end"><i class="bx bx-chevron-right" aria-hidden="true"></i></span>
            </a>
          </li>
        @endforeach
      </ul>
      <x-sp.pager :paginator="$students" />
    @elseif ($searchQuery !== '')
      <x-sp.empty icon="bx-search" title="No students match “{{ $searchQuery }}”" text="Try part of the name, or the student code." />
    @else
      <x-sp.empty icon="bx-group" title="No students in this class yet" text="Students appear here once they are admitted or promoted into {{ $classLabel }}." />
    @endif
  </div>

  {{-- Marks --}}
  <div role="tabpanel" id="clsPanel-marks" aria-labelledby="clsTab-marks" @if ($tab !== 'marks') hidden @endif>
    <div class="cls-bar">
      <label class="visually-hidden" for="clsExam">Exam</label>
      <select id="clsExam" class="sp-ctl" disabled><option>Loading exams…</option></select>
      <span class="grow"></span>
      <a id="clsSheetLink" href="#" class="sp-button sp-quiet" hidden><i class="bx bx-table" aria-hidden="true"></i> Full mark sheet</a>
    </div>
    <div id="clsMarks" aria-live="polite"><p class="cls-state">Loading marks…</p></div>
  </div>

  {{-- Attendance --}}
  <div role="tabpanel" id="clsPanel-attendance" aria-labelledby="clsTab-attendance" @if ($tab !== 'attendance') hidden @endif>
    @if (!$attMarked)
      <x-sp.empty icon="bx-calendar-x" title="Attendance not marked yet" text="Nothing has been recorded for {{ $classLabel }} in the last 30 days.">
        <a href="{{ route('attendance.index', ['class_id' => $classroom->id]) }}" class="sp-button sp-go">Mark attendance</a>
      </x-sp.empty>
    @else
      <div class="cls-cols">
        <x-sp.box title="Last 30 days" id="clsAtt30">
          <dl class="cls-tally">
            <div><dt>Present</dt><dd>{{ number_format($att['present']) }}</dd></div>
            <div><dt>Absent</dt><dd>{{ number_format($att['absent']) }}</dd></div>
            <div><dt>Late</dt><dd>{{ number_format($att['late']) }}</dd></div>
            <div><dt>Excused</dt><dd>{{ number_format($att['excused']) }}</dd></div>
          </dl>
          @php $today = $att['today_by_gender'] ?? null; @endphp
          @if ($today && (($today['male']['total'] ?? 0) + ($today['female']['total'] ?? 0)) > 0)
            <div class="cls-today">
              <strong>Present today</strong>
              @foreach (['male' => ['Boys', 'm'], 'female' => ['Girls', 'f']] as $g => [$gl, $gc])
                @php $row = $today[$g] ?? ['present' => 0, 'total' => 0, 'percentage' => 0]; @endphp
                <div class="row">
                  <span>{{ $gl }}</span>
                  <div class="cls-meter" role="img" aria-label="{{ $row['present'] }} of {{ $row['total'] }} {{ strtolower($gl) }} present"><span class="{{ $gc }}" style="width: {{ min(100, (float) $row['percentage']) }}%"></span></div>
                  <span class="sp-muted">{{ $row['present'] }} / {{ $row['total'] }}</span>
                </div>
              @endforeach
            </div>
          @else
            <p class="cls-foot">Today's register has not been marked.</p>
          @endif
          <p class="cls-foot">{{ number_format($att['total_records']) }} records in total. <a href="{{ route('attendance.index', ['class_id' => $classroom->id]) }}">Open the register</a></p>
        </x-sp.box>

        <x-sp.box title="Needs attention" id="clsAttRisk">
          @if ($atRisk->isEmpty() && $mostAbsent->isEmpty())
            <p class="sp-muted mb-0">No student is below 75% attendance and nobody has been absent in the last 30 days.</p>
          @endif
          @if ($atRisk->isNotEmpty())
            <p class="sp-muted mb-1">Below 75% attendance</p>
            <ul class="cls-plain mb-3">
              @foreach ($atRisk as $s)
                <li><span><a href="{{ route('students.show', $s['id']) }}">{{ $s['name'] }}</a><span class="code">{{ $s['code'] }}</span></span><span class="v sp-pill bad">{{ $fmtPct($s['attendance_rate']) }}</span></li>
              @endforeach
            </ul>
          @endif
          @if ($mostAbsent->isNotEmpty())
            <p class="sp-muted mb-1">Most days absent</p>
            <ul class="cls-plain">
              @foreach ($mostAbsent as $s)
                <li><span><a href="{{ route('students.show', $s['id']) }}">{{ $s['name'] }}</a><span class="code">{{ $s['code'] }}</span></span><span class="v">{{ $s['absent_days'] }} {{ Str::plural('day', $s['absent_days']) }}</span></li>
              @endforeach
            </ul>
          @endif
        </x-sp.box>
      </div>
    @endif

    @if ($perf && !empty($perf['all']))
      <x-sp.box title="Subject averages, all exams" id="clsSubj" class="mt-3">
        <div class="cls-best">
          @if ($perf['best'])<span class="sp-pill on">Strongest: {{ $perf['best']['name'] }} · {{ round($perf['best']['average'], 1) }}</span>@endif
          @if ($perf['worst'] && $perf['worst']['subject_id'] !== ($perf['best']['subject_id'] ?? null))<span class="sp-pill warn">Weakest: {{ $perf['worst']['name'] }} · {{ round($perf['worst']['average'], 1) }}</span>@endif
        </div>
        <ul class="cls-subjects">
          @foreach ($perf['all'] as $sub)
            <li>
              <span>{{ $sub['name'] }}</span>
              <div class="cls-meter" aria-hidden="true"><span class="p" style="width: {{ max(0, min(100, (float) $sub['average'])) }}%"></span></div>
              <span class="v">{{ round($sub['average'], 1) }}</span>
            </li>
          @endforeach
        </ul>
      </x-sp.box>
    @endif
  </div>

  {{-- Reports --}}
  <div role="tabpanel" id="clsPanel-reports" aria-labelledby="clsTab-reports" @if ($tab !== 'reports') hidden @endif>
    <div class="cls-bar">
      <p class="sp-muted mb-0">One row per exam this class sat. Open the mark sheet for positions and divisions.</p>
      <span class="grow"></span>
      <a href="{{ route('report-cards.index') }}" class="sp-button sp-quiet"><i class="bx bx-printer" aria-hidden="true"></i> Print report cards</a>
    </div>
    <div id="clsReports" aria-live="polite"><p class="cls-state">Loading reports…</p></div>
  </div>
</div>
@endsection

@section('page-script')
<script>
(function () {
  var marksUrl = @json(route('classes.api.marks', $classroom->id));
  var reportsUrl = @json(route('classes.api.reports', $classroom->id));
  var sheetUrl = @json(route('results.class-summary'));
  var classId = @json($classroom->id);
  var loaded = {};

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined && text !== null) n.textContent = String(text);
    return n;
  }
  function state(box, text, bad) {
    box.replaceChildren(el('p', 'cls-state' + (bad ? ' is-bad' : ''), text));
  }
  function sheetHref(examId) {
    return sheetUrl + '?exam_id=' + encodeURIComponent(examId) + '&class_id=' + encodeURIComponent(classId);
  }
  function getJson(url) {
    return fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (d) { if (!r.ok || d.success === false) throw new Error(d.message || 'Request failed'); return d; }); });
  }

  /* Tabs */
  var tabs = Array.prototype.slice.call(document.querySelectorAll('.cls-tabs [role="tab"]'));
  function select(tab, focus) {
    tabs.forEach(function (t) {
      var on = t === tab;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
    });
    if (focus) tab.focus();
    var key = tab.dataset.tab;
    try {
      var u = new URL(window.location.href);
      u.searchParams.set('tab', key);
      history.replaceState(null, '', u);
    } catch (e) {}
    load(key);
  }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { select(t, false); });
    t.addEventListener('keydown', function (e) {
      var j = null;
      if (e.key === 'ArrowRight') j = (i + 1) % tabs.length;
      else if (e.key === 'ArrowLeft') j = (i - 1 + tabs.length) % tabs.length;
      else if (e.key === 'Home') j = 0;
      else if (e.key === 'End') j = tabs.length - 1;
      if (j !== null) { e.preventDefault(); select(tabs[j], true); }
    });
  });

  function load(key) {
    if (loaded[key]) return;
    if (key === 'marks') { loaded[key] = true; loadMarks(''); }
    if (key === 'reports') { loaded[key] = true; loadReports(); }
  }

  /* Marks */
  var examSel = document.getElementById('clsExam');
  var marksBox = document.getElementById('clsMarks');
  var sheetLink = document.getElementById('clsSheetLink');
  examSel.addEventListener('change', function () { loadMarks(examSel.value); });

  function loadMarks(examId) {
    state(marksBox, 'Loading marks…');
    getJson(marksUrl + (examId ? '?exam_id=' + encodeURIComponent(examId) : ''))
      .then(function (d) { renderMarks(d); })
      .catch(function () { state(marksBox, 'Marks could not be loaded. Refresh the page to try again.', true); });
  }

  function renderMarks(d) {
    var exams = d.exams || [];
    examSel.replaceChildren();
    if (!exams.length) {
      examSel.appendChild(el('option', null, 'No exams yet'));
      examSel.disabled = true;
      sheetLink.hidden = true;
      state(marksBox, 'No exams have been set up for this class yet. Marks show here once an exam is created and scores are entered.');
      return;
    }
    exams.forEach(function (x) {
      var o = el('option', null, x.term ? x.name + ' · ' + x.term : x.name);
      o.value = x.id;
      if (String(x.id) === String(d.exam_id)) o.selected = true;
      examSel.appendChild(o);
    });
    examSel.disabled = false;
    sheetLink.href = sheetHref(d.exam_id);
    sheetLink.hidden = false;

    var subjects = d.subjects || [], students = d.students || [];
    if (!students.length) {
      state(marksBox, 'No marks have been entered for this exam yet.');
      return;
    }
    var wrap = el('div', 'sp-table-wrapper');
    var table = el('table', 'sp-table sp-table-striped cls-table');
    var thead = el('thead'), hr = el('tr');
    hr.appendChild(el('th', 'num', 'Pos.'));
    hr.appendChild(el('th', null, 'Student'));
    subjects.forEach(function (s) { var th = el('th', 'num', s.code || s.name); th.title = s.name; hr.appendChild(th); });
    ['Total', 'Average', 'Grade', 'Division'].forEach(function (h) { hr.appendChild(el('th', 'num', h)); });
    thead.appendChild(hr); table.appendChild(thead);

    var tbody = el('tbody');
    students.forEach(function (s) {
      var tr = el('tr');
      tr.appendChild(el('td', 'num', s.class_rank ? s.class_rank + ' / ' + s.total_in_class : '—'));
      var name = el('td', 'name');
      name.appendChild(document.createTextNode(s.student_name || ''));
      if (s.admission_no) name.appendChild(el('span', 'code', s.admission_no));
      tr.appendChild(name);
      subjects.forEach(function (sub) {
        var m = (s.subjects || {})[sub.id];
        var td = el('td', 'num');
        if (m && m.score !== null && m.score !== undefined && m.score !== '') {
          td.appendChild(document.createTextNode(m.score));
          if (m.grade) td.appendChild(el('span', 'g', m.grade));
        } else { td.textContent = '—'; }
        tr.appendChild(td);
      });
      tr.appendChild(el('td', 'num', s.total_marks ?? '—'));
      tr.appendChild(el('td', 'num', s.average ?? '—'));
      tr.appendChild(el('td', 'num', s.overall_grade || '—'));
      tr.appendChild(el('td', 'num', s.division || '—'));
      tbody.appendChild(tr);
    });
    table.appendChild(tbody); wrap.appendChild(table);
    marksBox.replaceChildren(wrap);
  }

  /* Reports */
  var reportsBox = document.getElementById('clsReports');
  function loadReports() {
    state(reportsBox, 'Loading reports…');
    getJson(reportsUrl).then(function (d) {
      var rows = d.reports || [];
      if (!rows.length) {
        state(reportsBox, 'No exam reports yet. A row appears here for each exam once marks are entered.');
        return;
      }
      var wrap = el('div', 'sp-table-wrapper');
      var table = el('table', 'sp-table cls-table');
      var hr = el('tr');
      ['Exam', 'Term', 'Date'].forEach(function (h) { hr.appendChild(el('th', null, h)); });
      ['Students', 'Average'].forEach(function (h) { hr.appendChild(el('th', 'num', h)); });
      hr.appendChild(el('th', null, 'Status'));
      hr.appendChild(el('th', null, ''));
      var thead = el('thead'); thead.appendChild(hr); table.appendChild(thead);
      var tbody = el('tbody');
      rows.forEach(function (r) {
        var tr = el('tr');
        tr.appendChild(el('td', null, r.exam_name || '—'));
        tr.appendChild(el('td', null, r.term_name || '—'));
        tr.appendChild(el('td', null, r.date || '—'));
        tr.appendChild(el('td', 'num', r.students ?? 0));
        tr.appendChild(el('td', 'num', r.average ?? '—'));
        var st = el('td'); var done = /complete|publish/i.test(String(r.status || ''));
        st.appendChild(el('span', 'sp-pill ' + (done ? 'on' : 'warn'), r.status || 'Pending'));
        tr.appendChild(st);
        var act = el('td', 'num');
        var a = el('a', 'sp-button sp-quiet sp-sm', 'Mark sheet');
        a.href = sheetHref(r.exam_id);
        act.appendChild(a); tr.appendChild(act);
        tbody.appendChild(tr);
      });
      table.appendChild(tbody); wrap.appendChild(table);
      reportsBox.replaceChildren(wrap);
    }).catch(function () { state(reportsBox, 'Reports could not be loaded. Refresh the page to try again.', true); });
  }

  var current = tabs.filter(function (t) { return t.getAttribute('aria-selected') === 'true'; })[0];
  if (current) load(current.dataset.tab);
})();
</script>
@endsection
