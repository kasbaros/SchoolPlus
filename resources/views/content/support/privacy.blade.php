@extends('layouts/contentNavbarLayout')

@section('title', 'Privacy notice')

@php
  $s = config('support');
  $sections = [
    'stores' => 'What we store',
    'responsible' => 'Who is responsible',
    'use' => 'How it is used',
    'sharing' => 'Sharing',
    'keeping' => 'How long we keep it',
    'security' => 'Security',
    'rights' => 'Your rights',
    'contact' => 'Questions',
  ];
@endphp

@section('content')
<div class="sp-page">
  <x-sp.page-header title="Privacy notice" lede="What SchoolPlus keeps about students, parents and staff, and how it is looked after.">
    <p class="sp-head-meta mt-2 mb-0">Last updated: @if ($s['legal_updated']){{ $s['legal_updated'] }}@else<x-support.ph label="Date" />@endif</p>
  </x-sp.page-header>

  @include('content.support._frame')

  <div class="spx-doc">
    <div class="sp-note spx-draft" role="note">
      <i class="bx bx-error-circle" aria-hidden="true"></i>
      <span>Draft. The marked sections still need the company's approved legal wording before this notice is relied on.</span>
    </div>

    <ul class="spx-toc">
      @foreach ($sections as $id => $label)<li><a href="#spx-{{ $id }}">{{ $label }}</a></li>@endforeach
    </ul>

    <x-sp.box title="What we store" id="spx-stores">
      <p>SchoolPlus holds the records a school enters to run fees and academics:</p>
      <ul>
        <li><strong>Students:</strong> names, gender, date of birth, class and stream, student code, nationality, religion, district, house, and national or learner ID numbers (NIN, LIN) where the school records them; photos if uploaded.</li>
        <li><strong>Parents and guardians:</strong> name and contact phone or email.</li>
        <li><strong>Fees:</strong> charges, payments, receipts, balances, and sponsor or bursary awards.</li>
        <li><strong>Academics:</strong> marks, topic scores, attendance and report-card comments.</li>
        <li><strong>Staff:</strong> name, email, role, and sign-in security settings such as two-factor sign-in.</li>
        <li><strong>Activity:</strong> a record of changes made to fees and accounts, kept for audit.</li>
      </ul>
    </x-sp.box>

    <x-sp.box title="Who is responsible" id="spx-responsible">
      <p><x-support.ph label="Who controls the data (the school, the company, or both) and who processes it on whose behalf" /></p>
    </x-sp.box>

    <x-sp.box title="How it is used" id="spx-use">
      <p>The school uses these records to bill and collect fees, issue receipts, keep accounts, and run classes, exams and report cards.</p>
      <p><x-support.ph label="Lawful basis for processing, and any other uses" /></p>
    </x-sp.box>

    <x-sp.box title="Sharing" id="spx-sharing">
      <p><x-support.ph label="Who data is shared with (e.g. hosting, SMS or email providers, sponsors, exam bodies) and why" /></p>
    </x-sp.box>

    <x-sp.box title="How long we keep it" id="spx-keeping">
      <p><x-support.ph label="Retention periods for student, fee and staff records" /></p>
    </x-sp.box>

    <x-sp.box title="Security" id="spx-security">
      <p>Each school sees only its own records. Staff sign in with a password and a second step (two-factor sign-in), and each role sees only the modules it is allowed.</p>
      <p><x-support.ph label="Hosting location, backups and other safeguards" /></p>
    </x-sp.box>

    <x-sp.box title="Your rights" id="spx-rights">
      <p><x-support.ph label="Rights of students, parents and staff (access, correction, deletion, complaint) under the governing data protection law" /></p>
    </x-sp.box>

    <x-sp.box title="Questions" id="spx-contact">
      <p>Ask about your data first at your school's office. For questions about SchoolPlus itself, write to {{ $s['company'] ?: 'the SchoolPlus team' }}@if ($s['email']) at <a href="mailto:{{ $s['email'] }}">{{ $s['email'] }}</a>@endif, or see <a href="{{ route('support.contact') }}">Contact</a>.</p>
    </x-sp.box>
  </div>
</div>
@endsection
