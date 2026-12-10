@extends('layouts/contentNavbarLayout')
@section('title', 'Payment History')

@section('page-style')
  <style>
    /* ============================================
       PAYMENT HISTORY - MATCHING STUDENTS HUB
       Modern, sophisticated payment records view
       ============================================ */

    :root {
      /* Core Palette - Green theme for financial */
      --pay-primary: #059669;
      --pay-primary-light: #10b981;
      --pay-primary-soft: rgba(5, 150, 105, 0.08);
      --pay-primary-glow: rgba(5, 150, 105, 0.15);

      /* Status Colors */
      --pay-success: #12b886;
      --pay-success-soft: rgba(18, 184, 134, 0.1);
      --pay-danger: #fa5252;
      --pay-danger-soft: rgba(250, 82, 82, 0.1);
      --pay-warning: #fab005;
      --pay-warning-soft: rgba(250, 176, 5, 0.1);
      --pay-info: #228be6;
      --pay-info-soft: rgba(34, 139, 230, 0.1);
      --pay-purple: #7950f2;
      --pay-purple-soft: rgba(121, 80, 242, 0.1);

      /* Surfaces */
      --pay-surface: #ffffff;
      --pay-surface-secondary: #f8f9fa;
      --pay-surface-tertiary: #f1f3f5;
      --pay-border: #e9ecef;
      --pay-border-light: #f1f3f5;

      /* Text */
      --pay-text-primary: #212529;
      --pay-text-secondary: #495057;
      --pay-text-muted: #868e96;

      /* Effects */
      --pay-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --pay-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --pay-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --pay-shadow-focus: 0 0 0 3px var(--pay-primary-glow);
      --pay-radius-sm: 8px;
      --pay-radius-md: 12px;
      --pay-radius-lg: 16px;
      --pay-transition: all 0.2s ease;
    }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .pay-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .pay-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .pay-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--pay-primary-soft);
      border-radius: var(--pay-radius-md);
      color: var(--pay-primary);
      font-size: 1.6rem;
    }

    .pay-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--pay-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .pay-page-subtitle {
      font-size: 0.9rem;
      color: var(--pay-text-muted);
      margin: 4px 0 0 0;
    }

    .pay-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .pay-term-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 16px;
      background: var(--pay-surface);
      border: 1px solid var(--pay-border);
      border-radius: var(--pay-radius-sm);
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--pay-text-primary);
    }

    .pay-term-badge i {
      color: var(--pay-primary);
    }

    /* ============================================
       BUTTONS
       ============================================ */
    .pay-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--pay-radius-sm);
      cursor: pointer;
      transition: var(--pay-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .pay-btn-primary {
      color: white;
      background: var(--pay-primary);
    }

    .pay-btn-primary:hover {
      background: var(--pay-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--pay-shadow-md);
    }

    .pay-btn-secondary {
      color: var(--pay-text-secondary);
      background: var(--pay-surface);
      border: 1px solid var(--pay-border);
    }

    .pay-btn-secondary:hover {
      background: var(--pay-surface-secondary);
      color: var(--pay-text-primary);
      border-color: var(--pay-text-muted);
    }

    .pay-btn-success {
      color: white;
      background: var(--pay-success);
    }

    .pay-btn-success:hover {
      background: #0ca678;
      color: white;
    }

    .pay-btn-sm {
      padding: 8px 14px;
      font-size: 0.8125rem;
    }

    /* ============================================
       STATS BAR
       ============================================ */
    .pay-stats-bar {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .pay-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .pay-stats-bar {
        grid-template-columns: 1fr;
      }
    }

    .pay-stat-card {
      background: var(--pay-surface);
      border: 1px solid var(--pay-border);
      border-radius: var(--pay-radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      transition: var(--pay-transition);
    }

    .pay-stat-card:hover {
      border-color: var(--pay-primary-glow);
      box-shadow: var(--pay-shadow-md);
    }

    .pay-stat-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--pay-radius-sm);
      font-size: 1.3rem;
      flex-shrink: 0;
    }

    .pay-stat-icon.total {
      background: var(--pay-primary-soft);
      color: var(--pay-primary);
    }

    .pay-stat-icon.today {
      background: var(--pay-info-soft);
      color: var(--pay-info);
    }

    .pay-stat-icon.week {
      background: var(--pay-purple-soft);
      color: var(--pay-purple);
    }

    .pay-stat-icon.amount {
      background: var(--pay-success-soft);
      color: var(--pay-success);
    }

    .pay-stat-content {
      flex: 1;
      min-width: 0;
    }

    .pay-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--pay-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .pay-stat-label {
      font-size: 0.8125rem;
      font-weight: 500;
      color: var(--pay-text-muted);
    }

    /* ============================================
       MAIN CARD
       ============================================ */
    .pay-card {
      background: var(--pay-surface);
      border: 1px solid var(--pay-border);
      border-radius: var(--pay-radius-lg);
      overflow: hidden;
    }

    .pay-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 24px;
      border-bottom: 1px solid var(--pay-border-light);
      flex-wrap: wrap;
      gap: 16px;
    }

    .pay-card-title {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .pay-card-title h3 {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--pay-text-primary);
      margin: 0;
    }

    .pay-card-title h3 i {
      color: var(--pay-primary);
      margin-right: 4px;
    }

    .pay-count-badge {
      background: var(--pay-surface-secondary);
      color: var(--pay-text-muted);
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 600;
    }

    .pay-card-body {
      padding: 24px;
    }

    /* ============================================
       FILTERS
       ============================================ */
    .pay-filters {
      display: flex;
      gap: 12px;
      margin-bottom: 24px;
      flex-wrap: wrap;
      align-items: flex-end;
    }

    .pay-filter-group {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .pay-filter-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--pay-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .pay-search-box {
      position: relative;
      min-width: 240px;
    }

    .pay-search-box i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--pay-text-muted);
      font-size: 1.1rem;
    }

    .pay-search-input {
      width: 100%;
      padding: 10px 14px 10px 42px;
      font-size: 0.875rem;
      color: var(--pay-text-primary);
      background: var(--pay-surface-secondary);
      border: 1px solid var(--pay-border);
      border-radius: var(--pay-radius-sm);
      transition: var(--pay-transition);
    }

    .pay-search-input:focus {
      outline: none;
      border-color: var(--pay-primary);
      box-shadow: var(--pay-shadow-focus);
      background: var(--pay-surface);
    }

    .pay-filter-input {
      padding: 10px 14px;
      font-size: 0.875rem;
      color: var(--pay-text-primary);
      background: var(--pay-surface-secondary);
      border: 1px solid var(--pay-border);
      border-radius: var(--pay-radius-sm);
      transition: var(--pay-transition);
      min-width: 140px;
    }

    .pay-filter-input:focus {
      outline: none;
      border-color: var(--pay-primary);
      box-shadow: var(--pay-shadow-focus);
      background: var(--pay-surface);
    }

    .pay-filter-select {
      padding: 10px 36px 10px 14px;
      font-size: 0.875rem;
      color: var(--pay-text-primary);
      background: var(--pay-surface-secondary);
      border: 1px solid var(--pay-border);
      border-radius: var(--pay-radius-sm);
      cursor: pointer;
      transition: var(--pay-transition);
      min-width: 130px;
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23868e96' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10l-5 5z'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 12px center;
    }

    .pay-filter-select:focus {
      outline: none;
      border-color: var(--pay-primary);
      box-shadow: var(--pay-shadow-focus);
      background-color: var(--pay-surface);
    }

    .pay-filter-actions {
      display: flex;
      gap: 8px;
      align-items: flex-end;
    }

    /* ============================================
       TABLE VIEW
       ============================================ */
    .pay-table-wrapper {
      overflow-x: auto;
      border: 1px solid var(--pay-border);
      border-radius: var(--pay-radius-md);
      max-height: 600px;
      overflow-y: auto;
    }

    .pay-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.875rem;
    }

    .pay-table th {
      background: var(--pay-surface-secondary);
      padding: 14px 16px;
      text-align: left;
      font-weight: 600;
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--pay-text-muted);
      border-bottom: 1px solid var(--pay-border);
      white-space: nowrap;
      position: sticky;
      top: 0;
      z-index: 10;
    }

    .pay-table td {
      padding: 16px;
      border-bottom: 1px solid var(--pay-border-light);
      color: var(--pay-text-secondary);
      vertical-align: middle;
    }

    .pay-table tr:last-child td {
      border-bottom: none;
    }

    .pay-table tr:hover td {
      background: var(--pay-surface-secondary);
    }

    .pay-student-cell {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .pay-student-avatar {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--pay-primary-soft);
      color: var(--pay-primary);
      border-radius: var(--pay-radius-sm);
      font-size: 0.875rem;
      font-weight: 600;
      flex-shrink: 0;
    }

    .pay-student-name {
      font-weight: 600;
      color: var(--pay-text-primary);
    }

    .pay-amount {
      font-weight: 700;
      color: var(--pay-success);
      font-size: 0.9375rem;
    }

    .pay-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 20px;
      gap: 4px;
    }

    .pay-badge-primary {
      background: var(--pay-primary-soft);
      color: var(--pay-primary);
    }

    .pay-badge-info {
      background: var(--pay-info-soft);
      color: var(--pay-info);
    }

    .pay-reference {
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.8125rem;
      color: var(--pay-text-muted);
      background: var(--pay-surface-secondary);
      padding: 4px 8px;
      border-radius: 4px;
    }

    .pay-date {
      font-size: 0.8125rem;
      color: var(--pay-text-muted);
    }

    .pay-time-ago {
      font-size: 0.75rem;
      color: var(--pay-text-muted);
      background: var(--pay-surface-tertiary);
      padding: 4px 8px;
      border-radius: 4px;
    }

    /* ============================================
       PAGINATION
       ============================================ */
    .pay-pagination {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-top: 24px;
      padding-top: 20px;
      border-top: 1px solid var(--pay-border-light);
      flex-wrap: wrap;
      gap: 16px;
    }

    .pay-pagination-info {
      font-size: 0.875rem;
      color: var(--pay-text-muted);
    }

    .pay-pagination-links {
      display: flex;
      gap: 4px;
    }

    .pay-pagination-links .page-link {
      padding: 8px 14px;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--pay-text-secondary);
      background: var(--pay-surface);
      border: 1px solid var(--pay-border);
      border-radius: var(--pay-radius-sm);
      transition: var(--pay-transition);
    }

    .pay-pagination-links .page-link:hover {
      background: var(--pay-surface-secondary);
      border-color: var(--pay-text-muted);
    }

    .pay-pagination-links .page-item.active .page-link {
      background: var(--pay-primary);
      border-color: var(--pay-primary);
      color: white;
    }

    .pay-pagination-links .page-item.disabled .page-link {
      color: var(--pay-text-muted);
      opacity: 0.5;
      cursor: not-allowed;
    }

    /* ============================================
       EMPTY STATE
       ============================================ */
    .pay-empty {
      text-align: center;
      padding: 60px 20px;
    }

    .pay-empty-icon {
      width: 80px;
      height: 80px;
      margin: 0 auto 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--pay-surface-secondary);
      border-radius: 50%;
      color: var(--pay-text-muted);
      font-size: 2rem;
    }

    .pay-empty h4 {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--pay-text-primary);
      margin-bottom: 8px;
    }

    .pay-empty p {
      font-size: 0.9rem;
      color: var(--pay-text-muted);
      margin: 0;
    }

    /* Kit bridge: inside the SP kit the --pay-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --pay-border: var(--tk-border);
      --pay-border-light: var(--tk-border);
      --pay-danger: var(--tk-bad);
      --pay-danger-soft: var(--tk-bad-soft);
      --pay-primary: var(--tk-primary);
      --pay-primary-glow: var(--tk-primary-soft);
      --pay-primary-light: var(--tk-primary-strong);
      --pay-primary-soft: var(--tk-primary-soft);
      --pay-radius-md: var(--tk-radius);
      --pay-success: var(--tk-ok);
      --pay-success-soft: var(--tk-ok-soft);
      --pay-surface: var(--tk-surface);
      --pay-surface-secondary: var(--tk-surface-2);
      --pay-surface-tertiary: var(--tk-surface-2);
      --pay-text-muted: var(--tk-ink-3);
      --pay-text-primary: var(--tk-ink);
      --pay-text-secondary: var(--tk-ink-2);
      --pay-warning: var(--tk-warn);
      --pay-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --pay-info: #93c5fd;
      --pay-info-soft: rgba(59, 130, 246, .14);
      --pay-purple: #c4b5fd;
      --pay-purple-soft: rgba(139, 92, 246, .14);
      --pay-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --pay-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --pay-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --pay-shadow-sm: none;
    }
    .sp-page.pay-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .pay-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

    .pay-receipt { display: inline-flex; align-items: center; gap: .25rem; margin-left: .5rem; font-size: .75rem; font-weight: 600; color: var(--brand-text); text-decoration: none; white-space: nowrap; }
  .pay-receipt:hover { text-decoration: underline; }
  @media print { .pay-receipt { display: none; } }
</style>
@endsection

@section('content')
@include('_partials.print-school-header', ['title' => 'Payment history', 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
<div class="sp-page pay-hub">
  <div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <x-sp.page-header eyebrow="Payments" title="Payment History" lede="Track and review all fee transactions in the system.">
      @if(isset($currentTerm))
        <p class="sp-lede sp-head-meta"><i class="bx bx-calendar" aria-hidden="true"></i> {{ $currentTerm->type }} - {{ $currentTerm->academic_year }}</p>
      @endif
      <x-slot:actions>
        <a href="{{ route('fees.index') }}" class="sp-button sp-quiet"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back to Fees</a>
      </x-slot:actions>
    </x-sp.page-header>


    <!-- Stats Bar -->
    <div class="pay-stats-bar">
      <div class="pay-stat-card">
        <div class="pay-stat-icon total">
          <i class="bx bx-receipt"></i>
        </div>
        <div class="pay-stat-content">
          <div class="pay-stat-value">{{ number_format($payments->total()) }}</div>
          <div class="pay-stat-label">Total Transactions</div>
        </div>
      </div>

      <div class="pay-stat-card">
        <div class="pay-stat-icon today">
          <i class="bx bx-calendar-check"></i>
        </div>
        <div class="pay-stat-content">
          <div class="pay-stat-value">{{ $todayCount ?? 0 }}</div>
          <div class="pay-stat-label">Today's Payments</div>
        </div>
      </div>

      <div class="pay-stat-card">
        <div class="pay-stat-icon week">
          <i class="bx bx-calendar-week"></i>
        </div>
        <div class="pay-stat-content">
          <div class="pay-stat-value">{{ $weekCount ?? 0 }}</div>
          <div class="pay-stat-label">This Week</div>
        </div>
      </div>

      <div class="pay-stat-card">
        <div class="pay-stat-icon amount">
          <i class="bx bx-wallet"></i>
        </div>
        <div class="pay-stat-content">
          <div class="pay-stat-value">{{ number_format($totalAmount ?? 0) }}</div>
          <div class="pay-stat-label">Total Amount (UGX)</div>
        </div>
      </div>
    </div>

    <!-- Main Card -->
    <div class="pay-card">
      <div class="pay-card-header">
        <div class="pay-card-title">
          <h3><i class="bx bx-list-ul"></i> Transaction Records</h3>
          <span class="pay-count-badge">{{ $payments->total() }} records</span>
        </div>
        <form method="GET" style="margin: 0;">
          <button type="submit" name="download" value="csv" class="sp-button sp-go sp-sm">
            <i class="bx bx-download"></i>
            Export CSV
          </button>
        </form>
      </div>

      <div class="pay-card-body">
        <!-- Filters -->
        <form method="GET" id="filterForm">
          <div class="pay-filters">
            <div class="pay-filter-group">
              <label class="pay-filter-label">Search Student</label>
              <div class="pay-search-box">
                <i class="bx bx-search"></i>
                <input type="text"
                       name="studentName"
                       class="pay-search-input"
                       placeholder="Search by name..."
                       value="{{ request('studentName') }}">
              </div>
            </div>

            <div class="pay-filter-group">
              <label class="pay-filter-label">From Date</label>
              <input type="date"
                     name="startDate"
                     class="pay-filter-input"
                     value="{{ request('startDate') }}">
            </div>

            <div class="pay-filter-group">
              <label class="pay-filter-label">To Date</label>
              <input type="date"
                     name="endDate"
                     class="pay-filter-input"
                     value="{{ request('endDate') }}">
            </div>

            <div class="pay-filter-group">
              <label class="pay-filter-label">Per Page</label>
              <select name="limit" class="pay-filter-select">
                <option value="10" {{ request('limit', 10) == 10 ? 'selected' : '' }}>10</option>
                <option value="20" {{ request('limit') == 20 ? 'selected' : '' }}>20</option>
                <option value="50" {{ request('limit') == 50 ? 'selected' : '' }}>50</option>
                <option value="100" {{ request('limit') == 100 ? 'selected' : '' }}>100</option>
              </select>
            </div>

            <div class="pay-filter-actions">
              <button type="submit" class="sp-button sp-go sp-sm">
                <i class="bx bx-filter-alt"></i>
                Filter
              </button>
              <a href="{{ route('fees.all-past-payments', ['schoolId' => $schoolId]) }}"
                 class="sp-button sp-quiet sp-sm">
                <i class="bx bx-reset"></i>
                Clear
              </a>
            </div>
          </div>
        </form>

        <!-- Table View -->
        @if($payments->count() > 0)
          <div class="pay-table-wrapper">
            <table class="pay-table">
              <thead>
              <tr>
                <th>Student</th>
                <th>Class</th>
                <th>Amount</th>
                <th>Reference</th>
                <th>Date</th>
                <th>Time</th>
              </tr>
              </thead>
              <tbody>
              @php $canPrintReceipts = auth()->user()?->can('print receipts') && \App\Services\receipts\ReceiptService::enabled(); @endphp
              @foreach($payments as $payment)
                <tr>
                  <td>
                    <div class="pay-student-cell">
                      <div class="pay-student-avatar">
                        {{ strtoupper(substr($payment['student_name'], 0, 2)) }}
                      </div>
                      <span class="pay-student-name">{{ $payment['student_name'] }}</span>
                    </div>
                  </td>
                  <td>
                    <span class="pay-badge pay-badge-info">{{ $payment['class'] }}</span>
                  </td>
                  <td>
                    <span class="pay-amount">{{ number_format($payment['amount']) }} UGX</span>
                  </td>
                  <td>
                    <span class="pay-reference">{{ $payment['reference'] }}</span>
                    @if ($canPrintReceipts && \App\Services\receipts\ReceiptService::looksLikePayment((string) $payment['reference']))
                      <a class="pay-receipt" href="{{ route('receipts.for-statement', $payment['id']) }}"><i class="bx bx-receipt" aria-hidden="true"></i>Receipt</a>
                    @endif
                  </td>
                  <td>
                    <span class="pay-date">{{ date('M d, Y', strtotime($payment['date'])) }}</span>
                  </td>
                  <td>
                    <span class="pay-time-ago">{{ $payment['time_ago'] }}</span>
                  </td>
                </tr>
              @endforeach
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          @if($payments->hasPages())
            <div class="pay-pagination">
              <div class="pay-pagination-info">
                Showing {{ $payments->firstItem() }} to {{ $payments->lastItem() }} of {{ $payments->total() }}
                transactions
              </div>
              <div class="pay-pagination-links">
                {{ $payments->appends(request()->query())->onEachSide(1)->links('vendor.pagination.bootstrap-5') }}
              </div>
            </div>
          @endif
        @else
          <div class="pay-empty">
            <div class="pay-empty-icon">
              <i class="bx bx-receipt"></i>
            </div>
            <h4>No payment records found</h4>
            <p>Try adjusting your search or filter criteria</p>
          </div>
        @endif
      </div>
    </div>
  </div>

  @push('scripts')
    <script>
      (function() {
      // Live search with debounce (scoped: the navbar already declares a global searchInput)
      const searchInput = document.querySelector('input[name="studentName"]');
      let timeout;
      searchInput?.addEventListener('input', function() {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
          document.getElementById('filterForm').submit();
        }, 500);
      });

      // Auto-submit on select/date change
      document.querySelectorAll('.pay-filter-select, .pay-filter-input[type="date"]').forEach(el => {
        el.addEventListener('change', () => {
          document.getElementById('filterForm').submit();
        });
      });

      // WebSocket for real-time updates
      if (window.Echo) {
        const schoolId = '{{ auth()->user()->school->id ?? "" }}';
        if (schoolId) {
          window.Echo.channel(`fees.payments.${schoolId}`).listen('.payment.received', (event) => {
            console.log('New payment received:', event);
            // Show notification toast instead of hard reload
            const toast = document.createElement('div');
            toast.className = 'position-fixed bottom-0 end-0 p-3';
            toast.style.zIndex = '1100';
            toast.innerHTML = `
              <div class="toast show" role="alert">
                <div class="toast-header bg-success text-white">
                  <i class="bx bx-check-circle me-2"></i>
                  <strong class="me-auto">New Payment</strong>
                  <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">
                  A new payment has been received. <a href="#" class="js-pay-refresh">Refresh</a> to see it.
                </div>
              </div>
            `;
            toast.querySelector('.js-pay-refresh').addEventListener('click', (e) => {
              e.preventDefault();
              location.reload();
            });
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 10000);
          });
        }
      }
      })();
    </script>
  @endpush
</div>
@endsection
