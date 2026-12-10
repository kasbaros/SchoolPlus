@extends('layouts/contentNavbarLayout')

@section('title', 'Topic scores - Academics')

@section('content')
<style>
  .ts-filters { display: flex; flex-wrap: wrap; gap: .5rem; align-items: end; margin-bottom: 1rem; }
  .ts-filters label { display: grid; gap: .25rem; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); }
  .ts-filters select { min-width: 190px; }
  .ts-key { display: flex; flex-wrap: wrap; gap: .4rem .9rem; align-items: center; margin: 0 0 1rem; font-size: .8125rem; color: var(--tk-ink-2); }
  .ts-key b { display: inline-grid; place-items: center; width: 22px; height: 22px; margin-right: .3rem; border-radius: 6px; font-size: .75rem; color: #fff; }
  .ts-s1 { background: #b45309; } .ts-s2 { background: #2563eb; } .ts-s3 { background: #047857; }

  .ts-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 1rem; align-items: start; }
  .ts-side { position: sticky; top: 84px; }
  @media (max-width: 1099.98px) { .ts-layout { grid-template-columns: 1fr; } .ts-side { position: static; order: -1; } }

  .ts-topics { margin: 0; padding: 0; list-style: none; counter-reset: t; }
  .ts-topics li { display: grid; grid-template-columns: 22px minmax(0, 1fr) auto; gap: .5rem; align-items: start; padding: .45rem 0; border-bottom: 1px solid var(--tk-border); font-size: .875rem; }
  .ts-topics li:last-child { border-bottom: 0; }
  .ts-topics .n { font-weight: 700; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .ts-topics details summary { list-style: none; cursor: pointer; color: var(--tk-ink-3); padding: 0 .2rem; border-radius: 6px; }
  .ts-topics details summary::-webkit-details-marker { display: none; }
  .ts-topics details[open] { grid-column: 1 / -1; }
  .ts-topics details[open] summary { display: none; }
  .ts-edit { display: grid; gap: .4rem; margin-top: .4rem; }
  .ts-edit .row-acts { display: flex; gap: .4rem; flex-wrap: wrap; }
  .ts-add textarea { width: 100%; min-height: 84px; resize: vertical; }
  .ts-add .sp-hint { margin: .35rem 0 .5rem; }

  .ts-table-wrap { overflow-x: auto; }
  .ts-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .875rem; }
  .ts-table th, .ts-table td { padding: .45rem .6rem; border-bottom: 1px solid var(--tk-border); white-space: nowrap; }
  .ts-table thead th { position: sticky; top: 0; background: var(--tk-surface-2); font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); text-align: center; }
  .ts-table th.who, .ts-table td.who { position: sticky; left: 0; z-index: 1; background: var(--tk-raised); text-align: left; min-width: 190px; }
  .ts-table thead th.who { background: var(--tk-surface-2); z-index: 2; }
  .ts-table td.who strong { display: block; font-weight: 600; color: var(--tk-ink); }
  .ts-table td.who span { font-size: .75rem; color: var(--tk-ink-3); }
  .ts-table td { text-align: center; }
  .ts-table tfoot td { font-size: .75rem; color: var(--tk-ink-3); border-bottom: 0; }

  .ts-cell { display: inline-flex; gap: 2px; padding: 2px; border-radius: 8px; background: var(--tk-surface-2); }
  .ts-cell button { width: 26px; height: 26px; border: 0; border-radius: 6px; background: transparent; font-weight: 700; font-size: .8125rem; color: var(--tk-ink-3); cursor: pointer; transition: background-color 140ms ease, color 140ms ease, transform 120ms ease; }
  .ts-cell button:hover { background: var(--tk-raised); color: var(--tk-ink); }
  .ts-cell button:active { transform: scale(.94); }
  .ts-cell button:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 1px; }
  .ts-cell button[aria-pressed="true"] { color: #fff; }
  .ts-cell button[data-v="1"][aria-pressed="true"] { background: #b45309; }
  .ts-cell button[data-v="2"][aria-pressed="true"] { background: #2563eb; }
  .ts-cell button[data-v="3"][aria-pressed="true"] { background: #047857; }
  .ts-cell.is-saving { opacity: .55; }
  .ts-cell.is-error { box-shadow: 0 0 0 2px var(--tk-bad); }
  .ts-cell:disabled, .ts-cell[aria-disabled="true"] button { cursor: default; }
  .ts-avg { font-variant-numeric: tabular-nums; font-weight: 700; }
  .ts-avg small { display: block; font-weight: 500; font-size: .6875rem; color: var(--tk-ink-3); }
  #tsLive:empty { display: none; }
  #tsLive { margin-bottom: 1rem; }
</style>

@php
  $levelShort = [11 => 'S1', 12 => 'S2', 13 => 'S3', 14 => 'S4'];
  $termLabel = $term ? trim($term->type . ' ' . $term->academic_year) : '';
  $bandFor = fn($avg) => \App\Services\exams\AssessmentRules::topicBand($avg);
@endphp

<div class="sp-page">
  <x-sp.page-header eyebrow="Academics · O-level" title="Topic scores"
    lede="Score each learner 1, 2 or 3 on every topic taught this term. Each subject's average feeds the continuous assessment on the term report.">
    <x-slot:actions>
      <a href="{{ route('report-cards.index') }}" class="sp-button sp-quiet"><i class="bx bx-file" aria-hidden="true"></i> Report cards</a>
    </x-slot:actions>
  </x-sp.page-header>

  @if (session('status'))
    <div class="sp-note" role="status" style="background: var(--tk-ok-soft); color: var(--tk-ok); margin-bottom: 1rem;">
      <i class="bx bx-check-circle" aria-hidden="true"></i><div>{{ session('status') }}</div>
    </div>
  @endif
  @if (isset($errors) && $errors->any())
    <div class="sp-note" role="alert" style="background: var(--tk-bad-soft); color: var(--tk-bad); margin-bottom: 1rem;">
      <i class="bx bx-error-circle" aria-hidden="true"></i><div>{{ $errors->first() }}</div>
    </div>
  @endif
  <div id="tsLive" class="sp-note" role="alert" aria-live="assertive" style="background: var(--tk-bad-soft); color: var(--tk-bad);"></div>

  @if ($classes->isEmpty())
    <x-sp.empty icon="bx-buildings" title="No S1 to S4 classes yet" text="Topic scores are for O-level classes. Add those classes first." />
  @else
    <form method="GET" action="{{ route('topic-scores.index') }}" class="ts-filters" id="tsFilters">
      <label>Class
        <select name="class" class="sp-ctl form-select">
          <option value="">Choose a class</option>
          @foreach ($classes as $k)
            <option value="{{ $k->id }}" @selected($class?->id === $k->id)>{{ $k->display_name ?? $k->name_level ?? $k->name }} ({{ $k->students_count }})</option>
          @endforeach
        </select>
      </label>
      <label>Subject
        <select name="subject" class="sp-ctl form-select">
          <option value="">Choose a subject</option>
          @foreach ($subjects as $s)
            <option value="{{ $s->id }}" @selected($subject?->id === $s->id)>{{ $s->name }}</option>
          @endforeach
        </select>
      </label>
      <label>Term
        <select name="term" class="sp-ctl form-select">
          @foreach ($terms as $t)
            <option value="{{ $t->id }}" @selected($term?->id === $t->id)>{{ $t->type }} {{ $t->academic_year }}{{ $t->is_current ? ' · current' : '' }}</option>
          @endforeach
        </select>
      </label>
      <noscript><button class="sp-button sp-go" type="submit">Show</button></noscript>
    </form>

    <p class="ts-key" aria-label="What the scores mean">
      @foreach ($scoreLabels as $v => $label)
        <span><b class="ts-s{{ $v }}">{{ $v }}</b>{{ $label }}</span>
      @endforeach
      <span class="sp-muted">Click a score again to clear it.</span>
    </p>

    @if (!$class || !$subject)
      <x-sp.empty icon="bx-list-check" title="Pick a class and a subject" text="You'll see that subject's topics for the term, and every learner in the class who takes it." />
    @else
      <div class="ts-layout">
        <div>
          @if ($topics->isEmpty())
            <x-sp.empty icon="bx-list-plus" :title="'No ' . $subject->name . ' topics for ' . ($levelShort[$class->level] ?? 'this class') . ', ' . $term->type . ' yet'"
              text="Add the topics you teach this term in the Topics box. They're kept for next year's {{ $levelShort[$class->level] ?? 'class' }} too." />
          @elseif ($learners->isEmpty())
            <x-sp.empty icon="bx-user-x" :title="'No learners in ' . ($class->display_name ?? $class->name) . ' take ' . $subject->name" text="Check the class list or the learners' subjects." />
          @else
            <x-sp.box :title="$subject->name . ' · ' . ($class->display_name ?? $class->name) . ' · ' . $termLabel" id="tsGridH">
              <x-slot:actions><span class="sp-muted" style="font-size:.8125rem;">{{ $learners->count() }} {{ str('learner')->plural($learners->count()) }}</span></x-slot:actions>
              <div class="ts-table-wrap">
                <table class="ts-table" data-term="{{ $term->id }}">
                  <thead>
                    <tr>
                      <th class="who" scope="col">Learner</th>
                      @foreach ($topics as $i => $topic)
                        <th scope="col" title="{{ $topic->name }}">Topic {{ $i + 1 }}</th>
                      @endforeach
                      <th scope="col">Average</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($learners as $l)
                      @php
                        $row = $grid[$l->id] ?? [];
                        $vals = array_values(array_intersect_key($row, array_flip($topics->pluck('id')->all())));
                        $avg = $vals ? array_sum($vals) / count($vals) : null;
                      @endphp
                      <tr data-student="{{ $l->id }}">
                        <td class="who"><strong>{{ trim($l->first_name . ' ' . $l->surname) }}</strong><span>{{ $l->student_code }}</span></td>
                        @foreach ($topics as $i => $topic)
                          @php $v = $row[$topic->id] ?? null; @endphp
                          <td>
                            <span class="ts-cell" role="group" aria-label="{{ trim($l->first_name . ' ' . $l->surname) }}, topic {{ $i + 1 }}" data-topic="{{ $topic->id }}" @if (!$canEdit) aria-disabled="true" @endif>
                              @foreach ([1, 2, 3] as $opt)
                                <button type="button" data-v="{{ $opt }}" aria-pressed="{{ $v === $opt ? 'true' : 'false' }}" title="{{ $scoreLabels[$opt] }}" @disabled(!$canEdit)>{{ $opt }}</button>
                              @endforeach
                            </span>
                          </td>
                        @endforeach
                        <td class="ts-avg" data-avg>
                          @if ($avg !== null){{ number_format($avg, 1) }}<small>{{ $bandFor($avg) }}</small>@else<span class="sp-muted">—</span>@endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                  <tfoot>
                    <tr>
                      <td class="who">Scored</td>
                      @foreach ($topics as $topic)
                        @php $done = collect($grid)->filter(fn($r, $sid) => isset($r[$topic->id]) && $learners->contains('id', $sid))->count(); @endphp
                        <td data-done="{{ $topic->id }}">{{ $done }}/{{ $learners->count() }}</td>
                      @endforeach
                      <td></td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </x-sp.box>
          @endif
        </div>

        <aside class="ts-side">
          <x-sp.box :title="'Topics · ' . ($levelShort[$class->level] ?? '') . ' ' . $term->type" id="tsTopicsH">
            @if ($topics->isNotEmpty())
              <ol class="ts-topics">
                @foreach ($topics as $i => $topic)
                  <li>
                    <span class="n">{{ $i + 1 }}</span>
                    <span>{{ $topic->name }}</span>
                    @if ($canEdit)
                      <details>
                        <summary aria-label="Edit topic {{ $i + 1 }}"><i class="bx bx-dots-horizontal-rounded" aria-hidden="true"></i></summary>
                        <form method="POST" action="{{ route('topic-scores.topics.rename', $topic->id) }}" class="ts-edit">
                          @csrf @method('PUT')
                          <input class="sp-ctl form-control" name="name" value="{{ $topic->name }}" maxlength="160" required aria-label="Topic name">
                          <div class="row-acts">
                            <button class="sp-button sp-go sp-sm" type="submit">Rename</button>
                          </div>
                        </form>
                        <form method="POST" action="{{ route('topic-scores.topics.destroy', $topic->id) }}" class="ts-edit"
                              onsubmit="return confirm('Remove “{{ addslashes($topic->name) }}”? Its scores for every term and year go with it.');">
                          @csrf @method('DELETE')
                          <div class="row-acts"><button class="sp-button sp-danger sp-sm" type="submit">Remove topic</button></div>
                        </form>
                      </details>
                    @endif
                  </li>
                @endforeach
              </ol>
            @endif
            @if ($canEdit)
              <form method="POST" action="{{ route('topic-scores.topics.store') }}" class="ts-add" style="{{ $topics->isNotEmpty() ? 'margin-top:.9rem;' : '' }}">
                @csrf
                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                <input type="hidden" name="class_id" value="{{ $class->id }}">
                <input type="hidden" name="term_id" value="{{ $term->id }}">
                <label for="tsNames" class="sp-lbl" style="font-weight:600;">Add topics</label>
                <p class="sp-hint">One per line. Paste straight from the NCDC syllabus or your scheme of work.</p>
                <textarea id="tsNames" name="names" class="sp-ctl form-control" required placeholder="Nouns and pronouns&#10;Writing a formal letter"></textarea>
                <button class="sp-button sp-go" type="submit" style="margin-top:.5rem; width:100%;">Add topics</button>
              </form>
            @endif
          </x-sp.box>
        </aside>
      </div>
    @endif
  @endif
</div>
@endsection

@section('page-script')
<script>
(() => {
  const filters = document.getElementById('tsFilters');
  filters?.querySelectorAll('select').forEach(s => s.addEventListener('change', () => filters.submit()));

  const table = document.querySelector('.ts-table');
  if (!table) return;
  const termId = table.dataset.term;
  const token = document.querySelector('meta[name="csrf-token"]').content;
  const live = document.getElementById('tsLive');
  const bands = @json(config('assessment.o_level.topic_bands'));
  const total = table.querySelectorAll('tbody tr').length;

  const bandFor = avg => (bands.find(b => Math.round(avg * 100) / 100 >= b.min) || {}).label || '';

  function refreshRow(tr) {
    const vals = [...tr.querySelectorAll('button[aria-pressed="true"]')].map(b => +b.dataset.v);
    const cell = tr.querySelector('[data-avg]');
    if (!vals.length) { cell.innerHTML = '<span class="sp-muted">—</span>'; return; }
    const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
    cell.innerHTML = `${avg.toFixed(1)}<small>${bandFor(avg)}</small>`;
  }

  function refreshDone(topicId) {
    const n = table.querySelectorAll(`.ts-cell[data-topic="${topicId}"] button[aria-pressed="true"]`).length;
    const cell = table.querySelector(`[data-done="${topicId}"]`);
    if (cell) cell.textContent = `${n}/${total}`;
  }

  table.addEventListener('click', async e => {
    const btn = e.target.closest('.ts-cell button');
    if (!btn || btn.disabled) return;
    const group = btn.parentElement;
    const tr = group.closest('tr');
    const before = [...group.querySelectorAll('button')].map(b => b.getAttribute('aria-pressed'));
    const clearing = btn.getAttribute('aria-pressed') === 'true';

    // Show the change at once; undo it if saving fails.
    group.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', !clearing && b === btn ? 'true' : 'false'));
    refreshRow(tr);
    refreshDone(group.dataset.topic);
    group.classList.add('is-saving');
    group.classList.remove('is-error');

    try {
      const res = await fetch(@json(route('topic-scores.score')), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify({ topic_id: group.dataset.topic, student_id: tr.dataset.student, term_id: termId, score: clearing ? null : +btn.dataset.v }),
      });
      if (!res.ok) throw new Error((await res.json().catch(() => ({}))).message || 'The score was not saved.');
      live.textContent = '';
    } catch (err) {
      group.querySelectorAll('button').forEach((b, i) => b.setAttribute('aria-pressed', before[i]));
      refreshRow(tr);
      refreshDone(group.dataset.topic);
      group.classList.add('is-error');
      live.textContent = `${err.message} Check your connection and try again.`;
    } finally {
      group.classList.remove('is-saving');
    }
  });
})();
</script>
@endsection
