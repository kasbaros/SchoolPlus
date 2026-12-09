<!DOCTYPE html>
<html class="light-style layout-menu-fixed"
      data-theme="theme-default"
      data-assets-path="{{ asset('/assets') . '/' }}"
      data-base-url="{{url('/')}}"
      data-framework="laravel"
      data-template="vertical-menu-laravel-template-free">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
  <title>@yield('title') | SchoolPlus </title>

  <meta name="description" content="{{ config('variables.templateDescription', '') }}" />
  <meta name="keywords" content="{{ config('variables.templateKeyword', '') }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#007bff">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">

  <link rel="canonical" href="{{ config('variables.productPage', '') }}">
  <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/school-plus-logo.ico') }}" />

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <link href="{{ asset('assets/vendor/libs/select2/select2.css') }}" rel="stylesheet" />
  <link href="{{ asset('css/responsive.css') }}" rel="stylesheet" />
  <link href="{{ asset('css/old-monitor-support.css') }}" rel="stylesheet" />

  <style>
    /* ========================================
       PAGE LOADER - Clean & Minimal
       ======================================== */
    #pageLoader {
      position: fixed;
      inset: 0;
      background: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      opacity: 1;
      transition: opacity 0.3s ease;
    }

    body[data-theme="dark"] #pageLoader { background: #0B0F19; }
    body[data-theme="dark"] .loader-spinner { border-color: rgba(148,163,184,.18); border-top-color: var(--brand-400); }

    #pageLoader.hidden {
      opacity: 0;
      pointer-events: none;
    }

    .loader-spinner {
      width: 40px;
      height: 40px;
      border: 3px solid #e9ecef;
      border-top-color: #3b5bdb;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    /* Page content fade-in */
    .page-content {
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .page-content.ready {
      opacity: 1;
    }
  </style>

  @include('layouts/sections/styles')
  @include('layouts/sections/scriptsIncludes')
</head>

<body>
<script>try{if(localStorage.getItem('theme')==='dark')document.body.setAttribute('data-theme','dark')}catch(e){}</script>
<!-- Simple Page Loader -->
<div id="pageLoader">
  <div class="loader-spinner"></div>
</div>

<!-- Main Content -->
<div class="page-content">
  @yield('layoutContent')
</div>

@include('layouts/sections/scripts')

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>

<script>
  /**
   * SchoolPlus - Minimal Page Loader
   * ================================
   *
   * ZERO interference with app pages.
   *
   * - Shows spinner during initial page load
   * - Hides automatically when page is ready
   * - Does NOT intercept forms, fetch, or XHR
   * - Simple API if you need manual control
   *
   * API:
   *   window.showPageLoader()  - Show the loader
   *   window.hidePageLoader()  - Hide the loader
   *   window.csrfToken()       - Get CSRF token for fetch calls
   */
  (function() {
    'use strict';

    var loader = document.getElementById('pageLoader');
    var content = document.querySelector('.page-content');

    function hideLoader() {
      if (loader) loader.classList.add('hidden');
      if (content) content.classList.add('ready');
    }

    function showLoader() {
      if (loader) loader.classList.remove('hidden');
      if (content) content.classList.remove('ready');
    }

    // Public API
    window.PageLoader = { show: showLoader, hide: hideLoader };
    window.showPageLoader = showLoader;
    window.hidePageLoader = hideLoader;

    // CSRF helper for fetch calls
    window.csrfToken = function() {
      var meta = document.querySelector('meta[name="csrf-token"]');
      return meta ? meta.getAttribute('content') : '';
    };

    /**
     * Global Fetch Interceptor for CSRF Token
     * ========================================
     *
     * Automatically adds CSRF token to all POST, PUT, PATCH, DELETE requests
     */

    (function() {
      'use strict';

      // Store the original fetch
      const originalFetch = window.fetch;

      // Override fetch globally
      window.fetch = function(url, options = {}) {
        // Get CSRF token
        const token = window.csrfToken();

        // Methods that need CSRF protection
        const needsCsrf = ['POST', 'PUT', 'PATCH', 'DELETE'];
        const method = (options.method || 'GET').toUpperCase();

        // Add CSRF token to headers if needed
        if (token && needsCsrf.includes(method)) {
          options.headers = options.headers || {};

          // Handle different header formats
          if (options.headers instanceof Headers) {
            options.headers.append('X-CSRF-TOKEN', token);
          } else {
            options.headers['X-CSRF-TOKEN'] = token;
          }
        }

        // Call original fetch with modified options
        return originalFetch(url, options);
      };

      console.log('✓ Global CSRF fetch interceptor installed');
    })();

    // Auto-hide when page loads
    if (document.readyState === 'complete') {
      hideLoader();
    } else {
      window.addEventListener('load', hideLoader);
    }

    // Safety: hide after 5 seconds no matter what
    setTimeout(hideLoader, 5000);

  })();
</script>

<!-- Laravel Echo -->
<script>
  window.laravelEchoPort = {{ env('LARAVEL_ECHO_PORT', '6001') }};
</script>
<script src="{{ asset('assets/js/fees-activity-feed.js') }}" defer></script>
@include('_partials.sp-flash')
</body>
</html>
