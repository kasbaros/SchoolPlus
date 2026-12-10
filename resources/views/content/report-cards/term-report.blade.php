{{--
  O-level term report(s). $reports is a list of OLevelTermReport::build() arrays;
  $pdf is true when dompdf renders it (images inlined, no screen toolbar).
--}}
@php
  $first = $reports[0] ?? null;
  $brand = \App\Support\BrandPalette::make($first['school']->brand_color ?? null);
  $ink = $brand['text'];
  $tint = $brand['steps'][50] ?? '#f5f5ff';
  $line = $brand['steps'][200] ?? '#d4d4f5';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Term report{{ count($reports) === 1 ? ' – ' . trim(($first['student']->first_name ?? '') . ' ' . ($first['student']->surname ?? '')) : 's' }}</title>
  <style>
    @page { margin: 10mm; size: A4 portrait; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; font-size: 10.5px; line-height: 1.4; color: #1f2430; background: {{ $pdf ? '#fff' : '#eef0f4' }}; }
    .tr-page { background: #fff; width: 190mm; margin: 0 auto; padding: {{ $pdf ? '0' : '12mm 10mm' }}; }
    .tr-page + .tr-page { page-break-before: always; }
    table { border-collapse: collapse; width: 100%; }

    .tr-head td { vertical-align: middle; }
    .tr-head-logo { width: 80px; }
    .tr-school { font-size: 17px; font-weight: bold; letter-spacing: .4px; color: {{ $ink }}; text-transform: uppercase; }
    .tr-motto { font-style: italic; color: #555b66; margin-top: 1px; }
    .tr-contacts { color: #555b66; font-size: 9.5px; margin-top: 3px; }

    .tr-title { margin: 10px 0 8px; padding: 6px 10px; border-top: 2px solid {{ $ink }}; border-bottom: 1px solid {{ $line }}; background: {{ $tint }}; }
    .tr-title span { font-size: 13px; font-weight: bold; color: {{ $ink }}; text-transform: uppercase; letter-spacing: .6px; }
    .tr-title small { float: right; color: #555b66; font-size: 9.5px; margin-top: 3px; }

    .tr-info th, .tr-info td { padding: 4px 6px; border-bottom: 1px solid #e3e5ea; text-align: left; }
    .tr-info th { width: 16%; color: #555b66; font-weight: normal; }
    .tr-info td { font-weight: bold; }

    .tr-results { margin-top: 10px; }
    .tr-results th { background: {{ $ink }}; color: #fff; font-size: 9px; font-weight: bold; padding: 5px 4px; text-align: center; line-height: 1.25; }
    .tr-results td { padding: 5px 4px; text-align: center; border-bottom: 1px solid #e3e5ea; vertical-align: middle; }
    .tr-results tbody tr:nth-child(even) td { background: #fafbfc; }
    .tr-l { text-align: left !important; }
    .tr-subject { font-weight: bold; }
    .tr-unit { font-weight: normal; opacity: .8; }
    .tr-score { font-weight: bold; font-size: 11.5px; }
    .tr-level { display: inline-block; min-width: 20px; padding: 2px 5px; border-radius: 3px; color: #fff; font-weight: bold; text-align: center; }
    .tr-sub { color: #6b7280; font-size: 8.5px; }
    .tr-comment { color: #444a55; font-style: italic; font-size: 9px; }
    .tr-missing { color: #b42318; font-weight: bold; font-size: 9px; }

    .tr-topics { margin-top: 2px; }
    .tr-topics th, .tr-topics td { padding: 3px 4px; border-bottom: 1px solid #eef0f3; text-align: left; vertical-align: top; font-size: 9px; }
    .tr-topics th { width: 24%; color: #1f2430; }
    .tr-topic b { color: {{ $ink }}; }
    .tr-dot { color: #b0b5bf; }
    .tr-project th, .tr-project td { padding: 4px 6px; border-bottom: 1px solid #eef0f3; text-align: left; vertical-align: top; font-size: 9.5px; }
    .tr-project th { width: 13%; color: #555b66; font-weight: normal; }
    .tr-note { color: #555b66; font-size: 9px; margin: 6px 0 0; }
    .tr-alert { margin: 8px 0 0; padding: 6px 8px; border-left: 3px solid #b42318; background: #fef3f2; color: #7a271a; font-size: 9.5px; }
    .tr-empty { padding: 24px; text-align: center; color: #6b7280; border: 1px dashed #d0d4db; margin-top: 12px; }

    .tr-split { margin-top: 12px; }
    .tr-split > tbody > tr > td, .tr-split > tr > td { vertical-align: top; }
    .tr-split-l { width: 42%; padding-right: 12px; }
    .tr-h { font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; color: {{ $ink }}; margin-bottom: 4px; }
    .tr-h-gap { margin-top: 10px; }
    .tr-counts td { text-align: center; border: 1px solid #e3e5ea; padding: 4px 2px; }
    .tr-count-g { display: block; font-size: 9px; color: #6b7280; }
    .tr-count-n { display: block; font-size: 13px; font-weight: bold; }
    .tr-pieces { margin: 0; padding-left: 14px; font-size: 9px; }
    .tr-pieces span { color: #6b7280; }
    .tr-key td { padding: 3px 4px; border-bottom: 1px solid #eef0f3; vertical-align: top; font-size: 9px; }
    .tr-key-g { width: 30px; }
    .tr-range { color: #6b7280; }

    .tr-remarks { margin-top: 14px; }
    .tr-remarks th, .tr-remarks td { border: 1px solid #d9dce2; padding: 8px 6px; text-align: left; vertical-align: top; height: 42px; }
    .tr-remarks th { width: 22%; background: {{ $tint }}; font-size: 9.5px; color: {{ $ink }}; }
    .tr-sign { width: 20%; color: #9aa0aa; font-size: 8.5px; vertical-align: bottom !important; }
    .tr-foot { margin-top: 8px; text-align: right; color: #9aa0aa; font-size: 8.5px; }

    .tr-bar { position: sticky; top: 0; z-index: 2; display: flex; gap: 8px; justify-content: flex-end; padding: 10px 16px; background: #fff; border-bottom: 1px solid #e3e5ea; font-family: system-ui, sans-serif; }
    .tr-bar a, .tr-bar button { font: inherit; font-size: 13px; padding: 7px 14px; border-radius: 6px; border: 1px solid #d0d4db; background: #fff; color: #1f2430; text-decoration: none; cursor: pointer; }
    .tr-bar .tr-go { background: {{ $brand['button'] }}; color: {{ $brand['button_ink'] }}; border-color: transparent; }
    .tr-screen-gap { height: 16px; }
    @media print {
      body { background: #fff; }
      .tr-bar, .tr-screen-gap { display: none; }
      .tr-page { padding: 0; width: auto; }
    }
  </style>
</head>
<body>
@if (!$pdf && !empty($downloadUrl))
  <div class="tr-bar">
    <button type="button" onclick="window.print()">Print</button>
    <a class="tr-go" href="{{ $downloadUrl }}">Download PDF</a>
  </div>
  <div class="tr-screen-gap"></div>
@endif
@foreach ($reports as $report)
  @include('content.report-cards._term-report-page', $report + ['pdf' => $pdf])
@endforeach
</body>
</html>
