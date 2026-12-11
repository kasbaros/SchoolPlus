{{-- A-level: each subject's papers with their grades, then the subject letter and points. --}}
@php
  $mid = $c['columns']['mid'];
  $initials = collect($c['rows'])->contains(fn($r) => filled($r['initials']));
  $groups = collect($c['rows'])->groupBy(fn($r) => $r['subsidiary'] ? 'Subsidiary subjects' : 'Principal subjects');
@endphp
@if ($c['rows'])
<table class="rc-marks">
  <thead>
    <tr>
      <th class="l" style="width: 26%;">Subject</th>
      @if ($mid)<th>Mid-term<br>%</th>@endif
      <th>Paper</th>
      <th>Mark<br>%</th>
      <th>Paper<br>grade</th>
      <th>Subject<br>mark %</th>
      <th>Grade</th>
      <th>Points</th>
      <th style="width: 18%;">Result</th>
      @if ($initials)<th>Init.</th>@endif
    </tr>
  </thead>
  <tbody>
    @foreach ($groups as $label => $rows)
      <tr class="grp"><td colspan="{{ 8 + ($mid ? 1 : 0) + ($initials ? 1 : 0) }}">{{ $label }}</td></tr>
      @foreach ($rows as $r)
        @php $papers = $r['papers'] ?: [['label' => '–', 'score' => null, 'grade' => '–']]; $span = count($papers); @endphp
        @foreach ($papers as $i => $p)
          <tr class="paper">
            @if ($i === 0)
              <td class="l subj" rowspan="{{ $span }}">{{ $r['name'] }}@if ($r['code']) <small>{{ $r['code'] }}</small>@endif</td>
              @if ($mid)<td rowspan="{{ $span }}">{{ $n($r['mid']) }}</td>@endif
            @endif
            <td>{{ $p['label'] }}</td>
            <td>{{ $n($p['score']) }}</td>
            <td>{{ $p['grade'] }}</td>
            @if ($i === 0)
              <td class="strong" rowspan="{{ $span }}">{{ $n($r['mark']) }}</td>
              <td rowspan="{{ $span }}" class="rc-g" style="font-size: 12px; color: {{ $ink }};">{{ $r['grade'] ?? '–' }}</td>
              <td rowspan="{{ $span }}" class="strong">{{ $r['points'] ?? '–' }}</td>
              <td rowspan="{{ $span }}">{{ $r['descriptor'] }}</td>
              @if ($initials)<td rowspan="{{ $span }}">{{ $r['initials'] }}</td>@endif
            @endif
          </tr>
        @endforeach
      @endforeach
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td class="l">Total points (best three principal subjects + subsidiaries)</td>
      <td colspan="{{ 5 + ($mid ? 1 : 0) }}" style="text-align: right;">{{ $c['overall']['principal_passes'] }} principal {{ Str::plural('pass', $c['overall']['principal_passes']) }}</td>
      <td>{{ $c['overall']['points'] ?? '–' }} / {{ $c['overall']['max_points'] }}</td>
      <td></td>
      @if ($initials)<td></td>@endif
    </tr>
  </tfoot>
</table>
<p class="rc-note">Paper marks = {{ $c['columns']['weights'] ?? 'the latest exam' }}.</p>
@endif
