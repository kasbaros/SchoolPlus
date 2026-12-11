@extends('layouts/contentNavbarLayout')

@section('title', 'A-level combinations - Subjects')

@section('content')
<style>
  .sp-page > .sp-note { margin-bottom: 1rem; }
  .cmb-stats { grid-template-columns: repeat(5, minmax(0, 1fr)); }
  .cmb-stats .sp-num small { font-size: .75rem; font-weight: 500; color: var(--tk-ink-3); margin-left: .3rem; }
  .cmb-tabs { margin-bottom: 1rem; overflow-x: auto; scrollbar-width: none; }
  .cmb-tabs::-webkit-scrollbar { display: none; }
  .sp-page .sp-box + .sp-box { margin-top: 1rem; }

  /* Boxes with a subtitle */
  .cmb-box > header p { margin: .15rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); max-width: 72ch; }

  /* Group head */
  .cmb-ghead { display: flex; align-items: center; gap: .75rem; width: 100%; }
  .cmb-gicon { width: 34px; height: 34px; border-radius: 9px; display: grid; place-items: center; flex: none; background: var(--tk-primary-soft); color: var(--tk-primary); font-size: 1.1rem; }
  .cmb-ghead h2 { margin: 0; }
  .cmb-ghead p { margin: .1rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }
  .cmb-gside { margin-left: auto; text-align: right; font-size: .78rem; color: var(--tk-ink-3); line-height: 1.4; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .cmb-none { padding: 1rem 1.1rem; font-size: .85rem; color: var(--tk-ink-3); }

  /* Rows */
  .cmb-row, .cmb-colhead { display: grid; grid-template-columns: 84px minmax(0, 1fr) 170px 84px 112px; gap: 1rem; align-items: center; padding: .75rem 1.1rem; }
  .cmb-colhead { padding-top: .5rem; padding-bottom: .5rem; background: var(--tk-surface-2); border-bottom: 1px solid var(--tk-border); font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .cmb-row { border-bottom: 1px solid var(--tk-border); }
  .cmb-row:last-child { border-bottom: 0; }
  .cmb-row.is-inactive > :not(.cmb-actions) { opacity: .6; }
  .cmb-row.is-highlight { background: var(--tk-primary-soft); }
  .cmb-code { font-weight: 700; font-size: .9rem; letter-spacing: .02em; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .cmb-main { min-width: 0; }
  .cmb-name { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; font-size: .875rem; font-weight: 600; color: var(--tk-ink); }
  .cmb-chips { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .35rem; }
  .cmb-chips .sp-chip .dot { width: 6px; height: 6px; border-radius: 2px; background: var(--chip, var(--tk-ink-3)); flex: none; }
  .cmb-chips .sp-chip.is-sub { background: transparent; border-style: dashed; color: var(--tk-ink-3); }
  .cmb-sub { display: flex; flex-direction: column; align-items: flex-start; gap: .25rem; min-width: 0; }
  .cmb-sub-name { font-size: .82rem; font-weight: 600; color: var(--tk-ink); }
  .cmb-fill { font-size: .82rem; color: var(--tk-ink-2); font-variant-numeric: tabular-nums; }
  .cmb-fill small { color: var(--tk-ink-3); }
  .cmb-fee { margin-top: 4px; font-size: .74rem; color: var(--tk-ink-2); font-variant-numeric: tabular-nums; white-space: nowrap; }
  .cmb-fee small { color: var(--tk-ink-3); }
  .cmb-bar { height: 4px; border-radius: 99px; background: var(--tk-border); margin-top: .35rem; overflow: hidden; }
  .cmb-bar span { display: block; height: 100%; border-radius: 99px; background: var(--tk-primary); }
  .cmb-bar.is-full span { background: var(--tk-warn); }
  .cmb-actions { display: flex; gap: .3rem; justify-content: flex-end; }
  .cmb-actions form { margin: 0; }

  /* Icon button */
  .cmb-icon { width: 32px; height: 32px; display: inline-grid; place-items: center; border-radius: 8px; border: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink-2); font-size: 1.05rem; cursor: pointer; transition: background-color 150ms ease, color 150ms ease, border-color 150ms ease; }
  .cmb-icon:hover { background: var(--tk-surface-2); color: var(--tk-ink); border-color: var(--tk-border-strong); }
  .cmb-icon:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .cmb-icon.is-danger:hover { background: var(--tk-bad-soft); color: var(--tk-bad); border-color: transparent; }
  .cmb-icon:disabled { opacity: .4; cursor: not-allowed; background: var(--tk-surface); color: var(--tk-ink-2); border-color: var(--tk-border); }

  /* Tables */
  .cmb-table { margin: 0; }
  .cmb-table thead th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); white-space: nowrap; }
  .cmb-table td { vertical-align: middle; }
  .cmb-table .num { width: 96px; }
  .cmb-table .sp-ctl { min-width: 0; }
  .cmb-table input[type="number"].sp-ctl { max-width: 110px; }
  .cmb-used { color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .cmb-step { width: 26px; height: 26px; border-radius: 8px; display: inline-grid; place-items: center; font-size: .78rem; font-weight: 700; background: var(--tk-surface-2); color: var(--tk-ink-2); border: 1px solid var(--tk-border); }
  .sp-page input[type="checkbox"], .sp-dialog input[type="checkbox"] { accent-color: var(--tk-primary); }
  .cmb-check { width: 18px; height: 18px; margin: 0; cursor: pointer; }
  .cmb-check:disabled { cursor: not-allowed; }
  .cmb-foot { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; justify-content: space-between; padding: .85rem 1.1rem; border-top: 1px solid var(--tk-border); background: var(--tk-surface-2); }
  .cmb-foot form { margin: 0; }
  .cmb-foot.is-end { justify-content: flex-end; }
  .cmb-foot .sp-hint { margin: 0; }

  /* Settings */
  .cmb-setting { display: flex; gap: 1rem; align-items: flex-start; padding: 1rem 1.1rem; border-bottom: 1px solid var(--tk-border); }
  .cmb-setting:last-of-type { border-bottom: 0; }
  .cmb-setting strong { display: block; font-size: .9rem; color: var(--tk-ink); }
  .cmb-setting p { margin: .15rem 0 0; font-size: .82rem; color: var(--tk-ink-2); max-width: 64ch; }
  .cmb-setting label { margin-left: auto; flex: none; padding-top: .15rem; }

  /* Dialogs */
  .cmb-dialog { width: min(640px, calc(100vw - 32px)); max-height: calc(100vh - 32px); margin: auto; padding: 0; border: 1px solid var(--tk-border); border-radius: var(--tk-radius, 12px); background: var(--tk-surface); color: var(--tk-ink); box-shadow: 0 24px 48px -12px rgba(15, 23, 42, .25); }
  body[data-theme="dark"] .cmb-dialog { background: linear-gradient(var(--tk-surface), var(--tk-surface)), #0f172a; box-shadow: 0 24px 48px -12px rgba(0, 0, 0, .6); }
  .cmb-dialog .cmb-dfoot { position: sticky; bottom: 0; z-index: 1; }
  body[data-theme="dark"] .cmb-dialog .cmb-dfoot { background: linear-gradient(var(--tk-surface-2), var(--tk-surface-2)), #0f172a; }
  .cmb-dialog-narrow { width: min(440px, calc(100vw - 32px)); }
  .cmb-dialog::backdrop { background: rgba(15, 23, 42, .45); }
  .cmb-dhead { display: flex; gap: 1rem; align-items: flex-start; padding: 1.1rem 1.25rem .9rem; border-bottom: 1px solid var(--tk-border); }
  .cmb-dhead h2 { margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--tk-ink); }
  .cmb-dhead p { margin: .2rem 0 0; font-size: .84rem; color: var(--tk-ink-2); }
  .cmb-dhead p strong { color: var(--tk-ink); }
  .cmb-dhead .cmb-icon { margin-left: auto; flex: none; }
  .cmb-dialog-narrow .cmb-dhead { border-bottom: 0; }
  .cmb-dbody { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; padding: 1.1rem 1.25rem; }
  .cmb-dbody .span-2 { grid-column: 1 / -1; }
  .cmb-dbody .sp-fld { margin: 0; }
  .cmb-dfoot { display: flex; gap: .5rem; justify-content: flex-end; padding: .85rem 1.25rem; border-top: 1px solid var(--tk-border); background: var(--tk-surface-2); }
  .cmb-picks { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; }
  .cmb-picks .sp-ctl { text-overflow: ellipsis; }
  .cmb-override-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); gap: 1rem; }
  .cmb-preview { display: flex; gap: .7rem; align-items: flex-start; padding: .75rem .85rem; border-radius: 10px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); font-size: .84rem; color: var(--tk-ink-2); }
  .cmb-preview i { font-size: 1.2rem; color: var(--tk-primary); margin-top: .05rem; }
  .cmb-preview strong { color: var(--tk-ink); }
  .cmb-preview.is-override { background: var(--tk-warn-soft); border-color: transparent; }
  .cmb-preview.is-override i { color: var(--tk-warn); }
  .cmb-streams { display: flex; flex-wrap: wrap; gap: .4rem .9rem; }

  @media (max-width: 991.98px) {
    .cmb-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  }
  @media (max-width: 767.98px) {
    .cmb-colhead { display: none; }
    .cmb-row { grid-template-columns: minmax(0, 1fr) auto; row-gap: .5rem; }
    .cmb-row > .cmb-code { grid-column: 1; grid-row: 1; align-self: center; }
    .cmb-row > .cmb-actions { grid-column: 2; grid-row: 1; }
    .cmb-row > .cmb-main, .cmb-row > .cmb-sub, .cmb-row > .cmb-fill-cell { grid-column: 1 / -1; }
    .cmb-row > .cmb-sub { flex-direction: row; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .cmb-gside { display: none; }
    .cmb-dbody { grid-template-columns: 1fr; }
    .cmb-picks, .cmb-override-row { grid-template-columns: 1fr; }
    .cmb-table thead { display: none; }
    .cmb-table, .cmb-table tbody, .cmb-table tr, .cmb-table td { display: block; width: 100%; }
    .cmb-table tr { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem .75rem; padding: .85rem 1.1rem; border-bottom: 1px solid var(--tk-border); }
    .cmb-table tr:last-child { border-bottom: 0; }
    .cmb-table td { border: 0 !important; padding: 0 !important; }
    .cmb-table td.is-wide { grid-column: 1 / -1; }
    .cmb-table td[data-label]::before { content: attr(data-label); display: block; font-size: .6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--tk-ink-3); margin-bottom: .25rem; }
    .cmb-table .num { width: auto; }
    .cmb-table input[type="number"].sp-ctl { max-width: none; }
  }
  @media (max-width: 575.98px) {
    .cmb-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .cmb-tabs .sp-seg { width: auto; }
    .cmb-tabs .sp-seg a { flex: 0 0 auto; }
    .cmb-foot { flex-direction: column; align-items: stretch; }
    .cmb-foot .sp-button { justify-content: center; }
  }
