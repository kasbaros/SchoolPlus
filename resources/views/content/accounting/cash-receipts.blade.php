@extends('layouts/contentNavbarLayout')

@section('title', 'Cash Receipts Book - Accounting')

@php
  use Carbon\Carbon;

  $fmt = fn($v) => number_format((float) $v, 0);
  $from = Carbon::parse($filters['from']);
  $to = Carbon::parse($filters['to']);
  $periodLabel = $from->isSameDay($to)
      ? $from->format('j M Y')
      : ($from->year === $to->year ? $from->format('j M') : $from->format('j M Y')) . ' – ' . $to->format('j M Y');
  $termLabel = $term ? trim($term->type . ' ' . $term->academic_year) : null;

  $cashChannels = ['mobile_money', 'sacco', 'bank', 'counter', 'bulk'];
  $mix = collect($cashChannels)->map(fn($k) => ['key' => $k] + $summary['by_channel'][$k])->filter(fn($c) => $c['total'] > 0)->values();
  $mixTotal = max(1, $mix->sum('total'));

  $hasFilters = $filters['channel'] || $filters['class_id'] || $filters['search'] || $filters['include_non_cash'];
  $exportUrl = route('accounting.cash-receipts.export', request()->except('page'));
  $pageUrl = fn($n) => request()->fullUrlWithQuery(['page' => $n]);
@endphp

