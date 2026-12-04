@extends('layouts/blankLayout')

@section('title', 'Two-Factor Authentication Setup - Pages')

@section('content')
  <main class="sp-page sp-auth">
    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <h1 class="sp-auth-title">Reset two-factor sign-in</h1>
      <p class="sp-auth-lede">Enter the email on your account. We'll send a link to reset your two-factor authentication.</p>
      <form class="sp-auth-form" method="POST" action="{{ route('2fa.help.post') }}">
        @csrf
        <div class="sp-fld">
          <label for="email">{{ __('E-Mail Address') }}</label>
          <input id="email" type="email" class="sp-ctl @error('email') is-invalid is-bad @enderror" name="email"
                 value="{{ old('email') }}" required autocomplete="email" autofocus>
          @error('email')
          <p class="sp-err" role="alert">{{ $message }}</p>
          @enderror
        </div>
        <button type="submit" class="sp-button sp-go">{{ __('Send 2FA Reset Link') }}</button>
      </form>
      <p class="sp-auth-foot">
        <a href="{{url('auth/login-basic')}}"><i class="bx bx-chevron-left"></i> Back to sign in</a>
      </p>
    </div>
  </main>
@endsection
