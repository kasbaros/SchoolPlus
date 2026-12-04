@extends('layouts/blankLayout')

@section('title', 'School Plus | Reset Password')

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <h1 class="sp-auth-title">Set a new password</h1>
      <p class="sp-auth-lede">Confirm your email and choose a new password for your account.</p>

      <form class="sp-auth-form" method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="sp-fld">
          <label for="email">{{ __('Email Address') }}</label>
          <input id="email" type="email" class="sp-ctl @error('email') is-invalid is-bad @enderror" name="email"
                 value="{{ $email ?? old('email') }}" required autocomplete="email" autofocus>
          @error('email')
          <p class="sp-err" role="alert">{{ $message }}</p>
          @enderror
        </div>

        <div class="sp-fld">
          <label for="password">{{ __('Password') }}</label>
          <div class="sp-pw form-password-toggle">
            <input id="password" type="password" class="sp-ctl @error('password') is-invalid is-bad @enderror"
                   name="password" required autocomplete="new-password">
            <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
          </div>
          @error('password')
          <p class="sp-err" role="alert">{{ $message }}</p>
          @enderror
        </div>

        <div class="sp-fld">
          <label for="password-confirm">{{ __('Confirm Password') }}</label>
          <div class="sp-pw form-password-toggle">
            <input id="password-confirm" type="password" class="sp-ctl" name="password_confirmation"
                   required autocomplete="new-password">
            <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
          </div>
        </div>

        <button type="submit" class="sp-button sp-go">{{ __('Reset Password') }}</button>
      </form>

      <p class="sp-auth-foot">
        <a href="{{url('auth/login-basic')}}"><i class="bx bx-chevron-left"></i> Back to sign in</a>
      </p>
    </div>
  </main>
@endsection
