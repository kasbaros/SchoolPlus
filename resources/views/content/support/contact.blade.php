@extends('layouts/contentNavbarLayout')

@section('title', 'Contact support')

@php
  $s = config('support');
  $school = auth()->user()?->school?->name;
@endphp

@section('content')
<div class="sp-page">
  <x-sp.page-header title="Contact support" lede="Questions about SchoolPlus, a problem with a page, or a change you need: reach the {{ $s['company'] ?: 'SchoolPlus' }} team here.">
    @if ($s['email'])
      <x-slot:actions>
        <a href="mailto:{{ $s['email'] }}?subject={{ rawurlencode('SchoolPlus support' . ($school ? ' – ' . $school : '')) }}" class="sp-button sp-go"><i class="bx bx-envelope" aria-hidden="true"></i>Email support</a>
      </x-slot:actions>
    @endif
  </x-sp.page-header>

  @include('content.support._frame')

  <div class="spx-cols">
    <x-sp.box title="How to reach us" id="spxReach">
      <dl class="sp-facts spx-facts">
        <dt>Company</dt>
        <dd>@if ($s['company']){{ $s['company'] }}@else<x-support.ph label="Company name" />@endif</dd>

        <dt>Email</dt>
        <dd>@if ($s['email'])<a href="mailto:{{ $s['email'] }}">{{ $s['email'] }}</a>@else<x-support.ph label="Support email" />@endif</dd>

        <dt>Phone</dt>
        <dd>@if ($s['phone'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $s['phone']) }}">{{ $s['phone'] }}</a>@else<x-support.ph label="Support phone" />@endif</dd>

        @if ($s['whatsapp'])
          <dt>WhatsApp</dt>
          <dd><a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $s['whatsapp']) }}" target="_blank" rel="noopener">{{ $s['whatsapp'] }}</a></dd>
        @endif

        <dt>Hours</dt>
        <dd>@if ($s['hours']){{ $s['hours'] }}@else<x-support.ph label="Support hours" />@endif</dd>

        <dt>Address</dt>
        <dd>@if ($s['address']){{ $s['address'] }}@else<x-support.ph label="Office address" />@endif</dd>

        <dt>Website</dt>
        <dd>@if ($s['website'])<a href="{{ $s['website'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $s['website']) }}</a>@else<x-support.ph label="Company website" />@endif</dd>
      </dl>
    </x-sp.box>

    <x-sp.box title="Help us help you faster" id="spxTips">
      <p class="sp-muted mb-2">When you write, include:</p>
      <ul class="sp-muted ps-3 mb-3" style="display:grid; gap:.3rem;">
        <li>Your school's name{{ $school ? ' (' . $school . ')' : '' }} and your own name.</li>
        <li>The page you were on, and what you were trying to do.</li>
        <li>The student's name or admission number, if it's about a student.</li>
        <li>A screenshot of any error message.</li>
      </ul>
      <p class="sp-muted mb-0">Never send passwords or sign-in codes. Support will never ask for them.</p>
    </x-sp.box>
  </div>

  <p class="sp-muted mt-3" style="font-size:.8125rem;">Looking for how to do something? Try the <a href="{{ route('support.help') }}">Help Center</a> first.</p>
</div>
@endsection
