{{--@extends('layouts/blankLayout')--}}

{{--@section('title', 'Register Basic - Pages')--}}

{{--@section('page-style')--}}
{{--  <!-- Page -->--}}
{{--  <link rel="stylesheet" href="{{asset('assets/vendor/css/pages/page-auth.css')}}">--}}
{{--@endsection--}}


{{--@section('content')--}}
{{--  <div class="container-xxl">--}}
{{--    <div class="authentication-wrapper authentication-basic container-p-y">--}}
{{--      <div class="authentication-inner">--}}
{{--        <!-- Register Card -->--}}
{{--        <div class="card">--}}
{{--          <div class="card-body">--}}
{{--            <!-- Logo -->--}}
{{--            <div class="app-brand justify-content-center">--}}
{{--              <a href="#" class="app-brand-link gap-2">--}}
{{--                <span--}}
{{--                  class="app-brand-logo demo">@include('_partials.macros',["width"=>25,"withbg"=>'var(--bs-primary)'])</span>--}}
{{--                <span class="app-brand-text demo text-body fw-bold">{{config('variables.templateName')}}</span>--}}
{{--              </a>--}}
{{--            </div>--}}
{{--            <!-- Flash message -->--}}
{{--            @if (session('success'))--}}
{{--              <div class="alert alert-success alert-dismissible fade show" role="alert">--}}
{{--                {{ session('success') }}--}}
{{--                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>--}}
{{--              </div>--}}
{{--            @endif--}}

{{--            @if (session('error'))--}}
{{--              <div class="alert alert-danger alert-dismissible fade show" role="alert">--}}
{{--                {{ session('error') }}--}}
{{--                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>--}}
{{--              </div>--}}
{{--            @endif--}}

{{--            @if ($errors->any())--}}
{{--              <div class="alert alert-danger alert-dismissible fade show" role="alert">--}}
{{--                <ul>--}}
{{--                  @foreach ($errors->all() as $error)--}}
{{--                    <li>{{ $error }}</li>--}}
{{--                  @endforeach--}}
{{--                </ul>--}}
{{--                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>--}}
{{--              </div>--}}
{{--            @endif--}}

{{--            <!-- /Logo -->--}}
{{--            <h4 class="mb-2 text-center">Adventure starts here 🚀</h4>--}}
{{--            <p class="mb-4 text-center">Make your app management easy and fun!</p>--}}

{{--            <form id="formAuthentication" class="mb-3" action="{{url('auth/register-basic')}}" method="POST">--}}
{{--              @csrf--}}
{{--              <div class="mb-3">--}}
{{--                <label for="username" class="form-label">Username</label>--}}
{{--                <input type="text" class="form-control" id="username" name="name" placeholder="Enter your username"--}}
{{--                       autofocus required>--}}
{{--              </div>--}}
{{--              <div class="mb-3">--}}
{{--                <label for="email" class="form-label">Email</label>--}}
{{--                <input type="text" class="form-control" id="email" name="email" placeholder="Enter your email" required>--}}
{{--              </div>--}}
{{--              <div class="mb-3 form-password-toggle">--}}
{{--                <label class="form-label" for="password">Password</label>--}}
{{--                <div class="input-group input-group-merge">--}}
{{--                  <input type="password" id="password" class="form-control" name="password"--}}
{{--                         placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"--}}
{{--                         aria-describedby="password" required />--}}
{{--                  <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <div class="mb-3 form-password-toggle">--}}
{{--                <label class="form-label" for="password_confirmation">Confirm Password</label>--}}
{{--                <div class="input-group input-group-merge">--}}
{{--                  <input type="password" id="password_confirmation" class="form-control" name="password_confirmation"--}}
{{--                         placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"--}}
{{--                         aria-describedby="password_confirmation" required />--}}
{{--                  <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <div class="mb-3">--}}
{{--                <div class="form-check">--}}
{{--                  <input class="form-check-input" type="checkbox" id="terms-conditions" name="terms">--}}
{{--                  <label class="form-check-label" for="terms-conditions">--}}
{{--                    I agree to--}}
{{--                    <a href="javascript:void(0);">privacy policy & terms</a>--}}
{{--                  </label>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <button class="btn btn-primary d-grid w-100">--}}
{{--                Sign up--}}
{{--              </button>--}}
{{--            </form>--}}

{{--            <p class="text-center">--}}
{{--              <span>Already have an account?</span>--}}
{{--              <a href="{{url('auth/login-basic')}}">--}}
{{--                <span>Sign in instead</span>--}}
{{--              </a>--}}
{{--            </p>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--        <!-- Register Card -->--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </div>--}}
{{--@endsection--}}

@extends('layouts/blankLayout')

@section('title', 'Register Basic - Pages')

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <h1 class="sp-auth-title">Create your account</h1>
      <p class="sp-auth-lede">Set up your sign-in details to start managing your school's fees.</p>

      <form id="formAuthentication" class="sp-auth-form" action="{{url('auth/register-basic')}}" method="POST">
        @csrf
        <input type="hidden" name="token" value="{{ request()->get('token') }}">
        <div class="sp-fld">
          <label for="username">Username <span class="req">*</span></label>
          <input type="text" class="sp-ctl @error('name') is-bad @enderror" id="username" name="name" value="{{ old('name') }}"
                 placeholder="e.g. jnamata" autocomplete="username" autofocus required>
          @error('name')
          <p class="sp-err">{{ $message }}</p>
          @enderror
        </div>
        <div class="sp-fld">
          <label for="email">Email <span class="req">*</span></label>
          <input type="text" class="sp-ctl @error('email') is-bad @enderror" id="email" name="email" value="{{ old('email') }}"
                 placeholder="you@school.ac.ug" autocomplete="email" required>
          @error('email')
          <p class="sp-err">{{ $message }}</p>
          @enderror
        </div>
        <div class="sp-fld">
          <label for="password">Password <span class="req">*</span></label>
          <div class="sp-pw form-password-toggle">
            <input type="password" id="password" class="sp-ctl @error('password') is-bad @enderror" name="password"
                   placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                   autocomplete="new-password" aria-describedby="password" required />
            <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
          </div>
          @error('password')
          <p class="sp-err">{{ $message }}</p>
          @enderror
        </div>
        <div class="sp-fld">
          <label for="password_confirmation">Confirm password <span class="req">*</span></label>
          <div class="sp-pw form-password-toggle">
            <input type="password" id="password_confirmation" class="sp-ctl" name="password_confirmation"
                   placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                   autocomplete="new-password" aria-describedby="password_confirmation" required />
            <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
          </div>
        </div>

        <label class="sp-check" for="terms-conditions">
          <input type="checkbox" id="terms-conditions" name="terms">
          <span>I agree to the <a class="sp-auth-link" href="javascript:void(0);">privacy policy &amp; terms</a></span>
        </label>
        @error('terms')
        <p class="sp-err">{{ $message }}</p>
        @enderror
        <button class="sp-button sp-go">Create account</button>
      </form>

      <p class="sp-auth-foot">
        Already have an account? <a href="{{url('auth/login-basic')}}">Sign in instead</a>
      </p>
    </div>
  </main>
@endsection
