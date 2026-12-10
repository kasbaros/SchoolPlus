@php
  use App\Models\Term;
  use Illuminate\Support\Facades\Auth;

  $user = Auth::user();
  $currentTerm = Term::where('is_current', 1)
    ->where('school_id', $user->school_id)
    ->first();

  $containerNav = $containerNav ?? 'container-fluid';
  $navbarDetached = $navbarDetached ?? '';

  // Term chip: dates are plain DATE columns, read raw so no UTC shift
  $tc = null;
  if ($currentTerm) {
    $tz = config('app.timezone');
    $tStart = \Carbon\Carbon::parse($currentTerm->getRawOriginal('start_date'), $tz)->startOfDay();
    $tEnd = \Carbon\Carbon::parse($currentTerm->getRawOriginal('end_date'), $tz)->endOfDay();
    $tNow = now($tz);
    $tTotal = max(1, $tStart->diffInDays($tEnd) + 1);
    $tc = [
      'name' => trim(($currentTerm->type ?? 'Term') . ' ' . ($currentTerm->academic_year ?? '')),
      'range' => $tStart->format('j M') . ' – ' . $tEnd->format('j M Y'),
      'state' => $tNow->lt($tStart) ? 'upcoming' : ($tNow->gt($tEnd) ? 'ended' : 'live'),
      'pct' => $tNow->lt($tStart) ? 0 : ($tNow->gt($tEnd) ? 100 : round(($tStart->diffInDays($tNow) + 1) / $tTotal * 100)),
      'week' => min(ceil($tTotal / 7), (int) floor($tStart->diffInDays($tNow) / 7) + 1),
      'weeks' => (int) ceil($tTotal / 7),
      'left' => $tNow->diffInDays($tEnd),
      'since' => $tEnd->diffInDays($tNow),
      'toStart' => $tNow->diffInDays($tStart),
    ];
    // What comes after this term, for the chip's panel
    $tcNext = Term::where('school_id', $user->school_id)
      ->where('start_date', '>', $currentTerm->getRawOriginal('start_date'))
      ->orderBy('start_date')
      ->first();
  }
@endphp


