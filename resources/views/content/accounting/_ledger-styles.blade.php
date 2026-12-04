{{-- Shared by the trial balance and account ledger pages. Needs _journal-styles first. --}}
<style>
  .jnl-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem; margin-bottom: 1rem; }
  .jnl-tile { padding: 1rem 1.15rem; display: flex; flex-direction: column; gap: .2rem; min-width: 0; }
  .jnl-tile-label { font-size: .74rem; font-weight: 600; color: var(--jnl-text-3); display: flex; align-items: center; gap: .4rem; }
  .jnl-tile-label i { font-size: 1rem; }
  .jnl-tile-value { font-size: 1.45rem; font-weight: 700; letter-spacing: -.02em; color: var(--jnl-text); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
  .jnl-tile-value small { font-size: .72rem; font-weight: 600; color: var(--jnl-text-3); margin-left: .2rem; letter-spacing: 0; }
  .jnl-tile-meta { font-size: .78rem; color: var(--jnl-text-3); }
  .jnl-tile.is-dr .jnl-tile-label i { color: var(--jnl-debit); }
  .jnl-tile.is-cr .jnl-tile-label i { color: var(--jnl-credit); }
  .jnl-tile.is-ok .jnl-tile-label i, .jnl-tile.is-ok .jnl-tile-value { color: var(--jnl-success); }
  .jnl-tile.is-bad .jnl-tile-label i, .jnl-tile.is-bad .jnl-tile-value { color: var(--jnl-danger); }

  .ldg-filters { display: grid; gap: .6rem; padding: .85rem; margin-bottom: 1rem; align-items: end; }
  .jnl-filter-actions { display: flex; gap: .4rem; }
  .ldg-check { display: inline-flex; align-items: center; gap: .45rem; font-size: .82rem; color: var(--jnl-text-2); padding-bottom: .55rem; white-space: nowrap; cursor: pointer; }
  .ldg-check input { width: 1rem; height: 1rem; accent-color: var(--jnl-primary); }

  .jnl-table-wrap { overflow-x: auto; }
  .jnl-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  .jnl-table th { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--jnl-text-3); text-align: left; padding: .7rem 1rem; border-bottom: 1px solid var(--jnl-border); background: var(--jnl-surface-2); white-space: nowrap; }
  .jnl-table th.is-num { text-align: right; }
  .jnl-table td { padding: .75rem 1rem; border-bottom: 1px solid var(--jnl-border); vertical-align: top; color: var(--jnl-text-2); }
  .jnl-table tbody tr[data-href] { transition: background-color 120ms ease; cursor: pointer; }
  .jnl-table tbody tr[data-href]:hover { background: var(--jnl-hover); }
  .jnl-entry-no { font-family: var(--jnl-mono); font-size: .82rem; font-weight: 600; color: var(--jnl-text); text-decoration: none; white-space: nowrap; }
  .jnl-entry-no:hover { color: var(--jnl-primary); }
  .jnl-date { white-space: nowrap; color: var(--jnl-text-2); }
  .jnl-memo { color: var(--jnl-text); font-weight: 500; max-width: 46ch; }
  .jnl-memo-meta { display: flex; gap: .4rem; flex-wrap: wrap; margin-top: .3rem; align-items: center; font-size: .76rem; color: var(--jnl-text-3); }
  .jnl-ref { font-size: .74rem; color: var(--jnl-text-3); font-family: var(--jnl-mono); }
  .jnl-amt.is-dr { color: var(--jnl-debit); }
  .jnl-amt.is-cr { color: var(--jnl-credit); }
  .jnl-amt.is-neg { color: var(--jnl-danger); }

  .jnl-foot { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .8rem 1rem; border-top: 1px solid var(--jnl-border); font-size: .82rem; color: var(--jnl-text-3); flex-wrap: wrap; }
  .jnl-pager { display: flex; gap: .25rem; align-items: center; }
  .jnl-pager a, .jnl-pager span { min-width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; font-size: .82rem; font-weight: 600; color: var(--jnl-text-2); text-decoration: none; padding: 0 .45rem; transition: background-color 120ms ease, color 120ms ease; }
  .jnl-pager a:hover { background: var(--jnl-hover); color: var(--jnl-primary); }
  .jnl-pager .is-current { background: var(--jnl-primary-soft); color: var(--jnl-primary); }
  .jnl-pager .is-disabled { opacity: .35; }
  .jnl-pager i { font-size: 1.1rem; }

  @media (max-width: 767.98px) {
    .jnl-tiles { grid-template-columns: 1fr; gap: .6rem; }
    .jnl-tile { flex-direction: row; flex-wrap: wrap; align-items: baseline; justify-content: space-between; padding: .8rem 1rem; }
    .jnl-tile-value { font-size: 1.15rem; }
    .jnl-tile-meta { width: 100%; }
    .ldg-filters { grid-template-columns: 1fr 1fr !important; }
    .ldg-filters .ldg-wide, .jnl-filter-actions { grid-column: 1 / -1; }
    .jnl-filter-actions .sp-button { flex: 1; }
  }

  @media print {
    .layout-menu, .layout-navbar, .ldg-filters, .jnl-help, .sp-page-header .sp-actions, .jnl-pager { display: none !important; }
    .jnl-card { box-shadow: none !important; border-color: #ccc !important; }
  }
</style>
