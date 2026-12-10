@extends('layouts/contentNavbarLayout')

@section('title', 'Collection Summary')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('vendor/libs/echarts/echarts.css') }}">
  <style>
    :root {
      --rpt-primary: #3b5bdb;
      --rpt-primary-soft: rgba(59, 91, 219, 0.08);
      --rpt-success: #12b886;
      --rpt-success-soft: rgba(18, 184, 134, 0.1);
      --rpt-warning: #fab005;
      --rpt-warning-soft: rgba(250, 176, 5, 0.1);
      --rpt-danger: #fa5252;
      --rpt-danger-soft: rgba(250, 82, 82, 0.1);
      --rpt-info: #228be6;
      --rpt-info-soft: rgba(34, 139, 230, 0.1);
      --rpt-surface: #ffffff;
      --rpt-surface-secondary: #f8f9fa;
      --rpt-border: #e9ecef;
      --rpt-text-primary: #212529;
      --rpt-text-muted: #868e96;
      --rpt-radius: 12px;
    }

    /* Kit bridge: inside the SP kit the --rpt-* names follow the --tk-* tokens,
       so this report matches the rest of the app in light and dark mode. */
    .sp-page {
      --rpt-primary: var(--tk-primary);
      --rpt-primary-soft: var(--tk-primary-soft);
      --rpt-success: var(--tk-ok);
      --rpt-success-soft: var(--tk-ok-soft);
      --rpt-warning: var(--tk-warn);
      --rpt-warning-soft: var(--tk-warn-soft);
      --rpt-danger: var(--tk-bad);
      --rpt-danger-soft: var(--tk-bad-soft);
      --rpt-surface: var(--tk-surface);
      --rpt-surface-secondary: var(--tk-surface-2);
      --rpt-border: var(--tk-border);
      --rpt-text-primary: var(--tk-ink);
      --rpt-text-muted: var(--tk-ink-3);
    }
    body[data-theme="dark"] .sp-page {
      --rpt-info: #93c5fd; --rpt-info-soft: rgba(59, 130, 246, .14);
    }
    .sp-page.rpt-hub { max-width: none; }
    .rpt-hub .sp-head-actions { align-items: center; }
    @media (max-width: 767.98px) {
      .rpt-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

    /* Info Cards */
    .rpt-info-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
      margin-bottom: 24px;
    }

    @media (max-width: 991px) {
      .rpt-info-grid {
        grid-template-columns: 1fr;
      }
    }

    .rpt-info-card {
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
      border-radius: var(--rpt-radius);
      padding: 20px 24px;
      position: relative;
      overflow: hidden;
    }

    .rpt-info-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
    }

    .rpt-info-card.primary::before {
      background: var(--rpt-primary);
    }

    .rpt-info-card.info::before {
      background: var(--rpt-info);
    }

    .rpt-info-header {
      display: flex;
      align-items: flex-start;
      gap: 14px;
      margin-bottom: 14px;
    }

    .rpt-info-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
    }

    .rpt-info-icon.primary {
      background: var(--rpt-primary-soft);
      color: var(--rpt-primary);
    }

    .rpt-info-icon.info {
      background: var(--rpt-info-soft);
      color: var(--rpt-info);
    }

    .rpt-info-title h3 {
      font-size: 15px;
      font-weight: 600;
      margin: 0 0 4px 0;
      color: var(--rpt-text-primary);
    }

    .rpt-info-title p {
      font-size: 12px;
      color: var(--rpt-text-muted);
      margin: 0;
    }

    .rpt-info-body {
      font-size: 13px;
      color: var(--rpt-text-muted);
      line-height: 1.6;
    }

    .rpt-info-body p {
      margin: 0 0 12px 0;
    }

    .rpt-feature-list {
      list-style: none;
      padding: 0;
      margin: 0;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
    }

    .rpt-feature-list li {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      color: var(--rpt-text-primary);
    }

    .rpt-feature-list li i {
      color: var(--rpt-success);
      font-size: 14px;
    }

    /* Stats Grid */
    .rpt-stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .rpt-stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .rpt-stats-grid {
        grid-template-columns: 1fr;
      }
    }

    .rpt-stat-card {
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
      border-radius: var(--rpt-radius);
      padding: 20px;
      position: relative;
      overflow: hidden;
    }

    .rpt-stat-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 4px;
      height: 100%;
    }

    .rpt-stat-card.billed::before {
      background: var(--rpt-primary);
    }

    .rpt-stat-card.collected::before {
      background: var(--rpt-success);
    }

    .rpt-stat-card.outstanding::before {
      background: var(--rpt-danger);
    }

    .rpt-stat-card.rate::before {
      background: var(--rpt-info);
    }

    .rpt-stat-label {
      font-size: 12px;
      font-weight: 600;
      color: var(--rpt-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 8px;
    }

    .rpt-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--rpt-text-primary);
    }

    .rpt-stat-meta {
      font-size: 12px;
      color: var(--rpt-text-muted);
      margin-top: 6px;
    }

    /* Collection Progress */
    .rpt-progress-card {
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
      border-radius: var(--rpt-radius);
      padding: 24px;
      margin-bottom: 24px;
    }

    .rpt-progress-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
    }

    .rpt-progress-title {
      font-size: 16px;
      font-weight: 600;
      color: var(--rpt-text-primary);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .rpt-progress-title i {
      color: var(--rpt-primary);
    }

    .rpt-progress-bar {
      height: 24px;
      background: var(--rpt-surface-secondary);
      border-radius: 12px;
      overflow: hidden;
      display: flex;
    }

    .rpt-progress-fill {
      height: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 11px;
      font-weight: 600;
      color: white;
      transition: width 0.5s ease;
    }

    .rpt-progress-legend {
      display: flex;
      gap: 24px;
      margin-top: 12px;
      font-size: 13px;
    }

    .rpt-progress-legend-item {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .rpt-progress-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
    }

    /* Cards */
    .rpt-card {
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
      border-radius: var(--rpt-radius);
      margin-bottom: 24px;
      overflow: hidden;
    }

    .rpt-card-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--rpt-border);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .rpt-card-title {
      font-size: 15px;
      font-weight: 600;
      color: var(--rpt-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .rpt-card-title i {
      color: var(--rpt-primary);
      font-size: 18px;
    }

    .rpt-card-body {
      padding: 20px;
    }

    /* Tables */
    .rpt-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 14px;
    }

    .rpt-table th,
    .rpt-table td {
      padding: 12px 16px;
      text-align: left;
      border-bottom: 1px solid var(--rpt-border);
    }

    .rpt-table th {
      background: var(--rpt-surface-secondary);
      font-weight: 600;
      font-size: 11px;
      color: var(--rpt-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    .rpt-table tbody tr:hover {
      background: var(--rpt-surface-secondary);
    }

    .rpt-table tbody tr:last-child td {
      border-bottom: none;
    }

    /* Progress bars in tables */
    .rpt-mini-progress {
      height: 6px;
      background: var(--rpt-border);
      border-radius: 3px;
      overflow: hidden;
      min-width: 80px;
    }

    .rpt-mini-progress-fill {
      height: 100%;
      border-radius: 3px;
    }

    /* Payment Method Badges */
    .rpt-method-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
    }

    .rpt-method-badge.mobile {
      background: #d3f9d8;
      color: #2f9e44;
    }

    .rpt-method-badge.cash {
      background: #fff3bf;
      color: #e67700;
    }

    .rpt-method-badge.bank {
      background: #d0ebff;
      color: #1971c2;
    }

    .rpt-method-badge.other {
      background: #e9ecef;
      color: #495057;
    }

    /* Chart container */
    .rpt-chart-container {
      height: 280px;
    }

    /* Empty State */
    .rpt-empty {
      text-align: center;
      padding: 60px 20px;
    }

    .rpt-empty-icon {
      width: 80px;
      height: 80px;
      margin: 0 auto 20px;
      background: var(--rpt-info-soft);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      color: var(--rpt-info);
    }

    /* Dark theme */
    html body[data-theme="dark"] {
      --rpt-surface: rgba(17,24,39,.62);
      --rpt-surface-secondary: rgba(255,255,255,.04);
      --rpt-border: rgba(148,163,184,.16);
      --rpt-text-primary: #E5E7EB;
      --rpt-text-muted: #94A3B8;
    }
    html body[data-theme="dark"] :is(.rpt-info-card, .rpt-stat-card, .rpt-progress-card, .rpt-card) {
      --card-fill: rgba(17,24,39,.62);
      background: rgba(17,24,39,.62) !important;
      border-color: rgba(148,163,184,.16) !important;
    }
    html body[data-theme="dark"] :is(.rpt-progress-legend, .rpt-info-body, .rpt-feature-list li) { color: #CBD5E1; }
    html body[data-theme="dark"] .rpt-term-form .form-select {
      background-color: rgba(15,23,42,.55) !important;
      border-color: rgba(148,163,184,.22) !important;
      color: #E5E7EB !important;
    }
    html body[data-theme="dark"] .rpt-term-form .form-select option { background: #111827; color: #E5E7EB; }
    html body[data-theme="dark"] :is(.rpt-table, .rpt-recon) :is(th, td) { background: transparent; border-color: rgba(148,163,184,.12); color: #CBD5E1; }
    html body[data-theme="dark"] .rpt-table th { background: rgba(255,255,255,.03); color: #94A3B8; }
    html body[data-theme="dark"] :is(.rpt-table, .rpt-recon) tr { background: transparent; }
    html body[data-theme="dark"] .rpt-recon tr.is-sub td { color: #94A3B8; }
    html body[data-theme="dark"] .rpt-recon tr.is-total td { background: rgba(255,255,255,.04); color: #F1F5F9; }
    html body[data-theme="dark"] .rpt-table tbody tr:hover { background: rgba(255,255,255,.04); }
    html body[data-theme="dark"] .rpt-method-badge.mobile { background: rgba(34,197,94,.14); color: #4ADE80; }
    html body[data-theme="dark"] .rpt-method-badge.cash { background: rgba(250,176,5,.14); color: #FBBF24; }
    html body[data-theme="dark"] .rpt-method-badge.bank { background: rgba(34,139,230,.16); color: #60A5FA; }
    html body[data-theme="dark"] .rpt-method-badge.other { background: rgba(148,163,184,.16); color: #CBD5E1; }
    html body[data-theme="dark"] .rpt-mini-progress { background: rgba(148,163,184,.18); }

    /* Print */
    @media print {
      .rpt-info-grid, .sp-head-actions, .no-print {
        display: none !important;
      }
    }

    /* Term picker and the figures breakdown */
    .rpt-term-form { display: inline-flex; align-items: center; gap: 8px; }
    .rpt-term-form label { font-size: 13px; color: var(--rpt-text-muted); margin: 0; }
    .rpt-term-form select { min-width: 170px; }
    @media (max-width: 767.98px) {
      .rpt-hub .sp-head-actions > .rpt-term-form { flex: 1 1 100%; }
      .rpt-term-form select { flex: 1; min-width: 0; }
    }
    .rpt-recon { width: 100%; border-collapse: collapse; font-size: 14px; }
    .rpt-recon td { padding: 9px 20px; border-bottom: 1px solid var(--rpt-border); }
    .rpt-recon td:last-child { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .rpt-recon tr.is-sub td { color: var(--rpt-text-muted); }
    .rpt-recon tr.is-sub td:first-child { padding-left: 36px; }
    .rpt-recon tr.is-total td { font-weight: 700; background: var(--rpt-surface-secondary); }
    .rpt-recon tr:last-child td { border-bottom: 0; }
    .rpt-table td.num, .rpt-table th.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .rpt-status-row { display: flex; flex-wrap: wrap; gap: 8px 20px; padding: 14px 20px; font-size: 13px; color: var(--rpt-text-muted); border-top: 1px solid var(--rpt-border); }
    .rpt-status-row strong { color: var(--rpt-text-primary); }
  </style>
@endsection

@section('content')
@include('_partials.print-school-header', ['title' => 'Collection summary', 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
  <div class="sp-page rpt-hub">

  <x-sp.page-header eyebrow="Reports" title="Collection Summary"
                    :lede="($data['term_label'] ?? 'No term') . ' • What was owed this term, what came in, and what is still unpaid'">
    <x-slot:actions>
      @if(!empty($data['terms']) && count($data['terms']) > 0)
        <form method="GET" action="{{ route('fee-reports.collection-summary') }}" class="rpt-term-form">
          <label for="rptTerm">Term</label>
          <select id="rptTerm" name="term_id" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach($data['terms'] as $t)
              <option value="{{ $t->id }}" @selected(($data['term']->id ?? null) === $t->id)>
                {{ $t->label }}{{ $t->is_current ? ' (current)' : '' }}
              </option>
            @endforeach
          </select>
          <noscript><button type="submit" class="sp-button sp-quiet sp-sm">Show</button></noscript>
        </form>
      @endif
      @if(!empty($data['term']))
        <a href="{{ route('fee-reports.collection-summary.export', ['format' => 'excel', 'term_id' => $data['term']->id]) }}"
           class="sp-button sp-quiet">
          <i class="bx bx-spreadsheet" aria-hidden="true"></i> Excel
        </a>
        <a href="{{ route('fee-reports.collection-summary.export', ['format' => 'pdf', 'term_id' => $data['term']->id]) }}"
           class="sp-button sp-quiet">
          <i class="bx bxs-file-pdf" aria-hidden="true"></i> PDF
        </a>
      @endif
      <button type="button" onclick="window.print()" class="sp-button sp-quiet">
        <i class="bx bx-printer" aria-hidden="true"></i> Print
      </button>
    </x-slot:actions>
  </x-sp.page-header>

  <!-- Info Cards -->
  <div class="rpt-info-grid no-print">
    <div class="rpt-info-card primary">
      <div class="rpt-info-header">
        <div class="rpt-info-icon primary">
          <i class="bx bx-info-circle"></i>
        </div>
        <div class="rpt-info-title">
          <h3>What This Report Shows</h3>
          <p>Understanding your collection data</p>
        </div>
      </div>
      <div class="rpt-info-body">
        <p>A high-level overview of fee collection for the selected term. Use it to monitor financial
          health and identify which classes need attention.</p>
        <ul class="rpt-feature-list">
          <li><i class="bx bx-check"></i> Total due vs collected</li>
          <li><i class="bx bx-check"></i> Collection rate percentage</li>
          <li><i class="bx bx-check"></i> Class-by-class breakdown</li>
          <li><i class="bx bx-check"></i> Payment method analysis</li>
        </ul>
      </div>
    </div>

    <div class="rpt-info-card info">
      <div class="rpt-info-header">
        <div class="rpt-info-icon info">
          <i class="bx bx-bulb"></i>
        </div>
        <div class="rpt-info-title">
          <h3>How To Use This Report</h3>
          <p>Get the most out of your data</p>
        </div>
      </div>
      <div class="rpt-info-body">
        <p>This is your financial health dashboard. Check it weekly to stay on top of collections. For detailed
          follow-up actions, use the <strong>Aged Receivables</strong> report.</p>
        <ul class="rpt-feature-list">
          <li><i class="bx bx-check"></i> Monitor collection rate</li>
          <li><i class="bx bx-check"></i> Spot lagging classes</li>
          <li><i class="bx bx-check"></i> Track payment trends</li>
          <li><i class="bx bx-check"></i> Plan cash flow</li>
        </ul>
      </div>
    </div>
  </div>

  @if(($data['students_count'] ?? 0) > 0)
    <!-- Stats Grid -->
    <div class="rpt-stats-grid">
      <div class="rpt-stat-card billed">
        <div class="rpt-stat-label">Collectible</div>
        <div class="rpt-stat-value">UGX {{ number_format($data['collectible'] ?? 0) }}</div>
        <div class="rpt-stat-meta">Arrears plus this term's fees, less credits</div>
      </div>
      <div class="rpt-stat-card collected">
        <div class="rpt-stat-label">Cash Collected</div>
        <div class="rpt-stat-value">UGX {{ number_format($data['total_collected'] ?? 0) }}</div>
        <div class="rpt-stat-meta">
          @if(($data['overpaid'] ?? 0) > 0)
            Includes UGX {{ number_format($data['overpaid']) }} overpaid, held as credit
          @else
            Payments received this term
          @endif
        </div>
      </div>
      <div class="rpt-stat-card outstanding">
        <div class="rpt-stat-label">Outstanding</div>
        <div class="rpt-stat-value" style="color: var(--rpt-danger);">
          UGX {{ number_format($data['total_outstanding'] ?? 0) }}</div>
        <div class="rpt-stat-meta">{{ number_format($data['students_with_balance'] ?? 0) }} of {{ number_format($data['students_count'] ?? 0) }} students still owe</div>
      </div>
      <div class="rpt-stat-card rate">
        <div class="rpt-stat-label">Collection Rate</div>
        <div class="rpt-stat-value"
             style="color: {{ ($data['collection_rate'] ?? 0) >= 80 ? 'var(--rpt-success)' : (($data['collection_rate'] ?? 0) >= 50 ? 'var(--rpt-warning)' : 'var(--rpt-danger)') }};">
          {{ number_format($data['collection_rate'] ?? 0, 1) }}%
        </div>
        <div class="rpt-stat-meta">
          @if(($data['collection_rate'] ?? 0) >= 80)
            Excellent progress
          @elseif(($data['collection_rate'] ?? 0) >= 50)
            Needs attention
          @else
            Critical - action needed
          @endif
        </div>
      </div>
    </div>

    <!-- Collection Progress Bar -->
    <div class="rpt-progress-card">
      <div class="rpt-progress-header">
        <span class="rpt-progress-title">
          <i class="bx bx-bar-chart-alt-2"></i>
          Collection Progress
        </span>
        <span style="font-size: 14px; color: var(--rpt-text-muted);">
          {{ number_format($data['collection_rate'] ?? 0, 1) }}% collected
        </span>
      </div>
      @php
        $collectedPct = min(($data['collection_rate'] ?? 0), 100);
        $outstandingPct = 100 - $collectedPct;
      @endphp
      <div class="rpt-progress-bar">
        <div class="rpt-progress-fill" style="width: {{ $collectedPct }}%; background: var(--rpt-success);">
          @if($collectedPct >= 15)
            {{ number_format($collectedPct, 0) }}%
          @endif
        </div>
        <div class="rpt-progress-fill" style="width: {{ $outstandingPct }}%; background: var(--rpt-danger);">
          @if($outstandingPct >= 15)
            {{ number_format($outstandingPct, 0) }}%
          @endif
        </div>
      </div>
      <div class="rpt-progress-legend">
        <div class="rpt-progress-legend-item">
          <div class="rpt-progress-dot" style="background: var(--rpt-success);"></div>
          <span>Settled: UGX {{ number_format(max(0, ($data['collectible'] ?? 0) - ($data['total_outstanding'] ?? 0))) }}</span>
        </div>
        <div class="rpt-progress-legend-item">
          <div class="rpt-progress-dot" style="background: var(--rpt-danger);"></div>
          <span>Outstanding: UGX {{ number_format($data['total_outstanding'] ?? 0) }}</span>
        </div>
      </div>
    </div>

    <!-- How the figures add up -->
    <div class="rpt-card mb-4">
      <div class="rpt-card-header">
        <h3 class="rpt-card-title">
          <i class="bx bx-calculator"></i>
          How the figures add up
        </h3>
      </div>
      <div style="overflow-x: auto;">
        <table class="rpt-recon">
          <tr><td>Arrears brought forward from earlier terms</td><td>UGX {{ number_format($data['brought_forward'] ?? 0) }}</td></tr>
          <tr><td>Fees charged this term</td><td>UGX {{ number_format($data['total_billed'] ?? 0) }}</td></tr>
          <tr class="is-total"><td>Total due</td><td>UGX {{ number_format($data['total_due'] ?? 0) }}</td></tr>
          <tr class="is-sub"><td>Less adjustments and bursaries</td><td>− UGX {{ number_format($data['adjustments'] ?? 0) }}</td></tr>
          <tr class="is-sub"><td>Less earlier overpayments applied</td><td>− UGX {{ number_format($data['excess_applied'] ?? 0) }}</td></tr>
          <tr class="is-total"><td>Collectible</td><td>UGX {{ number_format($data['collectible'] ?? 0) }}</td></tr>
          <tr class="is-sub"><td>Paid against fees</td><td>− UGX {{ number_format($data['collected_against_fees'] ?? 0) }}</td></tr>
          <tr class="is-total"><td>Outstanding</td><td style="color: var(--rpt-danger);">UGX {{ number_format($data['total_outstanding'] ?? 0) }}</td></tr>
          @if(($data['overpaid'] ?? 0) > 0)
            <tr class="is-sub"><td>Overpaid this term, held as credit for next term</td><td>UGX {{ number_format($data['overpaid']) }}</td></tr>
          @endif
        </table>
      </div>
      <div class="rpt-status-row">
        <span><strong>{{ number_format($data['students_count'] ?? 0) }}</strong> students billed</span>
        <span><strong>{{ number_format($data['fully_paid'] ?? 0) }}</strong> fully paid</span>
        <span><strong>{{ number_format($data['partly_paid'] ?? 0) }}</strong> partly paid</span>
        <span><strong>{{ number_format($data['not_paid'] ?? 0) }}</strong> no payment yet</span>
      </div>
    </div>

    <div class="row">
      <!-- Class Breakdown -->
      <div class="col-lg-7 mb-4">
        <div class="rpt-card h-100">
          <div class="rpt-card-header">
            <h3 class="rpt-card-title">
              <i class="bx bx-building"></i>
              Collection by Class
            </h3>
          </div>
          <div style="padding: 0; overflow-x: auto;">
            <table class="rpt-table">
              <thead>
              <tr>
                <th>Class</th>
                <th class="num">Students</th>
                <th class="num">Due</th>
                <th class="num">Cash collected</th>
                <th class="num">Outstanding</th>
                <th style="text-align: center;">Rate</th>
                <th style="width: 100px;">Progress</th>
              </tr>
              </thead>
              <tbody>
              @forelse($data['class_breakdown'] ?? [] as $class)
                @php
                  $rate = (float) ($class->rate ?? 0);
                  $rateColor = $rate >= 80 ? 'var(--rpt-success)' : ($rate >= 50 ? 'var(--rpt-warning)' : 'var(--rpt-danger)');
                @endphp
                <tr>
                  <td><strong>{{ $class->class_name }}</strong></td>
                  <td class="num">{{ number_format($class->students ?? 0) }}</td>
                  <td class="num">UGX {{ number_format($class->total_due ?? 0) }}</td>
                  <td class="num">UGX {{ number_format($class->total_collected ?? 0) }}</td>
                  <td class="num">UGX {{ number_format($class->outstanding ?? 0) }}</td>
                  <td style="text-align: center; font-weight: 600; color: {{ $rateColor }};">{{ $rate }}%</td>
                  <td>
                    <div class="rpt-mini-progress">
                      <div class="rpt-mini-progress-fill"
                           style="width: {{ min($rate, 100) }}%; background: {{ $rateColor }};"></div>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" style="text-align: center; color: var(--rpt-text-muted); padding: 30px;">
                    No class data available
                  </td>
                </tr>
              @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Collection Trend Chart -->
      <div class="col-lg-5 mb-4">
        <div class="rpt-card h-100">
          <div class="rpt-card-header">
            <h3 class="rpt-card-title">
              <i class="bx bx-trending-up"></i>
              Daily Cash Collections (This Term)
            </h3>
          </div>
          <div class="rpt-card-body">
            <div id="collectionTrendChart" class="rpt-chart-container"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Methods -->
    @if(!empty($data['payment_methods']))
      <div class="rpt-card">
        <div class="rpt-card-header">
          <h3 class="rpt-card-title">
            <i class="bx bx-credit-card"></i>
            Payment Methods
          </h3>
        </div>
        <div style="padding: 0; overflow-x: auto;">
          <table class="rpt-table">
            <thead>
            <tr>
              <th>Method</th>
              <th style="text-align: center;">Transactions</th>
              <th style="text-align: right;">Amount</th>
              <th style="text-align: right;">% of Total</th>
            </tr>
            </thead>
            <tbody>
            @foreach($data['payment_methods'] as $method)
              @php
                $methodClass = match(strtolower($method->payment_method ?? '')) {
                  'mobile money', 'mobile_money', 'momo' => 'mobile',
                  'cash' => 'cash',
                  'sacco' => 'bank',
                  'bank', 'bank transfer' => 'bank',
                  default => 'other'
                };
                $percentage = ($data['total_collected'] ?? 0) > 0
                  ? round(($method->total ?? 0) / $data['total_collected'] * 100, 1)
                  : 0;
              @endphp
              <tr>
                <td>
                    <span class="rpt-method-badge {{ $methodClass }}">
                      @if($methodClass === 'mobile')
                        <i class="bx bx-mobile"></i>
                      @elseif($methodClass === 'cash')
                        <i class="bx bx-money"></i>
                      @elseif($methodClass === 'bank')
                        <i class="bx {{ strtolower($method->payment_method) === 'sacco' ? 'bx-group' : 'bx-building' }}"></i>
                      @else
                        <i class="bx bx-credit-card"></i>
                      @endif
                      {{ $method->payment_method ?? 'Other' }}
                    </span>
                </td>
                <td style="text-align: center;">{{ number_format($method->count ?? 0) }}</td>
                <td style="text-align: right; font-weight: 600;">UGX {{ number_format($method->total ?? 0) }}</td>
                <td style="text-align: right;">{{ $percentage }}%</td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif

    <!-- Largest balances -->
    @if(!empty($data['top_balances']))
      <div class="rpt-card">
        <div class="rpt-card-header">
          <h3 class="rpt-card-title">
            <i class="bx bx-user-voice"></i>
            Largest Outstanding Balances
          </h3>
        </div>
        <div style="padding: 0; overflow-x: auto;">
          <table class="rpt-table">
            <thead>
            <tr>
              <th>Student</th>
              <th>Code</th>
              <th>Class</th>
              <th>Contact</th>
              <th class="num">Outstanding</th>
            </tr>
            </thead>
            <tbody>
            @foreach($data['top_balances'] as $s)
              <tr>
                <td><strong>{{ $s->name }}</strong></td>
                <td>{{ $s->code ?: '—' }}</td>
                <td>{{ $s->class_name }}</td>
                <td>{{ $s->contact ?: '—' }}</td>
                <td class="num" style="font-weight: 600; color: var(--rpt-danger);">UGX {{ number_format($s->outstanding) }}</td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif

    <!-- Data Source -->
    <div
      style="padding: 14px 18px; background: var(--rpt-surface-secondary); border-radius: var(--rpt-radius); border: 1px solid var(--rpt-border); display: flex; align-items: center; gap: 12px; font-size: 13px;">
      <i class="bx bx-info-circle" style="font-size: 18px; color: var(--rpt-info);"></i>
      <div>
        <strong>Data Source:</strong> Student Statements •
        <span style="color: var(--rpt-text-muted);">All amounts calculated from transaction records for accuracy.</span>
        <a href="{{ route('fee-reports.aged-receivables') }}" style="margin-left: 8px; color: var(--rpt-primary);">
          View Aged Receivables for follow-up actions →
        </a>
      </div>
    </div>

  @else
    <!-- Empty State -->
    <div class="rpt-card">
      <div class="rpt-empty">
        <div class="rpt-empty-icon">
          <i class="bx bx-data"></i>
        </div>
        <h4 style="margin-bottom: 8px;">No Collection Data</h4>
        <p style="color: var(--rpt-text-muted); max-width: 400px; margin: 0 auto;">
          No fees have been billed to any student for this term yet.
          Once you post fees and receive payments, they'll appear here.
        </p>
      </div>
    </div>
  @endif
  </div>
@endsection

@section('page-script')
  <script src="{{ asset('vendor/libs/echarts/echarts.min.js') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      initCollectionTrendChart();
      // Redraw the chart when the theme toggles so axis colours follow it
      new MutationObserver(() => {
        const dom = document.getElementById('collectionTrendChart');
        if (dom && window.echarts) { echarts.dispose(dom); initCollectionTrendChart(); }
      }).observe(document.body, { attributes: true, attributeFilter: ['data-theme'] });
    });

    function initCollectionTrendChart() {
      const chartDom = document.getElementById('collectionTrendChart');
      if (!chartDom) return;

      const chart = echarts.init(chartDom);
      const data = @json($data['daily_collections'] ?? []);

      if (data.length === 0) {
        chartDom.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: var(--rpt-text-muted);">No cash has been received this term</div>';
        return;
      }

      const isDark = (document.body.dataset.theme || localStorage.getItem('theme')) === 'dark';
      const option = {
        tooltip: {
          trigger: 'axis',
          formatter: function(params) {
            const date = params[0].axisValue;
            const amount = params[0].value;
            return `${date}<br/><strong>UGX ${Number(amount).toLocaleString()}</strong>`;
          }
        },
        grid: {
          left: '3%',
          right: '4%',
          bottom: '3%',
          top: '10%',
          containLabel: true
        },
        xAxis: {
          type: 'category',
          data: data.map(d => d.date),
          axisLabel: {
            fontSize: 10,
            color: isDark ? '#94A3B8' : '#868e96',
            rotate: 45
          },
          axisLine: { lineStyle: { color: isDark ? 'rgba(148,163,184,.25)' : '#e9ecef' } }
        },
        yAxis: {
          type: 'value',
          axisLabel: {
            fontSize: 10,
            color: isDark ? '#94A3B8' : '#868e96',
            formatter: function(val) {
              if (val >= 1000000) return (val / 1000000).toFixed(1) + 'M';
              if (val >= 1000) return (val / 1000).toFixed(0) + 'K';
              return val;
            }
          },
          splitLine: { lineStyle: { color: isDark ? 'rgba(148,163,184,.12)' : '#f1f3f5' } }
        },
        series: [{
          data: data.map(d => d.amount),
          type: 'bar',
          barMaxWidth: 20,
          itemStyle: {
            color: '#3b5bdb',
            borderRadius: [4, 4, 0, 0]
          }
        }]
      };

      chart.setOption(option);
      window.addEventListener('resize', () => chart.resize());
    }
  </script>
@endsection
