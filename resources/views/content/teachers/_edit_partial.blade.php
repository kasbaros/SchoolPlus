@php
  use Carbon\Carbon;

  $toDate = function ($v) { if (!$v) return null; try { return $v instanceof Carbon ? $v : Carbon::parse($v); } catch (\Throwable $e) { return null; } };

  $name     = trim($teacher->first_name . ' ' . $teacher->last_name);
  $allDepts = \App\Models\Department::where('school_id', auth()->user()->school_id)->orderBy('name')->get();
  $mine     = $teacher->departments->keyBy('id');
  $hasOld   = session()->hasOldInput();
  $pickedIds = $hasOld ? array_map('strval', (array) old('department_ids', [])) : $mine->keys()->map(fn ($k) => (string) $k)->all();

  $val = fn ($field, $current) => $hasOld ? old($field) : $current;
  $dobVal  = $val('dob', optional($toDate($teacher->dob))->format('Y-m-d'));
  $hireVal = $val('hire_date', optional($toDate($teacher->hire_date))->format('Y-m-d'));
  $genderVal = $val('gender', $teacher->gender);

  $err = fn ($f) => $errors->has($f) ? 'is-bad' : '';
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Edit ' . $name . ' · Teachers')

@section('vendor-style')
@endsection

@section('content')
<div class="sp-page">

  <a class="sp-back" href="{{ route('teachers.show', $teacher) }}">
    <i class="bx bx-left-arrow-alt" aria-hidden="true"></i> Back to {{ $teacher->first_name }}’s profile
  </a>

  <header class="sp-head">
    <div>
      <p class="sp-eyebrow">Edit teacher</p>
      <h1 class="sp-title">{{ $name }}</h1>
      <p class="sp-lede">Fields marked <span class="req">*</span> are required to save. Changes apply as soon as you save.</p>
    </div>
  </header>

  @if ($errors->any())
    <div class="sp-inline-alert" role="alert" id="tchErrSummary" tabindex="-1">
      <i class="bx bx-error-circle" aria-hidden="true"></i>
      <span>{{ $errors->count() === 1 ? 'One field needs attention' : $errors->count() . ' fields need attention' }} before this can be saved.</span>
    </div>
  @endif

  <form method="POST" action="{{ route('teachers.update', $teacher) }}" enctype="multipart/form-data" novalidate id="tchEditForm">
    @csrf
    @method('PUT')

    <div class="sp-cols">
      <div class="sp-stack">
        <section class="sp-box" aria-labelledby="edWhoH">
          <header><h2 id="edWhoH">Who they are</h2></header>
          <div class="sp-box-body">
            <div class="sp-file sp-photo">
              <span id="edPhotoPreview">@include('content.teachers._avatar', ['teacher' => $teacher, 'size' => 'lg'])</span>
              <div>
                <label for="edPhoto" class="lab">Photo</label>
                <input type="file" id="edPhoto" name="profile_photo" accept="image/jpeg,image/png,image/gif" aria-describedby="edPhotoHint">
                <p class="sp-hint" id="edPhotoHint">JPG, PNG or GIF, up to 2 MB. Leave empty to keep the current photo.</p>
                @error('profile_photo')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
            </div>

            <div class="sp-grid">
              <div class="sp-fld">
                <label for="edFirst">First name <span class="req" aria-hidden="true">*</span></label>
                <input class="sp-ctl {{ $err('first_name') }}" id="edFirst" name="first_name" value="{{ $val('first_name', $teacher->first_name) }}" required maxlength="255" autocomplete="given-name" @error('first_name') aria-invalid="true" @enderror>
                @error('first_name')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
              <div class="sp-fld">
                <label for="edLast">Last name <span class="req" aria-hidden="true">*</span></label>
                <input class="sp-ctl {{ $err('last_name') }}" id="edLast" name="last_name" value="{{ $val('last_name', $teacher->last_name) }}" required maxlength="255" autocomplete="family-name" @error('last_name') aria-invalid="true" @enderror>
                @error('last_name')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
              <div class="sp-fld full">
                <span class="lab" id="edGenderLbl">Gender <span class="req" aria-hidden="true">*</span></span>
                <div class="sp-radios" role="radiogroup" aria-labelledby="edGenderLbl">
                  @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $v => $l)
                    <label><input type="radio" name="gender" value="{{ $v }}" required @checked($genderVal === $v)> {{ $l }}</label>
                  @endforeach
                </div>
                @error('gender')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
              <div class="sp-fld">
                <label for="edDob">Date of birth <span class="req" aria-hidden="true">*</span></label>
                <input type="date" class="sp-ctl {{ $err('dob') }}" id="edDob" name="dob" value="{{ $dobVal }}" required max="{{ now()->subYears(16)->format('Y-m-d') }}" @error('dob') aria-invalid="true" @enderror>
                @error('dob')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
            </div>
          </div>
        </section>

        <section class="sp-box" aria-labelledby="edContactH">
          <header><h2 id="edContactH">Contact</h2></header>
          <div class="sp-box-body">
            <div class="sp-grid">
              <div class="sp-fld full">
                <label for="edEmail">Email <span class="req" aria-hidden="true">*</span></label>
                <input type="email" class="sp-ctl {{ $err('email') }}" id="edEmail" name="email" value="{{ $val('email', $teacher->email) }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror>
                @error('email')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
              <div class="sp-fld full">
                <label for="edPhone">Phone <span class="opt">optional</span></label>
                <input type="tel" class="sp-ctl {{ $err('phone_number') }}" id="edPhone" name="phone_number" value="{{ $val('phone_number', $teacher->phone_number) }}" maxlength="20" autocomplete="tel">
                @error('phone_number')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
              <div class="sp-fld full">
                <label for="edAddress">Address <span class="opt">optional</span></label>
                <textarea class="sp-ctl" id="edAddress" name="address" rows="2" autocomplete="street-address">{{ $val('address', $teacher->address) }}</textarea>
              </div>
            </div>
          </div>
        </section>
      </div>

      <div class="sp-stack">
        <section class="sp-box" aria-labelledby="edJobH">
          <header><h2 id="edJobH">Teaching</h2></header>
          <div class="sp-box-body">
            <div class="sp-grid">
              <div class="sp-fld full">
                <label for="edQual">Highest qualification <span class="req" aria-hidden="true">*</span></label>
                <input class="sp-ctl {{ $err('qualification') }}" id="edQual" name="qualification" value="{{ $val('qualification', $teacher->qualification) }}" required maxlength="255" placeholder="For example: Bachelor's degree" @error('qualification') aria-invalid="true" @enderror>
                @error('qualification')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
              <div class="sp-fld full">
                <label for="edSpec">Main subject <span class="req" aria-hidden="true">*</span></label>
                <input class="sp-ctl {{ $err('subject_specialization') }}" id="edSpec" name="subject_specialization" value="{{ $val('subject_specialization', $teacher->subject_specialization) }}" required maxlength="255" placeholder="For example: Mathematics" @error('subject_specialization') aria-invalid="true" @enderror>
                @error('subject_specialization')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
              <div class="sp-fld">
                <label for="edHire">Hire date <span class="req" aria-hidden="true">*</span></label>
                <input type="date" class="sp-ctl {{ $err('hire_date') }}" id="edHire" name="hire_date" value="{{ $hireVal }}" required max="{{ now()->format('Y-m-d') }}" @error('hire_date') aria-invalid="true" @enderror>
                @error('hire_date')<p class="sp-err">{{ $message }}</p>@enderror
              </div>
            </div>
          </div>
        </section>

        <section class="sp-box" aria-labelledby="edDeptH" id="departments">
          <header>
            <div>
              <h2 id="edDeptH">Departments</h2>
              <p>Tick each department {{ $teacher->first_name }} belongs to. Unticking removes them from it.</p>
            </div>
          </header>
          <div class="sp-box-body">
            @if ($allDepts->isEmpty())
              <p class="sp-muted">Your school has no departments yet. Create them in <a href="{{ route('departments.index') }}">Departments</a>, then come back to place {{ $teacher->first_name }}.</p>
            @else
              <div class="sp-picks">
                @foreach ($allDepts as $d)
                  @php
                    $id = (string) $d->id;
                    $picked = in_array($id, $pickedIds, true);
                    $piv = optional($mine->get($d->id))->pivot;
                    $pos = $hasOld ? old("position.$id") : optional($piv)->position;
                    $joined = $hasOld ? old("joined_at.$id") : optional($toDate(optional($piv)->joined_at))->format('Y-m-d');
                    $active = $hasOld ? (bool) old("is_active.$id") : ($piv ? (bool) $piv->is_active : true);
                  @endphp
                  <div class="sp-pick">
                    <label class="sp-pick-head">
                      <input type="checkbox" name="department_ids[]" value="{{ $d->id }}" @checked($picked) data-pick>
                      <span>{{ $d->name }}</span>
                      @if ($teacher->isHeadOf($d))<span class="sub">Head of department</span>@endif
                    </label>
                    <div class="sp-pick-body" @unless ($picked) hidden @endunless>
                      <div class="sp-fld">
                        <label for="edPos{{ $id }}">Position</label>
                        <input class="sp-ctl" id="edPos{{ $id }}" name="position[{{ $id }}]" value="{{ $pos }}" placeholder="Member" @unless ($picked) disabled @endunless>
                      </div>
                      <div class="sp-fld">
                        <label for="edJoin{{ $id }}">Joined</label>
                        <input type="date" class="sp-ctl" id="edJoin{{ $id }}" name="joined_at[{{ $id }}]" value="{{ $joined }}" max="{{ now()->format('Y-m-d') }}" @unless ($picked) disabled @endunless>
                      </div>
                      <label class="sp-check">
                        <input type="checkbox" name="is_active[{{ $id }}]" value="1" @checked($active) @unless ($picked) disabled @endunless> Active
                      </label>
                    </div>
                  </div>
                @endforeach
              </div>
            @endif
          </div>
        </section>
      </div>
    </div>

    <div class="sp-formbar">
      <p class="sp-hint" data-form-msg aria-live="polite">Nothing changed yet.</p>
      <a class="sp-button sp-plain" href="{{ route('teachers.show', $teacher) }}">Cancel</a>
      <button type="submit" class="sp-button sp-go"><i class="bx bx-check" aria-hidden="true"></i> Save changes</button>
    </div>
  </form>
