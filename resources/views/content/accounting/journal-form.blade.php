@extends('layouts/contentNavbarLayout')

@section('title', ($entry ? 'Edit ' . $entry->entry_no : 'New journal entry') . ' - Journal')

@php
  $editing = (bool) $entry;
  $action = $editing ? route('accounting.journal.update', $entry->id) : route('accounting.journal.store');
  $back = $editing ? route('accounting.journal.show', $entry->id) : route('accounting.journal');
  $hasCash = count($cashIds) > 0;

  // Which "what happened" choice to start on, and what the simple fields hold.
  $simpleModes = ['out', 'in', 'transfer'];
  $isCash = fn($id) => in_array((int) $id, $cashIds, true);
  $blank = fn($v) => trim((string) ($v ?? '')) === '';
  $num = fn($v) => (float) str_replace([',', ' '], '', (string) ($v ?? ''));
  $filled = array_values(array_filter($lines, fn($l) => !$blank($l['account_id'] ?? null) || !$blank($l['debit'] ?? null) || !$blank($l['credit'] ?? null)));

  $mode = '';
  $sFrom = $sTo = $sAmount = '';
  $oldMode = old('mode');

  if (in_array($oldMode, $simpleModes, true) && $hasCash) {
    $mode = $oldMode;
    $sTo = $lines[0]['account_id'] ?? '';
    $sFrom = $lines[1]['account_id'] ?? '';
    $sAmount = !$blank($lines[0]['debit'] ?? null) ? $lines[0]['debit'] : ($lines[1]['credit'] ?? '');
  } elseif ($oldMode === 'other') {
    $mode = 'other';
  } elseif (count($filled) === 0) {
    $mode = '';
  } elseif (count($filled) === 2 && $hasCash) {
    [$a, $b] = $filled;
    $dr = $num($a['debit'] ?? 0) > 0 && $blank($a['credit'] ?? null) ? $a : ($num($b['debit'] ?? 0) > 0 && $blank($b['credit'] ?? null) ? $b : null);
    $cr = $dr === $a ? $b : ($dr === $b ? $a : null);
    $ok = $dr && $cr && $num($cr['credit'] ?? 0) > 0 && $blank($cr['debit'] ?? null)
      && abs($num($dr['debit']) - $num($cr['credit'])) < 0.005
      && !$blank($dr['account_id'] ?? null) && !$blank($cr['account_id'] ?? null);
    if ($ok) {
      $mode = $isCash($dr['account_id']) && $isCash($cr['account_id']) ? 'transfer'
        : ($isCash($cr['account_id']) ? 'out' : ($isCash($dr['account_id']) ? 'in' : 'other'));
      if ($mode !== 'other') {
        $sTo = $dr['account_id'];
        $sFrom = $cr['account_id'];
        $sAmount = $dr['debit'];
        $lines = [$dr, $cr];
      }
    } else {
      $mode = 'other';
    }
  } else {
    $mode = 'other';
  }
  if (is_numeric($sAmount)) {
    $sAmount = preg_replace('/\.00$/', '', number_format((float) $sAmount, 2));
  }

  // Line errors map onto the simple fields: line 1 is the debit (To), line 2 the credit (From).
  $errTo = $errors->first('lines.0.account_id');
  $errFrom = $errors->first('lines.1.account_id');
  $errAmount = $errors->first('lines.0.debit') ?: $errors->first('lines.1.credit');
  // Grid messages start "Line 1: …"; the simple fields have no line numbers, so drop that prefix.
  $plain = fn($m) => $m ? ucfirst(preg_replace('/^Line \d+:\s*/', '', $m)) : $m;
  [$errTo, $errFrom, $errAmount] = [$plain($errTo), $plain($errFrom), $plain($errAmount)];

  $accJson = json_encode($accounts->map(fn($a) => [
    'id' => $a->id,
    'code' => (string) $a->code,
    'name' => $a->name,
    'type' => $a->type,
    'cash' => in_array($a->id, $cashIds, true),
  ])->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

  $modes = [
    'out' => ['bx-up-arrow-circle', 'Money paid out', 'Bills, salaries, purchases, loan repayments'],
    'in' => ['bx-down-arrow-circle', 'Money received', 'Grants, donations, loans, other income'],
    'transfer' => ['bx-transfer-alt', 'Moved between my accounts', 'Banking cash, withdrawals, mobile money to bank'],
    'other' => ['bx-spreadsheet', 'Something else', 'Split or adjusting entries, for people who know debits and credits'],
  ];
@endphp

@section('page-style')
  @include('content.accounting._journal-styles')
  <style>
    .jnl-back { display: inline-flex; align-items: center; gap: .25rem; font-size: .82rem; font-weight: 600; color: var(--jnl-text-3); text-decoration: none; margin-bottom: .8rem; transition: color 120ms ease; }
    .jnl-back:hover { color: var(--jnl-primary); }
    .jnl-field { min-width: 0; }
    .jnl-field-hint { display: block; font-size: .76rem; color: var(--jnl-text-3); margin-top: .3rem; }

    /* Numbered steps */
    .jnl-step { padding: 1.15rem 1.2rem 1.25rem; margin-bottom: 1rem; }
    .jnl-step-head { display: flex; align-items: flex-start; gap: .7rem; margin-bottom: 1rem; }
    .jnl-step-no { flex: none; width: 26px; height: 26px; border-radius: 50%; display: grid; place-items: center; font-size: .8rem; font-weight: 700; background: var(--jnl-primary-soft); color: var(--jnl-primary); }
    .jnl-step-head h2 { font-size: 1rem; font-weight: 700; margin: 0; color: var(--jnl-text); line-height: 26px; }
    .jnl-step-head p { margin: .1rem 0 0; font-size: .82rem; color: var(--jnl-text-3); }

    .jnl-form[data-mode=""] [data-need-mode] { display: none; }
    .jnl-form:not([data-mode="other"]) [data-show="other"] { display: none; }
    .jnl-form:is([data-mode=""], [data-mode="other"]) [data-show="simple"] { display: none; }
    .jnl-form:not([data-mode="in"]) [data-show="in"] { display: none; }

    /* Step 1: what happened */
    .jnl-modes { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .7rem; }
    .jnl-mode { position: relative; display: flex; align-items: flex-start; gap: .75rem; padding: .85rem .95rem; border: 1px solid var(--jnl-border-strong); border-radius: 12px; background: var(--jnl-surface); cursor: pointer; transition: border-color 150ms ease, background-color 150ms ease, transform 160ms var(--jnl-ease); }
    .jnl-mode:hover { border-color: var(--jnl-primary); }
    .jnl-mode:active { transform: scale(.985); }
    .jnl-mode input { position: absolute; opacity: 0; pointer-events: none; }
    .jnl-mode-icon { flex: none; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; font-size: 1.3rem; background: var(--jnl-surface-2); color: var(--jnl-text-2); transition: background-color 150ms ease, color 150ms ease; }
    .jnl-mode-text { min-width: 0; flex: 1; }
    .jnl-mode-text strong { display: block; font-size: .92rem; color: var(--jnl-text); }
    .jnl-mode-text span { display: block; font-size: .78rem; color: var(--jnl-text-3); margin-top: .1rem; }
    .jnl-mode-check { flex: none; width: 20px; height: 20px; border-radius: 50%; border: 1.5px solid var(--jnl-border-strong); display: grid; place-items: center; font-size: .9rem; color: transparent; transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease; }
    .jnl-mode:has(input:checked) { border-color: var(--jnl-primary); background: var(--jnl-primary-soft); }
    .jnl-mode:has(input:checked) .jnl-mode-icon { background: var(--jnl-primary); color: #fff; }
    .jnl-mode:has(input:checked) .jnl-mode-check { background: var(--jnl-primary); border-color: var(--jnl-primary); color: #fff; }
    .jnl-mode:has(input:focus-visible) { outline: 2px solid var(--jnl-primary); outline-offset: 2px; }
    .jnl-mode:has(input:disabled) { opacity: .5; cursor: not-allowed; }
    .jnl-mode:has(input:disabled):hover { border-color: var(--jnl-border-strong); }
    .jnl-modes-note { margin: .8rem 0 0; font-size: .8rem; color: var(--jnl-text-3); display: flex; gap: .4rem; align-items: flex-start; }
    .jnl-modes-note i { font-size: 1rem; color: var(--jnl-warning); margin-top: .05rem; }

    /* Step 2: details */
    .jnl-details { display: grid; grid-template-columns: 180px 1fr 200px; gap: 1rem; }

    /* Step 3, simple: amount and the two accounts */
    .jnl-amount { max-width: 320px; margin-bottom: 1.1rem; }
    .jnl-amount .jnl-input { height: 48px; font-size: 1.25rem; font-weight: 700; font-family: var(--jnl-mono); font-variant-numeric: tabular-nums; }
    .jnl-flow { display: grid; grid-template-columns: minmax(0, 1fr) 40px minmax(0, 1fr); gap: .8rem; align-items: start; }
    .jnl-flow-arrow { margin-top: 1.95rem; width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; background: var(--jnl-surface-2); color: var(--jnl-text-3); font-size: 1.35rem; border: 1px solid var(--jnl-border); }
    .jnl-flow label { display: flex; align-items: center; gap: .4rem; }
    .jnl-side { font-size: .64rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; padding: .1rem .4rem; border-radius: 5px; cursor: help; }
    .jnl-side.is-cr { color: var(--jnl-credit); background: color-mix(in srgb, var(--jnl-credit) 12%, transparent); }
    .jnl-side.is-dr { color: var(--jnl-debit); background: color-mix(in srgb, var(--jnl-debit) 12%, transparent); }

    .jnl-sentence { margin: 1.15rem 0 0; padding: .75rem .9rem; border-radius: 10px; background: var(--jnl-surface-2); font-size: .9rem; color: var(--jnl-text-2); display: flex; gap: .5rem; align-items: flex-start; }
    .jnl-sentence i { font-size: 1.1rem; margin-top: .05rem; color: var(--jnl-text-3); flex: none; }
    .jnl-sentence.is-ready { background: var(--jnl-success-soft); color: var(--jnl-text); }
    .jnl-sentence.is-ready i { color: var(--jnl-success); }
    .jnl-sentence.is-problem { background: var(--jnl-danger-soft); color: var(--jnl-danger); }
    .jnl-sentence.is-problem i { color: var(--jnl-danger); }
    .jnl-sentence b { font-weight: 700; color: var(--jnl-text); }
    .jnl-sentence.is-problem b { color: inherit; }

    .jnl-preview { margin-top: 1rem; border: 1px solid var(--jnl-border); border-radius: 10px; overflow: hidden; }
    .jnl-preview-cap { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .5rem .85rem; background: var(--jnl-surface-2); font-size: .7rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--jnl-text-3); }
    .jnl-preview-row { display: grid; grid-template-columns: 76px minmax(0, 1fr) auto; gap: .75rem; align-items: center; padding: .55rem .85rem; font-size: .85rem; border-top: 1px solid var(--jnl-border); }
    .jnl-preview-row .acct { color: var(--jnl-text); min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .jnl-preview-row .acct.is-empty { color: var(--jnl-text-3); font-style: italic; }
    .jnl-preview-row .amt { font-family: var(--jnl-mono); font-variant-numeric: tabular-nums; font-weight: 600; color: var(--jnl-text); }
    .jnl-preview-row .side { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
    .jnl-preview-row .side.dr { color: var(--jnl-debit); }
    .jnl-preview-row .side.cr { color: var(--jnl-credit); }
    .jnl-preview-row.is-cr .acct { padding-left: 1.2rem; }

    .jnl-switch { margin-top: .9rem; font-size: .8rem; color: var(--jnl-text-3); }
    .jnl-linkbtn { border: 0; background: none; padding: 0; color: var(--jnl-primary); font-weight: 600; cursor: pointer; font-size: inherit; }
    .jnl-linkbtn:hover { text-decoration: underline; }
    .jnl-fees-note { margin: 0 0 1rem; padding: .6rem .8rem; border-radius: 10px; font-size: .82rem; background: var(--jnl-warning-soft); color: var(--jnl-text-2); display: flex; gap: .45rem; align-items: flex-start; }
    .jnl-fees-note i { color: var(--jnl-warning); font-size: 1.05rem; margin-top: .05rem; }

    /* Step 3, split entry: the full grid */
    .jnl-grid-card { margin-bottom: 1rem; }
    .jnl-grid-intro { padding: 1.15rem 1.2rem .9rem; border-bottom: 1px solid var(--jnl-border); }
    .jnl-grid-intro .jnl-step-head { margin-bottom: 0; }
    .jnl-grid-head, .jnl-row { display: grid; grid-template-columns: minmax(220px, 2.2fr) minmax(160px, 1.6fr) 150px 150px 40px; gap: .6rem; align-items: start; }
    .jnl-grid-head { padding: .6rem 1.1rem; border-bottom: 1px solid var(--jnl-border); background: var(--jnl-surface-2); font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); }
    .jnl-grid-head .is-num { text-align: right; }
    .jnl-grid-head small { display: block; text-transform: none; letter-spacing: 0; font-weight: 500; font-size: .68rem; }
    .jnl-rows { padding: .4rem 0; }
    .jnl-row { padding: .45rem 1.1rem; }
    .jnl-row + .jnl-row { border-top: 1px dashed var(--jnl-border); }
    .jnl-row .jnl-input.is-num { text-align: right; font-family: var(--jnl-mono); font-variant-numeric: tabular-nums; }
    .jnl-row .jnl-err { margin-top: .25rem; }
    .jnl-row-no { display: none; }
    .jnl-remove { width: 38px; height: 38px; display: inline-grid; place-items: center; border: 1px solid transparent; border-radius: 9px; background: none; color: var(--jnl-text-3); font-size: 1.15rem; cursor: pointer; transition: color 120ms ease, background-color 120ms ease, transform 160ms var(--jnl-ease); }
    .jnl-remove:hover { color: var(--jnl-danger); background: var(--jnl-danger-soft); }
    .jnl-remove:active { transform: scale(.94); }
    .jnl-remove[disabled] { opacity: .35; pointer-events: none; }
    .jnl-mobile-label { display: none; }

    .jnl-grid-foot { display: grid; grid-template-columns: minmax(220px, 2.2fr) minmax(160px, 1.6fr) 150px 150px 40px; gap: .6rem; align-items: center; padding: .8rem 1.1rem; border-top: 2px solid var(--jnl-border-strong); background: var(--jnl-surface-2); border-radius: 0 0 14px 14px; }
    .jnl-add { display: inline-flex; align-items: center; gap: .3rem; border: 0; background: none; color: var(--jnl-primary); font-weight: 600; font-size: .85rem; padding: .3rem .2rem; cursor: pointer; border-radius: 6px; }
    .jnl-add:hover { text-decoration: underline; }
    .jnl-add[disabled] { color: var(--jnl-text-3); text-decoration: none; cursor: not-allowed; }
    .jnl-total { text-align: right; font-family: var(--jnl-mono); font-variant-numeric: tabular-nums; font-weight: 700; color: var(--jnl-text); font-size: .95rem; padding-right: .7rem; }
    .jnl-total small { display: block; font-family: inherit; font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); }
    .jnl-balance { justify-self: start; display: inline-flex; align-items: center; gap: .35rem; font-size: .8rem; font-weight: 600; padding: .3rem .65rem; border-radius: 999px; transition: background-color 150ms ease, color 150ms ease; }
    .jnl-balance.is-ok { background: var(--jnl-success-soft); color: var(--jnl-success); }
    .jnl-balance.is-off { background: var(--jnl-danger-soft); color: var(--jnl-danger); }
    .jnl-balance.is-empty { background: var(--jnl-surface); color: var(--jnl-text-3); border: 1px solid var(--jnl-border); }

    .jnl-actions { display: flex; align-items: center; justify-content: flex-end; gap: .6rem; flex-wrap: wrap; }
    .jnl-actions-note { margin-right: auto; font-size: .8rem; color: var(--jnl-text-3); max-width: 52ch; }

    @media (max-width: 991.98px) {
      .jnl-details { grid-template-columns: 1fr 1fr; }
      .jnl-details .f-memo { grid-column: 1 / -1; grid-row: 2; }
    }
    @media (max-width: 767.98px) {
      .jnl-step { padding: 1rem; }
      .jnl-modes { grid-template-columns: 1fr; }
      .jnl-details { grid-template-columns: 1fr; }
      .jnl-details .f-memo { grid-row: auto; }
      .jnl-amount { max-width: none; }
      .jnl-flow { grid-template-columns: 1fr; gap: .4rem; }
      .jnl-flow-arrow { margin: 0 auto; transform: rotate(90deg); width: 34px; height: 34px; font-size: 1.2rem; }
      .jnl-preview-row { grid-template-columns: 58px minmax(0, 1fr) auto; gap: .5rem; }
      .jnl-preview-row.is-cr .acct { padding-left: .6rem; }
      .jnl-grid-intro { padding: 1rem; }
      .jnl-grid-head { display: none; }
      .jnl-row { grid-template-columns: 1fr 1fr; gap: .5rem; padding: .85rem 1rem; position: relative; }
      .jnl-row + .jnl-row { border-top: 1px solid var(--jnl-border); }
      .jnl-row .c-acct, .jnl-row .c-memo { grid-column: 1 / -1; }
      .jnl-row .c-acct { padding-right: 2.6rem; }
      .jnl-row .c-rm { position: absolute; top: .85rem; right: .6rem; }
      .jnl-mobile-label { display: block; font-size: .68rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); margin-bottom: .2rem; }
      .jnl-row-no { display: inline; }
      .jnl-grid-foot { grid-template-columns: 1fr 1fr; padding: .85rem 1rem; }
      .jnl-grid-foot .c-add { grid-column: 1 / -1; }
      .jnl-grid-foot .c-bal { grid-column: 1 / -1; grid-row: 2; }
      .jnl-grid-foot .c-rm { display: none; }
      .jnl-total { text-align: left; padding: 0; }
      .jnl-actions { flex-direction: column-reverse; align-items: stretch; }
      .jnl-actions .sp-button { width: 100%; justify-content: center; }
      .jnl-actions-note { margin: .4rem 0 0; text-align: center; }
    }
    @media (prefers-reduced-motion: reduce) {
      .jnl-mode, .jnl-mode:active { transition: none; transform: none; }
    }

    body[data-theme="dark"] .jnl .jnl-mode { background: rgba(15, 23, 42, .45); }
    body[data-theme="dark"] .jnl .jnl-mode:has(input:checked) { background: var(--jnl-primary-soft); }
    body[data-theme="dark"] .jnl .jnl-mode:has(input:checked) .jnl-mode-icon,
    body[data-theme="dark"] .jnl .jnl-mode:has(input:checked) .jnl-mode-check { color: #0B1220; }
  </style>
@endsection

@section('content')
<div class="jnl sp-page jnl-hub">
  <a href="{{ $back }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> {{ $editing ? $entry->entry_no : 'Journal' }}</a>

  <x-sp.page-header :eyebrow="$editing ? 'Edit draft' : 'New journal entry'" lede="Tell us what happened and how much. We write the debits and credits for you.">
    <x-slot:heading><span class="jnl-no">{{ $nextNo }}</span>@if (!$editing) <span class="jnl-tag">Next number</span>@endif</x-slot:heading>
  </x-sp.page-header>

  @include('content.accounting._help', [
    'id' => 'journal-form',
    'open' => false,
    'title' => 'How this form works',
    'intro' => 'Start by choosing <strong>what happened</strong>: money paid out, money received, or money moved between your own accounts. Then enter the date, a short description and the amount, and pick the two accounts. The form turns that into a correct entry and shows you how it will appear in the books. Choose <strong>Something else</strong> only for entries that touch more than two accounts or don’t involve cash.',
    'steps' => [
      ['Save or post?', ['<strong>Save draft</strong> if you’re not sure yet or need someone to check it. Drafts change no balances.', '<strong>Save &amp; post</strong> when the figures are right. Posted entries are locked; mistakes are fixed by reversing.']],
      ['Picking accounts', ['The lists show account code and name, e.g. <em>5300 · Utilities</em>, grouped by what kind of account it is.', 'Only accounts that take entries are listed. Group accounts that just add up others can’t be picked.', 'If an account is missing, add it in the <a href="'.route('accounting.chart-of-accounts').'">Chart of accounts</a> first.']],
    ],
    'cheatsheet' => true,
    'examples' => [
      ['Paid the electricity bill from the bank', [['5300 Utilities', 150000, 0], ['1020 Bank account', 0, 150000]]],
      ['Bought chairs with cash', [['1520 Furniture and equipment', 480000, 0], ['1010 Cash on hand', 0, 480000]]],
      ['Banked cash from the office', [['1020 Bank account', 2000000, 0], ['1010 Cash on hand', 0, 2000000]]],
      ['Received a loan into the bank', [['1020 Bank account', 5000000, 0], ['2400 Loans', 0, 5000000]]],
    ],
    'tip' => 'In a split entry, ask “where did the money go?” That account is the <b class="dr">debit</b>. “Where did it come from?” That one is the <b class="cr">credit</b>.',
  ])

  @if ($errors->has('entry') || $errors->has('lines'))
    <div class="jnl-flash is-error" role="alert"><i class="bx bx-error-circle"></i><div>{{ $errors->first('entry') ?: $errors->first('lines') }}</div></div>
  @elseif ($errors->any())
    <div class="jnl-flash is-error" role="alert"><i class="bx bx-error-circle"></i><div>Some fields need attention. They're marked below.</div></div>
  @endif

  @if ($accounts->isEmpty())
    <div class="jnl-card jnl-empty">
      <div class="jnl-empty-icon"><i class="bx bx-sitemap"></i></div>
      <h2>No accounts to post to</h2>
      <p>Set up the chart of accounts first. Entries can only use active accounts that have no sub-accounts.</p>
      <a href="{{ route('accounting.chart-of-accounts') }}" class="sp-button sp-go">Open chart of accounts</a>
    </div>
  @else
  <form method="POST" action="{{ $action }}" id="jnl-form" class="jnl-form" data-mode="{{ $mode }}" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    {{-- 1 · What happened? --}}
    <fieldset class="jnl-card jnl-step" style="min-width:0">
      <div class="jnl-step-head">
        <span class="jnl-step-no">1</span>
        <div>
          <legend class="h2 jnl-step-legend" style="float:none;width:auto;margin:0;font-size:1rem;font-weight:700;line-height:26px;color:var(--jnl-text)">What happened?</legend>
          <p>Pick the one that fits best. You can change it later.</p>
        </div>
      </div>
      <div class="jnl-modes">
        @foreach ($modes as $key => [$icon, $label, $hint])
          @php $disabled = $key !== 'other' && !$hasCash; @endphp
          <label class="jnl-mode">
            <input type="radio" name="mode" value="{{ $key }}" @checked($mode === $key) @disabled($disabled)>
            <span class="jnl-mode-icon"><i class="bx {{ $icon }}"></i></span>
            <span class="jnl-mode-text"><strong>{{ $label }}</strong><span>{{ $hint }}</span></span>
            <span class="jnl-mode-check" aria-hidden="true"><i class="bx bx-check"></i></span>
          </label>
        @endforeach
      </div>
      @if (!$hasCash)
        <p class="jnl-modes-note"><i class="bx bx-info-circle"></i><span>The first three need a cash, bank or mobile money account. Add one under <strong>1000 · Cash and bank</strong> in the <a href="{{ route('accounting.chart-of-accounts') }}">chart of accounts</a>, or use a split entry.</span></p>
      @endif
    </fieldset>

    {{-- 2 · Details --}}
    <section class="jnl-card jnl-step" data-need-mode aria-labelledby="s2-title">
      <div class="jnl-step-head">
        <span class="jnl-step-no">2</span>
        <div><h2 id="s2-title">When, and what for?</h2><p>A description anyone reading the books later will understand.</p></div>
      </div>
      <div class="jnl-details">
        <div class="jnl-field">
          <label for="f-date">Date<span class="jnl-req">*</span></label>
          <input id="f-date" type="date" name="entry_date" class="jnl-input @error('entry_date') is-invalid @enderror" value="{{ old('entry_date', $entry?->entry_date?->toDateString() ?? now()->toDateString()) }}" required>
          @error('entry_date')<div class="jnl-err">{{ $message }}</div>@enderror
        </div>
        <div class="jnl-field f-memo">
          <label for="f-memo">Description<span class="jnl-req">*</span></label>
          <input id="f-memo" type="text" name="memo" class="jnl-input @error('memo') is-invalid @enderror" value="{{ old('memo', $entry?->memo) }}" maxlength="255" placeholder="e.g. Paid November electricity bill" required>
          @error('memo')<div class="jnl-err">{{ $message }}</div>@enderror
        </div>
        <div class="jnl-field">
          <label for="f-ref">Reference <span class="jnl-field-opt" style="font-weight:400;color:var(--jnl-text-3)">(optional)</span></label>
          <input id="f-ref" type="text" name="reference" class="jnl-input @error('reference') is-invalid @enderror" value="{{ old('reference', $entry?->reference) }}" maxlength="60" placeholder="Receipt, invoice or cheque no.">
          @error('reference')<div class="jnl-err">{{ $message }}</div>@enderror
        </div>
      </div>
    </section>

    {{-- 3 · Amount and accounts (simple choices) --}}
    <section class="jnl-card jnl-step" data-show="simple" aria-labelledby="s3-title">
      <div class="jnl-step-head">
        <span class="jnl-step-no">3</span>
        <div><h2 id="s3-title">How much, and which accounts?</h2><p id="s3-sub">Where the money came from and where it went.</p></div>
      </div>

      <p class="jnl-fees-note" data-show="in"><i class="bx bx-info-circle"></i><span>Student fees? Record those on the student’s profile so their balance updates. Use this for other money the school receives.</span></p>

      <div class="jnl-field jnl-amount">
        <label for="s-amount">Amount<span class="jnl-req">*</span></label>
        <input id="s-amount" type="text" inputmode="decimal" class="jnl-input {{ $errAmount ? 'is-invalid' : '' }}" value="{{ $sAmount }}" maxlength="20" placeholder="0" autocomplete="off">
        @if ($errAmount)<div class="jnl-err">{{ $errAmount }}</div>@endif
      </div>

      <div class="jnl-flow">
        <div class="jnl-field">
          <label for="s-from"><span data-l="from">Paid from</span><span class="jnl-side is-cr" title="The account money leaves is credited">Credit</span><span class="jnl-req">*</span></label>
          <select id="s-from" class="jnl-input {{ $errFrom ? 'is-invalid' : '' }}" data-initial="{{ $sFrom }}"></select>
          <span class="jnl-field-hint" data-l="from-hint">The cash, bank or mobile money account the money left.</span>
          @if ($errFrom)<div class="jnl-err">{{ $errFrom }}</div>@endif
        </div>
        <div class="jnl-flow-arrow" aria-hidden="true"><i class="bx bx-right-arrow-alt"></i></div>
        <div class="jnl-field">
          <label for="s-to"><span data-l="to">Paid for</span><span class="jnl-side is-dr" title="The account money goes to is debited">Debit</span><span class="jnl-req">*</span></label>
          <select id="s-to" class="jnl-input {{ $errTo ? 'is-invalid' : '' }}" data-initial="{{ $sTo }}"></select>
          <span class="jnl-field-hint" data-l="to-hint">What the money was spent on.</span>
          @if ($errTo)<div class="jnl-err">{{ $errTo }}</div>@endif
        </div>
      </div>

      <div class="jnl-sentence" id="s-sentence" role="status" aria-live="polite"><i class="bx bx-info-circle"></i><span></span></div>

      <div class="jnl-preview" aria-label="How the books will show it">
        <div class="jnl-preview-cap"><span>How the books will show it</span><span>Amount</span></div>
        <div class="jnl-preview-row"><span class="side dr">Debit</span><span class="acct" id="p-to"></span><span class="amt" data-p-amt></span></div>
        <div class="jnl-preview-row is-cr"><span class="side cr">Credit</span><span class="acct" id="p-from"></span><span class="amt" data-p-amt></span></div>
      </div>

      <p class="jnl-switch">More than two accounts, or no cash involved? <button type="button" class="jnl-linkbtn" data-goto-other>Use a split entry instead</button></p>
    </section>

    {{-- 3 · Split entry (something else) --}}
    <section class="jnl-card jnl-grid-card" data-show="other" aria-labelledby="s3o-title">
      <div class="jnl-grid-intro">
        <div class="jnl-step-head">
          <span class="jnl-step-no">3</span>
          <div><h2 id="s3o-title">Entry lines</h2><p>One line per account. Put each amount under <strong>Debit</strong> (where money or value went) or <strong>Credit</strong> (where it came from), never both. Both columns must add up to the same total.</p></div>
        </div>
      </div>
      <div class="jnl-grid-head" aria-hidden="true">
        <span>Account</span>
        <span>Line note</span>
        <span class="is-num">Debit<small>money went to</small></span>
        <span class="is-num">Credit<small>money came from</small></span>
        <span></span>
      </div>

      <div class="jnl-rows" id="jnl-rows">
        @foreach ($lines as $i => $line)
          <div class="jnl-row" data-row>
            <div class="c-acct">
              <label class="jnl-mobile-label">Account <span class="jnl-row-no" data-no>{{ $i + 1 }}</span></label>
              <select name="lines[{{ $i }}][account_id]" data-f="account_id" class="jnl-input {{ $errors->has("lines.$i.account_id") ? 'is-invalid' : '' }}" aria-label="Account, line {{ $i + 1 }}">
                <option value="">Choose an account…</option>
                @foreach ($types as $type => $typeLabel)
                  @if (isset($groups[$type]))
                    <optgroup label="{{ $typeLabel }}">
                      @foreach ($groups[$type] as $a)
                        <option value="{{ $a->id }}" @selected((string) ($line['account_id'] ?? '') === (string) $a->id)>{{ $a->code }} · {{ $a->name }}</option>
                      @endforeach
                    </optgroup>
                  @endif
                @endforeach
              </select>
              @if ($errors->has("lines.$i.account_id"))<div class="jnl-err">{{ $errors->first("lines.$i.account_id") }}</div>@endif
            </div>
            <div class="c-memo">
              <label class="jnl-mobile-label">Line note</label>
              <input type="text" name="lines[{{ $i }}][memo]" data-f="memo" class="jnl-input" value="{{ $line['memo'] ?? '' }}" maxlength="255" placeholder="Optional" aria-label="Line note, line {{ $i + 1 }}">
            </div>
            <div class="c-dr">
              <label class="jnl-mobile-label">Debit</label>
              <input type="text" inputmode="decimal" name="lines[{{ $i }}][debit]" data-f="debit" class="jnl-input is-num {{ $errors->has("lines.$i.debit") ? 'is-invalid' : '' }}" value="{{ $line['debit'] ?? '' }}" maxlength="20" placeholder="0.00" autocomplete="off" aria-label="Debit, line {{ $i + 1 }}">
              @if ($errors->has("lines.$i.debit"))<div class="jnl-err">{{ $errors->first("lines.$i.debit") }}</div>@endif
            </div>
            <div class="c-cr">
              <label class="jnl-mobile-label">Credit</label>
              <input type="text" inputmode="decimal" name="lines[{{ $i }}][credit]" data-f="credit" class="jnl-input is-num {{ $errors->has("lines.$i.credit") ? 'is-invalid' : '' }}" value="{{ $line['credit'] ?? '' }}" maxlength="20" placeholder="0.00" autocomplete="off" aria-label="Credit, line {{ $i + 1 }}">
              @if ($errors->has("lines.$i.credit"))<div class="jnl-err">{{ $errors->first("lines.$i.credit") }}</div>@endif
            </div>
            <div class="c-rm">
              <button type="button" class="jnl-remove" data-remove aria-label="Remove line {{ $i + 1 }}" title="Remove line"><i class="bx bx-x"></i></button>
            </div>
          </div>
        @endforeach
      </div>

      <div class="jnl-grid-foot">
        <div class="c-add"><button type="button" class="jnl-add" id="jnl-add"><i class="bx bx-plus"></i> Add line</button></div>
        <div class="c-bal"><span class="jnl-balance is-empty" id="jnl-balance" role="status" aria-live="polite"><i class="bx bx-minus-circle"></i> <span>Enter amounts</span></span></div>
        <div class="jnl-total"><small>Debits</small><span id="jnl-tdr">0.00</span></div>
        <div class="jnl-total"><small>Credits</small><span id="jnl-tcr">0.00</span></div>
        <div class="c-rm"></div>
      </div>
    </section>

    <div class="jnl-actions" data-need-mode>
      <span class="jnl-actions-note">A draft doesn't touch any balance. Posting locks the entry; to undo it later you reverse it.</span>
      <a href="{{ $back }}" class="sp-button sp-quiet">Cancel</a>
      <button type="submit" name="action" value="draft" class="sp-button sp-quiet"><i class="bx bx-save"></i> Save draft</button>
      <button type="submit" name="action" value="post" class="sp-button sp-go" id="jnl-post" data-sp-confirm="Posted entries are locked and can only be reversed." data-sp-confirm-level="strong" data-sp-confirm-title="Post this entry to the ledger?" data-sp-confirm-button="Post entry" disabled><i class="bx bx-check-shield"></i> Save &amp; post</button>
    </div>
  </form>
  <script type="application/json" id="jnl-accounts">{!! $accJson !!}</script>
  @endif
</div>
@endsection

@section('page-script')
<script>
  (function () {
    var form = document.getElementById('jnl-form');
    if (!form) return;
    var rows = document.getElementById('jnl-rows');
    var addBtn = document.getElementById('jnl-add');
    var postBtn = document.getElementById('jnl-post');
    var bal = document.getElementById('jnl-balance');
    var tdr = document.getElementById('jnl-tdr');
    var tcr = document.getElementById('jnl-tcr');
    var MAX = 60, MIN = 2;
    var nf = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    var ACC = JSON.parse(document.getElementById('jnl-accounts').textContent || '[]');
    var byId = {}; ACC.forEach(function (a) { byId[String(a.id)] = a; });
    var sAmount = document.getElementById('s-amount');
    var sFrom = document.getElementById('s-from');
    var sTo = document.getElementById('s-to');
    var sentence = document.getElementById('s-sentence');
    var memo = document.getElementById('f-memo');
    var SIMPLE = { out: 1, 'in': 1, transfer: 1 };

    var TYPE_LABEL = {
      asset: 'Assets · things the school owns',
      liability: 'Liabilities · money the school owes',
      equity: 'Equity · the school’s own funds',
      income: 'Income · money the school earns',
      expense: 'Expenses · costs of running the school'
    };
    var COPY = {
      out: {
        sub: 'Which account paid, and what the money was for.',
        from: 'Paid from', fromHint: 'The cash, bank or mobile money account the money left.',
        to: 'Paid for', toHint: 'What the money was spent on, e.g. utilities, salaries, equipment.',
        memo: 'e.g. Paid November electricity bill'
      },
      'in': {
        sub: 'Where the money came from, and which account it landed in.',
        from: 'Where it came from', fromHint: 'The kind of income, or who lent or gave it.',
        to: 'Received into', toHint: 'The cash, bank or mobile money account it landed in.',
        memo: 'e.g. Grant received from the parents’ association'
      },
      transfer: {
        sub: 'The two accounts the money moved between. Nothing was earned or spent.',
        from: 'Moved from', fromHint: 'The account the money left.',
        to: 'Moved to', toHint: 'The account the money arrived in.',
        memo: 'e.g. Banked Friday’s cash collections'
      },
      other: { memo: 'e.g. Correcting a wrong posting from October' }
    };

    function cents(v) {
      var s = String(v || '').replace(/[,\s]/g, '');
      if (!/^\d*\.?\d*$/.test(s) || s === '' || s === '.') return 0;
      return Math.round(parseFloat(s) * 100);
    }
    function fmt(c) { return nf.format(c / 100); }
    function label(a) { return a.code + ' · ' + a.name; }
    function mode() { return form.dataset.mode || ''; }
    function isSimple() { return !!SIMPLE[mode()]; }

    /* ---------- account lists for the simple selects ---------- */
    function cashGroup() { return [{ label: 'Cash, bank and mobile money', items: ACC.filter(function (a) { return a.cash; }) }]; }
    function nonCash(order) {
      return order.map(function (t) {
        return { label: TYPE_LABEL[t] || t, items: ACC.filter(function (a) { return !a.cash && a.type === t; }) };
      }).filter(function (g) { return g.items.length; });
    }
    function lists(m) {
      if (m === 'out') return { from: cashGroup(), to: nonCash(['expense', 'asset', 'liability', 'equity', 'income']) };
      if (m === 'in') return { from: nonCash(['income', 'liability', 'equity', 'asset', 'expense']), to: cashGroup() };
      return { from: cashGroup(), to: cashGroup() };
    }
    function fill(select, groups, keep) {
      select.innerHTML = '';
      var ph = document.createElement('option'); ph.value = ''; ph.textContent = 'Choose an account…';
      select.appendChild(ph);
      var found = false;
      groups.forEach(function (g) {
        var og = document.createElement('optgroup'); og.label = g.label;
        g.items.forEach(function (a) {
          var o = document.createElement('option'); o.value = a.id; o.textContent = label(a);
          if (String(a.id) === String(keep)) { o.selected = true; found = true; }
          og.appendChild(o);
        });
        select.appendChild(og);
      });
      return found || !keep;
    }

    /* ---------- the grid (source of truth for what gets posted) ---------- */
    function reindex() {
      var all = rows.querySelectorAll('[data-row]');
      all.forEach(function (row, i) {
        row.querySelectorAll('[data-f]').forEach(function (el) {
          el.name = 'lines[' + i + '][' + el.dataset.f + ']';
          var lbl = el.getAttribute('aria-label');
          if (lbl) el.setAttribute('aria-label', lbl.replace(/line \d+$/, 'line ' + (i + 1)));
        });
        var no = row.querySelector('[data-no]'); if (no) no.textContent = i + 1;
        var rm = row.querySelector('[data-remove]');
        rm.disabled = all.length <= MIN;
        rm.setAttribute('aria-label', 'Remove line ' + (i + 1));
      });
      addBtn.disabled = all.length >= MAX;
    }

    function simpleState() {
      var amt = cents(sAmount.value), from = sFrom.value, to = sTo.value;
      return { amt: amt, from: from, to: to, ok: amt > 0 && from && to && from !== to };
    }

    function totals() {
      var dr = 0, cr = 0;
      rows.querySelectorAll('[data-row]').forEach(function (row) {
        dr += cents(row.querySelector('[data-f=debit]').value);
        cr += cents(row.querySelector('[data-f=credit]').value);
      });
      tdr.textContent = fmt(dr);
      tcr.textContent = fmt(cr);
      var icon = bal.querySelector('i'), text = bal.querySelector('span');
      if (dr === 0 && cr === 0) {
        bal.className = 'jnl-balance is-empty'; icon.className = 'bx bx-minus-circle'; text.textContent = 'Enter amounts';
      } else if (dr === cr) {
        bal.className = 'jnl-balance is-ok'; icon.className = 'bx bx-check-circle'; text.textContent = 'Balanced';
      } else {
        bal.className = 'jnl-balance is-off'; icon.className = 'bx bx-error-circle';
        text.textContent = (dr > cr ? 'Credits short by ' : 'Debits short by ') + fmt(Math.abs(dr - cr));
      }
      var ready = dr > 0 && dr === cr;
      if (isSimple()) ready = ready && simpleState().ok;
      if (!mode()) ready = false;
      postBtn.disabled = !ready;
    }

    function blankRow(row) {
      row.querySelectorAll('[data-f]').forEach(function (el) {
        if (el.tagName === 'SELECT') el.selectedIndex = 0; else el.value = '';
        el.classList.remove('is-invalid');
      });
      row.querySelectorAll('.jnl-err').forEach(function (e) { e.remove(); });
    }

    function addRow(focus) {
      var all = rows.querySelectorAll('[data-row]');
      if (all.length >= MAX) return;
      var clone = all[all.length - 1].cloneNode(true);
      blankRow(clone);
      rows.appendChild(clone);
      reindex(); totals();
      if (focus) clone.querySelector('select').focus();
      return clone;
    }

    function setRow(row, acct, dr, cr) {
      row.querySelector('[data-f=account_id]').value = acct || '';
      row.querySelector('[data-f=debit]').value = dr;
      row.querySelector('[data-f=credit]').value = cr;
    }

    /* Write the simple fields into exactly two grid lines: line 1 debit (To), line 2 credit (From). */
    function syncToGrid() {
      if (!isSimple()) return;
      var all = rows.querySelectorAll('[data-row]');
      for (var i = all.length - 1; i >= 2; i--) all[i].remove();
      while (rows.querySelectorAll('[data-row]').length < 2) addRow(false);
      all = rows.querySelectorAll('[data-row]');
      var s = simpleState();
      var amt = s.amt ? (s.amt / 100).toFixed(2).replace(/\.00$/, '') : '';
      setRow(all[0], s.to, amt, '');
      setRow(all[1], s.from, '', amt);
      reindex(); totals();
      describe();
    }

    /* Read the grid back if it is a plain two-line entry. */
    function readGrid() {
      var filled = [];
      rows.querySelectorAll('[data-row]').forEach(function (row) {
        var a = row.querySelector('[data-f=account_id]').value;
        var d = cents(row.querySelector('[data-f=debit]').value);
        var c = cents(row.querySelector('[data-f=credit]').value);
        if (a || d || c) filled.push({ a: a, d: d, c: c });
      });
      if (!filled.length) return { empty: true };
      if (filled.length !== 2) return null;
      var dr = filled.find(function (l) { return l.d > 0 && !l.c; });
      var cr = filled.find(function (l) { return l.c > 0 && !l.d; });
      if (!dr || !cr || dr === cr || dr.d !== cr.c) return null;
      return { to: dr.a, from: cr.a, amt: dr.d };
    }

    function inList(groups, id) {
      return !id || groups.some(function (g) { return g.items.some(function (a) { return String(a.id) === String(id); }); });
    }

    function applyCopy(m) {
      var c = COPY[m] || {};
      memo.placeholder = c.memo || COPY.out.memo;
      if (!SIMPLE[m]) return;
      document.getElementById('s3-sub').textContent = c.sub;
      form.querySelector('[data-l=from]').textContent = c.from;
      form.querySelector('[data-l=from-hint]').textContent = c.fromHint;
      form.querySelector('[data-l=to]').textContent = c.to;
      form.querySelector('[data-l=to-hint]').textContent = c.toHint;
    }

    function describe() {
      if (!isSimple()) return;
      var s = simpleState(), m = mode();
      var from = byId[s.from], to = byId[s.to];
      var icon = sentence.querySelector('i'), text = sentence.querySelector('span');
      var amtTxt = s.amt ? fmt(s.amt) : '—';
      form.querySelectorAll('[data-p-amt]').forEach(function (el) { el.textContent = amtTxt; });
      var pTo = document.getElementById('p-to'), pFrom = document.getElementById('p-from');
      pTo.textContent = to ? label(to) : 'Not chosen yet'; pTo.classList.toggle('is-empty', !to);
      pFrom.textContent = from ? label(from) : 'Not chosen yet'; pFrom.classList.toggle('is-empty', !from);

      function esc(t) { var d = document.createElement('span'); d.textContent = t; return d.innerHTML; }
      if (s.from && s.to && s.from === s.to) {
        sentence.className = 'jnl-sentence is-problem'; icon.className = 'bx bx-error-circle';
        text.textContent = 'Pick two different accounts. Money can’t move from an account into itself.';
        return;
      }
      var missing = [];
      if (!s.amt) missing.push('the amount');
      if (!s.from) missing.push(m === 'in' ? 'where it came from' : 'the account it left');
      if (!s.to) missing.push(m === 'out' ? 'what it was for' : 'the account it went into');
      if (missing.length) {
        sentence.className = 'jnl-sentence'; icon.className = 'bx bx-info-circle';
        text.textContent = 'Still needed: ' + missing.join(', ') + '.';
        return;
      }
      var A = '<b>' + esc(fmt(s.amt)) + '</b>', F = '<b>' + esc(from.name) + '</b>', T = '<b>' + esc(to.name) + '</b>';
      var html = m === 'out' ? 'Paying ' + A + ' out of ' + F + ' for ' + T + '.'
        : m === 'in' ? 'Receiving ' + A + ' into ' + T + ' from ' + F + '.'
        : 'Moving ' + A + ' from ' + F + ' to ' + T + '.';
      sentence.className = 'jnl-sentence is-ready'; icon.className = 'bx bx-check-circle';
      text.innerHTML = html;
    }

    function setMode(next, prev, force) {
      if (SIMPLE[next]) {
        var L = lists(next);
        var keepFrom = sFrom.value, keepTo = sTo.value, keepAmt = sAmount.value;
        if (prev === 'other' || prev === '') {
          var g = readGrid();
          if (g === null || (g && !g.empty && (!inList(L.from, g.from) || !inList(L.to, g.to)))) {
            if (prev === 'other' && !force) {
              window.spConfirm({ title: 'Clear the split lines?', message: 'Your split-entry lines don’t fit this choice and will be cleared.', confirmText: 'Clear and switch' })
                .then(function (ok) {
                  if (!ok) return;
                  form.querySelector('input[name=mode][value="' + next + '"]').checked = true;
                  if (setMode(next, prev, true)) current = next;
                });
              return false;
            }
            keepFrom = keepTo = keepAmt = '';
          } else if (g && !g.empty) {
            keepFrom = g.from; keepTo = g.to; keepAmt = g.amt ? nf.format(g.amt / 100).replace(/\.00$/, '') : '';
          }
        }
        form.dataset.mode = next;
        fill(sFrom, L.from, keepFrom);
        fill(sTo, L.to, keepTo);
        sAmount.value = keepAmt;
        applyCopy(next);
        syncToGrid();
      } else {
        form.dataset.mode = next;
        applyCopy(next);
        reindex(); totals();
      }
      return true;
    }

    /* ---------- events ---------- */
    var current = mode();
    form.querySelectorAll('input[name=mode]').forEach(function (r) {
      r.addEventListener('change', function () {
        if (!r.checked) return;
        if (setMode(r.value, current)) current = r.value;
        else form.querySelector('input[name=mode][value="' + current + '"]').checked = true;
      });
    });
    var gotoOther = form.querySelector('[data-goto-other]');
    gotoOther.addEventListener('click', function () {
      var r = form.querySelector('input[name=mode][value=other]');
      r.checked = true; setMode('other', current); current = 'other';
      var first = rows.querySelector('select'); if (first) first.focus();
    });

    sAmount.addEventListener('input', function () { sAmount.classList.remove('is-invalid'); syncToGrid(); });
    sAmount.addEventListener('blur', function () {
      if (sAmount.value.trim() === '') return;
      var c = cents(sAmount.value);
      sAmount.value = c ? nf.format(c / 100).replace(/\.00$/, '') : '';
      syncToGrid();
    });
    [sFrom, sTo].forEach(function (s) { s.addEventListener('change', function () { s.classList.remove('is-invalid'); syncToGrid(); }); });

    rows.addEventListener('input', function (e) {
      var el = e.target, f = el.dataset.f;
      if (f === 'debit' || f === 'credit') {
        if (el.value.trim() !== '') {
          var other = el.closest('[data-row]').querySelector('[data-f=' + (f === 'debit' ? 'credit' : 'debit') + ']');
          other.value = '';
          other.classList.remove('is-invalid');
        }
        el.classList.remove('is-invalid');
        totals();
      }
    });
    rows.addEventListener('change', function (e) {
      if (e.target.dataset.f === 'account_id') e.target.classList.remove('is-invalid');
    });
    rows.addEventListener('blur', function (e) {
      var el = e.target, f = el.dataset && el.dataset.f;
      if ((f === 'debit' || f === 'credit') && el.value.trim() !== '') {
        var c = cents(el.value);
        el.value = c ? (c / 100).toFixed(2).replace(/\.00$/, '') : '';
        totals();
      }
    }, true);
    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-remove]');
      if (!btn || btn.disabled) return;
      btn.closest('[data-row]').remove();
      reindex(); totals();
    });
    rows.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
      e.preventDefault();
      var row = e.target.closest('[data-row]');
      if (!row.nextElementSibling) addRow(true);
      else row.nextElementSibling.querySelector('select').focus();
    });
    addBtn.addEventListener('click', function () { addRow(true); });

    form.addEventListener('submit', function (e) {
      if (isSimple()) syncToGrid();
      setTimeout(function () { form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; }); }, 0);
    });

    /* ---------- start ---------- */
    if (isSimple()) {
      var L0 = lists(mode());
      fill(sFrom, L0.from, sFrom.dataset.initial);
      fill(sTo, L0.to, sTo.dataset.initial);
      applyCopy(mode());
      syncToGrid();
    } else {
      fill(sFrom, cashGroup(), ''); fill(sTo, cashGroup(), '');
      applyCopy(mode());
      reindex(); totals();
    }
  })();
</script>
@endsection
