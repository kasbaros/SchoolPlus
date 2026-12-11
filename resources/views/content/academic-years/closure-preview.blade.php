@php
  use Illuminate\Support\Str;

  $p = $preview;
  $s = $p['summary'] ?? [];
  $checks = collect($p['checks'] ?? []);
  $fails = $checks->where(1, 'fail')->count();
  $warns = $checks->where(1, 'warn')->count();
  $nextYear = $s['next_year'] ?? null;
  $money = fn ($n) => number_format((float) $n) . ' UGX';

  // Where each check can be put right. Shown on failed and warning rows only.
  $fixes = [
    'terms' => ['view terms', 'terms.index', 'Open Terms'],
    'ended' => ['view terms', 'terms.index', 'Open Terms'],
    'current' => ['view terms', 'terms.index', 'Open Terms'],
    'fees' => ['view fees', 'fees.index', 'Open Fees'],
    'moves' => ['promote students', 'promotions.index', 'Open Promotions'],
  ];
  $icons = ['pass' => 'bx-check', 'fail' => 'bx-x', 'warn' => 'bx-error', 'note' => 'bx-info-circle'];
  $stateWords = ['pass' => 'Passed', 'fail' => 'Must fix', 'warn' => 'Check', 'note' => 'Note'];
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Close Academic Year ' . $year)

