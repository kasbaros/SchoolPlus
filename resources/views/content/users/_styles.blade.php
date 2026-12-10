{{-- Users page. Builds on the jnl-* tokens from content.accounting._journal-styles (light + dark). --}}
<style>
  .usr ::selection, .usr-dialog ::selection { background: var(--jnl-primary-soft); color: var(--jnl-text); }

  /* Confirmation after adding someone */
  .usr-done { position: relative; display: flex; gap: 1rem; padding: 1.15rem 3rem 1.15rem 1.2rem; margin-bottom: 1rem; outline: none; }
  .usr-done:focus-visible { box-shadow: 0 0 0 3px var(--jnl-primary-soft), var(--jnl-shadow); }
  .usr-done-icon { flex: none; width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; background: var(--jnl-success-soft); color: var(--jnl-success); font-size: 1.3rem; }
  .usr-done-title { font-size: 1.02rem; font-weight: 700; color: var(--jnl-text); margin: .1rem 0 .2rem; letter-spacing: -.01em; text-wrap: balance; }
  .usr-done-lede { margin: 0; color: var(--jnl-text-2); font-size: .875rem; max-width: 68ch; }
  .usr-done-next { display: flex; gap: .45rem; align-items: flex-start; margin: .9rem 0 0; font-size: .82rem; color: var(--jnl-text-2); }
  .usr-done-next i { color: var(--jnl-primary); font-size: 1rem; margin-top: .05rem; }
  .usr-done-close { position: absolute; top: .7rem; right: .7rem; width: 32px; height: 32px; border-radius: 8px; border: 0; background: transparent; color: var(--jnl-text-3); display: grid; place-items: center; font-size: 1.25rem; cursor: pointer; transition: background-color 150ms ease, color 150ms ease; }
  .usr-done-close:hover { background: var(--jnl-hover); color: var(--jnl-text); }
  .usr-done-close:focus-visible { outline: 2px solid var(--jnl-primary); outline-offset: 2px; }
  .usr-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: .75rem 1.5rem; margin: .95rem 0 0; padding: .85rem 0 0; border-top: 1px solid var(--jnl-border); }
  .usr-facts dt { font-size: .72rem; font-weight: 600; color: var(--jnl-text-3); margin-bottom: .2rem; }
  .usr-facts dd { margin: 0; font-size: .875rem; color: var(--jnl-text); overflow-wrap: anywhere; }

  /* Toolbar: status tabs + search */
  .usr-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem 1rem; padding: .75rem 1rem; border-bottom: 1px solid var(--jnl-border); }
  .usr-tabs { display: flex; gap: .25rem; overflow-x: auto; scrollbar-width: none; margin: -.15rem; padding: .15rem; }
  .usr-tabs::-webkit-scrollbar { display: none; }
  .usr-tab { display: inline-flex; align-items: center; gap: .45rem; height: 34px; padding: 0 .8rem; border-radius: 9px; font-size: .85rem; font-weight: 600; color: var(--jnl-text-2); text-decoration: none; white-space: nowrap; transition: background-color 150ms ease, color 150ms ease; }
  .usr-tab:hover { background: var(--jnl-hover); color: var(--jnl-text); }
  .usr-tab:focus-visible { outline: 2px solid var(--jnl-primary); outline-offset: 1px; }
  .usr-tab.is-current { background: var(--jnl-primary-soft); color: var(--jnl-primary); }
  .usr-tab-count { font-size: .74rem; font-weight: 600; color: var(--jnl-text-3); font-variant-numeric: tabular-nums; }
  .usr-tab.is-current .usr-tab-count { color: inherit; opacity: .8; }
  .usr-search { position: relative; flex: 0 1 300px; min-width: 200px; margin: 0; }
  .usr-search i { position: absolute; left: .7rem; top: 50%; transform: translateY(-50%); color: var(--jnl-text-3); font-size: 1.05rem; pointer-events: none; }
  .usr .usr-search .jnl-input { padding-left: 2.1rem; }

  /* Table */
  /* No clipping: the row menu is positioned inside the card (a fixed menu would be offset by the dark-mode backdrop-filter). Narrow widths switch to cards instead of scrolling. */
  .usr-table-wrap { overflow: visible; }
  .usr-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  .usr-table th { font-size: .74rem; font-weight: 600; color: var(--jnl-text-3); text-align: left; padding: .65rem 1rem; border-bottom: 1px solid var(--jnl-border); white-space: nowrap; background: var(--jnl-surface-2); }
  .usr-table td { padding: .8rem 1rem; border-bottom: 1px solid var(--jnl-border); vertical-align: middle; color: var(--jnl-text-2); }
  .usr-table tbody tr { transition: background-color 120ms ease; }
  .usr-table tbody tr:hover { background: var(--jnl-hover); }
  .usr-table tbody tr:last-child td { border-bottom: 0; }
  .usr-table tr.is-muted .usr-person, .usr-table tr.is-muted .usr-chips { opacity: .6; }
  .usr-sort { color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: .15rem; }
  .usr-sort:hover { color: var(--jnl-primary); }
  .usr-col-actions { width: 1%; white-space: nowrap; text-align: right; }
  .usr-col-seen { white-space: nowrap; }

  .usr-person { display: flex; align-items: center; gap: .8rem; min-width: 0; }
  .usr-avatar { flex: none; width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; font-size: .78rem; font-weight: 700; letter-spacing: .02em; background: var(--jnl-primary-soft); color: var(--jnl-primary); }
  .usr-avatar.is-sm { width: 32px; height: 32px; font-size: .7rem; }
  .usr-person-text { min-width: 0; }
  .usr-name { font-weight: 600; color: var(--jnl-text); display: flex; align-items: center; gap: .4rem; flex-wrap: wrap; line-height: 1.3; }
  .usr-email { font-size: .82rem; color: var(--jnl-text-3); overflow-wrap: anywhere; }
  .usr-meta { font-size: .76rem; color: var(--jnl-text-2); display: inline-flex; align-items: center; gap: .25rem; margin-top: .15rem; }
  .usr-you { font-size: .66rem; font-weight: 700; padding: .05rem .45rem; border-radius: 99px; background: var(--jnl-primary-soft); color: var(--jnl-primary); }
  .usr-dim { color: var(--jnl-text-3); }

  .usr-chips { display: flex; flex-wrap: wrap; gap: .3rem; }
  .usr-chip { display: inline-flex; align-items: center; font-size: .76rem; font-weight: 600; padding: .14rem .55rem; border-radius: 7px; background: var(--jnl-surface-2); border: 1px solid var(--jnl-border); color: var(--jnl-text-2); white-space: nowrap; }
  .usr-chip.is-strong { background: var(--jnl-primary-soft); border-color: transparent; color: var(--jnl-primary); }
  .usr-chip.is-legacy { border-style: dashed; }
  .usr-chip.is-warn { background: var(--jnl-warning-soft); border-color: transparent; color: var(--jnl-warning); }

  .usr-status { display: inline-flex; align-items: center; gap: .4rem; font-size: .76rem; font-weight: 600; padding: .18rem .6rem; border-radius: 99px; white-space: nowrap; }
  .usr-status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
  .usr-status.is-active { background: var(--jnl-success-soft); color: var(--jnl-success); }
  .usr-status.is-invited { background: var(--jnl-primary-soft); color: var(--jnl-primary); }
  .usr-status.is-expired, .usr-status.is-pending, .usr-status.is-unused { background: var(--jnl-warning-soft); color: var(--jnl-warning); }
  .usr-status.is-deactivated { background: var(--jnl-void-soft); color: var(--jnl-void); }
  .usr-status-note { font-size: .74rem; color: var(--jnl-text-3); margin-top: .25rem; white-space: nowrap; }

  .usr-actions { display: inline-flex; align-items: center; gap: .35rem; justify-content: flex-end; }
  .usr-actions form { margin: 0; }
  .usr-more { width: 32px; height: 32px; border-radius: 8px; border: 1px solid transparent; background: transparent; color: var(--jnl-text-2); display: grid; place-items: center; font-size: 1.25rem; cursor: pointer; transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease; }
  .usr-more:hover, .usr-more[aria-expanded="true"] { background: var(--jnl-surface); border-color: var(--jnl-border-strong); color: var(--jnl-text); }
  .usr-more:focus-visible { outline: 2px solid var(--jnl-primary); outline-offset: 2px; }
  .usr-menu { min-width: 220px; padding: .35rem; border-radius: 12px; border: 1px solid var(--jnl-border); box-shadow: 0 12px 32px rgba(15, 23, 42, .14); }
  .usr-menu form { margin: 0; }
  .usr-menu .dropdown-item { display: flex; flex-wrap: wrap; align-items: center; gap: .55rem; border-radius: 8px; padding: .5rem .65rem; font-size: .85rem; width: 100%; }
  .usr-menu .dropdown-item i { font-size: 1.05rem; color: var(--jnl-text-3); }
  .usr-menu .dropdown-item small { flex-basis: 100%; padding-left: 1.6rem; font-size: .72rem; color: var(--jnl-text-3); margin-top: -.2rem; }
  .usr-menu .dropdown-item.is-danger, .usr-menu .dropdown-item.is-danger i { color: var(--jnl-danger); }
  .usr-menu .dropdown-item:disabled { opacity: .55; }

  .usr-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .7rem 1rem; border-top: 1px solid var(--jnl-border); font-size: .82rem; color: var(--jnl-text-3); }
  .usr-foot .pagination { margin: 0; }

  /* Notes inside dialogs */
  .usr-note { display: flex; gap: .7rem; padding: .8rem .95rem; border-radius: 12px; background: var(--jnl-surface-2); border: 1px solid var(--jnl-border); }
  .usr-note > i { font-size: 1.2rem; color: var(--jnl-success); flex: none; margin-top: .05rem; }
  .usr-note.is-warning { background: var(--jnl-warning-soft); border-color: transparent; }
  .usr-note.is-warning > i { color: var(--jnl-warning); }
  .usr-note.is-info { background: var(--jnl-primary-soft); border-color: transparent; }
  .usr-note.is-info > i { color: var(--jnl-primary); }
  .usr-note strong { display: block; font-size: .86rem; color: var(--jnl-text); margin-bottom: .1rem; }
  .usr-note p { margin: 0 0 .35rem; font-size: .82rem; color: var(--jnl-text-2); line-height: 1.5; }
  .usr-note p:last-child { margin-bottom: 0; }
  .usr-link { font-size: .82rem; font-weight: 600; color: var(--jnl-primary); text-decoration: none; display: inline-flex; align-items: center; gap: .15rem; }
  .usr-link:hover { text-decoration: underline; text-underline-offset: 3px; color: var(--jnl-primary-hover); }

  /* Dialogs */
  .usr-dialog.is-wide { width: min(620px, calc(100vw - 24px)); }
  .usr-dialog form { display: flex; flex-direction: column; max-height: min(88vh, 860px); margin: 0; }
  .usr-dialog .jnl-dialog-body { overflow-y: auto; gap: 1.1rem; }
  .usr-dialog fieldset { border: 0; padding: 0; margin: 0; min-width: 0; }
  .usr-dialog fieldset[hidden] { display: none; }
  .usr-dialog .jnl-help { font-size: .76rem; color: var(--jnl-text-3); margin: .45rem 0 0; }
  .usr-legend { float: none; width: auto; font-size: .74rem; font-weight: 600; color: var(--jnl-text-2); margin: 0 0 .45rem; padding: 0; display: flex; gap: .4rem; align-items: baseline; }
  .usr-optional { font-weight: 400; color: var(--jnl-text-3); font-size: .72rem; }
  .usr-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .85rem; }
  .usr-span-2 { grid-column: 1 / -1; }

  .usr-seg { display: grid; grid-template-columns: 1fr 1fr; gap: .3rem; padding: .3rem; border-radius: 12px; background: var(--jnl-surface-2); border: 1px solid var(--jnl-border); }
  .usr-seg-opt { margin: 0; cursor: pointer; }
  .usr-seg-opt input { position: absolute; opacity: 0; pointer-events: none; }
  .usr-seg-opt span { display: flex; align-items: center; justify-content: center; gap: .4rem; min-height: 38px; padding: .3rem .6rem; border-radius: 9px; font-size: .84rem; font-weight: 600; color: var(--jnl-text-2); text-align: center; transition: background-color 150ms ease, color 150ms ease, box-shadow 150ms ease; }
  .usr-seg-opt:hover span { color: var(--jnl-text); }
  .usr-seg-opt input:checked + span { background: var(--jnl-surface-solid); color: var(--jnl-text); box-shadow: 0 1px 2px rgba(15, 23, 42, .08), 0 2px 8px rgba(15, 23, 42, .06); }
  .usr-seg-opt input:focus-visible + span { outline: 2px solid var(--jnl-primary); outline-offset: 1px; }

  .usr-picker { border: 1px solid var(--jnl-border-strong); border-radius: 12px; overflow: hidden; }
  .usr-picker-search { position: relative; border-bottom: 1px solid var(--jnl-border); }
  .usr-picker-search i { position: absolute; left: .75rem; top: 50%; transform: translateY(-50%); color: var(--jnl-text-3); }
  .usr-dialog .usr-picker-search .jnl-input { border: 0; border-radius: 0; padding-left: 2.2rem; box-shadow: none; }
  .usr-picker-list { max-height: 248px; overflow-y: auto; padding: .3rem; overscroll-behavior: contain; }
  .usr-pick { display: flex; align-items: center; gap: .7rem; padding: .5rem .6rem; margin: 0; border-radius: 9px; cursor: pointer; transition: background-color 120ms ease; }
  .usr-pick[hidden] { display: none; }
  .usr-pick:hover { background: var(--jnl-hover); }
  .usr-pick input { position: absolute; opacity: 0; pointer-events: none; }
  .usr-pick:has(input:checked) { background: var(--jnl-primary-soft); }
  .usr-pick:has(input:checked) .usr-avatar { background: var(--jnl-primary); color: #fff; }
  .usr-pick:has(input:focus-visible) { outline: 2px solid var(--jnl-primary); outline-offset: -2px; }
  .usr-pick-text { display: flex; flex-direction: column; min-width: 0; flex: 1; }
  .usr-pick-name { font-size: .86rem; font-weight: 600; color: var(--jnl-text); }
  .usr-pick-sub { font-size: .76rem; color: var(--jnl-text-3); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .usr-picker-none { margin: 0; padding: 1rem; text-align: center; font-size: .82rem; color: var(--jnl-text-3); }
  .jnl-tag.is-warn { background: var(--jnl-warning-soft); color: var(--jnl-warning); border-color: transparent; }

  .usr-check { display: flex; align-items: flex-start; gap: .5rem; margin: .6rem 0 0; font-size: .82rem; color: var(--jnl-text-2); cursor: pointer; }
  .usr-check input { margin-top: .15rem; width: 16px; height: 16px; accent-color: var(--jnl-primary); flex: none; }
  .usr-check:has(input:disabled) { opacity: .5; cursor: not-allowed; }

  .usr-roles { display: grid; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr)); gap: .5rem; }
  .usr-role { position: relative; display: flex; flex-direction: column; gap: .1rem; padding: .65rem .8rem .65rem 2.3rem; margin: 0; border: 1px solid var(--jnl-border-strong); border-radius: 10px; background: var(--jnl-surface-solid); cursor: pointer; transition: border-color 150ms ease, background-color 150ms ease; }
  .usr-role:hover { border-color: var(--jnl-text-3); }
  .usr-role input { position: absolute; left: .8rem; top: .8rem; width: 16px; height: 16px; margin: 0; accent-color: var(--jnl-primary); cursor: pointer; }
  .usr-role:has(input:checked) { border-color: var(--jnl-primary); background: var(--jnl-primary-soft); }
  .usr-role:has(input:focus-visible) { outline: 2px solid var(--jnl-primary); outline-offset: 2px; }
  .usr-role-name { font-size: .86rem; font-weight: 600; color: var(--jnl-text); overflow-wrap: anywhere; }
  .usr-role-sub { font-size: .72rem; color: var(--jnl-text-3); }

  .usr-dialog-foot { justify-content: space-between; align-items: center; gap: 1rem; }
  .usr-summary { margin: 0; font-size: .8rem; color: var(--jnl-text-2); flex: 1; min-width: 0; }
  .usr-foot-actions { display: flex; gap: .5rem; flex: none; }

  html body[data-theme="dark"] .usr-menu { background: #111827; border-color: var(--jnl-border-strong); box-shadow: 0 12px 32px rgba(0, 0, 0, .5); }
  html body[data-theme="dark"] .usr-menu .dropdown-item { color: var(--jnl-text-2); }
  html body[data-theme="dark"] .usr-menu .dropdown-item:hover { background: rgba(255, 255, 255, .06); color: var(--jnl-text); }
  html body[data-theme="dark"] .usr-menu .dropdown-item.is-danger { color: var(--jnl-danger); }
  html body[data-theme="dark"] .usr-seg-opt input:checked + span { background: rgba(255, 255, 255, .08); box-shadow: none; }
  html body[data-theme="dark"] .usr-pick:has(input:checked) .usr-avatar { color: #0B1220; }
  html body[data-theme="dark"] .usr-table th { background: rgba(255, 255, 255, .025); }

  /* Narrow desktops and tablets: drop "Last seen", resend becomes an icon button */
  @media (max-width: 1199.98px) {
    .usr-resend-label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .usr-actions .jnl-btn-sm { width: 32px; padding: 0; }
  }
  @media (min-width: 768px) and (max-width: 991.98px) {
    .usr-col-seen { display: none; }
  }

  /* Phones: rows become stacked cards */
  @media (max-width: 767.98px) {
    .usr-toolbar { padding: .65rem .75rem; }
    .usr-search { flex: 1 1 100%; }
    .usr-table thead { display: none; }
    .usr-table, .usr-table tbody { display: block; }
    .usr-table-wrap { overflow-x: visible; }
    .usr-table td.usr-cell-person, .usr-person-text { min-width: 0; }
    .usr-tabs { flex-wrap: wrap; overflow: visible; }
    .usr-tab { height: 32px; padding: 0 .6rem; gap: .3rem; font-size: .8rem; }
    .usr-table tr { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .55rem .75rem; padding: .9rem .9rem; border-bottom: 1px solid var(--jnl-border); }
    .usr-table tbody tr:last-child { border-bottom: 0; }
    .usr-table td { display: block; padding: 0; border: 0; }
    .usr-cell-person { grid-column: 1; grid-row: 1; }
    .usr-col-actions { grid-column: 2; grid-row: 1; align-self: start; }
    .usr-actions .jnl-btn-sm { display: none; }
    .usr-table td.usr-cell-roles, .usr-table td.usr-cell-status, .usr-table td.usr-col-seen { grid-column: 1 / -1; display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; padding-left: calc(38px + .8rem); }
    .usr-table td.usr-cell-roles::before, .usr-table td.usr-cell-status::before, .usr-table td.usr-col-seen::before { content: attr(data-label); font-size: .72rem; font-weight: 600; color: var(--jnl-text-3); width: 4.6rem; flex: none; }
    .usr-status-note { margin: 0; }
    .usr-grid { grid-template-columns: 1fr; }
    .usr-seg { grid-template-columns: 1fr; }
    .usr-dialog-foot { flex-direction: column; align-items: stretch; }
    .usr-foot-actions .jnl-btn { flex: 1; }
    .usr-done { padding-right: 2.6rem; }
  }
  /* The resend action moves into the menu on phones */
  .usr-menu .usr-menu-resend { display: none; }
  @media (max-width: 767.98px) { .usr-menu .usr-menu-resend { display: block; } }

  @media (prefers-reduced-motion: reduce) {
    .usr *, .usr-dialog * { transition: none !important; }
  }
</style>
