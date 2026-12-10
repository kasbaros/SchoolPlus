@extends('layouts/blankLayout')

@section('title', 'Link no longer works')

@section('content')
  <main class="sp-page sp-auth">
    <div class="sp-auth-card">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros', ["width" => 200, "withbg" => 'var(--bs-primary)'])</span>
      </div>
      <h1 class="sp-auth-title">This link no longer works</h1>
      <p class="sp-auth-lede">
        Set-up links work once and expire after {{ \App\Services\users\StaffAccountService::LINK_HOURS / 24 }} days.
        If you've already set your password, sign in. Otherwise, ask your school administrator to send a new link.
      </p>
      <a href="{{ route('auth-login-basic') }}" class="sp-button sp-go">Go to sign in</a>
    </div>
  </main>
@endsection
