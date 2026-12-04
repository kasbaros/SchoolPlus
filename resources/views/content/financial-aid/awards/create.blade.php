@extends('layouts/contentNavbarLayout')
@section('title', 'Create Financial Aid Award')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
@endsection

@section('page-style')
  <style>
    :root {
      --fa-primary: #0891b2;
      --fa-primary-light: #06b6d4;
      --fa-primary-soft: rgba(8, 145, 178, 0.08);
      --fa-primary-glow: rgba(8, 145, 178, 0.15);
      --fa-success: #10b981;
      --fa-success-soft: rgba(16, 185, 129, 0.1);
      --fa-danger: #ef4444;
      --fa-danger-soft: rgba(239, 68, 68, 0.1);
      --fa-warning: #f59e0b;
      --fa-warning-soft: rgba(245, 158, 11, 0.1);
      --fa-info: #3b82f6;
      --fa-info-soft: rgba(59, 130, 246, 0.1);
      --fa-purple: #8b5cf6;
      --fa-purple-soft: rgba(139, 92, 246, 0.1);
      --fa-surface: #ffffff;
      --fa-surface-secondary: #f8fafc;
      --fa-surface-tertiary: #f1f5f9;
      --fa-border: #e2e8f0;
      --fa-border-light: #f1f5f9;
      --fa-text-primary: #0f172a;
      --fa-text-secondary: #475569;
      --fa-text-muted: #94a3b8;
      --fa-radius-sm: 8px;
      --fa-radius-md: 12px;
      --fa-radius-lg: 16px;
      --fa-transition: all 0.2s ease;
    }

    .fa-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
    }

    .fa-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .fa-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-primary-soft);
      border-radius: var(--fa-radius-md);
      color: var(--fa-primary);
      font-size: 1.6rem;
    }

    .fa-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      margin: 0;
    }

    .fa-page-subtitle {
      font-size: 0.875rem;
      color: var(--fa-text-muted);
      margin: 4px 0 0 0;
    }

    .fa-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--fa-radius-sm);
      cursor: pointer;
      transition: var(--fa-transition);
      text-decoration: none;
    }

    .fa-btn-primary {
      color: white;
      background: var(--fa-primary);
    }

    .fa-btn-primary:hover {
      background: var(--fa-primary-light);
      color: white;
    }

    .fa-btn-secondary {
      color: var(--fa-text-secondary);
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
    }

    .fa-btn-secondary:hover {
      background: var(--fa-surface-secondary);
    }

    /* Form Layout */
    .fa-form-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 24px;
    }

    @media (max-width: 1200px) {
      .fa-form-grid {
        grid-template-columns: 1fr;
      }
    }

    .fa-card {
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-lg);
      overflow: hidden;
    }

    .fa-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 24px;
      border-bottom: 1px solid var(--fa-border);
      background: var(--fa-surface-secondary);
    }

    .fa-step { display:inline-grid; place-items:center; width:22px; height:22px; border-radius:50%; background:var(--bs-primary); color:#fff; font-size:.75rem; font-weight:600; margin-right:4px; }
    .fa-preview { display:flex; gap:12px; align-items:flex-start; padding:12px 14px; border-radius:10px; border:1px solid var(--bs-border-color); background:var(--bs-tertiary-bg, rgba(0,0,0,.02)); margin-bottom:16px; }
    .fa-preview > i { font-size:1.4rem; color:var(--bs-primary); }
    .fa-preview-label { font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:var(--bs-secondary-color); }
    .fa-preview-text { font-weight:500; font-variant-numeric:tabular-nums; }
    .fa-preview.is-ok { border-color:rgba(25,135,84,.35); }
    .fa-preview.is-ok > i { color:var(--bs-success); }
    .fa-status-steps { margin:0 0 20px; padding-left:1.2rem; font-size:.85rem; color:var(--bs-secondary-color); }
    .fa-status-steps li { margin-bottom:2px; }
    .fa-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .fa-card-title i {
      color: var(--fa-primary);
    }

    .fa-card-body {
      padding: 24px;
    }

    .fa-form-group {
      margin-bottom: 20px;
    }

    .fa-form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin-bottom: 8px;
    }

    .fa-form-label.required::after {
      content: '*';
      color: var(--fa-danger);
      margin-left: 4px;
    }

    .fa-form-input, .fa-form-select, .fa-form-textarea {
      width: 100%;
      padding: 10px 14px;
      font-size: 0.875rem;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
      background: var(--fa-surface);
      color: var(--fa-text-primary);
      transition: var(--fa-transition);
    }

    .fa-form-input:focus, .fa-form-select:focus, .fa-form-textarea:focus {
      outline: none;
      border-color: var(--fa-primary);
      box-shadow: 0 0 0 3px var(--fa-primary-glow);
    }

    .fa-form-row {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }

    @media (max-width: 576px) {
      .fa-form-row {
        grid-template-columns: 1fr;
      }
    }

    .fa-form-help {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
      margin-top: 6px;
    }

    /* Program Selector */
    .fa-program-option {
      padding: 16px;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-md);
      cursor: pointer;
      transition: var(--fa-transition);
      margin-bottom: 12px;
    }

    .fa-program-option:hover {
      border-color: var(--fa-primary);
      background: var(--fa-primary-soft);
    }

    .fa-program-option.selected {
      border-color: var(--fa-primary);
      background: var(--fa-primary-soft);
    }

    .fa-program-option-header {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 8px;
    }

    .fa-program-option-icon {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--fa-radius-sm);
      font-size: 1.1rem;
    }

    .fa-program-option-icon.scholarship {
      background: var(--fa-purple-soft);
      color: var(--fa-purple);
    }

    .fa-program-option-icon.bursary {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-program-option-icon.discount {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-program-option-title {
      font-weight: 600;
      color: var(--fa-text-primary);
    }

    .fa-program-option-desc {
      font-size: 0.8rem;
      color: var(--fa-text-muted);
    }

    /* Student Preview */
    .fa-student-preview {
      padding: 20px;
      background: var(--fa-surface-secondary);
      border-radius: var(--fa-radius-md);
      text-align: center;
    }

    .fa-student-preview-avatar {
      width: 64px;
      height: 64px;
      margin: 0 auto 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
      border-radius: var(--fa-radius-md);
      font-size: 1.5rem;
      font-weight: 700;
    }

    .fa-student-preview-name {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin-bottom: 4px;
    }

    .fa-student-preview-detail {
      font-size: 0.8rem;
      color: var(--fa-text-muted);
    }

    /* Select2 Styling */
    .select2-container--default .select2-selection--single {
      height: 42px;
      padding: 6px 14px;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 28px;
      padding-left: 0;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 40px;
    }

    /* Custom Award Section */
    #customAwardSection {
      display: none;
    }

    #customAwardSection.show {
      display: block;
    }

    /* Kit bridge: inside the SP kit the --fa-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --fa-border: var(--tk-border);
      --fa-border-light: var(--tk-border);
      --fa-danger: var(--tk-bad);
      --fa-danger-soft: var(--tk-bad-soft);
      --fa-primary: var(--tk-primary);
      --fa-primary-glow: var(--tk-primary-soft);
      --fa-primary-light: var(--tk-primary-strong);
      --fa-primary-soft: var(--tk-primary-soft);
      --fa-radius-md: var(--tk-radius);
      --fa-success: var(--tk-ok);
      --fa-success-soft: var(--tk-ok-soft);
      --fa-surface: var(--tk-surface);
      --fa-surface-secondary: var(--tk-surface-2);
      --fa-surface-tertiary: var(--tk-surface-2);
      --fa-text-muted: var(--tk-ink-3);
      --fa-text-primary: var(--tk-ink);
      --fa-text-secondary: var(--tk-ink-2);
      --fa-warning: var(--tk-warn);
      --fa-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --fa-info: #93c5fd;
      --fa-info-soft: rgba(59, 130, 246, .14);
      --fa-purple: #c4b5fd;
      --fa-purple-soft: rgba(139, 92, 246, .14);
    }
    .sp-page.fa-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .fa-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

      .fa-form-errors {
      margin-bottom: 1.25rem;
      padding: 0.875rem 1rem;
      border-radius: 10px;
      border: 1px solid var(--fa-danger);
      background: var(--fa-danger-soft);
      color: var(--fa-danger);
      font-size: 0.875rem;
    }
    .fa-form-errors ul { margin: 0.375rem 0 0; padding-left: 1.125rem; }
  </style>
@endsection

@section('content')
<div class="sp-page fa-hub">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('financial-aid.awards.index') }}">Awards</a></li>
      <li class="breadcrumb-item active">Create Award</li>
    </ol>
  </nav>

  <x-sp.page-header eyebrow="Financial aid" title="Create Financial Aid Award" lede="Award a scholarship, bursary, or discount to a student">
  </x-sp.page-header>
  <form action="{{ route('financial-aid.awards.store') }}" method="POST">
    @if($errors->any())
      <div class="fa-form-errors" role="alert">
        <strong>Please fix the following:</strong>
        <ul>
          @foreach($errors->all() as $message)
            <li>{{ $message }}</li>
          @endforeach
        </ul>
      </div>
    @endif
    @csrf
    <div class="fa-form-grid">
      <!-- Main Form -->
      <div>
        <!-- Student Selection -->
        <div class="fa-card mb-4">
          <div class="fa-card-header">
            <h3 class="fa-card-title">
              <i class="bx bx-user"></i> <span class="fa-step">1</span> Select student
            </h3>
          </div>
          <div class="fa-card-body">
            <div class="fa-form-group">
              <label class="fa-form-label required">Student</label>
              <select name="student_id" id="studentSelect" class="fa-form-select" required style="width: 100%;">
                @if($student)
                  <option value="{{ $student->id }}" selected>
                    {{ $student->surname }} {{ $student->first_name }} ({{ $student->student_code }})
                    - {{ $student->class->name ?? 'N/A' }}
                  </option>
                @endif
              </select>
              <div class="fa-form-help">Search by name or student code</div>
            </div>
          </div>
        </div>

        <!-- Award Type Selection -->
        <div class="fa-card mb-4">
          <div class="fa-card-header">
            <h3 class="fa-card-title">
              <i class="bx bx-gift"></i> <span class="fa-step">2</span> Choose the award
            </h3>
          </div>
          <div class="fa-card-body">
            <div class="fa-form-group">
              <label class="fa-form-label">Award From</label>
              <div class="fa-form-row">
                <label class="fa-program-option" id="programOption">
                  <input type="radio" name="award_source" value="program" checked style="display: none;">
                  <div class="fa-program-option-header">
                    <div class="fa-program-option-icon scholarship"><i class="bx bx-folder"></i></div>
                    <div>
                      <div class="fa-program-option-title">From Program</div>
                      <div class="fa-program-option-desc">Select an existing program template</div>
                    </div>
                  </div>
                </label>
                <label class="fa-program-option" id="customOption">
                  <input type="radio" name="award_source" value="custom" style="display: none;">
                  <div class="fa-program-option-header">
                    <div class="fa-program-option-icon bursary"><i class="bx bx-edit"></i></div>
                    <div>
                      <div class="fa-program-option-title">Custom Award</div>
                      <div class="fa-program-option-desc">Create a one-time custom award</div>
                    </div>
                  </div>
                </label>
              </div>
            </div>

            <!-- Program Selection -->
            <div id="programSelectSection">
              <div class="fa-form-group">
                <label class="fa-form-label required">Select Program</label>
                <select name="financial_aid_program_id" id="programSelect" class="fa-form-select">
                  <option value="">Choose a program...</option>
                  @foreach($programs as $program)
                    <option value="{{ $program->id }}"
                            data-type="{{ $program->type }}"
                            data-coverage-type="{{ $program->coverage_type }}"
                            data-coverage-value="{{ $program->coverage_value }}"
                      {{ request('program_id') == $program->id ? 'selected' : '' }}>
                      {{ $program->name }} ({{ $program->type_label }} - {{ $program->coverage_description }})
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <!-- Custom Award Section -->
            <div id="customAwardSection">
              <div class="fa-form-group">
                <label class="fa-form-label required">Award Name</label>
                <input type="text" name="name" class="fa-form-input" placeholder="e.g., Special Circumstance Bursary">
              </div>

              <div class="fa-form-row">
                <div class="fa-form-group">
                  <label class="fa-form-label required">Type</label>
                  <select name="type" class="fa-form-select">
                    @foreach($typeOptions as $value => $label)
                      <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="fa-form-group">
                  <label class="fa-form-label required">Coverage Type</label>
                  <select name="coverage_type" class="fa-form-select" id="customCoverageType">
                    @foreach($coverageTypeOptions as $value => $label)
                      <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div class="fa-form-group" id="customCoverageValueGroup">
                <label class="fa-form-label">Coverage Value</label>
                <input type="number" name="coverage_value" class="fa-form-input" placeholder="e.g., 50 for 50%"
                       step="0.01" min="0">
              </div>
            </div>
          </div>
        </div>

        <!-- Award Details -->
        <div class="fa-card mb-4">
          <div class="fa-card-header">
            <h3 class="fa-card-title">
              <i class="bx bx-detail"></i> <span class="fa-step">3</span> Amount and dates
            </h3>
          </div>
          <div class="fa-card-body">
            <div class="fa-form-row">
              <div class="fa-form-group">
                <label class="fa-form-label" for="awardedAmount">Total limit across all terms (UGX) <span class="fw-normal text-body-secondary">— optional</span></label>
                <input type="number" name="awarded_amount" id="awardedAmount" class="fa-form-input" placeholder="No limit"
                       min="0" aria-describedby="awardedAmountHelp">
                <div class="fa-form-help" id="awardedAmountHelp">This is not the amount per term — coverage above sets that. Use this only to stop the award once this much has been taken off in total.</div>
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label">Effective Date</label>
                <input type="date" name="effective_date" class="fa-form-input" value="{{ old('effective_date', date('Y-m-d')) }}">
              </div>
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label">Expiry Date</label>
              <input type="date" name="expiry_date" class="fa-form-input" value="{{ old('expiry_date') }}">
              <div class="fa-form-help">Leave empty for no expiry</div>
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label d-flex align-items-center gap-2">
                <input type="checkbox" name="auto_apply" value="1"> Auto-apply to future terms
              </label>
              <div class="fa-form-help">Take the award off automatically each time a new term's fees are charged.</div>
            </div>

            <div class="fa-form-group">
              <label class="fa-form-label d-flex align-items-center gap-2">
                <input type="checkbox" name="apply_now" value="1"> Apply to this term now, once it's active
              </label>
              <div class="fa-form-help">Use this if the term has already started and its fees are charged.</div>
            </div>

            <div class="fa-preview" id="aidPreview" aria-live="polite">
              <i class="bx bx-calculator" aria-hidden="true"></i>
              <div>
                <div class="fa-preview-label">This term</div>
                <div class="fa-preview-text" id="aidPreviewText">Pick a student to see how much comes off.</div>
              </div>
            </div>

            <ol class="fa-status-steps" aria-label="What happens next">
              <li><strong>Pending</strong> — saved, waiting for approval.</li>
              <li><strong>Approved</strong> — signed off, not yet taking money off.</li>
              <li><strong>Active</strong> — comes off the student's fees.</li>
            </ol>

            <div class="fa-form-group">
              <label class="fa-form-label">Notes</label>
              <textarea name="notes" class="fa-form-textarea" rows="3"
                        placeholder="Any additional notes about this award..."></textarea>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="d-flex gap-3">
          <button type="submit" class="sp-button sp-go">
            <i class="bx bx-check"></i> Create Award
          </button>
          <a href="{{ route('financial-aid.awards.index') }}" class="sp-button sp-quiet">
            Cancel
          </a>
        </div>
      </div>

      <!-- Sidebar -->
      <div>
        <!-- Student Preview -->
        <div class="fa-card mb-4">
          <div class="fa-card-header">
            <h3 class="fa-card-title">
              <i class="bx bx-user-check"></i> Selected Student
            </h3>
          </div>
          <div class="fa-card-body">
            <div class="fa-student-preview" id="studentPreview">
              @if($student)
                <div class="fa-student-preview-avatar">
                  {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->surname, 0, 1)) }}
                </div>
                <div class="fa-student-preview-name">{{ $student->surname }} {{ $student->first_name }}</div>
                <div class="fa-student-preview-detail">{{ $student->student_code }}</div>
                <div class="fa-student-preview-detail">{{ $student->class->name ?? 'N/A' }}</div>
              @else
                <div class="fa-student-preview-avatar"
                     style="background: var(--fa-surface-tertiary); color: var(--fa-text-muted);">
                  <i class="bx bx-user"></i>
                </div>
                <div class="fa-student-preview-name" style="color: var(--fa-text-muted);">No Student Selected</div>
                <div class="fa-student-preview-detail">Search and select a student</div>
              @endif
            </div>
          </div>
        </div>

        <!-- Quick Tips -->
        <div class="fa-card">
          <div class="fa-card-header">
            <h3 class="fa-card-title">
              <i class="bx bx-bulb"></i> Tips
            </h3>
          </div>
          <div class="fa-card-body">
            <ul style="padding-left: 20px; margin: 0; font-size: 0.875rem; color: var(--fa-text-secondary);">
              <li style="margin-bottom: 12px;">Use <strong>programs</strong> for standard scholarships and bursaries.
              </li>
              <li style="margin-bottom: 12px;"><strong>Custom awards</strong> are for one-time or special circumstances.
              </li>
              <li style="margin-bottom: 12px;">Enable <strong>auto-apply</strong> to automatically reduce fees when
                charged.
              </li>
              <li>Awards need to be <strong>approved</strong> and <strong>activated</strong> before they take effect.
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
@endsection

@section('page-script')
  <script>
    // Clean empty date fields before form submission to prevent DateMalformedStringException
    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', function(e) {
        this.querySelectorAll('input[type="date"]').forEach(input => {
          if (!input.value || input.value.trim() === '') {
            input.disabled = true;
          }
        });
      });
    });

    $(document).ready(function() {
      // Student Search
      $('#studentSelect').select2({
        placeholder: 'Search for a student...',
        allowClear: true,
        minimumInputLength: 2,
        ajax: {
          url: '{{ route("financial-aid.awards.search-students") }}',
          dataType: 'json',
          delay: 300,
          data: function(params) {
            return { q: params.term };
          },
          processResults: function(data) {
            return {
              results: data.map(function(item) {
                return { id: item.id, text: item.text, ...item };
              })
            };
          }
        }
      }).on('select2:select', function(e) {
        updateStudentPreview(e.params.data);
      });

      // Award source toggle
      const programOption = document.getElementById('programOption');
      const customOption = document.getElementById('customOption');
      const programSection = document.getElementById('programSelectSection');
      const customSection = document.getElementById('customAwardSection');

      programOption.addEventListener('click', function() {
        programOption.classList.add('selected');
        customOption.classList.remove('selected');
        programSection.style.display = 'block';
        customSection.classList.remove('show');
      });

      customOption.addEventListener('click', function() {
        customOption.classList.add('selected');
        programOption.classList.remove('selected');
        programSection.style.display = 'none';
        customSection.classList.add('show');
      });

      // Initialize
      programOption.classList.add('selected');

      // Live "this term" preview
      const previewBox = document.getElementById('aidPreview');
      const previewText = document.getElementById('aidPreviewText');
      let previewTimer = null, previewSeq = 0;
      function val(name) { const el = document.querySelector('[name="' + name + '"]'); return el ? el.value : ''; }
      function refreshPreview() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(function () {
          const params = new URLSearchParams({
            student_id: $('#studentSelect').val() || '',
            award_source: customOption.classList.contains('selected') ? 'custom' : 'program',
            program_id: val('financial_aid_program_id'),
            type: val('type'),
            coverage_type: val('coverage_type'),
            coverage_value: customOption.classList.contains('selected') ? val('coverage_value') : '',
            awarded_amount: val('awarded_amount')
          });
          const seq = ++previewSeq;
          previewText.textContent = 'Working it out…';
          fetch('{{ route("financial-aid.awards.draft-preview") }}?' + params.toString(), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
              if (seq !== previewSeq) return;
              previewText.textContent = d.message || '';
              previewBox.classList.toggle('is-ok', Number(d.amount) > 0);
            })
            .catch(function () { if (seq === previewSeq) previewText.textContent = 'Could not work out the amount right now.'; });
        }, 350);
      }
      $('#studentSelect').on('change', refreshPreview);
      programOption.addEventListener('click', refreshPreview);
      customOption.addEventListener('click', refreshPreview);
      const awardForm = previewBox.closest('form');
      awardForm.addEventListener('input', function (e) {
        if (['financial_aid_program_id','type','coverage_type','coverage_value','awarded_amount'].includes(e.target.name)) refreshPreview();
      });
      awardForm.addEventListener('change', function (e) {
        if (['financial_aid_program_id','type','coverage_type'].includes(e.target.name)) refreshPreview();
      });

      // Custom coverage type toggle
      document.getElementById('customCoverageType')?.addEventListener('change', function() {
        const valueGroup = document.getElementById('customCoverageValueGroup');
        valueGroup.style.display = this.value === 'full' ? 'none' : '';
      });
    });

    function updateStudentPreview(data) {
      const preview = document.getElementById('studentPreview');
      if (data) {
        const initials = data.name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
        preview.innerHTML = `
          <div class="fa-student-preview-avatar">${initials}</div>
          <div class="fa-student-preview-name">${data.name}</div>
          <div class="fa-student-preview-detail">${data.code}</div>
          <div class="fa-student-preview-detail">${data.class}</div>
        `;
      }
    }

  </script>
@endsection
