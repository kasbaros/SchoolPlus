@php
  use Carbon\Carbon;

  $toDate = function ($v) { if (!$v) return null; try { return $v instanceof Carbon ? $v : Carbon::parse($v); } catch (\Throwable $e) { return null; } };

  $schoolId   = auth()->user()->school_id;
  $countAll   = \App\Models\Teacher::where('school_id', $schoolId)->count();
  $countOn    = \App\Models\Teacher::where('school_id', $schoolId)->active()->count();
  $countOff   = max(0, $countAll - $countOn);
  $viewingOff = request('status') === 'inactive';
  $filtered   = filled(request('search')) || filled(request('department_id'));
  $deptCount  = $departments->count();
  $maleN      = $maleTeachers ?? 0;
  $femaleN    = $femaleTeachers ?? 0;
  $genderSum  = max(1, $maleN + $femaleN);
  $malePct    = round($maleN / $genderSum * 100);
  $femalePct  = 100 - $malePct;

  $qs = fn (array $over) => array_filter(array_merge(request()->except('page'), $over), fn ($v) => $v !== null && $v !== '');
  $teachers->appends(request()->except('page'));
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Teachers')

@section('vendor-style')
@endsection

@section('content')
<div class="sp-page">

  <header class="sp-head">
    <div>
      <p class="sp-eyebrow">Staff</p>
      <h1 class="sp-title">Teachers</h1>
      <p class="sp-lede">Everyone who teaches at your school, their departments and their contact details.</p>
    </div>
    @can('create teachers')
      <div class="sp-head-actions">
        <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#tchAddModal">
          <i class="bx bx-plus" aria-hidden="true"></i> Add teacher
        </button>
      </div>
    @endcan
  </header>

  @if ($countAll > 0)
    <section class="sp-stats" aria-label="Summary">
      <div class="sp-stat">
        <span class="sp-num">{{ number_format($countOn) }}</span>
        <span class="sp-lbl">Active teachers</span>
      </div>
      <div class="sp-stat">
        <span class="sp-num">{{ number_format($countOff) }}</span>
        <span class="sp-lbl">Inactive</span>
      </div>
      <div class="sp-stat">
        <span class="sp-num">{{ $maleN }} <small>·</small> {{ $femaleN }}</span>
        <span class="sp-lbl">Male · female</span>
        <div class="sp-split" role="img" aria-label="{{ $malePct }}% male, {{ $femalePct }}% female">
          <span class="m" style="width: {{ $malePct }}%"></span><span class="f" style="width: {{ $femalePct }}%"></span>
        </div>
      </div>
      <div class="sp-stat">
        <span class="sp-num">{{ $deptCount }}</span>
        <span class="sp-lbl">{{ Str::plural('Department', $deptCount) }}</span>
        @if ($deptCount === 0)
          <a class="sp-key" href="{{ route('departments.index') }}">Set up departments <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
        @endif
      </div>
    </section>

    <form class="sp-filters" method="GET" action="{{ route('teachers.index') }}" role="search">
      @if ($viewingOff)<input type="hidden" name="status" value="inactive">@endif
      <label class="sp-search">
        <i class="bx bx-search" aria-hidden="true"></i>
        <span class="visually-hidden">Search teachers</span>
        <input type="search" class="sp-ctl" name="search" value="{{ request('search') }}" placeholder="Search by name or email" autocomplete="off">
      </label>
      @if ($deptCount > 0)
        <label>
          <span class="visually-hidden">Department</span>
          <select class="sp-ctl" name="department_id" onchange="this.form.submit()">
            <option value="">All departments</option>
            @foreach ($departments as $d)
              <option value="{{ $d->id }}" @selected((string) request('department_id') === (string) $d->id)>{{ $d->name }}</option>
            @endforeach
          </select>
        </label>
      @endif
      <nav class="sp-seg" aria-label="Status">
        <a href="{{ route('teachers.index', $qs(['status' => null])) }}" @if (!$viewingOff) aria-current="page" @endif>Active <span class="n">{{ $countOn }}</span></a>
        <a href="{{ route('teachers.index', $qs(['status' => 'inactive'])) }}" @if ($viewingOff) aria-current="page" @endif>Inactive <span class="n">{{ $countOff }}</span></a>
      </nav>
      @if ($filtered)
        <a class="sp-button sp-plain sp-sm" href="{{ route('teachers.index', $viewingOff ? ['status' => 'inactive'] : []) }}">
          <i class="bx bx-x" aria-hidden="true"></i> Clear
        </a>
      @endif
    </form>
  @endif

  @if ($countAll === 0)
    <div class="sp-empty">
      <div class="ico"><i class="bx bx-chalkboard" aria-hidden="true"></i></div>
      <h2>Add your first teacher</h2>
      <p>Teachers you add here can be placed in departments and assigned to subjects and classes.</p>
      @can('create teachers')
        <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#tchAddModal">
          <i class="bx bx-plus" aria-hidden="true"></i> Add teacher
        </button>
      @endcan
    </div>
  @elseif ($teachers->isEmpty())
    <div class="sp-empty">
      <div class="ico"><i class="bx bx-search-alt" aria-hidden="true"></i></div>
      @if ($filtered)
        <h2>No teachers match</h2>
        <p>Nobody {{ $viewingOff ? 'inactive ' : '' }}matches “{{ request('search') ?: 'that department' }}”. Try another name or clear the filters.</p>
        <a class="sp-button sp-quiet" href="{{ route('teachers.index', $viewingOff ? ['status' => 'inactive'] : []) }}">Clear filters</a>
      @else
        <h2>{{ $viewingOff ? 'No inactive teachers' : 'No active teachers' }}</h2>
        <p>{{ $viewingOff ? 'Teachers you deactivate appear here, with the reason and date.' : 'Every teacher is currently inactive.' }}</p>
        <a class="sp-button sp-quiet" href="{{ route('teachers.index', $viewingOff ? [] : ['status' => 'inactive']) }}">
          {{ $viewingOff ? 'Back to active teachers' : 'See inactive teachers' }}
        </a>
      @endif
    </div>
  @else
    <div class="sp-roster">
      <section aria-labelledby="tchListTitle">
        <h2 id="tchListTitle" class="visually-hidden">{{ $viewingOff ? 'Inactive' : 'Active' }} teachers</h2>
        <ul class="sp-list" id="tchList">
          @foreach ($teachers as $t)
            @php $depts = $t->departments; @endphp
            <li>
              <a class="sp-row" href="{{ route('teachers.show', $t) }}" data-id="{{ $t->id }}">
                @include('content.teachers._avatar', ['teacher' => $t, 'size' => ''])
                <span>
                  <span class="sp-rowname">{{ $t->first_name }} {{ $t->last_name }}</span>
                  <span class="sp-meta">
                    {{ collect([$t->subject_specialization, $t->qualification])->filter()->join(' · ') ?: $t->email }}
                  </span>
                </span>
                <span class="sp-end">
                  @foreach ($depts->take(2) as $d)
                    <span class="sp-chip">{{ $d->name }}</span>
                  @endforeach
                  @if ($depts->count() > 2)<span class="sp-chip">+{{ $depts->count() - 2 }}</span>@endif
                  @if ($t->status !== 'active')<span class="sp-pill off">Inactive</span>@endif
                </span>
              </a>
            </li>
          @endforeach
        </ul>

        @if ($teachers->lastPage() > 1 || $teachers->total() > 0)
          <x-sp.pager :paginator="$teachers" />
        @endif
      </section>

      <aside class="sp-pane" id="tchPane" aria-live="polite" aria-label="Teacher details">
        <div class="sp-pane-empty" id="tchPaneEmpty">Select a teacher to see their details.</div>
        @foreach ($teachers as $t)
          @php
            $dob   = $toDate($t->dob);
            $hired = $toDate($t->hire_date);
            $depts = $t->departments;
            $on    = $t->status === 'active';
          @endphp
          <article data-id="{{ $t->id }}" hidden>
            <div class="sp-detail-top">
              @include('content.teachers._avatar', ['teacher' => $t, 'size' => 'lg'])
              <div class="sp-id">
                <h2>{{ $t->first_name }} {{ $t->last_name }}</h2>
                <p>{{ collect([$t->subject_specialization, $t->qualification])->filter()->join(' · ') ?: 'No specialization recorded' }}</p>
              </div>
            </div>
            <div class="sp-acts">
              <a class="sp-button sp-go sp-sm sp-grow" href="{{ route('teachers.show', $t) }}">View profile</a>
              @can('edit teachers')
                <a class="sp-button sp-quiet sp-sm" href="{{ route('teachers.edit', $t) }}"><i class="bx bx-edit-alt" aria-hidden="true"></i> Edit</a>
              @endcan
              @if ($on)
                @can('deactivate teachers')
                  <button type="button" class="sp-button sp-plain sp-sm" data-bs-toggle="modal" data-bs-target="#tchDeactivateModal"
                          data-action="{{ route('teachers.deactivate', $t) }}" data-name="{{ $t->first_name }} {{ $t->last_name }}">Deactivate</button>
                @endcan
              @endif
              @can('delete teachers')
                <button type="button" class="sp-button sp-danger sp-sm" data-bs-toggle="modal" data-bs-target="#tchDeleteModal"
                        data-action="{{ route('teachers.destroy', $t) }}" data-name="{{ $t->first_name }} {{ $t->last_name }}"
                        aria-label="Delete {{ $t->first_name }} {{ $t->last_name }}"><i class="bx bx-trash" aria-hidden="true"></i></button>
              @endcan
            </div>

            @if (!$on)
              <div class="sp-note">
                <i class="bx bx-pause-circle" aria-hidden="true"></i>
                <div>
                  <strong>Inactive{{ $t->deactivated_at ? ' since ' . $toDate($t->deactivated_at)?->format('j M Y') : '' }}</strong>
                  <p>{{ $t->deactivation_reason ?: 'No reason was recorded.' }}@if ($t->deactivatedBy) <span class="sp-muted">· by {{ $t->deactivatedBy->name }}</span>@endif</p>
                </div>
              </div>
            @endif

            <section class="sp-sect">
              <h3>Contact</h3>
              <dl class="sp-facts">
                <dt>Email</dt><dd><a href="mailto:{{ $t->email }}">{{ $t->email }}</a></dd>
                <dt>Phone</dt><dd>@if ($t->phone_number)<a href="tel:{{ preg_replace('/[^\d+]/', '', $t->phone_number) }}">{{ $t->phone_number }}</a>@else<span class="none">Not recorded</span>@endif</dd>
                <dt>Address</dt><dd>@if ($t->address){{ $t->address }}@else<span class="none">Not recorded</span>@endif</dd>
              </dl>
            </section>

            <section class="sp-sect">
              <h3>Employment</h3>
              <dl class="sp-facts">
                <dt>Hired</dt>
                <dd>@if ($hired){{ $hired->format('j M Y') }} <span class="sub">{{ $hired->diffForHumans(null, true) }}</span>@else<span class="none">Not recorded</span>@endif</dd>
                <dt>Qualification</dt><dd>{{ $t->qualification ?: '—' }}</dd>
                <dt>Main subject</dt><dd>{{ $t->subject_specialization ?: '—' }}</dd>
                @if ($t->also_teaches)<dt>Also teaches</dt><dd>{{ implode(', ', $t->also_teaches) }}</dd>@endif
                <dt>Gender</dt><dd>{{ ucfirst($t->gender ?? '—') }}</dd>
                <dt>Born</dt>
                <dd>@if ($dob){{ $dob->format('j M Y') }} <span class="sub">age {{ $dob->age }}</span>@else<span class="none">Not recorded</span>@endif</dd>
              </dl>
            </section>

            <section class="sp-sect">
              <h3>Departments</h3>
              @if ($depts->isEmpty())
                <p class="sp-muted">Not in any department yet.@can('edit teachers') <a href="{{ route('teachers.edit', $t) }}">Add one</a>@endcan</p>
              @else
                <ul class="sp-depts">
                  @foreach ($depts as $d)
                    <li>
                      <span>
                        <strong>{{ $d->name }}</strong>
                        <span class="sub">{{ $d->pivot->position ?: 'Member' }}@if ($d->pivot->joined_at) · since {{ $toDate($d->pivot->joined_at)?->format('M Y') }}@endif</span>
                      </span>
                      @if ($t->isHeadOf($d))<span class="sp-pill hod">Head</span>
                      @elseif (!$d->pivot->is_active)<span class="sp-pill off">Paused</span>@endif
                    </li>
                  @endforeach
                </ul>
              @endif
            </section>
          </article>
        @endforeach
      </aside>
    </div>
  @endif
