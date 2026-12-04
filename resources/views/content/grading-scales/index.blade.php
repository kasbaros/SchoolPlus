@extends('layouts/contentNavbarLayout')

@section('title', 'Grading Scales Hub')

@section('vendor-style')
  <style>
    /* ============================================
       GRADING SCALES HUB - MODERN INTERFACE
       Based on Student Hub design patterns
       ============================================ */

    :root {
      /* Core Palette */
      --gs-primary: #7c3aed;
      --gs-primary-light: #8b5cf6;
      --gs-primary-soft: rgba(124, 58, 237, 0.08);
      --gs-primary-hover: rgba(124, 58, 237, 0.12);

      /* Status Colors */
      --gs-success: #10b981;
      --gs-success-soft: rgba(16, 185, 129, 0.1);
      --gs-success-hover: rgba(16, 185, 129, 0.15);
      --gs-danger: #ef4444;
      --gs-danger-soft: rgba(239, 68, 68, 0.1);
      --gs-warning: #f59e0b;
      --gs-warning-soft: rgba(245, 158, 11, 0.1);
      --gs-info: #3b82f6;
      --gs-info-soft: rgba(59, 130, 246, 0.1);
      --gs-purple: #8b5cf6;
      --gs-purple-soft: rgba(139, 92, 246, 0.1);
      --gs-orange: #f97316;
      --gs-orange-soft: rgba(249, 115, 22, 0.1);

      /* Surfaces */
      --gs-surface: #ffffff;
      --gs-surface-secondary: #f8f9fa;
      --gs-surface-tertiary: #f1f3f5;
      --gs-border: #e9ecef;
      --gs-border-light: #f1f3f5;
      --gs-border-hover: #dee2e6;

      /* Text */
      --gs-text-primary: #212529;
      --gs-text-secondary: #495057;
      --gs-text-muted: #868e96;
      --gs-text-light: #adb5bd;

      /* Effects */
      --gs-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --gs-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --gs-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --gs-radius-sm: 8px;
      --gs-radius-md: 12px;
      --gs-radius-lg: 16px;
      --gs-radius-xl: 20px;
      --gs-transition: all 0.2s ease;
    }

    /* ============================================
       HUB LAYOUT - MASTER-DETAIL INSPIRED
       ============================================ */
    .gs-hub-container {
      display: grid;
      grid-template-columns: 380px 1fr;
      gap: 24px;
      min-height: calc(100vh - 200px);
    }

    @media (max-width: 1199px) {
      .gs-hub-container {
        grid-template-columns: 340px 1fr;
        gap: 16px;
      }
    }

    @media (max-width: 991px) {
      .gs-hub-container {
        grid-template-columns: 1fr;
      }
    }

    /* ============================================
       PAGE HEADER
       ============================================ */
    .gs-page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .gs-page-title-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .gs-page-icon {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--gs-primary-soft);
      border-radius: var(--gs-radius-md);
      color: var(--gs-primary);
      font-size: 1.6rem;
    }

    .gs-page-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--gs-text-primary);
      margin: 0;
      line-height: 1.2;
    }

    .gs-page-subtitle {
      font-size: 0.9rem;
      color: var(--gs-text-muted);
      margin: 4px 0 0 0;
    }

    .gs-header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    /* ============================================
       BUTTONS
       ============================================ */
    .gs-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--gs-radius-sm);
      cursor: pointer;
      transition: var(--gs-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .gs-btn-primary {
      color: white;
      background: var(--gs-primary);
    }

    .gs-btn-primary:hover {
      background: var(--gs-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--gs-shadow-md);
    }

    .gs-btn-success {
      color: white;
      background: var(--gs-success);
    }

    .gs-btn-success:hover {
      background: #059669;
      color: white;
      transform: translateY(-1px);
    }

    .gs-btn-secondary {
      color: var(--gs-text-secondary);
      background: var(--gs-surface);
      border: 1px solid var(--gs-border);
    }

    .gs-btn-secondary:hover {
      background: var(--gs-surface-secondary);
      color: var(--gs-text-primary);
      border-color: var(--gs-text-muted);
    }

    .gs-btn-outline-primary {
      color: var(--gs-primary);
      background: transparent;
      border: 1px solid var(--gs-primary);
    }

    .gs-btn-outline-primary:hover {
      background: var(--gs-primary-soft);
      transform: translateY(-1px);
    }

    .gs-btn-outline-danger {
      color: var(--gs-danger);
      background: transparent;
      border: 1px solid var(--gs-danger);
    }

    .gs-btn-outline-danger:hover {
      background: var(--gs-danger-soft);
      transform: translateY(-1px);
    }

    .gs-btn-sm {
      padding: 8px 14px;
      font-size: 0.8rem;
    }

    .gs-btn-icon {
      width: 36px;
      height: 36px;
      padding: 0;
      justify-content: center;
      border-radius: var(--gs-radius-sm);
    }

    /* ============================================
   FORM STYLES (For Modal Forms)
   ============================================ */
    .stu-form-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--gs-text-secondary);
      margin-bottom: 6px;
      display: block;
    }

    .stu-form-label .required {
      color: var(--gs-danger);
    }

    .stu-form-input,
    .stu-form-select {
      width: 100%;
      padding: 10px 14px;
      font-size: 0.9rem;
      color: var(--gs-text-primary);
      background: var(--gs-surface-secondary);
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-sm);
      transition: var(--gs-transition);
    }

    .stu-form-input:focus,
    .stu-form-select:focus {
      outline: none;
      border-color: var(--gs-primary);
      background: var(--gs-surface);
      box-shadow: 0 0 0 3px var(--gs-primary-soft);
    }

    .stu-form-input.is-invalid,
    .stu-form-select.is-invalid {
      border-color: var(--gs-danger);
    }

    .stu-form-hint {
      font-size: 0.75rem;
      color: var(--gs-text-muted);
      margin-top: 4px;
    }

    /* Textarea specific */
    .stu-form-input[rows] {
      resize: vertical;
      min-height: 80px;
    }

    /* Checkbox styling */
    input[type="checkbox"] {
      width: 18px;
      height: 18px;
      accent-color: var(--gs-primary);
      cursor: pointer;
    }

    /* Loading spinner for buttons */
    .bx-loader-alt.bx-spin {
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

    /* Disabled button state */
    .gs-btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      transform: none !important;
    }

    /* ============================================
       STATS BAR (From Student Hub)
       ============================================ */
    .gs-stats-bar {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 1399px) {
      .gs-stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 767px) {
      .gs-stats-bar {
        grid-template-columns: 1fr;
      }
    }

    .gs-stat-card {
      background: var(--gs-surface);
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-md);
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 14px;
      transition: var(--gs-transition);
      cursor: pointer;
    }

    .gs-stat-card:hover {
      border-color: var(--gs-primary-soft);
      box-shadow: var(--gs-shadow-md);
    }

    .gs-stat-card.active {
      border-color: var(--gs-primary);
      background: var(--gs-primary-soft);
    }

    .gs-stat-icon {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--gs-radius-sm);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .gs-stat-icon.total {
      background: var(--gs-primary-soft);
      color: var(--gs-primary);
    }

    .gs-stat-icon.active {
      background: var(--gs-success-soft);
      color: var(--gs-success);
    }

    .gs-stat-icon.default {
      background: var(--gs-purple-soft);
      color: var(--gs-purple);
    }

    .gs-stat-icon.inactive {
      background: var(--gs-warning-soft);
      color: var(--gs-warning);
    }

    .gs-stat-content {
      flex: 1;
      min-width: 0;
    }

    .gs-stat-value {
      font-size: 1.4rem;
      font-weight: 700;
      color: var(--gs-text-primary);
      line-height: 1;
      margin-bottom: 4px;
    }

    .gs-stat-label {
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--gs-text-muted);
      white-space: nowrap;
    }

    /* ============================================
       LEFT PANEL - SCALES LIST
       ============================================ */
    .gs-list-panel {
      background: var(--gs-surface);
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-lg);
      display: flex;
      flex-direction: column;
      max-height: calc(100vh - 320px);
      overflow: hidden;
    }

    @media (max-width: 991px) {
      .gs-list-panel {
        max-height: 450px;
      }
    }

    .gs-list-header {
      padding: 20px;
      border-bottom: 1px solid var(--gs-border);
      background: var(--gs-surface);
    }

    .gs-list-title {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }

    .gs-list-title h3 {
      font-size: 1rem;
      font-weight: 600;
      color: var(--gs-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .gs-list-title h3 i {
      color: var(--gs-text-muted);
    }

    .gs-count-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      background: var(--gs-surface-secondary);
      color: var(--gs-text-secondary);
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: 20px;
    }

    /* Search Box */
    .gs-search-box {
      position: relative;
      margin-bottom: 12px;
    }

    .gs-search-box i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--gs-text-muted);
      font-size: 1.1rem;
    }

    .gs-search-input {
      width: 100%;
      padding: 11px 14px 11px 42px;
      font-size: 0.9rem;
      color: var(--gs-text-primary);
      background: var(--gs-surface-secondary);
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-sm);
      transition: var(--gs-transition);
    }

    .gs-search-input:focus {
      outline: none;
      border-color: var(--gs-primary);
      background: var(--gs-surface);
      box-shadow: 0 0 0 3px var(--gs-primary-soft);
    }

    .gs-search-input::placeholder {
      color: var(--gs-text-muted);
    }

    /* Filter Row */
    .gs-filter-row {
      display: flex;
      gap: 8px;
    }

    .gs-filter-select {
      flex: 1;
      padding: 9px 12px;
      font-size: 0.85rem;
      color: var(--gs-text-primary);
      background: var(--gs-surface-secondary);
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-sm);
      transition: var(--gs-transition);
      cursor: pointer;
    }

    .gs-filter-select:focus {
      outline: none;
      border-color: var(--gs-primary);
    }

    /* List Body */
    .gs-list-body {
      flex: 1;
      overflow-y: auto;
      padding: 12px;
    }

    .gs-list-body::-webkit-scrollbar {
      width: 5px;
    }

    .gs-list-body::-webkit-scrollbar-track {
      background: transparent;
    }

    .gs-list-body::-webkit-scrollbar-thumb {
      background: #dee2e6;
      border-radius: 3px;
    }

    /* Scale List Item */
    .gs-list-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px 16px;
      border: 2px solid var(--gs-border);
      border-radius: var(--gs-radius-md);
      margin-bottom: 8px;
      cursor: pointer;
      transition: var(--gs-transition);
      background: var(--gs-surface);
    }

    .gs-list-item:last-child {
      margin-bottom: 0;
    }

    .gs-list-item:hover {
      border-color: var(--gs-primary-soft);
      background: var(--gs-primary-soft);
    }

    .gs-list-item.active {
      border-color: var(--gs-primary);
      background: var(--gs-primary-soft);
    }

    .gs-list-item.inactive {
      opacity: 0.6;
      background: var(--gs-surface-secondary);
    }

    .gs-level-icon {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--gs-radius-sm);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .gs-level-icon.nursery {
      background: var(--gs-purple-soft);
      color: var(--gs-purple);
    }

    .gs-level-icon.primary {
      background: var(--gs-success-soft);
      color: var(--gs-success);
    }

    .gs-level-icon.o_level {
      background: var(--gs-info-soft);
      color: var(--gs-info);
    }

    .gs-level-icon.a_level {
      background: var(--gs-orange-soft);
      color: var(--gs-orange);
    }

    .gs-list-info {
      flex: 1;
      min-width: 0;
    }

    .gs-list-name {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--gs-text-primary);
      margin-bottom: 2px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .gs-list-code {
      font-size: 0.75rem;
      font-family: 'JetBrains Mono', monospace;
      color: var(--gs-text-muted);
      background: var(--gs-surface-tertiary);
      padding: 2px 6px;
      border-radius: 4px;
    }

    .gs-list-meta {
      font-size: 0.8rem;
      color: var(--gs-text-muted);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .gs-list-badge {
      padding: 4px 8px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 4px;
      flex-shrink: 0;
    }

    .gs-list-badge.default {
      background: var(--gs-success-soft);
      color: var(--gs-success);
    }

    .gs-list-badge.inactive {
      background: var(--gs-warning-soft);
      color: var(--gs-warning);
    }

    .gs-list-badge.type {
      background: var(--gs-surface-secondary);
      color: var(--gs-text-secondary);
      border: 1px solid var(--gs-border);
    }

    /* List Footer */
    .gs-list-footer {
      padding: 16px 20px;
      border-top: 1px solid var(--gs-border);
      background: var(--gs-surface-secondary);
    }

    .gs-list-footer-actions {
      display: flex;
      gap: 8px;
    }

    .gs-list-footer-actions .gs-btn {
      flex: 1;
      justify-content: center;
      padding: 10px 12px;
      font-size: 0.85rem;
    }

    /* ============================================
       RIGHT PANEL - DETAIL VIEW
       ============================================ */
    .gs-detail-panel {
      background: var(--gs-surface);
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-lg);
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }

    /* Detail Header */
    .gs-detail-header {
      padding: 24px;
      border-bottom: 1px solid var(--gs-border);
      background: var(--gs-surface);
    }

    .gs-detail-top {
      display: flex;
      align-items: flex-start;
      gap: 20px;
      margin-bottom: 20px;
    }

    .gs-detail-level-icon {
      width: 80px;
      height: 80px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--gs-radius-md);
      font-size: 2rem;
      flex-shrink: 0;
    }

    .gs-detail-level-icon.nursery {
      background: var(--gs-purple-soft);
      color: var(--gs-purple);
    }

    .gs-detail-level-icon.primary {
      background: var(--gs-success-soft);
      color: var(--gs-success);
    }

    .gs-detail-level-icon.o_level {
      background: var(--gs-info-soft);
      color: var(--gs-info);
    }

    .gs-detail-level-icon.a_level {
      background: var(--gs-orange-soft);
      color: var(--gs-orange);
    }

    .gs-detail-info {
      flex: 1;
      min-width: 0;
    }

    .gs-detail-name {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--gs-text-primary);
      margin-bottom: 6px;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .gs-detail-status {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .gs-detail-status.active {
      background: var(--gs-success);
      color: white;
    }

    .gs-detail-status.inactive {
      background: var(--gs-warning);
      color: white;
    }

    .gs-detail-meta {
      display: flex;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      font-size: 0.9rem;
      color: var(--gs-text-secondary);
      margin-top: 8px;
    }

    .gs-detail-meta-item {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .gs-detail-meta-item i {
      color: var(--gs-text-muted);
    }

    .gs-detail-actions {
      display: flex;
      gap: 8px;
      flex-shrink: 0;
    }

    /* Quick Stats */
    .gs-quick-stats {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-top: 20px;
    }

    @media (max-width: 1199px) {
      .gs-quick-stats {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .gs-quick-stat {
      padding: 14px 16px;
      background: var(--gs-surface-secondary);
      border-radius: var(--gs-radius-sm);
      text-align: center;
    }

    .gs-quick-stat-value {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--gs-text-primary);
      margin-bottom: 2px;
    }

    .gs-quick-stat-label {
      font-size: 0.75rem;
      font-weight: 500;
      color: var(--gs-text-muted);
    }

    /* Boundaries Table */
    .gs-boundaries-section {
      padding: 0;
    }

    .gs-boundaries-table {
      width: 100%;
      border-collapse: collapse;
    }

    .gs-boundaries-table th {
      text-align: left;
      padding: 12px 16px;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--gs-text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      background: var(--gs-surface);
      border-bottom: 1px solid var(--gs-border);
    }

    .gs-boundaries-table td {
      padding: 12px 16px;
      font-size: 0.875rem;
      color: var(--gs-text-primary);
      border-bottom: 1px solid var(--gs-border-light);
      vertical-align: middle;
    }

    .gs-boundaries-table tr:last-child td {
      border-bottom: none;
    }

    .gs-boundaries-table tr:hover td {
      background: var(--gs-surface-secondary);
    }

    .gs-grade-cell {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .gs-grade-color {
      width: 20px;
      height: 20px;
      border-radius: 4px;
      flex-shrink: 0;
    }

    .gs-grade-name {
      font-weight: 600;
      min-width: 40px;
    }

    .gs-grade-label {
      color: var(--gs-text-muted);
      font-size: 0.8rem;
    }

    /* No Selection State */
    .gs-no-selection {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100%;
      min-height: 400px;
      text-align: center;
      color: var(--gs-text-muted);
    }

    .gs-no-selection i {
      font-size: 4rem;
      margin-bottom: 16px;
      opacity: 0.4;
    }

    .gs-no-selection h3 {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--gs-text-primary);
      margin-bottom: 8px;
    }

    .gs-no-selection p {
      font-size: 0.9rem;
      color: var(--gs-text-muted);
    }

    /* Empty State */
    .gs-empty-state {
      grid-column: 1 / -1;
      text-align: center;
      padding: 60px 24px;
      background: var(--gs-surface);
      border-radius: var(--gs-radius-lg);
      border: 2px dashed var(--gs-border);
    }

    .gs-empty-state i {
      font-size: 4rem;
      color: var(--gs-text-muted);
      margin-bottom: 16px;
      opacity: 0.5;
    }

    .gs-empty-state h4 {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--gs-text-primary);
      margin-bottom: 8px;
    }

    .gs-empty-state p {
      font-size: 0.9rem;
      color: var(--gs-text-muted);
      margin-bottom: 0;
      max-width: 400px;
      margin: 0 auto;
    }

    /* ============================================
       MODAL STYLES
       ============================================ */
    .gs-modal .modal-content {
      border: none;
      border-radius: var(--gs-radius-lg);
      box-shadow: var(--gs-shadow-lg);
    }

    .gs-modal .modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--gs-border);
      background: var(--gs-surface);
    }

    .gs-modal .modal-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--gs-text-primary);
    }

    .gs-modal .modal-title i {
      color: var(--gs-primary);
    }

    .gs-modal .modal-body {
      padding: 24px;
      max-height: 70vh;
      overflow-y: auto;
    }

    .gs-modal .modal-footer {
      padding: 16px 24px;
      border-top: 1px solid var(--gs-border);
      background: var(--gs-surface-secondary);
    }

    /* Boundaries Editor */
    .gs-boundaries-editor {
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-md);
      overflow: hidden;
      margin-top: 24px;
    }

    .gs-boundaries-editor-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px 16px;
      background: var(--gs-surface-secondary);
      border-bottom: 1px solid var(--gs-border);
    }

    .gs-boundaries-editor-header h5 {
      margin: 0;
      font-size: 0.95rem;
      font-weight: 600;
    }

    .gs-boundary-row {
      display: grid;
      grid-template-columns: 100px 1fr 120px 120px 100px 60px 40px;
      gap: 8px;
      padding: 12px 16px;
      border-bottom: 1px solid var(--gs-border);
      align-items: center;
    }

    .gs-boundary-row:last-child {
      border-bottom: none;
    }

    .gs-boundary-row input {
      padding: 8px 10px;
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-sm);
      font-size: 0.85rem;
    }

    .gs-boundary-row input:focus {
      border-color: var(--gs-primary);
      outline: none;
    }

    .gs-boundary-color {
      width: 32px;
      height: 32px;
      border: none;
      border-radius: var(--gs-radius-sm);
      cursor: pointer;
      padding: 0;
    }

    .gs-boundary-remove {
      background: none;
      border: none;
      color: var(--gs-danger);
      cursor: pointer;
      padding: 4px;
      border-radius: 4px;
      transition: var(--gs-transition);
    }

    .gs-boundary-remove:hover {
      background: var(--gs-danger-soft);
    }

    @media (max-width: 768px) {
      .gs-boundary-row {
        grid-template-columns: 1fr 1fr;
      }
    }

    /* ============================================
       INFO BANNER
       ============================================ */
    .gs-info-banner {
      background: var(--gs-info-soft);
      border: 1px solid var(--gs-info);
      border-radius: var(--gs-radius-md);
      padding: 16px 20px;
      margin-bottom: 24px;
      display: flex;
      align-items: flex-start;
      gap: 12px;
    }

    .gs-info-banner i {
      color: var(--gs-info);
      font-size: 24px;
      flex-shrink: 0;
    }

    .gs-info-banner-content h4 {
      margin: 0 0 4px 0;
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--gs-info);
    }

    .gs-info-banner-content p {
      margin: 0;
      font-size: 0.85rem;
      color: var(--gs-info);
      opacity: 0.8;
    }

    /* ============================================
       CONTEXT MENU
       ============================================ */
    .gs-context-menu {
      position: fixed;
      background: var(--gs-surface);
      border: 1px solid var(--gs-border);
      border-radius: var(--gs-radius-sm);
      box-shadow: var(--gs-shadow-lg);
      padding: 8px 0;
      min-width: 180px;
      z-index: 9999;
      display: none;
    }

    .gs-context-menu.active {
      display: block;
    }

    .gs-context-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 16px;
      font-size: 0.85rem;
      color: var(--gs-text-secondary);
      cursor: pointer;
      transition: var(--gs-transition);
    }

    .gs-context-item:hover {
      background: var(--gs-surface-secondary);
      color: var(--gs-text-primary);
    }

    .gs-context-item i {
      width: 18px;
      text-align: center;
    }

    .gs-context-item.danger {
      color: var(--gs-danger);
    }

    .gs-context-divider {
      height: 1px;
      background: var(--gs-border);
      margin: 8px 0;
    }

    /* ============================================
       TOAST NOTIFICATIONS
       ============================================ */
    .gs-toast-container {
      position: fixed;
      top: 24px;
      right: 24px;
      z-index: 9999;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .gs-toast {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 16px 20px;
      background: var(--gs-surface);
      border-radius: var(--gs-radius-md);
      box-shadow: var(--gs-shadow-lg);
      border-left: 4px solid;
      min-width: 320px;
      max-width: 420px;
      animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateX(100%);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    .gs-toast.success {
      border-left-color: var(--gs-success);
    }

    .gs-toast.error {
      border-left-color: var(--gs-danger);
    }

    .gs-toast.warning {
      border-left-color: var(--gs-warning);
    }

    .gs-toast-icon {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 1rem;
      flex-shrink: 0;
    }

    .gs-toast.success .gs-toast-icon {
      background: var(--gs-success-soft);
      color: var(--gs-success);
    }

    .gs-toast.error .gs-toast-icon {
      background: var(--gs-danger-soft);
      color: var(--gs-danger);
    }

    .gs-toast-content {
      flex: 1;
    }

    .gs-toast-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--gs-text-primary);
      margin-bottom: 2px;
    }

    .gs-toast-message {
      font-size: 0.85rem;
      color: var(--gs-text-secondary);
    }

    .gs-toast-close {
      width: 28px;
      height: 28px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: none;
      border: none;
      color: var(--gs-text-muted);
      cursor: pointer;
      border-radius: 50%;
      transition: var(--gs-transition);
    }

    .gs-toast-close:hover {
      background: var(--gs-surface-secondary);
      color: var(--gs-text-primary);
    }

    /* Kit bridge: inside the SP kit the --gs-* names follow the --tk-* tokens,
       so this page matches the rest of the app in light and dark mode. */
    .sp-page, .sp-dialog {
      --gs-border: var(--tk-border);
      --gs-border-light: var(--tk-border);
      --gs-danger: var(--tk-bad);
      --gs-danger-soft: var(--tk-bad-soft);
      --gs-primary: var(--tk-primary);
      --gs-primary-hover: var(--tk-primary-strong);
      --gs-primary-light: var(--tk-primary-strong);
      --gs-primary-soft: var(--tk-primary-soft);
      --gs-radius-md: var(--tk-radius);
      --gs-success: var(--tk-ok);
      --gs-success-soft: var(--tk-ok-soft);
      --gs-surface: var(--tk-surface);
      --gs-surface-secondary: var(--tk-surface-2);
      --gs-surface-tertiary: var(--tk-surface-2);
      --gs-text-light: var(--tk-ink-3);
      --gs-text-muted: var(--tk-ink-3);
      --gs-text-primary: var(--tk-ink);
      --gs-text-secondary: var(--tk-ink-2);
      --gs-warning: var(--tk-warn);
      --gs-warning-soft: var(--tk-warn-soft);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --gs-info: #93c5fd;
      --gs-info-soft: rgba(59, 130, 246, .14);
      --gs-orange: #fdba74;
      --gs-orange-soft: rgba(249, 115, 22, .14);
      --gs-purple: #c4b5fd;
      --gs-purple-soft: rgba(139, 92, 246, .14);
      --gs-shadow-lg: 0 4px 12px rgba(0, 0, 0, .3);
      --gs-shadow-md: 0 4px 12px rgba(0, 0, 0, .3);
      --gs-shadow-sm: none;
    }
    .sp-page.gs-hub { max-width: none; }
    @media (max-width: 767.98px) {
      .gs-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
    }

  </style>
