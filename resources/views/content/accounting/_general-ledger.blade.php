{{--
  General ledger: one folding row per account, grouped by type. Opening an account loads
  its lines in place, a page at a time, with the running balance carried across pages.
  In the print-everything view ($full) every account arrives open with all its lines.
  Needs $gl, $full, $from, $to, $term, $fmt, $bal, $accounts.
--}}
@php
  $tot = $gl['totals'];
  $eq = $tot['equation'];
  $eqGap = round($eq['assets'] - ($eq['liabilities'] + $eq['equity'] + $eq['surplus']), 2);
  $periodLabel = $term
    ? \App\Services\accounting\JournalService::termLabel($term)
    : ($from ? \Carbon\Carbon::parse($from)->format('d M Y').' to ' : 'Up to ').\Carbon\Carbon::parse($to)->format('d M Y');
  $periodQuery = array_filter(['term' => $term?->id, 'from' => $term ? null : $from, 'to' => $term ? null : $to]);
  $acctUrl = fn($a) => route('accounting.ledger', ['account' => $a->id] + $periodQuery);
  $toDate = \Carbon\Carbon::parse($to)->format('d M Y');

  // A balance trail as an SVG polyline: x across the period, y from low to high.
  $trail = function (array $pts, float $w = 88, float $h = 22): array {
    $n = count($pts);
    if ($n < 2) $pts = [$pts[0] ?? 0, $pts[0] ?? 0];
    $n = count($pts);
    $lo = min($pts); $hi = max($pts); $span = $hi - $lo ?: 1;
    $xy = [];
    foreach ($pts as $i => $v) {
      $x = round(1 + ($w - 2) * $i / ($n - 1), 1);
      $y = round($hi === $lo ? $h / 2 : 2 + ($h - 4) * (1 - ($v - $lo) / $span), 1);
      $xy[] = [$x, $y];
    }
    return ['line' => implode(' ', array_map(fn($p) => $p[0].','.$p[1], $xy)), 'end' => end($xy), 'zero' => ($lo < 0 && $hi > 0) ? round(2 + ($h - 4) * (1 - (0 - $lo) / $span), 1) : null];
  };
@endphp

