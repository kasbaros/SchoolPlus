@extends('layouts/contentNavbarLayout')
@section('title', 'Financial Aid Sponsors')

@section('page-style')
  <style>
    /* ============================================
       FINANCIAL AID - SPONSORS MODULE
       Teal/Cyan theme for financial tracking
       ============================================ */

    :root {
      /* Core Palette - Teal theme */
      --fa-primary: #0891b2;
      --fa-primary-light: #06b6d4;
      --fa-primary-dark: #0e7490;
      --fa-primary-soft: rgba(8, 145, 178, 0.08);
      --fa-primary-glow: rgba(8, 145, 178, 0.15);

      /* Status Colors */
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

      /* Surfaces */
      --fa-surface: #ffffff;
      --fa-surface-secondary: #f8fafc;
      --fa-surface-tertiary: #f1f5f9;
      --fa-border: #e2e8f0;
      --fa-border-light: #f1f5f9;

      /* Text */
      --fa-text-primary: #0f172a;
      --fa-text-secondary: #475569;
      --fa-text-muted: #94a3b8;

      /* Effects */
      --fa-shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.04);
      --fa-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --fa-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --fa-shadow-focus: 0 0 0 3px var(--fa-primary-glow);
      --fa-radius-sm: 8px;
      --fa-radius-md: 12px;
      --fa-radius-lg: 16px;
      --fa-transition: all 0.2s ease;
    }

    /* Page Header */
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

    /* Buttons */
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
      transform: translateY(-1px);
      box-shadow: var(--fa-shadow-md);
    }

    .fa-btn-secondary {
      color: var(--fa-text-secondary);
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
    }

    .fa-btn-secondary:hover {
      background: var(--fa-surface-secondary);
      border-color: var(--fa-text-muted);
    }

    .fa-btn-sm {
      padding: 6px 12px;
      font-size: 0.8125rem;
    }

    /* Summary Cards */
    .fa-summary-grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1400px) {
      .fa-summary-grid {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    @media (max-width: 768px) {
      .fa-summary-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 480px) {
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
      align-items: flex-start;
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
      flex-shrink: 0;
    }

    .fa-summary-icon.committed {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-summary-icon.received {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-summary-icon.allocated {
      background: var(--fa-purple-soft);
      color: var(--fa-purple);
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
      letter-spacing: 0.5px;
      margin: 0 0 8px 0;
    }

    .fa-summary-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      font-family: 'JetBrains Mono', monospace;
    }

    .fa-summary-sub {
      font-size: 0.8rem;
      color: var(--fa-text-muted);
      margin-top: 4px;
    }

    /* Table Card */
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
      padding: 0;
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
      letter-spacing: 0.5px;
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

    /* Sponsor Info Cell */
    .fa-sponsor-info {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .fa-sponsor-avatar {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--fa-radius-sm);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .fa-sponsor-name {
      font-weight: 600;
      color: var(--fa-text-primary);
    }

    .fa-sponsor-code {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
      margin-top: 2px;
    }

    /* Type Badge */
    .fa-type-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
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

    .fa-type-badge.religious {
      background: #fce7f3;
      color: #db2777;
    }

    .fa-type-badge.organization {
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
    }

    /* Amount Display */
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

    .fa-amount-warning {
      color: var(--fa-warning);
    }

    /* Progress Bar */
    .fa-progress-container {
      width: 100%;
      max-width: 120px;
    }

    .fa-progress-bar {
      height: 6px;
      background: var(--fa-surface-tertiary);
      border-radius: 3px;
      overflow: hidden;
    }

    .fa-progress-fill {
      height: 100%;
      background: var(--fa-primary);
      border-radius: 3px;
      transition: width 0.3s ease;
    }

    .fa-progress-label {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
      margin-top: 4px;
    }

    /* Status Badge */
    .fa-status-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 20px;
    }

    .fa-status-badge.active {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-status-badge.inactive {
      background: var(--fa-surface-tertiary);
      color: var(--fa-text-muted);
    }

    /* Actions */
    .fa-actions {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .fa-action-btn {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
      background: var(--fa-surface);
      color: var(--fa-text-muted);
      cursor: pointer;
      transition: var(--fa-transition);
    }

    .fa-action-btn:hover {
      background: var(--fa-primary-soft);
      border-color: var(--fa-primary);
      color: var(--fa-primary);
    }

    /* Empty State */
    .fa-empty-state {
      text-align: center;
      padding: 60px 20px;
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
      margin: 0 0 20px 0;
    }

    /* Modal Styles */
    .fa-modal .modal-content {
      border: none;
      border-radius: var(--fa-radius-lg);
      box-shadow: var(--fa-shadow-lg);
    }

    .fa-modal .modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--fa-border);
      background: var(--fa-surface-secondary);
    }

    .fa-modal .modal-title {
      font-size: 1.125rem;
      font-weight: 600;
      color: var(--fa-text-primary);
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
      background: var(--fa-surface-secondary);
    }

    /* Form Styles */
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
      color: var(--fa-text-primary);
      transition: var(--fa-transition);
    }

    .fa-form-input:focus,
    .fa-form-select:focus,
    .fa-form-textarea:focus {
      outline: none;
      border-color: var(--fa-primary);
      box-shadow: var(--fa-shadow-focus);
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

    .fa-form-help {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
      margin-top: 6px;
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
      .fa-card-header { flex-wrap: wrap; gap: 10px; }
      .fa-card-header > div { flex: 1 1 100%; }
    }

    /* Kit bridge: inside the SP kit the --fa-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --fa-border: var(--tk-border);
      --fa-border-light: var(--tk-border);
      --fa-danger: var(--tk-bad);
      --fa-danger-soft: var(--tk-bad-soft);
      --fa-primary: var(--tk-primary);
      --fa-primary-dark: var(--tk-primary-strong);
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
      --fa-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --fa-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --fa-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --fa-shadow-sm: none;
    }
    .sp-page.fa-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .fa-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page fa-hub">
  <x-sp.page-header eyebrow="Financial aid" title="Financial Aid Sponsors" lede="Manage external funders, NGOs, and corporate sponsors">
    <x-slot:actions>
        <a href="{{ route('financial-aid.programs.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-list-ul"></i> Programs
        </a>
        <a href="{{ route('financial-aid.awards.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-medal"></i> Awards
        </a>
        <button class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#createSponsorModal">
        <i class="bx bx-plus"></i> Add Sponsor
        </button>
    </x-slot:actions>
  </x-sp.page-header>
  <!-- Summary Cards -->
  <div class="fa-summary-grid">
    <div class="fa-summary-card">
      <div class="fa-summary-icon committed">
        <i class="bx bx-file"></i>
      </div>
      <div class="fa-summary-content">
        <h4>Total Committed</h4>
        <div class="fa-summary-value">{{ $summary['formatted_committed'] }}</div>
        <div class="fa-summary-sub">{{ $summary['total_sponsors'] }} sponsors</div>
      </div>
    </div>

    <div class="fa-summary-card">
      <div class="fa-summary-icon received">
        <i class="bx bx-check-circle"></i>
      </div>
      <div class="fa-summary-content">
        <h4>Total Received</h4>
        <div class="fa-summary-value">{{ $summary['formatted_received'] }}</div>
        <div class="fa-summary-sub">Actual payments</div>
      </div>
    </div>

    <div class="fa-summary-card">
      <div class="fa-summary-icon allocated">
        <i class="bx bx-user-check"></i>
      </div>
      <div class="fa-summary-content">
        <h4>Total Allocated</h4>
        <div class="fa-summary-value">{{ $summary['formatted_allocated'] }}</div>
        <div class="fa-summary-sub">Assigned to students</div>
      </div>
    </div>

    <div class="fa-summary-card">
      <div class="fa-summary-icon disbursed">
        <i class="bx bx-transfer"></i>
      </div>
      <div class="fa-summary-content">
        <h4>Total Disbursed</h4>
        <div class="fa-summary-value">{{ $summary['formatted_disbursed'] }}</div>
        <div class="fa-summary-sub">Applied to fees</div>
      </div>
    </div>

    <div class="fa-summary-card">
      <div class="fa-summary-icon available">
        <i class="bx bx-wallet"></i>
      </div>
      <div class="fa-summary-content">
        <h4>Available Balance</h4>
        <div class="fa-summary-value">{{ $summary['formatted_available'] }}</div>
        <div class="fa-summary-sub">Ready to allocate</div>
      </div>
    </div>
  </div>

  <!-- Navigation Tabs -->
  <div class="fa-nav-tabs">
    <a href="{{ route('financial-aid.sponsors.index') }}" class="fa-nav-tab active">
      <i class="bx bx-donate-heart"></i> Sponsors
    </a>
    <a href="{{ route('financial-aid.programs.index') }}" class="fa-nav-tab">
      <i class="bx bx-folder"></i> Programs
    </a>
    <a href="{{ route('financial-aid.awards.index') }}" class="fa-nav-tab">
      <i class="bx bx-medal"></i> Awards
    </a>
    <a href="{{ route('financial-aid.reports.sponsor-utilization') }}" class="fa-nav-tab">
      <i class="bx bx-bar-chart-alt-2"></i> Reports
    </a>
  </div>

  <!-- Sponsor Funding Guide -->
  <div class="fa-card"
       style="border-radius: 0; border-bottom: none; background: linear-gradient(135deg, rgba(8, 145, 178, 0.05) 0%, rgba(16, 185, 129, 0.05) 100%);">
    <div style="padding: 16px 24px;">
      <div style="display: flex; align-items: flex-start; gap: 16px;">
        <div
          style="width: 36px; height: 36px; background: var(--fa-primary-soft); border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
          <i class="bx bx-building-house" style="font-size: 1.1rem; color: var(--fa-primary);"></i>
        </div>
        <div style="flex: 1;">
          <h5 style="margin: 0 0 6px 0; font-size: 0.9375rem; font-weight: 600; color: var(--fa-text-primary);">Track
            External Funding</h5>
          <p style="margin: 0; font-size: 0.8125rem; color: var(--fa-text-secondary); line-height: 1.6;">
            Sponsors are external funding sources (e.g., <strong>Mastercard Foundation</strong>, NGOs, government
            agencies).
            Record <strong>commitments</strong> (promised funds) and <strong>payments</strong> (received funds) to track
            utilization.
            Link sponsors to <strong>Programs</strong> to allocate their funding to specific aid types.
          </p>
        </div>
        <button onclick="this.closest('.fa-card').style.display='none'"
                style="background: none; border: none; color: var(--fa-text-muted); cursor: pointer; padding: 4px;">
          <i class="bx bx-x" style="font-size: 1.25rem;"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- Sponsors Table -->
  <div class="fa-card" style="border-top-left-radius: 0; border-top-right-radius: 0;">
    <div class="fa-card-header">
      <h3 class="fa-card-title">
        <i class="bx bx-building-house"></i>
        All Sponsors ({{ $sponsors->count() }})
      </h3>
      <div>
        <input type="text" class="fa-form-input" placeholder="Search sponsors..." id="sponsorSearch"
               style="width: 250px; max-width: 100%;">
      </div>
    </div>
    <div class="fa-card-body">
      @if($sponsors->isEmpty())
        <div class="fa-empty-state">
          <div class="fa-empty-icon">
            <i class="bx bx-donate-heart"></i>
          </div>
          <h3 class="fa-empty-title">No Sponsors Yet</h3>
          <p class="fa-empty-text">Add your first sponsor to start tracking external funding.</p>
          <button class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#createSponsorModal">
            <i class="bx bx-plus"></i> Add Sponsor
          </button>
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
            <th>Status</th>
            <th>Actions</th>
          </tr>
          </thead>
          <tbody>
          @foreach($sponsors as $sponsor)
            <tr>
              <td>
                <div class="fa-sponsor-info">
                  <div class="fa-sponsor-avatar"
                       style="background: {{ $sponsor->type_color }}20; color: {{ $sponsor->type_color }};">
                    <i class="bx {{ $sponsor->type_icon }}"></i>
                  </div>
                  <div>
                    <div class="fa-sponsor-name">{{ $sponsor->name }}</div>
                    @if($sponsor->code)
                      <div class="fa-sponsor-code">{{ $sponsor->code }}</div>
                    @endif
                  </div>
                </div>
              </td>
              <td>
                <span class="fa-type-badge {{ $sponsor->type }}">{{ $sponsor->type_label }}</span>
              </td>
              <td>
                <span class="fa-amount">{{ $sponsor->formatted_committed }}</span>
              </td>
              <td>
                <span class="fa-amount fa-amount-success">{{ $sponsor->formatted_received }}</span>
              </td>
              <td>
                <span class="fa-amount fa-amount-primary">{{ $sponsor->formatted_disbursed }}</span>
              </td>
              <td>
                <div class="fa-progress-container">
                  <div class="fa-progress-bar">
                    <div class="fa-progress-fill" style="width: {{ $sponsor->utilization_rate }}%"></div>
                  </div>
                  <div class="fa-progress-label">{{ $sponsor->utilization_rate }}% utilized</div>
                </div>
              </td>
              <td>
                  <span class="fa-status-badge {{ $sponsor->is_active ? 'active' : 'inactive' }}">
                    <i class="bx {{ $sponsor->is_active ? 'bx-check' : 'bx-x' }}"></i>
                    {{ $sponsor->is_active ? 'Active' : 'Inactive' }}
                  </span>
              </td>
              <td>
                <div class="fa-actions">
                  <a href="{{ route('financial-aid.sponsors.show', $sponsor->id) }}" class="fa-action-btn"
                     title="View Details">
                    <i class="bx bx-show"></i>
                  </a>
                  <button class="fa-action-btn" title="Record Payment"
                          onclick="openPaymentModal({{ $sponsor->id }}, '{{ $sponsor->name }}')">
                    <i class="bx bx-plus-circle"></i>
                  </button>
                  <button class="fa-action-btn" title="Edit" onclick="editSponsor({{ $sponsor->id }})">
                    <i class="bx bx-edit"></i>
                  </button>
                </div>
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </div>

  <!-- Create Sponsor Modal -->
  <div class="modal fade sp-dialog fa-modal" id="createSponsorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-plus-circle"></i> Add New Sponsor
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="{{ route('financial-aid.sponsors.store') }}" method="POST">
          @csrf
          <div class="modal-body">
            <div class="fa-form-row">
              <div class="fa-form-group">
                <label class="fa-form-label required">Sponsor Name</label>
                <input type="text" name="name" class="fa-form-input" required placeholder="e.g., Mastercard Foundation">
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label">Code</label>
                <input type="text" name="code" class="fa-form-input" placeholder="e.g., MCF" maxlength="50">
                <div class="fa-form-help">Short identifier for the sponsor</div>
              </div>
            </div>

            <div class="fa-form-row">
              <div class="fa-form-group">
                <label class="fa-form-label required">Sponsor Type</label>
                <select name="type" class="fa-form-select" required>
                  @foreach($typeOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label">Contact Person</label>
                <input type="text" name="contact_person" class="fa-form-input" placeholder="Primary contact name">
              </div>
            </div>

            <div class="fa-form-row">
              <div class="fa-form-group">
                <label class="fa-form-label">Email</label>
                <input type="email" name="email" class="fa-form-input" placeholder="contact@example.org">
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label">Phone</label>
                <input type="text" name="phone" class="fa-form-input" placeholder="+256...">
              </div>
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Address</label>
              <textarea name="address" class="fa-form-textarea" rows="2" placeholder="Physical address"></textarea>
            </div>

            <div class="fa-form-row">
              <div class="fa-form-group">
                <label class="fa-form-label">Agreement Start Date</label>
                <input type="date"
                       name="agreement_start_date"
                       class="fa-form-input"
                       value="{{ old('agreement_start_date') }}">
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label">Agreement End Date</label>
                <input type="date"
                       name="agreement_end_date"
                       class="fa-form-input"
                       value="{{ old('agreement_end_date') }}">
              </div>
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Agreement/MOU Reference</label>
              <input type="text" name="agreement_reference" class="fa-form-input" placeholder="e.g., MOU-2025-001">
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Notes</label>
              <textarea name="notes" class="fa-form-textarea" rows="3"
                        placeholder="Additional notes about this sponsor..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-check"></i> Create Sponsor
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Record Payment Modal -->
  <div class="modal fade sp-dialog fa-modal" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-money"></i> Record Payment
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="paymentForm" method="POST">
          @csrf
          <div class="modal-body">
            <p class="text-muted mb-4">Recording payment from: <strong id="paymentSponsorName"></strong></p>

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
              <input type="text" name="receipt_number" class="fa-form-input" placeholder="Receipt issued to sponsor">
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
        // Find all date inputs in this form
        this.querySelectorAll('input[type="date"]').forEach(input => {
          // If empty, disable the input so it's not submitted
          if (!input.value || input.value.trim() === '') {
            input.disabled = true;
          }
        });
      });
    });

    // Search functionality
    document.getElementById('sponsorSearch')?.addEventListener('input', function() {
      const searchTerm = this.value.toLowerCase();
      const rows = document.querySelectorAll('.fa-table tbody tr');

      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
      });
    });

    // Open payment modal
    function openPaymentModal(sponsorId, sponsorName) {
      document.getElementById('paymentSponsorName').textContent = sponsorName;
      document.getElementById('paymentForm').action = `/financial-aid/sponsors/${sponsorId}/payment`;
      new bootstrap.Modal(document.getElementById('paymentModal')).show();
    }

    // Edit sponsor
    function editSponsor(id) {
      fetch(`/financial-aid/sponsors/${id}/edit`)
        .then(response => response.json())
        .then(data => {
          // You can implement inline editing or open an edit modal
          console.log(data);
        });
    }

  </script>
@endsection
