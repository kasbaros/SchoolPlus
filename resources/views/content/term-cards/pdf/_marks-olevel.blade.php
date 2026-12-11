{{-- O-level: activities on the 1–3 scale, CA out of 20, end of term out of 80, total, level. --}}
@php
  $acts = $c['columns']['activities'];
  $topics = $c['columns']['topics'];
  $w = $c['weights'];
  $initials = collect($c['rows'])->contains(fn($r) => filled($r['initials']));
@endphp
@if ($c['rows'])
<table class="rc-marks">
  <thead>
    <tr>
      <th class="l" rowspan="2" style="width: 24%;">Subject</th>
      @if ($acts || $topics)<th colspan="{{ $acts + ($topics ? 1 : 0) + 2 }}">Continuous assessment (scores 1–3)</th>@endif
      <th rowspan="2">CA<br>/{{ $n($w['ca_pct']) }}</th>
      <th rowspan="2">EOT<br>%</th>
      <th rowspan="2">EOT<br>/{{ $n($w['exam_pct']) }}</th>
      <th rowspan="2">Total<br>/100</th>
      <th rowspan="2">Level</th>
      <th rowspan="2" style="width: 13%;">Descriptor</th>
      @if ($initials)<th rowspan="2">Init.</th>@endif
    </tr>
    <tr>
      @if ($acts || $topics)
        @for ($i = 1; $i <= $acts; $i++)<th>A{{ $i }}</th>@endfor
        @if ($topics)<th>Topics</th>@endif
        <th>Avg</th>
        <th>Skill</th>
      @endif
    </tr>
  </thead>
  <tbody>
    @foreach ($c['rows'] as $r)
      <tr>
        <td class="l subj">{{ $r['name'] }}@if ($r['code']) <small>{{ $r['code'] }}</small>@endif</td>
        @if ($acts || $topics)
          @foreach ($r['activities'] as $a)<td>{{ $a === null ? '' : number_format($a, 1) }}</td>@endforeach
          @if ($topics)<td>{{ $r['topics'] === null ? '' : number_format($r['topics'], 1) }}</td>@endif
          <td class="strong">{{ $r['avg'] === null ? '–' : number_format($r['avg'], 2) }}</td>
          <td>{{ $r['avg_label'] ?? '–' }}</td>
        @endif
        <td>{{ $n($r['out_of_20']) }}</td>
        <td class="{{ $r['exam_pct'] === null ? 'muted' : '' }}">{{ $n($r['exam_pct']) }}</td>
        <td>{{ $n($r['out_of_80']) }}</td>
        <td class="strong">{{ $n($r['total']) }}</td>
        <td><span class="rc-pill" style="background: {{ $r['color'] ?: $ink }};">{{ $r['grade'] }}</span></td>
        <td>{{ $r['descriptor'] }}</td>
        @if ($initials)<td>{{ $r['initials'] }}</td>@endif
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td class="l">Overall</td>
      @if ($acts || $topics)<td colspan="{{ $acts + ($topics ? 1 : 0) + 2 }}"></td>@endif
      <td>{{ $n($c['overall']['out_of_20']) }}</td>
      <td></td>
      <td>{{ $n($c['overall']['out_of_80']) }}</td>
      <td>{{ $n($c['overall']['pct']) }}</td>
      <td>{{ $c['overall']['grade'] ?? '–' }}</td>
      <td>{{ $c['overall']['descriptor'] ?? '' }}</td>
      @if ($initials)<td></td>@endif
    </tr>
  </tfoot>
</table>
@if (collect($c['rows'])->contains(fn($r) => !$r['blended']))
  <p class="rc-note">Where a subject has no end-of-term assessment yet, its total is the continuous assessment alone. Levels describe achievement; learners are not ranked.</p>
@else
  <p class="rc-note">Total = continuous assessment ({{ $n($w['ca_pct']) }}%) + end-of-term assessment ({{ $n($w['exam_pct']) }}%). Levels describe achievement; learners are not ranked.</p>
@endif
@endif
