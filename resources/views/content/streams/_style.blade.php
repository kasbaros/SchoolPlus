<style>
  .sp-page > .sp-note { margin-bottom: 1rem; }
  .sp-page > .sp-box + .sp-box, .sp-page > form + .sp-box { margin-top: 1rem; }

  .st-levels { display: flex; flex-wrap: wrap; gap: .35rem; margin: 0 0 1rem; padding: 0; list-style: none; }
  .st-levels a { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .8rem; border-radius: 999px; border: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink-2); font-size: .8125rem; font-weight: 600; text-decoration: none; }
  .st-levels a:hover { color: var(--tk-ink); border-color: var(--tk-ink-3); }
  .st-levels a[aria-current] { background: var(--tk-primary); border-color: var(--tk-primary); color: #fff; }
  .st-levels a small { font-weight: 500; opacity: .75; }

  .st-tools { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-bottom: 1rem; }
  .st-tools .sp-search { flex: 1 1 16rem; position: relative; }
  .st-tools .sp-search i { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); color: var(--tk-ink-3); }

  .st-board { display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: 1rem; align-items: start; }
  .st-col { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); display: flex; flex-direction: column; min-width: 0; }
  .st-col { transition: border-color 160ms ease, box-shadow 160ms ease; }
  .st-col.is-target { border-color: var(--tk-primary); box-shadow: 0 0 0 1px var(--tk-primary); }
  .st-col > header { display: flex; align-items: flex-start; justify-content: space-between; gap: .5rem; padding: .75rem .9rem; border-bottom: 1px solid var(--tk-border); }
  .st-col h2 { margin: 0; font-size: .9375rem; font-weight: 700; color: var(--tk-ink); }
  .st-col .meta { display: block; font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .st-count { font-size: 1.25rem; font-weight: 700; color: var(--tk-ink); font-variant-numeric: tabular-nums; line-height: 1.1; text-align: right; white-space: nowrap; }
  .st-count .delta { display: block; font-size: .75rem; font-weight: 600; }
  .st-count .delta.up { color: var(--tk-ok); }
  .st-count .delta.down { color: var(--tk-warn); }
  .st-col .sel { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .4rem .9rem; border-bottom: 1px solid var(--tk-border); font-size: .75rem; color: var(--tk-ink-3); }
  .st-col .sel label { display: inline-flex; align-items: center; gap: .4rem; margin: 0; cursor: pointer; font-weight: 600; color: var(--tk-ink-2); }

  .st-list { list-style: none; margin: 0; padding: .25rem 0; max-height: 28rem; overflow-y: auto; }
  .st-list li label { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: .6rem; align-items: center; margin: 0; padding: .4rem .9rem; cursor: pointer; }
  .st-list li label:hover { background: var(--tk-surface-2); }
  .st-list input[type="checkbox"], .st-col .sel input { width: 1rem; height: 1rem; flex: none; accent-color: var(--tk-primary); }
  .st-list .who { min-width: 0; }
  .st-list .who strong { display: block; font-size: .8125rem; font-weight: 600; color: var(--tk-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .st-list .who small { font-size: .6875rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .st-list .g { font-size: .6875rem; font-weight: 700; color: var(--tk-ink-3); }
  .st-list li.is-on label { background: var(--tk-primary-soft, var(--tk-surface-2)); box-shadow: inset 3px 0 0 var(--tk-primary); }
  .st-col .none { margin: 0; padding: 1rem .9rem; font-size: .8125rem; color: var(--tk-ink-3); }

  .st-bar { position: sticky; bottom: .75rem; z-index: 5; margin-top: 1rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .75rem 1rem; border-radius: var(--tk-radius); background: var(--tk-surface); border: 1px solid var(--tk-border); box-shadow: 0 8px 24px rgba(15, 23, 42, .12); }
  .st-bar .picked { font-size: .875rem; color: var(--tk-ink-2); }
  .st-bar .picked b { color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .st-bar .picked { display: flex; align-items: center; gap: .6rem; }
  .st-clear { border: 0; background: none; padding: 0; font-size: .8125rem; font-weight: 600; color: var(--tk-primary); text-decoration: underline; text-underline-offset: 2px; cursor: pointer; }
  .st-bar .go { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
  .st-bar .lbl { font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .st-target { display: inline-flex; flex-direction: column; align-items: flex-start; gap: .05rem; min-width: 7.5rem; padding: .4rem .8rem; border-radius: var(--tk-radius); border: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink); text-align: left; cursor: pointer; transition: transform 160ms cubic-bezier(.23, 1, .32, 1), border-color 160ms ease, background-color 160ms ease; }
  .st-target .nm { font-size: .8125rem; font-weight: 700; }
  .st-target .nums { font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .st-target:not(:disabled):hover, .st-target:not(:disabled):focus-visible { border-color: var(--tk-primary); background: var(--tk-primary-soft, var(--tk-surface-2)); }
  .st-target:not(:disabled) .nums { color: var(--tk-primary); font-weight: 600; }
  .st-target:not(:disabled):active { transform: scale(.97); }
  .st-target:disabled { cursor: default; opacity: .55; }

  .st-tabs { display: none; }

  .st-field { display: grid; gap: .3rem; margin-bottom: .85rem; }
  .st-field label { font-size: .8125rem; font-weight: 600; color: var(--tk-ink); margin: 0; }
  .st-field .sp-ctl { width: 100%; }
  .st-who { list-style: none; margin: 0 0 1rem; padding: 0; max-height: 12rem; overflow-y: auto; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .st-who li { display: flex; justify-content: space-between; gap: .75rem; padding: .4rem .7rem; border-top: 1px solid var(--tk-border); font-size: .8125rem; color: var(--tk-ink); }
  .st-who li:first-child { border-top: 0; }
  .st-who li span { color: var(--tk-ink-3); white-space: nowrap; }
  .st-warn { margin: 0 0 1rem; padding: .6rem .75rem; border-radius: var(--tk-radius); background: var(--tk-warn-soft); font-size: .8125rem; color: var(--tk-ink-2); }
  .st-warn strong { display: flex; align-items: center; gap: .4rem; color: var(--tk-ink); margin-bottom: .25rem; }
  .st-warn strong i { color: var(--tk-warn); }
  .st-warn ul { margin: 0; padding-left: 1.1rem; }
  .st-warn li + li { margin-top: .15rem; }

  .st-moves { width: 100%; border-collapse: collapse; font-size: .875rem; }
  .st-moves th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); text-align: left; padding: 0 .75rem .5rem; white-space: nowrap; }
  .st-moves td { padding: .6rem .75rem; border-top: 1px solid var(--tk-border); vertical-align: middle; color: var(--tk-ink-2); }
  .st-moves td strong { color: var(--tk-ink); }
  .st-moves td small { display: block; font-size: .75rem; color: var(--tk-ink-3); }
  .st-moves a { color: var(--tk-ink); font-weight: 600; text-decoration: none; }
  .st-moves a:hover { color: var(--tk-primary); }
  .st-moves tr.is-undone td { opacity: .6; }
  .st-moves td.act { text-align: right; white-space: nowrap; }
  .st-moves td.act form { margin: 0; }
  .st-undo { display: inline-flex; align-items: center; gap: .3rem; padding: .25rem .6rem; border-radius: var(--tk-radius); border: 1px solid var(--tk-border); background: var(--tk-surface); font-size: .75rem; font-weight: 600; color: var(--tk-ink-2); cursor: pointer; transition: transform 160ms cubic-bezier(.23, 1, .32, 1), border-color 160ms ease; }
  .st-undo:hover { border-color: var(--tk-ink-3); color: var(--tk-ink); }
  .st-undo:active { transform: scale(.97); }
  .st-undo:disabled { opacity: .6; cursor: default; }

  @media (max-width: 575.98px) {
    .st-bar { flex-direction: column; align-items: stretch; }
    .st-bar .go { display: grid; grid-template-columns: repeat(auto-fit, minmax(6.5rem, 1fr)); }
    .st-bar .lbl { grid-column: 1 / -1; }
    .st-target { min-width: 0; }
    .st-tabs { display: flex; gap: .25rem; margin-bottom: .75rem; padding: .25rem; border-radius: var(--tk-radius); background: var(--tk-surface-2); overflow-x: auto; }
    .st-tabs [role="tab"] { flex: 1 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; padding: .45rem .7rem; border: 0; border-radius: calc(var(--tk-radius) - 2px); background: none; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-2); white-space: nowrap; }
    .st-tabs [role="tab"] span { font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
    .st-tabs [aria-selected="true"] { background: var(--tk-surface); color: var(--tk-ink); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
    .st-col:not(.is-shown) { display: none; }
    .st-moves .hide-sm { display: none; }
  }
</style>
