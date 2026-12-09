<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Receipt {{ $receipt->number }}</title>
  <style>
    @page { size: A5 portrait; margin: 0; }
    html, body { margin: 0; padding: 0; }
    @include('content.receipts._paper-styles')
    .rc-paper { width: auto; min-height: 0; }
  </style>
</head>
<body>
  @include('content.receipts._paper', ['copyLabel' => null])
</body>
</html>
