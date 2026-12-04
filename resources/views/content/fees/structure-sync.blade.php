@extends('layouts.contentNavbarLayout')
@section('title', 'SchoolPlus | Fees Structure Sync')

@section('vendor-style')
  <style>
    :root {
      --sync-primary: #8b5cf6;
      --sync-primary-soft: rgba(139, 92, 246, 0.1);
      --sync-success: #10b981;
      --sync-success-soft: rgba(16, 185, 129, 0.1);
      --sync-danger: #ef4444;
      --sync-danger-soft: rgba(239, 68, 68, 0.1);
      --sync-warning: #f59e0b;
      --sync-warning-soft: rgba(245, 158, 11, 0.1);
      --sync-surface: #ffffff;
      --sync-border: #e5e7eb;
      --sync-text: #1f2937;
      --sync-text-muted: #6b7280;
      --sync-radius: 12px;
    }

    .sync-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .sync-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .sync-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sync-primary-soft);
      border-radius: var(--sync-radius);
      color: var(--sync-primary);
      font-size: 1.5rem;
    }

    .sync-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--sync-text);
      margin: 0;
    }

    .sync-subtitle {
      font-size: 0.875rem;
      color: var(--sync-text-muted);
      margin: 4px 0 0 0;
    }

    /* Summary Cards */
    .sync-summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }

    .sync-summary-card {
      background: var(--sync-surface);
      border: 1px solid var(--sync-border);
      border-radius: var(--sync-radius);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .sync-summary-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 10px;
      font-size: 1.25rem;
    }

    .sync-summary-icon.warning {
      background: var(--sync-warning-soft);
      color: var(--sync-warning);
    }

    .sync-summary-icon.danger {
      background: var(--sync-danger-soft);
      color: var(--sync-danger);
    }

    .sync-summary-icon.success {
      background: var(--sync-success-soft);
      color: var(--sync-success);
    }

    .sync-summary-icon.primary {
      background: var(--sync-primary-soft);
      color: var(--sync-primary);
    }

    .sync-summary-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--sync-text);
    }

    .sync-summary-label {
      font-size: 0.875rem;
      color: var(--sync-text-muted);
    }

    /* Term Selector */
    .sync-controls {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .sync-select {
      padding: 10px 16px;
      border: 1px solid var(--sync-border);
      border-radius: 8px;
      font-size: 0.875rem;
      background: var(--sync-surface);
      min-width: 200px;
    }

    .sync-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.2s ease;
      text-decoration: none;
    }

    .sync-btn-primary {
      background: var(--sync-primary);
      color: white;
    }

    .sync-btn-primary:hover {
      background: #7c3aed;
      color: white;
    }

    .sync-btn-success {
      background: var(--sync-success);
      color: white;
    }

    .sync-btn-success:hover {
      background: #059669;
      color: white;
    }

    .sync-btn-secondary {
      background: var(--sync-surface);
      color: var(--sync-text);
      border: 1px solid var(--sync-border);
    }

    .sync-btn-secondary:hover {
      background: #f9fafb;
    }

    .sync-btn-danger {
      background: var(--sync-danger);
      color: white;
    }

    .sync-btn-sm {
      padding: 6px 12px;
      font-size: 0.8125rem;
    }

    /* Alert Banner */
    .sync-alert {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 16px 20px;
      border-radius: var(--sync-radius);
      margin-bottom: 24px;
    }

    .sync-alert.warning {
      background: var(--sync-warning-soft);
      border: 1px solid rgba(245, 158, 11, 0.3);
    }

    .sync-alert.success {
      background: var(--sync-success-soft);
      border: 1px solid rgba(16, 185, 129, 0.3);
    }

    .sync-alert-icon {
      font-size: 1.25rem;
      flex-shrink: 0;
    }

    .sync-alert.warning .sync-alert-icon {
      color: var(--sync-warning);
    }

    .sync-alert.success .sync-alert-icon {
      color: var(--sync-success);
    }

    .sync-alert-content h4 {
      margin: 0 0 4px 0;
      font-size: 0.9375rem;
      font-weight: 600;
      color: var(--sync-text);
    }

    .sync-alert-content p {
      margin: 0;
      font-size: 0.875rem;
      color: var(--sync-text-muted);
    }

    /* Discrepancy Groups */
    .sync-card {
      background: var(--sync-surface);
      border: 1px solid var(--sync-border);
      border-radius: var(--sync-radius);
      margin-bottom: 16px;
      overflow: hidden;
    }

    .sync-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 20px;
      background: #f9fafb;
      border-bottom: 1px solid var(--sync-border);
      flex-wrap: wrap;
      gap: 12px;
    }

    .sync-card-title {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .sync-card-title h3 {
      margin: 0;
      font-size: 1rem;
      font-weight: 600;
      color: var(--sync-text);
    }

    .sync-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .sync-badge.warning {
      background: var(--sync-warning-soft);
      color: #b45309;
    }

    .sync-badge.increase {
      background: var(--sync-danger-soft);
      color: #dc2626;
    }

    .sync-badge.decrease {
      background: var(--sync-success-soft);
      color: #059669;
    }

    .sync-card-meta {
      display: flex;
      align-items: center;
      gap: 16px;
      font-size: 0.8125rem;
      color: var(--sync-text-muted);
    }

    .sync-card-meta span {
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .sync-card-actions {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    /* Students Table */
    .sync-table-wrapper {
      overflow-x: auto;
    }

    .sync-table {
      width: 100%;
      border-collapse: collapse;
    }

    .sync-table th {
      text-align: left;
      padding: 12px 16px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--sync-text-muted);
      background: #f9fafb;
      border-bottom: 1px solid var(--sync-border);
    }

    .sync-table td {
      padding: 12px 16px;
      font-size: 0.875rem;
      color: var(--sync-text);
      border-bottom: 1px solid var(--sync-border);
    }

    .sync-table tr:last-child td {
      border-bottom: none;
    }

    .sync-table tr:hover {
      background: #f9fafb;
    }

    .sync-checkbox {
      width: 18px;
      height: 18px;
      accent-color: var(--sync-primary);
      cursor: pointer;
    }

    .sync-amount {
      font-family: 'SF Mono', 'Monaco', monospace;
      font-weight: 500;
    }

    .sync-amount.positive {
      color: var(--sync-danger);
    }

    .sync-amount.negative {
      color: var(--sync-success);
    }

    /* Empty State */
    .sync-empty {
      text-align: center;
      padding: 60px 20px;
    }

    .sync-empty-icon {
      width: 80px;
      height: 80px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sync-success-soft);
      border-radius: 50%;
      margin: 0 auto 20px;
      color: var(--sync-success);
      font-size: 2rem;
    }

    .sync-empty h3 {
      margin: 0 0 8px 0;
      font-size: 1.125rem;
      font-weight: 600;
      color: var(--sync-text);
    }

    .sync-empty p {
      margin: 0;
      font-size: 0.875rem;
      color: var(--sync-text-muted);
    }

    /* Form Group */
    .sync-form-group {
      margin-bottom: 16px;
    }

    .sync-form-label {
      display: block;
      margin-bottom: 6px;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--sync-text);
    }

    .sync-form-input {
      width: 100%;
      padding: 10px 14px;
      border: 1px solid var(--sync-border);
      border-radius: 8px;
      font-size: 0.875rem;
    }

    /* Collapsible */
    .sync-collapse-toggle {
      background: none;
      border: none;
      padding: 0;
      font-size: 0.875rem;
      color: var(--sync-primary);
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .sync-collapse-content {
      display: none;
    }

    .sync-collapse-content.show {
      display: block;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .sync-summary-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .sync-card-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .sync-table th:nth-child(n+4),
      .sync-table td:nth-child(n+4) {
        display: none;
      }
    }

    /* Kit bridge: inside the SP kit the --sync-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --sync-border: var(--tk-border);
      --sync-danger: var(--tk-bad);
      --sync-danger-soft: var(--tk-bad-soft);
      --sync-primary: var(--tk-primary);
      --sync-primary-soft: var(--tk-primary-soft);
      --sync-radius: var(--tk-radius);
      --sync-success: var(--tk-ok);
      --sync-success-soft: var(--tk-ok-soft);
      --sync-surface: var(--tk-surface);
      --sync-text: var(--tk-ink);
      --sync-text-muted: var(--tk-ink-3);
      --sync-warning: var(--tk-warn);
      --sync-warning-soft: var(--tk-warn-soft);
    }
    .sp-page.sync-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .sync-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page sync-hub">
  <div class="container-xxl flex-grow-1 container-p-y">

    {{-- Page Header --}}
    <x-sp.page-header eyebrow="Fees structures" title="Fees Structure Sync" lede="Align student fees with current fee structures.">
      <x-slot:actions>
        <form method="GET" action="{{ route('fees.structure-sync.index') }}"
              style="display: flex; gap: 12px; align-items: center;">
          <select name="term_id" class="sync-select" aria-label="Term" onchange="this.form.submit()">
            @foreach($terms as $term)
              <option value="{{ $term->id }}" {{ $currentTerm && $currentTerm->id == $term->id ? 'selected' : '' }}>
                {{ $term->type }} {{ $term->academic_year }}
                @if($term->is_current)
                  (Current)
                @endif
              </option>
            @endforeach
          </select>
        </form>
        <a href="{{ route('fees.index') }}" class="sp-button sp-quiet"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back to Fees</a>
      </x-slot:actions>
    </x-sp.page-header>




    {{-- Summary Cards --}}
    <div class="sync-summary-grid">
      <div class="sync-summary-card">
        <div class="sync-summary-icon {{ $summary['total_affected'] > 0 ? 'warning' : 'success' }}">
          <i class="bx bx-user"></i>
        </div>
        <div>
          <div class="sync-summary-value">{{ number_format($summary['total_affected']) }}</div>
          <div class="sync-summary-label">Students Affected</div>
        </div>
      </div>

      <div class="sync-summary-card">
        <div class="sync-summary-icon primary">
          <i class="bx bx-category"></i>
        </div>
        <div>
          <div class="sync-summary-value">{{ number_format($summary['groups_with_discrepancies']) }}</div>
          <div class="sync-summary-label">Groups with Discrepancies</div>
        </div>
      </div>

      <div class="sync-summary-card">
        <div class="sync-summary-icon {{ $summary['total_difference'] >= 0 ? 'danger' : 'success' }}">
          <i class="bx bx-{{ $summary['total_difference'] >= 0 ? 'trending-up' : 'trending-down' }}"></i>
        </div>
        <div>
          <div class="sync-summary-value">{{ number_format(abs($summary['total_difference'])) }}</div>
          <div class="sync-summary-label">Net {{ $summary['total_difference'] >= 0 ? 'Increase' : 'Decrease' }}(UGX)
          </div>
        </div>
      </div>
    </div>

    {{-- Warning Banner if discrepancies exist --}}
    @if($summary['total_affected'] > 0)
      <div class="sync-alert warning">
        <i class="bx bx-error sync-alert-icon"></i>
        <div class="sync-alert-content" style="flex: 1;">
          <div
            style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
            <div>
              <h4>{{ $summary['total_affected'] }} students have outdated fee amounts</h4>
              <p>The fees structure has been updated since these students' term fees were created. Review and sync
                below.</p>
            </div>
            <form method="POST" action="{{ route('fees.structure-sync.sync-all') }}"
                  data-sp-confirm="Each student's term fees are reset to the current fee structure. Their balances change to match."
                  data-sp-confirm-level="strong" data-sp-confirm-title="Sync all fee amounts?"
                  data-sp-confirm-button="Sync {{ $summary['total_affected'] }} students"
                  data-sp-confirm-note="This updates fee statements for every listed student at once."
                  data-sp-confirm-summary="{{ json_encode([["Students", (string) $summary['total_affected']], ["Term", $currentTerm->name ?? 'Current term']]) }}">
              @csrf
              <input type="hidden" name="term_id" value="{{ $currentTerm->id ?? '' }}">
              <input type="hidden" name="reason" value="Bulk sync all discrepancies">
              <button type="submit" class="sp-button sp-go">
                <i class="bx bx-sync"></i> Sync All ({{ $summary['total_affected'] }})
              </button>
            </form>
          </div>
        </div>
      </div>
    @endif

    {{-- Discrepancy Groups --}}
    @if(empty($discrepancies))
      <div class="sync-card">
        <div class="sync-empty">
          <div class="sync-empty-icon">
            <i class="bx bx-check"></i>
          </div>
          <h3>All Students Are In Sync</h3>
          <p>No discrepancies found between fee structures and student statements for this term.</p>
        </div>
      </div>
    @else
      @foreach($discrepancies as $key => $group)
        <div class="sync-card" id="group-{{ $key }}">
          <div class="sync-card-header">
            <div class="sync-card-title">
              <h3>{{ $group['class_name'] }}
                - {{ ucfirst($group['section']) }}{{ $group['student_type'] !== 'Default' ? ' (' . $group['student_type'] . ')' : '' }}</h3>
              <span class="sync-badge warning">{{ $group['affected_count'] }} students</span>
              <span class="sync-badge {{ $group['total_difference'] >= 0 ? 'increase' : 'decrease' }}">
                {{ $group['total_difference'] >= 0 ? '+' : '' }}{{ number_format($group['total_difference']) }} UGX
              </span>
            </div>

            <div class="sync-card-meta">
              <span><i class="bx bx-money"></i> Structure: {{ number_format($group['expected_amount']) }} UGX</span>
            </div>

            <div class="sync-card-actions">
              <button type="button" class="sp-button sp-quiet sp-sm" onclick="toggleGroup('{{ $key }}')">
                <i class="bx bx-chevron-down" id="chevron-{{ $key }}"></i> View Students
              </button>

              <form method="POST" action="{{ route('fees.structure-sync.sync-group') }}" style="display: inline;">
                @csrf
                <input type="hidden" name="term_id" value="{{ $currentTerm->id ?? '' }}">
                <input type="hidden" name="class_id" value="{{ $group['class_id'] }}">
                <input type="hidden" name="section" value="{{ $group['section'] }}">
                <input type="hidden" name="student_type" value="{{ $group['student_type'] }}">
                <input type="hidden" name="reason"
                       value="Group sync: {{ $group['class_name'] }} {{ ucfirst($group['section']) }}">
                <button type="submit" class="sp-button sp-go sp-sm">
                  <i class="bx bx-sync"></i> Sync Group
                </button>
              </form>
            </div>
          </div>

          <div class="sync-collapse-content" id="content-{{ $key }}">
            <div class="sync-table-wrapper">
              <table class="sync-table">
                <thead>
                <tr>
                  <th style="width: 40px;">
                    <input type="checkbox" class="sync-checkbox" onclick="toggleAll('{{ $key }}')"
                           id="check-all-{{ $key }}">
                  </th>
                  <th>Student</th>
                  <th>Code</th>
                  <th>Current Charged</th>
                  <th>Expected</th>
                  <th>Adjustment</th>
                  <th>Current Balance</th>
                  <th style="width: 100px;">Action</th>
                </tr>
                </thead>
                <tbody>
                @foreach($group['students'] as $student)
                  <tr>
                    <td>
                      <input type="checkbox" class="sync-checkbox student-checkbox-{{ $key }}"
                             value="{{ $student['id'] }}" data-group="{{ $key }}">
                    </td>
                    <td>
                      <strong>{{ $student['name'] }}</strong>
                    </td>
                    <td>{{ $student['student_code'] }}</td>
                    <td class="sync-amount">{{ number_format($student['total_charged']) }}</td>
                    <td class="sync-amount">{{ number_format($student['expected_amount']) }}</td>
                    <td>
                      <span class="sync-amount {{ $student['difference'] >= 0 ? 'positive' : 'negative' }}">
                        {{ $student['difference'] >= 0 ? '+' : '' }}{{ number_format($student['difference']) }}
                      </span>
                    </td>
                    <td class="sync-amount">{{ number_format($student['current_balance']) }}</td>
                    <td>
                      <form method="POST" action="{{ route('fees.structure-sync.sync-student', $student['id']) }}"
                            style="display: inline;">
                        @csrf
                        <button type="submit" class="sp-button sp-go sp-sm">
                          Sync
                        </button>
                      </form>
                    </td>
                  </tr>
                @endforeach
                </tbody>
              </table>
            </div>

            {{-- Bulk action for selected students --}}
            <div style="padding: 16px 20px; background: #f9fafb; border-top: 1px solid var(--sync-border);">
              <form method="POST" action="{{ route('fees.structure-sync.sync') }}" id="bulk-form-{{ $key }}">
                @csrf
                <input type="hidden" name="term_id" value="{{ $currentTerm->id ?? '' }}">
                <div class="selected-ids-{{ $key }}"></div>
                <div style="display: flex; align-items: center; gap: 12px;">
                  <span style="font-size: 0.875rem; color: var(--sync-text-muted);">
                    <span id="selected-count-{{ $key }}">0</span> selected
                  </span>
                  <input type="text" name="reason" placeholder="Reason (optional)" class="sync-form-input"
                         style="width: 300px;">
                  <button type="submit" class="sp-button sp-go sp-sm" disabled
                          id="sync-selected-{{ $key }}">
                    <i class="bx bx-sync"></i> Sync Selected
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      @endforeach
    @endif

  </div>
</div>
@endsection

@section('page-script')
  <script>
    function toggleGroup(key) {
      const content = document.getElementById('content-' + key);
      const chevron = document.getElementById('chevron-' + key);

      if (content.classList.contains('show')) {
        content.classList.remove('show');
        chevron.classList.remove('bx-chevron-up');
        chevron.classList.add('bx-chevron-down');
      } else {
        content.classList.add('show');
        chevron.classList.remove('bx-chevron-down');
        chevron.classList.add('bx-chevron-up');
      }
    }

    function toggleAll(key) {
      const checkAll = document.getElementById('check-all-' + key);
      const checkboxes = document.querySelectorAll('.student-checkbox-' + key);

      checkboxes.forEach(cb => {
        cb.checked = checkAll.checked;
      });

      updateSelectedCount(key);
    }

    function updateSelectedCount(key) {
      const checkboxes = document.querySelectorAll('.student-checkbox-' + key + ':checked');
      const count = checkboxes.length;

      document.getElementById('selected-count-' + key).textContent = count;

      const syncBtn = document.getElementById('sync-selected-' + key);
      syncBtn.disabled = count === 0;

      // Update hidden inputs
      const container = document.querySelector('.selected-ids-' + key);
      container.innerHTML = '';
      checkboxes.forEach(cb => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'student_ids[]';
        input.value = cb.value;
        container.appendChild(input);
      });
    }

    // Add change listeners to all checkboxes
    document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.sync-checkbox').forEach(checkbox => {
        if (checkbox.dataset.group) {
          checkbox.addEventListener('change', function() {
            updateSelectedCount(this.dataset.group);
          });
        }
      });
    });
  </script>
@endsection
