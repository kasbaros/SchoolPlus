@extends('layouts/contentNavbarLayout')

@section('title', $entry->entry_no . ' - Journal')

@php
  $fmt = fn($n) => number_format((float) $n, 2);
  $sources = \App\Models\JournalEntry::SOURCES;
  $isDraft = $entry->status === 'draft';
  $isPosted = $entry->status === 'posted';
  $isReversed = $isPosted && $entry->reversed_by_id;
  $statusKey = $isReversed ? 'reversed' : $entry->status;
  $statusLabel = $isReversed ? 'Reversed' : (\App\Models\JournalEntry::STATUSES[$entry->status] ?? ucfirst($entry->status));
  $canReverse = $canManage && $isPosted && !$entry->reversed_by_id && $entry->source_type !== 'reversal';
  $debits = $entry->lines->sum(fn($l) => (float) $l->debit);
  $credits = $entry->lines->sum(fn($l) => (float) $l->credit);
  $openReverse = $errors->has('reverse_date') || $errors->has('reason');
@endphp

@section('page-style')
  @include('content.accounting._journal-styles')
  <style>
    .jnl-back { display: inline-flex; align-items: center; gap: .25rem; font-size: .82rem; font-weight: 600; color: var(--jnl-text-3); text-decoration: none; margin-bottom: .8rem; transition: color 120ms ease; }
    .jnl-back:hover { color: var(--jnl-primary); }

    .jnl-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0; margin-bottom: 1rem; overflow: hidden; }
    .jnl-meta > div { padding: .85rem 1.1rem; border-right: 1px solid var(--jnl-border); }
    .jnl-meta > div:last-child { border-right: 0; }
    .jnl-meta dt { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); margin-bottom: .25rem; }
    .jnl-meta dd { margin: 0; font-size: .9rem; font-weight: 600; color: var(--jnl-text); word-break: break-word; }
    .jnl-meta dd small { display: block; font-weight: 500; font-size: .76rem; color: var(--jnl-text-3); margin-top: .1rem; }
    .jnl-meta dd .jnl-mono { font-family: var(--jnl-mono); font-size: .84rem; }

    .jnl-link-card { display: flex; align-items: center; gap: .75rem; padding: .8rem 1rem; margin-bottom: 1rem; text-decoration: none; color: var(--jnl-text-2); font-size: .87rem; transition: border-color 150ms ease; }
    .jnl-link-card:hover { border-color: var(--jnl-primary); color: var(--jnl-text-2); }
    .jnl-link-card > i { font-size: 1.3rem; color: var(--jnl-void); flex: none; }
    .jnl-link-card strong { font-family: var(--jnl-mono); color: var(--jnl-text); }
    .jnl-link-card .bx-chevron-right { margin-left: auto; color: var(--jnl-text-3); }

    .jnl-section-head { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .9rem 1.1rem; border-bottom: 1px solid var(--jnl-border); }
    .jnl-section-title { font-size: .95rem; font-weight: 700; margin: 0; color: var(--jnl-text); }
    .jnl-section-meta { font-size: .8rem; color: var(--jnl-text-3); }

    .jnl-lines { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .jnl-lines th { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); text-align: left; padding: .6rem 1.1rem; border-bottom: 1px solid var(--jnl-border); background: var(--jnl-surface-2); }
    .jnl-lines th.is-num { text-align: right; width: 150px; }
    .jnl-lines td { padding: .75rem 1.1rem; border-bottom: 1px solid var(--jnl-border); color: var(--jnl-text-2); vertical-align: top; }
    .jnl-lines tbody tr:last-child td { border-bottom: 0; }
    .jnl-lines tfoot td { border-top: 2px solid var(--jnl-border-strong); font-weight: 700; color: var(--jnl-text); padding: .8rem 1.1rem; background: var(--jnl-surface-2); }
    .jnl-lines tr.is-credit .jnl-line-acct { padding-left: 1.5rem; }
    .jnl-line-acct { display: flex; flex-direction: column; gap: .15rem; }
    .jnl-line-name { color: var(--jnl-text); font-weight: 500; }
    .jnl-line-type { font-size: .74rem; color: var(--jnl-text-3); }
    .jnl-line-memo { font-size: .8rem; color: var(--jnl-text-3); margin-top: .2rem; }
    .jnl-line-student { font-size: .78rem; color: var(--jnl-text-2); display: inline-flex; align-items: center; gap: .25rem; margin-top: .2rem; }
    .jnl-balanced { display: inline-flex; align-items: center; gap: .3rem; font-size: .78rem; font-weight: 600; color: var(--jnl-success); }
    .jnl-unbalanced { color: var(--jnl-danger); }

    .jnl-memo-block { font-size: 1rem; color: var(--jnl-text); margin: .5rem 0 0; max-width: 70ch; }

    .jnl-delete-form { display: inline; }

    @media (max-width: 767.98px) {
      .jnl-title { font-size: 1.3rem; }
      .jnl-hub .sp-head-actions > * { flex: 1 1 auto; }
      .jnl-hub .sp-head-actions .sp-button { width: 100%; }
      .jnl-meta { grid-template-columns: 1fr 1fr; }
      .jnl-meta > div { border-right: 0; border-bottom: 1px solid var(--jnl-border); }
      .jnl-meta > div:nth-child(odd) { border-right: 1px solid var(--jnl-border); }
      .jnl-lines thead { display: none; }
      .jnl-lines, .jnl-lines tbody, .jnl-lines tfoot { display: block; }
      .jnl-lines tr { display: grid; grid-template-columns: 1fr auto; gap: .2rem .75rem; padding: .75rem 1rem; border-bottom: 1px solid var(--jnl-border); }
      .jnl-lines td { padding: 0; border: 0; }
      .jnl-lines tbody tr:last-child { border-bottom: 0; }
      .jnl-lines tr.is-credit .jnl-line-acct { padding-left: 0; }
      .jnl-lines td.c-acct { grid-column: 1; grid-row: 1 / span 2; }
      .jnl-lines td.c-dr, .jnl-lines td.c-cr { grid-column: 2; }
      .jnl-lines td.is-empty { display: none; }
      .jnl-lines td[data-side]::before { content: attr(data-side); font-family: inherit; font-size: .66rem; font-weight: 700; color: var(--jnl-text-3); margin-right: .35rem; text-transform: uppercase; }
      .jnl-lines tfoot tr { grid-template-columns: 1fr auto auto; border-bottom: 0; background: var(--jnl-surface-2); }
      .jnl-lines tfoot td { background: none; border: 0; padding: 0; }
      .jnl-lines tfoot td.c-dr, .jnl-lines tfoot td.c-cr { grid-column: auto; }
    }
  </style>
