@extends('layouts/blankLayout')

@section('title', 'Sign in | ' . config('variables.templateName'))

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <h1 class="sp-auth-title">Sign in to {{ config('variables.templateName') }}</h1>
      <p class="sp-auth-lede">Use your email address or username and your password.</p>

      <form id="formAuthentication" class="sp-auth-form" action="{{url('auth/login-basic')}}" method="POST">
        @csrf
        <div class="sp-fld">
          <label for="email-username">Email or username</label>
          <input type="text" class="sp-ctl @error('email-username') is-bad @enderror" id="email-username" name="email-username"
                 placeholder="you@school.ac.ug" value="{{ old('email-username') }}" autocomplete="username" autofocus>
          @error('email-username')
          <p class="sp-err">{{ $message }}</p>
          @enderror
        </div>
        <div class="sp-fld">
          <div class="sp-auth-row">
            <label class="lab" for="password">Password</label>
            <a class="sp-auth-link" href="{{url('auth/forgot-password-basic')}}">Forgot password?</a>
          </div>
          <div class="sp-pw form-password-toggle">
            <input type="password" id="password" class="sp-ctl @error('password') is-bad @enderror" name="password"
                   placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                   autocomplete="current-password" aria-describedby="password" />
            <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
          </div>
          @error('password')
          <p class="sp-err">{{ $message }}</p>
          @enderror
        </div>
        <label class="sp-check" for="remember-me">
          <input type="checkbox" id="remember-me" name="remember-me"> Keep me signed in
        </label>
        <button class="sp-button sp-go" type="submit">Sign in</button>
      </form>
    </div>
  </main>
@endsection
