@extends('layouts/contentNavbarLayout')

@section('title', 'Who teaches what')

@section('content')
<style>
  .stt-layout { display: flex; flex-wrap: wrap; gap: 1.25rem; align-items: flex-start; }
  .stt-left { flex: 1 1 13rem; max-width: 15rem; display: flex; flex-direction: column; gap: 1rem; }
  .stt-left .sp-box-body p { margin: 0; font-size: .8125rem; color: var(--tk-ink-2); }
  .stt-classes { display: flex; flex-direction: column; gap: .2rem; padding: .5rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .stt-classes h2 { margin: .35rem .75rem .25rem; font-size: .75rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .stt-classes a { display: flex; flex-direction: column; gap: .1rem; padding: .65rem .8rem; border-radius: 9px; color: var(--tk-ink-2); text-decoration: none; }
  .stt-classes a b { color: var(--tk-ink); font-weight: 600; }
  .stt-classes a small { font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .stt-classes a:hover { background: var(--tk-surface-2); }
  .stt-classes a[aria-current] { background: var(--tk-primary-soft, var(--brand-50)); }
  .stt-classes a[aria-current] b, .stt-classes a[aria-current] small { color: var(--tk-primary-strong, var(--tk-primary)); }
  .stt-classes p { margin: .5rem .75rem; font-size: .75rem; color: var(--tk-ink-3); }

  .stt-main { flex: 999 1 34rem; min-width: 0; display: flex; flex-direction: column; gap: .75rem; }
  .stt-main-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; }
  .stt-main-head h2 { margin: 0; font-size: 1.125rem; font-weight: 700; color: var(--tk-ink); }
  .stt-main-head p { margin: .1rem 0 0; font-size: .8125rem; color: var(--tk-ink-2); }
  .stt-wrap { overflow-x: auto; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .stt-table { width: 100%; min-width: 40rem; border-collapse: collapse; }
  .stt-table th, .stt-table td { padding: .6rem 1rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; font-size: .875rem; text-align: left; }
  .stt-table thead th { background: var(--tk-surface-2); font-size: .75rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .stt-table tbody tr:last-child > * { border-bottom: 0; }
  .stt-table tbody tr:target { background: var(--tk-surface-2); }
  .stt-table .num { text-align: right; font-variant-numeric: tabular-nums; }
  .stt-sub b { display: block; font-weight: 500; color: var(--tk-ink); }
  .stt-sub small { color: var(--tk-ink-3); font-size: .75rem; }
  .stt-who { display: flex; align-items: center; gap: .6rem; flex-wrap: nowrap; }
  .stt-who:has(> details[open]), .stt-who:has(> .stt-suggest), .stt-who:has(> form) { flex-wrap: wrap; }
  .stt-ava { width: 30px; height: 30px; flex: none; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 600; background: var(--tk-primary-soft, var(--brand-50)); color: var(--tk-primary-strong, var(--tk-primary)); }
  .stt-name { display: flex; flex-direction: column; min-width: 0; flex: 1 1 auto; }
  .stt-name b { font-weight: 500; color: var(--tk-ink); }
  .stt-name small { font-size: .75rem; color: var(--tk-ink-3); }
  .stt-none { color: var(--tk-ink-3); }
  .stt-suggest { display: inline-flex; align-items: center; gap: .35rem; min-height: 36px; padding: .3rem .7rem; border-radius: 8px; border: 1px dashed var(--tk-primary); background: transparent; color: var(--tk-primary-strong, var(--tk-primary)); font-size: .8125rem; font-weight: 500; cursor: pointer; }
  .stt-suggest:hover { background: var(--tk-surface-2); }
  .stt-suggest span { color: var(--tk-ink-3); font-weight: 400; }
  .stt-change { margin-left: auto; }
  .stt-change > summary { list-style: none; cursor: pointer; color: var(--tk-primary-strong, var(--tk-primary)); font-size: .8125rem; font-weight: 500; padding: .5rem; border-radius: 6px; }
  .stt-change > summary::-webkit-details-marker { display: none; }
  .stt-change > summary:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .stt-change[open] { flex-basis: 100%; margin-left: 0; }
  .stt-change form { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; padding-top: .25rem; }
  .stt-change select { flex: 1 1 14rem; max-width: 22rem; }
  .stt-flag { display: inline-flex; align-items: center; gap: .3rem; padding: .15rem .55rem; border-radius: 999px; font-size: .75rem; font-weight: 500; white-space: nowrap; }
  .stt-flag.warn { background: var(--tk-warn-soft); color: var(--tk-warn); }
  .stt-flag.ok { background: var(--tk-ok-soft, var(--tk-surface-2)); color: var(--tk-ok); }
  .stt-open { font-size: .8125rem; color: var(--tk-ink-3); }

  .stt-rule { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; padding: .7rem .9rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .stt-rule > div { flex: 1 1 18rem; min-width: 0; }
  .stt-rule h3 { margin: 0; font-size: .875rem; font-weight: 600; color: var(--tk-ink); }
  .stt-rule p { margin: .1rem 0 0; font-size: .8125rem; color: var(--tk-ink-2); line-height: 1.45; }
  .stt-rule small { font-size: .75rem; color: var(--tk-ink-3); }
  .stt-dot { flex: none; width: 9px; height: 9px; border-radius: 50%; background: var(--tk-ink-3); }
  .stt-dot.on { background: var(--tk-ok); }
  .stt-loads { list-style: none; margin: 0; padding: 0; font-size: .875rem; }
  .stt-loads li { display: flex; justify-content: space-between; gap: .5rem; padding: .5rem 0; border-top: 1px solid var(--tk-border); }
  .stt-loads li:first-child { border-top: 0; }
  .stt-loads small { display: block; font-size: .75rem; color: var(--tk-ink-3); }
  .stt-loads .num { font-variant-numeric: tabular-nums; color: var(--tk-ink-2); white-space: nowrap; }
  .stt-yearform { display: flex; gap: .5rem; align-items: center; }
  .stt-yearform .sp-ctl { width: auto; min-width: 7rem; }
  .stt-yearform label { font-size: .8125rem; color: var(--tk-ink-2); }
  .sp-page > .sp-note { margin-bottom: 1rem; }
</style>

@php
  $suggestions = $rows->filter(fn($r) => !$r->teacher_id && $r->suggest)->count();
  $setCount = $rows->whereNotNull('teacher_id')->count();
  $first = fn($name) => explode(' ', (string) $name)[0];
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Academics · Teachers" title="Who teaches what"
    lede="Pick the teacher for each subject in each class. Report cards print their initials, and when the marks rule is on, only that teacher, the DOS and the head teacher can enter the subject’s marks.">
    <x-slot:actions>
      <form method="GET" action="{{ route('subject-teachers.index') }}" class="stt-yearform">
        @if ($class)<input type="hidden" name="class" value="{{ $class->id }}">@endif
        <label for="sttYear">Year</label>
        <select id="sttYear" name="year" class="sp-ctl" onchange="this.form.submit()">
          @foreach ($years as $y)
            <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
          @endforeach
        </select>
        <noscript><button class="sp-button sp-quiet">Show</button></noscript>
      </form>
      @if ($canEdit && $copyFrom)
        <form method="POST" action="{{ route('subject-teachers.copy') }}">
          @csrf
          <input type="hidden" name="from" value="{{ $copyFrom }}">
          <input type="hidden" name="to" value="{{ $year }}">
          @if ($class)<input type="hidden" name="class_id" value="{{ $class->id }}">@endif
          <button class="sp-button sp-quiet"><i class="bx bx-copy" aria-hidden="true"></i> Copy {{ $copyFrom }} to {{ $year }}</button>
        </form>
      @endif
    </x-slot:actions>
  </x-sp.page-header>

  @if ($teachers->isNotEmpty() && $noSignIn > 0)
    <div class="sp-note" role="status">
      <i class="bx bx-info-circle" aria-hidden="true"></i>
      <span>
        <strong>{{ $noSignIn === $teachers->count() ? 'None of your ' . $teachers->count() . ' teachers can sign in yet.' : $noSignIn . ' of your ' . $teachers->count() . ' teachers can’t sign in yet.' }}</strong>
        Until they have an account, the DOS or an admin enters marks for them.
        @can('view users')<a href="{{ url('/users') }}">Add them on the Users page</a>@endcan
      </span>
    </div>
  @endif

  @if ($classes->isEmpty())
    <x-sp.box title="Classes">
      <x-sp.empty icon="bx-book-open" title="No class has subjects yet"
        text="Set up which subjects each class takes first; then you can pick a teacher for each.">
        <a href="{{ url('/subjects') }}" class="sp-button sp-go">Go to Subjects</a>
      </x-sp.empty>
    </x-sp.box>
  @else
  <div class="stt-layout">

    <div class="stt-left">
    <nav class="stt-classes" aria-label="Classes">
      <h2>Classes</h2>
      @foreach ($classes as $c)
        <a href="{{ route('subject-teachers.index', ['class' => $c->id, 'year' => $year]) }}" @if ($class && $c->id === $class->id) aria-current="page" @endif>
          <b>{{ $c->label }}</b>
          <small>{{ $c->set }} of {{ $c->subjects }} subjects set</small>
        </a>
      @endforeach
      <p>Classes with no subjects set up are not listed. <a href="{{ url('/subjects') }}">Subjects</a></p>
    </nav>

      <x-sp.box title="Heaviest loads in {{ $year }}" id="sttLoadH">
        @if ($heaviest->isEmpty())
          <p class="m-0">No subject teachers set for {{ $year }} yet.</p>
        @else
          <ul class="stt-loads">
            @foreach ($heaviest as $l)
              <li>
                <span>{{ $l->teacher->name }}<small>{{ $l->subjects }} {{ $l->subjects === 1 ? 'subject' : 'subjects' }}</small></span>
                <span class="num">{{ $l->periods }} periods</span>
              </li>
            @endforeach
          </ul>
        @endif
      </x-sp.box>
    </div>

    <section class="stt-main" aria-labelledby="sttClassH">
      <div class="stt-main-head">
        <div>
          <h2 id="sttClassH">{{ $class->label }}</h2>
          <p>{{ $setCount }} of {{ $rows->count() }} subjects have a teacher in {{ $year }}@if ($classTeacher) · class teacher {{ $classTeacher->name }}@endif</p>
        </div>
        @if ($canEdit && $suggestions > 0)
          <form method="POST" action="{{ route('subject-teachers.suggestions') }}">
            @csrf
            <input type="hidden" name="class_id" value="{{ $class->id }}">
            <input type="hidden" name="year" value="{{ $year }}">
            <button class="sp-button sp-go">Use {{ $suggestions === 1 ? 'the suggestion' : 'all ' . $suggestions . ' suggestions' }}</button>
          </form>
        @endif
      </div>

      <div class="stt-rule" role="group" aria-labelledby="sttRuleH">
        <span class="stt-dot {{ $ruleOn ? 'on' : '' }}" aria-hidden="true"></span>
        <div>
          <h3 id="sttRuleH">Marks entry rule: {{ $ruleOn ? 'only the subject’s teacher' : 'off' }}</h3>
          <p>{{ $ruleOn ? 'Where a subject has a teacher, only they enter its marks.' : 'Anyone allowed to enter marks can enter any subject’s marks.' }} The DOS, the head teacher and admins always can, and a subject with no teacher stays open.</p>
        </div>
        @if ($canRule)
          <form method="POST" action="{{ route('subject-teachers.rule') }}">
            @csrf
            <input type="hidden" name="on" value="{{ $ruleOn ? 0 : 1 }}">
            <input type="hidden" name="year" value="{{ $year }}">
            @if ($class)<input type="hidden" name="class_id" value="{{ $class->id }}">@endif
            <button class="sp-button sp-sm {{ $ruleOn ? 'sp-quiet' : 'sp-go' }}">{{ $ruleOn ? 'Turn off' : 'Turn on' }}</button>
          </form>
        @else
          <small>The DOS or the head teacher can change this.</small>
        @endif
      </div>

      <div class="stt-wrap">
        <table class="stt-table">
          <thead>
            <tr>
              <th scope="col" style="width:26%">Subject</th>
              <th scope="col" style="width:46%">Teacher</th>
              <th scope="col" class="num" style="width:9%">Periods</th>
              <th scope="col" style="width:19%">Marks entry</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($rows as $row)
              @php
                $matchIds = $row->others->pluck('id')->push($row->suggest?->id)->push($row->teacher_id)->filter()->all();
              @endphp
              <tr id="sub-{{ $row->id }}">
                <th scope="row" class="stt-sub"><b>{{ $row->name }}</b>@if ($row->code)<small>{{ $row->code }}</small>@endif</th>
                <td>
                  <div class="stt-who">
                    @if ($row->teacher)
                      <span class="stt-ava" aria-hidden="true">{{ $row->teacher->initials }}</span>
                      <span class="stt-name">
                        <b>{{ $row->teacher->name }}</b>
                        <small>{{ $row->teacher->department ?: 'No department' }}@if (($loads[$row->teacher->id]['subjects'] ?? 0) > 1) · {{ $loads[$row->teacher->id]['subjects'] }} subjects this year @endif</small>
                      </span>
                    @else
                      <span class="stt-none">Not set</span>
                      @if ($canEdit && $row->suggest)
                        <form method="POST" action="{{ route('subject-teachers.assign') }}">
                          @csrf
                          <input type="hidden" name="class_id" value="{{ $class->id }}">
                          <input type="hidden" name="subject_id" value="{{ $row->id }}">
                          <input type="hidden" name="year" value="{{ $year }}">
                          <input type="hidden" name="teacher_id" value="{{ $row->suggest->id }}">
                          <button class="stt-suggest">Use {{ $row->suggest->name }} <span>· teaches {{ $row->name }}</span></button>
                        </form>
                      @elseif (!$row->suggest)
                        <small class="stt-open">No teacher lists this subject</small>
                      @endif
                    @endif

                    @if ($canEdit)
                      <details class="stt-change">
                        <summary>{{ $row->teacher ? 'Change' : 'Pick…' }}<span class="visually-hidden"> the {{ $row->name }} teacher</span></summary>
                        <form method="POST" action="{{ route('subject-teachers.assign') }}">
                          @csrf
                          <input type="hidden" name="class_id" value="{{ $class->id }}">
                          <input type="hidden" name="subject_id" value="{{ $row->id }}">
                          <input type="hidden" name="year" value="{{ $year }}">
                          <label class="visually-hidden" for="t-{{ $row->id }}">Teacher for {{ $row->name }}</label>
                          <select id="t-{{ $row->id }}" name="teacher_id" class="sp-ctl">
                            <option value="">No teacher set</option>
                            @if (count($matchIds))
                              <optgroup label="Teaches {{ $row->name }}">
                                @foreach ($teachers->only($matchIds) as $t)
                                  <option value="{{ $t->id }}" @selected($t->id === $row->teacher_id)>{{ $t->name }}</option>
                                @endforeach
                              </optgroup>
                            @endif
                            <optgroup label="{{ count($matchIds) ? 'Other teachers' : 'Teachers' }}">
                              @foreach ($teachers->except($matchIds) as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}{{ $t->teaches ? ' · ' . implode(', ', $t->teaches) : '' }}</option>
                              @endforeach
                            </optgroup>
                          </select>
                          <button class="sp-button sp-go sp-sm">Save</button>
                        </form>
                      </details>
                    @endif
                  </div>
                </td>
                <td class="num">{{ $row->periods ?? '–' }}</td>
                <td>
                  @if (!$row->teacher)
                    <span class="stt-open">Anyone allowed to enter marks</span>
                  @elseif (!$row->teacher->can_sign_in)
                    <span class="stt-flag warn">No sign-in yet</span>
                  @elseif ($ruleOn)
                    <span class="stt-flag ok">Only {{ $first($row->teacher->name) }}</span>
                  @else
                    <span class="stt-open">Anyone allowed (rule off)</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>


  </div>
  @endif
</div>
@endsection
