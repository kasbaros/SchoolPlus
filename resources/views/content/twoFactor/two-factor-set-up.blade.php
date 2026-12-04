@extends('layouts/contentNavbarLayout')
@section('title', 'Email 2FA setup')

@section('content')
  <div class="sp-page sp-2fa">
    <x-sp.page-header eyebrow="Account security" title="Two-factor authentication setup" />


    <section class="sp-box">
      <header>
        <div>
          <h2>Method: {{ ucfirst($method) }}</h2>
          @if ($method === 'email')
            <p>We will send a verification code to your registered email address.</p>
          @endif
        </div>
      </header>
      <div class="sp-box-body sp-2fa-body">
        <form action="{{ route('two-factor.enable', [$method]) }}" method="POST" class="sp-auth-form">
          @csrf
          <div id="auth-methods" class="sp-auth-form">
            @if ($method === 'email')
              <div class="sp-fld">
                <label for="recovery_email">Recovery email address <span class="req">*</span></label>
                <input type="email" class="sp-ctl" id="recovery_email" name="recovery_email"
                       value="{{ old('recovery_email', auth()->user()->email) }}" autocomplete="email" required>
              </div>
              <button type="submit" class="sp-button sp-go">Enable 2FA</button>
            @endif
          </div>
        </form>

        @if($method === 'email')
          <hr class="sp-auth-sep">
          <form action="{{ route('two-factor.verify', [$method]) }}" method="POST" class="sp-auth-form">
            @csrf
            <div class="sp-fld">
              <label for="verification_code">Verification code <span class="req">*</span></label>
              <input type="text" class="sp-ctl sp-code" id="verification_code" name="verification_code"
                     placeholder="000000" inputmode="numeric" autocomplete="one-time-code" required>
              <p class="sp-hint">Enter the code you received by email.</p>
            </div>
            <button type="submit" class="sp-button sp-go">Verify</button>
          </form>
        @endif
      </div>
    </section>
  </div>
@endsection
