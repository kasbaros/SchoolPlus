@extends('layouts/contentNavbarLayout')

@section('title', 'Marks Entry - ' . $subject->name)

@section('vendor-style')
  <style>
    :root {
      --me-primary: #10b981;
      --me-primary-light: #34d399;
      --me-primary-soft: rgba(16, 185, 129, 0.08);
      --me-primary-glow: rgba(16, 185, 129, 0.15);
      --me-success: #12b886;
      --me-success-soft: rgba(18, 184, 134, 0.1);
      --me-danger: #fa5252;
      --me-danger-soft: rgba(250, 82, 82, 0.1);
      --me-warning: #fab005;
      --me-warning-soft: rgba(250, 176, 5, 0.1);
      --me-info: #228be6;
      --me-info-soft: rgba(34, 139, 230, 0.1);
      --me-surface: #ffffff;
      --me-surface-secondary: #f8f9fa;
      --me-border: #e9ecef;
      --me-text-primary: #212529;
      --me-text-secondary: #495057;
      --me-text-muted: #868e96;
      --me-shadow-focus: 0 0 0 3px var(--me-primary-glow);
      --me-radius-sm: 8px;
      --me-radius-md: 12px;
      --me-radius-lg: 16px;
      --me-transition: all 0.2s ease;
    }

    .me-breadcrumb {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 16px;
      font-size: 0.875rem;
    }

    .me-breadcrumb a {
      color: var(--me-text-muted);
      text-decoration: none;
    }

    .me-breadcrumb a:hover {
      color: var(--me-primary);
    }

    .me-breadcrumb span {
      color: var(--me-text-muted);
    }

    .me-breadcrumb .current {
      color: var(--me-text-primary);
      font-weight: 500;
    }

    .me-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .me-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .me-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--me-primary-soft);
      border-radius: var(--me-radius-md);
      color: var(--me-primary);
      font-size: 1.6rem;
    }

    .me-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--me-text-primary);
      margin: 0;
    }

    .me-page-subtitle {
      font-size: 0.9rem;
      color: var(--me-text-muted);
      margin: 4px 0 0 0;
    }

    .me-page-meta {
      display: flex;
      gap: 16px;
      margin-top: 6px;
      font-size: 0.8rem;
      color: var(--me-text-secondary);
    }

    .me-page-meta span {
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .me-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .me-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--me-radius-sm);
      cursor: pointer;
      transition: var(--me-transition);
      text-decoration: none;
    }

    .me-btn-primary {
      color: white;
      background: var(--me-primary);
    }

    .me-btn-primary:hover {
      background: var(--me-primary-light);
      color: white;
    }

    .me-btn-secondary {
      color: var(--me-text-secondary);
      background: var(--me-surface);
      border: 1px solid var(--me-border);
    }

    .me-btn-secondary:hover {
      background: var(--me-surface-secondary);
    }

    .me-btn-success {
      color: white;
      background: var(--me-success);
    }

    .me-btn-success:hover {
      background: #0ca678;
      color: white;
    }

    .me-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .me-stats-bar {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 12px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .me-stats-bar {
        grid-template-columns: repeat(4, 1fr);
      }
    }

    @media (max-width: 767px) {
      .me-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .me-stat-card {
      background: var(--me-surface);
      border: 1px solid var(--me-border);
      border-radius: var(--me-radius-md);
      padding: 14px 16px;
      text-align: center;
    }

    .me-stat-value {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--me-text-primary);
      line-height: 1;
    }

    .me-stat-label {
      font-size: 0.75rem;
      color: var(--me-text-muted);
      margin-top: 4px;
    }

    .me-stat-card.success .me-stat-value {
      color: var(--me-success);
    }

    .me-stat-card.warning .me-stat-value {
      color: var(--me-warning);
    }

    .me-stat-card.danger .me-stat-value {
      color: var(--me-danger);
    }

    .me-stat-card.info .me-stat-value {
      color: var(--me-info);
    }

    .me-table-container {
      background: var(--me-surface);
      border: 1px solid var(--me-border);
      border-radius: var(--me-radius-lg);
      overflow: hidden;
    }

    .me-table-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 20px;
      border-bottom: 1px solid var(--me-border);
      flex-wrap: wrap;
      gap: 12px;
    }

    .me-table-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--me-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .me-table-title i {
      color: var(--me-text-muted);
    }

    .me-table-actions {
      display: flex;
      gap: 12px;
      align-items: center;
    }

    .me-count-badge {
      padding: 4px 10px;
      background: var(--me-surface-secondary);
      color: var(--me-text-secondary);
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .me-unsaved-badge {
      padding: 4px 10px;
      background: var(--me-warning-soft);
      color: var(--me-warning);
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: 20px;
      display: none;
    }

    .me-unsaved-badge.visible {
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .me-table-wrapper {
      overflow-x: auto;
    }

    .me-table {
      width: 100%;
      border-collapse: collapse;
    }

    .me-table th {
      padding: 12px 16px;
      text-align: left;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--me-text-secondary);
      text-transform: uppercase;
      background: var(--me-surface-secondary);
      border-bottom: 1px solid var(--me-border);
    }

    .me-table th.center {
      text-align: center;
    }

    .me-table td {
      padding: 12px 16px;
      border-bottom: 1px solid var(--me-border);
      font-size: 0.9rem;
      color: var(--me-text-primary);
    }

    .me-table tr:last-child td {
      border-bottom: none;
    }

    .me-table tr:hover {
      background: var(--me-surface-secondary);
    }

    .me-table tr.modified {
      background: var(--me-warning-soft);
    }

    .me-student-info {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .me-student-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--me-primary-soft);
      color: var(--me-primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
      font-size: 0.875rem;
    }

    .me-student-name {
      font-weight: 500;
    }

    .me-student-adm {
      font-size: 0.75rem;
      color: var(--me-text-muted);
    }

    .me-dropped-tag {
      display: inline-block;
      margin-left: .35rem;
      padding: 0 .4rem;
      border-radius: 99px;
      font-size: .68rem;
      font-weight: 600;
      color: var(--me-text-muted);
      border: 1px solid currentColor;
    }

    tr.is-not-taking .me-student-name,
    tr.is-not-taking .me-score-input { opacity: .6; }

    .me-score-input {
      width: 70px;
      padding: 8px 10px;
      border: 2px solid var(--me-border);
      border-radius: var(--me-radius-sm);
      font-size: 1rem;
      font-weight: 600;
      text-align: center;
      transition: var(--me-transition);
    }

    .me-score-input:focus {
      border-color: var(--me-primary);
      outline: none;
      box-shadow: var(--me-shadow-focus);
    }

    .me-score-input.has-value {
      border-color: var(--me-success);
      background: var(--me-success-soft);
    }

    .me-score-input.modified {
      border-color: var(--me-warning);
      background: var(--me-warning-soft);
    }

    .me-score-input.invalid {
      border-color: var(--me-danger);
      background: var(--me-danger-soft);
    }

    .me-paper-grade {
      min-height: 1rem;
      margin-top: 3px;
      font-size: .72rem;
      font-weight: 600;
      color: var(--me-text-muted);
      font-variant-numeric: tabular-nums;
    }

    .me-avg {
      font-weight: 600;
      font-variant-numeric: tabular-nums;
      color: var(--me-text-muted);
    }

    .me-grade-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 32px;
      padding: 4px 10px;
      border-radius: 16px;
      font-size: 0.8rem;
      font-weight: 600;
      color: white;
    }

    .me-rank {
      font-weight: 600;
    }

    .me-rank-total {
      color: var(--me-text-muted);
      font-size: 0.75rem;
      font-weight: 400;
    }

    /* Unsaved Changes Bar */
    .me-unsaved-bar {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      padding: 14px 24px;
      background: var(--me-warning);
      color: #000;
      display: flex;
      align-items: center;
      justify-content: space-between;
      z-index: 1000;
      transform: translateY(100%);
      transition: transform 0.3s ease;
    }

    .me-unsaved-bar.visible {
      transform: translateY(0);
    }

    .me-unsaved-bar-text {
      display: flex;
      align-items: center;
      gap: 10px;
      font-weight: 500;
    }

    .me-unsaved-bar-actions {
      display: flex;
      gap: 12px;
    }

    /* Saving Bar */
    .me-saving-bar {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      padding: 14px 24px;
      background: var(--me-text-primary);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      z-index: 1001;
      transform: translateY(100%);
      transition: transform 0.3s ease;
    }

    .me-saving-bar.visible {
      transform: translateY(0);
    }

    .me-saving-bar i {
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      from {
        transform: rotate(0deg);
      }
      to {
        transform: rotate(360deg);
      }
    }

    /* Bulk Upload Modal */
    .me-modal-backdrop {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.5);
      z-index: 1050;
      display: none;
      align-items: center;
      justify-content: center;
    }

    .me-modal-backdrop.visible {
      display: flex;
    }

    .me-modal {
      background: var(--me-surface);
      border-radius: var(--me-radius-lg);
      width: 100%;
      max-width: 520px;
      animation: modalIn 0.3s ease;
    }

    @keyframes modalIn {
      from {
        transform: translateY(-20px);
        opacity: 0;
      }
      to {
        transform: translateY(0);
        opacity: 1;
      }
    }

    .me-modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--me-border);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .me-modal-title {
      font-size: 1.1rem;
      font-weight: 600;
      margin: 0;
    }

    .me-modal-close {
      background: none;
      border: none;
      font-size: 1.5rem;
      color: var(--me-text-muted);
      cursor: pointer;
      line-height: 1;
    }

    .me-modal-close:hover {
      color: var(--me-text-primary);
    }

    .me-modal-body {
      padding: 24px;
    }

    .me-modal-footer {
      padding: 16px 24px;
      border-top: 1px solid var(--me-border);
      display: flex;
      justify-content: flex-end;
      gap: 12px;
    }

    .me-upload-zone {
      border: 2px dashed var(--me-border);
      border-radius: var(--me-radius-md);
      padding: 40px 24px;
      text-align: center;
      cursor: pointer;
      transition: var(--me-transition);
    }

    .me-upload-zone:hover, .me-upload-zone.dragover {
      border-color: var(--me-primary);
      background: var(--me-primary-soft);
    }

    .me-upload-zone i {
      font-size: 3rem;
      color: var(--me-text-muted);
      margin-bottom: 12px;
    }

    .me-upload-zone h4 {
      font-size: 1rem;
      margin: 0 0 8px 0;
    }

    .me-upload-zone p {
      font-size: 0.85rem;
      color: var(--me-text-muted);
      margin: 0;
    }

    .me-upload-zone input {
      display: none;
    }

    .me-template-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: var(--me-primary);
      font-size: 0.85rem;
      margin-top: 16px;
      cursor: pointer;
    }

    .me-template-link:hover {
      text-decoration: underline;
    }

    .me-toast {
      position: fixed;
      bottom: 80px;
      right: 24px;
      padding: 14px 20px;
      border-radius: var(--me-radius-sm);
      color: white;
      font-size: 0.875rem;
      font-weight: 500;
      z-index: 9999;
      display: flex;
      align-items: center;
      gap: 10px;
      animation: slideIn 0.3s ease;
    }

    .me-toast.success {
      background: var(--me-success);
    }

    .me-toast.error {
      background: var(--me-danger);
    }

    @keyframes slideIn {
      from {
        transform: translateX(100%);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    /* Kit bridge: inside the SP kit the --me-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --me-border: var(--tk-border);
      --me-danger: var(--tk-bad);
      --me-danger-soft: var(--tk-bad-soft);
      --me-primary: var(--tk-primary);
      --me-primary-glow: var(--tk-primary-soft);
      --me-primary-light: var(--tk-primary-strong);
      --me-primary-soft: var(--tk-primary-soft);
      --me-radius-md: var(--tk-radius);
      --me-success: var(--tk-ok);
      --me-success-soft: var(--tk-ok-soft);
      --me-surface: var(--tk-surface);
      --me-surface-secondary: var(--tk-surface-2);
      --me-text-muted: var(--tk-ink-3);
      --me-text-primary: var(--tk-ink);
      --me-text-secondary: var(--tk-ink-2);
      --me-warning: var(--tk-warn);
      --me-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --me-info: #93c5fd;
      --me-info-soft: rgba(59, 130, 246, .14);
      --me-shadow-focus: 0 4px 12px rgba(0, 0, 0, .3);
    }
    .sp-page.me-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .me-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page me-hub">
  <div class="container-xxl flex-grow-1 container-p-y">
    <!-- Breadcrumb -->
    

  <x-sp.page-header eyebrow="Academics" title="{{ $subject->name }}" lede="{{ $exam->name }} • {{ $class->name_level ?? $class->name ?? '' }}">
    <p class="sp-lede sp-head-meta">
      <span><i class='bx bx-calendar'></i> {{ $exam->date_range ?? '' }}</span>
      <span><i class='bx bx-target-lock'></i> Max: {{ number_format($exam->max_score ?? 100) }} | Pass: {{ number_format($exam->pass_score ?? 40) }}</span>
      </p>
    <x-slot:actions>
        <a href="{{ route('results.index', ['exam_id' => $exam->id, 'class_id' => $class->id]) }}"
        class="sp-button sp-quiet">
        <i class='bx bx-arrow-back'></i> Back
        </a>
        <button class="sp-button sp-quiet" onclick="openBulkUploadModal()">
        <i class='bx bx-upload'></i> Bulk Upload
        </button>
        <button class="sp-button sp-go" id="saveAllBtn" onclick="saveAllMarks()" disabled>
        <i class='bx bx-save'></i> Save All
        </button>
    </x-slot:actions>
  </x-sp.page-header>

    <!-- Stats Bar -->
    <div class="me-stats-bar">
      <div class="me-stat-card">
        <div class="me-stat-value" id="statTotal">{{ $stats['total_students'] ?? 0 }}</div>
        <div class="me-stat-label">Total</div>
      </div>
      <div class="me-stat-card success">
        <div class="me-stat-value" id="statEntered">{{ $stats['entered'] ?? 0 }}</div>
        <div class="me-stat-label">Entered</div>
      </div>
      <div class="me-stat-card warning">
        <div class="me-stat-value" id="statPending">{{ $stats['pending'] ?? 0 }}</div>
        <div class="me-stat-label">Pending</div>
      </div>
      <div class="me-stat-card info">
        <div class="me-stat-value" id="statAverage">{{ $stats['average'] ?? '-' }}</div>
        <div class="me-stat-label">Average</div>
      </div>
      <div class="me-stat-card success">
        <div class="me-stat-value" id="statPassRate">{{ $stats['pass_rate'] ?? 0 }}%</div>
        <div class="me-stat-label">Pass Rate</div>
      </div>
      <div class="me-stat-card">
        <div class="me-stat-value" id="statHighest">{{ $stats['highest'] ?? '-' }}</div>
        <div class="me-stat-label">Highest</div>
      </div>
      <div class="me-stat-card danger">
        <div class="me-stat-value" id="statLowest">{{ $stats['lowest'] ?? '-' }}</div>
        <div class="me-stat-label">Lowest</div>
      </div>
    </div>

    <!-- Marks Table -->
    <div class="me-table-container">
      <div class="me-table-header">
        <h3 class="me-table-title"><i class='bx bx-list-ul'></i> Student Marks</h3>
        <div class="me-table-actions">
          <span class="me-unsaved-badge" id="unsavedBadge"><i class='bx bx-error-circle'></i> Unsaved changes</span>
          <span class="me-count-badge">{{ count($marksData) }} students</span>
        </div>
      </div>
      <div class="me-table-wrapper">
        <table class="me-table">
          <thead>
          <tr>
            <th style="width: 50px;">#</th>
            <th>Student</th>
            @if(($paperCount ?? 0) > 0)
              @for($p = 1; $p <= $paperCount; $p++)
                <th class="center" style="width: 96px;">Paper {{ $p }}</th>
              @endfor
              <th class="center" style="width: 70px;" title="Average of the entered papers">Avg</th>
            @else
              <th class="center" style="width: 120px;">Score</th>
            @endif
            <th class="center" style="width: 80px;">Grade</th>
            <th class="center" style="width: 70px;">Points</th>
            <th class="center" style="width: 90px;">Rank</th>
          </tr>
          </thead>
          <tbody id="marksTableBody">
          @foreach($marksData as $index => $student)
            @php $notTaking = ($student['enrolment'] ?? 'taking') !== 'taking'; @endphp
            <tr data-student-id="{{ $student['student_id'] }}" class="{{ $notTaking ? 'is-not-taking' : '' }}">
              <td>{{ $index + 1 }}</td>
              <td>
                <div class="me-student-info">
                  <div class="me-student-avatar">{{ strtoupper(substr($student['student_name'], 0, 1)) }}</div>
                  <div>
                    <div class="me-student-name">{{ $student['student_name'] }}</div>
                    <div class="me-student-adm">{{ $student['admission_no'] }}
                      @if($notTaking)
                        <span class="me-dropped-tag" title="No longer takes this subject. The old mark is kept but can't be changed here.">{{ $student['enrolment'] === 'dropped' ? 'Dropped' : 'Not taking' }}</span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              @if(($paperCount ?? 0) > 0)
                @for($p = 1; $p <= $paperCount; $p++)
                  @php $paper = $student['papers'][$p] ?? null; @endphp
                  <td class="center">
                    <input type="number"
                           class="me-score-input me-paper-input {{ $paper ? 'has-value' : '' }}"
                           data-student-id="{{ $student['student_id'] }}"
                           data-paper="{{ $p }}"
                           data-key="{{ $student['student_id'] }}:{{ $p }}"
                           data-original="{{ $paper['score'] ?? '' }}"
                           value="{{ $paper['score'] ?? '' }}"
                           min="0" max="100" step="0.5"
                           aria-label="Paper {{ $p }} score for {{ $student['student_name'] }}"
                           @if($notTaking) disabled @endif
                           oninput="onScoreInput(this)"
                           onkeydown="handleKeyNav(event, this)">
                    <div class="me-paper-grade" data-key="{{ $student['student_id'] }}:{{ $p }}">{{ $paper['grade'] ?? '' }}</div>
                  </td>
                @endfor
                <td class="center"><span class="me-avg" data-student-id="{{ $student['student_id'] }}">{{ $student['score'] !== null ? rtrim(rtrim(number_format($student['score'], 1), '0'), '.') : '-' }}</span></td>
              @else
              <td class="center">
                <input type="number"
                       class="me-score-input {{ $student['score'] !== null ? 'has-value' : '' }}"
                       data-student-id="{{ $student['student_id'] }}"
                       data-original="{{ $student['score'] }}"
                       value="{{ $student['score'] }}"
                       min="0" max="{{ $exam->max_score ?? 100 }}" step="0.5"
                       @if($notTaking) disabled aria-label="Mark kept from before the subject was dropped" @endif
                       oninput="onScoreInput(this)"
                       onkeydown="handleKeyNav(event, this)">
              </td>
              @endif
              <td class="center">
                  <span class="me-grade-badge" data-student-id="{{ $student['student_id'] }}"
                        @if(!empty($student['grade_label'])) title="{{ $student['grade_label'] }}" @endif
                        style="background: {{ $student['color'] ?? '#e2e8f0' }}; {{ !$student['grade'] ? 'visibility: hidden;' : '' }}">
                    {{ $student['grade'] ?? '-' }}
                  </span>
              </td>
              <td class="center"><span class="points-display"
                                       data-student-id="{{ $student['student_id'] }}">{{ $student['points'] ?? '-' }}</span>
              </td>
              <td class="center">
                <span class="me-rank"
                      data-student-id="{{ $student['student_id'] }}">{{ $student['rank'] ?? '-' }}</span>
                @if($student['total_students'] ?? false)
                  <span class="me-rank-total">/ {{ $student['total_students'] }}</span>
                @endif
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Bulk Upload Modal -->
  <div class="me-modal-backdrop" id="bulkUploadModal">
    <div class="me-modal">
      <div class="me-modal-header">
        <h3 class="me-modal-title">Bulk Upload Marks</h3>
        <button class="me-modal-close" onclick="closeBulkUploadModal()">&times;</button>
      </div>
      <div class="me-modal-body">
        <div class="me-upload-zone" id="uploadZone" onclick="document.getElementById('fileInput').click()">
          <i class='bx bx-cloud-upload'></i>
          <h4>Upload Excel or CSV File</h4>
          <p>Click to browse or drag & drop</p>
          <p style="margin-top: 8px; font-size: 0.75rem;">.xlsx, .xls, .csv accepted</p>
          <input type="file" id="fileInput" accept=".xlsx,.xls,.csv" onchange="handleFileSelect(event)">
        </div>
        <div class="me-template-link" onclick="downloadTemplate()">
          <i class='bx bx-download'></i> Download template with student list
        </div>
        <div id="uploadPreview"
             style="display: none; margin-top: 16px; padding: 12px; background: var(--me-success-soft); border-radius: 8px;">
          <strong style="color: var(--me-success);"><i class='bx bx-check-circle'></i> <span id="uploadFileName"></span></strong>
          <p style="margin: 4px 0 0 0; font-size: 0.85rem; color: var(--me-text-muted);"><span
              id="uploadRowCount">0</span> rows detected</p>
        </div>
      </div>
      <div class="me-modal-footer">
        <button class="sp-button sp-quiet" onclick="closeBulkUploadModal()">Cancel</button>
        <button class="sp-button sp-go" id="importBtn" onclick="importMarks()" disabled>
          <i class='bx bx-import'></i> Import Marks
        </button>
      </div>
    </div>
  </div>

  <!-- Unsaved Changes Bar -->
  <div class="me-unsaved-bar" id="unsavedBar">
    <div class="me-unsaved-bar-text"><i class='bx bx-error-circle'></i> You have <strong id="unsavedCount">0</strong>
      unsaved changes
    </div>
    <div class="me-unsaved-bar-actions">
      <button class="sp-button sp-quiet" onclick="discardChanges()">Discard</button>
      <button class="sp-button sp-go" onclick="saveAllMarks()"><i class='bx bx-save'></i> Save All</button>
    </div>
  </div>

  <!-- Saving Bar -->
  <div class="me-saving-bar" id="savingBar"><i class='bx bx-loader-alt'></i> Saving marks...</div>
</div>
@endsection

@section('page-script')
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <script>
    const examId = {{ $exam->id }};
    const classId = {{ $class->id }};
    const subjectId = {{ $subject->id }};
    const maxScore = {{ $exam->max_score ?? 100 }};
    const subjectName = @json($subject->name);
    // UACE principal subjects with 2+ papers are marked per paper (0 = one score).
    const paperCount = @json($paperCount ?? 0);
    const inputMax = input => parseFloat(input.max) || maxScore;

    const modifiedInputs = new Set();
    let uploadedData = null;

    // ========== KEYBOARD NAVIGATION ==========
    function handleKeyNav(event, input) {
      if (event.key === 'Enter' || event.key === 'ArrowDown') {
        event.preventDefault();
        moveToRow(input, 1);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        moveToRow(input, -1);
      }
    }

    function moveToRow(currentInput, direction) {
      const paper = currentInput.dataset.paper;
      const inputs = Array.from(document.querySelectorAll(
        paper ? `.me-paper-input[data-paper="${paper}"]` : '.me-score-input'));
      const idx = inputs.indexOf(currentInput);
      const next = idx + direction;
      if (next >= 0 && next < inputs.length) {
        inputs[next].focus();
        inputs[next].select();
      }
    }

    // ========== SCORE INPUT (NO AUTO-SAVE) ==========
    function onScoreInput(input) {
      const key = input.dataset.key || input.dataset.studentId;
      const original = input.dataset.original || '';
      const current = input.value;

      // Validate
      if (current !== '' && (isNaN(current) || parseFloat(current) < 0 || parseFloat(current) > inputMax(input))) {
        input.classList.add('invalid');
        input.classList.remove('has-value', 'modified');
        return;
      }
      input.classList.remove('invalid');

      // Track if modified
      const isModified = current !== original;
      if (isModified) {
        input.classList.add('modified');
        input.classList.remove('has-value');
        modifiedInputs.add(key);
      } else {
        input.classList.remove('modified');
        if (current !== '') input.classList.add('has-value');
        modifiedInputs.delete(key);
      }
      const row = input.closest('tr');
      row.classList.toggle('modified', !!row.querySelector('.me-score-input.modified'));

      updateUnsavedUI();
    }

    function updateUnsavedUI() {
      const count = modifiedInputs.size;
      document.getElementById('unsavedCount').textContent = count;
      document.getElementById('unsavedBar').classList.toggle('visible', count > 0);
      document.getElementById('unsavedBadge').classList.toggle('visible', count > 0);
      document.getElementById('saveAllBtn').disabled = count === 0;
    }

    async function discardChanges() {
      document.querySelectorAll('.me-score-input').forEach(input => {
        input.value = input.dataset.original || '';
        input.classList.remove('modified', 'invalid');
        input.classList.toggle('has-value', input.value !== '');
        input.closest('tr').classList.remove('modified');
      });
      modifiedInputs.clear();
      updateUnsavedUI();
    }

    // ========== SAVE ALL MARKS ==========
    async function saveAllMarks() {
      // Rows for students who dropped the subject are read-only and never sent.
      const inputs = document.querySelectorAll('.me-score-input:not([disabled])');
      const marks = [];
      let hasErrors = false;

      const byStudent = {};
      inputs.forEach(input => {
        const score = input.value;
        if (score !== '' && (isNaN(score) || parseFloat(score) < 0 || parseFloat(score) > inputMax(input))) {
          hasErrors = true;
          input.classList.add('invalid');
          return;
        }
        const value = score === '' ? null : parseFloat(score);
        if (input.dataset.paper) {
          // One row per student, with every paper's score.
          const id = input.dataset.studentId;
          if (!byStudent[id]) {
            byStudent[id] = { student_id: id, papers: {}, remarks: null };
            marks.push(byStudent[id]);
          }
          byStudent[id].papers[input.dataset.paper] = value;
        } else {
          marks.push({ student_id: input.dataset.studentId, score: value, remarks: null });
        }
      });

      if (hasErrors) {
        return;
      }

      document.getElementById('savingBar').classList.add('visible');
      document.getElementById('unsavedBar').classList.remove('visible');

      try {
        const response = await fetch('/results/save-marks', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          },
          body: JSON.stringify({ exam_id: examId, class_id: classId, subject_id: subjectId, results: marks })
        });

        const data = await response.json();

        if (data.success) {

          // Update original values (no reload!)
          inputs.forEach(input => {
            input.dataset.original = input.value;
            input.classList.remove('modified');
            input.classList.toggle('has-value', input.value !== '');
            input.closest('tr').classList.remove('modified');
          });

          modifiedInputs.clear();
          updateUnsavedUI();

          // Refresh grades/ranks via AJAX
          await refreshData();
        } else {
        }
      } catch (error) {
        console.error('Save error:', error);
      }

      document.getElementById('savingBar').classList.remove('visible');
    }

    async function refreshData() {
      try {
        const response = await fetch(`/results/api/marks-data?exam_id=${examId}&class_id=${classId}&subject_id=${subjectId}`);
        const data = await response.json();
        if (data.success) {
          // Update stats
          document.getElementById('statEntered').textContent = data.stats.entered ?? 0;
          document.getElementById('statPending').textContent = data.stats.pending ?? 0;
          document.getElementById('statAverage').textContent = data.stats.average ?? '-';
          document.getElementById('statPassRate').textContent = (data.stats.pass_rate ?? 0) + '%';
          document.getElementById('statHighest').textContent = data.stats.highest ?? '-';
          document.getElementById('statLowest').textContent = data.stats.lowest ?? '-';

          // Update grades/points/ranks
          for (const s of data.results) {
            const gradeBadge = document.querySelector(`.me-grade-badge[data-student-id="${s.student_id}"]`);
            if (gradeBadge) {
              gradeBadge.textContent = s.grade || '-';
              gradeBadge.style.background = s.color || '#e2e8f0';
              gradeBadge.style.visibility = s.grade ? 'visible' : 'hidden';
              gradeBadge.title = s.grade_label || '';
            }
            if (paperCount > 0) {
              const avg = document.querySelector(`.me-avg[data-student-id="${s.student_id}"]`);
              if (avg) avg.textContent = s.score !== null && s.score !== undefined ? Math.round(s.score * 10) / 10 : '-';
              for (let p = 1; p <= paperCount; p++) {
                const cell = document.querySelector(`.me-paper-grade[data-key="${s.student_id}:${p}"]`);
                if (cell) cell.textContent = s.papers?.[p]?.grade ?? '';
              }
            }
            const pts = document.querySelector(`.points-display[data-student-id="${s.student_id}"]`);
            if (pts) pts.textContent = s.points ?? '-';
            const rank = document.querySelector(`.me-rank[data-student-id="${s.student_id}"]`);
            if (rank) rank.textContent = s.rank ?? '-';
          }
        }
      } catch (e) {
        console.error('Refresh error:', e);
      }
    }

    // ========== BULK UPLOAD ==========
    function openBulkUploadModal() {
      document.getElementById('bulkUploadModal').classList.add('visible');
      uploadedData = null;
      document.getElementById('uploadPreview').style.display = 'none';
      document.getElementById('importBtn').disabled = true;
      document.getElementById('fileInput').value = '';
    }

    function closeBulkUploadModal() {
      document.getElementById('bulkUploadModal').classList.remove('visible');
    }

    // Drag and drop
    const uploadZone = document.getElementById('uploadZone');
    uploadZone.addEventListener('dragover', e => {
      e.preventDefault();
      uploadZone.classList.add('dragover');
    });
    uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('dragover'));
    uploadZone.addEventListener('drop', e => {
      e.preventDefault();
      uploadZone.classList.remove('dragover');
      if (e.dataTransfer.files[0]) processFile(e.dataTransfer.files[0]);
    });

    function handleFileSelect(event) {
      if (event.target.files[0]) processFile(event.target.files[0]);
    }

    function processFile(file) {
      const reader = new FileReader();
      reader.onload = function(e) {
        try {
          const data = new Uint8Array(e.target.result);
          const workbook = XLSX.read(data, { type: 'array' });
          const sheet = workbook.Sheets[workbook.SheetNames[0]];
          const json = XLSX.utils.sheet_to_json(sheet);

          if (json.length === 0) {
            return;
          }

          uploadedData = json;
          document.getElementById('uploadFileName').textContent = file.name;
          document.getElementById('uploadRowCount').textContent = json.length;
          document.getElementById('uploadPreview').style.display = 'block';
          document.getElementById('importBtn').disabled = false;
        } catch (err) {
          console.error('Parse error:', err);
        }
      };
      reader.readAsArrayBuffer(file);
    }

    function importMarks() {
      if (!uploadedData) return;

      let matched = 0, notFound = 0;
      const rows = Array.from(document.querySelectorAll('#marksTableBody tr[data-student-id]'));

      uploadedData.forEach(row => {
        const studentId = row.student_id || row.StudentID || row.ID;
        const admNo = row.admission_no || row.AdmissionNo || row.Adm || row.adm;

        // Match by student_id, then by admission number (first word of the adm cell).
        let tr = studentId ? rows.find(r => r.dataset.studentId === String(studentId)) : null;
        if (!tr && admNo) {
          tr = rows.find(r => {
            const adm = r.querySelector('.me-student-adm');
            return adm && adm.firstChild && adm.firstChild.textContent.trim() === String(admNo).trim();
          });
        }

        // Paper mode reads p1..pN columns; otherwise one score column.
        const pairs = paperCount > 0
          ? Array.from({ length: paperCount }, (_, i) => [
              tr?.querySelector(`.me-paper-input[data-paper="${i + 1}"]`),
              row[`p${i + 1}`] ?? row[`P${i + 1}`] ?? row[`paper_${i + 1}`]])
          : [[tr?.querySelector('.me-score-input'),
              row.score ?? row.Score ?? row.marks ?? row.Marks ?? row[subjectName]]];

        if (pairs.every(([, v]) => v === undefined || v === null || v === '')) return;
        if (!tr) { notFound++; return; }

        let used = false;
        pairs.forEach(([input, value]) => {
          if (!input || input.disabled || value === undefined || value === null || value === '') return;
          const scoreNum = parseFloat(value);
          if (!isNaN(scoreNum) && scoreNum >= 0 && scoreNum <= inputMax(input)) {
            input.value = scoreNum;
            onScoreInput(input);
            used = true;
          }
        });
        if (used) matched++;
      });

      closeBulkUploadModal();

      if (matched > 0) {
      } else {
      }
    }

    function downloadTemplate() {
      const data = [];
      document.querySelectorAll('#marksTableBody tr[data-student-id]').forEach(row => {
        const entry = {
          'student_id': row.dataset.studentId,
          'admission_no': row.querySelector('.me-student-adm')?.firstChild?.textContent.trim() || '',
          'student_name': row.querySelector('.me-student-name')?.textContent.trim() || '',
        };
        if (paperCount > 0) {
          for (let p = 1; p <= paperCount; p++) {
            entry[`p${p}`] = row.querySelector(`.me-paper-input[data-paper="${p}"]`)?.value || '';
          }
        } else {
          entry.score = row.querySelector('.me-score-input')?.value || '';
        }
        data.push(entry);
      });

      const ws = XLSX.utils.json_to_sheet(data);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Marks');
      XLSX.writeFile(wb, `marks_template_${subjectName.replace(/\s+/g, '_')}.xlsx`);
    }

    // ========== TOAST ==========

    // Warn before leaving with unsaved changes
    window.addEventListener('beforeunload', e => {
      if (modifiedInputs.size > 0) {
        e.preventDefault();
        e.returnValue = '';
      }
    });
  </script>
@endsection
