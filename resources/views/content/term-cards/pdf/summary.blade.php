{{-- A class's term results on one landscape sheet. $cards: TermReportCards cards for the class. --}}
@php
  $first = $cards[0];
  $level = $first['level'];
  $school = $first['school'];
  $brand = \App\Support\BrandPalette::make($school->brand_color ?? null);
  $ink = $brand['text'];
  $tint = $brand['steps'][50] ?? '#f4f6fb';
  $n = fn($v, $d = 1) => $v === null ? '–' : (($t = number_format((float) $v, $d)) && str_contains($t, '.') ? rtrim(rtrim($t, '0'), '.') : $t);
  // Subject columns: every subject anyone in the class was assessed in, in card order.
  $subjects = collect($cards)->flatMap(fn($c) => collect($c['rows'])->map(fn($r) => ['id' => $r['subject_id'], 'code' => $r['code'] ?: \Illuminate\Support\Str::limit($r['name'], 4, ''), 'name' => $r['name']]))
    ->unique('id')->values();
  $ranked = $level !== 'o_level' && collect($cards)->contains(fn($c) => $c['position']);
  $rows = collect($cards);
  if ($ranked) {
    $rows = $rows->sortBy(fn($c) => $c['position'] ?? PHP_INT_MAX)->values();
  }
  $crest = $school->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->logo)
    ? 'data:image/png;base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($school->logo)) : null;
  $levelKeys = $level === 'o_level' ? array_keys($first['levelCounts']) : [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $first['classLabel'] }} summary – {{ $first['termLabel'] }}</title>
  <style>
    @page { margin: 8mm; size: A4 landscape; }
    body { margin: 0; font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 8px; color: #1d2330; }
    table { border-collapse: collapse; width: 100%; }
    .h td { vertical-align: middle; }
    .school { font-size: 14px; font-weight: bold; color: {{ $ink }}; text-transform: uppercase; }
    .title { font-size: 12px; font-weight: bold; margin-top: 2px; }
    .sub { color: #4b5260; font-style: italic; }
    .grid { margin-top: 6px; }
    .grid th { background: {{ $ink }}; color: #fff; padding: 3px 2px; font-size: 7px; border: 1px solid {{ $ink }}; }
    .grid td { border: 1px solid #dfe3ea; padding: 2.5px 2px; text-align: center; }
    .grid tbody tr:nth-child(even) td { background: #fafbfc; }
    .grid .l { text-align: left; }
    .grid .b { font-weight: bold; }
    .grid tfoot td { background: {{ $tint }}; font-weight: bold; }
    .foot { margin-top: 6px; color: #6b7280; font-size: 7.5px; }
  </style>
</head>
<body>
  <table class="h">
    <tr>
      @if ($crest)<td style="width: 48px;"><img src="{{ $crest }}" style="height: 42px; width: auto;" alt=""></td>@endif
      <td>
        <div class="school">{{ $school->name }}</div>
        <div class="title">{{ $first['classLabel'] }} summary results · {{ $first['termLabel'] }}</div>
        <div class="sub">{{ $level === 'o_level' ? 'Not ranked: levels describe achievement' : ($ranked ? 'In order of position' : 'Not ranked') }} · {{ count($cards) }} {{ Str::plural('learner', count($cards)) }}</div>
      </td>
    </tr>
  </table>

  <table class="grid">
    <thead>
      <tr>
        <th>{{ $ranked ? 'Pos.' : '#' }}</th>
        <th class="l" style="width: 16%;">Learner</th>
        <th>No.</th>
        @foreach ($subjects as $sub)<th title="{{ $sub['name'] }}">{{ $sub['code'] }}</th>@endforeach
        @if ($level === 'o_level')
          <th>CA /20</th><th>EOT /80</th><th>Total</th><th>Level</th><th>Descriptor</th>
          @foreach ($levelKeys as $g)<th>{{ $g }}s</th>@endforeach
        @elseif ($level === 'a_level')
          <th>Avg %</th><th>Principal passes</th><th>Points /20</th>
        @else
          <th>Total</th><th>Avg %</th><th>Agg.</th><th>Division</th>
        @endif
      </tr>
    </thead>
    <tbody>
      @foreach ($rows as $i => $c)
        @php $b = $c['broadsheet']; @endphp
        <tr>
          <td>{{ $ranked ? ($c['position'] ?? '–') : $i + 1 }}</td>
          <td class="l">{{ $c['name'] }}</td>
          <td>{{ $c['student']->student_code }}</td>
          @foreach ($subjects as $sub)
            @php $v = $b['by_subject'][$sub['id']] ?? null; @endphp
            <td>{{ $v === null ? '' : (is_numeric($v) ? $n($v, 0) : $v) }}</td>
          @endforeach
          @if ($level === 'o_level')
            <td>{{ $n($b['out_of_20']) }}</td><td>{{ $n($b['out_of_80']) }}</td>
            <td class="b">{{ $n($b['total']) }}</td><td class="b">{{ $b['grade'] ?? '–' }}</td><td>{{ $b['descriptor'] ?? '' }}</td>
            @foreach ($levelKeys as $g)<td>{{ $b['counts'][$g] ?? 0 }}</td>@endforeach
          @elseif ($level === 'a_level')
            <td>{{ $n($b['average']) }}</td><td>{{ $b['principal_passes'] }}</td><td class="b">{{ $b['points'] ?? '–' }}</td>
          @else
            <td>{{ $n($b['total'], 0) }}</td><td>{{ $n($b['average']) }}</td><td class="b">{{ $b['aggregate'] ?? '–' }}</td><td>{{ $b['division'] ?? '–' }}</td>
          @endif
        </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr>
        <td colspan="3" class="l">{{ $level === 'a_level' ? 'Grades' : ($level === 'o_level' ? 'Most common level' : 'Subject average') }}</td>
        @foreach ($subjects as $sub)
          @php $vals = collect($cards)->map(fn($c) => $c['broadsheet']['by_subject'][$sub['id']] ?? null)->filter(fn($v) => $v !== null && $v !== '·'); @endphp
          <td>
            @if ($vals->isEmpty())
            @elseif (is_numeric($vals->first())){{ $n($vals->avg()) }}
            @else{{ $vals->countBy()->sortDesc()->keys()->first() }}
            @endif
          </td>
        @endforeach
        @if ($level === 'o_level')
          <td colspan="5"></td>
          @foreach ($levelKeys as $g)<td>{{ collect($cards)->sum(fn($c) => $c['broadsheet']['counts'][$g] ?? 0) }}</td>@endforeach
        @elseif ($level === 'a_level')
          <td colspan="3"></td>
        @else
          <td colspan="4"></td>
        @endif
      </tr>
    </tfoot>
  </table>
  <div class="foot">
    {{ $level === 'o_level' ? 'Subject columns show each learner\'s level (A–E).' : ($level === 'a_level' ? 'Subject columns show each learner\'s UNEB letter.' : 'Subject columns show each learner\'s final mark out of 100.') }}
    Printed {{ now()->format('j M Y, H:i') }}.
  </div>
</body>
</html>
