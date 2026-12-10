@extends('layouts/contentNavbarLayout')
@section('title', $sponsor->name . ' - Sponsor Details')

@section('page-style')
  <style>
    /* Reuse Financial Aid variables */
    :root {
      --fa-primary: #0891b2;
      --fa-primary-light: #06b6d4;
      --fa-primary-soft: rgba(8, 145, 178, 0.08);
      --fa-primary-glow: rgba(8, 145, 178, 0.15);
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
      --fa-shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.04);
      --fa-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --fa-radius-sm: 8px;
      --fa-radius-md: 12px;
      --fa-radius-lg: 16px;
      --fa-transition: all 0.2s ease;
    }

    /* Page Header */
    .fa-detail-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 20px;
    }

    .fa-detail-title-section {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .fa-detail-avatar {
      width: 72px;
      height: 72px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--fa-radius-md);
      font-size: 2rem;
    }

    .fa-detail-title {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      margin: 0;
    }

    .fa-detail-meta {
      display: flex;
      align-items: center;
      gap: 16px;
      margin-top: 8px;
    }

    .fa-detail-meta-item {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 0.875rem;
      color: var(--fa-text-muted);
    }

    .fa-detail-meta-item i {
      font-size: 1rem;
    }

    .fa-type-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 12px;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 20px;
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

    .fa-btn-primary:hover {
      background: var(--fa-primary-light);
      color: white;
    }

    .fa-btn-secondary {
      color: var(--fa-text-secondary);
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
    }

    .fa-btn-secondary:hover {
      background: var(--fa-surface-secondary);
    }

    .fa-btn-success {
      color: white;
      background: var(--fa-success);
    }

    .fa-btn-success:hover {
      background: #059669;
      color: white;
    }

    /* Financial Summary Cards */
    .fa-finance-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-bottom: 24px;
    }

    @media (max-width: 992px) {
      .fa-finance-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 576px) {
      .fa-finance-grid {
        grid-template-columns: 1fr;
      }
    }

    .fa-finance-card {
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-md);
      padding: 24px;
    }

    .fa-finance-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }

    .fa-finance-label {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--fa-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .fa-finance-icon {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--fa-radius-sm);
      font-size: 1.2rem;
    }

    .fa-finance-icon.committed {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-finance-icon.received {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-finance-icon.disbursed {
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
    }

    .fa-finance-value {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      font-family: 'JetBrains Mono', monospace;
      margin-bottom: 8px;
    }

    .fa-finance-sub {
      font-size: 0.8rem;
      color: var(--fa-text-muted);
    }

    .fa-finance-progress {
      margin-top: 16px;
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

    .fa-progress-fill.success {
      background: var(--fa-success);
    }

    .fa-progress-fill.primary {
      background: var(--fa-primary);
    }

    /* Content Grid */
    .fa-content-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 24px;
    }

    @media (max-width: 1200px) {
      .fa-content-grid {
        grid-template-columns: 1fr;
      }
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
      padding: 24px;
    }

    /* Table */
    .fa-table {
      width: 100%;
      border-collapse: collapse;
    }

    .fa-table th {
      text-align: left;
      padding: 12px 16px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--fa-text-muted);
      text-transform: uppercase;
      background: var(--fa-surface-tertiary);
      border-bottom: 1px solid var(--fa-border);
    }

    .fa-table td {
      padding: 14px 16px;
      font-size: 0.875rem;
      color: var(--fa-text-secondary);
      border-bottom: 1px solid var(--fa-border-light);
    }

    .fa-table tr:last-child td {
      border-bottom: none;
    }

    .fa-table tr:hover td {
      background: var(--fa-surface-secondary);
    }

    .fa-contribution-type {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 20px;
    }

    .fa-contribution-type.commitment {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-contribution-type.payment {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-amount {
      font-family: 'JetBrains Mono', monospace;
      font-weight: 600;
    }

    .fa-amount-success {
      color: var(--fa-success);
    }

    /* Info List */
    .fa-info-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .fa-info-item {
      display: flex;
      align-items: flex-start;
      padding: 14px 0;
      border-bottom: 1px solid var(--fa-border-light);
    }

    .fa-info-item:last-child {
      border-bottom: none;
    }

    .fa-info-icon {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-surface-tertiary);
      border-radius: var(--fa-radius-sm);
      color: var(--fa-text-muted);
      margin-right: 14px;
      flex-shrink: 0;
    }

    .fa-info-content {
      flex: 1;
    }

    .fa-info-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--fa-text-muted);
      text-transform: uppercase;
      margin-bottom: 4px;
    }

    .fa-info-value {
      font-size: 0.9rem;
      color: var(--fa-text-primary);
    }

    /* Programs List */
    .fa-program-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 14px;
      background: var(--fa-surface-secondary);
      border-radius: var(--fa-radius-sm);
      margin-bottom: 12px;
    }

    .fa-program-item:last-child {
      margin-bottom: 0;
    }

    .fa-program-name {
      font-weight: 600;
      color: var(--fa-text-primary);
    }

    .fa-program-meta {
      font-size: 0.8rem;
      color: var(--fa-text-muted);
      margin-top: 4px;
    }

    .fa-badge-count {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 24px;
      height: 24px;
      padding: 0 8px;
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
      border-radius: 12px;
      font-size: 0.75rem;
      font-weight: 600;
    }

    /* Modal */
    .fa-modal .modal-content {
      border: none;
      border-radius: var(--fa-radius-lg);
    }

    .fa-modal .modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--fa-border);
      background: var(--fa-surface-secondary);
    }

    .fa-modal .modal-title {
      font-size: 1.125rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .fa-modal .modal-title i {
      color: var(--fa-primary);
    }

    .fa-modal .modal-body {
      padding: 24px;
    }

    .fa-modal .modal-footer {
      padding: 16px 24px;
      border-top: 1px solid var(--fa-border);
    }

    .fa-form-group {
      margin-bottom: 20px;
    }

    .fa-form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin-bottom: 8px;
    }

    .fa-form-label.required::after {
      content: '*';
      color: var(--fa-danger);
      margin-left: 4px;
    }

    .fa-form-input,
    .fa-form-select,
    .fa-form-textarea {
      width: 100%;
      padding: 10px 14px;
      font-size: 0.875rem;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
      background: var(--fa-surface);
      transition: var(--fa-transition);
    }

    .fa-form-input:focus,
    .fa-form-select:focus,
    .fa-form-textarea:focus {
      outline: none;
      border-color: var(--fa-primary);
      box-shadow: 0 0 0 3px var(--fa-primary-glow);
    }

    .fa-form-row {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }

    @media (max-width: 576px) {
      .fa-form-row {
        grid-template-columns: 1fr;
      }
    }

    /* Empty State */
    .fa-empty-small {
      text-align: center;
      padding: 40px 20px;
      color: var(--fa-text-muted);
    }

    .fa-empty-small i {
      font-size: 2.5rem;
      margin-bottom: 12px;
      opacity: 0.5;
    }

    /* Kit bridge: inside the SP kit the --fa-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --fa-border: var(--tk-border);
      --fa-border-light: var(--tk-border);
      --fa-danger: var(--tk-bad);
      --fa-danger-soft: var(--tk-bad-soft);
      --fa-primary: var(--tk-primary);
      --fa-primary-glow: var(--tk-primary-soft);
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
      --fa-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --fa-shadow-sm: none;
    }
    .sp-page.fa-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .fa-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

    .fa-hub .sp-head-meta.fa-detail-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; margin-top: 8px; }

    /* Beneficiaries */
    .fa-ben-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .fa-ben-wrap .fa-table { min-width: 640px; }
    .fa-ben-wrap .fa-table th.num, .fa-ben-wrap .fa-table td.num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .fa-ben-name { color: var(--fa-text-primary); font-weight: 600; text-decoration: none; }
    .fa-ben-name:hover { color: var(--fa-primary); text-decoration: underline; }
    .fa-ben-code { font-size: 0.75rem; color: var(--fa-text-muted); margin-top: 2px; }
    .fa-ben-program { color: var(--fa-text-secondary); text-decoration: none; }
    .fa-ben-program:hover { color: var(--fa-primary); text-decoration: underline; }
    .fa-ben-status { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 0.72rem; font-weight: 600; background: var(--fa-surface-secondary); color: var(--fa-text-secondary); }
    .fa-ben-status.active { background: var(--fa-success-soft); color: var(--fa-success); }
    .fa-ben-total td { font-weight: 600; color: var(--fa-text-primary); background: var(--fa-surface-tertiary); }
  </style>
