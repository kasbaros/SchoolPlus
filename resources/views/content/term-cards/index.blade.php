@extends('layouts/contentNavbarLayout')

@section('title', 'Report cards - Academics')

@section('content')
<style>
  .rcx-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; margin-bottom: 1rem; }
  .rcx-bar .sp-ctl { min-width: 200px; }
  .rcx-bar label { display: block; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); margin-bottom: .25rem; }
  .rcx-classes { flex: 1; min-width: 0; overflow-x: auto; scrollbar-width: none; }
  .rcx-classes::-webkit-scrollbar { display: none; }
  .rcx-classes .lvl { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; color: var(--tk-primary); }
  .rcx-classes .n { font-size: .75rem; color: var(--tk-ink-3); font-weight: 500; }

  .rcx-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
  .rcx-stat { padding: .8rem 1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); }
  .rcx-stat b { display: block; font-size: 1.35rem; font-weight: 700; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .rcx-stat b small { font-size: .8rem; font-weight: 500; color: var(--tk-ink-3); }
  .rcx-stat span { font-size: .75rem; color: var(--tk-ink-3); }
  .rcx-stat.is-warn b { color: var(--tk-warn); }
  @media (max-width: 767.98px) { .rcx-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

  .rcx-actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; padding: .85rem 1rem; margin-bottom: 1rem; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); }
  .rcx-actions .sp-hint { flex: 1 1 260px; }

  .rcx-table { width: 100%; font-size: .875rem; margin: 0; }
  .rcx-table th, .rcx-table td { padding: .6rem .9rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; }
  .rcx-table thead th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); background: var(--tk-surface-2); position: sticky; top: 0; z-index: 1; }
  .rcx-table tbody tr:last-child td { border-bottom: 0; }
  .rcx-table tbody tr:hover td { background: var(--tk-surface-2); }
  .rcx-who { display: flex; align-items: center; gap: .65rem; }
  .rcx-who img, .rcx-who .ph { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; flex: none; }
  .rcx-who .ph { display: grid; place-items: center; background: var(--tk-surface-2); color: var(--tk-ink-3); font-size: .75rem; font-weight: 700; }
  .rcx-who strong { display: block; font-weight: 600; color: var(--tk-ink); }
  .rcx-who span { font-size: .75rem; color: var(--tk-ink-3); }
  .rcx-table .num { text-align: right; font-variant-numeric: tabular-nums; }
  .rcx-table .muted { color: var(--tk-ink-3); }
  .rcx-table .go { white-space: nowrap; text-align: right; }
  .rcx-wrap { overflow-x: auto; max-height: 70vh; overflow-y: auto; }

  .rcx-settings .row { --bs-gutter-y: .75rem; }
  .rcx-settings label.f { display: block; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-2); margin-bottom: .3rem; }
  .rcx-settings fieldset { margin-top: 1rem; }
  .rcx-settings legend { font-size: .8125rem; font-weight: 700; color: var(--tk-ink); margin-bottom: .4rem; }
  .rcx-settings .checks { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .25rem 1rem; }
  .rcx-settings .sp-check { height: auto; padding: .3rem 0; font-weight: 500; }
</style>

@php
  $levelLabel = ['primary' => 'Primary', 'o_level' => 'O-level · competence-based', 'a_level' => 'A-level'];
  $rows = collect($cards);
  $assessed = $rows->where('assessed', true);
  $written = $rows->filter(fn($c) => $c['remarks']['class_saved']);
  $photos = $rows->filter(fn($c) => $c['student']->photo);
  $ranked = $level !== 'o_level' && $settings['show_positions'];
  $q = fn($extra = []) => array_merge(['term' => $term?->id, 'class' => $class?->id], $extra);
@endphp

