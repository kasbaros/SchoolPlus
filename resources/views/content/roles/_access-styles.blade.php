{{-- Shared look for the access pages (Users, Roles, Permissions, Profile). Accent and surfaces follow the SP kit tokens. --}}
<style>
  :root {
    --acc-primary: var(--brand);
    --acc-primary-hover: var(--brand-700);
    --acc-primary-soft: rgba(var(--brand-rgb), 0.08);
    --acc-primary-ring: rgba(var(--brand-rgb), 0.22);
    --acc-danger: #dc2626;
    --acc-danger-soft: rgba(220, 38, 38, 0.08);
    --acc-warning: #b45309;
    --acc-warning-soft: rgba(245, 158, 11, 0.12);
    --acc-success: #047857;
    --acc-success-soft: rgba(16, 185, 129, 0.1);
    --acc-surface: #ffffff;
    --acc-surface-2: #f8f9fa;
    --acc-surface-3: #f1f3f5;
    --acc-border: #e9ecef;
    --acc-border-strong: #dee2e6;
    --acc-text: #212529;
    --acc-text-2: #495057;
    --acc-text-3: #868e96;
    --acc-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    --acc-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.08);
    --acc-r-sm: 8px;
    --acc-r-md: 12px;
    --acc-r-lg: 16px;
    --acc-ease: cubic-bezier(0.23, 1, 0.32, 1);
  }

  body[data-theme="dark"] {
    --acc-primary: var(--brand-300);
    --acc-primary-hover: var(--brand-200);
    --acc-primary-soft: rgba(var(--brand-400-rgb), 0.14);
    --acc-primary-ring: rgba(var(--brand-400-rgb), 0.3);
    --acc-danger: #f87171;
    --acc-danger-soft: rgba(248, 113, 113, 0.14);
    --acc-warning: #fbbf24;
    --acc-warning-soft: rgba(251, 191, 36, 0.12);
    --acc-success: #34d399;
    --acc-success-soft: rgba(52, 211, 153, 0.12);
    --acc-surface: #1b2224;
    --acc-surface-2: #212a2c;
    --acc-surface-3: #283234;
    --acc-border: #2f3a3c;
    --acc-border-strong: #3d4a4c;
    --acc-text: #e6ecec;
    --acc-text-2: #b4c0c1;
    --acc-text-3: #8a9a9c;
    --acc-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
    --acc-shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.45);
  }

  /* Kit bridge: inside the SP kit the --acc-* names follow the --tk-* tokens. */
  .sp-page.acc-hub, .sp-dialog.acc-modal {
    --acc-surface: var(--tk-surface); --acc-surface-2: var(--tk-surface-2);
    --acc-border: var(--tk-border); --acc-border-strong: var(--tk-border-strong);
    --acc-text: var(--tk-ink); --acc-text-2: var(--tk-ink-2); --acc-text-3: var(--tk-ink-3);
    --acc-danger: var(--tk-bad); --acc-success: var(--tk-ok); --acc-warning: var(--tk-warn);
  }
  .sp-page.acc-hub { max-width: none; }
  @media (max-width: 767.98px) {
    .acc-hub .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
  }

  /* ---------- Header ---------- */
  .acc-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
  .acc-eyebrow { display: flex; align-items: center; gap: 6px; font-size: .75rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--acc-text-3); margin-bottom: 6px; }
  .acc-eyebrow a { color: var(--acc-text-3); text-decoration: none; }
  .acc-eyebrow a:hover { color: var(--acc-primary); }
  .acc-title { font-size: 1.5rem; font-weight: 700; color: var(--acc-text); margin: 0; letter-spacing: -.01em; }
  .acc-subtitle { font-size: .875rem; color: var(--acc-text-3); margin: 4px 0 0; max-width: 60ch; line-height: 1.5; }
  .acc-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }

  /* ---------- Buttons ---------- */
  .acc-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 38px; padding: 8px 16px; font-size: .875rem; font-weight: 600; line-height: 1; border-radius: var(--acc-r-sm); border: 1px solid transparent; cursor: pointer; text-decoration: none; white-space: nowrap; transition: background-color .15s ease, border-color .15s ease, color .15s ease, transform .16s var(--acc-ease); }
  .acc-btn:active:not(:disabled) { transform: scale(.97); }
  .acc-btn i { font-size: 1.05rem; }
  .acc-btn:disabled { opacity: .5; cursor: not-allowed; }
  .acc-btn:focus-visible, .acc-icon-btn:focus-visible, .acc-chip-btn:focus-visible { outline: 2px solid var(--acc-primary); outline-offset: 2px; }
  .acc-btn-primary { background: var(--acc-primary); color: #fff; }
  .acc-btn-primary:hover:not(:disabled) { background: var(--acc-primary-hover); color: #fff; }
  body[data-theme="dark"] .acc-btn-primary, body[data-theme="dark"] .acc-btn-primary:hover:not(:disabled) { color: #0b1514; }
  .acc-btn-ghost { background: var(--acc-surface); color: var(--acc-text-2); border-color: var(--acc-border-strong); }
  .acc-btn-ghost:hover { background: var(--acc-surface-2); color: var(--acc-text); }
  .acc-btn-danger { background: var(--acc-danger); color: #fff; }
  .acc-btn-sm { min-height: 32px; padding: 6px 12px; font-size: .8125rem; }

  .acc-icon-btn { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--acc-r-sm); border: 1px solid var(--acc-border); background: var(--acc-surface); color: var(--acc-text-3); font-size: 1.05rem; cursor: pointer; text-decoration: none; transition: background-color .15s ease, color .15s ease, border-color .15s ease, transform .16s var(--acc-ease); }
  .acc-icon-btn:hover { color: var(--acc-primary); border-color: var(--acc-primary); background: var(--acc-primary-soft); }
  .acc-icon-btn.danger:hover { color: var(--acc-danger); border-color: var(--acc-danger); background: var(--acc-danger-soft); }
  .acc-icon-btn:active { transform: scale(.94); }

  /* ---------- Summary strip ---------- */
  .acc-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); background: var(--acc-surface); border: 1px solid var(--acc-border); border-radius: var(--acc-r-lg); box-shadow: var(--acc-shadow); margin-bottom: 20px; overflow: hidden; }
  .acc-summary-item { padding: 16px 20px; border-right: 1px solid var(--acc-border); }
  .acc-summary-item:last-child { border-right: 0; }
  .acc-summary-value { font-size: 1.5rem; font-weight: 700; color: var(--acc-text); font-variant-numeric: tabular-nums; line-height: 1.2; }
  .acc-summary-label { font-size: .8125rem; color: var(--acc-text-3); margin-top: 2px; }
  .acc-summary-value.warn { color: var(--acc-warning); }
  @media (max-width: 575.98px) {
    .acc-summary-item { border-right: 0; border-bottom: 1px solid var(--acc-border); }
    .acc-summary-item:last-child { border-bottom: 0; }
  }

  /* ---------- Card ---------- */
  .acc-card { background: var(--acc-surface); border: 1px solid var(--acc-border); border-radius: var(--acc-r-lg); box-shadow: var(--acc-shadow); overflow: hidden; }
  .acc-card + .acc-card { margin-top: 20px; }
  .acc-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 14px 20px; border-bottom: 1px solid var(--acc-border); }
  .acc-card-title { font-size: .9375rem; font-weight: 600; color: var(--acc-text); margin: 0; }
  .acc-card-meta { font-size: .8125rem; color: var(--acc-text-3); }
  .acc-card-foot { padding: 12px 20px; border-top: 1px solid var(--acc-border); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: .8125rem; color: var(--acc-text-3); }
  .acc-card-foot .pagination { margin: 0; }

  /* ---------- Inputs ---------- */
  .acc-search { position: relative; min-width: 220px; flex: 0 1 280px; }
  .acc-search i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--acc-text-3); pointer-events: none; }
  .acc-input, .acc-select { width: 100%; min-height: 38px; padding: 8px 12px; font-size: .875rem; color: var(--acc-text); background: var(--acc-surface); border: 1px solid var(--acc-border-strong); border-radius: var(--acc-r-sm); transition: border-color .15s ease, box-shadow .15s ease; }
  .acc-search .acc-input { padding-left: 34px; }
  .acc-input::placeholder { color: var(--acc-text-3); }
  .acc-input:focus, .acc-select:focus { outline: 0; border-color: var(--acc-primary); box-shadow: 0 0 0 3px var(--acc-primary-ring); }
  .acc-input.is-invalid { border-color: var(--acc-danger); }
  .acc-select option { background: var(--acc-surface); color: var(--acc-text); }
  .acc-label { display: block; font-size: .8125rem; font-weight: 600; color: var(--acc-text-2); margin-bottom: 6px; }
  .acc-label .req { color: var(--acc-danger); }
  .acc-hint { font-size: .75rem; color: var(--acc-text-3); margin-top: 6px; }
  .acc-error { font-size: .8125rem; color: var(--acc-danger); margin-top: 6px; }

  /* ---------- Table ---------- */
  .acc-table-wrap { overflow-x: auto; }
  .acc-table { width: 100%; border-collapse: collapse; }
  .acc-table th { padding: 10px 20px; font-size: .75rem; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; color: var(--acc-text-3); background: var(--acc-surface-2); border-bottom: 1px solid var(--acc-border); text-align: left; white-space: nowrap; }
  .acc-table td { padding: 14px 20px; border-bottom: 1px solid var(--acc-border); vertical-align: top; color: var(--acc-text-2); font-size: .875rem; }
  .acc-table tr:last-child td { border-bottom: 0; }
  .acc-table tbody tr { transition: background-color .15s ease; }
  .acc-table tbody tr:hover { background: var(--acc-surface-2); }
  .acc-table .num { text-align: right; font-variant-numeric: tabular-nums; }

  /* ---------- Chips & tags ---------- */
  .acc-chips { display: flex; flex-wrap: wrap; gap: 6px; }
  .acc-chip { display: inline-flex; align-items: baseline; gap: 4px; padding: 3px 9px; font-size: .75rem; line-height: 1.5; color: var(--acc-text-2); background: var(--acc-surface-3); border-radius: 999px; white-space: nowrap; }
  .acc-chip strong { font-weight: 600; color: var(--acc-text); }
  .acc-chip.is-primary { background: var(--acc-primary-soft); color: var(--acc-primary); }
  .acc-chip.is-warn { background: var(--acc-warning-soft); color: var(--acc-warning); }
  .acc-chip.is-ok { background: var(--acc-success-soft); color: var(--acc-success); }
  .acc-chip-btn { border: 1px dashed var(--acc-border-strong); background: transparent; color: var(--acc-text-3); cursor: pointer; font-family: inherit; }
  .acc-chip-btn:hover { color: var(--acc-primary); border-color: var(--acc-primary); }
  .acc-chips [data-extra][hidden] { display: none; }

  /* ---------- Avatars ---------- */
  .acc-avatars { display: flex; align-items: center; }
  .acc-avatar { width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .6875rem; font-weight: 700; background: var(--acc-primary-soft); color: var(--acc-primary); border: 2px solid var(--acc-surface); margin-left: -6px; }
  .acc-avatar:first-child { margin-left: 0; }
  .acc-avatar.more { background: var(--acc-surface-3); color: var(--acc-text-3); }

  /* ---------- Empty state ---------- */
  .acc-empty { padding: 48px 24px; text-align: center; max-width: 520px; margin: 0 auto; }
  .acc-empty-icon { width: 56px; height: 56px; margin: 0 auto 16px; border-radius: var(--acc-r-md); background: var(--acc-primary-soft); color: var(--acc-primary); display: flex; align-items: center; justify-content: center; font-size: 1.6rem; }
  .acc-empty h3 { font-size: 1.0625rem; font-weight: 600; color: var(--acc-text); margin: 0 0 6px; }
  .acc-empty p { font-size: .875rem; color: var(--acc-text-3); margin: 0 0 18px; line-height: 1.55; }
  .acc-empty .acc-chips { justify-content: center; margin-bottom: 18px; }

  /* ---------- Modal ---------- */
  .acc-modal .modal-content { background: var(--acc-surface); border: 1px solid var(--acc-border); border-radius: var(--acc-r-lg); box-shadow: var(--acc-shadow-lg); color: var(--acc-text-2); }
  .acc-modal .modal-header { padding: 18px 22px 14px; border-bottom: 1px solid var(--acc-border); }
  .acc-modal .modal-title { font-size: 1.0625rem; font-weight: 600; color: var(--acc-text); }
  .acc-modal .modal-body { padding: 18px 22px; }
  .acc-modal .modal-footer { padding: 12px 22px; border-top: 1px solid var(--acc-border); gap: 8px; }
  .acc-modal .modal-footer > * { margin: 0; }
  body[data-theme="dark"] .acc-modal .btn-close { filter: invert(1) grayscale(1) brightness(1.6); }
  html body[data-theme="dark"] .acc-modal.modal {
    --glass-pop: var(--acc-surface);
    --glass-pop-tint: var(--acc-surface-2);
    --glass-border: var(--acc-border);
  }
  .acc-modal-intro { font-size: .875rem; color: var(--acc-text-3); margin: 0 0 16px; line-height: 1.55; }
</style>
