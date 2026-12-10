@extends('layouts/contentNavbarLayout')

@section('title', 'Users')

@section('vendor-style')
  @include('content.accounting._journal-styles')
  @include('content.users._styles')
@endsection

@php

  $hasRoles = $roles->isNotEmpty();
  $hasTeachers = $teachers->isNotEmpty();
  $added = session('account_added');
  $initials = function (?string $name) {
      $parts = collect(preg_split('/\s+/', trim((string) $name)) ?: [])->filter();
      return strtoupper($parts->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) ?: '?';
  };
  $legacyLabel = fn ($role) => match ($role) {
      'admin' => 'School admin', 'super-admin' => 'Super admin', 'setup_assistant' => 'Setup assistant', default => $role,
  };
  $tabs = ['all' => 'Everyone', 'invited' => 'Invited', 'active' => 'Active', 'deactivated' => 'Deactivated'];
  $nameSortNext = $sort_by === 'name' && $sort_order === 'asc' ? 'desc' : 'asc';
  $reopen = null;
  if ($errors->any()) {
      $reopen = $errors->hasAny(['source', 'teacher_id', 'name', 'email', 'phone_number', 'roles', 'roles.*', 'send_sms']) && old('source') ? 'addPerson' : null;
  }
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y sp-page jnl jnl-hub usr">

  <x-sp.page-header title="Users" lede="Everyone who can sign in to this school, and the roles that decide what each person can see and do.">
    <x-slot:actions>
      @can('view roles')
        <a href="{{ route('roles.index') }}" class="jnl-btn"><i class="bx bx-shield-quarter" aria-hidden="true"></i> Roles</a>
      @endcan
      @can('create users')
        <button type="button" class="jnl-btn jnl-btn-primary" data-usr-open="addPerson">
          <i class="bx bx-user-plus" aria-hidden="true"></i> Add a person
        </button>
      @endcan
    </x-slot:actions>
  </x-sp.page-header>

  {{-- What just happened, after adding someone --}}
  @if(is_array($added))
    @php $exp = !empty($added['expires_at']) ? \Illuminate\Support\Carbon::parse($added['expires_at'])->timezone(config('app.timezone')) : null; @endphp
    <section class="usr-done jnl-card" aria-labelledby="usrDoneTitle" tabindex="-1" id="usrDone">
      <div class="usr-done-icon" aria-hidden="true"><i class="bx {{ $added['linked'] ? 'bx-link' : ($added['link_sent'] ? 'bx-envelope' : 'bx-error') }}"></i></div>
      <div class="usr-done-body">
        @if($added['linked'])
          <h2 class="usr-done-title" id="usrDoneTitle">{{ $added['name'] }}’s login is now linked to their teacher record</h2>
          <p class="usr-done-lede">They already had an account, so nothing was emailed. They sign in with their usual password.</p>
        @elseif($added['link_sent'])
          <h2 class="usr-done-title" id="usrDoneTitle">{{ $added['name'] }} has an account. A set-up link is on its way.</h2>
          <p class="usr-done-lede">They choose their own password from the email, then sign in. Nobody else sees it, including you.</p>
        @else
          <h2 class="usr-done-title" id="usrDoneTitle">{{ $added['name'] }} has an account, but the email didn’t go out</h2>
          <p class="usr-done-lede">The set-up email could not be queued. Use <strong>Resend link</strong> on their row once mail is working.</p>
        @endif

        <dl class="usr-facts">
          <div><dt>Signs in with</dt><dd>{{ $added['email'] }}</dd></div>
          <div><dt>{{ count($added['roles']) === 1 ? 'Role' : 'Roles' }}</dt>
            <dd class="usr-chips">@foreach($added['roles'] as $r)<span class="usr-chip">{{ $r }}</span>@endforeach</dd></div>
          @unless($added['linked'])
            <div><dt>Set-up link</dt><dd>{{ $added['link_sent'] ? 'Emailed' : 'Not sent' }}@if($exp && $added['link_sent']), works until {{ $exp->format('D j M, g:i a') }}@endif</dd></div>
            @if($added['phone'])
              <div><dt>Text message</dt><dd>{{ $added['sms_sent'] ? 'Heads-up sent to ' . $added['phone'] . ' (no link in it)' : 'Not sent' }}</dd></div>
            @endif
          @endunless
        </dl>

        @unless($added['linked'])
          <p class="usr-done-next">
            <i class="bx bx-info-circle" aria-hidden="true"></i>
            <span>They show as <strong>Invited</strong> until they set a password. After their first sign-in they’ll be asked to turn on two-step verification.</span>
          </p>
        @endunless
      </div>
      <button type="button" class="usr-done-close" aria-label="Dismiss" data-usr-dismiss="usrDone"><i class="bx bx-x"></i></button>
    </section>
  @endif

  <section class="jnl-card usr-list" aria-label="People">
    <div class="usr-toolbar">
      <nav class="usr-tabs" aria-label="Filter by status">
        @foreach($tabs as $key => $label)
          <a href="{{ route('users.index', array_filter(['status' => $key === 'all' ? null : $key, 'search' => $search ?: null])) }}"
             class="usr-tab {{ $status === $key ? 'is-current' : '' }}" @if($status === $key) aria-current="page" @endif>
            {{ $label }} <span class="usr-tab-count">{{ number_format($counts[$key]) }}</span>
          </a>
        @endforeach
      </nav>

      <form action="{{ route('users.index') }}" method="GET" class="usr-search" role="search">
        @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
        <i class="bx bx-search" aria-hidden="true"></i>
        <input type="search" name="search" class="jnl-input" placeholder="Name, email, phone or role"
               value="{{ $search }}" aria-label="Search people">
      </form>
    </div>

    @if($users->count())
      <div class="usr-table-wrap">
        <table class="usr-table">
          <thead>
            <tr>
              <th scope="col">
                <a class="usr-sort" href="{{ route('users.index', array_merge(request()->query(), ['sort_by' => 'name', 'sort_order' => $nameSortNext, 'page' => null])) }}">
                  Person
                  @if($sort_by === 'name')
                    <i class="bx bx-chevron-{{ $sort_order === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                    <span class="visually-hidden">sorted {{ $sort_order === 'asc' ? 'A to Z' : 'Z to A' }}</span>
                  @endif
                </a>
              </th>
              <th scope="col">Roles</th>
              <th scope="col">Status</th>
              <th scope="col" class="usr-col-seen">Last seen</th>
              <th scope="col" class="usr-col-actions"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($users as $user)
              @php
                $isMe = auth()->id() === $user->id;
                $link = $links[$user->email] ?? null;
                if ($user->isDeactivated()) {
                    $state = ['deactivated', 'Deactivated', null];
                } elseif (!$user->email_verified_at && $link && !$link->accepted_at) {
                    $state = $link->expires_at->isFuture()
                        ? ['invited', 'Invited', 'Expires in ' . $link->expires_at->diffForHumans(now(), \Carbon\CarbonInterface::DIFF_ABSOLUTE)]
                        : ['expired', 'Link expired', 'Sent ' . $link->created_at->format('j M')];
                } elseif (!$user->email_verified_at) {
                    $state = ['pending', 'Not set up', 'Email not confirmed'];
                } elseif ($user->hasNeverSignedIn()) {
                    $state = ['unused', 'Never signed in', 'Send a link if they can’t get in'];
                } else {
                    $state = ['active', 'Active', null];
                }
                $canResend = in_array($state[0], ['invited', 'expired', 'pending', 'unused'], true);
                $firstLink = in_array($state[0], ['pending', 'unused'], true);
                $schoolRoleIds = $user->roles->where('school_id', auth()->user()->school_id)->pluck('id')->values();
                $legacy = $user->role && $user->roles->isEmpty() ? $legacyLabel($user->role) : null;
                $isLegacyAdmin = in_array($user->role, ['admin', 'super-admin'], true);
              @endphp
              <tr class="{{ $state[0] === 'deactivated' ? 'is-muted' : '' }}">
                <td class="usr-cell-person">
                  <div class="usr-person">
                    <span class="usr-avatar" aria-hidden="true">{{ $initials($user->name) }}</span>
                    <div class="usr-person-text">
                      <div class="usr-name">
                        {{ $user->name ?: 'Unnamed user' }}
                        @if($isMe)<span class="usr-you">You</span>@endif
                      </div>
                      <div class="usr-email">{{ $user->email }}</div>
                      @if($user->teacher)
                        <div class="usr-meta"><i class="bx bx-chalkboard" aria-hidden="true"></i> Teacher{{ $user->teacher->subject_specialization ? ' · ' . $user->teacher->subject_specialization : '' }}</div>
                      @endif
                    </div>
                  </div>
                </td>
                <td class="usr-cell-roles" data-label="Roles">
                  <div class="usr-chips">
                    @foreach($user->roles as $role)
                      <span class="usr-chip {{ in_array($role->name, ['admin', 'super-admin'], true) ? 'is-strong' : '' }}">{{ $legacyLabel($role->name) }}</span>
                    @endforeach
                    @if($legacy)
                      <span class="usr-chip is-legacy" title="Set on the old role field. Change roles to move them to a school role.">{{ $legacy }}</span>
                    @endif
                    @if($user->roles->isEmpty() && !$legacy)
                      <span class="usr-chip is-warn">No role</span>
                    @endif
                  </div>
                </td>
                <td class="usr-cell-status" data-label="Status">
                  <span class="usr-status is-{{ $state[0] }}">{{ $state[1] }}</span>
                  @if($state[2])<div class="usr-status-note">{{ $state[2] }}</div>@endif
                </td>
                <td class="usr-col-seen" data-label="Last seen">
                  @if($user->last_active_at)
                    <time datetime="{{ $user->last_active_at->toIso8601String() }}" title="{{ $user->last_active_at->format('j M Y, g:i a') }}">{{ $user->last_active_at->diffForHumans(short: true) }}</time>
                  @else
                    <span class="usr-dim">Never</span>
                  @endif
                </td>
                <td class="usr-col-actions">
                  <div class="usr-actions">
                    @if($canResend)
                      @can('invite users')
                        <form action="{{ route('users.resendSetup', $user) }}" method="POST">
                          @csrf
                          <button type="submit" class="jnl-btn jnl-btn-sm" title="Email {{ $user->name }} a new set-up link" aria-label="{{ $firstLink ? 'Send set-up link' : 'Resend set-up link' }} to {{ $user->name }}">
                            <i class="bx bx-envelope" aria-hidden="true"></i>
                            <span class="usr-resend-label">{{ $firstLink ? 'Send set-up link' : 'Resend link' }}</span>
                          </button>
                        </form>
                      @endcan
                    @endif

                    <div class="dropdown">
                      <button type="button" class="usr-more" data-bs-toggle="dropdown" aria-expanded="false"
                              aria-label="More actions for {{ $user->name }}">
                        <i class="bx bx-dots-horizontal-rounded" aria-hidden="true"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end usr-menu">
                        @if($canResend)
                          @can('invite users')
                            <li class="usr-menu-resend">
                              <form action="{{ route('users.resendSetup', $user) }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item"><i class="bx bx-envelope" aria-hidden="true"></i> {{ $firstLink ? 'Send set-up link' : 'Resend link' }}</button>
                              </form>
                            </li>
                          @endcan
                        @endif
                        @can('edit users')
                          <li>
                            <button type="button" class="dropdown-item" data-usr-open="editRoles" @disabled($isMe)
                                    data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}"
                                    data-user-email="{{ $user->email }}" data-user-roles="{{ $schoolRoleIds->toJson() }}"
                                    data-user-admin="{{ $isLegacyAdmin || $user->hasRole('admin') ? '1' : '0' }}">
                              <i class="bx bx-shield-quarter" aria-hidden="true"></i> Change roles
                              @if($isMe)<small>Not for your own account</small>@endif
                            </button>
                          </li>
                        @endcan
                        @if($user->teacher)
                          <li><a class="dropdown-item" href="{{ route('teachers.edit', $user->teacher_id) }}"><i class="bx bx-id-card" aria-hidden="true"></i> Open teacher record</a></li>
                        @endif
                        @unless($isMe)
                          @if($user->isDeactivated())
                            @can('reactivate users')
                              <li>
                                <form action="{{ route('users.activate', $user) }}" method="POST">
                                  @csrf @method('PATCH')
                                  <button type="submit" class="dropdown-item"><i class="bx bx-play-circle" aria-hidden="true"></i> Reactivate</button>
                                </form>
                              </li>
                            @endcan
                          @else
                            @can('deactivate users')
                              <li>
                                <form action="{{ route('users.deactivate', $user) }}" method="POST"
                                      data-sp-confirm="They can’t sign in until you reactivate them. Any open set-up link stops working."
                                      data-sp-confirm-title="Deactivate {{ $user->name }}?" data-sp-confirm-button="Deactivate">
                                  @csrf @method('PATCH')
                                  <button type="submit" class="dropdown-item"><i class="bx bx-pause-circle" aria-hidden="true"></i> Deactivate</button>
                                </form>
                              </li>
                            @endcan
                          @endif
                          @can('delete users')
                            <li><hr class="dropdown-divider"></li>
                            <li>
                              <form action="{{ route('users.destroy', $user) }}" method="POST"
                                    data-sp-confirm="Their login is removed for good. Their teacher record, if any, stays." data-sp-confirm-level="danger"
                                    data-sp-confirm-title="Delete {{ $user->name }}’s account?" data-sp-confirm-button="Delete account">
                                @csrf @method('DELETE')
                                <button type="submit" class="dropdown-item is-danger"><i class="bx bx-trash" aria-hidden="true"></i> Delete account</button>
                              </form>
                            </li>
                          @endcan
                        @endunless
                      </ul>
                    </div>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="jnl-empty">
        <div class="jnl-empty-icon"><i class="bx {{ $search ? 'bx-search-alt' : 'bx-user-plus' }}" aria-hidden="true"></i></div>
        @if($search)
          <h3>No one matches “{{ $search }}”</h3>
          <p>Try part of their name, or search by email or phone number.</p>
          <a href="{{ route('users.index', array_filter(['status' => $status === 'all' ? null : $status])) }}" class="jnl-btn">Clear search</a>
        @elseif($status === 'invited')
          <h3>No one is waiting to set up</h3>
          <p>People you add appear here until they choose a password.</p>
        @elseif($status === 'deactivated')
          <h3>No deactivated accounts</h3>
          <p>Deactivate someone to stop them signing in without losing their history.</p>
        @else
          <h3>No one can sign in yet</h3>
          <p>Add a teacher from your staff list, or anyone else who works at the school. They get an email to set their own password.</p>
          @can('create users')
            <button type="button" class="jnl-btn jnl-btn-primary" data-usr-open="addPerson"><i class="bx bx-user-plus" aria-hidden="true"></i> Add a person</button>
          @endcan
        @endif
      </div>
    @endif

    @if($users->total())
      <div class="usr-foot">
        <span>{{ number_format($users->firstItem()) }}–{{ number_format($users->lastItem()) }} of {{ number_format($users->total()) }}</span>
        @if($users->hasPages())
          {{ $users->links('vendor.pagination.bootstrap-5') }}
        @endif
      </div>
    @endif
  </section>
