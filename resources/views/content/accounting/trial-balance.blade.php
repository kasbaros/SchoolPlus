@extends('layouts/contentNavbarLayout')

@section('title', 'Trial balance - Accounting')

@php
  $fmt = fn($n) => number_format((float) $n, 0);
  $cell = fn($n) => (float) $n > 0 ? $fmt($n) : '—';
@endphp

@section('page-style')
  @include('content.accounting._journal-styles')
  @include('content.accounting._ledger-styles')
  <style>
    .ldg-filters { grid-template-columns: minmax(150px, 1fr) minmax(180px, 1.3fr) auto auto; }
    .tb-table td.c-code { width: 6.5rem; }
    .tb-table th.c-amt, .tb-table td.c-amt { width: 11rem; }
    .tb-table tr.tb-group td { background: var(--jnl-surface-2); font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--jnl-text-3); padding: .5rem 1rem; }
    .tb-table tr.tb-sub td { font-weight: 600; color: var(--jnl-text-2); border-bottom-width: 2px; }
    .tb-table tr.tb-sub td.c-name { font-size: .8rem; color: var(--jnl-text-3); }
    .tb-table tfoot td { padding: .85rem 1rem; font-weight: 700; color: var(--jnl-text); border-top: 2px solid var(--jnl-text-3); background: var(--jnl-surface-2); }
    .tb-table tfoot .jnl-amt { font-size: .95rem; }
    .tb-table tr.tb-diff td { border-top: 0; font-weight: 600; color: var(--jnl-danger); background: var(--jnl-danger-soft); }
    .tb-name { color: var(--jnl-text); font-weight: 500; }
    .tb-name a { color: inherit; text-decoration: none; }
    .tb-name a:hover { color: var(--jnl-primary); }
    .tb-flags { display: inline-flex; gap: .35rem; margin-left: .4rem; vertical-align: 1px; }
    .tb-flag { font-size: .68rem; font-weight: 600; padding: .05rem .4rem; border-radius: 999px; background: var(--jnl-surface-2); color: var(--jnl-text-3); white-space: nowrap; }
    .tb-flag.is-contra { background: var(--jnl-warning-soft); color: var(--jnl-warning); }
    .tb-asof { font-size: .82rem; color: var(--jnl-text-3); }
    .tb-check { display: flex; align-items: center; gap: .6rem; padding: .7rem 1rem; margin-bottom: 1rem; border-radius: 12px; font-size: .86rem; text-decoration: none; }
    .tb-check i { font-size: 1.25rem; }
    .tb-check.is-ok { background: var(--jnl-success-soft); color: var(--jnl-success); }
    .tb-check.is-bad { background: var(--jnl-danger-soft); color: var(--jnl-danger); }
    .tb-check:hover { filter: brightness(.97); }

    @media (max-width: 767.98px) {
      .tb-table th.c-amt, .tb-table td.c-amt { width: auto; }
      .tb-table td, .tb-table th { padding: .6rem .65rem; }
      .tb-table td.c-code { display: none; }
      .tb-table th.c-code-h { display: none; }
      .tb-flags { display: flex; margin: .25rem 0 0; }
    }
  </style>
@endsection

