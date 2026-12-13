{{--
================================================================================
BULK OPERATIONS PANEL - SLIDE-OVER
================================================================================
Phase 4 of Student Module Redesign
Consolidates bulk operations into a unified panel

Features:
- Slide-over panel from right side
- Multiple operation types via tabs
- Real-time preview of changes
- Selection summary
- Progress indicators for operations

Operations:
1. Bulk Edit (section, student type)
2. Bulk Class Transfer
3. Bulk Deactivation
4. Bulk Export
5. Bulk Contact (SMS/Email)

Usage:
1. Include in student-hub.blade.php
2. Select students using checkboxes
3. Click "Bulk Actions" button or use bulk actions bar
4. Call openBulkOperations(operation) where operation is optional

Required:
- Selected student IDs available via getSelectedStudentIds()
================================================================================
--}}

{{-- Backdrop --}}
<div id="bulkOpsBackdrop" class="bulk-ops-backdrop" onclick="closeBulkOperations()"></div>

{{-- Panel --}}
<div id="bulkOpsPanel" class="bulk-ops-panel">
  {{-- Header --}}
  <div class="bulk-ops-header">
    <div class="bulk-ops-header-content">
      <div class="bulk-ops-header-icon">
        <i class="bx bx-layer"></i>
      </div>
      <div class="bulk-ops-header-text">
        <h2>Bulk Operations</h2>
        <p id="bulkOpsSelectedCount">0 students selected</p>
      </div>
    </div>
    <button type="button" class="bulk-ops-close" onclick="closeBulkOperations()" aria-label="Close">
      <i class="bx bx-x"></i>
    </button>
  </div>

  @php
    $bpCanText = \App\Services\SMS\SMSService::isConnected() && auth()->user()?->can('contact parents');
  @endphp
  {{-- Operation Tabs --}}
  <div class="bulk-ops-tabs">
    <button type="button" class="bulk-ops-tab active" data-operation="edit" onclick="switchBulkOperation('edit')">
      <i class="bx bx-edit"></i>
      <span>Edit</span>
    </button>
    <button type="button" class="bulk-ops-tab" data-operation="transfer" onclick="switchBulkOperation('transfer')">
      <i class="bx bx-transfer"></i>
      <span>Transfer</span>
    </button>
    <button type="button" class="bulk-ops-tab" data-operation="deactivate" onclick="switchBulkOperation('deactivate')">
      <i class="bx bx-user-x"></i>
      <span>Deactivate</span>
    </button>
    <button type="button" class="bulk-ops-tab" data-operation="export" onclick="switchBulkOperation('export')">
      <i class="bx bx-export"></i>
      <span>Export</span>
    </button>
    @if($bpCanText)
      <button type="button" class="bulk-ops-tab" data-operation="contact" onclick="switchBulkOperation('contact')">
        <i class="bx bx-message-rounded"></i>
        <span>Text</span>
      </button>
    @endif
  </div>

  {{-- Content Area --}}
  <div class="bulk-ops-content">
    {{-- Selected Students Preview --}}
    <div class="bulk-ops-selection-preview">
      <div class="bulk-ops-selection-header" onclick="toggleSelectionPreview()">
        <span><i class="bx bx-user-check"></i> Selected Students</span>
        <i class="bx bx-chevron-down" id="selectionToggleIcon"></i>
      </div>
      <div class="bulk-ops-selection-list" id="selectionList">
        {{-- Populated by JavaScript --}}
      </div>
    </div>

    {{-- Operation: Bulk Edit --}}
    <div class="bulk-ops-operation active" data-operation="edit">
      <div class="bulk-ops-section">
        <h3 class="bulk-ops-section-title">
          <i class="bx bx-edit"></i>
          Edit Student Details
        </h3>
        <p class="bulk-ops-section-desc">
          Update section or student type for all selected students at once.
        </p>

        <div class="bulk-ops-form-group">
          <label class="bulk-ops-label">Change Section To</label>
          <div class="bulk-ops-toggle-group">
            <label class="bulk-ops-toggle">
              <input type="radio" name="bulk_section" value="">
              <span class="toggle-label">No Change</span>
            </label>
            <label class="bulk-ops-toggle">
              <input type="radio" name="bulk_section" value="Day">
              <span class="toggle-label">
                                <i class="bx bx-sun"></i> Day
                            </span>
            </label>
            <label class="bulk-ops-toggle">
              <input type="radio" name="bulk_section" value="Boarding">
              <span class="toggle-label">
                                <i class="bx bx-moon"></i> Boarding
                            </span>
            </label>
          </div>
        </div>

        @php $schoolType = Auth::user()->school->type ?? 'primary'; @endphp
        @if($schoolType === 'secondary')
          <div class="bulk-ops-form-group">
            <label class="bulk-ops-label">Change Student Type To</label>
            <select id="bulkStudentType" class="bulk-ops-select">
              <option value="">No Change</option>
              <option value="Default">Default</option>
              <option value="USE">USE</option>
              <option value="Non-USE">Non-USE</option>
              <option value="UPOLET">UPOLET</option>
              <option value="Non-UPOLET">Non-UPOLET</option>
            </select>
          </div>
        @endif

        <div class="bulk-ops-form-group">
          <label class="bulk-ops-label">Change Status To</label>
          <select id="bulkNewContinuing" class="bulk-ops-select">
            <option value="">No Change</option>
            <option value="New">New</option>
            <option value="Continuing">Continuing</option>
            <option value="Returning">Returning</option>
          </select>
        </div>

        <div class="bulk-ops-preview" id="editPreview">
          <div class="bulk-ops-preview-header">
            <i class="bx bx-info-circle"></i>
            Preview Changes
          </div>
          <div class="bulk-ops-preview-content" id="editPreviewContent">
            <p class="text-muted">Select options above to see preview</p>
          </div>
        </div>
      </div>
    </div>

    {{-- Operation: Bulk Transfer (a stream move: same level, fees unchanged, can be undone) --}}
    @php
      $bpStreams = auth()->user()?->school_id ? app(\App\Services\students\StreamMoveService::class)->classes((int) auth()->user()->school_id) : collect();
      $bpLevels = $bpStreams->mapWithKeys(fn ($c) => [$c->id => (int) $c->level]);
    @endphp
    <div class="bulk-ops-operation" data-operation="transfer">
      <div class="bulk-ops-section">
        <h3 class="bulk-ops-section-title">
          <i class="bx bx-transfer"></i>
          Move to another stream
        </h3>
        <p class="bulk-ops-section-desc">
          Move the ticked students to another stream of the same level. Fees don't change, compulsory subjects of the new stream are added, and the move can be undone from Stream moves.
        </p>

        @can('manage stream moves')
          <div class="bulk-ops-warning-box" id="transferLevelNote" style="display:none">
            <i class="bx bx-error-circle"></i>
            <div id="transferLevelText"></div>
          </div>

          <div class="bulk-ops-form-group">
            <label class="bulk-ops-label required" for="bulkTargetClass">Move to</label>
            <select id="bulkTargetClass" class="bulk-ops-select" required>
              <option value="">Choose the stream…</option>
              @foreach($bpStreams as $c)
                <option value="{{ $c->id }}" data-level="{{ (int) $c->level }}">{{ $c->display_name ?: $c->level_name }}</option>
              @endforeach
            </select>
          </div>

          <div class="bulk-ops-form-group">
            <label class="bulk-ops-label required" for="bulkMoveReason">Reason</label>
            <select id="bulkMoveReason" class="bulk-ops-select" required>
              <option value="">Choose a reason…</option>
              @foreach(\App\Models\StreamMove::REASONS as $k => $label)
                <option value="{{ $k }}">{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <div class="bulk-ops-form-group">
            <label class="bulk-ops-label" for="bulkMoveNote">Note <span class="text-muted">(optional)</span></label>
            <input type="text" id="bulkMoveNote" class="bulk-ops-select" maxlength="500" placeholder="Anything the next person should know">
          </div>
          <script>window.BULK_STREAM_LEVELS = @json($bpLevels);</script>
        @else
          <div class="bulk-ops-warning-box">
            <i class="bx bx-lock-alt"></i>
            <div>Moving students between streams needs the "manage stream moves" permission. Ask an administrator.</div>
          </div>
        @endcan

        <div class="bulk-ops-preview" id="transferPreview">
          <div class="bulk-ops-preview-header">
            <i class="bx bx-info-circle"></i>
            Transfer Summary
          </div>
          <div class="bulk-ops-preview-content" id="transferPreviewContent">
            <p class="text-muted">Select a target class to see preview</p>
          </div>
        </div>
      </div>
    </div>

    {{-- Operation: Bulk Deactivate --}}
    <div class="bulk-ops-operation" data-operation="deactivate">
      <div class="bulk-ops-section">
        <h3 class="bulk-ops-section-title">
          <i class="bx bx-user-x"></i>
          Deactivate Students
        </h3>
        <p class="bulk-ops-section-desc">
          Deactivate selected students. They will be hidden from active lists but their records will be preserved.
        </p>

        <div class="bulk-ops-danger-box">
          <i class="bx bx-error"></i>
          <div>
            <strong>Warning:</strong> This action will deactivate <span id="deactivateCount">0</span> students.
            Deactivated students cannot log in or be included in attendance/fee reports.
          </div>
        </div>

        <div class="bulk-ops-form-group">
          <label class="bulk-ops-label required">Reason for Deactivation</label>
          <textarea id="bulkDeactivationReason" class="bulk-ops-textarea" rows="3"
                    placeholder="e.g., End of academic year, Transferred to another school, etc." required></textarea>
        </div>

        <div class="bulk-ops-affected-list">
          <div class="bulk-ops-affected-header">
            <span>Students to be Deactivated</span>
            <span class="badge" id="deactivateBadge">0</span>
          </div>
          <div class="bulk-ops-affected-content" id="deactivateList">
            {{-- Populated by JavaScript --}}
          </div>
        </div>
      </div>
    </div>

    {{-- Operation: Bulk Export --}}
    <div class="bulk-ops-operation" data-operation="export">
      <div class="bulk-ops-section">
        <h3 class="bulk-ops-section-title">
          <i class="bx bx-export"></i>
          Export Students
        </h3>
        <p class="bulk-ops-section-desc">
          Export selected students' data to a spreadsheet file.
        </p>

        <div class="bulk-ops-form-group">
          <label class="bulk-ops-label">Export Format</label>
          <div class="bulk-ops-radio-group">
            <label class="bulk-ops-radio">
              <input type="radio" name="export_format" value="xlsx" checked>
              <span class="radio-label">
                                <i class="bx bxs-file-export"></i>
                                Excel (.xlsx)
                            </span>
            </label>
            <label class="bulk-ops-radio">
              <input type="radio" name="export_format" value="csv">
              <span class="radio-label">
                                <i class="bx bx-file"></i>
                                CSV (.csv)
                            </span>
            </label>
            <label class="bulk-ops-radio">
              <input type="radio" name="export_format" value="pdf">
              <span class="radio-label">
                                <i class="bx bxs-file-pdf"></i>
                                PDF (.pdf)
                            </span>
            </label>
          </div>
        </div>

        <div class="bulk-ops-form-group">
          <label class="bulk-ops-label">Include Fields</label>
          <div class="bulk-ops-checkbox-grid">
            <label class="bulk-ops-checkbox">
              <input type="checkbox" name="export_fields[]" value="basic" checked>
              <span>Basic Info (Name, Code, Gender)</span>
            </label>
            <label class="bulk-ops-checkbox">
              <input type="checkbox" name="export_fields[]" value="class" checked>
              <span>Class & Section</span>
            </label>
            <label class="bulk-ops-checkbox">
              <input type="checkbox" name="export_fields[]" value="guardian" checked>
              <span>Guardian Contact</span>
            </label>
            <label class="bulk-ops-checkbox">
              <input type="checkbox" name="export_fields[]" value="fees">
              <span>Fees Information</span>
            </label>
            <label class="bulk-ops-checkbox">
              <input type="checkbox" name="export_fields[]" value="attendance">
              <span>Attendance Summary</span>
            </label>
            <label class="bulk-ops-checkbox">
              <input type="checkbox" name="export_fields[]" value="demographics">
              <span>Demographics (DOB, District)</span>
            </label>
          </div>
        </div>

        <div class="bulk-ops-info-box">
          <i class="bx bx-info-circle"></i>
          <span>Export will include <strong id="exportCount">0</strong> students</span>
        </div>
      </div>
    </div>

    {{-- Operation: Bulk Contact --}}
    @if($bpCanText)
    <div class="bulk-ops-operation" data-operation="contact">
      <div class="bulk-ops-section">
        <h3 class="bulk-ops-section-title">
          <i class="bx bx-message-rounded"></i>
          Text the guardians
        </h3>
        <p class="bulk-ops-section-desc">
          Send one text message to the guardian phone number of each ticked student. {student_name} and {school_name} are filled in for each student.
        </p>

        <div class="bulk-ops-form-group">
          <label class="bulk-ops-label" for="bulkMessageTemplate">Start from</label>
          <select id="bulkMessageTemplate" class="bulk-ops-select">
            <option value="">A blank message</option>
            <option value="fees_reminder">Fees reminder</option>
            <option value="attendance_alert">Attendance alert</option>
            <option value="general_notice">General notice</option>
            <option value="meeting_invite">Meeting invitation</option>
          </select>
        </div>

        <div class="bulk-ops-form-group">
          <label class="bulk-ops-label required" for="bulkMessage">Message</label>
          <textarea id="bulkMessage" class="bulk-ops-textarea" rows="4" maxlength="500"
                    placeholder="Type your message here..."></textarea>
          <div class="bulk-ops-char-count">
            <span id="charCount">0</span>/160 characters per text
          </div>
        </div>

        <div class="bulk-ops-info-box">
          <i class="bx bx-info-circle"></i>
          <div>
            Goes to <strong id="contactCount">0</strong> guardians.
            <br>
            <small class="text-muted" id="contactSkipNote"></small>
          </div>
        </div>
      </div>
    </div>
    @endif
  </div>

  {{-- Footer --}}
  <div class="bulk-ops-footer">
    <button type="button" class="bulk-ops-btn secondary" onclick="closeBulkOperations()">
      Cancel
    </button>
    <button type="button" class="bulk-ops-btn primary" id="bulkOpsSubmitBtn" onclick="executeBulkOperation()">
      <i class="bx bx-check"></i>
      <span id="bulkOpsSubmitText">Apply Changes</span>
    </button>
  </div>

  {{-- Processing Overlay --}}
  <div class="bulk-ops-processing" id="bulkOpsProcessing" style="display: none;">
    <div class="bulk-ops-processing-content">
      <div class="bulk-ops-spinner"></div>
      <h4 id="processingTitle">Processing...</h4>
      <p id="processingMessage">Please wait while we process your request.</p>
      <div class="bulk-ops-progress">
        <div class="bulk-ops-progress-bar" id="bulkOpsProgressBar" style="width: 0%"></div>
      </div>
      <span class="bulk-ops-progress-text" id="bulkOpsProgressText">0%</span>
    </div>
  </div>
</div>

<style>
  /* ============================================================================
     BULK OPERATIONS PANEL STYLES
     ============================================================================ */

  :root {
    --bop-primary: #3b5bdb;
    --bop-primary-soft: rgba(59, 91, 219, 0.1);
    --bop-primary-hover: #364fc7;
    --bop-success: #12b886;
    --bop-success-soft: rgba(18, 184, 134, 0.1);
    --bop-danger: #fa5252;
    --bop-danger-soft: rgba(250, 82, 82, 0.1);
    --bop-warning: #fab005;
    --bop-warning-soft: rgba(250, 176, 5, 0.1);
    --bop-info: #228be6;
    --bop-info-soft: rgba(34, 139, 230, 0.1);

    --bop-text-primary: #1a1a2e;
    --bop-text-secondary: #6c757d;
    --bop-text-muted: #868e96;

    --bop-surface: #ffffff;
    --bop-surface-secondary: #f8f9fa;
    --bop-surface-tertiary: #f1f3f5;

    --bop-border: #e9ecef;
    --bop-border-light: #f1f3f5;

    --bop-radius-sm: 8px;
    --bop-radius-md: 12px;
    --bop-radius-lg: 16px;

    --bop-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.08);
    --bop-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.1);
    --bop-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);
    --bop-shadow-xl: 0 12px 48px rgba(0, 0, 0, 0.15);

    --bop-transition: 0.2s ease;
    --bop-transition-slow: 0.3s ease;

    --bop-panel-width: 560px;
  }

  /* Backdrop */
  .bulk-ops-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
    z-index: 1040;
    opacity: 0;
    visibility: hidden;
    transition: opacity var(--bop-transition-slow), visibility var(--bop-transition-slow);
  }

  .bulk-ops-backdrop.active {
    opacity: 1;
    visibility: visible;
  }

  /* Panel */
  .bulk-ops-panel {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    width: var(--bop-panel-width);
    max-width: 100vw;
    background: var(--bop-surface);
    box-shadow: var(--bop-shadow-xl);
    z-index: 1050;
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform var(--bop-transition-slow) cubic-bezier(0.4, 0, 0.2, 1);
  }

  .bulk-ops-panel.active {
    transform: translateX(0);
  }

  /* Header */
  .bulk-ops-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    background: linear-gradient(135deg, #495057 0%, #343a40 100%);
    color: white;
  }

  .bulk-ops-header-content {
    display: flex;
    align-items: center;
    gap: 16px;
  }

  .bulk-ops-header-icon {
    width: 48px;
    height: 48px;
    border-radius: var(--bop-radius-md);
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
  }

  .bulk-ops-header-text h2 {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 4px 0;
  }

  .bulk-ops-header-text p {
    font-size: 13px;
    margin: 0;
    opacity: 0.85;
  }

  .bulk-ops-close {
    width: 36px;
    height: 36px;
    border-radius: var(--bop-radius-sm);
    border: none;
    background: rgba(255, 255, 255, 0.15);
    color: white;
    font-size: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background var(--bop-transition);
  }

  .bulk-ops-close:hover {
    background: rgba(255, 255, 255, 0.25);
  }

  /* Tabs */
  .bulk-ops-tabs {
    display: flex;
    background: var(--bop-surface-secondary);
    border-bottom: 1px solid var(--bop-border);
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }

  .bulk-ops-tab {
    flex: 1;
    min-width: 80px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 14px 12px;
    border: none;
    background: transparent;
    color: var(--bop-text-muted);
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all var(--bop-transition);
    border-bottom: 2px solid transparent;
  }

  .bulk-ops-tab i {
    font-size: 20px;
  }

  .bulk-ops-tab:hover {
    color: var(--bop-text-secondary);
    background: var(--bop-surface-tertiary);
  }

  .bulk-ops-tab.active {
    color: var(--bop-primary);
    background: var(--bop-surface);
    border-bottom-color: var(--bop-primary);
  }

  /* Content */
  .bulk-ops-content {
    flex: 1;
    overflow-y: auto;
    padding: 20px 24px;
  }

  /* Selection Preview */
  .bulk-ops-selection-preview {
    background: var(--bop-surface-secondary);
    border-radius: var(--bop-radius-sm);
    margin-bottom: 20px;
    overflow: hidden;
  }

  .bulk-ops-selection-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    color: var(--bop-text-secondary);
    transition: background var(--bop-transition);
  }

  .bulk-ops-selection-header:hover {
    background: var(--bop-surface-tertiary);
  }

  .bulk-ops-selection-header i:first-child {
    margin-right: 8px;
    color: var(--bop-primary);
  }

  .bulk-ops-selection-list {
    max-height: 0;
    overflow: hidden;
    transition: max-height var(--bop-transition-slow);
  }

  .bulk-ops-selection-list.expanded {
    max-height: 200px;
    overflow-y: auto;
  }

  .bulk-ops-selection-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 16px;
    font-size: 13px;
    border-top: 1px solid var(--bop-border-light);
  }

  .bulk-ops-selection-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--bop-primary-soft);
    color: var(--bop-primary);
    font-size: 11px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .bulk-ops-selection-name {
    flex: 1;
    color: var(--bop-text-primary);
  }

  .bulk-ops-selection-code {
    color: var(--bop-text-muted);
    font-size: 12px;
  }

  /* Operation Panels */
  .bulk-ops-operation {
    display: none;
    animation: fadeIn 0.3s ease;
  }

  .bulk-ops-operation.active {
    display: block;
  }

  @keyframes fadeIn {
    from {
      opacity: 0;
      transform: translateY(10px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  /* Section */
  .bulk-ops-section {
    margin-bottom: 24px;
  }

  .bulk-ops-section:last-child {
    margin-bottom: 0;
  }

  .bulk-ops-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 16px;
    font-weight: 600;
    color: var(--bop-text-primary);
    margin: 0 0 8px 0;
  }

  .bulk-ops-section-title i {
    font-size: 20px;
    color: var(--bop-primary);
  }

  .bulk-ops-section-desc {
    font-size: 13px;
    color: var(--bop-text-muted);
    margin: 0 0 20px 0;
    line-height: 1.5;
  }

  /* Form Groups */
  .bulk-ops-form-group {
    margin-bottom: 20px;
  }

  .bulk-ops-label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    color: var(--bop-text-secondary);
    margin-bottom: 8px;
  }

  .bulk-ops-label.required::after {
    content: ' *';
    color: var(--bop-danger);
  }

  /* Inputs */
  .bulk-ops-input,
  .bulk-ops-select,
  .bulk-ops-textarea {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid var(--bop-border);
    border-radius: var(--bop-radius-sm);
    font-size: 14px;
    color: var(--bop-text-primary);
    background: var(--bop-surface);
    transition: all var(--bop-transition);
  }

  .bulk-ops-input:focus,
  .bulk-ops-select:focus,
  .bulk-ops-textarea:focus {
    outline: none;
    border-color: var(--bop-primary);
    box-shadow: 0 0 0 3px var(--bop-primary-soft);
  }

  .bulk-ops-textarea {
    resize: vertical;
    min-height: 80px;
  }

  .bulk-ops-char-count {
    text-align: right;
    font-size: 12px;
    color: var(--bop-text-muted);
    margin-top: 6px;
  }

  /* Toggle Group */
  .bulk-ops-toggle-group {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }

  .bulk-ops-toggle {
    flex: 1;
    min-width: 100px;
    cursor: pointer;
  }

  .bulk-ops-toggle input {
    display: none;
  }

  .bulk-ops-toggle .toggle-label {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    border: 1px solid var(--bop-border);
    border-radius: var(--bop-radius-sm);
    font-size: 13px;
    font-weight: 500;
    color: var(--bop-text-secondary);
    background: var(--bop-surface);
    transition: all var(--bop-transition);
  }

  .bulk-ops-toggle input:checked + .toggle-label {
    border-color: var(--bop-primary);
    background: var(--bop-primary-soft);
    color: var(--bop-primary);
  }

  .bulk-ops-toggle:hover .toggle-label {
    border-color: var(--bop-primary);
  }

  /* Radio Group */
  .bulk-ops-radio-group {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .bulk-ops-radio {
    cursor: pointer;
  }

  .bulk-ops-radio input {
    display: none;
  }

  .bulk-ops-radio .radio-label {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border: 1px solid var(--bop-border);
    border-radius: var(--bop-radius-sm);
    font-size: 14px;
    color: var(--bop-text-secondary);
    transition: all var(--bop-transition);
  }

  .bulk-ops-radio .radio-label i {
    font-size: 20px;
  }

  .bulk-ops-radio input:checked + .radio-label {
    border-color: var(--bop-primary);
    background: var(--bop-primary-soft);
    color: var(--bop-primary);
  }

  .bulk-ops-radio:hover .radio-label {
    border-color: var(--bop-primary);
  }

  /* Checkbox Grid */
  .bulk-ops-checkbox-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }

  .bulk-ops-checkbox {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border: 1px solid var(--bop-border);
    border-radius: var(--bop-radius-sm);
    cursor: pointer;
    transition: all var(--bop-transition);
  }

  .bulk-ops-checkbox:hover {
    border-color: var(--bop-primary);
  }

  .bulk-ops-checkbox input {
    width: 16px;
    height: 16px;
    accent-color: var(--bop-primary);
  }

  .bulk-ops-checkbox span {
    font-size: 13px;
    color: var(--bop-text-secondary);
  }

  /* Alert Boxes */
  .bulk-ops-warning-box,
  .bulk-ops-danger-box,
  .bulk-ops-info-box {
    display: flex;
    gap: 12px;
    padding: 14px 16px;
    border-radius: var(--bop-radius-sm);
    font-size: 13px;
    line-height: 1.5;
    margin-bottom: 20px;
  }

  .bulk-ops-warning-box {
    background: var(--bop-warning-soft);
    color: #946c00;
  }

  .bulk-ops-danger-box {
    background: var(--bop-danger-soft);
    color: #c92a2a;
  }

  .bulk-ops-info-box {
    background: var(--bop-info-soft);
    color: #1864ab;
  }

  .bulk-ops-warning-box i,
  .bulk-ops-danger-box i,
  .bulk-ops-info-box i {
    font-size: 20px;
    flex-shrink: 0;
  }

  /* Preview Box */
  .bulk-ops-preview {
    background: var(--bop-surface-secondary);
    border-radius: var(--bop-radius-sm);
    overflow: hidden;
  }

  .bulk-ops-preview-header {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 16px;
    font-size: 13px;
    font-weight: 500;
    color: var(--bop-text-secondary);
    border-bottom: 1px solid var(--bop-border-light);
  }

  .bulk-ops-preview-header i {
    color: var(--bop-info);
  }

  .bulk-ops-preview-content {
    padding: 16px;
    font-size: 13px;
  }

  .bulk-ops-preview-content p {
    margin: 0;
  }

  .bulk-ops-preview-item {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
  }

  .bulk-ops-preview-item .label {
    color: var(--bop-text-muted);
  }

  .bulk-ops-preview-item .value {
    font-weight: 500;
    color: var(--bop-text-primary);
  }

  .bulk-ops-preview-item .value.changed {
    color: var(--bop-warning);
  }

  /* Affected List */
  .bulk-ops-affected-list {
    border: 1px solid var(--bop-border);
    border-radius: var(--bop-radius-sm);
    overflow: hidden;
  }

  .bulk-ops-affected-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    background: var(--bop-surface-secondary);
    font-size: 13px;
    font-weight: 500;
    color: var(--bop-text-secondary);
  }

  .bulk-ops-affected-header .badge {
    background: var(--bop-danger);
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 12px;
  }

  .bulk-ops-affected-content {
    max-height: 200px;
    overflow-y: auto;
  }

  .bulk-ops-affected-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 16px;
    border-bottom: 1px solid var(--bop-border-light);
    font-size: 13px;
  }

  .bulk-ops-affected-item:last-child {
    border-bottom: none;
  }

  /* Footer */
  .bulk-ops-footer {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    padding: 16px 24px;
    background: var(--bop-surface);
    border-top: 1px solid var(--bop-border);
  }

  /* Buttons */
  .bulk-ops-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 42px;
    padding: 0 20px;
    border-radius: var(--bop-radius-sm);
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all var(--bop-transition);
    border: none;
  }

  .bulk-ops-btn.primary {
    background: var(--bop-primary);
    color: white;
  }

  .bulk-ops-btn.primary:hover {
    background: var(--bop-primary-hover);
  }

  .bulk-ops-btn.primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }

  .bulk-ops-btn.secondary {
    background: var(--bop-surface-tertiary);
    color: var(--bop-text-secondary);
  }

  .bulk-ops-btn.secondary:hover {
    background: var(--bop-border);
  }

  .bulk-ops-btn.danger {
    background: var(--bop-danger);
    color: white;
  }

  .bulk-ops-btn.danger:hover {
    background: #e03131;
  }

  /* Processing Overlay */
  .bulk-ops-processing {
    position: absolute;
    inset: 0;
    background: rgba(255, 255, 255, 0.98);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 100;
  }

  .bulk-ops-processing-content {
    text-align: center;
    padding: 40px;
  }

  .bulk-ops-spinner {
    width: 48px;
    height: 48px;
    border: 3px solid var(--bop-border);
    border-top-color: var(--bop-primary);
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    margin: 0 auto 20px;
  }

  @keyframes spin {
    to {
      transform: rotate(360deg);
    }
  }

  .bulk-ops-processing h4 {
    font-size: 18px;
    font-weight: 600;
    color: var(--bop-text-primary);
    margin: 0 0 8px 0;
  }

  .bulk-ops-processing p {
    font-size: 14px;
    color: var(--bop-text-muted);
    margin: 0 0 24px 0;
  }

  .bulk-ops-progress {
    width: 200px;
    height: 6px;
    background: var(--bop-border);
    border-radius: 3px;
    margin: 0 auto 12px;
    overflow: hidden;
  }

  .bulk-ops-progress-bar {
    height: 100%;
    background: var(--bop-primary);
    border-radius: 3px;
    transition: width 0.3s ease;
  }

  .bulk-ops-progress-text {
    font-size: 14px;
    font-weight: 500;
    color: var(--bop-primary);
  }

  /* Responsive */
  @media (max-width: 576px) {
    .bulk-ops-panel {
      width: 100vw;
    }

    .bulk-ops-tabs {
      justify-content: flex-start;
    }

    .bulk-ops-tab {
      min-width: 70px;
      padding: 12px 8px;
    }

    .bulk-ops-tab span {
      display: none;
    }

    .bulk-ops-toggle-group {
      flex-direction: column;
    }

    .bulk-ops-checkbox-grid {
      grid-template-columns: 1fr;
    }

    .bulk-ops-footer {
      flex-direction: column-reverse;
    }

    .bulk-ops-btn {
      width: 100%;
    }
  }
