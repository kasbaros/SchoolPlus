@php
  use Illuminate\Support\Facades\Auth;
  use Illuminate\Support\Facades\Route;
  use Illuminate\Support\Str;

  $authUser = Auth::user();
  $school = $authUser?->school;
  $userSchool = $school?->name ?? 'No School Assigned';
  $currentRouteName = Route::currentRouteName() ?? '';
  // The dashboard's menu slug is "home", but "/" redirects to the school-partials route
  if ($currentRouteName === 'school-partials') { $currentRouteName = 'home'; }

  // School badge: "Secondary · S1–S6"
  $levels = $school?->levels;
  if (is_string($levels)) { $levels = json_decode($levels, true); }
  $schoolBadge = collect([
    $school?->type ? Str::headline($school->type) : null,
    (is_array($levels) && isset($levels['min'], $levels['max'])) ? $levels['min'].'–'.$levels['max'] : null,
  ])->filter()->implode(' · ');
  $schoolInitials = collect(preg_split('/\s+/', trim($userSchool)))
    ->reject(fn ($w) => in_array(strtolower($w), ['of', 'the', 'and', '&']))
    ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

  $userName = $authUser?->name ?? 'Guest';
  $userInitials = collect(preg_split('/\s+/', trim($userName)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
  $userRole = method_exists($authUser, 'getRoleNames') ? $authUser->getRoleNames()->first() : null;
  $userRole = Str::headline($userRole ?: ($authUser?->role ?? 'member'));

  // A route "belongs" to a menu slug when it equals it or starts with it
  $matchesSlug = function ($slug) use ($currentRouteName) {
    foreach ((array) $slug as $s) {
      if ($s !== '' && $currentRouteName !== '' && str_starts_with($currentRouteName, $s)) return true;
    }
    return false;
  };
  // Spatie roles plus the legacy users.role column, lower-cased for comparison
  $roleNames = ($authUser && method_exists($authUser, 'getRoleNames'))
    ? $authUser->getRoleNames()->map(fn ($r) => strtolower($r))->all() : [];
  if ($authUser?->role) { $roleNames[] = strtolower($authUser->role); }

  // An item shows when the user passes its permission AND its role (if either is set)
  $canSee = function ($item) use ($authUser, $roleNames) {
    if (!$authUser) return false;
    if (isset($item->permission) && !$authUser->can($item->permission)) return false;
    if (isset($item->role) && !array_intersect(array_map('strtolower', explode('|', $item->role)), $roleNames)) return false;
    return true;
  };

  // The current page belongs to an item by route-name prefix, or by its exact URL (for unnamed routes like /logs)
  $isHere = function ($item) use ($matchesSlug) {
    if (isset($item->slug) && $matchesSlug($item->slug)) return true;
    $path = isset($item->url) ? trim($item->url, '/') : '';
    return $path !== '' && request()->is($path);
  };

  // Group the menu into sections, dropping hidden items, empty groups and empty sections
  $sections = [];
  $section = ['header' => null, 'zone' => null, 'icon' => null, 'items' => []];
  foreach ($menuData[0]->menu as $m) {
    if (isset($m->menuHeader)) {
      $sections[] = $section;
      $section = ['header' => $m->menuHeader, 'zone' => $m->zone ?? null, 'icon' => $m->icon ?? null, 'items' => []];
      continue;
    }
    if (!$canSee($m)) continue;
    $children = collect($m->submenu ?? [])->filter(fn ($s) => !isset($s->menuHeader) && $canSee($s))->values();
    if (isset($m->submenu) && $children->isEmpty()) continue;
    $section['items'][] = ['menu' => $m, 'children' => $children];
  }
  $sections[] = $section;
  $sections = array_values(array_filter($sections, fn ($s) => count($s['items']) > 0));

  // ── Rail + panel model ──────────────────────────────────────────────
  // Each section becomes a rail button. Its panel view lists rows; a row is a
  // link, or a group (more than one page) that slides into its own sub-view.
  $bare = fn ($c) => trim(preg_replace('/\b(menu-icon|tf-icons)\b/', '', (string) $c));
  $nav = [];
  $activeSec = null;
  $activeView = null;

  foreach ($sections as $i => $sec) {
    $rows = [];
    $title = $sec['header'] ? __($sec['header']) : null;

    foreach ($sec['items'] as $j => $entry) {
      $m = $entry['menu'];
      $kids = $entry['children'];
      $single = ($kids->count() === 1 && isset($kids[0]->url) && !isset($kids[0]->submenu)) ? $kids[0] : null;
      if (!$single && !isset($m->submenu) && isset($m->url)) { $single = $m; }

      $row = [
        'label' => __($m->name ?? ($single->name ?? '')),
        'icon' => $bare($m->icon ?? '') ?: 'bx bx-circle',
        'badge' => $m->badge ?? null,
      ];

      if ($single) {
        $row += [
          'type' => 'link',
          'href' => url($single->url),
          'target' => $single->target ?? ($m->target ?? null),
          'here' => $isHere($single) || $matchesSlug($m->slug ?? ''),
          'crumb' => $title,
        ];
      } else {
        $links = $kids->map(fn ($c) => [
          'label' => __($c->name ?? ''),
          'href' => isset($c->url) ? url($c->url) : '#',
          'target' => $c->target ?? null,
          'here' => $isHere($c),
        ])->all();
        $row += [
          'type' => 'group',
          'key' => "s{$i}g{$j}",
          'links' => $links,
          'hint' => $m->hint ?? collect($links)->pluck('label')->take(3)->implode(' · '),
          'here' => collect($links)->contains('here', true) || $matchesSlug($m->slug ?? ''),
          'crumb' => trim(($title ? $title.' › ' : '').$row['label']),
        ];
      }

      if ($row['here'] && $activeSec === null) {
        $activeSec = $i;
        $activeView = $row['type'] === 'group' ? $row['key'] : "s{$i}";
      }
      $rows[] = $row;
    }

    $direct = !$sec['header'] && count($rows) === 1 && $rows[0]['type'] === 'link';
    $nav[] = [
      'key' => "s{$i}",
      'title' => $title ?? ($rows[0]['label'] ?? __('Menu')),
      'short' => Str::before($title ?? ($rows[0]['label'] ?? ''), ' & '),
      'icon' => $bare($sec['icon'] ?? '') ?: ($rows[0]['icon'] ?? 'bx bx-grid-alt'),
      'settings' => ($sec['zone'] ?? null) === 'settings',
      'direct' => $direct,
      'rows' => $rows,
      'here' => collect($rows)->contains('here', true),
    ];
  }

  // Nothing matched (profile, a detail page outside the menu): open the first real section
  if ($activeView === null) {
    foreach ($nav as $i => $n) {
      if (!$n['direct']) { $activeSec = $i; $activeView = $n['key']; break; }
    }
  }
  $shownSec = $activeSec !== null && !$nav[$activeSec]['direct'] ? $activeSec : null;
  if ($shownSec === null) {
    foreach ($nav as $i => $n) { if (!$n['direct']) { $shownSec = $i; $activeView = $n['key']; break; } }
  }
  $mainNav = array_filter($nav, fn ($n) => !$n['settings']);
  $settingsNav = array_filter($nav, fn ($n) => $n['settings']);
@endphp

{{-- Restore the collapsed rail before first paint so the page never jumps --}}
<script>
  try { if (window.innerWidth >= 1200 && localStorage.getItem('sbCollapsed') === '1') document.documentElement.classList.add('sb-collapsed'); } catch (e) {}
</script>

<style>
  /* ── App shell: rail + sliding panel ───────────────────────────── */
  :root {
    --sb-rail: 72px;
    --sb-panel: 248px;
    --sb-w: calc(var(--sb-rail) + var(--sb-panel));
    --sb-rail-bg: #070B14;
    --sb-bg-1: #0F1624;
    --sb-bg-2: #0B111D;
    --sb-line: rgba(148, 163, 184, .10);
    --sb-text: #A9B4C8;
    --sb-text-dim: #8E9AB2;
    --sb-text-strong: #F1F5F9;
    --sb-label: #66748C;
    --sb-icon: #7C89A3;
    --sb-hover: rgba(148, 163, 184, .08);
    --sb-accent: var(--brand-400);
    --sb-accent-soft: rgba(var(--brand-500-rgb), .16);
    --sb-mint: #34D399;
    --sb-ease: cubic-bezier(0.23, 1, 0.32, 1);
    --sb-slide: 220ms;
  }
  html.sb-collapsed { --sb-w: var(--sb-rail); }

  #layout-menu.layout-menu {
    width: var(--sb-w) !important;
    flex-direction: row !important;
    align-items: stretch;
    padding: 0 !important; /* demo.css pads every <aside> by 24px */
    background: var(--sb-rail-bg) !important;
    color: var(--sb-text);
    border-right: 1px solid rgba(15, 23, 42, .6);
    box-shadow: none;
    font-feature-settings: "cv11", "ss01";
    overflow: visible;
  }
  #layout-menu .menu-inner { display: none !important; }

  /* ── Rail ── */
  #layout-menu .sbr {
    width: var(--sb-rail); flex-shrink: 0; height: 100%;
    display: flex; flex-direction: column; align-items: center;
    padding: 14px 0 12px; gap: 4px; position: relative; z-index: 2;
    background: var(--sb-rail-bg);
    border-right: 1px solid var(--sb-line);
  }
  #layout-menu .sbr-logo {
    width: 40px; height: 40px; border-radius: 12px; flex-shrink: 0; margin-bottom: 14px;
    display: grid; place-items: center; color: var(--brand-ink); font-size: 1.3125rem; text-decoration: none;
    background: linear-gradient(135deg, var(--brand-500) 0%, var(--brand) 45%, #10B981 100%);
    box-shadow: 0 6px 18px -4px rgba(var(--brand-500-rgb), .55), inset 0 1px 0 rgba(255, 255, 255, .25);
    transition: transform 160ms var(--sb-ease);
  }
  #layout-menu .sbr-logo:active { transform: scale(.95); }
  /* The school's own badge: on white so any colours in it read true */
  #layout-menu .sbr-logo--badge { background: #fff; box-shadow: 0 4px 14px -4px rgba(0, 0, 0, .35); }
  #layout-menu .sbr-logo--badge img { max-width: 32px !important; }
  #layout-menu .sbr-group { display: flex; flex-direction: column; align-items: center; gap: 2px; width: 100%; }
  #layout-menu .sbr-scroll { flex: 1; min-height: 0; overflow-y: auto; scrollbar-width: none; }
  #layout-menu .sbr-scroll::-webkit-scrollbar { display: none; }
  #layout-menu .sbr-sep { width: 28px; height: 1px; background: var(--sb-line); margin: 8px 0; flex-shrink: 0; }

  #layout-menu .sbr-btn {
    position: relative; width: 60px; min-height: 54px; padding: 6px 2px 5px;
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
    border: 0; border-radius: 12px; background: transparent; color: var(--sb-text-dim);
    text-decoration: none; cursor: pointer; font: inherit;
    transition: color 150ms ease, transform 160ms var(--sb-ease);
  }
  #layout-menu .sbr-ico {
    width: 40px; height: 30px; border-radius: 10px; display: grid; place-items: center;
    font-size: 1.25rem; color: var(--sb-icon);
    transition: background-color 150ms ease, color 150ms ease;
  }
  #layout-menu .sbr-txt {
    font-size: .625rem; font-weight: 550; letter-spacing: .01em; line-height: 1.1;
    max-width: 58px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  #layout-menu .sbr-btn:active { transform: scale(.96); }
  #layout-menu .sbr-btn:focus-visible { outline: none; }
  #layout-menu .sbr-btn:focus-visible .sbr-ico { box-shadow: 0 0 0 2px var(--sb-accent); }
  @media (hover: hover) {
    #layout-menu .sbr-btn:hover { color: var(--sb-text-strong); }
    #layout-menu .sbr-btn:hover .sbr-ico { background: var(--sb-hover); color: var(--brand-200); }
  }
  /* Panel is showing this section */
  #layout-menu .sbr-btn.is-shown { color: var(--sb-text-strong); }
  #layout-menu .sbr-btn.is-shown .sbr-ico { background: var(--sb-accent-soft); color: var(--brand-200); box-shadow: inset 0 0 0 1px rgba(var(--brand-400-rgb), .22); }
  /* You are somewhere inside this section */
  #layout-menu .sbr-btn.is-here::before {
    content: ''; position: absolute; left: -6px; top: 12px; height: 22px; width: 3px;
    border-radius: 0 3px 3px 0; background: linear-gradient(180deg, var(--brand-300), var(--sb-mint));
  }
  #layout-menu .sbr-btn.is-here .sbr-ico { color: var(--brand-300); }

  #layout-menu .sbr-foot { display: flex; flex-direction: column; align-items: center; gap: 6px; width: 100%; flex-shrink: 0; }
  #layout-menu .sbr-tool {
    width: 36px; height: 36px; border-radius: 10px; border: 0; padding: 0;
    display: grid; place-items: center; font-size: 1.125rem;
    color: var(--sb-icon); background: transparent; cursor: pointer;
    transition: background-color 150ms ease, color 150ms ease, transform 160ms var(--sb-ease);
  }
  #layout-menu .sbr-tool:hover { background: var(--sb-hover); color: #fff; }
  #layout-menu .sbr-tool.is-danger:hover { color: #FCA5A5; background: rgba(239, 68, 68, .12); }
  #layout-menu .sbr-tool:active { transform: scale(.94); }
  #layout-menu .sbr-tool:focus-visible { outline: 2px solid var(--sb-accent); outline-offset: 1px; }
  #layout-menu .sbr-tool .sb-when-collapsed { display: none; }
  html.sb-collapsed #layout-menu .sbr-tool .sb-when-open { display: none; }
  html.sb-collapsed #layout-menu .sbr-tool .sb-when-collapsed { display: inline; }
  @media (max-width: 1199.98px) { #layout-menu .sbr-collapse { display: none; } }

  #layout-menu .sbr-avatar {
    width: 36px; height: 36px; border-radius: 50%; display: grid; place-items: center; text-decoration: none;
    font-size: .75rem; font-weight: 700; color: #0F1624;
    background: linear-gradient(135deg, var(--brand-200), #A7F3D0);
    box-shadow: 0 0 0 2px var(--sb-rail-bg), 0 0 0 3px rgba(148, 163, 184, .18);
    transition: transform 160ms var(--sb-ease), box-shadow 150ms ease;
  }
  #layout-menu .sbr-avatar:hover { box-shadow: 0 0 0 2px var(--sb-rail-bg), 0 0 0 3px var(--sb-accent); }
  #layout-menu .sbr-avatar:active { transform: scale(.95); }
  #layout-menu .sbr-avatar:focus-visible { outline: 2px solid var(--sb-accent); outline-offset: 3px; }

  /* ── Panel ── */
  #layout-menu .sbp {
    width: var(--sb-panel); flex-shrink: 0; height: 100%; min-width: 0;
    display: flex; flex-direction: column; position: relative; z-index: 1;
    background:
      radial-gradient(320px 220px at 0% 0%, rgba(var(--brand-500-rgb), .14), transparent 70%),
      radial-gradient(300px 260px at 100% 100%, rgba(16, 185, 129, .06), transparent 70%),
      linear-gradient(180deg, var(--sb-bg-1) 0%, var(--sb-bg-2) 100%);
  }
  #layout-menu .sbp-head {
    display: flex; align-items: center; gap: .5rem;
    height: 68px; padding: 0 .875rem 0 1.125rem; flex-shrink: 0;
  }
  #layout-menu .sbp-title {
    flex: 1; min-width: 0; margin: 0;
    color: var(--sb-text-strong); font-size: 1.0625rem; font-weight: 650; letter-spacing: -.015em;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  #layout-menu .sbp-close {
    width: 32px; height: 32px; border-radius: 8px; flex-shrink: 0;
    display: none !important; place-items: center; color: var(--sb-text);
    background: var(--sb-hover); border: 0; text-decoration: none;
  }
  @media (max-width: 1199.98px) { #layout-menu .sbp-close { display: grid !important; } }

  /* Search */
  #layout-menu .sb-search { position: relative; flex-shrink: 0; margin: 0 .875rem .625rem; }
  #layout-menu .sb-search > i {
    position: absolute; left: .75rem; top: 50%; transform: translateY(-50%);
    font-size: 1rem; color: var(--sb-label); pointer-events: none; transition: color 150ms ease;
  }
  #layout-menu .sb-search input {
    width: 100%; height: 36px; padding: 0 2.25rem;
    border-radius: 10px; border: 1px solid var(--sb-line);
    background: rgba(2, 6, 23, .38); color: var(--sb-text-strong);
    font: inherit; font-size: .8125rem; outline: none;
    transition: border-color 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
  }
  #layout-menu .sb-search input::placeholder { color: var(--sb-label); }
  #layout-menu .sb-search input::-webkit-search-cancel-button { filter: invert(.7); cursor: pointer; }
  #layout-menu .sb-search input:focus {
    border-color: rgba(var(--brand-400-rgb), .5); background: rgba(2, 6, 23, .55);
    box-shadow: 0 0 0 3px rgba(var(--brand-500-rgb), .18);
  }
  #layout-menu .sb-search:focus-within > i { color: var(--sb-accent); }
  #layout-menu .sb-search kbd {
    position: absolute; right: .5rem; top: 50%; transform: translateY(-50%);
    min-width: 20px; height: 20px; padding: 0 .3rem; display: grid; place-items: center;
    border-radius: 5px; border: 1px solid rgba(148, 163, 184, .2); background: rgba(148, 163, 184, .08);
    color: var(--sb-label); font: 600 .6875rem/1 ui-monospace, SFMono-Regular, Menlo, monospace;
    box-shadow: none; pointer-events: none;
  }
  #layout-menu .sb-search.has-value kbd,
  #layout-menu .sb-search:focus-within kbd { display: none; }
  @media (hover: none) { #layout-menu .sb-search kbd { display: none; } }

  /* Stage: views slide over one another */
  #layout-menu .sbp-stage { position: relative; flex: 1; min-height: 0; overflow: hidden; }
  #layout-menu .sbp-view {
    position: absolute; inset: 0; overflow-y: auto; overscroll-behavior: contain;
    padding: .125rem .625rem 1rem;
    transform: translateX(100%); opacity: 0; visibility: hidden;
    transition: transform var(--sb-slide) var(--sb-ease), opacity var(--sb-slide) var(--sb-ease), visibility 0s linear var(--sb-slide);
    scrollbar-width: thin; scrollbar-color: rgba(148, 163, 184, .22) transparent;
    mask-image: linear-gradient(180deg, transparent 0, #000 8px, #000 calc(100% - 18px), transparent 100%);
  }
  #layout-menu .sbp-view.is-active { transform: none; opacity: 1; visibility: visible; transition-delay: 0s; }
  #layout-menu .sbp-view.is-behind { transform: translateX(-28%); opacity: 0; }
  #layout-menu .sbp-stage.no-anim .sbp-view { transition: none !important; }

  /* Rows */
  #layout-menu .sbp-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 2px; }
  #layout-menu .sbp-row {
    position: relative; display: flex; align-items: center; gap: .75rem; width: 100%;
    min-height: 40px; padding: .4375rem .625rem; border: 0; border-radius: 10px;
    background: transparent; color: var(--sb-text); text-align: left; text-decoration: none; cursor: pointer;
    font: inherit; font-size: .84375rem; font-weight: 500; letter-spacing: -.003em;
    transition: background-color 150ms ease, color 150ms ease, transform 160ms var(--sb-ease);
  }
  #layout-menu .sbp-row > i:first-child {
    width: 30px; height: 30px; border-radius: 9px; flex-shrink: 0; display: grid; place-items: center;
    font-size: 1.0625rem; color: var(--sb-icon);
    background: rgba(148, 163, 184, .06); box-shadow: inset 0 0 0 1px rgba(148, 163, 184, .08);
    transition: color 150ms ease, background-color 150ms ease;
  }
  #layout-menu .sbp-text { flex: 1; min-width: 0; display: flex; flex-direction: column; line-height: 1.25; }
  #layout-menu .sbp-name, #layout-menu .sbp-hint { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  #layout-menu .sbp-hint { font-size: .6875rem; font-weight: 450; color: var(--sb-label); margin-top: 2px; }
  #layout-menu .sbp-chev { font-size: 1.125rem; color: var(--sb-label); flex-shrink: 0; margin-right: -2px; transition: transform 160ms var(--sb-ease), color 150ms ease; }
  #layout-menu .sbp-row .badge { margin-left: auto; font-size: .625rem; padding: .25rem .5rem; border-radius: 6px; letter-spacing: .03em; }
  #layout-menu .sbp-row:active { transform: scale(.98); }
  #layout-menu .sbp-row:focus-visible { outline: 2px solid var(--sb-accent); outline-offset: -2px; }
  @media (hover: hover) {
    #layout-menu .sbp-row:hover { background: var(--sb-hover); color: var(--sb-text-strong); }
    #layout-menu .sbp-row:hover > i:first-child { color: var(--brand-200); }
    #layout-menu .sbp-row:hover .sbp-chev { color: var(--sb-text); transform: translateX(2px); }
  }
  /* The group you are inside */
  #layout-menu .sbp-row.is-here { color: var(--sb-text-strong); }
  #layout-menu .sbp-row.is-here > i:first-child { color: var(--brand-300); background: var(--sb-accent-soft); box-shadow: inset 0 0 0 1px rgba(var(--brand-400-rgb), .22); }
  /* The page you are on */
  #layout-menu .sbp-row.is-current {
    color: #fff;
    background: linear-gradient(90deg, rgba(var(--brand-500-rgb), .26) 0%, rgba(var(--brand-500-rgb), .10) 100%);
    box-shadow: inset 0 0 0 1px rgba(var(--brand-400-rgb), .18);
  }
  #layout-menu .sbp-row.is-current > i:first-child { color: var(--brand-200); background: rgba(var(--brand-500-rgb), .22); box-shadow: none; }

  /* Sub-view */
  #layout-menu .sbp-back {
    position: sticky; top: 0; z-index: 1;
    display: flex; align-items: center; gap: .25rem; width: 100%;
    margin: 0 0 .25rem; padding: .375rem .5rem .375rem .25rem; border: 0; border-radius: 8px;
    background: transparent; color: var(--sb-text-dim); cursor: pointer;
    font: inherit; font-size: .75rem; font-weight: 600; letter-spacing: .01em;
    transition: color 150ms ease, background-color 150ms ease;
  }
  #layout-menu .sbp-back i { font-size: 1.125rem; transition: transform 160ms var(--sb-ease); }
  #layout-menu .sbp-back:hover { color: var(--sb-text-strong); background: var(--sb-hover); }
  #layout-menu .sbp-back:hover i { transform: translateX(-2px); }
  #layout-menu .sbp-back:focus-visible { outline: 2px solid var(--sb-accent); outline-offset: -2px; }
  #layout-menu .sbp-sub-head { display: flex; align-items: center; gap: .75rem; padding: .375rem .625rem .875rem; }
  #layout-menu .sbp-sub-head > i {
    width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; flex-shrink: 0;
    font-size: 1.1875rem; color: var(--brand-200); background: var(--sb-accent-soft); box-shadow: inset 0 0 0 1px rgba(var(--brand-400-rgb), .22);
  }
  #layout-menu .sbp-sub-head b { display: block; color: var(--sb-text-strong); font-size: .9375rem; font-weight: 650; letter-spacing: -.01em; line-height: 1.2; }
  #layout-menu .sbp-sub-head small { color: var(--sb-label); font-size: .6875rem; }

  /* Pages inside a group: a quiet tree */
  #layout-menu .sbp-tree { position: relative; }
  #layout-menu .sbp-tree::before {
    content: ''; position: absolute; left: 22px; top: 6px; bottom: 6px; width: 1px; background: rgba(148, 163, 184, .14);
  }
  #layout-menu .sbp-tree .sbp-row { min-height: 36px; padding-left: 2.5rem; font-size: .8125rem; color: var(--sb-text-dim); }
  #layout-menu .sbp-tree .sbp-row::before {
    content: ''; position: absolute; left: 20px; top: 50%; width: 5px; height: 5px; margin-top: -2.5px; border-radius: 50%;
    background: #3A475E; box-shadow: 0 0 0 3px var(--sb-bg-1);
    transition: background-color 150ms ease, transform 200ms var(--sb-ease);
  }
  #layout-menu .sbp-tree .sbp-row.is-current { color: #fff; font-weight: 550; background: rgba(var(--brand-500-rgb), .14); box-shadow: none; }
  #layout-menu .sbp-tree .sbp-row.is-current::before {
    background: var(--sb-mint); transform: scale(1.25);
    box-shadow: 0 0 0 3px var(--sb-bg-1), 0 0 10px rgba(52, 211, 153, .6);
  }

  /* Search results */
  #layout-menu .sbp-res-head { padding: .25rem .625rem .5rem; color: var(--sb-label); font-size: .65625rem; font-weight: 600; letter-spacing: .09em; text-transform: uppercase; }
  #layout-menu .sbp-row mark { background: none; color: var(--brand-200); padding: 0; font-weight: 650; }
  #layout-menu .sb-empty {
    display: flex; flex-direction: column; align-items: center; gap: .5rem;
    margin: 1rem .25rem; padding: 1.25rem 1rem; text-align: center;
    border-radius: 12px; border: 1px dashed rgba(148, 163, 184, .18);
    color: var(--sb-label); font-size: .8125rem;
  }
  #layout-menu .sb-empty[hidden] { display: none; }
  #layout-menu .sb-empty i { font-size: 1.5rem; color: #4B5873; }
  #layout-menu .sb-empty b { color: var(--sb-text-strong); font-weight: 600; word-break: break-word; }

  /* School card */
  #layout-menu .sb-school {
    margin: .25rem .875rem .875rem; padding: .625rem .75rem; border-radius: 14px; flex-shrink: 0;
    display: flex; align-items: center; gap: .625rem;
    background: linear-gradient(180deg, rgba(255, 255, 255, .05), rgba(255, 255, 255, .02));
    border: 1px solid var(--sb-line);
  }
  #layout-menu .sb-school-mark {
    width: 34px; height: 34px; border-radius: 10px; flex-shrink: 0; display: grid; place-items: center;
    font-size: .75rem; font-weight: 700; letter-spacing: .02em; color: var(--brand-200);
    background: rgba(var(--brand-500-rgb), .16); border: 1px solid rgba(var(--brand-400-rgb), .22);
  }
  /* A real badge sits on white, like the rail logo, so dark or transparent artwork stays legible. */
  #layout-menu .sb-school-mark--logo { background: #fff; border-color: transparent; overflow: hidden; }
  #layout-menu .sb-school-mark--logo img { max-width: 28px !important; max-height: 26px; }
  #layout-menu .sb-school-name {
    color: var(--sb-text-strong); font-size: .78125rem; font-weight: 600; line-height: 1.3; text-transform: capitalize;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
  }
  #layout-menu .sb-school-badge { display: inline-flex; align-items: center; gap: .375rem; margin-top: .125rem; font-size: .6875rem; font-weight: 500; color: var(--sb-text); }
  #layout-menu .sb-live { width: 6px; height: 6px; border-radius: 50%; background: var(--sb-mint); position: relative; flex-shrink: 0; }
  #layout-menu .sb-live::after {
    content: ''; position: absolute; inset: -3px; border-radius: 50%;
    background: var(--sb-mint); opacity: .35; animation: sbPulse 2.4s var(--sb-ease) infinite;
  }
  @keyframes sbPulse { 0% { transform: scale(.6); opacity: .45; } 70%, 100% { transform: scale(1.8); opacity: 0; } }

  /* ── Desktop layout ── */
  @media (min-width: 1200px) {
    .layout-menu-fixed .layout-page,
    .layout-menu-fixed-offcanvas .layout-page { padding-left: var(--sb-w) !important; }

    /* Collapsed: rail only; the panel flies out over the page */
    html.sb-collapsed #layout-menu .sbp {
      position: absolute; top: 0; bottom: 0; left: var(--sb-rail);
      transform: translateX(-12px); opacity: 0; visibility: hidden; pointer-events: none;
      border-right: 1px solid var(--sb-line);
      box-shadow: 24px 0 48px -12px rgba(2, 6, 23, .5);
      transition: transform 200ms var(--sb-ease), opacity 200ms var(--sb-ease), visibility 0s linear 200ms;
    }
    html.sb-collapsed.sb-flyout #layout-menu .sbp {
      transform: none; opacity: 1; visibility: visible; pointer-events: auto; transition-delay: 0s;
    }
    html.sb-collapsed #layout-menu.sb-instant .sbp { transition: none; }
    html.sb-collapsed:not(.sb-flyout) #layout-menu .sbr-btn.is-shown:not(:hover) .sbr-ico { background: transparent; box-shadow: none; }
  }

  /* ── Small screens: Sneat's drawer ── */
  @media (max-width: 1199.98px) {
    :root { --sb-panel: min(248px, calc(92vw - var(--sb-rail))); }
    #layout-menu.layout-menu { box-shadow: 24px 0 48px -12px rgba(2, 6, 23, .45); }
  }

  /* ── App shell: canvas + floating glass navbar ─────────────────── */
  :root { --bs-body-font-family: "Inter", "Public Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
  body {
    font-family: var(--bs-body-font-family);
    background-color: #F4F6FB !important;
    background-image:
      radial-gradient(900px 520px at 100% -10%, rgba(var(--brand-500-rgb), .09), transparent 60%),
      radial-gradient(700px 480px at 20% -15%, rgba(16, 185, 129, .06), transparent 60%),
      radial-gradient(rgba(15, 23, 42, .045) 1px, transparent 1px) !important;
    background-size: auto, auto, 22px 22px !important;
    background-attachment: fixed !important;
    -webkit-font-smoothing: antialiased;
  }
  .layout-wrapper, .layout-container, .layout-page, .content-wrapper { background: transparent !important; }

  #layout-navbar.navbar-detached {
    position: sticky; top: 12px; z-index: 1030;
    background: rgba(255, 255, 255, .78) !important;
    -webkit-backdrop-filter: saturate(180%) blur(14px);
    backdrop-filter: saturate(180%) blur(14px);
    border: 1px solid rgba(226, 232, 240, .9);
    border-radius: 16px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px -12px rgba(15, 23, 42, .12) !important;
  }

  body[data-theme="dark"] {
    background-color: #070B14 !important;
    background-image:
      radial-gradient(900px 520px at 100% -10%, rgba(var(--brand-500-rgb), .14), transparent 60%),
      radial-gradient(700px 480px at 20% -15%, rgba(16, 185, 129, .08), transparent 60%),
      radial-gradient(rgba(148, 163, 184, .07) 1px, transparent 1px) !important;
  }
  body[data-theme="dark"] #layout-navbar.navbar-detached {
    background: rgba(15, 22, 36, .72) !important;
    border-color: rgba(148, 163, 184, .14);
    box-shadow: 0 8px 24px -12px rgba(0, 0, 0, .6) !important;
  }
  /* In dark mode the rail sits on a near-identical canvas: give it an edge */
  body[data-theme="dark"] #layout-menu.layout-menu { border-right-color: rgba(148, 163, 184, .10); }

  @media (prefers-reduced-motion: reduce) {
    #layout-menu .sb-live::after { animation: none; }
    #layout-menu *, #layout-menu .sbp { transition-duration: 0ms !important; transition-delay: 0ms !important; }
  }
