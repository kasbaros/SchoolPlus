{{--@php use Carbon\Carbon; @endphp--}}

{{--@extends('layouts/contentNavbarLayout')--}}
{{--@section('title', 'Student Profile - ' . ($student->first_name ?? '') . ' ' . ($student->surname ?? ''))--}}

{{--@section('vendor-style')--}}
{{--  <style>--}}
{{--    /* ============================================--}}
{{--       STUDENT PROFILE - MODERN DETAIL VIEW--}}
{{--       ============================================ */--}}

{{--    :root {--}}
{{--      /* Core Palette */--}}
{{--      --sp-primary: #3b5bdb;--}}
{{--      --sp-primary-light: #4c6ef5;--}}
{{--      --sp-primary-soft: rgba(59, 91, 219, 0.08);--}}
{{--      --sp-primary-glow: rgba(59, 91, 219, 0.15);--}}

{{--      /* Status Colors */--}}
{{--      --sp-success: #12b886;--}}
{{--      --sp-success-soft: rgba(18, 184, 134, 0.1);--}}
{{--      --sp-danger: #fa5252;--}}
{{--      --sp-danger-soft: rgba(250, 82, 82, 0.1);--}}
{{--      --sp-warning: #fab005;--}}
{{--      --sp-warning-soft: rgba(250, 176, 5, 0.1);--}}
{{--      --sp-info: #228be6;--}}
{{--      --sp-info-soft: rgba(34, 139, 230, 0.1);--}}
{{--      --sp-orange: #fd7e14;--}}
{{--      --sp-orange-soft: rgba(253, 126, 20, 0.1);--}}
{{--      --sp-purple: #7950f2;--}}
{{--      --sp-purple-soft: rgba(121, 80, 242, 0.1);--}}
{{--      --sp-pink: #e64980;--}}
{{--      --sp-pink-soft: rgba(230, 73, 128, 0.1);--}}
{{--      --sp-cyan: #15aabf;--}}
{{--      --sp-cyan-soft: rgba(21, 170, 191, 0.1);--}}

{{--      /* Surfaces */--}}
{{--      --sp-surface: #ffffff;--}}
{{--      --sp-surface-secondary: #f8f9fa;--}}
{{--      --sp-surface-tertiary: #f1f3f5;--}}
{{--      --sp-border: #e9ecef;--}}
{{--      --sp-border-light: #f1f3f5;--}}

{{--      /* Text */--}}
{{--      --sp-text-primary: #212529;--}}
{{--      --sp-text-secondary: #495057;--}}
{{--      --sp-text-muted: #868e96;--}}

{{--      /* Effects */--}}
{{--      --sp-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.04);--}}
{{--      --sp-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.06);--}}
{{--      --sp-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);--}}
{{--      --sp-shadow-focus: 0 0 0 3px var(--sp-primary-glow);--}}
{{--      --sp-radius-sm: 8px;--}}
{{--      --sp-radius-md: 12px;--}}
{{--      --sp-radius-lg: 16px;--}}
{{--      --sp-radius-xl: 20px;--}}
{{--      --sp-transition: all 0.2s ease;--}}
{{--      --sp-transition-fast: all 0.15s ease;--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       BACK NAVIGATION--}}
{{--       ============================================ */--}}
{{--    .sp-back-nav {--}}
{{--      display: inline-flex;--}}
{{--      align-items: center;--}}
{{--      gap: 8px;--}}
{{--      padding: 8px 16px;--}}
{{--      font-size: 0.9rem;--}}
{{--      font-weight: 500;--}}
{{--      color: var(--sp-text-secondary);--}}
{{--      background: var(--sp-surface);--}}
{{--      border: 1px solid var(--sp-border);--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      text-decoration: none;--}}
{{--      transition: var(--sp-transition);--}}
{{--      margin-bottom: 20px;--}}
{{--    }--}}

{{--    .sp-back-nav:hover {--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      color: var(--sp-primary);--}}
{{--      border-color: var(--sp-primary-soft);--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       PROFILE HEADER--}}
{{--       ============================================ */--}}
{{--    .sp-profile-header {--}}
{{--      background: var(--sp-surface);--}}
{{--      border: 1px solid var(--sp-border);--}}
{{--      border-radius: var(--sp-radius-lg);--}}
{{--      padding: 28px;--}}
{{--      margin-bottom: 24px;--}}
{{--    }--}}

{{--    .sp-header-top {--}}
{{--      display: flex;--}}
{{--      align-items: flex-start;--}}
{{--      gap: 24px;--}}
{{--      margin-bottom: 24px;--}}
{{--    }--}}

{{--    @media (max-width: 767px) {--}}
{{--      .sp-header-top {--}}
{{--        flex-direction: column;--}}
{{--        align-items: center;--}}
{{--        text-align: center;--}}
{{--      }--}}
{{--    }--}}

{{--    .sp-avatar {--}}
{{--      width: 100px;--}}
{{--      height: 100px;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      justify-content: center;--}}
{{--      border-radius: var(--sp-radius-lg);--}}
{{--      font-size: 2rem;--}}
{{--      font-weight: 700;--}}
{{--      flex-shrink: 0;--}}
{{--    }--}}

{{--    .sp-avatar.male {--}}
{{--      background: var(--sp-info-soft);--}}
{{--      color: var(--sp-info);--}}
{{--    }--}}

{{--    .sp-avatar.female {--}}
{{--      background: var(--sp-pink-soft);--}}
{{--      color: var(--sp-pink);--}}
{{--    }--}}

{{--    .sp-header-info {--}}
{{--      flex: 1;--}}
{{--      min-width: 0;--}}
{{--    }--}}

{{--    .sp-name-row {--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 12px;--}}
{{--      flex-wrap: wrap;--}}
{{--      margin-bottom: 8px;--}}
{{--    }--}}

{{--    .sp-name {--}}
{{--      font-size: 1.75rem;--}}
{{--      font-weight: 700;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      margin: 0;--}}
{{--    }--}}

{{--    .sp-status-badge {--}}
{{--      display: inline-flex;--}}
{{--      align-items: center;--}}
{{--      gap: 6px;--}}
{{--      padding: 6px 14px;--}}
{{--      font-size: 0.8rem;--}}
{{--      font-weight: 600;--}}
{{--      border-radius: 20px;--}}
{{--    }--}}

{{--    .sp-status-badge.active {--}}
{{--      background: var(--sp-success);--}}
{{--      color: white;--}}
{{--    }--}}

{{--    .sp-status-badge.inactive {--}}
{{--      background: var(--sp-danger);--}}
{{--      color: white;--}}
{{--    }--}}

{{--    .sp-status-badge i {--}}
{{--      font-size: 0.6rem;--}}
{{--    }--}}

{{--    .sp-meta-row {--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 20px;--}}
{{--      flex-wrap: wrap;--}}
{{--      margin-bottom: 12px;--}}
{{--    }--}}

{{--    .sp-meta-item {--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 6px;--}}
{{--      font-size: 0.95rem;--}}
{{--      color: var(--sp-text-secondary);--}}
{{--    }--}}

{{--    .sp-meta-item i {--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    .sp-meta-item.highlight {--}}
{{--      color: var(--sp-primary);--}}
{{--      font-weight: 600;--}}
{{--    }--}}

{{--    .sp-tags {--}}
{{--      display: flex;--}}
{{--      gap: 8px;--}}
{{--      flex-wrap: wrap;--}}
{{--    }--}}

{{--    .sp-tag {--}}
{{--      padding: 4px 12px;--}}
{{--      font-size: 0.8rem;--}}
{{--      font-weight: 500;--}}
{{--      border-radius: 6px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      color: var(--sp-text-secondary);--}}
{{--    }--}}

{{--    .sp-tag.boarding {--}}
{{--      background: var(--sp-purple-soft);--}}
{{--      color: var(--sp-purple);--}}
{{--    }--}}

{{--    .sp-tag.day {--}}
{{--      background: var(--sp-orange-soft);--}}
{{--      color: var(--sp-orange);--}}
{{--    }--}}

{{--    .sp-tag.new {--}}
{{--      background: var(--sp-success-soft);--}}
{{--      color: var(--sp-success);--}}
{{--    }--}}

{{--    .sp-header-actions {--}}
{{--      display: flex;--}}
{{--      gap: 10px;--}}
{{--      flex-shrink: 0;--}}
{{--    }--}}

{{--    @media (max-width: 767px) {--}}
{{--      .sp-header-actions {--}}
{{--        width: 100%;--}}
{{--        justify-content: center;--}}
{{--      }--}}
{{--    }--}}

{{--    .sp-btn {--}}
{{--      display: inline-flex;--}}
{{--      align-items: center;--}}
{{--      gap: 8px;--}}
{{--      padding: 10px 18px;--}}
{{--      font-size: 0.875rem;--}}
{{--      font-weight: 600;--}}
{{--      border: none;--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      cursor: pointer;--}}
{{--      transition: var(--sp-transition);--}}
{{--      text-decoration: none;--}}
{{--      white-space: nowrap;--}}
{{--    }--}}

{{--    .sp-btn-primary {--}}
{{--      color: white;--}}
{{--      background: var(--sp-primary);--}}
{{--    }--}}

{{--    .sp-btn-primary:hover {--}}
{{--      background: var(--sp-primary-light);--}}
{{--      color: white;--}}
{{--      transform: translateY(-1px);--}}
{{--      box-shadow: var(--sp-shadow-md);--}}
{{--    }--}}

{{--    .sp-btn-secondary {--}}
{{--      color: var(--sp-text-secondary);--}}
{{--      background: var(--sp-surface);--}}
{{--      border: 1px solid var(--sp-border);--}}
{{--    }--}}

{{--    .sp-btn-secondary:hover {--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      color: var(--sp-text-primary);--}}
{{--      border-color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    .sp-btn-success {--}}
{{--      color: white;--}}
{{--      background: var(--sp-success);--}}
{{--    }--}}

{{--    .sp-btn-success:hover {--}}
{{--      background: #0ca678;--}}
{{--      color: white;--}}
{{--    }--}}

{{--    .sp-btn-icon {--}}
{{--      width: 40px;--}}
{{--      height: 40px;--}}
{{--      padding: 0;--}}
{{--      justify-content: center;--}}
{{--    }--}}

{{--    /* Quick Stats */--}}
{{--    .sp-quick-stats {--}}
{{--      display: grid;--}}
{{--      grid-template-columns: repeat(5, 1fr);--}}
{{--      gap: 16px;--}}
{{--    }--}}

{{--    @media (max-width: 1199px) {--}}
{{--      .sp-quick-stats {--}}
{{--        grid-template-columns: repeat(3, 1fr);--}}
{{--      }--}}
{{--    }--}}

{{--    @media (max-width: 767px) {--}}
{{--      .sp-quick-stats {--}}
{{--        grid-template-columns: repeat(2, 1fr);--}}
{{--      }--}}
{{--    }--}}

{{--    .sp-quick-stat {--}}
{{--      padding: 16px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      text-align: center;--}}
{{--      transition: var(--sp-transition);--}}
{{--    }--}}

{{--    .sp-quick-stat:hover {--}}
{{--      background: var(--sp-primary-soft);--}}
{{--    }--}}

{{--    .sp-quick-stat-value {--}}
{{--      font-size: 1.5rem;--}}
{{--      font-weight: 700;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      margin-bottom: 4px;--}}
{{--    }--}}

{{--    .sp-quick-stat-label {--}}
{{--      font-size: 0.8rem;--}}
{{--      font-weight: 500;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       MAIN TABS--}}
{{--       ============================================ */--}}
{{--    .sp-tabs-container {--}}
{{--      background: var(--sp-surface);--}}
{{--      border: 1px solid var(--sp-border);--}}
{{--      border-radius: var(--sp-radius-lg);--}}
{{--      overflow: hidden;--}}
{{--    }--}}

{{--    .sp-tabs {--}}
{{--      display: flex;--}}
{{--      gap: 0;--}}
{{--      padding: 0 24px;--}}
{{--      border-bottom: 1px solid var(--sp-border);--}}
{{--      background: var(--sp-surface);--}}
{{--      overflow-x: auto;--}}
{{--    }--}}

{{--    .sp-tab {--}}
{{--      padding: 16px 20px;--}}
{{--      font-size: 0.9rem;--}}
{{--      font-weight: 500;--}}
{{--      color: var(--sp-text-muted);--}}
{{--      background: none;--}}
{{--      border: none;--}}
{{--      border-bottom: 2px solid transparent;--}}
{{--      cursor: pointer;--}}
{{--      transition: var(--sp-transition);--}}
{{--      margin-bottom: -1px;--}}
{{--      white-space: nowrap;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 8px;--}}
{{--    }--}}

{{--    .sp-tab:hover {--}}
{{--      color: var(--sp-text-primary);--}}
{{--    }--}}

{{--    .sp-tab.active {--}}
{{--      color: var(--sp-primary);--}}
{{--      border-bottom-color: var(--sp-primary);--}}
{{--    }--}}

{{--    .sp-tab-badge {--}}
{{--      padding: 2px 8px;--}}
{{--      font-size: 0.7rem;--}}
{{--      font-weight: 600;--}}
{{--      border-radius: 10px;--}}
{{--      background: var(--sp-danger);--}}
{{--      color: white;--}}
{{--    }--}}


{{--    /* ============================================--}}
{{--       INFO CARDS--}}
{{--       ============================================ */--}}
{{--    .sp-section-title {--}}
{{--      font-size: 1.1rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      margin-bottom: 20px;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 10px;--}}
{{--    }--}}

{{--    .sp-section-title i {--}}
{{--      color: var(--sp-primary);--}}
{{--    }--}}

{{--    .sp-info-grid {--}}
{{--      display: grid;--}}
{{--      grid-template-columns: repeat(2, 1fr);--}}
{{--      gap: 20px;--}}
{{--    }--}}

{{--    @media (max-width: 991px) {--}}
{{--      .sp-info-grid {--}}
{{--        grid-template-columns: 1fr;--}}
{{--      }--}}
{{--    }--}}

{{--    .sp-info-card {--}}
{{--      background: var(--sp-surface);--}}
{{--      border: 1px solid var(--sp-border);--}}
{{--      border-radius: var(--sp-radius-md);--}}
{{--      overflow: hidden;--}}
{{--    }--}}

{{--    .sp-info-card-header {--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      justify-content: space-between;--}}
{{--      padding: 16px 20px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border-bottom: 1px solid var(--sp-border);--}}
{{--    }--}}

{{--    .sp-info-card-header h4 {--}}
{{--      font-size: 0.95rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      margin: 0;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 8px;--}}
{{--    }--}}

{{--    .sp-info-card-header h4 i {--}}
{{--      color: var(--sp-primary);--}}
{{--    }--}}

{{--    .sp-info-card-body {--}}
{{--      padding: 20px;--}}
{{--    }--}}

{{--    .sp-info-row {--}}
{{--      display: flex;--}}
{{--      justify-content: space-between;--}}
{{--      align-items: center;--}}
{{--      padding: 12px 0;--}}
{{--      border-bottom: 1px solid var(--sp-border-light);--}}
{{--    }--}}

{{--    .sp-info-row:last-child {--}}
{{--      border-bottom: none;--}}
{{--    }--}}

{{--    .sp-info-label {--}}
{{--      font-size: 0.9rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    .sp-info-value {--}}
{{--      font-size: 0.9rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      text-align: right;--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       GUARDIAN CARD--}}
{{--       ============================================ */--}}
{{--    .sp-guardian-card {--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 16px;--}}
{{--      padding: 20px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border-radius: var(--sp-radius-md);--}}
{{--      margin-bottom: 16px;--}}
{{--    }--}}

{{--    .sp-guardian-card:last-child {--}}
{{--      margin-bottom: 0;--}}
{{--    }--}}

{{--    .sp-guardian-avatar {--}}
{{--      width: 56px;--}}
{{--      height: 56px;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      justify-content: center;--}}
{{--      background: var(--sp-primary-soft);--}}
{{--      color: var(--sp-primary);--}}
{{--      border-radius: 50%;--}}
{{--      font-size: 1.4rem;--}}
{{--      flex-shrink: 0;--}}
{{--    }--}}

{{--    .sp-guardian-info {--}}
{{--      flex: 1;--}}
{{--    }--}}

{{--    .sp-guardian-name {--}}
{{--      font-size: 1rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      margin-bottom: 4px;--}}
{{--    }--}}

{{--    .sp-guardian-role {--}}
{{--      font-size: 0.85rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--      margin-bottom: 8px;--}}
{{--    }--}}

{{--    .sp-guardian-contact-info {--}}
{{--      display: flex;--}}
{{--      gap: 16px;--}}
{{--      font-size: 0.85rem;--}}
{{--      color: var(--sp-text-secondary);--}}
{{--    }--}}

{{--    .sp-guardian-contact-info span {--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 6px;--}}
{{--    }--}}

{{--    .sp-guardian-contact-info i {--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    .sp-guardian-actions {--}}
{{--      display: flex;--}}
{{--      gap: 8px;--}}
{{--    }--}}

{{--    .sp-guardian-action-btn {--}}
{{--      width: 40px;--}}
{{--      height: 40px;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      justify-content: center;--}}
{{--      background: var(--sp-surface);--}}
{{--      border: 1px solid var(--sp-border);--}}
{{--      border-radius: 50%;--}}
{{--      color: var(--sp-text-secondary);--}}
{{--      text-decoration: none;--}}
{{--      transition: var(--sp-transition-fast);--}}
{{--    }--}}

{{--    .sp-guardian-action-btn:hover {--}}
{{--      background: var(--sp-primary);--}}
{{--      border-color: var(--sp-primary);--}}
{{--      color: white;--}}
{{--    }--}}

{{--    .sp-guardian-action-btn.sms:hover {--}}
{{--      background: var(--sp-success);--}}
{{--      border-color: var(--sp-success);--}}
{{--    }--}}

{{--    .sp-guardian-action-btn.call:hover {--}}
{{--      background: var(--sp-info);--}}
{{--      border-color: var(--sp-info);--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       ATTENDANCE STATS--}}
{{--       ============================================ */--}}
{{--    .sp-attendance-summary {--}}
{{--      display: grid;--}}
{{--      grid-template-columns: repeat(4, 1fr);--}}
{{--      gap: 16px;--}}
{{--      margin-bottom: 24px;--}}
{{--    }--}}

{{--    @media (max-width: 767px) {--}}
{{--      .sp-attendance-summary {--}}
{{--        grid-template-columns: repeat(2, 1fr);--}}
{{--      }--}}
{{--    }--}}

{{--    .sp-attendance-stat {--}}
{{--      padding: 20px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      text-align: center;--}}
{{--    }--}}

{{--    .sp-attendance-stat-value {--}}
{{--      font-size: 2rem;--}}
{{--      font-weight: 700;--}}
{{--      margin-bottom: 4px;--}}
{{--    }--}}

{{--    .sp-attendance-stat-value.present {--}}
{{--      color: var(--sp-success);--}}
{{--    }--}}

{{--    .sp-attendance-stat-value.absent {--}}
{{--      color: var(--sp-danger);--}}
{{--    }--}}

{{--    .sp-attendance-stat-value.late {--}}
{{--      color: var(--sp-warning);--}}
{{--    }--}}

{{--    .sp-attendance-stat-value.excused {--}}
{{--      color: var(--sp-info);--}}
{{--    }--}}

{{--    .sp-attendance-stat-label {--}}
{{--      font-size: 0.85rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       FEES SUMMARY--}}
{{--       ============================================ */--}}
{{--    .sp-fees-summary {--}}
{{--      display: grid;--}}
{{--      grid-template-columns: repeat(3, 1fr);--}}
{{--      gap: 16px;--}}
{{--      margin-bottom: 24px;--}}
{{--    }--}}

{{--    @media (max-width: 767px) {--}}
{{--      .sp-fees-summary {--}}
{{--        grid-template-columns: 1fr;--}}
{{--      }--}}
{{--    }--}}

{{--    .sp-fees-card {--}}
{{--      padding: 20px;--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      text-align: center;--}}
{{--    }--}}

{{--    .sp-fees-card.total {--}}
{{--      background: var(--sp-primary-soft);--}}
{{--    }--}}

{{--    .sp-fees-card.paid {--}}
{{--      background: var(--sp-success-soft);--}}
{{--    }--}}

{{--    .sp-fees-card.balance {--}}
{{--      background: var(--sp-danger-soft);--}}
{{--    }--}}

{{--    .sp-fees-value {--}}
{{--      font-size: 1.5rem;--}}
{{--      font-weight: 700;--}}
{{--      margin-bottom: 4px;--}}
{{--    }--}}

{{--    .sp-fees-card.total .sp-fees-value {--}}
{{--      color: var(--sp-primary);--}}
{{--    }--}}

{{--    .sp-fees-card.paid .sp-fees-value {--}}
{{--      color: var(--sp-success);--}}
{{--    }--}}

{{--    .sp-fees-card.balance .sp-fees-value {--}}
{{--      color: var(--sp-danger);--}}
{{--    }--}}

{{--    .sp-fees-label {--}}
{{--      font-size: 0.85rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       INTERVENTION CARD--}}
{{--       ============================================ */--}}
{{--    .sp-intervention-card {--}}
{{--      background: var(--sp-surface);--}}
{{--      border: 1px solid var(--sp-border);--}}
{{--      border-radius: var(--sp-radius-md);--}}
{{--      padding: 20px;--}}
{{--      margin-bottom: 16px;--}}
{{--    }--}}

{{--    .sp-intervention-header {--}}
{{--      display: flex;--}}
{{--      align-items: flex-start;--}}
{{--      justify-content: space-between;--}}
{{--      margin-bottom: 16px;--}}
{{--    }--}}

{{--    .sp-intervention-title {--}}
{{--      font-size: 1rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      margin-bottom: 4px;--}}
{{--    }--}}

{{--    .sp-intervention-meta {--}}
{{--      font-size: 0.85rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    .sp-intervention-status {--}}
{{--      padding: 4px 12px;--}}
{{--      font-size: 0.75rem;--}}
{{--      font-weight: 600;--}}
{{--      border-radius: 20px;--}}
{{--    }--}}

{{--    .sp-intervention-status.active {--}}
{{--      background: var(--sp-warning-soft);--}}
{{--      color: var(--sp-warning);--}}
{{--    }--}}

{{--    .sp-intervention-status.completed {--}}
{{--      background: var(--sp-success-soft);--}}
{{--      color: var(--sp-success);--}}
{{--    }--}}

{{--    .sp-intervention-progress {--}}
{{--      margin-bottom: 16px;--}}
{{--    }--}}

{{--    .sp-intervention-progress-bar {--}}
{{--      height: 8px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border-radius: 4px;--}}
{{--      overflow: hidden;--}}
{{--      margin-bottom: 8px;--}}
{{--    }--}}

{{--    .sp-intervention-progress-fill {--}}
{{--      height: 100%;--}}
{{--      background: var(--sp-primary);--}}
{{--      border-radius: 4px;--}}
{{--      transition: width 0.3s ease;--}}
{{--    }--}}

{{--    .sp-intervention-progress-text {--}}
{{--      font-size: 0.8rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       CONTACT HISTORY--}}
{{--       ============================================ */--}}
{{--    .sp-contact-item {--}}
{{--      display: flex;--}}
{{--      gap: 16px;--}}
{{--      padding: 16px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      margin-bottom: 12px;--}}
{{--    }--}}

{{--    .sp-contact-item:last-child {--}}
{{--      margin-bottom: 0;--}}
{{--    }--}}

{{--    .sp-contact-icon {--}}
{{--      width: 40px;--}}
{{--      height: 40px;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      justify-content: center;--}}
{{--      border-radius: 50%;--}}
{{--      flex-shrink: 0;--}}
{{--    }--}}

{{--    .sp-contact-icon.sms {--}}
{{--      background: var(--sp-success-soft);--}}
{{--      color: var(--sp-success);--}}
{{--    }--}}

{{--    .sp-contact-icon.email {--}}
{{--      background: var(--sp-info-soft);--}}
{{--      color: var(--sp-info);--}}
{{--    }--}}

{{--    .sp-contact-icon.call {--}}
{{--      background: var(--sp-purple-soft);--}}
{{--      color: var(--sp-purple);--}}
{{--    }--}}

{{--    .sp-contact-content {--}}
{{--      flex: 1;--}}
{{--    }--}}

{{--    .sp-contact-title {--}}
{{--      font-size: 0.9rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      margin-bottom: 4px;--}}
{{--    }--}}

{{--    .sp-contact-message {--}}
{{--      font-size: 0.85rem;--}}
{{--      color: var(--sp-text-secondary);--}}
{{--      margin-bottom: 8px;--}}
{{--    }--}}

{{--    .sp-contact-meta {--}}
{{--      font-size: 0.8rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       MEDICAL ALERT--}}
{{--       ============================================ */--}}
{{--    .sp-medical-alert {--}}
{{--      display: flex;--}}
{{--      align-items: flex-start;--}}
{{--      gap: 12px;--}}
{{--      padding: 16px;--}}
{{--      background: var(--sp-danger-soft);--}}
{{--      border: 1px solid var(--sp-danger);--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      margin-bottom: 16px;--}}
{{--    }--}}

{{--    .sp-medical-alert i {--}}
{{--      color: var(--sp-danger);--}}
{{--      font-size: 1.2rem;--}}
{{--      flex-shrink: 0;--}}
{{--    }--}}

{{--    .sp-medical-alert-content h6 {--}}
{{--      font-size: 0.9rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-danger);--}}
{{--      margin-bottom: 4px;--}}
{{--    }--}}

{{--    .sp-medical-alert-content p {--}}
{{--      font-size: 0.85rem;--}}
{{--      color: var(--sp-text-secondary);--}}
{{--      margin: 0;--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       SIBLING CARD--}}
{{--       ============================================ */--}}
{{--    .sp-sibling-card {--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 14px;--}}
{{--      padding: 14px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      margin-bottom: 10px;--}}
{{--    }--}}

{{--    .sp-sibling-avatar {--}}
{{--      width: 44px;--}}
{{--      height: 44px;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      justify-content: center;--}}
{{--      background: var(--sp-primary-soft);--}}
{{--      color: var(--sp-primary);--}}
{{--      border-radius: 50%;--}}
{{--      font-size: 0.9rem;--}}
{{--      font-weight: 600;--}}
{{--    }--}}

{{--    .sp-sibling-info {--}}
{{--      flex: 1;--}}
{{--    }--}}

{{--    .sp-sibling-name {--}}
{{--      font-size: 0.9rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--    }--}}

{{--    .sp-sibling-class {--}}
{{--      font-size: 0.8rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       EMPTY STATE--}}
{{--       ============================================ */--}}
{{--    .sp-empty-state {--}}
{{--      display: flex;--}}
{{--      flex-direction: column;--}}
{{--      align-items: center;--}}
{{--      justify-content: center;--}}
{{--      padding: 48px 24px;--}}
{{--      text-align: center;--}}
{{--    }--}}

{{--    .sp-empty-icon {--}}
{{--      width: 80px;--}}
{{--      height: 80px;--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      justify-content: center;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border-radius: 50%;--}}
{{--      color: var(--sp-text-muted);--}}
{{--      font-size: 2rem;--}}
{{--      margin-bottom: 20px;--}}
{{--    }--}}

{{--    .sp-empty-title {--}}
{{--      font-size: 1.1rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      margin-bottom: 8px;--}}
{{--    }--}}

{{--    .sp-empty-text {--}}
{{--      font-size: 0.9rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--      max-width: 320px;--}}
{{--    }--}}

{{--    /* ============================================--}}
{{--       MODAL STYLES--}}
{{--       ============================================ */--}}
{{--    .sp-modal .modal-content {--}}
{{--      border: none;--}}
{{--      border-radius: var(--sp-radius-lg);--}}
{{--      overflow: hidden;--}}
{{--    }--}}

{{--    .sp-modal .modal-header {--}}
{{--      padding: 20px 24px;--}}
{{--      border-bottom: 1px solid var(--sp-border);--}}
{{--      background: var(--sp-surface);--}}
{{--    }--}}

{{--    .sp-modal .modal-title {--}}
{{--      font-size: 1.1rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      display: flex;--}}
{{--      align-items: center;--}}
{{--      gap: 10px;--}}
{{--    }--}}

{{--    .sp-modal .modal-title i {--}}
{{--      color: var(--sp-primary);--}}
{{--    }--}}

{{--    .sp-modal .modal-body {--}}
{{--      padding: 24px;--}}
{{--    }--}}

{{--    .sp-modal .modal-footer {--}}
{{--      padding: 16px 24px;--}}
{{--      border-top: 1px solid var(--sp-border);--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--    }--}}

{{--    /* Form Styles */--}}
{{--    .sp-form-group {--}}
{{--      margin-bottom: 20px;--}}
{{--    }--}}

{{--    .sp-form-label {--}}
{{--      display: block;--}}
{{--      font-size: 0.85rem;--}}
{{--      font-weight: 600;--}}
{{--      color: var(--sp-text-secondary);--}}
{{--      margin-bottom: 8px;--}}
{{--    }--}}

{{--    .sp-form-label .required {--}}
{{--      color: var(--sp-danger);--}}
{{--    }--}}

{{--    .sp-form-input,--}}
{{--    .sp-form-select,--}}
{{--    .sp-form-textarea {--}}
{{--      width: 100%;--}}
{{--      padding: 12px 16px;--}}
{{--      font-size: 0.9rem;--}}
{{--      color: var(--sp-text-primary);--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border: 1px solid var(--sp-border);--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      transition: var(--sp-transition);--}}
{{--    }--}}

{{--    .sp-form-input:focus,--}}
{{--    .sp-form-select:focus,--}}
{{--    .sp-form-textarea:focus {--}}
{{--      outline: none;--}}
{{--      border-color: var(--sp-primary);--}}
{{--      background: var(--sp-surface);--}}
{{--      box-shadow: var(--sp-shadow-focus);--}}
{{--    }--}}

{{--    .sp-form-textarea {--}}
{{--      resize: vertical;--}}
{{--      min-height: 100px;--}}
{{--    }--}}

{{--    /* Contact Type Buttons */--}}
{{--    .sp-contact-types {--}}
{{--      display: grid;--}}
{{--      grid-template-columns: repeat(3, 1fr);--}}
{{--      gap: 12px;--}}
{{--      margin-bottom: 20px;--}}
{{--    }--}}

{{--    .sp-contact-type {--}}
{{--      display: flex;--}}
{{--      flex-direction: column;--}}
{{--      align-items: center;--}}
{{--      gap: 8px;--}}
{{--      padding: 16px;--}}
{{--      background: var(--sp-surface-secondary);--}}
{{--      border: 2px solid var(--sp-border);--}}
{{--      border-radius: var(--sp-radius-sm);--}}
{{--      cursor: pointer;--}}
{{--      transition: var(--sp-transition);--}}
{{--    }--}}

{{--    .sp-contact-type:hover {--}}
{{--      border-color: var(--sp-primary-soft);--}}
{{--      background: var(--sp-primary-soft);--}}
{{--    }--}}

{{--    .sp-contact-type.active {--}}
{{--      border-color: var(--sp-primary);--}}
{{--      background: var(--sp-primary-soft);--}}
{{--    }--}}

{{--    .sp-contact-type i {--}}
{{--      font-size: 1.5rem;--}}
{{--      color: var(--sp-text-muted);--}}
{{--    }--}}

{{--    .sp-contact-type.active i {--}}
{{--      color: var(--sp-primary);--}}
{{--    }--}}

{{--    .sp-contact-type span {--}}
{{--      font-size: 0.85rem;--}}
{{--      font-weight: 500;--}}
{{--      color: var(--sp-text-secondary);--}}
{{--    }--}}

{{--    .sp-contact-type.active span {--}}
{{--      color: var(--sp-primary);--}}
{{--    }--}}
{{--
  </style>--}}
{{--@endsection--}}

{{--@section('content')--}}
{{--  @php--}}
{{--    $student = $student ?? null;--}}
{{--    $school = $school ?? null;--}}
{{--    $interventions = $interventions ?? collect([]);--}}
{{--    $contactHistory = $contactHistory ?? collect([]);--}}
{{--    $attendanceStats = $attendanceStats ?? [];--}}
{{--    $feesData = $feesData ?? [];--}}
{{--  @endphp--}}

{{--  <div class="container-xxl flex-grow-1 container-p-y">--}}
{{--    @if($student)--}}
{{--      <!-- Back Navigation -->--}}
{{--      <a href="{{ route('students.index') }}" class="sp-back-nav">--}}
{{--        <i class="bx bx-arrow-back"></i>--}}
{{--        Back to Students--}}
{{--      </a>--}}

{{--      <!-- Profile Header -->--}}
{{--      <div class="sp-profile-header">--}}
{{--        <div class="sp-header-top">--}}
{{--          <div class="sp-avatar {{ strtolower($student->gender ?? 'male') == 'male' ? 'male' : 'female' }}">--}}
{{--            {{ substr($student->first_name ?? '', 0, 1) }}{{ substr($student->surname ?? '', 0, 1) }}--}}
{{--          </div>--}}

{{--          <div class="sp-header-info">--}}
{{--            <div class="sp-name-row">--}}
{{--              <h1--}}
{{--                class="sp-name">{{ $student->first_name }} {{ $student->other_names ?? '' }} {{ $student->surname }}</h1>--}}
{{--              <span class="sp-status-badge {{ $student->deactivated ? 'inactive' : 'active' }}">--}}
{{--                <i class="bx bxs-circle"></i>--}}
{{--                {{ $student->deactivated ? 'Inactive' : 'Active' }}--}}
{{--              </span>--}}
{{--            </div>--}}

{{--            <div class="sp-meta-row">--}}
{{--              <span class="sp-meta-item highlight">--}}
{{--                <i class="bx bx-id-card"></i>--}}
{{--                {{ $student->student_code ?? 'N/A' }}--}}
{{--              </span>--}}
{{--              <span class="sp-meta-item">--}}
{{--                <i class="bx bx-book"></i>--}}
{{--                {{ $student->class->name ?? 'No Class' }}--}}
{{--              </span>--}}
{{--              <span class="sp-meta-item">--}}
{{--                <i class="bx bx-user"></i>--}}
{{--                {{ $student->gender ?? 'N/A' }}--}}
{{--              </span>--}}
{{--              <span class="sp-meta-item">--}}
{{--                <i class="bx bx-cake"></i>--}}
{{--                @if($student->date_of_birth)--}}
{{--                  {{ Carbon::parse($student->date_of_birth)->age }} years old--}}
{{--                @else--}}
{{--                  N/A--}}
{{--                @endif--}}
{{--              </span>--}}
{{--            </div>--}}

{{--            <div class="sp-tags">--}}
{{--              @if($student->section)--}}
{{--                <span class="sp-tag {{ strtolower($student->section) }}">{{ $student->section }}</span>--}}
{{--              @endif--}}
{{--              @if($student->new_continuing == 'New')--}}
{{--                <span class="sp-tag new">New Student</span>--}}
{{--              @endif--}}
{{--              @if($student->student_type && $student->student_type != 'Default')--}}
{{--                <span class="sp-tag">{{ $student->student_type }}</span>--}}
{{--              @endif--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <div class="sp-header-actions">--}}
{{--            <a href="{{ route('students.edit', $student->id) }}" class="sp-btn sp-btn-secondary">--}}
{{--              <i class="bx bx-edit"></i>--}}
{{--              Edit--}}
{{--            </a>--}}
{{--            <button type="button" class="sp-btn sp-btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal">--}}
{{--              <i class="bx bx-message-rounded"></i>--}}
{{--              Contact--}}
{{--            </button>--}}
{{--            <div class="dropdown">--}}
{{--              <button class="sp-btn sp-btn-secondary sp-btn-icon" data-bs-toggle="dropdown">--}}
{{--                <i class="bx bx-dots-vertical-rounded"></i>--}}
{{--              </button>--}}
{{--              <ul class="dropdown-menu dropdown-menu-end">--}}
{{--                <li>--}}
{{--                  <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#interventionModal">--}}
{{--                    <i class="bx bx-support me-2"></i> Create Intervention--}}
{{--                  </a>--}}
{{--                </li>--}}
{{--                <li>--}}
{{--                  <a class="dropdown-item" href="#">--}}
{{--                    <i class="bx bx-printer me-2"></i> Print Profile--}}
{{--                  </a>--}}
{{--                </li>--}}
{{--                <li>--}}
{{--                  <hr class="dropdown-divider">--}}
{{--                </li>--}}
{{--                @if($student->deactivated)--}}
{{--                  <li>--}}
{{--                    <a class="dropdown-item text-success" href="#" data-bs-toggle="modal"--}}
{{--                       data-bs-target="#reactivateModal">--}}
{{--                      <i class="bx bx-user-check me-2"></i> Reactivate Student--}}
{{--                    </a>--}}
{{--                  </li>--}}
{{--                @else--}}
{{--                  <li>--}}
{{--                    <a class="dropdown-item text-danger" href="#" data-bs-toggle="modal"--}}
{{--                       data-bs-target="#deactivateModal">--}}
{{--                      <i class="bx bx-user-x me-2"></i> Deactivate Student--}}
{{--                    </a>--}}
{{--                  </li>--}}
{{--                @endif--}}
{{--              </ul>--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}

{{--        <!-- Quick Stats -->--}}
{{--        <div class="sp-quick-stats">--}}
{{--          <div class="sp-quick-stat">--}}
{{--            <div class="sp-quick-stat-value">{{ $attendanceStats['rate'] ?? '--' }}%</div>--}}
{{--            <div class="sp-quick-stat-label">Attendance Rate</div>--}}
{{--          </div>--}}
{{--          <div class="sp-quick-stat">--}}
{{--            <div class="sp-quick-stat-value">{{ $feesData['balance'] ?? '--' }}</div>--}}
{{--            <div class="sp-quick-stat-label">Fees Balance</div>--}}
{{--          </div>--}}
{{--          <div class="sp-quick-stat">--}}
{{--            <div class="sp-quick-stat-value">{{ $student->current_study_term ?? '--' }}</div>--}}
{{--            <div class="sp-quick-stat-label">Term of Study</div>--}}
{{--          </div>--}}
{{--          <div class="sp-quick-stat">--}}
{{--            <div class="sp-quick-stat-value">{{ $interventions->where('status', 'active')->count() }}</div>--}}
{{--            <div class="sp-quick-stat-label">Active Interventions</div>--}}
{{--          </div>--}}
{{--          <div class="sp-quick-stat">--}}
{{--            <div class="sp-quick-stat-value">{{ $contactHistory->count() }}</div>--}}
{{--            <div class="sp-quick-stat-label">Communications</div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Main Tabs -->--}}
{{--      <div class="sp-tabs-container">--}}
{{--        <div class="sp-tabs">--}}
{{--          <button class="sp-tab active" data-tab="overview">--}}
{{--            <i class="bx bx-user"></i>--}}
{{--            Overview--}}
{{--          </button>--}}
{{--          <button class="sp-tab" data-tab="attendance">--}}
{{--            <i class="bx bx-calendar-check"></i>--}}
{{--            Attendance--}}
{{--          </button>--}}
{{--          <button class="sp-tab" data-tab="academics">--}}
{{--            <i class="bx bx-book-reader"></i>--}}
{{--            Academics--}}
{{--          </button>--}}
{{--          <button class="sp-tab" data-tab="fees">--}}
{{--            <i class="bx bx-money"></i>--}}
{{--            Fees--}}
{{--          </button>--}}
{{--          <button class="sp-tab" data-tab="medical">--}}
{{--            <i class="bx bx-plus-medical"></i>--}}
{{--            Medical--}}
{{--          </button>--}}
{{--          <button class="sp-tab" data-tab="interventions">--}}
{{--            <i class="bx bx-support"></i>--}}
{{--            Interventions--}}
{{--            @if($interventions->where('status', 'active')->count() > 0)--}}
{{--              <span class="sp-tab-badge">{{ $interventions->where('status', 'active')->count() }}</span>--}}
{{--            @endif--}}
{{--          </button>--}}
{{--          <button class="sp-tab" data-tab="contact">--}}
{{--            <i class="bx bx-message-rounded"></i>--}}
{{--            Contact History--}}
{{--          </button>--}}
{{--        </div>--}}

{{--        <div class="sp-tab-content">--}}
{{--          <!-- Overview Tab -->--}}
{{--          <div class="sp-tab-content active" id="tab-overview">--}}
{{--            <div class="sp-info-grid">--}}
{{--              <!-- Personal Information -->--}}
{{--              <div class="sp-info-card">--}}
{{--                <div class="sp-info-card-header">--}}
{{--                  <h4><i class="bx bx-user"></i> Personal Information</h4>--}}
{{--                </div>--}}
{{--                <div class="sp-info-card-body">--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Full Name</span>--}}
{{--                    <span--}}
{{--                      class="sp-info-value">{{ $student->first_name }} {{ $student->other_names ?? '' }} {{ $student->surname }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Date of Birth</span>--}}
{{--                    <span class="sp-info-value">--}}
{{--                      @if($student->date_of_birth)--}}
{{--                        {{ Carbon::parse($student->date_of_birth)->format('F j, Y') }}--}}
{{--                      @else--}}
{{--                        ----}}
{{--                      @endif--}}
{{--                    </span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Gender</span>--}}
{{--                    <span class="sp-info-value">{{ $student->gender ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Nationality</span>--}}
{{--                    <span class="sp-info-value">{{ $student->nationality ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Religion</span>--}}
{{--                    <span class="sp-info-value">{{ $student->religion ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">District</span>--}}
{{--                    <span class="sp-info-value">{{ $student->district ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <!-- Academic Information -->--}}
{{--              <div class="sp-info-card">--}}
{{--                <div class="sp-info-card-header">--}}
{{--                  <h4><i class="bx bx-book-open"></i> Academic Information</h4>--}}
{{--                </div>--}}
{{--                <div class="sp-info-card-body">--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Student Code</span>--}}
{{--                    <span class="sp-info-value">{{ $student->student_code ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Class</span>--}}
{{--                    <span class="sp-info-value">{{ $student->class->name ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Section</span>--}}
{{--                    <span class="sp-info-value">{{ $student->section ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Student Type</span>--}}
{{--                    <span class="sp-info-value">{{ $student->student_type ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Status</span>--}}
{{--                    <span class="sp-info-value">{{ $student->new_continuing ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">Term of Study</span>--}}
{{--                    <span class="sp-info-value">{{ $student->current_study_term ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <!-- Identification -->--}}
{{--              <div class="sp-info-card">--}}
{{--                <div class="sp-info-card-header">--}}
{{--                  <h4><i class="bx bx-id-card"></i> Identification</h4>--}}
{{--                </div>--}}
{{--                <div class="sp-info-card-body">--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">LIN</span>--}}
{{--                    <span class="sp-info-value">{{ $student->LIN ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">NIN</span>--}}
{{--                    <span class="sp-info-value">{{ $student->NIN ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                  <div class="sp-info-row">--}}
{{--                    <span class="sp-info-label">House/Dormitory</span>--}}
{{--                    <span class="sp-info-value">{{ $student->house ?? '--' }}</span>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}

{{--              <!-- Guardian Information -->--}}
{{--              <div class="sp-info-card">--}}
{{--                <div class="sp-info-card-header">--}}
{{--                  <h4><i class="bx bx-group"></i> Guardian Information</h4>--}}
{{--                </div>--}}
{{--                <div class="sp-info-card-body" style="padding: 16px;">--}}
{{--                  <div class="sp-guardian-card">--}}
{{--                    <div class="sp-guardian-avatar">--}}
{{--                      <i class="bx bx-user"></i>--}}
{{--                    </div>--}}
{{--                    <div class="sp-guardian-info">--}}
{{--                      <div class="sp-guardian-name">{{ $student->parent_guardian ?? 'Not specified' }}</div>--}}
{{--                      <div class="sp-guardian-role">Parent/Guardian</div>--}}
{{--                      <div class="sp-guardian-contact-info">--}}
{{--                        <span><i class="bx bx-phone"></i> {{ $student->parent_guardian_contact ?? 'No contact' }}</span>--}}
{{--                      </div>--}}
{{--                    </div>--}}
{{--                    @if($student->parent_guardian_contact)--}}
{{--                      <div class="sp-guardian-actions">--}}
{{--                        <a href="tel:{{ $student->parent_guardian_contact }}" class="sp-guardian-action-btn call"--}}
{{--                           title="Call">--}}
{{--                          <i class="bx bx-phone"></i>--}}
{{--                        </a>--}}
{{--                        <a href="sms:{{ $student->parent_guardian_contact }}" class="sp-guardian-action-btn sms"--}}
{{--                           title="SMS">--}}
{{--                          <i class="bx bx-message-rounded"></i>--}}
{{--                        </a>--}}
{{--                      </div>--}}
{{--                    @endif--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Attendance Tab -->--}}
{{--          <div class="sp-tab-content" id="tab-attendance">--}}
{{--            <h5 class="sp-section-title"><i class="bx bx-calendar-check"></i> Attendance Summary</h5>--}}

{{--            <div class="sp-attendance-summary">--}}
{{--              <div class="sp-attendance-stat">--}}
{{--                <div class="sp-attendance-stat-value present">{{ $attendanceStats['present'] ?? 0 }}</div>--}}
{{--                <div class="sp-attendance-stat-label">Days Present</div>--}}
{{--              </div>--}}
{{--              <div class="sp-attendance-stat">--}}
{{--                <div class="sp-attendance-stat-value absent">{{ $attendanceStats['absent'] ?? 0 }}</div>--}}
{{--                <div class="sp-attendance-stat-label">Days Absent</div>--}}
{{--              </div>--}}
{{--              <div class="sp-attendance-stat">--}}
{{--                <div class="sp-attendance-stat-value late">{{ $attendanceStats['late'] ?? 0 }}</div>--}}
{{--                <div class="sp-attendance-stat-label">Days Late</div>--}}
{{--              </div>--}}
{{--              <div class="sp-attendance-stat">--}}
{{--                <div class="sp-attendance-stat-value excused">{{ $attendanceStats['excused'] ?? 0 }}</div>--}}
{{--                <div class="sp-attendance-stat-label">Excused</div>--}}
{{--              </div>--}}
{{--            </div>--}}

{{--            <div class="sp-empty-state">--}}
{{--              <div class="sp-empty-icon">--}}
{{--                <i class="bx bx-calendar"></i>--}}
{{--              </div>--}}
{{--              <h6 class="sp-empty-title">Detailed Attendance History</h6>--}}
{{--              <p class="sp-empty-text">Detailed attendance records will appear here when available.</p>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Academics Tab -->--}}
{{--          <div class="sp-tab-content" id="tab-academics">--}}
{{--            <h5 class="sp-section-title"><i class="bx bx-book-reader"></i> Academic Performance</h5>--}}

{{--            <div class="sp-empty-state">--}}
{{--              <div class="sp-empty-icon">--}}
{{--                <i class="bx bx-trophy"></i>--}}
{{--              </div>--}}
{{--              <h6 class="sp-empty-title">Academic Records</h6>--}}
{{--              <p class="sp-empty-text">Exam results, grades, and academic history will be displayed here.</p>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Fees Tab -->--}}
{{--          <div class="sp-tab-content" id="tab-fees">--}}
{{--            <h5 class="sp-section-title"><i class="bx bx-money"></i> Fees Overview</h5>--}}

{{--            <div class="sp-fees-summary">--}}
{{--              <div class="sp-fees-card total">--}}
{{--                <div class="sp-fees-value">{{ $feesData['total'] ?? 'UGX 0' }}</div>--}}
{{--                <div class="sp-fees-label">Total Fees</div>--}}
{{--              </div>--}}
{{--              <div class="sp-fees-card paid">--}}
{{--                <div class="sp-fees-value">{{ $feesData['paid'] ?? 'UGX 0' }}</div>--}}
{{--                <div class="sp-fees-label">Amount Paid</div>--}}
{{--              </div>--}}
{{--              <div class="sp-fees-card balance">--}}
{{--                <div class="sp-fees-value">{{ $feesData['balance'] ?? 'UGX 0' }}</div>--}}
{{--                <div class="sp-fees-label">Balance Due</div>--}}
{{--              </div>--}}
{{--            </div>--}}

{{--            <div class="sp-empty-state">--}}
{{--              <div class="sp-empty-icon">--}}
{{--                <i class="bx bx-receipt"></i>--}}
{{--              </div>--}}
{{--              <h6 class="sp-empty-title">Payment History</h6>--}}
{{--              <p class="sp-empty-text">Fee payment history will appear here.</p>--}}
{{--            </div>--}}
{{--          </div>--}}

{{--          <!-- Medical Tab -->--}}
{{--          <div class="sp-tab-content" id="tab-medical">--}}
{{--            <h5 class="sp-section-title"><i class="bx bx-plus-medical"></i> Medical Information</h5>--}}

{{--            @if(isset($student->medicalRecords) && $student->medicalRecords->count() > 0)--}}
{{--              @foreach($student->medicalRecords as $record)--}}
{{--                @if($record->allergies)--}}
{{--                  <div class="sp-medical-alert">--}}
{{--                    <i class="bx bx-error-circle"></i>--}}
{{--                    <div class="sp-medical-alert-content">--}}
{{--                      <h6>Known Allergies</h6>--}}
{{--                      <p>{{ $record->allergies }}</p>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                @endif--}}
{{--              @endforeach--}}

{{--              <div class="sp-info-grid">--}}
{{--                @foreach($student->medicalRecords as $record)--}}
{{--                  <div class="sp-info-card">--}}
{{--                    <div class="sp-info-card-header">--}}
{{--                      <h4><i class="bx bx-first-aid"></i> Medical Record</h4>--}}
{{--                    </div>--}}
{{--                    <div class="sp-info-card-body">--}}
{{--                      <div class="sp-info-row">--}}
{{--                        <span class="sp-info-label">Allergies</span>--}}
{{--                        <span class="sp-info-value">{{ $record->allergies ?? 'None' }}</span>--}}
{{--                      </div>--}}
{{--                      <div class="sp-info-row">--}}
{{--                        <span class="sp-info-label">Current Medications</span>--}}
{{--                        <span class="sp-info-value">{{ $record->current_medication ?? 'None' }}</span>--}}
{{--                      </div>--}}
{{--                      <div class="sp-info-row">--}}
{{--                        <span class="sp-info-label">Blood Type</span>--}}
{{--                        <span class="sp-info-value">{{ $record->blood_type ?? '--' }}</span>--}}
{{--                      </div>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                @endforeach--}}
{{--              </div>--}}
{{--            @else--}}
{{--              <div class="sp-empty-state">--}}
{{--                <div class="sp-empty-icon">--}}
{{--                  <i class="bx bx-plus-medical"></i>--}}
{{--                </div>--}}
{{--                <h6 class="sp-empty-title">No Medical Records</h6>--}}
{{--                <p class="sp-empty-text">No medical information has been recorded for this student.</p>--}}
{{--              </div>--}}
{{--            @endif--}}
{{--          </div>--}}

{{--          <!-- Interventions Tab -->--}}
{{--          <div class="sp-tab-content" id="tab-interventions">--}}
{{--            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">--}}
{{--              <h5 class="sp-section-title" style="margin-bottom: 0;"><i class="bx bx-support"></i> Intervention Plans--}}
{{--              </h5>--}}
{{--              <button type="button" class="sp-btn sp-btn-primary" data-bs-toggle="modal"--}}
{{--                      data-bs-target="#interventionModal">--}}
{{--                <i class="bx bx-plus"></i> New Intervention--}}
{{--              </button>--}}
{{--            </div>--}}

{{--            @if($interventions->count() > 0)--}}
{{--              @foreach($interventions as $intervention)--}}
{{--                <div class="sp-intervention-card">--}}
{{--                  <div class="sp-intervention-header">--}}
{{--                    <div>--}}
{{--                      <div--}}
{{--                        class="sp-intervention-title">{{ ucwords(str_replace('_', ' ', $intervention->intervention_type)) }}</div>--}}
{{--                      <div class="sp-intervention-meta">--}}
{{--                        Created {{ $intervention->created_at?->format('M j, Y') ?? '--' }}--}}
{{--                        • Priority: {{ ucfirst($intervention->priority_level) }}--}}
{{--                        @if($intervention->expected_end_date)--}}
{{--                          • Due: {{ $intervention->expected_end_date->format('M j, Y') }}--}}
{{--                        @endif--}}
{{--                      </div>--}}
{{--                    </div>--}}
{{--                    <span class="sp-intervention-status {{ $intervention->status ?? 'planned' }}">--}}
{{--                      {{ ucfirst($intervention->status ?? 'Planned') }}--}}
{{--                    </span>--}}
{{--                  </div>--}}

{{--                  @if($intervention->identified_issues)--}}
{{--                    <p style="color: var(--sp-text-secondary); font-size: 0.875rem; margin: 12px 0;">--}}
{{--                      {{ Str::limit($intervention->identified_issues, 150) }}--}}
{{--                    </p>--}}
{{--                  @endif--}}

{{--                  <div class="sp-intervention-progress">--}}
{{--                    <div class="sp-intervention-progress-bar">--}}
{{--                      <div class="sp-intervention-progress-fill"--}}
{{--                           style="width: {{ $intervention->progress_percentage ?? 0 }}%;"></div>--}}
{{--                    </div>--}}
{{--                    <div class="sp-intervention-progress-text">{{ $intervention->progress_percentage ?? 0 }}% complete--}}
{{--                    </div>--}}
{{--                  </div>--}}

{{--                  <div style="display: flex; gap: 8px; margin-top: 12px;">--}}
{{--                    <a href="{{ route('interventions.show', $intervention->id) }}" class="sp-btn sp-btn-secondary"--}}
{{--                       style="font-size: 0.8125rem; padding: 6px 12px;">--}}
{{--                      <i class="bx bx-show"></i> View Details--}}
{{--                    </a>--}}
{{--                    @if($intervention->status !== 'completed')--}}
{{--                      <a href="{{ route('students.intervention', $student->id) }}" class="sp-btn sp-btn-secondary"--}}
{{--                         style="font-size: 0.8125rem; padding: 6px 12px;">--}}
{{--                        <i class="bx bx-edit"></i> Update Progress--}}
{{--                      </a>--}}
{{--                    @endif--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              @endforeach--}}
{{--            @else--}}
{{--              <div class="sp-empty-state">--}}
{{--                <div class="sp-empty-icon">--}}
{{--                  <i class="bx bx-support"></i>--}}
{{--                </div>--}}
{{--                <h6 class="sp-empty-title">No Interventions</h6>--}}
{{--                <p class="sp-empty-text">No intervention plans have been created for this student yet.</p>--}}
{{--                <button type="button" class="sp-btn sp-btn-primary mt-3" data-bs-toggle="modal"--}}
{{--                        data-bs-target="#interventionModal">--}}
{{--                  <i class="bx bx-plus"></i> Create First Intervention--}}
{{--                </button>--}}
{{--              </div>--}}
{{--            @endif--}}
{{--          </div>--}}

{{--          <!-- Contact History Tab -->--}}
{{--          <div class="sp-tab-content" id="tab-contact">--}}
{{--            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">--}}
{{--              <h5 class="sp-section-title" style="margin-bottom: 0;"><i class="bx bx-message-rounded"></i> Communication--}}
{{--                History</h5>--}}
{{--              <button type="button" class="sp-btn sp-btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal">--}}
{{--                <i class="bx bx-plus"></i> New Message--}}
{{--              </button>--}}
{{--            </div>--}}

{{--            @if($contactHistory->count() > 0)--}}
{{--              @foreach($contactHistory as $contact)--}}
{{--                <div class="sp-contact-item">--}}
{{--                  <div class="sp-contact-icon {{ $contact->type ?? 'sms' }}">--}}
{{--                    <i--}}
{{--                      class="bx bx-{{ ($contact->type ?? '') == 'email' ? 'envelope' : (($contact->type ?? '') == 'call' ? 'phone' : 'message-rounded') }}"></i>--}}
{{--                  </div>--}}
{{--                  <div class="sp-contact-content">--}}
{{--                    <div class="sp-contact-title">{{ $contact->subject ?? ucfirst($contact->type ?? 'SMS') }}--}}
{{--                      to {{ $contact->recipient ?? 'Guardian' }}</div>--}}
{{--                    <div class="sp-contact-message">{{ Str::limit($contact->message ?? '', 100) }}</div>--}}
{{--                    <div class="sp-contact-meta">{{ $contact->created_at?->format('M j, Y \a\t g:i A') ?? '--' }}</div>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              @endforeach--}}
{{--            @else--}}
{{--              <div class="sp-empty-state">--}}
{{--                <div class="sp-empty-icon">--}}
{{--                  <i class="bx bx-message-rounded"></i>--}}
{{--                </div>--}}
{{--                <h6 class="sp-empty-title">No Communications</h6>--}}
{{--                <p class="sp-empty-text">No messages have been sent regarding this student.</p>--}}
{{--                <button type="button" class="sp-btn sp-btn-primary mt-3" data-bs-toggle="modal"--}}
{{--                        data-bs-target="#contactModal">--}}
{{--                  <i class="bx bx-plus"></i> Send First Message--}}
{{--                </button>--}}
{{--              </div>--}}
{{--            @endif--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Contact Modal -->--}}
{{--      <div class="modal fade sp-dialog sp-modal" id="contactModal" tabindex="-1" aria-hidden="true">--}}
{{--        <div class="modal-dialog modal-dialog-centered">--}}
{{--          <div class="modal-content">--}}
{{--            <div class="modal-header">--}}
{{--              <h5 class="modal-title">--}}
{{--                <i class="bx bx-message-rounded"></i>--}}
{{--                Contact Guardian--}}
{{--              </h5>--}}
{{--              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>--}}
{{--            </div>--}}
{{--            <form action="{{ route('students.contact.send', $student->id) }}" method="POST">--}}
{{--              @csrf--}}
{{--              <div class="modal-body">--}}
{{--                <div class="sp-form-group">--}}
{{--                  <label class="sp-form-label">Contact Method</label>--}}
{{--                  <div class="sp-contact-types">--}}
{{--                    <label class="sp-contact-type active">--}}
{{--                      <input type="radio" name="contact_type" value="sms" checked style="display: none;">--}}
{{--                      <i class="bx bx-message-rounded"></i>--}}
{{--                      <span>SMS</span>--}}
{{--                    </label>--}}
{{--                    <label class="sp-contact-type">--}}
{{--                      <input type="radio" name="contact_type" value="email" style="display: none;">--}}
{{--                      <i class="bx bx-envelope"></i>--}}
{{--                      <span>Email</span>--}}
{{--                    </label>--}}
{{--                    <label class="sp-contact-type">--}}
{{--                      <input type="radio" name="contact_type" value="call" style="display: none;">--}}
{{--                      <i class="bx bx-phone"></i>--}}
{{--                      <span>Call Log</span>--}}
{{--                    </label>--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <div class="sp-form-group" id="subjectField" style="display: none;">--}}
{{--                  <label class="sp-form-label">Subject</label>--}}
{{--                  <input type="text" name="subject" class="sp-form-input" placeholder="Enter email subject">--}}
{{--                </div>--}}

{{--                <div class="sp-form-group">--}}
{{--                  <label class="sp-form-label">Message <span class="required">*</span></label>--}}
{{--                  <textarea name="message" class="sp-form-textarea" rows="4" required--}}
{{--                            placeholder="Type your message here..."></textarea>--}}
{{--                </div>--}}

{{--                <div class="sp-form-group" style="margin-bottom: 0;">--}}
{{--                  <label class="sp-form-label">Recipient</label>--}}
{{--                  <div--}}
{{--                    style="padding: 12px; background: var(--sp-surface-secondary); border-radius: var(--sp-radius-sm);">--}}
{{--                    <strong>{{ $student->parent_guardian ?? 'Guardian' }}</strong><br>--}}
{{--                    <span--}}
{{--                      style="color: var(--sp-text-muted);">{{ $student->parent_guardian_contact ?? 'No contact available' }}</span>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <div class="modal-footer">--}}
{{--                <button type="button" class="sp-btn sp-btn-secondary" data-bs-dismiss="modal">Cancel</button>--}}
{{--                <button type="submit" class="sp-btn sp-btn-primary">--}}
{{--                  <i class="bx bx-send"></i> Send Message--}}
{{--                </button>--}}
{{--              </div>--}}
{{--            </form>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Intervention Modal -->--}}
{{--      <div class="modal fade sp-dialog sp-modal" id="interventionModal" tabindex="-1" aria-hidden="true">--}}
{{--        <div class="modal-dialog modal-dialog-centered modal-lg">--}}
{{--          <div class="modal-content">--}}
{{--            <div class="modal-header">--}}
{{--              <h5 class="modal-title">--}}
{{--                <i class="bx bx-support"></i>--}}
{{--                Create Intervention Plan--}}
{{--              </h5>--}}
{{--              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>--}}
{{--            </div>--}}
{{--            <form action="{{ route('students.intervention.create', $student->id) }}" method="POST">--}}
{{--              @csrf--}}
{{--              <div class="modal-body">--}}
{{--                <div class="row">--}}
{{--                  <div class="col-md-6">--}}
{{--                    <div class="sp-form-group">--}}
{{--                      <label class="sp-form-label">Intervention Type <span class="required">*</span></label>--}}
{{--                      <select name="intervention_type" class="sp-form-select" required>--}}
{{--                        <option value="">Select type</option>--}}
{{--                        <option value="academic_support">Academic Support</option>--}}
{{--                        <option value="behavior_modification">Behavior Modification</option>--}}
{{--                        <option value="attendance_improvement">Attendance Improvement</option>--}}
{{--                        <option value="study_skills">Study Skills Development</option>--}}
{{--                        <option value="peer_tutoring">Peer Tutoring</option>--}}
{{--                        <option value="counseling">Counseling Support</option>--}}
{{--                        <option value="other">Other</option>--}}
{{--                      </select>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                  <div class="col-md-6">--}}
{{--                    <div class="sp-form-group">--}}
{{--                      <label class="sp-form-label">Priority Level <span class="required">*</span></label>--}}
{{--                      <select name="priority_level" class="sp-form-select" required>--}}
{{--                        <option value="">Select priority</option>--}}
{{--                        <option value="low">Low</option>--}}
{{--                        <option value="medium">Medium</option>--}}
{{--                        <option value="high">High</option>--}}
{{--                        <option value="critical">Critical</option>--}}
{{--                      </select>--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <div class="sp-form-group">--}}
{{--                  <label class="sp-form-label">Issues Identified <span class="required">*</span></label>--}}
{{--                  <textarea name="identified_issues" class="sp-form-textarea" rows="2" required--}}
{{--                            placeholder="Describe the specific issues that need intervention..."></textarea>--}}
{{--                </div>--}}

{{--                <div class="sp-form-group">--}}
{{--                  <label class="sp-form-label">Intervention Description <span class="required">*</span></label>--}}
{{--                  <textarea name="intervention_description" class="sp-form-textarea" rows="2" required--}}
{{--                            placeholder="Describe the intervention approach and strategies..."></textarea>--}}
{{--                </div>--}}

{{--                <div class="row">--}}
{{--                  <div class="col-md-6">--}}
{{--                    <div class="sp-form-group">--}}
{{--                      <label class="sp-form-label">Start Date <span class="required">*</span></label>--}}
{{--                      <input type="date" name="start_date" class="sp-form-input" required--}}
{{--                             value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}">--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                  <div class="col-md-6">--}}
{{--                    <div class="sp-form-group">--}}
{{--                      <label class="sp-form-label">Expected End Date <span class="required">*</span></label>--}}
{{--                      <input type="date" name="expected_end_date" class="sp-form-input" required--}}
{{--                             min="{{ date('Y-m-d', strtotime('+1 day')) }}">--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                </div>--}}

{{--                <div class="row">--}}
{{--                  <div class="col-md-6">--}}
{{--                    <div class="sp-form-group">--}}
{{--                      <label class="sp-form-label">Current Performance (%)</label>--}}
{{--                      <input type="number" name="current_performance" class="sp-form-input"--}}
{{--                             min="0" max="100" step="0.1" placeholder="e.g., 45">--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                  <div class="col-md-6">--}}
{{--                    <div class="sp-form-group">--}}
{{--                      <label class="sp-form-label">Target Performance (%)</label>--}}
{{--                      <input type="number" name="target_performance" class="sp-form-input"--}}
{{--                             min="0" max="100" step="0.1" placeholder="e.g., 70">--}}
{{--                    </div>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <div class="modal-footer">--}}
{{--                <button type="button" class="sp-btn sp-btn-secondary" data-bs-dismiss="modal">Cancel</button>--}}
{{--                <a href="{{ route('students.intervention', $student->id) }}" class="sp-btn sp-btn-secondary">--}}
{{--                  <i class="bx bx-expand-alt"></i> Full Form--}}
{{--                </a>--}}
{{--                <button type="submit" class="sp-btn sp-btn-primary">--}}
{{--                  <i class="bx bx-plus"></i> Create Intervention--}}
{{--                </button>--}}
{{--              </div>--}}
{{--            </form>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Deactivate Modal -->--}}
{{--      <div class="modal fade sp-dialog sp-modal" id="deactivateModal" tabindex="-1" aria-hidden="true">--}}
{{--        <div class="modal-dialog modal-dialog-centered">--}}
{{--          <div class="modal-content">--}}
{{--            <div class="modal-header">--}}
{{--              <h5 class="modal-title">--}}
{{--                <i class="bx bx-user-x text-danger"></i>--}}
{{--                Deactivate Student--}}
{{--              </h5>--}}
{{--              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>--}}
{{--            </div>--}}
{{--            <form action="{{ route('students.deactivate', $student->id) }}" method="POST">--}}
{{--              @csrf--}}
{{--              <div class="modal-body">--}}
{{--                <p>Are you sure you want to deactivate--}}
{{--                  <strong>{{ $student->first_name }} {{ $student->surname }}</strong>?</p>--}}
{{--                <div class="sp-form-group" style="margin-bottom: 0;">--}}
{{--                  <label class="sp-form-label">Reason for Deactivation <span class="required">*</span></label>--}}
{{--                  <textarea name="deactivation_reason" class="sp-form-textarea" rows="3" required--}}
{{--                            placeholder="Please provide a reason..."></textarea>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <div class="modal-footer">--}}
{{--                <button type="button" class="sp-btn sp-btn-secondary" data-bs-dismiss="modal">Cancel</button>--}}
{{--                <button type="submit" class="sp-btn" style="background: var(--sp-danger); color: white;">--}}
{{--                  <i class="bx bx-user-x"></i> Deactivate--}}
{{--                </button>--}}
{{--              </div>--}}
{{--            </form>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <!-- Reactivate Modal -->--}}
{{--      <div class="modal fade sp-dialog sp-modal" id="reactivateModal" tabindex="-1" aria-hidden="true">--}}
{{--        <div class="modal-dialog modal-dialog-centered">--}}
{{--          <div class="modal-content">--}}
{{--            <div class="modal-header">--}}
{{--              <h5 class="modal-title">--}}
{{--                <i class="bx bx-user-check text-success"></i>--}}
{{--                Reactivate Student--}}
{{--              </h5>--}}
{{--              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>--}}
{{--            </div>--}}
{{--            <form action="{{ route('students.reactivate', $student->id) }}" method="POST">--}}
{{--              @csrf--}}
{{--              <div class="modal-body">--}}
{{--                <p>Are you sure you want to reactivate--}}
{{--                  <strong>{{ $student->first_name }} {{ $student->surname }}</strong>?</p>--}}
{{--                <div class="sp-form-group" style="margin-bottom: 0;">--}}
{{--                  <label class="sp-form-label">Reason for Reactivation <span class="required">*</span></label>--}}
{{--                  <textarea name="reactivation_reason" class="sp-form-textarea" rows="3" required--}}
{{--                            placeholder="Please provide a reason..."></textarea>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--              <div class="modal-footer">--}}
{{--                <button type="button" class="sp-btn sp-btn-secondary" data-bs-dismiss="modal">Cancel</button>--}}
{{--                <button type="submit" class="sp-btn sp-btn-success">--}}
{{--                  <i class="bx bx-user-check"></i> Reactivate--}}
{{--                </button>--}}
{{--              </div>--}}
{{--            </form>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--    @else--}}
{{--      <!-- No Student Found -->--}}
{{--      <div class="sp-empty-state" style="min-height: 400px;">--}}
{{--        <div class="sp-empty-icon">--}}
{{--          <i class="bx bx-user-x"></i>--}}
{{--        </div>--}}
{{--        <h6 class="sp-empty-title">Student Not Found</h6>--}}
{{--        <p class="sp-empty-text">The student you're looking for doesn't exist or has been removed.</p>--}}
{{--        <a href="{{ route('students.index') }}" class="sp-btn sp-btn-primary mt-3">--}}
{{--          <i class="bx bx-arrow-back"></i> Back to Students--}}
{{--        </a>--}}
{{--      </div>--}}
{{--    @endif--}}
{{--  </div>--}}
{{--@endsection--}}

{{--@section('page-script')--}}
{{--  <script>--}}

{{--    document.addEventListener('DOMContentLoaded', function() {--}}
{{--      // Tab functionality--}}
{{--      const tabs = document.querySelectorAll('.sp-tab');--}}
{{--      const tabPanes = document.querySelectorAll('.sp-tab-content');--}}

{{--      if (tabs.length > 0) {--}}
{{--        tabs.forEach(tab => {--}}
{{--          tab.addEventListener('click', function() {--}}
{{--            const targetTab = this.dataset.tab;--}}

{{--            tabs.forEach(t => t.classList.remove('active'));--}}
{{--            tabPanes.forEach(p => p.classList.remove('active'));--}}

{{--            this.classList.add('active');--}}
{{--            const targetPane = document.getElementById('tab-' + targetTab);--}}
{{--            if (targetPane) {--}}
{{--              targetPane.classList.add('active');--}}
{{--            }--}}

{{--            // Update URL hash--}}
{{--            if (history.pushState) {--}}
{{--              history.pushState(null, null, '#' + targetTab);--}}
{{--            }--}}
{{--          });--}}
{{--        });--}}
{{--      }--}}

{{--      // Handle URL hash on load--}}
{{--      const hash = window.location.hash.substring(1);--}}
{{--      if (hash) {--}}
{{--        const targetTab = document.querySelector(`.sp-tab[data-tab="${hash}"]`);--}}
{{--        if (targetTab) {--}}
{{--          targetTab.click();--}}
{{--        }--}}
{{--      }--}}

{{--      // Contact type toggle--}}
{{--      const contactTypes = document.querySelectorAll('.sp-contact-type');--}}
{{--      const subjectField = document.getElementById('subjectField');--}}

{{--      if (contactTypes.length > 0) {--}}
{{--        contactTypes.forEach(type => {--}}
{{--          type.addEventListener('click', function() {--}}
{{--            contactTypes.forEach(t => t.classList.remove('active'));--}}
{{--            this.classList.add('active');--}}

{{--            const radio = this.querySelector('input');--}}
{{--            if (radio) {--}}
{{--              radio.checked = true;--}}
{{--              const contactType = radio.value;--}}
{{--              if (subjectField) {--}}
{{--                subjectField.style.display = contactType === 'email' ? 'block' : 'none';--}}
{{--              }--}}
{{--            }--}}
{{--          });--}}
{{--        });--}}
{{--      }--}}
{{--    });--}}
{{--  </script>--}}
{{--@endsection--}}


@php use Carbon\Carbon; @endphp
@extends('layouts/contentNavbarLayout')

@section('title', 'Student Profile - ' . ($student->first_name ?? '') . ' ' . ($student->surname ?? ''))

@section('vendor-style')
  <style>
    :root {
      --pf-primary: #0f9f6e;
      --pf-primary-strong: #0b7f58;
      --pf-primary-soft: #e7f6f0;
      --pf-owing: #c2410c;
      --pf-owing-soft: #fff1e8;
      --pf-paid: #047857;
      --pf-paid-soft: #e9f7f1;
      --pf-credit: #1d4ed8;
      --pf-credit-soft: #eaf0ff;
      --pf-warn: #a16207;
      --pf-warn-soft: #fdf6e3;
      --pf-danger: #b42318;
      --pf-danger-soft: #fdecea;

      --pf-surface: #ffffff;
      --pf-surface-2: #f7f8f7;
      --pf-surface-3: #eff1ef;
      --pf-glass: rgba(255, 255, 255, .66);
      --pf-glass-2: rgba(247, 248, 247, .55);
      --pf-glass-border: rgba(255, 255, 255, .7);
      --pf-glass-shadow: inset 0 1px 0 rgba(255, 255, 255, .6), 0 10px 30px -12px rgba(16, 24, 20, .18);
      --pf-border: #e3e6e3;
      --pf-border-strong: #cfd4cf;

      --pf-text: #1b2420;
      --pf-text-2: #4a5550;
      --pf-text-muted: #78837d;

      --pf-radius: 10px;
      --pf-radius-lg: 14px;
      --pf-ease: cubic-bezier(0.23, 1, 0.32, 1);
    }

    body[data-theme="dark"] {
      --pf-primary: #34c38f;
      --pf-primary-strong: #5fd6a8;
      --pf-primary-soft: rgba(52, 195, 143, .12);
      --pf-owing: #fb923c;
      --pf-owing-soft: rgba(251, 146, 60, .12);
      --pf-paid: #4ade80;
      --pf-paid-soft: rgba(74, 222, 128, .10);
      --pf-credit: #93b4ff;
      --pf-credit-soft: rgba(147, 180, 255, .12);
      --pf-warn: #facc15;
      --pf-warn-soft: rgba(250, 204, 21, .08);
      --pf-danger: #f87171;
      --pf-danger-soft: rgba(248, 113, 113, .12);

      --pf-surface: #1d2321;
      --pf-surface-2: #222a27;
      --pf-surface-3: #29322e;
      --pf-glass: rgba(29, 35, 33, .62);
      --pf-glass-2: rgba(34, 42, 39, .5);
      --pf-glass-border: rgba(255, 255, 255, .08);
      --pf-glass-shadow: inset 0 1px 0 rgba(255, 255, 255, .05), 0 10px 30px -12px rgba(0, 0, 0, .5);
      --pf-border: #303a36;
      --pf-border-strong: #3d4843;

      --pf-text: #e7ece9;
      --pf-text-2: #b6c0bb;
      --pf-text-muted: #8b9690;
    }

    .pf { color: var(--pf-text); }
    .pf .num { font-variant-numeric: tabular-nums; white-space: nowrap; }

    /* Panels. Doubled class so glass.css's shared card fill (html body :is(...)) doesn't win. */
    html body .pf-card.pf-card {
      background: var(--pf-glass);
      border: 1px solid var(--pf-glass-border);
      border-radius: var(--pf-radius-lg);
      box-shadow: var(--pf-glass-shadow);
      -webkit-backdrop-filter: blur(14px) saturate(140%);
      backdrop-filter: blur(14px) saturate(140%);
    }
    .pf-card-head {
      display: flex; align-items: center; justify-content: space-between; gap: 4px 12px; flex-wrap: wrap;
      padding: 14px 18px; border-bottom: 1px solid var(--pf-border);
    }
    .pf-card-head h3 {
      margin: 0; font-size: .9375rem; font-weight: 600; color: var(--pf-text);
      display: flex; align-items: center; gap: 8px;
    }
    .pf-card-head h3 i { color: var(--pf-text-muted); font-size: 1.05rem; }
    .pf-card-head .pf-sub { font-size: .8125rem; color: var(--pf-text-muted); }
    .pf-card-body { padding: 16px 18px; }

    /* Back link */
    .pf-back {
      display: inline-flex; align-items: center; gap: 6px; margin-bottom: 14px;
      font-size: .8125rem; font-weight: 500; color: var(--pf-text-2); text-decoration: none;
    }
    .pf-back:hover { color: var(--pf-primary); }

    /* Identity header */
    .pf-head { padding: 20px; display: flex; gap: 16px; align-items: flex-start; flex-wrap: wrap; }
    .pf-avatar {
      width: 56px; height: 56px; border-radius: 50%; flex-shrink: 0;
      display: grid; place-items: center; font-weight: 600; font-size: 1.125rem; letter-spacing: .02em;
      background: var(--pf-primary-soft); color: var(--pf-primary-strong);
      border: 1px solid var(--pf-glass-border);
    }
    body[data-theme="dark"] .pf-avatar { color: var(--pf-primary); }
    .pf-who { flex: 1 1 260px; min-width: 0; }
    .pf-name-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .pf-name { margin: 0; font-size: 1.375rem; font-weight: 650; line-height: 1.25; color: var(--pf-text); overflow-wrap: anywhere; }
    .pf-meta { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: 6px; font-size: .8125rem; color: var(--pf-text-2); }
    .pf-meta span { display: inline-flex; align-items: center; gap: 5px; }
    .pf-meta i { color: var(--pf-text-muted); }
    .pf-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    .pf-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

    /* Pills */
    .pf-pill {
      display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 999px;
      font-size: .75rem; font-weight: 600; line-height: 1.6; white-space: nowrap;
      background: var(--pf-surface-3); color: var(--pf-text-2);
    }
    .pf-pill::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .8; }
    .pf-pill.plain::before { display: none; }
    .pf-pill.ok { background: var(--pf-paid-soft); color: var(--pf-paid); }
    .pf-pill.owing { background: var(--pf-owing-soft); color: var(--pf-owing); }
    .pf-pill.credit { background: var(--pf-credit-soft); color: var(--pf-credit); }
    .pf-pill.warn { background: var(--pf-warn-soft); color: var(--pf-warn); }
    .pf-pill.danger { background: var(--pf-danger-soft); color: var(--pf-danger); }

    /* Buttons */
    .pf-btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      height: 38px; padding: 0 14px; border-radius: var(--pf-radius);
      font-size: .8125rem; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer;
      border: 1px solid var(--pf-border-strong); background: var(--pf-surface); color: var(--pf-text);
      transition: transform 160ms var(--pf-ease), background-color 160ms ease, border-color 160ms ease, color 160ms ease;
    }
    .pf-btn:hover { border-color: var(--pf-primary); color: var(--pf-primary); }
    .pf-btn:active { transform: scale(.97); }
    .pf-btn:focus-visible { outline: 2px solid var(--pf-primary); outline-offset: 2px; }
    .pf-btn i { font-size: 1rem; }
    .pf-btn-primary { background: var(--pf-primary); border-color: var(--pf-primary); color: #fff; }
    .pf-btn-primary:hover { background: var(--pf-primary-strong); border-color: var(--pf-primary-strong); color: #fff; }
    body[data-theme="dark"] .pf-btn-primary,
    body[data-theme="dark"] .pf-btn-primary:hover { color: #0c1512; }
    .pf-btn-danger { background: var(--pf-danger); border-color: var(--pf-danger); color: #fff; }
    .pf-btn-danger:hover { filter: brightness(.95); color: #fff; border-color: var(--pf-danger); }
    .pf-btn-sm { height: 32px; padding: 0 10px; font-size: .78125rem; }
    .pf-btn-icon { width: 38px; padding: 0; }

    .pf .dropdown-menu {
      background: var(--pf-surface); border: 1px solid var(--pf-border); border-radius: var(--pf-radius);
      box-shadow: 0 12px 32px -12px rgba(0, 0, 0, .25); padding: 6px; min-width: 210px;
    }
    .pf .dropdown-item {
      display: flex; align-items: center; gap: 8px; border-radius: 7px; padding: 8px 10px;
      font-size: .8125rem; color: var(--pf-text);
    }
    .pf .dropdown-item:hover { background: var(--pf-surface-3); color: var(--pf-text); }
    .pf .dropdown-item.danger { color: var(--pf-danger); }
    .pf .dropdown-item.success { color: var(--pf-paid); }
    .pf .dropdown-divider { border-color: var(--pf-border); }

    /* Stats strip */
    .pf-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); margin-top: 14px; overflow: hidden; }
    .pf-stat {
      padding: 14px 18px; border-left: 1px solid var(--pf-border); min-width: 0;
      text-decoration: none; color: inherit; display: block;
    }
    .pf-stat:first-child { border-left: 0; }
    a.pf-stat { transition: background-color 160ms ease; }
    a.pf-stat:hover { background: var(--pf-glass-2); color: inherit; }
    .pf-stat-label { font-size: .75rem; color: var(--pf-text-muted); font-weight: 500; }
    .pf-stat-value { font-size: 1.125rem; font-weight: 650; margin-top: 2px; color: var(--pf-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pf-stat-value.owing { color: var(--pf-owing); }
    .pf-stat-value.credit { color: var(--pf-credit); }
    .pf-stat-value.ok { color: var(--pf-paid); }
    .pf-stat-note { font-size: .75rem; color: var(--pf-text-muted); margin-top: 1px; }

    /* Tabs */
    .pf-tabs {
      display: flex; gap: 2px; margin: 18px 0 14px; padding: 4px; overflow-x: auto; scrollbar-width: none;
    }
    .pf-tabs::-webkit-scrollbar { display: none; }
    .pf-tab {
      flex-shrink: 0; display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px;
      border: 0; border-radius: 8px; background: transparent; color: var(--pf-text-2);
      font-size: .8125rem; font-weight: 600; cursor: pointer;
      transition: background-color 160ms ease, color 160ms ease;
    }
    .pf-tab:hover { color: var(--pf-text); background: var(--pf-glass-2); }
    .pf-tab.active { background: var(--pf-surface); color: var(--pf-primary); box-shadow: 0 1px 2px rgba(16, 24, 20, .08); }
    body[data-theme="dark"] .pf-tab.active { background: var(--pf-surface-3); }
    .pf-tab:focus-visible { outline: 2px solid var(--pf-primary); outline-offset: 1px; }
    .pf-tab .pf-count {
      min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px; font-size: .6875rem;
      display: inline-grid; place-items: center; background: var(--pf-owing-soft); color: var(--pf-owing);
    }
    .pf-panel { display: none; }
    .pf-panel.active { display: block; }

    /* Grids */
    .pf-grid { display: grid; gap: 14px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .pf-grid-3 { display: grid; gap: 14px; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); align-items: start; }

    /* Key/value lists */
    .pf-dl { margin: 0; display: grid; grid-template-columns: minmax(110px, 40%) 1fr; }
    .pf-dl dt, .pf-dl dd { padding: 9px 0; border-bottom: 1px solid var(--pf-border); margin: 0; font-size: .8125rem; }
    .pf-dl dt { color: var(--pf-text-muted); font-weight: 500; }
    .pf-dl dd { color: var(--pf-text); font-weight: 500; text-align: right; overflow-wrap: anywhere; }
    .pf-dl dt:nth-last-child(2), .pf-dl dd:last-child { border-bottom: 0; }
    .pf-dl .muted { color: var(--pf-text-muted); font-weight: 400; }
    .pf-dl a { color: var(--pf-primary); text-decoration: none; }
    .pf-sm-warn { margin: 0 0 12px; padding: 10px 12px; border-radius: 10px; background: var(--pf-warn-soft); font-size: .8125rem; color: var(--pf-text); }
    .pf-sm-warn strong { display: flex; align-items: center; gap: 6px; margin-bottom: 4px; }
    .pf-sm-warn strong i { color: var(--pf-warn); }
    .pf-sm-warn ul { margin: 0; padding-left: 18px; }

    /* Fees */
    .pf-balance { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); }
    .pf-balance-main { padding: 20px; border-right: 1px solid var(--pf-border); }
    .pf-balance-label { font-size: .8125rem; color: var(--pf-text-muted); font-weight: 500; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .pf-balance-amount { font-size: 2rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.15; margin-top: 6px; }
    .pf-balance-amount small { font-size: .875rem; font-weight: 600; color: var(--pf-text-muted); margin-right: 4px; }
    .pf-balance-amount.owing { color: var(--pf-owing); }
    .pf-balance-amount.credit { color: var(--pf-credit); }
    .pf-balance-amount.ok { color: var(--pf-paid); }
    .pf-balance-hint { font-size: .8125rem; color: var(--pf-text-2); margin-top: 6px; }
    .pf-progress { margin-top: 16px; }
    .pf-progress-track { height: 8px; border-radius: 4px; background: var(--pf-surface-3); overflow: hidden; }
    .pf-progress-fill { height: 100%; border-radius: 4px; background: var(--pf-primary); }
    .pf-progress-meta { display: flex; justify-content: space-between; font-size: .75rem; color: var(--pf-text-muted); margin-top: 6px; }
    .pf-balance-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 18px; }
    .pf-breakdown { padding: 8px 20px; }
    .pf-breakdown .row-line {
      display: flex; justify-content: space-between; gap: 12px; padding: 10px 0;
      border-bottom: 1px solid var(--pf-border); font-size: .875rem;
    }
    .pf-breakdown .row-line:last-child { border-bottom: 0; }
    .pf-breakdown .row-line span:first-child { color: var(--pf-text-2); }
    .pf-breakdown .row-line .num { font-weight: 600; }
    .pf-breakdown .row-line.total { font-weight: 650; }
    .pf-breakdown .row-line.total span:first-child { color: var(--pf-text); }
    .pf-breakdown .row-line.paid .num { color: var(--pf-paid); }
    .pf-breakdown .row-line.sum { border-top: 1px solid var(--pf-border-strong); border-bottom: 0; margin-top: -1px; }

    .pf-table { width: 100%; border-collapse: collapse; font-size: .8125rem; }
    .pf-table th {
      text-align: left; font-weight: 600; font-size: .75rem; color: var(--pf-text-muted);
      padding: 10px 18px; border-bottom: 1px solid var(--pf-border); background: var(--pf-glass-2); white-space: nowrap;
    }
    .pf-table td { padding: 11px 18px; border-bottom: 1px solid var(--pf-border); color: var(--pf-text); vertical-align: middle; }
    .pf-table tr:last-child td { border-bottom: 0; }
    .pf-table .r { text-align: right; }
    .pf-table tr.current td { background: var(--pf-primary-soft); }
    .pf-table .term-name { font-weight: 600; }
    .pf-table .owing { color: var(--pf-owing); font-weight: 600; }
    .pf-table .credit { color: var(--pf-credit); font-weight: 600; }
    .pf-table .zero { color: var(--pf-text-muted); }
    .pf-scroll { overflow-x: auto; }

    .pf-receipts { list-style: none; margin: 0; padding: 0; }
    .pf-receipt { display: flex; align-items: center; gap: 12px; padding: 11px 18px; border-bottom: 1px solid var(--pf-border); }
    .pf-receipt:last-child { border-bottom: 0; }
    .pf-receipt-icon {
      width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0; display: grid; place-items: center;
      background: var(--pf-paid-soft); color: var(--pf-paid); font-size: 1.05rem;
    }
    .pf-receipt-body { flex: 1; min-width: 0; }
    .pf-receipt-title { font-size: .8125rem; font-weight: 600; color: var(--pf-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pf-receipt-meta { font-size: .75rem; color: var(--pf-text-muted); }
    .pf-receipt-amount { font-size: .875rem; font-weight: 650; color: var(--pf-paid); }

    /* Attendance */
    .pf-att { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .pf-att-cell { padding: 14px; border-radius: var(--pf-radius); background: var(--pf-glass-2); border: 1px solid var(--pf-border); }
    .pf-att-cell .v { font-size: 1.5rem; font-weight: 700; }
    .pf-att-cell .l { font-size: .75rem; color: var(--pf-text-muted); font-weight: 500; }
    .pf-att-cell.present .v { color: var(--pf-paid); }
    .pf-att-cell.absent .v { color: var(--pf-danger); }
    .pf-att-cell.late .v { color: var(--pf-warn); }
    .pf-att-cell.excused .v { color: var(--pf-credit); }

    /* Alerts, lists */
    .pf-alert {
      display: flex; gap: 10px; padding: 12px 14px; border-radius: var(--pf-radius); margin-bottom: 14px;
      background: var(--pf-danger-soft); color: var(--pf-danger); font-size: .8125rem;
    }
    .pf-alert i { font-size: 1.1rem; }
    .pf-alert strong { display: block; }
    .pf-alert p { margin: 2px 0 0; color: var(--pf-text); }

    .pf-item { padding: 14px 18px; border-bottom: 1px solid var(--pf-border); }
    .pf-item:last-child { border-bottom: 0; }
    .pf-item-head { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; flex-wrap: wrap; }
    .pf-item-title { font-size: .875rem; font-weight: 600; color: var(--pf-text); }
    .pf-item-meta { font-size: .75rem; color: var(--pf-text-muted); margin-top: 2px; }
    .pf-item-text { font-size: .8125rem; color: var(--pf-text-2); margin: 8px 0 0; overflow-wrap: anywhere; }
    .pf-item-actions { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
    .pf-mini-progress { display: flex; align-items: center; gap: 10px; margin-top: 10px; font-size: .75rem; color: var(--pf-text-muted); }
    .pf-mini-progress .pf-progress-track { flex: 1; height: 6px; }

    .pf-msg { display: flex; gap: 12px; }
    .pf-msg-icon {
      width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0; display: grid; place-items: center;
      background: var(--pf-primary-soft); color: var(--pf-primary);
    }
    .pf-msg-icon.email { background: var(--pf-credit-soft); color: var(--pf-credit); }
    .pf-msg-icon.call { background: var(--pf-warn-soft); color: var(--pf-warn); }

    /* Empty states */
    .pf-empty { text-align: center; padding: 36px 18px; }
    .pf-empty-icon {
      width: 48px; height: 48px; border-radius: 12px; margin: 0 auto 12px; display: grid; place-items: center;
      background: var(--pf-surface-3); color: var(--pf-text-muted); font-size: 1.4rem;
    }
    .pf-empty h4 { font-size: .9375rem; font-weight: 600; margin: 0; color: var(--pf-text); }
    .pf-empty p { font-size: .8125rem; color: var(--pf-text-muted); margin: 4px auto 0; max-width: 360px; }
    .pf-empty .sp-button { margin-top: 14px; }

    /* Modals */
    html body .pf-modal.pf-modal .modal-content {
      background: var(--pf-surface); color: var(--pf-text); border: 1px solid var(--pf-border);
      border-radius: var(--pf-radius-lg); box-shadow: 0 24px 60px -20px rgba(0, 0, 0, .35);
    }
    .pf-modal .modal-header, .pf-modal .modal-footer { border-color: var(--pf-border); padding: 14px 18px; }
    .pf-modal .modal-body { padding: 18px; }
    .pf-modal .modal-title { font-size: 1rem; font-weight: 650; display: flex; align-items: center; gap: 8px; color: var(--pf-text); }
    .pf-modal .modal-footer { gap: 8px; }
    .pf-modal .modal-footer > * { margin: 0; }
    body[data-theme="dark"] .pf-modal .btn-close { filter: invert(1) grayscale(1); }
    /* glass.css keeps page modals light frost in dark theme; this one has dark styles, so opt out */
    html body[data-theme="dark"] .pf-modal.modal { --glass-pop: var(--pf-surface); --glass-pop-tint: var(--pf-surface-2); --glass-border: var(--pf-border); }
    .pf-field { margin-bottom: 14px; }
    .pf-label { display: block; font-size: .8125rem; font-weight: 600; color: var(--pf-text-2); margin-bottom: 6px; }
    .pf-label .req { color: var(--pf-danger); }
    .pf-input {
      width: 100%; min-height: 38px; padding: 8px 12px; border-radius: var(--pf-radius);
      border: 1px solid var(--pf-border-strong); background: var(--pf-surface); color: var(--pf-text); font-size: .875rem;
      transition: border-color 160ms ease, box-shadow 160ms ease;
    }
    .pf-input:focus { outline: 0; border-color: var(--pf-primary); box-shadow: 0 0 0 3px var(--pf-primary-soft); }
    body[data-theme="dark"] .pf-input { color-scheme: dark; }
    textarea.pf-input { resize: vertical; }
    .pf-seg { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .pf-seg label {
      display: flex; align-items: center; justify-content: center; gap: 6px; height: 40px; margin: 0;
      border: 1px solid var(--pf-border-strong); border-radius: var(--pf-radius); cursor: pointer;
      font-size: .8125rem; font-weight: 600; color: var(--pf-text-2);
      transition: transform 160ms var(--pf-ease), border-color 160ms ease, background-color 160ms ease;
    }
    .pf-seg label:active { transform: scale(.97); }
    .pf-seg input { position: absolute; opacity: 0; pointer-events: none; }
    .pf-seg label:has(input:checked) { border-color: var(--pf-primary); background: var(--pf-primary-soft); color: var(--pf-primary); }
    .pf-seg label:has(input:focus-visible) { outline: 2px solid var(--pf-primary); outline-offset: 2px; }
    .pf-recipient { padding: 10px 12px; border-radius: var(--pf-radius); background: var(--pf-surface-2); font-size: .8125rem; }
    .pf-recipient span { color: var(--pf-text-muted); }

    @media (max-width: 1199.98px) {
      .pf-stats { grid-template-columns: repeat(6, minmax(0, 1fr)); }
      .pf-stat { grid-column: span 2; }
      .pf-stat:nth-child(n+4) { grid-column: span 3; }
      .pf-stat:nth-child(4) { border-left: 0; }
      .pf-stat:nth-child(n+4) { border-top: 1px solid var(--pf-border); }
      .pf-grid-3 { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 767.98px) {
      .pf-head { padding: 16px; }
      .pf-actions { width: 100%; }
      .pf-actions .sp-button:not(.pf-btn-icon) { flex: 1; }
      .pf-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      /* Money tile gets the full row, the rest pair up: 1 / 2·3 / 4·5 */
      .pf-stat, .pf-stat:nth-child(n+4) { grid-column: auto; border-left: 0; border-top: 1px solid var(--pf-border); }
      .pf-stat:first-child { grid-column: 1 / -1; border-top: 0; }
      .pf-stat:nth-child(odd):not(:first-child) { border-left: 1px solid var(--pf-border); }
      .pf-grid { grid-template-columns: minmax(0, 1fr); }
      .pf-balance { grid-template-columns: 1fr; }
      .pf-balance-main { border-right: 0; border-bottom: 1px solid var(--pf-border); }
      .pf-balance-amount { font-size: 1.625rem; }
      .pf-att { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .pf-table th, .pf-table td { padding-left: 14px; padding-right: 14px; }
    }
    @media (prefers-reduced-motion: reduce) {
      .pf-btn, .pf-seg label { transition: none; }
      .pf-btn:active, .pf-seg label:active { transform: none; }
    }
    @media print {
      .pf-actions, .pf-tabs, .pf-back, .pf-balance-actions { display: none !important; }
      .pf-panel { display: block !important; margin-bottom: 16px; }
      .pf-card { backdrop-filter: none; box-shadow: none; border-color: #ddd; }
    }
    /* Kit bridge: --pf-* follow the --tk-* tokens inside the SP kit. */
    .sp-page.pf, .sp-dialog, body[data-theme="dark"] .sp-page.pf, body[data-theme="dark"] .sp-dialog {
      --pf-border: var(--tk-border);
      --pf-border-strong: var(--tk-border-strong);
      --pf-surface-2: var(--tk-surface-2);
      --pf-surface-3: var(--tk-surface-2);
      --pf-text: var(--tk-ink);
      --pf-text-2: var(--tk-ink-2);
      --pf-text-muted: var(--tk-ink-3);
      --pf-radius: var(--tk-radius);
      --pf-danger: var(--tk-bad);
      --pf-danger-soft: var(--tk-bad-soft);
      --pf-paid: var(--tk-ok);
      --pf-paid-soft: var(--tk-ok-soft);
      --pf-primary: var(--tk-primary);
      --pf-primary-soft: var(--tk-primary-soft);
      --pf-primary-strong: var(--tk-primary-strong);
      --pf-surface: var(--tk-surface);
      --pf-warn: var(--tk-warn);
      --pf-warn-soft: var(--tk-warn-soft);
    }
    .sp-button.pf-btn-icon { width: 38px; padding: 0; }
    .pf-balance-aid { margin-top: 8px; font-size: .8125rem; color: var(--pf-paid); display: flex; gap: 6px; align-items: baseline; flex-wrap: wrap; }
    .pf-balance-aid.warn { color: var(--pf-warn); }
    .pf-aid-list { display: flex; flex-direction: column; padding: 4px 18px 8px; }
    .pf-aid-row { display: flex; flex-wrap: wrap; gap: 12px 24px; justify-content: space-between; padding: 12px 0; border-top: 1px solid var(--pf-border); }
    .pf-aid-row:first-child { border-top: 0; }
    .pf-aid-main { min-width: 0; flex: 1 1 280px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .pf-aid-name { font-weight: 600; color: var(--pf-text); overflow-wrap: anywhere; }
    .pf-aid-note { flex-basis: 100%; font-size: .8125rem; color: var(--pf-text-muted); }
    .pf-aid-nums { display: flex; gap: 20px; flex-wrap: wrap; }
    .pf-aid-nums span { display: block; font-size: .75rem; color: var(--pf-text-muted); }
    .pf-aid-nums strong { font-size: .9375rem; color: var(--pf-text); }
  </style>
@endsection

@section('content')
  @php
    $student = $student ?? null;
    $interventions = $interventions ?? collect([]);
    $contactHistory = $contactHistory ?? collect([]);
    $attendanceStats = $attendanceStats ?? [];
    $feesData = $feesData ?? [];

    $ugx = fn ($v) => number_format(abs((float) $v));
    $cur = $feesData['current'] ?? null;
    $feeTerms = $feesData['terms'] ?? collect();
    $receipts = $feesData['payments'] ?? collect();

    // Fee state for the current term: owing, credit or settled
    $due = $cur['due'] ?? max(0, (float) ($feesData['balance_raw'] ?? 0));
    $credit = $cur['credit'] ?? max(0, -(float) ($feesData['balance_raw'] ?? 0));
    $feeState = $due > 0 ? 'owing' : ($credit > 0 ? 'credit' : 'ok');

    $activeInterventions = $interventions->whereIn('status', ['planned', 'in_progress', 'active'])->count();
    $initials = strtoupper(mb_substr($student->first_name ?? '', 0, 1) . mb_substr($student->surname ?? '', 0, 1));
    $fullName = trim(preg_replace('/\s+/', ' ', ($student->first_name ?? '') . ' ' . ($student->other_names ?? '') . ' ' . ($student->surname ?? '')));
    $age = null;
    if (!empty($student?->date_of_birth)) {
      try { $age = Carbon::parse($student->date_of_birth)->age; } catch (\Throwable $e) { $age = null; }
    }
    $phone = $student->parent_guardian_contact ?? null;
  @endphp

  <div class="container-xxl flex-grow-1 container-p-y sp-page pf">
    @if($student)
      <a href="{{ route('students.index') }}" class="pf-back"><i class="bx bx-arrow-back"></i> Students</a>

      {{-- Identity --}}
      <section class="pf-card pf-head" aria-label="Student">
        <div class="pf-avatar" aria-hidden="true">{{ $initials ?: '?' }}</div>

        <div class="pf-who">
          <div class="pf-name-row">
            <h1 class="pf-name">{{ $fullName }}</h1>
            @if($student->deactivated)
              <span class="pf-pill danger">Inactive</span>
            @else
              <span class="pf-pill ok">Active</span>
            @endif
          </div>
          <div class="pf-meta">
            <span><i class="bx bx-id-card"></i><span class="num">{{ $student->student_code ?? 'No code' }}</span></span>
            <span><i class="bx bx-building-house"></i>{{ $student->class->name_level ?? 'No class' }}</span>
            @if($student->gender)<span><i class="bx bx-user"></i>{{ ucfirst($student->gender) }}</span>@endif
            @if($age !== null)<span><i class="bx bx-cake"></i>{{ $age }} yrs</span>@endif
          </div>
          <div class="pf-tags">
            @if($student->section)<span class="pf-pill plain">{{ $student->section }}</span>@endif
            @if(($student->new_continuing ?? '') === 'New')<span class="pf-pill credit">New student</span>@endif
            @if($student->student_type && $student->student_type !== 'Default')<span class="pf-pill plain">{{ $student->student_type }}</span>@endif
          </div>
        </div>

        <div class="pf-actions">
          <a href="{{ route('students.statements', $student->id) }}" class="sp-button sp-go">
            <i class="bx bx-receipt"></i> Statement
          </a>
          <button type="button" class="sp-button sp-quiet" data-bs-toggle="modal" data-bs-target="#contactModal">
            <i class="bx bx-message-rounded"></i> Contact
          </button>
          <a href="{{ route('students.edit', $student->id) }}" class="sp-button sp-quiet"><i class="bx bx-edit-alt"></i> Edit</a>
          <div class="dropdown">
            <button type="button" class="sp-button sp-quiet pf-btn-icon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions">
              <i class="bx bx-dots-vertical-rounded"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#interventionModal"><i class="bx bx-support"></i> Create intervention</button></li>
              @can('promote students')
                @if(($streamOptions ?? collect())->isNotEmpty())
                  <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#streamMoveModal"><i class="bx bx-git-branch"></i> Move to another stream</button></li>
                @endif
              @endcan
              <li><button type="button" class="dropdown-item" onclick="window.print()"><i class="bx bx-printer"></i> Print profile</button></li>
              <li><hr class="dropdown-divider"></li>
              @if($student->deactivated)
                <li><button type="button" class="dropdown-item success" data-bs-toggle="modal" data-bs-target="#reactivateModal"><i class="bx bx-user-check"></i> Reactivate student</button></li>
              @else
                <li><button type="button" class="dropdown-item danger" data-bs-toggle="modal" data-bs-target="#deactivateModal"><i class="bx bx-user-x"></i> Deactivate student</button></li>
              @endif
            </ul>
          </div>
        </div>
      </section>

      {{-- At a glance --}}
      <section class="pf-card pf-stats" aria-label="At a glance">
        <a href="#fees" class="pf-stat" data-goto="fees">
          <div class="pf-stat-label">{{ $feeState === 'credit' ? 'Credit on account' : 'Fees balance' }}</div>
          <div class="pf-stat-value num {{ $feeState }}">UGX {{ $ugx($feeState === 'credit' ? $credit : $due) }}</div>
          <div class="pf-stat-note">{{ $cur ? ($cur['term']->type ?? 'Current term') : 'No current term' }}</div>
        </a>
        <a href="#attendance" class="pf-stat" data-goto="attendance">
          <div class="pf-stat-label">Attendance</div>
          <div class="pf-stat-value num">{{ isset($attendanceStats['rate']) ? $attendanceStats['rate'] . '%' : '—' }}</div>
          <div class="pf-stat-note">This term</div>
        </a>
        <div class="pf-stat">
          <div class="pf-stat-label">Study term</div>
          <div class="pf-stat-value">{{ $student->current_study_term ?? '—' }}</div>
          <div class="pf-stat-note">{{ $student->new_continuing ?? '' }}</div>
        </div>
        <a href="#interventions" class="pf-stat" data-goto="interventions">
          <div class="pf-stat-label">Active interventions</div>
          <div class="pf-stat-value num">{{ $activeInterventions }}</div>
          <div class="pf-stat-note">{{ $interventions->count() }} in total</div>
        </a>
        <a href="#contact" class="pf-stat" data-goto="contact">
          <div class="pf-stat-label">Messages sent</div>
          <div class="pf-stat-value num">{{ $contactHistory->count() }}</div>
          <div class="pf-stat-note">To guardian</div>
        </a>
      </section>

      {{-- Tabs --}}
      @php
        $tabs = [
          'overview' => ['bx-user', 'Overview'],
          'fees' => ['bx-wallet', 'Fees'],
          'attendance' => ['bx-calendar-check', 'Attendance'],
          'academics' => ['bx-book-open', 'Academics'],
          'subjects' => ['bx-book-bookmark', 'Subjects'],
          'medical' => ['bx-plus-medical', 'Medical'],
          'interventions' => ['bx-support', 'Interventions'],
          'contact' => ['bx-message-rounded', 'Messages'],
        ];
      @endphp
      <nav class="pf-card pf-tabs" role="tablist" aria-label="Profile sections">
        @foreach($tabs as $key => [$icon, $label])
          <button type="button" class="pf-tab {{ $loop->first ? 'active' : '' }}" role="tab" id="tabbtn-{{ $key }}"
                  data-tab="{{ $key }}" aria-controls="tab-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
            <i class="bx {{ $icon }}"></i> {{ $label }}
            @if($key === 'interventions' && $activeInterventions > 0)
              <span class="pf-count">{{ $activeInterventions }}</span>
            @endif
          </button>
        @endforeach
      </nav>

      {{-- Overview --}}
      <div class="pf-panel active" id="tab-overview" role="tabpanel" aria-labelledby="tabbtn-overview">
        <div class="pf-grid">
          <section class="pf-card">
            <div class="pf-card-head"><h3><i class="bx bx-user"></i> Personal</h3></div>
            <div class="pf-card-body">
              <dl class="pf-dl">
                <dt>Full name</dt><dd>{{ $fullName }}</dd>
                <dt>Date of birth</dt>
                <dd>
                  @if($student->date_of_birth)
                    {{ Carbon::parse($student->date_of_birth)->format('j M Y') }}
                  @else <span class="muted">Not recorded</span> @endif
                </dd>
                <dt>Gender</dt><dd>{{ $student->gender ? ucfirst($student->gender) : '' }}@unless($student->gender)<span class="muted">Not recorded</span>@endunless</dd>
                <dt>Nationality</dt><dd>{{ $student->nationality }}@unless($student->nationality)<span class="muted">Not recorded</span>@endunless</dd>
                <dt>Religion</dt><dd>{{ $student->religion }}@unless($student->religion)<span class="muted">Not recorded</span>@endunless</dd>
                <dt>District</dt><dd>{{ $student->district }}@unless($student->district)<span class="muted">Not recorded</span>@endunless</dd>
              </dl>
            </div>
          </section>

          <section class="pf-card">
            <div class="pf-card-head"><h3><i class="bx bx-book-reader"></i> Academic</h3></div>
            <div class="pf-card-body">
              <dl class="pf-dl">
                <dt>Student code</dt><dd class="num">{{ $student->student_code }}@unless($student->student_code)<span class="muted">None</span>@endunless</dd>
                <dt>Class</dt><dd>{{ $student->class->name ?? '' }}@unless($student->class)<span class="muted">Unassigned</span>@endunless</dd>
                <dt>Section</dt><dd>{{ $student->section }}@unless($student->section)<span class="muted">Not set</span>@endunless</dd>
                <dt>Student type</dt><dd>{{ $student->student_type ?? 'Default' }}</dd>
                <dt>New / continuing</dt><dd>{{ $student->new_continuing }}@unless($student->new_continuing)<span class="muted">Not set</span>@endunless</dd>
                <dt>Study term</dt><dd>{{ $student->current_study_term }}@unless($student->current_study_term)<span class="muted">Not set</span>@endunless</dd>
              </dl>
            </div>
          </section>

          <section class="pf-card">
            <div class="pf-card-head"><h3><i class="bx bx-id-card"></i> Identification</h3></div>
            <div class="pf-card-body">
              <dl class="pf-dl">
                <dt>LIN</dt><dd class="num">{{ $student->lin }}@unless($student->lin)<span class="muted">Not recorded</span>@endunless</dd>
                <dt>NIN</dt><dd class="num">{{ $student->nin }}@unless($student->nin)<span class="muted">Not recorded</span>@endunless</dd>
                <dt>House</dt><dd>{{ $student->house }}@unless($student->house)<span class="muted">Not assigned</span>@endunless</dd>
              </dl>
            </div>
          </section>

          <section class="pf-card">
            <div class="pf-card-head"><h3><i class="bx bx-group"></i> Parent / guardian</h3></div>
            <div class="pf-card-body">
              <dl class="pf-dl">
                <dt>Name</dt><dd>{{ $student->parent_guardian }}@unless($student->parent_guardian)<span class="muted">Not recorded</span>@endunless</dd>
                <dt>Phone</dt>
                <dd class="num">
                  @if($phone)<a href="tel:{{ $phone }}">{{ $phone }}</a>@else<span class="muted">Not recorded</span>@endif
                </dd>
              </dl>
              @if($phone)
                <div class="pf-item-actions">
                  <a href="tel:{{ $phone }}" class="sp-button sp-quiet sp-sm"><i class="bx bx-phone"></i> Call</a>
                  <a href="sms:{{ $phone }}" class="sp-button sp-quiet sp-sm"><i class="bx bx-message"></i> SMS</a>
                  <button type="button" class="sp-button sp-quiet sp-sm" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="bx bx-send"></i> Log a message</button>
                </div>
              @endif
            </div>
          </section>
        </div>

        @if(($streamMoves ?? collect())->isNotEmpty())
          <section class="pf-card" id="streamMoves" style="margin-top: 14px;">
            <div class="pf-card-head">
              <h3><i class="bx bx-git-branch"></i> Stream moves</h3>
              <span class="pf-sub">Fees and past results are not affected by a stream move.</span>
            </div>
            <div style="overflow-x:auto">
              <table class="pf-table">
                <thead><tr><th>Date</th><th>Move</th><th>Reason</th><th>By</th><th class="r"><span class="visually-hidden">Action</span></th></tr></thead>
                <tbody>
                  @foreach($streamMoves as $mv)
                    <tr @if($mv->undone_at) style="opacity:.65" @endif>
                      <td style="white-space:nowrap">{{ $mv->created_at?->format('j M Y') }}</td>
                      <td><strong>{{ $mv->fromClass->display_name ?? 'Unknown' }}</strong> → <strong>{{ $mv->toClass->display_name ?? 'Unknown' }}</strong></td>
                      <td>{{ $mv->reason_label }}@if($mv->note)<br><small style="color:var(--pf-text-muted)">{{ $mv->note }}</small>@endif</td>
                      <td>{{ $mv->mover->name ?? 'Unknown' }}</td>
                      <td class="r" style="white-space:nowrap">
                        @if($mv->undone_at)
                          <span class="pf-pill plain" title="Undone {{ $mv->undone_at->format('j M Y') }}{{ $mv->undoer ? ' by ' . $mv->undoer->name : '' }}">Undone</span>
                        @elseif($streamUndo && $streamUndo->id === $mv->id)
                          @can('promote students')
                            <button type="button" class="sp-button sp-quiet sp-sm" data-bs-toggle="modal" data-bs-target="#streamUndoModal"><i class="bx bx-undo"></i> Undo</button>
                          @endcan
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </section>
        @endif
      </div>

      {{-- Fees --}}
      <div class="pf-panel" id="tab-fees" role="tabpanel" aria-labelledby="tabbtn-fees">
        <section class="pf-card pf-balance" aria-label="Current term fees">
          <div class="pf-balance-main">
            <div class="pf-balance-label">
              {{ $feeState === 'credit' ? 'Credit on account' : ($feeState === 'owing' ? 'Balance due' : 'Balance') }}
              @if($cur)
                <span class="pf-pill plain">{{ $cur['term']->type }} {{ $cur['term']->academic_year }}</span>
              @endif
            </div>
            <div class="pf-balance-amount num {{ $feeState }}">
              <small>UGX</small>{{ $ugx($feeState === 'credit' ? $credit : $due) }}
            </div>
            <div class="pf-balance-hint">
              @if($feeState === 'owing')
                Still to pay for this term.
              @elseif($feeState === 'credit')
                Paid beyond this term's fees. It will be used against next term.
              @else
                Fully paid for this term.
              @endif
            </div>
            @php
              $aidOff = isset($aidAwards) ? (float) $aidAwards->sum('this_term') : 0;
              $aidWaiting = isset($aidAwards) ? (float) $aidAwards->filter(fn ($a) => ($a['preview']['state'] ?? '') === 'ready')->sum(fn ($a) => (float) ($a['preview']['amount'] ?? 0)) : 0;
            @endphp
            @if($aidOff > 0)
              <div class="pf-balance-aid"><i class="bx bx-award" aria-hidden="true"></i> Includes UGX {{ $ugx($aidOff) }} financial aid this term.</div>
            @endif
            @if($aidWaiting > 0 && $feeState === 'owing')
              <div class="pf-balance-aid warn"><i class="bx bx-time-five" aria-hidden="true"></i> UGX {{ $ugx($aidWaiting) }} aid not applied yet. Due after aid: <strong class="num">UGX {{ $ugx(max(0, $due - $aidWaiting)) }}</strong></div>
            @endif

            @if($cur && $cur['expected'] > 0)
              <div class="pf-progress">
                <div class="pf-progress-track" role="progressbar" aria-label="Share of term fees paid"
                     aria-valuenow="{{ $cur['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                  <div class="pf-progress-fill" style="width: {{ $cur['progress'] }}%"></div>
                </div>
                <div class="pf-progress-meta">
                  <span>{{ $cur['progress'] }}% paid</span>
                  <span class="num">UGX {{ $ugx($cur['paid']) }} of {{ $ugx($cur['expected']) }}</span>
                </div>
              </div>
            @endif

            <div class="pf-balance-actions">
              <a href="{{ route('students.statements', $student->id) }}" class="sp-button sp-go"><i class="bx bx-receipt"></i> Full statement</a>
              <a href="{{ route('students.statements.print', $student->id) }}" target="_blank" rel="noopener" class="sp-button sp-quiet"><i class="bx bx-printer"></i> Print</a>
              <a href="{{ route('students.statements.download', $student->id) }}" class="sp-button sp-quiet"><i class="bx bx-download"></i> PDF</a>
            </div>
          </div>

          <div class="pf-breakdown">
            @if($cur)
              <div class="row-line"><span>This term's fees</span><span class="num">{{ $ugx($cur['term_fees']) }}</span></div>
              <div class="row-line">
                <span>Brought forward</span>
                <span class="num">{{ $cur['carried'] > 0 ? $ugx($cur['carried']) : '—' }}</span>
              </div>
              <div class="row-line total sum"><span>Total for the term</span><span class="num">{{ $ugx($cur['expected']) }}</span></div>
              <div class="row-line paid"><span>Paid so far</span><span class="num">{{ $cur['paid'] > 0 ? '− ' . $ugx($cur['paid']) : '—' }}</span></div>
              <div class="row-line total sum">
                <span>{{ $feeState === 'credit' ? 'Credit carried to next term' : 'Balance due' }}</span>
                <span class="num" style="color: var(--pf-{{ $feeState === 'ok' ? 'paid' : $feeState }})">
                  {{ $ugx($feeState === 'credit' ? $credit : $due) }}
                </span>
              </div>
            @else
              <div class="pf-empty">
                <div class="pf-empty-icon"><i class="bx bx-calendar-x"></i></div>
                <h4>No current term</h4>
                <p>Set a current term to see this term's fees. The balance shown comes from the student's account.</p>
              </div>
            @endif
          </div>
        </section>

        @if(isset($aidAwards) && $aidAwards->count())
        <section class="pf-card pf-aid" aria-label="Financial aid" style="margin-top: 14px;">
          <div class="pf-card-head">
            <h3><i class="bx bx-award"></i> Financial aid</h3>
            <span class="pf-sub num">UGX {{ $ugx($aidAwards->sum('this_term')) }} off this term</span>
          </div>
          <div class="pf-aid-list">
            @foreach($aidAwards as $aid)
              <div class="pf-aid-row">
                <div class="pf-aid-main">
                  <a href="{{ route('financial-aid.awards.show', $aid['id']) }}" class="pf-aid-name">{{ $aid['name'] }}</a>
                  <span class="pf-pill plain">{{ $aid['type'] }}</span>
                  <span class="pf-pill {{ $aid['status'] === 'active' ? 'ok' : 'warn' }}">{{ $aid['status_label'] }}</span>
                  <div class="pf-aid-note">{{ $aid['coverage'] }} · {{ $aid['preview']['message'] }}</div>
                </div>
                <div class="pf-aid-nums">
                  <div><span>This term</span><strong class="num">{{ $aid['this_term'] > 0 ? $ugx($aid['this_term']) : '—' }}</strong></div>
                  <div><span>Applied in all</span><strong class="num">{{ $aid['applied'] > 0 ? $ugx($aid['applied']) : '—' }}</strong></div>
                  <div><span>Remaining</span><strong class="num">{{ $aid['capped'] ? $ugx($aid['remaining']) : 'No cap' }}</strong></div>
                </div>
              </div>
            @endforeach
          </div>
        </section>
        @endif

        <div class="pf-grid-3" style="margin-top: 14px;">
          <section class="pf-card">
            <div class="pf-card-head">
              <h3><i class="bx bx-history"></i> By term</h3>
              @if($feeTerms->count())
                <span class="pf-sub num">UGX {{ $ugx($feesData['lifetime_paid'] ?? 0) }} paid in all</span>
              @endif
            </div>
            @if($feeTerms->count())
              <div class="pf-scroll">
                <table class="pf-table">
                  <thead>
                    <tr><th>Term</th><th class="r">Expected</th><th class="r">Paid</th><th class="r">Balance</th></tr>
                  </thead>
                  <tbody>
                    @foreach($feeTerms as $t)
                      <tr class="{{ $t['is_current'] ? 'current' : '' }}">
                        <td>
                          <span class="term-name">{{ $t['name'] }}</span>
                          @if($t['is_current'])<span class="pf-pill ok" style="margin-left:6px">Current</span>@endif
                        </td>
                        <td class="r num">{{ $ugx($t['expected']) }}</td>
                        <td class="r num">{{ $t['paid'] > 0 ? $ugx($t['paid']) : '—' }}</td>
                        <td class="r num">
                          @if($t['due'] > 0 && !$t['is_current'])
                            <span class="zero" title="This balance was brought forward into the next term's total">{{ $ugx($t['due']) }} <i class="bx bx-right-arrow-alt"></i> carried</span>
                          @elseif($t['due'] > 0)
                            <span class="owing">{{ $ugx($t['due']) }}</span>
                          @elseif($t['excess'] > 0)
                            <span class="credit">{{ $ugx($t['excess']) }} cr</span>
                          @else
                            <span class="zero">Cleared</span>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <div class="pf-empty">
                <div class="pf-empty-icon"><i class="bx bx-wallet"></i></div>
                <h4>No fee records yet</h4>
                <p>Term fees appear here once a fee structure applies to this student's class.</p>
              </div>
            @endif
          </section>

          <section class="pf-card">
            <div class="pf-card-head">
              <h3><i class="bx bx-money"></i> Recent payments</h3>
              @if($receipts->count())
                <a href="{{ route('students.statements', $student->id) }}" class="pf-sub" style="color: var(--pf-primary); text-decoration: none;">All entries</a>
              @endif
            </div>
            @if($receipts->count())
              <ul class="pf-receipts">
                @foreach($receipts as $r)
                  <li class="pf-receipt">
                    <div class="pf-receipt-icon"><i class="bx bx-check"></i></div>
                    <div class="pf-receipt-body">
                      <div class="pf-receipt-title" title="{{ $r->description ?: $r->reference }}">{{ $r->description ?: ($r->reference ?: 'Payment') }}</div>
                      <div class="pf-receipt-meta">
                        {{ $r->transaction_date ? Carbon::parse($r->transaction_date)->format('j M Y') : '—' }}
                        @if($r->reference && $r->reference !== $r->description) · {{ \Illuminate\Support\Str::limit($r->reference, 28) }}@endif
                      </div>
                    </div>
                    <div class="pf-receipt-amount num">{{ $ugx($r->amount) }}</div>
                  </li>
                @endforeach
              </ul>
            @else
              <div class="pf-empty">
                <div class="pf-empty-icon"><i class="bx bx-money"></i></div>
                <h4>No payments yet</h4>
                <p>Payments recorded for this student will be listed here.</p>
              </div>
            @endif
          </section>
        </div>
      </div>

      {{-- Attendance --}}
      <div class="pf-panel" id="tab-attendance" role="tabpanel" aria-labelledby="tabbtn-attendance">
        <section class="pf-card">
          <div class="pf-card-head">
            <h3><i class="bx bx-calendar-check"></i> Attendance</h3>
            @isset($attendanceStats['rate'])<span class="pf-sub num">{{ $attendanceStats['rate'] }}% present</span>@endisset
          </div>
          <div class="pf-card-body">
            @if(array_sum(array_map('intval', array_intersect_key($attendanceStats, array_flip(['present', 'absent', 'late', 'excused'])))) > 0)
              <div class="pf-att">
                <div class="pf-att-cell present"><div class="v num">{{ $attendanceStats['present'] ?? 0 }}</div><div class="l">Present</div></div>
                <div class="pf-att-cell absent"><div class="v num">{{ $attendanceStats['absent'] ?? 0 }}</div><div class="l">Absent</div></div>
                <div class="pf-att-cell late"><div class="v num">{{ $attendanceStats['late'] ?? 0 }}</div><div class="l">Late</div></div>
                <div class="pf-att-cell excused"><div class="v num">{{ $attendanceStats['excused'] ?? 0 }}</div><div class="l">Excused</div></div>
              </div>
            @else
              <div class="pf-empty">
                <div class="pf-empty-icon"><i class="bx bx-calendar"></i></div>
                <h4>No attendance taken yet</h4>
                <p>Days marked in class registers will be counted here.</p>
              </div>
            @endif
          </div>
        </section>
      </div>

      {{-- Academics --}}
      <div class="pf-panel" id="tab-academics" role="tabpanel" aria-labelledby="tabbtn-academics">
        <section class="pf-card">
          <div class="pf-empty">
            <div class="pf-empty-icon"><i class="bx bx-book-open"></i></div>
            <h4>No results recorded</h4>
            <p>Marks and report cards for this student will show here once they are entered.</p>
          </div>
        </section>
      </div>

      {{-- Subjects --}}
      <div class="pf-panel" id="tab-subjects" role="tabpanel" aria-labelledby="tabbtn-subjects">
        @include('content.students.partials.subjects-tab', ['sub' => $subjects ?? null])
      </div>

      {{-- Medical --}}
      <div class="pf-panel" id="tab-medical" role="tabpanel" aria-labelledby="tabbtn-medical">
        @if(isset($student->medicalRecords) && $student->medicalRecords->count() > 0)
          @foreach($student->medicalRecords as $record)
            @if($record->allergies)
              <div class="pf-alert" role="note">
                <i class="bx bx-error-circle"></i>
                <div><strong>Known allergies</strong><p>{{ $record->allergies }}</p></div>
              </div>
            @endif
          @endforeach
          <div class="pf-grid">
            @foreach($student->medicalRecords as $record)
              <section class="pf-card">
                <div class="pf-card-head"><h3><i class="bx bx-first-aid"></i> Medical record</h3></div>
                <div class="pf-card-body">
                  <dl class="pf-dl">
                    <dt>Allergies</dt><dd>{{ $record->allergies ?? 'None' }}</dd>
                    <dt>Medication</dt><dd>{{ $record->current_medication ?? 'None' }}</dd>
                    <dt>Blood type</dt><dd>{{ $record->blood_type ?? '—' }}</dd>
                  </dl>
                </div>
              </section>
            @endforeach
          </div>
        @else
          <section class="pf-card">
            <div class="pf-empty">
              <div class="pf-empty-icon"><i class="bx bx-plus-medical"></i></div>
              <h4>No medical information</h4>
              <p>Allergies, medication and blood type will show here once recorded.</p>
            </div>
          </section>
        @endif
      </div>

      {{-- Interventions --}}
      <div class="pf-panel" id="tab-interventions" role="tabpanel" aria-labelledby="tabbtn-interventions">
        <section class="pf-card">
          <div class="pf-card-head">
            <h3><i class="bx bx-support"></i> Intervention plans</h3>
            @if($interventions->count())
              <button type="button" class="sp-button sp-quiet sp-sm" data-bs-toggle="modal" data-bs-target="#interventionModal"><i class="bx bx-plus"></i> New plan</button>
            @endif
          </div>
          @forelse($interventions as $intervention)
            @php
              $st = $intervention->status ?? 'planned';
              $stClass = ['completed' => 'ok', 'in_progress' => 'credit', 'active' => 'credit', 'cancelled' => 'danger'][$st] ?? 'warn';
              $pct = (int) ($intervention->progress_percentage ?? 0);
            @endphp
            <div class="pf-item">
              <div class="pf-item-head">
                <div>
                  <div class="pf-item-title">{{ ucwords(str_replace('_', ' ', $intervention->intervention_type)) }}</div>
                  <div class="pf-item-meta">
                    Started {{ $intervention->created_at?->format('j M Y') ?? '—' }}
                    · {{ ucfirst($intervention->priority_level) }} priority
                    @if($intervention->expected_end_date) · Due {{ $intervention->expected_end_date->format('j M Y') }}@endif
                  </div>
                </div>
                <span class="pf-pill {{ $stClass }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</span>
              </div>
              @if($intervention->identified_issues)
                <p class="pf-item-text">{{ \Illuminate\Support\Str::limit($intervention->identified_issues, 150) }}</p>
              @endif
              <div class="pf-mini-progress">
                <div class="pf-progress-track"><div class="pf-progress-fill" style="width: {{ $pct }}%"></div></div>
                <span class="num">{{ $pct }}%</span>
              </div>
              <div class="pf-item-actions">
                <a href="{{ route('interventions.show', $intervention->id) }}" class="sp-button sp-quiet sp-sm"><i class="bx bx-show"></i> View</a>
                @if($st !== 'completed')
                  <a href="{{ route('students.intervention', $student->id) }}" class="sp-button sp-quiet sp-sm"><i class="bx bx-edit"></i> Update progress</a>
                @endif
              </div>
            </div>
          @empty
            <div class="pf-empty">
              <div class="pf-empty-icon"><i class="bx bx-support"></i></div>
              <h4>No intervention plans</h4>
              <p>Create a plan when this student needs academic, attendance or behaviour support.</p>
              <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#interventionModal"><i class="bx bx-plus"></i> Create a plan</button>
            </div>
          @endforelse
        </section>
      </div>

      {{-- Messages --}}
      <div class="pf-panel" id="tab-contact" role="tabpanel" aria-labelledby="tabbtn-contact">
        <section class="pf-card">
          <div class="pf-card-head">
            <h3><i class="bx bx-message-rounded"></i> Messages to guardian</h3>
            @if($contactHistory->count())
              <button type="button" class="sp-button sp-quiet sp-sm" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="bx bx-plus"></i> New message</button>
            @endif
          </div>
          @forelse($contactHistory as $contact)
            @php $ctype = $contact->type ?? 'sms'; @endphp
            <div class="pf-item pf-msg">
              <div class="pf-msg-icon {{ $ctype }}">
                <i class="bx bx-{{ $ctype === 'email' ? 'envelope' : ($ctype === 'call' ? 'phone' : 'message-rounded') }}"></i>
              </div>
              <div style="min-width:0; flex:1">
                <div class="pf-item-title">{{ $contact->subject ?? strtoupper($ctype) }} <span class="pf-item-meta">to {{ $contact->recipient ?? 'Guardian' }}</span></div>
                <p class="pf-item-text" style="margin-top:4px">{{ \Illuminate\Support\Str::limit($contact->message ?? '', 160) }}</p>
                <div class="pf-item-meta">{{ $contact->created_at?->format('j M Y, g:i A') ?? '—' }}</div>
              </div>
            </div>
          @empty
            <div class="pf-empty">
              <div class="pf-empty-icon"><i class="bx bx-message-rounded"></i></div>
              <h4>No messages yet</h4>
              <p>SMS, emails and calls to this student's guardian are logged here.</p>
              <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="bx bx-send"></i> Send a message</button>
            </div>
          @endforelse
        </section>
      </div>

      {{-- Contact modal --}}
      <div class="modal fade sp-dialog pf-modal" id="contactModal" tabindex="-1" aria-labelledby="contactModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="contactModalTitle"><i class="bx bx-message-rounded"></i> Contact guardian</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('students.contact.send', $student->id) }}" method="POST">
              @csrf
              <div class="modal-body">
                <div class="pf-field">
                  <span class="pf-label">Method</span>
                  <div class="pf-seg" role="radiogroup" aria-label="Contact method">
                    <label><input type="radio" name="contact_type" value="sms" checked><i class="bx bx-message-rounded"></i> SMS</label>
                    <label><input type="radio" name="contact_type" value="email"><i class="bx bx-envelope"></i> Email</label>
                    <label><input type="radio" name="contact_type" value="call"><i class="bx bx-phone"></i> Call log</label>
                  </div>
                </div>
                <div class="pf-field" id="subjectField" hidden>
                  <label class="pf-label" for="cm-subject">Subject</label>
                  <input type="text" id="cm-subject" name="subject" class="pf-input" placeholder="Email subject">
                </div>
                <div class="pf-field">
                  <label class="pf-label" for="cm-message">Message <span class="req">*</span></label>
                  <textarea id="cm-message" name="message" class="pf-input" rows="4" required placeholder="Type your message"></textarea>
                </div>
                <div class="pf-field" style="margin-bottom:0">
                  <span class="pf-label">To</span>
                  <div class="pf-recipient">
                    <strong>{{ $student->parent_guardian ?? 'Guardian' }}</strong><br>
                    <span class="num">{{ $phone ?? 'No phone number on file' }}</span>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-button sp-go"><i class="bx bx-send"></i> Send</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      {{-- Intervention modal --}}
      <div class="modal fade sp-dialog pf-modal" id="interventionModal" tabindex="-1" aria-labelledby="interventionModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="interventionModalTitle"><i class="bx bx-support"></i> New intervention plan</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('students.intervention.create', $student->id) }}" method="POST">
              @csrf
              <div class="modal-body">
                <div class="row">
                  <div class="col-md-6 pf-field">
                    <label class="pf-label" for="iv-type">Type <span class="req">*</span></label>
                    <select id="iv-type" name="intervention_type" class="pf-input" required>
                      <option value="">Select type</option>
                      <option value="academic_support">Academic support</option>
                      <option value="behavior_modification">Behaviour modification</option>
                      <option value="attendance_improvement">Attendance improvement</option>
                      <option value="study_skills">Study skills</option>
                      <option value="peer_tutoring">Peer tutoring</option>
                      <option value="counseling">Counselling</option>
                      <option value="other">Other</option>
                    </select>
                  </div>
                  <div class="col-md-6 pf-field">
                    <label class="pf-label" for="iv-priority">Priority <span class="req">*</span></label>
                    <select id="iv-priority" name="priority_level" class="pf-input" required>
                      <option value="">Select priority</option>
                      <option value="low">Low</option>
                      <option value="medium">Medium</option>
                      <option value="high">High</option>
                      <option value="critical">Critical</option>
                    </select>
                  </div>
                </div>
                <div class="pf-field">
                  <label class="pf-label" for="iv-issues">Issues identified <span class="req">*</span></label>
                  <textarea id="iv-issues" name="identified_issues" class="pf-input" rows="2" required placeholder="What needs attention?"></textarea>
                </div>
                <div class="pf-field">
                  <label class="pf-label" for="iv-desc">Plan <span class="req">*</span></label>
                  <textarea id="iv-desc" name="intervention_description" class="pf-input" rows="2" required placeholder="How will it be addressed?"></textarea>
                </div>
                <div class="row">
                  <div class="col-md-6 pf-field">
                    <label class="pf-label" for="iv-start">Start date <span class="req">*</span></label>
                    <input id="iv-start" type="date" name="start_date" class="pf-input" required value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}">
                  </div>
                  <div class="col-md-6 pf-field">
                    <label class="pf-label" for="iv-end">Expected end date <span class="req">*</span></label>
                    <input id="iv-end" type="date" name="expected_end_date" class="pf-input" required min="{{ date('Y-m-d', strtotime('+1 day')) }}">
                  </div>
                </div>
                <div class="row">
                  <div class="col-md-6 pf-field" style="margin-bottom:0">
                    <label class="pf-label" for="iv-cur">Current performance (%)</label>
                    <input id="iv-cur" type="number" name="current_performance" class="pf-input" min="0" max="100" step="0.1" placeholder="e.g. 45">
                  </div>
                  <div class="col-md-6 pf-field" style="margin-bottom:0">
                    <label class="pf-label" for="iv-target">Target performance (%)</label>
                    <input id="iv-target" type="number" name="target_performance" class="pf-input" min="0" max="100" step="0.1" placeholder="e.g. 70">
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <a href="{{ route('students.intervention', $student->id) }}" class="sp-button sp-quiet" style="margin-right:auto"><i class="bx bx-expand-alt"></i> Full form</a>
                <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-button sp-go"><i class="bx bx-plus"></i> Create plan</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      @can('promote students')
        @if(($streamOptions ?? collect())->isNotEmpty())
          {{-- Stream move modal --}}
          <div class="modal fade sp-dialog pf-modal" id="streamMoveModal" tabindex="-1" aria-labelledby="streamMoveTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="streamMoveTitle"><i class="bx bx-git-branch"></i> Move to another stream</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('streams.move') }}" method="POST" id="streamMoveForm" data-check="{{ route('streams.check') }}">
                  @csrf
                  <input type="hidden" name="students[]" value="{{ $student->id }}">
                  <div class="modal-body">
                    <p style="font-size:.875rem">{{ $fullName }} is in <strong>{{ $student->class->display_name ?? $student->class->name }}</strong>.</p>
                    <div class="pf-field">
                      <label class="pf-label" for="sm-to">Move to <span class="req">*</span></label>
                      <select id="sm-to" name="to" class="pf-input" required>
                        @foreach($streamOptions as $opt)
                          <option value="{{ $opt->id }}">{{ $opt->display_name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="pf-field">
                      <label class="pf-label" for="sm-reason">Reason <span class="req">*</span></label>
                      <select id="sm-reason" name="reason" class="pf-input" required>
                        <option value="">Choose a reason</option>
                        @foreach(\App\Models\StreamMove::REASONS as $key => $label)
                          <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="pf-field">
                      <label class="pf-label" for="sm-note">Note <span style="font-weight:400;color:var(--pf-text-muted)">(optional)</span></label>
                      <textarea id="sm-note" name="note" class="pf-input" rows="2" maxlength="500"></textarea>
                    </div>
                    <div id="sm-warn" class="pf-sm-warn" hidden></div>
                    <p style="font-size:.8125rem;color:var(--pf-text-muted);margin:0">Fees stay as they are and past results keep their class. This year's subjects move with the student, and any compulsory subject of the new stream is added.</p>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="sp-button sp-go"><i class="bx bx-git-branch"></i> Move student</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        @endif

        @if($streamUndo ?? null)
          {{-- Undo stream move modal --}}
          <div class="modal fade sp-dialog pf-modal" id="streamUndoModal" tabindex="-1" aria-labelledby="streamUndoTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="streamUndoTitle"><i class="bx bx-undo"></i> Undo stream move</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('streams.undo', $streamUndo->id) }}" method="POST">
                  @csrf
                  <div class="modal-body">
                    <p style="font-size:.875rem;margin:0">{{ $fullName }} goes back to <strong>{{ $streamUndo->fromClass->display_name ?? 'their old stream' }}</strong>. Subjects added for the new stream are removed and this year's subjects move back.</p>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Keep the move</button>
                    <button type="submit" class="sp-button sp-go"><i class="bx bx-undo"></i> Undo move</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        @endif
      @endcan

      {{-- Deactivate modal --}}
      <div class="modal fade sp-dialog pf-modal" id="deactivateModal" tabindex="-1" aria-labelledby="deactivateModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="deactivateModalTitle"><i class="bx bx-user-x" style="color: var(--pf-danger)"></i> Deactivate student</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('students.deactivate', $student->id) }}" method="POST">
              @csrf
              <div class="modal-body">
                <p style="font-size:.875rem">{{ $fullName }} will be hidden from active lists until reactivated.</p>
                <div class="pf-field" style="margin-bottom:0">
                  <label class="pf-label" for="deact-reason">Reason <span class="req">*</span></label>
                  <textarea id="deact-reason" name="deactivation_reason" class="pf-input" rows="3" required placeholder="Why is this student being deactivated?"></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-button sp-danger"><i class="bx bx-user-x"></i> Deactivate</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      {{-- Reactivate modal --}}
      <div class="modal fade sp-dialog pf-modal" id="reactivateModal" tabindex="-1" aria-labelledby="reactivateModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="reactivateModalTitle"><i class="bx bx-user-check" style="color: var(--pf-paid)"></i> Reactivate student</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('students.reactivate', $student->id) }}" method="POST">
              @csrf
              <div class="modal-body">
                <p style="font-size:.875rem">{{ $fullName }} will return to active lists.</p>
                <div class="pf-field" style="margin-bottom:0">
                  <label class="pf-label" for="react-reason">Reason <span class="req">*</span></label>
                  <textarea id="react-reason" name="reactivation_reason" class="pf-input" rows="3" required placeholder="Why is this student being reactivated?"></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="sp-button sp-go"><i class="bx bx-user-check"></i> Reactivate</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @else
      <section class="pf-card">
        <div class="pf-empty" style="padding: 64px 18px">
          <div class="pf-empty-icon"><i class="bx bx-user-x"></i></div>
          <h4>Student not found</h4>
          <p>This student doesn't exist or has been removed.</p>
          <a href="{{ route('students.index') }}" class="sp-button sp-go"><i class="bx bx-arrow-back"></i> Back to students</a>
        </div>
      </section>
    @endif
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const tabs = Array.from(document.querySelectorAll('.pf-tab'));
      if (!tabs.length) return;

      function show(name, push) {
        const btn = tabs.find(t => t.dataset.tab === name);
        if (!btn) return;
        tabs.forEach(t => {
          const on = t === btn;
          t.classList.toggle('active', on);
          t.setAttribute('aria-selected', on ? 'true' : 'false');
          t.tabIndex = on ? 0 : -1;
          const panel = document.getElementById('tab-' + t.dataset.tab);
          if (panel) panel.classList.toggle('active', on);
        });
        btn.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        if (push && location.hash !== '#' + name) history.pushState(null, '', '#' + name);
      }

      tabs.forEach((t, i) => {
        t.addEventListener('click', () => show(t.dataset.tab, true));
        t.addEventListener('keydown', e => {
          const step = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
          if (!step) return;
          e.preventDefault();
          const next = tabs[(i + step + tabs.length) % tabs.length];
          next.focus();
          show(next.dataset.tab, true);
        });
      });

      // Stat tiles jump to their tab
      document.querySelectorAll('[data-goto]').forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        show(a.dataset.goto, true);
        document.querySelector('.pf-tabs').scrollIntoView({ behavior: 'smooth', block: 'start' });
      }));

      const fromHash = () => show((location.hash || '#overview').slice(1), false);
      window.addEventListener('popstate', fromHash);
      fromHash();

      // Stream move: show subject warnings for the chosen stream (never blocks)
      const smForm = document.getElementById('streamMoveForm');
      if (smForm) {
        const smTo = smForm.querySelector('[name="to"]');
        const smWarn = document.getElementById('sm-warn');
        let smSeq = 0;
        const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const smCheck = async () => {
          const seq = ++smSeq;
          smWarn.hidden = true;
          try {
            const body = new FormData();
            body.append('to', smTo.value);
            body.append('students[]', smForm.querySelector('[name="students[]"]').value);
            const res = await fetch(smForm.dataset.check, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': smForm.querySelector('[name="_token"]').value, 'Accept': 'application/json' } });
            if (!res.ok || seq !== smSeq) return;
            const list = Object.values((await res.json()).warnings || {}).flat();
            if (!list.length) return;
            smWarn.innerHTML = '<strong><i class="bx bx-error"></i> Check before moving</strong><ul>' + list.map(w => '<li>' + esc(w) + '</li>').join('') + '</ul>';
            smWarn.hidden = false;
          } catch (e) { /* warnings are optional */ }
        };
        smTo.addEventListener('change', smCheck);
        document.getElementById('streamMoveModal')?.addEventListener('shown.bs.modal', smCheck);
      }

      // Email needs a subject
      const subject = document.getElementById('subjectField');
      document.querySelectorAll('input[name="contact_type"]').forEach(r => r.addEventListener('change', () => {
        if (subject) subject.hidden = r.value !== 'email' || !r.checked;
      }));
    });
  </script>
@endsection
