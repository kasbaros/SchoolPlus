@php
  // The controller filters teachers by status = 1, but status is stored as 'active', so fall back here (UI-only fix).
  $pickTeachers = $allTeachers->isNotEmpty()
    ? $allTeachers
    : \App\Models\Teacher::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();
  $headsOf    = \App\Models\Department::whereNotNull('head_of_department_id')->pluck('name', 'head_of_department_id');
  $deptTotal  = \App\Models\Department::count();
  $deptOn     = \App\Models\Department::where('is_active', true)->count();
  $deptHod    = \App\Models\Department::whereNotNull('head_of_department_id')->count();
  $placed     = \App\Models\Teacher::whereHas('departments')->count();
  $staffTotal = $teachersStats['totalTeachers'] ?? \App\Models\Teacher::count();
  $activeNow  = $pickTeachers->count();
  $minNeed    = (int) ($minTeachersRequired ?? 0);
  $canCreate  = $minNeed === 0 || $activeNow >= $minNeed;
  $short      = max(0, $minNeed - $activeNow);
  $departments->load('subjects');
@endphp

@extends('layouts/contentNavbarLayout')

@section('title', 'Departments')

@section('vendor-style')
  @include('content.departments._styles')
@endsection

@section('content')
<div class="sp-page">
  <div data-flash-slot></div>

  <header class="sp-head">
    <div>
      <p class="sp-eyebrow">Staff</p>
      <h1 class="sp-title">Departments</h1>
      <p class="sp-lede">Group teachers and subjects, and choose who leads each group.</p>
    </div>
    <div class="sp-head-actions">
      <button type="button" class="sp-button sp-go" data-act="create" @unless ($canCreate) disabled aria-describedby="dptGate" @endunless>
        <i class="bx bx-plus" aria-hidden="true"></i> New department
      </button>
    </div>
  </header>

  @unless ($canCreate)
    <div class="dpt-gate" id="dptGate" role="status">
      <i class="bx bx-error" aria-hidden="true"></i>
      <div style="flex:1 1 auto">
        <strong>Add {{ $short }} more {{ Str::plural('teacher', $short) }} to create departments</strong>
        <p>Departments need at least {{ $minNeed }} active teachers. You have {{ $activeNow }}. <a href="{{ route('teachers.index') }}">Go to teachers</a></p>
        <span class="dpt-meter" role="img" aria-label="{{ $activeNow }} of {{ $minNeed }} teachers">
          <span style="width: {{ min(100, round($activeNow / max(1, $minNeed) * 100)) }}%"></span>
        </span>
      </div>
    </div>
  @endunless

  @if ($deptTotal > 0)
    <section class="sp-stats" aria-label="Summary">
      <div class="sp-stat">
        <span class="sp-num">{{ number_format($deptTotal) }}</span>
        <span class="sp-lbl">{{ Str::plural('Department', $deptTotal) }}</span>
      </div>
      <div class="sp-stat">
        <span class="sp-num">{{ number_format($deptOn) }}</span>
        <span class="sp-lbl">Active</span>
      </div>
      <div class="sp-stat">
        <span class="sp-num">{{ $deptHod }} <small>/ {{ $deptTotal }}</small></span>
        <span class="sp-lbl">Have a head</span>
      </div>
      <div class="sp-stat">
        <span class="sp-num">{{ $placed }} <small>/ {{ $staffTotal }}</small></span>
        <span class="sp-lbl">Teachers placed</span>
        @if ($placed < $staffTotal)
          <a class="sp-key" href="{{ route('teachers.index') }}">See teachers <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
        @endif
      </div>
    </section>

    <form class="sp-filters" role="search" id="dptFilters">
      <label class="sp-search">
        <i class="bx bx-search" aria-hidden="true"></i>
        <span class="visually-hidden">Search departments</span>
        <input type="search" class="sp-ctl" id="dptSearch" placeholder="Search by name, code or head" autocomplete="off">
      </label>
      <div class="sp-seg" role="group" aria-label="Status">
        <button type="button" data-status="" aria-pressed="true">All</button>
        <button type="button" data-status="1" aria-pressed="false">Active</button>
        <button type="button" data-status="0" aria-pressed="false">Inactive</button>
      </div>
    </form>
  @endif

  @if ($deptTotal === 0)
    <div class="sp-empty">
      <div class="ico"><i class="bx bx-buildings" aria-hidden="true"></i></div>
      <h2>Create your first department</h2>
      <p>Departments group teachers and subjects, for example Sciences or Languages, each with a head.</p>
      <button type="button" class="sp-button sp-go" data-act="create" @unless ($canCreate) disabled @endunless>
        <i class="bx bx-plus" aria-hidden="true"></i> New department
      </button>
    </div>
  @else
    <div class="sp-roster">
      <section aria-labelledby="dptListTitle">
        <h2 id="dptListTitle" class="visually-hidden">Departments</h2>
        <ul class="sp-list" id="dptList">
          @foreach ($departments as $d)
            @php
              $hodName = $d->headOfDepartment ? trim($d->headOfDepartment->first_name . ' ' . $d->headOfDepartment->last_name) : null;
              $search  = Str::lower(implode(' ', array_filter([$d->name, $d->code, $hodName])));
            @endphp
            <li data-search="{{ $search }}" data-active="{{ $d->is_active ? '1' : '0' }}">
              <a class="sp-row" href="{{ route('departments.show', $d) }}" data-id="{{ $d->id }}">
                <span class="dpt-badge {{ $d->is_active ? '' : 'off' }}" aria-hidden="true">{{ $d->code ?: mb_substr($d->name, 0, 3) }}</span>
                <span>
                  <span class="sp-rowname">{{ $d->name }}</span>
                  <span class="sp-meta">
                    {{ $hodName ?: 'No head' }} · {{ $d->teachers_count }} {{ Str::plural('teacher', $d->teachers_count) }} · {{ $d->subjects_count }} {{ Str::plural('subject', $d->subjects_count) }}
                  </span>
                </span>
                <span class="sp-end">
                  @unless ($d->is_active)<span class="sp-pill off">Inactive</span>@endunless
                </span>
              </a>
            </li>
          @endforeach
        </ul>
        <p class="sp-muted" id="dptNoMatch" hidden style="padding: 1rem 0">No departments on this page match. Try another search.</p>

        <x-sp.pager :paginator="$departments" />
      </section>

      <aside class="sp-pane" id="dptPane" aria-live="polite" aria-label="Department details">
        <div class="sp-pane-empty" id="dptPaneEmpty">Select a department to see its teachers and subjects.</div>
        @foreach ($departments as $d)
          <article data-id="{{ $d->id }}" hidden>
            @include('content.departments._detail', ['d' => $d, 'headsOf' => $headsOf])
          </article>
        @endforeach
      </aside>
    </div>
  @endif
