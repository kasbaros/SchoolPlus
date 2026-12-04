{{--@extends('layouts/contentNavbarLayout')--}}

{{--@section('title', 'Academic Intervention - ' . $student->first_name . ' ' . $student->surname)--}}

{{--@section('vendor-style')--}}
{{--  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />--}}
{{--  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />--}}
{{--@endsection--}}

{{--@section('vendor-script')--}}
{{--  <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>--}}
{{--  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>--}}
{{--@endsection--}}

{{--@section('content')--}}
{{--  <div class="container-fluid">--}}
{{--    @include('_partials._page-header', [--}}
{{--        'pageTitle' => 'Academic Intervention',--}}
{{--        'breadcrumbs' => [--}}
{{--            ['text' => 'Students', 'url' => route('students.index')],--}}
{{--            ['text' => $student->first_name . ' ' . $student->surname, 'url' => route('students.show', $student->id)],--}}
{{--            ['text' => 'Intervention', 'url' => '#'],--}}
{{--        ],--}}
{{--        'headerMessage' => 'Create and manage academic intervention plan for ' . $student->first_name . ' ' . $student->surname,--}}
{{--        'iconToDisplay' => 'fas fa-user-graduate',--}}
{{--    ])--}}


{{--    <div class="row">--}}
{{--      <div class="col-lg-8">--}}
{{--        @if($existingInterventions->isEmpty())--}}
{{--          <!-- Create New Intervention Form -->--}}
{{--          <div class="card">--}}
{{--            <div class="card-header">--}}
{{--              <h5 class="mb-0">--}}
{{--                <i class="fas fa-plus-circle me-2"></i>Create New Intervention Plan--}}
{{--              </h5>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <form action="{{ route('students.intervention.create', $student->id) }}" method="POST"--}}
{{--                    id="interventionForm">--}}
{{--                @csrf--}}

{{--                <!-- Basic Information -->--}}
{{--                <div class="row mb-4">--}}
{{--                  <div class="col-md-6">--}}
{{--                    <label for="intervention_type" class="form-label">Intervention Type <span--}}
{{--                        class="text-danger">*</span></label>--}}
{{--                    <select class="form-select" id="intervention_type" name="intervention_type" required>--}}
{{--                      <option value="">Select intervention type...</option>--}}
{{--                      @foreach($interventionTypes as $key => $type)--}}
{{--                        <option value="{{ $key }}" {{ old('intervention_type') == $key ? 'selected' : '' }}>--}}
{{--                          {{ $type }}--}}
{{--                        </option>--}}
{{--                      @endforeach--}}
{{--                    </select>--}}
{{--                  </div>--}}
{{--                  <div class="col-md-6">--}}
{{--                    <label for="priority_level" class="form-label">Priority Level <span--}}
{{--                        class="text-danger">*</span></label>--}}
{{--                    <select class="form-select" id="priority_level" name="priority_level" required>--}}
{{--                      <option value="">Select priority...</option>--}}
{{--                      <option value="low" {{ old('priority_level') == 'low' ? 'selected' : '' }}>Low</option>--}}
{{--                      <option value="medium" {{ old('priority_level') == 'medium' ? 'selected' : '' }}>Medium</option>--}}
{{--                      <option value="high" {{ old('priority_level') == 'high' ? 'selected' : '' }}>High</option>--}}
{{--                      <option value="critical" {{ old('priority_level') == 'critical' ? 'selected' : '' }}>Critical--}}
{{--                      </option>--}}
{{--                    </select>--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <!-- Issues and Performance -->--}}
{{--                <div class="mb-4">--}}
{{--                  <label for="identified_issues" class="form-label">Issues Identified <span class="text-danger">*</span></label>--}}
{{--                  <textarea class="form-control" id="identified_issues" name="identified_issues" rows="3"--}}
{{--                            placeholder="Describe the specific academic issues that need intervention..."--}}
{{--                            required>{{ old('identified_issues') }}</textarea>--}}
{{--                </div>--}}

{{--                <div class="row mb-4">--}}
{{--                  <div class="col-md-6">--}}
{{--                    <label for="affected_subjects" class="form-label">Affected Subjects</label>--}}
{{--                    <select class="form-select" id="affected_subjects" name="affected_subjects[]" multiple>--}}
{{--                      @foreach($subjects as $subject)--}}
{{--                        <option value="{{ $subject->name }}"--}}
{{--                          {{ in_array($subject->name, old('affected_subjects', [])) ? 'selected' : '' }}>--}}
{{--                          {{ $subject->name }}--}}
{{--                        </option>--}}
{{--                      @endforeach--}}
{{--                    </select>--}}
{{--                  </div>--}}
{{--                  <div class="col-md-3">--}}
{{--                    <label for="current_performance" class="form-label">Current Performance (%)</label>--}}
{{--                    <input type="number" class="form-control" id="current_performance" name="current_performance"--}}
{{--                           min="0" max="100" step="0.1" value="{{ old('current_performance') }}"--}}
{{--                           placeholder="e.g., 45.5">--}}
{{--                  </div>--}}
{{--                  <div class="col-md-3">--}}
{{--                    <label for="target_performance" class="form-label">Target Performance (%)</label>--}}
{{--                    <input type="number" class="form-control" id="target_performance" name="target_performance"--}}
{{--                           min="0" max="100" step="0.1" value="{{ old('target_performance') }}"--}}
{{--                           placeholder="e.g., 75.0">--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <!-- Intervention Plan -->--}}
{{--                <div class="mb-4">--}}
{{--                  <label for="intervention_description" class="form-label">Intervention Description <span--}}
{{--                      class="text-danger">*</span></label>--}}
{{--                  <textarea class="form-control" id="intervention_description" name="intervention_description" rows="4"--}}
{{--                            placeholder="Describe the specific intervention strategies and activities..."--}}
{{--                            required>{{ old('intervention_description') }}</textarea>--}}
{{--                </div>--}}

{{--                <div class="mb-4">--}}
{{--                  <label for="strategies" class="form-label">Strategies to be Used</label>--}}
{{--                  <select class="form-select" id="strategies" name="strategies[]" multiple>--}}
{{--                    @foreach($commonStrategies as $key => $strategy)--}}
{{--                      <option value="{{ $key }}"--}}
{{--                        {{ in_array($key, old('strategies', [])) ? 'selected' : '' }}>--}}
{{--                        {{ $strategy }}--}}
{{--                      </option>--}}
{{--                    @endforeach--}}
{{--                  </select>--}}
{{--                  <div class="form-text">Select all applicable strategies</div>--}}
{{--                </div>--}}

