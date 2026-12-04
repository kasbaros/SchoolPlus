@php use Carbon\Carbon; @endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'Student Profile - ' . ($student->first_name ?? '') . ' ' . ($student->surname ?? ''))

@section('vendor-style')
  <style>
    /* ============================================
       STUDENT PROFILE - MODERN DETAIL VIEW
       ============================================ */

    :root {
      /* Core Palette */
      --sp-primary: #3b5bdb;
      --sp-primary-light: #4c6ef5;
      --sp-primary-soft: rgba(59, 91, 219, 0.08);
      --sp-primary-glow: rgba(59, 91, 219, 0.15);

      /* Status Colors */
      --sp-success: #12b886;
      --sp-success-soft: rgba(18, 184, 134, 0.1);
      --sp-danger: #fa5252;
      --sp-danger-soft: rgba(250, 82, 82, 0.1);
      --sp-warning: #fab005;
      --sp-warning-soft: rgba(250, 176, 5, 0.1);
      --sp-info: #228be6;
      --sp-info-soft: rgba(34, 139, 230, 0.1);
      --sp-orange: #fd7e14;
      --sp-orange-soft: rgba(253, 126, 20, 0.1);
      --sp-purple: #7950f2;
      --sp-purple-soft: rgba(121, 80, 242, 0.1);
      --sp-pink: #e64980;
      --sp-pink-soft: rgba(230, 73, 128, 0.1);
      --sp-cyan: #15aabf;
      --sp-cyan-soft: rgba(21, 170, 191, 0.1);

      /* Surfaces */
      --sp-surface: #ffffff;
      --sp-surface-secondary: #f8f9fa;
      --sp-surface-tertiary: #f1f3f5;
      --sp-border: #e9ecef;
      --sp-border-light: #f1f3f5;

      /* Text */
      --sp-text-primary: #212529;
      --sp-text-secondary: #495057;
      --sp-text-muted: #868e96;

      /* Effects */
      --sp-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);
      --sp-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);
      --sp-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
      --sp-shadow-focus: 0 0 0 3px var(--sp-primary-glow);
      --sp-radius-sm: 8px;
      --sp-radius-md: 12px;
      --sp-radius-lg: 16px;
      --sp-radius-xl: 20px;
      --sp-transition: all 0.2s ease;
      --sp-transition-fast: all 0.15s ease;
    }

    /* ============================================
       BACK NAVIGATION
       ============================================ */
    .sp-back-nav {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 16px;
      font-size: 0.9rem;
      font-weight: 500;
      color: var(--sp-text-secondary);
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-sm);
      text-decoration: none;
      transition: var(--sp-transition);
      margin-bottom: 20px;
    }

    .sp-back-nav:hover {
      background: var(--sp-surface-secondary);
      color: var(--sp-primary);
      border-color: var(--sp-primary-soft);
    }

    /* ============================================
       PROFILE HEADER
       ============================================ */
    .sp-profile-header {
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-lg);
      padding: 28px;
      margin-bottom: 24px;
    }

    .sp-header-top {
      display: flex;
      align-items: flex-start;
      gap: 24px;
      margin-bottom: 24px;
    }

    @media (max-width: 767px) {
      .sp-header-top {
        flex-direction: column;
        align-items: center;
        text-align: center;
      }
    }

    .sp-avatar {
      width: 100px;
      height: 100px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--sp-radius-lg);
      font-size: 2rem;
      font-weight: 700;
      flex-shrink: 0;
    }

    .sp-avatar.male {
      background: var(--sp-info-soft);
      color: var(--sp-info);
    }

    .sp-avatar.female {
      background: var(--sp-pink-soft);
      color: var(--sp-pink);
    }

    .sp-header-info {
      flex: 1;
      min-width: 0;
    }

    .sp-name-row {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 8px;
    }

    .sp-name {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--sp-text-primary);
      margin: 0;
    }

    .sp-status-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 14px;
      font-size: 0.8rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .sp-status-badge.active {
      background: var(--sp-success);
      color: white;
    }

    .sp-status-badge.inactive {
      background: var(--sp-danger);
      color: white;
    }

    .sp-status-badge i {
      font-size: 0.6rem;
    }

    .sp-meta-row {
      display: flex;
      align-items: center;
      gap: 20px;
      flex-wrap: wrap;
      margin-bottom: 12px;
    }

    .sp-meta-item {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 0.95rem;
      color: var(--sp-text-secondary);
    }

    .sp-meta-item i {
      color: var(--sp-text-muted);
    }

    .sp-meta-item.highlight {
      color: var(--sp-primary);
      font-weight: 600;
    }

    .sp-tags {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .sp-tag {
      padding: 4px 12px;
      font-size: 0.8rem;
      font-weight: 500;
      border-radius: 6px;
      background: var(--sp-surface-secondary);
      color: var(--sp-text-secondary);
    }

    .sp-tag.boarding {
      background: var(--sp-purple-soft);
      color: var(--sp-purple);
    }

    .sp-tag.day {
      background: var(--sp-orange-soft);
      color: var(--sp-orange);
    }

    .sp-tag.new {
      background: var(--sp-success-soft);
      color: var(--sp-success);
    }

    .sp-header-actions {
      display: flex;
      gap: 10px;
      flex-shrink: 0;
    }

    @media (max-width: 767px) {
      .sp-header-actions {
        width: 100%;
        justify-content: center;
      }
    }

    .sp-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      font-size: 0.875rem;
      font-weight: 600;
      border: none;
      border-radius: var(--sp-radius-sm);
      cursor: pointer;
      transition: var(--sp-transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .sp-btn-primary {
      color: white;
      background: var(--sp-primary);
    }

    .sp-btn-primary:hover {
      background: var(--sp-primary-light);
      color: white;
      transform: translateY(-1px);
      box-shadow: var(--sp-shadow-md);
    }

    .sp-btn-secondary {
      color: var(--sp-text-secondary);
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
    }

    .sp-btn-secondary:hover {
      background: var(--sp-surface-secondary);
      color: var(--sp-text-primary);
      border-color: var(--sp-text-muted);
    }

    .sp-btn-success {
      color: white;
      background: var(--sp-success);
    }

    .sp-btn-success:hover {
      background: #0ca678;
      color: white;
    }

    .sp-btn-icon {
      width: 40px;
      height: 40px;
      padding: 0;
      justify-content: center;
    }

    /* Quick Stats */
    .sp-quick-stats {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 16px;
    }

    @media (max-width: 1199px) {
      .sp-quick-stats {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    @media (max-width: 767px) {
      .sp-quick-stats {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .sp-quick-stat {
      padding: 16px;
      background: var(--sp-surface-secondary);
      border-radius: var(--sp-radius-sm);
      text-align: center;
      transition: var(--sp-transition);
    }

    .sp-quick-stat:hover {
      background: var(--sp-primary-soft);
    }

    .sp-quick-stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--sp-text-primary);
      margin-bottom: 4px;
    }

    .sp-quick-stat-label {
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--sp-text-muted);
    }

    /* ============================================
       MAIN TABS
       ============================================ */
    .sp-tabs-container {
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-lg);
      overflow: hidden;
    }

    .sp-tabs {
      display: flex;
      gap: 0;
      padding: 0 24px;
      border-bottom: 1px solid var(--sp-border);
      background: var(--sp-surface);
      overflow-x: auto;
    }

    .sp-tab {
      padding: 16px 20px;
      font-size: 0.9rem;
      font-weight: 500;
      color: var(--sp-text-muted);
      background: none;
      border: none;
      border-bottom: 2px solid transparent;
      cursor: pointer;
      transition: var(--sp-transition);
      margin-bottom: -1px;
      white-space: nowrap;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .sp-tab:hover {
      color: var(--sp-text-primary);
    }

    .sp-tab.active {
      color: var(--sp-primary);
      border-bottom-color: var(--sp-primary);
    }

    .sp-tab-badge {
      padding: 2px 8px;
      font-size: 0.7rem;
      font-weight: 600;
      border-radius: 10px;
      background: var(--sp-danger);
      color: white;
    }

    /* Tab Content */
    .sp-tab-content {
      padding: 24px;
    }

    .sp-tab-pane {
      display: none;
    }

    .sp-tab-pane.active {
      display: block;
    }

    /* ============================================
       INFO CARDS
       ============================================ */
    .sp-section-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--sp-text-primary);
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .sp-section-title i {
      color: var(--sp-primary);
    }

    .sp-info-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
    }

    @media (max-width: 991px) {
      .sp-info-grid {
        grid-template-columns: 1fr;
      }
    }

    .sp-info-card {
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-md);
      overflow: hidden;
    }

    .sp-info-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 20px;
      background: var(--sp-surface-secondary);
      border-bottom: 1px solid var(--sp-border);
    }

    .sp-info-card-header h4 {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--sp-text-primary);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .sp-info-card-header h4 i {
      color: var(--sp-primary);
    }

    .sp-info-card-body {
      padding: 20px;
    }

    .sp-info-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px 0;
      border-bottom: 1px solid var(--sp-border-light);
    }

    .sp-info-row:last-child {
      border-bottom: none;
    }

    .sp-info-label {
      font-size: 0.9rem;
      color: var(--sp-text-muted);
    }

    .sp-info-value {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--sp-text-primary);
      text-align: right;
    }

    /* ============================================
       GUARDIAN CARD
       ============================================ */
    .sp-guardian-card {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 20px;
      background: var(--sp-surface-secondary);
      border-radius: var(--sp-radius-md);
      margin-bottom: 16px;
    }

    .sp-guardian-card:last-child {
      margin-bottom: 0;
    }

    .sp-guardian-avatar {
      width: 56px;
      height: 56px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sp-primary-soft);
      color: var(--sp-primary);
      border-radius: 50%;
      font-size: 1.4rem;
      flex-shrink: 0;
    }

    .sp-guardian-info {
      flex: 1;
    }

    .sp-guardian-name {
      font-size: 1rem;
      font-weight: 600;
      color: var(--sp-text-primary);
      margin-bottom: 4px;
    }

    .sp-guardian-role {
      font-size: 0.85rem;
      color: var(--sp-text-muted);
      margin-bottom: 8px;
    }

    .sp-guardian-contact-info {
      display: flex;
      gap: 16px;
      font-size: 0.85rem;
      color: var(--sp-text-secondary);
    }

    .sp-guardian-contact-info span {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .sp-guardian-contact-info i {
      color: var(--sp-text-muted);
    }

    .sp-guardian-actions {
      display: flex;
      gap: 8px;
    }

    .sp-guardian-action-btn {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: 50%;
      color: var(--sp-text-secondary);
      text-decoration: none;
      transition: var(--sp-transition-fast);
    }

    .sp-guardian-action-btn:hover {
      background: var(--sp-primary);
      border-color: var(--sp-primary);
      color: white;
    }

    .sp-guardian-action-btn.sms:hover {
      background: var(--sp-success);
      border-color: var(--sp-success);
    }

    .sp-guardian-action-btn.call:hover {
      background: var(--sp-info);
      border-color: var(--sp-info);
    }

    /* ============================================
       ATTENDANCE STATS
       ============================================ */
    .sp-attendance-summary {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 767px) {
      .sp-attendance-summary {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .sp-attendance-stat {
      padding: 20px;
      background: var(--sp-surface-secondary);
      border-radius: var(--sp-radius-sm);
      text-align: center;
    }

    .sp-attendance-stat-value {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .sp-attendance-stat-value.present {
      color: var(--sp-success);
    }

    .sp-attendance-stat-value.absent {
      color: var(--sp-danger);
    }

    .sp-attendance-stat-value.late {
      color: var(--sp-warning);
    }

    .sp-attendance-stat-value.excused {
      color: var(--sp-info);
    }

    .sp-attendance-stat-label {
      font-size: 0.85rem;
      color: var(--sp-text-muted);
    }

    /* ============================================
       FEES SUMMARY
       ============================================ */
    .sp-fees-summary {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    @media (max-width: 767px) {
      .sp-fees-summary {
        grid-template-columns: 1fr;
      }
    }

    .sp-fees-card {
      padding: 20px;
      border-radius: var(--sp-radius-sm);
      text-align: center;
    }

    .sp-fees-card.total {
      background: var(--sp-primary-soft);
    }

    .sp-fees-card.paid {
      background: var(--sp-success-soft);
    }

    .sp-fees-card.balance {
      background: var(--sp-danger-soft);
    }

    .sp-fees-value {
      font-size: 1.5rem;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .sp-fees-card.total .sp-fees-value {
      color: var(--sp-primary);
    }

    .sp-fees-card.paid .sp-fees-value {
      color: var(--sp-success);
    }

    .sp-fees-card.balance .sp-fees-value {
      color: var(--sp-danger);
    }

    .sp-fees-label {
      font-size: 0.85rem;
      color: var(--sp-text-muted);
    }

    /* ============================================
       INTERVENTION CARD
       ============================================ */
    .sp-intervention-card {
      background: var(--sp-surface);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-md);
      padding: 20px;
      margin-bottom: 16px;
    }

    .sp-intervention-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      margin-bottom: 16px;
    }

    .sp-intervention-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--sp-text-primary);
      margin-bottom: 4px;
    }

    .sp-intervention-meta {
      font-size: 0.85rem;
      color: var(--sp-text-muted);
    }

    .sp-intervention-status {
      padding: 4px 12px;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 20px;
    }

    .sp-intervention-status.active {
      background: var(--sp-warning-soft);
      color: var(--sp-warning);
    }

    .sp-intervention-status.completed {
      background: var(--sp-success-soft);
      color: var(--sp-success);
    }

    .sp-intervention-progress {
      margin-bottom: 16px;
    }

    .sp-intervention-progress-bar {
      height: 8px;
      background: var(--sp-surface-secondary);
      border-radius: 4px;
      overflow: hidden;
      margin-bottom: 8px;
    }

    .sp-intervention-progress-fill {
      height: 100%;
      background: var(--sp-primary);
      border-radius: 4px;
      transition: width 0.3s ease;
    }

    .sp-intervention-progress-text {
      font-size: 0.8rem;
      color: var(--sp-text-muted);
    }

    /* ============================================
       CONTACT HISTORY
       ============================================ */
    .sp-contact-item {
      display: flex;
      gap: 16px;
      padding: 16px;
      background: var(--sp-surface-secondary);
      border-radius: var(--sp-radius-sm);
      margin-bottom: 12px;
    }

    .sp-contact-item:last-child {
      margin-bottom: 0;
    }

    .sp-contact-icon {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      flex-shrink: 0;
    }

    .sp-contact-icon.sms {
      background: var(--sp-success-soft);
      color: var(--sp-success);
    }

    .sp-contact-icon.email {
      background: var(--sp-info-soft);
      color: var(--sp-info);
    }

    .sp-contact-icon.call {
      background: var(--sp-purple-soft);
      color: var(--sp-purple);
    }

    .sp-contact-content {
      flex: 1;
    }

    .sp-contact-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--sp-text-primary);
      margin-bottom: 4px;
    }

    .sp-contact-message {
      font-size: 0.85rem;
      color: var(--sp-text-secondary);
      margin-bottom: 8px;
    }

    .sp-contact-meta {
      font-size: 0.8rem;
      color: var(--sp-text-muted);
    }

    /* ============================================
       MEDICAL ALERT
       ============================================ */
    .sp-medical-alert {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 16px;
      background: var(--sp-danger-soft);
      border: 1px solid var(--sp-danger);
      border-radius: var(--sp-radius-sm);
      margin-bottom: 16px;
    }

    .sp-medical-alert i {
      color: var(--sp-danger);
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .sp-medical-alert-content h6 {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--sp-danger);
      margin-bottom: 4px;
    }

    .sp-medical-alert-content p {
      font-size: 0.85rem;
      color: var(--sp-text-secondary);
      margin: 0;
    }

    /* ============================================
       SIBLING CARD
       ============================================ */
    .sp-sibling-card {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 14px;
      background: var(--sp-surface-secondary);
      border-radius: var(--sp-radius-sm);
      margin-bottom: 10px;
    }

    .sp-sibling-avatar {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sp-primary-soft);
      color: var(--sp-primary);
      border-radius: 50%;
      font-size: 0.9rem;
      font-weight: 600;
    }

    .sp-sibling-info {
      flex: 1;
    }

    .sp-sibling-name {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--sp-text-primary);
    }

    .sp-sibling-class {
      font-size: 0.8rem;
      color: var(--sp-text-muted);
    }

    /* ============================================
       EMPTY STATE
       ============================================ */
    .sp-empty-state {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 48px 24px;
      text-align: center;
    }

    .sp-empty-icon {
      width: 80px;
      height: 80px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sp-surface-secondary);
      border-radius: 50%;
      color: var(--sp-text-muted);
      font-size: 2rem;
      margin-bottom: 20px;
    }

    .sp-empty-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--sp-text-primary);
      margin-bottom: 8px;
    }

    .sp-empty-text {
      font-size: 0.9rem;
      color: var(--sp-text-muted);
      max-width: 320px;
    }

    /* ============================================
       MODAL STYLES
       ============================================ */
    .sp-modal .modal-content {
      border: none;
      border-radius: var(--sp-radius-lg);
      overflow: hidden;
    }

    .sp-modal .modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid var(--sp-border);
      background: var(--sp-surface);
    }

    .sp-modal .modal-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--sp-text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .sp-modal .modal-title i {
      color: var(--sp-primary);
    }

    .sp-modal .modal-body {
      padding: 24px;
    }

    .sp-modal .modal-footer {
      padding: 16px 24px;
      border-top: 1px solid var(--sp-border);
      background: var(--sp-surface-secondary);
    }

    /* Form Styles */
    .sp-form-group {
      margin-bottom: 20px;
    }

    .sp-form-label {
      display: block;
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--sp-text-secondary);
      margin-bottom: 8px;
    }

    .sp-form-label .required {
      color: var(--sp-danger);
    }

    .sp-form-input,
    .sp-form-select,
    .sp-form-textarea {
      width: 100%;
      padding: 12px 16px;
      font-size: 0.9rem;
      color: var(--sp-text-primary);
      background: var(--sp-surface-secondary);
      border: 1px solid var(--sp-border);
      border-radius: var(--sp-radius-sm);
      transition: var(--sp-transition);
    }

    .sp-form-input:focus,
    .sp-form-select:focus,
    .sp-form-textarea:focus {
      outline: none;
      border-color: var(--sp-primary);
      background: var(--sp-surface);
      box-shadow: var(--sp-shadow-focus);
    }

    .sp-form-textarea {
      resize: vertical;
      min-height: 100px;
    }

    /* Contact Type Buttons */
    .sp-contact-types {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin-bottom: 20px;
    }

    .sp-contact-type {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      padding: 16px;
      background: var(--sp-surface-secondary);
      border: 2px solid var(--sp-border);
      border-radius: var(--sp-radius-sm);
      cursor: pointer;
      transition: var(--sp-transition);
    }

    .sp-contact-type:hover {
      border-color: var(--sp-primary-soft);
      background: var(--sp-primary-soft);
    }

    .sp-contact-type.active {
      border-color: var(--sp-primary);
      background: var(--sp-primary-soft);
    }

    .sp-contact-type i {
      font-size: 1.5rem;
      color: var(--sp-text-muted);
    }

    .sp-contact-type.active i {
      color: var(--sp-primary);
    }

    .sp-contact-type span {
      font-size: 0.85rem;
      font-weight: 500;
      color: var(--sp-text-secondary);
    }

    .sp-contact-type.active span {
      color: var(--sp-primary);
    }
  </style>
