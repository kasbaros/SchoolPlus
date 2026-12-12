@extends('layouts/contentNavbarLayout')

@section('title', 'Import students')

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

  /* ── Import students (2026-12) ── */
  .bu-modes { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
  .bu-mode { position: relative; display: flex; gap: 12px; align-items: flex-start; padding: 16px 18px; border-radius: var(--bu-radius); border: 1px solid var(--bu-border); background: var(--bu-surface); cursor: pointer; transition: border-color 160ms ease, background-color 160ms ease; }
  .bu-mode:hover { border-color: var(--bu-border-strong); }
  .bu-mode input { position: absolute; opacity: 0; pointer-events: none; }
  .bu-mode > i { font-size: 1.35rem; color: var(--bu-text-3); margin-top: 1px; }
  .bu-mode b { display: block; font-size: .9375rem; font-weight: 650; color: var(--bu-text); }
  .bu-mode span { display: block; font-size: .8125rem; color: var(--bu-text-2); margin-top: 2px; line-height: 1.45; }
  .bu-mode:has(input:checked) { border-color: var(--bu-primary); background: var(--bu-primary-soft); box-shadow: inset 0 0 0 1px var(--bu-primary); }
  .bu-mode:has(input:checked) > i { color: var(--bu-primary); }
  .bu-mode:has(input:focus-visible) { outline: 2px solid var(--bu-primary); outline-offset: 2px; }
  .bu-mode.is-locked { cursor: not-allowed; opacity: .6; }

  [data-show-mode]:not(.is-mode) { display: none !important; }

  .bu-pick { display: inline-flex; align-items: center; gap: 8px; font-size: .8125rem; color: var(--bu-text-2); }
  .bu-select, .bu-input { height: 34px; border-radius: 8px; border: 1px solid var(--bu-border-strong); background: var(--bu-surface); color: var(--bu-text); font-size: .8125rem; padding: 0 10px; min-width: 0; }
  .bu-select:focus, .bu-input:focus { outline: 2px solid var(--bu-primary); outline-offset: 1px; border-color: var(--bu-primary); }
  body[data-theme="dark"] .bu-select, body[data-theme="dark"] .bu-input { background: #0f172a; }

  /* Column matching */
  .bu-map { margin-top: 14px; border: 1px solid var(--bu-border); border-radius: 10px; }
  .bu-map summary { list-style: none; cursor: pointer; display: flex; align-items: center; gap: 10px; padding: 11px 14px; font-size: .8125rem; color: var(--bu-text-2); }
  .bu-map summary::-webkit-details-marker { display: none; }
  .bu-map summary b { color: var(--bu-text); font-weight: 600; }
  .bu-map summary .bu-map-go { margin-left: auto; color: var(--bu-primary); font-weight: 600; }
  .bu-map.is-bad { border-color: var(--bu-bad); }
  .bu-map.is-bad summary b { color: var(--bu-bad); }
  .bu-map-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 8px 16px; padding: 12px 14px 14px; border-top: 1px solid var(--bu-border); }
  .bu-map-row { display: grid; grid-template-columns: minmax(0, 1fr) 150px; gap: 8px; align-items: center; font-size: .8125rem; }
  .bu-map-row > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--bu-text); }
  .bu-map-row > span em { font-style: normal; color: var(--bu-text-3); }
  .bu-map-row .bu-select { width: 100%; }
  .bu-map-row.is-off > span { color: var(--bu-text-3); text-decoration: line-through; }
  .bu-map-need { padding: 0 14px 12px; font-size: .8125rem; color: var(--bu-bad); }

  /* Review */
  .bu-sum.is-4 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .bu-filter { display: inline-flex; padding: 3px; border-radius: 10px; background: var(--bu-surface-2); border: 1px solid var(--bu-border); gap: 2px; flex-wrap: wrap; }
  .bu-filter button { border: 0; background: transparent; color: var(--bu-text-2); font-size: .8125rem; font-weight: 600; padding: 6px 11px; border-radius: 7px; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
  .bu-filter button em { font-style: normal; font-weight: 500; color: var(--bu-text-3); font-variant-numeric: tabular-nums; }
  .bu-filter button[aria-pressed="true"] { background: var(--bu-surface); color: var(--bu-text); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
  body[data-theme="dark"] .bu-filter button[aria-pressed="true"] { background: #1e293b; }
  .bu-checking { font-size: .78rem; color: var(--bu-text-3); display: inline-flex; gap: 6px; align-items: center; }
  .bu-checking .bu-spin { width: 12px; height: 12px; }

  .bu-tbl tr:has(+ .bu-fixrow) td { border-bottom: 0; }
  .bu-tbl tr.bu-fixrow td { padding-top: 0; white-space: normal; }
  .bu-fixes { position: sticky; left: 12px; max-width: 620px; display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px 14px; padding: 10px 12px; border-radius: 8px; background: var(--bu-surface-2); border: 1px solid var(--bu-border); }
  .bu-fixes label { display: grid; grid-template-columns: minmax(0, 1fr); gap: 4px; font-size: .78rem; }
  .bu-fixes label > span { color: var(--bu-bad); font-weight: 500; }
  .bu-fixes label.is-warn > span { color: var(--bu-warn); }
  .bu-fixes .bu-select, .bu-fixes .bu-input { height: 32px; width: 100%; }
  .bu-fixes label:not(.is-warn) .bu-select, .bu-fixes label:not(.is-warn) .bu-input { border-color: var(--bu-bad); }
  .bu-note { font-size: .78rem; color: var(--bu-text-3); }
  .bu-ok-note { font-size: .78rem; color: var(--bu-ok); font-weight: 600; }
  .bu-tbl tr.is-pinned td { opacity: .72; }
  .bu-changes { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 3px; white-space: normal; }
  .bu-changes li { font-size: .8rem; }
  .bu-changes b { font-weight: 600; color: var(--bu-text-2); }
  .bu-changes s { color: var(--bu-text-3); }
  .bu-changes ins { text-decoration: none; color: var(--bu-text); font-weight: 600; }
  .bu-who b { display: block; font-weight: 600; }
  .bu-who span { font-size: .76rem; color: var(--bu-text-3); }
  .bu-tag { display: inline-block; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; padding: 1px 6px; border-radius: 5px; background: var(--bu-warn-soft); color: var(--bu-warn); margin-left: 4px; }

  /* Saved banner */
  .bu-done { margin-top: 16px; display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border-radius: 10px; background: var(--bu-ok-soft); color: var(--bu-ok); font-size: .875rem; }
  .bu-done > i { font-size: 1.3rem; flex-shrink: 0; }
  .bu-done strong { display: block; }
  .bu-done span { color: var(--bu-text-2); }
  .bu-done-act { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
  .bu-done.is-bad { background: var(--bu-bad-soft); color: var(--bu-bad); }

  /* History */
  .bu-hist { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; }
  .bu-hist li { padding: 10px 0; border-top: 1px solid var(--bu-border); font-size: .8125rem; }
  .bu-hist li:first-child { border-top: 0; padding-top: 0; }
  .bu-hist-top { display: flex; gap: 8px; align-items: baseline; }
  .bu-hist-top b { font-weight: 600; color: var(--bu-text); }
  .bu-hist-top time { margin-left: auto; color: var(--bu-text-3); font-size: .76rem; white-space: nowrap; }
  .bu-hist-meta { color: var(--bu-text-3); font-size: .76rem; margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .bu-hist li.is-undone .bu-hist-top b { text-decoration: line-through; color: var(--bu-text-3); }
  .bu-hist-undo { margin-top: 8px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .bu-hist-undo .sp-button { height: 30px; padding: 0 10px; font-size: .78rem; }
  .bu-hist-why { font-size: .76rem; color: var(--bu-text-3); }
  .bu-hist-ask { font-size: .78rem; color: var(--bu-text); flex-basis: 100%; }

  @media (max-width: 700px) {
    .bu-modes { grid-template-columns: minmax(0, 1fr); }
    .bu-map-row { grid-template-columns: minmax(0, 1fr); }
  }
</style>
@endsection

@section('content')
@php
  $termLabel = $term ? trim($term->type . ' ' . $term->academic_year) : null;
@endphp
<div class="sp-page bu-root">
  <x-sp.page-header eyebrow="Students" title="Import students" lede="Add new students, or correct the details of students you already have, from a CSV or Excel file. Every row is checked before anything is saved, and the latest import can be undone.">
    <x-slot:actions>
      <a href="{{ route('students.index') }}" class="sp-button sp-quiet"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back to Students</a>
    </x-slot:actions>
  </x-sp.page-header>

  @if(!$areFeesStructuresSet)
    <div class="bu-flash is-warn" role="alert" data-show-mode="add">
      <i class="bx bx-info-circle"></i>
      <div>
        <strong>Fee structures aren't set up yet</strong>
        <div class="bu-flash-msg">New students are charged the fees balance in your file now, and term fees come from the fee structures later. <a href="{{ route('feesStructures.index') }}">Set up fee structures</a></div>
      </div>
    </div>
  @endif

  <div class="bu-modes" role="radiogroup" aria-label="What do you want to do?">
    <label class="bu-mode" id="buModeAdd">
      <input type="radio" name="bu-mode" value="add" @checked($startMode === 'add')>
      <i class="bx bx-user-plus" aria-hidden="true"></i>
      <div><b>Add new students</b><span>Each one is added to {{ $termLabel ?: 'the current term' }} with the fees balance in your file.</span></div>
    </label>
    <label class="bu-mode" id="buModeUpdate">
      <input type="radio" name="bu-mode" value="update" @checked($startMode === 'update')>
      <i class="bx bx-edit" aria-hidden="true"></i>
      <div><b>Update existing students</b><span>Correct names, birth dates, parent phones and other details, matched by student number.</span></div>
    </label>
  </div>

  <div class="bu-grid">
    <div class="bu-steps">
      {{-- Step 1 --}}
      <section class="bu-sheet bu-step" id="buStep1">
        <div class="bu-step-top">
          <span class="bu-num">1</span>
          <div class="bu-step-body">
            <div data-show-mode="add">
              <h2>Get the file ready</h2>
              <p>Use the school's template, or your own spreadsheet: on the next step you can say which column is which. One row per student.</p>
              <div class="bu-step-act">
                <button type="button" class="sp-button sp-quiet" data-bu-template><i class="bx bx-download"></i> Download template (.csv)</button>
              </div>
              <details class="bu-guide">
                <summary>What each column takes <i class="bx bx-chevron-down"></i></summary>
                <div class="bu-scroll">
                  <table class="bu-tbl">
                    <thead><tr><th>Column</th><th></th><th>What to enter</th></tr></thead>
                    <tbody>
                      <tr><td><code>class Name</code></td><td><span class="bu-req">Required</span></td><td>The level: <code>P1</code>, <code>S3</code>, <code>Baby</code>. <code>s.3</code> and <code>Senior 3</code> work too.</td></tr>
                      <tr><td><code>class Stream</code></td><td><span class="bu-opt">If several</span></td><td>The stream, such as <code>Winners</code>. Leave blank when the level has no streams.</td></tr>
                      <tr><td><code>first_name</code>, <code>surname</code></td><td><span class="bu-req">Required</span></td><td>The student's names. <code>other_names</code> can be blank.</td></tr>
                      <tr><td><code>fees_balance</code></td><td><span class="bu-req">Required</span></td><td>What the student owes now, charged to this term. <code>1,200,000</code> is fine. <code>0</code> for none; a negative number is money in credit.</td></tr>
                      <tr><td><code>section</code></td><td><span class="bu-req">Required</span></td><td><code>day</code> or <code>boarding</code>.</td></tr>
                      <tr><td><code>student_type</code></td><td><span class="bu-req">Required</span></td><td>One of {!! collect($types)->map(fn ($t) => '<code>' . e($t) . '</code>')->implode(', ') !!}.</td></tr>
                      <tr><td><code>date_of_birth</code></td><td><span class="bu-opt">Optional</span></td><td>Day first: <code>31/12/2012</code> or <code>31-12-2012</code>, or <code>2012-12-31</code>.</td></tr>
                      <tr><td><code>gender</code></td><td><span class="bu-opt">Optional</span></td><td><code>M</code>, <code>F</code>, <code>Male</code> or <code>Female</code>.</td></tr>
                      <tr><td><code>legacy_code</code></td><td><span class="bu-opt">Optional</span></td><td>The student's number from your old system, at least 3 characters. Left blank, a new number is given.</td></tr>
                      <tr><td>Other columns</td><td><span class="bu-opt">Optional</span></td><td>nationality, religion, district, house, NIN, LIN, parent_guardian, parent_guardian_contact.</td></tr>
                    </tbody>
                  </table>
                </div>
              </details>
            </div>
            <div data-show-mode="update">
              <h2>Download your students</h2>
              <p>An Excel sheet of the students you have now, with their student numbers. Correct what's wrong and leave the rest: blank cells are left as they are, never wiped.</p>
              <div class="bu-step-act">
                <label class="bu-pick">
                  <span>Students in</span>
                  <select class="bu-select" id="buSheetClass">
                    <option value="">Every class</option>
                    @foreach($classOptions as $c)
                      <option value="{{ $c['id'] }}">{{ $c['label'] }}</option>
                    @endforeach
                  </select>
                </label>
                <a class="sp-button sp-quiet" id="buSheetLink" href="{{ route('bulk-students.update-sheet') }}"><i class="bx bx-download"></i> Download (.xlsx)</a>
              </div>
              <p class="bu-hint" style="margin-top:10px">Can change: names, gender, date of birth, nationality, religion, district, house, NIN, LIN, parent or guardian, and their phone. Class, section, student type and balance affect fees, so they aren't changed here: use <a href="{{ route('students.bulk-edit') }}">Mass Edit</a> for section and type, and stream moves for streams.</p>
            </div>
          </div>
        </div>
      </section>

      {{-- Step 2 --}}
      <section class="bu-sheet bu-step" id="buStep2">
        <div class="bu-step-top">
          <span class="bu-num">2</span>
          <div class="bu-step-body">
            <h2>Choose the file</h2>
            <p>CSV or Excel (.csv, .xlsx, .xls). Only the first sheet of an Excel file is read.</p>
            <label class="bu-drop" id="buDrop">
              <input type="file" id="fileInput" accept=".csv,.txt,.xlsx,.xls,.ods">
              <i class="bx bx-cloud-upload"></i>
              <b>Drop your file here, or click to choose</b>
              <span>Up to 3,000 students at a time.</span>
            </label>
            <div class="bu-file" id="buFile" hidden>
              <i class="bx bx-spreadsheet"></i>
              <div class="bu-file-meta"><b id="buFileName"></b><span id="buFileInfo"></span></div>
              <button type="button" class="bu-btn bu-plain" id="buReplace"><i class="bx bx-refresh"></i> Choose another</button>
            </div>
            <div class="bu-verdict is-bad" id="buReadError" hidden><i class="bx bx-error-circle"></i><div><strong>The file couldn't be read</strong><span id="buReadErrorText"></span></div></div>
            <details class="bu-map" id="buMap" hidden>
              <summary><i class="bx bx-columns" aria-hidden="true"></i> <span id="buMapSummary"></span> <span class="bu-map-go">Check columns</span></summary>
              <div class="bu-map-grid" id="buMapGrid"></div>
            </details>
          </div>
        </div>
      </section>

      {{-- Step 3 --}}
      <section class="bu-sheet bu-step" id="buStep3">
        <div class="bu-step-top">
          <span class="bu-num">3</span>
          <div class="bu-step-body">
            <h2>Review and fix</h2>
            <p id="buStep3Lede">Fix problems right here; each change is checked again straight away. Rows that still have problems are left out when you save, and you can download them.</p>

            <div id="buDone"></div>

            <div id="buResult" hidden>
              <div class="bu-sum">
                <div class="bu-tile" id="buTileOk"><b id="buCountOk">0</b><span id="buCountOkLabel">Ready</span></div>
                <div class="bu-tile" id="buTileBad"><b id="buCountBad">0</b><span>Need fixing</span></div>
                <div class="bu-tile" id="buTileSkip"><b id="buCountSkip">0</b><span id="buCountSkipLabel">Skipped</span></div>
              </div>

              <div class="bu-prev-head">
                <div class="bu-filter" role="group" aria-label="Show rows">
                  <button type="button" data-filter="bad" aria-pressed="false">Need fixing <em id="buFBad">0</em></button>
                  <button type="button" data-filter="ok" aria-pressed="false"><span id="buFOkLabel">Ready</span> <em id="buFOk">0</em></button>
                  <button type="button" data-filter="skip" aria-pressed="false">Skipped <em id="buFSkip">0</em></button>
                  <button type="button" data-filter="all" aria-pressed="false">All <em id="buFAll">0</em></button>
                </div>
                <span class="bu-checking" id="buChecking" hidden><span class="bu-spin"></span> Checking…</span>
              </div>
              <div class="bu-scroll">
                <table class="bu-tbl">
                  <thead id="buHead"></thead>
                  <tbody id="buRows"></tbody>
                </table>
                <div class="bu-more" id="buMore" hidden></div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <aside class="bu-aside">
      <section class="bu-sheet bu-box">
        <h3><i class="bx bx-history"></i> Recent imports</h3>
        <ul class="bu-hist" id="buHistory"></ul>
      </section>
      <section class="bu-sheet bu-box">
        <h3><i class="bx bx-info-circle"></i> Good to know</h3>
        <ul class="bu-facts" data-show-mode="add">
          <li><i class="bx bx-check-shield"></i><span>Only rows that pass are saved. The ones with problems stay on this page to fix, or download them as a file.</span></li>
          <li><i class="bx bx-copy"></i><span>A student already in the same class with the same names is skipped, not added twice.</span></li>
          <li><i class="bx bx-receipt"></i><span>Each fees balance is charged to {{ $termLabel ?: 'the current term' }}, and posted to the books if they're running.</span></li>
          <li><i class="bx bx-undo"></i><span>You can undo the latest import while no payments, marks or other records have been added for those students.</span></li>
        </ul>
        <ul class="bu-facts" data-show-mode="update">
          <li><i class="bx bx-search-alt"></i><span>Each row is matched by student number or old (legacy) code.</span></li>
          <li><i class="bx bx-eraser"></i><span>Blank cells leave the detail as it is. Only real changes are saved, and each one shows in the student's history.</span></li>
          <li><i class="bx bx-phone"></i><span>Phone numbers that lost their first 0 in Excel (772…) get it back.</span></li>
          <li><i class="bx bx-undo"></i><span>Undo puts back the old values, except any changed again since.</span></li>
        </ul>
      </section>
      <section class="bu-sheet bu-box" data-show-mode="add">
        <h3><i class="bx bx-grid-alt"></i> Your classes <span class="bu-hint" style="margin-left:auto;font-weight:400">{{ count($classOptions) }}</span></h3>
        @if(count($classOptions))
          <div class="bu-chips">
            @foreach($classOptions as $c)
              <span class="bu-chip">{{ $c['level'] }}@if(!in_array(strtolower($c['stream']), ['n/a', 'na', 'none', '-', ''], true)) <em>· {{ $c['stream'] }}</em>@endif</span>
            @endforeach
          </div>
        @else
          <p class="bu-hint" style="margin:0">No classes yet. Create classes before adding students.</p>
        @endif
      </section>
    </aside>
  </div>

  <div class="bu-bar" id="buBar" aria-live="polite">
    <div class="bu-bar-in">
      <div class="bu-bar-msg" id="buBarMsg"></div>
      <button type="button" class="sp-button sp-quiet" id="buDownloadBad" hidden><i class="bx bx-download"></i> <span>Download rows to fix</span></button>
      <button type="button" class="sp-button sp-go" id="buSubmit" disabled><i class="bx bx-check"></i> <span>Save</span></button>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script>
(function () {
  'use strict';

  const URLS = {
    read: @json(route('bulk-students.read')),
    check: @json(route('bulk-students.check')),
    save: @json(route('bulk-students.import')),
    undo: @json(url('students/bulk/imports/__ID__/undo')),
    sheet: @json(route('bulk-students.update-sheet')),
    template: @json(route('students.template')),
    students: @json(route('students.index')),
  };
  const FIELDS = @json($fields);
  const UPDATABLE = @json($updatable);
  const TYPES = @json($types);
  const CLASSES = @json($classOptions);
  const TERM = @json($termLabel);
  let HISTORY = @json($history);
  const REQUIRED = { add: ['level', 'first_name', 'surname', 'fees_balance', 'section', 'student_type'], update: ['student_number'] };
  // Columns for a downloaded file of rows to fix: the template's own names, so it imports straight back.
  const OUT_NAMES = { level: 'class Name', stream: 'class Stream' };
  const PAGE = 150;
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
  const plural = (n, one, many) => n + ' ' + (n === 1 ? one : (many || one + 's'));
  const isNoStream = s => ['n/a', 'na', 'none', '-', ''].includes(String(s || '').trim().toLowerCase());

  const input = $('fileInput'), drop = $('buDrop');
  const S = {
    mode: document.querySelector('input[name="bu-mode"]:checked')?.value || 'add',
    file: null, headers: [], raw: [], mapping: [],
    rows: [],          // [{line, values}]
    checked: new Map(),// line -> result
    filter: 'bad', shown: PAGE, pinned: new Set(),
    seq: 0, busy: false, saved: false,
  };

  async function api(url, body, isForm) {
    const res = await fetch(url, {
      method: 'POST',
      headers: Object.assign({ 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, isForm ? {} : { 'Content-Type': 'application/json' }),
      body: isForm ? body : JSON.stringify(body),
      credentials: 'same-origin',
    });
    let data = {};
    try { data = await res.json(); } catch (e) { /* not JSON */ }
    if (!res.ok) {
      const msg = data.message || (data.errors ? Object.values(data.errors).flat()[0] : null) || (res.status === 419 ? 'Your session expired. Reload the page and sign in again.' : 'Something went wrong (' + res.status + ').');
      throw new Error(msg);
    }
    return data;
  }

  // ── Mode ──
  function applyMode() {
    document.querySelectorAll('[data-show-mode]').forEach(el => el.classList.toggle('is-mode', el.dataset.showMode === S.mode));
    $('buCountOkLabel').textContent = S.mode === 'add' ? 'Ready to add' : 'Ready to update';
    $('buFOkLabel').textContent = 'Ready';
    $('buCountSkipLabel').textContent = S.mode === 'add' ? 'Already in, skipped' : 'No change, skipped';
    const u = new URL(location.href);
    u.searchParams.set('mode', S.mode);
    history.replaceState(null, '', u);
  }
  document.querySelectorAll('input[name="bu-mode"]').forEach(r => r.addEventListener('change', () => {
    S.mode = r.value;
    applyMode();
    if (S.raw.length) {
      // Same file, other mode: suggest columns again for it.
      readFile(S.file);
    }
  }));

  // ── Step 1 downloads ──
  document.querySelectorAll('[data-bu-template]').forEach(btn => btn.addEventListener('click', () => {
    const f = document.createElement('iframe');
    f.style.display = 'none';
    f.src = URLS.template;
    document.body.appendChild(f);
    setTimeout(() => f.remove(), 60000);
    $('buStep1').classList.add('is-done');
  }));
  $('buSheetClass').addEventListener('change', e => {
    $('buSheetLink').href = URLS.sheet + (e.target.value ? '?class=' + encodeURIComponent(e.target.value) : '');
  });
  $('buSheetLink').addEventListener('click', () => $('buStep1').classList.add('is-done'));

  // ── Step 2: file ──
  ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('is-over'); }));
  ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('is-over'); }));
  drop.addEventListener('drop', e => { const f = e.dataTransfer.files && e.dataTransfer.files[0]; if (f) readFile(f); });
  input.addEventListener('change', () => input.files[0] && readFile(input.files[0]));
  $('buReplace').addEventListener('click', () => { input.value = ''; input.click(); });

  const fmtSize = b => b < 1024 ? b + ' B' : b < 1048576 ? (b / 1024).toFixed(1) + ' KB' : (b / 1048576).toFixed(1) + ' MB';

  async function readFile(file) {
    S.file = file; S.saved = false;
    $('buDone').innerHTML = '';
    $('buFileName').textContent = file.name;
    $('buFileInfo').textContent = fmtSize(file.size) + ' · reading…';
    drop.hidden = true; $('buFile').hidden = false; $('buReadError').hidden = true;
    $('buMap').hidden = true; $('buResult').hidden = true;
    S.rows = []; S.checked = new Map(); updateBar();
    const fd = new FormData();
    fd.append('file', file);
    fd.append('mode', S.mode);
    try {
      const d = await api(URLS.read, fd, true);
      S.headers = d.headers; S.raw = d.rows; S.mapping = d.mapping;
      $('buFileInfo').textContent = fmtSize(file.size) + (d.sheet ? ' · sheet “' + d.sheet + '”' : '') + ' · ' + plural(d.rows.length, 'row');
      $('buStep2').classList.add('is-done');
      drawMap();
      buildRows();
    } catch (err) {
      $('buFileInfo').textContent = fmtSize(file.size);
      $('buReadError').hidden = false;
      $('buReadErrorText').textContent = err.message;
      $('buStep2').classList.remove('is-done');
    }
  }

  // ── Column matching ──
  function fieldChoices() {
    const keys = Object.keys(FIELDS).filter(k => S.mode === 'update'
      ? (k === 'student_number' || UPDATABLE.includes(k))
      : (k !== 'student_number'));
    return keys;
  }
  function drawMap() {
    const keys = fieldChoices();
    const used = new Set(S.mapping.filter(Boolean));
    const missing = REQUIRED[S.mode].filter(k => !used.has(k));
    const matched = S.mapping.filter(f => f && keys.includes(f)).length;
    const map = $('buMap');
    map.hidden = false;
    map.classList.toggle('is-bad', missing.length > 0);
    if (missing.length) map.open = true;
    $('buMapSummary').innerHTML = missing.length
      ? '<b>No column for ' + esc(missing.map(k => FIELDS[k]).join(', ')) + '.</b> Pick which column holds ' + (missing.length === 1 ? 'it' : 'them') + '.'
      : '<b>' + matched + ' of ' + S.headers.length + ' columns matched.</b> ' + (S.headers.length - matched ? (S.headers.length - matched) + ' not imported.' : '');
    $('buMapGrid').innerHTML = S.headers.map((h, i) => {
      const f = S.mapping[i] && keys.includes(S.mapping[i]) ? S.mapping[i] : '';
      const sample = S.raw.slice(0, 40).map(r => (r.cells[i] || '').trim()).find(Boolean) || '';
      const opts = '<option value="">Don’t import</option>' + keys.map(k => '<option value="' + k + '"' + (k === f ? ' selected' : '') + '>' + esc(FIELDS[k]) + (REQUIRED[S.mode].includes(k) ? ' *' : '') + '</option>').join('');
      return '<div class="bu-map-row' + (f ? '' : ' is-off') + '"><span title="' + esc(h + (sample ? ' — e.g. ' + sample : '')) + '">' + esc(h || 'Column ' + (i + 1)) + (sample ? ' <em>· ' + esc(sample) + '</em>' : '') + '</span><select class="bu-select" data-col="' + i + '" aria-label="Column ' + esc(h) + '">' + opts + '</select></div>';
    }).join('');
  }
  $('buMapGrid').addEventListener('change', e => {
    const sel = e.target.closest('select[data-col]');
    if (!sel) return;
    const i = +sel.dataset.col, f = sel.value || null;
    // One column per field: picking a field here frees it elsewhere.
    if (f) S.mapping = S.mapping.map((x, k) => (k !== i && x === f ? null : x));
    S.mapping[i] = f;
    drawMap();
    $('buMap').open = true;
    buildRows();
  });

  function buildRows() {
    const keys = fieldChoices();
    const missing = REQUIRED[S.mode].filter(k => !S.mapping.includes(k));
    S.rows = S.raw.map(r => {
      const values = {};
      S.mapping.forEach((f, i) => { if (f && keys.includes(f)) values[f] = r.cells[i] ?? ''; });
      return { line: r.line, values };
    }).filter(r => Object.values(r.values).some(v => String(v).trim() !== ''));
    S.checked = new Map(); S.pinned = new Set(); S.shown = PAGE;
    if (missing.length) { $('buResult').hidden = true; updateBar(); return; }
    runCheck(true);
  }

  // ── Checking ──
  let timer = null;
  function scheduleCheck() { clearTimeout(timer); timer = setTimeout(() => runCheck(false), 250); }

  async function runCheck(first) {
    const seq = ++S.seq;
    S.busy = true; $('buChecking').hidden = false; updateBar();
    try {
      const d = await api(URLS.check, { mode: S.mode, rows: S.rows });
      if (seq !== S.seq) return;
      S.checked = new Map(d.rows.map(r => [r.line, r]));
      if (first) {
        const c = counts();
        S.filter = c.bad ? 'bad' : (c.ok ? 'ok' : 'all');
      }
      $('buResult').hidden = false;
      render();
    } catch (err) {
      if (seq !== S.seq) return;
      $('buDone').innerHTML = banner('bad', 'The rows couldn’t be checked', err.message);
    } finally {
      if (seq === S.seq) { S.busy = false; $('buChecking').hidden = true; updateBar(); }
    }
  }

  function counts() {
    const c = { ok: 0, bad: 0, skip: 0, all: 0 };
    S.rows.forEach(r => { const k = S.checked.get(r.line); if (k) { c[k.status]++; c.all++; } });
    return c;
  }

  // ── Review table ──
  function render() {
    const c = counts();
    $('buCountOk').textContent = c.ok; $('buCountBad').textContent = c.bad; $('buCountSkip').textContent = c.skip;
    $('buTileOk').className = 'bu-tile' + (c.ok ? ' is-ok' : '');
    $('buTileBad').className = 'bu-tile' + (c.bad ? ' is-bad' : '');
    $('buTileSkip').className = 'bu-tile';
    $('buFBad').textContent = c.bad; $('buFOk').textContent = c.ok; $('buFSkip').textContent = c.skip; $('buFAll').textContent = c.all;
    document.querySelectorAll('[data-filter]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.filter === S.filter)));
    $('buStep3').classList.toggle('is-done', c.ok > 0 && c.bad === 0);
    drawHead();
    drawRows();
  }

  function drawHead() {
    $('buHead').innerHTML = S.mode === 'add'
      ? '<tr><th></th><th>Line</th><th>Student</th><th>Class</th><th>Section</th><th>Type</th><th style="text-align:right">Fees balance</th><th>Born</th><th>Gender</th></tr>'
      : '<tr><th></th><th>Line</th><th>Student number</th><th>Student</th><th>Changes</th></tr>';
  }

  document.querySelectorAll('[data-filter]').forEach(b => b.addEventListener('click', () => {
    S.filter = b.dataset.filter; S.pinned = new Set(); S.shown = PAGE; render();
  }));

  function visibleRows() {
    return S.rows.filter(r => {
      const k = S.checked.get(r.line);
      if (!k) return false;
      return S.filter === 'all' || k.status === S.filter || S.pinned.has(r.line);
    });
  }

  function fixControl(line, field, value) {
    const attrs = ' data-line="' + line + '" data-field="' + field + '"';
    if (field === 'level' || field === 'stream') {
      const v = S.rows.find(r => r.line === line).values;
      const cur = CLASSES.find(c => c.level.toLowerCase() === String(v.level || '').trim().toLowerCase() && (c.stream.toLowerCase() === String(v.stream || '').trim().toLowerCase() || (isNoStream(c.stream) && isNoStream(v.stream))));
      return '<select class="bu-select"' + attrs.replace('data-field="' + field + '"', 'data-field="class"') + '><option value="">Pick the class…</option>' +
        CLASSES.map(c => '<option value="' + esc(c.value) + '"' + (cur && cur.value === c.value ? ' selected' : '') + '>' + esc(c.label) + '</option>').join('') + '</select>';
    }
    const opts = { section: ['day', 'boarding'], student_type: TYPES, gender: ['Male', 'Female'] }[field];
    if (opts) {
      const low = String(value || '').toLowerCase();
      return '<select class="bu-select"' + attrs + '><option value="">' + (field === 'gender' ? 'Leave blank' : 'Pick…') + '</option>' +
        opts.map(o => '<option' + (o.toLowerCase() === low ? ' selected' : '') + '>' + esc(o) + '</option>').join('') + '</select>';
    }
    const ph = { date_of_birth: 'DD/MM/YYYY', fees_balance: '0', student_number: 'Student number' }[field] || '';
    return '<input class="bu-input" type="text"' + attrs + ' value="' + esc(value) + '" placeholder="' + ph + '"' + (field === 'fees_balance' ? ' inputmode="decimal"' : '') + '>';
  }

  function fixCell(r, k) {
    const issues = Object.entries(k.issues || {});
    if (!issues.length) {
      if (k.status === 'skip') return '<span class="bu-note">' + esc(k.note || 'Skipped') + '</span>';
      if (S.pinned.has(r.line) && k.status === 'ok') return '<span class="bu-ok-note"><i class="bx bx-check"></i> Fixed</span>';
      return '';
    }
    // One class picker covers both class and stream problems.
    const seen = new Set();
    return '<div class="bu-fixes">' + issues.map(([f, i]) => {
      const key = f === 'stream' ? 'level' : f;
      if (seen.has(key)) return '<span class="bu-note">' + esc(i.msg) + '</span>';
      seen.add(key);
      return '<label class="' + (i.level === 'warn' ? 'is-warn' : '') + '"><span>' + esc(i.msg) + '</span>' + fixControl(r.line, f, r.values[f]) + '</label>';
    }).join('') + '</div>';
  }

  // Fixes sit in a full-width strip under their row, so they stay on screen however wide the table is.
  function fixRow(r, k, span) {
    const inner = fixCell(r, k);
    return inner ? '<tr class="bu-fixrow"><td></td><td></td><td colspan="' + span + '">' + inner + '</td></tr>' : '';
  }

  function drawRows() {
    const src = visibleRows();
    const html = src.slice(0, S.shown).map(r => {
      const k = S.checked.get(r.line), v = r.values;
      const dot = k.status === 'bad' ? 'is-bad' : k.status === 'skip' ? '' : Object.values(k.issues || {}).length ? 'is-warn' : '';
      const pinned = S.pinned.has(r.line) && k.status !== S.filter && S.filter !== 'all';
      const head = '<tr class="' + (pinned ? 'is-pinned' : '') + '"><td><span class="bu-dot ' + dot + '"' + (k.status === 'skip' ? ' style="background:var(--bu-text-3)"' : '') + '></span></td><td class="bu-ln">' + r.line + '</td>';
      const cell = (f, val, cls) => '<td class="' + (cls || '') + (k.issues && k.issues[f] ? ' is-' + k.issues[f].level : '') + '">' + (String(val ?? '').trim() === '' ? '<span class="bu-empty">blank</span>' : esc(val)) + '</td>';
      if (S.mode === 'add') {
        const name = [v.first_name, v.other_names, v.surname].map(x => String(x || '').trim()).filter(Boolean).join(' ');
        const cls = k.class_label || [v.level, isNoStream(v.stream) ? '' : v.stream].filter(Boolean).join(' ');
        return head +
          '<td class="' + ((k.issues || {}).first_name || (k.issues || {}).surname ? 'is-bad' : '') + '">' + (name ? esc(name) : '<span class="bu-empty">no name</span>') + '</td>' +
          '<td class="' + ((k.issues || {}).level || (k.issues || {}).stream ? 'is-bad' : '') + '">' + (cls ? esc(cls) : '<span class="bu-empty">blank</span>') + '</td>' +
          cell('section', k.clean?.section || v.section) +
          cell('student_type', k.clean?.student_type || v.student_type) +
          cell('fees_balance', k.clean?.fees_balance != null ? Number(k.clean.fees_balance).toLocaleString() : v.fees_balance, 'bu-n') +
          cell('date_of_birth', k.clean?.date_of_birth ? k.clean.date_of_birth.split('-').reverse().join('/') : v.date_of_birth) +
          cell('gender', k.clean?.gender || v.gender) + '</tr>' + fixRow(r, k, 8);
      }
      const st = k.student;
      const changes = (k.changes || []).length
        ? '<ul class="bu-changes">' + k.changes.map(ch => '<li><b>' + esc(ch.label) + ':</b> ' + (ch.from ? '<s>' + esc(ch.field === 'date_of_birth' ? ch.from.split('-').reverse().join('/') : ch.from) + '</s> → ' : '') + '<ins>' + esc(ch.field === 'date_of_birth' ? ch.to.split('-').reverse().join('/') : ch.to) + '</ins></li>').join('') + '</ul>'
        : '<span class="bu-empty">none</span>';
      return head + cell('student_number', v.student_number) +
        '<td class="bu-who">' + (st ? '<b>' + esc(st.name) + (st.inactive ? '<span class="bu-tag">Inactive</span>' : '') + '</b><span>' + esc(st.class || '') + '</span>' : '<span class="bu-empty">not found</span>') + '</td>' +
        '<td style="white-space:normal">' + changes + '</td></tr>' + fixRow(r, k, 3);
    }).join('');
    const cols = S.mode === 'add' ? 9 : 5;
    const empty = { bad: 'Nothing needs fixing.', ok: 'No rows are ready yet.', skip: 'No rows are skipped.', all: 'No rows.' }[S.filter];
    $('buRows').innerHTML = html || '<tr><td colspan="' + cols + '" class="bu-empty" style="text-align:center;padding:18px">' + empty + '</td></tr>';
    const more = $('buMore');
    more.hidden = src.length <= S.shown;
    more.innerHTML = 'Showing ' + S.shown + ' of ' + src.length + '. <button type="button" class="bu-btn bu-plain" id="buShowMore">Show more</button>';
  }
  $('buMore').addEventListener('click', e => { if (e.target.closest('#buShowMore')) { S.shown += PAGE; drawRows(); } });

  // Editing a fix: keep the row on screen until the filter changes, then check again.
  $('buRows').addEventListener('change', e => {
    const el = e.target.closest('[data-line][data-field]');
    if (!el) return;
    const line = +el.dataset.line, row = S.rows.find(r => r.line === line);
    if (!row) return;
    if (el.dataset.field === 'class') {
      const c = CLASSES.find(x => x.value === el.value);
      row.values.level = c ? c.level : '';
      row.values.stream = c ? (isNoStream(c.stream) ? '' : c.stream) : '';
    } else {
      row.values[el.dataset.field] = el.value;
    }
    visibleRows().slice(0, S.shown).forEach(r => S.pinned.add(r.line));
    scheduleCheck();
  });
  $('buRows').addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.matches('input.bu-input')) { e.preventDefault(); e.target.blur(); }
  });

  // ── Bottom bar ──
  function updateBar() {
    const c = counts();
    const bar = $('buBar'), msg = $('buBarMsg'), go = $('buSubmit'), dl = $('buDownloadBad');
    bar.classList.toggle('is-on', !!S.file && S.rows.length > 0 && S.checked.size > 0);
    const verb = S.mode === 'add' ? 'Add' : 'Update';
    go.querySelector('span').textContent = c.ok ? verb + ' ' + plural(c.ok, 'student') : verb + ' students';
    go.disabled = !c.ok || S.busy;
    dl.hidden = !c.bad;
    dl.querySelector('span').textContent = 'Download ' + plural(c.bad, 'row') + ' to fix';
    if (!c.ok && !c.bad) msg.innerHTML = '<b>Nothing to save.</b> Every row is skipped.';
    else if (!c.ok) msg.innerHTML = '<b>' + plural(c.bad, 'row') + ' to fix</b> before anything can be saved.';
    else if (c.bad) msg.innerHTML = '<b>' + c.ok + ' ready.</b> ' + plural(c.bad, 'row') + ' with problems will stay here.';
    else msg.innerHTML = '<b>' + plural(c.ok, 'student') + ' ready</b>' + (S.mode === 'add' && TERM ? ' to add to ' + esc(TERM) + '.' : '.');
  }

  // ── Download the rows to fix ──
  $('buDownloadBad').addEventListener('click', () => {
    const keys = fieldChoices().filter(k => S.mapping.includes(k));
    const bad = S.rows.filter(r => S.checked.get(r.line)?.status === 'bad');
    const q = v => { const s = String(v ?? ''); return /[",\n\r]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    const lines = [keys.map(k => OUT_NAMES[k] || k).concat(['line_in_original', 'what_to_fix']).map(q).join(',')];
    bad.forEach(r => {
      const k = S.checked.get(r.line);
      const why = Object.entries(k.issues || {}).filter(([, i]) => i.level === 'bad').map(([, i]) => i.msg).join(' ');
      lines.push(keys.map(f => r.values[f] ?? '').concat([r.line, why]).map(q).join(','));
    });
    const blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = (S.file?.name || 'students').replace(/\.[^.]+$/, '') + ' - to fix.csv';
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 5000);
  });

  // ── Save ──
  $('buSubmit').addEventListener('click', async () => {
    const go = $('buSubmit');
    const c = counts();
    if (!c.ok) return;
    go.disabled = true;
    const label = go.innerHTML;
    go.innerHTML = '<span class="bu-spin"></span> <span>Saving…</span>';
    $('buBarMsg').innerHTML = '<b>Saving ' + plural(c.ok, 'student') + '.</b> Keep this tab open.';
    S.busy = true;
    try {
      const d = await api(URLS.save, { mode: S.mode, rows: S.rows, file_name: S.file?.name || null });
      const res = new Map(d.rows.map(r => [r.line, r]));
      // Saved and skipped rows leave the page; rows still with problems stay to be fixed.
      S.rows = S.rows.filter(r => res.get(r.line)?.status === 'bad');
      S.checked = new Map(S.rows.map(r => [r.line, res.get(r.line)]));
      S.pinned = new Set(); S.filter = S.rows.length ? 'bad' : 'all'; S.saved = true;
      HISTORY = d.history || HISTORY;
      drawHistory();
      const n = d.counts.saved, verb = S.mode === 'add' ? 'added' : 'updated';
      const title = plural(n, 'student') + ' ' + verb + (S.mode === 'add' && TERM ? ' to ' + TERM : '') + '.';
      const parts = [];
      if (d.counts.skipped) parts.push(plural(d.counts.skipped, 'row') + ' skipped (' + (S.mode === 'add' ? 'already in the system' : 'nothing to change') + ').');
      if (S.rows.length) parts.push(plural(S.rows.length, 'row') + ' still ' + (S.rows.length === 1 ? 'needs' : 'need') + ' fixing below; fix them and save again, or download them.');
      $('buDone').innerHTML = banner(n ? 'ok' : 'bad', n ? title : 'Nothing was saved.', parts.join(' '),
        n ? '<a class="sp-button sp-quiet" href="' + URLS.students + '">View students</a>' + (d.import_id ? ' <button type="button" class="sp-button sp-quiet" data-undo-now="' + d.import_id + '"><i class="bx bx-undo"></i> Undo this import</button>' : '') : '');
      $('buResult').hidden = !S.rows.length;
      render();
      $('buDone').scrollIntoView({ behavior: 'smooth', block: 'center' });
    } catch (err) {
      $('buDone').innerHTML = banner('bad', 'Nothing was saved', err.message);
    } finally {
      S.busy = false;
      go.innerHTML = label;
      updateBar();
    }
  });
  $('buDone').addEventListener('click', e => {
    const b = e.target.closest('[data-undo-now]');
    if (b) { const el = document.querySelector('#buHistory [data-hist="' + b.dataset.undoNow + '"]'); el?.scrollIntoView({ behavior: 'smooth', block: 'center' }); el?.querySelector('[data-undo-ask]')?.click(); }
  });

  function banner(kind, title, text, actions) {
    return '<div class="bu-done' + (kind === 'bad' ? ' is-bad' : '') + '" role="status"><i class="bx ' + (kind === 'bad' ? 'bx-error-circle' : 'bx-check-circle') + '"></i><div><strong>' + esc(title) + '</strong>' + (text ? '<span>' + esc(text) + '</span>' : '') + (actions ? '<div class="bu-done-act">' + actions + '</div>' : '') + '</div></div>';
  }

  // ── History and undo ──
  function drawHistory() {
    const ul = $('buHistory');
    if (!HISTORY.length) { ul.innerHTML = '<li class="bu-hist-why" style="border:0;padding:0">No imports yet. They\'ll be listed here, and the latest can be undone.</li>'; return; }
    ul.innerHTML = HISTORY.map(h => {
      const what = (h.mode === 'add' ? 'Added ' : 'Updated ') + plural(h.saved, 'student');
      const meta = [h.file, h.by].filter(Boolean).join(' · ');
      let act = '';
      if (h.undone) act = '<div class="bu-hist-why">Undone ' + esc(h.undone) + '</div>';
      else if (h.can_undo) act = '<div class="bu-hist-undo"><button type="button" class="sp-button sp-quiet" data-undo-ask="' + h.id + '"><i class="bx bx-undo"></i> Undo</button></div>';
      else if (h.is_latest && h.undo_block) act = '<div class="bu-hist-why">Can’t be undone: ' + esc(h.undo_block.replace(/\.$/, '').toLowerCase()) + '.</div>';
      return '<li data-hist="' + h.id + '" class="' + (h.undone ? 'is-undone' : '') + '"><div class="bu-hist-top"><b>' + esc(what) + '</b><time title="' + esc(h.at) + '">' + esc(h.when) + '</time></div>' +
        (meta ? '<div class="bu-hist-meta" title="' + esc(meta) + '">' + esc(meta) + '</div>' : '') + act + '</li>';
    }).join('');
  }
  $('buHistory').addEventListener('click', async e => {
    const ask = e.target.closest('[data-undo-ask]');
    const yes = e.target.closest('[data-undo-yes]');
    const no = e.target.closest('[data-undo-no]');
    if (ask) {
      const h = HISTORY.find(x => String(x.id) === ask.dataset.undoAsk);
      const what = h.mode === 'add'
        ? 'Remove these ' + plural(h.saved, 'student') + ' and cancel their opening charges?'
        : 'Put back the old details of ' + plural(h.saved, 'student') + '?';
      ask.parentElement.innerHTML = '<span class="bu-hist-ask">' + esc(what) + '</span><button type="button" class="sp-button sp-danger" data-undo-yes="' + h.id + '">Yes, undo</button><button type="button" class="sp-button sp-quiet" data-undo-no>Keep</button>';
    } else if (no) {
      drawHistory();
    } else if (yes) {
      yes.disabled = true; yes.innerHTML = '<span class="bu-spin"></span> Undoing…';
      try {
        const d = await api(URLS.undo.replace('__ID__', yes.dataset.undoYes), {});
        HISTORY = d.history; drawHistory();
        $('buDone').innerHTML = banner('ok', d.message, '');
      } catch (err) {
        drawHistory();
        $('buDone').innerHTML = banner('bad', 'The import wasn’t undone', err.message);
      }
    }
  });

  // Unsaved work: ask before leaving.
  window.addEventListener('beforeunload', e => {
    if (S.rows.length && !S.saved && counts().ok) { e.preventDefault(); e.returnValue = ''; }
  });

  applyMode();
  drawHistory();
  updateBar();
})();
</script>
@endsection
