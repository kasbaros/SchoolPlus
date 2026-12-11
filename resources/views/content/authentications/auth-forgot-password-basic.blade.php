@extends('layouts/authLayout')

@section('title', 'School Plus | Forgot Password')

@section('content')
  <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-key"></i></div>
  <h1 class="sp-auth-title">Forgot your password?</h1>
  <p class="sp-auth-lede">Enter the email on your account and we'll send you a link to set a new one.</p>

  <form id="formAuthentication" class="sp-auth-form" action="{{ route('password.email') }}" method="POST" data-spa-busy>
    @csrf
    <div class="sp-fld">
      <label for="email">Email</label>
      <input type="email" class="sp-ctl @error('email') is-invalid is-bad @enderror" id="email" name="email"
             value="{{ old('email') }}" placeholder="you@school.ac.ug" autocomplete="email" required autofocus
             @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
      @error('email')
      <p class="sp-err" id="email-err" role="alert">{{ $message }}</p>
      @enderror
    </div>
    <button class="sp-button sp-go" type="submit" data-busy-label="Sending link…">Send reset link</button>
  </form>

  <p class="sp-auth-foot">
    <a href="{{url('auth/login-basic')}}"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back to sign in</a>
  </p>
@endsection
