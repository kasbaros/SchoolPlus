@extends('layouts/contentNavbarLayout')
@section('title', 'Report Cards')

@section('vendor-style')
  <style>
    /* ============================================
       REPORT CARDS HUB - IMPROVED
       ============================================ */
    :root {
      --rc-primary: var(--brand-500);
      --rc-primary-light: var(--brand-400);
      --rc-primary-soft: rgba(var(--brand-500-rgb), 0.08);
      --rc-success: #12b886;
      --rc-success-soft: rgba(18, 184, 134, 0.1);
      --rc-warning: #fab005;
      --rc-warning-soft: rgba(250, 176, 5, 0.1);
      --rc-danger: #fa5252;
      --rc-danger-soft: rgba(250, 82, 82, 0.1);
      --rc-info: #228be6;
      --rc-info-soft: rgba(34, 139, 230, 0.1);
      --rc-surface: #ffffff;
      --rc-surface-secondary: #f8f9fa;
      --rc-border: #e9ecef;
      --rc-border-light: #f1f3f5;
      --rc-text-primary: #212529;
      --rc-text-secondary: #495057;
      --rc-text-muted: #868e96;
      --rc-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --rc-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --rc-radius-sm: 8px;
      --rc-radius-md: 12px;
      --rc-radius-lg: 16px;
      --rc-transition: all 0.2s ease;
    }

    /* Breadcrumb */
    .rc-breadcrumb {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 16px;
      font-size: 0.875rem;
    }

    .rc-breadcrumb a {
      color: var(--rc-text-muted);
      text-decoration: none;
    }

    .rc-breadcrumb a:hover {
      color: var(--rc-primary);
    }

    .rc-breadcrumb .current {
      color: var(--rc-text-primary);
      font-weight: 500;
    }

    /* Page Header */
    .rc-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .rc-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .rc-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--rc-primary-soft);
      border-radius: var(--rc-radius-md);
      color: var(--rc-primary);
      font-size: 1.6rem;
    }

    .rc-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--rc-text-primary);
      margin: 0;
    }

    .rc-page-subtitle {
      font-size: 0.9rem;
      color: var(--rc-text-muted);
      margin: 4px 0 0 0;
    }

    /* Buttons */
    .rc-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--rc-radius-sm);
      cursor: pointer;
      transition: var(--rc-transition);
      text-decoration: none;
    }

    .rc-btn-primary {
      color: white;
      background: var(--rc-primary);
    }

    .rc-btn-primary:hover {
      background: var(--rc-primary-light);
      color: white;
    }

    .rc-btn-secondary {
      color: var(--rc-text-secondary);
      background: var(--rc-surface);
      border: 1px solid var(--rc-border);
    }

    .rc-btn-secondary:hover {
      background: var(--rc-surface-secondary);
      color: var(--rc-text-primary);
    }

    .rc-btn-success {
      color: white;
      background: var(--rc-success);
    }

    .rc-btn-success:hover {
      background: #0ca678;
      color: white;
    }

    .rc-btn-sm {
      padding: 6px 12px;
      font-size: 0.8rem;
    }

    .rc-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    /* Info Card - Getting Started */
    .rc-info-card {
      box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2), 0 6px 20px 0 rgba(0, 0, 0, 0.19);
      border-radius: var(--rc-radius-lg);
      padding: 24px 28px;
      margin-bottom: 24px;
      color: black;
      position: relative;
      overflow: hidden;
    }

    .rc-info-card::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -20%;
      width: 300px;
      height: 300px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
    }

    .rc-info-card-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 20px;
      position: relative;
      z-index: 1;
    }

    .rc-info-card-content {
      flex: 1;
    }

    .rc-info-card-title {
      font-size: 1.25rem;
      font-weight: 700;
      margin: 0 0 8px 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .rc-info-card-desc {
      font-size: 0.9rem;
      opacity: 0.9;
      margin: 0 0 20px 0;
      line-height: 1.5;
    }

    .rc-info-card-dismiss {
      background: rgba(255, 255, 255, 0.2);
      border: none;
      width: 28px;
      height: 28px;
      border-radius: 50%;
      color: white;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: var(--rc-transition);
      flex-shrink: 0;
    }

    .rc-info-card-dismiss:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    /* Steps */
    .rc-steps {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
      position: relative;
      z-index: 1;
    }

    .rc-step {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 14px 16px;
      background: rgba(255, 255, 255, 0.15);
      border-radius: var(--rc-radius-sm);
      backdrop-filter: blur(4px);
    }

    .rc-step-number {
      width: 28px;
      height: 28px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: white;
      color: var(--rc-primary);
      border-radius: 50%;
      font-size: 0.85rem;
      font-weight: 700;
      flex-shrink: 0;
    }

    .rc-step-title {
      font-size: 0.9rem;
      font-weight: 600;
      margin: 0 0 4px 0;
    }

    .rc-step-desc {
      font-size: 0.8rem;
      opacity: 0.85;
      margin: 0;
      line-height: 1.4;
    }

    /* Quick Tips */
    .rc-tips {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 20px;
      padding-top: 16px;
      border-top: 1px solid rgba(255, 255, 255, 0.2);
      position: relative;
      z-index: 1;
    }

    .rc-tip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      background: rgba(255, 255, 255, 0.15);
      border-radius: 20px;
      font-size: 0.8rem;
    }

    .rc-tip i {
      opacity: 0.9;
    }

    /* Cards */
    .rc-card {
      background: var(--rc-surface);
      border: 1px solid var(--rc-border);
      border-radius: var(--rc-radius-lg);
      overflow: hidden;
    }

    .rc-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--rc-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .rc-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--rc-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .rc-card-body {
      padding: 24px;
    }

    /* Form Elements */
    .rc-form-group {
      margin-bottom: 20px;
    }

    .rc-form-hint {
      margin-top: 6px;
      font-size: 12px;
      color: var(--rc-text-secondary, #6b7280);
      line-height: 1.4;
    }

    .rc-form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--rc-text-secondary);
      margin-bottom: 8px;
    }

    .rc-form-select {
      width: 100%;
      padding: 12px 14px;
      border: 1px solid var(--rc-border);
      border-radius: var(--rc-radius-sm);
      font-size: 0.9rem;
      transition: var(--rc-transition);
      background: var(--rc-surface);
    }

    .rc-form-select:focus {
      outline: none;
      border-color: var(--rc-primary);
      box-shadow: 0 0 0 3px var(--rc-primary-soft);
    }

    /* Status Card */
    .rc-status-card {
      padding: 20px;
      background: var(--rc-surface-secondary);
      border-radius: var(--rc-radius-md);
      margin-bottom: 20px;
    }

    .rc-status-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
    }

    .rc-status-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--rc-text-primary);
    }

    .rc-status-badge {
      padding: 4px 12px;
      border-radius: 12px;
      font-size: 0.75rem;
      font-weight: 600;
    }

    .rc-status-badge.ready {
      background: var(--rc-success-soft);
      color: var(--rc-success);
    }

    .rc-status-badge.pending {
      background: var(--rc-warning-soft);
      color: var(--rc-warning);
    }

    .rc-status-badge.empty {
      background: var(--rc-danger-soft);
      color: var(--rc-danger);
    }

    .rc-progress-bar {
      height: 8px;
      background: var(--rc-border);
      border-radius: 4px;
      overflow: hidden;
      margin-bottom: 12px;
    }

    .rc-progress-fill {
      height: 100%;
      background: var(--rc-primary);
      border-radius: 4px;
      transition: width 0.3s ease;
    }

    .rc-progress-fill.complete {
      background: var(--rc-success);
    }

    .rc-stats-row {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
    }

    .rc-stat-item {
      text-align: center;
      padding: 10px;
      background: var(--rc-surface);
      border-radius: var(--rc-radius-sm);
    }

    .rc-stat-value {
      font-size: 1.3rem;
      font-weight: 700;
      color: var(--rc-text-primary);
    }

    .rc-stat-label {
      font-size: 0.75rem;
      color: var(--rc-text-muted);
    }

    .rc-actions {
      display: flex;
      gap: 12px;
      margin-top: 20px;
      flex-wrap: wrap;
    }

    /* Missing Data Warning */
    .rc-warning-box {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 14px 16px;
      background: var(--rc-warning-soft);
      border-radius: var(--rc-radius-sm);
      border-left: 3px solid var(--rc-warning);
      margin-top: 16px;
    }

    .rc-warning-box i {
      color: var(--rc-warning);
      font-size: 1.2rem;
      flex-shrink: 0;
      margin-top: 2px;
    }

    .rc-warning-box p {
      margin: 0;
      font-size: 0.85rem;
      color: var(--rc-text-secondary);
      line-height: 1.5;
    }

    .rc-warning-box a {
      color: var(--rc-primary);
      font-weight: 600;
    }

    /* Student List */
    .rc-student-list {
      max-height: 500px;
      overflow-y: auto;
    }

    .rc-student-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 14px 20px;
      border-bottom: 1px solid var(--rc-border-light);
      transition: var(--rc-transition);
    }

    .rc-student-item:hover {
      background: var(--rc-surface-secondary);
    }

    .rc-student-item:last-child {
      border-bottom: none;
    }

    .rc-student-info {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .rc-student-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--rc-primary-soft);
      color: var(--rc-primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
      font-size: 0.9rem;
    }

    .rc-student-name {
      font-weight: 500;
      color: var(--rc-text-primary);
    }

    .rc-student-code {
      font-size: 0.8rem;
      color: var(--rc-text-muted);
    }

    .rc-student-actions {
      display: flex;
      gap: 8px;
    }

    .rc-student-actions .rc-btn {
      position: relative;
    }

    .rc-student-actions .rc-btn[title]:hover::after {
      content: attr(title);
      position: absolute;
      bottom: 100%;
      left: 50%;
      transform: translateX(-50%);
      padding: 6px 10px;
      background: var(--rc-text-primary);
      color: white;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 4px;
      white-space: nowrap;
      z-index: 10;
      margin-bottom: 6px;
    }

    .rc-student-actions .rc-btn[title]:hover::before {
      content: '';
      position: absolute;
      bottom: 100%;
      left: 50%;
      transform: translateX(-50%);
      border: 5px solid transparent;
      border-top-color: var(--rc-text-primary);
      margin-bottom: -4px;
      z-index: 10;
    }

    /* Action Legend */
    .rc-actions-legend {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 12px 20px;
      background: var(--rc-surface-secondary);
      border-bottom: 1px solid var(--rc-border);
      font-size: 0.8rem;
      color: var(--rc-text-muted);
    }

    .rc-legend-item {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .rc-legend-item i {
      font-size: 1rem;
    }

    /* Empty State */
    .rc-empty-state {
      text-align: center;
      padding: 60px 24px;
      color: var(--rc-text-muted);
    }

    .rc-empty-state i {
      font-size: 3.5rem;
      margin-bottom: 16px;
      opacity: 0.3;
      display: block;
    }

    .rc-empty-state h4 {
      font-size: 1.1rem;
      color: var(--rc-text-secondary);
      margin: 0 0 8px 0;
    }

    .rc-empty-state p {
      margin: 0;
      font-size: 0.9rem;
    }

    /* Loading */
    .rc-loading {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px;
      gap: 10px;
      color: var(--rc-text-muted);
    }

    .rc-loading i {
      animation: spin 1s linear infinite;
      font-size: 1.5rem;
    }

    @keyframes spin {
      from {
        transform: rotate(0deg);
      }
      to {
        transform: rotate(360deg);
      }
    }

    /* Preview Modal */
    .rc-modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(4px);
      z-index: 9998;
      display: none;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .rc-modal-overlay.active {
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 1;
    }

    .rc-modal {
      background: var(--rc-surface);
      border-radius: var(--rc-radius-lg);
      width: 90%;
      max-width: 900px;
      max-height: 90vh;
      display: flex;
      flex-direction: column;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
      transform: scale(0.9);
      transition: transform 0.3s ease;
    }

    .rc-modal-overlay.active .rc-modal {
      transform: scale(1);
    }

    .rc-modal-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 24px;
      border-bottom: 1px solid var(--rc-border);
    }

    .rc-modal-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--rc-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .rc-modal-close {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--rc-surface-secondary);
      border: none;
      border-radius: 50%;
      font-size: 1.3rem;
      color: var(--rc-text-muted);
      cursor: pointer;
      transition: var(--rc-transition);
    }

    .rc-modal-close:hover {
      background: var(--rc-danger-soft);
      color: var(--rc-danger);
    }

    .rc-modal-body {
      flex: 1;
      overflow: hidden;
      position: relative;
      min-height: 500px;
    }

    .rc-modal-body iframe {
      width: 100%;
      height: 100%;
      border: none;
      min-height: 500px;
    }

    .rc-modal-loading {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      background: var(--rc-surface);
      gap: 16px;
      color: var(--rc-text-muted);
    }

    .rc-modal-loading i {
      font-size: 2.5rem;
      animation: spin 1s linear infinite;
      color: var(--rc-primary);
    }

    .rc-modal-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 24px;
      border-top: 1px solid var(--rc-border);
      background: var(--rc-surface-secondary);
    }

    .rc-modal-student-info {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .rc-modal-student-avatar {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--rc-primary-soft);
      color: var(--rc-primary);
      border-radius: 50%;
      font-weight: 600;
    }

    .rc-modal-student-name {
      font-weight: 600;
      color: var(--rc-text-primary);
    }

    .rc-modal-student-code {
      font-size: 0.8rem;
      color: var(--rc-text-muted);
    }

    .rc-modal-actions {
      display: flex;
      gap: 10px;
    }

    /* Toast */
    .rc-toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      padding: 14px 20px;
      border-radius: var(--rc-radius-sm);
      color: white;
      font-size: 0.875rem;
      font-weight: 500;
      z-index: 9999;
      display: flex;
      align-items: center;
      gap: 10px;
      animation: slideIn 0.3s ease;
    }

    .rc-toast.success {
      background: var(--rc-success);
    }

    .rc-toast.error {
      background: var(--rc-danger);
    }

    .rc-toast.info {
      background: var(--rc-info);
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

    /* Responsive */
    @media (max-width: 991px) {
      .rc-steps {
        grid-template-columns: 1fr;
      }

      .rc-info-card-header {
        flex-direction: column;
      }
    }

    @media (max-width: 768px) {
      .rc-modal {
        width: 95%;
        max-height: 95vh;
      }

      .rc-modal-footer {
        flex-direction: column;
        gap: 12px;
      }

      .rc-modal-actions {
        width: 100%;
      }

      .rc-modal-actions .rc-btn {
        flex: 1;
        justify-content: center;
      }

      .rc-student-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
      }

      .rc-student-actions {
        width: 100%;
      }

      .rc-student-actions .rc-btn {
        flex: 1;
        justify-content: center;
      }
    }

    /* Kit bridge: inside the SP kit the --rc-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --rc-border: var(--tk-border);
      --rc-border-light: var(--tk-border);
      --rc-danger: var(--tk-bad);
      --rc-danger-soft: var(--tk-bad-soft);
      --rc-primary: var(--tk-primary);
      --rc-primary-light: var(--tk-primary-strong);
      --rc-primary-soft: var(--tk-primary-soft);
      --rc-radius-md: var(--tk-radius);
      --rc-success: var(--tk-ok);
      --rc-success-soft: var(--tk-ok-soft);
      --rc-surface: var(--tk-surface);
      --rc-surface-secondary: var(--tk-surface-2);
      --rc-text-muted: var(--tk-ink-3);
      --rc-text-primary: var(--tk-ink);
      --rc-text-secondary: var(--tk-ink-2);
      --rc-warning: var(--tk-warn);
      --rc-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --rc-info: #93c5fd;
      --rc-info-soft: rgba(59, 130, 246, .14);
      --rc-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --rc-shadow-sm: none;
    }
    .sp-page.rc-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .rc-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page rc-hub">
  <div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    

  <x-sp.page-header eyebrow="Academics" title="Report Cards" lede="Generate and print student report cards">
    <x-slot:actions>
        <a href="{{ route('results.index') }}" class="sp-button sp-quiet">
        <i class='bx bx-arrow-back'></i> Back to Results
        </a>
    </x-slot:actions>
  </x-sp.page-header>

    <!-- Info Card - Getting Started -->
    <div class="rc-info-card" id="infoCard">
      <div class="rc-info-card-header">
        <div class="rc-info-card-content">
          <h3 class="rc-info-card-title">
            <i class='bx bx-bulb'></i> How to Generate Report Cards
          </h3>
          <p class="rc-info-card-desc">
            Generate professional report cards for your students. Before printing, ensure all exam results have been
            entered for the selected class.
          </p>

          <div class="rc-steps">
            <div class="rc-step">
              <div class="rc-step-number">1</div>
              <div>
                <h4 class="rc-step-title">Select Exam</h4>
                <p class="rc-step-desc">Choose the examination period for which you want to generate reports</p>
              </div>
            </div>
            <div class="rc-step">
              <div class="rc-step-number">2</div>
              <div>
                <h4 class="rc-step-title">Select Class</h4>
                <p class="rc-step-desc">Pick the class to view all students and their report status</p>
              </div>
            </div>
            <div class="rc-step">
              <div class="rc-step-number">3</div>
              <div>
                <h4 class="rc-step-title">Preview & Print</h4>
                <p class="rc-step-desc">Preview individual reports or print all at once</p>
              </div>
            </div>
          </div>

          <div class="rc-tips">
            <span class="rc-tip"><i class='bx bx-check'></i> Ensure all marks are entered</span>
            <span class="rc-tip"><i class='bx bx-check'></i> Verify grading scales are set</span>
            <span class="rc-tip"><i class='bx bx-check'></i> Check school details in settings</span>
          </div>
        </div>
        <button class="rc-info-card-dismiss" onclick="dismissInfoCard()" title="Dismiss">
          <i class='bx bx-x'></i>
        </button>
      </div>
    </div>

    <div class="row">
      <!-- Selection Panel -->
      <div class="col-lg-4">
        <div class="rc-card">
          <div class="rc-card-header">
            <h4 class="rc-card-title"><i class='bx bx-filter-alt'></i> Select Options</h4>
          </div>
          <div class="rc-card-body">
            <div class="rc-form-group">
              <label class="rc-form-label">Report</label>
              <select id="examSelect" class="rc-form-select" onchange="onExamChange()">
                <option value="">-- Select report --</option>
                @if($oLevelTerms->isNotEmpty())
                  <optgroup label="O-level term reports (S1–S4)">
                    @foreach($oLevelTerms as $t)
                      <option value="term:{{ $t->id }}" {{ request('term_id') == $t->id ? 'selected' : '' }}>
                        Term report · {{ $t->type }} {{ $t->academic_year }}
                      </option>
                    @endforeach
                  </optgroup>
                @endif
                @if($exams->isNotEmpty())
                  <optgroup label="Exam report cards">
                    @foreach($exams as $exam)
                      <option value="{{ $exam->id }}" {{ request('exam_id') == $exam->id ? 'selected' : '' }}>
                        {{ $exam->name }} ({{ $exam->term ? $exam->term->type . ' ' . $exam->term->academic_year : 'No term' }})
                      </option>
                    @endforeach
                  </optgroup>
                @endif
              </select>
              <div class="rc-form-hint" id="reportHint" hidden>
                Combines the term's activities of integration, project work and end-of-term assessment into an A–E level per subject. No positions.
              </div>
            </div>

            <div class="rc-form-group">
              <label class="rc-form-label">Class</label>
              <select id="classSelect" class="rc-form-select" onchange="onClassChange()">
                <option value="">-- Select Class --</option>
                @foreach($classes as $class)
                  <option value="{{ $class->id }}" data-level="{{ $class->level }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>
                    {{ $class->name_level ?? $class->name }} ({{ $class->students_count }} students)
                  </option>
                @endforeach
              </select>
            </div>

            <!-- Status Card -->
            <div id="statusCard" style="display: none;">
              <div class="rc-status-card">
                <div class="rc-status-header">
                  <span class="rc-status-title">Report Status</span>
                  <span class="rc-status-badge" id="statusBadge">Pending</span>
                </div>
                <div class="rc-progress-bar">
                  <div class="rc-progress-fill" id="progressBar" style="width: 0%;"></div>
                </div>
                <div class="rc-stats-row">
                  <div class="rc-stat-item">
                    <div class="rc-stat-value" id="statTotal">0</div>
                    <div class="rc-stat-label">Total</div>
                  </div>
                  <div class="rc-stat-item">
                    <div class="rc-stat-value" id="statWithResults">0</div>
                    <div class="rc-stat-label">With Results</div>
                  </div>
                  <div class="rc-stat-item">
                    <div class="rc-stat-value" id="statSubjects">0</div>
                    <div class="rc-stat-label">Subjects</div>
                  </div>
                </div>
              </div>

              <!-- Warning if not ready -->
              <div class="rc-warning-box" id="warningBox" style="display: none;">
                <i class='bx bx-error-circle'></i>
                <p>Some students don't have results yet. <a href="#" id="enterMarksLink">Enter marks</a> to complete all
                  report cards.</p>
              </div>

              <div class="rc-actions">
                <button class="sp-button sp-go" id="btnBulkPrint" onclick="bulkPrint()" disabled style="flex: 1;">
                  <i class='bx bx-printer'></i> Print All Report Cards
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Students List -->
      <div class="col-lg-8">
        <div class="rc-card">
          <div class="rc-card-header">
            <h4 class="rc-card-title"><i class='bx bx-group'></i> Students <span id="studentCount"
                                                                                 class="text-muted"></span></h4>
            <div id="listActions" style="display: none;">
              <button class="sp-button sp-quiet sp-sm" onclick="bulkPrint()">
                <i class='bx bx-printer'></i> Print All
              </button>
            </div>
          </div>
          <div class="rc-card-body" style="padding: 0;">
            <div id="studentListContainer">
              <div class="rc-empty-state">
                <i class='bx bx-select-multiple'></i>
                <h4>Select report &amp; class</h4>
                <p>Choose a report and a class to see the students and print their reports</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Preview Modal -->
  <div class="rc-modal-overlay" id="previewModal">
    <div class="rc-modal">
      <div class="rc-modal-header">
        <h4 class="rc-modal-title"><i class='bx bx-file'></i> Report Card Preview</h4>
        <button class="rc-modal-close" onclick="closePreviewModal()"><i class='bx bx-x'></i></button>
      </div>
      <div class="rc-modal-body">
        <div class="rc-modal-loading" id="modalLoading">
          <i class='bx bx-loader-alt'></i>
          <span>Generating report card...</span>
        </div>
        <iframe id="previewFrame" src="about:blank"></iframe>
      </div>
      <div class="rc-modal-footer">
        <div class="rc-modal-student-info">
          <div class="rc-modal-student-avatar" id="modalStudentAvatar">--</div>
          <div>
            <div class="rc-modal-student-name" id="modalStudentName">Student Name</div>
            <div class="rc-modal-student-code" id="modalStudentCode">Student Code</div>
          </div>
        </div>
        <div class="rc-modal-actions">
          <button class="sp-button sp-quiet" onclick="openInNewTab()">
            <i class='bx bx-link-external'></i> Open in New Tab
          </button>
          <button class="sp-button sp-go" onclick="downloadCurrentReport()">
            <i class='bx bx-download'></i> Download PDF
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
  <script>
    let currentExamId = '{{ request("term_id") ? "term:" . request("term_id") : request("exam_id") }}' || null;

    // "term:12" = an O-level term report; a plain id = a single exam's report card.
    function isTermMode() {
      return String(currentExamId || '').startsWith('term:');
    }

    function termId() {
      return String(currentExamId).slice(5);
    }

    function reportUrl(kind, studentId) {
      if (isTermMode()) {
        const base = { preview: '/report-cards/term', stream: '/report-cards/term/stream', download: '/report-cards/term/download' }[kind];
        return `${base}?term_id=${termId()}&student_id=${studentId}`;
      }
      return `/report-cards/${kind}?exam_id=${currentExamId}&student_id=${studentId}`;
    }

    // Term reports are for O-level classes (S1–S4) only.
    function syncClassOptions() {
      const term = isTermMode();
      document.getElementById('reportHint').hidden = !term;
      const select = document.getElementById('classSelect');
      [...select.options].forEach(o => {
        if (!o.value) return;
        const lvl = parseInt(o.dataset.level, 10);
        o.hidden = term && !(lvl >= 11 && lvl <= 14);
      });
      if (select.selectedOptions[0]?.hidden) {
        select.value = '';
        currentClassId = null;
      }
    }
    let currentClassId = '{{ request("class_id") }}' || null;
    let currentStudentId = null;
    let currentStudentData = null;
    let studentsData = [];

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
      // Check if exam and class were passed via URL
      if (currentExamId) {
        document.getElementById('examSelect').value = currentExamId;
        syncClassOptions();
      }
      if (currentExamId && currentClassId) {
        document.getElementById('classSelect').value = currentClassId;
        loadStatus();
        loadStudents();
      }

      // Check if info card was dismissed before
      if (localStorage.getItem('rc_info_dismissed') === 'true') {
        document.getElementById('infoCard').style.display = 'none';
      }
    });

    function dismissInfoCard() {
      document.getElementById('infoCard').style.display = 'none';
      localStorage.setItem('rc_info_dismissed', 'true');
    }

    function onExamChange() {
      currentExamId = document.getElementById('examSelect').value;
      syncClassOptions();
      if (currentExamId && currentClassId) {
        loadStatus();
        loadStudents();
        updateEnterMarksLink();
      } else {
        hideStatus();
      }
    }

    function onClassChange() {
      currentClassId = document.getElementById('classSelect').value;
      if (currentExamId && currentClassId) {
        loadStatus();
        loadStudents();
        updateEnterMarksLink();
      } else {
        hideStatus();
      }
    }

    function updateEnterMarksLink() {
      const link = document.getElementById('enterMarksLink');
      if (link) {
        link.href = isTermMode()
          ? '/results'
          : `/results/marks-entry?exam_id=${currentExamId}&class_id=${currentClassId}`;
      }
    }

    function hideStatus() {
      document.getElementById('statusCard').style.display = 'none';
      document.getElementById('listActions').style.display = 'none';
      document.getElementById('studentListContainer').innerHTML = `
      <div class="rc-empty-state">
        <i class='bx bx-select-multiple'></i>
        <h4>Select report &amp; class</h4>
        <p>Choose a report and a class to see the students and print their reports</p>
      </div>
    `;
    }

    async function loadStatus() {
      try {
        const response = await fetch(isTermMode()
          ? `/report-cards/term/status?term_id=${termId()}&class_id=${currentClassId}`
          : `/report-cards/status?exam_id=${currentExamId}&class_id=${currentClassId}`);
        const data = await response.json();

        if (data.success) {
          document.getElementById('statusCard').style.display = 'block';
          document.getElementById('statTotal').textContent = data.total_students;
          document.getElementById('statWithResults').textContent = data.students_with_results;
          document.getElementById('statSubjects').textContent = data.subjects_entered;

          const percentage = data.completion_percentage;
          document.getElementById('progressBar').style.width = percentage + '%';

          const progressBar = document.getElementById('progressBar');
          const badge = document.getElementById('statusBadge');
          const warningBox = document.getElementById('warningBox');
          const btnBulk = document.getElementById('btnBulkPrint');

          if (percentage >= 80) {
            progressBar.classList.add('complete');
            badge.textContent = 'Ready';
            badge.className = 'rc-status-badge ready';
            warningBox.style.display = 'none';
            btnBulk.disabled = false;
          } else if (percentage > 0) {
            progressBar.classList.remove('complete');
            badge.textContent = 'Partial';
            badge.className = 'rc-status-badge pending';
            warningBox.style.display = 'flex';
            updateEnterMarksLink();
            btnBulk.disabled = false;
          } else {
            progressBar.classList.remove('complete');
            badge.textContent = 'No Results';
            badge.className = 'rc-status-badge empty';
            warningBox.style.display = 'flex';
            updateEnterMarksLink();
            btnBulk.disabled = true;
          }
        }
      } catch (error) {
        console.error('Error loading status:', error);
      }
    }

    async function loadStudents() {
      const container = document.getElementById('studentListContainer');
      container.innerHTML = '<div class="rc-loading"><i class="bx bx-loader-alt"></i> Loading students...</div>';

      try {
        const response = await fetch(`/classes/${currentClassId}/students?limit=100`);
        const data = await response.json();

        if (data.students && data.students.length > 0) {
          studentsData = data.students;
          document.getElementById('studentCount').textContent = `(${data.students.length})`;
          document.getElementById('listActions').style.display = 'block';

          let html = `
          <div class="rc-actions-legend">
            <span style="font-weight: 600; color: var(--rc-text-secondary);">Actions:</span>
            <span class="rc-legend-item"><i class='bx bx-show'></i> Quick Preview</span>
            <span class="rc-legend-item"><i class='bx bx-link-external'></i> Full Page</span>
            <span class="rc-legend-item"><i class='bx bx-download'></i> Download PDF</span>
          </div>
        `;

          html += '<div class="rc-student-list">' + data.students.map(s => `
          <div class="rc-student-item">
            <div class="rc-student-info">
              <div class="rc-student-avatar">${(s.first_name || 'S').charAt(0)}${(s.surname || '').charAt(0)}</div>
              <div>
                <div class="rc-student-name">${s.first_name || ''} ${s.surname || ''}</div>
                <div class="rc-student-code">${s.student_code || 'No Code'}</div>
              </div>
            </div>
            <div class="rc-student-actions">
              <button class="sp-button sp-quiet sp-sm" onclick="previewReport(${s.id}, '${s.first_name || ''}', '${s.surname || ''}', '${s.student_code || ''}')" title="Quick Preview">
                <i class='bx bx-show'></i>
              </button>
              <a href="${reportUrl('preview', s.id)}" class="sp-button sp-quiet sp-sm" title="Full Preview" target="_blank">
                <i class='bx bx-link-external'></i>
              </a>
              <button class="sp-button sp-go sp-sm" onclick="downloadReport(${s.id})" title="Download PDF">
                <i class='bx bx-download'></i>
              </button>
            </div>
          </div>
        `).join('') + '</div>';

          container.innerHTML = html;
        } else {
          document.getElementById('listActions').style.display = 'none';
          container.innerHTML = `
          <div class="rc-empty-state">
            <i class='bx bx-user-x'></i>
            <h4>No Students Found</h4>
            <p>This class has no students enrolled</p>
          </div>
        `;
        }
      } catch (error) {
        console.error('Error loading students:', error);
        container.innerHTML = '<div class="rc-empty-state"><i class="bx bx-error-circle"></i><h4>Failed to Load</h4><p>Could not load students. Please try again.</p></div>';
      }
    }

    function previewReport(studentId, firstName, surname, code) {
      currentStudentId = studentId;
      currentStudentData = { firstName, surname, code };

      // Update modal info
      document.getElementById('modalStudentAvatar').textContent = (firstName.charAt(0) || 'S') + (surname.charAt(0) || '');
      document.getElementById('modalStudentName').textContent = `${firstName} ${surname}`;
      document.getElementById('modalStudentCode').textContent = code || 'No Code';

      // Show modal and loading
      const modal = document.getElementById('previewModal');
      const loading = document.getElementById('modalLoading');
      const iframe = document.getElementById('previewFrame');

      modal.classList.add('active');
      loading.style.display = 'flex';
      iframe.style.display = 'none';

      // Load the report in iframe
      iframe.src = reportUrl('stream', studentId);

      iframe.onload = function() {
        loading.style.display = 'none';
        iframe.style.display = 'block';
      };
    }

    function closePreviewModal() {
      const modal = document.getElementById('previewModal');
      modal.classList.remove('active');
      document.getElementById('previewFrame').src = 'about:blank';
      currentStudentId = null;
      currentStudentData = null;
    }

    function openInNewTab() {
      if (currentStudentId) {
        window.open(reportUrl('stream', currentStudentId), '_blank');
      }
    }

    function downloadCurrentReport() {
      if (currentStudentId) {
        downloadReport(currentStudentId);
      }
    }

    function downloadReport(studentId) {
      window.location.href = reportUrl('download', studentId);
    }

    function bulkPrint() {
      if (!currentExamId || !currentClassId) {
        return;
      }

      window.location.href = isTermMode()
        ? `/report-cards/term/bulk?term_id=${termId()}&class_id=${currentClassId}`
        : `/report-cards/bulk?exam_id=${currentExamId}&class_id=${currentClassId}`;
    }

    // Close modal on overlay click
    document.getElementById('previewModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closePreviewModal();
      }
    });

    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closePreviewModal();
      }
    });

  </script>
@endsection