@endsection

@section('content')
  @php
    $student = $student ?? null;
    $school = $school ?? null;
    $interventions = $interventions ?? collect([]);
    $contactHistory = $contactHistory ?? collect([]);
    $attendanceStats = $attendanceStats ?? [];
    $feesData = $feesData ?? [];
  @endphp

  <div class="container-xxl flex-grow-1 container-p-y">
    @if($student)
      <!-- Back Navigation -->
      <a href="{{ route('students.index') }}" class="sp-back-nav">
        <i class="bx bx-arrow-back"></i>
        Back to Students
      </a>

      <!-- Profile Header -->
      <div class="sp-profile-header">
        <div class="sp-header-top">
          <div class="sp-avatar {{ strtolower($student->gender ?? 'male') == 'male' ? 'male' : 'female' }}">
            {{ substr($student->first_name ?? '', 0, 1) }}{{ substr($student->surname ?? '', 0, 1) }}
          </div>

          <div class="sp-header-info">
            <div class="sp-name-row">
              <h1
                class="sp-name">{{ $student->first_name }} {{ $student->other_names ?? '' }} {{ $student->surname }}</h1>
              <span class="sp-status-badge {{ $student->deactivated ? 'inactive' : 'active' }}">
                <i class="bx bxs-circle"></i>
                {{ $student->deactivated ? 'Inactive' : 'Active' }}
              </span>
            </div>

            <div class="sp-meta-row">
              <span class="sp-meta-item highlight">
                <i class="bx bx-id-card"></i>
                {{ $student->student_code ?? 'N/A' }}
              </span>
              <span class="sp-meta-item">
                <i class="bx bx-book"></i>
                {{ $student->class->name ?? 'No Class' }}
              </span>
              <span class="sp-meta-item">
                <i class="bx bx-user"></i>
                {{ $student->gender ?? 'N/A' }}
              </span>
              <span class="sp-meta-item">
                <i class="bx bx-cake"></i>
                @if($student->date_of_birth)
                  {{ Carbon::parse($student->date_of_birth)->age }} years old
                @else
                  N/A
                @endif
              </span>
            </div>

            <div class="sp-tags">
              @if($student->section)
                <span class="sp-tag {{ strtolower($student->section) }}">{{ $student->section }}</span>
              @endif
              @if($student->new_continuing == 'New')
                <span class="sp-tag new">New Student</span>
              @endif
              @if($student->student_type && $student->student_type != 'Default')
                <span class="sp-tag">{{ $student->student_type }}</span>
              @endif
            </div>
          </div>

          <div class="sp-header-actions">
            <a href="{{ route('students.edit', $student->id) }}" class="sp-btn sp-btn-secondary">
              <i class="bx bx-edit"></i>
              Edit
            </a>
            <button type="button" class="sp-btn sp-btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal">
              <i class="bx bx-message-rounded"></i>
              Contact
            </button>
            <div class="dropdown">
              <button class="sp-btn sp-btn-secondary sp-btn-icon" data-bs-toggle="dropdown">
                <i class="bx bx-dots-vertical-rounded"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li>
                  <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#interventionModal">
                    <i class="bx bx-support me-2"></i> Create Intervention
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="#">
                    <i class="bx bx-printer me-2"></i> Print Profile
                  </a>
                </li>
                <li>
                  <hr class="dropdown-divider">
                </li>
                @if($student->deactivated)
                  <li>
                    <a class="dropdown-item text-success" href="#" data-bs-toggle="modal"
                       data-bs-target="#reactivateModal">
                      <i class="bx bx-user-check me-2"></i> Reactivate Student
                    </a>
                  </li>
                @else
                  <li>
                    <a class="dropdown-item text-danger" href="#" data-bs-toggle="modal"
                       data-bs-target="#deactivateModal">
                      <i class="bx bx-user-x me-2"></i> Deactivate Student
                    </a>
                  </li>
                @endif
              </ul>
            </div>
          </div>
        </div>

        <!-- Quick Stats -->
        <div class="sp-quick-stats">
          <div class="sp-quick-stat">
            <div class="sp-quick-stat-value">{{ $attendanceStats['rate'] ?? '--' }}%</div>
            <div class="sp-quick-stat-label">Attendance Rate</div>
          </div>
          <div class="sp-quick-stat">
            <div class="sp-quick-stat-value">{{ $feesData['balance'] ?? '--' }}</div>
            <div class="sp-quick-stat-label">Fees Balance</div>
          </div>
          <div class="sp-quick-stat">
            <div class="sp-quick-stat-value">{{ $student->current_study_term ?? '--' }}</div>
            <div class="sp-quick-stat-label">Term of Study</div>
          </div>
          <div class="sp-quick-stat">
            <div class="sp-quick-stat-value">{{ $interventions->where('status', 'active')->count() }}</div>
            <div class="sp-quick-stat-label">Active Interventions</div>
          </div>
          <div class="sp-quick-stat">
            <div class="sp-quick-stat-value">{{ $contactHistory->count() }}</div>
            <div class="sp-quick-stat-label">Communications</div>
          </div>
        </div>
      </div>

      <!-- Main Tabs -->
      <div class="sp-tabs-container">
        <div class="sp-tabs">
          <button class="sp-tab active" data-tab="overview">
            <i class="bx bx-user"></i>
            Overview
          </button>
          <button class="sp-tab" data-tab="attendance">
            <i class="bx bx-calendar-check"></i>
            Attendance
          </button>
          <button class="sp-tab" data-tab="academics">
            <i class="bx bx-book-reader"></i>
            Academics
          </button>
          <button class="sp-tab" data-tab="fees">
            <i class="bx bx-money"></i>
            Fees
          </button>
          <button class="sp-tab" data-tab="medical">
            <i class="bx bx-plus-medical"></i>
            Medical
          </button>
          <button class="sp-tab" data-tab="interventions">
            <i class="bx bx-support"></i>
            Interventions
            @if($interventions->where('status', 'active')->count() > 0)
              <span class="sp-tab-badge">{{ $interventions->where('status', 'active')->count() }}</span>
            @endif
          </button>
          <button class="sp-tab" data-tab="contact">
            <i class="bx bx-message-rounded"></i>
            Contact History
          </button>
        </div>

        <div class="sp-tab-content">
          <!-- Overview Tab -->
          <div class="sp-tab-pane active" id="tab-overview">
            <div class="sp-info-grid">
              <!-- Personal Information -->
              <div class="sp-info-card">
                <div class="sp-info-card-header">
                  <h4><i class="bx bx-user"></i> Personal Information</h4>
                </div>
                <div class="sp-info-card-body">
                  <div class="sp-info-row">
                    <span class="sp-info-label">Full Name</span>
                    <span
                      class="sp-info-value">{{ $student->first_name }} {{ $student->other_names ?? '' }} {{ $student->surname }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Date of Birth</span>
                    <span class="sp-info-value">
                      @if($student->date_of_birth)
                        {{ Carbon::parse($student->date_of_birth)->format('F j, Y') }}
                      @else
                        --
                      @endif
                    </span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Gender</span>
                    <span class="sp-info-value">{{ $student->gender ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Nationality</span>
                    <span class="sp-info-value">{{ $student->nationality ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Religion</span>
                    <span class="sp-info-value">{{ $student->religion ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">District</span>
                    <span class="sp-info-value">{{ $student->district ?? '--' }}</span>
                  </div>
                </div>
              </div>

              <!-- Academic Information -->
              <div class="sp-info-card">
                <div class="sp-info-card-header">
                  <h4><i class="bx bx-book-open"></i> Academic Information</h4>
                </div>
                <div class="sp-info-card-body">
                  <div class="sp-info-row">
                    <span class="sp-info-label">Student Code</span>
                    <span class="sp-info-value">{{ $student->student_code ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Class</span>
                    <span class="sp-info-value">{{ $student->class->name ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Section</span>
                    <span class="sp-info-value">{{ $student->section ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Student Type</span>
                    <span class="sp-info-value">{{ $student->student_type ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Status</span>
                    <span class="sp-info-value">{{ $student->new_continuing ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">Term of Study</span>
                    <span class="sp-info-value">{{ $student->current_study_term ?? '--' }}</span>
                  </div>
                </div>
              </div>

              <!-- Identification -->
              <div class="sp-info-card">
                <div class="sp-info-card-header">
                  <h4><i class="bx bx-id-card"></i> Identification</h4>
                </div>
                <div class="sp-info-card-body">
                  <div class="sp-info-row">
                    <span class="sp-info-label">LIN</span>
                    <span class="sp-info-value">{{ $student->LIN ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">NIN</span>
                    <span class="sp-info-value">{{ $student->NIN ?? '--' }}</span>
                  </div>
                  <div class="sp-info-row">
                    <span class="sp-info-label">House/Dormitory</span>
                    <span class="sp-info-value">{{ $student->house ?? '--' }}</span>
                  </div>
                </div>
              </div>

              <!-- Guardian Information -->
              <div class="sp-info-card">
                <div class="sp-info-card-header">
                  <h4><i class="bx bx-group"></i> Guardian Information</h4>
                </div>
                <div class="sp-info-card-body" style="padding: 16px;">
                  <div class="sp-guardian-card">
                    <div class="sp-guardian-avatar">
                      <i class="bx bx-user"></i>
                    </div>
                    <div class="sp-guardian-info">
                      <div class="sp-guardian-name">{{ $student->parent_guardian ?? 'Not specified' }}</div>
                      <div class="sp-guardian-role">Parent/Guardian</div>
                      <div class="sp-guardian-contact-info">
                        <span><i class="bx bx-phone"></i> {{ $student->parent_guardian_contact ?? 'No contact' }}</span>
                      </div>
                    </div>
                    @if($student->parent_guardian_contact)
                      <div class="sp-guardian-actions">
                        <a href="tel:{{ $student->parent_guardian_contact }}" class="sp-guardian-action-btn call"
                           title="Call">
                          <i class="bx bx-phone"></i>
                        </a>
                        <a href="sms:{{ $student->parent_guardian_contact }}" class="sp-guardian-action-btn sms"
                           title="SMS">
                          <i class="bx bx-message-rounded"></i>
                        </a>
                      </div>
                    @endif
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Attendance Tab -->
          <div class="sp-tab-pane" id="tab-attendance">
            <h5 class="sp-section-title"><i class="bx bx-calendar-check"></i> Attendance Summary</h5>

            <div class="sp-attendance-summary">
              <div class="sp-attendance-stat">
                <div class="sp-attendance-stat-value present">{{ $attendanceStats['present'] ?? 0 }}</div>
                <div class="sp-attendance-stat-label">Days Present</div>
              </div>
              <div class="sp-attendance-stat">
                <div class="sp-attendance-stat-value absent">{{ $attendanceStats['absent'] ?? 0 }}</div>
                <div class="sp-attendance-stat-label">Days Absent</div>
              </div>
              <div class="sp-attendance-stat">
                <div class="sp-attendance-stat-value late">{{ $attendanceStats['late'] ?? 0 }}</div>
                <div class="sp-attendance-stat-label">Days Late</div>
              </div>
              <div class="sp-attendance-stat">
                <div class="sp-attendance-stat-value excused">{{ $attendanceStats['excused'] ?? 0 }}</div>
                <div class="sp-attendance-stat-label">Excused</div>
              </div>
            </div>

            <div class="sp-empty-state">
              <div class="sp-empty-icon">
                <i class="bx bx-calendar"></i>
              </div>
              <h6 class="sp-empty-title">Detailed Attendance History</h6>
              <p class="sp-empty-text">Detailed attendance records will appear here when available.</p>
            </div>
          </div>

          <!-- Academics Tab -->
          <div class="sp-tab-pane" id="tab-academics">
            <h5 class="sp-section-title"><i class="bx bx-book-reader"></i> Academic Performance</h5>

            <div class="sp-empty-state">
              <div class="sp-empty-icon">
                <i class="bx bx-trophy"></i>
              </div>
              <h6 class="sp-empty-title">Academic Records</h6>
              <p class="sp-empty-text">Exam results, grades, and academic history will be displayed here.</p>
            </div>
          </div>

          <!-- Fees Tab -->
          <div class="sp-tab-pane" id="tab-fees">
            <h5 class="sp-section-title"><i class="bx bx-money"></i> Fees Overview</h5>

            <div class="sp-fees-summary">
              <div class="sp-fees-card total">
                <div class="sp-fees-value">{{ $feesData['total'] ?? 'UGX 0' }}</div>
                <div class="sp-fees-label">Total Fees</div>
              </div>
              <div class="sp-fees-card paid">
                <div class="sp-fees-value">{{ $feesData['paid'] ?? 'UGX 0' }}</div>
                <div class="sp-fees-label">Amount Paid</div>
              </div>
              <div class="sp-fees-card balance">
                <div class="sp-fees-value">{{ $feesData['balance'] ?? 'UGX 0' }}</div>
                <div class="sp-fees-label">Balance Due</div>
              </div>
            </div>

            <div class="sp-empty-state">
              <div class="sp-empty-icon">
                <i class="bx bx-receipt"></i>
              </div>
              <h6 class="sp-empty-title">Payment History</h6>
              <p class="sp-empty-text">Fee payment history will appear here.</p>
            </div>
          </div>

          <!-- Medical Tab -->
          <div class="sp-tab-pane" id="tab-medical">
            <h5 class="sp-section-title"><i class="bx bx-plus-medical"></i> Medical Information</h5>

            @if(isset($student->medicalRecords) && $student->medicalRecords->count() > 0)
              @foreach($student->medicalRecords as $record)
                @if($record->allergies)
                  <div class="sp-medical-alert">
                    <i class="bx bx-error-circle"></i>
                    <div class="sp-medical-alert-content">
                      <h6>Known Allergies</h6>
                      <p>{{ $record->allergies }}</p>
                    </div>
                  </div>
                @endif
              @endforeach

              <div class="sp-info-grid">
                @foreach($student->medicalRecords as $record)
                  <div class="sp-info-card">
                    <div class="sp-info-card-header">
                      <h4><i class="bx bx-first-aid"></i> Medical Record</h4>
                    </div>
                    <div class="sp-info-card-body">
                      <div class="sp-info-row">
                        <span class="sp-info-label">Allergies</span>
                        <span class="sp-info-value">{{ $record->allergies ?? 'None' }}</span>
                      </div>
                      <div class="sp-info-row">
                        <span class="sp-info-label">Current Medications</span>
                        <span class="sp-info-value">{{ $record->current_medication ?? 'None' }}</span>
                      </div>
                      <div class="sp-info-row">
                        <span class="sp-info-label">Blood Type</span>
                        <span class="sp-info-value">{{ $record->blood_type ?? '--' }}</span>
                      </div>
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              <div class="sp-empty-state">
                <div class="sp-empty-icon">
                  <i class="bx bx-plus-medical"></i>
                </div>
                <h6 class="sp-empty-title">No Medical Records</h6>
                <p class="sp-empty-text">No medical information has been recorded for this student.</p>
              </div>
            @endif
          </div>

          <!-- Interventions Tab -->
          <div class="sp-tab-pane" id="tab-interventions">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
              <h5 class="sp-section-title" style="margin-bottom: 0;"><i class="bx bx-support"></i> Intervention Plans
              </h5>
              <button type="button" class="sp-btn sp-btn-primary" data-bs-toggle="modal"
                      data-bs-target="#interventionModal">
                <i class="bx bx-plus"></i> New Intervention
              </button>
            </div>

            @if($interventions->count() > 0)
              @foreach($interventions as $intervention)
                <div class="sp-intervention-card">
                  <div class="sp-intervention-header">
                    <div>
                      <div class="sp-intervention-title">{{ $intervention->title ?? 'Intervention Plan' }}</div>
                      <div class="sp-intervention-meta">
                        Created {{ $intervention->created_at?->format('M j, Y') ?? '--' }}
                        • {{ $intervention->type ?? 'Academic' }}</div>
                    </div>
                    <span class="sp-intervention-status {{ $intervention->status ?? 'active' }}">
                      {{ ucfirst($intervention->status ?? 'Active') }}
                    </span>
                  </div>

                  @if(isset($intervention->progress))
                    <div class="sp-intervention-progress">
                      <div class="sp-intervention-progress-bar">
                        <div class="sp-intervention-progress-fill" style="width: {{ $intervention->progress }}%;"></div>
                      </div>
                      <div class="sp-intervention-progress-text">{{ $intervention->progress }}% complete</div>
                    </div>
                  @endif
                </div>
              @endforeach
            @else
              <div class="sp-empty-state">
                <div class="sp-empty-icon">
                  <i class="bx bx-support"></i>
                </div>
                <h6 class="sp-empty-title">No Interventions</h6>
                <p class="sp-empty-text">No intervention plans have been created for this student yet.</p>
                <button type="button" class="sp-btn sp-btn-primary mt-3" data-bs-toggle="modal"
                        data-bs-target="#interventionModal">
                  <i class="bx bx-plus"></i> Create First Intervention
                </button>
              </div>
            @endif
          </div>

          <!-- Contact History Tab -->
          <div class="sp-tab-pane" id="tab-contact">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
              <h5 class="sp-section-title" style="margin-bottom: 0;"><i class="bx bx-message-rounded"></i> Communication
                History</h5>
              <button type="button" class="sp-btn sp-btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal">
                <i class="bx bx-plus"></i> New Message
              </button>
            </div>

            @if($contactHistory->count() > 0)
              @foreach($contactHistory as $contact)
                <div class="sp-contact-item">
                  <div class="sp-contact-icon {{ $contact->type ?? 'sms' }}">
                    <i
                      class="bx bx-{{ ($contact->type ?? '') == 'email' ? 'envelope' : (($contact->type ?? '') == 'call' ? 'phone' : 'message-rounded') }}"></i>
                  </div>
                  <div class="sp-contact-content">
                    <div class="sp-contact-title">{{ $contact->subject ?? ucfirst($contact->type ?? 'SMS') }}
                      to {{ $contact->recipient ?? 'Guardian' }}</div>
                    <div class="sp-contact-message">{{ Str::limit($contact->message ?? '', 100) }}</div>
                    <div class="sp-contact-meta">{{ $contact->created_at?->format('M j, Y \a\t g:i A') ?? '--' }}</div>
                  </div>
                </div>
              @endforeach
            @else
              <div class="sp-empty-state">
                <div class="sp-empty-icon">
                  <i class="bx bx-message-rounded"></i>
                </div>
                <h6 class="sp-empty-title">No Communications</h6>
                <p class="sp-empty-text">No messages have been sent regarding this student.</p>
                <button type="button" class="sp-btn sp-btn-primary mt-3" data-bs-toggle="modal"
                        data-bs-target="#contactModal">
                  <i class="bx bx-plus"></i> Send First Message
                </button>
              </div>
            @endif
          </div>
        </div>
      </div>

      <!-- Contact Modal -->
      <div class="modal fade sp-modal" id="contactModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">
                <i class="bx bx-message-rounded"></i>
                Contact Guardian
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('students.contact.send', $student->id) }}" method="POST">
              @csrf
              <div class="modal-body">
                <div class="sp-form-group">
                  <label class="sp-form-label">Contact Method</label>
                  <div class="sp-contact-types">
                    <label class="sp-contact-type active">
                      <input type="radio" name="contact_type" value="sms" checked style="display: none;">
                      <i class="bx bx-message-rounded"></i>
                      <span>SMS</span>
                    </label>
                    <label class="sp-contact-type">
                      <input type="radio" name="contact_type" value="email" style="display: none;">
                      <i class="bx bx-envelope"></i>
                      <span>Email</span>
                    </label>
                    <label class="sp-contact-type">
                      <input type="radio" name="contact_type" value="call" style="display: none;">
                      <i class="bx bx-phone"></i>
                      <span>Call Log</span>
                    </label>
                  </div>
                </div>

                <div class="sp-form-group" id="subjectField" style="display: none;">
                  <label class="sp-form-label">Subject</label>
                  <input type="text" name="subject" class="sp-form-input" placeholder="Enter email subject">
                </div>

                <div class="sp-form-group">
                  <label class="sp-form-label">Message <span class="required">*</span></label>
                  <textarea name="message" class="sp-form-textarea" rows="4" required
                            placeholder="Type your message here..."></textarea>
                </div>

                <div class="sp-form-group" style="margin-bottom: 0;">
                  <label class="sp-form-label">Recipient</label>
                  <div
                    style="padding: 12px; background: var(--sp-surface-secondary); border-radius: var(--sp-radius-sm);">
                    <strong>{{ $student->parent_guardian ?? 'Guardian' }}</strong><br>
                    <span
                      style="color: var(--sp-text-muted);">{{ $student->parent_guardian_contact ?? 'No contact available' }}</span>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="sp-btn sp-btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-btn sp-btn-primary">
                  <i class="bx bx-send"></i> Send Message
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Intervention Modal -->
      <div class="modal fade sp-modal" id="interventionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">
                <i class="bx bx-support"></i>
                Create Intervention Plan
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('students.intervention.store', $student->id) }}" method="POST">
              @csrf
              <div class="modal-body">
                <div class="row">
                  <div class="col-md-6">
                    <div class="sp-form-group">
                      <label class="sp-form-label">Intervention Title <span class="required">*</span></label>
                      <input type="text" name="title" class="sp-form-input" required
                             placeholder="e.g., Math Improvement Plan">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="sp-form-group">
                      <label class="sp-form-label">Type <span class="required">*</span></label>
                      <select name="type" class="sp-form-select" required>
                        <option value="">Select type</option>
                        <option value="academic">Academic</option>
                        <option value="behavioral">Behavioral</option>
                        <option value="attendance">Attendance</option>
                        <option value="social">Social/Emotional</option>
                      </select>
                    </div>
                  </div>
                </div>

                <div class="sp-form-group">
                  <label class="sp-form-label">Description <span class="required">*</span></label>
                  <textarea name="description" class="sp-form-textarea" rows="3" required
                            placeholder="Describe the intervention goals and approach..."></textarea>
                </div>

                <div class="row">
                  <div class="col-md-6">
                    <div class="sp-form-group">
                      <label class="sp-form-label">Start Date <span class="required">*</span></label>
                      <input type="date" name="start_date" class="sp-form-input" required>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="sp-form-group">
                      <label class="sp-form-label">Target End Date</label>
                      <input type="date" name="end_date" class="sp-form-input">
                    </div>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="sp-btn sp-btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-btn sp-btn-primary">
                  <i class="bx bx-plus"></i> Create Intervention
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Deactivate Modal -->
      <div class="modal fade sp-modal" id="deactivateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">
                <i class="bx bx-user-x text-danger"></i>
                Deactivate Student
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('students.deactivate', $student->id) }}" method="POST">
              @csrf
              <div class="modal-body">
                <p>Are you sure you want to deactivate
                  <strong>{{ $student->first_name }} {{ $student->surname }}</strong>?</p>
                <div class="sp-form-group" style="margin-bottom: 0;">
                  <label class="sp-form-label">Reason for Deactivation <span class="required">*</span></label>
                  <textarea name="deactivation_reason" class="sp-form-textarea" rows="3" required
                            placeholder="Please provide a reason..."></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="sp-btn sp-btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-btn" style="background: var(--sp-danger); color: white;">
                  <i class="bx bx-user-x"></i> Deactivate
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Reactivate Modal -->
      <div class="modal fade sp-modal" id="reactivateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">
                <i class="bx bx-user-check text-success"></i>
                Reactivate Student
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('students.reactivate', $student->id) }}" method="POST">
              @csrf
              <div class="modal-body">
                <p>Are you sure you want to reactivate
                  <strong>{{ $student->first_name }} {{ $student->surname }}</strong>?</p>
                <div class="sp-form-group" style="margin-bottom: 0;">
                  <label class="sp-form-label">Reason for Reactivation <span class="required">*</span></label>
                  <textarea name="reactivation_reason" class="sp-form-textarea" rows="3" required
                            placeholder="Please provide a reason..."></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="sp-btn sp-btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-btn sp-btn-success">
                  <i class="bx bx-user-check"></i> Reactivate
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

    @else
      <!-- No Student Found -->
      <div class="sp-empty-state" style="min-height: 400px;">
        <div class="sp-empty-icon">
          <i class="bx bx-user-x"></i>
        </div>
        <h6 class="sp-empty-title">Student Not Found</h6>
        <p class="sp-empty-text">The student you're looking for doesn't exist or has been removed.</p>
        <a href="{{ route('students.index') }}" class="sp-btn sp-btn-primary mt-3">
          <i class="bx bx-arrow-back"></i> Back to Students
        </a>
      </div>
    @endif
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Tab functionality
      const tabs = document.querySelectorAll('.sp-tab');
      const tabPanes = document.querySelectorAll('.sp-tab-pane');

      if (tabs.length > 0) {
        tabs.forEach(tab => {
          tab.addEventListener('click', function() {
            const targetTab = this.dataset.tab;

            tabs.forEach(t => t.classList.remove('active'));
            tabPanes.forEach(p => p.classList.remove('active'));

            this.classList.add('active');
            const targetPane = document.getElementById('tab-' + targetTab);
            if (targetPane) {
              targetPane.classList.add('active');
            }

            // Update URL hash
            if (history.pushState) {
              history.pushState(null, null, '#' + targetTab);
            }
          });
        });
      }

      // Handle URL hash on load
      const hash = window.location.hash.substring(1);
      if (hash) {
        const targetTab = document.querySelector(`.sp-tab[data-tab="${hash}"]`);
        if (targetTab) {
          targetTab.click();
        }
      }

      // Contact type toggle
      const contactTypes = document.querySelectorAll('.sp-contact-type');
      const subjectField = document.getElementById('subjectField');

      if (contactTypes.length > 0) {
        contactTypes.forEach(type => {
          type.addEventListener('click', function() {
            contactTypes.forEach(t => t.classList.remove('active'));
            this.classList.add('active');

            const radio = this.querySelector('input');
            if (radio) {
              radio.checked = true;
              const contactType = radio.value;
              if (subjectField) {
                subjectField.style.display = contactType === 'email' ? 'block' : 'none';
              }
            }
          });
        });
      }
    });
  </script>
@endsection
