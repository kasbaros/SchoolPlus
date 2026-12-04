@php use Carbon\Carbon; @endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Attendance Hub')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       ATTENDANCE HUB - DASHBOARD LAYOUT
       Modern, sophisticated attendance management
       ============================================ */

    :root {
      /* Core Palette */
      --att-primary: #3b5bdb;
      --att-primary-light: #4c6ef5;
      --att-primary-soft: rgba(59, 91, 219, 0.08);
      --att-primary-glow: rgba(59, 91, 219, 0.15);

      /* Status Colors */
      --att-success: #12b886;
      --att-success-soft: rgba(18, 184, 134, 0.1);
      --att-danger: #fa5252;
      --att-danger-soft: rgba(250, 82, 82, 0.1);
      --att-warning: #fab005;
      --att-warning-soft: rgba(250, 176, 5, 0.1);
      --att-info: #228be6;
      --att-info-soft: rgba(34, 139, 230, 0.1);
      --att-orange: #fd7e14;
      --att-orange-soft: rgba(253, 126, 20, 0.1);
      --att-purple: #7950f2;
      --att-purple-soft: rgba(121, 80, 242, 0.1);
      --att-pink: #e64980;
      --att-pink-soft: rgba(230, 73, 128, 0.1);
      --att-cyan: #15aabf;
      --att-cyan-soft: rgba(21, 170, 191, 0.1);

      /* Surfaces */
      --att-surface: #ffffff;
      --att-surface-secondary: #f8f9fa;
      --att-surface-tertiary: #f1f3f5;
      --att-border: #e9ecef;
      --att-border-light: #f1f3f5;

      /* Text */
      --att-text-primary: #212529;
      --att-text-secondary: #495057;
      --att-text-muted: #868e96;

      /* Effects */
      --att-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --att-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --att-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --att-shadow-focus: 0 0 0 3px var(--att-primary-glow);
      --att-radius-sm: 8px;
      --att-radius-md: 12px;
      --att-radius-lg: 16px;
      --att-radius-xl: 20px;
      --att-transition: all 0.2s ease;
      --att-transition-fast: all 0.15s ease;
    }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .att-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .att-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .att-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--att-primary-soft);
      border-radius: var(--att-radius-md);
      color: var(--att-primary);
      font-size: 1.6rem;
    }

    .att-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--att-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .att-page-subtitle {
      font-size: 0.9rem;
      color: var(--att-text-muted);
      margin: 4px 0 0 0;
    }

    .att-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .att-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--att-radius-sm);
      cursor: pointer;
      transition: var(--att-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .att-btn-primary {
      color: white;
      background: var(--att-primary);
    }

    .att-btn-primary:hover {
      background: var(--att-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--att-shadow-md);
    }

    .att-btn-secondary {
      color: var(--att-text-secondary);
      background: var(--att-surface);
      border: 1px solid var(--att-border);
    }

    .att-btn-secondary:hover {
      background: var(--att-surface-secondary);
      color: var(--att-text-primary);
      border-color: var(--att-text-muted);
    }

    .att-btn-success {
      color: white;
      background: var(--att-success);
    }

    .att-btn-success:hover {
      background: #0ca678;
      color: white;
    }

    /* ============================================
       STATS BAR
       ============================================ */
    .att-stats-bar {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .att-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .att-stats-bar {
        grid-template-columns: 1fr;
      }
    }

    .att-stat-card {
      background: var(--att-surface);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-md);
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 14px;
      transition: var(--att-transition);
    }

    .att-stat-card:hover {
      border-color: var(--att-primary-soft);
      box-shadow: var(--att-shadow-md);
    }

    .att-stat-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--att-radius-sm);
      font-size: 1.3rem;
      flex-shrink: 0;
    }

    .att-stat-icon.total {
      background: var(--att-primary-soft);
      color: var(--att-primary);
    }

    .att-stat-icon.present {
      background: var(--att-success-soft);
      color: var(--att-success);
    }

    .att-stat-icon.absent {
      background: var(--att-danger-soft);
      color: var(--att-danger);
    }

    .att-stat-icon.rate {
      background: var(--att-info-soft);
      color: var(--att-info);
    }

    .att-stat-content {
      flex: 1;
      min-width: 0;
    }

    .att-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--att-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .att-stat-label {
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--att-text-muted);
    }

    .att-stat-date {
      font-size: 0.7rem;
      color: var(--att-text-muted);
      margin-top: 2px;
    }

    /* ============================================
       QUICK ACTIONS
       ============================================ */
    .att-actions-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 991px) {
      .att-actions-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .att-actions-grid {
        grid-template-columns: 1fr;
      }
    }

    .att-action-card {
      background: var(--att-surface);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      text-decoration: none;
      transition: var(--att-transition);
    }

    .att-action-card:hover {
      border-color: var(--att-primary);
      background: var(--att-primary-soft);
      transform: translateY(-2px);
      box-shadow: var(--att-shadow-md);
    }

    .att-action-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--att-radius-md);
      font-size: 1.4rem;
      flex-shrink: 0;
    }

    .att-action-icon.checkin {
      background: var(--att-success-soft);
      color: var(--att-success);
    }

    .att-action-icon.plans {
      background: var(--att-purple-soft);
      color: var(--att-purple);
    }

    .att-action-icon.reports {
      background: var(--att-info-soft);
      color: var(--att-info);
    }

    .att-action-icon.calendar {
      background: var(--att-orange-soft);
      color: var(--att-orange);
    }

    .att-action-content {
      flex: 1;
      min-width: 0;
    }

    .att-action-title {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--att-text-primary);
      margin-bottom: 2px;
    }

    .att-action-desc {
      font-size: 0.8rem;
      color: var(--att-text-muted);
    }

    .att-action-arrow {
      color: var(--att-text-muted);
      transition: var(--att-transition);
    }

    .att-action-card:hover .att-action-arrow {
      color: var(--att-primary);
      transform: translateX(4px);
    }

    /* ============================================
       MAIN CONTENT GRID
       ============================================ */
    .att-main-grid {
      display: grid;
      grid-template-columns: 1.5fr 1fr;
      gap: 24px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .att-main-grid {
        grid-template-columns: 1fr;
      }
    }

    /* ============================================
       CHART CARD
       ============================================ */
    .att-card {
      background: var(--att-surface);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-lg);
      overflow: hidden;
    }

    .att-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--att-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .att-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--att-text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }

    .att-card-title i {
      color: var(--att-text-muted);
    }

    .att-card-body {
      padding: 24px;
    }

    .att-period-tabs {
      display: flex;
      gap: 4px;
      background: var(--att-surface-secondary);
      padding: 4px;
      border-radius: var(--att-radius-sm);
    }

    .att-period-tab {
      padding: 6px 14px;
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--att-text-muted);
      background: transparent;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      transition: var(--att-transition-fast);
    }

    .att-period-tab:hover {
      color: var(--att-text-primary);
    }

    .att-period-tab.active {
      background: var(--att-surface);
      color: var(--att-primary);
      box-shadow: var(--att-shadow-sm);
    }

    /* ============================================
       ACTIVITY FEED
       ============================================ */
    .att-activity-list {
      max-height: 340px;
      overflow-y: auto;
    }

    .att-activity-list::-webkit-scrollbar {
      width: 5px;
    }

    .att-activity-list::-webkit-scrollbar-track {
      background: transparent;
    }

    .att-activity-list::-webkit-scrollbar-thumb {
      background: #dee2e6;
      border-radius: 3px;
    }

    .att-activity-item {
      display: flex;
      gap: 14px;
      padding: 14px 0;
      border-bottom: 1px solid var(--att-border-light);
    }

    .att-activity-item:last-child {
      border-bottom: none;
    }

    .att-activity-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      margin-top: 5px;
      flex-shrink: 0;
    }

    .att-activity-dot.success {
      background: var(--att-success);
    }

    .att-activity-dot.primary {
      background: var(--att-primary);
    }

    .att-activity-dot.info {
      background: var(--att-info);
    }

    .att-activity-dot.warning {
      background: var(--att-warning);
    }

    .att-activity-dot.danger {
      background: var(--att-danger);
    }

    .att-activity-content {
      flex: 1;
      min-width: 0;
    }

    .att-activity-title {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--att-text-primary);
      margin-bottom: 2px;
    }

    .att-activity-desc {
      font-size: 0.8rem;
      color: var(--att-text-secondary);
      margin-bottom: 4px;
    }

    .att-activity-time {
      font-size: 0.7rem;
      color: var(--att-text-muted);
    }

    .att-empty-state {
      text-align: center;
      padding: 40px 20px;
      color: var(--att-text-muted);
    }

    .att-empty-icon {
      font-size: 3rem;
      margin-bottom: 12px;
      opacity: 0.5;
    }

    .att-empty-title {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--att-text-secondary);
      margin-bottom: 4px;
    }

    .att-empty-text {
      font-size: 0.8rem;
      margin: 0;
    }

    /* ============================================
       CLASS TABLE
       ============================================ */
    .att-table-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .att-search-box {
      position: relative;
      min-width: 260px;
    }

    .att-search-box i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--att-text-muted);
    }

    .att-search-input {
      width: 100%;
      padding: 10px 14px 10px 40px;
      font-size: 0.875rem;
      color: var(--att-text-primary);
      background: var(--att-surface-secondary);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-sm);
      transition: var(--att-transition);
    }

    .att-search-input:focus {
      outline: none;
      border-color: var(--att-primary);
      background: var(--att-surface);
      box-shadow: var(--att-shadow-focus);
    }

    .att-table-wrapper {
      overflow-x: auto;
    }

    .att-table {
      width: 100%;
      border-collapse: collapse;
    }

    .att-table thead th {
      padding: 14px 16px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--att-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      text-align: left;
      border-bottom: 1px solid var(--att-border);
      background: var(--att-surface-secondary);
      white-space: nowrap;
    }

    .att-table tbody td {
      padding: 14px 16px;
      font-size: 0.875rem;
      color: var(--att-text-primary);
      border-bottom: 1px solid var(--att-border-light);
      vertical-align: middle;
    }

    .att-table tbody tr {
      transition: var(--att-transition-fast);
    }

    .att-table tbody tr:hover {
      background: var(--att-surface-secondary);
    }

    .att-class-info {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .att-class-avatar {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--att-radius-sm);
      font-size: 0.8rem;
      font-weight: 700;
      color: white;
      flex-shrink: 0;
    }

    .att-class-name {
      font-weight: 600;
      color: var(--att-text-primary);
    }

    .att-class-level {
      font-size: 0.75rem;
      color: var(--att-text-muted);
    }

    .att-progress-cell {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .att-progress-bar {
      width: 80px;
      height: 6px;
      background: var(--att-surface-tertiary);
      border-radius: 3px;
      overflow: hidden;
    }

    .att-progress-fill {
      height: 100%;
      border-radius: 3px;
      transition: width 0.5s ease;
    }

    .att-progress-fill.excellent {
      background: var(--att-success);
    }

    .att-progress-fill.good {
      background: var(--att-info);
    }

    .att-progress-fill.fair {
      background: var(--att-warning);
    }

    .att-progress-fill.poor {
      background: var(--att-danger);
    }

    .att-progress-value {
      font-weight: 600;
      font-size: 0.875rem;
      min-width: 40px;
    }

    .att-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    .att-badge.excellent {
      background: var(--att-success-soft);
      color: var(--att-success);
    }

    .att-badge.good {
      background: var(--att-info-soft);
      color: var(--att-info);
    }

    .att-badge.fair {
      background: var(--att-warning-soft);
      color: var(--att-warning);
    }

    .att-badge.poor {
      background: var(--att-danger-soft);
      color: var(--att-danger);
    }

    .att-action-menu {
      width: 34px;
      height: 34px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--att-surface);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-sm);
      color: var(--att-text-muted);
      cursor: pointer;
      transition: var(--att-transition-fast);
    }

    .att-action-menu:hover {
      background: var(--att-surface-secondary);
      border-color: var(--att-text-muted);
      color: var(--att-text-primary);
    }

    .att-table-footer {
      padding: 16px 24px;
      background: var(--att-surface-secondary);
      border-top: 1px solid var(--att-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .att-table-info {
      font-size: 0.8rem;
      color: var(--att-text-muted);
    }

    /* ============================================
       RESPONSIVE
       ============================================ */
    @media (max-width: 767px) {
      .att-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .att-header-actions {
        width: 100%;
      }

      .att-search-box {
        min-width: 100%;
      }

      .att-table-header {
        flex-direction: column;
        align-items: stretch;
      }
    }

    /* Kit bridge: inside the SP kit the --att-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --att-border: var(--tk-border);
      --att-border-light: var(--tk-border);
      --att-danger: var(--tk-bad);
      --att-danger-soft: var(--tk-bad-soft);
      --att-primary: var(--tk-primary);
      --att-primary-glow: var(--tk-primary-soft);
      --att-primary-light: var(--tk-primary-strong);
      --att-primary-soft: var(--tk-primary-soft);
      --att-radius-md: var(--tk-radius);
      --att-success: var(--tk-ok);
      --att-success-soft: var(--tk-ok-soft);
      --att-surface: var(--tk-surface);
      --att-surface-secondary: var(--tk-surface-2);
      --att-surface-tertiary: var(--tk-surface-2);
      --att-text-muted: var(--tk-ink-3);
      --att-text-primary: var(--tk-ink);
      --att-text-secondary: var(--tk-ink-2);
      --att-warning: var(--tk-warn);
      --att-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --att-cyan: #67e8f9;
      --att-cyan-soft: rgba(6, 182, 212, .14);
      --att-info: #93c5fd;
      --att-info-soft: rgba(59, 130, 246, .14);
      --att-orange: #fdba74;
      --att-orange-soft: rgba(249, 115, 22, .14);
      --att-pink: #f9a8d4;
      --att-pink-soft: rgba(236, 72, 153, .14);
      --att-purple: #c4b5fd;
      --att-purple-soft: rgba(139, 92, 246, .14);
      --att-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --att-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --att-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --att-shadow-sm: none;
    }
    .sp-page.att-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .att-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page att-hub">
  <div class="container-fluid">

  <x-sp.page-header eyebrow="Attendance" title="Attendance Hub" lede="{{ now()->format('l, F d, Y') }}">
    <x-slot:actions>
        <a href="{{ route('attendance.reports.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-download"></i>
        Export
        </a>
        <a href="{{ route('attendance.mark') }}" class="sp-button sp-go">
        <i class="bx bx-plus"></i>
        Take Attendance
        </a>
    </x-slot:actions>
  </x-sp.page-header>
    <!-- Stats Bar -->
    <div class="att-stats-bar">
      <div class="att-stat-card">
        <div class="att-stat-icon total">
          <i class="bx bx-group"></i>
        </div>
        <div class="att-stat-content">
          <div class="att-stat-value">{{ number_format($todayStats['total_students'] ?? 0) }}</div>
          <div class="att-stat-label">Total Students</div>
          <div class="att-stat-date">Today</div>
        </div>
      </div>

      <div class="att-stat-card">
        <div class="att-stat-icon present">
          <i class="bx bx-check-circle"></i>
        </div>
        <div class="att-stat-content">
          <div class="att-stat-value">{{ number_format($todayStats['present'] ?? 0) }}</div>
          <div class="att-stat-label">Present</div>
          <div class="att-stat-date">Today</div>
        </div>
      </div>

      <div class="att-stat-card">
        <div class="att-stat-icon absent">
          <i class="bx bx-x-circle"></i>
        </div>
        <div class="att-stat-content">
          <div class="att-stat-value">{{ number_format($todayStats['absent'] ?? 0) }}</div>
          <div class="att-stat-label">Absent</div>
          <div class="att-stat-date">Today</div>
        </div>
      </div>

      <div class="att-stat-card">
        <div class="att-stat-icon rate">
          <i class="bx bx-trending-up"></i>
        </div>
        <div class="att-stat-content">
          <div class="att-stat-value">{{ $todayStats['attendance_rate'] ?? 0 }}%</div>
          <div class="att-stat-label">Attendance Rate</div>
          <div class="att-stat-date">Today</div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="att-actions-grid">
      <a href="{{ route('attendance.daily-check-in') }}" class="att-action-card">
        <div class="att-action-icon checkin">
          <i class="bx bx-calendar-check"></i>
        </div>
        <div class="att-action-content">
          <div class="att-action-title">Daily Check-in</div>
          <div class="att-action-desc">Mark today's attendance</div>
        </div>
        <i class="bx bx-chevron-right att-action-arrow"></i>
      </a>

      <a href="{{ route('attendance.plans.index') }}" class="att-action-card">
        <div class="att-action-icon plans">
          <i class="bx bx-target-lock"></i>
        </div>
        <div class="att-action-content">
          <div class="att-action-title">Attendance Plans</div>
          <div class="att-action-desc">Manage improvement plans</div>
        </div>
        <i class="bx bx-chevron-right att-action-arrow"></i>
      </a>

      <a href="{{ route('attendance.reports.index') }}" class="att-action-card">
        <div class="att-action-icon reports">
          <i class="bx bx-bar-chart-alt-2"></i>
        </div>
        <div class="att-action-content">
          <div class="att-action-title">Reports & Analytics</div>
          <div class="att-action-desc">Generate detailed reports</div>
        </div>
        <i class="bx bx-chevron-right att-action-arrow"></i>
      </a>

      <a href="{{ route('attendance.calendar') }}" class="att-action-card">
        <div class="att-action-icon calendar">
          <i class="bx bx-calendar-alt"></i>
        </div>
        <div class="att-action-content">
          <div class="att-action-title">Calendar View</div>
          <div class="att-action-desc">Visual attendance overview</div>
        </div>
        <i class="bx bx-chevron-right att-action-arrow"></i>
      </a>
    </div>

    <!-- Main Content Grid -->
    <div class="att-main-grid">
      <!-- Weekly Trend Chart -->
      <div class="att-card">
        <div class="att-card-header">
          <h3 class="att-card-title">
            <i class="bx bx-line-chart"></i>
            Weekly Attendance Trend
          </h3>
          <div class="att-period-tabs">
            <button class="att-period-tab active" data-period="week">This Week</button>
            <button class="att-period-tab" data-period="month">This Month</button>
            <button class="att-period-tab" data-period="term">This Term</button>
          </div>
        </div>
        <div class="att-card-body">
          @php
            $hasAttendanceData = collect($weeklyTrend['present'] ?? [])->sum() > 0 || collect($weeklyTrend['absent'] ?? [])->sum() > 0;
          @endphp
          @if($hasAttendanceData)
            <div id="attendanceTrendChart"></div>
          @else
            <div class="att-empty-state" style="padding: 60px 20px;">
              <div class="att-empty-icon">
                <i class="bx bx-line-chart"></i>
              </div>
              <h6 class="att-empty-title">No Attendance Data Yet</h6>
              <p class="att-empty-text">Start marking attendance to see trends appear here</p>
              <a href="{{ route('attendance.mark') }}" class="btn btn-primary btn-sm mt-3">
                <i class="bx bx-plus me-1"></i>Mark Attendance
              </a>
            </div>
          @endif
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="att-card">
        <div class="att-card-header">
          <h3 class="att-card-title">
            <i class="bx bx-time-five"></i>
            Recent Activity
          </h3>
        </div>
        <div class="att-card-body">
          <div class="att-activity-list">
            @forelse($recentActivities ?? [] as $activity)
              <div class="att-activity-item">
                @php
                  $dotClass = match($activity['type']) {
                    'check-in' => 'success',
                    'attendance' => 'primary',
                    'plan' => 'info',
                    default => 'warning'
                  };
                @endphp
                <div class="att-activity-dot {{ $dotClass }}"></div>
                <div class="att-activity-content">
                  <div class="att-activity-title">{{ $activity['title'] }}</div>
                  <div class="att-activity-desc">{{ $activity['description'] }}</div>
                  <div class="att-activity-time">{{ $activity['time'] }}</div>
                </div>
              </div>
            @empty
              <div class="att-empty-state">
                <div class="att-empty-icon">
                  <i class="bx bx-calendar-event"></i>
                </div>
                <h6 class="att-empty-title">No Recent Activity</h6>
                <p class="att-empty-text">Attendance actions will appear here</p>
              </div>
            @endforelse
          </div>
        </div>
      </div>
    </div>

    <!-- Class Performance Table -->
    <div class="att-card">
      <div class="att-card-header att-table-header">
        <h3 class="att-card-title">
          <i class="bx bx-building-house"></i>
          Class Performance
        </h3>
        <div class="att-search-box">
          <i class="bx bx-search"></i>
          <input type="text" class="att-search-input" id="classSearch" placeholder="Search classes...">
        </div>
      </div>
      <div class="att-table-wrapper">
        <table class="att-table" id="classPerformanceTable">
          <thead>
          <tr>
            <th>Class</th>
            <th>Students</th>
            <th>Present</th>
            <th>Absent</th>
            <th>Late</th>
            <th>Attendance Rate</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
          </thead>
          <tbody>
          @php
            $colors = ['#3b5bdb', '#12b886', '#fa5252', '#7950f2', '#228be6', '#fd7e14', '#e64980', '#15aabf'];
          @endphp
          @forelse($classAttendance ?? [] as $index => $class)
            @php
              $rate = $class['rate'] ?? 0;
              $statusClass = $rate >= 90 ? 'excellent' : ($rate >= 80 ? 'good' : ($rate >= 70 ? 'fair' : 'poor'));
              $statusLabel = $rate >= 90 ? 'Excellent' : ($rate >= 80 ? 'Good' : ($rate >= 70 ? 'Fair' : 'Poor'));
              $avatarColor = $colors[$index % count($colors)];
            @endphp
            <tr data-class-name="{{ $class['name'] }}" data-class-level="{{ $class['level'] }}">
              <td>
                <div class="att-class-info">
                  <div class="att-class-avatar" style="background: {{ $avatarColor }}">
                    {{ strtoupper(substr($class['name'] ?? 'C', 0, 2)) }}
                  </div>
                  <div>
                    <div class="att-class-name">{{ $class['level'] }}</div>
                    <div class="att-class-level">{{ $class['name'] }}</div>

                  </div>
                </div>
              </td>
              <td><strong>{{ $class['total_students'] }}</strong></td>
              <td><span style="color: var(--att-success); font-weight: 600;">{{ $class['present'] }}</span></td>
              <td><span style="color: var(--att-danger); font-weight: 600;">{{ $class['absent'] }}</span></td>
              <td><span style="color: var(--att-warning); font-weight: 600;">{{ $class['late'] ?? 0 }}</span></td>
              <td>
                <div class="att-progress-cell">
                  <div class="att-progress-bar">
                    <div class="att-progress-fill {{ $statusClass }}" style="width: {{ $rate }}%"></div>
                  </div>
                  <span class="att-progress-value">{{ $rate }}%</span>
                </div>
              </td>
              <td>
                <span class="att-badge {{ $statusClass }}">{{ $statusLabel }}</span>
              </td>
              <td>
                <div class="dropdown">
                  <div class="att-action-menu" data-bs-toggle="dropdown">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </div>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <a class="dropdown-item" href="{{ route('attendance.daily-check-in') }}?class={{ $class['id'] }}">
                        <i class="bx bx-calendar-check me-2"></i>Take Attendance
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item"
                         href="{{ route('attendance.reports.class', ['class_id' => $class['id'], 'date_from' => now()->startOfWeek()->toDateString(), 'date_to' => now()->toDateString()]) }}">
                        <i class="bx bx-file me-2"></i>View Report
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="{{ route('attendance.mark') }}?class={{ $class['id'] }}">
                        <i class="bx bx-edit me-2"></i>Edit Attendance
                      </a>
                    </li>
                  </ul>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8">
                <div class="att-empty-state">
                  <div class="att-empty-icon">
                    <i class="bx bx-building-house"></i>
                  </div>
                  <h6 class="att-empty-title">No Class Data</h6>
                  <p class="att-empty-text">Start by taking attendance for a class</p>
                </div>
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
      @if(count($classAttendance ?? []) > 0)
        <div class="att-table-footer">
          <span class="att-table-info">Showing {{ count($classAttendance) }} classes</span>
        </div>
      @endif
    </div>
  </div>

  @section('page-script')
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        // Weekly Trend Chart
        const weeklyDays = {!! json_encode($weeklyTrend['days'] ?? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']) !!};
        const presentData = {!! json_encode($weeklyTrend['present'] ?? [0, 0, 0, 0, 0, 0, 0]) !!};
        const absentData = {!! json_encode($weeklyTrend['absent'] ?? [0, 0, 0, 0, 0, 0, 0]) !!};

        const chartOptions = {
          series: [{
            name: 'Present',
            data: presentData
          }, {
            name: 'Absent',
            data: absentData
          }],
          chart: {
            height: 320,
            type: 'area',
            toolbar: { show: false },
            fontFamily: 'inherit'
          },
          colors: ['#12b886', '#fa5252'],
          dataLabels: { enabled: false },
          stroke: {
            curve: 'smooth',
            width: 2.5
          },
          fill: {
            type: 'gradient',
            gradient: {
              shadeIntensity: 1,
              opacityFrom: 0.4,
              opacityTo: 0.05,
              stops: [0, 90, 100]
            }
          },
          grid: {
            borderColor: '#e9ecef',
            strokeDashArray: 4,
            padding: { left: 10, right: 10 }
          },
          xaxis: {
            categories: weeklyDays,
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: {
              style: {
                colors: '#868e96',
                fontSize: '12px'
              }
            }
          },
          yaxis: {
            max: 100,
            min: 0,
            labels: {
              style: {
                colors: '#868e96',
                fontSize: '12px'
              },
              formatter: val => val + '%'
            }
          },
          legend: {
            position: 'top',
            horizontalAlign: 'right',
            fontWeight: 500,
            markers: { radius: 4 }
          },
          tooltip: {
            y: { formatter: val => val + '%' }
          }
        };

        const chartElement = document.querySelector('#attendanceTrendChart');
        if (chartElement) {
          const chart = new ApexCharts(chartElement, chartOptions);
          chart.render();
        }

        // Class Search Filter
        const searchInput = document.getElementById('classSearch');
        const tableRows = document.querySelectorAll('#classPerformanceTable tbody tr');

        if (searchInput && tableRows.length > 0) {
          searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();

            tableRows.forEach(row => {
              // Skip empty state row (has colspan)
              if (row.querySelector('td[colspan]')) return;

              const className = (row.dataset.className || '').toLowerCase();
              const classLevel = (row.dataset.classLevel || '').toLowerCase();

              if (className.includes(searchTerm) || classLevel.includes(searchTerm)) {
                row.style.display = '';
              } else {
                row.style.display = 'none';
              }
            });
          });
        }

        // Period Tab Switching
        document.querySelectorAll('.att-period-tab').forEach(tab => {
          tab.addEventListener('click', function() {
            document.querySelectorAll('.att-period-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            // Could implement AJAX to load different period data
          });
        });
      });
    </script>
  @endsection
</div>
@endsection