{{--                <div class="row mb-4">--}}
{{--                  <div class="col-md-6">--}}
{{--                    <label for="resources_needed" class="form-label">Resources Needed</label>--}}
{{--                    <div id="resources-container">--}}
{{--                      <div class="input-group mb-2">--}}
{{--                        <input type="text" class="form-control" name="resources_needed[]"--}}
{{--                               placeholder="e.g., Additional workbooks" value="{{ old('resources_needed.0') }}">--}}
{{--                        <button class="btn btn-outline-secondary" type="button" onclick="addResource()">--}}
{{--                          <i class="fas fa-plus"></i>--}}
{{--                        </button>--}}
{{--                      </div>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                  <div class="col-md-6">--}}
{{--                    <label for="stakeholders" class="form-label">Stakeholders Involved</label>--}}
{{--                    <div id="stakeholders-container">--}}
{{--                      <div class="input-group mb-2">--}}
{{--                        <input type="text" class="form-control" name="stakeholders[]"--}}
{{--                               placeholder="e.g., Math Teacher, Parent" value="{{ old('stakeholders.0') }}">--}}
{{--                        <button class="btn btn-outline-secondary" type="button" onclick="addStakeholder()">--}}
{{--                          <i class="fas fa-plus"></i>--}}
{{--                        </button>--}}
{{--                      </div>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <!-- Timeline -->--}}
{{--                <div class="row mb-4">--}}
{{--                  <div class="col-md-4">--}}
{{--                    <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>--}}
{{--                    <input type="date" class="form-control" id="start_date" name="start_date"--}}
{{--                           value="{{ old('start_date', now()->format('Y-m-d')) }}" required>--}}
{{--                  </div>--}}
{{--                  <div class="col-md-4">--}}
{{--                    <label for="expected_end_date" class="form-label">Expected End Date <span--}}
{{--                        class="text-danger">*</span></label>--}}
{{--                    <input type="date" class="form-control" id="expected_end_date" name="expected_end_date"--}}
{{--                           value="{{ old('expected_end_date') }}" required>--}}
{{--                  </div>--}}
{{--                  <div class="col-md-4">--}}
{{--                    <label for="assigned_to" class="form-label">Assign To</label>--}}
{{--                    <select class="form-select" id="assigned_to" name="assigned_to">--}}
{{--                      <option value="">Select staff member...</option>--}}
{{--                      @foreach($staffMembers as $staff)--}}
{{--                        <option value="{{ $staff->id }}" {{ old('assigned_to') == $staff->id ? 'selected' : '' }}>--}}
{{--                          {{ $staff->first_name }} {{ $staff->last_name }}--}}
{{--                        </option>--}}
{{--                      @endforeach--}}
{{--                    </select>--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <!-- Milestones -->--}}
{{--                <div class="mb-4">--}}
{{--                  <div class="d-flex justify-content-between align-items-center mb-3">--}}
{{--                    <label class="form-label mb-0">Milestones (Optional)</label>--}}
{{--                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addMilestone()">--}}
{{--                      <i class="fas fa-plus me-1"></i>Add Milestone--}}
{{--                    </button>--}}
{{--                  </div>--}}
{{--                  <div id="milestones-container">--}}
{{--                    <!-- Milestones will be added here dynamically -->--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <div class="d-flex justify-content-between">--}}
{{--                  <a href="{{ route('students.show', $student->id) }}" class="btn btn-secondary">--}}
{{--                    <i class="fas fa-arrow-left me-2"></i>Back to Student--}}
{{--                  </a>--}}
{{--                  <button type="submit" class="btn btn-primary">--}}
{{--                    <i class="fas fa-plus me-2"></i>Create Intervention Plan--}}
{{--                  </button>--}}
{{--                </div>--}}
{{--              </form>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        @else--}}
{{--          <!-- Existing Interventions -->--}}
{{--          <div class="card">--}}
{{--            <div class="card-header d-flex justify-content-between align-items-center">--}}
{{--              <h5 class="mb-0">Existing Intervention Plans</h5>--}}
{{--              <button class="btn btn-primary" onclick="showCreateForm()">--}}
{{--                <i class="fas fa-plus me-2"></i>New Plan--}}
{{--              </button>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              @foreach($existingInterventions as $intervention)--}}
{{--                <div--}}
{{--                  class="card mb-3 border-start border-4 border-{{ $intervention->status === 'active' ? 'primary' : ($intervention->status === 'completed' ? 'success' : 'secondary') }}">--}}
{{--                  <div class="card-body">--}}
{{--                    <div class="row">--}}
{{--                      <div class="col-md-8">--}}
{{--                        <div class="d-flex align-items-center mb-2">--}}
{{--                          <h6--}}
{{--                            class="mb-0 me-2">{{ ucwords(str_replace('_', ' ', $intervention->intervention_type)) }}</h6>--}}
{{--                          <span--}}
{{--                            class="badge {{ $intervention->status_badge_class }}">{{ ucfirst($intervention->status) }}</span>--}}
{{--                          <span--}}
{{--                            class="badge {{ $intervention->priority_badge_class }} ms-1">{{ ucfirst($intervention->priority_level) }}</span>--}}
{{--                        </div>--}}

{{--                        <p class="mb-2"><strong>Issues:</strong> {{ Str::limit($intervention->identified_issues, 100) }}--}}
{{--                        </p>--}}

{{--                        <div class="row mb-2">--}}
{{--                          <div class="col-sm-6">--}}
{{--                            <small class="text-muted">Start: {{ $intervention->start_date->format('M d, Y') }}</small>--}}
{{--                          </div>--}}
{{--                          <div class="col-sm-6">--}}
{{--                            <small--}}
{{--                              class="text-muted">Due: {{ $intervention->expected_end_date->format('M d, Y') }}</small>--}}
{{--                            @if($intervention->is_overdue)--}}
{{--                              <span class="badge bg-danger ms-1">Overdue</span>--}}
{{--                            @elseif($intervention->is_due_soon)--}}
{{--                              <span class="badge bg-warning ms-1">Due Soon</span>--}}
{{--                            @endif--}}
{{--                          </div>--}}
{{--                        </div>--}}

{{--                        @if($intervention->assignedTo)--}}
{{--                          <small class="text-muted">Assigned--}}
{{--                            to: {{ $intervention->assignedTo->first_name }} {{ $intervention->assignedTo->last_name }}</small>--}}
{{--                        @endif--}}
{{--                      </div>--}}

{{--                      <div class="col-md-4">--}}
{{--                        <div class="text-end mb-3">--}}
{{--                          <h6>Progress: {{ $intervention->progress_percentage }}%</h6>--}}
{{--                          <div class="progress" style="height: 10px;">--}}
{{--                            <div--}}
{{--                              class="progress-bar bg-{{ $intervention->progress_percentage >= 75 ? 'success' : ($intervention->progress_percentage >= 50 ? 'warning' : 'danger') }}"--}}
{{--                              style="width: {{ $intervention->progress_percentage }}%"></div>--}}
{{--                          </div>--}}
{{--                        </div>--}}

{{--                        <div class="btn-group w-100" role="group">--}}
{{--                          <a href="{{ route('interventions.show', $intervention->id) }}"--}}
{{--                             class="btn btn-sm btn-outline-primary">--}}
{{--                            <i class="fas fa-eye"></i> View--}}
{{--                          </a>--}}
{{--                          @if($intervention->status !== 'completed')--}}
{{--                            <button class="btn btn-sm btn-outline-success"--}}
{{--                                    onclick="updateProgress({{ $intervention->id }})">--}}
{{--                              <i class="fas fa-chart-line"></i> Update--}}
{{--                            </button>--}}
{{--                          @endif--}}
{{--                        </div>--}}
{{--                      </div>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              @endforeach--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        @endif--}}
{{--      </div>--}}

{{--      <!-- Sidebar -->--}}
{{--      <div class="col-lg-4">--}}
{{--        <!-- Student Info -->--}}
{{--        <div class="card mb-3">--}}
{{--          <div class="card-header">--}}
{{--            <h6 class="mb-0">--}}
{{--              <i class="fas fa-user me-2"></i>Student Information--}}
{{--            </h6>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <div class="mb-2">--}}
{{--              <strong>Name:</strong> {{ $student->first_name }} {{ $student->surname }}--}}
{{--            </div>--}}
{{--            <div class="mb-2">--}}
{{--              <strong>Class:</strong> {{ $student->class->name ?? 'Not assigned' }}--}}
{{--            </div>--}}
{{--            <div class="mb-2">--}}
{{--              <strong>Current Academic Status:</strong>--}}
{{--              @if($student->fees_balance && $student->fees_balance > 0)--}}
{{--                <span class="badge bg-warning">Outstanding Fees</span>--}}
{{--              @else--}}
{{--                <span class="badge bg-success">Good Standing</span>--}}
{{--              @endif--}}
{{--            </div>--}}
{{--            @if($student->hasActiveInterventions())--}}
{{--              <div class="mb-2">--}}
{{--                <strong>Active Interventions:</strong>--}}
{{--                <span class="badge bg-info">{{ $student->activeInterventions()->count() }}</span>--}}
{{--              </div>--}}
{{--            @endif--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Intervention Guidelines -->--}}
{{--        <div class="card mb-3">--}}
{{--          <div class="card-header">--}}
{{--            <h6 class="mb-0">--}}
{{--              <i class="fas fa-lightbulb me-2"></i>Intervention Guidelines--}}
{{--            </h6>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <div class="small">--}}
{{--              <p><strong>Before Creating:</strong></p>--}}
{{--              <ul class="mb-2">--}}
{{--                <li>Identify specific learning difficulties</li>--}}
{{--                <li>Review recent academic performance</li>--}}
{{--                <li>Consider student's learning style</li>--}}
{{--                <li>Consult with relevant teachers</li>--}}
{{--              </ul>--}}

{{--              <p><strong>Setting Goals:</strong></p>--}}
{{--              <ul class="mb-2">--}}
{{--                <li>Make targets specific and measurable</li>--}}
{{--                <li>Set realistic timeframes</li>--}}
{{--                <li>Include parent/guardian involvement</li>--}}
{{--                <li>Plan regular progress reviews</li>--}}
{{--              </ul>--}}

{{--              <p><strong>Monitoring:</strong></p>--}}
{{--              <ul class="mb-0">--}}
{{--                <li>Update progress weekly</li>--}}
{{--                <li>Document all interactions</li>--}}
{{--                <li>Adjust strategies as needed</li>--}}
{{--                <li>Celebrate achievements</li>--}}
{{--              </ul>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Quick Stats -->--}}
{{--        @if($existingInterventions->isNotEmpty())--}}
{{--          <div class="card">--}}
{{--            <div class="card-header">--}}
{{--              <h6 class="mb-0">--}}
{{--                <i class="fas fa-chart-bar me-2"></i>Intervention History--}}
{{--              </h6>--}}
{{--            </div>--}}
{{--            <div class="card-body">--}}
{{--              <div class="row text-center">--}}
{{--                <div class="col-6">--}}
{{--                  <div class="border-end">--}}
{{--                    <h4 class="mb-1">{{ $existingInterventions->count() }}</h4>--}}
{{--                    <small class="text-muted">Total Plans</small>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--                <div class="col-6">--}}
{{--                  <h4 class="mb-1">{{ $existingInterventions->where('status', 'completed')->count() }}</h4>--}}
{{--                  <small class="text-muted">Completed</small>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <hr>--}}
{{--              <div class="row text-center">--}}
{{--                <div class="col-6">--}}
{{--                  <div class="border-end">--}}
{{--                    <h4--}}
{{--                      class="mb-1 text-success">{{ $existingInterventions->whereIn('success_level', ['successful', 'highly_successful'])->count() }}</h4>--}}
{{--                    <small class="text-muted">Successful</small>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--                <div class="col-6">--}}
{{--                  <h4--}}
{{--                    class="mb-1 text-primary">{{ $existingInterventions->whereIn('status', ['planned', 'active'])->count() }}</h4>--}}
{{--                  <small class="text-muted">Active</small>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        @endif--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </div>--}}

{{--  <!-- Progress Update Modal -->--}}
{{--  <div class="modal fade" id="progressModal" tabindex="-1">--}}
{{--    <div class="modal-dialog">--}}
{{--      <div class="modal-content">--}}
{{--        <div class="modal-header">--}}
{{--          <h5 class="modal-title">Update Progress</h5>--}}
{{--          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>--}}
{{--        </div>--}}
{{--        <form id="progressForm">--}}
{{--          <div class="modal-body">--}}
{{--            <div class="mb-3">--}}
{{--              <label for="progress_percentage" class="form-label">Progress Percentage</label>--}}
{{--              <input type="range" class="form-range" id="progress_percentage" name="progress_percentage"--}}
{{--                     min="0" max="100" value="0" oninput="updateProgressDisplay(this.value)">--}}
{{--              <div class="d-flex justify-content-between">--}}
{{--                <small>0%</small>--}}
{{--                <small id="progress-display">0%</small>--}}
{{--                <small>100%</small>--}}
{{--              </div>--}}
{{--            </div>--}}

{{--            <div class="mb-3">--}}
{{--              <label for="log_type" class="form-label">Update Type</label>--}}
{{--              <select class="form-select" id="log_type" name="log_type">--}}
{{--                <option value="progress_update">Progress Update</option>--}}
{{--                <option value="milestone_reached">Milestone Reached</option>--}}
{{--                <option value="strategy_change">Strategy Change</option>--}}
{{--                <option value="resource_added">Resource Added</option>--}}
{{--                <option value="review_meeting">Review Meeting</option>--}}
{{--                <option value="other">Other</option>--}}
{{--              </select>--}}
{{--            </div>--}}

{{--            <div class="mb-3">--}}
{{--              <label for="progress_notes" class="form-label">Progress Notes</label>--}}
{{--              <textarea class="form-control" id="progress_notes" name="progress_notes" rows="3"--}}
{{--                        placeholder="Describe the progress made, challenges faced, or changes implemented..."--}}
{{--                        required></textarea>--}}
{{--            </div>--}}

{{--            <div class="mb-3">--}}
{{--              <label for="performance_score" class="form-label">Current Performance Score (Optional)</label>--}}
{{--              <input type="number" class="form-control" id="performance_score" name="performance_score"--}}
{{--                     min="0" max="100" step="0.1" placeholder="e.g., 67.5">--}}
{{--            </div>--}}
{{--          </div>--}}
{{--          <div class="modal-footer">--}}
{{--            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>--}}
{{--            <button type="submit" class="btn btn-primary">Update Progress</button>--}}
{{--          </div>--}}
{{--        </form>--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </div>--}}
{{--@endsection--}}

{{--@section('page-script')--}}
{{--  <script>--}}
{{--    let milestoneCount = 0;--}}
{{--    let currentInterventionId = null;--}}

{{--    document.addEventListener('DOMContentLoaded', function() {--}}
{{--      $('#affected_subjects, #strategies, #assigned_to').select2({--}}
{{--        placeholder: function() {--}}
{{--          return $(this).data('placeholder') || 'Select options...';--}}
{{--        },--}}
{{--        allowClear: true--}}
{{--      });--}}

{{--      document.getElementById('start_date').addEventListener('change', function() {--}}
{{--        const startDate = new Date(this.value);--}}
{{--        const endDateInput = document.getElementById('expected_end_date');--}}

{{--        const minEndDate = new Date(startDate);--}}
{{--        minEndDate.setDate(minEndDate.getDate() + 1);--}}
{{--        endDateInput.min = minEndDate.toISOString().split('T')[0];--}}

{{--        if (endDateInput.value && new Date(endDateInput.value) <= startDate) {--}}
{{--          endDateInput.value = minEndDate.toISOString().split('T')[0];--}}
{{--        }--}}
{{--      });--}}

{{--      document.getElementById('current_performance').addEventListener('change', function() {--}}
{{--        const current = parseFloat(this.value);--}}
{{--        const targetInput = document.getElementById('target_performance');--}}

{{--        if (current && targetInput.value) {--}}
{{--          const target = parseFloat(targetInput.value);--}}
{{--          if (target <= current) {--}}
{{--            targetInput.setCustomValidity('Target performance must be higher than current performance');--}}
{{--          } else {--}}
{{--            targetInput.setCustomValidity('');--}}
{{--          }--}}
{{--        }--}}
{{--      });--}}

{{--      document.getElementById('target_performance').addEventListener('change', function() {--}}
{{--        const target = parseFloat(this.value);--}}
{{--        const currentInput = document.getElementById('current_performance');--}}

{{--        if (target && currentInput.value) {--}}
{{--          const current = parseFloat(currentInput.value);--}}
{{--          if (target <= current) {--}}
{{--            this.setCustomValidity('Target performance must be higher than current performance');--}}
{{--          } else {--}}
{{--            this.setCustomValidity('');--}}
{{--            currentInput.setCustomValidity('');--}}
{{--          }--}}
{{--        }--}}
{{--      });--}}
{{--    });--}}

{{--    function addResource() {--}}
{{--      const container = document.getElementById('resources-container');--}}
{{--      const div = document.createElement('div');--}}
{{--      div.className = 'input-group mb-2';--}}
{{--      div.innerHTML = `--}}
{{--        <input type="text" class="form-control" name="resources_needed[]" placeholder="Enter resource needed">--}}
{{--        <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove()">--}}
{{--            <i class="fas fa-times"></i>--}}
{{--        </button>--}}
{{--    `;--}}
{{--      container.appendChild(div);--}}
{{--    }--}}

{{--    function addStakeholder() {--}}
{{--      const container = document.getElementById('stakeholders-container');--}}
{{--      const div = document.createElement('div');--}}
{{--      div.className = 'input-group mb-2';--}}
{{--      div.innerHTML = `--}}
{{--        <input type="text" class="form-control" name="stakeholders[]" placeholder="Enter stakeholder name">--}}
{{--        <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove()">--}}
{{--            <i class="fas fa-times"></i>--}}
{{--        </button>--}}
{{--    `;--}}
{{--      container.appendChild(div);--}}
{{--    }--}}

{{--    function addMilestone() {--}}
{{--      const container = document.getElementById('milestones-container');--}}
{{--      const div = document.createElement('div');--}}
{{--      div.className = 'card mb-2';--}}
{{--      div.innerHTML = `--}}
{{--        <div class="card-body">--}}
{{--            <div class="row">--}}
{{--                <div class="col-md-4">--}}
{{--                    <input type="text" class="form-control" name="milestones[${milestoneCount}][title]"--}}
{{--                           placeholder="Milestone title" required>--}}
{{--                </div>--}}
{{--                <div class="col-md-3">--}}
{{--                    <input type="date" class="form-control" name="milestones[${milestoneCount}][date]" required>--}}
{{--                </div>--}}
{{--                <div class="col-md-4">--}}
{{--                    <input type="text" class="form-control" name="milestones[${milestoneCount}][description]"--}}
{{--                           placeholder="Description">--}}
{{--                </div>--}}
{{--                <div class="col-md-1">--}}
{{--                    <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="this.closest('.card').remove()">--}}
{{--                        <i class="fas fa-times"></i>--}}
{{--                    </button>--}}
{{--                </div>--}}
{{--            </div>--}}
{{--        </div>--}}
{{--    `;--}}
{{--      container.appendChild(div);--}}
{{--      milestoneCount++;--}}
{{--    }--}}

{{--    function showCreateForm() {--}}
{{--    }--}}

{{--    function updateProgress(interventionId) {--}}
{{--      currentInterventionId = interventionId;--}}
{{--      document.getElementById('progressForm').reset();--}}
{{--      document.getElementById('progress-display').textContent = '0%';--}}
{{--      new bootstrap.Modal(document.getElementById('progressModal')).show();--}}
{{--    }--}}

{{--    function updateProgressDisplay(value) {--}}
{{--      document.getElementById('progress-display').textContent = value + '%';--}}
{{--    }--}}

{{--    document.getElementById('progressForm').addEventListener('submit', function(e) {--}}
{{--      e.preventDefault();--}}

{{--      if (!currentInterventionId) {--}}
{{--        return;--}}
{{--      }--}}

{{--      const formData = new FormData(this);--}}

{{--      fetch(`/interventions/${currentInterventionId}/progress`, {--}}
{{--        method: 'PUT',--}}
{{--        headers: {--}}
{{--          'X-CSRF-TOKEN': '{{ csrf_token() }}',--}}
{{--          'Content-Type': 'application/json'--}}
{{--        },--}}
{{--        body: JSON.stringify({--}}
{{--          progress_percentage: formData.get('progress_percentage'),--}}
{{--          progress_notes: formData.get('progress_notes'),--}}
{{--          performance_score: formData.get('performance_score'),--}}
{{--          log_type: formData.get('log_type')--}}
{{--        })--}}
{{--      })--}}
{{--        .then(response => response.json())--}}
{{--        .then(data => {--}}
{{--          if (data.success || response.ok) {--}}
{{--            location.reload();--}}
{{--          } else {--}}
{{--          }--}}
{{--        })--}}
{{--        .catch(error => {--}}
{{--          console.error('Error:', error);--}}
{{--        });--}}
{{--    });--}}
{{--  </script>--}}
{{--@endsection--}}


@extends('layouts/contentNavbarLayout')

@section('title', 'Academic Intervention - ' . $student->first_name . ' ' . $student->surname)

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
@endsection

@section('page-style')
  <style>
    :root {
      --int-primary: #7c3aed;
      --int-primary-light: #8b5cf6;
      --int-primary-soft: rgba(124, 58, 237, 0.1);
      --int-primary-glow: rgba(124, 58, 237, 0.15);
      --int-success: #059669;
      --int-success-soft: rgba(5, 150, 105, 0.1);
      --int-danger: #dc2626;
      --int-danger-soft: rgba(220, 38, 38, 0.1);
      --int-warning: #d97706;
      --int-warning-soft: rgba(217, 119, 6, 0.1);
      --int-info: #0284c7;
      --int-info-soft: rgba(2, 132, 199, 0.1);
      --int-surface: #ffffff;
      --int-surface-alt: #f8fafc;
      --int-border: #e2e8f0;
      --int-border-light: #f1f5f9;
      --int-text: #1e293b;
      --int-text-muted: #64748b;
      --int-text-light: #94a3b8;
      --int-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
      --int-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
      --int-radius: 12px;
      --int-radius-sm: 8px;
      --int-transition: all 0.2s ease;
    }

    .int-page-header {
      background: linear-gradient(135deg, var(--int-surface) 0%, var(--int-surface-alt) 100%);
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius);
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .int-page-header-left {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .int-page-icon {
      width: 56px;
      height: 56px;
      background: var(--int-primary-soft);
      border-radius: var(--int-radius);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--int-primary);
      font-size: 1.5rem;
    }

    .int-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--int-text);
      margin: 0 0 0.25rem 0;
    }

    .int-page-subtitle {
      color: var(--int-text-muted);
      font-size: 0.875rem;
      margin: 0;
    }

    .int-student-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      background: var(--int-primary-soft);
      color: var(--int-primary);
      padding: 0.5rem 1rem;
      border-radius: 50px;
      font-weight: 600;
      font-size: 0.875rem;
    }

    .int-student-badge i {
      font-size: 1rem;
    }

    .int-main-container {
      display: grid;
      grid-template-columns: 1fr 360px;
      gap: 1.5rem;
      min-height: calc(100vh - 280px);
    }

    @media (max-width: 1199px) {
      .int-main-container {
        grid-template-columns: 1fr;
      }
    }

    .int-card {
      background: var(--int-surface);
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius);
      box-shadow: var(--int-shadow);
    }

    .int-card-header {
      padding: 1.25rem 1.5rem;
      border-bottom: 1px solid var(--int-border-light);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .int-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--int-text);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .int-card-title i {
      color: var(--int-primary);
    }

    .int-card-body {
      padding: 1.5rem;
    }

    /* Form Styling */
    .int-form-section {
      margin-bottom: 2rem;
    }

    .int-form-section:last-child {
      margin-bottom: 0;
    }

    .int-form-section-title {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--int-primary);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 1rem;
      padding-bottom: 0.5rem;
      border-bottom: 2px solid var(--int-primary-soft);
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .int-form-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .int-form-group {
      margin-bottom: 1rem;
    }

    .int-form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--int-text);
      margin-bottom: 0.5rem;
    }

    .int-form-label .required {
      color: var(--int-danger);
    }

    .int-form-control {
      width: 100%;
      padding: 0.625rem 0.875rem;
      font-size: 0.875rem;
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius-sm);
      background: var(--int-surface);
      color: var(--int-text);
      transition: var(--int-transition);
    }

    .int-form-control:focus {
      outline: none;
      border-color: var(--int-primary);
      box-shadow: 0 0 0 3px var(--int-primary-soft);
    }

    .int-form-control::placeholder {
      color: var(--int-text-light);
    }

    textarea.int-form-control {
      resize: vertical;
      min-height: 100px;
    }

    .int-form-hint {
      font-size: 0.75rem;
      color: var(--int-text-muted);
      margin-top: 0.25rem;
    }

    /* Dynamic Fields */
    .int-dynamic-field {
      display: flex;
      gap: 0.5rem;
      margin-bottom: 0.5rem;
    }

    .int-dynamic-field input {
      flex: 1;
    }

    .int-add-btn {
      display: inline-flex;
      align-items: center;
      gap: 0.25rem;
      font-size: 0.8rem;
      color: var(--int-primary);
      background: transparent;
      border: 1px dashed var(--int-primary);
      border-radius: var(--int-radius-sm);
      padding: 0.375rem 0.75rem;
      cursor: pointer;
      transition: var(--int-transition);
    }

    .int-add-btn:hover {
      background: var(--int-primary-soft);
    }

    .int-remove-btn {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--int-danger-soft);
      color: var(--int-danger);
      border: none;
      border-radius: var(--int-radius-sm);
      cursor: pointer;
      transition: var(--int-transition);
    }

    .int-remove-btn:hover {
      background: var(--int-danger);
      color: white;
    }

    /* Buttons */
    .int-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      padding: 0.625rem 1.25rem;
      font-size: 0.875rem;
      font-weight: 500;
      border-radius: var(--int-radius-sm);
      border: none;
      cursor: pointer;
      transition: var(--int-transition);
      text-decoration: none;
    }

    .int-btn-primary {
      background: var(--int-primary);
      color: white;
    }

    .int-btn-primary:hover {
      background: var(--int-primary-light);
      color: white;
    }

    .int-btn-secondary {
      background: var(--int-surface-alt);
      color: var(--int-text);
      border: 1px solid var(--int-border);
    }

    .int-btn-secondary:hover {
      background: var(--int-border-light);
      color: var(--int-text);
    }

    .int-btn-success {
      background: var(--int-success);
      color: white;
    }

    .int-btn-success:hover {
      background: #047857;
      color: white;
    }

    .int-form-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-top: 1.5rem;
      border-top: 1px solid var(--int-border-light);
      margin-top: 1.5rem;
    }

    /* Sidebar */
    .int-sidebar {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    .int-student-card {
      text-align: center;
      padding: 1.5rem;
    }

    .int-student-avatar {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: var(--int-primary-soft);
      color: var(--int-primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.75rem;
      font-weight: 600;
      margin: 0 auto 1rem;
    }

    .int-student-name {
      font-size: 1.125rem;
      font-weight: 600;
      color: var(--int-text);
      margin-bottom: 0.25rem;
    }

    .int-student-class {
      color: var(--int-text-muted);
      font-size: 0.875rem;
      margin-bottom: 1rem;
    }

    .int-student-stats {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 0.75rem;
      margin-top: 1rem;
      padding-top: 1rem;
      border-top: 1px solid var(--int-border-light);
    }

    .int-stat-item {
      text-align: center;
    }

    .int-stat-value {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--int-text);
    }

    .int-stat-label {
      font-size: 0.75rem;
      color: var(--int-text-muted);
    }

    /* Existing Interventions */
    .int-intervention-item {
      padding: 1rem;
      border: 1px solid var(--int-border);
      border-radius: var(--int-radius-sm);
      margin-bottom: 0.75rem;
      transition: var(--int-transition);
      position: relative;
    }

    .int-intervention-item:hover {
      border-color: var(--int-primary);
      box-shadow: var(--int-shadow);
    }

    .int-intervention-item.active {
      border-left: 3px solid var(--int-primary);
    }

    .int-intervention-item.completed {
      border-left: 3px solid var(--int-success);
    }

    .int-intervention-item.overdue {
      border-left: 3px solid var(--int-danger);
    }

    .int-intervention-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 0.5rem;
    }

    .int-intervention-type {
      font-weight: 600;
      color: var(--int-text);
      font-size: 0.9rem;
    }

    .int-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.25rem 0.5rem;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 50px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    .int-badge-active {
      background: var(--int-primary-soft);
      color: var(--int-primary);
    }

    .int-badge-completed {
      background: var(--int-success-soft);
      color: var(--int-success);
    }

    .int-badge-overdue {
      background: var(--int-danger-soft);
      color: var(--int-danger);
    }

    .int-intervention-meta {
      font-size: 0.8rem;
      color: var(--int-text-muted);
      margin-bottom: 0.75rem;
    }

    .int-progress-bar {
      height: 6px;
      background: var(--int-border-light);
      border-radius: 3px;
      overflow: hidden;
    }

    .int-progress-fill {
      height: 100%;
      border-radius: 3px;
      transition: width 0.3s ease;
    }

    .int-progress-fill.low {
      background: var(--int-danger);
    }

    .int-progress-fill.medium {
      background: var(--int-warning);
    }

    .int-progress-fill.high {
      background: var(--int-success);
    }

    .int-intervention-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 0.75rem;
    }

    .int-progress-text {
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--int-text);
    }

    .int-intervention-actions {
      display: flex;
      gap: 0.5rem;
    }

    .int-action-btn {
      width: 28px;
      height: 28px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 6px;
      border: 1px solid var(--int-border);
      background: var(--int-surface);
      color: var(--int-text-muted);
      cursor: pointer;
      transition: var(--int-transition);
      text-decoration: none;
    }

    .int-action-btn:hover {
      background: var(--int-primary-soft);
      border-color: var(--int-primary);
      color: var(--int-primary);
    }

    /* Guidelines */
    .int-guidelines-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .int-guidelines-list li {
      padding: 0.5rem 0;
      padding-left: 1.5rem;
      position: relative;
      font-size: 0.85rem;
      color: var(--int-text-muted);
      border-bottom: 1px solid var(--int-border-light);
    }

    .int-guidelines-list li:last-child {
      border-bottom: none;
    }

    .int-guidelines-list li::before {
      content: '✓';
      position: absolute;
      left: 0;
      color: var(--int-success);
      font-weight: bold;
    }

    /* Alert */
    .int-alert {
      padding: 0.75rem 1rem;
      border-radius: var(--int-radius-sm);
      font-size: 0.85rem;
      display: flex;
      align-items: flex-start;
      gap: 0.5rem;
      margin-bottom: 1rem;
    }

    .int-alert-warning {
      background: var(--int-warning-soft);
      color: #92400e;
      border: 1px solid rgba(217, 119, 6, 0.2);
    }

    .int-alert i {
      margin-top: 0.1rem;
    }

    /* Select2 Override */
    .select2-container--default .select2-selection--multiple {
      border: 1px solid var(--int-border) !important;
      border-radius: var(--int-radius-sm) !important;
      min-height: 38px !important;
    }

    .select2-container--default.select2-container--focus .select2-selection--multiple {
      border-color: var(--int-primary) !important;
      box-shadow: 0 0 0 3px var(--int-primary-soft) !important;
    }

    .select2-container--default .select2-selection--single {
      border: 1px solid var(--int-border) !important;
      border-radius: var(--int-radius-sm) !important;
      height: 38px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 36px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 36px !important;
    }

    @media (max-width: 767px) {
      .int-page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .int-form-row {
        grid-template-columns: 1fr;
      }

      .int-form-actions {
        flex-direction: column;
        gap: 1rem;
      }

      .int-form-actions .sp-button {
        width: 100%;
      }
    }

    /* Kit bridge: inside the SP kit the --int-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --int-border: var(--tk-border);
      --int-border-light: var(--tk-border);
      --int-danger: var(--tk-bad);
      --int-danger-soft: var(--tk-bad-soft);
      --int-primary: var(--tk-primary);
      --int-primary-glow: var(--tk-primary-soft);
      --int-primary-light: var(--tk-primary-strong);
      --int-primary-soft: var(--tk-primary-soft);
      --int-radius: var(--tk-radius);
      --int-success: var(--tk-ok);
      --int-success-soft: var(--tk-ok-soft);
      --int-surface: var(--tk-surface);
      --int-surface-alt: var(--tk-surface-2);
      --int-text: var(--tk-ink);
      --int-text-light: var(--tk-ink-3);
      --int-text-muted: var(--tk-ink-3);
      --int-warning: var(--tk-warn);
      --int-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --int-info: #93c5fd;
      --int-info-soft: rgba(59, 130, 246, .14);
      --int-shadow: 0 4px 12px rgba(0, 0, 0, .3);
      --int-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
    }
        @media (max-width: 767.98px) {
      .int-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
  <div class="container-fluid sp-page">
    <x-sp.page-header eyebrow="Students" title="Academic Intervention" lede="Create and manage intervention plans for student success">
      <x-slot:actions>
        <a href="{{ route('students.show', $student->id) }}" class="sp-button sp-quiet">
          <i class="bx bxs-graduation" aria-hidden="true"></i> {{ $student->first_name }} {{ $student->surname }}
        </a>
      </x-slot:actions>
    </x-sp.page-header>


    <div class="int-main-container">
      <!-- Main Content -->
      <div class="int-main-content">
        <div class="int-card">
          <div class="int-card-header">
            <h5 class="int-card-title">
              <i class="fas fa-plus-circle"></i>
              Create Intervention Plan
            </h5>
          </div>
          <div class="int-card-body">
            <form action="{{ route('students.intervention.create', $student->id) }}" method="POST"
                  id="interventionForm">
              @csrf

              <!-- Basic Information Section -->
              <div class="int-form-section">
                <div class="int-form-section-title">
                  <i class="fas fa-info-circle"></i>
                  Basic Information
                </div>

                <div class="int-form-row">
                  <div class="int-form-group">
                    <label class="int-form-label">
                      Intervention Type <span class="required">*</span>
                    </label>
                    <select class="int-form-control" id="intervention_type" name="intervention_type" required>
                      <option value="">Select intervention type...</option>
                      @foreach($interventionTypes as $key => $type)
                        <option value="{{ $key }}" {{ old('intervention_type') == $key ? 'selected' : '' }}>
                          {{ $type }}
                        </option>
                      @endforeach
                    </select>
                  </div>

                  <div class="int-form-group">
                    <label class="int-form-label">
                      Priority Level <span class="required">*</span>
                    </label>
                    <select class="int-form-control" id="priority_level" name="priority_level" required>
                      <option value="">Select priority...</option>
                      <option value="low" {{ old('priority_level') == 'low' ? 'selected' : '' }}>🟢 Low</option>
                      <option value="medium" {{ old('priority_level') == 'medium' ? 'selected' : '' }}>🟡 Medium</option>
                      <option value="high" {{ old('priority_level') == 'high' ? 'selected' : '' }}>🟠 High</option>
                      <option value="critical" {{ old('priority_level') == 'critical' ? 'selected' : '' }}>🔴 Critical
                      </option>
                    </select>
                  </div>
                </div>

                <div class="int-form-group">
                  <label class="int-form-label">
                    Issues Identified <span class="required">*</span>
                  </label>
                  <textarea class="int-form-control" id="identified_issues" name="identified_issues" rows="3"
                            placeholder="Describe the specific academic issues that need intervention..."
                            required>{{ old('identified_issues') }}</textarea>
                  <div class="int-form-hint">Be specific about the challenges the student is facing</div>
                </div>
              </div>

              <!-- Academic Details Section -->
              <div class="int-form-section">
                <div class="int-form-section-title">
                  <i class="fas fa-book"></i>
                  Academic Details
                </div>

                @if(isset($subjectsWarning) && $subjectsWarning)
                  <div class="int-alert int-alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>{{ $subjectsWarning }}</span>
                  </div>
                @endif

                <div class="int-form-row">
                  <div class="int-form-group">
                    <label class="int-form-label">Affected Subjects</label>
                    <select class="int-form-control" id="affected_subjects" name="affected_subjects[]" multiple>
                      @foreach($subjects as $subject)
                        <option value="{{ $subject->name }}"
                          {{ in_array($subject->name, old('affected_subjects', [])) ? 'selected' : '' }}>
                          {{ $subject->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>

                <div class="int-form-row">
                  <div class="int-form-group">
                    <label class="int-form-label">Current Performance (%)</label>
                    <input type="number" class="int-form-control" id="current_performance" name="current_performance"
                           min="0" max="100" step="0.1" value="{{ old('current_performance') }}"
                           placeholder="e.g., 45.5">
                  </div>

                  <div class="int-form-group">
                    <label class="int-form-label">Target Performance (%)</label>
                    <input type="number" class="int-form-control" id="target_performance" name="target_performance"
                           min="0" max="100" step="0.1" value="{{ old('target_performance') }}"
                           placeholder="e.g., 75.0">
                  </div>
                </div>
              </div>

              <!-- Intervention Plan Section -->
              <div class="int-form-section">
                <div class="int-form-section-title">
                  <i class="fas fa-clipboard-list"></i>
                  Intervention Plan
                </div>

                <div class="int-form-group">
                  <label class="int-form-label">
                    Intervention Description <span class="required">*</span>
                  </label>
                  <textarea class="int-form-control" id="intervention_description" name="intervention_description"
                            rows="4"
                            placeholder="Describe the intervention strategies and activities planned..."
                            required>{{ old('intervention_description') }}</textarea>
                </div>

                <div class="int-form-group">
                  <label class="int-form-label">Strategies to Use</label>
                  <select class="int-form-control" id="strategies" name="strategies[]" multiple>
                    @foreach($commonStrategies as $key => $strategy)
                      <option value="{{ $key }}" {{ in_array($key, old('strategies', [])) ? 'selected' : '' }}>
                        {{ $strategy }}
                      </option>
                    @endforeach
                  </select>
                  <div class="int-form-hint">Select all applicable strategies</div>
                </div>

                <div class="int-form-row">
                  <div class="int-form-group">
                    <label class="int-form-label">Resources Needed</label>
                    <div id="resources-container">
                      <div class="int-dynamic-field">
                        <input type="text" class="int-form-control" name="resources_needed[]"
                               placeholder="e.g., Additional workbooks" value="{{ old('resources_needed.0') }}">
                        <button type="button" class="int-add-btn" onclick="addResource()">
                          <i class="bx bx-plus-circle"></i>
                        </button>
                      </div>
                    </div>
                  </div>

                  <div class="int-form-group">
                    <label class="int-form-label">Stakeholders Involved</label>
                    <div id="stakeholders-container">
                      <div class="int-dynamic-field">
                        <input type="text" class="int-form-control" name="stakeholders[]"
                               placeholder="e.g., Math Teacher, Parent" value="{{ old('stakeholders.0') }}">
                        <button type="button" class="int-add-btn" onclick="addStakeholder()">
                          <i class="bx bx-plus-circle"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Timeline Section -->
              <div class="int-form-section">
                <div class="int-form-section-title">
                  <i class="fas fa-calendar-alt"></i>
                  Timeline & Assignment
                </div>

                <div class="int-form-row">
                  <div class="int-form-group">
                    <label class="int-form-label">
                      Start Date <span class="required">*</span>
                    </label>
                    <input type="date" class="int-form-control" id="start_date" name="start_date"
                           value="{{ old('start_date', now()->format('Y-m-d')) }}" required>
                  </div>

                  <div class="int-form-group">
                    <label class="int-form-label">
                      Expected End Date <span class="required">*</span>
                    </label>
                    <input type="date" class="int-form-control" id="expected_end_date" name="expected_end_date"
                           value="{{ old('expected_end_date') }}" required>
                  </div>

                  <div class="int-form-group">
                    <label class="int-form-label">Assign To</label>
                    <select class="int-form-control" id="assigned_to" name="assigned_to">
                      <option value="">Select staff member...</option>
                      @foreach($staffMembers as $staff)
                        <option value="{{ $staff->id }}" {{ old('assigned_to') == $staff->id ? 'selected' : '' }}>
                          {{ $staff->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>

              <!-- Form Actions -->
              <div class="int-form-actions">
                <a href="{{ route('students.show', $student->id) }}" class="sp-button sp-quiet">
                  <i class="fas fa-arrow-left"></i>
                  Back to Student
                </a>
                <button type="submit" class="sp-button sp-go">
                  <i class="fas fa-save"></i>
                  Create Intervention Plan
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Sidebar -->
      <div class="int-sidebar">
        <!-- Student Card -->
        <div class="int-card int-student-card">
          <div class="int-student-avatar">
            {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->surname, 0, 1)) }}
          </div>
          <div class="int-student-name">{{ $student->first_name }} {{ $student->surname }}</div>
          <div class="int-student-class">
            {{ $student->class->level_name ?? '' }} {{ $student->class->name ?? 'No Class' }}
          </div>

          <a href="{{ route('students.show', $student->id) }}" class="sp-button sp-quiet" style="width: 100%;">
            <i class="fas fa-user"></i> View Profile
          </a>

          <div class="int-student-stats">
            <div class="int-stat-item">
              <div class="int-stat-value">{{ $existingInterventions->where('status', 'active')->count() }}</div>
              <div class="int-stat-label">Active</div>
            </div>
            <div class="int-stat-item">
              <div class="int-stat-value">{{ $existingInterventions->where('status', 'completed')->count() }}</div>
              <div class="int-stat-label">Completed</div>
            </div>
          </div>
        </div>

        <!-- Existing Interventions -->
        @if($existingInterventions->isNotEmpty())
          <div class="int-card">
            <div class="int-card-header">
              <h5 class="int-card-title">
                <i class="fas fa-history"></i>
                Previous Interventions
              </h5>
            </div>
            <div class="int-card-body" style="max-height: 400px; overflow-y: auto;">
              @foreach($existingInterventions as $intervention)
                @php
                  $statusClass = match($intervention->status) {
                    'active' => 'active',
                    'completed' => 'completed',
                    default => $intervention->is_overdue ? 'overdue' : ''
                  };
                  $progressClass = $intervention->progress_percentage >= 75 ? 'high' :
                                  ($intervention->progress_percentage >= 40 ? 'medium' : 'low');
                @endphp
                <div class="int-intervention-item {{ $statusClass }}">
                  <div class="int-intervention-header">
                    <span class="int-intervention-type">
                      {{ ucwords(str_replace('_', ' ', $intervention->intervention_type)) }}
                    </span>
                    <span
                      class="int-badge int-badge-{{ $intervention->status === 'completed' ? 'completed' : ($intervention->is_overdue ? 'overdue' : 'active') }}">
                      {{ $intervention->is_overdue && $intervention->status !== 'completed' ? 'Overdue' : ucfirst($intervention->status) }}
                    </span>
                  </div>

                  <div class="int-intervention-meta">
                    <i class="fas fa-calendar-alt me-1"></i>
                    {{ $intervention->start_date->format('M d') }}
                    - {{ $intervention->expected_end_date->format('M d, Y') }}
                  </div>

                  <div class="int-progress-bar">
                    <div class="int-progress-fill {{ $progressClass }}"
                         style="width: {{ $intervention->progress_percentage }}%"></div>
                  </div>

                  <div class="int-intervention-footer">
                    <span class="int-progress-text">{{ $intervention->progress_percentage }}% Complete</span>
                    <div class="int-intervention-actions">
                      <a href="{{ route('interventions.show', $intervention->id) }}" class="int-action-btn"
                         title="View Details">
                        <i class="fas fa-eye"></i>
                      </a>
                      @if($intervention->status !== 'completed')
                        <button type="button" class="int-action-btn" title="Update Progress"
                                onclick="updateProgress({{ $intervention->id }})">
                          <i class="fas fa-chart-line"></i>
                        </button>
                      @endif
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        @endif

        <!-- Guidelines -->
        <div class="int-card">
          <div class="int-card-header">
            <h5 class="int-card-title">
              <i class="fas fa-lightbulb"></i>
              Guidelines
            </h5>
          </div>
          <div class="int-card-body">
            <ul class="int-guidelines-list">
              <li>Identify specific learning difficulties</li>
              <li>Review recent academic performance</li>
              <li>Set realistic and measurable targets</li>
              <li>Include parent/guardian involvement</li>
              <li>Plan regular progress reviews</li>
              <li>Document all interventions</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Progress Update Modal -->
  <div class="modal fade sp-dialog" id="progressModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="fas fa-chart-line me-2 text-primary"></i>Update Progress
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="progressForm">
          <div class="modal-body">
            <div class="mb-3">
              <label for="log_type" class="form-label">Update Type</label>
              <select class="form-select" id="log_type" name="log_type" required>
                <option value="progress_update">Progress Update</option>
                <option value="milestone_reached">Milestone Reached</option>
                <option value="strategy_change">Strategy Change</option>
                <option value="review_meeting">Review Meeting</option>
                <option value="other">Other</option>
              </select>
            </div>

            <div class="mb-3">
              <label for="progress_percentage" class="form-label">
                Progress: <span id="progress-display" class="fw-bold text-primary">0%</span>
              </label>
              <input type="range" class="form-range" id="progress_percentage" name="progress_percentage"
                     min="0" max="100" value="0" oninput="updateProgressDisplay(this.value)">
            </div>

            <div class="mb-3">
              <label for="progress_notes" class="form-label">Notes <span class="text-danger">*</span></label>
              <textarea class="form-control" id="progress_notes" name="progress_notes" rows="3"
                        placeholder="Describe the progress made..." required></textarea>
            </div>

            <div class="mb-3">
              <label for="performance_score" class="form-label">Current Performance Score (Optional)</label>
              <input type="number" class="form-control" id="performance_score" name="performance_score"
                     min="0" max="100" step="0.1" placeholder="e.g., 67.5">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go">Update Progress</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    let currentInterventionId = null;

    document.addEventListener('DOMContentLoaded', function() {
      // Initialize Select2
      $('#affected_subjects, #strategies').select2({
        placeholder: 'Select options...',
        allowClear: true
      });

      $('#assigned_to').select2({
        placeholder: 'Select staff member...',
        allowClear: true
      });

      // Date validation
      document.getElementById('start_date').addEventListener('change', function() {
        const startDate = new Date(this.value);
        const endDateInput = document.getElementById('expected_end_date');

        const minEndDate = new Date(startDate);
        minEndDate.setDate(minEndDate.getDate() + 1);
        endDateInput.min = minEndDate.toISOString().split('T')[0];

        if (endDateInput.value && new Date(endDateInput.value) <= startDate) {
          endDateInput.value = minEndDate.toISOString().split('T')[0];
        }
      });

      // Performance validation
      document.getElementById('current_performance')?.addEventListener('change', function() {
        validatePerformance();
      });

      document.getElementById('target_performance')?.addEventListener('change', function() {
        validatePerformance();
      });
    });

    function validatePerformance() {
      const current = parseFloat(document.getElementById('current_performance').value);
      const target = parseFloat(document.getElementById('target_performance').value);
      const targetInput = document.getElementById('target_performance');

      if (current && target && target <= current) {
        targetInput.setCustomValidity('Target must be higher than current performance');
      } else {
        targetInput.setCustomValidity('');
      }
    }

    function addResource() {
      const container = document.getElementById('resources-container');
      const div = document.createElement('div');
      div.className = 'int-dynamic-field';
      div.innerHTML = `
        <input type="text" class="int-form-control" name="resources_needed[]" placeholder="Enter resource needed">
        <button type="button" class="int-remove-btn" onclick="this.parentElement.remove()">
          <i class="fas fa-times"></i>
        </button>
      `;
      container.appendChild(div);
    }

    function addStakeholder() {
      const container = document.getElementById('stakeholders-container');
      const div = document.createElement('div');
      div.className = 'int-dynamic-field';
      div.innerHTML = `
        <input type="text" class="int-form-control" name="stakeholders[]" placeholder="Enter stakeholder name">
        <button type="button" class="int-remove-btn" onclick="this.parentElement.remove()">
          <i class="fas fa-times"></i>
        </button>
      `;
      container.appendChild(div);
    }

    function updateProgress(interventionId) {
      currentInterventionId = interventionId;
      document.getElementById('progressForm').reset();
      document.getElementById('progress-display').textContent = '0%';
      new bootstrap.Modal(document.getElementById('progressModal')).show();
    }

    function updateProgressDisplay(value) {
      document.getElementById('progress-display').textContent = value + '%';
    }

    document.getElementById('progressForm').addEventListener('submit', function(e) {
      e.preventDefault();

      if (!currentInterventionId) {
        return;
      }

      const formData = new FormData(this);

      fetch(`/interventions/${currentInterventionId}/progress`, {
        method: 'PUT',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          progress_percentage: formData.get('progress_percentage'),
          progress_notes: formData.get('progress_notes'),
          performance_score: formData.get('performance_score'),
          log_type: formData.get('log_type')
        })
      })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            location.reload();
          } else {
          }
        })
        .catch(error => {
          console.error('Error:', error);
        });
    });
  </script>
@endsection