<style>
  .gl { --gl-cols: 2.1rem 4.2rem minmax(10rem, 1fr) 6.5rem 8.25rem 8.25rem 8.25rem 8.75rem; --gl-ease: cubic-bezier(.23, 1, .32, 1); }

  /* The accounting equation */
  .gl-eq { display: grid; grid-template-columns: 1fr auto 1fr auto 1fr auto 1fr auto; align-items: stretch; gap: 0; padding: 0; overflow: hidden; margin-bottom: 1rem; }
  .gl-eq-term { padding: 1rem 1.15rem; min-width: 0; display: flex; flex-direction: column; gap: .15rem; }
  .gl-eq-term span { font-size: .74rem; font-weight: 600; color: var(--jnl-text-3); }
  .gl-eq-term strong { font-size: 1.2rem; font-weight: 700; letter-spacing: -.02em; color: var(--jnl-text); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
  .gl-eq-term small { font-size: .74rem; color: var(--jnl-text-3); }
  .gl-eq-op { display: flex; align-items: center; justify-content: center; padding: 0 .35rem; font-size: 1.25rem; font-weight: 300; color: var(--jnl-text-3); }
  .gl-eq-verdict { display: flex; flex-direction: column; justify-content: center; gap: .2rem; padding: 1rem 1.15rem; border-left: 1px solid var(--jnl-border); background: var(--jnl-success-soft); color: var(--jnl-success); min-width: 11rem; }
  .gl-eq-verdict.is-bad { background: var(--jnl-danger-soft); color: var(--jnl-danger); }
  .gl-eq-verdict b { display: flex; align-items: center; gap: .35rem; font-size: .9rem; }
  .gl-eq-verdict small { font-size: .74rem; color: var(--jnl-text-2); }

  /* Toolbar */
  .gl-bar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-bottom: .75rem; }
  .gl-find { position: relative; flex: 1 1 16rem; max-width: 24rem; }
  .gl-find i { position: absolute; left: .7rem; top: 50%; transform: translateY(-50%); color: var(--jnl-text-3); pointer-events: none; }
  .gl-find input.jnl-input { padding-left: 2.2rem !important; }
  .gl-find i { z-index: 1; }
  .gl-bar-meta { margin-left: auto; font-size: .8rem; color: var(--jnl-text-3); }
  .gl-bar .sp-button { white-space: nowrap; }

  /* Account list */
  .gl-book { padding: 0; overflow: clip; }
  .gl-head, .gl-row, .gl-foot { display: grid; grid-template-columns: var(--gl-cols); align-items: center; column-gap: .75rem; padding: 0 1rem; }
  .gl-head { position: sticky; top: var(--gl-stick, 5.25rem); z-index: 2; background: var(--jnl-surface-2); border-bottom: 1px solid var(--jnl-border); min-height: 2.6rem; font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); }
  .gl-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .gl-c-trail { justify-self: center; }

  .gl-type { border-bottom: 1px solid var(--jnl-border); }
  .gl-type-btn { all: unset; box-sizing: border-box; width: 100%; display: grid; grid-template-columns: var(--gl-cols); column-gap: .75rem; align-items: center; padding: .7rem 1rem; cursor: pointer; background: var(--jnl-surface-2); box-shadow: inset 3px 0 0 var(--jnl-primary); font-size: .76rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: var(--jnl-primary); }
  .gl-type-btn:hover { background: var(--jnl-hover); }
  .gl-type-btn .gl-chev { color: var(--jnl-primary); }
  .gl-type-btn:focus-visible, .gl-row:focus-visible { outline: 2px solid var(--jnl-primary); outline-offset: -2px; }
  .gl-type-btn .gl-label { grid-column: 2 / 4; display: flex; gap: .5rem; align-items: baseline; }
  .gl-type-btn .gl-label small { font-weight: 600; text-transform: none; letter-spacing: 0; color: var(--jnl-text-3); }
  .gl-type-btn .gl-num { grid-column: 8; color: var(--jnl-primary); text-transform: none; letter-spacing: 0; font-size: .86rem; font-weight: 800; }
  .gl-type.is-shut .gl-type-body { display: none; }

  .gl-chev { width: 1.6rem; height: 1.6rem; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; color: var(--jnl-text-3); transition: transform 200ms var(--gl-ease), background-color 120ms ease, color 120ms ease; }
  .gl-chev i { font-size: 1.15rem; }
  .gl-type:not(.is-shut) > .gl-type-btn .gl-chev, .gl-acc.is-open > .gl-row .gl-chev, .gl-family:not(.is-shut) > .gl-parent-row .gl-chev { transform: rotate(90deg); }

  /* Three levels: the type band (brand colour), a parent account that adds up the
     accounts under it (bold, bright), and the accounts themselves (indented, softer). */
  .gl-family { border-top: 1px solid var(--jnl-border); }
  .gl-family[hidden] { display: none; }
  .gl-family.is-shut > .gl-family-kids { display: none; }
  .gl-parent-row .gl-name b { font-size: .92rem; font-weight: 700; color: var(--jnl-text); }
  .gl-parent-row .jnl-code { font-weight: 800; color: var(--jnl-text); }
  .gl-parent-row .gl-num { font-weight: 700; }
  .gl-parent-row .gl-closing { font-weight: 800; }
  .gl-acc.is-child .gl-name { position: relative; padding-left: 1.15rem; align-self: stretch; justify-content: center; }
  .gl-acc.is-child .gl-name::before { content: ""; position: absolute; left: .15rem; top: calc(-.45rem - 1px); height: calc(50% + .45rem + 1px); width: .65rem; border-left: 1.5px solid var(--jnl-border-strong); border-bottom: 1.5px solid var(--jnl-border-strong); border-bottom-left-radius: 5px; }
  .gl-acc.is-child:not(:last-child) .gl-name::after { content: ""; position: absolute; left: .15rem; top: 50%; bottom: -.45rem; border-left: 1.5px solid var(--jnl-border-strong); }
  .gl-acc.is-child.is-open .gl-name::after { display: none; }
  .gl-acc.is-child .gl-name b { font-weight: 500; color: var(--jnl-text-2); }
  .gl-acc.is-child .jnl-code { font-weight: 500; color: var(--jnl-text-3); }
  .gl-acc.is-child .gl-closing { font-weight: 600; color: var(--jnl-text-2); }
  .gl-acc.is-child .gl-closing.is-neg { color: var(--jnl-danger); }
  .gl-acc.is-child.is-open .gl-name b { color: var(--jnl-text); }

  .gl-acc { border-top: 1px solid var(--jnl-border); }
  .gl-acc[hidden] { display: none; }
  .gl-row { min-height: 3.4rem; padding-top: .45rem; padding-bottom: .45rem; cursor: pointer; transition: background-color 120ms ease; font-size: .875rem; color: var(--jnl-text-2); }
  .gl-row:hover { background: var(--jnl-hover); }
  .gl-row:hover .gl-chev { color: var(--jnl-primary); }
  .gl-acc.is-open > .gl-row { background: var(--jnl-primary-soft); }
  .gl-name { min-width: 0; display: flex; flex-direction: column; }
  .gl-name b { font-weight: 600; color: var(--jnl-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .gl-name small { font-size: .74rem; color: var(--jnl-text-3); }
  .gl-name .ldg-pill { align-self: flex-start; margin-top: .15rem; }
  .gl-closing { font-weight: 700; color: var(--jnl-text); }
  .gl-bz { display: block; font-size: .68rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; }
  .gl-num.is-dr { color: var(--jnl-debit); }
  .gl-num.is-cr { color: var(--jnl-credit); }
  .gl-num.is-neg, .gl-closing.is-neg { color: var(--jnl-danger); }
  .gl-num.is-zero { color: var(--jnl-text-3); }

  .gl-spark { display: block; overflow: visible; color: var(--jnl-primary); }
  .gl-spark.is-neg { color: var(--jnl-danger); }
  .gl-spark polyline { fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linejoin: round; stroke-linecap: round; }
  .gl-spark circle { fill: currentColor; stroke: var(--jnl-surface-solid, #fff); stroke-width: 1.5; }
  .gl-spark line { stroke: var(--jnl-border-strong); stroke-width: 1; stroke-dasharray: 2 2; }

  /* Opening an account: the panel grows from nothing to its height. */
  .gl-panel { display: grid; grid-template-rows: 0fr; transition: grid-template-rows 220ms var(--gl-ease); }
  .gl-acc.is-open > .gl-panel { grid-template-rows: 1fr; }
  .gl-panel-in { overflow: hidden; min-height: 0; }
  .gl-panel-body { border-top: 1px solid var(--jnl-border); background: var(--jnl-surface-2); }

  /* Entry lines sit on the account grid, so every amount lands under its heading. */
  .gll { display: grid; grid-template-columns: var(--gl-cols); column-gap: .75rem; align-items: start; padding: .55rem 1rem; font-size: .84rem; color: var(--jnl-text-2); border-bottom: 1px solid var(--jnl-border); }
  .gll[hidden] { display: none; }
  .gll-thread { grid-row: 1 / span 2; align-self: stretch; justify-self: center; width: 2px; margin: -.55rem 0; background: var(--jnl-primary); opacity: .35; }
  .gll-date { display: flex; flex-direction: column; line-height: 1.25; white-space: nowrap; }
  .gll-date b { font-weight: 600; color: var(--jnl-text); }
  .gll-date small { font-size: .72rem; color: var(--jnl-text-3); }
  /* The description also takes the trail and opening columns, which lines leave empty. */
  .gll > .gl-c-trail, .gll > .gl-c-open { display: none; }
  .gll-desc { min-width: 0; grid-column: 3 / 6; }
  .gll-memo { display: block; color: var(--jnl-text); font-weight: 500; }
  .gll-meta { display: flex; flex-wrap: wrap; gap: .2rem .6rem; margin-top: .2rem; font-size: .74rem; color: var(--jnl-text-3); align-items: center; }
  .gll-meta .jnl-entry-no { font-size: .74rem; }
  .gll .gl-num { padding-top: .05rem; }
  .gll-amt { display: none; }
  .gll[data-href] { cursor: pointer; transition: background-color 120ms ease; }
  .gll[data-href]:hover { background: var(--jnl-hover); }
  .gll-head { padding-top: .5rem; padding-bottom: .5rem; font-size: .68rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); }
  .gll-head .gll-date, .gll-head .gll-desc { display: block; }
  .gll-bf { color: var(--jnl-text-2); }
  .gll-bf .gll-memo { font-weight: 600; color: var(--jnl-text-2); }
  .gll-close { font-weight: 700; color: var(--jnl-text); border-top: 1px solid var(--jnl-text-3); }
  .gll-skel span { display: block; height: .7rem; margin: .3rem 0; border-radius: 4px; background: linear-gradient(90deg, var(--jnl-surface-2), var(--jnl-hover), var(--jnl-surface-2)); background-size: 200% 100%; animation: glShimmer 1.1s linear infinite; }
  .gll-skel .gll-thread { height: auto; margin: -.55rem 0; }
  @keyframes glShimmer { to { background-position: -200% 0; } }

  .gl-panel-foot { display: grid; grid-template-columns: var(--gl-cols); column-gap: .75rem; padding: .55rem 1rem .7rem; font-size: .8rem; color: var(--jnl-text-3); }
  .gl-panel-foot-in { grid-column: 3 / -1; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; }
  .gl-panel-foot .gl-more { margin-left: auto; }
  .gl-panel-foot a, .gl-check-line a, .gl-eq-verdict a { color: var(--jnl-primary); font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: .25rem; }
  .gl-panel-foot a:hover, .gl-check-line a:hover, .gl-eq-verdict a:hover { text-decoration: underline; }
  .gl-panel-foot .gl-error { color: var(--jnl-danger); }

  .gl-foot { min-height: 3.2rem; padding-top: .6rem; padding-bottom: .6rem; background: var(--jnl-surface-2); border-top: 2px solid var(--jnl-text-3); font-weight: 700; color: var(--jnl-text); font-size: .875rem; }
  .gl-foot .gl-foot-label { grid-column: 2 / 5; }
  .gl-side { display: block; }
  .gl-check-line { display: flex; flex-wrap: wrap; gap: .35rem .75rem; align-items: center; padding: .75rem 1rem; border-top: 1px solid var(--jnl-border); font-size: .8rem; color: var(--jnl-text-3); }
  .gl-check { display: inline-flex; align-items: center; gap: .35rem; font-weight: 600; }
  .gl-check.is-ok { color: var(--jnl-success); }
  .gl-check.is-bad { color: var(--jnl-danger); }
  .gl-none { padding: 2rem 1rem; text-align: center; color: var(--jnl-text-3); font-size: .875rem; }

  @media (prefers-reduced-motion: reduce) {
    .gl-panel, .gl-chev { transition: none; }
    .gll-skel span { animation: none; }
  }

  /* Narrower screens drop the opening column first, then the trail and movements. */
  @media (max-width: 1199.98px) {
    .gl { --gl-cols: 2.1rem 4rem minmax(9rem, 1fr) 6rem 7.5rem 7.5rem 8.25rem; }
    .gl .gl-c-open { display: none; }
    .gll-desc { grid-column: 3 / 5; }
    .gl-type-btn .gl-num { grid-column: 7; }
    .gl-foot .gl-foot-label { grid-column: 2 / 4; }
    .gl-eq { grid-template-columns: 1fr auto 1fr auto 1fr auto 1fr; }
    .gl-eq-verdict { grid-column: 1 / -1; flex-direction: row; align-items: center; justify-content: space-between; border-left: 0; border-top: 1px solid var(--jnl-border); padding: .6rem 1.15rem; }
  }
  @media (max-width: 991.98px) {
    .gl { --gl-cols: 2.1rem 3.8rem minmax(8rem, 1fr) 8.25rem; }
    .gl .gl-c-trail, .gl .gl-c-dr, .gl .gl-c-cr { display: none; }
    .gl-type-btn .gl-num { grid-column: 4; }
    .gl-foot .gl-foot-label { grid-column: 2 / 4; }
    /* Lines keep date, entry, one amount and the balance; the balance stays under Closing. */
    .gll { grid-template-columns: 2.1rem 3.8rem minmax(0, 1fr) auto 8.25rem; }
    .gll .gl-c-dr, .gll .gl-c-cr { display: none; }
    .gll-desc { grid-column: 3; }
    .gll-amt { display: block; }
    /* The boxes wrap two by two, so each one carries its own sign. */
    .gl-eq { grid-template-columns: 1fr 1fr; row-gap: 0; }
    .gl-eq-op { display: none; }
    .gl-eq-term { padding: .75rem 1rem; }
    .gl-eq-term span[data-op]::before { content: attr(data-op) " "; color: var(--jnl-text-3); font-weight: 700; }
  }
  @media (max-width: 575.98px) {
    .gl { --gl-cols: 1.8rem minmax(0, 1fr) auto; }
    .gl .gl-c-code { display: none; }
    .gl-name b { white-space: normal; }
    .gl-type-btn .gl-label { grid-column: 2; }
    .gl-type-btn .gl-num { grid-column: 3; }
    .gl-foot .gl-foot-label { grid-column: 1 / 3; }
    .gl-eq { grid-template-columns: 1fr; }
    .gll { grid-template-columns: 1.8rem 2.9rem minmax(0, 1fr) auto; }
    .gll-date, .gll-desc { grid-row: 1 / span 2; }
    .gll-bal { grid-column: 4; grid-row: 1; }
    .gll-amt { grid-column: 4; grid-row: 2; font-size: .74rem; }
    .gll-head .gll-amt, .gll-close .gll-amt, .gll-bf .gll-amt { display: none; }
    .gl-panel-foot-in { grid-column: 2 / -1; }
    .gl-bar-meta { width: 100%; margin-left: 0; }
  }

  @media print {
    .gl-bar, .gl-chev, .gl-panel-foot .gl-more, .gl-panel-foot a { display: none !important; }
    .gl-head { position: static; }
    .gl-acc:not(.is-open) .gl-panel { display: none; }
    .gl-panel { transition: none; }
    .gl-acc { break-inside: auto; }
    .gll { break-inside: avoid; }
    .gl-row { break-after: avoid; }
  }
</style>

<div class="gl" id="gl" data-lines-url="{{ route('accounting.ledger.lines', $periodQuery) }}" data-full="{{ $full ? 1 : 0 }}">

  @if ($gl['accounts'] === 0)
    <div class="jnl-card jnl-empty">
      @if ($accounts->isEmpty())
        <div class="jnl-empty-icon"><i class="bx bx-sitemap"></i></div>
        <h3>No accounts yet</h3>
        <p>The general ledger is built from the chart of accounts. Set it up first.</p>
        <a href="{{ route('accounting.chart-of-accounts') }}" class="sp-button sp-go"><i class="bx bx-sitemap"></i> Open chart of accounts</a>
      @else
        <div class="jnl-empty-icon"><i class="bx bx-calendar-x"></i></div>
        <h3>Nothing posted yet</h3>
        <p>No account had a balance or any posted entries in {{ $periodLabel }}. Try a wider date range.</p>
        <a href="{{ route('accounting.ledger', ['account' => 'all']) }}" class="sp-button sp-quiet"><i class="bx bx-calendar"></i> All dates up to today</a>
      @endif
    </div>
  @else

  {{-- What the school holds equals what it owes plus what it is worth. --}}
  <section class="jnl-card gl-eq" aria-label="The accounting equation at {{ $toDate }}">
    <div class="gl-eq-term"><span>Assets</span><strong>{{ $bal($eq['assets']) }}</strong><small>What the school holds</small></div>
    <div class="gl-eq-op" aria-hidden="true">=</div>
    <div class="gl-eq-term"><span data-op="=">Liabilities</span><strong>{{ $bal($eq['liabilities']) }}</strong><small>What it owes</small></div>
    <div class="gl-eq-op is-plus2" aria-hidden="true">+</div>
    <div class="gl-eq-term"><span data-op="+">Equity</span><strong>{{ $bal($eq['equity']) }}</strong><small>Funds and opening balances</small></div>
    <div class="gl-eq-op is-plus3" aria-hidden="true">+</div>
    <div class="gl-eq-term"><span data-op="+">Surplus so far</span><strong>{{ $bal($eq['surplus']) }}</strong><small>Income less expenses</small></div>
    <div class="gl-eq-verdict {{ abs($eqGap) < 0.005 ? '' : 'is-bad' }}">
      @if (abs($eqGap) < 0.005)
        <b><i class="bx bx-check-circle" aria-hidden="true"></i> The books balance</b>
        <small>At {{ $toDate }}, UGX</small>
      @else
        <b><i class="bx bx-error-circle" aria-hidden="true"></i> Off by {{ $fmt(abs($eqGap)) }}</b>
        <small><a href="{{ route('accounting.trial-balance', ['as_of' => $to]) }}">Check the trial balance</a></small>
      @endif
    </div>
  </section>

  <div class="gl-bar">
    <label class="gl-find">
      <span class="visually-hidden">Find an account</span>
      <i class="bx bx-search" aria-hidden="true"></i>
      <input type="search" class="jnl-input" id="glFind" placeholder="Find an account by name or code" autocomplete="off">
    </label>
    <button type="button" class="sp-button sp-quiet" id="glOpenAll"><i class="bx bx-expand-vertical" aria-hidden="true"></i> Open all</button>
    <button type="button" class="sp-button sp-quiet" id="glCloseAll"><i class="bx bx-collapse-vertical" aria-hidden="true"></i> Close all</button>
    <span class="gl-bar-meta" id="glCount">{{ number_format($gl['accounts']) }} {{ Str::plural('account', $gl['accounts']) }} · {{ number_format($tot['lines']) }} {{ Str::plural('line', $tot['lines']) }} · {{ $periodLabel }}</span>
  </div>

  <div class="jnl-card gl-book">
    <div class="gl-head" aria-hidden="true">
      <span></span>
      <span class="gl-c-code">Code</span>
      <span>Account</span>
      <span class="gl-c-trail" style="text-align:center">Balance trail</span>
      <span class="gl-num gl-c-open">Opening</span>
      <span class="gl-num gl-c-dr">Debits</span>
      <span class="gl-num gl-c-cr">Credits</span>
      <span class="gl-num">Closing</span>
    </div>

    @foreach ($gl['groups'] as $type => $g)
      <section class="gl-type" data-type="{{ $type }}">
        <button type="button" class="gl-type-btn" aria-expanded="true" aria-controls="gl-type-{{ $type }}">
          <span class="gl-chev"><i class="bx bx-chevron-right" aria-hidden="true"></i></span>
          @php $leaves = collect($g['rows'])->where('kind', 'account')->count(); @endphp
          <span class="gl-label">{{ $g['label'] }} <small>{{ $leaves }} {{ Str::plural('account', $leaves) }}</small></span>
          <span class="gl-num {{ $g['closing'] < 0 ? 'is-neg' : '' }}">{{ $bal($g['closing']) }}</span>
        </button>
        <div class="gl-type-body" id="gl-type-{{ $type }}">
          @php $inFamily = false; @endphp
          @foreach ($g['rows'] as $r)
            @php
              $a = $r['account'];
              $t = $trail($r['trail']);
              $panelId = 'gl-acc-'.$a->id;
              $rise = $r['closing'] - $r['opening'];
              $spark = '<svg class="gl-spark '.($r['closing'] < 0 ? 'is-neg' : '').'" width="88" height="22" viewBox="0 0 88 22" role="img" aria-label="Balance went from '.e($bal($r['opening'])).' to '.e($bal($r['closing'])).'"><title>'.e($bal($r['opening'])).' → '.e($bal($r['closing'])).' ('.($rise >= 0 ? '+' : '−').e($fmt(abs($rise))).')</title>'
                .($t['zero'] !== null ? '<line x1="0" x2="88" y1="'.$t['zero'].'" y2="'.$t['zero'].'"></line>' : '')
                .'<polyline points="'.$t['line'].'"></polyline><circle cx="'.$t['end'][0].'" cy="'.$t['end'][1].'" r="2.6"></circle></svg>';
            @endphp
            @if ($inFamily && $r['depth'] === 0)
              </div></div>
              @php $inFamily = false; @endphp
            @endif
            @if ($r['kind'] === 'parent')
              {{-- A parent account: adds up the accounts under it and folds them away. --}}
              <div class="gl-family" data-id="{{ $a->id }}" data-find="{{ Str::lower($a->code.' '.$a->name) }}">
                <div class="gl-row gl-parent-row" role="button" tabindex="0" aria-expanded="true" aria-controls="gl-fam-{{ $a->id }}">
                  <span class="gl-chev"><i class="bx bx-chevron-right" aria-hidden="true"></i></span>
                  <span class="gl-c-code jnl-code">{{ $a->code }}</span>
                  <span class="gl-name">
                    <b>{{ $a->name }}</b>
                    <small>{{ $r['children'] }} {{ Str::plural('account', $r['children']) }} · {{ number_format($r['lines']) }} {{ Str::plural('line', $r['lines']) }}</small>
                  </span>
                  <span class="gl-c-trail">{!! $spark !!}</span>
                  <span class="gl-num gl-c-open {{ $r['opening'] < 0 ? 'is-neg' : '' }} {{ abs($r['opening']) < 0.005 ? 'is-zero' : '' }}">{{ abs($r['opening']) < 0.005 ? '—' : $bal($r['opening']) }}</span>
                  <span class="gl-num gl-c-dr {{ $r['debits'] > 0 ? 'is-dr' : 'is-zero' }}">{{ $r['debits'] > 0 ? $fmt($r['debits']) : '—' }}</span>
                  <span class="gl-num gl-c-cr {{ $r['credits'] > 0 ? 'is-cr' : 'is-zero' }}">{{ $r['credits'] > 0 ? $fmt($r['credits']) : '—' }}</span>
                  <span class="gl-num gl-closing {{ $r['closing'] < 0 ? 'is-neg' : '' }}" @if ($r['closing'] < 0) title="{{ implode(': ', \App\Models\Account::belowZero($a)) }}" @endif>{{ $bal($r['closing']) }}@if ($r['closing'] < 0)<small class="gl-bz">{{ \App\Models\Account::belowZero($a)[0] }}</small>@endif</span>
                </div>
                <div class="gl-family-kids" id="gl-fam-{{ $a->id }}">
              @php $inFamily = true; @endphp
              @continue
            @endif
            <div class="gl-acc {{ $r['depth'] ? 'is-child' : '' }} {{ $full ? 'is-open' : '' }}" data-id="{{ $a->id }}" data-find="{{ Str::lower($a->code.' '.$a->name) }}" data-lines="{{ $r['lines'] }}" @if ($full) data-loaded="1" @endif>
              <div class="gl-row" role="button" tabindex="0" aria-expanded="{{ $full ? 'true' : 'false' }}" aria-controls="{{ $panelId }}">
                <span class="gl-chev"><i class="bx bx-chevron-right" aria-hidden="true"></i></span>
                <span class="gl-c-code jnl-code">{{ $a->code }}</span>
                <span class="gl-name">
                  <b>{{ $a->name }}</b>
                  <small>{{ $r['lines'] ? number_format($r['lines']).' '.Str::plural('line', $r['lines']) : 'No entries in the period' }}</small>
                  @if ($a->deleted_at)<span class="ldg-pill is-warn">Deleted</span>@elseif (!$a->is_active)<span class="ldg-pill is-warn">Inactive</span>@endif
                </span>
                <span class="gl-c-trail">{!! $spark !!}</span>
                <span class="gl-num gl-c-open {{ $r['opening'] < 0 ? 'is-neg' : '' }} {{ abs($r['opening']) < 0.005 ? 'is-zero' : '' }}">{{ abs($r['opening']) < 0.005 ? '—' : $bal($r['opening']) }}</span>
                <span class="gl-num gl-c-dr {{ $r['debits'] > 0 ? 'is-dr' : 'is-zero' }}">{{ $r['debits'] > 0 ? $fmt($r['debits']) : '—' }}</span>
                <span class="gl-num gl-c-cr {{ $r['credits'] > 0 ? 'is-cr' : 'is-zero' }}">{{ $r['credits'] > 0 ? $fmt($r['credits']) : '—' }}</span>
                <span class="gl-num gl-closing {{ $r['closing'] < 0 ? 'is-neg' : '' }}" @if ($r['closing'] < 0) title="{{ implode(': ', \App\Models\Account::belowZero($a)) }}" @endif>{{ $bal($r['closing']) }}@if ($r['closing'] < 0)<small class="gl-bz">{{ \App\Models\Account::belowZero($a)[0] }}</small>@endif</span>
              </div>
              <div class="gl-panel" id="{{ $panelId }}" role="region" aria-label="Entries in {{ $a->code }} {{ $a->name }}">
                <div class="gl-panel-in">
                  <div class="gl-panel-body">
                    <div class="gll gll-head" aria-hidden="true">
                      <span class="gll-thread"></span>
                      <span class="gll-date">Date</span>
                      <span class="gll-desc">Entry</span>
                      <span class="gl-c-trail"></span>
                      <span class="gl-c-open"></span>
                      <span class="gl-num gl-c-dr">Debit</span>
                      <span class="gl-num gl-c-cr">Credit</span>
                      <span class="gl-num gll-amt">Amount</span>
                      <span class="gl-num gll-bal">Balance</span>
                    </div>
                    <div class="gll-body">
                      @if ($full)
                        @include('content.accounting._gl-lines', ['rows' => $r['items'], 'first' => true, 'carry' => $r['opening']])
                      @endif
                    </div>
                    <div class="gll gll-close" @unless ($full) hidden @endunless>
                      <span class="gll-thread"></span>
                      <span class="gll-date"></span>
                      <span class="gll-desc">Closing balance</span>
                      <span class="gl-c-trail"></span>
                      <span class="gl-c-open"></span>
                      <span class="gl-num gl-c-dr">{{ $fmt($r['debits']) }}</span>
                      <span class="gl-num gl-c-cr">{{ $fmt($r['credits']) }}</span>
                      <span class="gl-num gll-amt"></span>
                      <span class="gl-num gll-bal {{ $r['closing'] < 0 ? 'is-neg' : '' }}">{{ $bal($r['closing']) }}</span>
                    </div>
                    <div class="gl-panel-foot"><div class="gl-panel-foot-in">
                      <span class="gl-shown">@if ($full){{ number_format($r['lines']) }} {{ Str::plural('line', $r['lines']) }}@endif</span>
                      <a href="{{ $acctUrl($a) }}"><i class="bx bx-link-external" aria-hidden="true"></i> Open on its own page</a>
                      <button type="button" class="sp-button sp-quiet gl-more" hidden><i class="bx bx-chevron-down" aria-hidden="true"></i> <span>Show more</span></button>
                    </div></div>
                  </div>
                </div>
              </div>
            </div>
          @endforeach
          @if ($inFamily)
            </div></div>
          @endif
        </div>
      </section>
    @endforeach
    <div class="gl-none" id="glNone" hidden>No account matches that search.</div>

    <div class="gl-foot">
      <span></span>
      <span class="gl-foot-label">Totals</span>
      <span class="gl-c-trail"></span>
      <span class="gl-num gl-c-open"><span class="gl-side">Dr {{ $fmt($tot['open_dr']) }}</span><span class="gl-side">Cr {{ $fmt($tot['open_cr']) }}</span></span>
      <span class="gl-num gl-c-dr">{{ $fmt($tot['debits']) }}</span>
      <span class="gl-num gl-c-cr">{{ $fmt($tot['credits']) }}</span>
      <span class="gl-num"><span class="gl-side">Dr {{ $fmt($tot['close_dr']) }}</span><span class="gl-side">Cr {{ $fmt($tot['close_cr']) }}</span></span>
    </div>
    <div class="gl-check-line">
      <span class="gl-check {{ $tot['balanced'] ? 'is-ok' : 'is-bad' }}"><i class="bx {{ $tot['balanced'] ? 'bx-check-circle' : 'bx-error-circle' }}" aria-hidden="true"></i> {{ $tot['balanced'] ? 'Debits equal credits, and the closing columns match the trial balance.' : 'Debits and credits do not agree.' }}</span>
      <a href="{{ route('accounting.trial-balance', ['as_of' => $to]) }}">Trial balance at {{ $toDate }}</a>
      <span>Balances run the way each account normally does; a minus sign means the account has gone below zero (hover it to see why that matters).</span>
    </div>
  </div>
  @endif
</div>
