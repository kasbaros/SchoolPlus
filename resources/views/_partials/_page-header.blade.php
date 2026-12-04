{{--
  Shared page header, now drawn with the SP kit (x-sp.page-header). Old parameters still work:
  pageTitle, breadcrumbs (the one before the current page becomes the eyebrow),
  headerMessage / subMessage (lede), buttons. iconToDisplay, actionRoute and timestamp are ignored.
--}}
@php
  $crumbs = (isset($breadcrumbs) && is_array($breadcrumbs)) ? array_values($breadcrumbs) : [];
  $eyebrowCrumb = count($crumbs) >= 2 ? $crumbs[count($crumbs) - 2] : null;
  $ledeText = $headerMessage ?? ($subMessage ?? null);
  $spKind = function ($cls) {
      $cls = (string) $cls;
      if (str_contains($cls, 'btn-danger')) return str_contains($cls, 'outline') ? 'sp-danger' : 'sp-danger-solid';
      if (preg_match('/btn-(primary|success)\b/', $cls)) return 'sp-go';
      return 'sp-quiet';
  };
@endphp
<div class="sp-page sp-page-shared-head">
  <header class="sp-head">
    <div>
      @if ($eyebrowCrumb)
        @if (!empty($eyebrowCrumb['url']) && $eyebrowCrumb['url'] !== '#')
          <a class="sp-eyebrow" href="{{ $eyebrowCrumb['url'] }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>{{ $eyebrowCrumb['text'] }}</a>
        @else
          <p class="sp-eyebrow">{{ $eyebrowCrumb['text'] }}</p>
        @endif
      @endif
      <h1 class="sp-title">{{ $pageTitle ?? 'Dashboard' }}</h1>
      @if ($ledeText)<p class="sp-lede">{{ $ledeText }}</p>@endif
    </div>
    @if (isset($buttons) && is_array($buttons) && count($buttons))
      <div class="sp-head-actions">
        @foreach ($buttons as $button)
          @if (($button['type'] ?? null) === 'dropdown')
            @php $ddId = $button['id'] ?? 'spdd' . $loop->index; @endphp
            <div class="dropdown">
              <button class="sp-button {{ $spKind($button['class'] ?? 'btn-primary') }} dropdown-toggle" type="button"
                      id="{{ $ddId }}" data-bs-toggle="dropdown" aria-expanded="false">
                @isset($button['icon'])<i class="{{ $button['icon'] }}" aria-hidden="true"></i>@endisset
                {{ $button['text'] }}
              </button>
              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="{{ $ddId }}">
                @foreach ($button['items'] ?? [] as $item)
                  <li>
                    <a class="dropdown-item" href="{{ $item['url'] ?? '#' }}"
                       @foreach ($item['attributes'] ?? [] as $attr => $value) {{ $attr }}="{{ $value }}" @endforeach>
                      @isset($item['icon'])<i class="{{ $item['icon'] }} me-2" aria-hidden="true"></i>@endisset
                      {{ $item['text'] }}
                    </a>
                  </li>
                @endforeach
              </ul>
            </div>
          @else
            <a href="{{ $button['url'] ?? '#' }}" class="sp-button {{ $spKind($button['class'] ?? 'btn-primary') }}"
               @isset($button['id']) id="{{ $button['id'] }}" @endisset
               @foreach ($button['attributes'] ?? [] as $attr => $value) {{ $attr }}="{{ $value }}" @endforeach>
              @isset($button['icon'])<i class="{{ $button['icon'] }}" aria-hidden="true"></i>@endisset
              {{ $button['text'] }}
            </a>
          @endif
        @endforeach
      </div>
    @endif
  </header>
</div>
