{{-- Departments modals. Filled by _script from the [data-dept] element that opened them.
     Params: $pickTeachers (teachers for the add list), $commonDepartments (name => code), $canCreate (bool) --}}
@php
  $dptMatcher = app(\App\Services\departments\DepartmentMatcher::class);
  $dptAreaMap = \App\Models\Department::orderBy('name')->get(['id', 'name', 'code'])
    ->map(fn ($x) => ['id' => $x->id, 'name' => $x->name, 'areas' => $dptMatcher->departmentAreas($x)])->values();
@endphp

{{-- Create / edit --}}
<div class="modal fade sp-dialog" id="dptFormModal" tabindex="-1" aria-labelledby="dptFormTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="dptForm" novalidate data-store="{{ route('departments.store') }}">
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="dptFormTitle">New department</h2>
          <p data-fill="lede">Group teachers and subjects, then choose a head.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="sp-grid">
          <div class="sp-fld full">
            <label for="dptName">Name <span class="req" aria-hidden="true">*</span></label>
            <input class="sp-ctl" id="dptName" name="name" required maxlength="255" list="dptCommonList" autocomplete="off" placeholder="For example: Sciences">
            <datalist id="dptCommonList">
              @foreach ($commonDepartments ?? [] as $cName => $cCode)<option value="{{ $cName }}" data-code="{{ $cCode }}">@endforeach
            </datalist>
          </div>
          <div class="sp-fld">
            <label for="dptCode">Short code <span class="opt">optional</span></label>
            <input class="sp-ctl" id="dptCode" name="code" maxlength="10" autocomplete="off" placeholder="SCI" style="text-transform:uppercase">
            <p class="sp-hint">Up to 10 characters. Left blank, one is made from the name.</p>
          </div>
          <div class="sp-fld">
            <span class="lab">Status</span>
            <label class="sp-check"><input type="checkbox" id="dptActive" name="is_active" checked> Active</label>
          </div>
          <div class="sp-fld full">
            <label for="dptDesc">Description <span class="opt">optional</span></label>
            <textarea class="sp-ctl" id="dptDesc" name="description" rows="3" placeholder="What this department covers"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <p class="sp-hint me-auto" data-form-msg aria-live="polite"></p>
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="sp-button sp-go" data-fill="submit">Create department</button>
      </div>
    </form>
  </div>
</div>

{{-- Add teachers --}}
<div class="modal fade sp-dialog" id="dptTeachersModal" tabindex="-1" aria-labelledby="dptTeachersTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <form class="modal-content" id="dptTeachersForm" novalidate data-depts="{{ $dptAreaMap->toJson() }}">
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="dptTeachersTitle">Add teachers to <span class="dpt-modal-name" data-fill="name">department</span></h2>
          <p>Tick everyone who belongs here. Teachers can be in more than one department.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        @if ($pickTeachers->isEmpty())
          <p class="sp-muted">There are no active teachers yet. <a href="{{ route('teachers.index') }}">Add teachers</a> first.</p>
        @else
          <div class="dpt-picktools">
            <label class="sp-search">
              <i class="bx bx-search" aria-hidden="true"></i>
              <span class="visually-hidden">Search teachers</span>
              <input type="search" class="sp-ctl" data-filter placeholder="Search by name" autocomplete="off">
            </label>
            <span class="sp-hint"><span data-picked>0</span> selected</span>
          </div>
          <div class="dpt-pickwrap">
            <div class="sp-picks">
              @foreach ($pickTeachers as $t)
                @php $tName = trim($t->first_name . ' ' . $t->last_name); @endphp
                <div class="sp-pick" data-tid="{{ $t->id }}" data-areas="{{ implode(' ', $dptMatcher->areasOf($t->subject_specialization)) }}" data-also="{{ json_encode(collect($t->also_teaches)->map(fn ($n) => ['n' => $n, 'a' => $dptMatcher->areasOf($n)])->values()) }}" data-spec="{{ $t->subject_specialization }}" data-search="{{ Str::lower($tName . ' ' . $t->subject_specialization . ' ' . implode(' ', $t->also_teaches)) }}">
                  <label class="sp-pick-head">
                    <input type="checkbox" name="teachers[]" value="{{ $t->id }}">
                    <span>{{ $tName }}</span>
                    @if ($t->subject_specialization)<span class="sub">{{ $t->subject_specialization }}</span>@endif
                  </label>
                </div>
              @endforeach
            </div>
            <p class="sp-muted" data-none hidden>Everyone matching is already in this department.</p>
          </div>
        @endif
      </div>
      <div class="modal-footer">
        <p class="sp-hint me-auto" data-form-msg aria-live="polite"></p>
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="sp-button sp-go" @if ($pickTeachers->isEmpty()) disabled @endif>Add teachers</button>
      </div>
    </form>
  </div>
</div>

{{-- Subjects --}}
<div class="modal fade sp-dialog" id="dptSubjectsModal" tabindex="-1" aria-labelledby="dptSubjectsTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <form class="modal-content" id="dptSubjectsForm" novalidate>
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="dptSubjectsTitle">Subjects for <span class="dpt-modal-name" data-fill="name">department</span></h2>
          <p>Ticked and greyed subjects are already linked. A subject belongs to one department at a time.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="dpt-picktools">
          <label class="sp-search">
            <i class="bx bx-search" aria-hidden="true"></i>
            <span class="visually-hidden">Search subjects</span>
            <input type="search" class="sp-ctl" data-filter placeholder="Search by name or code" autocomplete="off">
          </label>
          <span class="sp-hint"><span data-picked>0</span> to add</span>
        </div>
        <div class="dpt-pickwrap">
          <div class="dpt-loading" data-loading>Loading subjects…</div>
          <div class="sp-picks" data-list></div>
          <p class="sp-muted" data-none hidden>No subjects match.</p>
        </div>
      </div>
      <div class="modal-footer">
        <p class="sp-hint me-auto" data-form-msg aria-live="polite"></p>
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="sp-button sp-go">Add subjects</button>
      </div>
    </form>
  </div>
</div>

{{-- Head of department --}}
<div class="modal fade sp-dialog" id="dptHodModal" tabindex="-1" aria-labelledby="dptHodTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <form class="modal-content" id="dptHodForm" novalidate>
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="dptHodTitle">Head of <span class="dpt-modal-name" data-fill="name">department</span></h2>
          <p>Choose from this department’s teachers. A teacher can head only one department.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="sp-picks" data-list role="radiogroup" aria-labelledby="dptHodTitle"></div>
      </div>
      <div class="modal-footer">
        <p class="sp-hint me-auto" data-form-msg aria-live="polite"></p>
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="sp-button sp-go">Save</button>
      </div>
    </form>
  </div>
</div>

{{-- Confirm (delete department, remove teacher or subject) --}}
<div class="modal fade sp-dialog" id="dptConfirmModal" tabindex="-1" aria-labelledby="dptConfirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="dptConfirmTitle" data-fill="title">Are you sure?</h2>
          <p data-fill="body"></p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-footer">
        <p class="sp-hint me-auto" data-form-msg aria-live="polite"></p>
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="sp-button sp-danger-solid" data-confirm>Remove</button>
      </div>
    </div>
  </div>
</div>
