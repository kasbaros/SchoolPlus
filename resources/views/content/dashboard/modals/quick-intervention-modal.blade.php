<!-- Quick Create Intervention Modal -->
<div class="modal fade" id="quickInterventionModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fas fa-plus-circle me-2"></i>Quick Create Intervention
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="quickInterventionForm">
        @csrf
        <div class="modal-body">
          <!-- Student Selection -->
          <div class="mb-3">
            <label for="quick-student-search" class="form-label">Search Student <span
                class="text-danger">*</span></label>
            <div class="position-relative">
              <input type="text" class="form-control" id="quick-student-search"
                     placeholder="Type student name or ID..." autocomplete="off">
              <input type="hidden" id="quick-student-id" name="student_id" required>
              <div id="quick-student-results" class="position-absolute w-100 bg-white border rounded shadow-sm"
                   style="top: 100%; z-index: 1000; display: none; max-height: 200px; overflow-y: auto;">
              </div>
            </div>
            <div class="selected-student mt-2" id="selected-student-info" style="display: none;">
              <div class="alert alert-info py-2">
                <i class="fas fa-user me-2"></i>
                <strong id="selected-student-name"></strong>
                <small class="text-muted ms-2" id="selected-student-class"></small>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label for="quick-intervention-type" class="form-label">Intervention Type <span
                    class="text-danger">*</span></label>
                <select class="form-select" id="quick-intervention-type" name="intervention_type" required>
                  <option value="">Select type...</option>
                  <option value="academic_support">Academic Support</option>
                  <option value="behavior_modification">Behavior Modification</option>
                  <option value="attendance_improvement">Attendance Improvement</option>
                  <option value="study_skills">Study Skills Development</option>
                  <option value="peer_tutoring">Peer Tutoring</option>
                  <option value="counseling">Counseling Support</option>
                  <option value="other">Other</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label for="quick-priority" class="form-label">Priority Level <span class="text-danger">*</span></label>
                <select class="form-select" id="quick-priority" name="priority_level" required>
                  <option value="">Select priority...</option>
                  <option value="low">Low</option>
                  <option value="medium" selected>Medium</option>
                  <option value="high">High</option>
                  <option value="critical">Critical</option>
                </select>
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label for="quick-issues" class="form-label">Issues Identified <span class="text-danger">*</span></label>
            <textarea class="form-control" id="quick-issues" name="identified_issues" rows="2"
                      placeholder="Briefly describe the issues requiring intervention..." required></textarea>
          </div>

          <div class="mb-3">
            <label for="quick-description" class="form-label">Intervention Plan <span
                class="text-danger">*</span></label>
            <textarea class="form-control" id="quick-description" name="intervention_description" rows="3"
                      placeholder="Describe the planned intervention activities..." required></textarea>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label for="quick-start-date" class="form-label">Start Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="quick-start-date" name="start_date"
                       value="{{ date('Y-m-d') }}" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label for="quick-end-date" class="form-label">Expected End Date <span
                    class="text-danger">*</span></label>
                <input type="date" class="form-control" id="quick-end-date" name="expected_end_date"
                       value="{{ date('Y-m-d', strtotime('+4 weeks')) }}" required>
              </div>
            </div>
          </div>

          <div class="spn-note">
            <i class="bx bx-info-circle"></i>
            <div>This creates a basic intervention plan. You can add more details later from the full intervention page.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Create Intervention
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
