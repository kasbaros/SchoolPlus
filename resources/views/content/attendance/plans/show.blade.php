{{--@extends('layouts/contentNavbarLayout')--}}

{{--@section('title', 'Attendance Plan Details - ' . $plan->student->first_name . ' ' . $plan->student->surname)--}}

{{--@section('vendor-style')--}}
{{--  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />--}}
{{--@endsection--}}

{{--@section('vendor-script')--}}
{{--  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>--}}
{{--@endsection--}}

{{--@section('content')--}}
{{--  <div class="container-fluid">--}}
{{--    @include('_partials._page-header', [--}}
{{--        'pageTitle' => 'Attendance Plan Details',--}}
{{--        'breadcrumbs' => [--}}
{{--            ['text' => 'Attendance', 'url' => route('attendance.index')],--}}
{{--            ['text' => 'Plans', 'url' => route('attendance.plans.index')],--}}
{{--            ['text' => $plan->student->first_name . ' ' . $plan->student->surname, 'url' => '#'],--}}
{{--        ],--}}
{{--        'headerMessage' => 'Detailed view of student attendance improvement plan',--}}
{{--        'iconToDisplay' => 'fas fa-chart-line',--}}
{{--    ])--}}


{{--    <div class="row">--}}
{{--      <!-- Plan Overview -->--}}
{{--      <div class="col-lg-8">--}}
{{--        <div class="card mb-4">--}}
{{--          <div class="card-header d-flex justify-content-between align-items-center">--}}
{{--            <h5 class="mb-0">Plan Overview</h5>--}}
{{--            <div class="d-flex gap-2">--}}
{{--              <span class="badge {{ $plan->status_badge }}">{{ ucfirst($plan->status) }}</span>--}}
{{--              <span class="badge {{ $plan->priority_badge }}">{{ ucfirst($plan->priority_level) }} Priority</span>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <div class="row">--}}
{{--              <div class="col-md-6">--}}
{{--                <table class="table table-borderless">--}}
{{--                  <tr>--}}
{{--                    <th width="40%">Plan Type:</th>--}}
{{--                    <td>{{ ucfirst(str_replace('_', ' ', $plan->plan_type)) }}</td>--}}
{{--                  </tr>--}}
{{--                  <tr>--}}
{{--                    <th>Start Date:</th>--}}
{{--                    <td>{{ $plan->start_date->format('M d, Y') }}</td>--}}
{{--                  </tr>--}}
{{--                  <tr>--}}
{{--                    <th>End Date:</th>--}}
{{--                    <td>{{ $plan->end_date ? $plan->end_date->format('M d, Y') : 'Ongoing' }}</td>--}}
{{--                  </tr>--}}
{{--                  <tr>--}}
{{--                    <th>Created By:</th>--}}
{{--                    <td>{{ $plan->createdBy->name }}</td>--}}
{{--                  </tr>--}}
{{--                </table>--}}
{{--              </div>--}}
{{--              <div class="col-md-6">--}}
{{--                <table class="table table-borderless">--}}
{{--                  <tr>--}}
{{--                    <th width="40%">Current Rate:</th>--}}
{{--                    <td><strong class="text-primary">{{ $plan->getCurrentAttendanceRate() }}%</strong></td>--}}
{{--                  </tr>--}}
{{--                  <tr>--}}
{{--                    <th>Target Rate:</th>--}}
{{--                    <td><strong class="text-success">{{ $plan->target_attendance_rate }}%</strong></td>--}}
{{--                  </tr>--}}
{{--                  <tr>--}}
{{--                    <th>Improvement:</th>--}}
{{--                    <td>--}}
{{--                      @php $improvement = $plan->getCurrentAttendanceRate() - $plan->current_attendance_rate; @endphp--}}
{{--                      <strong class="text-{{ $improvement >= 0 ? 'success' : 'danger' }}">--}}
{{--                        {{ $improvement >= 0 ? '+' : '' }}{{ round($improvement, 1) }}%--}}
{{--                      </strong>--}}
{{--                    </td>--}}
{{--                  </tr>--}}
{{--                  <tr>--}}
{{--                    <th>Next Review:</th>--}}
{{--                    <td>--}}
{{--                      {{ $plan->next_review_date ? $plan->next_review_date->format('M d, Y') : 'Not scheduled' }}--}}
{{--                      @if($plan->next_review_date && $plan->next_review_date->isPast())--}}
{{--                        <span class="badge bg-danger ms-2">Overdue</span>--}}
{{--                      @endif--}}
{{--                    </td>--}}
{{--                  </tr>--}}
{{--                </table>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Progress Chart -->--}}
{{--        <div class="card mb-4">--}}
{{--          <div class="card-header">--}}
{{--            <h5 class="mb-0">Attendance Progress</h5>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <div id="attendanceChart"></div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Check-in History -->--}}
{{--        <div class="card mb-4">--}}
{{--          <div class="card-header d-flex justify-content-between align-items-center">--}}
{{--            <h5 class="mb-0">Recent Check-ins</h5>--}}
{{--            <a href="{{ route('attendance.plans.check-in', $plan->id) }}" class="btn btn-primary btn-sm">--}}
{{--              <i class="bx bx-plus"></i> New Check-in--}}
{{--            </a>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            @if($plan->checkIns->count() > 0)--}}
{{--              <div class="table-responsive">--}}
{{--                <table class="table table-hover">--}}
{{--                  <thead>--}}
{{--                  <tr>--}}
{{--                    <th>Date</th>--}}
{{--                    <th>Status</th>--}}
{{--                    <th>Time</th>--}}
{{--                    <th>Follow-up</th>--}}
{{--                    <th>Notes</th>--}}
{{--                    <th>Checked By</th>--}}
{{--                  </tr>--}}
{{--                  </thead>--}}
{{--                  <tbody>--}}
{{--                  @foreach($plan->checkIns->take(10) as $checkIn)--}}
{{--                    <tr>--}}
{{--                      <td>{{ $checkIn->check_in_date->format('M d, Y') }}</td>--}}
{{--                      <td>--}}
{{--                                        <span class="badge {{ $checkIn->status_badge }}">--}}
{{--                                            {{ ucfirst($checkIn->status) }}--}}
{{--                                        </span>--}}
{{--                      </td>--}}
{{--                      <td>--}}
{{--                        {{ $checkIn->check_in_time ? $checkIn->check_in_time->format('h:i A') : '-' }}--}}
{{--                      </td>--}}
{{--                      <td>--}}
{{--                        {{ $checkIn->follow_up_action !== 'none' ? ucfirst(str_replace('_', ' ', $checkIn->follow_up_action)) : 'None' }}--}}
{{--                      </td>--}}
{{--                      <td>--}}
{{--                        {{ Str::limit($checkIn->notes ?: ($checkIn->reason_for_absence ?: '-'), 30) }}--}}
{{--                      </td>--}}
{{--                      <td>{{ $checkIn->checkedBy->name }}</td>--}}
{{--                    </tr>--}}
{{--                  @endforeach--}}
{{--                  </tbody>--}}
{{--                </table>--}}
{{--              </div>--}}
{{--            @else--}}
{{--              <div class="text-center py-4">--}}
{{--                <i class="bx bx-calendar-x display-4 text-muted"></i>--}}
{{--                <p class="text-muted mt-2">No check-ins recorded yet</p>--}}
{{--              </div>--}}
{{--            @endif--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Issues and Strategies -->--}}
{{--        <div class="card">--}}
{{--          <div class="card-header">--}}
{{--            <h5 class="mb-0">Plan Details</h5>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <div class="row">--}}
{{--              <div class="col-md-6">--}}
{{--                <h6>Issues Identified</h6>--}}
{{--                <p>{{ $plan->issues_identified }}</p>--}}

