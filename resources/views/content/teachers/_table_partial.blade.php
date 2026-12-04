<div class="row mt-4">
  <div class="col-12">
    <div class="card border-0 shadow-sm">
      <div class="card-header">
        <div class="row align-items-center">
          <!-- Title -->
          <div class="col-12 col-md-4 mb-3 mb-md-0">
            <h4 class="mb-0">Teacher Profiles</h4>
          </div>

          <!-- Search and Filter Form -->
          <div class="col-12 col-md-8">
            <turbo-frame id="teacher_filters" data-turbo-action="advance">
              <form action="{{ route('teachers.index') }}" method="GET" data-turbo-frame="teachers_list">
                <div class="row g-2">
                  <div class="col-12 col-sm-5">
                    <div class="input-group input-group-sm">
                      <span class="input-group-text">
                        <i class="bx bx-search"></i>
                      </span>
                      <input type="text"
                             class="form-control"
                             placeholder="Search teachers..."
                             name="search"
                             value="{{ request('search') }}"
                             data-turbo-debounce="500"
                      >
                    </div>
                  </div>
                  <div class="col-12 col-sm-4">
                    <select class="form-select form-select-sm"
                            name="department_id"
                            data-turbo-submits-with="form"
                    >
                      <option value="">All Departments</option>
                      @foreach($departments as $department)
                        <option value="{{ $department->id }}"
                                {{ request('department_id') == $department->id ? 'selected' : '' }}
                                class="text-truncate">
                          {{ $department->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-12 col-sm-3">
                    <select class="form-select form-select-sm"
                            name="status"
                            data-turbo-submits-with="form"
                    >
                      <option value="">All Statuses</option>
                      <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                      <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive
                      </option>
                    </select>
                  </div>
                </div>
              </form>
            </turbo-frame>
          </div>
        </div>
      </div>

      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
              <th>Name</th>
              <th>Department</th>
              <th>Qualifications</th>
              <th>Contact</th>
              <th>Status</th>
              <th class="text-start">Actions</th>
            </tr>
            </thead>
            <tbody id="teachers_table_body">
            @forelse($teachers as $teacher)
              @include('content.teachers._list_row_partial', ['teacher' => $teacher])
            @empty
              <tr>
                <td colspan="6" class="text-center py-4">
                  <div class="text-muted">
                    <i class="bx bx-info-circle me-2"></i>
                    No teachers found
                  </div>
                </td>
              </tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center">
        <div class="text-muted small">
          Showing {{ $teachers->firstItem() }} to {{ $teachers->lastItem() }} of {{ $teachers->total() }} entries
        </div>
        <div>
          {{ $teachers->withQueryString()->links() }}
        </div>
      </div>
    </div>
  </div>
</div>
