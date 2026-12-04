@extends('layouts/contentNavbarLayout')

@section('title', 'Subjects Management')

@section('vendor-style')
  <style>
    /* ============================================================================
       SUBJECTS MANAGEMENT - MODERN UI
       ============================================================================ */

    :root {
      --subj-primary: #3b5bdb;
      --subj-primary-soft: rgba(59, 91, 219, 0.1);
      --subj-primary-hover: #364fc7;
      --subj-success: #12b886;
      --subj-success-soft: rgba(18, 184, 134, 0.1);
      --subj-danger: #fa5252;
      --subj-danger-soft: rgba(250, 82, 82, 0.1);
      --subj-warning: #fab005;
      --subj-warning-soft: rgba(250, 176, 5, 0.1);
      --subj-info: #228be6;
      --subj-info-soft: rgba(34, 139, 230, 0.1);
      --subj-purple: #7c3aed;
      --subj-purple-soft: rgba(124, 58, 237, 0.1);
      --subj-orange: #f97316;
      --subj-orange-soft: rgba(249, 115, 22, 0.1);
      --subj-teal: #14b8a6;
      --subj-teal-soft: rgba(20, 184, 166, 0.1);

      --subj-text-primary: #1a1a2e;
      --subj-text-secondary: #6c757d;
      --subj-text-muted: #868e96;

      --subj-surface: #ffffff;
      --subj-surface-secondary: #f8f9fa;
      --subj-border: #e9ecef;

      --subj-radius-sm: 8px;
      --subj-radius-md: 12px;
      --subj-radius-lg: 16px;

      --subj-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.08);
      --subj-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.1);
      --subj-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);

      --subj-transition: 0.2s ease;
    }

    /* Page Header */
    .subj-page-header {
      background: linear-gradient(135deg, var(--subj-primary) 0%, #4c6ef5 100%);
      border-radius: var(--subj-radius-lg);
      padding: 32px;
      margin-bottom: 24px;
      color: white;
      position: relative;
      overflow: hidden;
    }

    .subj-page-header::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 300px;
      height: 300px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
    }

    .subj-page-header::after {
      content: '';
      position: absolute;
      bottom: -30%;
      right: 20%;
      width: 150px;
      height: 150px;
      background: rgba(255, 255, 255, 0.08);
      border-radius: 50%;
    }

    .subj-header-content {
      position: relative;
      z-index: 1;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
    }

    .subj-header-title {
      font-size: 28px;
      font-weight: 700;
      margin: 0 0 8px 0;
    }

    .subj-header-subtitle {
      font-size: 15px;
      opacity: 0.9;
      margin: 0;
    }

    .subj-header-actions {
      display: flex;
      gap: 12px;
    }

    .subj-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 20px;
      border-radius: var(--subj-radius-sm);
      font-size: 14px;
      font-weight: 500;
      cursor: pointer;
      transition: all var(--subj-transition);
      border: none;
    }

    .subj-btn-white {
      background: white;
      color: var(--subj-primary);
    }

    .subj-btn-white:hover {
      background: #f8f9fa;
      transform: translateY(-1px);
    }

    .subj-btn-outline-white {
      background: rgba(255, 255, 255, 0.15);
      color: white;
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .subj-btn-outline-white:hover {
      background: rgba(255, 255, 255, 0.25);
    }

    .subj-btn-primary {
      background: var(--subj-primary);
      color: white;
    }

    .subj-btn-primary:hover {
      background: var(--subj-primary-hover);
    }

    .subj-btn-success {
      background: var(--subj-success);
      color: white;
    }

    .subj-btn-danger {
      background: var(--subj-danger);
      color: white;
    }

    .subj-btn-sm {
      padding: 6px 12px;
      font-size: 13px;
    }

    /* Stats Cards */
    .subj-stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }

    .subj-stat-card {
      background: var(--subj-surface);
      border-radius: var(--subj-radius-md);
      padding: 20px;
      box-shadow: var(--subj-shadow-sm);
      border: 1px solid var(--subj-border);
      display: flex;
      align-items: center;
      gap: 16px;
      transition: all var(--subj-transition);
    }

    .subj-stat-card:hover {
      box-shadow: var(--subj-shadow-md);
      transform: translateY(-2px);
    }

    .subj-stat-icon {
      width: 48px;
      height: 48px;
      border-radius: var(--subj-radius-sm);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
    }

    .subj-stat-icon.nursery {
      background: var(--subj-purple-soft);
      color: var(--subj-purple);
    }

    .subj-stat-icon.primary {
      background: var(--subj-success-soft);
      color: var(--subj-success);
    }

    .subj-stat-icon.o_level {
      background: var(--subj-info-soft);
      color: var(--subj-info);
    }

    .subj-stat-icon.a_level {
      background: var(--subj-orange-soft);
      color: var(--subj-orange);
    }

    .subj-stat-icon.total {
      background: var(--subj-primary-soft);
      color: var(--subj-primary);
    }

    .subj-stat-info h4 {
      font-size: 24px;
      font-weight: 700;
      color: var(--subj-text-primary);
      margin: 0;
    }

    .subj-stat-info p {
      font-size: 13px;
      color: var(--subj-text-secondary);
      margin: 4px 0 0 0;
    }

    /* Filters */
    .subj-filters-card {
      background: var(--subj-surface);
      border-radius: var(--subj-radius-md);
      padding: 20px;
      margin-bottom: 24px;
      box-shadow: var(--subj-shadow-sm);
      border: 1px solid var(--subj-border);
    }

    .subj-filters-row {
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
      align-items: flex-end;
    }

    .subj-filter-group {
      flex: 1;
      min-width: 180px;
    }

    .subj-filter-group label {
      display: block;
      font-size: 13px;
      font-weight: 500;
      color: var(--subj-text-secondary);
      margin-bottom: 6px;
    }

    .subj-filter-group select,
    .subj-filter-group input {
      width: 100%;
      padding: 10px 14px;
      border: 1px solid var(--subj-border);
      border-radius: var(--subj-radius-sm);
      font-size: 14px;
      transition: all var(--subj-transition);
    }

    .subj-filter-group select:focus,
    .subj-filter-group input:focus {
      border-color: var(--subj-primary);
      outline: none;
      box-shadow: 0 0 0 3px var(--subj-primary-soft);
    }

    /* Subjects Grid */
    .subj-section {
      margin-bottom: 32px;
    }

    .subj-section-header {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 16px;
      padding-bottom: 12px;
      border-bottom: 2px solid var(--subj-border);
    }

    .subj-section-icon {
      width: 36px;
      height: 36px;
      border-radius: var(--subj-radius-sm);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
    }

    .subj-section-icon.nursery {
      background: var(--subj-purple-soft);
      color: var(--subj-purple);
    }

    .subj-section-icon.primary {
      background: var(--subj-success-soft);
      color: var(--subj-success);
    }

    .subj-section-icon.o_level {
      background: var(--subj-info-soft);
      color: var(--subj-info);
    }

    .subj-section-icon.a_level {
      background: var(--subj-orange-soft);
      color: var(--subj-orange);
    }

    .subj-section-title {
      font-size: 18px;
      font-weight: 600;
      color: var(--subj-text-primary);
      margin: 0;
    }

    .subj-section-count {
      background: var(--subj-surface-secondary);
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 13px;
      color: var(--subj-text-secondary);
    }

    .subj-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 16px;
    }

    /* Subject Card */
    .subj-card {
      background: var(--subj-surface);
      border-radius: var(--subj-radius-md);
      border: 1px solid var(--subj-border);
      padding: 20px;
      transition: all var(--subj-transition);
      position: relative;
    }

    .subj-card:hover {
      box-shadow: var(--subj-shadow-md);
      transform: translateY(-2px);
    }

    .subj-card.inactive {
      opacity: 0.6;
      background: var(--subj-surface-secondary);
    }

    .subj-card-header {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      margin-bottom: 12px;
    }

    .subj-card-icon {
      width: 44px;
      height: 44px;
      border-radius: var(--subj-radius-sm);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
    }

    .subj-card-title {
      flex: 1;
    }

    .subj-card-title h4 {
      font-size: 15px;
      font-weight: 600;
      color: var(--subj-text-primary);
      margin: 0 0 4px 0;
    }

    .subj-card-title .subj-code {
      font-size: 12px;
      color: var(--subj-text-muted);
      font-weight: 500;
    }

    .subj-card-menu {
      position: relative;
    }

    .subj-card-menu-btn {
      background: none;
      border: none;
      padding: 4px;
      cursor: pointer;
      color: var(--subj-text-muted);
      border-radius: 4px;
      transition: all var(--subj-transition);
    }

    .subj-card-menu-btn:hover {
      background: var(--subj-surface-secondary);
      color: var(--subj-text-primary);
    }

    .subj-card-body {
      margin-bottom: 12px;
    }

    .subj-card-badges {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-bottom: 10px;
    }

    .subj-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 500;
    }

    .subj-badge-compulsory {
      background: var(--subj-danger-soft);
      color: var(--subj-danger);
    }

    .subj-badge-elective {
      background: var(--subj-success-soft);
      color: var(--subj-success);
    }

    .subj-badge-core {
      background: var(--subj-primary-soft);
      color: var(--subj-primary);
    }

    .subj-badge-learning_area {
      background: var(--subj-purple-soft);
      color: var(--subj-purple);
    }

    .subj-badge-principal {
      background: var(--subj-info-soft);
      color: var(--subj-info);
    }

    .subj-badge-subsidiary {
      background: var(--subj-teal-soft);
      color: var(--subj-teal);
    }

    .subj-badge-type {
      background: var(--subj-surface-secondary);
      color: var(--subj-text-secondary);
    }

    .subj-card-meta {
      display: flex;
      gap: 16px;
      font-size: 12px;
      color: var(--subj-text-muted);
    }

    .subj-card-meta span {
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .subj-card-footer {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      padding-top: 12px;
      border-top: 1px solid var(--subj-border);
    }

    .subj-card-action {
      padding: 6px 10px;
      border-radius: var(--subj-radius-sm);
      font-size: 12px;
      border: none;
      cursor: pointer;
      transition: all var(--subj-transition);
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .subj-card-action.edit {
      background: var(--subj-primary-soft);
      color: var(--subj-primary);
    }

    .subj-card-action.edit:hover {
      background: var(--subj-primary);
      color: white;
    }

    .subj-card-action.toggle {
      background: var(--subj-warning-soft);
      color: #e67700;
    }

    .subj-card-action.toggle:hover {
      background: var(--subj-warning);
      color: white;
    }

    .subj-card-action.delete {
      background: var(--subj-danger-soft);
      color: var(--subj-danger);
    }

    .subj-card-action.delete:hover {
      background: var(--subj-danger);
      color: white;
    }

    /* Empty State */
    .subj-empty-state {
      text-align: center;
      padding: 60px 20px;
      background: var(--subj-surface);
      border-radius: var(--subj-radius-md);
      border: 2px dashed var(--subj-border);
    }

    .subj-empty-state i {
      font-size: 64px;
      color: var(--subj-text-muted);
      margin-bottom: 16px;
    }

    .subj-empty-state h3 {
      font-size: 20px;
      color: var(--subj-text-primary);
      margin: 0 0 8px 0;
    }

    .subj-empty-state p {
      color: var(--subj-text-secondary);
      margin: 0 0 24px 0;
    }

    /* Modal Styles */
    .subj-modal .modal-content {
      border-radius: var(--subj-radius-lg);
      border: none;
      box-shadow: var(--subj-shadow-lg);
    }

    .subj-modal .modal-header {
      background: linear-gradient(135deg, var(--subj-primary) 0%, #4c6ef5 100%);
      color: white;
      border-radius: var(--subj-radius-lg) var(--subj-radius-lg) 0 0;
      padding: 20px 24px;
    }

    .subj-modal .modal-title {
      font-weight: 600;
      font-size: 18px;
    }

    .subj-modal .modal-header .btn-close {
      filter: brightness(0) invert(1);
    }

    .subj-modal .modal-body {
      padding: 24px;
    }

    .subj-form-group {
      margin-bottom: 20px;
    }

    .subj-form-group label {
      display: block;
      font-size: 13px;
      font-weight: 500;
      color: var(--subj-text-primary);
      margin-bottom: 6px;
    }

    .subj-form-group label .required {
      color: var(--subj-danger);
    }

    .subj-form-control {
      width: 100%;
      padding: 10px 14px;
      border: 1px solid var(--subj-border);
      border-radius: var(--subj-radius-sm);
      font-size: 14px;
      transition: all var(--subj-transition);
    }

    .subj-form-control:focus {
      border-color: var(--subj-primary);
      outline: none;
      box-shadow: 0 0 0 3px var(--subj-primary-soft);
    }

    .subj-form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }

    .subj-color-picker {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .subj-color-option {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      border: 2px solid transparent;
      cursor: pointer;
      transition: all var(--subj-transition);
    }

    .subj-color-option:hover,
    .subj-color-option.selected {
      transform: scale(1.1);
      border-color: var(--subj-text-primary);
    }

    .subj-modal .modal-footer {
      border-top: 1px solid var(--subj-border);
      padding: 16px 24px;
    }

    /* Toast Notifications */
    .subj-toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      padding: 16px 24px;
      border-radius: var(--subj-radius-md);
      color: white;
      font-size: 14px;
      font-weight: 500;
      z-index: 9999;
      animation: slideIn 0.3s ease;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .subj-toast.success {
      background: var(--subj-success);
    }

    .subj-toast.error {
      background: var(--subj-danger);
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

    /* Responsive */
    @media (max-width: 768px) {
      .subj-header-content {
        flex-direction: column;
        gap: 16px;
      }

      .subj-filters-row {
        flex-direction: column;
      }

      .subj-form-row {
        grid-template-columns: 1fr;
      }

      .subj-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Kit bridge: inside the SP kit the --subj-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --subj-border: var(--tk-border);
      --subj-danger: var(--tk-bad);
      --subj-danger-soft: var(--tk-bad-soft);
      --subj-primary: var(--tk-primary);
      --subj-primary-hover: var(--tk-primary-strong);
      --subj-primary-soft: var(--tk-primary-soft);
      --subj-radius-md: var(--tk-radius);
      --subj-success: var(--tk-ok);
      --subj-success-soft: var(--tk-ok-soft);
      --subj-surface: var(--tk-surface);
      --subj-surface-secondary: var(--tk-surface-2);
      --subj-text-muted: var(--tk-ink-3);
      --subj-text-primary: var(--tk-ink);
      --subj-text-secondary: var(--tk-ink-2);
      --subj-warning: var(--tk-warn);
      --subj-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --subj-info: #93c5fd;
      --subj-info-soft: rgba(59, 130, 246, .14);
      --subj-orange: #fdba74;
      --subj-orange-soft: rgba(249, 115, 22, .14);
      --subj-purple: #c4b5fd;
      --subj-purple-soft: rgba(139, 92, 246, .14);
      --subj-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --subj-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --subj-shadow-sm: none;
      --subj-teal: #5eead4;
      --subj-teal-soft: rgba(20, 184, 166, .14);
    }
    .sp-page.subj-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .subj-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page subj-hub">
  <x-sp.page-header eyebrow="Academics" title="Subjects Management" lede="Manage subjects for all education levels - Nursery, Primary, O-Level & A-Level">
    <x-slot:actions>
        <button class="sp-button sp-quiet" onclick="showSeedDefaultsModal()">
        <i class='bx bx-import'></i>
        <span>Import Defaults</span>
        </button>
        <button class="sp-button sp-go" onclick="showAddModal()">
        <i class='bx bx-plus'></i>
        <span>Add Subject</span>
        </button>
    </x-slot:actions>
  </x-sp.page-header>
  <!-- Stats Cards -->
  <div class="subj-stats-grid">
    <div class="subj-stat-card">
      <div class="subj-stat-icon total">
        <i class='bx bx-book-alt'></i>
      </div>
      <div class="subj-stat-info">
        <h4>{{ $stats['active'] }}</h4>
        <p>Active Subjects</p>
      </div>
    </div>
    @if(in_array('nursery', $schoolEducationLevels))
      <div class="subj-stat-card">
        <div class="subj-stat-icon nursery">
          <i class='bx bx-child'></i>
        </div>
        <div class="subj-stat-info">
          <h4>{{ $stats['nursery'] }}</h4>
          <p>Nursery</p>
        </div>
      </div>
    @endif
    @if(in_array('primary', $schoolEducationLevels))
      <div class="subj-stat-card">
        <div class="subj-stat-icon primary">
          <i class='bx bx-book-open'></i>
        </div>
        <div class="subj-stat-info">
          <h4>{{ $stats['primary'] }}</h4>
          <p>Primary</p>
        </div>
      </div>
    @endif
    @if(in_array('o_level', $schoolEducationLevels))
      <div class="subj-stat-card">
        <div class="subj-stat-icon o_level">
          <i class='bx bx-book-reader'></i>
        </div>
        <div class="subj-stat-info">
          <h4>{{ $stats['o_level'] }}</h4>
          <p>O-Level</p>
        </div>
      </div>
    @endif
    @if(in_array('a_level', $schoolEducationLevels))
      <div class="subj-stat-card">
        <div class="subj-stat-icon a_level">
          <i class='bx bx-award'></i>
        </div>
        <div class="subj-stat-info">
          <h4>{{ $stats['a_level'] }}</h4>
          <p>A-Level</p>
        </div>
      </div>
    @endif
  </div>

  <!-- Filters -->
  <div class="subj-filters-card">
    <form method="GET" action="{{ route('subjects.index') }}" id="filtersForm">
      <div class="subj-filters-row">
        <div class="subj-filter-group">
          <label>Education Level</label>
          <select name="education_level" class="subj-filter-control" onchange="this.form.submit()">
            <option value="">All Levels</option>
            @foreach($educationLevels as $key => $label)
              <option value="{{ $key }}" {{ $educationLevel == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="subj-filter-group">
          <label>Category</label>
          <select name="category" class="subj-filter-control" onchange="this.form.submit()">
            <option value="">All Categories</option>
            @foreach($categories as $key => $label)
              <option value="{{ $key }}" {{ $category == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="subj-filter-group">
          <label>Type</label>
          <select name="type" class="subj-filter-control" onchange="this.form.submit()">
            <option value="">All Types</option>
            @foreach($types as $key => $label)
              <option value="{{ $key }}" {{ $type == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="subj-filter-group">
          <label>Search</label>
          <input type="text" name="search" value="{{ $search }}" placeholder="Search subjects..."
                 class="subj-filter-control">
        </div>
        <div class="subj-filter-group" style="flex: 0; min-width: auto;">
          <label>&nbsp;</label>
          <div style="display: flex; gap: 8px;">
            <button type="submit" class="sp-button sp-go sp-sm">
              <i class='bx bx-search'></i> Filter
            </button>
            <a href="{{ route('subjects.index') }}" class="sp-button sp-quiet sp-sm"
               style="background: var(--subj-surface-secondary); color: var(--subj-text-secondary);">
              <i class='bx bx-x'></i> Clear
            </a>
          </div>
        </div>
      </div>
      <div style="margin-top: 12px;">
        <label
          style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--subj-text-secondary); cursor: pointer;">
          <input type="checkbox" name="show_inactive" value="1"
                 {{ $showInactive ? 'checked' : '' }} onchange="this.form.submit()">
          Show inactive subjects
        </label>
      </div>
    </form>
  </div>

  <!-- Subjects by Level -->
  @if($subjects->isEmpty())
    <div class="subj-empty-state">
      <i class='bx bx-book-alt'></i>
      <h3>No Subjects Found</h3>
      <p>Your school is registered as a <strong>{{ ucwords(str_replace('-', ' & ', $schoolInfo['type'])) }}</strong>
        school.</p>
      <p style="margin-top: -10px;">Click below to import the Uganda curriculum subjects
        for {{ implode(', ', $schoolInfo['level_labels']) }}.</p>
      <div style="display: flex; gap: 12px; justify-content: center; margin-top: 16px;">
        <button class="sp-button sp-go" onclick="showSeedDefaultsModal()">
          <i class='bx bx-import'></i> Import Default Subjects
        </button>
        <button class="sp-button sp-quiet" style="background: var(--subj-surface-secondary); color: var(--subj-text-primary);"
                onclick="showAddModal()">
          <i class='bx bx-plus'></i> Add Custom Subject
        </button>
      </div>
    </div>
  @else
    @foreach($groupedSubjects as $level => $levelSubjects)
      <div class="subj-section">
        <div class="subj-section-header">
          <div class="subj-section-icon {{ $level }}">
            @switch($level)
              @case('nursery') <i class='bx bx-child'></i> @break
              @case('primary') <i class='bx bx-book-open'></i> @break
              @case('o_level') <i class='bx bx-book-reader'></i> @break
              @case('a_level') <i class='bx bx-award'></i> @break
              @default <i class='bx bx-book'></i>
            @endswitch
          </div>
          <h3 class="subj-section-title">{{ $educationLevels[$level] ?? ucfirst($level) }}</h3>
          <span class="subj-section-count">{{ $levelSubjects->count() }} subjects</span>
        </div>

        <div class="subj-grid">
          @foreach($levelSubjects as $subject)
            <div class="subj-card {{ !$subject->is_active ? 'inactive' : '' }}" data-id="{{ $subject->id }}">
              <div class="subj-card-header">
                <div class="subj-card-icon" style="background: {{ $subject->color }}20; color: {{ $subject->color }};">
                  <i class='bx {{ $subject->icon ?? 'bx-book' }}'></i>
                </div>
                <div class="subj-card-title">
                  <h4>{{ $subject->name }}</h4>
                  @if($subject->code)
                    <span class="subj-code">{{ $subject->code }}</span>
                  @endif
                </div>
              </div>

              <div class="subj-card-body">
                <div class="subj-card-badges">
                  <span
                    class="subj-badge subj-badge-{{ $subject->category }}">{{ $categories[$subject->category] ?? $subject->category }}</span>
                  <span class="subj-badge subj-badge-type">{{ $types[$subject->type] ?? $subject->type }}</span>
                  @if($subject->is_principal)
                    <span class="subj-badge subj-badge-principal">Principal</span>
                  @endif
                  @if($subject->is_subsidiary)
                    <span class="subj-badge subj-badge-subsidiary">Subsidiary</span>
                  @endif
                  @if(!$subject->is_active)
                    <span class="subj-badge" style="background: var(--subj-danger-soft); color: var(--subj-danger);">Inactive</span>
                  @endif
                </div>

                <div class="subj-card-meta">
                  @if($subject->papers_count > 1)
                    <span><i class='bx bx-file'></i> {{ $subject->papers_count }} Papers</span>
                  @endif
                  <span><i class='bx bx-check-circle'></i> Pass: {{ number_format($subject->pass_score) }}%</span>
                </div>
              </div>

              <div class="subj-card-footer">
                <button class="subj-card-action edit" onclick="showEditModal({{ $subject->id }})">
                  <i class='bx bx-edit'></i> Edit
                </button>
                <button class="subj-card-action toggle" onclick="toggleStatus({{ $subject->id }})">
                  <i class='bx bx-{{ $subject->is_active ? 'hide' : 'show' }}'></i>
                  {{ $subject->is_active ? 'Deactivate' : 'Activate' }}
                </button>
                <button class="subj-card-action delete"
                        onclick="confirmDelete({{ $subject->id }}, '{{ addslashes($subject->name) }}')">
                  <i class='bx bx-trash'></i>
                </button>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  @endif

  <!-- Add/Edit Modal -->
  <div class="modal fade sp-dialog subj-modal" id="subjectModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Add Subject</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="subjectForm">
          <div class="modal-body">
            <input type="hidden" id="subjectId" name="id">

            <div class="subj-form-row">
              <div class="subj-form-group">
                <label>Subject Name <span class="required">*</span></label>
                <input type="text" id="subjectName" name="name" class="subj-form-control" required
                       placeholder="e.g., Mathematics">
              </div>
              <div class="subj-form-group">
                <label>Code</label>
                <input type="text" id="subjectCode" name="code" class="subj-form-control" placeholder="e.g., MAT"
                       maxlength="10">
              </div>
            </div>

            <div class="subj-form-row">
              <div class="subj-form-group">
                <label>Education Level <span class="required">*</span></label>
                <select id="educationLevel" name="education_level" class="subj-form-control" required>
                  @foreach($educationLevels as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="subj-form-group">
                <label>Category <span class="required">*</span></label>
                <select id="category" name="category" class="subj-form-control" required>
                  @foreach($categories as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="subj-form-row">
              <div class="subj-form-group">
                <label>Type <span class="required">*</span></label>
                <select id="type" name="type" class="subj-form-control" required>
                  @foreach($types as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="subj-form-group">
                <label>Number of Papers</label>
                <select id="papersCount" name="papers_count" class="subj-form-control">
                  <option value="1">1 Paper</option>
                  <option value="2">2 Papers</option>
                  <option value="3">3 Papers</option>
                </select>
              </div>
            </div>

            <div class="subj-form-row">
              <div class="subj-form-group">
                <label>Maximum Score</label>
                <input type="number" id="maxScore" name="max_score" class="subj-form-control" value="100" min="0"
                       max="1000">
              </div>
              <div class="subj-form-group">
                <label>Pass Score (%)</label>
                <input type="number" id="passScore" name="pass_score" class="subj-form-control" value="40" min="0"
                       max="100">
              </div>
            </div>

            @if ($settings->subject_fees_enabled ?? false)
              <div class="subj-form-row">
                <div class="subj-form-group">
                  <label for="feePerTerm">Fee per term, UGX (optional)</label>
                  <input type="number" id="feePerTerm" name="fee_per_term" class="subj-form-control" min="0" step="1"
                         inputmode="numeric" placeholder="No subject fee">
                  <small style="color: var(--tk-text-muted, #6b7280);">Preview only. Nothing is billed yet.</small>
                </div>
              </div>
            @endif

            <div class="subj-form-row" id="alevelOptions" style="display: none;">
              <div class="subj-form-group">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                  <input type="checkbox" id="isPrincipal" name="is_principal" value="1">
                  Principal Subject (A-Level)
                </label>
              </div>
              <div class="subj-form-group">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                  <input type="checkbox" id="isSubsidiary" name="is_subsidiary" value="1">
                  Subsidiary Subject (A-Level)
                </label>
              </div>
            </div>

            <div class="subj-form-group">
              <label>Description</label>
              <textarea id="description" name="description" class="subj-form-control" rows="2"
                        placeholder="Optional description..."></textarea>
            </div>

            <div class="subj-form-group">
              <label>Color</label>
              <div class="subj-color-picker" id="colorPicker">
                @foreach(['#3b82f6', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#14b8a6', '#6366f1', '#22c55e', '#f97316', '#06b6d4', '#84cc16'] as $color)
                  <div class="subj-color-option" style="background: {{ $color }};" data-color="{{ $color }}"></div>
                @endforeach
              </div>
              <input type="hidden" id="selectedColor" name="color" value="#3b82f6">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet"
                    style="background: var(--subj-surface-secondary); color: var(--subj-text-secondary);"
                    data-bs-dismiss="modal">Cancel
            </button>
            <button type="submit" class="sp-button sp-go" id="submitBtn">
              <i class='bx bx-save'></i> Save Subject
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Seed Defaults Modal -->
  <div class="modal fade sp-dialog subj-modal" id="seedDefaultsModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Import Default Subjects</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div style="text-align: center; margin-bottom: 20px;">
            <div
              style="width: 64px; height: 64px; background: var(--subj-success-soft); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
              <i class='bx bx-import' style="font-size: 32px; color: var(--subj-success);"></i>
            </div>
            <h4 style="margin: 0 0 8px; color: var(--subj-text-primary);">Uganda Curriculum Subjects</h4>
            <p style="color: var(--subj-text-secondary); margin: 0;">Based on your school type, the following subjects
              will be imported:</p>
          </div>

          <div
            style="background: var(--subj-surface-secondary); border-radius: var(--subj-radius-md); padding: 16px; margin-bottom: 16px;">
            <div style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: center;">
              @foreach($schoolInfo['level_labels'] as $label)
                <span class="subj-badge"
                      style="background: var(--subj-primary-soft); color: var(--subj-primary); padding: 6px 14px; font-size: 13px;">
                {{ $label }}
              </span>
              @endforeach
            </div>
          </div>

          <div
            style="background: #fff8e6; border: 1px solid #ffe08a; border-radius: var(--subj-radius-sm); padding: 12px; display: flex; gap: 10px; align-items: flex-start;">
            <i class='bx bx-info-circle' style="color: #b89500; font-size: 20px; flex-shrink: 0;"></i>
            <div style="font-size: 13px; color: #7a6400;">
              <strong>What will be imported:</strong>
              <ul style="margin: 8px 0 0 0; padding-left: 16px;">
                @if(in_array('nursery', $schoolEducationLevels))
                  <li>7 Learning Areas for Nursery</li>
                @endif
                @if(in_array('primary', $schoolEducationLevels))
                  <li>8 Core Subjects for Primary</li>
                @endif
                @if(in_array('o_level', $schoolEducationLevels))
                  <li>18 Subjects for O-Level (11 compulsory + 7 electives)</li>
                @endif
                @if(in_array('a_level', $schoolEducationLevels))
                  <li>16 Subjects for A-Level (13 principals + 3 subsidiaries)</li>
                @endif
              </ul>
              <p style="margin: 8px 0 0 0;">Existing subjects won't be duplicated.</p>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet"
                  style="background: var(--subj-surface-secondary); color: var(--subj-text-secondary);"
                  data-bs-dismiss="modal">Cancel
          </button>
          <button type="button" class="sp-button sp-go" onclick="seedDefaults()" id="importBtn">
            <i class='bx bx-import'></i> Import Subjects
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade sp-dialog subj-modal" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
      <div class="modal-content">
        <div class="modal-header" style="background: var(--subj-danger);">
          <h5 class="modal-title">Delete Subject</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center">
          <i class='bx bx-trash' style="font-size: 48px; color: var(--subj-danger); margin-bottom: 16px;"></i>
          <p>Are you sure you want to delete <strong id="deleteSubjectName"></strong>?</p>
          <p class="text-muted" style="font-size: 13px;">This action cannot be undone.</p>
        </div>
        <div class="modal-footer justify-content-center">
          <button type="button" class="sp-button sp-quiet"
                  style="background: var(--subj-surface-secondary); color: var(--subj-text-secondary);"
                  data-bs-dismiss="modal">Cancel
          </button>
          <button type="button" class="sp-button sp-danger-solid" id="confirmDeleteBtn">
            <i class='bx bx-trash'></i> Delete
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
  <script>
    const subjectModal = new bootstrap.Modal(document.getElementById('subjectModal'));
    const seedDefaultsModal = new bootstrap.Modal(document.getElementById('seedDefaultsModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

    // Color picker functionality
    document.querySelectorAll('.subj-color-option').forEach(option => {
      option.addEventListener('click', function() {
        document.querySelectorAll('.subj-color-option').forEach(o => o.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('selectedColor').value = this.dataset.color;
      });
    });

    // Show/hide A-Level options based on education level
    document.getElementById('educationLevel').addEventListener('change', function() {
      const alevelOptions = document.getElementById('alevelOptions');
      alevelOptions.style.display = this.value === 'a_level' ? 'grid' : 'none';

      // Auto-select category for nursery
      if (this.value === 'nursery') {
        document.getElementById('category').value = 'learning_area';
        document.getElementById('type').value = 'learning_area';
      }
    });

    // Show add modal
    function showAddModal() {
      document.getElementById('modalTitle').textContent = 'Add Subject';
      document.getElementById('subjectForm').reset();
      document.getElementById('subjectId').value = '';
      document.getElementById('selectedColor').value = '#3b82f6';
      document.querySelectorAll('.subj-color-option').forEach(o => o.classList.remove('selected'));
      document.querySelector('.subj-color-option[data-color="#3b82f6"]').classList.add('selected');
      document.getElementById('alevelOptions').style.display = 'none';
      subjectModal.show();
    }

    // Show edit modal
    async function showEditModal(id) {
      try {
        const response = await fetch(`/subjects/${id}`);
        const data = await response.json();

        if (data.success) {
          const subject = data.subject;
          document.getElementById('modalTitle').textContent = 'Edit Subject';
          document.getElementById('subjectId').value = subject.id;
          document.getElementById('subjectName').value = subject.name;
          document.getElementById('subjectCode').value = subject.code || '';
          document.getElementById('educationLevel').value = subject.education_level;
          document.getElementById('category').value = subject.category;
          document.getElementById('type').value = subject.type;
          document.getElementById('papersCount').value = subject.papers_count;
          document.getElementById('maxScore').value = subject.max_score;
          document.getElementById('passScore').value = subject.pass_score;
          const feeEl = document.getElementById('feePerTerm');
          if (feeEl) feeEl.value = subject.fee_per_term ?? '';
          document.getElementById('isPrincipal').checked = subject.is_principal;
          document.getElementById('isSubsidiary').checked = subject.is_subsidiary;
          document.getElementById('description').value = subject.description || '';
          document.getElementById('selectedColor').value = subject.color || '#3b82f6';

          // Update color picker
          document.querySelectorAll('.subj-color-option').forEach(o => {
            o.classList.toggle('selected', o.dataset.color === subject.color);
          });

          // Show A-level options if needed
          document.getElementById('alevelOptions').style.display =
            subject.education_level === 'a_level' ? 'grid' : 'none';

          subjectModal.show();
        }
      } catch (error) {
      }
    }

    // Submit form
    document.getElementById('subjectForm').addEventListener('submit', async function(e) {
      e.preventDefault();

      const id = document.getElementById('subjectId').value;
      const isEdit = !!id;
      const url = isEdit ? `/subjects/${id}` : '/subjects';
      const method = isEdit ? 'PUT' : 'POST';

      const formData = new FormData(this);
      const data = Object.fromEntries(formData);

      // Handle checkboxes
      data.is_principal = document.getElementById('isPrincipal').checked;
      data.is_subsidiary = document.getElementById('isSubsidiary').checked;

      try {
        const response = await fetch(url, {
          method: method,
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          },
          body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
          subjectModal.hide();
          setTimeout(() => location.reload(), 1000);
        } else {
        }
      } catch (error) {
      }
    });

    // Toggle status
    async function toggleStatus(id) {
      try {
        const response = await fetch(`/subjects/${id}/toggle-status`, {
          method: 'PATCH',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          }
        });

        const result = await response.json();

        if (result.success) {
          setTimeout(() => location.reload(), 1000);
        } else {
        }
      } catch (error) {
      }
    }

    // Delete confirmation
    let deleteId = null;

    function confirmDelete(id, name) {
      deleteId = id;
      document.getElementById('deleteSubjectName').textContent = name;
      deleteModal.show();
    }

    document.getElementById('confirmDeleteBtn').addEventListener('click', async function() {
      if (!deleteId) return;

      try {
        const response = await fetch(`/subjects/${deleteId}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          }
        });

        const result = await response.json();

        if (result.success) {
          deleteModal.hide();
          setTimeout(() => location.reload(), 1000);
        } else {
        }
      } catch (error) {
      }
    });

    // Seed defaults
    function showSeedDefaultsModal() {
      seedDefaultsModal.show();
    }

    async function seedDefaults() {
      const btn = document.getElementById('importBtn');
      const originalContent = btn.innerHTML;
      btn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Importing...';
      btn.disabled = true;

      try {
        const response = await fetch('/subjects/seed-defaults', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          }
        });

        const result = await response.json();

        if (result.success) {
          seedDefaultsModal.hide();
          setTimeout(() => location.reload(), 1000);
        } else {
          btn.innerHTML = originalContent;
          btn.disabled = false;
        }
      } catch (error) {
        btn.innerHTML = originalContent;
        btn.disabled = false;
      }
    }

    // Toast notification
  </script>
@endsection
