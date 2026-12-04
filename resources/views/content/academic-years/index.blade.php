@php
  use Carbon\Carbon;
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Academic Years')

@section('vendor-style')
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/styles/choices.min.css">
@endsection

@section('vendor-script')
  <script src="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/scripts/choices.min.js"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       ACADEMIC YEARS - MODERN MANAGEMENT DASHBOARD
       ============================================ */

    :root {
      --ayl-primary: #7c3aed;
      --ayl-primary-light: #8b5cf6;
      --ayl-primary-soft: rgba(124, 58, 237, 0.08);
      --ayl-success: #10b981;
      --ayl-success-soft: rgba(16, 185, 129, 0.1);
      --ayl-danger: #ef4444;
      --ayl-danger-soft: rgba(239, 68, 68, 0.1);
      --ayl-warning: #f59e0b;
      --ayl-warning-soft: rgba(245, 158, 11, 0.1);
      --ayl-info: #3b82f6;
      --ayl-info-soft: rgba(59, 130, 246, 0.1);
      --ayl-purple: #8b5cf6;
      --ayl-purple-soft: rgba(139, 92, 246, 0.1);

      --ayl-surface: #ffffff;
      --ayl-surface-secondary: #f8f9fa;
      --ayl-border: #e9ecef;
      --ayl-border-light: #f1f3f5;
      --ayl-text-primary: #212529;
      --ayl-text-secondary: #495057;
      --ayl-text-muted: #868e96;

      --ayl-radius-sm: 8px;
      --ayl-radius-md: 12px;
      --ayl-radius-lg: 16px;
      --ayl-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --ayl-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --ayl-transition: all 0.2s ease;
    }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .ayl-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .ayl-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .ayl-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--ayl-primary-soft);
      border-radius: var(--ayl-radius-md);
      color: var(--ayl-primary);
      font-size: 1.6rem;
    }

    .ayl-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--ayl-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .ayl-page-subtitle {
      font-size: 0.9rem;
      color: var(--ayl-text-muted);
      margin: 4px 0 0 0;
    }

    /* ============================================
       BUTTONS
       ============================================ */
    .ayl-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--ayl-radius-sm);
      cursor: pointer;
      transition: var(--ayl-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .ayl-btn-primary {
      color: white;
      background: var(--ayl-primary);
    }

    .ayl-btn-primary:hover {
      background: var(--ayl-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--ayl-shadow-md);
    }

    .ayl-btn-secondary {
      color: var(--ayl-text-secondary);
      background: var(--ayl-surface);
      border: 1px solid var(--ayl-border);
    }

    .ayl-btn-secondary:hover {
      background: var(--ayl-surface-secondary);
      color: var(--ayl-text-primary);
      border-color: var(--ayl-text-muted);
    }

    .ayl-btn-outline-primary {
      color: var(--ayl-primary);
      background: transparent;
      border: 1px solid var(--ayl-primary);
    }

    .ayl-btn-outline-primary:hover {
      background: var(--ayl-primary-soft);
      transform: translateY(-1px);
    }

    .ayl-btn-outline-danger {
      color: var(--ayl-danger);
      background: transparent;
      border: 1px solid var(--ayl-danger);
    }

    .ayl-btn-outline-danger:hover {
      background: var(--ayl-danger-soft);
      transform: translateY(-1px);
    }

    .ayl-btn-sm {
      padding: 8px 14px;
      font-size: 0.8rem;
    }

    /* ============================================
       SUCCESS BANNER (For closure summary)
       ============================================ */
    .ayl-success-banner {
      background: linear-gradient(135deg, var(--ayl-success-soft) 0%, rgba(255, 255, 255, 0.95) 100%);
      border: 1px solid var(--ayl-success);
      border-radius: var(--ayl-radius-lg);
      padding: 24px;
      margin-bottom: 24px;
      position: relative;
      overflow: hidden;
    }

    .ayl-success-banner::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 200px;
      height: 200px;
      background: var(--ayl-success-soft);
      border-radius: 50%;
      opacity: 0.3;
    }

    .ayl-success-header {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 20px;
      position: relative;
      z-index: 1;
    }

    .ayl-success-header i {
      color: var(--ayl-success);
      font-size: 1.8rem;
    }

    .ayl-success-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--ayl-text-primary);
      margin: 0;
    }

    .ayl-success-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 16px;
      position: relative;
      z-index: 1;
    }

    .ayl-success-stat {
      background: var(--ayl-surface);
      border: 1px solid var(--ayl-border);
      border-radius: var(--ayl-radius-md);
      padding: 16px;
      text-align: center;
      transition: var(--ayl-transition);
    }

    .ayl-success-stat:hover {
      border-color: var(--ayl-success);
      box-shadow: var(--ayl-shadow-sm);
    }

    .ayl-success-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--ayl-success);
      margin-bottom: 4px;
    }

    .ayl-success-label {
      font-size: 0.8rem;
      color: var(--ayl-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* ============================================
       STATS GRID
       ============================================ */
    .ayl-stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }

    .ayl-stat-card {
      background: var(--ayl-surface);
      border: 1px solid var(--ayl-border);
      border-radius: var(--ayl-radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      transition: var(--ayl-transition);
      cursor: pointer;
    }

    .ayl-stat-card:hover {
      border-color: var(--ayl-primary);
      box-shadow: var(--ayl-shadow-md);
      transform: translateY(-2px);
    }

    .ayl-stat-icon {
      width: 56px;
      height: 56px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--ayl-radius-md);
      font-size: 1.5rem;
      flex-shrink: 0;
    }

    .ayl-stat-icon.total {
      background: var(--ayl-primary-soft);
      color: var(--ayl-primary);
    }

    .ayl-stat-icon.active {
      background: var(--ayl-success-soft);
      color: var(--ayl-success);
    }

    .ayl-stat-icon.closed {
      background: var(--ayl-warning-soft);
      color: var(--ayl-warning);
    }

    .ayl-stat-content {
      flex: 1;
      min-width: 0;
    }

    .ayl-stat-value {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--ayl-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .ayl-stat-label {
      font-size: 0.85rem;
      color: var(--ayl-text-muted);
    }

    /* ============================================
       MAIN CONTENT LAYOUT
       ============================================ */
    .ayl-main-content {
      display: grid;
      grid-template-columns: 1fr;
      gap: 24px;
    }

    @media (min-width: 992px) {
      .ayl-main-content {
        grid-template-columns: 2fr 1fr;
      }
    }

    /* ============================================
       YEARS TABLE SECTION
       ============================================ */
    .ayl-years-section {
      background: var(--ayl-surface);
      border: 1px solid var(--ayl-border);
      border-radius: var(--ayl-radius-lg);
      overflow: hidden;
    }

    .ayl-section-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--ayl-border);
      background: var(--ayl-surface);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .ayl-section-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 1rem;
      font-weight: 600;
      color: var(--ayl-text-primary);
      margin: 0;
    }

    .ayl-section-title i {
      color: var(--ayl-text-muted);
    }

    .ayl-section-badge {
      padding: 4px 10px;
      background: var(--ayl-surface-secondary);
      color: var(--ayl-text-secondary);
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: 20px;
    }

    /* Years Table */
    .ayl-years-table {
      width: 100%;
      border-collapse: collapse;
    }

    .ayl-years-table thead {
      background: var(--ayl-surface-secondary);
    }

    .ayl-years-table th {
      padding: 14px 16px;
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--ayl-text-muted);
      text-align: left;
      border-bottom: 1px solid var(--ayl-border);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .ayl-years-table tbody tr {
      border-bottom: 1px solid var(--ayl-border-light);
      transition: var(--ayl-transition);
    }

    .ayl-years-table tbody tr:hover {
      background: var(--ayl-surface-secondary);
    }

    .ayl-years-table tbody tr.closed {
      opacity: 0.8;
      background: var(--ayl-surface-tertiary);
    }

    .ayl-years-table td {
      padding: 14px 16px;
      font-size: 0.875rem;
      color: var(--ayl-text-primary);
      vertical-align: middle;
    }

    /* Year Badge */
    .ayl-year-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 14px;
      background: var(--ayl-primary-soft);
      color: var(--ayl-primary);
      border-radius: var(--ayl-radius-sm);
      font-size: 0.9rem;
      font-weight: 600;
    }

    .ayl-year-badge i {
      font-size: 1rem;
    }

    /* Status Badge */
    .ayl-status-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .ayl-status-badge.active {
      background: var(--ayl-success-soft);
      color: var(--ayl-success);
    }

    .ayl-status-badge.closed {
      background: var(--ayl-warning-soft);
      color: var(--ayl-warning);
    }

    /* Term Count */
    .ayl-term-count {
      padding: 4px 10px;
      background: var(--ayl-purple-soft);
      color: var(--ayl-purple);
      border-radius: 6px;
      font-size: 0.75rem;
      font-weight: 600;
    }

    /* Actions */
    .ayl-actions {
      display: flex;
      gap: 8px;
      justify-content: flex-end;
    }

    .ayl-action-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      font-size: 0.8rem;
      font-weight: 500;
      border: none;
      border-radius: var(--ayl-radius-sm);
      cursor: pointer;
      transition: var(--ayl-transition);
      text-decoration: none;
    }

    .ayl-action-btn.view {
      color: var(--ayl-info);
      background: var(--ayl-info-soft);
      border: 1px solid var(--ayl-info);
    }

    .ayl-action-btn.view:hover {
      background: var(--ayl-info);
      color: white;
    }

    .ayl-action-btn.close {
      color: var(--ayl-warning);
      background: var(--ayl-warning-soft);
      border: 1px solid var(--ayl-warning);
    }

    .ayl-action-btn.close:hover {
      background: var(--ayl-warning);
      color: white;
    }

    .ayl-action-btn.reopen {
      color: var(--ayl-success);
      background: var(--ayl-success-soft);
      border: 1px solid var(--ayl-success);
    }

    .ayl-action-btn.reopen:hover {
      background: var(--ayl-success);
      color: white;
    }

    /* ============================================
       SIDEBAR - INFO & ACTIONS
       ============================================ */
    .ayl-sidebar {
      display: flex;
      flex-direction: column;
      gap: 24px;
    }

    /* Quick Actions Card */
    .ayl-actions-card {
      background: var(--ayl-surface);
      border: 1px solid var(--ayl-border);
      border-radius: var(--ayl-radius-lg);
      padding: 24px;
    }

    .ayl-actions-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 1rem;
      font-weight: 600;
      color: var(--ayl-text-primary);
      margin: 0 0 16px 0;
    }

    .ayl-actions-title i {
      color: var(--ayl-primary);
    }

    .ayl-actions-grid {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .ayl-action-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px;
      background: var(--ayl-surface-secondary);
      border: 1px solid var(--ayl-border);
      border-radius: var(--ayl-radius-sm);
      transition: var(--ayl-transition);
      cursor: pointer;
      text-decoration: none;
    }

    .ayl-action-item:hover {
      border-color: var(--ayl-primary);
      background: var(--ayl-primary-soft);
      transform: translateX(4px);
    }

    .ayl-action-icon {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--ayl-radius-sm);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .ayl-action-icon.terms {
      background: var(--ayl-purple-soft);
      color: var(--ayl-purple);
    }

    .ayl-action-icon.reports {
      background: var(--ayl-info-soft);
      color: var(--ayl-info);
    }

    .ayl-action-icon.help {
      background: var(--ayl-warning-soft);
      color: var(--ayl-warning);
    }

    .ayl-action-content h6 {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--ayl-text-primary);
      margin: 0 0 4px 0;
    }

    .ayl-action-content p {
      font-size: 0.8rem;
      color: var(--ayl-text-muted);
      margin: 0;
    }

    /* Info Card */
    .ayl-info-card {
      background: var(--ayl-surface);
      border: 1px solid var(--ayl-border);
      border-radius: var(--ayl-radius-lg);
      padding: 24px;
    }

    .ayl-info-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 16px;
    }

    .ayl-info-header i {
      color: var(--ayl-info);
      font-size: 1.2rem;
    }

    .ayl-info-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--ayl-text-primary);
      margin: 0;
    }

    .ayl-info-content {
      font-size: 0.875rem;
      color: var(--ayl-text-secondary);
      line-height: 1.5;
    }

    .ayl-info-content ul {
      margin: 12px 0;
      padding-left: 20px;
    }

    .ayl-info-content li {
      margin-bottom: 6px;
      position: relative;
    }

    .ayl-info-content li:before {
      content: '→';
      position: absolute;
      left: -15px;
      color: var(--ayl-primary);
    }

    .ayl-info-note {
      margin-top: 16px;
      padding: 12px;
      background: var(--ayl-warning-soft);
      border: 1px solid var(--ayl-warning);
      border-radius: var(--ayl-radius-sm);
      font-size: 0.8rem;
      color: var(--ayl-text-secondary);
    }

    .ayl-info-note strong {
      color: var(--ayl-warning);
    }

    /* ============================================
       EMPTY STATE
       ============================================ */
    .ayl-empty-state {
      text-align: center;
      padding: 60px 24px;
    }

    .ayl-empty-icon {
      width: 80px;
      height: 80px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--ayl-surface-secondary);
      border-radius: 50%;
      color: var(--ayl-text-muted);
      font-size: 2rem;
      margin: 0 auto 20px;
    }

    .ayl-empty-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--ayl-text-primary);
      margin-bottom: 8px;
    }

    .ayl-empty-text {
      font-size: 0.9rem;
      color: var(--ayl-text-muted);
      max-width: 400px;
      margin: 0 auto 20px;
      line-height: 1.5;
    }

    /* ============================================
       MODAL STYLES
       ============================================ */
    .ayl-modal .modal-content {
      border: none;
      border-radius: var(--ayl-radius-lg);
      box-shadow: var(--ayl-shadow-md);
    }

    .ayl-modal .modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--ayl-border);
      background: var(--ayl-surface);
    }

    .ayl-modal .modal-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--ayl-text-primary);
    }

    .ayl-modal .modal-body {
      padding: 24px;
    }

    .ayl-modal .modal-footer {
      padding: 16px 24px;
      border-top: 1px solid var(--ayl-border);
      background: var(--ayl-surface-secondary);
    }

    /* ============================================
       RESPONSIVE
       ============================================ */
    @media (max-width: 768px) {
      .ayl-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .ayl-stats-grid {
        grid-template-columns: 1fr;
      }

      .ayl-success-grid {
        grid-template-columns: 1fr 1fr;
      }

      .ayl-actions {
        flex-direction: column;
      }

      .ayl-action-btn {
        width: 100%;
        justify-content: center;
      }
    }

    @media (max-width: 576px) {
      .ayl-success-grid {
        grid-template-columns: 1fr;
      }

      .ayl-years-table {
        display: block;
        overflow-x: auto;
      }
    }

    /* Kit bridge: inside the SP kit the --ayl-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --ayl-border: var(--tk-border);
      --ayl-border-light: var(--tk-border);
      --ayl-danger: var(--tk-bad);
      --ayl-danger-soft: var(--tk-bad-soft);
      --ayl-primary: var(--tk-primary);
      --ayl-primary-light: var(--tk-primary-strong);
      --ayl-primary-soft: var(--tk-primary-soft);
      --ayl-radius-md: var(--tk-radius);
      --ayl-success: var(--tk-ok);
      --ayl-success-soft: var(--tk-ok-soft);
      --ayl-surface: var(--tk-surface);
      --ayl-surface-secondary: var(--tk-surface-2);
      --ayl-text-muted: var(--tk-ink-3);
      --ayl-text-primary: var(--tk-ink);
      --ayl-text-secondary: var(--tk-ink-2);
      --ayl-warning: var(--tk-warn);
      --ayl-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --ayl-info: #93c5fd;
      --ayl-info-soft: rgba(59, 130, 246, .14);
      --ayl-purple: #c4b5fd;
      --ayl-purple-soft: rgba(139, 92, 246, .14);
      --ayl-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --ayl-shadow-sm: none;
    }
    .sp-page.ayl-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .ayl-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page ayl-hub">
  <div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    

  <x-sp.page-header eyebrow="Academics" title="Academic Years" lede="Manage academic years and perform year-end closures">
    <x-slot:actions>
        <a href="#" class="sp-button sp-quiet">
        <i class='bx bx-download'></i>
        Export Report
        </a>
    </x-slot:actions>
  </x-sp.page-header>

    <!-- Closure Success Banner -->
    @if(session('closure_summary'))
      <div class="ayl-success-banner">
        <div class="ayl-success-header">
          <i class='bx bx-check-circle'></i>
          <h5 class="ayl-success-title">Academic Year Closed Successfully</h5>
        </div>
        @php $summary = session('closure_summary'); @endphp
        <div class="ayl-success-grid">
          <div class="ayl-success-stat">
            <div class="ayl-success-value">{{ $summary['total_students'] ?? 0 }}</div>
            <div class="ayl-success-label">Total Students</div>
          </div>
          <div class="ayl-success-stat">
            <div class="ayl-success-value">{{ $summary['collection_rate'] ?? 0 }}%</div>
            <div class="ayl-success-label">Collection Rate</div>
          </div>
          <div class="ayl-success-stat">
            <div class="ayl-success-value">{{ $summary['students_promoted'] ?? 0 }}</div>
            <div class="ayl-success-label">Promoted</div>
          </div>
          <div class="ayl-success-stat">
            <div class="ayl-success-value">{{ $summary['students_retained'] ?? 0 }}</div>
            <div class="ayl-success-label">Repeating</div>
          </div>
          <div class="ayl-success-stat">
            <div class="ayl-success-value">{{ $summary['students_graduated'] ?? 0 }}</div>
            <div class="ayl-success-label">Graduated</div>
          </div>
        </div>
      </div>
    @endif

    <!-- Stats Grid -->
    @php
      $activeYears = $years->where('status', 'active')->count();
      $closedYears = $years->where('status', 'closed')->count();
      $totalYears = $years->count();
    @endphp

    <div class="ayl-stats-grid">
      <div class="ayl-stat-card" onclick="location.href='{{ route('terms.index') }}'">
        <div class="ayl-stat-icon total">
          <i class='bx bx-calendar-alt'></i>
        </div>
        <div class="ayl-stat-content">
          <div class="ayl-stat-value">{{ $totalYears }}</div>
          <div class="ayl-stat-label">Academic Years</div>
        </div>
      </div>

      <div class="ayl-stat-card" onclick="filterYears('active')">
        <div class="ayl-stat-icon active">
          <i class='bx bx-lock-open-alt'></i>
        </div>
        <div class="ayl-stat-content">
          <div class="ayl-stat-value">{{ $activeYears }}</div>
          <div class="ayl-stat-label">Active Years</div>
        </div>
      </div>

      <div class="ayl-stat-card" onclick="filterYears('closed')">
        <div class="ayl-stat-icon closed">
          <i class='bx bx-lock-alt'></i>
        </div>
        <div class="ayl-stat-content">
          <div class="ayl-stat-value">{{ $closedYears }}</div>
          <div class="ayl-stat-label">Closed Years</div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="ayl-main-content">
      <!-- Years Table Section -->
      <div class="ayl-years-section">
        <div class="ayl-section-header">
          <h3 class="ayl-section-title">
            <i class='bx bx-list-ul'></i>
            Academic Years
          </h3>
          <span class="ayl-section-badge">{{ $totalYears }} {{ Str::plural('Year', $totalYears) }}</span>
        </div>

        @if($years->isEmpty())
          <div class="ayl-empty-state">
            <div class="ayl-empty-icon">
              <i class='bx bx-calendar-x'></i>
            </div>
            <h6 class="ayl-empty-title">No Academic Years Found</h6>
            <p class="ayl-empty-text">Academic years are automatically created when you add terms.</p>
            <a href="{{ route('terms.index') }}" class="sp-button sp-go mt-3">
              <i class='bx bx-plus'></i>
              Create Terms
            </a>
          </div>
        @else
          <table class="ayl-years-table">
            <thead>
            <tr>
              <th>Academic Year</th>
              <th>Status</th>
              <th>Terms</th>
              <th>Closure Date</th>
              <th>Closed By</th>
              <th style="text-align: right;">Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach($years as $yearData)
              <tr class="{{ $yearData['status'] === 'closed' ? 'closed' : '' }}">
                <td>
                  <span class="ayl-year-badge">
                    <i class='bx bx-calendar-star'></i>
                    {{ $yearData['year'] }}
                  </span>
                </td>
                <td>
                  <span class="ayl-status-badge {{ $yearData['status'] }}">
                    <i class="bx bx-{{ $yearData['status'] === 'active' ? 'lock-open-alt' : 'lock-alt' }}"></i>
                    {{ ucfirst($yearData['status']) }}
                  </span>
                </td>
                <td>
                  <span
                    class="ayl-term-count">{{ $yearData['terms_count'] }} {{ Str::plural('Term', $yearData['terms_count']) }}</span>
                </td>
                <td>
                  @if($yearData['closed_at'])
                    <div style="display: flex; align-items: center; gap: 8px;">
                      <i class='bx bx-calendar-check' style="color: var(--ayl-text-muted);"></i>
                      <span>{{ Carbon::parse($yearData['closed_at'])->format('M d, Y') }}</span>
                    </div>
                  @else
                    <span style="color: var(--ayl-text-muted);">—</span>
                  @endif
                </td>
                <td>
                  {{ $yearData['closed_by'] ?? '—' }}
                </td>
                <td>
                  <div class="ayl-actions">
                    <a href="{{ route('academic-years.show', $yearData['year']) }}"
                       class="ayl-action-btn view"
                       title="View Details">
                      <i class='bx bx-show'></i>
                      View
                    </a>

                    @if($yearData['status'] === 'active')
                      <a href="{{ route('academic-years.closure-preview', $yearData['year']) }}"
                         class="ayl-action-btn close"
                         title="Close Year">
                        <i class='bx bx-lock-alt'></i>
                        Close
                      </a>
                    @else
                      @if(Auth::user()->role === 'admin' || Auth::user()->role === 'super_admin')
                        <button type="button"
                                class="ayl-action-btn reopen"
                                data-bs-toggle="modal"
                                data-bs-target="#reopenModal{{ $yearData['year'] }}"
                                title="Reopen Year">
                          <i class='bx bx-lock-open-alt'></i>
                          Reopen
                        </button>
                      @endif
                    @endif
                  </div>
                </td>
              </tr>

              <!-- Reopen Modal -->
              @if($yearData['status'] === 'closed' && (Auth::user()->role === 'admin' || Auth::user()->role === 'super_admin'))
                <div class="modal fade sp-dialog ayl-modal"
                     id="reopenModal{{ $yearData['year'] }}"
                     tabindex="-1"
                     aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title">
                          <i class='bx bx-lock-open-alt'></i>
                          Reopen Academic Year {{ $yearData['year'] }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <div
                          style="background: var(--ayl-warning-soft); border: 1px solid var(--ayl-warning); border-radius: var(--ayl-radius-sm); padding: 12px 16px; margin-bottom: 16px;">
                          <i class='bx bx-error-circle' style="color: var(--ayl-warning);"></i>
                          <strong>Warning:</strong> Reopening this year will allow modifications to data that was
                          previously locked.
                        </div>

                        <form action="{{ route('academic-years.reopen', $yearData['year']) }}" method="POST"
                              id="reopenForm{{ $yearData['year'] }}">
                          @csrf
                          @method('PUT')

                          <div style="margin-bottom: 16px;">
                            <label for="reason{{ $yearData['year'] }}"
                                   style="display: block; font-size: 0.875rem; font-weight: 600; color: var(--ayl-text-secondary); margin-bottom: 8px;">
                              Reason for Reopening <span style="color: var(--ayl-danger);">*</span>
                            </label>
                            <textarea
                              style="width: 100%; padding: 12px 14px; font-size: 0.875rem; color: var(--ayl-text-primary); background: var(--ayl-surface); border: 1px solid var(--ayl-border); border-radius: var(--ayl-radius-sm); transition: var(--ayl-transition); resize: vertical; min-height: 100px;"
                              id="reason{{ $yearData['year'] }}"
                              name="reason"
                              required
                              placeholder="Explain why this year needs to be reopened..."></textarea>
                            <div style="font-size: 0.8rem; color: var(--ayl-text-muted); margin-top: 6px;">
                              Provide a clear reason for reopening this academic year
                            </div>
                          </div>
                        </form>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">
                          <i class='bx bx-x'></i>
                          Cancel
                        </button>
                        <button type="submit" form="reopenForm{{ $yearData['year'] }}"
                                class="sp-button sp-go">
                          <i class='bx bx-lock-open-alt'></i>
                          Reopen Year
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              @endif
            @endforeach
            </tbody>
          </table>
        @endif
      </div>

      <!-- Sidebar -->
      <div class="ayl-sidebar">
        <!-- Quick Actions -->
        <div class="ayl-actions-card">
          <h4 class="ayl-actions-title">
            <i class='bx bx-bolt-circle'></i>
            Quick Actions
          </h4>
          <div class="ayl-actions-grid">
            <a href="{{ route('terms.index') }}" class="ayl-action-item">
              <div class="ayl-action-icon terms">
                <i class='bx bx-list-plus'></i>
              </div>
              <div class="ayl-action-content">
                <h6>Manage Terms</h6>
                <p>Create and manage academic terms</p>
              </div>
            </a>

            <a href="#" class="ayl-action-item">
              <div class="ayl-action-icon reports">
                <i class='bx bx-bar-chart-alt'></i>
              </div>
              <div class="ayl-action-content">
                <h6>View Reports</h6>
                <p>Generate year-end reports</p>
              </div>
            </a>

            <a href="#" class="ayl-action-item">
              <div class="ayl-action-icon help">
                <i class='bx bx-help-circle'></i>
              </div>
              <div class="ayl-action-content">
                <h6>Help & Support</h6>
                <p>Learn about academic year management</p>
              </div>
            </a>
          </div>
        </div>

        <!-- Info Card -->
        <div class="ayl-info-card">
          <div class="ayl-info-header">
            <i class='bx bx-info-circle'></i>
            <h5 class="ayl-info-title">About Academic Years</h5>
          </div>
          <div class="ayl-info-content">
            <p>Academic years help organize your school's timeline and enable proper data management.</p>

            <ul>
              <li>Years are automatically created from terms</li>
              <li>Closed years lock all academic data</li>
              <li>Year-end closure generates permanent reports</li>
              <li>Data from closed years remains viewable</li>
            </ul>

            <div class="ayl-info-note">
              <strong>Note:</strong> Only administrators can reopen closed academic years. Reopening should be done only
              when absolutely necessary.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Filter years function
      window.filterYears = function(status) {
        const rows = document.querySelectorAll('.ayl-years-table tbody tr');
        rows.forEach(row => {
          if (status === 'all') {
            row.style.display = '';
          } else {
            const hasStatus = row.querySelector(`.ayl-status-badge.${status}`);
            row.style.display = hasStatus ? '' : 'none';
          }
        });
      };


      // Handle modal form submissions
      document.querySelectorAll('[id^="reopenForm"]').forEach(form => {
        form.addEventListener('submit', function(e) {
          const textarea = this.querySelector('textarea[name="reason"]');
          if (!textarea.value.trim()) {
            e.preventDefault();
            textarea.focus();
          }
        });
      });

      // Interactive stats cards
      const statCards = document.querySelectorAll('.ayl-stat-card');
      statCards.forEach(card => {
        card.style.cursor = 'pointer';
        card.addEventListener('click', function() {
          const icon = this.querySelector('.ayl-stat-icon');
          if (icon.classList.contains('total')) {
            filterYears('all');
          } else if (icon.classList.contains('active')) {
            filterYears('active');
          } else if (icon.classList.contains('closed')) {
            filterYears('closed');
          }
        });
      });
    });
  </script>
@endsection
