@extends('layouts/contentNavbarLayout')

@section('title', 'Help Center')

@php
  // Each topic points at the pages where the work is done. Links only show for routes that exist.
  $topics = [
    ['bx-user', 'Students', [
      'Find a student, open their profile and edit their details.',
      'Add students one at a time or import a class list from Excel.',
      'Move students between streams or promote them at year end.',
    ], ['students.index' => 'Students', 'bulk-students.index' => 'Import students', 'promotions.index' => 'Promotions']],
    ['bx-wallet', 'Fees and payments', [
      'See who has paid and who still owes for the current term.',
      'Record a payment against a student and issue a receipt.',
      'Set what each class pays per term in fee structures.',
    ], ['fees.index' => 'Fees collections', 'receipts.index' => 'Receipts', 'feesStructures.index' => 'Fee structures']],
    ['bx-calendar', 'Terms and the school year', [
      'Set up the year\'s terms and their dates.',
      'Close a year once its last term has ended.',
    ], ['terms.index' => 'Terms', 'academic-years.index' => 'Academic years']],
    ['bx-donate-heart', 'Sponsors and bursaries', [
      'Record sponsors and the programmes they fund.',
      'Award support to students and track what has been paid out.',
    ], ['financial-aid.sponsors.index' => 'Sponsors', 'financial-aid.awards.index' => 'Awards']],
    ['bx-book-open', 'Exams and report cards', [
      'Enter marks and topic scores for each subject.',
      'Print term report cards for a class.',
    ], ['exams.index' => 'Exams', 'topic-scores.index' => 'Topic scores', 'report-cards.index' => 'Report cards']],
    ['bx-shield-quarter', 'Staff and your account', [
      'Add staff and choose what each person can see and do.',
      'Change your password and two-factor sign-in on your profile.',
    ], ['users.index' => 'Users', 'roles.index' => 'Roles', 'profile.index' => 'My profile']],
  ];
@endphp

@section('content')
<div class="sp-page">
  <x-sp.page-header title="Help Center" lede="Where to go in SchoolPlus for the jobs you do most. If you're stuck, contact support and say which page you were on.">
    <x-slot:actions>
      <a href="{{ route('support.contact') }}" class="sp-button sp-go"><i class="bx bx-message-rounded-dots" aria-hidden="true"></i>Contact support</a>
    </x-slot:actions>
  </x-sp.page-header>

  @include('content.support._frame')

  <div class="spx-topics">
    @foreach ($topics as [$icon, $title, $points, $links])
      <article class="spx-topic">
        <h2><i class="bx {{ $icon }}" aria-hidden="true"></i>{{ $title }}</h2>
        <ul>
          @foreach ($points as $point)<li>{{ $point }}</li>@endforeach
        </ul>
        <div class="spx-links">
          @foreach ($links as $route => $label)
            @if (Route::has($route))<a href="{{ route($route) }}">{{ $label }} →</a>@endif
          @endforeach
        </div>
      </article>
    @endforeach
  </div>

  <x-sp.empty icon="bx-support" title="Didn't find what you need?" text="Our support team can walk you through it." class="mt-3">
    <a href="{{ route('support.contact') }}" class="sp-button sp-quiet">See contact details</a>
  </x-sp.empty>
</div>
@endsection