@section('page-style')
<style>
  /* Close a year: checks first, figures second, the close form last. Tokens: --tk-* (glass.css). */
  .cy-verdict { display: flex; gap: .85rem; align-items: flex-start; padding: 1rem 1.25rem; margin-bottom: 1rem; border-radius: var(--tk-radius); border: 1px solid var(--tk-border); background: var(--tk-surface); }
  .cy-verdict .ico { flex: none; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; font-size: 1.25rem; }
  .cy-verdict h2 { margin: 0; font-size: 1rem; font-weight: 700; color: var(--tk-ink); }
  .cy-verdict p { margin: .2rem 0 0; color: var(--tk-ink-2); }
  .cy-verdict.ok .ico { background: var(--tk-ok-soft); color: var(--tk-ok); }
  .cy-verdict.no .ico { background: var(--tk-bad-soft); color: var(--tk-bad); }

  .cy-layout { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 1rem; align-items: start; }
  .cy-layout > .sp-stack { min-width: 0; }

  .cy-checks { list-style: none; margin: -1.1rem -1.25rem; padding: 0; }
  .cy-check { display: grid; grid-template-columns: 28px minmax(0, 1fr) auto; gap: .85rem; align-items: start; padding: .9rem 1.25rem; }
  .cy-check + .cy-check { border-top: 1px solid var(--tk-border); }
  .cy-dot { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; font-size: 1rem; margin-top: -.1rem; }
  .cy-check.pass .cy-dot { background: var(--tk-ok-soft); color: var(--tk-ok); }
  .cy-check.fail .cy-dot { background: var(--tk-bad-soft); color: var(--tk-bad); }
  .cy-check.warn .cy-dot { background: var(--tk-warn-soft); color: var(--tk-warn); }
  .cy-check.note .cy-dot { background: var(--tk-surface-2); color: var(--tk-ink-3); border: 1px solid var(--tk-border); }
  .cy-check h3 { margin: 0; font-size: .875rem; font-weight: 600; color: var(--tk-ink); line-height: 1.4; }
  .cy-check p { margin: .15rem 0 0; font-size: .8125rem; color: var(--tk-ink-2); line-height: 1.5; max-width: 62ch; }
  .cy-state { font-size: .6875rem; font-weight: 700; letter-spacing: .02em; margin-left: .4rem; }
  .cy-check.fail .cy-state { color: var(--tk-bad); }
  .cy-check.warn .cy-state { color: var(--tk-warn); }
  .cy-check.pass .cy-state, .cy-check.note .cy-state { display: none; }
  .cy-check .sp-button { margin-top: -.15rem; }
  .cy-check .sp-button .bx { font-size: 1rem; }

  .cy-figs { margin: 0; display: grid; gap: 0; }
  .cy-figs > div { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; padding: .55rem 0; }
  .cy-figs > div + div { border-top: 1px dashed var(--tk-border); }
  .cy-figs dt { font-weight: 500; color: var(--tk-ink-2); font-size: .8125rem; }
  .cy-figs dd { margin: 0; font-weight: 600; color: var(--tk-ink); font-variant-numeric: tabular-nums; text-align: right; }
  .cy-figs dd small { display: block; font-weight: 500; font-size: .75rem; color: var(--tk-ink-3); }
  .cy-figs .bad { color: var(--tk-bad); }
  .cy-figs-h { margin: 1rem 0 .1rem; font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .cy-figs-h:first-child { margin-top: 0; }

  .cy-does { list-style: disc; margin: 0 0 1rem; padding-left: 1.1rem; color: var(--tk-ink-2); display: grid; gap: .3rem; font-size: .8125rem; line-height: 1.5; }
  .cy-does strong { color: var(--tk-ink); }
  .cy-form { display: grid; gap: 1rem; }
  .cy-form .sp-check { height: auto; align-items: flex-start; white-space: normal; line-height: 1.45; color: var(--tk-ink); font-weight: 500; }
  .cy-form .sp-check input { margin-top: .15rem; flex: none; }
  .cy-form-foot { display: flex; justify-content: flex-end; gap: .5rem; flex-wrap: wrap; }
  .cy-count { font-size: .75rem; color: var(--tk-ink-3); text-align: right; margin: .25rem 0 0; font-variant-numeric: tabular-nums; }
  .cy-blocked { margin: 0; color: var(--tk-ink-2); font-size: .8125rem; line-height: 1.5; }

  .cy-page ::selection { background: var(--tk-primary-soft); color: var(--tk-ink); }
  .cy-page a:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  @media (max-width: 991.98px) { .cy-layout { grid-template-columns: minmax(0, 1fr); } }
  @media (max-width: 575.98px) {
    .cy-check { grid-template-columns: 28px minmax(0, 1fr); padding: .85rem 1rem; }
    .cy-check .sp-button { grid-column: 2; justify-self: start; margin-top: .2rem; }
    .cy-form-foot .sp-button { flex: 1 1 0; }
  }
</style>
@endsection

@section('content')
<div class="sp-page cy-page">
  <div class="container-xxl flex-grow-1 container-p-y">

    <a href="{{ route('academic-years.index') }}#year-{{ $year }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> Academic years</a>

    <x-sp.page-header title="Close {{ $year }}" lede="Go through the checks, look over the final figures, then close the year to save them.">
      <x-slot:actions>
        <a href="{{ route('academic-years.show', $year) }}" class="sp-button sp-quiet"><i class="bx bx-show" aria-hidden="true"></i> View {{ $year }}</a>
      </x-slot:actions>
    </x-sp.page-header>

    @if ($p['can_close'])
      <div class="cy-verdict ok" role="status">
        <span class="ico"><i class="bx bx-check" aria-hidden="true"></i></span>
        <div>
          <h2>{{ $year }} is ready to close</h2>
          <p>
            Nothing blocks it.
            @if ($warns) {{ $warns }} {{ Str::plural('item', $warns) }} below {{ $warns === 1 ? 'is' : 'are' }} worth a look first, but you can close without fixing {{ $warns === 1 ? 'it' : 'them' }}.@endif
          </p>
        </div>
      </div>
    @else
      <div class="cy-verdict no" role="status">
        <span class="ico"><i class="bx bx-x" aria-hidden="true"></i></span>
        <div>
          <h2>{{ $fails }} {{ Str::plural('thing', $fails) }} to fix before {{ $year }} can close</h2>
          <p>They are marked <strong>Must fix</strong> below, each with a link to where you fix it.</p>
        </div>
      </div>
    @endif

    <div class="cy-layout">
      <div class="sp-stack">
        <x-sp.box title="Checks" id="cyChecksH">
          <x-slot:actions><span class="sp-count">{{ $checks->where(1, 'pass')->count() }} of {{ $checks->whereIn(1, ['pass', 'fail', 'warn'])->count() }} passed</span></x-slot:actions>
          <ol class="cy-checks">
            @foreach ($checks->sortBy(fn ($c) => ['fail' => 0, 'warn' => 1, 'note' => 2, 'pass' => 3][$c[1]] ?? 4) as $c)
              @php [$key, $state, $title, $detail] = $c; $fix = $fixes[$key] ?? null; @endphp
              <li class="cy-check {{ $state }}">
                <span class="cy-dot"><i class="bx {{ $icons[$state] ?? 'bx-info-circle' }}" aria-hidden="true"></i></span>
                <div>
                  <h3>{{ $title }}<span class="cy-state"><span class="visually-hidden">: </span>{{ $stateWords[$state] ?? '' }}</span></h3>
                  <p>{{ $detail }}</p>
                </div>
                @if ($fix && in_array($state, ['fail', 'warn'], true) && \Illuminate\Support\Facades\Route::has($fix[1]))
                  @can($fix[0])
                    <a href="{{ route($fix[1]) }}" class="sp-button sp-quiet sp-sm">{{ $fix[2] }} <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
                  @endcan
                @endif
              </li>
            @endforeach
          </ol>
        </x-sp.box>

        <x-sp.box title="Close the year" id="cyCloseH">
          @if ($p['can_close'])
            <ul class="cy-does">
              <li>Marks {{ $year }} as <strong>closed</strong> and saves the figures on this page as its final record.</li>
              <li>Unpaid balances are not cleared; they stay with each student.</li>
              <li>The school's admins are notified. An admin can reopen the year later, giving a reason.</li>
            </ul>
            <form action="{{ route('academic-years.close', $year) }}" method="POST" id="closureForm" class="cy-form">
              @csrf
              <div class="sp-fld">
                <label for="notes">Notes <span class="opt">optional</span></label>
                <textarea class="sp-ctl" id="notes" name="notes" rows="3" maxlength="1000"
                          aria-describedby="notesHint notesCount"
                          placeholder="Anything to remember about this year, for example why balances were left open.">{{ old('notes') }}</textarea>
                <p class="sp-hint" id="notesHint">Saved with the closure record.</p>
                <p class="cy-count" id="notesCount" aria-live="polite"></p>
              </div>
              <label class="sp-check" for="confirmCheck">
                <input type="checkbox" name="confirm" id="confirmCheck" value="1" required>
                I have looked over the figures and want to close {{ $year }}.
              </label>
              <div class="cy-form-foot">
                <a href="{{ route('academic-years.index') }}#year-{{ $year }}" class="sp-button sp-quiet">Not now</a>
                <button type="submit" class="sp-button sp-go" id="submitBtn" disabled>
                  <i class="bx bx-lock-alt" aria-hidden="true"></i> Close {{ $year }}
                </button>
              </div>
            </form>
          @else
            <p class="cy-blocked">The close button appears here once nothing is marked <strong>Must fix</strong>. Come back to this page after fixing them; the checks run again each time it opens.</p>
          @endif
        </x-sp.box>
      </div>

      <x-sp.box title="Final figures" id="cyFigsH">
        <h3 class="cy-figs-h">Students</h3>
        <dl class="cy-figs">
          <div><dt>Billed in {{ $year }}</dt><dd>{{ number_format($s['total_students'] ?? 0) }}</dd></div>
        </dl>

        <h3 class="cy-figs-h">Fees</h3>
        <dl class="cy-figs">
          <div><dt>Expected</dt><dd>{{ $money($s['total_fees_expected'] ?? 0) }}</dd></div>
          <div><dt>Collected</dt><dd>{{ $money($s['total_fees_paid'] ?? 0) }}<small>{{ number_format($s['collection_rate'] ?? 0, 1) }}% of expected</small></dd></div>
          <div><dt>Unpaid</dt><dd class="{{ ($s['outstanding_balance'] ?? 0) > 0 ? 'bad' : '' }}">{{ $money($s['outstanding_balance'] ?? 0) }}</dd></div>
          @if (($s['excess_amount'] ?? 0) > 0)
            <div><dt>Overpaid</dt><dd>{{ $money($s['excess_amount']) }}</dd></div>
          @endif
        </dl>

        <h3 class="cy-figs-h">Moves into {{ $nextYear ?? 'next year' }}</h3>
        @if ($nextYear)
          <dl class="cy-figs">
            <div><dt>Promoted</dt><dd>{{ number_format($s['students_promoted'] ?? 0) }}</dd></div>
            <div><dt>Kept back</dt><dd>{{ number_format($s['students_retained'] ?? 0) }}</dd></div>
            <div><dt>Graduated</dt><dd>{{ number_format($s['students_graduated'] ?? 0) }}</dd></div>
          </dl>
        @else
          <p class="sp-muted">Next year has no terms yet, so no moves are recorded.</p>
        @endif
      </x-sp.box>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var check = document.getElementById('confirmCheck');
    var btn = document.getElementById('submitBtn');
    var form = document.getElementById('closureForm');
    if (check && btn) {
      var sync = function () { btn.disabled = !check.checked; };
      check.addEventListener('change', sync);
      sync();
      form.addEventListener('submit', function () { btn.disabled = true; });
    }

    var notes = document.getElementById('notes');
    var count = document.getElementById('notesCount');
    if (notes && count) {
      var update = function () {
        var n = notes.value.length;
        count.textContent = n > 800 ? (1000 - n) + ' characters left' : '';
      };
      notes.addEventListener('input', update);
      update();
    }
  });
</script>
@endsection
