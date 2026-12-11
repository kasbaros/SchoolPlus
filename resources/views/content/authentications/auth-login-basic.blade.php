@extends('layouts/authLayout')

@section('title', 'Sign in | ' . config('variables.templateName'))

@section('content')
  <h1 class="sp-auth-title">Welcome back</h1>
  <p class="sp-auth-lede">Sign in to {{ config('variables.templateName') }} with your email or username.</p>

  <form id="formAuthentication" class="sp-auth-form" action="{{url('auth/login-basic')}}" method="POST" data-spa-busy>
    @csrf
    <div class="sp-fld">
      <label for="email-username">Email or username</label>
      <input type="text" class="sp-ctl @error('email-username') is-bad @enderror" id="email-username" name="email-username"
             placeholder="you@school.ac.ug" value="{{ old('email-username') }}" autocomplete="username" autofocus
             @error('email-username') aria-invalid="true" aria-describedby="email-username-err" @enderror>
      @error('email-username')
      <p class="sp-err" id="email-username-err">{{ $message }}</p>
      @enderror
    </div>
    <div class="sp-fld">
      <div class="sp-auth-row">
        <label class="lab" for="password">Password</label>
        <a class="sp-auth-link" href="{{url('auth/forgot-password-basic')}}">Forgot password?</a>
      </div>
      <div class="sp-pw">
        <input type="password" id="password" class="sp-ctl @error('password') is-bad @enderror" name="password"
               autocomplete="current-password"
               @error('password') aria-invalid="true" aria-describedby="password-err" @enderror />
        <button type="button" class="spa-eye" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide" aria-hidden="true"></i></button>
      </div>
      <p class="spa-caps" role="status"><i class="bx bx-up-arrow-alt" aria-hidden="true"></i> Caps Lock is on</p>
      @error('password')
      <p class="sp-err" id="password-err">{{ $message }}</p>
      @enderror
    </div>
    <label class="sp-check" for="remember-me">
      <input type="checkbox" id="remember-me" name="remember-me"> Keep me signed in on this device
    </label>
    <button class="sp-button sp-go" type="submit" data-busy-label="Signing in…">Sign in</button>
  </form>

  <p class="sp-auth-foot">Trouble signing in? Ask your school's SchoolPlus administrator.</p>
@endsection
