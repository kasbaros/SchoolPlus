@extends('layouts/contentNavbarLayout')
@section('title', 'Edit Student')
@section('content')
  <div class="container-fluid px-4 py-4 sp-page">
    <x-sp.page-header eyebrow="Students" :title="'Edit ' . $student->getFullNameAttribute()"
                      lede="Update this student's details. Fields marked required must be filled in.">
      <x-slot:actions>
        <a href="{{ route('students.index') }}" class="sp-button sp-quiet">
          <i class="bx bx-arrow-back" aria-hidden="true"></i> Back to Students
        </a>
      </x-slot:actions>
    </x-sp.page-header>


    {{-- Modern Form Card with Soft Shadow and Clean Layout --}}

    <div class="card shadow-sm">
      <!-- Card Header -->
      <div class="card-header bg-primary bg-opacity-10 py-3">
        <div class="d-flex align-items-center">
          <i class="bx bx-info-circle fs-4 me-2 text-primary"></i>
          <h5 class="card-title mb-0 text-primary">Student Information</h5>
        </div>
      </div>

      <!-- Card Body -->
      <div class="card-body p-4">
        <form action="{{ route('students.update', $student->id) }}" method="POST" id="edit-form">
          @csrf
          @method('PUT')

          <!-- Form Instructions -->
          <div class="spn-note mb-4">
            <i class="bx bx-info-circle"></i>
            <div>
              Fields marked with <span class="text-danger fw-bold">*</span> are required. Please review the information
              carefully.
            </div>
          </div>

          <!-- Form Sections -->
          <div class="row g-4">
            <!-- Personal Information Section -->
            <div class="col-md-6">
              <div class="bg-light bg-opacity-50 p-3 rounded-3 mb-3">
                <h6 class="mb-3 text-dark">Personal Information</h6>

                <div class="row g-3">
                  <div class="col-md-6">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('first_name') is-invalid @enderror"
                             id="first_name" name="first_name" value="{{ old('first_name', $student->first_name) }}"
                             required>
                      <label for="first_name">First Name <span class="text-danger">*</span></label>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('surname') is-invalid @enderror"
                             id="surname" name="surname" value="{{ old('surname', $student->surname) }}" required>
                      <label for="surname">Surname <span class="text-danger">*</span></label>
                    </div>
                  </div>

                  <div class="col-12">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('other_names') is-invalid @enderror"
                             id="other_names" name="other_names"
                             value="{{ old('other_names', $student->other_names) }}">
                      <label for="other_names">Other Names</label>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-floating">
                      <select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender">
                        <option value="Male" {{ old('gender', $student->gender) == 'Male' ? 'selected' : '' }}>Male
                        </option>
                        <option value="Female" {{ old('gender', $student->gender) == 'Female' ? 'selected' : '' }}>
                          Female
                        </option>
                      </select>
                      <label for="gender">Gender <span class="text-danger">*</span></label>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-floating">
                      <input type="date" class="form-control @error('date_of_birth') is-invalid @enderror"
                             id="date_of_birth" name="date_of_birth"
                             value="{{ old('date_of_birth', $student->date_of_birth ? $student->date_of_birth->format('Y-m-d') : '') }}"
                             required>
                      <label for="date_of_birth">Date of Birth <span class="text-danger">*</span></label>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Demographics Section -->
              <div class="bg-light bg-opacity-50 p-3 rounded-3">
                <h6 class="mb-3 text-dark">Demographics</h6>

                <div class="row g-3">
                  <div class="col-md-6">
                    <div class="form-floating">
                      <select class="form-select @error('nationality') is-invalid @enderror"
                              id="nationality" name="nationality" required>
                        <option value="{{ $student->nationality }}" selected>{{ $student->nationality }}</option>
                        @foreach(['Ugandan', 'Kenyan', 'Tanzanian', 'Rwandan', 'Burundian', 'Sudanese', 'South Sudanese', 'Congolese', 'Other'] as $nationality)
                          @if($nationality !== $student->nationality)
                            <option value="{{ $nationality }}">{{ $nationality }}</option>
                          @endif
                        @endforeach
                      </select>
                      <label for="nationality">Nationality <span class="text-danger">*</span></label>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-floating">
                      <select class="form-select @error('religion') is-invalid @enderror" id="religion" name="religion">
                        @foreach(['Christianity', 'Islam', 'Hinduism', 'Buddhism', 'Judaism', 'Other'] as $religion)
                          <option
                            value="{{ $religion }}" {{ old('religion', $student->religion) == $religion ? 'selected' : '' }}>
                            {{ $religion }}
                          </option>
                        @endforeach
                      </select>
                      <label for="religion">Religion</label>
                    </div>
                  </div>

                  <div class="col-12">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('district') is-invalid @enderror"
                             id="district" name="district" value="{{ old('district', $student->district) }}">
                      <label for="district">District</label>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- School Information Section -->
            <div class="col-md-6">
              <!-- Academic Information -->
              <div class="bg-light bg-opacity-50 p-3 rounded-3 mb-3">
                <h6 class="mb-3 text-dark">Academic Information</h6>

                <div class="row g-3">
                  @if(Auth::user() && Auth::user()->school && Auth::user()->school->type === 'secondary')
                    <div class="col-md-6">
                      <div class="form-floating">
                        <select class="form-select @error('student_type') is-invalid @enderror"
                                id="student_type" name="student_type">
                          <option value="{{ $student->student_type }}" selected>{{ $student->student_type }}</option>
                          @foreach(['Default', 'USE', 'Non-USE', 'UPOLET', 'Non-UPOLET'] as $type)
                            @if($type !== $student->student_type)
                              <option value="{{ $type }}">{{ $type }}</option>
                            @endif
                          @endforeach
                        </select>
                        <label for="student_type">Student Type</label>
                      </div>
                    </div>
                  @else
                    <div class="col-md-6">
                      <div class="form-floating">
                        <select class="form-select @error('student_type') is-invalid @enderror"
                                id="student_type" name="student_type">
                          <option value="{{ $student->student_type }}" selected>{{ $student->student_type }}</option>
                          @foreach(['Default'] as $type)
                            @if($type !== $student->student_type)
                              <option value="{{ $type }}">{{ $type }}</option>
                            @endif
                          @endforeach
                        </select>
                        <label for="student_type">Student Type</label>
                      </div>
                    </div>
                  @endif

                  <div class="col-md-6">
                    <div class="form-floating">
                      <select class="form-select @error('section') is-invalid @enderror" id="section" name="section">
                        <option value="{{ $student->section }}" selected>{{ $student->section }}</option>
                        @foreach(['Day', 'Boarding'] as $section)
                          @if($section !== $student->section)
                            <option value="{{ $section }}">{{ $section }}</option>
                          @endif
                        @endforeach
                      </select>
                      <label for="section">Section</label>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('house') is-invalid @enderror"
                             id="house" name="house" value="{{ old('house', $student->house) }}">
                      <label for="house">House</label>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-floating">
                      <select class="form-select @error('class_id') is-invalid @enderror"
                              id="class_id" name="class_id" required>
                        <option value="">Select Class</option>
                        @foreach($classes as $class)
                          <option
                            value="{{ $class['id'] }}" {{ old('class_id', $student->class_id) == $class['id'] ? 'selected' : '' }}>
                            {{ $class['display'] }}
                          </option>
                        @endforeach
                      </select>
                      <label for="class_id">Class <span class="text-danger">*</span></label>
                    </div>
                  </div>

                  <div class="col-12">
                    <div class="form-floating">
                      <select class="form-select @error('new_continuing') is-invalid @enderror"
                              id="new_continuing" name="new_continuing">
                        <option value="{{ $student->new_continuing }}" selected>{{ $student->new_continuing }}</option>
                        @foreach(['New', 'Continuing', 'Returning'] as $NewContinuing)
                          @if($NewContinuing !== $student->new_continuing)
                            <option value="{{ $NewContinuing }}">{{ $NewContinuing }}</option>
                          @endif
                        @endforeach
                      </select>
                      <label for="new_continuing">New/Continuing</label>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Additional Information -->
              <div class="bg-light bg-opacity-50 p-3 rounded-3">
                <h6 class="mb-3 text-dark">Additional Information</h6>

                <div class="row g-3">
                  <div class="col-md-6">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('NIN') is-invalid @enderror"
                             id="NIN" name="NIN" value="{{ old('NIN', $student->NIN) }}">
                      <label for="NIN">NIN</label>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('LIN') is-invalid @enderror"
                             id="LIN" name="LIN" value="{{ old('LIN', $student->LIN) }}">
                      <label for="LIN">LIN</label>
                    </div>
                  </div>

                  <div class="col-12">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('parent_guardian') is-invalid @enderror"
                             id="parent_guardian" name="parent_guardian"
                             value="{{ old('parent_guardian', $student->parent_guardian) }}">
                      <label for="parent_guardian">Parent/Guardian</label>
                    </div>
                  </div>

                  <div class="col-12">
                    <div class="form-floating">
                      <input type="text" class="form-control @error('parent_guardian_contact') is-invalid @enderror"
                             id="parent_guardian_contact" name="parent_guardian_contact"
                             value="{{ old('parent_guardian_contact', $student->parent_guardian_contact) }}">
                      <label for="parent_guardian_contact">Parent/Guardian Contact</label>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="button" class="sp-button sp-quiet" onclick="window.history.back()">
              <i class="bx bx-arrow-back me-1"></i>Cancel
            </button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-save me-1"></i>Update Student
            </button>
          </div>
        </form>
      </div>
    </div>

  </div>
@endsection
@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const form = document.getElementById('edit-form');
      form.addEventListener('submit', function(e) {
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(field => {
          if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
          } else {
            field.classList.remove('is-invalid');
          }
        });

        if (!isValid) {
          e.preventDefault();
        }
      });
    });
  </script>
@endsection
