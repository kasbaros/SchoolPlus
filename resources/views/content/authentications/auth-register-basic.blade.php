@extends('layouts/authLayout')

@section('title', 'Create your account')

@section('content')
  <h1 class="sp-auth-title">Create your account</h1>
  <p class="sp-auth-lede">Set up your sign-in details to start managing your school's fees.</p>

  <form id="formAuthentication" class="sp-auth-form" action="{{url('auth/register-basic')}}" method="POST" data-spa-busy>
    @csrf
    <input type="hidden" name="token" value="{{ request()->get('token') }}">
    <div class="spa-pair">
      <div class="sp-fld">
        <label for="username">Username <span class="req">*</span></label>
        <input type="text" class="sp-ctl @error('name') is-bad @enderror" id="username" name="name" value="{{ old('name') }}"
               placeholder="e.g. jnamata" autocomplete="username" autofocus required
               @error('name') aria-invalid="true" aria-describedby="name-err" @enderror>
        @error('name')
        <p class="sp-err" id="name-err">{{ $message }}</p>
        @enderror
      </div>
      <div class="sp-fld">
        <label for="email">Email <span class="req">*</span></label>
        <input type="text" class="sp-ctl @error('email') is-bad @enderror" id="email" name="email" value="{{ old('email') }}"
               placeholder="you@school.ac.ug" autocomplete="email" required
               @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
        @error('email')
        <p class="sp-err" id="email-err">{{ $message }}</p>
        @enderror
      </div>
    </div>
    <div class="sp-fld">
      <label for="password">Password <span class="req">*</span></label>
      <div class="sp-pw">
        <input type="password" id="password" class="sp-ctl @error('password') is-bad @enderror" name="password"
               autocomplete="new-password" required
               @error('password') aria-invalid="true" aria-describedby="password-err" @enderror />
        <button type="button" class="spa-eye" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide" aria-hidden="true"></i></button>
      </div>
      <p class="spa-caps" role="status"><i class="bx bx-up-arrow-alt" aria-hidden="true"></i> Caps Lock is on</p>
      @error('password')
      <p class="sp-err" id="password-err">{{ $message }}</p>
      @enderror
    </div>
    <div class="sp-fld">
      <label for="password_confirmation">Confirm password <span class="req">*</span></label>
      <div class="sp-pw">
        <input type="password" id="password_confirmation" class="sp-ctl" name="password_confirmation"
               autocomplete="new-password" required />
        <button type="button" class="spa-eye" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide" aria-hidden="true"></i></button>
      </div>
    </div>

    <label class="sp-check" for="terms-conditions">
      <input type="checkbox" id="terms-conditions" name="terms">
      <span>I agree to the <a class="sp-auth-link" href="javascript:void(0);">privacy policy &amp; terms</a></span>
    </label>
    @error('terms')
    <p class="sp-err">{{ $message }}</p>
    @enderror
    <button class="sp-button sp-go" type="submit" data-busy-label="Creating account…">Create account</button>
  </form>

  <p class="sp-auth-foot">
    Already have an account? <a href="{{url('auth/login-basic')}}">Sign in instead</a>
  </p>
@endsection
