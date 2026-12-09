@extends('layouts/contentNavbarLayout')

@section('title', 'Plan Check-In - ' . $plan->student->first_name . ' ' . $plan->student->surname)

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js') }}"></script>
  <script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"></script>
@endsection

@section('content')
  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Plan Check-In',
        'breadcrumbs' => [
            ['text' => 'Attendance', 'url' => route('attendance.index')],
            ['text' => 'Plans', 'url' => route('attendance.plans.index')],
            ['text' => $plan->student->first_name . ' ' . $plan->student->surname, 'url' => route('attendance.plans.show', $plan->id)],
            ['text' => 'Check-In', 'url' => '#'],
        ],
        'headerMessage' => 'Record attendance and track progress for individual plan',
        'iconToDisplay' => 'fas fa-clipboard-check',
    ])


    <div class="row">
      <!-- Check-In Form -->
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daily Check-In</h5>
            <div class="d-flex align-items-center">
              <span class="badge {{ $plan->status_badge }} me-2">{{ ucfirst($plan->status) }}</span>
              <span class="badge bg-label-info">{{ ucfirst(str_replace('_', ' ', $plan->plan_type)) }}</span>
            </div>
          </div>

          <div class="card-body">
            <form id="checkInForm" method="POST" action="{{ route('attendance.plans.store-check-in', $plan->id) }}">
              @csrf
              <input type="hidden" name="plan_id" value="{{ $plan->id }}">

              <!-- Date Selection -->
              <div class="row mb-4">
                <div class="col-md-6">
                  <label for="check_in_date" class="form-label">Check-In Date</label>
                  <input type="date"
                         id="check_in_date"
                         name="check_in_date"
                         class="form-control"
                         value="{{ request('date', now()->toDateString()) }}"
                         max="{{ now()->toDateString() }}"
                         required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Current Time</label>
                  <div class="form-control-plaintext">
                    <i class="bx bx-time me-2"></i>
                    <span id="currentTime">{{ now()->format('h:i A') }}</span>
                  </div>
                </div>
              </div>

              <!-- Attendance Status -->
              <div class="mb-4">
                <label class="form-label">Attendance Status <span class="text-danger">*</span></label>
                <div class="row">
                  <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="form-check card-radio">
                      <input class="form-check-input" type="radio" name="status" value="present" id="present" required>
                      <label class="form-check-label w-100" for="present">
                        <div class="card card-body text-center">
                          <i class="bx bx-check-circle bx-lg text-success mb-2"></i>
                          <h6 class="mb-0 text-success">Present</h6>
                          <small class="text-muted">On time arrival</small>
                        </div>
                      </label>
                    </div>
                  </div>
                  <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="form-check card-radio">
                      <input class="form-check-input" type="radio" name="status" value="late" id="late" required>
                      <label class="form-check-label w-100" for="late">
                        <div class="card card-body text-center">
                          <i class="bx bx-time bx-lg text-warning mb-2"></i>
                          <h6 class="mb-0 text-warning">Late</h6>
                          <small class="text-muted">Arrived late</small>
                        </div>
                      </label>
                    </div>
                  </div>
                  <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="form-check card-radio">
                      <input class="form-check-input" type="radio" name="status" value="absent" id="absent" required>
                      <label class="form-check-label w-100" for="absent">
                        <div class="card card-body text-center">
                          <i class="bx bx-x-circle bx-lg text-danger mb-2"></i>
                          <h6 class="mb-0 text-danger">Absent</h6>
                          <small class="text-muted">Did not attend</small>
                        </div>
                      </label>
                    </div>
                  </div>
                  <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="form-check card-radio">
                      <input class="form-check-input" type="radio" name="status" value="excused" id="excused" required>
                      <label class="form-check-label w-100" for="excused">
                        <div class="card card-body text-center">
                          <i class="bx bx-check-shield bx-lg text-info mb-2"></i>
                          <h6 class="mb-0 text-info">Excused</h6>
                          <small class="text-muted">Valid excuse</small>
                        </div>
                      </label>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Conditional Fields -->
              <div class="row">
                <!-- Check-in Time (for late arrivals) -->
                <div class="col-md-6 mb-3" id="timeField" style="display: none;">
                  <label for="check_in_time" class="form-label">Actual Arrival Time</label>
                  <input type="time" name="check_in_time" id="check_in_time" class="form-control">
                  <div class="form-text">When did the student actually arrive?</div>
                </div>

                <!-- Reason for Absence -->
                <div class="col-md-6 mb-3" id="reasonField" style="display: none;">
                  <label for="reason_for_absence" class="form-label">Reason</label>
                  <input type="text" name="reason_for_absence" id="reason_for_absence"
                         class="form-control" placeholder="Brief reason...">
                  <div class="form-text">Why was the student absent/late?</div>
                </div>
              </div>

              <!-- Follow-up Actions -->
              <div class="mb-4" id="followUpSection" style="display: none;">
                <label for="follow_up_action" class="form-label">Follow-up Action Required</label>
                <select name="follow_up_action" id="follow_up_action" class="form-select">
                  <option value="none">No Action Required</option>
                  <option value="parent_call">Call Parent/Guardian</option>
                  <option value="home_visit">Schedule Home Visit</option>
                  <option value="counseling">Refer to Counseling</option>
                  <option value="meeting">Schedule Parent Meeting</option>
                  <option value="support_services">Connect with Support Services</option>
                  <option value="academic_support">Provide Academic Support</option>
                  <option value="peer_mentoring">Assign Peer Mentor</option>
                </select>
              </div>

              <!-- Behavior/Engagement Assessment -->
              <div class="mb-4">
                <label class="form-label">Student Engagement (Optional)</label>
                <div class="row">
                  <div class="col-md-4">
                    <label for="participation_level" class="form-label small">Participation</label>
                    <select name="participation_level" id="participation_level" class="form-select form-select-sm">
                      <option value="">Not assessed</option>
                      <option value="excellent">Excellent</option>
                      <option value="good">Good</option>
                      <option value="fair">Fair</option>
                      <option value="poor">Poor</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label for="mood_level" class="form-label small">Mood/Attitude</label>
                    <select name="mood_level" id="mood_level" class="form-select form-select-sm">
                      <option value="">Not assessed</option>
                      <option value="positive">Positive</option>
                      <option value="neutral">Neutral</option>
                      <option value="withdrawn">Withdrawn</option>
                      <option value="disruptive">Disruptive</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label for="academic_focus" class="form-label small">Academic Focus</label>
                    <select name="academic_focus" id="academic_focus" class="form-select form-select-sm">
                      <option value="">Not assessed</option>
                      <option value="focused">Highly Focused</option>
                      <option value="moderate">Moderately Focused</option>
                      <option value="distracted">Easily Distracted</option>
                      <option value="unfocused">Unfocused</option>
                    </select>
                  </div>
                </div>
              </div>

              <!-- Notes -->
              <div class="mb-4">
                <label for="notes" class="form-label">Additional Notes</label>
                <textarea name="notes" id="notes" class="form-control" rows="4"
                          placeholder="Any additional observations, concerns, or positive behaviors to note..."></textarea>
              </div>

              <!-- Progress Assessment -->
              <div class="mb-4">
                <label class="form-label">Plan Progress Assessment</label>
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="goals_met" id="goals_met" value="1">
                      <label class="form-check-label" for="goals_met">
                        Daily goals were met
                      </label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="improvement_noted" id="improvement_noted"
                             value="1">
                      <label class="form-check-label" for="improvement_noted">
                        Improvement noted from previous day
                      </label>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="concerns_noted" id="concerns_noted"
                             value="1">
                      <label class="form-check-label" for="concerns_noted">
                        New concerns identified
                      </label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="plan_adjustment_needed"
                             id="plan_adjustment_needed" value="1">
                      <label class="form-check-label" for="plan_adjustment_needed">
                        Plan adjustment may be needed
                      </label>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Submit Buttons -->
              <div class="d-flex justify-content-between">
                <a href="{{ route('attendance.plans.show', $plan->id) }}" class="sp-button sp-quiet">
                  <i class="bx bx-arrow-back me-1"></i>Back to Plan
                </a>
                <div>
                  <button type="button" class="sp-button sp-quiet me-2" onclick="saveDraft()">
                    <i class="bx bx-save me-1"></i>Save Draft
                  </button>
                  <button type="submit" class="sp-button sp-go">
                    <i class="bx bx-check me-1"></i>Submit Check-In
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Sidebar -->
      <div class="col-lg-4">
        <!-- Student Info -->
        <div class="card mb-4">
          <div class="card-header">
            <h6 class="mb-0">Student Information</h6>
          </div>
          <div class="card-body">
            <div class="d-flex align-items-center mb-3">
              <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded-circle bg-label-primary">
                                {{ substr($plan->student->first_name, 0, 1) }}{{ substr($plan->student->surname, 0, 1) }}
                            </span>
              </div>
              <div>
                <h6 class="mb-0">{{ $plan->student->first_name }} {{ $plan->student->surname }}</h6>
                <small class="text-muted">{{ $plan->student->class->level_name ?? '' }}
                  - {{ $plan->student->class->name ?? '' }}</small>
              </div>
            </div>

            <div class="mb-2">
              <small class="text-muted">Current Attendance Rate</small>
              <div class="h4 text-primary mb-0">{{ $plan->getCurrentAttendanceRate() }}%</div>
            </div>
            <div class="mb-2">
              <small class="text-muted">Target Rate</small>
              <div class="h6 text-success mb-0">{{ $plan->target_attendance_rate }}%</div>
            </div>
          </div>
        </div>

        <!-- Recent Check-ins -->
        <div class="card mb-4">
          <div class="card-header">
            <h6 class="mb-0">Recent Check-ins</h6>
          </div>
          <div class="card-body">
            @if($plan->checkIns->count() > 0)
              <div class="timeline timeline-sm">
                @foreach($plan->checkIns->take(5) as $checkIn)
                  <div class="timeline-item">
                    <div
                      class="timeline-point timeline-point-{{ $checkIn->status === 'present' ? 'success' : ($checkIn->status === 'absent' ? 'danger' : 'warning') }}"></div>
                    <div class="timeline-event">
                      <div class="timeline-header">
                        <h6 class="mb-0">{{ $checkIn->check_in_date->format('M d') }}</h6>
                        <small class="text-muted">{{ $checkIn->check_in_date->diffForHumans() }}</small>
                      </div>
                      <p class="mb-1">
                                    <span
                                      class="badge bg-label-{{ $checkIn->status === 'present' ? 'success' : ($checkIn->status === 'absent' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($checkIn->status) }}
                                    </span>
                        @if($checkIn->check_in_time)
                          <small class="ms-2">{{ $checkIn->check_in_time->format('h:i A') }}</small>
                        @endif
                      </p>
                      @if($checkIn->notes)
                        <p class="mb-0 text-muted small">{{ Str::limit($checkIn->notes, 50) }}</p>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              <div class="text-center py-3">
                <i class="bx bx-calendar-x display-6 text-muted"></i>
                <p class="text-muted mt-2">No previous check-ins</p>
              </div>
            @endif
          </div>
        </div>

        <!-- Quick Tips -->
        <div class="card">
          <div class="card-header">
            <h6 class="mb-0">Check-In Tips</h6>
          </div>
          <div class="card-body">
            <ul class="list-unstyled mb-0">
              <li class="mb-2">
                <i class="bx bx-check text-success me-2"></i>
                <small>Record attendance as soon as possible</small>
              </li>
              <li class="mb-2">
                <i class="bx bx-check text-success me-2"></i>
                <small>Note any behavioral changes</small>
              </li>
              <li class="mb-2">
                <i class="bx bx-check text-success me-2"></i>
                <small>Follow up on absences within 24 hours</small>
              </li>
              <li class="mb-0">
                <i class="bx bx-check text-success me-2"></i>
                <small>Document progress toward goals</small>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>

