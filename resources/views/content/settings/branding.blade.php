@extends('layouts/contentNavbarLayout')

@section('title', 'School colour - Settings')

@php
  $vars = \App\Support\BrandPalette::vars($current);
  $styleOf = fn (array $v) => collect($v)->map(fn ($val, $k) => "{$k}: {$val}")->implode('; ');
  $presetName = array_search($current, $presets, true);
  $logoUrl = $school->logo_url;
  $wm = $school->logo_watermark ?? 'faint';
  $initials = collect(preg_split('/\s+/', trim($school->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

@section('page-style')
<style>
  .br-grid { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 1.25rem; align-items: start; }
  @media (max-width: 991.98px) { .br-grid { grid-template-columns: 1fr; } }

  /* Picker */
  .br-pick { display: flex; gap: 1rem; align-items: center; }
  .br-well { position: relative; width: 4.5rem; height: 4.5rem; border-radius: 1rem; flex: none; background: var(--br-pick, {{ $current }});
    box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .12), 0 6px 18px -8px var(--br-pick, {{ $current }}); cursor: pointer; transition: transform 160ms ease-out; }
  .br-well:active { transform: scale(.97); }
  .br-well input { position: absolute; inset: 0; opacity: 0; width: 100%; height: 100%; cursor: pointer; border: 0; padding: 0; }
  .br-well:focus-within { outline: 2px solid var(--tk-text, #0F172A); outline-offset: 3px; }
  .br-hex label { display: block; font-size: .75rem; font-weight: 600; color: var(--tk-muted, #64748B); margin-bottom: .25rem; }
  .br-hex input { width: 8.5rem; font: 600 1rem/1.2 ui-monospace, SFMono-Regular, Menlo, monospace; text-transform: uppercase; letter-spacing: .02em; }
  .br-hex small { display: block; margin-top: .3rem; color: var(--tk-muted, #64748B); font-size: .75rem; }

  .br-sub { font-size: .75rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--tk-muted, #64748B); margin: 1.25rem 0 .55rem; }
  .br-presets { display: grid; grid-template-columns: repeat(auto-fill, minmax(5.5rem, 1fr)); gap: .5rem; }
  .br-preset { display: flex; align-items: center; gap: .45rem; padding: .4rem .5rem; border-radius: .6rem; border: 1px solid var(--tk-border, rgba(15,23,42,.1));
    background: transparent; color: inherit; font-size: .78rem; text-align: left; cursor: pointer; transition: border-color 150ms ease, background-color 150ms ease, transform 160ms ease-out; }
  .br-preset:hover { background: rgba(15, 23, 42, .04); }
  .br-preset:active { transform: scale(.97); }
  .br-preset[aria-pressed="true"] { border-color: currentColor; font-weight: 600; }
  .br-preset i { width: 1rem; height: 1rem; border-radius: 50%; flex: none; box-shadow: inset 0 0 0 1px rgba(0,0,0,.12); }

  .br-strip { display: grid; grid-template-columns: repeat(10, 1fr); border-radius: .6rem; overflow: hidden; box-shadow: inset 0 0 0 1px rgba(15,23,42,.08); }
  .br-strip span { height: 2.4rem; position: relative; }
  .br-strip span.is-anchor::after { content: ''; position: absolute; left: 50%; bottom: .35rem; width: .4rem; height: .4rem; margin-left: -.2rem; border-radius: 50%; background: currentColor; }
  .br-strip-labels { display: grid; grid-template-columns: repeat(10, 1fr); font-size: .65rem; color: var(--tk-muted, #64748B); text-align: center; margin-top: .25rem; font-variant-numeric: tabular-nums; }

  .br-checks { list-style: none; margin: 0; padding: 0; display: grid; gap: .45rem; font-size: .85rem; }
  .br-checks li { display: flex; gap: .5rem; align-items: flex-start; }
  .br-checks i { font-size: 1.05rem; line-height: 1.2; }
  .br-checks .ok i { color: #15803D; }
  .br-checks .warn i { color: #B45309; }
  body[data-theme="dark"] .br-checks .ok i { color: #4ADE80; }
  body[data-theme="dark"] .br-checks .warn i { color: #FBBF24; }

  .br-actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--tk-border, rgba(15,23,42,.08)); }
  .br-meta { font-size: .78rem; color: var(--tk-muted, #64748B); margin-top: .75rem; }

  /* Preview: two mini screens, each scoped to its own --brand-* values */
  .br-previews { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
  @media (max-width: 575.98px) { .br-previews { grid-template-columns: 1fr; } }
  .bp { --bp-bg: #F4F6FB; --bp-card: #FFFFFF; --bp-text: #0F172A; --bp-muted: #64748B; --bp-line: rgba(15,23,42,.09);
    border-radius: .9rem; overflow: hidden; background: var(--bp-bg); color: var(--bp-text); box-shadow: inset 0 0 0 1px var(--bp-line); font-size: .78rem; }
  .bp.is-dark { --bp-bg: #0B1120; --bp-card: #131B2E; --bp-text: #E2E8F0; --bp-muted: #94A3B8; --bp-line: rgba(226,232,240,.1); }
  .bp-cap { display: flex; justify-content: space-between; padding: .45rem .7rem; font-size: .68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bp-muted); }
  .bp-bar { height: 4px; background: var(--brand-grad); }
  .bp-nav { display: flex; align-items: center; gap: .5rem; padding: .55rem .7rem; background: var(--bp-card); border-bottom: 1px solid var(--bp-line); }
  .bp-search { flex: 1; height: 1.6rem; border-radius: .5rem; background: var(--bp-bg); box-shadow: inset 0 0 0 1px var(--bp-line); }
  .bp-chip { padding: .2rem .55rem; border-radius: 999px; font-weight: 600; font-size: .7rem; white-space: nowrap;
    background: rgba(var(--brand-rgb), .12); color: var(--brand-text); box-shadow: inset 0 0 0 1px rgba(var(--brand-rgb), .3); }
  .bp-body { display: grid; grid-template-columns: 5.6rem 1fr; min-height: 13rem; }
  .bp-side { padding: .6rem .45rem; display: grid; align-content: start; gap: .25rem; border-right: 1px solid var(--bp-line); background: var(--bp-card); }
  .bp-side span { display: flex; align-items: center; gap: .35rem; padding: .3rem .4rem; border-radius: .45rem; color: var(--bp-muted); }
  .bp-side span.on { background: rgba(var(--brand-rgb), .12); color: var(--brand-text); font-weight: 600; }
  .bp-main { padding: .7rem; display: grid; gap: .6rem; align-content: start; }
  .bp-card { background: var(--bp-card); border-radius: .6rem; padding: .6rem; box-shadow: inset 0 0 0 1px var(--bp-line); display: grid; gap: .5rem; }
  .bp-tabs { display: flex; gap: .8rem; border-bottom: 1px solid var(--bp-line); }
  .bp-tabs span { padding-bottom: .3rem; color: var(--bp-muted); }
  .bp-tabs span.on { color: var(--brand-text); box-shadow: inset 0 -2px 0 var(--brand); font-weight: 600; }
  .bp-row { display: flex; flex-wrap: wrap; gap: .4rem; align-items: center; }
  .bp-btn { padding: .3rem .65rem; border-radius: .45rem; font-weight: 600; background: var(--brand); color: var(--brand-ink); }
  .bp-btn.outline { background: transparent; color: var(--brand-text); box-shadow: inset 0 0 0 1px rgba(var(--brand-rgb), .55); }
  .bp-badge { padding: .1rem .45rem; border-radius: 999px; font-size: .68rem; font-weight: 600; background: rgba(var(--brand-rgb), .14); color: var(--brand-text); }
  .bp-link { color: var(--brand-text); text-decoration: underline; text-underline-offset: 2px; }
  .bp-progress { height: .4rem; border-radius: 999px; background: var(--bp-line); overflow: hidden; }
  .bp-progress span { display: block; height: 100%; width: 62%; background: var(--brand); border-radius: inherit; }
  .bp-muted { color: var(--bp-muted); }
  .br-preview-note { font-size: .78rem; color: var(--tk-muted, #64748B); margin: .75rem 0 0; }
  .br-col { display: grid; gap: 1.25rem; min-width: 0; }
  .br-logo { display: flex; gap: 1rem; align-items: center; }
  .br-logo-tile { width: 6.5rem; height: 6.5rem; flex: none; border-radius: 1rem; display: grid; place-items: center; overflow: hidden;
    background-color: #fff; background-image: linear-gradient(45deg, rgba(15,23,42,.05) 25%, transparent 25%, transparent 75%, rgba(15,23,42,.05) 75%), linear-gradient(45deg, rgba(15,23,42,.05) 25%, transparent 25%, transparent 75%, rgba(15,23,42,.05) 75%);
    background-size: 14px 14px; background-position: 0 0, 7px 7px; box-shadow: inset 0 0 0 1px rgba(15,23,42,.1); }
  .br-logo-tile img { max-width: 86%; max-height: 86%; object-fit: contain; }
  .br-logo-empty { font-weight: 700; font-size: 1.6rem; letter-spacing: .02em; color: #94A3B8; }
  .br-logo-tile.is-empty { background: rgba(15,23,42,.03); border: 1.5px dashed rgba(15,23,42,.18); box-shadow: none; }
  body[data-theme="dark"] .br-logo-tile.is-empty { background: rgba(226,232,240,.04); border-color: rgba(226,232,240,.2); }
  .br-logo-side { display: grid; gap: .5rem; min-width: 0; }
  .br-logo-side .br-row { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
  .br-logo-side small { color: var(--tk-muted, #64748B); font-size: .75rem; line-height: 1.4; }
  .br-file-name { font-size: .78rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 14rem; }
  .br-seg { display: inline-flex; padding: .2rem; border-radius: .7rem; background: rgba(15,23,42,.05); box-shadow: inset 0 0 0 1px rgba(15,23,42,.08); }
  body[data-theme="dark"] .br-seg { background: rgba(226,232,240,.05); box-shadow: inset 0 0 0 1px rgba(226,232,240,.1); }
  .br-seg input { position: absolute; opacity: 0; pointer-events: none; }
  .br-seg label { padding: .35rem .9rem; border-radius: .5rem; font-size: .8rem; font-weight: 600; cursor: pointer; color: var(--tk-muted, #64748B); transition: background-color 150ms ease, color 150ms ease; }
  .br-seg input:checked + label { background: var(--bp-card, #fff); color: var(--brand-text); box-shadow: 0 1px 2px rgba(15,23,42,.12), 0 0 0 1px rgba(15,23,42,.06); }
  body[data-theme="dark"] .br-seg input:checked + label { background: rgba(226,232,240,.12); }
  .br-seg input:focus-visible + label { outline: 2px solid var(--brand-text); outline-offset: 1px; }
  .br-seg input:disabled + label { cursor: not-allowed; opacity: .5; }
  .bp-main { position: relative; }
  .bp-wm { position: absolute; inset: 0; z-index: 2; pointer-events: none; background: var(--bp-wm-img) center / 62% no-repeat; mix-blend-mode: multiply; opacity: var(--bp-wm-o, 0); }
  .bp.is-dark .bp-wm { filter: grayscale(1) invert(1); mix-blend-mode: screen; }
  .bp-main > .bp-card { position: relative; }
  .br-dirty { display: none; font-size: .78rem; font-weight: 600; color: #B45309; }
  .br-dirty.show { display: inline; }
  body[data-theme="dark"] .br-dirty { color: #FBBF24; }
</style>
@endsection

@section('content')
<x-sp.page-header eyebrow="Settings" title="School colour"
  lede="Pick one colour and SchoolPlus builds every shade from it. Everyone at {{ $school->name }} sees it, in light and dark mode." />

<div class="br-grid">
 <div class="br-col">
  <x-sp.box title="School badge" id="brLogoH">
    <div class="br-logo">
      <div class="br-logo-tile {{ $logoUrl ? '' : 'is-empty' }}" id="brLogoTile">
        @if ($logoUrl)
          <img src="{{ $logoUrl }}" alt="{{ $school->name }} badge">
        @else
          <span class="br-logo-empty" aria-hidden="true">{{ $initials }}</span>
        @endif
      </div>
      <div class="br-logo-side">
        <form method="POST" action="{{ route('settings.branding.logo') }}" enctype="multipart/form-data" id="brLogoForm" class="br-row">
          @csrf
          <input type="file" name="logo" id="brLogoFile" class="d-none" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
          <label for="brLogoFile" class="btn btn-sm btn-outline-primary mb-0"><i class="bx bx-upload me-1"></i>{{ $logoUrl ? 'Replace' : 'Upload badge' }}</label>
          <button type="submit" class="btn btn-sm btn-primary d-none" id="brLogoSave"><i class="bx bx-check me-1"></i>Save badge</button>
          @if ($logoUrl)
            <button type="button" class="btn btn-sm btn-outline-secondary" id="brLogoRemove"><i class="bx bx-trash me-1"></i>Remove</button>
          @endif
        </form>
        <span class="br-file-name d-none" id="brLogoName"></span>
        @error('logo')<div class="text-danger small" role="alert">{{ $message }}</div>@enderror
        <div class="text-danger small d-none" id="brLogoErr" role="alert"></div>
        <small>A PNG with a clear background looks best. JPG and WebP work too, up to 2 MB. Report cards use it as well.</small>
      </div>
    </div>
    @if ($logoUrl)
      <form method="POST" action="{{ route('settings.branding.logo.remove') }}" id="brLogoRemoveForm" class="d-none">@csrf @method('DELETE')</form>
    @endif

    <p class="br-sub">Faded behind every page</p>
    <form method="POST" action="{{ route('settings.branding.watermark') }}" id="brWmForm">
      @csrf
      @method('PUT')
      <div class="br-seg" role="radiogroup" aria-label="Show the badge behind pages">
        @foreach ($watermarks as $key => $label)
          <input type="radio" name="logo_watermark" id="brWm-{{ $key }}" value="{{ $key }}" @checked($wm === $key) @disabled(!$logoUrl)>
          <label for="brWm-{{ $key }}">{{ $label }}</label>
        @endforeach
      </div>
      <small class="d-block mt-2 text-muted">{{ $logoUrl ? 'Everyone at the school sees it, in light and dark mode. It sits faintly over the page, never covers menus or buttons, and never prints.' : 'Upload a badge first.' }}</small>
    </form>
  </x-sp.box>

  <x-sp.box title="Pick a colour" id="brPickH">
    <form method="POST" action="{{ route('settings.branding.update') }}" id="brForm">
      @csrf
      @method('PUT')

      <div class="br-pick">
        <label class="br-well" title="Open the colour picker">
          <span class="visually-hidden">Colour picker</span>
          <input type="color" id="brColor" value="{{ $current }}">
        </label>
        <div class="br-hex">
          <label for="brHex">Hex code</label>
          <input type="text" class="form-control @error('brand_color') is-invalid @enderror" id="brHex" name="brand_color"
            value="{{ old('brand_color', $current) }}" maxlength="7" spellcheck="false" autocomplete="off" aria-describedby="brHexHelp">
          @error('brand_color')<div class="invalid-feedback">{{ $message }}</div>@enderror
          <small id="brHexHelp">From your badge or letterhead, e.g. #9F1239</small>
        </div>
      </div>

      <p class="br-sub">Common school colours</p>
      <div class="br-presets" role="group" aria-label="Common school colours">
        @foreach ($presets as $name => $hex)
          <button type="button" class="br-preset" data-hex="{{ $hex }}" aria-pressed="{{ $hex === $current ? 'true' : 'false' }}">
            <i style="background: {{ $hex }}"></i>{{ $name }}
          </button>
        @endforeach
      </div>

      <p class="br-sub">Shades SchoolPlus will use</p>
      <div class="br-strip" id="brStrip" aria-hidden="true">
        @foreach ($palette['steps'] as $step => $hex)
          <span style="background: {{ $hex }}; color: {{ $step >= 500 ? '#fff' : '#0F172A' }}" class="{{ (string) $step === (string) $palette['anchor'] ? 'is-anchor' : '' }}" title="{{ $step }} · {{ $hex }}"></span>
        @endforeach
      </div>
      <div class="br-strip-labels" aria-hidden="true">
        @foreach (array_keys($palette['steps']) as $step)<span>{{ $step }}</span>@endforeach
      </div>

      <p class="br-sub">Readability</p>
      <ul class="br-checks" id="brChecks" aria-live="polite">
        <li class="ok"><i class="bx bx-check-circle"></i><span>Button text contrast {{ number_format($palette['contrast'], 1) }}:1 — easy to read.</span></li>
        @foreach ($palette['warnings'] as $w)
          <li class="warn"><i class="bx bx-info-circle"></i><span>{{ $w }}</span></li>
        @endforeach
      </ul>

      <div class="br-actions">
        <button type="submit" class="btn btn-primary" id="brSave"><i class="bx bx-check me-1"></i>Save colour</button>
        <span class="br-dirty" id="brDirty">Not saved yet</span>
        @unless ($isDefault)
          <button type="button" class="btn btn-outline-secondary ms-auto" id="brReset"><i class="bx bx-reset me-1"></i>Use SchoolPlus colours</button>
        @endunless
      </div>
    </form>

    @unless ($isDefault)
      <form method="POST" action="{{ route('settings.branding.reset') }}" id="brResetForm" class="d-none">@csrf @method('DELETE')</form>
    @endunless

    <p class="br-meta">
      @if ($isDefault)
        Using the SchoolPlus colours.
      @else
        Your colour{{ $presetName ? ' (' . $presetName . ')' : '' }}{{ $school->brand_updated_at ? ', set ' . $school->brand_updated_at->format('j M Y') : '' }}{{ $updatedBy ? ' by ' . $updatedBy : '' }}.
      @endif
    </p>
  </x-sp.box>
 </div>

  <x-sp.box title="Preview" id="brPrevH">
    <div class="br-previews">
      @foreach (['light' => 'Light mode', 'dark' => 'Dark mode'] as $mode => $label)
        <div class="bp {{ $mode === 'dark' ? 'is-dark' : '' }}" data-mode="{{ $mode }}"
          style="{{ $styleOf($mode === 'dark' ? array_merge($vars['light'], $vars['dark']) : $vars['light']) }}">
          <div class="bp-cap"><span>{{ $label }}</span></div>
          <div class="bp-bar"></div>
          <div class="bp-nav">
            <div class="bp-search"></div>
            <span class="bp-chip">Term 1 · 2027</span>
          </div>
          <div class="bp-body">
            <div class="bp-side">
              <span><i class="bx bx-home-alt"></i>Home</span>
              <span class="on"><i class="bx bx-user"></i>Students</span>
              <span><i class="bx bx-wallet"></i>Fees</span>
              <span><i class="bx bx-book"></i>Classes</span>
            </div>
            <div class="bp-main">
              <div class="bp-wm" aria-hidden="true"></div>
              <div class="bp-card">
                <div class="bp-tabs"><span class="on">Statement</span><span>Payments</span><span>Profile</span></div>
                <div class="bp-row"><strong>Nakato Sarah</strong><span class="bp-badge">P5 Blue</span></div>
                <div class="bp-muted">Paid 620,000 of 1,000,000 · <span class="bp-link">View receipts</span></div>
                <div class="bp-progress"><span></span></div>
                <div class="bp-row"><span class="bp-btn">Record payment</span><span class="bp-btn outline">Print</span></div>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
    <p class="br-preview-note">The preview changes as you pick. Nothing changes for anyone else until you save.</p>
  </x-sp.box>
</div>
@endsection

@section('page-script')
<script>
(function () {
  var color = document.getElementById('brColor');
  var hex = document.getElementById('brHex');
  var well = color.closest('.br-well');
  var strip = document.getElementById('brStrip');
  var checks = document.getElementById('brChecks');
  var dirty = document.getElementById('brDirty');
  var presets = document.querySelectorAll('.br-preset');
  var previews = document.querySelectorAll('.bp');
  var saved = @json($current);
  var url = @json(route('settings.branding.preview'));
  var timer = null, seq = 0;

  function norm(v) {
    v = (v || '').trim().replace(/^#?/, '#').toUpperCase();
    if (/^#[0-9A-F]{3}$/.test(v)) v = '#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3];
    return /^#[0-9A-F]{6}$/.test(v) ? v : null;
  }
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  function apply(data, value) {
    previews.forEach(function (el) {
      var set = Object.assign({}, data.vars.light, el.dataset.mode === 'dark' ? data.vars.dark : {});
      Object.keys(set).forEach(function (k) { el.style.setProperty(k, set[k]); });
    });
    var spans = strip.querySelectorAll('span');
    Object.keys(data.steps).forEach(function (step, i) {
      if (!spans[i]) return;
      spans[i].style.background = data.steps[step];
      spans[i].title = step + ' · ' + data.steps[step];
      spans[i].classList.toggle('is-anchor', data.steps[step] === data.button || data.steps[step] === value);
    });
    var html = '<li class="ok"><i class="bx bx-check-circle"></i><span>Button text contrast ' + Number(data.contrast).toFixed(1) + ':1 — easy to read.</span></li>';
    (data.warnings || []).forEach(function (w) { html += '<li class="warn"><i class="bx bx-info-circle"></i><span>' + esc(w) + '</span></li>'; });
    checks.innerHTML = html;
  }

  function choose(value, from) {
    var v = norm(value);
    hex.classList.toggle('is-invalid', !v && hex.value.trim().length >= 4);
    if (!v) return;
    if (from !== 'picker') color.value = v.toLowerCase();
    if (from !== 'hex') hex.value = v;
    well.style.setProperty('--br-pick', v);
    presets.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.hex === v ? 'true' : 'false'); });
    dirty.classList.toggle('show', v !== saved);
    clearTimeout(timer);
    timer = setTimeout(function () {
      var mine = ++seq;
      fetch(url + '?color=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) { if (data && mine === seq) apply(data, v); })
        .catch(function () {});
    }, 120);
  }

  color.addEventListener('input', function () { choose(color.value, 'picker'); });
  hex.addEventListener('input', function () { choose(hex.value, 'hex'); });
  hex.addEventListener('blur', function () { var v = norm(hex.value); if (v) hex.value = v; });
  presets.forEach(function (b) { b.addEventListener('click', function () { choose(b.dataset.hex, 'preset'); }); });

  // ---- Badge ----
  var wmOpacity = { off: 0, faint: .05, soft: .085 };
  var wmMain = document.querySelectorAll('.bp-wm');
  var logoUrl = @json($logoUrl);
  function paintWm() {
    var picked = document.querySelector('input[name="logo_watermark"]:checked');
    var level = picked ? picked.value : 'faint';
    wmMain.forEach(function (el) {
      el.style.setProperty('--bp-wm-img', logoUrl ? 'url("' + logoUrl + '")' : 'none');
      el.style.setProperty('--bp-wm-o', logoUrl ? wmOpacity[level] : 0);
    });
  }
  paintWm();

  var file = document.getElementById('brLogoFile');
  var tile = document.getElementById('brLogoTile');
  var logoSave = document.getElementById('brLogoSave');
  var logoName = document.getElementById('brLogoName');
  var logoErr = document.getElementById('brLogoErr');
  file.addEventListener('change', function () {
    var f = file.files[0];
    logoErr.classList.add('d-none');
    if (!f) return;
    var bad = !/^image\/(png|jpeg|webp)$/.test(f.type) ? 'Use a PNG, JPG or WebP image.' : (f.size > 2 * 1024 * 1024 ? 'That image is over 2 MB. Try a smaller copy.' : '');
    if (bad) { logoErr.textContent = bad; logoErr.classList.remove('d-none'); file.value = ''; logoSave.classList.add('d-none'); return; }
    logoUrl = URL.createObjectURL(f);
    tile.classList.remove('is-empty');
    tile.innerHTML = '';
    var img = new Image(); img.src = logoUrl; img.alt = 'New badge'; tile.appendChild(img);
    logoName.textContent = f.name; logoName.classList.remove('d-none');
    logoSave.classList.remove('d-none');
    paintWm();
  });

  document.querySelectorAll('input[name="logo_watermark"]').forEach(function (r) {
    r.addEventListener('change', function () { paintWm(); document.getElementById('brWmForm').submit(); });
  });

  var logoRemove = document.getElementById('brLogoRemove');
  if (logoRemove) {
    logoRemove.addEventListener('click', function () {
      var go = function () { document.getElementById('brLogoRemoveForm').submit(); };
      if (window.spConfirm) {
        window.spConfirm({ title: 'Remove the school badge?', message: 'It will disappear from the page backgrounds and report cards. You can upload it again any time.', confirmText: 'Remove badge', level: 'danger' })
          .then(function (ok) { if (ok) go(); });
      } else if (confirm('Remove the school badge?')) { go(); }
    });
  }

  var reset = document.getElementById('brReset');
  if (reset) {
    reset.addEventListener('click', function () {
      var go = function () { document.getElementById('brResetForm').submit(); };
      if (window.spConfirm) {
        window.spConfirm({ title: 'Go back to the SchoolPlus colours?', message: 'Everyone at your school will see the standard colours again. You can pick your colour again any time.', confirmText: 'Use SchoolPlus colours' })
          .then(function (ok) { if (ok) go(); });
      } else if (confirm('Go back to the SchoolPlus colours?')) { go(); }
    });
  }
})();
</script>
@endsection
