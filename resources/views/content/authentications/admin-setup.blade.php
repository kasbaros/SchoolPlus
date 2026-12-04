@extends('layouts/blankLayout')

@section('title', 'Complete account setup')

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <a href="{{ url('/') }}">@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</a>
      </div>
      <h1 class="sp-auth-title">Finish setting up your account</h1>
      <p class="sp-auth-lede">Replace the one-time password with your own. You'll set up two-factor sign-in next.</p>

      <form id="formAuthentication" class="sp-auth-form" action="{{ route('completeSetup') }}" method="POST">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="sp-fld">
          <label for="msacco_number">MSACCO number</label>
          <input type="text" class="sp-ctl" id="msacco_number" name="msacco_number"
                 value="{{ optional($user->school)->msacco_number }}" readonly>
          @error('msacco_number')
          <p class="sp-err">{{ $message }}</p>
          @enderror
        </div>
        <div class="sp-fld">
          <label for="email">Email</label>
          <input type="email" class="sp-ctl" id="email" name="email" value="{{ $user->email }}" readonly>
          @error('email')
          <p class="sp-err">{{ $message }}</p>
          @enderror
        </div>
        <div class="sp-fld">
          <label for="one_time_password">One-time password <span class="req">*</span></label>
          <input type="password" class="sp-ctl @error('one_time_password') is-bad @enderror" id="one_time_password" name="one_time_password"
                 placeholder="From your welcome email" autocomplete="one-time-code" required>
          @error('one_time_password')
          <p class="sp-err">{{ $message }}</p>
          @enderror
        </div>
        <div class="sp-fld">
          <label for="password">New password <span class="req">*</span></label>
          <div class="sp-pw form-password-toggle">
            <input type="password" id="password" class="sp-ctl" name="password"
                   placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                   autocomplete="new-password" aria-describedby="password" required />
            <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
          </div>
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

        <button class="sp-button sp-go">Complete setup</button>
      </form>
    </div>
  </main>
@endsection
