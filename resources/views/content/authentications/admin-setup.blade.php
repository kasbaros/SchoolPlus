@extends('layouts/authLayout')

@section('title', 'Complete account setup')

@section('content')
  <ol class="spa-steps" aria-label="Setup progress">
    <li class="is-now"><span>1</span> Password</li>
    <li><span>2</span> Two-factor sign-in</li>
  </ol>
  <h1 class="sp-auth-title">Finish setting up your account</h1>
  <p class="sp-auth-lede">Replace the one-time password with your own. You'll set up two-factor sign-in next.</p>

  <form id="formAuthentication" class="sp-auth-form" action="{{ route('completeSetup') }}" method="POST" data-spa-busy>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="spa-pair">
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
        <input type="email" class="sp-ctl" id="email" name="email" value="{{ $user->email }}" autocomplete="username" readonly>
        @error('email')
        <p class="sp-err">{{ $message }}</p>
        @enderror
      </div>
    </div>
    <div class="sp-fld">
      <label for="one_time_password">One-time password <span class="req">*</span></label>
      <div class="sp-pw">
        <input type="password" class="sp-ctl @error('one_time_password') is-bad @enderror" id="one_time_password" name="one_time_password"
               placeholder="From your welcome email" autocomplete="one-time-code" required
               @error('one_time_password') aria-invalid="true" aria-describedby="otp-err" @enderror>
        <button type="button" class="spa-eye" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide" aria-hidden="true"></i></button>
      </div>
      @error('one_time_password')
      <p class="sp-err" id="otp-err">{{ $message }}</p>
      @enderror
    </div>
    <div class="sp-fld">
      <label for="password">New password <span class="req">*</span></label>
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

    <button class="sp-button sp-go" type="submit" data-busy-label="Saving…">Complete setup</button>
  </form>
@endsection