@section('content')
@include('_partials.print-school-header', ['title' => 'Cash receipts book', 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
<style>
  .crb {
    --crb-primary: #0d9488;
    --crb-primary-hover: #0f766e;
    --crb-primary-soft: rgba(13, 148, 136, .09);
    --crb-surface: #ffffff;
    --crb-surface-2: #f8f9fa;
    --crb-hover: #f6f8f9;
    --crb-border: #e9ecef;
    --crb-border-strong: #dee2e6;
    --crb-text: #1f2933;
    --crb-text-2: #4b5563;
    --crb-text-3: #8a94a0;
    --crb-warning: #b45309; --crb-warning-soft: rgba(245, 158, 11, .12);
    --crb-ch-mobile_money: #0d9488;
    --crb-ch-sacco: var(--brand-500);
    --crb-ch-bank: #d97706;
    --crb-ch-counter: #db2777;
    --crb-ch-bulk: #0284c7;
    --crb-ch-non_cash: #94a3b8;
    --crb-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 4px 16px rgba(15, 23, 42, .04);
    --crb-ease: cubic-bezier(.23, 1, .32, 1);
    color: var(--crb-text);
    font-variant-numeric: tabular-nums;
  }

  /* ---------- header ---------- */
  .crb-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
  .crb-eyebrow { font-size: .72rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--crb-primary); margin-bottom: .3rem; display: flex; align-items: center; gap: .35rem; }
  .crb-title { font-size: 1.6rem; font-weight: 700; letter-spacing: -.02em; margin: 0; color: var(--crb-text); }
  .crb-sub { color: var(--crb-text-2); margin: .3rem 0 0; font-size: .92rem; }
  .crb-sub strong { color: var(--crb-text); font-weight: 600; }

  .crb-btn { display: inline-flex; align-items: center; gap: .4rem; height: 38px; padding: 0 .95rem; border-radius: 10px; font-size: .875rem; font-weight: 600; border: 1px solid var(--crb-border-strong); background: var(--crb-surface); color: var(--crb-text); text-decoration: none; transition: transform 160ms ease-out, background-color 150ms ease, border-color 150ms ease, color 150ms ease; cursor: pointer; }
  .crb-btn:hover { border-color: var(--crb-primary); color: var(--crb-primary); }
  .crb-btn:active { transform: scale(.97); }
  .crb-btn-primary { background: var(--crb-primary); border-color: var(--crb-primary); color: #fff; }
  .crb-btn-primary:hover { background: var(--crb-primary-hover); border-color: var(--crb-primary-hover); color: #fff; }
  .crb-btn i { font-size: 1.1rem; }

  /* ---------- card ---------- */
  .crb-card { background: var(--crb-surface); border: 1px solid var(--crb-border); border-radius: 14px; box-shadow: var(--crb-shadow); }

  /* ---------- filters ---------- */
  .crb-filters { padding: .9rem; display: grid; gap: .65rem; grid-template-columns: minmax(170px, 1.2fr) repeat(2, minmax(130px, .8fr)) minmax(140px, .9fr) minmax(140px, .9fr) minmax(190px, 1.4fr); align-items: end; margin-bottom: 1rem; }
  .crb-field label { display: block; font-size: .72rem; font-weight: 600; color: var(--crb-text-3); margin-bottom: .3rem; letter-spacing: .02em; }
  .crb .crb-input { width: 100%; height: 38px; border-radius: 9px; border: 1px solid var(--crb-border-strong); background: var(--crb-surface); color: var(--crb-text); padding: 0 .7rem; font-size: .875rem; transition: border-color 150ms ease, box-shadow 150ms ease; }
  .crb .crb-input:focus { outline: none; border-color: var(--crb-primary); box-shadow: 0 0 0 3px var(--crb-primary-soft); }
  .crb .crb-input:disabled { opacity: .45; cursor: not-allowed; }
  .crb-search { position: relative; }
  .crb-search i { position: absolute; left: .65rem; top: 50%; transform: translateY(-50%); color: var(--crb-text-3); font-size: 1.05rem; pointer-events: none; }
  .crb-search .crb-input { padding-left: 2.1rem; }
  .crb-filters-foot { grid-column: 1 / -1; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; padding-top: .2rem; }
  .crb-toggle { display: inline-flex; align-items: center; gap: .5rem; font-size: .85rem; color: var(--crb-text-2); cursor: pointer; user-select: none; margin: 0; }
  .crb-toggle input { position: absolute; opacity: 0; pointer-events: none; }
  .crb-toggle .crb-switch { width: 32px; height: 18px; border-radius: 99px; background: var(--crb-border-strong); position: relative; transition: background-color 150ms ease; flex: none; }
  .crb-toggle .crb-switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.2); transition: transform 180ms var(--crb-ease); }
  .crb-toggle input:checked + .crb-switch { background: var(--crb-primary); }
  .crb-toggle input:checked + .crb-switch::after { transform: translateX(14px); }
  .crb-toggle input:focus-visible + .crb-switch { box-shadow: 0 0 0 3px var(--crb-primary-soft); }
  .crb-filter-actions { display: flex; gap: .5rem; align-items: center; }
  .crb-link { color: var(--crb-text-2); font-size: .85rem; text-decoration: none; }
  .crb-link:hover { color: var(--crb-primary); }

  /* ---------- summary ---------- */
  .crb-summary { display: grid; grid-template-columns: minmax(260px, 1fr) 2fr; gap: 1rem; margin-bottom: 1rem; }
  .crb-hero { padding: 1.25rem 1.35rem; display: flex; flex-direction: column; justify-content: space-between; gap: 1rem; position: relative; overflow: hidden; }
  .crb-hero::before { content: ""; position: absolute; inset: 0 auto 0 0; width: 4px; background: var(--crb-primary); }
  .crb-hero-label { font-size: .78rem; font-weight: 600; color: var(--crb-text-3); text-transform: uppercase; letter-spacing: .06em; }
  .crb-hero-value { font-size: 2.1rem; font-weight: 700; letter-spacing: -.03em; line-height: 1.1; margin-top: .35rem; color: var(--crb-text); }
  .crb-hero-value small { font-size: .9rem; font-weight: 600; color: var(--crb-text-3); letter-spacing: 0; margin-left: .25rem; }
  .crb-hero-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; border-top: 1px solid var(--crb-border); padding-top: .9rem; }
  .crb-stat-label { font-size: .72rem; color: var(--crb-text-3); font-weight: 600; }
  .crb-stat-value { font-size: 1rem; font-weight: 700; color: var(--crb-text); margin-top: .1rem; }

  .crb-mix { padding: 1.25rem 1.35rem; display: flex; flex-direction: column; gap: 1rem; }
  .crb-mix-head { display: flex; justify-content: space-between; align-items: baseline; gap: .5rem; }
  .crb-mix-title { font-size: .95rem; font-weight: 700; margin: 0; color: var(--crb-text); }
  .crb-mix-note { font-size: .8rem; color: var(--crb-text-3); }
  .crb-bar { display: flex; gap: 2px; height: 14px; border-radius: 4px; overflow: hidden; background: var(--crb-surface-2); }
  .crb-bar span { display: block; height: 100%; min-width: 3px; background: var(--crb-c); transition: opacity 150ms ease; cursor: default; }
  .crb-bar:hover span { opacity: .45; }
  .crb-bar span:hover { opacity: 1; }
  .crb-legend { display: grid; grid-template-columns: repeat(auto-fit, minmax(128px, 1fr)); gap: .5rem; }
  .crb-legend-item { display: block; padding: .65rem .75rem; border-radius: 10px; border: 1px solid var(--crb-border); text-decoration: none; color: inherit; transition: border-color 150ms ease, background-color 150ms ease, transform 160ms ease-out; }
  .crb-legend-item:hover { border-color: var(--crb-c); background: var(--crb-hover); color: inherit; }
  .crb-legend-item:active { transform: scale(.98); }
  .crb-legend-item.is-active { border-color: var(--crb-c); box-shadow: inset 0 0 0 1px var(--crb-c); }
  .crb-legend-item.is-empty { opacity: .55; }
  .crb-legend-name { display: flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 600; color: var(--crb-text-2); }
  .crb-dot { width: 8px; height: 8px; border-radius: 2px; background: var(--crb-c); flex: none; }
  .crb-legend-amt { font-size: 1rem; font-weight: 700; margin-top: .25rem; color: var(--crb-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .crb-legend-meta { font-size: .74rem; color: var(--crb-text-3); }

  .crb-callout { display: flex; gap: .75rem; align-items: flex-start; padding: .8rem 1rem; border-radius: 12px; background: var(--crb-warning-soft); color: var(--crb-text-2); font-size: .85rem; margin-bottom: 1rem; border: 1px solid transparent; }
  .crb-callout i { color: var(--crb-warning); font-size: 1.2rem; flex: none; margin-top: .05rem; }
  .crb-callout strong { color: var(--crb-text); }
  .crb-callout a { color: var(--crb-warning); font-weight: 600; text-decoration: none; white-space: nowrap; }
  .crb-callout a:hover { text-decoration: underline; }

  /* ---------- ledger ---------- */
  .crb-ledger-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--crb-border); }
  .crb-ledger-title { font-size: 1rem; font-weight: 700; margin: 0; color: var(--crb-text); }
  .crb-ledger-meta { font-size: .82rem; color: var(--crb-text-3); }
  .crb-table-wrap { overflow-x: auto; }
  .crb .crb-table { width: 100%; border-collapse: collapse; font-size: .86rem; margin: 0; min-width: 860px; }
  .crb .crb-table th { position: sticky; top: 0; background: var(--crb-surface-2); color: var(--crb-text-3); font-size: .7rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; padding: .6rem 1rem; text-align: left; border-bottom: 1px solid var(--crb-border); white-space: nowrap; z-index: 1; }
  .crb .crb-table td { padding: .62rem 1rem; border-bottom: 1px solid var(--crb-border); color: var(--crb-text-2); vertical-align: middle; background: transparent; }
  .crb .crb-table .num { text-align: right; white-space: nowrap; }
  .crb .crb-table tbody tr.crb-row { transition: background-color 120ms ease; }
  .crb .crb-table tbody tr.crb-row:hover td { background: var(--crb-hover); }
  .crb .crb-table tr.crb-day td { background: var(--crb-surface-2); padding: .5rem 1rem; border-bottom: 1px solid var(--crb-border); }
  .crb-day-label { font-weight: 700; color: var(--crb-text); font-size: .82rem; }
  .crb-day-label span { font-weight: 500; color: var(--crb-text-3); margin-left: .4rem; }
  .crb-day-total { font-weight: 700; color: var(--crb-text); font-size: .82rem; }
  .crb .crb-table tr.crb-bf td { font-style: italic; color: var(--crb-text-3); background: transparent; }
  .crb .crb-table tr.crb-bf td.num { font-style: normal; font-weight: 600; color: var(--crb-text-2); }
  .crb-ref { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .78rem; color: var(--crb-text-2); }
  .crb-student { display: flex; flex-direction: column; min-width: 0; }
  .crb-student a { color: var(--crb-text); font-weight: 600; text-decoration: none; }
  .crb-student a:hover { color: var(--crb-primary); }
  .crb-student small { color: var(--crb-text-3); font-size: .75rem; }
  .crb-chan { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 600; color: var(--crb-text-2); white-space: nowrap; }
  .crb-memo { color: var(--crb-text-3); max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .crb-amt { font-weight: 700; color: var(--crb-text); }
  .crb-run { color: var(--crb-text-3); }
  .crb-noncash-row .crb-amt { color: var(--crb-text-3); text-decoration: line-through; text-decoration-color: var(--crb-border-strong); }

  .crb-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1.25rem; }
  .crb-foot-total { font-size: .85rem; color: var(--crb-text-2); }
  .crb-foot-total strong { color: var(--crb-text); }
  .crb-pager { display: flex; gap: .3rem; align-items: center; }
  .crb-pager a, .crb-pager span { min-width: 34px; height: 34px; padding: 0 .6rem; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: .84rem; font-weight: 600; border: 1px solid var(--crb-border); color: var(--crb-text-2); text-decoration: none; background: var(--crb-surface); transition: border-color 150ms ease, color 150ms ease, transform 160ms ease-out; }
  .crb-pager a:hover { border-color: var(--crb-primary); color: var(--crb-primary); }
  .crb-pager a:active { transform: scale(.96); }
  .crb-pager .is-current { background: var(--crb-primary); border-color: var(--crb-primary); color: #fff; }
  .crb-pager .is-disabled { opacity: .4; }
  .crb-pager .is-gap { border-color: transparent; background: transparent; }

  .crb-empty { padding: 3.5rem 1.5rem; text-align: center; }
  .crb-empty-icon { width: 56px; height: 56px; border-radius: 16px; background: var(--crb-primary-soft); color: var(--crb-primary); display: inline-flex; align-items: center; justify-content: center; font-size: 1.7rem; margin-bottom: .9rem; }
  .crb-empty h6 { font-size: 1rem; font-weight: 700; color: var(--crb-text); margin-bottom: .3rem; }
  .crb-empty p { color: var(--crb-text-3); font-size: .88rem; margin: 0 auto 1rem; max-width: 380px; }

  /* ---------- responsive ---------- */
  @media (max-width: 1199.98px) {
    .crb-filters { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .crb-filters .crb-field-search { grid-column: span 3; }
  }
  @media (max-width: 991.98px) {
    .crb-summary { grid-template-columns: 1fr; }
  }
  @media (max-width: 767.98px) {
    .crb-filters { grid-template-columns: 1fr 1fr; }
    .crb-filters .crb-field-period, .crb-filters .crb-field-search { grid-column: span 2; }
    .crb-legend { grid-template-columns: 1fr 1fr; }
    .crb-title { font-size: 1.35rem; }
    .crb-hero-value { font-size: 1.75rem; }
  }

  /* ---------- dark ---------- */
  body[data-theme="dark"] .crb {
    --crb-primary: #2dd4bf;
    --crb-primary-hover: #5eead4;
    --crb-primary-soft: rgba(45, 212, 191, .12);
    --crb-surface: rgba(17, 24, 39, .62);
    --crb-surface-2: rgba(255, 255, 255, .04);
    --crb-hover: rgba(255, 255, 255, .035);
    --crb-border: rgba(148, 163, 184, .16);
    --crb-border-strong: rgba(148, 163, 184, .26);
    --crb-text: #F1F5F9;
    --crb-text-2: #CBD5E1;
    --crb-text-3: #94A3B8;
    --crb-warning: #FBBF24; --crb-warning-soft: rgba(251, 191, 36, .1);
    --crb-ch-non_cash: #64748b;
    --crb-shadow: 0 1px 2px rgba(0, 0, 0, .3), 0 8px 24px rgba(0, 0, 0, .25);
  }
  html body[data-theme="dark"] .crb .crb-card.crb-card { backdrop-filter: blur(14px); background: var(--crb-surface) !important; border-color: var(--crb-border) !important; }
  html body[data-theme="dark"] .crb .crb-input.crb-input { background: rgba(15, 23, 42, .55) !important; color: var(--crb-text) !important; border-color: var(--crb-border-strong) !important; color-scheme: dark; }
  html body[data-theme="dark"] .crb select.crb-input option { background: #0f172a; color: #F1F5F9; }
  html body[data-theme="dark"] .crb .crb-btn.crb-btn { background: rgba(15, 23, 42, .55); color: var(--crb-text); border-color: var(--crb-border-strong); }
  html body[data-theme="dark"] .crb .crb-btn.crb-btn:hover { border-color: var(--crb-primary); color: var(--crb-primary); }
  html body[data-theme="dark"] .crb .crb-btn.crb-btn-primary,
  html body[data-theme="dark"] .crb .crb-btn.crb-btn-primary:hover { background: var(--crb-primary); border-color: var(--crb-primary); color: #0B1220; }
  html body[data-theme="dark"] .crb .crb-pager .is-current { color: #0B1220; }
  html body[data-theme="dark"] .crb .crb-pager a, html body[data-theme="dark"] .crb .crb-pager span:not(.is-current):not(.is-gap) { background: rgba(15, 23, 42, .45); }
  html body[data-theme="dark"] .crb .crb-table th { background: rgba(15, 23, 42, .92) !important; color: var(--crb-text-3) !important; border-color: var(--crb-border) !important; }
  html body[data-theme="dark"] .crb .crb-table td { color: var(--crb-text-2) !important; border-color: var(--crb-border) !important; }
  html body[data-theme="dark"] .crb .crb-table tr.crb-day td { background: rgba(255, 255, 255, .04) !important; }
  html body[data-theme="dark"] .crb .crb-table .crb-amt, html body[data-theme="dark"] .crb .crb-table .crb-day-label, html body[data-theme="dark"] .crb .crb-table .crb-day-total { color: var(--crb-text) !important; }
  html body[data-theme="dark"] .crb .crb-table .crb-run, html body[data-theme="dark"] .crb .crb-table .crb-memo { color: var(--crb-text-3) !important; }
  html body[data-theme="dark"] .crb .crb-student a { color: var(--crb-text) !important; }
  html body[data-theme="dark"] .crb .crb-student a:hover { color: var(--crb-primary) !important; }
  html body[data-theme="dark"] .crb .crb-toggle .crb-switch::after { background: #e2e8f0; }

  /* Kit bridge: the page accent follows the app's indigo --tk-primary,
     dialogs included (they sit outside .sp-page). */
  body .crb, body .crb-dialog { --crb-primary: var(--brand); --crb-primary-hover: var(--brand-700); --crb-primary-soft: rgba(var(--brand-rgb), .08); }
  html body[data-theme="dark"] .crb, html body[data-theme="dark"] .crb-dialog { --crb-primary: var(--brand-300); --crb-primary-hover: var(--brand-200); --crb-primary-soft: rgba(var(--brand-400-rgb), .14); }
  .sp-page.crb-hub { max-width: none; }
  @media print {
    .crb-filters, .crb .sp-head-actions, .crb-pager, .crb-callout a { display: none !important; }
    .crb-card { box-shadow: none; }
  }
</style>

<div class="crb sp-page crb-hub">
  <x-sp.page-header eyebrow="Accounting" title="Cash receipts book">
    <p class="sp-lede">Money received from <strong>{{ $periodLabel }}</strong>@if($termLabel) · {{ $termLabel }}@endif. Taken from the student ledger, oldest first.</p>
    <x-slot:actions>
      <a href="{{ $exportUrl }}" class="sp-button sp-go"><i class="bx bx-download" aria-hidden="true"></i> Export CSV</a>
    </x-slot:actions>
  </x-sp.page-header>

  @include('content.accounting._help', [
    'id' => 'cash-receipts',
    'title' => 'What is the cash receipts book?',
    'intro' => 'A day-by-day list of every amount of <strong>money received</strong> from students, oldest first, taken straight from the student fee ledger. Nothing needs to be typed in here: each fee payment recorded on a student’s profile, through mobile money, the Sacco, the bank or bulk upload, appears automatically.',
    'terms' => [
      ['Channel', 'How the money came in: <strong>Mobile money</strong>, <strong>Sacco</strong>, <strong>Bank</strong>, <strong>Counter / manual</strong> (recorded by staff) or <strong>Bulk upload</strong> (imported from a spreadsheet).'],
      ['Non-cash credit', 'Bursaries, waivers and adjustments. They lower what a student owes, but no money actually arrived, so they’re left out unless you tick the box to include them.'],
      ['Running total', 'The total received so far in the chosen period, line by line. On later pages it carries on from the previous page.'],
    ],
    'steps' => [
      ['Check against a bank or mobile money statement', ['Pick the same dates as the statement and filter to that channel.', 'Compare the totals. If they differ, look for the missing or extra amounts line by line.', 'Click <strong>Export CSV</strong> to work through it in a spreadsheet.']],
    ],
    'tip' => 'Spot an amount here that shouldn’t be? Correct it on the student’s statement, not here. This book always reflects the student ledger.',
  ])

  {{-- Filters --}}
  <form method="GET" action="{{ route('accounting.cash-receipts') }}" class="crb-card crb-filters" id="crbFilters">
    <div class="crb-field crb-field-period">
      <label for="crbTerm">Period</label>
      <select id="crbTerm" name="term_id" class="crb-input">
        @foreach ($terms as $t)
          <option value="{{ $t->id }}" @selected($filters['term_id'] == $t->id)>
            {{ trim($t->type . ' ' . $t->academic_year) }}@if($t->is_current) (current)@endif
          </option>
        @endforeach
        <option value="" @selected(!$filters['term_id'])>Custom dates…</option>
      </select>
    </div>
    <div class="crb-field">
      <label for="crbFrom">From</label>
      <input id="crbFrom" type="date" name="from" class="crb-input" value="{{ $filters['from'] }}" @disabled($filters['term_id'])>
    </div>
    <div class="crb-field">
      <label for="crbTo">To</label>
      <input id="crbTo" type="date" name="to" class="crb-input" value="{{ $filters['to'] }}" @disabled($filters['term_id'])>
    </div>
    <div class="crb-field">
      <label for="crbChannel">Channel</label>
      <select id="crbChannel" name="channel" class="crb-input" data-autosubmit>
        <option value="">All cash channels</option>
        @foreach ($channels as $key => $label)
          <option value="{{ $key }}" @selected($filters['channel'] === $key)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="crb-field">
      <label for="crbClass">Class</label>
      <select id="crbClass" name="class_id" class="crb-input" data-autosubmit>
        <option value="">All classes</option>
        @foreach ($classes as $c)
          <option value="{{ $c->id }}" @selected($filters['class_id'] == $c->id)>{{ $c->label }}</option>
        @endforeach
      </select>
    </div>
    <div class="crb-field crb-field-search">
      <label for="crbSearch">Search</label>
      <div class="crb-search">
        <i class="bx bx-search"></i>
        <input id="crbSearch" type="search" name="search" class="crb-input" value="{{ $filters['search'] }}" placeholder="Student, code or reference" autocomplete="off">
      </div>
    </div>
    <div class="crb-filters-foot">
      <label class="crb-toggle">
        <input type="checkbox" name="include_non_cash" value="1" @checked($filters['include_non_cash']) data-autosubmit @disabled($filters['channel'])>
        <span class="crb-switch"></span>
        Include non-cash credits (waivers, bursaries, adjustments)
      </label>
      <div class="crb-filter-actions">
        @if ($hasFilters || !$filters['term_id'])
          <a href="{{ route('accounting.cash-receipts') }}" class="crb-link">Reset</a>
        @endif
        <button type="submit" class="sp-button sp-quiet">Apply</button>
      </div>
    </div>
  </form>

  {{-- Summary --}}
  <div class="crb-summary">
    <div class="crb-card crb-hero">
      <div>
        <div class="crb-hero-label">
          {{ $filters['channel'] ? $channels[$filters['channel']] : ($filters['include_non_cash'] ? 'All credits received' : 'Cash received') }}
        </div>
        <div class="crb-hero-value">{{ $fmt($summary['total']) }}<small>UGX</small></div>
      </div>
      <div class="crb-hero-stats">
        <div>
          <div class="crb-stat-label">Receipts</div>
          <div class="crb-stat-value">{{ number_format($summary['count']) }}</div>
        </div>
        <div>
          <div class="crb-stat-label">Average</div>
          <div class="crb-stat-value">{{ $fmt($summary['average']) }}</div>
        </div>
        <div>
          <div class="crb-stat-label">Per day</div>
          <div class="crb-stat-value">{{ $fmt($summary['per_day']) }}</div>
        </div>
      </div>
    </div>

    <div class="crb-card crb-mix">
      <div class="crb-mix-head">
        <h2 class="crb-mix-title">By channel</h2>
        <span class="crb-mix-note">Click a channel to filter</span>
      </div>
      <div class="crb-bar" role="img" aria-label="Share of cash received by channel">
        @foreach ($mix as $c)
          <span style="--crb-c: var(--crb-ch-{{ $c['key'] }}); flex: {{ $c['total'] / $mixTotal }} 1 0"
                title="{{ $c['label'] }}: {{ $fmt($c['total']) }} UGX ({{ number_format($c['total'] / $mixTotal * 100, 1) }}%)"></span>
        @endforeach
      </div>
      <div class="crb-legend">
        @foreach ($cashChannels as $key)
          @php $c = $summary['by_channel'][$key]; $active = $filters['channel'] === $key; @endphp
          <a href="{{ request()->fullUrlWithQuery(['channel' => $active ? null : $key, 'page' => null, 'include_non_cash' => null]) }}"
             class="crb-legend-item {{ $active ? 'is-active' : '' }} {{ $c['count'] ? '' : 'is-empty' }}"
             style="--crb-c: var(--crb-ch-{{ $key }})">
            <div class="crb-legend-name"><span class="crb-dot"></span>{{ $c['label'] }}</div>
            <div class="crb-legend-amt">{{ $fmt($c['total']) }}</div>
            <div class="crb-legend-meta">
              {{ number_format($c['count']) }} {{ Str::plural('receipt', $c['count']) }}
              @if ($c['total'] > 0) · {{ number_format($c['total'] / $mixTotal * 100, 0) }}% @endif
            </div>
          </a>
        @endforeach
      </div>
    </div>
  </div>

  @if ($summary['non_cash']['count'] > 0 && !$filters['include_non_cash'] && $filters['channel'] !== 'non_cash')
    <div class="crb-callout">
      <i class="bx bx-info-circle"></i>
      <div>
        <strong>{{ number_format($summary['non_cash']['count']) }} non-cash {{ Str::plural('credit', $summary['non_cash']['count']) }} ({{ $fmt($summary['non_cash']['total']) }} UGX)</strong>
        are left out. They sit on the ledger as payments, but their narrations mark them as waivers, bursaries, exemptions or balance transfers between terms, so no money changed hands.
        <a href="{{ request()->fullUrlWithQuery(['channel' => 'non_cash', 'page' => null]) }}">Review them →</a>
      </div>
    </div>
  @endif

  {{-- Ledger --}}
  <div class="crb-card">
    <div class="crb-ledger-head">
      <h2 class="crb-ledger-title">Receipts</h2>
      <span class="crb-ledger-meta">
        @if ($ledger['total_rows'])
          Showing {{ number_format($ledger['from_row']) }}–{{ number_format($ledger['to_row']) }} of {{ number_format($ledger['total_rows']) }}
        @endif
      </span>
    </div>

    @if (empty($ledger['days']))
      <div class="crb-empty">
        <div class="crb-empty-icon"><i class="bx bx-receipt"></i></div>
        <h6>No receipts in this period</h6>
        <p>
          @if ($hasFilters)
            Nothing matches these filters between {{ $periodLabel }}. Try another channel or clear the search.
          @else
            No payments were posted to the student ledger between {{ $periodLabel }}. Pick another term or custom dates.
          @endif
        </p>
        @if ($hasFilters)
          <a href="{{ request()->fullUrlWithQuery(['channel' => null, 'class_id' => null, 'search' => null, 'include_non_cash' => null, 'page' => null]) }}" class="sp-button sp-quiet">Clear filters</a>
        @endif
      </div>
    @else
      <div class="crb-table-wrap">
        <table class="crb-table">
          <thead>
            <tr>
              <th style="width: 120px">Reference</th>
              <th>Student</th>
              <th>Class</th>
              <th>Channel</th>
              <th>Memo</th>
              <th class="num">Amount</th>
              <th class="num">Running total</th>
            </tr>
          </thead>
          <tbody>
            @if ($ledger['page'] > 1)
              <tr class="crb-bf">
                <td colspan="6">Brought forward from page {{ $ledger['page'] - 1 }}</td>
                <td class="num">{{ $fmt($ledger['opening']) }}</td>
              </tr>
            @endif
            @foreach ($ledger['days'] as $day)
              @php $d = Carbon::parse($day['date']); @endphp
              <tr class="crb-day">
                <td colspan="5">
                  <span class="crb-day-label">{{ $d->format('l, j M Y') }}<span>{{ $day['count'] }} {{ Str::plural('receipt', $day['count']) }}</span></span>
                </td>
                <td class="num"><span class="crb-day-total">{{ $fmt($day['subtotal']) }}</span></td>
                <td></td>
              </tr>
              @foreach ($day['rows'] as $r)
                <tr class="crb-row {{ $r->channel === 'non_cash' ? 'crb-noncash-row' : '' }}">
                  <td><span class="crb-ref">{{ $r->reference ?: '—' }}</span></td>
                  <td>
                    <div class="crb-student">
                      @if ($r->student_id)
                        <a href="{{ url('students/' . $r->student_id) }}">{{ $r->student_name ?: 'Unnamed student' }}</a>
                      @else
                        <span>Unknown student</span>
                      @endif
                      <small>{{ $r->student_code ?: $r->legacy_code ?: '—' }}</small>
                    </div>
                  </td>
                  <td>{{ $r->class_label }}</td>
                  <td>
                    <span class="crb-chan" style="--crb-c: var(--crb-ch-{{ $r->channel }})"><span class="crb-dot"></span>{{ $r->channel_label }}</span>
                  </td>
                  <td><div class="crb-memo" title="{{ $r->narration }}">{{ $r->memo }}</div></td>
                  <td class="num"><span class="crb-amt">{{ $fmt($r->amount) }}</span></td>
                  <td class="num"><span class="crb-run">{{ $fmt($r->running) }}</span></td>
                </tr>
              @endforeach
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="crb-foot">
        <div class="crb-foot-total">
          @if ($ledger['page'] < $ledger['last_page'])
            Carried forward <strong>{{ $fmt($ledger['closing']) }}</strong> UGX
          @else
            Period total <strong>{{ $fmt($ledger['closing']) }}</strong> UGX
          @endif
        </div>
        @if ($ledger['last_page'] > 1)
          @php
            $cur = $ledger['page']; $last = $ledger['last_page'];
            $pages = collect([1, $cur - 1, $cur, $cur + 1, $last])->filter(fn($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
          @endphp
          <nav class="crb-pager" aria-label="Receipts pages">
            @if ($cur > 1)
              <a href="{{ $pageUrl($cur - 1) }}" aria-label="Previous page"><i class="bx bx-chevron-left"></i></a>
            @else
              <span class="is-disabled"><i class="bx bx-chevron-left"></i></span>
            @endif
            @foreach ($pages as $i => $p)
              @if ($i > 0 && $p - $pages[$i - 1] > 1)
                <span class="is-gap">…</span>
              @endif
              @if ($p === $cur)
                <span class="is-current" aria-current="page">{{ $p }}</span>
              @else
                <a href="{{ $pageUrl($p) }}">{{ $p }}</a>
              @endif
            @endforeach
            @if ($cur < $last)
              <a href="{{ $pageUrl($cur + 1) }}" aria-label="Next page"><i class="bx bx-chevron-right"></i></a>
            @else
              <span class="is-disabled"><i class="bx bx-chevron-right"></i></span>
            @endif
          </nav>
        @endif
      </div>
    @endif
  </div>
</div>

<script>
  (function () {
    var form = document.getElementById('crbFilters');
    if (!form) return;
    var term = document.getElementById('crbTerm');
    var from = document.getElementById('crbFrom');
    var to = document.getElementById('crbTo');

    term.addEventListener('change', function () {
      var custom = term.value === '';
      from.disabled = !custom;
      to.disabled = !custom;
      if (custom) { from.focus(); } else { form.submit(); }
    });
    form.querySelectorAll('[data-autosubmit]').forEach(function (el) {
      el.addEventListener('change', function () { form.submit(); });
    });
    // Channel picked → the non-cash toggle no longer applies.
    form.addEventListener('submit', function () {
      var search = document.getElementById('crbSearch');
      if (search && !search.value.trim()) search.disabled = true;
    });
  })();
</script>
@endsection
