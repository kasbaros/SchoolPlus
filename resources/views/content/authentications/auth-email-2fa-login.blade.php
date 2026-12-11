@extends('layouts/authLayout')

@section('title', 'Email code - SchoolPlus')
@section('auth-pitch', 'One more step keeps every record safe.')
@section('auth-lede', 'Two-factor sign-in means a leaked password alone can never open your school\'s books.')

@section('content')
  <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-envelope"></i></div>
  <h1 class="sp-auth-title">Check your email</h1>
  <p class="sp-auth-lede">Enter the 6-digit code we sent to your email to finish signing in.</p>

  <form method="POST" action="{{ route('2fa.email.verify') }}" class="sp-auth-form" data-sp-busy>
    @csrf
    @include('_partials.otp-input', ['name' => 'code', 'label' => 'Verification code'])
    <button type="submit" class="sp-button sp-go" data-busy-label="Verifying…">Verify</button>
  </form>

  @include('_partials.2fa-foot')
@endsection

@section('page-script')
  <script src="{{ asset('assets/js/sp-otp.js') }}" defer></script>
@endsection
