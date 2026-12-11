@extends('layouts/contentNavbarLayout')

@section('title', 'Class Summary - ' . $class->name)

@section('vendor-style')
  <style>
    /* ============================================
       CLASS SUMMARY - MATCHING STUDENTS HUB DESIGN
       ============================================ */

    :root {
      --cs-primary: #7950f2;
      --cs-primary-light: #9775fa;
      --cs-primary-soft: rgba(121, 80, 242, 0.08);
      --cs-primary-glow: rgba(121, 80, 242, 0.15);

      --cs-success: #12b886;
      --cs-success-soft: rgba(18, 184, 134, 0.1);
      --cs-danger: #fa5252;
      --cs-danger-soft: rgba(250, 82, 82, 0.1);
      --cs-warning: #fab005;
      --cs-warning-soft: rgba(250, 176, 5, 0.1);
      --cs-info: #228be6;
      --cs-info-soft: rgba(34, 139, 230, 0.1);
      --cs-green: #10b981;
      --cs-green-soft: rgba(16, 185, 129, 0.1);

      --cs-surface: #ffffff;
      --cs-surface-secondary: #f8f9fa;
      --cs-surface-tertiary: #f1f3f5;
      --cs-border: #e9ecef;

      --cs-text-primary: #212529;
      --cs-text-secondary: #495057;
      --cs-text-muted: #868e96;

      --cs-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --cs-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --cs-shadow-focus: 0 0 0 3px var(--cs-primary-glow);
      --cs-radius-sm: 8px;
      --cs-radius-md: 12px;
      --cs-radius-lg: 16px;
      --cs-transition: all 0.2s ease;
    }

    /* Breadcrumb */
    .cs-breadcrumb {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 16px;
      font-size: 0.875rem;
    }

    .cs-breadcrumb a {
      color: var(--cs-text-muted);
      text-decoration: none;
      transition: var(--cs-transition);
    }

    .cs-breadcrumb a:hover {
      color: var(--cs-primary);
    }

    .cs-breadcrumb span {
      color: var(--cs-text-muted);
    }

    .cs-breadcrumb .current {
      color: var(--cs-text-primary);
      font-weight: 500;
    }

    /* Page Header */
    .cs-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .cs-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .cs-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--cs-primary-soft);
      border-radius: var(--cs-radius-md);
      color: var(--cs-primary);
      font-size: 1.6rem;
    }

    .cs-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--cs-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .cs-page-subtitle {
      font-size: 0.9rem;
      color: var(--cs-text-muted);
      margin: 4px 0 0 0;
    }

    .cs-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .cs-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--cs-radius-sm);
      cursor: pointer;
      transition: var(--cs-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .cs-btn-primary {
      color: white;
      background: var(--cs-primary);
    }

    .cs-btn-primary:hover {
      background: var(--cs-primary-light);
      color: white;
    }

    .cs-btn-secondary {
      color: var(--cs-text-secondary);
      background: var(--cs-surface);
      border: 1px solid var(--cs-border);
    }

    .cs-btn-secondary:hover {
      background: var(--cs-surface-secondary);
      color: var(--cs-text-primary);
    }

    .cs-btn-success {
      color: white;
      background: var(--cs-success);
    }

    /* Stats Bar */
    .cs-stats-bar {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 991px) {
      .cs-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .cs-stats-bar {
        grid-template-columns: 1fr;
      }
    }

    .cs-stat-card {
      background: var(--cs-surface);
      border: 1px solid var(--cs-border);
      border-radius: var(--cs-radius-md);
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .cs-stat-icon {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--cs-radius-sm);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .cs-stat-icon.students {
      background: var(--cs-primary-soft);
      color: var(--cs-primary);
    }

    .cs-stat-icon.subjects {
      background: var(--cs-info-soft);
      color: var(--cs-info);
    }

    .cs-stat-icon.avg {
      background: var(--cs-green-soft);
      color: var(--cs-green);
    }

    .cs-stat-icon.pass {
      background: var(--cs-success-soft);
      color: var(--cs-success);
    }

    .cs-stat-value {
      font-size: 1.4rem;
      font-weight: 700;
      color: var(--cs-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .cs-stat-label {
      font-size: 0.8rem;
      color: var(--cs-text-muted);
    }

    /* Table Container */
    .cs-table-container {
      background: var(--cs-surface);
      border: 1px solid var(--cs-border);
      border-radius: var(--cs-radius-lg);
      overflow: hidden;
    }

    .cs-table-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 20px;
      border-bottom: 1px solid var(--cs-border);
    }

    .cs-table-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--cs-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .cs-table-title i {
      color: var(--cs-text-muted);
    }

    .cs-table-meta {
      font-size: 0.8rem;
      color: var(--cs-text-muted);
    }

    .cs-table-wrapper {
      overflow-x: auto;
    }

    .cs-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 900px;
    }

    .cs-table th {
      padding: 10px 12px;
      text-align: center;
      font-size: 0.7rem;
      font-weight: 600;
      color: var(--cs-text-secondary);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      background: var(--cs-surface-secondary);
      border-bottom: 2px solid var(--cs-border);
      white-space: nowrap;
      position: sticky;
      top: 0;
      z-index: 10;
    }

    .cs-table th.sticky-left {
      position: sticky;
      left: 0;
      z-index: 20;
      background: var(--cs-surface-secondary);
    }

    .cs-table th.subject-col {
      min-width: 50px;
      max-width: 70px;
      font-size: 0.65rem;
      writing-mode: vertical-rl;
      text-orientation: mixed;
      height: 90px;
      padding: 6px 3px;
    }

    .cs-table td {
      padding: 10px 12px;
      border-bottom: 1px solid var(--cs-border);
      font-size: 0.85rem;
      color: var(--cs-text-primary);
      text-align: center;
    }

    .cs-table td.sticky-left {
      position: sticky;
      left: 0;
      background: var(--cs-surface);
      z-index: 5;
      text-align: left;
    }

    .cs-table tr:hover td {
      background: var(--cs-surface-secondary);
    }

    .cs-table tr:hover td.sticky-left {
      background: #f1f3f5;
    }

    .cs-student-cell {
      min-width: 160px;
    }

    .cs-student-name {
      font-weight: 500;
      font-size: 0.85rem;
    }

    .cs-student-adm {
      font-size: 0.7rem;
      color: var(--cs-text-muted);
    }

    .cs-score {
      font-weight: 500;
    }

    .cs-score.high {
      color: var(--cs-success);
    }

    .cs-score.mid {
      color: var(--cs-warning);
    }

    .cs-score.low {
      color: var(--cs-danger);
    }

    .cs-score-grade {
      font-size: 0.65rem;
      color: var(--cs-text-muted);
      display: block;
    }

    .cs-total {
      font-weight: 600;
      background: var(--cs-surface-secondary) !important;
    }

    .cs-average {
      font-weight: 600;
      color: var(--cs-primary);
    }

    .cs-division-badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 10px;
      font-size: 0.7rem;
      font-weight: 600;
    }

    .cs-not-taking { color: #94a3b8; cursor: help; }
    .cs-division-badge.div-incomplete { background: #f1f5f9; color: #64748b; }
    .cs-division-badge.div-points { background: var(--brand-50); color: var(--brand-700); white-space: nowrap; }
    .cs-division-badge.div-1 {
      background: #dcfce7;
      color: #166534;
    }

    .cs-division-badge.div-2 {
      background: #dbeafe;
      color: #1e40af;
    }

    .cs-division-badge.div-3 {
      background: #fef3c7;
      color: #92400e;
    }

    .cs-division-badge.div-4 {
      background: #fee2e2;
      color: #991b1b;
    }

    .cs-rank {
      font-weight: 700;
    }

    .cs-rank.top {
      color: var(--cs-success);
    }

    .cs-rank-total {
      color: var(--cs-text-muted);
      font-weight: 400;
      font-size: 0.7rem;
    }

    /* Legend */
    .cs-legend {
      display: flex;
      gap: 20px;
      padding: 14px 20px;
      background: var(--cs-surface-secondary);
      border-top: 1px solid var(--cs-border);
      flex-wrap: wrap;
    }

    .cs-legend-item {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 0.75rem;
      color: var(--cs-text-secondary);
    }

    .cs-legend-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
    }

    /* Toast */
    .cs-toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      padding: 14px 20px;
      border-radius: var(--cs-radius-sm);
      color: white;
      font-size: 0.875rem;
      font-weight: 500;
      z-index: 9999;
      display: flex;
      align-items: center;
      gap: 10px;
      animation: slideInRight 0.3s ease;
    }

    .cs-toast.success {
      background: var(--cs-success);
    }

    .cs-toast.error {
      background: var(--cs-danger);
    }

    @keyframes slideInRight {
      from {
        transform: translateX(100%);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    @media print {
      .cs-breadcrumb, .cs-header-actions, .cs-hub .sp-head-actions {
        display: none;
      }

      .cs-table-container {
        box-shadow: none;
        border: 1px solid #000;
      }

      .cs-page-header, .cs-hub .sp-head {
        margin-bottom: 16px;
      }
    }

    /* Kit bridge: inside the SP kit the --cs-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --cs-border: var(--tk-border);
      --cs-danger: var(--tk-bad);
      --cs-danger-soft: var(--tk-bad-soft);
      --cs-primary: var(--tk-primary);
      --cs-primary-glow: var(--tk-primary-soft);
      --cs-primary-light: var(--tk-primary-strong);
      --cs-primary-soft: var(--tk-primary-soft);
      --cs-radius-md: var(--tk-radius);
      --cs-success: var(--tk-ok);
      --cs-success-soft: var(--tk-ok-soft);
      --cs-surface: var(--tk-surface);
      --cs-surface-secondary: var(--tk-surface-2);
      --cs-surface-tertiary: var(--tk-surface-2);
      --cs-text-muted: var(--tk-ink-3);
      --cs-text-primary: var(--tk-ink);
      --cs-text-secondary: var(--tk-ink-2);
      --cs-warning: var(--tk-warn);
      --cs-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --cs-green: #6ee7b7;
      --cs-green-soft: rgba(16, 185, 129, .14);
      --cs-info: #93c5fd;
      --cs-info-soft: rgba(59, 130, 246, .14);
      --cs-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
      --cs-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --cs-shadow-sm: none;
    }
    .sp-page.cs-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .cs-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
@php
  // New-curriculum (CBC) scales give levels only, so there is no division column.
  $summaryScale = $exam ? \App\Models\ResultSummary::scaleFor($exam) : null;
  $showDivision = $exam && $exam->education_level !== 'nursery' && !($summaryScale?->isCompetencyBased());
@endphp
@include('_partials.print-school-header', ['title' => 'Class summary: ' . $class->name, 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
<div class="sp-page cs-hub">
  <div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    

  <x-sp.page-header eyebrow="Academics" title="{{ $class->name_level }} - Results Summary" lede="{{ $exam->name }} • {{ $exam->academic_year }}">
    <x-slot:actions>
        <a href="{{ route('results.index', ['exam_id' => $exam->id, 'class_id' => $class->id]) }}"
        class="sp-button sp-quiet">
        <i class='bx bx-arrow-back'></i>
        Back to Results
        </a>
        <button class="sp-button sp-quiet" onclick="window.print()">
        <i class='bx bx-printer'></i>
        Print
        </button>
        <button class="sp-button sp-go" onclick="recalculateResults()">
        <i class='bx bx-refresh'></i>
        Recalculate
        </button>
    </x-slot:actions>
  </x-sp.page-header>

    <!-- Stats Bar -->
    <div class="cs-stats-bar">
      <div class="cs-stat-card">
        <div class="cs-stat-icon students">
          <i class='bx bx-group'></i>
        </div>
        <div>
          <div class="cs-stat-value">{{ count($students) }}</div>
          <div class="cs-stat-label">Students</div>
        </div>
      </div>

      <div class="cs-stat-card">
        <div class="cs-stat-icon subjects">
          <i class='bx bx-book'></i>
        </div>
        <div>
          <div class="cs-stat-value">{{ count($subjects) }}</div>
          <div class="cs-stat-label">Subjects</div>
        </div>
      </div>

      <div class="cs-stat-card">
        <div class="cs-stat-icon avg">
          <i class='bx bx-bar-chart-alt-2'></i>
        </div>
        <div>
          @php
            $classAvg = count($students) > 0 ? collect($students)->avg('average') : 0;
          @endphp
          <div class="cs-stat-value">{{ number_format($classAvg, 1) }}%</div>
          <div class="cs-stat-label">Class Average</div>
        </div>
      </div>

      <div class="cs-stat-card">
        <div class="cs-stat-icon pass">
          <i class='bx bx-check-circle'></i>
        </div>
        <div>
          @php
            // Averages are percentages; the pass mark is out of the exam's maximum.
            $passPct = $exam->max_score > 0 ? (float) ($exam->pass_score ?? 40) / (float) $exam->max_score * 100 : 40;
            $passCount = collect($students)->where('average', '>=', $passPct)->count();
            $passRate = count($students) > 0 ? round(($passCount / count($students)) * 100) : 0;
          @endphp
          <div class="cs-stat-value">{{ $passRate }}%</div>
          <div class="cs-stat-label">Pass Rate</div>
        </div>
      </div>
    </div>

    <!-- Master Sheet Table -->
    <div class="cs-table-container">
      <div class="cs-table-header">
        <h3 class="cs-table-title">
          <i class='bx bx-spreadsheet'></i>
          Master Sheet
        </h3>
        <span class="cs-table-meta">{{ count($students) }} students &bull; {{ count($subjects) }} subjects</span>
      </div>

      <div class="cs-table-wrapper">
        <table class="cs-table">
          <thead>
          <tr>
            <th class="sticky-left" style="width: 40px; left: 0;">#</th>
            <th class="sticky-left cs-student-cell" style="left: 40px;">Student</th>
            @foreach($subjects as $subject)
              <th class="subject-col" title="{{ $subject->name }}">
                {{ $subject->code ?? Str::limit($subject->name, 6) }}
              </th>
            @endforeach
            <th>Total</th>
            <th title="Average of the subject marks, as a percentage">Avg %</th>
            <th>Grade</th>
            @if($showDivision)
              <th>Div</th>
            @endif
            <th>Rank</th>
          </tr>
          </thead>
          <tbody>
          @forelse($students as $index => $student)
            <tr>
              <td class="sticky-left" style="left: 0;">{{ $index + 1 }}</td>
              <td class="sticky-left cs-student-cell" style="left: 40px;">
                <div class="cs-student-name">{{ $student['student_name'] }}</div>
                <div class="cs-student-adm">{{ $student['admission_no'] }}</div>
              </td>
              @foreach($subjects as $subjectId => $subject)
                @php
                  $subjectData = $student['subjects'][$subjectId] ?? null;
                  $score = $subjectData['score'] ?? null;
                  $scoreClass = '';
                  if ($score !== null) {
                    $pct = (float) $score / \App\Models\Result::outOf($exam, (int) $subjectId) * 100;
                    if ($pct >= 70) $scoreClass = 'high';
                    elseif ($pct >= 50) $scoreClass = 'mid';
                    else $scoreClass = 'low';
                  }
                @endphp
                <td class="cs-score {{ $scoreClass }}">
                  @if($subjectData && !($subjectData['takes'] ?? true))
                    <span class="cs-not-taking" title="Doesn't take {{ $subject->name }}">–</span>
                  @elseif($score !== null)
                    {{ number_format($score, 0) }}
                    @if($subjectData['grade'])
                      <span class="cs-score-grade">{{ $subjectData['grade'] }}</span>
                    @endif
                  @else
                    <span style="color: #cbd5e1;">-</span>
                  @endif
                </td>
              @endforeach
              <td class="cs-total">{{ number_format($student['total_marks'], 0) }}</td>
              <td class="cs-average">{{ number_format($student['average'], 1) }}</td>
              <td>
                @if($student['overall_grade'])
                  <strong>{{ $student['overall_grade'] }}</strong>
                @else
                  -
                @endif
              </td>
              @if($showDivision)
                <td>
                  @if($student['division'])
                    @php
                      $div = $student['division'];
                      $divClass = 'div-4';
                      if ($div === 'Incomplete') $divClass = 'div-incomplete';
                      elseif ($exam->education_level === 'a_level') $divClass = 'div-points';
                      elseif (str_contains($div, '1')) $divClass = 'div-1';
                      elseif (str_contains($div, '2')) $divClass = 'div-2';
                      elseif (str_contains($div, '3')) $divClass = 'div-3';
                      $divText = $exam->education_level === 'a_level' && $div !== 'Incomplete'
                        ? ($student['uace_summary'] ?? $div)
                        : str_replace('Division ', 'Div ', $div);
                    @endphp
                    <span class="cs-division-badge {{ $divClass }}" @if($divClass === 'div-incomplete') title="Fewer subjects than the division needs" @endif>{{ $divText }}</span>
                  @else
                    -
                  @endif
                </td>
              @endif
              <td>
              <span class="cs-rank {{ $student['class_rank'] <= 3 ? 'top' : '' }}">
                {{ $student['class_rank'] ?? '-' }}
              </span>
                @if($student['total_in_class'])
                  <span class="cs-rank-total">/{{ $student['total_in_class'] }}</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ count($subjects) + 6 }}"
                  style="text-align: center; padding: 40px; color: var(--cs-text-muted);">
                <i class='bx bx-info-circle' style="font-size: 2rem; display: block; margin-bottom: 8px;"></i>
                No results found. Please enter marks first.
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>

      <div class="cs-legend">
        <div class="cs-legend-item">
          <span class="cs-legend-dot" style="background: var(--cs-success);"></span>
          <span>High (70%+)</span>
        </div>
        <div class="cs-legend-item">
          <span class="cs-legend-dot" style="background: var(--cs-warning);"></span>
          <span>Mid (50–69%)</span>
        </div>
        <div class="cs-legend-item">
          <span class="cs-legend-dot" style="background: var(--cs-danger);"></span>
          <span>Low (under 50%)</span>
        </div>
      </div>
    </div>

  </div>
</div>
@endsection

@section('page-script')
  <script>
    const examId = {{ $exam->id }};
    const classId = {{ $class->id }};

    async function recalculateResults() {
      try {
        const response = await fetch('/results/recalculate', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          },
          body: JSON.stringify({ exam_id: examId, class_id: classId })
        });

        const data = await response.json();

        if (data.success) {
          setTimeout(() => location.reload(), 1500);
        } else {
        }
      } catch (error) {
        console.error('Error:', error);
      }
    }

  </script>
@endsection