@endsection

@section('content')
<div class="sp-page fa-hub">
  <a href="{{ route('financial-aid.sponsors.index') }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> Sponsors</a>

  <x-sp.page-header eyebrow="Sponsor" :title="$sponsor->name">
    <p class="sp-lede sp-head-meta fa-detail-meta">
      @if($sponsor->code)
      <span class="fa-detail-meta-item">
      <i class="bx bx-hash"></i> {{ $sponsor->code }}
      </span>
      @endif
      <span class="fa-type-badge {{ $sponsor->type }}">{{ $sponsor->type_label }}</span>
      @if($sponsor->contact_person)
      <span class="fa-detail-meta-item">
      <i class="bx bx-user"></i> {{ $sponsor->contact_person }}
      </span>
      @endif
    </p>
    <x-slot:actions>
      <button class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#commitmentModal">
        <i class="bx bx-file"></i> Record Commitment
      </button>
      <button class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#paymentModal">
        <i class="bx bx-plus"></i> Record Payment
      </button>
    
    </x-slot:actions>
  </x-sp.page-header>
  <!-- Financial Summary -->
  <div class="fa-finance-grid">
    <div class="fa-finance-card">
      <div class="fa-finance-header">
        <span class="fa-finance-label">Total Committed</span>
        <div class="fa-finance-icon committed"><i class="bx bx-file"></i></div>
      </div>
      <div class="fa-finance-value">{{ $report['financial_summary']['committed']['formatted'] }}</div>
      <div class="fa-finance-sub">Pledged by sponsor</div>
      <div class="fa-finance-progress">
        <div class="fa-progress-bar">
          <div class="fa-progress-fill success"
               style="width: {{ $report['financial_summary']['received']['collection_rate'] }}%"></div>
        </div>
        <div class="fa-finance-sub mt-2">{{ $report['financial_summary']['received']['collection_rate'] }}% collected
        </div>
      </div>
    </div>

    <div class="fa-finance-card">
      <div class="fa-finance-header">
        <span class="fa-finance-label">Total Received</span>
        <div class="fa-finance-icon received"><i class="bx bx-check-circle"></i></div>
      </div>
      <div class="fa-finance-value">{{ $report['financial_summary']['received']['formatted'] }}</div>
      <div class="fa-finance-sub">Actual payments received</div>
      <div class="fa-finance-progress">
        <div class="fa-progress-bar">
          <div class="fa-progress-fill primary"
               style="width: {{ $report['financial_summary']['disbursed']['utilization_rate'] }}%"></div>
        </div>
        <div class="fa-finance-sub mt-2">{{ $report['financial_summary']['disbursed']['utilization_rate'] }}% utilized
        </div>
      </div>
    </div>

    <div class="fa-finance-card">
      <div class="fa-finance-header">
        <span class="fa-finance-label">Available Balance</span>
        <div class="fa-finance-icon disbursed"><i class="bx bx-wallet"></i></div>
      </div>
      <div class="fa-finance-value">{{ $report['financial_summary']['available_balance']['formatted'] }}</div>
      <div class="fa-finance-sub">Ready to allocate to students</div>
      <div class="mt-3">
        <div class="d-flex justify-content-between text-muted" style="font-size: 0.8rem;">
          <span>Disbursed: {{ $report['financial_summary']['disbursed']['formatted'] }}</span>
          <span>{{ $report['beneficiary_count'] }} beneficiaries</span>
        </div>
        @php
          $glRow = \App\Services\accounting\GlPostingService::available() && app(\App\Services\accounting\GlPostingService::class)->settings((int) $sponsor->school_id)?->enabled
            ? collect(app(\App\Services\accounting\GlPostingService::class)->sponsorCheck((int) $sponsor->school_id))->firstWhere('id', $sponsor->id) : null;
        @endphp
        @if ($glRow)
          <div class="d-flex justify-content-between mt-2 {{ abs($glRow['difference']) >= 1 ? 'text-danger fw-semibold' : 'text-muted' }}" style="font-size: 0.8rem;">
            <span>Held in the books (2150): UGX {{ number_format($glRow['ledger']) }}</span>
            <span>{{ abs($glRow['difference']) >= 1 ? 'Differs by ' . number_format($glRow['difference']) : 'Agrees' }}</span>
          </div>
        @endif
      </div>
    </div>
  </div>

  <!-- Content Grid -->
  <div class="fa-content-grid">
    <!-- Left Column - Contributions -->
    <div>
      <div class="fa-card">
        <div class="fa-card-header">
          <h3 class="fa-card-title">
            <i class="bx bx-history"></i> Contribution History
          </h3>
        </div>
        <div class="fa-card-body" style="padding: 0;">
          @if($sponsor->contributions->isEmpty())
            <div class="fa-empty-small">
              <i class="bx bx-receipt"></i>
              <p>No contributions recorded yet</p>
            </div>
          @else
            <table class="fa-table">
              <thead>
              <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Reference</th>
                <th>Recorded By</th>
              </tr>
              </thead>
              <tbody>
              @foreach($sponsor->contributions as $contribution)
                <tr>
                  <td>{{ $contribution->contribution_date->format('M d, Y') }}</td>
                  <td>
                      <span class="fa-contribution-type {{ $contribution->contribution_type }}">
                        <i class="bx {{ $contribution->is_payment ? 'bx-check' : 'bx-file' }}"></i>
                        {{ $contribution->contribution_type_label }}
                      </span>
                  </td>
                  <td>
                      <span class="fa-amount {{ $contribution->is_payment ? 'fa-amount-success' : '' }}">
                        {{ $contribution->formatted_amount }}
                      </span>
                  </td>
                  <td>
                    @if($contribution->reference_number)
                      {{ $contribution->reference_number }}
                    @elseif($contribution->receipt_number)
                      RCP: {{ $contribution->receipt_number }}
                    @else
                      <span class="text-muted">-</span>
                    @endif
                  </td>
                  <td>{{ $contribution->receivedBy->name ?? '-' }}</td>
                </tr>
              @endforeach
              </tbody>
            </table>
          @endif
        </div>
      </div>

      <!-- Beneficiaries -->
      <div class="fa-card mt-4" id="beneficiaries">
        <div class="fa-card-header">
          <h3 class="fa-card-title">
            <i class="bx bx-group"></i> Beneficiaries
          </h3>
          <span class="fa-badge-count">{{ $report['beneficiaries']->count() }} {{ Str::plural('award', $report['beneficiaries']->count()) }}</span>
        </div>
        <div class="fa-card-body" style="padding: 0;">
          @if($report['beneficiaries']->isEmpty())
            <div class="fa-empty-small">
              <i class="bx bx-user-x"></i>
              <p>No students are funded through this sponsor's programs yet</p>
            </div>
          @else
            <div class="fa-ben-wrap">
              <table class="fa-table">
                <thead>
                <tr>
                  <th>Student</th>
                  <th>Class</th>
                  <th>Program</th>
                  <th>Coverage</th>
                  <th>Status</th>
                  <th class="num">Disbursed (UGX)</th>
                </tr>
                </thead>
                <tbody>
                @foreach($report['beneficiaries'] as $b)
                  <tr>
                    <td>
                      <a href="{{ route('students.show', $b['student_id']) }}" class="fa-ben-name">{{ $b['student_name'] }}</a>
                      @if($b['student_code'])
                        <div class="fa-ben-code">{{ $b['student_code'] }}</div>
                      @endif
                    </td>
                    <td>{{ $b['class_name'] ?: '-' }}</td>
                    <td>
                      <a href="{{ route('financial-aid.awards.show', $b['award_id']) }}" class="fa-ben-program">{{ $b['program_name'] }}</a>
                    </td>
                    <td>{{ $b['coverage'] }}</td>
                    <td><span class="fa-ben-status {{ $b['status'] }}">{{ ucfirst($b['status']) }}</span></td>
                    <td class="num">{{ number_format($b['disbursed']) }}</td>
                  </tr>
                @endforeach
                </tbody>
                @if($report['beneficiaries']->count() > 1)
                  <tfoot>
                  <tr class="fa-ben-total">
                    <td colspan="5">Total paid out</td>
                    <td class="num">{{ number_format($report['beneficiaries']->sum('disbursed')) }}</td>
                  </tr>
                  </tfoot>
                @endif
              </table>
            </div>
          @endif
        </div>
      </div>

      <!-- Linked Programs -->
      <div class="fa-card mt-4">
        <div class="fa-card-header">
          <h3 class="fa-card-title">
            <i class="bx bx-folder"></i> Linked Programs
          </h3>
          <a href="{{ route('financial-aid.programs.index') }}" class="sp-button sp-quiet"
             style="padding: 6px 12px; font-size: 0.8rem;">
            <i class="bx bx-plus"></i> Link Program
          </a>
        </div>
        <div class="fa-card-body">
          @if($sponsor->programs->isEmpty())
            <div class="fa-empty-small">
              <i class="bx bx-folder-open"></i>
              <p>No programs linked to this sponsor</p>
            </div>
          @else
            @foreach($sponsor->programs as $program)
              <div class="fa-program-item">
                <div>
                  <div class="fa-program-name">{{ $program->name }}</div>
                  <div class="fa-program-meta">
                    {{ ucfirst($program->type) }} • {{ $program->coverage_description }}
                  </div>
                </div>
                <span class="fa-badge-count">{{ $program->awards_count ?? 0 }} awards</span>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </div>

    <!-- Right Column - Info -->
    <div>
      <div class="fa-card">
        <div class="fa-card-header">
          <h3 class="fa-card-title">
            <i class="bx bx-info-circle"></i> Sponsor Details
          </h3>
        </div>
        <div class="fa-card-body" style="padding: 16px 24px;">
          <ul class="fa-info-list">
            @if($sponsor->email)
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-envelope"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Email</div>
                  <div class="fa-info-value">{{ $sponsor->email }}</div>
                </div>
              </li>
            @endif

            @if($sponsor->phone)
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-phone"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Phone</div>
                  <div class="fa-info-value">{{ $sponsor->phone }}</div>
                </div>
              </li>
            @endif

            @if($sponsor->address)
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-map"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Address</div>
                  <div class="fa-info-value">{{ $sponsor->address }}</div>
                </div>
              </li>
            @endif

            @if($sponsor->agreement_reference)
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-file"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Agreement Reference</div>
                  <div class="fa-info-value">{{ $sponsor->agreement_reference }}</div>
                </div>
              </li>
            @endif

            @if($sponsor->agreement_start_date || $sponsor->agreement_end_date)
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-calendar"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Agreement Period</div>
                  <div class="fa-info-value">
                    {{ $sponsor->agreement_start_date?->format('M d, Y') ?? 'N/A' }}
                    -
                    {{ $sponsor->agreement_end_date?->format('M d, Y') ?? 'Ongoing' }}
                  </div>
                </div>
              </li>
            @endif

            <li class="fa-info-item">
              <div class="fa-info-icon"><i class="bx bx-user-plus"></i></div>
              <div class="fa-info-content">
                <div class="fa-info-label">Created</div>
                <div class="fa-info-value">
                  {{ $sponsor->created_at->format('M d, Y') }}
                  @if($sponsor->creator)
                    by {{ $sponsor->creator->name }}
                  @endif
                </div>
              </div>
            </li>
          </ul>

          @if($sponsor->notes)
            <div class="mt-4 pt-3 border-top">
              <div class="fa-info-label mb-2">Notes</div>
              <p class="text-muted" style="font-size: 0.875rem; margin: 0;">{{ $sponsor->notes }}</p>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>

  <!-- Commitment Modal -->
  <div class="modal fade sp-dialog fa-modal" id="commitmentModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-file"></i> Record Commitment
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="{{ route('financial-aid.sponsors.commitment', $sponsor->id) }}" method="POST"
              data-sp-confirm="The pledge is added to this sponsor's committed total."
              data-sp-confirm-level="strong" data-sp-confirm-title="Record this commitment?"
              data-sp-confirm-button="Record commitment"
              data-sp-confirm-summary="{{ json_encode([["Sponsor", $sponsor->name]]) }}"
              data-sp-confirm-fields='[["Amount","amount","money"],["Date","contribution_date"],["Academic year","academic_year"]]'>
          @csrf
          <div class="modal-body">
            <div class="fa-form-row">
              <div class="fa-form-group">
                <label class="fa-form-label required">Amount (UGX)</label>
                <input type="number" name="amount" class="fa-form-input" required min="1" placeholder="0">
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label required">Commitment Date</label>
                <input type="date" name="contribution_date" class="fa-form-input" required value="{{ date('Y-m-d') }}">
              </div>
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Academic Year</label>
              <input type="text" name="academic_year" class="fa-form-input" placeholder="e.g., 2025">
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Description</label>
              <textarea name="description" class="fa-form-textarea" rows="3"
                        placeholder="Details about this commitment..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-check"></i> Record Commitment
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Payment Modal -->
  <div class="modal fade sp-dialog fa-modal" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-money"></i> Record Payment
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="{{ route('financial-aid.sponsors.payment', $sponsor->id) }}" method="POST"
              data-sp-confirm="The money is added to this sponsor's received total and can be paid out to students."
              data-sp-confirm-level="strong" data-sp-confirm-title="Record this payment?"
              data-sp-confirm-button="Record payment"
              data-sp-confirm-note="Check the amount against the bank slip or receipt."
              data-sp-confirm-summary="{{ json_encode([["Sponsor", $sponsor->name]]) }}"
              data-sp-confirm-fields='[["Amount","amount","money"],["Date","contribution_date"],["Method","payment_method"],["Reference","reference_number"]]'>
          @csrf
          <div class="modal-body">
            <div class="fa-form-row">
              <div class="fa-form-group">
                <label class="fa-form-label required">Amount (UGX)</label>
                <input type="number" name="amount" class="fa-form-input" required min="1" placeholder="0">
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label required">Payment Date</label>
                <input type="date" name="contribution_date" class="fa-form-input" required value="{{ date('Y-m-d') }}">
              </div>
            </div>

            <div class="fa-form-row">
              <div class="fa-form-group">
                <label class="fa-form-label required">Payment Method</label>
                <select name="payment_method" class="fa-form-select" required>
                  <option value="bank_transfer">Bank Transfer</option>
                  <option value="cheque">Cheque</option>
                  <option value="cash">Cash</option>
                  <option value="mobile_money">Mobile Money</option>
                  <option value="other">Other</option>
                </select>
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label">Reference Number</label>
                <input type="text" name="reference_number" class="fa-form-input" placeholder="Bank ref / Cheque no.">
              </div>
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Bank Name</label>
              <input type="text" name="bank_name" class="fa-form-input" placeholder="e.g., Stanbic Bank">
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Receipt Number</label>
              <input type="text" name="receipt_number" class="fa-form-input" placeholder="Receipt issued">
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Description</label>
              <textarea name="description" class="fa-form-textarea" rows="2"
                        placeholder="Payment details..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-check"></i> Record Payment
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
  <script>
    // Clean empty date fields before form submission to prevent DateMalformedStringException
    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', function(e) {
        this.querySelectorAll('input[type="date"]').forEach(input => {
          if (!input.value || input.value.trim() === '') {
            input.disabled = true;
          }
        });
      });
    });

  </script>
@endsection
