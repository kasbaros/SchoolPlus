@php
  use App\Models\Classes;
  use App\Models\Subject;
  use App\Models\Term;
@endphp

@extends('layouts/contentNavbarLayout')

@section('title', 'Report Builder - Dashboard')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('vendor/libs/select2/select2.css') }}">
@endsection

@section('content')
  <div class="content">
    @include('_partials._page-header', [
        'pageTitle' => 'Advanced Report Builder',
        'breadcrumbs' => [
            ['text' => 'Reports', 'url' => route('reports.index')],
            ['text' => 'Advanced Builder', 'url' => route('reports.builder')],
        ],
        'headerMessage' => 'Create Custom Reports with Advanced Metrics',
        'iconToDisplay' => 'bx bx-customize',
        'actionRoute' => route('reports.builder'),
        'subMessage' => 'Build complex reports with custom groupings, metrics, and filters.',
        'timestamp' => now()->format('l, F j, Y'),
    ])


    <div class="content-wrapper">
      <div class="container-xxl flex-grow-1 container-p-y sp-page">

        <!-- Report Builder Form -->
        <div class="card">
          <div class="card-header">
            <div class="d-flex align-items-center">
              <i class="bx bx-customize text-primary me-2"></i>
              <div>
                <h4 class="mb-0">Create Custom Report</h4>
                <p class="text-muted mb-0">Configure metrics, groupings, and filters for your custom report</p>
              </div>
            </div>
          </div>
          <div class="card-body">
            <form action="{{ route('reports.builder') }}" method="POST" id="reportBuilderForm">
              @csrf

              <!-- Basic Information -->
              <div class="row mb-4">
                <div class="col-12">
                  <h5 class="mb-3"><i class="bx bx-info-circle text-info me-2"></i>Basic Information</h5>
                </div>
                <div class="col-md-6">
                  <label for="name" class="form-label fw-medium">Report Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="name" name="name"
                         placeholder="e.g., Monthly Fee Collection Summary" required>
                  <div class="form-text">Give your report a descriptive name</div>
                </div>
                <div class="col-md-6">
                  <label for="type" class="form-label fw-medium">Report Type <span class="text-danger">*</span></label>
                  <select name="type" id="type" class="form-select" required onchange="updateAvailableMetrics()">
                    <option value="">Select Report Type</option>
                    <option value="fees">Financial Reports</option>
                    <option value="attendance">Attendance Reports</option>
                    <option value="performance">Academic Performance</option>
                  </select>
                </div>
              </div>

              <!-- Grouping and Metrics -->
              <div class="row mb-4">
                <div class="col-12">
                  <h5 class="mb-3"><i class="bx bx-data text-success me-2"></i>Data Configuration</h5>
                </div>
                <div class="col-md-6">
                  <label for="group_by" class="form-label fw-medium">Group By <span class="text-danger">*</span></label>
                  <select name="group_by" id="group_by" class="form-select" required>
                    <option value="">Select Grouping</option>
                    <option value="term_id">Term</option>
                    <option value="class_id">Class</option>
                    <option value="student_id">Student</option>
                  </select>
                  <div class="form-text">Choose how to group your data</div>
                </div>
                <div class="col-md-6">
                  <label for="metrics" class="form-label fw-medium">Metrics <span class="text-danger">*</span></label>
                  <div id="metricsContainer">
                    <div class="metric-row d-flex gap-2 mb-2">
                      <input type="text" name="metrics[0][name]" class="form-control" placeholder="Metric Name" required>
                      <select name="metrics[0][type]" class="form-select" required>
                        <option value="">Type</option>
                        <option value="sum">Sum</option>
                        <option value="avg">Average</option>
                        <option value="count">Count</option>
                      </select>
                      <select name="metrics[0][column]" class="form-select metric-column" required>
                        <option value="">Column</option>
                      </select>
                      <button type="button" class="sp-button sp-danger sp-sm" onclick="removeMetric(this)" disabled>
                        <i class="bx bx-x"></i>
                      </button>
                    </div>
                  </div>
                  <button type="button" class="sp-button sp-quiet sp-sm" onclick="addMetric()">
                    <i class="bx bx-plus me-1"></i>Add Metric
                  </button>
                </div>
              </div>

              <!-- Filters -->
              <div class="row mb-4">
                <div class="col-12">
                  <h5 class="mb-3"><i class="bx bx-filter text-warning me-2"></i>Filters (Optional)</h5>
                </div>
                <div class="col-md-4">
                  <label for="term_id" class="form-label fw-medium">Term</label>
                  <select name="term_id" id="term_id" class="form-select">
                    <option value="">All Terms</option>
                    @foreach (Term::where('school_id', auth()->user()->school_id)->get() as $term)
                      <option value="{{ $term->id }}" {{ $term->is_current ? 'selected' : '' }}>
                        {{ $term->type }} ({{ $term->academic_year }})
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-4">
                  <label for="class_id" class="form-label fw-medium">Class</label>
                  <select name="class_id" id="class_id" class="form-select">
                    <option value="">All Classes</option>
                    @foreach (Classes::where('school_id', auth()->user()->school_id)->get() as $class)
                      <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-4">
                  <label for="subject_id" class="form-label fw-medium">Subject</label>
                  <select name="subject_id" id="subject_id" class="form-select">
                    <option value="">All Subjects</option>
                    @foreach (Subject::where('school_id', auth()->user()->school_id)->get() as $subject)
                      <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <!-- Date Range -->
              <div class="row mb-4">
                <div class="col-md-6">
                  <label for="date_start" class="form-label fw-medium">Date Range Start</label>
                  <input type="date" class="form-control" id="date_start" name="date_range[start]">
                </div>
                <div class="col-md-6">
                  <label for="date_end" class="form-label fw-medium">Date Range End</label>
                  <input type="date" class="form-control" id="date_end" name="date_range[end]">
                </div>
              </div>

              <!-- Actions -->
              <div class="d-flex gap-2 justify-content-end">
                <a href="{{ route('reports.index') }}" class="sp-button sp-quiet">
                  <i class="bx bx-x me-1"></i>Cancel
                </a>
                <button type="submit" class="sp-button sp-go">
                  <i class="bx bx-save me-1"></i>Create & Generate Report
                </button>
              </div>
            </form>
          </div>
        </div>

        @if(isset($templates) && $templates->isNotEmpty())
        <!-- Saved Templates -->
        <div class="card mt-4">
          <div class="card-header">
            <div class="d-flex align-items-center">
              <i class="bx bx-bookmark text-success me-2"></i>
              <div>
                <h4 class="mb-0">Saved Report Templates</h4>
                <p class="text-muted mb-0">Use your previously created report templates</p>
              </div>
            </div>
          </div>
          <div class="card-body">
            <div class="row g-3">
              @foreach($templates as $template)
                <div class="col-md-6 col-lg-4">
                  <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                      <div class="d-flex align-items-start justify-content-between mb-2">
                        <h6 class="mb-0">{{ $template->name }}</h6>
                        <span class="badge bg-{{ $template->type === 'fees' ? 'primary' : ($template->type === 'attendance' ? 'info' : 'success') }}">
                          {{ ucfirst($template->type) }}
                        </span>
                      </div>
                      <p class="text-muted small mb-2">
                        Groups by: {{ str_replace('_id', '', $template->group_by) }}
                      </p>
                      <p class="text-muted small mb-3">
                        Metrics: {{ count($template->metrics) }} configured
                      </p>
                      <div class="d-flex gap-2">
                        <a href="{{ route('reports.generate', ['type' => $template->type, 'template_id' => $template->id]) }}"
                           class="sp-button sp-go sp-sm flex-grow-1">
                          <i class="bx bx-play-circle me-1"></i>Generate
                        </a>
                        <button type="button" class="sp-button sp-danger sp-sm"
                                onclick="deleteTemplate({{ $template->id }})" title="Delete Template">
                          <i class="bx bx-trash"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
        @endif

      </div>
      <div class="content-backdrop fade"></div>
    </div>
  </div>

  <script>
    let metricCount = 0;

    const metricColumns = {
      'fees': [
        { value: 'amount_paid', text: 'Amount Paid' },
        { value: 'amount_due', text: 'Amount Due' },
        { value: 'excess_amount', text: 'Excess Amount' },
        { value: 'student_id', text: 'Student Count' }
      ],
      'attendance': [
        { value: 'status', text: 'Attendance Status' },
        { value: 'student_id', text: 'Student Count' },
        { value: 'date', text: 'Date Count' }
      ],
      'performance': [
        { value: 'score', text: 'Score' },
        { value: 'grade', text: 'Grade' },
        { value: 'student_id', text: 'Student Count' },
        { value: 'subject_id', text: 'Subject Count' }
      ]
    };

    function updateAvailableMetrics() {
      const type = document.getElementById('type').value;
      const columnSelects = document.querySelectorAll('.metric-column');

      columnSelects.forEach(select => {
        select.innerHTML = '<option value="">Column</option>';
        if (type && metricColumns[type]) {
          metricColumns[type].forEach(column => {
            const option = document.createElement('option');
            option.value = column.value;
            option.textContent = column.text;
            select.appendChild(option);
          });
        }
      });
    }

    function addMetric() {
      metricCount++;
      const container = document.getElementById('metricsContainer');
      const newRow = document.createElement('div');
      newRow.className = 'metric-row d-flex gap-2 mb-2';
      newRow.innerHTML = `
        <input type="text" name="metrics[${metricCount}][name]" class="form-control" placeholder="Metric Name" required>
        <select name="metrics[${metricCount}][type]" class="form-select" required>
          <option value="">Type</option>
          <option value="sum">Sum</option>
          <option value="avg">Average</option>
          <option value="count">Count</option>
        </select>
        <select name="metrics[${metricCount}][column]" class="form-select metric-column" required>
          <option value="">Column</option>
        </select>
        <button type="button" class="sp-button sp-danger sp-sm" onclick="removeMetric(this)">
          <i class="bx bx-x"></i>
        </button>
      `;
      container.appendChild(newRow);
      updateAvailableMetrics();
      updateRemoveButtons();
    }

    function removeMetric(button) {
      button.closest('.metric-row').remove();
      updateRemoveButtons();
    }

    function updateRemoveButtons() {
      const metricRows = document.querySelectorAll('.metric-row');
      metricRows.forEach((row, index) => {
        const removeBtn = row.querySelector('button[onclick*="removeMetric"]');
        if (removeBtn) {
          removeBtn.disabled = metricRows.length === 1;
        }
      });
    }

    async function deleteTemplate(templateId) {
      fetch(`{{ url('/reports/templates') }}/${templateId}`, {
        method: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
          'Accept': 'application/json'
        }
      }).then(response => {
        if (response.ok) {
          location.reload();
        } else {
        }
      }).catch(error => {
        console.error('Error:', error);
      });
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
      updateAvailableMetrics();
      updateRemoveButtons();

      // Date validation
      const startDate = document.getElementById('date_start');
      const endDate = document.getElementById('date_end');

      startDate.addEventListener('change', function() {
        endDate.min = this.value;
      });

      endDate.addEventListener('change', function() {
        startDate.max = this.value;
      });
    });
  </script>
@endsection

@section('vendor-script')
  <script src="{{ asset('vendor/libs/select2/select2.js') }}"></script>
@endsection