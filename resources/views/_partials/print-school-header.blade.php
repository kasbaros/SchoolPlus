{{--
  School letterhead that only appears on paper: badge, name and contacts.
  Put it at the top of any page people print (Ctrl+P / the page's Print button).

  @include('_partials.print-school-header', ['title' => 'Trial balance', 'subtitle' => 'As at 9 Dec 2026'])
--}}
@php
  // Included views inherit the caller's variables, so only trust real values.
  $phSchool = ($school ?? null) instanceof \App\Models\School ? $school : auth()->user()?->school;
  $title = is_string($title ?? null) ? $title : null;
  $subtitle = is_string($subtitle ?? null) ? $subtitle : null;
  $phContacts = collect([$phSchool?->address, $phSchool?->phone, $phSchool?->email])
    ->filter(fn ($v) => filled($v) && $v !== 'N/A')->implode(' · ');
@endphp
@if ($phSchool)
  <div class="sp-print-head" aria-hidden="true">
    @include('_partials.school-logo', ['school' => $phSchool, 'size' => 60])
    <div class="sp-print-head__text">
      <div class="sp-print-head__school">{{ $phSchool->name }}</div>
      @if ($phContacts)<div class="sp-print-head__meta">{{ $phContacts }}</div>@endif
      @if (!empty($title))<div class="sp-print-head__title">{{ $title }}</div>@endif
      @if (!empty($subtitle))<div class="sp-print-head__meta">{{ $subtitle }}</div>@endif
    </div>
  </div>
  @once
    <style>
      .sp-print-head { display: none; }
      @media print {
        .sp-print-head {
          display: flex; align-items: center; gap: 14px;
          padding: 0 0 10px; margin: 0 0 14px; border-bottom: 2px solid #000;
          color: #000; break-inside: avoid;
        }
        .sp-print-head__school { font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
        .sp-print-head__title { font-size: 14px; font-weight: 600; margin-top: 2px; }
        .sp-print-head__meta { font-size: 11px; color: #333; }
      }
    </style>
  @endonce
@endif
