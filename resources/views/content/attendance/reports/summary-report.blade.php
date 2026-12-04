@php use Carbon\Carbon; @endphp
@extends('layouts/contentNavbarLayout')

@section('title', 'School Attendance Summary')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       SUMMARY REPORT - MODERN DESIGN SYSTEM
       ============================================ */

    :root {
      --sum-primary: #3b5bdb;
      --sum-primary-soft: rgba(59, 91, 219, 0.08);
      --sum-success: #12b886;
      --sum-success-soft: rgba(18, 184, 134, 0.1);
      --sum-danger: #fa5252;
      --sum-danger-soft: rgba(250, 82, 82, 0.1);
      --sum-warning: #fab005;
      --sum-warning-soft: rgba(250, 176, 5, 0.1);
      --sum-info: #228be6;
      --sum-info-soft: rgba(34, 139, 230, 0.1);
      --sum-purple: #7950f2;
      --sum-purple-soft: rgba(121, 80, 242, 0.1);
      --sum-surface: #ffffff;
      --sum-surface-secondary: #f8f9fa;
      --sum-border: #e9ecef;
      --sum-border-light: #f1f3f5;
      --sum-text-primary: #212529;
      --sum-text-secondary: #495057;
      --sum-text-muted: #868e96;
      --sum-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --sum-radius-sm: 8px;
      --sum-radius-md: 12px;
      --sum-radius-lg: 16px;
      --sum-transition: all 0.2s ease;
    }

    /* Page Header */
    .sum-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .sum-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .sum-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sum-success-soft);
      border-radius: var(--sum-radius-md);
      color: var(--sum-success);
      font-size: 1.6rem;
    }

    .sum-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--sum-text-primary);
      margin: 0;
    }

    .sum-page-subtitle {
      font-size: 0.9rem;
      color: var(--sum-text-muted);
      margin: 4px 0 0 0;
    }

    .sum-header-actions {
      display: flex;
      gap: 10px;
    }

    .sum-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--sum-radius-sm);
      cursor: pointer;
      transition: var(--sum-transition);
      text-decoration: none;
    }

    .sum-btn-secondary {
      color: var(--sum-text-secondary);
      background: var(--sum-surface);
      border: 1px solid var(--sum-border);
    }

    .sum-btn-secondary:hover {
      background: var(--sum-surface-secondary);
      color: var(--sum-text-primary);
    }

    .sum-btn-primary {
      color: white;
      background: var(--sum-primary);
    }

    .sum-btn-primary:hover {
      background: #4c6ef5;
      color: white;
    }

    /* Card */
    .sum-card {
      background: var(--sum-surface);
      border: 1px solid var(--sum-border);
      border-radius: var(--sum-radius-lg);
      margin-bottom: 20px;
    }

    .sum-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--sum-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .sum-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--sum-text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }

    .sum-card-title i {
      color: var(--sum-text-muted);
    }

    .sum-card-subtitle {
      font-size: 0.8rem;
      color: var(--sum-text-muted);
    }

    .sum-card-body {
      padding: 24px;
    }

    /* Filter Form */
    .sum-filter-form {
      display: grid;
      grid-template-columns: 1fr 1fr auto;
      gap: 16px;
      align-items: end;
    }

    @media (max-width: 767px) {
      .sum-filter-form {
        grid-template-columns: 1fr;
      }
    }

    .sum-form-group {
      display: flex;
      flex-direction: column;
    }

    .sum-form-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--sum-text-secondary);
      margin-bottom: 8px;
    }

    .sum-form-input {
      padding: 12px 14px;
      font-size: 0.875rem;
      color: var(--sum-text-primary);
      background: var(--sum-surface);
      border: 1px solid var(--sum-border);
      border-radius: var(--sum-radius-sm);
      transition: var(--sum-transition);
    }

    .sum-form-input:focus {
      outline: none;
      border-color: var(--sum-primary);
      box-shadow: 0 0 0 3px rgba(59, 91, 219, 0.15);
    }

    /* Stats Bar */
    .sum-stats-bar {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-bottom: 24px;
    }

    @media (max-width: 767px) {
      .sum-stats-bar {
        grid-template-columns: 1fr;
      }
    }

    .sum-stat-card {
      background: var(--sum-surface);
      border: 1px solid var(--sum-border);
      border-radius: var(--sum-radius-md);
      padding: 24px;
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .sum-stat-icon {
      width: 56px;
      height: 56px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--sum-radius-md);
      font-size: 1.5rem;
    }

    .sum-stat-icon.primary {
      background: var(--sum-primary-soft);
      color: var(--sum-primary);
    }

    .sum-stat-icon.info {
      background: var(--sum-info-soft);
      color: var(--sum-info);
    }

    .sum-stat-icon.success {
      background: var(--sum-success-soft);
      color: var(--sum-success);
    }

    .sum-stat-icon.warning {
      background: var(--sum-warning-soft);
      color: var(--sum-warning);
    }

    .sum-stat-icon.danger {
      background: var(--sum-danger-soft);
      color: var(--sum-danger);
    }

    .sum-stat-value {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--sum-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .sum-stat-label {
      font-size: 0.8rem;
      color: var(--sum-text-muted);
    }

    /* Chart Grid */
    .sum-chart-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 20px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .sum-chart-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Performance Overview */
    .sum-perf-item {
      margin-bottom: 20px;
    }

    .sum-perf-item:last-child {
      margin-bottom: 0;
    }

    .sum-perf-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 8px;
    }

    .sum-perf-label {
      font-size: 0.875rem;
      color: var(--sum-text-secondary);
    }

    .sum-perf-badge {
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .sum-perf-badge.success {
      background: var(--sum-success-soft);
      color: var(--sum-success);
    }

    .sum-perf-badge.info {
      background: var(--sum-info-soft);
      color: var(--sum-info);
    }

    .sum-perf-badge.warning {
      background: var(--sum-warning-soft);
      color: var(--sum-warning);
    }

    .sum-perf-badge.danger {
      background: var(--sum-danger-soft);
      color: var(--sum-danger);
    }

    .sum-perf-bar {
      height: 8px;
      background: var(--sum-border-light);
      border-radius: 4px;
      overflow: hidden;
    }

    .sum-perf-fill {
      height: 100%;
      border-radius: 4px;
      transition: width 0.5s ease;
    }

    .sum-perf-fill.success {
      background: var(--sum-success);
    }

    .sum-perf-fill.info {
      background: var(--sum-info);
    }

    .sum-perf-fill.warning {
      background: var(--sum-warning);
    }

    .sum-perf-fill.danger {
      background: var(--sum-danger);
    }

    /* Table */
    .sum-table {
      width: 100%;
      border-collapse: collapse;
    }

    .sum-table thead th {
      padding: 14px 16px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--sum-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      text-align: left;
      border-bottom: 1px solid var(--sum-border);
      background: var(--sum-surface-secondary);
    }

    .sum-table thead th.center {
      text-align: center;
    }

    .sum-table tbody td {
      padding: 16px;
      font-size: 0.85rem;
      color: var(--sum-text-primary);
      border-bottom: 1px solid var(--sum-border-light);
    }

    .sum-table tbody td.center {
      text-align: center;
    }

    .sum-table tbody tr:hover {
      background: var(--sum-surface-secondary);
    }

    /* Class Info */
    .sum-class-info {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .sum-class-avatar {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--sum-radius-sm);
      font-size: 0.75rem;
      font-weight: 700;
      background: var(--sum-primary-soft);
      color: var(--sum-primary);
    }

    .sum-class-name {
      font-weight: 600;
      color: var(--sum-text-primary);
    }

    .sum-class-sub {
      font-size: 0.8rem;
      color: var(--sum-text-muted);
    }

    /* Progress Cell */
    .sum-progress-cell {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
    }

    .sum-progress-bar {
      width: 60px;
      height: 6px;
      background: var(--sum-border-light);
      border-radius: 3px;
      overflow: hidden;
    }

    .sum-progress-fill {
      height: 100%;
      border-radius: 3px;
    }

    .sum-progress-fill.success {
      background: var(--sum-success);
    }

    .sum-progress-fill.warning {
      background: var(--sum-warning);
    }

    .sum-progress-fill.danger {
      background: var(--sum-danger);
    }

    .sum-progress-value {
      font-weight: 700;
      font-size: 0.9rem;
    }

    /* Badge */
    .sum-badge {
      display: inline-flex;
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .sum-badge.success {
      background: var(--sum-success-soft);
      color: var(--sum-success);
    }

    .sum-badge.warning {
      background: var(--sum-warning-soft);
      color: var(--sum-warning);
    }

    .sum-badge.info {
      background: var(--sum-info-soft);
      color: var(--sum-info);
    }

    .sum-badge.danger {
      background: var(--sum-danger-soft);
      color: var(--sum-danger);
    }

    /* Action Button */
    .sum-action-btn {
      width: 34px;
      height: 34px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: var(--sum-surface);
      border: 1px solid var(--sum-border);
      border-radius: var(--sum-radius-sm);
      color: var(--sum-primary);
      cursor: pointer;
      transition: var(--sum-transition);
      text-decoration: none;
    }

    .sum-action-btn:hover {
      background: var(--sum-primary);
      border-color: var(--sum-primary);
      color: white;
    }

    /* Responsive */
    @media (max-width: 767px) {
      .sum-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .sum-card-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    /* Kit bridge: inside the SP kit the --sum-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --sum-border: var(--tk-border);
      --sum-border-light: var(--tk-border);
      --sum-danger: var(--tk-bad);
      --sum-danger-soft: var(--tk-bad-soft);
      --sum-primary: var(--tk-primary);
      --sum-primary-soft: var(--tk-primary-soft);
      --sum-radius-md: var(--tk-radius);
      --sum-success: var(--tk-ok);
      --sum-success-soft: var(--tk-ok-soft);
      --sum-surface: var(--tk-surface);
      --sum-surface-secondary: var(--tk-surface-2);
      --sum-text-muted: var(--tk-ink-3);
      --sum-text-primary: var(--tk-ink);
      --sum-text-secondary: var(--tk-ink-2);
      --sum-warning: var(--tk-warn);
      --sum-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --sum-info: #93c5fd;
      --sum-info-soft: rgba(59, 130, 246, .14);
      --sum-purple: #c4b5fd;
      --sum-purple-soft: rgba(139, 92, 246, .14);
      --sum-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
    }
    .sp-page.sum-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .sum-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page sum-hub">
  <div class="container-fluid">

  <x-sp.page-header eyebrow="Reports" title="School Attendance Summary" lede="Overview of attendance across all classes">
    <x-slot:actions>
        <a href="{{ route('attendance.reports.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-arrow-back"></i>
        Back to Reports
        </a>
    </x-slot:actions>
  </x-sp.page-header>
    <!-- Date Filter -->
    <div class="sum-card">
      <div class="sum-card-body">
        <form method="GET" action="{{ route('attendance.reports.summary') }}">
          <div class="sum-filter-form">
            <div class="sum-form-group">
              <label class="sum-form-label">From Date</label>
              <input type="date" name="date_from" class="sum-form-input" value="{{ $dateFrom }}">
            </div>
            <div class="sum-form-group">
              <label class="sum-form-label">To Date</label>
              <input type="date" name="date_to" class="sum-form-input" value="{{ $dateTo }}">
            </div>
            <div class="sum-form-group">
              <label class="sum-form-label">&nbsp;</label>
              <button type="submit" class="sp-button sp-go" style="width: 100%;">
                <i class="bx bx-refresh"></i> Update Report
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Stats Bar -->
    @php
      $rateClass = $schoolSummary['avg_attendance_rate'] >= 90 ? 'success' : ($schoolSummary['avg_attendance_rate'] >= 80 ? 'warning' : 'danger');
    @endphp
    <div class="sum-stats-bar">
      <div class="sum-stat-card">
        <div class="sum-stat-icon primary">
          <i class="bx bx-group"></i>
        </div>
        <div>
          <div class="sum-stat-value">{{ number_format($schoolSummary['total_students']) }}</div>
          <div class="sum-stat-label">Total Students</div>
        </div>
      </div>
      <div class="sum-stat-card">
        <div class="sum-stat-icon info">
          <i class="bx bx-chalkboard"></i>
        </div>
        <div>
          <div class="sum-stat-value">{{ $schoolSummary['total_classes'] }}</div>
          <div class="sum-stat-label">Total Classes</div>
        </div>
      </div>
      <div class="sum-stat-card">
        <div class="sum-stat-icon {{ $rateClass }}">
          <i class="bx bx-trending-up"></i>
        </div>
        <div>
          <div class="sum-stat-value">{{ $schoolSummary['avg_attendance_rate'] }}%</div>
          <div class="sum-stat-label">School Average Attendance</div>
        </div>
      </div>
    </div>

    <!-- Chart Grid -->
    <div class="sum-chart-grid">
      <!-- Class Comparison Chart -->
      <div class="sum-card">
        <div class="sum-card-header">
          <h3 class="sum-card-title">
            <i class="bx bx-bar-chart"></i>
            Class Attendance Comparison
          </h3>
        </div>
        <div class="sum-card-body">
          <div id="classComparisonChart"></div>
        </div>
      </div>

      <!-- Performance Overview -->
      <div class="sum-card">
        <div class="sum-card-header">
          <h3 class="sum-card-title">
            <i class="bx bx-pie-chart-alt-2"></i>
            Performance Overview
          </h3>
        </div>
        <div class="sum-card-body">
          @php
            $excellent = collect($reportData)->where('attendance_rate', '>=', 95)->count();
            $good = collect($reportData)->whereBetween('attendance_rate', [85, 94.99])->count();
            $fair = collect($reportData)->whereBetween('attendance_rate', [75, 84.99])->count();
            $poor = collect($reportData)->where('attendance_rate', '<', 75)->count();
            $total = count($reportData);
          @endphp

          <div class="sum-perf-item">
            <div class="sum-perf-header">
              <span class="sum-perf-label">Excellent (95%+)</span>
              <span class="sum-perf-badge success">{{ $excellent }} classes</span>
            </div>
            <div class="sum-perf-bar">
              <div class="sum-perf-fill success"
                   style="width: {{ $total > 0 ? ($excellent / $total) * 100 : 0 }}%"></div>
            </div>
          </div>

          <div class="sum-perf-item">
            <div class="sum-perf-header">
              <span class="sum-perf-label">Good (85-94%)</span>
              <span class="sum-perf-badge info">{{ $good }} classes</span>
            </div>
            <div class="sum-perf-bar">
              <div class="sum-perf-fill info" style="width: {{ $total > 0 ? ($good / $total) * 100 : 0 }}%"></div>
            </div>
          </div>

          <div class="sum-perf-item">
            <div class="sum-perf-header">
              <span class="sum-perf-label">Fair (75-84%)</span>
              <span class="sum-perf-badge warning">{{ $fair }} classes</span>
            </div>
            <div class="sum-perf-bar">
              <div class="sum-perf-fill warning" style="width: {{ $total > 0 ? ($fair / $total) * 100 : 0 }}%"></div>
            </div>
          </div>

          <div class="sum-perf-item">
            <div class="sum-perf-header">
              <span class="sum-perf-label">Needs Attention (&lt;75%)</span>
              <span class="sum-perf-badge danger">{{ $poor }} classes</span>
            </div>
            <div class="sum-perf-bar">
              <div class="sum-perf-fill danger" style="width: {{ $total > 0 ? ($poor / $total) * 100 : 0 }}%"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Class Details Table -->
    <div class="sum-card">
      <div class="sum-card-header">
        <h3 class="sum-card-title">
          <i class="bx bx-list-ul"></i>
          Class-wise Attendance Details
        </h3>
        <span class="sum-card-subtitle">{{ Carbon::parse($dateFrom)->format('M d') }}
          - {{ Carbon::parse($dateTo)->format('M d, Y') }}</span>
      </div>
      <div style="overflow-x: auto;">
        <table class="sum-table">
          <thead>
          <tr>
            <th>Class</th>
            <th class="center">Students</th>
            <th class="center">School Days</th>
            <th class="center">Present</th>
            <th class="center">Absent</th>
            <th class="center">Attendance Rate</th>
            <th class="center">Status</th>
            <th class="center">Actions</th>
          </tr>
          </thead>
          <tbody>
          @forelse($reportData as $data)
            @php
              $statusClass = $data['attendance_rate'] >= 90 ? 'success' : ($data['attendance_rate'] >= 80 ? 'warning' : ($data['attendance_rate'] >= 70 ? 'info' : 'danger'));
              $statusText = $data['attendance_rate'] >= 90 ? 'Excellent' : ($data['attendance_rate'] >= 80 ? 'Good' : ($data['attendance_rate'] >= 70 ? 'Fair' : 'Needs Attention'));
            @endphp
            <tr>
              <td>
                <div class="sum-class-info">
                  <div class="sum-class-avatar">
                    {{ substr($data['class']->name, 0, 2) }}
                  </div>
                  <div>
                    <div class="sum-class-name">{{ $data['class']->level_name }}</div>
                    <div class="sum-class-sub">{{ $data['class']->name }}</div>
                  </div>
                </div>
              </td>
              <td class="center">{{ $data['total_students'] }}</td>
              <td class="center">{{ $data['school_days'] }}</td>
              <td class="center" style="color: var(--sum-success); font-weight: 600;">{{ $data['present'] }}</td>
              <td class="center" style="color: var(--sum-danger); font-weight: 600;">{{ $data['absent'] }}</td>
              <td class="center">
                <div class="sum-progress-cell">
                  <div class="sum-progress-bar">
                    <div class="sum-progress-fill {{ $statusClass }}"
                         style="width: {{ $data['attendance_rate'] }}%"></div>
                  </div>
                  <span class="sum-progress-value">{{ $data['attendance_rate'] }}%</span>
                </div>
              </td>
              <td class="center">
                <span class="sum-badge {{ $statusClass }}">{{ $statusText }}</span>
              </td>
              <td class="center">
                <a
                  href="{{ route('attendance.reports.class', ['class_id' => $data['class']->id, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                  class="sum-action-btn" title="View Details">
                  <i class="bx bx-show"></i>
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" style="text-align: center; padding: 40px; color: var(--sum-text-muted);">
                No data available
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  @push('scripts')
    <script>
      // Class Comparison Chart
      const classData = @json($reportData);
      const classNames = classData.map(d => d.class.level_name + ' ' + d.class.name);
      const attendanceRates = classData.map(d => d.attendance_rate);

      const chartOptions = {
        series: [{
          name: 'Attendance Rate',
          data: attendanceRates
        }],
        chart: {
          type: 'bar',
          height: 350,
          toolbar: { show: false },
          fontFamily: 'inherit'
        },
        plotOptions: {
          bar: {
            horizontal: true,
            borderRadius: 4,
            dataLabels: { position: 'top' }
          }
        },
        colors: attendanceRates.map(rate =>
          rate >= 90 ? '#12b886' : (rate >= 80 ? '#fab005' : '#fa5252')
        ),
        dataLabels: {
          enabled: true,
          formatter: val => val + '%',
          offsetX: -10,
          style: {
            fontSize: '11px',
            colors: ['#495057'],
            fontWeight: 600
          }
        },
        grid: {
          borderColor: '#e9ecef',
          strokeDashArray: 4
        },
        xaxis: {
          categories: classNames,
          max: 100,
          labels: {
            formatter: val => val + '%',
            style: {
              colors: '#868e96',
              fontSize: '12px'
            }
          }
        },
        yaxis: {
          labels: {
            style: {
              colors: '#868e96',
              fontSize: '11px'
            }
          }
        },
        tooltip: {
          y: { formatter: val => val + '%' }
        }
      };

      new ApexCharts(document.querySelector('#classComparisonChart'), chartOptions).render();
    </script>
  @endpush
</div>
@endsection