<div class="sp-page">
  <x-sp.page-header eyebrow="Academics" title="Report cards"
    lede="Each learner's term report: every mark of the term, comments, attendance, next term and fees balance, with a QR code that proves the card is genuine.">
    <x-slot:actions>
      @can('enter marks')
        <a href="{{ route('term-cards.comments', $q()) }}" class="sp-button sp-quiet"><i class="bx bx-comment-detail" aria-hidden="true"></i> Comments &amp; photos</a>
      @endcan
      @can('edit school settings')
        <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#rcxSettings"><i class="bx bx-cog" aria-hidden="true"></i> Card settings</button>
      @endcan
    </x-slot:actions>
  </x-sp.page-header>

  @if (session('success'))
    <div class="sp-note" role="status" style="margin-bottom: 1rem;">{{ session('success') }}</div>
  @endif

  @if ($terms->isEmpty() || $classes->isEmpty())
    <x-sp.empty icon="bx-id-card" title="Nothing to report yet" text="Report cards appear once the school has terms, classes and marks." />
  @else
    <div class="rcx-bar">
      <form method="GET" action="{{ route('report-cards.index') }}">
        <input type="hidden" name="class" value="{{ $class?->id }}">
        <label for="rcxTerm">Term</label>
        <select id="rcxTerm" name="term" class="sp-ctl form-select" onchange="this.form.submit()">
          @foreach ($terms as $t)
            <option value="{{ $t->id }}" @selected($term && $term->id === $t->id)>{{ trim($t->type . ' ' . $t->academic_year) }}{{ $t->is_current ? ' (current)' : '' }}</option>
          @endforeach
        </select>
      </form>
      <div class="rcx-classes">
        <nav class="sp-seg" aria-label="Pick a class">
          @foreach ($classes as $k)
            <a href="{{ route('report-cards.index', ['term' => $term?->id, 'class' => $k->id]) }}" @if ($class && $class->id === $k->id) aria-current="page" @endif>
              <span class="lvl">{{ $k->level_name }}</span>
              {{ trim(\Illuminate\Support\Str::after($k->display_name, $k->level_name)) ?: '' }}
              <span class="n">{{ $k->students_count }}</span>
            </a>
          @endforeach
        </nav>
      </div>
    </div>

    @if ($rows->isEmpty())
      <x-sp.empty icon="bx-user-x" :title="'No learners in ' . $class->display_name" text="Add learners to this class first." />
    @else
      <div class="rcx-stats">
        <div class="rcx-stat {{ $assessed->count() < $rows->count() ? 'is-warn' : '' }}"><b>{{ $assessed->count() }}<small> / {{ $rows->count() }}</small></b><span>Learners with marks this term</span></div>
        <div class="rcx-stat"><b>{{ $written->count() }}<small> / {{ $rows->count() }}</small></b><span>Class teacher comments written (the rest use a suggestion)</span></div>
        <div class="rcx-stat"><b>{{ $photos->count() }}<small> / {{ $rows->count() }}</small></b><span>Photos{{ $settings['show_photo'] ? '' : ' (hidden on cards)' }}</span></div>
        <div class="rcx-stat"><b style="font-size: 1rem; padding-top: .35rem;">{{ $levelLabel[$level] ?? '—' }}</b><span>{{ $ranked ? 'Ranked by position' : 'Not ranked' }}</span></div>
      </div>

      <div class="rcx-actions">
        @if ($assessed->isNotEmpty())
          <a class="sp-button sp-go" href="{{ route('term-cards.class-pdf', ['class' => $class->id, 'term' => $term->id]) }}" data-busy="Preparing {{ $assessed->count() }} cards…"><i class="bx bx-download" aria-hidden="true"></i> Download all {{ $assessed->count() }} cards</a>
          <a class="sp-button sp-quiet" href="{{ route('term-cards.summary', ['class' => $class->id, 'term' => $term->id, 'view' => 1]) }}" target="_blank" rel="noopener"><i class="bx bx-table" aria-hidden="true"></i> Class summary sheet</a>
          <p class="sp-hint">One A4 page per learner with marks. Learners without marks are left out. Each card gets a QR code; reprints keep the same code.</p>
        @else
          <p class="sp-hint">No learner in {{ $class->display_name }} has marks for {{ trim($term->type . ' ' . $term->academic_year) }} yet. Enter marks first, then come back for the cards.</p>
        @endif
      </div>

      <x-sp.box :title="$class->display_name . ' · ' . trim($term->type . ' ' . $term->academic_year)" id="rcxListH">
        <div class="rcx-wrap">
          <table class="rcx-table">
            <thead>
              <tr>
                @if ($ranked)<th scope="col" class="num">Pos.</th>@endif
                <th scope="col">Learner</th>
                <th scope="col">Result</th>
                <th scope="col" class="num">Subjects</th>
                <th scope="col">Comments</th>
                <th scope="col"><span class="visually-hidden">Card</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach ($rows->sortBy(fn($c) => $ranked ? ($c['position'] ?? PHP_INT_MAX) : 0) as $c)
                @php $st = $c['student']; @endphp
                <tr>
                  @if ($ranked)<td class="num">{{ $c['position'] ?? '—' }}</td>@endif
                  <td>
                    <div class="rcx-who">
                      @if ($st->photo)
                        <img src="{{ \App\Http\Controllers\others\TermReportCardController::photoUrl($st) }}" alt="">
                      @else
                        <span class="ph" aria-hidden="true">{{ mb_substr($st->first_name, 0, 1) }}{{ mb_substr($st->surname, 0, 1) }}</span>
                      @endif
                      <div><strong>{{ $c['name'] }}</strong><span>{{ $st->student_code }}</span></div>
                    </div>
                  </td>
                  <td>
                    @if ($c['assessed'])
                      {{ $c['overall']['headline'] }}
                    @else
                      <span class="sp-pill off">No marks</span>
                    @endif
                  </td>
                  <td class="num">
                    {{ count($c['rows']) }}@if ($c['not_assessed'])<span class="muted"> of {{ count($c['rows']) + count($c['not_assessed']) }}</span>@endif
                  </td>
                  <td>
                    @if ($c['remarks']['class_saved'] && $c['remarks']['head_saved'])
                      <span class="sp-pill on">Written</span>
                    @elseif ($c['remarks']['class_saved'] || $c['remarks']['head_saved'])
                      <span class="sp-pill info">Partly written</span>
                    @elseif ($c['assessed'])
                      <span class="sp-pill off">Suggested</span>
                    @endif
                  </td>
                  <td class="go">
                    @if ($c['assessed'])
                      <a class="sp-button sp-quiet sp-sm" href="{{ route('term-cards.show', ['student' => $st->id, 'term' => $term->id]) }}">View card</a>
                      <a class="sp-button sp-quiet sp-sm" href="{{ route('term-cards.pdf', ['student' => $st->id, 'term' => $term->id]) }}" aria-label="Download PDF for {{ $c['name'] }}"><i class="bx bx-download" aria-hidden="true"></i></a>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </x-sp.box>
    @endif
  @endif
