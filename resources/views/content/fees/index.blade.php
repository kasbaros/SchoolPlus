@php use Illuminate\Pagination\LengthAwarePaginator; @endphp
@extends('layouts/contentNavbarLayout')

@section('title', 'School Fees Management')

@section('vendor-style')
  <style>
    /* ============================================================================
       FEES MODULE - CUSTOM STYLES (extends SchoolPlus Design System)
       Only page-specific styles that aren't in the shared CSS
       ============================================================================ */

    /* Term chip in the kit header */
    .fc-term { display: inline-flex; align-items: center; gap: .4rem; height: 40px; padding: 0 .85rem; border-radius: 10px; background: var(--tk-primary-soft); color: var(--tk-primary); font-weight: 600; white-space: nowrap; }
    .fc-term.is-missing { background: var(--tk-warn-soft); color: var(--tk-warn); }
    @media (max-width: 575.98px) {
      .fc-page .sp-head-actions { width: 100%; }
      .fc-page .sp-head-actions .fc-term { flex: 1 1 100%; justify-content: center; }
      .fc-page .sp-head-actions .sp-button { flex: 1 1 0; justify-content: center; min-width: 0; }
    }

    /* Filter Panel - Collapsible */
    .sp-filter-panel {
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-lg);
      margin-bottom: var(--sp-space-5);
      overflow: hidden;
    }

    .sp-filter-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: var(--sp-space-4) var(--sp-space-5);
      background: var(--sp-surface-secondary);
      cursor: pointer;
      transition: background var(--sp-transition-fast);
    }

    .sp-filter-header:hover {
      background: var(--sp-surface-tertiary);
    }

    .sp-filter-header-left {
      display: flex;
      align-items: center;
      gap: var(--sp-space-3);
    }

    .sp-filter-header-icon {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sp-primary-soft);
      color: var(--sp-primary);
      border-radius: var(--sp-radius-md);
      font-size: 1.25rem;
    }

    .sp-filter-header h3 {
      font-size: var(--sp-text-base);
      font-weight: var(--sp-font-semibold);
      color: var(--sp-text-primary);
      margin: 0;
    }

    .sp-filter-header span {
      font-size: var(--sp-text-sm);
      color: var(--sp-text-muted);
    }

    .sp-filter-toggle {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--sp-text-muted);
      transition: transform var(--sp-transition-base);
    }

    .sp-filter-panel.expanded .sp-filter-toggle {
      transform: rotate(180deg);
    }

    .sp-filter-body {
      display: none;
      padding: var(--sp-space-5);
      border-top: 1px solid var(--sp-border);
    }

    .sp-filter-panel.expanded .sp-filter-body {
      display: block;
    }

    .sp-filter-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: var(--sp-space-4);
      margin-bottom: var(--sp-space-5);
    }

    @media (max-width: 992px) {
      .sp-filter-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 576px) {
      .sp-filter-grid {
        grid-template-columns: 1fr;
      }
    }

    .sp-filter-actions {
      display: flex;
      align-items: center;
      gap: var(--sp-space-3);
      padding-top: var(--sp-space-4);
      border-top: 1px solid var(--sp-border-light);
    }

    /* Amount Display */
    .sp-amount {
      font-family: var(--sp-font-mono);
      font-weight: var(--sp-font-semibold);
    }

    .sp-amount-success {
      color: var(--sp-success);
    }

    .sp-amount-danger {
      color: var(--sp-danger);
    }

    .sp-amount-primary {
      color: var(--sp-primary);
    }

    /* Student Info in Table */
    .sp-student-info {
      display: flex;
      align-items: center;
      gap: var(--sp-space-3);
    }

    .sp-student-details {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }

    .sp-student-name {
      font-weight: var(--sp-font-semibold);
      color: var(--sp-text-primary);
      text-decoration: none;
    }

    .sp-student-name:hover {
      color: var(--sp-primary);
    }

    .sp-student-other {
      font-size: var(--sp-text-xs);
      color: var(--sp-text-muted);
    }

    /* Row Status Colors */
    .sp-table tbody tr.status-paid {
      background: var(--sp-success-softer);
    }

    .sp-table tbody tr.status-paid:hover {
      background: var(--sp-success-soft);
    }

    .sp-table tbody tr.status-partial {
      background: var(--sp-warning-softer);
    }

    .sp-table tbody tr.status-partial:hover {
      background: var(--sp-warning-soft);
    }

    .sp-table tbody tr.status-unpaid {
      background: var(--sp-danger-softer);
    }

    .sp-table tbody tr.status-unpaid:hover {
      background: var(--sp-danger-soft);
    }

    /* Action Button */
    .sp-action-btn {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-md);
      color: var(--sp-text-secondary);
      cursor: pointer;
      transition: all var(--sp-transition-fast);
    }

    .sp-action-btn:hover {
      background: var(--sp-surface-secondary);
      color: var(--sp-primary);
      border-color: var(--sp-primary);
    }

    /* Dropdown Menu */
    .sp-dropdown-menu {
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-md);
      box-shadow: var(--sp-shadow-lg);
      padding: var(--sp-space-2);
      min-width: 180px;
    }

    .sp-dropdown-item {
      display: flex;
      align-items: center;
      gap: var(--sp-space-2);
      width: 100%;
      padding: var(--sp-space-2) var(--sp-space-3);
      font-size: var(--sp-text-sm);
      color: var(--sp-text-secondary);
      background: transparent;
      border: none;
      border-radius: var(--sp-radius-sm);
      cursor: pointer;
      transition: all var(--sp-transition-fast);
      text-decoration: none;
    }

    .sp-dropdown-item:hover {
      background: var(--sp-surface-secondary);
      color: var(--sp-text-primary);
    }

    .sp-dropdown-item i {
      font-size: 1.1em;
      color: var(--sp-text-muted);
    }

    /* Table Footer */
    .sp-table-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: var(--sp-space-4);
      padding: var(--sp-space-4) var(--sp-space-5);
      background: var(--sp-surface-secondary);
      border-top: 1px solid var(--sp-border);
    }

    .sp-per-page {
      display: flex;
      align-items: center;
      gap: var(--sp-space-2);
      font-size: var(--sp-text-sm);
      color: var(--sp-text-secondary);
    }

    .sp-per-page select {
      padding: 6px 10px;
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-sm);
      font-size: var(--sp-text-sm);
      background: var(--sp-surface);
    }

    .sp-pagination-info {
      font-size: var(--sp-text-sm);
      color: var(--sp-text-secondary);
    }

    /* Code Badge */
    .sp-badge-code {
      font-family: var(--sp-font-mono);
      font-size: var(--sp-text-xs);
      padding: 4px 8px;
      background: var(--sp-surface-tertiary);
      color: var(--sp-text-secondary);
      border-radius: var(--sp-radius-sm);
    }

    /* Class Badge */
    .sp-badge-class {
      font-size: var(--sp-text-xs);
      padding: 4px 10px;
      background: var(--sp-info-soft);
      color: var(--sp-info);
      border-radius: var(--sp-radius-full);
      font-weight: var(--sp-font-semibold);
    }

    /* Tooltip */
    .sp-tooltip {
      cursor: help;
      border-bottom: 1px dashed var(--sp-text-muted);
    }

    .sp-tooltip i {
      font-size: 0.9em;
      margin-left: 4px;
      color: var(--sp-text-muted);
    }

    /* Info Box in Modal */
    .sp-info-box {
      background: var(--sp-info-soft);
      border: 1px solid rgba(59, 130, 246, 0.2);
      border-radius: var(--sp-radius-md);
      padding: var(--sp-space-4);
      margin-bottom: var(--sp-space-5);
    }

    .sp-info-box h4 {
      font-size: var(--sp-text-base);
      font-weight: var(--sp-font-semibold);
      color: var(--sp-info);
      margin: 0 0 var(--sp-space-2) 0;
      display: flex;
      align-items: center;
      gap: var(--sp-space-2);
    }

    .sp-info-box p {
      font-size: var(--sp-text-sm);
      color: #1e40af;
      margin: 0 0 var(--sp-space-2) 0;
      line-height: 1.5;
    }

    .sp-info-box p:last-child {
      margin-bottom: 0;
    }

    .sp-info-box ul {
      margin: 0;
      padding-left: var(--sp-space-5);
    }

    .sp-info-box li {
      font-size: var(--sp-text-sm);
      color: #1e40af;
      margin-bottom: 4px;
    }

    /* Adjustment Card */
    .sp-adjustment-card {
      border: 1px solid var(--sp-primary);
      border-radius: var(--sp-radius-md);
      overflow: hidden;
      margin-bottom: var(--sp-space-5);
    }

    .sp-adjustment-card-header {
      padding: var(--sp-space-3) var(--sp-space-4);
      background: var(--sp-primary-soft);
      border-bottom: 1px solid var(--sp-primary);
    }

    .sp-adjustment-card-header h4 {
      font-size: var(--sp-text-sm);
      font-weight: var(--sp-font-semibold);
      color: var(--sp-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: var(--sp-space-2);
    }

    .sp-adjustment-card-body {
      padding: var(--sp-space-4);
    }

    .sp-adjustment-warning {
      background: var(--sp-warning-soft);
      border: 1px solid rgba(245, 158, 11, 0.3);
      border-radius: var(--sp-radius-sm);
      padding: var(--sp-space-3);
      margin-bottom: var(--sp-space-4);
      font-size: var(--sp-text-sm);
      color: #92400e;
      display: flex;
      align-items: flex-start;
      gap: var(--sp-space-2);
    }

    .sp-adjustment-warning i {
      font-size: 1.1em;
      margin-top: 2px;
    }

    /* Term Selector */
    .sp-term-selector {
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-md);
      padding: var(--sp-space-3) var(--sp-space-4);
      margin-bottom: var(--sp-space-5);
    }

    /* ============================================================================
       FEES COLLECTIONS REDESIGN (fc-*). Scoped tokens, light + dark.
       ============================================================================ */
    :root {
      --fc-av-1: #2563eb; --fc-av-2: #7c3aed; --fc-av-3: #0f766e; --fc-av-4: #be185d; --fc-av-5: #475569;
      --fc-row-line: color-mix(in srgb, var(--fc-border) 70%, transparent);
      --fc-row-hover: rgba(15, 23, 42, .035);
      --fc-info: #3b82f6; --fc-info-ink: #1e40af; --fc-info-bg: #f2f7ff;
      --fc-info-chip: rgba(59, 130, 246, .15); --fc-info-border: rgba(59, 130, 246, .2); --fc-info-hover: rgba(59, 130, 246, .06);
      --fc-accent: #2563eb;
      --fc-accent-soft: #eef3ff;
      --fc-good: #047857;
      --fc-good-soft: #e9f7f1;
      --fc-good-bar: #10b981;
      --fc-owing: #c2410c;
      --fc-owing-soft: #fff1e8;
      --fc-warn: #a16207;
      --fc-warn-soft: #fdf6e3;
      --fc-warn-border: #ecd9a4;
      --fc-warn-bar: #f59e0b;
      --fc-danger: #b91c1c;
      --fc-danger-soft: #fdecec;
      --fc-neutral: #475569;
      --fc-neutral-soft: #f1f4f8;

      --fc-surface: #ffffff;
      --fc-surface-2: #f8f9fb;
      --fc-surface-3: #eff2f6;
      --fc-border: #e4e8ee;
      --fc-border-strong: #d2d8e1;
      --fc-text: #18212f;
      --fc-text-2: #4a5568;
      --fc-text-muted: #7a8596;

      --fc-radius: 10px;
      --fc-radius-lg: 14px;
      --fc-shadow: 0 1px 2px rgba(16, 24, 40, .05), 0 1px 1px rgba(16, 24, 40, .03);
      --fc-ease: cubic-bezier(0.23, 1, 0.32, 1);
    }

    body[data-theme="dark"] {
      --fc-info: #8fb0ff; --fc-info-ink: #c7d7ff; --fc-info-bg: rgba(59, 130, 246, .09);
      --fc-info-chip: rgba(143, 176, 255, .16); --fc-info-border: rgba(143, 176, 255, .2); --fc-info-hover: rgba(143, 176, 255, .06);
      --fc-av-1: #8fb0ff; --fc-av-2: #b79cff; --fc-av-3: #5eead4; --fc-av-4: #f9a8d4; --fc-av-5: #a8b3c4;
      --fc-accent: #8fb0ff;
      --fc-accent-soft: rgba(143, 176, 255, .12);
      --fc-good: #4ade80;
      --fc-good-soft: rgba(74, 222, 128, .10);
      --fc-good-bar: #34d399;
      --fc-owing: #fb923c;
      --fc-owing-soft: rgba(251, 146, 60, .12);
      --fc-row-hover: rgba(255, 255, 255, .035);
      --fc-warn: #facc15;
      --fc-warn-soft: rgba(250, 204, 21, .08);
      --fc-warn-border: rgba(250, 204, 21, .28);
      --fc-warn-bar: #fbbf24;
      --fc-danger: #f87171;
      --fc-danger-soft: rgba(248, 113, 113, .12);
      --fc-neutral: #b6c0cc;
      --fc-neutral-soft: rgba(182, 192, 204, .10);

      --fc-surface: #1c2230;
      --fc-surface-2: #212838;
      --fc-surface-3: #283042;
      --fc-border: #2f3849;
      --fc-border-strong: #3c475b;
      --fc-text: #e7ebf2;
      --fc-text-2: #b6bfcc;
      --fc-text-muted: #8a95a6;
      --fc-shadow: 0 1px 2px rgba(0, 0, 0, .3);
    }

    /* Kit mapping: inside .sp-page / .sp-dialog the fc-* tokens follow the shared --tk-* set. */
    .sp-page, .sp-dialog {
      --fc-accent: var(--tk-primary); --fc-accent-soft: var(--tk-primary-soft);
      --fc-good: var(--tk-ok); --fc-good-soft: var(--tk-ok-soft);
      --fc-danger: var(--tk-bad); --fc-danger-soft: var(--tk-bad-soft);
      --fc-surface: var(--tk-surface); --fc-surface-2: var(--tk-surface-2);
      --fc-border: var(--tk-border); --fc-border-strong: var(--tk-border-strong);
      --fc-text: var(--tk-ink); --fc-text-2: var(--tk-ink-2); --fc-text-muted: var(--tk-ink-3);
      --fc-radius-lg: var(--tk-radius);
      --fc-row-line: color-mix(in srgb, var(--tk-border) 70%, transparent);
    }
    .sp-page.fc-page { max-width: none; }
    body[data-theme="dark"] .fc-btn.is-primary { color: var(--tk-primary-ink); }

    .fc { color: var(--fc-text); font-variant-numeric: tabular-nums; }
    .fc .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .fc-card {
      background: var(--fc-surface); border: 1px solid var(--fc-border);
      border-radius: var(--fc-radius-lg); box-shadow: var(--fc-shadow);
    }
    .fc-eyebrow { font-size: .6875rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--fc-text-muted); }

    /* ---- Term bar ---- */
    .sp-term-selector.fc-termbar {
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
      background: var(--fc-surface); border: 1px solid var(--fc-border); border-radius: var(--fc-radius);
      padding: 10px 14px; margin-bottom: 16px;
    }
    .fc-termbar-label { display: flex; align-items: center; gap: 8px; font-size: .875rem; color: var(--fc-text-2); }
    .fc-termbar-label i { font-size: 18px; color: var(--fc-accent); }
    .fc-termbar select.sp-form-control {
      min-width: 240px; height: 36px; padding: 0 12px; font-size: .875rem;
      background-color: var(--fc-surface-2); border-color: var(--fc-border); color: var(--fc-text);
    }

    /* ---- Summary ---- */
    .fc-summary { display: grid; grid-template-columns: 1.35fr 1fr 1fr 1fr; margin-bottom: 16px; overflow: hidden; }
    .fc-metric { padding: 18px 20px; border-left: 1px solid var(--fc-border); min-width: 0; }
    .fc-metric:first-child { border-left: 0; }
    .fc-metric-value { font-size: 1.5rem; font-weight: 700; line-height: 1.2; margin-top: 6px; color: var(--fc-text); letter-spacing: -.01em; }
    .fc-metric-value small { font-size: .75rem; font-weight: 600; color: var(--fc-text-muted); margin-left: 4px; letter-spacing: 0; }
    .fc-metric-sub { font-size: .8125rem; color: var(--fc-text-muted); margin-top: 4px; }
    .fc-metric.is-good .fc-metric-value { color: var(--fc-good); }
    .fc-metric.is-owing .fc-metric-value { color: var(--fc-owing); }
    .fc-rate { margin-top: 12px; }
    .fc-rate-head { display: flex; justify-content: space-between; font-size: .75rem; color: var(--fc-text-2); margin-bottom: 6px; }
    .fc-rate-head strong { color: var(--fc-text); }
    .fc-bar { height: 8px; border-radius: 99px; background: var(--fc-surface-3); overflow: hidden; display: flex; gap: 2px; }
    .fc-bar span { display: block; height: 100%; border-radius: 99px; transform-origin: left; animation: fcGrow .6s var(--fc-ease) both; }
    .fc-bar .is-good { background: var(--fc-good-bar); }
    .fc-bar .is-warn { background: var(--fc-warn-bar); }
    @keyframes fcGrow { from { transform: scaleX(0); } to { transform: scaleX(1); } }
    .fc-split { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 6px; font-size: .8125rem; color: var(--fc-text-2); }
    .fc-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; vertical-align: 1px; }
    .fc-dot.is-good { background: var(--fc-good-bar); }
    .fc-dot.is-warn { background: var(--fc-warn-bar); }

    /* ---- Billing health ---- */
    /* Info-alert regime (matches .sp-alert-info), dismissible */
    .fc-health {
      position: relative; margin-bottom: 16px; overflow: hidden;
      background: var(--fc-info-bg); border-color: var(--fc-info-border);
      animation: sp-fade-in-down .3s ease-out;
    }
    .fc-health-head { display: flex; gap: 16px; align-items: flex-start; padding: 18px 56px 18px 20px; }
    .fc-health-icon {
      flex: none; width: 42px; height: 42px; border-radius: 50%; display: grid; place-items: center; font-size: 22px;
      background: var(--fc-info-chip); color: var(--fc-info);
    }
    .fc-health .fc-eyebrow { color: var(--fc-info); }
    .fc-health-title { font-size: 1.0625rem; font-weight: 700; margin: 0; color: var(--fc-info-ink); }
    .fc-health-close {
      position: absolute; top: 12px; right: 12px; width: 32px; height: 32px; border-radius: 8px; display: grid; place-items: center;
      border: 0; background: transparent; color: var(--fc-info-ink); font-size: 20px; cursor: pointer; opacity: .55;
      transition: opacity .15s ease, background-color .15s ease, transform .16s ease-out;
    }
    .fc-health-close:hover { opacity: 1; background: var(--fc-info-chip); }
    .fc-health-close:active { transform: scale(.94); }
    .fc-health-close:focus-visible { outline: 2px solid var(--fc-info); outline-offset: 1px; opacity: 1; }
    .fc-health .fc-causes, .fc-health .fc-cause, .fc-health .fc-samples th, .fc-health .fc-samples td { border-color: var(--fc-info-border); }
    .fc-health .fc-cause > summary:hover { background: var(--fc-info-hover); }
    .fc-health-text { font-size: .875rem; color: var(--fc-text-2); margin: 4px 0 0; max-width: 68ch; }
    .fc-health-cover { margin-left: auto; flex: none; width: 220px; }
    .fc-health-cover .fc-rate { margin-top: 0; }

    .fc-causes { border-top: 1px solid var(--fc-border); }
    .fc-cause { border-bottom: 1px solid var(--fc-border); }
    .fc-cause:last-child { border-bottom: 0; }
    .fc-cause > summary {
      list-style: none; cursor: pointer; display: grid; grid-template-columns: 34px 1fr auto auto 20px; gap: 14px; align-items: center;
      padding: 12px 20px; transition: background-color .15s ease;
    }
    .fc-cause > summary::-webkit-details-marker { display: none; }
    .fc-cause > summary:hover { background: var(--fc-surface-2); }
    .fc-cause > summary:focus-visible { outline: 2px solid var(--fc-accent); outline-offset: -2px; }
    .fc-cause-icon { width: 34px; height: 34px; border-radius: 9px; display: grid; place-items: center; font-size: 18px; }
    .fc-cause-title { font-weight: 600; font-size: .9375rem; color: var(--fc-text); }
    .fc-cause-short { font-size: .8125rem; color: var(--fc-text-muted); margin-top: 1px; }
    .fc-cause-count { font-size: 1.125rem; font-weight: 700; color: var(--fc-text); text-align: right; min-width: 3ch; }
    .fc-cause-count small { display: block; font-size: .6875rem; font-weight: 500; color: var(--fc-text-muted); }
    .fc-chevron { color: var(--fc-text-muted); font-size: 20px; transition: transform .2s var(--fc-ease); }
    .fc-cause[open] .fc-chevron { transform: rotate(180deg); }
    .fc-cause-body { padding: 0 20px 18px 68px; animation: fcFade .2s var(--fc-ease) both; }
    @keyframes fcFade { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
    .fc-cause-body p { font-size: .875rem; color: var(--fc-text-2); margin: 0 0 12px; max-width: 72ch; }

    .fc-tone-danger .fc-cause-icon { background: var(--fc-danger-soft); color: var(--fc-danger); }
    .fc-tone-warning .fc-cause-icon { background: var(--fc-warn-soft); color: var(--fc-warn); }
    .fc-tone-neutral .fc-cause-icon { background: var(--fc-neutral-soft); color: var(--fc-neutral); }

    .fc-tag { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 99px; font-size: .6875rem; font-weight: 600; white-space: nowrap; }
    .fc-tag.is-danger { background: var(--fc-danger-soft); color: var(--fc-danger); }
    .fc-tag.is-warning { background: var(--fc-warn-soft); color: var(--fc-warn); }
    .fc-tag.is-neutral { background: var(--fc-neutral-soft); color: var(--fc-neutral); }

    .fc-chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 12px; font-size: .8125rem; color: var(--fc-text-muted); }
    .fc-chip { padding: 2px 9px; border-radius: 6px; background: var(--fc-surface-3); color: var(--fc-text-2); font-size: .75rem; font-weight: 600; }
    .fc-samples { width: 100%; border-collapse: collapse; font-size: .8125rem; margin-bottom: 12px; }
    .fc-samples th { text-align: left; font-weight: 600; color: var(--fc-text-muted); font-size: .6875rem; text-transform: uppercase; letter-spacing: .05em; padding: 6px 10px; border-bottom: 1px solid var(--fc-border); }
    .fc-samples td { padding: 7px 10px; border-bottom: 1px solid var(--fc-border); color: var(--fc-text-2); }
    .fc-samples tr:last-child td { border-bottom: 0; }
    .fc-samples a { color: var(--fc-text); font-weight: 600; text-decoration: none; }
    .fc-samples a:hover { color: var(--fc-accent); }
    .fc-blank { color: var(--fc-warn); font-style: italic; }
    .fc-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .fc-btn {
      display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 12px; border-radius: 8px; font-size: .8125rem; font-weight: 600;
      border: 1px solid var(--fc-border-strong); background: var(--fc-surface); color: var(--fc-text); text-decoration: none; cursor: pointer;
      transition: transform .16s ease-out, background-color .15s ease, border-color .15s ease;
    }
    .fc-btn:hover { background: var(--fc-surface-2); color: var(--fc-text); }
    .fc-btn:active { transform: scale(.97); }
    .fc-btn.is-primary { background: var(--fc-accent); border-color: var(--fc-accent); color: #fff; }
    body[data-theme="dark"] .fc-btn.is-primary { color: #0d1322; }
    .fc-btn.is-primary:hover { filter: brightness(1.05); }
    .fc-btn[aria-pressed="true"] { background: var(--fc-warn-soft); border-color: var(--fc-warn-border); color: var(--fc-warn); }
    .fc-more { font-size: .8125rem; color: var(--fc-text-muted); }
    .fc-health-foot { padding: 10px 20px; background: var(--fc-info-hover); border-top: 1px solid var(--fc-info-border); font-size: .8125rem; color: var(--fc-text-muted); display: flex; gap: 8px; align-items: center; }

    /* Sync notice (JS toggles display:flex) */
    .fc-sync {
      align-items: center; gap: 14px; padding: 12px 16px; margin-bottom: 16px; border-radius: var(--fc-radius);
      background: var(--fc-warn-soft); border: 1px solid var(--fc-warn-border); color: var(--fc-text);
    }
    .fc-sync > i { font-size: 20px; color: var(--fc-warn); }
    .fc-sync-text { flex: 1; font-size: .875rem; color: var(--fc-text-2); }
    .fc-sync-text strong { color: var(--fc-text); }
    .fc-sync-close { background: none; border: 0; color: var(--fc-text-muted); font-size: 20px; padding: 0 4px; cursor: pointer; }

    /* ---- Filters (restyle shared panel) ---- */
    .fc .sp-filter-panel { background: var(--fc-surface); border-color: var(--fc-border); border-radius: var(--fc-radius-lg); margin-bottom: 16px; }
    .fc .sp-filter-header { background: var(--fc-surface); padding: 12px 18px; }
    .fc .sp-filter-header:hover { background: var(--fc-surface-2); }
    .fc .sp-filter-header-icon { width: 34px; height: 34px; font-size: 1.05rem; background: var(--fc-accent-soft); color: var(--fc-accent); }
    .fc .sp-filter-header h3 { color: var(--fc-text); font-size: .9375rem; }
    .fc .sp-filter-body { border-top-color: var(--fc-border); }
    .fc-active-count { margin-left: 8px; padding: 1px 8px; border-radius: 99px; background: var(--fc-accent); color: #fff; font-size: .6875rem; font-weight: 700; }
    body[data-theme="dark"] .fc-active-count { color: #0d1322; }

    /* ---- Table card ---- */
    .fc-table-card { overflow: hidden; }
    .fc-toolbar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 14px 18px; border-bottom: 1px solid var(--fc-border); }
    .fc-toolbar-title { font-size: 1rem; font-weight: 700; margin: 0; color: var(--fc-text); display: flex; align-items: baseline; gap: 8px; }
    .fc-toolbar-title span { font-size: .8125rem; font-weight: 500; color: var(--fc-text-muted); }
    .fc-segment { display: inline-flex; background: var(--fc-surface-3); border-radius: 9px; padding: 3px; gap: 2px; }
    .fc-segment a {
      padding: 5px 11px; border-radius: 7px; font-size: .8125rem; font-weight: 600; color: var(--fc-text-2); text-decoration: none; white-space: nowrap;
      transition: background-color .15s ease, color .15s ease;
    }
    .fc-segment a:hover { color: var(--fc-text); }
    .fc-segment a.is-active { background: var(--fc-surface); color: var(--fc-text); box-shadow: 0 1px 2px rgba(16, 24, 40, .08); }
    .fc-search { position: relative; margin-left: auto; width: 240px; max-width: 100%; }
    .fc-search i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--fc-text-muted); pointer-events: none; }
    .fc-search input {
      width: 100%; height: 34px; padding: 0 10px 0 32px; font-size: .8125rem; border-radius: 8px;
      border: 1px solid var(--fc-border-strong); background: var(--fc-surface); color: var(--fc-text);
    }
    .fc-search input:focus { outline: none; border-color: var(--fc-accent); box-shadow: 0 0 0 3px var(--fc-accent-soft); }

    .fc-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .875rem; line-height: 1.4; }
    .fc-table thead th {
      position: sticky; top: 0; z-index: 1; background: var(--fc-surface-2); color: var(--fc-text-muted);
      font-size: .6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .07em; padding: 10px 10px;
      border-bottom: 1px solid var(--fc-border); white-space: nowrap; text-align: left; vertical-align: bottom;
    }
    .fc-table thead th .bx { font-size: .8125rem; vertical-align: -1px; opacity: .7; }
    .fc-table th.r, .fc-table td.r { text-align: right; }
    /* Amount headers may wrap so each column sizes to its numbers, not its label */
    .fc-table thead th.r { white-space: normal; min-width: 76px; }
    .fc-table td.fc-col-amt { white-space: nowrap; }
    .fc-table tbody td { padding: 14px 10px; border-bottom: 1px solid var(--fc-row-line); vertical-align: middle; color: var(--fc-text-2); }
    /* Status-tinted rows: each status sets a faint wash + a slim edge bar */
    .fc-table tbody tr { --row-tint: transparent; --row-bar: transparent; background-color: var(--row-tint); transition: background-color .12s ease; }
    .fc-table tbody tr.rs-paid,
    .fc-table tbody tr.rs-credit { --row-tint: color-mix(in srgb, var(--fc-good-soft) 60%, transparent); --row-bar: color-mix(in srgb, var(--fc-good-bar) 70%, transparent); }
    .fc-table tbody tr.rs-partial { --row-tint: color-mix(in srgb, var(--fc-accent-soft) 60%, transparent); --row-bar: color-mix(in srgb, var(--fc-accent) 60%, transparent); }
    .fc-table tbody tr.rs-unpaid { --row-tint: color-mix(in srgb, var(--fc-owing-soft) 40%, transparent); --row-bar: color-mix(in srgb, var(--fc-owing) 45%, transparent); }
    .fc-table tbody tr.is-unbilled { --row-tint: color-mix(in srgb, var(--fc-warn-soft) 70%, transparent); --row-bar: var(--fc-warn-bar); }
    .fc-table tbody td:first-child { box-shadow: inset 3px 0 0 var(--row-bar); }
    .fc-table tbody tr:hover { background-image: linear-gradient(var(--fc-row-hover), var(--fc-row-hover)); }
    .fc-table tbody tr:last-child td { border-bottom: 0; }
    .fc-table.only-unbilled tbody tr:not(.is-unbilled) { display: none; }
    .fc-idx { color: var(--fc-text-muted); font-size: .75rem; width: 48px; }
    .fc-code { font-family: var(--sp-font-mono, ui-monospace, monospace); font-size: .75rem; letter-spacing: .02em; padding: 3px 8px; border-radius: 6px; background: var(--fc-surface-3); color: var(--fc-text-2); white-space: nowrap; }
    .fc-table td.fc-col-student { min-width: 184px; }
    .fc-student { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .fc-avatar {
      --av: var(--fc-av-1);
      flex: none; width: 36px; height: 36px; border-radius: 50%; display: grid; place-items: center;
      font-size: .75rem; font-weight: 700; letter-spacing: .02em; text-transform: uppercase;
      background: color-mix(in srgb, var(--av) 13%, var(--fc-surface)); color: var(--av);
      box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--av) 18%, transparent);
    }
    .fc-avatar.av-2 { --av: var(--fc-av-2); } .fc-avatar.av-3 { --av: var(--fc-av-3); }
    .fc-avatar.av-4 { --av: var(--fc-av-4); } .fc-avatar.av-5 { --av: var(--fc-av-5); }
    .fc-student-name { color: var(--fc-text); font-size: .9375rem; font-weight: 600; letter-spacing: -.005em; text-decoration: none; display: block; line-height: 1.3; }
    .fc-student-name:hover { color: var(--fc-accent); text-decoration: underline; text-underline-offset: 3px; text-decoration-thickness: 1px; }
    .fc-student-sub { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; font-size: .75rem; color: var(--fc-text-muted); margin-top: 3px; }
    .fc-student-sub:empty { display: none; }
    .fc-class { font-weight: 500; color: var(--fc-text); white-space: nowrap; }
    .fc-col-term { font-size: .8125rem; color: var(--fc-text-muted); white-space: nowrap; }
    .fc-amt { font-size: .9375rem; font-weight: 600; letter-spacing: -.01em; color: var(--fc-text); white-space: nowrap; }
    .fc-amt.is-zero { color: var(--fc-text-muted); font-weight: 400; }
    .fc-amt.is-good { color: var(--fc-good); }
    .fc-amt.is-owing { color: var(--fc-owing); font-weight: 700; }
    .fc-progress { width: 64px; height: 3px; border-radius: 99px; background: var(--fc-surface-3); margin: 7px 0 0 auto; overflow: hidden; }
    .fc-progress span { display: block; height: 100%; background: var(--fc-good-bar); border-radius: 99px; }
    .fc-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px 4px 9px; border-radius: 99px; font-size: .75rem; font-weight: 600; line-height: 1.2; white-space: nowrap; box-shadow: inset 0 0 0 1px color-mix(in srgb, currentColor 16%, transparent); }
    .fc-pill::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .fc-pill.is-paid { background: var(--fc-good-soft); color: var(--fc-good); }
    .fc-pill.is-partial { background: var(--fc-accent-soft); color: var(--fc-accent); }
    .fc-pill.is-unpaid { background: var(--fc-owing-soft); color: var(--fc-owing); }
    .fc-pill.is-unbilled { background: var(--fc-warn-soft); color: var(--fc-warn); }
    .fc-pill.is-unbilled::before { background: transparent; box-shadow: inset 0 0 0 1.5px currentColor; }
    .fc-pill.is-credit { background: var(--fc-good-soft); color: var(--fc-good); }
    .fc-row-actions { display: inline-flex; gap: 2px; align-items: center; justify-content: flex-end; }
    .fc-icon-btn {
      width: 32px; height: 32px; border-radius: 8px; display: inline-grid; place-items: center; font-size: 18px;
      border: 1px solid transparent; background: transparent; color: color-mix(in srgb, var(--fc-text-muted) 85%, transparent); text-decoration: none; cursor: pointer;
      transition: transform .16s var(--fc-ease, ease-out), background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .fc-table tbody tr:hover .fc-icon-btn { color: var(--fc-text-2); }
    .fc-icon-btn:hover { background: var(--fc-surface); border-color: var(--fc-border); color: var(--fc-text); }
    .fc-icon-btn:active { transform: scale(.94); }
    .fc-icon-btn:focus-visible { outline: 2px solid var(--fc-accent); outline-offset: 1px; }
    .fc-icon-btn.is-pay:hover { background: var(--fc-good-soft); border-color: color-mix(in srgb, var(--fc-good) 25%, transparent); color: var(--fc-good); }
    .fc-empty { padding: 48px 20px; text-align: center; color: var(--fc-text-muted); }
    .fc-empty i { font-size: 36px; display: block; margin-bottom: 8px; }
    /* Filter bar */
    .fcf { position: sticky; top: var(--fcf-top, 0px); z-index: 5; padding: 12px 18px; display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px;
      background: var(--fc-surface); border-bottom: 1px solid var(--fc-border); border-radius: var(--fc-radius-lg) var(--fc-radius-lg) 0 0; }
    /* Solid when stuck, so rows don't show through the glass card. */
    .fcf { background-color: #fff; box-shadow: 0 6px 12px -10px rgba(15, 23, 42, .35); }
    body[data-theme="dark"] .fcf, html[data-theme="dark"] .fcf { background-color: rgb(17, 24, 39); }
    .fcf-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px; flex: 1 1 560px; margin: 0; }
    .fcf-term { display: inline-flex; align-items: center; gap: .35rem; height: 36px; padding: 0 .75rem; border-radius: 9px; background: var(--fc-accent-soft); color: var(--fc-accent);
      font-weight: 600; font-size: .8125rem; white-space: nowrap; }
    .fcf-field { margin: 0; }
    .fcf-ctl { height: 36px; border-radius: 9px; border: 1px solid var(--fc-border); background: var(--fc-surface); color: var(--fc-text); font-size: .8125rem; padding: 0 .6rem; }
    select.fcf-ctl { padding-right: 1.6rem; }
    .fcf-ctl:focus { outline: none; border-color: var(--fc-accent); box-shadow: 0 0 0 3px var(--fc-accent-soft); }
    .fcf-dates { display: inline-flex; align-items: center; gap: 6px; border: 0; margin: 0; padding: 0; min-width: 0; }
    .fcf-legend { float: left; width: auto; margin: 0 2px 0 0; font-size: .75rem; font-weight: 600; color: var(--fc-text-muted); padding: 0; }
    .fcf-range { display: inline-flex; align-items: center; gap: 6px; color: var(--fc-text-muted); }
    .fcf-range[hidden] { display: none; }
    .fcf .fc-search { margin-left: auto; width: 220px; }
    .fcf-chips { flex-basis: 100%; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .fcf-chip { display: inline-flex; align-items: center; gap: 4px; height: 28px; padding: 0 6px 0 10px; border-radius: 99px; background: var(--fc-accent-soft); color: var(--fc-accent);
      font-size: .8125rem; font-weight: 600; text-decoration: none; transition: background-color 140ms ease; }
    .fcf-chip i { font-size: 1rem; border-radius: 99px; }
    .fcf-chip:hover { background: var(--fc-accent); color: #fff; }
    .fcf-clear { font-size: .8125rem; font-weight: 600; color: var(--fc-text-muted); margin-left: 4px; }
    .fcf-clear:hover { color: var(--fc-text); }
    .fcf-export { margin-left: auto; }
    .fc-scope { margin: 0 0 10px; font-size: .8125rem; color: var(--fc-text-2); display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .fc-scope i { color: var(--fc-accent); }
    .fc-scope a { font-weight: 600; color: var(--fc-accent); text-decoration: underline; text-underline-offset: 2px; }
    /* overflow: hidden would make the card the sticky container; clip keeps the corners without that. */
    #fcTableCard { overflow: clip; }
    .fc-eyebrow-note { text-transform: none; letter-spacing: 0; font-weight: 500; }
    @media (max-width: 767.98px) {
      .fcf { position: static; }
      .fcf .fc-search { width: 100%; margin-left: 0; }
      .fcf-dates { flex-wrap: wrap; }
    }
    .fc-only-note { display: none; padding: 8px 18px; font-size: .8125rem; background: var(--fc-warn-soft); color: var(--fc-warn); border-bottom: 1px solid var(--fc-warn-border); }
    .fc-table-card.only-unbilled .fc-only-note { display: block; }
    .fc .sp-table-footer { border-top: 1px solid var(--fc-border); background: var(--fc-surface); }

    @media (max-width: 1199.98px) {
      .fc-summary { grid-template-columns: 1fr 1fr; }
      .fc-metric:nth-child(3) { border-left: 0; }
      .fc-metric:nth-child(n+3) { border-top: 1px solid var(--fc-border); }
    }
    @media (max-width: 767.98px) {
      .fc-health-head { flex-wrap: wrap; }
      .fc-sync { flex-wrap: wrap; position: relative; padding-right: 40px; }
      .fc-sync-text { flex: 1 1 calc(100% - 40px); }
      .fc-sync .fc-btn { margin-left: 34px; }
      .fc-sync-close { position: absolute; top: 10px; right: 8px; }
      .fc-health-cover { width: 100%; margin-left: 0; }
      .fc-cause > summary { grid-template-columns: 34px 1fr auto 20px; padding: 12px 16px; gap: 12px; }
      .fc-cause > summary .fc-tag { display: none; }
      .fc-cause-body { padding: 0 16px 16px; }
      .fc-samples .hide-sm { display: none; }
      .fc-search { width: 100%; margin-left: 0; }
      .fc-segment { width: 100%; overflow-x: auto; }
      .fc-termbar select.sp-form-control { min-width: 0; width: 100%; }
      .fc-termbar form { width: 100%; }

      /* Table becomes a card list */
      .fc-table thead { display: none; }
      .fc-table, .fc-table tbody { display: block; }
      .fc-table tbody tr {
        display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; padding: 16px; border-bottom: 1px solid var(--fc-row-line);
      }
      .fc-table td.fc-col-amt .fc-amt { font-size: .875rem; }
      .fc-table tbody td { padding: 0; border: 0; }
      .fc-table tbody td:first-child { box-shadow: none; }
      .fc-table tbody tr { box-shadow: inset 3px 0 0 var(--row-bar); }
      .fc-table td.fc-idx { display: none; }
      .fc-table td.fc-col-student { grid-column: 1 / 3; min-width: 0; }
      .fc-table td.fc-col-status { grid-column: 3; text-align: right; }
      .fc-table td.fc-col-class { display: none; }
      .fc-table td.fc-col-amt { text-align: left; }
      .fc-table td.fc-col-amt::before { content: attr(data-label); display: block; font-size: .6875rem; text-transform: uppercase; letter-spacing: .05em; color: var(--fc-text-muted); margin-bottom: 2px; }
      .fc-table td.fc-col-amt .fc-progress { margin-left: 0; }
      .fc-table td.fc-col-actions { grid-column: 1 / -1; padding-top: 10px; border-top: 1px dashed var(--fc-row-line); }
      .fc-table tbody tr .fc-icon-btn { border-color: var(--fc-border); color: var(--fc-text-2); }
      .fc-row-actions { justify-content: flex-start; }
      .fc-summary { grid-template-columns: 1fr; }
      .fc-metric { border-left: 0 !important; border-top: 1px solid var(--fc-border); }
      .fc-metric:first-child { border-top: 0; }
    }
    @media (prefers-reduced-motion: reduce) {
      .fc-bar span, .fc-cause-body { animation: none; }
    }
  </style>
@endsection

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">

    <div class="sp-page fc-page">

    <x-sp.page-header eyebrow="Payments" title="Fees collections" lede="What each student was billed, has paid and still owes this term.">
      <x-slot:actions>
        @unless($currentTerm)
          <span class="fc-term is-missing"><i class="bx bx-error-circle"></i> No term set</span>
        @endunless
        @can('can_upload_bulk_payments')
          <button class="sp-button sp-go" type="button" data-bs-toggle="modal" data-bs-target="#bulkPaymentUploadModal">
            <i class="bx bx-upload"></i> Bulk upload
          </button>
        @endcan
      </x-slot:actions>
    </x-sp.page-header>


    @php
      /*
       | Billing health diagnostics (read-only).
       | Finds active students with no fee charge (debit) for the viewed term and
       | explains the most likely reason, using the same matching rules as
       | FeesCalculationService (class level + section + student type segment).
       | TODO: move into FeesController once the backend is unfrozen.
       */
      $fcHealth = null;
      $fcReasonMap = [];
      try {
        if ($currentTerm) {
          $fcSchoolId = auth()->user()->school_id;
          $fcSchoolType = strtolower((string) \DB::table('schools')->where('id', $fcSchoolId)->value('type'));
          $fcIsPrimary = in_array($fcSchoolType, ['nursery-primary', 'primary']);
          $fcIsSecondary = $fcSchoolType === 'secondary';
          $fcNorm = fn ($v) => strtolower(trim((string) $v));

          $fcByLevel = [];
          foreach (\DB::table('fees_structures')->where('school_id', $fcSchoolId)->where('term_id', $currentTerm->id)
                     ->whereNull('deleted_at')->get(['class_level', 'scholar_type', 'scholar_segment', 'amount']) as $fs) {
            $fcByLevel[(string) $fs->class_level][$fcNorm($fs->scholar_type)][$fcNorm($fs->scholar_segment) ?: 'default'] = (float) $fs->amount;
          }

          $fcActive = \DB::table('students')->where('school_id', $fcSchoolId)->where('deactivated', 0)->count();

          $fcUnbilled = \DB::table('students as s')
            ->leftJoin('classes as c', 'c.id', '=', 's.class_id')
            ->where('s.school_id', $fcSchoolId)->where('s.deactivated', 0)
            ->whereNotExists(function ($q) use ($currentTerm) {
              $q->select(\DB::raw(1))->from('student_statements as st')
                ->whereColumn('st.student_id', 's.id')
                ->where('st.term_id', $currentTerm->id)
                ->where('st.transaction_type', 'debit');
            })
            ->orderBy('c.name')->orderBy('s.first_name')
            ->get(['s.id', 's.student_code', 's.legacy_code', 's.first_name', 's.surname', 's.section', 's.student_type', 'c.name as class_name', 'c.level as class_level']);

          $fcCauses = [];
          foreach ($fcUnbilled as $u) {
            $level = (string) ($u->class_level ?? '');
            $section = $fcNorm($u->section);
            $segment = $fcIsPrimary ? 'default' : ($fcNorm($u->student_type) ?: 'default');

            if ($level === '' || empty($fcByLevel[$level])) {
              $reason = 'no_level';
            } elseif ($section === '' ) {
              $reason = 'blank_section';
            } elseif (!isset($fcByLevel[$level][$section])) {
              $reason = 'section_mismatch';
            } elseif (!isset($fcByLevel[$level][$section][$segment])) {
              $reason = ($fcIsSecondary && $fcNorm($u->student_type) === '') ? 'no_type' : 'type_mismatch';
            } elseif ($fcByLevel[$level][$section][$segment] <= 0) {
              $reason = 'zero_structure';
            } else {
              $reason = 'never_billed';
            }

            $fcReasonMap[$u->id] = $reason;
            $fcCauses[$reason] ??= ['count' => 0, 'classes' => [], 'samples' => []];
            $fcCauses[$reason]['count']++;
            $cls = $u->class_name ?: 'No class';
            $fcCauses[$reason]['classes'][$cls] = ($fcCauses[$reason]['classes'][$cls] ?? 0) + 1;
            if (count($fcCauses[$reason]['samples']) < 8) {
              $fcCauses[$reason]['samples'][] = $u;
            }
          }

          $fcMeta = [
            'never_billed' => ['tone' => 'danger', 'icon' => 'bx-error-circle', 'label' => 'Action needed',
              'title' => 'Fee structure exists, but no charge was posted',
              'short' => 'Missed by billing',
              'text' => 'A matching fee structure with an amount exists for these students, yet no term fees were charged. They were probably added or moved class after the term opened. Run the fees sync to bill them.',
              'action' => 'sync'],
            'blank_section' => ['tone' => 'warning', 'icon' => 'bx-user-x', 'label' => 'Check records',
              'title' => 'Section is not set',
              'short' => 'No day/boarding section',
              'text' => 'Fee structures are matched on section (e.g. Day or Boarding). These students have none, so nothing can be charged. If that is intentional, no action is needed; otherwise set the section on the student profile.',
              'action' => 'profile'],
            'no_type' => ['tone' => 'warning', 'icon' => 'bx-id-card', 'label' => 'Check records',
              'title' => 'Student type is not set',
              'short' => 'No student type',
              'text' => 'Secondary schools match fees on student type (e.g. Local, International). These students have no type and there is no default structure to fall back on.',
              'action' => 'profile'],
            'no_level' => ['tone' => 'neutral', 'icon' => 'bx-layer', 'label' => 'Likely by design',
              'title' => 'No fee structure for their class',
              'short' => 'Class has no structure this term',
              'text' => 'Their class level has no fee structure for this term, so they are not charged. This is usually intentional (e.g. sponsored or non-fee classes). Add a structure if they should pay.',
              'action' => 'structures'],
            'section_mismatch' => ['tone' => 'neutral', 'icon' => 'bx-git-branch', 'label' => 'Likely by design',
              'title' => 'No structure for their section',
              'short' => 'Section has no structure',
              'text' => 'Their class has fee structures, but none for their section. Add one if this section should be billed.',
              'action' => 'structures'],
            'type_mismatch' => ['tone' => 'neutral', 'icon' => 'bx-category', 'label' => 'Likely by design',
              'title' => 'No structure for their student type',
              'short' => 'Student type has no structure',
              'text' => 'Their class and section have fee structures, but none for their student type.',
              'action' => 'structures'],
            'zero_structure' => ['tone' => 'neutral', 'icon' => 'bx-purchase-tag', 'label' => 'Likely by design',
              'title' => 'Matching structure is set to 0',
              'short' => 'Structure amount is 0',
              'text' => 'A fee structure matches these students but its amount is 0, so there is nothing to charge.',
              'action' => 'structures'],
          ];
          $fcOrder = array_keys($fcMeta);
          uksort($fcCauses, fn ($a, $b) => array_search($a, $fcOrder) <=> array_search($b, $fcOrder));
          foreach ($fcCauses as &$c) { arsort($c['classes']); } unset($c);

          $fcUnbilledCount = $fcUnbilled->count();
          $fcHealth = [
            'active' => $fcActive,
            'unbilled' => $fcUnbilledCount,
            'billed' => max(0, $fcActive - $fcUnbilledCount),
            'coverage' => $fcActive > 0 ? round(($fcActive - $fcUnbilledCount) / $fcActive * 100, 1) : 100,
            'causes' => $fcCauses,
            'meta' => $fcMeta,
            'needsAction' => collect($fcCauses)->keys()->intersect(['never_billed', 'blank_section', 'no_type'])->isNotEmpty(),
          ];
        }
      } catch (\Throwable $e) {
        report($e);
        $fcHealth = null;
        $fcReasonMap = [];
      }

      $fcTermLabel = $currentTerm ? ($currentTerm->type . ' ' . $currentTerm->academic_year) : 'this term';
      $fcRate = $totalExpectedFees > 0 ? min(100, round($totalPaidFees / $totalExpectedFees * 100, 1)) : 0;
      $fcStatus = request('status');
      $totalBroughtForward = $totalBroughtForward ?? 0;
      $totalAdjustments = $totalAdjustments ?? 0;
      $totalCredit = $totalCredit ?? 0;
      $creditCount = $creditCount ?? 0;
      // Signed amount: credit shows as a minus, money owed as a plain number.
      $fcSigned = fn ($v) => (round($v) < 0 ? '−' : '') . number_format(abs($v), 0);
      $fcActiveFilters = collect(request()->only(['search', 'level_name', 'name', 'status', 'start_date', 'end_date']))->filter(fn ($v) => filled($v))->count();
      $fcPageUnbilled = 0;
      foreach ($studentsData as $d) {
        if ($d['student'] && (isset($fcReasonMap[$d['student']->id]) || ($d['total_amount_due'] <= 0 && $d['paid_amount'] <= 0 && $d['brought_forward'] >= 0))) { $fcPageUnbilled++; }
      }
    @endphp

    <div class="fc">


    {{-- Fees structure discrepancy notice (shown by checkFeesStructureSync) --}}
    @can('manage fees')
      <div id="fees-sync-alert" class="fc-sync" style="display: none;" role="status">
        <i class="bx bx-sync"></i>
        <div class="fc-sync-text">
          <strong><span id="fees-sync-count">0</span> students</strong> have fees that no longer match the current fee structure.
        </div>
        <a href="{{ route('fees.structure-sync.index') }}" class="fc-btn is-primary"><i class="bx bx-sync"></i> Review &amp; sync</a>
        <button type="button" class="fc-sync-close" onclick="this.parentElement.style.display='none'" aria-label="Dismiss"><i class="bx bx-x"></i></button>
      </div>
    @endcan

    @if(isset($termWarning) && $termWarning)
      <div class="spn-note spn-warning sp-mb-4" role="status">
        <i class="bx bx-error"></i>
        <div><strong>Term notice.</strong> {{ $termWarning }}</div>
      </div>
    @endif

    @php
      // Active filters, as removable chips. Each chip's link drops its own keys.
      $fcClassPick = (string) request('class', '');
      $fcClassLabel = null;
      foreach ($classPicker ?? [] as $lvl => $g) {
        if ($fcClassPick === $g['value']) { $fcClassLabel = 'All ' . $lvl; }
        elseif (isset($g['streams'][$fcClassPick])) { $fcClassLabel = $g['streams'][$fcClassPick]; }
      }
      $fcStatusLabels = ['not_billed' => 'Not billed', 'not_paid_yet' => 'Not paid', 'partial' => 'Partly paid', 'paid' => 'Paid'];
      $fcFmtDate = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('j M') : null;
      $fcChips = [];
      if ($fcClassLabel) { $fcChips[] = ['label' => $fcClassLabel, 'drop' => ['class']]; }
      if (isset($fcStatusLabels[$fcStatus ?? ''])) { $fcChips[] = ['label' => $fcStatusLabels[$fcStatus], 'drop' => ['status']]; }
      if (request('start_date') || request('end_date')) {
        $fcChips[] = ['label' => 'Paid ' . (request('start_date') && request('end_date') ? $fcFmtDate(request('start_date')) . ' – ' . $fcFmtDate(request('end_date'))
          : (request('start_date') ? 'from ' . $fcFmtDate(request('start_date')) : 'up to ' . $fcFmtDate(request('end_date')))), 'drop' => ['start_date', 'end_date']];
      }
      if (filled(request('search'))) { $fcChips[] = ['label' => '“' . request('search') . '”', 'drop' => ['search']]; }
      // Older links still work: level_name / name from the old filter panel.
      if (filled(request('level_name'))) { $fcChips[] = ['label' => request('level_name'), 'drop' => ['level_name']]; }
      if (filled(request('name'))) { $fcChips[] = ['label' => 'Stream ' . request('name'), 'drop' => ['name']]; }
      $fcDrop = fn (array $keys) => route('fees.index', collect(request()->query())->except(array_merge($keys, ['page']))->filter(fn ($v) => filled($v))->all());
      $fcScope = collect($fcChips)->pluck('label')->implode(' · ');
    @endphp

    <p class="fc-scope" role="status">
      @if($fcChips)
        <i class="bx bx-filter-alt" aria-hidden="true"></i> Figures and the chart below are for <strong>{{ $fcScope }}</strong> in {{ $fcTermLabel }}.
        <a href="{{ route('fees.index', collect(request()->query())->only(['per_page'])->all()) }}">Show the whole school</a>
      @else
        <i class="bx bx-buildings" aria-hidden="true"></i> Whole school · {{ $fcTermLabel }}
      @endif
    </p>

    {{-- Collection summary --}}
    <section class="fc-card fc-summary" aria-label="Collection summary">
      <div class="fc-metric">
        <div class="fc-eyebrow">Collected</div>
        <div class="fc-metric-value num">{{ number_format($totalPaidFees, 0) }}<small>UGX</small></div>
        <div class="fc-rate">
          <div class="fc-rate-head">
            <span>Collection rate</span>
            <strong class="num">{{ rtrim(rtrim(number_format($fcRate, 1), '0'), '.') }}%</strong>
          </div>
          <div class="fc-bar" role="img" aria-label="{{ $fcRate }}% of expected fees collected">
            <span class="is-good" style="width: {{ $fcRate }}%"></span>
          </div>
          <div class="fc-metric-sub">of <span class="num">{{ number_format($totalExpectedFees, 0) }}</span> expected</div>
        </div>
      </div>
      <div class="fc-metric is-owing">
        <div class="fc-eyebrow">Outstanding</div>
        <div class="fc-metric-value num">{{ number_format($totalBalance, 0) }}</div>
        <div class="fc-metric-sub">
          Still to be collected
          @if($totalCredit > 0)
            <br><span class="num">{{ number_format($totalCredit, 0) }}</span> held as credit by {{ number_format($creditCount) }} {{ \Illuminate\Support\Str::plural('student', $creditCount) }}
          @endif
        </div>
      </div>
      <div class="fc-metric">
        <div class="fc-eyebrow">Billed this term</div>
        <div class="fc-metric-value num">{{ number_format($totalTermFees + $totalAdjustments, 0) }}</div>
        <div class="fc-metric-sub">
          @if(round($totalAdjustments) != 0)
            <span class="num">{{ number_format($totalTermFees, 0) }}</span> term fees, <span class="num">{{ $fcSigned($totalAdjustments) }}</span> adjustments<br>
          @else
            Term fees charged<br>
          @endif
          @if(round($totalBroughtForward) != 0)
            plus <span class="num">{{ $fcSigned($totalBroughtForward) }}</span> brought forward
          @endif
        </div>
      </div>
      <div class="fc-metric">
        <div class="fc-eyebrow">Students @if($fcChips)<span class="fc-eyebrow-note">· whole school</span>@endif</div>
        <div class="fc-metric-value num">{{ number_format($fcHealth['active'] ?? $studentsCount) }}</div>
        @if($fcHealth)
          <div class="fc-split">
            <span><i class="fc-dot is-good"></i><span class="num">{{ number_format($fcHealth['billed']) }}</span> billed</span>
            <span><i class="fc-dot is-warn"></i><span class="num">{{ number_format($fcHealth['unbilled']) }}</span> not billed</span>
          </div>
        @else
          <div class="fc-metric-sub">Active students</div>
        @endif
      </div>
    </section>

    {{-- Collections by week: adds up to Collected above, follows the filters --}}
    @if(!empty($weekly))
      @include('content.fees.partials.weekly-collections', ['weekly' => $weekly, 'filtered' => !empty($activeFilters)])
    @endif

    {{-- Billing health: only shown when some active students have no term fees --}}
    @if($fcHealth && $fcHealth['unbilled'] > 0)
        <section class="fc-card fc-health" id="fcHealth" aria-labelledby="fcHealthTitle">
          <button type="button" class="fc-health-close" onclick="this.closest('.fc-health').remove()" aria-label="Dismiss billing notice" title="Dismiss"><i class="bx bx-x"></i></button>
          <div class="fc-health-head">
            <div class="fc-health-icon"><i class="bx bx-info-circle"></i></div>
            <div>
              <div class="fc-eyebrow">Billing health</div>
              <h2 class="fc-health-title" id="fcHealthTitle">
                <span class="num">{{ number_format($fcHealth['unbilled']) }}</span> of <span class="num">{{ number_format($fcHealth['active']) }}</span>
                active students have no fees for {{ $fcTermLabel }}
              </h2>
              <p class="fc-health-text">
                Some of this is by design. Each group below explains why, so you can tell intentional gaps from students who were missed.
                @unless($fcHealth['needsAction'])
                  <strong>Nothing here looks like a mistake.</strong>
                @endunless
              </p>
            </div>
            <div class="fc-health-cover">
              <div class="fc-rate">
                <div class="fc-rate-head"><span>Billing coverage</span><strong class="num">{{ $fcHealth['coverage'] }}%</strong></div>
                <div class="fc-bar" role="img" aria-label="{{ $fcHealth['coverage'] }}% of active students billed">
                  <span class="is-good" style="width: {{ $fcHealth['coverage'] }}%"></span>
                </div>
              </div>
            </div>
          </div>

          <div class="fc-causes">
            @foreach($fcHealth['causes'] as $key => $cause)
              @php $m = $fcHealth['meta'][$key]; @endphp
              <details class="fc-cause fc-tone-{{ $m['tone'] }}" @if($loop->first && $m['tone'] !== 'neutral') open @endif>
                <summary>
                  <span class="fc-cause-icon"><i class="bx {{ $m['icon'] }}"></i></span>
                  <span>
                    <span class="fc-cause-title">{{ $m['title'] }}</span>
                    <span class="fc-cause-short d-block">{{ $m['short'] }}</span>
                  </span>
                  <span class="fc-tag is-{{ $m['tone'] }}">{{ $m['label'] }}</span>
                  <span class="fc-cause-count num">{{ number_format($cause['count']) }}<small>{{ \Illuminate\Support\Str::plural('student', $cause['count']) }}</small></span>
                  <i class="bx bx-chevron-down fc-chevron" aria-hidden="true"></i>
                </summary>
                <div class="fc-cause-body">
                  <p>{{ $m['text'] }}</p>
                  <div class="fc-chips">
                    <span>Classes:</span>
                    @foreach(array_slice($cause['classes'], 0, 10, true) as $cls => $n)
                      <span class="fc-chip">{{ $cls }} · <span class="num">{{ $n }}</span></span>
                    @endforeach
                    @if(count($cause['classes']) > 10)
                      <span class="fc-more">+{{ count($cause['classes']) - 10 }} more</span>
                    @endif
                  </div>
                  <table class="fc-samples">
                    <thead>
                      <tr><th>Code</th><th>Student</th><th>Class</th><th class="hide-sm">Section</th><th class="hide-sm">Type</th><th></th></tr>
                    </thead>
                    <tbody>
                      @foreach($cause['samples'] as $s)
                        <tr>
                          <td><span class="fc-code">{{ $s->student_code ?: $s->legacy_code ?: '—' }}</span></td>
                          <td><a href="{{ route('students.show', $s->id) }}">{{ $s->first_name }} {{ $s->surname }}</a></td>
                          <td>{{ $s->class_name ?: '—' }}</td>
                          <td class="hide-sm">@if(filled($s->section)){{ $s->section }}@else<span class="fc-blank">not set</span>@endif</td>
                          <td class="hide-sm">@if(filled($s->student_type)){{ $s->student_type }}@else<span class="fc-blank">not set</span>@endif</td>
                          <td class="r">
                            @if($m['action'] === 'profile')
                              <a href="{{ route('students.edit', $s->id) }}" class="fc-icon-btn" title="Edit student" aria-label="Edit {{ $s->first_name }}"><i class="bx bx-edit-alt"></i></a>
                            @endif
                            <a href="{{ route('students.statements', $s->id) }}" class="fc-icon-btn" title="View statement" aria-label="Statement for {{ $s->first_name }}"><i class="bx bx-file-blank"></i></a>
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                  <div class="fc-actions">
                    @if($m['action'] === 'sync')
                      @can('manage fees')
                        <a href="{{ route('fees.structure-sync.index') }}" class="fc-btn is-primary"><i class="bx bx-sync"></i> Open fees sync</a>
                      @endcan
                    @elseif($m['action'] === 'structures')
                      <a href="{{ route('feesStructures.index') }}" class="fc-btn"><i class="bx bx-layer"></i> Review fee structures</a>
                    @endif
                    @if($cause['count'] > count($cause['samples']))
                      <span class="fc-more">Showing {{ count($cause['samples']) }} of {{ number_format($cause['count']) }}</span>
                    @endif
                  </div>
                </div>
              </details>
            @endforeach
          </div>
          <div class="fc-health-foot">
            <i class="bx bx-info-circle"></i>
            School-wide for {{ $fcTermLabel }}, regardless of the filters below. A student counts as billed once a term charge is on their statement.
          </div>
        </section>
    @endif

    {{-- Student fees table --}}
    <section class="fc-card fc-table-card" id="fcTableCard" aria-labelledby="fcTableTitle">
      {{-- One filter bar: every change applies straight away and stays in the link. --}}
      <div class="fcf" id="fcFilters">
        <form class="fcf-row" method="GET" action="{{ route('fees.index') }}" id="fcFilterForm" role="search" aria-label="Filter students">
          @foreach(request()->only(['status', 'per_page', 'sort', 'direction']) as $key => $value)
            @if(filled($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
          @endforeach
          <span class="fcf-term" title="Fees on this page are for the current term"><i class="bx bx-calendar" aria-hidden="true"></i> {{ $fcTermLabel }}</span>
          <label class="fcf-field">
            <span class="visually-hidden">Class</span>
            <select name="class" class="fcf-ctl" data-autosubmit>
              <option value="">All classes</option>
              @foreach($classPicker ?? [] as $lvl => $g)
                <optgroup label="{{ $lvl }}">
                  <option value="{{ $g['value'] }}" @selected($fcClassPick === $g['value'])>All {{ $lvl }}</option>
                  @if(count($g['streams']) > 1)
                    @foreach($g['streams'] as $id => $label)
                      <option value="{{ $id }}" @selected($fcClassPick === (string) $id)>{{ $label }}</option>
                    @endforeach
                  @endif
                </optgroup>
              @endforeach
            </select>
          </label>
          <fieldset class="fcf-dates">
            <legend class="fcf-legend">Paid between</legend>
            <select class="fcf-ctl fcf-preset" id="fcDatePreset" aria-label="Payment dates">
              <option value="">Any time</option>
              <option value="week">This week</option>
              <option value="month">This month</option>
              <option value="term">This term</option>
              <option value="custom">Pick dates…</option>
            </select>
            <span class="fcf-range" id="fcDateRange" @if(!request('start_date') && !request('end_date')) hidden @endif>
              <input type="date" name="start_date" class="fcf-ctl" value="{{ request('start_date') }}" aria-label="Paid from" data-autosubmit>
              <span aria-hidden="true">–</span>
              <input type="date" name="end_date" class="fcf-ctl" value="{{ request('end_date') }}" aria-label="Paid up to" data-autosubmit>
            </span>
          </fieldset>
          <label class="fc-search">
            <i class="bx bx-search" aria-hidden="true"></i>
            <span class="visually-hidden">Search students</span>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Name or code" autocomplete="off">
          </label>
        </form>
        <nav class="fc-segment" aria-label="Payment status">
          @foreach(['' => 'All', 'not_billed' => 'Not billed', 'not_paid_yet' => 'Not paid', 'partial' => 'Partly paid', 'paid' => 'Paid'] as $val => $lbl)
            <a href="{{ request()->fullUrlWithQuery(['status' => $val ?: null, 'page' => null]) }}"
               class="{{ (string) $fcStatus === (string) $val ? 'is-active' : '' }}"
               @if((string) $fcStatus === (string) $val) aria-current="page" @endif>{{ $lbl }}</a>
          @endforeach
        </nav>
        @if($fcChips)
          <div class="fcf-chips" aria-label="Active filters">
            @foreach($fcChips as $chip)
              <a class="fcf-chip" href="{{ $fcDrop($chip['drop']) }}" aria-label="Remove filter {{ $chip['label'] }}">{{ $chip['label'] }} <i class="bx bx-x" aria-hidden="true"></i></a>
            @endforeach
            <a class="fcf-clear" href="{{ route('fees.index', collect(request()->query())->only(['per_page'])->all()) }}">Clear all</a>
          </div>
        @endif
      </div>

      <div class="fc-toolbar">
        <h2 class="fc-toolbar-title" id="fcTableTitle">Student fees <span class="num">{{ number_format($paginationInfo['total'] ?? $studentsCount) }} {{ \Illuminate\Support\Str::plural('student', $paginationInfo['total'] ?? $studentsCount) }}</span></h2>
        <a class="fc-btn fcf-export" href="{{ route('fees.export-balances', request()->except(['page', 'per_page'])) }}">
          <i class="bx bx-export" aria-hidden="true"></i> Export {{ $fcChips ? 'these' : 'all' }} {{ number_format($paginationInfo['total'] ?? $studentsCount) }}
        </a>
      </div>

      <div class="table-responsive">
        <table class="fc-table" id="fcTable">
          <thead>
            <tr>
              <th class="fc-idx">#</th>
              <th>Student</th>
              <th>Class</th>
              <th class="r">
                <span data-bs-toggle="tooltip" title="Balance from the previous term. A minus is credit the student already had, used against this term.">
                  Brought fwd&nbsp;<i class="bx bx-info-circle"></i>
                </span>
              </th>
              <th class="r">
                <span data-bs-toggle="tooltip" title="Fees charged for this term only">
                  Term fees&nbsp;<i class="bx bx-info-circle"></i>
                </span>
              </th>
              <th class="r">
                <span data-bs-toggle="tooltip" title="Fee adjustments this term. A minus is a reduction.">
                  Adjustments&nbsp;<i class="bx bx-info-circle"></i>
                </span>
              </th>
              <th class="r">Paid</th>
              <th class="r">
                <span data-bs-toggle="tooltip" title="Brought fwd + Term fees + Adjustments − Paid. A minus is credit carried into next term.">
                  Balance&nbsp;<i class="bx bx-info-circle"></i>
                </span>
              </th>
              <th>Status</th>
              <th class="r"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @forelse($studentsData as $data)
              @if($data['student'])
                @php
                  $st = $data['student'];
                  $fcReason = $fcReasonMap[$st->id] ?? null;
                  $isUnbilled = $fcReason || ($data['total_amount_due'] <= 0 && $data['paid_amount'] <= 0 && $data['brought_forward'] >= 0);
                  $bal = round($data['balance']);
                  if ($isUnbilled) { $pill = ['is-unbilled', 'Not billed']; }
                  elseif ($bal < 0) { $pill = ['is-credit', 'In credit']; }
                  elseif ($bal == 0) { $pill = ['is-paid', 'Paid']; }
                  elseif ($data['paid_amount'] > 0) { $pill = ['is-partial', 'Partial']; }
                  else { $pill = ['is-unpaid', 'Unpaid']; }
                  $pct = $data['expected_amount'] > 0 ? min(100, round($data['paid_amount'] / $data['expected_amount'] * 100)) : ($data['paid_amount'] > 0 ? 100 : 0);
                @endphp
                <tr class="{{ $isUnbilled ? 'is-unbilled' : 'rs-'.substr($pill[0], 3) }}">
                  <td class="fc-idx num">{{ $showAll ? $loop->iteration : ($paginationInfo['firstItem'] + $loop->index) }}</td>
                  <td class="fc-col-student">
                    <div class="fc-student">
                      <div class="fc-avatar av-{{ ($st->id % 5) + 1 }}" aria-hidden="true">{{ substr($st->first_name, 0, 1) }}{{ substr($st->surname, 0, 1) }}</div>
                      <div style="min-width:0">
                        <a href="{{ route('students.show', $st->id) }}" class="fc-student-name">{{ \Illuminate\Support\Str::title(mb_strtolower($st->first_name.' '.$st->surname)) }}</a>
                        <div class="fc-student-sub">
                          @if($st->other_names)<span>{{ \Illuminate\Support\Str::title(mb_strtolower($st->other_names)) }}</span>@endif
                          <span class="fc-code d-none d-md-inline">{{ $data['display_code'] }}</span>
                          <span class="d-md-none">{{ $data['level'] }} · {{ $data['display_code'] }}</span>
                          @if($fcReason && isset($fcHealth['meta'][$fcReason]))
                            <span class="fc-tag is-{{ $fcHealth['meta'][$fcReason]['tone'] }}" title="{{ $fcHealth['meta'][$fcReason]['title'] }}">{{ $fcHealth['meta'][$fcReason]['short'] }}</span>
                          @elseif(empty($st->student_type) && isset($st->school) && $st->school->type === 'secondary')
                            <span class="fc-tag is-warning">No student type</span>
                          @endif
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="fc-col-class"><span class="fc-class">{{ $data['level'] }}</span></td>
                  <td class="r fc-col-amt" data-label="Brought fwd">
                    @if(round($data['brought_forward']) == 0)<span class="fc-amt is-zero">—</span>
                    @else<span class="fc-amt num {{ $data['brought_forward'] < 0 ? 'is-good' : '' }}" title="{{ $data['brought_forward'] < 0 ? 'Credit from the previous term' : 'Owed from the previous term' }}">{{ $fcSigned($data['brought_forward']) }}</span>@endif
                  </td>
                  <td class="r fc-col-amt" data-label="Term fees">
                    @if(round($data['term_fees']) == 0)<span class="fc-amt is-zero">—</span>@else<span class="fc-amt num">{{ number_format($data['term_fees'], 0) }}</span>@endif
                  </td>
                  <td class="r fc-col-amt" data-label="Adjustments">
                    @if(round($data['adjustments_net']) == 0)<span class="fc-amt is-zero">—</span>
                    @else<span class="fc-amt num">{{ $fcSigned($data['adjustments_net']) }}</span>@endif
                  </td>
                  <td class="r fc-col-amt" data-label="Paid">
                    <span class="fc-amt num {{ $data['paid_amount'] > 0 ? 'is-good' : 'is-zero' }}">{{ number_format($data['paid_amount'], 0) }}</span>
                    @if(!$isUnbilled && $data['paid_amount'] > 0)<div class="fc-progress" aria-hidden="true"><span style="width: {{ $pct }}%"></span></div>@endif
                  </td>
                  <td class="r fc-col-amt" data-label="Balance">
                    @if($isUnbilled)<span class="fc-amt is-zero">—</span>
                    @else<span class="fc-amt num {{ $bal > 0 ? 'is-owing' : 'is-good' }}" @if($bal < 0) title="Credit carried into next term" @endif>{{ $fcSigned($data['balance']) }}</span>@endif
                  </td>
                  <td class="fc-col-status"><span class="fc-pill {{ $pill[0] }}">{{ $pill[1] }}</span></td>
                  <td class="r fc-col-actions">
                    <div class="fc-row-actions">
                      @can('view reports|view-academic-reports')
                        <button type="button" class="fc-icon-btn is-pay pay-fees-btn" data-student-id="{{ $st->id }}" title="Pay fees" aria-label="Pay fees for {{ $st->first_name }}"><i class="bx bx-dollar-circle"></i></button>
                      @endcan
                      <a class="fc-icon-btn" href="{{ route('students.statements', $st->id) }}" title="View statement" aria-label="Statement for {{ $st->first_name }}"><i class="bx bx-file-blank"></i></a>
                      @can('view reports|view-academic-reports')
                        <button type="button" class="fc-icon-btn" data-bs-toggle="modal" data-bs-target="#creditDebitModal" data-student-id="{{ $st->id }}" data-student-name="{{ trim($st->first_name . ' ' . $st->last_name) }}" title="Fees adjustment" aria-label="Adjust fees for {{ $st->first_name }}"><i class="bx bx-slider"></i></button>
                      @endcan
                    </div>
                  </td>
                </tr>
              @endif
            @empty
              <tr><td colspan="10"><div class="fc-empty"><i class="bx bx-search-alt"></i>No students match these filters.</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="sp-table-footer">
        <div class="sp-per-page">
          <label>Show:</label>
          <select id="pagination-length">
            @foreach($pageSizes as $size)
              <option value="{{ $size }}" {{ request('per_page', 25) == $size ? 'selected' : '' }}>{{ $size === 'all' ? 'All' : $size }}</option>
            @endforeach
          </select>
          <span>entries</span>
        </div>
        <div class="sp-pagination-info">
          @if($showAll)
            Showing all <strong>{{ $studentsCount }}</strong> entries
          @else
            Showing <strong>{{ $paginationInfo['firstItem'] ?? 0 }}</strong> to
            <strong>{{ $paginationInfo['lastItem'] ?? 0 }}</strong> of
            <strong>{{ $paginationInfo['total'] }}</strong> entries
          @endif
        </div>
        @if(!$showAll && $students instanceof LengthAwarePaginator)
          <div class="sp-pagination">{{ $students->onEachSide(1)->links('vendor.pagination.custom-bootstrap') }}</div>
        @endif
      </div>
    </section>

    </div>{{-- /.fc --}}

    </div>{{-- /.sp-page --}}
  </div>

  <!-- Pay Fees Modals -->
  @if($studentsData)
    @foreach($studentsData as $data)
      @if($data['student'])
        <div class="modal fade sp-dialog" id="payFeesModal-{{ $data['student']->id }}" tabindex="-1">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">
                  <i class="bx bx-dollar-circle"></i> Record Payment
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <div class="sp-modal-form">
                  <div class="sp-info-box">
                    <h4><i class="bx bx-user"></i> {{ $data['student']->getFullNameAttribute() }}</h4>
                    <p><strong>Current Balance:</strong> UGX {{ $data['balance'] < 0 ? number_format(abs($data['balance']), 0) . ' credit' : number_format($data['balance'], 0) }}</p>
                  </div>

                  <form method="POST" action="{{ route('fees.pay', ['studentId' => $data['student']->id]) }}"
                        data-sp-confirm="The payment goes onto the student's fee statement and changes the balance."
                        data-sp-confirm-level="strong" data-sp-confirm-title="Record this payment?"
                        data-sp-confirm-button="Record payment"
                        data-sp-confirm-note="Check the amount. A wrong payment has to be reversed by an adjustment."
                        data-sp-confirm-summary="{{ json_encode([["Student", $data['student']->getFullNameAttribute()], ["Balance now", "UGX " . ($data['balance'] < 0 ? number_format(abs($data['balance']), 0) . " credit" : number_format($data['balance'], 0))]]) }}"
                        data-sp-confirm-fields='[["Amount","amount_paid","money"],["Date","payment_date"],["Type","transaction_type"]]'>
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $data['student']->id }}">

                    <div class="sp-form-group">
                      <label class="sp-form-label">Amount Being Paid (UGX) <span class="required">*</span></label>
                      <input type="number" name="amount_paid" class="sp-form-control" min="1000" step="any" required
                             placeholder="Enter amount">
                    </div>

                    <div class="sp-form-group">
                      <label class="sp-form-label">Payment Date <span class="required">*</span></label>
                      <input type="date" name="payment_date" class="sp-form-control" required
                             value="{{ date('Y-m-d') }}">
                    </div>

                    <div class="sp-form-group">
                      <label class="sp-form-label">Transaction Type <span class="required">*</span></label>
                      <select name="transaction_type" class="sp-form-control sp-form-select" required>
                        <option value="">Select Transaction Type</option>
                        <option value="PAID AT SACCO">PAID AT SACCO</option>
                        <option value="CASH PAYMENT">CASH PAYMENT</option>
                        <option value="BANK DEPOSITED">BANK DEPOSITED</option>
                      </select>
                    </div>

                    <div class="sp-form-group" data-pay-ref hidden>
                      <label class="sp-form-label"><span data-pay-ref-label>Slip / transaction no.</span> <span class="required">*</span></label>
                      <input type="text" name="external_ref" class="sp-form-control" maxlength="100" autocomplete="off"
                             placeholder="As printed on the slip">
                    </div>

                    <div class="sp-form-group">
                      <label class="sp-form-label">Paid by <span class="text-muted fw-normal">(shown on the receipt)</span></label>
                      <input type="text" name="payer_name" class="sp-form-control" maxlength="120" autocomplete="off"
                             placeholder="{{ $data['student']->parent_guardian ?: 'Parent or guardian name' }}">
                    </div>

                    <div class="sp-form-group">
                      <label class="sp-form-label">Payer phone <span class="text-muted fw-normal">(optional)</span></label>
                      <input type="tel" name="payer_phone" class="sp-form-control" maxlength="30" autocomplete="off" placeholder="07XX XXX XXX">
                    </div>

                    <div class="sp-form-group">
                      <label class="sp-form-label">Narration <span class="required">*</span></label>
                      <textarea name="narration" class="sp-form-control sp-form-textarea" required
                                placeholder="Enter payment details..."></textarea>
                    </div>

                    <div class="sp-flex sp-justify-end sp-gap-3">
                      <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="sp-button sp-go">Record Payment</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      @endif
    @endforeach
  @endif

  <!-- Fees Adjustment Modal -->
  <div class="modal fade sp-dialog" id="creditDebitModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bx bx-edit"></i> Fees Adjustment
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="sp-modal-form">
            <form action="{{ route('fees.applyTransaction') }}" method="POST" id="creditDebitForm"
                  data-sp-confirm="The adjustment goes onto the student's fee statement straight away."
                  data-sp-confirm-level="strong" data-sp-confirm-title="Apply this fee adjustment?"
                  data-sp-confirm-button="Apply adjustment"
                  data-sp-confirm-note="Check the amount and direction before you apply it."
                  data-sp-confirm-fields='[["Adjustment","transaction_type"],["Direction","custom_adjustment_type"],["Amount","custom_amount","money"],["Description","custom_description"],["Date","payment_date"]]'>
              @csrf
              <input type="hidden" id="student_id" name="student_id" value="">
              <input type="hidden" id="school_id" name="school_id" value="{{ auth()->user()->school_id }}">

              <!-- Information Box -->
              <div class="sp-info-box">
                <h4><i class="bx bx-info-circle"></i> Fee Adjustment Information</h4>
                <p>Use this form to apply fee adjustments to student accounts:</p>
                <ul>
                  <li><strong>Increment:</strong> Adds charges to the student's account (increases balance owed)</li>
                  <li><strong>Decrement:</strong> Reduces charges or applies credits (decreases balance owed)</li>
                  <li><strong>Predefined Adjustments:</strong> Use school-configured adjustment types with preset
                    amounts
                  </li>
                  <li><strong>Custom Adjustments:</strong> Create one-time adjustments with custom amounts and
                    descriptions
                  </li>
                </ul>
              </div>

              <!-- Adjustment Type Selection -->
              {{--              <div class="sp-form-group">--}}
              {{--                <label class="sp-form-label">Adjustment Type <span class="required">*</span></label>--}}
              {{--                <select name="transaction_type" id="transaction_type" class="sp-form-control sp-form-select" required>--}}
              {{--                  <option value="" disabled selected>Select Adjustment Type</option>--}}

              {{--                  --}}{{--                  @if($adjustments['increaseFees']->isNotEmpty() || $adjustments['decreaseFees']->isNotEmpty())--}}
              {{--                  @php--}}
              {{--                    $hasIncreaseFees = is_array($adjustments['increaseFees'])--}}
              {{--                        ? count($adjustments['increaseFees']) > 0--}}
              {{--                        : $adjustments['increaseFees']->isNotEmpty();--}}

              {{--                    $hasDecreaseFees = is_array($adjustments['decreaseFees'])--}}
              {{--                        ? count($adjustments['decreaseFees']) > 0--}}
              {{--                        : $adjustments['decreaseFees']->isNotEmpty();--}}
              {{--                  @endphp--}}

              {{--                  @if($hasIncreaseFees || $hasDecreaseFees)--}}
              {{--                    --}}{{--                    @if($adjustments['increaseFees']->isNotEmpty())--}}
              {{--                    @if($hasIncreaseFees)--}}
              {{--                      <optgroup label="📈 Predefined Fee Increases">--}}
              {{--                        @foreach($adjustments['increaseFees'] as $id => $details)--}}
              {{--                          <option value="{{ $id }}">--}}
              {{--                            {{ $details['name'] }} (UGX {{ number_format($details['amount'], 0) }})--}}
              {{--                          </option>--}}
              {{--                        @endforeach--}}
              {{--                      </optgroup>--}}
              {{--                    @endif--}}

              {{--                    --}}{{--                    @if($adjustments['decreaseFees']->isNotEmpty())--}}
              {{--                    @if($hasDecreaseFees)--}}
              {{--                      <optgroup label="📉 Predefined Fee Decreases">--}}
              {{--                        @foreach($adjustments['decreaseFees'] as $id => $details)--}}
              {{--                          <option value="{{ $id }}">--}}
              {{--                            {{ $details['name'] }} (UGX {{ number_format($details['amount'], 0) }})--}}
              {{--                          </option>--}}
              {{--                        @endforeach--}}
              {{--                      </optgroup>--}}
              {{--                    @endif--}}

              {{--                    <optgroup label="✏️ Custom Adjustments">--}}
              {{--                      <option value="custom">Custom Adjustment (Set your own amount)</option>--}}
              {{--                    </optgroup>--}}
              {{--                  @else--}}
              {{--                    <optgroup label="✏️ Custom Adjustments">--}}
              {{--                      <option value="custom">Custom Adjustment (Set your own amount)</option>--}}
              {{--                    </optgroup>--}}
              {{--                  @endif--}}
              {{--                </select>--}}

              {{--                @if($adjustments['increaseFees']->isEmpty() && $adjustments['decreaseFees']->isEmpty())--}}
              {{--                  <div class="sp-form-hint">--}}
              {{--                    <i class="bx bx-bulb"></i>--}}
              {{--                    No predefined adjustments available. You can create custom adjustments or set up predefined--}}
              {{--                    adjustments in Fee Structures.--}}
              {{--                  </div>--}}
              {{--                @endif--}}
              {{--              </div>--}}

              <!-- Adjustment Type Selection -->
              <div class="sp-form-group">
                <label class="sp-form-label">Adjustment Type <span class="required">*</span></label>
                <select name="transaction_type" id="transaction_type" class="sp-form-control sp-form-select" required>
                  <option value="" disabled selected>Select Adjustment Type</option>

                  @php
                    $hasIncreaseFees = !empty($adjustments['increaseFees']);
                    $hasDecreaseFees = !empty($adjustments['decreaseFees']);
                  @endphp

                  @if($hasIncreaseFees || $hasDecreaseFees)
                    @if($hasIncreaseFees)
                      <optgroup label="📈 Predefined Fee Increases">
                        @foreach($adjustments['increaseFees'] as $id => $details)
                          <option value="{{ $id }}">
                            {{ $details['name'] }} (UGX {{ number_format($details['amount'], 0) }})
                          </option>
                        @endforeach
                      </optgroup>
                    @endif

                    @if($hasDecreaseFees)
                      <optgroup label="📉 Predefined Fee Decreases">
                        @foreach($adjustments['decreaseFees'] as $id => $details)
                          <option value="{{ $id }}">
                            {{ $details['name'] }} (UGX {{ number_format($details['amount'], 0) }})
                          </option>
                        @endforeach
                      </optgroup>
                    @endif

                    <optgroup label="✏️ Custom Adjustments">
                      <option value="custom">Custom Adjustment (Set your own amount)</option>
                    </optgroup>
                  @else
                    <optgroup label="✏️ Custom Adjustments">
                      <option value="custom">Custom Adjustment (Set your own amount)</option>
                    </optgroup>
                  @endif
                </select>

                @if(!$hasIncreaseFees && !$hasDecreaseFees)
                  <div class="sp-form-hint">
                    <i class="bx bx-bulb"></i> No predefined adjustments available. You can create custom adjustments or
                    set up predefined adjustments in Fee Structures.
                  </div>
                @endif
              </div>

              <!-- Custom Adjustment Fields -->
              <div id="custom-adjustment-fields" style="display: none;">
                <div class="sp-adjustment-card">
                  <div class="sp-adjustment-card-header">
                    <h4><i class="bx bx-edit"></i> Custom Adjustment Details</h4>
                  </div>
                  <div class="sp-adjustment-card-body">
                    <div class="sp-adjustment-warning">
                      <i class="bx bx-error"></i>
                      <span><strong>Important:</strong> Custom adjustments will be applied immediately. Double-check the amount and type before submitting.</span>
                    </div>

                    <div class="row">
                      <div class="col-md-6">
                        <div class="sp-form-group">
                          <label class="sp-form-label">Adjustment Direction <span class="required">*</span></label>
                          <select name="custom_adjustment_type" id="custom_adjustment_type"
                                  class="sp-form-control sp-form-select">
                            <option value="" disabled selected>Select Type</option>
                            <option value="increment">➕ Increment (Add charges)</option>
                            <option value="decrement">➖ Decrement (Add credits)</option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="sp-form-group">
                          <label class="sp-form-label">Amount (UGX) <span class="required">*</span></label>
                          <input type="number" name="custom_amount" id="custom_amount" class="sp-form-control" min="0"
                                 max="99999999" step="1" placeholder="Enter amount">
                          <div class="sp-form-hint">Enter amount without commas. Maximum: 99,999,999</div>
                        </div>
                      </div>
                    </div>

                    <div class="sp-form-group">
                      <label class="sp-form-label">Description <span class="required">*</span></label>
                      <input type="text" name="custom_description" id="custom_description" class="sp-form-control"
                             maxlength="255" placeholder="Enter a clear description for this adjustment">
                      <div class="sp-form-hint">This will appear on the student's fee statement (e.g., "Late payment
                        penalty", "Scholarship discount")
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Adjustment Date -->
              <div class="sp-form-group">
                <label class="sp-form-label">Adjustment Date <span class="required">*</span></label>
                <input type="date" name="payment_date" id="payment_date" class="sp-form-control"
                       value="{{ date('Y-m-d') }}" required>
                <div class="sp-form-hint">This date will be recorded in the student's fee transaction history</div>
              </div>

              <div class="sp-flex sp-justify-between sp-items-center">
                <small class="sp-text-muted">
                  <i class="bx bx-shield"></i> All adjustments are logged and auditable
                </small>
                <div class="sp-flex sp-gap-3">
                  <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="sp-button sp-go">Apply Adjustment</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bulk Payment Upload Modal -->
  <div class="modal fade sp-dialog bpu" id="bulkPaymentUploadModal" tabindex="-1" aria-labelledby="bpuTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down bpu-dialog">
      <div class="modal-content">
        <div class="modal-header bpu-head">
          <span class="bpu-head-icon" aria-hidden="true"><i class="bx bx-spreadsheet"></i></span>
          <div class="bpu-head-text">
            <h5 class="modal-title" id="bpuTitle">Bulk payment upload</h5>
            <p>Record payments for many students at once from one CSV file.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('fees.bulk-upload') }}" method="POST" enctype="multipart/form-data" id="bpuForm" class="bpu-form" novalidate>
          @csrf
          <div class="modal-body">
            <ol class="bpu-steps">
              {{-- Step 1: template --}}
              <li class="bpu-step" id="bpuStep1">
                <span class="bpu-num" aria-hidden="true"><span>1</span><i class="bx bx-check"></i></span>
                <div class="bpu-step-body">
                  <h6 class="bpu-step-title">Get the template</h6>
                  <p class="bpu-step-hint">Pick the class levels you are paying for. The file comes with those students already listed.</p>

                  @php $bpuLevels = $classes['classLevels'] ?? collect(); @endphp
                  @if(count($bpuLevels))
                    <fieldset class="bpu-levels" id="level_selector">
                      <legend class="visually-hidden">Class levels</legend>
                      <div class="bpu-levels-bar">
                        <span class="bpu-levels-count" id="bpuLevelCount" aria-live="polite">None selected</span>
                        <button type="button" class="bpu-link" id="bpuSelectAll">Select all</button>
                      </div>
                      <div class="bpu-chips">
                        @foreach($bpuLevels as $classLevel)
                          <label class="bpu-chip">
                            <input type="checkbox" name="levels[]" value="{{ $classLevel->level }}">
                            <span><i class="bx bx-check" aria-hidden="true"></i>{{ $classLevel->level_name }}</span>
                          </label>
                        @endforeach
                      </div>
                    </fieldset>
                    <button type="button" id="downloadTemplateBtn" class="sp-button sp-quiet bpu-download" disabled>
                      <i class="bx bx-download" aria-hidden="true"></i><span id="bpuDownloadLabel">Download template</span>
                    </button>
                  @else
                    <div class="bpu-empty">No class levels are set up yet, so there is no template to download.</div>
                  @endif
                </div>
              </li>

              {{-- Step 2: upload --}}
              <li class="bpu-step" id="bpuStep2">
                <span class="bpu-num" aria-hidden="true"><span>2</span><i class="bx bx-check"></i></span>
                <div class="bpu-step-body">
                  <h6 class="bpu-step-title">Upload the filled file</h6>
                  <p class="bpu-step-hint">Fill in the <code>amount_paid</code> column, save it as CSV, then add it here.</p>

                  <div class="bpu-drop" id="bpuDrop">
                    <input type="file" id="payment_file" name="payment_file" accept=".csv,text/csv" required class="bpu-file-input" aria-describedby="bpuFileError">
                    <label for="payment_file" class="bpu-drop-empty">
                      <span class="bpu-drop-icon" aria-hidden="true"><i class="bx bx-cloud-upload"></i></span>
                      <span class="bpu-drop-main"><strong>Drop your CSV here</strong> or <span class="bpu-link-ish">browse</span></span>
                      <span class="bpu-drop-sub">.csv files only</span>
                    </label>
                    <div class="bpu-file" hidden>
                      <span class="bpu-file-icon" aria-hidden="true"><i class="bx bxs-file"></i><em>CSV</em></span>
                      <span class="bpu-file-meta">
                        <span class="bpu-file-name" id="bpuFileName"></span>
                        <span class="bpu-file-size" id="bpuFileSize"></span>
                      </span>
                      <label for="payment_file" class="bpu-link">Replace</label>
                      <button type="button" class="bpu-remove" id="bpuRemove" aria-label="Remove file"><i class="bx bx-x" aria-hidden="true"></i></button>
                    </div>
                  </div>
                  <p class="bpu-error" id="bpuFileError" role="alert" hidden></p>

                  <div class="bpu-fields">
                    <div class="bpu-field">
                      <label for="bulk_payment_date">Payment date</label>
                      <input type="date" name="payment_date" id="bulk_payment_date" class="sp-ctl" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required>
                      <span class="bpu-field-hint">Used for every payment in the file.</span>
                    </div>
                    <div class="bpu-field bpu-field-wide">
                      <label for="bulk_narration">Narration</label>
                      <textarea name="narration" id="bulk_narration" class="sp-ctl" rows="2" maxlength="255" required placeholder="e.g. Term 2 payments via bank deposit"></textarea>
                      <span class="bpu-field-hint"><span>Shown on each student's statement.</span><span class="bpu-counter" id="bpuNarrCount">0 / 255</span></span>
                    </div>
                  </div>
                </div>
              </li>
            </ol>
          </div>
          <div class="modal-footer bpu-foot">
            <span class="bpu-foot-status" id="bpuStatus">Add a file to continue</span>
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go" id="bpuSubmit" disabled>
              <span class="bpu-spin" aria-hidden="true"></span>
              <i class="bx bx-upload" aria-hidden="true"></i><span class="bpu-submit-label">Upload and process</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <style>
    .bpu-dialog { max-width: 600px; }
    /* The form wraps body + footer, so it has to pass the scrollable flex layout through. */
    .bpu-form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; overflow: hidden; }
    .bpu .bpu-head { align-items: center; gap: .85rem; }
    .bpu-head-icon { flex: none; display: grid; place-items: center; width: 40px; height: 40px; border-radius: 11px; background: var(--tk-primary-soft); color: var(--tk-primary); font-size: 1.3rem; }
    .bpu-head-text { min-width: 0; flex: 1; }
    .bpu .modal-header .bpu-head-text p { margin: .1rem 0 0; }
    .bpu .modal-header .btn-close { align-self: flex-start; margin-top: 0; }

    /* Stepper */
    .bpu-steps { list-style: none; margin: 0; padding: 0; }
    .bpu-step { position: relative; display: grid; grid-template-columns: 28px minmax(0, 1fr); gap: 0 .9rem; padding-bottom: 1.5rem; }
    .bpu-step:last-child { padding-bottom: 0; }
    .bpu-step:not(:last-child)::before { content: ""; position: absolute; left: 13.5px; top: 34px; bottom: 6px; width: 1px; background: var(--tk-border-strong); transition: background-color 200ms ease; }
    .bpu-step.is-done:not(:last-child)::before { background: var(--tk-primary); }
    .bpu-num { position: relative; display: grid; place-items: center; width: 28px; height: 28px; border-radius: 50%; border: 1.5px solid var(--tk-border-strong); background: var(--tk-raised); color: var(--tk-ink-2); font-size: .8rem; font-weight: 700; font-variant-numeric: tabular-nums; transition: background-color 200ms ease, border-color 200ms ease, color 200ms ease; }
    .bpu-num > * { grid-area: 1 / 1; transition: opacity 160ms ease, transform 200ms var(--tk-ease); }
    .bpu-num i { font-size: 1.05rem; opacity: 0; transform: scale(.6); }
    .bpu-step.is-done .bpu-num { background: var(--tk-primary); border-color: var(--tk-primary); color: var(--tk-primary-ink); }
    .bpu-step.is-done .bpu-num span { opacity: 0; transform: scale(.6); }
    .bpu-step.is-done .bpu-num i { opacity: 1; transform: none; }
    .bpu-step-title { margin: .2rem 0 .2rem; font-size: .9375rem; font-weight: 700; color: var(--tk-ink); }
    .bpu-step-hint { margin: 0 0 .85rem; color: var(--tk-ink-3); font-size: .8125rem; line-height: 1.5; }
    .bpu-step-hint code { font-size: .78rem; padding: .05rem .3rem; border-radius: 4px; background: var(--tk-primary-soft); color: var(--tk-primary); }

    /* Level chips */
    .bpu-levels { border: 0; margin: 0; padding: 0; min-width: 0; }
    .bpu-levels-bar { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .5rem; }
    .bpu-levels-count { font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); }
    .bpu-link { border: 0; background: none; padding: 0; font: inherit; font-size: .8125rem; font-weight: 600; color: var(--tk-primary); cursor: pointer; }
    .bpu-link:hover { text-decoration: underline; }
    .bpu-link:focus-visible, .bpu-remove:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; border-radius: 4px; }
    .bpu-chips { display: flex; flex-wrap: wrap; gap: .4rem; max-height: 168px; overflow-y: auto; padding: 2px; }
    .bpu-chip { position: relative; margin: 0; cursor: pointer; }
    .bpu-chip input { position: absolute; opacity: 0; inset: 0; margin: 0; cursor: pointer; }
    .bpu-chip span { display: inline-flex; align-items: center; gap: .25rem; min-height: 34px; padding: .35rem .8rem; border-radius: 999px; border: 1px solid var(--tk-border-strong); background: var(--tk-raised); color: var(--tk-ink-2); font-size: .8125rem; font-weight: 600; transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease, transform 120ms ease-out; user-select: none; }
    .bpu-chip span i { width: 0; margin-left: -.25rem; overflow: hidden; font-size: 1rem; transition: width 180ms var(--tk-ease), margin 180ms var(--tk-ease); }
    .bpu-chip:hover span { border-color: var(--tk-primary); color: var(--tk-ink); }
    .bpu-chip:active span { transform: scale(.97); }
    .bpu-chip input:checked + span { background: var(--tk-primary-soft); border-color: var(--tk-primary); color: var(--tk-primary); }
    .bpu-chip input:checked + span i { width: 1rem; margin-left: -.2rem; }
    .bpu-chip input:focus-visible + span { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
    .bpu-download { width: 100%; justify-content: center; margin-top: .85rem; }
    .bpu-download:disabled { opacity: .55; cursor: not-allowed; }
    .bpu-empty { padding: .75rem .9rem; border-radius: 10px; background: var(--tk-surface-2); color: var(--tk-ink-3); font-size: .8125rem; }

    /* Dropzone */
    .bpu-drop { position: relative; border: 1.5px dashed var(--tk-border-strong); border-radius: var(--tk-radius); background: var(--tk-surface-2); transition: border-color 150ms ease, background-color 150ms ease; }
    .bpu-file-input { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; clip: rect(0 0 0 0); bottom: 0; left: 50%; }
    .bpu-drop-empty { display: flex; flex-direction: column; align-items: center; gap: .3rem; margin: 0; padding: 1.4rem 1rem; text-align: center; cursor: pointer; color: var(--tk-ink-2); }
    .bpu-drop-icon { display: grid; place-items: center; width: 44px; height: 44px; margin-bottom: .2rem; border-radius: 50%; background: var(--tk-raised); border: 1px solid var(--tk-border); color: var(--tk-primary); font-size: 1.45rem; transition: transform 200ms var(--tk-ease); }
    .bpu-drop-main { font-size: .875rem; }
    .bpu-drop-main strong { color: var(--tk-ink); }
    .bpu-link-ish { color: var(--tk-primary); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }
    .bpu-drop-sub { font-size: .75rem; color: var(--tk-ink-3); }
    .bpu-drop:hover, .bpu-drop.is-over { border-color: var(--tk-primary); background: var(--tk-primary-soft); }
    .bpu-drop.is-over .bpu-drop-icon { transform: translateY(-3px); }
    .bpu-drop:has(.bpu-file-input:focus-visible) { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
    .bpu-drop.has-file { border-style: solid; border-color: var(--tk-border); background: var(--tk-raised); }
    .bpu-drop.has-file .bpu-drop-empty { display: none; }
    .bpu-drop.is-bad { border-color: var(--tk-bad); background: var(--tk-bad-soft); }
    .bpu-file { display: flex; align-items: center; gap: .75rem; padding: .7rem .8rem; }
    .bpu-file-icon { position: relative; flex: none; display: grid; place-items: center; width: 38px; height: 44px; color: var(--tk-ok); font-size: 2.6rem; }
    .bpu-file-icon em { position: absolute; bottom: 9px; font-style: normal; font-size: .55rem; font-weight: 800; letter-spacing: .03em; color: #fff; }
    html body[data-theme="dark"] .bpu-file-icon em { color: #052e1f; }
    .bpu-file-meta { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: .1rem; }
    .bpu-file-name { font-weight: 600; color: var(--tk-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .bpu-file-size { font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
    .bpu-remove { flex: none; display: grid; place-items: center; width: 32px; height: 32px; border: 0; border-radius: 8px; background: none; color: var(--tk-ink-3); font-size: 1.25rem; cursor: pointer; transition: background-color 150ms ease, color 150ms ease; }
    .bpu-remove:hover { background: var(--tk-bad-soft); color: var(--tk-bad); }
    .bpu-error { display: flex; gap: .35rem; margin: .45rem 0 0; font-size: .8125rem; color: var(--tk-bad); }

    /* Fields */
    .bpu-fields { display: grid; grid-template-columns: minmax(0, 190px) minmax(0, 1fr); gap: .9rem; margin-top: 1rem; }
    .bpu-field { display: flex; flex-direction: column; gap: .3rem; min-width: 0; }
    .bpu-field label { margin: 0; font-size: .8125rem; font-weight: 600; color: var(--tk-ink); }
    .bpu .bpu-field textarea.sp-ctl { min-height: 40px; height: 40px; resize: vertical; padding-top: .5rem; }
    .bpu-field-hint { display: flex; justify-content: space-between; gap: .5rem; font-size: .75rem; color: var(--tk-ink-3); }
    .bpu-counter { flex: none; font-variant-numeric: tabular-nums; }
    .bpu-counter.is-near { color: var(--tk-warn); }
    .bpu .sp-ctl.is-bad { border-color: var(--tk-bad); }

    /* Footer */
    .bpu-foot-status { margin-right: auto; font-size: .8125rem; color: var(--tk-ink-3); }
    .bpu-foot-status.is-ready { color: var(--tk-ok); font-weight: 600; }
    #bpuSubmit:disabled { opacity: .55; cursor: not-allowed; }
    .bpu-spin { display: none; width: 14px; height: 14px; border-radius: 50%; border: 2px solid currentColor; border-right-color: transparent; animation: bpu-spin 600ms linear infinite; }
    #bpuSubmit.is-busy .bpu-spin { display: inline-block; }
    #bpuSubmit.is-busy i { display: none; }
    @keyframes bpu-spin { to { transform: rotate(360deg); } }

    html body[data-theme="dark"] .bpu .sp-ctl { background-color: rgba(15, 23, 42, .55); border-color: rgba(148, 163, 184, .22); color: var(--tk-ink); }
    html body[data-theme="dark"] .bpu input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(.8); }

    @media (max-width: 575.98px) {
      .bpu-fields { grid-template-columns: minmax(0, 1fr); }
      .bpu-foot-status { flex-basis: 100%; }
      .bpu-foot { flex-wrap: wrap; }
      .bpu-foot .sp-button { flex: 0 0 auto; justify-content: center; }
      .bpu-foot .sp-button.sp-go { flex: 1 1 auto; }
      .bpu-chips { max-height: none; }
      .modal .modal-dialog.bpu-dialog { padding: 0 !important; }
      .bpu-dialog .modal-content { margin: 0; width: 100%; border: 0; border-radius: 0; }
    }
    @media (prefers-reduced-motion: reduce) {
      .bpu *, .bpu *::before { transition: none !important; }
      .bpu-spin { animation-duration: 1.5s; }
    }
  </style>

@endsection

@section('vendor-script')
@endsection

@section('page-script')
  <script>
    (function() {
      'use strict';

      // ========================================================================
      // INITIALIZATION
      // ========================================================================

      document.addEventListener('DOMContentLoaded', function() {
        initFilterBar();
        initTooltips();
        initPayFeesModals();
        initCreditDebitModal();
        initCustomAdjustments();
        initPagination();
        initBulkUpload();
      });

      // ========================================================================
      // FILTER BAR: every change applies at once and stays in the link
      // ========================================================================

      function initFilterBar() {
        const form = document.getElementById('fcFilterForm');
        if (!form) return;
        const go = () => {
          // Drop empty fields so the link stays short.
          [...form.elements].forEach(el => { if (el.name && !el.value) el.disabled = true; });
          form.submit();
        };
        form.querySelectorAll('[data-autosubmit]').forEach(el => el.addEventListener('change', go));
        form.addEventListener('submit', e => { e.preventDefault(); go(); });

        // Payment date shortcuts fill the two dates.
        const preset = document.getElementById('fcDatePreset');
        const range = document.getElementById('fcDateRange');
        const from = form.querySelector('[name="start_date"]');
        const to = form.querySelector('[name="end_date"]');
        const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        const termStart = @json(optional($currentTerm)->start_date ? \Carbon\Carbon::parse($currentTerm->start_date)->toDateString() : null);
        const termEnd = @json(optional($currentTerm)->end_date ? \Carbon\Carbon::parse($currentTerm->end_date)->toDateString() : null);
        const ranges = () => {
          const now = new Date();
          const monday = new Date(now); monday.setDate(now.getDate() - ((now.getDay() + 6) % 7));
          return {
            week: [iso(monday), iso(now)],
            month: [iso(new Date(now.getFullYear(), now.getMonth(), 1)), iso(now)],
            term: [termStart, termEnd],
          };
        };
        if (preset) {
          // Show which shortcut the current dates match.
          const r = ranges();
          const match = Object.keys(r).find(k => r[k][0] === from.value && r[k][1] === to.value);
          preset.value = match || (from.value || to.value ? 'custom' : '');
          preset.addEventListener('change', () => {
            if (preset.value === 'custom') { range.hidden = false; from.focus(); return; }
            const pick = ranges()[preset.value];
            from.value = pick ? pick[0] || '' : '';
            to.value = pick ? pick[1] || '' : '';
            range.hidden = !pick;
            go();
          });
        }

        // Keep the sticky bar below the top navbar.
        const nav = document.querySelector('.layout-navbar');
        if (nav && getComputedStyle(nav).position !== 'static') {
          document.documentElement.style.setProperty('--fcf-top', (nav.getBoundingClientRect().bottom + 4) + 'px');
        }
      }


      // ========================================================================
      // TOOLTIPS
      // ========================================================================

      function initTooltips() {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function(tooltipTriggerEl) {
          new bootstrap.Tooltip(tooltipTriggerEl);
        });
      }

      // ========================================================================
      // PAY FEES MODALS
      // ========================================================================

      function initPayFeesModals() {
        document.querySelectorAll('.pay-fees-btn').forEach(function(button) {
          button.addEventListener('click', function() {
            const studentId = this.getAttribute('data-student-id');
            const modalElement = document.getElementById('payFeesModal-' + studentId);
            if (modalElement) {
              new bootstrap.Modal(modalElement).show();
            }
          });
        });
      }

      // ========================================================================
      // CREDIT/DEBIT MODAL
      // ========================================================================

      function initCreditDebitModal() {
        const creditDebitModal = document.getElementById('creditDebitModal');
        if (creditDebitModal) {
          creditDebitModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const studentId = button.getAttribute('data-student-id');
            const studentIdInput = creditDebitModal.querySelector('input[name="student_id"]');
            if (studentIdInput) {
              studentIdInput.value = studentId;
            }
            const form = document.getElementById('creditDebitForm');
            const name = button.getAttribute('data-student-name');
            if (form) form.dataset.spConfirmSummary = name ? JSON.stringify([['Student', name]]) : '';
          });
        }
      }

      // ========================================================================
      // CUSTOM ADJUSTMENTS
      // ========================================================================

      function initCustomAdjustments() {
        const transactionTypeSelect = document.getElementById('transaction_type');
        const customFields = document.getElementById('custom-adjustment-fields');
        const customAmount = document.getElementById('custom_amount');
        const customDescription = document.getElementById('custom_description');
        const customAdjustmentType = document.getElementById('custom_adjustment_type');

        if (transactionTypeSelect && customFields) {
          transactionTypeSelect.addEventListener('change', function() {
            const isCustom = this.value === 'custom';
            customFields.style.display = isCustom ? 'block' : 'none';

            if (customAmount) customAmount.required = isCustom;
            if (customDescription) customDescription.required = isCustom;
            if (customAdjustmentType) customAdjustmentType.required = isCustom;
          });
        }
      }

      // ========================================================================
      // PAGINATION
      // ========================================================================

      function initPagination() {
        const paginationLength = document.getElementById('pagination-length');
        if (paginationLength) {
          paginationLength.addEventListener('change', function() {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', this.value);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
          });
        }
      }

      // ========================================================================
      // BULK UPLOAD
      // ========================================================================

      function initBulkUpload() {
        const modal = document.getElementById('bulkPaymentUploadModal');
        if (!modal) return;
        const form = document.getElementById('bpuForm');
        const levels = document.getElementById('level_selector');
        const downloadBtn = document.getElementById('downloadTemplateBtn');
        const downloadLabel = document.getElementById('bpuDownloadLabel');
        const levelCount = document.getElementById('bpuLevelCount');
        const selectAll = document.getElementById('bpuSelectAll');
        const step1 = document.getElementById('bpuStep1');
        const step2 = document.getElementById('bpuStep2');
        const drop = document.getElementById('bpuDrop');
        const input = document.getElementById('payment_file');
        const fileBox = drop.querySelector('.bpu-file');
        const fileName = document.getElementById('bpuFileName');
        const fileSize = document.getElementById('bpuFileSize');
        const removeBtn = document.getElementById('bpuRemove');
        const fileError = document.getElementById('bpuFileError');
        const dateInput = document.getElementById('bulk_payment_date');
        const narration = document.getElementById('bulk_narration');
        const narrCount = document.getElementById('bpuNarrCount');
        const status = document.getElementById('bpuStatus');
        const submitBtn = document.getElementById('bpuSubmit');
        const submitLabel = submitBtn.querySelector('.bpu-submit-label');
        let downloaded = false;

        // ---- Step 1: level chips + template download
        function checkedLevels() {
          return levels ? Array.from(levels.querySelectorAll('input[type="checkbox"]:checked')).map(function (c) { return c.value; }) : [];
        }
        function syncLevels() {
          if (!levels) return;
          const all = levels.querySelectorAll('input[type="checkbox"]');
          const n = checkedLevels().length;
          levelCount.textContent = n === 0 ? 'None selected' : (n === all.length ? 'All ' + n + ' selected' : n + ' of ' + all.length + ' selected');
          selectAll.textContent = n === all.length ? 'Clear' : 'Select all';
          downloadBtn.disabled = n === 0;
          downloadLabel.textContent = n === 0 ? 'Download template' : 'Download template for ' + n + ' ' + (n === 1 ? 'level' : 'levels');
        }
        if (levels) {
          levels.addEventListener('change', syncLevels);
          selectAll.addEventListener('click', function () {
            const all = levels.querySelectorAll('input[type="checkbox"]');
            const on = checkedLevels().length !== all.length;
            all.forEach(function (c) { c.checked = on; });
            syncLevels();
          });
        }
        if (downloadBtn) {
          downloadBtn.addEventListener('click', function () {
            const picked = checkedLevels();
            if (picked.length === 0) return;
            const url = new URL("{{ route('fees.bulk-upload.template') }}");
            picked.forEach(function (lv) { url.searchParams.append('levels[]', lv); });
            const link = document.createElement('a');
            link.href = url.toString();
            link.setAttribute('download', 'bulk_payments_template.csv');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            downloaded = true;
            step1.classList.add('is-done');
          });
        }

        // ---- Step 2: file
        function formatSize(bytes) {
          if (bytes < 1024) return bytes + ' B';
          if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
          return (bytes / 1048576).toFixed(1) + ' MB';
        }
        function showError(msg) {
          fileError.textContent = msg;
          fileError.hidden = !msg;
          drop.classList.toggle('is-bad', !!msg);
        }
        function syncFile() {
          const f = input.files && input.files[0];
          let ok = false;
          if (!f) {
            showError('');
          } else if (!/\.csv$/i.test(f.name)) {
            showError('That is not a CSV file. In Excel, use File › Save As › CSV, then add it again.');
          } else if (f.size === 0) {
            showError('That file is empty.');
          } else {
            showError('');
            ok = true;
          }
          drop.classList.toggle('has-file', !!f && ok);
          fileBox.hidden = !(f && ok);
          if (f && ok) {
            fileName.textContent = f.name;
            fileName.title = f.name;
            fileSize.textContent = formatSize(f.size);
          }
          if (f && !ok) { input.value = ''; }
          // Picking a file means step 1 is behind them, even if the template came from earlier.
          if (ok) step1.classList.add('is-done'); else if (!downloaded) step1.classList.remove('is-done');
          syncReady();
        }
        input.addEventListener('change', syncFile);
        removeBtn.addEventListener('click', function () {
          input.value = '';
          syncFile();
          input.focus();
        });

        let depth = 0;
        drop.addEventListener('dragenter', function (e) { e.preventDefault(); depth++; drop.classList.add('is-over'); });
        drop.addEventListener('dragover', function (e) { e.preventDefault(); e.dataTransfer.dropEffect = 'copy'; });
        drop.addEventListener('dragleave', function () { depth = Math.max(0, depth - 1); if (!depth) drop.classList.remove('is-over'); });
        drop.addEventListener('drop', function (e) {
          e.preventDefault();
          depth = 0;
          drop.classList.remove('is-over');
          const files = e.dataTransfer && e.dataTransfer.files;
          if (!files || !files.length) return;
          if (files.length > 1) { showError('Drop one file at a time.'); return; }
          const dt = new DataTransfer();
          dt.items.add(files[0]);
          input.files = dt.files;
          syncFile();
        });
        // A file dropped just outside the zone would otherwise open in the tab.
        modal.addEventListener('dragover', function (e) { e.preventDefault(); });
        modal.addEventListener('drop', function (e) { e.preventDefault(); });

        // ---- Details + readiness
        function syncNarr() {
          const n = narration.value.length;
          narrCount.textContent = n + ' / 255';
          narrCount.classList.toggle('is-near', n > 230);
          narration.classList.remove('is-bad');
          syncReady();
        }
        narration.addEventListener('input', syncNarr);
        dateInput.addEventListener('input', function () { dateInput.classList.remove('is-bad'); syncReady(); });

        function syncReady() {
          const hasFile = !!(input.files && input.files[0]);
          const hasNarr = narration.value.trim() !== '';
          const hasDate = dateInput.value !== '';
          step2.classList.toggle('is-done', hasFile && hasNarr && hasDate);
          submitBtn.disabled = !hasFile;
          status.classList.toggle('is-ready', hasFile && hasNarr && hasDate);
          status.textContent = !hasFile ? 'Add a file to continue'
            : (!hasNarr ? 'Add a narration' : (!hasDate ? 'Pick a payment date' : 'Ready to upload'));
        }

        form.addEventListener('submit', function (e) {
          const missing = [];
          if (!dateInput.value) { dateInput.classList.add('is-bad'); missing.push(dateInput); }
          if (!narration.value.trim()) { narration.classList.add('is-bad'); missing.push(narration); }
          if (!(input.files && input.files[0])) { showError('Add the filled CSV file.'); missing.push(input); }
          if (missing.length) { e.preventDefault(); missing[0].focus(); return; }
          submitBtn.disabled = true;
          submitBtn.classList.add('is-busy');
          submitLabel.textContent = 'Processing…';
          submitBtn.setAttribute('aria-busy', 'true');
        });

        // Fresh state each time it opens (unless a submit is in flight).
        modal.addEventListener('hidden.bs.modal', function () {
          if (submitBtn.classList.contains('is-busy')) return;
          input.value = '';
          showError('');
          narration.classList.remove('is-bad');
          dateInput.classList.remove('is-bad');
          syncFile();
        });

        syncLevels();
        syncNarr();
        syncFile();
      }

      // Check for fees structure discrepancies
      function checkFeesStructureSync() {
        const alertEl = document.getElementById('fees-sync-alert');
        if (!alertEl) return;

        fetch('{{ route("fees.structure-sync.check") }}')
          .then(response => response.json())
          .then(data => {
            if (data.has_discrepancies && data.count > 0) {
              document.getElementById('fees-sync-count').textContent = data.count;
              alertEl.style.display = 'flex';
            }
          })
          .catch(error => {
            console.log('Could not check fees structure sync:', error);
          });
      }

      // Run check on page load (with slight delay to not block initial render)
      setTimeout(checkFeesStructureSync, 1000);

    
})();

  // Pay form: bank and SACCO payments need the slip or transaction number for the receipt.
  document.addEventListener('change', function (e) {
    const sel = e.target.closest('select[name="transaction_type"]');
    if (!sel) return;
    const box = sel.form && sel.form.querySelector('[data-pay-ref]');
    if (!box) return;
    const v = sel.value.toUpperCase();
    const need = v === 'BANK DEPOSITED' || v === 'PAID AT SACCO';
    box.hidden = !need;
    const input = box.querySelector('input');
    input.required = need;
    if (!need) input.value = '';
    box.querySelector('[data-pay-ref-label]').textContent = v === 'BANK DEPOSITED' ? 'Bank slip no.' : 'SACCO transaction no.';
  });
  </script>
@endsection
