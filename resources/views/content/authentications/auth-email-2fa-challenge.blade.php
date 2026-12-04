@extends('layouts/blankLayout')

@section('title', 'Email code - SchoolPlus')

@php
  $codeSent = !empty($sentAt) || session('2fa_code_sent');
  $cooldownUntil = !empty($sentAt) ? $sentAt + 60 : 0;
  $to = $maskedEmail ?? null;
@endphp

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-envelope"></i></div>

      @if($codeSent)
        <h1 class="sp-auth-title">Check your email</h1>
        <p class="sp-auth-lede">
          We sent a 6-digit code to <span class="sp-mono">{{ $to ?: 'your email address' }}</span>.
          It expires in 10 minutes.
        </p>

        <form id="verificationForm" class="sp-auth-form" action="{{ route('2fa.email.verify') }}" method="POST" data-sp-busy>
          @csrf
          @include('_partials.otp-input', ['name' => 'code', 'label' => 'Verification code'])
          <button class="sp-button sp-go" type="submit" data-busy-label="Verifying…">Verify</button>
        </form>

        <div class="sp-auth-alt">
          <span>Didn't get it? Check spam.</span>
          <form action="{{ route('2fa.email.resend') }}" method="POST" data-sp-busy>
            @csrf
            <button type="submit" class="sp-linkbtn" data-cooldown-until="{{ $cooldownUntil }}">Resend code</button>
          </form>
        </div>
      @else
        <h1 class="sp-auth-title">Get a code by email</h1>
        <p class="sp-auth-lede">
          We'll send a 6-digit code to <span class="sp-mono">{{ $to ?: 'the email on your account' }}</span> to confirm it's you.
        </p>
        <form id="sendInitialCodeForm" class="sp-auth-form" action="{{ route('2fa.email.send') }}" method="POST" data-sp-busy>
          @csrf
          <button class="sp-button sp-go" type="submit" data-busy-label="Sending…">Send code</button>
        </form>
      @endif

      @include('_partials.2fa-foot')
    </div>
  </main>
@endsection

@section('page-script')
  <script src="{{ asset('assets/js/sp-otp.js') }}" defer></script>
@endsection
