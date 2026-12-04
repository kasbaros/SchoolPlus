{{--@extends('layouts/contentNavbarLayout')--}}
{{--@section('title', 'Close Academic Year ' . $year)--}}
{{--@section('content')--}}
{{--  <div class="container-xxl flex-grow-1 container-p-y">--}}
{{--    <!-- Breadcrumb -->--}}
{{--    <nav aria-label="breadcrumb" class="bg-light p-3 rounded-3 mb-4">--}}
{{--      <ol class="breadcrumb mb-0">--}}
{{--        <li class="breadcrumb-item">--}}
{{--          <a href="{{ route('school-partials') }}" class="text-decoration-none">Home</a>--}}
{{--        </li>--}}
{{--        <li class="breadcrumb-item">--}}
{{--          <a href="{{ route('academic-years.index') }}" class="text-decoration-none">Academic Years</a>--}}
{{--        </li>--}}
{{--        <li class="breadcrumb-item active" aria-current="page">Close {{ $year }}</li>--}}
{{--      </ol>--}}
{{--    </nav>--}}

{{--    <!-- Page Header -->--}}
{{--    <div class="row mb-4">--}}
{{--      <div class="col-12">--}}
{{--        <div class="card bg-warning text-dark">--}}
{{--          <div class="card-body py-3">--}}
{{--            <div class="d-flex justify-content-between align-items-center">--}}
{{--              <div>--}}
{{--                <h3 class="fw-bold mb-1">Close Academic Year {{ $year }}</h3>--}}
{{--                <p class="mb-0">Review the summary and close the academic year</p>--}}
{{--              </div>--}}
{{--              <a href="{{ route('academic-years.index') }}" class="btn btn-dark btn-sm">--}}
{{--                <i class="bx bx-arrow-back me-1"></i>Back--}}
{{--              </a>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}

{{--    <!-- Flash Messages -->--}}

{{--    <div class="row g-4">--}}
{{--      <!-- Validation Issues -->--}}
{{--      <div class="col-12">--}}
{{--        @if(!$preview['can_close'])--}}
{{--          <div class="alert alert-danger">--}}
{{--            <h5 class="alert-heading">--}}
{{--              <i class="bx bx-error-circle me-2"></i>Cannot Close Year - Issues Found--}}
{{--            </h5>--}}
{{--            <p>The following issues must be resolved before closing this academic year:</p>--}}
{{--            <ul class="mb-0">--}}
{{--              @foreach($preview['issues'] as $issue)--}}
{{--                <li>{{ $issue }}</li>--}}
{{--              @endforeach--}}
{{--            </ul>--}}
{{--          </div>--}}
{{--        @else--}}
{{--          <div class="alert alert-success">--}}
{{--            <h5 class="alert-heading">--}}
{{--              <i class="bx bx-check-circle me-2"></i>Ready to Close--}}
{{--            </h5>--}}
{{--            <p class="mb-0">All validation checks passed. You can proceed to close this academic year.</p>--}}
{{--          </div>--}}
{{--        @endif--}}
{{--      </div>--}}

{{--      <!-- Warnings -->--}}
{{--      @if(!empty($preview['warnings']))--}}
{{--        <div class="col-12">--}}
{{--          <div class="alert alert-warning">--}}
{{--            <h5 class="alert-heading">--}}
{{--              <i class="bx bx-error-alt me-2"></i>Warnings (Non-blocking)--}}
{{--            </h5>--}}
{{--            <p>Please review the following before proceeding:</p>--}}
{{--            <ul class="mb-0">--}}
{{--              @foreach($preview['warnings'] as $warning)--}}
{{--                <li>{{ $warning }}</li>--}}
{{--              @endforeach--}}
{{--            </ul>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      @endif--}}

{{--      <!-- Summary Statistics -->--}}
{{--      <div class="col-12">--}}
{{--        <div class="card">--}}
{{--          <div class="card-header">--}}
{{--            <h5 class="mb-0"><i class="bx bx-bar-chart-alt-2 me-2"></i>Year Summary</h5>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <div class="row g-4">--}}
{{--              <!-- Students -->--}}
{{--              <div class="col-md-6 col-lg-3">--}}
{{--                <div class="card bg-label-primary h-100">--}}
{{--                  <div class="card-body text-center">--}}
{{--                    <i class="bx bx-group text-primary mb-2" style="font-size: 36px;"></i>--}}
{{--                    <h3 class="mb-1">{{ number_format($preview['summary']['total_students'] ?? 0) }}</h3>--}}
{{--                    <p class="mb-0 text-muted">Total Students</p>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <!-- Collection Rate -->--}}
{{--              <div class="col-md-6 col-lg-3">--}}
{{--                <div class="card bg-label-success h-100">--}}
{{--                  <div class="card-body text-center">--}}
{{--                    <i class="bx bx-trending-up text-success mb-2" style="font-size: 36px;"></i>--}}
{{--                    <h3 class="mb-1">{{ number_format($preview['summary']['collection_rate'] ?? 0, 1) }}%</h3>--}}
{{--                    <p class="mb-0 text-muted">Collection Rate</p>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <!-- Promoted -->--}}
{{--              <div class="col-md-6 col-lg-3">--}}
{{--                <div class="card bg-label-info h-100">--}}
{{--                  <div class="card-body text-center">--}}
{{--                    <i class="bx bx-up-arrow-circle text-info mb-2" style="font-size: 36px;"></i>--}}
{{--                    <h3 class="mb-1">{{ number_format($preview['summary']['students_promoted'] ?? 0) }}</h3>--}}
{{--                    <p class="mb-0 text-muted">Students Promoted</p>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <!-- Graduated -->--}}
{{--              <div class="col-md-6 col-lg-3">--}}
{{--                <div class="card bg-label-warning h-100">--}}
{{--                  <div class="card-body text-center">--}}
{{--                    <i class="bx bx-medal text-warning mb-2" style="font-size: 36px;"></i>--}}
{{--                    <h3 class="mb-1">{{ number_format($preview['summary']['students_graduated'] ?? 0) }}</h3>--}}
{{--                    <p class="mb-0 text-muted">Students Graduated</p>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}

{{--            <!-- Financial Summary -->--}}
{{--            <div class="row g-4 mt-3">--}}
{{--              <div class="col-md-4">--}}
{{--                <div class="border rounded p-3">--}}
{{--                  <small class="text-muted d-block mb-1">Fees Expected</small>--}}
{{--                  <h5 class="mb-0">{{ number_format($preview['summary']['total_fees_expected'] ?? 0) }} UGX</h5>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <div class="col-md-4">--}}
{{--                <div class="border rounded p-3">--}}
{{--                  <small class="text-muted d-block mb-1">Fees Collected</small>--}}
{{--                  <h5 class="mb-0 text-success">{{ number_format($preview['summary']['total_fees_paid'] ?? 0) }} UGX</h5>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <div class="col-md-4">--}}
{{--                <div class="border rounded p-3">--}}
{{--                  <small class="text-muted d-block mb-1">Outstanding Balance</small>--}}
{{--                  <h5 class="mb-0 text-danger">{{ number_format($preview['summary']['outstanding_balance'] ?? 0) }} UGX</h5>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Closure Form -->--}}
{{--      @if($preview['can_close'])--}}
{{--        <div class="col-12">--}}
{{--          <div class="card">--}}
{{--            <div class="card-header bg-danger text-white">--}}
{{--              <h5 class="mb-0 text-white"><i class="bx bx-lock-alt me-2"></i>Confirm Year Closure</h5>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <form action="{{ route('academic-years.close', $year) }}" method="POST" id="closureForm">--}}
{{--                @csrf--}}

{{--                <div class="alert alert-warning mb-4">--}}
{{--                  <h6 class="alert-heading"><i class="bx bx-error-circle me-2"></i>Important Notice</h6>--}}
{{--                  <p class="mb-2">By closing this academic year, you acknowledge that:</p>--}}
{{--                  <ul class="mb-0">--}}
{{--                    <li>All data from this year will become <strong>read-only</strong></li>--}}
{{--                    <li>No fees, payments, or student records can be modified for this year</li>--}}
{{--                    <li>This action can only be reversed by a system administrator</li>--}}
{{--                    <li>A permanent summary report will be generated</li>--}}
{{--                  </ul>--}}
{{--                </div>--}}

{{--                <div class="mb-4">--}}
{{--                  <label for="notes" class="form-label">Closure Notes (Optional)</label>--}}
{{--                  <textarea class="form-control"--}}
{{--                            id="notes"--}}
{{--                            name="notes"--}}
{{--                            rows="4"--}}
{{--                            placeholder="Add any notes or comments about this year's closure...">{{ old('notes') }}</textarea>--}}
{{--                  <small class="text-muted">These notes will be saved with the closure record.</small>--}}
{{--                </div>--}}

{{--                <div class="form-check mb-4">--}}
{{--                  <input class="form-check-input"--}}
{{--                         type="checkbox"--}}
{{--                         name="confirm"--}}
{{--                         id="confirmCheck"--}}
{{--                         value="1"--}}
{{--                         required>--}}
{{--                  <label class="form-check-label" for="confirmCheck">--}}
{{--                    I understand that closing this academic year will lock all data and this action cannot be easily reversed.--}}
{{--                    <span class="text-danger">*</span>--}}
{{--                  </label>--}}
{{--                </div>--}}

{{--                <div class="d-flex justify-content-between">--}}
{{--                  <a href="{{ route('academic-years.index') }}" class="btn btn-outline-secondary">--}}
{{--                    <i class="bx bx-x me-1"></i>Cancel--}}
{{--                  </a>--}}
{{--                  <button type="submit" class="btn btn-danger" id="submitBtn" disabled>--}}
{{--                    <i class="bx bx-lock-alt me-1"></i>Close Academic Year {{ $year }}--}}
{{--                  </button>--}}
{{--                </div>--}}
{{--              </form>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      @endif--}}
{{--    </div>--}}
{{--  </div>--}}

{{--  @push('scripts')--}}
{{--    <script>--}}
{{--      document.addEventListener('DOMContentLoaded', function() {--}}
{{--        const confirmCheck = document.getElementById('confirmCheck');--}}
{{--        const submitBtn = document.getElementById('submitBtn');--}}

{{--        if (confirmCheck && submitBtn) {--}}
{{--          confirmCheck.addEventListener('change', function() {--}}
{{--            submitBtn.disabled = !this.checked;--}}
{{--          });--}}

{{--          // Form submission confirmation--}}
{{--          document.getElementById('closureForm').addEventListener('submit', function(e) {--}}
{{--              e.preventDefault();--}}
{{--            }--}}
{{--          });--}}
{{--        }--}}
{{--      });--}}
{{--    </script>--}}
{{--  @endpush--}}
{{--@endsection--}}


@extends('layouts/contentNavbarLayout')
@section('title', 'Close Academic Year ' . $year)

@section('vendor-style')
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/styles/choices.min.css">
@endsection

@section('vendor-script')
  <script src="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/scripts/choices.min.js"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       CLOSE ACADEMIC YEAR - MATCHING DESIGN SYSTEM
       Consistent with ayd-* and ayl-* classes pattern
       ============================================ */

    :root {
      --cay-primary: #3b5bdb;
      --cay-primary-light: #4c6ef5;
      --cay-primary-soft: rgba(59, 91, 219, 0.08);
      --cay-success: #12b886;
      --cay-success-soft: rgba(18, 184, 134, 0.1);
      --cay-warning: #fab005;
      --cay-warning-soft: rgba(250, 176, 5, 0.1);
      --cay-warning-glow: rgba(250, 176, 5, 0.2);
      --cay-danger: #fa5252;
      --cay-danger-soft: rgba(250, 82, 82, 0.1);
      --cay-danger-glow: rgba(250, 82, 82, 0.2);
      --cay-info: #228be6;
      --cay-info-soft: rgba(34, 139, 230, 0.1);
      --cay-surface: #ffffff;
      --cay-surface-secondary: #f8f9fa;
      --cay-border: #e9ecef;
      --cay-border-light: #f1f3f5;
      --cay-text-primary: #212529;
      --cay-text-secondary: #495057;
      --cay-text-muted: #868e96;
      --cay-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --cay-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --cay-shadow-focus: 0 0 0 3px var(--cay-primary-glow);
      --cay-radius-sm: 8px;
      --cay-radius-md: 12px;
      --cay-radius-lg: 16px;
      --cay-transition: all 0.2s ease;
    }

    /* Page Header - Consistent with other views */
    .cay-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .cay-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .cay-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--cay-warning-soft);
      border-radius: var(--cay-radius-md);
      color: var(--cay-warning);
      font-size: 1.6rem;
    }

    .cay-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--cay-text-primary);
      margin: 0;
    }

    .cay-page-subtitle {
      font-size: 0.9rem;
      color: var(--cay-text-muted);
      margin: 4px 0 0 0;
    }

    /* Buttons - Consistent design */
    .cay-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--cay-radius-sm);
      cursor: pointer;
      transition: var(--cay-transition);
      text-decoration: none;
    }

    .cay-btn-primary {
      color: white;
      background: var(--cay-primary);
    }

    .cay-btn-primary:hover {
      background: var(--cay-primary-light);
      color: white;
    }

    .cay-btn-secondary {
      color: var(--cay-text-secondary);
      background: var(--cay-surface);
      border: 1px solid var(--cay-border);
    }

    .cay-btn-secondary:hover {
      background: var(--cay-surface-secondary);
      color: var(--cay-text-primary);
    }

    .cay-btn-danger {
      color: white;
      background: var(--cay-danger);
    }

    .cay-btn-danger:hover {
      background: #e03131;
      color: white;
    }

    .cay-btn-danger:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    .cay-btn-outline {
      background: transparent;
      border: 1px solid;
    }

    .cay-btn-outline.secondary {
      color: var(--cay-text-secondary);
      border-color: var(--cay-border);
    }

    .cay-btn-outline.secondary:hover {
      background: var(--cay-surface-secondary);
      color: var(--cay-text-primary);
    }

    /* Cards - Matching style */
    .cay-card {
      background: var(--cay-surface);
      border: 1px solid var(--cay-border);
      border-radius: var(--cay-radius-lg);
      margin-bottom: 20px;
    }

    .cay-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--cay-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .cay-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--cay-text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }

    .cay-card-title i {
      color: var(--cay-text-muted);
    }

    .cay-card-body {
      padding: 24px;
    }

    /* Status Alerts */
    .cay-alert {
      border: 1px solid;
      border-radius: var(--cay-radius-md);
      padding: 20px;
      margin-bottom: 20px;
    }

    .cay-alert-danger {
      background: var(--cay-danger-soft);
      border-color: var(--cay-danger);
    }

    .cay-alert-success {
      background: var(--cay-success-soft);
      border-color: var(--cay-success);
    }

    .cay-alert-warning {
      background: var(--cay-warning-soft);
      border-color: var(--cay-warning);
    }

    .cay-alert-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 12px;
    }

    .cay-alert-header i {
      font-size: 1.2rem;
    }

    .cay-alert-danger .cay-alert-header i {
      color: var(--cay-danger);
    }

    .cay-alert-success .cay-alert-header i {
      color: var(--cay-success);
    }

    .cay-alert-warning .cay-alert-header i {
      color: var(--cay-warning);
    }

    .cay-alert-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--cay-text-primary);
      margin: 0;
    }

    .cay-alert-content {
      font-size: 0.875rem;
      color: var(--cay-text-secondary);
    }

    .cay-alert-content ul {
      margin: 8px 0 0 20px;
      padding: 0;
    }

    .cay-alert-content li {
      margin-bottom: 4px;
    }

    /* Stats Grid */
    .cay-stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 16px;
      margin-bottom: 20px;
    }

    .cay-stat-card {
      background: var(--cay-surface);
      border: 1px solid var(--cay-border);
      border-radius: var(--cay-radius-md);
      padding: 20px;
      text-align: center;
    }

    .cay-stat-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 12px;
      border-radius: var(--cay-radius-sm);
      font-size: 1.5rem;
    }

    .cay-stat-icon.students {
      background: var(--cay-primary-soft);
      color: var(--cay-primary);
    }

    .cay-stat-icon.collection {
      background: var(--cay-success-soft);
      color: var(--cay-success);
    }

    .cay-stat-icon.promoted {
      background: var(--cay-info-soft);
      color: var(--cay-info);
    }

    .cay-stat-icon.retained {
      background: var(--cay-primary-soft);
      color: var(--cay-primary);
    }

    .cay-stat-icon.graduated {
      background: var(--cay-warning-soft);
      color: var(--cay-warning);
    }

    .cay-stat-value {
      font-size: 1.75rem;
      font-weight: 700;
      line-height: 1;
      margin-bottom: 4px;
    }

    .cay-stat-value.primary {
      color: var(--cay-primary);
    }

    .cay-stat-value.success {
      color: var(--cay-success);
    }

    .cay-stat-value.info {
      color: var(--cay-info);
    }

    .cay-stat-value.warning {
      color: var(--cay-warning);
    }

    .cay-stat-label {
      font-size: 0.8rem;
      color: var(--cay-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    /* Financial Summary */
    .cay-financial-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 16px;
      margin-top: 20px;
    }

    .cay-financial-card {
      padding: 16px;
      background: var(--cay-surface);
      border: 1px solid var(--cay-border);
      border-radius: var(--cay-radius-md);
      text-align: center;
    }

    .cay-financial-label {
      font-size: 0.8rem;
      color: var(--cay-text-muted);
      margin-bottom: 8px;
    }

    .cay-financial-value {
      font-size: 1.25rem;
      font-weight: 700;
      line-height: 1;
    }

    .cay-financial-value.expected {
      color: var(--cay-text-primary);
    }

    .cay-financial-value.collected {
      color: var(--cay-success);
    }

    .cay-financial-value.outstanding {
      color: var(--cay-danger);
    }

    /* Closure Form Card */
    .cay-closure-card {
      border-color: var(--cay-danger);
    }

    .cay-closure-card .cay-card-header {
      background: var(--cay-danger-soft);
      border-bottom-color: var(--cay-danger);
    }

    .cay-closure-card .cay-card-title {
      color: var(--cay-danger);
    }

    .cay-closure-card .cay-card-title i {
      color: var(--cay-danger);
    }

    /* Form Elements */
    .cay-form-group {
      margin-bottom: 20px;
    }

    .cay-form-group:last-child {
      margin-bottom: 0;
    }

    .cay-form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--cay-text-secondary);
      margin-bottom: 8px;
    }

    .cay-form-textarea {
      width: 100%;
      padding: 12px 14px;
      font-size: 0.875rem;
      color: var(--cay-text-primary);
      background: var(--cay-surface);
      border: 1px solid var(--cay-border);
      border-radius: var(--cay-radius-sm);
      transition: var(--cay-transition);
      min-height: 100px;
      resize: vertical;
    }

    .cay-form-textarea:focus {
      outline: none;
      border-color: var(--cay-primary);
      box-shadow: 0 0 0 3px var(--cay-primary-soft);
    }

    .cay-form-hint {
      font-size: 0.8rem;
      color: var(--cay-text-muted);
      margin-top: 6px;
    }

    /* Checkbox */
    .cay-form-check {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin-bottom: 20px;
    }

    .cay-form-check-input {
      margin-top: 4px;
      width: 18px;
      height: 18px;
      border: 2px solid var(--cay-border);
      border-radius: 4px;
      cursor: pointer;
    }

    .cay-form-check-input:checked {
      background-color: var(--cay-danger);
      border-color: var(--cay-danger);
    }

    .cay-form-check-label {
      font-size: 0.875rem;
      color: var(--cay-text-secondary);
      line-height: 1.5;
      flex: 1;
    }

    .cay-form-check-label .required {
      color: var(--cay-danger);
    }

    /* Form Actions */
    .cay-form-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-top: 20px;
      border-top: 1px solid var(--cay-border);
      margin-top: 20px;
    }

    /* Warning Notice */
    .cay-warning-notice {
      background: var(--cay-warning-soft);
      border: 1px solid var(--cay-warning);
      border-radius: var(--cay-radius-md);
      padding: 20px;
      margin-bottom: 20px;
    }

    .cay-warning-notice-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 12px;
    }

    .cay-warning-notice-header i {
      color: var(--cay-warning);
      font-size: 1.2rem;
    }

    .cay-warning-notice-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--cay-text-primary);
      margin: 0;
    }

    .cay-warning-notice-content {
      font-size: 0.875rem;
      color: var(--cay-text-secondary);
    }

    .cay-warning-notice-content ul {
      margin: 8px 0 0 20px;
      padding: 0;
    }

    .cay-warning-notice-content li {
      margin-bottom: 4px;
    }

    /* Back Button */
    .cay-back-button {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--cay-text-secondary);
      background: var(--cay-surface);
      border: 1px solid var(--cay-border);
      border-radius: var(--cay-radius-sm);
      text-decoration: none;
      transition: var(--cay-transition);
    }

    .cay-back-button:hover {
      background: var(--cay-surface-secondary);
      color: var(--cay-text-primary);
    }

    /* Responsive */
    @media (max-width: 767px) {
      .cay-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .cay-stats-grid {
        grid-template-columns: 1fr;
      }

      .cay-financial-grid {
        grid-template-columns: 1fr;
      }

      .cay-form-actions {
        flex-direction: column;
        gap: 12px;
      }

      .cay-form-actions > * {
        width: 100%;
        text-align: center;
      }
    }

    @media (max-width: 991px) {
      .cay-stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .cay-financial-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    /* Kit bridge: inside the SP kit the --cay-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --cay-border: var(--tk-border);
      --cay-border-light: var(--tk-border);
      --cay-danger: var(--tk-bad);
      --cay-danger-soft: var(--tk-bad-soft);
      --cay-primary: var(--tk-primary);
      --cay-primary-light: var(--tk-primary-strong);
      --cay-primary-soft: var(--tk-primary-soft);
      --cay-radius-md: var(--tk-radius);
      --cay-success: var(--tk-ok);
      --cay-success-soft: var(--tk-ok-soft);
      --cay-surface: var(--tk-surface);
      --cay-surface-secondary: var(--tk-surface-2);
      --cay-text-muted: var(--tk-ink-3);
      --cay-text-primary: var(--tk-ink);
      --cay-text-secondary: var(--tk-ink-2);
      --cay-warning: var(--tk-warn);
      --cay-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --cay-info: #93c5fd;
      --cay-info-soft: rgba(59, 130, 246, .14);
      --cay-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --cay-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --cay-shadow-sm: none;
    }
        @media (max-width: 767.98px) {
      .cay-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Close Academic Year ' . $year,
        'breadcrumbs' => [
            ['text' => 'Dashboard', 'url' => route('school-partials')],
            ['text' => 'Academic Years', 'url' => route('academic-years.index')],
            ['text' => $year, 'url' => route('academic-years.show', $year)],
            ['text' => 'Close', 'url' => '#'],
        ],
        'headerMessage' => 'Review validation results and close the academic year',
        'iconToDisplay' => 'fas fa-lock',
      'buttons' => [['text' => 'Back to Year', 'url' => route('academic-years.show', $year), 'class' => 'btn-outline-secondary', 'icon' => 'bx bx-arrow-back']],
    ])


    <!-- Validation Issues -->
    @if(!$preview['can_close'])
      <div class="cay-alert cay-alert-danger">
        <div class="cay-alert-header">
          <i class='bx bx-error-circle'></i>
          <h5 class="cay-alert-title">Cannot Close Year - Issues Found</h5>
        </div>
        <div class="cay-alert-content">
          <p>The following issues must be resolved before closing this academic year:</p>
          <ul>
            @foreach($preview['issues'] as $issue)
              <li>{{ $issue }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    @else
      <div class="cay-alert cay-alert-success">
        <div class="cay-alert-header">
          <i class='bx bx-check-circle'></i>
          <h5 class="cay-alert-title">Ready to Close</h5>
        </div>
        <div class="cay-alert-content">
          All validation checks passed. You can proceed to close this academic year.
        </div>
      </div>
    @endif

    <!-- Warnings -->
    @if(!empty($preview['warnings']))
      <div class="cay-alert cay-alert-warning">
        <div class="cay-alert-header">
          <i class='bx bx-error-alt'></i>
          <h5 class="cay-alert-title">Warnings (Non-blocking)</h5>
        </div>
        <div class="cay-alert-content">
          <p>Please review the following before proceeding:</p>
          <ul>
            @foreach($preview['warnings'] as $warning)
              <li>{{ $warning }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif

    <!-- Summary Card -->
    <div class="cay-card">
      <div class="cay-card-header">
        <h3 class="cay-card-title">
          <i class='bx bx-bar-chart-alt-2'></i>
          Year Summary
        </h3>
        <span style="font-size: 0.75rem; color: var(--cay-text-muted);">
          Academic Year {{ $year }}
        </span>
      </div>
      <div class="cay-card-body">
        <!-- Stats Grid -->
        <div class="cay-stats-grid">
          <div class="cay-stat-card">
            <div class="cay-stat-icon students">
              <i class='bx bx-group'></i>
            </div>
            <div class="cay-stat-value primary">{{ number_format($preview['summary']['total_students'] ?? 0) }}</div>
            <div class="cay-stat-label">Total Students</div>
          </div>

          <div class="cay-stat-card">
            <div class="cay-stat-icon collection">
              <i class='bx bx-trending-up'></i>
            </div>
            <div class="cay-stat-value success">{{ number_format($preview['summary']['collection_rate'] ?? 0, 1) }}%
            </div>
            <div class="cay-stat-label">Collection Rate</div>
          </div>

          <div class="cay-stat-card">
            <div class="cay-stat-icon promoted">
              <i class='bx bx-up-arrow-circle'></i>
            </div>
            <div class="cay-stat-value info">{{ number_format($preview['summary']['students_promoted'] ?? 0) }}</div>
            <div class="cay-stat-label">Promoted Students</div>
          </div>

          <div class="cay-stat-card">
            <div class="cay-stat-icon retained">
              <i class='bx bx-revision'></i>
            </div>
            <div class="cay-stat-value primary">{{ number_format($preview['summary']['students_retained'] ?? 0) }}</div>
            <div class="cay-stat-label">Repeating Students</div>
          </div>

          <div class="cay-stat-card">
            <div class="cay-stat-icon graduated">
              <i class='bx bx-medal'></i>
            </div>
            <div
              class="cay-stat-value warning">{{ number_format($preview['summary']['students_graduated'] ?? 0) }}</div>
            <div class="cay-stat-label">Graduated Students</div>
          </div>
        </div>

        <!-- Financial Summary -->
        <div class="cay-financial-grid">
          <div class="cay-financial-card">
            <div class="cay-financial-label">Fees Expected</div>
            <div
              class="cay-financial-value expected">{{ number_format($preview['summary']['total_fees_expected'] ?? 0) }}
              UGX
            </div>
          </div>

          <div class="cay-financial-card">
            <div class="cay-financial-label">Fees Collected</div>
            <div class="cay-financial-value collected">{{ number_format($preview['summary']['total_fees_paid'] ?? 0) }}
              UGX
            </div>
          </div>

          <div class="cay-financial-card">
            <div class="cay-financial-label">Outstanding Balance</div>
            <div
              class="cay-financial-value outstanding">{{ number_format($preview['summary']['outstanding_balance'] ?? 0) }}
              UGX
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Closure Form -->
    @if($preview['can_close'])
      <div class="cay-card cay-closure-card">
        <div class="cay-card-header">
          <h3 class="cay-card-title">
            <i class='bx bx-lock-alt'></i>
            Confirm Year Closure
          </h3>
          <span style="font-size: 0.75rem; color: var(--cay-danger);">
            Irreversible Action
          </span>
        </div>
        <div class="cay-card-body">
          <div class="cay-warning-notice">
            <div class="cay-warning-notice-header">
              <i class='bx bx-error-circle'></i>
              <h5 class="cay-warning-notice-title">Important Notice</h5>
            </div>
            <div class="cay-warning-notice-content">
              <p>By closing this academic year, you acknowledge that:</p>
              <ul>
                <li>All data from this year will become <strong>read-only</strong></li>
                <li>No fees, payments, or student records can be modified for this year</li>
                <li>This action can only be reversed by a system administrator</li>
                <li>A permanent summary report will be generated</li>
              </ul>
            </div>
          </div>

          <form action="{{ route('academic-years.close', $year) }}" method="POST" id="closureForm">
            @csrf

            <!-- Closure Notes -->
            <div class="cay-form-group">
              <label for="notes" class="cay-form-label">Closure Notes (Optional)</label>
              <textarea class="cay-form-textarea"
                        id="notes"
                        name="notes"
                        rows="4"
                        placeholder="Add any notes or comments about this year's closure...">{{ old('notes') }}</textarea>
              <div class="cay-form-hint">These notes will be saved with the closure record for future reference.</div>
            </div>

            <!-- Confirmation Checkbox -->
            <div class="cay-form-check">
              <input class="cay-form-check-input"
                     type="checkbox"
                     name="confirm"
                     id="confirmCheck"
                     value="1"
                     required>
              <label class="cay-form-check-label" for="confirmCheck">
                I understand that closing this academic year will lock all data and this action cannot be easily
                reversed.
                <span class="required">*</span>
              </label>
            </div>

            <!-- Form Actions -->
            <div class="cay-form-actions">
              <a href="{{ route('academic-years.show', $year) }}" class="sp-button sp-quiet secondary">
                <i class='bx bx-x'></i>
                Cancel
              </a>
              <button type="submit" class="sp-button sp-danger-solid" id="submitBtn" disabled>
                <i class='bx bx-lock-alt'></i>
                Close Academic Year {{ $year }}
              </button>
            </div>
          </form>
        </div>
      </div>
    @endif
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const confirmCheck = document.getElementById('confirmCheck');
      const submitBtn = document.getElementById('submitBtn');

      if (confirmCheck && submitBtn) {
        // Enable/disable submit button based on checkbox
        confirmCheck.addEventListener('change', function() {
          submitBtn.disabled = !this.checked;
        });


        // Add visual feedback for checkbox
        confirmCheck.addEventListener('click', function() {
          if (this.checked) {
            this.style.boxShadow = '0 0 0 3px rgba(250, 82, 82, 0.3)';
          } else {
            this.style.boxShadow = 'none';
          }
        });
      }

      // Add character counter for notes textarea
      const notesTextarea = document.getElementById('notes');
      if (notesTextarea) {
        const counter = document.createElement('div');
        counter.className = 'cay-form-hint';
        counter.style.marginTop = '4px';
        counter.style.textAlign = 'right';
        notesTextarea.parentNode.insertBefore(counter, notesTextarea.nextSibling);

        function updateCounter() {
          const length = notesTextarea.value.length;
          counter.textContent = `${length} / 1000 characters`;

          if (length > 1000) {
            counter.style.color = 'var(--cay-danger)';
            notesTextarea.style.borderColor = 'var(--cay-danger)';
          } else if (length > 800) {
            counter.style.color = 'var(--cay-warning)';
            notesTextarea.style.borderColor = 'var(--cay-warning)';
          } else {
            counter.style.color = 'var(--cay-text-muted)';
            notesTextarea.style.borderColor = 'var(--cay-border)';
          }
        }

        notesTextarea.addEventListener('input', updateCounter);
        updateCounter(); // Initial count
      }
    });
  </script>
@endsection
