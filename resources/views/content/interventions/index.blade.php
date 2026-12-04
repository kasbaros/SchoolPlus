@extends('layouts/contentNavbarLayout')
@section('title', 'Interventions Hub')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       INTERVENTIONS HUB - MASTER-DETAIL LAYOUT
       Matching Students Hub design exactly
       ============================================ */

    :root {
      /* Core Palette - Purple theme for interventions */
      --int-primary: #7c3aed;
      --int-primary-light: #8b5cf6;
      --int-primary-soft: rgba(124, 58, 237, 0.08);
      --int-primary-glow: rgba(124, 58, 237, 0.15);

      /* Status Colors */
      --int-success: #12b886;
      --int-success-soft: rgba(18, 184, 134, 0.1);
      --int-danger: #fa5252;
      --int-danger-soft: rgba(250, 82, 82, 0.1);
      --int-warning: #fab005;
      --int-warning-soft: rgba(250, 176, 5, 0.1);
      --int-info: #228be6;
      --int-info-soft: rgba(34, 139, 230, 0.1);
      --int-orange: #fd7e14;
      --int-orange-soft: rgba(253, 126, 20, 0.1);

      /* Surfaces */
      --int-surface: #ffffff;
      --int-surface-secondary: #f8f9fa;
      --int-surface-tertiary: #f1f3f5;
      --int-border: #e9ecef;
      --int-border-light: #f1f3f5;

      /* Text */
      --int-text-primary: #212529;
      --int-text-secondary: #495057;
      --int-text-muted: #868e96;

      /* Effects */
      --int-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --int-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --int-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --int-shadow-focus: 0 0 0 3px var(--int-primary-glow);
      --int-radius-sm: 8px;
      --int-radius-md: 12px;
      --int-radius-lg: 16px;
      --int-radius-xl: 20px;
      --int-transition: all 0.2s ease;
      --int-transition-fast: all 0.15s ease;
    }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .int-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .int-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .int-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--int-primary-soft);
      border-radius: var(--int-radius-md);
      color: var(--int-primary);
      font-size: 1.6rem;
    }

    .int-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--int-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .int-page-subtitle {
      font-size: 0.9rem;
      color: var(--int-text-muted);
      margin: 4px 0 0 0;
    }

    .int-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .int-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--int-radius-sm);
      cursor: pointer;
      transition: var(--int-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .int-btn-primary {
      color: white;
      background: var(--int-primary);
    }

    .int-btn-primary:hover {
      background: var(--int-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--int-shadow-md);
    }

    .int-btn-secondary {
      color: var(--int-text-secondary);
      background: var(--int-surface);
      border: 1px solid var(--int-border);
    }

    .int-btn-secondary:hover {
      background: var(--int-surface-secondary);
      color: var(--int-text-primary);
      border-color: var(--int-text-muted);
    }

    /* ============================================
       STATS BAR
       ============================================ */
    .int-stats-bar {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .int-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .int-stats-bar {
        grid-template-columns: 1fr;
      }
    }

    .int-stat-card {
      background: var(--int-surface);
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius-md);
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 14px;
      transition: var(--int-transition);
      cursor: pointer;
    }

    .int-stat-card:hover {
      border-color: var(--int-primary-soft);
      box-shadow: var(--int-shadow-md);
    }

    .int-stat-card.active {
      border-color: var(--int-primary);
      background: var(--int-primary-soft);
    }

    .int-stat-icon {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--int-radius-sm);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .int-stat-icon.active {
      background: var(--int-primary-soft);
      color: var(--int-primary);
    }

    .int-stat-icon.overdue {
      background: var(--int-danger-soft);
      color: var(--int-danger);
    }

    .int-stat-icon.due-soon {
      background: var(--int-warning-soft);
      color: var(--int-warning);
    }

    .int-stat-icon.completed {
      background: var(--int-success-soft);
      color: var(--int-success);
    }

    .int-stat-content {
      flex: 1;
      min-width: 0;
    }

    .int-stat-value {
      font-size: 1.4rem;
      font-weight: 700;
      color: var(--int-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .int-stat-label {
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--int-text-muted);
      white-space: nowrap;
    }

    /* ============================================
       MAIN CONTAINER - MASTER-DETAIL
       ============================================ */
    .int-main-container {
      display: grid;
      grid-template-columns: 380px 1fr;
      gap: 24px;
      min-height: calc(100vh - 320px);
    }

    @media (max-width: 1199px) {
      .int-main-container {
        grid-template-columns: 340px 1fr;
        gap: 16px;
      }
    }

    @media (max-width: 991px) {
      .int-main-container {
        grid-template-columns: 1fr;
      }
    }

    /* ============================================
       LEFT PANEL - INTERVENTION LIST
       ============================================ */
    .int-list-panel {
      background: var(--int-surface);
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius-lg);
      display: flex;
      flex-direction: column;
      max-height: calc(100vh - 320px);
      overflow: hidden;
    }

    @media (max-width: 991px) {
      .int-list-panel {
        max-height: 450px;
      }
    }

    .int-list-header {
      padding: 20px;
      border-bottom: 1px solid var(--int-border);
      background: var(--int-surface);
    }

    .int-list-title {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }

    .int-list-title h3 {
      font-size: 1rem;
      font-weight: 600;
      color: var(--int-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .int-list-title h3 i {
      color: var(--int-text-muted);
    }

    .int-count-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      background: var(--int-surface-secondary);
      color: var(--int-text-secondary);
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: 20px;
    }

    /* Search Box */
    .int-search-box {
      position: relative;
      margin-bottom: 12px;
    }

    .int-search-box i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--int-text-muted);
      font-size: 1.1rem;
    }

    .int-search-input {
      width: 100%;
      padding: 11px 14px 11px 42px;
      font-size: 0.9rem;
      color: var(--int-text-primary);
      background: var(--int-surface-secondary);
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius-sm);
      transition: var(--int-transition);
    }

    .int-search-input:focus {
      outline: none;
      border-color: var(--int-primary);
      background: var(--int-surface);
      box-shadow: var(--int-shadow-focus);
    }

    .int-search-input::placeholder {
      color: var(--int-text-muted);
    }

    /* Filter Row */
    .int-filter-row {
      display: flex;
      gap: 8px;
    }

    .int-filter-select {
      flex: 1;
      padding: 9px 12px;
      font-size: 0.85rem;
      color: var(--int-text-primary);
      background: var(--int-surface-secondary);
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius-sm);
      transition: var(--int-transition);
      cursor: pointer;
    }

    .int-filter-select:focus {
      outline: none;
      border-color: var(--int-primary);
    }

    /* Intervention List Body */
    .int-list-body {
      flex: 1;
      overflow-y: auto;
      padding: 12px;
    }

    .int-list-body::-webkit-scrollbar {
      width: 5px;
    }

    .int-list-body::-webkit-scrollbar-track {
      background: transparent;
    }

    .int-list-body::-webkit-scrollbar-thumb {
      background: #dee2e6;
      border-radius: 3px;
    }

    /* Intervention List Item */
    .int-list-item {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 14px 16px;
      border: 2px solid var(--int-border);
      border-radius: var(--int-radius-md);
      margin-bottom: 8px;
      cursor: pointer;
      transition: var(--int-transition);
      background: var(--int-surface);
    }

    .int-list-item:last-child {
      margin-bottom: 0;
    }

    .int-list-item:hover {
      border-color: var(--int-primary-soft);
      background: var(--int-primary-soft);
    }

    .int-list-item.active {
      border-color: var(--int-primary);
      background: var(--int-primary-soft);
    }

    .int-list-item.overdue {
      border-left: 4px solid var(--int-danger);
    }

    .int-list-item.due-soon {
      border-left: 4px solid var(--int-warning);
    }

    .int-list-avatar {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 0.9rem;
      font-weight: 700;
      flex-shrink: 0;
      background: var(--int-primary-soft);
      color: var(--int-primary);
    }

    .int-list-info {
      flex: 1;
      min-width: 0;
    }

    .int-list-name {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--int-text-primary);
      margin-bottom: 2px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .int-list-meta {
      font-size: 0.8rem;
      color: var(--int-text-muted);
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .int-list-type {
      display: inline-flex;
      align-items: center;
      padding: 2px 8px;
      background: var(--int-info-soft);
      color: var(--int-info);
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 10px;
      text-transform: uppercase;
    }

    .int-list-status {
      display: inline-flex;
      align-items: center;
      padding: 2px 8px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 10px;
      text-transform: uppercase;
    }

    .int-list-status.planned {
      background: var(--int-info-soft);
      color: var(--int-info);
    }

    .int-list-status.active {
      background: var(--int-primary-soft);
      color: var(--int-primary);
    }

    .int-list-status.completed {
      background: var(--int-success-soft);
      color: var(--int-success);
    }

    .int-list-status.cancelled {
      background: var(--int-surface-tertiary);
      color: var(--int-text-muted);
    }

    .int-list-status.on_hold {
      background: var(--int-warning-soft);
      color: var(--int-warning);
    }

    .int-list-progress {
      display: flex;
      align-items: center;
      gap: 6px;
      margin-top: 8px;
    }

    .int-list-progress-bar {
      flex: 1;
      height: 4px;
      background: var(--int-surface-tertiary);
      border-radius: 2px;
      overflow: hidden;
    }

    .int-list-progress-fill {
      height: 100%;
      border-radius: 2px;
      transition: width 0.3s ease;
    }

    .int-list-progress-fill.low {
      background: var(--int-danger);
    }

    .int-list-progress-fill.medium {
      background: var(--int-warning);
    }

    .int-list-progress-fill.high {
      background: var(--int-success);
    }

    .int-list-progress-text {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--int-text-muted);
      min-width: 36px;
      text-align: right;
    }

    /* ============================================
       RIGHT PANEL - DETAIL VIEW
       ============================================ */
    .int-detail-panel {
      background: var(--int-surface);
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius-lg);
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    @media (max-width: 991px) {
      .int-detail-panel {
        display: none;
      }

      .int-detail-panel.active {
        display: flex;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1050;
        border-radius: 0;
      }
    }

    .int-detail-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--int-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .int-detail-student {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .int-detail-avatar {
      width: 56px;
      height: 56px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 1.1rem;
      font-weight: 700;
      background: var(--int-primary-soft);
      color: var(--int-primary);
    }

    .int-detail-student-info h4 {
      font-size: 1.125rem;
      font-weight: 600;
      color: var(--int-text-primary);
      margin: 0 0 4px 0;
    }

    .int-detail-student-info p {
      font-size: 0.875rem;
      color: var(--int-text-muted);
      margin: 0;
    }

    .int-detail-actions {
      display: flex;
      gap: 8px;
    }

    .int-detail-btn {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--int-radius-sm);
      border: 1px solid var(--int-border);
      background: var(--int-surface);
      color: var(--int-text-muted);
      cursor: pointer;
      transition: var(--int-transition);
      text-decoration: none;
    }

    .int-detail-btn:hover {
      background: var(--int-primary-soft);
      border-color: var(--int-primary);
      color: var(--int-primary);
    }

    /* Detail Content */
    .int-detail-content {
      flex: 1;
      overflow-y: auto;
      padding: 24px;
    }

    .int-detail-section {
      margin-bottom: 24px;
    }

    .int-detail-section:last-child {
      margin-bottom: 0;
    }

    .int-detail-section-title {
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--int-text-muted);
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .int-detail-section-title i {
      font-size: 1rem;
    }

    .int-detail-card {
      background: var(--int-surface-secondary);
      border-radius: var(--int-radius-md);
      padding: 16px;
    }

    .int-detail-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid var(--int-border-light);
    }

    .int-detail-row:last-child {
      border-bottom: none;
    }

    .int-detail-label {
      font-size: 0.875rem;
      color: var(--int-text-muted);
    }

    .int-detail-value {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--int-text-primary);
    }

    .int-detail-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .int-detail-badge.priority-low {
      background: var(--int-success-soft);
      color: var(--int-success);
    }

    .int-detail-badge.priority-medium {
      background: var(--int-warning-soft);
      color: var(--int-warning);
    }

    .int-detail-badge.priority-high {
      background: var(--int-danger-soft);
      color: var(--int-danger);
    }

    .int-detail-badge.priority-critical {
      background: var(--int-danger);
      color: white;
    }

    .int-detail-badge.status-planned {
      background: var(--int-info-soft);
      color: var(--int-info);
    }

    .int-detail-badge.status-active {
      background: var(--int-primary-soft);
      color: var(--int-primary);
    }

    .int-detail-badge.status-completed {
      background: var(--int-success-soft);
      color: var(--int-success);
    }

    /* Progress Section */
    .int-progress-section {
      background: var(--int-surface-secondary);
      border-radius: var(--int-radius-md);
      padding: 20px;
    }

    .int-progress-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }

    .int-progress-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--int-primary);
    }

    .int-progress-bar-lg {
      height: 10px;
      background: var(--int-border);
      border-radius: 5px;
      overflow: hidden;
    }

    .int-progress-fill-lg {
      height: 100%;
      background: linear-gradient(90deg, var(--int-primary), var(--int-primary-light));
      border-radius: 5px;
      transition: width 0.5s ease;
    }

    /* Description Text */
    .int-detail-text {
      font-size: 0.9rem;
      color: var(--int-text-secondary);
      line-height: 1.6;
    }

    /* Empty State */
    .int-empty-state {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100%;
      padding: 48px;
      text-align: center;
    }

    .int-empty-icon {
      width: 80px;
      height: 80px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--int-surface-secondary);
      border-radius: 50%;
      color: var(--int-text-muted);
      font-size: 2rem;
      margin-bottom: 20px;
    }

    .int-empty-title {
      font-size: 1.125rem;
      font-weight: 600;
      color: var(--int-text-primary);
      margin-bottom: 8px;
    }

    .int-empty-text {
      font-size: 0.9rem;
      color: var(--int-text-muted);
      margin-bottom: 20px;
    }

    /* Pagination */
    .int-list-footer {
      padding: 12px 20px;
      border-top: 1px solid var(--int-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: var(--int-surface);
    }

    .int-pagination {
      display: flex;
      gap: 4px;
    }

    .int-pagination-btn {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius-sm);
      background: var(--int-surface);
      color: var(--int-text-secondary);
      font-size: 0.875rem;
      cursor: pointer;
      transition: var(--int-transition);
      text-decoration: none;
    }

    .int-pagination-btn:hover:not(:disabled) {
      background: var(--int-primary-soft);
      border-color: var(--int-primary);
      color: var(--int-primary);
    }

    .int-pagination-btn.active {
      background: var(--int-primary);
      border-color: var(--int-primary);
      color: white;
    }

    .int-pagination-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .int-pagination-info {
      font-size: 0.8rem;
      color: var(--int-text-muted);
    }

    /* Loading State */
    .int-loading {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 48px;
    }

    .int-loading-spinner {
      width: 40px;
      height: 40px;
      border: 3px solid var(--int-border);
      border-top-color: var(--int-primary);
      border-radius: 50%;
      animation: spin 1s linear infinite;
      margin-bottom: 16px;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    /* Kit bridge: inside the SP kit the --int-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --int-border: var(--tk-border);
      --int-border-light: var(--tk-border);
      --int-danger: var(--tk-bad);
      --int-danger-soft: var(--tk-bad-soft);
      --int-primary: var(--tk-primary);
      --int-primary-glow: var(--tk-primary-soft);
      --int-primary-light: var(--tk-primary-strong);
      --int-primary-soft: var(--tk-primary-soft);
      --int-radius-md: var(--tk-radius);
      --int-success: var(--tk-ok);
      --int-success-soft: var(--tk-ok-soft);
      --int-surface: var(--tk-surface);
      --int-surface-secondary: var(--tk-surface-2);
      --int-surface-tertiary: var(--tk-surface-2);
      --int-text-muted: var(--tk-ink-3);
      --int-text-primary: var(--tk-ink);
      --int-text-secondary: var(--tk-ink-2);
      --int-warning: var(--tk-warn);
      --int-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --int-info: #93c5fd;
      --int-info-soft: rgba(59, 130, 246, .14);
      --int-orange: #fdba74;
      --int-orange-soft: rgba(249, 115, 22, .14);
      --int-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --int-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --int-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --int-shadow-sm: none;
    }
    .sp-page.int-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .int-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page int-hub">
  @php
    $interventions = $interventions ?? collect([]);
  @endphp

  <div class="container-xxl flex-grow-1 container-p-y">

  <x-sp.page-header eyebrow="Students" title="Interventions Hub" lede="Monitor and manage academic intervention programs">
    <x-slot:actions>
        <a href="{{ route('interventions.analytics') }}" class="sp-button sp-quiet">
        <i class="bx bx-line-chart"></i>
        Analytics
        </a>
        <a href="{{ route('students.index') }}" class="sp-button sp-go">
        <i class="bx bx-plus"></i>
        New Intervention
        </a>
    </x-slot:actions>
  </x-sp.page-header>

    <!-- Stats Bar -->
    <div class="int-stats-bar">
      <div class="int-stat-card" data-filter="active" id="stat-active">
        <div class="int-stat-icon active">
          <i class="bx bx-play-circle"></i>
        </div>
        <div class="int-stat-content">
          <div class="int-stat-value">{{ $stats['total_active'] }}</div>
          <div class="int-stat-label">Active Interventions</div>
        </div>
      </div>

      <div class="int-stat-card" data-filter="overdue" id="stat-overdue">
        <div class="int-stat-icon overdue">
          <i class="bx bx-error-circle"></i>
        </div>
        <div class="int-stat-content">
          <div class="int-stat-value">{{ $stats['overdue'] }}</div>
          <div class="int-stat-label">Overdue</div>
        </div>
      </div>

      <div class="int-stat-card" data-filter="due-soon" id="stat-due-soon">
        <div class="int-stat-icon due-soon">
          <i class="bx bx-time-five"></i>
        </div>
        <div class="int-stat-content">
          <div class="int-stat-value">{{ $stats['due_soon'] }}</div>
          <div class="int-stat-label">Due This Week</div>
        </div>
      </div>

      <div class="int-stat-card" data-filter="completed" id="stat-completed">
        <div class="int-stat-icon completed">
          <i class="bx bx-check-circle"></i>
        </div>
        <div class="int-stat-content">
          <div class="int-stat-value">{{ $stats['completed_this_month'] }}</div>
          <div class="int-stat-label">Completed This Month</div>
        </div>
      </div>
    </div>

    <!-- Main Container -->
    <div class="int-main-container">
      <!-- Left Panel - Intervention List -->
      <div class="int-list-panel">
        <div class="int-list-header">
          <div class="int-list-title">
            <h3><i class="bx bx-list-ul"></i> Interventions</h3>
            <span class="int-count-badge" id="listCount">
              {{ $recentActivity->count() }} shown
            </span>
          </div>

          <div class="int-search-box">
            <i class="bx bx-search"></i>
            <input type="text"
                   class="int-search-input"
                   id="interventionSearch"
                   placeholder="Search by student name...">
          </div>

          <div class="int-filter-row">
            <select class="int-filter-select" id="statusFilter">
              <option value="">All Status</option>
              <option value="planned">Planned</option>
              <option value="active">Active</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
              <option value="on_hold">On Hold</option>
            </select>
            <select class="int-filter-select" id="priorityFilter">
              <option value="">All Priorities</option>
              <option value="critical">Critical</option>
              <option value="high">High</option>
              <option value="medium">Medium</option>
              <option value="low">Low</option>
            </select>
          </div>
        </div>

        <div class="int-list-body" id="interventionList">
          @forelse($recentActivity as $intervention)
            <div
              class="int-list-item {{ $intervention->is_overdue ? 'overdue' : ($intervention->is_due_soon ? 'due-soon' : '') }}"
              data-intervention-id="{{ $intervention->id }}"
              data-student-id="{{ $intervention->student->id }}"
              data-student-name="{{ $intervention->student->first_name }} {{ $intervention->student->surname }}"
              data-type="{{ $intervention->intervention_type }}"
              data-status="{{ $intervention->status }}"
              data-priority="{{ $intervention->priority_level }}"
              data-progress="{{ $intervention->progress_percentage ?? 0 }}"
              data-issues="{{ $intervention->identified_issues }}"
              data-description="{{ $intervention->intervention_description }}"
              data-start="{{ $intervention->start_date->format('M j, Y') }}"
              data-end="{{ $intervention->expected_end_date->format('M j, Y') }}"
              data-assigned="{{ $intervention->assignedTo ? $intervention->assignedTo->first_name . ' ' . $intervention->assignedTo->last_name : 'Unassigned' }}"
              data-class="{{ $intervention->student->class->name ?? 'N/A' }}"
              onclick="selectIntervention(this)">
              <div class="int-list-avatar">
                {{ strtoupper(substr($intervention->student->first_name, 0, 1) . substr($intervention->student->surname, 0, 1)) }}
              </div>
              <div class="int-list-info">
                <div
                  class="int-list-name">{{ $intervention->student->first_name }} {{ $intervention->student->surname }}</div>
                <div class="int-list-meta">
                  <span class="int-list-type">{{ str_replace('_', ' ', $intervention->intervention_type) }}</span>
                  <span class="int-list-status {{ $intervention->status }}">{{ $intervention->status }}</span>
                </div>
                <div class="int-list-progress">
                  <div class="int-list-progress-bar">
                    <div
                      class="int-list-progress-fill {{ ($intervention->progress_percentage ?? 0) >= 75 ? 'high' : (($intervention->progress_percentage ?? 0) >= 50 ? 'medium' : 'low') }}"
                      style="width: {{ $intervention->progress_percentage ?? 0 }}%"></div>
                  </div>
                  <span class="int-list-progress-text">{{ $intervention->progress_percentage ?? 0 }}%</span>
                </div>
              </div>
            </div>
          @empty
            <div class="int-empty-state" style="padding: 32px;">
              <div class="int-empty-icon" style="width: 60px; height: 60px; font-size: 1.5rem;">
                <i class="bx bx-support"></i>
              </div>
              <p style="color: var(--int-text-muted); margin: 0;">No interventions found</p>
            </div>
          @endforelse
        </div>

        <div class="int-list-footer">
          <div class="int-pagination-info">
            Showing {{ $recentActivity->count() }} interventions
          </div>
        </div>
      </div>

      <!-- Right Panel - Detail View -->
      <div class="int-detail-panel" id="detailPanel">
        <div class="int-empty-state" id="emptyDetail">
          <div class="int-empty-icon">
            <i class="bx bx-support"></i>
          </div>
          <h4 class="int-empty-title">Select an Intervention</h4>
          <p class="int-empty-text">Click on an intervention from the list to view details</p>
        </div>

        <div id="interventionDetail" style="display: none; height: 100%; display: flex; flex-direction: column;">
          <div class="int-detail-header">
            <div class="int-detail-student">
              <div class="int-detail-avatar" id="detailAvatar">AB</div>
              <div class="int-detail-student-info">
                <h4 id="detailStudentName">Student Name</h4>
                <p id="detailStudentClass">Class Name</p>
              </div>
            </div>
            <div class="int-detail-actions">
              <a href="#" class="int-detail-btn" id="viewFullBtn" title="View Full Details">
                <i class="bx bx-expand-alt"></i>
              </a>
              <a href="#" class="int-detail-btn" id="viewStudentBtn" title="View Student Profile">
                <i class="bx bx-user"></i>
              </a>
            </div>
          </div>

          <div class="int-detail-content">
            <!-- Status & Priority -->
            <div class="int-detail-section">
              <div class="int-detail-section-title">
                <i class="bx bx-info-circle"></i> Status & Priority
              </div>
              <div class="int-detail-card">
                <div class="int-detail-row">
                  <span class="int-detail-label">Status</span>
                  <span class="int-detail-badge" id="detailStatus">Active</span>
                </div>
                <div class="int-detail-row">
                  <span class="int-detail-label">Priority</span>
                  <span class="int-detail-badge" id="detailPriority">Medium</span>
                </div>
                <div class="int-detail-row">
                  <span class="int-detail-label">Type</span>
                  <span class="int-detail-value" id="detailType">Academic Support</span>
                </div>
                <div class="int-detail-row">
                  <span class="int-detail-label">Assigned To</span>
                  <span class="int-detail-value" id="detailAssigned">Teacher Name</span>
                </div>
              </div>
            </div>

            <!-- Progress -->
            <div class="int-detail-section">
              <div class="int-detail-section-title">
                <i class="bx bx-bar-chart-alt-2"></i> Progress
              </div>
              <div class="int-progress-section">
                <div class="int-progress-header">
                  <span class="int-detail-label">Completion</span>
                  <span class="int-progress-value" id="detailProgressValue">0%</span>
                </div>
                <div class="int-progress-bar-lg">
                  <div class="int-progress-fill-lg" id="detailProgressBar" style="width: 0%"></div>
                </div>
              </div>
            </div>

            <!-- Timeline -->
            <div class="int-detail-section">
              <div class="int-detail-section-title">
                <i class="bx bx-calendar"></i> Timeline
              </div>
              <div class="int-detail-card">
                <div class="int-detail-row">
                  <span class="int-detail-label">Start Date</span>
                  <span class="int-detail-value" id="detailStartDate">Jan 1, 2025</span>
                </div>
                <div class="int-detail-row">
                  <span class="int-detail-label">Expected End</span>
                  <span class="int-detail-value" id="detailEndDate">Mar 1, 2025</span>
                </div>
              </div>
            </div>

            <!-- Issues Identified -->
            <div class="int-detail-section">
              <div class="int-detail-section-title">
                <i class="bx bx-error-alt"></i> Issues Identified
              </div>
              <div class="int-detail-card">
                <p class="int-detail-text" id="detailIssues">No issues description available.</p>
              </div>
            </div>

            <!-- Intervention Description -->
            <div class="int-detail-section">
              <div class="int-detail-section-title">
                <i class="bx bx-note"></i> Intervention Plan
              </div>
              <div class="int-detail-card">
                <p class="int-detail-text" id="detailDescription">No intervention description available.</p>
              </div>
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
    let selectedInterventionId = null;

    document.addEventListener('DOMContentLoaded', function() {
      // Search functionality
      const searchInput = document.getElementById('interventionSearch');
      let searchTimeout;

      searchInput?.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const searchTerm = this.value.toLowerCase().trim();

        searchTimeout = setTimeout(() => {
          filterInterventions();
        }, 300);
      });

      // Filter functionality
      const statusFilter = document.getElementById('statusFilter');
      const priorityFilter = document.getElementById('priorityFilter');

      statusFilter?.addEventListener('change', filterInterventions);
      priorityFilter?.addEventListener('change', filterInterventions);

      // Stat card click filters
      document.querySelectorAll('.int-stat-card').forEach(card => {
        card.addEventListener('click', function() {
          const filter = this.dataset.filter;

          // Reset filters
          statusFilter.value = '';
          priorityFilter.value = '';

          // Apply specific filter
          if (filter === 'active') {
            statusFilter.value = 'active';
          } else if (filter === 'completed') {
            statusFilter.value = 'completed';
          }

          filterInterventions();

          // Update active state
          document.querySelectorAll('.int-stat-card').forEach(c => c.classList.remove('active'));
          this.classList.add('active');
        });
      });

      // Select first intervention if available
      const firstItem = document.querySelector('.int-list-item');
      if (firstItem) {
        selectIntervention(firstItem);
      }
    });

    function filterInterventions() {
      const searchTerm = document.getElementById('interventionSearch').value.toLowerCase().trim();
      const statusValue = document.getElementById('statusFilter').value;
      const priorityValue = document.getElementById('priorityFilter').value;

      const items = document.querySelectorAll('.int-list-item');
      let visibleCount = 0;

      items.forEach(item => {
        const studentName = item.dataset.studentName.toLowerCase();
        const status = item.dataset.status;
        const priority = item.dataset.priority;

        const matchesSearch = !searchTerm || studentName.includes(searchTerm);
        const matchesStatus = !statusValue || status === statusValue;
        const matchesPriority = !priorityValue || priority === priorityValue;

        if (matchesSearch && matchesStatus && matchesPriority) {
          item.style.display = '';
          visibleCount++;
        } else {
          item.style.display = 'none';
        }
      });

      document.getElementById('listCount').textContent = visibleCount + ' shown';
    }

    function selectIntervention(element) {
      // Update selection
      document.querySelectorAll('.int-list-item').forEach(item => {
        item.classList.remove('active');
      });
      element.classList.add('active');

      const data = element.dataset;
      selectedInterventionId = data.interventionId;

      // Update detail panel
      document.getElementById('emptyDetail').style.display = 'none';
      document.getElementById('interventionDetail').style.display = 'flex';

      // Avatar
      const nameParts = data.studentName.split(' ');
      const initials = (nameParts[0]?.charAt(0) || '') + (nameParts[1]?.charAt(0) || '');
      document.getElementById('detailAvatar').textContent = initials.toUpperCase();

      // Student info
      document.getElementById('detailStudentName').textContent = data.studentName;
      document.getElementById('detailStudentClass').textContent = data.class;

      // Status badge
      const statusEl = document.getElementById('detailStatus');
      statusEl.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1).replace('_', ' ');
      statusEl.className = 'int-detail-badge status-' + data.status;

      // Priority badge
      const priorityEl = document.getElementById('detailPriority');
      priorityEl.textContent = data.priority.charAt(0).toUpperCase() + data.priority.slice(1);
      priorityEl.className = 'int-detail-badge priority-' + data.priority;

      // Type
      document.getElementById('detailType').textContent =
        data.type.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');

      // Assigned
      document.getElementById('detailAssigned').textContent = data.assigned;

      // Progress
      const progress = parseFloat(data.progress) || 0;
      document.getElementById('detailProgressValue').textContent = progress + '%';
      document.getElementById('detailProgressBar').style.width = progress + '%';

      // Timeline
      document.getElementById('detailStartDate').textContent = data.start;
      document.getElementById('detailEndDate').textContent = data.end;

      // Descriptions
      document.getElementById('detailIssues').textContent = data.issues || 'No issues description available.';
      document.getElementById('detailDescription').textContent = data.description || 'No intervention description available.';

      // Links
      document.getElementById('viewFullBtn').href = '/interventions/' + data.interventionId;
      document.getElementById('viewStudentBtn').href = '/students/' + data.studentId;
    }
  </script>
@endsection