{{--                @if($plan->strategies && count($plan->strategies) > 0)--}}
{{--                  <h6 class="mt-4">Improvement Strategies</h6>--}}
{{--                  <ul class="list-unstyled">--}}
{{--                    @foreach($plan->strategies as $strategy)--}}
{{--                      <li><i class="bx bx-check text-success me-2"></i>{{ $strategy }}</li>--}}
{{--                    @endforeach--}}
{{--                  </ul>--}}
{{--                @endif--}}
{{--              </div>--}}
{{--              <div class="col-md-6">--}}
{{--                @if($plan->support_required && count($plan->support_required) > 0)--}}
{{--                  <h6>Support Required</h6>--}}
{{--                  <ul class="list-unstyled">--}}
{{--                    @foreach($plan->support_required as $support)--}}
{{--                      <li><i class="bx bx-support text-info me-2"></i>{{ $support }}</li>--}}
{{--                    @endforeach--}}
{{--                  </ul>--}}
{{--                @endif--}}

{{--                @if($plan->progress_notes)--}}
{{--                  <h6 class="mt-4">Progress Notes</h6>--}}
{{--                  <p>{{ $plan->progress_notes }}</p>--}}
{{--                @endif--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Sidebar -->--}}
{{--      <div class="col-lg-4">--}}
{{--        <!-- Student Info -->--}}
{{--        <div class="card mb-4">--}}
{{--          <div class="card-header">--}}
{{--            <h6 class="mb-0">Student Information</h6>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <div class="d-flex align-items-center mb-3">--}}
{{--              <div class="avatar avatar-lg me-3">--}}
{{--                            <span class="avatar-initial rounded-circle bg-label-primary">--}}
{{--                                {{ substr($plan->student->first_name, 0, 1) }}{{ substr($plan->student->surname, 0, 1) }}--}}
{{--                            </span>--}}
{{--              </div>--}}
{{--              <div>--}}
{{--                <h6 class="mb-0">{{ $plan->student->first_name }} {{ $plan->student->surname }}</h6>--}}
{{--                <small class="text-muted">{{ $plan->student->class->level_name ?? '' }}--}}
{{--                  - {{ $plan->student->class->name ?? '' }}</small>--}}
{{--              </div>--}}
{{--            </div>--}}

{{--            <div class="mb-2">--}}
{{--              <strong>Parent/Guardian:</strong><br>--}}
{{--              {{ $plan->student->parent_guardian ?? 'Not specified' }}--}}
{{--            </div>--}}
{{--            <div class="mb-2">--}}
{{--              <strong>Contact:</strong><br>--}}
{{--              {{ $plan->student->parent_guardian_contact ?? 'Not specified' }}--}}
{{--            </div>--}}
{{--            <div class="mb-2">--}}
{{--              <strong>Student Code:</strong><br>--}}
{{--              {{ $plan->student->student_code }}--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Quick Actions -->--}}
{{--        <div class="card mb-4">--}}
{{--          <div class="card-header">--}}
{{--            <h6 class="mb-0">Quick Actions</h6>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            @if($plan->status === 'active')--}}
{{--              <a href="{{ route('attendance.plans.check-in', $plan->id) }}" class="btn btn-primary w-100 mb-2">--}}
{{--                <i class="bx bx-calendar-check me-2"></i>Daily Check-in--}}
{{--              </a>--}}
{{--              <button class="btn btn-outline-info w-100 mb-2" onclick="updateProgress()">--}}
{{--                <i class="bx bx-edit me-2"></i>Update Progress--}}
{{--              </button>--}}
{{--              <button class="btn btn-outline-warning w-100 mb-2" onclick="pausePlan()">--}}
{{--                <i class="bx bx-pause me-2"></i>Pause Plan--}}
{{--              </button>--}}
{{--              <button class="btn btn-outline-success w-100 mb-2" onclick="completePlan()">--}}
{{--                <i class="bx bx-check me-2"></i>Mark Complete--}}
{{--              </button>--}}
{{--            @endif--}}

