@php use Carbon\Carbon; @endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Students Hub')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css"
        onload="document.documentElement.dataset.flatpickrCss='ok'"
        onerror="console.warn('Flatpickr CSS CDN failed to load')" />
  <style>
    /* ============================================
       STUDENT HUB - MASTER-DETAIL LAYOUT
       Modern, sophisticated student management
       ============================================ */

    :root {
      /* Core Palette */
      --stu-primary: #3b5bdb;
      --stu-primary-light: #4c6ef5;
      --stu-primary-soft: rgba(59, 91, 219, 0.08);
      --stu-primary-glow: rgba(59, 91, 219, 0.15);

      /* Status Colors */
      --stu-success: #12b886;
      --stu-success-soft: rgba(18, 184, 134, 0.1);
      --stu-danger: #fa5252;
      --stu-danger-soft: rgba(250, 82, 82, 0.1);
      --stu-warning: #fab005;
      --stu-warning-soft: rgba(250, 176, 5, 0.1);
      --stu-info: #228be6;
      --stu-info-soft: rgba(34, 139, 230, 0.1);
      --stu-orange: #fd7e14;
      --stu-orange-soft: rgba(253, 126, 20, 0.1);
      --stu-purple: #7950f2;
      --stu-purple-soft: rgba(121, 80, 242, 0.1);
      --stu-pink: #e64980;
      --stu-pink-soft: rgba(230, 73, 128, 0.1);
      --stu-cyan: #15aabf;
      --stu-cyan-soft: rgba(21, 170, 191, 0.1);

      /* Surfaces */
      --stu-surface: #ffffff;
      --stu-surface-secondary: #f8f9fa;
      --stu-surface-tertiary: #f1f3f5;
      --stu-border: #e9ecef;
      --stu-border-light: #f1f3f5;

      /* Text */
      --stu-text-primary: #212529;
      --stu-text-secondary: #495057;
      --stu-text-muted: #868e96;

      /* Effects */
      --stu-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --stu-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --stu-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --stu-shadow-focus: 0 0 0 3px var(--stu-primary-glow);
      --stu-radius-sm: 8px;
      --stu-radius-md: 12px;
      --stu-radius-lg: 16px;
      --stu-radius-xl: 20px;
      --stu-transition: all 0.2s ease;
      --stu-transition-fast: all 0.15s ease;
    }

    /* Kit bridge: inside the SP kit the --stu-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog, .stu-bulk-actions {
      --stu-primary: var(--tk-primary);
      --stu-primary-light: var(--tk-primary-strong);
      --stu-primary-soft: var(--tk-primary-soft);
      --stu-primary-glow: var(--tk-primary-soft);
      --stu-success: var(--tk-ok);
      --stu-success-soft: var(--tk-ok-soft);
      --stu-danger: var(--tk-bad);
      --stu-danger-soft: var(--tk-bad-soft);
      --stu-warning: var(--tk-warn);
      --stu-warning-soft: var(--tk-warn-soft);
      --stu-surface: var(--tk-surface);
      --stu-surface-secondary: var(--tk-surface-2);
      --stu-surface-tertiary: var(--tk-surface-2);
      --stu-border: var(--tk-border);
      --stu-border-light: var(--tk-border);
      --stu-text-primary: var(--tk-ink);
      --stu-text-secondary: var(--tk-ink-2);
      --stu-text-muted: var(--tk-ink-3);
      --stu-radius-md: var(--tk-radius);
      --stu-transition: background-color .2s var(--tk-ease), border-color .2s var(--tk-ease), color .2s var(--tk-ease), box-shadow .2s var(--tk-ease), transform .16s var(--tk-ease);
      --stu-transition-fast: background-color .15s var(--tk-ease), border-color .15s var(--tk-ease), color .15s var(--tk-ease);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --stu-info: #93c5fd; --stu-info-soft: rgba(59, 130, 246, .14);
      --stu-orange: #fdba74; --stu-orange-soft: rgba(249, 115, 22, .14);
      --stu-purple: #c4b5fd; --stu-purple-soft: rgba(139, 92, 246, .14);
      --stu-pink: #f9a8d4; --stu-pink-soft: rgba(236, 72, 153, .14);
      --stu-cyan: #67e8f9; --stu-cyan-soft: rgba(6, 182, 212, .14);
      --stu-shadow-sm: none; --stu-shadow-md: 0 4px 12px rgba(0, 0, 0, .3); --stu-shadow-lg: 0 8px 24px rgba(0, 0, 0, .35);
    }
    .sp-page.stu-hub { max-width: none; }
    .stu-hub .stu-list-footer-actions .sp-button, .stu-bulk-actions .sp-button { white-space: nowrap; }
    .stu-hub .stu-empty-state .sp-button, .stu-hub .stu-no-selection .sp-button { margin-inline: auto; }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .stu-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .stu-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .stu-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--stu-primary-soft);
      border-radius: var(--stu-radius-md);
      color: var(--stu-primary);
      font-size: 1.6rem;
    }

    .stu-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--stu-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .stu-page-subtitle {
      font-size: 0.9rem;
      color: var(--stu-text-muted);
      margin: 4px 0 0 0;
    }

    .stu-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .stu-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--stu-radius-sm);
      cursor: pointer;
      transition: var(--stu-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .stu-btn-primary {
      color: var(--tk-primary-ink, #fff);
      background: var(--stu-primary);
    }

    .stu-btn-primary:hover {
      background: var(--stu-primary-light);
      color: var(--tk-primary-ink, #fff);
      transform: translateY(-1px);
      box-shadow: var(--stu-shadow-md);
    }

    .stu-btn-secondary {
      color: var(--stu-text-secondary);
      background: var(--stu-surface);
      border: 1px solid var(--stu-border);
    }

    .stu-btn-secondary:hover {
      background: var(--stu-surface-secondary);
      color: var(--stu-text-primary);
      border-color: var(--stu-text-muted);
    }

    .stu-btn-success {
      color: var(--tk-primary-ink, #fff);
      background: var(--stu-success);
    }

    .stu-btn-success:hover {
      background: #0ca678;
      color: var(--tk-primary-ink, #fff);
    }

    /* ============================================
       STATS BAR
       ============================================ */
    .stu-stats-bar {
      display: grid;
      /* Six cards across, then three, then two, sized by the content area (not the viewport). */
      grid-template-columns: repeat(6, minmax(0, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }
    .stu-hub { container-type: inline-size; }
    @container (max-width: 1180px) {
      .stu-stats-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }

    @media (max-width: 767px) {
      .stu-stats-bar {
        grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;
      }
      .stu-stats-bar .stu-stat-card { padding: 12px 14px; gap: 10px; }
      .stu-stats-bar .stu-stat-label { white-space: normal; }
    }

    .stu-stat-card {
      background: var(--stu-surface);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-md);
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 14px;
      transition: var(--stu-transition);
      cursor: pointer;
    }

    .stu-stat-card:hover {
      border-color: var(--stu-primary-soft);
      box-shadow: var(--stu-shadow-md);
    }

    .stu-stat-card.active {
      border-color: var(--stu-primary);
      background: var(--stu-primary-soft);
    }

    .stu-stat-icon {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--stu-radius-sm);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .stu-stat-icon.total {
      background: var(--stu-primary-soft);
      color: var(--stu-primary);
    }

    .stu-stat-icon.male {
      background: var(--stu-info-soft);
      color: var(--stu-info);
    }

    .stu-stat-icon.female {
      background: var(--stu-pink-soft);
      color: var(--stu-pink);
    }

    .stu-stat-icon.new {
      background: var(--stu-success-soft);
      color: var(--stu-success);
    }

    .stu-stat-icon.boarding {
      background: var(--stu-purple-soft);
      color: var(--stu-purple);
    }

    .stu-stat-icon.day {
      background: var(--stu-orange-soft);
      color: var(--stu-orange);
    }

    .stu-stat-content {
      flex: 1;
      min-width: 0;
    }

    .stu-stat-value {
      font-size: 1.4rem;
      font-weight: 700;
      color: var(--stu-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .stu-stat-label {
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--stu-text-muted);
      white-space: nowrap;
    }

    /* ============================================
       MAIN CONTAINER - MASTER-DETAIL
       ============================================ */
    .stu-main-container {
      display: grid;
      grid-template-columns: 380px 1fr;
      gap: 24px;
      min-height: calc(100vh - 320px);
    }

    @media (max-width: 1199px) {
      .stu-main-container {
        grid-template-columns: 340px 1fr;
        gap: 16px;
      }
    }

    @media (max-width: 991px) {
      .stu-main-container {
        grid-template-columns: 1fr;
      }
    }

    /* ============================================
       LEFT PANEL - STUDENT LIST
       ============================================ */
    .stu-list-panel {
      background: var(--stu-surface);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-lg);
      display: flex;
      flex-direction: column;
      max-height: calc(100vh - 320px);
      overflow: hidden;
    }

    @media (max-width: 991px) {
      .stu-list-panel {
        max-height: 450px;
      }
    }

    .stu-list-header {
      padding: 20px;
      border-bottom: 1px solid var(--stu-border);
      background: var(--stu-surface);
    }

    .stu-list-title {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }

    .stu-list-title h3 {
      font-size: 1rem;
      font-weight: 600;
      color: var(--stu-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .stu-list-title h3 i {
      color: var(--stu-text-muted);
    }

    .stu-count-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      background: var(--stu-surface-secondary);
      color: var(--stu-text-secondary);
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: 20px;
    }

    /* Search Box */
    .stu-search-box {
      position: relative;
      margin-bottom: 12px;
    }

    .stu-search-box i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--stu-text-muted);
      font-size: 1.1rem;
    }

    .stu-search-input {
      width: 100%;
      padding: 11px 14px 11px 42px;
      font-size: 0.9rem;
      color: var(--stu-text-primary);
      background: var(--stu-surface-secondary);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-sm);
      transition: var(--stu-transition);
    }

    .stu-search-input:focus {
      outline: none;
      border-color: var(--stu-primary);
      background: var(--stu-surface);
      box-shadow: var(--stu-shadow-focus);
    }

    .stu-search-input::placeholder {
      color: var(--stu-text-muted);
    }

    /* Filter Row */
    .stu-filter-row {
      display: flex;
      gap: 8px;
    }

    .stu-filter-select {
      flex: 1;
      padding: 9px 12px;
      font-size: 0.85rem;
      color: var(--stu-text-primary);
      background: var(--stu-surface-secondary);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-sm);
      transition: var(--stu-transition);
      cursor: pointer;
    }

    .stu-filter-select:focus {
      outline: none;
      border-color: var(--stu-primary);
    }

    .stu-filter-btn {
      width: 38px;
      height: 38px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--stu-surface-secondary);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-sm);
      color: var(--stu-text-muted);
      cursor: pointer;
      transition: var(--stu-transition);
    }

    .stu-filter-btn:hover {
      background: var(--stu-primary);
      border-color: var(--stu-primary);
      color: var(--tk-primary-ink, #fff);
    }

    .stu-filter-btn.active {
      background: var(--stu-primary);
      border-color: var(--stu-primary);
      color: var(--tk-primary-ink, #fff);
    }

    /* Student List Body */
    .stu-list-body {
      flex: 1;
      overflow-y: auto;
      padding: 12px;
    }

    .stu-list-body::-webkit-scrollbar {
      width: 5px;
    }

    .stu-list-body::-webkit-scrollbar-track {
      background: transparent;
    }

    .stu-list-body::-webkit-scrollbar-thumb {
      background: var(--stu-border);
      border-radius: 3px;
    }

    /* Student List Item */
    .stu-list-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px 16px;
      border: 2px solid var(--stu-border);
      border-radius: var(--stu-radius-md);
      margin-bottom: 8px;
      cursor: pointer;
      transition: var(--stu-transition);
      background: var(--stu-surface);
    }

    .stu-list-item:last-child {
      margin-bottom: 0;
    }

    .stu-list-item:hover {
      border-color: var(--stu-primary-soft);
      background: var(--stu-primary-soft);
    }

    .stu-list-item.active {
      border-color: var(--stu-primary);
      background: var(--stu-primary-soft);
    }

    .stu-list-item.deactivated {
      opacity: 0.6;
      background: var(--stu-surface-secondary);
    }

    .stu-list-avatar {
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

    .stu-list-avatar.male {
      background: var(--stu-info-soft);
      color: var(--stu-info);
    }

    .stu-list-avatar.female {
      background: var(--stu-pink-soft);
      color: var(--stu-pink);
    }

    .stu-list-info {
      flex: 1;
      min-width: 0;
    }

    .stu-list-name {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--stu-text-primary);
      margin-bottom: 2px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .stu-list-meta {
      font-size: 0.8rem;
      color: var(--stu-text-muted);
    }

    .stu-list-badge {
      padding: 4px 8px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 4px;
      flex-shrink: 0;
    }

    .stu-list-badge.active {
      background: var(--stu-success-soft);
      color: var(--stu-success);
    }

    .stu-list-badge.inactive {
      background: var(--stu-danger-soft);
      color: var(--stu-danger);
    }

    /* List Footer */
    .stu-list-footer {
      padding: 16px 20px;
      border-top: 1px solid var(--stu-border);
      background: var(--stu-surface-secondary);
    }

    .stu-list-footer-actions {
      display: flex;
      gap: 8px;
    }

    .stu-list-footer-actions .stu-btn {
      flex: 1;
      justify-content: center;
      padding: 10px 12px;
      font-size: 0.85rem;
    }

    /* Pagination */
    .stu-pagination {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 20px;
      border-top: 1px solid var(--stu-border);
      background: var(--stu-surface);
    }

    .stu-pagination-info {
      font-size: 0.8rem;
      color: var(--stu-text-muted);
    }

    .stu-pagination-controls {
      display: flex;
      gap: 4px;
    }

    .stu-pagination-btn {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--stu-surface);
      border: 1px solid var(--stu-border);
      border-radius: 6px;
      color: var(--stu-text-secondary);
      font-size: 0.85rem;
      cursor: pointer;
      transition: var(--stu-transition-fast);
    }

    .stu-pagination-btn:hover {
      background: var(--stu-surface-secondary);
      border-color: var(--stu-text-muted);
    }

    .stu-pagination-btn.active {
      background: var(--stu-primary);
      border-color: var(--stu-primary);
      color: var(--tk-primary-ink, #fff);
    }

    .stu-pagination-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    /* ============================================
       RIGHT PANEL - DETAIL VIEW
       ============================================ */
    .stu-detail-panel {
      background: var(--stu-surface);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-lg);
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }

    /* Detail Header */
    .stu-detail-header {
      padding: 24px;
      border-bottom: 1px solid var(--stu-border);
      background: var(--stu-surface);
    }

    .stu-detail-top {
      display: flex;
      align-items: flex-start;
      gap: 20px;
      margin-bottom: 20px;
    }

    .stu-detail-avatar {
      width: 80px;
      height: 80px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--stu-radius-md);
      font-size: 1.5rem;
      font-weight: 700;
      flex-shrink: 0;
    }

    .stu-detail-avatar.male {
      background: var(--stu-info-soft);
      color: var(--stu-info);
    }

    .stu-detail-avatar.female {
      background: var(--stu-pink-soft);
      color: var(--stu-pink);
    }

    .stu-detail-info {
      flex: 1;
      min-width: 0;
    }

    .stu-detail-name {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--stu-text-primary);
      margin-bottom: 6px;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .stu-detail-status {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .stu-detail-status.active {
      background: var(--stu-success);
      color: var(--tk-primary-ink, #fff);
    }

    .stu-detail-status.inactive {
      background: var(--stu-danger);
      color: var(--tk-primary-ink, #fff);
    }

    .stu-detail-meta {
      display: flex;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      font-size: 0.9rem;
      color: var(--stu-text-secondary);
    }

    .stu-detail-meta-item {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .stu-detail-meta-item i {
      color: var(--stu-text-muted);
    }

    .stu-detail-actions {
      display: flex;
      gap: 8px;
      flex-shrink: 0;
    }

    /* Quick Stats */
    .stu-quick-stats {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
    }

    @media (max-width: 1199px) {
      .stu-quick-stats {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .stu-quick-stat {
      padding: 14px 16px;
      background: var(--stu-surface-secondary);
      border-radius: var(--stu-radius-sm);
      text-align: center;
    }

    .stu-quick-stat-value {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--stu-text-primary);
      margin-bottom: 2px;
    }

    .stu-quick-stat-label {
      font-size: 0.75rem;
      font-weight: 500;
      color: var(--stu-text-muted);
    }

    /* Detail Tabs */
    .stu-detail-tabs {
      display: flex;
      gap: 4px;
      padding: 0 24px;
      border-bottom: 1px solid var(--stu-border);
      background: var(--stu-surface);
      overflow-x: auto;
    }

    .stu-detail-tab {
      padding: 14px 20px;
      font-size: 0.9rem;
      font-weight: 500;
      color: var(--stu-text-muted);
      background: none;
      border: none;
      border-bottom: 2px solid transparent;
      cursor: pointer;
      transition: var(--stu-transition);
      margin-bottom: -1px;
      white-space: nowrap;
    }

    .stu-detail-tab:hover {
      color: var(--stu-text-primary);
    }

    .stu-detail-tab.active {
      color: var(--stu-primary);
      border-bottom-color: var(--stu-primary);
    }

    /* Tab Content */
    .stu-tab-content {
      flex: 1;
      overflow-y: auto;
      padding: 24px;
    }

    .stu-tab-pane {
      display: none;
    }

    .stu-tab-pane.active {
      display: block;
    }

    /* Info Grid */
    .stu-info-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
    }

    @media (max-width: 1199px) {
      .stu-info-grid {
        grid-template-columns: 1fr;
      }
    }

    .stu-info-card {
      background: var(--stu-surface);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-md);
      overflow: hidden;
    }

    .stu-info-card-header {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 14px 18px;
      background: var(--stu-surface-secondary);
      border-bottom: 1px solid var(--stu-border);
    }

    .stu-info-card-header i {
      color: var(--stu-primary);
    }

    .stu-info-card-header h4 {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--stu-text-primary);
      margin: 0;
    }

    .stu-info-card-body {
      padding: 18px;
    }

    .stu-info-row {
      display: flex;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: 1px solid var(--stu-border-light);
    }

    .stu-info-row:last-child {
      border-bottom: none;
    }

    .stu-info-label {
      font-size: 0.85rem;
      color: var(--stu-text-muted);
    }

    .stu-info-value {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--stu-text-primary);
    }

    /* Guardian Card */
    .stu-guardian-card {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 16px;
      background: var(--stu-surface-secondary);
      border-radius: var(--stu-radius-sm);
      margin-bottom: 12px;
    }

    .stu-guardian-card:last-child {
      margin-bottom: 0;
    }

    .stu-guardian-avatar {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--stu-primary-soft);
      color: var(--stu-primary);
      border-radius: 50%;
      font-size: 1.2rem;
    }

    .stu-guardian-info {
      flex: 1;
    }

    .stu-guardian-name {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--stu-text-primary);
      margin-bottom: 2px;
    }

    .stu-guardian-role {
      font-size: 0.8rem;
      color: var(--stu-text-muted);
    }

    .stu-guardian-contact {
      display: flex;
      gap: 8px;
    }

    .stu-guardian-contact a {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--stu-surface);
      border: 1px solid var(--stu-border);
      border-radius: 50%;
      color: var(--stu-text-secondary);
      transition: var(--stu-transition-fast);
    }

    .stu-guardian-contact a:hover {
      background: var(--stu-primary);
      border-color: var(--stu-primary);
      color: var(--tk-primary-ink, #fff);
    }

    /* Empty State */
    .stu-empty-state {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 60px 24px;
      text-align: center;
    }

    .stu-empty-icon {
      width: 100px;
      height: 100px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--stu-surface-secondary);
      border-radius: 50%;
      color: var(--stu-text-muted);
      font-size: 2.5rem;
      margin-bottom: 24px;
    }

    .stu-empty-title {
      font-size: 1.25rem;
      font-weight: 600;
      color: var(--stu-text-primary);
      margin-bottom: 8px;
    }

    .stu-empty-text {
      font-size: 0.95rem;
      color: var(--stu-text-muted);
      max-width: 360px;
    }

    /* No Selection State */
    .stu-no-selection {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100%;
      min-height: 400px;
      text-align: center;
      color: var(--stu-text-muted);
    }

    .stu-no-selection i {
      font-size: 4rem;
      margin-bottom: 16px;
      opacity: 0.4;
    }

    .stu-no-selection h3 {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--stu-text-primary);
      margin-bottom: 8px;
    }

    .stu-no-selection p {
      font-size: 0.9rem;
      color: var(--stu-text-muted);
    }

    /* ============================================
       MODAL STYLES
       ============================================ */
    /* Modal look comes from .sp-dialog in glass.css; only the scroll limit is page-specific. */
    .stu-modal .modal-body {
      max-height: 70vh;
      overflow-y: auto;
    }

    /* Form Styles */
    .stu-form-section {
      margin-bottom: 24px;
    }

    .stu-form-section:last-child {
      margin-bottom: 0;
    }

    .stu-form-section-title {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--stu-text-primary);
      margin-bottom: 16px;
      padding-bottom: 8px;
      border-bottom: 1px solid var(--stu-border);
    }

    .stu-form-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }

    @media (max-width: 767px) {
      .stu-form-grid {
        grid-template-columns: 1fr;
      }
    }

    .stu-form-group {
      display: flex;
      flex-direction: column;
    }

    .stu-form-group.full-width {
      grid-column: 1 / -1;
    }

    .stu-form-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--stu-text-secondary);
      margin-bottom: 6px;
    }

    .stu-form-label .required {
      color: var(--stu-danger);
    }

    .stu-form-input,
    .stu-form-select {
      padding: 10px 14px;
      font-size: 0.9rem;
      color: var(--stu-text-primary);
      background: var(--stu-surface-secondary);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-sm);
      transition: var(--stu-transition);
    }

    .stu-form-input:focus,
    .stu-form-select:focus {
      outline: none;
      border-color: var(--stu-primary);
      background: var(--stu-surface);
      box-shadow: var(--stu-shadow-focus);
    }

    .stu-form-input.is-invalid,
    .stu-form-select.is-invalid {
      border-color: var(--stu-danger);
    }

    .stu-form-hint {
      font-size: 0.75rem;
      color: var(--stu-text-muted);
      margin-top: 4px;
    }

    /* ============================================
       LOADING STATES
       ============================================ */
    .stu-loading {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 60px;
      color: var(--stu-text-muted);
    }

    .stu-spinner {
      width: 40px;
      height: 40px;
      border: 3px solid var(--stu-border);
      border-top-color: var(--stu-primary);
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
      margin-bottom: 16px;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    /* ============================================
       TOAST NOTIFICATIONS
       ============================================ */
    .stu-toast-container {
      position: fixed;
      top: 24px;
      right: 24px;
      z-index: 9999;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .stu-toast {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 16px 20px;
      background: var(--stu-surface);
      border-radius: var(--stu-radius-md);
      box-shadow: var(--stu-shadow-lg);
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

    .stu-toast.success {
      border-left-color: var(--stu-success);
    }

    .stu-toast.error {
      border-left-color: var(--stu-danger);
    }

    .stu-toast.warning {
      border-left-color: var(--stu-warning);
    }

    .stu-toast-icon {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 1rem;
      flex-shrink: 0;
    }

    .stu-toast.success .stu-toast-icon {
      background: var(--stu-success-soft);
      color: var(--stu-success);
    }

    .stu-toast.error .stu-toast-icon {
      background: var(--stu-danger-soft);
      color: var(--stu-danger);
    }

    .stu-toast-content {
      flex: 1;
    }

    .stu-toast-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--stu-text-primary);
      margin-bottom: 2px;
    }

    .stu-toast-message {
      font-size: 0.85rem;
      color: var(--stu-text-secondary);
    }

    .stu-toast-close {
      width: 28px;
      height: 28px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: none;
      border: none;
      color: var(--stu-text-muted);
      cursor: pointer;
      border-radius: 50%;
      transition: var(--stu-transition-fast);
    }

    .stu-toast-close:hover {
      background: var(--stu-surface-secondary);
      color: var(--stu-text-primary);
    }

    /* ============================================
       CONTEXT MENU (Right-click)
       ============================================ */
    .stu-context-menu {
      position: fixed;
      background: var(--stu-surface);
      border: 1px solid var(--stu-border);
      border-radius: var(--stu-radius-sm);
      box-shadow: var(--stu-shadow-lg);
      padding: 8px 0;
      min-width: 180px;
      z-index: 9999;
      display: none;
    }

    .stu-context-menu.active {
      display: block;
    }

    .stu-context-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 16px;
      font-size: 0.85rem;
      color: var(--stu-text-secondary);
      cursor: pointer;
      transition: var(--stu-transition-fast);
    }

    .stu-context-item:hover {
      background: var(--stu-surface-secondary);
      color: var(--stu-text-primary);
    }

    .stu-context-item i {
      width: 18px;
      text-align: center;
    }

    .stu-context-item.danger {
      color: var(--stu-danger);
    }

    .stu-context-divider {
      height: 1px;
      background: var(--stu-border);
      margin: 8px 0;
    }

    /* ============================================
       RESPONSIVE ADJUSTMENTS
       ============================================ */
    @media (max-width: 991px) {
      .stu-detail-top {
        flex-direction: column;
        align-items: center;
        text-align: center;
      }

      .stu-detail-meta {
        justify-content: center;
      }

      .stu-detail-actions {
        margin-top: 16px;
      }

      .stu-quick-stats {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 767px) {
      .stu-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .stu-header-actions {
        width: 100%;
        justify-content: flex-start;
      }

      .stu-stats-bar {
        grid-template-columns: 1fr 1fr;
      }
    }

    /* ============================================
       CHECKBOX STYLES
       ============================================ */
    .stu-list-checkbox {
      flex-shrink: 0;
    }

    .stu-checkbox {
      width: 18px;
      height: 18px;
      border: 2px solid var(--stu-border);
      border-radius: 4px;
      cursor: pointer;
      transition: var(--stu-transition-fast);
      accent-color: var(--stu-primary);
    }

    .stu-checkbox:checked {
      border-color: var(--stu-primary);
    }

    .stu-list-item:has(.stu-checkbox:checked) {
      background: var(--stu-primary-soft);
      border-color: var(--stu-primary);
    }

    /* ============================================
       BULK ACTIONS BAR
       ============================================ */
    .stu-bulk-actions {
      position: fixed;
      left: 50%;
      bottom: 20px;
      z-index: 1040;
      transform: translateX(-50%);
      width: max-content;
      max-width: calc(100vw - 32px);
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 12px 10px 18px;
      background: var(--stu-surface, #111827);
      border: 1px solid var(--stu-primary);
      border-radius: 14px;
      box-shadow: var(--stu-shadow-lg, 0 12px 32px rgba(0, 0, 0, .28));
      animation: stuBarIn 0.2s cubic-bezier(0.23, 1, 0.32, 1);
    }

    @keyframes stuBarIn {
      from {
        opacity: 0;
        transform: translate(-50%, 12px);
      }
      to {
        opacity: 1;
        transform: translate(-50%, 0);
      }
    }

    @media (prefers-reduced-motion: reduce) {
      .stu-bulk-actions { animation: none; }
    }

    .stu-bulk-info {
      white-space: nowrap;
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--stu-primary);
    }

    .stu-bulk-buttons {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .stu-bulk-divider {
      width: 1px;
      height: 24px;
      background: var(--stu-primary);
      opacity: 0.3;
      margin: 0 4px;
    }

    .stu-bulk-actions .stu-btn {
      padding: 8px 14px;
      font-size: 0.8rem;
    }

    @media (max-width: 991px) {
      .stu-bulk-actions {
        flex-wrap: wrap;
      }

      .stu-bulk-info {
        width: 100%;
        margin-bottom: 8px;
      }

      .stu-bulk-buttons {
        width: 100%;
        justify-content: flex-start;
      }

      .stu-bulk-divider {
        display: none;
      }
    }

    /* ============================================
       SELECT ALL CHECKBOX
       ============================================ */
    .stu-select-all-row {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 16px;
      background: var(--stu-surface-secondary);
      border-bottom: 1px solid var(--stu-border);
      font-size: 0.85rem;
      color: var(--stu-text-secondary);
    }

    .stu-select-all-row label {
      cursor: pointer;
      user-select: none;
      color: var(--stu-text-primary);
      font-weight: 600;
    }

    .stu-select-hint {
      margin-left: auto;
      font-size: 0.75rem;
      color: var(--stu-text-secondary);
      text-align: right;
    }

    @media (max-width: 575px) {
      .stu-select-hint { display: none; }
    }

    .stu-active-filters {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      padding: 12px 16px;
      background: var(--stu-surface-secondary);
      border-radius: var(--stu-radius-sm);
      margin-top: 12px;
    }

    .stu-filter-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 10px 6px 12px;
      background: var(--stu-primary-soft);
      color: var(--stu-primary);
      border-radius: 20px;
      font-size: 0.8125rem;
      font-weight: 500;
      transition: var(--stu-transition);
    }

    .stu-filter-badge-warning {
      background: var(--stu-warning-soft);
      color: #92400E; /* dark amber: 7:1 on the pale tint; --stu-warning text was ~1.9:1 */
    }

    .stu-filter-badge-remove {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 18px;
      height: 18px;
      padding: 0;
      background: transparent;
      border: none;
      border-radius: 50%;
      color: inherit;
      cursor: pointer;
      transition: var(--stu-transition-fast);
    }

    .stu-filter-badge-remove:hover {
      background: rgba(0, 0, 0, 0.1);
    }

    .stu-clear-filters-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 6px 12px;
      background: transparent;
      border: 1px dashed var(--stu-border);
      border-radius: 20px;
      color: var(--stu-text-muted);
      font-size: 0.8125rem;
      cursor: pointer;
      transition: var(--stu-transition);
    }

    .stu-clear-filters-btn:hover {
      border-color: var(--stu-danger);
      color: var(--stu-danger);
      background: var(--stu-danger-soft);
    }

    .stu-filter-btn.active {
      background: var(--stu-primary-soft);
      color: var(--stu-primary);
      border-color: var(--stu-primary);
    }

    .stu-filter-btn.active i {
      transition: transform 0.2s ease;
    }
  </style>
