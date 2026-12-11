{{--
  Collections by week (App\Services\fees\WeeklyCollections).
  @param array $weekly        forTerm() result
  @param bool  $filtered      whether the page's filters narrow the students
  Bars add up to the Collected figure in the summary above.
--}}
@php
  $wkShort = function (float $v): string {
    $a = abs($v);
    if ($a >= 1e9) return rtrim(rtrim(number_format($v / 1e9, 1), '0'), '.') . 'B';
    if ($a >= 1e6) return rtrim(rtrim(number_format($v / 1e6, 1), '0'), '.') . 'M';
    if ($a >= 1e3) return number_format($v / 1e3, 0) . 'K';
    return number_format($v, 0);
  };
  $wkMax = max(1, $weekly['max']);
  $wkBars = $weekly['bars'];
  $wkMany = count($wkBars) > 16;
  $wkElapsed = collect($wkBars)->filter(fn ($b) => is_numeric($b['key']) && !$b['future'])->count();
@endphp

<section class="fc-card fc-weeks" id="fcWeeks" aria-labelledby="fcWeeksTitle">
  <header class="fc-weeks-head">
    <div>
      <div class="fc-eyebrow" id="fcWeeksTitle">Collections by week</div>
      <p class="fc-weeks-sub">
        @if($weekly['count'] > 0)
          <span class="num">{{ number_format($weekly['count']) }}</span> {{ \Illuminate\Support\Str::plural('payment', $weekly['count']) }}
          over {{ $weekly['weeks'] }} weeks
          @if($filtered)<span class="fc-weeks-filter"><i class="bx bx-filter-alt" aria-hidden="true"></i> filtered</span>@endif
        @else
          No payments recorded for this term yet.
        @endif
      </p>
    </div>
    @if($weekly['count'] > 0)
      <dl class="fc-weeks-stats">
        @if($weekly['thisWeek'])
          <div><dt>This week</dt><dd class="num">{{ $wkShort($weekly['thisWeek']['amount']) }}</dd></div>
        @endif
        @if($weekly['best'])
          <div><dt>Best week</dt><dd class="num">{{ $wkShort($weekly['best']['amount']) }} <small>{{ $weekly['best']['label'] }}</small></dd></div>
        @endif
        @if($wkElapsed > 0)
          <div><dt>Weekly average</dt><dd class="num">{{ $wkShort($weekly['total'] / $wkElapsed) }}</dd></div>
        @endif
      </dl>
    @endif
  </header>

  @if($weekly['count'] > 0)
    <div class="fc-weeks-plot" role="img"
         aria-label="Weekly collections bar chart. Best week {{ $weekly['best']['label'] ?? '' }} with UGX {{ number_format($weekly['best']['amount'] ?? 0) }}. Full figures in the table that follows.">
      <div class="fc-weeks-grid" aria-hidden="true">
        <span><i class="num">{{ $wkShort($wkMax) }}</i></span>
        <span><i class="num">{{ $wkShort($wkMax / 2) }}</i></span>
        <span><i>0</i></span>
      </div>
      <div class="fc-weeks-bars" aria-hidden="true" style="--n: {{ count($wkBars) }}">
        @foreach($wkBars as $i => $b)
          @php $pct = $b['amount'] > 0 ? max(2, round($b['amount'] / $wkMax * 100, 1)) : 0; @endphp
          <div class="fc-wk {{ $b['future'] ? 'is-future' : '' }} {{ $b['now'] ? 'is-now' : '' }} {{ is_numeric($b['key']) ? '' : 'is-edge' }} {{ $i < 3 ? 'tip-left' : ($i >= count($wkBars) - 3 ? 'tip-right' : '') }}">
            <div class="fc-wk-track">
              <span class="fc-wk-bar" style="--h: {{ $pct }}%"></span>
            </div>
            @php $wkShortLabel = $b['now'] ? 'Now' : (is_numeric($b['key']) ? $b['key'] : ($b['key'] === 'before' ? 'Pre' : 'Post')); @endphp
            <span class="fc-wk-label {{ $wkMany && $i % 2 && !$b['now'] ? 'is-quiet' : '' }}"><span class="is-long">{{ $b['now'] ? 'Now' : $b['label'] }}</span><span class="is-short">{{ $wkShortLabel }}</span></span>
            <div class="fc-wk-tip">
              <strong>{{ $b['title'] }}</strong>
              @if($b['future'])
                <span>Not started yet</span>
              @else
                <span class="num">UGX {{ number_format($b['amount']) }}</span>
                <span>{{ number_format($b['count']) }} {{ \Illuminate\Support\Str::plural('payment', $b['count']) }}</span>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <table class="visually-hidden">
      <caption>Money collected each week this term</caption>
      <thead><tr><th scope="col">Week</th><th scope="col">Amount (UGX)</th><th scope="col">Payments</th></tr></thead>
      <tbody>
        @foreach($wkBars as $b)
          <tr><th scope="row">{{ $b['title'] }}</th><td>{{ $b['future'] ? 'Not started' : number_format($b['amount']) }}</td><td>{{ $b['count'] }}</td></tr>
        @endforeach
      </tbody>
    </table>
  @endif
