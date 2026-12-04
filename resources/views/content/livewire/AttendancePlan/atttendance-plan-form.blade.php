<div>
  <form wire:submit.prevent="submit">
    <div class="row">
      <!-- Main Form -->
      <div class="col-lg-8">
        <!-- Student Selection -->
        <div class="card mb-4">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Student Selection</h5>
            <span class="badge bg-label-primary">
                            <i class="bx bx-search-alt me-1"></i>Type to search
                        </span>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-8 mb-3">
                <label class="form-label">
                  Select Student <span class="text-danger">*</span>
                </label>

                @if($selectedStudent)
                  <!-- Selected Student Display -->
                  <div class="alert alert-info d-flex justify-content-between align-items-center">
                    <div>
                      <strong>{{ $selectedStudent->first_name }} {{ $selectedStudent->surname }}</strong>
                      @if($selectedStudent->student_code)
                        <span class="text-muted">({{ $selectedStudent->student_code }})</span>
                      @endif
                      <br>
                      <small class="text-muted">
                        {{ $selectedStudent->class->name ?? 'No class' }}
                      </small>
                    </div>
                    <button type="button" wire:click="clearStudent" class="btn btn-sm btn-outline-danger">
                      <i class="bx bx-x"></i> Change
                    </button>
                  </div>
                @else
                  <!-- Search Input -->
                  <div class="position-relative">
                    <input
                      type="text"
                      wire:model.debounce.300ms="searchTerm"
                      class="form-control @error('selectedStudentId') is-invalid @enderror"
                      placeholder="Search by name or student code..."
                      autocomplete="off"
                    >

                    <!-- Search Dropdown -->
                    @if($showDropdown && $searchResults->count() > 0)
                      <div class="position-absolute w-100 bg-white border rounded shadow-sm mt-1"
                           style="z-index: 1000; max-height: 300px; overflow-y: auto;">
                        @foreach($searchResults as $student)
                          <div wire:click="selectStudent({{ $student->id }})"
                               class="p-3 border-bottom cursor-pointer hover-bg-light"
                               style="cursor: pointer;">
                            <div class="d-flex justify-content-between align-items-start">
                              <div>
                                <strong>{{ $student->first_name }} {{ $student->surname }}</strong>
                                @if($student->student_code)
                                  <span class="text-muted">({{ $student->student_code }})</span>
                                @endif
                                <br>
                                <small class="text-muted">
                                  {{ $student->class->name ?? 'No class' }}
                                </small>
                              </div>
                              @if($student->current_attendance_rate)
                                <span class="badge
                                                                    @if($student->current_attendance_rate < 75) bg-danger
                                                                    @elseif($student->current_attendance_rate < 85) bg-warning
                                                                    @else bg-success
                                                                    @endif">
                                                                    {{ number_format($student->current_attendance_rate, 1) }}%
                                                                </span>
                              @endif
                            </div>
                          </div>
                        @endforeach
                      </div>
                    @elseif($showDropdown && $searchResults->count() === 0)
                      <div class="position-absolute w-100 bg-white border rounded shadow-sm mt-1 p-3"
                           style="z-index: 1000;">
                        <small class="text-muted">No students found. Try a different search.</small>
                      </div>
                    @endif
                  </div>
                  @error('selectedStudentId')
                  <div class="invalid-feedback d-block">{{ $message }}</div>
                  @enderror
                @endif

                <div class="form-text">
                  <i class="bx bx-info-circle me-1"></i>
                  Search by student name or ID number.
                </div>
              </div>

              <div class="col-md-4 mb-3">
                <label class="form-label">Current Attendance</label>
                <div class="card border-0 bg-label-secondary">
                  <div class="card-body py-3 text-center">
                    @if($selectedStudent)
                      <h3 class="mb-0
                                                @if($selectedStudent->current_attendance_rate < 75) text-danger
                                                @elseif($selectedStudent->current_attendance_rate < 85) text-warning
                                                @else text-success
                                                @endif">
                        {{ number_format($selectedStudent->current_attendance_rate ?? 0, 1) }}%
                      </h3>
                    @else
                      <h3 class="mb-0 text-muted">--%</h3>
                    @endif
                    <small class="text-muted">Last 30 days</small>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Plan Configuration -->
        <div class="card mb-4">
          <div class="card-header">
            <h5 class="mb-0">Plan Configuration</h5>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="plan_type" class="form-label">
                  Plan Type <span class="text-danger">*</span>
                </label>
                <select wire:model="plan_type" id="plan_type"
                        class="form-select @error('plan_type') is-invalid @enderror">
                  <option value="">Select plan type...</option>
                  <option value="improvement">Improvement Plan</option>
                  <option value="monitoring">Monitoring Plan</option>
                  <option value="intervention">Intervention Plan</option>
                  <option value="reintegration">Reintegration Plan</option>
                  <option value="early_warning">Early Warning Plan</option>
                </select>
                @error('plan_type')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-md-6 mb-3">
                <label for="target_attendance_rate" class="form-label">
                  Target Attendance Rate (%) <span class="text-danger">*</span>
                </label>
                <input
                  type="number"
                  wire:model="target_attendance_rate"
                  id="target_attendance_rate"
                  class="form-control @error('target_attendance_rate') is-invalid @enderror"
                  min="70"
                  max="100"
                  step="0.1"
                >
                @error('target_attendance_rate')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Realistic target attendance percentage</div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="start_date" class="form-label">
                  Plan Start Date <span class="text-danger">*</span>
                </label>
                <input
                  type="date"
                  wire:model="start_date"
                  id="start_date"
                  class="form-control @error('start_date') is-invalid @enderror"
                >
                @error('start_date')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-md-6 mb-3">
                <label for="end_date" class="form-label">Plan End Date</label>
                <input
                  type="date"
                  wire:model="end_date"
                  id="end_date"
                  class="form-control"
                >
                <div class="form-text">Leave blank for ongoing plan</div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="review_frequency" class="form-label">
                  Review Frequency <span class="text-danger">*</span>
                </label>
                <select wire:model="review_frequency" id="review_frequency" class="form-select">
                  <option value="daily">Daily</option>
                  <option value="weekly">Weekly</option>
                  <option value="biweekly">Bi-weekly</option>
                  <option value="monthly">Monthly</option>
                </select>
              </div>

              <div class="col-md-6 mb-3">
                <label for="next_review_date" class="form-label">Next Review Date</label>
                <input
                  type="date"
                  wire:model="next_review_date"
                  id="next_review_date"
                  class="form-control"
                >
              </div>
            </div>
          </div>
        </div>

        <!-- Issues and Analysis -->
        <div class="card mb-4">
          <div class="card-header">
            <h5 class="mb-0">Issues Analysis</h5>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label for="issues_identified" class="form-label">
                Issues Identified <span class="text-danger">*</span>
              </label>
              <textarea
                wire:model="issues_identified"
                id="issues_identified"
                class="form-control @error('issues_identified') is-invalid @enderror"
                rows="4"
                placeholder="Describe the specific attendance issues..."
              ></textarea>
              @error('issues_identified')
              <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            <div class="mb-3">
              <label for="root_causes" class="form-label">Potential Root Causes</label>
              <textarea
                wire:model="root_causes"
                id="root_causes"
                class="form-control"
                rows="3"
                placeholder="What might be causing these issues?"
              ></textarea>
            </div>

            <div class="mb-3">
              <label for="barriers_to_attendance" class="form-label">Barriers to Attendance</label>
              <input
                type="text"
                wire:model="barriers_to_attendance"
                id="barriers_to_attendance"
                class="form-control"
                placeholder="e.g., Transportation, Health, Family issues"
              >
              <div class="form-text">Add barriers separated by commas</div>
            </div>
          </div>
        </div>

        <!-- Improvement Strategies -->
        <div class="card mb-4">
          <div class="card-header">
            <h5 class="mb-0">Improvement Strategies</h5>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label for="strategies" class="form-label">Strategies and Interventions</label>
              <input
                type="text"
                wire:model="strategies"
                id="strategies"
                class="form-control"
                placeholder="e.g., Daily check-ins, Parent meetings"
              >
              <div class="form-text">Add strategies separated by commas</div>
            </div>

            <div class="mb-3">
              <label for="support_required" class="form-label">Support Required</label>
              <input
                type="text"
                wire:model="support_required"
                id="support_required"
                class="form-control"
                placeholder="e.g., Counseling, Transportation"
              >
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="responsible_staff" class="form-label">Responsible Staff</label>
                <select
                  wire:model="responsible_staff"
                  id="responsible_staff"
                  class="form-select"
                  multiple
                >
                  @foreach($staffMembers as $member)
                    <option value="{{ $member->id }}">
                      {{ $member->name }} - {{ $member->role }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-6 mb-3">
                <label for="parent_involvement" class="form-label">Parent/Guardian Involvement</label>
                <select wire:model="parent_involvement" id="parent_involvement" class="form-select">
                  <option value="none">Not Required</option>
                  <option value="informed">Keep Informed</option>
                  <option value="meeting">Schedule Meeting</option>
                  <option value="daily_contact">Daily Contact</option>
                  <option value="home_visit">Home Visit Required</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <!-- Success Criteria -->
        <div class="card mb-4">
          <div class="card-header">
            <h5 class="mb-0">Success Criteria & Goals</h5>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label for="success_criteria" class="form-label">Success Criteria</label>
              <textarea
                wire:model="success_criteria"
                id="success_criteria"
                class="form-control"
                rows="3"
                placeholder="How will we measure success?"
              ></textarea>
            </div>

            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="weekly_goal" class="form-label">Weekly Goal (%)</label>
                <input
                  type="number"
                  wire:model="weekly_goal"
                  id="weekly_goal"
                  class="form-control"
                  min="0"
                  max="100"
                  step="0.1"
                >
              </div>

              <div class="col-md-4 mb-3">
                <label for="monthly_goal" class="form-label">Monthly Goal (%)</label>
                <input
                  type="number"
                  wire:model="monthly_goal"
                  id="monthly_goal"
                  class="form-control"
                  min="0"
                  max="100"
                  step="0.1"
                >
              </div>

              <div class="col-md-4 mb-3">
                <label for="improvement_timeline" class="form-label">Expected Timeline</label>
                <select wire:model="improvement_timeline" id="improvement_timeline" class="form-select">
                  <option value="2_weeks">2 weeks</option>
                  <option value="1_month">1 month</option>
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
      <div class="col-lg-4">
        @if($selectedStudent)
          <div class="card mb-4">
            <div class="card-header">
              <h6 class="mb-0">Plan Summary</h6>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <strong class="d-block mb-1">Student:</strong>
                <small class="text-muted">
                  {{ $selectedStudent->first_name }} {{ $selectedStudent->surname }}
                </small>
              </div>
              @if($plan_type)
                <div class="mb-3">
                  <strong class="d-block mb-1">Plan Type:</strong>
                  <small class="text-muted">{{ ucfirst(str_replace('_', ' ', $plan_type)) }}</small>
                </div>
              @endif
              @if($target_attendance_rate && $selectedStudent->current_attendance_rate)
                <div class="mb-3">
                  <strong class="d-block mb-1">Target Improvement:</strong>
                  <div class="d-flex align-items-center justify-content-between">
                    <small class="text-muted">
                      {{ number_format($selectedStudent->current_attendance_rate, 1) }}% →
                      {{ number_format($target_attendance_rate, 1) }}%
                    </small>
                    <span class="badge bg-label-success">
                                            +{{ number_format($target_attendance_rate - $selectedStudent->current_attendance_rate, 1) }}%
                                        </span>
                  </div>
                </div>
              @endif
            </div>
          </div>
        @endif

        <!-- Tips -->
        <div class="card">
          <div class="card-header">
            <h6 class="mb-0">Planning Tips</h6>
          </div>
          <div class="card-body">
            <ul class="list-unstyled mb-0">
              <li class="mb-2">
                <i class="bx bx-check text-success me-2"></i>
                <small>Set realistic, achievable goals</small>
              </li>
              <li class="mb-2">
                <i class="bx bx-check text-success me-2"></i>
                <small>Involve parents/guardians when appropriate</small>
              </li>
              <li class="mb-2">
                <i class="bx bx-check text-success me-2"></i>
                <small>Identify root causes, not just symptoms</small>
              </li>
              <li class="mb-2">
                <i class="bx bx-check text-success me-2"></i>
                <small>Plan for regular review and adjustment</small>
              </li>
              <li class="mb-0">
                <i class="bx bx-check text-success me-2"></i>
                <small>Document everything for tracking</small>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Form Actions -->
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <a href="{{ route('attendance.plans.index') }}" class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i>Cancel
              </a>
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove>
                                    <i class="bx bx-check me-1"></i>Create Plan
                                </span>
                <span wire:loading>
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                                    Creating...
                                </span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<style>
  .hover-bg-light:hover {
    background-color: #f8f9fa;
  }
</style>
