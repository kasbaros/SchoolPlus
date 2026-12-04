<tr id="teacher_row_{{ $teacher->id }}">
  <td>
    <div class="d-flex align-items-center">
      <img src="{{ $teacher->profile_photo
          ? Storage::url($teacher->profile_photo)
          : ($teacher->gender === 'female'
              ? asset('assets/img/avatars/woman.png')
              : asset('assets/img/avatars/man.png')) }}"
           class="rounded-circle me-3"
           width="45"
           height="45"
           alt="{{ $teacher->first_name }}"
           style="object-fit: cover;"
      >
      <div>
        <div class="fw-bold">{{ $teacher->first_name }} {{ $teacher->last_name }}</div>
        <small class="text-muted">{{ $teacher->email }}</small>
      </div>
    </div>
  </td>
  <td>
    <span class="badge badge-warning h5 bg-secondary-soft p-2">
        {{ $teacher->departments->pluck('name')->join(', ') ?: 'Not Assigned' }}
    </span>
  </td>
  <td>
    <span class="badge badge-info p-2 bg-info-soft text-white">
        {{ $teacher->qualification }}
    </span>
  </td>
  <td>
    <div class="text-muted">
      <i class='bx bx-phone me-1'></i>{{ $teacher->phone_number ?? 'N/A' }}
    </div>
  </td>
  <td>
    <span class="badge {{ $teacher->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
        {{ ucfirst($teacher->status) }}
    </span>
  </td>
  <td>
    <div class="dropdown">
      <a class="dropdown-toggle" type="button"
         data-bs-toggle="dropdown" aria-expanded="false">
        <i class='bx bx-dots-vertical-rounded'></i>
      </a>
      <ul class="dropdown-menu">
        <li>
          <turbo-frame id="showTeacherLink_{{ $teacher->id }}">
            <a class="dropdown-item"
               href="{{ route('teachers.show', $teacher) }}"
               data-bs-toggle="modal"
               data-bs-target="#showTeacherModal"
               data-turbo-frame="showTeacherContent">
              <i class='bx bx-show-alt me-2'></i> View
            </a>
          </turbo-frame>
        </li>
        <li>
          <turbo-frame id="editTeacherLink_{{ $teacher->id }}">
            <a class="dropdown-item"
               href="{{ route('teachers.edit', $teacher) }}"
               data-bs-toggle="modal"
               data-bs-target="#editTeacherModal"
               data-turbo-frame="editTeacherContent">
              <i class='bx bx-edit-alt me-2'></i> Edit
            </a>
          </turbo-frame>
        </li>
        @if($teacher->status === 'active')
          <li class="border border-top bg-warning-subtle">
            <form action="{{ route('teachers.deactivate', $teacher) }}"
                  method="POST"
                  data-sp-confirm="They are marked inactive and removed from their department assignments." data-sp-confirm-title="Deactivate this teacher?" data-sp-confirm-button="Deactivate"
                  data-turbo-method="post">
              @csrf
              <button type="submit" class="dropdown-item text-warning">
                <i class='bx bx-power-off me-2'></i> Deactivate
              </button>
            </form>
          </li>
        @endif
        <li class="border border-top bg-danger-subtle">
          <form action="{{ route('teachers.destroy', $teacher) }}"
                method="POST"
                data-sp-confirm="This permanently removes the teacher. It cannot be undone." data-sp-confirm-level="danger" data-sp-confirm-title="Delete this teacher?" data-sp-confirm-button="Delete teacher"
                data-turbo-method="delete">
            @csrf
            @method('DELETE')
            <button type="submit" class="dropdown-item text-danger">
              <i class='bx bx-trash-alt me-2'></i> Delete
            </button>
          </form>
        </li>
      </ul>
    </div>
  </td>
</tr>
