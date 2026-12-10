@extends('layouts/contentNavbarLayout')

@section('title', 'Journal - Accounting')

@php
  $fmt = fn($n) => number_format((float) $n, 0);
  $statuses = \App\Models\JournalEntry::STATUSES;
  $sources = \App\Models\JournalEntry::SOURCES;
  $hasFilters = !$notReady && collect($filters)->filter(fn($v) => $v !== null && $v !== '')->isNotEmpty();
@endphp

@section('page-style')
  @include('content.accounting._journal-styles')
  <style>
    /* summary */
    .jnl-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem; margin-bottom: 1rem; }
    .jnl-tile { padding: 1rem 1.15rem; display: flex; flex-direction: column; gap: .2rem; }
    .jnl-tile-label { font-size: .74rem; font-weight: 600; color: var(--jnl-text-3); display: flex; align-items: center; gap: .4rem; }
    .jnl-tile-label i { font-size: 1rem; }
    .jnl-tile-value { font-size: 1.45rem; font-weight: 700; letter-spacing: -.02em; color: var(--jnl-text); }
    .jnl-tile-value small { font-size: .72rem; font-weight: 600; color: var(--jnl-text-3); margin-left: .2rem; letter-spacing: 0; }
    .jnl-tile-meta { font-size: .78rem; color: var(--jnl-text-3); }
    .jnl-tile.is-posted .jnl-tile-label i { color: var(--jnl-success); }
    .jnl-tile.is-draft .jnl-tile-label i { color: var(--jnl-warning); }
    .jnl-tile.is-reversed .jnl-tile-label i { color: var(--jnl-void); }

    /* filters */
    .jnl-filters { display: grid; grid-template-columns: minmax(180px, 1.6fr) repeat(2, minmax(120px, .8fr)) minmax(160px, 1.2fr) repeat(2, minmax(130px, .8fr)) auto; gap: .6rem; padding: .85rem; margin-bottom: 1rem; align-items: end; }
    .jnl-search { position: relative; }
    .jnl-search i { position: absolute; left: .65rem; top: 50%; transform: translateY(-50%); color: var(--jnl-text-3); font-size: 1.05rem; pointer-events: none; }
    .jnl .jnl-search .jnl-input { padding-left: 2.1rem; }
    .jnl-filter-actions { display: flex; gap: .4rem; }

    /* table */
    .jnl-table-wrap { overflow-x: auto; }
    .jnl-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .jnl-table th { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); text-align: left; padding: .7rem 1rem; border-bottom: 1px solid var(--jnl-border); background: var(--jnl-surface-2); white-space: nowrap; }
    .jnl-table th.is-num { text-align: right; }
    .jnl-table td { padding: .8rem 1rem; border-bottom: 1px solid var(--jnl-border); vertical-align: top; color: var(--jnl-text-2); }
    .jnl-table tbody tr { transition: background-color 120ms ease; cursor: pointer; }
    .jnl-table tbody tr:hover { background: var(--jnl-hover); }
    .jnl-table tbody tr:last-child td { border-bottom: 0; }
    .jnl-table tr.is-void td { opacity: .62; }
    .jnl-entry-no { font-family: var(--jnl-mono); font-size: .82rem; font-weight: 600; color: var(--jnl-text); text-decoration: none; white-space: nowrap; }
    .jnl-entry-no:hover { color: var(--jnl-primary); }
    .jnl-date { white-space: nowrap; color: var(--jnl-text-2); }
    .jnl-memo { color: var(--jnl-text); font-weight: 500; max-width: 42ch; }
    .jnl-memo-meta { display: flex; gap: .4rem; flex-wrap: wrap; margin-top: .3rem; align-items: center; }
    .jnl-ref { font-size: .74rem; color: var(--jnl-text-3); font-family: var(--jnl-mono); }
    .jnl-accts { display: grid; gap: .2rem; font-size: .8rem; min-width: 220px; }
    .jnl-acct { display: flex; align-items: baseline; gap: .4rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 300px; }
    .jnl-acct-side { flex: none; width: 1.1rem; font-size: .66rem; font-weight: 700; text-align: center; border-radius: 4px; line-height: 1.1rem; }
    .jnl-acct-side.is-dr { background: var(--jnl-primary-soft); color: var(--jnl-debit); }
    .jnl-acct-side.is-cr { background: rgba(var(--brand-500-rgb), .1); color: var(--jnl-credit); }
    .jnl-acct-name { overflow: hidden; text-overflow: ellipsis; color: var(--jnl-text-2); }
    .jnl-acct-more { font-size: .74rem; color: var(--jnl-text-3); padding-left: 1.5rem; }
    .jnl-by { font-size: .78rem; color: var(--jnl-text-3); white-space: nowrap; }

    .jnl-foot { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .8rem 1rem; border-top: 1px solid var(--jnl-border); font-size: .82rem; color: var(--jnl-text-3); flex-wrap: wrap; }
    .jnl-pager { display: flex; gap: .25rem; align-items: center; }
    .jnl-pager a, .jnl-pager span { min-width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; font-size: .82rem; font-weight: 600; color: var(--jnl-text-2); text-decoration: none; padding: 0 .45rem; border: 1px solid transparent; transition: background-color 120ms ease, color 120ms ease; }
    .jnl-pager a:hover { background: var(--jnl-hover); color: var(--jnl-primary); }
    .jnl-pager .is-current { background: var(--jnl-primary-soft); color: var(--jnl-primary); }
    .jnl-pager .is-disabled { opacity: .35; }
    .jnl-pager .is-gap { color: var(--jnl-text-3); }
    .jnl-pager i { font-size: 1.1rem; }

    /* empty */

    @media (max-width: 1199.98px) {
      .jnl-filters { grid-template-columns: repeat(3, minmax(0, 1fr)); }
      .jnl-filters .jnl-search { grid-column: 1 / -1; }
    }
    @media (max-width: 767.98px) {
      .jnl-title { font-size: 1.35rem; }
      .jnl-tiles { grid-template-columns: 1fr; gap: .6rem; }
      .jnl-tile { flex-direction: row; flex-wrap: wrap; align-items: baseline; justify-content: space-between; padding: .8rem 1rem; }
      .jnl-tile-value { font-size: 1.15rem; }
      .jnl-tile-meta { width: 100%; }
      .jnl-filters { grid-template-columns: 1fr 1fr; }
      .jnl-filter-actions { grid-column: 1 / -1; }
      .jnl-filter-actions .sp-button { flex: 1; }

      /* table becomes cards */
      .jnl-table thead { display: none; }
      .jnl-table, .jnl-table tbody, .jnl-table tr, .jnl-table td { display: block; width: 100%; }
      .jnl-table tr { padding: .85rem 1rem; border-bottom: 1px solid var(--jnl-border); display: grid; grid-template-columns: 1fr auto; gap: .35rem .75rem; }
      .jnl-table td { padding: 0; border: 0; }
      .jnl-table td.c-no { grid-column: 1; }
      .jnl-table td.c-status { grid-column: 2; grid-row: 1; justify-self: end; }
      .jnl-table td.c-memo, .jnl-table td.c-accts { grid-column: 1 / -1; }
      .jnl-table td.c-date { grid-column: 1; font-size: .8rem; }
      .jnl-table td.c-amt { grid-column: 2; grid-row: 4; justify-self: end; font-weight: 700; color: var(--jnl-text); }
      .jnl-table td.c-by { display: none; }
      .jnl-accts { min-width: 0; }
      .jnl-acct { max-width: 100%; }
    }
  </style>
