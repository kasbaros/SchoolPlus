@php use Carbon\Carbon; @endphp
{{--@php use Carbon\Carbon; @endphp--}}
{{--@extends('layouts/contentNavbarLayout')--}}

{{--@section('title', 'Student Attendance Report')--}}

{{--@section('vendor-style')--}}
{{--  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />--}}
{{--@endsection--}}

{{--@section('vendor-script')--}}
{{--  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>--}}
{{--@endsection--}}

{{--@section('content')--}}
{{--  <div class="container-fluid">--}}
{{--    @include('_partials._page-header', [--}}
{{--        'pageTitle' => 'Student Attendance Report',--}}
{{--        'breadcrumbs' => [--}}
{{--            ['text' => 'Attendance', 'url' => route('attendance.index')],--}}
{{--            ['text' => 'Reports', 'url' => route('attendance.reports.index')],--}}
{{--            ['text' => 'Student Report', 'url' => '#'],--}}
{{--        ],--}}
{{--        'headerMessage' => 'View detailed attendance history for a student',--}}
{{--        'iconToDisplay' => 'fas fa-user-graduate',--}}
{{--    ])--}}


{{--    <!-- Search Form -->--}}
{{--    <div class="card mb-4">--}}
{{--      <div class="card-body">--}}
{{--        <form method="GET" action="{{ route('attendance.reports.student') }}">--}}
{{--          <div class="row g-3 align-items-end">--}}
{{--            <div class="col-md-5">--}}
{{--              <label class="form-label">Search Student</label>--}}
{{--              <input type="text"--}}
{{--                     id="studentSearch"--}}
{{--                     class="form-control"--}}
{{--                     placeholder="Type student name or admission number..."--}}
{{--                     autocomplete="off">--}}
{{--              <input type="hidden" name="student_id" id="studentId" value="{{ request('student_id') }}">--}}
{{--              <div id="studentSearchResults" class="dropdown-menu w-100" style="display: none;"></div>--}}
{{--            </div>--}}
{{--            <div class="col-md-2">--}}
{{--              <label class="form-label">From Date</label>--}}
{{--              <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">--}}
{{--            </div>--}}
{{--            <div class="col-md-2">--}}
{{--              <label class="form-label">To Date</label>--}}
{{--              <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">--}}
{{--            </div>--}}
{{--            <div class="col-md-3">--}}
{{--              <button type="submit" class="btn btn-primary">--}}
{{--                <i class="bx bx-search me-1"></i> Generate Report--}}
{{--              </button>--}}
{{--              @if($student)--}}
{{--                <a href="{{ route('attendance.reports.student.pdf', array_merge(request()->query())) }}"--}}
{{--                   class="btn btn-outline-danger">--}}
{{--                  <i class="bx bx-file-blank"></i> PDF--}}
{{--                </a>--}}
{{--              @endif--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </form>--}}
{{--      </div>--}}
{{--    </div>--}}

{{--    @if($student && $reportData)--}}
{{--      <!-- Student Info Card -->--}}
{{--      <div class="row mb-4">--}}
{{--        <div class="col-md-4">--}}
{{--          <div class="card h-100">--}}
{{--            <div class="card-body">--}}
{{--              <div class="d-flex align-items-center mb-3">--}}
{{--                <div class="avatar avatar-lg me-3">--}}
{{--                  <span class="avatar-initial rounded-circle bg-label-primary fs-4">--}}
{{--                    {{ substr($student->first_name, 0, 1) }}{{ substr($student->surname, 0, 1) }}--}}
{{--                  </span>--}}
{{--                </div>--}}
{{--                <div>--}}
{{--                  <h5 class="mb-0">{{ $student->first_name }} {{ $student->surname }}</h5>--}}
{{--                  <small class="text-muted">{{ $student->admission_no ?? 'N/A' }}</small>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <div class="mb-2">--}}
{{--                <i class="bx bx-chalkboard text-muted me-2"></i>--}}
{{--                <span>{{ $student->class->level_name ?? '' }} - {{ $student->class->name ?? 'No Class' }}</span>--}}
{{--              </div>--}}
{{--              <div class="mb-2">--}}
{{--                <i class="bx bx-calendar text-muted me-2"></i>--}}
{{--                <span>{{ Carbon::parse($dateFrom)->format('M d') }} - {{ Carbon::parse($dateTo)->format('M d, Y') }}</span>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Stats Cards -->--}}
{{--        <div class="col-md-8">--}}
{{--          <div class="row h-100">--}}
{{--            <div class="col-md-3 mb-3 mb-md-0">--}}
{{--              <div class="card h-100 border-start border-primary border-4">--}}
{{--                <div class="card-body text-center">--}}
{{--                  <h3 class="mb-0 text-primary">{{ $reportData['stats']['total_days'] }}</h3>--}}
{{--                  <small class="text-muted">Total Days</small>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <div class="col-md-3 mb-3 mb-md-0">--}}
{{--              <div class="card h-100 border-start border-success border-4">--}}
{{--                <div class="card-body text-center">--}}
{{--                  <h3 class="mb-0 text-success">{{ $reportData['stats']['present'] }}</h3>--}}
{{--                  <small class="text-muted">Present</small>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <div class="col-md-3 mb-3 mb-md-0">--}}
{{--              <div class="card h-100 border-start border-danger border-4">--}}
{{--                <div class="card-body text-center">--}}
{{--                  <h3 class="mb-0 text-danger">{{ $reportData['stats']['absent'] }}</h3>--}}
{{--                  <small class="text-muted">Absent</small>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <div class="col-md-3">--}}
{{--              <div class="card h-100 border-start border-info border-4">--}}
{{--                <div class="card-body text-center">--}}
{{--                  <h3--}}
{{--                    class="mb-0 {{ $reportData['stats']['attendance_rate'] >= 90 ? 'text-success' : ($reportData['stats']['attendance_rate'] >= 80 ? 'text-warning' : 'text-danger') }}">--}}
{{--                    {{ $reportData['stats']['attendance_rate'] }}%--}}
{{--                  </h3>--}}
{{--                  <small class="text-muted">Attendance Rate</small>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <div class="row">--}}
{{--        <!-- Monthly Trend Chart -->--}}
{{--        <div class="col-md-8 mb-4">--}}
{{--          <div class="card h-100">--}}
{{--            <div class="card-header">--}}
{{--              <h5 class="mb-0">Monthly Attendance Trend</h5>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div id="monthlyTrendChart"></div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Absence Patterns -->--}}
{{--        <div class="col-md-4 mb-4">--}}
{{--          <div class="card h-100">--}}
{{--            <div class="card-header">--}}
{{--              <h5 class="mb-0">Absence Patterns</h5>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              @if($reportData['absence_patterns']->count() > 0)--}}
{{--                <p class="text-muted small mb-3">Days with most absences:</p>--}}
{{--                @foreach($reportData['absence_patterns'] as $day => $count)--}}
{{--                  <div class="d-flex justify-content-between align-items-center mb-2">--}}
{{--                    <span>{{ $day }}</span>--}}
{{--                    <span class="badge bg-danger">{{ $count }} absence(s)</span>--}}
{{--                  </div>--}}
{{--                @endforeach--}}
{{--              @else--}}
{{--                <div class="text-center text-muted py-4">--}}
{{--                  <i class="bx bx-check-circle bx-lg text-success mb-2"></i>--}}
{{--                  <p>No absence patterns detected!</p>--}}
{{--                </div>--}}
{{--              @endif--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Attendance Records Table -->--}}
{{--      <div class="card">--}}
{{--        <div class="card-header d-flex justify-content-between align-items-center">--}}
{{--          <h5 class="mb-0">Attendance Records</h5>--}}
{{--          <span class="badge bg-secondary">{{ $reportData['records']->count() }} records</span>--}}
{{--        </div>--}}
{{--        <div class="card-body p-0">--}}
{{--          <div class="table-responsive">--}}
{{--            <table class="table table-hover mb-0">--}}
{{--              <thead class="table-light">--}}
{{--              <tr>--}}
{{--                <th>Date</th>--}}
{{--                <th>Day</th>--}}
{{--                <th>Status</th>--}}
{{--                <th>Session</th>--}}
{{--                <th>Remarks</th>--}}
{{--              </tr>--}}
{{--              </thead>--}}
{{--              <tbody>--}}
{{--              @forelse($reportData['records'] as $record)--}}
{{--                <tr>--}}
{{--                  <td>{{ $record->date->format('M d, Y') }}</td>--}}
{{--                  <td>{{ $record->date->format('l') }}</td>--}}
{{--                  <td>--}}
{{--                    @php--}}
{{--                      $badgeClass = match($record->status) {--}}
{{--                        'present' => 'bg-success',--}}
{{--                        'absent' => 'bg-danger',--}}
{{--                        'late' => 'bg-warning',--}}
{{--                        'excused' => 'bg-info',--}}
{{--                        default => 'bg-secondary'--}}
{{--                      };--}}
{{--                    @endphp--}}
{{--                    <span class="badge {{ $badgeClass }}">{{ ucfirst($record->status) }}</span>--}}
{{--                  </td>--}}
{{--                  <td>--}}
{{--                    <small--}}
{{--                      class="text-muted">{{ ucfirst(str_replace('_', ' ', $record->session ?? 'full_day')) }}</small>--}}
{{--                  </td>--}}
{{--                  <td>--}}
{{--                    @if($record->remarks || $record->absence_reason)--}}
{{--                      <small class="text-muted">--}}
{{--                        {{ $record->absence_reason ?? $record->remarks }}--}}
{{--                      </small>--}}
{{--                    @else--}}
{{--                      <span class="text-muted">-</span>--}}
{{--                    @endif--}}
{{--                  </td>--}}
{{--                </tr>--}}
{{--              @empty--}}
{{--                <tr>--}}
{{--                  <td colspan="5" class="text-center py-4 text-muted">No attendance records found</td>--}}
{{--                </tr>--}}
{{--              @endforelse--}}
{{--              </tbody>--}}
{{--            </table>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      @push('scripts')--}}
{{--        <script>--}}
{{--          // Monthly Trend Chart--}}
{{--          const monthlyData = @json($reportData['monthly_trend']);--}}
{{--          const months = Object.keys(monthlyData);--}}
{{--          const rates = months.map(m => monthlyData[m].rate);--}}

{{--          const chartOptions = {--}}
{{--            series: [{--}}
{{--              name: 'Attendance Rate',--}}
{{--              data: rates--}}
{{--            }],--}}
{{--            chart: {--}}
{{--              type: 'area',--}}
{{--              height: 300,--}}
{{--              toolbar: { show: false }--}}
{{--            },--}}
{{--            colors: ['#696cff'],--}}
{{--            dataLabels: { enabled: false },--}}
{{--            stroke: { curve: 'smooth', width: 2 },--}}
{{--            fill: {--}}
{{--              type: 'gradient',--}}
{{--              gradient: { opacityFrom: 0.6, opacityTo: 0.1 }--}}
{{--            },--}}
{{--            xaxis: {--}}
{{--              categories: months.map(m => {--}}
{{--                const [year, month] = m.split('-');--}}
{{--                return new Date(year, month - 1).toLocaleString('default', { month: 'short', year: '2-digit' });--}}
{{--              })--}}
{{--            },--}}
{{--            yaxis: {--}}
{{--              max: 100,--}}
{{--              min: 0,--}}
{{--              title: { text: 'Attendance Rate (%)' }--}}
{{--            },--}}
{{--            tooltip: {--}}
{{--              y: { formatter: val => val + '%' }--}}
{{--            }--}}
{{--          };--}}

{{--          new ApexCharts(document.querySelector('#monthlyTrendChart'), chartOptions).render();--}}
{{--        </script>--}}
{{--      @endpush--}}
{{--    @else--}}
{{--      <!-- Empty State -->--}}
{{--      <div class="card">--}}
{{--        <div class="card-body text-center py-5">--}}
{{--          <i class="bx bx-user-circle bx-lg text-muted mb-3"></i>--}}
{{--          <h5>Search for a Student</h5>--}}
{{--          <p class="text-muted">Enter a student's name or admission number in the search box above.</p>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    @endif--}}
{{--  </div>--}}

{{--  @push('scripts')--}}
{{--    <script>--}}
{{--      // Student Search Autocomplete--}}
{{--      const searchInput = document.getElementById('studentSearch');--}}
{{--      const studentIdInput = document.getElementById('studentId');--}}
{{--      const resultsDiv = document.getElementById('studentSearchResults');--}}

{{--      @if($student)--}}
{{--        searchInput.value = '{{ $student->first_name }} {{ $student->surname }} ({{ $student->admission_no ?? "N/A" }})';--}}
{{--      @endif--}}

{{--      let searchTimeout;--}}
{{--      searchInput.addEventListener('input', function() {--}}
{{--        clearTimeout(searchTimeout);--}}
{{--        const query = this.value.trim();--}}

{{--        if (query.length < 2) {--}}
{{--          resultsDiv.style.display = 'none';--}}
{{--          return;--}}
{{--        }--}}

{{--        searchTimeout = setTimeout(() => {--}}
{{--          fetch(`{{ route('api.students.search') }}?q=${encodeURIComponent(query)}`)--}}
{{--            .then(r => r.json())--}}
{{--            .then(data => {--}}
{{--              if (data.students && data.students.length > 0) {--}}
{{--                resultsDiv.innerHTML = data.students.map(s => `--}}
{{--                  <a href="#" class="dropdown-item" data-id="${s.id}">--}}
{{--                    <strong>${s.first_name} ${s.surname}</strong>--}}
{{--                    <small class="text-muted ms-2">${s.admission_no || 'N/A'}</small>--}}
{{--                    <small class="text-muted ms-2">${s.class_name || ''}</small>--}}
{{--                  </a>--}}
{{--                `).join('');--}}
{{--                resultsDiv.style.display = 'block';--}}

{{--                resultsDiv.querySelectorAll('.dropdown-item').forEach(item => {--}}
{{--                  item.addEventListener('click', function(e) {--}}
{{--                    e.preventDefault();--}}
{{--                    studentIdInput.value = this.dataset.id;--}}
{{--                    searchInput.value = this.textContent.trim();--}}
{{--                    resultsDiv.style.display = 'none';--}}
{{--                  });--}}
{{--                });--}}
{{--              } else {--}}
{{--                resultsDiv.innerHTML = '<div class="dropdown-item text-muted">No students found</div>';--}}
{{--                resultsDiv.style.display = 'block';--}}
{{--              }--}}
{{--            });--}}
{{--        }, 300);--}}
{{--      });--}}

{{--      document.addEventListener('click', function(e) {--}}
{{--        if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {--}}
{{--          resultsDiv.style.display = 'none';--}}
{{--        }--}}
{{--      });--}}
{{--    </script>--}}
{{--  @endpush--}}
{{--@endsection--}}


@extends('layouts/contentNavbarLayout')

@section('title', 'Student Attendance Report')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       STUDENT REPORT - MODERN DESIGN SYSTEM
       ============================================ */

    :root {
      --srp-primary: #3b5bdb;
      --srp-primary-soft: rgba(59, 91, 219, 0.08);
      --srp-success: #12b886;
      --srp-success-soft: rgba(18, 184, 134, 0.1);
      --srp-danger: #fa5252;
      --srp-danger-soft: rgba(250, 82, 82, 0.1);
      --srp-warning: #fab005;
      --srp-warning-soft: rgba(250, 176, 5, 0.1);
      --srp-info: #228be6;
      --srp-info-soft: rgba(34, 139, 230, 0.1);
      --srp-surface: #ffffff;
      --srp-surface-secondary: #f8f9fa;
      --srp-border: #e9ecef;
      --srp-border-light: #f1f3f5;
      --srp-text-primary: #212529;
      --srp-text-secondary: #495057;
      --srp-text-muted: #868e96;
      --srp-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --srp-radius-sm: 8px;
      --srp-radius-md: 12px;
      --srp-radius-lg: 16px;
      --srp-transition: all 0.2s ease;
    }

    /* Page Header */
    .srp-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .srp-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .srp-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--srp-info-soft);
      border-radius: var(--srp-radius-md);
      color: var(--srp-info);
      font-size: 1.6rem;
    }

    .srp-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--srp-text-primary);
      margin: 0;
    }

    .srp-page-subtitle {
      font-size: 0.9rem;
      color: var(--srp-text-muted);
      margin: 4px 0 0 0;
    }

    .srp-header-actions {
      display: flex;
      gap: 10px;
    }

    .srp-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--srp-radius-sm);
      cursor: pointer;
      transition: var(--srp-transition);
      text-decoration: none;
    }

    .srp-btn-secondary {
      color: var(--srp-text-secondary);
      background: var(--srp-surface);
      border: 1px solid var(--srp-border);
    }

    .srp-btn-secondary:hover {
      background: var(--srp-surface-secondary);
      color: var(--srp-text-primary);
    }

    .srp-btn-primary {
      color: white;
      background: var(--srp-primary);
    }

    .srp-btn-primary:hover {
      background: #4c6ef5;
      color: white;
    }

    .srp-btn-outline-danger {
      color: var(--srp-danger);
      background: transparent;
      border: 1px solid var(--srp-danger);
    }

    .srp-btn-outline-danger:hover {
      background: var(--srp-danger);
      color: white;
    }

    /* Card */
    .srp-card {
      background: var(--srp-surface);
      border: 1px solid var(--srp-border);
      border-radius: var(--srp-radius-lg);
      margin-bottom: 20px;
    }

    .srp-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--srp-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .srp-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--srp-text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }

    .srp-card-title i {
      color: var(--srp-text-muted);
    }

    .srp-card-body {
      padding: 24px;
    }

    /* Search Form */
    .srp-search-form {
      display: grid;
      grid-template-columns: 2fr 1fr 1fr auto auto;
      gap: 16px;
      align-items: end;
    }

    @media (max-width: 1199px) {
      .srp-search-form {
        grid-template-columns: 1fr 1fr;
      }
    }

    @media (max-width: 575px) {
      .srp-search-form {
        grid-template-columns: 1fr;
      }
    }

    .srp-form-group {
      display: flex;
      flex-direction: column;
    }

    .srp-form-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--srp-text-secondary);
      margin-bottom: 8px;
    }

    .srp-form-input {
      padding: 12px 14px;
      font-size: 0.875rem;
      color: var(--srp-text-primary);
      background: var(--srp-surface);
      border: 1px solid var(--srp-border);
      border-radius: var(--srp-radius-sm);
      transition: var(--srp-transition);
    }

    .srp-form-input:focus {
      outline: none;
      border-color: var(--srp-primary);
      box-shadow: 0 0 0 3px rgba(59, 91, 219, 0.15);
    }

    /* Autocomplete */
    .srp-autocomplete {
      position: relative;
    }

    .srp-autocomplete-results {
      position: absolute;
      top: 100%;
      left: 0;
      right: 0;
      background: var(--srp-surface);
      border: 1px solid var(--srp-border);
      border-radius: var(--srp-radius-sm);
      box-shadow: var(--srp-shadow-md);
      z-index: 100;
      max-height: 250px;
      overflow-y: auto;
      display: none;
    }

    .srp-autocomplete-results.show {
      display: block;
    }

    .srp-autocomplete-item {
      display: block;
      padding: 12px 16px;
      border-bottom: 1px solid var(--srp-border-light);
      cursor: pointer;
      transition: var(--srp-transition);
      text-decoration: none;
      color: inherit;
    }

    .srp-autocomplete-item:last-child {
      border-bottom: none;
    }

    .srp-autocomplete-item:hover,
    .srp-autocomplete-item.active {
      background: var(--srp-surface-secondary);
    }

    .srp-autocomplete-empty,
    .srp-autocomplete-empty:hover {
      cursor: default;
      background: transparent;
      color: var(--srp-text-muted);
    }

    .srp-search-hint {
      margin-top: 6px;
      font-size: 12.5px;
      color: var(--srp-danger);
    }

    .srp-search-hint:empty {
      display: none;
    }

    .srp-autocomplete-name {
      font-weight: 600;
      color: var(--srp-text-primary);
    }

    .srp-autocomplete-meta {
      font-size: 0.8rem;
      color: var(--srp-text-muted);
      margin-left: 8px;
    }

    /* Student Info Grid */
    .srp-info-grid {
      display: grid;
      grid-template-columns: 1fr 2fr;
      gap: 20px;
      margin-bottom: 20px;
    }

    @media (max-width: 991px) {
      .srp-info-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Student Profile Card */
    .srp-profile-card {
      background: var(--srp-surface);
      border: 1px solid var(--srp-border);
      border-radius: var(--srp-radius-lg);
      padding: 24px;
    }

    .srp-profile-header {
      display: flex;
      align-items: center;
      gap: 16px;
      margin-bottom: 20px;
      padding-bottom: 20px;
      border-bottom: 1px solid var(--srp-border-light);
    }

    .srp-profile-avatar {
      width: 64px;
      height: 64px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 1.3rem;
      font-weight: 700;
      background: var(--srp-primary-soft);
      color: var(--srp-primary);
    }

    .srp-profile-name {
      font-size: 1.1rem;
      font-weight: 700;
      color: var(--srp-text-primary);
      margin-bottom: 4px;
    }

    .srp-profile-meta {
      font-size: 0.85rem;
      color: var(--srp-text-muted);
    }

    .srp-profile-info {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 0.875rem;
      color: var(--srp-text-secondary);
      margin-bottom: 10px;
    }

    .srp-profile-info:last-child {
      margin-bottom: 0;
    }

    .srp-profile-info i {
      color: var(--srp-text-muted);
      width: 20px;
    }

    /* Stats Bar */
    .srp-stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 12px;
    }

    @media (max-width: 767px) {
      .srp-stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .srp-stat-card {
      background: var(--srp-surface);
      border: 1px solid var(--srp-border);
      border-left: 4px solid;
      border-radius: var(--srp-radius-md);
      padding: 20px;
      text-align: center;
    }

    .srp-stat-card.primary {
      border-left-color: var(--srp-primary);
    }

    .srp-stat-card.success {
      border-left-color: var(--srp-success);
    }

    .srp-stat-card.danger {
      border-left-color: var(--srp-danger);
    }

    .srp-stat-card.info {
      border-left-color: var(--srp-info);
    }

    .srp-stat-value {
      font-size: 1.75rem;
      font-weight: 700;
      line-height: 1;
      margin-bottom: 4px;
    }

    .srp-stat-value.primary {
      color: var(--srp-primary);
    }

    .srp-stat-value.success {
      color: var(--srp-success);
    }

    .srp-stat-value.danger {
      color: var(--srp-danger);
    }

    .srp-stat-value.warning {
      color: var(--srp-warning);
    }

    .srp-stat-label {
      font-size: 0.75rem;
      color: var(--srp-text-muted);
    }

    /* Chart Grid */
    .srp-chart-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 20px;
      margin-bottom: 20px;
    }

    @media (max-width: 991px) {
      .srp-chart-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Pattern List */
    .srp-pattern-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px 0;
      border-bottom: 1px solid var(--srp-border-light);
    }

    .srp-pattern-item:last-child {
      border-bottom: none;
    }

    .srp-pattern-day {
      font-weight: 500;
      color: var(--srp-text-primary);
    }

    .srp-pattern-badge {
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
      background: var(--srp-danger-soft);
      color: var(--srp-danger);
    }

    .srp-pattern-empty {
      text-align: center;
      padding: 30px 20px;
    }

    .srp-pattern-empty i {
      font-size: 2.5rem;
      color: var(--srp-success);
      margin-bottom: 12px;
    }

    .srp-pattern-empty-text {
      font-size: 0.9rem;
      color: var(--srp-text-muted);
    }

    /* Table */
    .srp-table {
      width: 100%;
      border-collapse: collapse;
    }

    .srp-table thead th {
      padding: 14px 16px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--srp-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      text-align: left;
      border-bottom: 1px solid var(--srp-border);
      background: var(--srp-surface-secondary);
    }

    .srp-table tbody td {
      padding: 14px 16px;
      font-size: 0.85rem;
      color: var(--srp-text-primary);
      border-bottom: 1px solid var(--srp-border-light);
    }

    .srp-table tbody tr:hover {
      background: var(--srp-surface-secondary);
    }

    /* Badge */
    .srp-badge {
      display: inline-flex;
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .srp-badge.success {
      background: var(--srp-success-soft);
      color: var(--srp-success);
    }

    .srp-badge.danger {
      background: var(--srp-danger-soft);
      color: var(--srp-danger);
    }

    .srp-badge.warning {
      background: var(--srp-warning-soft);
      color: var(--srp-warning);
    }

    .srp-badge.info {
      background: var(--srp-info-soft);
      color: var(--srp-info);
    }

    .srp-badge.secondary {
      background: var(--srp-surface-secondary);
      color: var(--srp-text-muted);
    }

    /* Empty State */
    .srp-empty {
      text-align: center;
      padding: 60px 20px;
    }

    .srp-empty i {
      font-size: 4rem;
      color: var(--srp-border);
      margin-bottom: 16px;
    }

    .srp-empty-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--srp-text-primary);
      margin-bottom: 8px;
    }

    .srp-empty-text {
      font-size: 0.9rem;
      color: var(--srp-text-muted);
    }

    /* Responsive */
    @media (max-width: 767px) {
      .srp-page-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }
  </style>