</style>

<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme" aria-label="Main navigation">

  {{-- ── Rail: one icon per section ── --}}
  <nav class="sbr" aria-label="Sections">
    @if ($authUser?->school?->logo)
      <a href="{{ url('/') }}" class="sbr-logo sbr-logo--badge" title="{{ $authUser->school->name }}: home" aria-label="{{ $authUser->school->name }} home">@include('_partials.school-logo', ['school' => $authUser->school, 'size' => 32])</a>
    @else
      <a href="{{ url('/') }}" class="sbr-logo" title="SchoolPlus home" aria-label="SchoolPlus home"><i class="bx bxs-graduation" aria-hidden="true"></i></a>
    @endif

    <div class="sbr-group sbr-scroll">
      @foreach ($mainNav as $i => $n)
        @if ($n['direct'])
          @php $r = $n['rows'][0]; @endphp
          <a href="{{ $r['href'] }}" class="sbr-btn {{ $r['here'] ? 'is-here is-shown' : '' }}" title="{{ $n['title'] }}"
             @if ($r['here']) aria-current="page" @endif
             @if (!empty($r['target'])) target="_blank" rel="noopener" @endif>
            <span class="sbr-ico"><i class="{{ $n['icon'] }}" aria-hidden="true"></i></span>
            <span class="sbr-txt">{{ $n['short'] }}</span>
          </a>
        @else
          <button type="button" class="sbr-btn {{ $n['here'] ? 'is-here' : '' }} {{ $i === $shownSec ? 'is-shown' : '' }}"
                  data-sec="{{ $n['key'] }}" aria-controls="sbp" aria-pressed="{{ $i === $shownSec ? 'true' : 'false' }}" title="{{ $n['title'] }}">
            <span class="sbr-ico"><i class="{{ $n['icon'] }}" aria-hidden="true"></i></span>
            <span class="sbr-txt">{{ $n['short'] }}</span>
          </button>
        @endif
      @endforeach
    </div>

    <div class="sbr-foot">
      @foreach ($settingsNav as $i => $n)
        <button type="button" class="sbr-btn {{ $n['here'] ? 'is-here' : '' }} {{ $i === $shownSec ? 'is-shown' : '' }}"
                data-sec="{{ $n['key'] }}" aria-controls="sbp" aria-pressed="{{ $i === $shownSec ? 'true' : 'false' }}" title="{{ $n['title'] }}">
          <span class="sbr-ico"><i class="{{ $n['icon'] }}" aria-hidden="true"></i></span>
          <span class="sbr-txt">{{ $n['short'] }}</span>
        </button>
      @endforeach
      <span class="sbr-sep" aria-hidden="true"></span>
      <button type="button" class="sbr-tool sbr-collapse" id="sbCollapse" aria-pressed="false">
        <i class="bx bx-chevrons-left sb-when-open" aria-hidden="true"></i>
        <i class="bx bx-chevrons-right sb-when-collapsed" aria-hidden="true"></i>
        <span class="visually-hidden">Collapse the menu</span>
      </button>
      <a href="{{ route('profile.index') }}" class="sbr-avatar" title="{{ $userName }} · {{ $userRole }}" aria-label="My profile: {{ $userName }}">{{ $userInitials }}</a>
      <form method="POST" action="{{ route('logout') }}" class="m-0">
        @csrf
        <button type="submit" class="sbr-tool is-danger" title="Log out" aria-label="Log out"><i class="bx bx-log-out" aria-hidden="true"></i></button>
      </form>
    </div>
  </nav>

  {{-- ── Panel: the chosen section, sliding into groups ── --}}
  <div class="sbp" id="sbp">
    <div class="sbp-head">
      <h2 class="sbp-title" id="sbpTitle">{{ $shownSec !== null ? $nav[$shownSec]['title'] : '' }}</h2>
      <a href="javascript:void(0)" class="sbp-close layout-menu-toggle" aria-label="Close menu"><i class="bx bx-x" aria-hidden="true"></i></a>
    </div>

    <div class="sb-search" role="search">
      <i class="bx bx-search" aria-hidden="true"></i>
      <input type="search" id="sbFilter" placeholder="Search all pages" aria-label="Search all pages" aria-controls="sbResults" autocomplete="off" spellcheck="false" enterkeyhint="go">
      <kbd aria-hidden="true">/</kbd>
    </div>

    <div class="sbp-stage no-anim" id="sbStage">
      @foreach ($nav as $n)
        @continue($n['direct'])

        {{-- Section view --}}
        <div class="sbp-view {{ $activeView === $n['key'] ? 'is-active' : '' }}" data-view="{{ $n['key'] }}" data-title="{{ $n['title'] }}">
          <ul class="sbp-list">
            @foreach ($n['rows'] as $r)
              <li>
                @if ($r['type'] === 'link')
                  <a href="{{ $r['href'] }}" class="sbp-row sbp-link {{ $r['here'] ? 'is-current' : '' }}" data-crumb="{{ $r['crumb'] }}"
                     @if ($r['here']) aria-current="page" @endif
                     @if (!empty($r['target'])) target="_blank" rel="noopener" @endif>
                    <i class="{{ $r['icon'] }}" aria-hidden="true"></i>
                    <span class="sbp-text"><span class="sbp-name">{{ $r['label'] }}</span></span>
                    @if ($r['badge'])<span class="badge rounded-pill bg-{{ $r['badge'][0] }} text-uppercase">{{ $r['badge'][1] }}</span>@endif
                  </a>
                @else
                  <button type="button" class="sbp-row sbp-open {{ $r['here'] ? 'is-here' : '' }}" data-open="{{ $r['key'] }}" aria-controls="sbStage">
                    <i class="{{ $r['icon'] }}" aria-hidden="true"></i>
                    <span class="sbp-text">
                      <span class="sbp-name">{{ $r['label'] }}</span>
                      <span class="sbp-hint">{{ $r['hint'] }}</span>
                    </span>
                    @if ($r['badge'])<span class="badge rounded-pill bg-{{ $r['badge'][0] }} text-uppercase">{{ $r['badge'][1] }}</span>@endif
                    <i class="bx bx-chevron-right sbp-chev" aria-hidden="true"></i>
                  </button>
                @endif
              </li>
            @endforeach
          </ul>
        </div>

        {{-- Group views --}}
        @foreach ($n['rows'] as $r)
          @continue($r['type'] !== 'group')
          <div class="sbp-view {{ $activeView === $r['key'] ? 'is-active' : '' }}" data-view="{{ $r['key'] }}" data-parent="{{ $n['key'] }}" data-title="{{ $n['title'] }}">
            <button type="button" class="sbp-back" data-back="{{ $n['key'] }}">
              <i class="bx bx-chevron-left" aria-hidden="true"></i><span>{{ $n['title'] }}</span>
            </button>
            <div class="sbp-sub-head">
              <i class="{{ $r['icon'] }}" aria-hidden="true"></i>
              <div>
                <b>{{ $r['label'] }}</b>
                <small>{{ trans_choice('{1} :count page|[2,*] :count pages', count($r['links']), ['count' => count($r['links'])]) }}</small>
              </div>
            </div>
            <ul class="sbp-list sbp-tree">
              @foreach ($r['links'] as $l)
                <li>
                  <a href="{{ $l['href'] }}" class="sbp-row sbp-link {{ $l['here'] ? 'is-current' : '' }}" data-crumb="{{ $r['crumb'] }}"
                     @if ($l['here']) aria-current="page" @endif
                     @if (!empty($l['target'])) target="_blank" rel="noopener" @endif>
                    <span class="sbp-text"><span class="sbp-name">{{ $l['label'] }}</span></span>
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        @endforeach
      @endforeach

      {{-- Direct links (Dashboard) are searchable too --}}
      <div hidden>
        @foreach ($nav as $n)
          @if ($n['direct'])
            <a href="{{ $n['rows'][0]['href'] }}" class="sbp-link" data-crumb="" data-icon="{{ $n['icon'] }}"><span class="sbp-name">{{ $n['title'] }}</span></a>
          @endif
        @endforeach
      </div>

      {{-- Search results --}}
      <div class="sbp-view" data-view="results" id="sbResults" aria-live="polite">
        <div class="sbp-res-head" id="sbResHead"></div>
        <ul class="sbp-list" id="sbResList"></ul>
        <div class="sb-empty" id="sbEmpty" hidden>
          <i class="bx bx-ghost" aria-hidden="true"></i>
          <span>No page matches “<b id="sbEmptyQ"></b>”</span>
        </div>
      </div>
    </div>

    <div class="sb-school" title="{{ $userSchool }}">
      @if ($authUser?->school?->logo)
        <span class="sb-school-mark sb-school-mark--logo" aria-hidden="true">@include('_partials.school-logo', ['school' => $authUser->school, 'size' => 26, 'class' => ''])</span>
      @else
        <span class="sb-school-mark" aria-hidden="true">{{ $schoolInitials ?: 'SP' }}</span>
      @endif
      <div style="min-width:0">
        <div class="sb-school-name">{{ Str::lower($userSchool) }}</div>
        @if ($schoolBadge)
          <div class="sb-school-badge"><span class="sb-live" aria-hidden="true"></span>{{ $schoolBadge }}</div>
        @endif
      </div>
    </div>
  </div>

  {{-- Sneat's Menu.js expects a .menu-inner to attach its scrollbar to --}}
  <ul class="menu-inner" aria-hidden="true"></ul>

  <script>
    (function () {
      var root = document.documentElement;
      var aside = document.getElementById('layout-menu');
      var stage = document.getElementById('sbStage');
      var title = document.getElementById('sbpTitle');
      var input = document.getElementById('sbFilter');
      if (!aside || !stage || !input) return;

      var views = {};
      stage.querySelectorAll('.sbp-view').forEach(function (v) { views[v.getAttribute('data-view')] = v; });
      var railBtns = Array.prototype.slice.call(aside.querySelectorAll('.sbr-btn[data-sec]'));
      var current = stage.querySelector('.sbp-view.is-active');
      var beforeSearch = null;

      function isDesktop() { return window.innerWidth >= 1200; }
      function isCollapsed() { return isDesktop() && root.classList.contains('sb-collapsed'); }
      function sectionOf(view) { return view ? (view.getAttribute('data-parent') || view.getAttribute('data-view')) : null; }

      function instant(fn) {
        stage.classList.add('no-anim');
        fn();
        void stage.offsetWidth;
        stage.classList.remove('no-anim');
      }

      function markRail(secKey) {
        railBtns.forEach(function (b) {
          var on = b.getAttribute('data-sec') === secKey;
          b.classList.toggle('is-shown', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
      }

      // Show a view. dir: 'in' (drill), 'out' (back), or null (no slide)
      function show(key, dir) {
        var next = views[key];
        if (!next || next === current) return;
        var prev = current;
        var run = function () {
          stage.querySelectorAll('.sbp-view').forEach(function (v) {
            if (v !== next && v !== prev) v.classList.remove('is-active', 'is-behind');
          });
          if (dir === 'out') {
            next.classList.add('is-behind');
            void next.offsetWidth;
            next.classList.remove('is-behind');
          } else if (dir === 'in') {
            next.classList.remove('is-behind');
          }
          next.classList.add('is-active');
          if (prev) {
            prev.classList.remove('is-active');
            prev.classList.toggle('is-behind', dir === 'in');
          }
        };
        if (dir) {
          // Park the incoming view on its starting side without animating
          stage.classList.add('no-anim');
          next.classList.toggle('is-behind', dir === 'out');
          void stage.offsetWidth;
          stage.classList.remove('no-anim');
          run();
        } else {
          instant(run);
        }
        current = next;
        next.scrollTop = 0;
        if (key !== 'results') {
          var t = next.getAttribute('data-title');
          if (t) title.textContent = t;
          markRail(sectionOf(next));
        }
      }

      function focusFirst(view) {
        var el = view && view.querySelector('.sbp-back, .sbp-row');
        if (el) el.focus({ preventScroll: true });
      }

      // ── Collapsed rail: flyout ──
      // A click pins the flyout open; a hover opens it loosely, closing when the pointer leaves
      var flyByHover = false, hoverTimer = null, leaveTimer = null;
      function openFly() { flyByHover = false; root.classList.add('sb-flyout'); }
      function closeFly() {
        clearTimeout(hoverTimer); clearTimeout(leaveTimer);
        flyByHover = false;
        root.classList.remove('sb-flyout');
      }

      var collapseBtn = document.getElementById('sbCollapse');
      function syncCollapseBtn() {
        var c = root.classList.contains('sb-collapsed');
        collapseBtn.setAttribute('aria-pressed', c ? 'true' : 'false');
        collapseBtn.title = c ? 'Pin the menu open' : 'Collapse the menu';
        collapseBtn.querySelector('.visually-hidden').textContent = collapseBtn.title;
      }
      if (collapseBtn) {
        syncCollapseBtn();
        collapseBtn.addEventListener('click', function () {
          aside.classList.add('sb-instant');
          var c = !root.classList.contains('sb-collapsed');
          root.classList.toggle('sb-collapsed', c);
          closeFly();
          try { localStorage.setItem('sbCollapsed', c ? '1' : '0'); } catch (e) {}
          syncCollapseBtn();
          void aside.offsetWidth;
          aside.classList.remove('sb-instant');
          window.dispatchEvent(new Event('resize'));
        });
      }

      document.addEventListener('pointerdown', function (e) {
        if (root.classList.contains('sb-flyout') && !aside.contains(e.target)) closeFly();
      });

      // ── Rail clicks: switch section (never animated) ──
      railBtns.forEach(function (b) {
        b.addEventListener('click', function () {
          var key = b.getAttribute('data-sec');
          var same = sectionOf(current) === key && current !== views.results;
          clearTimeout(hoverTimer);
          if (isCollapsed()) {
            if (root.classList.contains('sb-flyout') && same) {
              // Clicking the icon that hover already opened pins it rather than closing it
              if (flyByHover) { flyByHover = false; clearTimeout(leaveTimer); return; }
              closeFly(); return;
            }
            openFly();
            // Re-opening the same section keeps the view the visitor left it on
            if (same) { if (b.matches(':focus-visible')) focusFirst(current); return; }
          }
          if (input.value) { input.value = ''; search(); }
          if (!same) show(key, null);
          else if (current.getAttribute('data-parent')) show(key, b.matches(':focus-visible') ? null : 'out');
          if (b.matches(':focus-visible')) focusFirst(current);
        });
      });

      // ── Collapsed rail: hover intent (mouse only) ──
      // A short wait before opening so a pass across the rail does nothing;
      // once open, moving between icons switches faster. Leaving closes after a grace period.
      railBtns.forEach(function (b) {
        b.addEventListener('pointerenter', function (e) {
          if (e.pointerType !== 'mouse' || !isCollapsed()) return;
          var open = root.classList.contains('sb-flyout');
          if (open && !flyByHover) return; // pinned by a click: hover leaves it alone
          clearTimeout(leaveTimer); clearTimeout(hoverTimer);
          hoverTimer = setTimeout(function () {
            if (!isCollapsed() || input.value) return;
            if (!root.classList.contains('sb-flyout')) { root.classList.add('sb-flyout'); flyByHover = true; }
            var key = b.getAttribute('data-sec');
            if (sectionOf(current) !== key || current === views.results) show(key, null);
          }, open ? 90 : 160);
        });
        b.addEventListener('pointerleave', function () { clearTimeout(hoverTimer); });
      });
      aside.addEventListener('pointerenter', function () { clearTimeout(leaveTimer); });
      aside.addEventListener('pointerleave', function (e) {
        if (e.pointerType !== 'mouse') return;
        clearTimeout(hoverTimer);
        if (!flyByHover || !root.classList.contains('sb-flyout')) return;
        leaveTimer = setTimeout(function () {
          if (flyByHover && document.activeElement !== input) closeFly();
        }, 300);
      });

      // ── Drill in and back. Keyboard presses (detail 0) don't slide ──
      stage.addEventListener('click', function (e) {
        var open = e.target.closest('[data-open]');
        var back = e.target.closest('[data-back]');
        if (open) { show(open.getAttribute('data-open'), e.detail === 0 ? null : 'in'); if (e.detail === 0) focusFirst(current); }
        else if (back) {
          var from = current.getAttribute('data-view');
          show(back.getAttribute('data-back'), e.detail === 0 ? null : 'out');
          var opener = current.querySelector('[data-open="' + from + '"]');
          if (e.detail === 0 && opener) opener.focus({ preventScroll: true });
        }
      });

      // ── Arrow keys inside the panel ──
      stage.addEventListener('keydown', function (e) {
        var rows = Array.prototype.slice.call(current.querySelectorAll('.sbp-back, .sbp-row'));
        var i = rows.indexOf(document.activeElement);
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          if (!rows.length) return;
          e.preventDefault();
          var n = e.key === 'ArrowDown' ? Math.min(rows.length - 1, i + 1) : Math.max(0, i - 1);
          if (i === -1) n = 0;
          if (e.key === 'ArrowUp' && i === 0 && current === views.results) { input.focus(); return; }
          rows[n].focus();
        } else if (e.key === 'ArrowRight' && document.activeElement.hasAttribute('data-open')) {
          e.preventDefault();
          show(document.activeElement.getAttribute('data-open'), null);
          focusFirst(current);
        } else if ((e.key === 'ArrowLeft' || e.key === 'Escape') && current.getAttribute('data-parent')) {
          e.preventDefault();
          var from = current.getAttribute('data-view');
          show(current.getAttribute('data-parent'), null);
          var opener = current.querySelector('[data-open="' + from + '"]');
          if (opener) opener.focus();
        } else if (e.key === 'Escape' && isCollapsed()) {
          closeFly();
          var btn = aside.querySelector('.sbr-btn.is-shown');
          if (btn) btn.focus();
        }
      });

      // ── Search across every section ──
      var index = Array.prototype.slice.call(stage.querySelectorAll('a.sbp-link')).map(function (a) {
        var name = a.querySelector('.sbp-name').textContent.trim();
        var crumb = a.getAttribute('data-crumb') || '';
        var icon = a.getAttribute('data-icon') || (a.querySelector('i') ? a.querySelector('i').className : '');
        if (!icon) {
          var group = stage.querySelector('[data-open="' + (a.closest('.sbp-view').getAttribute('data-view')) + '"] > i');
          icon = group ? group.className : 'bx bx-file';
        }
        return { name: name, crumb: crumb, href: a.href, icon: icon, current: a.classList.contains('is-current'), hay: (name + ' ' + crumb).toLowerCase() };
      });

      var resList = document.getElementById('sbResList');
      var resHead = document.getElementById('sbResHead');
      var empty = document.getElementById('sbEmpty');
      var emptyQ = document.getElementById('sbEmptyQ');
      var wrap = input.parentElement;

      function highlight(target, text, q) {
        var at = text.toLowerCase().indexOf(q);
        if (at === -1) { target.textContent = text; return; }
        target.appendChild(document.createTextNode(text.slice(0, at)));
        var m = document.createElement('mark');
        m.textContent = text.slice(at, at + q.length);
        target.appendChild(m);
        target.appendChild(document.createTextNode(text.slice(at + q.length)));
      }

      function search() {
        var raw = input.value.trim();
        var q = raw.toLowerCase();
        wrap.classList.toggle('has-value', input.value !== '');

        if (!q) {
          if (current === views.results && beforeSearch) show(beforeSearch.getAttribute('data-view'), null);
          beforeSearch = null;
          return;
        }
        if (current !== views.results) { beforeSearch = current; show('results', null); }

        var words = q.split(/\s+/);
        var hits = index.filter(function (it) { return words.every(function (w) { return it.hay.indexOf(w) !== -1; }); });
        // Names that start with the query first, then names that contain it
        hits.sort(function (a, b) {
          var as = a.name.toLowerCase().indexOf(q) === 0 ? 0 : (a.name.toLowerCase().indexOf(q) > 0 ? 1 : 2);
          var bs = b.name.toLowerCase().indexOf(q) === 0 ? 0 : (b.name.toLowerCase().indexOf(q) > 0 ? 1 : 2);
          return as - bs;
        });

        resList.textContent = '';
        hits.slice(0, 30).forEach(function (it) {
          var li = document.createElement('li');
          var a = document.createElement('a');
          a.className = 'sbp-row sbp-link' + (it.current ? ' is-current' : '');
          a.href = it.href;
          var i = document.createElement('i');
          i.className = it.icon;
          i.setAttribute('aria-hidden', 'true');
          var txt = document.createElement('span');
          txt.className = 'sbp-text';
          var nm = document.createElement('span');
          nm.className = 'sbp-name';
          highlight(nm, it.name, q);
          txt.appendChild(nm);
          if (it.crumb) {
            var hint = document.createElement('span');
            hint.className = 'sbp-hint';
            hint.textContent = it.crumb;
            txt.appendChild(hint);
          }
          a.appendChild(i);
          a.appendChild(txt);
          li.appendChild(a);
          resList.appendChild(li);
        });

        resHead.textContent = hits.length ? (hits.length === 1 ? '1 page' : hits.length + ' pages') : '';
        emptyQ.textContent = raw;
        empty.hidden = hits.length > 0;
      }

      input.addEventListener('input', search);
      input.addEventListener('keydown', function (e) {
        var first = resList.querySelector('a');
        if (e.key === 'Enter') {
          if (first && input.value.trim()) { e.preventDefault(); window.location.href = first.href; }
        } else if (e.key === 'ArrowDown' && first) {
          e.preventDefault();
          first.focus();
        } else if (e.key === 'Escape') {
          e.preventDefault();
          if (input.value) { input.value = ''; search(); }
          else { input.blur(); if (isCollapsed()) closeFly(); }
        }
      });

      // "/" jumps to search from anywhere that isn't a text field
      document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.metaKey || e.ctrlKey || e.altKey) return;
        var t = e.target;
        var tag = t && t.tagName ? t.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) return;
        if (!isDesktop() && !root.classList.contains('layout-menu-expanded')) return;
        e.preventDefault();
        if (isCollapsed()) openFly();
        input.focus();
      });

      // Esc anywhere closes an open flyout, unless the panel already used it
      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || e.defaultPrevented || !root.classList.contains('sb-flyout')) return;
        var hadFocus = aside.contains(document.activeElement);
        closeFly();
        if (hadFocus) { var btn = aside.querySelector('.sbr-btn.is-shown'); if (btn) btn.focus(); }
      });

      // Leaving desktop width drops the flyout state
      window.addEventListener('resize', function () { if (!isDesktop()) closeFly(); });

      // First paint is placed, not animated
      void stage.offsetWidth;
      stage.classList.remove('no-anim');
    })();
  </script>

</aside>
