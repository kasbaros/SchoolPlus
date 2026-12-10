{{-- One department's details. Used by the list pane and the show page.
     Params: $d (Department with headOfDepartment, teachers, subjects), $headsOf (teacher_id => department name), $onPage (bool) --}}
@php
  $onPage   = $onPage ?? false;
  $hod      = $d->headOfDepartment;
  $members  = $d->teachers;
  $subjects = $d->subjects;
  $memberData = $members->map(fn ($t) => [
    'id'    => $t->id,
    'name'  => trim($t->first_name . ' ' . $t->last_name),
    'pos'   => $t->pivot->position ?: null,
    'heads' => (isset($headsOf[$t->id]) && (int) $d->head_of_department_id !== (int) $t->id) ? $headsOf[$t->id] : null,
  ])->values();
@endphp
<div class="dpt-detail" data-dept
     data-id="{{ $d->id }}"
     data-name="{{ $d->name }}"
     data-code="{{ $d->code }}"
     data-areas="{{ implode(' ', app(\App\Services\departments\DepartmentMatcher::class)->departmentAreas($d)) }}"
     data-description="{{ $d->description }}"
     data-active="{{ $d->is_active ? '1' : '0' }}"
     data-hod="{{ $d->head_of_department_id }}"
     data-members="{{ $memberData->toJson() }}"
     data-subject-ids="{{ $subjects->pluck('id')->toJson() }}"
     data-url-update="{{ route('departments.update', $d) }}"
     data-url-destroy="{{ route('departments.destroy', $d) }}"
     data-url-teachers="{{ route('departments.teachers.add', $d) }}"
     data-url-hod="{{ route('departments.hod.assign', $d) }}"
     data-url-subjects="{{ route('departments.subjects.assign', $d) }}"
     data-url-assignable="{{ route('departments.subjects.assignable', $d) }}">

  @unless ($onPage)
    <div class="sp-detail-top">
      <span class="dpt-badge lg {{ $d->is_active ? '' : 'off' }}" aria-hidden="true">{{ $d->code ?: mb_substr($d->name, 0, 3) }}</span>
      <div class="sp-id">
        <h2>{{ $d->name }}</h2>
        <p>
          {{ $d->code ? $d->code . ' · ' : '' }}{{ $members->count() }} {{ Str::plural('teacher', $members->count()) }} · {{ $subjects->count() }} {{ Str::plural('subject', $subjects->count()) }}
        </p>
      </div>
    </div>
    <div class="sp-acts">
      <a class="sp-button sp-go sp-sm sp-grow" href="{{ route('departments.show', $d) }}">Open page</a>
      <button type="button" class="sp-button sp-quiet sp-sm" data-act="edit"><i class="bx bx-edit-alt" aria-hidden="true"></i> Edit</button>
      <button type="button" class="sp-button sp-danger sp-sm" data-act="delete" aria-label="Delete {{ $d->name }}"><i class="bx bx-trash" aria-hidden="true"></i></button>
    </div>
  @endunless

  @unless ($d->is_active)
    <div class="sp-note">
      <i class="bx bx-pause-circle" aria-hidden="true"></i>
      <div>
        <strong>Inactive</strong>
        <p>This department is switched off. Its teachers and subjects are kept. Edit it to switch it back on.</p>
      </div>
    </div>
  @endunless

  <section class="sp-sect">
    <div class="dpt-sect-head">
      <h3>Head of department</h3>
      @if ($members->isNotEmpty())
        <button type="button" class="dpt-add" data-act="hod">{{ $hod ? 'Change' : 'Choose' }}</button>
      @endif
    </div>
    @if ($hod)
      <div class="dpt-hod">
        @include('content.teachers._avatar', ['teacher' => $hod, 'size' => ''])
        <span>
          <strong>{{ $hod->first_name }} {{ $hod->last_name }}</strong>
          <span class="sub">{{ $hod->email ?: 'No email recorded' }}</span>
        </span>
        <span class="sp-pill hod">Head</span>
      </div>
    @else
      <div class="dpt-hod none">
        <span class="ico"><i class="bx bx-user-x" aria-hidden="true"></i></span>
        <span>
          <strong>No head yet</strong>
          <span class="sub">{{ $members->isEmpty() ? 'Add teachers first, then choose one of them.' : 'Choose one of the department’s teachers.' }}</span>
        </span>
      </div>
    @endif
  </section>

  <section class="sp-sect">
    <div class="dpt-sect-head">
      <h3>Teachers <span class="sp-muted">· {{ $members->count() }}</span></h3>
      <button type="button" class="dpt-add" data-act="teachers"><i class="bx bx-plus" aria-hidden="true"></i> Add</button>
    </div>
    @if ($members->isEmpty())
      <p class="sp-muted">No teachers in this department yet.</p>
    @else
      <ul class="dpt-people">
        @foreach ($members as $t)
          @php $tName = trim($t->first_name . ' ' . $t->last_name); $isHead = (int) $d->head_of_department_id === (int) $t->id; @endphp
          <li>
            @include('content.teachers._avatar', ['teacher' => $t, 'size' => ''])
            <span>
              <strong>{{ $tName }}</strong>
              <span class="sub">{{ $t->pivot->position ?: 'Member' }}@if ($t->subject_specialization) · {{ $t->subject_specialization }}@endif</span>
            </span>
            <span class="end">
              @if ($isHead)<span class="sp-pill hod">Head</span>@endif
              <button type="button" class="dpt-x" data-act="remove-teacher"
                      data-url="{{ route('departments.teachers.remove', [$d, $t]) }}" data-label="{{ $tName }}"
                      aria-label="Remove {{ $tName }} from {{ $d->name }}"><i class="bx bx-x" aria-hidden="true"></i></button>
            </span>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="sp-sect">
    <div class="dpt-sect-head">
      <h3>Subjects <span class="sp-muted">· {{ $subjects->count() }}</span></h3>
      <button type="button" class="dpt-add" data-act="subjects"><i class="bx bx-plus" aria-hidden="true"></i> Add</button>
    </div>
    @if ($subjects->isEmpty())
      <p class="sp-muted">No subjects linked to this department yet.</p>
    @else
      <ul class="dpt-tags">
        @foreach ($subjects as $s)
          <li>
            <span>{{ $s->name }}@if ($s->code)<span class="code">{{ $s->code }}</span>@endif</span>
            <button type="button" class="dpt-x" data-act="remove-subject"
                    data-url="{{ route('departments.subjects.remove', [$d, $s]) }}" data-label="{{ $s->name }}"
                    aria-label="Remove {{ $s->name }} from {{ $d->name }}"><i class="bx bx-x" aria-hidden="true"></i></button>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  @unless ($onPage)
    <section class="sp-sect">
      <h3>About</h3>
      <p class="{{ $d->description ? '' : 'sp-muted' }}" style="margin:0">{{ $d->description ?: 'No description yet.' }}</p>
    </section>
  @endunless
</div>
