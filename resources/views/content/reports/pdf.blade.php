{{-- PDF export for every report (DomPDF). Inline CSS only; DejaVu Sans covers UGX and dashes. --}}
@php

  $sections = \App\Exports\ReportExport::sections($data);

  // Older saved reports carry rows under detailed_data / data instead of sections
  if (empty($sections)) {
    $rowsOf = function ($rows) {
      $rows = $rows instanceof \Illuminate\Support\Collection ? $rows->toArray() : (array) $rows;
      return array_values(array_map(fn ($r) => is_object($r) ? (array) $r : (array) $r, $rows));
    };
    $plain = fn ($v) => is_scalar($v) || $v === null;

    foreach (['detailed_data' => 'Details', 'data' => 'Data'] as $key => $label) {
      if (!empty($data[$key])) {
        $rows = $rowsOf($data[$key]);
        $cols = array_keys(array_filter($rows[0] ?? [], $plain));
        if ($cols) {
          $sections[] = [
            'title' => $label,
            'headings' => array_map(fn ($c) => ucfirst(str_replace('_', ' ', $c)), $cols),
            'rows' => array_map(fn ($r) => array_map(fn ($c) => $r[$c] ?? '', $cols), $rows),
          ];
        }
      }
    }

    $summary = array_filter((array) ($data['summary'] ?? []), $plain);
    if ($summary) {
      array_unshift($sections, [
        'title' => 'Summary',
        'headings' => ['Measure', 'Value'],
        'rows' => collect($summary)->map(fn ($v, $k) => [ucfirst(str_replace('_', ' ', $k)), $v])->values()->all(),
      ]);
    }
  }

  $cell = function ($v, $heading) {
    if (is_bool($v)) return $v ? 'Yes' : 'No';
    if (is_int($v) || is_float($v)) {
      return str_contains($heading, '%') ? rtrim(rtrim(number_format($v, 1), '0'), '.') : number_format($v);
    }
    return (string) $v;
  };
  $isNum = fn ($v) => is_int($v) || is_float($v);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $data['title'] ?? 'Report' }}</title>
  <style>
    @page { margin: 28px 30px 40px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1f2937; }
    .head { border-bottom: 2px solid #2563eb; padding-bottom: 8px; margin-bottom: 14px; }
    .head-logo { float: right; }
    .school { font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: .06em; }
    h1 { font-size: 16px; margin: 2px 0 3px; color: #111827; }
    .meta { color: #6b7280; font-size: 9px; }
    h2 { font-size: 11px; margin: 16px 0 6px; color: #1e3a8a; }
    table { width: 100%; border-collapse: collapse; page-break-inside: auto; }
    tr { page-break-inside: avoid; }
    th { background: #eff6ff; color: #1e3a8a; text-align: left; font-weight: bold; padding: 5px 6px; border-bottom: 1px solid #bfdbfe; }
    td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    tr:nth-child(even) td { background: #f9fafb; }
    .num { text-align: right; white-space: nowrap; }
    table.kv { width: 60%; }
    table.kv td:first-child { color: #4b5563; width: 55%; }
    .empty { color: #6b7280; font-style: italic; padding: 6px 0; }
    .foot { position: fixed; bottom: -24px; left: 0; right: 0; font-size: 8px; color: #9ca3af; text-align: center; }
  </style>
</head>
<body>
  <div class="foot">{{ $data['title'] ?? 'Report' }} · generated {{ $data['generated_at'] ?? now()->format('F j, Y H:i') }}</div>

  <div class="head">
    @if(auth()->check() && auth()->user()->school)
      <div class="head-logo">@include('_partials.school-logo', ['school' => auth()->user()->school, 'embed' => true, 'size' => 40])</div>
      <div class="school">{{ auth()->user()->school->name }}</div>
    @endif
    <h1>{{ $data['title'] ?? 'Report' }}</h1>
    <div class="meta">Generated {{ $data['generated_at'] ?? now()->format('F j, Y H:i') }}</div>
  </div>

  @forelse($sections as $section)
    @php $isKv = $section['headings'] === ['Measure', 'Value']; @endphp
    <h2>{{ $section['title'] }}</h2>
    @if(empty($section['rows']))
      <div class="empty">Nothing to show for this selection.</div>
    @else
      <table class="{{ $isKv ? 'kv' : '' }}">
        @unless($isKv)
          <thead>
            <tr>
              @foreach($section['headings'] as $i => $h)
                <th class="{{ $isNum($section['rows'][0][$i] ?? null) ? 'num' : '' }}">{{ $h }}</th>
              @endforeach
            </tr>
          </thead>
        @endunless
        <tbody>
          @foreach($section['rows'] as $row)
            <tr>
              @foreach(array_values($row) as $i => $v)
                @php $heading = $isKv ? (string) ($row[0] ?? '') : ($section['headings'][$i] ?? ''); @endphp
                <td class="{{ $isNum($v) ? 'num' : '' }}">{{ $cell($v, $heading) }}</td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  @empty
    <div class="empty">This report has no data for the selected filters.</div>
  @endforelse
</body>
</html>
