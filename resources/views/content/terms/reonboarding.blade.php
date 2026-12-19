@php
  $fmt = fn ($n) => number_format((float) $n);
  $hasPlan = is_array($plan);
  $blocked = $hasPlan && count($plan['errors']) > 0;
  $moveRows = [];
  if ($hasPlan) {
    foreach ($plan['moves'] as $from => $tos) {
      foreach ($tos as $to => $n) {
        $moveRows[] = ['from' => $from, 'to' => $to, 'n' => $n];
      }
    }
  }
  $leavingByStatus = $hasPlan ? collect($plan['leaving'])->groupBy('status') : collect();
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Re-onboard school')

@section('page-style')
<style>
  .sp-page.rob-page { max-width: 1100px; }

  .rob-hero { position: relative; overflow: hidden; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 1rem 1.5rem; align-items: center; padding: 1.35rem 1.5rem; margin-bottom: 1rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .rob-hero::before { content: ""; position: absolute; inset: 0 auto 0 0; width: 4px; background: var(--tk-warn); }
  .rob-hero-ico { width: 44px; height: 44px; border-radius: 11px; display: grid; place-items: center; background: var(--tk-warn-soft); color: var(--tk-warn); font-size: 1.4rem; }
  .rob-hero h2 { margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--tk-ink); }
  .rob-hero p { margin: .25rem 0 0; color: var(--tk-ink-2); font-size: .875rem; line-height: 1.5; }
  .rob-missed { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .6rem; }
  .rob-fig { text-align: right; }
  .rob-fig b { display: block; font-size: 1.9rem; font-weight: 750; line-height: 1; letter-spacing: -.02em; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .rob-fig small { display: block; margin-top: .3rem; font-size: .75rem; color: var(--tk-ink-3); }

  .rob-steps { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
  .rob-step { display: flex; flex-direction: column; gap: .75rem; padding: 1.15rem 1.25rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .rob-step-head { display: flex; align-items: center; gap: .6rem; }
  .rob-num { width: 26px; height: 26px; flex-shrink: 0; border-radius: 50%; display: grid; place-items: center; font-size: .8125rem; font-weight: 700; background: var(--tk-primary-soft); color: var(--tk-primary-strong); }
  .rob-step h2 { margin: 0; font-size: .95rem; font-weight: 700; color: var(--tk-ink); }
  .rob-step p, .rob-step ul { margin: 0; font-size: .8125rem; line-height: 1.5; color: var(--tk-ink-2); }
  .rob-step ul { padding-left: 1.1rem; }
  .rob-step form { margin-top: auto; display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
  .rob-file { flex: 1 1 220px; min-width: 0; font-size: .8125rem; }
  .rob-err { margin: 0; font-size: .75rem; color: var(--tk-bad); width: 100%; }

  .rob-preview { scroll-margin-top: 1rem; }
  .rob-file-line { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; font-size: .8125rem; color: var(--tk-ink-2); }
  .rob-file-line i { color: var(--tk-ink-3); }
  .rob-file-line form { margin: 0; }
  .sp-stats.rob-stats { grid-template-columns: repeat(5, minmax(0, 1fr)); }

  .rob-notes { list-style: none; margin: 0; padding: 0; display: grid; gap: .4rem; }
  .rob-notes li { display: flex; gap: .5rem; padding: .6rem .75rem; border-radius: 9px; font-size: .8125rem; line-height: 1.45; }
  .rob-notes li i { font-size: 1.05rem; flex-shrink: 0; margin-top: .05rem; }
  .rob-notes.is-bad li { background: var(--tk-bad-soft); color: var(--tk-ink); }
  .rob-notes.is-bad li i { color: var(--tk-bad); }
  .rob-notes.is-warn li { background: var(--tk-warn-soft); color: var(--tk-ink); }
  .rob-notes.is-warn li i { color: var(--tk-warn); }

  .rob-two { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 1rem; align-items: start; }
  .rob-table { width: 100%; border-collapse: collapse; font-size: .8125rem; }
  .rob-table th { text-align: left; font-weight: 600; font-size: .75rem; color: var(--tk-ink-3); padding: .45rem .5rem; border-bottom: 1px solid var(--tk-border); }
  .rob-table td { padding: .45rem .5rem; border-bottom: 1px solid var(--tk-border); color: var(--tk-ink); }
  .rob-table tr:last-child td { border-bottom: 0; }
  .rob-table .num { text-align: right; font-variant-numeric: tabular-nums; }
  .rob-table .arrow { color: var(--tk-ink-3); width: 1.5rem; text-align: center; }
  .rob-table .muted { color: var(--tk-ink-3); }
  .rob-scroll { max-height: 340px; overflow: auto; }

  .rob-apply { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; padding: 1.1rem 1.25rem; margin-top: 1rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .rob-apply p { margin: 0; font-size: .8125rem; line-height: 1.5; color: var(--tk-ink-2); max-width: 62ch; }
  .rob-apply p strong { color: var(--tk-ink); }
  .sp-button.is-busy { pointer-events: none; opacity: .75; }

  .rob-running { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 1rem; align-items: start; padding: 1.25rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .rob-running h2 { margin: 0 0 .35rem; font-size: 1rem; font-weight: 600; color: var(--tk-ink); }
  .rob-running p { margin: 0 0 .5rem; font-size: .8125rem; line-height: 1.55; color: var(--tk-ink-2); max-width: 66ch; }
  .rob-running small { font-size: .75rem; color: var(--tk-ink-3); }
  .rob-spin { width: 1.5rem; height: 1.5rem; margin-top: .1rem; border-radius: 50%; border: 2px solid var(--tk-border); border-top-color: var(--tk-ink-2); animation: rob-spin .8s linear infinite; }
  @keyframes rob-spin { to { transform: rotate(360deg); } }
  @media (prefers-reduced-motion: reduce) { .rob-spin { animation-duration: 2.4s; } }

  @media (max-width: 991.98px) {
    .rob-steps, .rob-two { grid-template-columns: 1fr; }
    .sp-stats.rob-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }
  @media (max-width: 575.98px) {
    .rob-hero { grid-template-columns: auto minmax(0, 1fr); padding: 1.15rem; }
    .rob-fig { grid-column: 1 / -1; text-align: left; }
    .rob-apply .sp-button { width: 100%; justify-content: center; }
  }
</style>
@endsection

@section('content')
<div class="container-fluid">
<div class="sp-page rob-page">
  <x-sp.page-header eyebrow="Academic" title="Re-onboard school"
    lede="Bring the school back from a current class list, so nobody is billed from last year's classes and balances.">
    <x-slot:actions>
      <a href="{{ route('terms.index') }}" class="sp-button"><i class="bx bx-arrow-back" aria-hidden="true"></i> Terms</a>
    </x-slot:actions>
  </x-sp.page-header>

  @if (!$check)
    <x-sp.empty icon="bx-check-circle" title="{{ $school->name }} is up to date"
      text="The school has not missed a whole term, so it moves to the next term the usual way on the Terms page.">
      <a href="{{ route('terms.index') }}" class="sp-button sp-go">Go to Terms</a>
    </x-sp.empty>
  @else
    <section class="rob-hero" aria-label="Why re-onboarding">
      <div class="rob-hero-ico"><i class="bx bx-time-five" aria-hidden="true"></i></div>
      <div>
        <h2>{{ $school->name }} has been away since {{ $lastLabel }}</h2>
        <p>
          {{ $message }}
          @if ($resumeLabel)
            It comes back in <strong>{{ $resumeLabel }}</strong>.
          @endif
        </p>
        @if ($check['missed'])
          <div class="rob-missed" aria-label="Terms missed">
            @foreach ($check['missed'] as $label)
              <span class="sp-pill warn">{{ $label }}</span>
            @endforeach
          </div>
        @endif
      </div>
      <div class="rob-fig">
        <b>{{ $fmt($check['missed_count']) }}</b>
        <small>{{ $check['missed_count'] === 1 ? 'term' : 'terms' }} missed</small>
      </div>
    </section>

    @unless ($resumeLabel)
      <ul class="rob-notes is-warn" style="margin-bottom:1rem">
        <li><i class="bx bx-error" aria-hidden="true"></i>
          <span>There is no term after {{ $lastLabel }} yet. <a href="{{ route('terms.index', ['setup' => 1]) }}">Create the term the school comes back in</a> before importing the class list.</span></li>
      </ul>
    @endunless

    @if ($running)
    <section class="rob-running" role="status" aria-live="polite" data-rob-running>
      <span class="rob-spin" aria-hidden="true"></span>
      <div>
        <h2>Re-onboarding is running</h2>
        <p>Students are being moved and billed in the background. For a big school this takes a couple of minutes.
          Nothing changes until it finishes, and if it fails nothing is changed at all.
          This page checks again every few seconds; you can also leave and come back.</p>
        <small>Started {{ \Illuminate\Support\Carbon::parse($running['at'])->diffForHumans() }}</small>
      </div>
    </section>
    @else
    <div class="rob-steps">
      <section class="rob-step" aria-labelledby="robStep1">
        <div class="rob-step-head"><span class="rob-num">1</span><h2 id="robStep1">Download the class list</h2></div>
        <p>A workbook of every student on record in {{ $lastLabel }}, with a suggested status and class for {{ $resumeLabel ?? 'the next term' }}.</p>
        <ul>
          <li>Check each student's status and class. Orange cells need a decision.</li>
          <li>Fill in <strong>Balance now</strong> for students who are staying: the total they owe, <strong>including {{ $resumeLabel ?? 'the next term' }} fees</strong>. Write a credit as a negative number.</li>
          <li>Add students who joined since on the <strong>New students</strong> sheet.</li>
        </ul>
        <form method="POST" action="{{ route('terms.reonboarding.roster') }}">
          @csrf
          <button type="submit" class="sp-button sp-go"><i class="bx bx-download" aria-hidden="true"></i> Download class list</button>
        </form>
      </section>

      <section class="rob-step" aria-labelledby="robStep2">
        <div class="rob-step-head"><span class="rob-num">2</span><h2 id="robStep2">Upload it back</h2></div>
        <p>Upload the filled-in .xlsx. Nothing changes yet: you get a preview of every move, departure and balance to check first.</p>
        <form method="POST" action="{{ route('terms.reonboarding.preview') }}" enctype="multipart/form-data" data-rob-busy>
          @csrf
          <input type="file" name="class_list" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
            class="form-control rob-file @error('class_list') is-invalid @enderror" required aria-label="Filled-in class list">
          <button type="submit" class="sp-button sp-go"><i class="bx bx-upload" aria-hidden="true"></i> Preview import</button>
          @error('class_list')<p class="rob-err">{{ $message }}</p>@enderror
        </form>
      </section>
    </div>

    @if ($hasPlan)
      <section id="preview" class="rob-preview" aria-labelledby="robPreviewH">
        <x-sp.box title="Step 3 · Check the preview" id="robPreviewH">
          <x-slot:actions>
            <div class="rob-file-line">
              <i class="bx bx-file" aria-hidden="true"></i>
              <span>{{ $upload['name'] }} · uploaded {{ \Carbon\Carbon::parse($upload['at'])->diffForHumans() }}</span>
              <form method="POST" action="{{ route('terms.reonboarding.discard') }}">
                @csrf
                <button type="submit" class="sp-button sp-danger"><i class="bx bx-x" aria-hidden="true"></i> Discard</button>
              </form>
            </div>
          </x-slot:actions>

          <section class="sp-stats rob-stats" aria-label="Import summary">
            <x-sp.stat :value="$fmt(count($plan['staying']))" label="Staying" />
            <x-sp.stat :value="$fmt(count($plan['leaving']))" label="Left or completed" />
            <x-sp.stat :value="$fmt(count($plan['new']))" label="New students" />
            <x-sp.stat :value="$fmt($plan['totals']['owed'])" label="Owed, incl. term fees" />
            <x-sp.stat :value="$fmt($plan['totals']['carried'] ?? 0)" label="Carried from before" />
            <x-sp.stat :value="$fmt($plan['totals']['credit'])" label="Credit, opening" />
          </section>

          @if ($plan['errors'])
            <h3 class="h6 mb-2">Fix these in the file, then upload it again</h3>
            <ul class="rob-notes is-bad mb-3">
              @foreach ($plan['errors'] as $err)
                <li><i class="bx bx-x-circle" aria-hidden="true"></i><span>{{ $err }}</span></li>
              @endforeach
            </ul>
          @endif

          @if ($plan['warnings'])
            <h3 class="h6 mb-2">Worth a look</h3>
            <ul class="rob-notes is-warn mb-3">
              @foreach ($plan['warnings'] as $warn)
                <li><i class="bx bx-error" aria-hidden="true"></i><span>{{ $warn }}</span></li>
              @endforeach
            </ul>
          @endif

          <div class="rob-two">
            <div>
              <h3 class="h6 mb-2">Class moves</h3>
              @if ($moveRows)
                <div class="rob-scroll">
                  <table class="rob-table">
                    <thead><tr><th>From {{ $lastLabel }}</th><th></th><th>To {{ $resumeLabel }}</th><th class="num">Students</th></tr></thead>
                    <tbody>
                      @foreach ($moveRows as $m)
                        <tr><td>{{ $m['from'] }}</td><td class="arrow">→</td><td>{{ $m['to'] }}</td><td class="num">{{ $fmt($m['n']) }}</td></tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              @else
                <p class="text-muted small mb-0">No students staying.</p>
              @endif
            </div>
            <div>
              <h3 class="h6 mb-2">Leaving</h3>
              @if (count($plan['leaving']))
                <p class="small mb-2" style="color:var(--tk-ink-2)">
                  {{ $leavingByStatus->map(fn ($rows, $status) => $fmt($rows->count()) . ' ' . strtolower($status))->join(', ') }}.
                  They are marked as alumni; their records and payments stay.
                </p>
                <details>
                  <summary class="small" style="cursor:pointer">Show names</summary>
                  <div class="rob-scroll mt-2">
                    <table class="rob-table">
                      <thead><tr><th>Student</th><th>Status</th><th>Comment</th></tr></thead>
                      <tbody>
                        @foreach ($plan['leaving'] as $row)
                          <tr>
                            <td>{{ trim("{$row['student']->surname} {$row['student']->first_name}") }} <span class="muted">{{ $row['student']->student_code }}</span></td>
                            <td>{{ $row['status'] }}</td>
                            <td class="muted">{{ $row['comment'] ?: '—' }}</td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                </details>
              @else
                <p class="text-muted small mb-0">Nobody is leaving.</p>
              @endif
            </div>
          </div>
        </x-sp.box>

        <div class="rob-apply">
          @if ($blocked)
            <p><strong>Can't apply yet.</strong> Fix the {{ count($plan['errors']) === 1 ? 'error' : $fmt(count($plan['errors'])) . ' errors' }} above in the workbook and upload it again.</p>
            <button type="button" class="sp-button sp-go" disabled><i class="bx bx-check" aria-hidden="true"></i> Apply re-onboarding</button>
          @else
            <p>
              <strong>Applying makes {{ $resumeLabel }} the current term</strong>, moves {{ $fmt(count($plan['staying'])) }} students,
              marks {{ $fmt(count($plan['leaving'])) }} as left or completed, adds {{ $fmt(count($plan['new'])) }},
              @if ($plan['fee_source']) copies fee structures from {{ $plan['fee_source'] }}, @endif
              and bills everyone with their opening balance. It runs in the background for a minute or two, and it all happens at once, or not at all.
            </p>
            <form method="POST" action="{{ route('terms.reonboarding.apply') }}" data-rob-busy
              data-confirm="Re-onboard {{ $school->name }} into {{ $resumeLabel }}? This bills {{ $fmt(count($plan['staying']) + count($plan['new'])) }} students.">
              @csrf
              <button type="submit" class="sp-button sp-go"><i class="bx bx-check" aria-hidden="true"></i> Apply re-onboarding</button>
            </form>
          @endif
        </div>
      </section>
    @endif
    @endif
  @endif
</div>
</div>
@endsection

@section('page-script')
<script>
  document.querySelectorAll('form[data-rob-busy]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var msg = form.getAttribute('data-confirm');
      if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
      var btn = form.querySelector('button[type="submit"]');
      if (btn) { btn.classList.add('is-busy'); btn.setAttribute('aria-busy', 'true'); }
    });
  });
  if (document.querySelector('[data-rob-running]')) {
    setTimeout(function () { window.location.reload(); }, 5000);
  }
</script>
@endsection