</style>

@php
  $tab = in_array(request('tab'), ['combinations', 'rules', 'electives', 'settings'], true) ? request('tab') : 'combinations';
  $highlight = (int) request('highlight');
  $tabUrl = fn($t) => route('subjects.combinations.index', $t === 'combinations' ? [] : ['tab' => $t]);
  $groupMeta = [
    'science' => ['label' => 'Science combinations', 'icon' => 'bx-atom', 'hint' => 'At least one of Physics, Chemistry, Biology or Agriculture'],
    'arts' => ['label' => 'Arts and humanities', 'icon' => 'bx-book-open', 'hint' => 'No science principal'],
  ];
  $principalJson = $principals->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'code' => strtoupper(trim((string) $s->code))])->values();
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Settings · Subjects setup" title="A-level combinations" lede="The subject combinations S5 and S6 students can take, and the rules that set each one's second subsidiary.">
    @if ($canManage)
    <x-slot:actions>
      <a href="{{ route('subjects.assign') }}" class="sp-button sp-quiet"><i class="bx bx-user-check" aria-hidden="true"></i> Assign to students</a>
      <a href="{{ route('subjects.changes') }}" class="sp-button sp-plain"><i class="bx bx-check-shield" aria-hidden="true"></i> Changes</a>
      @if ($tab === 'combinations')
      <button type="button" class="sp-button sp-go" data-coa-add {{ $principals->count() < 3 ? 'disabled' : '' }}><i class="bx bx-plus" aria-hidden="true"></i> New combination</button>
      @endif
    </x-slot:actions>
    @endif
  </x-sp.page-header>

  @include('content.accounting._help', [
    'id' => 'subject-combinations',
    'title' => 'How A-level combinations work',
    'intro' => 'An A-level student takes <strong>three principal subjects</strong> (the combination, such as PCM or HEG), plus <strong>General Paper</strong> and <strong>one more subsidiary</strong>: Subsidiary ICT or Subsidiary Mathematics.',
    'terms' => [
      ['Principal', 'A main A-level subject. Three of them make a combination.'],
      ['Subsidiary', 'A smaller paper. Everyone takes General Paper; the second one depends on the combination.'],
      ['Rule', 'Decides the second subsidiary. The UNEB default: Principal Maths takes Sub ICT; a science or Economics combination without Principal Maths takes Sub Maths; the rest choose.'],
      ['Override', 'A Director of Studies can set a different subsidiary for one combination, with a reason. It is logged.'],
    ],
    'steps' => [
      ['Set up', ['Add each combination the school offers. The code fills itself from the subjects’ first letters.', 'Check the subsidiary it picked. Override it only when the school has a reason.']],
      ['During S5', ['Students can change combination, but each change needs DOS approval and is dated.']],
      ['In S6', ['The combination locks once the student is promoted.']],
    ],
    'tip' => 'Changing a rule updates every combination that follows it. Overridden combinations stay as they are.',
  ])

  <section class="sp-stats cmb-stats" aria-label="Summary">
    @foreach ([
      ['Combinations', $stats['total'], 'offered'],
      ['Sciences', $stats['science'], 'combinations'],
      ['Arts', $stats['arts'], 'combinations'],
      ['Students', $stats['students'], 'placed'],
      ['Overridden', $stats['overridden'], 'by DOS'],
    ] as [$label, $count, $unit])
      <div class="sp-stat"><div class="sp-num">{{ number_format($count) }}<small>{{ $unit }}</small></div><div class="sp-lbl">{{ $label }}</div></div>
    @endforeach
  </section>

  <div class="cmb-tabs">
    <nav class="sp-seg" aria-label="Combination sections">
      <a href="{{ $tabUrl('combinations') }}" @if ($tab === 'combinations') aria-current="page" @endif><i class="bx bx-layer" aria-hidden="true"></i> Combinations <span class="n">{{ $stats['total'] }}</span></a>
      <a href="{{ $tabUrl('rules') }}" @if ($tab === 'rules') aria-current="page" @endif><i class="bx bx-git-branch" aria-hidden="true"></i> Subsidiary rules</a>
      <a href="{{ $tabUrl('electives') }}" @if ($tab === 'electives') aria-current="page" @endif><i class="bx bx-list-check" aria-hidden="true"></i> O-level electives</a>
      <a href="{{ $tabUrl('settings') }}" @if ($tab === 'settings') aria-current="page" @endif><i class="bx bx-cog" aria-hidden="true"></i> Settings</a>
    </nav>
  </div>

  {{-- ── Combinations ── --}}
  @if ($tab === 'combinations')
    @if ($principals->count() < 3)
      <div class="sp-note" role="status">
        <i class="bx bx-info-circle" aria-hidden="true"></i>
        <p>You need at least three active principal subjects before you can add a combination. <a href="{{ route('subjects.index') }}">Set up subjects</a></p>
      </div>
    @endif

    @if ($stats['total'] === 0)
      <x-sp.empty icon="bx-layer" title="No combinations yet" text="Add the combinations your school offers, such as PCM, BCM or HEG. Each one gets General Paper and a second subsidiary picked by the rules.">
        @if ($canManage && $principals->count() >= 3)
          <button type="button" class="sp-button sp-go" data-coa-add><i class="bx bx-plus" aria-hidden="true"></i> Add the first combination</button>
        @endif
      </x-sp.empty>
    @else
      @foreach ($groups as $key => $list)
        @php $m = $groupMeta[$key]; $groupStudents = $list->sum('students_count'); @endphp
        <section class="sp-box" aria-labelledby="cmb-g-{{ $key }}">
          <header>
            <div class="cmb-ghead">
              <span class="cmb-gicon" aria-hidden="true"><i class="bx {{ $m['icon'] }}"></i></span>
              <div>
                <h2 id="cmb-g-{{ $key }}">{{ $m['label'] }}</h2>
                <p>{{ $m['hint'] }}</p>
              </div>
              <div class="cmb-gside">{{ $list->count() }} {{ Str::plural('combination', $list->count()) }}<br>{{ number_format($groupStudents) }} {{ Str::plural('student', $groupStudents) }}</div>
            </div>
          </header>
          @if ($list->isEmpty())
            <div class="cmb-none">None yet.</div>
          @else
            <div class="cmb-colhead" aria-hidden="true"><span>Code</span><span>Subjects</span><span>2nd subsidiary</span><span>Students</span><span></span></div>
            @foreach ($list as $c)
              @php
                $principalList = $c->subjects->where('pivot.role', 'principal')->sortBy('pivot.sort_order')->values();
                $ruleNo = $c->subsidiary_rule_id ? ($ruleNumbers[$c->subsidiary_rule_id] ?? null) : null;
                $pct = $c->capacity ? min(100, round($c->students_count / $c->capacity * 100)) : null;
                $payload = [
                  'id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'capacity' => $c->capacity, 'fee_per_term' => $c->fee_per_term !== null ? (float) $c->fee_per_term : null, 'description' => $c->description,
                  'principal_ids' => $principalList->pluck('id')->values(),
                  'override' => $c->subsidiary_overridden ? $c->subsidiary : '',
                  'override_reason' => $c->override_reason,
                  'class_ids' => $c->classes->pluck('id')->values(),
                ];
              @endphp
              <div class="cmb-row {{ $c->is_active ? '' : 'is-inactive' }} {{ $highlight === $c->id ? 'is-highlight' : '' }}" id="cmb-{{ $c->id }}">
                <span class="cmb-code">{{ $c->code }}</span>
                <div class="cmb-main">
                  <div class="cmb-name">
                    <span>{{ $c->name ?: $principalList->pluck('name')->join(', ', ' and ') }}</span>
                    @if (!$c->is_active)<span class="sp-pill off">Closed</span>@endif
                  </div>
                  <div class="cmb-chips">
                    @foreach ($principalList as $s)
                      <span class="sp-chip" style="--chip: {{ $s->color ?: 'var(--tk-ink-3)' }}"><span class="dot" aria-hidden="true"></span>{{ $s->name }}</span>
                    @endforeach
                    <span class="sp-chip is-sub">General Paper</span>
                    @if ($settings->per_stream_offerings && $c->classes->isNotEmpty())
                      <span class="sp-chip is-sub" title="Offered in these streams"><i class="bx bx-git-repo-forked" aria-hidden="true"></i>{{ $c->classes->map(fn($k) => (\App\Models\Subject::CLASS_LEVELS[$k->level]['name'] ?? '') . ($k->name && $k->name !== 'N/A' ? ' ' . $k->name : ''))->join(', ') }}</span>
                    @endif
                  </div>
                </div>
                <div class="cmb-sub">
                  <span class="cmb-sub-name">{{ $c->subsidiary_label }}</span>
                  @if ($c->subsidiary_overridden)
                    <span class="sp-pill warn" title="{{ $c->override_reason }}"><i class="bx bx-edit" aria-hidden="true"></i> Overridden</span>
                  @elseif ($ruleNo)
                    <span class="sp-pill info">Auto · rule {{ $ruleNo }}</span>
                  @else
                    <span class="sp-pill off">No rule matched</span>
                  @endif
                </div>
                <div class="cmb-fill-cell">
                  <div class="cmb-fill">{{ number_format($c->students_count) }}@if ($c->capacity)<small> / {{ number_format($c->capacity) }}</small>@endif</div>
                  @if ($pct !== null)<div class="cmb-bar {{ $pct >= 100 ? 'is-full' : '' }}" aria-hidden="true"><span style="width: {{ $pct }}%"></span></div>@endif
                  @if ($settings->subject_fees_enabled && $c->fee_per_term !== null)<div class="cmb-fee" title="Charge per term (preview only)">UGX {{ number_format($c->fee_per_term) }}<small> / term</small></div>@endif
                </div>
                <div class="cmb-actions">
                  @if ($canManage)
                    <button type="button" class="cmb-icon" data-coa-edit data-combination="{{ json_encode($payload) }}" title="Edit {{ $c->code }}" aria-label="Edit {{ $c->code }}"><i class="bx bx-edit-alt" aria-hidden="true"></i></button>
                    <form method="POST" action="{{ route('subjects.combinations.toggle', $c->id) }}">
                      @csrf @method('PATCH')
                      <button type="submit" class="cmb-icon" title="{{ $c->is_active ? 'Close ' . $c->code . ' to new students' : 'Reopen ' . $c->code }}" aria-label="{{ $c->is_active ? 'Close ' . $c->code . ' to new students' : 'Reopen ' . $c->code }}">
                        <i class="bx {{ $c->is_active ? 'bx-hide' : 'bx-show' }}" aria-hidden="true"></i>
                      </button>
                    </form>
                    <button type="button" class="cmb-icon is-danger" data-coa-delete="{{ $c->id }}" data-name="{{ $c->code }}"
                      @if ($c->students_count) disabled title="Has students. Close it instead." @else title="Delete {{ $c->code }}" @endif
                      aria-label="Delete {{ $c->code }}"><i class="bx bx-trash" aria-hidden="true"></i></button>
                  @endif
                </div>
              </div>
            @endforeach
          @endif
        </section>
      @endforeach
    @endif
  @endif

  {{-- ── Subsidiary rules ── --}}
  @if ($tab === 'rules')
    <section class="sp-box cmb-box" aria-labelledby="cmbRulesTitle">
      <header>
        <div>
          <h2 id="cmbRulesTitle">Which second subsidiary each combination takes</h2>
          <p>Rules are checked in order. The first one that fits a combination decides its subsidiary. Saving updates every combination that follows the rules; overridden ones keep their setting.</p>
        </div>
      </header>
      <div class="sp-box-body p-0">
        <form method="POST" action="{{ route('subjects.combinations.rules') }}" id="cmbRulesForm">
          @csrf @method('PUT')
          <table class="table sp-table cmb-table">
            <thead><tr><th class="num">Order</th><th>If the combination…</th><th>Second subsidiary</th><th>Active</th><th>Used by</th></tr></thead>
            <tbody>
              @foreach ($rules as $r)
                <tr>
                  <td class="num" data-label="Order">
                    @if ($canManage)
                      <input type="number" name="rules[{{ $r->id }}][order]" class="sp-ctl" min="1" max="20" value="{{ old("rules.{$r->id}.order", $r->sort_order) }}" aria-label="Order for rule {{ $loop->iteration }}">
                    @else
                      <span class="cmb-step">{{ $loop->iteration }}</span>
                    @endif
                  </td>
                  <td class="is-wide" data-label="If the combination…"><strong>{{ $r->condition_label }}</strong></td>
                  <td data-label="Second subsidiary">
                    @if ($canManage)
                      <select name="rules[{{ $r->id }}][result]" class="sp-ctl" aria-label="Result for {{ $r->condition_label }}">
                        @foreach (\App\Models\SubsidiaryRule::RESULTS as $val => $lbl)
                          <option value="{{ $val }}" {{ old("rules.{$r->id}.result", $r->result) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                      </select>
                    @else
                      {{ $r->result_label }}
                    @endif
                  </td>
                  <td data-label="Active">
                    <label class="m-0">
                      <input type="hidden" name="rules[{{ $r->id }}][active]" value="0">
                      <input type="checkbox" class="cmb-check" name="rules[{{ $r->id }}][active]" value="1" {{ $r->is_active ? 'checked' : '' }} {{ $canManage ? '' : 'disabled' }}>
                      <span class="visually-hidden">Rule active</span>
                    </label>
                  </td>
                  <td data-label="Used by" class="cmb-used">{{ $combinations->where('subsidiary_rule_id', $r->id)->where('subsidiary_overridden', false)->count() }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
          @error('rules')<div class="sp-err px-3 pb-2">{{ $message }}</div>@enderror
        </form>
        @if ($canManage)
          <div class="cmb-foot">
            <form method="POST" action="{{ route('subjects.combinations.rules.reset') }}">
              @csrf
              <button type="submit" class="sp-button sp-quiet"><i class="bx bx-reset" aria-hidden="true"></i> Reset to UNEB default</button>
            </form>
            <button type="submit" form="cmbRulesForm" class="sp-button sp-go">Save rules</button>
          </div>
        @endif
      </div>
    </section>
  @endif

  {{-- ── O-level electives ── --}}
  @if ($tab === 'electives')
    <section class="sp-box cmb-box" aria-labelledby="cmbElectTitle">
      <header>
        <div>
          <h2 id="cmbElectTitle">How many electives O-level students take</h2>
          <p>Senior 3 and 4 students take the compulsory subjects plus a set number of electives. The exception limit lets the DOS approve one extra for a named student.</p>
        </div>
      </header>
      <div class="sp-box-body p-0">
        <form method="POST" action="{{ route('subjects.combinations.elective-rules') }}">
          @csrf @method('PUT')
          <table class="table sp-table cmb-table">
            <thead><tr><th>Class</th><th>Fewest</th><th>Most</th><th>Most, with DOS exception</th></tr></thead>
            <tbody>
              @foreach ($electiveRules as $er)
                @php $lv = $er->level; @endphp
                <tr>
                  <td class="is-wide"><strong>{{ $er->level_label }}</strong></td>
                  <td data-label="Fewest"><input type="number" name="levels[{{ $lv }}][min]" class="sp-ctl" min="0" max="10" value="{{ old("levels.$lv.min", $er->min_electives) }}" {{ $canManage ? '' : 'disabled' }} aria-label="{{ $er->level_label }} fewest electives"></td>
                  <td data-label="Most">
                    <input type="number" name="levels[{{ $lv }}][max]" class="sp-ctl @error("levels.$lv.max") is-bad @enderror" min="0" max="10" value="{{ old("levels.$lv.max", $er->max_electives) }}" {{ $canManage ? '' : 'disabled' }} aria-label="{{ $er->level_label }} most electives">
                    @error("levels.$lv.max")<div class="sp-err">{{ $message }}</div>@enderror
                  </td>
                  <td data-label="With exception">
                    <input type="number" name="levels[{{ $lv }}][exception]" class="sp-ctl @error("levels.$lv.exception") is-bad @enderror" min="0" max="10" value="{{ old("levels.$lv.exception", $er->max_with_exception) }}" placeholder="None" {{ $canManage ? '' : 'disabled' }} aria-label="{{ $er->level_label }} most with exception">
                    @error("levels.$lv.exception")<div class="sp-err">{{ $message }}</div>@enderror
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
          @if ($canManage)
            <div class="cmb-foot">
              <p class="sp-hint">Leave the exception blank if the school never allows an extra elective.</p>
              <button type="submit" class="sp-button sp-go">Save elective rules</button>
            </div>
          @endif
        </form>
      </div>
    </section>
  @endif

  {{-- ── Settings ── --}}
  @if ($tab === 'settings')
    <section class="sp-box cmb-box" aria-labelledby="cmbSetTitle">
      <header>
        <div>
          <h2 id="cmbSetTitle">Subject settings</h2>
          <p>Both are off by default. Turn them on only if your school works this way.</p>
        </div>
      </header>
      <div class="sp-box-body p-0">
        <form method="POST" action="{{ route('subjects.combinations.settings') }}">
          @csrf @method('PUT')
          <div class="cmb-setting">
            <div>
              <strong id="cmbSetFees">Subjects carry fees</strong>
              <p>Lets a subject or combination add a fee item to a student’s bill, for example a lab fee for sciences.</p>
            </div>
            <label>
              <input type="hidden" name="subject_fees_enabled" value="0">
              <input type="checkbox" class="cmb-check" name="subject_fees_enabled" value="1" aria-labelledby="cmbSetFees" {{ $settings->subject_fees_enabled ? 'checked' : '' }} {{ $canManage ? '' : 'disabled' }}>
            </label>
          </div>
          <div class="cmb-setting">
            <div>
              <strong id="cmbSetStreams">Each stream has its own offering</strong>
              <p>Choose which combinations each S5 and S6 stream offers. When off, every stream offers all combinations.</p>
            </div>
            <label>
              <input type="hidden" name="per_stream_offerings" value="0">
              <input type="checkbox" class="cmb-check" name="per_stream_offerings" value="1" aria-labelledby="cmbSetStreams" {{ $settings->per_stream_offerings ? 'checked' : '' }} {{ $canManage ? '' : 'disabled' }}>
            </label>
          </div>
          @if ($canManage)
            <div class="cmb-foot is-end"><button type="submit" class="sp-button sp-go">Save settings</button></div>
          @endif
        </form>
      </div>
    </section>
  @endif
</div>

@if ($canManage && $tab === 'combinations')
  @php
    $openDialog = session('open_dialog');
    $editingId = $openDialog && str_starts_with($openDialog, 'edit-') ? (int) substr($openDialog, 5) : null;
    $oldPrincipals = array_values(old('principal_ids', []));
  @endphp
  <dialog class="sp-dialog cmb-dialog" id="coaDialog" aria-labelledby="coaDialogTitle">
    <form method="POST" id="coaForm" action="{{ $editingId ? route('subjects.combinations.update', $editingId) : route('subjects.combinations.store') }}"
      data-store="{{ route('subjects.combinations.store') }}" data-update="{{ route('subjects.combinations.update', '__ID__') }}">
      @csrf
      <input type="hidden" name="_method" value="{{ $editingId ? 'PUT' : 'POST' }}" id="coaMethod">
      <div class="cmb-dhead">
        <div>
          <h2 id="coaDialogTitle">{{ $editingId ? 'Edit combination' : 'New combination' }}</h2>
          <p>Pick three principal subjects. General Paper is added for every combination.</p>
        </div>
        <button type="button" class="cmb-icon" data-coa-close aria-label="Close"><i class="bx bx-x" aria-hidden="true"></i></button>
      </div>
      <div class="cmb-dbody">
        <div class="sp-fld span-2">
          <label id="cmbPickLabel">Principal subjects</label>
          <div class="cmb-picks" role="group" aria-labelledby="cmbPickLabel">
            @for ($i = 0; $i < 3; $i++)
              <select name="principal_ids[]" class="sp-ctl cmb-pick @error('principal_ids') is-bad @enderror" aria-label="Principal subject {{ $i + 1 }}">
                <option value="">Subject {{ $i + 1 }}…</option>
                @foreach ($principals as $s)
                  <option value="{{ $s->id }}" {{ (string) ($oldPrincipals[$i] ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
              </select>
            @endfor
          </div>
          @error('principal_ids')<div class="sp-err">{{ $message }}</div>@enderror
        </div>
        <div class="sp-fld">
          <label for="cmbCode">Code</label>
          <input id="cmbCode" name="code" class="sp-ctl @error('code') is-bad @enderror" maxlength="12" value="{{ old('code') }}" autocomplete="off" style="text-transform:uppercase">
          @error('code')<div class="sp-err">{{ $message }}</div>@enderror
        </div>
        <div class="sp-fld">
          <label for="cmbCapacity">Places <span class="opt">(optional)</span></label>
          <input id="cmbCapacity" name="capacity" type="number" min="1" max="2000" class="sp-ctl @error('capacity') is-bad @enderror" value="{{ old('capacity') }}">
          @error('capacity')<div class="sp-err">{{ $message }}</div>@enderror
        </div>
        <div class="sp-fld {{ $settings->subject_fees_enabled ? '' : 'span-2' }}">
          <label for="cmbName">Name <span class="opt">(optional)</span></label>
          <input id="cmbName" name="name" class="sp-ctl" maxlength="120" value="{{ old('name') }}" placeholder="Shown instead of the subject list" autocomplete="off">
        </div>
        @if ($settings->subject_fees_enabled)
          <div class="sp-fld">
            <label for="cmbFee">Fee per term, UGX <span class="opt">(optional)</span></label>
            <input id="cmbFee" name="fee_per_term" type="number" min="0" step="any" inputmode="decimal" class="sp-ctl @error('fee_per_term') is-bad @enderror" value="{{ old('fee_per_term') }}" aria-describedby="cmbFeeHint">
            <div class="sp-hint" id="cmbFeeHint">Preview only. Nothing is billed yet.</div>
            @error('fee_per_term')<div class="sp-err">{{ $message }}</div>@enderror
          </div>
        @endif

        <div class="sp-fld span-2">
          <label>Second subsidiary</label>
          <div class="cmb-preview" id="cmbPreview" aria-live="polite"><i class="bx bx-git-branch" aria-hidden="true"></i><div id="cmbPreviewText">Pick the subjects to see which subsidiary the rules give.</div></div>
        </div>
        <div class="cmb-override-row span-2">
          <div class="sp-fld">
            <label for="cmbOverride">Use instead</label>
            <select id="cmbOverride" name="override" class="sp-ctl @error('override') is-bad @enderror">
              <option value="">Follow the rule</option>
              @foreach (\App\Models\SubsidiaryRule::RESULTS as $val => $lbl)
                <option value="{{ $val }}" {{ old('override') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
              @endforeach
            </select>
            @error('override')<div class="sp-err">{{ $message }}</div>@enderror
          </div>
          <div class="sp-fld" id="cmbReasonField" hidden>
            <label for="cmbReason">Reason</label>
            <input id="cmbReason" name="override_reason" class="sp-ctl @error('override_reason') is-bad @enderror" maxlength="255" value="{{ old('override_reason') }}" placeholder="Why this combination differs" autocomplete="off">
            @error('override_reason')<div class="sp-err">{{ $message }}</div>@enderror
          </div>
        </div>

        @if ($settings->per_stream_offerings)
          <div class="sp-fld span-2">
            <label>Offered in</label>
            @if ($streams->isEmpty())
              <p class="sp-hint">No S5 or S6 streams found.</p>
            @else
              <div class="cmb-streams">
                @foreach ($streams as $k)
                  <label class="sp-check"><input type="checkbox" name="class_ids[]" value="{{ $k->id }}" {{ in_array($k->id, array_map('intval', old('class_ids', []))) ? 'checked' : '' }}>
                    {{ \App\Models\Subject::CLASS_LEVELS[$k->level]['name'] ?? 'Level ' . $k->level }}{{ $k->name && $k->name !== 'N/A' ? ' ' . $k->name : '' }}</label>
                @endforeach
              </div>
              <p class="sp-hint">Leave all unticked to offer it nowhere yet.</p>
            @endif
          </div>
        @endif

        <div class="sp-fld span-2">
          <label for="cmbDesc">Description <span class="opt">(optional)</span></label>
          <textarea id="cmbDesc" name="description" class="sp-ctl" maxlength="255" rows="2">{{ old('description') }}</textarea>
        </div>
      </div>
      <div class="cmb-dfoot">
        <button type="button" class="sp-button sp-quiet" data-coa-close>Cancel</button>
        <button type="submit" class="sp-button sp-go" id="coaSubmit">{{ $editingId ? 'Save changes' : 'Add combination' }}</button>
      </div>
    </form>
  </dialog>

  <dialog class="sp-dialog cmb-dialog cmb-dialog-narrow" id="coaDeleteDialog" aria-labelledby="coaDelTitle">
    <form method="POST" id="coaDeleteForm" data-action="{{ route('subjects.combinations.destroy', '__ID__') }}">
      @csrf @method('DELETE')
      <div class="cmb-dhead">
        <div>
          <h2 id="coaDelTitle">Delete combination?</h2>
          <p><strong id="coaDelName"></strong> will be removed. Its code stays reserved.</p>
        </div>
      </div>
      <div class="cmb-dfoot">
        <button type="button" class="sp-button sp-quiet" data-coa-close>Keep it</button>
        <button type="submit" class="sp-button sp-danger-solid">Delete combination</button>
      </div>
    </form>
  </dialog>

  <script>
    (function () {
      var subjects = @json($principalJson);
      var cfg = @json($preview);
      var byId = {}; subjects.forEach(function (s) { byId[s.id] = s; });
      var dlg = document.getElementById('coaDialog'), form = document.getElementById('coaForm');
      var picks = Array.prototype.slice.call(form.querySelectorAll('.cmb-pick'));
      var code = document.getElementById('cmbCode'), name = document.getElementById('cmbName'), cap = document.getElementById('cmbCapacity'), fee = document.getElementById('cmbFee');
      var desc = document.getElementById('cmbDesc'), over = document.getElementById('cmbOverride'), reason = document.getElementById('cmbReason');
      var reasonField = document.getElementById('cmbReasonField'), prev = document.getElementById('cmbPreview'), prevText = document.getElementById('cmbPreviewText');
      var method = document.getElementById('coaMethod'), title = document.getElementById('coaDialogTitle'), submit = document.getElementById('coaSubmit');
      var codeTouched = false, resolved = null;

      function chosen() { return picks.map(function (p) { return byId[p.value]; }).filter(Boolean); }
      function has(list, codes) { return list.some(function (s) { return codes.indexOf(s.code) !== -1; }); }
      function matches(cond, list) {
        if (cond === 'has_principal_math') return has(list, cfg.math);
        if (cond === 'is_science') return has(list, cfg.science);
        if (cond === 'has_economics') return has(list, cfg.economics);
        return cond === 'otherwise';
      }
      function resolve(list) {
        for (var i = 0; i < cfg.rules.length; i++) {
          if (matches(cfg.rules[i].condition, list)) return { result: cfg.rules[i].result, n: i + 1, cond: cfg.conditions[cfg.rules[i].condition] };
        }
        return { result: 'choice', n: null };
      }
      function el(tag, text) { var e = document.createElement(tag); e.textContent = text; return e; }

      function refresh() {
        var list = chosen();
        // Keep a subject from being picked twice.
        var ids = picks.map(function (p) { return p.value; });
        picks.forEach(function (p) {
          Array.prototype.forEach.call(p.options, function (o) { o.disabled = o.value !== '' && o.value !== p.value && ids.indexOf(o.value) !== -1; });
        });
        if (!codeTouched) code.value = list.map(function (s) { return (s.code || s.name || '').charAt(0); }).join('').toUpperCase();

        prevText.textContent = '';
        prev.classList.remove('is-override');
        if (list.length < 3) {
          prevText.textContent = 'Pick all three subjects to see which subsidiary the rules give.';
          resolved = null;
        } else {
          resolved = resolve(list);
          prevText.appendChild(el('strong', cfg.labels[resolved.result]));
          prevText.appendChild(document.createTextNode(resolved.n
            ? ' by rule ' + resolved.n + ' (' + resolved.cond.toLowerCase() + ').'
            : '. No rule matched, so the student chooses.'));
        }
        if (over.value && (!resolved || over.value !== resolved.result)) {
          prev.classList.add('is-override');
          prevText.appendChild(document.createElement('br'));
          prevText.appendChild(el('span', 'You are overriding it with ' + cfg.labels[over.value] + '.'));
        }
        var needsReason = !!over.value && (!resolved || over.value !== resolved.result);
        reasonField.hidden = !needsReason;
        reason.required = needsReason;
      }

      function clearErrors() {
        form.querySelectorAll('.sp-err').forEach(function (e) { e.remove(); });
        form.querySelectorAll('.is-bad').forEach(function (e) { e.classList.remove('is-bad'); });
      }
      function setStreams(ids) {
        form.querySelectorAll('input[name="class_ids[]"]').forEach(function (b) { b.checked = ids.indexOf(parseInt(b.value, 10)) !== -1; });
      }

      function openAdd() {
        clearErrors(); codeTouched = false;
        form.action = form.dataset.store; method.value = 'POST';
        title.textContent = 'New combination'; submit.textContent = 'Add combination';
        picks.forEach(function (p) { p.value = ''; });
        code.value = ''; name.value = ''; cap.value = ''; if (fee) fee.value = ''; desc.value = ''; over.value = ''; reason.value = '';
        setStreams([]); refresh();
        dlg.showModal(); picks[0].focus();
      }
      function openEdit(c) {
        clearErrors(); codeTouched = true;
        form.action = form.dataset.update.replace('__ID__', c.id); method.value = 'PUT';
        title.textContent = 'Edit ' + c.code; submit.textContent = 'Save changes';
        picks.forEach(function (p, i) { p.value = c.principal_ids[i] ? String(c.principal_ids[i]) : ''; });
        code.value = c.code || ''; name.value = c.name || ''; cap.value = c.capacity || ''; if (fee) fee.value = c.fee_per_term != null ? c.fee_per_term : ''; desc.value = c.description || '';
        over.value = c.override || ''; reason.value = c.override_reason || '';
        setStreams(c.class_ids || []); refresh();
        dlg.showModal(); picks[0].focus();
      }

      picks.forEach(function (p) { p.addEventListener('change', refresh); });
      over.addEventListener('change', refresh);
      code.addEventListener('input', function () { codeTouched = code.value.trim() !== ''; });

      document.querySelectorAll('[data-coa-add]').forEach(function (b) { b.addEventListener('click', openAdd); });
      document.querySelectorAll('[data-coa-edit]').forEach(function (b) { b.addEventListener('click', function () { openEdit(JSON.parse(b.dataset.combination)); }); });

      var del = document.getElementById('coaDeleteDialog'), delForm = document.getElementById('coaDeleteForm');
      document.querySelectorAll('[data-coa-delete]').forEach(function (b) {
        b.addEventListener('click', function () {
          delForm.action = delForm.dataset.action.replace('__ID__', b.dataset.coaDelete);
          document.getElementById('coaDelName').textContent = b.dataset.name;
          del.showModal();
        });
      });
      document.querySelectorAll('[data-coa-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
      [dlg, del].forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); });

      @if ($openDialog)
        codeTouched = true; refresh(); dlg.showModal();
        var bad = form.querySelector('.is-bad'); if (bad) bad.focus();
      @endif

      var hl = document.querySelector('.cmb-row.is-highlight');
      if (hl) hl.scrollIntoView({ block: 'center' });
    })();
  </script>
@endif
@endsection