</div>

{{-- Add a person --}}
@can('create users')
<dialog class="jnl-dialog usr-dialog is-wide" id="addPerson" aria-labelledby="addPersonTitle">
  <form action="{{ route('users.store') }}" method="POST" id="addPersonForm" novalidate>
    @csrf
    <div class="jnl-dialog-head">
      <h2 class="jnl-dialog-title" id="addPersonTitle">Add a person</h2>
      <p class="jnl-dialog-sub">They get an email with a link to choose their own password. The link works for {{ $linkHours / 24 }} days.</p>
    </div>

    <div class="jnl-dialog-body">
      <div class="usr-seg" role="radiogroup" aria-label="Who are you adding?">
        <label class="usr-seg-opt">
          <input type="radio" name="source" value="teacher" @checked(old('source', $hasTeachers ? 'teacher' : 'staff') === 'teacher')>
          <span><i class="bx bx-chalkboard" aria-hidden="true"></i> A teacher on the staff list</span>
        </label>
        <label class="usr-seg-opt">
          <input type="radio" name="source" value="staff" @checked(old('source', $hasTeachers ? 'teacher' : 'staff') === 'staff')>
          <span><i class="bx bx-user" aria-hidden="true"></i> Someone else</span>
        </label>
      </div>

      {{-- From the teacher list --}}
      <fieldset class="usr-pane" data-pane="teacher">
        <legend class="usr-legend">Teacher</legend>
        @if($hasTeachers)
          <div class="usr-picker">
            <div class="usr-picker-search">
              <i class="bx bx-search" aria-hidden="true"></i>
              <input type="search" class="jnl-input" placeholder="Find a teacher" aria-label="Find a teacher" data-usr-filter>
            </div>
            <div class="usr-picker-list" role="radiogroup" aria-label="Teachers without an account">
              @foreach($teachers as $t)
                <label class="usr-pick" data-search="{{ Str::lower($t->first_name . ' ' . $t->last_name . ' ' . $t->email . ' ' . $t->subject_specialization) }}">
                  <input type="radio" name="teacher_id" value="{{ $t->id }}" @checked(old('teacher_id') == $t->id)
                         data-phone="{{ $t->phone_number }}" data-email="{{ $t->email }}" data-name="{{ $t->first_name }} {{ $t->last_name }}"
                         data-has-login="{{ $t->has_login ? '1' : '0' }}">
                  <span class="usr-avatar is-sm" aria-hidden="true">{{ $initials($t->first_name . ' ' . $t->last_name) }}</span>
                  <span class="usr-pick-text">
                    <span class="usr-pick-name">{{ $t->first_name }} {{ $t->last_name }}</span>
                    <span class="usr-pick-sub">{{ $t->email ?: 'No email on record' }}{{ $t->subject_specialization ? ' · ' . $t->subject_specialization : '' }}</span>
                  </span>
                  @if($t->has_login)<span class="jnl-tag" title="An account with this email exists. Saving links it to this teacher."><i class="bx bx-link" aria-hidden="true"></i> Has a login</span>@endif
                  @if(!$t->email)<span class="jnl-tag is-warn">Needs email</span>@endif
                </label>
              @endforeach
              <p class="usr-picker-none" hidden>No teacher matches that search.</p>
            </div>
          </div>
          <p class="jnl-help">{{ $teachers->count() }} active {{ Str::plural('teacher', $teachers->count()) }} without a linked account. The email and phone come from their teacher record.</p>
        @else
          <div class="usr-note">
            <i class="bx bx-check-circle" aria-hidden="true"></i>
            <div>
              <strong>Every active teacher has an account</strong>
              <p>Add the teacher on the Teachers page first, or choose <em>Someone else</em>.</p>
              <a href="{{ route('teachers.index') }}" class="usr-link">Go to Teachers <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
            </div>
          </div>
        @endif
        @error('teacher_id')<div class="jnl-err" role="alert">{{ $message }}</div>@enderror
      </fieldset>

      {{-- Someone else --}}
      <fieldset class="usr-pane" data-pane="staff">
        <legend class="usr-legend">Their details</legend>
        <div class="usr-grid">
          <div class="jnl-field usr-span-2">
            <label for="add_name">Full name <span class="jnl-req">*</span></label>
            <input type="text" id="add_name" name="name" class="jnl-input @error('name') is-invalid @enderror" value="{{ old('name') }}" autocomplete="off" maxlength="255">
            @error('name')<div class="jnl-err" role="alert">{{ $message }}</div>@enderror
          </div>
          <div class="jnl-field usr-span-2">
            <label for="add_email">Email they’ll sign in with <span class="jnl-req">*</span></label>
            <input type="email" id="add_email" name="email" class="jnl-input @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="off" placeholder="name@school.ac.ug" maxlength="255">
            @error('email')<div class="jnl-err" role="alert">{{ $message }}</div>@enderror
          </div>
        </div>
      </fieldset>

      <div class="jnl-field">
        <label for="add_phone">Phone <span class="usr-optional">optional</span></label>
        <input type="tel" id="add_phone" name="phone_number" class="jnl-input @error('phone_number') is-invalid @enderror" value="{{ old('phone_number') }}" autocomplete="off" placeholder="0772 123456" maxlength="20">
        @error('phone_number')<div class="jnl-err" role="alert">{{ $message }}</div>@enderror
        <label class="usr-check">
          <input type="checkbox" name="send_sms" value="1" id="add_sms" @checked(old('send_sms'))>
          <span>Also text them to look out for the email <span class="usr-dim">(the text has no link)</span></span>
        </label>
      </div>

      <fieldset>
        <legend class="usr-legend">Roles <span class="usr-optional">pick one or more</span></legend>
        @if($hasRoles)
          <div class="usr-roles">
            @foreach($roles as $role)
              <label class="usr-role">
                <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, (array) old('roles', [])))>
                <span class="usr-role-name">{{ $role->name }}</span>
                <span class="usr-role-sub">{{ $role->permissions_count }} {{ Str::plural('permission', $role->permissions_count) }}</span>
              </label>
            @endforeach
          </div>
          @error('roles')<div class="jnl-err" role="alert">{{ $message }}</div>@enderror
          @error('roles.*')<div class="jnl-err" role="alert">{{ $message }}</div>@enderror
        @else
          @include('content.users._no-roles-note', ['action' => 'add someone'])
        @endif
      </fieldset>
    </div>

    <div class="jnl-dialog-foot usr-dialog-foot">
      <p class="usr-summary" id="addSummary" aria-live="polite"></p>
      <div class="usr-foot-actions">
        <button type="button" class="jnl-btn" data-usr-close>Cancel</button>
        <button type="submit" class="jnl-btn jnl-btn-primary" id="addSubmit" @disabled(!$hasRoles)>Create account</button>
      </div>
    </div>
  </form>
