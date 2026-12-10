{{-- One learner's O-level term report. Tables only, so dompdf lays it out like the browser. --}}
@php
  $fmt = fn($v, $d = 0) => $v === null ? '—' : number_format($v, $d);
  $name = trim(($student->first_name ?? '') . ' ' . ($student->other_names ?? '') . ' ' . ($student->surname ?? ''));
@endphp
<div class="tr-page">
  <table class="tr-head">
    <tr>
      @if ($school->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->logo))
        <td class="tr-head-logo">
          @include('_partials.school-logo', ['school' => $school, 'embed' => $pdf, 'size' => 62, 'class' => ''])
        </td>
      @endif
      <td class="tr-head-text">
        <div class="tr-school">{{ $school->name }}</div>
        @if ($school->motto)<div class="tr-motto">{{ $school->motto }}</div>@endif
        <div class="tr-contacts">
          {{ collect([$school->address, $school->phone, $school->email])
              ->filter(fn($v) => filled($v) && strtoupper(trim($v)) !== 'N/A')
              ->implode('  ·  ') }}
        </div>
      </td>
    </tr>
  </table>

  <div class="tr-title">
    <span>Term report</span>
    <small>Lower secondary · competence-based curriculum</small>
  </div>

  <table class="tr-info">
    <tr>
      <th>Learner</th><td>{{ $name }}</td>
      <th>Learner no.</th><td>{{ $student->student_code ?? '—' }}</td>
    </tr>
    <tr>
      <th>Class</th><td>{{ $class?->name_level ?? $class?->name ?? '—' }}</td>
      <th>Term</th><td>{{ $termLabel }}</td>
    </tr>
  </table>

  @if (empty($subjects))
    <p class="tr-empty">No assessment scores have been entered for this learner this term.</p>
  @else
    <table class="tr-results">
      <thead>
        <tr>
          <th class="tr-l">Subject</th>
          <th>Continuous<br>assessment</th>
          <th>End-of-term<br>assessment</th>
          <th>Score<br><span class="tr-unit">/100</span></th>
          <th>Level</th>
          <th class="tr-l">Achievement</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($subjects as $s)
          <tr>
            <td class="tr-l tr-subject">{{ $s['name'] }}</td>
            <td>
              {{ $fmt($s['ca_pct']) }}{{ $s['ca_pct'] !== null ? '%' : '' }}
              @if ($s['topics'])<div class="tr-sub">Topics {{ number_format($s['topics']['average'], 1) }}/3 · {{ $s['topics']['band'] }}</div>@endif
              @if ($s['ca_count'] > 0)<div class="tr-sub">{{ $s['ca_count'] }} {{ \Illuminate\Support\Str::plural('activity', $s['ca_count']) }}</div>@endif
            </td>
            <td>{{ $fmt($s['exam_pct']) }}{{ $s['exam_pct'] !== null ? '%' : '' }}</td>
            <td class="tr-score">{{ $fmt($s['final']) }}</td>
            <td><span class="tr-level" style="background: {{ $s['level']['color'] }};">{{ $s['level']['grade'] }}</span></td>
            <td class="tr-l">
              <strong>{{ $s['level']['label'] }}</strong>
              @if ($s['comment'])<div class="tr-comment">“{{ $s['comment'] }}”</div>@endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <p class="tr-note">
      @if ($blended)
        Score = {{ $fmt($weights['ca_pct']) }}% continuous assessment (topic scores and activities of integration)
        + {{ $fmt($weights['exam_pct']) }}% end-of-term assessment.
        Subjects without an end-of-term score use continuous assessment alone.
      @else
        No end-of-term assessment this term, so each score is the learner's continuous assessment.
      @endif
      This report shows levels of achievement, not positions.
    </p>

    @php $withTopics = collect($subjects)->filter(fn($s) => $s['topics']); @endphp
    @if ($withTopics->isNotEmpty())
      <div class="tr-h tr-h-gap">Topic scores <span class="tr-range">(1 Basic · 2 Moderate · 3 Outstanding)</span></div>
      <table class="tr-topics">
        @foreach ($withTopics as $s)
          <tr>
            <th>{{ $s['name'] }}</th>
            <td>
              @foreach ($s['topics']['list'] as $t)
                <span class="tr-topic">{{ $t['name'] }} <b>{{ $t['score'] }}</b></span>@if (!$loop->last)<span class="tr-dot"> · </span>@endif
              @endforeach
            </td>
          </tr>
        @endforeach
      </table>
    @endif


    <table class="tr-split">
      <tr>
        <td class="tr-split-l">
          <div class="tr-h">Levels this term</div>
          <table class="tr-counts">
            <tr>
              @foreach ($levelCounts as $grade => $count)
                <td><span class="tr-count-g">{{ $grade }}</span><span class="tr-count-n">{{ $count }}</span></td>
              @endforeach
            </tr>
          </table>
          @if ($pieces)
            <div class="tr-h tr-h-gap">Assessments counted</div>
            <ul class="tr-pieces">
              @foreach ($pieces as $p)
                <li>{{ $p['name'] }} <span>· {{ $p['kind'] }}</span></li>
              @endforeach
            </ul>
          @endif
        </td>
        <td class="tr-split-r">
          <div class="tr-h">What the levels mean</div>
          <table class="tr-key">
            @foreach ($levels as $l)
              <tr>
                <td class="tr-key-g"><span class="tr-level" style="background: {{ $l['color'] }};">{{ $l['grade'] }}</span></td>
                <td><strong>{{ $l['label'] }}</strong> <span class="tr-range">{{ $fmt($l['min']) }}+</span>
                  @if ($l['descriptor'])<div class="tr-sub">{{ $l['descriptor'] }}</div>@endif
                </td>
              </tr>
            @endforeach
          </table>
        </td>
      </tr>
    </table>
  @endif

  @if ($projectsDue)
    <div class="tr-h tr-h-gap">UCE project</div>
    @if ($project && ($project->title || $project->achievement !== null))
      <table class="tr-project">
        <tr>
          <th>Title</th>
          <td>{{ $project->title ?: '—' }}@if ($project->group_name) <span class="tr-range">· group {{ $project->group_name }}</span>@endif
            @if ($project->theme)<div class="tr-sub">Theme: {{ $project->theme }}</div>@endif
          </td>
          <th>Achievement</th>
          <td class="tr-score">{{ $project->achievement !== null ? $fmt((float) $project->achievement) . '%' : '—' }}</td>
        </tr>
        <tr>
          <th>Phases</th>
          <td colspan="3">
            @foreach ($projectPhases as $key => $label)
              @php $v = $project->phase_scores[$key] ?? null; @endphp
              <span class="tr-topic">{{ $label }} <b>{{ $v ? $v . ' ' . ($projectLevels[$v] ?? '') : 'not yet' }}</b></span>@if (!$loop->last)<span class="tr-dot"> · </span>@endif
            @endforeach
            <span class="tr-range"> — {{ $projectStages[$project->stage] ?? $project->stage }}</span>
          </td>
        </tr>
      </table>
    @endif
    @if (!$project || $project->achievement === null)
      <p class="tr-alert">
        <strong>No project score yet.</strong>
        UNEB reports the project separately and does not grade a UCE candidate without one.
      </p>
    @endif
  @endif

  <table class="tr-remarks">
    <tr>
      <th>Class teacher's comment</th>
      <td>{{ $classTeacherRemarks }}</td>
      <td class="tr-sign">Signature</td>
    </tr>
    <tr>
      <th>Head teacher's comment</th>
      <td>{{ $headTeacherRemarks }}</td>
      <td class="tr-sign">Signature &amp; stamp</td>
    </tr>
  </table>

  <div class="tr-foot">Printed {{ $generatedAt->format('j M Y') }}</div>
</div>