@endsection

@section('content')
<div class="sp-page gs-hub">
  <x-sp.page-header eyebrow="Academics" title="Grading Scales Hub" lede="Configure and manage grade boundaries for all education levels">
    <x-slot:actions>
        <button type="button" class="sp-button sp-quiet" onclick="showSeedDefaultsModal()">
        <i class='bx bx-import'></i>
        Import Defaults
        </button>
        <button type="button" class="sp-button sp-go" onclick="showAddModal()">
        <i class='bx bx-plus'></i>
        Add Scale
        </button>
    </x-slot:actions>
  </x-sp.page-header>
  <!-- Info Banner -->
  <div class="gs-info-banner">
    <i class='bx bx-info-circle'></i>
    <div class="gs-info-banner-content">
      <h4>About Grading Scales</h4>
      <p>Grading scales define how student marks are converted to letter grades. The <strong>default</strong> scale for
        each level is automatically used when entering results.</p>
    </div>
  </div>

  <!-- Stats -->
  <div class="gs-stats-bar">
    <div class="gs-stat-card" data-filter="all">
      <div class="gs-stat-icon total">
        <i class='bx bx-slider-alt'></i>
      </div>
      <div class="gs-stat-content">
        <div class="gs-stat-value">{{ $stats['total'] }}</div>
        <div class="gs-stat-label">Total Scales</div>
      </div>
    </div>

    <div class="gs-stat-card" data-filter="active">
      <div class="gs-stat-icon active">
        <i class='bx bx-check-circle'></i>
      </div>
      <div class="gs-stat-content">
        <div class="gs-stat-value">{{ $stats['active'] }}</div>
        <div class="gs-stat-label">Active</div>
      </div>
    </div>

    <div class="gs-stat-card" data-filter="default">
      <div class="gs-stat-icon default">
        <i class='bx bx-star'></i>
      </div>
      <div class="gs-stat-content">
        <div class="gs-stat-value">{{ $stats['default'] ?? 0 }}</div>
        <div class="gs-stat-label">Default Scales</div>
      </div>
    </div>

    <div class="gs-stat-card" data-filter="inactive">
      <div class="gs-stat-icon inactive">
        <i class='bx bx-hide'></i>
      </div>
      <div class="gs-stat-content">
        <div class="gs-stat-value">{{ $stats['total'] - $stats['active'] }}</div>
        <div class="gs-stat-label">Inactive</div>
      </div>
    </div>
  </div>

  <!-- Hub Layout -->
  <div class="gs-hub-container">
    <!-- Left Panel - Scales List -->
    <div class="gs-list-panel">
      <div class="gs-list-header">
        <div class="gs-list-title">
          <h3><i class="bx bx-list-ul"></i> Grading Scales</h3>
          <span class="gs-count-badge" id="listCount">
            {{ $stats['total'] }} total
          </span>
        </div>

        <div class="gs-search-box">
          <i class="bx bx-search"></i>
          <input type="text"
                 class="gs-search-input"
                 id="scaleSearch"
                 placeholder="Search scales...">
        </div>

        <div class="gs-filter-row">
          <select class="gs-filter-select" id="levelFilter">
            <option value="">All Levels</option>
            @foreach($schoolEducationLevels as $level)
              <option value="{{ $level }}">{{ $educationLevelLabels[$level] ?? $level }}</option>
            @endforeach
          </select>
          <select class="gs-filter-select" id="statusFilter">
            <option value="">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
      </div>

      <div class="gs-list-body" id="scalesList">
        @if($gradingScales->isEmpty())
          <div class="gs-empty-state" style="text-align: center; padding: 40px 20px;">
            <i class='bx bx-slider-alt'></i>
            <h4 style="margin: 16px 0 8px;">No Grading Scales</h4>
            <p style="margin-bottom: 16px;">Start by importing default scales or creating your own.</p>
            <div style="display: flex; gap: 8px; justify-content: center;">
              <button class="sp-button sp-go sp-sm" onclick="showSeedDefaultsModal()">
                <i class='bx bx-import'></i> Import
              </button>
              <button class="sp-button sp-quiet sp-sm" onclick="showAddModal()">
                <i class='bx bx-plus'></i> Create
              </button>
            </div>
          </div>
        @else
          @foreach($gradingScales as $scale)
            <div
              class="gs-list-item {{ $loop->first ? 'active' : '' }} {{ !$scale->is_active ? 'inactive' : '' }}"
              data-scale-id="{{ $scale->id }}"
              data-scale-level="{{ $scale->education_level }}"
              data-scale-status="{{ $scale->is_active ? 'active' : 'inactive' }}"
              data-scale-type="{{ $scale->type }}"
              oncontextmenu="showContextMenu(event, {{ $scale->id }}, '{{ $scale->name }}', {{ $scale->is_active ? 'true' : 'false' }})">
              <div class="gs-level-icon {{ $scale->education_level }}">
                @switch($scale->education_level)
                  @case('nursery') <i class='bx bx-child'></i> @break
                  @case('primary') <i class='bx bx-book-open'></i> @break
                  @case('o_level') <i class='bx bx-book-reader'></i> @break
                  @case('a_level') <i class='bx bx-award'></i> @break
                  @default <i class='bx bx-slider-alt'></i>
                @endswitch
              </div>
              <div class="gs-list-info">
                <div class="gs-list-name">
                  {{ $scale->name }}
                  <span class="gs-list-code">{{ $scale->code }}</span>
                </div>
                <div class="gs-list-meta">
                  <span>{{ $educationLevelLabels[$scale->education_level] ?? $scale->education_level }}</span>
                  <span>•</span>
                  <span>{{ $scaleTypes[$scale->type] ?? $scale->type }}</span>
                </div>
              </div>
              <div class="gs-list-badge {{ $scale->is_default ? 'default' : 'type' }}">
                {{ $scale->is_default ? 'Default' : $scaleTypes[$scale->type] ?? $scale->type }}
              </div>
            </div>
          @endforeach
        @endif
      </div>

      <div class="gs-list-footer">
        <div class="gs-list-footer-actions">
          <button type="button" class="sp-button sp-go" onclick="showAddModal()">
            <i class='bx bx-plus'></i>
            Add Scale
          </button>
          <button type="button" class="sp-button sp-quiet" onclick="showSeedDefaultsModal()">
            <i class='bx bx-import'></i>
            Import Defaults
          </button>
        </div>
      </div>
    </div>

    <!-- Right Panel - Scale Detail -->
    <div class="gs-detail-panel" id="detailPanel">
      <!-- Loading State -->
      <div class="stu-loading" id="detailLoading" style="display: none;">
        <div class="stu-spinner"></div>
        <span>Loading scale details...</span>
      </div>

      @if($gradingScales->count() > 0)
        <!-- Detail Content -->
        <div id="detailContent">
          <!-- Detail Header -->
          <div class="gs-detail-header">
            <div class="gs-detail-top">
              <div class="gs-detail-level-icon nursery" id="detailLevelIcon">
                <i class='bx bx-slider-alt'></i>
              </div>
              <div class="gs-detail-info">
                <h2 class="gs-detail-name">
                  <span id="detailName">Select a Scale</span>
                  <span class="gs-detail-status active" id="detailStatus">Active</span>
                  <span class="gs-list-badge default" id="detailDefaultBadge" style="display: none;">Default</span>
                </h2>
                <div class="gs-detail-meta">
                  <span class="gs-detail-meta-item">
                    <i class="bx bx-code"></i>
                    <span id="detailCode">--</span>
                  </span>
                  <span class="gs-detail-meta-item">
                    <i class="bx bx-layer"></i>
                    <span id="detailLevel">--</span>
                  </span>
                  <span class="gs-detail-meta-item">
                    <i class="bx bx-category"></i>
                    <span id="detailType">--</span>
                  </span>
                </div>
                <p style="margin-top: 12px; color: var(--gs-text-secondary); font-size: 0.9rem;" id="detailDescription">
                  No description available
                </p>
              </div>
              <div class="gs-detail-actions">
                <button type="button" class="sp-button sp-quiet" id="editScaleBtn" onclick="showEditModal()">
                  <i class='bx bx-edit'></i>
                  Edit
                </button>
                <button type="button" class="sp-button sp-quiet" id="toggleStatusBtn"
                        onclick="toggleStatus()">
                  <i class='bx bx-hide'></i>
                  Deactivate
                </button>
              </div>
            </div>

            <!-- Quick Stats -->
            <div class="gs-quick-stats">
              <div class="gs-quick-stat">
                <div class="gs-quick-stat-value" id="detailGradesCount">--</div>
                <div class="gs-quick-stat-label">Grade Boundaries</div>
              </div>
              <div class="gs-quick-stat">
                <div class="gs-quick-stat-value" id="detailMinScore">--</div>
                <div class="gs-quick-stat-label">Min Score</div>
              </div>
              <div class="gs-quick-stat">
                <div class="gs-quick-stat-value" id="detailMaxScore">--</div>
                <div class="gs-quick-stat-label">Max Score</div>
              </div>
              <div class="gs-quick-stat">
                <div class="gs-quick-stat-value" id="detailColorCount">--</div>
                <div class="gs-quick-stat-label">Unique Colors</div>
              </div>
            </div>
          </div>

          <!-- Boundaries Table -->
          <div class="gs-boundaries-section">
            <table class="gs-boundaries-table">
              <thead>
              <tr>
                <th>Grade</th>
                <th>Label</th>
                <th>Score Range</th>
                <th>Points</th>
                <th>Color</th>
              </tr>
              </thead>
              <tbody id="boundariesTableBody">
              <tr>
                <td colspan="5" style="text-align: center; padding: 40px; color: var(--gs-text-muted);">
                  <i class='bx bx-slider-alt' style="font-size: 2rem; display: block; margin-bottom: 8px;"></i>
                  Select a grading scale to view its boundaries
                </td>
              </tr>
              </tbody>
            </table>
          </div>
        </div>
      @else
        <div class="gs-no-selection">
          <i class='bx bx-slider-alt'></i>
          <h3>No Grading Scales Yet</h3>
          <p>Import default scales or create your first grading scale to get started.</p>
          <div style="display: flex; gap: 12px; margin-top: 16px;">
            <button type="button" class="sp-button sp-go" onclick="showSeedDefaultsModal()">
              <i class='bx bx-import'></i> Import Defaults
            </button>
            <button type="button" class="sp-button sp-quiet" onclick="showAddModal()">
              <i class='bx bx-plus'></i> Create Scale
            </button>
          </div>
        </div>
      @endif
    </div>
  </div>

  <!-- Context Menu -->
  <div class="gs-context-menu" id="contextMenu">
    <div class="gs-context-item" data-action="view">
      <i class="bx bx-show"></i>
      View Details
    </div>
    <div class="gs-context-item" data-action="edit">
      <i class="bx bx-edit"></i>
      Edit Scale
    </div>
    <div class="gs-context-item" data-action="setDefault">
      <i class="bx bx-star"></i>
      Set as Default
    </div>
    <div class="gs-context-divider"></div>
    <div class="gs-context-item" data-action="activateDeactivate">
      <i class="bx bx-hide"></i>
      <span>Deactivate</span>
    </div>
    <div class="gs-context-item danger" data-action="delete">
      <i class="bx bx-trash"></i>
      Delete
    </div>
  </div>

  <!-- Toast Container -->
  <div class="gs-toast-container" id="toastContainer"></div>

  <!-- Keep the original modals (Add/Edit, Seed Defaults, Delete) -->
  <!-- Add/Edit Modal -->
  <div class="modal fade sp-dialog gs-modal" id="scaleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Add Grading Scale</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="scaleForm">
          <div class="modal-body">
            <input type="hidden" id="scaleId" name="id">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
              <div>
                <label class="stu-form-label">Scale Name <span class="required">*</span></label>
                <input type="text" id="scaleName" name="name" class="stu-form-input" required
                       placeholder="e.g., CBC O-Level Grading">
              </div>
              <div>
                <label class="stu-form-label">Code <span class="required">*</span></label>
                <input type="text" id="scaleCode" name="code" class="stu-form-input" required
                       placeholder="e.g., CBC_OLEVEL" maxlength="20">
              </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
              <div>
                <label class="stu-form-label">Education Level <span class="required">*</span></label>
                <select id="educationLevel" name="education_level" class="stu-form-select" required>
                  @foreach($schoolEducationLevels as $level)
                    <option value="{{ $level }}">{{ $educationLevelLabels[$level] ?? $level }}</option>
                  @endforeach
                </select>
              </div>
              <div>
                <label class="stu-form-label">Type <span class="required">*</span></label>
                <select id="scaleType" name="type" class="stu-form-select" required>
                  @foreach($scaleTypes as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <div style="margin-bottom: 20px;">
              <label class="stu-form-label">Description</label>
              <textarea id="scaleDescription" name="description" class="stu-form-input" rows="2"
                        placeholder="Brief description of this grading scale..."></textarea>
            </div>

            <div style="margin-bottom: 20px;">
              <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" id="isDefault" name="is_default" value="1">
                Set as default for this education level
              </label>
            </div>

            <!-- Boundaries Editor -->
            <div class="gs-boundaries-editor">
              <div class="gs-boundaries-editor-header">
                <h5>Grade Boundaries</h5>
                <button type="button" class="sp-button sp-go sp-sm" onclick="addBoundaryRow()">
                  <i class='bx bx-plus'></i> Add Grade
                </button>
              </div>
              <div id="boundariesContainer">
                <!-- Boundary rows will be added here -->
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go" id="submitBtn">
              <i class='bx bx-save'></i> Save Scale
            </button>
          </div>
        </form>
      </div>
    </div>

  </div>

  <!-- Seed Defaults Modal -->
  <div class="modal fade sp-dialog gs-modal" id="seedDefaultsModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Import Default Grading Scales</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <!-- Keep original modal content -->
          <div style="text-align: center; margin-bottom: 20px;">
            <div
              style="width: 64px; height: 64px; background: var(--gs-success-soft); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
              <i class='bx bx-import' style="font-size: 32px; color: var(--gs-success);"></i>
            </div>
            <h4 style="margin: 0 0 8px; color: var(--gs-text-primary);">Uganda Grading Scales</h4>
            <p style="color: var(--gs-text-secondary); margin: 0;">Based on your school type, the following grading
              scales will be imported:</p>
          </div>

          <div
            style="background: var(--gs-surface-secondary); border-radius: var(--gs-radius-md); padding: 16px; margin-bottom: 16px;">
            <div style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin-bottom: 12px;">
              @foreach($schoolInfo['level_labels'] as $label)
                <span class="gs-badge"
                      style="background: var(--gs-purple-soft); color: var(--gs-purple); padding: 6px 14px; font-size: 13px;">
                {{ $label }}
              </span>
              @endforeach
            </div>
            <ul style="margin: 0; padding-left: 20px; color: var(--gs-text-secondary); font-size: 14px;">
              @if(in_array('nursery', $schoolEducationLevels))
                <li>Nursery Progress Scale (Excelling → Developing)</li>
              @endif
              @if(in_array('primary', $schoolEducationLevels))
                <li>Primary Subject Grading (1-9)</li>
                <li>PLE Division Grading (Div 1-4)</li>
              @endif
              @if(in_array('o_level', $schoolEducationLevels))
                <li>CBC O-Level Grading (A-E) - <strong>Default</strong></li>
                <li>Legacy O-Level Grading (D1-F9)</li>
              @endif
              @if(in_array('a_level', $schoolEducationLevels))
                <li>A-Level Principal Grading (A-F)</li>
                <li>A-Level Subsidiary Grading (O1-O3)</li>
              @endif
            </ul>
          </div>

          <div
            style="background: #fff8e6; border: 1px solid #ffe08a; border-radius: var(--gs-radius-sm); padding: 12px; display: flex; gap: 10px; align-items: flex-start;">
            <i class='bx bx-info-circle' style="color: #b89500; font-size: 20px; flex-shrink: 0;"></i>
            <p style="margin: 0; font-size: 13px; color: #7a6400;">
              <strong>Note:</strong> Only grading scales matching your school's education levels will be imported.
              Existing scales won't be duplicated.
            </p>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="sp-button sp-go" onclick="seedDefaults()" id="importBtn">
            <i class='bx bx-import'></i> Import Scales
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade sp-dialog gs-modal" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
      <div class="modal-content">
        <div class="modal-header" style="background: var(--gs-danger);">
          <h5 class="modal-title">Delete Grading Scale</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center">
          <i class='bx bx-trash' style="font-size: 48px; color: var(--gs-danger); margin-bottom: 16px;"></i>
          <p>Are you sure you want to delete <strong id="deleteScaleName"></strong>?</p>
        </div>
        <div class="modal-footer justify-content-center">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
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
    const scaleModal = new bootstrap.Modal(document.getElementById('scaleModal'));
    const seedDefaultsModal = new bootstrap.Modal(document.getElementById('seedDefaultsModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

    let currentScaleId = null;
    let contextMenuScaleId = null;
    let contextMenuIsActive = false;
    let boundaryIndex = 0;
    let deleteId = null;

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
      // Load first scale on page load
      const firstScale = document.querySelector('.gs-list-item');
      if (firstScale) {
        currentScaleId = firstScale.dataset.scaleId;
        loadScaleDetails(currentScaleId);
      }

      // Scale list click handler
      document.querySelectorAll('.gs-list-item').forEach(item => {
        item.addEventListener('click', function(e) {
          const scaleId = this.dataset.scaleId;
          if (scaleId === currentScaleId) return;

          // Update active state
          document.querySelectorAll('.gs-list-item').forEach(i => i.classList.remove('active'));
          this.classList.add('active');

          currentScaleId = scaleId;
          loadScaleDetails(scaleId);
        });
      });

      // Search functionality
      const searchInput = document.getElementById('scaleSearch');
      let searchTimeout;

      searchInput?.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const searchTerm = this.value.toLowerCase().trim();

        searchTimeout = setTimeout(() => {
          document.querySelectorAll('.gs-list-item').forEach(item => {
            const scaleName = item.querySelector('.gs-list-name').textContent.toLowerCase();
            const scaleCode = item.querySelector('.gs-list-code')?.textContent.toLowerCase() || '';
            const matches = scaleName.includes(searchTerm) || scaleCode.includes(searchTerm);
            item.style.display = matches ? 'flex' : 'none';
          });
        }, 300);
      });

      // Filter functionality
      document.getElementById('levelFilter')?.addEventListener('change', applyFilters);
      document.getElementById('statusFilter')?.addEventListener('change', applyFilters);

      // Stats card click filters
      document.querySelectorAll('.gs-stat-card').forEach(card => {
        card.addEventListener('click', function() {
          const filter = this.dataset.filter;

          // Reset all cards
          document.querySelectorAll('.gs-stat-card').forEach(c => c.classList.remove('active'));
          this.classList.add('active');

          // Apply filter
          const statusFilter = document.getElementById('statusFilter');
          if (filter === 'active') {
            statusFilter.value = 'active';
          } else if (filter === 'inactive') {
            statusFilter.value = 'inactive';
          } else if (filter === 'default') {
            // Filter for default scales
            document.querySelectorAll('.gs-list-item').forEach(item => {
              const isDefault = item.querySelector('.gs-list-badge')?.textContent === 'Default';
              item.style.display = isDefault ? 'flex' : 'none';
            });
            return;
          } else {
            statusFilter.value = '';
          }

          applyFilters();
        });
      });

      // Context menu
      document.querySelectorAll('.gs-context-item').forEach(item => {
        item.addEventListener('click', function() {
          const action = this.dataset.action;
          handleContextAction(action, contextMenuScaleId);
          document.getElementById('contextMenu').classList.remove('active');
        });
      });

      // Close context menu on click outside
      document.addEventListener('click', function(e) {
        const contextMenu = document.getElementById('contextMenu');
        if (!contextMenu.contains(e.target)) {
          contextMenu.classList.remove('active');
        }
      });

      // Initialize form submission
      document.getElementById('scaleForm')?.addEventListener('submit', handleFormSubmit);

      // Initialize delete confirmation
      document.getElementById('confirmDeleteBtn')?.addEventListener('click', handleDelete);

      // Initialize boundary editor
      initializeBoundaryEditor();
    });

    // ============================================
    // LOAD SCALE DETAILS
    // ============================================
    async function loadScaleDetails(scaleId) {
      const detailLoading = document.getElementById('detailLoading');
      const detailContent = document.getElementById('detailContent');

      if (detailLoading) detailLoading.style.display = 'flex';
      if (detailContent) detailContent.style.opacity = '0.5';

      try {
        const response = await fetch(`/grading-scales/${scaleId}`);
        const data = await response.json();

        if (data.success) {
          updateDetailPanel(data.scale);
        } else {
        }
      } catch (error) {
        console.error('Error:', error);
      } finally {
        if (detailLoading) detailLoading.style.display = 'none';
        if (detailContent) detailContent.style.opacity = '1';
      }
    }

    // Update detail panel
    function updateDetailPanel(scale) {
      // Update header
      document.getElementById('detailName').textContent = scale.name;
      document.getElementById('detailCode').textContent = scale.code;
      document.getElementById('detailLevel').textContent = scale.education_level_label || scale.education_level;
      document.getElementById('detailType').textContent = scale.type_label || scale.type;
      document.getElementById('detailDescription').textContent = scale.description || 'No description available';

      // Update status
      const statusBadge = document.getElementById('detailStatus');
      if (statusBadge) {
        statusBadge.textContent = scale.is_active ? 'Active' : 'Inactive';
        statusBadge.className = 'gs-detail-status ' + (scale.is_active ? 'active' : 'inactive');
      }

      // Update default badge
      const defaultBadge = document.getElementById('detailDefaultBadge');
      if (defaultBadge) {
        defaultBadge.style.display = scale.is_default ? 'inline-block' : 'none';
      }

      // Update level icon
      const levelIcon = document.getElementById('detailLevelIcon');
      if (levelIcon) {
        levelIcon.className = 'gs-detail-level-icon ' + scale.education_level;
        const iconMap = {
          'nursery': 'bx-child',
          'primary': 'bx-book-open',
          'o_level': 'bx-book-reader',
          'a_level': 'bx-award'
        };
        levelIcon.innerHTML = `<i class='bx ${iconMap[scale.education_level] || 'bx-slider-alt'}'></i>`;
      }

      // Update toggle button
      const toggleBtn = document.getElementById('toggleStatusBtn');
      if (toggleBtn) {
        toggleBtn.innerHTML = scale.is_active ?
          '<i class="bx bx-hide"></i> Deactivate' :
          '<i class="bx bx-show"></i> Activate';
        toggleBtn.onclick = function() {
          toggleStatus(scale.id);
        };
      }

      // Update edit button
      const editBtn = document.getElementById('editScaleBtn');
      if (editBtn) {
        editBtn.onclick = function() {
          showEditModal(scale.id);
        };
      }

      // Calculate quick stats
      if (scale.boundaries && scale.boundaries.length > 0) {
        const boundaries = scale.boundaries;
        const minScore = Math.min(...boundaries.map(b => b.min_score));
        const maxScore = Math.max(...boundaries.map(b => b.max_score));
        const uniqueColors = new Set(boundaries.map(b => b.color)).size;

        document.getElementById('detailGradesCount').textContent = boundaries.length;
        document.getElementById('detailMinScore').textContent = minScore + '%';
        document.getElementById('detailMaxScore').textContent = maxScore + '%';
        document.getElementById('detailColorCount').textContent = uniqueColors;

        // Update boundaries table
        updateBoundariesTable(boundaries);
      }
    }

    // Update boundaries table
    function updateBoundariesTable(boundaries) {
      const tbody = document.getElementById('boundariesTableBody');
      if (!tbody) return;

      tbody.innerHTML = '';

      boundaries.forEach(boundary => {
        const row = document.createElement('tr');
        row.innerHTML = `
        <td>
          <div class="gs-grade-cell">
            <div class="gs-grade-color" style="background: ${boundary.color}"></div>
            <span class="gs-grade-name">${boundary.grade}</span>
          </div>
        </td>
        <td>${boundary.grade_label || '-'}</td>
        <td>${boundary.min_score} - ${boundary.max_score}%</td>
        <td>${boundary.points || '-'}</td>
        <td>
          <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 20px; height: 20px; background: ${boundary.color}; border-radius: 4px;"></div>
            <span style="font-size: 0.85rem; color: var(--gs-text-muted);">${boundary.color}</span>
          </div>
        </td>
      `;
        tbody.appendChild(row);
      });
    }

    // Apply filters
    function applyFilters() {
      const level = document.getElementById('levelFilter')?.value || '';
      const status = document.getElementById('statusFilter')?.value || '';

      document.querySelectorAll('.gs-list-item').forEach(item => {
        const itemLevel = item.dataset.scaleLevel;
        const itemStatus = item.dataset.scaleStatus;

        const levelMatch = !level || itemLevel === level;
        const statusMatch = !status || itemStatus === status;

        item.style.display = levelMatch && statusMatch ? 'flex' : 'none';
      });
    }

    // ============================================
    // CONTEXT MENU FUNCTIONS
    // ============================================
    function showContextMenu(event, scaleId, scaleName, isActive) {
      event.preventDefault();
      contextMenuScaleId = scaleId;
      contextMenuIsActive = isActive;

      const menu = document.getElementById('contextMenu');
      const activateDeactivateItem = menu.querySelector('[data-action="activateDeactivate"] span');
      const activateDeactivateIcon = menu.querySelector('[data-action="activateDeactivate"] i');

      if (activateDeactivateItem && activateDeactivateIcon) {
        if (isActive) {
          activateDeactivateItem.textContent = 'Deactivate';
          activateDeactivateIcon.className = 'bx bx-hide';
        } else {
          activateDeactivateItem.textContent = 'Activate';
          activateDeactivateIcon.className = 'bx bx-show';
        }
      }

      menu.style.left = event.pageX + 'px';
      menu.style.top = event.pageY + 'px';
      menu.classList.add('active');
    }

    function handleContextAction(action, scaleId) {
      switch (action) {
        case 'view':
          // Already viewing
          break;
        case 'edit':
          showEditModal(scaleId);
          break;
        case 'setDefault':
          setDefault(scaleId);
          break;
        case 'activateDeactivate':
          toggleStatus(scaleId);
          break;
        case 'delete':
          const scaleElement = document.querySelector(`.gs-list-item[data-scale-id="${scaleId}"]`);
          const scaleName = scaleElement?.querySelector('.gs-list-name')?.textContent || 'this scale';
          confirmDelete(scaleId, scaleName);
          break;
      }
    }

    // ============================================
    // MODAL FUNCTIONS (From Original Code)
    // ============================================
    function initializeBoundaryEditor() {
      boundaryIndex = 0;
    }

    function addBoundaryRow(data = {}) {
      const container = document.getElementById('boundariesContainer');
      const row = document.createElement('div');
      row.className = 'gs-boundary-row';
      row.innerHTML = `
      <input type="text" name="boundaries[${boundaryIndex}][grade]" placeholder="Grade" value="${data.grade || ''}" required>
      <input type="text" name="boundaries[${boundaryIndex}][grade_label]" placeholder="Label (e.g., Excellent)" value="${data.grade_label || ''}">
      <input type="number" name="boundaries[${boundaryIndex}][min_score]" placeholder="Min %" value="${data.min_score ?? ''}" min="0" max="100" step="0.01" required>
      <input type="number" name="boundaries[${boundaryIndex}][max_score]" placeholder="Max %" value="${data.max_score ?? ''}" min="0" max="100" step="0.01" required>
      <input type="number" name="boundaries[${boundaryIndex}][points]" placeholder="Pts" value="${data.points ?? ''}">
      <input type="color" class="gs-boundary-color" name="boundaries[${boundaryIndex}][color]" value="${data.color || '#6b7280'}">
      <button type="button" class="gs-boundary-remove" onclick="this.parentElement.remove()">
        <i class='bx bx-x' style="font-size: 20px;"></i>
      </button>
    `;
      container.appendChild(row);
      boundaryIndex++;
    }

    // Show add modal
    function showAddModal() {
      document.getElementById('modalTitle').textContent = 'Add Grading Scale';
      document.getElementById('scaleForm').reset();
      document.getElementById('scaleId').value = '';
      document.getElementById('boundariesContainer').innerHTML = '';
      boundaryIndex = 0;

      // Add 5 default rows
      for (let i = 0; i < 5; i++) {
        addBoundaryRow();
      }

      scaleModal.show();
    }

    // Show edit modal
    async function showEditModal(id) {
      try {
        const response = await fetch(`/grading-scales/${id}`);
        const data = await response.json();

        if (data.success) {
          const scale = data.scale;
          document.getElementById('modalTitle').textContent = 'Edit Grading Scale';
          document.getElementById('scaleId').value = scale.id;
          document.getElementById('scaleName').value = scale.name;
          document.getElementById('scaleCode').value = scale.code;
          document.getElementById('educationLevel').value = scale.education_level;
          document.getElementById('scaleType').value = scale.type;
          document.getElementById('scaleDescription').value = scale.description || '';
          document.getElementById('isDefault').checked = scale.is_default;

          // Load boundaries
          document.getElementById('boundariesContainer').innerHTML = '';
          boundaryIndex = 0;
          scale.boundaries.forEach(boundary => {
            addBoundaryRow(boundary);
          });

          scaleModal.show();
        }
      } catch (error) {
      }
    }

    // Submit form
    async function handleFormSubmit(e) {
      e.preventDefault();

      const id = document.getElementById('scaleId').value;
      const isEdit = !!id;
      const url = isEdit ? `/grading-scales/${id}` : '/grading-scales';
      const method = isEdit ? 'PUT' : 'POST';

      // Collect form data
      const formData = new FormData(this);
      const data = {
        name: formData.get('name'),
        code: formData.get('code'),
        education_level: formData.get('education_level'),
        type: formData.get('type'),
        description: formData.get('description'),
        is_default: document.getElementById('isDefault').checked,
        boundaries: []
      };

      // Collect boundaries
      const boundaryRows = document.querySelectorAll('.gs-boundary-row');
      boundaryRows.forEach((row, idx) => {
        const inputs = row.querySelectorAll('input');
        data.boundaries.push({
          grade: inputs[0].value,
          grade_label: inputs[1].value || null,
          min_score: parseFloat(inputs[2].value),
          max_score: parseFloat(inputs[3].value),
          points: inputs[4].value ? parseInt(inputs[4].value) : null,
          color: inputs[5].value
        });
      });

      const submitBtn = document.getElementById('submitBtn');
      const originalBtnText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Saving...';
      submitBtn.disabled = true;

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
          scaleModal.hide();
          setTimeout(() => location.reload(), 1000);
        } else {
          submitBtn.innerHTML = originalBtnText;
          submitBtn.disabled = false;
        }
      } catch (error) {
        submitBtn.innerHTML = originalBtnText;
        submitBtn.disabled = false;
      }
    }

    // ============================================
    // SCALE ACTIONS (From Original Code)
    // ============================================
    // Set as default
    async function setDefault(id) {
      try {
        const response = await fetch(`/grading-scales/${id}/set-default`, {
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

    // Toggle status
    async function toggleStatus(id) {
      try {
        const response = await fetch(`/grading-scales/${id}/toggle-status`, {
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

    // Delete
    function confirmDelete(id, name) {
      deleteId = id;
      document.getElementById('deleteScaleName').textContent = name;
      deleteModal.show();
    }

    async function handleDelete() {
      if (!deleteId) return;

      const deleteBtn = document.getElementById('confirmDeleteBtn');
      const originalBtnText = deleteBtn.innerHTML;
      deleteBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Deleting...';
      deleteBtn.disabled = true;

      try {
        const response = await fetch(`/grading-scales/${deleteId}`, {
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
          deleteBtn.innerHTML = originalBtnText;
          deleteBtn.disabled = false;
        }
      } catch (error) {
        deleteBtn.innerHTML = originalBtnText;
        deleteBtn.disabled = false;
      }
    }

    // Seed defaults
    function showSeedDefaultsModal() {
      seedDefaultsModal.show();
    }

    async function seedDefaults() {
      const btn = document.getElementById('importBtn');
      const originalBtnText = btn.innerHTML;
      btn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Importing...';
      btn.disabled = true;

      try {
        const response = await fetch('/grading-scales/seed-defaults', {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
          }
        });

        const result = await response.json();
        if (result.success) {
          seedDefaultsModal.hide();
          setTimeout(() => location.reload(), 1000);
        } else {
          btn.innerHTML = originalBtnText;
          btn.disabled = false;
        }
      } catch (error) {
        btn.innerHTML = originalBtnText;
        btn.disabled = false;
      }
    }

    // ============================================
    // UTILITY FUNCTIONS
    // ============================================
    // Toast notification
  </script>
@endsection
