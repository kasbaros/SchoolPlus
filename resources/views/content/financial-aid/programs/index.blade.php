@extends('layouts/contentNavbarLayout')
@section('title', 'Financial Aid Programs')

@section('page-style')
  <style>
    :root {
      --fa-primary: #0891b2;
      --fa-primary-light: #06b6d4;
      --fa-primary-soft: rgba(8, 145, 178, 0.08);
      --fa-primary-glow: rgba(8, 145, 178, 0.15);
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
      --fa-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --fa-radius-sm: 8px;
      --fa-radius-md: 12px;
      --fa-radius-lg: 16px;
      --fa-transition: all 0.2s ease;
    }

    .fa-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .fa-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .fa-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-primary-soft);
      border-radius: var(--fa-radius-md);
      color: var(--fa-primary);
      font-size: 1.6rem;
    }

    .fa-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--fa-text-primary);
      margin: 0;
    }

    .fa-page-subtitle {
      font-size: 0.875rem;
      color: var(--fa-text-muted);
      margin: 4px 0 0 0;
    }

    .fa-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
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
      transform: translateY(-1px);
    }

    .fa-btn-secondary {
      color: var(--fa-text-secondary);
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
    }

    .fa-btn-secondary:hover {
      background: var(--fa-surface-secondary);
    }

    .fa-btn-sm {
      padding: 6px 12px;
      font-size: 0.8125rem;
    }

    /* Nav Tabs */
    .fa-nav-tabs {
      display: flex;
      gap: 8px;
      padding: 0 24px;
      background: var(--fa-surface);
      border-bottom: 1px solid var(--fa-border);
      margin-bottom: 0;
    }

    .fa-nav-tab {
      padding: 14px 20px;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--fa-text-muted);
      text-decoration: none;
      border-bottom: 2px solid transparent;
      margin-bottom: -1px;
      transition: var(--fa-transition);
    }

    .fa-nav-tab:hover {
      color: var(--fa-text-primary);
    }

    .fa-nav-tab.active {
      color: var(--fa-primary);
      border-bottom-color: var(--fa-primary);
    }

    .fa-nav-tab i {
      margin-right: 8px;
    }

    /* Programs Grid */
    .fa-programs-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      padding: 24px;
    }

    @media (max-width: 1200px) {
      .fa-programs-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      .fa-programs-grid {
        grid-template-columns: 1fr;
      }
      /* Phones: tabs scroll sideways, filters wrap, instead of widening the page. */
      .fa-nav-tabs { overflow-x: auto; padding: 0 12px; scrollbar-width: none; }
      .fa-nav-tab { white-space: nowrap; padding: 12px 14px; }
      .fa-filter-bar { flex-wrap: wrap; gap: 10px; padding: 12px 16px; }
      .fa-filter-bar > * { flex: 1 1 140px; min-width: 0; }
    }

    .fa-program-card {
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-md);
      padding: 24px;
      transition: var(--fa-transition);
      position: relative;
    }

    .fa-program-card:hover {
      box-shadow: var(--fa-shadow-md);
      border-color: var(--fa-primary-soft);
    }

    .fa-program-card.inactive {
      opacity: 0.6;
    }

    .fa-program-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      margin-bottom: 16px;
    }

    .fa-program-icon {
      width: 48px;
      height: 48px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--fa-radius-sm);
      font-size: 1.4rem;
      flex-shrink: 0;
    }

    .fa-program-icon.scholarship {
      background: var(--fa-purple-soft);
      color: var(--fa-purple);
    }

    .fa-program-icon.bursary {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-program-icon.discount {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-program-icon.waiver {
      background: var(--fa-orange-soft);
      color: var(--fa-orange);
    }

    .fa-program-icon.sponsorship {
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
    }

    .fa-program-badge {
      position: absolute;
      top: 16px;
      right: 16px;
      padding: 4px 10px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 20px;
      text-transform: uppercase;
    }

    .fa-program-badge.active {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-program-badge.inactive {
      background: var(--fa-surface-tertiary);
      color: var(--fa-text-muted);
    }

    .fa-program-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin: 0 0 4px 0;
    }

    .fa-program-code {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
    }

    .fa-program-type {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 20px;
      margin-top: 12px;
    }

    .fa-program-type.scholarship {
      background: var(--fa-purple-soft);
      color: var(--fa-purple);
    }

    .fa-program-type.bursary {
      background: var(--fa-info-soft);
      color: var(--fa-info);
    }

    .fa-program-type.discount {
      background: var(--fa-success-soft);
      color: var(--fa-success);
    }

    .fa-program-type.waiver {
      background: var(--fa-orange-soft);
      color: var(--fa-orange);
    }

    .fa-program-type.sponsorship {
      background: var(--fa-primary-soft);
      color: var(--fa-primary);
    }

    .fa-program-description {
      font-size: 0.875rem;
      color: var(--fa-text-secondary);
      margin: 16px 0;
      line-height: 1.5;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }

    .fa-program-stats {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      padding-top: 16px;
      border-top: 1px solid var(--fa-border-light);
    }

    .fa-program-stat {
      text-align: center;
    }

    .fa-program-stat-value {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--fa-text-primary);
    }

    .fa-program-stat-label {
      font-size: 0.7rem;
      color: var(--fa-text-muted);
      text-transform: uppercase;
    }

    .fa-program-coverage {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 12px;
      padding: 10px;
      background: var(--fa-surface-secondary);
      border-radius: var(--fa-radius-sm);
    }

    .fa-program-coverage-icon {
      color: var(--fa-primary);
      font-size: 1.1rem;
    }

    .fa-program-coverage-text {
      font-size: 0.8rem;
      color: var(--fa-text-secondary);
    }

    .fa-program-sponsor {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 12px;
      padding: 8px 12px;
      background: var(--fa-warning-soft);
      border-radius: var(--fa-radius-sm);
      font-size: 0.8rem;
      color: var(--fa-warning);
    }

    .fa-program-actions {
      display: flex;
      gap: 8px;
      margin-top: 16px;
    }

    .fa-program-action {
      flex: 1;
      padding: 8px;
      text-align: center;
      font-size: 0.8rem;
      font-weight: 500;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
      background: var(--fa-surface);
      color: var(--fa-text-secondary);
      cursor: pointer;
      transition: var(--fa-transition);
      text-decoration: none;
    }

    .fa-program-action:hover {
      background: var(--fa-primary-soft);
      border-color: var(--fa-primary);
      color: var(--fa-primary);
    }

    /* Card wrapper */
    .fa-card {
      background: var(--fa-surface);
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-lg);
      overflow: hidden;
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

    /* Filter Bar */
    .fa-filter-bar {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 16px 24px;
      background: var(--fa-surface);
      border-bottom: 1px solid var(--fa-border-light);
    }

    .fa-filter-bar input, .fa-filter-bar select {
      padding: 8px 14px;
      font-size: 0.875rem;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
      background: var(--fa-surface);
    }

    .fa-filter-bar input:focus, .fa-filter-bar select:focus {
      outline: none;
      border-color: var(--fa-primary);
    }

    /* Empty State */
    .fa-empty-state {
      text-align: center;
      padding: 80px 20px;
    }

    .fa-empty-icon {
      width: 80px;
      height: 80px;
      margin: 0 auto 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--fa-surface-tertiary);
      border-radius: 50%;
      font-size: 2rem;
      color: var(--fa-text-muted);
    }

    .fa-empty-title {
      font-size: 1.125rem;
      font-weight: 600;
      color: var(--fa-text-primary);
      margin: 0 0 8px 0;
    }

    .fa-empty-text {
      font-size: 0.875rem;
      color: var(--fa-text-muted);
      margin: 0 0 20px 0;
    }

    /* Modal */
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

    .fa-form-label.required::after {
      content: '*';
      color: var(--fa-danger);
      margin-left: 4px;
    }

    .fa-form-input, .fa-form-select, .fa-form-textarea {
      width: 100%;
      padding: 10px 14px;
      font-size: 0.875rem;
      border: 1px solid var(--fa-border);
      border-radius: var(--fa-radius-sm);
      background: var(--fa-surface);
      transition: var(--fa-transition);
    }

    .fa-form-input:focus, .fa-form-select:focus, .fa-form-textarea:focus {
      outline: none;
      border-color: var(--fa-primary);
      box-shadow: 0 0 0 3px var(--fa-primary-glow);
    }

    .fa-form-row {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }

    @media (max-width: 576px) {
      .fa-form-row {
        grid-template-columns: 1fr;
      }
    }

    .fa-form-help {
      font-size: 0.75rem;
      color: var(--fa-text-muted);
      margin-top: 6px;
    }

    /* Kit bridge: inside the SP kit the --fa-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --fa-border: var(--tk-border);
      --fa-border-light: var(--tk-border);
      --fa-danger: var(--tk-bad);
      --fa-danger-soft: var(--tk-bad-soft);
      --fa-primary: var(--tk-primary);
      --fa-primary-glow: var(--tk-primary-soft);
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
      --fa-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
    }
    .sp-page.fa-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .fa-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }


    /* Program modal (create + edit) */
    .fa-pm-section { border: 0; margin: 0 0 20px; padding: 0 0 20px; border-bottom: 1px solid var(--fa-border); min-width: 0; }
    .fa-pm-section:last-child { border-bottom: 0; margin-bottom: 0; padding-bottom: 0; }
    .fa-pm-section legend { float: none; width: auto; font-size: .75rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--fa-text-muted); margin: 0 0 12px; padding: 0; }
    .fa-pm-code { text-transform: uppercase; font-variant-numeric: tabular-nums; letter-spacing: .03em; }
    .fa-pm-errors { border: 1px solid var(--fa-danger); background: var(--fa-danger-soft); color: var(--fa-text-primary); border-radius: var(--fa-radius-md, 10px); padding: 12px 16px; margin-bottom: 20px; font-size: .875rem; }
    .fa-pm-errors ul { margin: 6px 0 0; padding-left: 18px; }
    .fa-pm-note, .fa-pm-lock { display: flex; gap: 10px; align-items: flex-start; border-radius: var(--fa-radius-md, 10px); padding: 10px 14px; font-size: .8125rem; line-height: 1.5; margin-bottom: 20px; }
    .fa-pm-note { background: var(--fa-primary-soft); color: var(--fa-text-primary); }
    .fa-pm-lock { background: var(--fa-warning-soft); color: var(--fa-text-primary); margin: 4px 0 0; }
    .fa-pm-note i, .fa-pm-lock i { font-size: 1.05rem; margin-top: 1px; flex-shrink: 0; }
    .fa-pm-note[hidden], .fa-pm-lock[hidden], [data-pm-scope][hidden], [data-pm-components][hidden],
    /* The form wraps body + footer; let the body scroll inside the dialog. */
    #programModal .modal-content > form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; overflow: hidden; }
    [data-pm-renewal][hidden], [data-pm-active][hidden], [data-pm-value-group][hidden], [data-pm-sponsor-row][hidden] { display: none !important; }
    .fa-pm-affix { display: flex; align-items: stretch; }
    .fa-pm-affix .fa-form-input { flex: 1; min-width: 0; }
    .fa-pm-prefix, .fa-pm-suffix { display: flex; align-items: center; padding: 0 12px; font-size: .8125rem; color: var(--fa-text-muted); background: var(--fa-surface-secondary); border: 1px solid var(--fa-border); }
    .fa-pm-prefix { border-right: 0; border-radius: 8px 0 0 8px; }
    .fa-pm-suffix { border-left: 0; border-radius: 0 8px 8px 0; }
    .fa-pm-prefix[hidden], .fa-pm-suffix[hidden] { display: none; }
    .fa-pm-affix:has(.fa-pm-prefix:not([hidden])) .fa-form-input { border-top-left-radius: 0; border-bottom-left-radius: 0; }
    .fa-pm-affix:has(.fa-pm-suffix:not([hidden])) .fa-form-input { border-top-right-radius: 0; border-bottom-right-radius: 0; }
    .fa-pm-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .fa-pm-chip { position: relative; cursor: pointer; margin: 0; }
    .fa-pm-chip input { position: absolute; opacity: 0; inset: 0; cursor: pointer; }
    .fa-pm-chip span { display: inline-block; padding: 6px 12px; border: 1px solid var(--fa-border); border-radius: 999px; font-size: .8125rem; color: var(--fa-text-secondary); background: var(--fa-surface); transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease; }
    .fa-pm-chip input:checked + span { background: var(--fa-primary-soft); border-color: var(--fa-primary); color: var(--fa-text-primary); font-weight: 500; }
    .fa-pm-chip input:focus-visible + span { outline: 2px solid var(--fa-primary); outline-offset: 2px; }
    .fa-pm-segment { display: inline-flex; flex-wrap: wrap; border: 1px solid var(--fa-border); border-radius: 10px; padding: 3px; gap: 3px; background: var(--fa-surface-secondary); }
    .fa-pm-segment label { position: relative; margin: 0; cursor: pointer; }
    .fa-pm-segment input { position: absolute; opacity: 0; inset: 0; cursor: pointer; }
    .fa-pm-segment span { display: block; padding: 6px 14px; border-radius: 7px; font-size: .8125rem; color: var(--fa-text-secondary); transition: background-color 150ms ease, color 150ms ease; }
    .fa-pm-segment input:checked + span { background: var(--fa-surface); color: var(--fa-text-primary); font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
    .fa-pm-segment input:focus-visible + span { outline: 2px solid var(--fa-primary); outline-offset: 1px; }
    .fa-pm-hint { margin: 4px 0 0; font-size: .8125rem; color: var(--fa-text-secondary); font-variant-numeric: tabular-nums; min-height: 1.2em; }
    .fa-pm-hint strong { color: var(--fa-text-primary); }
    .fa-pm-toggles { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 4px; }
    @media (max-width: 576px) { .fa-pm-toggles { grid-template-columns: 1fr; } }
    .fa-pm-toggle { display: flex; gap: 10px; align-items: flex-start; border: 1px solid var(--fa-border); border-radius: 10px; padding: 10px 12px; margin: 0; cursor: pointer; background: var(--fa-surface); }
    .fa-pm-toggle input[type="checkbox"] { margin-top: 3px; accent-color: var(--fa-primary); width: 16px; height: 16px; flex-shrink: 0; }
    .fa-pm-toggle strong { display: block; font-size: .8125rem; color: var(--fa-text-primary); }
    .fa-pm-toggle small { display: block; font-size: .75rem; color: var(--fa-text-muted); line-height: 1.4; }
    .fa-pm-toggle.is-disabled { opacity: .55; cursor: not-allowed; }
    [data-pm-renewal] { margin-top: 14px; }
    .fa-modal .modal-footer .fa-pm-delete { margin-right: auto; color: var(--fa-danger); }
    .fa-modal .modal-footer .fa-pm-delete[hidden] { display: none; }
    .fa-program-action.js-delete-program { color: var(--fa-danger); flex: 0 0 auto; }
    .fa-pm-intro { margin: -4px 0 14px; font-size: .8125rem; color: var(--fa-text-secondary); line-height: 1.5; }
    .fa-program-rules { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; align-items: center; }
    .fa-program-rules-label { font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; color: var(--fa-text-muted); margin-right: 2px; }
    .fa-program-rule { display: inline-block; padding: 3px 9px; border-radius: 999px; border: 1px solid var(--fa-border); background: var(--fa-surface); font-size: .75rem; color: var(--fa-text-secondary); font-variant-numeric: tabular-nums; }
    /* Who-qualifies modal */
    .fa-q-facts { display: flex; flex-wrap: wrap; gap: 8px 20px; font-size: .8125rem; color: var(--fa-text-secondary); margin-bottom: 14px; font-variant-numeric: tabular-nums; }
    .fa-q-facts strong { color: var(--fa-text-primary); }
    .fa-q-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 8px 12px; border: 1px solid var(--fa-border); border-radius: 10px 10px 0 0; background: var(--fa-surface-secondary); font-size: .8125rem; }
    .fa-q-bar label { display: flex; align-items: center; gap: 8px; margin: 0; cursor: pointer; font-weight: 500; color: var(--fa-text-primary); }
    .fa-q-bar input[type=search] { margin-left: auto; max-width: 220px; padding: 5px 10px; font-size: .8125rem; }
    .fa-q-list { list-style: none; margin: 0; padding: 0; border: 1px solid var(--fa-border); border-top: 0; border-radius: 0 0 10px 10px; max-height: 46vh; overflow-y: auto; }
    .fa-q-list li + li { border-top: 1px solid var(--fa-border); }
    .fa-q-list label { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 4px 12px; align-items: center; padding: 9px 12px; margin: 0; cursor: pointer; }
    .fa-q-list label:hover { background: var(--fa-surface-secondary); }
    .fa-q-list input, .fa-q-bar input[type=checkbox] { accent-color: var(--fa-primary); width: 16px; height: 16px; }
    .fa-q-name { font-size: .875rem; color: var(--fa-text-primary); font-weight: 500; overflow-wrap: anywhere; }
    .fa-q-meta { display: block; font-size: .75rem; color: var(--fa-text-muted); font-weight: 400; }
    .fa-q-bal { font-size: .8125rem; color: var(--fa-text-secondary); font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
    .fa-q-state { padding: 32px 16px; text-align: center; color: var(--fa-text-secondary); font-size: .875rem; }
    .fa-q-state i { display: block; font-size: 1.75rem; color: var(--fa-text-muted); margin-bottom: 8px; }
    .fa-q-note { font-size: .8125rem; color: var(--fa-text-secondary); margin: 10px 0 0; }
    .fa-q-note.is-warn { color: var(--fa-warning); }
    .fa-program-actions { flex-wrap: wrap; }
    .fa-program-action.js-qualify-program { flex-basis: 100%; }
    .fa-guide-close { background: none; border: none; color: var(--fa-text-muted); cursor: pointer; padding: 4px; }
  </style>
@endsection

@section('content')
<div class="sp-page fa-hub">
  <x-sp.page-header eyebrow="Financial aid" title="Financial Aid Programs" lede="Manage scholarship, bursary, and discount templates">
    <x-slot:actions>
        <a href="{{ route('financial-aid.sponsors.index') }}" class="sp-button sp-quiet">
        <i class="bx bx-donate-heart"></i> Sponsors
        </a>
        <button type="button" class="sp-button sp-go js-new-program">
        <i class="bx bx-plus"></i> Create Program
        </button>
    </x-slot:actions>
  </x-sp.page-header>
  <!-- Navigation Tabs -->
  <div class="fa-nav-tabs">
    <a href="{{ route('financial-aid.sponsors.index') }}" class="fa-nav-tab">
      <i class="bx bx-donate-heart"></i> Sponsors
    </a>
    <a href="{{ route('financial-aid.programs.index') }}" class="fa-nav-tab active">
      <i class="bx bx-folder"></i> Programs
    </a>
    <a href="{{ route('financial-aid.awards.index') }}" class="fa-nav-tab">
      <i class="bx bx-medal"></i> Awards
    </a>
    <a href="{{ route('financial-aid.reports.sponsor-utilization') }}" class="fa-nav-tab">
      <i class="bx bx-bar-chart-alt-2"></i> Reports
    </a>
  </div>

  <!-- How It Works Guide -->
  <div class="fa-card"
       style="border-radius: 0; border-bottom: none; background: linear-gradient(135deg, rgba(8, 145, 178, 0.05) 0%, rgba(139, 92, 246, 0.05) 100%);">
    <div style="padding: 20px 24px;">
      <div style="display: flex; align-items: flex-start; gap: 16px;">
        <div
          style="width: 40px; height: 40px; background: var(--fa-primary-soft); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
          <i class="bx bx-info-circle" style="font-size: 1.3rem; color: var(--fa-primary);"></i>
        </div>
        <div style="flex: 1;">
          <h4 style="margin: 0 0 8px 0; font-size: 1rem; font-weight: 600; color: var(--fa-text-primary);">
            How Financial Aid Works
          </h4>
          <div style="font-size: 0.875rem; color: var(--fa-text-secondary); line-height: 1.7;">
            <p style="margin: 0 0 12px 0;">
              <strong>Programs</strong> are reusable templates (e.g., "Academic Excellence Scholarship") that define the
              type of aid and coverage amount.
              <strong>Awards</strong> link a program to a specific student. <strong>Disbursements</strong> apply the aid
              as credits to the student's account.
            </p>
            <div
              style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 16px;">
              <div style="display: flex; gap: 10px; align-items: flex-start;">
                <span
                  style="width: 24px; height: 24px; background: var(--fa-purple-soft); color: var(--fa-purple); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 600; flex-shrink: 0;">1</span>
                <div>
                  <div style="font-weight: 600; color: var(--fa-text-primary); font-size: 0.8125rem;">Create Program
                  </div>
                  <div style="font-size: 0.75rem; color: var(--fa-text-muted);">Define aid type & coverage</div>
                </div>
              </div>
              <div style="display: flex; gap: 10px; align-items: flex-start;">
                <span
                  style="width: 24px; height: 24px; background: var(--fa-info-soft); color: var(--fa-info); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 600; flex-shrink: 0;">2</span>
                <div>
                  <div style="font-weight: 600; color: var(--fa-text-primary); font-size: 0.8125rem;">Award Student
                  </div>
                  <div style="font-size: 0.75rem; color: var(--fa-text-muted);">Approve & activate the award</div>
                </div>
              </div>
              <div style="display: flex; gap: 10px; align-items: flex-start;">
                <span
                  style="width: 24px; height: 24px; background: var(--fa-success-soft); color: var(--fa-success); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 600; flex-shrink: 0;">3</span>
                <div>
                  <div style="font-weight: 600; color: var(--fa-text-primary); font-size: 0.8125rem;">Auto/Manual
                    Disburse
                  </div>
                  <div style="font-size: 0.75rem; color: var(--fa-text-muted);">Credits student account</div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <button type="button" class="fa-guide-close" data-guide-close aria-label="Hide this guide">
          <i class="bx bx-x" style="font-size: 1.25rem;"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- Programs Card -->
  <div class="fa-card" style="border-top-left-radius: 0; border-top-right-radius: 0;">
    <div class="fa-filter-bar">
      <input type="text" id="programSearch" placeholder="Search programs..." style="width: 250px;">
      <select id="typeFilter">
        <option value="">All Types</option>
        @foreach($typeOptions as $value => $label)
          <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
      </select>
      <select id="statusFilter">
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>

    @if($programs->isEmpty())
      <div class="fa-empty-state">
        <div class="fa-empty-icon">
          <i class="bx bx-folder-open"></i>
        </div>
        <h3 class="fa-empty-title">No Programs Yet</h3>
        <p class="fa-empty-text">Create your first financial aid program to start awarding students.</p>
        <button type="button" class="sp-button sp-go js-new-program">
          <i class="bx bx-plus"></i> Create Program
        </button>
      </div>
    @else
      <div class="fa-programs-grid">
        @foreach($programs as $program)
          <div class="fa-program-card {{ $program->is_active ? '' : 'inactive' }}"
               data-type="{{ $program->type }}"
               data-status="{{ $program->is_active ? 'active' : 'inactive' }}"
               data-name="{{ strtolower($program->name) }}">
            <span class="fa-program-badge {{ $program->is_active ? 'active' : 'inactive' }}">
              {{ $program->is_active ? 'Active' : 'Inactive' }}
            </span>

            <div class="fa-program-header">
              <div class="fa-program-icon {{ $program->type }}">
                <i class="bx {{ $program->type_icon }}"></i>
              </div>
            </div>

            <h3 class="fa-program-title">{{ $program->name }}</h3>
            @if($program->code)
              <div class="fa-program-code">{{ $program->code }}</div>
            @endif

            <span class="fa-program-type {{ $program->type }}">{{ $program->type_label }}</span>

            @if($program->description)
              <p class="fa-program-description">{{ $program->description }}</p>
            @endif

            <div class="fa-program-coverage">
              <i class="bx bx-purchase-tag fa-program-coverage-icon"></i>
              <span class="fa-program-coverage-text">{{ $program->coverage_description }}</span>
            </div>

            @if($program->sponsor)
              <div class="fa-program-sponsor">
                <i class="bx bx-building-house"></i>
                <span>Funded by {{ $program->sponsor->name }}</span>
              </div>
            @endif

            @php $rules = $eligibilitySummaries[$program->id] ?? []; @endphp
            <div class="fa-program-rules">
              <span class="fa-program-rules-label">For</span>
              @forelse($rules as $rule)
                <span class="fa-program-rule">{{ $rule }}</span>
              @empty
                <span class="fa-program-rule">Any student</span>
              @endforelse
            </div>

            <div class="fa-program-stats">
              <div class="fa-program-stat">
                <div class="fa-program-stat-value">{{ $program->awards_count ?? 0 }}</div>
                <div class="fa-program-stat-label">Total Awards</div>
              </div>
              <div class="fa-program-stat">
                <div class="fa-program-stat-value">{{ $program->active_awards_count ?? 0 }}</div>
                <div class="fa-program-stat-label">Active</div>
              </div>
            </div>

            <div class="fa-program-actions">
              <a href="{{ route('financial-aid.awards.create', ['program_id' => $program->id]) }}"
                 class="fa-program-action">
                <i class="bx bx-plus"></i> Award
              </a>
              <button type="button" class="fa-program-action js-qualify-program" data-id="{{ $program->id }}"
                      data-url="{{ route('financial-aid.programs.qualifying', $program->id) }}"
                      data-award-url="{{ route('financial-aid.programs.bulk-award', $program->id) }}">
                <i class="bx bx-group"></i> Who qualifies
              </button>
              <button type="button" class="fa-program-action js-edit-program" data-id="{{ $program->id }}">
                <i class="bx bx-edit"></i> Edit
              </button>
              @if($program->awards_count === 0)
                <button type="button" class="fa-program-action js-delete-program" data-id="{{ $program->id }}" aria-label="Delete {{ $program->name }}">
                  <i class="bx bx-trash"></i>
                </button>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <!-- Program Modal (create + edit) -->
  <div class="modal fade sp-dialog fa-modal" id="programModal" tabindex="-1" aria-labelledby="programModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="programModalTitle">
            <i class="bx bx-plus-circle"></i> <span data-pm-title>Create Financial Aid Program</span>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('financial-aid.programs.store') }}" method="POST" id="programForm" novalidate
              data-store-url="{{ route('financial-aid.programs.store') }}">
          @csrf
          <input type="hidden" name="_method" value="PUT" disabled data-pm-method>
          <input type="hidden" name="_pm_mode" value="create" data-pm-mode>
          <input type="hidden" name="_pm_id" value="" data-pm-id>
          <div data-pm-locked-hidden></div>

          <div class="modal-body">
            @if($errors->any())
              <div class="fa-pm-errors" role="alert">
                <strong>Please fix the following:</strong>
                <ul>
                  @foreach($errors->all() as $msg)
                    <li>{{ $msg }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <div class="fa-pm-note" data-pm-edit-note hidden>
              <i class="bx bx-info-circle" aria-hidden="true"></i>
              <span data-pm-edit-note-text></span>
            </div>

            <fieldset class="fa-pm-section">
              <legend>1. Name it</legend>
              <div class="fa-form-row">
                <div class="fa-form-group">
                  <label class="fa-form-label required" for="pmName">Program name</label>
                  <input type="text" name="name" id="pmName" class="fa-form-input" required maxlength="255"
                         placeholder="e.g. Academic Excellence Scholarship">
                </div>
                <div class="fa-form-group">
                  <label class="fa-form-label" for="pmCode">Code</label>
                  <input type="text" name="code" id="pmCode" class="fa-form-input fa-pm-code" maxlength="50"
                         placeholder="e.g. ACAD-EXCEL" autocomplete="off">
                  <div class="fa-form-help">Optional short tag. Saved in capitals; must be unique.</div>
                </div>
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label" for="pmDescription">Description</label>
                <textarea name="description" id="pmDescription" class="fa-form-textarea" rows="2" maxlength="2000"
                          placeholder="Who it's for and why"></textarea>
              </div>
            </fieldset>

            <fieldset class="fa-pm-section">
              <legend>2. Who gives it</legend>
              <div class="fa-form-row">
                <div class="fa-form-group">
                  <label class="fa-form-label required" for="pmType">Program type</label>
                  <select name="type" id="pmType" class="fa-form-select" required>
                    @foreach($typeOptions as $value => $label)
                      <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="fa-form-group">
                  <label class="fa-form-label required" for="pmSource">Funded by</label>
                  <select name="source_type" id="pmSource" class="fa-form-select" required>
                    @foreach($sourceTypeOptions as $value => $label)
                      <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                  </select>
                  <div class="fa-form-help" data-pm-source-help>Discounts and waivers always come from the school.</div>
                </div>
              </div>
              <div class="fa-form-row" data-pm-sponsor-row>
                <div class="fa-form-group">
                  <label class="fa-form-label" for="pmSponsor">Sponsor</label>
                  <select name="sponsor_id" id="pmSponsor" class="fa-form-select">
                    <option value="">Not on the list</option>
                    @foreach($sponsors as $sp)
                      <option value="{{ $sp->id }}" data-committed="{{ (float) $sp->total_committed }}">{{ $sp->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="fa-form-group" data-pm-sponsor-name>
                  <label class="fa-form-label" for="pmSponsorName">Sponsor name</label>
                  <input type="text" name="sponsor_name" id="pmSponsorName" class="fa-form-input" maxlength="255"
                         placeholder="e.g. Rotary Club Kampala">
                  <div class="fa-form-help">Only needed when the sponsor isn't on the list.</div>
                </div>
              </div>
              <div class="fa-pm-lock" data-pm-lock hidden>
                <i class="bx bx-lock-alt" aria-hidden="true"></i>
                Type and sponsor are locked because aid has already been paid out under this program.
              </div>
            </fieldset>

            <fieldset class="fa-pm-section">
              <legend>3. What it covers</legend>
              <div class="fa-form-row">
                <div class="fa-form-group">
                  <label class="fa-form-label required" for="pmCoverage">Coverage</label>
                  <select name="coverage_type" id="pmCoverage" class="fa-form-select" required>
                    @foreach($coverageTypeOptions as $value => $label)
                      <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="fa-form-group" data-pm-value-group>
                  <label class="fa-form-label required" for="pmValue" data-pm-value-label>Percentage of fees</label>
                  <div class="fa-pm-affix">
                    <span class="fa-pm-prefix" data-pm-prefix hidden>UGX</span>
                    <input type="number" name="coverage_value" id="pmValue" class="fa-form-input" step="0.01" min="0"
                           inputmode="decimal">
                    <span class="fa-pm-suffix" data-pm-suffix>%</span>
                  </div>
                  <div class="fa-form-help" data-pm-value-help>Between 1 and 100.</div>
                </div>
              </div>

              <div class="fa-form-group" data-pm-components hidden>
                <span class="fa-form-label required" id="pmComponentsLabel">Fee components covered</span>
                <div class="fa-pm-chips" role="group" aria-labelledby="pmComponentsLabel">
                  @foreach($componentOptions as $value => $label)
                    <label class="fa-pm-chip">
                      <input type="checkbox" name="covered_components[]" value="{{ $value }}">
                      <span>{{ $label }}</span>
                    </label>
                  @endforeach
                </div>
              </div>

              <p class="fa-pm-hint" data-pm-hint aria-live="polite"></p>
            </fieldset>

            <fieldset class="fa-pm-section">
              <legend>4. Limits</legend>
              <div class="fa-form-row">
                <div class="fa-form-group">
                  <label class="fa-form-label" for="pmMax">Maximum recipients</label>
                  <input type="number" name="max_recipients" id="pmMax" class="fa-form-input" min="1" step="1"
                         placeholder="No limit">
                  <div class="fa-form-help">Pending, approved and active awards all take a place.</div>
                </div>
                <div class="fa-form-group">
                  <label class="fa-form-label" for="pmBudget">Total budget (UGX)</label>
                  <input type="number" name="budget_amount" id="pmBudget" class="fa-form-input" min="1" step="1"
                         placeholder="No limit">
                  <div class="fa-form-help" data-pm-budget-help>Payouts stop once this is used up.</div>
                </div>
              </div>

              <div class="fa-form-group">
                <span class="fa-form-label" id="pmScopeLabel">When it runs</span>
                <div class="fa-pm-segment" role="radiogroup" aria-labelledby="pmScopeLabel">
                  <label><input type="radio" name="term_scope" value="ongoing" checked> <span>Ongoing</span></label>
                  <label><input type="radio" name="term_scope" value="year"> <span>One academic year</span></label>
                  <label><input type="radio" name="term_scope" value="terms"> <span>Chosen terms</span></label>
                </div>
              </div>
              <div class="fa-form-group" data-pm-scope="year" hidden>
                <label class="fa-form-label" for="pmYear">Academic year</label>
                <select name="academic_year" id="pmYear" class="fa-form-select">
                  @foreach($academicYears as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                  @endforeach
                </select>
              </div>
              <div class="fa-form-group" data-pm-scope="terms" hidden>
                <span class="fa-form-label" id="pmTermsLabel">Terms</span>
                <div class="fa-pm-chips" role="group" aria-labelledby="pmTermsLabel">
                  @foreach($terms as $t)
                    <label class="fa-pm-chip">
                      <input type="checkbox" name="applicable_terms[]" value="{{ $t->id }}">
                      <span>{{ $termLabels[$t->id] ?? ('Term #' . $t->id) }}</span>
                    </label>
                  @endforeach
                </div>
              </div>
            </fieldset>

            <fieldset class="fa-pm-section">
              <legend>5. Who can get it</legend>
              <p class="fa-pm-intro">Leave a rule empty to allow everyone. Students who don't meet every rule can't be given this award, and are checked again before each renewal.</p>
              <div class="fa-form-group">
                <span class="fa-form-label" id="pmLevelsLabel">Classes</span>
                @if(count($levelOptions))
                  <div class="fa-pm-chips" role="group" aria-labelledby="pmLevelsLabel">
                    @foreach($levelOptions as $lvl => $lvlName)
                      <label class="fa-pm-chip">
                        <input type="checkbox" name="eligibility_criteria[levels][]" value="{{ $lvl }}">
                        <span>{{ $lvlName }}</span>
                      </label>
                    @endforeach
                  </div>
                  <div class="fa-form-help">None ticked means every class.</div>
                @else
                  <div class="fa-form-help">No active classes yet, so every class qualifies.</div>
                @endif
              </div>
              <div class="fa-form-row">
                <div class="fa-form-group">
                  <span class="fa-form-label" id="pmGenderLabel">Gender</span>
                  <div class="fa-pm-segment" role="radiogroup" aria-labelledby="pmGenderLabel">
                    <label><input type="radio" name="eligibility_criteria[gender]" value="" checked> <span>Anyone</span></label>
                    @foreach($genderOptions as $gv => $gl)
                      <label><input type="radio" name="eligibility_criteria[gender]" value="{{ $gv }}"> <span>{{ $gl }}</span></label>
                    @endforeach
                  </div>
                </div>
                <div class="fa-form-group">
                  <span class="fa-form-label" id="pmSectionLabel">Section</span>
                  <div class="fa-pm-chips" role="group" aria-labelledby="pmSectionLabel">
                    @foreach($sectionOptions as $sv => $sl)
                      <label class="fa-pm-chip">
                        <input type="checkbox" name="eligibility_criteria[sections][]" value="{{ $sv }}">
                        <span>{{ $sl }}</span>
                      </label>
                    @endforeach
                  </div>
                  <div class="fa-form-help">None ticked means day and boarding.</div>
                </div>
              </div>
              <div class="fa-form-group">
                <label class="fa-form-label" for="pmMinBalance">Owes at least</label>
                <div class="fa-pm-affix">
                  <span class="fa-pm-prefix">UGX</span>
                  <input type="number" name="eligibility_criteria[min_balance]" id="pmMinBalance" class="fa-form-input" min="0" step="1" placeholder="Any balance">
                </div>
                <div class="fa-form-help">Uses the student's current fees balance. Once aid starts, the balance falls, so a student can fail this rule at renewal because the aid worked.</div>
              </div>
            </fieldset>

            <fieldset class="fa-pm-section">
              <legend>6. How it behaves</legend>
              <div class="fa-pm-toggles">
                <label class="fa-pm-toggle">
                  <input type="hidden" name="auto_apply" value="0">
                  <input type="checkbox" name="auto_apply" value="1">
                  <span><strong>Auto-apply</strong><small>Take it off the bill each time term fees are charged.</small></span>
                </label>
                <label class="fa-pm-toggle">
                  <input type="hidden" name="requires_approval" value="0">
                  <input type="checkbox" name="requires_approval" value="1" checked>
                  <span><strong>Needs approval</strong><small>New awards start as Pending until someone approves them.</small></span>
                </label>
                <label class="fa-pm-toggle">
                  <input type="hidden" name="renewable" value="0">
                  <input type="checkbox" name="renewable" value="1">
                  <span><strong>Renewable</strong><small>Can carry on into later terms.</small></span>
                </label>
                <label class="fa-pm-toggle" data-pm-autorenew>
                  <input type="hidden" name="auto_renew" value="0">
                  <input type="checkbox" name="auto_renew" value="1">
                  <span><strong>Auto-renew</strong><small>Renew without asking when the criteria below are met.</small></span>
                </label>
                <label class="fa-pm-toggle" data-pm-active hidden>
                  <input type="hidden" name="is_active" value="0">
                  <input type="checkbox" name="is_active" value="1" checked>
                  <span><strong>Active</strong><small>Untick to stop new awards. Existing awards carry on.</small></span>
                </label>
              </div>

              <div class="fa-form-row" data-pm-renewal hidden>
                <div class="fa-form-group">
                  <label class="fa-form-label" for="pmMinAvg">Renew if average is at least</label>
                  <div class="fa-pm-affix">
                    <input type="number" name="renewal_criteria[min_average]" id="pmMinAvg" class="fa-form-input" min="0" max="100" step="0.1" placeholder="Any">
                    <span class="fa-pm-suffix">%</span>
                  </div>
                </div>
                <div class="fa-form-group">
                  <label class="fa-form-label" for="pmMinAtt">and attendance is at least</label>
                  <div class="fa-pm-affix">
                    <input type="number" name="renewal_criteria[min_attendance]" id="pmMinAtt" class="fa-form-input" min="0" max="100" step="0.1" placeholder="Any">
                    <span class="fa-pm-suffix">%</span>
                  </div>
                </div>
              </div>
            </fieldset>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet fa-pm-delete" data-pm-delete hidden>
              <i class="bx bx-trash"></i> Delete program
            </button>
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go">
              <i class="bx bx-check"></i> <span data-pm-submit>Create Program</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Who qualifies -->
  <div class="modal fade sp-dialog fa-modal" id="qualifyModal" tabindex="-1" aria-labelledby="qualifyModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <form method="POST" id="qualifyForm" style="display:flex;flex-direction:column;flex:1 1 auto;min-height:0;overflow:hidden">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title" id="qualifyModalTitle">
              <i class="bx bx-group"></i> <span data-q-title>Who qualifies</span>
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="fa-q-facts" data-q-facts></div>
            <div data-q-body>
              <div class="fa-q-state"><i class="bx bx-loader-alt bx-spin"></i> Finding students…</div>
            </div>
            <p class="fa-q-note" data-q-note hidden></p>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="sp-button sp-go" data-q-submit disabled>
              <i class="bx bx-medal"></i> <span data-q-submit-text>Award ticked students</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <form method="POST" id="programDeleteForm" hidden>
    @csrf
    @method('DELETE')
  </form>
</div>
@endsection

@section('page-script')
  <script>
  (function () {
    // Filters
    const search = document.getElementById('programSearch');
    const typeF = document.getElementById('typeFilter');
    const statusF = document.getElementById('statusFilter');
    function filterPrograms() {
      const q = (search?.value || '').toLowerCase();
      const t = typeF?.value || '';
      const s = statusF?.value || '';
      document.querySelectorAll('.fa-program-card').forEach(card => {
        const ok = (!q || (card.dataset.name || '').includes(q))
          && (!t || card.dataset.type === t)
          && (!s || card.dataset.status === s);
        card.style.display = ok ? '' : 'none';
      });
    }
    search?.addEventListener('input', filterPrograms);
    typeF?.addEventListener('change', filterPrograms);
    statusF?.addEventListener('change', filterPrograms);

    document.querySelector('[data-guide-close]')?.addEventListener('click', function () {
      this.closest('.fa-card').style.display = 'none';
    });

    // Program modal
    const PROGRAMS = @json($programsEdit);
    const OLD = @json(collect(session()->getOldInput())->except(['_token'])->all());
    const FEE_BASE = @json($feeEstimateBase);
    const HAS_ERRORS = @json($errors->any());

    const modalEl = document.getElementById('programModal');
    const form = document.getElementById('programForm');
    if (!modalEl || !form) return;
    const $ = sel => form.querySelector(sel);
    const field = name => form.elements.namedItem(name);
    const fmt = n => 'UGX ' + Math.round(n).toLocaleString('en-US');

    const typeSel = $('#pmType'), sourceSel = $('#pmSource'), sponsorSel = $('#pmSponsor');
    const coverageSel = $('#pmCoverage'), valueInput = $('#pmValue');
    const renewBox = form.querySelector('input[type=checkbox][name=renewable]');
    const autoRenewBox = form.querySelector('input[type=checkbox][name=auto_renew]');
    const lockedHidden = $('[data-pm-locked-hidden]');

    function setChecked(name, on) {
      const box = form.querySelector('input[type=checkbox][name="' + name + '"]');
      if (box) box.checked = !!on;
    }
    function setMulti(name, values) {
      const set = new Set((values || []).map(String));
      form.querySelectorAll('input[name="' + name + '[]"]').forEach(b => { b.checked = set.has(b.value); });
    }
    function scopeOf(d) {
      if (d.term_scope) return d.term_scope;
      if (Array.isArray(d.applicable_terms) && d.applicable_terms.length) return 'terms';
      if (d.academic_year) return 'year';
      return 'ongoing';
    }
    const truthy = v => v === true || v === 1 || v === '1';

    function fillForm(d, mode) {
      const editing = mode === 'edit';
      form.reset();
      field('name').value = d.name || '';
      field('code').value = d.code || '';
      field('description').value = d.description || '';
      typeSel.value = d.type || typeSel.options[0].value;
      sourceSel.value = d.source_type || 'school';
      sponsorSel.value = d.sponsor_id ? String(d.sponsor_id) : '';
      field('sponsor_name').value = d.sponsor_name || '';
      coverageSel.value = d.coverage_type || 'percentage';
      valueInput.value = (d.coverage_value ?? '') === null ? '' : (d.coverage_value ?? '');
      setMulti('covered_components', d.covered_components);
      field('max_recipients').value = d.max_recipients ?? '';
      field('budget_amount').value = d.budget_amount ?? '';
      const scope = scopeOf(d);
      form.querySelectorAll('input[name=term_scope]').forEach(r => { r.checked = r.value === scope; });
      if (d.academic_year) field('academic_year').value = d.academic_year;
      setMulti('applicable_terms', d.applicable_terms);
      setChecked('auto_apply', truthy(d.auto_apply));
      setChecked('requires_approval', d.requires_approval === undefined ? true : truthy(d.requires_approval));
      setChecked('renewable', truthy(d.renewable));
      setChecked('auto_renew', truthy(d.auto_renew));
      setChecked('is_active', d.is_active === undefined ? true : truthy(d.is_active));
      const rc = d.renewal_criteria || {};
      field('renewal_criteria[min_average]').value = rc.min_average ?? '';
      field('renewal_criteria[min_attendance]').value = rc.min_attendance ?? '';
      const ec = d.eligibility_criteria || {};
      setMulti('eligibility_criteria[levels]', ec.levels);
      setMulti('eligibility_criteria[sections]', ec.sections);
      const g = ec.gender || '';
      form.querySelectorAll('input[name="eligibility_criteria[gender]"]').forEach(r => { r.checked = r.value === g; });
      field('eligibility_criteria[min_balance]').value = ec.min_balance ?? '';

      // Mode
      const prog = editing ? PROGRAMS[d.id] : null;
      form.action = editing && prog ? prog.update_url : form.dataset.storeUrl;
      $('[data-pm-method]').disabled = !editing;
      $('[data-pm-mode]').value = editing ? 'edit' : 'create';
      $('[data-pm-id]').value = editing ? d.id : '';
      modalEl.querySelector('[data-pm-title]').textContent = editing ? 'Edit ' + (prog?.name || 'program') : 'Create Financial Aid Program';
      modalEl.querySelector('[data-pm-submit]').textContent = editing ? 'Save Changes' : 'Create Program';
      $('[data-pm-active]').hidden = !editing;

      const note = $('[data-pm-edit-note]');
      const n = prog ? Number(prog.awards_count || 0) : 0;
      note.hidden = !(editing && n > 0);
      if (editing && n > 0) {
        $('[data-pm-edit-note-text]').textContent = 'Changes apply to new awards only. The ' + n + ' existing award'
          + (n === 1 ? '' : 's') + ' keep the coverage they were given.';
      }

      // Lock type and sponsor once money has gone out.
      const locked = !!(editing && prog && prog.locked);
      lockedHidden.replaceChildren();
      [typeSel, sourceSel, sponsorSel].forEach(sel => {
        sel.disabled = locked;
        if (locked) {
          const h = document.createElement('input');
          h.type = 'hidden'; h.name = sel.name; h.value = sel.value;
          lockedHidden.appendChild(h);
        }
      });
      $('[data-pm-lock]').hidden = !locked;

      const del = modalEl.querySelector('[data-pm-delete]');
      del.hidden = !(editing && prog && n === 0);
      del.dataset.url = prog ? prog.delete_url : '';
      del.dataset.name = prog ? prog.name : '';

      sync();
    }

    function sync() {
      // Source follows type for school-only types.
      const schoolOnly = ['discount', 'waiver'].includes(typeSel.value);
      if (schoolOnly && !sourceSel.disabled) sourceSel.value = 'school';
      Array.from(sourceSel.options).forEach(o => { o.disabled = schoolOnly && o.value !== 'school'; });
      $('[data-pm-source-help]').textContent = schoolOnly
        ? 'Discounts and waivers always come from the school.'
        : (typeSel.value === 'sponsorship' ? 'A sponsorship needs a sponsor below.' : 'Who pays for this aid.');
      // A school-funded program has no sponsor unless it is a sponsorship.
      $('[data-pm-sponsor-row]').hidden = schoolOnly || (sourceSel.value === 'school' && typeSel.value !== 'sponsorship');
      $('[data-pm-sponsor-name]').hidden = !!sponsorSel.value;

      // Coverage
      const cov = coverageSel.value;
      const needsValue = cov === 'percentage' || cov === 'fixed_amount';
      $('[data-pm-value-group]').hidden = !needsValue;
      $('[data-pm-components]').hidden = cov !== 'specific_components';
      valueInput.required = needsValue;
      if (cov === 'percentage') {
        $('[data-pm-value-label]').textContent = 'Percentage of fees';
        $('[data-pm-prefix]').hidden = true; $('[data-pm-suffix]').hidden = false;
        valueInput.min = '1'; valueInput.max = '100'; valueInput.step = '0.01';
        $('[data-pm-value-help]').textContent = 'Between 1 and 100.';
      } else if (cov === 'fixed_amount') {
        $('[data-pm-value-label]').textContent = 'Amount per term';
        $('[data-pm-prefix]').hidden = false; $('[data-pm-suffix]').hidden = true;
        valueInput.min = '1'; valueInput.removeAttribute('max'); valueInput.step = '1';
        $('[data-pm-value-help]').textContent = 'Taken off each term\'s fees, never more than the fees themselves.';
      }

      // Hint
      const hint = $('[data-pm-hint]');
      const v = parseFloat(valueInput.value);
      const base = Number(FEE_BASE) || 0;
      let text = '';
      if (cov === 'percentage' && v > 0) {
        text = base ? '≈ <strong>' + fmt(base * Math.min(v, 100) / 100) + '</strong> per student per term, based on an average term fee of ' + fmt(base) + '.'
          : '';
      } else if (cov === 'fixed_amount' && v > 0) {
        text = '<strong>' + fmt(v) + '</strong> per student per term' + (base && v > base ? ', more than the average term fee of ' + fmt(base) + ', so most students will be fully covered.' : '.');
      } else if (cov === 'full') {
        text = base ? 'Covers all term fees, ≈ <strong>' + fmt(base) + '</strong> per student per term on average.' : 'Covers all term fees.';
      } else if (cov === 'specific_components') {
        text = 'Covers only the ticked fee components on each student\'s bill.';
      }
      const max = parseInt(field('max_recipients').value, 10);
      const budget = parseFloat(field('budget_amount').value);
      if (budget > 0 && base && (cov === 'full' || (cov === 'percentage' && v > 0) || (cov === 'fixed_amount' && v > 0))) {
        const per = cov === 'full' ? base : cov === 'percentage' ? base * Math.min(v, 100) / 100 : Math.min(v, base);
        if (per > 0) {
          const terms = Math.floor(budget / per);
          text += ' The budget pays for about <strong>' + terms.toLocaleString('en-US') + '</strong> student-term' + (terms === 1 ? '' : 's') + '.';
        }
      }
      // Values are numbers we formatted ourselves; no user text is injected.
      hint.innerHTML = text;

      const budgetHelp = $('[data-pm-budget-help]');
      const opt = sponsorSel.selectedOptions[0];
      const committed = opt && opt.value ? parseFloat(opt.dataset.committed) || 0 : 0;
      budgetHelp.textContent = (committed > 0 && budget > committed)
        ? 'This is more than the ' + fmt(committed) + ' the sponsor has committed.'
        : 'Payouts stop once this is used up.';
      void max;

      // Term scope
      const scope = (form.querySelector('input[name=term_scope]:checked') || {}).value || 'ongoing';
      form.querySelectorAll('[data-pm-scope]').forEach(el => { el.hidden = el.dataset.pmScope !== scope; });

      // Renewal
      const renew = renewBox.checked;
      autoRenewBox.disabled = !renew;
      if (!renew) autoRenewBox.checked = false;
      $('[data-pm-autorenew]').classList.toggle('is-disabled', !renew);
      $('[data-pm-renewal]').hidden = !renew;
    }

    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    $('#pmCode').addEventListener('blur', function () { this.value = this.value.trim().toUpperCase(); });

    const modal = () => bootstrap.Modal.getOrCreateInstance(modalEl);

    document.querySelectorAll('.js-new-program').forEach(btn => btn.addEventListener('click', () => {
      fillForm({}, 'create');
      modal().show();
    }));
    document.querySelectorAll('.js-edit-program').forEach(btn => btn.addEventListener('click', () => {
      const p = PROGRAMS[btn.dataset.id];
      if (!p) return;
      fillForm(p, 'edit');
      modal().show();
    }));

    // Reopen after a failed save, with what the user typed.
    if (HAS_ERRORS && OLD && OLD._pm_mode) {
      const editing = OLD._pm_mode === 'edit' && PROGRAMS[OLD._pm_id];
      fillForm(Object.assign({}, editing ? PROGRAMS[OLD._pm_id] : {}, OLD, editing ? { id: OLD._pm_id } : {}), editing ? 'edit' : 'create');
      modal().show();
    }

    // Delete
    function confirmDelete(url, name, onCancel) {
      if (!url) return;
      window.spConfirm({ level: 'danger', title: 'Delete ' + (name || 'this program') + '?', message: 'The program and its rules are removed. This cannot be undone.', confirmText: 'Delete program' })
        .then(function (ok) {
          if (!ok) { if (onCancel) onCancel(); return; }
          const df = document.getElementById('programDeleteForm');
          df.action = url;
          df.submit();
        });
    }
    // The modal traps focus, so close it first and
    // bring it back (form untouched) if the user keeps the program.
    modalEl.querySelector('[data-pm-delete]').addEventListener('click', function () {
      const { url, name } = this.dataset;
      modalEl.addEventListener('hidden.bs.modal', () => confirmDelete(url, name, () => modal().show()), { once: true });
      modal().hide();
    });
    document.querySelectorAll('.js-delete-program').forEach(btn => btn.addEventListener('click', () => {
      const p = PROGRAMS[btn.dataset.id];
      if (p) confirmDelete(p.delete_url, p.name);
    }));

    // Who qualifies
    const qModalEl = document.getElementById('qualifyModal');
    const qForm = document.getElementById('qualifyForm');
    if (qModalEl && qForm) {
      const qModal = () => bootstrap.Modal.getOrCreateInstance(qModalEl);
      const qBody = qModalEl.querySelector('[data-q-body]');
      const qFacts = qModalEl.querySelector('[data-q-facts]');
      const qNote = qModalEl.querySelector('[data-q-note]');
      const qSubmit = qModalEl.querySelector('[data-q-submit]');
      const qSubmitText = qModalEl.querySelector('[data-q-submit-text]');
      let qData = null, qLoad = 0;

      const el = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
      };
      const state = (icon, text) => {
        const d = el('div', 'fa-q-state');
        d.append(el('i', 'bx ' + icon), document.createTextNode(text));
        qBody.replaceChildren(d);
      };
      const boxes = () => Array.from(qBody.querySelectorAll('input[name="student_ids[]"]'));
      const ticked = () => boxes().filter(b => b.checked);

      function updateCount() {
        const n = ticked().length;
        const all = qBody.querySelector('[data-q-all]');
        const visible = boxes().filter(b => !b.closest('li').hidden);
        if (all) {
          const on = visible.filter(b => b.checked).length;
          all.checked = visible.length > 0 && on === visible.length;
          all.indeterminate = on > 0 && on < visible.length;
        }
        const count = qBody.querySelector('[data-q-count]');
        if (count) count.textContent = n + ' ticked';
        qSubmit.disabled = n === 0 || !qData || !qData.active;
        qSubmitText.textContent = n ? 'Award ' + n + ' student' + (n === 1 ? '' : 's') : 'Award ticked students';
        const warn = qData && qData.slots !== null && n > qData.slots;
        qNote.hidden = !warn && !(qData && !qData.active);
        qNote.classList.toggle('is-warn', true);
        if (qData && !qData.active) {
          qNote.textContent = 'This program is inactive. Turn it back on to give new awards.';
        } else if (warn) {
          qNote.textContent = 'Only ' + qData.slots + ' place' + (qData.slots === 1 ? '' : 's') + ' left. Awards stop once the program is full.';
        }
      }

      function render(d) {
        qData = d;
        qFacts.replaceChildren();
        const fact = (label, value) => {
          const s = el('span');
          s.append(document.createTextNode(label + ' '), el('strong', '', value));
          qFacts.append(s);
        };
        fact('For', d.rules.length ? d.rules.join(' · ') : 'any student');
        fact('Places left', d.slots === null ? 'no limit' : String(d.slots));
        fact('Budget left', d.budget_left === null ? 'no limit' : fmt(d.budget_left));

        if (!d.students.length) {
          state('bx-user-x', 'Nobody qualifies right now. Students who already hold an award are left out, since a student can hold only one at a time.');
          updateCount();
          return;
        }

        const bar = el('div', 'fa-q-bar');
        const allLbl = el('label');
        const all = el('input'); all.type = 'checkbox'; all.dataset.qAll = '';
        allLbl.append(all, document.createTextNode(' Select all'));
        const count = el('span', '', '0 ticked'); count.dataset.qCount = '';
        const find = el('input', 'fa-form-input'); find.type = 'search'; find.placeholder = 'Find a student'; find.setAttribute('aria-label', 'Find a student');
        bar.append(allLbl, count, find);

        const list = el('ul', 'fa-q-list');
        d.students.forEach(st => {
          const li = el('li');
          li.dataset.search = (st.name + ' ' + (st.code || '') + ' ' + (st.class || '')).toLowerCase();
          const lbl = el('label');
          const box = el('input'); box.type = 'checkbox'; box.name = 'student_ids[]'; box.value = st.id;
          const name = el('span', 'fa-q-name', st.name || 'Unnamed student');
          name.append(el('span', 'fa-q-meta', [st.class, st.code].filter(Boolean).join(' · ')));
          lbl.append(box, name, el('span', 'fa-q-bal', 'Owes ' + fmt(Math.max(st.balance, 0))));
          li.append(lbl);
          list.append(li);
        });

        all.addEventListener('change', () => {
          boxes().forEach(b => { if (!b.closest('li').hidden) b.checked = all.checked; });
          updateCount();
        });
        find.addEventListener('input', () => {
          const q = find.value.trim().toLowerCase();
          list.querySelectorAll('li').forEach(li => { li.hidden = !!q && !li.dataset.search.includes(q); });
          updateCount();
        });
        list.addEventListener('change', updateCount);

        const parts = [bar, list];
        if (d.truncated) parts.push(el('p', 'fa-q-note', 'Showing the first 1,000 students. Narrow the rules to see the rest.'));
        qBody.replaceChildren(...parts);
        updateCount();
      }

      document.querySelectorAll('.js-qualify-program').forEach(btn => btn.addEventListener('click', () => {
        const p = PROGRAMS[btn.dataset.id];
        qModalEl.querySelector('[data-q-title]').textContent = 'Who qualifies for ' + (p ? p.name : 'this program');
        qForm.action = btn.dataset.awardUrl;
        qData = null; qFacts.replaceChildren(); qNote.hidden = true;
        state('bx-loader-alt bx-spin', 'Finding students…');
        updateCount();
        qModal().show();
        const load = ++qLoad;
        fetch(btn.dataset.url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
          .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
          .then(d => { if (load === qLoad) render(d); })
          .catch(() => { if (load === qLoad) state('bx-error-circle', 'The list could not be loaded. Close this and try again.'); });
      }));

      let qConfirmed = false;
      qForm.addEventListener('submit', e => {
        if (qConfirmed) return;
        e.preventDefault();
        const n = ticked().length;
        if (!n || !qData) return;
        const name = qData.program;
        // The modal traps focus, so close it before asking.
        qModalEl.addEventListener('hidden.bs.modal', () => {
          window.spConfirm({
            level: 'warning',
            title: 'Award ' + name + ' to ' + n + ' student' + (n === 1 ? '' : 's') + '?',
            message: 'Each student is checked again before the award is made. Anyone who no longer qualifies is skipped and listed afterwards.',
            confirmText: 'Award ' + n,
          }).then(ok => {
            if (!ok) { qModal().show(); return; }
            qConfirmed = true;
            qSubmit.disabled = true;
            qForm.submit();
          });
        }, { once: true });
        qModal().hide();
      });
    }
  })();

  // Flash messages (a saved program over budget gets its own titled warning)
  </script>
@endsection
