<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Receipt {{ $receipt->number }}</title>
  <style>
    @page { size: A5 portrait; margin: 0; }
    html, body { margin: 0; padding: 0; background: #fff; }
    @include('content.receipts._paper-styles')
    .rc-paper { min-height: 209mm; }
    .rc-page + .rc-page { page-break-before: always; break-before: page; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  </style>
</head>
<body>
  <div class="rc-page">@include('content.receipts._paper', ['copyLabel' => $copies === 2 ? 'Parent copy' : null])</div>
  @if ($copies === 2)
    <div class="rc-page">@include('content.receipts._paper', ['copyLabel' => 'School copy'])</div>
  @endif
  <script>
    window.addEventListener('load', function () { setTimeout(function () { window.focus(); window.print(); }, 60); });
  </script>
</body>
</html>
