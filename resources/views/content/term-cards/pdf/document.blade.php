{{--
  Term report cards, one A4 page each. $cards: TermReportCards card arrays.
  $pdf: true when dompdf renders it (images inlined, no screen toolbar).
  Tables only, so dompdf lays it out the way the browser does.
--}}
@php
  $first = $cards[0] ?? null;
  $brand = \App\Support\BrandPalette::make($first['school']->brand_color ?? null);
  $ink = $brand['text'];
  $tint = $brand['steps'][50] ?? '#f4f6fb';
  $line = $brand['steps'][200] ?? '#d5dae6';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ count($cards) === 1 ? 'Report card – ' . $first['name'] : 'Report cards – ' . ($first['classLabel'] ?? '') }}</title>
  <style>
    @page { margin: 9mm 10mm; size: A4 portrait; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; font-size: 9.5px; line-height: 1.35; color: #1d2330; background: {{ $pdf ? '#fff' : '#e9ecf2' }}; }
    table { border-collapse: collapse; width: 100%; }
    .rc { position: relative; background: #fff; margin: 0 auto; {{ $pdf ? '' : 'width: 210mm; height: 297mm; padding: 9mm 10mm; box-shadow: 0 2px 14px rgba(20, 28, 45, .18); overflow: hidden;' }} }
    /* The sheet: content from the top, comments and signatures held at the foot of the A4 page. */
    .rc-frame > tbody > tr > td, .rc-frame > tr > td { padding: 0; }
    /* At least this tall, so the foot block lands at the bottom of the page; longer content just pushes it down. */
    .rc-top { vertical-align: top; height: 212mm; }
    .rc-bottom { vertical-align: bottom; }
    .rc + .rc { page-break-before: always; }
    .rc-wm { position: absolute; top: 95mm; left: 0; width: 100%; text-align: center; opacity: .06; }

    /* Header */
    .rc-head td { vertical-align: middle; }
    .rc-crest { width: 70px; }
    .rc-school { font-size: 17px; font-weight: bold; letter-spacing: .3px; color: {{ $ink }}; text-transform: uppercase; line-height: 1.15; }
    .rc-motto { font-style: italic; color: #4b5260; margin-top: 2px; }
    .rc-contacts { color: #4b5260; font-size: 8.5px; margin-top: 2px; }
    .rc-photo { width: 78px; text-align: right; }
    .rc-photo img { width: 72px; height: 72px; border: 1px solid {{ $line }}; }

    .rc-title { margin-top: 7px; border-top: 2px solid {{ $ink }}; border-bottom: 1px solid {{ $line }}; background: {{ $tint }}; }
    .rc-title td { padding: 5px 8px; }
    .rc-title b { font-size: 12px; color: {{ $ink }}; text-transform: uppercase; letter-spacing: .6px; }
    .rc-title span { color: #4b5260; font-size: 8.5px; }

    /* Learner */
    .rc-learner { margin-top: 6px; }
    .rc-learner td { padding: 3px 6px 3px 0; vertical-align: top; }
    .rc-k { display: block; color: #6b7280; font-size: 7.5px; text-transform: uppercase; letter-spacing: .4px; }
    .rc-v { display: block; font-weight: bold; font-size: 10px; }
    .rc-name { font-size: 13px !important; color: {{ $ink }}; }

    /* Summary strip */
    .rc-facts { margin-top: 6px; }
    .rc-facts td { border: 1px solid {{ $line }}; padding: 5px 6px; text-align: center; vertical-align: middle; }
    .rc-facts .rc-v { font-size: 12px; }
    .rc-facts .rc-k { margin-bottom: 1px; }
    .rc-pill { display: inline-block; padding: 1px 5px; border-radius: 3px; color: #fff; font-weight: bold; }

    /* Marks */
    .rc-marks { margin-top: 7px; }
    .rc-marks th { background: {{ $ink }}; color: #fff; font-size: 7.5px; font-weight: bold; padding: 4px 3px; text-align: center; line-height: 1.2; border: 1px solid {{ $ink }}; }
    .rc-marks td { padding: 3.5px 3px; text-align: center; border: 1px solid #dfe3ea; vertical-align: middle; }
    .rc-marks tbody tr:nth-child(even) td { background: #fafbfc; }
    .rc-marks .l { text-align: left; }
    .rc-marks .subj { font-weight: bold; }
    .rc-marks .subj small { color: #6b7280; font-weight: normal; }
    .rc-marks .strong { font-weight: bold; }
    .rc-marks .muted { color: #9aa1ad; }
    .rc-marks tfoot td { font-weight: bold; background: {{ $tint }}; border-top: 1.5px solid {{ $ink }}; }
    .rc-marks .grp td { background: {{ $tint }} !important; color: {{ $ink }}; font-weight: bold; text-align: left; font-size: 8px; text-transform: uppercase; letter-spacing: .4px; }
    .rc-marks .paper td { font-size: 8.5px; }
    .rc-g { font-weight: bold; }
    .rc-note { margin-top: 4px; color: #4b5260; font-size: 8.5px; }
    .rc-note b { color: #1d2330; }

    /* Key */
    .rc-key { margin-top: 6px; }
    .rc-key td { border: 1px solid #dfe3ea; padding: 3px 4px; text-align: center; font-size: 8px; }
    .rc-key th { border: 1px solid #dfe3ea; padding: 3px 4px; background: {{ $tint }}; color: {{ $ink }}; font-size: 7.5px; text-transform: uppercase; letter-spacing: .4px; text-align: left; width: 13%; }

    /* Project */
    .rc-project { margin-top: 6px; border: 1px solid {{ $line }}; }
    .rc-project td { padding: 4px 6px; vertical-align: top; font-size: 8.5px; }

    /* Comments */
    .rc-remarks { margin-top: 8px; }
    .rc-remarks td { border: 1px solid {{ $line }}; padding: 5px 7px; vertical-align: top; }
    .rc-remarks .who { width: 24%; background: {{ $tint }}; color: {{ $ink }}; font-weight: bold; font-size: 8.5px; }
    .rc-remarks .who small { display: block; color: #4b5260; font-weight: normal; margin-top: 2px; }
    .rc-remarks .say { font-style: italic; font-size: 9.5px; height: 30px; }
    .rc-remarks .sign { width: 22%; color: #9aa1ad; font-size: 7.5px; vertical-align: bottom; }

    /* Footer */
    .rc-foot { margin-top: 8px; }
    .rc-foot td { vertical-align: middle; }
    .rc-foot .rc-v { font-size: 10px; }
    .rc-stamp { box-sizing: content-box; width: 80px; height: 46px; padding-top: 34px; border: 1.5px dashed #b8bec9; border-radius: 41px; color: #9aa1ad; font-size: 8px; text-align: center; }
    .rc-qr { width: 86px; text-align: center; font-size: 7px; color: #4b5260; }
    .rc-qr img { width: 76px; height: 76px; }
    .rc-fine { margin-top: 6px; border-top: 1px solid #dfe3ea; padding-top: 3px; color: #8a919d; font-size: 7.5px; }
    .rc-fine td:last-child { text-align: right; }

    /* Screen only */
    .rc-bar { position: sticky; top: 0; z-index: 2; display: flex; gap: 8px; align-items: center; padding: 10px 16px; background: #fff; border-bottom: 1px solid #dfe3ea; font-family: system-ui, sans-serif; }
    .rc-bar .sp { flex: 1; }
    .rc-bar a, .rc-bar button { font: inherit; font-size: 13px; padding: 7px 14px; border-radius: 6px; border: 1px solid #d0d4db; background: #fff; color: #1d2330; text-decoration: none; cursor: pointer; }
    .rc-bar .go { background: {{ $brand['button'] }}; color: {{ $brand['button_ink'] }}; border-color: transparent; }
    .rc-gap { height: 16px; }
    @media print {
      body { background: #fff; }
      .rc-bar, .rc-gap { display: none; }
      .rc { padding: 0; width: auto; height: auto; box-shadow: none; }
    }
  </style>
</head>
<body>
@if (!$pdf)
  <div class="rc-bar">
    @isset($backUrl)<a href="{{ $backUrl }}">← Report cards</a>@endisset
    <span class="sp"></span>
    @isset($commentsUrl)<a href="{{ $commentsUrl }}">Comments &amp; photos</a>@endisset
    <button type="button" onclick="window.print()">Print</button>
    @isset($downloadUrl)<a class="go" href="{{ $downloadUrl }}">Download PDF</a>@endisset
  </div>
  <div class="rc-gap"></div>
@endif
@foreach ($cards as $card)
  @include('content.term-cards.pdf._card', ['c' => $card, 'pdf' => $pdf, 'ink' => $ink, 'tint' => $tint, 'line' => $line])
  @if (!$pdf && !$loop->last)<div class="rc-gap"></div>@endif
@endforeach
</body>
</html>
