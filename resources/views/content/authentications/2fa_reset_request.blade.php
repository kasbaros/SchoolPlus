@extends('layouts/authLayout')

@section('title', 'Request 2FA reset')

@section('content')
  <div class="sp-auth-mark" aria-hidden="true"><i class="bx bx-shield-quarter"></i></div>
  <h1 class="sp-auth-title">{{ __('Request 2FA Reset') }}</h1>
  <p class="sp-auth-lede">Lost access to your second factor? Ask for a reset and we'll email you the next steps.</p>
  <form class="sp-auth-form" method="POST" action="{{ route('2fa.reset.request') }}" data-spa-busy>
    @csrf
    <button type="submit" class="sp-button sp-go" data-busy-label="Sending…">Request 2FA reset</button>
  </form>
@endsection
