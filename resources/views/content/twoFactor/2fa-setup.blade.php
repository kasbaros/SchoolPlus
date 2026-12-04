@extends('layouts/contentNavbarLayout')
@section('title', 'TwoFactor Setup')

@section('content')
  <div class="sp-page sp-2fa">
    <x-sp.page-header eyebrow="Account security" title="Set up two-factor authentication"
                      lede="Scan this QR code using your authentication app." />

    <section class="sp-box">
      <div class="sp-box-body sp-2fa-body">
        <div class="sp-qr"><img src="{{ $QR_Image }}" alt="QR code for your authenticator app"></div>
        <form method="POST" action="{{ route('2fa.verify-setup') }}" class="sp-auth-form">
          @csrf
          <input type="hidden" name="method" value="qr">
          <div class="sp-fld">
            <label for="verify_code">Verification code <span class="req">*</span></label>
            <input type="text" class="sp-ctl sp-code" id="verify_code" name="verification_code" placeholder="000000"
                   inputmode="numeric" autocomplete="one-time-code">
            <p class="sp-hint">Enter the 6-digit code your app shows.</p>
          </div>
          <button type="submit" class="sp-button sp-go">Enable two-factor authentication</button>
        </form>
      </div>
    </section>
  </div>
@endsection
