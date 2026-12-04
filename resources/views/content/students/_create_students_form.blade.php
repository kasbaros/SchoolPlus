{{--<form action="{{ route('students.store') }}" method="POST" id="create-form" class="needs-validation" novalidate>--}}
{{--  @csrf--}}

{{--  <!-- Form Instructions -->--}}
{{--  <div class="alert alert-info border-0 d-flex align-items-center mb-4">--}}
{{--    <i class="bx bx-info-circle fs-5 me-2"></i>--}}
{{--    <div>--}}
{{--      Fields marked with <span class="text-danger fw-bold">*</span> are required. Please review the information--}}
{{--      carefully.--}}
{{--    </div>--}}
{{--  </div>--}}

{{--  <div class="row g-4">--}}
{{--    <!-- Personal Information Section -->--}}
{{--    <div class="col-md-6">--}}
{{--      <div class="bg-light bg-opacity-50 p-3 rounded-3 mb-3">--}}
{{--        <h6 class="mb-3 text-dark">Personal Information</h6>--}}

{{--        <div class="row g-3">--}}
{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <input type="text" class="form-control @if(method_exists($errors,'has') && $errors->has('first_name')) is-invalid @endif"--}}
{{--                     id="first_name" name="first_name" placeholder="First Name" required>--}}
{{--              <label for="first_name">First Name <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please provide a first name.</div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <input type="text" class="form-control @if(method_exists($errors,'has') && $errors->has('surname')) is-invalid @endif"--}}
{{--                     id="surname" name="surname" placeholder="Surname" required>--}}
{{--              <label for="surname">Surname <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please provide a surname.</div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-12">--}}
{{--            <div class="form-floating">--}}
{{--              <input type="text" class="form-control @if(method_exists($errors,'has') && $errors->has('other_names')) is-invalid @endif"--}}
{{--                     id="other_names" name="other_names" placeholder="Other Names">--}}
{{--              <label for="other_names">Other Names</label>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <select class="form-select @if(method_exists($errors,'has') && $errors->has('gender')) is-invalid @endif" id="gender" name="gender" required>--}}
{{--                <option value="">Choose...</option>--}}
{{--                <option value="Male">Male</option>--}}
{{--                <option value="Female">Female</option>--}}
{{--              </select>--}}
{{--              <label for="gender">Gender <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please select a gender.</div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <input type="date" class="form-control @if(method_exists($errors,'has') && $errors->has('date_of_birth')) is-invalid @endif"--}}
{{--                     id="date_of_birth" name="date_of_birth" required>--}}
{{--              <label for="date_of_birth">Date of Birth <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please provide a date of birth.</div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Demographics Section -->--}}
{{--      <div class="bg-light bg-opacity-50 p-3 rounded-3">--}}
{{--        <h6 class="mb-3 text-dark">Demographics</h6>--}}

{{--        <div class="row g-3">--}}
{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <select class="form-select @if(method_exists($errors,'has') && $errors->has('nationality')) is-invalid @endif"--}}
{{--                      id="nationality" name="nationality" required>--}}
{{--                <option value="">Choose...</option>--}}
{{--                <option value="Ugandan">Ugandan</option>--}}
{{--                <option value="Kenyan">Kenyan</option>--}}
{{--                <option value="Tanzanian">Tanzanian</option>--}}
{{--                <option value="Rwandan">Rwandan</option>--}}
{{--                <option value="Burundian">Burundian</option>--}}
{{--                <option value="Sudanese">Sudanese</option>--}}
{{--                <option value="South Sudanese">South Sudanese</option>--}}
{{--                <option value="Congolese">Congolese</option>--}}
{{--                <option value="Other">Other</option>--}}
{{--              </select>--}}
{{--              <label for="nationality">Nationality <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please select a nationality.</div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <select class="form-select @if(method_exists($errors,'has') && $errors->has('religion')) is-invalid @endif" id="religion" name="religion"--}}
{{--                      required>--}}
{{--                <option value="">Choose...</option>--}}
{{--                <option value="Christianity">Christianity</option>--}}
{{--                <option value="Islam">Islam</option>--}}
{{--                <option value="Hinduism">Hinduism</option>--}}
{{--                <option value="Buddhism">Buddhism</option>--}}
{{--                <option value="Judaism">Judaism</option>--}}
{{--                <option value="Other">Other</option>--}}
{{--              </select>--}}
{{--              <label for="religion">Religion <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please select a religion.</div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-12">--}}
{{--            <div class="form-floating">--}}
{{--              <input type="text" class="form-control @if(method_exists($errors,'has') && $errors->has('district')) is-invalid @endif"--}}
{{--                     id="district" name="district" placeholder="District" required>--}}
{{--              <label for="district">District <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please provide a district.</div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}

{{--    <!-- School Information Section -->--}}
{{--    <div class="col-md-6">--}}
{{--      <!-- Academic Information -->--}}
{{--      <div class="bg-light bg-opacity-50 p-3 rounded-3 mb-3">--}}
{{--        <h6 class="mb-3 text-dark">Academic Information</h6>--}}

{{--        <div class="row g-3">--}}
{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <select class="form-select @if(method_exists($errors,'has') && $errors->has('class')) is-invalid @endif" id="class" name="class" required>--}}
{{--                <option value="">Choose...</option>--}}
{{--                @foreach($classes as $class)--}}
{{--                  <option value="{{ $class->id }}">{{ $class->name }}</option>--}}
{{--                @endforeach--}}
{{--              </select>--}}
{{--              <label for="class">Class <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please select a class.</div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <select class="form-select @if(method_exists($errors,'has') && $errors->has('term_id')) is-invalid @endif" id="term_id" name="term_id" required>--}}
{{--                @if($currentTerm)--}}
{{--                  <option value="{{ $currentTerm->id }}">{{ $currentTerm->type }}--}}
{{--                    - {{ $currentTerm->academic_year }}</option>--}}
{{--                @else--}}
{{--                  <option value="" disabled>No current term available</option>--}}
{{--                @endif--}}
{{--              </select>--}}
{{--              <label for="term_id">Current Term <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please select a term.</div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          @if(Auth::user() && Auth::user()->school && Auth::user()->school->type === 'secondary')--}}
{{--            <div class="col-md-6">--}}
{{--              <div class="form-floating">--}}
{{--                <select class="form-select @if(method_exists($errors,'has') && $errors->has('student_type')) is-invalid @endif"--}}
{{--                        id="student_type" name="student_type" required>--}}
{{--                  <option value="">Choose...</option>--}}
{{--                  <option value="Default">Default</option>--}}
{{--                  <option value="USE">USE</option>--}}
{{--                  <option value="Non-USE">Non-USE</option>--}}
{{--                  <option value="UPOLET">UPOLET</option>--}}
{{--                  <option value="Non-UPOLET">Non-UPOLET</option>--}}
{{--                </select>--}}
{{--                <label for="student_type">Student Type <span class="text-danger">*</span></label>--}}
{{--                <div class="invalid-feedback">Please select the student type.</div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          @else--}}
{{--            <div class="col-md-6">--}}
{{--              <div class="form-floating">--}}
{{--                <select class="form-select @if(method_exists($errors,'has') && $errors->has('student_type')) is-invalid @endif"--}}
{{--                        id="student_type" name="student_type" required>--}}
{{--                  <option value="Default">Default</option>--}}
{{--                </select>--}}
{{--                <label for="student_type">Student Type</label>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          @endif--}}

{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <select class="form-select @if(method_exists($errors,'has') && $errors->has('section')) is-invalid @endif" id="section" name="section" required>--}}
{{--                <option value="">Choose...</option>--}}
{{--                <option value="Day">Day</option>--}}
{{--                <option value="Boarding">Boarding</option>--}}
{{--              </select>--}}
{{--              <label for="section">Section <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please select a section.</div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-12">--}}
{{--            <div class="form-floating">--}}
{{--              <select class="form-select @if(method_exists($errors,'has') && $errors->has('new_continuing')) is-invalid @endif" id="new_continuing"--}}
{{--                      name="new_continuing" required>--}}
{{--                <option value="">Choose...</option>--}}
{{--                <option value="New">New</option>--}}
{{--                <option value="Continuing">Continuing</option>--}}
{{--                <option value="Returning">Returning</option>--}}
{{--              </select>--}}
{{--              <label for="new_continuing">Student Status <span class="text-danger">*</span></label>--}}
{{--              <div class="invalid-feedback">Please select student status.</div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Additional Information -->--}}
{{--      <div class="bg-light bg-opacity-50 p-3 rounded-3">--}}
{{--        <h6 class="mb-3 text-dark">Additional Information</h6>--}}

{{--        <div class="row g-3">--}}
{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <input type="text" class="form-control @if(method_exists($errors,'has') && $errors->has('house')) is-invalid @endif"--}}
{{--                     id="house" name="house" placeholder="House">--}}
{{--              <label for="house">House</label>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-md-6">--}}
{{--            <div class="form-floating">--}}
{{--              <input type="text" class="form-control @if(method_exists($errors,'has') && $errors->has('NIN')) is-invalid @endif"--}}
{{--                     id="NIN" name="NIN" placeholder="National ID Number">--}}
{{--              <label for="NIN">National ID Number (NIN)</label>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="col-12">--}}
{{--            <div class="form-floating">--}}
{{--              <input type="text" class="form-control @if(method_exists($errors,'has') && $errors->has('LIN')) is-invalid @endif"--}}
{{--                     id="LIN" name="LIN" placeholder="Learner ID Number">--}}
{{--              <label for="LIN">Learner ID Number (LIN)</label>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </div>--}}

{{--  <!-- Guardian Information Section -->--}}
{{--  <div class="col-12 mt-3">--}}
{{--    <div class="bg-light bg-opacity-50 p-3 rounded-3">--}}
{{--      <h6 class="mb-3 text-dark">Guardian Information</h6>--}}

{{--      <div class="row g-3">--}}
{{--        <div class="col-md-6">--}}
{{--          <div class="form-floating">--}}
{{--            <input type="text" class="form-control @if(method_exists($errors,'has') && $errors->has('parent_guardian')) is-invalid @endif"--}}
{{--                   id="parent_guardian" name="parent_guardian" placeholder="Parent/Guardian Name" required>--}}
{{--            <label for="parent_guardian">Parent/Guardian Name <span class="text-danger">*</span></label>--}}
{{--            <div class="invalid-feedback">Please provide guardian name.</div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <div class="col-md-6">--}}
{{--          <div class="form-floating">--}}
{{--            <input type="tel" class="form-control @if(method_exists($errors,'has') && $errors->has('parent_guardian_contact')) is-invalid @endif"--}}
{{--                   id="parent_guardian_contact" name="parent_guardian_contact" placeholder="Parent/Guardian Contact"--}}
{{--                   required>--}}
{{--            <label for="parent_guardian_contact">Parent/Guardian Contact <span class="text-danger">*</span></label>--}}
{{--            <div class="invalid-feedback">Please provide guardian contact.</div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </div>--}}

{{--  <div class="text-end mt-4">--}}
{{--    <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancel</button>--}}
{{--    <button type="submit" class="btn btn-primary">--}}
{{--      <i class="bi bi-person-plus-fill me-2"></i>Register Student--}}
{{--    </button>--}}
{{--  </div>--}}
{{--</form>--}}

{{--<script>--}}
{{--  (function() {--}}
{{--    'use strict';--}}
{{--    var forms = document.querySelectorAll('.needs-validation');--}}
{{--    Array.prototype.slice.call(forms)--}}
{{--      .forEach(function(form) {--}}
{{--        form.addEventListener('submit', function(event) {--}}
{{--          if (!form.checkValidity()) {--}}
{{--            event.preventDefault();--}}
{{--            event.stopPropagation();--}}
{{--          }--}}
{{--          form.classList.add('was-validated');--}}
{{--        }, false);--}}
{{--      });--}}
{{--  })();--}}
{{--</script>--}}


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
<div id="studentFormPanel" class="stu-form-panel">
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
  /* ============================================================================
     STUDENT FORM SLIDE-OVER PANEL STYLES
     ============================================================================ */

  /* Design System Variables */
  :root {
    --stuf-primary: #3b5bdb;
    --stuf-primary-soft: rgba(59, 91, 219, 0.1);
    --stuf-primary-hover: #364fc7;
    --stuf-success: #12b886;
    --stuf-success-soft: rgba(18, 184, 134, 0.1);
    --stuf-danger: #fa5252;
    --stuf-danger-soft: rgba(250, 82, 82, 0.1);
    --stuf-warning: #fab005;
    --stuf-warning-soft: rgba(250, 176, 5, 0.1);
    --stuf-info: #228be6;
    --stuf-info-soft: rgba(34, 139, 230, 0.1);

    --stuf-text-primary: #1a1a2e;
    --stuf-text-secondary: #6c757d;
    --stuf-text-muted: #868e96;

    --stuf-surface: #ffffff;
    --stuf-surface-secondary: #f8f9fa;
    --stuf-surface-tertiary: #f1f3f5;

    --stuf-border: #e9ecef;
    --stuf-border-light: #f1f3f5;

    --stuf-radius-sm: 8px;
    --stuf-radius-md: 12px;
    --stuf-radius-lg: 16px;

    --stuf-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.08);
    --stuf-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.1);
    --stuf-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);
    --stuf-shadow-xl: 0 12px 48px rgba(0, 0, 0, 0.15);

    --stuf-transition: 0.2s ease;
    --stuf-transition-slow: 0.3s ease;

    --stuf-panel-width: 520px;
  }

  /* Backdrop */
  .stu-form-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
    z-index: 1040;
    opacity: 0;
    visibility: hidden;
    transition: opacity var(--stuf-transition-slow), visibility var(--stuf-transition-slow);
  }

  .stu-form-backdrop.active {
    opacity: 1;
    visibility: visible;
  }

  /* Panel Container */
  .stu-form-panel {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    width: var(--stuf-panel-width);
    max-width: 100vw;
    background: var(--stuf-surface);
    box-shadow: var(--stuf-shadow-xl);
    z-index: 1050;
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform var(--stuf-transition-slow) cubic-bezier(0.4, 0, 0.2, 1);
  }

  .stu-form-panel.active {
    transform: translateX(0);
  }

  /* Panel Header */
  .stu-form-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    border-bottom: 1px solid var(--stuf-border);
    background: linear-gradient(135deg, var(--stuf-primary) 0%, #4c6ef5 100%);
    color: white;
  }

  .stu-form-header-content {
    display: flex;
    align-items: center;
    gap: 16px;
  }

  .stu-form-header-icon {
    width: 48px;
    height: 48px;
    border-radius: var(--stuf-radius-md);
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
  }

  .stu-form-header-text h2 {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 4px 0;
  }

  .stu-form-header-text p {
    font-size: 13px;
    margin: 0;
    opacity: 0.85;
  }

  .stu-form-close {
    width: 36px;
    height: 36px;
    border-radius: var(--stuf-radius-sm);
    border: none;
    background: rgba(255, 255, 255, 0.15);
    color: white;
    font-size: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background var(--stuf-transition);
  }

  .stu-form-close:hover {
    background: rgba(255, 255, 255, 0.25);
  }

  /* Step Indicators */
  .stu-form-steps {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px 24px;
    gap: 8px;
    background: var(--stuf-surface-secondary);
    border-bottom: 1px solid var(--stuf-border);
  }

  .stu-form-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all var(--stuf-transition);
  }

  .stu-form-step .step-number {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--stuf-border);
    color: var(--stuf-text-muted);
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all var(--stuf-transition);
  }

  .stu-form-step .step-label {
    font-size: 12px;
    font-weight: 500;
    color: var(--stuf-text-muted);
    transition: color var(--stuf-transition);
  }

  .stu-form-step.active .step-number {
    background: var(--stuf-primary);
    color: white;
  }

  .stu-form-step.active .step-label {
    color: var(--stuf-primary);
  }

  .stu-form-step.completed .step-number {
    background: var(--stuf-success);
    color: white;
  }

  .stu-form-step.completed .step-number::after {
    content: '✓';
    font-size: 14px;
  }

  .stu-form-step.completed .step-number span {
    display: none;
  }

  .stu-form-step-line {
    width: 40px;
    height: 2px;
    background: var(--stuf-border);
    transition: background var(--stuf-transition);
  }

  .stu-form-step-line.completed {
    background: var(--stuf-success);
  }

  /* Form Content Area */
  .stu-form-content {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    position: relative;
  }

  .stu-form-step-content {
    display: none;
    animation: fadeIn 0.3s ease;
  }

  .stu-form-step-content.active {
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

  /* Form Sections */
  .stu-form-section {
    margin-bottom: 24px;
  }

  .stu-form-section:last-child {
    margin-bottom: 0;
  }

  .stu-form-section-header {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    font-weight: 600;
    color: var(--stuf-text-primary);
    margin-bottom: 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--stuf-border-light);
  }

  .stu-form-section-header i {
    font-size: 18px;
    color: var(--stuf-primary);
  }

  /* Form Groups */
  .stu-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
  }

  .stu-form-row:last-child {
    margin-bottom: 0;
  }

  .stu-form-group {
    margin-bottom: 16px;
  }

  .stu-form-group:last-child {
    margin-bottom: 0;
  }

  .stu-form-label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    color: var(--stuf-text-secondary);
    margin-bottom: 6px;
  }

  .stu-form-label.required::after {
    content: ' *';
    color: var(--stuf-danger);
  }

  /* Form Inputs */
  .stu-form-input,
  .stu-form-select {
    width: 100%;
    height: 44px;
    padding: 0 14px;
    border: 1px solid var(--stuf-border);
    border-radius: var(--stuf-radius-sm);
    font-size: 14px;
    color: var(--stuf-text-primary);
    background: var(--stuf-surface);
    transition: all var(--stuf-transition);
  }

  .stu-form-input:focus,
  .stu-form-select:focus {
    outline: none;
    border-color: var(--stuf-primary);
    box-shadow: 0 0 0 3px var(--stuf-primary-soft);
  }

  .stu-form-input::placeholder {
    color: var(--stuf-text-muted);
  }

  .stu-form-input.is-invalid,
  .stu-form-select.is-invalid {
    border-color: var(--stuf-danger);
  }

  .stu-form-input.is-invalid:focus,
  .stu-form-select.is-invalid:focus {
    box-shadow: 0 0 0 3px var(--stuf-danger-soft);
  }

  /* Input Group */
  .stu-form-input-group {
    position: relative;
    display: flex;
    align-items: center;
  }

  .stu-form-input-group .input-prefix {
    position: absolute;
    left: 14px;
    color: var(--stuf-text-muted);
    font-size: 16px;
    pointer-events: none;
  }

  .stu-form-input.with-prefix {
    padding-left: 42px;
  }

  /* Toggle Group (Radio Buttons) */
  .stu-form-toggle-group {
    display: flex;
    gap: 12px;
  }

  .stu-form-toggle {
    flex: 1;
    cursor: pointer;
  }

  .stu-form-toggle input {
    display: none;
  }

  .stu-form-toggle .toggle-label {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 44px;
    border: 1px solid var(--stuf-border);
    border-radius: var(--stuf-radius-sm);
    font-size: 14px;
    font-weight: 500;
    color: var(--stuf-text-secondary);
    background: var(--stuf-surface);
    transition: all var(--stuf-transition);
  }

  .stu-form-toggle input:checked + .toggle-label {
    border-color: var(--stuf-primary);
    background: var(--stuf-primary-soft);
    color: var(--stuf-primary);
  }

  .stu-form-toggle:hover .toggle-label {
    border-color: var(--stuf-primary);
  }

  /* Error and Hint Messages */
  .stu-form-error {
    display: none;
    font-size: 12px;
    color: var(--stuf-danger);
    margin-top: 6px;
  }

  .stu-form-group.has-error .stu-form-error {
    display: block;
  }

  .stu-form-hint {
    display: block;
    font-size: 12px;
    color: var(--stuf-text-muted);
    margin-top: 6px;
  }

  /* Info Box */
  .stu-form-info-box {
    display: flex;
    gap: 12px;
    padding: 14px 16px;
    background: var(--stuf-info-soft);
    border-radius: var(--stuf-radius-sm);
    margin-bottom: 20px;
  }

  .stu-form-info-box i {
    font-size: 20px;
    color: var(--stuf-info);
    flex-shrink: 0;
  }

  .stu-form-info-box p {
    font-size: 13px;
    color: var(--stuf-text-secondary);
    margin: 0;
    line-height: 1.5;
  }

  /* Summary Section */
  .stu-form-summary {
    background: var(--stuf-surface-secondary);
    border-radius: var(--stuf-radius-sm);
    padding: 16px;
  }

  .stu-form-summary-item {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid var(--stuf-border-light);
  }

  .stu-form-summary-item:last-child {
    border-bottom: none;
  }

  .stu-form-summary-item .label {
    font-size: 13px;
    color: var(--stuf-text-muted);
  }

  .stu-form-summary-item .value {
    font-size: 13px;
    font-weight: 500;
    color: var(--stuf-text-primary);
  }

  .stu-form-summary-item .value.changed {
    color: var(--stuf-warning);
  }

  /* Loading Overlay */
  .stu-form-loading {
    position: absolute;
    inset: 0;
    background: rgba(255, 255, 255, 0.95);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 16px;
    z-index: 10;
  }

  .stu-form-loading-spinner {
    width: 40px;
    height: 40px;
    border: 3px solid var(--stuf-border);
    border-top-color: var(--stuf-primary);
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
  }

  @keyframes spin {
    to {
      transform: rotate(360deg);
    }
  }

  .stu-form-loading p {
    font-size: 14px;
    color: var(--stuf-text-secondary);
    margin: 0;
  }

  /* Panel Footer */
  .stu-form-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 24px;
    background: var(--stuf-surface);
    border-top: 1px solid var(--stuf-border);
  }

  .stu-form-footer-left,
  .stu-form-footer-right {
    display: flex;
    gap: 12px;
  }

  /* Form Buttons */
  .stu-form-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 42px;
    padding: 0 20px;
    border-radius: var(--stuf-radius-sm);
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all var(--stuf-transition);
    border: none;
  }

  .stu-form-btn.primary {
    background: var(--stuf-primary);
    color: white;
  }

  .stu-form-btn.primary:hover {
    background: var(--stuf-primary-hover);
  }

  .stu-form-btn.primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }

  .stu-form-btn.secondary {
    background: var(--stuf-surface-tertiary);
    color: var(--stuf-text-secondary);
  }

  .stu-form-btn.secondary:hover {
    background: var(--stuf-border);
  }

  .stu-form-btn.outline {
    background: transparent;
    color: var(--stuf-text-secondary);
    border: 1px solid var(--stuf-border);
  }

  .stu-form-btn.outline:hover {
    background: var(--stuf-surface-secondary);
    border-color: var(--stuf-text-muted);
  }

  /* Responsive Design */
  @media (max-width: 576px) {
    .stu-form-panel {
      width: 100vw;
    }

    .stu-form-row {
      grid-template-columns: 1fr;
    }

    .stu-form-header {
      padding: 16px 20px;
    }

    .stu-form-header-icon {
      width: 40px;
      height: 40px;
      font-size: 20px;
    }

    .stu-form-header-text h2 {
      font-size: 16px;
    }

    .stu-form-steps {
      padding: 16px 20px;
    }

    .stu-form-step .step-label {
      display: none;
    }

    .stu-form-step-line {
      width: 24px;
    }

    .stu-form-content {
      padding: 20px;
    }

    .stu-form-footer {
      padding: 12px 20px;
      flex-direction: column-reverse;
      gap: 12px;
    }

    .stu-form-footer-left,
    .stu-form-footer-right {
      width: 100%;
    }

    .stu-form-footer-right {
      flex-direction: column;
    }

    .stu-form-btn {
      width: 100%;
    }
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

    function populateForm(student) {
      document.getElementById('studentId').value = student.id || '';

      // Personal Information
      setFieldValue('first_name', student.first_name || extractFirstName(student.full_name));
      setFieldValue('surname', student.surname || extractSurname(student.full_name));
      setFieldValue('other_names', student.other_names || '');
      setFieldValue('gender', student.gender || '');
      setFieldValue('date_of_birth', formatDateForInput(student.date_of_birth));

      // Demographics
      setFieldValue('nationality', student.nationality || '');
      setFieldValue('religion', student.religion || '');
      setFieldValue('district', student.district || '');

      // Academic Information
      setFieldValue('class', student.class_id || '');
      setFieldValue('new_continuing', student.new_continuing || '');
      setFieldValue('student_type', student.student_type || 'Default');
      setFieldValue('LIN', student.LIN || '');
      setFieldValue('NIN', student.NIN || '');
      setFieldValue('house', student.house || '');

      // Section (radio buttons)
      const sectionRadios = document.querySelectorAll('input[name="section"]');
      sectionRadios.forEach(radio => {
        radio.checked = radio.value === student.section;
      });

      // Guardian Information
      setFieldValue('parent_guardian', student.parent_guardian || '');
      setFieldValue('parent_guardian_contact', student.parent_guardian_contact || '');

      // Update form title with student name
      if (student.full_name) {
        document.getElementById('formTitle').textContent = `Edit ${student.full_name}`;
      }
    }

    function setFieldValue(fieldId, value) {
      const field = document.getElementById(fieldId);
      if (field) {
        field.value = value;
      }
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
