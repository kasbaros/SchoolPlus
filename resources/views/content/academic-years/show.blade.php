@php
  use Carbon\Carbon;
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Academic Year ' . $year)

@section('page-style')
  <style>
    /* ============================================
       ACADEMIC YEAR DETAILS - DESIGN SYSTEM
       ============================================ */

    :root {
      --ayd-primary: #3b5bdb;
      --ayd-primary-light: #4c6ef5;
      --ayd-primary-soft: rgba(59, 91, 219, 0.08);
      --ayd-success: #12b886;
      --ayd-success-soft: rgba(18, 184, 134, 0.1);
      --ayd-warning: #fab005;
      --ayd-warning-soft: rgba(250, 176, 5, 0.1);
      --ayd-danger: #fa5252;
      --ayd-danger-soft: rgba(250, 82, 82, 0.1);
      --ayd-info: #228be6;
      --ayd-info-soft: rgba(34, 139, 230, 0.1);
      --ayd-surface: #ffffff;
      --ayd-surface-secondary: #f8f9fa;
      --ayd-surface-tertiary: #f1f3f5;
      --ayd-border: #e9ecef;
      --ayd-border-light: #f1f3f5;
      --ayd-text-primary: #212529;
      --ayd-text-secondary: #495057;
      --ayd-text-muted: #868e96;
      --ayd-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --ayd-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --ayd-radius-sm: 8px;
      --ayd-radius-md: 12px;
      --ayd-radius-lg: 16px;
      --ayd-transition: all 0.2s ease;
    }

    /* Page Header */
    .ayd-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .ayd-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .ayd-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--ayd-radius-md);
      font-size: 1.5rem;
    }

    .ayd-page-icon.active {
      background: var(--ayd-success-soft);
      color: var(--ayd-success);
    }

    .ayd-page-icon.closed {
      background: var(--ayd-danger-soft);
      color: var(--ayd-danger);
    }

    .ayd-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--ayd-text-primary);
      margin: 0;
    }

    .ayd-page-subtitle {
      font-size: 0.875rem;
      color: var(--ayd-text-muted);
      margin: 4px 0 0 0;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    /* Buttons */
    .ayd-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--ayd-radius-sm);
      cursor: pointer;
      transition: var(--ayd-transition);
      text-decoration: none;
    }

    .ayd-btn-primary {
      color: white;
      background: var(--ayd-primary);
    }

    .ayd-btn-primary:hover {
      background: var(--ayd-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--ayd-shadow-md);
    }

    .ayd-btn-secondary {
      color: var(--ayd-text-secondary);
      background: var(--ayd-surface);
      border: 1px solid var(--ayd-border);
    }

    .ayd-btn-secondary:hover {
      background: var(--ayd-surface-secondary);
      color: var(--ayd-text-primary);
    }

    .ayd-btn-danger {
      color: white;
      background: var(--ayd-danger);
    }

    .ayd-btn-danger:hover {
      background: #e03e3e;
      color: white;
    }

    .ayd-btn-sm {
      padding: 6px 12px;
      font-size: 0.8125rem;
    }

    /* Stats Grid */
    .ayd-stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1200px) {
      .ayd-stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 576px) {
      .ayd-stats-grid {
        grid-template-columns: 1fr;
      }
    }

    .ayd-stat-card {
      background: var(--ayd-surface);
      border: 1px solid var(--ayd-border);
      border-radius: var(--ayd-radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      transition: var(--ayd-transition);
    }

    .ayd-stat-card:hover {
      box-shadow: var(--ayd-shadow-md);
      transform: translateY(-2px);
    }

    .ayd-stat-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--ayd-radius-sm);
      font-size: 1.5rem;
      flex-shrink: 0;
    }

    .ayd-stat-icon.students {
      background: var(--ayd-primary-soft);
      color: var(--ayd-primary);
    }

    .ayd-stat-icon.collection {
      background: var(--ayd-success-soft);
      color: var(--ayd-success);
    }

    .ayd-stat-icon.promoted {
      background: var(--ayd-info-soft);
      color: var(--ayd-info);
    }

    .ayd-stat-icon.retained {
      background: var(--ayd-primary-soft);
      color: var(--ayd-primary);
    }

    .ayd-stat-icon.graduated {
      background: var(--ayd-warning-soft);
      color: var(--ayd-warning);
    }

    .ayd-stat-content h4 {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--ayd-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin: 0 0 6px 0;
    }

    .ayd-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      line-height: 1;
      color: var(--ayd-text-primary);
    }

    /* Cards */
    .ayd-card {
      background: var(--ayd-surface);
      border: 1px solid var(--ayd-border);
      border-radius: var(--ayd-radius-lg);
      overflow: hidden;
      height: 100%;
    }

    .ayd-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 18px 24px;
      border-bottom: 1px solid var(--ayd-border);
      background: var(--ayd-surface-secondary);
    }

    .ayd-card-title {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--ayd-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .ayd-card-title i {
      color: var(--ayd-primary);
      font-size: 1.1rem;
    }

    .ayd-card-body {
      padding: 24px;
    }

    /* Financial Grid */
    .ayd-financial-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }

    @media (max-width: 576px) {
      .ayd-financial-grid {
        grid-template-columns: 1fr;
      }
    }

    .ayd-financial-item {
      padding: 16px;
      background: var(--ayd-surface-secondary);
      border-radius: var(--ayd-radius-sm);
    }

    .ayd-financial-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--ayd-text-muted);
      text-transform: uppercase;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .ayd-financial-value {
      font-size: 1.25rem;
      font-weight: 700;
      font-family: 'JetBrains Mono', monospace;
    }

    .ayd-financial-value.positive {
      color: var(--ayd-success);
    }

    .ayd-financial-value.negative {
      color: var(--ayd-danger);
    }

    .ayd-financial-value.neutral {
      color: var(--ayd-text-primary);
    }

    .ayd-financial-value.info {
      color: var(--ayd-info);
    }

    /* Progress */
    .ayd-progress-section {
      margin-top: 20px;
      padding-top: 20px;
      border-top: 1px solid var(--ayd-border-light);
    }

    .ayd-progress-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
    }

    .ayd-progress-label {
      font-size: 0.8rem;
      color: var(--ayd-text-muted);
    }

    .ayd-progress-value {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--ayd-text-primary);
    }

    .ayd-progress-bar {
      height: 8px;
      background: var(--ayd-surface-tertiary);
      border-radius: 4px;
      overflow: hidden;
    }

    .ayd-progress-fill {
      height: 100%;
      background: var(--ayd-success);
      border-radius: 4px;
      transition: width 0.5s ease;
    }

    /* Terms List */
    .ayd-terms-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .ayd-term-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 14px 16px;
      background: var(--ayd-surface-secondary);
      border: 1px solid var(--ayd-border-light);
      border-radius: var(--ayd-radius-sm);
      transition: var(--ayd-transition);
    }

    .ayd-term-item:hover {
      border-color: var(--ayd-primary);
      background: var(--ayd-primary-soft);
    }

    .ayd-term-info {
      flex: 1;
    }

    .ayd-term-name {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--ayd-text-primary);
      margin-bottom: 4px;
    }

    .ayd-term-dates {
      font-size: 0.75rem;
      color: var(--ayd-text-muted);
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .ayd-badge {
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
      text-transform: uppercase;
    }

    .ayd-badge.current {
      background: var(--ayd-success-soft);
      color: var(--ayd-success);
    }

    .ayd-badge.ended {
      background: var(--ayd-surface-tertiary);
      color: var(--ayd-text-muted);
    }

    .ayd-badge.upcoming {
      background: var(--ayd-info-soft);
      color: var(--ayd-info);
    }

    /* Closure Card */
    .ayd-card.closure {
      border-color: var(--ayd-danger);
      background: var(--ayd-danger-soft);
    }

    .ayd-card.closure .ayd-card-header {
      background: transparent;
      border-bottom-color: rgba(250, 82, 82, 0.2);
    }

    .ayd-card.closure .ayd-card-title {
      color: var(--ayd-danger);
    }

    .ayd-card.closure .ayd-card-title i {
      color: var(--ayd-danger);
    }

    .ayd-closure-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }

    @media (max-width: 576px) {
      .ayd-closure-grid {
        grid-template-columns: 1fr;
      }
    }

    .ayd-closure-item {
      padding: 16px;
      background: var(--ayd-surface);
      border-radius: var(--ayd-radius-sm);
    }

    .ayd-closure-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--ayd-text-muted);
      text-transform: uppercase;
      margin-bottom: 6px;
    }

    .ayd-closure-value {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--ayd-text-primary);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .ayd-closure-notes {
      margin-top: 16px;
      padding: 16px;
      background: var(--ayd-surface);
      border-radius: var(--ayd-radius-sm);
    }

    .ayd-closure-notes-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--ayd-text-muted);
      text-transform: uppercase;
      margin-bottom: 8px;
    }

    .ayd-closure-notes-text {
      font-size: 0.875rem;
      color: var(--ayd-text-secondary);
      line-height: 1.6;
      white-space: pre-wrap;
    }

    /* Empty State */
    .ayd-empty-state {
      text-align: center;
      padding: 40px 20px;
    }

    .ayd-empty-icon {
      width: 64px;
      height: 64px;
      margin: 0 auto 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--ayd-surface-tertiary);
      border-radius: 50%;
      font-size: 1.75rem;
      color: var(--ayd-text-muted);
    }

    .ayd-empty-text {
      font-size: 0.875rem;
      color: var(--ayd-text-muted);
      margin: 0;
    }

    /* Actions Card */
    .ayd-actions-card {
      background: var(--ayd-surface);
      border: 1px solid var(--ayd-border);
      border-radius: var(--ayd-radius-lg);
      padding: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 16px;
      flex-wrap: wrap;
    }

    /* Link */
    .ayd-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--ayd-primary);
      text-decoration: none;
      transition: var(--ayd-transition);
    }

    .ayd-link:hover {
      color: var(--ayd-primary-light);
    }

    /* Content Grid */
    .ayd-content-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
      margin-bottom: 24px;
    }

    @media (max-width: 992px) {
      .ayd-content-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Kit bridge: inside the SP kit the --ayd-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --ayd-border: var(--tk-border);
      --ayd-border-light: var(--tk-border);
      --ayd-danger: var(--tk-bad);
      --ayd-danger-soft: var(--tk-bad-soft);
      --ayd-primary: var(--tk-primary);
      --ayd-primary-light: var(--tk-primary-strong);
      --ayd-primary-soft: var(--tk-primary-soft);
      --ayd-radius-md: var(--tk-radius);
      --ayd-success: var(--tk-ok);
      --ayd-success-soft: var(--tk-ok-soft);
      --ayd-surface: var(--tk-surface);
      --ayd-surface-secondary: var(--tk-surface-2);
      --ayd-surface-tertiary: var(--tk-surface-2);
      --ayd-text-muted: var(--tk-ink-3);
      --ayd-text-primary: var(--tk-ink);
      --ayd-text-secondary: var(--tk-ink-2);
      --ayd-warning: var(--tk-warn);
      --ayd-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --ayd-info: #93c5fd;
      --ayd-info-soft: rgba(59, 130, 246, .14);
      --ayd-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --ayd-shadow-sm: none;
    }
    .sp-page.ayd-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .ayd-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page ayd-hub">
  <div class="container-fluid">
    

  <x-sp.page-header eyebrow="Academics" title="Academic Year {{ $year }}">
    <p class="sp-lede">@if($academicYear && $academicYear->status === 'closed') <i class='bx bx-lock-alt'></i> Closed on {{ $academicYear->closed_at->format('M d, Y') }} @else <i class='bx bx-check-circle'></i> Currently Active @endif</p>
    <x-slot:actions>
        <a href="{{ route('academic-years.index') }}" class="sp-button sp-quiet">
        <i class='bx bx-arrow-back'></i> Back to Years
        </a>
    </x-slot:actions>
  </x-sp.page-header>
    <!-- Stats Grid -->
    <div class="ayd-stats-grid">
      <div class="ayd-stat-card">
        <div class="ayd-stat-icon students">
          <i class='bx bx-group'></i>
        </div>
        <div class="ayd-stat-content">
          <h4>Total Students</h4>
          <div class="ayd-stat-value">{{ number_format($summary['total_students'] ?? 0) }}</div>
        </div>
      </div>

      <div class="ayd-stat-card">
        <div class="ayd-stat-icon collection">
          <i class='bx bx-trending-up'></i>
        </div>
        <div class="ayd-stat-content">
          <h4>Collection Rate</h4>
          <div class="ayd-stat-value">{{ number_format($summary['collection_rate'] ?? 0, 1) }}%</div>
        </div>
      </div>

      <div class="ayd-stat-card">
        <div class="ayd-stat-icon promoted">
          <i class='bx bx-up-arrow-circle'></i>
        </div>
        <div class="ayd-stat-content">
          <h4>Promoted</h4>
          <div class="ayd-stat-value">{{ number_format($summary['students_promoted'] ?? 0) }}</div>
        </div>
      </div>

      <div class="ayd-stat-card">
        <div class="ayd-stat-icon retained">
          <i class='bx bx-revision'></i>
        </div>
        <div class="ayd-stat-content">
          <h4>Repeating</h4>
          <div class="ayd-stat-value">{{ number_format($summary['students_retained'] ?? 0) }}</div>
        </div>
      </div>

      <div class="ayd-stat-card">
        <div class="ayd-stat-icon graduated">
          <i class='bx bx-medal'></i>
        </div>
        <div class="ayd-stat-content">
          <h4>Graduated</h4>
          <div class="ayd-stat-value">{{ number_format($summary['students_graduated'] ?? 0) }}</div>
        </div>
      </div>
    </div>

    <!-- Main Content Grid -->
    <div class="ayd-content-grid">
      <!-- Financial Summary -->
      <div class="ayd-card">
        <div class="ayd-card-header">
          <h3 class="ayd-card-title">
            <i class='bx bx-wallet'></i> Financial Summary
          </h3>
          <span
            class="ayd-badge {{ ($summary['collection_rate'] ?? 0) >= 80 ? 'current' : (($summary['collection_rate'] ?? 0) >= 50 ? 'upcoming' : 'ended') }}">
            {{ number_format($summary['collection_rate'] ?? 0, 1) }}% Collected
          </span>
        </div>
        <div class="ayd-card-body">
          <div class="ayd-financial-grid">
            <div class="ayd-financial-item">
              <div class="ayd-financial-label">
                <i class='bx bx-target-lock'></i> Expected
              </div>
              <div class="ayd-financial-value neutral">
                {{ number_format($summary['total_fees_expected'] ?? 0) }}
              </div>
            </div>

            <div class="ayd-financial-item">
              <div class="ayd-financial-label">
                <i class='bx bx-check-circle'></i> Collected
              </div>
              <div class="ayd-financial-value positive">
                {{ number_format($summary['total_fees_paid'] ?? 0) }}
              </div>
            </div>

            <div class="ayd-financial-item">
              <div class="ayd-financial-label">
                <i class='bx bx-error-circle'></i> Outstanding
              </div>
              <div class="ayd-financial-value negative">
                {{ number_format($summary['outstanding_balance'] ?? 0) }}
              </div>
            </div>

            <div class="ayd-financial-item">
              <div class="ayd-financial-label">
                <i class='bx bx-plus-circle'></i> Excess
              </div>
              <div class="ayd-financial-value info">
                {{ number_format($summary['excess_amount'] ?? 0) }}
              </div>
            </div>
          </div>

          @if(($summary['total_fees_expected'] ?? 0) > 0)
            <div class="ayd-progress-section">
              <div class="ayd-progress-header">
                <span class="ayd-progress-label">Collection Progress</span>
                <span class="ayd-progress-value">
                  {{ number_format(($summary['total_fees_paid'] ?? 0) / ($summary['total_fees_expected'] ?? 1) * 100, 1) }}%
                </span>
              </div>
              <div class="ayd-progress-bar">
                <div class="ayd-progress-fill"
                     style="width: {{ min(100, ($summary['total_fees_paid'] ?? 0) / ($summary['total_fees_expected'] ?? 1) * 100) }}%"></div>
              </div>
            </div>
          @endif
        </div>
      </div>

      <!-- Academic Terms -->
      <div class="ayd-card">
        <div class="ayd-card-header">
          <h3 class="ayd-card-title">
            <i class='bx bx-calendar'></i> Academic Terms
          </h3>
          <span class="ayd-badge upcoming">{{ $terms->count() }} {{ Str::plural('Term', $terms->count()) }}</span>
        </div>
        <div class="ayd-card-body">
          @if($terms->isEmpty())
            <div class="ayd-empty-state">
              <div class="ayd-empty-icon">
                <i class='bx bx-calendar-x'></i>
              </div>
              <p class="ayd-empty-text">No terms found for this academic year.</p>
            </div>
          @else
            <div class="ayd-terms-list">
              @foreach($terms as $term)
                <div class="ayd-term-item">
                  <div class="ayd-term-info">
                    <div class="ayd-term-name">{{ $term->type }}</div>
                    <div class="ayd-term-dates">
                      <i class='bx bx-calendar'></i>
                      {{ $term->start_date->format('M d, Y') }} – {{ $term->end_date->format('M d, Y') }}
                    </div>
                  </div>
                  <span
                    class="ayd-badge {{ $term->is_current ? 'current' : ($term->end_date->isPast() ? 'ended' : 'upcoming') }}">
                    {{ $term->is_current ? 'Current' : ($term->end_date->isPast() ? 'Ended' : 'Upcoming') }}
                  </span>
                </div>
              @endforeach
            </div>

            <div style="margin-top: 20px; text-align: center;">
              <a href="{{ route('terms.index') }}?year={{ $year }}" class="ayd-link">
                <i class='bx bx-list-ul'></i> View All Terms
              </a>
            </div>
          @endif
        </div>
      </div>
    </div>

    <!-- Closure Information (if closed) -->
    @if($academicYear && $academicYear->status === 'closed')
      <div class="ayd-card closure" style="margin-bottom: 24px;">
        <div class="ayd-card-header">
          <h3 class="ayd-card-title">
            <i class='bx bx-lock-alt'></i> Closure Information
          </h3>
          <span class="ayd-badge ended">Archived</span>
        </div>
        <div class="ayd-card-body">
          <div class="ayd-closure-grid">
            <div class="ayd-closure-item">
              <div class="ayd-closure-label">Closed On</div>
              <div class="ayd-closure-value">
                <i class='bx bx-calendar-check'></i>
                {{ $academicYear->closed_at->format('F d, Y \a\t h:i A') }}
              </div>
            </div>

            <div class="ayd-closure-item">
              <div class="ayd-closure-label">Closed By</div>
              <div class="ayd-closure-value">
                <i class='bx bx-user'></i>
                {{ $academicYear->closedBy?->name ?? 'Unknown' }}
              </div>
            </div>
          </div>

          @if($academicYear->closure_notes)
            <div class="ayd-closure-notes">
              <div class="ayd-closure-notes-label">Closure Notes</div>
              <div class="ayd-closure-notes-text">{{ $academicYear->closure_notes }}</div>
            </div>
          @endif
        </div>
      </div>
    @endif

    <!-- Action Buttons -->
    @if($academicYear && $academicYear->status === 'active' && (Auth::user()->role === 'admin' || Auth::user()->role === 'super_admin'))
      <div class="ayd-actions-card">
        <a href="{{ route('academic-years.closure-preview', $year) }}" class="sp-button sp-danger-solid" id="closeYearBtn">
          <i class='bx bx-lock-alt'></i> Close Academic Year
        </a>
        <a href="{{ route('academic-years.report', $year) }}" class="sp-button sp-quiet">
          <i class='bx bx-download'></i> Download Report
        </a>
      </div>
    @endif
  </div>
</div>
@endsection

@section('page-script')
  <script>
  </script>
@endsection
