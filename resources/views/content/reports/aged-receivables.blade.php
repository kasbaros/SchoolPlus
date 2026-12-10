@extends('layouts/contentNavbarLayout')

@section('title', 'Aged Receivables')

@section('vendor-style')
  <style>
    :root {
      --ar-primary: #3b5bdb;
      --ar-success: #12b886;
      --ar-success-soft: rgba(18, 184, 134, 0.1);
      --ar-warning: #fab005;
      --ar-warning-soft: rgba(250, 176, 5, 0.1);
      --ar-orange: #fd7e14;
      --ar-orange-soft: rgba(253, 126, 20, 0.1);
      --ar-danger: #fa5252;
      --ar-danger-soft: rgba(250, 82, 82, 0.1);
      --ar-surface: #ffffff;
      --ar-surface-secondary: #f8f9fa;
      --ar-border: #e9ecef;
      --ar-text-primary: #212529;
      --ar-text-muted: #868e96;
      --ar-radius: 8px;
    }

    /* Kit bridge: inside the SP kit the --ar-* names follow the --tk-* tokens,
       so this report matches the rest of the app in light and dark mode. */
    .sp-page {
      --ar-primary: var(--tk-primary);
      --ar-primary-soft: var(--tk-primary-soft);
      --ar-success: var(--tk-ok);
      --ar-success-soft: var(--tk-ok-soft);
      --ar-warning: var(--tk-warn);
      --ar-warning-soft: var(--tk-warn-soft);
      --ar-danger: var(--tk-bad);
      --ar-danger-soft: var(--tk-bad-soft);
      --ar-surface: var(--tk-surface);
      --ar-surface-secondary: var(--tk-surface-2);
      --ar-border: var(--tk-border);
      --ar-text-primary: var(--tk-ink);
      --ar-text-muted: var(--tk-ink-3);
    }
    body[data-theme="dark"] .sp-page {
      --ar-orange: #fdba74; --ar-orange-soft: rgba(249, 115, 22, .14);
    }
    .sp-page.ar-hub { max-width: none; }
    .ar-hub .sp-head-actions { align-items: center; }
    @media (max-width: 767.98px) {
      .ar-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

    /* Filters Bar */
    .ar-filters {
      background: var(--ar-surface);
      border: 1px solid var(--ar-border);
      border-radius: var(--ar-radius);
      padding: 16px;
      margin-bottom: 16px;
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      align-items: flex-end;
    }

    .ar-filter-group {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .ar-filter-label {
      font-size: 12px;
      font-weight: 600;
      color: var(--ar-text-muted);
      text-transform: uppercase;
    }

    .ar-filter-select, .ar-filter-input {
      padding: 8px 12px;
      border: 1px solid var(--ar-border);
      border-radius: var(--ar-radius);
      font-size: 14px;
      min-width: 150px;
    }

    .ar-filter-select:focus, .ar-filter-input:focus {
      outline: none;
      border-color: var(--ar-primary);
    }

    /* Summary Bar */
    .ar-summary-bar {
      background: var(--ar-surface);
      border: 1px solid var(--ar-border);
      border-radius: var(--ar-radius);
      padding: 16px 20px;
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
    }

    .ar-summary-stats {
      display: flex;
      gap: 32px;
    }

    .ar-stat {
      text-align: center;
    }

    .ar-stat-value {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--ar-text-primary);
    }

    .ar-stat-label {
      font-size: 12px;
      color: var(--ar-text-muted);
    }

    /* Age Distribution Bar */
    .ar-age-bar {
      display: flex;
      height: 24px;
      border-radius: 6px;
      overflow: hidden;
      flex: 1;
      max-width: 400px;
      min-width: 200px;
    }

    .ar-age-segment {
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 10px;
      font-weight: 600;
      transition: all 0.3s;
    }

    .ar-age-segment:hover {
      filter: brightness(1.1);
    }

    /* Bulk Actions Bar */
    .ar-bulk-actions {
      background: #e7f5ff;
      border: 1px solid #a5d8ff;
      border-radius: var(--ar-radius);
      padding: 12px 16px;
      margin-bottom: 16px;
      display: none;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    .ar-bulk-actions.show {
      display: flex;
    }

    .ar-bulk-info {
      font-weight: 600;
      color: #1971c2;
    }

    .ar-bulk-buttons {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    /* Main Table */
    .ar-table-container {
      background: var(--ar-surface);
      border: 1px solid var(--ar-border);
      border-radius: var(--ar-radius);
      overflow: hidden;
    }

    .ar-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 14px;
    }

    .ar-table th {
      background: var(--ar-surface-secondary);
      padding: 12px 14px;
      text-align: left;
      font-weight: 600;
      font-size: 12px;
      color: var(--ar-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      border-bottom: 1px solid var(--ar-border);
      position: sticky;
      top: 0;
      z-index: 10;
    }

    .ar-table td {
      padding: 12px 14px;
      border-bottom: 1px solid var(--ar-border);
      vertical-align: middle;
    }

    .ar-table tbody tr:hover {
      background: #f8f9fa;
    }

    .ar-table tbody tr.selected {
      background: #e7f5ff;
    }

    .ar-checkbox {
      width: 18px;
      height: 18px;
      cursor: pointer;
    }

    .ar-student-name {
      font-weight: 600;
      color: var(--ar-text-primary);
    }

    .ar-student-code {
      font-size: 12px;
      color: var(--ar-text-muted);
    }

    .ar-phone {
      font-family: monospace;
      font-size: 13px;
    }

    .ar-balance {
      font-weight: 700;
      color: var(--ar-danger);
      text-align: right;
    }

    .ar-days {
      text-align: center;
      font-weight: 600;
    }

    .ar-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }

    .ar-badge-success {
      background: var(--ar-success-soft);
      color: var(--ar-success);
    }

    .ar-badge-warning {
      background: var(--ar-warning-soft);
      color: #b45309;
    }

    .ar-badge-orange {
      background: var(--ar-orange-soft);
      color: #c2410c;
    }

    .ar-badge-danger {
      background: var(--ar-danger-soft);
      color: var(--ar-danger);
    }

    .ar-action-btn {
      padding: 6px 10px;
      border-radius: 6px;
      border: none;
      cursor: pointer;
      font-size: 16px;
      transition: all 0.2s;
    }

    .ar-wa-btn {
      background: #25d366;
      color: white;
    }

    .ar-wa-btn:hover {
      background: #128c7e;
    }

    .ar-wa-btn:disabled {
      background: #ccc;
      cursor: not-allowed;
    }

    .ar-letter-btn {
      background: var(--ar-surface-secondary);
      color: var(--ar-text-primary);
      border: 1px solid var(--ar-border);
    }

    .ar-letter-btn:hover {
      background: var(--ar-border);
    }

    /* Quick Select Buttons */
    .ar-quick-select {
      display: flex;
      gap: 8px;
      margin-bottom: 16px;
      flex-wrap: wrap;
    }

    .ar-quick-btn {
      padding: 6px 12px;
      border-radius: 20px;
      border: 1px solid var(--ar-border);
      background: white;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
    }

    .ar-quick-btn:hover {
      border-color: var(--ar-primary);
      color: var(--ar-primary);
    }

    .ar-quick-btn.active {
      background: var(--ar-primary);
      border-color: var(--ar-primary);
      color: white;
    }

    /* Empty State */
    .ar-empty {
      text-align: center;
      padding: 60px 20px;
    }

    .ar-empty-icon {
      width: 80px;
      height: 80px;
      margin: 0 auto 20px;
      background: var(--ar-success-soft);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      color: var(--ar-success);
    }

    /* Scrollable table body */
    .ar-table-scroll {
      max-height: 600px;
      overflow-y: auto;
    }

    /* Dark theme */
    html body[data-theme="dark"] {
      --ar-surface: rgba(17,24,39,.62);
      --ar-surface-secondary: rgba(255,255,255,.04);
      --ar-border: rgba(148,163,184,.16);
      --ar-text-primary: #E5E7EB;
      --ar-text-muted: #94A3B8;
    }
    html body[data-theme="dark"] :is(.ar-filters, .ar-summary-bar, .ar-table-container, .ar-info-card) {
      --card-fill: rgba(17,24,39,.62);
      background: rgba(17,24,39,.62) !important;
      border-color: rgba(148,163,184,.16) !important;
    }
    html body[data-theme="dark"] :is(.ar-filter-select, .ar-filter-input) {
      background-color: rgba(15,23,42,.55) !important;
      border-color: rgba(148,163,184,.22) !important;
      color: #E5E7EB !important;
    }
    html body[data-theme="dark"] :is(.ar-filter-select, .ar-filter-input):focus { background-color: rgba(15,23,42,.8) !important; border-color: rgba(167,139,250,.55) !important; }
    html body[data-theme="dark"] .ar-filter-select option { background: #111827; color: #E5E7EB; }
    html body[data-theme="dark"] .ar-filter-input::-webkit-calendar-picker-indicator { filter: invert(.85); }
    html body[data-theme="dark"] :is(.ar-quick-btn, .ar-action-btn.ar-letter-btn) {
      background-color: rgba(15,23,42,.55) !important;
      background: rgba(15,23,42,.55) !important;
      border-color: rgba(148,163,184,.24) !important;
      color: #E2E8F0 !important;
    }
    html body[data-theme="dark"] :is(.ar-quick-btn, .ar-action-btn.ar-letter-btn):hover {
      background-color: rgba(30,41,59,.85) !important;
      border-color: rgba(167,139,250,.5) !important;
    }
    html body[data-theme="dark"] .ar-quick-btn.active { background: var(--ar-primary) !important; border-color: var(--ar-primary) !important; color: #fff !important; }
    html body[data-theme="dark"] .ar-quick-btn[style*="#c2410c"] { color: #FB923C !important; }
    html body[data-theme="dark"] .ar-bulk-actions { background: rgba(59,91,219,.14); border-color: rgba(116,143,252,.35); }
    html body[data-theme="dark"] .ar-bulk-info { color: var(--brand-300); }
    html body[data-theme="dark"] .ar-table :is(th, td) { background: transparent; border-color: rgba(148,163,184,.12); }
    html body[data-theme="dark"] .ar-table th { background: rgba(30,41,59,.92); color: #94A3B8; }
    html body[data-theme="dark"] .ar-table td { color: #CBD5E1; }
    html body[data-theme="dark"] .ar-table tbody tr { background: transparent; }
    html body[data-theme="dark"] .ar-table tbody tr:hover { background: rgba(255,255,255,.04); }
    html body[data-theme="dark"] .ar-table tbody tr.selected { background: rgba(59,91,219,.18); }
    html body[data-theme="dark"] .ar-balance { color: #F87171; }
    html body[data-theme="dark"] .ar-wa-btn:disabled { background: rgba(148,163,184,.25); color: #94A3B8; }
    html body[data-theme="dark"] :is(.ar-badge-warning, .ar-info-card-icon.warning) { color: #FBBF24; }
    html body[data-theme="dark"] .ar-badge-orange { color: #FB923C; }

    /* Print styles */
    @media print {
      .ar-filters, .ar-bulk-actions, .ar-quick-select, .no-print {
        display: none !important;
      }

      .ar-table-scroll {
        max-height: none;
        overflow: visible;
      }
    }

    /* Responsive */
    @media (max-width: 768px) {
      .ar-summary-stats {
        gap: 16px;
      }

      .ar-age-bar {
        display: none;
      }
    }

    /* Info Cards Grid */
    .ar-info-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 24px;
      margin-bottom: 24px;
    }

    @media (max-width: 991px) {
      .ar-info-grid {
        grid-template-columns: 1fr;
      }
    }

    .ar-info-card {
      background: var(--ar-surface);
      border-radius: 12px;
      border: 1px solid var(--ar-border);
      padding: 24px;
      position: relative;
      overflow: hidden;
    }

    .ar-info-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
    }

    .ar-info-card.danger::before {
      background: var(--ar-danger);
    }

    .ar-info-card.warning::before {
      background: var(--ar-warning);
    }

    .ar-info-card-header {
      display: flex;
      align-items: flex-start;
      gap: 16px;
      margin-bottom: 16px;
    }

    .ar-info-card-icon {
      width: 48px;
      height: 48px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      flex-shrink: 0;
    }

    .ar-info-card-icon.danger {
      background: var(--ar-danger-soft);
      color: var(--ar-danger);
    }

    .ar-info-card-icon.warning {
      background: var(--ar-warning-soft);
      color: #b45309;
    }

    .ar-info-card-title h3 {
      font-size: 16px;
      font-weight: 600;
      margin: 0 0 4px 0;
      color: var(--ar-text-primary);
    }

    .ar-info-card-title p {
      font-size: 13px;
      color: var(--ar-text-muted);
      margin: 0;
    }

    .ar-info-card-body p {
      font-size: 14px;
      color: var(--ar-text-muted);
      line-height: 1.6;
      margin: 0 0 16px 0;
    }

    .ar-feature-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .ar-feature-list li {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 0;
      font-size: 14px;
      color: var(--ar-text-primary);
    }

    .ar-feature-list li i {
      color: var(--ar-success);
      font-size: 16px;
    }

    /* Print Styles */
    @media print {
      .ar-info-grid, .sp-head-actions, .ar-filters, .ar-bulk-actions, .ar-quick-select, .no-print {
        display: none !important;
      }
    }
  </style>
@endsection

@section('content')
@include('_partials.print-school-header', ['title' => 'Aged receivables', 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
  <div class="sp-page ar-hub">

  @php $ct = $data['current_term'] ?? null; @endphp
  <x-sp.page-header eyebrow="Reports" title="Aged Receivables"
                    :lede="'Outstanding balances as of ' . $data['as_of_date'] . ' • ' . ($ct ? trim($ct->type . ' ' . ($ct->academic_year ?: $ct->start_date?->format('Y'))) : 'All terms')">
    <x-slot:actions>
      <a href="{{ route('fee-reports.aged-receivables.export', ['format' => 'excel']) }}?{{ http_build_query($data['filters']) }}"
         class="sp-button sp-quiet">
        <i class="bx bx-spreadsheet" aria-hidden="true"></i> Export
      </a>
      <button type="button" onclick="window.print()" class="sp-button sp-quiet">
        <i class="bx bx-printer" aria-hidden="true"></i> Print
      </button>
    </x-slot:actions>
  </x-sp.page-header>

  <!-- Info Cards -->
  <div class="ar-info-grid no-print">
    <!-- What This Report Shows -->
    <div class="ar-info-card danger">
      <div class="ar-info-card-header">
        <div class="ar-info-card-icon danger">
          <i class="bx bx-info-circle"></i>
        </div>
        <div class="ar-info-card-title">
          <h3>What This Report Shows</h3>
          <p>Actionable list of outstanding balances</p>
        </div>
      </div>
      <div class="ar-info-card-body">
        <p>This report lists all students with unpaid fee balances, showing how long each balance has been outstanding.
          Use it to prioritize collection efforts.</p>
        <ul class="ar-feature-list">
          <li><i class="bx bx-check-circle"></i> Student name, class, and parent contact details</li>
          <li><i class="bx bx-check-circle"></i> Three age metrics: term start, fee posting, last payment</li>
          <li><i class="bx bx-check-circle"></i> Risk status based on days outstanding</li>
          <li><i class="bx bx-check-circle"></i> Direct WhatsApp links for quick contact</li>
        </ul>
      </div>
    </div>

    <!-- How To Use This Report -->
    <div class="ar-info-card warning">
      <div class="ar-info-card-header">
        <div class="ar-info-card-icon warning">
          <i class="bx bx-bulb"></i>
        </div>
        <div class="ar-info-card-title">
          <h3>How To Collect Outstanding Fees</h3>
          <p>Recommended workflow</p>
        </div>
      </div>
      <div class="ar-info-card-body">
        <p>Filter by age bucket, select students, then take bulk actions. Start with the oldest debts (91+ days) as they
          are hardest to collect.</p>
        <ul class="ar-feature-list">
          <li><i class="bx bx-check-circle"></i> <strong>31-60 days:</strong> Send WhatsApp reminder</li>
          <li><i class="bx bx-check-circle"></i> <strong>61-90 days:</strong> Send formal printed letter</li>
          <li><i class="bx bx-check-circle"></i> <strong>91+ days:</strong> Escalate to administration</li>
          <li><i class="bx bx-check-circle"></i> Use "Copy Phone Numbers" for WhatsApp broadcasts</li>
        </ul>
      </div>
    </div>
  </div>

  <!-- Filters -->
  <form method="GET" action="{{ route('fee-reports.aged-receivables') }}" class="ar-filters">
    <div class="ar-filter-group">
      <span class="ar-filter-label">Term</span>
      <select name="term_id" class="ar-filter-select" onchange="this.form.submit()">
        <option value="">Current Term</option>
        @foreach($data['terms'] as $term)
          <option value="{{ $term->id }}" {{ ($data['filters']['term_id'] ?? '') == $term->id ? 'selected' : '' }}>
            {{ $term->type }} - {{ $term->academic_year }}
          </option>
        @endforeach
      </select>
    </div>

    <div class="ar-filter-group">
      <span class="ar-filter-label">Class</span>
      <select name="class_id" class="ar-filter-select" onchange="this.form.submit()">
        <option value="">All Classes</option>
        @foreach($data['classes'] as $class)
          <option value="{{ $class->id }}" {{ ($data['filters']['class_id'] ?? '') == $class->id ? 'selected' : '' }}>
            {{ $class->display_name }}
          </option>
        @endforeach
      </select>
    </div>

    <div class="ar-filter-group">
      <span class="ar-filter-label">Age Bucket</span>
      <select name="age_bucket" class="ar-filter-select" onchange="this.form.submit()">
        <option value="all" {{ ($data['filters']['age_bucket'] ?? 'all') == 'all' ? 'selected' : '' }}>All</option>
        <option value="0-30" {{ ($data['filters']['age_bucket'] ?? '') == '0-30' ? 'selected' : '' }}>Current (0-30
          days)
        </option>
        <option value="31-60" {{ ($data['filters']['age_bucket'] ?? '') == '31-60' ? 'selected' : '' }}>Warning (31-60
          days)
        </option>
        <option value="61-90" {{ ($data['filters']['age_bucket'] ?? '') == '61-90' ? 'selected' : '' }}>Overdue (61-90
          days)
        </option>
        <option value="91+" {{ ($data['filters']['age_bucket'] ?? '') == '91+' ? 'selected' : '' }}>Critical (91+
          days)
        </option>
      </select>
    </div>

    <div class="ar-filter-group">
      <span class="ar-filter-label">Min Balance</span>
      <input type="number" name="min_balance" class="ar-filter-input" placeholder="e.g. 100000"
             value="{{ $data['filters']['min_balance'] ?? '' }}" style="width: 120px;">
    </div>

    <div class="ar-filter-group">
      <span class="ar-filter-label">Search</span>
      <input type="text" name="search" class="ar-filter-input" placeholder="Name, code, parent..."
             value="{{ $data['filters']['search'] ?? '' }}" style="width: 180px;">
    </div>

    <button type="submit" class="sp-button sp-go">
      <i class="bx bx-filter-alt"></i> Filter
    </button>

    @if(!empty(array_filter($data['filters'])))
      <a href="{{ route('fee-reports.aged-receivables') }}" class="sp-button sp-quiet">
        <i class="bx bx-x"></i> Clear
      </a>
    @endif
  </form>

  @if($data['summary']['student_count'] > 0)
    <!-- Summary Bar -->
    <div class="ar-summary-bar">
      <div class="ar-summary-stats">
        <div class="ar-stat">
          <div class="ar-stat-value" style="color: var(--ar-danger);">{{ $data['summary']['formatted_total'] }}</div>
          <div class="ar-stat-label">Total Outstanding</div>
        </div>
        <div class="ar-stat">
          <div class="ar-stat-value">{{ $data['summary']['student_count'] }}</div>
          <div class="ar-stat-label">Students</div>
        </div>
        <div class="ar-stat">
          <div class="ar-stat-value">{{ $data['summary']['formatted_avg'] }}</div>
          <div class="ar-stat-label">Average Balance</div>
        </div>
      </div>

      <!-- Age Distribution Bar -->
      <div class="ar-age-bar" title="Age Distribution">
        @foreach($data['buckets'] as $bucket)
          @if($bucket['percentage'] > 0)
            <div class="ar-age-segment" style="width: {{ $bucket['percentage'] }}%; background: {{ $bucket['color'] }};"
                 title="{{ $bucket['label'] }}: {{ $bucket['count'] }} students ({{ $bucket['percentage'] }}%)">
              @if($bucket['percentage'] >= 15)
                {{ $bucket['count'] }}
              @endif
            </div>
          @endif
        @endforeach
      </div>
    </div>

    <!-- Quick Select Buttons -->
    <div class="ar-quick-select no-print">
      <button type="button" class="ar-quick-btn" onclick="selectAll()">Select All</button>
      <button type="button" class="ar-quick-btn" onclick="selectNone()">Deselect All</button>
      <button type="button" class="ar-quick-btn" onclick="selectByBucket('61-90')"
              style="border-color: #fd7e14; color: #c2410c;">
        Select 61-90 Days ({{ $data['buckets']['61-90']['count'] }})
      </button>
      <button type="button" class="ar-quick-btn" onclick="selectByBucket('91+')"
              style="border-color: #fa5252; color: #fa5252;">
        Select 91+ Days ({{ $data['buckets']['91+']['count'] }})
      </button>
    </div>

    <!-- Bulk Actions Bar (hidden by default) -->
    <div class="ar-bulk-actions no-print" id="bulkActionsBar">
      <div class="ar-bulk-info">
        <span id="selectedCount">0</span> students selected
      </div>
      <div class="ar-bulk-buttons">
        <button type="button" class="sp-button sp-go sp-sm" onclick="copyPhoneNumbers()">
          <i class="bx bx-copy"></i> Copy Phone Numbers
        </button>
        <button type="button" class="sp-button sp-quiet sp-sm" onclick="generateLetters()">
          <i class="bx bx-file"></i> Generate Letters
        </button>
        <button type="button" class="sp-button sp-quiet sp-sm" onclick="exportSelected()">
          <i class="bx bx-download"></i> Export Selected
        </button>
      </div>
    </div>

    <!-- Main Table -->
    <div class="ar-table-container">
      <div class="ar-table-scroll">
        <table class="ar-table">
          <thead>
          <tr>
            <th style="width: 40px;" class="no-print">
              <input type="checkbox" class="ar-checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)">
            </th>
            <th>Student</th>
            <th>Class</th>
            <th>Parent / Guardian</th>
            <th>Phone</th>
            <th style="text-align: right;">Outstanding</th>
            <th style="text-align: center;" title="Days since term started">Term</th>
            <th style="text-align: center;" title="Days since fee was posted">Fee</th>
            <th style="text-align: center;" title="Days since last payment">Payment</th>
            <th>Status</th>
            <th style="width: 100px;" class="no-print">Actions</th>
          </tr>
          </thead>
          <tbody>
          @foreach($data['students'] as $student)
            <tr data-student-id="{{ $student->student_id }}"
                data-phone="{{ $student->parent_guardian_contact }}"
                data-whatsapp="{{ $student->whatsapp_phone }}"
                data-bucket="{{ $student->age_bucket }}"
                data-name="{{ $student->student_name }}"
                data-balance="{{ $student->outstanding }}">
              <td class="no-print">
                <input type="checkbox" class="ar-checkbox student-checkbox"
                       value="{{ $student->student_id }}" onchange="updateBulkActions()">
              </td>
              <td>
                <div class="ar-student-name">{{ $student->student_name }}</div>
                <div class="ar-student-code">{{ $student->student_code ?? 'N/A' }}</div>
              </td>
              <td>{{ $student->formatted_class ?? $student->class_name }}</td>
              <td>{{ $student->parent_guardian ?? '-' }}</td>
              <td class="ar-phone">{{ $student->parent_guardian_contact ?? '-' }}</td>
              <td class="ar-balance">UGX {{ number_format($student->outstanding) }}</td>
              <td class="ar-days">{{ $student->days_since_term }}</td>
              <td class="ar-days">{{ $student->days_since_fee_posted }}</td>
              <td class="ar-days">
                @if($student->last_payment_date === 'Never')
                  <span style="color: var(--ar-danger);">Never</span>
                @else
                  {{ $student->days_since_payment }}
                @endif
              </td>
              <td>
                  <span class="ar-badge ar-badge-{{ $student->age_bucket_color }}">
                    {{ $student->age_bucket_label }}
                  </span>
              </td>
              <td class="no-print">
                <div style="display: flex; gap: 4px;">
                  @if($student->whatsapp_link)
                    <a href="{{ $student->whatsapp_link }}" target="_blank" class="ar-action-btn ar-wa-btn"
                       title="WhatsApp">
                      <i class="bx bxl-whatsapp"></i>
                    </a>
                  @else
                    <button class="ar-action-btn ar-wa-btn" disabled title="No phone number">
                      <i class="bx bxl-whatsapp"></i>
                    </button>
                  @endif
                  <button class="ar-action-btn ar-letter-btn" onclick="generateSingleLetter({{ $student->student_id }})"
                          title="Generate Letter">
                    <i class="bx bx-file"></i>
                  </button>
                </div>
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <!-- Legend -->
    <div
      style="margin-top: 16px; padding: 12px 16px; background: var(--ar-surface-secondary); border-radius: var(--ar-radius); font-size: 13px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
      <strong>Age Thresholds:</strong>
      <span><span class="ar-badge ar-badge-success">Current</span> 0-30 days</span>
      <span><span class="ar-badge ar-badge-warning">Warning</span> 31-60 days</span>
      <span><span class="ar-badge ar-badge-orange">Overdue</span> 61-90 days</span>
      <span><span class="ar-badge ar-badge-danger">Critical</span> 91+ days</span>
    </div>

    <!-- Column Legend -->
    <div
      style="margin-top: 8px; padding: 12px 16px; background: var(--ar-surface-secondary); border-radius: var(--ar-radius); font-size: 12px; color: var(--ar-text-muted);">
      <strong>Days Columns:</strong>
      <span style="margin-left: 8px;"><b>Term</b> = days since term started</span> |
      <span><b>Fee</b> = days since fee was first posted</span> |
      <span><b>Payment</b> = days since last payment (Never = no payment ever)</span>
    </div>

  @else
    <!-- Empty State -->
    <div class="ar-table-container">
      <div class="ar-empty">
        <div class="ar-empty-icon">
          <i class="bx bx-check-circle"></i>
        </div>
        <h4 style="color: var(--ar-success); margin-bottom: 8px;">All Clear!</h4>
        <p style="color: var(--ar-text-muted);">No outstanding balances found matching your filters.</p>
        @if(!empty(array_filter($data['filters'])))
          <a href="{{ route('fee-reports.aged-receivables') }}" class="sp-button sp-go" style="margin-top: 16px;">
            Clear Filters
          </a>
        @endif
      </div>
    </div>
  @endif
  </div>
@endsection

@section('page-script')
  <script>
    // Track selected students
    let selectedStudents = new Set();

    function updateBulkActions() {
      const checkboxes = document.querySelectorAll('.student-checkbox:checked');
      selectedStudents.clear();
      checkboxes.forEach(cb => selectedStudents.add(cb.value));

      const bulkBar = document.getElementById('bulkActionsBar');
      const countEl = document.getElementById('selectedCount');

      if (selectedStudents.size > 0) {
        bulkBar.classList.add('show');
        countEl.textContent = selectedStudents.size;
      } else {
        bulkBar.classList.remove('show');
      }

      // Update select all checkbox state
      const allCheckboxes = document.querySelectorAll('.student-checkbox');
      const selectAllCb = document.getElementById('selectAllCheckbox');
      if (checkboxes.length === allCheckboxes.length && allCheckboxes.length > 0) {
        selectAllCb.checked = true;
        selectAllCb.indeterminate = false;
      } else if (checkboxes.length > 0) {
        selectAllCb.checked = false;
        selectAllCb.indeterminate = true;
      } else {
        selectAllCb.checked = false;
        selectAllCb.indeterminate = false;
      }
    }

    function toggleSelectAll(checkbox) {
      const checkboxes = document.querySelectorAll('.student-checkbox');
      checkboxes.forEach(cb => {
        cb.checked = checkbox.checked;
        const row = cb.closest('tr');
        if (checkbox.checked) {
          row.classList.add('selected');
        } else {
          row.classList.remove('selected');
        }
      });
      updateBulkActions();
    }

    function selectAll() {
      document.querySelectorAll('.student-checkbox').forEach(cb => {
        cb.checked = true;
        cb.closest('tr').classList.add('selected');
      });
      document.getElementById('selectAllCheckbox').checked = true;
      updateBulkActions();
    }

    function selectNone() {
      document.querySelectorAll('.student-checkbox').forEach(cb => {
        cb.checked = false;
        cb.closest('tr').classList.remove('selected');
      });
      document.getElementById('selectAllCheckbox').checked = false;
      updateBulkActions();
    }

    function selectByBucket(bucket) {
      selectNone();
      document.querySelectorAll(`tr[data-bucket="${bucket}"] .student-checkbox`).forEach(cb => {
        cb.checked = true;
        cb.closest('tr').classList.add('selected');
      });
      updateBulkActions();
    }

    function copyPhoneNumbers() {
      const phones = [];
      document.querySelectorAll('.student-checkbox:checked').forEach(cb => {
        const row = cb.closest('tr');
        const phone = row.dataset.phone;
        if (phone && phone !== '-' && phone.trim() !== '') {
          phones.push(phone.trim());
        }
      });

      if (phones.length === 0) {
        return;
      }

      const text = phones.join('\n');
      navigator.clipboard.writeText(text).then(() => {
      }).catch(err => {
        // Fallback for older browsers
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
      });
    }

    function generateLetters() {
      const studentIds = Array.from(selectedStudents);
      if (studentIds.length === 0) {
        return;
      }

      // For now, show alert - will implement letter generation route later
      // TODO: Uncomment when route is ready
      // const url = '{{ route("fee-reports.aged-receivables") }}/letters?students=' + studentIds.join(',');
      // window.open(url, '_blank');
    }

    function generateSingleLetter(studentId) {
      // TODO: Uncomment when route is ready
      // const url = '{{ route("fee-reports.aged-receivables") }}/letters?students=' + studentId;
      // window.open(url, '_blank');
    }

    function exportSelected() {
      const studentIds = Array.from(selectedStudents);
      if (studentIds.length === 0) {
        return;
      }

      const currentUrl = new URL(window.location.href);
      currentUrl.pathname = currentUrl.pathname.replace('aged-receivables', 'aged-receivables/export/excel');
      currentUrl.searchParams.set('students', studentIds.join(','));
      window.location.href = currentUrl.toString();
    }

    // Add click handler to rows for visual feedback
    document.querySelectorAll('.student-checkbox').forEach(cb => {
      cb.addEventListener('change', function() {
        const row = this.closest('tr');
        if (this.checked) {
          row.classList.add('selected');
        } else {
          row.classList.remove('selected');
        }
      });
    });
  </script>
@endsection
