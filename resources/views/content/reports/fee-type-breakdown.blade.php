@extends('layouts/contentNavbarLayout')

@section('title', 'Fee Structure Analysis')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('vendor/libs/echarts/echarts.css') }}">
  <style>
    :root {
      --ft-primary: #7c3aed;
      --ft-primary-soft: rgba(124, 58, 237, 0.08);
      --ft-success: #12b886;
      --ft-success-soft: rgba(18, 184, 134, 0.1);
      --ft-warning: #fab005;
      --ft-warning-soft: rgba(250, 176, 5, 0.1);
      --ft-danger: #fa5252;
      --ft-info: #228be6;
      --ft-info-soft: rgba(34, 139, 230, 0.1);
      --ft-surface: #ffffff;
      --ft-surface-secondary: #f8f9fa;
      --ft-border: #e9ecef;
      --ft-text-primary: #212529;
      --ft-text-muted: #868e96;
      --ft-radius: 12px;
    }

    html body[data-theme="dark"] {
      --ft-primary: #a78bfa;
      --ft-primary-soft: rgba(167, 139, 250, 0.14);
      --ft-info-soft: rgba(96, 165, 250, 0.14);
      --ft-surface: #111827;
      --ft-surface-secondary: #0b1220;
      --ft-border: rgba(148, 163, 184, 0.18);
      --ft-text-primary: #e5e7eb;
      --ft-text-muted: #94a3b8;
    }

    /* Filters */
    .ft-filters {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      gap: 12px;
      padding: 14px 16px;
      margin-bottom: 20px;
      background: var(--ft-surface);
      border: 1px solid var(--ft-border);
      border-radius: var(--ft-radius);
    }

    .ft-filter {
      display: flex;
      flex-direction: column;
      gap: 4px;
      min-width: 150px;
      flex: 1 1 150px;
    }

    .ft-filter label {
      font-size: 12px;
      font-weight: 600;
      color: var(--ft-text-muted);
    }

    .ft-filter-actions {
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .ft-scope {
      font-size: 13px;
      color: var(--ft-text-muted);
      margin: -8px 0 20px;
    }

    .ft-scope strong { color: var(--ft-text-primary); }

    /* Coverage notice: structures with no breakdown are left out of every total */
    .ft-coverage {
      display: flex;
      gap: 12px;
      align-items: flex-start;
      padding: 14px 18px;
      margin: 0 0 20px;
      background: var(--ft-warning-soft);
      border: 1px solid color-mix(in srgb, var(--ft-warning) 35%, transparent);
      border-radius: var(--ft-radius);
      font-size: 13px;
      color: var(--ft-text-primary);
    }
    .ft-coverage > i { font-size: 20px; color: #b07d00; flex-shrink: 0; margin-top: 1px; }
    .ft-coverage p { margin: 0 0 4px; }
    .ft-coverage details { margin-top: 6px; }
    .ft-coverage summary { cursor: pointer; color: var(--ft-primary); font-weight: 500; width: fit-content; }
    .ft-coverage ul { margin: 8px 0 0; padding: 0; list-style: none; display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 4px 16px; }
    .ft-coverage li { display: flex; justify-content: space-between; gap: 12px; border-bottom: 1px dashed var(--ft-border); padding: 3px 0; }
    .ft-coverage li span:last-child { font-variant-numeric: tabular-nums; color: var(--ft-text-muted); }
    html body[data-theme="dark"] .ft-coverage > i { color: var(--ft-warning); }

    /* Kit bridge: inside the SP kit the --ft-* names follow the --tk-* tokens,
       so this report matches the rest of the app in light and dark mode. */
    .sp-page {
      --ft-primary: var(--tk-primary);
      --ft-primary-soft: var(--tk-primary-soft);
      --ft-success: var(--tk-ok);
      --ft-success-soft: var(--tk-ok-soft);
      --ft-warning: var(--tk-warn);
      --ft-warning-soft: var(--tk-warn-soft);
      --ft-danger: var(--tk-bad);
      --ft-danger-soft: var(--tk-bad-soft);
      --ft-surface: var(--tk-surface);
      --ft-surface-secondary: var(--tk-surface-2);
      --ft-border: var(--tk-border);
      --ft-text-primary: var(--tk-ink);
      --ft-text-muted: var(--tk-ink-3);
    }
    body[data-theme="dark"] .sp-page {
      --ft-info: #93c5fd; --ft-info-soft: rgba(59, 130, 246, .14);
    }
    .sp-page.ft-hub { max-width: none; }
    .ft-hub .sp-head-actions { align-items: center; }
    @media (max-width: 767.98px) {
      .ft-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

    /* Info Cards */
    .ft-info-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
      margin-bottom: 24px;
    }

    @media (max-width: 991px) {
      .ft-info-grid {
        grid-template-columns: 1fr;
      }
    }

    .ft-info-card {
      background: var(--ft-surface);
      border: 1px solid var(--ft-border);
      border-radius: var(--ft-radius);
      padding: 20px 24px;
      position: relative;
      overflow: hidden;
    }

    .ft-info-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
    }

    .ft-info-card.primary::before {
      background: var(--ft-primary);
    }

    .ft-info-card.info::before {
      background: var(--ft-info);
    }

    .ft-info-header {
      display: flex;
      align-items: flex-start;
      gap: 14px;
      margin-bottom: 14px;
    }

    .ft-info-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
    }

    .ft-info-icon.primary {
      background: var(--ft-primary-soft);
      color: var(--ft-primary);
    }

    .ft-info-icon.info {
      background: var(--ft-info-soft);
      color: var(--ft-info);
    }

    .ft-info-title h3 {
      font-size: 15px;
      font-weight: 600;
      margin: 0 0 4px 0;
      color: var(--ft-text-primary);
    }

    .ft-info-title p {
      font-size: 12px;
      color: var(--ft-text-muted);
      margin: 0;
    }

    .ft-info-body {
      font-size: 13px;
      color: var(--ft-text-muted);
      line-height: 1.6;
    }

    .ft-info-body p {
      margin: 0 0 12px 0;
    }

    .ft-feature-list {
      list-style: none;
      padding: 0;
      margin: 0;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
    }

    .ft-feature-list li {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      color: var(--ft-text-primary);
    }

    .ft-feature-list li i {
      color: var(--ft-success);
      font-size: 14px;
    }

    /* Stats Grid */
    .ft-stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1199px) {
      .ft-stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 575px) {
      .ft-stats-grid {
        grid-template-columns: 1fr;
      }
    }

    .ft-stat-card {
      background: var(--ft-surface);
      border: 1px solid var(--ft-border);
      border-radius: var(--ft-radius);
      padding: 20px;
      position: relative;
      overflow: hidden;
    }

    .ft-stat-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 4px;
      height: 100%;
    }

    .ft-stat-card.total::before {
      background: var(--ft-primary);
    }

    .ft-stat-card.components::before {
      background: var(--ft-success);
    }

    .ft-stat-card.structures::before {
      background: var(--ft-info);
    }

    .ft-stat-card.types::before {
      background: var(--ft-warning);
    }

    .ft-stat-label {
      font-size: 12px;
      font-weight: 600;
      color: var(--ft-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 8px;
    }

    .ft-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--ft-text-primary);
    }

    .ft-stat-meta {
      font-size: 12px;
      color: var(--ft-text-muted);
      margin-top: 6px;
    }

    /* Cards */
    .ft-card {
      background: var(--ft-surface);
      border: 1px solid var(--ft-border);
      border-radius: var(--ft-radius);
      margin-bottom: 24px;
      overflow: hidden;
    }

    .ft-card-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--ft-border);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .ft-card-title {
      font-size: 15px;
      font-weight: 600;
      color: var(--ft-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .ft-card-title i {
      color: var(--ft-primary);
      font-size: 18px;
    }

    .ft-card-body {
      padding: 20px;
    }

    /* Fee Type List */
    .ft-type-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .ft-type-item {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 16px;
      background: var(--ft-surface-secondary);
      border-radius: 10px;
    }

    .ft-type-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
    }

    .ft-type-info {
      flex: 1;
    }

    .ft-type-name {
      font-weight: 600;
      font-size: 14px;
      color: var(--ft-text-primary);
      margin-bottom: 2px;
    }

    .ft-type-meta {
      font-size: 12px;
      color: var(--ft-text-muted);
    }

    .ft-type-amount {
      text-align: right;
      min-width: 120px;
    }

    .ft-type-amount-value {
      font-weight: 700;
      font-size: 15px;
      color: var(--ft-text-primary);
    }

    .ft-type-percentage {
      font-size: 12px;
      color: var(--ft-text-muted);
    }

    .ft-type-bar {
      width: 100px;
      height: 6px;
      background: var(--ft-border);
      border-radius: 3px;
      overflow: hidden;
    }

    .ft-type-bar-fill {
      height: 100%;
      border-radius: 3px;
    }

    /* Tables */
    .ft-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 14px;
    }

    .ft-table th,
    .ft-table td {
      padding: 12px 16px;
      text-align: left;
      border-bottom: 1px solid var(--ft-border);
    }

    .ft-table th {
      background: var(--ft-surface-secondary);
      font-weight: 600;
      font-size: 11px;
      color: var(--ft-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    .ft-table tbody tr:hover {
      background: var(--ft-surface-secondary);
    }

    .ft-table tbody tr:last-child td {
      border-bottom: none;
    }

    /* Badges */
    .ft-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }

    .ft-badge-mandatory {
      background: var(--ft-success-soft);
      color: var(--ft-success);
    }

    .ft-badge-optional {
      background: var(--ft-surface-secondary);
      color: var(--ft-text-muted);
    }

    /* Chart */
    .ft-chart-container {
      height: 280px;
    }

    /* Empty State */
    .ft-empty {
      text-align: center;
      padding: 60px 20px;
    }

    .ft-empty-icon {
      width: 80px;
      height: 80px;
      margin: 0 auto 20px;
      background: var(--ft-primary-soft);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      color: var(--ft-primary);
    }


    /* ---------- Dark mode: cards, fields and buttons on dark frost ---------- */
    html body[data-theme="dark"] :is(.ft-info-card, .ft-stat-card, .ft-card, .ft-filters) {
      --card-fill: rgba(17, 24, 39, .62);
      --card-fill-cap: rgba(255, 255, 255, .03);
      background: var(--card-fill) !important;
      border-color: var(--ft-border) !important;
      color: var(--ft-text-primary);
    }
    html body[data-theme="dark"] :is(.ft-card-header, .ft-info-header) { background: transparent; border-color: var(--ft-border); }
    html body[data-theme="dark"] :is(.ft-card-title, .ft-info-title, .ft-stat-value, .ft-type-name, .ft-type-amount-value, h1, h2, h3, h4, h5, h6) { color: var(--ft-text-primary); }
    html body[data-theme="dark"] .ft-filters {
      --field-fill: rgba(15, 23, 42, .55);
      --field-fill-focus: rgba(15, 23, 42, .8);
      --field-line: rgba(148, 163, 184, .22);
      --field-line-hover: rgba(148, 163, 184, .36);
    }
    html body[data-theme="dark"] .ft-filters .form-select { color: var(--ft-text-primary); }
    html body[data-theme="dark"] .ft-filters .form-select option { background: #111827; color: #E5E7EB; }
    html body[data-theme="dark"] .ft-table :is(th, td) { color: var(--ft-text-primary); border-color: var(--ft-border); background: transparent; }
    html body[data-theme="dark"] .ft-table thead th { color: var(--ft-text-muted); background: rgba(255, 255, 255, .03); }
    html body[data-theme="dark"] .ft-type-bar { background: rgba(148, 163, 184, .14); }
    html body[data-theme="dark"] .ft-badge-optional { background: rgba(148, 163, 184, .14); color: #CBD5E1; }
    html body[data-theme="dark"] .ft-coverage { background: rgba(250, 176, 5, .08); }

    /* Print */
    @media print {
      .ft-info-grid, .ft-filters, .sp-head-actions, .no-print {
        display: none !important;
      }
    }
  </style>
@endsection

@section('content')
@include('_partials.print-school-header', ['title' => 'Fee type breakdown', 'subtitle' => 'Printed ' . now()->format('j M Y, H:i')])
  <div class="sp-page ft-hub">

  @php $exportQuery = request()->only(['term_id', 'academic_year', 'class_level', 'scholar_type', 'component_type']); @endphp
  <x-sp.page-header eyebrow="Reports" title="Fee Structure Analysis" lede="Understanding how your school fees are structured">
    <x-slot:actions>
      <a href="{{ route('fee-reports.fee-type-breakdown.export', array_merge(['format' => 'excel'], $exportQuery)) }}"
         class="sp-button sp-quiet">
        <i class="bx bx-spreadsheet" aria-hidden="true"></i> Excel
      </a>
      <a href="{{ route('fee-reports.fee-type-breakdown.export', array_merge(['format' => 'pdf'], $exportQuery)) }}"
         class="sp-button sp-quiet">
        <i class="bx bxs-file-pdf" aria-hidden="true"></i> PDF
      </a>
      <button type="button" onclick="window.print()" class="sp-button sp-quiet">
        <i class="bx bx-printer" aria-hidden="true"></i> Print
      </button>
    </x-slot:actions>
  </x-sp.page-header>

  <!-- Filters -->
  @php
    $selTerm = request()->has('term_id') ? request('term_id') : ($filters['term_id'] ?? 'all');
  @endphp
  <form method="GET" action="{{ route('fee-reports.fee-type-breakdown') }}" class="ft-filters" aria-label="Report filters">
    <div class="ft-filter">
      <label for="ft-term">Term</label>
      <select id="ft-term" name="term_id" class="form-select form-select-sm">
        <option value="all" @selected($selTerm === 'all' || $selTerm === '')>All terms</option>
        @foreach($filterOptions['terms'] as $t)
          <option value="{{ $t->id }}" @selected((string) $selTerm === (string) $t->id)>
            {{ $t->type }} {{ $t->academic_year ?: optional($t->start_date)->format('Y') }}{{ $t->is_current ? ' (current)' : '' }}
          </option>
        @endforeach
      </select>
    </div>
    <div class="ft-filter">
      <label for="ft-year">Fee year</label>
      <select id="ft-year" name="academic_year" class="form-select form-select-sm">
        <option value="">Any year</option>
        @foreach($filterOptions['years'] as $y)
          <option value="{{ $y }}" @selected((string) request('academic_year') === (string) $y)>{{ $y }}</option>
        @endforeach
      </select>
    </div>
    <div class="ft-filter">
      <label for="ft-class">Class</label>
      <select id="ft-class" name="class_level" class="form-select form-select-sm">
        <option value="">All classes</option>
        @foreach($filterOptions['classes'] as $c)
          <option value="{{ $c->level }}" @selected((string) request('class_level') === (string) $c->level)>{{ $c->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="ft-filter">
      <label for="ft-scholar">Scholar type</label>
      <select id="ft-scholar" name="scholar_type" class="form-select form-select-sm">
        <option value="">Day and boarding</option>
        <option value="day" @selected(request('scholar_type') === 'day')>Day</option>
        <option value="boarding" @selected(request('scholar_type') === 'boarding')>Boarding</option>
      </select>
    </div>
    <div class="ft-filter">
      <label for="ft-type">Fee type</label>
      <select id="ft-type" name="component_type" class="form-select form-select-sm">
        <option value="">All types</option>
        @foreach($filterOptions['component_types'] as $key => $label)
          <option value="{{ $key }}" @selected(request('component_type') === $key)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="ft-filter-actions">
      <button type="submit" class="sp-button sp-go sp-sm"><i class="bx bx-filter-alt" aria-hidden="true"></i> Apply</button>
      <a href="{{ route('fee-reports.fee-type-breakdown') }}" class="sp-button sp-quiet sp-sm">Reset</a>
    </div>
  </form>
  <p class="ft-scope">Showing <strong>{{ \Illuminate\Support\Str::after($data['title'] ?? '', 'Fee Type Breakdown Report - ') ?: 'all terms and classes' }}</strong> · generated {{ $data['generated_at'] ?? now()->format('F d, Y H:i') }}</p>

  @php $coverage = $data['coverage'] ?? null; @endphp
  @if($coverage && $coverage['unitemised_count'] > 0)
    <div class="ft-coverage" role="note">
      <i class="bx bx-error" aria-hidden="true"></i>
      <div>
        <p>
          <strong>{{ $coverage['unitemised_count'] }} of {{ $coverage['structures'] }} fee structures have no breakdown</strong>
          (UGX {{ number_format($coverage['unitemised_amount']) }} in total), so they are not counted anywhere in this report.
          @if($coverage['itemised'] > 0)
            The figures below cover only the {{ $coverage['itemised'] }} {{ \Illuminate\Support\Str::plural('structure', $coverage['itemised']) }} that {{ $coverage['itemised'] === 1 ? 'is' : 'are' }} broken down.
          @endif
        </p>
        <details>
          <summary>Show the structures with no breakdown</summary>
          <ul>
            @foreach($coverage['unitemised'] as $u)
              <li><span>@if(empty($data['filters']['term_id'])){{ $u['term_name'] }} · @endif{{ $u['class_name'] }} · {{ $u['scholar_type'] }}</span><span>UGX {{ number_format($u['amount']) }}</span></li>
            @endforeach
          </ul>
        </details>
        <a href="{{ route('feesStructures.index') }}" style="color: var(--ft-primary); font-weight: 500;">Add breakdowns in Fee Structures →</a>
      </div>
    </div>
  @endif

  <!-- Info Cards -->
  <div class="ft-info-grid no-print">
    <div class="ft-info-card primary">
      <div class="ft-info-header">
        <div class="ft-info-icon primary">
          <i class="bx bx-info-circle"></i>
        </div>
        <div class="ft-info-title">
          <h3>What This Report Shows</h3>
          <p>Fee structure configuration analysis</p>
        </div>
      </div>
      <div class="ft-info-body">
        <p>This report shows how your school fees are <strong>structured</strong> - the different fee types, components,
          and their values. It's a configuration view, not a collection report.</p>
        <ul class="ft-feature-list">
          <li><i class="bx bx-check"></i> Fee types breakdown</li>
          <li><i class="bx bx-check"></i> Component values</li>
          <li><i class="bx bx-check"></i> Class-level comparison</li>
          <li><i class="bx bx-check"></i> Structure analysis</li>
        </ul>
      </div>
    </div>

    <div class="ft-info-card info">
      <div class="ft-info-header">
        <div class="ft-info-icon info">
          <i class="bx bx-bulb"></i>
        </div>
        <div class="ft-info-title">
          <h3>How To Use This Report</h3>
          <p>Planning and comparison</p>
        </div>
      </div>
      <div class="ft-info-body">
        <p>Use this report when planning fee structures or comparing fees across classes. For actual payment data, use
          <strong>Collection Summary</strong> or <strong>Aged Receivables</strong>.</p>
        <ul class="ft-feature-list">
          <li><i class="bx bx-check"></i> Review fee composition</li>
          <li><i class="bx bx-check"></i> Compare class fees</li>
          <li><i class="bx bx-check"></i> Plan fee changes</li>
          <li><i class="bx bx-check"></i> Audit fee setup</li>
        </ul>
      </div>
    </div>
  </div>

  @if(!empty($data['type_breakdown']))
    <!-- Stats Grid -->
    <div class="ft-stats-grid">
      <div class="ft-stat-card total">
        <div class="ft-stat-label">Total Fee Value</div>
        <div class="ft-stat-value">{{ $data['summary']['formatted_total'] ?? 'UGX 0' }}</div>
        <div class="ft-stat-meta">Sum of broken-down items only</div>
      </div>
      <div class="ft-stat-card components">
        <div class="ft-stat-label">Fee Components</div>
        <div class="ft-stat-value">{{ $data['summary']['total_components'] ?? 0 }}</div>
        <div class="ft-stat-meta">{{ $data['summary']['mandatory_components'] ?? 0 }} mandatory</div>
      </div>
      <div class="ft-stat-card structures">
        <div class="ft-stat-label">Fee Structures</div>
        <div class="ft-stat-value">{{ $data['summary']['total_structures'] ?? 0 }}</div>
        <div class="ft-stat-meta">Different class/term combinations</div>
      </div>
      <div class="ft-stat-card types">
        <div class="ft-stat-label">Fee Types</div>
        <div class="ft-stat-value">{{ $data['summary']['unique_types'] ?? 0 }}</div>
        <div class="ft-stat-meta">Categories of fees</div>
      </div>
    </div>

    <div class="row">
      <!-- Type Breakdown -->
      <div class="col-lg-7 mb-4">
        <div class="ft-card h-100">
          <div class="ft-card-header">
            <h3 class="ft-card-title">
              <i class="bx bx-category"></i>
              Fee Types
            </h3>
          </div>
          <div class="ft-card-body">
            <div class="ft-type-list">
              @foreach($data['type_breakdown'] as $type)
                <div class="ft-type-item">
                  <div class="ft-type-icon" style="background: {{ $type['color'] }}15; color: {{ $type['color'] }};">
                    <i class="bx {{ $type['icon'] ?? 'bx-money' }}"></i>
                  </div>
                  <div class="ft-type-info">
                    <div class="ft-type-name">{{ $type['label'] }}</div>
                    <div class="ft-type-meta">{{ $type['count'] }} components</div>
                  </div>
                  <div class="ft-type-amount">
                    <div class="ft-type-amount-value">{{ $type['formatted_amount'] }}</div>
                    <div class="ft-type-percentage">{{ $type['percentage'] }}% of total</div>
                  </div>
                  <div class="ft-type-bar">
                    <div class="ft-type-bar-fill"
                         style="width: {{ min($type['percentage'], 100) }}%; background: {{ $type['color'] }};"></div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>

      <!-- Distribution Chart -->
      <div class="col-lg-5 mb-4">
        <div class="ft-card h-100">
          <div class="ft-card-header">
            <h3 class="ft-card-title">
              <i class="bx bx-pie-chart-alt-2"></i>
              Distribution
            </h3>
          </div>
          <div class="ft-card-body">
            <div id="typeDistributionChart" class="ft-chart-container"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Class Level Breakdown -->
    @if(!empty($data['class_breakdown']))
      <div class="ft-card">
        <div class="ft-card-header">
          <h3 class="ft-card-title">
            <i class="bx bx-building"></i>
            Fees by Class Level
          </h3>
        </div>
        <div style="padding: 0; overflow-x: auto;">
          <table class="ft-table">
            <thead>
            <tr>
              <th>Class Level</th>
              <th style="text-align: center;">Components</th>
              <th style="text-align: right;">Total Amount</th>
              <th style="text-align: right;">% of Total</th>
              <th style="text-align: right;">Avg per Component</th>
            </tr>
            </thead>
            <tbody>
            @foreach($data['class_breakdown'] as $class)
              <tr>
                <td><strong>{{ $class['class_name'] }}</strong></td>
                <td style="text-align: center;">{{ $class['components_count'] }}</td>
                <td style="text-align: right; font-weight: 600;">{{ $class['formatted_amount'] }}</td>
                <td style="text-align: right;">{{ $class['percentage'] }}%</td>
                <td style="text-align: right; color: var(--ft-text-muted);">
                  UGX {{ number_format($class['components_count'] > 0 ? $class['total_amount'] / $class['components_count'] : 0) }}
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif

    <!-- Detailed Components -->
    @if(!empty($data['detailed_components']))
      <div class="ft-card">
        <div class="ft-card-header">
          <h3 class="ft-card-title">
            <i class="bx bx-list-ul"></i>
            All Fee Components
          </h3>
        </div>
        <div style="padding: 0; overflow-x: auto; max-height: 400px; overflow-y: auto;">
          <table class="ft-table">
            <thead style="position: sticky; top: 0; z-index: 1;">
            <tr>
              <th>Component Name</th>
              <th>Type</th>
              <th>Class Level</th>
              <th style="text-align: right;">Amount</th>
              <th style="text-align: center;">Status</th>
            </tr>
            </thead>
            <tbody>
            @foreach(array_slice($data['detailed_components'], 0, 50) as $component)
              <tr>
                <td><strong>{{ $component['name'] }}</strong></td>
                <td>
                    <span style="display: inline-flex; align-items: center; gap: 6px;">
                      <i class="bx {{ $component['icon'] ?? 'bx-money' }}"
                         style="color: {{ $component['color'] ?? '#6b7280' }};"></i>
                      {{ $component['type_label'] ?? $component['type'] }}
                    </span>
                </td>
                <td>{{ $component['class_name'] ?? 'N/A' }}</td>
                <td style="text-align: right; font-weight: 600;">{{ $component['formatted_amount'] }}</td>
                <td style="text-align: center;">
                  @if($component['is_mandatory'] ?? false)
                    <span class="ft-badge ft-badge-mandatory">Required</span>
                  @else
                    <span class="ft-badge ft-badge-optional">Optional</span>
                  @endif
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
        @if(count($data['detailed_components']) > 50)
          <div
            style="padding: 14px; text-align: center; border-top: 1px solid var(--ft-border); color: var(--ft-text-muted); font-size: 13px;">
            Showing 50 of {{ count($data['detailed_components']) }} components. Export to see all.
          </div>
        @endif
      </div>
    @endif

    <!-- Data Source -->
    <div
      style="padding: 14px 18px; background: var(--ft-surface-secondary); border-radius: var(--ft-radius); border: 1px solid var(--ft-border); display: flex; align-items: center; gap: 12px; font-size: 13px;">
      <i class="bx bx-info-circle" style="font-size: 18px; color: var(--ft-info);"></i>
      <div>
        <strong>Data Source:</strong> Fee Structures & Components •
        <span style="color: var(--ft-text-muted);">This shows fee configuration, not actual payments.</span>
        <a href="{{ route('fee-reports.collection-summary') }}" style="margin-left: 8px; color: var(--ft-primary);">
          View Collection Summary for payment data →
        </a>
      </div>
    </div>

  @else
    <!-- Empty State -->
    <div class="ft-card">
      <div class="ft-empty">
        <div class="ft-empty-icon">
          <i class="bx bx-category-alt"></i>
        </div>
        @if(!empty($filters))
          <h4 style="margin-bottom: 8px;">No fee breakdowns match these filters</h4>
          <p style="color: var(--ft-text-muted); max-width: 440px; margin: 0 auto;">
            None of the fee structures in this selection have a breakdown into components (tuition, meals and so on).
            Try "All terms", or add a breakdown to the structures for this term.
          </p>
        @else
          <h4 style="margin-bottom: 8px;">No fee breakdowns yet</h4>
          <p style="color: var(--ft-text-muted); max-width: 440px; margin: 0 auto;">
            This report analyses the components inside each fee structure. Add a breakdown to your fee structures to see it here.
          </p>
        @endif
        <a href="{{ route('feesStructures.index') }}" class="sp-button sp-go" style="margin-top: 20px;">
          <i class="bx bx-plus"></i> Create Fee Structure
        </a>
      </div>
    </div>
  @endif
  </div>
@endsection

@section('page-script')
  <script src="{{ asset('vendor/libs/echarts/echarts.min.js') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      initTypeDistributionChart();
    });

    function initTypeDistributionChart() {
      const chartDom = document.getElementById('typeDistributionChart');
      if (!chartDom) return;

      const data = @json($data['type_breakdown'] ?? []);

      if (data.length === 0) {
        chartDom.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: var(--ft-text-muted);">No data available</div>';
        return;
      }

      const chart = echarts.init(chartDom);
      const isDark = () => document.body.dataset.theme === 'dark';
      const themed = () => {
        const dark = isDark();
        return {
          tooltip: {
            backgroundColor: dark ? 'rgba(15, 23, 42, .96)' : '#fff',
            borderColor: dark ? 'rgba(148, 163, 184, .25)' : '#e9ecef',
            textStyle: { color: dark ? '#E5E7EB' : '#212529' }
          },
          legend: { textStyle: { color: dark ? '#94A3B8' : '#868e96' } },
          series: [{
            itemStyle: { borderColor: dark ? '#111827' : '#fff' },
            emphasis: { label: { color: dark ? '#F1F5F9' : '#212529' } }
          }]
        };
      };

      const option = {
        tooltip: {
          trigger: 'item',
          formatter: function(params) {
            return `${params.name}<br/><strong>UGX ${Number(params.value).toLocaleString()}</strong><br/>${params.percent}%`;
          }
        },
        legend: {
          orient: 'vertical',
          right: 10,
          top: 'center',
          textStyle: { fontSize: 11, color: '#868e96' }
        },
        series: [{
          type: 'pie',
          radius: ['40%', '70%'],
          center: ['35%', '50%'],
          avoidLabelOverlap: false,
          itemStyle: {
            borderRadius: 6,
            borderColor: '#fff',
            borderWidth: 2
          },
          label: { show: false },
          emphasis: {
            label: {
              show: true,
              fontSize: 13,
              fontWeight: 'bold'
            }
          },
          data: data.map(item => ({
            value: item.total_amount,
            name: item.label,
            itemStyle: { color: item.color }
          }))
        }]
      };

      chart.setOption(option);
      chart.setOption(themed());
      new MutationObserver(() => chart.setOption(themed()))
        .observe(document.body, { attributes: true, attributeFilter: ['data-theme'] });
      window.addEventListener('resize', () => chart.resize());
    }
  </script>
@endsection
