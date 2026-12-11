@extends('layouts/authLayout')

@section('title', 'School Plus | Reset Password')

@section('content')
  <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-lock-open-alt"></i></div>
  <h1 class="sp-auth-title">Set a new password</h1>
  <p class="sp-auth-lede">Confirm your email and choose a new password for your account.</p>

  <form class="sp-auth-form" method="POST" action="{{ route('password.update') }}" data-spa-busy>
    @csrf

    <input type="hidden" name="token" value="{{ $token }}">

    <div class="sp-fld">
      <label for="email">{{ __('Email Address') }}</label>
      <input id="email" type="email" class="sp-ctl @error('email') is-invalid is-bad @enderror" name="email"
             value="{{ $email ?? old('email') }}" required autocomplete="email" autofocus
             @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
      @error('email')
      <p class="sp-err" id="email-err" role="alert">{{ $message }}</p>
      @enderror
    </div>

    <div class="sp-fld">
      <label for="password">{{ __('Password') }}</label>
      <div class="sp-pw">
        <input id="password" type="password" class="sp-ctl @error('password') is-invalid is-bad @enderror"
               name="password" required autocomplete="new-password"
               @error('password') aria-invalid="true" aria-describedby="password-err" @enderror>
        <button type="button" class="spa-eye" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide" aria-hidden="true"></i></button>
      </div>
      <p class="spa-caps" role="status"><i class="bx bx-up-arrow-alt" aria-hidden="true"></i> Caps Lock is on</p>
      @error('password')
      <p class="sp-err" id="password-err" role="alert">{{ $message }}</p>
      @enderror
    </div>

    <div class="sp-fld">
      <label for="password-confirm">{{ __('Confirm Password') }}</label>
      <div class="sp-pw">
        <input id="password-confirm" type="password" class="sp-ctl" name="password_confirmation"
               required autocomplete="new-password">
        <button type="button" class="spa-eye" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide" aria-hidden="true"></i></button>
      </div>
    </div>

    <button type="submit" class="sp-button sp-go" data-busy-label="Saving…">{{ __('Reset Password') }}</button>
  </form>

  <p class="sp-auth-foot">
    <a href="{{url('auth/login-basic')}}"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back to sign in</a>
  </p>
@endsection
