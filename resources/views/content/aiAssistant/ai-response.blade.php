@extends('layouts/contentNavbarLayout')

@section('title', 'AI Assistant Response')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
  <div class="sp-page">
    <a href="{{ url('/ai') }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> AI Assistant</a>
    <x-sp.page-header eyebrow="AI Assistant" title="Response">
      <x-slot:actions>
        <a href="{{ url('/ai') }}" class="sp-button sp-quiet"><i class="bx bx-message-alt-add" aria-hidden="true"></i> Ask another question</a>
      </x-slot:actions>
    </x-sp.page-header>

    @if (!empty($response))
      <x-sp.box title="Response from AI" id="aiReplyH">
        <p class="mb-0" style="white-space: pre-line">{{ $response }}</p>
      </x-sp.box>
    @else
      <x-sp.empty icon="bx-cloud-lightning" title="The assistant isn't available right now" text="The AI service is temporarily unavailable. Please try again later." />
    @endif
  </div>
  </div>
@endsection
