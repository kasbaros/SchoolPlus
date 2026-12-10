@php
  use Carbon\Carbon;
  use App\Models\Term;

  /*
   * Everything shown on this statement is worked out here from the ledger
   * rows the controller passes in ($statementData), so the figures always
   * add up on the page. The balance from the fees service ($currentBalance)
   * is only used to flag a mismatch to staff.
   */

  // The term being printed comes from the controller (?term= checked against
  // the student's school, otherwise the current term). Fall back to the first
  // ledger row's term only if the controller found none.
  $printTerm = $term ?? null;
  if (!$printTerm && $statementData->isNotEmpty()) {
    $printTerm = Term::withoutGlobalScopes()
      ->where('school_id', $student->school_id)
      ->find($statementData->first()->term_id);
  }

  $termOptions ??= Term::withoutGlobalScopes()
    ->where('school_id', $student->school_id)
    ->orderByDesc('start_date')
    ->get(['id', 'type', 'academic_year', 'is_current']);

  $termLabel = $printTerm ? trim($printTerm->type . ' ' . $printTerm->academic_year) : 'No term';
  $termStart = $printTerm && $printTerm->start_date ? Carbon::parse($printTerm->start_date) : null;
  $termEnd = $printTerm && $printTerm->end_date ? Carbon::parse($printTerm->end_date) : null;

  // Class: "S3", or "S3 - East" when the class has a real name.
  $class = $student->class;
  $classLabel = '—';
  if ($class) {
    $className = trim((string) $class->name);
    $classLabel = trim((string) $class->level_name);
    if ($className !== '' && strcasecmp($className, 'N/A') !== 0) {
      $classLabel = $classLabel !== '' ? "{$classLabel} - {$className}" : $className;
    }
    $classLabel = $classLabel !== '' ? $classLabel : '—';
  }

  $studentName = trim(implode(' ', array_filter([
    $student->first_name, $student->surname, $student->other_name,
  ])));

  // School monogram from the first letters of its first two words.
  $schoolWords = preg_split('/\s+/', trim((string) $school->name)) ?: [];
  $monogram = strtoupper(implode('', array_map(
    fn ($w) => mb_substr($w, 0, 1),
    array_slice(array_values(array_filter($schoolWords, fn ($w) => preg_match('/^\pL/u', $w))), 0, 2)
  ))) ?: 'S';

  // Ledger: brought-forward rows become the opening balance, the rest are
  // listed in date order with a running balance.
  $isCarryForward = fn ($row) => str_starts_with((string) $row->reference, 'TERM_TRANSITION');
  $isSystemRef = fn ($ref) => $ref === null || $ref === ''
    || preg_match('/^(TERM_|EXCESS_|BULK_UPLOAD|FEES RECORDED)/', $ref);

  $broughtForward = 0.0;
  $termCharges = 0.0;
  $credits = 0.0;
  $lines = [];

  foreach ($statementData as $row) {
    $amount = (float) $row->amount;
    if ($row->transaction_type === 'debit' && $isCarryForward($row)) {
      $broughtForward += $amount;
      continue;
    }
    $lines[] = $row;
  }

  $running = $broughtForward;
  foreach ($lines as $row) {
    $amount = (float) $row->amount;
    if ($row->transaction_type === 'debit') {
      $termCharges += $amount;
      $running += $amount;
    } else {
      $credits += $amount;
      $running -= $amount;
    }
    $row->st_balance = $running;
    $row->st_label = trim((string) ($row->description ?: $row->narration ?: ($row->transaction_type === 'debit' ? 'Charge' : 'Payment')));
    $row->st_ref = $isSystemRef($row->reference) ? null : $row->reference;
  }

  $closing = $broughtForward + $termCharges - $credits;
  // The fees service never reports a negative balance: an overpayment shows as
  // live_balance_due 0 plus excess_carried_forward. Net them before comparing.
  $serviceNet = (float) $currentBalance - (float) (($termFees ?? [])['excess_carried_forward'] ?? 0);
  $balanceMismatch = $printTerm && abs($serviceNet - $closing) >= 1;

  $money = fn ($v) => number_format(abs((float) $v), 0);

  if ($closing > 0.5) {
    $status = ['key' => 'due', 'icon' => 'bx-error-circle', 'label' => 'Balance outstanding'];
  } elseif ($closing < -0.5) {
    $status = ['key' => 'credit', 'icon' => 'bx-check-circle', 'label' => 'In credit'];
  } else {
    $status = ['key' => 'clear', 'icon' => 'bx-check-circle', 'label' => 'Fully paid'];
  }

  $statementNo = $student->student_code . ($printTerm ? '-' . $printTerm->id : '');
  $pdfName = preg_replace('/[^A-Za-z0-9]+/', '-', "Fees statement {$student->student_code} {$termLabel}");
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Fees Statement · ' . $studentName)

