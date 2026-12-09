<style>
  .jnl, .jnl-dialog {
    --jnl-primary: #0d9488;
    --jnl-primary-hover: #0f766e;
    --jnl-primary-soft: rgba(13, 148, 136, .09);
    --jnl-surface: #ffffff;
    --jnl-surface-solid: #ffffff;
    --jnl-surface-2: #f8f9fa;
    --jnl-hover: #f6f8f9;
    --jnl-border: #e9ecef;
    --jnl-border-strong: #dee2e6;
    --jnl-text: #1f2933;
    --jnl-text-2: #4b5563;
    --jnl-text-3: #8a94a0;
    --jnl-danger: #dc2626; --jnl-danger-soft: rgba(220, 38, 38, .08);
    --jnl-success: #047857; --jnl-success-soft: rgba(16, 185, 129, .1);
    --jnl-warning: #b45309; --jnl-warning-soft: rgba(245, 158, 11, .12);
    --jnl-void: #6b7280; --jnl-void-soft: rgba(107, 114, 128, .1);
    --jnl-debit: #0d9488;
    --jnl-credit: var(--brand-500);
    --jnl-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 4px 16px rgba(15, 23, 42, .04);
    --jnl-ease: cubic-bezier(.23, 1, .32, 1);
    --jnl-mono: ui-monospace, SFMono-Regular, Menlo, monospace;
    color: var(--jnl-text);
    font-variant-numeric: tabular-nums;
  }

  /* header */
  .jnl-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
  .jnl-eyebrow { font-size: .72rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--jnl-primary); margin-bottom: .3rem; display: flex; align-items: center; gap: .35rem; }
  .jnl-eyebrow a { color: inherit; text-decoration: none; }
  .jnl-eyebrow a:hover { text-decoration: underline; }
  .jnl-title { font-size: 1.6rem; font-weight: 700; letter-spacing: -.02em; margin: 0; color: var(--jnl-text); display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
  .jnl-title .jnl-no { font-family: var(--jnl-mono); letter-spacing: 0; }
  .jnl-sub { color: var(--jnl-text-2); margin: .3rem 0 0; font-size: .92rem; max-width: 64ch; }
  .jnl-head-actions { display: flex; gap: .5rem; flex-wrap: wrap; }

  .jnl-btn { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; height: 38px; padding: 0 .95rem; border-radius: 10px; font-size: .875rem; font-weight: 600; border: 1px solid var(--jnl-border-strong); background: var(--jnl-surface); color: var(--jnl-text); text-decoration: none; transition: transform 160ms ease-out, background-color 150ms ease, border-color 150ms ease, color 150ms ease, opacity 150ms ease; cursor: pointer; white-space: nowrap; }
  .jnl-btn:hover { border-color: var(--jnl-primary); color: var(--jnl-primary); }
  .jnl-btn:active { transform: scale(.97); }
  .jnl-btn:focus-visible { outline: 2px solid var(--jnl-primary); outline-offset: 2px; }
  .jnl-btn i { font-size: 1.1rem; }
  .jnl-btn-primary { background: var(--jnl-primary); border-color: var(--jnl-primary); color: #fff; }
  .jnl-btn-primary:hover { background: var(--jnl-primary-hover); border-color: var(--jnl-primary-hover); color: #fff; }
  .jnl-btn-danger { background: var(--jnl-danger); border-color: var(--jnl-danger); color: #fff; }
  .jnl-btn-danger:hover { filter: brightness(1.08); border-color: var(--jnl-danger); color: #fff; }
  .jnl-btn-ghost-danger:hover { border-color: var(--jnl-danger); color: var(--jnl-danger); }
  .jnl-btn[disabled], .jnl-btn.is-disabled { opacity: .45; cursor: not-allowed; pointer-events: none; }
  .jnl-btn-sm { height: 32px; padding: 0 .7rem; font-size: .8rem; border-radius: 8px; }

  .jnl-card { background: var(--jnl-surface); border: 1px solid var(--jnl-border); border-radius: 14px; box-shadow: var(--jnl-shadow); }

  /* flash */
  .jnl-flash { display: flex; gap: .7rem; align-items: flex-start; padding: .75rem 1rem; border-radius: 12px; font-size: .87rem; margin-bottom: 1rem; color: var(--jnl-text-2); }
  .jnl-flash i { font-size: 1.2rem; flex: none; margin-top: .02rem; }
  .jnl-flash.is-success { background: var(--jnl-success-soft); } .jnl-flash.is-success i { color: var(--jnl-success); }
  .jnl-flash.is-error { background: var(--jnl-danger-soft); } .jnl-flash.is-error i { color: var(--jnl-danger); }
  .jnl-flash.is-info { background: var(--jnl-primary-soft); } .jnl-flash.is-info i { color: var(--jnl-primary); }
  .jnl-flash.is-warning { background: var(--jnl-warning-soft); } .jnl-flash.is-warning i { color: var(--jnl-warning); }
  .jnl-flash ul { margin: .2rem 0 0; padding-left: 1.1rem; }
  .jnl-flash a { color: var(--jnl-text); font-weight: 600; }

  /* status badge */
  .jnl-status { display: inline-flex; align-items: center; gap: .35rem; font-size: .72rem; font-weight: 600; padding: .18rem .55rem; border-radius: 99px; letter-spacing: .01em; white-space: nowrap; line-height: 1.4; }
  .jnl-status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
  .jnl-status.is-posted { background: var(--jnl-success-soft); color: var(--jnl-success); }
  .jnl-status.is-draft { background: var(--jnl-warning-soft); color: var(--jnl-warning); }
  .jnl-status.is-void, .jnl-status.is-reversed { background: var(--jnl-void-soft); color: var(--jnl-void); }
  .jnl-title .jnl-status { font-size: .78rem; }

  .jnl-tag { display: inline-flex; align-items: center; gap: .25rem; font-size: .68rem; font-weight: 600; padding: .1rem .45rem; border-radius: 99px; background: var(--jnl-surface-2); color: var(--jnl-text-3); border: 1px solid var(--jnl-border); white-space: nowrap; }
  .jnl-tag i { font-size: .85rem; }

  /* inputs */
  :is(.jnl, .jnl-dialog) .jnl-input { width: 100%; height: 38px; border-radius: 9px; border: 1px solid var(--jnl-border-strong); background: var(--jnl-surface-solid); color: var(--jnl-text); padding: 0 .7rem; font-size: .875rem; transition: border-color 150ms ease, box-shadow 150ms ease; }
  :is(.jnl, .jnl-dialog) .jnl-input:focus { outline: none; border-color: var(--jnl-primary); box-shadow: 0 0 0 3px var(--jnl-primary-soft); }
  :is(.jnl, .jnl-dialog) .jnl-input.is-invalid { border-color: var(--jnl-danger); }
  :is(.jnl, .jnl-dialog) textarea.jnl-input { height: auto; min-height: 72px; padding: .55rem .7rem; resize: vertical; }
  .jnl-field label { display: block; font-size: .74rem; font-weight: 600; color: var(--jnl-text-2); margin-bottom: .3rem; }
  .jnl-field .jnl-help { font-size: .74rem; color: var(--jnl-text-3); margin-top: .3rem; }
  .jnl-err { font-size: .76rem; color: var(--jnl-danger); margin-top: .3rem; }
  .jnl-req { color: var(--jnl-danger); margin-left: .1rem; }

  .jnl-amt { font-family: var(--jnl-mono); font-size: .86rem; text-align: right; white-space: nowrap; }
  .jnl-amt.is-zero { color: var(--jnl-text-3); }
  .jnl-cur { font-size: .7rem; color: var(--jnl-text-3); margin-right: .25rem; font-family: inherit; }
  .jnl-code { font-family: var(--jnl-mono); font-size: .8rem; font-weight: 600; color: var(--jnl-text-2); }

  /* dialog */
  .jnl-dialog { border: 0; padding: 0; border-radius: 16px; width: min(500px, calc(100vw - 32px)); background: var(--jnl-surface-solid); color: var(--jnl-text); box-shadow: 0 24px 64px rgba(15, 23, 42, .22); opacity: 0; transform: scale(.97) translateY(6px); transition: opacity 200ms var(--jnl-ease), transform 200ms var(--jnl-ease), overlay 200ms allow-discrete, display 200ms allow-discrete; }
  .jnl-dialog[open] { opacity: 1; transform: none; }
  @starting-style { .jnl-dialog[open] { opacity: 0; transform: scale(.97) translateY(6px); } }
  .jnl-dialog::backdrop { background: rgba(15, 23, 42, .45); backdrop-filter: blur(2px); }
  .jnl-dialog-head { padding: 1.15rem 1.3rem .3rem; }
  .jnl-dialog-title { font-size: 1.1rem; font-weight: 700; margin: 0; color: var(--jnl-text); }
  .jnl-dialog-sub { font-size: .84rem; color: var(--jnl-text-3); margin: .25rem 0 0; }
  .jnl-dialog-body { padding: .9rem 1.3rem 1.1rem; display: grid; gap: .85rem; }
  .jnl-dialog-foot { display: flex; justify-content: flex-end; gap: .5rem; padding: .9rem 1.3rem; border-top: 1px solid var(--jnl-border); background: var(--jnl-surface-2); border-radius: 0 0 16px 16px; }

  @media (prefers-reduced-motion: reduce) {
    .jnl *, .jnl-dialog { transition: none !important; animation: none !important; }
  }

  /* dark */
  body[data-theme="dark"] .jnl, body[data-theme="dark"] .jnl-dialog {
    --jnl-primary: #2dd4bf;
    --jnl-primary-hover: #5eead4;
    --jnl-primary-soft: rgba(45, 212, 191, .12);
    --jnl-surface: rgba(17, 24, 39, .62);
    --jnl-surface-solid: #111827;
    --jnl-surface-2: rgba(255, 255, 255, .04);
    --jnl-hover: rgba(255, 255, 255, .035);
    --jnl-border: rgba(148, 163, 184, .16);
    --jnl-border-strong: rgba(148, 163, 184, .26);
    --jnl-text: #F1F5F9;
    --jnl-text-2: #CBD5E1;
    --jnl-text-3: #94A3B8;
    --jnl-danger: #f87171; --jnl-danger-soft: rgba(248, 113, 113, .12);
    --jnl-success: #34d399; --jnl-success-soft: rgba(52, 211, 153, .1);
    --jnl-warning: #FBBF24; --jnl-warning-soft: rgba(251, 191, 36, .1);
    --jnl-void: #9ca3af; --jnl-void-soft: rgba(156, 163, 175, .12);
    --jnl-debit: #2dd4bf;
    --jnl-credit: var(--brand-400);
    --jnl-shadow: 0 1px 2px rgba(0, 0, 0, .3), 0 8px 24px rgba(0, 0, 0, .25);
  }
  html body[data-theme="dark"] .jnl .jnl-card.jnl-card { backdrop-filter: blur(14px); background: var(--jnl-surface) !important; border-color: var(--jnl-border) !important; }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-input.jnl-input { background: rgba(15, 23, 42, .55) !important; color: var(--jnl-text) !important; border-color: var(--jnl-border-strong) !important; color-scheme: dark; }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-input.jnl-input:focus { border-color: var(--jnl-primary) !important; }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-input.is-invalid { border-color: var(--jnl-danger) !important; }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) select.jnl-input option,
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) select.jnl-input optgroup { background: #0f172a; color: #F1F5F9; }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-btn.jnl-btn { background: rgba(15, 23, 42, .55); color: var(--jnl-text); border-color: var(--jnl-border-strong); }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-btn.jnl-btn:hover { border-color: var(--jnl-primary); color: var(--jnl-primary); }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-btn.jnl-btn-ghost-danger:hover { border-color: var(--jnl-danger); color: var(--jnl-danger); }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-btn.jnl-btn-primary,
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-btn.jnl-btn-primary:hover { background: var(--jnl-primary); border-color: var(--jnl-primary); color: #0B1220; }
  html body[data-theme="dark"] :is(.jnl, .jnl-dialog) .jnl-btn.jnl-btn-danger { background: var(--jnl-danger); border-color: var(--jnl-danger); color: #0B1220; }
  html body[data-theme="dark"] .jnl-dialog { box-shadow: 0 24px 64px rgba(0, 0, 0, .55); border: 1px solid var(--jnl-border); }
  html body[data-theme="dark"] .jnl-dialog::backdrop { background: rgba(2, 6, 23, .65); }
    .jnl-empty { text-align: center; padding: 3.5rem 1.5rem; }
    .jnl-empty-icon { width: 56px; height: 56px; border-radius: 16px; background: var(--jnl-primary-soft); color: var(--jnl-primary); display: inline-flex; align-items: center; justify-content: center; font-size: 1.7rem; margin-bottom: 1rem; }
    .jnl-empty :is(h2,h3) { font-size: 1.1rem; font-weight: 700; color: var(--jnl-text); margin: 0 0 .4rem; }
    .jnl-empty p { color: var(--jnl-text-2); font-size: .9rem; max-width: 52ch; margin: 0 auto 1.2rem; }
    .jnl-empty code { font-size: .82rem; background: var(--jnl-surface-2); padding: .1rem .4rem; border-radius: 5px; color: var(--jnl-text); }

  /* Kit bridge: the page accent follows the app's indigo --tk-primary,
     dialogs included (they sit outside .sp-page). */
  body .jnl, body .jnl-dialog { --jnl-primary: var(--brand); --jnl-primary-hover: var(--brand-700); --jnl-primary-soft: rgba(var(--brand-rgb), .08); }
  html body[data-theme="dark"] .jnl, html body[data-theme="dark"] .jnl-dialog { --jnl-primary: var(--brand-300); --jnl-primary-hover: var(--brand-200); --jnl-primary-soft: rgba(var(--brand-400-rgb), .14); }
  .sp-page.jnl-hub { max-width: none; }
  .jnl-hub .sp-title .jnl-no { font-family: var(--jnl-mono); letter-spacing: 0; }
  .jnl-hub .sp-title .jnl-status { font-size: .78rem; vertical-align: middle; }
  .jnl-hub .sp-lede.jnl-memo-block { max-width: 70ch; }
</style>
