@extends('layouts/contentNavbarLayout')
@section('title', 'Students')

@section('vendor-style')
  <style>
    /* Students hub: numbers rail, grouped roster, profile pane. Colours come from the SP kit (--tk-*). */
    .sh { max-width: none; }
    .sh {
      --sh-total: var(--tk-primary); --sh-male: #2563eb; --sh-female: #db2777;
      --sh-boarding: #7c3aed; --sh-day: #b45309; --sh-new: #047857;
    }
    body[data-theme="dark"] .sh {
      --sh-male: #93c5fd; --sh-female: #f9a8d4; --sh-boarding: #c4b5fd; --sh-day: #fcd34d; --sh-new: #6ee7b7;
    }
    .sh ::selection { background: var(--tk-primary-soft); color: var(--tk-ink); }

    .sh-layout { display: grid; grid-template-columns: 288px minmax(0, 1fr); gap: 1.25rem; align-items: start; }

    /* ---- Numbers rail ---- */
    .sh-rail { display: flex; flex-direction: column; gap: .85rem; padding: 0; } /* demo.css pads every <aside> 24px */
    .sh-rail-head { display: flex; justify-content: space-between; align-items: baseline; gap: .5rem; padding: 0 .15rem; }
    .sh-rail-head h2 { margin: 0; font-size: .875rem; font-weight: 600; color: var(--tk-ink); }
    .sh-rail-head span { font-size: .75rem; color: var(--tk-ink-3); }
    .sh-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; }
    .sh-stat {
      --tone: var(--sh-total);
      display: flex; flex-direction: column; align-items: flex-start; gap: .35rem; width: 100%; min-width: 0;
      padding: .8rem .8rem .75rem; border-radius: var(--tk-radius); text-align: left; cursor: pointer;
      background: var(--tk-surface); border: 1px solid var(--tk-border); color: var(--tk-ink);
      transition: border-color 160ms ease, background-color 160ms ease, transform 160ms var(--tk-ease);
    }
    .sh-stat:hover { border-color: var(--tk-border-strong); }
    .sh-stat:active { transform: scale(.98); }
    .sh-stat[aria-pressed="true"] { border-color: var(--tone); background: var(--tk-surface-2); box-shadow: inset 0 0 0 1px var(--tone); }
    .sh-stat:focus-visible, .sh-class:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
    .sh-stat[disabled] { cursor: default; opacity: .75; }
    .sh-stat .ico { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--tone); background: color-mix(in srgb, var(--tone) 13%, transparent); font-size: 1.05rem; }
    .sh-stat .num { font-size: 1.45rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .sh-stat .lbl { font-size: .8125rem; color: var(--tk-ink-2); }
    .sh-stat .bar { display: block; width: 100%; height: 4px; border-radius: 99px; background: var(--tk-surface-2); overflow: hidden; }
    .sh-stat .bar i { display: block; height: 100%; border-radius: 99px; background: var(--tone); }
    .sh-stat .share { font-size: .75rem; color: var(--tk-ink-3); }
    .sh-stat.t-male { --tone: var(--sh-male); } .sh-stat.t-female { --tone: var(--sh-female); }
    .sh-stat.t-boarding { --tone: var(--sh-boarding); } .sh-stat.t-day { --tone: var(--sh-day); } .sh-stat.t-new { --tone: var(--sh-new); }

    .sh-card { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
    .sh-classes { padding: .85rem .9rem; display: flex; flex-direction: column; gap: .15rem; }
    .sh-classes h2 { margin: 0 0 .35rem; font-size: .875rem; font-weight: 600; color: var(--tk-ink); }
    .sh-class { display: grid; grid-template-columns: 52px 1fr 36px; align-items: center; gap: .6rem; width: 100%; padding: .3rem .35rem; border: 0; border-radius: 7px; background: transparent; color: var(--tk-ink); font-size: .8125rem; text-align: left; cursor: pointer; }
    .sh-class:hover { background: var(--tk-surface-2); }
    .sh-class[aria-pressed="true"] { background: var(--tk-primary-soft); }
    .sh-class .lv { color: var(--tk-ink-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .sh-class .track { display: block; height: 8px; border-radius: 99px; background: var(--tk-surface-2); overflow: hidden; }
    .sh-class .track i { display: block; height: 100%; border-radius: 99px; background: var(--tk-primary); }
    .sh-class .n { text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
    .sh-inactive-link { align-self: flex-start; display: inline-flex; align-items: center; gap: .35rem; border: 0; background: none; padding: .2rem .15rem; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-2); cursor: pointer; }
    .sh-inactive-link:hover, .sh-inactive-link[aria-pressed="true"] { color: var(--tk-primary); }

    /* ---- Roster ---- */
    .sh-main { min-width: 0; overflow: hidden; container-type: inline-size; }
    /* When the profile pane squeezes the roster, the pane already shows type and phone. */
    @container (max-width: 760px) { .sh-table .c-type, .sh-table .c-phone { display: none; } }
    @container (max-width: 520px) { .sh-table .c-section { display: none; } .sh-bar .sp-seg { width: 100%; } }
    .sh-bar { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; padding: .75rem .85rem; border-bottom: 1px solid var(--tk-border); min-height: 66px; }
    .sh-bar .sp-search { flex: 1 1 220px; }
    .sh-bar .sp-seg button { display: inline-flex; align-items: center; height: 32px; padding: 0 .75rem; border: 0; border-radius: 7px; background: transparent; font-weight: 600; font-size: .8125rem; color: var(--tk-ink-2); cursor: pointer; }
    .sh-bar .sp-seg button:hover { color: var(--tk-ink); }
    .sh-bar .sp-seg button[aria-pressed="true"] { background: var(--tk-raised); color: var(--tk-ink); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
    body[data-theme="dark"] .sh-bar .sp-seg button[aria-pressed="true"] { background: rgba(255, 255, 255, .12); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08); }
    .sh-bar .sp-seg button:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
    .sh-seg-lbl { font-size: .75rem; color: var(--tk-ink-3); padding: 0 .35rem 0 .45rem; align-self: center; }
    .sh-chips { display: flex; flex-wrap: wrap; gap: .4rem; padding: .55rem .85rem; border-bottom: 1px solid var(--tk-border); }
    .sh-chips:empty { display: none; }
    .sh-chip { display: inline-flex; align-items: center; gap: .3rem; height: 28px; padding: 0 .35rem 0 .65rem; border-radius: 99px; border: 1px solid var(--tk-border-strong); background: var(--tk-surface-2); font-size: .8125rem; color: var(--tk-ink); }
    .sh-chip button { width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 50%; background: transparent; color: var(--tk-ink-3); cursor: pointer; }
    .sh-chip button:hover { background: var(--tk-border); color: var(--tk-ink); }

    .sh-sel { background: var(--tk-primary-soft); border-bottom-color: var(--tk-primary); }
    .sh-sel strong { font-size: .9375rem; margin-right: .35rem; color: var(--tk-ink); }
    .sh-sel .grow { flex: 1; }

    .sh-group + .sh-group { border-top: 1px solid var(--tk-border); }
    .sh-ghead { display: flex; flex-wrap: wrap; align-items: center; gap: .55rem .7rem; padding: .6rem .85rem; background: var(--tk-surface-2); }
    .sh-ghead input, .sh-table input { width: 16px; height: 16px; accent-color: var(--tk-primary); cursor: pointer; }
    .sh-gtoggle { display: inline-flex; align-items: center; gap: .5rem; border: 0; background: none; padding: .2rem 0; color: var(--tk-ink); cursor: pointer; }
    .sh-gtoggle:focus-visible, .sh-name:focus-visible, .sh-more:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; border-radius: 4px; }
    .sh-gtoggle .bx { font-size: 1.15rem; color: var(--tk-ink-3); transition: transform 160ms var(--tk-ease); }
    .sh-gtoggle[aria-expanded="true"] .bx { transform: rotate(90deg); }
    .sh-gtitle { font-weight: 700; font-size: .9375rem; }
    .sh-gcount { font-size: .8125rem; color: var(--tk-ink-3); }
    .sh-gchips { display: flex; flex-wrap: wrap; gap: .35rem; }
    .sh-gchips span { font-size: .75rem; padding: .15rem .5rem; border-radius: 99px; border: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink-2); }

    .sh-scroll { overflow-x: auto; }
    .sh-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .875rem; }
    .sh-table th { text-align: left; font-weight: 500; font-size: .75rem; color: var(--tk-ink-3); padding: .5rem .75rem; border-bottom: 1px solid var(--tk-border); white-space: nowrap; }
    .sh-table td { padding: .55rem .75rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; color: var(--tk-ink-2); }
    .sh-table tbody tr:last-child td { border-bottom: 0; }
    .sh-table tbody tr:hover td { background: var(--tk-surface-2); }
    .sh-table tbody tr.is-ticked td { background: var(--tk-primary-soft); }
    .sh-table tbody tr.is-open td { background: var(--tk-primary-soft); }
    .sh-table tbody tr.is-open td:first-child { box-shadow: inset 2px 0 0 var(--tk-primary); }
    .sh-table .c-tick { width: 44px; }
    .sh-name { display: flex; flex-direction: column; gap: .1rem; border: 0; background: none; padding: 0; text-align: left; color: var(--tk-ink); cursor: pointer; max-width: 100%; }
    .sh-name b { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .sh-name:hover b { color: var(--tk-primary); }
    .sh-name small { font-size: .75rem; color: var(--tk-ink-3); }
    .sh-muted { color: var(--tk-ink-3); font-size: .8125rem; }
    .sh-pill { display: inline-flex; align-items: center; height: 22px; padding: 0 .5rem; border-radius: 99px; font-size: .75rem; font-weight: 600; background: var(--tk-ok-soft); color: var(--tk-ok); }
    .sh-pill.new { background: color-mix(in srgb, var(--sh-new) 14%, transparent); color: var(--sh-new); }
    .sh-pill.off { background: var(--tk-bad-soft); color: var(--tk-bad); }
    .sh-more { width: 100%; height: 40px; border: 0; border-top: 1px solid var(--tk-border); background: transparent; color: var(--tk-primary); font-weight: 600; font-size: .8125rem; cursor: pointer; }
    .sh-more:hover { background: var(--tk-surface-2); }
    .sh-foot { padding: .65rem .85rem; font-size: .75rem; color: var(--tk-ink-3); border-top: 1px solid var(--tk-border); }
    .sh-none { padding: 2.5rem 1rem; text-align: center; color: var(--tk-ink-2); }
    .sh-none p { margin: 0 0 .75rem; }

    /* ---- Profile pane ---- */
    /* Profile: a drawer that pulls out from the right when a student is clicked. */
    .sh-pane { position: fixed; top: 0; right: 0; bottom: 0; width: min(400px, 100vw); z-index: 1045; border-radius: 0; border-width: 0 0 0 1px; overflow-y: auto; overscroll-behavior: contain; background: var(--tk-raised); box-shadow: -16px 0 40px rgba(15, 23, 42, .2); animation: sh-in 240ms var(--tk-ease); }
    .sh-pane[hidden] { display: none !important; }
    .sh-scrim { position: fixed; inset: 0; z-index: 1044; background: rgba(15, 23, 42, .4); -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px); animation: sh-fade 200ms ease-out; }
    .sh-scrim[hidden] { display: none; }
    @keyframes sh-fade { from { opacity: 0; } }
    .sh-phead { display: flex; gap: .75rem; align-items: flex-start; padding: 1rem 1rem .85rem; }
    .sh-phead .who { flex: 1; min-width: 0; }
    .sh-phead h2 { margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--tk-ink); overflow-wrap: anywhere; }
    .sh-phead p { margin: .15rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }
    .sh-x { width: 32px; height: 32px; flex: none; display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 8px; background: var(--tk-surface-2); color: var(--tk-ink-2); cursor: pointer; font-size: 1.1rem; }
    .sh-x:hover { color: var(--tk-ink); }
    .sh-tiles { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem; padding: 0 1rem .85rem; }
    .sh-tile { background: var(--tk-surface-2); border: 1px solid var(--tk-border); border-radius: 10px; padding: .55rem .7rem; }
    .sh-tile span { display: block; font-size: .75rem; color: var(--tk-ink-3); }
    .sh-tile strong { display: block; margin-top: .1rem; font-size: 1rem; color: var(--tk-ink); }
    .sh-off-note { margin: 0 1rem .85rem; padding: .6rem .75rem; border-radius: 10px; background: var(--tk-bad-soft); color: var(--tk-bad); font-size: .8125rem; }
    .sh-dl { margin: 0; padding: .85rem 1rem; display: grid; grid-template-columns: 118px minmax(0, 1fr); row-gap: .55rem; column-gap: .5rem; font-size: .8125rem; border-top: 1px solid var(--tk-border); }
    .sh-dl dt { color: var(--tk-ink-3); font-weight: 400; }
    .sh-dl dd { margin: 0; color: var(--tk-ink); overflow-wrap: anywhere; }
    .sh-dl dd.missing { color: var(--tk-ink-3); }
    .sh-pactions { display: flex; flex-wrap: wrap; gap: .5rem; padding: .25rem 1rem 1rem; }
    .sh-pactions .sp-button { flex: 1 1 120px; }

    @media (max-width: 991.98px) {
      .sh-layout { grid-template-columns: minmax(0, 1fr); }
      .sh-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
      .sh-table .c-type, .sh-table .c-phone { display: none; }
    }
    @media (max-width: 575.98px) {
      .sh-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .sh-table .c-section { display: none; }
    }
    @keyframes sh-in { from { transform: translateX(24px); opacity: 0; } to { transform: none; opacity: 1; } }
    @media (prefers-reduced-motion: reduce) { .sh-pane, .sh-scrim { animation: none; } .sh-gtoggle .bx, .sh-stat { transition: none; } }
  </style>