</dialog>
@endcan

{{-- Change roles --}}
@can('edit users')
<dialog class="jnl-dialog usr-dialog" id="editRoles" aria-labelledby="editRolesTitle">
  <form method="POST" action="" id="editRolesForm">
    @csrf @method('PUT')
    <input type="hidden" name="status" value="{{ $status === 'all' ? '' : $status }}">
    <input type="hidden" name="search" value="{{ $search }}">
    <input type="hidden" name="page" value="{{ $users->currentPage() }}">
    <div class="jnl-dialog-head">
      <h2 class="jnl-dialog-title" id="editRolesTitle">Change roles</h2>
      <p class="jnl-dialog-sub" id="editRolesWho"></p>
    </div>
    <div class="jnl-dialog-body">
      <div class="usr-note is-info" id="editRolesAdmin" hidden>
        <i class="bx bx-crown" aria-hidden="true"></i>
        <div><strong>Stays a school admin</strong><p>Admin access is set when the school is set up, not here. The roles below are added on top.</p></div>
      </div>
      @if($hasRoles)
        <div class="usr-roles" id="editRolesGrid">
          @foreach($roles as $role)
            <label class="usr-role">
              <input type="checkbox" name="roles[]" value="{{ $role->id }}">
              <span class="usr-role-name">{{ $role->name }}</span>
              <span class="usr-role-sub">{{ $role->permissions_count }} {{ Str::plural('permission', $role->permissions_count) }}</span>
            </label>
          @endforeach
        </div>
        <p class="jnl-help">Changes apply the next time they open a page.</p>
      @else
        @include('content.users._no-roles-note', ['action' => 'change what this person can do'])
      @endif
    </div>
    <div class="jnl-dialog-foot">
      <button type="button" class="jnl-btn" data-usr-close>Cancel</button>
      <button type="submit" class="jnl-btn jnl-btn-primary" id="editRolesSubmit" disabled>Save roles</button>
    </div>
  </form>
