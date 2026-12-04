@extends('layouts/contentNavbarLayout')
@section('title', 'Financial Aid Awards')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
@endsection

@section('page-style')
  <style>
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
      --fa-orange: #f97316;
      --fa-orange-soft: rgba(249, 115, 22, 0.1);
      --fa-surface: #ffffff;
      --fa-surface-secondary: #f8fafc;
      --fa-surface-tertiary: #f1f5f9;
      --fa-border: #e2e8f0;
      --fa-border-light: #f1f5f9;
      --fa-text-primary: #0f172a;
      --fa-text-secondary: #475569;
      --fa-text-muted: #94a3b8;
      --fa-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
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

    .fa-btn-sm {
      padding: 6px 12px;
      font-size: 0.8125rem;
    }

    /* Summary Grid */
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

    .fa-summary-icon.total {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-summary-icon.active {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-summary-icon.pending {
      background: var(--fa-warning-soft);
      color: var(--fa-warning);
    }

    .fa-summary-icon.disbursed {
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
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
      .fa-filter-bar { gap: 10px; padding: 12px 16px; }
      .fa-filter-bar > * { flex: 1 1 140px; min-width: 0; max-width: 100%; }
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

    /* Filter Bar */
    .fa-filter-bar {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 16px 24px;
      background: var(--fa-surface);
      border-bottom: 1px solid var(--fa-border-light);
      flex-wrap: wrap;
    }

    .fa-filter-bar input, .fa-filter-bar select {
      padding: 8px 14px;
      font-size: 0.875rem;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
      background: var(--fa-surface);
    }

    .fa-filter-bar input:focus, .fa-filter-bar select:focus {
      outline: none;
      border-color: var(--fa-primary);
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

    /* Student Cell */
    .fa-student-cell {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .fa-student-avatar {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
      border-radius: var(--fa-radius-sm);
      font-weight: 600;
      font-size: 0.875rem;
    }

    .fa-student-name {
      font-weight: 600;
      color: var(--fa-text-primary);
    }

    .fa-student-code {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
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
    }

    .fa-type-badge.scholarship {
      background: var(--fa-purple-soft);
      color: var(--fa-purple);
    }

    .fa-type-badge.bursary {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-type-badge.discount {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-type-badge.waiver {
      background: var(--fa-orange-soft);
      color: var(--fa-orange);
    }

    .fa-type-badge.sponsorship {
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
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

    .fa-status-badge.pending {
      background: var(--fa-warning-soft);
      color: var(--fa-warning);
    }

    .fa-status-badge.approved {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-status-badge.active {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-status-badge.suspended {
      background: var(--fa-danger-soft);
      color: var(--fa-danger);
    }

    .fa-status-badge.completed {
      background: var(--fa-surface-tertiary);
      color: var(--fa-text-muted);
    }

    .fa-status-badge.revoked {
      background: var(--fa-danger-soft);
      color: var(--fa-danger);
    }

    .fa-status-badge.expired {
      background: var(--fa-surface-tertiary);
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
      text-decoration: none;
    }

    .fa-action-btn:hover {
      background: var(--fa-primary-soft);
      border-color: var(--fa-primary);
      color: var(--fa-primary);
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
      margin: 0 0 20px 0;
    }

    /* Pagination */
    .fa-pagination {
      display: flex;
      justify-content: center;
      padding: 20px;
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
      --fa-orange: #fdba74;
      --fa-orange-soft: rgba(249, 115, 22, .14);
      --fa-purple: #c4b5fd;
      --fa-purple-soft: rgba(139, 92, 246, .14);
      --fa-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
    }
    .sp-page.fa-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .fa-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page fa-hub">
  <x-sp.page-header eyebrow="Financial aid" title="Financial Aid Awards" lede="Manage student scholarships, bursaries, and discounts">
    <x-slot:actions>
        <a href="{{ route('financial-aid.awards.create') }}" class="sp-button sp-go">
        <i class="bx bx-plus"></i> New Award
        </a>
    </x-slot:actions>
  </x-sp.page-header>
  <!-- Summary Cards -->
  <div class="fa-summary-grid">
    <div class="fa-summary-card">
      <div class="fa-summary-icon total"><i class="bx bx-medal"></i></div>
      <div class="fa-summary-content">
        <h4>Total Awards</h4>
        <div class="fa-summary-value">{{ $summary['total_awards'] }}</div>
      </div>
    </div>
    <div class="fa-summary-card">
      <div class="fa-summary-icon active"><i class="bx bx-check-circle"></i></div>
      <div class="fa-summary-content">
        <h4>Active Awards</h4>
        <div class="fa-summary-value">{{ $summary['active_awards'] }}</div>
      </div>
    </div>
    <div class="fa-summary-card">
      <div class="fa-summary-icon pending"><i class="bx bx-time"></i></div>
      <div class="fa-summary-content">
        <h4>Pending Approval</h4>
        <div class="fa-summary-value">{{ $summary['pending_awards'] }}</div>
      </div>
    </div>
    <div class="fa-summary-card">
      <div class="fa-summary-icon disbursed"><i class="bx bx-dollar-circle"></i></div>
      <div class="fa-summary-content">
        <h4>Total Disbursed</h4>
        <div class="fa-summary-value">{{ $summary['formatted_disbursed'] }}</div>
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
    <a href="{{ route('financial-aid.awards.index') }}" class="fa-nav-tab active">
      <i class="bx bx-medal"></i> Awards
    </a>
    <a href="{{ route('financial-aid.reports.sponsor-utilization') }}" class="fa-nav-tab">
      <i class="bx bx-bar-chart-alt-2"></i> Reports
    </a>
  </div>

  <!-- Award Status Guide -->
  <div class="fa-card"
       style="border-radius: 0; border-bottom: none; background: linear-gradient(135deg, rgba(16, 185, 129, 0.05) 0%, rgba(59, 130, 246, 0.05) 100%);">
    <div style="padding: 16px 24px;">
      <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 8px; font-size: 0.8125rem;">
          <i class="bx bx-info-circle" style="color: var(--fa-primary);"></i>
          <span style="color: var(--fa-text-secondary); font-weight: 500;">Award Lifecycle:</span>
        </div>
        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px; font-size: 0.75rem;">
          <span
            style="padding: 4px 10px; background: var(--fa-warning-soft); color: var(--fa-warning); border-radius: 20px; font-weight: 600;">Pending</span>
          <i class="bx bx-chevron-right" style="color: var(--fa-text-muted);"></i>
          <span
            style="padding: 4px 10px; background: var(--fa-info-soft); color: var(--fa-info); border-radius: 20px; font-weight: 600;">Approved</span>
          <i class="bx bx-chevron-right" style="color: var(--fa-text-muted);"></i>
          <span
            style="padding: 4px 10px; background: var(--fa-success-soft); color: var(--fa-success); border-radius: 20px; font-weight: 600;">Active</span>
          <i class="bx bx-chevron-right" style="color: var(--fa-text-muted);"></i>
          <span style="color: var(--fa-text-muted);">Disburse</span>
        </div>
        <div style="margin-left: auto; font-size: 0.75rem; color: var(--fa-text-muted);">
          <i class="bx bx-bulb" style="color: var(--fa-warning);"></i>
          <strong>Auto-apply</strong> awards are disbursed automatically when term fees are charged
        </div>
      </div>
    </div>
  </div>

  <!-- Awards Card -->
  <div class="fa-card" style="border-top-left-radius: 0; border-top-right-radius: 0;">
    <div class="fa-filter-bar">
      <form method="GET" action="{{ route('financial-aid.awards.index') }}"
            style="display: flex; gap: 16px; flex-wrap: wrap; width: 100%;">
        <input type="text" name="search" placeholder="Search student..." value="{{ request('search') }}"
               style="width: 200px;">
        <select name="status">
          <option value="">All Status</option>
          @foreach($statusOptions as $value => $label)
            <option value="{{ $value }}" {{ request('status') == $value ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
        <select name="type">
          <option value="">All Types</option>
          @foreach($typeOptions as $value => $label)
            <option value="{{ $value }}" {{ request('type') == $value ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
        <select name="program_id">
          <option value="">All Programs</option>
          @foreach($programs as $program)
            <option
              value="{{ $program->id }}" {{ request('program_id') == $program->id ? 'selected' : '' }}>{{ $program->name }}</option>
          @endforeach
        </select>
        <button type="submit" class="sp-button sp-quiet sp-sm">
          <i class="bx bx-filter-alt"></i> Filter
        </button>
        @if(request()->hasAny(['search', 'status', 'type', 'program_id']))
          <a href="{{ route('financial-aid.awards.index') }}" class="sp-button sp-quiet sp-sm">
            <i class="bx bx-x"></i> Clear
          </a>
        @endif
      </form>
    </div>

    @if($awards->isEmpty())
      <div class="fa-empty-state">
        <div class="fa-empty-icon">
          <i class="bx bx-medal"></i>
        </div>
        <h3 class="fa-empty-title">No Awards Found</h3>
        <p class="fa-empty-text">
          @if(request()->hasAny(['search', 'status', 'type', 'program_id']))
            No awards match your current filters.
          @else
            Create your first award to start supporting students.
          @endif
        </p>
        <a href="{{ route('financial-aid.awards.create') }}" class="sp-button sp-go">
          <i class="bx bx-plus"></i> New Award
        </a>
      </div>
    @else
      <table class="fa-table">
        <thead>
        <tr>
          <th>Student</th>
          <th>Award / Program</th>
          <th>Type</th>
          <th>Coverage</th>
          <th>Applied</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        @foreach($awards as $award)
          <tr>
            <td>
              <div class="fa-student-cell">
                <div class="fa-student-avatar">
                  {{ strtoupper(substr($award->student->first_name ?? 'U', 0, 1) . substr($award->student->surname ?? 'N', 0, 1)) }}
                </div>
                <div>
                  <div
                    class="fa-student-name">{{ $award->student->surname ?? 'Unknown' }} {{ $award->student->first_name ?? '' }}</div>
                  <div class="fa-student-code">{{ $award->student->student_code ?? 'N/A' }}</div>
                </div>
              </div>
            </td>
            <td>
              <div class="fa-student-name">{{ $award->name }}</div>
              @if($award->program)
                <div class="fa-student-code">{{ $award->program->code ?? $award->program->name }}</div>
              @endif
            </td>
            <td>
              <span class="fa-type-badge {{ $award->type }}">{{ $award->type_label }}</span>
            </td>
            <td>
              <span class="fa-amount">{{ $award->coverage_description }}</span>
            </td>
            <td>
              <span class="fa-amount fa-amount-primary">{{ $award->formatted_applied_amount }}</span>
              @if($award->awarded_amount)
                <div class="fa-student-code">of {{ $award->formatted_awarded_amount }}</div>
              @endif
            </td>
            <td>
                <span class="fa-status-badge {{ $award->status }}">
                  {{ $award->status_label }}
                </span>
            </td>
            <td>
              <div class="fa-actions">
                <a href="{{ route('financial-aid.awards.show', $award->id) }}" class="fa-action-btn"
                   title="View Details">
                  <i class="bx bx-show"></i>
                </a>
                @if($award->status === 'pending')
                  <form action="{{ route('financial-aid.awards.approve', $award->id) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="activate_immediately" value="1">
                    <button type="submit" class="fa-action-btn" title="Approve & Activate"
                            style="background: var(--fa-success-soft); border-color: var(--fa-success); color: var(--fa-success);">
                      <i class="bx bx-check"></i>
                    </button>
                  </form>
                @endif
                @if($award->status === 'active')
                  <button class="fa-action-btn" title="Disburse"
                          onclick="openDisburseModal({{ $award->id }}, '{{ $award->name }}')">
                    <i class="bx bx-dollar"></i>
                  </button>
                @endif
              </div>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>

      <div class="fa-pagination">
        {{ $awards->withQueryString()->links() }}
      </div>
    @endif
  </div>

  <!-- Disburse Modal -->
  <div class="modal fade sp-dialog" id="disburseModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content" style="border-radius: 16px;">
        <div class="modal-header"
             style="background: var(--fa-surface-secondary); border-bottom: 1px solid var(--fa-border);">
          <h5 class="modal-title">
            <i class="bx bx-dollar-circle" style="color: var(--fa-primary);"></i> Disburse Aid
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="disburseForm" method="POST">
          @csrf
          <div class="modal-body" style="padding: 24px;">
            <p class="text-muted mb-4">Applying: <strong id="disburseName"></strong></p>

            <div class="mb-3">
              <label class="form-label fw-semibold">Term</label>
              <select name="term_id" class="form-select" required>
                @if($currentTerm)
                  <option value="{{ $currentTerm->id }}">{{ $currentTerm->name }} (Current)</option>
                @endif
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold">Amount (UGX)</label>
              <input type="number" name="amount" class="form-control" required min="1" placeholder="Amount to apply">
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold">Notes</label>
              <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
            </div>
          </div>
          <div class="modal-footer" style="border-top: 1px solid var(--fa-border);">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-check"></i> Apply Aid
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
    function openDisburseModal(awardId, awardName) {
      document.getElementById('disburseName').textContent = awardName;
      document.getElementById('disburseForm').action = `/financial-aid/awards/${awardId}/disburse`;
      new bootstrap.Modal(document.getElementById('disburseModal')).show();
    }

  </script>
@endsection