@endsection

@section('content')
  @php
    $smsOn = \App\Services\SMS\SMSService::isConnected() && auth()->user()?->can('contact parents');
  @endphp
  <div class="container-xxl flex-grow-1 container-p-y">
  <div class="sp-page sh">

    <x-sp.page-header title="Students" lede="Everyone at the school, grouped so you can work through a class, a stream or a section in one place.">
      <x-slot:actions>
        <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#exportModal">
          <i class="bx bx-export" aria-hidden="true"></i> Export
        </button>
        <a href="{{ route('bulk-students.index') }}" class="sp-button sp-quiet">
          <i class="bx bx-cloud-upload" aria-hidden="true"></i> Import students
        </a>
        <button type="button" class="sp-button sp-go" onclick="openStudentForm()">
          <i class="bx bx-plus" aria-hidden="true"></i> Add student
        </button>
      </x-slot:actions>
    </x-sp.page-header>

    @if($rows->isEmpty())
      <x-sp.empty icon="bx-group" title="Add your first students" text="Add students one at a time, or import a whole list from Excel.">
        <div style="display:flex;gap:.5rem;justify-content:center;flex-wrap:wrap;margin-top:1rem">
          <button type="button" class="sp-button sp-go" onclick="openStudentForm()"><i class="bx bx-plus" aria-hidden="true"></i> Add student</button>
          <a href="{{ route('bulk-students.index') }}" class="sp-button sp-quiet"><i class="bx bx-cloud-upload" aria-hidden="true"></i> Import students</a>
        </div>
      </x-sp.empty>
    @else
    <div class="sh-layout" id="shLayout">

      {{-- Numbers rail: each card also filters the roster --}}
      <aside class="sh-rail" aria-label="Student numbers">
        <div class="sh-rail-head">
          <h2>At a glance</h2>
          <span>Tap a card to filter</span>
        </div>
        <div class="sh-stats" id="shStats"></div>
        <section class="sh-card sh-classes" aria-labelledby="shClassesTitle">
          <h2 id="shClassesTitle">Students per class</h2>
          <div id="shClasses"></div>
        </section>
        <button type="button" class="sh-inactive-link" id="shInactive" aria-pressed="false" hidden></button>
      </aside>

      {{-- Grouped roster --}}
      <section class="sh-card sh-main" aria-label="Students">
        <div class="sh-bar" id="shBar">
          <label class="sp-search">
            <i class="bx bx-search" aria-hidden="true"></i>
            <input type="search" class="sp-ctl" id="shSearch" placeholder="Search name, code, guardian or LIN" aria-label="Search students" autocomplete="off">
          </label>
          <div class="sp-seg" role="group" aria-label="Group by">
            <span class="sh-seg-lbl">Group by</span>
            <button type="button" data-group="class">Class</button>
            <button type="button" data-group="stream">Stream</button>
            <button type="button" data-group="section">Section</button>
            <button type="button" data-group="gender">Gender</button>
          </div>
        </div>
        <div class="sh-bar sh-sel" id="shSel" role="toolbar" aria-label="Actions for ticked students" hidden>
          <strong id="shSelCount"></strong>
          @can('edit students')
            <button type="button" class="sp-button sp-quiet sp-sm" data-op="edit"><i class="bx bx-edit" aria-hidden="true"></i> Edit section or type</button>
          @endcan
          @can('manage stream moves')
            <button type="button" class="sp-button sp-quiet sp-sm" data-op="transfer"><i class="bx bx-transfer" aria-hidden="true"></i> Move stream</button>
          @endcan
          <button type="button" class="sp-button sp-quiet sp-sm" data-op="export"><i class="bx bx-export" aria-hidden="true"></i> Export</button>
          @if($smsOn)
            <button type="button" class="sp-button sp-quiet sp-sm" data-op="contact"><i class="bx bx-message-rounded" aria-hidden="true"></i> Text guardians</button>
          @endif
          @can('deactivate students')
            <button type="button" class="sp-button sp-danger sp-sm" data-op="deactivate"><i class="bx bx-user-x" aria-hidden="true"></i> Deactivate</button>
          @endcan
          <span class="grow"></span>
          <button type="button" class="sp-button sp-plain sp-sm" id="shClear">Clear selection</button>
        </div>
        <div class="sh-chips" id="shChips"></div>
        <div id="shGroups" aria-live="polite"></div>
        <div class="sh-foot" id="shFoot"></div>
      </section>

      {{-- Profile pane --}}
      <div class="sh-scrim" id="shScrim" hidden></div>
      <aside class="sh-card sh-pane" id="shPane" role="dialog" aria-modal="true" aria-label="Student profile" hidden></aside>
    </div>
    @endif
  </div>
  </div>

  {{-- Deactivate one student --}}
  <div class="modal fade sp-dialog" id="deactivateModal" tabindex="-1" aria-labelledby="deactivateTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="deactivateForm" method="POST">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title" id="deactivateTitle">Deactivate <span id="deactivateStudentName"></span>?</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted">They leave the active roster, billing and reports. You can reactivate them later.</p>
            <label class="form-label" for="deactivateReason">Reason</label>
            <textarea class="sp-ctl" id="deactivateReason" name="deactivation_reason" rows="3" required maxlength="255" placeholder="For example: transferred to another school"></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-danger-solid">Deactivate</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Reactivate one student --}}
  <div class="modal fade sp-dialog" id="reactivateModal" tabindex="-1" aria-labelledby="reactivateTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="reactivateForm" method="POST">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title" id="reactivateTitle">Reactivate <span id="reactivateStudentName"></span>?</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <label class="form-label" for="reactivateReason">Reason</label>
            <textarea class="sp-ctl" id="reactivateReason" name="reactivation_reason" rows="3" required maxlength="255" placeholder="For example: returned this term"></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go">Reactivate</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Export everyone, or one class --}}
  <div class="modal fade sp-dialog" id="exportModal" tabindex="-1" aria-labelledby="exportTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="GET" action="{{ route('students.export') }}">
          <div class="modal-header">
            <h5 class="modal-title" id="exportTitle">Export students</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body" style="display:grid;gap:.85rem">
            <p class="text-muted mb-0">Downloads a spreadsheet of students with their codes. To export only some students, tick them in the list and use Export there.</p>
            <div>
              <label class="form-label" for="exportClass">Class</label>
              <select class="sp-ctl" id="exportClass" name="class_id">
                <option value="">All classes</option>
                @foreach($classes as $class)
                  <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="form-label" for="exportGender">Gender</label>
              <select class="sp-ctl" id="exportGender" name="gender">
                <option value="">Everyone</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go"><i class="bx bx-download" aria-hidden="true"></i> Export</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  @include('content.students.student-form')
  @include('content.students.bulk-operations-panel')
