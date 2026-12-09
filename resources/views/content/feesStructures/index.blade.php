@extends('layouts/contentNavbarLayout')

@section('title', 'Fees Structures')

@section('vendor-style')
  <style>
    /* ============================================================================
       FEES STRUCTURES MANAGEMENT - MODERN REDESIGN
       ============================================================================
       Matches the Student Module Design System
       ============================================================================ */

    /* Design System Variables */
    :root {
      --fs-primary: #3b5bdb;
      --fs-primary-soft: rgba(59, 91, 219, 0.1);
      --fs-primary-hover: #364fc7;
      --fs-success: #12b886;
      --fs-success-soft: rgba(18, 184, 134, 0.1);
      --fs-danger: #fa5252;
      --fs-danger-soft: rgba(250, 82, 82, 0.1);
      --fs-warning: #fab005;
      --fs-warning-soft: rgba(250, 176, 5, 0.1);
      --fs-info: #228be6;
      --fs-info-soft: rgba(34, 139, 230, 0.1);
      --fs-purple: #7c3aed;
      --fs-purple-soft: rgba(124, 58, 237, 0.1);

      --fs-text-primary: #1a1a2e;
      --fs-text-secondary: #6c757d;
      --fs-text-muted: #868e96;

      --fs-surface: #ffffff;
      --fs-surface-secondary: #f8f9fa;
      --fs-surface-tertiary: #f1f3f5;

      --fs-border: #e9ecef;
      --fs-border-light: #f1f3f5;

      --fs-radius-sm: 8px;
      --fs-radius-md: 12px;
      --fs-radius-lg: 16px;
      --fs-radius-xl: 20px;

      --fs-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.08);
      --fs-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.1);
      --fs-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);

      --fs-transition: 0.2s ease;
      --fs-transition-slow: 0.3s ease;
    }

    /* Kit mapping: page tokens follow the shared --tk-* palette */
    .sp-page, .sp-dialog {
      --fs-primary: var(--tk-primary);
      --fs-primary-soft: var(--tk-primary-soft);
      --fs-primary-hover: var(--tk-primary-strong);
      --fs-success: var(--tk-ok);
      --fs-success-soft: var(--tk-ok-soft);
      --fs-danger: var(--tk-bad);
      --fs-danger-soft: var(--tk-bad-soft);
      --fs-warning: var(--tk-warn);
      --fs-warning-soft: var(--tk-warn-soft);
      --fs-text-primary: var(--tk-ink);
      --fs-text-secondary: var(--tk-ink-2);
      --fs-text-muted: var(--tk-ink-3);
      --fs-surface: var(--tk-surface);
      --fs-surface-secondary: var(--tk-surface-2);
      --fs-border: var(--tk-border);
      --fs-radius-md: var(--tk-radius);
    }
    .sp-page.fsx-hub { max-width: none; }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --fs-info: #74b4f0;
      --fs-info-soft: rgba(116, 180, 240, 0.14);
      --fs-purple: #b197fc;
      --fs-purple-soft: rgba(177, 151, 252, 0.14);
    }

    /* Buttons */
    .fs-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 24px;
      border-radius: var(--fs-radius-sm);
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: all var(--fs-transition);
      border: none;
      text-decoration: none;
      width: 100%;
    }

    .fs-btn i {
      font-size: 18px;
    }

    .fs-btn-primary {
      background: var(--fs-primary);
      color: white;
    }

    .fs-btn-primary:hover {
      background: var(--fs-primary-hover);
      transform: translateY(-1px);
      box-shadow: var(--fs-shadow-md);
    }

    .fs-btn-info {
      background: var(--fs-info);
      color: white;
    }

    .fs-btn-info:hover {
      background: #1c7ed6;
      transform: translateY(-1px);
    }

    .fs-btn-success {
      background: var(--fs-success);
      color: white;
    }

    .fs-btn-success:hover {
      background: #0ca678;
    }

    .fs-btn-warning {
      background: var(--fs-warning);
      color: #1a1a2e;
    }

    .fs-btn-warning:hover {
      background: #f59f00;
    }

    .fs-btn-danger {
      background: var(--fs-danger);
      color: white;
    }

    .fs-btn-danger:hover {
      background: #e03131;
    }

    .fs-btn-outline {
      background: transparent;
      color: var(--fs-text-secondary);
      border: 1px solid var(--fs-border);
    }

    .fs-btn-outline:hover {
      background: var(--fs-surface-secondary);
      border-color: var(--fs-text-muted);
    }

    .fs-btn-sm {
      padding: 8px 14px;
      font-size: 13px;
    }

    .fs-btn-sm i {
      font-size: 16px;
    }

    .fs-btn-icon {
      width: 36px;
      height: 36px;
      padding: 0;
      border-radius: var(--fs-radius-sm);
    }

    /* Main Card */
    .fs-card {
      background: var(--fs-surface);
      border-radius: var(--fs-radius-lg);
      border: 1px solid var(--fs-border);
      overflow: hidden;
    }

    .fs-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--fs-border);
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .fs-card-header-icon {
      width: 44px;
      height: 44px;
      border-radius: var(--fs-radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
    }

    .fs-card-header-icon.primary {
      background: var(--fs-primary-soft);
      color: var(--fs-primary);
    }

    .fs-card-header h3 {
      font-size: 18px;
      font-weight: 600;
      color: var(--fs-text-primary);
      margin: 0;
    }

    .fs-card-header span {
      font-size: 13px;
      color: var(--fs-text-muted);
      font-weight: 400;
      display: block;
    }

    .fs-card-body {
      padding: 24px;
    }

    /* Tab Navigation */
    .fs-tabs {
      display: flex;
      gap: 8px;
      padding: 0 24px;
      background: var(--fs-surface-secondary);
      border-bottom: 1px solid var(--fs-border);
    }

    .fs-tab {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 16px 20px;
      font-size: 14px;
      font-weight: 500;
      color: var(--fs-text-secondary);
      background: transparent;
      border: none;
      border-bottom: 2px solid transparent;
      margin-bottom: -1px;
      cursor: pointer;
      transition: all var(--fs-transition);
    }

    .fs-tab i {
      font-size: 18px;
    }

    .fs-tab:hover {
      color: var(--fs-primary);
    }

    .fs-tab.active {
      color: var(--fs-primary);
      border-bottom-color: var(--fs-primary);
      background: var(--fs-surface);
    }

    .fs-tab-content {
      display: none;
    }

    .fs-tab-content.active {
      display: block;
    }

    /* Pagination */
    .fs-pagination {
      padding: 16px 24px;
      background: var(--fs-surface-secondary);
      border-top: 1px solid var(--fs-border);
    }

    /* Modal look comes from .sp-dialog (glass.css); only the title icon stays here */
    .fs-modal .modal-title i {
      font-size: 20px;
      color: var(--fs-primary);
    }

    /* Form Elements */
    .fs-form-group {
      margin-bottom: 20px;
    }

    .fs-form-label {
      display: block;
      font-size: 14px;
      font-weight: 500;
      color: var(--fs-text-primary);
      margin-bottom: 8px;
    }

    .fs-form-control {
      width: 100%;
      height: 48px;
      padding: 0 16px;
      border: 1px solid var(--fs-border);
      border-radius: var(--fs-radius-sm);
      font-size: 15px;
      color: var(--fs-text-primary);
      background: var(--fs-surface);
      transition: all var(--fs-transition);
    }

    .fs-form-control:focus {
      outline: none;
      border-color: var(--fs-primary);
      box-shadow: 0 0 0 3px var(--fs-primary-soft);
    }

    .fs-once-note,
    .fs-once-confirm {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 6px 10px;
      padding: 10px 12px;
      margin-bottom: 16px;
      border-radius: 10px;
      font-size: 0.85rem;
      line-height: 1.4;
    }
    .fs-once-note { background: var(--fs-primary-soft); color: var(--fs-text); }
    .fs-once-note > i { color: var(--fs-primary); font-size: 1.1rem; }
    .fs-once-note > span { flex: 1; min-width: 0; }
    .fs-once-confirm { background: var(--fs-danger-soft); color: var(--fs-text); }
    .fs-once-confirm[hidden] { display: none; }
    .fs-once-diff {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-variant-numeric: tabular-nums;
      font-weight: 600;
    }
    .fs-once-diff [data-old] { text-decoration: line-through; color: var(--fs-text-muted); font-weight: 500; }
    .fs-locked-reason { margin: 0 0 16px; line-height: 1.5; }
    .fs-reopen-form { display: grid; gap: 8px; padding-top: 14px; border-top: 1px solid var(--fs-border); }
    .fs-reopen-form[hidden] { display: none; }
    .fs-reopen-form .sp-button { justify-self: start; }
    button.fsx-amount.is-locked { color: var(--fs-text-muted); }
    button.fsx-amount.is-locked i { opacity: 0.7; }
    .fsx-icon-btn.is-locked { color: var(--fs-text-muted); }

    .fs-form-hint {
      font-size: 13px;
      color: var(--fs-text-muted);
      margin-top: 6px;
    }

    .fs-form-row {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }

    /* Info Box */
    .fs-info-box {
      background: var(--fs-info-soft);
      border: 1px solid rgba(34, 139, 230, 0.2);
      border-radius: var(--fs-radius-md);
      padding: 16px;
      margin-bottom: 20px;
    }

    .fs-info-box h4 {
      font-size: 14px;
      font-weight: 600;
      color: var(--fs-info);
      margin: 0 0 8px 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .fs-info-box p {
      font-size: 13px;
      color: #1864ab;
      margin: 0;
      line-height: 1.5;
    }

    /* Responsive */
    @media (max-width: 992px) {
      .fs-actions-grid {
        grid-template-columns: 1fr;
      }

      .fs-form-row {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 768px) {
      .fs-page-header {
        padding: 20px;
      }

      .fs-header-text h1 {
        font-size: 20px;
      }

      .fs-header-text p {
        font-size: 13px;
      }

      .fs-tabs {
        overflow-x: auto;
        padding: 0 16px;
      }

      .fs-tab {
        white-space: nowrap;
        padding: 14px 16px;
      }

      .fs-panel-header {
        flex-direction: column;
        align-items: stretch;
      }

      .fs-search-box {
        width: 100%;
      }

      .fs-search-box input {
        width: 100%;
      }

      .fs-action-card {
        padding: 20px;
      }

      .fs-modal .modal-body {
        padding: 20px;
      }
    }

    /* ========================================================================
       FEE COMPONENTS STYLES
       ======================================================================== */

    /* Breakdown Badge in Table */
    .fs-breakdown-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px 8px;
      background: var(--fs-info-soft);
      color: var(--fs-info);
      border: 1px solid rgba(34, 139, 230, 0.3);
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: all var(--fs-transition);
    }

    .fs-breakdown-badge:hover {
      background: var(--fs-info);
      color: white;
      transform: scale(1.05);
    }

    .fs-breakdown-badge i {
      font-size: 14px;
    }

    /* Component Toggle */
    .fs-component-toggle {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 16px;
      background: var(--fs-surface-secondary);
      border-radius: var(--fs-radius-md);
      margin-bottom: 20px;
    }

    .fs-component-toggle label {
      display: flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 500;
      color: var(--fs-text-primary);
    }

    .fs-component-toggle input[type="checkbox"] {
      width: 18px;
      height: 18px;
      cursor: pointer;
    }

    .fs-component-toggle .fs-toggle-hint {
      font-size: 13px;
      color: var(--fs-text-muted);
    }

    /* Components Section */
    .fs-components-section {
      border: 1px solid var(--fs-border);
      border-radius: var(--fs-radius-md);
      padding: 20px;
      margin-bottom: 20px;
      background: var(--fs-surface);
    }

    .fs-components-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--fs-border);
    }

    .fs-components-header h4 {
      font-size: 15px;
      font-weight: 600;
      color: var(--fs-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .fs-components-header h4 i {
      color: var(--fs-primary);
    }

    /* Component Row */
    .fs-component-row {
      display: grid;
      grid-template-columns: 1fr 140px 140px 40px;
      gap: 12px;
      align-items: start;
      padding: 12px;
      background: var(--fs-surface-secondary);
      border-radius: var(--fs-radius-sm);
      margin-bottom: 10px;
      animation: slideIn 0.2s ease;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .fs-component-row .fs-form-group {
      margin-bottom: 0;
    }

    .fs-component-row .fs-form-label {
      font-size: 12px;
      margin-bottom: 4px;
    }

    .fs-component-row .fs-form-control {
      height: 40px;
      font-size: 14px;
    }

    .fs-remove-component {
      width: 40px;
      height: 40px;
      margin-top: 22px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fs-danger-soft);
      color: var(--fs-danger);
      border: none;
      border-radius: var(--fs-radius-sm);
      cursor: pointer;
      transition: all var(--fs-transition);
    }

    .fs-remove-component:hover {
      background: var(--fs-danger);
      color: white;
    }

    .fs-add-component {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      width: 100%;
      padding: 12px;
      background: transparent;
      border: 2px dashed var(--fs-border);
      border-radius: var(--fs-radius-sm);
      color: var(--fs-text-muted);
      font-size: 14px;
      font-weight: 500;
      cursor: pointer;
      transition: all var(--fs-transition);
    }

    .fs-add-component:hover {
      border-color: var(--fs-primary);
      color: var(--fs-primary);
      background: var(--fs-primary-soft);
    }

    /* Components Total */
    .fs-components-total {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px;
      background: linear-gradient(135deg, var(--fs-primary) 0%, var(--brand-500) 100%);
      border-radius: var(--fs-radius-md);
      margin-top: 16px;
    }

    .fs-components-total span {
      font-size: 14px;
      font-weight: 500;
      color: rgba(255, 255, 255, 0.9);
    }

    .fs-components-total strong {
      font-size: 20px;
      font-weight: 700;
      color: white;
    }

    /* View Breakdown Modal */
    .fs-breakdown-list {
      padding: 0;
      margin: 0;
      list-style: none;
    }

    .fs-breakdown-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 14px 16px;
      border-bottom: 1px solid var(--fs-border);
    }

    .fs-breakdown-item:last-child {
      border-bottom: none;
    }

    .fs-breakdown-item-left {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .fs-breakdown-type-icon {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
    }

    .fs-breakdown-item-info h5 {
      font-size: 14px;
      font-weight: 600;
      color: var(--fs-text-primary);
      margin: 0 0 2px 0;
    }

    .fs-breakdown-item-info span {
      font-size: 12px;
      color: var(--fs-text-muted);
    }

    .fs-breakdown-item-amount {
      font-size: 15px;
      font-weight: 600;
      color: var(--fs-text-primary);
    }

    /* Component Type Colors */
    .fs-type-tuition {
      background: rgba(var(--brand-rgb), 0.15);
      color: var(--brand-text);
    }

    .fs-type-boarding {
      background: rgba(124, 58, 237, 0.15);
      color: #7c3aed;
    }

    .fs-type-transport {
      background: rgba(37, 99, 235, 0.15);
      color: #2563eb;
    }

    .fs-type-meals {
      background: rgba(22, 163, 74, 0.15);
      color: #16a34a;
    }

    .fs-type-uniform {
      background: rgba(202, 138, 4, 0.15);
      color: #ca8a04;
    }

    .fs-type-development {
      background: rgba(220, 38, 38, 0.15);
      color: #dc2626;
    }

    .fs-type-activity {
      background: rgba(8, 145, 178, 0.15);
      color: #0891b2;
    }

    .fs-type-examination {
      background: rgba(192, 38, 211, 0.15);
      color: #c026d3;
    }

    .fs-type-material {
      background: rgba(234, 88, 12, 0.15);
      color: #ea580c;
    }

    .fs-type-medical {
      background: rgba(225, 29, 72, 0.15);
      color: #e11d48;
    }

    .fs-type-ict {
      background: rgba(13, 148, 136, 0.15);
      color: #0d9488;
    }

    .fs-type-library {
      background: rgba(139, 92, 246, 0.15);
      color: #8b5cf6;
    }

    .fs-type-other {
      background: rgba(107, 114, 128, 0.15);
      color: #6b7280;
    }

    /* Responsive for Components */
    @media (max-width: 768px) {
      .fs-component-row {
        grid-template-columns: 1fr;
      }

      .fs-remove-component {
        margin-top: 0;
        width: 100%;
      }
    }

    /* ============================================================================
       SCHEDULE LAYOUT (fsx-)
       ============================================================================ */
    .fsx-page {
      --fsx-num: 'tnum' 1, 'lnum' 1;
      color: var(--fs-text-primary);
    }

    .fsx-page .breadcrumb {
      font-size: 13px;
    }

    .fsx-page .breadcrumb a {
      color: var(--fs-text-secondary);
      text-decoration: none;
    }

    .fsx-page .breadcrumb a:hover {
      color: var(--fs-primary);
    }

    .fsx-flash { margin-bottom: 16px; }

    /* Card + tabs */
    /* Opaque stand-ins for the frosted card and header, for sticky cells */
    html:has(link[href*="glass.css"]) {
      --fsx-sticky: rgb(248, 249, 253);
      --fsx-sticky-head: rgb(244, 246, 251);
    }

    .fsx-card {
      background: var(--card-fill, var(--fs-surface));
      border: 1px solid var(--glass-border, var(--fs-border));
      border-radius: var(--fs-radius-md);
      overflow: hidden;
      -webkit-backdrop-filter: var(--glass-blur, none);
      backdrop-filter: var(--glass-blur, none);
      box-shadow: var(--glass-highlight, none), var(--glass-shadow, none);
    }

    /* Blur makes the card the containing block for fixed children */
    .fsx-card:has(.modal, .offcanvas, .position-fixed, .fixed-top, .fixed-bottom) {
      -webkit-backdrop-filter: none;
      backdrop-filter: none;
    }

    .fsx-tabs {
      padding: 0 12px;
      gap: 0;
      overflow-x: auto;
      scrollbar-width: none;
    }

    .fsx-tabs .fs-tab {
      padding: 13px 14px;
      white-space: nowrap;
    }

    .fsx-tabs .fs-tab.active {
      background: transparent;
    }

    .fsx-count {
      font-size: 12px;
      font-weight: 500;
      min-width: 20px;
      padding: 1px 7px;
      border-radius: 10px;
      background: var(--fs-surface-tertiary);
      color: var(--fs-text-secondary);
      font-feature-settings: var(--fsx-num);
    }

    .fs-tab.active .fsx-count {
      background: var(--fs-primary-soft);
      color: var(--fs-primary);
    }

    /* Term switcher */
    .fsx-termbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px 20px;
      flex-wrap: wrap;
      padding: 16px 20px;
    }

    .fsx-terms {
      display: inline-flex;
      padding: 3px;
      gap: 2px;
      background: var(--fs-surface-tertiary);
      border-radius: var(--fs-radius-sm);
      max-width: 100%;
      overflow-x: auto;
      scrollbar-width: none;
    }

    .fsx-term {
      display: inline-flex;
      align-items: baseline;
      gap: 6px;
      padding: 6px 12px;
      border: 0;
      border-radius: 6px;
      background: transparent;
      color: var(--fs-text-secondary);
      font-size: 13px;
      font-weight: 500;
      white-space: nowrap;
      cursor: pointer;
      transition: background-color 150ms ease, color 150ms ease, box-shadow 150ms ease;
    }

    .fsx-term:hover {
      color: var(--fs-text-primary);
    }

    .fsx-term.is-active {
      background: var(--fs-surface);
      color: var(--fs-text-primary);
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.08), 0 0 0 1px var(--fs-border);
    }

    .fsx-term-year {
      color: var(--fs-text-muted);
      font-weight: 400;
      font-feature-settings: var(--fsx-num);
    }

    .fsx-term-now {
      display: inline-block;
      font-size: 11px;
      font-weight: 600;
      padding: 0 6px;
      border-radius: 4px;
      background: var(--fs-success-soft);
      color: #087f5b;
      line-height: 18px;
      vertical-align: 1px;
    }

    .fsx-legend {
      margin: 0;
      font-size: 12px;
      color: var(--fs-text-muted);
    }

    .fsx-legend-block {
      padding: 16px 20px 0;
    }

    /* Grid / tables */
    .fsx-grid-wrap {
      overflow-x: auto;
      border-top: 1px solid var(--fs-border);
    }

    .fsx-legend-block + .fsx-grid-wrap {
      margin-top: 12px;
    }

    .fsx-grid {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
      font-size: 14px;
    }

    .fsx-grid th,
    .fsx-grid td {
      padding: 10px 16px;
      border-bottom: 1px solid var(--table-line, var(--fs-border-light));
      vertical-align: middle;
      white-space: nowrap;
    }

    .fsx-grid thead th {
      font-size: 12px;
      font-weight: 600;
      color: var(--fs-text-secondary);
      background: var(--table-head, var(--fs-surface-secondary));
      border-bottom-color: var(--table-line, var(--fs-border));
      text-align: left;
    }

    .fsx-grid thead th a {
      color: inherit;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 2px;
    }

    .fsx-grid thead th a:hover {
      color: var(--fs-primary);
    }

    .fsx-grid thead th a i {
      font-size: 15px;
      opacity: 0.55;
    }

    .fsx-grid tbody th {
      font-weight: 600;
      color: var(--fs-text-primary);
      text-align: left;
    }

    .fsx-grid tbody tr:last-child > * {
      border-bottom: 0;
    }

    .fsx-grid tbody tr:hover > * {
      background: var(--table-hover, var(--fs-surface-secondary));
    }


    /* Matrix columns stay a readable width; the filler takes the slack */
    .fsx-grid:not(.fsx-list) .fsx-num {
      width: 160px;
      min-width: 140px;
    }

    .fsx-grid:not(.fsx-list) > * > tr > :first-child {
      min-width: 120px;
    }

    .fsx-grid .fsx-fill {
      width: auto;
      padding: 0;
    }
    /* Keep the class column in view when the grid scrolls sideways */
    .fsx-grid:not(.fsx-list) > * > tr > :first-child {
      position: sticky;
      left: 0;
      z-index: 1;
      /* Solid, so amounts scrolling underneath never read through; the
         colour is the frosted card as it renders, so the column doesn't
         show as a strip. Backdrop blur can't do this inside the scroller. */
      background: var(--fsx-sticky, var(--fs-surface));
      box-shadow: inset -1px 0 0 var(--table-line, var(--fs-border-light));
      width: 1%;
    }

    .fsx-grid:not(.fsx-list) > thead > tr > :first-child {
      background: var(--fsx-sticky-head, var(--fs-surface-secondary));
    }

    /* Hover tint sits on top of the sticky cell's own fill */
    .fsx-grid:not(.fsx-list) > tbody > tr:hover > :first-child {
      background: linear-gradient(var(--table-hover, transparent), var(--table-hover, transparent)), var(--fsx-sticky, var(--fs-surface));
    }

    .fsx-grid .fsx-num {
      text-align: right;
      font-feature-settings: var(--fsx-num);
    }

    .fsx-grid thead .fsx-num a {
      flex-direction: row-reverse;
    }

    .fsx-cell {
      display: inline-flex;
      align-items: center;
      justify-content: flex-end;
      gap: 8px;
    }

    .fsx-amount {
      font-weight: 600;
      color: var(--fs-text-primary);
      font-feature-settings: var(--fsx-num);
    }

    button.fsx-amount {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      border: 0;
      background: none;
      padding: 2px 6px;
      margin: -2px -6px;
      border-radius: 6px;
      cursor: pointer;
      transition: background-color 150ms ease, color 150ms ease;
    }

    button.fsx-amount i {
      font-size: 14px;
      color: var(--fs-text-muted);
      opacity: 0;
      transition: opacity 150ms ease;
    }

    button.fsx-amount:hover {
      background: var(--fs-primary-soft);
      color: var(--fs-primary);
    }

    button.fsx-amount:hover i,
    button.fsx-amount:focus-visible i {
      opacity: 1;
      color: var(--fs-primary);
    }

    .fsx-parts {
      display: inline-flex;
      align-items: center;
      gap: 3px;
      border: 1px solid var(--fs-border);
      background: var(--fs-surface);
      color: var(--fs-text-secondary);
      font-size: 12px;
      padding: 0 6px;
      line-height: 20px;
      border-radius: 5px;
      cursor: pointer;
      transition: border-color 150ms ease, color 150ms ease;
    }

    .fsx-parts:hover {
      border-color: var(--fs-primary);
      color: var(--fs-primary);
    }

    .fsx-delta,
    .fsx-dup {
      display: block;
      font-size: 12px;
      line-height: 1.4;
      margin-top: 2px;
      font-feature-settings: var(--fsx-num);
    }

    .fsx-delta.is-up {
      color: #c2410c;
    }

    .fsx-delta.is-down {
      color: #087f5b;
    }

    .fsx-dup {
      color: #b45309;
      cursor: help;
    }

    .fsx-dup i {
      margin-right: 3px;
      vertical-align: -1px;
    }

    .fsx-unset {
      font-size: 13px;
      color: var(--fs-text-muted);
    }

    .fsx-add {
      display: inline-flex;
      align-items: center;
      gap: 3px;
      font-size: 13px;
      font-weight: 500;
      padding: 3px 10px;
      border: 1px dashed var(--fs-border);
      border-radius: 6px;
      background: transparent;
      color: var(--fs-text-secondary);
      cursor: pointer;
      transition: border-color 150ms ease, color 150ms ease, background-color 150ms ease;
    }

    .fsx-add:hover {
      border-color: var(--fs-primary);
      border-style: solid;
      color: var(--fs-primary);
      background: var(--fs-primary-soft);
    }

    .fsx-seg {
      display: inline-block;
      margin-left: 4px;
      font-size: 11px;
      font-weight: 600;
      padding: 0 5px;
      line-height: 17px;
      border-radius: 4px;
      background: var(--fs-info-soft);
      color: #1864ab;
    }

    .fsx-muted {
      color: var(--fs-text-secondary);
    }

    .fsx-note {
      margin: 0;
      padding: 12px 20px;
      font-size: 13px;
      color: var(--fs-text-secondary);
      border-top: 1px solid var(--fs-border-light);
      background: var(--fs-surface-secondary);
    }

    /* List toolbar */
    .fsx-toolbar {
      display: flex;
      align-items: center;
      gap: 12px 16px;
      flex-wrap: wrap;
      padding: 16px 20px;
    }

    .fsx-search {
      position: relative;
      flex: 1 1 260px;
      max-width: 360px;
      margin: 0;
    }

    .fsx-search i {
      position: absolute;
      left: 10px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--fs-text-muted);
      font-size: 17px;
      pointer-events: none;
    }

    .fsx-search input {
      width: 100%;
      height: 36px;
      padding: 0 12px 0 34px;
      font-size: 14px;
      border: 1px solid var(--fs-border);
      border-radius: var(--fs-radius-sm);
      background: var(--fs-surface);
      color: var(--fs-text-primary);
      transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .fsx-search input:focus {
      outline: none;
      border-color: var(--fs-primary);
      box-shadow: 0 0 0 3px var(--fs-primary-soft);
    }

    .fsx-clear {
      font-size: 13px;
      color: var(--fs-text-secondary);
    }

    .fsx-total {
      margin-left: auto;
      font-size: 13px;
      color: var(--fs-text-muted);
      font-feature-settings: var(--fsx-num);
    }

    .fsx-actions {
      text-align: right;
      width: 1%;
    }

    .fsx-icon-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      border: 0;
      border-radius: 6px;
      background: transparent;
      color: var(--fs-text-secondary);
      font-size: 17px;
      cursor: pointer;
      transition: background-color 150ms ease, color 150ms ease;
    }

    .fsx-icon-btn:hover {
      background: var(--fs-primary-soft);
      color: var(--fs-primary);
    }

    .fsx-icon-btn.is-danger:hover {
      background: var(--fs-danger-soft);
      color: var(--fs-danger);
    }

    .fsx-effect {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 13px;
    }

    .fsx-effect.is-up {
      color: #c2410c;
    }

    .fsx-effect.is-down {
      color: #087f5b;
    }

    .fsx-page .fs-pagination {
      padding: 12px 20px;
      border-top: 1px solid var(--fs-border-light);
    }

    .fsx-page .fs-pagination .pagination {
      margin: 0;
    }

    /* Empty states */
    .fsx-empty {
      padding: 40px 20px;
      text-align: center;
      white-space: normal;
    }

    .fsx-empty h2 {
      font-size: 16px;
      font-weight: 600;
      margin: 0 0 6px;
      color: var(--fs-text-primary);
    }

    .fsx-empty p {
      margin: 0 auto 16px;
      max-width: 46ch;
      font-size: 14px;
      color: var(--fs-text-secondary);
    }

    .fsx-page :is(button, a, input):focus-visible {
      outline: 2px solid var(--fs-primary);
      outline-offset: 2px;
    }

    @media (max-width: 575.98px) {
      .fsx-head-actions {
        width: 100%;
      }

      .fsx-head-actions .btn {
        flex: 1;
        justify-content: center;
      }

      .fsx-termbar,
      .fsx-toolbar {
        padding: 12px 16px;
      }

      .fsx-grid th,
      .fsx-grid td {
        padding: 9px 12px;
      }

      .fsx-total {
        margin-left: 0;
      }
    }

    /* Motion: one strong ease-out curve, transform/opacity only */
    .fsx-page {
      --fsx-ease-out: cubic-bezier(0.23, 1, 0.32, 1);
      --fsx-ease-in-out: cubic-bezier(0.77, 0, 0.175, 1);
    }

    .fsx-page :is(.fsx-term, .fsx-add, .fsx-icon-btn, .fsx-parts, button.fsx-amount, .fs-tab) {
      transition-property: color, background-color, border-color, box-shadow, transform;
      transition-duration: 150ms;
      transition-timing-function: ease;
    }

    .fsx-head-actions .btn,
    .fs-modal .fs-btn {
      transition: color 150ms ease, background-color 150ms ease, border-color 150ms ease, box-shadow 150ms ease, transform 160ms var(--fsx-ease-out, ease-out);
    }

    .fsx-page :is(.fsx-term, .fsx-add, .fsx-icon-btn, .fsx-parts, button.fsx-amount, .fs-tab, .fsx-head-actions .btn):active,
    .fs-modal .fs-btn:active {
      transform: scale(0.97);
    }

    /* Sliding term thumb and tab ink, placed by JS */
    .fsx-terms,
    .fsx-tabs {
      position: relative;
    }

    .fsx-term {
      position: relative;
      z-index: 1;
    }

    .fsx-term-thumb,
    .fsx-tabs-ink {
      position: absolute;
      left: 0;
      pointer-events: none;
      will-change: transform, width;
    }

    .fsx-term-thumb {
      top: 3px;
      bottom: 3px;
      border-radius: 6px;
      background: var(--fs-surface);
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.08), 0 0 0 1px var(--fs-border);
    }

    .fsx-tabs-ink {
      bottom: 0;
      height: 2px;
      border-radius: 2px 2px 0 0;
      background: var(--fs-primary);
    }

    .fsx-terms.has-thumb .fsx-term.is-active {
      background: transparent;
      box-shadow: none;
    }

    .fsx-tabs.has-ink .fs-tab.active {
      border-bottom-color: transparent;
    }

    .is-gliding > .fsx-term-thumb,
    .is-gliding > .fsx-tabs-ink {
      transition: transform 260ms var(--fsx-ease-in-out), width 260ms var(--fsx-ease-in-out);
    }

    /* New content settles in rather than snapping */
    .fsx-page .fs-tab-content.active,
    .fsx-term-panel:not([hidden]) {
      animation: fsx-enter 220ms var(--fsx-ease-out) both;
    }

    @keyframes fsx-enter {
      from {
        opacity: 0;
        transform: translateY(4px);
      }
    }

    /* Modals scale up from just below full size; exit is quicker than entry */
    .fs-modal.fade .modal-dialog {
      opacity: 0;
      transform: scale(0.96);
      transition: transform 150ms ease-out, opacity 150ms ease-out;
    }

    .fs-modal.show .modal-dialog {
      opacity: 1;
      transform: none;
      transition-duration: 240ms;
      transition-timing-function: cubic-bezier(0.23, 1, 0.32, 1);
    }

    /* Touch: no sticky hover tints; show the edit cue that hover would reveal */
    @media (hover: none) {
      .fsx-grid tbody tr:hover > * {
        background: transparent;
      }

      .fsx-grid:not(.fsx-list) > tbody > tr:hover > :first-child {
        background: var(--fsx-sticky, var(--fs-surface));
      }

      button.fsx-amount:hover {
        background: none;
        color: var(--fs-text-primary);
      }

      button.fsx-amount i {
        opacity: 0.45;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      .fsx-page *:not(.fsx-term-thumb):not(.fsx-tabs-ink),
      .fs-modal .modal-dialog,
      .fs-modal .fs-btn {
        transform: none !important;
        transition-property: color, background-color, border-color, opacity !important;
      }

      .is-gliding > .fsx-term-thumb,
      .is-gliding > .fsx-tabs-ink {
        transition: none;
      }

      .fsx-page .fs-tab-content.active,
      .fsx-term-panel:not([hidden]) {
        animation-name: fsx-fade;
      }

      @keyframes fsx-fade {
        from {
          opacity: 0;
        }
      }
    }

    /* ── Structures list: year → term accordions ─────────────────── */
    .fsx-fold { display: inline-flex; gap: 6px; }
    .fsx-fold-btn {
      display: inline-flex; align-items: center; gap: 6px;
      height: 34px; padding: 0 14px; border-radius: 999px;
      border: 1px solid var(--fs-border); background: var(--fs-surface);
      color: var(--fs-text-secondary); font-size: 13px; font-weight: 500;
      transition: background-color .15s ease, color .15s ease, transform .16s var(--fsx-ease-out);
    }
    .fsx-fold-btn:hover { background: rgba(var(--brand-500-rgb),.09); color: var(--brand-700); border-color: rgba(var(--brand-500-rgb),.25); }
    .fsx-fold-btn:active { transform: scale(.97); }
    .fsx-fold-btn i { font-size: 16px; }

    .fsx-years { display: flex; flex-direction: column; gap: 16px; padding: 4px 20px 20px; }
    .fsx-year {
      border: 1px solid var(--fs-border); border-radius: 20px;
      background: var(--fs-surface-secondary); overflow: hidden;
    }
    .fsx-year > summary, .fsx-tgroup > summary { list-style: none; cursor: pointer; }
    .fsx-year > summary::-webkit-details-marker, .fsx-tgroup > summary::-webkit-details-marker { display: none; }
    .fsx-chev {
      flex: none; display: grid; place-items: center; width: 28px; height: 28px; border-radius: 999px;
      font-size: 20px; color: var(--fs-text-muted); background: var(--fs-surface);
      border: 1px solid var(--fs-border);
      transition: transform .25s var(--fsx-ease-out), color .15s ease, background-color .15s ease;
    }
    details[open] > summary > .fsx-chev { transform: rotate(90deg); color: var(--brand-text); }

    .fsx-year-head {
      display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
      padding: 18px 22px;
    }
    .fsx-year-head:hover .fsx-chev { background: rgba(var(--brand-500-rgb),.09); color: var(--brand-text); }
    .fsx-year-label {
      font-size: 22px; font-weight: 700; letter-spacing: -.02em; color: var(--fs-text-primary);
      font-feature-settings: var(--fsx-num);
    }
    .fsx-year-meta { display: inline-flex; align-items: center; gap: 10px; color: var(--fs-text-secondary); font-size: 13px; }
    .fsx-year-meta b { color: var(--fs-text-primary); font-weight: 600; }
    .fsx-year-terms { margin-left: auto; display: inline-flex; gap: 6px; flex-wrap: wrap; }
    .fsx-year-chip {
      padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 500;
      color: var(--fs-text-secondary); background: var(--fs-surface); border: 1px solid var(--fs-border);
    }
    .fsx-year-chip.is-now { color: #087f5b; background: var(--fs-success-soft); border-color: transparent; }

    .fsx-pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap;
      color: var(--brand-ink); background: linear-gradient(115deg,#4C8DFF,var(--brand-500),#8B5CF6);
      box-shadow: 0 6px 14px -8px rgba(var(--brand-500-rgb),.7);
    }
    .fsx-pill.is-live { background: var(--fs-success-soft); color: #087f5b; box-shadow: none; vertical-align: 2px; margin-left: 6px; }
    .fsx-live-dot { width: 6px; height: 6px; border-radius: 50%; background: #12b886; box-shadow: 0 0 0 3px rgba(18,184,134,.2); }

    .fsx-year-body { display: flex; flex-direction: column; gap: 12px; padding: 2px 18px 18px; }
    .fsx-tgroup {
      border: 1px solid var(--fs-border); border-radius: 16px;
      background: var(--fs-surface); overflow: hidden;
      transition: box-shadow .2s ease, border-color .2s ease;
    }
    .fsx-tgroup[open] { box-shadow: 0 12px 28px -20px rgba(var(--brand-700-rgb),.45); }
    .fsx-tgroup.is-current { border-color: rgba(18,184,134,.35); }
    .fsx-tgroup.is-current::before {
      content: ""; display: block; height: 3px;
      background: linear-gradient(90deg,#12b886,#38d9a9);
    }
    .fsx-tgroup-head { display: flex; align-items: center; gap: 14px; padding: 16px 20px; flex-wrap: wrap; }
    .fsx-tgroup-head:hover .fsx-chev { background: rgba(var(--brand-500-rgb),.09); color: var(--brand-text); }
    .fsx-tgroup-title { display: flex; flex-direction: column; gap: 2px; min-width: 170px; }
    .fsx-tgroup-title strong { font-size: 15px; font-weight: 600; color: var(--fs-text-primary); }
    .fsx-tgroup-title > span { font-size: 12.5px; color: var(--fs-text-muted); }
    .fsx-tgroup-stats { display: flex; gap: 26px; margin: 0 0 0 auto; flex-wrap: wrap; }
    .fsx-tgroup-stats > div { display: flex; flex-direction: column; gap: 2px; }
    .fsx-tgroup-stats dt {
      font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: .06em;
      color: var(--fs-text-muted);
    }
    .fsx-tgroup-stats dd { margin: 0; font-weight: 600; color: var(--fs-text-primary); font-feature-settings: var(--fsx-num); display: flex; gap: 6px; align-items: center; }
    .fsx-range-sep { color: var(--fs-text-muted); margin: 0 3px; font-weight: 400; }

    .fsx-chg {
      display: inline-flex; align-items: center; gap: 2px;
      padding: 1px 8px; border-radius: 999px; font-size: 12px; font-weight: 600;
      font-feature-settings: var(--fsx-num); white-space: nowrap;
    }
    .fsx-chg i { font-size: 14px; }
    .fsx-chg.is-up { color: #c2410c; background: rgba(234,88,12,.1); }
    .fsx-chg.is-down { color: #087f5b; background: rgba(18,184,134,.12); }
    .fsx-chg.is-new { color: var(--brand-700); background: rgba(var(--brand-500-rgb),.1); }
    .fsx-chg.is-same { color: var(--fs-text-secondary); background: var(--fs-surface-tertiary); }
    .fsx-chg.is-warn { color: #B45309; background: rgba(245,158,11,.12); }
    .fsx-chg.is-warn i { font-size: 13px; }

    .fsx-tgroup .fsx-grid-wrap { border-top: 1px solid var(--fs-border); border-radius: 0; margin: 0; }
    .fsx-tgroup .fsx-grid tbody tr[hidden] { display: none; }
    .fsx-tgroup .fsx-grid th, .fsx-tgroup .fsx-grid td { padding-top: 12px; padding-bottom: 12px; }
    .fsx-tgroup .fsx-grid tr > :first-child { padding-left: 20px; }
    .fsx-tgroup .fsx-grid tr > :last-child { padding-right: 20px; }

    .fsx-tgroup[open] .fsx-grid-wrap { animation: fsx-reveal .28s var(--fsx-ease-out); }

    /* ── All structures: class bands with Day / Boarding cards per term ── */
    .fsx-cbands {
      display: flex; flex-direction: column; gap: 12px;
      padding: 16px 20px 20px; border-top: 1px solid var(--fs-border);
    }
    .fsx-cband {
      border: 1px solid var(--fs-border); border-radius: 16px;
      background: var(--fs-surface); overflow: hidden;
    }
    .fsx-cband-head {
      display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
      padding: 10px 16px; background: var(--fs-surface-secondary);
      border-bottom: 1px solid var(--fs-border-light);
    }
    .fsx-cband-head .fsx-band-icon { width: 32px; height: 32px; border-radius: 10px; font-size: 17px; }
    .fsx-cband-head h4 { margin: 0; font-size: 14px; font-weight: 650; color: var(--fs-text-primary); letter-spacing: -.01em; }
    .fsx-cband-meta {
      margin-left: auto; font-size: 12.5px; color: var(--fs-text-muted);
      font-feature-settings: var(--fsx-num); white-space: nowrap;
    }
    .fsx-crows { list-style: none; margin: 0; padding: 0; }
    .fsx-crow {
      display: grid; grid-template-columns: 112px minmax(0, 1fr); gap: 14px; align-items: start;
      padding: 12px 16px;
    }
    .fsx-crow + .fsx-crow { border-top: 1px solid var(--fs-border-light); }
    .fsx-crow-class { display: flex; flex-direction: column; align-items: flex-start; gap: 6px; padding-top: 6px; }
    .fsx-crow-gap {
      display: inline-flex; align-items: center; gap: 3px; font-size: 11.5px; font-weight: 600;
      color: #6D28D9; font-feature-settings: var(--fsx-num); white-space: nowrap;
    }
    .fsx-crow-gap i { font-size: 13px; }
    .fsx-ctiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(208px, 1fr)); gap: 10px; }
    .fsx-ctile {
      --tint: 76,141,255;
      display: flex; flex-direction: column; gap: 6px; min-width: 0;
      padding: 10px 12px 8px 14px; border-radius: 12px;
      background: rgba(var(--tint), .05); border: 1px solid rgba(var(--tint), .16);
      box-shadow: inset 3px 0 0 rgba(var(--tint), .7);
      transition: border-color .15s ease, background-color .15s ease;
    }
    .fsx-ctile.is-boarding { --tint: 139,92,246; }
    .fsx-ctile:hover { border-color: rgba(var(--tint), .38); background: rgba(var(--tint), .08); }
    .fsx-ctile-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; min-height: 22px; }
    .fsx-ctile-type {
      display: inline-flex; align-items: center; gap: 5px; min-width: 0;
      font-size: 11px; font-weight: 650; text-transform: uppercase; letter-spacing: .06em;
      color: var(--fs-text-secondary);
    }
    .fsx-ctile-type i { font-size: 15px; color: rgb(var(--tint)); }
    .fsx-ctile-type .fsx-seg { text-transform: none; letter-spacing: 0; }
    .fsx-ctile .fsx-chg { font-size: 11.5px; line-height: 20px; padding: 0 7px; white-space: nowrap; }
    .fsx-ctile-amt { display: flex; align-items: baseline; gap: 5px; }
    .fsx-ctile-cur { font-size: 11px; font-weight: 600; color: var(--fs-text-muted); }
    .fsx-ctile .fsx-amount { font-size: 18px; font-weight: 700; letter-spacing: -.01em; color: var(--fs-text-primary); }
    .fsx-ctile-foot {
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
      padding-top: 6px; border-top: 1px dashed rgba(var(--tint), .2);
      font-size: 11.5px; color: var(--fs-text-muted);
    }
    .fsx-ctile-acts { display: inline-flex; align-items: center; gap: 4px; }
    .fsx-ctile .fsx-icon-btn { width: 28px; height: 28px; font-size: 15px; }
    .fsx-ctile .fsx-parts { background: transparent; }
    .fsx-cband[hidden], .fsx-crow[hidden], .fsx-ctile[hidden] { display: none; }
    .fsx-tgroup[open] .fsx-cbands { animation: fsx-reveal .28s var(--fsx-ease-out); }
    @keyframes fsx-reveal { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }

    .fsx-nomatch { margin-top: 14px; }

    @media (max-width: 767.98px) {
      .fsx-years { padding: 2px 12px 14px; gap: 12px; }
      .fsx-year-head { padding: 14px 16px; gap: 10px; }
      .fsx-tgroup-head { padding: 14px; gap: 10px; }
      .fsx-year-terms { display: none; }
      .fsx-year-body { padding: 0 10px 10px; gap: 10px; }
      .fsx-tgroup .fsx-grid tr > :first-child { padding-left: 14px; }
      .fsx-tgroup .fsx-grid tr > :last-child { padding-right: 14px; }
      .fsx-tgroup-stats { margin-left: 42px; gap: 16px; width: 100%; }
      .fsx-cbands { padding: 10px 8px; gap: 10px; }
      .fsx-cband-head { padding: 10px 12px; }
      .fsx-cband-meta { margin-left: 42px; white-space: normal; }
      .fsx-crow { grid-template-columns: minmax(0, 1fr); gap: 8px; padding: 12px 10px; }
      .fsx-crow-class { flex-direction: row; align-items: center; justify-content: space-between; padding-top: 0; }
      .fsx-ctiles { grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 8px; }
      .fsx-ctile .fsx-amount { font-size: 16px; }
      .fsx-fold { width: 100%; }
      .fsx-fold-btn { flex: 1; justify-content: center; }
    }
    @media (prefers-reduced-motion: reduce) {
      .fsx-chev, .fsx-fold-btn { transition: none; }
      .fsx-tgroup[open] .fsx-grid-wrap { animation: none; }
      .fsx-tgroup[open] .fsx-cbands { animation: none; }
      .fsx-ctile { transition: none; }
    }

    /* ---------- Schedule: term rail, summary strip, grid ---------- */
    .fsx-terms {
      padding: 4px; gap: 4px; border-radius: 12px;
      box-shadow: inset 0 0 0 1px var(--fs-border-light);
    }
    .fsx-term {
      align-items: center; gap: 7px; padding: 8px 12px 8px 14px; border-radius: 9px;
      font-size: 13.5px;
    }
    .fsx-term-name { font-weight: 600; }
    .fsx-term-count {
      min-width: 22px; padding: 0 6px; border-radius: 999px; text-align: center;
      font-size: 11.5px; font-weight: 600; line-height: 19px;
      color: var(--fs-text-secondary); background: var(--fs-surface);
      font-feature-settings: var(--fsx-num);
      transition: background-color 150ms ease, color 150ms ease;
    }
    .fsx-term-dot {
      width: 7px; height: 7px; border-radius: 50%; background: #12b886;
      box-shadow: 0 0 0 3px rgba(18,184,134,.18);
    }
    .fsx-term-thumb {
      top: 4px; bottom: 4px; border-radius: 9px;
      background: linear-gradient(115deg,#4C8DFF,var(--brand-500),#8B5CF6);
      box-shadow: 0 8px 18px -10px rgba(var(--brand-rgb),.85), inset 0 1px 0 rgba(255,255,255,.22);
    }
    .fsx-term.is-active,
    html body[data-theme="dark"] .fsx-page .fsx-term.is-active {
      color: #fff;
      background: linear-gradient(115deg,#4C8DFF,var(--brand-500),#8B5CF6);
      box-shadow: 0 8px 18px -10px rgba(var(--brand-rgb),.85);
    }
    .fsx-terms.has-thumb .fsx-term.is-active,
    html body[data-theme="dark"] .fsx-page .fsx-terms.has-thumb .fsx-term.is-active { background: transparent; box-shadow: none; }
    .fsx-term.is-active .fsx-term-year { color: rgba(255,255,255,.78); }
    .fsx-term.is-active .fsx-term-count,
    html body[data-theme="dark"] .fsx-page .fsx-term.is-active .fsx-term-count { color: #fff; background: rgba(255,255,255,.22); }
    .fsx-term.is-active .fsx-term-dot { background: #A7F3D0; box-shadow: 0 0 0 3px rgba(255,255,255,.25); }

    .fsx-sum {
      margin: 0 20px 16px; padding: 18px 20px 20px;
      border: 1px solid var(--fs-border-light); border-radius: 18px;
      background:
        radial-gradient(120% 140% at 0% 0%, rgba(76,141,255,.10), transparent 55%),
        radial-gradient(90% 120% at 100% 0%, rgba(139,92,246,.09), transparent 60%);
    }
    .fsx-sum-head { display: flex; align-items: center; flex-wrap: wrap; gap: 8px 12px; margin-bottom: 16px; }
    .fsx-sum-title {
      margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -.02em;
      color: var(--fs-text-primary); font-feature-settings: var(--fsx-num);
    }
    .fsx-sum-title span { color: var(--fs-text-muted); font-weight: 500; }
    .fsx-review { display:inline-flex; align-items:center; gap:4px; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:600; background:#fdecea; color:#b42318; border:1px solid #f5c2bd; }
  .fsx-review-form { display:inline; margin:0; }
  .fsx-review-btn { border:1px solid #d0d5dd; background:#fff; color:#344054; border-radius:999px; padding:2px 10px; font-size:12px; font-weight:600; cursor:pointer; }
  .fsx-review-btn:hover { background:#f2f4f7; }
  .fsx-draft { display:inline-flex; align-items:center; gap:4px; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:600; background:#fffaeb; color:#93370d; border:1px solid #fedf89; }
  .fsx-bills-on { font-size:12px; color:#667085; }
  .fsx-state {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;
      color: var(--fs-text-secondary); background: var(--fs-surface-tertiary);
    }
    .fsx-state.is-current { color: #087f5b; background: var(--fs-success-soft); }
    .fsx-state.is-upcoming { color: var(--brand-700); background: rgba(var(--brand-500-rgb),.1); }
    .fsx-sum-dates {
      margin-left: auto; display: inline-flex; align-items: center; gap: 6px;
      font-size: 13px; color: var(--fs-text-secondary); font-feature-settings: var(--fsx-num);
    }
    .fsx-sum-dates i { font-size: 16px; color: var(--fs-text-muted); }

    .fsx-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin: 0; }
    .fsx-kpi {
      display: flex; flex-direction: column; gap: 6px; min-width: 0;
      padding: 14px 16px; border-radius: 14px;
      background: var(--fs-surface); border: 1px solid var(--fs-border-light);
      box-shadow: 0 1px 2px rgba(16,24,40,.04);
    }
    .fsx-kpi dt {
      display: flex; align-items: center; gap: 8px;
      font-size: 12px; font-weight: 500; color: var(--fs-text-secondary);
    }
    .fsx-kpi dt i {
      display: grid; place-items: center; width: 24px; height: 24px; border-radius: 7px;
      font-size: 14px; color: var(--brand-text); background: rgba(var(--brand-500-rgb),.1);
    }
    .fsx-kpi dd {
      margin: 0; display: flex; align-items: baseline; flex-wrap: wrap; gap: 0 6px;
      font-size: 20px; font-weight: 700; letter-spacing: -.02em; line-height: 1.25;
      color: var(--fs-text-primary); font-feature-settings: var(--fsx-num);
    }
    .fsx-kpi dd small { font-size: 12.5px; font-weight: 500; letter-spacing: 0; color: var(--fs-text-muted); }
    .fsx-kpi dd.is-empty { color: var(--fs-text-muted); }
    .fsx-kpi p { margin: 0; font-size: 12px; color: var(--fs-text-muted); }
    .fsx-meter { height: 6px; border-radius: 999px; background: var(--fs-surface-tertiary); overflow: hidden; margin-top: 2px; }
    .fsx-meter span {
      display: block; height: 100%; width: var(--w); border-radius: inherit;
      background: linear-gradient(90deg,#4C8DFF,var(--brand-500),#8B5CF6);
    }
    .fsx-moves { display: flex; flex-wrap: wrap; gap: 4px; }
    .fsx-moves span {
      display: inline-flex; align-items: center; gap: 1px;
      padding: 0 7px 0 4px; border-radius: 999px; font-size: 11.5px; font-weight: 600; line-height: 19px;
    }
    .fsx-moves i { font-size: 14px; }
    .fsx-moves .is-up { color: #c2410c; background: rgba(234,88,12,.1); }
    .fsx-moves .is-down { color: #087f5b; background: rgba(18,184,134,.12); }
    .fsx-moves .is-new { color: var(--brand-700); background: rgba(var(--brand-500-rgb),.1); }

    .fsx-term-panel > .fsx-grid-wrap { margin: 0 20px 4px; border: 1px solid var(--fs-border-light); border-radius: 16px; }
    .fsx-term-panel .fsx-grid tbody td,
    .fsx-term-panel .fsx-grid tbody th { padding-top: 12px; padding-bottom: 12px; vertical-align: top; }
    .fsx-term-panel .fsx-grid:not(.fsx-list) .fsx-num { width: 210px; min-width: 170px; }
    .fsx-colh { display: inline-flex; align-items: center; gap: 6px; }
    .fsx-colh i { font-size: 16px; }
    .fsx-colh.is-day i { color: #2563EB; }
    .fsx-colh.is-boarding i { color: #7C3AED; }
    .fsx-lvl {
      display: inline-grid; place-items: center; min-width: 40px; height: 28px; padding: 0 10px;
      border-radius: 9px; font-size: 13px; font-weight: 700; letter-spacing: .01em;
      color: var(--brand-700); background: rgba(var(--brand-500-rgb),.08); border: 1px solid rgba(var(--brand-500-rgb),.16);
    }
    .fsx-term-panel .fsx-amount { font-size: 15px; }
    .fsx-mag {
      --mag: #4C8DFF;
      display: block; position: relative; width: 100%; max-width: 150px; height: 4px; margin: 8px 0 0 auto;
      border-radius: 999px; background: var(--fs-surface-tertiary); overflow: hidden;
    }
    .fsx-mag.is-boarding { --mag: #8B5CF6; }
    .fsx-mag > span { display: block; height: 100%; width: var(--w); border-radius: inherit; background: var(--mag); }
    .fsx-term-panel .fsx-delta {
      display: inline-flex; align-items: center; gap: 1px; margin-top: 7px;
      padding: 0 7px 0 3px; border-radius: 999px; font-weight: 600; line-height: 19px;
    }
    .fsx-term-panel .fsx-delta i { font-size: 14px; }
    .fsx-term-panel .fsx-delta.is-up { background: rgba(234,88,12,.1); }
    .fsx-term-panel .fsx-delta.is-down { background: rgba(18,184,134,.12); }
    .fsx-term-panel .fsx-dup { margin-top: 6px; }
    .fsx-term-panel .fsx-note { margin: 12px 20px 0; }
    .fsx-term-panel { padding-bottom: 20px; }

    /* ── Schedule: class bands with Day / Boarding tiles ─────────── */
    .fsx-bands { display: flex; flex-direction: column; gap: 14px; margin: 0 20px 4px; }
    .fsx-band {
      border: 1px solid var(--fs-border); border-radius: 18px;
      background: var(--fs-surface); overflow: hidden;
      box-shadow: 0 10px 26px -24px rgba(30,41,59,.5);
    }
    .fsx-band-head {
      display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
      padding: 14px 18px; background: var(--fs-surface-secondary);
      border-bottom: 1px solid var(--fs-border-light);
    }
    .fsx-band-icon {
      flex: none; display: grid; place-items: center; width: 38px; height: 38px; border-radius: 12px;
      font-size: 20px; color: var(--brand-text);
      background: linear-gradient(135deg, rgba(76,141,255,.14), rgba(139,92,246,.16));
    }
    .fsx-band-title h3 { margin: 0; font-size: 15px; font-weight: 650; color: var(--fs-text-primary); letter-spacing: -.01em; }
    .fsx-band-title p { margin: 1px 0 0; font-size: 12.5px; color: var(--fs-text-muted); }
    .fsx-band-stats { margin-left: auto; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .fsx-band-stat, .fsx-band-count {
      display: inline-flex; align-items: center; gap: 5px; height: 28px; padding: 0 11px;
      border-radius: 999px; font-size: 12.5px; white-space: nowrap;
    }
    .fsx-band-stat i { font-size: 15px; }
    .fsx-band-stat strong { font-weight: 650; font-feature-settings: var(--fsx-num); }
    .fsx-band-stat.is-day { color: #1D4ED8; background: rgba(76,141,255,.1); }
    .fsx-band-stat.is-boarding { color: #6D28D9; background: rgba(139,92,246,.1); }
    .fsx-band-count {
      font-weight: 600; color: var(--fs-text-secondary);
      background: var(--fs-surface); border: 1px solid var(--fs-border);
    }
    .fsx-band-count.is-full { color: #087f5b; background: var(--fs-success-soft); border-color: transparent; }

    .fsx-lane-heads, .fsx-row {
      display: grid; align-items: center; column-gap: 12px;
      grid-template-columns: 92px repeat(var(--cols), minmax(0, 1fr)) 128px;
    }
    .fsx-lane-heads {
      padding: 12px 18px 4px; font-size: 11px; font-weight: 600;
      text-transform: uppercase; letter-spacing: .06em; color: var(--fs-text-muted);
    }
    .fsx-lane-head { display: inline-flex; align-items: center; gap: 6px; padding-left: 2px; }
    .fsx-lane-head i { font-size: 15px; }
    .fsx-lane-head.is-day i { color: #2563EB; }
    .fsx-lane-head.is-boarding i { color: #7C3AED; }
    .fsx-lane-head.is-gap { justify-content: flex-end; }
    .fsx-lane-head .fsx-seg { text-transform: none; letter-spacing: 0; }

    .fsx-rows { list-style: none; margin: 0; padding: 4px 0 8px; }
    .fsx-row { padding: 6px 18px; }
    .fsx-row > .fsx-lvl { justify-self: start; }

    .fsx-fee {
      --tint: 76,141,255;
      display: flex; flex-direction: column; align-items: flex-end; justify-content: center;
      min-height: 62px; padding: 10px 14px; border-radius: 14px;
      background: rgba(var(--tint), .055); border: 1px solid rgba(var(--tint), .16);
      transition: border-color .15s ease, background-color .15s ease;
    }
    .fsx-fee.is-boarding { --tint: 139,92,246; }
    .fsx-fee:hover { border-color: rgba(var(--tint), .38); background: rgba(var(--tint), .085); }
    .fsx-fee.is-empty {
      align-items: center; background: transparent;
      border: 1px dashed var(--fs-border);
    }
    .fsx-fee .fsx-mag { max-width: 100%; margin-top: 9px; background: rgba(var(--tint), .12); }
    .fsx-fee .fsx-delta, .fsx-fee .fsx-dup { align-self: flex-end; }
    .fsx-fee-label {
      position: absolute; width: 1px; height: 1px; overflow: hidden;
      clip: rect(0 0 0 0); white-space: nowrap;
    }
    .fsx-gap { display: flex; flex-direction: column; align-items: flex-end; gap: 1px; text-align: right; }
    .fsx-gap-label { display: none; font-size: 11px; color: var(--fs-text-muted); }
    .fsx-gap strong {
      font-size: 13px; font-weight: 650; color: #6D28D9; font-feature-settings: var(--fsx-num);
      padding: 2px 9px; border-radius: 999px; background: rgba(139,92,246,.09);
    }

    @media (max-width: 575.98px) {
      .fsx-bands { margin: 0 12px 4px; gap: 12px; }
      .fsx-band-head { padding: 12px 14px; }
      .fsx-band-stats { margin-left: 0; width: 100%; }
      .fsx-lane-heads { display: none; }
      .fsx-row {
        grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 8px;
        padding: 12px 14px; border-top: 1px solid var(--fs-border-light);
      }
      .fsx-row:first-child { border-top: 0; }
      .fsx-row > .fsx-lvl { grid-column: 1 / -1; }
      .fsx-fee { align-items: flex-start; min-height: 0; padding: 10px 12px; }
      .fsx-fee .fsx-delta, .fsx-fee .fsx-dup { align-self: flex-start; }
      .fsx-fee-label {
        position: static; width: auto; height: auto; overflow: visible; clip: auto;
        display: inline-flex; align-items: center; gap: 4px; margin-bottom: 4px;
        font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em;
        color: var(--fs-text-muted);
      }
      .fsx-fee-label i { font-size: 14px; color: rgb(var(--tint)); }
      .fsx-gap { grid-column: 1 / -1; flex-direction: row; justify-content: space-between; align-items: center; }
      .fsx-gap-label { display: inline; }
    }

    @media (max-width: 991.98px) {
      .fsx-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
      .fsx-sum { margin: 0 12px 12px; padding: 14px; border-radius: 16px; }
      .fsx-sum-dates { margin-left: 0; width: 100%; }
      .fsx-kpis { gap: 8px; }
      .fsx-kpi { padding: 12px; }
      .fsx-kpi dd { font-size: 17px; }
      .fsx-term-panel > .fsx-grid-wrap { margin: 0 12px 4px; }
      .fsx-term-panel .fsx-grid:not(.fsx-list) .fsx-num { width: 150px; min-width: 130px; }
      .fsx-term-panel .fsx-note { margin: 10px 12px 0; }
    }

    /* ---------- Dark theme (scoped to the page; modals keep glass.css frost) ---------- */
    html body[data-theme="dark"] .fsx-page {
      --fs-primary: var(--brand-400); --fs-primary-soft: rgba(var(--brand-400-rgb),.16); --fs-primary-hover: var(--brand-300);
      --fs-success: #34D399; --fs-success-soft: rgba(52,211,153,.14);
      --fs-danger: #F87171; --fs-danger-soft: rgba(248,113,113,.14);
      --fs-warning: #FCD34D; --fs-warning-soft: rgba(250,178,25,.14);
      --fs-info: #60A5FA; --fs-info-soft: rgba(96,165,250,.14);
      --fs-purple: #A78BFA;
      --fs-text-primary: #E2E8F0; --fs-text-secondary: #94A3B8; --fs-text-muted: #7C8BA1;
      --fs-surface: #131B2C; --fs-surface-secondary: rgba(148,163,184,.06); --fs-surface-tertiary: rgba(148,163,184,.1);
      --fs-border: rgba(148,163,184,.18); --fs-border-light: rgba(148,163,184,.1);
      --card-fill: rgba(17,24,39,.72); --card-fill-cap: rgba(255,255,255,.04);
      --table-head: rgba(148,163,184,.06); --table-head-solid: #151D2E;
      --table-stripe: rgba(148,163,184,.03);
      --table-hover: rgba(var(--brand-400-rgb),.08); --table-active: rgba(var(--brand-400-rgb),.12); --table-line: rgba(148,163,184,.1);
      --fsx-sticky: rgb(15,21,34); --fsx-sticky-head: rgb(19,26,40);
    }
    html body[data-theme="dark"] .fsx-page .fsx-term-now,
    html body[data-theme="dark"] .fsx-page .fsx-year-chip.is-now,
    html body[data-theme="dark"] .fsx-page .fsx-pill.is-live { color: #6EE7B7; }
    html body[data-theme="dark"] .fsx-page .fsx-delta.is-up,
    html body[data-theme="dark"] .fsx-page .fsx-effect.is-up { color: #FDBA74; }
    html body[data-theme="dark"] .fsx-page .fsx-delta.is-down,
    html body[data-theme="dark"] .fsx-page .fsx-effect.is-down { color: #6EE7B7; }
    html body[data-theme="dark"] .fsx-page .fsx-chg.is-up { color: #FDBA74; background: rgba(251,146,60,.14); }
    html body[data-theme="dark"] .fsx-page .fsx-chg.is-down { color: #6EE7B7; background: rgba(52,211,153,.14); }
    html body[data-theme="dark"] .fsx-page .fsx-chg.is-new { color: var(--brand-300); background: rgba(var(--brand-400-rgb),.16); }
    html body[data-theme="dark"] .fsx-page .fsx-chg.is-warn { color: #FCD34D; background: rgba(251,191,36,.14); }
    html body[data-theme="dark"] .fsx-page .fsx-dup { color: #FCD34D; }
    html body[data-theme="dark"] .fsx-page .fsx-seg { color: #93C5FD; }
    html body[data-theme="dark"] .fsx-page .fsx-terms { background: rgba(148,163,184,.08); box-shadow: inset 0 0 0 1px rgba(148,163,184,.12); }
    html body[data-theme="dark"] .fsx-page .fsx-term-count { background: rgba(148,163,184,.14); }
    html body[data-theme="dark"] .fsx-page .fsx-state.is-current { color: #6EE7B7; }
    html body[data-theme="dark"] .fsx-page .fsx-state.is-upcoming { color: var(--brand-300); }
    html body[data-theme="dark"] .fsx-page .fsx-sum { background:
      radial-gradient(120% 140% at 0% 0%, rgba(var(--brand-500-rgb),.16), transparent 55%),
      radial-gradient(90% 120% at 100% 0%, rgba(139,92,246,.12), transparent 60%); }
    html body[data-theme="dark"] .fsx-page .fsx-kpi { background: rgba(15,21,34,.6); }
    html body[data-theme="dark"] .fsx-page .fsx-kpi dt i { color: var(--brand-300); background: rgba(var(--brand-400-rgb),.14); }
    html body[data-theme="dark"] .fsx-page .fsx-moves .is-up { color: #FDBA74; background: rgba(251,146,60,.14); }
    html body[data-theme="dark"] .fsx-page .fsx-moves .is-down { color: #6EE7B7; background: rgba(52,211,153,.14); }
    html body[data-theme="dark"] .fsx-page .fsx-moves .is-new { color: var(--brand-300); background: rgba(var(--brand-400-rgb),.16); }
    html body[data-theme="dark"] .fsx-page .fsx-lvl { color: var(--brand-200); background: rgba(var(--brand-400-rgb),.14); border-color: rgba(var(--brand-400-rgb),.22); }
    html body[data-theme="dark"] .fsx-page .fsx-colh.is-day i { color: #60A5FA; }
    html body[data-theme="dark"] .fsx-page .fsx-colh.is-boarding i { color: #A78BFA; }
    html body[data-theme="dark"] .fsx-page .fsx-mag { --mag: #60A5FA; background: rgba(148,163,184,.12); }
    html body[data-theme="dark"] .fsx-page .fsx-mag.is-boarding { --mag: #A78BFA; }
    html body[data-theme="dark"] .fsx-page .fsx-band { box-shadow: none; }
    html body[data-theme="dark"] .fsx-page .fsx-band-icon { color: var(--brand-300); background: linear-gradient(135deg, rgba(96,165,250,.16), rgba(167,139,250,.18)); }
    html body[data-theme="dark"] .fsx-page .fsx-band-stat.is-day { color: #93C5FD; background: rgba(96,165,250,.12); }
    html body[data-theme="dark"] .fsx-page .fsx-band-stat.is-boarding { color: #C4B5FD; background: rgba(167,139,250,.12); }
    html body[data-theme="dark"] .fsx-page .fsx-band-count.is-full { color: #6EE7B7; }
    html body[data-theme="dark"] .fsx-page .fsx-lane-head.is-day i { color: #60A5FA; }
    html body[data-theme="dark"] .fsx-page .fsx-lane-head.is-boarding i { color: #A78BFA; }
    html body[data-theme="dark"] .fsx-page .fsx-fee { --tint: 96,165,250; }
    html body[data-theme="dark"] .fsx-page .fsx-fee.is-boarding { --tint: 167,139,250; }
    html body[data-theme="dark"] .fsx-page .fsx-ctile { --tint: 96,165,250; }
    html body[data-theme="dark"] .fsx-page .fsx-ctile.is-boarding { --tint: 167,139,250; }
    html body[data-theme="dark"] .fsx-page .fsx-crow-gap { color: #C4B5FD; }
    html body[data-theme="dark"] .fsx-page .fsx-gap strong { color: #C4B5FD; background: rgba(167,139,250,.12); }
    html body[data-theme="dark"] .fsx-page .fsx-delta.is-up { background: rgba(251,146,60,.14); }
    html body[data-theme="dark"] .fsx-page .fsx-delta.is-down { background: rgba(52,211,153,.14); }
    html body[data-theme="dark"] .fsx-page details[open] > summary > .fsx-chev,
    html body[data-theme="dark"] .fsx-page .fsx-year-head:hover .fsx-chev,
    html body[data-theme="dark"] .fsx-page .fsx-tgroup-head:hover .fsx-chev { color: var(--brand-300); }
    html body[data-theme="dark"] .fsx-page .fsx-year-head:hover .fsx-chev,
    html body[data-theme="dark"] .fsx-page .fsx-tgroup-head:hover .fsx-chev,
    html body[data-theme="dark"] .fsx-page .fsx-fold-btn:hover { background: rgba(var(--brand-400-rgb),.14); }
    html body[data-theme="dark"] .fsx-page .fsx-fold-btn:hover { color: var(--brand-200); border-color: rgba(var(--brand-400-rgb),.35); }
    html body[data-theme="dark"] .fsx-page .fsx-tgroup[open] { box-shadow: 0 16px 32px -22px rgba(0,0,0,.8); }
    html body[data-theme="dark"] .fsx-page .fsx-tgroup.is-current { border-color: rgba(52,211,153,.35); }
    html body[data-theme="dark"] .fsx-page .fsx-live-dot { background: #34D399; box-shadow: 0 0 0 3px rgba(52,211,153,.22); }
    html body[data-theme="dark"] .fsx-page .breadcrumb-item a { color: var(--brand-300); }
    html body[data-theme="dark"] .fsx-page .breadcrumb-item.active,
    html body[data-theme="dark"] .fsx-page .breadcrumb-item + .breadcrumb-item::before { color: #94A3B8; }
  </style>
@endsection

@section('content')
  @php
    $canCreate = auth()->user()->can('create fee structures');
    $canEdit = auth()->user()->can('edit fee structures');
    $isAdmin = auth()->user()->hasRole('admin') || auth()->user()->hasRole('super-admin');

    // Schedule grid: one column per section (and segment, for USE/UPOLET schools), one row per class
    $segmentOf = fn($s) => $s->scholar_segment ?: 'Default';
    $scheduleColumns = $scheduleStructures
      ->map(fn($s) => ['type' => $s->scholar_type, 'segment' => $segmentOf($s)])
      ->unique(fn($c) => $c['type'] . '|' . $c['segment'])
      ->sortBy(fn($c) => ($c['type'] === 'day' ? '0' : '1') . $c['segment'])
      ->values();
    if ($scheduleColumns->isEmpty()) {
      $scheduleColumns = collect([['type' => 'day', 'segment' => 'Default'], ['type' => 'boarding', 'segment' => 'Default']]);
    }
    $scheduleLevels = collect($distinctLevels)->merge($scheduleStructures->pluck('class_level'))
      ->filter(fn($l) => isset($levelMappings[$l]))
      ->map(fn($l) => (int) $l)->unique()->sort()->values();
    $scheduleCells = $scheduleStructures->groupBy(fn($s) => $s->term_id . '|' . $s->class_level . '|' . $s->scholar_type . '|' . $segmentOf($s));
    $scheduleCounts = $scheduleStructures->countBy('term_id');
    // Bands of classes by school section, shown as separate cards under each term
    $scheduleGroups = collect([
      ['key' => 'nursery', 'name' => 'Nursery', 'icon' => 'bx-happy', 'levels' => [1, 2, 3]],
      ['key' => 'lower', 'name' => 'Lower primary', 'icon' => 'bx-book-open', 'levels' => [4, 5, 6]],
      ['key' => 'upper', 'name' => 'Upper primary', 'icon' => 'bx-book-reader', 'levels' => [7, 8, 9, 10]],
      ['key' => 'olevel', 'name' => 'O-Level', 'icon' => 'bx-library', 'levels' => [11, 12, 13, 14]],
      ['key' => 'alevel', 'name' => 'A-Level', 'icon' => 'bx-award', 'levels' => [15, 16]],
      ['key' => 'tertiary', 'name' => 'Tertiary', 'icon' => 'bx-buildings', 'levels' => [17, 18, 19, 20]],
    ])->map(function ($g) use ($scheduleLevels) {
      $g['levels'] = $scheduleLevels->filter(fn($l) => in_array($l, $g['levels'], true))->values();
      return $g;
    })->filter(fn($g) => $g['levels']->isNotEmpty())->values();
    $selectedTermId = $currentTerm?->id ?? $scheduleTerms->last()?->id;

    $sortUrl = fn($field) => route('feesStructures.index', array_merge(request()->except('page'), [
      'sort_field' => $field,
      'sort_order' => ($sort_field === $field && $sort_order === 'asc') ? 'desc' : 'asc',
    ]));
    $sortIcon = fn($field) => $sort_field === $field ? ($sort_order === 'asc' ? 'bx-chevron-up' : 'bx-chevron-down') : 'bx-sort-alt-2';

    $adjustmentCount = count($feesAdjustments['increaseFees'] ?? []) + count($feesAdjustments['decreaseFees'] ?? []);
  @endphp

  <div class="container-xxl flex-grow-1 container-p-y fsx-page">
  <div class="sp-page fsx-hub">

    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('school-partials') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('fees.index') }}">Fees</a></li>
        <li class="breadcrumb-item active" aria-current="page">Fees structures</li>
      </ol>
    </nav>

    <x-sp.page-header eyebrow="Fees" title="Fees structures">
      <p class="sp-lede">
          What each class pays per term, for day and boarding scholars{{ $scheduleColumns->contains(fn($c) => $c['segment'] !== 'Default') ? ', with separate USE and UPOLET rates' : '' }}.
          @if($currentTerm)
            Current term: <strong>{{ $currentTerm->type }} {{ $currentTerm->academic_year }}</strong>.
          @endif
      </p>
      <x-slot:actions>
        <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#createFeeModal">
          <i class="bx bx-adjust" aria-hidden="true"></i> New adjustment
        </button>
        @if($canCreate)
          <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#createFeesStructureModal">
            <i class="bx bx-plus" aria-hidden="true"></i> New structure
          </button>
        @endif
      </x-slot:actions>
    </x-sp.page-header>


    <section class="fsx-card">
      <div class="fs-tabs fsx-tabs" role="tablist">
        <button class="fs-tab active" data-tab="schedule" role="tab">
          Schedule
        </button>
        <button class="fs-tab" data-tab="list" role="tab">
          All structures <span class="fsx-count">{{ $scheduleStructures->count() }}</span>
        </button>
        <button class="fs-tab" data-tab="adjustments" role="tab">
          Adjustments <span class="fsx-count">{{ $adjustmentCount }}</span>
        </button>
      </div>

      {{-- Schedule: class x section grid for one term --}}
      <div class="fs-tab-content active" id="tab-schedule" role="tabpanel">
        @if($scheduleTerms->isEmpty())
          <div class="fsx-empty">
            <h2>No current term yet</h2>
            <p>Fees structures belong to a term. Mark a term as current, then come back to set what each class pays.</p>
            <a href="{{ route('terms.index') }}" class="sp-button sp-go">Go to terms</a>
          </div>
        @else
          <div class="fsx-termbar">
            <div class="fsx-terms" role="tablist" aria-label="Term">
              @foreach($scheduleTerms as $term)
                <button type="button"
                        class="fsx-term {{ $term->id === $selectedTermId ? 'is-active' : '' }}"
                        data-term="{{ $term->id }}"
                        role="tab"
                        aria-selected="{{ $term->id === $selectedTermId ? 'true' : 'false' }}">
                  @if($term->is_current)
                    <span class="fsx-term-dot" aria-hidden="true"></span>
                  @endif
                  <span class="fsx-term-name">{{ $term->type }}</span>
                  <span class="fsx-term-year">{{ $term->academic_year }}</span>
                  <span class="fsx-term-count" title="{{ $scheduleCounts[$term->id] ?? 0 }} structures">{{ $scheduleCounts[$term->id] ?? 0 }}</span>
                  @if($term->is_current)
                    <span class="visually-hidden">(current)</span>
                  @endif
                </button>
              @endforeach
            </div>
            <p class="fsx-legend">Amounts in UGX per term. Change is against the term before.</p>
          </div>

          @foreach($scheduleTerms as $index => $term)
            @php
              $previousTerm = $index > 0 ? $scheduleTerms[$index - 1] : null;
              // The current term, or a later term of this or next academic year
              $termIsOpen = $canCreate && ($term->is_current
                || (in_array($term->id, $editableTermIds ?? [], true) && !($term->end_date && $term->end_date->isPast())));
              $termNeedsReview = (int) ($reviewCounts[$term->id] ?? 0);
              $termCount = $scheduleCounts[$term->id] ?? 0;

              // Summary numbers for the strip above the grid
              $cellKey = fn($t, $l, $c) => $t . '|' . $l . '|' . $c['type'] . '|' . $c['segment'];
              $termTotal = $scheduleLevels->count() * $scheduleColumns->count();
              $termAmounts = collect();
              $byType = ['day' => collect(), 'boarding' => collect()];
              $moves = ['up' => 0, 'down' => 0, 'new' => 0];
              foreach ($scheduleLevels as $lv) {
                foreach ($scheduleColumns as $col) {
                  $cur = ($scheduleCells[$cellKey($term->id, $lv, $col)] ?? collect())->first();
                  if (!$cur) continue;
                  $termAmounts->push($cur->amount);
                  if (isset($byType[$col['type']])) $byType[$col['type']]->push($cur->amount);
                  if ($previousTerm) {
                    $old = ($scheduleCells[$cellKey($previousTerm->id, $lv, $col)] ?? collect())->first();
                    if (!$old) $moves['new']++;
                    elseif ($cur->amount > $old->amount) $moves['up']++;
                    elseif ($cur->amount < $old->amount) $moves['down']++;
                  }
                }
              }
              $termPriced = $termAmounts->count();
              $termMax = max(1, (float) $termAmounts->max());
              $coverage = $termTotal > 0 ? round($termPriced / $termTotal * 100) : 0;
              $premium = ($byType['day']->isNotEmpty() && $byType['boarding']->isNotEmpty())
                ? $byType['boarding']->avg() - $byType['day']->avg() : null;
              $changed = $moves['up'] + $moves['down'];
              $termState = $term->is_current ? 'current'
                : (($term->end_date && $term->end_date->isPast()) ? 'past' : 'upcoming');
            @endphp
            <div class="fsx-term-panel" data-term-panel="{{ $term->id }}" @if($term->id !== $selectedTermId) hidden @endif>
              <section class="fsx-sum" aria-label="{{ $term->type }} {{ $term->academic_year }} summary">
                <div class="fsx-sum-head">
                  <h2 class="fsx-sum-title">
                    {{ $term->type }} <span>{{ $term->academic_year }}</span>
                  </h2>
                  <span class="fsx-state is-{{ $termState }}">
                    @if($termState === 'current')<span class="fsx-live-dot"></span>@endif
                    {{ ucfirst($termState) }}
                  </span>
                  @php
                    $termBilled = \App\Models\FeesStructure::termIsBilled($term);
                    $termUnconfirmed = (int) ($unconfirmedCounts[$term->id] ?? 0);
                    $termBillsOn = $termBilled ? null : \App\Models\FeesStructure::billingDateFor($term);
                    $termName = $term->type . ' ' . $term->academic_year;
                    $confirmMsg = 'Confirm all ' . $termUnconfirmed . ' fees for ' . $termName . '?';
                    if ($previousTerm) {
                      $same = max(0, $termPriced - $moves['up'] - $moves['down'] - $moves['new']);
                      $confirmMsg .= "\n\nCompared with {$previousTerm->type} {$previousTerm->academic_year}: "
                        . "{$moves['up']} raised, {$moves['down']} lowered, {$same} unchanged"
                        . ($moves['new'] ? ", {$moves['new']} new" : '') . '.';
                    }
                    $confirmMsg .= "\n\nConfirmed fees are locked. After this, a change needs an admin to reopen the fee, or a fee adjustment.";
                  @endphp
                  @if($termBilled && $termNeedsReview)
                    <span class="fsx-review" title="Students were billed at these amounts before anyone confirmed them. Use a fee adjustment if any are wrong.">
                      <i class="bx bx-error-circle"></i> {{ $termNeedsReview }} billed unconfirmed
                    </span>
                  @elseif(!$termBilled && $termUnconfirmed)
                    @if($termNeedsReview)
                      <span class="fsx-draft" title="Copied from the term before. Change them as often as you need, then confirm them.">
                        <i class="bx bx-edit-alt"></i> {{ $termNeedsReview }} {{ \Illuminate\Support\Str::plural('draft', $termNeedsReview) }}
                      </span>
                    @endif
                    @can('edit fee structures')
                      <form method="POST" action="{{ route('feesStructures.mark-reviewed') }}" class="fsx-review-form"
                            data-msg="{{ $confirmMsg }}" onsubmit="return confirm(this.dataset.msg);">
                        @csrf
                        <input type="hidden" name="term_id" value="{{ $term->id }}">
                        <button type="submit" class="fsx-review-btn"><i class="bx bx-check"></i> Confirm fees</button>
                      </form>
                    @endcan
                    @if($termBillsOn)
                      <span class="fsx-bills-on" title="The term job bills students for {{ $termName }} on this date, at whatever amounts are set then.">
                        Billed {{ $termBillsOn->format('j M Y') }}
                      </span>
                    @endif
                  @endif
                  @if($term->start_date && $term->end_date)
                    <span class="fsx-sum-dates">
                      <i class="bx bx-calendar"></i>
                      {{ $term->start_date->format('j M') }} – {{ $term->end_date->format('j M Y') }}
                    </span>
                  @endif
                </div>
                <dl class="fsx-kpis">
                  <div class="fsx-kpi">
                    <dt><i class="bx bx-grid-alt"></i> Cells priced</dt>
                    <dd>{{ $termPriced }}<small>of {{ $termTotal }}</small></dd>
                    <div class="fsx-meter" role="img" aria-label="{{ $coverage }}% priced"><span style="--w: {{ $coverage }}%"></span></div>
                  </div>
                  <div class="fsx-kpi">
                    <dt><i class="bx bx-expand-horizontal"></i> Fee range</dt>
                    @if($termPriced)
                      <dd>{{ number_format($termAmounts->min()) }}<small>to</small>{{ number_format($termAmounts->max()) }}</dd>
                      <p>UGX per term</p>
                    @else
                      <dd class="is-empty">—</dd><p>Nothing priced yet</p>
                    @endif
                  </div>
                  <div class="fsx-kpi">
                    <dt><i class="bx bx-bed"></i> Boarding premium</dt>
                    @if($premium !== null)
                      <dd>{{ $premium >= 0 ? '+' : '−' }}{{ number_format(abs(round($premium))) }}</dd>
                      <p>Average over day fees</p>
                    @else
                      <dd class="is-empty">—</dd><p>Needs day and boarding fees</p>
                    @endif
                  </div>
                  <div class="fsx-kpi">
                    <dt><i class="bx bx-transfer-alt"></i> {{ $previousTerm ? 'Vs ' . $previousTerm->type : 'History' }}</dt>
                    @if(!$previousTerm)
                      <dd class="is-empty">—</dd><p>First term on record</p>
                    @elseif(!$termPriced)
                      <dd class="is-empty">—</dd><p>Nothing to compare</p>
                    @elseif($changed === 0 && $moves['new'] === 0)
                      <dd>No change</dd><p>Same fees as {{ $previousTerm->academic_year }}</p>
                    @else
                      <dd>{{ $changed }}<small>{{ $changed === 1 ? 'fee changed' : 'fees changed' }}</small></dd>
                      <p class="fsx-moves">
                        @if($moves['up'])<span class="is-up"><i class="bx bx-up-arrow-alt"></i>{{ $moves['up'] }} up</span>@endif
                        @if($moves['down'])<span class="is-down"><i class="bx bx-down-arrow-alt"></i>{{ $moves['down'] }} down</span>@endif
                        @if($moves['new'])<span class="is-new"><i class="bx bx-plus"></i>{{ $moves['new'] }} new</span>@endif
                      </p>
                    @endif
                  </div>
                </dl>
              </section>
              <div class="fsx-bands" style="--cols: {{ $scheduleColumns->count() }}">
                @foreach($scheduleGroups as $group)
                  @php
                    $gFirst = $levelMappings[$group['levels']->first()];
                    $gLast = $levelMappings[$group['levels']->last()];
                    $gTotal = $group['levels']->count() * $scheduleColumns->count();
                    $gSet = 0;
                    $gByType = ['day' => collect(), 'boarding' => collect()];
                    foreach ($group['levels'] as $lv) {
                      foreach ($scheduleColumns as $col) {
                        $hit = ($scheduleCells[$cellKey($term->id, $lv, $col)] ?? collect())->first();
                        if (!$hit) continue;
                        $gSet++;
                        if (isset($gByType[$col['type']])) $gByType[$col['type']]->push($hit->amount);
                      }
                    }
                    $bandId = 'band-' . $term->id . '-' . $group['key'];
                  @endphp
                  <section class="fsx-band" aria-labelledby="{{ $bandId }}">
                    <header class="fsx-band-head">
                      <span class="fsx-band-icon" aria-hidden="true"><i class="bx {{ $group['icon'] }}"></i></span>
                      <div class="fsx-band-title">
                        <h3 id="{{ $bandId }}">{{ $group['name'] }}</h3>
                        <p>{{ $gFirst === $gLast ? $gFirst : $gFirst . ' – ' . $gLast }} · {{ $group['levels']->count() }} {{ Str::plural('class', $group['levels']->count()) }}</p>
                      </div>
                      <div class="fsx-band-stats">
                        @foreach($gByType as $type => $amounts)
                          @if($amounts->isNotEmpty())
                            <span class="fsx-band-stat is-{{ $type }}">
                              <i class="bx {{ $type === 'boarding' ? 'bx-bed' : 'bx-sun' }}" aria-hidden="true"></i>
                              {{ ucfirst($type) }} avg <strong>{{ number_format($amounts->avg()) }}</strong>
                            </span>
                          @endif
                        @endforeach
                        <span class="fsx-band-count {{ $gSet === $gTotal ? 'is-full' : '' }}">{{ $gSet }}/{{ $gTotal }} set</span>
                      </div>
                    </header>

                    <div class="fsx-lane-heads" aria-hidden="true">
                      <span>Class</span>
                      @foreach($scheduleColumns as $column)
                        <span class="fsx-lane-head is-{{ $column['type'] }}">
                          <i class="bx {{ $column['type'] === 'boarding' ? 'bx-bed' : 'bx-sun' }}"></i>{{ ucfirst($column['type']) }}
                          @if($column['segment'] !== 'Default')<span class="fsx-seg">{{ $column['segment'] }}</span>@endif
                        </span>
                      @endforeach
                      <span class="fsx-lane-head is-gap">Boarding extra</span>
                    </div>

                    <ul class="fsx-rows">
                      @foreach($group['levels'] as $level)
                        @php
                          $rowDay = ($scheduleCells[$term->id . '|' . $level . '|day|Default'] ?? collect())->first();
                          $rowBoard = ($scheduleCells[$term->id . '|' . $level . '|boarding|Default'] ?? collect())->first();
                          $rowGap = ($rowDay && $rowBoard) ? $rowBoard->amount - $rowDay->amount : null;
                        @endphp
                        <li class="fsx-row">
                          <span class="fsx-lvl">{{ $levelMappings[$level] }}</span>
                          @foreach($scheduleColumns as $column)
                            @php
                              $entries = $scheduleCells[$term->id . '|' . $level . '|' . $column['type'] . '|' . $column['segment']] ?? collect();
                              $structure = $entries->first();
                              $previous = $previousTerm
                                ? ($scheduleCells[$previousTerm->id . '|' . $level . '|' . $column['type'] . '|' . $column['segment']] ?? collect())->first()
                                : null;
                              $delta = ($structure && $previous) ? $structure->amount - $previous->amount : 0;
                            @endphp
                            <div class="fsx-fee is-{{ $column['type'] }} {{ $structure ? '' : 'is-empty' }}">
                              <span class="fsx-fee-label">
                                <i class="bx {{ $column['type'] === 'boarding' ? 'bx-bed' : 'bx-sun' }}" aria-hidden="true"></i>{{ ucfirst($column['type']) }}@if($column['segment'] !== 'Default') · {{ $column['segment'] }}@endif
                                <span class="visually-hidden">fees for {{ $levelMappings[$level] }}</span>
                              </span>
                              @if(!$structure)
                                @if($termIsOpen)
                                  <button type="button" class="fsx-add js-add-structure"
                                          data-term-type="{{ $term->type }}"
                                          data-class="{{ $level }}"
                                          data-scholar-type="{{ $column['type'] }}"
                                          data-scholar-segment="{{ $column['segment'] }}"
                                          aria-label="Add {{ $column['type'] }} fees for {{ $levelMappings[$level] }}">
                                    <i class="bx bx-plus"></i> Add
                                  </button>
                                @else
                                  <span class="fsx-unset">Not set</span>
                                @endif
                              @else
                                <div class="fsx-cell">
                                  @if($structure->components->count() > 0)
                                    <button type="button" class="fsx-parts"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewBreakdownModal"
                                            data-components='@json($structure->getComponentsSummary())'
                                            title="View breakdown ({{ $structure->components->count() }} items)">
                                      <i class="bx bx-list-ul"></i>{{ $structure->components->count() }}
                                    </button>
                                  @endif
                                  @if($canEdit && ($lockMsg = $structure->lockReason()))
                                    <button type="button" class="fsx-amount is-locked js-locked-fee"
                                            data-id="{{ $structure->id }}"
                                            data-lock-reason="{{ $lockMsg }}"
                                            data-can-reopen="{{ $isAdmin && $structure->canReopen() ? 'true' : 'false' }}"
                                            data-label="{{ $levelMappings[$level] }} {{ $column['type'] }}"
                                            title="Locked: {{ $levelMappings[$level] }} {{ $column['type'] }} fees">
                                      {{ number_format($structure->amount) }}<i class="bx bx-lock-alt"></i>
                                    </button>
                                  @elseif($canEdit)
                                    <button type="button" class="fsx-amount edit-btn"
                                            data-id="{{ $structure->id }}"
                                            data-term-name="{{ $structure->term ? trim($structure->term->type . ' ' . $structure->term->academic_year) : '' }}"
                                            data-term="{{ $structure->term_id }}"
                                            data-class="{{ $structure->class_level }}"
                                            data-amount="{{ $structure->amount }}"
                                            data-scholar-type="{{ $structure->scholar_type }}"
                                            data-scholar-segment="{{ $structure->scholar_segment ?? '' }}"
                                            data-year="{{ $structure->year }}"
                                            data-has-components="{{ $structure->components->count() > 0 ? 'true' : 'false' }}"
                                            title="Edit {{ $levelMappings[$level] }} {{ $column['type'] }} fees">
                                      {{ number_format($structure->amount) }}<i class="bx bx-pencil"></i>
                                    </button>
                                  @else
                                    <span class="fsx-amount">{{ number_format($structure->amount) }}</span>
                                  @endif
                                </div>
                                <span class="fsx-mag is-{{ $column['type'] }}" aria-hidden="true"><span style="--w: {{ max(4, round($structure->amount / $termMax * 100)) }}%"></span></span>
                                @if($delta != 0)
                                  <span class="fsx-delta {{ $delta > 0 ? 'is-up' : 'is-down' }}"
                                        title="Compared with {{ $previousTerm->type }} {{ $previousTerm->academic_year }}">
                                    <i class="bx {{ $delta > 0 ? 'bx-up-arrow-alt' : 'bx-down-arrow-alt' }}" aria-hidden="true"></i>{{ $delta > 0 ? '+' : '−' }}{{ number_format(abs($delta)) }}
                                  </span>
                                @endif
                                @if($entries->count() > 1)
                                  <span class="fsx-dup" title="Students in this class and section match more than one structure. Keep one and delete the rest from All structures.">
                                    <i class="bx bx-error"></i>{{ $entries->count() }} entries
                                  </span>
                                @endif
                              @endif
                            </div>
                          @endforeach
                          @if($rowGap !== null)
                            <span class="fsx-gap" title="Boarding costs this much more than day for {{ $levelMappings[$level] }}">
                              <span class="fsx-gap-label">Boarding extra</span>
                              <strong>{{ $rowGap >= 0 ? '+' : '−' }}{{ number_format(abs($rowGap)) }}</strong>
                            </span>
                          @endif
                        </li>
                      @endforeach
                    </ul>
                  </section>
                @endforeach
              </div>
              @if($termCount === 0)
                <p class="fsx-note">
                  @if($termIsOpen)
                    Nothing is set for {{ $term->type }} yet. Use <strong>Add</strong> in a cell, or <strong>New structure</strong> above.
                  @else
                    Nothing was set for this term.
                  @endif
                </p>
              @elseif(!$term->is_current)
                <p class="fsx-note">Past term. New structures can only be added to the current term.</p>
              @endif
            </div>
          @endforeach
        @endif
      </div>

      {{-- All structures: searchable, sortable list --}}
      <div class="fs-tab-content" id="tab-list" role="tabpanel">
        @php
          // Group every structure: academic year → term (newest first), with each term
          // compared against the term before it so price changes show at a glance.
          $listByTerm = $scheduleStructures->groupBy(fn($s) => $s->term_id ?? 0);
          $listKey = fn($s) => $s->class_level . '|' . $s->scholar_type . '|' . $segmentOf($s);
          $listTermsAsc = $scheduleTerms->filter(fn($t) => $listByTerm->has($t->id))->values();
          $listPrev = [];
          foreach ($listTermsAsc as $i => $t) {
            $listPrev[$t->id] = $i > 0 ? $listTermsAsc[$i - 1] : null;
          }
          $listYearOf = fn($t) => $t->academic_year ?: ($t->start_date?->format('Y') ?: 'No year');
          $listYears = $listTermsAsc->reverse()->groupBy($listYearOf);
          $listOrphans = $listByTerm->get(0, collect());
          $listFirstTermId = $listTermsAsc->last()?->id;
          $listOpenTermId = ($currentTerm && $listByTerm->has($currentTerm->id)) ? $currentTerm->id : $listFirstTermId;
          $listOpenYear = $listOpenTermId ? $listYearOf($listTermsAsc->firstWhere('id', $listOpenTermId)) : null;
          $listTotal = $scheduleStructures->count();
          $listCols = $canEdit ? 6 : 5;
          $listSort = fn($rows) => $rows->sortBy([
            fn($a, $b) => (int) $a->class_level <=> (int) $b->class_level,
            fn($a, $b) => strcmp(($a->scholar_type === 'day' ? '0' : '1') . $segmentOf($a), ($b->scholar_type === 'day' ? '0' : '1') . $segmentOf($b)),
          ]);
        @endphp

        <div class="fsx-toolbar">
          <form method="GET" action="{{ route('feesStructures.index') }}" class="fsx-search" role="search" id="fsxListSearchForm">
            <i class="bx bx-search"></i>
            <input type="search" name="search" id="fsxListSearch" placeholder="Filter by class, term, year, section or amount"
                   value="{{ $search }}" aria-label="Filter fees structures" autocomplete="off">
          </form>
          <span class="fsx-total" id="fsxListTotal" aria-live="polite" data-total="{{ $listTotal }}">
            {{ number_format($listTotal) }} {{ Str::plural('structure', $listTotal) }}
          </span>
          @if($listTotal > 0)
            <div class="fsx-fold" role="group" aria-label="Expand or collapse terms">
              <button type="button" class="fsx-fold-btn" data-fold="open"><i class="bx bx-expand-vertical"></i>Expand all</button>
              <button type="button" class="fsx-fold-btn" data-fold="close"><i class="bx bx-collapse-vertical"></i>Collapse all</button>
            </div>
          @endif
        </div>

        @if($listTotal === 0)
          <div class="fsx-empty">
            <h2>No fees structures yet</h2>
            <p>Set what each class pays for the current term. You can split an amount into tuition, meals and other items.</p>
            @if($canCreate)
              <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#createFeesStructureModal">
                New structure
              </button>
            @endif
          </div>
        @else
          <div class="fsx-years" id="fsxYears">
            @foreach($listYears as $yearLabel => $yearTerms)
              @php
                $yearCount = $yearTerms->sum(fn($t) => $listByTerm->get($t->id)->count());
                $yearIsCurrent = $currentTerm && $listYearOf($currentTerm) == $yearLabel;
                $yearOpen = $yearLabel == $listOpenYear || $loop->first;
              @endphp
              <details class="fsx-year" data-year-group data-default-open="{{ $yearOpen ? '1' : '0' }}" @if($yearOpen) open @endif>
                <summary class="fsx-year-head">
                  <i class="bx bx-chevron-right fsx-chev" aria-hidden="true"></i>
                  <span class="fsx-year-label">{{ $yearLabel }}</span>
                  <span class="fsx-year-meta">
                    @if($yearIsCurrent)<span class="fsx-pill">Current year</span>@endif
                    <span><b data-year-count>{{ $yearCount }}</b> {{ Str::plural('structure', $yearCount) }} across {{ $yearTerms->count() }} {{ Str::plural('term', $yearTerms->count()) }}</span>
                  </span>
                  <span class="fsx-year-terms" aria-hidden="true">
                    @foreach($yearTerms->reverse() as $chipTerm)
                      <span class="fsx-year-chip {{ $chipTerm->is_current ? 'is-now' : '' }}">{{ $chipTerm->type }}</span>
                    @endforeach
                  </span>
                </summary>

                <div class="fsx-year-body">
                  @foreach($yearTerms as $term)
                    @php
                      $rows = $listSort($listByTerm->get($term->id));
                      $prevTerm = $listPrev[$term->id] ?? null;
                      $prevMap = $prevTerm ? $listByTerm->get($prevTerm->id)->keyBy($listKey) : collect();
                      $raised = 0; $lowered = 0; $added = 0;
                      foreach ($rows as $r) {
                        $p = $prevMap->get($listKey($r));
                        if (!$prevTerm) continue;
                        if (!$p) { $added++; continue; }
                        if ($r->amount > $p->amount) $raised++;
                        elseif ($r->amount < $p->amount) $lowered++;
                      }
                      $minAmt = $rows->min('amount'); $maxAmt = $rows->max('amount');
                      $classCount = $rows->pluck('class_level')->unique()->count();
                      $termOpen = $term->id === $listOpenTermId;
                    @endphp
                    <details class="fsx-tgroup {{ $term->is_current ? 'is-current' : '' }}" data-term-group data-default-open="{{ $termOpen ? '1' : '0' }}" @if($termOpen) open @endif>
                      <summary class="fsx-tgroup-head">
                        <i class="bx bx-chevron-right fsx-chev" aria-hidden="true"></i>
                        <span class="fsx-tgroup-title">
                          <strong>
                            {{ $term->type }}
                            @if($term->is_current)<span class="fsx-pill is-live"><span class="fsx-live-dot"></span>Current</span>@endif
                          </strong>
                          <span>
                            @if($term->start_date && $term->end_date)
                              {{ $term->start_date->format('j M') }} – {{ $term->end_date->format('j M Y') }}
                            @else
                              Dates not set
                            @endif
                          </span>
                        </span>
                        <dl class="fsx-tgroup-stats">
                          <div><dt>Structures</dt><dd><span data-term-count>{{ $rows->count() }}</span></dd></div>
                          <div><dt>Classes</dt><dd>{{ $classCount }}</dd></div>
                          <div class="is-range"><dt>Range (UGX)</dt><dd>{{ number_format($minAmt) }}@if($maxAmt != $minAmt)<span class="fsx-range-sep">–</span>{{ number_format($maxAmt) }}@endif</dd></div>
                          <div class="is-change">
                            <dt>vs {{ $prevTerm ? $prevTerm->type . ($listYearOf($prevTerm) != $yearLabel ? ' ' . $listYearOf($prevTerm) : '') : 'previous' }}</dt>
                            <dd>
                              @if(!$prevTerm)
                                <span class="fsx-muted">First on record</span>
                              @elseif($raised + $lowered + $added === 0)
                                <span class="fsx-chg is-same"><i class="bx bx-minus"></i>No change</span>
                              @else
                                @if($raised)<span class="fsx-chg is-up" title="{{ $raised }} {{ Str::plural('price', $raised) }} raised"><i class="bx bx-up-arrow-alt"></i>{{ $raised }}</span>@endif
                                @if($lowered)<span class="fsx-chg is-down" title="{{ $lowered }} {{ Str::plural('price', $lowered) }} lowered"><i class="bx bx-down-arrow-alt"></i>{{ $lowered }}</span>@endif
                                @if($added)<span class="fsx-chg is-new" title="{{ $added }} new {{ Str::plural('structure', $added) }}"><i class="bx bx-plus"></i>{{ $added }}</span>@endif
                              @endif
                            </dd>
                          </div>
                        </dl>
                      </summary>

                      @php
                        // Split this term's rows into school-section bands, one row per class
                        $bandLevels = $scheduleGroups->flatMap(fn($g) => $g['levels'])->all();
                        $termBands = $scheduleGroups->map(function ($g) use ($rows) {
                          $g['rows'] = $rows->filter(fn($r) => $g['levels']->contains((int) $r->class_level));
                          return $g;
                        })->filter(fn($g) => $g['rows']->isNotEmpty())->values();
                        $otherRows = $rows->reject(fn($r) => in_array((int) $r->class_level, $bandLevels, true));
                        if ($otherRows->isNotEmpty()) {
                          $termBands->push(['key' => 'other', 'name' => 'Other classes', 'icon' => 'bx-category', 'rows' => $otherRows]);
                        }
                      @endphp
                      <div class="fsx-cbands">
                        @foreach($termBands as $band)
                          @php
                            $bandClasses = $band['rows']->groupBy('class_level');
                            $bandMin = $band['rows']->min('amount'); $bandMax = $band['rows']->max('amount');
                          @endphp
                          <section class="fsx-cband" data-band aria-label="{{ $band['name'] }}, {{ $term->type }} {{ $yearLabel }}">
                            <header class="fsx-cband-head">
                              <span class="fsx-band-icon" aria-hidden="true"><i class="bx {{ $band['icon'] }}"></i></span>
                              <h4>{{ $band['name'] }}</h4>
                              <span class="fsx-cband-meta">
                                {{ $bandClasses->count() }} {{ Str::plural('class', $bandClasses->count()) }}
                                <span aria-hidden="true">·</span>
                                UGX {{ number_format($bandMin) }}@if($bandMax != $bandMin)–{{ number_format($bandMax) }}@endif
                              </span>
                            </header>
                            <ul class="fsx-crows">
                              @foreach($bandClasses as $level => $classRows)
                                @php
                                  $className = $levelMappings[$level] ?? 'Unknown';
                                  $cDay = $classRows->first(fn($r) => $r->scholar_type === 'day' && $segmentOf($r) === 'Default');
                                  $cBoard = $classRows->first(fn($r) => $r->scholar_type === 'boarding' && $segmentOf($r) === 'Default');
                                  $cGap = ($cDay && $cBoard) ? $cBoard->amount - $cDay->amount : null;
                                @endphp
                                <li class="fsx-crow" data-crow>
                                  <div class="fsx-crow-class">
                                    <span class="fsx-lvl">{{ $className }}</span>
                                    @if($cGap !== null && $cGap != 0)
                                      <span class="fsx-crow-gap" title="Boarding costs {{ number_format(abs($cGap)) }} {{ $cGap > 0 ? 'more' : 'less' }} than day">
                                        <i class="bx bx-bed" aria-hidden="true"></i>{{ $cGap > 0 ? '+' : '−' }}{{ number_format(abs($cGap)) }}
                                      </span>
                                    @endif
                                  </div>
                                  <div class="fsx-ctiles">
                                    @foreach($classRows as $feesStructure)
                                      @php
                                        $prevRow = $prevMap->get($listKey($feesStructure));
                                        $rowDelta = $prevRow ? $feesStructure->amount - $prevRow->amount : null;
                                        $isBoarding = $feesStructure->scholar_type === 'boarding';
                                      @endphp
                                      <article class="fsx-ctile {{ $isBoarding ? 'is-boarding' : 'is-day' }}"
                                               data-q="{{ Str::lower($className . ' ' . $band['name'] . ' ' . $feesStructure->scholar_type . ' ' . ($feesStructure->scholar_segment ?? '') . ' ' . $term->type . ' ' . $yearLabel . ' ' . $feesStructure->year . ' ' . $feesStructure->amount . ' ' . number_format($feesStructure->amount)) }}">
                                        <div class="fsx-ctile-top">
                                          <span class="fsx-ctile-type">
                                            <i class="bx {{ $isBoarding ? 'bx-bed' : 'bx-sun' }}" aria-hidden="true"></i>{{ ucfirst($feesStructure->scholar_type) }}
                                            @if($feesStructure->scholar_segment && $feesStructure->scholar_segment !== 'Default')
                                              <span class="fsx-seg">{{ $feesStructure->scholar_segment }}</span>
                                            @endif
                                          </span>
                                          @if(!$prevTerm)
                                          @elseif(!$prevRow)
                                            <span class="fsx-chg is-new">New</span>
                                          @elseif($rowDelta == 0)
                                            <span class="fsx-chg is-same" title="Same as {{ $prevTerm->type }}">Same</span>
                                          @else
                                            <span class="fsx-chg {{ $rowDelta > 0 ? 'is-up' : 'is-down' }}" title="{{ $prevTerm->type }} {{ $listYearOf($prevTerm) }}: {{ number_format($prevRow->amount) }}">
                                              {{ $rowDelta > 0 ? '+' : '−' }}{{ number_format(abs($rowDelta)) }}
                                            </span>
                                          @endif
                                        </div>
                                        <div class="fsx-ctile-amt">
                                          <span class="fsx-ctile-cur">UGX</span>
                                          <span class="fsx-amount">{{ number_format($feesStructure->amount) }}</span>
                                        </div>
                                        <div class="fsx-ctile-foot">
                                          <time datetime="{{ $feesStructure->updated_at?->toIso8601String() }}"
                                                title="Updated {{ $feesStructure->updated_at }}">{{ $feesStructure->updated_at?->format('j M Y') }}</time>
                                          <span class="fsx-ctile-acts">
                                            @if($feesStructure->components->count() > 0)
                                              <button type="button" class="fsx-parts"
                                                      data-bs-toggle="modal"
                                                      data-bs-target="#viewBreakdownModal"
                                                      data-components='@json($feesStructure->getComponentsSummary())'
                                                      title="View breakdown ({{ $feesStructure->components->count() }} items)">
                                                <i class="bx bx-list-ul"></i>{{ $feesStructure->components->count() }}
                                              </button>
                                            @endif
                                            @if($canEdit && ($lockMsg = $feesStructure->lockReason()))
                                              <button type="button"
                                                      class="fsx-icon-btn is-locked js-locked-fee"
                                                      data-id="{{ $feesStructure->id }}"
                                                      data-lock-reason="{{ $lockMsg }}"
                                                      data-can-reopen="{{ $isAdmin && $feesStructure->canReopen() ? 'true' : 'false' }}"
                                                      data-label="{{ $className }} {{ $feesStructure->scholar_type }}"
                                                      aria-label="Locked: {{ $className }} {{ $feesStructure->scholar_type }} fees">
                                                <i class="bx bx-lock-alt"></i>
                                              </button>
                                            @elseif($canEdit)
                                              <button type="button"
                                                      class="fsx-icon-btn edit-btn"
                                                      data-id="{{ $feesStructure->id }}"
                                                      data-term-name="{{ $feesStructure->term ? trim($feesStructure->term->type . ' ' . $feesStructure->term->academic_year) : '' }}"
                                                      data-term="{{ $feesStructure->term_id }}"
                                                      data-class="{{ $feesStructure->class_level }}"
                                                      data-amount="{{ $feesStructure->amount }}"
                                                      data-scholar-type="{{ $feesStructure->scholar_type }}"
                                                      data-scholar-segment="{{ $feesStructure->scholar_segment ?? '' }}"
                                                      data-year="{{ $feesStructure->year }}"
                                                      data-has-components="{{ $feesStructure->components->count() > 0 ? 'true' : 'false' }}"
                                                      aria-label="Edit {{ $className }} {{ $feesStructure->scholar_type }} fees">
                                                <i class="bx bx-pencil"></i>
                                              </button>
                                            @endif
                                          </span>
                                        </div>
                                      </article>
                                    @endforeach
                                  </div>
                                </li>
                              @endforeach
                            </ul>
                          </section>
                        @endforeach
                      </div>
                    </details>
                  @endforeach
                </div>
              </details>
            @endforeach

            @if($listOrphans->isNotEmpty())
              <details class="fsx-year is-orphan" data-year-group data-default-open="0">
                <summary class="fsx-year-head">
                  <i class="bx bx-chevron-right fsx-chev" aria-hidden="true"></i>
                  <span class="fsx-year-label">No term</span>
                  <span class="fsx-year-meta"><span><b data-year-count>{{ $listOrphans->count() }}</b> {{ Str::plural('structure', $listOrphans->count()) }} not linked to a term</span></span>
                </summary>
                <div class="fsx-year-body">
                  <details class="fsx-tgroup" data-term-group data-default-open="1" open>
                    <summary class="fsx-tgroup-head">
                      <i class="bx bx-chevron-right fsx-chev" aria-hidden="true"></i>
                      <span class="fsx-tgroup-title"><strong>Unassigned</strong><span>These will not bill any student until a term is set</span></span>
                      <dl class="fsx-tgroup-stats"><div><dt>Structures</dt><dd><span data-term-count>{{ $listOrphans->count() }}</span></dd></div></dl>
                    </summary>
                      @php
                        $orphanRows = $listOrphans;
                        // Same section bands as the term groups, for structures with no term
                        $bandLevels = $scheduleGroups->flatMap(fn($g) => $g['levels'])->all();
                        $termBands = $scheduleGroups->map(function ($g) use ($orphanRows) {
                          $g['rows'] = $orphanRows->filter(fn($r) => $g['levels']->contains((int) $r->class_level));
                          return $g;
                        })->filter(fn($g) => $g['rows']->isNotEmpty())->values();
                        $otherRows = $orphanRows->reject(fn($r) => in_array((int) $r->class_level, $bandLevels, true));
                        if ($otherRows->isNotEmpty()) {
                          $termBands->push(['key' => 'other', 'name' => 'Other classes', 'icon' => 'bx-category', 'rows' => $otherRows]);
                        }
                      @endphp
                      <div class="fsx-cbands is-orphan">
                        @foreach($termBands as $band)
                          @php
                            $bandClasses = $band['rows']->groupBy('class_level');
                            $bandMin = $band['rows']->min('amount'); $bandMax = $band['rows']->max('amount');
                          @endphp
                          <section class="fsx-cband" data-band aria-label="{{ $band['name'] }}, no term">
                            <header class="fsx-cband-head">
                              <span class="fsx-band-icon" aria-hidden="true"><i class="bx {{ $band['icon'] }}"></i></span>
                              <h4>{{ $band['name'] }}</h4>
                              <span class="fsx-cband-meta">
                                {{ $bandClasses->count() }} {{ Str::plural('class', $bandClasses->count()) }}
                                <span aria-hidden="true">·</span>
                                UGX {{ number_format($bandMin) }}@if($bandMax != $bandMin)–{{ number_format($bandMax) }}@endif
                              </span>
                            </header>
                            <ul class="fsx-crows">
                              @foreach($bandClasses as $level => $classRows)
                                @php
                                  $className = $levelMappings[$level] ?? 'Unknown';
                                  $cDay = $classRows->first(fn($r) => $r->scholar_type === 'day' && $segmentOf($r) === 'Default');
                                  $cBoard = $classRows->first(fn($r) => $r->scholar_type === 'boarding' && $segmentOf($r) === 'Default');
                                  $cGap = ($cDay && $cBoard) ? $cBoard->amount - $cDay->amount : null;
                                @endphp
                                <li class="fsx-crow" data-crow>
                                  <div class="fsx-crow-class">
                                    <span class="fsx-lvl">{{ $className }}</span>
                                    @if($cGap !== null && $cGap != 0)
                                      <span class="fsx-crow-gap" title="Boarding costs {{ number_format(abs($cGap)) }} {{ $cGap > 0 ? 'more' : 'less' }} than day">
                                        <i class="bx bx-bed" aria-hidden="true"></i>{{ $cGap > 0 ? '+' : '−' }}{{ number_format(abs($cGap)) }}
                                      </span>
                                    @endif
                                  </div>
                                  <div class="fsx-ctiles">
                                    @foreach($listSort($classRows) as $feesStructure)
                                      @php
                                        $isBoarding = $feesStructure->scholar_type === 'boarding';
                                      @endphp
                                      <article class="fsx-ctile {{ $isBoarding ? 'is-boarding' : 'is-day' }}"
                                               data-q="{{ Str::lower($className . ' ' . $band['name'] . ' ' . $feesStructure->scholar_type . ' ' . ($feesStructure->scholar_segment ?? '') . ' no term unassigned ' . $feesStructure->year . ' ' . $feesStructure->amount . ' ' . number_format($feesStructure->amount)) }}">
                                        <div class="fsx-ctile-top">
                                          <span class="fsx-ctile-type">
                                            <i class="bx {{ $isBoarding ? 'bx-bed' : 'bx-sun' }}" aria-hidden="true"></i>{{ ucfirst($feesStructure->scholar_type) }}
                                            @if($feesStructure->scholar_segment && $feesStructure->scholar_segment !== 'Default')
                                              <span class="fsx-seg">{{ $feesStructure->scholar_segment }}</span>
                                            @endif
                                          </span>
                                          <span class="fsx-chg is-warn" title="Not linked to a term, so it bills no one"><i class="bx bx-unlink" aria-hidden="true"></i>No term</span>
                                        </div>
                                        <div class="fsx-ctile-amt">
                                          <span class="fsx-ctile-cur">UGX</span>
                                          <span class="fsx-amount">{{ number_format($feesStructure->amount) }}</span>
                                        </div>
                                        <div class="fsx-ctile-foot">
                                          <span title="Updated {{ $feesStructure->updated_at }}">Year {{ $feesStructure->year ?: '—' }}</span>
                                          <span class="fsx-ctile-acts">
                                            @if($feesStructure->components->count() > 0)
                                              <button type="button" class="fsx-parts"
                                                      data-bs-toggle="modal"
                                                      data-bs-target="#viewBreakdownModal"
                                                      data-components='@json($feesStructure->getComponentsSummary())'
                                                      title="View breakdown ({{ $feesStructure->components->count() }} items)">
                                                <i class="bx bx-list-ul"></i>{{ $feesStructure->components->count() }}
                                              </button>
                                            @endif
                                            @if($canEdit && ($lockMsg = $feesStructure->lockReason()))
                                              <button type="button"
                                                      class="fsx-icon-btn is-locked js-locked-fee"
                                                      data-id="{{ $feesStructure->id }}"
                                                      data-lock-reason="{{ $lockMsg }}"
                                                      data-can-reopen="{{ $isAdmin && $feesStructure->canReopen() ? 'true' : 'false' }}"
                                                      data-label="{{ $className }} {{ $feesStructure->scholar_type }}"
                                                      aria-label="Locked: {{ $className }} {{ $feesStructure->scholar_type }} fees">
                                                <i class="bx bx-lock-alt"></i>
                                              </button>
                                            @elseif($canEdit)
                                              <button type="button"
                                                      class="fsx-icon-btn edit-btn"
                                                      data-id="{{ $feesStructure->id }}"
                                                      data-term-name="{{ $feesStructure->term ? trim($feesStructure->term->type . ' ' . $feesStructure->term->academic_year) : '' }}"
                                                      data-term=""
                                                      data-class="{{ $feesStructure->class_level }}"
                                                      data-amount="{{ $feesStructure->amount }}"
                                                      data-scholar-type="{{ $feesStructure->scholar_type }}"
                                                      data-scholar-segment="{{ $feesStructure->scholar_segment ?? '' }}"
                                                      data-year="{{ $feesStructure->year }}"
                                                      data-has-components="{{ $feesStructure->components->count() > 0 ? 'true' : 'false' }}"
                                                      aria-label="Edit {{ $className }} {{ $feesStructure->scholar_type }} fees">
                                                <i class="bx bx-pencil"></i>
                                              </button>
                                            @endif
                                          </span>
                                        </div>
                                      </article>
                                    @endforeach
                                  </div>
                                </li>
                              @endforeach
                            </ul>
                          </section>
                        @endforeach
                      </div>
                  </details>
                </div>
              </details>
            @endif
          </div>

          <div class="fsx-empty fsx-nomatch" id="fsxNoMatch" hidden>
            <h2>No structures match “<span id="fsxNoMatchTerm"></span>”</h2>
            <p>Try a class name such as S2, a term such as 2nd Term, a year, or an amount.</p>
            <button type="button" class="fsx-fold-btn" id="fsxClearFilter">Clear filter</button>
          </div>
        @endif
      </div>

      {{-- Adjustments: extra charges or reductions applied on top of structures --}}
      <div class="fs-tab-content" id="tab-adjustments" role="tabpanel">
        @if($adjustmentCount > 0)
          <p class="fsx-legend fsx-legend-block">Adjustments are added to or taken off a student's term fees, for things like transport or bursaries.</p>
          <div class="fsx-grid-wrap">
            <table class="fsx-grid fsx-list">
              <thead>
              <tr>
                <th scope="col">Name</th>
                <th scope="col">Effect</th>
                <th scope="col" class="fsx-num">Amount (UGX)</th>
                <th scope="col"><span class="visually-hidden">Actions</span></th>
              </tr>
              </thead>
              <tbody>
              @foreach(['increment' => $feesAdjustments['increaseFees'] ?? [], 'decrement' => $feesAdjustments['decreaseFees'] ?? []] as $adjustmentType => $adjustments)
                @foreach($adjustments as $id => $feeName)
                  <tr>
                    <th scope="row">{{ $feeName }}</th>
                    <td>
                      @if($adjustmentType === 'increment')
                        <span class="fsx-effect is-up"><i class="bx bx-plus"></i>Adds to fees</span>
                      @else
                        <span class="fsx-effect is-down"><i class="bx bx-minus"></i>Reduces fees</span>
                      @endif
                    </td>
                    <td class="fsx-num"><span class="fsx-amount">{{ number_format($adjustmentAmounts[$id] ?? 0) }}</span></td>
                    <td class="fsx-actions">
                      <button type="button" class="fsx-icon-btn"
                              data-bs-toggle="modal"
                              data-bs-target="#editModal"
                              data-id="{{ $id }}"
                              data-fee-name="{{ $feeName }}"
                              data-amount="{{ $adjustmentAmounts[$id] ?? 0 }}"
                              data-adjustment-type="{{ $adjustmentType }}"
                              aria-label="Edit {{ $feeName }}">
                        <i class="bx bx-pencil"></i>
                      </button>
                      <form method="POST" action="{{ route('feesAdjustments.destroy', $id) }}" class="d-inline" data-sp-confirm="It will no longer be available to apply. This cannot be undone." data-sp-confirm-level="danger" data-sp-confirm-title="Delete {{ $feeName }}?" data-sp-confirm-button="Delete adjustment">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="fsx-icon-btn is-danger" aria-label="Delete {{ $feeName }}">
                          <i class="bx bx-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                @endforeach
              @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="fsx-empty">
            <h2>No adjustments yet</h2>
            <p>Adjustments add to or reduce a student's term fees, for example transport, uniform or a sibling discount.</p>
            <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#createFeeModal">
              New adjustment
            </button>
          </div>
        @endif
      </div>
    </section>

  </div>
  </div>

  <!-- Create Fees Structure Modal (Enhanced with Components) -->
  <div class="modal fade fs-modal sp-dialog" id="createFeesStructureModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-plus-circle"></i>
            Create Fees Structure
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" id="createFeesStructureForm" action="{{ route('feesStructures.store') }}">
          @csrf
          <div class="modal-body">
            <!-- Basic Info -->
            <div class="fs-form-row">
              <div class="fs-form-group">
                <label class="fs-form-label">Term</label>
                <select name="term_id" class="fs-form-control" required>
                  @foreach($terms as $term)
                    <option value="{{ $term->id }}" @selected($term->is_current)>{{ $term->type }} {{ $term->academic_year }}</option>
                  @endforeach
                </select>
              </div>
              <div class="fs-form-group">
                <label class="fs-form-label">Class Level</label>
                <select name="class_level" class="fs-form-control" required>
                  @foreach($distinctLevels as $level)
                    <option value="{{ $level }}">{{ $levelMappings[$level] }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="fs-form-row">
              <div class="fs-form-group">
                <label class="fs-form-label">Section</label>
                <select name="scholar_type" class="fs-form-control" required>
                  <option value="day">Day</option>
                  <option value="boarding">Boarding</option>
                </select>
              </div>
              @if ($schoolType === 'secondary')
                <div class="fs-form-group">
                  <label class="fs-form-label">Student Type</label>
                  <select name="scholar_segment" class="fs-form-control">
                    @foreach(['Default', 'USE', 'Non-USE', 'UPOLET', 'Non-UPOLET'] as $segment)
                      <option value="{{ $segment }}">{{ $segment }}</option>
                    @endforeach
                  </select>
                </div>
              @else
                <input type="hidden" name="scholar_segment" value="Default">
                <div class="fs-form-group">
                  <label class="fs-form-label">Academic Year</label>
                  <select name="year" class="fs-form-control" required>
                    @if(isset($currentAcademicYear) && $currentAcademicYear)
                      @php
                        $academicYearParts = explode('/', $currentAcademicYear);
                        $academicYear = (int)$academicYearParts[0];
                      @endphp
                      <option value="{{ $academicYear }}">{{ $currentAcademicYear }}</option>
                      <option value="{{ $academicYear + 1 }}">{{ $academicYear + 1 }}</option>
                    @else
                      <option value="{{ now()->year }}">{{ now()->year }}</option>
                    @endif
                  </select>
                </div>
              @endif
            </div>

            @if ($schoolType === 'secondary')
              <div class="fs-form-group">
                <label class="fs-form-label">Academic Year</label>
                <select name="year" class="fs-form-control" required>
                  @if(isset($currentAcademicYear) && $currentAcademicYear)
                    @php
                      $academicYearParts = explode('/', $currentAcademicYear);
                      $academicYear = (int)$academicYearParts[0];
                    @endphp
                    <option value="{{ $academicYear }}">{{ $currentAcademicYear }}</option>
                    <option value="{{ $academicYear + 1 }}">{{ $academicYear + 1 }}</option>
                  @else
                    <option value="{{ now()->year }}">{{ now()->year }}</option>
                  @endif
                </select>
              </div>
            @endif

            <!-- Fee Breakdown Toggle -->
            <div class="fs-component-toggle">
              <label>
                <input type="checkbox" id="createEnableBreakdown">
                <span>Enable Fee Breakdown</span>
              </label>
              <span class="fs-toggle-hint">Break down the total into itemized components (Tuition, Transport, Meals, etc.)</span>
            </div>

            <!-- Simple Amount (shown when breakdown is disabled) -->
            <div class="fs-form-group" id="createSimpleAmount">
              <label class="fs-form-label">Total Amount (UGX) <span style="color: var(--sp-danger);">*</span></label>
              <input type="number" name="amount" id="createAmount" class="fs-form-control"
                     placeholder="Enter total amount" min="0" required>
            </div>

            <!-- Components Section (hidden by default) -->
            <div class="fs-components-section" id="createComponentsSection" style="display: none;">
              <div class="fs-components-header">
                <h4><i class="bx bx-pie-chart-alt-2"></i> Fee Breakdown</h4>
              </div>

              <div id="createComponentsContainer">
                <!-- Component rows will be added here dynamically -->
              </div>

              <button type="button" class="fs-add-component" id="createAddComponent">
                <i class="bx bx-plus"></i>
                Add Component
              </button>

              <div class="fs-components-total">
                <span>Total Amount</span>
                <strong id="createComponentsTotal">UGX 0</strong>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel
            </button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-check"></i>
              Create Structure
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Fees Structure Modal (Enhanced with Components) -->
  <div class="modal fade fs-modal sp-dialog" id="editFeesStructureModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-edit"></i>
            Edit Fees Structure
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" id="editForm" action="/feesStructures/">
          @csrf
          @method('PUT')
          <div class="modal-body">
            <div class="fs-once-note" id="editOnceNote" role="note">
              <i class="bx bx-info-circle" aria-hidden="true"></i>
              <span>You can change this fee as often as you need until the fees for <strong data-once-term>its term</strong> are confirmed or billed. After that, changes go through a fee adjustment.</span>
            </div>
            <!-- Basic Info -->
            <div class="fs-form-row">
              <div class="fs-form-group">
                <label class="fs-form-label">Term</label>
                <select id="termInputId" name="term_id" class="fs-form-control" required>
                  @foreach($terms as $term)
                    <option value="{{ $term->id }}" @selected($term->is_current)>{{ $term->type }} {{ $term->academic_year }}</option>
                  @endforeach
                </select>
              </div>
              <div class="fs-form-group">
                <label class="fs-form-label">Class Level</label>
                <select id="classLevelInputId" name="class_level" class="fs-form-control" required>
                  @foreach($distinctLevels as $level)
                    <option value="{{ $level }}">{{ $levelMappings[$level] }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="fs-form-row">
              <div class="fs-form-group">
                <label class="fs-form-label">Section</label>
                <select id="scholarTypeInputId" name="scholar_type" class="fs-form-control" required>
                  <option value="day">Day</option>
                  <option value="boarding">Boarding</option>
                </select>
              </div>
              @if ($schoolType === 'secondary')
                <div class="fs-form-group">
                  <label class="fs-form-label">Student Type</label>
                  <select id="scholarSegmentInputId" name="scholar_segment" class="fs-form-control">
                    @foreach(['Default', 'USE', 'Non-USE', 'UPOLET', 'Non-UPOLET'] as $segment)
                      <option value="{{ $segment }}">{{ $segment }}</option>
                    @endforeach
                  </select>
                </div>
              @else
                <input type="hidden" name="scholar_segment" value="Default">
                <div class="fs-form-group">
                  <label class="fs-form-label">Academic Year</label>
                  <select id="yearInputId" name="year" class="fs-form-control" required>
                    @if(isset($currentAcademicYear) && $currentAcademicYear)
                      @php
                        $academicYearParts = explode('/', $currentAcademicYear);
                        $academicYear = (int)$academicYearParts[0];
                      @endphp
                      <option value="{{ $academicYear }}">{{ $currentAcademicYear }}</option>
                      <option value="{{ $academicYear + 1 }}">{{ $academicYear + 1 }}</option>
                    @else
                      <option value="{{ now()->year }}">{{ now()->year }}</option>
                    @endif
                  </select>
                </div>
              @endif
            </div>

            @if ($schoolType === 'secondary')
              <div class="fs-form-group">
                <label class="fs-form-label">Academic Year</label>
                <select id="yearInputId" name="year" class="fs-form-control" required>
                  @if(isset($currentAcademicYear) && $currentAcademicYear)
                    @php
                      $academicYearParts = explode('/', $currentAcademicYear);
                      $academicYear = (int)$academicYearParts[0];
                    @endphp
                    <option value="{{ $academicYear }}">{{ $currentAcademicYear }}</option>
                    <option value="{{ $academicYear + 1 }}">{{ $academicYear + 1 }}</option>
                  @else
                    <option value="{{ now()->year }}">{{ now()->year }}</option>
                  @endif
                </select>
              </div>
            @endif

            <!-- Fee Breakdown Toggle -->
            <div class="fs-component-toggle">
              <label>
                <input type="checkbox" id="editEnableBreakdown">
                <span>Enable Fee Breakdown</span>
              </label>
              <span class="fs-toggle-hint">Break down the total into itemized components</span>
            </div>

            <!-- Simple Amount -->
            <div class="fs-form-group" id="editSimpleAmount">
              <label class="fs-form-label">Total Amount (UGX)</label>
              <input type="number" name="amount" id="amountInputId" class="fs-form-control"
                     placeholder="Enter total amount" min="0">
            </div>

            <!-- Components Section -->
            <div class="fs-components-section" id="editComponentsSection" style="display: none;">
              <div class="fs-components-header">
                <h4><i class="bx bx-pie-chart-alt-2"></i> Fee Breakdown</h4>
              </div>

              <div id="editComponentsContainer">
                <!-- Component rows will be loaded here -->
              </div>

              <button type="button" class="fs-add-component" id="editAddComponent">
                <i class="bx bx-plus"></i>
                Add Component
              </button>

              <div class="fs-components-total">
                <span>Total Amount</span>
                <strong id="editComponentsTotal">UGX 0</strong>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel
            </button>
            <button type="submit" class="sp-button sp-go" id="editSubmitBtn">
              <i class="bx bx-check"></i>
              <span data-label>Save Changes</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Locked Fee Modal -->
  <div class="modal fade fs-modal sp-dialog" id="lockedFeeModal" tabindex="-1" aria-labelledby="lockedFeeTitle">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="lockedFeeTitle">
            <i class="bx bx-lock-alt"></i>
            <span data-locked-label>This fee is locked</span>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="fs-locked-reason" data-locked-reason></p>
          @if($isAdmin)
            <form method="POST" id="reopenFeeForm" class="fs-reopen-form" hidden
                  data-action="{{ route('feesStructures.reopen', ['id' => '__ID__']) }}">
              @csrf
              <label class="fs-form-label" for="reopenReason">Reopen so it can be changed (admins only)</label>
              <textarea id="reopenReason" name="reason" class="fs-form-control" rows="2" required minlength="5" maxlength="500"
                        placeholder="Why does this fee need another change?"></textarea>
              <div class="fs-form-hint">The reason is saved with the fee's history.</div>
              <button type="submit" class="sp-button sp-quiet">
                <i class="bx bx-lock-open-alt"></i>
                Reopen
              </button>
            </form>
          @endif
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Close</button>
          @if($canCreate)
            <button type="button" class="sp-button sp-go" id="lockedToAdjustment">
              <i class="bx bx-adjust"></i>
              New adjustment
            </button>
          @endif
        </div>
      </div>
    </div>
  </div>

  <!-- View Breakdown Modal -->
  <div class="modal fade fs-modal sp-dialog" id="viewBreakdownModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-pie-chart-alt-2"></i>
            Fee Breakdown
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <ul class="fs-breakdown-list" id="breakdownList">
            <!-- Items loaded dynamically -->
          </ul>
          <div class="fs-components-total" id="breakdownTotal">
            <span>Total Amount</span>
            <strong>UGX 0</strong>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Close
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Create Fees Adjustment Modal -->
  <div class="modal fade fs-modal sp-dialog" id="createFeeModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-adjust"></i>
            Create Fees Adjustment
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="createFeeForm" method="POST" action="{{ route('feesAdjustments.store') }}">
          @csrf
          <div class="modal-body">
            <input type="hidden" name="school_id" value="{{ $school_id }}">

            <div class="fs-info-box">
              <h4><i class="bx bx-info-circle"></i> Adjustment Types</h4>
              <p><strong>Increment:</strong> Adds charges to student fees (e.g., transport, uniform)<br>
                <strong>Decrement:</strong> Reduces student fees (e.g., scholarships, discounts)</p>
            </div>

            <div class="fs-form-group">
              <label class="fs-form-label">Fee Name</label>
              <input type="text" name="fee_name" id="create-fee_name" class="fs-form-control" required
                     placeholder="e.g., Transport Fee, Uniform Fee">
            </div>

            <div class="fs-form-row">
              <div class="fs-form-group">
                <label class="fs-form-label">Amount (UGX)</label>
                <input type="number" name="amount" id="create-amount" class="fs-form-control" required
                       placeholder="Enter amount">
              </div>

              <div class="fs-form-group">
                <label class="fs-form-label">Adjustment Type</label>
                <select name="adjustment_type" id="create-adjustment_type" class="fs-form-control" required>
                  <option value="increment">Increment (Add to fees)</option>
                  <option value="decrement">Decrement (Reduce fees)</option>
                </select>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel
            </button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-check"></i>
              Create Adjustment
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Fees Adjustment Modal -->
  <div class="modal fade fs-modal sp-dialog" id="editModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-edit"></i>
            Edit Fees Adjustment
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="editAdjustmentForm" method="POST">
          @csrf
          @method('PUT')
          <div class="modal-body">
            <input type="hidden" name="id" id="fee-id">

            <div class="fs-form-group">
              <label class="fs-form-label">Fee Name</label>
              <input type="text" name="fee_name" id="fee-name" class="fs-form-control" required>
            </div>

            <div class="fs-form-row">
              <div class="fs-form-group">
                <label class="fs-form-label">Amount (UGX)</label>
                <input type="number" name="amount" id="amount" class="fs-form-control" required>
              </div>

              <div class="fs-form-group">
                <label class="fs-form-label">Adjustment Type</label>
                <select name="adjustment_type" id="adjustment-type" class="fs-form-control" required>
                  <option value="increment">Increment</option>
                  <option value="decrement">Decrement</option>
                </select>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel
            </button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-check"></i>
              Save Changes
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

@endsection

@section('page-script')
  <script>
    (function() {
      'use strict';

      // Component types configuration (from PHP)
      const componentTypes = @json($componentTypes ?? []);
      const componentTypeColors = @json($componentTypeColors ?? []);
      const componentTypeIcons = @json($componentTypeIcons ?? []);

      document.addEventListener('DOMContentLoaded', function() {
        initTabs();
        initEditButtons();
        initEditOnce();
        initLockedFees();
        initEditModal();
        restoreActiveTab();
        initTermSwitcher();
        initAddCells();
        initIndicators();
        initComponentSystem();
        initViewBreakdownModal();
      });

      // ========================================================================
      // TAB FUNCTIONALITY
      // ========================================================================

      function initTabs() {
        const tabs = document.querySelectorAll('.fs-tab');
        const tabContents = document.querySelectorAll('.fs-tab-content');

        tabs.forEach(tab => {
          tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');

            // Update active tab
            tabs.forEach(t => {
              t.classList.remove('active');
              t.setAttribute('aria-selected', 'false');
            });
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
            // Keep the active tab visible when the tab bar scrolls on narrow screens
            this.parentElement.scrollLeft = this.offsetLeft - 8;

            // Update active content
            tabContents.forEach(content => {
              content.classList.remove('active');
              if (content.id === 'tab-' + targetTab) {
                content.classList.add('active');
              }
            });

            // Save to localStorage
            try {
              localStorage.setItem('activeFeesTab', targetTab);
            } catch (e) {}
          });
        });
      }

      function restoreActiveTab() {
        // Searching, sorting or paging means the list is what the user is looking at
        let activeTab = @json($activeTab);
        if (!activeTab) {
          try {
            activeTab = localStorage.getItem('activeFeesTab');
          } catch (e) {}
        }
        // Older visits stored the list tab as "structures"
        if (activeTab === 'structures') activeTab = 'list';
        if (activeTab) {
          const tab = document.querySelector(`.fs-tab[data-tab="${activeTab}"]`);
          if (tab) {
            tab.click();
          }
        }
      }

      // ========================================================================
      // SCHEDULE: term switcher and "Add" cells
      // ========================================================================

      function initTermSwitcher() {
        const termButtons = document.querySelectorAll('.fsx-term');
        const panels = document.querySelectorAll('[data-term-panel]');

        termButtons.forEach(button => {
          button.addEventListener('click', function() {
            const termId = this.getAttribute('data-term');
            termButtons.forEach(b => {
              b.classList.toggle('is-active', b === this);
              b.setAttribute('aria-selected', b === this ? 'true' : 'false');
            });
            panels.forEach(panel => {
              panel.hidden = panel.getAttribute('data-term-panel') !== termId;
            });
          });
        });

        const active = document.querySelector('.fsx-term.is-active');
        if (active) active.parentElement.scrollLeft = active.offsetLeft - 3;
      }

      // A single indicator glides between options instead of each option swapping its own background
      function initGlide(container, indicatorClass, readyClass, activeSelector, place) {
        if (!container) return;
        const indicator = document.createElement('span');
        indicator.className = indicatorClass;
        indicator.setAttribute('aria-hidden', 'true');
        container.prepend(indicator);
        container.classList.add(readyClass);

        const update = () => {
          const active = container.querySelector(activeSelector);
          if (!active || !active.offsetWidth) return;
          place(indicator, active);
        };

        update();
        // Only glide after the first placement, so nothing slides in on page load
        requestAnimationFrame(() => container.classList.add('is-gliding'));
        container.addEventListener('click', () => requestAnimationFrame(update));
        // Re-measure when the container appears (hidden tab) or the viewport changes
        if ('ResizeObserver' in window) new ResizeObserver(update).observe(container);
      }

      function initIndicators() {
        initGlide(document.querySelector('.fsx-terms'), 'fsx-term-thumb', 'has-thumb', '.fsx-term.is-active',
          (thumb, active) => {
            thumb.style.width = active.offsetWidth + 'px';
            thumb.style.transform = `translateX(${active.offsetLeft}px)`;
          });
        initGlide(document.querySelector('.fsx-tabs'), 'fsx-tabs-ink', 'has-ink', '.fs-tab.active',
          (ink, active) => {
            ink.style.width = (active.offsetWidth - 16) + 'px';
            ink.style.transform = `translateX(${active.offsetLeft + 8}px)`;
          });
      }

      function initAddCells() {
        const modalEl = document.getElementById('createFeesStructureModal');
        if (!modalEl) return;
        const form = modalEl.querySelector('form');

        const choose = (name, matcher) => {
          const select = form.querySelector(`select[name="${name}"]`);
          if (!select) return;
          const option = Array.from(select.options).find(matcher);
          if (option) select.value = option.value;
        };

        document.querySelectorAll('.js-add-structure').forEach(button => {
          button.addEventListener('click', function() {
            const termType = this.getAttribute('data-term-type');
            const classLevel = this.getAttribute('data-class');
            const scholarType = this.getAttribute('data-scholar-type');
            const segment = this.getAttribute('data-scholar-segment');

            choose('term_id', o => o.text.trim() === termType);
            choose('class_level', o => o.value === classLevel);
            choose('scholar_type', o => o.value === scholarType);
            choose('scholar_segment', o => o.value === segment);

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
          });
        });
      }

      // ========================================================================
      // COMPONENT SYSTEM
      // ========================================================================

      function initComponentSystem() {
        // Create Modal Components
        initCreateComponents();
        // Edit Modal Components
        initEditComponents();
      }

      function initCreateComponents() {
        const toggleCheckbox = document.getElementById('createEnableBreakdown');
        const simpleAmount = document.getElementById('createSimpleAmount');
        const componentsSection = document.getElementById('createComponentsSection');
        const container = document.getElementById('createComponentsContainer');
        const addBtn = document.getElementById('createAddComponent');
        const amountInput = document.getElementById('createAmount');

        if (!toggleCheckbox) return;

        // Toggle breakdown mode
        toggleCheckbox.addEventListener('change', function() {
          if (this.checked) {
            simpleAmount.style.display = 'none';
            componentsSection.style.display = 'block';
            amountInput.removeAttribute('required');
            amountInput.value = '';
            // Add first component if empty
            if (container.children.length === 0) {
              addComponentRow(container, 'create');
            }
          } else {
            simpleAmount.style.display = 'block';
            componentsSection.style.display = 'none';
            amountInput.setAttribute('required', 'required');
            // Clear components
            container.innerHTML = '';
          }
        });

        // Add component button
        addBtn.addEventListener('click', function() {
          addComponentRow(container, 'create');
        });

        // Reset on modal close
        document.getElementById('createFeesStructureModal').addEventListener('hidden.bs.modal', function() {
          toggleCheckbox.checked = false;
          simpleAmount.style.display = 'block';
          componentsSection.style.display = 'none';
          container.innerHTML = '';
          amountInput.setAttribute('required', 'required');
          document.getElementById('createFeesStructureForm').reset();
        });
      }

      function initEditComponents() {
        const toggleCheckbox = document.getElementById('editEnableBreakdown');
        const simpleAmount = document.getElementById('editSimpleAmount');
        const componentsSection = document.getElementById('editComponentsSection');
        const container = document.getElementById('editComponentsContainer');
        const addBtn = document.getElementById('editAddComponent');
        const amountInput = document.getElementById('amountInputId');

        if (!toggleCheckbox) return;

        // Toggle breakdown mode
        toggleCheckbox.addEventListener('change', function() {
          if (this.checked) {
            simpleAmount.style.display = 'none';
            componentsSection.style.display = 'block';
            amountInput.removeAttribute('required');
            // Add first component if empty
            if (container.children.length === 0) {
              addComponentRow(container, 'edit');
            }
          } else {
            simpleAmount.style.display = 'block';
            componentsSection.style.display = 'none';
            amountInput.setAttribute('required', 'required');
            // Clear components
            container.innerHTML = '';
          }
        });

        // Add component button
        addBtn.addEventListener('click', function() {
          addComponentRow(container, 'edit');
        });

        // Reset on modal close
        document.getElementById('editFeesStructureModal').addEventListener('hidden.bs.modal', function() {
          toggleCheckbox.checked = false;
          simpleAmount.style.display = 'block';
          componentsSection.style.display = 'none';
          container.innerHTML = '';
          amountInput.setAttribute('required', 'required');
        });
      }

      function addComponentRow(container, prefix, data = null) {
        const index = container.children.length;
        const row = document.createElement('div');
        row.className = 'fs-component-row';
        row.setAttribute('data-index', index);

        // Build type options
        let typeOptions = '';
        for (const [value, label] of Object.entries(componentTypes)) {
          const selected = data && data.type === value ? 'selected' : '';
          typeOptions += `<option value="${value}" ${selected}>${label}</option>`;
        }

        row.innerHTML = `
          <div class="fs-form-group">
            <label class="fs-form-label">Component Name</label>
            <input type="text" name="components[${index}][name]" class="fs-form-control"
                   placeholder="e.g., School Tuition" value="${data ? data.name : ''}" required>
          </div>
          <div class="fs-form-group">
            <label class="fs-form-label">Type</label>
            <select name="components[${index}][type]" class="fs-form-control" required>
              ${typeOptions}
            </select>
          </div>
          <div class="fs-form-group">
            <label class="fs-form-label">Amount (UGX)</label>
            <input type="number" name="components[${index}][amount]" class="fs-form-control component-amount"
                   placeholder="0" min="0" value="${data ? data.amount : ''}" required>
          </div>
          <button type="button" class="fs-remove-component" title="Remove">
            <i class="bx bx-trash"></i>
          </button>
        `;

        // Remove button handler
        row.querySelector('.fs-remove-component').addEventListener('click', function() {
          row.remove();
          reindexComponents(container);
          updateComponentsTotal(prefix);
        });

        // Amount change handler
        row.querySelector('.component-amount').addEventListener('input', function() {
          updateComponentsTotal(prefix);
        });

        container.appendChild(row);
        updateComponentsTotal(prefix);
      }

      function reindexComponents(container) {
        const rows = container.querySelectorAll('.fs-component-row');
        rows.forEach((row, index) => {
          row.setAttribute('data-index', index);
          row.querySelectorAll('[name^="components["]').forEach(input => {
            const name = input.name.replace(/components\[\d+\]/, `components[${index}]`);
            input.name = name;
          });
        });
      }

      function updateComponentsTotal(prefix) {
        const container = document.getElementById(`${prefix}ComponentsContainer`);
        const totalEl = document.getElementById(`${prefix}ComponentsTotal`);

        if (!container || !totalEl) return;

        let total = 0;
        container.querySelectorAll('.component-amount').forEach(input => {
          total += parseFloat(input.value) || 0;
        });

        totalEl.textContent = 'UGX ' + total.toLocaleString('en-US');
      }

      // ========================================================================
      // EDIT FEES STRUCTURE
      // ========================================================================

      let currentEditStructureId = null;

      // Says which term's fees this is; edits are free until that term's fees are confirmed
      const editOnce = { term: 'its term', oldAmount: 0, confirmed: false };
      const fmtUGX = n => 'UGX ' + Math.round(n).toLocaleString('en-US');

      function resetEditOnce() {
        const termEl = document.querySelector('#editOnceNote [data-once-term]');
        if (termEl) termEl.textContent = editOnce.term;
      }

      function initEditOnce() {
        const form = document.getElementById('editForm');
        const modal = document.getElementById('editFeesStructureModal');
        if (!form || !modal) return;

        modal.addEventListener('show.bs.modal', resetEditOnce);
        modal.addEventListener('hidden.bs.modal', resetEditOnce);
      }

      function initLockedFees() {
        const modalEl = document.getElementById('lockedFeeModal');
        if (!modalEl) return;
        const modal = new bootstrap.Modal(modalEl);
        const reopen = document.getElementById('reopenFeeForm');

        document.querySelectorAll('.js-locked-fee').forEach(btn => {
          btn.addEventListener('click', () => {
            modalEl.querySelector('[data-locked-label]').textContent = (btn.dataset.label || 'This') + ' fee is locked';
            modalEl.querySelector('[data-locked-reason]').textContent = btn.dataset.lockReason || '';
            if (reopen) {
              reopen.hidden = btn.dataset.canReopen !== 'true';
              reopen.action = reopen.dataset.action.replace('__ID__', btn.dataset.id);
              reopen.reset();
            }
            modal.show();
          });
        });

        document.getElementById('lockedToAdjustment')?.addEventListener('click', () => {
          modalEl.addEventListener('hidden.bs.modal', () => {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('createFeeModal')).show();
          }, { once: true });
          modal.hide();
        });
      }

      function initEditButtons() {
        const editButtons = document.querySelectorAll('.edit-btn');

        editButtons.forEach(button => {
          button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const termId = this.getAttribute('data-term');
            const classLevel = this.getAttribute('data-class');
            const amount = this.getAttribute('data-amount');
            const scholarType = this.getAttribute('data-scholar-type');
            const scholarSegment = this.getAttribute('data-scholar-segment');
            const year = this.getAttribute('data-year');
            const hasComponents = this.getAttribute('data-has-components') === 'true';
            editOnce.term = this.getAttribute('data-term-name') || 'its term';
            editOnce.oldAmount = Number(amount) || 0;

            showEditForm(id, termId, classLevel, amount, scholarType, scholarSegment, year, hasComponents);
          });
        });
      }

      function showEditForm(id, termId, classLevel, amount, scholarType, scholarSegment, year, hasComponents) {
        const editForm = document.getElementById('editForm');
        if (!editForm) {
          console.error('editForm not found');
          return;
        }

        currentEditStructureId = id;

        // Populate form fields
        const termField = document.getElementById('termInputId');
        const classLevelField = document.getElementById('classLevelInputId');
        const amountField = document.getElementById('amountInputId');
        const scholarTypeField = document.getElementById('scholarTypeInputId');
        const yearField = document.getElementById('yearInputId');
        const scholarSegmentField = document.getElementById('scholarSegmentInputId');

        if (termField) termField.value = termId;
        if (classLevelField) classLevelField.value = classLevel;
        if (amountField) amountField.value = amount;
        if (scholarTypeField) scholarTypeField.value = scholarType;
        if (yearField) yearField.value = year;
        if (scholarSegmentField) scholarSegmentField.value = scholarSegment || 'Default';

        // Update form action
        editForm.action = `/feesStructures/${id}`;

        // Handle components
        const toggleCheckbox = document.getElementById('editEnableBreakdown');
        const simpleAmount = document.getElementById('editSimpleAmount');
        const componentsSection = document.getElementById('editComponentsSection');
        const container = document.getElementById('editComponentsContainer');

        // Reset components section
        container.innerHTML = '';
        toggleCheckbox.checked = false;
        simpleAmount.style.display = 'block';
        componentsSection.style.display = 'none';

        // Load components if structure has them
        if (hasComponents) {
          loadStructureComponents(id);
        }

        // Show modal
        const editModal = new bootstrap.Modal(document.getElementById('editFeesStructureModal'));
        editModal.show();
      }

      async function loadStructureComponents(structureId) {
        try {
          const response = await fetch(`/feesStructures/${structureId}/components`);
          const result = await response.json();

          if (result.success && result.data.has_components) {
            const toggleCheckbox = document.getElementById('editEnableBreakdown');
            const simpleAmount = document.getElementById('editSimpleAmount');
            const componentsSection = document.getElementById('editComponentsSection');
            const container = document.getElementById('editComponentsContainer');
            const amountInput = document.getElementById('amountInputId');

            // Enable breakdown mode
            toggleCheckbox.checked = true;
            simpleAmount.style.display = 'none';
            componentsSection.style.display = 'block';
            amountInput.removeAttribute('required');

            // Add component rows
            result.data.components.forEach(component => {
              addComponentRow(container, 'edit', component);
            });
          }
        } catch (error) {
          console.error('Error loading components:', error);
        }
      }

      // ========================================================================
      // VIEW BREAKDOWN MODAL
      // ========================================================================

      function initViewBreakdownModal() {
        const modal = document.getElementById('viewBreakdownModal');
        if (!modal) return;

        modal.addEventListener('show.bs.modal', function(event) {
          const button = event.relatedTarget;
          const componentsData = JSON.parse(button.getAttribute('data-components') || '{}');

          const list = document.getElementById('breakdownList');
          const totalEl = document.getElementById('breakdownTotal').querySelector('strong');

          list.innerHTML = '';

          if (componentsData.has_breakdown && componentsData.items) {
            componentsData.items.forEach(item => {
              const li = document.createElement('li');
              li.className = 'fs-breakdown-item';
              li.innerHTML = `
                <div class="fs-breakdown-item-left">
                  <div class="fs-breakdown-type-icon fs-type-${item.type}">
                    <i class="bx ${item.icon}"></i>
                  </div>
                  <div class="fs-breakdown-item-info">
                    <h5>${item.name}</h5>
                    <span>${item.type_label}</span>
                  </div>
                </div>
                <div class="fs-breakdown-item-amount">${item.formatted_amount}</div>
              `;
              list.appendChild(li);
            });

            totalEl.textContent = 'UGX ' + componentsData.total.toLocaleString('en-US');
          }
        });
      }

      // ========================================================================
      // EDIT FEES ADJUSTMENT
      // ========================================================================

      function initEditModal() {
        const editModal = document.getElementById('editModal');

        if (editModal) {
          editModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const feeName = button.getAttribute('data-fee-name');
            const amount = button.getAttribute('data-amount');
            const adjustmentType = button.getAttribute('data-adjustment-type');

            const form = this.querySelector('#editAdjustmentForm');
            form.action = `/fees-adjustments/${id}`;

            this.querySelector('#fee-id').value = id;
            this.querySelector('#fee-name').value = feeName;
            this.querySelector('#amount').value = amount;
            this.querySelector('#adjustment-type').value = adjustmentType;
          });
        }
      }


      // ── Structures list: live filter + expand/collapse ──────────────
      (function initGroupedList() {
        const root = document.getElementById('fsxYears');
        if (!root) return;
        const input = document.getElementById('fsxListSearch');
        const form = document.getElementById('fsxListSearchForm');
        const total = document.getElementById('fsxListTotal');
        const noMatch = document.getElementById('fsxNoMatch');
        const noMatchTerm = document.getElementById('fsxNoMatchTerm');
        const totalCount = parseInt(total.dataset.total, 10) || 0;
        const years = Array.from(root.querySelectorAll('[data-year-group]'));
        const fmt = n => n.toLocaleString('en-US');
        const plural = n => n === 1 ? 'structure' : 'structures';

        function restoreDefaults() {
          years.forEach(y => {
            y.open = y.dataset.defaultOpen === '1';
            y.querySelectorAll('[data-term-group]').forEach(t => { t.open = t.dataset.defaultOpen === '1'; });
          });
        }

        function apply(raw) {
          const tokens = raw.trim().toLowerCase().replace(/,/g, '').split(/\s+/).filter(Boolean);
          let shown = 0;
          years.forEach(y => {
            let yearShown = 0;
            y.querySelectorAll('[data-term-group]').forEach(t => {
              let termShown = 0;
              const items = t.querySelectorAll('[data-q]');
              items.forEach(el => {
                const hay = el.dataset.q.replace(/,/g, '');
                const hit = tokens.every(tok => hay.includes(tok));
                el.hidden = !hit;
                if (hit) termShown++;
              });
              // Hide class rows and section bands left with no matching card
              t.querySelectorAll('[data-crow], [data-band]').forEach(g => {
                g.hidden = !g.querySelector('[data-q]:not([hidden])');
              });
              t.hidden = termShown === 0;
              const c = t.querySelector('[data-term-count]');
              if (c) c.textContent = tokens.length && termShown !== items.length
                ? termShown + ' of ' + items.length
                : items.length;
              if (tokens.length && termShown) t.open = true;
              yearShown += termShown;
            });
            y.hidden = yearShown === 0;
            if (tokens.length && yearShown) y.open = true;
            shown += yearShown;
          });
          if (!tokens.length) restoreDefaults();
          total.textContent = tokens.length
            ? fmt(shown) + ' of ' + fmt(totalCount) + ' ' + plural(totalCount)
            : fmt(totalCount) + ' ' + plural(totalCount);
          noMatch.hidden = shown !== 0;
          root.hidden = shown === 0;
          if (noMatchTerm) noMatchTerm.textContent = raw.trim();
        }

        let t;
        input.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => apply(input.value), 120); });
        input.addEventListener('keydown', e => { if (e.key === 'Escape' && input.value) { input.value = ''; apply(''); } });
        form.addEventListener('submit', e => { e.preventDefault(); apply(input.value); });
        document.getElementById('fsxClearFilter')?.addEventListener('click', () => { input.value = ''; apply(''); input.focus(); });

        document.querySelectorAll('.fsx-fold-btn[data-fold]').forEach(btn => {
          btn.addEventListener('click', () => {
            const open = btn.dataset.fold === 'open';
            years.forEach(y => {
              if (y.hidden) return;
              y.open = open;
              y.querySelectorAll('[data-term-group]').forEach(tg => { if (!tg.hidden) tg.open = open; });
            });
          });
        });

        if (input.value.trim()) apply(input.value);
      })();
    })();
  </script>
@endsection
