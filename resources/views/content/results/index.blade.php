@extends('layouts/contentNavbarLayout')

@section('title', 'Results Hub')

@section('vendor-style')
  <style>
    /* ============================================
       RESULTS HUB - MATCHING STUDENTS HUB DESIGN
       ============================================ */

    :root {
      /* Core Palette - Using green for results/academics */
      --res-primary: #10b981;
      --res-primary-light: #34d399;
      --res-primary-soft: rgba(16, 185, 129, 0.08);
      --res-primary-glow: rgba(16, 185, 129, 0.15);

      /* Status Colors */
      --res-success: #12b886;
      --res-success-soft: rgba(18, 184, 134, 0.1);
      --res-danger: #fa5252;
      --res-danger-soft: rgba(250, 82, 82, 0.1);
      --res-warning: #fab005;
      --res-warning-soft: rgba(250, 176, 5, 0.1);
      --res-info: #228be6;
      --res-info-soft: rgba(34, 139, 230, 0.1);
      --res-purple: #7950f2;
      --res-purple-soft: rgba(121, 80, 242, 0.1);
      --res-orange: #fd7e14;
      --res-orange-soft: rgba(253, 126, 20, 0.1);

      /* Surfaces */
      --res-surface: #ffffff;
      --res-surface-secondary: #f8f9fa;
      --res-surface-tertiary: #f1f3f5;
      --res-border: #e9ecef;
      --res-border-light: #f1f3f5;

      /* Text */
      --res-text-primary: #212529;
      --res-text-secondary: #495057;
      --res-text-muted: #868e96;

      /* Effects */
      --res-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --res-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --res-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --res-shadow-focus: 0 0 0 3px var(--res-primary-glow);
      --res-radius-sm: 8px;
      --res-radius-md: 12px;
      --res-radius-lg: 16px;
      --res-radius-xl: 20px;
      --res-transition: all 0.2s ease;
    }

    /* ============================================
       BREADCRUMB
       ============================================ */
    .res-breadcrumb {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 16px;
      font-size: 0.875rem;
    }

    .res-breadcrumb a {
      color: var(--res-text-muted);
      text-decoration: none;
      transition: var(--res-transition);
    }

    .res-breadcrumb a:hover {
      color: var(--res-primary);
    }

    .res-breadcrumb span {
      color: var(--res-text-muted);
    }

    .res-breadcrumb .current {
      color: var(--res-text-primary);
      font-weight: 500;
    }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .res-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .res-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .res-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--res-primary-soft);
      border-radius: var(--res-radius-md);
      color: var(--res-primary);
      font-size: 1.6rem;
    }

    .res-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--res-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .res-page-subtitle {
      font-size: 0.9rem;
      color: var(--res-text-muted);
      margin: 4px 0 0 0;
    }

    .res-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .res-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--res-radius-sm);
      cursor: pointer;
      transition: var(--res-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .res-btn-primary {
      color: white;
      background: var(--res-primary);
    }

    .res-btn-primary:hover {
      background: var(--res-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--res-shadow-md);
    }

    .res-btn-secondary {
      color: var(--res-text-secondary);
      background: var(--res-surface);
      border: 1px solid var(--res-border);
    }

    .res-btn-secondary:hover {
      background: var(--res-surface-secondary);
      color: var(--res-text-primary);
      border-color: var(--res-text-muted);
    }

    /* ============================================
       STATS BAR
       ============================================ */
    .res-stats-bar {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .res-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .res-stats-bar {
        grid-template-columns: 1fr;
      }
    }

    .res-stat-card {
      background: var(--res-surface);
      border: 1px solid var(--res-border);
      border-radius: var(--res-radius-md);
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 14px;
      transition: var(--res-transition);
    }

    .res-stat-card:hover {
      border-color: var(--res-primary-soft);
      box-shadow: var(--res-shadow-md);
    }

    .res-stat-icon {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--res-radius-sm);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .res-stat-icon.total {
      background: var(--res-primary-soft);
      color: var(--res-primary);
    }

    .res-stat-icon.pending {
      background: var(--res-warning-soft);
      color: var(--res-warning);
    }

    .res-stat-icon.complete {
      background: var(--res-success-soft);
      color: var(--res-success);
    }

    .res-stat-icon.published {
      background: var(--res-info-soft);
      color: var(--res-info);
    }

    .res-stat-content {
      flex: 1;
      min-width: 0;
    }

    .res-stat-value {
      font-size: 1.4rem;
      font-weight: 700;
      color: var(--res-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .res-stat-label {
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--res-text-muted);
    }

    /* ============================================
       NAVIGATION CARDS (Quick Actions)
       ============================================ */
    .res-nav-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-bottom: 24px;
    }

    @media (max-width: 991px) {
      .res-nav-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .res-nav-grid {
        grid-template-columns: 1fr;
      }
    }

    .res-nav-card {
      background: var(--res-surface);
      border: 1px solid var(--res-border);
      border-radius: var(--res-radius-md);
      padding: 24px;
      transition: var(--res-transition);
      cursor: pointer;
      text-decoration: none;
      display: block;
    }

    .res-nav-card:hover {
      border-color: var(--res-primary);
      box-shadow: var(--res-shadow-md);
      transform: translateY(-2px);
    }

    .res-nav-card-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      margin-bottom: 12px;
    }

    .res-nav-card-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--res-radius-sm);
      font-size: 1.4rem;
    }

    .res-nav-card-icon.marks {
      background: var(--res-primary-soft);
      color: var(--res-primary);
    }

    .res-nav-card-icon.summary {
      background: var(--res-purple-soft);
      color: var(--res-purple);
    }

    .res-nav-card-icon.reports {
      background: var(--res-info-soft);
      color: var(--res-info);
    }

    .res-nav-card-badge {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 600;
    }

    .res-nav-card-badge.new {
      background: var(--res-success-soft);
      color: var(--res-success);
    }

    .res-nav-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--res-text-primary);
      margin: 0 0 6px 0;
    }

    .res-nav-card-desc {
      font-size: 0.85rem;
      color: var(--res-text-muted);
      margin: 0;
      line-height: 1.5;
    }

    /* ============================================
       MAIN CONTAINER - Selection Panel
       ============================================ */
    .res-main-container {
      display: grid;
      grid-template-columns: 340px 1fr;
      gap: 24px;
      min-height: 400px;
    }

    @media (max-width: 991px) {
      .res-main-container {
        grid-template-columns: 1fr;
      }
    }

    /* Selection Panel */
    .res-selection-panel {
      background: var(--res-surface);
      border: 1px solid var(--res-border);
      border-radius: var(--res-radius-lg);
      display: flex;
      flex-direction: column;
    }

    .res-panel-header {
      padding: 20px;
      border-bottom: 1px solid var(--res-border);
    }

    .res-panel-title {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 1rem;
      font-weight: 600;
      color: var(--res-text-primary);
      margin: 0;
    }

    .res-panel-title i {
      color: var(--res-text-muted);
    }

    .res-panel-body {
      padding: 20px;
      flex: 1;
    }

    .res-form-group {
      margin-bottom: 16px;
    }

    .res-form-group:last-child {
      margin-bottom: 0;
    }

    .res-form-group label {
      display: block;
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--res-text-secondary);
      margin-bottom: 8px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    .res-form-control {
      width: 100%;
      padding: 11px 14px;
      font-size: 0.9rem;
      color: var(--res-text-primary);
      background: var(--res-surface-secondary);
      border: 1px solid var(--res-border);
      border-radius: var(--res-radius-sm);
      transition: var(--res-transition);
    }

    .res-form-control:focus {
      outline: none;
      border-color: var(--res-primary);
      background: var(--res-surface);
      box-shadow: var(--res-shadow-focus);
    }

    .res-form-control:disabled {
      background: var(--res-surface-tertiary);
      cursor: not-allowed;
      opacity: 0.7;
    }

    /* ============================================
       SUBJECTS STATUS PANEL
       ============================================ */
    .res-status-panel {
      background: var(--res-surface);
      border: 1px solid var(--res-border);
      border-radius: var(--res-radius-lg);
      display: flex;
      flex-direction: column;
    }

    .res-status-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--res-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .res-status-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--res-text-primary);
      margin: 0;
    }

    .res-status-meta {
      font-size: 0.8rem;
      color: var(--res-text-muted);
    }

    .res-status-body {
      padding: 16px;
      flex: 1;
      overflow-y: auto;
      max-height: 500px;
    }

    /* Subject Cards Grid */
    .res-subject-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
      gap: 12px;
    }

    .res-subject-card {
      background: var(--res-surface-secondary);
      border: 1px solid var(--res-border);
      border-radius: var(--res-radius-sm);
      padding: 16px;
      transition: var(--res-transition);
      cursor: pointer;
    }

    .res-subject-card:hover {
      border-color: var(--res-primary);
      box-shadow: var(--res-shadow-sm);
    }

    .res-subject-card.complete {
      border-color: var(--res-success);
      background: var(--res-success-soft);
    }

    .res-subject-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 12px;
    }

    .res-subject-name {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--res-text-primary);
      margin: 0;
    }

    .res-subject-code {
      font-size: 0.75rem;
      color: var(--res-text-muted);
      margin-top: 2px;
    }

    .res-subject-badge {
      padding: 3px 8px;
      border-radius: 12px;
      font-size: 0.7rem;
      font-weight: 600;
    }

    .res-subject-badge.complete {
      background: var(--res-success-soft);
      color: var(--res-success);
    }

    .res-subject-badge.partial {
      background: var(--res-warning-soft);
      color: var(--res-warning);
    }

    .res-subject-badge.pending {
      background: var(--res-danger-soft);
      color: var(--res-danger);
    }

    .res-progress-bar {
      height: 6px;
      background: var(--res-border);
      border-radius: 3px;
      overflow: hidden;
      margin-bottom: 8px;
    }

    .res-progress-fill {
      height: 100%;
      border-radius: 3px;
      transition: width 0.3s ease;
    }

    .res-progress-fill.complete {
      background: var(--res-success);
    }

    .res-progress-fill.partial {
      background: var(--res-warning);
    }

    .res-progress-fill.pending {
      background: var(--res-danger);
    }

    .res-subject-stats {
      display: flex;
      justify-content: space-between;
      font-size: 0.75rem;
      color: var(--res-text-muted);
    }

    .res-subject-action {
      margin-top: 12px;
      padding-top: 12px;
      border-top: 1px solid var(--res-border);
    }

    .res-click-hint {
      display: flex;
      align-items: center;
      gap: 4px;
      font-size: 0.75rem;
      color: var(--res-primary);
      font-weight: 500;
    }

    .res-subject-card:hover .res-click-hint {
      color: var(--res-primary-light);
    }

    /* Empty State */
    .res-empty-state {
      text-align: center;
      padding: 48px 24px;
      color: var(--res-text-muted);
    }

    .res-empty-state i {
      font-size: 3rem;
      margin-bottom: 12px;
      opacity: 0.5;
    }

    .res-empty-state h4 {
      font-size: 1rem;
      color: var(--res-text-secondary);
      margin: 0 0 8px 0;
    }

    .res-empty-state p {
      font-size: 0.85rem;
      margin: 0;
    }

    /* Toast */
    .res-toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      padding: 14px 20px;
      border-radius: var(--res-radius-sm);
      color: white;
      font-size: 0.875rem;
      font-weight: 500;
      z-index: 9999;
      display: flex;
      align-items: center;
      gap: 10px;
      animation: slideInRight 0.3s ease;
    }

    .res-toast.success {
      background: var(--res-success);
    }

    .res-toast.error {
      background: var(--res-danger);
    }

    @keyframes slideInRight {
      from {
        transform: translateX(100%);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    /* ============================================
   INFO CARD STYLES (Quick Start Guide)
   ============================================ */
    .res-info-card {
      background: var(--res-surface);
      border: 1px solid var(--res-border);
      border-radius: var(--res-radius-lg);
      margin-bottom: 24px;
      overflow: hidden;
      box-shadow: var(--res-shadow-sm);
    }

    .res-info-card-header {
      display: flex;
      align-items: flex-start;
      gap: 16px;
      padding: 24px;
      background: var(--res-primary-soft);
      border-bottom: 1px solid var(--res-border);
    }

    .res-info-card-icon {
      width: 56px;
      height: 56px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--res-surface);
      border: 1px solid var(--res-primary);
      border-radius: var(--res-radius-sm);
      color: var(--res-primary);
      font-size: 1.5rem;
      flex-shrink: 0;
    }

    .res-info-card-content {
      flex: 1;
    }

    .res-info-card-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--res-text-primary);
      margin: 0 0 6px 0;
    }

    .res-info-card-subtitle {
      font-size: 0.9rem;
      color: var(--res-text-secondary);
      margin: 0;
      max-width: 800px;
    }

    .res-info-card-steps {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      padding: 24px;
    }

    @media (max-width: 991px) {
      .res-info-card-steps {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .res-info-card-steps {
        grid-template-columns: 1fr;
      }
    }

    .res-info-step {
      display: flex;
      gap: 16px;
      align-items: flex-start;
    }

    .res-step-number {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--res-primary);
      color: white;
      border-radius: 50%;
      font-size: 0.9rem;
      font-weight: 700;
      flex-shrink: 0;
    }

    .res-step-content h6 {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--res-text-primary);
      margin: 0 0 6px 0;
    }

    .res-step-content p {
      font-size: 0.85rem;
      color: var(--res-text-muted);
      margin: 0;
      line-height: 1.5;
    }

    .res-info-card-footer {
      padding: 20px 24px;
      border-top: 1px solid var(--res-border);
      background: var(--res-surface-secondary);
      display: flex;
      gap: 12px;
    }

    .res-btn-outline-primary {
      color: var(--res-primary);
      background: transparent;
      border: 1px solid var(--res-primary);
    }

    .res-btn-outline-primary:hover {
      background: var(--res-primary-soft);
      color: var(--res-primary);
    }

    .res-btn-outline-secondary {
      color: var(--res-text-secondary);
      background: transparent;
      border: 1px solid var(--res-border);
    }

    .res-btn-outline-secondary:hover {
      background: var(--res-surface-tertiary);
      color: var(--res-text-primary);
    }

    .res-btn-sm {
      padding: 8px 16px;
      font-size: 0.8rem;
    }

    /* Help Card (Collapsible) */
    .res-help-card {
      background: var(--res-surface-secondary);
      border: 1px solid var(--res-border);
      border-radius: var(--res-radius-md);
      margin-bottom: 24px;
      overflow: hidden;
    }

    .res-help-card-body {
      padding: 20px 24px;
    }

    .res-help-list {
      margin: 0;
      padding-left: 20px;
      list-style: none;
    }

    .res-help-list li {
      position: relative;
      padding-left: 24px;
      margin-bottom: 12px;
      font-size: 0.9rem;
      color: var(--res-text-secondary);
      line-height: 1.5;
    }

    .res-help-list li:last-child {
      margin-bottom: 0;
    }

    .res-help-list li:before {
      content: '';
      position: absolute;
      left: 0;
      top: 8px;
      width: 8px;
      height: 8px;
      background: var(--res-primary);
      border-radius: 50%;
    }

    .res-help-list strong {
      color: var(--res-text-primary);
      font-weight: 600;
    }

    /* Kit bridge: inside the SP kit the --res-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --res-border: var(--tk-border);
      --res-border-light: var(--tk-border);
      --res-danger: var(--tk-bad);
      --res-danger-soft: var(--tk-bad-soft);
      --res-primary: var(--tk-primary);
      --res-primary-glow: var(--tk-primary-soft);
      --res-primary-light: var(--tk-primary-strong);
      --res-primary-soft: var(--tk-primary-soft);
      --res-radius-md: var(--tk-radius);
      --res-success: var(--tk-ok);
      --res-success-soft: var(--tk-ok-soft);
      --res-surface: var(--tk-surface);
      --res-surface-secondary: var(--tk-surface-2);
      --res-surface-tertiary: var(--tk-surface-2);
      --res-text-muted: var(--tk-ink-3);
      --res-text-primary: var(--tk-ink);
      --res-text-secondary: var(--tk-ink-2);
      --res-warning: var(--tk-warn);
      --res-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --res-info: #93c5fd;
      --res-info-soft: rgba(59, 130, 246, .14);
      --res-orange: #fdba74;
      --res-orange-soft: rgba(249, 115, 22, .14);
      --res-purple: #c4b5fd;
      --res-purple-soft: rgba(139, 92, 246, .14);
      --res-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --res-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --res-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --res-shadow-sm: none;
    }
    .sp-page.res-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .res-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page res-hub">
  <div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    

  <x-sp.page-header eyebrow="Academics" title="Results Hub" lede="Enter marks, view summaries and generate report cards">
    <x-slot:actions>
        <a href="{{ route('topic-scores.index') }}" class="sp-button sp-quiet">
        <i class='bx bx-list-check'></i>
        Topic scores (O-level)
        </a>
        <a href="{{ route('projects.index') }}" class="sp-button sp-quiet">
        <i class='bx bx-bulb'></i>
        Projects (S3–S4)
        </a>
        <a href="{{ route('uneb-ca.index') }}" class="sp-button sp-quiet">
        <i class='bx bx-upload'></i>
        UNEB CA
        </a>
        <a href="{{ route('exams.index') }}" class="sp-button sp-quiet">
        <i class='bx bx-calendar'></i>
        Manage Exams
        </a>
    </x-slot:actions>
  </x-sp.page-header>

    <!-- ============================================
   QUICK START INFO CARD (Redesigned to match Results Hub)
   ============================================ -->
    <div class="res-info-card">
      <div class="res-info-card-header">
        <div class="res-info-card-icon">
          <i class='bx bx-info-circle'></i>
        </div>
        <div class="res-info-card-content">
          <h4 class="res-info-card-title">How to Enter Marks or Check Subject Status</h4>
          <p class="res-info-card-subtitle">
            Follow these simple steps to start entering marks, view progress, or generate summaries:
          </p>
        </div>
      </div>

      <div class="res-info-card-steps">
        <div class="res-info-step">
          <div class="res-step-number">1</div>
          <div class="res-step-content">
            <h6>Select Exam Session</h6>
            <p>Choose the exam/term you want to work on from the dropdown.</p>
          </div>
        </div>

        <div class="res-info-step">
          <div class="res-step-number">2</div>
          <div class="res-step-content">
            <h6>Pick a Class</h6>
            <p>Select the class/stream. Only classes available for this exam will appear.</p>
          </div>
        </div>

        <div class="res-info-step">
          <div class="res-step-number">3</div>
          <div class="res-step-content">
            <h6>Work on Subjects</h6>
            <p>Click any subject card to enter/edit marks. Completed subjects show green progress bars.</p>
          </div>
        </div>
      </div>

      <div class="res-info-card-footer">
        <button class="sp-button sp-quiet sp-sm" data-bs-toggle="collapse"
                data-bs-target="#moreHelp">
          <i class='bx bx-help-circle'></i> More Help
        </button>
      </div>
    </div>

    <!-- Collapsible Additional Help -->
    <div class="collapse" id="moreHelp">
      <div class="res-help-card">
        <div class="res-help-card-body">
          <ul class="res-help-list">
            <li>Marks can only be entered for subjects assigned to the selected exam and class.</li>
            <li>After saving marks, progress % and statistics update automatically.</li>
            <li>Use the "Class Summary" button to see overall performance once marks are entered.</li>
            <li>Need to create a new exam? Go to <strong>Manage Exams</strong> first.</li>
          </ul>
        </div>
      </div>
    </div>

    <!-- Stats Bar -->
    <div class="res-stats-bar">
      <div class="res-stat-card">
        <div class="res-stat-icon total">
          <i class='bx bx-calendar-check'></i>
        </div>
        <div class="res-stat-content">
          <div class="res-stat-value">{{ $exams->count() }}</div>
          <div class="res-stat-label">Active Exams</div>
        </div>
      </div>

      <div class="res-stat-card">
        <div class="res-stat-icon pending">
          <i class='bx bx-time-five'></i>
        </div>
        <div class="res-stat-content">
          <div class="res-stat-value">{{ $exams->where('status', 'marking')->count() }}</div>
          <div class="res-stat-label">Awaiting Marks</div>
        </div>
      </div>

      <div class="res-stat-card">
        <div class="res-stat-icon complete">
          <i class='bx bx-check-circle'></i>
        </div>
        <div class="res-stat-content">
          <div class="res-stat-value">{{ $exams->where('status', 'completed')->count() }}</div>
          <div class="res-stat-label">Completed</div>
        </div>
      </div>

      <div class="res-stat-card">
        <div class="res-stat-icon published">
          <i class='bx bx-broadcast'></i>
        </div>
        <div class="res-stat-content">
          <div class="res-stat-value">{{ $exams->where('status', 'results_released')->count() }}</div>
          <div class="res-stat-label">Published</div>
        </div>
      </div>
    </div>

    <!-- Main Container -->
    <div class="res-main-container">
      <!-- Left: Selection Panel -->
      <div class="res-selection-panel">
        <div class="res-panel-header">
          <h3 class="res-panel-title">
            <i class='bx bx-filter-alt'></i>
            Select Exam & Class
          </h3>
        </div>
        <div class="res-panel-body">
          <div class="res-form-group">
            <label>Exam Session</label>
            <select id="examSelect" class="res-form-control" onchange="onExamChange()">
              <option value="">-- Select Exam --</option>
              @foreach($exams as $exam)
                <option value="{{ $exam->id }}"
                        data-classes="{{ json_encode($exam->classes->pluck('id')) }}"
                  {{ $selectedExamId == $exam->id ? 'selected' : '' }}>
                  {{ $exam->name }} ({{ $exam->type_label }})
                </option>
              @endforeach
            </select>
          </div>

          <div class="res-form-group">
            <label>Class</label>
            <select id="classSelect" class="res-form-control" onchange="onClassChange()" disabled>
              <option value="">-- Select Class --</option>
              @foreach($classes as $class)
                <option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>
                  {{ $class->name_level }}
                </option>
              @endforeach
            </select>
          </div>

          <!-- Action Buttons -->
          <div class="res-panel-actions" id="panelActions"
               style="display: none; margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--res-border);">
            <button class="sp-button sp-quiet" style="width: 100%; margin-bottom: 8px;"
                    onclick="viewClassSummary()">
              <i class='bx bx-table'></i>
              View Class Summary
            </button>
          </div>
        </div>
      </div>

      <!-- Right: Subjects Status Panel -->
      <div class="res-status-panel">
        <div class="res-status-header">
          <h3 class="res-status-title">Subjects Entry Status</h3>
          <span class="res-status-meta" id="statusMeta"></span>
        </div>
        <div class="res-status-body" id="statusContainer">
          <div class="res-empty-state">
            <i class='bx bx-select-multiple'></i>
            <h4>Select Exam & Class</h4>
            <p>Choose an exam session and class to see subject entry status</p>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>
@endsection

@section('page-script')
  <script>
    const allClasses = @json($classes);
    let currentExamId = '{{ $selectedExamId }}';
    let currentClassId = '{{ $selectedClassId }}';

    document.addEventListener('DOMContentLoaded', function() {
      if (currentExamId) {
        document.getElementById('classSelect').disabled = false;
        filterClassesByExam(currentExamId);

        if (currentClassId) {
          loadEntryStatus();
        }
      }
    });

    function onExamChange() {
      const examSelect = document.getElementById('examSelect');
      const classSelect = document.getElementById('classSelect');
      currentExamId = examSelect.value;

      if (!currentExamId) {
        classSelect.disabled = true;
        classSelect.value = '';
        currentClassId = '';
        showEmptyState();
        return;
      }

      classSelect.disabled = false;
      filterClassesByExam(currentExamId);
      classSelect.value = '';
      currentClassId = '';
      showEmptyState();
    }

    function filterClassesByExam(examId) {
      const examSelect = document.getElementById('examSelect');
      const classSelect = document.getElementById('classSelect');
      const selectedOption = examSelect.options[examSelect.selectedIndex];

      if (!selectedOption || !selectedOption.dataset.classes) return;

      const allowedClassIds = JSON.parse(selectedOption.dataset.classes);

      Array.from(classSelect.options).forEach(option => {
        if (option.value === '') return;
        option.style.display = allowedClassIds.includes(parseInt(option.value)) ? '' : 'none';
      });
    }

    function onClassChange() {
      const classSelect = document.getElementById('classSelect');
      currentClassId = classSelect.value;

      if (!currentClassId) {
        showEmptyState();
        return;
      }

      loadEntryStatus();
    }

    function showEmptyState() {
      document.getElementById('statusMeta').textContent = '';
      document.getElementById('statusContainer').innerHTML = `
      <div class="res-empty-state">
        <i class='bx bx-select-multiple'></i>
        <h4>Select Exam & Class</h4>
        <p>Choose an exam session and class to see subject entry status</p>
      </div>
    `;
      // Hide action buttons
      document.getElementById('panelActions').style.display = 'none';
    }

    async function loadEntryStatus() {
      if (!currentExamId || !currentClassId) return;

      document.getElementById('statusContainer').innerHTML = `
      <div class="res-empty-state">
        <i class='bx bx-loader-alt bx-spin'></i>
        <p>Loading subjects...</p>
      </div>
    `;

      try {
        const response = await fetch(`/results/api/entry-status?exam_id=${currentExamId}&class_id=${currentClassId}`);
        const data = await response.json();

        if (data.success) {
          renderEntryStatus(data.status);
        } else {
          showEmptyState();
        }
      } catch (error) {
        console.error('Error:', error);
        showEmptyState();
      }
    }

    function renderEntryStatus(subjects) {
      if (!subjects || subjects.length === 0) {
        document.getElementById('statusMeta').textContent = '';
        document.getElementById('statusContainer').innerHTML = `
        <div class="res-empty-state">
          <i class='bx bx-book-open'></i>
          <h4>No Subjects Found</h4>
          <p>This exam doesn't have any subjects assigned</p>
        </div>
      `;
        document.getElementById('panelActions').style.display = 'none';
        return;
      }

      // Show action buttons
      document.getElementById('panelActions').style.display = 'block';

      const totalSubjects = subjects.length;
      const completeSubjects = subjects.filter(s => s.percentage === 100).length;
      document.getElementById('statusMeta').textContent = `${completeSubjects}/${totalSubjects} complete`;

      let html = '<div class="res-subject-grid">';

      subjects.forEach(subject => {
        const percentage = subject.percentage;
        let statusClass = 'pending';
        let statusLabel = 'Not Started';

        if (percentage === 100) {
          statusClass = 'complete';
          statusLabel = 'Complete';
        } else if (percentage > 0) {
          statusClass = 'partial';
          statusLabel = `${percentage}%`;
        }

        html += `
        <div class="res-subject-card ${statusClass === 'complete' ? 'complete' : ''}"
             onclick="openMarksEntry(${subject.subject_id})"
             title="Click to enter marks for ${subject.subject_name}">
          <div class="res-subject-header">
            <div>
              <h4 class="res-subject-name">${subject.subject_name}</h4>
              <span class="res-subject-code">${subject.subject_code || ''}</span>
            </div>
            <span class="res-subject-badge ${statusClass}">${statusLabel}</span>
          </div>

          <div class="res-progress-bar">
            <div class="res-progress-fill ${statusClass}" style="width: ${percentage}%"></div>
          </div>

          <div class="res-subject-stats">
            <span>${subject.entered}/${subject.total_students} entered</span>
            <span>${subject.pending} pending</span>
          </div>

          <div class="res-subject-action">
            <span class="res-click-hint"><i class='bx bx-right-arrow-alt'></i> Click to ${statusClass === 'complete' ? 'view/edit' : 'enter marks'}</span>
          </div>
        </div>
      `;
      });

      html += '</div>';
      document.getElementById('statusContainer').innerHTML = html;
    }

    function openMarksEntry(subjectId) {
      if (!currentExamId || !currentClassId) {
        return;
      }
      window.location.href = `/results/marks-entry?exam_id=${currentExamId}&class_id=${currentClassId}&subject_id=${subjectId}`;
    }

    function viewClassSummary() {
      if (!currentExamId || !currentClassId) {
        return;
      }
      window.location.href = `/results/class-summary?exam_id=${currentExamId}&class_id=${currentClassId}`;
    }

  </script>
@endsection
