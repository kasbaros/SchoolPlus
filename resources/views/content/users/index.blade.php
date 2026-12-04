@extends('layouts/contentNavbarLayout')

@section('title', 'Users')

@section('vendor-style')
  @include('content.roles._access-styles')
  <style>
    /* Users page: table cells */
    .usr-person { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .usr-person .acc-avatar { width: 36px; height: 36px; font-size: .75rem; flex-shrink: 0; border: 0; }
    .usr-person-name { font-weight: 600; color: var(--acc-text); font-size: .9375rem; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin: 0; }
    .usr-person-sub { font-size: .8125rem; color: var(--acc-text-3); overflow-wrap: anywhere; }
    .usr-you { font-size: .6875rem; font-weight: 600; padding: 1px 7px; border-radius: 999px; background: var(--acc-primary-soft); color: var(--acc-primary); }
    .usr-contact { font-size: .875rem; color: var(--acc-text-2); overflow-wrap: anywhere; }
    .usr-contact small { display: block; font-size: .8125rem; color: var(--acc-text-3); }
    .usr-actions { display: flex; gap: 4px; justify-content: flex-end; }
    .usr-actions form { margin: 0; }
    .usr-sort { color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 2px; }
    .usr-sort:hover { color: var(--acc-primary); }
    .acc-table th.usr-actions-col, .acc-table td.usr-actions-col { text-align: right; width: 1%; white-space: nowrap; }

    /* Modals: steps, role tiles, notes */
    .usr-step { display: flex; align-items: center; gap: 8px; font-size: .8125rem; font-weight: 600; color: var(--acc-text); margin: 18px 0 10px; }
    .usr-step:first-of-type { margin-top: 0; }
    .usr-step-num { width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .6875rem; background: var(--acc-primary-soft); color: var(--acc-primary); }
    .usr-step-hint { font-weight: 400; color: var(--acc-text-3); }
    .usr-field { margin-bottom: 4px; }
    .usr-field .acc-input, .usr-field .acc-select { width: 100%; }

    .usr-roles-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
    .usr-role-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; margin: 0; border: 1px solid var(--acc-border); border-radius: var(--acc-r-md); background: var(--acc-surface); cursor: pointer; font-size: .875rem; color: var(--acc-text-2); transition: border-color 150ms var(--acc-ease), background-color 150ms var(--acc-ease); }
    .usr-role-item:hover { border-color: var(--acc-border-strong); }
    .usr-role-item.selected { border-color: var(--acc-primary); background: var(--acc-primary-soft); color: var(--acc-text); }
    .usr-role-item input { margin: 0; flex-shrink: 0; width: 16px; height: 16px; accent-color: var(--acc-primary); cursor: pointer; }
    .usr-role-item span { overflow-wrap: anywhere; }
    .usr-role-item:has(input:focus-visible) { outline: 2px solid var(--acc-primary); outline-offset: 2px; }
    .usr-selection-summary { margin-top: 12px; font-size: .8125rem; color: var(--acc-text-3); }
    .usr-selection-summary.is-empty { color: var(--acc-danger); }

    .usr-user-preview { display: flex; align-items: center; gap: 12px; padding: 12px; margin-bottom: 16px; border-radius: var(--acc-r-md); background: var(--acc-surface-2); border: 1px solid var(--acc-border); }
    .usr-user-preview-avatar { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: .8125rem; background: var(--acc-primary-soft); color: var(--acc-primary); flex-shrink: 0; }
    .usr-user-preview-info h4 { margin: 0; font-size: .9375rem; font-weight: 600; color: var(--acc-text); }
    .usr-user-preview-info span { font-size: .8125rem; color: var(--acc-text-3); overflow-wrap: anywhere; }

    .usr-empty-note { display: flex; gap: 12px; padding: 12px 14px; border-radius: var(--acc-r-md); background: var(--acc-warning-soft); border: 1px solid var(--acc-border); }
    .usr-empty-note > i { font-size: 1.25rem; color: var(--acc-warning); flex-shrink: 0; margin-top: 1px; }
    .usr-empty-note strong { display: block; font-size: .875rem; color: var(--acc-text); margin-bottom: 2px; }
    .usr-empty-note p { margin: 0 0 6px; font-size: .8125rem; color: var(--acc-text-2); line-height: 1.5; }
    .usr-empty-link { font-size: .8125rem; font-weight: 600; color: var(--acc-primary); text-decoration: none; display: inline-flex; align-items: center; gap: 2px; }
    .usr-empty-link:hover { text-decoration: underline; color: var(--acc-primary-hover); }

    body[data-theme="dark"] .usr-field .acc-select option { background: var(--acc-surface); color: var(--acc-text); }

    @media (max-width: 767.98px) {
      .usr-hide-sm { display: none; }
    }
  </style>
