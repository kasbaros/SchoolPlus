@extends('layouts/contentNavbarLayout')

@section('title', 'Ledger setup - Accounting')

@php
  $fmt = fn ($n) => number_format((float) $n, 0);
  $acctLabel = fn ($a) => $a->code . ' · ' . $a->name;
@endphp

@section('page-style')
  @include('content.accounting._journal-styles')
  <style>
    .gls { display: grid; gap: 1.25rem; }
    .gls-card { background: var(--jnl-surface); border: 1px solid var(--jnl-border); border-radius: 14px; box-shadow: var(--jnl-shadow); padding: 1.25rem 1.35rem; }
    .gls-card h2 { font-size: 1rem; font-weight: 700; color: var(--jnl-text); margin: 0 0 .25rem; }
    .gls-card > p.gls-sub { color: var(--jnl-text-3); font-size: .85rem; margin: 0 0 1rem; max-width: 62ch; }
    .gls-step { display: inline-grid; place-items: center; width: 1.5rem; height: 1.5rem; border-radius: 50%; background: var(--jnl-primary-soft); color: var(--jnl-primary); font-size: .78rem; font-weight: 700; margin-right: .45rem; }
    .gls-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: .85rem 1.25rem; }
    .gls-field label { display: block; font-size: .78rem; font-weight: 600; color: var(--jnl-text-2); margin-bottom: .3rem; }
    .gls-field small { display: block; color: var(--jnl-text-3); font-size: .74rem; margin-top: .25rem; }
    .gls-figs { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: .75rem; margin: .25rem 0 0; }
    .gls-fig { border: 1px solid var(--jnl-border); border-radius: 12px; padding: .8rem 1rem; background: var(--jnl-surface-2); }
    .gls-fig dt { font-size: .74rem; color: var(--jnl-text-3); font-weight: 600; text-transform: uppercase; letter-spacing: .05em; }
    .gls-fig dd { margin: .2rem 0 0; font-size: 1.2rem; font-weight: 700; color: var(--jnl-text); font-variant-numeric: tabular-nums; }
    .gls-fig dd small { display: block; font-size: .74rem; font-weight: 500; color: var(--jnl-text-3); }
    .gls-status { display: flex; align-items: center; gap: .75rem; padding: .85rem 1rem; border-radius: 12px; font-size: .88rem; }
    .gls-status.ok { background: var(--jnl-success-soft); color: var(--jnl-success); }
    .gls-status.warn { background: var(--jnl-warning-soft); color: var(--jnl-warning); }
    .gls-status.bad { background: var(--jnl-danger-soft); color: var(--jnl-danger); }
    .gls-status i { font-size: 1.35rem; }
    .gls-status b { color: inherit; }
    .gls-actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-top: 1rem; }
    .gls-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
    .gls-table th { text-align: left; font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; color: var(--jnl-text-3); padding: .5rem .6rem; border-bottom: 1px solid var(--jnl-border); }
    .gls-table td { padding: .55rem .6rem; border-bottom: 1px solid var(--jnl-border); color: var(--jnl-text-2); vertical-align: top; }
    .gls-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .gls-note { font-size: .8rem; color: var(--jnl-text-3); margin: .75rem 0 0; }
    .gls-meta { display: flex; flex-wrap: wrap; gap: .4rem 1.5rem; font-size: .85rem; color: var(--jnl-text-2); }
    .gls-meta b { color: var(--jnl-text); }
    .gls-busy { display: flex; gap: 1rem; align-items: flex-start; }
    .gls-spin { flex: none; width: 1.6rem; height: 1.6rem; margin-top: .15rem; border-radius: 50%; border: 3px solid var(--jnl-primary-soft); border-top-color: var(--jnl-primary); animation: gls-spin .9s linear infinite; }
    @keyframes gls-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .gls-spin { animation-duration: 3s; } }
  </style>
@endsection