@section('content')
@include('_partials.print-school-header', ['title' => 'Trial balance', 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
<div class="jnl sp-page jnl-hub">
  <x-sp.page-header eyebrow="Accounting" title="Trial balance" lede="Every account's balance on one date, in two columns. If the books are in order, the debit and credit totals are equal.">
    @if (!$notReady)
    <x-slot:actions>
      <button type="button" class="sp-button sp-quiet" id="tbPrint"><i class="bx bx-printer" aria-hidden="true"></i> Print</button>
    </x-slot:actions>
    @endif
  </x-sp.page-header>

  @include('content.accounting._help', [
    'id' => 'trial-balance',
    'title' => 'What is a trial balance?',
    'intro' => 'A trial balance lists every account that has money in it on a chosen date. Accounts that normally hold value (bank, cash, expenses) usually sit in the <b class="dr">debit</b> column. Accounts that show where value came from (income, loans, the school’s equity) usually sit in the <b class="cr">credit</b> column. Because every journal entry balances, the two columns must add up to the same total.',
    'terms' => [
      ['As at', 'The date the balances are taken on. Everything posted on or before this date counts.'],
      ['Balanced', 'Total debits equal total credits. If they don’t, something was posted wrongly and needs looking into.'],
      ['Overdrawn, overpaid, below zero', 'A balance that has gone the opposite way to normal, such as a bank account with more paid out than came in. Hover the label to see what it usually means. Worth a second look.'],
      ['Drafts', 'Not counted. Only posted entries appear here.'],
    ],
    'steps' => [
      ['Check the books at the end of a term', ['Pick the term under <strong>Term</strong> and click <strong>Show</strong>.', 'Make sure the badge says <strong>Balanced</strong>.', 'Click any account to see every entry behind its balance.']],
    ],
    'tip' => 'Student fee payments and charges are not in the journal yet, so they don’t appear here. The Cash receipts book shows them.',
  ])

  @if ($notReady)
    <div class="jnl-card jnl-empty">
      <div class="jnl-empty-icon"><i class="bx bx-data"></i></div>
      <h3>The journal isn't set up yet</h3>
      <p>The trial balance is built from journal entries. Once the migration <code>create_journal_tables</code> has run, balances will appear here.</p>
    </div>
  @else
    @php
      $diff = round($tb['totals']['debit'] - $tb['totals']['credit'], 2);
      $termName = $term ? \App\Services\accounting\JournalService::termLabel($term) : null;
    @endphp

    <form method="GET" action="{{ route('accounting.trial-balance') }}" class="jnl-card ldg-filters" role="search" aria-label="Choose the date">
      <div class="jnl-field">
        <label for="tb-asof">As at</label>
        <input id="tb-asof" type="date" name="as_of" class="jnl-input" value="{{ $asOf }}">
      </div>
      <div class="jnl-field">
        <label for="tb-term">Or end of term</label>
        <select id="tb-term" name="term" class="jnl-input">
          <option value="">Choose a term…</option>
          @foreach ($terms as $t)
            <option value="{{ $t->id }}" @selected($term && $term->id === $t->id)>{{ \App\Services\accounting\JournalService::termLabel($t) }} (ends {{ \Carbon\Carbon::parse($t->end_date)->format('d M Y') }})</option>
          @endforeach
        </select>
      </div>
      <label class="ldg-check">
        <input type="checkbox" name="zero" value="show" @checked(!$hideZero)> Show empty accounts
      </label>
      <div class="jnl-filter-actions">
        <button type="submit" class="sp-button sp-go"><i class="bx bx-show" aria-hidden="true"></i> Show</button>
        @if ($term || request()->filled('as_of') || !$hideZero)
          <a href="{{ route('accounting.trial-balance') }}" class="sp-button sp-quiet" title="Back to today"><i class="bx bx-reset" aria-hidden="true"></i><span class="d-md-none">Today</span></a>
        @endif
      </div>
    </form>

    <section class="jnl-tiles" aria-label="Totals">
      <div class="jnl-card jnl-tile is-dr">
        <span class="jnl-tile-label"><i class="bx bx-down-arrow-circle" aria-hidden="true"></i> Total debits</span>
        <span class="jnl-tile-value">{{ $fmt($tb['totals']['debit']) }}<small>UGX</small></span>
        <span class="jnl-tile-meta">{{ number_format($tb['accounts']) }} {{ Str::plural('account', $tb['accounts']) }} listed</span>
      </div>
      <div class="jnl-card jnl-tile is-cr">
        <span class="jnl-tile-label"><i class="bx bx-up-arrow-circle" aria-hidden="true"></i> Total credits</span>
        <span class="jnl-tile-value">{{ $fmt($tb['totals']['credit']) }}<small>UGX</small></span>
        <span class="jnl-tile-meta">As at {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}@if ($termName), end of {{ $termName }}@endif</span>
      </div>
      <div class="jnl-card jnl-tile {{ $tb['balanced'] ? 'is-ok' : 'is-bad' }}">
        <span class="jnl-tile-label"><i class="bx {{ $tb['balanced'] ? 'bx-check-circle' : 'bx-error-circle' }}" aria-hidden="true"></i> Status</span>
        <span class="jnl-tile-value">{{ $tb['balanced'] ? 'Balanced' : 'Out by '.$fmt(abs($diff)) }}</span>
        <span class="jnl-tile-meta">
          @if ($tb['last_entry'])
            Latest entry {{ \Carbon\Carbon::parse($tb['last_entry'])->format('d M Y') }}
          @else
            No posted entries by this date
          @endif
        </span>
      </div>
    </section>

    @if (!empty($glCheck))
      @php $glDiff = abs($glCheck['difference']); @endphp
      <a href="{{ route('accounting.gl-setup') }}" class="tb-check {{ $glDiff < 1 ? 'is-ok' : 'is-bad' }}">
        <i class="bx {{ $glDiff < 1 ? 'bx-check-circle' : 'bx-error-circle' }}" aria-hidden="true"></i>
        <span>
          @if ($glDiff < 1)
            <b>Student balances agree with the ledger</b> (UGX {{ $fmt($glCheck['students']) }} owed, net of credits){{ $glCheck['pending'] ? ' · ' . $glCheck['pending'] . ' fee ' . \Illuminate\Support\Str::plural('line', $glCheck['pending']) . ' waiting to post' : '' }}.
          @else
            <b>Student balances and the ledger differ by UGX {{ $fmt($glDiff) }}.</b> Open ledger setup to see why.
          @endif
        </span>
      </a>
    @endif

    <div class="jnl-card">
      @if (empty($tb['groups']))
        <div class="jnl-empty">
          @if (!$hasAccounts)
            <div class="jnl-empty-icon"><i class="bx bx-sitemap"></i></div>
            <h3>Set up the chart of accounts first</h3>
            <p>The trial balance lists accounts. Install the standard chart, or add your own, then post entries in the journal.</p>
            <a href="{{ route('accounting.chart-of-accounts') }}" class="sp-button sp-go"><i class="bx bx-sitemap"></i> Open chart of accounts</a>
          @else
            <div class="jnl-empty-icon"><i class="bx bx-spreadsheet"></i></div>
            <h3>No balances on {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}</h3>
            <p>Nothing had been posted to the journal by this date. Try a later date, or post an entry first.</p>
            <a href="{{ route('accounting.journal') }}" class="sp-button sp-quiet"><i class="bx bx-book-open"></i> Open the journal</a>
          @endif
        </div>
      @else
        <div class="jnl-table-wrap">
          <table class="jnl-table tb-table">
            <caption class="visually-hidden">Trial balance as at {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}</caption>
            <thead>
              <tr>
                <th class="c-code-h" scope="col">Code</th>
                <th scope="col">Account</th>
                <th class="is-num c-amt" scope="col">Debit</th>
                <th class="is-num c-amt" scope="col">Credit</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($tb['groups'] as $type => $g)
                <tr class="tb-group"><td colspan="4">{{ $g['label'] }}</td></tr>
                @foreach ($g['rows'] as $r)
                  @php
                    $a = $r['account'];
                    $url = route('accounting.ledger', ['account' => $a->id, 'to' => $asOf]);
                  @endphp
                  <tr data-href="{{ $url }}">
                    <td class="c-code"><span class="jnl-code">{{ $a->code }}</span></td>
                    <td class="c-name">
                      <span class="tb-name"><a href="{{ $url }}"><span class="jnl-code d-md-none">{{ $a->code }}</span> {{ $a->name }}</a></span>
                      @if ($r['contra'] || $a->deleted_at || !$a->is_active)
                        <span class="tb-flags">
                          @if ($r['contra'])@php [$bzLabel, $bzWhy] = \App\Models\Account::belowZero($a); @endphp<span class="tb-flag is-contra" title="{{ $bzWhy }}">{{ $bzLabel }}</span>@endif
                          @if ($a->deleted_at)<span class="tb-flag">Deleted</span>@elseif (!$a->is_active)<span class="tb-flag">Inactive</span>@endif
                        </span>
                      @endif
                    </td>
                    <td class="c-amt jnl-amt {{ $r['debit'] > 0 ? '' : 'is-zero' }}">{{ $cell($r['debit']) }}</td>
                    <td class="c-amt jnl-amt {{ $r['credit'] > 0 ? '' : 'is-zero' }}">{{ $cell($r['credit']) }}</td>
                  </tr>
                @endforeach
                @if (count($g['rows']) > 1)
                  <tr class="tb-sub">
                    <td class="c-code"></td>
                    <td class="c-name">Total {{ Str::lower($g['label']) }}</td>
                    <td class="c-amt jnl-amt">{{ $cell($g['debit']) }}</td>
                    <td class="c-amt jnl-amt">{{ $cell($g['credit']) }}</td>
                  </tr>
                @endif
              @endforeach
            </tbody>
            <tfoot>
              <tr>
                <td class="c-code"></td>
                <td>Total</td>
                <td class="c-amt jnl-amt">{{ $fmt($tb['totals']['debit']) }}</td>
                <td class="c-amt jnl-amt">{{ $fmt($tb['totals']['credit']) }}</td>
              </tr>
              @unless ($tb['balanced'])
                <tr class="tb-diff">
                  <td class="c-code"></td>
                  <td>Difference</td>
                  <td class="c-amt jnl-amt">{{ $diff < 0 ? $fmt(-$diff) : '' }}</td>
                  <td class="c-amt jnl-amt">{{ $diff > 0 ? $fmt($diff) : '' }}</td>
                </tr>
              @endunless
            </tfoot>
          </table>
        </div>
        <div class="jnl-foot">
          <span>Posted entries only. Click an account to open its ledger.</span>
          <span class="tb-asof">As at {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}</span>
        </div>
      @endif
    </div>
  @endif
</div>
@endsection

@section('page-script')
<script>
  document.querySelectorAll('.jnl-table tbody tr[data-href]').forEach(function (tr) {
    tr.addEventListener('click', function (e) {
      if (e.target.closest('a, button')) return;
      if (window.getSelection && String(window.getSelection())) return;
      window.location = tr.dataset.href;
    });
  });
  var tbPrint = document.getElementById('tbPrint');
  if (tbPrint) tbPrint.addEventListener('click', function () { window.print(); });
  // A term choice overrides the date, so clear the other when one changes.
  var tbTerm = document.getElementById('tb-term'), tbAsOf = document.getElementById('tb-asof');
  if (tbTerm && tbAsOf) {
    tbTerm.addEventListener('change', function () { if (tbTerm.value) tbAsOf.value = ''; });
    tbAsOf.addEventListener('input', function () { tbTerm.value = ''; });
  }
</script>
@endsection