</div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('tchEditForm');
  if (!form) return;
  var msg = form.querySelector('[data-form-msg]');
  var dirty = {{ $hasOld ? 'true' : 'false' }};
  var submitting = false;

  var summary = document.getElementById('tchErrSummary');
  if (summary) { var firstBad = form.querySelector('.is-bad'); (firstBad || summary).focus(); }

  function setDirty() {
    if (dirty) return;
    dirty = true;
    msg.textContent = 'You have unsaved changes.';
    msg.style.color = 'var(--tk-warn)';
  }
  if (dirty) { dirty = false; setDirty(); }
  form.addEventListener('input', setDirty);
  form.addEventListener('change', setDirty);

  form.querySelectorAll('[data-pick]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      var body = cb.closest('.sp-pick').querySelector('.sp-pick-body');
      body.hidden = !cb.checked;
      body.querySelectorAll('input').forEach(function (i) { i.disabled = !cb.checked; });
      if (cb.checked) body.querySelector('input').focus();
    });
  });

  var photo = document.getElementById('edPhoto');
  var preview = document.getElementById('edPhotoPreview');
  var original = preview.innerHTML;
  photo.addEventListener('change', function () {
    var f = photo.files[0];
    if (!f) { preview.innerHTML = original; return; }
    var img = document.createElement('img');
    img.alt = '';
    img.src = URL.createObjectURL(f);
    var span = document.createElement('span');
    span.className = 'sp-ava lg';
    span.appendChild(img);
    preview.replaceChildren(span);
  });

  function mark(el, bad) { el.classList.toggle('is-bad', bad); el.setAttribute('aria-invalid', bad ? 'true' : 'false'); }
  form.querySelectorAll('.sp-ctl').forEach(function (el) {
    el.addEventListener('input', function () { if (el.classList.contains('is-bad')) mark(el, !el.checkValidity()); });
  });

  form.addEventListener('submit', function (e) {
    var bad = [];
    form.querySelectorAll('.sp-ctl[required]').forEach(function (el) { var b = !el.checkValidity(); mark(el, b); if (b) bad.push(el); });
    var genderPicked = form.querySelector('input[name="gender"]:checked');
    var big = photo.files[0] && photo.files[0].size > 2 * 1024 * 1024;
    if (bad.length || !genderPicked || big) {
      e.preventDefault();
      msg.textContent = big ? 'That photo is over 2 MB. Choose a smaller one.' : bad.length ? 'Fill in the highlighted fields.' : 'Choose a gender to continue.';
      msg.style.color = 'var(--tk-bad)';
      (bad[0] || (big ? photo : form.querySelector('input[name="gender"]'))).focus();
      return;
    }
    submitting = true;
    var btn = form.querySelector('[type="submit"]');
    btn.disabled = true; btn.textContent = 'Saving…';
  });

  window.addEventListener('beforeunload', function (e) { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });
});
</script>
@endsection
