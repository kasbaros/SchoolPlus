@php
  // The controller filters teachers by status = 1, but status is stored as 'active', so fall back here (UI-only fix).
  $pickTeachers = ($allTeachers ?? collect())->isNotEmpty()
    ? $allTeachers
    : \App\Models\Teacher::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();
  $headsOf = \App\Models\Department::whereNotNull('head_of_department_id')->pluck('name', 'head_of_department_id');
  $d = $department;
  $nT = $d->teachers->count();
  $nS = $d->subjects->count();
@endphp

@extends('layouts/contentNavbarLayout')

@section('title', $d->name . ' · Departments')

@section('vendor-style')
  @include('content.departments._styles')
  <style>
    .dpt-page { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; max-width: 860px; }
    .dpt-page-top { display: flex; gap: 1rem; align-items: center; }
    .dpt-page-top .sp-title { margin: 0; }
    .dpt-page-about { margin: 0; color: var(--tk-ink-2); max-width: 65ch; }
    .dpt-back { display: inline-flex; align-items: center; gap: .25rem; color: var(--tk-ink-2); font-weight: 600; font-size: .8125rem; text-decoration: none; margin-bottom: .75rem; }
    .dpt-back:hover { color: var(--tk-ink); }
    .dpt-card { background: var(--tk-raised); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); padding: 1.25rem; }
    @media (max-width: 575.98px) { .dpt-card { padding: 1rem; } .dpt-page-top .dpt-badge.lg { width: 44px; height: 44px; } }
  </style>
@endsection

@section('content')
<div class="sp-page">
  <div data-flash-slot></div>

  <a class="dpt-back" href="{{ route('departments.index', ['d' => $d->id]) }}"><i class="bx bx-chevron-left" aria-hidden="true"></i> Departments</a>

  <header class="sp-head" data-dept-head>
    <div class="dpt-page-top">
      <span class="dpt-badge lg {{ $d->is_active ? '' : 'off' }}" aria-hidden="true">{{ $d->code ?: mb_substr($d->name, 0, 3) }}</span>
      <div>
        <h1 class="sp-title">{{ $d->name }}</h1>
        <p class="sp-lede" style="margin:.15rem 0 0">
          {{ $d->code ? $d->code . ' · ' : '' }}{{ $nT }} {{ Str::plural('teacher', $nT) }} · {{ $nS }} {{ Str::plural('subject', $nS) }}
          @unless ($d->is_active) · <span class="sp-pill off">Inactive</span>@endunless
        </p>
      </div>
    </div>
    <div class="sp-head-actions">
      <button type="button" class="sp-button sp-quiet" data-act="edit" data-for="{{ $d->id }}"><i class="bx bx-edit-alt" aria-hidden="true"></i> Edit</button>
      <button type="button" class="sp-button sp-danger" data-act="delete" data-for="{{ $d->id }}" aria-label="Delete {{ $d->name }}"><i class="bx bx-trash" aria-hidden="true"></i> Delete</button>
    </div>
  </header>

  <div class="dpt-page">
    @if ($d->description)
      <p class="dpt-page-about">{{ $d->description }}</p>
    @endif
    <div class="dpt-card">
      @include('content.departments._detail', ['d' => $d, 'headsOf' => $headsOf, 'onPage' => true])
    </div>
  </div>
</div>

@include('content.departments._modals', ['pickTeachers' => $pickTeachers, 'commonDepartments' => []])
@endsection

@section('page-script')
@include('content.departments._script', ['afterDelete' => route('departments.index')])
@endsection
