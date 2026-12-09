@extends('layouts/contentNavbarLayout')

@section('title', 'Chart of Accounts - Accounting')

@php
  $typeMeta = [
    'asset' => ['icon' => 'bx-wallet', 'hint' => 'What the school owns or is owed', 'range' => '1000–1999'],
    'liability' => ['icon' => 'bx-receipt', 'hint' => 'What the school owes', 'range' => '2000–2999'],
    'equity' => ['icon' => 'bx-building-house', 'hint' => 'The school\'s net worth', 'range' => '3000–3999'],
    'income' => ['icon' => 'bx-trending-up', 'hint' => 'Fees and other money earned', 'range' => '4000–4999'],
    'expense' => ['icon' => 'bx-trending-down', 'hint' => 'Costs of running the school', 'range' => '5000–5999'],
  ];
  $normalLabel = ['debit' => 'Debit', 'credit' => 'Credit'];
  $isEmpty = !$notReady && $stats['total'] === 0;
  $highlight = (int) request('highlight');
  $hasFilters = !$notReady && ($filters['search'] || $filters['type'] || $filters['show_inactive']);
  $shownCount = collect($groups)->sum('total');
  $accountsJson = $notReady ? [] : $all->map(fn($a) => [
    'id' => $a->id, 'code' => $a->code, 'name' => $a->name, 'type' => $a->type,
    'parent_id' => $a->parent_id, 'is_system' => $a->is_system, 'is_active' => $a->is_active,
  ])->values();
  $typeUrl = fn($t) => request()->fullUrlWithQuery(['type' => $filters['type'] === $t ? null : $t, 'highlight' => null]);
@endphp

