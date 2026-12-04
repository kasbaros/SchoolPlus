@extends('layouts/contentNavbarLayout')
@section('title', 'TwoFactor Notice')

{{--@section('content')--}}
{{--  <div>--}}
{{--    <h2>Two-Factor Authentication Needed</h2>--}}
{{--    <p>Please set up your Two-Factor Authentication to continue.</p>--}}
{{--    <a href="{{ route('2fa.setup') }}">Set up Two-Factor Authentication</a>--}}
{{--  </div>--}}
{{--@endsection--}}

@section('content')
  <div class="sp-page sp-2fa">
    <x-sp.page-header eyebrow="Account security" title="Two-factor authentication needed"
                      lede="Please set up two-factor authentication to continue." />

    <section class="sp-box">
      <div class="sp-box-body sp-2fa-body">
        <p class="sp-note"><i class="bx bx-shield-quarter" aria-hidden="true"></i>
          <span><strong>Why this matters</strong>A second step keeps fee records safe even if your password leaks.</span>
        </p>
        <a class="sp-button sp-go" href="{{ route('two-factor.setup', ['method' => 'email']) }}">
          <i class="bx bx-lock-alt"></i> Set up two-factor authentication
        </a>
      </div>
    </section>
  </div>
@endsection
