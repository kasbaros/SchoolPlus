@extends('layouts/blankLayout')

@section('title', 'School Plus | Forgot Password')

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <h1 class="sp-auth-title">Forgot your password?</h1>
      <p class="sp-auth-lede">Enter the email on your account and we'll send you a link to set a new one.</p>

      <form id="formAuthentication" class="sp-auth-form" action="{{ route('password.email') }}" method="POST">
        @csrf
        <div class="sp-fld">
          <label for="email">Email</label>
          <input type="email" class="sp-ctl @error('email') is-invalid is-bad @enderror" id="email" name="email"
                 value="{{ old('email') }}" placeholder="you@school.ac.ug" autocomplete="email" required autofocus>
          @error('email')
          <p class="sp-err" role="alert">{{ $message }}</p>
          @enderror
        </div>
        <button class="sp-button sp-go">Send reset link</button>
      </form>

      <p class="sp-auth-foot">
        <a href="{{url('auth/login-basic')}}"><i class="bx bx-chevron-left"></i> Back to sign in</a>
      </p>
    </div>
  </main>
@endsection
