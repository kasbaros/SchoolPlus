@extends('layouts/authLayout')

@section('title', 'Link no longer works')

@section('content')
  <div class="sp-auth-mark is-warn" aria-hidden="true"><i class="bx bx-link-alt"></i></div>
  <h1 class="sp-auth-title">This link no longer works</h1>
  <p class="sp-auth-lede">
    Set-up links work once and expire after {{ \App\Services\users\StaffAccountService::LINK_HOURS / 24 }} days.
    If you've already set your password, sign in. Otherwise, ask your school administrator to send a new link.
  </p>
  <a href="{{ route('auth-login-basic') }}" class="sp-button sp-go sp-auth-cta">Go to sign in</a>
@endsection
