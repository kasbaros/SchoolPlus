@extends('layouts/contentNavbarLayout')
@section('title', 'My Profile')

@php
  $user = auth()->user();
  $initials = collect(preg_split('/\s+/', trim($user->name ?? '')))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('') ?: '?';
  $roleNames = $user->getRoleNames();
  if ($roleNames->isEmpty() && $user->role) $roleNames = collect([ucfirst($user->role)]);
  $has2fa = $enabled2FAMethods->isNotEmpty();
  $methods = [
    'qr' => ['icon' => 'bx-mobile-alt', 'name' => 'Authenticator app', 'desc' => 'A 6-digit code from Google Authenticator, Microsoft Authenticator or Authy. Works offline.'],
    'email' => ['icon' => 'bx-envelope', 'name' => 'Email code', 'desc' => 'We email a code to ' . $user->email . ' each time you sign in.'],
  ];
@endphp

@section('vendor-style')
  @include('content.roles._access-styles')
  <style>
    .pf { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 28px; align-items: start; }
    .pf-nav { position: sticky; top: 96px; display: flex; flex-direction: column; gap: 2px; }
    .pf-nav a { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-radius: var(--acc-r-sm); font-size: .875rem; font-weight: 500; color: var(--acc-text-2); text-decoration: none; transition: background-color .15s ease, color .15s ease; }
    .pf-nav a i { font-size: 1.1rem; color: var(--acc-text-3); }
    .pf-nav a:hover { background: var(--acc-surface-3); color: var(--acc-text); }
    .pf-nav a[aria-current="true"] { background: var(--acc-primary-soft); color: var(--acc-primary); font-weight: 600; }
    .pf-nav a[aria-current="true"] i { color: var(--acc-primary); }
    .pf-nav .pf-nav-danger { margin-top: 10px; }
    .pf-nav .pf-nav-danger:hover, .pf-nav .pf-nav-danger[aria-current="true"] { background: var(--acc-danger-soft); color: var(--acc-danger); }
    .pf-nav .pf-nav-danger[aria-current="true"] i, .pf-nav .pf-nav-danger:hover i { color: var(--acc-danger); }

    .pf-sections { display: flex; flex-direction: column; gap: 20px; min-width: 0; }
    .pf-sections > section { scroll-margin-top: 96px; }
    .pf-body { padding: 20px; }
    .pf-body > p:first-child { margin-top: 0; }
    .pf-lede { font-size: .875rem; color: var(--acc-text-2); margin: 0 0 18px; line-height: 1.55; max-width: 60ch; }

    .pf-hero { display: flex; align-items: center; gap: 16px; margin: .25rem 0 1.25rem; }
    .pf-hero .sp-head { margin: 0; }
    .pf-avatar { flex: 0 0 auto; width: 56px; height: 56px; border-radius: 50%; display: grid; place-items: center; font-size: 1.25rem; font-weight: 700; letter-spacing: .02em; background: var(--acc-primary-soft); color: var(--acc-primary); }

    .pf-facts { display: grid; grid-template-columns: 160px minmax(0, 1fr); margin: 0; }
    .pf-facts dt, .pf-facts dd { padding: 12px 0; border-bottom: 1px solid var(--acc-border); margin: 0; font-size: .875rem; }
    .pf-facts dt { color: var(--acc-text-3); font-weight: 500; }
    .pf-facts dd { color: var(--acc-text); overflow-wrap: anywhere; }
    .pf-facts dt:last-of-type, .pf-facts dd:last-of-type { border-bottom: 0; }

    .pf-form { max-width: 440px; display: flex; flex-direction: column; gap: 16px; }
    .pf-field { display: flex; flex-direction: column; gap: 6px; }
    .pf-field .acc-label { margin: 0; }
    .pf-pass { position: relative; }
    .pf-pass .acc-input { padding-right: 44px; }
    .pf-pass button { position: absolute; top: 50%; right: 4px; transform: translateY(-50%); width: 36px; height: 36px; display: grid; place-items: center; border: 0; background: none; color: var(--acc-text-3); border-radius: 6px; cursor: pointer; }
    .pf-pass button:hover { color: var(--acc-text); background: var(--acc-surface-3); }
    .pf-match { font-size: .8125rem; min-height: 1.2em; }
    .pf-match.ok { color: var(--acc-success); }
    .pf-match.bad { color: var(--acc-danger); }

    .pf-callout { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border-radius: var(--acc-r-sm); background: var(--acc-surface-3); font-size: .8125rem; color: var(--acc-text-2); line-height: 1.5; }
    .pf-callout i { font-size: 1.05rem; margin-top: 1px; color: var(--acc-text-3); }
    .pf-callout.is-warn { background: var(--acc-warning-soft); }
    .pf-callout.is-warn i { color: var(--acc-warning); }
    .pf-callout.is-ok { background: var(--acc-success-soft); }
    .pf-callout.is-ok i { color: var(--acc-success); }
    .pf-callout.is-danger { background: var(--acc-danger-soft); }
    .pf-callout.is-danger i { color: var(--acc-danger); }

    .pf-methods { list-style: none; margin: 16px 0 0; padding: 0; border: 1px solid var(--acc-border); border-radius: var(--acc-r-md); }
    .pf-method { display: flex; align-items: center; gap: 14px; padding: 16px; }
    .pf-method + .pf-method { border-top: 1px solid var(--acc-border); }
    .pf-method-icon { flex: 0 0 auto; width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; font-size: 1.25rem; background: var(--acc-surface-3); color: var(--acc-text-2); }
    .pf-method.is-on .pf-method-icon { background: var(--acc-success-soft); color: var(--acc-success); }
    .pf-method-text { flex: 1 1 auto; min-width: 0; }
    .pf-method-name { font-size: .9375rem; font-weight: 600; color: var(--acc-text); margin: 0 0 2px; }
    .pf-method-desc { font-size: .8125rem; color: var(--acc-text-3); margin: 0; overflow-wrap: anywhere; }
    .pf-method form { margin: 0; }

    .pf-danger-card { border-color: color-mix(in srgb, var(--acc-danger) 35%, var(--acc-border)); }
    .pf-danger-card .acc-card-title { color: var(--acc-danger); }

    @media (max-width: 991.98px) {
      .pf { grid-template-columns: 1fr; gap: 16px; }
      .pf-nav { position: static; flex-direction: row; overflow-x: auto; gap: 4px; padding-bottom: 4px; scrollbar-width: none; }
      .pf-nav a { white-space: nowrap; }
      .pf-nav .pf-nav-danger { margin-top: 0; }
    }
    @media (max-width: 575.98px) {
      .pf-facts { grid-template-columns: 1fr; }
      .pf-facts dt { padding-bottom: 0; border-bottom: 0; }
      .pf-facts dd { padding-top: 2px; }
      .pf-method { flex-wrap: wrap; }
      .pf-method > :last-child { width: 100%; }
      .pf-method > :last-child .sp-button { width: 100%; justify-content: center; }
    }
  </style>