</section>
<script>
  // Fold the chart away; the choice is kept in this browser.
  (function () {
    const box = document.getElementById('fcWeeks');
    const head = box && box.querySelector('.fc-weeks-head');
    if (!head) return;
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'fc-weeks-fold';
    head.append(btn);
    const set = folded => {
      box.classList.toggle('is-folded', folded);
      btn.setAttribute('aria-expanded', folded ? 'false' : 'true');
      btn.innerHTML = folded ? '<i class="bx bx-chevron-down" aria-hidden="true"></i> Show chart' : '<i class="bx bx-chevron-up" aria-hidden="true"></i> Hide chart';
      try { localStorage.setItem('fc.weeks.folded', folded ? '1' : '0'); } catch (e) {}
    };
    let folded = false;
    try { folded = localStorage.getItem('fc.weeks.folded') === '1'; } catch (e) {}
    set(folded);
    btn.addEventListener('click', () => set(!box.classList.contains('is-folded')));
  })();
</script>

@once
  <style>
    .fc-weeks { padding: 16px 18px 12px; margin-bottom: 16px; }
    .fc-weeks.is-folded > :not(.fc-weeks-head) { display: none; }
    .fc-weeks.is-folded .fc-weeks-head { margin-bottom: 0; }
    .fc-weeks.is-folded .fc-weeks-stats { display: none; }
    .fc-weeks-fold { margin-left: auto; align-self: center; display: inline-flex; align-items: center; gap: .25rem; height: 30px; padding: 0 .7rem; border-radius: 8px;
      border: 1px solid var(--fc-border, var(--tk-border)); background: transparent; color: var(--fc-text-2, var(--tk-ink-2)); font-size: .8125rem; font-weight: 600; }
    .fc-weeks-fold:hover { color: var(--fc-text, var(--tk-ink)); border-color: var(--fc-accent, var(--tk-primary)); }
    .fc-weeks-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px 24px; flex-wrap: wrap; margin-bottom: 14px; }
    .fc-weeks-sub { margin: 4px 0 0; font-size: .8125rem; color: var(--fc-text-2); }
    .fc-weeks-filter { display: inline-flex; align-items: center; gap: 3px; margin-left: 6px; padding: 1px 8px; border-radius: 999px; font-size: .6875rem; font-weight: 600; background: var(--fc-accent-soft); color: var(--fc-accent); }
    .fc-weeks-stats { display: flex; gap: 22px; margin: 0; }
    .fc-weeks-stats div { min-width: 0; }
    .fc-weeks-stats dt { font-size: .6875rem; font-weight: 500; color: var(--fc-text-muted); }
    .fc-weeks-stats dd { margin: 1px 0 0; font-size: 1rem; font-weight: 700; color: var(--fc-text); letter-spacing: -.01em; }
    .fc-weeks-stats dd small { font-size: .6875rem; font-weight: 600; color: var(--fc-text-muted); margin-left: 2px; }

    .fc-weeks-plot { position: relative; padding-left: 40px; }
    .fc-weeks-grid { position: absolute; inset: 0 0 22px 0; display: flex; flex-direction: column; justify-content: space-between; pointer-events: none; }
    .fc-weeks-grid span { position: relative; border-top: 1px dashed var(--fc-border); height: 0; }
    .fc-weeks-grid span:last-child { border-top-style: solid; border-color: var(--fc-border-strong); }
    .fc-weeks-grid i { position: absolute; left: 0; top: -7px; font-style: normal; font-size: .625rem; line-height: 1; color: var(--fc-text-muted); }

    .fc-weeks-bars { position: relative; display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); gap: clamp(3px, .8vw, 8px); }
    .fc-wk { position: relative; display: flex; flex-direction: column; align-items: stretch; min-width: 0; }
    .fc-wk-track { height: 132px; display: flex; align-items: flex-end; border-radius: 5px 5px 0 0; transition: background-color .15s var(--fc-ease); }
    .fc-wk-bar { display: block; width: 100%; height: var(--h); min-height: 0; border-radius: 4px 4px 1px 1px; background: color-mix(in srgb, var(--fc-accent) 55%, transparent); transform-origin: bottom; animation: fc-wk-grow .6s var(--fc-ease) both; transition: background-color .15s var(--fc-ease); }
    .fc-wk.is-edge .fc-wk-bar { background: repeating-linear-gradient(135deg, color-mix(in srgb, var(--fc-text-muted) 45%, transparent) 0 4px, color-mix(in srgb, var(--fc-text-muted) 25%, transparent) 4px 8px); }
    .fc-wk.is-now .fc-wk-bar { background: var(--fc-accent); }
    .fc-wk.is-future .fc-wk-track { background: linear-gradient(to top, var(--fc-surface-3) 0 3px, transparent 3px); }
    .fc-wk:hover .fc-wk-track { background-color: var(--fc-surface-2); }
    .fc-wk:hover .fc-wk-bar { background: var(--fc-accent); }
    .fc-wk-label { margin-top: 6px; height: 16px; font-size: .625rem; font-weight: 600; text-align: center; color: var(--fc-text-muted); white-space: nowrap; overflow: hidden; text-overflow: clip; }
    .fc-wk-label.is-quiet { visibility: hidden; }
    .fc-wk.is-now .fc-wk-label { color: var(--fc-accent); }
    .fc-wk-label .is-short { display: none; }

    .fc-wk-tip { position: absolute; bottom: calc(100% - 4px); left: 50%; z-index: 5; display: grid; gap: 1px; width: max-content; max-width: 220px; padding: 7px 10px; border-radius: 8px; background: var(--fc-text); color: var(--fc-surface); font-size: .6875rem; line-height: 1.35; box-shadow: 0 8px 20px -8px rgba(16, 24, 40, .45); opacity: 0; transform: translate(-50%, 4px); pointer-events: none; transition: opacity .12s ease, transform .12s var(--fc-ease); }
    .fc-wk-tip strong { font-weight: 600; }
    .fc-wk-tip span { opacity: .8; }
    .fc-wk-tip .num { opacity: 1; font-weight: 600; font-size: .75rem; }
    .fc-wk.tip-left .fc-wk-tip { left: 0; transform: translate(0, 4px); }
    .fc-wk.tip-right .fc-wk-tip { left: auto; right: 0; transform: translate(0, 4px); }
    .fc-wk:hover .fc-wk-tip { opacity: 1; transform: translate(-50%, 0); }
    .fc-wk.tip-left:hover .fc-wk-tip, .fc-wk.tip-right:hover .fc-wk-tip { transform: none; }

    @keyframes fc-wk-grow { from { transform: scaleY(0); } to { transform: none; } }
    @media (prefers-reduced-motion: reduce) { .fc-wk-bar { animation: none; } }
    @media (max-width: 575.98px) {
      .fc-weeks { padding: 14px 12px 10px; }
      .fc-weeks-stats { gap: 16px; }
      .fc-weeks-plot { padding-left: 32px; }
      .fc-wk-track { height: 104px; }
      .fc-wk-label { font-size: .5625rem; }
      .fc-wk-label .is-long { display: none; }
      .fc-wk-label .is-short { display: inline; }
    }
  </style>
@endonce