{{--            <a href="{{ route('students.contact', $plan->student_id) }}" class="btn btn-outline-secondary w-100 mb-2">--}}
{{--              <i class="bx bx-phone me-2"></i>Contact Parent--}}
{{--            </a>--}}
{{--            <a href="{{ route('students.show', $plan->student_id) }}" class="btn btn-outline-primary w-100">--}}
{{--              <i class="bx bx-user me-2"></i>View Student--}}
{{--            </a>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Plan Statistics -->--}}
{{--        <div class="card">--}}
{{--          <div class="card-header">--}}
{{--            <h6 class="mb-0">Plan Statistics</h6>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            @php--}}
{{--              $stats = $plan->getStatistics();--}}
{{--            @endphp--}}

{{--            <div class="d-flex justify-content-between mb-2">--}}
{{--              <span>Total Check-ins:</span>--}}
{{--              <strong>{{ $stats['total_checkins'] }}</strong>--}}
{{--            </div>--}}
{{--            <div class="d-flex justify-content-between mb-2">--}}
{{--              <span>Present Days:</span>--}}
{{--              <strong class="text-success">{{ $stats['present_days'] }}</strong>--}}
{{--            </div>--}}
{{--            <div class="d-flex justify-content-between mb-2">--}}
{{--              <span>Absent Days:</span>--}}
{{--              <strong class="text-danger">{{ $stats['absent_days'] }}</strong>--}}
{{--            </div>--}}
{{--            <div class="d-flex justify-content-between mb-2">--}}
{{--              <span>Late Arrivals:</span>--}}
{{--              <strong class="text-warning">{{ $stats['late_days'] }}</strong>--}}
{{--            </div>--}}
{{--            <hr>--}}
{{--            <div class="d-flex justify-content-between">--}}
{{--              <span>Current Rate:</span>--}}
{{--              <strong class="text-primary">{{ $stats['current_rate'] }}%</strong>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </div>--}}

{{--  @push('scripts')--}}
{{--    <script>--}}
{{--      $(document).ready(function() {--}}
{{--        initializeAttendanceChart();--}}

{{--        function initializeAttendanceChart() {--}}
{{--          const chartData = @json($plan->getChartData());--}}

{{--          const options = {--}}
{{--            series: [{--}}
{{--              name: 'Attendance Rate',--}}
{{--              data: chartData.rates--}}
{{--            }],--}}
{{--            chart: {--}}
{{--              height: 350,--}}
{{--              type: 'line',--}}
{{--              toolbar: { show: false }--}}
{{--            },--}}
{{--            colors: ['#696cff'],--}}
{{--            dataLabels: { enabled: false },--}}
{{--            stroke: {--}}
{{--              curve: 'smooth',--}}
{{--              width: 3--}}
{{--            },--}}
{{--            xaxis: {--}}
{{--              categories: chartData.dates,--}}
{{--              title: { text: 'Date' }--}}
{{--            },--}}
{{--            yaxis: {--}}
{{--              title: { text: 'Attendance Rate (%)' },--}}
{{--              min: 0,--}}
{{--              max: 100--}}
{{--            },--}}
{{--            markers: {--}}
{{--              size: 5,--}}
{{--              colors: ['#696cff']--}}
{{--            },--}}
{{--            annotations: {--}}
{{--              yaxis: [{--}}
{{--                y: {{ $plan->target_attendance_rate }},--}}
{{--                borderColor: '#71dd37',--}}
{{--                label: {--}}
{{--                  text: 'Target: {{ $plan->target_attendance_rate }}%',--}}
{{--                  style: {--}}
{{--                    color: '#fff',--}}
{{--                    background: '#71dd37'--}}
{{--                  }--}}
{{--                }--}}
{{--              }]--}}
{{--            }--}}
{{--          };--}}

{{--          const chart = new ApexCharts(document.querySelector('#attendanceChart'), options);--}}
{{--          chart.render();--}}
{{--        }--}}

{{--        window.updateProgress = function() {--}}
{{--          $('#updateProgressModal').modal('show');--}}
{{--        };--}}

{{--        window.pausePlan = function() {--}}
{{--            changeStatus('paused');--}}
{{--          }--}}
{{--        };--}}

{{--        window.completePlan = function() {--}}
{{--            changeStatus('completed');--}}
{{--          }--}}
{{--        };--}}

