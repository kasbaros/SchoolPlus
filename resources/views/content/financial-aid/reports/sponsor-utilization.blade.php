@extends('layouts/contentNavbarLayout')
@section('title', 'Sponsor Utilization Report')

@section('page-style')
  <style>
    :root {
      --fa-primary: #0891b2;
      --fa-primary-light: #06b6d4;
      --fa-primary-soft: rgba(8, 145, 178, 0.08);
      --fa-success: #10b981;
      --fa-success-soft: rgba(16, 185, 129, 0.1);
      --fa-danger: #ef4444;
      --fa-danger-soft: rgba(239, 68, 68, 0.1);
      --fa-warning: #f59e0b;
      --fa-warning-soft: rgba(245, 158, 11, 0.1);
      --fa-info: #3b82f6;
      --fa-info-soft: rgba(59, 130, 246, 0.1);
      --fa-purple: #8b5cf6;
      --fa-purple-soft: rgba(139, 92, 246, 0.1);
      --fa-surface: #ffffff;
      --fa-surface-secondary: #f8fafc;
      --fa-surface-tertiary: #f1f5f9;
      --fa-border: #e2e8f0;
      --fa-border-light: #f1f5f9;
      --fa-text-primary: #0f172a;
      --fa-text-secondary: #475569;
      --fa-text-muted: #94a3b8;
      --fa-radius-sm: 8px;
      --fa-radius-md: 12px;
      --fa-radius-lg: 16px;
      --fa-transition: all 0.2s ease;
    }

    .fa-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .fa-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .fa-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-primary-soft);
      border-radius: var(--fa-radius-md);
      color: var(--fa-primary);
      font-size: 1.6rem;
    }

    .fa-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      margin: 0;
    }

    .fa-page-subtitle {
      font-size: 0.875rem;
      color: var(--fa-text-muted);
      margin: 4px 0 0 0;
    }

    .fa-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .fa-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--fa-radius-sm);
      cursor: pointer;
      transition: var(--fa-transition);
      text-decoration: none;
    }

    .fa-btn-primary {
      color: white;
      background: var(--fa-primary);
    }

    .fa-btn-secondary {
      color: var(--fa-text-secondary);
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
    }

    .fa-btn-secondary:hover {
      background: var(--fa-surface-secondary);
    }

    /* Nav Tabs */
    .fa-nav-tabs {
      display: flex;
      gap: 8px;
      padding: 0 24px;
      background: var(--fa-surface);
      border-bottom: 1px solid var(--fa-border);
    }

    .fa-nav-tab {
      padding: 14px 20px;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--fa-text-muted);
      text-decoration: none;
      border-bottom: 2px solid transparent;
      margin-bottom: -1px;
      transition: var(--fa-transition);
    }

    .fa-nav-tab:hover {
      color: var(--fa-text-primary);
    }

    .fa-nav-tab.active {
      color: var(--fa-primary);
      border-bottom-color: var(--fa-primary);
    }

    .fa-nav-tab i {
      margin-right: 8px;
    }

    /* Phones: tabs scroll sideways instead of widening the page. */
    @media (max-width: 768px) {
      .fa-nav-tabs { overflow-x: auto; padding: 0 12px; scrollbar-width: none; }
      .fa-nav-tab { white-space: nowrap; padding: 12px 14px; }
    }

    /* Summary Cards */
    .fa-summary-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1200px) {
      .fa-summary-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 576px) {
      .fa-summary-grid {
        grid-template-columns: 1fr;
      }
    }

    .fa-summary-card {
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .fa-summary-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--fa-radius-sm);
      font-size: 1.4rem;
    }

    .fa-summary-icon.committed {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-summary-icon.received {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-summary-icon.disbursed {
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
    }

    .fa-summary-icon.available {
      background: var(--fa-warning-soft);
      color: var(--fa-warning);
    }

    .fa-summary-content h4 {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--fa-text-muted);
      text-transform: uppercase;
      margin: 0 0 6px 0;
    }

    .fa-summary-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      font-family: 'JetBrains Mono', monospace;
    }

    /* Card */
    .fa-card {
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-lg);
      overflow: hidden;
    }

    .fa-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 24px;
      border-bottom: 1px solid var(--fa-border);
      background: var(--fa-surface-secondary);
      flex-wrap: wrap;
      gap: 12px;
    }

    .fa-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .fa-card-title i {
      color: var(--fa-primary);
    }

    .fa-card-body {
      padding: 0;
    }

    /* Filter Form */
    .fa-filter-form {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .fa-filter-form select {
      padding: 8px 14px;
      font-size: 0.875rem;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
      background: var(--fa-surface);
      min-width: 200px;
    }

    /* Table */
    .fa-table {
      width: 100%;
      border-collapse: collapse;
    }

    .fa-table th {
      text-align: left;
      padding: 14px 20px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--fa-text-muted);
      text-transform: uppercase;
      background: var(--fa-surface-tertiary);
      border-bottom: 1px solid var(--fa-border);
    }

    .fa-table td {
      padding: 16px 20px;
      font-size: 0.875rem;
      color: var(--fa-text-secondary);
      border-bottom: 1px solid var(--fa-border-light);
      vertical-align: middle;
    }

    .fa-table tr:last-child td {
      border-bottom: none;
    }

    .fa-table tr:hover td {
      background: var(--fa-surface-secondary);
    }

    .fa-sponsor-cell {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .fa-sponsor-avatar {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--fa-radius-sm);
      font-size: 1rem;
    }

    .fa-sponsor-name {
      font-weight: 600;
      color: var(--fa-text-primary);
    }

    .fa-sponsor-code {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
    }

    .fa-amount {
      font-family: 'JetBrains Mono', monospace;
      font-weight: 600;
    }

    .fa-amount-success {
      color: var(--fa-success);
    }

    .fa-amount-primary {
      color: var(--fa-primary);
    }

    /* Progress Bar */
    .fa-progress-cell {
      width: 150px;
    }

    .fa-progress-bar {
      height: 8px;
      background: var(--fa-surface-tertiary);
      border-radius: 4px;
      overflow: hidden;
    }

    .fa-progress-fill {
      height: 100%;
      border-radius: 4px;
      transition: width 0.3s ease;
    }

    .fa-progress-fill.low {
      background: var(--fa-danger);
    }

    .fa-progress-fill.medium {
      background: var(--fa-warning);
    }

    .fa-progress-fill.high {
      background: var(--fa-success);
    }

    .fa-progress-label {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
      margin-top: 4px;
    }

    /* Type Badge */
    .fa-type-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 20px;
      text-transform: capitalize;
    }

    .fa-type-badge.ngo {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-type-badge.corporate {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-type-badge.government {
      background: var(--fa-purple-soft);
      color: var(--fa-purple);
    }

    .fa-type-badge.individual {
      background: var(--fa-warning-soft);
      color: var(--fa-warning);
    }

    /* Empty State */
    .fa-empty-state {
      text-align: center;
      padding: 80px 20px;
    }

    .fa-empty-icon {
      width: 80px;
      height: 80px;
      margin: 0 auto 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-surface-tertiary);
      border-radius: 50%;
      font-size: 2rem;
      color: var(--fa-text-muted);
    }

    .fa-empty-title {
      font-size: 1.125rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin: 0 0 8px 0;
    }

    .fa-empty-text {
      font-size: 0.875rem;
      color: var(--fa-text-muted);
      margin: 0;
    }

    /* Print Styles */
    /* Dark mode */
    html body[data-theme="dark"] {
      --fa-primary: #22D3EE;
      --fa-primary-soft: rgba(34, 211, 238, 0.12);
      --fa-success: #34D399;
      --fa-success-soft: rgba(52, 211, 153, 0.14);
      --fa-danger: #F87171;
      --fa-danger-soft: rgba(248, 113, 113, 0.14);
      --fa-warning: #FBBF24;
      --fa-warning-soft: rgba(251, 191, 36, 0.14);
      --fa-info: #60A5FA;
      --fa-info-soft: rgba(96, 165, 250, 0.14);
      --fa-purple: #A78BFA;
      --fa-purple-soft: rgba(167, 139, 250, 0.14);
      --fa-surface: rgba(17, 24, 39, 0.62);
      --fa-surface-secondary: rgba(255, 255, 255, 0.04);
      --fa-surface-tertiary: rgba(255, 255, 255, 0.06);
      --fa-border: rgba(148, 163, 184, 0.16);
      --fa-border-light: rgba(148, 163, 184, 0.10);
      --fa-text-primary: #F1F5F9;
      --fa-text-secondary: #CBD5E1;
      --fa-text-muted: #94A3B8;
    }
    html body[data-theme="dark"] :is(.fa-card, .fa-summary-card, .fa-nav-tabs) {
      background: var(--fa-surface) !important;
      background-color: var(--fa-surface) !important;
      border-color: var(--fa-border) !important;
    }
    html body[data-theme="dark"] .fa-card-header,
    html body[data-theme="dark"] .fa-card tfoot {
      background: var(--fa-surface-secondary) !important;
    }
    html body[data-theme="dark"] .fa-table th {
      background: rgba(30, 41, 59, 0.92);
      border-color: var(--fa-border);
    }
    html body[data-theme="dark"] .fa-table td { border-color: var(--fa-border-light); }
    html body[data-theme="dark"] .fa-filter-form select {
      background-color: rgba(15, 23, 42, 0.7) !important;
      color: #E2E8F0 !important;
      border-color: var(--fa-border) !important;
    }
    html body[data-theme="dark"] .fa-filter-form select option { background: #0F172A; color: #E2E8F0; }
    html body[data-theme="dark"] .fa-btn.fa-btn-secondary {
      background-color: rgba(15, 23, 42, 0.55) !important;
      background: rgba(15, 23, 42, 0.55) !important;
      color: #E2E8F0 !important;
      border-color: var(--fa-border) !important;
    }
    html body[data-theme="dark"] .fa-btn.fa-btn-secondary:hover { background-color: rgba(30, 41, 59, 0.85) !important; }
    html body[data-theme="dark"] .fa-btn.fa-btn-primary { color: #0B1220; }

    @media print {
      .fa-nav-tabs, .fa-header-actions, .fa-filter-form {
        display: none !important;
      }

      .fa-card {
        border: none;
        box-shadow: none;
      }
    }

    /* Kit bridge: inside the SP kit the --fa-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --fa-border: var(--tk-border);
      --fa-border-light: var(--tk-border);
      --fa-danger: var(--tk-bad);
      --fa-danger-soft: var(--tk-bad-soft);
      --fa-primary: var(--tk-primary);
      --fa-primary-light: var(--tk-primary-strong);
      --fa-primary-soft: var(--tk-primary-soft);
      --fa-radius-md: var(--tk-radius);
      --fa-success: var(--tk-ok);
      --fa-success-soft: var(--tk-ok-soft);
      --fa-surface: var(--tk-surface);
      --fa-surface-secondary: var(--tk-surface-2);
      --fa-surface-tertiary: var(--tk-surface-2);
      --fa-text-muted: var(--tk-ink-3);
      --fa-text-primary: var(--tk-ink);
      --fa-text-secondary: var(--tk-ink-2);
      --fa-warning: var(--tk-warn);
      --fa-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --fa-info: #93c5fd;
      --fa-info-soft: rgba(59, 130, 246, .14);
      --fa-purple: #c4b5fd;
      --fa-purple-soft: rgba(139, 92, 246, .14);
    }
    .sp-page.fa-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .fa-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

    /* Beneficiary drill-down */
    a.fa-sponsor-link { text-decoration: none; }
    a.fa-sponsor-link:hover, a.fa-sponsor-link:focus-visible { color: var(--fa-primary); text-decoration: underline; }
    .fa-ben-toggle {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 6px 10px; border: 1px solid var(--fa-border); border-radius: var(--fa-radius-sm);
      background: var(--fa-surface); color: var(--fa-text-secondary); font-size: 0.8rem; cursor: pointer;
      transition: background-color 150ms ease, border-color 150ms ease;
    }
    .fa-ben-toggle:hover { background: var(--fa-surface-secondary); border-color: var(--fa-primary); }
    .fa-ben-toggle:active { transform: scale(0.97); }
    .fa-ben-toggle:focus-visible { outline: 2px solid var(--fa-primary); outline-offset: 2px; }
    .fa-ben-toggle .bx { font-size: 1rem; transition: transform 180ms cubic-bezier(0.23, 1, 0.32, 1); }
    .fa-ben-toggle[aria-expanded="true"] .bx { transform: rotate(180deg); }
    .fa-ben-count { font-weight: 600; color: var(--fa-text-primary); }
    .fa-ben-none { color: var(--fa-text-muted); font-size: 0.8rem; }
    .fa-table tr.fa-ben-row > td, .fa-table tr.fa-ben-row:hover > td { padding: 0 20px 16px; background: var(--fa-surface-secondary); }
    .fa-ben-wrap { overflow-x: auto; border: 1px solid var(--fa-border); border-radius: var(--fa-radius-sm); background: var(--fa-surface); }
    .fa-ben-table { width: 100%; border-collapse: collapse; min-width: 640px; }
    .fa-ben-table caption { caption-side: top; padding: 10px 14px 4px; font-size: 0.75rem; color: var(--fa-text-muted); }
    .fa-ben-table th { padding: 8px 14px; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; color: var(--fa-text-muted); border-bottom: 1px solid var(--fa-border); text-align: left; }
    .fa-ben-table td { padding: 10px 14px; font-size: 0.85rem; color: var(--fa-text-secondary); border-bottom: 1px solid var(--fa-border-light); }
    .fa-ben-table tr:last-child td { border-bottom: none; }
    .fa-ben-table .fa-num { text-align: right; white-space: nowrap; }
    .fa-ben-name { font-weight: 600; color: var(--fa-text-primary); text-decoration: none; }
    .fa-ben-link { color: var(--fa-text-secondary); text-decoration: none; }
    .fa-ben-name:hover, .fa-ben-link:hover { color: var(--fa-primary); text-decoration: underline; }
    .fa-ben-status { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 600; background: var(--fa-surface-secondary); color: var(--fa-text-secondary); }
    .fa-ben-status.active { background: var(--fa-success-soft); color: var(--fa-success); }
    @media print {
      .fa-ben-row { display: table-row !important; }
      .fa-ben-toggle .bx { display: none; }
    }

  </style>
@endsection

@section('content')
@include('_partials.print-school-header', ['title' => 'Sponsor utilization report', 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
<div class="sp-page fa-hub">
  <x-sp.page-header eyebrow="Reports" title="Sponsor Utilization Report" lede="Track funding commitments, receipts, and disbursements by sponsor">
    <x-slot:actions>
        <button onclick="window.print()" class="sp-button sp-quiet">
        <i class="bx bx-printer"></i> Print
        </button>
        <a href="{{ route('financial-aid.sponsors.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-donate-heart"></i> Manage Sponsors
        </a>
    </x-slot:actions>
  </x-sp.page-header>
  <!-- Summary Cards -->
  <div class="fa-summary-grid">
    <div class="fa-summary-card">
      <div class="fa-summary-icon committed"><i class="bx bx-file"></i></div>
      <div class="fa-summary-content">
        <h4>Total Committed</h4>
        <div class="fa-summary-value">{{ $summary['formatted_committed'] }}</div>
      </div>
    </div>
    <div class="fa-summary-card">
      <div class="fa-summary-icon received"><i class="bx bx-check-circle"></i></div>
      <div class="fa-summary-content">
        <h4>Total Received</h4>
        <div class="fa-summary-value">{{ $summary['formatted_received'] }}</div>
      </div>
    </div>
    <div class="fa-summary-card">
      <div class="fa-summary-icon disbursed"><i class="bx bx-transfer"></i></div>
      <div class="fa-summary-content">
        <h4>Total Disbursed</h4>
        <div class="fa-summary-value">{{ $summary['formatted_disbursed'] }}</div>
      </div>
    </div>
    <div class="fa-summary-card">
      <div class="fa-summary-icon available"><i class="bx bx-wallet"></i></div>
      <div class="fa-summary-content">
        <h4>Available Balance</h4>
        <div class="fa-summary-value">{{ $summary['formatted_available'] }}</div>
      </div>
    </div>
  </div>

  <!-- Navigation Tabs -->
  <div class="fa-nav-tabs">
    <a href="{{ route('financial-aid.sponsors.index') }}" class="fa-nav-tab">
      <i class="bx bx-donate-heart"></i> Sponsors
    </a>
    <a href="{{ route('financial-aid.programs.index') }}" class="fa-nav-tab">
      <i class="bx bx-folder"></i> Programs
    </a>
    <a href="{{ route('financial-aid.awards.index') }}" class="fa-nav-tab">
      <i class="bx bx-medal"></i> Awards
    </a>
    <a href="{{ route('financial-aid.reports.sponsor-utilization') }}" class="fa-nav-tab active">
      <i class="bx bx-bar-chart-alt-2"></i> Reports
    </a>
  </div>

  <!-- Report Table -->
  <div class="fa-card" style="border-top-left-radius: 0; border-top-right-radius: 0;">
    <div class="fa-card-header">
      <h3 class="fa-card-title">
        <i class="bx bx-table"></i> Utilization by Sponsor
      </h3>
      <form method="GET" class="fa-filter-form">
        <select name="term_id" onchange="this.form.submit()">
          <option value="">All Terms</option>
          @foreach($terms as $term)
            <option value="{{ $term->id }}" {{ $selectedTermId == $term->id ? 'selected' : '' }}>
              {{ $term->type }} - {{ $term->academic_year }}
            </option>
          @endforeach
        </select>
      </form>
    </div>
    <div class="fa-card-body">
      @if($report->isEmpty())
        <div class="fa-empty-state">
          <div class="fa-empty-icon">
            <i class="bx bx-bar-chart"></i>
          </div>
          <h3 class="fa-empty-title">No Sponsor Data</h3>
          <p class="fa-empty-text">Add sponsors and record their contributions to see utilization data.</p>
        </div>
      @else
        <table class="fa-table">
          <thead>
          <tr>
            <th>Sponsor</th>
            <th>Type</th>
            <th>Committed</th>
            <th>Received</th>
            <th>Disbursed</th>
            <th>Utilization</th>
            <th>Available</th>
            <th>Beneficiaries</th>
          </tr>
          </thead>
          <tbody>
          @foreach($report as $row)
            <tr>
              <td>
                <div class="fa-sponsor-cell">
                  <div class="fa-sponsor-avatar" style="background: var(--fa-primary-soft); color: var(--fa-primary);">
                    <i class="bx bx-building-house"></i>
                  </div>
                  <div>
                    <a href="{{ route('financial-aid.sponsors.show', $row['sponsor_id']) }}" class="fa-sponsor-name fa-sponsor-link">{{ $row['sponsor_name'] }}</a>
                    @if($row['sponsor_code'])
                      <div class="fa-sponsor-code">{{ $row['sponsor_code'] }}</div>
                    @endif
                  </div>
                </div>
              </td>
              <td>
                <span class="fa-type-badge {{ $row['sponsor_type'] }}">{{ ucfirst($row['sponsor_type']) }}</span>
              </td>
              <td>
                <span class="fa-amount">UGX {{ number_format($row['total_committed']) }}</span>
              </td>
              <td>
                <span class="fa-amount fa-amount-success">UGX {{ number_format($row['total_received']) }}</span>
              </td>
              <td>
                <span class="fa-amount fa-amount-primary">UGX {{ number_format($row['total_disbursed']) }}</span>
              </td>
              <td>
                <div class="fa-progress-cell">
                  @php
                    $rate = $row['utilization_rate'];
                    $progressClass = $rate < 30 ? 'low' : ($rate < 70 ? 'medium' : 'high');
                  @endphp
                  <div class="fa-progress-bar">
                    <div class="fa-progress-fill {{ $progressClass }}" style="width: {{ min(100, $rate) }}%"></div>
                  </div>
                  <div class="fa-progress-label">{{ $rate }}% utilized</div>
                </div>
              </td>
              <td>
                <span class="fa-amount">UGX {{ number_format($row['available_balance']) }}</span>
              </td>
              <td>
                @if($row['beneficiary_count'] > 0)
                  <button type="button" class="fa-ben-toggle" aria-expanded="false"
                          aria-controls="fa-ben-{{ $row['sponsor_id'] }}">
                    <span class="fa-ben-count">{{ $row['beneficiary_count'] }}</span>
                    {{ \Illuminate\Support\Str::plural('student', $row['beneficiary_count']) }}
                    <i class="bx bx-chevron-down" aria-hidden="true"></i>
                  </button>
                @else
                  <span class="fa-ben-none">None</span>
                @endif
              </td>
            </tr>
            @if($row['beneficiary_count'] > 0)
              <tr class="fa-ben-row" id="fa-ben-{{ $row['sponsor_id'] }}" hidden>
                <td colspan="8">
                  <div class="fa-ben-wrap">
                    <table class="fa-ben-table">
                      <caption>Students supported by {{ $row['sponsor_name'] }}</caption>
                      <thead>
                      <tr>
                        <th scope="col">Student</th>
                        <th scope="col">Class</th>
                        <th scope="col">Program</th>
                        <th scope="col">Coverage</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="fa-num">Disbursed{{ $selectedTermId ? ' this term' : '' }}</th>
                      </tr>
                      </thead>
                      <tbody>
                      @foreach($row['beneficiaries'] as $b)
                        <tr>
                          <td>
                            <a href="{{ route('students.show', $b['student_id']) }}" class="fa-ben-name">{{ $b['student_name'] }}</a>
                            @if($b['student_code'])
                              <div class="fa-sponsor-code">{{ $b['student_code'] }}</div>
                            @endif
                          </td>
                          <td>{{ $b['class_name'] ?? '—' }}</td>
                          <td>
                            <a href="{{ route('financial-aid.awards.show', $b['award_id']) }}" class="fa-ben-link">{{ $b['program_name'] }}</a>
                          </td>
                          <td>{{ $b['coverage'] }}</td>
                          <td><span class="fa-ben-status {{ $b['status'] }}">{{ ucfirst($b['status']) }}</span></td>
                          <td class="fa-num"><span class="fa-amount">UGX {{ number_format($b['disbursed']) }}</span></td>
                        </tr>
                      @endforeach
                      </tbody>
                    </table>
                  </div>
                </td>
              </tr>
            @endif
          @endforeach
          </tbody>
          <tfoot style="background: var(--fa-surface-secondary);">
          <tr>
            <td colspan="2" style="font-weight: 600; color: var(--fa-text-primary);">TOTAL</td>
            <td><span class="fa-amount">UGX {{ number_format($report->sum('total_committed')) }}</span></td>
            <td><span class="fa-amount fa-amount-success">UGX {{ number_format($report->sum('total_received')) }}</span>
            </td>
            <td><span
                class="fa-amount fa-amount-primary">UGX {{ number_format($report->sum('total_disbursed')) }}</span></td>
            <td>
              @php
                $totalReceived = $report->sum('total_received');
                $totalDisbursed = $report->sum('total_disbursed');
                $overallRate = $totalReceived > 0 ? round(($totalDisbursed / $totalReceived) * 100, 1) : 0;
              @endphp
              <span style="font-weight: 600;">{{ $overallRate }}%</span>
            </td>
            <td><span class="fa-amount">UGX {{ number_format($report->sum('available_balance')) }}</span></td>
            <td><span style="font-weight: 600;">{{ $report->sum('beneficiary_count') }}</span></td>
          </tr>
          </tfoot>
        </table>
      @endif
    </div>
  </div>

  <!-- Report Notes -->
  <div class="mt-4" style="font-size: 0.8rem; color: var(--fa-text-muted);">
    <p class="mb-1"><strong>Report Notes:</strong></p>
    <ul style="padding-left: 20px; margin: 0;">
      <li><strong>Committed:</strong> Total amount pledged by sponsors</li>
      <li><strong>Received:</strong> Actual payments received from sponsors</li>
      <li><strong>Disbursed:</strong> Amount applied to student fees</li>
      <li><strong>Utilization:</strong> Percentage of received funds that have been disbursed</li>
      <li><strong>Available:</strong> Received funds not yet allocated or disbursed</li>
    </ul>
    <p class="mt-2 mb-0">
      Generated on {{ now()->format('F d, Y \a\t h:i A') }}
      @if($currentTerm)
        | Current Term: {{ trim($currentTerm->type . ' ' . $currentTerm->academic_year) }}
      @endif
    </p>
  </div>
</div>
@endsection

@section('page-script')
  <script>
    document.querySelectorAll('.fa-ben-toggle').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var row = document.getElementById(btn.getAttribute('aria-controls'));
        if (!row) return;
        var open = btn.getAttribute('aria-expanded') === 'true';
        btn.setAttribute('aria-expanded', open ? 'false' : 'true');
        row.hidden = open;
      });
    });
  </script>
@endsection
