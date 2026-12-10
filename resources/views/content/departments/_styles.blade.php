{{-- Departments module: the shared look comes from the SP page kit (sp-*, in glass.css); this file adds the dpt-* pieces. --}}
<style>
  /* Code badge used as the row "avatar" */
  .dpt-badge { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; flex-shrink: 0;
    background: var(--tk-primary-soft); color: var(--tk-primary-strong); font-weight: 700; font-size: .6875rem; letter-spacing: .02em; text-transform: uppercase; overflow: hidden; }
  .dpt-badge.lg { width: 56px; height: 56px; font-size: .8125rem; border-radius: 12px; }
  .dpt-badge.off { background: var(--tk-surface-2); color: var(--tk-ink-3); border: 1px solid var(--tk-border); }

  /* Segment control built from buttons (sp-seg styles links only) */
  .sp-seg button { display: inline-flex; align-items: center; gap: .35rem; height: 32px; padding: 0 .8rem; border: 0; border-radius: 7px; background: transparent;
    font-weight: 600; font-size: .8125rem; color: var(--tk-ink-2); transition: background-color 160ms ease, color 160ms ease; }
  .sp-seg button:hover { color: var(--tk-ink); }
  .sp-seg button[aria-pressed="true"] { background: var(--tk-raised); color: var(--tk-ink); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
  .sp-seg button:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  /* Progress toward the minimum number of active teachers */
  .dpt-meter { display: block; height: 6px; border-radius: 3px; background: var(--tk-surface-2); overflow: hidden; margin-top: .5rem; }
  .dpt-meter > span { display: block; height: 100%; background: var(--tk-primary); border-radius: 3px; }
  .dpt-gate { display: flex; gap: .85rem; align-items: flex-start; padding: .9rem 1.1rem; margin-bottom: 1rem; border-radius: var(--tk-radius);
    background: var(--tk-warn-soft); color: var(--tk-ink); border: 1px solid var(--tk-border); }
  .dpt-gate > i { font-size: 1.25rem; color: var(--tk-warn); margin-top: .05rem; }
  .dpt-gate strong { display: block; }
  .dpt-gate p { margin: .15rem 0 0; color: var(--tk-ink-2); }
  .dpt-gate .dpt-meter { max-width: 260px; background: var(--tk-surface); }
  .dpt-gate a { color: var(--tk-primary); font-weight: 600; text-decoration: none; }

  /* Member and subject lists inside the pane / show page */
  .dpt-people { list-style: none; margin: 0; padding: 0; display: grid; gap: .4rem; }
  .dpt-people li { display: grid; grid-template-columns: 32px minmax(0, 1fr) auto; gap: .65rem; align-items: center; padding: .45rem .5rem .45rem .6rem;
    border: 1px solid var(--tk-border); border-radius: 9px; background: var(--tk-surface-2); }
  .dpt-people .sp-ava { width: 32px; height: 32px; font-size: .6875rem; }
  .dpt-people strong { display: block; font-weight: 600; color: var(--tk-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .dpt-people .sub { display: block; font-size: .75rem; color: var(--tk-ink-3); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .dpt-people .end { display: inline-flex; align-items: center; gap: .35rem; }
  .dpt-x { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; padding: 0; border: 0; border-radius: 7px;
    background: transparent; color: var(--tk-ink-3); transition: background-color 160ms ease, color 160ms ease, transform 160ms var(--tk-ease); }
  .dpt-x:hover { background: var(--tk-bad-soft); color: var(--tk-bad); }
  .dpt-x:active { transform: scale(.94); }
  .dpt-x:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 1px; }

  .dpt-tags { display: flex; flex-wrap: wrap; gap: .4rem; margin: 0; padding: 0; list-style: none; }
  .dpt-tags li { display: inline-flex; align-items: center; gap: .15rem; height: 28px; padding: 0 .2rem 0 .6rem; border-radius: 7px;
    background: var(--tk-surface-2); border: 1px solid var(--tk-border); color: var(--tk-ink); font-size: .8125rem; font-weight: 500; }
  .dpt-tags li.ro { padding-right: .6rem; }
  .dpt-tags .code { color: var(--tk-ink-3); font-size: .75rem; margin-left: .2rem; }
  .dpt-tags .dpt-x { width: 22px; height: 22px; border-radius: 5px; }

  .dpt-sect-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .55rem; }
  .dpt-sect-head h3 { margin: 0 !important; }
  .dpt-add { display: inline-flex; align-items: center; gap: .25rem; padding: .2rem .45rem; border: 0; border-radius: 6px; background: transparent;
    color: var(--tk-primary); font-weight: 600; font-size: .8125rem; transition: background-color 160ms ease; }
  .dpt-add:hover { background: var(--tk-primary-soft); }
  .dpt-add:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 1px; }

  .dpt-hod { display: flex; align-items: center; gap: .75rem; padding: .7rem .8rem; border-radius: 10px; border: 1px solid var(--tk-border); background: var(--tk-surface-2); }
  .dpt-hod > span:nth-child(2) { flex: 1 1 auto; min-width: 0; }
  .dpt-hod strong { display: block; color: var(--tk-ink); }
  .dpt-hod .sub { display: block; font-size: .75rem; color: var(--tk-ink-3); }
  .dpt-hod.none { border-style: dashed; background: transparent; }
  .dpt-hod.none .ico { display: inline-flex; width: 32px; height: 32px; align-items: center; justify-content: center; border-radius: 50%; background: var(--tk-surface-2); color: var(--tk-ink-3); }

  /* Picker list inside the add-teachers / subjects modals */
  .dpt-pickwrap { max-height: 46vh; overflow: auto; margin-top: .6rem; padding-right: .15rem; }
  .dpt-picktools { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; }
  .dpt-picktools .sp-search { flex: 1 1 220px; }
  .sp-pick.is-locked { opacity: .7; }
  .sp-pick.is-locked .sp-pick-head { cursor: default; }
  .dpt-grp { margin: .35rem 0 0; font-size: .6875rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--tk-ink-3); }
  .dpt-grp:first-child { margin-top: 0; }
  .dpt-more { justify-self: start; display: inline-flex; align-items: center; gap: .3rem; margin-top: .15rem; padding: .35rem .1rem; border: 0; background: none; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-2); cursor: pointer; }
  .dpt-more:hover { color: var(--tk-ink); }
  .dpt-more:focus-visible { outline: 2px solid var(--brand-500, #2563eb); outline-offset: 2px; border-radius: 4px; }
  .dpt-more .bx { transition: transform 160ms ease; }
  .dpt-more[aria-expanded="true"] .bx { transform: rotate(180deg); }
  .dpt-loading { padding: 1.5rem 0; text-align: center; color: var(--tk-ink-3); }

  .dpt-modal-name { font-weight: 700; color: var(--tk-ink); }

  @media (max-width: 767.98px) {
    .sp-seg button { flex: 1 1 0; justify-content: center; }
  }
  @media (max-width: 575.98px) {
    .dpt-gate { flex-direction: column; gap: .4rem; }
    .dpt-gate .dpt-meter { max-width: none; }
  }
</style>
