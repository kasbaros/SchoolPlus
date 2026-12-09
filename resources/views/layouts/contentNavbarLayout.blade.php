@extends('layouts/commonMaster')

@php
  $contentNavbar = true;
  $containerNav = ($containerNav ?? 'container-xxl');
  $isNavbar = ($isNavbar ?? true);
  $isMenu = ($isMenu ?? true);
  $isFlex = ($isFlex ?? false);
  $isFooter = ($isFooter ?? true);

  $navbarDetached = 'navbar-detached';

  $container = ($container ?? 'container-xxl');
@endphp

@section('layoutContent')
  @include('components.read-only-banner')
  <div class="layout-wrapper layout-content-navbar {{ $isMenu ? '' : 'layout-without-menu' }}">
    @php $wmSchool = auth()->user()?->school; @endphp
    @if ($wmSchool?->logo && ($wmSchool->logo_watermark ?? 'faint') !== 'off')
      <div class="sp-wm sp-wm--{{ $wmSchool->logo_watermark }}" aria-hidden="true" style="--sp-wm-img: url('{{ $wmSchool->logo_url }}')"></div>
    @endif
    <div class="layout-container">
      @if ($isMenu)
        @include('layouts/sections/menu/verticalMenu')
      @endif

      <!-- Layout page -->
      <div class="layout-page">
        @include('components.provisional-terms-banner')
        <!-- BEGIN: Navbar-->
        @if ($isNavbar)
          @include('layouts/sections/navbar/navbar')
        @endif
        <!-- END: Navbar-->

        <!-- Content wrapper -->
        <div class="content-wrapper">
          <!-- Content -->
          @if ($isFlex)
            <div class="{{$container}} d-flex align-items-stretch flex-grow-1 p-0">
              @else
                <div class="{{$container}} flex-grow-1 container-p-y">
                  @endif
                  @yield('content')
                </div>
                <!-- / Content -->

                <!-- Footer -->
                @if ($isFooter)
                  @include('layouts/sections/footer/footer')
                @endif
                <!-- / Footer -->

                <div class="content-backdrop fade"></div>
            </div>
            <!--/ Content wrapper -->
        </div>
        <!-- / Layout page -->
      </div>

      @if ($isMenu)
        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>
      @endif

      <!-- Drag Target Area To SlideIn Menu On Small Screens -->
      <div class="drag-target"></div>
    </div>
    <!-- / Layout wrapper -->
@endsection
