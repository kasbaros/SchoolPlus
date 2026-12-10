@php
  use Carbon\Carbon;

  $toDate = function ($v) { if (!$v) return null; try { return $v instanceof Carbon ? $v : Carbon::parse($v); } catch (\Throwable $e) { return null; } };

  $name    = trim($teacher->first_name . ' ' . $teacher->last_name);
  $on      = $teacher->status === 'active';
  $dob     = $toDate($teacher->dob);
  $hired   = $toDate($teacher->hire_date);
  $offAt   = $toDate($teacher->deactivated_at);
  $depts   = $teacher->departments;

  // The subject_teacher table is not present on every install, so a missing table must not break the profile.
  try { $subjects = $teacher->activeSubjects()->get(); $subjectsOk = true; }
  catch (\Throwable $e) { $subjects = collect(); $subjectsOk = false; }
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', $name . ' · Teachers')

@section('vendor-style')
@endsection

@section('content')
<div class="sp-page">

  <a class="sp-back" href="{{ url()->previous() !== url()->current() && str_contains(url()->previous(), '/teachers') ? url()->previous() : route('teachers.index') }}">
    <i class="bx bx-left-arrow-alt" aria-hidden="true"></i> All teachers
  </a>

  <header class="sp-hero">
    @include('content.teachers._avatar', ['teacher' => $teacher, 'size' => 'xl'])
    <div class="sp-hero-id">
      <h1 class="sp-title">{{ $name }}</h1>
      <p class="sp-lede">{{ collect([$teacher->subject_specialization, $teacher->qualification])->filter()->join(' · ') ?: 'No specialization recorded yet' }}</p>
      <div class="sp-hero-tags">
        <span class="sp-pill {{ $on ? 'on' : 'off' }}">{{ $on ? 'Active' : 'Inactive' }}</span>
        @foreach ($depts as $d)
          <span class="sp-chip">{{ $d->name }}@if ($teacher->isHeadOf($d)) · Head @endif</span>
        @endforeach
      </div>
    </div>
    <div class="sp-acts">
      @can('edit teachers')
        <a class="sp-button sp-go" href="{{ route('teachers.edit', $teacher) }}"><i class="bx bx-edit-alt" aria-hidden="true"></i> Edit details</a>
      @endcan
      @if ($on)
        @can('deactivate teachers')
          <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#tchDeactivateModal"
                  data-action="{{ route('teachers.deactivate', $teacher) }}" data-name="{{ $name }}">Deactivate</button>
        @endcan
      @endif
      @can('delete teachers')
        <button type="button" class="sp-button sp-danger" data-bs-toggle="modal" data-bs-target="#tchDeleteModal"
                data-action="{{ route('teachers.destroy', $teacher) }}" data-name="{{ $name }}">
          <i class="bx bx-trash" aria-hidden="true"></i> Delete
        </button>
      @endcan
    </div>
  </header>

  @unless ($on)
    <div class="sp-note">
      <i class="bx bx-pause-circle" aria-hidden="true"></i>
      <div>
        <strong>Inactive{{ $offAt ? ' since ' . $offAt->format('j M Y') : '' }}@if ($teacher->deactivatedBy) · by {{ $teacher->deactivatedBy->name }}@endif</strong>
        <p>{{ $teacher->deactivation_reason ?: 'No reason was recorded.' }}</p>
      </div>
    </div>
  @endunless

  <div class="sp-cols">
    <div class="sp-stack">
      <section class="sp-box" aria-labelledby="tchContactH">
        <header><h2 id="tchContactH">Contact</h2></header>
        <div class="sp-box-body">
          <dl class="sp-facts">
            <dt>Email</dt><dd><a href="mailto:{{ $teacher->email }}">{{ $teacher->email }}</a></dd>
            <dt>Phone</dt><dd>@if ($teacher->phone_number)<a href="tel:{{ preg_replace('/[^\d+]/', '', $teacher->phone_number) }}">{{ $teacher->phone_number }}</a>@else<span class="none">Not recorded</span>@endif</dd>
            <dt>Address</dt><dd>@if ($teacher->address){{ $teacher->address }}@else<span class="none">Not recorded</span>@endif</dd>
          </dl>
        </div>
      </section>

      <section class="sp-box" aria-labelledby="tchPersonalH">
        <header><h2 id="tchPersonalH">Personal</h2></header>
        <div class="sp-box-body">
          <dl class="sp-facts">
            <dt>Gender</dt><dd>{{ $teacher->gender ? ucfirst($teacher->gender) : '—' }}</dd>
            <dt>Born</dt><dd>@if ($dob){{ $dob->format('j F Y') }} <span class="sub">age {{ $dob->age }}</span>@else<span class="none">Not recorded</span>@endif</dd>
          </dl>
        </div>
      </section>

      <section class="sp-box" aria-labelledby="tchJobH">
        <header><h2 id="tchJobH">Employment</h2></header>
        <div class="sp-box-body">
          <dl class="sp-facts">
            <dt>Hired</dt><dd>@if ($hired){{ $hired->format('j F Y') }} <span class="sub">{{ $hired->diffForHumans(null, true) }} ago</span>@else<span class="none">Not recorded</span>@endif</dd>
            <dt>Qualification</dt><dd>{{ $teacher->qualification ?: '—' }}</dd>
            <dt>Main subject</dt><dd>{{ $teacher->subject_specialization ?: '—' }}</dd>
            <dt>Also teaches</dt><dd>@if ($teacher->also_teaches){{ implode(', ', $teacher->also_teaches) }}@else<span class="none">Nothing else recorded</span>@endif</dd>
            <dt>On record since</dt><dd>{{ optional($teacher->created_at)->format('j M Y') ?: '—' }}</dd>
          </dl>
        </div>
      </section>
    </div>

    <div class="sp-stack">
      <section class="sp-box" aria-labelledby="tchDeptH">
        <header><h2 id="tchDeptH">Departments <span class="sp-count">{{ $depts->count() }}</span></h2></header>
        <div class="sp-box-body">
          @if ($depts->isEmpty())
            <p class="sp-muted">{{ $teacher->first_name }} is not in any department yet.
              @can('edit teachers')<a href="{{ route('teachers.edit', $teacher) }}#departments">Add to a department</a>@endcan
            </p>
          @else
            <ul class="sp-depts">
              @foreach ($depts as $d)
                <li>
                  <span>
                    <strong>{{ $d->name }}</strong>
                    <span class="sub">{{ $d->pivot->position ?: 'Member' }}@if ($d->pivot->joined_at) · joined {{ $toDate($d->pivot->joined_at)?->format('j M Y') }}@endif</span>
                  </span>
                  @if ($teacher->isHeadOf($d))<span class="sp-pill hod">Head of department</span>
                  @elseif (!$d->pivot->is_active)<span class="sp-pill off">Paused</span>@endif
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      </section>

      <section class="sp-box" aria-labelledby="tchSubjH">
        <header><h2 id="tchSubjH">Subjects taught <span class="sp-count">{{ $subjects->count() }}</span></h2></header>
        <div class="sp-box-body">
          @if (!$subjectsOk)
            <p class="sp-muted">Subject assignments are not set up for this school yet.</p>
          @elseif ($subjects->isEmpty())
            <p class="sp-muted">No subjects are assigned to {{ $teacher->first_name }} yet.</p>
          @else
            <ul class="sp-depts">
              @foreach ($subjects as $s)
                <li>
                  <span>
                    <strong>{{ $s->name }}</strong>
                    <span class="sub">{{ collect([$s->code, $s->pivot->role ? ucfirst($s->pivot->role) : null, $s->pivot->academic_year])->filter()->join(' · ') }}</span>
                  </span>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      </section>
    </div>
  </div>
</div>

@include('content.teachers._action_modals')
@endsection