@section('content')
<div class="jnl sp-page">
  <x-sp.page-header eyebrow="Accounting" title="Ledger setup"
    lede="Start the books on a date, and every term fee, payment, relief and aid award from then on posts to the ledger by itself." />


  @if ($notReady)
    <div class="gls-card"><h2>Not available yet</h2><p class="gls-sub mb-0">The ledger settings table has not been created. Ask whoever runs updates to run the latest migration.</p></div>
  @elseif (!$hasAccounts)
    <div class="gls-card">
      <h2>Set up the chart of accounts first</h2>
      <p class="gls-sub">Fees post into accounts such as “Student fees receivable” and “Fee income”. Install the standard chart, then come back here.</p>
      <a class="btn btn-primary" href="{{ route('accounting.chart-of-accounts') }}"><i class="bx bx-list-ul me-1"></i>Chart of accounts</a>
    </div>
  @else
    @include('content.accounting._help', [
      'id' => 'gl-setup',
      'title' => 'How fees reach the ledger',
      'intro' => 'Each fee line on a student’s statement becomes one journal entry, numbered FE-…, dated the same day and linked to that student. Billing raises <b class="dr">Student fees receivable</b> and <b class="cr">Fee income</b>; a payment moves money into cash, bank or SACCO and lowers what the student owes.',
      'terms' => [
        ['Start date', 'Lines dated on or after it post. Earlier history stays on the statements; its result arrives as one opening balance.'],
        ['Opening balances', 'What students owed (or were owed) on the start date, plus the cash and bank balances you enter. Any difference goes to the opening balance account.'],
        ['Not posted', 'Balances carried forward and earlier overpayments being applied are only restatements, so they never post. That keeps income from being counted twice.'],
        ['Needs review', 'A line of a kind the system does not recognise. It waits here rather than guessing an account.'],
      ],
      'open' => !$running,
    ])

    @if (!$running && \App\Jobs\GlLedgerJob::isRunning($job))
      @php $isStart = ($job['action'] ?? '') === 'start'; @endphp
      <section class="gls-card gls-busy" role="status" aria-live="polite">
        <div class="gls-spin" aria-hidden="true"></div>
        <div>
          <h2>{{ $isStart ? 'Starting the books…' : 'Working out the opening balances…' }}</h2>
          <p class="gls-sub mb-0">
            Every one of the {{ number_format($studentCount) }} students’ balances is being recalculated{{ $isStart ? ', then the opening entry and the fee lines are posted' : '' }}.
            This takes about {{ max(1, (int) ceil($studentCount / 300)) }} {{ \Illuminate\Support\Str::plural('minute', max(1, (int) ceil($studentCount / 300))) }}. You can leave this page; it refreshes itself.
          </p>
        </div>
      </section>
      <script>setTimeout(function () { window.location.reload(); }, 6000);</script>
    @elseif (!$running)
      <form method="POST" action="{{ route('accounting.gl-setup.start') }}" class="gls"
            data-sp-confirm="Student balances are brought up to date, the opening entry is posted, and every fee line from {{ \Carbon\Carbon::parse($start)->format('j M Y') }} is added to the ledger. The start date cannot be changed afterwards."
            data-sp-confirm-level="strong" data-sp-confirm-title="Start the books?" data-sp-confirm-button="Start the books">
        @csrf

        <section class="gls-card" aria-labelledby="glsDateH">
          <h2 id="glsDateH"><span class="gls-step">1</span>Choose the start date</h2>
          <p class="gls-sub">Usually the first day of a term. Fee lines from this date post one by one; everything before it arrives as an opening balance.</p>
          <div class="gls-grid">
            <div class="gls-field">
              <label for="glsStart">Books start on</label>
              <input id="glsStart" type="date" name="start_date" class="form-control" value="{{ old('start_date', $start) }}" required>
              <small>
                @foreach ($terms as $t)
                  <a href="{{ route('accounting.gl-setup', ['start' => \Carbon\Carbon::parse($t->start_date)->toDateString()]) }}">{{ $t->type }} {{ $t->academic_year }}</a>@if (!$loop->last) · @endif
                @endforeach
              </small>
            </div>
            <div class="gls-field d-flex align-items-end">
              <button type="button" class="btn btn-outline-secondary"
                      onclick="var f=document.getElementById('glsRecalc');f.start_date.value=document.getElementById('glsStart').value;f.submit();">
                <i class="bx bx-calculator me-1"></i>{{ $preview ? 'Work out again' : 'Work out the opening balances' }}
              </button>
            </div>
          </div>
        </section>

        <section class="gls-card" aria-labelledby="glsOpenH">
          <h2 id="glsOpenH"><span class="gls-step">2</span>Check the opening balances</h2>
          <p class="gls-sub">Worked back from today’s student balances, less everything that will post from {{ \Carbon\Carbon::parse($start)->format('j M Y') }}. Enter what was in each money account on that date.</p>
          @if (!$preview)
            <div class="gls-status warn"><i class="bx bx-calculator"></i><span><b>Not worked out yet for {{ \Carbon\Carbon::parse($start)->format('j M Y') }}.</b> Use “Work out the opening balances” above. It runs in the background and takes about {{ max(1, (int) ceil($studentCount / 300)) }} {{ \Illuminate\Support\Str::plural('minute', max(1, (int) ceil($studentCount / 300))) }}.</span></div>
          @else
          <p class="gls-note mt-0 mb-2">Worked out {{ \Carbon\Carbon::parse($preview['computed_at'])->diffForHumans() }}. Starting the books works them out again, so new payments are included.</p>
          <dl class="gls-figs">
            <div class="gls-fig"><dt>Owed by students</dt><dd>UGX {{ $fmt($preview['receivable']) }}<small>to Student fees receivable</small></dd></div>
            <div class="gls-fig"><dt>Students in credit</dt><dd>UGX {{ $fmt($preview['prepayments']) }}<small>to Student prepayments</small></dd></div>
          </dl>
          @if (!empty($preview['sponsors']))
            <table class="gls-table mt-3">
              <thead><tr><th>Sponsor money still held on the start date</th><th class="num">UGX</th></tr></thead>
              <tbody>
                @foreach ($preview['sponsors'] as $sp)
                  <tr><td>{{ $sp['name'] }}</td><td class="num">{{ $fmt($sp['held']) }}</td></tr>
                @endforeach
              </tbody>
            </table>
            <p class="gls-note">Paid in before the start date, less their aid already given to students. It goes to Sponsor funds held; the money itself is part of the bank balance you enter below.</p>
          @endif
          @if ($preview['stale'])
            <div class="gls-status warn mt-3"><i class="bx bx-refresh"></i><span><b>{{ $preview['stale'] }} {{ \Illuminate\Support\Str::plural('student', $preview['stale']) }}</b> have a stored balance that is behind their statement (UGX {{ $preview['stale_net'] >= 0 ? '+' : '−' }}{{ $fmt(abs($preview['stale_net'])) }} in total). The figures above use the corrected balances, and starting the books saves them.</span></div>
          @endif
          @if ($preview['review'])
            <div class="gls-status warn mt-3"><i class="bx bx-error"></i><span><b>{{ $preview['review'] }} {{ \Illuminate\Support\Str::plural('line', $preview['review']) }}</b> from this date are of a kind the system doesn’t recognise. They won’t post; their effect stays inside the opening balance. You’ll see them listed after starting.</span></div>
          @endif
          @endif
          <div class="gls-grid mt-3">
            @foreach ($cashAccounts as $a)
              <div class="gls-field">
                <label for="glsCash{{ $a->id }}">{{ $acctLabel($a) }}</label>
                <input id="glsCash{{ $a->id }}" type="number" step="any" name="cash[{{ $a->id }}]" class="form-control" value="{{ old('cash.' . $a->id) }}" placeholder="0">
                <small>Balance on the start date</small>
              </div>
            @endforeach
          </div>
        </section>

        <section class="gls-card" aria-labelledby="glsAccH">
          <h2 id="glsAccH"><span class="gls-step">3</span>Confirm the accounts</h2>
          <p class="gls-sub">Filled in from the standard chart. Change any that your school keeps differently.</p>
          @include('content.accounting._gl-accounts')
        </section>

        <div class="gls-actions">
          <button type="submit" class="btn btn-primary" @disabled(!$preview)><i class="bx bx-play-circle me-1"></i>Start the books</button>
          <span class="gls-note m-0">{{ $preview ? 'Runs in the background; this page shows when it is done.' : 'Work out the opening balances first.' }}</span>
        </div>
      </form>
      <form id="glsRecalc" method="POST" action="{{ route('accounting.gl-setup.preview') }}" hidden>@csrf<input type="hidden" name="start_date"></form>
    @else
      <div class="gls">
        <section class="gls-card" aria-labelledby="glsCheckH">
          <h2 id="glsCheckH">Do the books agree with the statements?</h2>
          <p class="gls-sub">Compares what the ledger says students owe with the total of every student’s balance.</p>
          @php $diff = abs($check['difference']); @endphp
          @if ($diff < 1 && !$check['pending'])
            <div class="gls-status ok"><i class="bx bx-check-circle"></i><span><b>They agree.</b> The ledger and the student balances both come to UGX {{ $fmt($check['students']) }}.</span></div>
          @elseif ($diff < 1)
            <div class="gls-status warn"><i class="bx bx-time-five"></i><span>They agree, but <b>{{ $check['pending'] }} {{ \Illuminate\Support\Str::plural('line', $check['pending']) }}</b> {{ $check['pending'] === 1 ? 'is' : 'are' }} waiting to post.</span></div>
          @else
            <div class="gls-status bad"><i class="bx bx-error-circle"></i><span><b>They differ by UGX {{ $fmt($diff) }}.</b> Ledger UGX {{ $fmt($check['ledger']) }}, student balances UGX {{ $fmt($check['students']) }}.{{ $check['pending'] ? ' ' . $check['pending'] . ' ' . \Illuminate\Support\Str::plural('line', $check['pending']) . ' still waiting may explain it.' : '' }}</span></div>
          @endif
          @if (!empty($check['sponsors']))
            <table class="gls-table mt-3">
              <thead><tr><th>Sponsor money held</th><th class="num">Ledger</th><th class="num">Aid records</th><th class="num">Difference</th></tr></thead>
              <tbody>
                @foreach ($check['sponsors'] as $sp)
                  <tr>
                    <td><a href="{{ route('financial-aid.sponsors.show', $sp['id']) }}">{{ $sp['name'] }}</a>@if ($sp['ledger'] < -0.5) <span class="text-danger small">· overspent</span>@endif</td>
                    <td class="num">{{ $fmt($sp['ledger']) }}</td>
                    <td class="num">{{ $fmt($sp['aid_module']) }}</td>
                    <td class="num {{ abs($sp['difference']) >= 1 ? 'text-danger fw-semibold' : '' }}">{{ abs($sp['difference']) >= 1 ? $fmt($sp['difference']) : '—' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          @endif
          <div class="gls-meta mt-3">
            <span>Books started <b>{{ $setting->start_date->format('j M Y') }}</b></span>
            <span><b>{{ number_format($autoCount) }}</b> fee entries posted</span>
            @if ($opening)<span>Opening entry <a href="{{ route('accounting.journal.show', $opening->id) }}"><b>{{ $opening->entry_no }}</b></a></span>@endif
            @if ($setting->last_swept_at)<span>Last catch-up {{ $setting->last_swept_at->diffForHumans() }}</span>@endif
          </div>
          @can('manage accounting')
            <form method="POST" action="{{ route('accounting.gl-setup.post-now') }}" class="gls-actions">
              @csrf
              <button class="btn btn-outline-primary" type="submit"><i class="bx bx-sync me-1"></i>Post anything waiting</button>
              <a class="btn btn-outline-secondary" href="{{ route('accounting.journal', ['source' => 'student_statement']) }}"><i class="bx bx-book-content me-1"></i>See fee entries</a>
            </form>
          @endcan
        </section>

        @if (count($review))
          <section class="gls-card" aria-labelledby="glsReviewH">
            <h2 id="glsReviewH">Lines that need a look</h2>
            <p class="gls-sub">These are on student statements but of a kind the system doesn’t recognise, so they haven’t posted. Tell your system administrator which kind each should be.</p>
            <div class="table-responsive">
              <table class="gls-table">
                <thead><tr><th>Date</th><th>Student</th><th>Reference</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
                <tbody>
                  @foreach ($review as $l)
                    <tr>
                      <td>{{ \Carbon\Carbon::parse($l->transaction_date)->format('j M Y') }}</td>
                      <td><a href="{{ route('students.statements', $l->student_id) }}">Statement</a></td>
                      <td>{{ $l->reference ?: '—' }}</td>
                      <td>{{ $l->description }}</td>
                      <td class="num">{{ $l->transaction_type === 'debit' ? $fmt($l->amount) : '' }}</td>
                      <td class="num">{{ $l->transaction_type === 'credit' ? $fmt($l->amount) : '' }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </section>
        @endif

        <section class="gls-card" aria-labelledby="glsAccH2">
          <h2 id="glsAccH2">Accounts fees post to</h2>
          <p class="gls-sub">Changes apply to fees posted from now on. Earlier entries keep their accounts.</p>
          @can('manage accounting')
            <form method="POST" action="{{ route('accounting.gl-setup.accounts') }}">
              @csrf @method('PUT')
              @include('content.accounting._gl-accounts')
              <div class="gls-actions"><button class="btn btn-primary" type="submit"><i class="bx bx-save me-1"></i>Save accounts</button></div>
            </form>
          @else
            @include('content.accounting._gl-accounts', ['readonly' => true])
          @endcan
        </section>
      </div>
    @endif
  @endif
</div>
@endsection