</div>

@include('content.teachers._action_modals')

@can('create teachers')
@php $addOpen = old('_form') === 'add'; @endphp
<div class="modal fade sp-dialog" id="tchAddModal" tabindex="-1" aria-labelledby="tchAddTitle" aria-hidden="true" data-reopen="{{ $addOpen ? '1' : '0' }}">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <form class="modal-content" method="POST" action="{{ route('teachers.store') }}" enctype="multipart/form-data" novalidate id="tchAddForm">
      @csrf
      <input type="hidden" name="_form" value="add">
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="tchAddTitle">Add a teacher</h2>
          <p>Only the name, email and gender are required. You can fill in the rest later.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">

        <h4 class="sp-group">Who they are</h4>
        <div class="sp-grid">
          <div class="sp-fld">
            <label for="addFirst">First name <span class="req" aria-hidden="true">*</span></label>
            <input class="sp-ctl" id="addFirst" name="first_name" value="{{ $addOpen ? old('first_name') : '' }}" required maxlength="255" autocomplete="given-name">
          </div>
          <div class="sp-fld">
            <label for="addLast">Last name <span class="req" aria-hidden="true">*</span></label>
            <input class="sp-ctl" id="addLast" name="last_name" value="{{ $addOpen ? old('last_name') : '' }}" required maxlength="255" autocomplete="family-name">
          </div>
          <div class="sp-fld full">
            <span class="lab" id="addGenderLbl">Gender <span class="req" aria-hidden="true">*</span></span>
            <div class="sp-radios" role="radiogroup" aria-labelledby="addGenderLbl">
              @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $v => $l)
                <label><input type="radio" name="gender" value="{{ $v }}" required @checked($addOpen && old('gender') === $v)> {{ $l }}</label>
              @endforeach
            </div>
          </div>
          <div class="sp-fld">
            <label for="addDob">Date of birth <span class="opt">optional</span></label>
            <input type="date" class="sp-ctl" id="addDob" name="dob" value="{{ $addOpen ? old('dob') : '' }}" max="{{ now()->subYears(16)->format('Y-m-d') }}">
          </div>
          <div class="sp-fld">
            <label for="addPhoto">Photo <span class="opt">optional</span></label>
            <input type="file" class="sp-file" id="addPhoto" name="profile_photo" accept="image/jpeg,image/png,image/gif">
            <p class="sp-hint">JPG, PNG or GIF, up to 2 MB.</p>
          </div>
        </div>

        <h4 class="sp-group">Contact</h4>
        <div class="sp-grid">
          <div class="sp-fld">
            <label for="addEmail">Email <span class="req" aria-hidden="true">*</span></label>
            <input type="email" class="sp-ctl" id="addEmail" name="email" value="{{ $addOpen ? old('email') : '' }}" required autocomplete="email" placeholder="name@school.ac.ug">
          </div>
          <div class="sp-fld">
            <label for="addPhone">Phone <span class="opt">optional</span></label>
            <input type="tel" class="sp-ctl" id="addPhone" name="phone_number" value="{{ $addOpen ? old('phone_number') : '' }}" maxlength="20" autocomplete="tel">
          </div>
          <div class="sp-fld full">
            <label for="addAddress">Address <span class="opt">optional</span></label>
            <input class="sp-ctl" id="addAddress" name="address" value="{{ $addOpen ? old('address') : '' }}" autocomplete="street-address">
          </div>
        </div>

        <h4 class="sp-group">Teaching</h4>
        <div class="sp-grid">
          <div class="sp-fld">
            <label for="addQual">Highest qualification <span class="opt">optional</span></label>
            <input class="sp-ctl" id="addQual" name="qualification" value="{{ $addOpen ? old('qualification') : '' }}" list="tchQualList" placeholder="For example: Bachelor's degree">
            <datalist id="tchQualList">
              @foreach (collect($qualifications ?? [])->flatten()->filter()->unique() as $q)<option value="{{ $q }}">@endforeach
            </datalist>
          </div>
          @include('content.teachers._subjects_fields', [
            'px' => 'add',
            'main' => $addOpen ? old('subject_specialization') : '',
            'others' => $addOpen ? (array) old('other_subjects', []) : [],
            'required' => false,
            'mainError' => null,
          ])
          <div class="sp-fld">
            <label for="addHire">Hire date <span class="opt">optional</span></label>
            <input type="date" class="sp-ctl" id="addHire" name="hire_date" value="{{ $addOpen ? old('hire_date') : '' }}" max="{{ now()->format('Y-m-d') }}">
          </div>
        </div>

        <h4 class="sp-group">Departments</h4>
        @if ($departments->isEmpty())
          <p class="sp-muted">Your school has no departments yet. You can add this teacher to one later from <a href="{{ route('departments.index') }}">Departments</a>.</p>
        @else
          @php $oldDepts = $addOpen ? array_map('strval', (array) old('department_ids', [])) : []; @endphp
          <div class="sp-picks">
            @foreach ($departments as $d)
              @php $picked = in_array((string) $d->id, $oldDepts, true); @endphp
              <div class="sp-pick">
                <label class="sp-pick-head">
                  <input type="checkbox" name="department_ids[]" value="{{ $d->id }}" @checked($picked) data-pick>
                  <span>{{ $d->name }}</span>
                </label>
                <div class="sp-pick-body" @unless ($picked) hidden @endunless>
                  <input type="hidden" name="department_details[{{ $d->id }}][is_active]" value="1" @unless ($picked) disabled @endunless>
                  <div class="sp-fld">
                    <label for="addPos{{ $d->id }}">Position</label>
                    <input class="sp-ctl" id="addPos{{ $d->id }}" name="department_details[{{ $d->id }}][position]" placeholder="Member" @unless ($picked) disabled @endunless
                           value="{{ $addOpen ? old('department_details.' . $d->id . '.position') : '' }}">
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
      <div class="modal-footer">
        <p class="sp-hint me-auto" data-form-msg aria-live="polite"></p>
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="sp-button sp-go">Add teacher</button>
      </div>
    </form>
  </div>
