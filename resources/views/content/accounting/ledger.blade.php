@extends('layouts/contentNavbarLayout')

@section('title', ($account ?? null) ? $account->code.' '.$account->name.' - Ledger' : 'Account ledger - Accounting')

@php
  $fmt = fn($n) => number_format((float) $n, 0);
  $bal = fn($n) => ((float) $n < 0 ? '−' : '').number_format(abs((float) $n), 0);
@endphp

@section('page-style')
  @include('content.accounting._journal-styles')
  @include('content.accounting._ledger-styles')
  <style>
    .ldg-filters { grid-template-columns: minmax(220px, 2fr) minmax(170px, 1.3fr) minmax(130px, 1fr) minmax(130px, 1fr) auto; }
    .ldg-table th.c-amt, .ldg-table td.c-amt { width: 9.5rem; }
    .ldg-table td.c-date { width: 7.5rem; }
    .ldg-table td.c-entry { width: 7rem; }
    .ldg-table tr.ldg-bf td { background: var(--jnl-surface-2); font-weight: 600; color: var(--jnl-text-2); }
    .ldg-table tr.ldg-bf td.c-desc { font-style: normal; }
    .ldg-table tfoot td { padding: .85rem 1rem; font-weight: 700; color: var(--jnl-text); border-top: 2px solid var(--jnl-text-3); background: var(--jnl-surface-2); }
    .ldg-acct { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; margin-bottom: 1rem; }
    .ldg-acct h2 { margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--jnl-text); }
    .ldg-acct .jnl-code { font-size: .95rem; }
    .ldg-acct-meta { font-size: .8rem; color: var(--jnl-text-3); }
    .ldg-acct-links { margin-left: auto; display: flex; gap: .4rem; }
    .ldg-pill { font-size: .7rem; font-weight: 600; padding: .1rem .5rem; border-radius: 999px; background: var(--jnl-surface-2); color: var(--jnl-text-3); }
    .ldg-pill.is-warn { background: var(--jnl-warning-soft); color: var(--jnl-warning); }
    .jnl-tag.is-rev { background: var(--jnl-void-soft); color: var(--jnl-void); }

    @media (max-width: 767.98px) {
      .ldg-acct-links { margin-left: 0; width: 100%; }
      .ldg-acct-links .sp-button { flex: 1; }
      .ldg-table th.c-amt, .ldg-table td.c-amt, .ldg-table td.c-date, .ldg-table td.c-entry { width: auto; }
      .ldg-table td, .ldg-table th { padding: .6rem .65rem; }
      .ldg-table { min-width: 640px; }
    }
  </style>
@endsection

