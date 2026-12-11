{{-- Public: what a report card's QR code opens. No sign-in; shows only what the card itself shows. --}}
@php $s = $issue?->summary ?? []; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{{ $issue ? 'Report card verified' : 'Report card not found' }}</title>
  <style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f3f5f9; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #1d2330; padding: 16px; box-sizing: border-box; }
    .card { width: 100%; max-width: 420px; background: #fff; border: 1px solid #dfe3ea; border-radius: 14px; padding: 24px; }
    .badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 13px; font-weight: 600; }
    .ok { background: #e7f6ec; color: #1a7f37; }
    .bad { background: #fdecea; color: #b42318; }
    h1 { font-size: 20px; margin: 14px 0 2px; }
    .school { color: #4b5260; margin: 0 0 16px; }
    dl { display: grid; grid-template-columns: auto 1fr; gap: 8px 16px; margin: 0; font-size: 15px; }
    dt { color: #6b7280; }
    dd { margin: 0; font-weight: 600; }
    p.note { color: #6b7280; font-size: 13px; margin: 18px 0 0; line-height: 1.5; }
  </style>
</head>
<body>
  <main class="card">
    @if ($issue)
      <span class="badge ok">✓ Genuine report card</span>
      <h1>{{ $s['name'] ?? '' }}</h1>
      <p class="school">{{ $issue->school?->name }}</p>
      <dl>
        <dt>Class</dt><dd>{{ $s['class'] ?? '–' }}</dd>
        <dt>Term</dt><dd>{{ $s['term'] ?? '–' }}</dd>
        @if (!empty($s['overall']))<dt>Result</dt><dd>{{ $s['overall'] }}</dd>@endif
        @if (!empty($s['position']))<dt>Position</dt><dd>{{ $s['position'] }}</dd>@endif
        <dt>Subjects</dt><dd>{{ $s['subjects'] ?? '–' }}</dd>
        <dt>Issued</dt><dd>{{ $issue->issued_at?->format('j M Y') }}</dd>
      </dl>
      <p class="note">Check that these details match the printed card. If they don't, the card may have been changed. Contact the school.</p>
    @else
      <span class="badge bad">✕ Not found</span>
      <h1>We couldn't find this report card</h1>
      <p class="note">The code may have been typed wrongly, or the card was not issued by a school using SchoolPlus. Contact the school that issued it.</p>
    @endif
  </main>
</body>
</html>