</div>
@endcan
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  /* ---- Roster: master / detail ---- */
  var list = document.getElementById('tchList');
  var pane = document.getElementById('tchPane');
  var wide = window.matchMedia('(min-width: 992px)');

  function select(id, focus) {
    if (!pane) return;
    var found = false;
    pane.querySelectorAll('article').forEach(function (a) { var on = a.dataset.id === id; a.hidden = !on; found = found || on; });
    document.getElementById('tchPaneEmpty').hidden = found;
    list.querySelectorAll('.sp-row').forEach(function (r) {
      if (r.dataset.id === id) { r.setAttribute('aria-current', 'true'); if (focus) r.focus(); }
      else r.removeAttribute('aria-current');
    });
  }

  if (list && pane) {
    var first = list.querySelector('.sp-row');
    if (wide.matches && first) select(first.dataset.id, false);

    list.addEventListener('click', function (e) {
      var row = e.target.closest('.sp-row');
      if (!row || !wide.matches || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return; // narrow screens and new-tab clicks open the profile
      e.preventDefault();
      select(row.dataset.id, false);
    });

    list.addEventListener('keydown', function (e) {
      if (!wide.matches || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp')) return;
      var rows = Array.prototype.slice.call(list.querySelectorAll('.sp-row'));
      var i = rows.indexOf(document.activeElement);
      if (i < 0) return;
      e.preventDefault();
      var next = rows[Math.min(rows.length - 1, Math.max(0, i + (e.key === 'ArrowDown' ? 1 : -1)))];
      select(next.dataset.id, true);
    });
  }

  /* ---- Add teacher modal ---- */
  var addModal = document.getElementById('tchAddModal');
  if (!addModal) return;
  document.body.appendChild(addModal);
  var form = document.getElementById('tchAddForm');

  form.querySelectorAll('[data-pick]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      var body = cb.closest('.sp-pick').querySelector('.sp-pick-body');
      body.hidden = !cb.checked;
      body.querySelectorAll('input').forEach(function (i) { i.disabled = !cb.checked; });
      if (cb.checked) { var p = body.querySelector('input:not([type=hidden])'); if (p) p.focus(); }
    });
  });

  function mark(el, bad) {
    el.classList.toggle('is-bad', bad);
    el.setAttribute('aria-invalid', bad ? 'true' : 'false');
  }
  form.querySelectorAll('.sp-ctl').forEach(function (el) {
    el.addEventListener('input', function () { if (el.classList.contains('is-bad')) mark(el, !el.checkValidity()); });
  });

  form.addEventListener('submit', function (e) {
    var bad = [];
    form.querySelectorAll('.sp-ctl[required]').forEach(function (el) { var b = !el.checkValidity(); mark(el, b); if (b) bad.push(el); });
    var genderPicked = form.querySelector('input[name="gender"]:checked');
    var photo = document.getElementById('addPhoto');
    var big = photo.files[0] && photo.files[0].size > 2 * 1024 * 1024;
    var msg = form.querySelector('[data-form-msg]');
    if (bad.length || !genderPicked || big) {
      e.preventDefault();
      msg.textContent = big ? 'That photo is over 2 MB. Choose a smaller one.' : !genderPicked && !bad.length ? 'Choose a gender to continue.' : 'Fill in the highlighted fields.';
      msg.style.color = 'var(--tk-bad)';
      (bad[0] || (!genderPicked && form.querySelector('input[name="gender"]')) || photo).focus();
      return;
    }
    var btn = form.querySelector('[type="submit"]');
    btn.disabled = true; btn.textContent = 'Adding…';
  });

  addModal.addEventListener('shown.bs.modal', function () { document.getElementById('addFirst').focus(); });
  if (addModal.dataset.reopen === '1') bootstrap.Modal.getOrCreateInstance(addModal).show();
});
</script>
@endsection