</dialog>
@endcan
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Dialogs
  const open = (id, trigger) => {
    const d = document.getElementById(id);
    if (!d) return;
    d.dispatchEvent(new CustomEvent('usr:open', { detail: trigger }));
    d.showModal();
  };
  $$('[data-usr-open]').forEach(b => b.addEventListener('click', () => open(b.dataset.usrOpen, b)));
  $$('dialog.usr-dialog').forEach(d => {
    $$('[data-usr-close]', d).forEach(b => b.addEventListener('click', () => d.close()));
    d.addEventListener('click', e => { if (e.target === d) d.close(); });
  });
  $$('[data-usr-dismiss]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.usrDismiss)?.remove()));

  // Add a person
  const add = document.getElementById('addPerson');
  if (add) {
    const form = $('#addPersonForm');
    const phone = $('#add_phone');
    const sms = $('#add_sms');
    const submit = $('#addSubmit');
    const summary = $('#addSummary');
    const source = () => $('input[name="source"]:checked', form)?.value || 'staff';
    const picked = () => $('input[name="teacher_id"]:checked', form);
    let lastAutoPhone = '';

    const sync = () => {
      const s = source();
      $$('.usr-pane', form).forEach(p => {
        const on = p.dataset.pane === s;
        p.hidden = !on;
        $$('input', p).forEach(i => { i.disabled = !on; });
      });

      const t = picked();
      if (s === 'teacher' && t && (phone.value === '' || phone.value === lastAutoPhone)) {
        phone.value = lastAutoPhone = t.dataset.phone || '';
      }
      sms.disabled = phone.value.trim() === '';
      if (sms.disabled) sms.checked = false;

      const roles = $$('input[name="roles[]"]:checked', form).length;
      const linking = s === 'teacher' && t?.dataset.hasLogin === '1';
      const email = s === 'teacher' ? (t?.dataset.email || '') : $('#add_email').value.trim();
      const who = s === 'teacher' ? (t?.dataset.name || '') : $('#add_name').value.trim();
      const ready = roles > 0 && (s === 'teacher' ? !!t && !!email : who !== '' && email !== '');

      submit.textContent = linking ? 'Link account' : 'Create account';
      submit.disabled = !ready || {{ $hasRoles ? 'false' : 'true' }};
      summary.textContent = !who ? 'Choose who to add.'
        : !roles ? 'Pick at least one role.'
        : linking ? `${who} already has a login. It will be linked to their teacher record, with the roles you picked added.`
        : `${who} will get a set-up email at ${email || '…'}.`;
    };

    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    add.addEventListener('usr:open', sync);

    const filter = $('[data-usr-filter]', form);
    filter?.addEventListener('input', () => {
      const q = filter.value.trim().toLowerCase();
      let shown = 0;
      $$('.usr-pick', form).forEach(p => { const hit = !q || p.dataset.search.includes(q); p.hidden = !hit; shown += hit; });
      $('.usr-picker-none', form).hidden = shown > 0;
    });

    form.addEventListener('submit', () => { submit.disabled = true; submit.textContent = 'Saving…'; });
    sync();
    @if($reopen === 'addPerson') add.showModal(); @endif
  }

  // Change roles
  const edit = document.getElementById('editRoles');
  if (edit) {
    const submit = $('#editRolesSubmit');
    const sync = () => { if (submit) submit.disabled = $$('#editRolesGrid input:checked').length === 0; };
    edit.addEventListener('usr:open', e => {
      const b = e.detail;
      let ids = [];
      try { ids = JSON.parse(b.dataset.userRoles || '[]').map(Number); } catch (_) {}
      $('#editRolesTitle').textContent = `Change roles for ${b.dataset.userName || 'this person'}`;
      $('#editRolesWho').textContent = b.dataset.userEmail || '';
      $('#editRolesAdmin').hidden = b.dataset.userAdmin !== '1';
      $('#editRolesForm').action = `{{ url('users') }}/${b.dataset.userId}/update-role`;
      $$('#editRolesGrid input').forEach(cb => { cb.checked = ids.includes(Number(cb.value)); });
      sync();
    });
    edit.addEventListener('change', sync);
  }

  document.getElementById('usrDone')?.focus({ preventScroll: true });
});
</script>
@endsection
