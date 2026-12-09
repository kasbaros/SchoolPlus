@extends('layouts/contentNavbarLayout')
@section('title', 'Report Card Preview - ' . ($student->first_name ?? '') . ' ' . ($student->surname ?? ''))

@section('vendor-style')
  <style>
    /* ============================================
       REPORT CARD PREVIEW PAGE
       ============================================ */
    :root {
      --rcp-primary: var(--brand-500);
      --rcp-primary-light: var(--brand-400);
      --rcp-primary-soft: rgba(var(--brand-500-rgb), 0.08);
      --rcp-success: #12b886;
      --rcp-success-soft: rgba(18, 184, 134, 0.1);
      --rcp-warning: #fab005;
      --rcp-warning-soft: rgba(250, 176, 5, 0.1);
      --rcp-danger: #fa5252;
      --rcp-info: #228be6;
      --rcp-surface: #ffffff;
      --rcp-surface-secondary: #f8f9fa;
      --rcp-border: #e9ecef;
      --rcp-text-primary: #212529;
      --rcp-text-secondary: #495057;
      --rcp-text-muted: #868e96;
      --rcp-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --rcp-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
      --rcp-radius-sm: 8px;
      --rcp-radius-md: 12px;
      --rcp-radius-lg: 16px;
      --rcp-transition: all 0.2s ease;
    }

    /* Breadcrumb */
    .rcp-breadcrumb {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 20px;
      font-size: 0.875rem;
    }

    .rcp-breadcrumb a {
      color: var(--rcp-text-muted);
      text-decoration: none;
    }

    .rcp-breadcrumb a:hover {
      color: var(--rcp-primary);
    }

    .rcp-breadcrumb .current {
      color: var(--rcp-text-primary);
      font-weight: 500;
    }

    /* Page Header */
    .rcp-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .rcp-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .rcp-student-avatar {
      width: 56px;
      height: 56px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--rcp-primary-soft);
      border-radius: 50%;
      color: var(--rcp-primary);
      font-size: 1.3rem;
      font-weight: 700;
    }

    .rcp-page-title {
      font-size: 1.4rem;
      font-weight: 700;
      color: var(--rcp-text-primary);
      margin: 0;
    }

    .rcp-page-subtitle {
      font-size: 0.9rem;
      color: var(--rcp-text-muted);
      margin: 4px 0 0 0;
    }

    .rcp-actions {
      display: flex;
      gap: 10px;
    }

    /* Buttons */
    .rcp-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--rcp-radius-sm);
      cursor: pointer;
      transition: var(--rcp-transition);
      text-decoration: none;
    }

    .rcp-btn-primary {
      color: white;
      background: var(--rcp-primary);
    }

    .rcp-btn-primary:hover {
      background: var(--rcp-primary-light);
      color: white;
    }

    .rcp-btn-secondary {
      color: var(--rcp-text-secondary);
      background: var(--rcp-surface);
      border: 1px solid var(--rcp-border);
    }

    .rcp-btn-secondary:hover {
      background: var(--rcp-surface-secondary);
      color: var(--rcp-text-primary);
    }

    .rcp-btn-success {
      color: white;
      background: var(--rcp-success);
    }

    .rcp-btn-success:hover {
      background: #0ca678;
      color: white;
    }

    /* Info Banner */
    .rcp-info-banner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding: 16px 20px;
      background: var(--rcp-primary-soft);
      border: 1px solid rgba(var(--brand-500-rgb), 0.15);
      border-radius: var(--rcp-radius-md);
      margin-bottom: 24px;
    }

    .rcp-info-banner-content {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .rcp-info-banner i {
      font-size: 1.4rem;
      color: var(--rcp-primary);
    }

    .rcp-info-banner-text {
      font-size: 0.9rem;
      color: var(--rcp-text-secondary);
    }

    .rcp-info-banner-text strong {
      color: var(--rcp-text-primary);
    }

    /* Report Card Container */
    .rcp-report-container {
      background: var(--rcp-surface);
      border: 1px solid var(--rcp-border);
      border-radius: var(--rcp-radius-lg);
      overflow: hidden;
      box-shadow: var(--rcp-shadow-md);
      max-width: 800px;
      margin: 0 auto;
    }

    /* School Header */
    .rcp-school-header {
      background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
      color: white;
      padding: 24px 30px;
      text-align: center;
    }

    .rcp-school-logo {
      width: 70px;
      height: 70px;
      background: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 12px;
      font-size: 1.8rem;
      color: #1a365d;
      font-weight: 700;
    }

    .rcp-school-name {
      font-size: 1.5rem;
      font-weight: 700;
      margin: 0 0 4px 0;
    }

    .rcp-school-motto {
      font-size: 0.9rem;
      opacity: 0.9;
      font-style: italic;
      margin: 0 0 8px 0;
    }

    .rcp-school-contacts {
      font-size: 0.8rem;
      opacity: 0.85;
      margin: 0;
    }

    .rcp-report-title {
      font-size: 1.1rem;
      font-weight: 600;
      margin: 16px 0 0 0;
      padding-top: 12px;
      border-top: 1px solid rgba(255, 255, 255, 0.2);
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    /* Student Info Section */
    .rcp-student-info {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
      padding: 20px 30px;
      background: var(--rcp-surface-secondary);
      border-bottom: 1px solid var(--rcp-border);
    }

    .rcp-info-item {
    }

    .rcp-info-label {
      font-size: 0.75rem;
      color: var(--rcp-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 4px;
    }

    .rcp-info-value {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--rcp-text-primary);
    }

    /* Results Table */
    .rcp-results-section {
      padding: 24px 30px;
    }

    .rcp-section-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--rcp-text-primary);
      margin: 0 0 16px 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .rcp-section-title i {
      color: var(--rcp-text-muted);
    }

    .rcp-results-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.875rem;
    }

    .rcp-results-table thead th {
      padding: 12px 14px;
      text-align: left;
      font-weight: 600;
      color: var(--rcp-text-secondary);
      background: var(--rcp-surface-secondary);
      border-bottom: 2px solid var(--rcp-border);
    }

    .rcp-results-table tbody td {
      padding: 12px 14px;
      border-bottom: 1px solid var(--rcp-border);
      vertical-align: middle;
    }

    .rcp-results-table tbody tr:last-child td {
      border-bottom: none;
    }

    .rcp-results-table tbody tr:hover {
      background: var(--rcp-surface-secondary);
    }

    .rcp-score-cell {
      font-weight: 700;
      text-align: center;
      padding: 6px 12px;
      border-radius: 6px;
    }

    .rcp-score-cell.excellent {
      background: var(--rcp-success-soft);
      color: var(--rcp-success);
    }

    .rcp-score-cell.good {
      background: rgba(34, 139, 230, 0.1);
      color: #228be6;
    }

    .rcp-score-cell.average {
      background: var(--rcp-warning-soft);
      color: #e67700;
    }

    .rcp-score-cell.poor {
      background: rgba(250, 82, 82, 0.1);
      color: var(--rcp-danger);
    }

    .rcp-grade-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 4px;
      font-weight: 600;
      font-size: 0.8rem;
    }

    /* Summary Section */
    .rcp-summary-section {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      padding: 20px 30px;
      background: var(--rcp-surface-secondary);
      border-top: 1px solid var(--rcp-border);
    }

    .rcp-summary-item {
      text-align: center;
    }

    .rcp-summary-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--rcp-primary);
    }

    .rcp-summary-label {
      font-size: 0.75rem;
      color: var(--rcp-text-muted);
      text-transform: uppercase;
    }

    /* Remarks Section */
    .rcp-remarks-section {
      padding: 20px 30px;
      border-top: 1px solid var(--rcp-border);
    }

    .rcp-remarks-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
    }

    .rcp-remarks-box {
      padding: 16px;
      background: var(--rcp-surface-secondary);
      border-radius: var(--rcp-radius-sm);
      border-left: 3px solid var(--rcp-primary);
    }

    .rcp-remarks-title {
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--rcp-text-muted);
      text-transform: uppercase;
      margin-bottom: 8px;
    }

    .rcp-remarks-text {
      font-size: 0.9rem;
      color: var(--rcp-text-primary);
      line-height: 1.5;
      font-style: italic;
    }

    /* Grading Key */
    .rcp-grading-key {
      padding: 20px 30px;
      border-top: 1px solid var(--rcp-border);
      background: var(--rcp-surface-secondary);
    }

    .rcp-grading-key-title {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--rcp-text-secondary);
      margin-bottom: 12px;
    }

    .rcp-grading-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .rcp-grade-item {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      background: var(--rcp-surface);
      border-radius: 4px;
      font-size: 0.8rem;
    }

    .rcp-grade-item strong {
      color: var(--rcp-text-primary);
    }

    .rcp-grade-item span {
      color: var(--rcp-text-muted);
    }

    /* Footer */
    .rcp-footer {
      padding: 20px 30px;
      border-top: 1px solid var(--rcp-border);
      text-align: center;
      font-size: 0.8rem;
      color: var(--rcp-text-muted);
    }

    /* Print Styles */
    @media print {
      .rcp-breadcrumb,
      .rcp-page-header,
      .rcp-hub .sp-head,
      .rcp-info-banner,
      .rcp-actions {
        display: none !important;
      }

      .rcp-report-container {
        box-shadow: none;
        border: none;
        max-width: 100%;
      }
    }

    /* Responsive */
    @media (max-width: 768px) {
      .rcp-student-info {
        grid-template-columns: repeat(2, 1fr);
      }

      .rcp-summary-section {
        grid-template-columns: repeat(2, 1fr);
      }

      .rcp-remarks-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Kit bridge: inside the SP kit the --rcp-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --rcp-border: var(--tk-border);
      --rcp-danger: var(--tk-bad);
      --rcp-primary: var(--tk-primary);
      --rcp-primary-light: var(--tk-primary-strong);
      --rcp-primary-soft: var(--tk-primary-soft);
      --rcp-radius-md: var(--tk-radius);
      --rcp-success: var(--tk-ok);
      --rcp-success-soft: var(--tk-ok-soft);
      --rcp-surface: var(--tk-surface);
      --rcp-surface-secondary: var(--tk-surface-2);
      --rcp-text-muted: var(--tk-ink-3);
      --rcp-text-primary: var(--tk-ink);
      --rcp-text-secondary: var(--tk-ink-2);
      --rcp-warning: var(--tk-warn);
      --rcp-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --rcp-info: #93c5fd;
      --rcp-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --rcp-shadow-sm: none;
    }
    .sp-page.rcp-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .rcp-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page rcp-hub">
  <div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    

  <x-sp.page-header eyebrow="Academics" title="{{ $student->first_name ?? '' }} {{ $student->surname ?? '' }}" lede="{{ $student->student_code ?? 'No Code' }} • {{ $class->name_level ?? $class->name ?? 'Unknown Class' }}">
    <x-slot:actions>
        <a href="{{ route('report-cards.index', ['exam_id' => $exam->id, 'class_id' => $class->id ?? '']) }}"
        class="sp-button sp-quiet">
        <i class='bx bx-arrow-back'></i> Back to List
        </a>
        <button onclick="window.print()" class="sp-button sp-quiet">
        <i class='bx bx-printer'></i> Print
        </button>
        <a href="{{ route('report-cards.download', ['exam_id' => $exam->id, 'student_id' => $student->id]) }}"
        class="sp-button sp-go">
        <i class='bx bx-download'></i> Download PDF
        </a>
    </x-slot:actions>
  </x-sp.page-header>
    <!-- Info Banner -->
    <div class="rcp-info-banner">
      <div class="rcp-info-banner-content">
        <i class='bx bx-info-circle'></i>
        <span class="rcp-info-banner-text">
        <strong>Preview Mode:</strong> This is how the report card will look when printed. Click "Download PDF" to save or "Print" to print directly.
      </span>
      </div>
    </div>

    <!-- Report Card -->
    <div class="rcp-report-container">

      <!-- School Header -->
      <div class="rcp-school-header">
        <div class="rcp-school-logo">
          @if (!empty($school->logo))
            <img src="{{ asset('storage/' . $school->logo) }}" alt="{{ $school->name }} badge" style="width: 100%; height: 100%; object-fit: contain;">
          @else
            {{ strtoupper(substr($school->name ?? 'S', 0, 2)) }}
          @endif
        </div>
        <h1 class="rcp-school-name">{{ $school->name ?? 'School Name' }}</h1>
        <p class="rcp-school-motto">{{ $school->motto ?? 'Excellence in Education' }}</p>
        <p class="rcp-school-contacts">
          {{ $school->address ?? '' }} {{ $school->phone ? '• Tel: ' . $school->phone : '' }} {{ $school->email ? '• ' . $school->email : '' }}
        </p>
        <h2 class="rcp-report-title">Student Report Card</h2>
      </div>

      <!-- Student Info -->
      <div class="rcp-student-info">
        <div class="rcp-info-item">
          <div class="rcp-info-label">Student Name</div>
          <div
            class="rcp-info-value">{{ $student->first_name ?? '' }} {{ $student->other_names ?? '' }} {{ $student->surname ?? '' }}</div>
        </div>
        <div class="rcp-info-item">
          <div class="rcp-info-label">Admission No.</div>
          <div class="rcp-info-value">{{ $student->student_code ?? '-' }}</div>
        </div>
        <div class="rcp-info-item">
          <div class="rcp-info-label">Class</div>
          <div class="rcp-info-value">{{ $class->name_level ?? $class->name ?? '-' }}</div>
        </div>
        <div class="rcp-info-item">
          <div class="rcp-info-label">Term</div>
          <div class="rcp-info-value">{{ $exam->term?->name ?? 'N/A' }}</div>
        </div>
        <div class="rcp-info-item">
          <div class="rcp-info-label">Academic Year</div>
          <div class="rcp-info-value">{{ $exam->academic_year ?? date('Y') }}</div>
        </div>
        <div class="rcp-info-item">
          <div class="rcp-info-label">Examination</div>
          <div class="rcp-info-value">{{ $exam->name ?? '-' }}</div>
        </div>
      </div>

      <!-- Results Table -->
      <div class="rcp-results-section">
        <h3 class="rcp-section-title"><i class='bx bx-table'></i> Subject Performance</h3>

        @if(count($subjects) > 0)
          <table class="rcp-results-table">
            <thead>
            <tr>
              <th>Subject</th>
              <th style="text-align: center;">Score</th>
              <th style="text-align: center;">Grade</th>
              <th style="text-align: center;">Points</th>
              <th style="text-align: center;">Class Avg</th>
              <th>Remarks</th>
            </tr>
            </thead>
            <tbody>
            @foreach($subjects as $subject)
              @php
                $scoreClass = 'average';
                $gradeColor = '#ffc107'; // Default yellow
                if ($subject['score'] >= 80) { $scoreClass = 'excellent'; $gradeColor = '#12b886'; }
                elseif ($subject['score'] >= 60) { $scoreClass = 'good'; $gradeColor = '#228be6'; }
                elseif ($subject['score'] < 40) { $scoreClass = 'poor'; $gradeColor = '#fa5252'; }
              @endphp
              <tr>
                <td><strong>{{ $subject['name'] }}</strong></td>
                <td style="text-align: center;">
                  <span class="rcp-score-cell {{ $scoreClass }}">{{ number_format($subject['score'], 0) }}%</span>
                </td>
                <td style="text-align: center;">
                  <span class="rcp-grade-badge" style="background: {{ $gradeColor }}; color: #fff;">
                    {{ $subject['grade'] }}
                  </span>
                </td>
                <td style="text-align: center;">{{ $subject['points'] ?? '-' }}</td>
                <td style="text-align: center;">{{ number_format($subject['class_average'], 1) }}%</td>
                <td>{{ $subject['remarks'] }}</td>
              </tr>
            @endforeach
            </tbody>
          </table>
        @else
          <div style="text-align: center; padding: 40px; color: var(--rcp-text-muted);">
            <i class='bx bx-info-circle' style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
            <p>No results recorded for this student in this examination.</p>
          </div>
        @endif
      </div>

      <!-- Summary -->
      <div class="rcp-summary-section">
        <div class="rcp-summary-item">
          <div class="rcp-summary-value">{{ number_format($summary['average'], 1) }}%</div>
          <div class="rcp-summary-label">Average Score</div>
        </div>
        <div class="rcp-summary-item">
          <div class="rcp-summary-value">{{ $summary['class_rank'] }}/{{ $summary['total_students'] }}</div>
          <div class="rcp-summary-label">Class Position</div>
        </div>
        <div class="rcp-summary-item">
          @php
            $__div = $summary['division'] ?? null;
            $__isA = ($exam->education_level ?? null) === 'a_level';
            $__headline = $__div ? ($__isA && $__div !== 'Incomplete' ? ($summary['uace_summary'] ?? $__div) : $__div) : $summary['overall_grade'];
            $__headlineLabel = $__div ? ($__isA ? 'UACE Points' : 'Division') : 'Overall Grade';
          @endphp
          <div class="rcp-summary-value">{{ $__headline }}</div>
          <div class="rcp-summary-label">{{ $__headlineLabel }}</div>
        </div>
        <div class="rcp-summary-item">
          <div class="rcp-summary-value">{{ number_format($summary['class_average'], 1) }}%</div>
          <div class="rcp-summary-label">Class Average</div>
        </div>
      </div>

      <!-- Remarks -->
      <div class="rcp-remarks-section">
        <h3 class="rcp-section-title"><i class='bx bx-message-square-detail'></i> Remarks</h3>
        <div class="rcp-remarks-grid">
          <div class="rcp-remarks-box">
            <div class="rcp-remarks-title">Class Teacher's Remarks</div>
            <div
              class="rcp-remarks-text">{{ $summary['teacher_remarks'] ?: 'Good performance. Keep up the excellent work and continue striving for improvement.' }}</div>
          </div>
          <div class="rcp-remarks-box">
            <div class="rcp-remarks-title">Head Teacher's Remarks</div>
            <div
              class="rcp-remarks-text">{{ $summary['head_teacher_remarks'] ?: 'A commendable effort this term. We look forward to even better results next term.' }}</div>
          </div>
        </div>
      </div>

      <!-- Grading Key -->
      <div class="rcp-grading-key">
        <div class="rcp-grading-key-title">Grading Scale</div>
        <div class="rcp-grading-grid">
          @foreach($grading_scale ?? [] as $grade)
            <div class="rcp-grade-item">
              <strong>{{ $grade['grade'] }}</strong>
              <span>({{ $grade['min'] }}-{{ $grade['max'] }}%)</span>
            </div>
          @endforeach
        </div>
      </div>

      <!-- Footer -->
      <div class="rcp-footer">
        <p>Generated on {{ now()->format('F d, Y \a\t h:i A') }}</p>
        <p style="margin-top: 4px;">{{ $school->name ?? 'School Name' }} • Report Card System</p>
      </div>

    </div>

  </div>
</div>
@endsection

@section('page-script')
  <script>
    // Keyboard shortcut for print
    document.addEventListener('keydown', function(e) {
      if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        window.print();
      }
    });
  </script>
@endsection