@endsection

@section('content')
@include('_partials.print-school-header', ['title' => 'Journal', 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
<div class="jnl sp-page jnl-hub">
  <x-sp.page-header eyebrow="Accounting" title="Journal" lede="Every entry in the general ledger. Each one balances: total debits equal total credits. Posted entries are locked; to correct one, reverse it.">
    @if (!$notReady && $canManage && $hasAccounts)
    <x-slot:actions>
      <a href="{{ route('accounting.journal.create') }}" class="sp-button sp-go"><i class="bx bx-plus" aria-hidden="true"></i> New entry</a>
    </x-slot:actions>
    @endif
  </x-sp.page-header>

  @include('content.accounting._help', [
    'id' => 'journal',
    'title' => 'New to the journal? Start here',
    'intro' => 'The journal is the school’s diary of money movements that don’t come through student fees: bills paid, things bought, loans, grants and transfers between accounts. Each entry has <strong>at least two lines</strong>. One line shows where the money went (the <b class="dr">debit</b>), the other shows where it came from (the <b class="cr">credit</b>). The two sides must add up to the same amount.',
    'terms' => [
      ['Debit', 'The account that <b class="dr">receives</b> value: the bank when money comes in, an expense when you pay for something.'],
      ['Credit', 'The account that <b class="cr">gives</b> value: the bank when you pay out, income when you earn it, a loan when you borrow.'],
      ['Draft', 'Saved but not counted yet. You can still edit or delete it, and it changes no balances.'],
      ['Posted', 'Final. It now counts in the books and is locked, so nobody can change it quietly.'],
      ['Reversed', 'Cancelled by a mirror entry that swaps the debits and credits, so the two cancel out. Both stay in the history.'],
      ['Balanced', 'Total debits equal total credits. Only balanced entries can be posted.'],
    ],
    'steps' => [
      ['Record a bill you paid', ['Click <strong>New entry</strong> and write what it was for, for example “November electricity”.', 'Line 1: <b class="dr">debit</b> the expense, e.g. <em>5300 Utilities</em>, with the amount.', 'Line 2: <b class="cr">credit</b> where the money came from, e.g. <em>1020 Bank account</em>, with the same amount.', 'Check that the footer says <strong>Balanced</strong>, then click <strong>Save &amp; post</strong>.']],
      ['Fix a mistake in a posted entry', ['Open the entry and click <strong>Reverse</strong>. This cancels it without deleting it.', 'Create a new entry with the correct figures.']],
    ],
    'cheatsheet' => true,
    'tip' => 'Student fee payments are <strong>not</strong> entered here. Keep recording them on the student’s profile as usual; they show up in the Cash receipts book. Use the journal for everything else.',
  ])


  @if ($notReady)
    <div class="jnl-card jnl-empty">
      <div class="jnl-empty-icon"><i class="bx bx-data"></i></div>
      <h3>The journal isn't set up yet</h3>
      <p>The journal tables haven't been created on this database. Once the migration <code>create_journal_tables</code> has run, entries will appear here.</p>
    </div>
  @else
    <section class="jnl-tiles" aria-label="Summary">
      <div class="jnl-card jnl-tile is-posted">
        <span class="jnl-tile-label"><i class="bx bx-check-shield"></i> Posted</span>
        <span class="jnl-tile-value">{{ $fmt($summary['posted']['amount']) }}<small>UGX</small></span>
        <span class="jnl-tile-meta">{{ number_format($summary['posted']['count']) }} {{ Str::plural('entry', $summary['posted']['count']) }} in effect</span>
      </div>
      <div class="jnl-card jnl-tile is-draft">
        <span class="jnl-tile-label"><i class="bx bx-edit-alt"></i> Drafts</span>
        <span class="jnl-tile-value">{{ $fmt($summary['draft']['amount']) }}<small>UGX</small></span>
        <span class="jnl-tile-meta">{{ number_format($summary['draft']['count']) }} waiting to be posted</span>
      </div>
      <div class="jnl-card jnl-tile is-reversed">
        <span class="jnl-tile-label"><i class="bx bx-undo"></i> Reversed</span>
        <span class="jnl-tile-value">{{ number_format($summary['reversed']) }}</span>
        <span class="jnl-tile-meta">{{ Str::plural('entry', $summary['reversed']) }} cancelled by a reversal</span>
      </div>
    </section>

    <form method="GET" action="{{ route('accounting.journal') }}" class="jnl-card jnl-filters" role="search">
      <div class="jnl-field jnl-search">
        <label for="jnl-q">Search</label>
        <div style="position:relative">
          <i class="bx bx-search"></i>
          <input id="jnl-q" type="search" name="search" class="jnl-input" value="{{ $filters['search'] }}" placeholder="Entry no., memo or reference" maxlength="60">
        </div>
      </div>
      <div class="jnl-field">
        <label for="jnl-status">Status</label>
        <select id="jnl-status" name="status" class="jnl-input">
          <option value="">All</option>
          @foreach ($statuses as $k => $label)
            <option value="{{ $k }}" @selected($filters['status'] === $k)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="jnl-field">
        <label for="jnl-source">Source</label>
        <select id="jnl-source" name="source" class="jnl-input">
          <option value="not_fees" @selected($filters['source'] === 'not_fees')>All except fee entries</option>
          <option value="all" @selected($filters['source'] === null)>All</option>
          @foreach ($sources as $k => $label)
            <option value="{{ $k }}" @selected($filters['source'] === $k)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="jnl-field">
        <label for="jnl-acct">Account</label>
        <select id="jnl-acct" name="account_id" class="jnl-input">
          <option value="">Any account</option>
          @foreach ($accounts as $a)
            <option value="{{ $a->id }}" @selected((int) $filters['account_id'] === $a->id)>{{ $a->code }} · {{ $a->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="jnl-field">
        <label for="jnl-from">From</label>
        <input id="jnl-from" type="date" name="from" class="jnl-input" value="{{ $filters['from'] }}">
      </div>
      <div class="jnl-field">
        <label for="jnl-to">To</label>
        <input id="jnl-to" type="date" name="to" class="jnl-input" value="{{ $filters['to'] }}">
      </div>
      <div class="jnl-filter-actions">
        <button type="submit" class="sp-button sp-go"><i class="bx bx-filter-alt"></i> Apply</button>
        @if ($hasFilters)
          <a href="{{ route('accounting.journal') }}" class="sp-button sp-quiet" title="Clear filters"><i class="bx bx-x"></i><span class="d-md-none">Clear</span></a>
        @endif
      </div>
    </form>

    <div class="jnl-card">
      @if ($entries->isEmpty())
        <div class="jnl-empty">
          @if ($hasFilters)
            <div class="jnl-empty-icon"><i class="bx bx-search-alt"></i></div>
            <h3>No entries match these filters</h3>
            <p>Try a wider date range or clear the filters.</p>
            <a href="{{ route('accounting.journal') }}" class="sp-button sp-quiet">Clear filters</a>
          @elseif (!$hasAccounts)
            <div class="jnl-empty-icon"><i class="bx bx-sitemap"></i></div>
            <h3>Set up the chart of accounts first</h3>
            <p>Journal entries post to accounts. Install the standard chart, or add your own accounts, then come back to record entries.</p>
            <a href="{{ route('accounting.chart-of-accounts') }}" class="sp-button sp-go"><i class="bx bx-sitemap"></i> Open chart of accounts</a>
          @else
            <div class="jnl-empty-icon"><i class="bx bx-book-open"></i></div>
            <h3>No journal entries yet</h3>
            <p>Record opening balances, expenses paid, transfers between bank accounts, or any adjustment the student ledger doesn't capture.</p>
            @if ($canManage)
              <a href="{{ route('accounting.journal.create') }}" class="sp-button sp-go"><i class="bx bx-plus"></i> Record the first entry</a>
            @endif
          @endif
        </div>
      @else
        <div class="jnl-table-wrap">
          <table class="jnl-table">
            <thead>
              <tr>
                <th>Entry</th>
                <th>Date</th>
                <th>Description</th>
                <th>Accounts</th>
                <th class="is-num">Amount</th>
                <th>Status</th>
                <th>By</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($entries as $e)
                @php
                  $url = route('accounting.journal.show', $e->id);
                  $shown = $e->lines->sortByDesc(fn($l) => (float) $l->debit)->take(3);
                  $more = max(0, ($e->lines_count ?? $e->lines->count()) - $shown->count());
                  $isReversed = $e->status === 'posted' && $e->reversed_by_id;
                  $statusKey = $isReversed ? 'reversed' : $e->status;
                  $statusLabel = $isReversed ? 'Reversed' : ($statuses[$e->status] ?? ucfirst($e->status));
                @endphp
                <tr class="{{ $e->status === 'void' || $isReversed ? 'is-void' : '' }}" data-href="{{ $url }}">
                  <td class="c-no"><a href="{{ $url }}" class="jnl-entry-no">{{ $e->entry_no }}</a></td>
                  <td class="c-date"><span class="jnl-date">{{ $e->entry_date?->format('d M Y') }}</span></td>
                  <td class="c-memo">
                    <div class="jnl-memo">{{ Str::limit($e->memo, 90) }}</div>
                    @if ($e->reference || $e->source_type !== 'manual')
                      <div class="jnl-memo-meta">
                        @if ($e->source_type !== 'manual')
                          <span class="jnl-tag">
                            <i class="bx {{ $e->source_type === 'reversal' ? 'bx-undo' : ($e->source_type === 'opening' ? 'bx-flag' : 'bx-link') }}"></i>
                            {{ $sources[$e->source_type] ?? $e->source_type }}
                          </span>
                        @endif
                        @if ($e->reference)
                          <span class="jnl-ref">{{ $e->reference }}</span>
                        @endif
                      </div>
                    @endif
                  </td>
                  <td class="c-accts">
                    <div class="jnl-accts">
                      @foreach ($shown as $l)
                        @php $dr = (float) $l->debit > 0; @endphp
                        <div class="jnl-acct">
                          <span class="jnl-acct-side {{ $dr ? 'is-dr' : 'is-cr' }}" title="{{ $dr ? 'Debit' : 'Credit' }}">{{ $dr ? 'Dr' : 'Cr' }}</span>
                          <span class="jnl-acct-name"><span class="jnl-code">{{ $l->account?->code }}</span> {{ $l->account?->name ?? 'Unknown account' }}</span>
                        </div>
                      @endforeach
                      @if ($more)
                        <div class="jnl-acct-more">+{{ $more }} more {{ Str::plural('line', $more) }}</div>
                      @endif
                    </div>
                  </td>
                  <td class="c-amt jnl-amt">{{ $fmt($e->total) }}</td>
                  <td class="c-status"><span class="jnl-status is-{{ $statusKey }}">{{ $statusLabel }}</span></td>
                  <td class="c-by"><span class="jnl-by">{{ $e->creator?->name ?? '—' }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="jnl-foot">
          <span>Showing {{ number_format($entries->firstItem()) }}–{{ number_format($entries->lastItem()) }} of {{ number_format($entries->total()) }} {{ Str::plural('entry', $entries->total()) }}</span>
          @if ($entries->lastPage() > 1)
            @php
              $cur = $entries->currentPage(); $last = $entries->lastPage();
              $pages = collect([1, $cur - 1, $cur, $cur + 1, $last])->filter(fn($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
            @endphp
            <nav class="jnl-pager" aria-label="Journal pages">
              @if ($cur > 1)
                <a href="{{ $entries->url($cur - 1) }}" aria-label="Previous page"><i class="bx bx-chevron-left"></i></a>
              @else
                <span class="is-disabled"><i class="bx bx-chevron-left"></i></span>
              @endif
              @foreach ($pages as $i => $p)
                @if ($i > 0 && $p - $pages[$i - 1] > 1)
                  <span class="is-gap">…</span>
                @endif
                @if ($p === $cur)
                  <span class="is-current" aria-current="page">{{ $p }}</span>
                @else
                  <a href="{{ $entries->url($p) }}">{{ $p }}</a>
                @endif
              @endforeach
              @if ($cur < $last)
                <a href="{{ $entries->url($cur + 1) }}" aria-label="Next page"><i class="bx bx-chevron-right"></i></a>
              @else
                <span class="is-disabled"><i class="bx bx-chevron-right"></i></span>
              @endif
            </nav>
          @endif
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
</script>
@endsection