@section('content')
<div class="jnl sp-page jnl-hub">
  <x-sp.page-header eyebrow="Accounting" title="Account ledger" lede="Every posted entry that touched one account, in date order, with the balance after each line.">
    @if (!$notReady && $account)
    <x-slot:actions>
      <button type="button" class="sp-button sp-quiet" id="ldgPrint"><i class="bx bx-printer" aria-hidden="true"></i> Print</button>
    </x-slot:actions>
    @endif
  </x-sp.page-header>

  @include('content.accounting._help', [
    'id' => 'ledger',
    'title' => 'How to read a ledger',
    'intro' => 'A ledger is the full history of one account. Each line comes from a posted journal entry. A <b class="dr">debit</b> raises the balance of an asset or expense account and lowers the others; a <b class="cr">credit</b> does the opposite. The balance column is shown the way the account normally runs, so a minus sign means it has gone the unusual way, like an overdrawn bank account.',
    'terms' => [
      ['Opening balance', 'What the account held at the start of the chosen period, from everything posted before it.'],
      ['Movement', 'How much the balance changed during the period.'],
      ['Closing balance', 'Opening plus movement: the balance at the end of the period.'],
      ['Balance brought forward', 'The balance carried in from earlier lines, at the top of each page.'],
    ],
    'steps' => [
      ['Check an account for a term', ['Pick the account and the term, then click <strong>Show</strong>.', 'Compare the closing balance with your bank statement or cash count.', 'Click an entry number to see the whole entry it came from.']],
    ],
    'tip' => 'Drafts are never shown. A reversed entry and its reversal both appear, and they cancel each other out.',
  ])

  @if ($notReady)
    <div class="jnl-card jnl-empty">
      <div class="jnl-empty-icon"><i class="bx bx-data"></i></div>
      <h3>The journal isn't set up yet</h3>
      <p>Ledgers are built from journal entries. Once the migration <code>create_journal_tables</code> has run, account histories will appear here.</p>
    </div>
  @else
    <form method="GET" action="{{ route('accounting.ledger') }}" class="jnl-card ldg-filters" role="search" aria-label="Choose an account and period">
      <div class="jnl-field ldg-wide">
        <label for="ldg-account">Account</label>
        <select id="ldg-account" name="account" class="jnl-input" required>
          <option value="">Choose an account…</option>
          @php $grouped = $accounts->groupBy('type'); @endphp
          @foreach (\App\Models\Account::TYPES as $type => $label)
            @if ($grouped->has($type))
              <optgroup label="{{ $label }}">
                @foreach ($grouped[$type] as $a)
                  <option value="{{ $a->id }}" @selected($account && $account->id === $a->id)>{{ $a->code }} · {{ $a->name }}</option>
                @endforeach
              </optgroup>
            @endif
          @endforeach
          @if ($account && !$accounts->contains('id', $account->id))
            <option value="{{ $account->id }}" selected>{{ $account->code }} · {{ $account->name }} ({{ $account->deleted_at ? 'deleted' : 'not postable' }})</option>
          @endif
        </select>
      </div>
      <div class="jnl-field ldg-wide">
        <label for="ldg-term">Term</label>
        <select id="ldg-term" name="term" class="jnl-input">
          <option value="">Custom dates…</option>
          @foreach ($terms as $t)
            <option value="{{ $t->id }}" @selected($term && $term->id === $t->id)>{{ \App\Services\accounting\JournalService::termLabel($t) }}</option>
          @endforeach
        </select>
      </div>
      <div class="jnl-field">
        <label for="ldg-from">From</label>
        <input id="ldg-from" type="date" name="from" class="jnl-input" value="{{ $from }}">
      </div>
      <div class="jnl-field">
        <label for="ldg-to">To</label>
        <input id="ldg-to" type="date" name="to" class="jnl-input" value="{{ $to }}">
      </div>
      <div class="jnl-filter-actions">
        <button type="submit" class="sp-button sp-go"><i class="bx bx-show" aria-hidden="true"></i> Show</button>
      </div>
    </form>

    @if (!$account)
      <div class="jnl-card jnl-empty">
        @if ($accounts->isEmpty())
          <div class="jnl-empty-icon"><i class="bx bx-sitemap"></i></div>
          <h3>No accounts yet</h3>
          <p>A ledger shows one account's history. Set up the chart of accounts first.</p>
          <a href="{{ route('accounting.chart-of-accounts') }}" class="sp-button sp-go"><i class="bx bx-sitemap"></i> Open chart of accounts</a>
        @else
          <div class="jnl-empty-icon"><i class="bx bx-book-content"></i></div>
          <h3>Pick an account</h3>
          <p>Choose an account above to see every entry posted to it. You can also open one from the trial balance.</p>
          <a href="{{ route('accounting.trial-balance') }}" class="sp-button sp-quiet"><i class="bx bx-spreadsheet"></i> Open the trial balance</a>
        @endif
      </div>
    @else
      @php
        $rows = $data['rows'];
        $normal = $data['normal'];
        $periodLabel = $term
          ? \App\Services\accounting\JournalService::termLabel($term)
          : ($from ? \Carbon\Carbon::parse($from)->format('d M Y').' to ' : 'Up to ').\Carbon\Carbon::parse($to)->format('d M Y');
      @endphp

      <div class="ldg-acct">
        <span class="jnl-code">{{ $account->code }}</span>
        <h2>{{ $account->name }}</h2>
        <span class="ldg-pill">{{ \App\Models\Account::TYPES[$account->type] ?? ucfirst($account->type) }} · {{ $normal === 'debit' ? 'normally debit' : 'normally credit' }}</span>
        @if ($account->deleted_at)<span class="ldg-pill is-warn">Deleted</span>@elseif (!$account->is_active)<span class="ldg-pill is-warn">Inactive</span>@endif
        <div class="ldg-acct-links">
          <a href="{{ route('accounting.trial-balance', ['as_of' => $to]) }}" class="sp-button sp-quiet"><i class="bx bx-spreadsheet" aria-hidden="true"></i> Trial balance</a>
        </div>
      </div>

      <section class="jnl-tiles" aria-label="Balances">
        <div class="jnl-card jnl-tile">
          <span class="jnl-tile-label"><i class="bx bx-log-in-circle" aria-hidden="true"></i> Opening balance</span>
          <span class="jnl-tile-value {{ $data['opening'] < 0 ? 'jnl-amt is-neg' : '' }}">{{ $bal($data['opening']) }}<small>UGX</small></span>
          <span class="jnl-tile-meta">{{ $from ? 'Before '.\Carbon\Carbon::parse($from)->format('d M Y') : 'From the first entry' }}</span>
        </div>
        <div class="jnl-card jnl-tile">
          <span class="jnl-tile-label"><i class="bx bx-transfer-alt" aria-hidden="true"></i> Movement</span>
          <span class="jnl-tile-value">{{ $data['movement'] > 0 ? '+' : '' }}{{ $bal($data['movement']) }}<small>UGX</small></span>
          <span class="jnl-tile-meta"><span class="jnl-amt is-dr">Dr {{ $fmt($data['debits']) }}</span> · <span class="jnl-amt is-cr">Cr {{ $fmt($data['credits']) }}</span> · {{ number_format($rows->total()) }} {{ Str::plural('line', $rows->total()) }}</span>
        </div>
        <div class="jnl-card jnl-tile {{ $data['closing'] < 0 ? 'is-bad' : '' }}">
          <span class="jnl-tile-label"><i class="bx bx-log-out-circle" aria-hidden="true"></i> Closing balance</span>
          <span class="jnl-tile-value">{{ $bal($data['closing']) }}<small>UGX</small></span>
          <span class="jnl-tile-meta">At {{ \Carbon\Carbon::parse($to)->format('d M Y') }}@if ($data['closing'] < 0), on the unusual side @endif</span>
        </div>
      </section>

      <div class="jnl-card">
        @if ($rows->total() === 0)
          <div class="jnl-empty">
            <div class="jnl-empty-icon"><i class="bx bx-calendar-x"></i></div>
            <h3>Nothing posted in this period</h3>
            <p>No posted entries touched {{ $account->name }} in {{ $periodLabel }}. Try a wider date range.</p>
            <a href="{{ route('accounting.ledger', ['account' => $account->id]) }}" class="sp-button sp-quiet"><i class="bx bx-calendar"></i> All dates up to today</a>
          </div>
        @else
          <div class="jnl-table-wrap">
            <table class="jnl-table ldg-table">
              <caption class="visually-hidden">Ledger for {{ $account->code }} {{ $account->name }}, {{ $periodLabel }}</caption>
              <thead>
                <tr>
                  <th scope="col">Date</th>
                  <th scope="col">Entry</th>
                  <th scope="col">Description</th>
                  <th class="is-num c-amt" scope="col">Debit</th>
                  <th class="is-num c-amt" scope="col">Credit</th>
                  <th class="is-num c-amt" scope="col">Balance</th>
                </tr>
              </thead>
              <tbody>
                <tr class="ldg-bf">
                  <td class="c-date"></td>
                  <td class="c-entry"></td>
                  <td class="c-desc">{{ $rows->onFirstPage() ? 'Opening balance' : 'Balance brought forward' }}</td>
                  <td class="c-amt"></td>
                  <td class="c-amt"></td>
                  <td class="c-amt jnl-amt {{ $data['carry'] < 0 ? 'is-neg' : '' }}">{{ $bal($data['carry']) }}</td>
                </tr>
                @foreach ($rows as $r)
                  @php $url = route('accounting.journal.show', $r->entry_id); @endphp
                  <tr data-href="{{ $url }}">
                    <td class="c-date jnl-date">{{ \Carbon\Carbon::parse($r->entry_date)->format('d M Y') }}</td>
                    <td class="c-entry"><a href="{{ $url }}" class="jnl-entry-no">{{ $r->entry_no }}</a></td>
                    <td class="c-desc">
                      <div class="jnl-memo">{{ $r->line_memo ?: ($r->memo ?: '—') }}</div>
                      @if (($r->line_memo && $r->memo) || $r->student_name || $r->reference || $r->reverses_id || $r->reversed_by_id)
                        <div class="jnl-memo-meta">
                          @if ($r->line_memo && $r->memo)<span>{{ Str::limit($r->memo, 70) }}</span>@endif
                          @if ($r->student_name)<span><i class="bx bx-user" aria-hidden="true"></i> {{ $r->student_name }}</span>@endif
                          @if ($r->reference)<span class="jnl-ref">{{ $r->reference }}</span>@endif
                          @if ($r->reverses_id)<span class="jnl-tag is-rev">Reversal</span>@elseif ($r->reversed_by_id)<span class="jnl-tag is-rev">Reversed</span>@endif
                        </div>
                      @endif
                    </td>
                    <td class="c-amt jnl-amt {{ $r->debit > 0 ? 'is-dr' : 'is-zero' }}">{{ $r->debit > 0 ? $fmt($r->debit) : '—' }}</td>
                    <td class="c-amt jnl-amt {{ $r->credit > 0 ? 'is-cr' : 'is-zero' }}">{{ $r->credit > 0 ? $fmt($r->credit) : '—' }}</td>
                    <td class="c-amt jnl-amt {{ $r->balance < 0 ? 'is-neg' : '' }}">{{ $bal($r->balance) }}</td>
                  </tr>
                @endforeach
              </tbody>
              @if (!$rows->hasMorePages())
                <tfoot>
                  <tr>
                    <td colspan="3">Closing balance</td>
                    <td class="c-amt jnl-amt">{{ $fmt($data['debits']) }}</td>
                    <td class="c-amt jnl-amt">{{ $fmt($data['credits']) }}</td>
                    <td class="c-amt jnl-amt {{ $data['closing'] < 0 ? 'is-neg' : '' }}">{{ $bal($data['closing']) }}</td>
                  </tr>
                </tfoot>
              @endif
            </table>
          </div>
          <div class="jnl-foot">
            <span>Showing {{ number_format($rows->firstItem()) }}–{{ number_format($rows->lastItem()) }} of {{ number_format($rows->total()) }} {{ Str::plural('line', $rows->total()) }} · {{ $periodLabel }}</span>
            @if ($rows->lastPage() > 1)
              @php
                $cur = $rows->currentPage();
                $last = $rows->lastPage();
                $pages = collect([1, $cur - 1, $cur, $cur + 1, $last])->filter(fn($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
              @endphp
              <nav class="jnl-pager" aria-label="Pages">
                @if ($rows->onFirstPage())
                  <span class="is-disabled" aria-hidden="true"><i class="bx bx-chevron-left"></i></span>
                @else
                  <a href="{{ $rows->previousPageUrl() }}" aria-label="Previous page"><i class="bx bx-chevron-left"></i></a>
                @endif
                @foreach ($pages as $i => $p)
                  @if ($i > 0 && $p - $pages[$i - 1] > 1)<span class="is-gap">…</span>@endif
                  @if ($p === $cur)
                    <span class="is-current" aria-current="page">{{ $p }}</span>
                  @else
                    <a href="{{ $rows->url($p) }}">{{ $p }}</a>
                  @endif
                @endforeach
                @if ($rows->hasMorePages())
                  <a href="{{ $rows->nextPageUrl() }}" aria-label="Next page"><i class="bx bx-chevron-right"></i></a>
                @else
                  <span class="is-disabled" aria-hidden="true"><i class="bx bx-chevron-right"></i></span>
                @endif
              </nav>
            @endif
          </div>
        @endif
      </div>
    @endif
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
  var ldgPrint = document.getElementById('ldgPrint');
  if (ldgPrint) ldgPrint.addEventListener('click', function () { window.print(); });
  // A term fills in its own dates, so editing a date switches back to custom.
  var ldgTerm = document.getElementById('ldg-term');
  ['ldg-from', 'ldg-to'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el && ldgTerm) el.addEventListener('input', function () { ldgTerm.value = ''; });
  });
  // Switching account keeps the period and shows the new ledger straight away.
  var ldgAccount = document.getElementById('ldg-account');
  if (ldgAccount) ldgAccount.addEventListener('change', function () { if (ldgAccount.value) ldgAccount.form.submit(); });
</script>
@endsection
