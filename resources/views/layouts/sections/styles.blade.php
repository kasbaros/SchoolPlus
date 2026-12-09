<!-- BEGIN: Theme CSS-->
<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link
  href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
  rel="stylesheet">

<link rel="stylesheet" href="{{ asset(mix('assets/vendor/fonts/boxicons.css')) }}" />

<!-- Core CSS -->
<link rel="stylesheet" href="{{ asset(mix('assets/vendor/css/core.css')) }}" />
<link rel="stylesheet" href="{{ asset(mix('assets/vendor/css/theme-default.css')) }}" />

<!-- School colour: --brand-* palette from the school's brand colour (App\Support\BrandPalette) -->
@php
  $brandSchool = auth()->check() ? auth()->user()->school : null;
  $brandColor = $brandSchool?->brand_color ?? null;
  $brandCss = \Illuminate\Support\Facades\Cache::remember(
    'brand_css_' . md5((string) $brandColor), now()->addDay(),
    fn () => \App\Support\BrandPalette::css($brandColor)
  );
@endphp
<style id="brand-vars">{!! $brandCss !!}</style>
<link rel="stylesheet" href="{{ asset('assets/css/brand.css') }}?v={{ @filemtime(public_path('assets/css/brand.css')) }}" />
<link rel="stylesheet" href="{{ asset(mix('assets/css/demo.css')) }}" />

<!-- SchoolPlus Design System -->
<link rel="stylesheet" href="{{ asset(mix('css/schoolplus-ds.css')) }}" />

<!-- Glass layer (plain CSS, no build step) -->
<link rel="stylesheet" href="{{ asset('assets/css/glass.css') }}?v={{ @filemtime(public_path('assets/css/glass.css')) }}" />

<!-- SP notify: toasts, confirms, progress (docs/alerts-plan.md) -->
<link rel="stylesheet" href="{{ asset('assets/css/sp-notify.css') }}?v={{ @filemtime(public_path('assets/css/sp-notify.css')) }}" />
<script src="{{ asset('assets/js/sp-notify.js') }}?v={{ @filemtime(public_path('assets/js/sp-notify.js')) }}"></script>

<!-- Vendors CSS -->
<link rel="stylesheet" href="{{ asset(mix('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css')) }}" />

<!-- Vendor Styles -->
@yield('vendor-style')


<!-- Page Styles -->
@yield('page-style')

<!-- Shared dark layer for module pages: must load after page styles -->
<link rel="stylesheet" href="{{ asset('assets/css/dark-modules.css') }}?v={{ @filemtime(public_path('assets/css/dark-modules.css')) }}" />
