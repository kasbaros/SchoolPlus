{{--
  Signed-out and 2FA screens: form on the left, brand panel on the right (desktop only).
  Views yield 'content' (the form column) and may override:
    'auth-pitch'  headline on the brand panel
    'auth-lede'   the line under it
  The panel's app screens are drawn in HTML/CSS with made-up data: never real school records.
--}}
@extends('layouts/commonMaster')

@section('page-style')
  <link rel="stylesheet" href="{{ asset('assets/css/sp-auth.css') }}?v={{ @filemtime(public_path('assets/css/sp-auth.css')) }}" />
@endsection

@section('layoutContent')
  <main class="sp-page sp-auth spa">
    <section class="spa-main">
      <header class="spa-top">
        <a class="spa-logo" href="{{ url('/') }}" aria-label="SchoolPlus home">
          <img src="{{ asset('assets/img/favicon/school-plus-logo.png') }}" alt="SchoolPlus">
        </a>
        <button type="button" class="spa-theme" data-spa-theme aria-label="Switch to dark mode" title="Switch theme">
          <i class="bx bx-moon" aria-hidden="true"></i>
        </button>
      </header>

      <div class="spa-body">
        <div class="spa-form">
          @yield('content')
        </div>
      </div>

      <footer class="spa-foot">
        <span>&copy; {{ date('Y') }} SchoolPlus</span>
        <span class="spa-foot-dot" aria-hidden="true">&middot;</span>
        <span><i class="bx bx-lock-alt" aria-hidden="true"></i> Encrypted sign-in</span>
      </footer>
    </section>

    <aside class="spa-side" aria-hidden="true">
      <div class="spa-side-inner">
        <div class="spa-pitch">
          <p class="spa-eyebrow">School fees &middot; Academics &middot; Accounts</p>
          <h2>@yield('auth-pitch', 'Every shilling, every learner, one place.')</h2>
          <p>@yield('auth-lede', 'Bill terms, take payments, issue receipts and publish report cards from a single, calm workspace.')</p>
        </div>

        <div class="spa-shots">
          {{-- Dashboard window --}}
          <div class="spa-win spa-dash">
            <div class="spa-chrome"><i></i><i></i><i></i><span>Dashboard</span></div>
            <div class="spa-win-body">
              <div class="spa-kpis">
                <div><small>Collected this term</small><strong>UGX 48.2M</strong><em class="up">&#9650; 12%</em></div>
                <div><small>Outstanding</small><strong>UGX 12.6M</strong><em>214 learners</em></div>
                <div><small>Learners</small><strong>1,284</strong><em>38 streams</em></div>
              </div>
              <div class="spa-chart">
                <div class="spa-chart-head"><span>Collections by week</span><span class="spa-pill">Term 1</span></div>
                <div class="spa-bars">
                  @foreach([34, 52, 41, 66, 58, 80, 72, 61, 88, 70, 94, 76] as $h)
                    <span style="--h: {{ $h }}%"></span>
                  @endforeach
                </div>
              </div>
            </div>
          </div>

          {{-- Fees window --}}
          <div class="spa-win spa-fees">
            <div class="spa-chrome"><i></i><i></i><i></i><span>Fees &middot; S.2 East</span></div>
            <div class="spa-win-body">
              <div class="spa-progress">
                <div class="spa-progress-top"><span>Class paid</span><strong>78%</strong></div>
                <div class="spa-track"><span style="width: 78%"></span></div>
              </div>
              <ul class="spa-rows">
                <li><span class="spa-av" style="--c: 210">AG</span><span><b>Achieng Grace</b><small>S.2 East</small></span><span class="spa-tag ok">Cleared</span></li>
                <li><span class="spa-av" style="--c: 25">OB</span><span><b>Okello Brian</b><small>S.2 East</small></span><span class="spa-tag due">350,000</span></li>
                <li><span class="spa-av" style="--c: 150">NR</span><span><b>Nansubuga Ruth</b><small>S.2 East</small></span><span class="spa-tag ok">Cleared</span></li>
                <li><span class="spa-av" style="--c: 280">MJ</span><span><b>Mugisha Joel</b><small>S.2 East</small></span><span class="spa-tag due">120,000</span></li>
              </ul>
            </div>
          </div>

          {{-- Receipt toast --}}
          <div class="spa-toast">
            <span class="spa-toast-ico"><i class="bx bx-check"></i></span>
            <span><b>Receipt RC-0142 sent</b><small>UGX 350,000 &middot; Mobile money</small></span>
          </div>
        </div>

        <ul class="spa-points">
          <li><i class="bx bx-check-circle"></i> Balances update the moment a payment lands</li>
          <li><i class="bx bx-check-circle"></i> Results and report cards for every level</li>
          <li><i class="bx bx-check-circle"></i> Receipts by print, email or SMS</li>
        </ul>
      </div>
    </aside>
  </main>

  {{-- The shared loader waits for window "load"; a sign-in form should be usable as soon as it's parsed. --}}
  <script>document.addEventListener('DOMContentLoaded', function () { if (window.hidePageLoader) window.hidePageLoader(); });</script>
  <script src="{{ asset('assets/js/sp-auth.js') }}?v={{ @filemtime(public_path('assets/js/sp-auth.js')) }}" defer></script>
@endsection
