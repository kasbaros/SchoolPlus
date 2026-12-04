@extends('layouts/contentNavbarLayout')

@section('title', 'Daily Attendance Check-In')

@section('page-style')
  <style>
    /* ============================================
       DAILY CHECK-IN - MODERN LAYOUT
       Matching the student index design system
       ============================================ */

    :root {
      /* Core Palette */
      --chk-primary: #3b5bdb;
      --chk-primary-light: #4c6ef5;
      --chk-primary-soft: rgba(59, 91, 219, 0.08);
      --chk-primary-glow: rgba(59, 91, 219, 0.15);

      /* Status Colors */
      --chk-success: #12b886;
      --chk-success-soft: rgba(18, 184, 134, 0.1);
      --chk-danger: #fa5252;
      --chk-danger-soft: rgba(250, 82, 82, 0.1);
      --chk-warning: #fab005;
      --chk-warning-soft: rgba(250, 176, 5, 0.1);
      --chk-info: #228be6;
      --chk-info-soft: rgba(34, 139, 230, 0.1);
      --chk-purple: #7950f2;
      --chk-purple-soft: rgba(121, 80, 242, 0.1);

      /* Surfaces */
      --chk-surface: #ffffff;
      --chk-surface-secondary: #f8f9fa;
      --chk-surface-tertiary: #f1f3f5;
      --chk-border: #e9ecef;
      --chk-border-light: #f1f3f5;

      /* Text */
      --chk-text-primary: #212529;
      --chk-text-secondary: #495057;
      --chk-text-muted: #868e96;

      /* Effects */
      --chk-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --chk-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --chk-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --chk-shadow-focus: 0 0 0 3px var(--chk-primary-glow);
      --chk-radius-sm: 8px;
      --chk-radius-md: 12px;
      --chk-radius-lg: 16px;
      --chk-transition: all 0.2s ease;
      --chk-transition-fast: all 0.15s ease;
    }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .chk-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .chk-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .chk-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--chk-success-soft);
      border-radius: var(--chk-radius-md);
      color: var(--chk-success);
      font-size: 1.6rem;
    }

    .chk-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--chk-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .chk-page-subtitle {
      font-size: 0.9rem;
      color: var(--chk-text-muted);
      margin: 4px 0 0 0;
    }

    .chk-header-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .chk-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--chk-radius-sm);
      cursor: pointer;
      transition: var(--chk-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .chk-btn-primary {
      color: white;
      background: var(--chk-primary);
    }

    .chk-btn-primary:hover {
      background: var(--chk-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--chk-shadow-md);
    }

    .chk-btn-secondary {
      color: var(--chk-text-secondary);
      background: var(--chk-surface);
      border: 1px solid var(--chk-border);
    }

    .chk-btn-secondary:hover {
      background: var(--chk-surface-secondary);
      color: var(--chk-text-primary);
      border-color: var(--chk-text-muted);
    }

    .chk-btn-success {
      color: white;
      background: var(--chk-success);
    }

    .chk-btn-success:hover {
      background: #0ca678;
      color: white;
    }

    .chk-btn-sm {
      padding: 8px 14px;
      font-size: 0.8rem;
    }

    /* ============================================
       CONTROL BAR
       ============================================ */
    .chk-control-bar {
      display: grid;
      grid-template-columns: auto 1fr auto;
      gap: 20px;
      align-items: center;
      background: var(--chk-surface);
      border: 1px solid var(--chk-border);
      border-radius: var(--chk-radius-lg);
      padding: 20px 24px;
      margin-bottom: 24px;
    }

    @media (max-width: 991px) {
      .chk-control-bar {
        grid-template-columns: 1fr;
        gap: 16px;
      }
    }

    .chk-date-picker {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .chk-date-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--chk-text-secondary);
      white-space: nowrap;
    }

    .chk-date-input {
      padding: 10px 14px;
      font-size: 0.9rem;
      font-weight: 500;
      color: var(--chk-text-primary);
      background: var(--chk-surface-secondary);
      border: 1px solid var(--chk-border);
      border-radius: var(--chk-radius-sm);
      transition: var(--chk-transition);
      min-width: 160px;
    }

    .chk-date-input:focus {
      outline: none;
      border-color: var(--chk-primary);
      background: var(--chk-surface);
      box-shadow: var(--chk-shadow-focus);
    }

    /* Live Stats */
    .chk-live-stats {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 32px;
    }

    @media (max-width: 767px) {
      .chk-live-stats {
        gap: 16px;
        flex-wrap: wrap;
      }
    }

    .chk-live-stat {
      text-align: center;
    }

    .chk-live-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      line-height: 1;
      margin-bottom: 4px;
    }

    .chk-live-stat-value.total {
      color: var(--chk-primary);
    }

    .chk-live-stat-value.present {
      color: var(--chk-success);
    }

    .chk-live-stat-value.absent {
      color: var(--chk-danger);
    }

    .chk-live-stat-value.late {
      color: var(--chk-warning);
    }

    .chk-live-stat-label {
      font-size: 0.75rem;
      font-weight: 500;
      color: var(--chk-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    /* Quick Actions */
    .chk-quick-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    /* ============================================
       FILTER BAR
       ============================================ */
    .chk-filter-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }

    .chk-search-box {
      position: relative;
      min-width: 280px;
    }

    .chk-search-box i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--chk-text-muted);
    }

    .chk-search-input {
      width: 100%;
      padding: 10px 14px 10px 40px;
      font-size: 0.875rem;
      color: var(--chk-text-primary);
      background: var(--chk-surface);
      border: 1px solid var(--chk-border);
      border-radius: var(--chk-radius-sm);
      transition: var(--chk-transition);
    }

    .chk-search-input:focus {
      outline: none;
      border-color: var(--chk-primary);
      box-shadow: var(--chk-shadow-focus);
    }

    .chk-filter-group {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .chk-filter-select {
      padding: 10px 14px;
      font-size: 0.875rem;
      color: var(--chk-text-primary);
      background: var(--chk-surface);
      border: 1px solid var(--chk-border);
      border-radius: var(--chk-radius-sm);
      cursor: pointer;
      transition: var(--chk-transition);
    }

    .chk-filter-select:focus {
      outline: none;
      border-color: var(--chk-primary);
    }

    .chk-view-toggle {
      display: flex;
      background: var(--chk-surface-secondary);
      border-radius: var(--chk-radius-sm);
      padding: 4px;
    }

    .chk-view-btn {
      padding: 8px 12px;
      background: transparent;
      border: none;
      border-radius: 6px;
      color: var(--chk-text-muted);
      cursor: pointer;
      transition: var(--chk-transition-fast);
    }

    .chk-view-btn:hover {
      color: var(--chk-text-primary);
    }

    .chk-view-btn.active {
      background: var(--chk-surface);
      color: var(--chk-primary);
      box-shadow: var(--chk-shadow-sm);
    }

    /* ============================================
       STUDENT CARDS GRID
       ============================================ */
    .chk-students-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
    }

    .chk-students-grid.list-view {
      grid-template-columns: 1fr;
      gap: 12px;
    }

    .chk-students-grid.list-view .chk-student-card {
      display: flex;
      flex-direction: row;
      align-items: stretch;
    }

    .chk-students-grid.list-view .chk-card-header {
      flex: 0 0 250px;
      border-bottom: none;
      border-right: 1px solid var(--chk-border);
    }

    .chk-students-grid.list-view .chk-card-body {
      flex: 1;
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 16px;
    }

    .chk-students-grid.list-view .chk-status-options {
      flex-direction: row;
      gap: 8px;
    }

    .chk-students-grid.list-view .chk-conditional-fields {
      flex: 1;
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }

    .chk-students-grid.list-view .chk-card-footer {
      flex: 0 0 auto;
      border-top: none;
      border-left: 1px solid var(--chk-border);
    }

    @media (max-width: 1399px) {
      .chk-students-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 767px) {
      .chk-students-grid {
        grid-template-columns: 1fr;
      }

      .chk-students-grid.list-view .chk-student-card {
        flex-direction: column;
      }

      .chk-students-grid.list-view .chk-card-header {
        flex: none;
        border-right: none;
        border-bottom: 1px solid var(--chk-border);
      }

      .chk-students-grid.list-view .chk-card-footer {
        border-left: none;
        border-top: 1px solid var(--chk-border);
      }
    }

    /* Student Card */
    .chk-student-card {
      background: var(--chk-surface);
      border: 1px solid var(--chk-border);
      border-radius: var(--chk-radius-md);
      overflow: hidden;
      transition: var(--chk-transition);
    }

    .chk-student-card:hover {
      border-color: var(--chk-primary-soft);
      box-shadow: var(--chk-shadow-md);
    }

    .chk-student-card.checked {
      border-color: var(--chk-success);
    }

    .chk-student-card.checked-absent {
      border-color: var(--chk-danger);
    }

    .chk-student-card.checked-late {
      border-color: var(--chk-warning);
    }

    .chk-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 20px;
      border-bottom: 1px solid var(--chk-border-light);
      background: var(--chk-surface-secondary);
    }

    .chk-student-info {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .chk-student-avatar {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 0.9rem;
      font-weight: 700;
      flex-shrink: 0;
    }

    .chk-student-avatar.male {
      background: var(--chk-info-soft);
      color: var(--chk-info);
    }

    .chk-student-avatar.female {
      background: rgba(230, 73, 128, 0.1);
      color: #e64980;
    }

    .chk-student-name {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--chk-text-primary);
      margin-bottom: 2px;
    }

    .chk-student-meta {
      font-size: 0.8rem;
      color: var(--chk-text-muted);
    }

    .chk-status-badge {
      display: inline-flex;
      align-items: center;
      padding: 5px 12px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    .chk-status-badge.present {
      background: var(--chk-success-soft);
      color: var(--chk-success);
    }

    .chk-status-badge.absent {
      background: var(--chk-danger-soft);
      color: var(--chk-danger);
    }

    .chk-status-badge.late {
      background: var(--chk-warning-soft);
      color: var(--chk-warning);
    }

    .chk-status-badge.excused {
      background: var(--chk-info-soft);
      color: var(--chk-info);
    }

    .chk-status-badge.pending {
      background: var(--chk-surface-tertiary);
      color: var(--chk-text-muted);
    }

    /* Card Body */
    .chk-card-body {
      padding: 20px;
    }

    /* Status Options */
    .chk-status-options {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
      margin-bottom: 16px;
    }

    .chk-status-option {
      position: relative;
    }

    .chk-status-option input {
      position: absolute;
      opacity: 0;
      pointer-events: none;
    }

    .chk-status-label {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 16px;
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--chk-text-secondary);
      background: var(--chk-surface-secondary);
      border: 2px solid var(--chk-border);
      border-radius: var(--chk-radius-sm);
      cursor: pointer;
      transition: var(--chk-transition);
    }

    .chk-status-label:hover {
      border-color: var(--chk-text-muted);
    }

    .chk-status-label i {
      font-size: 1.1rem;
    }

    /* Status Option States */
    .chk-status-option input:checked + .chk-status-label.present-label {
      background: var(--chk-success-soft);
      border-color: var(--chk-success);
      color: var(--chk-success);
    }

    .chk-status-option input:checked + .chk-status-label.absent-label {
      background: var(--chk-danger-soft);
      border-color: var(--chk-danger);
      color: var(--chk-danger);
    }

    .chk-status-option input:checked + .chk-status-label.late-label {
      background: var(--chk-warning-soft);
      border-color: var(--chk-warning);
      color: var(--chk-warning);
    }

    .chk-status-option input:checked + .chk-status-label.excused-label {
      background: var(--chk-info-soft);
      border-color: var(--chk-info);
      color: var(--chk-info);
    }

    /* Conditional Fields Container */
    .chk-conditional-fields {
      display: flex;
      flex-direction: column;
    }

    /* Conditional Fields */
    .chk-conditional-field {
      margin-bottom: 14px;
      display: none;
    }

    .chk-conditional-field.visible {
      display: block;
    }

    .chk-field-label {
      display: block;
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--chk-text-secondary);
      margin-bottom: 6px;
    }

    .chk-field-input,
    .chk-field-select,
    .chk-field-textarea {
      width: 100%;
      padding: 10px 12px;
      font-size: 0.85rem;
      color: var(--chk-text-primary);
      background: var(--chk-surface-secondary);
      border: 1px solid var(--chk-border);
      border-radius: var(--chk-radius-sm);
      transition: var(--chk-transition);
    }

    .chk-field-input:focus,
    .chk-field-select:focus,
    .chk-field-textarea:focus {
      outline: none;
      border-color: var(--chk-primary);
      background: var(--chk-surface);
    }

    .chk-field-textarea {
      min-height: 70px;
      resize: vertical;
    }

    /* Card Footer */
    .chk-card-footer {
      padding: 14px 20px;
      border-top: 1px solid var(--chk-border-light);
      background: var(--chk-surface-secondary);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .chk-plan-link {
      font-size: 0.8rem;
      color: var(--chk-primary);
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .chk-plan-link:hover {
      text-decoration: underline;
    }

    .chk-save-btn {
      padding: 8px 16px;
      font-size: 0.8rem;
      font-weight: 600;
      color: white;
      background: var(--chk-primary);
      border: none;
      border-radius: var(--chk-radius-sm);
      cursor: pointer;
      transition: var(--chk-transition);
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .chk-save-btn:hover {
      background: var(--chk-primary-light);
    }

    .chk-save-btn.saved {
      background: var(--chk-success);
    }

    .chk-save-btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    /* ============================================
       EMPTY STATE
       ============================================ */
    .chk-empty-state {
      text-align: center;
      padding: 60px 20px;
      background: var(--chk-surface);
      border: 1px solid var(--chk-border);
      border-radius: var(--chk-radius-lg);
    }

    .chk-empty-icon {
      font-size: 4rem;
      color: var(--chk-border);
      margin-bottom: 16px;
    }

    .chk-empty-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--chk-text-primary);
      margin-bottom: 8px;
    }

    .chk-empty-text {
      font-size: 0.9rem;
      color: var(--chk-text-muted);
      margin-bottom: 20px;
    }

    /* ============================================
       TOAST NOTIFICATIONS
       ============================================ */
    .chk-toast-container {
      position: fixed;
      top: 24px;
      right: 24px;
      z-index: 9999;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .chk-toast {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 16px 20px;
      background: var(--chk-surface);
      border-radius: var(--chk-radius-md);
      box-shadow: var(--chk-shadow-lg);
      border-left: 4px solid;
      min-width: 320px;
      max-width: 420px;
      animation: chkSlideIn 0.3s ease;
    }

    @keyframes chkSlideIn {
      from {
        opacity: 0;
        transform: translateX(100%);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    .chk-toast.success {
      border-left-color: var(--chk-success);
    }

    .chk-toast.error {
      border-left-color: var(--chk-danger);
    }

    .chk-toast.warning {
      border-left-color: var(--chk-warning);
    }

    .chk-toast.info {
      border-left-color: var(--chk-info);
    }

    .chk-toast-icon {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 1rem;
      flex-shrink: 0;
    }

    .chk-toast.success .chk-toast-icon {
      background: var(--chk-success-soft);
      color: var(--chk-success);
    }

    .chk-toast.error .chk-toast-icon {
      background: var(--chk-danger-soft);
      color: var(--chk-danger);
    }

    .chk-toast-content {
      flex: 1;
    }

    .chk-toast-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--chk-text-primary);
    }

    .chk-toast-message {
      font-size: 0.8rem;
      color: var(--chk-text-secondary);
    }

    .chk-toast-close {
      background: none;
      border: none;
      color: var(--chk-text-muted);
      cursor: pointer;
      padding: 4px;
    }

    /* ============================================
       RESPONSIVE
       ============================================ */
    @media (max-width: 767px) {
      .chk-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .chk-header-actions {
        width: 100%;
      }

      .chk-filter-bar {
        flex-direction: column;
        align-items: stretch;
      }

      .chk-search-box {
        min-width: 100%;
      }

      .chk-filter-group {
        justify-content: space-between;
      }
    }

    /* Kit bridge: inside the SP kit the --chk-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --chk-border: var(--tk-border);
      --chk-border-light: var(--tk-border);
      --chk-danger: var(--tk-bad);
      --chk-danger-soft: var(--tk-bad-soft);
      --chk-primary: var(--tk-primary);
      --chk-primary-glow: var(--tk-primary-soft);
      --chk-primary-light: var(--tk-primary-strong);
      --chk-primary-soft: var(--tk-primary-soft);
      --chk-radius-md: var(--tk-radius);
      --chk-success: var(--tk-ok);
      --chk-success-soft: var(--tk-ok-soft);
      --chk-surface: var(--tk-surface);
      --chk-surface-secondary: var(--tk-surface-2);
      --chk-surface-tertiary: var(--tk-surface-2);
      --chk-text-muted: var(--tk-ink-3);
      --chk-text-primary: var(--tk-ink);
      --chk-text-secondary: var(--tk-ink-2);
      --chk-warning: var(--tk-warn);
      --chk-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --chk-info: #93c5fd;
      --chk-info-soft: rgba(59, 130, 246, .14);
      --chk-purple: #c4b5fd;
      --chk-purple-soft: rgba(139, 92, 246, .14);
      --chk-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --chk-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --chk-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --chk-shadow-sm: none;
    }
    .sp-page.chk-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .chk-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page chk-hub">
  <div class="container-fluid">

    <!-- Toast Container -->
    <div class="chk-toast-container" id="toastContainer"></div>

  <x-sp.page-header eyebrow="Attendance" title="Daily Check-In" lede="Mark attendance for students with active improvement plans">
    <x-slot:actions>
        <a href="{{ route('attendance.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-arrow-back"></i>
        Back
        </a>
        <a href="{{ route('attendance.plans.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-list-ul"></i>
        View Plans
        </a>
    </x-slot:actions>
  </x-sp.page-header>
    <!-- Control Bar -->
    <div class="chk-control-bar">
      <div class="chk-date-picker">
        <span class="chk-date-label">Check-in Date</span>
        <input type="date"
               id="check_in_date"
               class="chk-date-input"
               value="{{ $date }}"
               max="{{ now()->toDateString() }}">
      </div>

      <div class="chk-live-stats">
        <div class="chk-live-stat">
          <div class="chk-live-stat-value total" id="totalStudents">{{ $studentsWithPlans->count() }}</div>
          <div class="chk-live-stat-label">Total</div>
        </div>
        <div class="chk-live-stat">
          <div class="chk-live-stat-value present" id="presentCount">0</div>
          <div class="chk-live-stat-label">Present</div>
        </div>
        <div class="chk-live-stat">
          <div class="chk-live-stat-value absent" id="absentCount">0</div>
          <div class="chk-live-stat-label">Absent</div>
        </div>
        <div class="chk-live-stat">
          <div class="chk-live-stat-value late" id="lateCount">0</div>
          <div class="chk-live-stat-label">Late</div>
        </div>
      </div>

      <div class="chk-quick-actions">
        <button class="sp-button sp-quiet sp-sm" onclick="markAllAs('present')">
          <i class="bx bx-check-double"></i>
          Mark All Present
        </button>
        <button class="sp-button sp-go sp-sm" onclick="saveAllChanges()">
          <i class="bx bx-save"></i>
          Save All
        </button>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="chk-filter-bar">
      <div class="chk-search-box">
        <i class="bx bx-search"></i>
        <input type="text" class="chk-search-input" id="studentSearch" placeholder="Search students...">
      </div>

      <div class="chk-filter-group">
        <select class="chk-filter-select" id="statusFilter">
          <option value="">All Status</option>
          <option value="pending">Not Checked</option>
          <option value="present">Present</option>
          <option value="absent">Absent</option>
          <option value="late">Late</option>
        </select>

        <div class="chk-view-toggle">
          <button class="chk-view-btn active" data-view="grid" title="Grid View">
            <i class="bx bx-grid-alt"></i>
          </button>
          <button class="chk-view-btn" data-view="list" title="List View">
            <i class="bx bx-list-ul"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Students Grid -->
    @if($studentsWithPlans->count() > 0)
      <div class="chk-students-grid" id="studentsContainer">
        @foreach($studentsWithPlans as $plan)
          @php
            $currentStatus = $plan->today_check_in ? $plan->today_check_in->status : null;
            $cardClass = '';
            if ($currentStatus === 'present') $cardClass = 'checked';
            elseif ($currentStatus === 'absent') $cardClass = 'checked-absent';
            elseif ($currentStatus === 'late') $cardClass = 'checked-late';

            $gender = strtolower($plan->student->gender ?? 'male');
          @endphp
          <div class="chk-student-card {{ $cardClass }}"
               data-plan-id="{{ $plan->id }}"
               data-student-id="{{ $plan->student_id }}"
               data-student-name="{{ $plan->student->first_name }} {{ $plan->student->surname }}"
               data-status="{{ $currentStatus ?? 'pending' }}">

            <div class="chk-card-header">
              <div class="chk-student-info">
                <div class="chk-student-avatar {{ $gender }}">
                  {{ substr($plan->student->first_name, 0, 1) }}{{ substr($plan->student->surname, 0, 1) }}
                </div>
                <div>
                  <div class="chk-student-name">{{ $plan->student->first_name }} {{ $plan->student->surname }}</div>
                  <div class="chk-student-meta">
                    {{ $plan->student->class->name ?? 'N/A' }}
                    @if($plan->student->student_code)
                      • {{ $plan->student->student_code }}
                    @endif
                  </div>
                </div>
              </div>
              <span class="chk-status-badge {{ $currentStatus ?? 'pending' }}" id="badge_{{ $plan->id }}">
                {{ $currentStatus ? ucfirst($currentStatus) : 'Pending' }}
              </span>
            </div>

            <div class="chk-card-body">
              <form class="check-in-form" data-plan-id="{{ $plan->id }}">
                @csrf
                <input type="hidden" name="plan_id" value="{{ $plan->id }}">

                <!-- Status Options -->
                <div class="chk-status-options">
                  <div class="chk-status-option">
                    <input type="radio"
                           name="status_{{ $plan->id }}"
                           id="present_{{ $plan->id }}"
                           value="present"
                           class="status-radio"
                      {{ $currentStatus === 'present' ? 'checked' : '' }}>
                    <label for="present_{{ $plan->id }}" class="chk-status-label present-label">
                      <i class="bx bx-check-circle"></i> Present
                    </label>
                  </div>

                  <div class="chk-status-option">
                    <input type="radio"
                           name="status_{{ $plan->id }}"
                           id="absent_{{ $plan->id }}"
                           value="absent"
                           class="status-radio"
                      {{ $currentStatus === 'absent' ? 'checked' : '' }}>
                    <label for="absent_{{ $plan->id }}" class="chk-status-label absent-label">
                      <i class="bx bx-x-circle"></i> Absent
                    </label>
                  </div>

                  <div class="chk-status-option">
                    <input type="radio"
                           name="status_{{ $plan->id }}"
                           id="late_{{ $plan->id }}"
                           value="late"
                           class="status-radio"
                      {{ $currentStatus === 'late' ? 'checked' : '' }}>
                    <label for="late_{{ $plan->id }}" class="chk-status-label late-label">
                      <i class="bx bx-time-five"></i> Late
                    </label>
                  </div>

                  <div class="chk-status-option">
                    <input type="radio"
                           name="status_{{ $plan->id }}"
                           id="excused_{{ $plan->id }}"
                           value="excused"
                           class="status-radio"
                      {{ $currentStatus === 'excused' ? 'checked' : '' }}>
                    <label for="excused_{{ $plan->id }}" class="chk-status-label excused-label">
                      <i class="bx bx-shield-quarter"></i> Excused
                    </label>
                  </div>
                </div>

                <!-- Conditional Fields Container -->
                <div class="chk-conditional-fields">
                  <!-- Conditional: Time Field (for late) -->
                  <div class="chk-conditional-field time-field" id="timeField_{{ $plan->id }}">
                    <label class="chk-field-label">Check-in Time</label>
                    <input type="time"
                           name="check_in_time"
                           class="chk-field-input"
                           value="{{ $plan->today_check_in && $plan->today_check_in->check_in_time ? $plan->today_check_in->check_in_time->format('H:i') : '' }}">
                  </div>

                  <!-- Conditional: Reason (for absent) -->
                  <div class="chk-conditional-field reason-field" id="reasonField_{{ $plan->id }}">
                    <label class="chk-field-label">Reason for Absence</label>
                    <input type="text"
                           name="reason_for_absence"
                           class="chk-field-input"
                           placeholder="Brief reason..."
                           value="{{ $plan->today_check_in ? $plan->today_check_in->reason_for_absence : '' }}">
                  </div>

                  <!-- Conditional: Follow-up (for absent/late) -->
                  <div class="chk-conditional-field followup-field" id="followupField_{{ $plan->id }}">
                    <label class="chk-field-label">Follow-up Action</label>
                    <select name="follow_up_action" class="chk-field-select">
                      <option
                        value="none" {{ ($plan->today_check_in && $plan->today_check_in->follow_up_action === 'none') ? 'selected' : '' }}>
                        No action needed
                      </option>
                      <option
                        value="parent_call" {{ ($plan->today_check_in && $plan->today_check_in->follow_up_action === 'parent_call') ? 'selected' : '' }}>
                        Call Parent
                      </option>
                      <option
                        value="send_sms" {{ ($plan->today_check_in && $plan->today_check_in->follow_up_action === 'send_sms') ? 'selected' : '' }}>
                        Send SMS
                      </option>
                      <option
                        value="counselor_referral" {{ ($plan->today_check_in && $plan->today_check_in->follow_up_action === 'counselor_referral') ? 'selected' : '' }}>
                        Refer to Counselor
                      </option>
                    </select>
                  </div>

                  <!-- Notes -->
                  <div class="chk-conditional-field notes-field" id="notesField_{{ $plan->id }}">
                    <label class="chk-field-label">Notes (optional)</label>
                    <textarea name="notes"
                              class="chk-field-textarea"
                              placeholder="Additional notes...">{{ $plan->today_check_in ? $plan->today_check_in->notes : '' }}</textarea>
                  </div>
                </div>
              </form>
            </div>

            <div class="chk-card-footer">
              <a href="{{ route('attendance.plans.show', $plan->id) }}" class="chk-plan-link">
                <i class="bx bx-target-lock"></i>
                View Plan
              </a>
              <button type="button" class="chk-save-btn" data-plan-id="{{ $plan->id }}">
                <i class="bx bx-save"></i>
                Save
              </button>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <div class="chk-empty-state">
        <div class="chk-empty-icon">
          <i class="bx bx-calendar-event"></i>
        </div>
        <h3 class="chk-empty-title">No Active Plans</h3>
        <p class="chk-empty-text">There are no students with active attendance improvement plans for today.</p>
        <a href="{{ route('attendance.plans.create') }}" class="sp-button sp-go">
          <i class="bx bx-plus"></i>
          Create New Plan
        </a>
      </div>
    @endif
  </div>

  @section('page-script')
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        // Initialize counters
        updateCounters();

        // Initialize conditional fields based on current status
        document.querySelectorAll('.status-radio:checked').forEach(radio => {
          const card = radio.closest('.chk-student-card');
          toggleConditionalFields(card, radio.value);
        });

        // Date change handler
        document.getElementById('check_in_date').addEventListener('change', function() {
          window.location.href = '{{ route("attendance.daily-check-in") }}?date=' + this.value;
        });

        // Status radio change handler
        document.querySelectorAll('.status-radio').forEach(radio => {
          radio.addEventListener('change', function() {
            const card = this.closest('.chk-student-card');
            const status = this.value;

            toggleConditionalFields(card, status);
            updateCardState(card, status);
            updateCounters();

            // Auto-save after delay
            clearTimeout(card.saveTimeout);
            card.saveTimeout = setTimeout(() => {
              saveCheckIn(card);
            }, 1500);
          });
        });

        // Manual save button click
        document.querySelectorAll('.chk-save-btn').forEach(btn => {
          btn.addEventListener('click', function() {
            const card = this.closest('.chk-student-card');
            saveCheckIn(card);
          });
        });

        // Search functionality
        document.getElementById('studentSearch').addEventListener('input', function() {
          const searchTerm = this.value.toLowerCase();
          document.querySelectorAll('.chk-student-card').forEach(card => {
            const name = (card.dataset.studentName || '').toLowerCase();
            card.style.display = name.includes(searchTerm) ? '' : 'none';
          });
        });

        // Status filter
        document.getElementById('statusFilter').addEventListener('change', function() {
          const filterValue = this.value;
          document.querySelectorAll('.chk-student-card').forEach(card => {
            if (!filterValue) {
              card.style.display = '';
            } else {
              const status = card.dataset.status || 'pending';
              card.style.display = status === filterValue ? '' : 'none';
            }
          });
        });

        // View toggle
        document.querySelectorAll('.chk-view-btn').forEach(btn => {
          btn.addEventListener('click', function() {
            const view = this.dataset.view;
            const container = document.getElementById('studentsContainer');

            // Update button states
            document.querySelectorAll('.chk-view-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            // Toggle view class
            if (view === 'list') {
              container.classList.add('list-view');
            } else {
              container.classList.remove('list-view');
            }
          });
        });

        // Toggle conditional fields based on status
        function toggleConditionalFields(card, status) {
          const timeField = card.querySelector('.time-field');
          const reasonField = card.querySelector('.reason-field');
          const followupField = card.querySelector('.followup-field');
          const notesField = card.querySelector('.notes-field');

          // Hide all first
          [timeField, reasonField, followupField, notesField].forEach(f => {
            if (f) f.classList.remove('visible');
          });

          // Show based on status
          if (status === 'late') {
            timeField?.classList.add('visible');
            followupField?.classList.add('visible');
            notesField?.classList.add('visible');
          } else if (status === 'absent') {
            reasonField?.classList.add('visible');
            followupField?.classList.add('visible');
            notesField?.classList.add('visible');
          } else if (status === 'excused') {
            reasonField?.classList.add('visible');
            notesField?.classList.add('visible');
          }
        }

        // Update card visual state
        function updateCardState(card, status) {
          card.classList.remove('checked', 'checked-absent', 'checked-late');
          card.dataset.status = status;

          if (status === 'present') card.classList.add('checked');
          else if (status === 'absent') card.classList.add('checked-absent');
          else if (status === 'late') card.classList.add('checked-late');

          // Update badge
          const badge = card.querySelector('.chk-status-badge');
          badge.className = 'chk-status-badge ' + status;
          badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
        }

        // Update live counters
        function updateCounters() {
          const present = document.querySelectorAll('input[value="present"]:checked').length;
          const absent = document.querySelectorAll('input[value="absent"]:checked').length;
          const late = document.querySelectorAll('input[value="late"]:checked').length;

          document.getElementById('presentCount').textContent = present;
          document.getElementById('absentCount').textContent = absent;
          document.getElementById('lateCount').textContent = late;
        }

        // Save check-in via AJAX
        function saveCheckIn(card) {
          const form = card.querySelector('.check-in-form');
          const planId = form.dataset.planId;
          const btn = card.querySelector('.chk-save-btn');

          const statusRadio = form.querySelector(`input[name="status_${planId}"]:checked`);
          if (!statusRadio) {
            return;
          }

          const formData = {
            plan_id: planId,
            status: statusRadio.value,
            check_in_time: form.querySelector('input[name="check_in_time"]')?.value || '',
            reason_for_absence: form.querySelector('input[name="reason_for_absence"]')?.value || '',
            follow_up_action: form.querySelector('select[name="follow_up_action"]')?.value || 'none',
            notes: form.querySelector('textarea[name="notes"]')?.value || '',
            _token: '{{ csrf_token() }}'
          };

          btn.disabled = true;
          btn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Saving...';

          fetch('{{ route("attendance.store-check-in") }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': '{{ csrf_token() }}',
              'Accept': 'application/json'
            },
            body: JSON.stringify(formData)
          })
            .then(response => {
              if (!response.ok) {
                return response.json().then(data => {
                  throw new Error(data.message || `Server error: ${response.status}`);
                });
              }
              return response.json();
            })
            .then(data => {
              if (data.success) {
                btn.innerHTML = '<i class="bx bx-check"></i> Saved';
                btn.classList.add('saved');

                // Update card status
                card.dataset.status = formData.status;
                card.classList.remove('checked', 'checked-absent', 'checked-late');
                if (formData.status === 'present') card.classList.add('checked');
                else if (formData.status === 'absent') card.classList.add('checked-absent');
                else if (formData.status === 'late') card.classList.add('checked-late');

                // Update badge
                const badge = card.querySelector('.chk-status-badge');
                if (badge) {
                  badge.className = `chk-status-badge ${formData.status}`;
                  badge.textContent = formData.status.charAt(0).toUpperCase() + formData.status.slice(1);
                }

                updateCounters();

                setTimeout(() => {
                  btn.innerHTML = '<i class="bx bx-save"></i> Save';
                  btn.classList.remove('saved');
                }, 2000);
              } else {
              }
            })
            .catch(error => {
              console.error('Save error:', error);
            })
            .finally(() => {
              btn.disabled = false;
            });
        }

        // Mark all students as a specific status
        window.markAllAs = async function(status) {

          document.querySelectorAll(`.status-radio[value="${status}"]`).forEach(radio => {
            radio.checked = true;
            const card = radio.closest('.chk-student-card');
            toggleConditionalFields(card, status);
            updateCardState(card, status);
          });

          updateCounters();
        };

        // Save all changes
        window.saveAllChanges = function() {
          const cards = document.querySelectorAll('.chk-student-card');
          let count = 0;

          cards.forEach(card => {
            const form = card.querySelector('.check-in-form');
            const planId = form.dataset.planId;
            const statusRadio = form.querySelector(`input[name="status_${planId}"]:checked`);

            if (statusRadio) {
              count++;
              saveCheckIn(card);
            }
          });

          if (count === 0) {
          } else {
          }
        };

        // Toast notification
      });
    </script>
  @endsection
</div>
@endsection
