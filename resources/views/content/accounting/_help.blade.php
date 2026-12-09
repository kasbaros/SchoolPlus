{{--
  Collapsible "How this page works" guide for the accounting pages.

  @include('content.accounting._help', [
    'id'     => 'journal',            // remembers open/closed per page
    'title'  => 'New to the journal?',
    'intro'  => 'One or two sentences…',
    'terms'  => [['Debit', 'What it means…'], …],      // optional glossary
    'steps'  => [['Record a bill', ['Step one', …]], …], // optional how-tos
    'examples' => [['Paid electricity', [['5300 Utilities', 150000, 0], ['1020 Bank account', 0, 150000]]], …], // optional
    'cheatsheet' => true,             // optional debit/credit table
    'tip'    => 'One closing tip',    // optional
    'open'   => false,                // optional, start closed (default open)
  ])

  Open on a first visit (unless 'open' => false); after that it remembers what each person chose.
--}}
@php
  $helpId = 'acc-help-' . ($id ?? 'page');
  $terms = $terms ?? [];
  $steps = $steps ?? [];
  $examples = $examples ?? [];
  $startOpen = $open ?? true;
@endphp

@once
<style>
  .acc-help {
    --ah-surface: #ffffff;
    --ah-surface-2: #f6faf9;
    --ah-border: #e3ebe9;
    --ah-text: #1f2933;
    --ah-text-2: #4b5563;
    --ah-text-3: #8a94a0;
    --ah-accent: #0d9488;
    --ah-accent-soft: rgba(13, 148, 136, .09);
    --ah-debit: #0d9488;
    --ah-credit: var(--brand-500);
    --ah-mono: ui-monospace, SFMono-Regular, Menlo, monospace;
    background: var(--ah-surface);
    border: 1px solid var(--ah-border);
    border-radius: 14px;
    margin-bottom: 1.25rem;
    color: var(--ah-text);
    font-variant-numeric: tabular-nums;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 4px 16px rgba(15, 23, 42, .04);
  }
  .acc-help > summary {
    list-style: none; cursor: pointer; display: flex; align-items: center; gap: .75rem;
    padding: .8rem 1rem; border-radius: 14px; user-select: none;
  }
  .acc-help > summary::-webkit-details-marker { display: none; }
  .acc-help > summary:focus-visible { outline: 2px solid var(--ah-accent); outline-offset: 2px; }
  .acc-help-icon {
    flex: none; width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center;
    background: var(--ah-accent-soft); color: var(--ah-accent); font-size: 1.2rem;
  }
  .acc-help-title { font-weight: 650; font-size: .93rem; line-height: 1.25; }
  .acc-help-hint { color: var(--ah-text-3); font-size: .8rem; margin-top: .1rem; }
  .acc-help-toggle {
    margin-left: auto; flex: none; display: inline-flex; align-items: center; gap: .25rem;
    font-size: .8rem; font-weight: 600; color: var(--ah-accent); white-space: nowrap;
  }
  .acc-help-toggle i { font-size: 1.15rem; transition: transform 200ms cubic-bezier(.23, 1, .32, 1); }
  .acc-help[open] .acc-help-toggle i { transform: rotate(180deg); }
  .acc-help .when-open { display: none; }
  .acc-help[open] .when-open { display: inline; }
  .acc-help[open] .when-closed { display: none; }

  .acc-help-body { padding: 0 1rem 1rem; display: grid; gap: 1rem; }
  .acc-help-intro { margin: 0; color: var(--ah-text-2); font-size: .9rem; line-height: 1.55; max-width: 78ch; }
  .acc-help-intro strong { color: var(--ah-text); }

  .acc-help-cols { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
  .acc-help-block { background: var(--ah-surface-2); border: 1px solid var(--ah-border); border-radius: 12px; padding: .85rem .95rem; min-width: 0; }
  .acc-help-h { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--ah-text-3); margin: 0 0 .6rem; }

  .acc-help-terms { margin: 0; display: grid; gap: .55rem; }
  .acc-help-terms div { display: grid; grid-template-columns: minmax(84px, max-content) 1fr; gap: .2rem .75rem; }
  .acc-help-terms dt { font-weight: 650; font-size: .84rem; color: var(--ah-text); }
  .acc-help-terms dd { margin: 0; font-size: .84rem; color: var(--ah-text-2); line-height: 1.45; }

  .acc-help-task + .acc-help-task { margin-top: .8rem; padding-top: .8rem; border-top: 1px dashed var(--ah-border); }
  .acc-help-task-title { font-weight: 650; font-size: .85rem; margin-bottom: .35rem; }
  .acc-help-task ol { margin: 0; padding-left: 1.15rem; font-size: .84rem; color: var(--ah-text-2); line-height: 1.5; }
  .acc-help-task li + li { margin-top: .15rem; }
  .acc-help-task li::marker { color: var(--ah-accent); font-weight: 700; }
  .acc-help b.dr { color: var(--ah-debit); font-weight: 650; }
  .acc-help b.cr { color: var(--ah-credit); font-weight: 650; }

  .acc-help-cheat { width: 100%; border-collapse: collapse; font-size: .82rem; }
  .acc-help-cheat th, .acc-help-cheat td { padding: .35rem .4rem; text-align: left; border-bottom: 1px solid var(--ah-border); }
  .acc-help-cheat thead th { font-size: .7rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--ah-text-3); }
  .acc-help-cheat tbody tr:last-child td { border-bottom: 0; }
  .acc-help-cheat td:first-child { font-weight: 650; }
  .acc-help-cheat .up { font-weight: 650; }
  .acc-help-cheat .up.dr { color: var(--ah-debit); }
  .acc-help-cheat .up.cr { color: var(--ah-credit); }
  .acc-help-cheat .eg { color: var(--ah-text-3); }

  .acc-help-examples { display: grid; gap: .6rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 290px), 1fr)); }
  .acc-help a { color: var(--ah-accent); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; text-decoration-thickness: 1px; }
  .acc-help a:hover { text-decoration-thickness: 2px; }
  .acc-help-ex { border: 1px solid var(--ah-border); border-radius: 10px; background: var(--ah-surface); overflow: hidden; }
  .acc-help-ex-title { font-size: .8rem; font-weight: 650; padding: .45rem .65rem; border-bottom: 1px solid var(--ah-border); }
  .acc-help-ex table { width: 100%; border-collapse: collapse; font-size: .78rem; }
  .acc-help-ex td { padding: .3rem .65rem; vertical-align: top; }
  .acc-help-ex td.n { padding-left: .4rem; }
  .acc-help-ex td.n { text-align: right; font-family: var(--ah-mono); white-space: nowrap; width: 1%; }
  .acc-help-ex td.n.dr { color: var(--ah-debit); }
  .acc-help-ex td.n.cr { color: var(--ah-credit); }
  .acc-help-ex tr.is-cr td:first-child { padding-left: 1.4rem; color: var(--ah-text-2); }
  .acc-help-ex thead td { font-size: .66rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--ah-text-3); padding-top: .4rem; }

  .acc-help-tip { display: flex; gap: .55rem; align-items: flex-start; font-size: .84rem; color: var(--ah-text-2); line-height: 1.5; padding: .65rem .8rem; border-radius: 10px; background: var(--ah-accent-soft); }
  .acc-help-tip i { color: var(--ah-accent); font-size: 1.1rem; flex: none; margin-top: .05rem; }

  @media (max-width: 575.98px) {
    .acc-help > summary { padding: .75rem .85rem; }
    .acc-help-body { padding: 0 .85rem .85rem; }
    .acc-help-hint { display: none; }
    .acc-help-toggle span { display: none !important; }
    .acc-help-terms div { grid-template-columns: 1fr; }
  }

  html body[data-theme="dark"] .acc-help {
    --ah-surface: rgba(17, 24, 39, .72);
    --ah-surface-2: rgba(255, 255, 255, .03);
    --ah-border: rgba(148, 163, 184, .16);
    --ah-text: #e5e7eb;
    --ah-text-2: #b6bfcb;
    --ah-text-3: #8591a3;
    --ah-accent: #2dd4bf;
    --ah-accent-soft: rgba(45, 212, 191, .1);
    --ah-debit: #2dd4bf;
    --ah-credit: var(--brand-300);
    box-shadow: none;
  }
  @media print { .acc-help { display: none; } }
