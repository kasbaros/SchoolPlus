{{--
================================================================================
STUDENT FORM - UNIFIED SLIDE-OVER PANEL
================================================================================
Phase 3 of Student Module Redesign
Consolidates: _create_students_form.blade.php + edit.blade.php

Features:
- Slide-over panel (right side)
- Supports CREATE and EDIT modes
- Step-based navigation for better UX
- Real-time validation
- Smooth animations
- Keyboard accessible (ESC to close)

Usage:
1. Include this partial in student-hub.blade.php or student-profile.blade.php
2. Call openStudentForm() for create mode
3. Call openStudentForm(studentId) for edit mode

Required Variables:
- $classes (collection of available classes)
- $currentTerm (current term object)
- $school (school object for school type checks)

Optional Variables:
- $student (for edit mode - passed via AJAX)
================================================================================
--}}

{{-- Slide-over Backdrop --}}
<div id="studentFormBackdrop" class="stu-form-backdrop" onclick="closeStudentForm()"></div>

{{-- Slide-over Panel --}}
<div id="studentFormPanel" class="stu-form-panel sp-dialog" role="dialog" aria-modal="true" aria-labelledby="formTitle">
  {{-- Panel Header --}}
  <div class="stu-form-header">
    <div class="stu-form-header-content">
      <div class="stu-form-header-icon" id="formHeaderIcon">
        <i class="bx bx-user-plus"></i>
      </div>
      <div class="stu-form-header-text">
        <h2 id="formTitle">New Student</h2>
        <p id="formSubtitle">Fill in the student's information</p>
      </div>
    </div>
    <button type="button" class="stu-form-close" onclick="closeStudentForm()" aria-label="Close form">
      <i class="bx bx-x"></i>
    </button>
  </div>

  {{-- Step Indicators --}}
  <div class="stu-form-steps">
    <div class="stu-form-step active" data-step="1">
      <div class="step-number">1</div>
      <div class="step-label">Personal</div>
    </div>
    <div class="stu-form-step-line"></div>
    <div class="stu-form-step" data-step="2">
      <div class="step-number">2</div>
      <div class="step-label">Academic</div>
    </div>
    <div class="stu-form-step-line"></div>
    <div class="stu-form-step" data-step="3">
      <div class="step-number">3</div>
      <div class="step-label">Guardian</div>
    </div>
  </div>

  {{-- Form Content --}}
  <form id="studentForm" class="stu-form-content" novalidate>
    @csrf
    <input type="hidden" id="formMethod" name="_method" value="POST">
    <input type="hidden" id="studentId" name="student_id" value="">

    {{-- Loading Overlay --}}
    <div id="formLoadingOverlay" class="stu-form-loading" style="display: none;">
      <div class="stu-form-loading-spinner"></div>
      <p>Loading student data...</p>
    </div>

    {{-- Step 1: Personal Information --}}
    <div class="stu-form-step-content active" data-step="1">
      <div class="stu-form-section">
        <div class="stu-form-section-header">
          <i class="bx bx-user"></i>
          <span>Basic Information</span>
        </div>

        <div class="stu-form-row">
          <div class="stu-form-group">
            <label for="first_name" class="stu-form-label required">First Name</label>
            <input type="text" id="first_name" name="first_name" class="stu-form-input"
                   placeholder="Enter first name" required>
            <span class="stu-form-error">First name is required</span>
          </div>
          <div class="stu-form-group">
            <label for="surname" class="stu-form-label required">Surname</label>
            <input type="text" id="surname" name="surname" class="stu-form-input"
                   placeholder="Enter surname" required>
            <span class="stu-form-error">Surname is required</span>
          </div>
        </div>

        <div class="stu-form-group">
          <label for="other_names" class="stu-form-label">Other Names</label>
          <input type="text" id="other_names" name="other_names" class="stu-form-input"
                 placeholder="Enter other names (optional)">
        </div>

        <div class="stu-form-row">
          <div class="stu-form-group">
            <label for="gender" class="stu-form-label required">Gender</label>
            <select id="gender" name="gender" class="stu-form-select" required>
              <option value="">Select gender</option>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
            </select>
            <span class="stu-form-error">Please select a gender</span>
          </div>
          <div class="stu-form-group">
            <label for="date_of_birth" class="stu-form-label required">Date of Birth</label>
            <input type="date" id="date_of_birth" name="date_of_birth" class="stu-form-input" required>
            <span class="stu-form-error">Date of birth is required</span>
          </div>
        </div>
      </div>

      <div class="stu-form-section">
        <div class="stu-form-section-header">
          <i class="bx bx-globe"></i>
          <span>Demographics</span>
        </div>

        <div class="stu-form-row">
          <div class="stu-form-group">
            <label for="nationality" class="stu-form-label required">Nationality</label>
            <select id="nationality" name="nationality" class="stu-form-select" required>
              <option value="">Select nationality</option>
              <option value="Ugandan">Ugandan</option>
              <option value="Kenyan">Kenyan</option>
              <option value="Tanzanian">Tanzanian</option>
              <option value="Rwandan">Rwandan</option>
              <option value="Burundian">Burundian</option>
              <option value="Sudanese">Sudanese</option>
              <option value="South Sudanese">South Sudanese</option>
              <option value="Congolese">Congolese</option>
              <option value="Other">Other</option>
            </select>
            <span class="stu-form-error">Nationality is required</span>
          </div>
          <div class="stu-form-group">
            <label for="religion" class="stu-form-label">Religion</label>
            <select id="religion" name="religion" class="stu-form-select">
              <option value="">Select religion</option>
              <option value="Christianity">Christianity</option>
              <option value="Islam">Islam</option>
              <option value="Hinduism">Hinduism</option>
              <option value="Buddhism">Buddhism</option>
              <option value="Judaism">Judaism</option>
              <option value="Other">Other</option>
            </select>
          </div>
        </div>

        <div class="stu-form-group">
          <label for="district" class="stu-form-label required">District</label>
          <input type="text" id="district" name="district" class="stu-form-input"
                 placeholder="Enter district" required>
          <span class="stu-form-error">District is required</span>
        </div>
      </div>
    </div>

    {{-- Step 2: Academic Information --}}
    <div class="stu-form-step-content" data-step="2">
      <div class="stu-form-section">
        <div class="stu-form-section-header">
          <i class="bx bx-book-open"></i>
          <span>Academic Details</span>
        </div>

        <div class="stu-form-row">
          <div class="stu-form-group">
            <label for="class" class="stu-form-label required">Class</label>
            <select id="class" name="class" class="stu-form-select" required>
              <option value="">Select class</option>
              @if(isset($classes))
                @foreach($classes as $class)
                  <option value="{{ $class->id ?? $class['id'] }}">
                    {{ $class->name ?? $class['name'] ?? $class['display'] ?? '' }}
                  </option>
                @endforeach
              @endif
            </select>
            <span class="stu-form-error">Please select a class</span>
          </div>
          <div class="stu-form-group">
            <label for="term_id" class="stu-form-label required">Entry Term</label>
            <select id="term_id" name="term_id" class="stu-form-select" required>
              @if(isset($currentTerm) && $currentTerm)
                <option value="{{ $currentTerm->id }}" selected>
                  {{ $currentTerm->type }} - {{ $currentTerm->academic_year }}
                </option>
              @else
                <option value="" disabled>No current term available</option>
              @endif
            </select>
            <span class="stu-form-error">Please select a term</span>
          </div>
        </div>

        <div class="stu-form-row">
          <div class="stu-form-group">
            <label for="section" class="stu-form-label required">Section</label>
            <div class="stu-form-toggle-group">
              <label class="stu-form-toggle">
                <input type="radio" name="section" value="Day" required>
                <span class="toggle-label">
                                    <i class="bx bx-sun"></i>
                                    Day
                                </span>
              </label>
              <label class="stu-form-toggle">
                <input type="radio" name="section" value="Boarding">
                <span class="toggle-label">
                                    <i class="bx bx-moon"></i>
                                    Boarding
                                </span>
              </label>
            </div>
            <span class="stu-form-error">Please select a section</span>
          </div>
          <div class="stu-form-group">
            <label for="new_continuing" class="stu-form-label required">Student Status</label>
            <select id="new_continuing" name="new_continuing" class="stu-form-select" required>
              <option value="">Select status</option>
              <option value="New">New</option>
              <option value="Continuing">Continuing</option>
              <option value="Returning">Returning</option>
            </select>
            <span class="stu-form-error">Please select student status</span>
          </div>
        </div>

        {{-- Conditional Student Type (Secondary Schools Only) --}}
        @php
          $schoolType = Auth::user()->school->type ?? 'primary';
        @endphp

        <div class="stu-form-group" id="studentTypeGroup"
             style="{{ $schoolType !== 'secondary' ? 'display: none;' : '' }}">
          <label for="student_type" class="stu-form-label {{ $schoolType === 'secondary' ? 'required' : '' }}">
            Student Type
          </label>
          <select id="student_type" name="student_type" class="stu-form-select"
            {{ $schoolType === 'secondary' ? 'required' : '' }}>
            @if($schoolType === 'secondary')
              <option value="">Select type</option>
              <option value="Default">Default</option>
              <option value="USE">USE</option>
              <option value="Non-USE">Non-USE</option>
              <option value="UPOLET">UPOLET</option>
              <option value="Non-UPOLET">Non-UPOLET</option>
            @else
              <option value="Default" selected>Default</option>
            @endif
          </select>
          <span class="stu-form-error">Please select student type</span>
        </div>
      </div>

      <div class="stu-form-section">
        <div class="stu-form-section-header">
          <i class="bx bx-id-card"></i>
          <span>Identification</span>
        </div>

        <div class="stu-form-row">
          <div class="stu-form-group">
            <label for="LIN" class="stu-form-label">Learner ID Number (LIN)</label>
            <input type="text" id="LIN" name="LIN" class="stu-form-input"
                   placeholder="Enter LIN (optional)">
          </div>
          <div class="stu-form-group">
            <label for="NIN" class="stu-form-label">National ID (NIN)</label>
            <input type="text" id="NIN" name="NIN" class="stu-form-input"
                   placeholder="Enter NIN (optional)">
          </div>
        </div>

        <div class="stu-form-group">
          <label for="house" class="stu-form-label">House</label>
          <input type="text" id="house" name="house" class="stu-form-input"
                 placeholder="Enter house name (optional)">
        </div>
      </div>
    </div>

    {{-- Step 3: Guardian Information --}}
    <div class="stu-form-step-content" data-step="3">
      <div class="stu-form-section">
        <div class="stu-form-section-header">
          <i class="bx bx-group"></i>
          <span>Guardian Details</span>
        </div>

        <div class="stu-form-info-box">
          <i class="bx bx-info-circle"></i>
          <p>Guardian contact information is used for sending notifications, fee reminders, and emergency
            communications.</p>
        </div>

        <div class="stu-form-group">
          <label for="parent_guardian" class="stu-form-label required">Guardian Name</label>
          <input type="text" id="parent_guardian" name="parent_guardian" class="stu-form-input"
                 placeholder="Enter guardian's full name" required>
          <span class="stu-form-error">Guardian name is required</span>
        </div>

        <div class="stu-form-group">
          <label for="parent_guardian_contact" class="stu-form-label required">Guardian Phone Number</label>
          <div class="stu-form-input-group">
                        <span class="input-prefix">
                            <i class="bx bx-phone"></i>
                        </span>
            <input type="tel" id="parent_guardian_contact" name="parent_guardian_contact"
                   class="stu-form-input with-prefix"
                   placeholder="e.g., 0771234567" required>
          </div>
          <span class="stu-form-error">Guardian phone number is required</span>
          <span class="stu-form-hint">Enter a valid Ugandan phone number</span>
        </div>
      </div>

      {{-- Summary Preview (shown in edit mode) --}}
      <div class="stu-form-section" id="formSummarySection" style="display: none;">
        <div class="stu-form-section-header">
          <i class="bx bx-check-circle"></i>
          <span>Review Changes</span>
        </div>
        <div id="formSummaryContent" class="stu-form-summary">
          {{-- Populated by JavaScript --}}
        </div>
      </div>
    </div>
  </form>

  {{-- Panel Footer --}}
  <div class="stu-form-footer">
    <div class="stu-form-footer-left">
      <button type="button" id="prevStepBtn" class="stu-form-btn secondary" onclick="prevStep()" style="display: none;">
        <i class="bx bx-chevron-left"></i>
        Back
      </button>
    </div>
    <div class="stu-form-footer-right">
      <button type="button" class="stu-form-btn outline" onclick="closeStudentForm()">
        Cancel
      </button>
      <button type="button" id="nextStepBtn" class="stu-form-btn primary" onclick="nextStep()">
        Continue
        <i class="bx bx-chevron-right"></i>
      </button>
      <button type="button" id="submitFormBtn" class="stu-form-btn primary" onclick="submitStudentForm()"
              style="display: none;">
        <i class="bx bx-check"></i>
        <span id="submitBtnText">Create Student</span>
      </button>
    </div>
  </div>
