{{-- One learner's term report card. $c is a TermReportCards card. --}}
@php
  $school = $c['school'];
  $s = $c['settings'];
  $disk = \Illuminate\Support\Facades\Storage::disk('public');
  $img = function (?string $path) use ($disk, $pdf) {
    if (!$path || !$disk->exists($path)) return null;
    return $pdf ? 'data:' . ($disk->mimeType($path) ?: 'image/jpeg') . ';base64,' . base64_encode($disk->get($path)) : asset('storage/' . $path);
  };
  $crest = $img($school->logo);
  $photo = $img($c['photo']);
  $watermark = $crest && filled($school->logo_watermark) && !in_array($school->logo_watermark, ['none', 'off'], true);
  $n = fn($v, $d = 1) => $v === null ? '–' : (($t = number_format((float) $v, $d)) && str_contains($t, '.') ? rtrim(rtrim($t, '0'), '.') : $t);
  $contacts = collect([$school->address, $s['phone'], $school->email])->filter(fn($v) => filled($v) && strtoupper(trim($v)) !== 'N/A')->implode('  ·  ');
  $subtitle = match ($c['level']) {
    'o_level' => 'Lower secondary · competence-based curriculum',
    'a_level' => 'Advanced level',
    default => 'Primary',
  };
  $levelColor = fn($grade) => collect($c['key'] ?? [])->firstWhere('grade', $grade)['color'] ?? $ink;
@endphp
<div class="rc">
  @if ($watermark)
    <div class="rc-wm"><img src="{{ $crest }}" alt="" style="width: 300px; height: auto;"></div>
  @endif
  <table class="rc-frame"><tr><td class="rc-top">

  <table class="rc-head">
    <tr>
      @if ($crest)<td class="rc-crest"><img src="{{ $crest }}" alt="{{ $school->name }} badge" style="height: 62px; width: auto; max-width: 66px;"></td>@endif
      <td>
        <div class="rc-school">{{ $school->name }}</div>
        @if (filled($s['motto']))<div class="rc-motto">“{{ $s['motto'] }}”</div>@endif
        @if ($contacts)<div class="rc-contacts">{{ $contacts }}</div>@endif
      </td>
      @if ($photo)<td class="rc-photo"><img src="{{ $photo }}" alt="Photo of {{ $c['name'] }}"></td>@endif
    </tr>
  </table>

  <table class="rc-title">
    <tr>
      <td><b>End of term report · {{ $c['termLabel'] }}</b></td>
      <td style="text-align: right;"><span>{{ $subtitle }}</span></td>
    </tr>
  </table>

  <table class="rc-learner">
    <tr>
      <td style="width: 38%;"><span class="rc-k">Learner</span><span class="rc-v rc-name">{{ $c['name'] }}</span></td>
      <td><span class="rc-k">Class</span><span class="rc-v">{{ $c['classLabel'] }}</span></td>
      <td><span class="rc-k">Learner no.</span><span class="rc-v">{{ $c['student']->student_code ?: '–' }}</span></td>
      <td><span class="rc-k">LIN</span><span class="rc-v">{{ $c['student']->LIN ?: '–' }}</span></td>
      <td><span class="rc-k">Sex</span><span class="rc-v">{{ $c['student']->gender ?: '–' }}</span></td>
    </tr>
  </table>

  {{-- The term at a glance --}}
  @php
    $att = $c['attendance'];
    $facts = match ($c['level']) {
      'o_level' => [
        ['Overall score', $c['overall']['pct'] !== null ? $n($c['overall']['pct']) . '%' : '–'],
        ['Overall level', $c['overall']['grade'] ? $c['overall']['grade'] . ' · ' . $c['overall']['descriptor'] : '–'],
        ['Subjects assessed', count($c['rows']) . ' of ' . (count($c['rows']) + count($c['not_assessed']))],
        ['Levels', collect($c['levelCounts'])->map(fn($v, $g) => "{$g} {$v}")->implode('  ')],
      ],
      'a_level' => array_values(array_filter([
        ['Total points', $c['overall']['points'] !== null ? $c['overall']['points'] . ' / ' . $c['overall']['max_points'] : '–'],
        ['Principal passes', $c['overall']['principal_passes'] . ' of 3'],
        ['Average mark', $c['overall']['average'] !== null ? $n($c['overall']['average']) . '%' : '–'],
        $c['position'] ? ['Position', $c['position'] . ' of ' . $c['classSize']] : null,
      ])),
      default => array_values(array_filter([
        ['Total marks', $n($c['overall']['total'], 0) . ' / ' . $c['overall']['out_of']],
        ['Average', $c['overall']['average'] !== null ? $n($c['overall']['average']) . '%' : '–'],
        ['Aggregate', $c['overall']['aggregate'] ?? '–'],
        ['Division', $c['overall']['division'] ?? '–'],
        $c['position'] ? ['Position', $c['position'] . ' of ' . $c['classSize']] : null,
      ])),
    };
    if ($att) {
      $facts[] = ['Attendance', $att['present'] . ' of ' . $att['days'] . ' ' . Str::plural('day', $att['days'])];
    }
  @endphp
  <table class="rc-facts">
    <tr>
      @foreach ($facts as [$k, $v])
        <td><span class="rc-k">{{ $k }}</span><span class="rc-v">{{ $v }}</span></td>
      @endforeach
    </tr>
  </table>

  @includeWhen($c['level'] === 'o_level', 'content.term-cards.pdf._marks-olevel')
  @includeWhen($c['level'] === 'a_level', 'content.term-cards.pdf._marks-alevel')
  @includeWhen($c['level'] === 'primary', 'content.term-cards.pdf._marks-primary')

  @if (!$c['rows'])
    <p class="rc-note"><b>No marks yet for this term.</b></p>
  @endif
  @if ($c['not_assessed'])
    <p class="rc-note"><b>Not assessed this term:</b> {{ implode(', ', $c['not_assessed']) }}.</p>
  @endif

  {{-- UCE project (S3–S4) --}}
  @if (($c['projectsDue'] ?? false))
    @php $p = $c['project']; @endphp
    <table class="rc-project">
      <tr>
        <td style="width: 18%;"><span class="rc-k">UCE project</span><span class="rc-v">{{ $p?->achievement !== null ? $n($p->achievement) . '%' : 'Not yet scored' }}</span></td>
        <td style="width: 42%;"><span class="rc-k">Title</span>{{ $p?->title ?: 'No title yet' }}@if ($p?->theme)<br><span style="color:#6b7280;">Theme: {{ $p->theme }}</span>@endif</td>
        <td><span class="rc-k">Stage</span>{{ $c['projectStages'][$p?->stage ?? 'not_started'] ?? '–' }}</td>
        <td>
          <span class="rc-k">Phases</span>
          @foreach ($c['projectPhases'] as $key => $label)
            {{ $label }}: {{ isset($p?->phase_scores[$key]) ? ($c['projectLevels'][$p->phase_scores[$key]] ?? $p->phase_scores[$key]) : '–' }}@if (!$loop->last)<br>@endif
          @endforeach
        </td>
      </tr>
    </table>
  @endif

  {{-- Grading key --}}
  @if ($c['level'] === 'a_level')
    <table class="rc-key">
      <tr>
        <th>Paper grades</th>
        @foreach ($c['key']['papers'] as [$g, $r])<td><b>{{ $g }}</b> {{ $r }}</td>@endforeach
      </tr>
      <tr>
        <th>Subject letters</th>
        <td colspan="9">
          @foreach ($c['key']['letters'] as $l)<b>{{ $l['grade'] }}</b> = {{ $l['points'] }} {{ Str::plural('point', $l['points']) }}@if (!$loop->last) &nbsp;·&nbsp; @endif @endforeach
          &nbsp;(best three principal subjects plus subsidiaries, out of 20)
        </td>
      </tr>
    </table>
  @else
    <table class="rc-key">
      <tr>
        <th rowspan="2">{{ $c['level'] === 'o_level' ? 'Levels' : 'Grades' }}</th>
        @foreach ($c['key'] as $k)<td><b>{{ $k['grade'] }}</b> {{ $k['range'] }}</td>@endforeach
      </tr>
      <tr>
        @foreach ($c['key'] as $k)<td>{{ $k['label'] }}</td>@endforeach
      </tr>
    </table>
  @endif

  </td></tr><tr><td class="rc-bottom">

  {{-- Comments --}}
  <table class="rc-remarks">
    <tr>
      <td class="who">Class teacher's comment @if ($c['classTeacher'])<small>{{ $c['classTeacher'] }}</small>@endif</td>
      <td class="say">{{ $c['remarks']['class'] }}</td>
      <td class="sign">Signature</td>
    </tr>
    <tr>
      <td class="who">{{ $s['head_teacher_title'] ?: 'Head teacher' }}'s comment @if ($c['headTeacher'])<small>{{ $c['headTeacher'] }}</small>@endif</td>
      <td class="say">{{ $c['remarks']['head'] }}</td>
      <td class="sign">Signature</td>
    </tr>
    @if ($c['remarks']['conduct'])
      <tr>
        <td class="who">Conduct</td>
        <td colspan="2">{{ $c['remarks']['conduct'] }}</td>
      </tr>
    @endif
  </table>

  <table class="rc-foot">
    <tr>
      <td>
        @if ($c['nextTerm'])
          <span class="rc-k">Next term begins</span>
          <span class="rc-v">{{ $c['nextTerm']->start_date?->format('l, j F Y') ?? '–' }}</span>
        @endif
        @if ($c['term']->end_date)
          <span class="rc-k" style="margin-top: 4px;">This term ends</span>
          <span class="rc-v">{{ $c['term']->end_date->format('j F Y') }}</span>
        @endif
        @if ($c['feesBalance'] !== null)
          <span class="rc-k" style="margin-top: 4px;">Fees balance</span>
          <span class="rc-v">{{ $c['feesBalance'] > 0 ? 'UGX ' . number_format($c['feesBalance']) : 'Nil' }}</span>
        @endif
      </td>
      <td style="width: 96px;"><div class="rc-stamp">School stamp</div></td>
      @if ($c['verify'])
        <td class="rc-qr"><img src="{{ $c['verify']['qr'] }}" alt="QR code to check this report"><br>Scan to verify<br><b>{{ $c['verify']['code'] }}</b></td>
      @endif
    </tr>
  </table>

  <table class="rc-fine">
    <tr>
      <td>{{ $s['footer_note'] }}</td>
      <td>Printed {{ now()->format('j M Y, H:i') }}</td>
    </tr>
  </table>
  </td></tr></table>
</div>
