@extends('layouts/blankLayout')

@section('title', 'Authenticator code - SchoolPlus')

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-mobile-alt"></i></div>
      <h1 class="sp-auth-title">Enter your authenticator code</h1>
      <p class="sp-auth-lede">Open Google Authenticator, Microsoft Authenticator or a similar app and type the 6-digit code shown for SchoolPlus. It changes every 30 seconds.</p>

      <form id="formAuthentication" class="sp-auth-form" action="{{ route('2fa.authenticate') }}" method="POST" data-sp-busy>
        @csrf
        @include('_partials.otp-input', ['name' => '2fa_code', 'label' => 'Authenticator code'])
        <button class="sp-button sp-go" type="submit" data-busy-label="Verifying…">Verify</button>
      </form>

      <p class="sp-auth-alt">
        <span>Code not accepted? Check your phone's clock is set automatically.</span>
      </p>

      @include('_partials.2fa-foot')
    </div>
  </main>
@endsection

@section('page-script')
  <script src="{{ asset('assets/js/sp-otp.js') }}" defer></script>
@endsection
