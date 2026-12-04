{{--
  Recursive submenu. When included from verticalMenu, $canSee (permission + role)
  and $isHere (route prefix or exact URL) are inherited; otherwise fall back to
  plain permission checks and exact route matching.
--}}
<ul class="menu-sub">
  @if (isset($menu))
    @foreach($menu as $submenu)

      @php
        $canShowSubmenu = isset($canSee) && $canSee instanceof \Closure
          ? $canSee($submenu)
          : (!isset($submenu->permission) || auth()->user()->can($submenu->permission));
      @endphp

      @if ($canShowSubmenu)
        {{-- submenu headers --}}
        @if (isset($submenu->menuHeader))
          <li class="menu-header small text-uppercase">
            <span class="menu-header-text">{{ __($submenu->menuHeader) }}</span>
          </li>
        @else

          {{-- active menu method --}}
          @php
            $activeClass = null;
            $routeNow = Route::currentRouteName() ?? '';
            if ($routeNow === 'school-partials') { $routeNow = 'home'; }

            if (isset($submenu->submenu)) {
              foreach ((array) ($submenu->slug ?? []) as $slug) {
                if ($slug !== '' && str_starts_with($routeNow, $slug)) { $activeClass = 'active open'; }
              }
            } elseif (isset($isHere) && $isHere instanceof \Closure) {
              $activeClass = $isHere($submenu) ? 'active' : null;
            } elseif ($routeNow === ($submenu->slug ?? null)
                || (isset($submenu->url) && trim($submenu->url, '/') !== '' && request()->is(trim($submenu->url, '/')))) {
              $activeClass = 'active';
            }
          @endphp

          {{-- submenu --}}
          <li class="menu-item {{ $activeClass }}">
            <a href="{{ isset($submenu->url) ? url($submenu->url) : 'javascript:void(0);' }}"
               class="{{ isset($submenu->submenu) ? 'menu-link menu-toggle' : 'menu-link' }}"
               @if (!empty($submenu->target)) target="_blank" rel="noopener" @endif
               @if ($activeClass === 'active') aria-current="page" @endif>
              @isset($submenu->icon)
                <i class="{{ $submenu->icon }}"></i>
              @endisset
              <div>{{ isset($submenu->name) ? __($submenu->name) : '' }}</div>
            </a>

            {{-- nested submenu --}}
            @isset($submenu->submenu)
              @include('layouts.sections.menu.submenu', ['menu' => $submenu->submenu])
            @endisset
          </li>
        @endif
      @endif
    @endforeach
  @endif
</ul>