@endsection

@section('page-script')
  <script>
    const schoolType = @json(Auth::user()->school->type ?? 'primary');
  </script>
  @if($rows->isNotEmpty())
  <script>
  (function () {
    const ALL = @json($rows);
    const BASE = @json(url('/students'));
    const CAN = {
      edit: @json(auth()->user()?->can('edit students') ?? false),
      deactivate: @json(auth()->user()?->can('deactivate students') ?? false),
    };
    const byId = new Map(ALL.map(s => [s.id, s]));
    const store = (k, v) => { try { v === undefined ? localStorage.removeItem(k) : localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} };
    const recall = (k, d) => { try { const v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } };
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const plural = (n, one, many) => n + ' ' + (n === 1 ? one : (many || one + 's'));
    const PAGE = 8;

    const params = new URLSearchParams(location.search);
    const state = {
      view: 'all',
      level: null,
      classId: params.get('class_id') ? Number(params.get('class_id')) : null,
      inactive: params.get('status') === 'inactive',
      search: params.get('search') || '',
      groupBy: recall('sh.groupBy', 'class'),
      open: recall('sh.open', {}),
      more: {},
      ticked: new Set(),
      pane: null,
    };
    if (!['class', 'stream', 'section', 'gender'].includes(state.groupBy)) state.groupBy = 'class';

    const VIEWS = {
      all: { label: 'Total students', icon: 'bx-group', tone: '', f: () => true },
      male: { label: 'Male', icon: 'bx-male', tone: 't-male', f: s => s.gender === 'Male' },
      female: { label: 'Female', icon: 'bx-female', tone: 't-female', f: s => s.gender === 'Female' },
      boarding: { label: 'Boarding', icon: 'bx-moon', tone: 't-boarding', f: s => s.section === 'Boarding' },
      day: { label: 'Day scholars', icon: 'bx-sun', tone: 't-day', f: s => s.section === 'Day' },
      fresh: { label: 'New this term', icon: 'bx-star', tone: 't-new', f: s => s.isNew },
    };

    const el = {
      layout: document.getElementById('shLayout'),
      stats: document.getElementById('shStats'),
      classes: document.getElementById('shClasses'),
      inactive: document.getElementById('shInactive'),
      bar: document.getElementById('shBar'),
      sel: document.getElementById('shSel'),
      selCount: document.getElementById('shSelCount'),
      chips: document.getElementById('shChips'),
      groups: document.getElementById('shGroups'),
      foot: document.getElementById('shFoot'),
      pane: document.getElementById('shPane'),
      scrim: document.getElementById('shScrim'),
      search: document.getElementById('shSearch'),
    };
    el.search.value = state.search;

    const active = ALL.filter(s => !s.inactive);
    const inactiveCount = ALL.length - active.length;

    function pool() { return state.inactive ? ALL.filter(s => s.inactive) : active; }

    function visible() {
      const q = state.search.trim().toLowerCase();
      return pool().filter(s =>
        VIEWS[state.view].f(s)
        && (state.level === null || s.level === state.level)
        && (state.classId === null || s.classId === state.classId)
        && (!q || [s.name, s.code, s.guardian, s.phone, s.lin].some(v => v && String(v).toLowerCase().includes(q)))
      );
    }

    /* ---------- Numbers rail ---------- */
    function renderStats() {
      const base = pool();
      const total = base.length || 1;
      el.stats.innerHTML = Object.entries(VIEWS).map(([key, v]) => {
        const n = base.filter(v.f).length;
        const pct = Math.round(n / total * 100);
        const share = key === 'all' ? (state.inactive ? 'Deactivated' : 'On the roll now') : key === 'fresh' && !n ? 'None this term' : pct + '% of students';
        return `<button type="button" class="sh-stat ${v.tone}" data-view="${key}" aria-pressed="${state.view === key}" ${key !== 'all' && !n ? 'disabled' : ''}>
          <span class="ico" aria-hidden="true"><i class="bx ${v.icon}"></i></span>
          <span class="num">${n.toLocaleString()}</span>
          <span class="lbl">${v.label}</span>
          <span class="bar" aria-hidden="true"><i style="width:${key === 'all' ? 100 : pct}%"></i></span>
          <span class="share">${share}</span>
        </button>`;
      }).join('');

      const perLevel = new Map();
      base.forEach(s => { const k = s.level; const e = perLevel.get(k) || { name: s.levelName, n: 0 }; e.n++; perLevel.set(k, e); });
      const levels = [...perLevel.entries()].sort((a, b) => a[0] - b[0]);
      const max = Math.max(1, ...levels.map(([, e]) => e.n));
      el.classes.innerHTML = levels.map(([lv, e]) => `<button type="button" class="sh-class" data-level="${lv}" aria-pressed="${state.level === lv}" title="Show only ${esc(e.name)}">
          <span class="lv">${esc(e.name)}</span>
          <span class="track" aria-hidden="true"><i style="width:${Math.round(e.n / max * 100)}%"></i></span>
          <span class="n">${e.n}</span>
        </button>`).join('');

      if (inactiveCount) {
        el.inactive.hidden = false;
        el.inactive.setAttribute('aria-pressed', state.inactive);
        el.inactive.innerHTML = state.inactive
          ? '<i class="bx bx-arrow-back" aria-hidden="true"></i> Back to active students'
          : `<i class="bx bx-archive" aria-hidden="true"></i> ${plural(inactiveCount, 'deactivated student')}`;
      }
    }

    /* ---------- Grouping ---------- */
    const KEYS = {
      class: s => [s.levelName, s.level],
      stream: s => [s.cls, s.level * 1000 + (s.stream ? 1 : 0) + (s.classId || 0) / 1e7],
      section: s => [s.section || 'No section', s.section === 'Day' ? 0 : s.section === 'Boarding' ? 1 : 2],
      gender: s => [s.gender || 'Not set', s.gender === 'Male' ? 0 : s.gender === 'Female' ? 1 : 2],
    };

    function groupsOf(list) {
      const map = new Map();
      list.forEach(s => {
        const [label, order] = KEYS[state.groupBy](s);
        if (!map.has(label)) map.set(label, { label, order, items: [] });
        map.get(label).items.push(s);
      });
      return [...map.values()].sort((a, b) => a.order - b.order);
    }

    function isOpen(label, index) {
      const k = state.groupBy + '|' + label;
      return k in state.open ? state.open[k] : index < 2;
    }

    function chipsFor(items) {
      const out = [];
      const boys = items.filter(s => s.gender === 'Male').length;
      const board = items.filter(s => s.section === 'Boarding').length;
      const fresh = items.filter(s => s.isNew).length;
      const girls = items.filter(s => s.gender === 'Female').length;
      const day = items.filter(s => s.section === 'Day').length;
      // Skip counts the grouping or the active stat filter already settles ("139 day" under Day scholars).
      const byGender = state.groupBy === 'gender' || ['male', 'female'].includes(state.view);
      const bySection = state.groupBy === 'section' || ['boarding', 'day'].includes(state.view);
      if (!byGender) { if (boys) out.push(plural(boys, 'boy')); if (girls) out.push(plural(girls, 'girl')); }
      if (!bySection) { if (board) out.push(board + ' boarding'); if (day) out.push(day + ' day'); }
      if (fresh) out.push(fresh + ' new');
      return out;
    }

    function rowHtml(s) {
      const ticked = state.ticked.has(s.id);
      const meta = [s.code || 'No code', s.gender, s.age !== null ? s.age + ' yrs' : null].filter(Boolean).join(' · ');
      const status = s.inactive ? '<span class="sh-pill off">Deactivated</span>' : s.isNew ? '<span class="sh-pill new">New</span>' : '<span class="sh-pill">Active</span>';
      return `<tr class="stu-list-item${ticked ? ' is-ticked' : ''}${state.pane === s.id ? ' is-open' : ''}${s.inactive ? ' deactivated' : ''}"
          data-student-id="${s.id}" data-student-name="${esc(s.name)}" data-student-code="${esc(s.code)}" data-class-id="${s.classId ?? ''}" data-has-phone="${s.phone ? 1 : 0}">
        <td class="c-tick"><input type="checkbox" class="student-select-checkbox" value="${s.id}" ${ticked ? 'checked' : ''} aria-label="Tick ${esc(s.name)}"></td>
        <td><button type="button" class="sh-name" data-open="${s.id}"><b>${esc(s.name)}</b><small>${esc(meta)}</small></button></td>
        <td>${esc(s.cls)}</td>
        <td class="c-section">${esc(s.section || '—')}</td>
        <td class="c-type">${esc(s.type)}</td>
        <td class="c-phone">${s.phone ? esc(s.phone) : '<span class="sh-muted">None on file</span>'}</td>
        <td>${status}</td>
      </tr>`;
    }

    function renderGroups() {
      const list = visible();
      const groups = groupsOf(list);
      if (!groups.length) {
        el.groups.innerHTML = `<div class="sh-none"><p>No students match ${state.search ? '“' + esc(state.search) + '”' : 'these filters'}.</p><button type="button" class="sp-button sp-quiet sp-sm" data-reset>Clear search and filters</button></div>`;
      } else {
        el.groups.innerHTML = groups.map((g, i) => {
          const k = state.groupBy + '|' + g.label;
          const open = isOpen(g.label, i);
          const all = g.items.every(s => state.ticked.has(s.id));
          const some = !all && g.items.some(s => state.ticked.has(s.id));
          const shown = state.more[k] ? g.items : g.items.slice(0, PAGE);
          return `<section class="sh-group" aria-label="${esc(g.label)}">
            <div class="sh-ghead">
              <input type="checkbox" data-gtick="${esc(k)}" ${all ? 'checked' : ''} ${some ? 'data-some="1"' : ''} aria-label="Tick all ${g.items.length} in ${esc(g.label)}">
              <button type="button" class="sh-gtoggle" data-gtoggle="${esc(k)}" aria-expanded="${open}">
                <i class="bx bx-chevron-right" aria-hidden="true"></i>
                <span class="sh-gtitle">${esc(g.label)}</span>
                <span class="sh-gcount">${plural(g.items.length, 'student')}</span>
              </button>
              <span class="sh-gchips">${chipsFor(g.items).map(c => `<span>${esc(c)}</span>`).join('')}</span>
            </div>
            ${open ? `<div class="sh-scroll"><table class="sh-table">
              <thead><tr><th scope="col" class="c-tick"><span class="visually-hidden">Tick</span></th><th scope="col">Student</th><th scope="col">Class</th><th scope="col" class="c-section">Section</th><th scope="col" class="c-type">Type</th><th scope="col" class="c-phone">Guardian phone</th><th scope="col">Status</th></tr></thead>
              <tbody>${shown.map(rowHtml).join('')}</tbody>
            </table></div>
            ${shown.length < g.items.length ? `<button type="button" class="sh-more" data-more="${esc(k)}">Show all ${g.items.length} in ${esc(g.label)}</button>` : ''}` : ''}
          </section>`;
        }).join('');
        el.groups.querySelectorAll('input[data-some]').forEach(cb => { cb.indeterminate = true; });
      }
      el._groups = groups;
      const where = state.inactive ? 'deactivated students' : 'students';
      el.foot.textContent = `Showing ${list.length.toLocaleString()} of ${pool().length.toLocaleString()} ${where} in ${plural(groups.length, 'group')}.`;
    }

    function renderChips() {
      const chips = [];
      if (state.view !== 'all') chips.push(['view', VIEWS[state.view].label]);
      if (state.level !== null) { const s = active.find(x => x.level === state.level) || ALL.find(x => x.level === state.level); chips.push(['level', s ? s.levelName : 'Class']); }
      if (state.classId !== null) { const s = ALL.find(x => x.classId === state.classId); chips.push(['classId', s ? s.cls : 'Class']); }
      if (state.inactive) chips.push(['inactive', 'Deactivated students']);
      el.chips.innerHTML = chips.map(([k, label]) => `<span class="sh-chip">${esc(label)}<button type="button" data-unchip="${k}" aria-label="Remove filter: ${esc(label)}"><i class="bx bx-x" aria-hidden="true"></i></button></span>`).join('');
    }

    function renderSelection() {
      const n = state.ticked.size;
      el.sel.hidden = n === 0;
      el.bar.hidden = n > 0;
      el.selCount.textContent = plural(n, 'student') + ' ticked';
    }

    function renderSegs() {
      el.bar.querySelectorAll('[data-group]').forEach(b => b.setAttribute('aria-pressed', b.dataset.group === state.groupBy));
    }

    /* ---------- Profile pane ---------- */
    function renderPane() {
      const s = state.pane !== null ? byId.get(state.pane) : null;
      el.scrim.hidden = !s;
      if (!s) { el.pane.hidden = true; el.pane.innerHTML = ''; return; }
      const row = (label, value, missing) => `<dt>${label}</dt><dd${value ? '' : ' class="missing"'}>${value ? esc(value) : (missing || 'Not recorded')}</dd>`;
      el.pane.innerHTML = `
        <div class="sh-phead">
          <span class="sp-ava lg" data-tone="${s.id % 5}" aria-hidden="true">${esc(s.initials || '?')}</span>
          <div class="who">
            <h2>${esc(s.name)}</h2>
            <p>${esc([s.code || 'No code', s.cls].join(' · '))}</p>
          </div>
          <button type="button" class="sh-x" data-close aria-label="Close profile"><i class="bx bx-x" aria-hidden="true"></i></button>
        </div>
        ${s.inactive ? `<p class="sh-off-note">Deactivated${s.reason ? ': ' + esc(s.reason) : ''}</p>` : ''}
        <div class="sh-tiles">
          <div class="sh-tile"><span>Section</span><strong>${esc(s.section || 'Not set')}</strong></div>
          <div class="sh-tile"><span>Student type</span><strong>${esc(s.type)}</strong></div>
        </div>
        <dl class="sh-dl">
          ${row('Gender', s.gender)}
          ${row('Age', s.age !== null ? s.age + ' years' + (s.dob ? ' (' + s.dob + ')' : '') : '')}
          ${row('Status', s.inactive ? 'Deactivated' : s.isNew ? 'New this term' : 'Continuing')}
          ${row('House', s.house, 'None')}
          ${row('LIN', s.lin)}
          ${row('NIN', s.nin)}
          ${row('Guardian', s.guardian)}
          ${row('Guardian phone', s.phone, 'None on file')}
          ${row('Added', s.added)}
        </dl>
        <div class="sh-pactions">
          ${CAN.edit ? `<button type="button" class="sp-button sp-go" data-edit="${s.id}"><i class="bx bx-edit" aria-hidden="true"></i> Edit student</button>` : ''}
          <a class="sp-button sp-quiet" href="${BASE}/${s.id}"><i class="bx bx-id-card" aria-hidden="true"></i> Full profile</a>
          ${CAN.deactivate ? (s.inactive
            ? `<button type="button" class="sp-button sp-plain" data-reactivate="${s.id}"><i class="bx bx-user-check" aria-hidden="true"></i> Reactivate</button>`
            : `<button type="button" class="sp-button sp-danger" data-deactivate="${s.id}"><i class="bx bx-user-x" aria-hidden="true"></i> Deactivate</button>`) : ''}
        </div>`;
      el.pane.hidden = false;
    }

    function openPane(id) {
      state.pane = id;
      renderPane();
      el.groups.querySelectorAll('tr.is-open').forEach(r => r.classList.remove('is-open'));
      el.groups.querySelector(`tr[data-student-id="${id}"]`)?.classList.add('is-open');
      el.pane.querySelector('[data-close]')?.focus();
    }

    function closePane() {
      const id = state.pane;
      state.pane = null;
      renderPane();
      el.groups.querySelectorAll('tr.is-open').forEach(r => r.classList.remove('is-open'));
      el.groups.querySelector(`[data-open="${id}"]`)?.focus();
    }

    function render() {
      renderStats(); renderChips(); renderSegs(); renderGroups(); renderSelection(); renderPane();
    }

    /* ---------- Events ---------- */
    el.stats.addEventListener('click', e => {
      const b = e.target.closest('[data-view]'); if (!b || b.disabled) return;
      state.view = state.view === b.dataset.view && b.dataset.view !== 'all' ? 'all' : b.dataset.view;
      render();
    });
    el.classes.addEventListener('click', e => {
      const b = e.target.closest('[data-level]'); if (!b) return;
      const lv = Number(b.dataset.level);
      state.level = state.level === lv ? null : lv;
      state.classId = null;
      render();
    });
    el.inactive.addEventListener('click', () => {
      state.inactive = !state.inactive; state.view = 'all'; state.ticked.clear(); state.pane = null;
      render();
    });
    el.search.addEventListener('input', () => { state.search = el.search.value; renderGroups(); });
    el.bar.addEventListener('click', e => {
      const b = e.target.closest('[data-group]'); if (!b) return;
      state.groupBy = b.dataset.group; state.more = {};
      store('sh.groupBy', state.groupBy);
      renderSegs(); renderGroups();
    });
    el.chips.addEventListener('click', e => {
      const b = e.target.closest('[data-unchip]'); if (!b) return;
      const k = b.dataset.unchip;
      if (k === 'view') state.view = 'all';
      if (k === 'level') state.level = null;
      if (k === 'classId') state.classId = null;
      if (k === 'inactive') { state.inactive = false; state.ticked.clear(); }
      render();
    });

    el.groups.addEventListener('click', e => {
      const t = e.target;
      const toggle = t.closest('[data-gtoggle]');
      if (toggle) {
        const k = toggle.dataset.gtoggle;
        state.open[k] = toggle.getAttribute('aria-expanded') !== 'true';
        store('sh.open', state.open);
        renderGroups();
        el.groups.querySelector(`[data-gtoggle="${CSS.escape(k)}"]`)?.focus();
        return;
      }
      const more = t.closest('[data-more]');
      if (more) { state.more[more.dataset.more] = true; renderGroups(); return; }
      const open = t.closest('[data-open]');
      if (open) { openPane(Number(open.dataset.open)); return; }
      if (t.closest('[data-reset]')) {
        state.view = 'all'; state.level = null; state.classId = null; state.search = ''; el.search.value = '';
        render();
      }
    });

    el.groups.addEventListener('change', e => {
      const t = e.target;
      if (t.matches('.student-select-checkbox')) {
        const id = Number(t.value);
        t.checked ? state.ticked.add(id) : state.ticked.delete(id);
        t.closest('tr')?.classList.toggle('is-ticked', t.checked);
        const g = el._groups.find(x => x.items.some(s => s.id === id));
        const head = g && el.groups.querySelector(`[data-gtick="${CSS.escape(state.groupBy + '|' + g.label)}"]`);
        if (head) {
          const all = g.items.every(s => state.ticked.has(s.id));
          head.checked = all;
          head.indeterminate = !all && g.items.some(s => state.ticked.has(s.id));
        }
        renderSelection();
        return;
      }
      if (t.matches('[data-gtick]')) {
        const g = el._groups.find(x => state.groupBy + '|' + x.label === t.dataset.gtick);
        if (!g) return;
        g.items.forEach(s => t.checked ? state.ticked.add(s.id) : state.ticked.delete(s.id));
        renderGroups(); renderSelection();
        el.groups.querySelector(`[data-gtick="${CSS.escape(t.dataset.gtick)}"]`)?.focus();
      }
    });

    el.sel.addEventListener('click', e => {
      const b = e.target.closest('[data-op]'); if (!b) return;
      window.openBulkOperations && window.openBulkOperations(b.dataset.op);
    });
    document.getElementById('shClear').addEventListener('click', () => {
      state.ticked.clear(); renderGroups(); renderSelection();
      el.search.focus();
    });

    el.pane.addEventListener('click', e => {
      const t = e.target;
      if (t.closest('[data-close]')) { closePane(); return; }
      const edit = t.closest('[data-edit]');
      if (edit && typeof window.openStudentForm === 'function') { const id = Number(edit.dataset.edit); closePane(); window.openStudentForm(id); return; }
      const off = t.closest('[data-deactivate]');
      if (off) {
        const s = byId.get(Number(off.dataset.deactivate));
        document.getElementById('deactivateStudentName').textContent = s.name;
        document.getElementById('deactivateForm').action = `${BASE}/${s.id}/deactivate`;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('deactivateModal')).show();
        return;
      }
      const on = t.closest('[data-reactivate]');
      if (on) {
        const s = byId.get(Number(on.dataset.reactivate));
        document.getElementById('reactivateStudentName').textContent = s.name;
        document.getElementById('reactivateForm').action = `${BASE}/${s.id}/reactivate`;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('reactivateModal')).show();
      }
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && state.pane !== null && !document.querySelector('.modal.show, #bulkOpsPanel.active')) closePane();
    });
    el.scrim.addEventListener('click', closePane);

    /* ---------- What the bulk panel reads ---------- */
    window.studentHubSelected = () => [...state.ticked].map(id => byId.get(id)).filter(Boolean);
    window.getSelectedStudentIds = () => [...state.ticked];

    store('sh.paneClosed', undefined);
    render();
  })();
  </script>
  @endif
@endsection
