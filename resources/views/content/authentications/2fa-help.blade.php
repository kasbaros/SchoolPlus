@extends('layouts/authLayout')

@section('title', 'Reset two-factor sign-in')

@section('content')
  <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-shield-quarter"></i></div>
  <h1 class="sp-auth-title">Reset two-factor sign-in</h1>
  <p class="sp-auth-lede">Enter the email on your account. We'll send a link to reset your two-factor authentication.</p>
  <form class="sp-auth-form" method="POST" action="{{ route('2fa.help.post') }}" data-spa-busy>
    @csrf
    <div class="sp-fld">
      <label for="email">{{ __('E-Mail Address') }}</label>
      <input id="email" type="email" class="sp-ctl @error('email') is-invalid is-bad @enderror" name="email"
             value="{{ old('email') }}" required autocomplete="email" autofocus
             @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
      @error('email')
      <p class="sp-err" id="email-err" role="alert">{{ $message }}</p>
      @enderror
    </div>
    <button type="submit" class="sp-button sp-go" data-busy-label="Sending link…">{{ __('Send 2FA Reset Link') }}</button>
  </form>
  <p class="sp-auth-foot">
    <a href="{{url('auth/login-basic')}}"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back to sign in</a>
  </p>
@endsection
