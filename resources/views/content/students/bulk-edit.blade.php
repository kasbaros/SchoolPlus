@extends('layouts/contentNavbarLayout')
@section('title', 'Bulk Edit Students')

@section('vendor-style')
<style>
  .be-root {
    --be-primary: #0d9488;
    --be-primary-ink: #ffffff;
    --be-primary-soft: rgba(13, 148, 136, .09);
    --be-surface: #ffffff;
    --be-surface-2: #f8f9fa;
    --be-border: #e9ecef;
    --be-border-strong: #d5dbe1;
    --be-text: #1f2933;
    --be-text-2: #4b5563;
    --be-text-3: #6b7480;
    --be-ok: #047857;
    --be-ok-soft: rgba(4, 120, 87, .09);
    --be-warn: #92400e;
    --be-warn-soft: rgba(217, 119, 6, .11);
    --be-bad: #b91c1c;
    --be-bad-soft: rgba(220, 38, 38, .08);
    --be-chg: #b45309;
    --be-chg-soft: rgba(245, 158, 11, .09);
    --be-ease: cubic-bezier(.23, 1, .32, 1);
    --be-radius: 12px;
    color: var(--be-text);
    max-width: 1240px;
    margin: 0 auto;
    padding-bottom: 110px;
  }
  body[data-theme="dark"] .be-root {
    --be-primary: #2dd4bf;
    --be-primary-ink: #04201d;
    --be-primary-soft: rgba(45, 212, 191, .1);
    --be-surface: rgba(17, 24, 39, .62);
    --be-surface-2: rgba(30, 41, 59, .55);
    --be-border: rgba(148, 163, 184, .16);
    --be-border-strong: rgba(148, 163, 184, .3);
    --be-text: #f1f5f9;
    --be-text-2: #cbd5e1;
    --be-text-3: #94a3b8;
    --be-ok: #6ee7b7;
    --be-ok-soft: rgba(16, 185, 129, .13);
    --be-warn: #fcd34d;
    --be-warn-soft: rgba(245, 158, 11, .13);
    --be-bad: #fca5a5;
    --be-bad-soft: rgba(239, 68, 68, .13);
    --be-chg: #fcd34d;
    --be-chg-soft: rgba(245, 158, 11, .1);
  }

  /* Header */
  .be-back { display: inline-flex; align-items: center; gap: 4px; color: var(--be-text-3); font-size: .8125rem; text-decoration: none; margin-bottom: 10px; }
  .be-back:hover { color: var(--be-primary); }
  .be-head { margin-bottom: 20px; }
  .be-head h1 { font-size: 1.5rem; font-weight: 650; letter-spacing: -.01em; margin: 0 0 4px; color: var(--be-text); }
  .be-head p { margin: 0; color: var(--be-text-2); font-size: .9rem; max-width: 64ch; }

  /* Buttons */
  .be-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 40px; padding: 0 16px; border-radius: 9px; border: 1px solid transparent; font-size: .875rem; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; background: none; transition: transform 160ms var(--be-ease), background-color 160ms ease, border-color 160ms ease, color 160ms ease; }
  .be-btn:active:not(:disabled) { transform: scale(.97); }
  .be-btn:focus-visible { outline: 2px solid var(--be-primary); outline-offset: 2px; }
  .be-btn:disabled { opacity: .5; cursor: not-allowed; }
  .be-btn i { font-size: 1.1rem; }
  .be-go { background: var(--be-primary); color: var(--be-primary-ink); }
  .be-go:hover:not(:disabled) { filter: brightness(1.06); color: var(--be-primary-ink); }
  .be-quiet { background: var(--be-surface); color: var(--be-text); border-color: var(--be-border-strong); }
  .be-quiet:hover:not(:disabled) { border-color: var(--be-primary); color: var(--be-primary); }
  .be-plain { color: var(--be-text-2); height: 32px; padding: 0 8px; font-weight: 500; font-size: .8125rem; }
  .be-plain:hover:not(:disabled) { color: var(--be-primary); }

  /* Flash */
  .be-flash { display: flex; gap: 12px; align-items: flex-start; padding: 13px 16px; border-radius: 10px; margin-bottom: 14px; font-size: .875rem; }
  .be-flash > i { font-size: 1.25rem; flex-shrink: 0; margin-top: 1px; }
  .be-flash div { flex: 1; min-width: 0; }
  .be-flash strong { display: block; margin-bottom: 2px; }
  .be-flash span { color: var(--be-text-2); }
  .be-flash.is-ok { background: var(--be-ok-soft); color: var(--be-ok); }
  .be-flash.is-bad { background: var(--be-bad-soft); color: var(--be-bad); }
  .be-x { border: 0; background: none; color: inherit; opacity: .7; cursor: pointer; padding: 0 2px; font-size: 1.2rem; line-height: 1; }
  .be-x:hover { opacity: 1; }

  .be-sheet { background: var(--be-surface); border: 1px solid var(--be-border); border-radius: var(--be-radius); }

  /* Fields */
  .be-lbl { display: block; font-size: .75rem; font-weight: 600; color: var(--be-text-2); margin-bottom: 6px; }
  .be-pick, .be-find { height: 40px; border: 1px solid var(--be-border-strong); border-radius: 9px; background-color: var(--be-surface); color: var(--be-text); font-size: .875rem; padding: 0 12px; transition: border-color 160ms ease, box-shadow 160ms ease; width: 100%; }
  .be-pick { appearance: none; -webkit-appearance: none; padding-right: 34px; cursor: pointer; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236b7480' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; }
  body[data-theme="dark"] .be-pick, body[data-theme="dark"] .be-find { background-color: rgba(15, 23, 42, .6); }
  body[data-theme="dark"] .be-pick option { background: #0f172a; color: #f1f5f9; }
  .be-pick:hover, .be-find:hover { border-color: var(--be-text-3); }
  .be-pick:focus, .be-find:focus { outline: none; border-color: var(--be-primary); box-shadow: 0 0 0 3px var(--be-primary-soft); }
  .be-find::placeholder { color: var(--be-text-3); }
  .be-findwrap { position: relative; }
  .be-findwrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--be-text-3); font-size: 1.05rem; pointer-events: none; }
  .be-findwrap .be-find { padding-left: 36px; }

  /* Class bar */
  .be-top { padding: 18px 20px; display: grid; grid-template-columns: minmax(220px, 300px) minmax(0, 1fr); gap: 20px; align-items: end; }
  .be-top-meta { display: flex; gap: 22px; flex-wrap: wrap; align-items: center; min-height: 40px; }
  .be-stat { display: flex; flex-direction: column; gap: 1px; }
  .be-stat b { font-size: 1.15rem; font-weight: 650; font-variant-numeric: tabular-nums; color: var(--be-text); line-height: 1.2; }
  .be-stat span { font-size: .72rem; color: var(--be-text-3); text-transform: uppercase; letter-spacing: .04em; font-weight: 600; }
  .be-root [hidden] { display: none !important; }
  .be-tidy { display: inline-flex; align-items: center; gap: 8px; padding: 7px 12px; border-radius: 9px; background: var(--be-warn-soft); color: var(--be-warn); font-size: .8125rem; }
  .be-tidy button { border: 0; background: none; color: inherit; font-weight: 650; text-decoration: underline; text-underline-offset: 2px; cursor: pointer; padding: 0; font-size: inherit; }

  /* Empty / loading */
  .be-void { margin-top: 16px; padding: 56px 24px; text-align: center; }
  .be-void i { font-size: 2.2rem; color: var(--be-primary); }
  .be-void h2 { font-size: 1rem; font-weight: 650; margin: 10px 0 4px; color: var(--be-text); }
  .be-void p { margin: 0 auto; color: var(--be-text-2); font-size: .875rem; max-width: 48ch; }
  .be-how { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; margin-top: 22px; }
  .be-how span { display: inline-flex; align-items: center; gap: 8px; font-size: .8125rem; color: var(--be-text-2); padding: 6px 12px 6px 6px; border-radius: 999px; background: var(--be-surface-2); border: 1px solid var(--be-border); }
  .be-how b { width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; font-size: .72rem; background: var(--be-primary-soft); color: var(--be-primary); }
  .be-skel { height: 14px; border-radius: 6px; background: linear-gradient(90deg, var(--be-surface-2), var(--be-border), var(--be-surface-2)); background-size: 200% 100%; animation: be-shim 1.2s linear infinite; }
  @keyframes be-shim { to { background-position: -200% 0; } }

  /* Work area */
  .be-work { margin-top: 16px; }
  .be-tools { padding: 14px 16px; display: grid; grid-template-columns: minmax(0, 1fr) 160px 170px; gap: 10px; border-bottom: 1px solid var(--be-border); }
  .be-apply { padding: 12px 16px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; background: var(--be-surface-2); border-bottom: 1px solid var(--be-border); }
  .be-apply-lead { font-size: .8125rem; color: var(--be-text-2); margin-right: 2px; }
  .be-apply-lead b { color: var(--be-text); font-variant-numeric: tabular-nums; }
  .be-apply .be-pick { width: 168px; height: 36px; font-size: .8125rem; }
  .be-apply .be-btn { height: 36px; }
  .be-apply.is-idle .be-apply-lead { color: var(--be-text-3); }

  /* Table */
  .be-scroll { overflow: auto; max-height: 62vh; }
  .be-tbl { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .8125rem; }
  .be-tbl th { position: sticky; top: 0; z-index: 1; background: var(--be-surface); color: var(--be-text-3); font-weight: 600; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--be-border); white-space: nowrap; }
  body[data-theme="dark"] .be-tbl th { background: #131b2c; }
  .be-tbl td { padding: 8px 12px; border-bottom: 1px solid var(--be-border); color: var(--be-text); vertical-align: middle; }
  .be-tbl tr:last-child td { border-bottom: 0; }
  .be-tbl tbody tr { transition: background-color 160ms ease; }
  .be-tbl tbody tr:hover { background: var(--be-surface-2); }
  .be-tbl tr.is-sel { background: var(--be-primary-soft); }
  .be-tbl tr.is-chg td:first-child { box-shadow: inset 3px 0 0 var(--be-chg); }
  .be-tbl tr.is-chg { background: var(--be-chg-soft); }
  .be-c0 { width: 44px; }
  .be-ck { width: 16px; height: 16px; accent-color: var(--be-primary); cursor: pointer; vertical-align: middle; }
  .be-who b { display: block; font-weight: 600; color: var(--be-text); }
  .be-who span { font-size: .75rem; color: var(--be-text-3); font-variant-numeric: tabular-nums; }
  .be-cell { display: flex; align-items: center; gap: 8px; }
  .be-cell .be-pick { width: 150px; height: 34px; font-size: .8125rem; }
  .be-cell .be-pick.is-set { border-color: var(--be-chg); color: var(--be-text); font-weight: 600; }
  .be-pill { display: inline-flex; align-items: center; gap: 4px; min-width: 84px; height: 24px; padding: 0 9px; border-radius: 999px; font-size: .75rem; font-weight: 600; background: var(--be-surface-2); border: 1px solid var(--be-border); color: var(--be-text-2); white-space: nowrap; }
  .be-pill.is-none { color: var(--be-text-3); font-style: italic; font-weight: 500; }
  .be-pill.is-odd { border-color: transparent; background: var(--be-warn-soft); color: var(--be-warn); }
  .be-pill.is-old { text-decoration: line-through; text-decoration-thickness: 1px; opacity: .75; }
  .be-arrow { color: var(--be-text-3); font-size: 1rem; }
  .be-undo { border: 0; background: none; color: var(--be-text-3); cursor: pointer; padding: 4px; border-radius: 6px; font-size: 1.1rem; line-height: 1; visibility: hidden; }
  .be-undo:hover { color: var(--be-primary); background: var(--be-primary-soft); }
  tr.is-chg .be-undo { visibility: visible; }
  .be-none-row td { text-align: center; padding: 36px 12px; color: var(--be-text-3); }
  .be-foot { padding: 10px 16px; font-size: .78rem; color: var(--be-text-3); border-top: 1px solid var(--be-border); display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }

  /* Sticky bar */
  .be-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 1030; pointer-events: none; display: flex; justify-content: center; padding: 0 16px 16px; transform: translateY(120%); transition: transform 280ms var(--be-ease); }
  .be-bar.is-on { transform: translateY(0); }
  .be-bar-in { pointer-events: auto; display: flex; align-items: center; gap: 12px; padding: 10px 10px 10px 18px; border-radius: 14px; background: var(--be-surface); border: 1px solid var(--be-border-strong); box-shadow: 0 12px 32px rgba(15, 23, 42, .16); max-width: 760px; width: 100%; }
  body[data-theme="dark"] .be-bar-in { background: #111827; box-shadow: 0 12px 32px rgba(0, 0, 0, .5); }
  .be-bar-msg { flex: 1; min-width: 0; font-size: .875rem; color: var(--be-text-2); }
  .be-bar-msg b { color: var(--be-text); font-variant-numeric: tabular-nums; }
  .be-spin { width: 16px; height: 16px; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: be-spin 700ms linear infinite; }
  @keyframes be-spin { to { transform: rotate(360deg); } }

  /* Review dialog */
  .be-dlg { border: 1px solid var(--be-border-strong); border-radius: 14px; padding: 0; width: min(560px, calc(100vw - 32px)); max-height: min(640px, calc(100vh - 48px)); background: #fff; color: var(--be-text); box-shadow: 0 24px 60px rgba(15, 23, 42, .25); }
  body[data-theme="dark"] .be-dlg { background: #111827; box-shadow: 0 24px 60px rgba(0, 0, 0, .6); }
  .be-dlg[open] { display: flex; flex-direction: column; animation: be-pop 200ms var(--be-ease); }
  .be-dlg::backdrop { background: rgba(15, 23, 42, .45); }
  @keyframes be-pop { from { opacity: 0; transform: scale(.97); } }
  .be-dlg-hd { padding: 18px 20px 12px; }
  .be-dlg-hd h2 { font-size: 1.05rem; font-weight: 650; margin: 0 0 3px; color: var(--be-text); }
  .be-dlg-hd p { margin: 0; font-size: .8125rem; color: var(--be-text-2); }
  .be-fee { font-size: .78rem; color: var(--be-text-2); }
  .be-fee em { font-style: normal; color: var(--be-text-3); }
  .be-fee.is-up strong { color: var(--be-warn, #b45309); }
  .be-fee.is-down strong { color: var(--be-ok, #047857); }
  .be-fee.is-note { color: var(--be-text-3); }
  .be-dlg-list { list-style: none; margin: 0; padding: 0 20px; overflow: auto; flex: 1; border-top: 1px solid var(--be-border); border-bottom: 1px solid var(--be-border); }
  .be-dlg-list li { padding: 10px 0; border-bottom: 1px solid var(--be-border); display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 4px 12px; font-size: .8125rem; }
  .be-dlg-list li:last-child { border-bottom: 0; }
  .be-dlg-list .be-who b { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .be-dlg-chg { display: flex; flex-direction: column; gap: 3px; align-items: flex-end; font-size: .78rem; color: var(--be-text-2); }
  .be-dlg-chg em { font-style: normal; color: var(--be-text-3); }
  .be-dlg-chg strong { color: var(--be-text); font-weight: 650; }
  .be-dlg-ft { padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; }

  @media (max-width: 900px) {
    .be-top { grid-template-columns: minmax(0, 1fr); gap: 14px; }
    .be-tools { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    .be-tools .be-findwrap { grid-column: 1 / -1; }
  }
  @media (max-width: 700px) {
    .be-scroll { max-height: none; }
    .be-tbl thead { display: none; }
    .be-tbl tbody tr { display: grid; grid-template-columns: 32px minmax(0, 1fr) auto; gap: 8px 6px; padding: 12px 14px; border-bottom: 1px solid var(--be-border); align-items: center; }
    .be-tbl td { padding: 0; border: 0; }
    .be-tbl tr.is-chg td:first-child { box-shadow: none; }
    .be-tbl tr.is-chg { box-shadow: inset 3px 0 0 var(--be-chg); }
    .be-tbl td.be-c3, .be-tbl td.be-c4 { grid-column: 2 / -1; }
    .be-tbl td.be-c5 { grid-column: 3; grid-row: 1; }
    .be-cell .be-pick { flex: 1; width: auto; min-width: 0; }
    .be-cell::before { content: attr(data-k); width: 40px; flex-shrink: 0; font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; font-weight: 600; color: var(--be-text-3); }
    .be-pill { min-width: 0; }
    .be-none-row { display: block !important; }
    .be-apply .be-pick { flex: 1 1 130px; width: auto; }
    .be-apply-lead { flex-basis: 100%; }
    .be-apply .be-btn { flex: 1 1 100%; width: auto; }
  }
  @media (max-width: 600px) {
    .be-top { padding: 16px; }
    .be-bar-in { flex-wrap: wrap; padding: 12px; }
    .be-bar-msg { flex-basis: 100%; }
    .be-bar-in .be-btn { flex: 1 1 0; width: auto; min-width: 0; padding: 0 10px; }
    .be-dlg-ft .be-btn { flex: 1 1 0; width: auto; min-width: 0; }
  }
  @media (prefers-reduced-motion: reduce) {
    .be-bar, .be-btn, .be-tbl tbody tr { transition: none; }
    .be-dlg[open], .be-skel { animation: none; }
  }

  /* Kit bridge: inside the SP kit the --be-* names follow the --tk-* tokens,
     so this page matches the rest of the app in light and dark mode. */
  .sp-page.be-root, body[data-theme="dark"] .sp-page.be-root {
      --be-bad: var(--tk-bad);
      --be-bad-soft: var(--tk-bad-soft);
      --be-border: var(--tk-border);
      --be-border-strong: var(--tk-border-strong);
      --be-ease: var(--tk-ease);
      --be-ok: var(--tk-ok);
      --be-ok-soft: var(--tk-ok-soft);
      --be-primary: var(--tk-primary);
      --be-primary-ink: var(--tk-primary-ink);
      --be-primary-soft: var(--tk-primary-soft);
      --be-radius: var(--tk-radius);
      --be-surface: var(--tk-surface);
      --be-surface-2: var(--tk-surface-2);
      --be-text: var(--tk-ink);
      --be-text-2: var(--tk-ink-2);
      --be-text-3: var(--tk-ink-3);
      --be-warn: var(--tk-warn);
      --be-warn-soft: var(--tk-warn-soft);
  }
</style>
@endsection

@section('content')
<div class="sp-page be-root">
  <x-sp.page-header eyebrow="Students" title="Bulk edit students" lede="Change the section or student type for many students in one go. Pick a class, make your changes, then review them before anything is saved.">
    <x-slot:actions>
      <a href="{{ route('students.index') }}" class="sp-button sp-quiet"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back to Students</a>
    </x-slot:actions>
  </x-sp.page-header>


  <div class="be-sheet be-top">
    <div>
      <label class="be-lbl" for="beClass">Class</label>
      <select id="beClass" class="be-pick">
        <option value="">Choose a class…</option>
        @foreach($classes as $class)
          <option value="{{ $class->id }}">{{ $class->getNameLevelAttribute() }}</option>
        @endforeach
      </select>
    </div>
    <div class="be-top-meta" id="beMeta" hidden>
      <div class="be-stat"><b id="beTotal">0</b><span>Students</span></div>
      <div class="be-stat"><b id="beDay">0</b><span>Day</span></div>
      <div class="be-stat"><b id="beBoard">0</b><span>Boarding</span></div>
      <div class="be-tidy" id="beTidy" hidden><i class="bx bx-error"></i><span id="beTidyMsg"></span><button type="button" id="beTidyGo">Fix them</button></div>
    </div>
  </div>

  <div class="be-sheet be-void" id="beVoid">
    <i class="bx bx-group"></i>
    <h2>Pick a class to begin</h2>
    <p>Its students load straight away. Nothing changes until you press <b>Review &amp; save</b>.</p>
    <div class="be-how">
      <span><b>1</b>Pick a class</span>
      <span><b>2</b>Tick students, set a value</span>
      <span><b>3</b>Review &amp; save</span>
    </div>
  </div>

  <div class="be-sheet be-work" id="beWork" hidden>
    <div class="be-tools">
      <div class="be-findwrap">
        <i class="bx bx-search"></i>
        <input type="search" id="beFind" class="be-find" placeholder="Search name or student code" aria-label="Search students" autocomplete="off">
      </div>
      <select id="beFSec" class="be-pick" aria-label="Filter by section">
        <option value="">All sections</option>
        <option value="Day">Day</option>
        <option value="Boarding">Boarding</option>
        <option value="__none">Not set</option>
      </select>
      <select id="beFType" class="be-pick" aria-label="Filter by student type">
        <option value="">All types</option>
        <option value="Default">Default</option>
        <option value="USE">USE</option>
        <option value="UPOLET">UPOLET</option>
        <option value="Non-USE">Non-USE</option>
        <option value="Non-UPOLET">Non-UPOLET</option>
        <option value="__none">Not set</option>
      </select>
    </div>

    <div class="be-apply is-idle" id="beApply">
      <span class="be-apply-lead" id="beApplyLead">Tick students below to change several at once.</span>
      <select id="beSetSec" class="be-pick" aria-label="New section for ticked students" disabled>
        <option value="">Section: keep</option>
        <option value="Day">Section → Day</option>
        <option value="Boarding">Section → Boarding</option>
      </select>
      <select id="beSetType" class="be-pick" aria-label="New student type for ticked students" disabled>
        <option value="">Type: keep</option>
        <option value="Default">Type → Default</option>
        <option value="USE">Type → USE</option>
        <option value="UPOLET">Type → UPOLET</option>
        <option value="Non-USE">Type → Non-USE</option>
        <option value="Non-UPOLET">Type → Non-UPOLET</option>
      </select>
      <button type="button" class="sp-button sp-quiet" id="beSetGo" disabled><i class="bx bx-check-double"></i> Apply to ticked</button>
    </div>

    <div class="be-scroll">
      <table class="be-tbl">
        <thead>
          <tr>
            <th class="be-c0"><input type="checkbox" class="be-ck" id="beAll" aria-label="Tick all shown students"></th>
            <th>Student</th>
            <th>Section</th>
            <th>Student type</th>
            <th class="be-c0"><span class="visually-hidden">Undo</span></th>
          </tr>
        </thead>
        <tbody id="beRows"></tbody>
      </table>
    </div>
    <div class="be-foot"><span id="beShown"></span><span>Changed rows are marked in amber. Use <i class="bx bx-undo"></i> to undo one.</span></div>
  </div>

  <div class="be-bar" id="beBar" aria-hidden="true">
    <div class="be-bar-in">
      <div class="be-bar-msg" id="beBarMsg"></div>
      <button type="button" class="sp-button sp-quiet" id="beDiscard"><i class="bx bx-x"></i> Discard</button>
      <button type="button" class="sp-button sp-go" id="beReview"><i class="bx bx-list-check"></i> Review &amp; save</button>
    </div>
  </div>

  <dialog class="be-dlg" id="beDlg" aria-labelledby="beDlgTitle">
    <div class="be-dlg-hd">
      <h2 id="beDlgTitle">Review changes</h2>
      <p id="beDlgSub"></p>
    </div>
    <ul class="be-dlg-list" id="beDlgList"></ul>
    <div class="be-dlg-ft">
      <button type="button" class="sp-button sp-quiet" id="beDlgBack">Keep editing</button>
      <button type="button" class="sp-button sp-go" id="beDlgSave"><i class="bx bx-save"></i> <span>Save changes</span></button>
    </div>
  </dialog>
</div>
@endsection

@section('page-script')
<script>
(function () {
  'use strict';

  const BY_CLASS = @json(route('students.by-class'));
  const SAVE = @json(route('students.bulk-edit'));
  const PREVIEW = @json(route('students.bulk-edit.preview'));
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const TYPES = ['Default', 'USE', 'UPOLET', 'Non-USE', 'Non-UPOLET'];

  const $ = (id) => document.getElementById(id);
  const el = {
    cls: $('beClass'), meta: $('beMeta'), total: $('beTotal'), day: $('beDay'), board: $('beBoard'),
    tidy: $('beTidy'), tidyMsg: $('beTidyMsg'), tidyGo: $('beTidyGo'),
    void: $('beVoid'), work: $('beWork'), find: $('beFind'), fSec: $('beFSec'), fType: $('beFType'),
    apply: $('beApply'), applyLead: $('beApplyLead'), setSec: $('beSetSec'), setType: $('beSetType'), setGo: $('beSetGo'),
    all: $('beAll'), rows: $('beRows'), shown: $('beShown'),
    bar: $('beBar'), barMsg: $('beBarMsg'), discard: $('beDiscard'), review: $('beReview'),
    dlg: $('beDlg'), dlgSub: $('beDlgSub'), dlgList: $('beDlgList'), dlgBack: $('beDlgBack'), dlgSave: $('beDlgSave'),
    flash: $('beFlash'),
  };

  let students = [];          // [{id, name, code, sec, type, rawSec, rawType}]
  const edits = new Map();     // id -> {sec, type} ('' = keep)
  const ticked = new Set();
  let loadSeq = 0;
  let currentClass = '';

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const normSec = (v) => {
    const s = String(v ?? '').trim().toLowerCase();
    if (s === 'day') return 'Day';
    if (s === 'boarding' || s === 'boarder') return 'Boarding';
    return '';
  };
  const normType = (v) => {
    const s = String(v ?? '').trim().toLowerCase();
    return TYPES.find((t) => t.toLowerCase() === s) || '';
  };
  const plural = (n, w) => `${n} ${w}${n === 1 ? '' : 's'}`;

  // ---------- Loading ----------
  async function load(classId) {
    const seq = ++loadSeq;
    currentClass = classId;
    edits.clear(); ticked.clear();
    syncBar();
    if (!classId) {
      el.work.hidden = true; el.meta.hidden = true; el.void.hidden = false;
      return;
    }
    el.void.hidden = true; el.work.hidden = false; el.meta.hidden = true;
    el.rows.innerHTML = Array.from({ length: 6 }, () =>
      `<tr><td><div class="be-skel" style="width:16px"></div></td><td><div class="be-skel" style="width:60%"></div></td><td><div class="be-skel" style="width:70%"></div></td><td><div class="be-skel" style="width:70%"></div></td><td></td></tr>`).join('');
    el.shown.textContent = 'Loading students…';
    try {
      const res = await fetch(`${BY_CLASS}?class_id=${encodeURIComponent(classId)}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
        credentials: 'same-origin',
      });
      const data = await res.json().catch(() => null);
      if (seq !== loadSeq) return;
      if (!res.ok || !Array.isArray(data)) throw new Error((data && (data.error || data.message)) || `Server returned ${res.status}`);
      students = data.map((s) => ({
        id: String(s.id),
        name: `${s.first_name ?? ''} ${s.surname ?? ''}`.trim() || 'Unnamed student',
        code: s.student_code || '',
        rawSec: s.section ?? '', rawType: s.student_type ?? '',
        sec: normSec(s.section), type: normType(s.student_type),
      })).sort((a, b) => a.name.localeCompare(b.name));
      render();
    } catch (err) {
      if (seq !== loadSeq) return;
      students = [];
      el.rows.innerHTML = `<tr class="be-none-row"><td colspan="5">Couldn’t load this class. ${esc(err.message)} <button type="button" class="be-btn be-plain" id="beRetry"><i class="bx bx-refresh"></i> Try again</button></td></tr>`;
      el.shown.textContent = '';
      $('beRetry')?.addEventListener('click', () => load(classId));
    }
  }

  // ---------- Helpers ----------
  // The backend lowercases before comparing, so case alone is harmless. Spaces or aliases ("BOARDER") are not.
  const same = (a, b) => String(a ?? '').toLowerCase() === String(b ?? '').toLowerCase();
  const isOdd = (raw, norm) => String(raw ?? '') !== '' && !same(raw, norm);
  const effSec = (s) => edits.get(s.id)?.sec || '';
  const effType = (s) => edits.get(s.id)?.type || '';
  const isChanged = (s) => {
    const e = edits.get(s.id); if (!e) return false;
    return (e.sec && !same(e.sec, s.rawSec)) || (e.type && !same(e.type, s.rawType));
  };
  function setEdit(s, key, val) {
    const e = edits.get(s.id) || { sec: '', type: '' };
    const raw = key === 'sec' ? s.rawSec : s.rawType;
    e[key] = val && !same(val, raw) ? val : '';
    if (!e.sec && !e.type) edits.delete(s.id); else edits.set(s.id, e);
  }

  function visible() {
    const q = el.find.value.trim().toLowerCase();
    const fs = el.fSec.value, ft = el.fType.value;
    return students.filter((s) => {
      if (q && !(`${s.name} ${s.code}`.toLowerCase().includes(q))) return false;
      if (fs && (fs === '__none' ? s.sec !== '' : s.sec !== fs)) return false;
      if (ft && (ft === '__none' ? s.type !== '' : s.type !== ft)) return false;
      return true;
    });
  }

  function pill(raw, norm) {
    if (!norm) return raw && String(raw).trim() ? `<span class="be-pill is-odd" title="Stored as “${esc(raw)}”">${esc(String(raw).trim())}</span>` : '<span class="be-pill is-none">Not set</span>';
    if (isOdd(raw, norm)) return `<span class="be-pill is-odd" title="Stored as “${esc(raw)}”. Saving ${esc(norm)} tidies it.">${esc(norm)}</span>`;
    return `<span class="be-pill">${esc(norm)}</span>`;
  }
  function opts(list, cur) {
    return `<option value="">Keep</option>` + list.map((v) => `<option value="${v}"${v === cur ? ' selected' : ''}>${v}</option>`).join('');
  }

  // ---------- Render ----------
  function render() {
    const list = visible();
    if (!students.length) {
      el.rows.innerHTML = '<tr class="be-none-row"><td colspan="5">This class has no students yet.</td></tr>';
    } else if (!list.length) {
      el.rows.innerHTML = '<tr class="be-none-row"><td colspan="5">No students match these filters.</td></tr>';
    } else {
      el.rows.innerHTML = list.map((s) => {
        const ns = effSec(s), nt = effType(s);
        return `<tr data-id="${esc(s.id)}" class="${ticked.has(s.id) ? 'is-sel' : ''}${isChanged(s) ? ' is-chg' : ''}">
          <td><input type="checkbox" class="be-ck" data-tick ${ticked.has(s.id) ? 'checked' : ''} aria-label="Tick ${esc(s.name)}"></td>
          <td class="be-who"><b>${esc(s.name)}</b><span>${esc(s.code || 'No code')}</span></td>
          <td class="be-c3"><div class="be-cell" data-k="Sect.">${pill(s.rawSec, s.sec)}<i class="bx bx-right-arrow-alt be-arrow" aria-hidden="true"></i><select class="be-pick${ns ? ' is-set' : ''}" data-f="sec" aria-label="New section for ${esc(s.name)}">${opts(['Day', 'Boarding'], ns)}</select></div></td>
          <td class="be-c4"><div class="be-cell" data-k="Type">${pill(s.rawType, s.type)}<i class="bx bx-right-arrow-alt be-arrow" aria-hidden="true"></i><select class="be-pick${nt ? ' is-set' : ''}" data-f="type" aria-label="New student type for ${esc(s.name)}">${opts(TYPES, nt)}</select></div></td>
          <td class="be-c5"><button type="button" class="be-undo" data-undo title="Undo changes for ${esc(s.name)}" aria-label="Undo changes for ${esc(s.name)}"><i class="bx bx-undo"></i></button></td>
        </tr>`;
      }).join('');
    }
    // Stats
    el.meta.hidden = false;
    el.total.textContent = students.length;
    el.day.textContent = students.filter((s) => s.sec === 'Day').length;
    el.board.textContent = students.filter((s) => s.sec === 'Boarding').length;
    const odd = tidyable();
    el.tidy.hidden = !odd.length;
    el.tidyMsg.textContent = `${plural(odd.length, 'student')} ${odd.length === 1 ? 'has' : 'have'} values stored in a non-standard way.`;
    el.shown.textContent = list.length === students.length ? `${plural(students.length, 'student')}` : `Showing ${list.length} of ${students.length}`;
    syncTicks(list);
    syncBar();
  }

  function tidyable() {
    return students.filter((s) => (s.sec && isOdd(s.rawSec, s.sec) && !effSec(s)) || (s.type && isOdd(s.rawType, s.type) && !effType(s)));
  }

  function syncTicks(list = visible()) {
    const n = list.filter((s) => ticked.has(s.id)).length;
    el.all.checked = list.length > 0 && n === list.length;
    el.all.indeterminate = n > 0 && n < list.length;
    const t = ticked.size;
    el.apply.classList.toggle('is-idle', !t);
    el.setSec.disabled = el.setType.disabled = !t;
    el.setGo.disabled = !t || (!el.setSec.value && !el.setType.value);
    el.applyLead.innerHTML = t ? `<b>${t}</b> ticked. Set:` : 'Tick students below to change several at once.';
  }

  function syncRow(tr, s) {
    tr.classList.toggle('is-chg', isChanged(s));
    tr.classList.toggle('is-sel', ticked.has(s.id));
    tr.querySelectorAll('select[data-f]').forEach((sel) => {
      const v = sel.dataset.f === 'sec' ? effSec(s) : effType(s);
      sel.value = v; sel.classList.toggle('is-set', !!v);
    });
  }

  function changes() {
    return students.filter(isChanged).map((s) => {
      const e = edits.get(s.id);
      return { s, sec: e.sec && !same(e.sec, s.rawSec) ? e.sec : '', type: e.type && !same(e.type, s.rawType) ? e.type : '' };
    });
  }

  function syncBar() {
    const c = changes();
    const on = c.length > 0;
    el.bar.classList.toggle('is-on', on);
    el.bar.setAttribute('aria-hidden', on ? 'false' : 'true');
    el.bar.querySelectorAll('button').forEach((b) => { b.tabIndex = on ? 0 : -1; });
    if (on) {
      const ns = c.filter((x) => x.sec).length, nt = c.filter((x) => x.type).length;
      const parts = [ns && plural(ns, 'section'), nt && plural(nt, 'type')].filter(Boolean).join(', ');
      el.barMsg.innerHTML = `<b>${plural(c.length, 'student')}</b> changed · ${parts}`;
    }
  }

  // ---------- Events ----------
  el.cls.addEventListener('change', async () => {
    el.find.value = ''; el.fSec.value = ''; el.fType.value = '';
    el.setSec.value = ''; el.setType.value = '';
    load(el.cls.value);
  });

  let findTimer;
  el.find.addEventListener('input', () => { clearTimeout(findTimer); findTimer = setTimeout(render, 120); });
  el.fSec.addEventListener('change', render);
  el.fType.addEventListener('change', render);

  el.rows.addEventListener('change', (ev) => {
    const tr = ev.target.closest('tr[data-id]'); if (!tr) return;
    const s = students.find((x) => x.id === tr.dataset.id); if (!s) return;
    if (ev.target.matches('[data-tick]')) {
      ev.target.checked ? ticked.add(s.id) : ticked.delete(s.id);
      syncTicks();
    } else if (ev.target.dataset.f) {
      setEdit(s, ev.target.dataset.f, ev.target.value);
      syncBar(); renderTidy();
    }
    syncRow(tr, s);
  });
  el.rows.addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-undo]'); if (!b) return;
    const tr = b.closest('tr[data-id]'); const s = students.find((x) => x.id === tr.dataset.id);
    edits.delete(s.id); syncRow(tr, s); syncBar(); renderTidy();
  });

  el.all.addEventListener('change', () => {
    const list = visible();
    list.forEach((s) => (el.all.checked ? ticked.add(s.id) : ticked.delete(s.id)));
    el.rows.querySelectorAll('tr[data-id]').forEach((tr) => {
      const s = students.find((x) => x.id === tr.dataset.id);
      tr.querySelector('[data-tick]').checked = ticked.has(s.id); syncRow(tr, s);
    });
    syncTicks(list);
  });

  [el.setSec, el.setType].forEach((x) => x.addEventListener('change', () => syncTicks()));
  el.setGo.addEventListener('click', () => {
    const sv = el.setSec.value, tv = el.setType.value;
    if (!sv && !tv) return;
    students.filter((s) => ticked.has(s.id)).forEach((s) => {
      if (sv) setEdit(s, 'sec', sv);
      if (tv) setEdit(s, 'type', tv);
    });
    ticked.clear();
    el.setSec.value = ''; el.setType.value = '';
    render();
  });

  function renderTidy() {
    const odd = tidyable();
    el.tidy.hidden = !odd.length;
    el.tidyMsg.textContent = `${plural(odd.length, 'student')} ${odd.length === 1 ? 'has' : 'have'} values stored in a non-standard way.`;
  }
  el.tidyGo.addEventListener('click', () => {
    tidyable().forEach((s) => {
      if (s.sec && isOdd(s.rawSec, s.sec) && !effSec(s)) setEdit(s, 'sec', s.sec);
      if (s.type && isOdd(s.rawType, s.type) && !effType(s)) setEdit(s, 'type', s.type);
    });
    render();
  });

  el.discard.addEventListener('click', async () => {
    edits.clear(); render();
  });

  // ---------- Review & save ----------
  const money = (n) => Math.round(Math.abs(n)).toLocaleString();
  el.review.addEventListener('click', async () => {
    const c = changes(); if (!c.length) return;
    const base = `${plural(c.length, 'student')} in ${el.cls.options[el.cls.selectedIndex].text} will be updated.`;
    el.dlgSub.textContent = base + ' Checking what this does to term fees…';
    const line = (label, from, to) => `<span><em>${label}</em> ${esc(from || 'Not set')} → <strong>${esc(to)}</strong></span>`;
    const draw = (fees) => {
      el.dlgList.innerHTML = c.map(({ s, sec, type }) => {
        const f = fees && fees[s.id];
        let fee = '';
        if (f && f.posts) fee = `<span class="be-fee ${f.delta > 0 ? 'is-up' : 'is-down'}"><em>Fees</em> ${money(f.from)} → <strong>${money(f.to)}</strong> (${f.delta > 0 ? '+' : '−'}${money(f.delta)})</span>`;
        else if (f && f.note) fee = `<span class="be-fee is-note">${esc(f.note)}</span>`;
        return `<li>
          <div class="be-who"><b>${esc(s.name)}</b><span>${esc(s.code || 'No code')}</span></div>
          <div class="be-dlg-chg">${sec ? line('Section', s.sec || String(s.rawSec).trim(), sec) : ''}${type ? line('Type', s.type || String(s.rawType).trim(), type) : ''}${fee}</div>
        </li>`;
      }).join('');
    };
    draw(null);
    el.dlgSave.querySelector('span').textContent = `Save ${plural(c.length, 'change')}`;
    el.dlgSave.disabled = true;
    el.dlg.showModal();
    try {
      const fd = new FormData();
      c.forEach(({ s, sec, type }) => {
        fd.append('student_ids[]', s.id);
        if (sec) fd.append(`sections[${s.id}]`, sec);
        if (type) fd.append(`student_types[${s.id}]`, type);
      });
      const res = await fetch(PREVIEW, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF } });
      if (!res.ok) throw new Error();
      const data = await res.json();
      const list = Object.values(data.students || {});
      const moved = list.filter((f) => f.posts);
      const up = moved.filter((f) => f.delta > 0).reduce((a, f) => a + f.delta, 0);
      const down = moved.filter((f) => f.delta < 0).reduce((a, f) => a - f.delta, 0);
      const bits = [up && `${money(up)} UGX more`, down && `${money(down)} UGX less`].filter(Boolean).join(' and ');
      el.dlgSub.textContent = base + (moved.length
        ? ` Term fees for ${data.term}: ${bits}, posted as adjustments on ${plural(moved.length, 'statement')}.`
        : ' Term fees don’t change.');
      draw(data.students);
    } catch (e) {
      el.dlgSub.textContent = base + ' Couldn’t check the fee effect; fees are still adjusted on save.';
    }
    el.dlgSave.disabled = false;
    el.dlgSave.focus();
  });
  el.dlgBack.addEventListener('click', () => el.dlg.close());
  el.dlg.addEventListener('click', (ev) => { if (ev.target === el.dlg && !el.dlgSave.disabled) el.dlg.close(); });
  el.dlg.addEventListener('cancel', (ev) => { if (el.dlgSave.disabled) ev.preventDefault(); });

  function flash(kind, title, msg) {
    el.flash.innerHTML = `<div class="be-flash ${kind === 'ok' ? 'is-ok' : 'is-bad'}" role="${kind === 'ok' ? 'status' : 'alert'}"><i class="bx ${kind === 'ok' ? 'bx-check-circle' : 'bx-error-circle'}"></i><div><strong>${esc(title)}</strong><span>${esc(msg)}</span></div><button type="button" class="be-x" aria-label="Dismiss"><i class="bx bx-x"></i></button></div>`;
    el.flash.querySelector('.be-x').addEventListener('click', () => { el.flash.innerHTML = ''; });
    el.flash.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  el.dlgSave.addEventListener('click', async () => {
    const c = changes(); if (!c.length) return;
    const fd = new FormData();
    c.forEach(({ s, sec, type }) => {
      fd.append('student_ids[]', s.id);
      if (sec) fd.append(`sections[${s.id}]`, sec);
      if (type) fd.append(`student_types[${s.id}]`, type);
    });
    const label = el.dlgSave.querySelector('span');
    el.dlgSave.disabled = true; el.dlgBack.disabled = true;
    el.dlgSave.querySelector('i').className = 'be-spin';
    label.textContent = 'Saving…';
    try {
      const res = await fetch(SAVE, {
        method: 'POST', body: fd, credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
      });
      const data = await res.json().catch(() => ({}));
      if (res.status === 419) throw new Error('Your session expired. Reload the page and try again.');
      if (res.status === 422) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Some values were not accepted.');
      if (!res.ok || data.success === false) throw new Error(data.message || `Server returned ${res.status}`);
      el.dlg.close();
      flash('ok', 'Saved', data.message || `Updated ${plural(c.length, 'student')}.`);
      await load(currentClass);
    } catch (err) {
      el.dlg.close();
      flash('bad', 'Not saved', `${err.message} Your changes are still here.`);
    } finally {
      el.dlgSave.disabled = false; el.dlgBack.disabled = false;
      el.dlgSave.querySelector('i').className = 'bx bx-save';
    }
  });

  window.addEventListener('beforeunload', (ev) => {
    if (changes().length) { ev.preventDefault(); ev.returnValue = ''; }
  });

  syncBar();
})();
</script>
@endsection