@endsection

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y sp-page acc-hub">

    <div class="pf-hero">
      <div class="pf-avatar" aria-hidden="true">{{ $initials }}</div>
      <x-sp.page-header eyebrow="Your account" :title="$user->name">
        <p class="sp-lede">{{ $user->email }}@if($user->school) · {{ $user->school->name }}@endif</p>
      </x-sp.page-header>
    </div>

    <div class="pf">
      <nav class="pf-nav" aria-label="Profile sections">
        <a href="#account" aria-current="true"><i class="bx bx-user" aria-hidden="true"></i> Account</a>
        <a href="#email"><i class="bx bx-envelope" aria-hidden="true"></i> Sign-in email</a>
        <a href="#password"><i class="bx bx-lock-alt" aria-hidden="true"></i> Password</a>
        <a href="#two-step"><i class="bx bx-shield-quarter" aria-hidden="true"></i> Two-step sign-in</a>
        <a href="#deactivate" class="pf-nav-danger"><i class="bx bx-power-off" aria-hidden="true"></i> Deactivate</a>
      </nav>

      <div class="pf-sections">
        {{-- Account --}}
        <section id="account" class="acc-card" aria-labelledby="account-title">
          <div class="acc-card-head">
            <h2 class="acc-card-title" id="account-title">Account</h2>
          </div>
          <div class="pf-body">
            <dl class="pf-facts">
              <dt>Name</dt>
              <dd>{{ $user->name }}</dd>
              <dt>Email</dt>
              <dd>{{ $user->email }}</dd>
              <dt>School</dt>
              <dd>{{ optional($user->school)->name ?? '—' }}</dd>
              <dt>Roles</dt>
              <dd>
                @if($roleNames->isNotEmpty())
                  <span class="acc-chips">
                    @foreach($roleNames as $r)<span class="acc-chip is-primary">{{ $r }}</span>@endforeach
                  </span>
                @else
                  <span style="color: var(--acc-text-3)">No role yet</span>
                @endif
              </dd>
              <dt>Member since</dt>
              <dd>{{ optional($user->created_at)->format('j F Y') ?? '—' }}</dd>
            </dl>
            <p class="acc-hint" style="margin: 14px 0 0">To change your name or roles, ask an administrator at your school.</p>
          </div>
        </section>

        {{-- Email --}}
        <section id="email" class="acc-card" aria-labelledby="email-title">
          <div class="acc-card-head">
            <h2 class="acc-card-title" id="email-title">Sign-in email</h2>
          </div>
          <div class="pf-body">
            <p class="pf-lede">You sign in with <strong>{{ $user->email }}</strong>. Security notices and email sign-in codes go here too.</p>
            <form action="{{ route('profile.updateEmail') }}" method="POST" class="pf-form" novalidate data-pf-form>
              @csrf
              <div class="pf-field">
                <label class="acc-label" for="new_email">New email</label>
                <input type="email" id="new_email" name="new_email" class="acc-input @error('new_email') is-invalid @enderror"
                       value="{{ old('new_email') }}" autocomplete="email" required
                       @error('new_email') aria-invalid="true" aria-describedby="new_email_err" @enderror>
                @error('new_email')<div class="acc-error" id="new_email_err">{{ $message }}</div>@enderror
              </div>
              <div class="pf-field">
                <label class="acc-label" for="confirm_password">Your current password</label>
                <div class="pf-pass">
                  <input type="password" id="confirm_password" name="confirm_password" class="acc-input @error('confirm_password') is-invalid @enderror"
                         autocomplete="current-password" required
                         @error('confirm_password') aria-invalid="true" aria-describedby="confirm_password_err" @enderror>
                  <button type="button" data-pf-reveal aria-label="Show password"><i class="bx bx-show" aria-hidden="true"></i></button>
                </div>
                @error('confirm_password')<div class="acc-error" id="confirm_password_err">{{ $message }}</div>@enderror
              </div>
              <div class="pf-callout">
                <i class="bx bx-log-out" aria-hidden="true"></i>
                <span>Saving signs you out. Sign back in with the new email.</span>
              </div>
              <div><button type="submit" class="sp-button sp-go">Change email</button></div>
            </form>
          </div>
        </section>

        {{-- Password --}}
        <section id="password" class="acc-card" aria-labelledby="password-title">
          <div class="acc-card-head">
            <h2 class="acc-card-title" id="password-title">Password</h2>
          </div>
          <div class="pf-body">
            <form action="{{ route('profile.updatePassword') }}" method="POST" class="pf-form" novalidate data-pf-form>
              @csrf
              <div class="pf-field">
                <label class="acc-label" for="current_password">Current password</label>
                <div class="pf-pass">
                  <input type="password" id="current_password" name="current_password" class="acc-input @error('current_password') is-invalid @enderror"
                         autocomplete="current-password" required
                         @error('current_password') aria-invalid="true" aria-describedby="current_password_err" @enderror>
                  <button type="button" data-pf-reveal aria-label="Show password"><i class="bx bx-show" aria-hidden="true"></i></button>
                </div>
                @error('current_password')<div class="acc-error" id="current_password_err">{{ $message }}</div>@enderror
              </div>
              <div class="pf-field">
                <label class="acc-label" for="new_password">New password</label>
                <div class="pf-pass">
                  <input type="password" id="new_password" name="new_password" class="acc-input @error('new_password') is-invalid @enderror"
                         autocomplete="new-password" minlength="8" required aria-describedby="new_password_hint">
                  <button type="button" data-pf-reveal aria-label="Show password"><i class="bx bx-show" aria-hidden="true"></i></button>
                </div>
                @error('new_password')<div class="acc-error">{{ $message }}</div>@else
                  <div class="acc-hint" id="new_password_hint">At least 8 characters. A short phrase is easier to remember than a jumble.</div>
                @enderror
              </div>
              <div class="pf-field">
                <label class="acc-label" for="new_password_confirmation">Type it again</label>
                <div class="pf-pass">
                  <input type="password" id="new_password_confirmation" name="new_password_confirmation" class="acc-input"
                         autocomplete="new-password" required aria-describedby="pf_match">
                  <button type="button" data-pf-reveal aria-label="Show password"><i class="bx bx-show" aria-hidden="true"></i></button>
                </div>
                <div class="pf-match" id="pf_match" aria-live="polite"></div>
              </div>
              <div class="pf-callout">
                <i class="bx bx-log-out" aria-hidden="true"></i>
                <span>Saving signs you out everywhere. Sign back in with the new password.</span>
              </div>
              <div><button type="submit" class="sp-button sp-go">Change password</button></div>
            </form>
          </div>
        </section>

        {{-- Two-step sign-in --}}
        <section id="two-step" class="acc-card" aria-labelledby="two-step-title">
          <div class="acc-card-head">
            <h2 class="acc-card-title" id="two-step-title">Two-step sign-in</h2>
            <span class="acc-chip {{ $has2fa ? 'is-ok' : 'is-warn' }}">{{ $has2fa ? 'On' : 'Off' }}</span>
          </div>
          <div class="pf-body">
            @if($has2fa)
              <div class="pf-callout is-ok">
                <i class="bx bx-check-shield" aria-hidden="true"></i>
                <span>After your password, you also enter a code. Someone who learns your password still can't get in.
                  @if($enabled2FAMethods->count() < count($methods)) Adding a second method gives you a backup if you lose your phone or email access. @endif
                </span>
              </div>
            @else
              <div class="pf-callout is-warn">
                <i class="bx bx-shield-x" aria-hidden="true"></i>
                <span>Right now your password alone gets someone into this account, including its fee and payment records. Turn on one method below.</span>
              </div>
            @endif

            <ul class="pf-methods">
              @foreach($methods as $key => $m)
                @php $on = $enabled2FAMethods->contains($key); @endphp
                <li class="pf-method {{ $on ? 'is-on' : '' }}">
                  <div class="pf-method-icon" aria-hidden="true"><i class="bx {{ $m['icon'] }}"></i></div>
                  <div class="pf-method-text">
                    <h3 class="pf-method-name">{{ $m['name'] }}</h3>
                    <p class="pf-method-desc">{{ $m['desc'] }}</p>
                  </div>
                  <div>
                    @if($on)
                      <span class="acc-chip is-ok"><i class="bx bx-check" aria-hidden="true"></i> On</span>
                    @elseif($key === 'qr')
                      <a href="{{ route('two-factor.qrSetup') }}" class="sp-button sp-quiet sp-sm">Set up</a>
                    @else
                      <form action="{{ route('two-factor.enable', ['email']) }}" method="POST">
                        @csrf
                        <input type="hidden" name="recovery_email" value="{{ $user->email }}">
                        <button type="submit" class="sp-button sp-quiet sp-sm">Turn on</button>
                      </form>
                    @endif
                  </div>
                </li>
              @endforeach
            </ul>
          </div>
        </section>

        {{-- Deactivate --}}
        <section id="deactivate" class="acc-card pf-danger-card" aria-labelledby="deactivate-title">
          <div class="acc-card-head">
            <h2 class="acc-card-title" id="deactivate-title">Deactivate account</h2>
          </div>
          <div class="pf-body">
            <p class="pf-lede">You'll be signed out and won't be able to sign in again. Your school's records, including payments you entered, stay as they are.
              To get the account back, contact support after 30 days.</p>
            <button type="button" class="sp-button sp-danger-solid" data-bs-toggle="modal" data-bs-target="#deactivateModal">Deactivate my account</button>
          </div>
        </section>
      </div>
    </div>
  </div>

  <div class="modal fade acc-modal sp-dialog" id="deactivateModal" tabindex="-1" aria-labelledby="deactivateModalTitle">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('account.deactivate') }}" method="POST" id="deactivateForm">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title" id="deactivateModalTitle">Deactivate your account?</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="pf-callout is-danger" style="margin-bottom: 16px">
              <i class="bx bx-error" aria-hidden="true"></i>
              <span>You'll be signed out straight away and can't undo this yourself.</span>
            </div>
            <div class="pf-field">
              <label class="acc-label" for="deactivateEmail">Type your email to confirm</label>
              <input type="email" id="deactivateEmail" class="acc-input" autocomplete="off" placeholder="{{ $user->email }}" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Keep my account</button>
            <button type="submit" class="sp-button sp-danger-solid" id="deactivateSubmit" disabled>Deactivate</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      // Show / hide password
      document.querySelectorAll('[data-pf-reveal]').forEach(btn => btn.addEventListener('click', () => {
        const input = btn.previousElementSibling;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        btn.querySelector('i').className = 'bx ' + (show ? 'bx-hide' : 'bx-show');
      }));

      // New password: say whether the two match, and block a mismatched submit
      const pw = document.getElementById('new_password');
      const pw2 = document.getElementById('new_password_confirmation');
      const match = document.getElementById('pf_match');
      function checkMatch() {
        if (!pw2.value) { match.textContent = ''; match.className = 'pf-match'; pw2.setCustomValidity(''); return; }
        const ok = pw.value === pw2.value;
        match.textContent = ok ? 'Passwords match' : "These don't match yet";
        match.className = 'pf-match ' + (ok ? 'ok' : 'bad');
        pw2.setCustomValidity(ok ? '' : "Passwords don't match");
      }
      pw.addEventListener('input', checkMatch);
      pw2.addEventListener('input', checkMatch);

      // Native validation, but only after a submit attempt
      document.querySelectorAll('[data-pf-form]').forEach(form => form.addEventListener('submit', e => {
        if (!form.checkValidity()) { e.preventDefault(); form.reportValidity(); }
      }));

      // Deactivate: unlock only when the email is typed exactly
      const email = @json(mb_strtolower($user->email));
      const box = document.getElementById('deactivateEmail');
      const go = document.getElementById('deactivateSubmit');
      box.addEventListener('input', () => { go.disabled = box.value.trim().toLowerCase() !== email; });
      document.getElementById('deactivateModal').addEventListener('hidden.bs.modal', () => { box.value = ''; go.disabled = true; });
      document.getElementById('deactivateModal').addEventListener('shown.bs.modal', () => box.focus());

      // Section nav follows scroll
      const links = [...document.querySelectorAll('.pf-nav a')];
      const sections = links.map(a => document.getElementById(a.hash.slice(1))).filter(Boolean);
      let ticking = false;
      function syncNav() {
        ticking = false;
        const atEnd = innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
        let current = sections[0];
        if (atEnd) current = sections[sections.length - 1];
        else sections.forEach(s => { if (s.getBoundingClientRect().top <= 140) current = s; });
        links.forEach(a => a.setAttribute('aria-current', a.hash.slice(1) === current.id ? 'true' : 'false'));
      }
      addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(syncNav); } }, { passive: true });
      syncNav();

      // Land on the section that has a server-side error
      const bad = document.querySelector('.pf-sections .is-invalid');
      if (bad) { bad.closest('section').scrollIntoView({ block: 'start' }); bad.focus({ preventScroll: true }); }
    });
  </script>
@endsection
