@extends('layouts/contentNavbarLayout')

@section('title', 'UNEB continuous assessment - Academics')

@section('content')
<style>
  .uc-classes { margin-bottom: 1rem; overflow-x: auto; scrollbar-width: none; }
  .uc-classes::-webkit-scrollbar { display: none; }
  .uc-classes .lvl { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; color: var(--tk-primary); }
  .uc-classes .n { font-size: .75rem; color: var(--tk-ink-3); font-weight: 500; }

  .uc-terms { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .5rem; margin-bottom: 1rem; }
  .uc-term { padding: .65rem .8rem; border: 1px solid var(--tk-border); border-radius: 10px; background: var(--tk-raised); }
  .uc-term b { display: block; font-size: .8125rem; color: var(--tk-ink); }
  .uc-term span { font-size: .75rem; color: var(--tk-ink-3); }
  .uc-term.is-future { background: var(--tk-surface-2); }
  .uc-term.is-unset { border-style: dashed; }
  @media (max-width: 767.98px) { .uc-terms { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

  .uc-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) auto; gap: .75rem; margin-bottom: 1rem; align-items: stretch; }
  .uc-stat { padding: .8rem 1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); }
  .uc-stat b { display: block; font-size: 1.35rem; font-weight: 700; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .uc-stat b small { font-size: .8rem; font-weight: 500; color: var(--tk-ink-3); }
  .uc-stat span { font-size: .75rem; color: var(--tk-ink-3); }
  .uc-stat.is-warn b { color: var(--tk-warn); }
  .uc-dl { display: flex; flex-direction: column; justify-content: center; gap: .35rem; padding: .8rem 1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); }
  .uc-dl .sp-hint { margin: 0; font-size: .75rem; max-width: 30ch; }
  @media (max-width: 991.98px) { .uc-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } .uc-dl { grid-column: 1 / -1; } }

  .uc-split { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 1rem; align-items: start; }
  @media (max-width: 1099.98px) { .uc-split { grid-template-columns: 1fr; } }
  .uc-table { width: 100%; font-size: .875rem; margin: 0; }
  .uc-table th, .uc-table td { padding: .55rem .9rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; }
  .uc-table thead th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); background: var(--tk-surface-2); }
  .uc-table tbody tr:last-child td { border-bottom: 0; }
  .uc-table .who strong { display: block; font-weight: 600; color: var(--tk-ink); }
  .uc-table .who span { font-size: .75rem; color: var(--tk-ink-3); }
  .uc-table .num { text-align: right; font-variant-numeric: tabular-nums; }
  .uc-wrap { overflow-x: auto; max-height: 640px; overflow-y: auto; }
  .uc-gaps { margin: 0; padding: 0; list-style: none; font-size: .8125rem; }
  .uc-gaps li { display: grid; gap: .1rem; padding: .55rem 1rem; border-bottom: 1px solid var(--tk-border); }
  .uc-gaps li:last-child { border-bottom: 0; }
  .uc-gaps strong { color: var(--tk-ink); font-weight: 600; }
  .uc-gaps span { color: var(--tk-ink-2); }
  .uc-gaps span.warn { color: var(--tk-warn); }
  .uc-table td.res .why { display: block; margin-top: .2rem; font-size: .75rem; color: var(--tk-ink-3); }
  .uc-results { margin-bottom: 1rem; padding: .85rem 1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); }
  .uc-results h2 { margin: 0 0 .5rem; font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .uc-results ul { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; margin: 0; padding: 0; list-style: none; }
  .uc-results li { display: inline-flex; align-items: center; gap: .4rem; font-size: .875rem; }
  .uc-results li b { font-variant-numeric: tabular-nums; color: var(--tk-ink); }
  .uc-results p { margin: .6rem 0 0; font-size: .75rem; color: var(--tk-ink-3); max-width: 90ch; }
  .uc-more { padding: .6rem 1rem; font-size: .75rem; color: var(--tk-ink-3); }
</style>

@php $levelShort = [13 => 'S3', 14 => 'S4']; @endphp

<div class="sp-page">
  <x-sp.page-header eyebrow="Academics · UCE" title="UNEB continuous assessment"
    lede="What goes to UNEB for each candidate: continuous assessment for every subject across S3 terms 1–3 and S4 terms 1–2, and the project achievement. UNEB doesn't grade a candidate with any of these missing.">
    <x-slot:actions>
      <a href="{{ route('projects.index', ['class' => $class?->id]) }}" class="sp-button sp-quiet"><i class="bx bx-bulb" aria-hidden="true"></i> Projects</a>
      <a href="{{ route('topic-scores.index') }}" class="sp-button sp-quiet"><i class="bx bx-list-check" aria-hidden="true"></i> Topic scores</a>
    </x-slot:actions>
  </x-sp.page-header>

  @if ($classes->isEmpty())
    <x-sp.empty icon="bx-buildings" title="No S3 or S4 classes yet" text="UNEB continuous assessment starts in S3. Add those classes first." />
  @else
    <div class="uc-classes">
      <nav class="sp-seg" aria-label="Pick a class">
        @foreach ($classes as $k)
          <a href="{{ route('uneb-ca.index', ['class' => $k->id]) }}" @if ($class && $class->id === $k->id) aria-current="page" @endif>
            <span class="lvl">{{ $levelShort[(int) $k->level] ?? '' }}</span>
            {{ trim(\Illuminate\Support\Str::after($k->display_name ?? $k->name, $k->level_name)) ?: ($k->display_name ?? $k->name) }}
            <span class="n">{{ $k->students_count }}</span>
          </a>
        @endforeach
      </nav>
    </div>

    @php
      $rows = collect($data['rows']);
      $ready = $rows->filter(fn($r) => $r['complete'] === count($r['subjects']) && $r['project']?->achievement !== null)->count();
      $subjectSlots = $rows->sum(fn($r) => count($r['subjects']));
      $subjectDone = $rows->sum('complete');
      $projectsDone = $rows->filter(fn($r) => $r['project']?->achievement !== null)->count();
    @endphp

    <ol class="uc-terms" aria-label="The five CA terms for this cohort">
      @foreach ($data['terms'] as $label => $t)
        <li class="uc-term {{ !$t['term'] ? 'is-unset' : (!$t['started'] ? 'is-future' : '') }}">
          <b>{{ $label }}</b>
          <span>{{ $t['name'] }}{{ !$t['term'] ? ' · not set up' : (!$t['started'] ? ' · not started' : '') }}</span>
        </li>
      @endforeach
    </ol>

    @if ($rows->isEmpty())
      <x-sp.empty icon="bx-user-x" :title="'No learners in ' . ($class->display_name ?? $class->name)" text="Add learners to this class first." />
    @else
      <div class="uc-stats">
        <div class="uc-stat {{ $ready < $rows->count() ? 'is-warn' : '' }}"><b>{{ $ready }}<small> / {{ $rows->count() }}</small></b><span>Candidates with nothing missing</span></div>
        <div class="uc-stat"><b>{{ $subjectDone }}<small> / {{ $subjectSlots }}</small></b><span>Subjects with CA for every term so far</span></div>
        <div class="uc-stat {{ $projectsDone < $rows->count() ? 'is-warn' : '' }}"><b>{{ $projectsDone }}<small> / {{ $rows->count() }}</small></b><span>Projects scored</span></div>
        <div class="uc-dl">
          <a class="sp-button sp-go" href="{{ route('uneb-ca.download', $class->id) }}"><i class="bx bx-download" aria-hidden="true"></i> Download workbook</a>
          <p class="sp-hint">One sheet per subject, plus projects and gaps. UNEB hasn't published its portal layout, so copy the figures across.</p>
        </div>
      </div>

      <section class="uc-results" aria-labelledby="ucResultsH">
        <h2 id="ucResultsH">Likely UCE result</h2>
        <ul>
          @foreach (\App\Services\exams\UceResultCheck::STATUSES as $key => $st)
            <li><span class="sp-pill {{ $st['pill'] }}">{{ $st['label'] }}</span> <b>{{ $data['resultCounts'][$key] ?? 0 }}</b></li>
          @endforeach
        </ul>
        <p>An early warning from the school's own marks, using UNEB's rules: Result 2 (not graded) when a compulsory subject, CA or the project is missing or there are fewer than 8 subjects; Result 3 when every subject is at E; Result 1 when at least one subject reaches D. UNEB's exam decides the real levels.</p>
      </section>

      <div class="uc-split">
        <x-sp.box title="Candidates" id="ucListH">
          <div class="uc-wrap">
            <table class="uc-table">
              <thead>
                <tr>
                  <th scope="col">Learner</th>
                  <th scope="col" class="num">CA complete</th>
                  <th scope="col" class="num">Project</th>
                  <th scope="col">Likely result</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($rows as $r)
                  @php
                    $n = count($r['subjects']);
                    $pOk = $r['project']?->achievement !== null;
                    $ok = $r['complete'] === $n && $pOk;
                  @endphp
                  <tr>
                    <td class="who"><strong>{{ $r['name'] }}</strong><span>{{ $r['student']->student_code }}{{ $r['student']->LIN ? ' · LIN ' . $r['student']->LIN : ' · no LIN' }}</span></td>
                    <td class="num">{{ $r['complete'] }} of {{ $n }}</td>
                    <td class="num">{{ $pOk ? rtrim(rtrim(number_format($r['project']->achievement, 1), '0'), '.') . '%' : '—' }}</td>
                    <td class="res">
                      <span class="sp-pill {{ $r['check']['pill'] }}">{{ $r['check']['label'] }}</span>
                      @if ($r['check']['reasons'])<span class="why">{{ $r['check']['reasons'][0] }}{{ count($r['check']['reasons']) > 1 ? ' +' . (count($r['check']['reasons']) - 1) . ' more' : '' }}</span>
                      @elseif ($r['check']['levels'])<span class="why">{{ collect($r['check']['levels'])->countBy()->sortKeys()->map(fn($n, $g) => $n . "×" . $g)->implode(' · ') }}</span>@endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </x-sp.box>

        @php $withGaps = $rows->filter(fn($r) => $r['gapSummary'] || $r['check']['warnings']); @endphp
        <x-sp.box :title="'To sort out · ' . $withGaps->count() . ' ' . str('candidate')->plural($withGaps->count())" id="ucGapsH">
          @if ($withGaps->isEmpty())
            <p class="uc-more">Nothing missing so far.</p>
          @else
            <div class="uc-wrap">
              <ul class="uc-gaps">
                @foreach ($withGaps as $r)
                  <li><strong>{{ $r['name'] }}</strong>@foreach ($r['gapSummary'] as $line)<span>{{ $line }}</span>@endforeach @foreach ($r['check']['warnings'] as $line)<span class="warn">{{ $line }}</span>@endforeach</li>
                @endforeach
              </ul>
            </div>
            <div class="uc-more">Every gap, subject by subject, is on the workbook's Gaps sheet.</div>
          @endif
        </x-sp.box>
      </div>
    @endif
  @endif
</div>
@endsection
