@php
  use Carbon\Carbon;
@endphp
@extends('layouts/contentNavbarLayout')

@section('title', 'Mark Attendance')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />
  <style>
    /* ============================================
       ATTENDANCE MARKING - MODERN REDESIGN
       State-of-the-art, clean interface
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
      --att-success-medium: rgba(18, 184, 134, 0.15);
      --att-danger: #fa5252;
      --att-danger-soft: rgba(250, 82, 82, 0.1);
      --att-warning: #fab005;
      --att-warning-soft: rgba(250, 176, 5, 0.1);
      --att-orange: #fd7e14;
      --att-orange-soft: rgba(253, 126, 20, 0.1);
      --att-info: #228be6;
      --att-info-soft: rgba(34, 139, 230, 0.1);
      --att-purple: #7950f2;
      --att-purple-soft: rgba(121, 80, 242, 0.1);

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
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--att-primary-soft);
      border-radius: var(--att-radius-md);
      color: var(--att-primary);
      font-size: 1.5rem;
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

    /* ============================================
       FILTER BAR - Streamlined Inline Design
       ============================================ */
    .att-filter-bar {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 16px 20px;
      background: var(--att-surface);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-lg);
      margin-bottom: 24px;
      flex-wrap: wrap;
    }

    .att-filter-group {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .att-filter-label {
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--att-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      white-space: nowrap;
    }

    .att-filter-select,
    .att-filter-input {
      padding: 10px 16px;
      font-size: 0.9rem;
      font-weight: 500;
      color: var(--att-text-primary);
      background: var(--att-surface-secondary);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-sm);
      transition: var(--att-transition);
      min-width: 180px;
    }

    .att-filter-select:focus,
    .att-filter-input:focus {
      outline: none;
      border-color: var(--att-primary);
      background: var(--att-surface);
      box-shadow: var(--att-shadow-focus);
    }

    .att-filter-divider {
      width: 1px;
      height: 32px;
      background: var(--att-border);
      margin: 0 8px;
    }

    .att-filter-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 20px;
      font-size: 0.9rem;
      font-weight: 600;
      color: white;
      background: var(--att-primary);
      border: none;
      border-radius: var(--att-radius-sm);
      cursor: pointer;
      transition: var(--att-transition);
    }

    .att-filter-btn:hover {
      background: var(--att-primary-light);
      transform: translateY(-1px);
      box-shadow: var(--att-shadow-md);
    }

    @media (max-width: 991px) {
      .att-filter-bar {
        flex-direction: column;
        align-items: stretch;
      }

      .att-filter-group {
        flex-direction: column;
        align-items: stretch;
      }

      .att-filter-divider {
        display: none;
      }

      .att-filter-select,
      .att-filter-input {
        min-width: 100%;
      }
    }

    /* ============================================
       STATS BAR - Horizontal Metrics Strip
       ============================================ */
    .att-stats-bar {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .att-stats-bar {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    @media (max-width: 767px) {
      .att-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .att-stat-card {
      background: var(--att-surface);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      transition: var(--att-transition);
    }

    .att-stat-card:hover {
      border-color: var(--att-border-light);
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
      background: var(--att-surface-secondary);
      color: var(--att-text-secondary);
    }

    .att-stat-icon.present {
      background: var(--att-success-soft);
      color: var(--att-success);
    }

    .att-stat-icon.absent {
      background: var(--att-danger-soft);
      color: var(--att-danger);
    }

    .att-stat-icon.late {
      background: var(--att-warning-soft);
      color: var(--att-warning);
    }

    .att-stat-icon.unmarked {
      background: var(--att-surface-tertiary);
      color: var(--att-text-muted);
    }

    .att-stat-icon.rate {
      background: var(--att-primary-soft);
      color: var(--att-primary);
    }

    .att-stat-content {
      flex: 1;
      min-width: 0;
    }

    .att-stat-label {
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--att-text-muted);
      margin-bottom: 4px;
      white-space: nowrap;
    }

    .att-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--att-text-primary);
      line-height: 1;
    }

    .att-stat-value.present {
      color: var(--att-success);
    }

    .att-stat-value.absent {
      color: var(--att-danger);
    }

    .att-stat-value.late {
      color: var(--att-warning);
    }

    .att-stat-value.rate {
      color: var(--att-primary);
    }

    /* ============================================
       MAIN ATTENDANCE PANEL
       ============================================ */
    .att-main-panel {
      background: var(--att-surface);
      border: 1px solid var(--att-border);
      border-radius: var(--att-radius-lg);
      overflow: hidden;
    }

    .att-panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 24px;
      border-bottom: 1px solid var(--att-border);
      flex-wrap: wrap;
      gap: 16px;
    }

    .att-panel-title-section {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .att-class-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      background: var(--att-primary-soft);
      color: var(--att-primary);
      font-size: 0.85rem;
      font-weight: 600;
      border-radius: var(--att-radius-sm);
    }

    .att-date-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      background: var(--att-surface-secondary);
      color: var(--att-text-secondary);
      font-size: 0.85rem;
      font-weight: 500;
      border-radius: var(--att-radius-sm);
    }

    .att-panel-actions {
      display: flex;
      align-items: center;
      gap: 10px;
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
      white-space: nowrap;
    }

    .att-btn-secondary {
      color: var(--att-text-secondary);
      background: var(--att-surface-secondary);
      border: 1px solid var(--att-border);
    }

    .att-btn-secondary:hover {
      background: var(--att-surface-tertiary);
      border-color: var(--att-text-muted);
    }

    .att-btn-success {
      color: white;
      background: var(--att-success);
    }

    .att-btn-success:hover {
      background: #0ca678;
      transform: translateY(-1px);
      box-shadow: var(--att-shadow-md);
    }

    .att-btn-primary {
      color: white;
      background: var(--att-primary);
    }

    .att-btn-primary:hover {
      background: var(--att-primary-light);
      transform: translateY(-1px);
      box-shadow: var(--att-shadow-md);
    }

    /* ============================================
       ATTENDANCE TABLE - Modern Design
       ============================================ */
    .att-table-container {
      overflow-x: auto;
    }

    .att-table {
      width: 100%;
      border-collapse: collapse;
    }

    .att-table thead {
      background: var(--att-surface-secondary);
      position: sticky;
      top: 0;
      z-index: 10;
    }

    .att-table th {
      padding: 14px 20px;
      font-size: 0.75rem;
      font-weight: 700;
      color: var(--att-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      text-align: left;
      border-bottom: 1px solid var(--att-border);
    }

    .att-table th:first-child {
      padding-left: 24px;
    }

    .att-table th:last-child {
      padding-right: 24px;
    }

    .att-table tbody tr {
      border-bottom: 1px solid var(--att-border-light);
      transition: var(--att-transition-fast);
    }

    .att-table tbody tr:hover {
      background: var(--att-surface-secondary);
    }

    .att-table tbody tr:last-child {
      border-bottom: none;
    }

    .att-table td {
      padding: 16px 20px;
      font-size: 0.9rem;
      color: var(--att-text-primary);
      vertical-align: middle;
    }

    .att-table td:first-child {
      padding-left: 24px;
    }

    .att-table td:last-child {
      padding-right: 24px;
    }

    /* Row Number */
    .att-row-number {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--att-surface-secondary);
      color: var(--att-text-muted);
      font-size: 0.85rem;
      font-weight: 600;
      border-radius: var(--att-radius-sm);
    }

    /* Student Info */
    .att-student-info {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .att-student-avatar {
      width: 42px;
      height: 42px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--att-primary-soft);
      color: var(--att-primary);
      font-size: 0.85rem;
      font-weight: 700;
      border-radius: 50%;
      flex-shrink: 0;
    }

    .att-student-avatar.male {
      background: var(--att-info-soft);
      color: var(--att-info);
    }

    .att-student-avatar.female {
      background: var(--att-orange-soft);
      color: var(--att-orange);
    }

    .att-student-name {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--att-text-primary);
    }

    .att-student-id {
      font-size: 0.8rem;
      color: var(--att-text-muted);
      margin-top: 2px;
    }

    /* ============================================
       STATUS BUTTONS - Interactive Quick-Tap
       ============================================ */
    .att-status-group {
      display: flex;
      gap: 6px;
    }

    .att-status-btn {
      width: 38px;
      height: 38px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.1rem;
      border: 2px solid var(--att-border);
      border-radius: var(--att-radius-sm);
      background: var(--att-surface);
      color: var(--att-text-muted);
      cursor: pointer;
      transition: var(--att-transition-fast);
      position: relative;
    }

    .att-status-btn:hover {
      border-color: var(--att-text-muted);
      color: var(--att-text-secondary);
      transform: scale(1.05);
    }

    /* Present Button */
    .att-status-btn.present:hover,
    .att-status-btn.present.active {
      border-color: var(--att-success);
      background: var(--att-success);
      color: white;
      box-shadow: 0 2px 8px rgba(18, 184, 134, 0.3);
    }

    /* Absent Button */
    .att-status-btn.absent:hover,
    .att-status-btn.absent.active {
      border-color: var(--att-danger);
      background: var(--att-danger);
      color: white;
      box-shadow: 0 2px 8px rgba(250, 82, 82, 0.3);
    }

    /* Late Button */
    .att-status-btn.late:hover,
    .att-status-btn.late.active {
      border-color: var(--att-warning);
      background: var(--att-warning);
      color: white;
      box-shadow: 0 2px 8px rgba(250, 176, 5, 0.3);
    }

    /* Excused Button */
    .att-status-btn.excused:hover,
    .att-status-btn.excused.active {
      border-color: var(--att-purple);
      background: var(--att-purple);
      color: white;
      box-shadow: 0 2px 8px rgba(121, 80, 242, 0.3);
    }

    /* Half Day Button */
    .att-status-btn.half_day:hover,
    .att-status-btn.half_day.active {
      border-color: var(--att-orange);
      background: var(--att-orange);
      color: white;
      box-shadow: 0 2px 8px rgba(253, 126, 20, 0.3);
    }

    /* Status Tooltip */
    .att-status-btn::after {
      content: attr(data-tooltip);
      position: absolute;
      bottom: calc(100% + 8px);
      left: 50%;
      transform: translateX(-50%);
      padding: 6px 10px;
      background: var(--att-text-primary);
      color: white;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 6px;
      white-space: nowrap;
      opacity: 0;
      visibility: hidden;
      transition: var(--att-transition-fast);
      pointer-events: none;
    }

    .att-status-btn:hover::after {
      opacity: 1;
      visibility: visible;
    }

    /* ============================================
       REMARKS INPUT
       ============================================ */
    .att-remarks-input,
    .att-reason-input {
      width: 100%;
      padding: 10px 14px;
      font-size: 0.875rem;
      color: var(--att-text-primary);
      background: var(--att-surface-secondary);
      border: 1px solid transparent;
      border-radius: var(--att-radius-sm);
      transition: var(--att-transition);
    }

    .att-remarks-input::placeholder,
    .att-reason-input::placeholder {
      color: var(--att-text-muted);
    }

    .att-remarks-input:focus,
    .att-reason-input:focus {
      outline: none;
      background: var(--att-surface);
      border-color: var(--att-primary);
      box-shadow: var(--att-shadow-focus);
    }

    .att-reason-input.required {
      background: var(--att-danger-soft);
      border-color: var(--att-danger);
    }

    .att-reason-input.required:focus {
      box-shadow: 0 0 0 3px rgba(250, 82, 82, 0.15);
    }

    /* ============================================
       EMPTY STATE
       ============================================ */
    .att-empty-state {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 80px 24px;
      text-align: center;
    }

    .att-empty-icon {
      width: 100px;
      height: 100px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--att-surface-secondary);
      border-radius: 50%;
      color: var(--att-text-muted);
      font-size: 2.5rem;
      margin-bottom: 24px;
    }

    .att-empty-title {
      font-size: 1.25rem;
      font-weight: 600;
      color: var(--att-text-primary);
      margin-bottom: 8px;
    }

    .att-empty-text {
      font-size: 0.95rem;
      color: var(--att-text-muted);
      max-width: 400px;
    }

    /* ============================================
       TOAST NOTIFICATIONS
       ============================================ */
    .att-toast-container {
      position: fixed;
      top: 24px;
      right: 24px;
      z-index: 9999;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .att-toast {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 16px 20px;
      background: var(--att-surface);
      border-radius: var(--att-radius-md);
      box-shadow: var(--att-shadow-lg);
      border-left: 4px solid;
      min-width: 320px;
      max-width: 420px;
      animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateX(100%);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    .att-toast.success {
      border-left-color: var(--att-success);
    }

    .att-toast.error {
      border-left-color: var(--att-danger);
    }

    .att-toast.warning {
      border-left-color: var(--att-warning);
    }

    .att-toast-icon {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 1rem;
      flex-shrink: 0;
    }

    .att-toast.success .att-toast-icon {
      background: var(--att-success-soft);
      color: var(--att-success);
    }

    .att-toast.error .att-toast-icon {
      background: var(--att-danger-soft);
      color: var(--att-danger);
    }

    .att-toast.warning .att-toast-icon {
      background: var(--att-warning-soft);
      color: var(--att-warning);
    }

    .att-toast-content {
      flex: 1;
    }

    .att-toast-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--att-text-primary);
      margin-bottom: 2px;
    }

    .att-toast-message {
      font-size: 0.85rem;
      color: var(--att-text-secondary);
    }

    .att-toast-close {
      width: 28px;
      height: 28px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: none;
      border: none;
      color: var(--att-text-muted);
      cursor: pointer;
      border-radius: 50%;
      transition: var(--att-transition-fast);
    }

    .att-toast-close:hover {
      background: var(--att-surface-secondary);
      color: var(--att-text-primary);
    }

    /* ============================================
       PROGRESS INDICATOR
       ============================================ */
    .att-progress-bar {
      height: 4px;
      background: var(--att-surface-secondary);
      border-radius: 2px;
      overflow: hidden;
      margin: 0 24px 0 24px;
    }

    .att-progress-fill {
      height: 100%;
      background: var(--att-success);
      border-radius: 2px;
      transition: width 0.3s ease;
    }

    .att-progress-info {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 24px 20px 24px;
      font-size: 0.8rem;
      color: var(--att-text-muted);
    }

    .att-progress-text span {
      font-weight: 600;
      color: var(--att-success);
    }

    /* ============================================
       KEYBOARD SHORTCUTS HINT
       ============================================ */
    .att-shortcuts-hint {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 12px 24px;
      background: var(--att-surface-secondary);
      border-top: 1px solid var(--att-border);
      font-size: 0.8rem;
      color: var(--att-text-muted);
    }

    .att-shortcut {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .att-key {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 22px;
      height: 22px;
      padding: 0 6px;
      background: var(--att-surface);
      border: 1px solid var(--att-border);
      border-radius: 4px;
      font-size: 0.7rem;
      font-weight: 600;
      color: var(--att-text-secondary);
    }

    /* ============================================
       ROW STATES
       ============================================ */
    .att-table tbody tr.marked-present {
      background: var(--att-success-soft);
    }

    .att-table tbody tr.marked-absent {
      background: var(--att-danger-soft);
    }

    .att-table tbody tr.marked-late {
      background: var(--att-warning-soft);
    }

    .att-table tbody tr.marked-excused {
      background: var(--att-purple-soft);
    }

    .att-table tbody tr.marked-half_day {
      background: var(--att-orange-soft);
    }

    /* ============================================
       RESPONSIVE ADJUSTMENTS
       ============================================ */
    @media (max-width: 991px) {
      .att-panel-header {
        flex-direction: column;
        align-items: stretch;
      }

      .att-panel-actions {
        justify-content: flex-end;
      }

      .att-shortcuts-hint {
        display: none;
      }
    }

    @media (max-width: 767px) {
      .att-table th:nth-child(4),
      .att-table td:nth-child(4) {
        display: none;
      }

      .att-status-btn {
        width: 34px;
        height: 34px;
        font-size: 1rem;
      }

      .att-student-avatar {
        width: 36px;
        height: 36px;
      }
    }

    /* ============================================
       LOADING OVERLAY
       ============================================ */
    .att-loading-overlay {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(255, 255, 255, 0.9);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      opacity: 0;
      visibility: hidden;
      transition: var(--att-transition);
    }

    .att-loading-overlay.active {
      opacity: 1;
      visibility: visible;
    }

    .att-spinner {
      width: 48px;
      height: 48px;
      border: 4px solid var(--att-border);
      border-top-color: var(--att-primary);
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
      margin-bottom: 16px;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    .att-loading-text {
      font-size: 0.95rem;
      font-weight: 500;
      color: var(--att-text-secondary);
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
      --att-info: #93c5fd;
      --att-info-soft: rgba(59, 130, 246, .14);
      --att-orange: #fdba74;
      --att-orange-soft: rgba(249, 115, 22, .14);
      --att-purple: #c4b5fd;
      --att-purple-soft: rgba(139, 92, 246, .14);
      --att-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --att-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --att-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --att-shadow-sm: none;
    }
        @media (max-width: 767.98px) {
      .att-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"></script>
@endsection

@section('content')
  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Mark Class Attendance',
        'breadcrumbs' => [
            ['text' => 'Attendance', 'url' => route('attendance.index')],
            ['text' => 'Mark Attendance', 'url' => '#'],
        ],
        'headerMessage' => 'Quickly mark attendance for your class',
        'iconToDisplay' => 'fas fa-user-check',
    ])


    <!-- Streamlined Filter Bar -->
    <form method="GET" action="{{ route('attendance.mark') }}" id="filterForm">
      <div class="att-filter-bar">
        <div class="att-filter-group">
          <span class="att-filter-label">Class</span>
          <select class="att-filter-select" name="class_id" id="class_id" required>
            @foreach($classes as $class)
              <option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>
                {{ $class->level_name }} - {{ $class->name }} ({{ $class->students->count() }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="att-filter-divider"></div>

        <div class="att-filter-group">
          <span class="att-filter-label">Date</span>
          <input type="text"
                 class="att-filter-input flatpickr-date"
                 name="date"
                 id="date"
                 value="{{ $selectedDate }}"
                 required>
        </div>

        <div class="att-filter-divider"></div>

        <div class="att-filter-group">
          <span class="att-filter-label">Session</span>
          <select class="att-filter-select" name="session" id="session" required style="min-width: 140px;">
            <option value="full_day" {{ $selectedSession == 'full_day' ? 'selected' : '' }}>Full Day</option>
            <option value="morning" {{ $selectedSession == 'morning' ? 'selected' : '' }}>Morning</option>
            <option value="afternoon" {{ $selectedSession == 'afternoon' ? 'selected' : '' }}>Afternoon</option>
          </select>
        </div>

        <button type="submit" class="att-filter-btn">
          <i class="bx bx-refresh"></i>
          Load
        </button>
      </div>
    </form>

    @if($selectedClass)
      <!-- Stats Bar -->
      <div class="att-stats-bar">
        <div class="att-stat-card">
          <div class="att-stat-icon total">
            <i class="bx bx-group"></i>
          </div>
          <div class="att-stat-content">
            <div class="att-stat-label">Total Students</div>
            <div class="att-stat-value">{{ $stats['total'] }}</div>
          </div>
        </div>

        <div class="att-stat-card">
          <div class="att-stat-icon present">
            <i class="bx bx-check-circle"></i>
          </div>
          <div class="att-stat-content">
            <div class="att-stat-label">Present</div>
            <div class="att-stat-value present" id="presentCount">{{ $stats['present'] }}</div>
          </div>
        </div>

        <div class="att-stat-card">
          <div class="att-stat-icon absent">
            <i class="bx bx-x-circle"></i>
          </div>
          <div class="att-stat-content">
            <div class="att-stat-label">Absent</div>
            <div class="att-stat-value absent" id="absentCount">{{ $stats['absent'] }}</div>
          </div>
        </div>

        <div class="att-stat-card">
          <div class="att-stat-icon late">
            <i class="bx bx-time"></i>
          </div>
          <div class="att-stat-content">
            <div class="att-stat-label">Late</div>
            <div class="att-stat-value late" id="lateCount">{{ $stats['late'] }}</div>
          </div>
        </div>

        <div class="att-stat-card">
          <div class="att-stat-icon unmarked">
            <i class="bx bx-help-circle"></i>
          </div>
          <div class="att-stat-content">
            <div class="att-stat-label">Unmarked</div>
            <div class="att-stat-value" id="unmarkedCount">{{ $stats['unmarked'] }}</div>
          </div>
        </div>

        <div class="att-stat-card">
          <div class="att-stat-icon rate">
            <i class="bx bx-trending-up"></i>
          </div>
          <div class="att-stat-content">
            <div class="att-stat-label">Attendance Rate</div>
            <div class="att-stat-value rate" id="attendanceRate">{{ $stats['attendance_rate'] }}%</div>
          </div>
        </div>
      </div>

      <!-- Main Attendance Panel -->
      <div class="att-main-panel">
        <!-- Panel Header -->
        <div class="att-panel-header">
          <div class="att-panel-title-section">
            <span class="att-class-badge">
              <i class="bx bx-book-open"></i>
              {{ $selectedClass->level_name }} - {{ $selectedClass->name }}
            </span>
            <span class="att-date-badge">
              <i class="bx bx-calendar"></i>
              {{ Carbon::parse($selectedDate)->format('l, M d, Y') }}
            </span>
          </div>
          <div class="att-panel-actions">
            <button type="button" class="sp-button sp-quiet" id="clearAllBtn">
              <i class="bx bx-reset"></i>
              Clear All
            </button>
            <button type="button" class="sp-button sp-go" id="markAllPresentBtn">
              <i class="bx bx-check-double"></i>
              Mark All Present
            </button>
            <button type="button" class="sp-button sp-go" id="saveAttendanceBtn">
              <i class="bx bx-save"></i>
              Save Attendance
            </button>
          </div>
        </div>

        <!-- Progress Bar -->
        <div class="att-progress-bar">
          <div class="att-progress-fill" id="progressFill" style="width: 0%;"></div>
        </div>
        <div class="att-progress-info">
          <span class="att-progress-text"><span
              id="markedCount">0</span> of {{ $stats['total'] }} students marked</span>
          <span id="progressPercent">0% complete</span>
        </div>

        <!-- Attendance Table -->
        <div class="att-table-container">
          <table class="att-table" id="attendanceTable">
            <thead>
            <tr>
              <th style="width: 60px;">#</th>
              <th style="width: 25%;">Student</th>
              <th style="width: 200px;">Status</th>
              <th>Remarks</th>
              <th>Absence Reason</th>
            </tr>
            </thead>
            <tbody>
            @foreach($attendanceData as $index => $data)
              <tr data-student-id="{{ $data['student']->id }}"
                  class="{{ $data['status'] ? 'marked-' . $data['status'] : '' }}">
                <td>
                  <div class="att-row-number">{{ $index + 1 }}</div>
                </td>
                <td>
                  <div class="att-student-info">
                    <div class="att-student-avatar {{ $data['student']->gender ?? 'male' }}">
                      {{ substr($data['student']->first_name, 0, 1) }}{{ substr($data['student']->surname, 0, 1) }}
                    </div>
                    <div>
                      <div
                        class="att-student-name">{{ $data['student']->first_name }} {{ $data['student']->surname }}</div>
                      <div class="att-student-id">ID: {{ $data['student']->admission_no ?? 'N/A' }}</div>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="att-status-group">
                    <button type="button"
                            class="att-status-btn present {{ $data['status'] == 'present' ? 'active' : '' }}"
                            data-student-id="{{ $data['student']->id }}"
                            data-status="present"
                            data-tooltip="Present">
                      <i class="bx bx-check"></i>
                    </button>
                    <button type="button"
                            class="att-status-btn absent {{ $data['status'] == 'absent' ? 'active' : '' }}"
                            data-student-id="{{ $data['student']->id }}"
                            data-status="absent"
                            data-tooltip="Absent">
                      <i class="bx bx-x"></i>
                    </button>
                    <button type="button"
                            class="att-status-btn late {{ $data['status'] == 'late' ? 'active' : '' }}"
                            data-student-id="{{ $data['student']->id }}"
                            data-status="late"
                            data-tooltip="Late">
                      <i class="bx bx-time"></i>
                    </button>
                    <button type="button"
                            class="att-status-btn excused {{ $data['status'] == 'excused' ? 'active' : '' }}"
                            data-student-id="{{ $data['student']->id }}"
                            data-status="excused"
                            data-tooltip="Excused">
                      <i class="bx bx-note"></i>
                    </button>
                    <button type="button"
                            class="att-status-btn half_day {{ $data['status'] == 'half_day' ? 'active' : '' }}"
                            data-student-id="{{ $data['student']->id }}"
                            data-status="half_day"
                            data-tooltip="Half Day">
                      <i class="bx bx-adjust"></i>
                    </button>
                  </div>
                </td>
                <td>
                  <input type="text"
                         class="att-remarks-input"
                         data-student-id="{{ $data['student']->id }}"
                         placeholder="Add remarks..."
                         value="{{ $data['remarks'] ?? '' }}">
                </td>
                <td>
                  <input type="text"
                         class="att-reason-input {{ $data['status'] == 'absent' ? 'required' : '' }}"
                         data-student-id="{{ $data['student']->id }}"
                         placeholder="{{ $data['status'] == 'absent' ? 'Required for absent' : 'If absent, state reason' }}"
                         value="{{ $data['absence_reason'] ?? '' }}">
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>

        <!-- Keyboard Shortcuts -->
        <div class="att-shortcuts-hint">
          <span>Keyboard Shortcuts:</span>
          <span class="att-shortcut">
            <span class="att-key">P</span> Present
          </span>
          <span class="att-shortcut">
            <span class="att-key">A</span> Absent
          </span>
          <span class="att-shortcut">
            <span class="att-key">L</span> Late
          </span>
          <span class="att-shortcut">
            <span class="att-key">↑</span><span class="att-key">↓</span> Navigate
          </span>
          <span class="att-shortcut">
            <span class="att-key">Ctrl</span>+<span class="att-key">S</span> Save
          </span>
        </div>
      </div>
    @else
      <!-- Empty State -->
      <div class="att-main-panel">
        <div class="att-empty-state">
          <div class="att-empty-icon">
            <i class="bx bx-select-multiple"></i>
          </div>
          <h2 class="att-empty-title">Select a Class to Begin</h2>
          <p class="att-empty-text">Choose a class from the filter above to start marking attendance for your
            students.</p>
        </div>
      </div>
    @endif
  </div>

  <!-- Loading Overlay -->
  <div class="att-loading-overlay" id="loadingOverlay">
    <div class="att-spinner"></div>
    <span class="att-loading-text">Saving attendance...</span>
  </div>

  <!-- Toast Container -->
  <div class="att-toast-container" id="toastContainer"></div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Initialize Flatpickr
      if (typeof flatpickr !== 'undefined') {
        flatpickr('.flatpickr-date', {
          dateFormat: 'Y-m-d',
          maxDate: 'today'
        });
      }

      // Auto-submit on filter change
      const classSelect = document.getElementById('class_id');
      const sessionSelect = document.getElementById('session');

      if (classSelect) {
        classSelect.addEventListener('change', () => document.getElementById('filterForm').submit());
      }
      if (sessionSelect) {
        sessionSelect.addEventListener('change', () => document.getElementById('filterForm').submit());
      }

      // Status button click handlers
      const statusButtons = document.querySelectorAll('.att-status-btn');
      statusButtons.forEach(btn => {
        btn.addEventListener('click', function() {
          const studentId = this.dataset.studentId;
          const status = this.dataset.status;
          const row = this.closest('tr');

          // Remove active from all buttons in this group
          const group = this.closest('.att-status-group');
          group.querySelectorAll('.att-status-btn').forEach(b => b.classList.remove('active'));

          // Add active to clicked button
          this.classList.add('active');

          // Update row background
          row.className = row.className.replace(/marked-\w+/g, '').trim();
          row.classList.add('marked-' + status);

          // Handle absence reason field
          const reasonInput = document.querySelector(`.att-reason-input[data-student-id="${studentId}"]`);
          if (status === 'absent') {
            reasonInput.classList.add('required');
            reasonInput.placeholder = 'Required for absent';
          } else {
            reasonInput.classList.remove('required');
            reasonInput.placeholder = 'If absent, state reason';
          }

          // Update stats
          updateStats();
          updateProgress();
        });
      });

      // Mark All Present
      const markAllBtn = document.getElementById('markAllPresentBtn');
      if (markAllBtn) {
        markAllBtn.addEventListener('click', async function() {

          document.querySelectorAll('.att-status-group').forEach(group => {
            const presentBtn = group.querySelector('.att-status-btn.present');
            if (presentBtn && !presentBtn.classList.contains('active')) {
              presentBtn.click();
            }
          });

        });
      }

      // Clear All
      const clearAllBtn = document.getElementById('clearAllBtn');
      if (clearAllBtn) {
        clearAllBtn.addEventListener('click', async function() {

          document.querySelectorAll('.att-status-btn.active').forEach(btn => {
            btn.classList.remove('active');
          });

          document.querySelectorAll('#attendanceTable tbody tr').forEach(row => {
            row.className = row.className.replace(/marked-\w+/g, '').trim();
          });

          document.querySelectorAll('.att-reason-input').forEach(input => {
            input.classList.remove('required');
            input.placeholder = 'If absent, state reason';
          });

          updateStats();
          updateProgress();
        });
      }

      // Save Attendance
      const saveBtn = document.getElementById('saveAttendanceBtn');
      if (saveBtn) {
        saveBtn.addEventListener('click', function() {
          // Check if class is selected
          const classId = {{ $selectedClassId ?? 'null' }};
          if (!classId) {
            return;
          }

          const attendanceData = [];
          let hasErrors = false;

          document.querySelectorAll('#attendanceTable tbody tr').forEach(row => {
            const studentId = row.dataset.studentId;
            const activeBtn = row.querySelector('.att-status-btn.active');
            const status = activeBtn ? activeBtn.dataset.status : null;
            const remarks = row.querySelector('.att-remarks-input').value;
            const absenceReason = row.querySelector('.att-reason-input').value;

            if (status) {
              if (status === 'absent' && !absenceReason) {
                hasErrors = true;
                row.querySelector('.att-reason-input').classList.add('required');
                row.querySelector('.att-reason-input').focus();
              } else {
                attendanceData.push({
                  student_id: studentId,
                  status: status,
                  remarks: remarks || null,
                  absence_reason: absenceReason || null
                });
              }
            }
          });

          if (hasErrors) {
            return;
          }

          if (attendanceData.length === 0) {
            return;
          }

          // Show loading
          document.getElementById('loadingOverlay').classList.add('active');

          // Prepare request data
          const requestData = {
            class_id: classId,
            date: '{{ $selectedDate }}',
            session: '{{ $selectedSession }}',
            attendance: attendanceData
          };

          console.log('Sending attendance data:', requestData);

          // Send AJAX request
          fetch('{{ route('attendance.store-bulk') }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': '{{ csrf_token() }}',
              'Accept': 'application/json'
            },
            body: JSON.stringify(requestData)
          })
            .then(response => {
              // Handle non-OK responses
              if (!response.ok) {
                return response.json().then(data => {
                  throw new Error(data.message || `Server error: ${response.status}`);
                });
              }
              return response.json();
            })
            .then(data => {
              document.getElementById('loadingOverlay').classList.remove('active');

              if (data.success) {
                setTimeout(() => window.location.reload(), 1500);
              } else {
              }
            })
            .catch(error => {
              document.getElementById('loadingOverlay').classList.remove('active');
              console.error('Error:', error);
            });
        });
      }

      // Update Stats Function
      function updateStats() {
        let present = 0, absent = 0, late = 0, unmarked = 0;
        const total = document.querySelectorAll('#attendanceTable tbody tr').length;

        document.querySelectorAll('#attendanceTable tbody tr').forEach(row => {
          const activeBtn = row.querySelector('.att-status-btn.active');
          if (!activeBtn) {
            unmarked++;
          } else {
            switch (activeBtn.dataset.status) {
              case 'present':
                present++;
                break;
              case 'absent':
                absent++;
                break;
              case 'late':
                late++;
                break;
            }
          }
        });

        const rate = total > 0 ? ((present / total) * 100).toFixed(1) : 0;

        document.getElementById('presentCount').textContent = present;
        document.getElementById('absentCount').textContent = absent;
        document.getElementById('lateCount').textContent = late;
        document.getElementById('unmarkedCount').textContent = unmarked;
        document.getElementById('attendanceRate').textContent = rate + '%';
      }

      // Update Progress Bar
      function updateProgress() {
        const total = document.querySelectorAll('#attendanceTable tbody tr').length;
        const marked = document.querySelectorAll('.att-status-btn.active').length;
        const percent = total > 0 ? Math.round((marked / total) * 100) : 0;

        document.getElementById('progressFill').style.width = percent + '%';
        document.getElementById('markedCount').textContent = marked;
        document.getElementById('progressPercent').textContent = percent + '% complete';
      }

      // Toast Notification

      // Keyboard shortcuts
      let currentRowIndex = -1;
      document.addEventListener('keydown', function(e) {
        // Only when not in input
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT') {
          // Allow Ctrl+S in inputs
          if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            document.getElementById('saveAttendanceBtn')?.click();
          }
          return;
        }

        const rows = document.querySelectorAll('#attendanceTable tbody tr');
        if (rows.length === 0) return;

        switch (e.key.toLowerCase()) {
          case 'arrowdown':
            e.preventDefault();
            currentRowIndex = Math.min(currentRowIndex + 1, rows.length - 1);
            rows[currentRowIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
            rows[currentRowIndex].style.outline = '2px solid var(--att-primary)';
            if (currentRowIndex > 0) rows[currentRowIndex - 1].style.outline = '';
            break;

          case 'arrowup':
            e.preventDefault();
            currentRowIndex = Math.max(currentRowIndex - 1, 0);
            rows[currentRowIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
            rows[currentRowIndex].style.outline = '2px solid var(--att-primary)';
            if (currentRowIndex < rows.length - 1) rows[currentRowIndex + 1].style.outline = '';
            break;

          case 'p':
            if (currentRowIndex >= 0) {
              rows[currentRowIndex].querySelector('.att-status-btn.present')?.click();
            }
            break;

          case 'a':
            if (currentRowIndex >= 0) {
              rows[currentRowIndex].querySelector('.att-status-btn.absent')?.click();
            }
            break;

          case 'l':
            if (currentRowIndex >= 0) {
              rows[currentRowIndex].querySelector('.att-status-btn.late')?.click();
            }
            break;

          case 's':
            if (e.ctrlKey) {
              e.preventDefault();
              document.getElementById('saveAttendanceBtn')?.click();
            }
            break;
        }
      });

      // Initial stats and progress update
      updateStats();
      updateProgress();
    });
  </script>
@endsection