@endsection

@section('content')
  @php
    // Defensive variable initialization
    $students = $students ?? collect([]);
    $classes = $classes ?? collect([]);
    $totalStudents = $totalStudents ?? 0;
    $maleStudents = $maleStudents ?? 0;
    $femaleStudents = $femaleStudents ?? 0;
    $newStudents = $newStudents ?? 0;
    $boardingStudents = $boardingStudents ?? 0;
    $dayStudents = $dayStudents ?? 0;
  @endphp

  <div class="container-xxl flex-grow-1 container-p-y">
  <div class="sp-page stu-hub">

    <!-- Page Header -->
    <x-sp.page-header eyebrow="Students" title="Students Hub" lede="Manage, track and monitor all student records.">
      <x-slot:actions>
        <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#exportModal">
          <i class="bx bx-export" aria-hidden="true"></i>
          Export
        </button>
        <a href="{{ route('bulk-students.index') }}" class="sp-button sp-quiet">
          <i class="bx bx-cloud-upload" aria-hidden="true"></i>
          Import students
        </a>
        <button type="button" class="sp-button sp-go" onclick="openStudentForm()">
          <i class="bx bx-plus" aria-hidden="true"></i>
          Add Student
        </button>
      </x-slot:actions>
    </x-sp.page-header>


    <!-- Stats Bar -->
    <div class="stu-stats-bar">
      <div class="stu-stat-card" data-filter="all">
        <div class="stu-stat-icon total">
          <i class="bx bx-group"></i>
        </div>
        <div class="stu-stat-content">
          <div class="stu-stat-value">{{ $totalStudents }}</div>
          <div class="stu-stat-label">Total Students</div>
        </div>
      </div>

      <div class="stu-stat-card" data-filter="male">
        <div class="stu-stat-icon male">
          <i class="bx bx-male-sign"></i>
        </div>
        <div class="stu-stat-content">
          <div class="stu-stat-value">{{ $maleStudents }}</div>
          <div class="stu-stat-label">Male Students</div>
        </div>
      </div>

      <div class="stu-stat-card" data-filter="female">
        <div class="stu-stat-icon female">
          <i class="bx bx-female-sign"></i>
        </div>
        <div class="stu-stat-content">
          <div class="stu-stat-value">{{ $femaleStudents }}</div>
          <div class="stu-stat-label">Female Students</div>
        </div>
      </div>

      <div class="stu-stat-card" data-filter="new">
        <div class="stu-stat-icon new">
          <i class="bx bx-star"></i>
        </div>
        <div class="stu-stat-content">
          <div class="stu-stat-value">{{ $newStudents }}</div>
          <div class="stu-stat-label">New Students</div>
        </div>
      </div>

      <div class="stu-stat-card" data-filter="boarding">
        <div class="stu-stat-icon boarding">
          <i class="bx bx-building-house"></i>
        </div>
        <div class="stu-stat-content">
          <div class="stu-stat-value">{{ $boardingStudents }}</div>
          <div class="stu-stat-label">Boarding</div>
        </div>
      </div>

      <div class="stu-stat-card" data-filter="day">
        <div class="stu-stat-icon day">
          <i class="bx bx-sun"></i>
        </div>
        <div class="stu-stat-content">
          <div class="stu-stat-value">{{ $dayStudents }}</div>
          <div class="stu-stat-label">Day Scholars</div>
        </div>
      </div>
    </div>

    <!-- Main Container -->
    <div class="stu-main-container">
      <!-- Left Panel - Student List -->
      <div class="stu-list-panel">
        <div class="stu-list-header">
          <div class="stu-list-title">
            <h3><i class="bx bx-list-ul"></i> Students</h3>
            <span class="stu-count-badge" id="listCount">
              @if(method_exists($students, 'total'))
                {{ $students->total() }} total
              @else
                {{ $students->count() }} total
              @endif
            </span>
          </div>

          <div class="stu-search-box">
            <i class="bx bx-search"></i>
            <input type="text"
                   class="stu-search-input"
                   id="studentSearch"
                   placeholder="Search by name or code...">
          </div>

          <div class="stu-filter-row">
            <select class="stu-filter-select" id="classFilter">
              <option value="">All Classes</option>
              @foreach($classes as $class)
                <option value="{{ $class->id }}">{{ $class->name }}</option>
              @endforeach
            </select>
            <select class="stu-filter-select" id="statusFilter">
              <option value="active">Active</option>
              <option value="inactive">Deactivated</option>
              <option value="">All Status</option>
            </select>
            <button type="button" class="stu-filter-btn" id="advancedFilterBtn" title="Advanced Filters">
              <i class="bx bx-filter-alt"></i>
            </button>
          </div>
        </div>

        <!-- Select all + hint -->
        @if($students->count() > 0)
          <div class="stu-select-all-row">
            <input type="checkbox" class="stu-checkbox" id="selectAllStudents" aria-label="Select every student on this page">
            <label for="selectAllStudents">Select all on this page</label>
            <span class="stu-select-hint">Tick students to edit, move, export or deactivate them together</span>
          </div>
        @endif

        <!-- Bulk Actions Bar (floats at the bottom once students are ticked) -->
        <div class="stu-bulk-actions" id="bulkActionsBar" role="toolbar" aria-label="Actions for ticked students" style="display: none;">
          <div class="stu-bulk-info">
            <span id="selectedCount">0</span> selected
          </div>
          <div class="stu-bulk-buttons">
            <button type="button" class="sp-button sp-quiet sp-sm" id="clearSelectionBtn">
              <i class="bx bx-x"></i> Clear
            </button>
            <div class="stu-bulk-divider"></div>
            <button type="button" class="sp-button sp-quiet sp-sm" onclick="openBulkOperations('edit')">
              <i class="bx bx-edit"></i> Edit
            </button>
            <button type="button" class="sp-button sp-quiet sp-sm" onclick="openBulkOperations('transfer')">
              <i class="bx bx-transfer"></i> Transfer
            </button>
            <button type="button" class="sp-button sp-quiet sp-sm" onclick="openBulkOperations('export')">
              <i class="bx bx-export"></i> Export
            </button>
            @if(\App\Services\SMS\SMSService::isConnected())
              @can('contact parents')
                <button type="button" class="sp-button sp-quiet sp-sm" onclick="openBulkOperations('contact')">
                  <i class="bx bx-message-rounded"></i> Text guardians
                </button>
              @endcan
            @endif
            <button type="button" class="sp-button sp-danger sp-sm" id="bulkDeactivateBtn" onclick="openBulkOperations('deactivate')">
              <i class="bx bx-user-x"></i> Deactivate
            </button>
          </div>
        </div>

        <div class="stu-list-body" id="studentList">
          @if($students->count() > 0)
            @foreach($students as $index => $student)
              <div
                class="stu-list-item {{ $loop->first ? 'active' : '' }} {{ $student->deactivated ? 'deactivated' : '' }}"
                data-student-id="{{ $student->id }}"
                data-student-name="{{ $student->first_name }} {{ $student->surname }}"
                data-student-code="{{ $student->student_code ?? $student->legacy_code ?? '' }}"
                data-class-id="{{ $student->class_id ?? '' }}"
                data-has-phone="{{ filled($student->parent_guardian_contact) ? 1 : 0 }}">
                <div class="stu-list-checkbox">
                  <input type="checkbox" class="stu-checkbox student-select-checkbox"
                         value="{{ $student->id }}"
                         id="select_{{ $student->id }}"
                         onclick="event.stopPropagation();">
                </div>
                <div class="stu-list-avatar {{ strtolower($student->gender ?? 'male') == 'male' ? 'male' : 'female' }}">
                  {{ substr($student->first_name ?? '', 0, 1) }}{{ substr($student->surname ?? '', 0, 1) }}
                </div>
                <div class="stu-list-info">
                  <div class="stu-list-name">{{ $student->first_name }} {{ $student->surname }}</div>
                  <div class="stu-list-meta">
                    {{ $student->display_code ?? 'N/A' }} •
                    {{ $student->formatted_class_name ?? 'Not Assigned' }}
                  </div>
                </div>
                <span class="stu-list-badge {{ $student->deactivated ? 'inactive' : 'active' }}">
                  {{ $student->deactivated ? 'Inactive' : 'Active' }}
                </span>
              </div>
            @endforeach
          @else
            <div class="stu-empty-state">
              <div class="stu-empty-icon">
                <i class="bx bx-user-x"></i>
              </div>
              <h6 class="stu-empty-title">No Students Found</h6>
              <p class="stu-empty-text">Add your first student to get started</p>
            </div>
          @endif
        </div>

        <!-- Pagination -->
        @if(method_exists($students, 'hasPages') && $students->hasPages())
          <div class="stu-pagination">
            <span class="stu-pagination-info">
              {{ $students->firstItem() ?? 0 }}-{{ $students->lastItem() ?? 0 }} of {{ $students->total() ?? 0 }}
            </span>
            <div class="stu-pagination-controls">
              <button class="stu-pagination-btn" {{ $students->onFirstPage() ? 'disabled' : '' }}
              data-page="{{ $students->currentPage() - 1 }}">
                <i class="bx bx-chevron-left"></i>
              </button>
              @for($i = 1; $i <= min(3, $students->lastPage()); $i++)
                <button class="stu-pagination-btn {{ $students->currentPage() == $i ? 'active' : '' }}"
                        data-page="{{ $i }}">{{ $i }}</button>
              @endfor
              @if($students->lastPage() > 3)
                <button class="stu-pagination-btn" disabled>...</button>
                <button
                  class="stu-pagination-btn {{ $students->currentPage() == $students->lastPage() ? 'active' : '' }}"
                  data-page="{{ $students->lastPage() }}">{{ $students->lastPage() }}</button>
              @endif
              <button class="stu-pagination-btn"
                      {{ $students->currentPage() == $students->lastPage() ? 'disabled' : '' }}
                      data-page="{{ $students->currentPage() + 1 }}">
                <i class="bx bx-chevron-right"></i>
              </button>
            </div>
          </div>
        @endif

        <div class="stu-list-footer">
          <div class="stu-list-footer-actions">
            <button type="button" class="sp-button sp-go" onclick="openStudentForm()">
              <i class="bx bx-plus"></i>
              Add Student
            </button>
            <a href="{{ route('bulk-students.index') }}" class="sp-button sp-quiet">
              <i class="bx bx-upload"></i>
              Import students
            </a>
          </div>
        </div>
      </div>

      <!-- Right Panel - Student Detail -->
      <div class="stu-detail-panel" id="detailPanel">
        <!-- Loading State -->
        <div class="stu-loading" id="detailLoading" style="display: none;">
          <div class="stu-spinner"></div>
          <span>Loading student details...</span>
        </div>

        @if($students->count() > 0)
          <!-- Detail Content -->
          <div id="detailContent">
            <!-- Detail Header -->
            <div class="stu-detail-header">
              <div class="stu-detail-top">
                <div class="stu-detail-avatar male" id="detailAvatar">--</div>
                <div class="stu-detail-info">
                  <h2 class="stu-detail-name">
                    <span id="detailName">Select a Student</span>
                    <span class="stu-detail-status active" id="detailStatus">Active</span>
                  </h2>
                  <div class="stu-detail-meta">
                    <span class="stu-detail-meta-item">
                      <i class="bx bx-id-card"></i>
                      <span id="detailCode">--</span>
                    </span>
                    <span class="stu-detail-meta-item">
                      <i class="bx bx-book"></i>
                      <span id="detailClass">--</span>
                    </span>
                    <span class="stu-detail-meta-item">
                      <i class="bx bx-user"></i>
                      <span id="detailGender">--</span>
                    </span>
                    <span class="stu-detail-meta-item">
                      <i class="bx bx-cake"></i>
                      <span id="detailAge">--</span>
                    </span>
                  </div>
                </div>
                <div class="stu-detail-actions">
                  <button type="button" class="sp-button sp-quiet" id="editStudentBtn">
                    <i class="bx bx-edit"></i>
                    Edit
                  </button>
                  <a href="#" class="sp-button sp-go" id="viewProfileBtn">
                    <i class="bx bx-show"></i>
                    Full Profile
                  </a>
                </div>
              </div>

              <!-- Quick Stats -->
              <div class="stu-quick-stats">
                <div class="stu-quick-stat">
                  <div class="stu-quick-stat-value" id="detailAttendance">--%</div>
                  <div class="stu-quick-stat-label">Attendance</div>
                </div>
                <div class="stu-quick-stat">
                  <div class="stu-quick-stat-value" id="detailBalance">--</div>
                  <div class="stu-quick-stat-label">Fees Balance</div>
                </div>
                <div class="stu-quick-stat">
                  <div class="stu-quick-stat-value" id="detailSection">--</div>
                  <div class="stu-quick-stat-label">Section</div>
                </div>
                <div class="stu-quick-stat">
                  <div class="stu-quick-stat-value" id="detailType">--</div>
                  <div class="stu-quick-stat-label">Type</div>
                </div>
              </div>
            </div>

            <!-- Detail Tabs -->
            <div class="stu-detail-tabs">
              <button class="stu-detail-tab active" data-tab="overview">Overview</button>
              <button class="stu-detail-tab" data-tab="guardian">Guardian</button>
              <button class="stu-detail-tab" data-tab="academics">Academics</button>
              <button class="stu-detail-tab" data-tab="fees">Fees</button>
              <button class="stu-detail-tab" data-tab="actions">Quick Actions</button>
            </div>

            <!-- Tab Content -->
            <div class="stu-tab-content">
              <!-- Overview Tab -->
              <div class="stu-tab-pane active" id="tab-overview">
                <div class="stu-info-grid">
                  <!-- Personal Information -->
                  <div class="stu-info-card">
                    <div class="stu-info-card-header">
                      <i class="bx bx-user"></i>
                      <h4>Personal Information</h4>
                    </div>
                    <div class="stu-info-card-body">
                      <div class="stu-info-row">
                        <span class="stu-info-label">Full Name</span>
                        <span class="stu-info-value" id="infoFullName">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">Date of Birth</span>
                        <span class="stu-info-value" id="infoDOB">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">Nationality</span>
                        <span class="stu-info-value" id="infoNationality">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">Religion</span>
                        <span class="stu-info-value" id="infoReligion">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">District</span>
                        <span class="stu-info-value" id="infoDistrict">--</span>
                      </div>
                    </div>
                  </div>

                  <!-- Academic Information -->
                  <div class="stu-info-card">
                    <div class="stu-info-card-header">
                      <i class="bx bx-book-open"></i>
                      <h4>Academic Information</h4>
                    </div>
                    <div class="stu-info-card-body">
                      <div class="stu-info-row">
                        <span class="stu-info-label">Student Code</span>
                        <span class="stu-info-value" id="infoCode">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">Class</span>
                        <span class="stu-info-value" id="infoClass">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">Section</span>
                        <span class="stu-info-value" id="infoSection">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">Student Type</span>
                        <span class="stu-info-value" id="infoType">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">Status</span>
                        <span class="stu-info-value" id="infoNewContinuing">--</span>
                      </div>
                    </div>
                  </div>

                  <!-- Identification -->
                  <div class="stu-info-card">
                    <div class="stu-info-card-header">
                      <i class="bx bx-id-card"></i>
                      <h4>Identification</h4>
                    </div>
                    <div class="stu-info-card-body">
                      <div class="stu-info-row">
                        <span class="stu-info-label">LIN</span>
                        <span class="stu-info-value" id="infoLIN">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">NIN</span>
                        <span class="stu-info-value" id="infoNIN">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">House</span>
                        <span class="stu-info-value" id="infoHouse">--</span>
                      </div>
                    </div>
                  </div>

                  <!-- Enrollment Info -->
                  <div class="stu-info-card">
                    <div class="stu-info-card-header">
                      <i class="bx bx-calendar"></i>
                      <h4>Enrollment</h4>
                    </div>
                    <div class="stu-info-card-body">
                      <div class="stu-info-row">
                        <span class="stu-info-label">Enrolled On</span>
                        <span class="stu-info-value" id="infoEnrolledAt">--</span>
                      </div>
                      <div class="stu-info-row">
                        <span class="stu-info-label">Term of study</span>
                        <span class="stu-info-value" id="infoEntryTerm">--</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Guardian Tab -->
              <div class="stu-tab-pane" id="tab-guardian">
                <div class="stu-info-card">
                  <div class="stu-info-card-header">
                    <i class="bx bx-group"></i>
                    <h4>Guardian Information</h4>
                  </div>
                  <div class="stu-info-card-body" id="guardianContent">
                    <div class="stu-guardian-card">
                      <div class="stu-guardian-avatar">
                        <i class="bx bx-user"></i>
                      </div>
                      <div class="stu-guardian-info">
                        <div class="stu-guardian-name" id="guardianName">--</div>
                        <div class="stu-guardian-role">Parent/Guardian</div>
                      </div>
                      <div class="stu-guardian-contact">
                        <a href="#" id="guardianPhone" title="Call">
                          <i class="bx bx-phone"></i>
                        </a>
                        <a href="#" id="guardianSMS" title="Send SMS">
                          <i class="bx bx-message-rounded"></i>
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Academics Tab -->
              <div class="stu-tab-pane" id="tab-academics">
                <div class="stu-empty-state">
                  <div class="stu-empty-icon">
                    <i class="bx bx-book-reader"></i>
                  </div>
                  <h6 class="stu-empty-title">Academic Records</h6>
                  <p class="stu-empty-text">View full academic history on the student profile page.</p>
                  <a href="#" class="sp-button sp-go mt-3" id="viewAcademicsBtn">
                    <i class="bx bx-show"></i>
                    View Full Profile
                  </a>
                </div>
              </div>

              <!-- Fees Tab -->
              <div class="stu-tab-pane" id="tab-fees">
                <div class="stu-empty-state">
                  <div class="stu-empty-icon">
                    <i class="bx bx-money"></i>
                  </div>
                  <h6 class="stu-empty-title">Fees Information</h6>
                  <p class="stu-empty-text">Fee payment history and balance details.</p>
                  <a href="#" class="sp-button sp-go mt-3" id="viewFeesBtn">
                    <i class="bx bx-show"></i>
                    View Fee Details
                  </a>
                </div>
              </div>

              <!-- Actions Tab -->
              <div class="stu-tab-pane" id="tab-actions">
                <div class="stu-info-grid">
                  <div class="stu-info-card">
                    <div class="stu-info-card-header">
                      <i class="bx bx-cog"></i>
                      <h4>Student Actions</h4>
                    </div>
                    <div class="stu-info-card-body">
                      <div style="display: flex; flex-direction: column; gap: 12px;">
                        <button type="button" class="sp-button sp-quiet sp-sm" id="actionEdit"
                                style="justify-content: flex-start;">
                          <i class="bx bx-edit"></i>
                          Edit Student Details
                        </button>
                        <a href="#" class="sp-button sp-quiet sp-sm" id="actionContact"
                           style="justify-content: flex-start;">
                          <i class="bx bx-message-rounded"></i>
                          Contact Parent/Guardian
                        </a>
                        <a href="#" class="sp-button sp-quiet sp-sm" id="actionIntervention"
                           style="justify-content: flex-start;">
                          <i class="bx bx-support"></i>
                          Create Intervention
                        </a>
                        <a href="#" class="sp-button sp-quiet sp-sm" id="actionProfile"
                           style="justify-content: flex-start;">
                          <i class="bx bx-show"></i>
                          View Full Profile
                        </a>
                        <hr style="margin: 8px 0; border-color: var(--stu-border);">
                        <button type="button" class="sp-button sp-sm" id="actionDeactivate"
                                style="justify-content: flex-start; color: var(--stu-danger); background: var(--stu-danger-soft); border: 1px solid var(--stu-danger);">
                          <i class="bx bx-user-x"></i>
                          Deactivate Student
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        @else
          <div class="stu-no-selection">
            <i class="bx bx-user-plus"></i>
            <h3>No Students Yet</h3>
            <p>Add your first student to get started with the Students Hub.</p>
            <button type="button" class="sp-button sp-go mt-3" onclick="openStudentForm()">
              <i class="bx bx-plus"></i>
              Add First Student
            </button>
          </div>
        @endif
      </div>
    </div>
  </div>
  </div>

  <!-- Add Student Modal -->
  <div class="modal fade stu-modal sp-dialog" id="addStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-user-plus"></i>
            Add New Student
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form action="{{ route('students.store') }}" method="POST" id="addStudentForm">
            @csrf

            <!-- Personal Information -->
            <div class="stu-form-section">
              <h6 class="stu-form-section-title">Personal Information</h6>
              <div class="stu-form-grid">
                <div class="stu-form-group">
                  <label class="stu-form-label">First Name <span class="required">*</span></label>
                  <input type="text" class="stu-form-input" name="first_name" required>
                </div>
                <div class="stu-form-group">
                  <label class="stu-form-label">Surname <span class="required">*</span></label>
                  <input type="text" class="stu-form-input" name="surname" required>
                </div>
                <div class="stu-form-group full-width">
                  <label class="stu-form-label">Other Names</label>
                  <input type="text" class="stu-form-input" name="other_names">
                </div>
                <div class="stu-form-group">
                  <label class="stu-form-label">Gender <span class="required">*</span></label>
                  <select class="stu-form-select" name="gender" required>
                    <option value="">Select...</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                  </select>
                </div>
                <div class="stu-form-group">
                  <label class="stu-form-label">Date of Birth <span class="required">*</span></label>
                  <input type="date" class="stu-form-input" name="date_of_birth" required>
                </div>
              </div>
            </div>

            <!-- Demographics -->
            <div class="stu-form-section">
              <h6 class="stu-form-section-title">Demographics</h6>
              <div class="stu-form-grid">
                <div class="stu-form-group">
                  <label class="stu-form-label">Nationality <span class="required">*</span></label>
                  <select class="stu-form-select" name="nationality" required>
                    <option value="">Select...</option>
                    <option value="Ugandan">Ugandan</option>
                    <option value="Kenyan">Kenyan</option>
                    <option value="Tanzanian">Tanzanian</option>
                    <option value="Rwandan">Rwandan</option>
                    <option value="Other">Other</option>
                  </select>
                </div>
                <div class="stu-form-group">
                  <label class="stu-form-label">Religion <span class="required">*</span></label>
                  <select class="stu-form-select" name="religion" required>
                    <option value="">Select...</option>
                    <option value="Christianity">Christianity</option>
                    <option value="Islam">Islam</option>
                    <option value="Other">Other</option>
                  </select>
                </div>
                <div class="stu-form-group full-width">
                  <label class="stu-form-label">District <span class="required">*</span></label>
                  <input type="text" class="stu-form-input" name="district" required>
                </div>
              </div>
            </div>

            <!-- Academic Information -->
            <div class="stu-form-section">
              <h6 class="stu-form-section-title">Academic Information</h6>
              <div class="stu-form-grid">
                <div class="stu-form-group">
                  <label class="stu-form-label">Class <span class="required">*</span></label>
                  <select class="stu-form-select" name="class" required>
                    <option value="">Select...</option>
                    @foreach($classes as $class)
                      <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="stu-form-group">
                  <label class="stu-form-label">Section <span class="required">*</span></label>
                  <select class="stu-form-select" name="section" required>
                    <option value="">Select...</option>
                    <option value="Day">Day</option>
                    <option value="Boarding">Boarding</option>
                  </select>
                </div>
                @if(Auth::user() && Auth::user()->school && Auth::user()->school->type === 'secondary')
                  <div class="stu-form-group">
                    <label class="stu-form-label">Student Type <span class="required">*</span></label>
                    <select class="stu-form-select" name="student_type" required>
                      <option value="">Select...</option>
                      <option value="Default">Default</option>
                      <option value="USE">USE</option>
                      <option value="Non-USE">Non-USE</option>
                      <option value="UPOLET">UPOLET</option>
                      <option value="Non-UPOLET">Non-UPOLET</option>
                    </select>
                  </div>
                @else
                  <input type="hidden" name="student_type" value="Default">
                @endif
                <div class="stu-form-group">
                  <label class="stu-form-label">Student Status <span class="required">*</span></label>
                  <select class="stu-form-select" name="new_continuing" required>
                    <option value="">Select...</option>
                    <option value="New">New</option>
                    <option value="Continuing">Continuing</option>
                    <option value="Returning">Returning</option>
                  </select>
                </div>
                @if(isset($currentTerm))
                  <input type="hidden" name="term_id" value="{{ $currentTerm->id }}">
                @endif
              </div>
            </div>

            <!-- Guardian Information -->
            <div class="stu-form-section">
              <h6 class="stu-form-section-title">Guardian Information</h6>
              <div class="stu-form-grid">
                <div class="stu-form-group">
                  <label class="stu-form-label">Guardian Name <span class="required">*</span></label>
                  <input type="text" class="stu-form-input" name="parent_guardian" required>
                </div>
                <div class="stu-form-group">
                  <label class="stu-form-label">Guardian Contact <span class="required">*</span></label>
                  <input type="tel" class="stu-form-input" name="parent_guardian_contact" required
                         placeholder="07XX XXX XXX">
                </div>
              </div>
            </div>

            <!-- Additional Information -->
            <div class="stu-form-section">
              <h6 class="stu-form-section-title">Additional Information (Optional)</h6>
              <div class="stu-form-grid">
                <div class="stu-form-group">
                  <label class="stu-form-label">House</label>
                  <input type="text" class="stu-form-input" name="house">
                </div>
                <div class="stu-form-group">
                  <label class="stu-form-label">LIN</label>
                  <input type="text" class="stu-form-input" name="LIN" placeholder="Learner ID Number">
                </div>
                <div class="stu-form-group full-width">
                  <label class="stu-form-label">NIN</label>
                  <input type="text" class="stu-form-input" name="NIN" placeholder="National ID Number">
                </div>
              </div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" form="addStudentForm" class="sp-button sp-go">
            <i class="bx bx-plus"></i>
            Add Student
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Deactivation Modal -->
  <div class="modal fade stu-modal sp-dialog" id="deactivateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-user-x text-danger"></i>
            Deactivate Student
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="deactivateForm" method="POST">
          @csrf
          <div class="modal-body">
            <p>Are you sure you want to deactivate <strong id="deactivateStudentName"></strong>?</p>
            <div class="stu-form-group">
              <label class="stu-form-label">Reason for Deactivation <span class="required">*</span></label>
              <textarea class="stu-form-input" name="deactivation_reason" rows="3" required
                        placeholder="Please provide a reason..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-danger-solid">
              <i class="bx bx-user-x"></i>
              Deactivate
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Bulk Deactivation Modal -->
  <div class="modal fade stu-modal sp-dialog" id="bulkDeactivateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-user-x text-warning"></i>
            Bulk Deactivate Students
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="bulkDeactivateForm" method="POST" action="{{ route('students.bulk-deactivate') }}">
          @csrf
          <input type="hidden" name="student_ids" id="bulkDeactivationStudentIds">
          <div class="modal-body">
            <div class="spn-note spn-warning mb-3">
              <i class="bx bx-error-circle"></i>
              <div>You are about to deactivate <strong id="bulkDeactivateCount">0</strong> students.</div>
            </div>
            <div class="stu-form-group">
              <label class="stu-form-label">Reason for Bulk Deactivation <span class="required">*</span></label>
              <textarea class="stu-form-input" name="deactivation_reason" rows="3" required
                        placeholder="Please provide a reason for deactivating these students..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-danger-solid">
              <i class="bx bx-user-x"></i>
              Deactivate Selected
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Export Modal -->
  <div class="modal fade stu-modal sp-dialog" id="exportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-export"></i>
            Export Students
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="exportForm" method="GET" action="{{ route('students.export') }}">
          <div class="modal-body">
            <p class="text-muted mb-4">Export student data with their codes. Filter by class and gender if needed.</p>

            <div class="stu-form-group" style="margin-bottom: 16px;">
              <label class="stu-form-label">Filter by Class</label>
              <select class="stu-form-select" name="class_id">
                <option value="">All Classes</option>
                @foreach($classes as $class)
                  <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
              </select>
            </div>

            <div class="stu-form-group">
              <label class="stu-form-label">Filter by Gender</label>
              <select class="stu-form-select" name="gender">
                <option value="">All Genders</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-download"></i>
              Export Students
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Reactivation Modals for Deactivated Students -->
  @foreach($students as $student)
    @if($student->deactivated)
      <div class="modal fade stu-modal sp-dialog" id="reactivationModal{{ $student->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">
                <i class="bx bx-user-check text-success"></i>
                Reactivate Student
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('students.reactivate', ['id' => $student->id]) }}">
              @csrf
              <div class="modal-body">
                <p>Are you sure you want to reactivate
                  <strong>{{ $student->first_name }} {{ $student->surname }}</strong>?</p>
                <div class="stu-form-group">
                  <label class="stu-form-label">Reason for Reactivation <span class="required">*</span></label>
                  <textarea class="stu-form-input" name="reactivation_reason" rows="3" required
                            placeholder="Please provide a reason..."></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-button sp-go">
                  <i class="bx bx-user-check"></i>
                  Reactivate
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif
  @endforeach

  <!-- Context Menu -->
  <div class="stu-context-menu" id="contextMenu">
    <div class="stu-context-item" data-action="view">
      <i class="bx bx-show"></i>
      View Profile
    </div>
    <div class="stu-context-item" data-action="edit">
      <i class="bx bx-edit"></i>
      Edit Student
    </div>
    <div class="stu-context-item" data-action="contact">
      <i class="bx bx-message-rounded"></i>
      Contact Guardian
    </div>
    <div class="stu-context-divider"></div>
    <div class="stu-context-item danger" data-action="deactivate">
      <i class="bx bx-user-x"></i>
      Deactivate
    </div>
    <div class="stu-context-item" data-action="reactivate" style="display: none; color: var(--stu-success);">
      <i class="bx bx-user-check"></i>
      Reactivate
    </div>
  </div>

  <!-- Toast Container -->
  <div class="stu-toast-container" id="toastContainer"></div>

  <!-- Student Form Slide-Over Panel -->
  @include('content.students.student-form')

  <!-- Bulk Operations Panel -->
  @include('content.students.bulk-operations-panel')
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"
          onerror="console.warn('Local flatpickr not found, will try CDN')"></script>
  <script>
    // Fallback to CDN if local flatpickr failed to load
    (function() {
      if (typeof window.flatpickr === 'undefined') {
        var s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/flatpickr';
        s.onload = function() {
          console.log('Flatpickr loaded from CDN');
        };
        s.onerror = function() {
          console.warn('Flatpickr CDN failed to load');
        };
        document.head.appendChild(s);
      }
    })();
  </script>