<style>

  .search-container {
    max-width: 500px;
    width: 100%;
  }


  .search-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
  }


  .search-icon {
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 1.25rem;
    color: #6c757d;
    pointer-events: none;
  }


  #search-input {
    width: 100%;
    padding: 0.75rem 1rem 0.75rem 3rem;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
  }

  #search-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    outline: none;
  }


  .loader {
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    width: 1.25rem;
    height: 1.25rem;
    border: 2px solid #f3f3f3;
    border-top: 2px solid #3b82f6;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    display: none;
  }

  @keyframes spin {
    0% {
      transform: translateY(-50%) rotate(0deg);
    }
    100% {
      transform: translateY(-50%) rotate(360deg);
    }
  }


  /* ---------- Universal search results ----------
     Scoped by id so the older generic rules in glass.css / dark-modules.css
     don't reach it. The navbar is a backdrop root, so the panel is near-solid. */
  #search-results.search-results-dropdown {
    position: absolute; top: calc(100% + 8px); left: 0; right: auto;
    width: min(540px, calc(100vw - 32px)); max-height: min(70vh, 540px);
    overflow-y: auto; overscroll-behavior: contain; z-index: 1060;
    padding: 6px; border-radius: 16px;
    /* display:none while closed: a hidden-but-laid-out panel still widens the page on phones */
    display: none; opacity: 0; visibility: hidden; transform: translateY(-4px) scale(.99); transform-origin: top left;
    transition: opacity 140ms ease-out, transform 180ms cubic-bezier(.23,1,.32,1), visibility 0s linear 180ms, display 0s linear 180ms allow-discrete;
  }
  #search-results.search-results-dropdown.active { display: block; opacity: 1; visibility: visible; transform: none; transition-delay: 0s; }
  @starting-style { #search-results.search-results-dropdown.active { opacity: 0; transform: translateY(-4px) scale(.99); } }
  html body #layout-navbar #search-results {
    background-color: rgba(255, 255, 255, .98) !important;
    border: 1px solid rgba(15, 23, 42, .08) !important;
    box-shadow: 0 24px 48px -20px rgba(30, 41, 99, .38), 0 2px 6px -2px rgba(15, 23, 42, .08) !important;
    color: #1e293b;
  }
  #search-results .ns-head { display: flex; justify-content: space-between; gap: 12px; padding: 6px 10px 4px; font-size: 12px; color: #64748b; }
  #search-results .ns-head strong { color: #334155; font-weight: 600; }
  #search-results .ns-group + .ns-group { margin-top: 4px; padding-top: 4px; border-top: 1px solid rgba(15, 23, 42, .06); }
  #search-results .ns-label { display: flex; align-items: center; gap: 6px; padding: 8px 10px 4px; font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }
  #search-results .ns-label .ns-count { letter-spacing: 0; font-size: 11px; background: rgba(100, 116, 139, .12); border-radius: 999px; padding: 0 6px; }
  #search-results .ns-item { display: flex; align-items: center; gap: 12px; padding: 8px 10px; border-radius: 10px; color: inherit; text-decoration: none; scroll-margin: 6px; }
  #search-results .ns-item:hover { background: rgba(var(--brand-500-rgb), .07); color: inherit; }
  #search-results .ns-item.is-active { background: rgba(var(--brand-500-rgb), .11); box-shadow: inset 0 0 0 1px rgba(var(--brand-500-rgb), .28); }
  #search-results .ns-icon { flex: none; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; font-size: 18px; }
  #search-results .ns-icon.is-student { background: var(--brand-50); color: var(--brand-700); font-size: 12.5px; font-weight: 700; letter-spacing: .02em; }
  #search-results .ns-icon.is-class { background: #ecfdf5; color: #047857; }
  #search-results .ns-icon.is-term { background: #fff7ed; color: #c2410c; }
  #search-results .ns-icon.is-fee { background: #f0f9ff; color: #0369a1; }
  #search-results .ns-body { flex: 1; min-width: 0; }
  #search-results .ns-title { font-size: 14px; font-weight: 600; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  #search-results .ns-meta { font-size: 12.5px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  #search-results .ns-meta .ns-sep { margin: 0 5px; opacity: .6; }
  #search-results .ns-code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
  #search-results .ns-side { flex: none; text-align: right; font-size: 12.5px; font-variant-numeric: tabular-nums; line-height: 1.3; }
  #search-results .ns-side small { display: block; font-size: 11px; color: #94a3b8; }
  #search-results .ns-owes { font-weight: 600; color: #b42318; }
  #search-results .ns-clear { font-weight: 600; color: #047857; }
  #search-results .ns-pill { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 999px; padding: 1px 8px; background: rgba(100, 116, 139, .14); color: #475569; }
  #search-results .ns-pill.is-current { background: rgba(16, 185, 129, .14); color: #047857; }
  #search-results mark { background: rgba(250, 204, 21, .38); color: inherit; padding: 0 1px; border-radius: 3px; }
  #search-results .ns-foot { display: flex; gap: 14px; margin-top: 4px; padding: 8px 10px 4px; border-top: 1px solid rgba(15, 23, 42, .06); font-size: 11.5px; color: #94a3b8; }
  #search-results kbd { font: inherit; font-size: 11px; color: #64748b; background: transparent; border: 1px solid rgba(15, 23, 42, .14); border-bottom-width: 2px; border-radius: 4px; padding: 0 4px; box-shadow: none; }
  #search-results .ns-empty { padding: 28px 16px 24px; text-align: center; color: #64748b; font-size: 13.5px; }
  #search-results .ns-empty i { display: block; font-size: 28px; color: #94a3b8; margin-bottom: 6px; }
  #search-results .ns-empty small { display: block; margin-top: 4px; color: #94a3b8; }
  #search-results .ns-skel { display: flex; align-items: center; gap: 12px; padding: 8px 10px; }
  #search-results .ns-skel i, #search-results .ns-skel b { display: block; border-radius: 8px; background: linear-gradient(90deg, rgba(148,163,184,.14), rgba(148,163,184,.26), rgba(148,163,184,.14)); background-size: 200% 100%; animation: ns-shimmer 1.2s linear infinite; }
  #search-results .ns-skel i { width: 36px; height: 36px; border-radius: 10px; flex: none; }
  #search-results .ns-skel b { height: 10px; margin: 5px 0; }
  @keyframes ns-shimmer { to { background-position: -200% 0; } }
  @media (prefers-reduced-motion: reduce) { #search-results .ns-skel :is(i, b) { animation: none; } #search-results.search-results-dropdown { transition: none; } }
  @media (max-width: 575.98px) { #search-results .ns-foot { display: none; } #search-results .ns-side small { display: none; } }

  html body[data-theme="dark"] #layout-navbar #search-results { background-color: rgba(15, 23, 42, .97) !important; border-color: rgba(148, 163, 184, .18) !important; box-shadow: 0 24px 48px -20px rgba(0, 0, 0, .7) !important; color: #cbd5e1; }
  html body[data-theme="dark"] #search-results :is(.ns-title, .ns-head strong) { color: #f1f5f9; }
  html body[data-theme="dark"] #search-results :is(.ns-meta, .ns-label, .ns-head, .ns-empty) { color: #94a3b8; }
  html body[data-theme="dark"] #search-results :is(.ns-group + .ns-group, .ns-foot) { border-top-color: rgba(148, 163, 184, .12); }
  html body[data-theme="dark"] #search-results .ns-item:hover { background: rgba(var(--brand-400-rgb), .12); }
  html body[data-theme="dark"] #search-results .ns-item.is-active { background: rgba(var(--brand-400-rgb), .18); box-shadow: inset 0 0 0 1px rgba(var(--brand-400-rgb), .4); }
  html body[data-theme="dark"] #search-results .ns-icon.is-student { background: rgba(var(--brand-400-rgb), .18); color: var(--brand-200); }
  html body[data-theme="dark"] #search-results .ns-icon.is-class { background: rgba(52, 211, 153, .15); color: #6ee7b7; }
  html body[data-theme="dark"] #search-results .ns-icon.is-term { background: rgba(251, 146, 60, .15); color: #fdba74; }
  html body[data-theme="dark"] #search-results .ns-icon.is-fee { background: rgba(56, 189, 248, .15); color: #7dd3fc; }
  html body[data-theme="dark"] #search-results .ns-owes { color: #fca5a5; }
  html body[data-theme="dark"] #search-results .ns-clear { color: #6ee7b7; }
  html body[data-theme="dark"] #search-results .ns-pill { background: rgba(148, 163, 184, .16); color: #cbd5e1; }
  html body[data-theme="dark"] #search-results .ns-pill.is-current { background: rgba(52, 211, 153, .16); color: #6ee7b7; }
  html body[data-theme="dark"] #search-results mark { background: rgba(250, 204, 21, .28); }
  html body[data-theme="dark"] #search-results kbd { color: #94a3b8; border-color: rgba(148, 163, 184, .3); }

  /* Term chip */
  .term-chip { display:flex; align-items:center; gap:.75rem; padding:.375rem .875rem .375rem .625rem; margin-right:.75rem; border:1px solid #e5e7eb; border-radius:10px; background:#fff; color:#1e293b; text-decoration:none; white-space:nowrap; transition: border-color 150ms ease, transform 160ms cubic-bezier(0.23,1,0.32,1); }
  .term-chip:hover { border-color:var(--brand-200); color:#1e293b; }
  .term-chip:active { transform: scale(0.97); }
  button.term-chip { font: inherit; text-align: left; cursor: pointer; }
  .term-chip .tc-caret { font-size: 1rem; color: #94a3b8; margin-left: -.25rem; transition: transform 160ms cubic-bezier(0.23,1,0.32,1); }
  .term-chip[aria-expanded="true"] .tc-caret { transform: rotate(180deg); }
  .term-chip-wrap .term-pop { width: 300px; max-width: calc(100vw - 32px); padding: .25rem 0 .375rem; }
  .term-pop .tp-head { display: grid; gap: 2px; padding: .625rem 1rem .5rem; }
  .term-pop .tp-label { font-size: .6875rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; opacity: .6; }
  .term-pop .tp-name { font-size: .9375rem; }
  .term-pop .tp-range, .term-pop .tp-status { font-size: .8125rem; opacity: .75; font-variant-numeric: tabular-nums; }
  .term-pop .tp-bar { height: 6px; border-radius: 999px; background: rgba(var(--brand-500-rgb),.16); overflow: hidden; margin: .375rem 0 .125rem; }
  .term-pop .tp-bar span { display: block; height: 100%; border-radius: inherit; background: var(--brand-500); }
  .term-pop .tp-next { display: flex; gap: .5rem; align-items: flex-start; padding: .375rem 1rem; font-size: .8125rem; line-height: 1.4; }
  .term-pop .tp-next i { font-size: 1.05rem; color: var(--brand-text); margin-top: 1px; }
  .term-pop .tp-flag { display: inline-block; font-style: normal; font-size: .6875rem; font-weight: 600; color: #b45309; background: rgba(245,158,11,.14); border-radius: 999px; padding: 0 .5rem; margin-left: .25rem; }
  @media (max-width: 991.98px) { .term-chip .tc-caret { display: none; } }
  .term-chip .tc-ring { --p:0; width:30px; height:30px; border-radius:50%; flex-shrink:0; background: conic-gradient(var(--brand-500) calc(var(--p)*1%), var(--brand-100) 0); display:grid; place-items:center; }
  .term-chip .tc-ring::after { content:''; width:22px; height:22px; border-radius:50%; background:#fff; }
  .term-chip.is-ended .tc-ring { background: conic-gradient(#94a3b8 100%, #e2e8f0 0); }
  .term-chip .tc-name { font-size:.8125rem; font-weight:600; line-height:1.2; }
  .term-chip .tc-meta { font-size:.75rem; color:#64748b; line-height:1.2; }
  .term-chip .tc-meta b { font-weight:600; color:#b45309; }
  @media (max-width: 991.98px) { .term-chip .tc-text { display:none !important; } .term-chip { padding:.25rem; margin-right:.5rem; } }
  /* Phones: the bar has room for search, term ring, theme, alerts and the avatar only */
  @media (max-width: 575.98px) { .navbar-nav-right .nav-item:has(#btnFullscreen), .navbar-nav-right .nav-item:has(> a .bx-plus) { display:none !important; } .navbar-nav-right .search-container { margin-right:.5rem !important; } }
</style>

<!-- Navbar -->
@if(isset($navbarDetached) && $navbarDetached === 'navbar-detached')
  {{--  <nav--}}
  {{--    class="layout-navbar {{$containerNav}} navbar navbar-expand-xl {{$navbarDetached}} align-items-center bg-navbar-theme"--}}
  {{--    id="layout-navbar">--}}
  {{--    @endif--}}
  {{--    @if(isset($navbarDetached) && $navbarDetached == '')--}}
  {{--      <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">--}}
  {{--        <div class="{{$containerNav}}">--}}
  {{--          @endif--}}

  {{--          <!--  Brand demo (display only for navbar-full and hide on below xl) -->--}}
  {{--          @if(isset($navbarFull))--}}
  {{--            <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4">--}}
  {{--              <a href="{{url('/')}}" class="app-brand-link gap-2">--}}
  {{--                <span--}}
  {{--                  class="app-brand-logo demo">@include('_partials.macros',["width"=>25,"withbg"=>'var(--bs-primary)'])</span>--}}
  {{--                <span--}}
  {{--                  class="app-brand-text demo menu-text fw-bold text-heading">{{config('variables.templateName')}}</span>--}}
  {{--              </a>--}}
  {{--            </div>--}}
  {{--          @endif--}}

  {{--          <!-- ! Not required for layout-without-menu -->--}}
  {{--          @if(!isset($navbarHideToggle))--}}
  {{--            <div--}}
  {{--              class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ?' d-xl-none ' : '' }}">--}}
  {{--              <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">--}}
  {{--                <i class="bx bx-menu bx-md"></i>--}}
  {{--              </a>--}}
  {{--            </div>--}}
  {{--          @endif--}}

  {{--          <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">--}}

  {{--            <!-- Search Bar -->--}}
  {{--            <div class="search-container flex-grow-1 me-3 position-relative">--}}
  {{--              <div class="search-input-wrapper position-relative">--}}
  {{--                <i class="bx bx-search search-icon position-absolute"></i>--}}
  {{--                <input--}}
  {{--                  type="text"--}}
  {{--                  id="search-input"--}}
  {{--                  class="form-control ps-5"--}}
  {{--                  placeholder="Search for students, classes, terms, fees..."--}}
  {{--                  aria-label="Search..."--}}
  {{--                />--}}
  {{--                <div class="loader position-absolute" id="search-loader"></div>--}}
  {{--              </div>--}}
  {{--              <div class="search-results-dropdown shadow-sm" id="search-results"></div>--}}
  {{--            </div>--}}
  {{--            <!-- /Search -->--}}
  {{--            <ul class="navbar-nav flex-row align-items-center ms-auto">--}}

  {{--              <!-- Quick Add Dropdown -->--}}
  {{--              <li class="nav-item dropdown me-2">--}}
  {{--                <a href="#" class="btn btn-outline-light bg-white btn-icon p-2" data-bs-toggle="dropdown">--}}
  {{--                  <i class="bx bx-plus"></i>--}}
  {{--                </a>--}}
  {{--                <div class="dropdown-menu dropdown-menu-end border shadow-sm p-3">--}}
  {{--                  <h5 class="border-bottom pb-2 mb-3">Add New</h5>--}}
  {{--                  <div class="row gx-2">--}}
  {{--                    <div class="col-6">--}}
  {{--                      <a href="{{ route('students.index') }}"--}}
  {{--                         class="d-block bg-primary-transparent p-2 text-center mb-3 rounded">--}}
  {{--                        <div class="avatar avatar-lg mb-2">--}}
  {{--                  <span class="d-flex align-items-center justify-content-center w-100 h-100 bg-primary rounded-circle">--}}
  {{--                    <i class="bx bx-user"></i>--}}
  {{--                  </span>--}}
  {{--                        </div>--}}
  {{--                        <p class="text-dark">Students</p>--}}
  {{--                      </a>--}}
  {{--                    </div>--}}
  {{--                    <div class="col-6">--}}
  {{--                      <a href="{{ route('teachers.index') }}"--}}
  {{--                         class="d-block bg-success-transparent p-2 text-center mb-3 rounded">--}}
  {{--                        <div class="avatar avatar-lg mb-2">--}}
  {{--                                                  <span--}}
  {{--                                                    class="d-flex align-items-center justify-content-center w-100 h-100 bg-success rounded-circle">--}}
  {{--                                                    <i class="bx bx-chalkboard"></i>--}}
  {{--                                                  </span>--}}
  {{--                        </div>--}}
  {{--                        <p class="text-dark">Teachers</p>--}}
  {{--                      </a>--}}
  {{--                    </div>--}}
  {{--                  </div>--}}
  {{--                </div>--}}
  {{--              </li>--}}

  {{--              <!-- Theme Toggle -->--}}
  {{--              <li class="nav-item me-2">--}}
  {{--                <a href="#" id="dark-mode-toggle" class="btn btn-outline-light bg-white btn-icon p-2 d-none">--}}
  {{--                  <i class="bx bx-moon"></i>--}}
  {{--                </a>--}}
  {{--                <a href="#" id="light-mode-toggle" class="btn btn-outline-light bg-white btn-icon p-2">--}}
  {{--                  <i class="bx bx-sun"></i>--}}
  {{--                </a>--}}
  {{--              </li>--}}

  {{--              <!-- Fullscreen Toggle -->--}}
  {{--              <li class="nav-item me-2">--}}
  {{--                <a href="#" id="btnFullscreen" class="btn btn-outline-light bg-white btn-icon p-2">--}}
  {{--                  <i class="bx bx-fullscreen"></i>--}}
  {{--                </a>--}}
  {{--              </li>--}}

  {{--              <!-- Notifications Dropdown-->--}}
  {{--              <div class="pe-1 notification-item-show" id="notification_item">--}}
  {{--                <a href="#" class="btn btn-outline-light bg-white btn-icon position-relative me-1"--}}
  {{--                   id="notification_popup">--}}
  {{--                  <i class="ti ti-bell"></i>--}}
  {{--                  <span class="notification-status-dot"></span>--}}
  {{--                </a>--}}
  {{--                <div class="dropdown-menu dropdown-menu-end notification-dropdown p-4">--}}
  {{--                  <div class="d-flex align-items-center justify-content-between border-bottom p-0 pb-3 mb-3">--}}
  {{--                    <h4 class="notification-title">Notifications (2)</h4>--}}
  {{--                    <div class="d-flex align-items-center">--}}
  {{--                      <a href="#" class="text-primary fs-15 me-3 lh-1">Mark all as read</a>--}}
  {{--                      <div class="dropdown">--}}
  {{--                        <a href="javascript:void(0);" class="bg-white dropdown-toggle" data-bs-toggle="dropdown"><i--}}
  {{--                            class="ti ti-calendar-due me-1"></i>Today--}}
  {{--                        </a>--}}
  {{--                        <ul class="dropdown-menu mt-2 p-3">--}}
  {{--                          <li>--}}
  {{--                            <a href="javascript:void(0);" class="dropdown-item rounded-1">--}}
  {{--                              This Week--}}
  {{--                            </a>--}}
  {{--                          </li>--}}
  {{--                          <li>--}}
  {{--                            <a href="javascript:void(0);" class="dropdown-item rounded-1">--}}
  {{--                              Last Week--}}
  {{--                            </a>--}}
  {{--                          </li>--}}
  {{--                          <li>--}}
  {{--                            <a href="javascript:void(0);" class="dropdown-item rounded-1">--}}
  {{--                              Last Week--}}
  {{--                            </a>--}}
  {{--                          </li>--}}
  {{--                        </ul>--}}
  {{--                      </div>--}}
  {{--                    </div>--}}
  {{--                  </div>--}}

  {{--                  <div class="noti-content">--}}
  {{--                    <div class="d-flex flex-column">--}}
  {{--                      <div class="border-bottom mb-3 pb-3">--}}
  {{--                        <a href="activities.html">--}}
  {{--                          <div class="d-flex">--}}
  {{--													<span class="avatar avatar-lg me-2 flex-shrink-0">--}}
  {{--														<img src="assets/img/profiles/avatar-27.jpg" alt="Profile">--}}
  {{--													</span>--}}
  {{--                            <div class="flex-grow-1">--}}
  {{--                              <p class="mb-1"><span class="text-dark fw-semibold">Shawn</span>--}}
  {{--                                performance in Math is--}}
  {{--                                below the threshold.</p>--}}
  {{--                              <span>Just Now</span>--}}
  {{--                            </div>--}}
  {{--                          </div>--}}
  {{--                        </a>--}}
  {{--                      </div>--}}
  {{--                      <div class="border-bottom mb-3 pb-3">--}}
  {{--                        <a href="activities.html" class="pb-0">--}}
  {{--                          <div class="d-flex">--}}
  {{--													<span class="avatar avatar-lg me-2 flex-shrink-0">--}}
  {{--														<img src="assets/img/profiles/avatar-23.jpg" alt="Profile">--}}
  {{--													</span>--}}
  {{--                            <div class="flex-grow-1">--}}
  {{--                              <p class="mb-1"><span class="text-dark fw-semibold">Sylvia</span> added--}}
  {{--                                appointment on--}}
  {{--                                02:00 PM</p>--}}
  {{--                              <span>10 mins ago</span>--}}
  {{--                              <div class="d-flex justify-content-start align-items-center mt-1">--}}
  {{--                                <span class="btn btn-light btn-sm me-2">Deny</span>--}}
  {{--                                <span class="btn btn-primary btn-sm">Approve</span>--}}
  {{--                              </div>--}}
  {{--                            </div>--}}
  {{--                          </div>--}}
  {{--                        </a>--}}
  {{--                      </div>--}}
  {{--                      <div class="border-bottom mb-3 pb-3">--}}
  {{--                        <a href="activities.html">--}}
  {{--                          <div class="d-flex">--}}
  {{--													<span class="avatar avatar-lg me-2 flex-shrink-0">--}}
  {{--														<img src="assets/img/profiles/avatar-25.jpg" alt="Profile">--}}
  {{--													</span>--}}
  {{--                            <div class="flex-grow-1">--}}
  {{--                              <p class="mb-1">New student record <span class="text-dark fw-semibold"> George</span> is--}}
  {{--                                created by <span class="text-dark fw-semibold">--}}
  {{--																Teressa</span></p>--}}
  {{--                              <span>2 hrs ago</span>--}}
  {{--                            </div>--}}
  {{--                          </div>--}}
  {{--                        </a>--}}
  {{--                      </div>--}}
  {{--                      <div class="border-0 mb-3 pb-0">--}}
  {{--                        <a href="activities.html">--}}
  {{--                          <div class="d-flex">--}}
  {{--													<span class="avatar avatar-lg me-2 flex-shrink-0">--}}
  {{--														<img src="assets/img/profiles/avatar-01.jpg" alt="Profile">--}}
  {{--													</span>--}}
  {{--                            <div class="flex-grow-1">--}}
  {{--                              <p class="mb-1">A new teacher record for <span class="text-dark fw-semibold">Elisa</span>--}}
  {{--                              </p>--}}
  {{--                              <span>09:45 AM</span>--}}
  {{--                            </div>--}}
  {{--                          </div>--}}
  {{--                        </a>--}}
  {{--                      </div>--}}
  {{--                    </div>--}}
  {{--                  </div>--}}
  {{--                  <div class="d-flex p-0">--}}
  {{--                    <a href="#" class="btn btn-light w-100 me-2">Cancel</a>--}}
  {{--                    <a href="activities.html" class="btn btn-primary w-100">View All</a>--}}
  {{--                  </div>--}}
  {{--                </div>--}}
  {{--              </div>--}}

  {{--              <!-- User Dropdown -->--}}
  {{--              <li class="nav-item dropdown">--}}
  {{--                <a href="javascript:void(0);" class="dropdown-toggle d-flex align-items-center"--}}
  {{--                   data-bs-toggle="dropdown">--}}
  {{--                  <div class="avatar avatar-md rounded me-2">--}}
  {{--                    <img src="{{ asset('assets/img/avatars/1.png') }}" alt="User" class="img-fluid">--}}
  {{--                  </div>--}}
  {{--                </a>--}}
  {{--                <ul class="dropdown-menu dropdown-menu-end">--}}
  {{--                  <li>--}}
  {{--                    <a class="dropdown-item">--}}
  {{--                      <div class="d-flex align-items-center">--}}
  {{--                        <div class="online">--}}
  {{--                          <h6>{{ $user->name }}</h6>--}}
  {{--                        </div>--}}
  {{--                      </div>--}}
  {{--                    </a>--}}
  {{--                  </li>--}}
  {{--                  <li>--}}
  {{--                    <hr class="dropdown-divider">--}}
  {{--                  </li>--}}
  {{--                  <li>--}}
  {{--                    <a class="dropdown-item" href="{{ route('profile.index') }}"><i class="bx bx-user me-2"></i>My--}}
  {{--                      Profile</a>--}}
  {{--                  </li>--}}
  {{--                  @can('manage-roles')--}}
  {{--                    <li>--}}
  {{--                      <a class="dropdown-item" href="{{ route('users.index') }}"><i class="bx bx-group me-2"></i>System--}}
  {{--                        Users</a>--}}
  {{--                    </li>--}}
  {{--                    <li>--}}
  {{--                      <a class="dropdown-item" href="{{ route('roles.index') }}"><i class="bx bx-key me-2"></i>System--}}
  {{--                        Roles</a>--}}
  {{--                    </li>--}}
  {{--                    <li>--}}
  {{--                      <a class="dropdown-item" href="{{ route('permissions.index') }}"><i--}}
  {{--                          class="bx bx-fingerprint me-2"></i>System--}}
  {{--                        Permissions</a>--}}
  {{--                    </li>--}}
  {{--                  @endcan--}}
  {{--                  <li>--}}
  {{--                    <hr class="dropdown-divider">--}}
  {{--                  </li>--}}
  {{--                  <li>--}}
  {{--                    <form method="POST" action="{{ route('logout') }}">--}}
  {{--                      @csrf--}}
  {{--                      <a class="dropdown-item" href="javascript:void(0);" onclick="this.closest('form').submit();">--}}
  {{--                        <i class="bx bx-power-off me-2"></i>Log Out--}}
  {{--                      </a>--}}
  {{--                    </form>--}}
  {{--                  </li>--}}
  {{--                </ul>--}}
  {{--              </li>--}}
  {{--              <!--/ User -->--}}
  {{--            </ul>--}}
  {{--          </div>--}}

  {{--          @if(!isset($navbarDetached))--}}
  {{--        </div>--}}
  {{--        @endif--}}
  {{--      </nav>--}}


  <nav
    class="layout-navbar {{$containerNav}} navbar navbar-expand-xl {{$navbarDetached}} align-items-center bg-navbar-theme"
    id="layout-navbar">
    @endif
    @if(isset($navbarDetached) && $navbarDetached == '')
      <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
        <div class="{{$containerNav}}">
          @endif

          <!--  Brand demo (display only for navbar-full and hide on below xl) -->
          @if(isset($navbarFull))
            <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4">
              <a href="{{url('/')}}" class="app-brand-link gap-2">
                <span
                  class="app-brand-logo demo">@include('_partials.macros',["width"=>25,"withbg"=>'var(--bs-primary)'])</span>
                <span
                  class="app-brand-text demo menu-text fw-bold text-heading">{{config('variables.templateName')}}</span>
              </a>
            </div>
          @endif

          <!-- ! Not required for layout-without-menu -->
          @if(!isset($navbarHideToggle))
            <div
              class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ?' d-xl-none ' : '' }}">
              <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
                <i class="bx bx-menu bx-md"></i>
              </a>
            </div>
          @endif

          <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">

            <!-- Search Bar -->
            <div class="search-container flex-grow-1 me-3 position-relative">
              <div class="search-input-wrapper position-relative">
                <i class="bx bx-search search-icon position-absolute"></i>
                <input
                  type="text"
                  id="search-input"
                  class="form-control ps-5"
                  placeholder="Search for students, classes, terms, fees..."
                  aria-label="Search..."
                />
                <div class="loader position-absolute" id="search-loader"></div>
              </div>
              <div class="search-results-dropdown" id="search-results" role="listbox" aria-label="Search results"></div>
            </div>
            <!-- /Search -->
            @if($tc)
              <div class="dropdown term-chip-wrap">
              <button type="button" class="term-chip {{ $tc['state'] === 'ended' ? 'is-ended' : '' }}"
                 data-bs-toggle="dropdown" data-bs-offset="0,8" aria-expanded="false" aria-haspopup="true"
                 aria-label="{{ $tc['name'] }}: term details">
                <span class="tc-ring" style="--p: {{ $tc['pct'] }}" aria-hidden="true"></span>
                <span class="tc-text d-flex flex-column">
                  <span class="tc-name">{{ $tc['name'] }}</span>
                  <span class="tc-meta">
                    @if($tc['state'] === 'live')
                      Week {{ $tc['week'] }} of {{ $tc['weeks'] }} · {{ $tc['left'] }} {{ Str::plural('day', $tc['left']) }} left
                    @elseif($tc['state'] === 'upcoming')
                      Starts in {{ $tc['toStart'] }} {{ Str::plural('day', $tc['toStart']) }}
                    @else
                      <b>Ended {{ $tc['since'] }} {{ Str::plural('day', $tc['since']) }} ago</b> · {{ $tcNext ? 'next term not started' : 'no next term' }}
                    @endif
                  </span>
                </span>
                <i class="bx bx-chevron-down tc-caret" aria-hidden="true"></i>
              </button>
              <div class="dropdown-menu term-pop">
                <div class="tp-head">
                  <span class="tp-label">Current term</span>
                  <strong class="tp-name">{{ $tc['name'] }}</strong>
                  <span class="tp-range">{{ $tc['range'] }}</span>
                  <div class="tp-bar" role="img" aria-label="{{ $tc['pct'] }}% of the term done"><span style="width: {{ $tc['pct'] }}%"></span></div>
                  <span class="tp-status">
                    @if($tc['state'] === 'live')
                      {{ $tc['pct'] }}% done · week {{ $tc['week'] }} of {{ $tc['weeks'] }} · {{ $tc['left'] }} {{ Str::plural('day', $tc['left']) }} left
                    @elseif($tc['state'] === 'upcoming')
                      Starts in {{ $tc['toStart'] }} {{ Str::plural('day', $tc['toStart']) }}
                    @else
                      Ended {{ $tc['since'] }} {{ Str::plural('day', $tc['since']) }} ago
                    @endif
                  </span>
                </div>
                <div class="tp-next">
                  <i class="bx bx-right-arrow-circle" aria-hidden="true"></i>
                  @if($tcNext)
                    <span>
                      Next: <strong>{{ $tcNext->type }} {{ $tcNext->academic_year }}</strong>,
                      starts {{ \Carbon\Carbon::parse($tcNext->getRawOriginal('start_date'))->format('j M Y') }}
                      @if($tcNext->is_provisional)<em class="tp-flag">dates not confirmed</em>@endif
                    </span>
                  @else
                    <span>No next term is set up yet.</span>
                  @endif
                </div>
                <div class="dropdown-divider"></div>
                @can('view terms')
                  <a class="dropdown-item" href="{{ route('terms.index') }}"><i class="bx bx-calendar me-2"></i>Terms</a>
                @endcan
                @can('manage academic year')
                  <a class="dropdown-item" href="{{ route('academic-years.index') }}"><i class="bx bx-calendar-star me-2"></i>Academic years</a>
                @endcan
                @can('view fee structures')
                  <a class="dropdown-item" href="{{ route('feesStructures.index') }}"><i class="bx bx-receipt me-2"></i>Fees for {{ $currentTerm->type }}</a>
                @endcan
              </div>
              </div>
            @endif
            <ul class="navbar-nav flex-row align-items-center ms-auto">

              <!-- Quick Add Dropdown -->
              <li class="nav-item dropdown me-2">
                <a href="#" class="btn btn-outline-light bg-white btn-icon p-2" data-bs-toggle="dropdown">
                  <i class="bx bx-plus"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end border shadow-sm p-3">
                  <h5 class="border-bottom pb-2 mb-3">Add New</h5>
                  <div class="row gx-2">
                    <div class="col-6">
                      <a href="{{ route('students.index') }}"
                         class="d-block bg-primary-transparent p-2 text-center mb-3 rounded">
                        <div class="avatar avatar-lg mb-2">
                  <span class="d-flex align-items-center justify-content-center w-100 h-100 bg-primary rounded-circle">
                    <i class="bx bx-user"></i>
                  </span>
                        </div>
                        <p class="text-dark">Students</p>
                      </a>
                    </div>
                    <div class="col-6">
                      <a href="{{ route('teachers.index') }}"
                         class="d-block bg-success-transparent p-2 text-center mb-3 rounded">
                        <div class="avatar avatar-lg mb-2">
                                                  <span
                                                    class="d-flex align-items-center justify-content-center w-100 h-100 bg-success rounded-circle">
                                                    <i class="bx bx-chalkboard"></i>
                                                  </span>
                        </div>
                        <p class="text-dark">Teachers</p>
                      </a>
                    </div>
                  </div>
                </div>
              </li>

              <!-- Theme Toggle -->
              <li class="nav-item me-2">
                <a href="#" id="dark-mode-toggle" class="btn btn-outline-light bg-white btn-icon p-2 d-none">
                  <i class="bx bx-moon"></i>
                </a>
                <a href="#" id="light-mode-toggle" class="btn btn-outline-light bg-white btn-icon p-2">
                  <i class="bx bx-sun"></i>
                </a>
              </li>

              <!-- Fullscreen Toggle -->
              <li class="nav-item me-2">
                <a href="#" id="btnFullscreen" class="btn btn-outline-light bg-white btn-icon p-2">
                  <i class="bx bx-fullscreen"></i>
                </a>
              </li>

              <!-- Notifications Dropdown-->
              <li class="nav-item dropdown me-2">
                <a href="#" class="btn btn-outline-light bg-white btn-icon position-relative" id="notification_popup"
                   data-bs-toggle="dropdown">
                  <i class="bx bx-bell"></i>
                  @if(auth()->user()->unreadNotifications->count() > 0)
                    <span class="notification-status-dot"></span>
                  @endif
                </a>
                <div class="dropdown-menu dropdown-menu-end notification-dropdown p-4">
                  <div class="d-flex align-items-center justify-content-between border-bottom p-0 pb-3 mb-3">
                    <h4 class="notification-title">Notifications ({{ auth()->user()->notifications->count() }})</h4>
                    <div class="d-flex align-items-center">
                      @if(auth()->user()->unreadNotifications->count() > 0)
                        <form method="POST" action="{{ route('notifications.markAllAsRead') }}" class="d-inline m-0">
                          @csrf
                          <button type="submit" class="btn btn-link p-0 text-primary fs-15 me-3 lh-1 text-decoration-none">Mark all as read</button>
                        </form>
                      @endif
                      <div class="dropdown">
                        <a href="javascript:void(0);" class="bg-white dropdown-toggle" data-bs-toggle="dropdown">
                          <i class="bx bx-calendar me-1"></i>Today
                        </a>
                        <ul class="dropdown-menu mt-2 p-3">
                          <li>
                            <a href="{{ route('notifications.filter', ['period' => 'week']) }}"
                               class="dropdown-item rounded-1">
                              This Week
                            </a>
                          </li>
                          <li>
                            <a href="{{ route('notifications.filter', ['period' => 'last-week']) }}"
                               class="dropdown-item rounded-1">
                              Last Week
                            </a>
                          </li>
                          <li>
                            <a href="{{ route('notifications.filter', ['period' => 'month']) }}"
                               class="dropdown-item rounded-1">
                              This Month
                            </a>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </div>

                  <div class="noti-content">
                    <div class="d-flex flex-column">
                      @forelse(auth()->user()->notifications->take(5) as $notification)
                        <div class="border-bottom mb-3 pb-3">
                          <a href="{{ route('notifications.show', $notification->id) }}">
                            <div class="d-flex">
                  <span class="avatar avatar-lg me-2 flex-shrink-0 bg-{{ $notification->data['type'] ?? 'primary' }}">
                    <i
                      class="bx bx-{{ isset($notification->data['type']) && $notification->data['type'] == 'warning' ? 'alert-circle' : 'info-circle' }} text-white"></i>
                  </span>
                              <div class="flex-grow-1">
                                <p class="mb-1">
                                  <span class="text-dark fw-semibold">{{ $notification->data['subject'] ?? 'Notification' }}</span>
                                </p>
                                <p class="text-truncate mb-1"
                                   style="max-width: 250px;">{{ $notification->data['message'] ?? 'No message content' }}</p>
                                <span>{{ $notification->created_at->diffForHumans() }}</span>
                                @if($notification->read_at === null)
                                  <span class="badge bg-primary ms-2">New</span>
                                @endif
                              </div>
                            </div>
                          </a>
                        </div>
                      @empty
                        <div class="text-center py-4">
                          <i class="ti ti-bell-off fs-3 mb-2"></i>
                          <p>No notifications found</p>
                        </div>
                      @endforelse
                    </div>
                  </div>

                  <div class="d-flex p-0">
                    <a href="#" class="btn btn-light w-100 me-2">Cancel</a>
                    <a href="{{ route('notifications.index') }}" class="btn btn-primary w-100">View All</a>
                  </div>
                </div>
              </li>

              <!-- User Dropdown -->
              <li class="nav-item dropdown">
                <a href="javascript:void(0);" class="dropdown-toggle d-flex align-items-center"
                   data-bs-toggle="dropdown">
                  <div class="avatar avatar-md rounded me-2">
                    <img src="{{ asset('assets/img/avatars/1.png') }}" alt="User" class="img-fluid">
                  </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li>
                    <a class="dropdown-item">
                      <div class="d-flex align-items-center">
                        <div class="online">
                          <h6>{{ $user->name }}</h6>
                        </div>
                      </div>
                    </a>
                  </li>
                  <li>
                    <hr class="dropdown-divider">
                  </li>
                  <li>
                    <a class="dropdown-item" href="{{ route('profile.index') }}"><i class="bx bx-user me-2"></i>My
                      Profile</a>
                  </li>
                  @can('manage-roles')
                    <li>
                      <a class="dropdown-item" href="{{ route('users.index') }}"><i class="bx bx-group me-2"></i>System
                        Users</a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="{{ route('roles.index') }}"><i class="bx bx-key me-2"></i>System
                        Roles</a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="{{ route('permissions.index') }}"><i
                          class="bx bx-fingerprint me-2"></i>System
                        Permissions</a>
                    </li>
                  @endcan
                  <li>
                    <hr class="dropdown-divider">
                  </li>
                  <li>
                    <form method="POST" action="{{ route('logout') }}">
                      @csrf
                      <a class="dropdown-item" href="javascript:void(0);" onclick="this.closest('form').submit();">
                        <i class="bx bx-power-off me-2"></i>Log Out
                      </a>
                    </form>
                  </li>
                </ul>
              </li>
              <!--/ User -->
            </ul>
          </div>

          @if(!isset($navbarDetached))
        </div>
        @endif
      </nav>



      <!-- / Navbar -->

      <script>
        (function () {
          const input = document.getElementById('search-input');
          const panel = document.getElementById('search-results');
          const loader = document.getElementById('search-loader');
          if (!input || !panel) return;

          const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
          const ugx = n => Math.round(Math.abs(n)).toLocaleString('en-US');
          // Escape first, then wrap each typed word in <mark> (case-insensitive)
          const hl = (text, q) => {
            let out = esc(text);
            q.split(/\s+/).filter(w => w.length > 1).forEach(w => {
              const re = new RegExp('(' + esc(w).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
              out = out.replace(re, '<mark>$1</mark>');
            });
            return out;
          };
          const initials = name => (name || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(p => p[0]).join('').toUpperCase();
          const sep = '<span class="ns-sep">·</span>';

          const groups = [
            { key: 'students', label: 'Students', row: (r, q) => {
              let side = '';
              if (r.status) side = `<span class="ns-pill">${esc(r.status)}</span>`;
              else if (r.balance > 0.5) side = `<span class="ns-owes">${ugx(r.balance)}</span><small>owes</small>`;
              else if (r.balance < -0.5) side = `<span class="ns-clear">${ugx(r.balance)}</span><small>in credit</small>`;
              else if (r.balance !== null) side = `<span class="ns-clear">Cleared</span>`;
              return { icon: `<span class="ns-icon is-student">${esc(initials(r.title))}</span>`,
                title: hl(r.title, q),
                meta: [r.code ? `<span class="ns-code">${hl(r.code, q)}</span>` : '', r.meta ? esc(r.meta) : ''].filter(Boolean).join(sep),
                side };
            } },
            { key: 'classes', label: 'Classes', row: (r, q) => ({ icon: '<span class="ns-icon is-class"><i class="bx bx-chalkboard"></i></span>', title: hl(r.title, q), meta: esc(r.meta), side: '' }) },
            { key: 'terms', label: 'Terms', row: (r, q) => ({ icon: '<span class="ns-icon is-term"><i class="bx bx-calendar"></i></span>', title: hl(r.title, q), meta: esc(r.meta || ''),
              side: r.status ? `<span class="ns-pill is-current">${esc(r.status)}</span>` : '' }) },
            { key: 'fees', label: 'Fee records', row: (r, q) => ({ icon: '<span class="ns-icon is-fee"><i class="bx bx-receipt"></i></span>', title: esc(r.title),
              meta: [r.code ? `<span class="ns-code">${esc(r.code)}</span>` : '', esc(r.meta)].filter(Boolean).join(sep),
              side: `<span>${ugx(r.paid)}</span><small>paid of ${ugx(r.due)}</small>` }) },
          ];

          let timer, controller, active = -1;
          const items = () => [...panel.querySelectorAll('.ns-item')];
          const setActive = i => {
            const list = items();
            if (!list.length) { active = -1; return; }
            active = (i + list.length) % list.length;
            list.forEach((el, n) => { el.classList.toggle('is-active', n === active); el.setAttribute('aria-selected', n === active ? 'true' : 'false'); });
            list[active].scrollIntoView({ block: 'nearest' });
          };

          // On phones the box sits mid-bar: line the panel up with the screen edges instead.
          const place = () => {
            panel.style.left = ''; panel.style.width = '';
            if (window.innerWidth < 576) {
              const box = panel.parentElement.getBoundingClientRect();
              panel.style.left = (16 - box.left) + 'px';
              panel.style.width = (window.innerWidth - 32) + 'px';
            }
          };
          const open = () => { place(); panel.classList.add('active'); input.setAttribute('aria-expanded', 'true'); };
          const close = () => { panel.classList.remove('active'); input.setAttribute('aria-expanded', 'false'); active = -1; };

          const show = html => { panel.innerHTML = html; active = -1; open(); };
          const skeleton = () => show(Array.from({ length: 3 }, () => '<div class="ns-skel"><i></i><div style="flex:1"><b style="width:55%"></b><b style="width:35%"></b></div></div>').join(''));

          function render(data, q) {
            const filled = groups.filter(g => (data[g.key] || []).length);
            if (!filled.length) {
              show(`<div class="ns-empty"><i class="bx bx-search-alt"></i>Nothing matches “${esc(q)}”<small>Try a surname, a student code, a class like “P5”, or a term like “2nd Term 2027”.</small></div>`);
              return;
            }
            const total = filled.reduce((n, g) => n + data[g.key].length, 0);
            let html = `<div class="ns-head"><span>Results for <strong>“${esc(q)}”</strong></span><span>${total} found</span></div>`;
            filled.forEach(g => {
              html += `<div class="ns-group" role="group" aria-label="${g.label}"><div class="ns-label">${g.label}<span class="ns-count">${data[g.key].length}</span></div>`;
              data[g.key].forEach(r => {
                const v = g.row(r, q);
                html += `<a class="ns-item" role="option" aria-selected="false" href="${esc(r.url)}">${v.icon}<span class="ns-body"><span class="ns-title d-block">${v.title}</span>${v.meta ? `<span class="ns-meta d-block">${v.meta}</span>` : ''}</span>${v.side ? `<span class="ns-side">${v.side}</span>` : ''}</a>`;
              });
              html += '</div>';
            });
            html += '<div class="ns-foot"><span><kbd>↑</kbd> <kbd>↓</kbd> to move</span><span><kbd>Enter</kbd> to open</span><span><kbd>Esc</kbd> to close</span></div>';
            show(html);
            setActive(0);
          }

          function run(q) {
            controller?.abort();
            controller = new AbortController();
            if (loader) loader.style.display = 'block';
            fetch(`/search?query=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: controller.signal })
              .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
              .then(data => { if (input.value.trim() === q) render(data, q); })
              .catch(e => { if (e.name !== 'AbortError') show('<div class="ns-empty"><i class="bx bx-error-circle"></i>Search isn’t working right now<small>Try again in a moment.</small></div>'); })
              .finally(() => { if (loader) loader.style.display = 'none'; });
          }

          input.setAttribute('role', 'combobox');
          input.setAttribute('aria-controls', 'search-results');
          input.setAttribute('aria-expanded', 'false');
          input.setAttribute('autocomplete', 'off');

          input.addEventListener('input', () => {
            const q = input.value.trim();
            clearTimeout(timer);
            if (q.length < 2) { controller?.abort(); close(); if (loader) loader.style.display = 'none'; return; }
            if (!panel.classList.contains('active') || !items().length) skeleton();
            timer = setTimeout(() => run(q), 250);
          });
          input.addEventListener('focus', () => { if (input.value.trim().length >= 2 && panel.innerHTML) open(); });
          input.addEventListener('keydown', e => {
            if (e.key === 'Escape') { close(); input.blur(); return; }
            if (!panel.classList.contains('active')) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
            else if (e.key === 'Enter') {
              const el = items()[active] || items()[0];
              if (el) { e.preventDefault(); window.location.href = el.href; }
            }
          });
          panel.addEventListener('mousemove', e => { const el = e.target.closest('.ns-item'); if (el) { const i = items().indexOf(el); if (i !== active) setActive(i); } });
          document.addEventListener('click', e => { if (!e.target.closest('.search-container')) close(); });
          window.addEventListener('resize', () => { if (panel.classList.contains('active')) place(); });
        })();

        const darkToggle = document.getElementById('dark-mode-toggle');
        const lightToggle = document.getElementById('light-mode-toggle');

        darkToggle.addEventListener('click', () => {
          document.body.setAttribute('data-theme', 'dark');
          localStorage.setItem('theme', 'dark');
          darkToggle.classList.add('d-none');
          lightToggle.classList.remove('d-none');
        });

        lightToggle.addEventListener('click', () => {
          document.body.setAttribute('data-theme', 'light');
          localStorage.setItem('theme', 'light');
          lightToggle.classList.add('d-none');
          darkToggle.classList.remove('d-none');
        });

        const savedTheme = localStorage.getItem('theme') || 'light';
        document.body.setAttribute('data-theme', savedTheme);
        if (savedTheme === 'dark') {
          darkToggle.classList.add('d-none');
          lightToggle.classList.remove('d-none');
        } else {
          lightToggle.classList.add('d-none');
          darkToggle.classList.remove('d-none');
        }

        const fullscreenBtn = document.getElementById('btnFullscreen');
        fullscreenBtn.addEventListener('click', () => {
          if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
            fullscreenBtn.querySelector('i').classList.replace('bx-fullscreen', 'bx-exit-fullscreen');
          } else {
            document.exitFullscreen();
            fullscreenBtn.querySelector('i').classList.replace('bx-exit-fullscreen', 'bx-fullscreen');
          }
        });

        document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
          toggle.addEventListener('click', function(e) {
            e.stopPropagation();
          });
        });

        document.addEventListener('DOMContentLoaded', () => {
          const body = document.body;
          const sidebar = document.querySelector('.sidebar-wrapper');
          const sidebarToggle = document.getElementById('sidebarToggle');
          const mobileOverlay = document.querySelector('.mobile-overlay');

          sidebarToggle?.addEventListener('click', () => {
            body.classList.toggle('sidebar-mobile-open');
          });

          mobileOverlay?.addEventListener('click', () => {
            body.classList.remove('sidebar-mobile-open');
          });

          window.addEventListener('resize', () => {
            if (window.innerWidth > 991.98) {
              body.classList.remove('sidebar-mobile-open');
              if (mobileOverlay) {
                mobileOverlay.style.opacity = '0';
                mobileOverlay.style.visibility = 'hidden';
              }
            }
          });
        });

      </script>
