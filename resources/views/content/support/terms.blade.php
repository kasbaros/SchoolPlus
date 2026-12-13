@extends('layouts/contentNavbarLayout')

@section('title', 'Terms of use')

@php
  $s = config('support');
  $company = $s['company'] ?: 'the SchoolPlus provider';
  $sections = [
    'agreement' => 'The agreement',
    'accounts' => 'Accounts',
    'acceptable' => 'Acceptable use',
    'data' => 'Your school\'s data',
    'fees' => 'Fees and billing',
    'availability' => 'Availability',
    'liability' => 'Liability',
    'ending' => 'Ending the service',
    'law' => 'Governing law',
    'changes' => 'Changes',
  ];
@endphp

@section('content')
<div class="sp-page">
  <x-sp.page-header title="Terms of use" lede="The rules for using SchoolPlus, provided by {{ $company }}.">
    <p class="sp-head-meta mt-2 mb-0">Last updated: @if ($s['legal_updated']){{ $s['legal_updated'] }}@else<x-support.ph label="Date" />@endif</p>
  </x-sp.page-header>

  @include('content.support._frame')

  <div class="spx-doc">
    <div class="sp-note spx-draft" role="note">
      <i class="bx bx-error-circle" aria-hidden="true"></i>
      <span>Draft. The marked sections still need the company's approved legal wording before these terms are relied on.</span>
    </div>

    <ul class="spx-toc">
      @foreach ($sections as $id => $label)<li><a href="#spx-{{ $id }}">{{ $label }}</a></li>@endforeach
    </ul>

    <x-sp.box title="The agreement" id="spx-agreement">
      <p><x-support.ph label="Who the agreement is between (the company and the school), and how it is accepted" /></p>
    </x-sp.box>

    <x-sp.box title="Accounts" id="spx-accounts">
      <p>Each person signs in with their own account. Keep your password and sign-in codes to yourself, and tell your school administrator if you think someone else has used your account.</p>
      <p><x-support.ph label="Who may hold accounts, and the school's responsibility for them" /></p>
    </x-sp.box>

    <x-sp.box title="Acceptable use" id="spx-acceptable">
      <p><x-support.ph label="What users must not do with the service" /></p>
    </x-sp.box>

    <x-sp.box title="Your school's data" id="spx-data">
      <p>See the <a href="{{ route('support.privacy') }}">Privacy notice</a> for what SchoolPlus stores.</p>
      <p><x-support.ph label="Who owns school data, export on request, and what happens to it when the service ends" /></p>
    </x-sp.box>

    <x-sp.box title="Fees and billing" id="spx-fees">
      <p><x-support.ph label="Subscription prices, billing periods and payment terms" /></p>
    </x-sp.box>

    <x-sp.box title="Availability" id="spx-availability">
      <p><x-support.ph label="Service availability, maintenance windows and support commitments" /></p>
    </x-sp.box>

    <x-sp.box title="Liability" id="spx-liability">
      <p><x-support.ph label="Limits of liability and warranties" /></p>
    </x-sp.box>

    <x-sp.box title="Ending the service" id="spx-ending">
      <p><x-support.ph label="Notice periods and how either side can end the agreement" /></p>
    </x-sp.box>

    <x-sp.box title="Governing law" id="spx-law">
      <p>@if ($s['governing_law'])These terms are governed by the laws of {{ $s['governing_law'] }}.@else<x-support.ph label="Governing law and where disputes are heard" />@endif</p>
    </x-sp.box>

    <x-sp.box title="Changes" id="spx-changes">
      <p><x-support.ph label="How users are told about changes to these terms" /></p>
      <p>Questions about these terms: see <a href="{{ route('support.contact') }}">Contact</a>.</p>
    </x-sp.box>
  </div>
</div>
@endsection
