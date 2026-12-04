@extends('layouts/contentNavbarLayout')

@section('title', 'Attendance Calendar')

@section('vendor-style')
  <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css' rel='stylesheet' />
@endsection

@section('page-style')
  <style>
    /* ============================================
       ATTENDANCE CALENDAR - MODERN DESIGN SYSTEM
       Matching the student index design
       ============================================ */

    :root {
      /* Core Palette */
      --cal-primary: #3b5bdb;
      --cal-primary-light: #4c6ef5;
      --cal-primary-soft: rgba(59, 91, 219, 0.08);
      --cal-primary-glow: rgba(59, 91, 219, 0.15);

      /* Status Colors */
      --cal-success: #12b886;
      --cal-success-soft: rgba(18, 184, 134, 0.1);
      --cal-danger: #fa5252;
      --cal-danger-soft: rgba(250, 82, 82, 0.1);
      --cal-warning: #fab005;
      --cal-warning-soft: rgba(250, 176, 5, 0.1);
      --cal-info: #228be6;
      --cal-info-soft: rgba(34, 139, 230, 0.1);
      --cal-purple: #7950f2;
      --cal-purple-soft: rgba(121, 80, 242, 0.1);

      /* Surfaces */
      --cal-surface: #ffffff;
      --cal-surface-secondary: #f8f9fa;
      --cal-surface-tertiary: #f1f3f5;
      --cal-border: #e9ecef;
      --cal-border-light: #f1f3f5;

      /* Text */
      --cal-text-primary: #212529;
      --cal-text-secondary: #495057;
      --cal-text-muted: #868e96;

      /* Effects */
      --cal-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --cal-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --cal-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --cal-shadow-focus: 0 0 0 3px var(--cal-primary-glow);
      --cal-radius-sm: 8px;
      --cal-radius-md: 12px;
      --cal-radius-lg: 16px;
      --cal-transition: all 0.2s ease;
      --cal-transition-fast: all 0.15s ease;
    }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .cal-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .cal-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .cal-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--cal-primary-soft);
      border-radius: var(--cal-radius-md);
      color: var(--cal-primary);
      font-size: 1.6rem;
    }

    .cal-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--cal-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .cal-page-subtitle {
      font-size: 0.9rem;
      color: var(--cal-text-muted);
      margin: 4px 0 0 0;
    }

    .cal-header-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .cal-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--cal-radius-sm);
      cursor: pointer;
      transition: var(--cal-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .cal-btn-primary {
      color: white;
      background: var(--cal-primary);
    }

    .cal-btn-primary:hover {
      background: var(--cal-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--cal-shadow-md);
    }

    .cal-btn-secondary {
      color: var(--cal-text-secondary);
      background: var(--cal-surface);
      border: 1px solid var(--cal-border);
    }

    .cal-btn-secondary:hover {
      background: var(--cal-surface-secondary);
      color: var(--cal-text-primary);
      border-color: var(--cal-text-muted);
    }

    /* ============================================
       MAIN LAYOUT
       ============================================ */
    .cal-main-grid {
      display: grid;
      grid-template-columns: 1fr 320px;
      gap: 24px;
    }

    @media (max-width: 1199px) {
      .cal-main-grid {
        grid-template-columns: 1fr;
      }
    }

    /* ============================================
       CARD STYLES
       ============================================ */
    .cal-card {
      background: var(--cal-surface);
      border: 1px solid var(--cal-border);
      border-radius: var(--cal-radius-lg);
      overflow: hidden;
    }

    .cal-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--cal-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .cal-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--cal-text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }

    .cal-card-title i {
      color: var(--cal-text-muted);
    }

    .cal-card-subtitle {
      font-size: 0.8rem;
      color: var(--cal-text-muted);
      margin: 4px 0 0 0;
    }

    .cal-card-body {
      padding: 24px;
    }

    /* ============================================
       LEGEND
       ============================================ */
    .cal-legend {
      display: flex;
      gap: 16px;
      flex-wrap: wrap;
    }

    .cal-legend-item {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 0.8rem;
      color: var(--cal-text-secondary);
    }

    .cal-legend-dot {
      width: 12px;
      height: 12px;
      border-radius: 4px;
    }

    .cal-legend-dot.excellent {
      background: var(--cal-success);
    }

    .cal-legend-dot.good {
      background: var(--cal-info);
    }

    .cal-legend-dot.fair {
      background: var(--cal-warning);
    }

    .cal-legend-dot.poor {
      background: var(--cal-danger);
    }

    /* ============================================
       CLASS FILTER PILLS
       ============================================ */
    .cal-filter-pills {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }

    .cal-filter-pill {
      padding: 8px 16px;
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--cal-text-secondary);
      background: var(--cal-surface);
      border: 1px solid var(--cal-border);
      border-radius: 20px;
      cursor: pointer;
      transition: var(--cal-transition);
    }

    .cal-filter-pill:hover {
      border-color: var(--cal-primary);
      color: var(--cal-primary);
    }

    .cal-filter-pill.active {
      background: var(--cal-primary);
      border-color: var(--cal-primary);
      color: white;
    }

    /* ============================================
       FULLCALENDAR OVERRIDES
       ============================================ */
    .fc {
      font-family: inherit;
    }

    .fc .fc-toolbar-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--cal-text-primary);
    }

    .fc .fc-button {
      padding: 8px 14px;
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: var(--cal-radius-sm);
      background: var(--cal-primary);
      border-color: var(--cal-primary);
      transition: var(--cal-transition);
    }

    .fc .fc-button:hover {
      background: var(--cal-primary-light);
      border-color: var(--cal-primary-light);
    }

    .fc .fc-button:disabled {
      opacity: 0.5;
    }

    .fc .fc-button-primary:not(:disabled).fc-button-active,
    .fc .fc-button-primary:not(:disabled):active {
      background: var(--cal-primary-light);
      border-color: var(--cal-primary-light);
    }

    .fc .fc-daygrid-day {
      cursor: pointer;
      transition: var(--cal-transition-fast);
    }

    .fc .fc-daygrid-day:hover {
      background: var(--cal-primary-soft);
    }

    .fc .fc-daygrid-day-number {
      font-weight: 500;
      font-size: 0.85rem;
      color: var(--cal-text-primary);
      padding: 8px 10px;
    }

    .fc .fc-daygrid-day-frame {
      min-height: 90px;
    }

    .fc .fc-col-header-cell-cushion {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--cal-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      padding: 10px 0;
    }

    .fc .fc-scrollgrid {
      border-color: var(--cal-border);
    }

    .fc .fc-scrollgrid td,
    .fc .fc-scrollgrid th {
      border-color: var(--cal-border);
    }

    .fc .fc-day-today {
      background: var(--cal-primary-soft) !important;
    }

    .fc .fc-day-today .fc-daygrid-day-number {
      color: var(--cal-primary);
      font-weight: 700;
    }

    /* Attendance Badge */
    .cal-attendance-badge {
      display: block;
      margin: 2px 6px;
      padding: 4px 8px;
      border-radius: 4px;
      font-size: 0.7rem;
      font-weight: 600;
      text-align: center;
    }

    .cal-attendance-badge.excellent {
      background: var(--cal-success-soft);
      color: var(--cal-success);
    }

    .cal-attendance-badge.good {
      background: var(--cal-info-soft);
      color: var(--cal-info);
    }

    .cal-attendance-badge.fair {
      background: var(--cal-warning-soft);
      color: var(--cal-warning);
    }

    .cal-attendance-badge.poor {
      background: var(--cal-danger-soft);
      color: var(--cal-danger);
    }

    .cal-attendance-badge.none {
      background: var(--cal-surface-tertiary);
      color: var(--cal-text-muted);
    }

    /* ============================================
       SIDEBAR CARDS
       ============================================ */
    .cal-sidebar-card {
      background: var(--cal-surface);
      border: 1px solid var(--cal-border);
      border-radius: var(--cal-radius-md);
      margin-bottom: 16px;
    }

    .cal-sidebar-card:last-child {
      margin-bottom: 0;
    }

    .cal-sidebar-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--cal-border);
    }

    .cal-sidebar-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--cal-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .cal-sidebar-title i {
      color: var(--cal-text-muted);
    }

    .cal-sidebar-body {
      padding: 20px;
    }

    /* Stats Row */
    .cal-stat-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px solid var(--cal-border-light);
    }

    .cal-stat-row:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }

    .cal-stat-row:first-child {
      padding-top: 0;
    }

    .cal-stat-label {
      font-size: 0.85rem;
      color: var(--cal-text-secondary);
    }

    .cal-stat-value {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--cal-text-primary);
    }

    .cal-stat-value.success {
      color: var(--cal-success);
    }

    .cal-stat-value.danger {
      color: var(--cal-danger);
    }

    .cal-stat-value.warning {
      color: var(--cal-warning);
    }

    /* Progress Bar */
    .cal-progress {
      height: 6px;
      background: var(--cal-surface-tertiary);
      border-radius: 3px;
      margin-top: 8px;
      overflow: hidden;
    }

    .cal-progress-fill {
      height: 100%;
      border-radius: 3px;
      transition: width 0.5s ease;
    }

    .cal-progress-fill.success {
      background: var(--cal-success);
    }

    /* Action Links */
    .cal-action-link {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px 16px;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--cal-text-secondary);
      text-decoration: none;
      border: 1px solid var(--cal-border);
      border-radius: var(--cal-radius-sm);
      margin-bottom: 10px;
      transition: var(--cal-transition);
    }

    .cal-action-link:last-child {
      margin-bottom: 0;
    }

    .cal-action-link:hover {
      color: var(--cal-primary);
      border-color: var(--cal-primary);
      background: var(--cal-primary-soft);
    }

    .cal-action-link i {
      font-size: 1.1rem;
    }

    /* Alert Item */
    .cal-alert-item {
      display: flex;
      gap: 12px;
      padding: 12px 0;
      border-bottom: 1px solid var(--cal-border-light);
    }

    .cal-alert-item:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }

    .cal-alert-item:first-child {
      padding-top: 0;
    }

    .cal-alert-icon {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--cal-radius-sm);
      font-size: 1rem;
      flex-shrink: 0;
    }

    .cal-alert-icon.warning {
      background: var(--cal-warning-soft);
      color: var(--cal-warning);
    }

    .cal-alert-icon.danger {
      background: var(--cal-danger-soft);
      color: var(--cal-danger);
    }

    .cal-alert-icon.info {
      background: var(--cal-info-soft);
      color: var(--cal-info);
    }

    .cal-alert-content {
      flex: 1;
      min-width: 0;
    }

    .cal-alert-title {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--cal-text-primary);
      margin-bottom: 2px;
    }

    .cal-alert-desc {
      font-size: 0.75rem;
      color: var(--cal-text-muted);
    }

    .cal-empty-state {
      text-align: center;
      padding: 20px;
      color: var(--cal-text-muted);
    }

    .cal-empty-state i {
      font-size: 2rem;
      margin-bottom: 8px;
      opacity: 0.5;
    }

    /* ============================================
       MODAL STYLES
       ============================================ */
    .cal-modal-stats {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 12px;
      margin-bottom: 24px;
    }

    @media (max-width: 575px) {
      .cal-modal-stats {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .cal-modal-stat {
      text-align: center;
      padding: 16px;
      background: var(--cal-surface-secondary);
      border-radius: var(--cal-radius-sm);
    }

    .cal-modal-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      line-height: 1;
      margin-bottom: 4px;
    }

    .cal-modal-stat-value.primary {
      color: var(--cal-primary);
    }

    .cal-modal-stat-value.success {
      color: var(--cal-success);
    }

    .cal-modal-stat-value.danger {
      color: var(--cal-danger);
    }

    .cal-modal-stat-value.info {
      color: var(--cal-info);
    }

    .cal-modal-stat-label {
      font-size: 0.75rem;
      font-weight: 500;
      color: var(--cal-text-muted);
    }

    .cal-modal-table {
      width: 100%;
      border-collapse: collapse;
    }

    .cal-modal-table thead th {
      padding: 12px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--cal-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      text-align: left;
      border-bottom: 1px solid var(--cal-border);
      background: var(--cal-surface-secondary);
    }

    .cal-modal-table tbody td {
      padding: 12px;
      font-size: 0.85rem;
      color: var(--cal-text-primary);
      border-bottom: 1px solid var(--cal-border-light);
    }

    .cal-modal-table tbody tr:last-child td {
      border-bottom: none;
    }

    .cal-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .cal-badge.success {
      background: var(--cal-success-soft);
      color: var(--cal-success);
    }

    .cal-badge.warning {
      background: var(--cal-warning-soft);
      color: var(--cal-warning);
    }

    .cal-badge.danger {
      background: var(--cal-danger-soft);
      color: var(--cal-danger);
    }

    /* ============================================
       RESPONSIVE
       ============================================ */
    @media (max-width: 767px) {
      .cal-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .cal-header-actions {
        width: 100%;
      }

      .cal-card-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    /* Kit bridge: inside the SP kit the --cal-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --cal-border: var(--tk-border);
      --cal-border-light: var(--tk-border);
      --cal-danger: var(--tk-bad);
      --cal-danger-soft: var(--tk-bad-soft);
      --cal-primary: var(--tk-primary);
      --cal-primary-glow: var(--tk-primary-soft);
      --cal-primary-light: var(--tk-primary-strong);
      --cal-primary-soft: var(--tk-primary-soft);
      --cal-radius-md: var(--tk-radius);
      --cal-success: var(--tk-ok);
      --cal-success-soft: var(--tk-ok-soft);
      --cal-surface: var(--tk-surface);
      --cal-surface-secondary: var(--tk-surface-2);
      --cal-surface-tertiary: var(--tk-surface-2);
      --cal-text-muted: var(--tk-ink-3);
      --cal-text-primary: var(--tk-ink);
      --cal-text-secondary: var(--tk-ink-2);
      --cal-warning: var(--tk-warn);
      --cal-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --cal-info: #93c5fd;
      --cal-info-soft: rgba(59, 130, 246, .14);
      --cal-purple: #c4b5fd;
      --cal-purple-soft: rgba(139, 92, 246, .14);
      --cal-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --cal-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --cal-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --cal-shadow-sm: none;
    }
    .sp-page.cal-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .cal-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page cal-hub">
  <div class="container-fluid">

  <x-sp.page-header eyebrow="Attendance" title="Attendance Calendar" lede="Click on any day to view detailed attendance">
    <x-slot:actions>
        <a href="{{ route('attendance.reports.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-download"></i>
        Export
        </a>
        <a href="{{ route('attendance.mark') }}" class="sp-button sp-go">
        <i class="bx bx-edit"></i>
        Mark Attendance
        </a>
    </x-slot:actions>
  </x-sp.page-header>
    <!-- Main Grid -->
    <div class="cal-main-grid">
      <!-- Calendar Section -->
      <div class="cal-card">
        <div class="cal-card-header">
          <div>
            <h3 class="cal-card-title">
              <i class="bx bx-calendar-alt"></i>
              Monthly View
            </h3>
            <p class="cal-card-subtitle">School attendance by day</p>
          </div>
          <div class="cal-legend">
            <div class="cal-legend-item">
              <div class="cal-legend-dot excellent"></div>
              <span>95%+ Excellent</span>
            </div>
            <div class="cal-legend-item">
              <div class="cal-legend-dot good"></div>
              <span>85-94% Good</span>
            </div>
            <div class="cal-legend-item">
              <div class="cal-legend-dot fair"></div>
              <span>75-84% Fair</span>
            </div>
            <div class="cal-legend-item">
              <div class="cal-legend-dot poor"></div>
              <span>&lt;75% Poor</span>
            </div>
          </div>
        </div>
        <div class="cal-card-body">
          <!-- Class Filter Pills -->
          <div class="cal-filter-pills">
            <button class="cal-filter-pill active" data-class="all">All Classes</button>
            @foreach($classes as $class)
              <button class="cal-filter-pill" data-class="{{ $class->id }}">
                {{ $class->level_name }} {{ $class->name }}
              </button>
            @endforeach
          </div>

          <!-- FullCalendar -->
          <div id="attendanceCalendar"></div>
        </div>
      </div>

      <!-- Sidebar -->
      <div class="cal-sidebar">
        <!-- Month Summary -->
        <div class="cal-sidebar-card">
          <div class="cal-sidebar-header">
            <h4 class="cal-sidebar-title">
              <i class="bx bx-bar-chart-alt-2"></i>
              Month Summary
            </h4>
          </div>
          <div class="cal-sidebar-body">
            <div class="cal-stat-row">
              <span class="cal-stat-label">Average Attendance</span>
              <span class="cal-stat-value success" id="monthAvgRate">--%</span>
            </div>
            <div class="cal-progress">
              <div class="cal-progress-fill success" id="monthAvgProgress" style="width: 0%"></div>
            </div>

            <div class="cal-stat-row" style="margin-top: 16px;">
              <span class="cal-stat-label">School Days</span>
              <span class="cal-stat-value" id="monthSchoolDays">--</span>
            </div>

            <div class="cal-stat-row">
              <span class="cal-stat-label">Perfect Days (95%+)</span>
              <span class="cal-stat-value success" id="monthPerfectDays">--</span>
            </div>

            <div class="cal-stat-row">
              <span class="cal-stat-label">Low Days (&lt;80%)</span>
              <span class="cal-stat-value danger" id="monthLowDays">--</span>
            </div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="cal-sidebar-card">
          <div class="cal-sidebar-header">
            <h4 class="cal-sidebar-title">
              <i class="bx bx-zap"></i>
              Quick Actions
            </h4>
          </div>
          <div class="cal-sidebar-body">
            <a href="{{ route('attendance.mark') }}" class="cal-action-link">
              <i class="bx bx-edit"></i>
              Mark Attendance
            </a>
            <a href="{{ route('attendance.reports.index') }}" class="cal-action-link">
              <i class="bx bx-file"></i>
              Generate Report
            </a>
            <a href="{{ route('attendance.daily-check-in') }}" class="cal-action-link">
              <i class="bx bx-check-circle"></i>
              Daily Check-in
            </a>
          </div>
        </div>

        <!-- Attendance Alerts -->
        <div class="cal-sidebar-card">
          <div class="cal-sidebar-header">
            <h4 class="cal-sidebar-title">
              <i class="bx bx-bell"></i>
              Attendance Alerts
            </h4>
          </div>
          <div class="cal-sidebar-body">
            <div id="attendanceAlerts">
              <div class="cal-empty-state">
                <i class="bx bx-loader-alt bx-spin"></i>
                <div>Loading alerts...</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Day Detail Modal -->
  <div class="modal fade sp-dialog" id="dayDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-calendar me-2"></i>
            <span id="modalDateTitle">Attendance Details</span>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <!-- Day Stats -->
          <div class="cal-modal-stats">
            <div class="cal-modal-stat">
              <div class="cal-modal-stat-value primary" id="modalTotal">--</div>
              <div class="cal-modal-stat-label">Total Students</div>
            </div>
            <div class="cal-modal-stat">
              <div class="cal-modal-stat-value success" id="modalPresent">--</div>
              <div class="cal-modal-stat-label">Present</div>
            </div>
            <div class="cal-modal-stat">
              <div class="cal-modal-stat-value danger" id="modalAbsent">--</div>
              <div class="cal-modal-stat-label">Absent</div>
            </div>
            <div class="cal-modal-stat">
              <div class="cal-modal-stat-value info" id="modalRate">--</div>
              <div class="cal-modal-stat-label">Attendance Rate</div>
            </div>
          </div>

          <!-- Class Breakdown -->
          <h6 style="font-weight: 600; margin-bottom: 16px;">Class Breakdown</h6>
          <div class="table-responsive">
            <table class="cal-modal-table" id="modalClassTable">
              <thead>
              <tr>
                <th>Class</th>
                <th style="text-align: center;">Total</th>
                <th style="text-align: center;">Present</th>
                <th style="text-align: center;">Absent</th>
                <th style="text-align: center;">Rate</th>
              </tr>
              </thead>
              <tbody>
              <!-- Populated by JavaScript -->
              </tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer">
          <a href="#" class="sp-button sp-go" id="modalMarkLink">
            <i class="bx bx-edit"></i> Mark Attendance
          </a>
          <a href="#" class="sp-button sp-quiet" id="modalReportLink">
            <i class="bx bx-file"></i> View Report
          </a>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
  <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const calendarEl = document.getElementById('attendanceCalendar');
      let selectedClass = 'all';

      // Initialize FullCalendar
      const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
          left: 'prev,next today',
          center: 'title',
          right: 'dayGridMonth,dayGridWeek'
        },
        height: 'auto',
        firstDay: 1,
        weekends: false,
        events: function(info, successCallback, failureCallback) {
          loadAttendanceData(info.start, info.end, selectedClass, successCallback);
        },
        eventContent: function(arg) {
          return {
            html: `<div class="cal-attendance-badge ${arg.event.extendedProps.rateClass}">${arg.event.title}</div>`
          };
        },
        dateClick: function(info) {
          showDayDetails(info.dateStr);
        },
        datesSet: function(info) {
          updateMonthSummary(info.start, info.end);
        }
      });

      calendar.render();

      // Class filter pills
      document.querySelectorAll('.cal-filter-pill').forEach(pill => {
        pill.addEventListener('click', function() {
          document.querySelectorAll('.cal-filter-pill').forEach(p => p.classList.remove('active'));
          this.classList.add('active');
          selectedClass = this.dataset.class;
          calendar.refetchEvents();
        });
      });

      // Load attendance data from server
      function loadAttendanceData(start, end, classId, callback) {
        const startDate = start.toISOString().split('T')[0];
        const endDate = end.toISOString().split('T')[0];

        fetch(`{{ route('attendance.calendar.data') }}?start=${startDate}&end=${endDate}&class_id=${classId}`)
          .then(response => response.json())
          .then(data => {
            const events = data.map(day => ({
              title: day.rate + '%',
              start: day.date,
              allDay: true,
              extendedProps: {
                rateClass: getRateClass(day.rate),
                stats: day
              }
            }));
            callback(events);
          })
          .catch(error => {
            console.error('Error loading calendar data:', error);
            callback([]);
          });
      }

      function getRateClass(rate) {
        if (rate >= 95) return 'excellent';
        if (rate >= 85) return 'good';
        if (rate >= 75) return 'fair';
        if (rate > 0) return 'poor';
        return 'none';
      }

      // Show day details in modal
      function showDayDetails(dateStr) {
        const modal = new bootstrap.Modal(document.getElementById('dayDetailModal'));

        const date = new Date(dateStr);
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('modalDateTitle').textContent = date.toLocaleDateString('en-US', options);

        fetch(`{{ route('attendance.calendar.day') }}?date=${dateStr}&class_id=${selectedClass}`)
          .then(response => response.json())
          .then(data => {
            document.getElementById('modalTotal').textContent = data.total;
            document.getElementById('modalPresent').textContent = data.present;
            document.getElementById('modalAbsent').textContent = data.absent;
            document.getElementById('modalRate').textContent = data.rate + '%';

            const tbody = document.querySelector('#modalClassTable tbody');
            tbody.innerHTML = data.classes.map(c => `
              <tr>
                <td><strong>${c.name}</strong></td>
                <td style="text-align: center;">${c.total}</td>
                <td style="text-align: center; color: var(--cal-success); font-weight: 600;">${c.present}</td>
                <td style="text-align: center; color: var(--cal-danger); font-weight: 600;">${c.absent}</td>
                <td style="text-align: center;">
                  <span class="cal-badge ${c.rate >= 90 ? 'success' : (c.rate >= 80 ? 'warning' : 'danger')}">${c.rate}%</span>
                </td>
              </tr>
            `).join('');

            document.getElementById('modalMarkLink').href = `{{ route('attendance.mark') }}?date=${dateStr}`;
            document.getElementById('modalReportLink').href = `{{ route('attendance.reports.class') }}?date_from=${dateStr}&date_to=${dateStr}`;
          })
          .catch(error => {
            console.error('Error loading day details:', error);
          });

        modal.show();
      }

      // Update month summary sidebar
      function updateMonthSummary(start, end) {
        const startDate = start.toISOString().split('T')[0];
        const endDate = end.toISOString().split('T')[0];

        fetch(`{{ route('attendance.calendar.summary') }}?start=${startDate}&end=${endDate}&class_id=${selectedClass}`)
          .then(response => response.json())
          .then(data => {
            document.getElementById('monthAvgRate').textContent = data.avg_rate + '%';
            document.getElementById('monthAvgProgress').style.width = data.avg_rate + '%';
            document.getElementById('monthSchoolDays').textContent = data.school_days;
            document.getElementById('monthPerfectDays').textContent = data.perfect_days;
            document.getElementById('monthLowDays').textContent = data.low_days;
          })
          .catch(error => {
            console.error('Error loading month summary:', error);
          });
      }

      // Load attendance alerts
      function loadAlerts() {
        fetch('{{ route('attendance.calendar.alerts') }}')
          .then(response => response.json())
          .then(data => {
            const container = document.getElementById('attendanceAlerts');
            if (data.alerts.length === 0) {
              container.innerHTML = `
                <div class="cal-empty-state">
                  <i class="bx bx-check-circle"></i>
                  <div>No alerts</div>
                </div>
              `;
              return;
            }

            container.innerHTML = data.alerts.map(alert => `
              <div class="cal-alert-item">
                <div class="cal-alert-icon ${alert.type}">
                  <i class="bx ${alert.icon}"></i>
                </div>
                <div class="cal-alert-content">
                  <div class="cal-alert-title">${alert.title}</div>
                  <div class="cal-alert-desc">${alert.message}</div>
                </div>
              </div>
            `).join('');
          })
          .catch(error => {
            document.getElementById('attendanceAlerts').innerHTML = `
              <div class="cal-empty-state">
                <i class="bx bx-error-circle"></i>
                <div>Failed to load alerts</div>
              </div>
            `;
          });
      }

      loadAlerts();
    });
  </script>
@endsection
