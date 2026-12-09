@extends('layouts.contentNavbarLayout')

@section('title', 'SchoolPlus - Bulk Fees Adjustments')

@php
  $charges = $feeAdjustments->where('adjustment_type', 'increment')->count();
  $reliefs = $feeAdjustments->count() - $charges;
  $termLabel = $currentTerm ? trim($currentTerm->type . ' · ' . $currentTerm->academic_year) : null;
  // Entries can't sit before the term's charges: default to the term's first day until it starts.
  $termStart = $currentTerm?->start_date ? \Carbon\Carbon::parse($currentTerm->start_date) : null;
  $defaultPostDate = ($termStart && $termStart->isFuture()) ? $termStart->format('Y-m-d') : now()->format('Y-m-d');
  $postDateHint = $termStart && $termStart->isFuture()
    ? 'Dates before ' . $termStart->format('j M Y') . ', when ' . $currentTerm->type . ' starts, are moved to that day.'
    : null;
@endphp

@section('page-style')
<style>
  /* ---------- Bulk adjustments (bfa) ---------- */
  .bfa { --bfa-charge: var(--tk-warn); --bfa-charge-soft: var(--tk-warn-soft); --bfa-relief: var(--tk-ok); --bfa-relief-soft: var(--tk-ok-soft); }
  .bfa .num { font-variant-numeric: tabular-nums; }
  .bfa [hidden] { display: none !important; }
  .bfa-term { display: inline-flex; align-items: center; gap: .35rem; height: 24px; padding: 0 .6rem; border-radius: 999px; background: var(--tk-primary-soft); color: var(--tk-primary); font-size: .75rem; font-weight: 600; margin-left: .35rem; vertical-align: 2px; }
  .bfa .sp-seg a { cursor: pointer; }

  /* notice (failed rows) */
  .bfa-x { width: 32px; height: 32px; border: 0; border-radius: 8px; background: transparent; color: var(--tk-ink-3); display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; cursor: pointer; transition: background-color 160ms ease, color 160ms ease; }
  .bfa-x:hover { background: var(--tk-surface-2); color: var(--tk-ink); }

  /* layout */
  .bfa-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 1.25rem; align-items: start; }
  .bfa-main { display: grid; gap: 1rem; min-width: 0; }
  .bfa-sec { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); padding: 1.15rem 1.25rem 1.25rem; min-width: 0; }
  .bfa-sec-head { display: flex; align-items: flex-start; gap: .85rem; flex-wrap: wrap; margin-bottom: 1rem; }
  .bfa-sec-head > div:first-of-type { flex: 1 1 220px; min-width: 0; }
  .bfa-step { flex: none; width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: .8125rem; background: var(--tk-surface-2); border: 1px solid var(--tk-border); color: var(--tk-ink-2); transition: background-color 200ms ease, color 200ms ease, border-color 200ms ease; }
  .bfa-step i { font-size: 1rem; }
  .bfa-sec.is-done .bfa-step { background: var(--tk-primary); border-color: var(--tk-primary); color: var(--tk-primary-ink); }
  .bfa-sec h2 { font-size: 1rem; font-weight: 700; margin: .15rem 0 .15rem; color: var(--tk-ink); }
  .bfa-sec-head p { margin: 0; color: var(--tk-ink-3); font-size: .8125rem; }
  .bfa-tools { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; }
  .bfa-seg-sm { display: inline-flex; padding: 3px; gap: 2px; border-radius: 9px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); }
  .bfa-seg-sm button { height: 28px; padding: 0 .65rem; border: 0; border-radius: 6px; background: transparent; color: var(--tk-ink-2); font-size: .78rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: .3rem; transition: background-color 160ms ease, color 160ms ease; }
  .bfa-seg-sm button .n { color: var(--tk-ink-3); font-weight: 500; font-variant-numeric: tabular-nums; }
  .bfa-seg-sm button[aria-pressed="true"] { background: var(--tk-raised); color: var(--tk-ink); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
  .bfa-search { position: relative; }
  .bfa-search i { position: absolute; left: .65rem; top: 50%; transform: translateY(-50%); color: var(--tk-ink-3); font-size: 1rem; pointer-events: none; }
  .bfa-input { height: 36px; padding: 0 .75rem; border-radius: 9px; border: 1px solid var(--tk-border-strong); background: var(--tk-raised); color: var(--tk-ink); font-size: .8125rem; width: 100%; transition: border-color 160ms ease, box-shadow 160ms ease; }
  .bfa-search .bfa-input { padding-left: 2rem; width: 200px; }
  .bfa-input:focus { outline: none; border-color: var(--tk-primary); box-shadow: 0 0 0 3px var(--tk-primary-soft); }
  .bfa-input::placeholder { color: var(--tk-ink-3); }
  select.bfa-input { padding-right: 2rem; }

  /* adjustment cards */
  .bfa-adjs { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: .65rem; }
  .bfa-adj { position: relative; display: grid; gap: .35rem; padding: .85rem .95rem .9rem; border-radius: 11px; border: 1px solid var(--tk-border); background: var(--tk-raised); cursor: pointer; transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms var(--tk-ease); }
  .bfa-adj:hover { border-color: var(--tk-border-strong); }
  .bfa-adj:active { transform: scale(.985); }
  .bfa-adj input { position: absolute; opacity: 0; pointer-events: none; }
  .bfa-adj:has(input:focus-visible) { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .bfa-adj:has(input:checked) { border-color: var(--tk-primary); box-shadow: 0 0 0 1px var(--tk-primary), 0 6px 16px -8px rgba(var(--brand-rgb), .35); }
  .bfa-kind { display: inline-flex; align-items: center; gap: .25rem; justify-self: start; height: 20px; padding: 0 .45rem; border-radius: 6px; font-size: .6875rem; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; }
  .bfa-kind i { font-size: .85rem; }
  .bfa-kind.charge { background: var(--bfa-charge-soft); color: var(--bfa-charge); }
  .bfa-kind.relief { background: var(--bfa-relief-soft); color: var(--bfa-relief); }
  .bfa-adj-name { font-weight: 600; color: var(--tk-ink); line-height: 1.3; overflow-wrap: anywhere; padding-right: 1.4rem; }
  .bfa-adj-amt { font-size: 1.125rem; font-weight: 700; color: var(--tk-ink); letter-spacing: -.01em; }
  .bfa-adj-amt small { font-size: .6875rem; font-weight: 600; color: var(--tk-ink-3); letter-spacing: .02em; margin-right: .15rem; }
  .bfa-tick { position: absolute; top: .7rem; right: .7rem; width: 20px; height: 20px; border-radius: 50%; border: 1.5px solid var(--tk-border-strong); display: inline-flex; align-items: center; justify-content: center; color: transparent; font-size: .9rem; transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, transform 200ms var(--tk-ease); }
  .bfa-adj:has(input:checked) .bfa-tick { background: var(--tk-primary); border-color: var(--tk-primary); color: var(--tk-primary-ink); transform: scale(1.05); }
  .bfa-muted { color: var(--tk-ink-3); margin: .25rem 0 0; font-size: .8125rem; }

  /* class chips */
  .bfa-chips { display: flex; flex-wrap: wrap; gap: .45rem; }
  .bfa-chip { display: inline-flex; align-items: center; gap: .35rem; height: 34px; padding: 0 .8rem; border-radius: 999px; border: 1px solid var(--tk-border-strong); background: var(--tk-raised); color: var(--tk-ink-2); font-size: .8125rem; font-weight: 600; cursor: pointer; transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, transform 160ms var(--tk-ease); }
  .bfa-chip:hover { border-color: var(--tk-primary); color: var(--tk-ink); }
  .bfa-chip:active { transform: scale(.96); }
  .bfa-chip:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .bfa-chip i { font-size: 1rem; width: 0; overflow: hidden; margin-left: -.35rem; transition: width 160ms var(--tk-ease), margin 160ms var(--tk-ease); }
  .bfa-chip[aria-pressed="true"] { background: var(--tk-primary-soft); border-color: var(--tk-primary); color: var(--tk-primary); }
  .bfa-chip[aria-pressed="true"] i { width: 1rem; margin-left: 0; }
  .bfa-link { border: 0; background: none; padding: 0; color: var(--tk-primary); font-weight: 600; font-size: .8125rem; cursor: pointer; }
  .bfa-link:hover { text-decoration: underline; }
  .bfa-link[disabled] { color: var(--tk-ink-3); cursor: default; text-decoration: none; }

  /* students table */
  .bfa-tbar { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; margin-bottom: .75rem; }
  .bfa-tbar .bfa-search { flex: 1 1 220px; }
  .bfa-tbar .bfa-search .bfa-input { width: 100%; }
  .bfa-selcount { font-size: .8125rem; color: var(--tk-ink-3); }
  .bfa-selcount b { color: var(--tk-ink); font-weight: 700; }
  .bfa-table-wrap { border: 1px solid var(--tk-border); border-radius: 10px; overflow: auto; max-height: 540px; background: var(--tk-raised); }
  .bfa-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .8125rem; }
  .bfa-table th { position: sticky; top: 0; z-index: 1; background: var(--tk-surface-2); backdrop-filter: blur(6px); text-align: left; font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); padding: .6rem .75rem; border-bottom: 1px solid var(--tk-border); white-space: nowrap; }
  body[data-theme="dark"] .bfa-table th { background: #172033; }
  .bfa-table td { padding: .6rem .75rem; border-bottom: 1px solid var(--tk-border); color: var(--tk-ink-2); vertical-align: middle; }
  .bfa-table tbody tr:last-child td { border-bottom: 0; }
  .bfa-table .r { text-align: right; white-space: nowrap; }
  .bfa-table .ck { width: 44px; padding-right: 0; }
  .bfa-table tbody tr { cursor: pointer; transition: background-color 120ms ease; }
  .bfa-table tbody tr:hover { background: var(--tk-surface-2); }
  .bfa-table tbody tr.is-on { background: var(--tk-primary-soft); }
  .bfa-who b { display: block; color: var(--tk-ink); font-weight: 600; }
  .bfa-who span { font-size: .75rem; color: var(--tk-ink-3); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
  .bfa-new { color: var(--tk-ink); font-weight: 700; }
  .bfa-up { color: var(--bfa-charge); font-weight: 600; }
  .bfa-down { color: var(--bfa-relief); font-weight: 600; }
  .bfa-neg { color: var(--bfa-relief); }
  .bfa-ck { width: 17px; height: 17px; accent-color: var(--tk-primary); cursor: pointer; vertical-align: middle; }
  .bfa-state { padding: 2.25rem 1rem; text-align: center; color: var(--tk-ink-3); }
  .bfa-state i { display: block; font-size: 1.6rem; margin-bottom: .35rem; color: var(--tk-ink-3); }
  .bfa-state b { display: block; color: var(--tk-ink); margin-bottom: .15rem; }
  .bfa-state.is-error i, .bfa-state.is-error b { color: var(--tk-bad); }
  .bfa-skel td { cursor: default; }
  .bfa-skel span { display: block; height: 10px; border-radius: 5px; background: linear-gradient(90deg, var(--tk-surface-2) 0%, var(--tk-border) 50%, var(--tk-surface-2) 100%); background-size: 200% 100%; animation: bfa-shimmer 1.1s linear infinite; }
  @keyframes bfa-shimmer { from { background-position: 200% 0; } to { background-position: -200% 0; } }

  /* receipt */
  .bfa-receipt { position: sticky; top: 88px; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: 14px; overflow: hidden; }
  .bfa-rc-head { padding: 1.1rem 1.2rem 1rem; border-bottom: 1px dashed var(--tk-border-strong); position: relative; }
  .bfa-rc-head::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--tk-primary); }
  .bfa-rc-head.charge::before { background: var(--bfa-charge); }
  .bfa-rc-head.relief::before { background: var(--bfa-relief); }
  .bfa-eyebrow { font-size: .6875rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--tk-ink-3); margin: 0 0 .4rem; }
  .bfa-rc-name { font-size: 1.05rem; font-weight: 700; color: var(--tk-ink); margin: 0 0 .4rem; overflow-wrap: anywhere; }
  .bfa-rc-name.is-empty { color: var(--tk-ink-3); font-weight: 600; }
  .bfa-rc-body { padding: 1rem 1.2rem 1.2rem; display: grid; gap: 1rem; }
  .bfa-lines { display: grid; gap: .5rem; margin: 0; }
  .bfa-lines div { display: flex; justify-content: space-between; gap: 1rem; }
  .bfa-lines dt { font-weight: 500; color: var(--tk-ink-3); }
  .bfa-lines dd { margin: 0; color: var(--tk-ink); font-weight: 600; text-align: right; }
  .bfa-net { padding: .9rem 1rem; border-radius: 11px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); }
  .bfa-net p { margin: 0; font-size: .75rem; color: var(--tk-ink-3); font-weight: 600; }
  .bfa-net strong { display: block; font-size: 1.75rem; line-height: 1.15; font-weight: 750; letter-spacing: -.02em; color: var(--tk-ink); margin: .2rem 0 .15rem; overflow-wrap: anywhere; }
  .bfa-net strong small { font-size: .8125rem; font-weight: 600; color: var(--tk-ink-3); margin-right: .2rem; letter-spacing: 0; }
  .bfa-net.charge { background: var(--bfa-charge-soft); border-color: color-mix(in srgb, var(--bfa-charge) 22%, transparent); }
  .bfa-net.charge strong { color: var(--bfa-charge); }
  .bfa-net.relief { background: var(--bfa-relief-soft); border-color: color-mix(in srgb, var(--bfa-relief) 22%, transparent); }
  .bfa-net.relief strong { color: var(--bfa-relief); }
  .bfa-checks { list-style: none; margin: 0; padding: 0; display: grid; gap: .4rem; font-size: .8125rem; }
  .bfa-checks li { display: flex; align-items: center; gap: .5rem; color: var(--tk-ink-3); }
  .bfa-checks li i { width: 18px; height: 18px; border-radius: 50%; border: 1.5px solid var(--tk-border-strong); display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; color: transparent; transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease; }
  .bfa-checks li.is-done { color: var(--tk-ink); }
  .bfa-checks li.is-done i { background: var(--tk-ok); border-color: var(--tk-ok); color: var(--tk-surface); }
  body[data-theme="dark"] .bfa-checks li.is-done i { color: #052e1c; }
  .bfa-field { display: grid; gap: .35rem; }
  .bfa-field label, .bfa-label { font-size: .75rem; font-weight: 600; color: var(--tk-ink-2); }
  .bfa-hint { font-size: .75rem; color: var(--tk-ink-3); margin: 0; }
  .bfa-apply { width: 100% !important; height: 44px !important; }
  .bfa-fine { display: flex; gap: .45rem; font-size: .75rem; color: var(--tk-ink-3); margin: 0; }
  .bfa-fine i { font-size: .95rem; margin-top: .05rem; }

  /* mobile dock */
  .bfa-dock { position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 1030; display: none; align-items: center; gap: .75rem; padding: .6rem .6rem .6rem 1rem; border-radius: 14px; background: var(--tk-raised); border: 1px solid var(--tk-border-strong); box-shadow: 0 16px 32px -12px rgba(15, 23, 42, .35); transform: translateY(calc(100% + 24px)); transition: transform 260ms var(--tk-ease); }
  .bfa-dock.is-up { transform: none; }
  .bfa-dock div { flex: 1; min-width: 0; line-height: 1.2; }
  .bfa-dock small { display: block; font-size: .6875rem; color: var(--tk-ink-3); font-weight: 600; }
  .bfa-dock b { font-size: 1rem; color: var(--tk-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }

  /* spreadsheet mode */
  .bfa-sheet { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: 14px; overflow: hidden; }
  .bfa-sheet-steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .bfa-sheet-step { padding: 1.25rem 1.3rem 1.4rem; display: grid; gap: .85rem; align-content: start; border-right: 1px solid var(--tk-border); }
  .bfa-sheet-step:last-child { border-right: 0; }
  .bfa-sheet-step header { display: flex; gap: .7rem; align-items: flex-start; }
  .bfa-sheet-step h2 { font-size: .9375rem; font-weight: 700; margin: .2rem 0 .1rem; color: var(--tk-ink); }
  .bfa-sheet-step header p { margin: 0; font-size: .8125rem; color: var(--tk-ink-3); }
  .bfa-dir { display: grid; grid-template-columns: 1fr 1fr; gap: .45rem; }
  .bfa-dir label { position: relative; display: grid; gap: .1rem; padding: .6rem .7rem; border-radius: 10px; border: 1px solid var(--tk-border-strong); background: var(--tk-raised); cursor: pointer; transition: border-color 160ms ease, background-color 160ms ease; }
  .bfa-dir input { position: absolute; opacity: 0; pointer-events: none; }
  .bfa-dir b { font-size: .8125rem; color: var(--tk-ink); display: flex; align-items: center; gap: .3rem; }
  .bfa-dir span { font-size: .72rem; color: var(--tk-ink-3); }
  .bfa-dir label:has(input:focus-visible) { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .bfa-dir label.charge:has(input:checked) { border-color: var(--bfa-charge); background: var(--bfa-charge-soft); }
  .bfa-dir label.charge:has(input:checked) b { color: var(--bfa-charge); }
  .bfa-dir label.relief:has(input:checked) { border-color: var(--bfa-relief); background: var(--bfa-relief-soft); }
  .bfa-dir label.relief:has(input:checked) b { color: var(--bfa-relief); }
  .bfa-cols { display: grid; grid-template-columns: minmax(0, auto) minmax(0, auto) minmax(0, auto) max-content; border: 1px solid var(--tk-border); border-radius: 10px; overflow: hidden; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .75rem; }
  .bfa-cols div { display: contents; }
  .bfa-cols span { padding: .4rem .5rem; border-right: 1px solid var(--tk-border); border-bottom: 1px solid var(--tk-border); color: var(--tk-ink-3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
  .bfa-cols span:nth-child(4) { border-right: 0; }
  .bfa-seg a[aria-current="page"] { color: var(--tk-primary); box-shadow: 0 1px 3px rgba(15, 23, 42, .12), 0 0 0 1px var(--tk-border); }
  .bfa-cols div:last-child span { border-bottom: 0; }
  .bfa-cols div:first-child span { background: var(--tk-surface-2); color: var(--tk-ink-2); font-weight: 600; }
  .bfa-cols .hot { color: var(--tk-primary) !important; font-weight: 700; background: var(--tk-primary-soft) !important; }
  .bfa-drop { position: relative; display: grid; justify-items: center; gap: .3rem; text-align: center; padding: 1.5rem 1rem; border-radius: 12px; border: 1.5px dashed var(--tk-border-strong); background: var(--tk-raised); cursor: pointer; transition: border-color 160ms ease, background-color 160ms ease; }
  .bfa-drop:hover, .bfa-drop.is-over { border-color: var(--tk-primary); background: var(--tk-primary-soft); }
  .bfa-drop:has(input:focus-visible) { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .bfa-drop input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
  .bfa-drop > i { font-size: 1.7rem; color: var(--tk-primary); }
  .bfa-drop b { color: var(--tk-ink); font-size: .875rem; overflow-wrap: anywhere; }
  .bfa-drop span { font-size: .75rem; color: var(--tk-ink-3); }
  .bfa-drop.has-file { border-style: solid; border-color: var(--tk-ok); background: var(--tk-ok-soft); }
  .bfa-drop.has-file > i { color: var(--tk-ok); }
  .bfa-sheet-foot { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; padding: .9rem 1.3rem; border-top: 1px solid var(--tk-border); background: var(--tk-surface-2); }
  .bfa-sheet-foot p { margin: 0; font-size: .8125rem; color: var(--tk-ink-3); display: flex; gap: .4rem; align-items: center; }

  /* confirm dialog */
  .bfa-confirm-net { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .85rem 1rem; border-radius: 11px; background: var(--tk-surface-2); margin: .25rem 0 1rem; }
  .bfa-confirm-net span { color: var(--tk-ink-3); font-weight: 600; font-size: .8125rem; }
  .bfa-confirm-net b { font-size: 1.25rem; }
  .bfa-confirm-net.charge b { color: var(--bfa-charge); }
  .bfa-confirm-net.relief b { color: var(--bfa-relief); }
  .bfa-spin { width: 16px; height: 16px; border-radius: 50%; border: 2px solid currentColor; border-right-color: transparent; animation: bfa-rot .6s linear infinite; }
  @keyframes bfa-rot { to { transform: rotate(360deg); } }

  @media (max-width: 1199.98px) {
    .bfa-grid { grid-template-columns: minmax(0, 1fr) 300px; }
  }
  @media (max-width: 991.98px) {
    .bfa-grid { grid-template-columns: minmax(0, 1fr); }
    .bfa-receipt { position: static; }
    .bfa-dock { display: flex; }
    .bfa-sheet-steps { grid-template-columns: minmax(0, 1fr); }
    .bfa-sheet-step { border-right: 0; border-bottom: 1px solid var(--tk-border); }
    .bfa-sheet-step:last-child { border-bottom: 0; }
    .bfa-page-pad { padding-bottom: 5rem; }
  }
  @media (max-width: 575.98px) {
    .bfa-sec { padding: 1rem; }
    .bfa-sec-head .bfa-tools { width: 100%; }
    .bfa-sec-head .bfa-search, .bfa-sec-head .bfa-search .bfa-input { width: 100%; }
    .bfa-adjs { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    .bfa-adj-amt { font-size: 1rem; }
    .bfa-table .hide-sm { display: none; }
    .bfa-term { margin: .35rem 0 0; }
  }
  @media (prefers-reduced-motion: reduce) {
    .bfa *, .bfa-dock { transition-duration: 0ms !important; animation: none !important; }
  }
</style>
@endsection

@section('content')
<div class="sp-page bfa bfa-page-pad" id="bulkAdjustmentApp">

  <x-sp.page-header eyebrow="Fees" title="Bulk adjustments">
    <p class="sp-lede">
      Apply one charge or relief to many students at once.
      @if($termLabel)<span class="bfa-term"><i class="bx bx-calendar" aria-hidden="true"></i>{{ $termLabel }}</span>@endif
    </p>
    <x-slot:actions>
      <nav class="sp-seg bfa-seg" aria-label="How to adjust">
        <a href="#adjustment" data-mode="composer" aria-current="page"><i class="bx bx-layer" aria-hidden="true"></i> From an adjustment</a>
        <a href="#spreadsheet" data-mode="sheet"><i class="bx bx-spreadsheet" aria-hidden="true"></i> From a spreadsheet</a>
      </nav>
    </x-slot:actions>
  </x-sp.page-header>


  {{-- Failed students now show as a bulk summary toast (sp-notify flash bridge). --}}

  {{-- ============ Mode 1: compose from a saved adjustment ============ --}}
  <div id="bfaComposer" data-panel="composer">
    @if($feeAdjustments->isEmpty())
      <x-sp.empty icon="bx-slider-alt" title="No adjustments set up yet"
                  text="Adjustments are the charges and reliefs (trips, bursaries, uniforms) you apply on top of term fees. Create one under Fee Structures, then come back here.">
        <a href="{{ route('feesStructures.index') }}" class="sp-button sp-go"><i class="bx bx-plus" aria-hidden="true"></i> Create an adjustment</a>
      </x-sp.empty>
    @else
      <div class="bfa-grid">
        <div class="bfa-main">

          {{-- 1. Adjustment --}}
          <section class="bfa-sec" id="secAdjustment" aria-labelledby="secAdjTitle">
            <div class="bfa-sec-head">
              <span class="bfa-step" aria-hidden="true"><span>1</span></span>
              <div>
                <h2 id="secAdjTitle">Choose the adjustment</h2>
                <p>Charges add to what a student owes. Reliefs take it down.</p>
              </div>
              <div class="bfa-tools">
                @if($charges && $reliefs)
                  <div class="bfa-seg-sm" role="group" aria-label="Filter adjustments">
                    <button type="button" data-kind-filter="all" aria-pressed="true">All <span class="n">{{ $feeAdjustments->count() }}</span></button>
                    <button type="button" data-kind-filter="charge" aria-pressed="false">Charges <span class="n">{{ $charges }}</span></button>
                    <button type="button" data-kind-filter="relief" aria-pressed="false">Reliefs <span class="n">{{ $reliefs }}</span></button>
                  </div>
                @endif
                @if($feeAdjustments->count() > 6)
                  <label class="bfa-search">
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input type="search" class="bfa-input" id="adjSearch" placeholder="Find an adjustment" aria-label="Find an adjustment" autocomplete="off">
                  </label>
                @endif
              </div>
            </div>

            <div class="bfa-adjs" role="radiogroup" aria-labelledby="secAdjTitle">
              @foreach($feeAdjustments as $adjustment)
                @php $isCharge = $adjustment->adjustment_type === 'increment'; @endphp
                <label class="bfa-adj" data-kind="{{ $isCharge ? 'charge' : 'relief' }}" data-search="{{ \Illuminate\Support\Str::lower($adjustment->fee_name) }}">
                  <input type="radio" name="adjustment" value="{{ $adjustment->id }}"
                         data-name="{{ $adjustment->fee_name }}"
                         data-type="{{ $adjustment->adjustment_type }}"
                         data-amount="{{ (float) $adjustment->amount }}">
                  <span class="bfa-kind {{ $isCharge ? 'charge' : 'relief' }}">
                    <i class="bx {{ $isCharge ? 'bx-trending-up' : 'bx-trending-down' }}" aria-hidden="true"></i>{{ $isCharge ? 'Charge' : 'Relief' }}
                  </span>
                  <span class="bfa-adj-name">{{ $adjustment->fee_name }}</span>
                  <span class="bfa-adj-amt num"><small>UGX</small>{{ $isCharge ? '+' : '−' }}{{ number_format((float) $adjustment->amount) }}</span>
                  <span class="bfa-tick" aria-hidden="true"><i class="bx bx-check"></i></span>
                </label>
              @endforeach
            </div>
            <p class="bfa-muted" id="adjNone" hidden>No adjustment matches that search.</p>
          </section>

          {{-- 2. Classes --}}
          <section class="bfa-sec" id="secClasses" aria-labelledby="secClassTitle">
            <div class="bfa-sec-head">
              <span class="bfa-step" aria-hidden="true"><span>2</span></span>
              <div>
                <h2 id="secClassTitle">Pick the classes</h2>
                <p>Students from every class you pick are listed below.</p>
              </div>
              <div class="bfa-tools">
                <button type="button" class="bfa-link" id="classAll">Select all</button>
                <button type="button" class="bfa-link" id="classNone" disabled>Clear</button>
              </div>
            </div>
            @if($classes->isEmpty())
              <p class="bfa-muted">This school has no classes yet.</p>
            @else
              <div class="bfa-chips" role="group" aria-labelledby="secClassTitle">
                @foreach($classes as $class)
                  <button type="button" class="bfa-chip" data-class="{{ $class->id }}" aria-pressed="false">
                    <i class="bx bx-check" aria-hidden="true"></i>{{ $class->getNameLevelAttribute() }}
                  </button>
                @endforeach
              </div>
            @endif
          </section>

          {{-- 3. Students --}}
          <section class="bfa-sec" id="secStudents" aria-labelledby="secStuTitle">
            <div class="bfa-sec-head">
              <span class="bfa-step" aria-hidden="true"><span>3</span></span>
              <div>
                <h2 id="secStuTitle">Tick the students</h2>
                <p>New balances update as you change the adjustment.</p>
              </div>
            </div>

            <div class="bfa-tbar" id="stuToolbar" hidden>
              <label class="bfa-search">
                <i class="bx bx-search" aria-hidden="true"></i>
                <input type="search" class="bfa-input" id="stuSearch" placeholder="Search name or student code" aria-label="Search students" autocomplete="off">
              </label>
              <span class="bfa-selcount" id="stuCount" aria-live="polite"></span>
            </div>

            <div class="bfa-table-wrap">
              <table class="bfa-table">
                <thead id="stuHead" hidden>
                  <tr>
                    <th class="ck"><input type="checkbox" class="bfa-ck" id="stuAll" aria-label="Select all shown students"></th>
                    <th>Student</th>
                    <th class="hide-sm">Class</th>
                    <th class="r">Balance now</th>
                    <th class="r hide-sm">Change</th>
                    <th class="r">New balance</th>
                  </tr>
                </thead>
                <tbody id="stuBody"></tbody>
              </table>
              <div class="bfa-state" id="stuState">
                <i class="bx bx-group" aria-hidden="true"></i>
                <b>No classes picked yet</b>
                Pick one or more classes above to list their students.
              </div>
            </div>
          </section>
        </div>

        {{-- Receipt --}}
        <aside class="bfa-receipt" id="bfaReceipt" aria-labelledby="rcTitle">
          <div class="bfa-rc-head" id="rcHead">
            <p class="bfa-eyebrow" id="rcTitle">Summary</p>
            <p class="bfa-rc-name is-empty" id="rcName">No adjustment chosen</p>
            <span class="bfa-kind" id="rcKind" hidden></span>
          </div>
          <div class="bfa-rc-body">
            <dl class="bfa-lines">
              <div><dt>Per student</dt><dd class="num" id="rcPer">—</dd></div>
              <div><dt>Classes</dt><dd class="num" id="rcClasses">0</dd></div>
              <div><dt>Students</dt><dd class="num" id="rcStudents">0</dd></div>
            </dl>

            <div class="bfa-net" id="rcNet">
              <p>Net change to balances</p>
              <strong class="num" id="rcNetFig"><small>UGX</small>0</strong>
              <p id="rcNetSub">Choose an adjustment and students.</p>
            </div>

            <ul class="bfa-checks" aria-label="Before you apply">
              <li id="ckAdj"><i class="bx bx-check" aria-hidden="true"></i> Adjustment chosen</li>
              <li id="ckCls"><i class="bx bx-check" aria-hidden="true"></i> At least one class</li>
              <li id="ckStu"><i class="bx bx-check" aria-hidden="true"></i> At least one student ticked</li>
            </ul>

            <form id="finalSubmitForm" action="{{ route('bulk-fee-adjustments.process') }}" method="POST" class="bfa-field" style="gap:.85rem">
              @csrf
              <input type="hidden" name="transaction_type" id="finalAdjustmentId">
              <input type="hidden" name="student_ids" id="finalStudentIds">
              <div class="bfa-field">
                <label for="finalPaymentDate">Posting date</label>
                <input type="date" class="bfa-input" name="payment_date" id="finalPaymentDate" value="{{ $defaultPostDate }}" required>
                <p class="bfa-hint">The date the entry shows on each statement.{{ $postDateHint ? ' ' . $postDateHint : '' }}</p>
              </div>
              <button type="submit" class="sp-button sp-go bfa-apply" id="finalSubmitBtn" disabled>
                <i class="bx bx-check-double" aria-hidden="true"></i>
                <span id="finalSubmitLabel">Apply adjustment</span>
              </button>
              <p class="bfa-fine"><i class="bx bx-info-circle" aria-hidden="true"></i>You'll confirm before anything is written. Entries can't be undone automatically.</p>
            </form>
          </div>
        </aside>
      </div>

      <div class="bfa-dock" id="bfaDock" aria-hidden="true">
        <div><small id="dockLabel">0 students</small><b class="num" id="dockFig">UGX 0</b></div>
        <button type="button" class="sp-button sp-go" id="dockGo" tabindex="-1">Review</button>
      </div>

      {{-- Confirm --}}
      <div class="modal fade sp-dialog" id="bfaConfirm" tabindex="-1" aria-labelledby="bfaConfirmTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <div>
                <h5 class="modal-title" id="bfaConfirmTitle">Apply adjustment?</h5>
                <p id="bfaConfirmSub"></p>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="bfa-confirm-net" id="bfaConfirmNet"><span>Net change</span><b class="num" id="bfaConfirmFig"></b></div>
              <dl class="bfa-lines">
                <div><dt>Per student</dt><dd class="num" id="bfaConfirmPer"></dd></div>
                <div><dt>Students</dt><dd class="num" id="bfaConfirmCount"></dd></div>
                <div><dt>Posting date</dt><dd id="bfaConfirmDate"></dd></div>
              </dl>
              <p class="bfa-fine" style="margin-top:1rem"><i class="bx bx-error" aria-hidden="true"></i>This writes an entry to every ticked student's statement. Reversing it means a separate adjustment.</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Go back</button>
              <button type="button" class="sp-button sp-go" id="bfaConfirmGo"><i class="bx bx-check-double" aria-hidden="true"></i> <span>Apply now</span></button>
            </div>
          </div>
        </div>
      </div>
    @endif
  </div>

  {{-- ============ Mode 2: custom amounts from a spreadsheet ============ --}}
  <div id="bfaSheet" data-panel="sheet" hidden>
    <form method="POST" action="{{ route('bulk-fee-adjustments.custom.upload') }}" enctype="multipart/form-data" class="bfa-sheet" id="customAdjustmentsForm">
      @csrf
      <div class="bfa-sheet-steps">
        <div class="bfa-sheet-step">
          <header>
            <span class="bfa-step" aria-hidden="true">1</span>
            <div><h2>Set it up</h2><p>One class per sheet, each student with their own amount.</p></div>
          </header>
          <div class="bfa-field">
            <label for="customClassId">Class</label>
            <select name="class_id" id="customClassId" class="bfa-input" required>
              <option value="">Choose a class</option>
              @foreach ($classes as $class)
                <option value="{{ $class->id }}">{{ $class->getNameLevelAttribute() }}</option>
              @endforeach
            </select>
          </div>
          <div class="bfa-field">
            <label for="customPaymentDate">Posting date</label>
            <input type="date" id="customPaymentDate" name="payment_date" class="bfa-input" value="{{ $defaultPostDate }}" required>
            @if ($postDateHint)<p class="bfa-hint">{{ $postDateHint }}</p>@endif
          </div>
          <div class="bfa-field">
            <span class="bfa-label" id="dirLabel">Direction</span>
            <div class="bfa-dir" role="radiogroup" aria-labelledby="dirLabel">
              <label class="charge">
                <input type="radio" name="adjustment_type" value="increment" checked>
                <b><i class="bx bx-trending-up" aria-hidden="true"></i> Charge</b>
                <span>Adds to balances</span>
              </label>
              <label class="relief">
                <input type="radio" name="adjustment_type" value="decrement">
                <b><i class="bx bx-trending-down" aria-hidden="true"></i> Relief</b>
                <span>Reduces balances</span>
              </label>
            </div>
          </div>
        </div>

        <div class="bfa-sheet-step">
          <header>
            <span class="bfa-step" aria-hidden="true">2</span>
            <div><h2>Get the template</h2><p>It comes pre-filled with the class's students.</p></div>
          </header>
          <div class="bfa-cols" aria-label="Template columns">
            <div><span>student_code</span><span>surname</span><span>first_name</span><span class="hot">adjustment_amount</span></div>
            <div><span>S-0142</span><span>Namata</span><span>Grace</span><span class="hot">25000</span></div>
            <div><span>S-0157</span><span>Okello</span><span>Brian</span><span class="hot">40000</span></div>
          </div>
          <p class="bfa-hint">Fill in only <b>adjustment_amount</b> with positive numbers. The direction you pick decides the sign. Leave a row blank to skip it.</p>
          <button type="button" id="downloadCustomTemplate" class="sp-button sp-quiet" disabled>
            <i class="bx bx-download" aria-hidden="true"></i> <span>Download template</span>
          </button>
        </div>

        <div class="bfa-sheet-step">
          <header>
            <span class="bfa-step" aria-hidden="true">3</span>
            <div><h2>Upload it</h2><p>Save it as CSV and drop it here.</p></div>
          </header>
          <label class="bfa-drop" id="sheetDrop">
            <input type="file" name="adjustment_file" id="customFile" accept=".csv,.txt" required>
            <i class="bx bx-cloud-upload" aria-hidden="true"></i>
            <b id="sheetDropName">Drop the CSV here</b>
            <span id="sheetDropMeta">or click to browse · .csv or .txt</span>
          </label>
        </div>
      </div>
      <div class="bfa-sheet-foot">
        <p><i class="bx bx-shield-quarter" aria-hidden="true"></i> Rows with unknown student codes or negative amounts are rejected.</p>
        <button class="sp-button sp-go" type="submit" id="sheetSubmit"><i class="bx bx-check-double" aria-hidden="true"></i> <span>Process spreadsheet</span></button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('page-script')
<script>
(function () {
  'use strict';

  const ROUTES = {
    students: @json(route('bulk-fee-adjustments.students')),
    template: @json(route('bulk-fee-adjustments.custom.template')),
  };
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const $ = (id) => document.getElementById(id);
  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
  const fmt = (n) => Math.abs(Number(n) || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
  const store = {
    get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} },
  };

  /* ---------- dismissible notice ---------- */

  /* ---------- mode switch ---------- */
  const modeLinks = document.querySelectorAll('[data-mode]');
  const panels = document.querySelectorAll('[data-panel]');
  function setMode(mode, push) {
    modeLinks.forEach((a) => { if (a.dataset.mode === mode) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
    panels.forEach((p) => { p.hidden = p.dataset.panel !== mode; });
    store.set('bfaMode', mode);
    if (push) history.replaceState(null, '', mode === 'sheet' ? '#spreadsheet' : '#adjustment');
  }
  modeLinks.forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); setMode(a.dataset.mode, true); }));
  const hash = location.hash.replace('#', '');
  setMode(hash === 'spreadsheet' ? 'sheet' : hash === 'adjustment' ? 'composer' : (store.get('bfaMode') === 'sheet' ? 'sheet' : 'composer'), false);

  /* ================= Composer ================= */
  const composer = $('secAdjustment') ? true : false;
  if (composer) {
    const state = { adj: null, classes: new Set(), students: [], selected: new Set(), query: '', loading: false, error: null, loaded: false };
    let fetchCtl = null, fetchTimer = null;

    /* adjustments */
    const adjInputs = document.querySelectorAll('input[name="adjustment"]');
    adjInputs.forEach((inp) => inp.addEventListener('change', () => {
      state.adj = { id: inp.value, name: inp.dataset.name, type: inp.dataset.type, amount: parseFloat(inp.dataset.amount) || 0 };
      renderRows(); sync();
    }));

    let kindFilter = 'all';
    const adjSearch = $('adjSearch');
    function filterAdjs() {
      const q = (adjSearch?.value || '').trim().toLowerCase();
      let shown = 0;
      document.querySelectorAll('.bfa-adj').forEach((card) => {
        const ok = (kindFilter === 'all' || card.dataset.kind === kindFilter) && (!q || card.dataset.search.includes(q));
        card.hidden = !ok; if (ok) shown++;
      });
      $('adjNone').hidden = shown > 0;
    }
    document.querySelectorAll('[data-kind-filter]').forEach((b) => b.addEventListener('click', () => {
      kindFilter = b.dataset.kindFilter;
      document.querySelectorAll('[data-kind-filter]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      filterAdjs();
    }));
    adjSearch?.addEventListener('input', filterAdjs);

    /* classes */
    const chips = document.querySelectorAll('.bfa-chip');
    function classesChanged() {
      chips.forEach((c) => c.setAttribute('aria-pressed', String(state.classes.has(c.dataset.class))));
      $('classNone').disabled = state.classes.size === 0;
      $('classAll').disabled = state.classes.size === chips.length;
      clearTimeout(fetchTimer);
      fetchTimer = setTimeout(loadStudents, 300);
      sync();
    }
    chips.forEach((c) => c.addEventListener('click', () => {
      const id = c.dataset.class;
      state.classes.has(id) ? state.classes.delete(id) : state.classes.add(id);
      classesChanged();
    }));
    $('classAll')?.addEventListener('click', () => { chips.forEach((c) => state.classes.add(c.dataset.class)); classesChanged(); });
    $('classNone')?.addEventListener('click', () => { state.classes.clear(); classesChanged(); });

    /* students */
    const body = $('stuBody'), head = $('stuHead'), stateBox = $('stuState'), toolbar = $('stuToolbar');

    function showState(icon, title, text, isError) {
      stateBox.replaceChildren();
      stateBox.className = 'bfa-state' + (isError ? ' is-error' : '');
      stateBox.append(Object.assign(el('i', 'bx ' + icon), { ariaHidden: 'true' }), el('b', null, title), document.createTextNode(text));
      if (isError) {
        const retry = el('button', 'bfa-link', 'Try again');
        retry.type = 'button'; retry.style.marginLeft = '.35rem';
        retry.addEventListener('click', loadStudents);
        stateBox.append(retry);
      }
      stateBox.hidden = false;
    }

    async function loadStudents() {
      if (fetchCtl) fetchCtl.abort();
      if (state.classes.size === 0) {
        state.students = []; state.selected.clear(); state.loaded = false;
        renderRows(); sync(); return;
      }
      fetchCtl = new AbortController();
      state.loading = true; state.error = null; renderRows();
      const params = new URLSearchParams();
      state.classes.forEach((id) => params.append('classes[]', id));
      if (state.adj) params.append('adjustment_id', state.adj.id);
      try {
        const res = await fetch(ROUTES.students + '?' + params.toString(), {
          signal: fetchCtl.signal, credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.error) throw new Error(data.error || ('The server answered ' + res.status + '.'));
        state.students = (data.students || []).map((s) => ({ ...s, id: String(s.id), current_balance: Number(s.current_balance) || 0 }))
          .sort((a, b) => (a.class_name || '').localeCompare(b.class_name || '') || (a.full_name || '').localeCompare(b.full_name || ''));
        const ids = new Set(state.students.map((s) => s.id));
        state.selected.forEach((id) => { if (!ids.has(id)) state.selected.delete(id); });
        state.loaded = true;
      } catch (err) {
        if (err.name === 'AbortError') return;
        state.error = err.message || 'Could not load students.';
        state.students = [];
      }
      state.loading = false;
      renderRows(); sync();
    }

    function visibleStudents() {
      const q = state.query;
      if (!q) return state.students;
      return state.students.filter((s) => (s.full_name || '').toLowerCase().includes(q) || (s.student_code || '').toLowerCase().includes(q));
    }

    function signed() { return state.adj ? (state.adj.type === 'increment' ? 1 : -1) * state.adj.amount : 0; }

    function money(n, withSign) {
      const s = (withSign && n > 0 ? '+' : n < 0 ? '−' : '') + fmt(n);
      return s;
    }

    function renderRows() {
      body.replaceChildren();
      if (state.loading) {
        head.hidden = false; toolbar.hidden = true; stateBox.hidden = true;
        for (let i = 0; i < 6; i++) {
          const tr = el('tr', 'bfa-skel');
          [18, 160, 70, 70, 60, 80].forEach((w, j) => { const td = el('td', j > 2 ? 'r' : (j === 2 ? 'hide-sm' : '')); const s = el('span'); s.style.width = w + 'px'; if (j > 2) s.style.marginLeft = 'auto'; td.append(s); tr.append(td); });
          body.append(tr);
        }
        return;
      }
      if (state.error) { head.hidden = true; toolbar.hidden = true; showState('bx-error-circle', 'Could not load students', state.error, true); return; }
      if (state.classes.size === 0) { head.hidden = true; toolbar.hidden = true; showState('bx-group', 'No classes picked yet', 'Pick one or more classes above to list their students.'); return; }
      if (state.loaded && state.students.length === 0) { head.hidden = true; toolbar.hidden = true; showState('bx-user-x', 'No students in these classes', 'Try a different class.'); return; }

      toolbar.hidden = false; head.hidden = false;
      const rows = visibleStudents();
      if (rows.length === 0) { showState('bx-search-alt', 'Nobody matches', 'No student name or code matches “' + state.query + '”.'); }
      else stateBox.hidden = true;

      const delta = signed();
      const frag = document.createDocumentFragment();
      rows.forEach((s) => {
        const on = state.selected.has(s.id);
        const tr = el('tr', on ? 'is-on' : '');
        tr.dataset.id = s.id;

        const tdC = el('td', 'ck');
        const cb = el('input', 'bfa-ck'); cb.type = 'checkbox'; cb.checked = on; cb.setAttribute('aria-label', 'Select ' + (s.full_name || 'student'));
        tdC.append(cb);

        const tdW = el('td', 'bfa-who');
        tdW.append(el('b', null, s.full_name || '—'), el('span', null, s.student_code || ''));

        const tdK = el('td', 'hide-sm', s.class_name || '');
        const tdN = el('td', 'r num' + (s.current_balance < 0 ? ' bfa-neg' : ''), money(s.current_balance));
        const tdD = el('td', 'r num hide-sm ' + (delta > 0 ? 'bfa-up' : delta < 0 ? 'bfa-down' : ''), state.adj ? money(delta, true) : '—');
        const next = s.current_balance + delta;
        const tdX = el('td', 'r num bfa-new' + (next < 0 ? ' bfa-neg' : ''), money(next));
        tr.append(tdC, tdW, tdK, tdN, tdD, tdX);
        frag.append(tr);
      });
      body.append(frag);
      syncMaster();
    }

    function toggle(id, on) {
      on ? state.selected.add(id) : state.selected.delete(id);
      const tr = body.querySelector('tr[data-id="' + CSS.escape(id) + '"]');
      if (tr) { tr.classList.toggle('is-on', on); const cb = tr.querySelector('input'); if (cb) cb.checked = on; }
    }
    body.addEventListener('click', (e) => {
      const tr = e.target.closest('tr[data-id]'); if (!tr) return;
      const id = tr.dataset.id;
      const on = e.target.matches('input') ? e.target.checked : !state.selected.has(id);
      toggle(id, on); syncMaster(); sync();
    });
    $('stuAll').addEventListener('change', (e) => {
      visibleStudents().forEach((s) => toggle(s.id, e.target.checked));
      syncMaster(); sync();
    });
    function syncMaster() {
      const vis = visibleStudents();
      const n = vis.filter((s) => state.selected.has(s.id)).length;
      const m = $('stuAll');
      m.checked = vis.length > 0 && n === vis.length;
      m.indeterminate = n > 0 && n < vis.length;
      const c = $('stuCount'); c.replaceChildren();
      c.append(el('b', null, String(state.selected.size)), document.createTextNode(' of ' + state.students.length + ' ticked'));
    }
    let qTimer = null;
    $('stuSearch').addEventListener('input', (e) => {
      clearTimeout(qTimer);
      qTimer = setTimeout(() => { state.query = e.target.value.trim().toLowerCase(); renderRows(); }, 120);
    });

    /* receipt */
    const submitBtn = $('finalSubmitBtn');
    function plural(n, w) { return n + ' ' + w + (n === 1 ? '' : 's'); }
    function sync() {
      const a = state.adj, kind = a ? (a.type === 'increment' ? 'charge' : 'relief') : '';
      const count = state.selected.size, delta = signed(), net = delta * count;

      $('rcHead').className = 'bfa-rc-head ' + kind;
      const name = $('rcName'); name.textContent = a ? a.name : 'No adjustment chosen'; name.classList.toggle('is-empty', !a);
      const k = $('rcKind'); k.hidden = !a;
      if (a) {
        k.className = 'bfa-kind ' + kind; k.replaceChildren();
        const ic = el('i', 'bx ' + (kind === 'charge' ? 'bx-trending-up' : 'bx-trending-down')); ic.setAttribute('aria-hidden', 'true');
        k.append(ic, document.createTextNode(kind === 'charge' ? 'Charge' : 'Relief'));
      }
      $('rcPer').textContent = a ? 'UGX ' + money(delta, true) : '—';
      $('rcClasses').textContent = String(state.classes.size);
      $('rcStudents').textContent = String(count);

      $('rcNet').className = 'bfa-net ' + (a && count ? kind : '');
      const fig = $('rcNetFig'); fig.replaceChildren(el('small', null, 'UGX'), document.createTextNode(money(net, true)));
      $('rcNetSub').textContent = !a ? 'Choose an adjustment and students.'
        : !count ? 'Tick students to see the total.'
        : (kind === 'charge' ? 'Added to what ' : 'Taken off what ') + plural(count, 'student') + ' owe' + (count === 1 ? 's' : '') + '.';

      $('ckAdj').classList.toggle('is-done', !!a);
      $('ckCls').classList.toggle('is-done', state.classes.size > 0);
      $('ckStu').classList.toggle('is-done', count > 0);
      $('secAdjustment').classList.toggle('is-done', !!a);
      $('secClasses').classList.toggle('is-done', state.classes.size > 0);
      $('secStudents').classList.toggle('is-done', count > 0);
      document.querySelectorAll('.bfa-sec.is-done .bfa-step').forEach((s) => { s.replaceChildren(Object.assign(el('i', 'bx bx-check'), {})); });
      document.querySelectorAll('.bfa-sec:not(.is-done) .bfa-step').forEach((s) => { const n = { secAdjustment: '1', secClasses: '2', secStudents: '3' }[s.closest('.bfa-sec').id]; s.replaceChildren(el('span', null, n)); });

      const ready = !!a && count > 0;
      submitBtn.disabled = !ready;
      $('finalSubmitLabel').textContent = ready ? 'Apply to ' + plural(count, 'student') : 'Apply adjustment';

      $('dockLabel').textContent = a ? plural(count, 'student') + ' · ' + a.name : plural(count, 'student');
      $('dockFig').textContent = 'UGX ' + money(net, true);
      dockWanted = count > 0;
      placeDock();
    }

    /* mobile dock */
    const dock = $('bfaDock');
    let dockWanted = false, receiptInView = false;
    function placeDock() { dock.classList.toggle('is-up', dockWanted && !receiptInView); }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver((ents) => { receiptInView = ents[0].isIntersecting; placeDock(); }, { threshold: 0.15 }).observe($('bfaReceipt'));
    }
    $('dockGo').addEventListener('click', () => $('bfaReceipt').scrollIntoView({ behavior: 'smooth', block: 'start' }));

    /* confirm + submit */
    const confirmEl = $('bfaConfirm');
    const confirmModal = confirmEl && window.bootstrap ? bootstrap.Modal.getOrCreateInstance(confirmEl) : null;
    let submitting = false;
    $('finalSubmitForm').addEventListener('submit', (e) => {
      e.preventDefault();
      if (submitting || !state.adj || state.selected.size === 0) return;
      const date = $('finalPaymentDate');
      if (!date.value) { date.reportValidity(); return; }
      const count = state.selected.size, delta = signed(), kind = state.adj.type === 'increment' ? 'charge' : 'relief';
      $('finalAdjustmentId').value = state.adj.id;
      $('finalStudentIds').value = JSON.stringify(Array.from(state.selected, (id) => parseInt(id, 10)));

      if (!confirmModal) {
        window.spConfirm({
          level: 'strong', title: 'Apply ' + state.adj.name + '?', confirmText: 'Apply adjustment',
          summary: [['Students', count], ['Per student', 'UGX ' + money(delta, true)], ['Total', 'UGX ' + money(delta * count, true)]]
        }).then((ok) => { if (ok) go(); });
        return;
      }
      $('bfaConfirmTitle').textContent = 'Apply ' + state.adj.name + ' to ' + plural(count, 'student') + '?';
      $('bfaConfirmSub').textContent = kind === 'charge' ? 'A charge, added to each balance.' : 'A relief, taken off each balance.';
      $('bfaConfirmNet').className = 'bfa-confirm-net ' + kind;
      $('bfaConfirmFig').textContent = 'UGX ' + money(delta * count, true);
      $('bfaConfirmPer').textContent = 'UGX ' + money(delta, true);
      $('bfaConfirmCount').textContent = String(count);
      $('bfaConfirmDate').textContent = new Date(date.value + 'T00:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
      confirmModal.show();
    });
    function go() {
      submitting = true;
      [submitBtn, $('bfaConfirmGo')].forEach((b) => {
        if (!b) return; b.disabled = true; b.replaceChildren(el('span', 'bfa-spin'), el('span', null, 'Applying…'));
      });
      $('finalSubmitForm').submit();
    }
    $('bfaConfirmGo')?.addEventListener('click', go);

    sync();
  }

  /* ================= Spreadsheet ================= */
  const sheetForm = $('customAdjustmentsForm');
  if (sheetForm) {
    const cls = $('customClassId'), date = $('customPaymentDate'), tpl = $('downloadCustomTemplate');
    const file = $('customFile'), drop = $('sheetDrop');
    const KEY = 'customBulkAdjustmentFormState';
    const dir = () => sheetForm.querySelector('input[name="adjustment_type"]:checked')?.value || 'increment';

    function save() { store.set(KEY, JSON.stringify({ class_id: cls.value, payment_date: date.value, adjustment_type: dir() })); }
    function refreshTpl() { tpl.disabled = !cls.value; }
    try {
      const s = JSON.parse(store.get(KEY) || 'null');
      if (s) {
        if (s.class_id && cls.querySelector('option[value="' + CSS.escape(String(s.class_id)) + '"]')) cls.value = String(s.class_id);
        if (s.payment_date) date.value = s.payment_date;
        const r = sheetForm.querySelector('input[name="adjustment_type"][value="' + (s.adjustment_type === 'decrement' ? 'decrement' : 'increment') + '"]');
        if (r) r.checked = true;
      }
    } catch (e) {}
    refreshTpl();
    cls.addEventListener('change', () => { refreshTpl(); save(); });
    date.addEventListener('change', save);
    sheetForm.querySelectorAll('input[name="adjustment_type"]').forEach((r) => r.addEventListener('change', save));

    tpl.addEventListener('click', async () => {
      if (!cls.value) return;
      const label = tpl.querySelector('span'), old = label.textContent;
      tpl.disabled = true; label.textContent = 'Preparing…';
      try {
        const res = await fetch(ROUTES.template + '?class_id=' + encodeURIComponent(cls.value), { credentials: 'same-origin' });
        if (!res.ok) throw new Error('The server answered ' + res.status + '.');
        const blob = await res.blob();
        let name = 'custom_bulk_adjustments.csv';
        const m = /filename\s*=\s*([^;]+)/i.exec(res.headers.get('content-disposition') || '');
        if (m) name = m[1].trim().replace(/^"|"$/g, '');
        const url = URL.createObjectURL(blob);
        const a = el('a'); a.href = url; a.download = name; document.body.append(a); a.click(); a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        label.textContent = 'Downloaded';
        setTimeout(() => { label.textContent = old; }, 1600);
      } catch (err) {
        label.textContent = 'Download failed, try again';
        setTimeout(() => { label.textContent = old; }, 2400);
      } finally {
        refreshTpl();
      }
    });

    function showFile() {
      const f = file.files && file.files[0];
      drop.classList.toggle('has-file', !!f);
      $('sheetDropName').textContent = f ? f.name : 'Drop the CSV here';
      $('sheetDropMeta').textContent = f ? (f.size < 1024 ? f.size + ' bytes' : (f.size / 1024).toFixed(1) + ' KB') + ' · click to replace' : 'or click to browse · .csv or .txt';
      drop.querySelector('i').className = 'bx ' + (f ? 'bx-check-circle' : 'bx-cloud-upload');
    }
    file.addEventListener('change', showFile);
    ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, () => drop.classList.add('is-over')));
    ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, () => drop.classList.remove('is-over')));

    sheetForm.addEventListener('submit', () => {
      const b = $('sheetSubmit'); b.disabled = true;
      b.replaceChildren(el('span', 'bfa-spin'), el('span', null, 'Processing…'));
    });
  }
})();
</script>
@endsection