@endsection

@section('content')
  @php
    $hasRoles = isset($roles) && $roles->count() > 0;
    $hasTeachers = isset($teachers) && $teachers->count() > 0;
    $noRoleOnPage = $users->getCollection()->filter(fn ($u) => $u->roles->isEmpty())->count();
    $sortOrder = $sort_order ?? 'asc';
    $nextOrder = ($sort_by ?? '') === 'name' && $sortOrder === 'asc' ? 'desc' : 'asc';
  @endphp

  <div class="container-xxl flex-grow-1 container-p-y sp-page acc-hub">

    <x-sp.page-header eyebrow="Access" title="Users" lede="Everyone who can sign in to this school, and the roles that decide what they see.">
      <x-slot:actions>
        <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#inviteUserModal">
          <i class="bx bx-mail-send" aria-hidden="true"></i> Invite by email
        </button>
        <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#addUserModal">
          <i class="bx bx-user-plus" aria-hidden="true"></i> Add a teacher
        </button>
      </x-slot:actions>
    </x-sp.page-header>

    <div class="acc-summary">
      <div class="acc-summary-item">
        <div class="acc-summary-value">{{ number_format($users->total()) }}</div>
        <div class="acc-summary-label">{{ $search ? 'Matching users' : 'Active users' }}</div>
      </div>
      <div class="acc-summary-item">
        <div class="acc-summary-value">{{ $roles->count() }}</div>
        <div class="acc-summary-label">Roles to assign</div>
      </div>
      <div class="acc-summary-item">
        <div class="acc-summary-value">{{ $teachers->count() }}</div>
        <div class="acc-summary-label">Teachers without an account</div>
      </div>
      <div class="acc-summary-item">
        <div class="acc-summary-value {{ $noRoleOnPage ? 'warn' : '' }}">{{ $noRoleOnPage }}</div>
        <div class="acc-summary-label">Without a role on this page</div>
      </div>
    </div>

    <section class="acc-card">
      <div class="acc-card-head">
        <div>
          <h2 class="acc-card-title">People</h2>
          <p class="acc-card-meta">
            @if($search)
              Results for “{{ $search }}” · <a href="{{ route('users.index') }}" class="usr-empty-link">Clear search</a>
            @else
              Deactivated accounts are hidden from this list.
            @endif
          </p>
        </div>
        <form action="{{ route('users.index') }}" method="GET" class="acc-search" role="search">
          <i class="bx bx-search" aria-hidden="true"></i>
          <input type="search" name="search" class="acc-input" placeholder="Search name or email"
                 value="{{ $search ?? '' }}" aria-label="Search users by name or email">
          @if(request('sort_by'))
            <input type="hidden" name="sort_by" value="{{ request('sort_by') }}">
            <input type="hidden" name="sort_order" value="{{ request('sort_order') }}">
          @endif
        </form>
      </div>

      @if($users->count() > 0)
        <div class="acc-table-wrap">
          <table class="acc-table">
            <thead>
              <tr>
                <th scope="col">
                  <a class="usr-sort" href="{{ route('users.index', array_merge(request()->query(), ['sort_by' => 'name', 'sort_order' => $nextOrder, 'page' => null])) }}">
                    Name
                    @if(($sort_by ?? '') === 'name')
                      <i class="bx bx-chevron-{{ $sortOrder === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                      <span class="visually-hidden">sorted {{ $sortOrder === 'asc' ? 'A to Z' : 'Z to A' }}</span>
                    @endif
                  </a>
                </th>
                <th scope="col" class="usr-hide-sm">Contact</th>
                <th scope="col">Roles</th>
                <th scope="col" class="usr-hide-sm">Status</th>
                <th scope="col" class="usr-actions-col"><span class="visually-hidden">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($users as $user)
                @php
                  $isMe = auth()->id() === $user->id;
                  $parts = preg_split('/\s+/', trim($user->name ?? '')) ?: [];
                  $initials = strtoupper(collect($parts)->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) ?: '?';
                @endphp
                <tr>
                  <td>
                    <div class="usr-person">
                      <span class="acc-avatar" aria-hidden="true">{{ $initials }}</span>
                      <div style="min-width:0">
                        <p class="usr-person-name">
                          <span class="usr-name">{{ $user->name ?: 'Unnamed user' }}</span>
                          @if($isMe)<span class="usr-you">You</span>@endif
                        </p>
                        <div class="usr-person-sub">ID {{ $user->id }}</div>
                      </div>
                    </div>
                  </td>
                  <td class="usr-hide-sm">
                    <div class="usr-contact">
                      {{ $user->email }}
                      @if($user->phone)<small>{{ $user->phone }}</small>@endif
                    </div>
                  </td>
                  <td>
                    <div class="acc-chips">
                      @forelse($user->roles as $role)
                        <span class="acc-chip is-primary">{{ $role->name }}</span>
                      @empty
                        <span class="acc-chip is-warn">No role</span>
                      @endforelse
                    </div>
                  </td>
                  <td class="usr-hide-sm">
                    @if($user->isDeactivated())
                      <span class="acc-chip">Deactivated</span>
                    @else
                      <span class="acc-chip is-ok">Active</span>
                    @endif
                  </td>
                  <td class="usr-actions-col">
                    <div class="usr-actions">
                      <button type="button" class="acc-icon-btn"
                              data-bs-toggle="modal"
                              data-bs-target="#editRoleModal"
                              data-user-id="{{ $user->id }}"
                              data-user-name="{{ $user->name }}"
                              data-user-email="{{ $user->email }}"
                              data-user-roles="{{ json_encode($user->roles->pluck('id')) }}"
                              title="Change roles" aria-label="Change roles for {{ $user->name }}">
                        <i class="bx bx-shield-quarter"></i>
                      </button>

                      @unless($isMe)
                        @if($user->isDeactivated())
                          <form action="{{ route('users.activate', $user->id) }}" method="POST" class="confirm-form">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="acc-icon-btn" title="Reactivate" aria-label="Reactivate {{ $user->name }}">
                              <i class="bx bx-play-circle"></i>
                            </button>
                          </form>
                        @else
                          <form action="{{ route('users.deactivate', $user->id) }}" method="POST" class="confirm-form"
                                data-sp-confirm="They will not be able to sign in until you reactivate them." data-sp-confirm-title="Deactivate {{ $user->name }}?" data-sp-confirm-button="Deactivate">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="acc-icon-btn" title="Deactivate" aria-label="Deactivate {{ $user->name }}">
                              <i class="bx bx-pause-circle"></i>
                            </button>
                          </form>
                        @endif

                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="delete-form" data-sp-confirm="Their account is removed. This cannot be undone." data-sp-confirm-level="danger" data-sp-confirm-title="Delete {{ $user->name }}?" data-sp-confirm-button="Delete user">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="acc-icon-btn danger" title="Delete" aria-label="Delete {{ $user->name }}">
                            <i class="bx bx-trash"></i>
                          </button>
                        </form>
                      @endunless
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="acc-empty">
          <div class="acc-empty-icon"><i class="bx bx-user-x"></i></div>
          @if($search)
            <h3>No one matches “{{ $search }}”</h3>
            <p>Check the spelling, or search by email instead.</p>
            <a href="{{ route('users.index') }}" class="sp-button sp-quiet">Clear search</a>
          @else
            <h3>No users yet</h3>
            <p>Give a teacher an account, or invite someone by email.</p>
            <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#addUserModal">
              <i class="bx bx-user-plus"></i> Add a teacher
            </button>
          @endif
        </div>
      @endif

      <div class="acc-card-foot">
        <span>
          @if($users->total())
            Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} {{ Str::plural('user', $users->total()) }}
          @else
            No users to show
          @endif
        </span>
        @if($users->hasPages())
          {{ $users->appends(request()->except('page'))->links('vendor.pagination.bootstrap-5') }}
        @endif
      </div>
    </section>
  </div>

  {{-- Add: gives an existing teacher a login --}}
  <div class="modal fade acc-modal sp-dialog" id="addUserModal" tabindex="-1" aria-labelledby="addUserTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addUserTitle">Give a teacher an account</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('users.assignTeacher') }}" method="POST" id="addUserForm">
          @csrf
          <div class="modal-body">
            <p class="acc-modal-intro">
              Pick a teacher from your staff list and choose what they can do. Their account uses the email on their
              teacher record, and they can sign in straight away.
            </p>

            <div class="usr-step"><span class="usr-step-num">1</span> Teacher</div>
            @if($hasTeachers)
              <div class="usr-field">
                <label class="acc-label" for="add_teacher_id">Teacher <span class="req">*</span></label>
                <select name="teacher_id" id="add_teacher_id" class="acc-select" required>
                  <option value="">Choose a teacher</option>
                  @foreach($teachers as $teacher)
                    <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>
                      {{ $teacher->first_name }} {{ $teacher->last_name }} · {{ $teacher->email }}
                    </option>
                  @endforeach
                </select>
                @error('teacher_id')<div class="acc-error">{{ $message }}</div>@enderror
                <div class="acc-hint">
                  {{ $teachers->count() }} active {{ Str::plural('teacher', $teachers->count()) }} without an account.
                </div>
              </div>
            @else
              <div class="usr-empty-note">
                <i class="bx bx-user-x"></i>
                <div>
                  <strong>Every active teacher already has an account</strong>
                  <p>Only active teachers without a login appear here. Add the teacher to your staff list first, or
                    use <em>Invite by email</em> for someone who isn't a teacher.</p>
                  @if(Route::has('teachers.index'))
                    <a href="{{ route('teachers.index') }}" class="usr-empty-link">Go to Teachers <i class="bx bx-right-arrow-alt"></i></a>
                  @endif
                </div>
              </div>
            @endif

            <div class="usr-step"><span class="usr-step-num">2</span> Roles <span class="usr-step-hint">pick one or more</span></div>
            @if($hasRoles)
              <div class="usr-roles-grid">
                @foreach($roles as $role)
                  <label class="usr-role-item" for="add_role_{{ $role->id }}">
                    <input type="checkbox" name="roles[]" value="{{ $role->id }}" id="add_role_{{ $role->id }}"
                      @checked(in_array($role->id, (array) old('roles', [])))>
                    <span>{{ $role->name }}</span>
                  </label>
                @endforeach
              </div>
              @error('roles')<div class="acc-error">{{ $message }}</div>@enderror
            @else
              @include('content.users._no-roles-note', ['action' => 'give this teacher access'])
            @endif
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go" @disabled(!$hasTeachers || !$hasRoles)>
              Create account
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Edit roles --}}
  <div class="modal fade acc-modal sp-dialog" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editRoleTitle">Change roles</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="editRoleForm" method="POST" action="">
          @csrf
          @method('PUT')
          <div class="modal-body">
            <div class="usr-user-preview">
              <div class="usr-user-preview-avatar" id="editUserAvatar" aria-hidden="true"></div>
              <div class="usr-user-preview-info">
                <h4 id="editUserName"></h4>
                <span id="editUserEmail"></span>
              </div>
            </div>

            @if($hasRoles)
              <p class="acc-modal-intro">Ticked roles are what this person has now. Changes apply the next time they
                load a page.</p>
              <div class="usr-roles-grid" id="editRolesGrid">
                @foreach($roles as $role)
                  <label class="usr-role-item" for="edit_role_{{ $role->id }}">
                    <input type="checkbox" name="roles[]" value="{{ $role->id }}" id="edit_role_{{ $role->id }}">
                    <span>{{ $role->name }}</span>
                  </label>
                @endforeach
              </div>
              <div class="usr-selection-summary" id="currentRolesDisplay" aria-live="polite"></div>
            @else
              @include('content.users._no-roles-note', ['action' => 'change what this person can do'])
            @endif
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go" id="editRoleSubmit" @disabled(!$hasRoles)>
              Save roles
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Invite by email --}}
  <div class="modal fade acc-modal sp-dialog" id="inviteUserModal" tabindex="-1" aria-labelledby="inviteUserTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="inviteUserTitle">Invite by email</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('users.invite') }}" method="POST">
          @csrf
          <div class="modal-body">
            <p class="acc-modal-intro">
              We email a sign-up link. The person sets their own name and password when they accept it.
            </p>
            <div class="usr-step"><span class="usr-step-num">1</span> Email</div>
            <div class="usr-field">
              <label class="acc-label" for="invite_email">Email address <span class="req">*</span></label>
              <input type="email" name="email" id="invite_email" class="acc-input" placeholder="name@school.ac.ug"
                value="{{ old('email') }}" autocomplete="off" required>
              @error('email')<div class="acc-error">{{ $message }}</div>@enderror
            </div>

            <div class="usr-step"><span class="usr-step-num">2</span> Role <span class="usr-step-hint">pick one; you can add more later</span></div>
            @if($hasRoles)
              <div class="usr-roles-grid">
                @foreach($roles as $role)
                  <label class="usr-role-item" for="invite_role_{{ $role->id }}">
                    <input type="radio" name="role_id" value="{{ $role->id }}" id="invite_role_{{ $role->id }}" required
                      @checked(old('role_id') == $role->id)>
                    <span>{{ $role->name }}</span>
                  </label>
                @endforeach
              </div>
              @error('role_id')<div class="acc-error">{{ $message }}</div>@enderror
            @else
              @include('content.users._no-roles-note', ['action' => 'invite someone'])
            @endif
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go" @disabled(!$hasRoles)>
              Send invitation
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
      const initials = name => (name || '').trim().split(/\s+/).slice(0, 2).map(p => p[0]).join('').toUpperCase() || '?';
      const escapeHtml = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

      function syncRoleItems(scope) {
        scope.querySelectorAll('.usr-role-item').forEach(item => {
          item.classList.toggle('selected', item.querySelector('input').checked);
        });
      }

      function updateCurrentRolesDisplay() {
        const container = document.getElementById('currentRolesDisplay');
        if (!container) return;
        const names = [...document.querySelectorAll('#editRolesGrid input:checked')]
          .map(cb => cb.nextElementSibling.textContent.trim());
        container.textContent = names.length
          ? `${names.length} ${names.length === 1 ? 'role' : 'roles'} selected: ${names.join(', ')}`
          : 'No roles selected. Pick at least one to save.';
        container.classList.toggle('is-empty', names.length === 0);
        const submit = document.getElementById('editRoleSubmit');
        if (submit) submit.disabled = names.length === 0;
      }

      // Edit modal: fill from the row's button
      const editRoleModal = document.getElementById('editRoleModal');
      if (editRoleModal) {
        editRoleModal.addEventListener('show.bs.modal', function(event) {
          const button = event.relatedTarget;
          if (!button) return;

          const name = button.getAttribute('data-user-name') || 'Unnamed user';
          let userRoles = [];
          try {
            userRoles = JSON.parse(button.getAttribute('data-user-roles') || '[]').map(Number);
          } catch (e) {
            console.error('Error parsing roles:', e);
          }

          document.getElementById('editUserName').textContent = name;
          document.getElementById('editUserEmail').textContent = button.getAttribute('data-user-email') || '';
          document.getElementById('editUserAvatar').textContent = initials(name);
          document.getElementById('editRoleForm').action = `/users/${button.getAttribute('data-user-id')}/update-role`;

          document.querySelectorAll('#editRolesGrid input').forEach(cb => {
            cb.checked = userRoles.includes(parseInt(cb.value, 10));
          });
          syncRoleItems(editRoleModal);
          updateCurrentRolesDisplay();
        });
      }

      // Role tiles are <label>s, so the input toggles natively; mirror the state
      document.querySelectorAll('.usr-roles-grid').forEach(grid => {
        grid.addEventListener('change', function() {
          syncRoleItems(grid);
          if (grid.id === 'editRolesGrid') updateCurrentRolesDisplay();
        });
        syncRoleItems(grid);
      });

      // Reopen the modal the user was in when the server sends validation errors back
      @if($errors->any())
        @php
          $reopen = $errors->has('teacher_id') || $errors->has('roles') || $errors->has('roles.*') ? 'addUserModal'
            : ($errors->has('email') || $errors->has('role_id') ? 'inviteUserModal' : null);
        @endphp
        @if($reopen)
          const reopen = document.getElementById('{{ $reopen }}');
          if (reopen && window.bootstrap) bootstrap.Modal.getOrCreateInstance(reopen).show();
        @endif
      @endif
    });
  </script>
@endsection
