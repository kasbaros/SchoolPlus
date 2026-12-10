@extends('layouts/contentNavbarLayout')

@section('title', 'Projects - Academics')

@section('content')
<style>
  .pj-classes { margin-bottom: 1rem; overflow-x: auto; scrollbar-width: none; }
  .pj-classes::-webkit-scrollbar { display: none; }
  .pj-classes .lvl { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; color: var(--tk-primary); }
  .pj-classes .n { font-size: .75rem; color: var(--tk-ink-3); font-weight: 500; }

  .pj-top { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) minmax(0, 2fr); gap: .75rem; margin-bottom: 1rem; }
  .pj-stat { padding: .8rem 1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); }
  .pj-stat b { display: block; font-size: 1.35rem; font-weight: 700; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .pj-stat span { font-size: .75rem; color: var(--tk-ink-3); }
  .pj-stat.is-warn b { color: var(--tk-warn); }
  .pj-theme { display: grid; gap: .35rem; padding: .8rem 1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); }
  .pj-theme label { font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); }
  .pj-theme .row-in { display: flex; gap: .4rem; }
  .pj-theme input { flex: 1; min-width: 0; }
  @media (max-width: 991.98px) { .pj-top { grid-template-columns: repeat(3, minmax(0, 1fr)); } .pj-theme { grid-column: 1 / -1; } }

  .pj-table { width: 100%; font-size: .875rem; margin: 0; }
  .pj-table th, .pj-table td { padding: .6rem .9rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; }
  .pj-table thead th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); background: var(--tk-surface-2); white-space: nowrap; }
  .pj-table tbody tr:last-child td { border-bottom: 0; }
  .pj-who strong { display: block; font-weight: 600; color: var(--tk-ink); }
  .pj-who span, .pj-sub { font-size: .75rem; color: var(--tk-ink-3); }
  .pj-title { max-width: 320px; }
  .pj-title .none { color: var(--tk-ink-3); font-style: italic; }
  .pj-phases { display: inline-flex; gap: 3px; }
  .pj-phases i { display: inline-grid; place-items: center; width: 22px; height: 22px; border-radius: 6px; font-style: normal; font-size: .75rem; font-weight: 700; background: var(--tk-surface-2); color: var(--tk-ink-3); }
  .pj-phases i.l4 { background: #047857; color: #fff; } .pj-phases i.l3 { background: #2563eb; color: #fff; }
  .pj-phases i.l2 { background: #b45309; color: #fff; } .pj-phases i.l1 { background: #b91c1c; color: #fff; }
  .pj-ach { font-weight: 700; font-variant-numeric: tabular-nums; text-align: right; }
  .pj-table-wrap { overflow-x: auto; }
  @media (max-width: 767.98px) { .pj-hide-sm { display: none; } }

  .pj-scores { display: grid; gap: .6rem; }
  .pj-score-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .75rem; align-items: center; }
  .pj-score-row span { font-size: .8125rem; color: var(--tk-ink-2); }
  .pj-seg { display: inline-flex; gap: 2px; padding: 2px; border-radius: 8px; background: var(--tk-surface-2); }
  .pj-seg label { margin: 0; }
  .pj-seg input { position: absolute; opacity: 0; pointer-events: none; }
  .pj-seg span { display: inline-grid; place-items: center; min-width: 30px; height: 28px; padding: 0 .4rem; border-radius: 6px; font-size: .8125rem; font-weight: 700; color: var(--tk-ink-3); cursor: pointer; transition: background-color 140ms ease, color 140ms ease; }
  .pj-seg input:checked + span { background: var(--tk-primary); color: var(--tk-primary-ink, #fff); }
  .pj-seg input:focus-visible + span { outline: 2px solid var(--tk-primary); outline-offset: 1px; }
  .pj-grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
  @media (max-width: 575.98px) { .pj-grid2 { grid-template-columns: 1fr; } }
  .pj-form label.f { display: block; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); margin-bottom: .25rem; }
  .pj-form .f-gap { margin-top: .85rem; }
</style>

@php
  $levelShort = [13 => 'S3', 14 => 'S4'];
  $missing = $counts['learners'] - $counts['assessed'];
@endphp

<div class="sp-page">
  <x-sp.page-header eyebrow="Academics · S3–S4" title="Projects"
    lede="Each learner does one integrated project across S3 and S4 on UNEB's theme. UNEB reports the project achievement separately and doesn't grade a candidate without one.">
    <x-slot:actions>
      <a href="{{ route('topic-scores.index') }}" class="sp-button sp-quiet"><i class="bx bx-list-check" aria-hidden="true"></i> Topic scores</a>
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

  @if ($classes->isEmpty())
    <x-sp.empty icon="bx-buildings" title="No S3 or S4 classes yet" text="Projects start in S3. Add those classes first." />
  @else
    <div class="pj-classes">
      <nav class="sp-seg" aria-label="Pick a class">
        @foreach ($classes as $k)
          <a href="{{ route('projects.index', ['class' => $k->id]) }}" @if ($class && $class->id === $k->id) aria-current="page" @endif>
            <span class="lvl">{{ $levelShort[(int) $k->level] ?? '' }}</span>
            {{ trim(\Illuminate\Support\Str::after($k->display_name ?? $k->name, $k->level_name)) ?: ($k->display_name ?? $k->name) }}
            <span class="n">{{ $k->students_count }}</span>
          </a>
        @endforeach
      </nav>
    </div>

    @if ($roster->isEmpty())
      <x-sp.empty icon="bx-user-x" :title="'No learners in ' . ($class->display_name ?? $class->name)" text="Add learners to this class, then come back to track their projects." />
    @else
      <div class="pj-top">
        <div class="pj-stat"><b>{{ $counts['learners'] }}</b><span>Learners · {{ $cohort }} cohort</span></div>
        <div class="pj-stat"><b>{{ $counts['titled'] }}</b><span>Have a project title</span></div>
        <div class="pj-stat {{ $missing > 0 ? 'is-warn' : '' }}"><b>{{ $counts['assessed'] }}<small style="font-size:.8rem; font-weight:500; color:var(--tk-ink-3);"> / {{ $counts['learners'] }}</small></b><span>Assessed{{ $missing > 0 ? ' · ' . $missing . ' still need a score' : '' }}</span></div>
        @if ($canEdit)
          <form class="pj-theme" method="POST" action="{{ route('projects.theme', $class->id) }}">
            @csrf
            <label for="pjTheme">UNEB theme for this cohort</label>
            <div class="row-in">
              <input id="pjTheme" name="theme" class="sp-ctl form-control" value="{{ $theme }}" maxlength="255" required placeholder="e.g. Utilisation of available resources for community development">
              <button class="sp-button sp-go" type="submit">Apply to class</button>
            </div>
          </form>
        @else
          <div class="pj-theme"><label>UNEB theme for this cohort</label><div>{{ $theme ?: 'Not set' }}</div></div>
        @endif
      </div>

      <x-sp.box :title="($class->display_name ?? $class->name) . ' projects'" id="pjListH">
        <div class="pj-table-wrap">
          <table class="pj-table">
            <thead>
              <tr>
                <th scope="col">Learner</th>
                <th scope="col">Project</th>
                <th scope="col" class="pj-hide-sm">Supervisor</th>
                <th scope="col">Stage</th>
                <th scope="col" class="pj-hide-sm" title="{{ implode(' · ', $phases) }}">Phases</th>
                <th scope="col" style="text-align:right;">Achievement</th>
                @if ($canEdit)<th scope="col"><span class="visually-hidden">Edit</span></th>@endif
              </tr>
            </thead>
            <tbody>
              @foreach ($roster as $row)
                @php
                  $s = $row['student'];
                  $p = $row['project'];
                  $stage = $p?->stage ?? 'not_started';
                  $pill = ['not_started' => 'off', 'assessed' => 'on'][$stage] ?? 'info';
                  $name = trim($s->first_name . ' ' . $s->surname);
                @endphp
                <tr>
                  <td class="pj-who"><strong>{{ $name }}</strong><span>{{ $s->student_code }}</span></td>
                  <td class="pj-title">
                    @if ($p?->title){{ $p->title }}@else<span class="none">No title yet</span>@endif
                    @if ($p?->group_name)<div class="pj-sub">Group: {{ $p->group_name }}</div>@endif
                  </td>
                  <td class="pj-hide-sm">{{ $p?->supervisor?->name ?? '—' }}</td>
                  <td><span class="sp-pill {{ $pill }}">{{ $stages[$stage] ?? $stage }}</span></td>
                  <td class="pj-hide-sm">
                    <span class="pj-phases">
                      @foreach ($phases as $key => $label)
                        @php $v = $p?->phase_scores[$key] ?? null; @endphp
                        <i class="{{ $v ? 'l' . $v : '' }}" title="{{ $label }}: {{ $v ? $v . ' ' . ($levels[$v] ?? '') : 'not scored' }}">{{ $v ?: '·' }}</i>
                      @endforeach
                    </span>
                  </td>
                  <td class="pj-ach">{{ $p?->achievement !== null ? rtrim(rtrim(number_format($p->achievement, 1), '0'), '.') . '%' : '—' }}</td>
                  @if ($canEdit)
                    <td style="text-align:right;">
                      <button type="button" class="sp-button sp-quiet sp-sm" data-pj-edit
                        data-student="{{ $s->id }}" data-name="{{ $name }}"
                        data-project="{{ json_encode($p?->only(['theme', 'title', 'group_name', 'supervisor_id', 'stage', 'phase_scores', 'notes'])) }}">
                        {{ $p ? 'Edit' : 'Set up' }}
                      </button>
                    </td>
                  @endif
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </x-sp.box>
    @endif
  @endif
</div>

@if ($canEdit && $class)
  <div class="modal fade sp-dialog" id="pjModal" tabindex="-1" aria-labelledby="pjModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <form class="modal-content pj-form" method="POST" id="pjForm" data-action="{{ route('projects.save', '__ID__') }}">
        @csrf
        <div class="modal-header">
          <div>
            <h2 class="modal-title" id="pjModalTitle">Project</h2>
            <p>Score each phase on the NCDC rubric once the learner has done it. Scoring all three marks the project assessed.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <label class="f" for="pjFTheme">Theme</label>
          <input id="pjFTheme" name="theme" class="sp-ctl form-control" maxlength="255">

          <label class="f f-gap" for="pjFTitle">Project title</label>
          <input id="pjFTitle" name="title" class="sp-ctl form-control" maxlength="255" placeholder="What the learner is making or solving">

          <div class="pj-grid2 f-gap">
            <div>
              <label class="f" for="pjFGroup">Group <span style="font-weight:400;">(blank if individual)</span></label>
              <input id="pjFGroup" name="group_name" class="sp-ctl form-control" maxlength="120">
            </div>
            <div>
              <label class="f" for="pjFSup">Supervisor</label>
              <select id="pjFSup" name="supervisor_id" class="sp-ctl form-select">
                <option value="">None</option>
                @foreach ($supervisors as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
              </select>
            </div>
          </div>

          <label class="f f-gap" for="pjFStage">Stage</label>
          <select id="pjFStage" name="stage" class="sp-ctl form-select">
            @foreach ($stages as $key => $label)
              @continue($key === 'assessed')
              <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
          </select>

          <div class="f-gap">
            <span class="f" style="display:block; font-size:.75rem; font-weight:600; color:var(--tk-ink-3); margin-bottom:.4rem;">
              Phase scores ({{ collect($levels)->map(fn($l, $v) => "$v $l")->implode(' · ') }})
            </span>
            <div class="pj-scores">
              @foreach ($phases as $key => $label)
                <div class="pj-score-row" role="radiogroup" aria-label="{{ $label }}">
                  <span>{{ $label }}</span>
                  <span class="pj-seg">
                    <label><input type="radio" name="phase_scores[{{ $key }}]" value=""><span title="Not scored">–</span></label>
                    @foreach (array_reverse(array_keys($levels)) as $v)
                      <label><input type="radio" name="phase_scores[{{ $key }}]" value="{{ $v }}"><span title="{{ $levels[$v] }}">{{ $v }}</span></label>
                    @endforeach
                  </span>
                </div>
              @endforeach
            </div>
          </div>

          <label class="f f-gap" for="pjFNotes">Notes</label>
          <textarea id="pjFNotes" name="notes" class="sp-ctl form-control" rows="3" maxlength="2000" placeholder="Progress, evidence seen, what's still missing"></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="sp-button sp-go">Save project</button>
        </div>
      </form>
    </div>
  </div>
@endif
@endsection

@section('page-script')
<script>
(() => {
  const modalEl = document.getElementById('pjModal');
  if (!modalEl) return;
  const form = document.getElementById('pjForm');
  const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  const classTheme = document.getElementById('pjTheme')?.value || '';

  document.querySelectorAll('[data-pj-edit]').forEach(btn => btn.addEventListener('click', () => {
    const p = JSON.parse(btn.dataset.project || 'null') || {};
    form.action = form.dataset.action.replace('__ID__', btn.dataset.student);
    document.getElementById('pjModalTitle').textContent = `${btn.dataset.name}'s project`;
    form.elements['theme'].value = p.theme ?? classTheme;
    form.elements['title'].value = p.title ?? '';
    form.elements['group_name'].value = p.group_name ?? '';
    form.elements['supervisor_id'].value = p.supervisor_id ?? '';
    form.elements['stage'].value = (p.stage && p.stage !== 'assessed') ? p.stage : (p.stage === 'assessed' ? 'report' : 'not_started');
    form.elements['notes'].value = p.notes ?? '';
    form.querySelectorAll('.pj-score-row').forEach(row => {
      const key = row.querySelector('input').name.match(/\[(.+)\]/)[1];
      const v = (p.phase_scores || {})[key];
      row.querySelectorAll('input').forEach(i => { i.checked = String(i.value) === String(v ?? ''); });
    });
    modal.show();
  }));
})();
</script>
@endsection