</style>

<script>
  (function() {
    'use strict';

    // ========================================================================
    // STATE
    // ========================================================================

    let currentOperation = 'edit';
    let selectedStudents = [];
    let selectionExpanded = false;

    const baseUrl = '{{ url("/students") }}';

    // ========================================================================
    // PANEL OPEN/CLOSE
    // ========================================================================

    window.openBulkOperations = function(operation = 'edit') {
      const backdrop = document.getElementById('bulkOpsBackdrop');
      const panel = document.getElementById('bulkOpsPanel');

      // Get selected students from Student Hub
      selectedStudents = getSelectedStudentsData();

      if (selectedStudents.length === 0) {
        return;
      }

      // Update UI
      updateSelectedCount();
      populateSelectionList();
      updateOperationCounts();
      switchBulkOperation(operation);

      // Show panel
      backdrop.classList.add('active');
      panel.classList.add('active');

      document.addEventListener('keydown', handleEscapeKey);
      document.body.style.overflow = 'hidden';
    };

    window.closeBulkOperations = function() {
      const backdrop = document.getElementById('bulkOpsBackdrop');
      const panel = document.getElementById('bulkOpsPanel');

      backdrop.classList.remove('active');
      panel.classList.remove('active');

      document.removeEventListener('keydown', handleEscapeKey);
      document.body.style.overflow = '';

      // Reset processing overlay
      document.getElementById('bulkOpsProcessing').style.display = 'none';
    };

    function handleEscapeKey(e) {
      if (e.key === 'Escape') {
        closeBulkOperations();
      }
    }

    // ========================================================================
    // GET SELECTED STUDENTS
    // ========================================================================

    function getSelectedStudentsData() {
      // The Students hub keeps its own selection (ticked rows can sit in closed groups).
      if (typeof window.studentHubSelected === 'function') {
        return window.studentHubSelected().map(s => ({
          id: String(s.id), name: s.name, code: s.code || '', initials: getInitials(s.name),
          classId: s.classId == null ? '' : String(s.classId), hasPhone: !!s.phone
        }));
      }
      // Get selected student IDs from Student Hub checkboxes
      const checkboxes = document.querySelectorAll('.student-select-checkbox:checked');
      const students = [];

      checkboxes.forEach(checkbox => {
        const listItem = checkbox.closest('.stu-list-item');
        if (listItem) {
          students.push({
            id: listItem.dataset.studentId,
            name: listItem.dataset.studentName || 'Unknown',
            code: listItem.dataset.studentCode || '',
            initials: getInitials(listItem.dataset.studentName || 'U'),
            classId: listItem.dataset.classId || '',
            hasPhone: listItem.dataset.hasPhone === '1'
          });
        }
      });

      return students;
    }

    function getInitials(name) {
      if (!name) return '??';
      const parts = name.trim().split(' ');
      if (parts.length >= 2) {
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
      }
      return name.substring(0, 2).toUpperCase();
    }

    // Expose function for external use
    window.getSelectedStudentIds = function() {
      return selectedStudents.map(s => s.id);
    };

    // ========================================================================
    // UPDATE UI
    // ========================================================================

    function updateSelectedCount() {
      const count = selectedStudents.length;
      document.getElementById('bulkOpsSelectedCount').textContent =
        count + ' student' + (count !== 1 ? 's' : '') + ' selected';
    }

    function populateSelectionList() {
      const list = document.getElementById('selectionList');

      if (selectedStudents.length === 0) {
        list.innerHTML = '<div class="bulk-ops-selection-item text-muted">No students selected</div>';
        return;
      }

      list.innerHTML = selectedStudents.map(student => `
            <div class="bulk-ops-selection-item">
                <div class="bulk-ops-selection-avatar">${student.initials}</div>
                <span class="bulk-ops-selection-name">${escapeHtml(student.name)}</span>
                <span class="bulk-ops-selection-code">${escapeHtml(student.code)}</span>
            </div>
        `).join('');
    }

    function updateOperationCounts() {
      const count = selectedStudents.length;

      document.getElementById('deactivateCount').textContent = count;
      document.getElementById('deactivateBadge').textContent = count;
      document.getElementById('exportCount').textContent = count;
      const contactCount = document.getElementById('contactCount');
      if (contactCount) {
        const withPhone = selectedStudents.filter(st => st.hasPhone).length;
        contactCount.textContent = withPhone;
        const skip = count - withPhone;
        document.getElementById('contactSkipNote').textContent = skip
          ? `${skip} ticked ${skip === 1 ? 'student has' : 'students have'} no guardian phone number and will be skipped.`
          : 'Every ticked student has a guardian phone number.';
      }

      // Populate deactivate list
      const deactivateList = document.getElementById('deactivateList');
      deactivateList.innerHTML = selectedStudents.map(student => `
            <div class="bulk-ops-affected-item">
                <div class="bulk-ops-selection-avatar">${student.initials}</div>
                <span>${escapeHtml(student.name)}</span>
            </div>
        `).join('');
    }

    window.toggleSelectionPreview = function() {
      const list = document.getElementById('selectionList');
      const icon = document.getElementById('selectionToggleIcon');

      selectionExpanded = !selectionExpanded;
      list.classList.toggle('expanded', selectionExpanded);
      icon.className = selectionExpanded ? 'bx bx-chevron-up' : 'bx bx-chevron-down';
    };

    // ========================================================================
    // OPERATION SWITCHING
    // ========================================================================

    window.switchBulkOperation = function(operation) {
      currentOperation = operation;

      // Update tabs
      document.querySelectorAll('.bulk-ops-tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.operation === operation);
      });

      // Update operation panels
      document.querySelectorAll('.bulk-ops-operation').forEach(panel => {
        panel.classList.toggle('active', panel.dataset.operation === operation);
      });

      // Update submit button text
      const submitText = document.getElementById('bulkOpsSubmitText');
      const submitBtn = document.getElementById('bulkOpsSubmitBtn');

      switch (operation) {
        case 'edit':
          submitText.textContent = 'Apply Changes';
          submitBtn.className = 'bulk-ops-btn primary';
          break;
        case 'transfer':
          submitText.textContent = 'Move students';
          submitBtn.className = 'bulk-ops-btn primary';
          prepareTransfer();
          break;
        case 'deactivate':
          submitText.textContent = 'Deactivate Students';
          submitBtn.className = 'bulk-ops-btn danger';
          break;
        case 'export':
          submitText.textContent = 'Export Data';
          submitBtn.className = 'bulk-ops-btn primary';
          break;
        case 'contact':
          submitText.textContent = 'Send Message';
          submitBtn.className = 'bulk-ops-btn primary';
          break;
      }
    };

    // ========================================================================
    // EDIT OPERATION PREVIEW
    // ========================================================================

    document.querySelectorAll('input[name="bulk_section"], #bulkStudentType, #bulkNewContinuing').forEach(input => {
      input.addEventListener('change', updateEditPreview);
    });

    function updateEditPreview() {
      const section = document.querySelector('input[name="bulk_section"]:checked')?.value || '';
      const studentType = document.getElementById('bulkStudentType')?.value || '';
      const status = document.getElementById('bulkNewContinuing')?.value || '';

      const preview = document.getElementById('editPreviewContent');
      const changes = [];

      if (section) {
        changes.push(`<div class="bulk-ops-preview-item">
                <span class="label">Section</span>
                <span class="value changed">→ ${section}</span>
            </div>`);
      }
      if (studentType) {
        changes.push(`<div class="bulk-ops-preview-item">
                <span class="label">Student Type</span>
                <span class="value changed">→ ${studentType}</span>
            </div>`);
      }
      if (status) {
        changes.push(`<div class="bulk-ops-preview-item">
                <span class="label">Status</span>
                <span class="value changed">→ ${status}</span>
            </div>`);
      }

      if (changes.length > 0) {
        changes.unshift(`<div class="bulk-ops-preview-item">
                <span class="label">Students Affected</span>
                <span class="value">${selectedStudents.length}</span>
            </div>`);
        preview.innerHTML = changes.join('');
        if (section || studentType) loadFeePreview(section, studentType);
      } else {
        preview.innerHTML = '<p class="text-muted">Select options above to see preview</p>';
      }
    }

    // What the change does to this term's fees, from the server's own fee rules.
    let feePreviewSeq = 0;
    async function loadFeePreview(section, studentType) {
      const seq = ++feePreviewSeq;
      const box = document.getElementById('editPreviewContent');
      const row = document.createElement('div');
      row.className = 'bulk-ops-preview-item';
      row.innerHTML = '<span class="label">Term fees</span><span class="value">Checking…</span>';
      box.appendChild(row);
      const fd = new FormData();
      selectedStudents.forEach(s => fd.append('student_ids[]', s.id));
      if (section) fd.append('section', section);
      if (studentType) fd.append('student_type', studentType);
      try {
        const res = await fetch('{{ route("students.bulk-edit.preview") }}', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
        const data = await res.json();
        if (seq !== feePreviewSeq) return;
        const list = Object.values(data.students || {});
        const moved = list.filter(p => p.posts);
        const up = moved.filter(p => p.delta > 0).reduce((a, p) => a + p.delta, 0);
        const down = moved.filter(p => p.delta < 0).reduce((a, p) => a - p.delta, 0);
        const missing = list.filter(p => p.note && p.note.startsWith('No fee structure')).length;
        const unbilled = list.filter(p => p.note && p.note.startsWith('Not billed')).length;
        const parts = [];
        if (up) parts.push('+' + up.toLocaleString() + ' UGX');
        if (down) parts.push('−' + down.toLocaleString() + ' UGX');
        let text = moved.length ? parts.join(', ') + ' across ' + moved.length + ' student' + (moved.length === 1 ? '' : 's') : 'No change';
        if (unbilled) text += ' · ' + unbilled + ' not billed yet';
        if (missing) text += ' · ' + missing + ' with no matching fee structure (left as is)';
        row.innerHTML = '<span class="label">Term fees' + (data.term ? ' (' + escapeHtml(data.term) + ')' : '') + '</span><span class="value' + (moved.length ? ' changed' : '') + '">' + escapeHtml(text) + '</span>';
      } catch (e) {
        if (seq === feePreviewSeq) row.innerHTML = '<span class="label">Term fees</span><span class="value">Couldn’t check</span>';
      }
    }

    // ========================================================================
    // TRANSFER OPERATION PREVIEW
    // ========================================================================

    // Stream moves stay within one level: offer only that level's streams.
    function selectedLevels() {
      const levels = window.BULK_STREAM_LEVELS || {};
      const set = new Set();
      selectedStudents.forEach(s => {
        const lv = levels[s.classId];
        if (lv !== undefined) set.add(lv);
      });
      return set;
    }

    function prepareTransfer() {
      const sel = document.getElementById('bulkTargetClass');
      if (!sel) return;
      const levels = selectedLevels();
      const note = document.getElementById('transferLevelNote');
      const text = document.getElementById('transferLevelText');
      const one = levels.size === 1 ? [...levels][0] : null;
      [...sel.options].forEach(o => { if (o.value) o.hidden = o.disabled = String(o.dataset.level) !== String(one); });
      const choices = [...sel.options].filter(o => o.value && !o.disabled).length;
      if (sel.selectedOptions[0]?.disabled) sel.value = '';
      sel.disabled = one === null || choices < 2;
      if (levels.size > 1) {
        note.style.display = ''; text.innerHTML = '<strong>Pick students from one level.</strong> A stream move keeps students at their level; the ticked students are in ' + levels.size + ' different levels. To change a student\'s level, edit the student or use promotions.';
      } else if (one !== null && choices < 2) {
        note.style.display = ''; text.innerHTML = 'This level has only one stream, so there is nowhere to move these students.';
      } else {
        note.style.display = 'none';
      }
      document.getElementById('transferPreviewContent').innerHTML = '<p class="text-muted">Choose the stream to see a summary</p>';
    }

    let transferCheckSeq = 0;
    document.getElementById('bulkTargetClass')?.addEventListener('change', async function() {
      const preview = document.getElementById('transferPreviewContent');
      if (!this.value) { preview.innerHTML = '<p class="text-muted">Choose the stream to see a summary</p>'; return; }
      const target = this.options[this.selectedIndex].text;
      const already = selectedStudents.filter(s => s.classId === this.value).length;
      const base = `<div class="bulk-ops-preview-item"><span class="label">Students to move</span><span class="value">${selectedStudents.length - already}</span></div>
        <div class="bulk-ops-preview-item"><span class="label">To</span><span class="value changed">${escapeHtml(target)}</span></div>` +
        (already ? `<div class="bulk-ops-preview-item"><span class="label">Already there, skipped</span><span class="value">${already}</span></div>` : '') +
        `<div class="bulk-ops-preview-item"><span class="label">Fees</span><span class="value">No change</span></div>`;
      preview.innerHTML = base + '<div class="bulk-ops-preview-item"><span class="label">Subjects</span><span class="value">Checking…</span></div>';
      const seq = ++transferCheckSeq;
      try {
        const res = await fetch('{{ route("streams.check") }}', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }, body: JSON.stringify({ to: +this.value, students: selectedStudents.map(s => +s.id) }) });
        const data = await res.json();
        if (seq !== transferCheckSeq) return;
        const warnings = Object.entries(data.warnings || {});
        const names = Object.fromEntries(selectedStudents.map(s => [String(s.id), s.name]));
        preview.innerHTML = base + (warnings.length
          ? `<div class="bulk-ops-preview-item"><span class="label">Subjects</span><span class="value">${warnings.length} to check</span></div>` + warnings.map(([id, notes]) => `<p class="text-muted" style="margin:4px 0 0;font-size:.8rem"><strong>${escapeHtml(names[id] || 'Student')}:</strong> ${escapeHtml(notes.join(' '))}</p>`).join('')
          : '<div class="bulk-ops-preview-item"><span class="label">Subjects</span><span class="value">No problems</span></div>');
      } catch (e) {
        if (seq === transferCheckSeq) preview.innerHTML = base;
      }
    });

    // ========================================================================
    // CONTACT OPERATION
    // ========================================================================

    document.getElementById('bulkMessage')?.addEventListener('input', function() {
      document.getElementById('charCount').textContent = this.value.length;
    });

    document.getElementById('bulkMessageTemplate')?.addEventListener('change', function() {
      const templates = {
        'fees_reminder': 'Dear Parent/Guardian, this is a reminder that school fees for {student_name} are due. Please make payment at your earliest convenience. Thank you.',
        'attendance_alert': 'Dear Parent/Guardian, we noticed that {student_name} has been absent recently. Please contact the school if there are any concerns.',
        'general_notice': 'Dear Parent/Guardian of {student_name}, ',
        'meeting_invite': 'Dear Parent/Guardian, you are invited to attend a school meeting regarding {student_name}. Please contact us for details.'
      };

      const messageField = document.getElementById('bulkMessage');
      if (this.value && templates[this.value]) {
        messageField.value = templates[this.value];
        document.getElementById('charCount').textContent = messageField.value.length;
      }
    });

    // ========================================================================
    // EXECUTE BULK OPERATION
    // ========================================================================

    window.executeBulkOperation = function() {
      const studentIds = selectedStudents.map(s => s.id);

      if (studentIds.length === 0) {
        showOperationToast('No students selected', 'error');
        return;
      }

      switch (currentOperation) {
        case 'edit':
          executeBulkEdit(studentIds);
          break;
        case 'transfer':
          executeBulkTransfer(studentIds);
          break;
        case 'deactivate':
          executeBulkDeactivate(studentIds);
          break;
        case 'export':
          executeBulkExport(studentIds);
          break;
        case 'contact':
          executeBulkContact(studentIds);
          break;
      }
    };

    function executeBulkEdit(studentIds) {
      const section = document.querySelector('input[name="bulk_section"]:checked')?.value || '';
      const studentType = document.getElementById('bulkStudentType')?.value || '';
      const status = document.getElementById('bulkNewContinuing')?.value || '';

      if (!section && !studentType && !status) {
        showOperationToast('Please select at least one field to update', 'warning');
        return;
      }

      showProcessing('Updating Students', 'Applying changes to selected students...');

      const formData = new FormData();
      formData.append('_token', '{{ csrf_token() }}');
      studentIds.forEach(id => formData.append('student_ids[]', id));
      if (section) formData.append('section', section);
      if (studentType) formData.append('student_type', studentType);
      if (status) formData.append('new_continuing', status);

      fetch('{{ route("students.bulk-edit") }}', {
        method: 'POST',
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      })
        .then(response => {
          if (response.redirected) {
            window.location.href = response.url;
            return;
          }
          return response.json();
        })
        .then(data => {
          hideProcessing();
          if (!data) return;
          if (data.success === false || data.errors) {
            const first = data.errors ? Object.values(data.errors).flat()[0] : null;
            showOperationToast(first || data.message || 'Failed to update students', 'error');
            return;
          }
          const n = data.updated_count ?? 0;
          showOperationToast(n ? data.message : 'Nothing changed: the ticked students already had those values.', n ? 'success' : 'info');
          closeBulkOperations();
          if (n) setTimeout(() => window.location.reload(), 1000);
        })
        .catch(error => {
          hideProcessing();
          console.error('Error:', error);
          showOperationToast('Failed to update students', 'error');
        });
    }

    function executeBulkTransfer(studentIds) {
      const targetClass = document.getElementById('bulkTargetClass')?.value;
      const reason = document.getElementById('bulkMoveReason')?.value;
      const note = document.getElementById('bulkMoveNote')?.value.trim() || null;

      if (!targetClass) {
        showOperationToast('Choose the stream to move the students to', 'warning');
        return;
      }
      if (!reason) {
        showOperationToast('Choose a reason for the move', 'warning');
        return;
      }

      showProcessing('Moving students', 'Moving the students to their new stream…');

      fetch('{{ route("streams.move") }}', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({ to: +targetClass, students: studentIds.map(Number), reason, note }),
      })
        .then(async res => ({ ok: res.ok, data: await res.json().catch(() => ({})) }))
        .then(({ ok, data }) => {
          hideProcessing();
          if (!ok) {
            const first = data.errors ? Object.values(data.errors).flat()[0] : null;
            showOperationToast(first || data.message || 'The move could not be saved. Nothing was changed.', 'error');
            return;
          }
          showOperationToast(data.message, data.moved ? 'success' : 'info');
          closeBulkOperations();
          if (data.moved) setTimeout(() => window.location.reload(), 1200);
        })
        .catch(() => {
          hideProcessing();
          showOperationToast('The move could not be saved. Nothing was changed.', 'error');
        });
    }

    function executeBulkDeactivate(studentIds) {
      const reason = document.getElementById('bulkDeactivationReason').value.trim();

      if (!reason) {
        showOperationToast('Please provide a reason for deactivation', 'warning');
        document.getElementById('bulkDeactivationReason').focus();
        return;
      }

      showProcessing('Deactivating Students', 'Processing deactivation...');

      const formData = new FormData();
      formData.append('_token', '{{ csrf_token() }}');
      studentIds.forEach(id => formData.append('student_ids[]', id));
      formData.append('deactivation_reason', reason);

      fetch('{{ route("students.bulk-deactivate") }}', {
        method: 'POST',
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
        .then(response => {
          if (response.redirected) {
            window.location.href = response.url;
            return;
          }
          return response.json();
        })
        .then(data => {
          hideProcessing();
          showOperationToast('Students deactivated successfully!', 'success');
          closeBulkOperations();
          setTimeout(() => window.location.reload(), 1000);
        })
        .catch(error => {
          hideProcessing();
          console.error('Error:', error);
          showOperationToast('Failed to deactivate students', 'error');
        });
    }

    function executeBulkExport(studentIds) {
      const format = document.querySelector('input[name="export_format"]:checked').value;
      const fields = Array.from(document.querySelectorAll('input[name="export_fields[]"]:checked')).map(c => c.value);

      if (fields.length === 0) {
        showOperationToast('Please select at least one field to export', 'warning');
        return;
      }

      showProcessing('Exporting Data', 'Preparing your export file...');

      // Build export URL
      const params = new URLSearchParams();
      studentIds.forEach(id => params.append('student_ids[]', id));
      params.append('format', format);
      fields.forEach(f => params.append('fields[]', f));

      // Redirect to export endpoint
      setTimeout(() => {
        hideProcessing();
        window.location.href = `{{ route("students.export") }}?${params.toString()}`;
        showOperationToast('Export started!', 'success');
      }, 1500);
    }

    function executeBulkContact(studentIds) {
      const field = document.getElementById('bulkMessage');
      const message = field?.value.trim();

      if (!message) {
        showOperationToast('Type the message to send', 'warning');
        field?.focus();
        return;
      }
      if (document.getElementById('contactCount')?.textContent === '0') {
        showOperationToast('None of the ticked students has a guardian phone number', 'warning');
        return;
      }

      showProcessing('Sending texts', 'Sending to the guardians…');

      const fd = new FormData();
      fd.append('contact_type', 'sms');
      fd.append('recipient_filter', 'custom');
      fd.append('message', message);
      studentIds.forEach(id => fd.append('student_ids[]', id));

      fetch('{{ route("students.bulk-contact") }}', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
      })
        .then(async res => ({ ok: res.ok, data: await res.json().catch(() => ({})) }))
        .then(({ ok, data }) => {
          hideProcessing();
          if (!ok) {
            const first = data.errors ? Object.values(data.errors).flat()[0] : null;
            showOperationToast(first || data.message || 'The messages could not be sent.', 'error');
            return;
          }
          showOperationToast(data.message, data.sent ? (data.failed ? 'warning' : 'success') : 'error');
          if (data.sent) closeBulkOperations();
        })
        .catch(() => {
          hideProcessing();
          showOperationToast('The messages could not be sent.', 'error');
        });
    }

    // ========================================================================
    // PROCESSING UI
    // ========================================================================

    function showProcessing(title, message) {
      document.getElementById('processingTitle').textContent = title;
      document.getElementById('processingMessage').textContent = message;
      document.getElementById('bulkOpsProgressBar').style.width = '0%';
      document.getElementById('bulkOpsProgressText').textContent = '0%';
      document.getElementById('bulkOpsProcessing').style.display = 'flex';
    }

    function hideProcessing() {
      document.getElementById('bulkOpsProcessing').style.display = 'none';
    }

    function updateProgress(percent) {
      document.getElementById('bulkOpsProgressBar').style.width = percent + '%';
      document.getElementById('bulkOpsProgressText').textContent = percent + '%';
    }

    // ========================================================================
    // UTILITIES
    // ========================================================================

    function showOperationToast(message, type) { window.spToast && window.spToast({ danger: 'error', fail: 'error', warn: 'warning' }[type] || type, message); }

    function escapeHtml(text) {
      if (!text) return '';
      const div = document.createElement('div');
      div.textContent = text;
      return div.innerHTML;
    }

  })();
</script>