@endsection

@section('page-script')
  <script>
    // School type for conditional rendering
    const schoolType = '{{ Auth::user()->school->type ?? "primary" }}';

    document.addEventListener('DOMContentLoaded', function() {
      // Initialize filters from URL parameters
      function initializeFiltersFromURL() {
        const urlParams = new URLSearchParams(window.location.search);

        // Class filter
        const classFilter = document.getElementById('classFilter');
        const classId = urlParams.get('class_id');
        if (classFilter && classId) {
          classFilter.value = classId;
        }

        // Status filter - handle both 'status' and 'search_deactivated' params
        const statusFilter = document.getElementById('statusFilter');
        if (statusFilter) {
          const status = urlParams.get('status');
          const searchDeactivated = urlParams.get('search_deactivated');

          if (status === 'inactive' || searchDeactivated === '1' || searchDeactivated === 'true') {
            statusFilter.value = 'inactive';
          } else if (status === 'active') {
            statusFilter.value = 'active';
          } else if (status === '' || urlParams.has('status')) {
            statusFilter.value = ''; // All status
          } else {
            statusFilter.value = 'active'; // Default to active
          }
        }

        // Update active filter indicators
        updateActiveFilterIndicators();

        // Show advanced filter button as active if any advanced filters are applied
        const advancedFilterBtn = document.getElementById('advancedFilterBtn');
        if (advancedFilterBtn) {
          const hasAdvancedFilters = urlParams.has('gender') || urlParams.has('section') ||
                                     urlParams.has('new_continuing') || urlParams.has('student_type');
          if (hasAdvancedFilters) {
            advancedFilterBtn.classList.add('active');
          }
        }
      }

// Show/update active filter badges
      function updateActiveFilterIndicators() {
        const urlParams = new URLSearchParams(window.location.search);
        const activeFiltersContainer = document.getElementById('activeFiltersContainer');

        // Create container if it doesn't exist
        if (!activeFiltersContainer) {
          const filterRow = document.querySelector('.stu-filter-row');
          if (filterRow) {
            const container = document.createElement('div');
            container.id = 'activeFiltersContainer';
            container.className = 'stu-active-filters';
            filterRow.parentNode.insertBefore(container, filterRow.nextSibling);
          }
        }

        const container = document.getElementById('activeFiltersContainer');
        if (!container) return;

        container.innerHTML = '';
        let hasActiveFilters = false;

        // Class filter badge
        const classId = urlParams.get('class_id');
        if (classId) {
          const classFilter = document.getElementById('classFilter');
          const className = classFilter ? classFilter.options[classFilter.selectedIndex]?.text : 'Class';

          const badge = createFilterBadge('class', `Class: ${className}`, () => {
            removeFilterParam('class_id');
          });
          container.appendChild(badge);
          hasActiveFilters = true;
        }

        // Gender filter badge
        const gender = urlParams.get('gender');
        if (gender) {
          const badge = createFilterBadge('gender', `Gender: ${gender}`, () => {
            removeFilterParam('gender');
          });
          container.appendChild(badge);
          hasActiveFilters = true;
        }

        // Section filter badge
        const section = urlParams.get('section');
        if (section) {
          const badge = createFilterBadge('section', `Section: ${section}`, () => {
            removeFilterParam('section');
          });
          container.appendChild(badge);
          hasActiveFilters = true;
        }

        // Enrollment status filter badge (new_continuing)
        const newContinuing = urlParams.get('new_continuing');
        if (newContinuing) {
          const badge = createFilterBadge('new_continuing', `Enrollment: ${newContinuing}`, () => {
            removeFilterParam('new_continuing');
          });
          container.appendChild(badge);
          hasActiveFilters = true;
        }

        // Scholar type filter badge (student_type)
        const studentType = urlParams.get('student_type');
        if (studentType) {
          const badge = createFilterBadge('student_type', `Scholar: ${studentType}`, () => {
            removeFilterParam('student_type');
          });
          container.appendChild(badge);
          hasActiveFilters = true;
        }

        // Status filter badge (only show if viewing deactivated)
        const status = urlParams.get('status');
        const searchDeactivated = urlParams.get('search_deactivated');
        if (status === 'inactive' || searchDeactivated === '1') {
          const badge = createFilterBadge('status', 'Showing: Deactivated Students', () => {
            removeFilterParam('status');
            removeFilterParam('search_deactivated');
          });
          badge.classList.add('stu-filter-badge-warning');
          container.appendChild(badge);
          hasActiveFilters = true;
        }

        // Clear all button
        if (hasActiveFilters) {
          const clearAllBtn = document.createElement('button');
          clearAllBtn.className = 'stu-clear-filters-btn';
          clearAllBtn.innerHTML = '<i class="bx bx-x"></i> Clear All';
          clearAllBtn.onclick = clearAllFilters;
          container.appendChild(clearAllBtn);
        }

        container.style.display = hasActiveFilters ? 'flex' : 'none';
      }

      function createFilterBadge(type, text, onRemove) {
        const badge = document.createElement('span');
        badge.className = 'stu-filter-badge';
        badge.dataset.filterType = type;
        badge.innerHTML = `
        ${text}
        <button type="button" class="stu-filter-badge-remove" aria-label="Remove filter">
            <i class="bx bx-x"></i>
        </button>
    `;
        badge.querySelector('.stu-filter-badge-remove').onclick = (e) => {
          e.stopPropagation();
          onRemove();
        };
        return badge;
      }

      function removeFilterParam(param) {
        const url = new URL(window.location.href);
        url.searchParams.delete(param);
        window.location.href = url.toString();
      }

      function clearAllFilters() {
        const url = new URL(window.location.href);
        url.search = ''; // Remove all query params
        window.location.href = url.toString();
      }

// Advanced Filter Panel Toggle
      function initializeAdvancedFilter() {
        const advancedFilterBtn = document.getElementById('advancedFilterBtn');
        const advancedFilterPanel = document.getElementById('advancedFilterPanel');

        if (advancedFilterBtn) {
          advancedFilterBtn.addEventListener('click', function() {
            // Toggle panel visibility
            if (advancedFilterPanel) {
              const isVisible = advancedFilterPanel.classList.contains('active');
              advancedFilterPanel.classList.toggle('active');
              this.classList.toggle('active');

              // Animate icon rotation
              const icon = this.querySelector('i');
              if (icon) {
                icon.style.transform = isVisible ? 'rotate(0deg)' : 'rotate(180deg)';
              }
            } else {
              // If no panel exists, show a toast or create one
              showAdvancedFilterModal();
            }
          });
        }
      }

// Show advanced filter as a modal (if no panel exists)
      function showAdvancedFilterModal() {
        // Check if modal already exists
        let modal = document.getElementById('advancedFilterModal');

        if (!modal) {
          // Create modal with hub-consistent styling
          modal = document.createElement('div');
          modal.id = 'advancedFilterModal';
          modal.className = 'modal fade';
          modal.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border: none; border-radius: var(--stu-radius-lg); box-shadow: var(--stu-shadow-lg); overflow: hidden;">
                    <div class="modal-header" style="background: var(--stu-surface-secondary); border-bottom: 1px solid var(--stu-border); padding: 16px 20px;">
                        <h5 class="modal-title" style="font-size: 1rem; font-weight: 600; color: var(--stu-text-primary); display: flex; align-items: center; gap: 8px;">
                            <i class="bx bx-filter-alt" style="font-size: 1.25rem; color: var(--stu-primary);"></i>
                            Advanced Filters
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" style="opacity: 0.5;"></button>
                    </div>
                    <div class="modal-body" style="padding: 20px;">
                        <form id="advancedFilterForm">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div class="stu-form-group">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 500; color: var(--stu-text-secondary); margin-bottom: 6px;">Gender</label>
                                    <select class="stu-filter-select" name="gender" id="advFilterGender" style="width: 100%; padding: 10px 12px;">
                                        <option value="">All Genders</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                </div>
                                <div class="stu-form-group">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 500; color: var(--stu-text-secondary); margin-bottom: 6px;">Section</label>
                                    <select class="stu-filter-select" name="section" id="advFilterSection" style="width: 100%; padding: 10px 12px;">
                                        <option value="">All Sections</option>
                                        <option value="Day">Day</option>
                                        <option value="Boarding">Boarding</option>
                                    </select>
                                </div>
                                <div class="stu-form-group">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 500; color: var(--stu-text-secondary); margin-bottom: 6px;">Enrollment Status</label>
                                    <select class="stu-filter-select" name="new_continuing" id="advFilterType" style="width: 100%; padding: 10px 12px;">
                                        <option value="">All Statuses</option>
                                        <option value="New">New</option>
                                        <option value="Continuing">Continuing</option>
                                        <option value="Returning">Returning</option>
                                    </select>
                                </div>
                                <div class="stu-form-group">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 500; color: var(--stu-text-secondary); margin-bottom: 6px;">Scholar Type</label>
                                    <select class="stu-filter-select" name="student_type" id="advFilterScholar" style="width: 100%; padding: 10px 12px;">
                                        <option value="">All Types</option>
                                        <option value="Default">Default</option>
                                        ${schoolType === 'secondary' ? `
                                          <option value="USE">USE</option>
                                          <option value="Non-USE">Non-USE</option>
                                          <option value="UPOLET">UPOLET</option>
                                          <option value="Non-UPOLET">Non-UPOLET</option>
                                        ` : `
                                          <option value="UPE">UPE</option>
                                          <option value="Non-UPE">Non-UPE</option>
                                        `}
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer" style="background: var(--stu-surface-secondary); border-top: 1px solid var(--stu-border); padding: 12px 20px; display: flex; justify-content: flex-end; gap: 8px;">
                        <button type="button" data-bs-dismiss="modal" style="padding: 8px 16px; font-size: 0.85rem; font-weight: 500; color: var(--stu-text-secondary); background: var(--stu-surface); border: 1px solid var(--stu-border); border-radius: var(--stu-radius-sm); cursor: pointer; transition: var(--stu-transition);">
                            Cancel
                        </button>
                        <button type="button" id="advFilterResetBtn" style="padding: 8px 16px; font-size: 0.85rem; font-weight: 500; color: var(--stu-danger); background: var(--stu-danger-soft); border: 1px solid transparent; border-radius: var(--stu-radius-sm); cursor: pointer; transition: var(--stu-transition); display: flex; align-items: center; gap: 4px;">
                            <i class="bx bx-refresh"></i> Reset
                        </button>
                        <button type="button" id="advFilterApplyBtn" style="padding: 8px 16px; font-size: 0.85rem; font-weight: 500; color: white; background: var(--stu-primary); border: 1px solid var(--stu-primary); border-radius: var(--stu-radius-sm); cursor: pointer; transition: var(--stu-transition); display: flex; align-items: center; gap: 4px;">
                            <i class="bx bx-check"></i> Apply Filters
                        </button>
                    </div>
                </div>
            </div>
        `;
          document.body.appendChild(modal);

          // Initialize values from URL
          const urlParams = new URLSearchParams(window.location.search);
          document.getElementById('advFilterGender').value = urlParams.get('gender') || '';
          document.getElementById('advFilterSection').value = urlParams.get('section') || '';
          document.getElementById('advFilterType').value = urlParams.get('new_continuing') || '';
          document.getElementById('advFilterScholar').value = urlParams.get('student_type') || '';

          // Attach event listeners to buttons (can't use onclick in template since functions are in closure)
          document.getElementById('advFilterResetBtn').addEventListener('click', clearAdvancedFilters);
          document.getElementById('advFilterApplyBtn').addEventListener('click', applyAdvancedFilters);
        }

        new bootstrap.Modal(modal).show();
      }

      function applyAdvancedFilters() {
        const url = new URL(window.location.href);

        const gender = document.getElementById('advFilterGender')?.value;
        const section = document.getElementById('advFilterSection')?.value;
        const type = document.getElementById('advFilterType')?.value;
        const scholar = document.getElementById('advFilterScholar')?.value;

        if (gender) url.searchParams.set('gender', gender);
        else url.searchParams.delete('gender');

        if (section) url.searchParams.set('section', section);
        else url.searchParams.delete('section');

        if (type) url.searchParams.set('new_continuing', type);
        else url.searchParams.delete('new_continuing');

        if (scholar) url.searchParams.set('student_type', scholar);
        else url.searchParams.delete('student_type');

        window.location.href = url.toString();
      }

      function clearAdvancedFilters() {
        document.getElementById('advFilterGender').value = '';
        document.getElementById('advFilterSection').value = '';
        document.getElementById('advFilterType').value = '';
        document.getElementById('advFilterScholar').value = '';
      }

      // Updated applyFilters function - uses 'status' param consistently
      function applyFilters() {
        const classId = document.getElementById('classFilter')?.value || '';
        const status = document.getElementById('statusFilter')?.value || '';

        let url = new URL(window.location.href);

        // Class filter
        if (classId) url.searchParams.set('class_id', classId);
        else url.searchParams.delete('class_id');

        // Status filter - use 'status' param consistently
        if (status) {
          url.searchParams.set('status', status);
          url.searchParams.delete('search_deactivated'); // Remove old param
        } else {
          url.searchParams.delete('status');
          url.searchParams.delete('search_deactivated');
        }

        window.location.href = url.toString();
      }

      // Call initialization functions
      initializeFiltersFromURL();
      initializeAdvancedFilter();


      // State
      let currentStudentId = null;
      let contextMenuStudentId = null;

      // Elements
      const studentList = document.querySelectorAll('.stu-list-item');
      const detailLoading = document.getElementById('detailLoading');
      const detailContent = document.getElementById('detailContent');
      const contextMenu = document.getElementById('contextMenu');
      const bulkActionsBar = document.getElementById('bulkActionsBar');
      // The list panel's glass blur would pin a fixed bar inside it; float it from the body instead.
      if (bulkActionsBar) document.body.appendChild(bulkActionsBar);
      const studentCheckboxes = document.querySelectorAll('.student-select-checkbox');

      // Load first student on page load
      const firstStudent = document.querySelector('.stu-list-item');
      if (firstStudent) {
        currentStudentId = firstStudent.dataset.studentId;
        loadStudentDetails(currentStudentId);
      }

      // Student list click handler
      studentList.forEach(item => {
        item.addEventListener('click', function(e) {
          // Ignore clicks on checkbox
          if (e.target.classList.contains('stu-checkbox') || e.target.classList.contains('student-select-checkbox')) {
            return;
          }
          if (e.button === 2) return; // Ignore right-clicks

          const studentId = this.dataset.studentId;
          if (studentId === currentStudentId) return;

          // Update active state
          studentList.forEach(i => i.classList.remove('active'));
          this.classList.add('active');

          currentStudentId = studentId;
          loadStudentDetails(studentId);
        });

        // Right-click context menu
        item.addEventListener('contextmenu', function(e) {
          e.preventDefault();
          contextMenuStudentId = this.dataset.studentId;

          // Check if student is deactivated
          const isDeactivated = this.classList.contains('deactivated');
          const deactivateItem = contextMenu.querySelector('[data-action="deactivate"]');
          const reactivateItem = contextMenu.querySelector('[data-action="reactivate"]');

          if (deactivateItem) deactivateItem.style.display = isDeactivated ? 'none' : 'flex';
          if (reactivateItem) reactivateItem.style.display = isDeactivated ? 'flex' : 'none';

          contextMenu.style.left = e.pageX + 'px';
          contextMenu.style.top = e.pageY + 'px';
          contextMenu.classList.add('active');
        });
      });

      // Bulk selection handling
      studentCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateBulkActionsBar);
      });

      function updateBulkActionsBar() {
        const checkedBoxes = document.querySelectorAll('.student-select-checkbox:checked');
        const count = checkedBoxes.length;

        if (selectAll) {
          selectAll.checked = count > 0 && count === studentCheckboxes.length;
          selectAll.indeterminate = count > 0 && count < studentCheckboxes.length;
        }

        if (count > 0) {
          bulkActionsBar.style.display = 'flex';
          const selectedCountEl = document.getElementById('selectedCount');
          if (selectedCountEl) selectedCountEl.textContent = count;
        } else {
          bulkActionsBar.style.display = 'none';
        }
      }

      // Clear selection
      document.getElementById('clearSelectionBtn')?.addEventListener('click', function() {
        studentCheckboxes.forEach(cb => cb.checked = false);
        updateBulkActionsBar();
      });

      // Select every student on this page
      const selectAll = document.getElementById('selectAllStudents');
      selectAll?.addEventListener('change', function() {
        studentCheckboxes.forEach(cb => cb.checked = this.checked);
        updateBulkActionsBar();
      });

      // Close context menu on click outside
      document.addEventListener('click', function(e) {
        if (!contextMenu.contains(e.target)) {
          contextMenu.classList.remove('active');
        }
      });

      // Context menu actions
      document.querySelectorAll('.stu-context-item').forEach(item => {
        item.addEventListener('click', function() {
          const action = this.dataset.action;
          handleContextAction(action, contextMenuStudentId);
          contextMenu.classList.remove('active');
        });
      });

      // Load student details via AJAX
      function loadStudentDetails(studentId) {
        if (detailLoading) detailLoading.style.display = 'flex';
        if (detailContent) detailContent.style.opacity = '0.5';

        fetch(`{{ url('/students') }}/${studentId}/quick-view`, {
          method: 'GET',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              updateDetailPanel(data.data);
            } else {
            }
          })
          .catch(error => {
            console.error('Error:', error);
          })
          .finally(() => {
            if (detailLoading) detailLoading.style.display = 'none';
            if (detailContent) detailContent.style.opacity = '1';
          });
      }

      // Update detail panel with student data
      function updateDetailPanel(data) {
        const student = data.student;

        // Update avatar
        const avatar = document.getElementById('detailAvatar');
        if (avatar) {
          avatar.textContent = student.initials || '--';
          avatar.className = 'stu-detail-avatar ' + (student.gender?.toLowerCase() === 'male' ? 'male' : 'female');
        }

        // Update header info
        const setContent = (id, value) => {
          const el = document.getElementById(id);
          if (el) el.textContent = value || '--';
        };

        setContent('detailName', student.full_name);
        setContent('detailCode', student.student_code);
        setContent('detailClass', student.formatted_class_name);
        setContent('detailGender', student.gender);
        setContent('detailAge', student.age ? student.age + ' years' : '--');

        // Update status badge
        const statusBadge = document.getElementById('detailStatus');
        if (statusBadge) {
          statusBadge.textContent = student.deactivated ? 'Inactive' : 'Active';
          statusBadge.className = 'stu-detail-status ' + (student.deactivated ? 'inactive' : 'active');
        }

        // Update quick stats
        setContent('detailAttendance', (data.attendance_rate || '--') + '%');
        setContent('detailBalance', data.fees_balance || '--');
        setContent('detailSection', student.section);
        setContent('detailType', student.student_type);

        // Update overview info
        setContent('infoFullName', student.full_name);
        setContent('infoDOB', student.date_of_birth);
        setContent('infoNationality', student.nationality);
        setContent('infoReligion', student.religion);
        setContent('infoDistrict', student.district);
        setContent('infoCode', student.student_code);
        setContent('infoClass', student.formatted_class_name);
        setContent('infoSection', student.section);
        setContent('infoType', student.student_type);
        setContent('infoNewContinuing', student.new_continuing);
        setContent('infoLIN', student.LIN);
        setContent('infoNIN', student.NIN);
        setContent('infoHouse', student.house);
        setContent('infoEnrolledAt', student.created_at);
        setContent('infoEntryTerm', student.current_study_term);

        // Update guardian info
        setContent('guardianName', student.parent_guardian || 'Not specified');
        const guardianPhone = document.getElementById('guardianPhone');
        const guardianSMS = document.getElementById('guardianSMS');
        if (guardianPhone && student.parent_guardian_contact) {
          guardianPhone.href = 'tel:' + student.parent_guardian_contact;
        }
        if (guardianSMS && student.parent_guardian_contact) {
          guardianSMS.href = 'sms:' + student.parent_guardian_contact;
        }

        // Update action links
        const baseUrl = '{{ url('/students') }}';
        const setHref = (id, url) => {
          const el = document.getElementById(id);
          if (el) el.href = url;
        };

        // Edit buttons now use the slide-over form
        const editBtn = document.getElementById('editStudentBtn');
        if (editBtn) {
          editBtn.onclick = function() {
            openStudentForm(student.id);
          };
        }
        const actionEditBtn = document.getElementById('actionEdit');
        if (actionEditBtn) {
          actionEditBtn.onclick = function() {
            openStudentForm(student.id);
          };
        }

        setHref('viewProfileBtn', `${baseUrl}/${student.id}`);
        setHref('actionContact', `${baseUrl}/${student.id}/contact`);
        setHref('actionIntervention', `${baseUrl}/${student.id}/intervention`);
        setHref('actionProfile', `${baseUrl}/${student.id}`);
        setHref('viewAcademicsBtn', `${baseUrl}/${student.id}#academics`);
        setHref('viewFeesBtn', `${baseUrl}/${student.id}#fees`);

        // Setup deactivation/reactivation button
        const deactivateBtn = document.getElementById('actionDeactivate');
        if (deactivateBtn) {
          if (student.deactivated) {
            deactivateBtn.innerHTML = '<i class="bx bx-user-check"></i> Reactivate Student';
            deactivateBtn.style.color = 'var(--stu-success)';
            deactivateBtn.style.background = 'var(--stu-success-soft)';
            deactivateBtn.style.borderColor = 'var(--stu-success)';
            deactivateBtn.onclick = function() {
              const reactivateModal = document.getElementById('reactivationModal' + student.id);
              if (reactivateModal) {
                new bootstrap.Modal(reactivateModal).show();
              }
            };
          } else {
            deactivateBtn.innerHTML = '<i class="bx bx-user-x"></i> Deactivate Student';
            deactivateBtn.style.color = 'var(--stu-danger)';
            deactivateBtn.style.background = 'var(--stu-danger-soft)';
            deactivateBtn.style.borderColor = 'var(--stu-danger)';
            deactivateBtn.onclick = function() {
              document.getElementById('deactivateStudentName').textContent = student.full_name;
              document.getElementById('deactivateForm').action = `${baseUrl}/${student.id}/deactivate`;
              new bootstrap.Modal(document.getElementById('deactivateModal')).show();
            };
          }
        }
      }

      // Tab functionality
      const tabs = document.querySelectorAll('.stu-detail-tab');
      const tabPanes = document.querySelectorAll('.stu-tab-pane');

      tabs.forEach(tab => {
        tab.addEventListener('click', function() {
          const targetTab = this.dataset.tab;

          tabs.forEach(t => t.classList.remove('active'));
          tabPanes.forEach(p => p.classList.remove('active'));

          this.classList.add('active');
          document.getElementById('tab-' + targetTab)?.classList.add('active');
        });
      });

      // Search functionality
      const searchInput = document.getElementById('studentSearch');
      let searchTimeout;

      searchInput?.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const searchTerm = this.value.trim();

        searchTimeout = setTimeout(() => {
          // Build URL with search parameter
          let url = new URL(window.location.href);

          if (searchTerm) {
            url.searchParams.set('search', searchTerm);
          } else {
            url.searchParams.delete('search');
          }

          // Reset to page 1 when searching
          url.searchParams.set('page', '1');

          window.location.href = url.toString();
        }, 500); // Wait 500ms after user stops typing
      });

      // Initialize search input value from URL
      const urlParams = new URLSearchParams(window.location.search);
      const searchParam = urlParams.get('search');
      if (searchParam && searchInput) {
        searchInput.value = searchParam;
      }

      // Show search indicator
      function updateSearchIndicator() {
        const urlParams = new URLSearchParams(window.location.search);
        const searchTerm = urlParams.get('search');

        if (searchTerm) {
          const container = document.getElementById('activeFiltersContainer');
          if (container) {
            const badge = createFilterBadge('search', `Search: "${searchTerm}"`, () => {
              removeFilterParam('search');
            });
            container.insertBefore(badge, container.firstChild);
            container.style.display = 'flex';
          }
        }
      }

      // Call this after updateActiveFilterIndicators()
      updateSearchIndicator();

      // Filter functionality
      const classFilter = document.getElementById('classFilter');
      const statusFilter = document.getElementById('statusFilter');

      function applyFilters() {
        const classId = classFilter?.value || '';
        const status = statusFilter?.value || '';

        let url = new URL(window.location.href);
        if (classId) url.searchParams.set('class_id', classId);
        else url.searchParams.delete('class_id');

        if (status === 'active') {
          url.searchParams.delete('search_deactivated');
        } else if (status === 'inactive') {
          url.searchParams.set('search_deactivated', '1');
        } else {
          url.searchParams.delete('search_deactivated');
        }

        window.location.href = url.toString();
      }

      classFilter?.addEventListener('change', applyFilters);
      statusFilter?.addEventListener('change', applyFilters);

      // Stat card click filters
      document.querySelectorAll('.stu-stat-card').forEach(card => {
        card.addEventListener('click', function() {
          const filter = this.dataset.filter;
          let url = new URL(window.location.href);

          // Clear existing filters
          url.searchParams.delete('gender');
          url.searchParams.delete('section');
          url.searchParams.delete('new_continuing');

          switch (filter) {
            case 'male':
              url.searchParams.set('gender', 'Male');
              break;
            case 'female':
              url.searchParams.set('gender', 'Female');
              break;
            case 'new':
              url.searchParams.set('new_continuing', 'New');
              break;
            case 'boarding':
              url.searchParams.set('section', 'Boarding');
              break;
            case 'day':
              url.searchParams.set('section', 'Day');
              break;
          }

          window.location.href = url.toString();
        });
      });

      // Handle context menu actions
      function handleContextAction(action, studentId) {
        const baseUrl = '{{ url('/students') }}';
        const listItem = document.querySelector(`.stu-list-item[data-student-id="${studentId}"]`);
        const isDeactivated = listItem?.classList.contains('deactivated');

        switch (action) {
          case 'view':
            window.location.href = `${baseUrl}/${studentId}`;
            break;
          case 'edit':
            openStudentForm(studentId);
            break;
          case 'contact':
            window.location.href = `${baseUrl}/${studentId}/contact`;
            break;
          case 'deactivate':
            const name = listItem?.dataset.studentName || 'this student';
            document.getElementById('deactivateStudentName').textContent = name;
            document.getElementById('deactivateForm').action = `${baseUrl}/${studentId}/deactivate`;
            new bootstrap.Modal(document.getElementById('deactivateModal')).show();
            break;
          case 'reactivate':
            const reactivateModal = document.getElementById('reactivationModal' + studentId);
            if (reactivateModal) {
              new bootstrap.Modal(reactivateModal).show();
            }
            break;
        }
      }

      // Toast notification

      // Pagination
      document.querySelectorAll('.stu-pagination-btn[data-page]').forEach(btn => {
        btn.addEventListener('click', function() {
          if (this.disabled) return;
          const page = this.dataset.page;
          let url = new URL(window.location.href);
          url.searchParams.set('page', page);
          window.location.href = url.toString();
        });
      });

      // Initialize flatpickr for date input in modal
      if (typeof flatpickr !== 'undefined') {
        flatpickr('input[name="date_of_birth"]', {
          dateFormat: 'Y-m-d',
          maxDate: 'today'
        });
      }
    });
  </script>
@endsection
