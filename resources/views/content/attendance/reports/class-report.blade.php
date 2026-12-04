@php use Carbon\Carbon; @endphp
{{--@php use Carbon\Carbon; @endphp--}}
{{--@extends('layouts/contentNavbarLayout')--}}

{{--@section('title', 'Class Attendance Report')--}}

{{--@section('vendor-style')--}}
{{--  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />--}}
{{--@endsection--}}

{{--@section('vendor-script')--}}
{{--  <script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"></script>--}}
{{--@endsection--}}

{{--@section('content')--}}
{{--  <div class="container-fluid">--}}
{{--    @include('_partials._page-header', [--}}
{{--        'pageTitle' => 'Class Attendance Register',--}}
{{--        'breadcrumbs' => [--}}
{{--            ['text' => 'Attendance', 'url' => route('attendance.index')],--}}
{{--            ['text' => 'Reports', 'url' => route('attendance.reports.index')],--}}
{{--            ['text' => 'Class Report', 'url' => '#'],--}}
{{--        ],--}}
{{--        'headerMessage' => 'View detailed attendance records for a class',--}}
{{--        'iconToDisplay' => 'fas fa-chalkboard-teacher',--}}
{{--    ])--}}


{{--    <!-- Filter Form -->--}}
{{--    <div class="card mb-4">--}}
{{--      <div class="card-body">--}}
{{--        <form method="GET" action="{{ route('attendance.reports.class') }}" id="filterForm">--}}
{{--          <div class="row g-3 align-items-end">--}}
{{--            <div class="col-md-4">--}}
{{--              <label class="form-label">Select Class</label>--}}
{{--              <select name="class_id" class="form-select" required>--}}
{{--                <option value="">-- Select Class --</option>--}}
{{--                @foreach($classes as $class)--}}
{{--                  <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>--}}
{{--                    {{ $class->level_name }} - {{ $class->name }}--}}
{{--                  </option>--}}
{{--                @endforeach--}}
{{--              </select>--}}
{{--            </div>--}}
{{--            <div class="col-md-3">--}}
{{--              <label class="form-label">From Date</label>--}}
{{--              <input type="date" name="date_from" class="form-control"--}}
{{--                     value="{{ $dateFrom }}" required>--}}
{{--            </div>--}}
{{--            <div class="col-md-3">--}}
{{--              <label class="form-label">To Date</label>--}}
{{--              <input type="date" name="date_to" class="form-control"--}}
{{--                     value="{{ $dateTo }}" required>--}}
{{--            </div>--}}
{{--            <div class="col-md-2">--}}
{{--              <button type="submit" class="btn btn-primary w-100">--}}
{{--                <i class="bx bx-search me-1"></i> Generate--}}
{{--              </button>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </form>--}}
{{--      </div>--}}
{{--    </div>--}}

{{--    @if($reportData)--}}
{{--      <!-- Summary Cards -->--}}
{{--      <div class="row mb-4">--}}
{{--        <div class="col-md-2">--}}
{{--          <div class="card">--}}
{{--            <div class="card-body text-center">--}}
{{--              <h4 class="mb-0 text-primary">{{ $reportData['summary']['total_students'] }}</h4>--}}
{{--              <small class="text-muted">Total Students</small>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--        <div class="col-md-2">--}}
{{--          <div class="card">--}}
{{--            <div class="card-body text-center">--}}
{{--              <h4 class="mb-0 text-info">{{ $reportData['summary']['total_school_days'] }}</h4>--}}
{{--              <small class="text-muted">School Days</small>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--        <div class="col-md-2">--}}
{{--          <div class="card">--}}
{{--            <div class="card-body text-center">--}}
{{--              <h4 class="mb-0 text-success">{{ $reportData['summary']['avg_attendance_rate'] }}%</h4>--}}
{{--              <small class="text-muted">Avg Attendance</small>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--        <div class="col-md-2">--}}
{{--          <div class="card">--}}
{{--            <div class="card-body text-center">--}}
{{--              <h4 class="mb-0 text-success">{{ $reportData['summary']['perfect_attendance'] }}</h4>--}}
{{--              <small class="text-muted">Perfect Attendance</small>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--        <div class="col-md-2">--}}
{{--          <div class="card">--}}
{{--            <div class="card-body text-center">--}}
{{--              <h4 class="mb-0 text-danger">{{ $reportData['summary']['chronic_absence'] }}</h4>--}}
{{--              <small class="text-muted">Chronic Absence</small>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--        <div class="col-md-2">--}}
{{--          <div class="card">--}}
{{--            <div class="card-body">--}}
{{--              <div class="d-flex gap-1">--}}
{{--                <a href="{{ route('attendance.reports.class.pdf', array_merge(request()->query())) }}"--}}
{{--                   class="btn btn-outline-danger btn-sm flex-grow-1">--}}
{{--                  <i class="bx bx-file-blank"></i> PDF--}}
{{--                </a>--}}
{{--                <a href="{{ route('attendance.reports.class.excel', array_merge(request()->query())) }}"--}}
{{--                   class="btn btn-outline-success btn-sm flex-grow-1">--}}
{{--                  <i class="bx bx-spreadsheet"></i> Excel--}}
{{--                </a>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Attendance Register Table -->--}}
{{--      <div class="card">--}}
{{--        <div class="card-header d-flex justify-content-between align-items-center">--}}
{{--          <div>--}}
{{--            <h5 class="mb-0">{{ $selectedClass->level_name }} - {{ $selectedClass->name }}</h5>--}}
{{--            <small class="text-muted">{{ Carbon::parse($dateFrom)->format('M d') }}--}}
{{--              - {{ Carbon::parse($dateTo)->format('M d, Y') }}</small>--}}
{{--          </div>--}}
{{--          <div class="d-flex align-items-center gap-3">--}}
{{--            <span class="badge bg-success">P = Present</span>--}}
{{--            <span class="badge bg-danger">A = Absent</span>--}}
{{--            <span class="badge bg-warning">L = Late</span>--}}
{{--            <span class="badge bg-info">E = Excused</span>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--        <div class="card-body p-0">--}}
{{--          <div class="table-responsive">--}}
{{--            <table class="table table-bordered table-hover mb-0">--}}
{{--              <thead class="table-light">--}}
{{--              <tr>--}}
{{--                <th class="text-center" style="width: 50px;">#</th>--}}
{{--                <th style="min-width: 180px;">Student Name</th>--}}
{{--                <th style="min-width: 100px;">Adm. No</th>--}}
{{--                @foreach($reportData['dates'] as $date)--}}
{{--                  <th class="text-center" style="min-width: 45px;">--}}
{{--                    <div>{{ $date->format('d') }}</div>--}}
{{--                    <small class="text-muted">{{ $date->format('D') }}</small>--}}
{{--                  </th>--}}
{{--                @endforeach--}}
{{--                <th class="text-center bg-success bg-opacity-10">P</th>--}}
{{--                <th class="text-center bg-danger bg-opacity-10">A</th>--}}
{{--                <th class="text-center bg-warning bg-opacity-10">L</th>--}}
{{--                <th class="text-center">%</th>--}}
{{--              </tr>--}}
{{--              </thead>--}}
{{--              <tbody>--}}
{{--              @foreach($reportData['students'] as $index => $data)--}}
{{--                <tr>--}}
{{--                  <td class="text-center">{{ $index + 1 }}</td>--}}
{{--                  <td>--}}
{{--                    <div class="d-flex align-items-center">--}}
{{--                      <div class="avatar avatar-xs me-2">--}}
{{--                        <span class="avatar-initial rounded-circle bg-label-primary">--}}
{{--                          {{ substr($data['student']->first_name, 0, 1) }}--}}
{{--                        </span>--}}
{{--                      </div>--}}
{{--                      {{ $data['student']->first_name }} {{ $data['student']->surname }}--}}
{{--                    </div>--}}
{{--                  </td>--}}
{{--                  <td><small>{{ $data['student']->admission_no ?? '-' }}</small></td>--}}
{{--                  @foreach($reportData['dates'] as $date)--}}
{{--                    @php--}}
{{--                      $status = $data['attendance'][$date->format('Y-m-d')] ?? null;--}}
{{--                      $display = match($status) {--}}
{{--                        'present' => 'P',--}}
{{--                        'absent' => 'A',--}}
{{--                        'late' => 'L',--}}
{{--                        'excused' => 'E',--}}
{{--                        default => '-'--}}
{{--                      };--}}
{{--                      $bgClass = match($status) {--}}
{{--                        'present' => 'bg-success bg-opacity-10 text-success',--}}
{{--                        'absent' => 'bg-danger bg-opacity-10 text-danger',--}}
{{--                        'late' => 'bg-warning bg-opacity-10 text-warning',--}}
{{--                        'excused' => 'bg-info bg-opacity-10 text-info',--}}
{{--                        default => 'text-muted'--}}
{{--                      };--}}
{{--                    @endphp--}}
{{--                    <td class="text-center {{ $bgClass }}">--}}
{{--                      <strong>{{ $display }}</strong>--}}
{{--                    </td>--}}
{{--                  @endforeach--}}
{{--                  <td class="text-center bg-success bg-opacity-10">--}}
{{--                    <strong>{{ $data['stats']['present'] }}</strong>--}}
{{--                  </td>--}}
{{--                  <td class="text-center bg-danger bg-opacity-10">--}}
{{--                    <strong>{{ $data['stats']['absent'] }}</strong>--}}
{{--                  </td>--}}
{{--                  <td class="text-center bg-warning bg-opacity-10">--}}
{{--                    <strong>{{ $data['stats']['late'] }}</strong>--}}
{{--                  </td>--}}
{{--                  <td class="text-center">--}}
{{--                    <span--}}
{{--                      class="badge {{ $data['stats']['rate'] >= 90 ? 'bg-success' : ($data['stats']['rate'] >= 80 ? 'bg-warning' : 'bg-danger') }}">--}}
{{--                      {{ $data['stats']['rate'] }}%--}}
{{--                    </span>--}}
{{--                  </td>--}}
{{--                </tr>--}}
{{--              @endforeach--}}
{{--              </tbody>--}}
{{--            </table>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    @else--}}
{{--      <!-- Empty State -->--}}
{{--      <div class="card">--}}
{{--        <div class="card-body text-center py-5">--}}
{{--          <i class="bx bx-select-multiple bx-lg text-muted mb-3"></i>--}}
{{--          <h5>Select a Class to Generate Report</h5>--}}
{{--          <p class="text-muted">Choose a class and date range from the filters above to view the attendance--}}
{{--            register.</p>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    @endif--}}
{{--  </div>--}}
{{--@endsection--}}


@extends('layouts/contentNavbarLayout')

@section('title', 'Class Attendance Report')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       CLASS REPORT - MODERN DESIGN SYSTEM
       ============================================ */

    :root {
      --crp-primary: #3b5bdb;
      --crp-primary-soft: rgba(59, 91, 219, 0.08);
      --crp-success: #12b886;
      --crp-success-soft: rgba(18, 184, 134, 0.1);
      --crp-danger: #fa5252;
      --crp-danger-soft: rgba(250, 82, 82, 0.1);
      --crp-warning: #fab005;
      --crp-warning-soft: rgba(250, 176, 5, 0.1);
      --crp-info: #228be6;
      --crp-info-soft: rgba(34, 139, 230, 0.1);
      --crp-surface: #ffffff;
      --crp-surface-secondary: #f8f9fa;
      --crp-surface-tertiary: #f1f3f5;
      --crp-border: #e9ecef;
      --crp-border-light: #f1f3f5;
      --crp-text-primary: #212529;
      --crp-text-secondary: #495057;
      --crp-text-muted: #868e96;
      --crp-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --crp-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --crp-radius-sm: 8px;
      --crp-radius-md: 12px;
      --crp-radius-lg: 16px;
      --crp-transition: all 0.2s ease;
    }

    /* Page Header */
    .crp-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .crp-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .crp-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--crp-primary-soft);
      border-radius: var(--crp-radius-md);
      color: var(--crp-primary);
      font-size: 1.6rem;
    }

    .crp-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--crp-text-primary);
      margin: 0;
    }

    .crp-page-subtitle {
      font-size: 0.9rem;
      color: var(--crp-text-muted);
      margin: 4px 0 0 0;
    }

    .crp-header-actions {
      display: flex;
      gap: 10px;
    }

    .crp-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--crp-radius-sm);
      cursor: pointer;
      transition: var(--crp-transition);
      text-decoration: none;
    }

    .crp-btn-secondary {
      color: var(--crp-text-secondary);
      background: var(--crp-surface);
      border: 1px solid var(--crp-border);
    }

    .crp-btn-secondary:hover {
      background: var(--crp-surface-secondary);
      color: var(--crp-text-primary);
    }

    .crp-btn-primary {
      color: white;
      background: var(--crp-primary);
    }

    .crp-btn-primary:hover {
      background: #4c6ef5;
      color: white;
    }

    /* Card */
    .crp-card {
      background: var(--crp-surface);
      border: 1px solid var(--crp-border);
      border-radius: var(--crp-radius-lg);
      margin-bottom: 20px;
    }

    .crp-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--crp-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .crp-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--crp-text-primary);
      margin: 0;
    }

    .crp-card-subtitle {
      font-size: 0.8rem;
      color: var(--crp-text-muted);
      margin-top: 2px;
    }

    .crp-card-body {
      padding: 24px;
    }

    /* Filter Form */
    .crp-filter-form {
      display: grid;
      grid-template-columns: 2fr 1fr 1fr auto;
      gap: 16px;
      align-items: end;
    }

    @media (max-width: 991px) {
      .crp-filter-form {
        grid-template-columns: 1fr 1fr;
      }
    }

    @media (max-width: 575px) {
      .crp-filter-form {
        grid-template-columns: 1fr;
      }
    }

    .crp-form-group {
      display: flex;
      flex-direction: column;
    }

    .crp-form-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--crp-text-secondary);
      margin-bottom: 8px;
    }

    .crp-form-input,
    .crp-form-select {
      padding: 12px 14px;
      font-size: 0.875rem;
      color: var(--crp-text-primary);
      background: var(--crp-surface);
      border: 1px solid var(--crp-border);
      border-radius: var(--crp-radius-sm);
      transition: var(--crp-transition);
    }

    .crp-form-input:focus,
    .crp-form-select:focus {
      outline: none;
      border-color: var(--crp-primary);
      box-shadow: 0 0 0 3px rgba(59, 91, 219, 0.15);
    }

    /* Stats Bar */
    .crp-stats-bar {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      gap: 16px;
      margin-bottom: 20px;
    }

    @media (max-width: 1199px) {
      .crp-stats-bar {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    @media (max-width: 575px) {
      .crp-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .crp-stat-card {
      background: var(--crp-surface);
      border: 1px solid var(--crp-border);
      border-radius: var(--crp-radius-md);
      padding: 16px;
      text-align: center;
    }

    .crp-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      line-height: 1;
      margin-bottom: 4px;
    }

    .crp-stat-value.primary {
      color: var(--crp-primary);
    }

    .crp-stat-value.info {
      color: var(--crp-info);
    }

    .crp-stat-value.success {
      color: var(--crp-success);
    }

    .crp-stat-value.danger {
      color: var(--crp-danger);
    }

    .crp-stat-label {
      font-size: 0.75rem;
      color: var(--crp-text-muted);
    }

    .crp-export-btns {
      display: flex;
      gap: 8px;
    }

    .crp-export-btn {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      padding: 10px 12px;
      font-size: 0.8rem;
      font-weight: 600;
      border: 1px solid;
      border-radius: var(--crp-radius-sm);
      cursor: pointer;
      transition: var(--crp-transition);
      text-decoration: none;
      background: transparent;
    }

    .crp-export-btn.pdf {
      color: var(--crp-danger);
      border-color: var(--crp-danger);
    }

    .crp-export-btn.pdf:hover {
      background: var(--crp-danger);
      color: white;
    }

    .crp-export-btn.excel {
      color: var(--crp-success);
      border-color: var(--crp-success);
    }

    .crp-export-btn.excel:hover {
      background: var(--crp-success);
      color: white;
    }

    /* Legend */
    .crp-legend {
      display: flex;
      gap: 16px;
      flex-wrap: wrap;
    }

    .crp-legend-item {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 0.75rem;
      font-weight: 600;
    }

    .crp-legend-badge {
      padding: 4px 10px;
      border-radius: 4px;
      font-size: 0.7rem;
    }

    .crp-legend-badge.success {
      background: var(--crp-success-soft);
      color: var(--crp-success);
    }

    .crp-legend-badge.danger {
      background: var(--crp-danger-soft);
      color: var(--crp-danger);
    }

    .crp-legend-badge.warning {
      background: var(--crp-warning-soft);
      color: var(--crp-warning);
    }

    .crp-legend-badge.info {
      background: var(--crp-info-soft);
      color: var(--crp-info);
    }

    /* Table */
    .crp-table-wrapper {
      overflow-x: auto;
    }

    .crp-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 800px;
    }

    .crp-table thead th {
      padding: 12px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      color: var(--crp-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      text-align: center;
      border-bottom: 1px solid var(--crp-border);
      background: var(--crp-surface-secondary);
      white-space: nowrap;
    }

    .crp-table thead th.name-col {
      text-align: left;
      min-width: 180px;
    }

    .crp-table thead th .date-day {
      font-size: 0.85rem;
      font-weight: 700;
      color: var(--crp-text-primary);
    }

    .crp-table thead th .date-weekday {
      font-size: 0.65rem;
      color: var(--crp-text-muted);
    }

    .crp-table tbody td {
      padding: 12px 10px;
      font-size: 0.85rem;
      color: var(--crp-text-primary);
      border-bottom: 1px solid var(--crp-border-light);
      text-align: center;
    }

    .crp-table tbody td.name-col {
      text-align: left;
    }

    .crp-table tbody tr:hover {
      background: var(--crp-surface-secondary);
    }

    /* Student Info */
    .crp-student-info {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .crp-student-avatar {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 0.7rem;
      font-weight: 700;
      background: var(--crp-primary-soft);
      color: var(--crp-primary);
      flex-shrink: 0;
    }

    .crp-student-name {
      font-weight: 600;
      color: var(--crp-text-primary);
    }

    /* Status Cell */
    .crp-status {
      font-weight: 700;
      font-size: 0.8rem;
    }

    .crp-status.present {
      color: var(--crp-success);
      background: var(--crp-success-soft);
    }

    .crp-status.absent {
      color: var(--crp-danger);
      background: var(--crp-danger-soft);
    }

    .crp-status.late {
      color: var(--crp-warning);
      background: var(--crp-warning-soft);
    }

    .crp-status.excused {
      color: var(--crp-info);
      background: var(--crp-info-soft);
    }

    .crp-table tbody td.status-cell {
      padding: 8px 4px;
    }

    .crp-table tbody td.status-cell .crp-status {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 26px;
      height: 26px;
      border-radius: 4px;
    }

    /* Summary Columns */
    .crp-table tbody td.summary-col {
      font-weight: 700;
    }

    .crp-table tbody td.summary-col.present-col {
      background: var(--crp-success-soft);
      color: var(--crp-success);
    }

    .crp-table tbody td.summary-col.absent-col {
      background: var(--crp-danger-soft);
      color: var(--crp-danger);
    }

    .crp-table tbody td.summary-col.late-col {
      background: var(--crp-warning-soft);
      color: var(--crp-warning);
    }

    .crp-table thead th.summary-col.present-col {
      background: var(--crp-success-soft);
    }

    .crp-table thead th.summary-col.absent-col {
      background: var(--crp-danger-soft);
    }

    .crp-table thead th.summary-col.late-col {
      background: var(--crp-warning-soft);
    }

    /* Rate Badge */
    .crp-rate-badge {
      display: inline-flex;
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .crp-rate-badge.success {
      background: var(--crp-success-soft);
      color: var(--crp-success);
    }

    .crp-rate-badge.warning {
      background: var(--crp-warning-soft);
      color: var(--crp-warning);
    }

    .crp-rate-badge.danger {
      background: var(--crp-danger-soft);
      color: var(--crp-danger);
    }

    /* Empty State */
    .crp-empty {
      text-align: center;
      padding: 60px 20px;
    }

    .crp-empty i {
      font-size: 4rem;
      color: var(--crp-border);
      margin-bottom: 16px;
    }

    .crp-empty-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--crp-text-primary);
      margin-bottom: 8px;
    }

    .crp-empty-text {
      font-size: 0.9rem;
      color: var(--crp-text-muted);
    }

    /* Responsive */
    @media (max-width: 767px) {
      .crp-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .crp-card-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    /* Kit bridge: inside the SP kit the --crp-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --crp-border: var(--tk-border);
      --crp-border-light: var(--tk-border);
      --crp-danger: var(--tk-bad);
      --crp-danger-soft: var(--tk-bad-soft);
      --crp-primary: var(--tk-primary);
      --crp-primary-soft: var(--tk-primary-soft);
      --crp-radius-md: var(--tk-radius);
      --crp-success: var(--tk-ok);
      --crp-success-soft: var(--tk-ok-soft);
      --crp-surface: var(--tk-surface);
      --crp-surface-secondary: var(--tk-surface-2);
      --crp-surface-tertiary: var(--tk-surface-2);
      --crp-text-muted: var(--tk-ink-3);
      --crp-text-primary: var(--tk-ink);
      --crp-text-secondary: var(--tk-ink-2);
      --crp-warning: var(--tk-warn);
      --crp-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --crp-info: #93c5fd;
      --crp-info-soft: rgba(59, 130, 246, .14);
      --crp-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --crp-shadow-sm: none;
    }
    .sp-page.crp-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .crp-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page crp-hub">
  <div class="container-fluid">

  <x-sp.page-header eyebrow="Reports" title="Class Attendance Register" lede="Generate attendance register for any class">
    <x-slot:actions>
        <a href="{{ route('attendance.reports.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-arrow-back"></i>
        Back to Reports
        </a>
    </x-slot:actions>
  </x-sp.page-header>
    <!-- Filter Form -->
    <div class="crp-card">
      <div class="crp-card-body">
        <form method="GET" action="{{ route('attendance.reports.class') }}" id="filterForm">
          <div class="crp-filter-form">
            <div class="crp-form-group">
              <label class="crp-form-label">Select Class</label>
              <select name="class_id" class="crp-form-select" required>
                <option value="">-- Select Class --</option>
                @foreach($classes as $class)
                  <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>
                    {{ $class->level_name }} - {{ $class->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="crp-form-group">
              <label class="crp-form-label">From Date</label>
              <input type="date" name="date_from" class="crp-form-input" value="{{ $dateFrom }}" required>
            </div>
            <div class="crp-form-group">
              <label class="crp-form-label">To Date</label>
              <input type="date" name="date_to" class="crp-form-input" value="{{ $dateTo }}" required>
            </div>
            <div class="crp-form-group">
              <label class="crp-form-label">&nbsp;</label>
              <button type="submit" class="sp-button sp-go" style="width: 100%;">
                <i class="bx bx-search"></i> Generate
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    @if($reportData)
      <!-- Stats Bar -->
      <div class="crp-stats-bar">
        <div class="crp-stat-card">
          <div class="crp-stat-value primary">{{ $reportData['summary']['total_students'] }}</div>
          <div class="crp-stat-label">Total Students</div>
        </div>
        <div class="crp-stat-card">
          <div class="crp-stat-value info">{{ $reportData['summary']['total_school_days'] }}</div>
          <div class="crp-stat-label">School Days</div>
        </div>
        <div class="crp-stat-card">
          <div class="crp-stat-value success">{{ $reportData['summary']['avg_attendance_rate'] }}%</div>
          <div class="crp-stat-label">Avg Attendance</div>
        </div>
        <div class="crp-stat-card">
          <div class="crp-stat-value success">{{ $reportData['summary']['perfect_attendance'] }}</div>
          <div class="crp-stat-label">Perfect Attendance</div>
        </div>
        <div class="crp-stat-card">
          <div class="crp-stat-value danger">{{ $reportData['summary']['chronic_absence'] }}</div>
          <div class="crp-stat-label">Chronic Absence</div>
        </div>
        <div class="crp-stat-card">
          <div class="crp-export-btns">
            <a href="{{ route('attendance.reports.class.pdf', array_merge(request()->query())) }}"
               class="crp-export-btn pdf">
              <i class="bx bx-file-blank"></i> PDF
            </a>
            <a href="{{ route('attendance.reports.class.excel', array_merge(request()->query())) }}"
               class="crp-export-btn excel">
              <i class="bx bx-spreadsheet"></i> Excel
            </a>
          </div>
        </div>
      </div>

      <!-- Attendance Register Table -->
      <div class="crp-card">
        <div class="crp-card-header">
          <div>
            <h3 class="crp-card-title">{{ $selectedClass->level_name }} - {{ $selectedClass->name }}</h3>
            <p class="crp-card-subtitle">{{ Carbon::parse($dateFrom)->format('M d') }}
              - {{ Carbon::parse($dateTo)->format('M d, Y') }}</p>
          </div>
          <div class="crp-legend">
            <div class="crp-legend-item">
              <span class="crp-legend-badge success">P</span>
              <span>Present</span>
            </div>
            <div class="crp-legend-item">
              <span class="crp-legend-badge danger">A</span>
              <span>Absent</span>
            </div>
            <div class="crp-legend-item">
              <span class="crp-legend-badge warning">L</span>
              <span>Late</span>
            </div>
            <div class="crp-legend-item">
              <span class="crp-legend-badge info">E</span>
              <span>Excused</span>
            </div>
          </div>
        </div>
        <div class="crp-table-wrapper">
          <table class="crp-table">
            <thead>
            <tr>
              <th style="width: 50px;">#</th>
              <th class="name-col">Student Name</th>
              <th style="min-width: 80px;">Adm. No</th>
              @foreach($reportData['dates'] as $date)
                <th style="min-width: 40px;">
                  <div class="date-day">{{ $date->format('d') }}</div>
                  <div class="date-weekday">{{ $date->format('D') }}</div>
                </th>
              @endforeach
              <th class="summary-col present-col">P</th>
              <th class="summary-col absent-col">A</th>
              <th class="summary-col late-col">L</th>
              <th>Rate</th>
            </tr>
            </thead>
            <tbody>
            @foreach($reportData['students'] as $index => $data)
              <tr>
                <td>{{ $index + 1 }}</td>
                <td class="name-col">
                  <div class="crp-student-info">
                    <div class="crp-student-avatar">
                      {{ substr($data['student']->first_name, 0, 1) }}
                    </div>
                    <span
                      class="crp-student-name">{{ $data['student']->first_name }} {{ $data['student']->surname }}</span>
                  </div>
                </td>
                <td><small style="color: var(--crp-text-muted);">{{ $data['student']->admission_no ?? '-' }}</small>
                </td>
                @foreach($reportData['dates'] as $date)
                  @php
                    $status = $data['attendance'][$date->format('Y-m-d')] ?? null;
                    $display = match($status) {
                      'present' => 'P',
                      'absent' => 'A',
                      'late' => 'L',
                      'excused' => 'E',
                      default => '-'
                    };
                  @endphp
                  <td class="status-cell">
                    <span class="crp-status {{ $status ?? '' }}">{{ $display }}</span>
                  </td>
                @endforeach
                <td class="summary-col present-col">{{ $data['stats']['present'] }}</td>
                <td class="summary-col absent-col">{{ $data['stats']['absent'] }}</td>
                <td class="summary-col late-col">{{ $data['stats']['late'] }}</td>
                <td>
                  <span
                    class="crp-rate-badge {{ $data['stats']['rate'] >= 90 ? 'success' : ($data['stats']['rate'] >= 80 ? 'warning' : 'danger') }}">
                    {{ $data['stats']['rate'] }}%
                  </span>
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @else
      <!-- Empty State -->
      <div class="crp-card">
        <div class="crp-empty">
          <i class="bx bx-select-multiple"></i>
          <h5 class="crp-empty-title">Select a Class to Generate Report</h5>
          <p class="crp-empty-text">Choose a class and date range from the filters above to view the attendance
            register.</p>
        </div>
      </div>
    @endif
  </div>
</div>
@endsection
