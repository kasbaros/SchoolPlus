@extends('layouts/contentNavbarLayout')

@section('title', 'AI Assistant')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
  <div class="sp-page">
    <a href="{{ route('school-partials') }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> Dashboard</a>
    <x-sp.page-header eyebrow="Assistant" title="AI Assistant" lede="Ask a question about the school's records and get a plain-language answer." />

    

    <x-sp.box title="Ask a question" id="aiAskH">
      <form action="{{ route('ai.message') }}" method="POST">
        @csrf
        <div class="sp-fld mb-3">
          <label for="message">Message <span class="req" aria-hidden="true">*</span></label>
          <input type="text" class="form-control" id="message" name="message" required>
        </div>
        <button type="submit" class="sp-button sp-go"><i class="bx bx-send" aria-hidden="true"></i> Send</button>
      </form>
    </x-sp.box>
  </div>
  </div>
@endsection
