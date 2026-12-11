{{-- Primary: each exam of the term, the final mark, grade and points; aggregate of the four core subjects. --}}
@php
  $cols = $c['columns']['exams'];
  $initials = collect($c['rows'])->contains(fn($r) => filled($r['initials']));
  $final = 'Term';
@endphp
@if ($c['rows'])
<table class="rc-marks">
  <thead>
    <tr>
      <th class="l" style="width: 26%;">Subject</th>
      @foreach ($cols as $col)<th>{{ $col['label'] }}<br>/100</th>@endforeach
      <th>{{ $final }}<br>/100</th>
      <th>Grade</th>
      <th>Points</th>
      <th style="width: 15%;">Remark</th>
      @if ($initials)<th>Init.</th>@endif
    </tr>
  </thead>
  <tbody>
    @foreach ($c['rows'] as $r)
      <tr>
        <td class="l subj">{{ $r['name'] }}@if ($r['core']) <small>core</small>@endif</td>
        @foreach ($r['exams'] as $v)<td class="{{ $v === null ? 'muted' : '' }}">{{ $n($v) }}</td>@endforeach
        <td class="strong">{{ $n($r['final']) }}</td>
        <td class="rc-g" style="color: {{ $ink }};">{{ $r['grade'] }}</td>
        <td>{{ $r['points'] }}</td>
        <td>{{ $r['descriptor'] }}</td>
        @if ($initials)<td>{{ $r['initials'] }}</td>@endif
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td class="l">Total / aggregate</td>
      <td colspan="{{ count($cols) }}"></td>
      <td>{{ $n($c['overall']['total'], 0) }}</td>
      <td colspan="2">Agg. {{ $c['overall']['aggregate'] ?? '–' }}</td>
      <td>{{ $c['overall']['division'] ?? '–' }}</td>
      @if ($initials)<td></td>@endif
    </tr>
  </tfoot>
</table>
<p class="rc-note">Term mark = {{ $c['columns']['weights'] ?? 'the latest exam' }}. The aggregate adds the points of English, Mathematics, Science and Social Studies (4 is the best).</p>
@endif
