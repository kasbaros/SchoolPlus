@extends('layouts/blankLayout')

@section('title', 'Email code - SchoolPlus')

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-envelope"></i></div>
      <h1 class="sp-auth-title">Check your email</h1>
      <p class="sp-auth-lede">Enter the 6-digit code we sent to your email to finish signing in.</p>

      <form method="POST" action="{{ route('2fa.email.verify') }}" class="sp-auth-form" data-sp-busy>
        @csrf
        @include('_partials.otp-input', ['name' => 'code', 'label' => 'Verification code'])
        <button type="submit" class="sp-button sp-go" data-busy-label="Verifying…">Verify</button>
      </form>

      @include('_partials.2fa-foot')
    </div>
  </main>
@endsection

@section('page-script')
  <script src="{{ asset('assets/js/sp-otp.js') }}" defer></script>
@endsection
