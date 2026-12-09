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

  .search-results-dropdown {
    position: absolute;
    top: calc(100% + 0.5rem);
    left: 0;
    right: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    max-height: 400px;
    overflow-y: auto;
    z-index: 1050;
    opacity: 0;
    transform: translateY(-10px);
    visibility: hidden;
    transition: all 0.2s;
  }

  .search-results-dropdown.active {
    opacity: 1;
    transform: translateY(0);
    visibility: visible;
  }

  .search-category {
    padding: 1rem;
  }

  .search-category:not(:last-child) {
    border-bottom: 1px solid #e2e8f0;
  }

  .category-title {
    font-size: 0.875rem;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    margin-bottom: 0.5rem;
  }

  .search-item {
    display: flex;
    align-items: center;
    padding: 0.5rem;
    border-radius: 0.375rem;
    cursor: pointer;
    transition: background-color 0.2s;
  }

  .search-item:hover {
    background-color: #f8fafc;
  }

  .search-item-icon {
    width: 2rem;
    height: 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    border-radius: 0.375rem;
    margin-right: 0.75rem;
  }

  .search-item-content {
    flex: 1;
  }

  .search-item-title {
    font-weight: 500;
    color: #1e293b;
  }

  .search-item-subtitle {
    font-size: 0.875rem;
    color: #64748b;
  }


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


  .search-results-dropdown {
    position: absolute;
    top: calc(100% + 0.5rem);
    left: 0;
    right: 0;
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    max-height: 400px;
    overflow-y: auto;
    z-index: 1000;
    opacity: 0;
    transform: translateY(-10px);
    visibility: hidden;
    transition: all 0.3s ease;
  }

  .search-results-dropdown.active {
    opacity: 1;
    transform: translateY(0);
    visibility: visible;
  }


  .search-item {
    display: flex;
    align-items: center;
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background-color 0.2s ease;
  }

  .search-item:hover {
    background-color: #f8fafc;
  }

  .search-item-icon {
    width: 2rem;
    height: 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    border-radius: 6px;
    margin-right: 0.75rem;
  }

  .search-item-content {
    flex: 1;
  }

  .search-item-title {
    font-weight: 500;
    color: #1e293b;
  }

  .search-item-subtitle {
    font-size: 0.875rem;
    color: #64748b;
  }


  .no-results {
    padding: 1.5rem;
    text-align: center;
    color: #64748b;
  }

  /* Term chip */
  .term-chip { display:flex; align-items:center; gap:.75rem; padding:.375rem .875rem .375rem .625rem; margin-right:.75rem; border:1px solid #e5e7eb; border-radius:10px; background:#fff; color:#1e293b; text-decoration:none; white-space:nowrap; transition: border-color 150ms ease, transform 160ms cubic-bezier(0.23,1,0.32,1); }
  .term-chip:hover { border-color:#c7d2fe; color:#1e293b; }
  .term-chip:active { transform: scale(0.97); }
  button.term-chip { font: inherit; text-align: left; cursor: pointer; }
  .term-chip .tc-caret { font-size: 1rem; color: #94a3b8; margin-left: -.25rem; transition: transform 160ms cubic-bezier(0.23,1,0.32,1); }
  .term-chip[aria-expanded="true"] .tc-caret { transform: rotate(180deg); }
  .term-chip-wrap .term-pop { width: 300px; max-width: calc(100vw - 32px); padding: .25rem 0 .375rem; }
  .term-pop .tp-head { display: grid; gap: 2px; padding: .625rem 1rem .5rem; }
  .term-pop .tp-label { font-size: .6875rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; opacity: .6; }
  .term-pop .tp-name { font-size: .9375rem; }
  .term-pop .tp-range, .term-pop .tp-status { font-size: .8125rem; opacity: .75; font-variant-numeric: tabular-nums; }
  .term-pop .tp-bar { height: 6px; border-radius: 999px; background: rgba(99,102,241,.16); overflow: hidden; margin: .375rem 0 .125rem; }
  .term-pop .tp-bar span { display: block; height: 100%; border-radius: inherit; background: #6366f1; }
  .term-pop .tp-next { display: flex; gap: .5rem; align-items: flex-start; padding: .375rem 1rem; font-size: .8125rem; line-height: 1.4; }
  .term-pop .tp-next i { font-size: 1.05rem; color: #6366f1; margin-top: 1px; }
  .term-pop .tp-flag { display: inline-block; font-style: normal; font-size: .6875rem; font-weight: 600; color: #b45309; background: rgba(245,158,11,.14); border-radius: 999px; padding: 0 .5rem; margin-left: .25rem; }
  @media (max-width: 991.98px) { .term-chip .tc-caret { display: none; } }
  .term-chip .tc-ring { --p:0; width:30px; height:30px; border-radius:50%; flex-shrink:0; background: conic-gradient(#6366f1 calc(var(--p)*1%), #e0e7ff 0); display:grid; place-items:center; }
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
              <div class="search-results-dropdown shadow-sm" id="search-results"></div>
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
        let searchTimeout;
        const searchInput = document.getElementById('search-input');
        const searchResults = document.getElementById('search-results');
        const searchLoader = document.getElementById('search-loader');

        function getIconForCategory(category) {
          const icons = { students: 'bx bx-user', classes: 'bx bx-book', terms: 'bx bx-calendar', fees: 'bx bx-money' };
          return icons[category] || 'bx bx-file';
        }

        function formatMoney(amount) {
          return new Intl.NumberFormat('en-UG', { style: 'currency', currency: 'UGX' }).format(amount);
        }

        searchInput.addEventListener('input', function() {
          const query = this.value;
          clearTimeout(searchTimeout);

          if (query.length > 2) {
            searchLoader.style.display = 'block';
            searchResults.classList.add('active');

            searchTimeout = setTimeout(() => {
              fetch(`/search?query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                  let resultHtml = '';
                  const hasResults = Object.values(data).some(arr => arr.length > 0);

                  if (!hasResults) {
                    resultHtml = `
                <div class="no-results">
                  <i class='bx bx-search-alt' style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                  <p>No results found for "${query}"</p>
                </div>
              `;
                  } else {
                    if (data.students.length > 0) {
                      resultHtml += `
                  <div class="search-category">
                    <div class="category-title">Students</div>
                    ${data.students.map(student => `
                      <a href="/students/${student.id}" class="search-item">
                        <div class="search-item-icon"><i class="bx bx-user"></i></div>
                        <div class="search-item-content">
                          <div class="search-item-title">${student.first_name} ${student.surname}</div>
                          <div class="search-item-subtitle">Student Code: ${student.student_code}</div>
                        </div>
                      </a>
                    `).join('')}
                  </div>
                `;
                    }
                    if (data.classes.length > 0) {
                      resultHtml += `
                  <div class="search-category">
                    <div class="category-title">Classes</div>
                    ${data.classes.map(classItem => `
                      <a href="/classes/${classItem.id}" class="search-item">
                        <div class="search-item-icon"><i class="bx bx-book"></i></div>
                        <div class="search-item-content">
                          <div class="search-item-title">${classItem.name}</div>
                        </div>
                      </a>
                    `).join('')}
                  </div>
                `;
                    }
                    if (data.terms.length > 0) {
                      resultHtml += `
                  <div class="search-category">
                    <div class="category-title">Terms</div>
                    ${data.terms.map(term => `
                      <a href="/terms/${term.id}" class="search-item">
                        <div class="search-item-icon"><i class="bx bx-calendar"></i></div>
                        <div class="search-item-content"><div class="search-item-title">${term.type}</div></div>
                      </a>
                    `).join('')}
                  </div>
                `;
                    }
                    if (data.fees.length > 0) {
                      resultHtml += `
                  <div class="search-category">
                    <div class="category-title">Fees</div>
                    ${data.fees.map(fee => `
                      <a href="/fees/${fee.id}" class="search-item">
                        <div class="search-item-icon"><i class="bx bx-money"></i></div>
                        <div class="search-item-content"><div class="search-item-title">${formatMoney(fee.amount_paid)}</div></div>
                      </a>
                    `).join('')}
                  </div>
                `;
                    }
                  }
                  searchResults.innerHTML = resultHtml;
                  searchLoader.style.display = 'none';
                })
                .catch(error => {
                  searchResults.innerHTML = `
              <div class="no-results">
                <i class='bx bx-error-circle' style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                <p>An error occurred while searching</p>
              </div>
            `;
                  searchLoader.style.display = 'none';
                });
            }, 300);
          } else {
            searchResults.classList.remove('active');
            searchLoader.style.display = 'none';
          }
        });

        document.addEventListener('click', function(event) {
          if (!event.target.closest('.search-container')) {
            searchResults.classList.remove('active');
          }
        });

        searchResults.addEventListener('click', function(event) {
          event.stopPropagation();
        });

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