{{--        function changeStatus(status) {--}}
{{--          $.ajax({--}}
{{--            url: '{{ route("attendance.plans.change-status", $plan->id) }}',--}}
{{--            method: 'PUT',--}}
{{--            data: {--}}
{{--              status: status,--}}
{{--              _token: '{{ csrf_token() }}'--}}
{{--            },--}}
{{--            success: function(response) {--}}
{{--              if (response.success) {--}}
{{--                location.reload();--}}
{{--              } else {--}}
{{--              }--}}
{{--            },--}}
{{--            error: function() {--}}
{{--            }--}}
{{--          });--}}
{{--        }--}}
{{--      });--}}
{{--    </script>--}}
{{--  @endpush--}}
{{--@endsection--}}


@extends('layouts/contentNavbarLayout')

@section('title', 'Attendance Plan Details - ' . $plan->student->first_name . ' ' . $plan->student->surname)

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       PLAN DETAILS - MODERN DESIGN SYSTEM
       ============================================ */

    :root {
      --pld-primary: #3b5bdb;
      --pld-primary-light: #4c6ef5;
      --pld-primary-soft: rgba(59, 91, 219, 0.08);
      --pld-primary-glow: rgba(59, 91, 219, 0.15);
      --pld-success: #12b886;
      --pld-success-soft: rgba(18, 184, 134, 0.1);
      --pld-danger: #fa5252;
      --pld-danger-soft: rgba(250, 82, 82, 0.1);
      --pld-warning: #fab005;
      --pld-warning-soft: rgba(250, 176, 5, 0.1);
      --pld-info: #228be6;
      --pld-info-soft: rgba(34, 139, 230, 0.1);
      --pld-purple: #7950f2;
      --pld-purple-soft: rgba(121, 80, 242, 0.1);
      --pld-surface: #ffffff;
      --pld-surface-secondary: #f8f9fa;
      --pld-surface-tertiary: #f1f3f5;
      --pld-border: #e9ecef;
      --pld-border-light: #f1f3f5;
      --pld-text-primary: #212529;
      --pld-text-secondary: #495057;
      --pld-text-muted: #868e96;
      --pld-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --pld-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --pld-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --pld-shadow-focus: 0 0 0 3px var(--pld-primary-glow);
      --pld-radius-sm: 8px;
      --pld-radius-md: 12px;
      --pld-radius-lg: 16px;
      --pld-transition: all 0.2s ease;
    }

    /* Page Header */
    .pld-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .pld-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .pld-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--pld-purple-soft);
      border-radius: var(--pld-radius-md);
      color: var(--pld-purple);
      font-size: 1.6rem;
    }

    .pld-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--pld-text-primary);
      margin: 0;
    }

    .pld-page-subtitle {
      font-size: 0.9rem;
      color: var(--pld-text-muted);
      margin: 4px 0 0 0;
    }

    .pld-header-badges {
      display: flex;
      gap: 8px;
      margin-top: 8px;
    }

    .pld-header-actions {
      display: flex;
      gap: 10px;
    }

    .pld-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--pld-radius-sm);
      cursor: pointer;
      transition: var(--pld-transition);
      text-decoration: none;
    }

    .pld-btn-primary {
      color: white;
      background: var(--pld-primary);
    }

    .pld-btn-primary:hover {
      background: var(--pld-primary-light);
      color: white;
    }

    .pld-btn-secondary {
      color: var(--pld-text-secondary);
      background: var(--pld-surface);
      border: 1px solid var(--pld-border);
    }

    .pld-btn-secondary:hover {
      background: var(--pld-surface-secondary);
      color: var(--pld-text-primary);
    }

    .pld-btn-sm {
      padding: 8px 14px;
      font-size: 0.8rem;
    }

    /* Badge */
    .pld-badge {
      display: inline-flex;
      align-items: center;
      padding: 5px 12px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
      text-transform: capitalize;
    }

    .pld-badge.success {
      background: var(--pld-success-soft);
      color: var(--pld-success);
    }

    .pld-badge.warning {
      background: var(--pld-warning-soft);
      color: var(--pld-warning);
    }

    .pld-badge.danger {
      background: var(--pld-danger-soft);
      color: var(--pld-danger);
    }

    .pld-badge.info {
      background: var(--pld-info-soft);
      color: var(--pld-info);
    }

    .pld-badge.secondary {
      background: var(--pld-surface-tertiary);
      color: var(--pld-text-muted);
    }

    /* Main Layout */
    .pld-main-grid {
      display: grid;
      grid-template-columns: 1fr 360px;
      gap: 24px;
    }

    @media (max-width: 1199px) {
      .pld-main-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Card */
    .pld-card {
      background: var(--pld-surface);
      border: 1px solid var(--pld-border);
      border-radius: var(--pld-radius-lg);
      margin-bottom: 20px;
    }

    .pld-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--pld-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .pld-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--pld-text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }

    .pld-card-title i {
      color: var(--pld-text-muted);
    }

    .pld-card-body {
      padding: 24px;
    }

    /* Overview Grid */
    .pld-overview-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
    }

    @media (max-width: 767px) {
      .pld-overview-grid {
        grid-template-columns: 1fr;
      }
    }

    .pld-info-row {
      display: flex;
      justify-content: space-between;
      padding: 12px 0;
      border-bottom: 1px solid var(--pld-border-light);
    }

    .pld-info-row:last-child {
      border-bottom: none;
    }

    .pld-info-label {
      font-size: 0.875rem;
      color: var(--pld-text-muted);
    }

    .pld-info-value {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--pld-text-primary);
    }

    .pld-info-value.primary {
      color: var(--pld-primary);
    }

    .pld-info-value.success {
      color: var(--pld-success);
    }

    .pld-info-value.danger {
      color: var(--pld-danger);
    }

    /* Chart Container */
    .pld-chart-container {
      min-height: 300px;
    }

    /* Table */
    .pld-table {
      width: 100%;
      border-collapse: collapse;
    }

    .pld-table thead th {
      padding: 12px 16px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--pld-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      text-align: left;
      border-bottom: 1px solid var(--pld-border);
      background: var(--pld-surface-secondary);
    }

    .pld-table tbody td {
      padding: 14px 16px;
      font-size: 0.85rem;
      color: var(--pld-text-primary);
      border-bottom: 1px solid var(--pld-border-light);
    }

    .pld-table tbody tr:hover {
      background: var(--pld-surface-secondary);
    }

    /* Details Section */
    .pld-details-section {
      margin-bottom: 20px;
    }

    .pld-details-section:last-child {
      margin-bottom: 0;
    }

    .pld-details-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--pld-text-primary);
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .pld-details-text {
      font-size: 0.875rem;
      color: var(--pld-text-secondary);
      line-height: 1.6;
    }

    .pld-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .pld-list li {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      font-size: 0.875rem;
      color: var(--pld-text-secondary);
      padding: 8px 0;
    }

    .pld-list li i {
      color: var(--pld-success);
      margin-top: 2px;
    }

    .pld-list li i.info-icon {
      color: var(--pld-info);
    }

    /* Empty State */
    .pld-empty {
      text-align: center;
      padding: 40px 20px;
    }

    .pld-empty i {
      font-size: 3rem;
      color: var(--pld-border);
      margin-bottom: 12px;
    }

    .pld-empty-text {
      font-size: 0.9rem;
      color: var(--pld-text-muted);
    }

    /* Sidebar Cards */
    .pld-sidebar-card {
      background: var(--pld-surface);
      border: 1px solid var(--pld-border);
      border-radius: var(--pld-radius-md);
      margin-bottom: 16px;
    }

    .pld-sidebar-card:last-child {
      margin-bottom: 0;
    }

    .pld-sidebar-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--pld-border);
    }

    .pld-sidebar-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--pld-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .pld-sidebar-title i {
      color: var(--pld-text-muted);
    }

    .pld-sidebar-body {
      padding: 20px;
    }

    /* Student Info */
    .pld-student-info {
      display: flex;
      align-items: center;
      gap: 14px;
      margin-bottom: 20px;
      padding-bottom: 20px;
      border-bottom: 1px solid var(--pld-border-light);
    }

    .pld-student-avatar {
      width: 56px;
      height: 56px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 1.1rem;
      font-weight: 700;
      background: var(--pld-primary-soft);
      color: var(--pld-primary);
    }

    .pld-student-name {
      font-size: 1rem;
      font-weight: 600;
      color: var(--pld-text-primary);
      margin-bottom: 4px;
    }

    .pld-student-class {
      font-size: 0.8rem;
      color: var(--pld-text-muted);
    }

    .pld-contact-item {
      margin-bottom: 12px;
    }

    .pld-contact-item:last-child {
      margin-bottom: 0;
    }

    .pld-contact-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--pld-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 4px;
    }

    .pld-contact-value {
      font-size: 0.875rem;
      color: var(--pld-text-primary);
    }

    /* Action Buttons */
    .pld-action-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      width: 100%;
      padding: 12px 16px;
      font-size: 0.875rem;
      font-weight: 500;
      border-radius: var(--pld-radius-sm);
      cursor: pointer;
      transition: var(--pld-transition);
      text-decoration: none;
      margin-bottom: 10px;
    }

    .pld-action-btn:last-child {
      margin-bottom: 0;
    }

    .pld-action-btn.primary {
      color: white;
      background: var(--pld-primary);
      border: none;
    }

    .pld-action-btn.primary:hover {
      background: var(--pld-primary-light);
      color: white;
    }

    .pld-action-btn.outline-info {
      color: var(--pld-info);
      background: transparent;
      border: 1px solid var(--pld-info);
    }

    .pld-action-btn.outline-info:hover {
      background: var(--pld-info);
      color: white;
    }

    .pld-action-btn.outline-warning {
      color: var(--pld-warning);
      background: transparent;
      border: 1px solid var(--pld-warning);
    }

    .pld-action-btn.outline-warning:hover {
      background: var(--pld-warning);
      color: white;
    }

    .pld-action-btn.outline-success {
      color: var(--pld-success);
      background: transparent;
      border: 1px solid var(--pld-success);
    }

    .pld-action-btn.outline-success:hover {
      background: var(--pld-success);
      color: white;
    }

    .pld-action-btn.outline-secondary {
      color: var(--pld-text-secondary);
      background: transparent;
      border: 1px solid var(--pld-border);
    }

    .pld-action-btn.outline-secondary:hover {
      background: var(--pld-surface-secondary);
      border-color: var(--pld-text-muted);
    }

    /* Stats List */
    .pld-stat-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px solid var(--pld-border-light);
    }

    .pld-stat-row:last-child {
      border-bottom: none;
    }

    .pld-stat-label {
      font-size: 0.85rem;
      color: var(--pld-text-secondary);
    }

    .pld-stat-value {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--pld-text-primary);
    }

    .pld-stat-value.success {
      color: var(--pld-success);
    }

    .pld-stat-value.danger {
      color: var(--pld-danger);
    }

    .pld-stat-value.warning {
      color: var(--pld-warning);
    }

    .pld-stat-value.primary {
      color: var(--pld-primary);
    }

    .pld-stat-divider {
      height: 1px;
      background: var(--pld-border);
      margin: 10px 0;
    }

    /* Responsive */
    @media (max-width: 767px) {
      .pld-page-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    /* Kit bridge: inside the SP kit the --pld-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --pld-border: var(--tk-border);
      --pld-border-light: var(--tk-border);
      --pld-danger: var(--tk-bad);
      --pld-danger-soft: var(--tk-bad-soft);
      --pld-primary: var(--tk-primary);
      --pld-primary-glow: var(--tk-primary-soft);
      --pld-primary-light: var(--tk-primary-strong);
      --pld-primary-soft: var(--tk-primary-soft);
      --pld-radius-md: var(--tk-radius);
      --pld-success: var(--tk-ok);
      --pld-success-soft: var(--tk-ok-soft);
      --pld-surface: var(--tk-surface);
      --pld-surface-secondary: var(--tk-surface-2);
      --pld-surface-tertiary: var(--tk-surface-2);
      --pld-text-muted: var(--tk-ink-3);
      --pld-text-primary: var(--tk-ink);
      --pld-text-secondary: var(--tk-ink-2);
      --pld-warning: var(--tk-warn);
      --pld-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --pld-info: #93c5fd;
      --pld-info-soft: rgba(59, 130, 246, .14);
      --pld-purple: #c4b5fd;
      --pld-purple-soft: rgba(139, 92, 246, .14);
      --pld-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --pld-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --pld-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --pld-shadow-sm: none;
    }
        @media (max-width: 767.98px) {
      .pld-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Attendance Plan Details',
        'breadcrumbs' => [
            ['text' => 'Attendance', 'url' => route('attendance.index')],
            ['text' => 'Plans', 'url' => route('attendance.plans.index')],
            ['text' => $plan->student->first_name . ' ' . $plan->student->surname, 'url' => '#'],
        ],
        'headerMessage' => 'Detailed view of student attendance improvement plan',
        'iconToDisplay' => 'fas fa-chart-line',
    ])


    @php
      $improvement = $plan->getCurrentAttendanceRate() - $plan->current_attendance_rate;
      $stats = $plan->getStatistics();
      $statusClass = ['active' => 'success', 'completed' => 'info', 'paused' => 'warning', 'cancelled' => 'secondary'][$plan->status] ?? 'secondary';
      $priorityClass = ['critical' => 'danger', 'high' => 'warning', 'medium' => 'info', 'low' => 'success'][$plan->priority_level] ?? 'secondary';
    @endphp

      <!-- Page Header -->
    <div class="pld-page-header">
      <div class="pld-page-title-section">
        <div class="pld-page-icon">
          <i class="bx bx-target-lock"></i>
        </div>
        <div>
          <h1 class="pld-page-title">{{ $plan->student->first_name }} {{ $plan->student->surname }}</h1>
          <p class="pld-page-subtitle">{{ ucfirst(str_replace('_', ' ', $plan->plan_type)) }} Plan</p>
          <div class="pld-header-badges">
            <span class="pld-badge {{ $statusClass }}">{{ ucfirst($plan->status) }}</span>
            <span class="pld-badge {{ $priorityClass }}">{{ ucfirst($plan->priority_level) }} Priority</span>
          </div>
        </div>
      </div>
      <div class="pld-header-actions">
        <a href="{{ route('attendance.plans.index') }}" class="sp-button sp-quiet">
          <i class="bx bx-arrow-back"></i>
          Back to Plans
        </a>
        @if($plan->status === 'active')
          <a href="{{ route('attendance.plans.check-in', $plan->id) }}" class="sp-button sp-go">
            <i class="bx bx-calendar-check"></i>
            Check-in
          </a>
        @endif
      </div>
    </div>

    <!-- Main Grid -->
    <div class="pld-main-grid">
      <!-- Main Content -->
      <div class="pld-main-content">
        <!-- Plan Overview -->
        <div class="pld-card">
          <div class="pld-card-header">
            <h3 class="pld-card-title">
              <i class="bx bx-info-circle"></i>
              Plan Overview
            </h3>
          </div>
          <div class="pld-card-body">
            <div class="pld-overview-grid">
              <div>
                <div class="pld-info-row">
                  <span class="pld-info-label">Plan Type</span>
                  <span class="pld-info-value">{{ ucfirst(str_replace('_', ' ', $plan->plan_type)) }}</span>
                </div>
                <div class="pld-info-row">
                  <span class="pld-info-label">Start Date</span>
                  <span class="pld-info-value">{{ $plan->start_date->format('M d, Y') }}</span>
                </div>
                <div class="pld-info-row">
                  <span class="pld-info-label">End Date</span>
                  <span
                    class="pld-info-value">{{ $plan->end_date ? $plan->end_date->format('M d, Y') : 'Ongoing' }}</span>
                </div>
                <div class="pld-info-row">
                  <span class="pld-info-label">Created By</span>
                  <span class="pld-info-value">{{ $plan->createdBy->name }}</span>
                </div>
              </div>
              <div>
                <div class="pld-info-row">
                  <span class="pld-info-label">Current Rate</span>
                  <span class="pld-info-value primary">{{ $plan->getCurrentAttendanceRate() }}%</span>
                </div>
                <div class="pld-info-row">
                  <span class="pld-info-label">Target Rate</span>
                  <span class="pld-info-value success">{{ $plan->target_attendance_rate }}%</span>
                </div>
                <div class="pld-info-row">
                  <span class="pld-info-label">Improvement</span>
                  <span class="pld-info-value {{ $improvement >= 0 ? 'success' : 'danger' }}">
                    {{ $improvement >= 0 ? '+' : '' }}{{ round($improvement, 1) }}%
                  </span>
                </div>
                <div class="pld-info-row">
                  <span class="pld-info-label">Next Review</span>
                  <span class="pld-info-value">
                    {{ $plan->next_review_date ? $plan->next_review_date->format('M d, Y') : 'Not scheduled' }}
                    @if($plan->next_review_date && $plan->next_review_date->isPast())
                      <span class="pld-badge danger" style="margin-left: 8px;">Overdue</span>
                    @endif
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Progress Chart -->
        <div class="pld-card">
          <div class="pld-card-header">
            <h3 class="pld-card-title">
              <i class="bx bx-line-chart"></i>
              Attendance Progress
            </h3>
          </div>
          <div class="pld-card-body">
            <div id="attendanceChart" class="pld-chart-container"></div>
          </div>
        </div>

        <!-- Check-in History -->
        <div class="pld-card">
          <div class="pld-card-header">
            <h3 class="pld-card-title">
              <i class="bx bx-calendar"></i>
              Recent Check-ins
            </h3>
            @if($plan->status === 'active')
              <a href="{{ route('attendance.plans.check-in', $plan->id) }}" class="sp-button sp-go sp-sm">
                <i class="bx bx-plus"></i> New Check-in
              </a>
            @endif
          </div>
          <div class="pld-card-body" style="padding: 0;">
            @if($plan->checkIns->count() > 0)
              <div style="overflow-x: auto;">
                <table class="pld-table">
                  <thead>
                  <tr>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Time</th>
                    <th>Follow-up</th>
                    <th>Notes</th>
                    <th>Checked By</th>
                  </tr>
                  </thead>
                  <tbody>
                  @foreach($plan->checkIns->take(10) as $checkIn)
                    @php
                      $checkInStatusClass = ['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'][$checkIn->status] ?? 'secondary';
                    @endphp
                    <tr>
                      <td>{{ $checkIn->check_in_date->format('M d, Y') }}</td>
                      <td><span class="pld-badge {{ $checkInStatusClass }}">{{ ucfirst($checkIn->status) }}</span></td>
                      <td>{{ $checkIn->check_in_time ? $checkIn->check_in_time->format('h:i A') : '-' }}</td>
                      <td>{{ $checkIn->follow_up_action !== 'none' ? ucfirst(str_replace('_', ' ', $checkIn->follow_up_action)) : 'None' }}</td>
                      <td>{{ Str::limit($checkIn->notes ?: ($checkIn->reason_for_absence ?: '-'), 30) }}</td>
                      <td>{{ $checkIn->checkedBy->name }}</td>
                    </tr>
                  @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <div class="pld-empty">
                <i class="bx bx-calendar-x"></i>
                <p class="pld-empty-text">No check-ins recorded yet</p>
              </div>
            @endif
          </div>
        </div>

        <!-- Plan Details -->
        <div class="pld-card">
          <div class="pld-card-header">
            <h3 class="pld-card-title">
              <i class="bx bx-detail"></i>
              Plan Details
            </h3>
          </div>
          <div class="pld-card-body">
            <div class="pld-overview-grid">
              <div>
                <div class="pld-details-section">
                  <h4 class="pld-details-title"><i class="bx bx-error-circle"></i> Issues Identified</h4>
                  <p class="pld-details-text">{{ $plan->issues_identified ?: 'No issues documented.' }}</p>
                </div>

                @if($plan->strategies && count($plan->strategies) > 0)
                  <div class="pld-details-section">
                    <h4 class="pld-details-title"><i class="bx bx-bulb"></i> Improvement Strategies</h4>
                    <ul class="pld-list">
                      @foreach($plan->strategies as $strategy)
                        <li><i class="bx bx-check"></i> {{ $strategy }}</li>
                      @endforeach
                    </ul>
                  </div>
                @endif
              </div>
              <div>
                @if($plan->support_required && count($plan->support_required) > 0)
                  <div class="pld-details-section">
                    <h4 class="pld-details-title"><i class="bx bx-support"></i> Support Required</h4>
                    <ul class="pld-list">
                      @foreach($plan->support_required as $support)
                        <li><i class="bx bx-support info-icon"></i> {{ $support }}</li>
                      @endforeach
                    </ul>
                  </div>
                @endif

                @if($plan->progress_notes)
                  <div class="pld-details-section">
                    <h4 class="pld-details-title"><i class="bx bx-note"></i> Progress Notes</h4>
                    <p class="pld-details-text">{{ $plan->progress_notes }}</p>
                  </div>
                @endif
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Sidebar -->
      <div class="pld-sidebar">
        <!-- Student Info -->
        <div class="pld-sidebar-card">
          <div class="pld-sidebar-header">
            <h4 class="pld-sidebar-title">
              <i class="bx bx-user"></i>
              Student Information
            </h4>
          </div>
          <div class="pld-sidebar-body">
            <div class="pld-student-info">
              <div class="pld-student-avatar">
                {{ substr($plan->student->first_name, 0, 1) }}{{ substr($plan->student->surname, 0, 1) }}
              </div>
              <div>
                <div class="pld-student-name">{{ $plan->student->first_name }} {{ $plan->student->surname }}</div>
                <div class="pld-student-class">{{ $plan->student->class->level_name ?? '' }}
                  - {{ $plan->student->class->name ?? '' }}</div>
              </div>
            </div>
            <div class="pld-contact-item">
              <div class="pld-contact-label">Parent/Guardian</div>
              <div class="pld-contact-value">{{ $plan->student->parent_guardian ?? 'Not specified' }}</div>
            </div>
            <div class="pld-contact-item">
              <div class="pld-contact-label">Contact</div>
              <div class="pld-contact-value">{{ $plan->student->parent_guardian_contact ?? 'Not specified' }}</div>
            </div>
            <div class="pld-contact-item">
              <div class="pld-contact-label">Student Code</div>
              <div class="pld-contact-value">{{ $plan->student->student_code }}</div>
            </div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="pld-sidebar-card">
          <div class="pld-sidebar-header">
            <h4 class="pld-sidebar-title">
              <i class="bx bx-zap"></i>
              Quick Actions
            </h4>
          </div>
          <div class="pld-sidebar-body">
            @if($plan->status === 'active')
              <a href="{{ route('attendance.plans.check-in', $plan->id) }}" class="pld-action-btn primary">
                <i class="bx bx-calendar-check"></i> Daily Check-in
              </a>
              <button class="pld-action-btn outline-info" onclick="updateProgress()">
                <i class="bx bx-edit"></i> Update Progress
              </button>
              <button class="pld-action-btn outline-warning" onclick="pausePlan()">
                <i class="bx bx-pause"></i> Pause Plan
              </button>
              <button class="pld-action-btn outline-success" onclick="completePlan()">
                <i class="bx bx-check"></i> Mark Complete
              </button>
            @endif

            <a href="{{ route('students.contact', $plan->student_id) }}" class="pld-action-btn outline-secondary">
              <i class="bx bx-phone"></i> Contact Parent
            </a>
            <a href="{{ route('students.show', $plan->student_id) }}" class="pld-action-btn outline-secondary">
              <i class="bx bx-user"></i> View Student Profile
            </a>
          </div>
        </div>

        <!-- Plan Statistics -->
        <div class="pld-sidebar-card">
          <div class="pld-sidebar-header">
            <h4 class="pld-sidebar-title">
              <i class="bx bx-bar-chart-alt-2"></i>
              Plan Statistics
            </h4>
          </div>
          <div class="pld-sidebar-body">
            <div class="pld-stat-row">
              <span class="pld-stat-label">Total Check-ins</span>
              <span class="pld-stat-value">{{ $stats['total_checkins'] }}</span>
            </div>
            <div class="pld-stat-row">
              <span class="pld-stat-label">Present Days</span>
              <span class="pld-stat-value success">{{ $stats['present_days'] }}</span>
            </div>
            <div class="pld-stat-row">
              <span class="pld-stat-label">Absent Days</span>
              <span class="pld-stat-value danger">{{ $stats['absent_days'] }}</span>
            </div>
            <div class="pld-stat-row">
              <span class="pld-stat-label">Late Arrivals</span>
              <span class="pld-stat-value warning">{{ $stats['late_days'] }}</span>
            </div>
            <div class="pld-stat-divider"></div>
            <div class="pld-stat-row">
              <span class="pld-stat-label">Current Rate</span>
              <span class="pld-stat-value primary">{{ $stats['current_rate'] }}%</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

@endsection

@section('page-script')
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        initializeAttendanceChart();

        function initializeAttendanceChart() {
          const chartData = @json($plan->getChartData());

          const options = {
            series: [{
              name: 'Attendance Rate',
              data: chartData.rates.some(r => r !== null) ? chartData.rates : []
            }],
            chart: {
              height: 300,
              type: 'area',
              toolbar: { show: false },
              fontFamily: 'inherit'
            },
            noData: { text: 'No check-ins in the last 30 days yet' },
            colors: ['#3b5bdb'],
            dataLabels: { enabled: false },
            stroke: {
              curve: 'smooth',
              width: 2.5
            },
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
              categories: chartData.dates,
              labels: {
                style: {
                  colors: '#868e96',
                  fontSize: '12px'
                }
              }
            },
            yaxis: {
              min: 0,
              max: 100,
              labels: {
                style: {
                  colors: '#868e96',
                  fontSize: '12px'
                },
                formatter: function(val) {
                  return val === null || val === undefined ? '—' : Math.round(val) + '%';
                }
              }
            },
            markers: {
              size: 4,
              colors: ['#3b5bdb'],
              strokeColors: '#fff',
              strokeWidth: 2
            },
            annotations: {
              yaxis: [{
                y: {{ $plan->target_attendance_rate }},
                borderColor: '#12b886',
                label: {
                  text: 'Target: {{ $plan->target_attendance_rate }}%',
                  style: {
                    color: '#fff',
                    background: '#12b886',
                    fontSize: '11px',
                    fontWeight: 600
                  }
                }
              }]
            }
          };

          new ApexCharts(document.querySelector('#attendanceChart'), options).render();
        }

        window.updateProgress = function() {
          $('#updateProgressModal').modal('show');
        };

        window.pausePlan = async function() {
          changeStatus('paused');
        };

        window.completePlan = async function() {
          sendPlanUpdate('{{ route("attendance.plans.complete", $plan->id) }}', {}, 'complete the plan');
        };

        function changeStatus(status) {
          sendPlanUpdate('{{ route("attendance.plans.change-status", $plan->id) }}', { status: status }, 'change status');
        }

        function sendPlanUpdate(url, payload, what) {
          fetch(url, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
          })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                location.reload();
              } else {
              }
            })
            .catch(error => {
            });
        }
      });
    </script>
@endsection