@endsection

@section('content')
  <div class="container-fluid">
    @include('_partials._page-header', [
        'pageTitle' => 'Student Attendance Report',
        'breadcrumbs' => [
            ['text' => 'Attendance', 'url' => route('attendance.index')],
            ['text' => 'Reports', 'url' => route('attendance.reports.index')],
            ['text' => 'Student Report', 'url' => '#'],
        ],
        'headerMessage' => 'View detailed attendance history for a student',
        'iconToDisplay' => 'fas fa-user-graduate',
    ])


    <!-- Page Header -->
    <div class="srp-page-header">
      <div class="srp-page-title-section">
        <div class="srp-page-icon">
          <i class="bx bx-user"></i>
        </div>
        <div>
          <h1 class="srp-page-title">Student Attendance Report</h1>
          <p class="srp-page-subtitle">Individual student attendance history and trends</p>
        </div>
      </div>
      <div class="srp-header-actions">
        <a href="{{ route('attendance.reports.index') }}" class="srp-btn srp-btn-secondary">
          <i class="bx bx-arrow-back"></i>
          Back to Reports
        </a>
      </div>
    </div>

    <!-- Search Form -->
    <div class="srp-card">
      <div class="srp-card-body">
        <form method="GET" action="{{ route('attendance.reports.student') }}" id="studentReportForm">
          <div class="srp-search-form">
            <div class="srp-form-group srp-autocomplete">
              <label class="srp-form-label" for="studentSearch">Search Student</label>
              <input type="text"
                     id="studentSearch"
                     class="srp-form-input"
                     placeholder="Type a name or student code..."
                     autocomplete="off"
                     role="combobox"
                     aria-autocomplete="list"
                     aria-expanded="false"
                     aria-controls="studentSearchResults"
                     aria-describedby="studentSearchHint">
              <input type="hidden" name="student_id" id="studentId" value="{{ $student?->id }}">
              <div id="studentSearchResults" class="srp-autocomplete-results" role="listbox"></div>
              <div id="studentSearchHint" class="srp-search-hint" role="status" aria-live="polite"></div>
            </div>
            <div class="srp-form-group">
              <label class="srp-form-label">From Date</label>
              <input type="date" name="date_from" class="srp-form-input" value="{{ $dateFrom }}">
            </div>
            <div class="srp-form-group">
              <label class="srp-form-label">To Date</label>
              <input type="date" name="date_to" class="srp-form-input" value="{{ $dateTo }}">
            </div>
            <div class="srp-form-group">
              <label class="srp-form-label">&nbsp;</label>
              <button type="submit" class="srp-btn srp-btn-primary" style="width: 100%;">
                <i class="bx bx-search"></i> Generate
              </button>
            </div>
            @if($student)
              <div class="srp-form-group">
                <label class="srp-form-label">&nbsp;</label>
                <a href="{{ route('attendance.reports.student.pdf', array_merge(request()->query())) }}"
                   class="srp-btn srp-btn-outline-danger">
                  <i class="bx bx-file-blank"></i> PDF
                </a>
              </div>
            @endif
          </div>
        </form>
      </div>
    </div>

    @if($student && $reportData)
      <!-- Student Info Grid -->
      <div class="srp-info-grid">
        <!-- Profile Card -->
        <div class="srp-profile-card">
          <div class="srp-profile-header">
            <div class="srp-profile-avatar">
              {{ substr($student->first_name, 0, 1) }}{{ substr($student->surname, 0, 1) }}
            </div>
            <div>
              <div class="srp-profile-name">{{ $student->first_name }} {{ $student->surname }}</div>
              <div class="srp-profile-meta">{{ $student->admission_no ?? 'N/A' }}</div>
            </div>
          </div>
          <div class="srp-profile-info">
            <i class="bx bx-chalkboard"></i>
            <span>{{ $student->class->level_name ?? '' }} - {{ $student->class->name ?? 'No Class' }}</span>
          </div>
          <div class="srp-profile-info">
            <i class="bx bx-calendar"></i>
            <span>{{ Carbon::parse($dateFrom)->format('M d') }}
              - {{ Carbon::parse($dateTo)->format('M d, Y') }}</span>
          </div>
        </div>

        <!-- Stats Grid -->
        <div class="srp-stats-grid">
          <div class="srp-stat-card primary">
            <div class="srp-stat-value primary">{{ $reportData['stats']['total_days'] }}</div>
            <div class="srp-stat-label">Total Days</div>
          </div>
          <div class="srp-stat-card success">
            <div class="srp-stat-value success">{{ $reportData['stats']['present'] }}</div>
            <div class="srp-stat-label">Present</div>
          </div>
          <div class="srp-stat-card danger">
            <div class="srp-stat-value danger">{{ $reportData['stats']['absent'] }}</div>
            <div class="srp-stat-label">Absent</div>
          </div>
          <div class="srp-stat-card info">
            <div
              class="srp-stat-value {{ $reportData['stats']['attendance_rate'] >= 90 ? 'success' : ($reportData['stats']['attendance_rate'] >= 80 ? 'warning' : 'danger') }}">
              {{ $reportData['stats']['attendance_rate'] }}%
            </div>
            <div class="srp-stat-label">Attendance Rate</div>
          </div>
        </div>
      </div>

      <!-- Chart Grid -->
      <div class="srp-chart-grid">
        <!-- Monthly Trend Chart -->
        <div class="srp-card">
          <div class="srp-card-header">
            <h3 class="srp-card-title">
              <i class="bx bx-line-chart"></i>
              Monthly Attendance Trend
            </h3>
          </div>
          <div class="srp-card-body">
            <div id="monthlyTrendChart"></div>
          </div>
        </div>

        <!-- Absence Patterns -->
        <div class="srp-card">
          <div class="srp-card-header">
            <h3 class="srp-card-title">
              <i class="bx bx-calendar-x"></i>
              Absence Patterns
            </h3>
          </div>
          <div class="srp-card-body"
               style="padding: {{ $reportData['absence_patterns']->count() > 0 ? '24px' : '0' }};">
            @if($reportData['absence_patterns']->count() > 0)
              <p style="font-size: 0.85rem; color: var(--srp-text-muted); margin-bottom: 16px;">Days with most
                absences:</p>
              @foreach($reportData['absence_patterns'] as $day => $count)
                <div class="srp-pattern-item">
                  <span class="srp-pattern-day">{{ $day }}</span>
                  <span class="srp-pattern-badge">{{ $count }} absence(s)</span>
                </div>
              @endforeach
            @else
              <div class="srp-pattern-empty">
                <i class="bx bx-check-circle"></i>
                <p class="srp-pattern-empty-text">No absence patterns detected!</p>
              </div>
            @endif
          </div>
        </div>
      </div>

      <!-- Attendance Records Table -->
      <div class="srp-card">
        <div class="srp-card-header">
          <h3 class="srp-card-title">
            <i class="bx bx-list-ul"></i>
            Attendance Records
          </h3>
          <span class="srp-badge secondary">{{ $reportData['records']->count() }} records</span>
        </div>
        <div style="overflow-x: auto;">
          <table class="srp-table">
            <thead>
            <tr>
              <th>Date</th>
              <th>Day</th>
              <th>Status</th>
              <th>Session</th>
              <th>Remarks</th>
            </tr>
            </thead>
            <tbody>
            @forelse($reportData['records'] as $record)
              @php
                $badgeClass = match($record->status) {
                  'present' => 'success',
                  'absent' => 'danger',
                  'late' => 'warning',
                  'excused' => 'info',
                  default => 'secondary'
                };
              @endphp
              <tr>
                <td>{{ $record->date->format('M d, Y') }}</td>
                <td>{{ $record->date->format('l') }}</td>
                <td><span class="srp-badge {{ $badgeClass }}">{{ ucfirst($record->status) }}</span></td>
                <td style="color: var(--srp-text-muted); font-size: 0.8rem;">
                  {{ ucfirst(str_replace('_', ' ', $record->session ?? 'full_day')) }}
                </td>
                <td style="color: var(--srp-text-muted); font-size: 0.8rem;">
                  {{ $record->absence_reason ?? $record->remarks ?? '-' }}
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align: center; padding: 40px; color: var(--srp-text-muted);">
                  No attendance records found
                </td>
              </tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>

      @push('scripts')
        <script>
          // Monthly Trend Chart
          const monthlyData = @json($reportData['monthly_trend']);
          const months = Object.keys(monthlyData);
          const rates = months.map(m => monthlyData[m].rate);

          const chartOptions = {
            series: [{
              name: 'Attendance Rate',
              data: rates
            }],
            chart: {
              type: 'area',
              height: 280,
              toolbar: { show: false },
              fontFamily: 'inherit'
            },
            colors: ['#3b5bdb'],
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 2.5 },
            fill: {
              type: 'gradient',
              gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.4,
                opacityTo: 0.05,
                stops: [0, 90, 100]
              }
            },
            grid: {
              borderColor: '#e9ecef',
              strokeDashArray: 4
            },
            xaxis: {
              categories: months.map(m => {
                const [year, month] = m.split('-');
                return new Date(year, month - 1).toLocaleString('default', { month: 'short', year: '2-digit' });
              }),
              labels: {
                style: {
                  colors: '#868e96',
                  fontSize: '12px'
                }
              }
            },
            yaxis: {
              max: 100,
              min: 0,
              labels: {
                style: {
                  colors: '#868e96',
                  fontSize: '12px'
                },
                formatter: val => val + '%'
              }
            },
            tooltip: {
              y: { formatter: val => val + '%' }
            }
          };

          new ApexCharts(document.querySelector('#monthlyTrendChart'), chartOptions).render();
        </script>
      @endpush
    @else
      <!-- Empty State -->
      <div class="srp-card">
        <div class="srp-empty">
          <i class="bx bx-user-circle"></i>
          <h5 class="srp-empty-title">Search for a Student</h5>
          <p class="srp-empty-text">Enter a student's name or student code in the search box above.</p>
        </div>
      </div>
    @endif
  </div>

  @push('scripts')
    <script>
      // Student search autocomplete
      (function () {
        const searchUrl = @json(route('api.students.search'));
        const form = document.getElementById('studentReportForm');
        const searchInput = document.getElementById('studentSearch');
        const studentIdInput = document.getElementById('studentId');
        const resultsDiv = document.getElementById('studentSearchResults');
        const hint = document.getElementById('studentSearchHint');
        if (!form || !searchInput || !studentIdInput || !resultsDiv) return;

        const label = (s) => {
          const name = [s.first_name, s.surname].filter(Boolean).join(' ');
          const code = s.student_code || s.legacy_code;
          return code ? `${name} (${code})` : name;
        };

        let pickedLabel = '';
        @if($student)
          pickedLabel = label({{ Js::from($student->only(['first_name', 'surname', 'student_code', 'legacy_code'])) }});
          searchInput.value = pickedLabel;
        @endif

        let items = [];
        let activeIndex = -1;
        let searchTimeout;
        let requestId = 0;

        const open = () => { resultsDiv.classList.add('show'); searchInput.setAttribute('aria-expanded', 'true'); };
        const close = () => {
          resultsDiv.classList.remove('show');
          searchInput.setAttribute('aria-expanded', 'false');
          searchInput.removeAttribute('aria-activedescendant');
          activeIndex = -1;
        };
        const message = (text) => {
          resultsDiv.replaceChildren();
          const div = document.createElement('div');
          div.className = 'srp-autocomplete-item srp-autocomplete-empty';
          div.textContent = text;
          resultsDiv.appendChild(div);
          items = [];
          open();
        };
        const setActive = (i) => {
          const nodes = resultsDiv.querySelectorAll('[role="option"]');
          nodes.forEach((n, idx) => {
            n.classList.toggle('active', idx === i);
            n.setAttribute('aria-selected', idx === i ? 'true' : 'false');
          });
          activeIndex = i;
          if (nodes[i]) {
            searchInput.setAttribute('aria-activedescendant', nodes[i].id);
            nodes[i].scrollIntoView({ block: 'nearest' });
          }
        };
        const pick = (i) => {
          const s = items[i];
          if (!s) return;
          studentIdInput.value = s.id;
          pickedLabel = label(s);
          searchInput.value = pickedLabel;
          if (hint) hint.textContent = '';
          close();
        };
        const render = (students, query) => {
          items = students;
          if (!students.length) { message(`No students match "${query}"`); return; }
          resultsDiv.replaceChildren();
          students.forEach((s, i) => {
            const a = document.createElement('a');
            a.href = '#';
            a.id = `studentOption${i}`;
            a.className = 'srp-autocomplete-item';
            a.setAttribute('role', 'option');
            a.setAttribute('aria-selected', 'false');
            a.dataset.index = i;
            const name = document.createElement('span');
            name.className = 'srp-autocomplete-name';
            name.textContent = [s.first_name, s.surname].filter(Boolean).join(' ');
            const meta = document.createElement('span');
            meta.className = 'srp-autocomplete-meta';
            meta.textContent = [s.student_code || s.legacy_code, s.class?.name].filter(Boolean).join(' · ');
            a.append(name, meta);
            resultsDiv.appendChild(a);
          });
          activeIndex = -1;
          open();
        };

        searchInput.addEventListener('input', function () {
          clearTimeout(searchTimeout);
          const query = this.value.trim();
          if (this.value !== pickedLabel) studentIdInput.value = '';
          if (hint) hint.textContent = '';
          if (query.length < 2) { close(); return; }

          searchTimeout = setTimeout(() => {
            const id = ++requestId;
            message('Searching…');
            fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
              headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
              credentials: 'same-origin',
            })
              .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
              .then(data => { if (id === requestId) render(data.students || [], query); })
              .catch(() => { if (id === requestId) message('Search failed. Check your connection and try again.'); });
          }, 300);
        });

        searchInput.addEventListener('keydown', function (e) {
          const visible = resultsDiv.classList.contains('show') && items.length;
          if (e.key === 'ArrowDown' && visible) {
            e.preventDefault(); setActive((activeIndex + 1) % items.length);
          } else if (e.key === 'ArrowUp' && visible) {
            e.preventDefault(); setActive((activeIndex - 1 + items.length) % items.length);
          } else if (e.key === 'Enter' && visible && activeIndex >= 0) {
            e.preventDefault(); pick(activeIndex);
          } else if (e.key === 'Escape') {
            close();
          }
        });

        // mousedown keeps focus in the input so the list doesn't close before the click lands.
        resultsDiv.addEventListener('mousedown', (e) => e.preventDefault());
        resultsDiv.addEventListener('click', function (e) {
          const option = e.target.closest('[role="option"]');
          e.preventDefault();
          if (option) pick(Number(option.dataset.index));
        });

        form.addEventListener('submit', function (e) {
          if (studentIdInput.value) return;
          e.preventDefault();
          if (hint) {
            hint.textContent = searchInput.value.trim()
              ? 'Pick a student from the list before generating the report.'
              : 'Search for a student first.';
          }
          searchInput.focus();
        });

        document.addEventListener('click', function (e) {
          if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) close();
        });
      })();
    </script>
  @endpush
@endsection

