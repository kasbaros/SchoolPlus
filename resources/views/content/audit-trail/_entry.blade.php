{{-- One audit entry, or a batch of entries made by one action. Expects $e from AuditEntryPresenter::present(). --}}
@php
  $kids = $e['children'] ?? null;
  $hasMeta = $e['ip'] || $e['device'];
@endphp
<div class="atr-row">
  <span class="sp-ava" data-tone="{{ $e['tone_ava'] }}" aria-hidden="true">{{ $e['initials'] }}</span>

  <div class="atr-main">
    <p class="atr-line">
      <strong>{{ $e['actor'] }}</strong>
      @if ($kids)
        made {{ count($kids) }} changes at once
      @else
        {{ $e['sentence'] }}
      @endif
    </p>

    <div class="atr-meta">
      <span class="sp-chip"><i class="bx {{ $e['icon'] }}" aria-hidden="true"></i>&nbsp;{{ $e['area'] }}</span>
      @if ($e['imported'])
        <span class="atr-tag" title="Copied in from an older record"><i class="bx bx-archive-in" aria-hidden="true"></i> From older records</span>
      @endif
    </div>

    @if ($kids)
      <details class="atr-more">
        <summary><i class="bx bx-chevron-right" aria-hidden="true"></i> Show the {{ count($kids) }} changes</summary>
        <ul class="atr-kids">
          @foreach ($kids as $k)
            <li>
              <p class="atr-line">{{ \Illuminate\Support\Str::ucfirst($k['sentence']) }}</p>
              @if ($k['changes'])
                @include('content.audit-trail._diff', ['rows' => $k['changes']])
              @endif
            </li>
          @endforeach
        </ul>
      </details>
    @elseif ($e['changes'] || $hasMeta)
      <details class="atr-more">
        <summary><i class="bx bx-chevron-right" aria-hidden="true"></i> Details</summary>
        @if ($e['changes'])
          @include('content.audit-trail._diff', ['rows' => $e['changes']])
        @endif
        @if ($hasMeta)
          <div class="atr-meta">
            @if ($e['ip'])<span><i class="bx bx-globe" aria-hidden="true"></i> {{ $e['ip'] }}</span>@endif
            @if ($e['device'])<span><i class="bx bx-devices" aria-hidden="true"></i> {{ $e['device'] }}</span>@endif
          </div>
        @endif
      </details>
    @endif
  </div>

  <div class="atr-side">
    <time class="atr-time" datetime="{{ $e['at']->toIso8601String() }}" title="{{ $e['at']->format('j M Y, H:i:s') }}">{{ $e['at']->format('H:i') }}</time>
    @if (in_array($e['tone'], ['bad', 'warn'], true))
      <span class="sp-pill {{ $e['tone'] }}">{{ $e['event_label'] }}</span>
    @endif
  </div>
</div>
