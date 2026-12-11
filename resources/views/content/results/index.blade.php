@extends('layouts/contentNavbarLayout')

@section('title', 'Results - Academics')

@section('content')
<style>
  .rb-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; margin-bottom: 1rem; }
  .rb-bar .sp-ctl { min-width: 200px; }
  .rb-bar label { display: block; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); margin-bottom: .25rem; }
  /* Exam picker: one card per exam in the term, wrapping, the chosen one unmistakable. */
  .rb-sec { margin: 0 0 .4rem; font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .rb-pick { list-style: none; margin: 0 0 1rem; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: .6rem; }
  .rb-pick a { display: grid; grid-template-columns: auto 1fr; gap: .15rem .6rem; align-items: center; padding: .65rem .8rem; border: 1px solid var(--tk-border);
    border-radius: 10px; background: var(--tk-surface); color: var(--tk-ink); text-decoration: none; transition: border-color 160ms ease, background-color 160ms ease; }
  .rb-pick a:hover { border-color: var(--tk-ink-3); }
  .rb-pick a:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .rb-pick i { grid-row: span 2; font-size: 1.25rem; width: 2.1rem; height: 2.1rem; display: grid; place-items: center; border-radius: 8px;
    background: var(--tk-surface-2); color: var(--tk-ink-2); }
  .rb-pick b { font-weight: 700; font-size: .9375rem; line-height: 1.2; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .rb-pick small { color: var(--tk-ink-3); font-size: .75rem; line-height: 1.25; }
  .rb-pick .bar { grid-column: 1 / -1; height: 4px; border-radius: 999px; background: var(--tk-surface-2); overflow: hidden; margin-top: .35rem; }
  .rb-pick .bar span { display: block; height: 100%; background: var(--tk-ok); }
  .rb-pick .is-ca i { background: var(--tk-primary-soft); color: var(--tk-primary); }
  .rb-pick .is-exam i { background: var(--tk-warn-soft); color: var(--tk-warn); }
  .rb-pick a[aria-current="page"] { border-color: var(--tk-primary); box-shadow: inset 0 0 0 1px var(--tk-primary); background: var(--tk-primary-soft); }
  .rb-pick a[aria-current="page"] b { color: var(--tk-primary); }

  /* What you're entering marks for */
  .rb-now { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; margin: 0 0 1rem; padding: .85rem 1rem; border-radius: 10px;
    background: var(--tk-surface); border: 1px solid var(--tk-border); border-left: 4px solid var(--tk-primary); }
  .rb-now.is-exam { border-left-color: var(--tk-warn); }
  .rb-now .k { display: block; font-size: .6875rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--tk-ink-3); }
  .rb-now h2 { margin: 0; font-size: 1.25rem; font-weight: 700; color: var(--tk-ink); }
  .rb-now h2 span { font-weight: 500; color: var(--tk-ink-2); font-size: 1rem; }
  .rb-now .rb-meta { margin: 0; flex: 1 1 100%; }
  @media (max-width: 767.98px) {
    .rb-bar form, .rb-bar .sp-ctl { width: 100%; flex: 1 1 100%; }
    .rb-pick { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .rb-pick a { grid-template-columns: 1fr; padding: .6rem .7rem; }
    .rb-pick i { display: none; }
    .rb-pick b { white-space: normal; }
    .rb-board .cls { min-width: 104px; padding: .45rem .6rem; }
  }

  .rb-meta { display: flex; flex-wrap: wrap; gap: .4rem 1rem; align-items: center; font-size: .8125rem; color: var(--tk-ink-2); margin: -.25rem 0 1rem; }
  .rb-meta i { color: var(--tk-ink-3); margin-right: .2rem; }

  .rb-stat-bar { height: 6px; border-radius: 999px; background: var(--tk-surface-2); overflow: hidden; margin-top: .45rem; }
  .rb-stat-bar span { display: block; height: 100%; background: var(--tk-ok); border-radius: 999px; }

  /* The board needs the width: the side column sits beside it only on wide screens. */
  .rb-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 1rem; align-items: start; }
  @media (max-width: 1599.98px) {
    .rb-grid { grid-template-columns: 1fr; }
    .rb-side { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; align-items: start; }
    .rb-side .rb-more { margin-top: 0; }
    .rb-side .rb-help { grid-column: 1 / -1; margin-top: 0; }
  }
  @media (max-width: 767.98px) { .rb-side { grid-template-columns: 1fr; } }

  /* The board */
  .rb-wrap { overflow: auto; max-height: 72vh; }
  .rb-board { border-collapse: separate; border-spacing: 0; font-size: .8125rem; min-width: 100%; }
  .rb-board th, .rb-board td { padding: .35rem; border-bottom: 1px solid var(--tk-border); text-align: center; white-space: nowrap; }
  .rb-board thead th { position: sticky; top: 0; z-index: 2; background: var(--tk-surface-2); font-size: .6875rem; font-weight: 700; letter-spacing: .03em; color: var(--tk-ink-3); padding: .55rem .35rem; }
  .rb-board .cls { position: sticky; left: 0; z-index: 1; background: var(--tk-surface); text-align: left; padding: .5rem .9rem; min-width: 150px; border-right: 1px solid var(--tk-border); }
  .rb-board thead .cls { z-index: 3; background: var(--tk-surface-2); }
  .rb-board .cls strong { display: block; font-weight: 700; color: var(--tk-ink); font-size: .875rem; }
  .rb-board .cls span { font-size: .75rem; color: var(--tk-ink-3); }
  .rb-board tbody tr:last-child td, .rb-board tbody tr:last-child th { border-bottom: 0; }
  .rb-board tr.is-focus .cls { box-shadow: inset 3px 0 0 var(--tk-primary); }

  .rb-cell { display: grid; place-items: center; width: 56px; height: 38px; border-radius: 8px; font-size: .75rem; font-weight: 600; font-variant-numeric: tabular-nums; text-decoration: none; border: 1px solid var(--tk-border); color: var(--tk-ink-2); background: var(--tk-surface); transition: transform 140ms cubic-bezier(.23, 1, .32, 1), border-color 140ms ease; position: relative; overflow: hidden; }
  .rb-cell:hover { border-color: var(--tk-primary); color: var(--tk-ink); }
  .rb-cell:active { transform: scale(.96); }
  .rb-cell:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .rb-cell .fill { position: absolute; left: 0; bottom: 0; height: 3px; background: var(--tk-warn); }
  .rb-cell.part { background: var(--tk-warn-soft); color: var(--tk-warn); border-color: transparent; }
  .rb-cell.done { background: var(--tk-ok-soft); color: var(--tk-ok); border-color: transparent; }
  .rb-cell.none { color: var(--tk-ink-3); border-style: dashed; }
  .rb-cell.na { border: 0; background: none; color: var(--tk-ink-3); cursor: default; }
  .rb-cell b { font-weight: 700; }

  .rb-pct { min-width: 96px; text-align: right !important; padding-right: .9rem !important; }
  .rb-pct strong { display: block; font-size: .875rem; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .rb-pct span { font-size: .6875rem; color: var(--tk-ink-3); }
  .rb-acts { text-align: left !important; padding-right: .9rem !important; }
  .rb-acts a { font-size: .75rem; font-weight: 600; color: var(--tk-primary); text-decoration: none; margin-right: .6rem; }
  .rb-acts a:hover { text-decoration: underline; }

  .rb-legend { display: flex; flex-wrap: wrap; gap: .4rem 1rem; padding: .7rem 1rem; border-top: 1px solid var(--tk-border); font-size: .75rem; color: var(--tk-ink-3); }
  .rb-legend span { display: inline-flex; align-items: center; gap: .35rem; }
  .rb-legend i { width: 14px; height: 10px; border-radius: 3px; display: inline-block; border: 1px solid var(--tk-border); }
  .rb-legend .k-done { background: var(--tk-ok-soft); border-color: transparent; }
  .rb-legend .k-part { background: var(--tk-warn-soft); border-color: transparent; }
  .rb-legend .k-none { border-style: dashed; }

  /* To do */
  .rb-todo { list-style: none; margin: 0; padding: 0; }
  .rb-todo li { padding: .75rem 1rem; border-bottom: 1px solid var(--tk-border); }
  .rb-todo li:last-child { border-bottom: 0; }
  .rb-todo .top { display: flex; justify-content: space-between; gap: .5rem; align-items: baseline; }
  .rb-todo strong { color: var(--tk-ink); font-weight: 700; }
  .rb-todo .left { font-size: .75rem; color: var(--tk-warn); font-weight: 600; white-space: nowrap; }
  .rb-todo p { margin: .2rem 0 .4rem; font-size: .8125rem; color: var(--tk-ink-2); }
  .rb-todo a { font-size: .8125rem; font-weight: 600; color: var(--tk-primary); text-decoration: none; }
  .rb-todo a:hover { text-decoration: underline; }
  .rb-alldone { padding: 1rem; font-size: .875rem; color: var(--tk-ink-2); }
  .rb-alldone strong { display: block; color: var(--tk-ok); margin-bottom: .25rem; }

  .rb-more { margin-top: 1rem; }
  .rb-more ul { list-style: none; margin: 0; padding: 0; }
  .rb-more li a { display: flex; gap: .65rem; align-items: flex-start; padding: .7rem 1rem; border-bottom: 1px solid var(--tk-border); text-decoration: none; color: var(--tk-ink); }
  .rb-more li:last-child a { border-bottom: 0; }
  .rb-more li a:hover { background: var(--tk-surface-2); }
  .rb-more i { font-size: 1.1rem; color: var(--tk-primary); margin-top: .1rem; }
  .rb-more b { display: block; font-size: .8125rem; font-weight: 600; }
  .rb-more span { font-size: .75rem; color: var(--tk-ink-3); }

  .rb-help { margin-top: 1rem; font-size: .8125rem; color: var(--tk-ink-2); }
  .rb-help summary { cursor: pointer; font-weight: 600; color: var(--tk-ink-2); }
  .rb-help ol { margin: .5rem 0 0; padding-left: 1.2rem; }
  .rb-help li { margin-bottom: .25rem; }
</style>

@php
  $termLabel = fn($t) => trim($t->type . ' ' . $t->academic_year);
  $typeLabel = fn($e) => \App\Models\Exam::TYPES[$e->type] ?? \Illuminate\Support\Str::headline((string) $e->type);
  $num = fn($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
  // "20% · scores 0.9–3" / "80% · out of 20" / "out of 100"
  $howMarked = function ($e) use ($num) {
    $isAct = \App\Services\exams\AssessmentRules::isActivity($e->education_level, $e->type);
    $share = $e->education_level === 'o_level' ? \App\Services\exams\AssessmentRules::oLevelShare($e->type) : null;
    return trim(($share ? $num($share) . '% · ' : '') . ($isAct ? 'scores 0.9–3' : 'out of ' . $num($e->max_score)));
  };
  $partOf = fn($e) => $e->education_level === 'o_level' ? \App\Services\exams\AssessmentRules::part($e->type) : null;
  $statusPill = ['draft' => 'off', 'scheduled' => 'off', 'ongoing' => 'warn', 'in_progress' => 'warn', 'marking' => 'warn', 'completed' => 'on', 'published' => 'on', 'results_released' => 'on'];
  $entry = fn($classId, $subjectId) => route('results.marks-entry', ['exam_id' => $exam->id, 'class_id' => $classId, 'subject_id' => $subjectId]);
  $pct = $board && $board['expected'] ? (int) floor($board['entered'] / $board['expected'] * 100) : 0;
  $pctText = $pct === 0 && $board && $board['entered'] > 0 ? 'Under 1%' : $pct . '%';
  $names = $board ? $board['subjects']->keyBy('id') : collect();
  $hasOLevel = $board && collect($board['classes'])->contains(fn($r) => $r['class']->level >= 11 && $r['class']->level <= 14);
  $hasUce = $board && collect($board['classes'])->contains(fn($r) => in_array((int) $r['class']->level, [13, 14], true));
  $classesDone = $board ? collect($board['classes'])->filter(fn($r) => $r['expected'] > 0 && $r['entered'] >= $r['expected'])->count() : 0;
@endphp

<div class="sp-page">
  <x-sp.page-header eyebrow="Academics" title="Results"
    lede="How far marks entry has got in every class and subject. Pick a square to enter or check its marks.">
    <x-slot:actions>
      @can('view exams')
        <a href="{{ route('exams.index') }}" class="sp-button sp-quiet"><i class="bx bx-calendar" aria-hidden="true"></i> Manage exams</a>
      @endcan
    </x-slot:actions>
  </x-sp.page-header>

  @if (session('error'))
    <div class="sp-note is-warn" role="alert" style="margin-bottom: 1rem;">{{ session('error') }}</div>
  @endif
  @if (session('success'))
    <div class="sp-note" role="status" style="margin-bottom: 1rem;">{{ session('success') }}</div>
  @endif

  @if ($terms->isEmpty())
    <x-sp.empty icon="bx-calendar-x" title="No terms yet" text="Results are entered per term. Set up the school's terms first." />
  @else
    <div class="rb-bar">
      <form method="GET" action="{{ route('results.index') }}">
        <label for="rbTerm">Term</label>
        <select id="rbTerm" name="term" class="sp-ctl form-select" onchange="this.form.submit()">
          @foreach ($terms as $t)
            <option value="{{ $t->id }}" @selected($term && $term->id === $t->id)>{{ $termLabel($t) }}{{ $t->is_current ? ' (current)' : '' }}</option>
          @endforeach
        </select>
      </form>
    </div>

    @if ($exams->isNotEmpty())
      @php
        $secOrder = ['nursery', 'primary', 'o_level', 'a_level', 'all'];
        $examSections = $exams->groupBy(fn($e) => $e->education_level ?: 'all')->sortBy(fn($l, $k) => array_search($k, $secOrder));
      @endphp
      <nav aria-label="Pick an exam or assessment">
        @foreach ($examSections as $secKey => $secExams)
        @if ($examSections->count() > 1)
          <h2 class="rb-sec" id="rbSec{{ $secKey }}">{{ \App\Models\Subject::EDUCATION_LEVELS[$secKey] ?? $secKey }}</h2>
        @endif
        <ul class="rb-pick" @if ($examSections->count() > 1) aria-labelledby="rbSec{{ $secKey }}" @endif>
          @foreach ($secExams as $e)
            <li class="{{ $partOf($e) === 'ca' ? 'is-ca' : ($partOf($e) === 'exam' ? 'is-exam' : '') }}">
              <a href="{{ route('results.index', ['term' => $term->id, 'exam' => $e->id]) }}" @if ($exam && $exam->id === $e->id) aria-current="page" @endif>
                <i class="bx {{ \App\Services\exams\AssessmentRules::icon($e->type) }}" aria-hidden="true"></i>
                <b>{{ $e->name }}</b>
                @php
                  $wc = $windows[$e->id]['code'] ?? 'open';
                  $lockNote = ['closed' => ' · closed for marks', 'released' => ' · results released', 'not_started' => ' · opens ' . ($e->start_date?->format('j M') ?? 'later')][$wc] ?? '';
                @endphp
                <small>{{ $typeLabel($e) }} · {{ $howMarked($e) }} · {{ $progress[$e->id] ?? 0 }}% in{{ $lockNote }}</small>
                <span class="bar" aria-hidden="true"><span style="width: {{ $progress[$e->id] ?? 0 }}%"></span></span>
              </a>
            </li>
          @endforeach
        </ul>
        @endforeach
      </nav>
    @endif

    @if (!$exam)
      <x-sp.empty icon="bx-calendar-plus" :title="'No exams in ' . $termLabel($term)" text="Create an exam for this term, choose its classes and subjects, and its marks board appears here.">
        @php $other = $terms->first(fn($t) => $t->id !== $term->id && $t->start_date <= $term->start_date); @endphp
        @if ($other)
          <a href="{{ route('results.index', ['term' => $other->id]) }}" class="sp-button sp-quiet">See {{ $termLabel($other) }}</a>
        @endif
        @can('view exams')
          <a href="{{ route('exams.index') }}" class="sp-button sp-go">Go to exams</a>
        @endcan
      </x-sp.empty>
    @elseif (empty($board['classes']) || $board['subjects']->isEmpty())
      <x-sp.empty icon="bx-grid-alt" :title="$exam->name . ' has no ' . (empty($board['classes']) ? 'classes' : 'subjects') . ' yet'" text="Add the classes and subjects that sit this exam, then come back to enter marks.">
        @can('view exams')
          <a href="{{ route('exams.index') }}" class="sp-button sp-go">Open exams</a>
        @endcan
      </x-sp.empty>
    @else
      <div class="rb-now {{ $partOf($exam) === 'exam' ? 'is-exam' : '' }}">
        <div>
          <span class="k">{{ ['closed' => 'Marks for (closed)', 'released' => 'Marks for (results released)', 'not_started' => 'Marks for (not open yet)'][$windows[$exam->id]['code'] ?? ''] ?? 'Entering marks for' }}</span>
          <h2>{{ $exam->name }} <span>· {{ $typeLabel($exam) }}</span></h2>
        </div>
      @if (!($windows[$exam->id]['open'] ?? true))
        <p class="sp-hint" style="margin: 0; flex: 1 1 100%;"><i class="bx {{ ($windows[$exam->id]['code'] ?? '') === 'not_started' ? 'bx-time-five' : 'bx-lock-alt' }}" aria-hidden="true"></i> {{ $windows[$exam->id]['message'] }}{{ ($windows[$exam->id]['code'] ?? '') === 'not_started' ? '' : ' Marks can be viewed but not changed.' }}</p>
      @elseif (($windows[$exam->id]['code'] ?? '') === 'reopened')
        <p class="sp-hint" style="margin: 0; flex: 1 1 100%;"><i class="bx bx-lock-open-alt" aria-hidden="true"></i> {{ $windows[$exam->id]['message'] }}</p>
      @endif
      <div class="rb-meta">
        <span class="sp-pill {{ $statusPill[$exam->status] ?? 'off' }}">{{ \Illuminate\Support\Str::headline((string) $exam->status) }}</span>
        @if ($exam->start_date)
          <span><i class="bx bx-calendar" aria-hidden="true"></i>{{ $exam->start_date->format('j M') }}{{ $exam->end_date && !$exam->end_date->isSameDay($exam->start_date) ? ' – ' . $exam->end_date->format('j M Y') : ' ' . $exam->start_date->format('Y') }}</span>
        @endif
        <span><i class="bx bx-target-lock" aria-hidden="true"></i>{{ \Illuminate\Support\Str::ucfirst($howMarked($exam)) }}{{ $partOf($exam) === 'ca' ? ' (part of the continuous assessment)' : ($partOf($exam) === 'exam' ? ' of the term result' : '') }}</span>
        @if ($exam->code)<span>{{ $exam->code }}</span>@endif
      </div>
      </div>

      <section class="sp-stats" aria-label="Summary">
        <x-sp.stat :value="$pctText" label="Marks entered">
          <div class="rb-stat-bar" aria-hidden="true"><span style="width: {{ $pct }}%"></span></div>
        </x-sp.stat>
        <x-sp.stat :value="number_format($board['entered']) . ' / ' . number_format($board['expected'])" label="Learner marks in" />
        <x-sp.stat :value="$classesDone . ' / ' . count($board['classes'])" label="Classes complete" />
        <x-sp.stat :value="$board['untouched']" label="Class subjects not started" />
      </section>

      <div class="rb-grid">
        <x-sp.box :title="'Marks board · ' . $exam->name" id="rbBoardH">
          <div class="rb-wrap" tabindex="0" aria-label="Marks entered per class and subject">
            <table class="rb-board">
              <thead>
                <tr>
                  <th scope="col" class="cls">Class</th>
                  @foreach ($board['subjects'] as $s)
                    <th scope="col" title="{{ $s->name }}"><abbr title="{{ $s->name }}" style="text-decoration: none;">{{ $s->code ?: \Illuminate\Support\Str::limit($s->name, 4, '') }}</abbr></th>
                  @endforeach
                  <th scope="col" class="rb-pct">Entered</th>
                  <th scope="col" class="rb-acts"><span class="visually-hidden">Class pages</span></th>
                </tr>
              </thead>
              <tbody>
                @foreach ($board['classes'] as $r)
                  @php $c = $r['class']; @endphp
                  <tr id="class-{{ $c->id }}" @class(['is-focus' => $focusClass === $c->id])>
                    <th scope="row" class="cls">
                      <strong>{{ $c->display_name }}</strong>
                      <span>{{ $r['learners'] }} {{ \Illuminate\Support\Str::plural('learner', $r['learners']) }}</span>
                    </th>
                    @foreach ($board['subjects'] as $s)
                      @php $cell = $r['cells'][$s->id] ?? null; @endphp
                      <td>
                        @if (!$cell)
                          <span class="rb-cell na" title="No learner in {{ $c->display_name }} takes {{ $s->name }}">·</span>
                        @else
                          <a class="rb-cell {{ $cell['state'] }}" href="{{ $entry($c->id, $s->id) }}"
                            aria-label="{{ $c->display_name }}, {{ $s->name }}: {{ $cell['have'] }} of {{ $cell['take'] }} marks entered"
                            title="{{ $s->name }}: {{ $cell['have'] }} of {{ $cell['take'] }}">
                            @if ($cell['state'] === 'done')
                              <i class="bx bx-check" aria-hidden="true" style="font-size: 1.1rem;"></i>
                            @elseif ($cell['state'] === 'part')
                              <span><b>{{ $cell['have'] }}</b>/{{ $cell['take'] }}</span>
                              <span class="fill" style="width: {{ (int) floor($cell['have'] / $cell['take'] * 100) }}%"></span>
                            @else
                              0/{{ $cell['take'] }}
                            @endif
                          </a>
                        @endif
                      </td>
                    @endforeach
                    <td class="rb-pct">
                      <strong>{{ $r['pct'] === null ? '—' : ($r['pct'] === 0 && $r['started'] ? '<1%' : $r['pct'] . '%') }}</strong>
                      <span>{{ $r['done'] }} of {{ $r['subjects'] }} done</span>
                    </td>
                    <td class="rb-acts">
                      <a href="{{ route('results.class-summary', ['exam_id' => $exam->id, 'class_id' => $c->id]) }}">Summary</a>
                      @can('view report cards')
                        <a href="{{ route('report-cards.index', ['term' => $term->id, 'class' => $c->id]) }}">Report cards</a>
                      @endcan
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="rb-legend" aria-hidden="true">
            <span><i class="k-done"></i>All marks in</span>
            <span><i class="k-part"></i>Some marks in</span>
            <span><i class="k-none"></i>Not started</span>
            <span>· No learner takes the subject</span>
          </div>
        </x-sp.box>

        <div class="rb-side">
          <x-sp.box title="Still to do" id="rbTodoH">
            @if (empty($todo))
              <div class="rb-alldone">
                <strong>Every mark is in.</strong>
                All {{ count($board['classes']) }} classes are complete for {{ $exam->name }}. Check each class summary, then print the report cards.
              </div>
            @else
              <ul class="rb-todo">
                @foreach (array_slice($todo, 0, 8) as $t)
                  <li>
                    <div class="top">
                      <strong>{{ $t['class']->display_name }}</strong>
                      <span class="left">{{ number_format($t['left']) }} {{ \Illuminate\Support\Str::plural('mark', $t['left']) }} to go</span>
                    </div>
                    <p>
                      @if ($t['none'])
                        {{ $t['none'] }} {{ \Illuminate\Support\Str::plural('subject', $t['none']) }} not started.
                      @endif
                      @if ($t['part'])
                        Part done: {{ implode(', ', array_slice($t['part'], 0, 3)) }}{{ count($t['part']) > 3 ? ' and ' . (count($t['part']) - 3) . ' more' : '' }}.
                      @endif
                    </p>
                    @if ($t['next_subject'])
                      <a href="{{ $entry($t['class']->id, $t['next_subject']) }}">Enter {{ $names[$t['next_subject']]->name ?? 'marks' }} →</a>
                    @endif
                  </li>
                @endforeach
              </ul>
              @if (count($todo) > 8)
                <p class="sp-hint" style="padding: 0 1rem .75rem;">And {{ count($todo) - 8 }} more classes on the board.</p>
              @endif
            @endif
          </x-sp.box>

          @if ($hasOLevel && $hasUce)
            <x-sp.box title="Also this term (O-level)" id="rbMoreH" class="rb-more">
              <ul>
                @if ($hasUce)
                  <li><a href="{{ route('projects.index', ['term' => $term->id]) }}"><i class="bx bx-bulb" aria-hidden="true"></i><div><b>Projects (S3–S4)</b><span>The project score that counts towards UCE.</span></div></a></li>
                  <li><a href="{{ route('uneb-ca.index') }}"><i class="bx bx-upload" aria-hidden="true"></i><div><b>UNEB CA</b><span>The continuous assessment file to send to UNEB.</span></div></a></li>
                @endif
              </ul>
            </x-sp.box>
          @endif

          <details class="rb-help">
            <summary>How marks entry works</summary>
            <ol>
              <li>An exam lists the classes and subjects that sit it. Each square is one subject in one class.</li>
              <li>Pick a square to open that subject's mark sheet. Marks save as you type.</li>
              <li>A square counts only the learners who take that subject, so electives aren't held back by learners who dropped them.</li>
              <li>When a class is complete, check its summary, then print its report cards.</li>
            </ol>
          </details>
        </div>
      </div>
    @endif
  @endif
</div>

@if ($focusClass)
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var row = document.getElementById('class-{{ (int) $focusClass }}');
    if (row) row.scrollIntoView({ block: 'center' });
  });
</script>
@endif
@endsection
