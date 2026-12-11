@extends('layouts/authLayout')

@section('title', 'Set up your account')

@if($schoolName)
  @section('auth-pitch', 'Welcome to ' . $schoolName . ' on SchoolPlus.')
@endif

@section('content')
  <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-user-check"></i></div>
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
    <p class="sp-auth-note" role="note"><i class="bx bx-info-circle" aria-hidden="true"></i>
      <span>You're signed in on this browser as {{ $signedInAs }}. Setting this password doesn't change that account.</span></p>
  @endif

  <form class="sp-auth-form" method="POST" action="{{ route('account.setup.store', $token) }}" data-spa-busy>
    @csrf

    <div class="sp-fld">
      <label for="email">Your sign-in email</label>
      <input id="email" type="email" class="sp-ctl" value="{{ $user->email }}" autocomplete="username" readonly>
    </div>

    <div class="sp-fld">
      <label for="password">New password</label>
      <div class="sp-pw">
        <input id="password" type="password" class="sp-ctl @error('password') is-bad @enderror" name="password"
               required autocomplete="new-password" minlength="8" autofocus
               aria-describedby="password-hint @error('password') password-err @enderror"
               @error('password') aria-invalid="true" @enderror>
        <button type="button" class="spa-eye" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide" aria-hidden="true"></i></button>
      </div>
      <p class="sp-hint" id="password-hint">At least 8 characters, with letters and numbers.</p>
      <p class="spa-caps" role="status"><i class="bx bx-up-arrow-alt" aria-hidden="true"></i> Caps Lock is on</p>
      @error('password')
      <p class="sp-err" id="password-err" role="alert">{{ $message }}</p>
      @enderror
    </div>

    <div class="sp-fld">
      <label for="password_confirmation">Type it again</label>
      <div class="sp-pw">
        <input id="password_confirmation" type="password" class="sp-ctl" name="password_confirmation"
               required autocomplete="new-password">
        <button type="button" class="spa-eye" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide" aria-hidden="true"></i></button>
      </div>
    </div>

    <button type="submit" class="sp-button sp-go" data-busy-label="Saving…">Set password</button>
  </form>

  <p class="sp-auth-foot">
    <i class="bx bx-time-five" aria-hidden="true"></i> This link expires {{ $expiresAt->diffForHumans() }} and works once.
  </p>
@endsection