@section('content')
<style>
  .coa, .coa-dialog {
    --coa-primary: #0d9488;
    --coa-primary-hover: #0f766e;
    --coa-primary-soft: rgba(13, 148, 136, .09);
    --coa-surface: #ffffff;
    --coa-surface-2: #f8f9fa;
    --coa-hover: #f6f8f9;
    --coa-border: #e9ecef;
    --coa-border-strong: #dee2e6;
    --coa-text: #1f2933;
    --coa-text-2: #4b5563;
    --coa-text-3: #8a94a0;
    --coa-danger: #dc2626; --coa-danger-soft: rgba(220, 38, 38, .08);
    --coa-success: #047857; --coa-success-soft: rgba(16, 185, 129, .1);
    --coa-warning: #b45309; --coa-warning-soft: rgba(245, 158, 11, .12);
    --coa-t-asset: #0d9488;
    --coa-t-liability: #d97706;
    --coa-t-equity: var(--brand-500);
    --coa-t-income: #0284c7;
    --coa-t-expense: #db2777;
    --coa-guide: #dfe3e8;
    --coa-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 4px 16px rgba(15, 23, 42, .04);
    --coa-ease: cubic-bezier(.23, 1, .32, 1);
    color: var(--coa-text);
    font-variant-numeric: tabular-nums;
  }

  /* header */
  .coa-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
  .coa-eyebrow { font-size: .72rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--coa-primary); margin-bottom: .3rem; display: flex; align-items: center; gap: .35rem; }
  .coa-title { font-size: 1.6rem; font-weight: 700; letter-spacing: -.02em; margin: 0; color: var(--coa-text); }
  .coa-sub { color: var(--coa-text-2); margin: .3rem 0 0; font-size: .92rem; max-width: 62ch; }
  .coa-head-actions { display: flex; gap: .5rem; flex-wrap: wrap; }

  .coa-btn { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; height: 38px; padding: 0 .95rem; border-radius: 10px; font-size: .875rem; font-weight: 600; border: 1px solid var(--coa-border-strong); background: var(--coa-surface); color: var(--coa-text); text-decoration: none; transition: transform 160ms ease-out, background-color 150ms ease, border-color 150ms ease, color 150ms ease; cursor: pointer; white-space: nowrap; }
  .coa-btn:hover { border-color: var(--coa-primary); color: var(--coa-primary); }
  .coa-btn:active { transform: scale(.97); }
  .coa-btn i { font-size: 1.1rem; }
  .coa-btn-primary { background: var(--coa-primary); border-color: var(--coa-primary); color: #fff; }
  .coa-btn-primary:hover { background: var(--coa-primary-hover); border-color: var(--coa-primary-hover); color: #fff; }
  .coa-btn-danger { background: var(--coa-danger); border-color: var(--coa-danger); color: #fff; }
  .coa-btn-danger:hover { filter: brightness(1.08); border-color: var(--coa-danger); color: #fff; }

  .coa-card { background: var(--coa-surface); border: 1px solid var(--coa-border); border-radius: 14px; box-shadow: var(--coa-shadow); }

  /* flash */
  .coa-flash { display: flex; gap: .7rem; align-items: flex-start; padding: .75rem 1rem; border-radius: 12px; font-size: .87rem; margin-bottom: 1rem; color: var(--coa-text-2); }
  .coa-flash i { font-size: 1.2rem; flex: none; margin-top: .02rem; }
  .coa-flash.is-success { background: var(--coa-success-soft); } .coa-flash.is-success i { color: var(--coa-success); }
  .coa-flash.is-error { background: var(--coa-danger-soft); } .coa-flash.is-error i { color: var(--coa-danger); }
  .coa-flash.is-info { background: var(--coa-primary-soft); } .coa-flash.is-info i { color: var(--coa-primary); }
  .coa-flash ul { margin: .2rem 0 0; padding-left: 1.1rem; }

  /* type tiles */
  .coa-types { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
  .coa-type { --c: var(--coa-primary); display: block; padding: .9rem 1rem; text-decoration: none; color: inherit; position: relative; overflow: hidden; transition: border-color 150ms ease, transform 160ms ease-out, background-color 150ms ease; }
  .coa-type::before { content: ""; position: absolute; inset: 0 auto 0 0; width: 3px; background: var(--c); opacity: .9; }
  .coa-type:hover { border-color: var(--c); color: inherit; }
  .coa-type:active { transform: scale(.98); }
  .coa-type.is-active { border-color: var(--c); box-shadow: inset 0 0 0 1px var(--c), var(--coa-shadow); }
  .coa-type-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .15rem .5rem; }
  .coa-type-name { font-size: .8rem; font-weight: 600; color: var(--coa-text-2); display: flex; align-items: center; gap: .4rem; }
  .coa-type-name i { color: var(--c); font-size: 1.05rem; }
  .coa-type-range { font-size: .7rem; color: var(--coa-text-3); white-space: nowrap; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
  .coa-type-count { font-size: 1.5rem; font-weight: 700; letter-spacing: -.02em; margin-top: .35rem; line-height: 1.1; color: var(--coa-text); }
  .coa-type-count small { font-size: .78rem; font-weight: 500; color: var(--coa-text-3); margin-left: .2rem; letter-spacing: 0; }

  /* toolbar */
  .coa-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: .65rem; padding: .75rem; margin-bottom: 1rem; }
  .coa-search { position: relative; flex: 1 1 260px; }
  .coa-search i { position: absolute; left: .7rem; top: 50%; transform: translateY(-50%); color: var(--coa-text-3); font-size: 1.05rem; pointer-events: none; }
  :is(.coa, .coa-dialog) .coa-input { width: 100%; height: 38px; border-radius: 9px; border: 1px solid var(--coa-border-strong); background: var(--coa-surface); color: var(--coa-text); padding: 0 .7rem; font-size: .875rem; transition: border-color 150ms ease, box-shadow 150ms ease; }
  :is(.coa, .coa-dialog) .coa-input:focus { outline: none; border-color: var(--coa-primary); box-shadow: 0 0 0 3px var(--coa-primary-soft); }
  :is(.coa, .coa-dialog) .coa-input:disabled { opacity: .55; cursor: not-allowed; }
  .coa textarea.coa-input { height: auto; min-height: 72px; padding: .55rem .7rem; resize: vertical; }
  .coa-search .coa-input { padding-left: 2.15rem; }
  .coa-toggle { display: inline-flex; align-items: center; gap: .5rem; font-size: .85rem; color: var(--coa-text-2); cursor: pointer; user-select: none; margin: 0; }
  .coa-toggle input { position: absolute; opacity: 0; pointer-events: none; }
  .coa-switch { width: 32px; height: 18px; border-radius: 99px; background: var(--coa-border-strong); position: relative; transition: background-color 150ms ease; flex: none; }
  .coa-switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.2); transition: transform 180ms var(--coa-ease); }
  .coa-toggle input:checked + .coa-switch { background: var(--coa-primary); }
  .coa-toggle input:checked + .coa-switch::after { transform: translateX(14px); }
  .coa-toggle input:focus-visible + .coa-switch { box-shadow: 0 0 0 3px var(--coa-primary-soft); }
  .coa-link { color: var(--coa-text-2); font-size: .85rem; text-decoration: none; }
  .coa-link:hover { color: var(--coa-primary); }
  .coa-toolbar-meta { font-size: .82rem; color: var(--coa-text-3); margin-left: auto; }

  /* groups */
  .coa-group { --c: var(--coa-primary); margin-bottom: 1rem; overflow: hidden; }
  .coa-group-head { display: flex; align-items: center; gap: .85rem; padding: .9rem 1.2rem; border-bottom: 1px solid var(--coa-border); }
  .coa-group-icon { width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; background: color-mix(in srgb, var(--c) 12%, transparent); color: var(--c); font-size: 1.2rem; flex: none; }
  .coa-group-title { font-size: 1rem; font-weight: 700; margin: 0; color: var(--coa-text); }
  .coa-group-hint { font-size: .8rem; color: var(--coa-text-3); }
  .coa-group-side { margin-left: auto; text-align: right; font-size: .78rem; color: var(--coa-text-3); line-height: 1.35; }
  .coa-group-side strong { color: var(--coa-text-2); font-weight: 600; }

  .coa-row { display: grid; grid-template-columns: 76px minmax(0, 1fr) 92px 96px auto; align-items: center; gap: .9rem; padding: .55rem 1.2rem; border-bottom: 1px solid var(--coa-border); transition: background-color 120ms ease; min-height: 52px; }
  .coa-row:last-child { border-bottom: 0; }
  .coa-row:hover { background: var(--coa-hover); }
  .coa-row.is-header .coa-name { font-weight: 700; }
  .coa-row.is-inactive .coa-code, .coa-row.is-inactive .coa-name-text, .coa-row.is-inactive .coa-desc { opacity: .5; }
  .coa-row.is-highlight { animation: coaFlash 2.4s var(--coa-ease) 1; }
  @keyframes coaFlash { 0%, 35% { background: var(--coa-primary-soft); } 100% { background: transparent; } }
  .coa-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .84rem; font-weight: 600; color: var(--coa-text-2); letter-spacing: .02em; }
  .coa-name-cell { display: flex; align-items: center; min-width: 0; }
  .coa-indent { flex: none; align-self: stretch; position: relative; }
  .coa-indent::before { content: ""; position: absolute; left: 7px; top: -.55rem; bottom: 50%; border-left: 1.5px solid var(--coa-guide); border-bottom: 1.5px solid var(--coa-guide); width: 10px; border-bottom-left-radius: 6px; }
  .coa-name-body { min-width: 0; }
  .coa-name { font-size: .9rem; font-weight: 600; color: var(--coa-text); display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; }
  .coa-name-text { overflow: hidden; text-overflow: ellipsis; }
  .coa-desc { font-size: .78rem; color: var(--coa-text-3); margin-top: .1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .coa-tag { display: inline-flex; align-items: center; gap: .25rem; font-size: .68rem; font-weight: 600; padding: .1rem .45rem; border-radius: 99px; background: var(--coa-surface-2); color: var(--coa-text-3); border: 1px solid var(--coa-border); letter-spacing: .01em; }
  .coa-tag.is-inactive { background: var(--coa-warning-soft); color: var(--coa-warning); border-color: transparent; }
  .coa-tag.is-contra { background: color-mix(in srgb, var(--c) 10%, transparent); color: var(--c); border-color: transparent; }
  .coa-balance { font-size: .78rem; color: var(--coa-text-2); display: flex; align-items: center; gap: .35rem; }
  .coa-balance::before { content: ""; width: 6px; height: 6px; border-radius: 2px; background: var(--coa-text-3); }
  .coa-balance.is-debit::before { background: var(--coa-t-asset); }
  .coa-balance.is-credit::before { background: var(--coa-t-equity); }
  .coa-origin { font-size: .76rem; color: var(--coa-text-3); }
  .coa-actions { display: flex; gap: .2rem; justify-content: flex-end; opacity: .55; transition: opacity 150ms ease; }
  .coa-row:hover .coa-actions, .coa-actions:focus-within { opacity: 1; }
  .coa-icon-btn { width: 32px; height: 32px; border-radius: 8px; border: 0; background: transparent; color: var(--coa-text-2); display: grid; place-items: center; font-size: 1.1rem; cursor: pointer; transition: background-color 150ms ease, color 150ms ease, transform 160ms ease-out; }
  .coa-icon-btn:hover { background: var(--coa-surface-2); color: var(--coa-primary); }
  .coa-icon-btn.is-danger:hover { color: var(--coa-danger); background: var(--coa-danger-soft); }
  .coa-icon-btn:active { transform: scale(.94); }
  .coa-icon-btn:focus-visible { outline: 2px solid var(--coa-primary); outline-offset: 1px; }
  .coa-icon-btn[disabled] { opacity: .3; cursor: not-allowed; }
  .coa-group-empty { padding: 1rem 1.2rem; font-size: .85rem; color: var(--coa-text-3); }
  .coa-colhead { display: grid; grid-template-columns: 76px minmax(0, 1fr) 92px 96px auto; gap: .9rem; padding: .45rem 1.2rem; font-size: .68rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--coa-text-3); background: var(--coa-surface-2); border-bottom: 1px solid var(--coa-border); }

  /* empty / not-ready */
  .coa-empty { padding: 2.5rem 1.5rem; display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: 2rem; align-items: center; }
  .coa-empty h2 { font-size: 1.3rem; font-weight: 700; letter-spacing: -.01em; margin: 0 0 .5rem; color: var(--coa-text); }
  .coa-empty p { color: var(--coa-text-2); font-size: .92rem; margin: 0 0 1.1rem; max-width: 52ch; }
  .coa-empty-actions { display: flex; gap: .5rem; flex-wrap: wrap; }
  .coa-preview { border: 1px dashed var(--coa-border-strong); border-radius: 12px; padding: .8rem 1rem; font-size: .82rem; }
  .coa-preview-row { display: flex; gap: .7rem; padding: .28rem 0; color: var(--coa-text-2); align-items: baseline; }
  .coa-preview-row code { font-size: .78rem; color: var(--coa-text-3); background: none; padding: 0; width: 38px; flex: none; }
  .coa-preview-row.is-child { padding-left: 1.2rem; color: var(--coa-text-3); }
  .coa-preview-row .dot { width: 7px; height: 7px; border-radius: 2px; flex: none; align-self: center; }

  /* dialog */
  .coa-dialog { border: 0; padding: 0; border-radius: 16px; width: min(560px, calc(100vw - 32px)); background: var(--coa-surface-solid, #fff); color: var(--coa-text); box-shadow: 0 24px 64px rgba(15, 23, 42, .22); opacity: 0; transform: scale(.97) translateY(6px); transition: opacity 200ms var(--coa-ease), transform 200ms var(--coa-ease), overlay 200ms allow-discrete, display 200ms allow-discrete; }
  .coa-dialog[open] { opacity: 1; transform: none; }
  @starting-style { .coa-dialog[open] { opacity: 0; transform: scale(.97) translateY(6px); } }
  .coa-dialog::backdrop { background: rgba(15, 23, 42, .45); backdrop-filter: blur(2px); }
  .coa-dialog-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.15rem 1.3rem .3rem; }
  .coa-dialog-title { font-size: 1.1rem; font-weight: 700; margin: 0; color: var(--coa-text); }
  .coa-dialog-sub { font-size: .84rem; color: var(--coa-text-3); margin: .2rem 0 0; }
  .coa-dialog-body { padding: .9rem 1.3rem 1.1rem; display: grid; grid-template-columns: 120px 1fr; gap: .85rem 1rem; }
  .coa-dialog-body .span-2 { grid-column: 1 / -1; }
  .coa-dialog-foot { display: flex; justify-content: flex-end; gap: .5rem; padding: .9rem 1.3rem; border-top: 1px solid var(--coa-border); background: var(--coa-surface-2); border-radius: 0 0 16px 16px; }
  .coa-field label { display: block; font-size: .74rem; font-weight: 600; color: var(--coa-text-2); margin-bottom: .3rem; }
  .coa-field .coa-help { font-size: .74rem; color: var(--coa-text-3); margin-top: .3rem; }
  .coa-field .coa-err { font-size: .76rem; color: var(--coa-danger); margin-top: .3rem; }
  .coa-field .coa-input.is-invalid { border-color: var(--coa-danger); }
  .coa-lock { font-size: .74rem; color: var(--coa-text-3); display: flex; gap: .35rem; align-items: center; margin-top: .3rem; }
  .coa-segment { display: inline-flex; border: 1px solid var(--coa-border-strong); border-radius: 9px; padding: 2px; gap: 2px; background: var(--coa-surface-2); }
  .coa-segment label { margin: 0; }
  .coa-segment input { position: absolute; opacity: 0; pointer-events: none; }
  .coa-segment span { display: inline-block; padding: .35rem .8rem; border-radius: 7px; font-size: .82rem; font-weight: 600; color: var(--coa-text-2); cursor: pointer; transition: background-color 150ms ease, color 150ms ease; }
  .coa-segment input:checked + span { background: var(--coa-surface-solid, #fff); color: var(--coa-text); box-shadow: 0 1px 2px rgba(15, 23, 42, .12); }
  .coa-segment input:focus-visible + span { outline: 2px solid var(--coa-primary); }

  @media (max-width: 1199.98px) {
    .coa-types { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .coa-types > * { grid-column: span 2; }
    .coa-types > :nth-last-child(-n+2) { grid-column: span 3; }
  }
  @media (max-width: 767.98px) {
    .coa-types { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .coa-types > *, .coa-types > :nth-last-child(-n+2) { grid-column: auto; }
    .coa-types > :last-child { grid-column: 1 / -1; }
    .coa-colhead { display: none; }
    .coa-row { grid-template-columns: 56px minmax(0, 1fr) auto; gap: .6rem; padding: .6rem .9rem; }
    .coa-row .coa-balance, .coa-row .coa-origin { display: none; }
    .coa-actions { opacity: 1; }
    .coa-group-head { padding: .8rem .9rem; }
    .coa-group-side { display: none; }
    .coa-empty { grid-template-columns: 1fr; padding: 1.5rem 1.1rem; }
    .coa-dialog-body { grid-template-columns: 1fr; }
    .coa-toolbar-meta { margin-left: 0; width: 100%; }
    .coa-head-actions, .coa-head-actions .coa-btn { width: 100%; }
    .coa-head-actions .coa-btn { flex: 1; }
  }
  @media (prefers-reduced-motion: reduce) {
    .coa *, .coa-dialog { transition: none !important; animation: none !important; }
  }

  /* dark */
  body[data-theme="dark"] .coa, body[data-theme="dark"] .coa-dialog {
    --coa-primary: #2dd4bf;
    --coa-primary-hover: #5eead4;
    --coa-primary-soft: rgba(45, 212, 191, .12);
    --coa-surface: rgba(17, 24, 39, .62);
    --coa-surface-solid: #111827;
    --coa-surface-2: rgba(255, 255, 255, .04);
    --coa-hover: rgba(255, 255, 255, .035);
    --coa-border: rgba(148, 163, 184, .16);
    --coa-border-strong: rgba(148, 163, 184, .26);
    --coa-text: #F1F5F9;
    --coa-text-2: #CBD5E1;
    --coa-text-3: #94A3B8;
    --coa-danger: #f87171; --coa-danger-soft: rgba(248, 113, 113, .12);
    --coa-success: #34d399; --coa-success-soft: rgba(52, 211, 153, .1);
    --coa-warning: #FBBF24; --coa-warning-soft: rgba(251, 191, 36, .1);
    --coa-t-asset: #2dd4bf;
    --coa-t-liability: #fbbf24;
    --coa-t-equity: var(--brand-400);
    --coa-t-income: #38bdf8;
    --coa-t-expense: #f472b6;
    --coa-guide: rgba(148, 163, 184, .28);
    --coa-shadow: 0 1px 2px rgba(0, 0, 0, .3), 0 8px 24px rgba(0, 0, 0, .25);
  }
  html body[data-theme="dark"] .coa .coa-card.coa-card { backdrop-filter: blur(14px); background: var(--coa-surface) !important; border-color: var(--coa-border) !important; }
  html body[data-theme="dark"] .coa .coa-input.coa-input, html body[data-theme="dark"] .coa-dialog .coa-input.coa-input { background: rgba(15, 23, 42, .55) !important; color: var(--coa-text) !important; border-color: var(--coa-border-strong) !important; color-scheme: dark; }
  html body[data-theme="dark"] .coa-dialog .coa-input.is-invalid { border-color: var(--coa-danger) !important; }
  html body[data-theme="dark"] .coa-dialog select.coa-input option, html body[data-theme="dark"] .coa select.coa-input option { background: #0f172a; color: #F1F5F9; }
  html body[data-theme="dark"] .coa .coa-btn.coa-btn, html body[data-theme="dark"] .coa-dialog .coa-btn.coa-btn { background: rgba(15, 23, 42, .55); color: var(--coa-text); border-color: var(--coa-border-strong); }
  html body[data-theme="dark"] .coa .coa-btn.coa-btn:hover, html body[data-theme="dark"] .coa-dialog .coa-btn.coa-btn:hover { border-color: var(--coa-primary); color: var(--coa-primary); }
  html body[data-theme="dark"] .coa .coa-btn.coa-btn-primary, html body[data-theme="dark"] .coa-dialog .coa-btn.coa-btn-primary,
  html body[data-theme="dark"] .coa .coa-btn.coa-btn-primary:hover, html body[data-theme="dark"] .coa-dialog .coa-btn.coa-btn-primary:hover { background: var(--coa-primary); border-color: var(--coa-primary); color: #0B1220; }
  html body[data-theme="dark"] .coa-dialog .coa-btn.coa-btn-danger { background: var(--coa-danger); border-color: var(--coa-danger); color: #0B1220; }
  html body[data-theme="dark"] .coa-dialog { box-shadow: 0 24px 64px rgba(0, 0, 0, .55); border: 1px solid var(--coa-border); }
  html body[data-theme="dark"] .coa-dialog::backdrop { background: rgba(2, 6, 23, .65); }
  html body[data-theme="dark"] .coa-dialog .coa-segment input:checked + span { background: rgba(148, 163, 184, .2); box-shadow: none; }

  /* Kit bridge: the page accent follows the app's indigo --tk-primary,
     dialogs included (they sit outside .sp-page). */
  body .coa, body .coa-dialog { --coa-primary: var(--brand); --coa-primary-hover: var(--brand-700); --coa-primary-soft: rgba(var(--brand-rgb), .08); }
  html body[data-theme="dark"] .coa, html body[data-theme="dark"] .coa-dialog { --coa-primary: var(--brand-300); --coa-primary-hover: var(--brand-200); --coa-primary-soft: rgba(var(--brand-400-rgb), .14); }
  .sp-page.coa-hub { max-width: none; }
</style>

<div class="coa sp-page coa-hub">
  <x-sp.page-header eyebrow="Accounting" title="Chart of accounts" lede="Every account the school's books will post to, grouped by what it records. Codes set the order: assets start at 1000, expenses at 5000.">
    @if (!$notReady && !$isEmpty && $canManage)
    <x-slot:actions>
        @if ($stats['missing_defaults'] > 0)
          <form method="POST" action="{{ route('accounting.chart-of-accounts.defaults') }}">
            @csrf
            <button type="submit" class="sp-button sp-quiet"><i class="bx bx-library"></i> Add {{ $stats['missing_defaults'] }} standard {{ Str::plural('account', $stats['missing_defaults']) }}</button>
          </form>
        @endif
        <button type="button" class="sp-button sp-go" data-coa-add><i class="bx bx-plus"></i> New account</button>
    </x-slot:actions>
    @endif
  </x-sp.page-header>

  @include('content.accounting._help', [
    'id' => 'chart-of-accounts',
    'title' => 'What is the chart of accounts?',
    'intro' => 'It’s the list of “buckets” the school sorts money into. Every journal line goes into one of these accounts, and the reports add them up. Each account has a <strong>code</strong> (a number) and a <strong>type</strong>. The first digit of the code tells you the type.',
    'terms' => [
      ['1000s · Assets', 'What the school <strong>owns or is owed</strong>: cash, bank, mobile money, Sacco savings, fees students still owe, furniture.'],
      ['2000s · Liabilities', 'What the school <strong>owes others</strong>: loans, unpaid supplier bills, fees students paid in advance.'],
      ['3000s · Equity', 'The school’s <strong>own fund</strong>: what’s left when you take liabilities away from assets. Opening balances sit here.'],
      ['4000s · Income', 'Money the school <strong>earns</strong>: tuition, other fees, donations. Bursaries and waivers reduce it.'],
      ['5000s · Expenses', 'Money the school <strong>spends</strong> to run: salaries, food, utilities, repairs, stationery.'],
    ],
    'steps' => [
      ['Groups and sub-accounts', ['An account can <strong>sit under</strong> another one, like folders. For example, each bank account can sit under one <em>Cash and bank</em> group.', 'Only accounts with no sub-accounts take journal lines. Group accounts just add up what’s beneath them.']],
      ['Adding an account', ['Click <strong>New account</strong>, give it a code in the right range for its type, and choose what it sits under.', 'Need a second bank? Add e.g. <em>1021 Stanbic account</em> under the bank group.']],
      ['Retiring an account', ['Make it <strong>inactive</strong> instead of deleting it. Its history stays, but nobody can post to it any more.', 'Tick <strong>Show inactive</strong> to see retired accounts again.']],
    ],
    'tip' => 'Not sure where to start? <strong>Add standard accounts</strong> installs a ready-made list that suits most schools. You can rename, add to or retire any of them later.',
  ])


  @if ($notReady)
    <div class="coa-card coa-empty">
      <div>
        <h2>The accounts table isn't set up yet</h2>
        <p>The chart of accounts needs its database table. Ask your system administrator to run the latest migrations, then reload this page.</p>
      </div>
    </div>
  @elseif ($isEmpty)
    <div class="coa-card coa-empty">
      <div>
        <h2>Set up your chart of accounts</h2>
        <p>Start from a standard chart built for schools: cash, bank, mobile money and Sacco accounts, student fees receivable and prepayments, fee income by type, bursaries, and the usual running costs. You can rename, add or switch off any account afterwards.</p>
        @if ($canManage)
          <div class="coa-empty-actions">
            <form method="POST" action="{{ route('accounting.chart-of-accounts.defaults') }}">
              @csrf
              <button type="submit" class="sp-button sp-go"><i class="bx bx-library"></i> Use the standard chart</button>
            </form>
            <button type="button" class="sp-button sp-quiet" data-coa-add><i class="bx bx-plus"></i> Start from scratch</button>
          </div>
        @else
          <p class="mb-0" style="font-size:.85rem;color:var(--coa-text-3)">Someone with permission to manage fee structures needs to set this up.</p>
        @endif
      </div>
      <div class="coa-preview" aria-label="Preview of the standard chart">
        @foreach (array_slice(\App\Services\accounting\ChartOfAccountsService::DEFAULTS, 0, 14) as $row)
          @if (in_array($row[0], ['1000', '1100', '2000', '2100', '3000', '4000', '4100', '5000', '5300']))
            <div class="coa-preview-row"><span class="dot" style="background:var(--coa-t-{{ $row[2] }})"></span><code>{{ $row[0] }}</code>{{ $row[1] }}</div>
            @if ($row[0] === '1000')
              @foreach ($row[4] as $c)
                <div class="coa-preview-row is-child"><code>{{ $c[0] }}</code>{{ $c[1] }}</div>
              @endforeach
            @endif
          @endif
        @endforeach
        <div class="coa-preview-row is-child" style="padding-left:0">… and {{ collect(\App\Services\accounting\ChartOfAccountsService::DEFAULTS)->sum(fn($r) => 1 + count($r[4] ?? [])) - 13 }} more</div>
      </div>
    </div>
  @else
    <div class="coa-types">
      @foreach ($types as $t => $label)
        <a href="{{ $typeUrl($t) }}" class="coa-card coa-type {{ $filters['type'] === $t ? 'is-active' : '' }}" style="--c: var(--coa-t-{{ $t }})" aria-pressed="{{ $filters['type'] === $t ? 'true' : 'false' }}">
          <div class="coa-type-top">
            <span class="coa-type-name"><i class="bx {{ $typeMeta[$t]['icon'] }}"></i>{{ $label }}</span>
            <span class="coa-type-range">{{ $typeMeta[$t]['range'] }}</span>
          </div>
          <div class="coa-type-count">{{ $stats['by_type'][$t] }}<small>{{ Str::plural('account', $stats['by_type'][$t]) }}</small></div>
        </a>
      @endforeach
    </div>

    <form method="GET" class="coa-card coa-toolbar" id="coaFilters" role="search">
      @if ($filters['type'])<input type="hidden" name="type" value="{{ $filters['type'] }}">@endif
      <div class="coa-search">
        <i class="bx bx-search"></i>
        <input type="search" name="search" class="coa-input" value="{{ $filters['search'] }}" placeholder="Search by code, name or description" aria-label="Search accounts">
      </div>
      <label class="coa-toggle">
        <input type="checkbox" name="show_inactive" value="1" {{ $filters['show_inactive'] ? 'checked' : '' }} data-autosubmit>
        <span class="coa-switch"></span> Show inactive{{ $stats['inactive'] ? ' (' . $stats['inactive'] . ')' : '' }}
      </label>
      @if ($hasFilters)
        <a href="{{ route('accounting.chart-of-accounts') }}" class="coa-link">Clear</a>
      @endif
      <span class="coa-toolbar-meta">
        {{ $stats['active'] }} active · {{ $stats['custom'] }} added by you
      </span>
    </form>

    @php $anyShown = false; @endphp
    @foreach ($groups as $t => $g)
      @continue($filters['type'] && $filters['type'] !== $t)
      @continue($filters['search'] && $g['total'] === 0)
      @php $anyShown = true; @endphp
      <section class="coa-card coa-group" style="--c: var(--coa-t-{{ $t }})" aria-labelledby="coa-g-{{ $t }}">
        <header class="coa-group-head">
          <span class="coa-group-icon"><i class="bx {{ $typeMeta[$t]['icon'] }}"></i></span>
          <div>
            <h2 class="coa-group-title" id="coa-g-{{ $t }}">{{ $g['label'] }}</h2>
            <div class="coa-group-hint">{{ $typeMeta[$t]['hint'] }}</div>
          </div>
          <div class="coa-group-side">
            Increases on the <strong>{{ \App\Models\Account::NORMAL_BALANCE[$t] }}</strong> side<br>
            {{ $g['total'] }} {{ Str::plural('account', $g['total']) }}
          </div>
        </header>
        @if ($g['total'])
          <div class="coa-colhead" aria-hidden="true"><span>Code</span><span>Account</span><span>Balance</span><span>Source</span><span></span></div>
          @foreach ($g['accounts'] as $a)
            @php $contra = $a->normal_balance !== \App\Models\Account::NORMAL_BALANCE[$a->type]; @endphp
            <div class="coa-row {{ $a->child_count ? 'is-header' : '' }} {{ $a->is_active ? '' : 'is-inactive' }} {{ $highlight === $a->id ? 'is-highlight' : '' }}" id="acc-{{ $a->id }}">
              <span class="coa-code">{{ $a->code }}</span>
              <div class="coa-name-cell">
                @if ($a->depth)<span class="coa-indent" style="width: {{ $a->depth * 22 }}px; margin-left: {{ ($a->depth - 1) * 0 }}px"></span>@endif
                <div class="coa-name-body">
                  <div class="coa-name">
                    <span class="coa-name-text">{{ $a->name }}</span>
                    @if ($contra)<span class="coa-tag is-contra" title="Runs on the opposite side to other {{ strtolower($types[$a->type]) }}">Contra</span>@endif
                    @if (!$a->is_active)<span class="coa-tag is-inactive">Inactive</span>@endif
                  </div>
                  @if ($a->description)<div class="coa-desc" title="{{ $a->description }}">{{ $a->description }}</div>@endif
                </div>
              </div>
              <span class="coa-balance is-{{ $a->normal_balance }}">{{ $normalLabel[$a->normal_balance] }}</span>
              <span class="coa-origin">{{ $a->is_system ? 'Standard' : 'Custom' }}</span>
              <div class="coa-actions">
                @unless ($a->child_count)
                  <a href="{{ route('accounting.ledger', ['account' => $a->id]) }}" class="coa-icon-btn text-decoration-none"
                    title="View ledger for {{ $a->name }}" aria-label="View ledger for {{ $a->name }}"><i class="bx bx-book-content"></i></a>
                @endunless
                @if ($canManage)
                  <button type="button" class="coa-icon-btn" data-coa-edit="{{ $a->id }}"
                    data-account="{{ json_encode($a->only(['id', 'code', 'name', 'type', 'parent_id', 'normal_balance', 'description', 'is_system'])) }}"
                    title="Edit {{ $a->name }}" aria-label="Edit {{ $a->name }}"><i class="bx bx-edit-alt"></i></button>
                  <form method="POST" action="{{ route('accounting.chart-of-accounts.toggle', $a->id) }}" class="d-inline">
                    @csrf @method('PATCH')
                    <button type="submit" class="coa-icon-btn" title="{{ $a->is_active ? 'Deactivate' : 'Reactivate' }} {{ $a->name }}" aria-label="{{ $a->is_active ? 'Deactivate' : 'Reactivate' }} {{ $a->name }}">
                      <i class="bx {{ $a->is_active ? 'bx-hide' : 'bx-show' }}"></i>
                    </button>
                  </form>
                  <button type="button" class="coa-icon-btn is-danger" data-coa-delete="{{ $a->id }}" data-name="{{ $a->code }} · {{ $a->name }}"
                    @if ($a->is_system || $a->child_count) disabled title="{{ $a->is_system ? 'Standard accounts can be deactivated, not deleted' : 'Has accounts under it' }}" @else title="Delete {{ $a->name }}" @endif
                    aria-label="Delete {{ $a->name }}"><i class="bx bx-trash"></i></button>
                @endif
              </div>
            </div>
          @endforeach
        @else
          <div class="coa-group-empty">No {{ strtolower($g['label']) }} yet{{ $canManage ? '.' : '' }}
            @if ($canManage)<button type="button" class="coa-link border-0 bg-transparent p-0 ms-1" data-coa-add data-type="{{ $t }}" style="color:var(--coa-primary);font-weight:600">Add one</button>@endif
          </div>
        @endif
      </section>
    @endforeach
    @if (!$anyShown)
      <div class="coa-card coa-group-empty" style="padding:2rem;text-align:center">No accounts match “{{ $filters['search'] }}”. <a href="{{ route('accounting.chart-of-accounts') }}" class="coa-link" style="color:var(--coa-primary);font-weight:600">Clear the search</a></div>
    @endif
  @endif
</div>

@if (!$notReady && $canManage)
  @php
    $editing = old('_mode') === 'edit';
    $reopen = $errors->any() && old('_mode');
  @endphp
  <dialog class="coa-dialog" id="coaDialog" aria-labelledby="coaDialogTitle">
    <form method="POST" id="coaForm" action="{{ $editing ? route('accounting.chart-of-accounts.update', (int) old('_id')) : route('accounting.chart-of-accounts.store') }}"
      data-store="{{ route('accounting.chart-of-accounts.store') }}" data-update="{{ route('accounting.chart-of-accounts.update', '__ID__') }}">
      @csrf
      <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" id="coaMethod">
      <input type="hidden" name="_mode" value="{{ old('_mode', 'add') }}" id="coaMode">
      <input type="hidden" name="_id" value="{{ old('_id') }}" id="coaId">
      <div class="coa-dialog-head">
        <div>
          <h2 class="coa-dialog-title" id="coaDialogTitle">{{ $editing ? 'Edit account' : 'New account' }}</h2>
          <p class="coa-dialog-sub" id="coaDialogSub">{{ $editing ? 'Changes apply to the account wherever it is used.' : 'Add an account to the school\'s chart.' }}</p>
        </div>
        <button type="button" class="coa-icon-btn" data-coa-close aria-label="Close"><i class="bx bx-x"></i></button>
      </div>
      <div class="coa-dialog-body">
        <div class="coa-field">
          <label for="coaCode">Code</label>
          <input id="coaCode" name="code" class="coa-input @error('code') is-invalid @enderror" inputmode="numeric" maxlength="6" value="{{ old('code') }}" required autocomplete="off">
          @error('code')<div class="coa-err">{{ $message }}</div>@enderror
        </div>
        <div class="coa-field">
          <label for="coaName">Name</label>
          <input id="coaName" name="name" class="coa-input @error('name') is-invalid @enderror" maxlength="120" value="{{ old('name') }}" required autocomplete="off">
          @error('name')<div class="coa-err">{{ $message }}</div>@enderror
        </div>
        <div class="coa-field span-2">
          <label for="coaType">Type</label>
          <select id="coaType" name="type" class="coa-input @error('type') is-invalid @enderror">
            @foreach ($types as $t => $label)
              <option value="{{ $t }}" {{ old('type') === $t ? 'selected' : '' }}>{{ $label }} · {{ $typeMeta[$t]['hint'] }}</option>
            @endforeach
          </select>
          <div class="coa-lock" id="coaLock" hidden><i class="bx bx-lock-alt"></i> Code and type are fixed on standard accounts.</div>
          @error('type')<div class="coa-err">{{ $message }}</div>@enderror
        </div>
        <div class="coa-field span-2">
          <label for="coaParent">Sits under</label>
          <select id="coaParent" name="parent_id" class="coa-input @error('parent_id') is-invalid @enderror" data-old="{{ old('parent_id') }}"></select>
          @error('parent_id')<div class="coa-err">{{ $message }}</div>@enderror
          <div class="coa-help">Optional. Group related accounts under a header, such as Mobile money under Cash and bank.</div>
        </div>
        <div class="coa-field span-2">
          <label id="coaNbLabel">Normal balance</label>
          <div class="coa-segment" role="radiogroup" aria-labelledby="coaNbLabel">
            <label><input type="radio" name="normal_balance" value="debit" {{ old('normal_balance') === 'debit' ? 'checked' : '' }}><span>Debit</span></label>
            <label><input type="radio" name="normal_balance" value="credit" {{ old('normal_balance') === 'credit' ? 'checked' : '' }}><span>Credit</span></label>
          </div>
          <div class="coa-help" id="coaNbHelp">Set from the type. Change it only for a contra account, such as bursaries reducing fee income.</div>
        </div>
        <div class="coa-field span-2">
          <label for="coaDesc">Description <span style="font-weight:500;color:var(--coa-text-3)">(optional)</span></label>
          <textarea id="coaDesc" name="description" class="coa-input" maxlength="255" rows="2">{{ old('description') }}</textarea>
        </div>
      </div>
      <div class="coa-dialog-foot">
        <button type="button" class="coa-btn" data-coa-close>Cancel</button>
        <button type="submit" class="coa-btn coa-btn-primary" id="coaSubmit">{{ $editing ? 'Save changes' : 'Add account' }}</button>
      </div>
    </form>
  </dialog>

  <dialog class="coa-dialog" id="coaDeleteDialog" aria-labelledby="coaDelTitle" style="width:min(440px, calc(100vw - 32px))">
    <form method="POST" id="coaDeleteForm" data-action="{{ route('accounting.chart-of-accounts.destroy', '__ID__') }}">
      @csrf @method('DELETE')
      <div class="coa-dialog-head">
        <div>
          <h2 class="coa-dialog-title" id="coaDelTitle">Delete account?</h2>
          <p class="coa-dialog-sub"><strong id="coaDelName" style="color:var(--coa-text)"></strong> will be removed from the chart. Its code stays reserved.</p>
        </div>
      </div>
      <div class="coa-dialog-foot" style="margin-top:.8rem">
        <button type="button" class="coa-btn" data-coa-close>Keep it</button>
        <button type="submit" class="coa-btn coa-btn-danger">Delete account</button>
      </div>
    </form>
  </dialog>

<script>
  (function () {
    var accounts = @json($accountsJson);
    var normal = @json(\App\Models\Account::NORMAL_BALANCE);
    var dlg = document.getElementById('coaDialog');
    var form = document.getElementById('coaForm');
    var f = {
      method: document.getElementById('coaMethod'), mode: document.getElementById('coaMode'), id: document.getElementById('coaId'),
      code: document.getElementById('coaCode'), name: document.getElementById('coaName'), type: document.getElementById('coaType'),
      parent: document.getElementById('coaParent'), desc: document.getElementById('coaDesc'), lock: document.getElementById('coaLock'),
      title: document.getElementById('coaDialogTitle'), sub: document.getElementById('coaDialogSub'), submit: document.getElementById('coaSubmit')
    };
    var current = null;

    function descendants(id) {
      var out = [id], frontier = [id];
      while (frontier.length) {
        var next = accounts.filter(function (a) { return frontier.indexOf(a.parent_id) !== -1 && out.indexOf(a.id) === -1; }).map(function (a) { return a.id; });
        out = out.concat(next); frontier = next;
      }
      return out;
    }
    function fillParents(selected) {
      var type = f.type.value, blocked = current ? descendants(current.id) : [];
      f.parent.innerHTML = '<option value="">None (top level)</option>';
      accounts.filter(function (a) { return a.type === type && blocked.indexOf(a.id) === -1 && (a.is_active || a.id == selected); })
        .sort(function (a, b) { return a.code.localeCompare(b.code); })
        .forEach(function (a) {
          var o = document.createElement('option');
          o.value = a.id; o.textContent = a.code + ' · ' + a.name;
          if (String(a.id) === String(selected)) o.selected = true;
          f.parent.appendChild(o);
        });
    }
    function setNormal(v) { var r = form.querySelector('input[name="normal_balance"][value="' + v + '"]'); if (r) r.checked = true; }
    function suggestCode(type, parentId) {
      var base = { asset: 1000, liability: 2000, equity: 3000, income: 4000, expense: 5000 }[type];
      var used = accounts.map(function (a) { return parseInt(a.code, 10); });
      var start = base, step = 100, end = base + 999;
      if (parentId) { var p = accounts.find(function (a) { return a.id == parentId; }); if (p) { start = parseInt(p.code, 10); step = 10; end = start + 99; } }
      for (var c = start + step; c <= end; c += step) if (used.indexOf(c) === -1) return String(c);
      for (var d = base + 1; d <= base + 999; d++) if (used.indexOf(d) === -1) return String(d);
      return '';
    }
    function lockSystem(on) {
      f.code.readOnly = on; f.type.disabled = on; f.lock.hidden = !on;
      f.code.style.opacity = on ? .6 : '';
    }
    var codeTouched = false;
    f.code.addEventListener('input', function () { codeTouched = true; });

    function openAdd(type) {
      current = null; codeTouched = false;
      form.action = form.dataset.store; f.method.value = 'POST'; f.mode.value = 'add'; f.id.value = '';
      f.title.textContent = 'New account'; f.sub.textContent = 'Add an account to the school\'s chart.'; f.submit.textContent = 'Add account';
      form.querySelectorAll('.coa-err').forEach(function (e) { e.remove(); });
      form.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); });
      f.name.value = ''; f.desc.value = ''; f.type.value = type || 'asset';
      lockSystem(false); fillParents(''); setNormal(normal[f.type.value]); f.code.value = suggestCode(f.type.value, null);
      dlg.showModal(); f.name.focus();
    }
    function openEdit(a) {
      current = a; codeTouched = true;
      form.action = form.dataset.update.replace('__ID__', a.id); f.method.value = 'PUT'; f.mode.value = 'edit'; f.id.value = a.id;
      f.title.textContent = 'Edit ' + a.code + ' · ' + a.name; f.sub.textContent = 'Changes apply to the account wherever it is used.'; f.submit.textContent = 'Save changes';
      form.querySelectorAll('.coa-err').forEach(function (e) { e.remove(); });
      form.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); });
      f.code.value = a.code; f.name.value = a.name; f.desc.value = a.description || ''; f.type.value = a.type;
      lockSystem(!!a.is_system); fillParents(a.parent_id || ''); setNormal(a.normal_balance);
      dlg.showModal(); f.name.focus(); f.name.select();
    }

    f.type.addEventListener('change', function () {
      fillParents(''); setNormal(normal[f.type.value]);
      if (!codeTouched) f.code.value = suggestCode(f.type.value, null);
    });
    f.parent.addEventListener('change', function () { if (!codeTouched) f.code.value = suggestCode(f.type.value, f.parent.value); });
    form.addEventListener('submit', function () { f.type.disabled = false; });

    document.querySelectorAll('[data-coa-add]').forEach(function (b) { b.addEventListener('click', function () { openAdd(b.dataset.type); }); });
    document.querySelectorAll('[data-coa-edit]').forEach(function (b) { b.addEventListener('click', function () { openEdit(JSON.parse(b.dataset.account)); }); });

    var del = document.getElementById('coaDeleteDialog'), delForm = document.getElementById('coaDeleteForm');
    document.querySelectorAll('[data-coa-delete]').forEach(function (b) {
      b.addEventListener('click', function () {
        delForm.action = delForm.dataset.action.replace('__ID__', b.dataset.coaDelete);
        document.getElementById('coaDelName').textContent = b.dataset.name;
        del.showModal();
      });
    });
    document.querySelectorAll('[data-coa-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
    [dlg, del].forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); });

    @if ($reopen)
      (function () {
        var old = {!! json_encode(['type' => old('type'), 'parent_id' => old('parent_id'), 'normal_balance' => old('normal_balance'), 'id' => (int) old('_id')], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        current = old.id ? accounts.find(function (a) { return a.id === old.id; }) || null : null;
        codeTouched = true;
        if (current) { lockSystem(!!current.is_system); if (current.is_system) f.type.value = current.type; f.title.textContent = 'Edit ' + current.code + ' · ' + current.name; }
        fillParents(old.parent_id || '');
        if (old.normal_balance) setNormal(old.normal_balance); else setNormal(normal[f.type.value]);
        dlg.showModal();
        var bad = form.querySelector('.is-invalid'); if (bad) bad.focus();
      })();
    @endif
  })();
</script>
@endif

<script>
  (function () {
    var form = document.getElementById('coaFilters');
    if (!form) return;
    form.querySelectorAll('[data-autosubmit]').forEach(function (el) { el.addEventListener('change', function () { form.submit(); }); });
    var hl = document.querySelector('.coa-row.is-highlight');
    if (hl) hl.scrollIntoView({ block: 'center' });
  })();
</script>
@endsection