@section('vendor-style')
  <style>
    /* ---------- Scoped tokens (light) ---------- */
    body {
      --st-paper: #ffffff;
      --st-ink: #1e293b;
      --st-ink-2: #475569;
      --st-ink-3: #64748b;
      --st-rule: #e2e8f0;
      --st-rule-strong: #cbd5e1;
      --st-band: #f8fafc;
      --st-accent: var(--brand);
      --st-accent-soft: var(--brand-50);
      --st-due: #b91c1c;
      --st-due-soft: #fef2f2;
      --st-ok: #15803d;
      --st-ok-soft: #f0fdf4;
      --st-note: #92400e;
      --st-note-soft: #fffbeb;
      --st-note-rule: #fde68a;
      --st-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px rgba(15, 23, 42, .06);
    }
    body[data-theme="dark"] {
      --st-paper: #1e293b;
      --st-ink: #f1f5f9;
      --st-ink-2: #cbd5e1;
      --st-ink-3: #94a3b8;
      --st-rule: #334155;
      --st-rule-strong: #475569;
      --st-band: #172033;
      --st-accent: var(--brand-300);
      --st-accent-soft: rgba(var(--brand-400-rgb), .14);
      --st-due: #fca5a5;
      --st-due-soft: rgba(248, 113, 113, .12);
      --st-ok: #86efac;
      --st-ok-soft: rgba(74, 222, 128, .12);
      --st-note: #fcd34d;
      --st-note-soft: rgba(251, 191, 36, .1);
      --st-note-rule: rgba(251, 191, 36, .35);
      --st-shadow: 0 1px 2px rgba(0, 0, 0, .3), 0 8px 24px rgba(0, 0, 0, .25);
    }

    /* ---------- Header controls ---------- */
    .sp-page-header .st-term-picker {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 0 6px 0 14px;
      background: rgba(255, 255, 255, .2);
      border: 1px solid rgba(255, 255, 255, .3);
      border-radius: var(--sp-radius-md);
      color: #fff;
      font-size: var(--sp-text-sm);
      font-weight: var(--sp-font-semibold);
    }
    .st-term-picker select {
      appearance: none;
      background: transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2.5'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 8px center;
      border: 0;
      color: inherit;
      font: inherit;
      padding: 10px 28px 10px 0;
      cursor: pointer;
    }
    .st-term-picker select:focus-visible { outline: 2px solid #fff; outline-offset: 2px; border-radius: 4px; }
    .st-term-picker option { color: #1e293b; }
    .sp-page-header .sp-btn { transition: transform 160ms ease-out, background-color 160ms ease; }
    .sp-page-header .sp-btn:active { transform: scale(.97); }
    .sp-page-header .st-btn-solid { background: #fff; color: var(--brand-700); border-color: #fff; }
    .sp-page-header .st-btn-solid:hover { background: var(--brand-50); color: var(--brand-800); }

    /* ---------- Toolbar row under the header ---------- */
    .st-toolbar {
      max-width: 880px;
      margin: 0 auto 12px;
      display: flex;
      flex-wrap: wrap;
      gap: 8px 20px;
      align-items: center;
      justify-content: space-between;
      font-size: 13px;
      color: var(--st-ink-3);
    }
    .st-toolbar a { color: var(--st-ink-2); text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
    .st-toolbar a:hover { color: var(--st-accent); }
    .st-notice {
      max-width: 880px;
      margin: 0 auto 12px;
      display: flex;
      gap: 10px;
      align-items: flex-start;
      padding: 10px 14px;
      border: 1px solid var(--st-note-rule);
      background: var(--st-note-soft);
      color: var(--st-note);
      border-radius: 10px;
      font-size: 13px;
      line-height: 1.45;
    }
    .st-notice i { font-size: 18px; flex: none; margin-top: 1px; }

    /* ---------- The statement document ---------- */
    .st-doc {
      max-width: 880px;
      margin: 0 auto;
      background: var(--st-paper);
      color: var(--st-ink);
      border: 1px solid var(--st-rule);
      border-radius: 14px;
      box-shadow: var(--st-shadow);
      padding: 44px 48px 36px;
      font-size: 14px;
      line-height: 1.5;
    }
    .st-num { font-variant-numeric: tabular-nums; font-feature-settings: "tnum"; white-space: nowrap; }

    .st-head {
      display: flex;
      justify-content: space-between;
      gap: 24px;
      padding-bottom: 24px;
      border-bottom: 2px solid var(--st-ink);
    }
    .st-school { display: flex; gap: 14px; align-items: flex-start; min-width: 0; }
    .st-badge { flex: none; border-radius: 8px; }
    .st-monogram {
      flex: none;
      width: 48px; height: 48px;
      border-radius: 12px;
      background: var(--st-accent-soft);
      color: var(--st-accent);
      display: grid; place-items: center;
      font-weight: 700; font-size: 17px; letter-spacing: .02em;
    }
    .st-school-name { font-size: 18px; font-weight: 700; line-height: 1.25; margin: 2px 0 4px; color: var(--st-ink); overflow-wrap: anywhere; }
    .st-school-meta { color: var(--st-ink-3); font-size: 13px; margin: 0; overflow-wrap: anywhere; }
    .st-doc-title { text-align: right; flex: none; }
    .st-doc-title h2 {
      font-size: 13px; letter-spacing: .14em; text-transform: uppercase;
      color: var(--st-ink-3); font-weight: 600; margin: 4px 0 6px;
    }
    .st-doc-title dl { margin: 0; display: grid; grid-template-columns: auto auto; gap: 2px 12px; font-size: 13px; }
    .st-doc-title dt { color: var(--st-ink-3); font-weight: 400; }
    .st-doc-title dd { margin: 0; color: var(--st-ink); font-weight: 600; text-align: right; }

    .st-parties {
      display: grid;
      grid-template-columns: 1.4fr 1fr;
      gap: 24px;
      padding: 22px 0;
      border-bottom: 1px solid var(--st-rule);
    }
    .st-label { font-size: 11px; letter-spacing: .1em; text-transform: uppercase; color: var(--st-ink-3); font-weight: 600; margin: 0 0 6px; }
    .st-student-name { font-size: 17px; font-weight: 700; margin: 0 0 2px; color: var(--st-ink); overflow-wrap: anywhere; }
    .st-facts { display: grid; grid-template-columns: auto 1fr; gap: 3px 14px; margin: 8px 0 0; font-size: 13px; }
    .st-facts dt { color: var(--st-ink-3); font-weight: 400; }
    .st-facts dd { margin: 0; color: var(--st-ink); font-weight: 500; }

    .st-due-box {
      align-self: start;
      border-radius: 12px;
      padding: 16px 18px;
      background: var(--st-band);
      border: 1px solid var(--st-rule);
    }
    .st-due-box[data-status="due"] { background: var(--st-due-soft); border-color: transparent; }
    .st-due-box[data-status="clear"], .st-due-box[data-status="credit"] { background: var(--st-ok-soft); border-color: transparent; }
    .st-due-amount { font-size: 26px; font-weight: 700; line-height: 1.15; margin: 2px 0 8px; color: var(--st-ink); letter-spacing: -.01em; }
    .st-due-amount small { font-size: 13px; font-weight: 600; color: var(--st-ink-3); margin-right: 4px; letter-spacing: 0; }
    .st-status { display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; font-weight: 600; }
    .st-status i { font-size: 15px; }
    .st-status[data-status="due"] { color: var(--st-due); }
    .st-status[data-status="clear"], .st-status[data-status="credit"] { color: var(--st-ok); }

    /* Ledger */
    .st-ledger-wrap { margin-top: 22px; overflow-x: auto; }
    .st-ledger { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .st-ledger thead th {
      text-align: left;
      font-size: 11px; letter-spacing: .08em; text-transform: uppercase;
      color: var(--st-ink-3); font-weight: 600;
      padding: 0 10px 10px;
      border-bottom: 1px solid var(--st-rule-strong);
      white-space: nowrap;
    }
    .st-ledger th:first-child, .st-ledger td:first-child { padding-left: 0; }
    .st-ledger th:last-child, .st-ledger td:last-child { padding-right: 0; }
    .st-ledger .r { text-align: right; }
    .st-ledger tbody td { padding: 11px 10px; border-bottom: 1px solid var(--st-rule); vertical-align: top; color: var(--st-ink); }
    .st-ledger tbody tr.st-open td { background: var(--st-band); color: var(--st-ink-2); }
    .st-ledger tbody tr.st-open td:first-child { padding-left: 10px; border-radius: 8px 0 0 8px; }
    .st-ledger tbody tr.st-open td:last-child { padding-right: 10px; border-radius: 0 8px 8px 0; }
    .st-ledger td.st-date { color: var(--st-ink-2); white-space: nowrap; width: 1%; }
    .st-ledger .st-desc { font-weight: 500; overflow-wrap: anywhere; }
    .st-ledger .st-ref { display: block; font-family: var(--sp-font-mono, ui-monospace, monospace); font-size: 11.5px; color: var(--st-ink-3); margin-top: 1px; overflow-wrap: anywhere; }
    .st-ledger .st-credit { color: var(--st-ok); }
    .st-ledger .st-muted { color: var(--st-ink-3); }
    .st-ledger .st-empty td { text-align: center; color: var(--st-ink-3); padding: 28px 0; }

    /* Totals */
    .st-totals { display: flex; justify-content: flex-end; margin-top: 18px; }
    .st-totals dl { margin: 0; min-width: 320px; display: grid; grid-template-columns: 1fr auto; font-size: 13.5px; }
    .st-totals dt, .st-totals dd { padding: 5px 0; margin: 0; }
    .st-totals dt { color: var(--st-ink-2); font-weight: 400; }
    .st-totals dd { text-align: right; color: var(--st-ink); font-weight: 500; }
    .st-totals .st-grand { border-top: 2px solid var(--st-ink); margin-top: 6px; padding-top: 10px; font-weight: 700; font-size: 15px; color: var(--st-ink); }

    .st-foot {
      margin-top: 32px;
      padding-top: 14px;
      border-top: 1px solid var(--st-rule);
      display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px 24px;
      font-size: 12px; color: var(--st-ink-3);
    }

    /* ---------- Small screens ---------- */
    @media screen and (max-width: 767.98px) {
      .sp-page-header-right { flex-wrap: wrap; width: 100%; }
      .sp-page-header-right .st-term-picker { flex: 1 1 100%; }
      .sp-page-header-right .st-term-picker select { flex: 1; }
      .sp-page-header-right .sp-btn { flex: 1 1 0; }
      .st-doc { padding: 24px 18px; border-radius: 12px; }
      .st-head { flex-direction: column; gap: 16px; }
      .st-doc-title { text-align: left; }
      .st-doc-title dd { text-align: left; }
      .st-parties { grid-template-columns: 1fr; gap: 16px; }
      .st-totals dl { min-width: 0; width: 100%; }
      .st-ledger { font-size: 13px; }
    }

    /* ---------- Print: an A4 page, black on white ---------- */
    @media print {
      @page { size: A4; margin: 14mm 14mm 16mm; }
      body, body[data-theme="dark"] {
        --st-paper: #fff; --st-ink: #000; --st-ink-2: #222; --st-ink-3: #555;
        --st-rule: #d4d4d4; --st-rule-strong: #888; --st-band: #f3f3f3;
        --st-accent: #000; --st-accent-soft: #fff;
        --st-due: #000; --st-due-soft: #fff; --st-ok: #000; --st-ok-soft: #fff;
        background: #fff !important;
        -webkit-print-color-adjust: exact; print-color-adjust: exact;
      }
      #layout-menu, .layout-menu, #layout-navbar, .layout-navbar, .content-footer,
      .layout-overlay, .content-backdrop, .sp-breadcrumb, .sp-page-header,
      .st-screen-only, .drag-target, .buy-now { display: none !important; }
      .layout-wrapper, .layout-container, .layout-page, .content-wrapper,
      .container-xxl, .container-p-y {
        padding: 0 !important; margin: 0 !important; max-width: none !important;
        background: #fff !important; box-shadow: none !important; min-height: 0 !important;
      }
      .st-doc { max-width: none; border: 0; border-radius: 0; box-shadow: none; padding: 0; font-size: 10.5pt; }
      .st-monogram { border: 1.5px solid #000; }
      .st-due-box { border: 1.5px solid #000 !important; background: #fff !important; }
      .st-ledger-wrap { overflow: visible; }
      .st-ledger { font-size: 10pt; }
      .st-ledger thead { display: table-header-group; }
      .st-ledger tr, .st-totals, .st-foot { break-inside: avoid; page-break-inside: avoid; }
      .st-parties, .st-head { break-inside: avoid; }
    }
  </style>
@endsection

@section('content')
  <!-- Breadcrumb -->
  <nav class="sp-breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('school-partials') }}" aria-label="Home"><i class='bx bx-home-alt'></i></a>
    <span>/</span>
    <a href="{{ route('fees.index') }}">Fees</a>
    <span>/</span>
    <span class="current">Statement</span>
  </nav>

  <!-- Page Header -->
  <div class="sp-page-header">
    <div class="sp-page-header-content">
      <div class="sp-page-header-left">
        <div class="sp-page-header-icon">
          <i class="bx bx-receipt"></i>
        </div>
        <div class="sp-page-header-text">
          <h1>Fees Statement</h1>
          <p>{{ $studentName }} · {{ $student->student_code }}</p>
        </div>
      </div>
      <div class="sp-page-header-right">
        <form method="GET" action="{{ url()->current() }}" class="st-term-picker">
          <i class="bx bx-calendar" aria-hidden="true"></i>
          <label for="stTerm" class="visually-hidden">Term</label>
          <select id="stTerm" name="term" onchange="this.form.submit()">
            @foreach($termOptions as $opt)
              <option value="{{ $opt->id }}" @selected($printTerm && $printTerm->id === $opt->id)>
                {{ trim($opt->type . ' ' . $opt->academic_year) }}{{ $opt->is_current ? ' (current)' : '' }}
              </option>
            @endforeach
          </select>
          <noscript><button type="submit" class="sp-btn">Go</button></noscript>
        </form>
        <button type="button" class="sp-btn" data-st-print>
          <i class="bx bx-download"></i>
          Save PDF
        </button>
        <button type="button" class="sp-btn st-btn-solid" data-st-print>
          <i class="bx bx-printer"></i>
          Print
        </button>
      </div>
    </div>
  </div>

  <div class="st-toolbar st-screen-only">
    <a href="{{ route('fees.all-past-payments') }}"><i class="bx bx-history"></i> Payments history</a>
    <span><i class="bx bx-info-circle"></i> To save a PDF, pick “Save as PDF” as the printer.</span>
  </div>

  @if($balanceMismatch)
    <div class="st-notice st-screen-only" role="note">
      <i class="bx bx-error"></i>
      <div>
        The fees summary for this term shows a balance of <strong class="st-num">UGX {{ $money($serviceNet) }}{{ $serviceNet < 0 ? ' credit' : '' }}</strong>,
        but the ledger entries below add up to <strong class="st-num">UGX {{ $money($closing) }}{{ $closing < 0 ? ' credit' : '' }}</strong>.
        This statement prints the ledger figure. Check the student's fees record before sending it.
      </div>
    </div>
  @endif

  <!-- Statement document (this is what prints) -->
  <article class="st-doc" aria-label="Fees statement">
    <header class="st-head">
      <div class="st-school">
        @if ($school->logo)
          @include('_partials.school-logo', ['school' => $school, 'size' => 52, 'class' => 'st-badge'])
        @else
          <div class="st-monogram" aria-hidden="true">{{ $monogram }}</div>
        @endif
        <div>
          <p class="st-school-name">{{ $school->name }}</p>
          @foreach([$school->address, $school->email] as $meta)
            @if(filled($meta) && !in_array(strtolower(trim($meta)), ['n/a', 'na', '-', 'none'], true))
              <p class="st-school-meta">{{ $meta }}</p>
            @endif
          @endforeach
        </div>
      </div>
      <div class="st-doc-title">
        <h2>Fees Statement</h2>
        <dl>
          <dt>Statement no.</dt>
          <dd class="st-num">{{ $statementNo }}</dd>
          <dt>Date issued</dt>
          <dd>{{ now()->format('j M Y') }}</dd>
        </dl>
      </div>
    </header>

    <section class="st-parties">
      <div>
        <p class="st-label">Statement for</p>
        <p class="st-student-name">{{ $studentName }}</p>
        <dl class="st-facts">
          <dt>Student code</dt>
          <dd class="st-num">{{ $student->student_code }}</dd>
          <dt>Class</dt>
          <dd>{{ $classLabel }}</dd>
          <dt>Term</dt>
          <dd>{{ $termLabel }}</dd>
          @if($termStart && $termEnd)
            <dt>Term dates</dt>
            <dd>{{ $termStart->format('j M Y') }} – {{ $termEnd->format('j M Y') }}</dd>
          @endif
        </dl>
      </div>
      <div class="st-due-box" data-status="{{ $status['key'] }}">
        <p class="st-label">{{ $closing < -0.5 ? 'Credit balance' : 'Balance due' }}</p>
        <p class="st-due-amount st-num"><small>UGX</small>{{ $money($closing) }}</p>
        <span class="st-status" data-status="{{ $status['key'] }}">
          <i class="bx {{ $status['icon'] }}" aria-hidden="true"></i>{{ $status['label'] }}
        </span>
      </div>
    </section>

    <div class="st-ledger-wrap">
      <table class="st-ledger">
        <thead>
        <tr>
          <th scope="col">Date</th>
          <th scope="col">Description</th>
          <th scope="col" class="r">Charges</th>
          <th scope="col" class="r">Payments</th>
          <th scope="col" class="r">Balance</th>
        </tr>
        </thead>
        <tbody>
        <tr class="st-open">
          <td class="st-date">{{ $termStart ? $termStart->format('j M Y') : '' }}</td>
          <td class="st-desc">Balance brought forward</td>
          <td class="r st-muted">—</td>
          <td class="r st-muted">—</td>
          <td class="r st-num">{{ $money($broughtForward) }}{{ $broughtForward < 0 ? ' Cr' : '' }}</td>
        </tr>
        @forelse($lines as $row)
          <tr>
            <td class="st-date">{{ Carbon::parse($row->transaction_date)->format('j M Y') }}</td>
            <td>
              <span class="st-desc">{{ $row->st_label }}</span>
              @if($row->st_ref)
                <span class="st-ref">{{ $row->st_ref }}</span>
              @endif
            </td>
            @if($row->transaction_type === 'debit')
              <td class="r st-num">{{ $money($row->amount) }}</td>
              <td class="r st-muted">—</td>
            @else
              <td class="r st-muted">—</td>
              <td class="r st-num st-credit">{{ $money($row->amount) }}</td>
            @endif
            <td class="r st-num">{{ $money($row->st_balance) }}{{ $row->st_balance < 0 ? ' Cr' : '' }}</td>
          </tr>
        @empty
          <tr class="st-empty">
            <td colspan="5">No charges or payments recorded for {{ $termLabel }}.</td>
          </tr>
        @endforelse
        </tbody>
      </table>
    </div>

    <div class="st-totals">
      <dl>
        <dt>Brought forward</dt>
        <dd class="st-num">{{ $money($broughtForward) }}{{ $broughtForward < 0 ? ' Cr' : '' }}</dd>
        <dt>Charges this term</dt>
        <dd class="st-num">{{ $money($termCharges) }}</dd>
        <dt>Payments and credits</dt>
        <dd class="st-num">− {{ $money($credits) }}</dd>
        <dt class="st-grand">{{ $closing < -0.5 ? 'Credit balance (UGX)' : 'Balance due (UGX)' }}</dt>
        <dd class="st-grand st-num">{{ $money($closing) }}</dd>
      </dl>
    </div>

    <footer class="st-foot">
      <span>Generated by {{ Auth::user()->name ?? 'System' }} on {{ now()->format('j M Y, g:i A') }}</span>
      <span>Please keep this statement for your records.</span>
    </footer>
  </article>

  <script>
    (function () {
      var pdfName = @json($pdfName);
      document.querySelectorAll('[data-st-print]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var original = document.title;
          document.title = pdfName; // becomes the suggested PDF file name
          window.addEventListener('afterprint', function restore() {
            document.title = original;
            window.removeEventListener('afterprint', restore);
          });
          window.print();
        });
      });
    })();
  </script>
@endsection
