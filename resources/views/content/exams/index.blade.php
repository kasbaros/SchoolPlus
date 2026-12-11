@extends('layouts/contentNavbarLayout')

@section('title', 'Exams - Academics')

@section('vendor-style')
  <style>
    :root {
      --ex-primary: var(--brand-500);
      --ex-primary-soft: rgba(var(--brand-500-rgb), 0.1);
      --ex-primary-hover: var(--brand);
      --ex-success: #10b981;
      --ex-success-soft: rgba(16, 185, 129, 0.1);
      --ex-danger: #ef4444;
      --ex-danger-soft: rgba(239, 68, 68, 0.1);
      --ex-warning: #f59e0b;
      --ex-warning-soft: rgba(245, 158, 11, 0.1);
      --ex-info: #3b82f6;
      --ex-info-soft: rgba(59, 130, 246, 0.1);
      --ex-purple: #8b5cf6;
      --ex-purple-soft: rgba(139, 92, 246, 0.1);

      --ex-text-primary: #1e293b;
      --ex-text-secondary: #64748b;
      --ex-text-muted: #94a3b8;
      --ex-surface: #ffffff;
      --ex-surface-secondary: #f8fafc;
      --ex-border: #e2e8f0;
      --ex-radius-sm: 8px;
      --ex-radius-md: 12px;
      --ex-radius-lg: 16px;
      --ex-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.08);
      --ex-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.1);
      --ex-transition: 0.2s ease;
    }

    .ex-page-header {
      background: linear-gradient(135deg, var(--ex-primary) 0%, #8b5cf6 100%);
      border-radius: var(--ex-radius-lg);
      padding: 32px;
      margin-bottom: 24px;
      color: white;
      position: relative;
      overflow: hidden;
    }

    .ex-page-header::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 300px;
      height: 300px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
    }

    .ex-header-content {
      position: relative;
      z-index: 1;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
    }

    .ex-header-title {
      font-size: 28px;
      font-weight: 700;
      margin: 0 0 8px 0;
    }

    .ex-header-subtitle {
      font-size: 15px;
      opacity: 0.9;
      margin: 0;
    }

    .ex-header-actions {
      display: flex;
      gap: 12px;
    }

    .ex-school-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(255, 255, 255, 0.2);
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 13px;
      margin-top: 12px;
    }

    .ex-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 20px;
      border-radius: var(--ex-radius-sm);
      font-size: 14px;
      font-weight: 500;
      cursor: pointer;
      transition: all var(--ex-transition);
      border: none;
      text-decoration: none;
    }

    .ex-btn-white {
      background: white;
      color: var(--ex-primary);
    }

    .ex-btn-white:hover {
      background: #f8fafc;
      transform: translateY(-1px);
    }

    .ex-btn-primary {
      background: var(--ex-primary);
      color: white;
    }

    .ex-btn-primary:hover {
      background: var(--ex-primary-hover);
    }

    .ex-btn-success {
      background: var(--ex-success);
      color: white;
    }

    .ex-btn-danger {
      background: var(--ex-danger);
      color: white;
    }

    .ex-btn-sm {
      padding: 6px 12px;
      font-size: 13px;
    }

    .ex-btn-outline {
      background: transparent;
      border: 1px solid var(--ex-border);
      color: var(--ex-text-secondary);
    }

    .ex-btn-outline:hover {
      background: var(--ex-surface-secondary);
    }

    /* Info Card - How It Works */
    .ex-info-card {
      background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%);
      border: 1px solid #bfdbfe;
      border-radius: var(--ex-radius-md);
      padding: 20px 24px;
      margin-bottom: 24px;
    }

    .ex-info-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }

    .ex-info-card-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 16px;
      font-weight: 600;
      color: var(--ex-text-primary);
    }

    .ex-info-card-title i {
      font-size: 24px;
      color: var(--ex-info);
    }

    .ex-info-toggle {
      background: none;
      border: none;
      color: var(--ex-info);
      cursor: pointer;
      font-size: 13px;
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .ex-info-content {
      display: block;
    }

    .ex-info-content.collapsed {
      display: none;
    }

    .ex-info-text {
      color: var(--ex-text-secondary);
      font-size: 14px;
      margin-bottom: 16px;
      line-height: 1.6;
    }

    /* Journey Steps */
    .ex-journey {
      display: flex;
      gap: 0;
      overflow-x: auto;
      padding: 4px 0;
    }

    .ex-journey-step {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 10px 16px;
      background: white;
      border-radius: var(--ex-radius-sm);
      font-size: 13px;
      color: var(--ex-text-secondary);
      white-space: nowrap;
      position: relative;
    }

    .ex-journey-step:not(:last-child)::after {
      content: '→';
      position: absolute;
      right: -12px;
      color: var(--ex-text-muted);
      font-size: 16px;
    }

    .ex-journey-step i {
      font-size: 18px;
    }

    .ex-journey-step.active {
      background: var(--ex-primary);
      color: white;
    }

    .ex-journey-step:not(:last-child) {
      margin-right: 20px;
    }

    .ex-journey-num {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      background: var(--ex-surface-secondary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 11px;
      font-weight: 600;
    }

    .ex-journey-step.active .ex-journey-num {
      background: rgba(255, 255, 255, 0.3);
    }

    .ex-stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }

    .ex-stat-card {
      background: var(--ex-surface);
      border-radius: var(--ex-radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      box-shadow: var(--ex-shadow-sm);
      border: 1px solid var(--ex-border);
    }

    .ex-stat-icon {
      width: 48px;
      height: 48px;
      border-radius: var(--ex-radius-sm);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
    }

    .ex-stat-icon.total {
      background: var(--ex-primary-soft);
      color: var(--ex-primary);
    }

    .ex-stat-icon.upcoming {
      background: var(--ex-info-soft);
      color: var(--ex-info);
    }

    .ex-stat-icon.ongoing {
      background: var(--ex-warning-soft);
      color: var(--ex-warning);
    }

    .ex-stat-icon.completed {
      background: var(--ex-success-soft);
      color: var(--ex-success);
    }

    .ex-stat-info h4 {
      font-size: 24px;
      font-weight: 700;
      margin: 0;
      color: var(--ex-text-primary);
    }

    .ex-stat-info p {
      font-size: 13px;
      color: var(--ex-text-secondary);
      margin: 4px 0 0;
    }

    .ex-filters-card {
      background: var(--ex-surface);
      border-radius: var(--ex-radius-md);
      padding: 20px;
      margin-bottom: 24px;
      box-shadow: var(--ex-shadow-sm);
      border: 1px solid var(--ex-border);
    }

    .ex-filters-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 16px;
    }

    .ex-form-group label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: var(--ex-text-secondary);
      margin-bottom: 6px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .ex-form-control {
      width: 100%;
      padding: 10px 14px;
      border: 1px solid var(--ex-border);
      border-radius: var(--ex-radius-sm);
      font-size: 14px;
      transition: all var(--ex-transition);
    }

    .ex-form-control:focus {
      border-color: var(--ex-primary);
      outline: none;
      box-shadow: 0 0 0 3px var(--ex-primary-soft);
    }

    .ex-exam-card {
      background: var(--ex-surface);
      border-radius: var(--ex-radius-md);
      border: 1px solid var(--ex-border);
      margin-bottom: 16px;
      overflow: hidden;
      transition: all var(--ex-transition);
    }

    .ex-exam-card:hover {
      box-shadow: var(--ex-shadow-md);
    }

    .ex-exam-header {
      padding: 20px;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 1px solid var(--ex-border);
    }

    .ex-exam-main {
      display: flex;
      gap: 16px;
      flex: 1;
    }

    .ex-exam-icon {
      width: 48px;
      height: 48px;
      border-radius: var(--ex-radius-sm);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      background: var(--ex-primary-soft);
      color: var(--ex-primary);
      flex-shrink: 0;
    }

    .ex-exam-info h4 {
      margin: 0 0 4px;
      font-size: 16px;
      font-weight: 600;
      color: var(--ex-text-primary);
    }

    .ex-exam-info p {
      margin: 0;
      font-size: 13px;
      color: var(--ex-text-muted);
    }

    .ex-exam-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      margin-top: 10px;
    }

    .ex-exam-meta-item {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      color: var(--ex-text-secondary);
    }

    .ex-exam-meta-item i {
      font-size: 16px;
    }

    .ex-exam-badges {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .ex-badge {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }

    .ex-badge-status {
      color: white;
    }

    .ex-badge-type {
      background: var(--ex-surface-secondary);
      color: var(--ex-text-secondary);
      border: 1px solid var(--ex-border);
    }

    .ex-badge-level {
      background: var(--ex-purple-soft);
      color: var(--ex-purple);
    }

    .ex-exam-body {
      padding: 16px 20px;
      background: var(--ex-surface-secondary);
    }

    .ex-exam-details {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 16px;
    }

    .ex-detail-item {
      display: flex;
      flex-direction: column;
    }

    .ex-detail-label {
      font-size: 11px;
      color: var(--ex-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 4px;
    }

    .ex-detail-value {
      font-size: 14px;
      font-weight: 500;
      color: var(--ex-text-primary);
    }

    .ex-exam-footer {
      padding: 12px 20px;
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      border-top: 1px solid var(--ex-border);
    }

    .ex-action-btn {
      padding: 6px 12px;
      border-radius: var(--ex-radius-sm);
      font-size: 12px;
      border: 1px solid var(--ex-border);
      background: var(--ex-surface);
      color: var(--ex-text-secondary);
      cursor: pointer;
      transition: all var(--ex-transition);
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .ex-action-btn:hover {
      background: var(--ex-primary-soft);
      color: var(--ex-primary);
      border-color: var(--ex-primary);
    }

    .ex-action-btn.delete:hover {
      background: var(--ex-danger-soft);
      color: var(--ex-danger);
      border-color: var(--ex-danger);
    }

    .ex-action-btn.success:hover {
      background: var(--ex-success-soft);
      color: var(--ex-success);
      border-color: var(--ex-success);
    }

    .ex-empty-state {
      text-align: center;
      padding: 60px 20px;
      background: var(--ex-surface);
      border-radius: var(--ex-radius-md);
      border: 2px dashed var(--ex-border);
    }

    .ex-empty-state i {
      font-size: 64px;
      color: var(--ex-text-muted);
      margin-bottom: 16px;
    }

    .ex-empty-state h3 {
      font-size: 20px;
      color: var(--ex-text-primary);
      margin: 0 0 8px;
    }

    .ex-empty-state p {
      color: var(--ex-text-secondary);
      margin: 0 0 24px;
      max-width: 400px;
      margin-left: auto;
      margin-right: auto;
    }

    .ex-modal .modal-content {
      border-radius: var(--ex-radius-lg);
      border: none;
    }

    .ex-modal .modal-header {
      background: linear-gradient(135deg, var(--ex-primary) 0%, #8b5cf6 100%);
      color: white;
      border-radius: var(--ex-radius-lg) var(--ex-radius-lg) 0 0;
      padding: 20px 24px;
    }

    .ex-modal .modal-title {
      font-weight: 600;
      font-size: 18px;
    }

    .ex-modal .btn-close {
      filter: brightness(0) invert(1);
    }

    .ex-modal .modal-body {
      padding: 24px;
      max-height: 70vh;
      overflow-y: auto;
    }

    .ex-form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }

    .ex-form-group {
      margin-bottom: 16px;
    }

    .ex-form-group .required {
      color: var(--ex-danger);
    }

    /* Modal Info Box */
    .ex-modal-info {
      background: linear-gradient(135deg, #eff6ff 0%, #faf5ff 100%);
      border: 1px solid var(--brand-200);
      border-radius: var(--ex-radius-sm);
      padding: 16px;
      margin-bottom: 20px;
    }

    .ex-modal-info-title {
      display: flex;
      align-items: center;
      gap: 8px;
      font-weight: 600;
      font-size: 14px;
      color: var(--ex-primary);
      margin-bottom: 8px;
    }

    .ex-modal-info-text {
      font-size: 13px;
      color: var(--ex-text-secondary);
      line-height: 1.5;
      margin: 0;
    }

    /* Field Help Text */
    .ex-field-help {
      font-size: 12px;
      color: var(--ex-text-muted);
      margin-top: 4px;
      font-style: italic;
    }

    .ex-checkbox-group {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 8px;
    }

    .ex-checkbox-item {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 8px 12px;
      background: var(--ex-surface-secondary);
      border: 1px solid var(--ex-border);
      border-radius: var(--ex-radius-sm);
      cursor: pointer;
      transition: all var(--ex-transition);
    }

    .ex-checkbox-item.is-off {
      opacity: .45;
      cursor: not-allowed;
    }

    .ex-checkbox-item:has(input:checked) {
      background: var(--ex-primary-soft);
      border-color: var(--ex-primary);
    }

    .ex-checkbox-item input {
      display: none;
    }

    .ex-checkbox-item span {
      font-size: 13px;
    }

    .ex-toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      padding: 16px 24px;
      border-radius: var(--ex-radius-md);
      color: white;
      font-size: 14px;
      font-weight: 500;
      z-index: 9999;
      animation: slideIn 0.3s ease;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .ex-toast.success {
      background: var(--ex-success);
    }

    .ex-toast.error {
      background: var(--ex-danger);
    }

    @keyframes slideIn {
      from {
        transform: translateX(100%);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    /* Form Sections */
    .ex-form-section {
      background: var(--ex-surface-secondary);
      border: 1px solid var(--ex-border);
      border-radius: var(--ex-radius-md);
      padding: 20px;
      margin-bottom: 20px;
    }

    .ex-form-section-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 15px;
      font-weight: 600;
      color: var(--ex-text-primary);
      margin-bottom: 16px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--ex-border);
    }

    .ex-step-number {
      width: 24px;
      height: 24px;
      border-radius: 50%;
      background: var(--ex-primary);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: 700;
    }

    /* Current Term Display */
    .ex-current-term-display {
      margin-top: 6px;
    }

    .ex-term-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 16px;
      background: var(--ex-success-soft);
      border: 1px solid var(--ex-success);
      border-radius: var(--ex-radius-sm);
      color: var(--ex-success);
      font-weight: 500;
      font-size: 14px;
    }

    .ex-term-badge i {
      font-size: 18px;
    }

    .ex-term-badge.ex-term-none {
      background: var(--ex-warning-soft);
      border-color: var(--ex-warning);
      color: #b45309;
    }

    /* Filter Indicator */
    .ex-filter-indicator {
      font-size: 12px;
      font-weight: 400;
      color: var(--ex-text-muted);
      margin-left: 8px;
    }

    .ex-filter-indicator.active {
      color: var(--ex-success);
    }

    /* Empty Selection */
    .ex-empty-selection {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 16px;
      background: var(--ex-surface);
      border: 1px dashed var(--ex-border);
      border-radius: var(--ex-radius-sm);
      color: var(--ex-text-muted);
      font-size: 13px;
      width: 100%;
    }

    .ex-empty-selection i {
      font-size: 18px;
    }

    /* Select All Button */
    .ex-select-actions {
      display: flex;
      gap: 8px;
      margin-bottom: 8px;
    }

    .ex-select-btn {
      padding: 4px 10px;
      font-size: 11px;
      border-radius: 4px;
      border: 1px solid var(--ex-border);
      background: var(--ex-surface);
      color: var(--ex-text-secondary);
      cursor: pointer;
      transition: all var(--ex-transition);
    }

    .ex-select-btn:hover {
      background: var(--ex-primary-soft);
      border-color: var(--ex-primary);
      color: var(--ex-primary);
    }

    @media (max-width: 768px) {
      .ex-header-content {
        flex-direction: column;
        gap: 16px;
      }

      .ex-form-row {
        grid-template-columns: 1fr;
      }

      .ex-exam-header {
        flex-direction: column;
        gap: 12px;
      }

      .ex-journey {
        flex-wrap: wrap;
      }

      .ex-journey-step:not(:last-child)::after {
        display: none;
      }
    }

    /* Kit bridge: inside the SP kit the --ex-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --ex-border: var(--tk-border);
      --ex-danger: var(--tk-bad);
      --ex-danger-soft: var(--tk-bad-soft);
      --ex-primary: var(--tk-primary);
      --ex-primary-hover: var(--tk-primary-strong);
      --ex-primary-soft: var(--tk-primary-soft);
      --ex-radius-md: var(--tk-radius);
      --ex-success: var(--tk-ok);
      --ex-success-soft: var(--tk-ok-soft);
      --ex-surface: var(--tk-surface);
      --ex-surface-secondary: var(--tk-surface-2);
      --ex-text-muted: var(--tk-ink-3);
      --ex-text-primary: var(--tk-ink);
      --ex-text-secondary: var(--tk-ink-2);
      --ex-warning: var(--tk-warn);
      --ex-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --ex-info: #93c5fd;
      --ex-info-soft: rgba(59, 130, 246, .14);
      --ex-purple: #c4b5fd;
      --ex-purple-soft: rgba(139, 92, 246, .14);
      --ex-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --ex-shadow-sm: none;
    }
    .sp-page.ex-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .ex-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<style>
  .exl-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; margin-bottom: 1rem; }
  .exl-bar label { display: block; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); margin-bottom: .25rem; }
  .exl-bar .sp-ctl { min-width: 190px; }
  .exl-bar .clear { font-size: .8125rem; font-weight: 600; color: var(--tk-primary); text-decoration: none; padding-bottom: .55rem; }
  @media (max-width: 767.98px) { .exl-bar form > div, .exl-bar .sp-ctl { width: 100%; } }

  .exl-table { width: 100%; font-size: .875rem; margin: 0; }
  .exl-table th, .exl-table td { padding: .75rem .9rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; }
  .exl-table thead th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); background: var(--tk-surface-2); white-space: nowrap; }
  .exl-table tbody tr:last-child td { border-bottom: 0; }
  .exl-table tbody tr:hover td { background: var(--tk-surface-2); }
  .exl-name { min-width: 200px; }
  .exl-name strong { display: block; font-weight: 700; color: var(--tk-ink); }
  .exl-name span { font-size: .75rem; color: var(--tk-ink-3); }
  .exl-muted { color: var(--tk-ink-3); font-size: .8125rem; }
  .exl-classes { display: flex; flex-wrap: wrap; gap: .25rem; max-width: 220px; }
  .exl-classes span { font-size: .6875rem; font-weight: 700; padding: .1rem .4rem; border-radius: 5px; background: var(--tk-surface-2); color: var(--tk-ink-2); }
  .exl-prog { min-width: 130px; }
  .exl-prog .bar { height: 6px; border-radius: 999px; background: var(--tk-surface-2); overflow: hidden; margin-bottom: .3rem; }
  .exl-prog .bar span { display: block; height: 100%; border-radius: 999px; background: var(--tk-warn); }
  .exl-prog .bar span.full { background: var(--tk-ok); }
  .exl-prog small { font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .exl-acts { white-space: nowrap; text-align: right; }
  .exl-acts .sp-button { vertical-align: middle; }
  .exl-icon { width: 32px; height: 32px; display: inline-grid; place-items: center; border-radius: 8px; border: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink-2); vertical-align: middle; transition: transform 140ms cubic-bezier(.23, 1, .32, 1); }
  .exl-icon:hover { color: var(--tk-ink); border-color: var(--tk-primary); }
  .exl-icon:active { transform: scale(.96); }
  .exl-wrap { overflow-x: auto; }
  /* One collapsible block per term */
  .exl-term { border: 1px solid var(--tk-border); border-radius: var(--tk-radius, 12px); background: var(--tk-surface); }
  .exl-term + .exl-term { margin-top: .75rem; }
  .exl-term > summary { list-style: none; cursor: pointer; display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .75rem; padding: .85rem 1.1rem; border-radius: inherit; }
  .exl-term > summary::-webkit-details-marker { display: none; }
  .exl-term > summary:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .exl-term > summary .chev { transition: transform 180ms cubic-bezier(.23, 1, .32, 1); color: var(--tk-ink-3); font-size: 1.2rem; }
  .exl-term[open] > summary .chev { transform: rotate(90deg); }
  .exl-term > summary h2 { margin: 0; font-size: 1rem; font-weight: 700; color: var(--tk-ink); }
  .exl-term > summary .meta { color: var(--tk-ink-3); font-size: .8125rem; }
  .exl-term > summary .sum-bar { margin-left: auto; display: flex; align-items: center; gap: .5rem; font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .exl-term > summary .sum-bar span.b { width: 90px; height: 6px; border-radius: 999px; background: var(--tk-surface-2); overflow: hidden; }
  .exl-term > summary .sum-bar span.b i { display: block; height: 100%; background: var(--tk-ok); }
  .exl-term[open] > summary { border-bottom: 1px solid var(--tk-border); border-radius: var(--tk-radius, 12px) var(--tk-radius, 12px) 0 0; }
  .exl-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; font-size: .8125rem; color: var(--tk-ink-3); }
  .exl-pager nav { display: flex; gap: .4rem; flex-wrap: wrap; }
  .exl-pager a, .exl-pager span.cur { min-width: 34px; height: 34px; padding: 0 .65rem; display: inline-grid; place-items: center; border-radius: 8px; border: 1px solid var(--tk-border);
    background: var(--tk-surface); color: var(--tk-ink-2); text-decoration: none; font-weight: 600; }
  .exl-pager a:hover { border-color: var(--tk-primary); color: var(--tk-ink); }
  .exl-pager span.cur { background: var(--tk-primary); border-color: var(--tk-primary); color: #fff; }
  .exl-pager .off { opacity: .45; pointer-events: none; }
  .exl-lock { display: inline-flex; align-items: center; gap: .25rem; margin-top: .25rem; font-size: .75rem; color: var(--tk-ink-3); }
  @media (max-width: 767.98px) { .exl-term > summary .sum-bar { margin-left: 0; flex-basis: 100%; } }
  /* Sections */
  .exl-sections { margin-bottom: .85rem; flex-wrap: wrap; }
  .exl-sections a[aria-current="page"] { background: var(--tk-primary); color: #fff; }
  .exl-table tr.exl-sec th { background: var(--tk-surface-2); color: var(--tk-ink); font-size: .75rem; font-weight: 700; letter-spacing: .02em;
    text-transform: none; padding: .45rem .9rem; border-top: 1px solid var(--tk-border); }
  .exl-table tr.exl-sec th span { font-weight: 500; color: var(--tk-ink-3); margin-left: .4rem; }
  .sp-seg button { display: inline-flex; align-items: center; height: 32px; padding: 0 .8rem; border: 0; border-radius: 7px; background: transparent;
    font-weight: 600; font-size: .8125rem; color: var(--tk-ink-2); transition: background-color 160ms ease, color 160ms ease; }
  .sp-seg button:hover { color: var(--tk-ink); }
  .sp-seg button[aria-pressed="true"] { background: var(--tk-primary); color: #fff; }
  /* Set up a term + weights dialogs */
  .su-sec { border: 1px solid var(--tk-border); border-radius: 10px; padding: .75rem .9rem; margin-top: .75rem; }
  .su-sec h3 { margin: 0 0 .15rem; font-size: .9375rem; font-weight: 700; color: var(--tk-ink); }
  .su-sec .why { margin: 0 0 .5rem; font-size: .8125rem; color: var(--tk-ink-3); }
  .su-sec .have { font-size: .8125rem; color: var(--tk-ink-2); margin-bottom: .35rem; }
  .su-sec .sp-check { display: flex; gap: .5rem; align-items: center; font-size: .875rem; margin: .2rem 0; }
  .su-sec .sp-check small { color: var(--tk-ink-3); }
  .wt-row { display: grid; grid-template-columns: 1fr 110px; align-items: center; gap: .75rem; margin: .35rem 0; font-size: .875rem; }
  .wt-row .input-group-text { font-size: .8125rem; }
  .wt-sum { font-size: .8125rem; margin-top: .4rem; font-variant-numeric: tabular-nums; }
  .wt-sum.bad { color: var(--tk-bad); font-weight: 600; }
  .exl-help { margin-top: 1rem; font-size: .8125rem; color: var(--tk-ink-2); }
  .exl-help summary { cursor: pointer; font-weight: 600; }
  .exl-help ol { margin: .5rem 0 0; padding-left: 1.2rem; }
  .exl-help li { margin-bottom: .25rem; }
</style>

@php
  $pill = ['draft' => 'off', 'scheduled' => 'hod', 'in_progress' => 'warn', 'marking' => 'warn', 'completed' => 'on', 'results_released' => 'on'];
  $filtered = $termId || $type || $status || $academicYear || $educationLevel;
  $groups = $exams->groupBy(fn($e) => $e->term_id ?: 0);
  $termName = fn($e) => $e->term ? trim($e->term->type . ' ' . $e->term->academic_year) : ($e->academic_year ?: 'No term');
@endphp

<div class="sp-page ex-hub">
  <x-sp.page-header eyebrow="Academics" title="Exams"
    lede="Each exam is one sitting, such as a mid-term or an activity of integration, with its classes, subjects and dates. Marks for it are entered on the Results board.">
    <x-slot:actions>
      <a href="{{ route('results.index') }}" class="sp-button sp-quiet"><i class="bx bx-grid-alt" aria-hidden="true"></i> Results board</a>
      @can('manage exams')
        @if ($examWeights)
          <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#weightsModal"><i class="bx bx-slider-alt" aria-hidden="true"></i> Term mark weights</button>
        @endif
        @if ($sections)
          <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#setupModal"><i class="bx bx-layer-plus" aria-hidden="true"></i> Set up a term</button>
        @endif
        <button type="button" class="sp-button sp-go" onclick="showAddModal()"><i class="bx bx-plus" aria-hidden="true"></i> New exam</button>
      @endcan
    </x-slot:actions>
  </x-sp.page-header>

  <div class="sp-note" id="pageSay" role="status" aria-live="polite" @if (!session('success') && !session('error')) hidden @endif
    style="margin-bottom: 1rem;">{{ session('success') ?? session('error') }}</div>

  <section class="sp-stats" aria-label="Summary">
    <x-sp.stat :value="$stats['total']" label="Exams set" />
    <x-sp.stat :value="$stats['upcoming']" label="Coming up" />
    <x-sp.stat :value="$stats['ongoing']" label="Being sat now" />
    <x-sp.stat :value="$stats['completed']" label="Finished or released" />
  </section>

  @if (count($sections) > 1)
    <nav class="sp-seg exl-sections" aria-label="Section">
      <a href="{{ route('exams.index', array_merge(request()->except(['education_level', 'page']), ['education_level' => ''])) }}" @if (!$educationLevel) aria-current="page" @endif>All sections</a>
      @foreach ($sections as $sec)
        <a href="{{ route('exams.index', array_merge(request()->except(['education_level', 'page']), ['education_level' => $sec])) }}" @if ($educationLevel === $sec) aria-current="page" @endif>{{ \Illuminate\Support\Str::before($educationLevelLabels[$sec] ?? $sec, ' (') }}</a>
      @endforeach
    </nav>
  @endif

  <div class="exl-bar">
    <form method="GET" action="{{ route('exams.index') }}" class="d-flex flex-wrap gap-2 align-items-end">
      <div>
        <label for="exlTerm">Term</label>
        <select id="exlTerm" name="term_id" class="sp-ctl form-select" onchange="this.form.submit()">
          <option value="">All terms</option>
          @foreach ($terms as $t)
            <option value="{{ $t->id }}" @selected($termId == $t->id)>{{ trim($t->type . ' ' . $t->academic_year) }}{{ $t->is_current ? ' (current)' : '' }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label for="exlType">Kind of exam</label>
        <select id="exlType" name="type" class="sp-ctl form-select" onchange="this.form.submit()">
          <option value="">All kinds</option>
          @foreach ($examTypes as $key => $label)
            <option value="{{ $key }}" @selected($type == $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label for="exlStatus">Status</label>
        <select id="exlStatus" name="status" class="sp-ctl form-select" onchange="this.form.submit()">
          <option value="">Any status</option>
          @foreach ($examStatuses as $key => $label)
            <option value="{{ $key }}" @selected($status == $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      @if ($filtered)
        <a class="clear" href="{{ route('exams.index') }}">Clear filters</a>
      @endif
    </form>
  </div>

  @if ($exams->isEmpty())
    @if ($filtered)
      <x-sp.empty icon="bx-filter-alt" title="No exams match these filters" text="Try another term, kind or status.">
        <a href="{{ route('exams.index') }}" class="sp-button sp-quiet">Clear filters</a>
      </x-sp.empty>
    @else
      <x-sp.empty icon="bx-calendar-plus" title="Set your first exam" text="An exam groups the classes, subjects and dates of one sitting. Once it exists, teachers can enter its marks.">
        @can('manage exams')
          <button type="button" class="sp-button sp-go" onclick="showAddModal()"><i class="bx bx-plus" aria-hidden="true"></i> New exam</button>
        @endcan
      </x-sp.empty>
    @endif
  @else
    @php
      $groups = $groups->sortBy(fn($list, $key) => array_search($key, $termPages->getCollection()->all(), true));
      $anyCurrent = $groups->contains(fn($list) => $list->first()->term?->is_current);
    @endphp
    @foreach ($groups as $termKey => $list)
      @php
        $first = $list->first();
        $entered = $list->sum(fn($e) => $progress[$e->id]['entered'] ?? 0);
        $expected = $list->sum(fn($e) => $progress[$e->id]['expected'] ?? 0);
        $tpc = $expected ? (int) floor($entered / $expected * 100) : 0;
        $closed = $list->every(fn($e) => in_array($windows[$e->id]['code'] ?? '', ['closed', 'released'], true));
        $open = $first->term?->is_current || $termId || (!$anyCurrent && $loop->first);
      @endphp
      <details class="exl-term" id="exlTerm{{ $termKey }}" @if ($open) open @endif>
        <summary>
          <i class="bx bx-chevron-right chev" aria-hidden="true"></i>
          <h2>{{ $termName($first) }}</h2>
          @if ($first->term?->is_current)<span class="sp-pill on">Current term</span>@endif
          @if ($closed)<span class="sp-pill off"><i class="bx bx-lock-alt" aria-hidden="true"></i> Closed for marks</span>@endif
          <span class="meta">{{ $list->count() }} {{ \Illuminate\Support\Str::plural('exam', $list->count()) }}</span>
          @if ($expected)
            <span class="sum-bar"><span class="b" aria-hidden="true"><i style="width: {{ $tpc }}%"></i></span>{{ $tpc }}% of marks in</span>
          @endif
        </summary>
        <div class="exl-wrap">
          <table class="exl-table">
            <thead>
              <tr>
                <th scope="col">Exam</th>
                <th scope="col">Classes</th>
                <th scope="col">Dates</th>
                <th scope="col">Marks entered</th>
                <th scope="col">Status</th>
                <th scope="col"><span class="visually-hidden">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @php
                $secOrder = ['nursery', 'primary', 'o_level', 'a_level', 'all'];
                $bySection = $list->groupBy(fn($e) => $e->education_level ?: 'all')->sortBy(fn($l, $k) => array_search($k, $secOrder));
                $showSec = count($sections) > 1 && !$educationLevel;
              @endphp
              @foreach ($bySection as $secKey => $secList)
              @if ($showSec)
                @php
                  $se = $secList->sum(fn($e) => $progress[$e->id]['entered'] ?? 0);
                  $sx = $secList->sum(fn($e) => $progress[$e->id]['expected'] ?? 0);
                @endphp
                <tr class="exl-sec"><th colspan="6" scope="colgroup">{{ $educationLevelLabels[$secKey] ?? \App\Models\Subject::EDUCATION_LEVELS[$secKey] ?? $secKey }}<span>{{ $secList->count() }} {{ \Illuminate\Support\Str::plural('exam', $secList->count()) }}@if ($sx) · {{ (int) floor($se / $sx * 100) }}% of marks in @endif</span></th></tr>
              @endif
              @foreach ($secList as $exam)
                @php
                  $p = $progress[$exam->id] ?? ['entered' => 0, 'expected' => 0];
                  $pc = $p['expected'] ? (int) floor($p['entered'] / $p['expected'] * 100) : 0;
                @endphp
                <tr data-id="{{ $exam->id }}">
                  <td class="exl-name">
                    <strong>{{ $exam->name }}</strong>
                    @php
                      $share = $exam->education_level === 'o_level' ? \App\Services\exams\AssessmentRules::oLevelShare($exam->type) : null;
                      $isAct = \App\Services\exams\AssessmentRules::isActivity($exam->education_level, $exam->type);
                    @endphp
                    <span>{{ $exam->type_label }} · {{ $isAct ? 'scored 0.9–3' : 'out of ' . rtrim(rtrim(number_format((float) $exam->max_score, 1), '0'), '.') }}{{ $share ? ' · counts ' . rtrim(rtrim(number_format($share, 1), '0'), '.') . '%' : '' }}</span>
                  </td>
                  <td>
                    @if ($exam->classes->isEmpty())
                      <span class="exl-muted">None yet</span>
                    @else
                      <div class="exl-classes">
                        @foreach ($exam->classes->sortBy('level') as $c)<span>{{ $c->display_name }}</span>@endforeach
                      </div>
                      <span class="exl-muted">{{ $exam->subjects->count() }} {{ \Illuminate\Support\Str::plural('subject', $exam->subjects->count()) }}</span>
                    @endif
                  </td>
                  <td class="exl-muted" style="white-space: nowrap;">{{ $exam->date_range ?: '—' }}</td>
                  <td class="exl-prog">
                    @if ($p['expected'])
                      <div class="bar" aria-hidden="true"><span class="{{ $pc >= 100 ? 'full' : '' }}" style="width: {{ $pc }}%"></span></div>
                      <small>{{ $pc === 0 && $p['entered'] > 0 ? 'Under 1%' : $pc . '%' }} · {{ number_format($p['entered']) }} of {{ number_format($p['expected']) }}</small>
                    @else
                      <small>—</small>
                    @endif
                  </td>
                  <td>
                    <span class="sp-pill {{ $pill[$exam->status] ?? 'off' }}">{{ $exam->status_label }}</span>
                    @if ($exam->is_published && $exam->status !== 'results_released')
                      <div class="exl-muted" style="margin-top: .2rem;">Results published</div>
                    @endif
                    @php $w = $windows[$exam->id] ?? null; @endphp
                    @if ($w && $w['code'] === 'closed')
                      <div class="exl-lock"><i class="bx bx-lock-alt" aria-hidden="true"></i>Closed for marks</div>
                    @elseif ($w && $w['code'] === 'reopened')
                      <div class="exl-lock" title="{{ $exam->reopen_reason }}"><i class="bx bx-lock-open-alt" aria-hidden="true"></i>Reopened until {{ $w['reopened_until']->format('j M') }}</div>
                    @endif
                  </td>
                  <td class="exl-acts">
                    @if ($exam->classes->isNotEmpty())
                      <a class="sp-button sp-quiet sp-sm" href="{{ route('results.index', ['term' => $exam->term_id, 'exam' => $exam->id]) }}">Marks</a>
                    @endif
                    @can('manage exams')
                      @if (($windows[$exam->id]['code'] ?? '') !== 'closed')
                        <button type="button" class="exl-icon" onclick="showEditModal({{ $exam->id }})" aria-label="Edit {{ $exam->name }}" title="Edit"><i class="bx bx-edit" aria-hidden="true"></i></button>
                      @endif
                    @endcan
                    @canany(['manage exams', 'publish exam results'])
                      <div class="dropdown d-inline-block">
                        <button type="button" class="exl-icon" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More for {{ $exam->name }}"><i class="bx bx-dots-horizontal-rounded" aria-hidden="true"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                          @can('publish exam results')
                            @if ($exam->status === 'completed' && !$exam->is_published)
                              <li><button type="button" class="dropdown-item" onclick="publishResults({{ $exam->id }})"><i class="bx bx-show me-2" aria-hidden="true"></i>Publish results</button></li>
                            @endif
                            @if ($exam->is_published)
                              <li><button type="button" class="dropdown-item" onclick="unpublishResults({{ $exam->id }})"><i class="bx bx-hide me-2" aria-hidden="true"></i>Unpublish results</button></li>
                            @endif
                          @endcan
                          @can('manage exams')
                            @if (($w['code'] ?? '') === 'closed')
                              <li><button type="button" class="dropdown-item" onclick="reopenEntry({{ $exam->id }}, @js($exam->name))"><i class="bx bx-lock-open-alt me-2" aria-hidden="true"></i>Reopen marks for {{ \App\Services\exams\MarkEntryWindow::REOPEN_DAYS }} days</button></li>
                            @elseif (($w['code'] ?? '') === 'reopened')
                              <li><button type="button" class="dropdown-item" onclick="closeEntry({{ $exam->id }})"><i class="bx bx-lock-alt me-2" aria-hidden="true"></i>Close marks now</button></li>
                            @endif
                            @if (($w['code'] ?? '') !== 'closed')
                              <li><button type="button" class="dropdown-item" onclick="duplicateExam({{ $exam->id }})"><i class="bx bx-copy me-2" aria-hidden="true"></i>Make a copy</button></li>
                            @endif
                            @if ($exam->canBeDeleted())
                              <li><hr class="dropdown-divider"></li>
                              <li><button type="button" class="dropdown-item text-danger" onclick="confirmDelete({{ $exam->id }}, @js($exam->name))"><i class="bx bx-trash me-2" aria-hidden="true"></i>Delete</button></li>
                            @endif
                          @endcan
                        </ul>
                      </div>
                    @endcanany
                  </td>
                </tr>
              @endforeach
              @endforeach
            </tbody>
          </table>
        </div>
      </details>
    @endforeach

    @if ($termPages->lastPage() > 1)
      <div class="exl-pager">
        <span>Terms {{ $termPages->firstItem() }}–{{ $termPages->lastItem() }} of {{ $termPages->total() }}</span>
        <nav aria-label="Pages of terms">
          <a href="{{ $termPages->previousPageUrl() ?? '#' }}" class="{{ $termPages->onFirstPage() ? 'off' : '' }}" aria-label="Newer terms"><i class="bx bx-chevron-left" aria-hidden="true"></i></a>
          @foreach ($termPages->getUrlRange(1, $termPages->lastPage()) as $n => $url)
            @if ($n === $termPages->currentPage())
              <span class="cur" aria-current="page">{{ $n }}</span>
            @elseif ($n === 1 || $n === $termPages->lastPage() || abs($n - $termPages->currentPage()) <= 1)
              <a href="{{ $url }}">{{ $n }}</a>
            @elseif (abs($n - $termPages->currentPage()) === 2)
              <span>…</span>
            @endif
          @endforeach
          <a href="{{ $termPages->nextPageUrl() ?? '#' }}" class="{{ $termPages->hasMorePages() ? '' : 'off' }}" aria-label="Older terms"><i class="bx bx-chevron-right" aria-hidden="true"></i></a>
        </nav>
      </div>
    @endif
  @endif

  <details class="exl-help">
    <summary>How exams work</summary>
    <ol>
      <li>Set an exam for the term: its kind, dates, the mark it is out of, and the classes and subjects that sit it.</li>
      <li>Its status follows the dates: scheduled before it starts, being sat while it runs, marking afterwards.</li>
      <li>Teachers enter marks on the Results board, one square per class and subject.</li>
      <li>When marking is complete, publish the results so they show on report cards and to parents.</li>
      <li>Set up a term adds each section's standard exams in one go; each class sits one of each per term.</li>
    </ol>
    @if ($sections)
      <ul style="margin: .5rem 0 0; padding-left: 1.2rem;">
        @foreach ($sections as $sec)
          <li>{{ $sec === 'o_level' ? 'O-level: A1–A3 are scored 0.9–3.0 and make the 20%; the end-of-term exam makes the 80% (UNEB).' : config("assessment.sections.$sec.guide") }}
            @if (isset($examWeights[$sec])) Term mark now: {{ \App\Services\exams\ExamWeights::describe($examWeights[$sec]) }}. @endif</li>
        @endforeach
      </ul>
    @endif
  </details>

  <!-- Add/Edit Exam Modal -->
  <div class="modal fade sp-dialog ex-modal" id="examModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">New exam</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="examForm">
          <div class="modal-body">
            <input type="hidden" id="examId" name="id">
            <div class="sp-note" id="examFormError" role="alert" hidden style="margin-bottom: 1rem; border-color: var(--tk-bad); color: var(--tk-bad);"></div>

            <!-- Info Box -->
            <div class="ex-modal-info">
              <div class="ex-modal-info-title">
                <i class='bx bx-bulb'></i>
                <span>Creating an exam</span>
              </div>
              <p class="ex-modal-info-text">
                You're creating an examination period (e.g., "End of Term 1 Exams"). Select the education level first,
                and the form will automatically show only relevant options for classes, subjects, and grading scales.
              </p>
            </div>

            <!-- Step 1: Basic Info -->
            <div class="ex-form-section">
              <div class="ex-form-section-title">
                <span class="ex-step-number">1</span>
                Basic Information
              </div>

              <div class="ex-form-group">
                <label>Session Name <span class="required">*</span></label>
                <input type="text" id="examName" name="name" class="ex-form-control" required
                       placeholder="e.g., End of Term 1 Examinations 2025">
                <div class="ex-field-help">Give this exam session a descriptive name</div>
              </div>

              <div class="ex-form-row">
                <div class="ex-form-group">
                  <label>Education Level <span class="required">*</span></label>
                  <select id="educationLevel" name="education_level" class="ex-form-control" required>
                    <option value="">-- Select Level First --</option>
                    @foreach($educationLevelLabels as $key => $label)
                      <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                  </select>
                  <div class="ex-field-help">This filters all options below</div>
                </div>
                <div class="ex-form-group">
                  <label>Exam Type <span class="required">*</span></label>
                  <select id="examType" name="type" class="ex-form-control" required disabled>
                    <option value="">-- Select education level first --</option>
                  </select>
                  <div class="ex-field-help" id="examTypeHelp">Type of examination</div>
                </div>
              </div>
            </div>

            <!-- Step 2: Term & Dates -->
            <div class="ex-form-section">
              <div class="ex-form-section-title">
                <span class="ex-step-number">2</span>
                Term & Schedule
              </div>

              <div class="ex-form-row">
                <div class="ex-form-group">
                  <label>Term</label>
                  <div class="ex-current-term-display">
                    @if($currentTerm)
                      <div class="ex-term-badge">
                        <i class='bx bx-calendar-check'></i>
                        <span id="termBadgeText">{{ $currentTerm->type }} - {{ $currentTerm->academic_year }}</span>
                        <input type="hidden" id="termId" name="term_id" value="{{ $currentTerm->id }}">
                      </div>
                    @else
                      <div class="ex-term-badge ex-term-none">
                        <i class='bx bx-calendar-x'></i>
                        <span>No current term set</span>
                        <input type="hidden" id="termId" name="term_id" value="">
                      </div>
                    @endif
                  </div>
                  <div class="ex-field-help">Exam will be linked to the current active term</div>
                </div>
                <div class="ex-form-group">
                  <label>Academic Year <span class="required">*</span></label>
                  <input type="text" id="academicYear" name="academic_year" class="ex-form-control" required
                         value="{{ $currentTerm?->academic_year ?? date('Y') }}" placeholder="e.g., 2025">
                </div>
              </div>

              <div class="ex-form-row">
                <div class="ex-form-group">
                  <label>Start Date <span class="required">*</span></label>
                  <input type="date" id="startDate" name="start_date" class="ex-form-control" required>
                </div>
                <div class="ex-form-group">
                  <label>End Date <span class="required">*</span></label>
                  <input type="date" id="endDate" name="end_date" class="ex-form-control" required>
                </div>
              </div>
            </div>

            <!-- Step 3: Grading -->
            <div class="ex-form-section">
              <div class="ex-form-section-title">
                <span class="ex-step-number">3</span>
                Scoring & Grading
              </div>

              <div class="ex-form-row">
                <div class="ex-form-group">
                  <label>Max Score</label>
                  <input type="number" id="maxScore" name="max_score" class="ex-form-control" value="100" min="1">
                  <div class="ex-field-help">Maximum marks per subject</div>
                </div>
                <div class="ex-form-group">
                  <label>Pass Score</label>
                  <input type="number" id="passScore" name="pass_score" class="ex-form-control" value="40" min="0">
                  <div class="ex-field-help">Minimum marks to pass</div>
                </div>
              </div>

              <div class="ex-form-group">
                <label>Grading Scale</label>
                <select id="gradingScaleId" name="grading_scale_id" class="ex-form-control" disabled>
                  <option value="">-- Select education level first --</option>
                </select>
                <div class="ex-field-help">How marks convert to grades (filtered by education level)</div>
              </div>
            </div>

            <!-- Step 4: Classes & Subjects -->
            <div class="ex-form-section">
              <div class="ex-form-section-title">
                <span class="ex-step-number">4</span>
                Classes & Subjects
              </div>

              <div class="ex-form-group">
                <label>
                  Classes Taking This Exam
                  <span class="ex-filter-indicator" id="classesIndicator"></span>
                </label>
                <div class="ex-checkbox-group" id="classesContainer">
                  <div class="ex-empty-selection">
                    <i class='bx bx-info-circle'></i>
                    <span>Select an education level above to see available classes</span>
                  </div>
                </div>
              </div>

              <div class="ex-form-group">
                <label>
                  Subjects Being Examined
                  <span class="ex-filter-indicator" id="subjectsIndicator"></span>
                </label>
                <div class="ex-checkbox-group" id="subjectsContainer">
                  <div class="ex-empty-selection">
                    <i class='bx bx-info-circle'></i>
                    <span>Select an education level above to see available subjects</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Step 5: Additional Info -->
            <div class="ex-form-section">
              <div class="ex-form-section-title">
                <span class="ex-step-number">5</span>
                Additional Information
              </div>

              <div class="ex-form-group">
                <label>Description / Notes</label>
                <textarea id="description" name="description" class="ex-form-control" rows="2"
                          placeholder="Any additional notes about this exam session..."></textarea>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go" id="submitBtn">
              <i class='bx bx-save'></i> Save exam
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  @if ($sections)
  <div class="modal fade sp-dialog" id="setupModal" tabindex="-1" aria-labelledby="setupModalH" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="setupModalH">Set up a term's exams</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="sp-hint" style="margin-top: 0;">Adds each section's standard exams for all its classes and subjects, with dates placed in the term.
            Only what the term is missing is offered. You can change dates or add other sittings later.</p>
          <label for="setupTerm" class="form-label" style="font-weight: 600;">Term</label>
          <select id="setupTerm" class="form-select">
            @foreach ($terms as $t)
              <option value="{{ $t->id }}" @selected($currentTerm && $t->id === $currentTerm->id)>{{ trim($t->type . ' ' . $t->academic_year) }}{{ $t->is_current ? ' (current)' : '' }}</option>
            @endforeach
          </select>
          <div id="setupPlan" role="status" aria-live="polite" style="margin-top: .5rem;"><p class="sp-hint">Checking the term…</p></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="sp-button sp-go" id="setupGo" disabled>Add them</button>
        </div>
      </div>
    </div>
  </div>
  @endif

  @if ($examWeights)
  <div class="modal fade sp-dialog" id="weightsModal" tabindex="-1" aria-labelledby="weightsModalH" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="weightsModalH">Term mark weights</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="sp-hint" style="margin-top: 0;">How a term's exams make the term mark on report cards. A kind at 0% still shows on the card for progress
            but doesn't count. Only the exams a learner sat count, scaled up to 100%. O-level's 20% / 80% is set by UNEB and can't change here.</p>
          @if (count($examWeights) > 1)
            <div class="sp-seg" role="group" aria-label="Section" style="margin-bottom: .5rem;">
              @foreach ($examWeights as $sec => $w)
                <button type="button" data-wt-sec="{{ $sec }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ \Illuminate\Support\Str::before($educationLevelLabels[$sec] ?? $sec, ' (') }}</button>
              @endforeach
            </div>
          @endif
          @foreach ($examWeights as $sec => $w)
            <form class="wt-form" data-level="{{ $sec }}" @if (!$loop->first) hidden @endif novalidate>
              <h3 style="font-size: .9375rem; font-weight: 700; margin: .25rem 0 .5rem;">{{ $educationLevelLabels[$sec] ?? $sec }}</h3>
              @foreach ($w as $kind => $pct)
                <label class="wt-row">
                  <span>{{ \App\Services\exams\AssessmentRules::label($kind) }}</span>
                  <span class="input-group input-group-sm">
                    <input type="number" class="form-control" name="{{ $kind }}" value="{{ rtrim(rtrim(number_format($pct, 2), '0'), '.') }}" min="0" max="100" step="1" inputmode="numeric">
                    <span class="input-group-text">%</span>
                  </span>
                </label>
              @endforeach
              <div class="wt-sum" aria-live="polite"></div>
              <div class="d-flex gap-2 flex-wrap" style="margin-top: .5rem;">
                <button type="button" class="sp-button sp-quiet wt-preset" data-preset="eot">End of term only</button>
                <button type="button" class="sp-button sp-quiet wt-preset" data-preset="3070">Mid-term 30 / End 70</button>
                <button type="button" class="sp-button sp-quiet wt-preset" data-preset="equal">All equal</button>
              </div>
            </form>
          @endforeach
          <p class="sp-hint" id="wtSay" role="status" aria-live="polite" hidden></p>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="sp-button sp-go" id="wtSave">Save weights</button>
        </div>
      </div>
    </div>
  </div>
  @endif

  <div class="modal fade sp-dialog ex-modal" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
      <div class="modal-content">
        <div class="modal-header" style="background: var(--ex-danger);">
          <h5 class="modal-title">Delete exam</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center">
          <i class='bx bx-trash' style="font-size: 48px; color: var(--ex-danger); margin-bottom: 16px;"></i>
          <p>Are you sure you want to delete <strong id="deleteExamName"></strong>?</p>
          <p class="text-muted" style="font-size: 13px;">This action cannot be undone.</p>
        </div>
        <div class="modal-footer justify-content-center">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="sp-button sp-danger-solid" id="confirmDeleteBtn">
            <i class='bx bx-trash'></i> Delete
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
  <script>
    const examModal = new bootstrap.Modal(document.getElementById('examModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    let deleteId = null;

    // Filter data from server
    const filterData = @json($filterData);
    // O-level end-of-term exam per term (term id => exam id): one per term.
    const termExams = @json($termExams);

    function pageSay(text, kind = 'ok') {
      const el = document.getElementById('pageSay');
      el.hidden = false;
      el.textContent = text;
      el.style.color = kind === 'bad' ? 'var(--tk-bad)' : '';
      el.style.borderColor = kind === 'bad' ? 'var(--tk-bad)' : '';
    }
    const failSay = text => pageSay(text, 'bad');
    function formError(text) {
      const el = document.getElementById('examFormError');
      el.hidden = !text;
      el.textContent = text || '';
      if (text) el.scrollIntoView({ block: 'nearest' });
    }

    // ---------- Set up a term ----------
    (function () {
      const modal = document.getElementById('setupModal');
      if (!modal) return;
      const sel = document.getElementById('setupTerm');
      const out = document.getElementById('setupPlan');
      const go = document.getElementById('setupGo');
      const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
      function count() {
        const n = out.querySelectorAll('input[name="su"]:checked').length;
        go.disabled = !n;
        go.textContent = n ? `Add ${n} ${n === 1 ? 'exam' : 'exams'}` : 'Add them';
      }
      async function check() {
        go.disabled = true;
        out.replaceChildren(el('p', 'sp-hint', 'Checking the term…'));
        try {
          const r = await fetch(`{{ route('exams.term-setup.plan') }}?term_id=${sel.value}`, { headers: { 'Accept': 'application/json' } });
          const d = await r.json();
          if (!d.success) throw new Error();
          out.replaceChildren();
          if (!d.plan.sections.length) out.append(el('p', 'sp-hint', 'No classes to set up exams for.'));
          d.plan.sections.forEach(sec => {
            const box = el('section', 'su-sec');
            box.append(el('h3', null, sec.label), el('p', 'why', sec.guide));
            box.append(el('div', 'have', 'Already set: ' + (sec.have.length ? sec.have.join(', ') : 'nothing yet')));
            if (!sec.subjects) box.append(el('p', 'why', 'This section has no active subjects yet, so nothing can be added.'));
            else if (!sec.add.length) box.append(el('div', 'have', 'Nothing to add; this section is set up.'));
            sec.add.forEach(item => {
              const lab = el('label', 'sp-check');
              const box2 = el('input'); box2.type = 'checkbox'; box2.name = 'su'; box2.value = item.key; box2.checked = !item.optional;
              box2.addEventListener('change', count);
              const max = item.type === 'activity_of_integration' ? 'scored 0.9–3' : `out of ${+item.max}`;
              lab.append(box2, ` ${item.name} `, el('small', null, `${max} · ${item.class_count} ${item.class_count === 1 ? 'class' : 'classes'}${item.optional ? ' · optional' : ''}`));
              box.append(lab);
            });
            if (!sec.subjects) box.querySelectorAll('input').forEach(i => { i.checked = false; i.disabled = true; });
            out.append(box);
          });
          count();
        } catch (e) {
          out.replaceChildren(el('p', 'sp-hint', 'Couldn\'t check that term. Try again.'));
        }
      }
      modal.addEventListener('show.bs.modal', check);
      sel.addEventListener('change', check);
      go.addEventListener('click', async () => {
        const items = [...out.querySelectorAll('input[name="su"]:checked')].map(i => i.value);
        go.disabled = true;
        go.textContent = 'Adding…';
        try {
          const r = await fetch(@json(route('exams.term-setup')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ term_id: sel.value, items })
          });
          const d = await r.json().catch(() => ({}));
          if (!d.success) throw new Error(d.message);
          bootstrap.Modal.getInstance(modal)?.hide();
          pageSay(d.message);
          setTimeout(() => location.reload(), 1200);
        } catch (e) {
          out.prepend(el('p', 'sp-hint', e.message || 'The exams could not be added.'));
          out.firstChild.style.color = 'var(--tk-bad)';
          count();
        }
      });
    })();

    // ---------- Term mark weights ----------
    (function () {
      const modal = document.getElementById('weightsModal');
      if (!modal) return;
      const say = document.getElementById('wtSay');
      const forms = [...modal.querySelectorAll('.wt-form')];
      const shown = () => forms.find(f => !f.hidden);
      function sum(f) {
        const t = [...f.querySelectorAll('input')].reduce((a, i) => a + (parseFloat(i.value) || 0), 0);
        const out = f.querySelector('.wt-sum');
        const ok = Math.abs(t - 100) < 0.02;
        out.textContent = ok ? 'Adds up to 100%.' : `Adds up to ${Math.round(t * 100) / 100}%; make it 100%.`;
        out.classList.toggle('bad', !ok);
        return ok;
      }
      forms.forEach(f => {
        f.addEventListener('input', () => sum(f));
        f.querySelectorAll('.wt-preset').forEach(b => b.addEventListener('click', () => {
          const ins = [...f.querySelectorAll('input')];
          const set = (name, v) => { const i = f.querySelector(`input[name="${name}"]`); if (i) i.value = v; };
          ins.forEach(i => i.value = 0);
          if (b.dataset.preset === 'eot') set('eot', 100);
          if (b.dataset.preset === '3070') { set('mid_term', 30); set('eot', 70); }
          if (b.dataset.preset === 'equal') {
            const main = ['bot', 'mid_term', 'eot'].filter(k => f.querySelector(`input[name="${k}"]`));
            main.forEach((k, n) => set(k, n === main.length - 1 ? 100 - Math.floor(100 / main.length) * (main.length - 1) : Math.floor(100 / main.length)));
          }
          sum(f);
        }));
        sum(f);
      });
      modal.querySelectorAll('[data-wt-sec]').forEach(b => b.addEventListener('click', () => {
        modal.querySelectorAll('[data-wt-sec]').forEach(x => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
        forms.forEach(f => f.hidden = f.dataset.level !== b.dataset.wtSec);
        say.hidden = true;
      }));
      const saveBtn = document.getElementById('wtSave');
      const fail = text => { say.hidden = false; say.textContent = text; say.style.color = 'var(--tk-bad)'; say.style.fontWeight = '600'; };
      saveBtn.addEventListener('click', async () => {
        const f = shown();
        if (!sum(f)) {
          fail('The weights must add up to 100% before they can be saved.');
          f.querySelector('input')?.focus();
          return;
        }
        const weights = Object.fromEntries([...f.querySelectorAll('input')].map(i => [i.name, parseFloat(i.value) || 0]));
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving…';
        try {
          const r = await fetch(@json(route('exams.weights')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ level: f.dataset.level, weights })
          });
          const d = await r.json().catch(() => ({}));
          if (!r.ok || !d.success) throw new Error(d.message || (r.status === 419 ? 'Your session expired. Reload the page and try again.' : 'The weights could not be saved.'));
          bootstrap.Modal.getInstance(modal)?.hide();
          pageSay('Saved. ' + d.message);
          window.scrollTo({ top: 0, behavior: 'smooth' });
          setTimeout(() => location.reload(), 1400);
        } catch (e) {
          fail(e.message);
          saveBtn.disabled = false;
          saveBtn.textContent = 'Save weights';
        }
      });
      if (location.hash === '#weights') bootstrap.Modal.getOrCreateInstance(modal).show();
    })();
    const educationLevelLabels = @json($educationLevelLabels);

    // Education level change handler - cascading filters
    document.getElementById('educationLevel').addEventListener('change', function() {
      const selectedLevel = this.value;

      if (!selectedLevel) {
        resetFilters();
        return;
      }

      // 1. Filter Exam Types
      updateExamTypes(selectedLevel);

      // 2. Filter Grading Scales
      updateGradingScales(selectedLevel);

      // 3. Filter Classes
      updateClasses(selectedLevel);

      // 4. Filter Subjects
      updateSubjects(selectedLevel);
    });

    function resetFilters() {
      // Reset Exam Types
      const examTypeSelect = document.getElementById('examType');
      examTypeSelect.innerHTML = '<option value="">-- Select education level first --</option>';
      examTypeSelect.disabled = true;

      // Reset Grading Scales
      const gradingSelect = document.getElementById('gradingScaleId');
      gradingSelect.innerHTML = '<option value="">-- Select education level first --</option>';
      gradingSelect.disabled = true;

      // Reset Classes
      document.getElementById('classesContainer').innerHTML = `
      <div class="ex-empty-selection">
        <i class='bx bx-info-circle'></i>
        <span>Select an education level above to see available classes</span>
      </div>
    `;
      document.getElementById('classesIndicator').textContent = '';

      // Reset Subjects
      document.getElementById('subjectsContainer').innerHTML = `
      <div class="ex-empty-selection">
        <i class='bx bx-info-circle'></i>
        <span>Select an education level above to see available subjects</span>
      </div>
    `;
      document.getElementById('subjectsIndicator').textContent = '';
    }

    function updateExamTypes(level) {
      const select = document.getElementById('examType');
      select.innerHTML = '';
      select.disabled = false;

      const termNow = document.getElementById('termId').value;
      const editing = document.getElementById('examId').value;
      Object.entries(filterData.examTypes).forEach(([key, data]) => {
        const taken = level === 'o_level' && key === 'term_assessment' && termExams[termNow] && String(termExams[termNow]) !== String(editing);
        if (data.levels.includes(level) && !taken) {
          const option = document.createElement('option');
          option.value = key;
          option.textContent = data.label;
          select.appendChild(option);
        }
      });
    }

    function updateGradingScales(level) {
      const select = document.getElementById('gradingScaleId');
      select.innerHTML = '<option value="">-- Use Default --</option>';
      select.disabled = false;

      let defaultScaleId = null;

      filterData.gradingScales.forEach(scale => {
        if (scale.education_level === level || scale.education_level === 'all') {
          const option = document.createElement('option');
          option.value = scale.id;
          option.textContent = scale.name;
          if (scale.is_default && scale.education_level === level) {
            option.textContent += ' ★';
            defaultScaleId = scale.id;
          }
          select.appendChild(option);
        }
      });

      // Auto-select default scale
      if (defaultScaleId) {
        select.value = defaultScaleId;
      }
    }

    function updateClasses(level) {
      const container = document.getElementById('classesContainer');
      const indicator = document.getElementById('classesIndicator');

      const filteredClasses = filterData.classes.filter(c => c.education_level === level);

      if (filteredClasses.length === 0) {
        container.innerHTML = `
        <div class="ex-empty-selection">
          <i class='bx bx-info-circle'></i>
          <span>No classes found for ${educationLevelLabels[level] || level}</span>
        </div>
      `;
        indicator.textContent = '';
        return;
      }

      container.innerHTML = `
      <div class="ex-select-actions">
        <button type="button" class="ex-select-btn" onclick="selectAllClasses()">Select All</button>
        <button type="button" class="ex-select-btn" onclick="deselectAllClasses()">Deselect All</button>
      </div>
    `;

      filteredClasses.forEach(cls => {
        const label = document.createElement('label');
        label.className = 'ex-checkbox-item';
        label.innerHTML = `
        <input type="checkbox" name="class_ids[]" value="${cls.id}" data-level="${cls.level}">
        <span>${cls.level_name} - ${cls.name}</span>
      `;
        container.appendChild(label);
      });

      indicator.textContent = `(${filteredClasses.length} available)`;
      indicator.className = 'ex-filter-indicator active';
      applyClassLimits();
    }

    // What each kind of assessment means, shown under the type picker.
    const typeHelp = {
      activity_of_integration: 'An activity of integration, named A1, A2, A3 … in the term. Each learner gets a score from 0.9 to 3.0 per subject; the term\'s activities together make the 20%.',
      term_assessment: 'The end-of-term exam. Marked out of the maximum below (usually 100) and counts 80% of the term result.',
      mock: 'Practice for the national exam; candidate classes only.',
      uce: 'UNEB end-of-cycle exam (S4).',
      uace: 'UNEB A-level exam (S6).',
      ple: 'UNEB primary leaving exam (P7).',
    };

    // Some kinds only apply to some classes (project work in S3–S4, mocks
    // and national exams in candidate classes). Grey out the rest.
    function applyClassLimits() {
      const level = document.getElementById('educationLevel').value;
      const type = document.getElementById('examType').value;
      const limits = filterData.examTypes[type]?.class_limits?.[level] || null;
      const help = document.getElementById('examTypeHelp');
      if (help) {
        help.textContent = typeHelp[type] || (level === 'o_level'
          ? 'O-level uses activities of integration and an end-of-term assessment. Project work is tracked on the Projects page.'
          : 'Type of examination');
      }
      applyFormatFields(level, type);
      document.querySelectorAll('#classesContainer input[type="checkbox"]').forEach(cb => {
        const ok = !limits || limits.includes(parseInt(cb.dataset.level, 10));
        cb.disabled = !ok;
        if (!ok) cb.checked = false;
        cb.closest('label')?.classList.toggle('is-off', !ok);
        cb.closest('label')?.setAttribute('title', ok ? '' : 'Doesn\'t apply to this class');
      });
    }

    document.getElementById('examType').addEventListener('change', applyClassLimits);

    // UNEB format for O-level: activities are scored out of 3 and named A1, A2 …;
    // the end-of-term exam counts 80%. Lock what the format fixes.
    function applyFormatFields(level, type) {
      const isActivity = level === 'o_level' && type === 'activity_of_integration';
      const max = document.getElementById('maxScore');
      const pass = document.getElementById('passScore');
      const name = document.getElementById('examName');
      const isNew = !document.getElementById('examId').value;
      max.readOnly = isActivity;
      pass.closest('.ex-form-group').hidden = isActivity || level === 'o_level';
      max.closest('.ex-form-group').querySelector('.ex-field-help').textContent = isActivity
        ? 'Fixed at 3: activity scores run from 0.9 to 3.0.'
        : (level === 'o_level' && type === 'term_assessment' ? 'Usually 100. Counts 80% of the term result.' : 'Maximum marks per subject');
      if (isActivity) {
        max.value = 3;
        name.required = false;
        name.placeholder = 'Leave blank to name it A1, A2 … in order';
      } else {
        if (isNew && parseFloat(max.value) === 3) max.value = 100;
        name.required = true;
        name.placeholder = level === 'o_level' ? 'e.g. End of term 1 exam' : 'e.g. End of Term 1 Examinations 2025';
      }
    }

    function updateSubjects(level) {
      const container = document.getElementById('subjectsContainer');
      const indicator = document.getElementById('subjectsIndicator');

      const filteredSubjects = filterData.subjects.filter(s =>
        s.education_level === level || s.education_level === 'all'
      );

      if (filteredSubjects.length === 0) {
        container.innerHTML = `
        <div class="ex-empty-selection">
          <i class='bx bx-info-circle'></i>
          <span>No subjects found for ${educationLevelLabels[level] || level}. Import default subjects first.</span>
        </div>
      `;
        indicator.textContent = '';
        return;
      }

      container.innerHTML = `
      <div class="ex-select-actions">
        <button type="button" class="ex-select-btn" onclick="selectAllSubjects()">Select All</button>
        <button type="button" class="ex-select-btn" onclick="deselectAllSubjects()">Deselect All</button>
      </div>
    `;

      filteredSubjects.forEach(subj => {
        const label = document.createElement('label');
        label.className = 'ex-checkbox-item';
        label.innerHTML = `
        <input type="checkbox" name="subject_ids[]" value="${subj.id}">
        <span>${subj.name}</span>
      `;
        container.appendChild(label);
      });

      indicator.textContent = `(${filteredSubjects.length} available)`;
      indicator.className = 'ex-filter-indicator active';
    }

    // Select/Deselect helpers
    function selectAllClasses() {
      document.querySelectorAll('#classesContainer input[type="checkbox"]:not(:disabled)').forEach(cb => cb.checked = true);
    }

    function deselectAllClasses() {
      document.querySelectorAll('#classesContainer input[type="checkbox"]').forEach(cb => cb.checked = false);
    }

    function selectAllSubjects() {
      document.querySelectorAll('#subjectsContainer input[type="checkbox"]').forEach(cb => cb.checked = true);
    }

    function deselectAllSubjects() {
      document.querySelectorAll('#subjectsContainer input[type="checkbox"]').forEach(cb => cb.checked = false);
    }

    function showAddModal() {
      document.getElementById('modalTitle').textContent = 'New exam';
      document.getElementById('examForm').reset();
      document.getElementById('examId').value = '';
      document.getElementById('termId').value = @json($currentTerm?->id);
      if (document.getElementById('termBadgeText')) document.getElementById('termBadgeText').textContent = @json($currentTerm ? $currentTerm->type . ' - ' . $currentTerm->academic_year : '');
      formError('');
      document.getElementById('academicYear').value = '{{ $currentTerm?->academic_year ?? date("Y") }}';
      document.getElementById('educationLevel').value = '';
      resetFilters();
      examModal.show();
    }

    async function showEditModal(id) {
      try {
        const response = await fetch(`/exams/${id}`);
        const data = await response.json();
        if (data.success) {
          const exam = data.exam;
          document.getElementById('modalTitle').textContent = 'Edit exam';
          document.getElementById('examId').value = exam.id;
          formError('');
          // Keep the exam in its own term (not the current one).
          document.getElementById('termId').value = exam.term_id || '';
          if (document.getElementById('termBadgeText')) document.getElementById('termBadgeText').textContent = exam.term ? `${exam.term.type} - ${exam.term.academic_year}` : 'No term';
          document.getElementById('examName').value = exam.name;
          document.getElementById('academicYear').value = exam.academic_year;
          document.getElementById('startDate').value = exam.start_date.split('T')[0];
          document.getElementById('endDate').value = exam.end_date.split('T')[0];
          document.getElementById('maxScore').value = exam.max_score;
          document.getElementById('passScore').value = exam.pass_score;
          document.getElementById('description').value = exam.description || '';

          // Set education level first (triggers filtering)
          document.getElementById('educationLevel').value = exam.education_level;
          document.getElementById('educationLevel').dispatchEvent(new Event('change'));

          // Then set the dependent values after a small delay
          setTimeout(() => {
            const typeSelect = document.getElementById('examType');
            typeSelect.value = exam.type;
            const retired = typeSelect.value !== exam.type;
            if (retired) typeSelect.selectedIndex = 0;
            applyClassLimits();
            if (retired) {
              document.getElementById('examTypeHelp').textContent =
                `This was set up as "${exam.type_label}", which ${educationLevelLabels[exam.education_level] || 'this level'} no longer uses. Pick its new type.`;
            }
            document.getElementById('gradingScaleId').value = exam.grading_scale_id || '';

            // Check classes
            document.querySelectorAll('#classesContainer input[type="checkbox"]').forEach(cb => {
              cb.checked = exam.classes.some(c => c.id == cb.value);
            });

            // Check subjects
            document.querySelectorAll('#subjectsContainer input[type="checkbox"]').forEach(cb => {
              cb.checked = exam.subjects.some(s => s.id == cb.value);
            });
          }, 100);

          examModal.show();
        }
      } catch (error) {
      }
    }

    document.getElementById('examForm').addEventListener('submit', async function(e) {
      e.preventDefault();

      const start = document.getElementById('startDate').value;
      const end = document.getElementById('endDate').value;

      if (!start || !end) {
        return;
      }

      const id = document.getElementById('examId').value;
      const isEdit = !!id;
      const url = isEdit ? `/exams/${id}` : '/exams';
      const method = isEdit ? 'PUT' : 'POST';

      const formData = new FormData(this);
      const data = {
        name: formData.get('name'),
        type: formData.get('type'),
        education_level: formData.get('education_level'),
        academic_year: formData.get('academic_year'),
        term_id: formData.get('term_id') || null,
        grading_scale_id: formData.get('grading_scale_id') || null,
        start_date: formData.get('start_date'),
        end_date: formData.get('end_date'),
        max_score: formData.get('max_score'),
        pass_score: formData.get('pass_score'),
        description: formData.get('description'),
        class_ids: formData.getAll('class_ids[]'),
        subject_ids: formData.getAll('subject_ids[]')
      };

      // Validation
      if (!data.education_level) {
        return;
      }

      try {
        const response = await fetch(url, {
          method: method,
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          },
          body: JSON.stringify(data)
        });
        const result = await response.json().catch(() => ({}));
        if (result.success) {
          examModal.hide();
          pageSay(result.message || 'Saved.');
          setTimeout(() => location.reload(), 700);
        } else {
          const firstError = result.errors ? Object.values(result.errors)[0]?.[0] : null;
          formError(result.message && !firstError ? result.message : (firstError || result.message || 'That didn\'t save. Try again.'));
        }
      } catch (error) {
        failSay('Couldn\'t reach the server. Check your connection and try again.');
      }
    });

    async function reopenEntry(id, name) {
      const reason = prompt(`Reopen marks for ${name} for {{ \App\Services\exams\MarkEntryWindow::REOPEN_DAYS }} days.\nWhy does it need reopening?`);
      if (reason === null) return;
      const r = await fetch(`/exams/${id}/reopen`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify({ reason })
      });
      const d = await r.json().catch(() => ({}));
      if (d.success) { pageSay(d.message); setTimeout(() => location.reload(), 900); }
      else failSay(d.message || (d.errors?.reason?.[0]) || 'It could not be reopened.');
    }

    async function closeEntry(id) {
      const r = await fetch(`/exams/${id}/close-entry`, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
      });
      const d = await r.json().catch(() => ({}));
      if (d.success) { pageSay(d.message); setTimeout(() => location.reload(), 900); }
      else failSay(d.message || 'It could not be closed.');
    }

    async function duplicateExam(id) {
      try {
        const response = await fetch(`/exams/${id}/duplicate`, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          }
        });
        const result = await response.json();
        if (result.success) {
          setTimeout(() => location.reload(), 1000);
        } else {
          failSay(result.message || 'That didn\'t work. Try again.');
        }
      } catch (error) {
        failSay('Couldn\'t reach the server. Check your connection and try again.');
      }
    }

    async function publishResults(id) {
      try {
        const response = await fetch(`/exams/${id}/publish`, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          }
        });
        const result = await response.json();
        if (result.success) {
          setTimeout(() => location.reload(), 1000);
        } else {
          failSay(result.message || 'That didn\'t work. Try again.');
        }
      } catch (error) {
        failSay('Couldn\'t reach the server. Check your connection and try again.');
      }
    }

    async function unpublishResults(id) {
      try {
        const response = await fetch(`/exams/${id}/unpublish`, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          }
        });
        const result = await response.json();
        if (result.success) {
          setTimeout(() => location.reload(), 1000);
        } else {
          failSay(result.message || 'That didn\'t work. Try again.');
        }
      } catch (error) {
        failSay('Couldn\'t reach the server. Check your connection and try again.');
      }
    }

    function confirmDelete(id, name) {
      deleteId = id;
      document.getElementById('deleteExamName').textContent = name;
      deleteModal.show();
    }

    document.getElementById('confirmDeleteBtn').addEventListener('click', async function() {
      if (!deleteId) return;
      try {
        const response = await fetch(`/exams/${deleteId}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          }
        });
        const result = await response.json();
        if (result.success) {
          deleteModal.hide();
          setTimeout(() => location.reload(), 1000);
        } else {
          failSay(result.message || 'That didn\'t work. Try again.');
        }
      } catch (error) {
        failSay('Couldn\'t reach the server. Check your connection and try again.');
      }
    });

  </script>
@endsection

