@extends('layouts.contentNavbarLayout')
@section('title', $award->name . ' - Award Details')

@section('page-style')
  <style>
    :root {
      --fa-primary: #0891b2;
      --fa-primary-light: #06b6d4;
      --fa-primary-soft: rgba(8, 145, 178, 0.08);
      --fa-success: #10b981;
      --fa-success-soft: rgba(16, 185, 129, 0.1);
      --fa-danger: #ef4444;
      --fa-danger-soft: rgba(239, 68, 68, 0.1);
      --fa-warning: #f59e0b;
      --fa-warning-soft: rgba(245, 158, 11, 0.1);
      --fa-info: #3b82f6;
      --fa-info-soft: rgba(59, 130, 246, 0.1);
      --fa-purple: #8b5cf6;
      --fa-purple-soft: rgba(139, 92, 246, 0.1);
      --fa-orange: #f97316;
      --fa-orange-soft: rgba(249, 115, 22, 0.1);
      --fa-surface: #ffffff;
      --fa-surface-secondary: #f8fafc;
      --fa-surface-tertiary: #f1f5f9;
      --fa-border: #e2e8f0;
      --fa-border-light: #f1f5f9;
      --fa-text-primary: #0f172a;
      --fa-text-secondary: #475569;
      --fa-text-muted: #94a3b8;
      --fa-radius-sm: 8px;
      --fa-radius-md: 12px;
      --fa-radius-lg: 16px;
      --fa-transition: all 0.2s ease;
    }

    .fa-detail-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 20px;
    }

    .fa-detail-title-section {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .fa-detail-avatar {
      width: 72px;
      height: 72px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--fa-radius-md);
      font-size: 1.5rem;
      font-weight: 700;
    }

    .fa-detail-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      margin: 0;
    }

    .fa-detail-meta {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-top: 8px;
      flex-wrap: wrap;
    }

    .fa-status-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 14px;
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .fa-status-badge.pending {
      background: var(--fa-warning-soft);
      color: var(--fa-warning);
    }

    .fa-status-badge.approved {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-status-badge.active {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-status-badge.suspended {
      background: var(--fa-danger-soft);
      color: var(--fa-danger);
    }

    .fa-status-badge.completed {
      background: var(--fa-surface-tertiary);
      color: var(--fa-text-muted);
    }

    .fa-status-badge.revoked {
      background: var(--fa-danger-soft);
      color: var(--fa-danger);
    }

    .fa-type-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 12px;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 20px;
    }

    .fa-type-badge.scholarship {
      background: var(--fa-purple-soft);
      color: var(--fa-purple);
    }

    .fa-type-badge.bursary {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-type-badge.discount {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-type-badge.waiver {
      background: var(--fa-orange-soft);
      color: var(--fa-orange);
    }

    .fa-type-badge.sponsorship {
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
    }

    .fa-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .fa-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--fa-radius-sm);
      cursor: pointer;
      transition: var(--fa-transition);
      text-decoration: none;
    }

    .fa-btn-primary {
      color: white;
      background: var(--fa-primary);
    }

    .fa-btn-primary:hover {
      background: var(--fa-primary-light);
      color: white;
    }

    .fa-btn-secondary {
      color: var(--fa-text-secondary);
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
    }

    .fa-btn-secondary:hover {
      background: var(--fa-surface-secondary);
    }

    .fa-btn-success {
      color: white;
      background: var(--fa-success);
    }

    .fa-btn-success:hover {
      background: #059669;
      color: white;
    }

    .fa-btn-warning {
      color: white;
      background: var(--fa-warning);
    }

    .fa-btn-danger {
      color: white;
      background: var(--fa-danger);
    }

    .fa-btn-sm {
      padding: 6px 12px;
      font-size: 0.8rem;
    }

    /* Content Grid */
    .fa-content-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 24px;
    }

    @media (max-width: 1200px) {
      .fa-content-grid {
        grid-template-columns: 1fr;
      }
    }

    .fa-card {
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-lg);
      overflow: hidden;
      margin-bottom: 24px;
    }

    .fa-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 24px;
      border-bottom: 1px solid var(--fa-border);
      background: var(--fa-surface-secondary);
    }

    .fa-card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .fa-card-title i {
      color: var(--fa-primary);
    }

    .fa-card-body {
      padding: 24px;
    }

    /* Financial Summary */
    .fa-finance-row {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-bottom: 24px;
    }

    @media (max-width: 768px) {
      .fa-finance-row {
        grid-template-columns: 1fr;
      }
    }

    .fa-finance-box {
      text-align: center;
      padding: 20px;
      background: var(--fa-surface-secondary);
      border-radius: var(--fa-radius-md);
    }

    .fa-finance-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--fa-text-muted);
      text-transform: uppercase;
      margin-bottom: 8px;
    }

    .fa-finance-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      font-family: 'JetBrains Mono', monospace;
    }

    .fa-finance-value.success {
      color: var(--fa-success);
    }

    .fa-finance-value.primary {
      color: var(--fa-primary);
    }

    .fa-progress-section {
      margin-top: 20px;
    }

    .fa-progress-header {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
    }

    .fa-progress-label {
      font-size: 0.875rem;
      color: var(--fa-text-secondary);
    }

    .fa-progress-value {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--fa-text-primary);
    }

    .fa-progress-bar {
      height: 10px;
      background: var(--fa-surface-tertiary);
      border-radius: 5px;
      overflow: hidden;
    }

    .fa-progress-fill {
      height: 100%;
      background: var(--fa-primary);
      border-radius: 5px;
      transition: width 0.3s ease;
    }

    /* Table */
    .fa-table {
      width: 100%;
      border-collapse: collapse;
    }

    .fa-table th {
      text-align: left;
      padding: 12px 16px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--fa-text-muted);
      text-transform: uppercase;
      background: var(--fa-surface-tertiary);
      border-bottom: 1px solid var(--fa-border);
    }

    .fa-table td {
      padding: 14px 16px;
      font-size: 0.875rem;
      color: var(--fa-text-secondary);
      border-bottom: 1px solid var(--fa-border-light);
    }

    .fa-table tr:last-child td {
      border-bottom: none;
    }

    .fa-amount {
      font-family: 'JetBrains Mono', monospace;
      font-weight: 600;
    }

    .fa-amount-success {
      color: var(--fa-success);
    }

    /* Info List */
    .fa-info-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .fa-info-item {
      display: flex;
      align-items: flex-start;
      padding: 14px 0;
      border-bottom: 1px solid var(--fa-border-light);
    }

    .fa-info-item:last-child {
      border-bottom: none;
    }

    .fa-info-icon {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-surface-tertiary);
      border-radius: var(--fa-radius-sm);
      color: var(--fa-text-muted);
      margin-right: 14px;
      flex-shrink: 0;
    }

    .fa-info-content {
      flex: 1;
    }

    .fa-info-label {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--fa-text-muted);
      text-transform: uppercase;
      margin-bottom: 4px;
    }

    .fa-info-value {
      font-size: 0.9rem;
      color: var(--fa-text-primary);
    }

    /* Timeline */
    .fa-timeline {
      position: relative;
      padding-left: 30px;
    }

    .fa-timeline::before {
      content: '';
      position: absolute;
      left: 10px;
      top: 0;
      bottom: 0;
      width: 2px;
      background: var(--fa-border);
    }

    .fa-timeline-item {
      position: relative;
      padding-bottom: 24px;
    }

    .fa-timeline-item:last-child {
      padding-bottom: 0;
    }

    .fa-timeline-dot {
      position: absolute;
      left: -26px;
      top: 4px;
      width: 12px;
      height: 12px;
      border-radius: 50%;
      background: var(--fa-primary);
      border: 2px solid var(--fa-surface);
    }

    .fa-timeline-content {
      background: var(--fa-surface-secondary);
      padding: 14px 18px;
      border-radius: var(--fa-radius-sm);
    }

    .fa-timeline-date {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
      margin-bottom: 4px;
    }

    .fa-timeline-text {
      font-size: 0.875rem;
      color: var(--fa-text-primary);
    }

    /* Empty State */
    .fa-empty-small {
      text-align: center;
      padding: 40px 20px;
      color: var(--fa-text-muted);
    }

    .fa-empty-small i {
      font-size: 2.5rem;
      margin-bottom: 12px;
      opacity: 0.5;
    }

    /* Modal */
    .fa-apply-now { display:inline-flex; align-items:center; gap:.35rem; font-size:.8125rem; color:var(--fa-text-muted); margin-right:.5rem; cursor:pointer; }
    .fa-term-note { margin:.5rem 0 0; font-size:.875rem; color:var(--fa-text-muted); display:flex; gap:.4rem; align-items:center; }
    .fa-term-note.fa-term-ready { color:var(--bs-success, #198754); }
    .fa-modal .modal-content {
      border: none;
      border-radius: var(--fa-radius-lg);
    }

    .fa-modal .modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--fa-border);
      background: var(--fa-surface-secondary);
    }

    .fa-modal .modal-title {
      font-size: 1.125rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .fa-modal .modal-title i {
      color: var(--fa-primary);
    }

    .fa-modal .modal-body {
      padding: 24px;
    }

    .fa-modal .modal-footer {
      padding: 16px 24px;
      border-top: 1px solid var(--fa-border);
    }

    .fa-form-group {
      margin-bottom: 20px;
    }

    .fa-form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin-bottom: 8px;
    }

    .fa-form-input, .fa-form-select, .fa-form-textarea {
      width: 100%;
      padding: 10px 14px;
      font-size: 0.875rem;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
    }

    /* Kit bridge: inside the SP kit the --fa-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --fa-border: var(--tk-border);
      --fa-border-light: var(--tk-border);
      --fa-danger: var(--tk-bad);
      --fa-danger-soft: var(--tk-bad-soft);
      --fa-primary: var(--tk-primary);
      --fa-primary-light: var(--tk-primary-strong);
      --fa-primary-soft: var(--tk-primary-soft);
      --fa-radius-md: var(--tk-radius);
      --fa-success: var(--tk-ok);
      --fa-success-soft: var(--tk-ok-soft);
      --fa-surface: var(--tk-surface);
      --fa-surface-secondary: var(--tk-surface-2);
      --fa-surface-tertiary: var(--tk-surface-2);
      --fa-text-muted: var(--tk-ink-3);
      --fa-text-primary: var(--tk-ink);
      --fa-text-secondary: var(--tk-ink-2);
      --fa-warning: var(--tk-warn);
      --fa-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --fa-info: #93c5fd;
      --fa-info-soft: rgba(59, 130, 246, .14);
      --fa-orange: #fdba74;
      --fa-orange-soft: rgba(249, 115, 22, .14);
      --fa-purple: #c4b5fd;
      --fa-purple-soft: rgba(139, 92, 246, .14);
    }
    .sp-page.fa-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .fa-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

    .fa-hub .sp-head-meta.fa-detail-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; margin-top: 8px; }
    .fa-apply-sum { display: grid; grid-template-columns: auto 1fr; gap: .35rem 1rem; margin: 0 0 .5rem; }
    .fa-apply-sum dt { font-weight: 500; color: var(--bs-secondary-color); }
    .fa-apply-sum dd { margin: 0; text-align: right; font-variant-numeric: tabular-nums; }
    .fa-apply-amt { font-weight: 600; font-size: 1.05rem; }
  </style>
@endsection

@section('content')
<div class="sp-page fa-hub">
  <a href="{{ route('financial-aid.awards.index') }}" class="sp-back"><i class="bx bx-chevron-left" aria-hidden="true"></i> Awards</a>

  <x-sp.page-header eyebrow="Award" :title="$award->name">
    <p class="sp-lede sp-head-meta fa-detail-meta">
      <span class="fa-status-badge {{ $award->status }}">
      <i
      class="bx {{ $award->status === 'active' ? 'bx-check-circle' : ($award->status === 'pending' ? 'bx-time' : 'bx-info-circle') }}"></i>
      {{ $award->status_label }}
      </span>
      <span class="fa-type-badge {{ $award->type }}">{{ $award->type_label }}</span>
      @if($award->program)
      <span style="font-size: 0.875rem; color: var(--fa-text-muted);">
      <i class="bx bx-folder"></i> {{ $award->program->name }}
      </span>
      @endif
    </p>
    @if(in_array($award->status, ['pending','approved','active']) && $termPreview['state'] !== 'no_term')
    <p class="fa-term-note fa-term-{{ $termPreview['state'] }}"><i class="bx bx-info-circle"></i> {{ $termPreview['message'] }}</p>
    @endif
    <x-slot:actions>
      @if($award->status === 'pending')
        <form action="{{ route('financial-aid.awards.approve', $award->id) }}" method="POST" class="d-inline">
          @csrf
          <input type="hidden" name="activate_immediately" value="1">
          <label class="fa-apply-now" title="{{ $termPreview['message'] }}">
            <input type="checkbox" name="apply_now" value="1" checked> Take it off this term's fees now
          </label>
          <button type="submit" class="sp-button sp-go">
            <i class="bx bx-check"></i> Approve & Activate
          </button>
        </form>
      @endif

      @if($award->status === 'approved')
        <form action="{{ route('financial-aid.awards.activate', $award->id) }}" method="POST" class="d-inline">
          @csrf
          <label class="fa-apply-now" title="{{ $termPreview['message'] }}">
            <input type="checkbox" name="apply_now" value="1" checked> Take it off this term's fees now
          </label>
          <button type="submit" class="sp-button sp-go">
            <i class="bx bx-play"></i> Activate
          </button>
        </form>
      @endif

      {{-- One way to apply aid: only offered when this term has something left to take off. --}}
      @if($award->status === 'active' && $termPreview['state'] === 'ready')
        <button class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#disburseModal">
          <i class="bx bx-check-double"></i> Apply to {{ \App\Services\Financial\FinancialAidService::termLabel($termPreview['term']) }}
        </button>
      @endif

      @if($award->status === 'active')
        <button class="sp-button sp-quiet sp-sm" data-bs-toggle="modal" data-bs-target="#suspendModal">
          <i class="bx bx-pause"></i> Suspend
        </button>
      @endif

      @if(in_array($award->status, ['pending', 'approved', 'active', 'suspended']))
        <button class="sp-button sp-danger-solid sp-sm" data-bs-toggle="modal" data-bs-target="#revokeModal">
          <i class="bx bx-x"></i> Revoke
        </button>
      @endif
    
    </x-slot:actions>
  </x-sp.page-header>
  <!-- Content Grid -->
  <div class="fa-content-grid">
    <!-- Left Column -->
    <div>
      <!-- Financial Summary -->
      <div class="fa-card">
        <div class="fa-card-header">
          <h3 class="fa-card-title">
            <i class="bx bx-wallet"></i> Financial Summary
          </h3>
        </div>
        <div class="fa-card-body">
          <div class="fa-finance-row">
            <div class="fa-finance-box">
              <div class="fa-finance-label">Coverage</div>
              <div class="fa-finance-value">{{ $award->coverage_description }}</div>
            </div>
            <div class="fa-finance-box">
              <div class="fa-finance-label">Awarded Amount</div>
              <div class="fa-finance-value">{{ $award->formatted_awarded_amount }}</div>
            </div>
            <div class="fa-finance-box">
              <div class="fa-finance-label">Applied Amount</div>
              <div class="fa-finance-value success">{{ $award->formatted_applied_amount }}</div>
            </div>
          </div>

          @if($award->awarded_amount > 0)
            <div class="fa-progress-section">
              <div class="fa-progress-header">
                <span class="fa-progress-label">Utilization</span>
                <span class="fa-progress-value">{{ $award->utilization_percentage }}%</span>
              </div>
              <div class="fa-progress-bar">
                <div class="fa-progress-fill" style="width: {{ min(100, $award->utilization_percentage) }}%"></div>
              </div>
            </div>
          @endif
        </div>
      </div>

      <!-- Disbursement History -->
      <div class="fa-card">
        <div class="fa-card-header">
          <h3 class="fa-card-title">
            <i class="bx bx-history"></i> Disbursement History
          </h3>
        </div>
        <div class="fa-card-body" style="padding: 0;">
          @if($award->disbursements->isEmpty())
            <div class="fa-empty-small">
              <i class="bx bx-receipt"></i>
              <p>No disbursements recorded yet</p>
            </div>
          @else
            <table class="fa-table">
              <thead>
              <tr>
                <th>Date</th>
                <th>Term</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
              </thead>
              <tbody>
              @foreach($award->disbursements as $disbursement)
                <tr>
                  <td>{{ $disbursement->created_at->format('M d, Y') }}</td>
                  <td>{{ $disbursement->term ? \App\Services\Financial\FinancialAidService::termLabel($disbursement->term) : 'N/A' }}</td>
                  <td>
                      <span class="fa-amount {{ $disbursement->is_reversed ? '' : 'fa-amount-success' }}">
                        {{ $disbursement->formatted_amount }}
                      </span>
                  </td>
                  <td>
                    @if($disbursement->is_reversed)
                      <span class="fa-status-badge revoked">Reversed</span>
                    @else
                      <span class="fa-status-badge active">Applied</span>
                    @endif
                  </td>
                  <td>
                    @if(!$disbursement->is_reversed)
                      <form action="{{ route('financial-aid.disbursements.reverse', $disbursement->id) }}" method="POST"
                            class="d-inline"
                            data-sp-confirm="The aid comes off the student's statement, so the fees owed go back up by this amount."
                            data-sp-confirm-level="strong" data-sp-confirm-title="Reverse this disbursement?"
                            data-sp-confirm-button="Reverse disbursement"
                            data-sp-confirm-note="The reversal is recorded on the statement and cannot be undone here."
                            data-sp-confirm-summary="{{ json_encode([["Student", trim(($award->student->surname ?? '') . ' ' . ($award->student->first_name ?? ''))], ["Term", $disbursement->term ? \App\Services\Financial\FinancialAidService::termLabel($disbursement->term) : 'N/A'], ["Amount", $disbursement->formatted_amount]]) }}">
                        @csrf
                        <input type="hidden" name="reason" value="Manual reversal">
                        <button type="submit" class="sp-button sp-quiet sp-sm" title="Reverse">
                          <i class="bx bx-undo"></i>
                        </button>
                      </form>
                    @endif
                  </td>
                </tr>
              @endforeach
              </tbody>
            </table>
          @endif
        </div>
      </div>
    </div>

    <!-- Right Column -->
    <div>
      <!-- Student Info -->
      <div class="fa-card">
        <div class="fa-card-header">
          <h3 class="fa-card-title">
            <i class="bx bx-user"></i> Student
          </h3>
          <a href="{{ route('students.show', $award->student_id) }}" class="sp-button sp-quiet sp-sm">
            View Profile
          </a>
        </div>
        <div class="fa-card-body" style="padding: 16px 24px;">
          <ul class="fa-info-list">
            <li class="fa-info-item">
              <div class="fa-info-icon"><i class="bx bx-user"></i></div>
              <div class="fa-info-content">
                <div class="fa-info-label">Full Name</div>
                <div
                  class="fa-info-value">{{ $award->student->surname ?? 'Unknown' }} {{ $award->student->first_name ?? '' }}</div>
              </div>
            </li>
            <li class="fa-info-item">
              <div class="fa-info-icon"><i class="bx bx-id-card"></i></div>
              <div class="fa-info-content">
                <div class="fa-info-label">Student Code</div>
                <div class="fa-info-value">{{ $award->student->student_code ?? 'N/A' }}</div>
              </div>
            </li>
            <li class="fa-info-item">
              <div class="fa-info-icon"><i class="bx bx-building"></i></div>
              <div class="fa-info-content">
                <div class="fa-info-label">Class</div>
                <div class="fa-info-value">{{ $award->student->class->name ?? 'N/A' }}</div>
              </div>
            </li>
          </ul>
        </div>
      </div>

      <!-- Award Details -->
      <div class="fa-card">
        <div class="fa-card-header">
          <h3 class="fa-card-title">
            <i class="bx bx-info-circle"></i> Award Details
          </h3>
        </div>
        <div class="fa-card-body" style="padding: 16px 24px;">
          <ul class="fa-info-list">
            <li class="fa-info-item">
              <div class="fa-info-icon"><i class="bx bx-calendar"></i></div>
              <div class="fa-info-content">
                <div class="fa-info-label">Award Date</div>
                <div
                  class="fa-info-value">{{ $award->award_date?->format('M d, Y') ?? $award->created_at->format('M d, Y') }}</div>
              </div>
            </li>
            @if($award->effective_date)
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-play-circle"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Effective Date</div>
                  <div class="fa-info-value">{{ $award->effective_date->format('M d, Y') }}</div>
                </div>
              </li>
            @endif
            @if($award->expiry_date)
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-calendar-x"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Expiry Date</div>
                  <div class="fa-info-value">{{ $award->expiry_date->format('M d, Y') }}</div>
                </div>
              </li>
            @endif
            <li class="fa-info-item">
              <div class="fa-info-icon"><i class="bx bx-cog"></i></div>
              <div class="fa-info-content">
                <div class="fa-info-label">Auto Apply</div>
                <div class="fa-info-value">{{ $award->auto_apply ? 'Yes' : 'No' }}</div>
              </div>
            </li>
            @if($award->approved_by_user)
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-check-shield"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Approved By</div>
                  <div class="fa-info-value">{{ $award->approved_by_user->name ?? 'N/A' }}</div>
                </div>
              </li>
            @endif
          </ul>

          @if($award->notes)
            <div class="mt-4 pt-3 border-top">
              <div class="fa-info-label mb-2">Notes</div>
              <p class="text-muted" style="font-size: 0.875rem; margin: 0;">{{ $award->notes }}</p>
            </div>
          @endif
        </div>
      </div>

      <!-- Program Info -->
      @if($award->program)
        <div class="fa-card">
          <div class="fa-card-header">
            <h3 class="fa-card-title">
              <i class="bx bx-folder"></i> Program
            </h3>
          </div>
          <div class="fa-card-body" style="padding: 16px 24px;">
            <ul class="fa-info-list">
              <li class="fa-info-item">
                <div class="fa-info-icon"><i class="bx bx-folder"></i></div>
                <div class="fa-info-content">
                  <div class="fa-info-label">Program Name</div>
                  <div class="fa-info-value">{{ $award->program->name }}</div>
                </div>
              </li>
              @if($award->program->sponsor)
                <li class="fa-info-item">
                  <div class="fa-info-icon"><i class="bx bx-building-house"></i></div>
                  <div class="fa-info-content">
                    <div class="fa-info-label">Sponsor</div>
                    <div class="fa-info-value">
                      <a href="{{ route('financial-aid.sponsors.show', $award->program->sponsor_id) }}">
                        {{ $award->program->sponsor->name }}
                      </a>
                    </div>
                  </div>
                </li>
              @endif
            </ul>
          </div>
        </div>
      @endif
    </div>
  </div>

  <!-- Disburse Modal -->
  <div class="modal fade sp-dialog fa-modal" id="disburseModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bx bx-check-double"></i> Apply aid to this term</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="{{ route('financial-aid.disburse', $award->id) }}" method="POST">
          @csrf
          <div class="modal-body">
            @if($termPreview['state'] === 'ready')
              <input type="hidden" name="term_id" value="{{ $termPreview['term']->id }}">
              <dl class="fa-apply-sum">
                <dt>Term</dt><dd>{{ \App\Services\Financial\FinancialAidService::termLabel($termPreview['term']) }}</dd>
                <dt>Coverage</dt><dd>{{ $award->coverage_description }}</dd>
                <dt>Taken off fees</dt><dd class="fa-apply-amt">UGX {{ number_format($termPreview['amount']) }}</dd>
              </dl>
              <p class="small text-body-secondary mb-3">Worked out from the award's coverage and this term's fees{{ $award->awarded_amount ? ', and kept within what is left of the award (UGX ' . number_format($award->remaining_amount) . ')' : '' }}.</p>
            @else
              <p class="mb-3">{{ $termPreview['message'] }}</p>
            @endif
            <div class="fa-form-group">
              <label class="fa-form-label">Notes</label>
              <textarea name="notes" class="fa-form-textarea" rows="2" placeholder="Optional notes..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go" @disabled($termPreview['state'] !== 'ready')><i class="bx bx-check"></i> Apply</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Suspend Modal -->
  <div class="modal fade sp-dialog fa-modal" id="suspendModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bx bx-pause-circle"></i> Suspend Award</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="{{ route('financial-aid.awards.suspend', $award->id) }}" method="POST">
          @csrf
          <div class="modal-body">
            <p class="text-muted">This will temporarily suspend the award. It can be reactivated later.</p>
            <div class="fa-form-group">
              <label class="fa-form-label">Reason</label>
              <textarea name="reason" class="fa-form-textarea" rows="3"
                        placeholder="Reason for suspension..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-quiet"><i class="bx bx-pause"></i> Suspend</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Revoke Modal -->
  <div class="modal fade sp-dialog fa-modal" id="revokeModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bx bx-x-circle"></i> Revoke Award</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="{{ route('financial-aid.awards.revoke', $award->id) }}" method="POST">
          @csrf
          <div class="modal-body">
            <p class="text-danger"><strong>Warning:</strong> This action cannot be undone. The award will be permanently
              revoked.</p>
            <div class="fa-form-group">
              <label class="fa-form-label">Reason (Required)</label>
              <textarea name="reason" class="fa-form-textarea" rows="3" required
                        placeholder="Reason for revocation..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-danger-solid"><i class="bx bx-x"></i> Revoke</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
  <script>
  </script>
@endsection
