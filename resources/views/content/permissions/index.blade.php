@extends('layouts/contentNavbarLayout')
@section('title', 'Permissions')

@section('vendor-style')
  @include('content.roles._access-styles')
  <style>
    .pm-toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 14px 20px; border-bottom: 1px solid var(--acc-border); }
    .pm-toolbar .acc-search { flex: 1 1 240px; }
    .pm-toolbar .acc-select { width: auto; min-width: 150px; flex: 0 0 auto; }
    .pm-toolbar-end { margin-left: auto; display: flex; gap: 8px; align-items: center; }

    .pm-seg { display: inline-flex; padding: 3px; gap: 2px; background: var(--acc-surface-3); border-radius: var(--acc-r-sm); }
    .pm-seg a { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; min-height: 32px; font-size: .8125rem; font-weight: 600; color: var(--acc-text-3); text-decoration: none; border-radius: 6px; transition: background-color .15s ease, color .15s ease; }
    .pm-seg a:hover { color: var(--acc-text); }
    .pm-seg a[aria-current="true"] { background: var(--acc-surface); color: var(--acc-text); box-shadow: var(--acc-shadow); }

    .pm-results { transition: opacity .15s ease; }
    .pm-results[aria-busy="true"] { opacity: .5; pointer-events: none; }

    .pm-name { display: flex; align-items: center; gap: 8px; }
    .pm-resource { font-weight: 600; color: var(--acc-text); }
    .pm-key { display: block; margin-top: 4px; font-size: .75rem; color: var(--acc-text-3); background: none; padding: 0; }
    .pm-none { font-size: .8125rem; color: var(--acc-text-3); }

    .pm-verb { display: inline-block; min-width: 58px; padding: 2px 8px; font-size: .6875rem; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; text-align: center; border-radius: 6px; background: var(--acc-surface-3); color: var(--acc-text-2); }
    .pm-verb-view { background: var(--acc-primary-soft); color: var(--acc-primary); }
    .pm-verb-create, .pm-verb-upload { background: var(--acc-success-soft); color: var(--acc-success); }
    .pm-verb-edit, .pm-verb-update, .pm-verb-manage { background: var(--acc-warning-soft); color: var(--acc-warning); }
    .pm-verb-delete { background: var(--acc-danger-soft); color: var(--acc-danger); }

    .pm-areas { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; padding: 20px; }
    .pm-area { border: 1px solid var(--acc-border); border-radius: var(--acc-r-md); background: var(--acc-surface); }
    .pm-area-head { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; padding: 12px 16px; border-bottom: 1px solid var(--acc-border); }
    .pm-area-title { font-size: .9375rem; font-weight: 600; color: var(--acc-text); margin: 0; }
    .pm-area-meta { font-size: .75rem; color: var(--acc-text-3); white-space: nowrap; }
    .pm-area-list { list-style: none; margin: 0; padding: 6px 0; }
    .pm-area-list li { display: flex; align-items: center; gap: 10px; padding: 7px 16px; font-size: .8125rem; }
    .pm-area-roles { color: var(--acc-text-2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }

    .pm-note { display: flex; gap: 12px; align-items: flex-start; padding: 14px 18px; margin-bottom: 20px; border-radius: var(--acc-r-md); background: var(--acc-primary-soft); color: var(--acc-text-2); font-size: .875rem; line-height: 1.55; }
    .pm-note i { color: var(--acc-primary); font-size: 1.2rem; margin-top: 1px; }
    .pm-note a { color: var(--acc-primary); font-weight: 600; }

    @media (max-width: 575.98px) {
      .pm-toolbar .acc-select { flex: 1 1 140px; }
      .pm-toolbar-end { margin-left: 0; width: 100%; justify-content: space-between; }
      .pm-key { display: none; }
    }
  </style>
@endsection

@php
  $view = request('view') === 'grid' ? 'grid' : 'table';
  $filtered = request()->filled('search') || request()->filled('role') || request()->filled('status');
@endphp

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y sp-page acc-hub">

    <a href="{{ route('roles.index') }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> Roles</a>
    <x-sp.page-header eyebrow="Access" title="Permissions" lede="Every action the system can allow, and which of your roles allow it. People get these through their roles, never one by one.">
      <x-slot:actions>
        <a href="{{ route('roles.index') }}" class="sp-button sp-go">
          <i class="bx bx-shield-quarter" aria-hidden="true"></i> Manage roles
        </a>
      </x-slot:actions>
    </x-sp.page-header>

    <div class="acc-summary" role="list">
      <div class="acc-summary-item" role="listitem">
        <div class="acc-summary-value">{{ $totalPermissions }}</div>
        <div class="acc-summary-label">Permissions available</div>
      </div>
      <div class="acc-summary-item" role="listitem">
        <div class="acc-summary-value">{{ $assignedCount }}</div>
        <div class="acc-summary-label">In use by your roles</div>
      </div>
      <div class="acc-summary-item" role="listitem">
        <div class="acc-summary-value {{ $unassignedCount ? 'warn' : '' }}">{{ $unassignedCount }}</div>
        <div class="acc-summary-label">Not in any role</div>
      </div>
      <div class="acc-summary-item" role="listitem">
        <div class="acc-summary-value">{{ $uniqueRolesWithPermissions }}</div>
        <div class="acc-summary-label">Roles with permissions</div>
      </div>
    </div>

    @if($allRoles->isEmpty())
      <div class="pm-note">
        <i class="bx bx-info-circle" aria-hidden="true"></i>
        <div>Your school has no roles yet, so nobody can use these permissions.
          <a href="{{ route('roles.index') }}">Create a role</a> and pick what it can do.</div>
      </div>
    @elseif($unassignedCount)
      <div class="pm-note">
        <i class="bx bx-info-circle" aria-hidden="true"></i>
        <div>{{ $unassignedCount }} {{ Str::plural('permission', $unassignedCount) }} {{ $unassignedCount === 1 ? 'is' : 'are' }} not in any role, so nobody at your school can do {{ $unassignedCount === 1 ? 'it' : 'them' }}.
          That is fine if it's on purpose. To change it, <a href="{{ route('roles.index') }}">edit a role</a>.</div>
      </div>
    @endif

    <div class="acc-card">
      <form method="GET" action="{{ route('permissions.index') }}" class="pm-toolbar" id="pmFilters" role="search">
        <input type="hidden" name="view" value="{{ $view }}" data-pm-view-input>
        <div class="acc-search">
          <i class="bx bx-search" aria-hidden="true"></i>
          <input type="search" name="search" class="acc-input" placeholder="Search permissions" aria-label="Search permissions"
                 value="{{ request('search') }}" autocomplete="off">
        </div>
        <select name="role" class="acc-select" aria-label="Filter by role" @disabled($allRoles->isEmpty())>
          <option value="">All roles</option>
          @foreach($allRoles as $roleName)
            <option value="{{ $roleName }}" @selected(request('role') === $roleName)>{{ $roleName }}</option>
          @endforeach
        </select>
        <select name="status" class="acc-select" aria-label="Filter by status">
          <option value="">In use or not</option>
          <option value="assigned" @selected(request('status') === 'assigned')>In use</option>
          <option value="unassigned" @selected(request('status') === 'unassigned')>Unused</option>
        </select>
        <noscript><button type="submit" class="sp-button sp-quiet sp-sm">Apply</button></noscript>
        <div class="pm-toolbar-end">
          <a href="{{ route('permissions.index', ['view' => $view]) }}" class="sp-button sp-quiet sp-sm" data-pm-clear @if(!$filtered) hidden @endif>
            <i class="bx bx-x" aria-hidden="true"></i> Clear
          </a>
          <nav class="pm-seg" aria-label="Layout">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'table']) }}" data-pm-view="table" aria-current="{{ $view === 'table' ? 'true' : 'false' }}">
              <i class="bx bx-list-ul" aria-hidden="true"></i> List
            </a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}" data-pm-view="grid" aria-current="{{ $view === 'grid' ? 'true' : 'false' }}">
              <i class="bx bx-grid-alt" aria-hidden="true"></i> By area
            </a>
          </nav>
        </div>
      </form>

      <div class="pm-results" id="pmResults" aria-live="polite">
        <div id="pmTable" @if($view !== 'table') hidden @endif>@include('content.permissions._table')</div>
        <div id="pmGrid" @if($view !== 'grid') hidden @endif>@include('content.permissions._grid')</div>
      </div>
      <div class="acc-card-foot" id="pmFoot">@include('content.permissions._pagination')</div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const form = document.getElementById('pmFilters');
      if (!form) return;
      const results = document.getElementById('pmResults');
      const table = document.getElementById('pmTable');
      const grid = document.getElementById('pmGrid');
      const foot = document.getElementById('pmFoot');
      const viewInput = form.querySelector('[data-pm-view-input]');
      const clearBtn = form.querySelector('[data-pm-clear]');
      let timer, controller;

      function urlFor(params) {
        const url = new URL(form.action, window.location.origin);
        params.forEach((v, k) => { if (v !== '' && !(k === 'view' && v === 'table')) url.searchParams.set(k, v); });
        return url;
      }

      function syncChrome() {
        const filtered = ['search', 'role', 'status'].some(n => form.elements[n].value !== '');
        if (clearBtn) clearBtn.hidden = !filtered;
        form.querySelectorAll('[data-pm-view]').forEach(a => {
          const u = urlFor(new FormData(form)); u.searchParams.set('view', a.dataset.pmView);
          a.href = u.toString();
        });
      }

      async function load(url, push = true) {
        controller?.abort();
        controller = new AbortController();
        results.setAttribute('aria-busy', 'true');
        try {
          const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, signal: controller.signal });
          if (!res.ok) throw new Error(res.status);
          const data = await res.json();
          table.innerHTML = data.table;
          grid.innerHTML = data.grid;
          foot.innerHTML = data.pagination;
          if (push) history.replaceState(null, '', url);
        } catch (e) {
          if (e.name !== 'AbortError') window.location.href = url; // fall back to a full page load
        } finally {
          results.removeAttribute('aria-busy');
        }
      }

      function apply() { syncChrome(); load(urlFor(new FormData(form)).toString()); }

      form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); apply(); });
      form.elements.search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(apply, 300); });
      form.querySelectorAll('select').forEach(s => s.addEventListener('change', apply));

      // List / By area: both are already rendered, so just swap
      form.querySelectorAll('[data-pm-view]').forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        const v = a.dataset.pmView;
        viewInput.value = v;
        table.hidden = v !== 'table';
        grid.hidden = v !== 'grid';
        form.querySelectorAll('[data-pm-view]').forEach(b => b.setAttribute('aria-current', b === a ? 'true' : 'false'));
        syncChrome();
        history.replaceState(null, '', urlFor(new FormData(form)));
      }));

      // Clear (toolbar or empty state) and pagination links stay on the page
      document.addEventListener('click', e => {
        const clear = e.target.closest('[data-pm-clear]');
        if (clear) {
          e.preventDefault();
          ['search', 'role', 'status'].forEach(n => form.elements[n].value = '');
          apply();
          form.elements.search.focus();
          return;
        }
        const page = e.target.closest('#pmFoot .pagination a');
        if (page) { e.preventDefault(); load(page.href); }
      });

      syncChrome();
    });
  </script>
@endsection
