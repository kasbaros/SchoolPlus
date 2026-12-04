@php
  use Carbon\Carbon;
  $buClasses = $classes->map(fn ($c) => [
    'stream' => trim((string) $c->name),
    'level' => trim((string) $c->level_name),
    'order' => (int) $c->order,
  ])->values();
@endphp
@extends('layouts/contentNavbarLayout')

@section('title', 'Bulk Upload Students')

@section('vendor-style')
<style>
  .bu-root {
    --bu-primary: #0d9488;
    --bu-primary-ink: #ffffff;
    --bu-primary-soft: rgba(13, 148, 136, .09);
    --bu-surface: #ffffff;
    --bu-surface-2: #f8f9fa;
    --bu-border: #e9ecef;
    --bu-border-strong: #d5dbe1;
    --bu-text: #1f2933;
    --bu-text-2: #4b5563;
    --bu-text-3: #6b7480;
    --bu-ok: #047857;
    --bu-ok-soft: rgba(4, 120, 87, .09);
    --bu-warn: #92400e;
    --bu-warn-soft: rgba(217, 119, 6, .11);
    --bu-bad: #b91c1c;
    --bu-bad-soft: rgba(220, 38, 38, .08);
    --bu-ease: cubic-bezier(.23, 1, .32, 1);
    --bu-radius: 12px;
    color: var(--bu-text);
    max-width: 1240px;
    margin: 0 auto;
    padding-bottom: 96px;
  }

  body[data-theme="dark"] .bu-root {
    --bu-primary: #2dd4bf;
    --bu-primary-ink: #04201d;
    --bu-primary-soft: rgba(45, 212, 191, .1);
    --bu-surface: rgba(17, 24, 39, .62);
    --bu-surface-2: rgba(30, 41, 59, .55);
    --bu-border: rgba(148, 163, 184, .16);
    --bu-border-strong: rgba(148, 163, 184, .3);
    --bu-text: #f1f5f9;
    --bu-text-2: #cbd5e1;
    --bu-text-3: #94a3b8;
    --bu-ok: #6ee7b7;
    --bu-ok-soft: rgba(16, 185, 129, .13);
    --bu-warn: #fcd34d;
    --bu-warn-soft: rgba(245, 158, 11, .13);
    --bu-bad: #fca5a5;
    --bu-bad-soft: rgba(239, 68, 68, .13);
  }

  /* Header */
  .bu-back { display: inline-flex; align-items: center; gap: 4px; color: var(--bu-text-3); font-size: .8125rem; text-decoration: none; margin-bottom: 10px; }
  .bu-back:hover { color: var(--bu-primary); }
  .bu-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
  .bu-head h1 { font-size: 1.5rem; font-weight: 650; letter-spacing: -.01em; margin: 0 0 4px; color: var(--bu-text); }
  .bu-head p { margin: 0; color: var(--bu-text-2); font-size: .9rem; max-width: 60ch; }

  /* Buttons */
  .bu-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 40px; padding: 0 16px; border-radius: 9px; border: 1px solid transparent; font-size: .875rem; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; transition: transform 160ms var(--bu-ease), background-color 160ms ease, border-color 160ms ease, color 160ms ease; }
  .bu-btn:active:not(:disabled) { transform: scale(.97); }
  .bu-btn:focus-visible { outline: 2px solid var(--bu-primary); outline-offset: 2px; }
  .bu-btn:disabled { opacity: .55; cursor: not-allowed; }
  .bu-btn i { font-size: 1.1rem; }
  .bu-go { background: var(--bu-primary); color: var(--bu-primary-ink); }
  .bu-go:hover:not(:disabled) { filter: brightness(1.06); color: var(--bu-primary-ink); }
  .bu-quiet { background: var(--bu-surface); color: var(--bu-text); border-color: var(--bu-border-strong); }
  .bu-quiet:hover:not(:disabled) { border-color: var(--bu-primary); color: var(--bu-primary); }
  .bu-plain { background: transparent; color: var(--bu-text-2); height: 34px; padding: 0 10px; }
  .bu-plain:hover { color: var(--bu-primary); }

  /* Flash */
  .bu-flash { display: flex; gap: 12px; align-items: flex-start; padding: 13px 16px; border-radius: 10px; border: 1px solid; margin-bottom: 14px; font-size: .875rem; }
  .bu-flash i { font-size: 1.25rem; flex-shrink: 0; margin-top: 1px; }
  .bu-flash strong { display: block; margin-bottom: 2px; }
  .bu-flash .bu-flash-msg { white-space: pre-line; color: var(--bu-text-2); }
  .bu-flash ul { margin: 4px 0 0; padding-left: 18px; color: var(--bu-text-2); }
  .bu-flash a { color: inherit; font-weight: 600; }
  .bu-flash.is-ok { background: var(--bu-ok-soft); border-color: transparent; color: var(--bu-ok); }
  .bu-flash.is-bad { background: var(--bu-bad-soft); border-color: transparent; color: var(--bu-bad); }
  .bu-flash.is-warn { background: var(--bu-warn-soft); border-color: transparent; color: var(--bu-warn); }

  /* Layout */
  .bu-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 24px; align-items: start; }
  .bu-sheet { background: var(--bu-surface); border: 1px solid var(--bu-border); border-radius: var(--bu-radius); }

  /* Steps */
  .bu-steps { display: flex; flex-direction: column; gap: 16px; }
  .bu-step { padding: 22px 24px; position: relative; }
  .bu-step-top { display: flex; gap: 14px; align-items: flex-start; }
  .bu-num { width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center; font-size: .8125rem; font-weight: 700; background: var(--bu-primary-soft); color: var(--bu-primary); font-variant-numeric: tabular-nums; }
  .bu-step.is-done .bu-num { background: var(--bu-primary); color: var(--bu-primary-ink); }
  .bu-step h2 { font-size: 1rem; font-weight: 650; margin: 3px 0 4px; color: var(--bu-text); }
  .bu-step-body { flex: 1; min-width: 0; }
  .bu-step-body > p { margin: 0; color: var(--bu-text-2); font-size: .875rem; }
  .bu-step-act { margin-top: 14px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
  .bu-step.is-locked { opacity: .6; }
  .bu-hint { font-size: .8125rem; color: var(--bu-text-3); }

  /* Dropzone */
  .bu-drop { margin-top: 14px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: 6px; padding: 30px 18px; border: 1.5px dashed var(--bu-border-strong); border-radius: 10px; background: var(--bu-surface-2); cursor: pointer; transition: border-color 160ms ease, background-color 160ms ease; }
  .bu-drop:hover, .bu-drop.is-over { border-color: var(--bu-primary); background: var(--bu-primary-soft); }
  .bu-drop:focus-within { outline: 2px solid var(--bu-primary); outline-offset: 2px; }
  .bu-drop i { font-size: 2rem; color: var(--bu-primary); }
  .bu-drop b { font-size: .9375rem; color: var(--bu-text); font-weight: 600; }
  .bu-drop span { font-size: .8125rem; color: var(--bu-text-3); }
  .bu-drop input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }

  .bu-file { margin-top: 14px; display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--bu-border); border-radius: 10px; background: var(--bu-surface-2); }
  .bu-file > i { font-size: 1.6rem; color: var(--bu-primary); }
  .bu-file-meta { flex: 1; min-width: 0; }
  .bu-file-meta b { display: block; font-size: .875rem; color: var(--bu-text); font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .bu-file-meta span { font-size: .78rem; color: var(--bu-text-3); }

  /* Summary tiles */
  .bu-sum { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 16px; }
  .bu-tile { padding: 12px 14px; border-radius: 10px; background: var(--bu-surface-2); border: 1px solid var(--bu-border); }
  .bu-tile b { display: block; font-size: 1.375rem; font-weight: 700; line-height: 1.2; font-variant-numeric: tabular-nums; color: var(--bu-text); }
  .bu-tile span { font-size: .78rem; color: var(--bu-text-3); }
  .bu-tile.is-bad b { color: var(--bu-bad); }
  .bu-tile.is-warn b { color: var(--bu-warn); }
  .bu-tile.is-ok b { color: var(--bu-ok); }

  .bu-verdict { margin-top: 14px; display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border-radius: 10px; font-size: .875rem; }
  .bu-verdict i { font-size: 1.2rem; flex-shrink: 0; }
  .bu-verdict.is-ok { background: var(--bu-ok-soft); color: var(--bu-ok); }
  .bu-verdict.is-bad { background: var(--bu-bad-soft); color: var(--bu-bad); }
  .bu-verdict.is-warn { background: var(--bu-warn-soft); color: var(--bu-warn); }
  .bu-verdict span { color: var(--bu-text-2); }
  .bu-verdict strong { display: block; }

  /* Issue list */
  .bu-issues { margin: 14px 0 0; padding: 0; list-style: none; border: 1px solid var(--bu-border); border-radius: 10px; max-height: 280px; overflow: auto; }
  .bu-issues li { display: grid; grid-template-columns: 64px 140px minmax(0, 1fr); gap: 10px; padding: 9px 14px; font-size: .8125rem; border-top: 1px solid var(--bu-border); align-items: baseline; }
  .bu-issues li:first-child { border-top: 0; }
  .bu-issues .bu-ln { font-variant-numeric: tabular-nums; color: var(--bu-text-3); font-weight: 600; }
  .bu-issues .bu-col { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .76rem; color: var(--bu-text-2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .bu-issues .bu-msg { color: var(--bu-text); }
  .bu-issues li.is-bad .bu-ln::before { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--bu-bad); margin-right: 6px; vertical-align: 1px; }
  .bu-issues li.is-warn .bu-ln::before { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--bu-warn); margin-right: 6px; vertical-align: 1px; }

  /* Preview */
  .bu-prev-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
  .bu-prev-head h3 { font-size: .875rem; font-weight: 650; margin: 0; color: var(--bu-text); }
  .bu-toggle { display: inline-flex; align-items: center; gap: 7px; font-size: .8125rem; color: var(--bu-text-2); cursor: pointer; user-select: none; }
  .bu-toggle input { accent-color: var(--bu-primary); width: 15px; height: 15px; }
  .bu-scroll { margin-top: 10px; border: 1px solid var(--bu-border); border-radius: 10px; overflow: auto; max-height: 460px; }
  .bu-tbl { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .8125rem; }
  .bu-tbl th { position: sticky; top: 0; z-index: 1; background: var(--bu-surface-2); color: var(--bu-text-3); font-weight: 600; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; text-align: left; padding: 9px 12px; border-bottom: 1px solid var(--bu-border); white-space: nowrap; }
  body[data-theme="dark"] .bu-tbl th { background: #172033; }
  .bu-tbl td { padding: 9px 12px; border-bottom: 1px solid var(--bu-border); color: var(--bu-text); white-space: nowrap; vertical-align: middle; }
  .bu-tbl tr:last-child td { border-bottom: 0; }
  .bu-tbl td.bu-n { font-variant-numeric: tabular-nums; text-align: right; }
  .bu-tbl td.bu-ln { color: var(--bu-text-3); font-variant-numeric: tabular-nums; }
  .bu-tbl td.is-bad { background: var(--bu-bad-soft); color: var(--bu-bad); font-weight: 600; }
  .bu-tbl td.is-warn { background: var(--bu-warn-soft); color: var(--bu-warn); }
  .bu-tbl .bu-empty { color: var(--bu-text-3); font-style: italic; font-weight: 400; }
  .bu-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--bu-ok); }
  .bu-dot.is-bad { background: var(--bu-bad); }
  .bu-dot.is-warn { background: var(--bu-warn); }
  .bu-more { padding: 10px 12px; font-size: .8rem; color: var(--bu-text-3); text-align: center; border-top: 1px solid var(--bu-border); }

  /* Aside */
  .bu-aside { display: flex; flex-direction: column; gap: 16px; position: sticky; top: 88px; }
  .bu-box { padding: 18px 20px; }
  .bu-box h3 { font-size: .875rem; font-weight: 650; margin: 0 0 10px; color: var(--bu-text); display: flex; align-items: center; gap: 7px; }
  .bu-box h3 i { color: var(--bu-primary); font-size: 1.1rem; }
  .bu-facts { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 9px; }
  .bu-facts li { display: flex; gap: 9px; font-size: .8125rem; color: var(--bu-text-2); line-height: 1.45; }
  .bu-facts li i { color: var(--bu-text-3); font-size: 1rem; margin-top: 1px; flex-shrink: 0; }
  .bu-chips { display: flex; flex-wrap: wrap; gap: 6px; max-height: 220px; overflow: auto; }
  .bu-chip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 9px; border-radius: 999px; background: var(--bu-surface-2); border: 1px solid var(--bu-border); font-size: .76rem; color: var(--bu-text); font-weight: 500; }
  .bu-chip em { font-style: normal; color: var(--bu-text-3); font-weight: 400; }

  /* Column guide */
  .bu-guide { margin-top: 14px; border: 1px solid var(--bu-border); border-radius: 10px; }
  .bu-guide summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 14px; font-size: .8125rem; font-weight: 600; color: var(--bu-text); }
  .bu-guide summary::-webkit-details-marker { display: none; }
  .bu-guide summary i { transition: transform 200ms var(--bu-ease); color: var(--bu-text-3); }
  .bu-guide[open] summary i { transform: rotate(180deg); }
  .bu-guide .bu-scroll { margin: 0; border: 0; border-top: 1px solid var(--bu-border); border-radius: 0 0 10px 10px; max-height: none; }
  .bu-guide .bu-tbl td { white-space: normal; }
  .bu-guide code { font-size: .76rem; color: var(--bu-text); background: var(--bu-surface-2); border: 1px solid var(--bu-border); padding: 1px 5px; border-radius: 5px; white-space: nowrap; }
  .bu-req { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--bu-primary); }
  .bu-opt { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--bu-text-3); }

  /* Sticky action bar */
  .bu-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 1030; pointer-events: none; display: flex; justify-content: center; padding: 0 16px 16px; transform: translateY(120%); transition: transform 280ms var(--bu-ease); }
  .bu-bar.is-on { transform: translateY(0); }
  .bu-bar-in { pointer-events: auto; display: flex; align-items: center; gap: 14px; padding: 10px 10px 10px 18px; border-radius: 14px; background: var(--bu-surface); border: 1px solid var(--bu-border-strong); box-shadow: 0 12px 32px rgba(15, 23, 42, .16); max-width: 760px; width: 100%; }
  body[data-theme="dark"] .bu-bar-in { background: #111827; box-shadow: 0 12px 32px rgba(0, 0, 0, .5); }
  .bu-bar-msg { flex: 1; min-width: 0; font-size: .875rem; color: var(--bu-text-2); }
  .bu-bar-msg b { color: var(--bu-text); }
  .bu-spin { width: 16px; height: 16px; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: bu-spin 700ms linear infinite; }
  @keyframes bu-spin { to { transform: rotate(360deg); } }

  @media (max-width: 1100px) {
    .bu-grid { grid-template-columns: minmax(0, 1fr); }
    .bu-aside { position: static; }
  }
  @media (max-width: 600px) {
    .bu-step { padding: 18px 16px; }
    .bu-step-top { gap: 10px; }
    .bu-head .bu-btn { width: 100%; }
    .bu-sum { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
    .bu-tile { padding: 10px; }
    .bu-tile b { font-size: 1.15rem; }
    .bu-issues li { grid-template-columns: 56px minmax(0, 1fr); }
    .bu-issues .bu-col { grid-column: 2; }
    .bu-issues .bu-msg { grid-column: 1 / -1; }
    .bu-bar-in { flex-wrap: wrap; padding: 12px; }
    .bu-bar-msg { flex-basis: 100%; }
    .bu-bar-in .bu-btn { flex: 1 1 0; width: auto; min-width: 0; padding: 0 10px; }
  }
  @media (prefers-reduced-motion: reduce) {
    .bu-bar, .bu-btn, .bu-guide summary i { transition: none; }
  }

  /* Kit bridge: inside the SP kit the --bu-* names follow the --tk-* tokens,
     so this page matches the rest of the app in light and dark mode. */
  .sp-page.bu-root, body[data-theme="dark"] .sp-page.bu-root {
      --bu-bad: var(--tk-bad);
      --bu-bad-soft: var(--tk-bad-soft);
      --bu-border: var(--tk-border);
      --bu-border-strong: var(--tk-border-strong);
      --bu-ease: var(--tk-ease);
      --bu-ok: var(--tk-ok);
      --bu-ok-soft: var(--tk-ok-soft);
      --bu-primary: var(--tk-primary);
      --bu-primary-ink: var(--tk-primary-ink);
      --bu-primary-soft: var(--tk-primary-soft);
      --bu-radius: var(--tk-radius);
      --bu-surface: var(--tk-surface);
      --bu-surface-2: var(--tk-surface-2);
      --bu-text: var(--tk-ink);
      --bu-text-2: var(--tk-ink-2);
      --bu-text-3: var(--tk-ink-3);
      --bu-warn: var(--tk-warn);
      --bu-warn-soft: var(--tk-warn-soft);
  }
</style>
@endsection

@section('content')
<div class="sp-page bu-root">
  <x-sp.page-header eyebrow="Students" title="Bulk upload students" lede="Add many students at once from a CSV file. The file is checked here first, so you can fix problems before anything is saved.">
    <x-slot:actions>
      <a href="{{ route('students.index') }}" class="sp-button sp-quiet"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back to Students</a>
      <button type="button" class="sp-button sp-quiet" data-bu-template><i class="bx bx-download"></i> Download template</button>
    </x-slot:actions>
  </x-sp.page-header>


  @if(!$areFeesStructuresSet)
    <div class="bu-flash is-warn" role="alert">
      <i class="bx bx-info-circle"></i>
      <div>
        <strong>Fee structures aren't set up yet</strong>
        <div class="bu-flash-msg">Students are billed from their class fee structure. Set these up first so new students get the right term fees. <a href="{{ route('feesStructures.index') }}">Set up fee structures</a></div>
      </div>
    </div>
  @endif

  <div class="bu-grid">
    <div class="bu-steps">
      {{-- Step 1 --}}
      <section class="bu-sheet bu-step" id="buStep1">
        <div class="bu-step-top">
          <span class="bu-num">1</span>
          <div class="bu-step-body">
            <h2>Get the template</h2>
            <p>Start from the school's template. Keep its first two rows: row 1 holds hints, row 2 holds the column names the system looks for.</p>
            <div class="bu-step-act">
              <button type="button" class="sp-button sp-quiet" data-bu-template><i class="bx bx-download"></i> Download template (.csv)</button>
              <span class="bu-hint">Already have a filled file? Skip to step 2.</span>
            </div>
          </div>
        </div>
      </section>

      {{-- Step 2 --}}
      <section class="bu-sheet bu-step" id="buStep2">
        <div class="bu-step-top">
          <span class="bu-num">2</span>
          <div class="bu-step-body">
            <h2>Fill one row per student</h2>
            <p>Values are matched exactly, including capital letters. The guide lists what each column accepts.</p>

            <details class="bu-guide">
              <summary>Column guide <i class="bx bx-chevron-down"></i></summary>
              <div class="bu-scroll">
                <table class="bu-tbl">
                  <thead><tr><th>Column</th><th></th><th>What to enter</th></tr></thead>
                  <tbody>
                    <tr><td><code>class Name</code></td><td><span class="bu-req">Required</span></td><td>The level, e.g. <code>P1</code>, <code>S3</code>, <code>Baby</code>. Must be a class this school has.</td></tr>
                    <tr><td><code>class Stream</code></td><td><span class="bu-req">Required</span></td><td>The stream for that level, e.g. <code>East</code>. Use <code>N/A</code> if the class has no stream.</td></tr>
                    <tr><td><code>first_name</code>, <code>surname</code></td><td><span class="bu-req">Required</span></td><td>The student's names.</td></tr>
                    <tr><td><code>other_names</code></td><td><span class="bu-opt">Column required</span></td><td>Keep the column; the value can be blank.</td></tr>
                    <tr><td><code>fees_balance</code></td><td><span class="bu-req">Required</span></td><td>A plain number with no commas: <code>1200000</code>, not 1,200,000. Use <code>0</code> for none; a negative number is a credit.</td></tr>
                    <tr><td><code>section</code></td><td><span class="bu-req">Required</span></td><td><code>day</code> or <code>boarding</code>, lowercase.</td></tr>
                    <tr><td><code>student_type</code></td><td><span class="bu-req">Required</span></td><td>One of <code>default</code>, <code>USE</code>, <code>UPOLET</code>, <code>Non-USE</code>, <code>Non-UPOLET</code>. <code>UPE</code> isn't accepted yet; use <code>default</code>.</td></tr>
                    <tr><td><code>date_of_birth</code></td><td><span class="bu-opt">Optional</span></td><td><code>DD/MM/YYYY</code> or <code>YYYY-MM-DD</code>. The template hint says DD-MM-YYYY, but dashes with the day first (31-12-2012) are rejected. Blank saves 01/01/2010.</td></tr>
                    <tr><td><code>gender</code></td><td><span class="bu-opt">Optional</span></td><td><code>M</code>, <code>F</code>, <code>Male</code> or <code>Female</code>. Anything else is left blank.</td></tr>
                    <tr><td><code>legacy_code</code></td><td><span class="bu-opt">Optional</span></td><td>The student's code from your old system, at least 3 characters. A new code is generated when blank.</td></tr>
                    <tr><td>Other columns</td><td><span class="bu-opt">Optional</span></td><td>nationality, religion, district, house, NIN, LIN, parent/guardian and contact.</td></tr>
                  </tbody>
                </table>
              </div>
            </details>
          </div>
        </div>
      </section>

      {{-- Step 3 --}}
      <section class="bu-sheet bu-step" id="buStep3">
        <div class="bu-step-top">
          <span class="bu-num">3</span>
          <div class="bu-step-body">
            <h2>Check and upload</h2>
            <p>Drop the saved CSV below. It's checked against the same rules the server uses before you upload.</p>

            <form id="uploadForm" action="{{ route('bulk-students.upload') }}" method="POST" enctype="multipart/form-data" novalidate>
              @csrf
              <label class="bu-drop" id="buDrop">
                <input type="file" id="fileInput" name="file" accept=".csv" required>
                <i class="bx bx-cloud-upload"></i>
                <b>Drop your CSV here, or click to choose</b>
                <span>CSV only. In Excel use File › Save As › CSV (Comma delimited).</span>
              </label>

              <div class="bu-file" id="buFile" hidden>
                <i class="bx bx-file"></i>
                <div class="bu-file-meta"><b id="buFileName"></b><span id="buFileInfo"></span></div>
                <button type="button" class="bu-btn bu-plain" id="buReplace"><i class="bx bx-refresh"></i> Replace</button>
              </div>
            </form>

            <div id="buResult" hidden>
              <div class="bu-sum">
                <div class="bu-tile" id="buTileRows"><b id="buCountRows">0</b><span>Students found</span></div>
                <div class="bu-tile" id="buTileBad"><b id="buCountBad">0</b><span>Must fix</span></div>
                <div class="bu-tile" id="buTileWarn"><b id="buCountWarn">0</b><span>Worth a look</span></div>
              </div>
              <div class="bu-verdict" id="buVerdict"></div>
              <ul class="bu-issues" id="buIssues" hidden></ul>

              <div id="buPreviewWrap" hidden>
                <div class="bu-prev-head">
                  <h3>Preview</h3>
                  <label class="bu-toggle"><input type="checkbox" id="buOnlyIssues"> Only rows with issues</label>
                </div>
                <div class="bu-scroll">
                  <table class="bu-tbl">
                    <thead><tr><th></th><th>Line</th><th>Student</th><th>Class</th><th>Section</th><th>Type</th><th style="text-align:right">Fees balance</th><th>Date of birth</th><th>Gender</th><th>Legacy code</th></tr></thead>
                    <tbody id="buRows"></tbody>
                  </table>
                  <div class="bu-more" id="buMore" hidden></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <aside class="bu-aside">
      <section class="bu-sheet bu-box">
        <h3><i class="bx bx-info-circle"></i> Good to know</h3>
        <ul class="bu-facts">
          <li><i class="bx bx-shield-quarter"></i><span>All or nothing: if any row fails on the server, no students are saved. Fix the file and upload again.</span></li>
          <li><i class="bx bx-copy"></i><span>A student who already exists in the same class with the same names is skipped, not duplicated.</span></li>
          <li><i class="bx bx-calendar"></i><span>New students are added to the current term and billed from their class fee structure.</span></li>
          <li><i class="bx bx-list-check"></i><span>After uploading you're taken to the student list, where the result is shown.</span></li>
        </ul>
      </section>

      <section class="bu-sheet bu-box">
        <h3><i class="bx bx-grid-alt"></i> Your classes <span class="bu-hint" style="margin-left:auto;font-weight:400">{{ count($buClasses) }}</span></h3>
        @if(count($buClasses))
          <p class="bu-hint" style="margin:0 0 10px">Enter <b>class Name</b> and <b>class Stream</b> exactly as shown.</p>
          <div class="bu-chips">
            @foreach($buClasses->sortBy('order') as $c)
              <span class="bu-chip">{{ $c['level'] }} <em>· {{ $c['stream'] }}</em></span>
            @endforeach
          </div>
        @else
          <p class="bu-hint" style="margin:0">No classes yet. Create classes before uploading students.</p>
        @endif
      </section>
    </aside>
  </div>

  <div class="bu-bar" id="buBar" aria-live="polite">
    <div class="bu-bar-in">
      <div class="bu-bar-msg" id="buBarMsg"></div>
      <button type="button" class="sp-button sp-quiet" id="buAnyway" hidden>Upload anyway</button>
      <button type="button" class="sp-button sp-go" id="buSubmit"><i class="bx bx-upload"></i> <span>Upload students</span></button>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script>
(function () {
  'use strict';

  const CLASSES = @json($buClasses);
  const TEMPLATE_URL = @json(route('students.template'));
  const LEVEL_ORDER = { 'Baby': 1, 'Middle': 2, 'Top': 3, 'P1': 4, 'P2': 5, 'P3': 6, 'P4': 7, 'P5': 8, 'P6': 9, 'P7': 10, 'S1': 11, 'S2': 12, 'S3': 13, 'S4': 14, 'S5': 15, 'S6': 16, 'First Year': 17, 'Second Year': 18, 'Third Year': 19, 'Fourth Year': 20 };
  const REQUIRED = ['class stream', 'class name', 'first_name', 'surname', 'other_names'];
  const TYPES = ['default', 'USE', 'UPOLET', 'Non-USE', 'Non-UPOLET'];
  const SECTIONS = ['day', 'boarding'];
  const PREVIEW_LIMIT = 300;

  const classKeys = new Set(CLASSES.map(c => c.stream + '_' + c.order));
  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

  const form = $('uploadForm'), input = $('fileInput'), drop = $('buDrop');
  let state = { rows: [], issues: [], blocking: 0, fatal: false };

  // Template download (hidden iframe keeps the user on this page)
  document.querySelectorAll('[data-bu-template]').forEach(btn => btn.addEventListener('click', () => {
    const f = document.createElement('iframe');
    f.style.display = 'none';
    f.src = TEMPLATE_URL;
    document.body.appendChild(f);
    setTimeout(() => f.remove(), 60000);
    $('buStep1').classList.add('is-done');
  }));

  // File selection
  ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('is-over'); }));
  ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('is-over'); }));
  drop.addEventListener('drop', e => {
    const f = e.dataTransfer.files && e.dataTransfer.files[0];
    if (!f) return;
    const dt = new DataTransfer();
    dt.items.add(f);
    input.files = dt.files;
    handleFile(f);
  });
  input.addEventListener('change', () => input.files[0] && handleFile(input.files[0]));
  $('buReplace').addEventListener('click', () => { input.value = ''; input.click(); });

  function handleFile(file) {
    $('buFileName').textContent = file.name;
    $('buFileInfo').textContent = formatSize(file.size) + ' · checking…';
    drop.hidden = true;
    $('buFile').hidden = false;
    if (!/\.(csv|txt)$/i.test(file.name)) {
      state = { rows: [], issues: [], blocking: 1, fatal: true };
      render('This isn’t a CSV file', 'Save the spreadsheet as CSV (Comma delimited) and choose it again.');
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      try {
        check(String(reader.result || ''));
      } catch (err) {
        state = { rows: [], issues: [], blocking: 1, fatal: true };
        render('The file couldn’t be read', err.message);
      }
    };
    reader.readAsText(file);
  }

  function formatSize(b) { return b < 1024 ? b + ' B' : b < 1048576 ? (b / 1024).toFixed(1) + ' KB' : (b / 1048576).toFixed(1) + ' MB'; }

  // CSV parser: quotes, escaped quotes, CRLF, BOM. Each record keeps its starting line number.
  function parseCsv(text) {
    text = text.replace(/^﻿/, '');
    const out = [];
    let row = [], cell = '', q = false, line = 1, start = 1;
    for (let i = 0; i < text.length; i++) {
      const ch = text[i];
      if (q) {
        if (ch === '"') { if (text[i + 1] === '"') { cell += '"'; i++; } else q = false; }
        else { if (ch === '\n') line++; cell += ch; }
        continue;
      }
      if (ch === '"') q = true;
      else if (ch === ',') { row.push(cell); cell = ''; }
      else if (ch === '\r') { /* skip */ }
      else if (ch === '\n') { row.push(cell); out.push({ line: start, cells: row }); row = []; cell = ''; line++; start = line; }
      else cell += ch;
    }
    if (cell !== '' || row.length) { row.push(cell); out.push({ line: start, cells: row }); }
    return out;
  }

  function validDate(raw) {
    let s = raw.trim().replace(/[^0-9\/-]/g, '').replace(/\/+/g, '/');
    const ok = (y, m, d) => { const dt = new Date(y, m - 1, d); return dt.getFullYear() === +y && dt.getMonth() === m - 1 && dt.getDate() === +d; };
    let m;
    if ((m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/))) return ok(m[3], +m[2], +m[1]) || ok(m[3], +m[1], +m[2]);
    if ((m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/))) return ok(m[1], +m[2], +m[3]);
    if ((m = s.match(/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/))) return ok(m[1], +m[2], +m[3]) || ok(m[1], +m[3], +m[2]);
    return false;
  }
  const isNumeric = v => /^\s*[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?\s*$/.test(v);

  function check(text) {
    const records = parseCsv(text).filter(r => r.cells.some(c => c.trim() !== ''));
    const issues = [];
    const add = (line, col, msg, level) => issues.push({ line, col, msg, level: level || 'bad' });

    if (records.length < 2) {
      state = { rows: [], issues: [], blocking: 1, fatal: true };
      render('No column names found', 'The file needs the template’s hint row and column-name row before the students. Download the template and paste your students under row 2.');
      return;
    }

    // Mirror the server: row 1 skipped, row 2 is the header; trim, lowercase, drop empties, drop the last two.
    let header = records[1].cells.map(h => h.trim().toLowerCase()).filter(h => h !== '');
    header = header.slice(0, Math.max(0, header.length - 2));
    const missing = REQUIRED.filter(h => !header.includes(h));
    if (missing.length) {
      state = { rows: [], issues: [], blocking: 1, fatal: true };
      const extra = header.length === 0 ? '' : ' Make sure row 2 holds the column names and the two reference columns (Available Streams, Available Classes) are still the last two.';
      render('Missing columns: ' + missing.join(', '), 'Row 2 of the file must hold the template’s column names.' + extra);
      return;
    }

    const rows = [];
    const seenNames = new Map(), seenCodes = new Map();
    for (let i = 2; i < records.length; i++) {
      const rec = records[i];
      const cells = rec.cells.slice(0, header.length);
      if (cells.length !== header.length) continue;
      const d = {};
      header.forEach((h, k) => { d[h] = cells[k] ?? ''; });
      const relevant = header.slice(0, -2).map(h => d[h]);
      if (relevant.filter(v => v.trim() !== '' && v.trim() !== 'n/a').length < 3) continue;

      const L = rec.line, flags = {};
      const flag = (col, msg, level) => { add(L, col, msg, level); flags[col] = level || 'bad'; };
      const first = (d['first_name'] || '').trim(), sur = (d['surname'] || '').trim(), other = (d['other_names'] || '').trim();
      const level = (d['class name'] || '').trim(), stream = (d['class stream'] || '').trim();

      if (!first) flag('first_name', 'First name is empty.');
      if (!sur) flag('surname', 'Surname is empty.');

      const dob = (d['date_of_birth'] || '').trim();
      if (dob && !validDate(dob)) {
        flag('date_of_birth', /^\d{1,2}-\d{1,2}-\d{4}$/.test(dob.replace(/[^0-9\/-]/g, ''))
          ? '“' + dob + '” uses dashes with the day first. Write it as DD/MM/YYYY or YYYY-MM-DD.'
          : '“' + dob + '” isn’t a date the system can read. Use DD/MM/YYYY or YYYY-MM-DD.');
      }

      const order = LEVEL_ORDER[level];
      if (!order) flag('class name', level ? '“' + level + '” isn’t a known level. Use P1, S2, Baby… (capitals matter).' : 'Class name is empty.');
      else if (!classKeys.has(stream + '_' + order)) {
        const streams = CLASSES.filter(c => c.order === order).map(c => c.stream);
        flag('class stream', streams.length
          ? level + ' has no stream “' + stream + '”. Use ' + streams.join(' or ') + '.'
          : 'This school has no ' + level + ' class.');
      }

      const legacy = (d['legacy_code'] || '').trim();
      if (legacy && legacy.length < 3) flag('legacy_code', 'Legacy code “' + legacy + '” must be at least 3 characters.');
      else if (legacy) {
        if (seenCodes.has(legacy)) flag('legacy_code', 'Legacy code “' + legacy + '” is also used on line ' + seenCodes.get(legacy) + '.', 'warn');
        else seenCodes.set(legacy, L);
      }

      const type = (d['student_type'] || '').trim();
      if (!type) flag('student_type', 'Student type is empty. Use one of: ' + TYPES.join(', ') + '.');
      else if (!TYPES.includes(type)) {
        const near = TYPES.find(t => t.toLowerCase() === type.toLowerCase());
        flag('student_type', near ? 'Write “' + near + '” exactly (capitals matter), not “' + type + '”.' : '“' + type + '” isn’t allowed. Use one of: ' + TYPES.join(', ') + '.');
      }

      const section = (d['section'] || '').trim();
      if (!section) flag('section', 'Section is empty. Use day or boarding.');
      else if (!SECTIONS.includes(section)) {
        const near = SECTIONS.find(s => s === section.toLowerCase()) || (/^board/i.test(section) ? 'boarding' : null);
        flag('section', near ? 'Write “' + near + '” in lowercase, not “' + section + '”.' : '“' + section + '” isn’t allowed. Use day or boarding.');
      }

      const fees = d['fees_balance'] ?? '';
      if (fees === '') flag('fees_balance', 'Fees balance is empty. Enter 0 if there is none.');
      else if (!isNumeric(fees)) flag('fees_balance', /^\s*-?[\d,]+(\.\d+)?\s*$/.test(fees) ? 'Remove the commas from “' + fees.trim() + '”.' : '“' + fees + '” isn’t a number.');

      const g = (d['gender'] || '').trim().toLowerCase();
      if (g && !['m', 'f', 'male', 'female'].includes(g)) flag('gender', '“' + d['gender'].trim() + '” will be saved as blank. Use M, F, Male or Female.', 'warn');

      const nameKey = [first, sur, other, level, stream].join('|').toLowerCase();
      if (first && seenNames.has(nameKey)) flag('first_name', 'Same student and class as line ' + seenNames.get(nameKey) + '. Only one will be added.', 'warn');
      else seenNames.set(nameKey, L);

      rows.push({ line: L, first, sur, other, level, stream, section, type, fees, dob, gender: d['gender'] || '', legacy, flags });
    }

    const blocking = issues.filter(x => x.level === 'bad').length;
    state = { rows, issues, blocking, fatal: rows.length === 0 };
    if (!rows.length) {
      render('No students found in the file', 'Students go from row 3 down. Rows with fewer than three filled cells are skipped.');
      return;
    }
    render();
  }

  function render(fatalTitle, fatalText) {
    const { rows, issues, blocking } = state;
    const warns = issues.length - blocking;
    const badRows = new Set(issues.filter(i => i.level === 'bad').map(i => i.line)).size;

    $('buResult').hidden = false;
    $('buFileInfo').textContent = formatSize(input.files[0] ? input.files[0].size : 0) + ' · ' + rows.length + ' student' + (rows.length === 1 ? '' : 's');
    $('buCountRows').textContent = rows.length;
    $('buCountBad').textContent = badRows;
    $('buCountWarn').textContent = warns;
    $('buTileBad').className = 'bu-tile' + (badRows ? ' is-bad' : '');
    $('buTileWarn').className = 'bu-tile' + (warns ? ' is-warn' : '');
    $('buTileRows').className = 'bu-tile' + (rows.length && !blocking ? ' is-ok' : '');
    $('buStep2').classList.toggle('is-done', !!rows.length);
    $('buStep3').classList.toggle('is-done', !!rows.length && !blocking && !state.fatal);

    const v = $('buVerdict');
    if (fatalTitle) {
      v.className = 'bu-verdict is-bad';
      v.innerHTML = '<i class="bx bx-error-circle"></i><div><strong>' + esc(fatalTitle) + '</strong><span>' + esc(fatalText) + '</span></div>';
    } else if (blocking) {
      v.className = 'bu-verdict is-bad';
      v.innerHTML = '<i class="bx bx-error-circle"></i><div><strong>' + badRows + ' row' + (badRows === 1 ? '' : 's') + ' would stop the upload</strong><span>Fix them in your spreadsheet, save it as CSV again and choose Replace. Line numbers match the rows in your spreadsheet.</span></div>';
    } else if (warns) {
      v.className = 'bu-verdict is-warn';
      v.innerHTML = '<i class="bx bx-info-circle"></i><div><strong>Ready to upload, with ' + warns + ' note' + (warns === 1 ? '' : 's') + '</strong><span>These won’t stop the upload, but check they’re what you expect.</span></div>';
    } else {
      v.className = 'bu-verdict is-ok';
      v.innerHTML = '<i class="bx bx-check-circle"></i><div><strong>All ' + rows.length + ' students look good</strong><span>Students already in the system are checked on upload and skipped.</span></div>';
    }

    const list = $('buIssues');
    const sorted = issues.slice().sort((a, b) => (a.level === b.level ? a.line - b.line : a.level === 'bad' ? -1 : 1));
    list.hidden = !sorted.length;
    list.innerHTML = sorted.slice(0, 500).map(i =>
      '<li class="is-' + i.level + '"><span class="bu-ln">Line ' + i.line + '</span><span class="bu-col">' + esc(i.col) + '</span><span class="bu-msg">' + esc(i.msg) + '</span></li>'
    ).join('') + (sorted.length > 500 ? '<li><span></span><span></span><span class="bu-msg">…and ' + (sorted.length - 500) + ' more</span></li>' : '');

    $('buPreviewWrap').hidden = !rows.length;
    $('buOnlyIssues').checked = blocking > 0;
    drawRows();
    updateBar();
  }

  function drawRows() {
    const only = $('buOnlyIssues').checked;
    const src = only ? state.rows.filter(r => Object.keys(r.flags).length) : state.rows;
    const cell = (r, col, val, cls) => {
      const f = r.flags[col];
      const shown = val === '' ? '<span class="bu-empty">blank</span>' : esc(val);
      return '<td class="' + (cls || '') + (f ? ' is-' + f : '') + '">' + shown + '</td>';
    };
    const html = src.slice(0, PREVIEW_LIMIT).map(r => {
      const lv = Object.values(r.flags);
      const dot = lv.includes('bad') ? 'is-bad' : lv.includes('warn') ? 'is-warn' : '';
      const nameFlag = r.flags['first_name'] || r.flags['surname'];
      const name = [r.first, r.other, r.sur].filter(Boolean).join(' ');
      const cls = r.flags['class name'] || r.flags['class stream'];
      return '<tr>' +
        '<td><span class="bu-dot ' + dot + '"></span></td>' +
        '<td class="bu-ln">' + r.line + '</td>' +
        '<td class="' + (nameFlag ? 'is-' + nameFlag : '') + '">' + (name ? esc(name) : '<span class="bu-empty">no name</span>') + '</td>' +
        '<td class="' + (cls ? 'is-' + cls : '') + '">' + esc(r.level || '—') + ' <span style="opacity:.7">· ' + esc(r.stream || '—') + '</span></td>' +
        cell(r, 'section', r.section) +
        cell(r, 'student_type', r.type) +
        cell(r, 'fees_balance', r.fees.trim(), 'bu-n') +
        cell(r, 'date_of_birth', r.dob) +
        cell(r, 'gender', r.gender.trim()) +
        cell(r, 'legacy_code', r.legacy) +
        '</tr>';
    }).join('');
    $('buRows').innerHTML = html || '<tr><td colspan="10" class="bu-empty" style="text-align:center;padding:18px">No rows with issues.</td></tr>';
    const more = $('buMore');
    more.hidden = src.length <= PREVIEW_LIMIT;
    more.textContent = 'Showing the first ' + PREVIEW_LIMIT + ' of ' + src.length + ' rows.';
  }
  $('buOnlyIssues').addEventListener('change', drawRows);

  function updateBar() {
    const bar = $('buBar'), msg = $('buBarMsg'), go = $('buSubmit'), anyway = $('buAnyway');
    const n = state.rows.length;
    bar.classList.toggle('is-on', !!input.files[0]);
    if (state.fatal || !n) {
      msg.innerHTML = '<b>Nothing to upload yet.</b> Fix the file and choose Replace.';
      go.disabled = true; anyway.hidden = true;
    } else if (state.blocking) {
      const badRows = new Set(state.issues.filter(i => i.level === 'bad').map(i => i.line)).size;
      msg.innerHTML = '<b>' + badRows + ' row' + (badRows === 1 ? '' : 's') + ' to fix</b> before ' + n + ' students can be added.';
      go.disabled = true; anyway.hidden = false;
    } else {
      msg.innerHTML = '<b>' + n + ' student' + (n === 1 ? '' : 's') + '</b> ready to add to the current term.';
      go.disabled = false; anyway.hidden = true;
    }
    go.querySelector('span').textContent = 'Upload ' + (n ? n + ' ' : '') + 'student' + (n === 1 ? '' : 's');
  }

  function submit() {
    if (!input.files[0]) return;
    const go = $('buSubmit');
    go.disabled = true; $('buAnyway').disabled = true; $('buReplace').disabled = true;
    go.innerHTML = '<span class="bu-spin"></span> <span>Uploading…</span>';
    $('buBarMsg').innerHTML = '<b>Saving students.</b> Large files can take a minute; keep this tab open.';
    form.submit();
  }
  $('buSubmit').addEventListener('click', submit);
  $('buAnyway').addEventListener('click', async () => {
    submit();
  });
})();
</script>
@endsection
