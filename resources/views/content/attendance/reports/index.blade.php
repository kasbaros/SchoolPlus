{{--@extends('layouts/contentNavbarLayout')--}}

{{--@section('title', 'Attendance Reports')--}}

{{--@section('content')--}}
{{--  <div class="container-fluid">--}}
{{--    @include('_partials._page-header', [--}}
{{--        'pageTitle' => 'Attendance Reports',--}}
{{--        'breadcrumbs' => [--}}
{{--            ['text' => 'Attendance', 'url' => route('attendance.index')],--}}
{{--            ['text' => 'Reports', 'url' => '#'],--}}
{{--        ],--}}
{{--        'headerMessage' => 'Generate and export attendance reports',--}}
{{--        'iconToDisplay' => 'fas fa-chart-bar',--}}
{{--    ])--}}


{{--    <!-- Quick Stats -->--}}
{{--    <div class="row mb-4">--}}
{{--      <div class="col-md-4">--}}
{{--        <div class="card bg-primary text-white">--}}
{{--          <div class="card-body">--}}
{{--            <div class="d-flex justify-content-between align-items-center">--}}
{{--              <div>--}}
{{--                <h6 class="text-white-50 mb-1">Today's Total</h6>--}}
{{--                <h3 class="mb-0">{{ $stats['today_total'] }}</h3>--}}
{{--              </div>--}}
{{--              <i class="bx bx-user bx-lg opacity-50"></i>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--      <div class="col-md-4">--}}
{{--        <div class="card bg-success text-white">--}}
{{--          <div class="card-body">--}}
{{--            <div class="d-flex justify-content-between align-items-center">--}}
{{--              <div>--}}
{{--                <h6 class="text-white-50 mb-1">Marked Today</h6>--}}
{{--                <h3 class="mb-0">{{ $stats['today_marked'] }}</h3>--}}
{{--              </div>--}}
{{--              <i class="bx bx-check-circle bx-lg opacity-50"></i>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--      <div class="col-md-4">--}}
{{--        <div class="card bg-warning text-white">--}}
{{--          <div class="card-body">--}}
{{--            <div class="d-flex justify-content-between align-items-center">--}}
{{--              <div>--}}
{{--                <h6 class="text-white-50 mb-1">Pending</h6>--}}
{{--                <h3 class="mb-0">{{ $stats['today_pending'] }}</h3>--}}
{{--              </div>--}}
{{--              <i class="bx bx-time bx-lg opacity-50"></i>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}

{{--    <!-- Report Types -->--}}
{{--    <div class="row">--}}
{{--      <!-- Class Attendance Report -->--}}
{{--      <div class="col-lg-6 col-xl-4 mb-4">--}}
{{--        <div class="card h-100">--}}
{{--          <div class="card-body">--}}
{{--            <div class="d-flex align-items-center mb-3">--}}
{{--              <div class="avatar avatar-md me-3">--}}
{{--                <span class="avatar-initial rounded bg-label-primary">--}}
{{--                  <i class="bx bx-chalkboard"></i>--}}
{{--                </span>--}}
{{--              </div>--}}
{{--              <div>--}}
{{--                <h5 class="mb-0">Class Attendance Register</h5>--}}
{{--                <small class="text-muted">Daily attendance by class</small>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <p class="text-muted mb-3">--}}
{{--              View and export daily attendance records for a specific class.--}}
{{--              Includes student-wise attendance status and summary statistics.--}}
{{--            </p>--}}
{{--            <ul class="list-unstyled mb-3">--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>Student attendance grid</li>--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>Date range selection</li>--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>PDF & Excel export</li>--}}
{{--            </ul>--}}
{{--            <a href="{{ route('attendance.reports.class') }}" class="btn btn-primary w-100">--}}
{{--              <i class="bx bx-file me-1"></i> Generate Report--}}
{{--            </a>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Student Attendance Report -->--}}
{{--      <div class="col-lg-6 col-xl-4 mb-4">--}}
{{--        <div class="card h-100">--}}
{{--          <div class="card-body">--}}
{{--            <div class="d-flex align-items-center mb-3">--}}
{{--              <div class="avatar avatar-md me-3">--}}
{{--                <span class="avatar-initial rounded bg-label-info">--}}
{{--                  <i class="bx bx-user"></i>--}}
{{--                </span>--}}
{{--              </div>--}}
{{--              <div>--}}
{{--                <h5 class="mb-0">Student Attendance Report</h5>--}}
{{--                <small class="text-muted">Individual student history</small>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <p class="text-muted mb-3">--}}
{{--              View detailed attendance history for a specific student.--}}
{{--              Includes trends, patterns, and absence analysis.--}}
{{--            </p>--}}
{{--            <ul class="list-unstyled mb-3">--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>Attendance timeline</li>--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>Absence patterns</li>--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>Monthly trends</li>--}}
{{--            </ul>--}}
{{--            <a href="{{ route('attendance.reports.student') }}" class="btn btn-info w-100">--}}
{{--              <i class="bx bx-file me-1"></i> Generate Report--}}
{{--            </a>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Summary Report -->--}}
{{--      <div class="col-lg-6 col-xl-4 mb-4">--}}
{{--        <div class="card h-100">--}}
{{--          <div class="card-body">--}}
{{--            <div class="d-flex align-items-center mb-3">--}}
{{--              <div class="avatar avatar-md me-3">--}}
{{--                <span class="avatar-initial rounded bg-label-success">--}}
{{--                  <i class="bx bx-bar-chart-alt-2"></i>--}}
{{--                </span>--}}
{{--              </div>--}}
{{--              <div>--}}
{{--                <h5 class="mb-0">School Summary Report</h5>--}}
{{--                <small class="text-muted">School-wide overview</small>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <p class="text-muted mb-3">--}}
{{--              View school-wide attendance summary across all classes.--}}
{{--              Compare attendance rates and identify areas of concern.--}}
{{--            </p>--}}
{{--            <ul class="list-unstyled mb-3">--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>Class comparison</li>--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>School averages</li>--}}
{{--              <li class="mb-1"><i class="bx bx-check text-success me-2"></i>Quick insights</li>--}}
{{--            </ul>--}}
{{--            <a href="{{ route('attendance.reports.summary') }}" class="btn btn-success w-100">--}}
{{--              <i class="bx bx-file me-1"></i> Generate Report--}}
{{--            </a>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}

{{--    <!-- Quick Actions -->--}}
{{--    <div class="card">--}}
{{--      <div class="card-header">--}}
{{--        <h5 class="mb-0">Quick Export</h5>--}}
{{--      </div>--}}
{{--      <div class="card-body">--}}
{{--        <form action="{{ route('attendance.reports.class.excel') }}" method="GET" class="row g-3">--}}
{{--          <div class="col-md-4">--}}
{{--            <label class="form-label">Select Class</label>--}}
{{--            <select name="class_id" class="form-select" required>--}}
{{--              <option value="">-- Select Class --</option>--}}
{{--              @foreach($classes as $class)--}}
{{--                <option value="{{ $class->id }}">{{ $class->level_name }} - {{ $class->name }}</option>--}}
{{--              @endforeach--}}
{{--            </select>--}}
{{--          </div>--}}
{{--          <div class="col-md-3">--}}
{{--            <label class="form-label">From Date</label>--}}
{{--            <input type="date" name="date_from" class="form-control"--}}
{{--                   value="{{ now()->startOfWeek()->toDateString() }}" required>--}}
{{--          </div>--}}
{{--          <div class="col-md-3">--}}
{{--            <label class="form-label">To Date</label>--}}
{{--            <input type="date" name="date_to" class="form-control"--}}
{{--                   value="{{ now()->toDateString() }}" required>--}}
{{--          </div>--}}
{{--          <div class="col-md-2">--}}
{{--            <label class="form-label">&nbsp;</label>--}}
{{--            <div class="d-flex gap-2">--}}
{{--              <button type="submit" class="btn btn-outline-success flex-grow-1">--}}
{{--                <i class="bx bx-spreadsheet"></i> Excel--}}
{{--              </button>--}}
{{--              <button type="submit" formaction="{{ route('attendance.reports.class.pdf') }}"--}}
{{--                      class="btn btn-outline-danger flex-grow-1">--}}
{{--                <i class="bx bx-file-blank"></i> PDF--}}
{{--              </button>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </form>--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </div>--}}
{{--@endsection--}}


@extends('layouts/contentNavbarLayout')

@section('title', 'Attendance Reports')

@section('page-style')
  <style>
    /* ============================================
       ATTENDANCE REPORTS - MODERN DESIGN SYSTEM
       ============================================ */

    :root {
      --rpt-primary: #3b5bdb;
      --rpt-primary-light: #4c6ef5;
      --rpt-primary-soft: rgba(59, 91, 219, 0.08);
      --rpt-primary-glow: rgba(59, 91, 219, 0.15);
      --rpt-success: #12b886;
      --rpt-success-soft: rgba(18, 184, 134, 0.1);
      --rpt-danger: #fa5252;
      --rpt-danger-soft: rgba(250, 82, 82, 0.1);
      --rpt-warning: #fab005;
      --rpt-warning-soft: rgba(250, 176, 5, 0.1);
      --rpt-info: #228be6;
      --rpt-info-soft: rgba(34, 139, 230, 0.1);
      --rpt-purple: #7950f2;
      --rpt-purple-soft: rgba(121, 80, 242, 0.1);
      --rpt-orange: #fd7e14;
      --rpt-orange-soft: rgba(253, 126, 20, 0.1);
      --rpt-surface: #ffffff;
      --rpt-surface-secondary: #f8f9fa;
      --rpt-surface-tertiary: #f1f3f5;
      --rpt-border: #e9ecef;
      --rpt-border-light: #f1f3f5;
      --rpt-text-primary: #212529;
      --rpt-text-secondary: #495057;
      --rpt-text-muted: #868e96;
      --rpt-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --rpt-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --rpt-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --rpt-shadow-focus: 0 0 0 3px var(--rpt-primary-glow);
      --rpt-radius-sm: 8px;
      --rpt-radius-md: 12px;
      --rpt-radius-lg: 16px;
      --rpt-transition: all 0.2s ease;
    }

    /* Page Header */
    .rpt-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .rpt-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .rpt-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--rpt-orange-soft);
      border-radius: var(--rpt-radius-md);
      color: var(--rpt-orange);
      font-size: 1.6rem;
    }

    .rpt-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--rpt-text-primary);
      margin: 0;
    }

    .rpt-page-subtitle {
      font-size: 0.9rem;
      color: var(--rpt-text-muted);
      margin: 4px 0 0 0;
    }

    .rpt-header-actions {
      display: flex;
      gap: 10px;
    }

    .rpt-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--rpt-radius-sm);
      cursor: pointer;
      transition: var(--rpt-transition);
      text-decoration: none;
    }

    .rpt-btn-secondary {
      color: var(--rpt-text-secondary);
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
    }

    .rpt-btn-secondary:hover {
      background: var(--rpt-surface-secondary);
      color: var(--rpt-text-primary);
      border-color: var(--rpt-text-muted);
    }

    /* Stats Bar */
    .rpt-stats-bar {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 767px) {
      .rpt-stats-bar {
        grid-template-columns: 1fr;
      }
    }

    .rpt-stat-card {
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
      border-radius: var(--rpt-radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      transition: var(--rpt-transition);
    }

    .rpt-stat-card:hover {
      box-shadow: var(--rpt-shadow-md);
    }

    .rpt-stat-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--rpt-radius-sm);
      font-size: 1.3rem;
    }

    .rpt-stat-icon.primary {
      background: var(--rpt-primary-soft);
      color: var(--rpt-primary);
    }

    .rpt-stat-icon.success {
      background: var(--rpt-success-soft);
      color: var(--rpt-success);
    }

    .rpt-stat-icon.warning {
      background: var(--rpt-warning-soft);
      color: var(--rpt-warning);
    }

    .rpt-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--rpt-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .rpt-stat-label {
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--rpt-text-muted);
    }

    /* Report Cards Grid */
    .rpt-cards-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .rpt-cards-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 767px) {
      .rpt-cards-grid {
        grid-template-columns: 1fr;
      }
    }

    .rpt-report-card {
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
      border-radius: var(--rpt-radius-lg);
      padding: 24px;
      display: flex;
      flex-direction: column;
      transition: var(--rpt-transition);
    }

    .rpt-report-card:hover {
      border-color: var(--rpt-primary);
      box-shadow: var(--rpt-shadow-md);
      transform: translateY(-2px);
    }

    .rpt-report-header {
      display: flex;
      align-items: flex-start;
      gap: 16px;
      margin-bottom: 16px;
    }

    .rpt-report-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--rpt-radius-md);
      font-size: 1.5rem;
      flex-shrink: 0;
    }

    .rpt-report-icon.primary {
      background: var(--rpt-primary-soft);
      color: var(--rpt-primary);
    }

    .rpt-report-icon.info {
      background: var(--rpt-info-soft);
      color: var(--rpt-info);
    }

    .rpt-report-icon.success {
      background: var(--rpt-success-soft);
      color: var(--rpt-success);
    }

    .rpt-report-title {
      font-size: 1.05rem;
      font-weight: 700;
      color: var(--rpt-text-primary);
      margin-bottom: 4px;
    }

    .rpt-report-subtitle {
      font-size: 0.8rem;
      color: var(--rpt-text-muted);
    }

    .rpt-report-desc {
      font-size: 0.875rem;
      color: var(--rpt-text-secondary);
      line-height: 1.6;
      margin-bottom: 16px;
      flex-grow: 1;
    }

    .rpt-feature-list {
      list-style: none;
      padding: 0;
      margin: 0 0 20px 0;
    }

    .rpt-feature-list li {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 0.85rem;
      color: var(--rpt-text-secondary);
      padding: 6px 0;
    }

    .rpt-feature-list li i {
      color: var(--rpt-success);
      font-size: 1rem;
    }

    .rpt-report-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 20px;
      font-size: 0.875rem;
      font-weight: 600;
      color: white;
      border: none;
      border-radius: var(--rpt-radius-sm);
      cursor: pointer;
      transition: var(--rpt-transition);
      text-decoration: none;
    }

    .rpt-report-btn.primary {
      background: var(--rpt-primary);
    }

    .rpt-report-btn.primary:hover {
      background: var(--rpt-primary-light);
      color: white;
    }

    .rpt-report-btn.info {
      background: var(--rpt-info);
    }

    .rpt-report-btn.info:hover {
      background: #1c7ed6;
      color: white;
    }

    .rpt-report-btn.success {
      background: var(--rpt-success);
    }

    .rpt-report-btn.success:hover {
      background: #0ca678;
      color: white;
    }

    /* Quick Export Card */
    .rpt-export-card {
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
      border-radius: var(--rpt-radius-lg);
      overflow: hidden;
    }

    .rpt-export-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--rpt-border);
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .rpt-export-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--rpt-text-primary);
      margin: 0;
    }

    .rpt-export-title i {
      color: var(--rpt-text-muted);
    }

    .rpt-export-body {
      padding: 24px;
    }

    .rpt-form-grid {
      display: grid;
      grid-template-columns: 2fr 1fr 1fr auto;
      gap: 16px;
      align-items: end;
    }

    @media (max-width: 991px) {
      .rpt-form-grid {
        grid-template-columns: 1fr 1fr;
      }
    }

    @media (max-width: 575px) {
      .rpt-form-grid {
        grid-template-columns: 1fr;
      }
    }

    .rpt-form-group {
      display: flex;
      flex-direction: column;
    }

    .rpt-form-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--rpt-text-secondary);
      margin-bottom: 8px;
    }

    .rpt-form-input,
    .rpt-form-select {
      padding: 12px 14px;
      font-size: 0.875rem;
      color: var(--rpt-text-primary);
      background: var(--rpt-surface);
      border: 1px solid var(--rpt-border);
      border-radius: var(--rpt-radius-sm);
      transition: var(--rpt-transition);
    }

    .rpt-form-input:focus,
    .rpt-form-select:focus {
      outline: none;
      border-color: var(--rpt-primary);
      box-shadow: var(--rpt-shadow-focus);
    }

    .rpt-export-btns {
      display: flex;
      gap: 10px;
    }

    .rpt-export-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 20px;
      font-size: 0.875rem;
      font-weight: 600;
      border: 1px solid;
      border-radius: var(--rpt-radius-sm);
      cursor: pointer;
      transition: var(--rpt-transition);
      background: transparent;
    }

    .rpt-export-btn.excel {
      color: var(--rpt-success);
      border-color: var(--rpt-success);
    }

    .rpt-export-btn.excel:hover {
      background: var(--rpt-success);
      color: white;
    }

    .rpt-export-btn.pdf {
      color: var(--rpt-danger);
      border-color: var(--rpt-danger);
    }

    .rpt-export-btn.pdf:hover {
      background: var(--rpt-danger);
      color: white;
    }

    /* Responsive */
    @media (max-width: 767px) {
      .rpt-page-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    /* Kit bridge: inside the SP kit the --rpt-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --rpt-border: var(--tk-border);
      --rpt-border-light: var(--tk-border);
      --rpt-danger: var(--tk-bad);
      --rpt-danger-soft: var(--tk-bad-soft);
      --rpt-primary: var(--tk-primary);
      --rpt-primary-glow: var(--tk-primary-soft);
      --rpt-primary-light: var(--tk-primary-strong);
      --rpt-primary-soft: var(--tk-primary-soft);
      --rpt-radius-md: var(--tk-radius);
      --rpt-success: var(--tk-ok);
      --rpt-success-soft: var(--tk-ok-soft);
      --rpt-surface: var(--tk-surface);
      --rpt-surface-secondary: var(--tk-surface-2);
      --rpt-surface-tertiary: var(--tk-surface-2);
      --rpt-text-muted: var(--tk-ink-3);
      --rpt-text-primary: var(--tk-ink);
      --rpt-text-secondary: var(--tk-ink-2);
      --rpt-warning: var(--tk-warn);
      --rpt-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --rpt-info: #93c5fd;
      --rpt-info-soft: rgba(59, 130, 246, .14);
      --rpt-orange: #fdba74;
      --rpt-orange-soft: rgba(249, 115, 22, .14);
      --rpt-purple: #c4b5fd;
      --rpt-purple-soft: rgba(139, 92, 246, .14);
      --rpt-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --rpt-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --rpt-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --rpt-shadow-sm: none;
    }
    .sp-page.rpt-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .rpt-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page rpt-hub">
  <div class="container-fluid">

  <x-sp.page-header eyebrow="Attendance" title="Attendance Reports" lede="Generate, view, and export attendance data">
    <x-slot:actions>
        <a href="{{ route('attendance.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-arrow-back"></i>
        Back to Dashboard
        </a>
    </x-slot:actions>
  </x-sp.page-header>
    <!-- Stats Bar -->
    <div class="rpt-stats-bar">
      <div class="rpt-stat-card">
        <div class="rpt-stat-icon primary">
          <i class="bx bx-user"></i>
        </div>
        <div>
          <div class="rpt-stat-value">{{ $stats['today_total'] }}</div>
          <div class="rpt-stat-label">Today's Total Students</div>
        </div>
      </div>

      <div class="rpt-stat-card">
        <div class="rpt-stat-icon success">
          <i class="bx bx-check-circle"></i>
        </div>
        <div>
          <div class="rpt-stat-value">{{ $stats['today_marked'] }}</div>
          <div class="rpt-stat-label">Marked Today</div>
        </div>
      </div>

      <div class="rpt-stat-card">
        <div class="rpt-stat-icon warning">
          <i class="bx bx-time"></i>
        </div>
        <div>
          <div class="rpt-stat-value">{{ $stats['today_pending'] }}</div>
          <div class="rpt-stat-label">Pending Attendance</div>
        </div>
      </div>
    </div>

    <!-- Report Cards -->
    <div class="rpt-cards-grid">
      <!-- Class Attendance Report -->
      <div class="rpt-report-card">
        <div class="rpt-report-header">
          <div class="rpt-report-icon primary">
            <i class="bx bx-chalkboard"></i>
          </div>
          <div>
            <h3 class="rpt-report-title">Class Attendance Register</h3>
            <p class="rpt-report-subtitle">Daily attendance by class</p>
          </div>
        </div>
        <p class="rpt-report-desc">
          View and export daily attendance records for a specific class. Includes student-wise attendance status and
          summary statistics.
        </p>
        <ul class="rpt-feature-list">
          <li><i class="bx bx-check"></i> Student attendance grid</li>
          <li><i class="bx bx-check"></i> Date range selection</li>
          <li><i class="bx bx-check"></i> PDF & Excel export</li>
        </ul>
        <a href="{{ route('attendance.reports.class') }}" class="rpt-report-btn primary">
          <i class="bx bx-file"></i> Generate Report
        </a>
      </div>

      <!-- Student Attendance Report -->
      <div class="rpt-report-card">
        <div class="rpt-report-header">
          <div class="rpt-report-icon info">
            <i class="bx bx-user"></i>
          </div>
          <div>
            <h3 class="rpt-report-title">Student Attendance Report</h3>
            <p class="rpt-report-subtitle">Individual student history</p>
          </div>
        </div>
        <p class="rpt-report-desc">
          View detailed attendance history for a specific student. Includes trends, patterns, and absence analysis.
        </p>
        <ul class="rpt-feature-list">
          <li><i class="bx bx-check"></i> Attendance timeline</li>
          <li><i class="bx bx-check"></i> Absence patterns</li>
          <li><i class="bx bx-check"></i> Monthly trends</li>
        </ul>
        <a href="{{ route('attendance.reports.student') }}" class="rpt-report-btn info">
          <i class="bx bx-file"></i> Generate Report
        </a>
      </div>

      <!-- Summary Report -->
      <div class="rpt-report-card">
        <div class="rpt-report-header">
          <div class="rpt-report-icon success">
            <i class="bx bx-bar-chart-alt-2"></i>
          </div>
          <div>
            <h3 class="rpt-report-title">School Summary Report</h3>
            <p class="rpt-report-subtitle">School-wide overview</p>
          </div>
        </div>
        <p class="rpt-report-desc">
          View school-wide attendance summary across all classes. Compare attendance rates and identify areas of
          concern.
        </p>
        <ul class="rpt-feature-list">
          <li><i class="bx bx-check"></i> Class comparison</li>
          <li><i class="bx bx-check"></i> School averages</li>
          <li><i class="bx bx-check"></i> Quick insights</li>
        </ul>
        <a href="{{ route('attendance.reports.summary') }}" class="rpt-report-btn success">
          <i class="bx bx-file"></i> Generate Report
        </a>
      </div>
    </div>

    <!-- Quick Export -->
    <div class="rpt-export-card">
      <div class="rpt-export-header">
        <i class="bx bx-export"></i>
        <h3 class="rpt-export-title">Quick Export</h3>
      </div>
      <div class="rpt-export-body">
        <form action="{{ route('attendance.reports.class.excel') }}" method="GET">
          <div class="rpt-form-grid">
            <div class="rpt-form-group">
              <label class="rpt-form-label">Select Class</label>
              <select name="class_id" class="rpt-form-select" required>
                <option value="">-- Select Class --</option>
                @foreach($classes as $class)
                  <option value="{{ $class->id }}">{{ $class->level_name }} - {{ $class->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="rpt-form-group">
              <label class="rpt-form-label">From Date</label>
              <input type="date" name="date_from" class="rpt-form-input"
                     value="{{ now()->startOfWeek()->toDateString() }}" required>
            </div>
            <div class="rpt-form-group">
              <label class="rpt-form-label">To Date</label>
              <input type="date" name="date_to" class="rpt-form-input"
                     value="{{ now()->toDateString() }}" required>
            </div>
            <div class="rpt-form-group">
              <label class="rpt-form-label">&nbsp;</label>
              <div class="rpt-export-btns">
                <button type="submit" class="rpt-export-btn excel">
                  <i class="bx bx-spreadsheet"></i> Excel
                </button>
                <button type="submit" formaction="{{ route('attendance.reports.class.pdf') }}"
                        class="rpt-export-btn pdf">
                  <i class="bx bx-file-blank"></i> PDF
                </button>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
