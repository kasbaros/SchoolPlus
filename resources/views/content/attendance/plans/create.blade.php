{{--@extends('layouts/contentNavbarLayout')--}}

{{--@section('title', 'Create Attendance Plan')--}}

{{--@section('vendor-style')--}}
{{--  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/styles/choices.min.css">--}}
{{--  <link rel="stylesheet"--}}
{{--        href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css">--}}
{{--  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@yaireo/tagify/dist/tagify.css">--}}
{{--  <style>--}}
{{--    .choices {--}}
{{--      margin-bottom: 0;--}}
{{--    }--}}

{{--    .choices__inner {--}}
{{--      min-height: 44px;--}}
{{--      padding: 10px 16px;--}}
{{--      background-color: #fff;--}}
{{--      border: 1px solid #d9dee3;--}}
{{--      border-radius: 0.375rem;--}}
{{--    }--}}

{{--    .choices__list--single {--}}
{{--      padding: 0;--}}
{{--    }--}}

{{--    .choices[data-type*="select-one"]:after {--}}
{{--      border-color: #697a8d transparent transparent;--}}
{{--      right: 16px;--}}
{{--    }--}}

{{--    .choices[data-type*="select-one"].is-open:after {--}}
{{--      border-color: transparent transparent #697a8d;--}}
{{--    }--}}

{{--    .choices__list--dropdown {--}}
{{--      border: 1px solid #d9dee3;--}}
{{--      box-shadow: 0 0.25rem 1rem rgba(161, 172, 184, 0.45);--}}
{{--      z-index: 1000;--}}
{{--    }--}}

{{--    .student-option {--}}
{{--      padding: 8px 12px;--}}
{{--      border-bottom: 1px solid #f5f5f5;--}}
{{--    }--}}

{{--    .student-option:last-child {--}}
{{--      border-bottom: none;--}}
{{--    }--}}

{{--    .student-name {--}}
{{--      font-weight: 500;--}}
{{--      margin-bottom: 2px;--}}
{{--    }--}}

{{--    .student-details {--}}
{{--      font-size: 0.875em;--}}
{{--      color: #6c757d;--}}
{{--    }--}}

{{--    .attendance-badge {--}}
{{--      font-size: 0.75em;--}}
{{--      padding: 2px 6px;--}}
{{--      border-radius: 4px;--}}
{{--    }--}}

{{--    .attendance-good {--}}
{{--      background-color: #d1e7dd;--}}
{{--      color: #0f5132;--}}
{{--    }--}}

{{--    .attendance-warning {--}}
{{--      background-color: #fff3cd;--}}
{{--      color: #664d03;--}}
{{--    }--}}

{{--    .attendance-poor {--}}
{{--      background-color: #f8d7da;--}}
{{--      color: #721c24;--}}
{{--    }--}}
{{--  </style>--}}
{{--@endsection--}}

{{--@section('vendor-script')--}}
{{--  <script src="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/scripts/choices.min.js"></script>--}}
{{--  <script--}}
{{--    src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>--}}
{{--  <script src="https://cdn.jsdelivr.net/npm/@yaireo/tagify"></script>--}}
{{--  <script--}}
{{--    src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/locales/bootstrap-datepicker.en-GB.min.js"></script>--}}
{{--@endsection--}}

{{--@section('content')--}}
{{--  <div class="container-fluid">--}}
{{--    @include('_partials._page-header', [--}}
{{--        'pageTitle' => 'Create Attendance Plan',--}}
{{--        'breadcrumbs' => [--}}
{{--            ['text' => 'Attendance', 'url' => route('attendance.index')],--}}
{{--            ['text' => 'Plans', 'url' => route('attendance.plans.index')],--}}
{{--            ['text' => 'Create Plan', 'url' => '#'],--}}
{{--        ],--}}
{{--        'headerMessage' => 'Create a personalized attendance improvement plan for a student',--}}
{{--        'iconToDisplay' => 'fas fa-plus-circle',--}}
{{--    ])--}}


{{--    <form id="createPlanForm" method="POST" action="{{ route('attendance.plans.store') }}">--}}
{{--      @csrf--}}

{{--      <div class="row">--}}
{{--        <!-- Main Form -->--}}
{{--        <div class="col-lg-8">--}}
{{--          <!-- Student Selection -->--}}
{{--          <div class="card mb-4">--}}
{{--            <div class="card-header d-flex justify-content-between align-items-center">--}}
{{--              <h5 class="mb-0">Student Selection</h5>--}}
{{--              <span class="badge bg-label-primary" id="searchHint">--}}
{{--      <i class="bx bx-search-alt me-1"></i>Type to search--}}
{{--    </span>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div class="row">--}}
{{--                <div class="col-md-8 mb-3">--}}
{{--                  <label for="student_id" class="form-label">--}}
{{--                    Select Student <span class="text-danger">*</span>--}}
{{--                  </label>--}}
{{--                  <select name="student_id" id="student_id" class="form-select" required>--}}
{{--                    <option value="">Select a student...</option>--}}
{{--                    @if(isset($student) && $student)--}}
{{--                      <option value="{{ $student->id }}"--}}
{{--                              data-attendance-rate="{{ $student->current_attendance_rate ?? 0 }}"--}}
{{--                              data-class="{{ $student->class->name ?? '' }}"--}}
{{--                              data-student-number="{{ $student->student_number ?? '' }}"--}}
{{--                              selected>--}}
{{--                        {{ $student->first_name }} {{ $student->surname }}--}}
{{--                        @if($student->student_number)--}}
{{--                          ({{ $student->student_number }})--}}
{{--                        @endif--}}
{{--                        - {{ $student->class->name ?? 'No class' }}--}}
{{--                      </option>--}}
{{--                    @endif--}}
{{--                  </select>--}}
{{--                  <!-- Hidden field required by backend validation. Populated from selected student's current attendance. -->--}}
{{--                  <input type="hidden" name="current_attendance_rate" id="current_attendance_rate" value="">--}}
{{--                  <div class="form-text">--}}
{{--                    <i class="bx bx-info-circle me-1"></i>--}}
{{--                    Search by student name or ID number. Type to begin searching.--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <div class="col-md-4 mb-3">--}}
{{--                  <label class="form-label">Current Attendance</label>--}}
{{--                  <div class="card border-0 bg-label-secondary">--}}
{{--                    <div class="card-body py-3 text-center">--}}
{{--                      <h3 id="currentRate" class="mb-0 text-muted">--%</h3>--}}
{{--                      <small class="text-muted">Last 30 days</small>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <!-- Student Info Display -->--}}
{{--              <div id="studentInfo" class="mt-3" style="display: none;">--}}
{{--                <div class="alert alert-info mb-0">--}}
{{--                  <div class="d-flex align-items-start">--}}
{{--                    <i class="bx bx-info-circle me-2 mt-1"></i>--}}
{{--                    <div class="flex-grow-1">--}}
{{--                      <h6 class="alert-heading mb-1">Student Information</h6>--}}
{{--                      <div id="studentDetails" class="small"></div>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <!-- Loading indicator -->--}}
{{--              <div id="studentLoading" class="text-center py-3" style="display: none;">--}}
{{--                <div class="spinner-border spinner-border-sm text-primary me-2" role="status">--}}
{{--                  <span class="visually-hidden">Loading...</span>--}}
{{--                </div>--}}
{{--                <span class="text-muted">Searching for students...</span>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Plan Configuration -->--}}
{{--          <div class="card mb-4">--}}
{{--            <div class="card-header">--}}
{{--              <h5 class="mb-0">Plan Configuration</h5>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div class="row">--}}
{{--                <div class="col-md-6 mb-3">--}}
{{--                  <label for="plan_type" class="form-label">Plan Type <span class="text-danger">*</span></label>--}}
{{--                  <select name="plan_type" id="plan_type" class="form-select" required>--}}
{{--                    <option value="">Select plan type...</option>--}}
{{--                    <option value="improvement">Improvement Plan</option>--}}
{{--                    <option value="monitoring">Monitoring Plan</option>--}}
{{--                    <option value="intervention">Intervention Plan</option>--}}
{{--                    <option value="reintegration">Reintegration Plan</option>--}}
{{--                    <option value="early_warning">Early Warning Plan</option>--}}
{{--                  </select>--}}
{{--                  <div class="form-text" id="planTypeDescription"></div>--}}
{{--                </div>--}}
{{--                <div class="col-md-6 mb-3">--}}
{{--                  <label for="target_attendance_rate" class="form-label">Target Attendance Rate (%) <span--}}
{{--                      class="text-danger">*</span></label>--}}
{{--                  <input type="number" name="target_attendance_rate" id="target_attendance_rate"--}}
{{--                         class="form-control" min="70" max="100" step="0.1" required>--}}
{{--                  <div class="form-text">Realistic target attendance percentage</div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <div class="row">--}}
{{--                <div class="col-md-6 mb-3">--}}
{{--                  <label for="start_date" class="form-label">Plan Start Date <span class="text-danger">*</span></label>--}}
{{--                  <input type="date" name="start_date" id="start_date"--}}
{{--                         class="form-control" value="{{ now()->toDateString() }}" required>--}}
{{--                </div>--}}
{{--                <div class="col-md-6 mb-3">--}}
{{--                  <label for="end_date" class="form-label">Plan End Date</label>--}}
{{--                  <input type="date" name="end_date" id="end_date" class="form-control">--}}
{{--                  <div class="form-text">Leave blank for ongoing plan</div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <div class="row">--}}
{{--                <div class="col-md-6 mb-3">--}}
{{--                  <label for="review_frequency" class="form-label">Review Frequency <span--}}
{{--                      class="text-danger">*</span></label>--}}
{{--                  <select name="review_frequency" id="review_frequency" class="form-select" required>--}}
{{--                    <option value="daily">Daily</option>--}}
{{--                    <option value="weekly" selected>Weekly</option>--}}
{{--                    <option value="biweekly">Bi-weekly</option>--}}
{{--                    <option value="monthly">Monthly</option>--}}
{{--                  </select>--}}
{{--                </div>--}}
{{--                <div class="col-md-6 mb-3">--}}
{{--                  <label for="next_review_date" class="form-label">Next Review Date</label>--}}
{{--                  <input type="date" name="next_review_date" id="next_review_date" class="form-control">--}}
{{--                  <div class="form-text">Will be auto-calculated based on frequency</div>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Issues and Analysis -->--}}
{{--          <div class="card mb-4">--}}
{{--            <div class="card-header">--}}
{{--              <h5 class="mb-0">Issues Analysis</h5>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div class="mb-3">--}}
{{--                <label for="issues_identified" class="form-label">Issues Identified <span--}}
{{--                    class="text-danger">*</span></label>--}}
{{--                <textarea name="issues_identified" id="issues_identified" class="form-control" rows="4" required--}}
{{--                          placeholder="Describe the specific attendance issues that have been identified..."></textarea>--}}
{{--              </div>--}}

{{--              <div class="mb-3">--}}
{{--                <label for="root_causes" class="form-label">Potential Root Causes</label>--}}
{{--                <textarea name="root_causes" id="root_causes" class="form-control" rows="3"--}}
{{--                          placeholder="What might be causing these attendance issues?"></textarea>--}}
{{--              </div>--}}

{{--              <div class="mb-3">--}}
{{--                <label for="barriers_to_attendance" class="form-label">Barriers to Attendance</label>--}}
{{--                <input type="text" name="barriers_to_attendance" id="barriers_to_attendance" class="form-control"--}}
{{--                       placeholder="e.g., Transportation, Health, Family issues, School engagement">--}}
{{--                <div class="form-text">Add barriers separated by commas</div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Improvement Strategies -->--}}
{{--          <div class="card mb-4">--}}
{{--            <div class="card-header">--}}
{{--              <h5 class="mb-0">Improvement Strategies</h5>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div class="mb-3">--}}
{{--                <label for="strategies" class="form-label">Strategies and Interventions <span--}}
{{--                    class="text-danger">*</span></label>--}}
{{--                <input type="text" name="strategies" id="strategies" class="form-control" required--}}
{{--                       placeholder="e.g., Daily check-ins, Parent meetings, Peer support, Academic help">--}}
{{--                <div class="form-text">Add strategies separated by commas</div>--}}
{{--              </div>--}}

{{--              <div class="mb-3">--}}
{{--                <label for="support_required" class="form-label">Support Required</label>--}}
{{--                <input type="text" name="support_required" id="support_required" class="form-control"--}}
{{--                       placeholder="e.g., Counseling, Transportation, Tutoring, Health services">--}}
{{--                <div class="form-text">What additional support does the student need?</div>--}}
{{--              </div>--}}

{{--              <div class="row">--}}
{{--                <div class="col-md-6 mb-3">--}}
{{--                  <label for="responsible_staff" class="form-label">Responsible Staff</label>--}}
{{--                  <select name="responsible_staff[]" id="responsible_staff" class="form-select select2" multiple>--}}
{{--                    @foreach($staffMembers as $member)--}}
{{--                      <option value="{{ $member->id }}">{{ $member->name }} - {{ $member->role }}</option>--}}
{{--                    @endforeach--}}
{{--                  </select>--}}
{{--                  <div class="form-text">Select staff members responsible for monitoring</div>--}}
{{--                </div>--}}
{{--                <div class="col-md-6 mb-3">--}}
{{--                  <label for="parent_involvement" class="form-label">Parent/Guardian Involvement</label>--}}
{{--                  <select name="parent_involvement" id="parent_involvement" class="form-select">--}}
{{--                    <option value="none">Not Required</option>--}}
{{--                    <option value="informed">Keep Informed</option>--}}
{{--                    <option value="meeting">Schedule Meeting</option>--}}
{{--                    <option value="daily_contact">Daily Contact</option>--}}
{{--                    <option value="home_visit">Home Visit Required</option>--}}
{{--                  </select>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Success Criteria -->--}}
{{--          <div class="card mb-4">--}}
{{--            <div class="card-header">--}}
{{--              <h5 class="mb-0">Success Criteria & Goals</h5>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div class="mb-3">--}}
{{--                <label for="success_criteria" class="form-label">Success Criteria</label>--}}
{{--                <textarea name="success_criteria" id="success_criteria" class="form-control" rows="3"--}}
{{--                          placeholder="How will we measure success? What specific goals should be achieved?"></textarea>--}}
{{--              </div>--}}

{{--              <div class="row">--}}
{{--                <div class="col-md-4 mb-3">--}}
{{--                  <label for="weekly_goal" class="form-label">Weekly Attendance Goal (%)</label>--}}
{{--                  <input type="number" name="weekly_goal" id="weekly_goal" class="form-control"--}}
{{--                         min="0" max="100" step="0.1">--}}
{{--                </div>--}}
{{--                <div class="col-md-4 mb-3">--}}
{{--                  <label for="monthly_goal" class="form-label">Monthly Attendance Goal (%)</label>--}}
{{--                  <input type="number" name="monthly_goal" id="monthly_goal" class="form-control"--}}
{{--                         min="0" max="100" step="0.1">--}}
{{--                </div>--}}
{{--                <div class="col-md-4 mb-3">--}}
{{--                  <label for="improvement_timeline" class="form-label">Expected Timeline</label>--}}
{{--                  <select name="improvement_timeline" id="improvement_timeline" class="form-select">--}}
{{--                    <option value="2_weeks">2 weeks</option>--}}
{{--                    <option value="1_month" selected>1 month</option>--}}
{{--                    <option value="2_months">2 months</option>--}}
{{--                    <option value="3_months">3 months</option>--}}
{{--                    <option value="6_months">6 months</option>--}}
{{--                    <option value="ongoing">Ongoing</option>--}}
{{--                  </select>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Sidebar -->--}}
{{--        <div class="col-lg-4">--}}
{{--          <!-- Plan Summary -->--}}
{{--          <div class="card mb-4" id="planSummary" style="display: none;">--}}
{{--            <div class="card-header">--}}
{{--              <h6 class="mb-0">Plan Summary</h6>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div id="summaryContent">--}}
{{--                <!-- Dynamic content will be inserted here -->--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Quick Actions -->--}}
{{--          <div class="card mb-4">--}}
{{--            <div class="card-header">--}}
{{--              <h6 class="mb-0">Quick Actions</h6>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <button type="button" class="btn btn-outline-info w-100 mb-2" onclick="previewPlan()">--}}
{{--                <i class="bx bx-show me-2"></i>Preview Plan--}}
{{--              </button>--}}
{{--              <button type="button" class="btn btn-outline-secondary w-100 mb-2" onclick="saveDraft()">--}}
{{--                <i class="bx bx-save me-2"></i>Save as Draft--}}
{{--              </button>--}}
{{--              <button type="button" class="btn btn-outline-warning w-100" onclick="resetForm()">--}}
{{--                <i class="bx bx-refresh me-2"></i>Reset Form--}}
{{--              </button>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Plan Templates -->--}}
{{--          <div class="card mb-4">--}}
{{--            <div class="card-header">--}}
{{--              <h6 class="mb-0">Plan Templates</h6>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div class="mb-2">--}}
{{--                <button type="button" class="btn btn-outline-primary btn-sm w-100 mb-2"--}}
{{--                        onclick="loadTemplate('chronic_absenteeism')">--}}
{{--                  Chronic Absenteeism--}}
{{--                </button>--}}
{{--                <button type="button" class="btn btn-outline-primary btn-sm w-100 mb-2"--}}
{{--                        onclick="loadTemplate('tardiness')">--}}
{{--                  Frequent Tardiness--}}
{{--                </button>--}}
{{--                <button type="button" class="btn btn-outline-primary btn-sm w-100 mb-2"--}}
{{--                        onclick="loadTemplate('school_avoidance')">--}}
{{--                  School Avoidance--}}
{{--                </button>--}}
{{--                <button type="button" class="btn btn-outline-primary btn-sm w-100"--}}
{{--                        onclick="loadTemplate('re_engagement')">--}}
{{--                  Re-engagement--}}
{{--                </button>--}}
{{--              </div>--}}
{{--              <small class="text-muted">Click to load pre-configured templates</small>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Tips -->--}}
{{--          <div class="card">--}}
{{--            <div class="card-header">--}}
{{--              <h6 class="mb-0">Planning Tips</h6>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <ul class="list-unstyled mb-0">--}}
{{--                <li class="mb-2">--}}
{{--                  <i class="bx bx-check text-success me-2"></i>--}}
{{--                  <small>Set realistic, achievable goals</small>--}}
{{--                </li>--}}
{{--                <li class="mb-2">--}}
{{--                  <i class="bx bx-check text-success me-2"></i>--}}
{{--                  <small>Involve parents/guardians when appropriate</small>--}}
{{--                </li>--}}
{{--                <li class="mb-2">--}}
{{--                  <i class="bx bx-check text-success me-2"></i>--}}
{{--                  <small>Identify root causes, not just symptoms</small>--}}
{{--                </li>--}}
{{--                <li class="mb-2">--}}
{{--                  <i class="bx bx-check text-success me-2"></i>--}}
{{--                  <small>Plan for regular review and adjustment</small>--}}
{{--                </li>--}}
{{--                <li class="mb-0">--}}
{{--                  <i class="bx bx-check text-success me-2"></i>--}}
{{--                  <small>Document everything for tracking</small>--}}
{{--                </li>--}}
{{--              </ul>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Form Actions -->--}}
{{--      <div class="row">--}}
{{--        <div class="col-12">--}}
{{--          <div class="card">--}}
{{--            <div class="card-body">--}}
{{--              <div class="d-flex justify-content-between">--}}
{{--                <a href="{{ route('attendance.plans.index') }}" class="btn btn-outline-secondary">--}}
{{--                  <i class="bx bx-arrow-back me-1"></i>Cancel--}}
{{--                </a>--}}
{{--                <div>--}}
{{--                  <button type="button" class="btn btn-outline-primary me-2" onclick="saveDraft()">--}}
{{--                    <i class="bx bx-save me-1"></i>Save Draft--}}
{{--                  </button>--}}
{{--                  <button type="submit" class="btn btn-primary">--}}
{{--                    <i class="bx bx-check me-1"></i>Create Plan--}}
{{--                  </button>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </form>--}}
{{--  </div>--}}

{{--@endsection--}}

{{--@section('page-script')--}}
{{--  <script>--}}
{{--    // Pass Laravel routes to JavaScript--}}
{{--    window.searchStudentsUrl = "{{ route('api.students.search') }}";--}}

{{--    // Wait for everything to load--}}
{{--    if (document.readyState === 'loading') {--}}
{{--      document.addEventListener('DOMContentLoaded', initializeAttendancePlan);--}}
{{--    } else {--}}
{{--      initializeAttendancePlan();--}}
{{--    }--}}

{{--    function initializeAttendancePlan() {--}}
{{--      console.log('Initializing attendance plan form...');--}}

{{--      // Ensure Choices is available--}}
{{--      if (typeof Choices === 'undefined') {--}}
{{--        console.error('Choices.js library not loaded!');--}}
{{--        return;--}}
{{--      }--}}

{{--      // Ensure jQuery is available--}}
{{--      if (typeof jQuery === 'undefined') {--}}
{{--        console.error('jQuery not loaded!');--}}
{{--        return;--}}
{{--      }--}}

{{--      const $ = jQuery;--}}

{{--      // Initialize Choices.js for student search--}}
{{--      const studentSelect = document.getElementById('student_id');--}}

{{--      if (!studentSelect) {--}}
{{--        console.error('Student select element not found!');--}}
{{--        return;--}}
{{--      }--}}

{{--      console.log('Student select found:', studentSelect);--}}

{{--      // Check if already initialized by Choices--}}
{{--      if (studentSelect.classList.contains('choices__input') ||--}}
{{--        studentSelect.parentElement.classList.contains('choices')) {--}}
{{--        console.warn('Student select already initialized');--}}
{{--        return;--}}
{{--      }--}}

{{--      let studentChoices;--}}
{{--      let isSearching = false;--}}

{{--      try {--}}
{{--        studentChoices = new Choices(studentSelect, {--}}
{{--          removeItemButton: true,--}}
{{--          searchEnabled: true,--}}
{{--          searchChoices: true,--}}
{{--          searchFields: ['label', 'value'],--}}
{{--          searchPlaceholderValue: 'Type to search students...',--}}
{{--          searchFloor: 2,--}}
{{--          loadingText: 'Searching for students...',--}}
{{--          noResultsText: 'No students found. Try a different search.',--}}
{{--          noChoicesText: 'Type to search for students',--}}
{{--          itemSelectText: 'Press to select',--}}
{{--          placeholder: true,--}}
{{--          placeholderValue: 'Search by name or student code...',--}}
{{--          shouldSort: false,--}}
{{--          resetScrollPosition: false--}}
{{--        });--}}

{{--        console.log('Choices.js initialized successfully');--}}
{{--      } catch (error) {--}}
{{--        console.error('Failed to initialize Choices.js:', error);--}}
{{--        return;--}}
{{--      }--}}

{{--      // Load initial student if preselected--}}
{{--      const initialOption = studentSelect.querySelector('option[selected]');--}}
{{--      if (initialOption && initialOption.value) {--}}
{{--        updateStudentInfo(initialOption);--}}
{{--      }--}}

{{--      // Custom search function with debouncing (listen on Choices' internal input)--}}
{{--      let searchTimeout;--}}
{{--      let currentSearchTerm = '';--}}

{{--      const choicesContainer = studentSelect.parentElement?.closest('.choices');--}}

{{--      function attachSearchListener() {--}}
{{--        const searchInput = choicesContainer?.querySelector('.choices__input--cloned');--}}
{{--        if (!searchInput) {--}}
{{--          return;--}}
{{--        }--}}
{{--        // Avoid double-binding--}}
{{--        if (searchInput.__attendanceSearchBound) return;--}}
{{--        searchInput.__attendanceSearchBound = true;--}}

{{--        searchInput.addEventListener('input', function() {--}}
{{--          clearTimeout(searchTimeout);--}}
{{--          const searchTerm = this.value.trim();--}}
{{--          currentSearchTerm = searchTerm;--}}

{{--          console.log('Search input:', searchTerm);--}}

{{--          if (searchTerm.length === 0) {--}}
{{--            studentChoices.clearChoices();--}}
{{--            studentChoices.setChoices([{--}}
{{--              value: '',--}}
{{--              label: 'Start typing to search for students...',--}}
{{--              disabled: true--}}
{{--            }], 'value', 'label', true);--}}
{{--            $('#searchHint').show();--}}
{{--            $('#studentLoading').hide();--}}
{{--            return;--}}
{{--          }--}}

{{--          if (searchTerm.length < 2) {--}}
{{--            studentChoices.clearChoices();--}}
{{--            studentChoices.setChoices([{--}}
{{--              value: '',--}}
{{--              label: 'Type at least 2 characters to search...',--}}
{{--              disabled: true--}}
{{--            }], 'value', 'label', true);--}}
{{--            $('#searchHint').show();--}}
{{--            $('#studentLoading').hide();--}}
{{--            return;--}}
{{--          }--}}

{{--          // Show loading state--}}
{{--          $('#studentLoading').show();--}}
{{--          $('#searchHint').hide();--}}
{{--          isSearching = true;--}}

{{--          // Debounce the search--}}
{{--          searchTimeout = setTimeout(() => {--}}
{{--            if (currentSearchTerm === searchTerm) {--}}
{{--              searchStudents(searchTerm);--}}
{{--            }--}}
{{--          }, 400);--}}
{{--        });--}}
{{--      }--}}

{{--      // Attach now (in case dropdown is already open) and also when it opens--}}
{{--      attachSearchListener();--}}

{{--      studentSelect.addEventListener('showDropdown', function() {--}}
{{--        console.log('Dropdown opened');--}}
{{--        const input = studentSelect.parentElement?.querySelector('.choices__input--cloned');--}}
{{--        if (input) {--}}
{{--          attachSearchListener();--}}
{{--          input.focus();--}}
{{--        }--}}
{{--      });--}}

{{--      studentSelect.addEventListener('choice', function(event) {--}}
{{--        console.log('Choice selected:', event.detail);--}}
{{--        const selectedValue = event.detail.choice.value;--}}

{{--        if (selectedValue) {--}}
{{--          setTimeout(() => {--}}
{{--            const selectedOption = studentSelect.querySelector(`option[value="${selectedValue}"]`);--}}
{{--            if (selectedOption) {--}}
{{--              updateStudentInfo(selectedOption);--}}
{{--            }--}}
{{--          }, 100);--}}
{{--        }--}}
{{--      });--}}

{{--      studentSelect.addEventListener('removeItem', function() {--}}
{{--        console.log('Item removed');--}}
{{--        clearStudentInfo();--}}
{{--        $('#searchHint').show();--}}

{{--        studentChoices.clearChoices();--}}
{{--        studentChoices.setChoices([{--}}
{{--          value: '',--}}
{{--          label: 'Start typing to search for students...',--}}
{{--          disabled: true--}}
{{--        }], 'value', 'label', true);--}}
{{--      });--}}

{{--      $(studentSelect).on('change', function() {--}}
{{--        const selectedValue = $(this).val();--}}
{{--        console.log('Select changed to:', selectedValue);--}}

{{--        if (selectedValue) {--}}
{{--          const selectedOption = studentSelect.querySelector(`option[value="${selectedValue}"]`);--}}
{{--          if (selectedOption) {--}}
{{--            updateStudentInfo(selectedOption);--}}
{{--          }--}}
{{--        } else {--}}
{{--          clearStudentInfo();--}}
{{--        }--}}
{{--      });--}}

{{--      // Search students function--}}
{{--      function searchStudents(searchTerm) {--}}
{{--        console.log('Searching for:', searchTerm);--}}

{{--        $.ajax({--}}
{{--          url: window.searchStudentsUrl || '/api/students/search',--}}
{{--          method: 'GET',--}}
{{--          data: {--}}
{{--            q: searchTerm,--}}
{{--            page: 1--}}
{{--          },--}}
{{--          beforeSend: function() {--}}
{{--            $('#studentLoading').show();--}}
{{--          },--}}
{{--          success: function(response) {--}}
{{--            console.log('Search response received:', response);--}}

{{--            $('#studentLoading').hide();--}}
{{--            $('#searchHint').show();--}}
{{--            isSearching = false;--}}

{{--            if (response && response.students && response.students.length > 0) {--}}
{{--              console.log('Found', response.students.length, 'students');--}}

{{--              studentChoices.clearChoices();--}}

{{--              const choices = response.students.map(student => {--}}
{{--                const attendanceRate = parseFloat(student.current_attendance_rate || 0);--}}
{{--                const className = student.class?.name || 'No class';--}}
{{--                const studentCode = student.student_code || student.student_number || 'N/A';--}}
{{--                const fullName = `${student.first_name} ${student.surname}`;--}}
{{--                const hasActivePlan = student.has_active_plan ? ' ⚠️' : '';--}}

{{--                return {--}}
{{--                  value: student.id.toString(),--}}
{{--                  label: `${fullName}${studentCode !== 'N/A' ? ` (${studentCode})` : ''} - ${className} - ${attendanceRate.toFixed(1)}%${hasActivePlan}`,--}}
{{--                  selected: false,--}}
{{--                  disabled: false,--}}
{{--                  customProperties: {--}}
{{--                    attendanceRate: attendanceRate.toString(),--}}
{{--                    className: className,--}}
{{--                    studentCode: studentCode--}}
{{--                  }--}}
{{--                };--}}
{{--              });--}}

{{--              studentChoices.setChoices(choices, 'value', 'label', true);--}}

{{--              setTimeout(() => {--}}
{{--                response.students.forEach(student => {--}}
{{--                  const option = studentSelect.querySelector(`option[value="${student.id}"]`);--}}
{{--                  if (option) {--}}
{{--                    option.setAttribute('data-attendance-rate', student.current_attendance_rate || 0);--}}
{{--                    option.setAttribute('data-class', student.class?.name || 'No class');--}}
{{--                    option.setAttribute('data-student-number', student.student_code || student.student_number || 'N/A');--}}
{{--                  }--}}
{{--                });--}}
{{--              }, 100);--}}
{{--            } else {--}}
{{--              console.log('No students found');--}}
{{--              studentChoices.clearChoices();--}}
{{--              studentChoices.setChoices([{--}}
{{--                value: '',--}}
{{--                label: 'No students found. Try a different search.',--}}
{{--                disabled: true--}}
{{--              }], 'value', 'label', true);--}}
{{--            }--}}
{{--          },--}}
{{--          error: function(xhr, status, error) {--}}
{{--            console.error('Search error:', {--}}
{{--              status: status,--}}
{{--              error: error,--}}
{{--              statusCode: xhr.status,--}}
{{--              response: xhr.responseText--}}
{{--            });--}}

{{--            $('#studentLoading').hide();--}}
{{--            $('#searchHint').show();--}}
{{--            isSearching = false;--}}

{{--            let errorMessage = 'Error searching students. ';--}}
{{--            if (xhr.status === 401) {--}}
{{--              errorMessage += 'Please log in again.';--}}
{{--            } else if (xhr.status === 403) {--}}
{{--              errorMessage += 'You do not have permission.';--}}
{{--            } else if (xhr.status === 500) {--}}
{{--              errorMessage += 'Server error.';--}}
{{--            } else {--}}
{{--              errorMessage += 'Please try again.';--}}
{{--            }--}}

{{--            studentChoices.clearChoices();--}}
{{--            studentChoices.setChoices([{--}}
{{--              value: '',--}}
{{--              label: errorMessage,--}}
{{--              disabled: true--}}
{{--            }], 'value', 'label', true);--}}

{{--            showAlert('error', errorMessage);--}}
{{--          }--}}
{{--        });--}}
{{--      }--}}

{{--      function updateStudentInfo(option) {--}}
{{--        console.log('Updating student info');--}}

{{--        const attendanceRate = parseFloat(--}}
{{--          option.getAttribute('data-attendance-rate') ||--}}
{{--          option.dataset.attendanceRate || 0--}}
{{--        );--}}
{{--        const className = option.getAttribute('data-class') ||--}}
{{--          option.dataset.className || 'No class';--}}
{{--        const studentNumber = option.getAttribute('data-student-number') ||--}}
{{--          option.dataset.studentNumber || 'N/A';--}}

{{--        $('#currentRate')--}}
{{--          .text(attendanceRate.toFixed(1) + '%')--}}
{{--          .removeClass('text-muted text-primary text-danger text-warning text-success')--}}
{{--          .addClass(attendanceRate < 75 ? 'text-danger' :--}}
{{--            attendanceRate < 85 ? 'text-warning' : 'text-success');--}}

{{--        $('#studentDetails').html(--}}
{{--          '<strong>Class:</strong> ' + className + ' | ' +--}}
{{--          '<strong>Student Code:</strong> ' + studentNumber + ' | ' +--}}
{{--          '<strong>Current Attendance:</strong> ' + attendanceRate.toFixed(1) + '%'--}}
{{--        );--}}
{{--        $('#studentInfo').slideDown();--}}

{{--        // Also update the hidden input so the server receives current_attendance_rate--}}
{{--        $('#current_attendance_rate').val(attendanceRate.toFixed(1));--}}

{{--        const suggestedTarget = Math.min(100, Math.max(attendanceRate + 10, 85));--}}
{{--        $('#target_attendance_rate').val(suggestedTarget.toFixed(1));--}}
{{--        // Enforce client-side rule: target must be greater than current--}}
{{--        $('#target_attendance_rate').attr('min', (attendanceRate + 0.1).toFixed(1));--}}

{{--        updatePlanSummary();--}}
{{--      }--}}

{{--      function clearStudentInfo() {--}}
{{--        $('#currentRate')--}}
{{--          .text('--%')--}}
{{--          .removeClass('text-primary text-danger text-warning text-success')--}}
{{--          .addClass('text-muted');--}}
{{--        $('#studentInfo').slideUp();--}}
{{--        $('#planSummary').slideUp();--}}
{{--        $('#target_attendance_rate').val('');--}}
{{--        // Clear the hidden input when no student selected--}}
{{--        $('#current_attendance_rate').val('');--}}
{{--        $('#target_attendance_rate').removeAttr('min');--}}
{{--      }--}}

{{--      function updatePlanSummary() {--}}
{{--        // Get currently selected value from the select element (more reliable with Choices)--}}
{{--        const selectedValue = studentSelect ? studentSelect.value : '';--}}
{{--        if (!selectedValue) return;--}}
{{--        const selectedOption = studentSelect.querySelector(`option[value="${CSS.escape(selectedValue)}"]`);--}}
{{--        if (!selectedOption) return;--}}

{{--        const studentName = selectedOption.textContent.split(' - ')[0].trim();--}}
{{--        const planType = $('#plan_type option:selected').text();--}}
{{--        const targetRate = parseFloat($('#target_attendance_rate').val());--}}
{{--        const currentRate = parseFloat(selectedOption.getAttribute('data-attendance-rate') || 0);--}}
{{--        const timeline = $('#improvement_timeline option:selected').text();--}}

{{--        if (studentName && planType && targetRate) {--}}
{{--          const improvement = (targetRate - currentRate).toFixed(1);--}}
{{--          const improvementClass = improvement > 0 ? 'text-success' : 'text-muted';--}}

{{--          const summaryHTML = `--}}
{{--        <div class="mb-3">--}}
{{--          <strong class="d-block mb-1">Student:</strong>--}}
{{--          <small class="text-muted">${studentName}</small>--}}
{{--        </div>--}}
{{--        <div class="mb-3">--}}
{{--          <strong class="d-block mb-1">Plan Type:</strong>--}}
{{--          <small class="text-muted">${planType}</small>--}}
{{--        </div>--}}
{{--        <div class="mb-3">--}}
{{--          <strong class="d-block mb-1">Target Improvement:</strong>--}}
{{--          <div class="d-flex align-items-center justify-content-between">--}}
{{--            <small class="text-muted">${currentRate.toFixed(1)}% → ${targetRate.toFixed(1)}%</small>--}}
{{--            <span class="badge bg-label-success ${improvementClass}">+${improvement}%</span>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--        <div class="mb-0">--}}
{{--          <strong class="d-block mb-1">Timeline:</strong>--}}
{{--          <small class="text-muted">${timeline}</small>--}}
{{--        </div>--}}
{{--      `;--}}

{{--          $('#summaryContent').html(summaryHTML);--}}
{{--          $('#planSummary').slideDown();--}}
{{--        }--}}
{{--      }--}}

{{--      function showAlert(type, message) {--}}
{{--        const alertClass = {--}}
{{--          'success': 'alert-success',--}}
{{--          'error': 'alert-danger',--}}
{{--          'warning': 'alert-warning',--}}
{{--          'info': 'alert-info'--}}
{{--        }[type] || 'alert-info';--}}

{{--        const iconClass = type === 'success' ? 'bx-check-circle' :--}}
{{--          type === 'error' ? 'bx-error-circle' : 'bx-info-circle';--}}

{{--        const alertHTML = `--}}
{{--      <div class="alert ${alertClass} alert-dismissible fade show" role="alert">--}}
{{--        <i class="bx ${iconClass} me-2"></i>${message}--}}
{{--        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>--}}
{{--      </div>--}}
{{--    `;--}}

{{--        $('.alert').fadeOut(function() {--}}
{{--          $(this).remove();--}}
{{--        });--}}
{{--        $('.container-fluid').prepend(alertHTML);--}}
{{--        setTimeout(() => {--}}
{{--          $('.alert').fadeOut(function() {--}}
{{--            $(this).remove();--}}
{{--          });--}}
{{--        }, 5000);--}}
{{--      }--}}

{{--      // Initialize other components--}}
{{--      const staffSelect = document.getElementById('responsible_staff');--}}
{{--      if (staffSelect && staffSelect.options.length > 0) {--}}
{{--        try {--}}
{{--          new Choices(staffSelect, {--}}
{{--            removeItemButton: true,--}}
{{--            searchEnabled: true,--}}
{{--            placeholder: true,--}}
{{--            placeholderValue: 'Select staff members...'--}}
{{--          });--}}
{{--          console.log('Staff select initialized');--}}
{{--        } catch (error) {--}}
{{--          console.error('Failed to initialize staff select:', error);--}}
{{--        }--}}
{{--      } else if (staffSelect) {--}}
{{--        console.warn('Staff select found but has no options');--}}
{{--      } else {--}}
{{--        console.error('Staff select element not found');--}}
{{--      }--}}

{{--      // Other event listeners--}}
{{--      $('#plan_type').change(function() {--}}
{{--        const planType = $(this).val();--}}
{{--        const descriptions = {--}}
{{--          'improvement': 'Focused on improving attendance through targeted interventions.',--}}
{{--          'monitoring': 'Close monitoring of at-risk students.',--}}
{{--          'intervention': 'Intensive support for chronic attendance issues.',--}}
{{--          'reintegration': 'Structured plan to help students return to regular attendance.',--}}
{{--          'early_warning': 'Preventive measures for early signs of attendance problems.'--}}
{{--        };--}}
{{--        $('#planTypeDescription').text(descriptions[planType] || '').slideDown();--}}
{{--        updatePlanSummary();--}}
{{--      });--}}

{{--      $('#target_attendance_rate, #improvement_timeline').on('change input', updatePlanSummary);--}}

{{--      console.log('Student search initialization complete!');--}}
{{--    }--}}

{{--    // ============================================--}}
{{--    // PLAN TEMPLATES--}}
{{--    // ============================================--}}
{{--    const planTemplates = {--}}
{{--      chronic_absenteeism: {--}}
{{--        plan_type: 'intervention',--}}
{{--        target_attendance_rate: 85,--}}
{{--        issues_identified: 'Student has been identified with chronic absenteeism (missing more than 10% of school days). This pattern has significantly impacted academic progress and social engagement.',--}}
{{--        root_causes: 'Potential causes may include health issues, family circumstances, transportation challenges, or disengagement from school activities.',--}}
{{--        barriers_to_attendance: 'Health issues, Transportation, Family obligations, School engagement',--}}
{{--        strategies: 'Daily check-ins, Parent meetings, Peer support, Counseling services, Academic support',--}}
{{--        support_required: 'Academic support, Emotional support, Transportation assistance, Health support',--}}
{{--        parent_involvement: 'daily_contact',--}}
{{--        review_frequency: 'daily',--}}
{{--        success_criteria: '1. Achieve 85% attendance rate within 4 weeks\n2. No more than 2 unexcused absences per month\n3. Complete all missed assignments within 1 week\n4. Active participation in support programs',--}}
{{--        weekly_goal: 90,--}}
{{--        monthly_goal: 85,--}}
{{--        improvement_timeline: '1_month'--}}
{{--      },--}}
{{--      tardiness: {--}}
{{--        plan_type: 'monitoring',--}}
{{--        target_attendance_rate: 95,--}}
{{--        issues_identified: 'Student exhibits a pattern of frequent tardiness, arriving late to school multiple times per week. This disrupts learning and affects class participation.',--}}
{{--        root_causes: 'Morning routine challenges, transportation timing issues, sleep schedule problems, or lack of motivation.',--}}
{{--        barriers_to_attendance: 'Morning routine, Transportation timing, Sleep schedule',--}}
{{--        strategies: 'Morning check-ins, Schedule adjustment, Reward system, Parent meetings',--}}
{{--        support_required: 'Family support, Schedule adjustment support',--}}
{{--        parent_involvement: 'informed',--}}
{{--        review_frequency: 'weekly',--}}
{{--        success_criteria: '1. Arrive on time at least 4 out of 5 days per week\n2. Reduce tardiness by 50% in first 2 weeks\n3. Establish consistent morning routine\n4. Improve first-period class participation',--}}
{{--        weekly_goal: 95,--}}
{{--        monthly_goal: 95,--}}
{{--        improvement_timeline: '2_weeks'--}}
{{--      },--}}
{{--      school_avoidance: {--}}
{{--        plan_type: 'intervention',--}}
{{--        target_attendance_rate: 80,--}}
{{--        issues_identified: 'Student demonstrates signs of school avoidance behavior, including anxiety about attending school, frequent complaints of illness on school days, and emotional distress related to school.',--}}
{{--        root_causes: 'Social anxiety, bullying experiences, academic struggles, separation anxiety, or negative school experiences.',--}}
{{--        barriers_to_attendance: 'Anxiety, Social issues, Academic struggles, Emotional wellbeing',--}}
{{--        strategies: 'Counseling services, Gradual reintegration, Safe space provision, Peer mentoring, Teacher support',--}}
{{--        support_required: 'Emotional support, Academic support, Counseling, Social services referral',--}}
{{--        parent_involvement: 'meeting',--}}
{{--        review_frequency: 'daily',--}}
{{--        success_criteria: '1. Attend school at least 3 full days per week initially\n2. Identify and address specific anxiety triggers\n3. Build at least 2 positive peer relationships\n4. Show reduced anxiety symptoms over 4 weeks',--}}
{{--        weekly_goal: 70,--}}
{{--        monthly_goal: 80,--}}
{{--        improvement_timeline: '2_months'--}}
{{--      },--}}
{{--      re_engagement: {--}}
{{--        plan_type: 'reintegration',--}}
{{--        target_attendance_rate: 90,--}}
{{--        issues_identified: 'Student is returning after extended absence (illness, family issues, suspension, or other circumstances) and requires structured support to successfully reintegrate into school.',--}}
{{--        root_causes: 'Extended absence has created gaps in academic progress, social connections, and school routine.',--}}
{{--        barriers_to_attendance: 'Academic gaps, Social reintegration, Routine adjustment, Confidence',--}}
{{--        strategies: 'Flexible scheduling, Academic catch-up plan, Buddy system, Regular check-ins, Mentoring',--}}
{{--        support_required: 'Academic support, Emotional support, Social support, Schedule flexibility',--}}
{{--        parent_involvement: 'meeting',--}}
{{--        review_frequency: 'biweekly',--}}
{{--        success_criteria: '1. Complete academic catch-up plan within 6 weeks\n2. Attend school 4+ days per week by week 3\n3. Participate in at least one extracurricular activity\n4. Establish regular communication with assigned mentor',--}}
{{--        weekly_goal: 85,--}}
{{--        monthly_goal: 90,--}}
{{--        improvement_timeline: '2_months'--}}
{{--      }--}}
{{--    };--}}

{{--    function loadTemplate(templateKey) {--}}
{{--      const template = planTemplates[templateKey];--}}
{{--      if (!template) {--}}
{{--        showAlert('error', 'Template not found');--}}
{{--        return;--}}
{{--      }--}}

{{--      // Confirm before loading (as it will overwrite existing data)--}}
{{--        return;--}}
{{--      }--}}

{{--      // Apply template values to form fields--}}
{{--      if (template.plan_type) {--}}
{{--        $('#plan_type').val(template.plan_type).trigger('change');--}}
{{--      }--}}
{{--      if (template.target_attendance_rate) {--}}
{{--        $('#target_attendance_rate').val(template.target_attendance_rate);--}}
{{--      }--}}
{{--      if (template.issues_identified) {--}}
{{--        $('#issues_identified').val(template.issues_identified);--}}
{{--      }--}}
{{--      if (template.root_causes) {--}}
{{--        $('#root_causes').val(template.root_causes);--}}
{{--      }--}}
{{--      if (template.barriers_to_attendance) {--}}
{{--        $('#barriers_to_attendance').val(template.barriers_to_attendance);--}}
{{--      }--}}
{{--      if (template.strategies) {--}}
{{--        $('#strategies').val(template.strategies);--}}
{{--      }--}}
{{--      if (template.support_required) {--}}
{{--        $('#support_required').val(template.support_required);--}}
{{--      }--}}
{{--      if (template.parent_involvement) {--}}
{{--        $('#parent_involvement').val(template.parent_involvement);--}}
{{--      }--}}
{{--      if (template.review_frequency) {--}}
{{--        $('#review_frequency').val(template.review_frequency);--}}
{{--      }--}}
{{--      if (template.success_criteria) {--}}
{{--        $('#success_criteria').val(template.success_criteria);--}}
{{--      }--}}
{{--      if (template.weekly_goal) {--}}
{{--        $('#weekly_goal').val(template.weekly_goal);--}}
{{--      }--}}
{{--      if (template.monthly_goal) {--}}
{{--        $('#monthly_goal').val(template.monthly_goal);--}}
{{--      }--}}
{{--      if (template.improvement_timeline) {--}}
{{--        $('#improvement_timeline').val(template.improvement_timeline);--}}
{{--      }--}}

{{--      // Update the plan summary--}}
{{--      if (typeof updatePlanSummary === 'function') {--}}
{{--        updatePlanSummary();--}}
{{--      }--}}

{{--      showAlert('success', 'Template loaded successfully! Please review and customize as needed.');--}}
{{--    }--}}

{{--    // ============================================--}}
{{--    // SAVE DRAFT FUNCTIONALITY--}}
{{--    // ============================================--}}
{{--    const DRAFT_STORAGE_KEY = 'attendance_plan_draft';--}}

{{--    function saveDraft() {--}}
{{--      const formData = {--}}
{{--        student_id: $('#student_id').val(),--}}
{{--        plan_type: $('#plan_type').val(),--}}
{{--        target_attendance_rate: $('#target_attendance_rate').val(),--}}
{{--        start_date: $('#start_date').val(),--}}
{{--        end_date: $('#end_date').val(),--}}
{{--        review_frequency: $('#review_frequency').val(),--}}
{{--        next_review_date: $('#next_review_date').val(),--}}
{{--        issues_identified: $('#issues_identified').val(),--}}
{{--        root_causes: $('#root_causes').val(),--}}
{{--        barriers_to_attendance: $('#barriers_to_attendance').val(),--}}
{{--        strategies: $('#strategies').val(),--}}
{{--        support_required: $('#support_required').val(),--}}
{{--        parent_involvement: $('#parent_involvement').val(),--}}
{{--        success_criteria: $('#success_criteria').val(),--}}
{{--        weekly_goal: $('#weekly_goal').val(),--}}
{{--        monthly_goal: $('#monthly_goal').val(),--}}
{{--        improvement_timeline: $('#improvement_timeline').val(),--}}
{{--        notes: $('#notes').val(),--}}
{{--        saved_at: new Date().toISOString()--}}
{{--      };--}}

{{--      try {--}}
{{--        localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(formData));--}}
{{--        showAlert('success', 'Draft saved successfully! Your progress has been saved locally.');--}}
{{--      } catch (e) {--}}
{{--        showAlert('error', 'Failed to save draft. Please try again.');--}}
{{--        console.error('Draft save error:', e);--}}
{{--      }--}}
{{--    }--}}

{{--    function loadDraft() {--}}
{{--      try {--}}
{{--        const draft = localStorage.getItem(DRAFT_STORAGE_KEY);--}}
{{--        if (!draft) return false;--}}

{{--        const formData = JSON.parse(draft);--}}
{{--        const savedDate = new Date(formData.saved_at);--}}
{{--        const timeAgo = getTimeAgo(savedDate);--}}

{{--          return false;--}}
{{--        }--}}

{{--        // Restore form values--}}
{{--        Object.keys(formData).forEach(key => {--}}
{{--          if (key !== 'saved_at' && key !== 'student_id') {--}}
{{--            const $field = $(`#${key}`);--}}
{{--            if ($field.length && formData[key]) {--}}
{{--              $field.val(formData[key]);--}}
{{--            }--}}
{{--          }--}}
{{--        });--}}

{{--        showAlert('success', 'Draft restored successfully!');--}}
{{--        return true;--}}
{{--      } catch (e) {--}}
{{--        console.error('Draft load error:', e);--}}
{{--        return false;--}}
{{--      }--}}
{{--    }--}}

{{--    function clearDraft() {--}}
{{--      localStorage.removeItem(DRAFT_STORAGE_KEY);--}}
{{--    }--}}

{{--    function getTimeAgo(date) {--}}
{{--      const seconds = Math.floor((new Date() - date) / 1000);--}}
{{--      const intervals = {--}}
{{--        year: 31536000,--}}
{{--        month: 2592000,--}}
{{--        week: 604800,--}}
{{--        day: 86400,--}}
{{--        hour: 3600,--}}
{{--        minute: 60--}}
{{--      };--}}

{{--      for (const [unit, secondsInUnit] of Object.entries(intervals)) {--}}
{{--        const interval = Math.floor(seconds / secondsInUnit);--}}
{{--        if (interval >= 1) {--}}
{{--          return `${interval} ${unit}${interval > 1 ? 's' : ''} ago`;--}}
{{--        }--}}
{{--      }--}}
{{--      return 'just now';--}}
{{--    }--}}

{{--    // Check for draft on page load--}}
{{--    $(document).ready(function() {--}}
{{--      // Try to load draft after a short delay to ensure form is ready--}}
{{--      setTimeout(function() {--}}
{{--        loadDraft();--}}
{{--      }, 500);--}}

{{--      // Clear draft on successful form submission--}}
{{--      $('#createPlanForm').on('submit', function() {--}}
{{--        clearDraft();--}}
{{--      });--}}

{{--      // Auto-save draft every 30 seconds--}}
{{--      setInterval(function() {--}}
{{--        if ($('#student_id').val() || $('#issues_identified').val()) {--}}
{{--          // Only auto-save if user has started filling the form--}}
{{--          const formData = { student_id: $('#student_id').val() };--}}
{{--          localStorage.setItem(DRAFT_STORAGE_KEY + '_auto', JSON.stringify(formData));--}}
{{--        }--}}
{{--      }, 30000);--}}
{{--    });--}}
{{--  </script>--}}
{{--@endsection--}}


@extends('layouts/contentNavbarLayout')

@section('title', 'Create Attendance Plan')

@section('vendor-style')
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/styles/choices.min.css">
@endsection

@section('vendor-script')
  <script src="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/scripts/choices.min.js"></script>
@endsection

@section('page-style')
  <style>
    /* ============================================
       CREATE PLAN - MODERN DESIGN SYSTEM
       ============================================ */

    :root {
      --cpl-primary: #3b5bdb;
      --cpl-primary-light: #4c6ef5;
      --cpl-primary-soft: rgba(59, 91, 219, 0.08);
      --cpl-primary-glow: rgba(59, 91, 219, 0.15);
      --cpl-success: #12b886;
      --cpl-success-soft: rgba(18, 184, 134, 0.1);
      --cpl-danger: #fa5252;
      --cpl-danger-soft: rgba(250, 82, 82, 0.1);
      --cpl-warning: #fab005;
      --cpl-warning-soft: rgba(250, 176, 5, 0.1);
      --cpl-info: #228be6;
      --cpl-info-soft: rgba(34, 139, 230, 0.1);
      --cpl-purple: #7950f2;
      --cpl-purple-soft: rgba(121, 80, 242, 0.1);
      --cpl-surface: #ffffff;
      --cpl-surface-secondary: #f8f9fa;
      --cpl-border: #e9ecef;
      --cpl-border-light: #f1f3f5;
      --cpl-text-primary: #212529;
      --cpl-text-secondary: #495057;
      --cpl-text-muted: #868e96;
      --cpl-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --cpl-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --cpl-shadow-focus: 0 0 0 3px var(--cpl-primary-glow);
      --cpl-radius-sm: 8px;
      --cpl-radius-md: 12px;
      --cpl-radius-lg: 16px;
      --cpl-transition: all 0.2s ease;
    }

    /* Page Header */
    .cpl-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .cpl-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .cpl-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--cpl-purple-soft);
      border-radius: var(--cpl-radius-md);
      color: var(--cpl-purple);
      font-size: 1.6rem;
    }

    .cpl-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--cpl-text-primary);
      margin: 0;
    }

    .cpl-page-subtitle {
      font-size: 0.9rem;
      color: var(--cpl-text-muted);
      margin: 4px 0 0 0;
    }

    .cpl-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--cpl-radius-sm);
      cursor: pointer;
      transition: var(--cpl-transition);
      text-decoration: none;
    }

    .cpl-btn-primary {
      color: white;
      background: var(--cpl-primary);
    }

    .cpl-btn-primary:hover {
      background: var(--cpl-primary-light);
      color: white;
    }

    .cpl-btn-secondary {
      color: var(--cpl-text-secondary);
      background: var(--cpl-surface);
      border: 1px solid var(--cpl-border);
    }

    .cpl-btn-secondary:hover {
      background: var(--cpl-surface-secondary);
      color: var(--cpl-text-primary);
    }

    .cpl-btn-outline {
      background: transparent;
      border: 1px solid;
    }

    .cpl-btn-outline.primary {
      color: var(--cpl-primary);
      border-color: var(--cpl-primary);
    }

    .cpl-btn-outline.primary:hover {
      background: var(--cpl-primary);
      color: white;
    }

    .cpl-btn-outline.info {
      color: var(--cpl-info);
      border-color: var(--cpl-info);
    }

    .cpl-btn-outline.info:hover {
      background: var(--cpl-info);
      color: white;
    }

    .cpl-btn-outline.warning {
      color: var(--cpl-warning);
      border-color: var(--cpl-warning);
    }

    .cpl-btn-outline.warning:hover {
      background: var(--cpl-warning);
      color: white;
    }

    .cpl-btn-sm {
      padding: 8px 14px;
      font-size: 0.8rem;
    }

    /* Main Layout */
    .cpl-main-grid {
      display: grid;
      grid-template-columns: 1fr 340px;
      gap: 24px;
    }

    @media (max-width: 1199px) {
      .cpl-main-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Card */
    .cpl-card {
      background: var(--cpl-surface);
      border: 1px solid var(--cpl-border);
      border-radius: var(--cpl-radius-lg);
      margin-bottom: 20px;
    }

    .cpl-card-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--cpl-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .cpl-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--cpl-text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }

    .cpl-card-title i {
      color: var(--cpl-text-muted);
    }

    .cpl-card-badge {
      padding: 5px 12px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
      background: var(--cpl-primary-soft);
      color: var(--cpl-primary);
    }

    .cpl-card-body {
      padding: 24px;
    }

    /* Form Elements */
    .cpl-form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }

    @media (max-width: 767px) {
      .cpl-form-row {
        grid-template-columns: 1fr;
      }
    }

    .cpl-check {
      display: flex;
      align-items: center;
      gap: .5rem;
      min-height: 42px;
      cursor: pointer;
      font-size: .875rem;
    }
    .cpl-check input[type="checkbox"] {
      width: 1.05rem;
      height: 1.05rem;
      flex-shrink: 0;
      accent-color: var(--bs-primary, var(--brand-500));
    }

    .cpl-form-row-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
    }

    @media (max-width: 991px) {
      .cpl-form-row-3 {
        grid-template-columns: 1fr;
      }
    }

    .cpl-form-group {
      margin-bottom: 20px;
    }

    .cpl-form-group:last-child {
      margin-bottom: 0;
    }

    .cpl-form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--cpl-text-secondary);
      margin-bottom: 8px;
    }

    .cpl-form-label .required {
      color: var(--cpl-danger);
    }

    .cpl-form-input,
    .cpl-form-select,
    .cpl-form-textarea {
      width: 100%;
      padding: 12px 14px;
      font-size: 0.875rem;
      color: var(--cpl-text-primary);
      background: var(--cpl-surface);
      border: 1px solid var(--cpl-border);
      border-radius: var(--cpl-radius-sm);
      transition: var(--cpl-transition);
    }

    .cpl-form-input:focus,
    .cpl-form-select:focus,
    .cpl-form-textarea:focus {
      outline: none;
      border-color: var(--cpl-primary);
      box-shadow: var(--cpl-shadow-focus);
    }

    .cpl-form-hint {
      font-size: 0.8rem;
      color: var(--cpl-text-muted);
      margin-top: 6px;
    }

    /* Choices.js Override */
    .choices__inner {
      min-height: 46px;
      padding: 10px 14px;
      background: var(--cpl-surface);
      border: 1px solid var(--cpl-border);
      border-radius: var(--cpl-radius-sm);
    }

    .choices__list--single {
      padding: 0;
    }

    .choices[data-type*="select-one"]::after {
      border-color: var(--cpl-text-muted) transparent transparent;
      right: 14px;
    }

    .choices__list--dropdown {
      border: 1px solid var(--cpl-border);
      border-radius: var(--cpl-radius-sm);
      box-shadow: var(--cpl-shadow-md);
      z-index: 100;
    }

    .is-focused .choices__inner {
      border-color: var(--cpl-primary);
      box-shadow: var(--cpl-shadow-focus);
    }

    /* Current Rate Display */
    .cpl-rate-display {
      background: var(--cpl-surface-secondary);
      border: 1px solid var(--cpl-border);
      border-radius: var(--cpl-radius-sm);
      padding: 16px;
      text-align: center;
    }

    .cpl-rate-value {
      font-size: 1.75rem;
      font-weight: 700;
      line-height: 1;
      margin-bottom: 4px;
    }

    .cpl-rate-value.muted {
      color: var(--cpl-text-muted);
    }

    .cpl-rate-value.success {
      color: var(--cpl-success);
    }

    .cpl-rate-value.warning {
      color: var(--cpl-warning);
    }

    .cpl-rate-value.danger {
      color: var(--cpl-danger);
    }

    .cpl-rate-label {
      font-size: 0.75rem;
      color: var(--cpl-text-muted);
    }

    /* Student Info Alert */
    .cpl-student-alert {
      display: none;
      padding: 16px 20px;
      background: var(--cpl-info-soft);
      border: 1px solid rgba(34, 139, 230, 0.2);
      border-radius: var(--cpl-radius-sm);
      margin-top: 16px;
    }

    .cpl-student-alert.visible {
      display: flex;
    }

    .cpl-student-alert i {
      color: var(--cpl-info);
      font-size: 1.2rem;
      margin-right: 12px;
      margin-top: 2px;
    }

    .cpl-student-alert-title {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--cpl-text-primary);
      margin-bottom: 4px;
    }

    .cpl-student-alert-content {
      font-size: 0.8rem;
      color: var(--cpl-text-secondary);
    }

    /* Loading Indicator */
    .cpl-loading {
      display: none;
      text-align: center;
      padding: 16px;
      color: var(--cpl-text-muted);
      font-size: 0.875rem;
    }

    .cpl-loading.visible {
      display: block;
    }

    .cpl-loading i {
      margin-right: 8px;
    }

    /* Sidebar */
    .cpl-sidebar-card {
      background: var(--cpl-surface);
      border: 1px solid var(--cpl-border);
      border-radius: var(--cpl-radius-md);
      margin-bottom: 16px;
    }

    .cpl-sidebar-card:last-child {
      margin-bottom: 0;
    }

    .cpl-sidebar-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--cpl-border);
    }

    .cpl-sidebar-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--cpl-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .cpl-sidebar-title i {
      color: var(--cpl-text-muted);
    }

    .cpl-sidebar-body {
      padding: 20px;
    }

    /* Summary Content */
    .cpl-summary-item {
      margin-bottom: 16px;
    }

    .cpl-summary-item:last-child {
      margin-bottom: 0;
    }

    .cpl-summary-label {
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--cpl-text-secondary);
      margin-bottom: 4px;
    }

    .cpl-summary-value {
      font-size: 0.875rem;
      color: var(--cpl-text-muted);
    }

    .cpl-summary-improvement {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .cpl-improvement-badge {
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
      background: var(--cpl-success-soft);
      color: var(--cpl-success);
    }

    /* Template Buttons */
    .cpl-template-btn {
      width: 100%;
      padding: 10px 14px;
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--cpl-primary);
      background: transparent;
      border: 1px solid var(--cpl-primary);
      border-radius: var(--cpl-radius-sm);
      cursor: pointer;
      transition: var(--cpl-transition);
      text-align: left;
      margin-bottom: 8px;
    }

    .cpl-template-btn:last-child {
      margin-bottom: 0;
    }

    .cpl-template-btn:hover {
      background: var(--cpl-primary);
      color: white;
    }

    /* Tips List */
    .cpl-tips-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .cpl-tips-list li {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      font-size: 0.85rem;
      color: var(--cpl-text-secondary);
      padding: 8px 0;
    }

    .cpl-tips-list li i {
      color: var(--cpl-success);
      margin-top: 2px;
    }

    /* Action Buttons */
    .cpl-action-btn {
      width: 100%;
      padding: 12px 16px;
      font-size: 0.875rem;
      font-weight: 500;
      border-radius: var(--cpl-radius-sm);
      cursor: pointer;
      transition: var(--cpl-transition);
      text-align: center;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .cpl-action-btn:last-child {
      margin-bottom: 0;
    }

    /* Form Actions Bar */
    .cpl-form-actions {
      background: var(--cpl-surface);
      border: 1px solid var(--cpl-border);
      border-radius: var(--cpl-radius-lg);
      padding: 20px 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    @media (max-width: 767px) {
      .cpl-form-actions {
        flex-direction: column;
        gap: 12px;
      }

      .cpl-form-actions > div {
        width: 100%;
        display: flex;
        gap: 10px;
      }

      .cpl-form-actions > div > * {
        flex: 1;
      }
    }

    /* Responsive */
    @media (max-width: 767px) {
      .cpl-page-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    /* Kit bridge: inside the SP kit the --cpl-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --cpl-border: var(--tk-border);
      --cpl-border-light: var(--tk-border);
      --cpl-danger: var(--tk-bad);
      --cpl-danger-soft: var(--tk-bad-soft);
      --cpl-primary: var(--tk-primary);
      --cpl-primary-glow: var(--tk-primary-soft);
      --cpl-primary-light: var(--tk-primary-strong);
      --cpl-primary-soft: var(--tk-primary-soft);
      --cpl-radius-md: var(--tk-radius);
      --cpl-success: var(--tk-ok);
      --cpl-success-soft: var(--tk-ok-soft);
      --cpl-surface: var(--tk-surface);
      --cpl-surface-secondary: var(--tk-surface-2);
      --cpl-text-muted: var(--tk-ink-3);
      --cpl-text-primary: var(--tk-ink);
      --cpl-text-secondary: var(--tk-ink-2);
      --cpl-warning: var(--tk-warn);
      --cpl-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --cpl-info: #93c5fd;
      --cpl-info-soft: rgba(59, 130, 246, .14);
      --cpl-purple: #c4b5fd;
      --cpl-purple-soft: rgba(139, 92, 246, .14);
      --cpl-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --cpl-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --cpl-shadow-sm: none;
    }
        @media (max-width: 767.98px) {
      .cpl-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Create Attendance Plan',
        'breadcrumbs' => [
            ['text' => 'Attendance', 'url' => route('attendance.index')],
            ['text' => 'Plans', 'url' => route('attendance.plans.index')],
            ['text' => 'Create Plan', 'url' => '#'],
        ],
        'headerMessage' => 'Create a personalized attendance improvement plan for a student',
        'iconToDisplay' => 'fas fa-plus-circle',
    ])


    <!-- Page Header -->
    <div class="cpl-page-header">
      <div class="cpl-page-title-section">
        <div class="cpl-page-icon">
          <i class="bx bx-plus-circle"></i>
        </div>
        <div>
          <h1 class="cpl-page-title">Create Attendance Plan</h1>
          <p class="cpl-page-subtitle">Design a customized improvement plan for a student</p>
        </div>
      </div>
      <div>
        <a href="{{ route('attendance.plans.index') }}" class="sp-button sp-quiet">
          <i class="bx bx-arrow-back"></i>
          Back to Plans
        </a>
      </div>
    </div>

    <form id="createPlanForm" method="POST" action="{{ route('attendance.plans.store') }}">
      @csrf

      <div class="cpl-main-grid">
        <!-- Main Form -->
        <div class="cpl-main-content">
          <!-- Student Selection -->
          <div class="cpl-card">
            <div class="cpl-card-header">
              <h3 class="cpl-card-title">
                <i class="bx bx-user"></i>
                Student Selection
              </h3>
              <span class="cpl-card-badge" id="searchHint">
                <i class="bx bx-search-alt"></i> Type to search
              </span>
            </div>
            <div class="cpl-card-body">
              <div class="cpl-form-row">
                <div class="cpl-form-group" style="margin-bottom: 0;">
                  <label class="cpl-form-label">Select Student <span class="required">*</span></label>
                  <select name="student_id" id="student_id" class="cpl-form-select" required>
                    <option value="">Select a student...</option>
                    @if(isset($student) && $student)
                      <option value="{{ $student->id }}"
                              data-attendance-rate="{{ $student->current_attendance_rate ?? 0 }}"
                              data-class="{{ $student->class->name ?? '' }}"
                              data-student-number="{{ $student->student_number ?? '' }}"
                              selected>
                        {{ $student->first_name }} {{ $student->surname }}
                        @if($student->student_number)
                          ({{ $student->student_number }})
                        @endif
                        - {{ $student->class->name ?? 'No class' }}
                      </option>
                    @endif
                  </select>
                  <input type="hidden" name="current_attendance_rate" id="current_attendance_rate" value="">
                  <div class="cpl-form-hint">Search by student name or ID number</div>
                </div>
                <div class="cpl-form-group" style="margin-bottom: 0;">
                  <label class="cpl-form-label">Current Attendance</label>
                  <div class="cpl-rate-display">
                    <div class="cpl-rate-value muted" id="currentRate">--%</div>
                    <div class="cpl-rate-label">Last 30 days</div>
                  </div>
                </div>
              </div>

              <div class="cpl-student-alert" id="studentInfo">
                <i class="bx bx-info-circle"></i>
                <div>
                  <div class="cpl-student-alert-title">Student Information</div>
                  <div class="cpl-student-alert-content" id="studentDetails"></div>
                </div>
              </div>

              <div class="cpl-loading" id="studentLoading">
                <i class="bx bx-loader-alt bx-spin"></i>
                Searching for students...
              </div>
            </div>
          </div>

          <!-- Plan Configuration -->
          <div class="cpl-card">
            <div class="cpl-card-header">
              <h3 class="cpl-card-title">
                <i class="bx bx-cog"></i>
                Plan Configuration
              </h3>
            </div>
            <div class="cpl-card-body">
              <div class="cpl-form-row">
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Plan Type <span class="required">*</span></label>
                  <select name="plan_type" id="plan_type" class="cpl-form-select" required>
                    <option value="">Select plan type...</option>
                    <option value="improvement">Improvement Plan</option>
                    <option value="monitoring">Monitoring Plan</option>
                    <option value="intervention">Intervention Plan</option>
                    <option value="reintegration">Reintegration Plan</option>
                    <option value="early_warning">Early Warning Plan</option>
                  </select>
                  <div class="cpl-form-hint" id="planTypeDescription"></div>
                </div>
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Target Attendance Rate (%) <span class="required">*</span></label>
                  <input type="number" name="target_attendance_rate" id="target_attendance_rate"
                         class="cpl-form-input" min="70" max="100" step="0.1" required>
                  <div class="cpl-form-hint">Realistic target attendance percentage</div>
                </div>
              </div>

              <div class="cpl-form-row">
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Plan Start Date <span class="required">*</span></label>
                  <input type="date" name="start_date" id="start_date"
                         class="cpl-form-input" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Plan End Date</label>
                  <input type="date" name="end_date" id="end_date" class="cpl-form-input">
                  <div class="cpl-form-hint">Leave blank for ongoing plan</div>
                </div>
              </div>

              <div class="cpl-form-row">
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Review Frequency <span class="required">*</span></label>
                  <select name="review_frequency" id="review_frequency" class="cpl-form-select" required>
                    <option value="daily">Daily</option>
                    <option value="weekly" selected>Weekly</option>
                    <option value="biweekly">Bi-weekly</option>
                    <option value="monthly">Monthly</option>
                  </select>
                </div>
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Next Review Date</label>
                  <input type="date" name="next_review_date" id="next_review_date" class="cpl-form-input">
                  <div class="cpl-form-hint">Auto-calculated based on frequency</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Issues Analysis -->
          <div class="cpl-card">
            <div class="cpl-card-header">
              <h3 class="cpl-card-title">
                <i class="bx bx-error-circle"></i>
                Issues Analysis
              </h3>
            </div>
            <div class="cpl-card-body">
              <div class="cpl-form-group">
                <label class="cpl-form-label">Issues Identified <span class="required">*</span></label>
                <textarea name="issues_identified" id="issues_identified" class="cpl-form-textarea" rows="4" required
                          placeholder="Describe the specific attendance issues that have been identified..."></textarea>
              </div>

              <div class="cpl-form-group">
                <label class="cpl-form-label">Potential Root Causes</label>
                <textarea name="root_causes" id="root_causes" class="cpl-form-textarea" rows="3"
                          placeholder="What might be causing these attendance issues?"></textarea>
              </div>

              <div class="cpl-form-group">
                <label class="cpl-form-label">Barriers to Attendance</label>
                <input type="text" name="barriers_to_attendance" id="barriers_to_attendance" class="cpl-form-input"
                       placeholder="e.g., Transportation, Health, Family issues, School engagement">
                <div class="cpl-form-hint">Add barriers separated by commas</div>
              </div>
            </div>
          </div>

          <!-- Improvement Strategies -->
          <div class="cpl-card">
            <div class="cpl-card-header">
              <h3 class="cpl-card-title">
                <i class="bx bx-bulb"></i>
                Improvement Strategies
              </h3>
            </div>
            <div class="cpl-card-body">
              <div class="cpl-form-group">
                <label class="cpl-form-label">Strategies and Interventions <span class="required">*</span></label>
                <input type="text" name="strategies" id="strategies" class="cpl-form-input" required
                       placeholder="e.g., Daily check-ins, Parent meetings, Peer support, Academic help">
                <div class="cpl-form-hint">Add strategies separated by commas</div>
              </div>

              <div class="cpl-form-group">
                <label class="cpl-form-label">Support Required</label>
                <input type="text" name="support_required" id="support_required" class="cpl-form-input"
                       placeholder="e.g., Counseling, Transportation, Tutoring, Health services">
                <div class="cpl-form-hint">What additional support does the student need?</div>
              </div>

              <div class="cpl-form-row">
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Responsible Staff</label>
                  <select name="responsible_staff[]" id="responsible_staff" class="cpl-form-select" multiple>
                    @foreach($staffMembers as $member)
                      <option value="{{ $member->id }}">{{ $member->name }}{{ $member->roles->isNotEmpty() ? ' - ' . $member->roles->pluck('name')->map(fn ($r) => ucwords(str_replace(['_', '-'], ' ', $r)))->join(', ') : '' }}</option>
                    @endforeach
                  </select>
                  <div class="cpl-form-hint">Select staff members for monitoring</div>
                </div>
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Parent/Guardian Involvement</label>
                  <select name="parent_involvement" id="parent_involvement" class="cpl-form-select">
                    <option value="none">Not Required</option>
                    <option value="informed">Keep Informed</option>
                    <option value="meeting">Schedule Meeting</option>
                    <option value="daily_contact">Daily Contact</option>
                    <option value="home_visit">Home Visit Required</option>
                  </select>
                </div>
              </div>

              <div class="cpl-form-row-3">
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Parent/Guardian Contact</label>
                  <label class="cpl-check" for="parent_contacted">
                    <input type="hidden" name="parent_contacted" value="0">
                    <input type="checkbox" name="parent_contacted" id="parent_contacted" value="1" {{ old('parent_contacted') ? 'checked' : '' }}>
                    <span>Already contacted about this plan</span>
                  </label>
                </div>
                <div class="cpl-form-group">
                  <label class="cpl-form-label" for="contact_method">Contact Method</label>
                  <select name="contact_method" id="contact_method" class="cpl-form-select" {{ old('parent_contacted') ? '' : 'disabled' }}>
                    <option value="">Choose…</option>
                    @foreach (['phone' => 'Phone call', 'email' => 'Email', 'meeting' => 'Meeting', 'home_visit' => 'Home visit', 'letter' => 'Letter'] as $v => $l)
                      <option value="{{ $v }}" @selected(old('contact_method') === $v)>{{ $l }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="cpl-form-group">
                  <label class="cpl-form-label" for="contact_date">Contact Date</label>
                  <input type="date" name="contact_date" id="contact_date" class="cpl-form-input"
                         max="{{ now()->toDateString() }}" value="{{ old('contact_date') }}" {{ old('parent_contacted') ? '' : 'disabled' }}>
                </div>
              </div>
            </div>
          </div>

          <!-- Success Criteria -->
          <div class="cpl-card">
            <div class="cpl-card-header">
              <h3 class="cpl-card-title">
                <i class="bx bx-target-lock"></i>
                Success Criteria & Goals
              </h3>
            </div>
            <div class="cpl-card-body">
              <div class="cpl-form-group">
                <label class="cpl-form-label">Success Criteria</label>
                <textarea name="success_criteria" id="success_criteria" class="cpl-form-textarea" rows="3"
                          placeholder="How will we measure success? What specific goals should be achieved?"></textarea>
              </div>

              <div class="cpl-form-row-3">
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Weekly Goal (%)</label>
                  <input type="number" name="weekly_goal" id="weekly_goal" class="cpl-form-input"
                         min="0" max="100" step="0.1">
                </div>
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Monthly Goal (%)</label>
                  <input type="number" name="monthly_goal" id="monthly_goal" class="cpl-form-input"
                         min="0" max="100" step="0.1">
                </div>
                <div class="cpl-form-group">
                  <label class="cpl-form-label">Expected Timeline</label>
                  <select name="improvement_timeline" id="improvement_timeline" class="cpl-form-select">
                    <option value="2_weeks">2 weeks</option>
                    <option value="1_month" selected>1 month</option>
                    <option value="2_months">2 months</option>
                    <option value="3_months">3 months</option>
                    <option value="6_months">6 months</option>
                    <option value="ongoing">Ongoing</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="cpl-sidebar">
          <!-- Plan Summary -->
          <div class="cpl-sidebar-card" id="planSummary" style="display: none;">
            <div class="cpl-sidebar-header">
              <h4 class="cpl-sidebar-title">
                <i class="bx bx-file"></i>
                Plan Summary
              </h4>
            </div>
            <div class="cpl-sidebar-body" id="summaryContent"></div>
          </div>

          <!-- Quick Actions -->
          <div class="cpl-sidebar-card">
            <div class="cpl-sidebar-header">
              <h4 class="cpl-sidebar-title">
                <i class="bx bx-zap"></i>
                Quick Actions
              </h4>
            </div>
            <div class="cpl-sidebar-body">
              <button type="button" class="cpl-action-btn cpl-btn-outline info" onclick="previewPlan()">
                <i class="bx bx-show"></i> Preview Plan
              </button>
              <button type="button" class="cpl-action-btn cpl-btn-secondary" onclick="saveDraft()">
                <i class="bx bx-save"></i> Save as Draft
              </button>
              <button type="button" class="cpl-action-btn cpl-btn-outline warning" onclick="resetForm()">
                <i class="bx bx-refresh"></i> Reset Form
              </button>
            </div>
          </div>

          <!-- Plan Templates -->
          <div class="cpl-sidebar-card">
            <div class="cpl-sidebar-header">
              <h4 class="cpl-sidebar-title">
                <i class="bx bx-copy"></i>
                Plan Templates
              </h4>
            </div>
            <div class="cpl-sidebar-body">
              <button type="button" class="cpl-template-btn" onclick="loadTemplate('chronic_absenteeism')">
                <i class="bx bx-calendar-x"></i> Chronic Absenteeism
              </button>
              <button type="button" class="cpl-template-btn" onclick="loadTemplate('tardiness')">
                <i class="bx bx-time"></i> Frequent Tardiness
              </button>
              <button type="button" class="cpl-template-btn" onclick="loadTemplate('school_avoidance')">
                <i class="bx bx-sad"></i> School Avoidance
              </button>
              <button type="button" class="cpl-template-btn" onclick="loadTemplate('re_engagement')">
                <i class="bx bx-revision"></i> Re-engagement
              </button>
              <div class="cpl-form-hint" style="margin-top: 12px;">Click to load pre-configured templates</div>
            </div>
          </div>

          <!-- Tips -->
          <div class="cpl-sidebar-card">
            <div class="cpl-sidebar-header">
              <h4 class="cpl-sidebar-title">
                <i class="bx bx-bulb"></i>
                Planning Tips
              </h4>
            </div>
            <div class="cpl-sidebar-body">
              <ul class="cpl-tips-list">
                <li><i class="bx bx-check"></i> Set realistic, achievable goals</li>
                <li><i class="bx bx-check"></i> Involve parents/guardians when appropriate</li>
                <li><i class="bx bx-check"></i> Identify root causes, not just symptoms</li>
                <li><i class="bx bx-check"></i> Plan for regular review and adjustment</li>
                <li><i class="bx bx-check"></i> Document everything for tracking</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <!-- Form Actions -->
      <div class="cpl-form-actions">
        <a href="{{ route('attendance.plans.index') }}" class="sp-button sp-quiet">
          <i class="bx bx-arrow-back"></i> Cancel
        </a>
        <div>
          <button type="button" class="sp-button sp-quiet primary" onclick="saveDraft()">
            <i class="bx bx-save"></i> Save Draft
          </button>
          <button type="submit" class="sp-button sp-go">
            <i class="bx bx-check"></i> Create Plan
          </button>
        </div>
      </div>
    </form>
  </div>
@endsection

@section('page-script')
  <script>
    window.searchStudentsUrl = "{{ route('api.students.search') }}";

    document.addEventListener('DOMContentLoaded', initializeAttendancePlan);

    function initializeAttendancePlan() {
      if (typeof Choices === 'undefined') {
        console.error('Choices.js not loaded');
        return;
      }

      const studentSelect = document.getElementById('student_id');
      if (!studentSelect) return;

      let studentChoices;
      try {
        studentChoices = new Choices(studentSelect, {
          removeItemButton: true,
          searchEnabled: true,
          searchFields: ['label', 'value'],
          searchPlaceholderValue: 'Type to search students...',
          searchFloor: 2,
          loadingText: 'Searching...',
          noResultsText: 'No students found',
          noChoicesText: 'Type to search',
          placeholder: true,
          placeholderValue: 'Search by name or student code...',
          shouldSort: false
        });
      } catch (error) {
        console.error('Failed to initialize Choices:', error);
        return;
      }

      // Load initial student if preselected
      const initialOption = studentSelect.querySelector('option[selected]');
      if (initialOption && initialOption.value) {
        updateStudentInfo(initialOption);
      }

      // Search functionality
      let searchTimeout;
      const choicesContainer = studentSelect.parentElement?.closest('.choices');

      function attachSearchListener() {
        const searchInput = choicesContainer?.querySelector('.choices__input--cloned');
        if (!searchInput || searchInput.__searchBound) return;
        searchInput.__searchBound = true;

        searchInput.addEventListener('input', function() {
          clearTimeout(searchTimeout);
          const term = this.value.trim();

          if (term.length < 2) {
            studentChoices.clearChoices();
            studentChoices.setChoices([{
              value: '',
              label: term.length === 0 ? 'Start typing to search...' : 'Type at least 2 characters...',
              disabled: true
            }], 'value', 'label', true);
            document.getElementById('studentLoading').classList.remove('visible');
            return;
          }

          document.getElementById('studentLoading').classList.add('visible');

          searchTimeout = setTimeout(() => searchStudents(term), 400);
        });
      }

      attachSearchListener();
      studentSelect.addEventListener('showDropdown', attachSearchListener);

      studentSelect.addEventListener('choice', function(e) {
        const val = e.detail.choice.value;
        if (val) {
          setTimeout(() => {
            const opt = studentSelect.querySelector(`option[value="${val}"]`);
            if (opt) updateStudentInfo(opt);
          }, 100);
        }
      });

      studentSelect.addEventListener('removeItem', clearStudentInfo);

      function searchStudents(term) {
        fetch(`${window.searchStudentsUrl}?q=${encodeURIComponent(term)}`)
          .then(r => r.json())
          .then(data => {
            document.getElementById('studentLoading').classList.remove('visible');

            if (data.students?.length) {
              studentChoices.clearChoices();
              const choices = data.students.map(s => ({
                value: s.id.toString(),
                label: `${s.first_name} ${s.surname} (${s.student_code || 'N/A'}) - ${s.class?.name || 'No class'} - ${(s.current_attendance_rate || 0).toFixed(1)}%${s.has_active_plan ? ' ⚠️' : ''}`,
                customProperties: {
                  attendanceRate: s.current_attendance_rate || 0,
                  className: s.class?.name || 'No class',
                  studentCode: s.student_code || 'N/A'
                }
              }));
              studentChoices.setChoices(choices, 'value', 'label', true);

              setTimeout(() => {
                data.students.forEach(s => {
                  const opt = studentSelect.querySelector(`option[value="${s.id}"]`);
                  if (opt) {
                    opt.setAttribute('data-attendance-rate', s.current_attendance_rate || 0);
                    opt.setAttribute('data-class', s.class?.name || 'No class');
                    opt.setAttribute('data-student-number', s.student_code || 'N/A');
                  }
                });
              }, 100);
            } else {
              studentChoices.clearChoices();
              studentChoices.setChoices([{
                value: '',
                label: 'No students found',
                disabled: true
              }], 'value', 'label', true);
            }
          })
          .catch(() => {
            document.getElementById('studentLoading').classList.remove('visible');
            studentChoices.clearChoices();
            studentChoices.setChoices([{
              value: '',
              label: 'Error searching. Try again.',
              disabled: true
            }], 'value', 'label', true);
          });
      }

      function updateStudentInfo(option) {
        const rate = parseFloat(option.getAttribute('data-attendance-rate') || 0);
        const className = option.getAttribute('data-class') || 'No class';
        const code = option.getAttribute('data-student-number') || 'N/A';

        const rateEl = document.getElementById('currentRate');
        rateEl.textContent = rate.toFixed(1) + '%';
        rateEl.className = 'cpl-rate-value ' + (rate < 75 ? 'danger' : rate < 85 ? 'warning' : 'success');

        document.getElementById('studentDetails').innerHTML = `<strong>Class:</strong> ${className} | <strong>Code:</strong> ${code} | <strong>Rate:</strong> ${rate.toFixed(1)}%`;
        document.getElementById('studentInfo').classList.add('visible');
        document.getElementById('current_attendance_rate').value = rate.toFixed(1);

        const target = Math.min(100, Math.max(rate + 10, 85));
        document.getElementById('target_attendance_rate').value = target.toFixed(1);
        document.getElementById('target_attendance_rate').min = (rate + 0.1).toFixed(1);

        updatePlanSummary();
      }

      function clearStudentInfo() {
        const rateEl = document.getElementById('currentRate');
        rateEl.textContent = '--%';
        rateEl.className = 'cpl-rate-value muted';
        document.getElementById('studentInfo').classList.remove('visible');
        document.getElementById('planSummary').style.display = 'none';
        document.getElementById('target_attendance_rate').value = '';
        document.getElementById('current_attendance_rate').value = '';
      }

      // Staff select
      const contactedBox = document.getElementById('parent_contacted');
      if (contactedBox) {
        const syncContact = () => {
          ['contact_method', 'contact_date'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.disabled = !contactedBox.checked;
          });
        };
        contactedBox.addEventListener('change', syncContact);
        syncContact();
      }

      const staffSelect = document.getElementById('responsible_staff');
      if (staffSelect?.options.length) {
        new Choices(staffSelect, {
          removeItemButton: true,
          placeholder: true,
          placeholderValue: 'Select staff members...'
        });
      }

      // Plan type descriptions
      document.getElementById('plan_type').addEventListener('change', function() {
        const descs = {
          'improvement': 'Focused on improving attendance through targeted interventions.',
          'monitoring': 'Close monitoring of at-risk students.',
          'intervention': 'Intensive support for chronic attendance issues.',
          'reintegration': 'Structured plan to help students return to regular attendance.',
          'early_warning': 'Preventive measures for early signs of attendance problems.'
        };
        document.getElementById('planTypeDescription').textContent = descs[this.value] || '';
        updatePlanSummary();
      });

      document.getElementById('target_attendance_rate').addEventListener('input', updatePlanSummary);
      document.getElementById('improvement_timeline').addEventListener('change', updatePlanSummary);
    }

    function updatePlanSummary() {
      const studentSelect = document.getElementById('student_id');
      const val = studentSelect?.value;
      if (!val) return;

      const opt = studentSelect.querySelector(`option[value="${val}"]`);
      if (!opt) return;

      const name = opt.textContent.split(' - ')[0].trim();
      const planType = document.getElementById('plan_type').selectedOptions[0]?.text || '';
      const target = parseFloat(document.getElementById('target_attendance_rate').value);
      const current = parseFloat(opt.getAttribute('data-attendance-rate') || 0);
      const timeline = document.getElementById('improvement_timeline').selectedOptions[0]?.text || '';

      if (name && planType && target) {
        const improvement = (target - current).toFixed(1);
        document.getElementById('summaryContent').innerHTML = `
          <div class="cpl-summary-item">
            <div class="cpl-summary-label">Student</div>
            <div class="cpl-summary-value">${name}</div>
          </div>
          <div class="cpl-summary-item">
            <div class="cpl-summary-label">Plan Type</div>
            <div class="cpl-summary-value">${planType}</div>
          </div>
          <div class="cpl-summary-item">
            <div class="cpl-summary-label">Target Improvement</div>
            <div class="cpl-summary-improvement">
              <span class="cpl-summary-value">${current.toFixed(1)}% → ${target.toFixed(1)}%</span>
              <span class="cpl-improvement-badge">+${improvement}%</span>
            </div>
          </div>
          <div class="cpl-summary-item">
            <div class="cpl-summary-label">Timeline</div>
            <div class="cpl-summary-value">${timeline}</div>
          </div>
        `;
        document.getElementById('planSummary').style.display = 'block';
      }
    }

    // Templates
    const planTemplates = {
      chronic_absenteeism: {
        plan_type: 'intervention',
        target_attendance_rate: 85,
        issues_identified: 'Student has been identified with chronic absenteeism (missing more than 10% of school days). This pattern has significantly impacted academic progress and social engagement.',
        root_causes: 'Potential causes may include health issues, family circumstances, transportation challenges, or disengagement from school activities.',
        barriers_to_attendance: 'Health issues, Transportation, Family obligations, School engagement',
        strategies: 'Daily check-ins, Parent meetings, Peer support, Counseling services, Academic support',
        support_required: 'Academic support, Emotional support, Transportation assistance, Health support',
        parent_involvement: 'daily_contact',
        review_frequency: 'daily',
        success_criteria: '1. Achieve 85% attendance rate within 4 weeks\n2. No more than 2 unexcused absences per month\n3. Complete all missed assignments within 1 week',
        weekly_goal: 90,
        monthly_goal: 85,
        improvement_timeline: '1_month'
      },
      tardiness: {
        plan_type: 'monitoring',
        target_attendance_rate: 95,
        issues_identified: 'Student exhibits a pattern of frequent tardiness, arriving late to school multiple times per week.',
        root_causes: 'Morning routine challenges, transportation timing issues, sleep schedule problems.',
        barriers_to_attendance: 'Morning routine, Transportation timing, Sleep schedule',
        strategies: 'Morning check-ins, Schedule adjustment, Reward system, Parent meetings',
        support_required: 'Family support, Schedule adjustment support',
        parent_involvement: 'informed',
        review_frequency: 'weekly',
        success_criteria: '1. Arrive on time at least 4 out of 5 days per week\n2. Reduce tardiness by 50% in first 2 weeks',
        weekly_goal: 95,
        monthly_goal: 95,
        improvement_timeline: '2_weeks'
      },
      school_avoidance: {
        plan_type: 'intervention',
        target_attendance_rate: 80,
        issues_identified: 'Student demonstrates signs of school avoidance behavior, including anxiety about attending school.',
        root_causes: 'Social anxiety, bullying experiences, academic struggles, separation anxiety.',
        barriers_to_attendance: 'Anxiety, Social issues, Academic struggles, Emotional wellbeing',
        strategies: 'Counseling services, Gradual reintegration, Safe space provision, Peer mentoring',
        support_required: 'Emotional support, Academic support, Counseling, Social services',
        parent_involvement: 'meeting',
        review_frequency: 'daily',
        success_criteria: '1. Attend school at least 3 full days per week initially\n2. Identify anxiety triggers',
        weekly_goal: 70,
        monthly_goal: 80,
        improvement_timeline: '2_months'
      },
      re_engagement: {
        plan_type: 'reintegration',
        target_attendance_rate: 90,
        issues_identified: 'Student is returning after extended absence and requires structured support to reintegrate.',
        root_causes: 'Extended absence has created gaps in academic progress, social connections.',
        barriers_to_attendance: 'Academic gaps, Social reintegration, Routine adjustment',
        strategies: 'Flexible scheduling, Academic catch-up plan, Buddy system, Regular check-ins',
        support_required: 'Academic support, Emotional support, Social support, Schedule flexibility',
        parent_involvement: 'meeting',
        review_frequency: 'biweekly',
        success_criteria: '1. Complete academic catch-up within 6 weeks\n2. Attend 4+ days per week by week 3',
        weekly_goal: 85,
        monthly_goal: 90,
        improvement_timeline: '2_months'
      }
    };

    function loadTemplate(key) {
      const t = planTemplates[key];
      if (!t) return;

      document.getElementById('plan_type').value = t.plan_type;
      document.getElementById('plan_type').dispatchEvent(new Event('change'));
      document.getElementById('target_attendance_rate').value = t.target_attendance_rate;
      document.getElementById('issues_identified').value = t.issues_identified;
      document.getElementById('root_causes').value = t.root_causes;
      document.getElementById('barriers_to_attendance').value = t.barriers_to_attendance;
      document.getElementById('strategies').value = t.strategies;
      document.getElementById('support_required').value = t.support_required;
      document.getElementById('parent_involvement').value = t.parent_involvement;
      document.getElementById('review_frequency').value = t.review_frequency;
      document.getElementById('success_criteria').value = t.success_criteria;
      document.getElementById('weekly_goal').value = t.weekly_goal;
      document.getElementById('monthly_goal').value = t.monthly_goal;
      document.getElementById('improvement_timeline').value = t.improvement_timeline;

      updatePlanSummary();
      showAlert('success', 'Template loaded successfully!');
    }

    function previewPlan() {
      showAlert('info', 'Preview feature coming soon!');
    }

    function saveDraft() {
      showAlert('info', 'Draft saved!');
    }

    async function resetForm() {
      document.getElementById('createPlanForm').reset();
      document.getElementById('planSummary').style.display = 'none';
      document.getElementById('studentInfo').classList.remove('visible');
      document.getElementById('currentRate').textContent = '--%';
      document.getElementById('currentRate').className = 'cpl-rate-value muted';
    }

    function showAlert(type, message) { window.spToast && window.spToast({ danger: 'error', fail: 'error', warn: 'warning' }[type] || type, message); }
  </script>
@endsection
