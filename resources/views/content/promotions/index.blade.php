@extends('layouts/contentNavbarLayout')

@section('title', 'Year-end promotion - Students')

@section('content')
@include('content.promotions._style')

@php
  $open = $window['open'];
  $toYear = $window['to_year'];
  $term = $window['term'];
  $inPlan = $classes->sum(fn($c) => (int) ($counts[$c->id] ?? 0));
  $graduating = $classes->filter(fn($c) => ($plan[$c->id] ?? null) === 'graduate')->sum(fn($c) => (int) ($counts[$c->id] ?? 0));
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Students" title="Year-end promotion"
    lede="Move the whole school up a class for the new year in one go. Choose where each class goes, check the students, then run it. The latest run can be undone.">
  </x-sp.page-header>

  <ol class="pr-steps" aria-label="Steps">
    <li aria-current="step"><span class="dot">1</span> Plan the classes</li>
    <li><span class="dot">2</span> Review students</li>
    <li><span class="dot">3</span> Confirm and run</li>
  </ol>

  @if (!$open)
    <div class="sp-note" role="note"><i class="bx bx-lock-alt" aria-hidden="true"></i>
      <div><strong>Promotion is closed right now</strong><p>{{ $window['reason'] }} You can still look at the plan and past runs.</p></div>
    </div>
  @else
    <div class="sp-note" role="note"><i class="bx bx-calendar-check" aria-hidden="true"></i>
      <div><strong>Promotion to {{ $toYear }} is open</strong>
        <p>{{ $term->type }} {{ $window['from_year'] }} ends on {{ \Carbon\Carbon::parse($term->end_date)->format('j M Y') }}. Students move class as soon as you run it, so new-term fees and subjects follow their new class.</p></div>
    </div>
  @endif

  <section class="sp-stats" aria-label="Summary">
    <x-sp.stat :value="number_format($inPlan)" label="Current students" />
    <x-sp.stat :value="$classes->count()" label="Classes" />
    <x-sp.stat :value="number_format($graduating)" label="Set to graduate" />
    <x-sp.stat :value="number_format($doneTotal)" :label="'Already moved for ' . ($toYear ?? 'next year')" />
  </section>

  <x-sp.box title="Where each class goes" id="prPlanH">
    @if ($classes->isEmpty())
      <x-sp.empty icon="bx-chalkboard" title="No classes yet" text="Add classes first, then come back to plan the promotion." />
    @else
      <form method="POST" action="{{ route('promotions.review') }}" id="prPlan">
        @csrf
        <div class="table-responsive">
          <table class="pr-map">
            <thead><tr><th scope="col">This year</th><th aria-hidden="true"></th><th scope="col">Next year</th><th scope="col" class="num">Students</th></tr></thead>
            <tbody>
              @foreach ($classes as $class)
                @php
                  $n = (int) ($counts[$class->id] ?? 0);
                  $done = (int) ($doneByClass[$class->id] ?? 0);
                  $default = $plan[$class->id] ?? 'skip';
                  $higher = $classes->filter(fn($c) => (int) $c->level > (int) $class->level);
                @endphp
                <tr>
                  <td><span class="cls">{{ $class->display_name }}</span>
                    @if ($done)<span class="sub">{{ $done }} already moved</span>@endif
                  </td>
                  <td class="arrow" aria-hidden="true"><i class="bx bx-right-arrow-alt"></i></td>
                  <td class="pick">
                    <label class="visually-hidden" for="pr-to-{{ $class->id }}">Next year for {{ $class->display_name }}</label>
                    <select class="sp-ctl" name="plan[{{ $class->id }}]" id="pr-to-{{ $class->id }}" @disabled(!$open)>
                      @foreach ($higher as $c)
                        <option value="{{ $c->id }}" @selected((string) $default === (string) $c->id)>{{ $c->display_name }}</option>
                      @endforeach
                      <option value="graduate" @selected($default === 'graduate')>Graduate (leaves school)</option>
                      <option value="skip">Leave out this time</option>
                    </select>
                  </td>
                  <td class="num">{{ number_format($n) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="pr-foot">
          <p>Classes only move up a level. Next you can keep any student back or leave them out.</p>
          <button type="submit" class="sp-button sp-go" @disabled(!$open)>Review students <i class="bx bx-right-arrow-alt"></i></button>
        </div>
      </form>
    @endif
  </x-sp.box>

  <x-sp.box title="Past runs" id="prRunsH">
    @if ($runs->isEmpty())
      <x-sp.empty icon="bx-history" title="No runs yet" text="Each promotion you run shows here, and the latest one can be undone." />
    @else
      <div class="table-responsive">
        <table class="pr-runs">
          <thead><tr>
            <th scope="col">Run</th><th scope="col" class="num">Promoted</th><th scope="col" class="num">Repeating</th><th scope="col" class="num">Graduated</th><th scope="col" class="hide-sm">By</th><th scope="col">Status</th>
          </tr></thead>
          <tbody>
            @foreach ($runs as $r)
              <tr>
                <td><a class="row-link" href="{{ route('promotions.runs.show', $r->id) }}">{{ $r->from_year }} → {{ $r->to_year }}</a>
                  <div><small class="text-muted">{{ $r->created_at->format('j M Y, H:i') }}</small></div></td>
                <td class="num">{{ number_format($r->promoted_count) }}</td>
                <td class="num">{{ number_format($r->retained_count) }}</td>
                <td class="num">{{ number_format($r->graduated_count) }}</td>
                <td class="hide-sm">{{ $r->runner->name ?? '—' }}</td>
                <td>
                  @if ($r->undone_at)<span class="sp-pill off">Undone</span>
                  @elseif ($undoable && $undoable->id === $r->id)<span class="sp-pill on">Latest</span>
                  @else<span class="sp-pill info">Done</span>@endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </x-sp.box>
</div>

<script>
  document.querySelectorAll('#prPlan select').forEach(function (sel) {
    var sync = function () { sel.closest('tr').classList.toggle('is-skip', sel.value === 'skip'); };
    sel.addEventListener('change', sync); sync();
  });
</script>
@endsection
