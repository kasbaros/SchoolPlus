@extends('layouts/blankLayout')

@section('title', 'Set up your account')

@section('content')
  <main class="sp-page sp-auth">
    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros', ["width" => 200, "withbg" => 'var(--bs-primary)'])</span>
      </div>
      <h1 class="sp-auth-title">{{ $user->email_verified_at ? 'Set your password' : 'Welcome' }}, {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}</h1>
      <p class="sp-auth-lede">
        @if($user->email_verified_at)
          Choose a password for your {{ $schoolName ? $schoolName . ' ' : '' }}SchoolPlus account. Any password you were given before stops working once you set this one.
        @else
          {{ $schoolName ? $schoolName . ' has' : 'Your school has' }} given you a SchoolPlus account.
          Choose a password to finish setting it up.
        @endif
      </p>

      @if($signedInAs)
        <p class="sp-hint" role="note" style="margin: 0 0 1rem">You're signed in on this browser as {{ $signedInAs }}. Setting this password doesn't change that account.</p>
      @endif

      <form class="sp-auth-form" method="POST" action="{{ route('account.setup.store', $token) }}">
        @csrf

        <div class="sp-fld">
          <label for="email">Your sign-in email</label>
          <input id="email" type="email" class="sp-ctl" value="{{ $user->email }}" autocomplete="username" readonly>
        </div>

        <div class="sp-fld">
          <label for="password">New password</label>
          <div class="sp-pw form-password-toggle">
            <input id="password" type="password" class="sp-ctl @error('password') is-bad @enderror" name="password"
                   required autocomplete="new-password" minlength="8" autofocus aria-describedby="password-hint">
            <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
          </div>
          <p class="sp-hint" id="password-hint">At least 8 characters, with letters and numbers.</p>
          @error('password')
          <p class="sp-err" role="alert">{{ $message }}</p>
          @enderror
        </div>

        <div class="sp-fld">
          <label for="password_confirmation">Type it again</label>
          <div class="sp-pw form-password-toggle">
            <input id="password_confirmation" type="password" class="sp-ctl" name="password_confirmation"
                   required autocomplete="new-password">
            <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
          </div>
        </div>

        <button type="submit" class="sp-button sp-go">Set password</button>
      </form>

      <p class="sp-auth-foot">
        This link expires {{ $expiresAt->diffForHumans() }} and works once.
      </p>
    </div>
  </main>
@endsection
