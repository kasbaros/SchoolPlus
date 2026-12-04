@php
  $imageSrc = $imageSrc ?? 'assets/img/favicon/school-plus-logo.png';
  $altText = $altText ?? 'SchoolPlus Logo';
@endphp

<img
  src="{{ asset($imageSrc) }}"
  style="width: 100%; height: auto;"
  alt="{{ $altText }}" />
