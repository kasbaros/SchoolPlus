@extends('layouts/contentNavbarLayout')

@section('title', 'Marks - ' . $subject->name . ' - ' . ($class->display_name ?? $class->name))

@section('content')
<style>
  .ms-closed { display: flex; gap: .75rem; align-items: flex-start; margin-bottom: 1rem; }
  .ms-closed > i { font-size: 1.25rem; margin-top: .1rem; }
  .ms-reopen { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .6rem; }
  .ms-reopen .sp-ctl { flex: 1 1 260px; min-width: 0; }

  .ms-now { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem 1rem; margin: 0 0 1rem; padding: .7rem 1rem; border-radius: 10px;
    background: var(--tk-surface); border: 1px solid var(--tk-border); border-left: 4px solid var(--tk-primary); }
  .ms-now.is-exam { border-left-color: var(--tk-warn); }
  .ms-now > i { font-size: 1.3rem; width: 2.2rem; height: 2.2rem; display: grid; place-items: center; border-radius: 8px; background: var(--tk-primary-soft); color: var(--tk-primary); }
  .ms-now.is-exam > i { background: var(--tk-warn-soft); color: var(--tk-warn); }
  .ms-now .txt { flex: 1 1 220px; min-width: 0; }
  .ms-now .k { display: block; font-size: .6875rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--tk-ink-3); }
  .ms-now b { font-size: 1.125rem; color: var(--tk-ink); }
  .ms-now .txt span:not(.k) { color: var(--tk-ink-2); font-size: .875rem; }
  .ms-now .sp-seg a { white-space: nowrap; }
  .ms-now .sp-seg a[aria-current="page"] { background: var(--tk-primary); color: #fff; }

  /* Segment control built from buttons (sp-seg styles links only) */
  .sp-seg button { display: inline-flex; align-items: center; height: 32px; padding: 0 .8rem; border: 0; border-radius: 7px; background: transparent;
    font-weight: 600; font-size: .8125rem; color: var(--tk-ink-2); transition: background-color 160ms ease, color 160ms ease; }
  .sp-seg button:hover { color: var(--tk-ink); }
  .sp-seg button[aria-pressed="true"] { background: var(--tk-primary); color: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
  .sp-seg button:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  .ms-switch { display: flex; flex-wrap: wrap; gap: .5rem; align-items: end; margin-bottom: 1rem; }
  .ms-switch label { display: block; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); margin-bottom: .25rem; }
  .ms-switch .sp-ctl { min-width: 280px; }
  .ms-switch .nav-btns { display: flex; gap: .4rem; }
  @media (max-width: 767.98px) { .ms-switch > div:first-child, .ms-switch .sp-ctl { width: 100%; } }

  .ms-bar { height: 6px; border-radius: 999px; background: var(--tk-surface-2); overflow: hidden; margin-top: .45rem; }
  .ms-bar span { display: block; height: 100%; border-radius: 999px; background: var(--tk-warn); transition: width 240ms cubic-bezier(.23, 1, .32, 1); }
  .ms-bar span.full { background: var(--tk-ok); }
  .sp-stats.ms-stats { grid-template-columns: repeat(5, minmax(0, 1fr)); }
  @media (max-width: 991.98px) { .sp-stats.ms-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  @media (max-width: 575.98px) { .sp-stats.ms-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

  .ms-tools { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: .75rem 1rem; border-bottom: 1px solid var(--tk-border); }
  .ms-tools .search { position: relative; flex: 0 1 280px; }
  .ms-tools .search i { position: absolute; left: .7rem; top: 50%; transform: translateY(-50%); color: var(--tk-ink-3); }
  .ms-tools .search input { padding-left: 2rem; }
  .ms-tools .sp-check { height: auto; font-weight: 500; font-size: .8125rem; }
  .ms-state { margin-left: auto; font-size: .8125rem; color: var(--tk-ink-3); }
  .ms-state.is-ok { color: var(--tk-ok); }
  .ms-state.is-bad { color: var(--tk-bad); font-weight: 600; }
  .ms-state.is-warn { color: var(--tk-warn); font-weight: 600; }

  .ms-wrap { overflow: auto; max-height: calc(100vh - 220px); }
  .ms-table { width: 100%; font-size: .875rem; margin: 0; border-collapse: separate; border-spacing: 0; }
  .ms-table th, .ms-table td { padding: .5rem .9rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; }
  .ms-table thead th { position: sticky; top: 0; z-index: 1; font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); background: var(--tk-surface-2); white-space: nowrap; }
  .ms-table tbody tr:last-child td { border-bottom: 0; }
  .ms-table tbody tr:focus-within td { background: var(--tk-primary-soft); }
  .ms-table tbody tr.is-changed td:first-child { box-shadow: inset 3px 0 0 var(--tk-warn); }
  .ms-table .c { text-align: center; }
  .ms-table .n { width: 44px; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .ms-who strong { display: block; font-weight: 600; color: var(--tk-ink); }
  .ms-who span { font-size: .75rem; color: var(--tk-ink-3); }
  .ms-tag { display: inline-block; margin-left: .35rem; font-size: .6875rem; font-weight: 600; padding: 0 .4rem; border-radius: 5px; background: var(--tk-surface-2); color: var(--tk-ink-2); }
  tr.is-not-taking .ms-who strong, tr.is-not-taking .ms-in { opacity: .55; }

  .ms-score { display: inline-flex; align-items: center; gap: .35rem; }
  .ms-score .of { font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .ms-in { width: 76px; height: 36px; padding: 0 .5rem; text-align: center; font-size: .9375rem; font-weight: 600; font-variant-numeric: tabular-nums; color: var(--tk-ink); background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: 8px; transition: border-color 140ms ease, box-shadow 140ms ease; -moz-appearance: textfield; }
  .ms-in::-webkit-outer-spin-button, .ms-in::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
  .ms-in:focus { outline: none; border-color: var(--tk-primary); box-shadow: 0 0 0 3px var(--tk-primary-soft); }
  .ms-in.is-changed { border-color: var(--tk-warn); background: var(--tk-warn-soft); }
  .ms-in.is-bad { border-color: var(--tk-bad); background: var(--tk-bad-soft, rgba(220, 38, 38, .08)); }
  .ms-in:disabled { cursor: not-allowed; }
  .ms-pgrade { font-size: .6875rem; font-weight: 600; color: var(--tk-ink-3); min-height: 1rem; margin-top: .15rem; }

  .ms-grade { display: inline-grid; place-items: center; min-width: 34px; height: 26px; padding: 0 .4rem; border-radius: 7px; font-size: .8125rem; font-weight: 700; color: var(--tk-ink); background: color-mix(in srgb, var(--g, #94a3b8) 22%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--g, #94a3b8) 45%, transparent); }
  .ms-grade.is-empty { visibility: hidden; }
  .ms-dim { color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .ms-num { font-variant-numeric: tabular-nums; color: var(--tk-ink-2); }
  .ms-none { padding: 1.5rem; text-align: center; color: var(--tk-ink-3); font-size: .875rem; }
  @media (max-width: 575.98px) {
    .ms-table th, .ms-table td { padding: .45rem .5rem; }
    .ms-table .pts, .ms-table .pos { display: none; }
    .ms-table .n { width: 28px; }
    .ms-score .of { display: none; }
    .ms-tools .search { flex: 1 1 100%; }
  }

  /* Unsaved bar: slides up from the bottom while there are changes. */
  .ms-save { position: fixed; left: 50%; bottom: 1rem; z-index: 1050; display: flex; align-items: center; gap: .75rem; padding: .6rem .6rem .6rem 1rem; border-radius: 12px; background: var(--tk-raised, var(--tk-surface)); border: 1px solid var(--tk-border); box-shadow: 0 10px 30px rgba(0, 0, 0, .25); font-size: .875rem; color: var(--tk-ink); transform: translate(-50%, 140%); opacity: 0; transition: transform 220ms cubic-bezier(.23, 1, .32, 1), opacity 220ms ease; }
  .ms-save.is-on { transform: translate(-50%, 0); opacity: 1; }
  .ms-save kbd { font-size: .6875rem; padding: .05rem .3rem; border-radius: 4px; background: var(--tk-surface-2); color: var(--tk-ink-2); border: 1px solid var(--tk-border); }
  @media (max-width: 575.98px) { .ms-save { left: .5rem; right: .5rem; transform: translateY(140%); } .ms-save.is-on { transform: none; } .ms-save .hint { display: none; } }

  .ms-drop { display: block; padding: 1.5rem 1rem; border: 1.5px dashed var(--tk-border); border-radius: var(--tk-radius); text-align: center; cursor: pointer; color: var(--tk-ink-2); transition: border-color 140ms ease, background 140ms ease; }
  .ms-drop:hover, .ms-drop.is-over { border-color: var(--tk-primary); background: var(--tk-primary-soft); }
  .ms-drop i { font-size: 2rem; color: var(--tk-primary); }
  .ms-drop b { display: block; color: var(--tk-ink); margin: .25rem 0; }
  .ms-drop small { color: var(--tk-ink-3); }
  .ms-import-out { margin-top: .75rem; font-size: .8125rem; }
</style>

@php
  $max = (float) ($exam->max_score ?: 100);
  $fmt = fn($v) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
  $papers = (int) ($paperCount ?? 0);
  $className = $class->display_name ?? $class->name;
  $idx = $siblings->search(fn($r) => (int) $r['subject_id'] === (int) $subject->id);
  $prev = $idx !== false && $idx > 0 ? $siblings[$idx - 1] : null;
  $next = $idx !== false && $idx < $siblings->count() - 1 ? $siblings[$idx + 1] : null;
  $sheet = fn($sid) => route('results.marks-entry', ['exam_id' => $exam->id, 'class_id' => $class->id, 'subject_id' => $sid]);
  $total = (int) ($stats['total_students'] ?? 0);
  $entered = (int) ($stats['entered'] ?? 0);
  $pc = $total ? (int) floor($entered / $total * 100) : 0;
  // New-curriculum levels carry no points.
  $showPoints = !($gradingScale?->isCompetencyBased());
  // UNEB lower-secondary format: activities are scored 0.9–3.0 and get a
  // descriptor; the end-of-term exam shows its share of 80; only the term's
  // total gets A–E, and O-level isn't ranked.
  $isOLevel = $exam->education_level === 'o_level';
  $isActivity = \App\Services\exams\AssessmentRules::isActivity($exam->education_level, $exam->type);
  $share = $isOLevel ? \App\Services\exams\AssessmentRules::oLevelShare($exam->type) : null;
  $showEighty = $isOLevel && !$isActivity && $share;
  $showGrade = !$isOLevel;
  $showPosition = !$isOLevel;
  $step = $isActivity ? '0.01' : '0.5';
  $lede = $isActivity
    ? 'Activity of integration: score each learner from 0.9 to 3.0. The term\'s activities together make the 20%. Press Enter to go down the list; nothing is saved until you press Save.'
    : 'Marked out of ' . $fmt($max) . ($showEighty ? ', counting ' . $fmt($share) . '% of the term result' : ($exam->pass_score ? ', pass mark ' . $fmt($exam->pass_score) : '')) . '. Type each mark and press Enter to go down the list. Nothing is saved until you press Save.';
@endphp

<div class="sp-page">
  <x-sp.page-header :eyebrow="'Results · ' . $exam->name" :title="$subject->name . ' · ' . $className"
    :lede="$lede">
    <x-slot:actions>
      <a href="{{ route('results.index', ['term' => $exam->term_id, 'exam' => $exam->id, 'class_id' => $class->id]) }}" class="sp-button sp-quiet"><i class="bx bx-grid-alt" aria-hidden="true"></i> Results board</a>
      @if ($window['open'])
        @if (count($marksData))
          <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#msImport"><i class="bx bx-upload" aria-hidden="true"></i> Upload marks</button>
        @endif
        <button type="button" class="sp-button sp-go" id="saveAllBtn" onclick="saveAllMarks()" disabled><i class="bx bx-save" aria-hidden="true"></i> Save</button>
      @endif
    </x-slot:actions>
  </x-sp.page-header>

  @php
    $part = $isOLevel ? \App\Services\exams\AssessmentRules::part($exam->type) : null;
    $howMarked = function ($e) use ($fmt) {
      $act = \App\Services\exams\AssessmentRules::isActivity($e->education_level, $e->type);
      $sh = $e->education_level === 'o_level' ? \App\Services\exams\AssessmentRules::oLevelShare($e->type) : null;
      return trim(($sh ? $fmt($sh) . '% · ' : '') . ($act ? 'scores 0.9–3' : 'out of ' . $fmt($e->max_score)));
    };
  @endphp
  <div class="ms-now {{ $part === 'exam' ? 'is-exam' : '' }}">
    <i class="bx {{ \App\Services\exams\AssessmentRules::icon($exam->type) }}" aria-hidden="true"></i>
    <div class="txt">
      <span class="k">{{ $window['open'] ? 'Entering marks for' : ($window['code'] === 'not_started' ? 'Marks for (not open yet)' : 'Marks for (read only)') }}</span>
      <b>{{ $exam->name }}</b> <span>· {{ $exam->type_label }} · {{ $howMarked($exam) }}</span>
    </div>
    @if ($termExams->count() > 1)
      <nav class="sp-seg" aria-label="Same subject in the term's other exams">
        @foreach ($termExams as $e)
          <a href="{{ route('results.marks-entry', ['exam_id' => $e->id, 'class_id' => $class->id, 'subject_id' => $subject->id]) }}" @if ($e->id === $exam->id) aria-current="page" @endif title="{{ $e->type_label }} · {{ $howMarked($e) }}">{{ $e->name }}</a>
        @endforeach
      </nav>
    @endif
  </div>

  @if (!$window['open'])
    <div class="sp-note is-warn ms-closed" role="status">
      <i class="bx bx-lock-alt" aria-hidden="true"></i>
      <div>
        <strong>{{ $window['code'] === 'not_started' ? 'Not open yet.' : 'Mark entry is closed.' }}</strong> {{ $window['message'] }}
        @if ($window['code'] === 'closed')
          @can('manage exams')
            <form class="ms-reopen" onsubmit="reopenExam(event)">
              <input type="text" id="reopenReason" class="sp-ctl form-control" maxlength="255" required placeholder="Why it needs reopening, e.g. missing English marks for S2">
              <button type="submit" class="sp-button sp-go sp-sm">Reopen for {{ \App\Services\exams\MarkEntryWindow::REOPEN_DAYS }} days</button>
            </form>
          @endcan
        @endif
      </div>
    </div>
  @elseif ($window['code'] === 'reopened')
    <div class="sp-note ms-closed" role="status">
      <i class="bx bx-lock-open-alt" aria-hidden="true"></i>
      <div><strong>Reopened.</strong> {{ $window['message'] }}@if ($exam->reopen_reason) Reason: “{{ $exam->reopen_reason }}”.@endif</div>
    </div>
  @endif

  @if ($siblings->count() > 1)
    <div class="ms-switch">
      <div>
        <label for="msSubject">Subject in {{ $className }}</label>
        <select id="msSubject" class="sp-ctl form-select" onchange="location.href = this.value">
          @foreach ($siblings as $s)
            <option value="{{ $sheet($s['subject_id']) }}" @selected((int) $s['subject_id'] === (int) $subject->id)>{{ $s['subject_name'] }} — {{ $s['is_complete'] ? 'done' : $s['entered'] . ' of ' . $s['total_students'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="nav-btns">
        @if ($prev)<a class="sp-button sp-quiet" href="{{ $sheet($prev['subject_id']) }}" title="{{ $prev['subject_name'] }}"><i class="bx bx-chevron-left" aria-hidden="true"></i> Previous</a>@endif
        @if ($next)<a class="sp-button sp-quiet" href="{{ $sheet($next['subject_id']) }}" title="{{ $next['subject_name'] }}">Next <i class="bx bx-chevron-right" aria-hidden="true"></i></a>@endif
      </div>
    </div>
  @endif

  <section class="sp-stats ms-stats" aria-label="This subject so far">
    <x-sp.stat :value="$entered . ' / ' . $total" label="Marks entered" id="statEnteredBox">
      <div class="ms-bar" aria-hidden="true"><span id="statBar" class="{{ $pc >= 100 ? 'full' : '' }}" style="width: {{ $pc }}%"></span></div>
    </x-sp.stat>
    <x-sp.stat :value="$fmt($stats['average'] ?? null) ?: '–'" label="Average" />
    @if (!$isActivity && !$isOLevel)
      <x-sp.stat :value="($fmt($stats['pass_rate'] ?? 0) ?: '0') . '%'" label="Passed" />
    @endif
    <x-sp.stat :value="$fmt($stats['highest'] ?? null) ?: '–'" label="Highest" />
    <x-sp.stat :value="$fmt($stats['lowest'] ?? null) ?: '–'" label="Lowest" />
  </section>

  <x-sp.box :title="count($marksData) . ' ' . \Illuminate\Support\Str::plural('learner', count($marksData)) . ' take ' . $subject->name" id="msListH">
    @if (empty($marksData))
      <div class="ms-none">No learner in {{ $className }} takes {{ $subject->name }} this year.</div>
    @else
      <div class="ms-tools">
        <div class="search">
          <i class="bx bx-search" aria-hidden="true"></i>
          <input type="search" id="msFind" class="sp-ctl form-control" placeholder="Find a learner" aria-label="Find a learner by name or number">
        </div>
        <label class="sp-check"><input type="checkbox" id="msMissing"> Only learners without a mark</label>
        <span class="ms-state" id="msState" role="status" aria-live="polite"></span>
      </div>
      <div class="ms-wrap">
        <table class="ms-table">
          <thead>
            <tr>
              <th scope="col" class="n">#</th>
              <th scope="col">Learner</th>
              @if ($papers > 0)
                @for ($p = 1; $p <= $papers; $p++)
                  <th scope="col" class="c">Paper {{ $p }}</th>
                @endfor
                <th scope="col" class="c" title="Average of the papers entered">Average</th>
              @else
                <th scope="col" class="c">{{ $isActivity ? 'Score (0.9–3)' : 'Mark' }}</th>
              @endif
              @if ($showEighty)<th scope="col" class="c" title="The mark as its share of the {{ $fmt($share) }}% this exam carries">Out of {{ $fmt($share) }}</th>@endif
              @if ($isActivity)<th scope="col" class="c">Descriptor</th>@endif
              @if ($showGrade)<th scope="col" class="c">Grade</th>@endif
              @if ($showPoints)<th scope="col" class="c pts">Points</th>@endif
              @if ($showPosition)<th scope="col" class="c pos">Position</th>@endif
            </tr>
          </thead>
          <tbody id="marksTableBody">
            @foreach ($marksData as $i => $st)
              @php
                $notTaking = ($st['enrolment'] ?? 'taking') !== 'taking';
                $number = $st['student_code'] ?: $st['admission_no'];
              @endphp
              <tr data-student-id="{{ $st['student_id'] }}" data-find="{{ \Illuminate\Support\Str::lower($st['student_name'] . ' ' . $number) }}" @class(['is-not-taking' => $notTaking])>
                <td class="n">{{ $i + 1 }}</td>
                <td class="ms-who">
                  <strong>{{ $st['student_name'] }}</strong>
                  <span class="ms-number">{{ $number }}</span>
                  @if ($notTaking)
                    <span class="ms-tag" title="No longer takes this subject. The old mark is kept but can't be changed here.">{{ $st['enrolment'] === 'dropped' ? 'Dropped' : 'Not taking' }}</span>
                  @endif
                </td>
                @if ($papers > 0)
                  @for ($p = 1; $p <= $papers; $p++)
                    @php $paper = $st['papers'][$p] ?? null; @endphp
                    <td class="c">
                      <input type="number" inputmode="decimal" class="ms-in me-score-input me-paper-input"
                        data-student-id="{{ $st['student_id'] }}" data-paper="{{ $p }}" data-key="{{ $st['student_id'] }}:{{ $p }}"
                        data-original="{{ $fmt($paper['score'] ?? null) }}" value="{{ $fmt($paper['score'] ?? null) }}"
                        min="0" max="100" step="0.5" aria-label="Paper {{ $p }} mark for {{ $st['student_name'] }}, out of 100"
                        @disabled($notTaking || !$window['open']) oninput="onScoreInput(this)" onkeydown="handleKeyNav(event, this)">
                      <div class="ms-pgrade me-paper-grade" data-key="{{ $st['student_id'] }}:{{ $p }}">{{ $paper['grade'] ?? '' }}</div>
                    </td>
                  @endfor
                  <td class="c"><span class="ms-num me-avg" data-student-id="{{ $st['student_id'] }}">{{ $st['score'] !== null ? $fmt($st['score']) : '–' }}</span></td>
                @else
                  <td class="c">
                    <span class="ms-score">
                      <input type="number" inputmode="decimal" class="ms-in me-score-input"
                        data-student-id="{{ $st['student_id'] }}" data-original="{{ $fmt($st['score']) }}" value="{{ $fmt($st['score']) }}"
                        min="0" max="{{ $max }}" step="{{ $step }}" aria-label="Mark for {{ $st['student_name'] }}, out of {{ $fmt($max) }}"
                        @disabled($notTaking || !$window['open']) oninput="onScoreInput(this)" onkeydown="handleKeyNav(event, this)">
                      <span class="of">/ {{ $fmt($max) }}</span>
                    </span>
                  </td>
                @endif
                @if ($showEighty)
                  <td class="c"><span class="ms-num ms-share" data-student-id="{{ $st['student_id'] }}">{{ $st['score'] !== null ? $fmt(round((float) $st['score'] / $max * $share, 1)) : '–' }}</span></td>
                @endif
                @if ($isActivity)
                  <td class="c"><span class="ms-grade me-grade-badge {{ $st['grade_label'] ? '' : 'is-empty' }}" data-student-id="{{ $st['student_id'] }}" style="--g: {{ $st['color'] ?? '#94a3b8' }}; min-width: 96px;">{{ $st['grade_label'] ?? '–' }}</span></td>
                @endif
                @if ($showGrade)
                <td class="c">
                  <span class="ms-grade me-grade-badge {{ $st['grade'] ? '' : 'is-empty' }}" data-student-id="{{ $st['student_id'] }}"
                    style="--g: {{ $st['color'] ?? '#94a3b8' }}" @if (!empty($st['grade_label'])) title="{{ $st['grade_label'] }}" @endif>{{ $st['grade'] ?? '–' }}</span>
                </td>
                @endif
                @if ($showPoints)<td class="c pts"><span class="ms-num points-display" data-student-id="{{ $st['student_id'] }}">{{ $st['points'] ?? '–' }}</span></td>@endif
                @if ($showPosition)
                <td class="c pos">
                  <span class="ms-num me-rank" data-student-id="{{ $st['student_id'] }}">{{ $st['rank'] ?? '–' }}</span>@if ($st['total_students'] ?? false)<span class="ms-dim"> of {{ $st['total_students'] }}</span>@endif
                </td>
                @endif
              </tr>
            @endforeach
          </tbody>
        </table>
        <div class="ms-none" id="msNoMatch" hidden>No learner matches.</div>
      </div>
    @endif
  </x-sp.box>

  {{-- Import from Excel --}}
  <div class="modal fade sp-dialog" id="msImport" tabindex="-1" aria-labelledby="msImportH" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="msImportH">Upload marks from a spreadsheet</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="sp-seg" role="group" aria-label="What to import" style="margin-bottom: .85rem;">
            <button type="button" aria-pressed="true" data-ms-mode="one">{{ $subject->name }} only</button>
            <button type="button" aria-pressed="false" data-ms-mode="all">All subjects, whole class</button>
          </div>
          <div data-ms-pane="one">
          <p class="sp-hint" style="margin-top: 0;">Download the sheet with this class's learners, fill in the
            {{ $papers > 0 ? 'p1–p' . $papers . ' columns' : 'score column' }}, then pick it here. Marks go into the list for you to check; press Save to keep them.</p>
          <button type="button" class="sp-button sp-quiet" onclick="downloadTemplate()" style="margin-bottom: .75rem;"><i class="bx bx-download" aria-hidden="true"></i> Download the sheet</button>
          <label class="ms-drop" id="uploadZone">
            <i class="bx bx-cloud-upload" aria-hidden="true"></i>
            <b>Choose the filled sheet</b>
            <small>.xlsx, .xls or .csv — or drop it here</small>
            <input type="file" id="fileInput" accept=".xlsx,.xls,.csv" class="visually-hidden" onchange="handleFileSelect(event)">
          </label>
          <div class="ms-import-out" id="uploadPreview" hidden></div>
          </div>
          <div data-ms-pane="all" hidden>
            <p class="sp-hint" style="margin-top: 0;">One sheet for {{ $className }}: a row per learner, a column per subject in this exam{{ $isActivity ? ', scores from 0.9 to 3.0' : ', marks out of ' . $fmt($max) }}. Marks already saved are filled in. Blank cells are left as they are, and grey cells are subjects the learner doesn't take.</p>
            <a class="sp-button sp-quiet" style="margin-bottom: .75rem;" href="{{ route('results.bulk-template', ['exam_id' => $exam->id, 'class_id' => $class->id]) }}"><i class="bx bx-download" aria-hidden="true"></i> Download the class sheet</a>
            <label class="ms-drop">
              <i class="bx bx-cloud-upload" aria-hidden="true"></i>
              <b>Choose the filled class sheet</b>
              <small>.xlsx — it is checked before anything is saved</small>
              <input type="file" id="bulkFile" accept=".xlsx,.xls,.csv" class="visually-hidden">
            </label>
            <div class="ms-import-out" id="bulkOut" hidden></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="sp-button sp-go" id="importBtn" onclick="importMarks()" disabled>Put marks in the list</button>
          <button type="button" class="sp-button sp-go" id="bulkSaveBtn" hidden disabled>Save all marks</button>
        </div>
      </div>
    </div>
  </div>

  <div class="ms-save" id="unsavedBar" role="region" aria-label="Unsaved marks">
    <span><strong id="unsavedCount">0</strong> <span id="unsavedWord">marks</span> not saved</span>
    <span class="hint ms-dim"><kbd>Ctrl</kbd> + <kbd>S</kbd></span>
    <button type="button" class="sp-button sp-quiet sp-sm" onclick="discardChanges()">Undo</button>
    <button type="button" class="sp-button sp-go sp-sm" id="saveBarBtn" onclick="saveAllMarks()"><i class="bx bx-save" aria-hidden="true"></i> Save</button>
  </div>
</div>
@endsection

@section('page-script')
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <script>
    const examId = {{ (int) $exam->id }};
    const classId = {{ (int) $class->id }};
    const subjectId = {{ (int) $subject->id }};
    const maxScore = {{ $max }};
    const subjectName = @json($subject->name);
    // UACE principal subjects with 2+ papers are marked per paper (0 = one score).
    const paperCount = @json($papers);
    const inputMax = input => parseFloat(input.max) || maxScore;
    const isActivity = @json($isActivity);
    async function reopenExam(e) {
      e.preventDefault();
      const btn = e.target.querySelector('button');
      btn.disabled = true;
      try {
        const r = await fetch(@json(route('exams.reopen', $exam->id)), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
          body: JSON.stringify({ reason: document.getElementById('reopenReason').value })
        });
        const d = await r.json().catch(() => ({}));
        if (!d.success) throw new Error(d.message || 'It could not be reopened.');
        location.reload();
      } catch (err) {
        say(err.message, 'bad');
        btn.disabled = false;
      }
    }
    const sheetFor = @json($className . ' · ' . $subject->name . ' · ' . $exam->name . ' (' . $exam->type_label . ') · ' . trim(($exam->term?->type ?? '') . ' ' . ($exam->term?->academic_year ?? '')));
    const sheetHow = @json($isActivity ? 'Scores from 0.9 to 3.0. Fill the score column only; keep the other columns as they are.' : 'Marks out of ' . $fmt($max) . '. Fill the mark column(s) only; keep the other columns as they are.');
    const share = @json($showEighty ? (float) $share : null);
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const modifiedInputs = new Set();
    let uploadedData = null;
    let saving = false;

    const stateEl = document.getElementById('msState');
    function say(text, kind) {
      if (!stateEl) return;
      stateEl.textContent = text;
      stateEl.className = 'ms-state' + (kind ? ' is-' + kind : '');
    }

    // ---------- Keyboard ----------
    function handleKeyNav(event, input) {
      if (event.key === 'Enter' || event.key === 'ArrowDown') {
        event.preventDefault();
        moveToRow(input, 1);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        moveToRow(input, -1);
      }
    }

    function moveToRow(current, direction) {
      const paper = current.dataset.paper;
      const inputs = Array.from(document.querySelectorAll(paper ? `.me-paper-input[data-paper="${paper}"]` : '.me-score-input'))
        .filter(i => !i.disabled && i.closest('tr').offsetParent !== null);
      const next = inputs[inputs.indexOf(current) + direction];
      if (next) { next.focus(); next.select(); }
    }

    document.addEventListener('keydown', e => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        if (modifiedInputs.size) saveAllMarks();
      }
    });

    // ---------- Typing ----------
    function isBad(input) {
      const v = input.value;
      return v !== '' && (isNaN(v) || parseFloat(v) < 0 || parseFloat(v) > inputMax(input));
    }

    function onScoreInput(input) {
      const key = input.dataset.key || input.dataset.studentId;
      const bad = isBad(input);
      input.classList.toggle('is-bad', bad);
      const changed = input.value !== (input.dataset.original || '');
      input.classList.toggle('is-changed', changed && !bad);
      changed ? modifiedInputs.add(key) : modifiedInputs.delete(key);
      const row = input.closest('tr');
      row.classList.toggle('is-changed', !!row.querySelector('.ms-in.is-changed, .ms-in.is-bad'));
      if (share && !input.dataset.paper) {
        const cell = document.querySelector(`.ms-share[data-student-id="${input.dataset.studentId}"]`);
        if (cell) cell.textContent = input.value === '' || bad ? '–' : String(Math.round(parseFloat(input.value) / inputMax(input) * share * 10) / 10);
      }
      if (bad) say(`Marks go from 0 to ${inputMax(input)}.`, 'bad');
      else if (stateEl && stateEl.classList.contains('is-bad') && !document.querySelector('.ms-in.is-bad')) say('');
      updateUnsavedUI();
    }

    function updateUnsavedUI() {
      const n = modifiedInputs.size;
      document.getElementById('unsavedCount').textContent = n;
      document.getElementById('unsavedWord').textContent = n === 1 ? 'mark' : 'marks';
      document.getElementById('unsavedBar').classList.toggle('is-on', n > 0);
      const saveBtn = document.getElementById('saveAllBtn');
      if (saveBtn) saveBtn.disabled = n === 0 || saving;
    }

    function discardChanges() {
      document.querySelectorAll('.me-score-input').forEach(input => {
        input.value = input.dataset.original || '';
        input.classList.remove('is-changed', 'is-bad');
        input.closest('tr').classList.remove('is-changed');
      });
      modifiedInputs.clear();
      updateUnsavedUI();
      say('Changes undone.');
    }

    // ---------- Save ----------
    async function saveAllMarks() {
      if (saving) return;
      const inputs = Array.from(document.querySelectorAll('.me-score-input:not([disabled])'));
      const bad = inputs.filter(isBad);
      if (bad.length) {
        bad.forEach(i => i.classList.add('is-bad'));
        bad[0].focus();
        say(`${bad.length} ${bad.length === 1 ? 'mark is' : 'marks are'} outside 0–${inputMax(bad[0])}. Fix ${bad.length === 1 ? 'it' : 'them'} first.`, 'bad');
        return;
      }

      // Only send learners whose marks changed.
      const changedIds = new Set(inputs.filter(i => i.classList.contains('is-changed')).map(i => i.dataset.studentId));
      const marks = [];
      const byStudent = {};
      inputs.filter(i => changedIds.has(i.dataset.studentId)).forEach(input => {
        const value = input.value === '' ? null : parseFloat(input.value);
        if (input.dataset.paper) {
          const id = input.dataset.studentId;
          if (!byStudent[id]) { byStudent[id] = { student_id: id, papers: {}, remarks: null }; marks.push(byStudent[id]); }
          byStudent[id].papers[input.dataset.paper] = value;
        } else {
          marks.push({ student_id: input.dataset.studentId, score: value, remarks: null });
        }
      });
      if (!marks.length) return;

      saving = true;
      updateUnsavedUI();
      const btn = document.getElementById('saveBarBtn');
      btn.disabled = true;
      say('Saving…');

      try {
        const response = await fetch(@json(route('results.save-marks')), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
          body: JSON.stringify({ exam_id: examId, class_id: classId, subject_id: subjectId, results: marks })
        });
        const data = await response.json().catch(() => ({}));
        if (response.ok && data.success) {
          inputs.filter(i => changedIds.has(i.dataset.studentId)).forEach(input => {
            input.dataset.original = input.value;
            input.classList.remove('is-changed');
            input.closest('tr').classList.remove('is-changed');
          });
          modifiedInputs.clear();
          const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
          const skipped = (data.skipped || []).length;
          say(`Saved ${marks.length} ${marks.length === 1 ? 'learner' : 'learners'} at ${time}.` + (skipped ? ' ' + data.skipped.join(' ') : ''), skipped ? 'warn' : 'ok');
          await refreshData();
        } else {
          const msg = data.message || (data.errors ? Object.values(data.errors).flat()[0] : null) || 'The marks were not saved.';
          say(msg + ' Nothing was lost on this page: try Save again.', 'bad');
        }
      } catch (e) {
        say('No connection. The marks are still on this page: try Save again.', 'bad');
      }
      saving = false;
      btn.disabled = false;
      updateUnsavedUI();
    }

    function setStat(label, value) {
      document.querySelectorAll('.ms-stats .sp-stat').forEach(box => {
        if (box.querySelector('.sp-lbl')?.textContent.trim() === label) box.querySelector('.sp-num').textContent = value;
      });
    }

    async function refreshData() {
      try {
        const response = await fetch(`{{ route('results.api.marks-data') }}?exam_id=${examId}&class_id=${classId}&subject_id=${subjectId}`, { headers: { 'Accept': 'application/json' } });
        const data = await response.json();
        if (!data.success) return;
        const s = data.stats || {};
        setStat('Marks entered', `${s.entered ?? 0} / ${s.total_students ?? 0}`);
        const num = v => v === null || v === undefined || v === '' ? '–' : String(Math.round(parseFloat(v) * 10) / 10);
        setStat('Average', num(s.average));
        setStat('Passed', (num(s.pass_rate ?? 0)) + '%');
        setStat('Highest', num(s.highest));
        setStat('Lowest', num(s.lowest));
        const pc = s.total_students ? Math.floor((s.entered || 0) / s.total_students * 100) : 0;
        const bar = document.getElementById('statBar');
        bar.style.width = pc + '%';
        bar.classList.toggle('full', pc >= 100);

        for (const r of data.results) {
          const g = document.querySelector(`.me-grade-badge[data-student-id="${r.student_id}"]`);
          if (g) {
            const shown = isActivity ? r.grade_label : r.grade;
            g.textContent = shown || '–';
            g.style.setProperty('--g', r.color || '#94a3b8');
            g.classList.toggle('is-empty', !shown);
            g.title = r.grade_label || '';
          }
          if (paperCount > 0) {
            const avg = document.querySelector(`.me-avg[data-student-id="${r.student_id}"]`);
            if (avg) avg.textContent = r.score !== null && r.score !== undefined ? Math.round(r.score * 10) / 10 : '–';
            for (let p = 1; p <= paperCount; p++) {
              const cell = document.querySelector(`.me-paper-grade[data-key="${r.student_id}:${p}"]`);
              if (cell) cell.textContent = r.papers?.[p]?.grade ?? '';
            }
          }
          const pts = document.querySelector(`.points-display[data-student-id="${r.student_id}"]`);
          if (pts) pts.textContent = r.points ?? '–';
          const rank = document.querySelector(`.me-rank[data-student-id="${r.student_id}"]`);
          if (rank) rank.textContent = r.rank ?? '–';
        }
      } catch (e) {
        console.error('Refresh error:', e);
      }
    }

    // ---------- Find and filter ----------
    const find = document.getElementById('msFind');
    const missing = document.getElementById('msMissing');
    function applyFilter() {
      const q = (find?.value || '').trim().toLowerCase();
      const only = missing?.checked;
      let shown = 0;
      document.querySelectorAll('#marksTableBody tr').forEach(tr => {
        const ins = Array.from(tr.querySelectorAll('.ms-in'));
        const hasMark = ins.length && ins.every(i => i.value !== '');
        const ok = (!q || tr.dataset.find.includes(q)) && (!only || !hasMark);
        tr.hidden = !ok;
        if (ok) shown++;
      });
      const none = document.getElementById('msNoMatch');
      if (none) none.hidden = shown > 0;
    }
    find?.addEventListener('input', applyFilter);
    missing?.addEventListener('change', applyFilter);

    // ---------- Excel ----------
    const uploadZone = document.getElementById('uploadZone');
    if (uploadZone) {
      uploadZone.addEventListener('dragover', e => { e.preventDefault(); uploadZone.classList.add('is-over'); });
      uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('is-over'));
      uploadZone.addEventListener('drop', e => {
        e.preventDefault();
        uploadZone.classList.remove('is-over');
        if (e.dataTransfer.files[0]) processFile(e.dataTransfer.files[0]);
      });
    }
    document.getElementById('msImport')?.addEventListener('show.bs.modal', () => {
      uploadedData = null;
      document.getElementById('uploadPreview').hidden = true;
      document.getElementById('importBtn').disabled = true;
      document.getElementById('fileInput').value = '';
    });

    // ---------- Whole-class sheet ----------
    let bulkFile = null;
    document.querySelectorAll('[data-ms-mode]').forEach(b => b.addEventListener('click', () => {
      const mode = b.dataset.msMode;
      document.querySelectorAll('[data-ms-mode]').forEach(x => x.setAttribute('aria-pressed', String(x === b)));
      document.querySelectorAll('[data-ms-pane]').forEach(p => p.hidden = p.dataset.msPane !== mode);
      document.getElementById('importBtn').hidden = mode !== 'one';
      document.getElementById('bulkSaveBtn').hidden = mode !== 'all';
    }));
    const esc = t => String(t).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
    async function sendBulk(save) {
      const fd = new FormData();
      fd.append('file', bulkFile);
      fd.append('exam_id', examId);
      fd.append('class_id', classId);
      fd.append('save', save ? '1' : '0');
      const res = await fetch(@json(route('results.bulk-import')), { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: fd });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.success) throw new Error(data.message || data.errors?.file?.[0] || 'That file could not be read.');
      return data;
    }
    const problemsHtml = list => list?.length
      ? `<p style="margin:.5rem 0 .25rem;color:var(--tk-warn);">${list.length} ${list.length === 1 ? 'thing' : 'things'} skipped:</p><ul style="margin:0;padding-left:1.1rem;max-height:9rem;overflow:auto;">${list.slice(0, 30).map(p => `<li>${esc(p)}</li>`).join('')}</ul>`
      : '';
    document.getElementById('bulkFile')?.addEventListener('change', async e => {
      bulkFile = e.target.files[0] || null;
      const out = document.getElementById('bulkOut');
      const btn = document.getElementById('bulkSaveBtn');
      btn.disabled = true;
      if (!bulkFile) return;
      out.hidden = false;
      out.style.color = '';
      out.textContent = 'Checking the sheet…';
      try {
        const d = await sendBulk(false);
        out.innerHTML = d.count
          ? `<b>${d.count} marks</b> for ${d.learners} learners: ${d.subjects.map(s => `${esc(s.name)} (${s.marks})`).join(', ')}.${problemsHtml(d.problems)}`
          : `No marks to save.${problemsHtml(d.problems)}`;
        btn.disabled = !d.count;
        btn.textContent = d.count ? `Save ${d.count} marks` : 'Save all marks';
      } catch (err) {
        out.textContent = err.message;
        out.style.color = 'var(--tk-bad)';
      }
    });
    document.getElementById('bulkSaveBtn')?.addEventListener('click', async () => {
      const out = document.getElementById('bulkOut');
      const btn = document.getElementById('bulkSaveBtn');
      btn.disabled = true;
      btn.textContent = 'Saving…';
      try {
        const d = await sendBulk(true);
        out.innerHTML = `<b style="color:var(--tk-ok);">Saved ${d.saved} marks.</b> Reloading…${problemsHtml(d.problems)}`;
        setTimeout(() => location.reload(), d.problems?.length ? 2500 : 900);
      } catch (err) {
        out.textContent = err.message;
        out.style.color = 'var(--tk-bad)';
        btn.disabled = false;
        btn.textContent = 'Save all marks';
      }
    });

    function handleFileSelect(event) {
      if (event.target.files[0]) processFile(event.target.files[0]);
    }

    function processFile(file) {
      const out = document.getElementById('uploadPreview');
      const reader = new FileReader();
      reader.onload = function (e) {
        try {
          const wb = XLSX.read(new Uint8Array(e.target.result), { type: 'array' });
          const ws = wb.Sheets[wb.SheetNames[0]];
          out.hidden = false;
          // A sheet downloaded for another class or exam is refused outright.
          const props = wb.Custprops || {};
          const wrong = (props.class_id && String(props.class_id) !== String(classId)) ? `class ${props.class_name || ''}`
            : (props.exam_id && String(props.exam_id) !== String(examId)) ? `exam ${props.exam_name || ''}`
            : (props.subject_id && String(props.subject_id) !== String(subjectId)) ? `subject ${props.subject_name || ''}` : null;
          if (wrong) {
            out.textContent = `This sheet was downloaded for ${wrong.trim()}, not this one (${sheetFor}). Download this page's sheet and use that.`;
            out.style.color = 'var(--tk-bad)';
            document.getElementById('importBtn').disabled = true;
            return;
          }
          // The heading row is the one with learner_no / student_id (title lines sit above it).
          const grid = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' });
          const headAt = Math.max(0, grid.findIndex(r => r.some(c => ['learner_no', 'student_id', 'score'].includes(String(c).trim().toLowerCase()))));
          const json = XLSX.utils.sheet_to_json(ws, { range: headAt });
          if (!json.length) {
            out.textContent = `${file.name} has no rows.`;
            out.style.color = 'var(--tk-bad)';
            document.getElementById('importBtn').disabled = true;
            return;
          }
          uploadedData = json;
          out.textContent = `${file.name}: ${json.length} rows found.`;
          out.style.color = 'var(--tk-ok)';
          document.getElementById('importBtn').disabled = false;
        } catch (err) {
          out.hidden = false;
          out.textContent = 'That file could not be read. Use the downloaded sheet, saved as Excel or CSV.';
          out.style.color = 'var(--tk-bad)';
        }
      };
      reader.readAsArrayBuffer(file);
    }

    function importMarks() {
      if (!uploadedData) return;
      let matched = 0, notFound = 0;
      const rows = Array.from(document.querySelectorAll('#marksTableBody tr[data-student-id]'));
      const numberOf = r => r.querySelector('.ms-number')?.textContent.trim().toUpperCase();

      uploadedData.forEach(row => {
        const studentId = row.student_id || row.StudentID || row.ID;
        const no = row.learner_no || row.student_code || row.admission_no || row.AdmissionNo || row.Adm || row.adm;
        let tr = studentId ? rows.find(r => r.dataset.studentId === String(studentId)) : null;
        if (!tr && no) tr = rows.find(r => numberOf(r) === String(no).trim().toUpperCase());

        const pairs = paperCount > 0
          ? Array.from({ length: paperCount }, (_, i) => [tr?.querySelector(`.me-paper-input[data-paper="${i + 1}"]`), row[`p${i + 1}`] ?? row[`P${i + 1}`] ?? row[`paper_${i + 1}`]])
          : [[tr?.querySelector('.me-score-input'), row.score ?? row.Score ?? row.mark ?? row.Mark ?? row.marks ?? row.Marks ?? row[subjectName]]];
        if (pairs.every(([, v]) => v === undefined || v === null || v === '')) return;
        if (!tr) { notFound++; return; }

        let used = false;
        pairs.forEach(([input, value]) => {
          if (!input || input.disabled || value === undefined || value === null || value === '') return;
          const n = parseFloat(value);
          if (!isNaN(n) && n >= 0 && n <= inputMax(input)) { input.value = n; onScoreInput(input); used = true; }
        });
        if (used) matched++;
      });

      bootstrap.Modal.getInstance(document.getElementById('msImport'))?.hide();
      applyFilter();
      if (matched) {
        say(`${matched} ${matched === 1 ? 'learner' : 'learners'} filled from the sheet${notFound ? `, ${notFound} not found in this class` : ''}. Check them, then press Save.`, notFound ? 'warn' : 'ok');
      } else {
        say(notFound ? `None of the ${notFound} rows matched a learner in this class.` : 'The sheet had no marks to put in.', 'bad');
      }
    }

    function downloadTemplate() {
      const data = [];
      document.querySelectorAll('#marksTableBody tr[data-student-id]').forEach(row => {
        const entry = {
          student_id: row.dataset.studentId,
          learner_no: row.querySelector('.ms-number')?.textContent.trim() || '',
          learner_name: row.querySelector('.ms-who strong')?.textContent.trim() || '',
        };
        if (paperCount > 0) {
          for (let p = 1; p <= paperCount; p++) entry[`p${p}`] = row.querySelector(`.me-paper-input[data-paper="${p}"]`)?.value || '';
        } else {
          entry.score = row.querySelector('.me-score-input')?.value || '';
        }
        data.push(entry);
      });
      // Title lines first, so the sheet says which class, subject and exam it is for.
      const ws = XLSX.utils.aoa_to_sheet([
        [sheetFor],
        [sheetHow],
        [],
      ]);
      XLSX.utils.sheet_add_json(ws, data, { origin: 'A4' });
      ws['!cols'] = [{ wch: 10 }, { wch: 14 }, { wch: 30 }, { wch: 10 }];
      const wb = XLSX.utils.book_new();
      wb.Props = { Title: sheetFor };
      wb.Custprops = { class_id: String(classId), class_name: @json($className), exam_id: String(examId), exam_name: @json($exam->name), subject_id: String(subjectId), subject_name: subjectName };
      XLSX.utils.book_append_sheet(wb, ws, 'Marks');
      XLSX.writeFile(wb, @json(\Illuminate\Support\Str::slug($className . ' ' . $subject->name . ' ' . $exam->name) . '-marks.xlsx'));
    }

    window.addEventListener('beforeunload', e => {
      if (modifiedInputs.size > 0) { e.preventDefault(); e.returnValue = ''; }
    });
  </script>
@endsection
