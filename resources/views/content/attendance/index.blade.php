@extends('layouts/contentNavbarLayout')
@section('title', 'Attendance')

@section('vendor-style')
  @include('content.attendance._styles')
@endsection

@php
  $s = $b['summary'];
  $canMark = auth()->user()->can('mark attendance');
  $canFollow = auth()->user()->can('manage attendance check-ins');
  $day = $b['day'];
  $dayLabel = $day ? ($b['isToday'] ? 'Today' : $day->format('l j F')) : null;
  $rate = $s['recorded'] ? round($s['in'] * 100 / $s['recorded'], 1) : null;
  $termName = fn ($t) => $t ? trim($t->type . ' ' . $t->academic_year) : null;
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
<div class="sp-page at">

  <x-sp.page-header title="Attendance">
    <p class="sp-lede">
      {{ $b['today']->format('l j F Y') }}
      @if ($b['term'] && !$b['holiday']) · {{ $termName($b['term']) }} @endif
    </p>
    <x-slot:actions>
      <a href="{{ route('attendance.reports.index') }}" class="sp-button sp-quiet"><i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i> Reports</a>
      @if ($canFollow)
        <a href="{{ route('attendance.daily-check-in') }}" class="sp-button sp-quiet">Plan follow-ups @if ($b['activePlans']) · {{ $b['activePlans'] }} @endif</a>
      @endif
      @if ($canMark && !$b['holiday'])
        <a href="{{ route('attendance.mark') }}" class="sp-button sp-go"><i class="bx bx-check-square" aria-hidden="true"></i> Take a register</a>
      @endif
    </x-slot:actions>
  </x-sp.page-header>

  @if ($b['holiday'])
    <div class="at-note" role="status">
      <i class="bx bx-sun" aria-hidden="true"></i>
      <div>
        <strong>The school is on holiday.</strong>
        <p>
          @if ($b['nextTerm'])
            {{ $termName($b['nextTerm']) }} starts on {{ \Carbon\Carbon::parse($b['nextTerm']->start_date)->format('l j F Y') }}. Registers open that morning.
          @else
            No next term is set up yet. Registers open once a term is running.
          @endif
          @if ($day) Below is the last day registers were taken, {{ $day->format('l j F') }}. @endif
        </p>
      </div>
    </div>
  @endif

  @if ($day)
    <section class="at-card at-strip" aria-label="Summary for {{ $dayLabel }}">
      <div>
        <div class="at-big">{{ $s['taken'] }} <small>of {{ $s['classes'] }} registers taken {{ $b['isToday'] ? 'today' : 'on ' . $day->format('j M') }}</small></div>
        <div class="at-bar" aria-hidden="true"><span style="width: {{ $s['classes'] ? round($s['taken'] * 100 / $s['classes']) : 0 }}%"></span></div>
        <div class="at-lbl">
          @if ($s['todo']->isEmpty()) Every class has a register.
          @else Still to do: {{ $s['todo']->take(4)->join(', ') }}@if ($s['todo']->count() > 4) and {{ $s['todo']->count() - 4 }} more @endif
          @endif
        </div>
      </div>
      <div>
        <div class="at-big">{{ $rate !== null ? $rate . '%' : '–' }}</div>
        <div class="at-lbl">In school{{ $s['recorded'] ? ', ' . number_format($s['in']) . ' of ' . number_format($s['recorded']) . ' marked' : '. No register yet' }}</div>
      </div>
      <div>
        <div class="at-big"><span class="{{ $s['absent'] ? 'c-bad' : '' }}">{{ $s['absent'] }}</span> <small>absent</small> · <span class="{{ $s['late'] ? 'c-late' : '' }}">{{ $s['late'] }}</span> <small>late</small></div>
        <div class="at-lbl">From the registers taken</div>
      </div>
      <div>
        <div class="at-big">{{ $s['noReason'] }}</div>
        <div class="at-lbl">Absent with no reason given</div>
      </div>
    </section>
  @endif

  <div class="at-grid">
    <div style="display: flex; flex-direction: column; gap: 1rem; min-width: 0">
      <section class="at-card" aria-labelledby="reg-h">
        <header>
          <div>
            <h2 id="reg-h">{{ $day ? ($b['isToday'] ? "Today's registers" : 'Registers on ' . $day->format('l j F')) : 'Registers' }}</h2>
            <p class="at-sub">One row per class. A register counts once anyone has saved it.</p>
          </div>
        </header>
        @if ($b['registers']->isEmpty())
          <p class="at-empty">No class has active students yet.</p>
        @elseif (!$day)
          <p class="at-empty">No register has ever been taken. The first one will show here.</p>
        @else
          <div class="table-responsive">
          <table class="at-t">
            <thead><tr><th scope="col">Class</th><th scope="col">Taken by</th><th scope="col" class="r">In school</th><th scope="col" class="r">Absent</th><th scope="col" class="r">Late</th><th scope="col"><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            @foreach ($b['registers'] as $r)
              @php $g = $r['reg']; @endphp
              <tr class="{{ !$g && !$b['holiday'] ? 'is-todo' : '' }}">
                <td><span class="at-cls">{{ $r['name'] }}</span> <span class="at-muted num">· {{ $r['size'] }}</span></td>
                @if ($g)
                  <td>{{ $g['by'] }} <span class="at-muted">· {{ $g['at']->format('H:i') }}@if ($g['changed']) · changed @endif</span></td>
                  <td class="r num">{{ $g['in'] }}</td>
                  <td class="r num {{ $g['absent'] ? 'c-bad' : 'at-muted' }}">{{ $g['absent'] }}</td>
                  <td class="r num {{ $g['late'] ? 'c-late' : 'at-muted' }}">{{ $g['late'] }}</td>
                  <td class="r"><a class="sp-button sp-plain sp-sm" href="{{ route('attendance.mark', ['class_id' => $r['id'], 'date' => $day->toDateString()]) }}">Open</a></td>
                @else
                  <td colspan="4"><span class="at-pill warn">Not taken</span></td>
                  <td class="r">
                    @if ($canMark && !$b['holiday'] && $b['isToday'])
                      <a class="sp-button sp-quiet sp-sm" href="{{ route('attendance.mark', ['class_id' => $r['id']]) }}">Take now</a>
                    @endif
                  </td>
                @endif
              </tr>
            @endforeach
            </tbody>
          </table>
          </div>
        @endif
      </section>

      <section class="at-card" aria-labelledby="recent-h">
        <header><div><h2 id="recent-h">Recent registers</h2><p class="at-sub">The last registers saved, newest first.</p></div></header>
        @if ($b['recent']->isEmpty())
          <p class="at-empty">Nothing yet.</p>
        @else
          <ul class="at-list">
            @foreach ($b['recent'] as $r)
              <li>
                <div class="who">
                  <b>{{ $r['class'] }} · {{ $r['day']->isToday() ? 'today' : $r['day']->format('D j M') }}{{ $r['session'] !== 'full_day' ? ' · ' . str_replace('_', ' ', $r['session']) : '' }}</b>
                  <span>{{ $r['by'] }} · {{ $r['at']->format('j M H:i') }}@if ($r['changed']) · changed after saving @endif</span>
                </div>
                <span class="num at-muted" style="font-size: .8125rem; white-space: nowrap">{{ $r['n'] }} marked
                  @if ($r['absent']) · <span class="c-bad">{{ $r['absent'] }} absent</span> @endif
                  @if ($r['late']) · <span class="c-late">{{ $r['late'] }} late</span> @endif
                </span>
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>

    <aside>
      <section class="at-card" aria-labelledby="watch-h">
        <header><div><h2 id="watch-h">Missing a lot this term</h2><p class="at-sub">Absent 3 or more days{{ $b['term'] ? ' in ' . $termName($b['term']) : '' }}.</p></div></header>
        @if ($b['watch']->isEmpty())
          <p class="at-empty">Nobody has missed 3 days{{ $b['term'] ? ' this term' : '' }}.</p>
        @else
          <ul class="at-list">
            @foreach ($b['watch'] as $w)
              <li>
                <div class="who"><b>{{ $w['name'] }}</b><span>{{ $w['class'] }} · absent <span class="num">{{ $w['absent'] }}</span> of {{ $w['of'] }} days</span></div>
                @if ($w['onPlan'])
                  <span class="at-pill plan">On a plan</span>
                @elseif (auth()->user()->can('create attendance plans'))
                  <a class="sp-button sp-quiet sp-sm" href="{{ route('attendance.plans.index', ['start' => $w['id']]) }}">Start plan</a>
                @endif
              </li>
            @endforeach
          </ul>
        @endif
      </section>

      <section class="at-card" aria-labelledby="trend-h">
        <header><div><h2 id="trend-h">In school, by day</h2><p class="at-sub">School days that had registers{{ $b['term'] ? ', ' . $termName($b['term']) : '' }}.</p></div></header>
        @if ($b['trend']->isEmpty())
          <p class="at-empty">No registers this term yet.</p>
        @else
          <div class="at-trend" role="list">
            @foreach ($b['trend'] as $t)
              <div class="d" role="listitem" title="{{ $t['day']->format('D j M') }}: {{ $t['rate'] }}% of {{ $t['n'] }} marked">
                <span class="visually-hidden">{{ $t['day']->format('l j F') }}: {{ $t['rate'] }}% in school</span>
                <div class="b" style="height: {{ max(2, $t['rate']) }}%" aria-hidden="true"></div>
                <span aria-hidden="true">{{ $t['day']->format('j/n') }}</span>
              </div>
            @endforeach
          </div>
          <div class="at-trend-key"><span>Lowest {{ $b['trend']->min('rate') }}%</span><span>Latest {{ $b['trend']->last()['rate'] }}%</span></div>
        @endif
      </section>
    </aside>
  </div>

</div>
</div>
@endsection
