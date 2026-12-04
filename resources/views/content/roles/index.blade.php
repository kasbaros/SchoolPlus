@extends('layouts/contentNavbarLayout')

@section('title', 'Roles')

@section('vendor-style')
  @include('content.roles._access-styles')
  <style>
    /* ---------- Roles table ---------- */
    .rl-role { display: flex; align-items: flex-start; gap: 12px; min-width: 200px; }
    .rl-role-mark { width: 36px; height: 36px; flex: none; border-radius: var(--acc-r-sm); background: var(--acc-primary-soft); color: var(--acc-primary); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
    .rl-role-name { font-size: .9375rem; font-weight: 600; color: var(--acc-text); margin: 0; line-height: 1.3; }
    .rl-role-meta { font-size: .8125rem; color: var(--acc-text-3); margin-top: 2px; }
    .rl-people { display: flex; align-items: center; gap: 10px; white-space: nowrap; }
    .rl-people-none { font-size: .8125rem; color: var(--acc-text-3); }
    .rl-actions { display: flex; justify-content: flex-end; gap: 6px; }
    .rl-actions .acc-icon-btn[aria-disabled="true"] { opacity: .4; cursor: not-allowed; }
    .rl-actions .acc-icon-btn[aria-disabled="true"]:hover { color: var(--acc-text-3); border-color: var(--acc-border); background: var(--acc-surface); }
    .rl-noresults td { text-align: center; padding: 32px 20px; color: var(--acc-text-3); }
    .rl-th-actions { width: 1%; }

    /* ---------- Role form (picker) ---------- */
    .rf-name { margin-bottom: 20px; }
    .rf-perm-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
    .rf-count { font-size: .8125rem; color: var(--acc-text-3); margin-top: 2px; font-variant-numeric: tabular-nums; }
    .rf-count.is-zero { color: var(--acc-warning); }
    .rf-filter { flex: 0 1 240px; min-width: 180px; }
    .rf-groups { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px; }
    .rf-group { border: 1px solid var(--acc-border); border-radius: var(--acc-r-md); padding: 0; margin: 0; min-width: 0; background: var(--acc-surface); transition: border-color .15s ease; }
    .rf-group.is-on { border-color: var(--acc-primary-ring); }
    .rf-group[hidden] { display: none; }
    .rf-group-head { float: none; width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; margin: 0; font-size: inherit; background: var(--acc-surface-2); border-bottom: 1px solid var(--acc-border); border-radius: var(--acc-r-md) var(--acc-r-md) 0 0; }
    .rf-group-toggle { display: flex; align-items: center; gap: 8px; margin: 0; cursor: pointer; min-width: 0; }
    .rf-group-name { font-size: .8125rem; font-weight: 600; color: var(--acc-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .rf-group-count { font-size: .75rem; color: var(--acc-text-3); font-variant-numeric: tabular-nums; flex: none; }
    .rf-options { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 12px 12px; }
    .rf-option { position: relative; margin: 0; cursor: pointer; }
    .rf-option[hidden] { display: none; }
    .rf-option input { position: absolute; opacity: 0; pointer-events: none; }
    .rf-option span { display: inline-flex; align-items: center; gap: 4px; padding: 5px 11px; font-size: .8125rem; color: var(--acc-text-2); border: 1px solid var(--acc-border-strong); border-radius: 999px; background: var(--acc-surface); transition: background-color .15s ease, border-color .15s ease, color .15s ease; user-select: none; }
    .rf-option:hover span { border-color: var(--acc-primary); color: var(--acc-text); }
    .rf-option input:checked + span { background: var(--acc-primary-soft); border-color: var(--acc-primary); color: var(--acc-primary); font-weight: 600; }
    .rf-option input:checked + span::before { content: "\2713"; font-size: .75rem; }
    .rf-option input:focus-visible + span { outline: 2px solid var(--acc-primary); outline-offset: 2px; }
    .rf-group-toggle input, .rf-option input { accent-color: var(--acc-primary); }
    .rf-none, .rf-nomatch { grid-column: 1 / -1; padding: 16px; font-size: .875rem; color: var(--acc-text-3); background: var(--acc-surface-2); border-radius: var(--acc-r-md); text-align: center; }
    .rf-nomatch[hidden] { display: none; }
    .rf-footer-note { margin-right: auto; font-size: .8125rem; color: var(--acc-text-3); }
  </style>
@endsection

@section('content')
  @php
    // "view school settings" => ['School settings', 'View']; "export-reports" => ['Reports', 'Export']
    $splitPermission = function (string $name): array {
      $clean = trim(preg_replace('/[\s_\-]+/', ' ', $name));
      $parts = explode(' ', $clean, 2);
      return count($parts) === 2 ? [ucfirst($parts[1]), ucfirst($parts[0])] : ['General', ucfirst($clean)];
    };
    $verbOrder = ['View' => 0, 'Create' => 1, 'Upload' => 2, 'Edit' => 3, 'Update' => 4, 'Delete' => 5, 'Manage' => 6];

    $permissionGroups = $permissions
      ->map(function ($p) use ($splitPermission) {
        [$resource, $verb] = $splitPermission($p->name);
        return ['id' => $p->id, 'name' => $p->name, 'resource' => $resource, 'verb' => $verb];
      })
      ->groupBy('resource')
      ->sortKeys()
      ->map(fn ($items) => $items->sortBy(fn ($i) => ($verbOrder[$i['verb']] ?? 9) . $i['verb'])->values()->all())
      ->all();

    // A role's permissions as "Students: View, Create" chips
    $summarise = function ($role) use ($splitPermission, $verbOrder) {
      return $role->permissions
        ->map(fn ($p) => $splitPermission($p->name))
        ->groupBy(0)
        ->sortKeys()
        ->map(fn ($g) => $g->pluck(1)->sortBy(fn ($v) => ($verbOrder[$v] ?? 9) . $v)->implode(', '));
    };

    $pageRoles = $roles->getCollection();
    $peopleWithRole = $pageRoles->flatMap->users->unique('id')->count();
    $unusedRoles = $pageRoles->filter(fn ($r) => $r->users->isEmpty())->count();
    $singlePage = !$roles->hasPages();

    $createChecked = array_map('intval', (array) old('permissions', []));
    $editChecked = $editRole
      ? array_map('intval', (array) old('permissions', $editRole->permissions->pluck('id')->all()))
      : [];
    $reopenCreate = $errors->any() && !$editRole;
  @endphp

  <div class="container-xxl flex-grow-1 container-p-y sp-page acc-hub">

    @if(Route::has('users.index'))
      <a href="{{ route('users.index') }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> Users</a>
    @endif
    <x-sp.page-header eyebrow="Access" title="Roles">
      <p class="sp-lede">A role is a named set of permissions, like <em>Bursar</em> or <em>Class teacher</em>.
        Create roles here, then give them to people on the Users page.</p>
      <x-slot:actions>
        @if(Route::has('permissions.index'))
          <a href="{{ route('permissions.index') }}" class="sp-button sp-quiet"><i class="bx bx-key" aria-hidden="true"></i> Permissions</a>
        @endif
        @can('create roles')
          <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#createRoleModal">
            <i class="bx bx-plus" aria-hidden="true"></i> New role
          </button>
        @endcan
      </x-slot:actions>
    </x-sp.page-header>

    @if($roles->total() > 0)
      <div class="acc-summary">
        <div class="acc-summary-item">
          <div class="acc-summary-value">{{ number_format($roles->total()) }}</div>
          <div class="acc-summary-label">{{ Str::plural('Role', $roles->total()) }}</div>
        </div>
        <div class="acc-summary-item">
          <div class="acc-summary-value">{{ number_format($peopleWithRole) }}</div>
          <div class="acc-summary-label">{{ $singlePage ? 'People with a role' : 'People with a role on this page' }}</div>
        </div>
        <div class="acc-summary-item">
          <div class="acc-summary-value {{ $unusedRoles ? 'warn' : '' }}">{{ number_format($unusedRoles) }}</div>
          <div class="acc-summary-label">{{ $unusedRoles === 1 ? 'Role nobody has yet' : 'Roles nobody has yet' }}</div>
        </div>
        <div class="acc-summary-item">
          <div class="acc-summary-value">{{ number_format($permissions->count()) }}</div>
          <div class="acc-summary-label">Permissions available</div>
        </div>
      </div>
    @endif

    <section class="acc-card" aria-labelledby="rolesHeading">
      @if($roles->total() > 0)
        <div class="acc-card-head">
          <div>
            <h2 class="acc-card-title" id="rolesHeading">Your roles</h2>
          </div>
          <div class="acc-search">
            <i class="bx bx-search" aria-hidden="true"></i>
            <input type="search" class="acc-input" id="roleSearch" placeholder="Find a role or permission" aria-label="Find a role or permission">
          </div>
        </div>

        <div class="acc-table-wrap">
          <table class="acc-table" id="rolesTable">
            <thead>
            <tr>
              <th scope="col">Role</th>
              <th scope="col">Can do</th>
              <th scope="col">People</th>
              <th scope="col" class="rl-th-actions"><span class="visually-hidden">Actions</span></th>
            </tr>
            </thead>
            <tbody>
            @foreach($roles as $role)
              @php
                $summary = $summarise($role);
                $peopleCount = $role->users->count();
                $permCount = $role->permissions->count();
              @endphp
              <tr data-search="{{ strtolower($role->name . ' ' . $role->permissions->pluck('name')->implode(' ')) }}">
                <td>
                  <div class="rl-role">
                    <div class="rl-role-mark" aria-hidden="true"><i class="bx bx-shield-quarter"></i></div>
                    <div>
                      <h3 class="rl-role-name">{{ $role->name }}</h3>
                      <div class="rl-role-meta">{{ $permCount }} {{ Str::plural('permission', $permCount) }}</div>
                    </div>
                  </div>
                </td>
                <td>
                  @if($summary->isEmpty())
                    <span class="acc-chip is-warn">No permissions yet</span>
                  @else
                    <div class="acc-chips">
                      @foreach($summary as $resource => $verbs)
                        <span class="acc-chip" @if($loop->index >= 4) data-extra hidden @endif>
                          <strong>{{ $resource }}</strong> {{ $verbs }}
                        </span>
                      @endforeach
                      @if($summary->count() > 4)
                        <button type="button" class="acc-chip acc-chip-btn" data-more aria-expanded="false"
                                data-more-label="+{{ $summary->count() - 4 }} more">+{{ $summary->count() - 4 }} more</button>
                      @endif
                    </div>
                  @endif
                </td>
                <td>
                  @if($peopleCount)
                    <div class="rl-people">
                      <div class="acc-avatars" aria-hidden="true">
                        @foreach($role->users->take(4) as $user)
                          <span class="acc-avatar" title="{{ $user->name }}">{{ collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') ?: '?' }}</span>
                        @endforeach
                        @if($peopleCount > 4)<span class="acc-avatar more">+{{ $peopleCount - 4 }}</span>@endif
                      </div>
                      <span class="acc-card-meta">{{ $peopleCount }} {{ Str::plural('person', $peopleCount) }}</span>
                    </div>
                  @else
                    <span class="rl-people-none">Nobody yet</span>
                  @endif
                </td>
                <td>
                  <div class="rl-actions">
                    @can('edit roles')
                      <a href="{{ route('roles.index', array_filter(['edit' => $role->id, 'page' => request('page')])) }}"
                         class="acc-icon-btn" title="Edit {{ $role->name }}" aria-label="Edit {{ $role->name }}">
                        <i class="bx bx-edit-alt" aria-hidden="true"></i>
                      </a>
                    @endcan
                    @can('delete roles')
                      @if($peopleCount)
                        <span class="acc-icon-btn danger" role="button" aria-disabled="true" tabindex="0"
                              title="{{ $peopleCount }} {{ $peopleCount === 1 ? 'person has' : 'people have' }} this role. Move them to another role before deleting it."
                              aria-label="Can't delete {{ $role->name }} while people have it">
                          <i class="bx bx-trash" aria-hidden="true"></i>
                        </span>
                      @else
                        <form action="{{ route('roles.destroy', $role->id) }}" method="POST" class="d-inline" data-delete-role="{{ $role->name }}" data-sp-confirm="Users with only this role lose its permissions. This cannot be undone." data-sp-confirm-level="danger" data-sp-confirm-title="Delete the {{ $role->name }} role?" data-sp-confirm-button="Delete role">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="acc-icon-btn danger" title="Delete {{ $role->name }}" aria-label="Delete {{ $role->name }}">
                            <i class="bx bx-trash" aria-hidden="true"></i>
                          </button>
                        </form>
                      @endif
                    @endcan
                  </div>
                </td>
              </tr>
            @endforeach
            <tr class="rl-noresults" hidden id="rolesNoResults"><td colspan="4">No roles match “<span></span>”.</td></tr>
            </tbody>
          </table>
        </div>

        @if($roles->hasPages())
          <div class="acc-card-foot">
            <span>Showing {{ $roles->firstItem() }}–{{ $roles->lastItem() }} of {{ $roles->total() }}</span>
            {{ $roles->links('pagination::bootstrap-5') }}
          </div>
        @endif
      @else
        <div class="acc-empty">
          <div class="acc-empty-icon" aria-hidden="true"><i class="bx bx-shield-quarter"></i></div>
          <h3>Your school has no roles yet</h3>
          <p>Until you create one, nobody can be given an account or invited. Start with the jobs people do at your
            school. You can change what each role can do at any time.</p>
          @can('create roles')
            <div class="acc-chips" aria-label="Suggested role names">
              @foreach(['Bursar', 'Head teacher', 'Class teacher', 'Secretary'] as $suggestion)
                <button type="button" class="acc-chip acc-chip-btn" data-suggest="{{ $suggestion }}">
                  <i class="bx bx-plus" aria-hidden="true"></i> {{ $suggestion }}
                </button>
              @endforeach
            </div>
            <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#createRoleModal">
              <i class="bx bx-plus" aria-hidden="true"></i> Create a role
            </button>
          @endcan
        </div>
      @endif
    </section>
  </div>

  {{-- Create role --}}
  @can('create roles')
    <div class="modal fade acc-modal sp-dialog" id="createRoleModal" tabindex="-1" aria-labelledby="createRoleTitle">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title" id="createRoleTitle">New role</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form action="{{ route('roles.store') }}" method="POST" id="createRoleForm" class="d-flex flex-column overflow-hidden">
            @csrf
            <div class="modal-body">
              <p class="acc-modal-intro">Name the role after a job, then tick what that job needs. People with this role
                get every permission you tick.</p>
              @include('content.roles._role-form', [
                'prefix' => 'create',
                'groups' => $permissionGroups,
                'checked' => $reopenCreate ? $createChecked : [],
                'nameValue' => $reopenCreate ? old('name') : '',
              ])
            </div>
            <div class="modal-footer">
              <span class="rf-footer-note" data-rf-why></span>
              <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="sp-button sp-go" data-rf-submit>
                <i class="bx bx-check" aria-hidden="true"></i> Create role
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endcan

  {{-- Edit role (opened from ?edit=ID) --}}
  @if($editRole)
    <div class="modal fade acc-modal sp-dialog" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleTitle">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title" id="editRoleTitle">Edit {{ $editRole->name }}</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form action="{{ route('roles.update', $editRole->id) }}" method="POST" id="editRoleForm" class="d-flex flex-column overflow-hidden">
            @csrf
            @method('PUT')
            <div class="modal-body">
              @php $editPeople = $editRole->users()->count(); @endphp
              <p class="acc-modal-intro">
                @if($editPeople)
                  {{ $editPeople }} {{ $editPeople === 1 ? 'person has' : 'people have' }} this role. Changes apply to
                  {{ $editPeople === 1 ? 'them' : 'all of them' }} the next time they load a page.
                @else
                  Nobody has this role yet, so changes affect no one until you give it to someone.
                @endif
              </p>
              @include('content.roles._role-form', [
                'prefix' => 'edit',
                'groups' => $permissionGroups,
                'checked' => $editChecked,
                'nameValue' => old('name', $editRole->name),
              ])
            </div>
            <div class="modal-footer">
              <span class="rf-footer-note" data-rf-why></span>
              <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="sp-button sp-go" data-rf-submit>
                <i class="bx bx-check" aria-hidden="true"></i> Save changes
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      /* ---------- Find a role ---------- */
      const search = document.getElementById('roleSearch');
      const rows = [...document.querySelectorAll('#rolesTable tbody tr[data-search]')];
      const noResults = document.getElementById('rolesNoResults');
      if (search) {
        search.addEventListener('input', function () {
          const q = this.value.toLowerCase().trim();
          let shown = 0;
          rows.forEach(r => {
            const hit = !q || r.dataset.search.includes(q);
            r.hidden = !hit;
            if (hit) shown++;
          });
          noResults.hidden = shown > 0;
          noResults.querySelector('span').textContent = this.value.trim();
        });
      }

      /* ---------- "+N more" permission chips ---------- */
      document.querySelectorAll('[data-more]').forEach(btn => {
        btn.addEventListener('click', function () {
          const open = this.getAttribute('aria-expanded') !== 'true';
          this.closest('.acc-chips').querySelectorAll('[data-extra]').forEach(c => c.hidden = !open);
          this.setAttribute('aria-expanded', String(open));
          this.textContent = open ? 'Show less' : this.dataset.moreLabel;
        });
      });

      /* ---------- Permission picker ---------- */
      document.querySelectorAll('[data-role-form]').forEach(function (form) {
        const modal = form.closest('.modal');
        const submit = modal.querySelector('[data-rf-submit]');
        const why = modal.querySelector('[data-rf-why]');
        const name = form.querySelector('[data-rf-name]');
        const count = form.querySelector('[data-rf-count]');
        const groups = [...form.querySelectorAll('[data-rf-group]')];
        const filter = form.querySelector('[data-rf-filter]');
        const noMatch = form.querySelector('[data-rf-nomatch]');

        function refresh() {
          let total = 0;
          groups.forEach(g => {
            const boxes = [...g.querySelectorAll('input[name="permissions[]"]')];
            const on = boxes.filter(b => b.checked).length;
            const all = g.querySelector('[data-rf-all]');
            all.checked = on === boxes.length;
            all.indeterminate = on > 0 && on < boxes.length;
            g.querySelector('[data-rf-gcount]').textContent = on + '/' + boxes.length;
            g.classList.toggle('is-on', on > 0);
            total += on;
          });
          count.textContent = total;
          count.parentElement.classList.toggle('is-zero', total === 0);

          const nameOk = name.value.trim().length >= 2 && name.checkValidity();
          submit.disabled = !(nameOk && total > 0);
          why.textContent = !nameOk ? 'Give the role a name.' : (total === 0 ? 'Tick at least one permission.' : '');
        }

        groups.forEach(g => {
          g.querySelector('[data-rf-all]').addEventListener('change', function () {
            g.querySelectorAll('.rf-option:not([hidden]) input').forEach(b => b.checked = this.checked);
            refresh();
          });
        });
        form.addEventListener('change', refresh);
        name.addEventListener('input', refresh);

        if (filter) {
          filter.addEventListener('input', function () {
            const q = this.value.toLowerCase().trim();
            let any = false;
            groups.forEach(g => {
              const groupHit = g.querySelector('.rf-group-name').textContent.toLowerCase().includes(q);
              let visible = 0;
              g.querySelectorAll('.rf-option').forEach(o => {
                const hit = !q || groupHit || o.dataset.rfSearch.includes(q);
                o.hidden = !hit;
                if (hit) visible++;
              });
              g.hidden = visible === 0;
              if (visible) any = true;
            });
            noMatch.hidden = any;
          });
          // Enter in the filter shouldn't submit the form
          filter.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
        }

        modal.addEventListener('shown.bs.modal', () => name.focus());
        refresh();
      });

      /* ---------- Suggested names in the empty state ---------- */
      const createModal = document.getElementById('createRoleModal');
      document.querySelectorAll('[data-suggest]').forEach(btn => {
        btn.addEventListener('click', function () {
          if (!createModal) return;
          const input = createModal.querySelector('[data-rf-name]');
          input.value = this.dataset.suggest;
          input.dispatchEvent(new Event('input'));
          bootstrap.Modal.getOrCreateInstance(createModal).show();
        });
      });

      /* ---------- Edit modal from ?edit= ---------- */
      const editModal = document.getElementById('editRoleModal');
      if (editModal) {
        editModal.addEventListener('hidden.bs.modal', function () {
          const url = new URL(window.location.href);
          url.searchParams.delete('edit');
          history.replaceState(null, '', url.pathname + url.search);
        });
        bootstrap.Modal.getOrCreateInstance(editModal).show();
      }

      @if($reopenCreate)
        if (createModal) bootstrap.Modal.getOrCreateInstance(createModal).show();
      @endif
    });
  </script>
@endsection