</div>

@can('edit school settings')
<div class="modal fade sp-dialog" id="rcxSettings" tabindex="-1" aria-labelledby="rcxSettingsTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form class="modal-content rcx-settings" method="POST" action="{{ route('term-cards.settings') }}">
      @csrf
      <div class="modal-header">
        <h2 class="modal-title" id="rcxSettingsTitle">Card settings</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-6">
            <label class="f" for="rcsHead">Head teacher's name</label>
            <input id="rcsHead" name="head_teacher_name" class="sp-ctl form-control" maxlength="160" value="{{ $settings['head_teacher_name'] }}" placeholder="e.g. Mrs. Harriet Namukasa">
          </div>
          <div class="col-md-6">
            <label class="f" for="rcsTitle">Title on the card</label>
            <input id="rcsTitle" name="head_teacher_title" class="sp-ctl form-control" maxlength="60" value="{{ $settings['head_teacher_title'] }}" placeholder="Head teacher">
          </div>
          <div class="col-md-6">
            <label class="f" for="rcsMotto">School motto</label>
            <input id="rcsMotto" name="motto" class="sp-ctl form-control" maxlength="160" value="{{ $settings['motto'] }}">
          </div>
          <div class="col-md-6">
            <label class="f" for="rcsPhone">Phone numbers</label>
            <input id="rcsPhone" name="phone" class="sp-ctl form-control" maxlength="160" value="{{ $settings['phone'] }}" placeholder="0772 000 000 / 0392 000 000">
          </div>
          <div class="col-12">
            <label class="f" for="rcsFoot">Note at the foot of each card</label>
            <input id="rcsFoot" name="footer_note" class="sp-ctl form-control" maxlength="160" value="{{ $settings['footer_note'] }}">
          </div>
        </div>
        <fieldset>
          <legend>Show on the card</legend>
          <div class="checks">
            <label class="sp-check"><input type="checkbox" name="show_photo" value="1" @checked($settings['show_photo'])> Learner's photo</label>
            <label class="sp-check"><input type="checkbox" name="show_attendance" value="1" @checked($settings['show_attendance'])> Attendance</label>
            <label class="sp-check"><input type="checkbox" name="show_fees_balance" value="1" @checked($settings['show_fees_balance'])> Fees balance</label>
            <label class="sp-check"><input type="checkbox" name="show_qr" value="1" @checked($settings['show_qr'])> QR code to verify the card</label>
            <label class="sp-check"><input type="checkbox" name="show_positions" value="1" @checked($settings['show_positions'])> Positions (primary and A-level; O-level is never ranked)</label>
          </div>
        </fieldset>
        <fieldset>
          <legend>Primary final mark</legend>
          <div class="checks">
            <label class="sp-check"><input type="radio" name="primary_final" value="latest" @checked($settings['primary_final'] === 'latest')> The last exam of the term</label>
            <label class="sp-check"><input type="radio" name="primary_final" value="average" @checked($settings['primary_final'] === 'average')> The average of the term's exams</label>
          </div>
        </fieldset>
      </div>
      <div class="modal-footer">
        <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="sp-button sp-go">Save settings</button>
      </div>
    </form>
  </div>
</div>
@endcan

<script>
  // Big class PDFs take a while: show that something is happening.
  document.querySelectorAll('[data-busy]').forEach(function (a) {
    a.addEventListener('click', function () {
      var label = a.innerHTML;
      a.setAttribute('aria-disabled', 'true');
      a.style.pointerEvents = 'none';
      a.textContent = a.dataset.busy;
      setTimeout(function () { a.innerHTML = label; a.removeAttribute('aria-disabled'); a.style.pointerEvents = ''; }, 15000);
    });
  });
</script>
@endsection