</div>

<style>
  /* Student form modal, on the SP kit: the panel carries .sp-dialog, so --tk-* tokens
     (light and dark) and the kit's look apply. Class names stay as the script expects. */
  .stu-form-backdrop {
    position: fixed; inset: 0; z-index: 1085;
    background: rgba(15, 23, 42, .45);
    -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px);
    opacity: 0; visibility: hidden;
    transition: opacity 200ms ease-out, visibility 200ms ease-out;
  }
  .stu-form-backdrop.active { opacity: 1; visibility: visible; }

  .stu-form-panel {
    position: fixed; top: 50%; left: 50%; z-index: 1090;
    width: min(640px, calc(100vw - 2rem)); max-width: none; max-height: calc(100vh - 3rem); margin: 0;
    display: flex; flex-direction: column; overflow: hidden;
    background: var(--tk-raised); color: var(--tk-ink);
    border: 1px solid var(--tk-border); border-radius: 14px;
    box-shadow: 0 24px 64px rgba(15, 23, 42, .24);
    opacity: 0; visibility: hidden;
    transform: translate(-50%, -50%) scale(.96);
    transition: opacity 200ms var(--tk-ease), transform 220ms var(--tk-ease), visibility 220ms;
  }
  /* The old glass rule in glass.css lists .stu-form-panel; a modal needs a solid face. */
  html body #studentFormPanel { background: var(--tk-raised); -webkit-backdrop-filter: none; backdrop-filter: none; }
  .stu-form-panel.active { opacity: 1; visibility: visible; transform: translate(-50%, -50%); }
  .stu-form-panel *, .stu-form-panel *::before, .stu-form-panel *::after { box-sizing: border-box; }

  /* Header */
  .stu-form-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.25rem 1.5rem 1rem; }
  .stu-form-header-content { display: flex; align-items: center; gap: .85rem; min-width: 0; }
  .stu-form-header-icon { width: 40px; height: 40px; flex: none; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; background: var(--tk-primary-soft); color: var(--tk-primary); }
  .stu-form-header-text { min-width: 0; }
  .stu-form-header-text h2 { margin: 0; font-size: 1.125rem; font-weight: 700; letter-spacing: -.01em; color: var(--tk-ink); overflow-wrap: anywhere; }
  .stu-form-header-text p { margin: .15rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }
  .stu-form-close { width: 32px; height: 32px; flex: none; display: flex; align-items: center; justify-content: center; border: 0; border-radius: 8px; background: var(--tk-surface-2); color: var(--tk-ink-2); font-size: 1.15rem; cursor: pointer; transition: color 160ms ease, background-color 160ms ease; }
  .stu-form-close:hover { color: var(--tk-ink); background: var(--tk-border); }
  .stu-form-close:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  /* Steps */
  .stu-form-steps { display: flex; align-items: center; gap: .5rem; padding: 0 1.5rem 1rem; border-bottom: 1px solid var(--tk-border); }
  .stu-form-step { display: flex; align-items: center; gap: .45rem; cursor: pointer; }
  .stu-form-step .step-number { width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 700; font-variant-numeric: tabular-nums; background: var(--tk-surface-2); color: var(--tk-ink-3); border: 1px solid var(--tk-border-strong); transition: background-color 160ms ease, color 160ms ease, border-color 160ms ease; }
  .stu-form-step .step-label { font-size: .8125rem; font-weight: 600; color: var(--tk-ink-3); }
  .stu-form-step.active .step-number { background: var(--tk-primary); border-color: var(--tk-primary); color: var(--tk-primary-ink); }
  .stu-form-step.active .step-label { color: var(--tk-ink); }
  .stu-form-step.completed .step-number { background: var(--tk-ok-soft); border-color: transparent; color: var(--tk-ok); font-size: 0; }
  .stu-form-step.completed .step-number::after { content: ''; width: 12px; height: 12px; background: currentColor;
    -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12.5l4.5 4.5L19 7.5'/%3E%3C/svg%3E") center / contain no-repeat;
            mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12.5l4.5 4.5L19 7.5'/%3E%3C/svg%3E") center / contain no-repeat; }
  .stu-form-step.completed .step-label { color: var(--tk-ink-2); }
  .stu-form-step-line { flex: 1; max-width: 48px; height: 1px; background: var(--tk-border-strong); }
  .stu-form-step-line.completed { background: var(--tk-ok); }

  /* Body */
  .stu-form-content { flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 1.25rem 1.5rem 1.5rem; position: relative; }
  .stu-form-step-content { display: none; }
  .stu-form-step-content.active { display: block; animation: stuf-in 200ms var(--tk-ease); }
  @keyframes stuf-in { from { opacity: 0; transform: translateY(6px); } }

  .stu-form-section { margin-bottom: 1.5rem; }
  .stu-form-section:last-child { margin-bottom: 0; }
  .stu-form-section-header { display: flex; align-items: center; gap: .5rem; margin-bottom: .85rem; font-size: .875rem; font-weight: 700; color: var(--tk-ink); }
  .stu-form-section-header i { font-size: 1.05rem; color: var(--tk-ink-3); }

  .stu-form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .85rem; margin-bottom: .85rem; }
  .stu-form-row:last-child { margin-bottom: 0; }
  .stu-form-group { margin-bottom: .85rem; min-width: 0; }
  .stu-form-group:last-child { margin-bottom: 0; }
  .stu-form-row .stu-form-group { margin-bottom: 0; }

  .stu-form-label { display: block; margin-bottom: .35rem; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-2); }
  .stu-form-label.required::after { content: ' *'; color: var(--tk-bad); }

  .stu-form-input, .stu-form-select {
    width: 100%; height: 40px; padding: 0 .75rem; border-radius: 9px;
    border: 1px solid var(--tk-border-strong); background: var(--tk-surface); color: var(--tk-ink);
    font: inherit; font-size: .875rem;
    transition: border-color 160ms ease, box-shadow 160ms ease;
  }
  textarea.stu-form-input { height: auto; min-height: 88px; padding: .6rem .75rem; line-height: 1.5; resize: vertical; }
  .stu-form-select { appearance: none; padding-right: 2rem; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right .75rem center; }
  .stu-form-input::placeholder { color: var(--tk-ink-3); }
  .stu-form-input:focus, .stu-form-select:focus { outline: none; border-color: var(--tk-primary); box-shadow: 0 0 0 3px var(--tk-primary-soft); }
  .stu-form-input.is-invalid, .stu-form-select.is-invalid { border-color: var(--tk-bad); }
  .stu-form-input.is-invalid:focus, .stu-form-select.is-invalid:focus { box-shadow: 0 0 0 3px var(--tk-bad-soft); }
  body[data-theme="dark"] .stu-form-input, body[data-theme="dark"] .stu-form-select { color-scheme: dark; }

  .stu-form-input-group { position: relative; display: flex; align-items: center; }
  .stu-form-input-group .input-prefix { position: absolute; left: .75rem; color: var(--tk-ink-3); font-size: 1.05rem; pointer-events: none; }
  .stu-form-input.with-prefix { padding-left: 2.3rem; }

  /* Segmented choices (Day / Boarding and the like) */
  .stu-form-toggle-group { display: flex; gap: 2px; padding: 3px; border-radius: 10px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); }
  .stu-form-toggle { flex: 1; cursor: pointer; margin: 0; }
  .stu-form-toggle input { position: absolute; opacity: 0; pointer-events: none; }
  .stu-form-toggle .toggle-label { display: flex; align-items: center; justify-content: center; gap: .4rem; height: 32px; border-radius: 7px; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-2); transition: background-color 160ms ease, color 160ms ease; }
  .stu-form-toggle:hover .toggle-label { color: var(--tk-ink); }
  .stu-form-toggle input:checked + .toggle-label { background: var(--tk-raised); color: var(--tk-ink); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
  .stu-form-toggle input:focus-visible + .toggle-label { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  .stu-form-error { display: none; margin-top: .35rem; font-size: .75rem; color: var(--tk-bad); }
  .stu-form-group.has-error .stu-form-error { display: block; }
  .stu-form-hint { display: block; margin-top: .35rem; font-size: .75rem; color: var(--tk-ink-3); }

  .stu-form-info-box { display: flex; gap: .65rem; padding: .75rem .9rem; margin-bottom: 1.1rem; border-radius: 10px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); }
  .stu-form-info-box i { font-size: 1.1rem; color: var(--tk-primary); flex-shrink: 0; }
  .stu-form-info-box p { margin: 0; font-size: .8125rem; line-height: 1.5; color: var(--tk-ink-2); }

  .stu-form-summary { padding: .25rem .9rem; border-radius: 10px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); }
  .stu-form-summary-item { display: flex; justify-content: space-between; gap: 1rem; padding: .5rem 0; border-bottom: 1px solid var(--tk-border); }
  .stu-form-summary-item:last-child { border-bottom: 0; }
  .stu-form-summary-item .label { font-size: .8125rem; color: var(--tk-ink-3); }
  .stu-form-summary-item .value { font-size: .8125rem; font-weight: 600; color: var(--tk-ink); text-align: right; }
  .stu-form-summary-item .value.changed { color: var(--tk-warn); }

  .stu-form-loading { position: absolute; inset: 0; z-index: 10; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .85rem; background: color-mix(in srgb, var(--tk-raised) 92%, transparent); }
  .stu-form-loading-spinner { width: 32px; height: 32px; border-radius: 50%; border: 3px solid var(--tk-border-strong); border-top-color: var(--tk-primary); animation: stuf-spin .7s linear infinite; }
  @keyframes stuf-spin { to { transform: rotate(360deg); } }
  .stu-form-loading p { margin: 0; font-size: .8125rem; color: var(--tk-ink-2); }

  .stu-alert { padding: .7rem .9rem; border-radius: 10px; font-size: .8125rem; background: var(--tk-bad-soft); color: var(--tk-bad); }

  /* Footer: the kit's buttons */
  .stu-form-footer { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1.5rem; border-top: 1px solid var(--tk-border); background: var(--tk-raised); }
  .stu-form-footer-left, .stu-form-footer-right { display: flex; gap: .5rem; }
  .stu-form-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
    height: 40px; padding: 0 1rem; border-radius: 9px; border: 1px solid transparent;
    font: inherit; font-size: .875rem; font-weight: 600; white-space: nowrap; cursor: pointer;
    transition: transform 160ms var(--tk-ease), background-color 160ms ease, border-color 160ms ease, color 160ms ease;
  }
  .stu-form-btn i { font-size: 1.05rem; }
  .stu-form-btn:active { transform: scale(.97); }
  .stu-form-btn:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .stu-form-btn:disabled { opacity: .55; cursor: not-allowed; transform: none; }
  .stu-form-btn.primary { background: var(--tk-primary); color: var(--tk-primary-ink); }
  .stu-form-btn.primary:hover:not(:disabled) { background: var(--tk-primary-strong); }
  .stu-form-btn.outline { background: var(--tk-surface); color: var(--tk-ink); border-color: var(--tk-border-strong); }
  .stu-form-btn.outline:hover { background: var(--tk-surface-2); }
  .stu-form-btn.secondary { background: transparent; color: var(--tk-ink-2); }
  .stu-form-btn.secondary:hover { background: var(--tk-surface-2); color: var(--tk-ink); }

  @media (max-width: 576px) {
    .stu-form-panel { width: 100vw; max-height: 100dvh; height: 100dvh; border: 0; border-radius: 0; }
    .stu-form-row { grid-template-columns: minmax(0, 1fr); }
    .stu-form-row .stu-form-group + .stu-form-group { margin-top: 0; }
    .stu-form-header, .stu-form-content { padding-left: 1rem; padding-right: 1rem; }
    .stu-form-steps { padding: 0 1rem .85rem; }
    .stu-form-step .step-label { display: none; }
    .stu-form-footer { padding: .75rem 1rem; }
  }
  @media (prefers-reduced-motion: reduce) {
    .stu-form-panel, .stu-form-backdrop { transition: none; }
    .stu-form-step-content.active { animation: none; }
  }
