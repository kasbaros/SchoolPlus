{{-- Avatar: photo when the file exists on the public disk, otherwise initials with a stable tint.
     Params: $teacher, $size ('' | 'lg' | 'xl') --}}
@php
  $__photo = null;
  foreach ([$teacher->profile_photo, $teacher->photo] as $__p) {
    if ($__p && \Illuminate\Support\Facades\Storage::disk('public')->exists($__p)) { $__photo = \Illuminate\Support\Facades\Storage::url($__p); break; }
  }
  $__initials = strtoupper(mb_substr(trim($teacher->first_name ?? ''), 0, 1) . mb_substr(trim($teacher->last_name ?? ''), 0, 1)) ?: '?';
  $__tone = $teacher->id % 5;
@endphp
<span class="sp-ava {{ $size ?? '' }}" data-tone="{{ $__tone }}" aria-hidden="true">
  @if ($__photo)<img src="{{ $__photo }}" alt="" loading="lazy">@else{{ $__initials }}@endif
</span>
