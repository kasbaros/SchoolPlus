@extends('layouts/contentNavbarLayout')

@section('title', 'Examinations')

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
<div class="sp-page ex-hub">
  <x-sp.page-header eyebrow="Academics" title="Examination Sessions" lede="Create and manage exam periods for your school">
    <p class="sp-lede sp-head-meta">
      <i class='bx bx-buildings'></i>
      <span>{{ $schoolInfo['type_label'] }} School</span>
      <span style="opacity: 0.7;">•</span>
      <span>{{ implode(', ', $schoolInfo['level_labels']) }}</span>
      </p>
    <x-slot:actions>
        <button class="sp-button sp-go" onclick="showAddModal()">
        <i class='bx bx-plus'></i>
        <span>Create Exam Session</span>
        </button>
    </x-slot:actions>
  </x-sp.page-header>
  <!-- How It Works Info Card -->
  <div class="ex-info-card">
    <div class="ex-info-card-header">
      <div class="ex-info-card-title">
        <i class='bx bx-info-circle'></i>
        <span>What is an Exam Session?</span>
      </div>
      <button class="ex-info-toggle" onclick="toggleInfoCard()">
        <span id="toggleText">Hide</span>
        <i class='bx bx-chevron-up' id="toggleIcon"></i>
      </button>
    </div>
    <div class="ex-info-content" id="infoContent">
      <p class="ex-info-text">
        An <strong>Exam Session</strong> is an examination period like "End of Term 1 Exams 2025" — not individual test
        papers.
        You create a session, assign which classes and subjects are involved, set the dates, and then teachers can enter
        marks for each student.
      </p>
      <div class="ex-journey">
        <div class="ex-journey-step active">
          <span class="ex-journey-num">1</span>
          <span>Create Session</span>
        </div>
        <div class="ex-journey-step">
          <span class="ex-journey-num">2</span>
          <span>Assign Classes & Subjects</span>
        </div>
        <div class="ex-journey-step">
          <span class="ex-journey-num">3</span>
          <span>Exams Take Place</span>
        </div>
        <div class="ex-journey-step">
          <span class="ex-journey-num">4</span>
          <span>Enter Marks</span>
        </div>
        <div class="ex-journey-step">
          <span class="ex-journey-num">5</span>
          <span>Publish Results</span>
        </div>
      </div>
    </div>
  </div>

  <div class="ex-stats-grid">
    <div class="ex-stat-card">
      <div class="ex-stat-icon total"><i class='bx bx-file'></i></div>
      <div class="ex-stat-info">
        <h4>{{ $stats['total'] }}</h4>
        <p>Total Sessions</p>
      </div>
    </div>
    <div class="ex-stat-card">
      <div class="ex-stat-icon upcoming"><i class='bx bx-calendar'></i></div>
      <div class="ex-stat-info">
        <h4>{{ $stats['upcoming'] }}</h4>
        <p>Upcoming</p>
      </div>
    </div>
    <div class="ex-stat-card">
      <div class="ex-stat-icon ongoing"><i class='bx bx-loader-circle'></i></div>
      <div class="ex-stat-info">
        <h4>{{ $stats['ongoing'] }}</h4>
        <p>In Progress</p>
      </div>
    </div>
    <div class="ex-stat-card">
      <div class="ex-stat-icon completed"><i class='bx bx-check-circle'></i></div>
      <div class="ex-stat-info">
        <h4>{{ $stats['completed'] }}</h4>
        <p>Completed</p>
      </div>
    </div>
  </div>

  <div class="ex-filters-card">
    <form method="GET" action="{{ route('exams.index') }}">
      <div class="ex-filters-grid">
        <div class="ex-form-group">
          <label>Academic Year</label>
          <select name="academic_year" class="ex-form-control" onchange="this.form.submit()">
            <option value="">All Years</option>
            @foreach($academicYears as $year)
              <option value="{{ $year }}" {{ $academicYear == $year ? 'selected' : '' }}>{{ $year }}</option>
            @endforeach
          </select>
        </div>
        <div class="ex-form-group">
          <label>Term</label>
          <select name="term_id" class="ex-form-control" onchange="this.form.submit()">
            <option value="">All Terms</option>
            @foreach($terms as $term)
              <option value="{{ $term->id }}" {{ $termId == $term->id ? 'selected' : '' }}>
                {{ $term->type }} - {{ $term->academic_year }}
              </option>
            @endforeach
          </select>
        </div>
        <div class="ex-form-group">
          <label>Exam Type</label>
          <select name="type" class="ex-form-control" onchange="this.form.submit()">
            <option value="">All Types</option>
            @foreach($examTypes as $key => $label)
              <option value="{{ $key }}" {{ $type == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="ex-form-group">
          <label>Status</label>
          <select name="status" class="ex-form-control" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            @foreach($examStatuses as $key => $label)
              <option value="{{ $key }}" {{ $status == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
      </div>
    </form>
  </div>

  @if($exams->isEmpty())
    <div class="ex-empty-state">
      <i class='bx bx-calendar-event'></i>
      <h3>No Exam Sessions Yet</h3>
      <p>Create your first exam session to start managing examinations. An exam session groups together the classes,
        subjects, and dates for an examination period.</p>
      <button class="sp-button sp-go" onclick="showAddModal()">
        <i class='bx bx-plus'></i> Create Exam Session
      </button>
    </div>
  @else
    @foreach($exams as $exam)
      <div class="ex-exam-card" data-id="{{ $exam->id }}">
        <div class="ex-exam-header">
          <div class="ex-exam-main">
            <div class="ex-exam-icon">
              <i class='bx {{ $exam->type_icon }}'></i>
            </div>
            <div class="ex-exam-info">
              <h4>{{ $exam->name }}</h4>
              <p>
                {{ $exam->code }} &bull; {{ $exam->term ? $exam->term->type . ' ' . $exam->academic_year : $exam->academic_year }}</p>
              <div class="ex-exam-meta">
              <span class="ex-exam-meta-item">
                <i class='bx bx-calendar'></i>
                {{ $exam->date_range }}
              </span>
                <span class="ex-exam-meta-item">
                <i class='bx bx-time'></i>
                {{ $exam->duration_days }} day{{ $exam->duration_days > 1 ? 's' : '' }}
              </span>
                <span class="ex-exam-meta-item">
                <i class='bx bx-group'></i>
                {{ $exam->classes->count() }} class{{ $exam->classes->count() != 1 ? 'es' : '' }}
              </span>
                <span class="ex-exam-meta-item">
                <i class='bx bx-book'></i>
                {{ $exam->subjects->count() }} subject{{ $exam->subjects->count() != 1 ? 's' : '' }}
              </span>
              </div>
            </div>
          </div>
          <div class="ex-exam-badges">
          <span class="ex-badge ex-badge-status" style="background: {{ $exam->status_color }}">
            {{ $exam->status_label }}
          </span>
            <span class="ex-badge ex-badge-type">{{ $exam->type_label }}</span>
            <span class="ex-badge ex-badge-level">{{ $exam->education_level_label }}</span>
          </div>
        </div>

        <div class="ex-exam-body">
          <div class="ex-exam-details">
            <div class="ex-detail-item">
              <span class="ex-detail-label">Max Score</span>
              <span class="ex-detail-value">{{ number_format($exam->max_score, 0) }}</span>
            </div>
            <div class="ex-detail-item">
              <span class="ex-detail-label">Pass Score</span>
              <span class="ex-detail-value">{{ number_format($exam->pass_score, 0) }}</span>
            </div>
            <div class="ex-detail-item">
              <span class="ex-detail-label">Weight</span>
              <span class="ex-detail-value">{{ number_format($exam->weight, 0) }}%</span>
            </div>
            <div class="ex-detail-item">
              <span class="ex-detail-label">Grading Scale</span>
              <span class="ex-detail-value">{{ $exam->gradingScale->name ?? 'Default' }}</span>
            </div>
          </div>
        </div>

        <div class="ex-exam-footer">
          @if($exam->status === 'completed')
            <button class="ex-action-btn success" onclick="publishResults({{ $exam->id }})" title="Publish Results">
              <i class='bx bx-show'></i> Publish
            </button>
          @endif
          @if($exam->is_published)
            <button class="ex-action-btn" onclick="unpublishResults({{ $exam->id }})" title="Unpublish Results">
              <i class='bx bx-hide'></i> Unpublish
            </button>
          @endif
          <button class="ex-action-btn" onclick="duplicateExam({{ $exam->id }})" title="Duplicate">
            <i class='bx bx-copy'></i>
          </button>
          <button class="ex-action-btn" onclick="showEditModal({{ $exam->id }})" title="Edit">
            <i class='bx bx-edit'></i>
          </button>
          @if($exam->canBeDeleted())
            <button class="ex-action-btn delete"
                    onclick="confirmDelete({{ $exam->id }}, '{{ addslashes($exam->name) }}')" title="Delete">
              <i class='bx bx-trash'></i>
            </button>
          @endif
        </div>
      </div>
    @endforeach
  @endif

  <!-- Add/Edit Exam Modal -->
  <div class="modal fade sp-dialog ex-modal" id="examModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Create Exam Session</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="examForm">
          <div class="modal-body">
            <input type="hidden" id="examId" name="id">

            <!-- Info Box -->
            <div class="ex-modal-info">
              <div class="ex-modal-info-title">
                <i class='bx bx-bulb'></i>
                <span>Creating an Exam Session</span>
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
                  <label>Current Term</label>
                  <div class="ex-current-term-display">
                    @if($currentTerm)
                      <div class="ex-term-badge">
                        <i class='bx bx-calendar-check'></i>
                        <span>{{ $currentTerm->type }} - {{ $currentTerm->academic_year }}</span>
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
              <i class='bx bx-save'></i> Save Exam Session
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade sp-dialog ex-modal" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
      <div class="modal-content">
        <div class="modal-header" style="background: var(--ex-danger);">
          <h5 class="modal-title">Delete Exam Session</h5>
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
    const educationLevelLabels = @json($educationLevelLabels);

    // Toggle info card
    function toggleInfoCard() {
      const content = document.getElementById('infoContent');
      const text = document.getElementById('toggleText');
      const icon = document.getElementById('toggleIcon');

      content.classList.toggle('collapsed');
      if (content.classList.contains('collapsed')) {
        text.textContent = 'Show';
        icon.classList.remove('bx-chevron-up');
        icon.classList.add('bx-chevron-down');
      } else {
        text.textContent = 'Hide';
        icon.classList.remove('bx-chevron-down');
        icon.classList.add('bx-chevron-up');
      }
    }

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

      Object.entries(filterData.examTypes).forEach(([key, data]) => {
        if (data.levels.includes(level)) {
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
      activity_of_integration: 'Scored through the term; counts towards the 20% school-based assessment.',
      project_work: 'S3 and S4 only. Every subject needs a project score or the learner gets Result 2 at UCE.',
      term_assessment: 'The school\'s own end-of-term or end-of-year assessment.',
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
          ? 'O-level uses activities of integration, project work and an end-of-term assessment.'
          : 'Type of examination');
      }
      document.querySelectorAll('#classesContainer input[type="checkbox"]').forEach(cb => {
        const ok = !limits || limits.includes(parseInt(cb.dataset.level, 10));
        cb.disabled = !ok;
        if (!ok) cb.checked = false;
        cb.closest('label')?.classList.toggle('is-off', !ok);
        cb.closest('label')?.setAttribute('title', ok ? '' : 'Doesn\'t apply to this class');
      });
    }

    document.getElementById('examType').addEventListener('change', applyClassLimits);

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
      document.getElementById('modalTitle').textContent = 'Create Exam Session';
      document.getElementById('examForm').reset();
      document.getElementById('examId').value = '';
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
          document.getElementById('modalTitle').textContent = 'Edit Exam Session';
          document.getElementById('examId').value = exam.id;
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
        const result = await response.json();
        if (result.success) {
          examModal.hide();
          setTimeout(() => location.reload(), 1000);
        } else {
        }
      } catch (error) {
      }
    });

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
        }
      } catch (error) {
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
        }
      } catch (error) {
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
        }
      } catch (error) {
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
        }
      } catch (error) {
      }
    });

  </script>
@endsection