</div>

@include('content.departments._modals', ['pickTeachers' => $pickTeachers, 'commonDepartments' => $commonDepartments ?? []])
@endsection

@section('page-script')
@include('content.departments._script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var list = document.getElementById('dptList');
  var pane = document.getElementById('dptPane');
  if (!list || !pane) return;
  var wide = window.matchMedia('(min-width: 992px)');
  var rows = function () { return Array.prototype.slice.call(list.querySelectorAll('li:not([hidden]) .sp-row')); };

  function select(id, focus) {
    var found = false;
    pane.querySelectorAll('article').forEach(function (a) { var on = a.dataset.id === id; a.hidden = !on; found = found || on; });
    document.getElementById('dptPaneEmpty').hidden = found;
    list.querySelectorAll('.sp-row').forEach(function (r) {
      if (r.dataset.id === id) { r.setAttribute('aria-current', 'true'); if (focus) r.focus(); }
      else r.removeAttribute('aria-current');
    });
  }

  var wanted = new URLSearchParams(location.search).get('d');
  var start = (wanted && list.querySelector('.sp-row[data-id="' + CSS.escape(wanted) + '"]')) || list.querySelector('.sp-row');
  if (wide.matches && start) select(start.dataset.id, false);

  list.addEventListener('click', function (e) {
    var row = e.target.closest('.sp-row');
    if (!row || !wide.matches || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return; // narrow screens and new-tab clicks open the page
    e.preventDefault();
    select(row.dataset.id, false);
  });

  list.addEventListener('keydown', function (e) {
    if (!wide.matches || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp')) return;
    var all = rows();
    var i = all.indexOf(document.activeElement);
    if (i < 0) return;
    e.preventDefault();
    var next = all[Math.min(all.length - 1, Math.max(0, i + (e.key === 'ArrowDown' ? 1 : -1)))];
    select(next.dataset.id, true);
  });

  /* ---- Client-side filter (current page) ---- */
  var search = document.getElementById('dptSearch');
  var seg = document.querySelectorAll('#dptFilters .sp-seg button');
  var noMatch = document.getElementById('dptNoMatch');
  var status = '';

  function applyFilter() {
    var q = (search.value || '').trim().toLowerCase();
    var shown = 0;
    list.querySelectorAll('li').forEach(function (li) {
      var ok = (!q || li.dataset.search.indexOf(q) !== -1) && (status === '' || li.dataset.active === status);
      li.hidden = !ok;
      if (ok) shown++;
    });
    noMatch.hidden = shown > 0;
    var cur = list.querySelector('.sp-row[aria-current="true"]');
    if (wide.matches && (!cur || cur.closest('li').hidden)) {
      var first = rows()[0];
      if (first) select(first.dataset.id, false); else select('', false);
    }
  }

  document.getElementById('dptFilters').addEventListener('submit', function (e) { e.preventDefault(); });
  if (search) search.addEventListener('input', applyFilter);
  seg.forEach(function (b) {
    b.addEventListener('click', function () {
      status = b.dataset.status;
      seg.forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
      applyFilter();
    });
  });
});
</script>
@endsection