</style>
@endonce

<details class="acc-help" id="{{ $helpId }}" @if ($startOpen) open @endif>
  <summary>
    <span class="acc-help-icon" aria-hidden="true"><i class="bx bx-help-circle"></i></span>
    <span>
      <span class="acc-help-title d-block">{{ $title ?? 'How this page works' }}</span>
      <span class="acc-help-hint d-block"><span class="when-open">A short guide in plain language. Close it once you've read it.</span><span class="when-closed">A short guide in plain language, whenever you need it.</span></span>
    </span>
    <span class="acc-help-toggle"><span class="when-open">Hide guide</span><span class="when-closed">Show guide</span><i class="bx bx-chevron-down" aria-hidden="true"></i></span>
  </summary>

  <div class="acc-help-body">
    @if (!empty($intro))
      <p class="acc-help-intro">{!! $intro !!}</p>
    @endif

    @if ($terms || $steps || !empty($cheatsheet))
      <div class="acc-help-cols">
        @if ($terms)
          <div class="acc-help-block">
            <h3 class="acc-help-h">Words used on this page</h3>
            <dl class="acc-help-terms">
              @foreach ($terms as [$term, $meaning])
                <div><dt>{{ $term }}</dt><dd>{!! $meaning !!}</dd></div>
              @endforeach
            </dl>
          </div>
        @endif

        @if ($steps)
          <div class="acc-help-block">
            <h3 class="acc-help-h">How to…</h3>
            @foreach ($steps as [$task, $list])
              <div class="acc-help-task">
                <div class="acc-help-task-title">{{ $task }}</div>
                <ol>@foreach ($list as $s)<li>{!! $s !!}</li>@endforeach</ol>
              </div>
            @endforeach
          </div>
        @endif

        @if (!empty($cheatsheet))
          <div class="acc-help-block">
            <h3 class="acc-help-h">Debit or credit?</h3>
            <table class="acc-help-cheat">
              <thead><tr><th>Account type</th><th>Goes up with</th><th class="d-none d-sm-table-cell">For example</th></tr></thead>
              <tbody>
                <tr><td>Asset</td><td><span class="up dr">Debit</span></td><td class="eg d-none d-sm-table-cell">Cash, bank, furniture</td></tr>
                <tr><td>Expense</td><td><span class="up dr">Debit</span></td><td class="eg d-none d-sm-table-cell">Salaries, utilities, food</td></tr>
                <tr><td>Liability</td><td><span class="up cr">Credit</span></td><td class="eg d-none d-sm-table-cell">Loans, unpaid bills</td></tr>
                <tr><td>Equity</td><td><span class="up cr">Credit</span></td><td class="eg d-none d-sm-table-cell">Accumulated fund</td></tr>
                <tr><td>Income</td><td><span class="up cr">Credit</span></td><td class="eg d-none d-sm-table-cell">Tuition, donations</td></tr>
              </tbody>
            </table>
            <p class="acc-help-intro mt-2" style="font-size:.8rem">To make an account go <em>down</em>, use the other side.</p>
          </div>
        @endif
      </div>
    @endif

    @if ($examples)
      <div>
        <h3 class="acc-help-h">Worked examples</h3>
        <div class="acc-help-examples">
          @foreach ($examples as [$exTitle, $exLines])
            <div class="acc-help-ex">
              <div class="acc-help-ex-title">{{ $exTitle }}</div>
              <table>
                <thead><tr><td>Account</td><td class="n">Debit</td><td class="n">Credit</td></tr></thead>
                <tbody>
                  @foreach ($exLines as [$acc, $dr, $cr])
                    <tr class="{{ $cr ? 'is-cr' : '' }}">
                      <td>{{ $acc }}</td>
                      <td class="n dr">{{ $dr ? number_format($dr) : '' }}</td>
                      <td class="n cr">{{ $cr ? number_format($cr) : '' }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endforeach
        </div>
      </div>
    @endif

    @if (!empty($tip))
      <div class="acc-help-tip"><i class="bx bx-bulb" aria-hidden="true"></i><div>{!! $tip !!}</div></div>
    @endif
  </div>
</details>

<script>
  (function () {
    var el = document.getElementById(@php echo json_encode($helpId); @endphp);
    if (!el) return;
    var key = 'accHelp:' + el.id;
    try {
      var saved = localStorage.getItem(key);
      if (saved === 'closed') el.removeAttribute('open');
      else if (saved === 'open') el.setAttribute('open', '');
    } catch (e) {}
    el.addEventListener('toggle', function () {
      try { localStorage.setItem(key, el.open ? 'open' : 'closed'); } catch (e) {}
    });
  })();
</script>
