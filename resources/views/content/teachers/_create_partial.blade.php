{{--<turbo-frame id="teacher_form">--}}
{{--  <div class="modal-header">--}}
{{--    <h5 class="modal-title fw-bold">--}}
{{--      <i class="bx bx-user-plus me-2"></i>New Teacher Profile--}}
{{--    </h5>--}}
{{--    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>--}}
{{--  </div>--}}
{{--  <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">--}}
{{--    <form method="POST" action="{{ route('teachers.store') }}" enctype="multipart/form-data" data-turbo-frame="_top">--}}
{{--      @csrf--}}

{{--      <!-- Personal Information Section -->--}}
{{--      <div class="card shadow-sm mb-4 border-0">--}}
{{--        <div class="card-header bg-primary-subtle">--}}
{{--          <h6 class="card-title mb-0 fw-bold">--}}
{{--            <i class="bx bx-user me-2"></i>Personal Information--}}
{{--          </h6>--}}
{{--        </div>--}}
{{--        <div class="card-body p-4">--}}
{{--          <div class="row g-3">--}}
{{--            <!-- First Name -->--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="first_name" class="form-label fw-medium">--}}
{{--                First Name <span class="text-danger">*</span>--}}
{{--              </label>--}}
{{--              <input type="text"--}}
{{--                     class="form-control @error('first_name') is-invalid @enderror"--}}
{{--                     id="first_name"--}}
{{--                     name="first_name"--}}
{{--                     placeholder="Enter first name"--}}
{{--                     value="{{ old('first_name') }}"--}}
{{--                     required>--}}
{{--              @error('first_name')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}

{{--            <!-- Last Name -->--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="last_name" class="form-label fw-medium">--}}
{{--                Last Name <span class="text-danger">*</span>--}}
{{--              </label>--}}
{{--              <input type="text"--}}
{{--                     class="form-control @error('last_name') is-invalid @enderror"--}}
{{--                     id="last_name"--}}
{{--                     name="last_name"--}}
{{--                     placeholder="Enter last name"--}}
{{--                     value="{{ old('last_name') }}"--}}
{{--                     required>--}}
{{--              @error('last_name')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}

{{--            <!-- Email -->--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="email" class="form-label fw-medium">--}}
{{--                Email Address <span class="text-danger">*</span>--}}
{{--              </label>--}}
{{--              <input type="email"--}}
{{--                     class="form-control @error('email') is-invalid @enderror"--}}
{{--                     id="email"--}}
{{--                     name="email"--}}
{{--                     placeholder="teacher@school.com"--}}
{{--                     value="{{ old('email') }}"--}}
{{--                     required>--}}
{{--              @error('email')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}

{{--            <!-- Phone Number -->--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="phone_number" class="form-label fw-medium">Phone Number</label>--}}
{{--              <input type="tel"--}}
{{--                     class="form-control @error('phone_number') is-invalid @enderror"--}}
{{--                     id="phone_number"--}}
{{--                     name="phone_number"--}}
{{--                     placeholder="+256 XXX XXX XXX"--}}
{{--                     value="{{ old('phone_number') }}">--}}
{{--              @error('phone_number')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}

{{--            <!-- Gender -->--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="gender" class="form-label fw-medium">--}}
{{--                Gender <span class="text-danger">*</span>--}}
{{--              </label>--}}
{{--              <select class="form-select @error('gender') is-invalid @enderror"--}}
{{--                      id="gender"--}}
{{--                      name="gender"--}}
{{--                      required>--}}
{{--                <option value="">Select Gender</option>--}}
{{--                <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>--}}
{{--                <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>--}}
{{--                <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>--}}
{{--              </select>--}}
{{--              @error('gender')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}

{{--            <!-- Date of Birth -->--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="dob" class="form-label fw-medium">Date of Birth</label>--}}
{{--              <input type="date"--}}
{{--                     class="form-control @error('dob') is-invalid @enderror"--}}
{{--                     id="dob"--}}
{{--                     name="dob"--}}
{{--                     value="{{ old('dob') }}">--}}
{{--              @error('dob')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}

{{--            <!-- Address -->--}}
{{--            <div class="col-12">--}}
{{--              <label for="address" class="form-label fw-medium">Address</label>--}}
{{--              <textarea class="form-control @error('address') is-invalid @enderror"--}}
{{--                        id="address"--}}
{{--                        name="address"--}}
{{--                        rows="3"--}}
{{--                        placeholder="Enter full address">{{ old('address') }}</textarea>--}}
{{--              @error('address')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Professional Information Section -->--}}
{{--      <div class="card shadow-sm mb-4 border-0">--}}
{{--        <div class="card-header bg-success-subtle">--}}
{{--          <h6 class="card-title mb-0 fw-bold">--}}
{{--            <i class="bx bx-briefcase me-2"></i>Professional Information--}}
{{--          </h6>--}}
{{--        </div>--}}
{{--        <div class="card-body p-4">--}}
{{--          <div class="row g-3">--}}
{{--            <!-- Hire Date -->--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="hire_date" class="form-label fw-medium">Hire Date</label>--}}
{{--              <input type="date"--}}
{{--                     class="form-control @error('hire_date') is-invalid @enderror"--}}
{{--                     id="hire_date"--}}
{{--                     name="hire_date"--}}
{{--                     value="{{ old('hire_date') }}">--}}
{{--              @error('hire_date')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}

{{--            <!-- Qualification -->--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="qualification" class="form-label fw-medium">Highest Qualification</label>--}}
{{--              <input type="text"--}}
{{--                     class="form-control @error('qualification') is-invalid @enderror"--}}
{{--                     id="qualification"--}}
{{--                     name="qualification"--}}
{{--                     placeholder="e.g., Masters in Education, Bachelor of Science"--}}
{{--                     value="{{ old('qualification') }}">--}}
{{--              @error('qualification')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}

{{--            <!-- Subject Specialization -->--}}
{{--            <div class="col-12">--}}
{{--              <label for="subject_specialization" class="form-label fw-medium">--}}
{{--                Subject Specialization--}}
{{--              </label>--}}
{{--              <input type="text"--}}
{{--                     class="form-control @error('subject_specialization') is-invalid @enderror"--}}
{{--                     id="subject_specialization"--}}
{{--                     name="subject_specialization"--}}
{{--                     placeholder="e.g., Mathematics, Science, English Literature, History"--}}
{{--                     value="{{ old('subject_specialization') }}">--}}
{{--              @error('subject_specialization')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--              <div class="form-text">--}}
{{--                <i class="bx bx-info-circle me-1"></i>--}}
{{--                Enter the main subjects this teacher specializes in--}}
{{--              </div>--}}
{{--            </div>--}}

{{--            <!-- Departments -->--}}
{{--            <div class="col-12">--}}
{{--              <label for="department_ids" class="form-label fw-medium">--}}
{{--                Department Assignments--}}
{{--              </label>--}}
{{--              <select class="form-select select2 @error('department_ids') is-invalid @enderror"--}}
{{--                      id="department_ids"--}}
{{--                      name="department_ids[]"--}}
{{--                      multiple>--}}
{{--                @foreach($departments as $department)--}}
{{--                  <option value="{{ $department->id }}"--}}
{{--                    {{ in_array($department->id, old('department_ids', [])) ? 'selected' : '' }}>--}}
{{--                    {{ $department->name }}--}}
{{--                  </option>--}}
{{--                @endforeach--}}
{{--              </select>--}}
{{--              @error('department_ids')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--              <div class="form-text">--}}
{{--                <i class="bx bx-info-circle me-1"></i>--}}
{{--                Select one or more departments where this teacher will work--}}
{{--              </div>--}}
{{--            </div>--}}

{{--            <!-- Profile Photo -->--}}
{{--            <div class="col-12">--}}
{{--              <label for="profile_photo" class="form-label fw-medium">Profile Photo</label>--}}
{{--              <input type="file"--}}
{{--                     class="form-control @error('profile_photo') is-invalid @enderror"--}}
{{--                     id="profile_photo"--}}
{{--                     name="profile_photo"--}}
{{--                     accept="image/jpeg,image/png,image/jpg,image/gif">--}}
{{--              @error('profile_photo')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--              <div class="form-text">--}}
{{--                <i class="bx bx-info-circle me-1"></i>--}}
{{--                Maximum file size: 2MB. Supported formats: JPG, PNG, GIF--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </form>--}}
{{--  </div>--}}

{{--  <!-- Modal Footer -->--}}
{{--  <div class="modal-footer bg-light">--}}
{{--    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">--}}
{{--      <i class="bx bx-x me-2"></i>Cancel--}}
{{--    </button>--}}
{{--    <button type="submit" class="btn btn-primary" form="create-teacher-form">--}}
{{--      <i class="bx bx-save me-2"></i>Create Teacher--}}
{{--    </button>--}}
{{--  </div>--}}
{{--</turbo-frame>--}}

{{--<script>--}}
{{--
{{--  document.addEventListener('DOMContentLoaded', function() {--}}
{{--    const form = document.querySelector('turbo-frame[id="teacher_form"] form');--}}
{{--    if (form) {--}}
{{--      form.id = 'create-teacher-form';--}}
{{--    }--}}
{{--  });--}}
{{--</script><?php--}}


{{--@php use App\Models\Department; @endphp--}}
{{--<div class="modal-content">--}}
{{--  <div class="modal-header">--}}
{{--    <h5 class="modal-title" id="addTeacherModalLabel">New Teacher Profile</h5>--}}
{{--    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>--}}
{{--  </div>--}}
{{--  <div class="modal-body">--}}
{{--    <form method="POST" action="{{ route('teachers.store') }}" enctype="multipart/form-data"--}}
{{--          class="needs-validation" novalidate data-turbo="true">--}}
{{--      @csrf--}}

{{--      <!-- Personal Information Section -->--}}
{{--      <div class="card shadow-sm mb-4 border-0">--}}
{{--        <div class="card-header bg-primary-subtle text-white rounded-top">--}}
{{--          <h5 class="card-title mb-0">Personal Information</h5>--}}
{{--        </div>--}}
{{--        <div class="card-body p-4">--}}
{{--          <div class="row g-4">--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="first_name" class="form-label fw-medium">First Name <span class="text-danger">*</span></label>--}}
{{--              <input type="text" class="form-control @error('first_name') is-invalid @enderror"--}}
{{--                     id="first_name" name="first_name" placeholder="Enter first name" required>--}}
{{--              @error('first_name')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}
{{--            <div class="col-md-6">--}}
{{--              <label for="last_name" class="form-label fw-medium">Last Name <span class="text-danger">*</span></label>--}}
{{--              <input type="text" class="form-control @error('last_name') is-invalid @enderror"--}}
{{--                     id="last_name" name="last_name" placeholder="Enter last name" required>--}}
{{--              @error('last_name')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}
{{--          </div>--}}
{{--          <div class="row g-4 mt-1">--}}
{{--            <div class="col-md-4">--}}
{{--              <label for="gender" class="form-label fw-medium">Gender <span class="text-danger">*</span></label>--}}
{{--              <div class="@error('gender') is-invalid @enderror">--}}
{{--                <div class="form-check form-check-inline">--}}
{{--                  <input class="form-check-input" type="radio" name="gender" id="genderMale" value="male" required>--}}
{{--                  <label class="form-check-label" for="genderMale">Male</label>--}}
{{--                </div>--}}
{{--                <div class="form-check form-check-inline">--}}
{{--                  <input class="form-check-input" type="radio" name="gender" id="genderFemale" value="female">--}}
{{--                  <label class="form-check-label" for="genderFemale">Female</label>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              @error('gender')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}
{{--            <div class="col-md-4">--}}
{{--              <label for="dob" class="form-label fw-medium">Date of Birth</label>--}}
{{--              <input type="date" class="form-control @error('dob') is-invalid @enderror"--}}
{{--                     id="dob" name="dob">--}}
{{--              @error('dob')--}}
{{--              <div class="invalid-feedback">{{ $message }}</div>--}}
{{--              @enderror--}}
{{--            </div>--}}
{{--            <div class="col-md-4">--}}
{{--              <label for="profile_photo" class="form-label fw-medium">Profile Photo</label>--}}
{{--              <input type="file" class="form-control @error('profile_photo') is-invalid @enderror"--}}
{{--                     id="profile_photo" name="profile_photo" accept="image
{{--                 accept="image
                         id="profile_photo" name="profile_photo" accept="image