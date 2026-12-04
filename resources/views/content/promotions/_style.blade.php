<style>
  .pr-steps { display: flex; flex-wrap: wrap; gap: .35rem 1.25rem; margin: 0 0 1rem; padding: 0; list-style: none; font-size: .8125rem; color: var(--tk-ink-3); }
  .pr-steps li { display: flex; align-items: center; gap: .45rem; }
  .pr-steps .dot { width: 1.5rem; height: 1.5rem; border-radius: 50%; display: grid; place-items: center; font-size: .75rem; font-weight: 700; background: var(--tk-surface-2); color: var(--tk-ink-2); border: 1px solid var(--tk-border); }
  .pr-steps [aria-current] { color: var(--tk-ink); font-weight: 600; }
  .pr-steps [aria-current] .dot { background: var(--tk-primary); border-color: var(--tk-primary); color: #fff; }
  .pr-steps .is-done .dot { background: var(--tk-ok-soft); border-color: transparent; color: var(--tk-ok); }

  .sp-page > .sp-note, .sp-page > .sp-stats { margin-bottom: 1rem; }
  .sp-page > .sp-box + .sp-box { margin-top: 1rem; }

  .pr-map { width: 100%; border-collapse: collapse; }
  .pr-map th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); text-align: left; padding: 0 .75rem .5rem; }
  .pr-map td { padding: .6rem .75rem; border-top: 1px solid var(--tk-border); vertical-align: middle; }
  .pr-map .cls { font-weight: 700; color: var(--tk-ink); }
  .pr-map .sub { display: block; font-size: .75rem; color: var(--tk-ink-3); font-weight: 400; }
  .pr-map .arrow { color: var(--tk-ink-3); width: 2rem; text-align: center; font-size: 1.1rem; }
  .pr-map select.sp-ctl { min-width: 13rem; max-width: 100%; }
  .pr-map tr.is-skip .cls, .pr-map tr.is-skip .sub { opacity: .55; }
  .pr-map .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

  .pr-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--tk-border); }
  .pr-foot p { margin: 0; font-size: .8125rem; color: var(--tk-ink-2); }

  .pr-runs { width: 100%; border-collapse: collapse; font-size: .875rem; }
  .pr-runs th { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); text-align: left; padding: 0 .75rem .5rem; white-space: nowrap; }
  .pr-runs td { padding: .6rem .75rem; border-top: 1px solid var(--tk-border); vertical-align: middle; color: var(--tk-ink-2); }
  .pr-runs td strong { color: var(--tk-ink); }
  .pr-runs .num { text-align: right; font-variant-numeric: tabular-nums; }
  .pr-runs a.row-link { color: var(--tk-ink); font-weight: 600; text-decoration: none; }
  .pr-runs a.row-link:hover { color: var(--tk-primary); }

  /* Review: one box per class */
  .pr-tools { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-bottom: 1rem; }
  .pr-tools .sp-search { flex: 1 1 16rem; position: relative; }
  .pr-tools .sp-search i { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); color: var(--tk-ink-3); }
  .pr-group header h2 .to { color: var(--tk-ink-3); font-weight: 600; }
  .pr-bulk { display: flex; flex-wrap: wrap; gap: .25rem; }
  .pr-list { list-style: none; margin: 0; padding: 0; }
  .pr-stu { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .5rem 1rem; align-items: center; padding: .55rem 0; border-top: 1px solid var(--tk-border); }
  .pr-stu:first-child { border-top: 0; }
  .pr-stu .who { min-width: 0; }
  .pr-stu .who strong { display: block; color: var(--tk-ink); font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pr-stu .who small { font-size: .75rem; color: var(--tk-ink-3); font-variant-numeric: tabular-nums; }
  .pr-stu.is-repeat { box-shadow: inset 3px 0 0 var(--tk-warn); padding-left: .6rem; }
  .pr-stu.is-finish { box-shadow: inset 3px 0 0 var(--tk-ok); padding-left: .6rem; }
  .pr-stu.is-exclude { box-shadow: inset 3px 0 0 var(--tk-ink-3); padding-left: .6rem; }
  .pr-stu.is-exclude .who { opacity: .55; }

  .pr-choice { display: inline-flex; border: 1px solid var(--tk-border); border-radius: 999px; padding: 2px; background: var(--tk-surface-2); }
  .pr-choice input { position: absolute; opacity: 0; pointer-events: none; }
  .pr-choice label { margin: 0; padding: .25rem .7rem; border-radius: 999px; font-size: .75rem; font-weight: 600; color: var(--tk-ink-2); cursor: pointer; white-space: nowrap; transition: background-color 140ms ease, color 140ms ease; }
  .pr-choice label:hover { color: var(--tk-ink); }
  .pr-choice input:focus-visible + label { outline: 2px solid var(--tk-primary); outline-offset: 1px; }
  .pr-choice input[value="promote"]:checked + label { background: var(--tk-primary); color: #fff; }
  .pr-choice input[value="repeat"]:checked + label { background: var(--tk-warn-soft); color: var(--tk-warn); }
  .pr-choice input[value="graduate"]:checked + label { background: var(--tk-ok-soft); color: var(--tk-ok); }
  .pr-choice input[value="exclude"]:checked + label { background: var(--tk-surface); color: var(--tk-ink); box-shadow: 0 0 0 1px var(--tk-border); }

  .pr-exit { display: flex; gap: .5rem; align-items: flex-start; margin: 0 0 .5rem; padding: .55rem .75rem; border-radius: var(--tk-radius); background: var(--tk-ok-soft); font-size: .8125rem; color: var(--tk-ink-2); }
  .pr-exit i { color: var(--tk-ok); font-size: 1rem; margin-top: .05rem; }
  .pr-exit b { color: var(--tk-ink); }
  .pr-done { margin: .25rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }

  .pr-bar { position: sticky; bottom: .75rem; z-index: 5; margin-top: 1rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .75rem 1rem; border-radius: var(--tk-radius); background: var(--tk-surface); border: 1px solid var(--tk-border); box-shadow: 0 8px 24px rgba(15, 23, 42, .12); }
  .pr-tally { display: flex; flex-wrap: wrap; gap: .35rem 1rem; font-size: .8125rem; color: var(--tk-ink-2); }
  .pr-tally b { color: var(--tk-ink); font-variant-numeric: tabular-nums; }

  .pr-sum { list-style: none; margin: 0 0 1rem; padding: 0; display: grid; gap: .35rem; }
  .pr-sum li { display: flex; justify-content: space-between; gap: 1rem; font-size: .875rem; color: var(--tk-ink-2); }
  .pr-sum li b { color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .pr-sum li.total { padding-top: .4rem; border-top: 1px solid var(--tk-border); font-weight: 600; color: var(--tk-ink); }
  .pr-confirm { display: flex; gap: .6rem; align-items: flex-start; font-size: .875rem; color: var(--tk-ink); }
  .pr-confirm input { margin-top: .2rem; width: 1rem; height: 1rem; flex: none; }

  @media (max-width: 575.98px) {
    .pr-map thead { display: none; }
    .pr-map tr { display: grid; grid-template-columns: 1fr auto; gap: .35rem .75rem; padding: .6rem 0; border-top: 1px solid var(--tk-border); }
    .pr-map td { border: 0; padding: 0; }
    .pr-map td.arrow { display: none; }
    .pr-map td.pick { grid-column: 1 / -1; }
    .pr-map select.sp-ctl { width: 100%; min-width: 0; }
    .pr-stu { grid-template-columns: 1fr; }
    .pr-choice { justify-self: start; }
    .pr-runs .hide-sm { display: none; }
  }
</style>
