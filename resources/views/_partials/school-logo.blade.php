{{--
  The school's badge as an <img>, or nothing when the school has none.

  @include('_partials.school-logo', [
    'school' => $school,      // defaults to the signed-in user's school
    'embed'  => true,         // PDFs: inline the image so dompdf never has to fetch it
    'size'   => 56,           // height in px (width follows the image)
    'class'  => '',           // extra classes
  ])
--}}
@php
  $logoSchool = ($school ?? null) instanceof \App\Models\School ? $school : auth()->user()?->school;
  $logoPath = $logoSchool?->logo;
  $logoSrc = null;
  // Included views inherit the caller's variables; pages often have a $class model.
  $logoClass = is_string($class ?? null) ? $class : '';
  $logoSize = is_numeric($size ?? null) ? (int) $size : 56;
  if ($logoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath)) {
    if ($embed ?? false) {
      $disk = \Illuminate\Support\Facades\Storage::disk('public');
      $logoSrc = 'data:' . ($disk->mimeType($logoPath) ?: 'image/png') . ';base64,' . base64_encode($disk->get($logoPath));
    } else {
      $logoSrc = asset('storage/' . $logoPath);
    }
  }
@endphp
@if ($logoSrc)
  <img src="{{ $logoSrc }}" alt="{{ $logoSchool->name }} badge" class="{{ $logoClass }}"
       style="height: {{ $logoSize }}px; width: auto; max-width: {{ $logoSize * 2 }}px; object-fit: contain;">
@endif
