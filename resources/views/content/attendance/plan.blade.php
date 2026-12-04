@extends('layouts/contentNavbarLayout')

@section('title', 'Attendance Plan - ' . $student->first_name . ' ' . $student->surname)

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
@endsection

@section('content')
  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Attendance Planning',
        'breadcrumbs' => [
            ['text' => 'Students', 'url' => route('students.index')],
            ['text' => $student->first_name . ' ' . $student->surname, 'url' => route('students.show', $student->id)],
            ['text' => 'Attendance Plan', 'url' => '#'],
        ],
        'headerMessage' => 'Create and manage attendance improvement plans',
        'iconToDisplay' => 'fas fa-calendar-check',
    ])


    <div class="row">
      <!-- Current Attendance Stats -->
      <div class="col-12">
        <div class="card mb-4">
          <div class="card-header">
            <h5 class="mb-0">Current Attendance Statistics</h5>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-3">
                <div class="text-center">
                  <div class="display-6 text-primary fw-bold">{{ $attendanceStats['attendance_rate'] }}%</div>
                  <small class="text-muted">Last {{ $attendanceStats['period_days'] }} Days</small>
                </div>
              </div>
              <div class="col-md-3">
                <div class="text-center">
                  <div class="h4 text-success">{{ $attendanceStats['present_days'] }}</div>
                  <small class="text-muted">Present Days</small>
                </div>
              </div>
              <div class="col-md-3">
                <div class="text-center">
                  <div class="h4 text-danger">{{ $attendanceStats['absent_days'] }}</div>
                  <small class="text-muted">Absent Days</small>
                </div>
              </div>
              <div class="col-md-3">
                <div class="text-center">
                  <div class="h4 text-info">{{ $attendanceStats['excused_days'] }}</div>
                  <small class="text-muted">Excused Days</small>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Create New Plan -->
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header">
            <h5 class="mb-0">Create Attendance Improvement Plan</h5>
          </div>
          <div class="card-body">
            <form action="{{ route('students.attendance.plan.create', $student->id) }}" method="POST">
              @csrf

              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="current_attendance_rate" class="form-label">Current Attendance Rate (%)</label>
                    <input type="number"
                           name="current_attendance_rate"
                           id="current_attendance_rate"
                           class="form-control"
                           step="0.01"
                           min="0"
                           max="100"
                           value="{{ old('current_attendance_rate', $attendanceStats['attendance_rate']) }}"
                           required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="target_attendance_rate" class="form-label">Target Attendance Rate (%)</label>
                    <input type="number"
                           name="target_attendance_rate"
                           id="target_attendance_rate"
                           class="form-control"
                           step="0.01"
                           min="0"
                           max="100"
                           value="{{ old('target_attendance_rate', 85) }}"
                           required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="plan_type" class="form-label">Plan Type</label>
                    <select name="plan_type" id="plan_type" class="form-select" required>
                      <option value="">Select plan type</option>
                      @foreach($planTypes as $key => $label)
                        <option value="{{ $key }}" {{ old('plan_type') == $key ? 'selected' : '' }}>
                          {{ $label }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="next_review_date" class="form-label">Next Review Date</label>
                    <input type="date"
                           name="next_review_date"
                           id="next_review_date"
                           class="form-control"
                           value="{{ old('next_review_date', now()->addWeeks(2)->toDateString()) }}"
                           required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="start_date" class="form-label">Plan Start Date</label>
                    <input type="date"
                           name="start_date"
                           id="start_date"
                           class="form-control"
                           value="{{ old('start_date', now()->toDateString()) }}"
                           required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="end_date" class="form-label">Plan End Date (Optional)</label>
                    <input type="date"
                           name="end_date"
                           id="end_date"
                           class="form-control"
                           value="{{ old('end_date') }}">
                  </div>
                </div>
              </div>

              <div class="mb-3">
                <label for="issues_identified" class="form-label">Issues Identified</label>
                <textarea name="issues_identified"
                          id="issues_identified"
                          class="form-control"
                          rows="4"
                          maxlength="2000"
                          required>{{ old('issues_identified') }}</textarea>
                <div class="form-text">Describe the attendance issues and possible causes</div>
              </div>

              <div class="mb-3">
                <label for="strategies" class="form-label">Improvement Strategies</label>
                <select name="strategies[]" id="strategies" class="form-select" multiple>
                  @foreach($strategies as $key => $label)
                    <option value="{{ $key }}" {{ in_array($key, old('strategies', [])) ? 'selected' : '' }}>
                      {{ $label }}
                    </option>
                  @endforeach
                </select>
                <div class="form-text">Select applicable improvement strategies</div>
              </div>

              <div class="mb-3">
                <label for="support_required" class="form-label">Support Required</label>
                <select name="support_required[]" id="support_required" class="form-select" multiple>
                  @foreach($supportTypes as $key => $label)
                    <option value="{{ $key }}" {{ in_array($key, old('support_required', [])) ? 'selected' : '' }}>
                      {{ $label }}
                    </option>
                  @endforeach
                </select>
                <div class="form-text">Select types of support needed</div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <div class="form-check">
                      <input class="form-check-input"
                             type="checkbox"
                             name="parent_contacted"
                             id="parent_contacted"
                             value="1"
                        {{ old('parent_contacted') ? 'checked' : '' }}>
                      <label class="form-check-label" for="parent_contacted">
                        Parent/Guardian Contacted
                      </label>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <div class="form-check">
                      <input class="form-check-input"
                             type="checkbox"
                             name="follow_up_required"
                             id="follow_up_required"
                             value="1"
                        {{ old('follow_up_required', true) ? 'checked' : '' }}>
                      <label class="form-check-label" for="follow_up_required">
                        Follow-up Required
                      </label>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row" id="contact_details" style="display: none;">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="contact_method" class="form-label">Contact Method</label>
                    <select name="contact_method" id="contact_method" class="form-select">
                      <option value="">Select method</option>
                      <option value="phone" {{ old('contact_method') == 'phone' ? 'selected' : '' }}>Phone Call</option>
                      <option value="email" {{ old('contact_method') == 'email' ? 'selected' : '' }}>Email</option>
                      <option value="meeting" {{ old('contact_method') == 'meeting' ? 'selected' : '' }}>In-Person
                        Meeting
                      </option>
                      <option value="home_visit" {{ old('contact_method') == 'home_visit' ? 'selected' : '' }}>Home
                        Visit
                      </option>
                      <option value="letter" {{ old('contact_method') == 'letter' ? 'selected' : '' }}>Written Letter
                      </option>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="contact_date" class="form-label">Contact Date</label>
                    <input type="date"
                           name="contact_date"
                           id="contact_date"
                           class="form-control"
                           value="{{ old('contact_date') }}">
                  </div>
                </div>
              </div>

              <div class="mb-3">
                <label for="notes" class="form-label">Additional Notes</label>
                <textarea name="notes"
                          id="notes"
                          class="form-control"
                          rows="3"
                          maxlength="500">{{ old('notes') }}</textarea>
              </div>

              <div class="d-flex gap-2">
                <button type="submit" class="sp-button sp-go">
                  <i class="fas fa-save me-2"></i>Create Plan
                </button>
                <a href="{{ route('students.show', $student->id) }}" class="sp-button sp-quiet">Cancel</a>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Student Info & Existing Plans -->
      <div class="col-lg-4">
        <!-- Student Information -->
        <div class="card mb-4">
          <div class="card-header">
            <h6 class="mb-0">Student Information</h6>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <strong>Name:</strong><br>
              {{ $student->first_name }} {{ $student->surname }}
            </div>
            <div class="mb-3">
              <strong>Class:</strong><br>
              {{ $student->class->level_name ?? 'N/A' }} - {{ $student->class->name ?? 'N/A' }}
            </div>
            <div class="mb-3">
              <strong>Parent/Guardian:</strong><br>
              {{ $student->parent_guardian ?? 'Not specified' }}
            </div>
            <div class="mb-3">
              <strong>Contact Number:</strong><br>
              {{ $student->parent_guardian_contact ?? 'Not specified' }}
            </div>
            <div class="mb-3">
              <strong>Email:</strong><br>
              {{ $student->email ?? 'Not specified' }}
            </div>
          </div>
        </div>

        <!-- Existing Plans -->
        @if($existingPlans->count() > 0)
          <div class="card">
            <div class="card-header">
              <h6 class="mb-0">Recent Attendance Plans</h6>
            </div>
            <div class="card-body">
              @foreach($existingPlans as $plan)
                <div class="border-bottom pb-3 mb-3">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <div class="fw-semibold">{{ ucfirst($plan->plan_type) }} Plan</div>
                      <small class="text-muted">Created {{ $plan->created_at->format('M d, Y') }}</small>
                    </div>
                    <span class="badge {{ $plan->status_badge }}">{{ ucfirst($plan->status) }}</span>
                  </div>
                  <div class="mt-2">
                    <small class="text-muted">
                      Target: {{ $plan->target_attendance_rate }}% |
                      Current: {{ $plan->current_attendance_rate }}%
                    </small>
                  </div>
                  @if($plan->next_review_date)
                    <div class="mt-1">
                      <small class="text-muted">
                        Next Review: {{ $plan->next_review_date->format('M d, Y') }}
                      </small>
                    </div>
                  @endif
                </div>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </div>
  </div>

  @push('scripts')
    <script>
      $(document).ready(function() {
        $('#strategies').select2({
          placeholder: 'Select improvement strategies',
          allowClear: true
        });

        $('#support_required').select2({
          placeholder: 'Select support types',
          allowClear: true
        });

        $('#parent_contacted').change(function() {
          if ($(this).is(':checked')) {
            $('#contact_details').slideDown();
          } else {
            $('#contact_details').slideUp();
            $('#contact_method').val('');
            $('#contact_date').val('');
          }
        });

        const today = new Date().toISOString().split('T')[0];
        $('#next_review_date').attr('min', today);
        $('#start_date').attr('min', today);

        $('#start_date').change(function() {
          $('#end_date').attr('min', $(this).val());
        });

        $('#target_attendance_rate, #current_attendance_rate').on('input', function() {
          const current = parseFloat($('#current_attendance_rate').val()) || 0;
          const target = parseFloat($('#target_attendance_rate').val()) || 0;

          if (target <= current && target > 0) {
            $(this).addClass('is-invalid');
            if (!$(this).siblings('.text-danger').length) {
              $(this).after('<div class="text-danger small">Target rate must be higher than current rate</div>');
            }
          } else {
            $(this).removeClass('is-invalid');
            $(this).siblings('.text-danger').remove();
          }
        });
      });
    </script>
  @endpush
@endsection
