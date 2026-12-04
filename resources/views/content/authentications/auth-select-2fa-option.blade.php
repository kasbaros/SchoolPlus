@extends('layouts/blankLayout')

@section('title', 'Choose how to verify - SchoolPlus')

@php
  $methods = $methods ?? [];
  $current = $current ?? null;
  $info = [
    'qr' => [
      'icon' => 'bx-mobile-alt',
      'title' => 'Authenticator app',
      'text' => 'Type the 6-digit code from your app.',
    ],
    'email' => [
      'icon' => 'bx-envelope',
      'title' => 'Email code',
      'text' => !empty($maskedEmail) ? 'We send a code to ' . $maskedEmail . '.' : 'We send a code to your email.',
    ],
  ];
@endphp

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros',["width"=>200,"withbg"=>'var(--bs-primary)'])</span>
      </div>
      <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-shield-quarter"></i></div>
      <h1 class="sp-auth-title">How do you want to verify?</h1>
      <p class="sp-auth-lede">Your account has two ways to confirm it's you. Pick one for this sign-in.</p>

      <form method="POST" action="{{ route('2fa.choose') }}" class="sp-auth-methods" data-sp-busy>
        @csrf
        @foreach($methods as $m)
          @continue(!isset($info[$m]))
          <button type="submit" name="method" value="{{ $m }}" class="sp-auth-method">
            <span class="ico" aria-hidden="true"><i class="bx {{ $info[$m]['icon'] }}"></i></span>
            <span>
              <strong>
                {{ $info[$m]['title'] }}
                @if($current === $m)<span class="tag">Current</span>@endif
              </strong>
              <small>{{ $info[$m]['text'] }}</small>
            </span>
            <i class="bx bx-chevron-right go" aria-hidden="true"></i>
          </button>
        @endforeach
      </form>

      <details class="sp-auth-help">
        <summary><i class="bx bx-chevron-right" aria-hidden="true"></i> Which should I choose?</summary>
        <dl>
          <div>
            <dt>Authenticator app</dt>
            <dd>Fastest, and works without internet on your phone. Use it if you have the app set up.</dd>
          </div>
          <div>
            <dt>Email code</dt>
            <dd>Handy when your phone isn't with you. The code can take a minute to arrive and expires after 10 minutes.</dd>
          </div>
        </dl>
      </details>

      @include('_partials.2fa-foot', ['showSwitch' => false])
    </div>
  </main>
@endsection

@section('page-script')
  <script src="{{ asset('assets/js/sp-otp.js') }}" defer></script>
@endsection