</style>

<script>
  (function() {
    'use strict';

    // ========================================================================
    // STATE MANAGEMENT
    // ========================================================================

    let currentStep = 1;
    let isEditMode = false;
    let studentData = null;
    let originalData = {};
    const totalSteps = 3;

    // Base URL for API calls
    const baseUrl = '{{ url("/students") }}';

    // ========================================================================
    // FORM OPEN/CLOSE FUNCTIONS
    // ========================================================================

    window.openStudentForm = function(studentId = null) {
      const backdrop = document.getElementById('studentFormBackdrop');
      const panel = document.getElementById('studentFormPanel');

      // Reset form state
      resetForm();

      if (studentId) {
        // Edit mode
        isEditMode = true;
        loadStudentData(studentId);
        updateFormForEditMode();
      } else {
        // Create mode
        isEditMode = false;
        updateFormForCreateMode();
      }

      // Show panel
      backdrop.classList.add('active');
      panel.classList.add('active');

      // Trap focus and handle escape key
      document.addEventListener('keydown', handleEscapeKey);
      document.body.style.overflow = 'hidden';

      // Focus first input after animation
      setTimeout(() => {
        const firstInput = document.getElementById('first_name');
        if (firstInput) firstInput.focus();
      }, 300);
    };

    window.closeStudentForm = function() {
      const backdrop = document.getElementById('studentFormBackdrop');
      const panel = document.getElementById('studentFormPanel');

      backdrop.classList.remove('active');
      panel.classList.remove('active');

      document.removeEventListener('keydown', handleEscapeKey);
      document.body.style.overflow = '';

      // Reset after animation completes
      setTimeout(() => {
        resetForm();
      }, 300);
    };

    function handleEscapeKey(e) {
      if (e.key === 'Escape') {
        closeStudentForm();
      }
    }

    // ========================================================================
    // FORM MODE CONFIGURATION
    // ========================================================================

    function updateFormForCreateMode() {
      document.getElementById('formTitle').textContent = 'New Student';
      document.getElementById('formSubtitle').textContent = 'Fill in the student\'s information';
      document.getElementById('formHeaderIcon').innerHTML = '<i class="bx bx-user-plus"></i>';
      document.getElementById('submitBtnText').textContent = 'Create Student';
      document.getElementById('formMethod').value = 'POST';
      document.getElementById('studentId').value = '';
      document.getElementById('formSummarySection').style.display = 'none';
    }

    function updateFormForEditMode() {
      document.getElementById('formTitle').textContent = 'Edit Student';
      document.getElementById('formSubtitle').textContent = 'Update the student\'s information';
      document.getElementById('formHeaderIcon').innerHTML = '<i class="bx bx-edit"></i>';
      document.getElementById('submitBtnText').textContent = 'Save Changes';
      document.getElementById('formMethod').value = 'PUT';
      document.getElementById('formSummarySection').style.display = 'block';
    }

    // ========================================================================
    // STUDENT DATA LOADING (EDIT MODE)
    // ========================================================================

    function loadStudentData(studentId) {
      const loadingOverlay = document.getElementById('formLoadingOverlay');
      loadingOverlay.style.display = 'flex';

      fetch(`${baseUrl}/${studentId}/quick-view`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
        .then(response => {
          if (!response.ok) throw new Error('Failed to load student data');
          return response.json();
        })
        .then(data => {
          if (data.success && data.data && data.data.student) {
            studentData = data.data.student;
            populateForm(studentData);
            storeOriginalData();
          } else {
            throw new Error('Invalid response format');
          }
        })
        .catch(error => {
          console.error('Error loading student:', error);
          closeStudentForm();
        })
        .finally(() => {
          loadingOverlay.style.display = 'none';
        });
    }

    // function populateForm(student) {
    //   document.getElementById('studentId').value = student.id || '';
    //
    //   // Personal Information - Use direct fields from API
    //   setFieldValue('first_name', student.first_name || '');
    //   setFieldValue('surname', student.surname || '');
    //   setFieldValue('other_names', student.other_names || '');
    //   setFieldValue('gender', student.gender || '');
    //
    //   // Use the input-formatted date (YYYY-MM-DD), not the display format
    //   setFieldValue('date_of_birth', student.date_of_birth_input || '');
    //
    //   // Demographics
    //   setFieldValue('nationality', student.nationality || '');
    //   setFieldValue('religion', student.religion || '');
    //   setFieldValue('district', student.district || '');
    //
    //   // Academic Information - Use class_id directly from API
    //   setFieldValue('class', student.class_id || '');
    //   setFieldValue('new_continuing', student.new_continuing || '');
    //   setFieldValue('student_type', student.student_type || 'Default');
    //   setFieldValue('LIN', student.LIN || '');
    //   setFieldValue('NIN', student.NIN || '');
    //   setFieldValue('house', student.house || '');
    //
    //   // Section (radio buttons)
    //   const sectionRadios = document.querySelectorAll('input[name="section"]');
    //   sectionRadios.forEach(radio => {
    //     radio.checked = radio.value === student.section;
    //   });
    //
    //   // Guardian Information
    //   setFieldValue('parent_guardian', student.parent_guardian || '');
    //   setFieldValue('parent_guardian_contact', student.parent_guardian_contact || '');
    //
    //   // Update form title with student name
    //   if (student.full_name) {
    //     document.getElementById('formTitle').textContent = `Edit ${student.full_name}`;
    //   }
    //
    //   // Show deactivation info if student is deactivated
    //   if (student.deactivated) {
    //     const summarySection = document.getElementById('formSummarySection');
    //     if (summarySection) {
    //       summarySection.innerHTML = `
    //             <div class="stu-alert stu-alert-warning">
    //                 <i class="bx bx-info-circle"></i>
    //                 <div>
    //                     <strong>This student is currently deactivated</strong>
    //                     ${student.deactivation_reason ? `<p class="mb-0 mt-1">Reason: ${student.deactivation_reason}</p>` : ''}
    //                     ${student.deactivated_at ? `<small class="text-muted">Deactivated on ${student.deactivated_at}</small>` : ''}
    //                 </div>
    //             </div>
    //         `;
    //     }
    //   }
    // }


    function populateForm(student) {
      document.getElementById('studentId').value = student.id || '';

      // Personal Information with null safety
      setFieldValue('first_name', student.first_name || '');
      setFieldValue('surname', student.surname || '');
      setFieldValue('other_names', student.other_names || '');
      setFieldValue('gender', student.gender || '');
      setFieldValue('date_of_birth', student.date_of_birth_input || '');

      // Demographics
      setFieldValue('nationality', student.nationality || '');
      setFieldValue('religion', student.religion || '');
      setFieldValue('district', student.district || '');

      // Academic Information
      setFieldValue('class', student.class_id || '');
      setFieldValue('term_id', student.term_id || '');
      setFieldValue('new_continuing', student.new_continuing || '');
      setFieldValue('student_type', student.student_type || 'Default');
      setFieldValue('LIN', student.LIN || student.lin || '');
      setFieldValue('NIN', student.NIN || student.nin || '');
      setFieldValue('house', student.house || '');

      // Section (radio buttons)
      const sectionRadios = document.querySelectorAll('input[name="section"]');
      sectionRadios.forEach(radio => {
        radio.checked = radio.value.toLowerCase() === String(student.section || '').toLowerCase();
      });

      // Guardian Information
      setFieldValue('parent_guardian', student.parent_guardian || '');
      setFieldValue('parent_guardian_contact', student.parent_guardian_contact || '');

      // Update form title
      if (student.full_name) {
        document.getElementById('formTitle').textContent = `Edit ${student.full_name}`;
      }
    }

    function setFieldValue(fieldId, value) {
      const field = document.getElementById(fieldId);
      if (!field) return;
      // Stored values can differ in case from the option values ("day" vs "Day").
      if (field.tagName === 'SELECT' && value !== '') {
        const match = [...field.options].find(o => o.value.toLowerCase() === String(value).toLowerCase());
        field.value = match ? match.value : value;
        return;
      }
      field.value = value;
    }

    function extractFirstName(fullName) {
      if (!fullName) return '';
      return fullName.split(' ')[0] || '';
    }

    function extractSurname(fullName) {
      if (!fullName) return '';
      const parts = fullName.split(' ');
      return parts.length > 1 ? parts[parts.length - 1] : '';
    }

    function formatDateForInput(dateString) {
      if (!dateString) return '';
      // Handle various date formats
      const date = new Date(dateString);
      if (isNaN(date.getTime())) return '';
      return date.toISOString().split('T')[0];
    }

    function storeOriginalData() {
      const form = document.getElementById('studentForm');
      const formData = new FormData(form);
      originalData = {};
      for (let [key, value] of formData.entries()) {
        originalData[key] = value;
      }
    }

    // ========================================================================
    // STEP NAVIGATION
    // ========================================================================

    window.nextStep = function() {
      if (!validateCurrentStep()) return;

      if (currentStep < totalSteps) {
        markStepCompleted(currentStep);
        currentStep++;
        updateStepUI();
      }
    };

    window.prevStep = function() {
      if (currentStep > 1) {
        currentStep--;
        updateStepUI();
      }
    };

    window.goToStep = function(step) {
      // Only allow going to completed steps or current step
      const stepElement = document.querySelector(`.stu-form-step[data-step="${step}"]`);
      if (stepElement && (stepElement.classList.contains('completed') || step <= currentStep)) {
        currentStep = step;
        updateStepUI();
      }
    };

    function updateStepUI() {
      // Update step indicators
      document.querySelectorAll('.stu-form-step').forEach(step => {
        const stepNum = parseInt(step.dataset.step);
        step.classList.remove('active');
        if (stepNum === currentStep) {
          step.classList.add('active');
        }
      });

      // Update step content
      document.querySelectorAll('.stu-form-step-content').forEach(content => {
        const stepNum = parseInt(content.dataset.step);
        content.classList.remove('active');
        if (stepNum === currentStep) {
          content.classList.add('active');
        }
      });

      // Update navigation buttons
      const prevBtn = document.getElementById('prevStepBtn');
      const nextBtn = document.getElementById('nextStepBtn');
      const submitBtn = document.getElementById('submitFormBtn');

      prevBtn.style.display = currentStep > 1 ? 'inline-flex' : 'none';

      if (currentStep === totalSteps) {
        nextBtn.style.display = 'none';
        submitBtn.style.display = 'inline-flex';

        // Generate summary if in edit mode
        if (isEditMode) {
          generateChangeSummary();
        }
      } else {
        nextBtn.style.display = 'inline-flex';
        submitBtn.style.display = 'none';
      }
    }

    function markStepCompleted(step) {
      const stepElement = document.querySelector(`.stu-form-step[data-step="${step}"]`);
      if (stepElement) {
        stepElement.classList.add('completed');
      }

      // Also mark the line before the next step
      const lines = document.querySelectorAll('.stu-form-step-line');
      if (lines[step - 1]) {
        lines[step - 1].classList.add('completed');
      }
    }

    // ========================================================================
    // FORM VALIDATION
    // ========================================================================

    function validateCurrentStep() {
      const currentContent = document.querySelector(`.stu-form-step-content[data-step="${currentStep}"]`);
      if (!currentContent) return true;

      const requiredFields = currentContent.querySelectorAll('[required]');
      let isValid = true;

      requiredFields.forEach(field => {
        const group = field.closest('.stu-form-group');

        if (field.type === 'radio') {
          // Handle radio button groups
          const radioGroup = currentContent.querySelectorAll(`input[name="${field.name}"]`);
          const isChecked = Array.from(radioGroup).some(r => r.checked);

          if (!isChecked) {
            if (group) group.classList.add('has-error');
            field.classList.add('is-invalid');
            isValid = false;
          } else {
            if (group) group.classList.remove('has-error');
            field.classList.remove('is-invalid');
          }
        } else {
          // Handle other inputs
          if (!field.value.trim()) {
            if (group) group.classList.add('has-error');
            field.classList.add('is-invalid');
            isValid = false;
          } else {
            if (group) group.classList.remove('has-error');
            field.classList.remove('is-invalid');
          }
        }
      });

      if (!isValid) {
        // Focus the first invalid field
        const firstInvalid = currentContent.querySelector('.is-invalid');
        if (firstInvalid) firstInvalid.focus();
      }

      return isValid;
    }

    // Add real-time validation
    document.querySelectorAll('.stu-form-input, .stu-form-select').forEach(field => {
      field.addEventListener('blur', function() {
        validateField(this);
      });

      field.addEventListener('input', function() {
        // Clear error on input
        const group = this.closest('.stu-form-group');
        if (group) group.classList.remove('has-error');
        this.classList.remove('is-invalid');
      });
    });

    function validateField(field) {
      const group = field.closest('.stu-form-group');

      if (field.hasAttribute('required') && !field.value.trim()) {
        if (group) group.classList.add('has-error');
        field.classList.add('is-invalid');
        return false;
      }

      if (group) group.classList.remove('has-error');
      field.classList.remove('is-invalid');
      return true;
    }

    // ========================================================================
    // FORM SUBMISSION
    // ========================================================================

    window.submitStudentForm = function() {
      if (!validateCurrentStep()) return;

      const form = document.getElementById('studentForm');
      const formData = new FormData(form);
      const submitBtn = document.getElementById('submitFormBtn');

      // Disable button and show loading state
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="stu-form-loading-spinner" style="width:20px;height:20px;border-width:2px;"></span> Saving...';

      // Determine the correct URL and method
      const studentId = document.getElementById('studentId').value;
      const url = isEditMode ? `${baseUrl}/${studentId}` : baseUrl;
      const method = isEditMode ? 'PUT' : 'POST';

      // Add the method override for PUT requests
      if (isEditMode) {
        formData.append('_method', 'PUT');
      }

      fetch(url, {
        method: 'POST', // Always POST, Laravel will handle method override
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      })
        .then(response => {
          if (response.redirected) {
            // Handle redirect (successful form submission)
            window.location.href = response.url;
            return;
          }

          if (!response.ok) {
            return response.json().then(data => {
              throw new Error(data.message || 'Submission failed');
            });
          }

          return response.json();
        })
        .then(data => {
          if (data && data.success) {
            closeStudentForm();

            // Refresh the page or update the UI
            if (typeof refreshStudentList === 'function') {
              refreshStudentList();
            } else {
              window.location.reload();
            }
          }
        })
        .catch(error => {
          console.error('Submission error:', error);
        })
        .finally(() => {
          submitBtn.disabled = false;
          submitBtn.innerHTML = `<i class="bx bx-check"></i> <span id="submitBtnText">${isEditMode ? 'Save Changes' : 'Create Student'}</span>`;
        });
    };

    // ========================================================================
    // CHANGE SUMMARY (EDIT MODE)
    // ========================================================================

    function generateChangeSummary() {
      const form = document.getElementById('studentForm');
      const formData = new FormData(form);
      const summaryContent = document.getElementById('formSummaryContent');

      if (!summaryContent || !isEditMode) return;

      let html = '';
      let hasChanges = false;

      const fieldLabels = {
        'first_name': 'First Name',
        'surname': 'Surname',
        'other_names': 'Other Names',
        'gender': 'Gender',
        'date_of_birth': 'Date of Birth',
        'nationality': 'Nationality',
        'religion': 'Religion',
        'district': 'District',
        'class': 'Class',
        'section': 'Section',
        'new_continuing': 'Status',
        'student_type': 'Student Type',
        'LIN': 'LIN',
        'NIN': 'NIN',
        'house': 'House',
        'parent_guardian': 'Guardian Name',
        'parent_guardian_contact': 'Guardian Contact'
      };

      for (let [key, value] of formData.entries()) {
        if (key.startsWith('_') || key === 'student_id') continue;

        const originalValue = originalData[key] || '';
        const label = fieldLabels[key] || key;

        if (value !== originalValue) {
          hasChanges = true;
          html += `
                    <div class="stu-form-summary-item">
                        <span class="label">${label}</span>
                        <span class="value changed">${originalValue || '(empty)'} → ${value || '(empty)'}</span>
                    </div>
                `;
        }
      }

      if (!hasChanges) {
        html = '<p style="text-align:center;color:var(--stuf-text-muted);padding:16px;">No changes detected</p>';
      }

      summaryContent.innerHTML = html;
    }

    // ========================================================================
    // UTILITY FUNCTIONS
    // ========================================================================

    function resetForm() {
      const form = document.getElementById('studentForm');
      form.reset();

      // Reset validation states
      form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
      form.querySelectorAll('.has-error').forEach(el => el.classList.remove('has-error'));

      // Reset steps
      currentStep = 1;
      document.querySelectorAll('.stu-form-step').forEach(step => {
        step.classList.remove('active', 'completed');
      });
      document.querySelector('.stu-form-step[data-step="1"]').classList.add('active');

      document.querySelectorAll('.stu-form-step-line').forEach(line => {
        line.classList.remove('completed');
      });

      // Reset step content
      document.querySelectorAll('.stu-form-step-content').forEach(content => {
        content.classList.remove('active');
      });
      document.querySelector('.stu-form-step-content[data-step="1"]').classList.add('active');

      // Reset buttons
      document.getElementById('prevStepBtn').style.display = 'none';
      document.getElementById('nextStepBtn').style.display = 'inline-flex';
      document.getElementById('submitFormBtn').style.display = 'none';

      // Reset state
      isEditMode = false;
      studentData = null;
      originalData = {};
    }


    // ========================================================================
    // STEP CLICK HANDLERS
    // ========================================================================

    document.querySelectorAll('.stu-form-step').forEach(step => {
      step.addEventListener('click', function() {
        const stepNum = parseInt(this.dataset.step);
        goToStep(stepNum);
      });
    });

  })();
</script>