@endsection

@section('content')
<div class="jnl sp-page jnl-hub">
  <a href="{{ route('accounting.journal') }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> Journal</a>

  <x-sp.page-header eyebrow="Journal entry">
    <x-slot:heading><span class="jnl-no">{{ $entry->entry_no }}</span> <span class="jnl-status is-{{ $statusKey }}">{{ $statusLabel }}</span></x-slot:heading>
    <p class="sp-lede jnl-memo-block">{{ $entry->memo }}</p>
    @if ($canManage && ($isDraft || $canReverse))
    <x-slot:actions>
      @if ($isDraft)
        <form method="POST" action="{{ route('accounting.journal.destroy', $entry->id) }}" class="jnl-delete-form" data-sp-confirm="This can't be undone." data-sp-confirm-level="danger" data-sp-confirm-title="Delete draft {{ $entry->entry_no }}?" data-sp-confirm-button="Delete draft">
          @csrf @method('DELETE')
          <button type="submit" class="sp-button sp-danger"><i class="bx bx-trash"></i> Delete</button>
        </form>
        <a href="{{ route('accounting.journal.edit', $entry->id) }}" class="sp-button sp-quiet"><i class="bx bx-edit-alt"></i> Edit</a>
        <form method="POST" action="{{ route('accounting.journal.post', $entry->id) }}" class="jnl-delete-form" data-sp-confirm="Posted entries are locked and can only be reversed." data-sp-confirm-level="strong" data-sp-confirm-title="Post {{ $entry->entry_no }} to the ledger?" data-sp-confirm-button="Post entry" data-sp-confirm-summary="{{ json_encode([['Entry', $entry->entry_no], ['Debits', 'UGX ' . number_format($debits)], ['Credits', 'UGX ' . number_format($credits)]]) }}">
          @csrf
          <button type="submit" class="sp-button sp-go" @disabled(round($debits, 2) !== round($credits, 2) || $debits <= 0)><i class="bx bx-check-shield"></i> Post entry</button>
        </form>
      @elseif ($canReverse)
        <button type="button" class="sp-button sp-quiet" data-open="jnl-reverse"><i class="bx bx-undo"></i> Reverse</button>
      @endif
    </x-slot:actions>
    @endif
  </x-sp.page-header>

  @include('content.accounting._help', [
    'id' => 'journal-entry',
    'title' => 'Reading this entry',
    'intro' => 'This page shows one journal entry and each account it touched. Amounts on the <b class="dr">Debit</b> side went <em>into</em> an account; amounts on the <b class="cr">Credit</b> side came <em>out of</em> one. The totals at the bottom must match, which is what <strong>Balanced</strong> means.',
    'terms' => [
      ['Draft', 'Not counted yet. You can <strong>Edit</strong>, <strong>Delete</strong> or <strong>Post</strong> it.'],
      ['Posted', 'Counted in the books and locked. To undo it, use <strong>Reverse</strong>.'],
      ['Reverse', 'Creates a new entry with the debits and credits swapped, so the two cancel out. Pick the date the correction should count from and give a reason.'],
      ['Reversed', 'This entry has been cancelled. The link at the top opens the entry that cancelled it.'],
    ],
    'tip' => 'Nothing posted is ever deleted. Reversing keeps a clear record of what happened and why, which auditors expect to see.',
  ])

  @if ($errors->has('entry') || $errors->has('lines'))
    <div class="jnl-flash is-error" role="alert"><i class="bx bx-error-circle"></i>
      <div>{{ $errors->first('entry') ?: $errors->first('lines') }}</div>
    </div>
  @endif

  @if ($isDraft)
    <div class="jnl-flash is-warning"><i class="bx bx-info-circle"></i><div>This is a draft. It doesn't affect any account balance until it is posted.</div></div>
  @endif

  @if ($entry->reverses)
    <a href="{{ route('accounting.journal.show', $entry->reverses->id) }}" class="jnl-card jnl-link-card">
      <i class="bx bx-undo"></i>
      <span>This entry reverses <strong>{{ $entry->reverses->entry_no }}</strong> · {{ Str::limit($entry->reverses->memo, 60) }}</span>
      <i class="bx bx-chevron-right"></i>
    </a>
  @endif
  @if ($entry->reversedBy)
    <a href="{{ route('accounting.journal.show', $entry->reversedBy->id) }}" class="jnl-card jnl-link-card">
      <i class="bx bx-undo"></i>
      <span>Reversed on {{ $entry->reversedBy->entry_date?->format('d M Y') }} by <strong>{{ $entry->reversedBy->entry_no }}</strong>. The two cancel out; neither changes the balances.</span>
      <i class="bx bx-chevron-right"></i>
    </a>
  @endif

  <dl class="jnl-card jnl-meta">
    <div>
      <dt>Date</dt>
      <dd>{{ $entry->entry_date?->format('d M Y') }}<small>{{ $termLabel ?: 'No term' }}</small></dd>
    </div>
    <div>
      <dt>Amount</dt>
      <dd><span class="jnl-mono">{{ $fmt($entry->total) }}</span><small>UGX</small></dd>
    </div>
    <div>
      <dt>Source</dt>
      <dd>{{ $sources[$entry->source_type] ?? $entry->source_type }}@if ($entry->reference)<small class="jnl-mono">{{ $entry->reference }}</small>@endif</dd>
    </div>
    <div>
      <dt>Recorded by</dt>
      <dd>{{ $entry->creator?->name ?? '—' }}<small>{{ $entry->created_at?->format('d M Y, H:i') }}</small></dd>
    </div>
    @if ($entry->posted_at)
      <div>
        <dt>Posted by</dt>
        <dd>{{ $entry->poster?->name ?? '—' }}<small>{{ $entry->posted_at->format('d M Y, H:i') }}</small></dd>
      </div>
    @endif
  </dl>

  <section class="jnl-card">
    <div class="jnl-section-head">
      <h2 class="jnl-section-title">Lines</h2>
      <span class="jnl-section-meta">{{ $entry->lines->count() }} {{ Str::plural('line', $entry->lines->count()) }}</span>
    </div>
    <table class="jnl-lines">
      <thead>
        <tr>
          <th>Account</th>
          <th class="is-num">Debit</th>
          <th class="is-num">Credit</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($entry->lines as $l)
          @php $dr = (float) $l->debit; $cr = (float) $l->credit; @endphp
          <tr class="{{ $cr > 0 && $dr <= 0 ? 'is-credit' : '' }}">
            <td class="c-acct">
              <div class="jnl-line-acct">
                @if ($l->account)
                  <a class="jnl-line-name text-reset text-decoration-none" href="{{ route('accounting.ledger', ['account' => $l->account->id, 'to' => \Carbon\Carbon::parse($entry->entry_date)->toDateString()]) }}" title="Open the ledger for {{ $l->account->name }}"><span class="jnl-code">{{ $l->account->code }}</span> {{ $l->account->name }}</a>
                @else
                  <span class="jnl-line-name"><span class="jnl-code"></span> Unknown account</span>
                @endif
                @if ($l->account)
                  <span class="jnl-line-type">{{ \App\Models\Account::TYPES[$l->account->type] ?? ucfirst($l->account->type) }}</span>
                @endif
                @if ($l->student)
                  <span class="jnl-line-student"><i class="bx bx-user"></i> {{ trim($l->student->first_name . ' ' . $l->student->surname) }}</span>
                @endif
                @if ($l->memo)
                  <span class="jnl-line-memo">{{ $l->memo }}</span>
                @endif
              </div>
            </td>
            <td class="c-dr jnl-amt {{ $dr > 0 ? '' : 'is-zero is-empty' }}" data-side="Dr">{{ $dr > 0 ? $fmt($dr) : '—' }}</td>
            <td class="c-cr jnl-amt {{ $cr > 0 ? '' : 'is-zero is-empty' }}" data-side="Cr">{{ $cr > 0 ? $fmt($cr) : '—' }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr>
          <td>
            @if (round($debits, 2) === round($credits, 2))
              <span class="jnl-balanced"><i class="bx bx-check-circle"></i> Balanced</span>
            @else
              <span class="jnl-balanced jnl-unbalanced"><i class="bx bx-error-circle"></i> Out by {{ $fmt(abs($debits - $credits)) }}</span>
            @endif
          </td>
          <td class="c-dr jnl-amt" data-side="Dr">{{ $fmt($debits) }}</td>
          <td class="c-cr jnl-amt" data-side="Cr">{{ $fmt($credits) }}</td>
        </tr>
      </tfoot>
    </table>
  </section>
</div>

@if ($canReverse)
  <dialog class="jnl-dialog" id="jnl-reverse" aria-labelledby="jnl-reverse-title" @if ($openReverse) data-autoopen @endif>
    <form method="POST" action="{{ route('accounting.journal.reverse', $entry->id) }}">
      @csrf
      <div class="jnl-dialog-head">
        <h2 class="jnl-dialog-title" id="jnl-reverse-title">Reverse {{ $entry->entry_no }}</h2>
        <p class="jnl-dialog-sub">A new posted entry swaps every debit and credit, so the two cancel out. The original stays in the journal for the record.</p>
      </div>
      <div class="jnl-dialog-body">
        <div class="jnl-field">
          <label for="jnl-rev-date">Reversal date<span class="jnl-req">*</span></label>
          <input id="jnl-rev-date" type="date" name="reverse_date" class="jnl-input @error('reverse_date') is-invalid @enderror" value="{{ old('reverse_date', now()->toDateString()) }}" min="{{ $entry->entry_date?->toDateString() }}" required>
          @error('reverse_date')<div class="jnl-err">{{ $message }}</div>@enderror
        </div>
        <div class="jnl-field">
          <label for="jnl-rev-reason">Reason</label>
          <input id="jnl-rev-reason" type="text" name="reason" class="jnl-input @error('reason') is-invalid @enderror" value="{{ old('reason') }}" maxlength="150" placeholder="e.g. Posted to the wrong account">
          @error('reason')<div class="jnl-err">{{ $message }}</div>@enderror
          <div class="jnl-help">Shown on the reversing entry's description.</div>
        </div>
      </div>
      <div class="jnl-dialog-foot">
        <button type="button" class="jnl-btn" data-close>Cancel</button>
        <button type="submit" class="jnl-btn jnl-btn-primary"><i class="bx bx-undo"></i> Reverse entry</button>
      </div>
    </form>
  </dialog>
@endif
@endsection

@section('page-script')
<script>
  (function () {
    document.querySelectorAll('[data-open]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var d = document.getElementById(btn.dataset.open);
        if (d && d.showModal) d.showModal();
      });
    });
    document.querySelectorAll('.jnl-dialog').forEach(function (d) {
      d.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', function () { d.close(); }); });
      d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
      if (d.hasAttribute('data-autoopen') && d.showModal) d.showModal();
    });
    // sp-notify asks first (data-sp-confirm); this only runs once the user confirms.
    document.querySelectorAll('form[data-sp-confirm]').forEach(function (f) {
      f.addEventListener('submit', function () {
        f.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; });
      });
    });
  })();
</script>
@endsection