@endsection

@section('page-script')
    <script>
      $(document).ready(function() {
        updateCurrentTime();
        setInterval(updateCurrentTime, 60000);

        $('input[name="status"]').change(function() {
          const status = $(this).val();
          toggleConditionalFields(status);
        });

        $('#checkInForm').submit(function(e) {
          e.preventDefault();

          const status = $('input[name="status"]:checked').val();
          if (!status) {
            showAlert('error', 'Please select an attendance status');
            return;
          }

          if (status === 'late' && !$('#check_in_time').val()) {
            showAlert('warning', 'Please specify the arrival time for late attendance');
            $('#check_in_time').focus();
            return;
          }

          if (status === 'absent' && !$('#reason_for_absence').val()) {
            showAlert('warning', 'Please provide a reason for absence');
            $('#reason_for_absence').focus();
            return;
          }

          submitCheckIn();
        });

        function updateCurrentTime() {
          const now = new Date();
          const timeString = now.toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
          });
          $('#currentTime').text(timeString);
        }

        function toggleConditionalFields(status) {
          $('#timeField, #reasonField, #followUpSection').hide();

          if (status === 'late') {
            $('#timeField').show();
            $('#reasonField').show();
            $('#follow_up_action').val('parent_call');
            $('#followUpSection').show();
          } else if (status === 'absent') {
            $('#reasonField').show();
            $('#follow_up_action').val('parent_call');
            $('#followUpSection').show();
          } else if (status === 'excused') {
            $('#reasonField').show();
            $('#follow_up_action').val('none');
          } else {
            $('#follow_up_action').val('none');
          }
        }

        function submitCheckIn() {
          const submitBtn = $('#checkInForm button[type="submit"]');
          const originalText = submitBtn.html();

          submitBtn.prop('disabled', true).html('<i class="bx bx-loader-alt bx-spin me-1"></i>Submitting...');

          $.ajax({
            url: $('#checkInForm').attr('action'),
            method: 'POST',
            data: $('#checkInForm').serialize(),
            success: function(response) {
              if (response.success) {
                showAlert('success', response.message);

                setTimeout(() => {
                  window.location.href = '{{ route("attendance.plans.show", $plan->id) }}';
                }, 2000);
              } else {
                showAlert('error', response.message || 'Failed to submit check-in');
              }
            },
            error: function(xhr) {
              const errorMsg = xhr.responseJSON?.message || 'Failed to submit check-in. Please try again.';
              showAlert('error', errorMsg);

              if (xhr.responseJSON?.errors) {
                Object.keys(xhr.responseJSON.errors).forEach(field => {
                  const fieldElement = $(`[name="${field}"]`);
                  fieldElement.addClass('is-invalid');

                  if (!fieldElement.next('.invalid-feedback').length) {
                    fieldElement.after(`<div class="invalid-feedback">${xhr.responseJSON.errors[field][0]}</div>`);
                  }
                });
              }
            },
            complete: function() {
              submitBtn.prop('disabled', false).html(originalText);
            }
          });
        }

        window.saveDraft = function() {
          const formData = $('#checkInForm').serialize() + '&is_draft=1';

          $.ajax({
            url: '{{ route("attendance.plans.store-check-in", $plan->id) }}',
            method: 'POST',
            data: formData,
            success: function(response) {
              if (response.success) {
                showAlert('success', 'Draft saved successfully');
              } else {
                showAlert('error', response.message || 'Failed to save draft');
              }
            },
            error: function(xhr) {
              const errorMsg = xhr.responseJSON?.message || 'Failed to save draft';
              showAlert('error', errorMsg);
            }
          });
        };

        function showAlert(type, message) { window.spToast && window.spToast({ danger: 'error', fail: 'error', warn: 'warning' }[type] || type, message); }

        $('input, select, textarea').on('input change', function() {
          $(this).removeClass('is-invalid');
          $(this).next('.invalid-feedback').remove();
        });
      });
    </script>

    <style>
      .card-radio {
        cursor: pointer;
      }

      .card-radio input[type="radio"] {
        display: none;
      }

      .card-radio input[type="radio"]:checked + label .card {
        border-color: var(--bs-primary);
        box-shadow: 0 0 0 0.125rem rgba(var(--brand-rgb), 0.25);
      }

      .timeline {
        position: relative;
        padding-left: 1.5rem;
      }

      .timeline-item {
        position: relative;
        padding-bottom: 1.5rem;
      }

      .timeline-item:not(:last-child)::before {
        content: '';
        position: absolute;
        left: -1.4375rem;
        top: 1.5rem;
        width: 0.0625rem;
        height: calc(100% - 1.5rem);
        background-color: var(--bs-border-color);
      }

      .timeline-point {
        position: absolute;
        left: -1.75rem;
        top: 0.375rem;
        width: 0.625rem;
        height: 0.625rem;
        border-radius: 50%;
        background-color: var(--bs-white);
        border: 0.125rem solid var(--bs-border-color);
      }

      .timeline-point-success {
        border-color: var(--bs-success);
        background-color: var(--bs-success);
      }

      .timeline-point-danger {
        border-color: var(--bs-danger);
        background-color: var(--bs-danger);
      }

      .timeline-point-warning {
        border-color: var(--bs-warning);
        background-color: var(--bs-warning);
      }

      .timeline-event {
        margin-left: 0;
      }

      .timeline-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.25rem;
      }
    </style>
@endsection
