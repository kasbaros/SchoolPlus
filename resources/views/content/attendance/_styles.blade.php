{{-- Attendance pages (overview, register, follow-ups). Colours come from the SP kit (--tk-*). --}}
<style>
  .at { --at-late: #b45309; --at-late-soft: #fef3c7; --at-exc: #1d4ed8; --at-exc-soft: #dbeafe; --at-half: #6d28d9; --at-half-soft: #ede9fe; }
  body[data-theme="dark"] .at { --at-late: #fbbf24; --at-late-soft: rgba(251,191,36,.14); --at-exc: #93c5fd; --at-exc-soft: rgba(147,197,253,.14); --at-half: #c4b5fd; --at-half-soft: rgba(196,181,253,.14); }
  .at .at-card { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .at .at-card > header { display: flex; flex-wrap: wrap; gap: .5rem 1rem; align-items: center; justify-content: space-between; padding: .9rem 1.1rem; border-bottom: 1px solid var(--tk-border); }
  .at .at-card h2 { margin: 0; font-size: 1rem; font-weight: 700; color: var(--tk-ink); }
  .at .at-sub { margin: .15rem 0 0; font-size: .8125rem; color: var(--tk-ink-3); }
  .at .at-muted { color: var(--tk-ink-3); }
  .at .num { font-variant-numeric: tabular-nums; }

  /* Notice banners: holiday, closed, already taken */
  .at .at-note { display: flex; gap: .75rem; align-items: flex-start; padding: .9rem 1.1rem; border-radius: var(--tk-radius); border: 1px solid var(--tk-border); background: var(--tk-surface-2); color: var(--tk-ink); margin-bottom: 1rem; }
  .at .at-note > i { font-size: 1.25rem; line-height: 1.2; color: var(--tk-ink-2); }
  .at .at-note strong { display: block; font-size: .9375rem; }
  .at .at-note p { margin: .15rem 0 0; font-size: .875rem; color: var(--tk-ink-2); }
  .at .at-note.is-warn { background: var(--tk-warn-soft); border-color: transparent; }
  .at .at-note.is-warn > i { color: var(--tk-warn); }
  .at .at-note.is-ok { background: var(--tk-ok-soft); border-color: transparent; }
  .at .at-note.is-ok > i { color: var(--tk-ok); }

  /* Status strip on the overview */
  .at .at-strip { display: grid; grid-template-columns: minmax(0, 1.6fr) repeat(3, minmax(0, 1fr)); margin-bottom: 1rem; }
  .at .at-strip > div { padding: 1rem 1.1rem; border-left: 1px solid var(--tk-border); min-width: 0; }
  .at .at-strip > div:first-child { border-left: 0; }
  .at .at-big { font-size: 1.35rem; font-weight: 700; line-height: 1.2; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
  .at .at-big small { font-size: .875rem; font-weight: 600; color: var(--tk-ink-3); }
  .at .at-lbl { font-size: .75rem; color: var(--tk-ink-3); margin-top: .2rem; }
  .at .at-bar { height: 6px; border-radius: 3px; background: var(--tk-surface-2); overflow: hidden; margin: .55rem 0 .4rem; }
  .at .at-bar span { display: block; height: 100%; background: var(--tk-ok); border-radius: 3px; }
  @media (max-width: 900px) { .at .at-strip { grid-template-columns: 1fr 1fr; } .at .at-strip > div:nth-child(3) { border-left: 0; } .at .at-strip > div:nth-child(n+3) { border-top: 1px solid var(--tk-border); } }

  .at .at-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 1rem; align-items: start; }
  @media (max-width: 1100px) { .at .at-grid { grid-template-columns: 1fr; } }
  .at .at-grid > aside { padding: 0; display: flex; flex-direction: column; gap: 1rem; }

  /* Tables */
  .at table.at-t { width: 100%; border-collapse: collapse; font-size: .875rem; }
  .at .at-t th { text-align: left; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); padding: .6rem 1.1rem; border-bottom: 1px solid var(--tk-border); white-space: nowrap; }
  .at .at-t td { padding: .7rem 1.1rem; border-bottom: 1px solid var(--tk-border); color: var(--tk-ink); vertical-align: middle; }
  .at .at-t tr:last-child td { border-bottom: 0; }
  .at .at-t .r { text-align: right; }
  .at .at-t tr.is-todo td { background: var(--tk-warn-soft); }
  .at .at-cls { font-weight: 600; }
  .at .at-pill { display: inline-flex; align-items: center; gap: .3rem; height: 22px; padding: 0 .5rem; border-radius: 99px; font-size: .75rem; font-weight: 600; white-space: nowrap; }
  .at .at-pill.ok { background: var(--tk-ok-soft); color: var(--tk-ok); }
  .at .at-pill.warn { background: var(--tk-warn-soft); color: var(--tk-warn); }
  .at .at-pill.plan { background: var(--at-half-soft); color: var(--at-half); }
  .at .at-pill.bad { background: var(--tk-bad-soft); color: var(--tk-bad); }
  .at .c-bad { color: var(--tk-bad); } .at .c-late { color: var(--at-late); } .at .c-ok { color: var(--tk-ok); }

  /* Lists in the side column */
  .at ul.at-list { list-style: none; margin: 0; padding: 0; }
  .at .at-list li { display: flex; gap: .75rem; align-items: center; padding: .7rem 1.1rem; border-bottom: 1px solid var(--tk-border); }
  .at .at-list li:last-child { border-bottom: 0; }
  .at .at-list .who { flex: 1; min-width: 0; }
  .at .at-list .who b { display: block; font-size: .875rem; font-weight: 600; color: var(--tk-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .at .at-list .who span { font-size: .75rem; color: var(--tk-ink-3); }
  .at .at-empty { padding: 1rem 1.1rem; font-size: .875rem; color: var(--tk-ink-3); margin: 0; }

  /* Trend: one bar per school day */
  .at .at-trend { display: flex; align-items: flex-end; gap: 6px; height: 120px; padding: 1rem 1.1rem .25rem; }
  .at .at-trend .d { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 4px; height: 100%; justify-content: flex-end; min-width: 0; }
  .at .at-trend .b { width: 100%; max-width: 22px; border-radius: 4px 4px 0 0; background: var(--brand, var(--tk-primary)); min-height: 2px; }
  body[data-theme="dark"] .at .at-trend .b { background: var(--brand-400, var(--tk-primary)); }
  .at .at-trend .d span { font-size: .6875rem; color: var(--tk-ink-3); white-space: nowrap; }
  .at .at-trend-key { display: flex; justify-content: space-between; padding: .25rem 1.1rem .9rem; font-size: .75rem; color: var(--tk-ink-3); }

  /* Register: class tiles */
  .at .at-tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: .6rem; margin-bottom: 1rem; }
  .at .at-tile { display: flex; flex-direction: column; gap: .15rem; padding: .65rem .8rem; border-radius: var(--tk-radius); border: 1px solid var(--tk-border); background: var(--tk-surface); text-decoration: none; color: var(--tk-ink); transition: border-color 160ms ease; }
  .at .at-tile:hover { border-color: var(--tk-border-strong); color: var(--tk-ink); }
  .at .at-tile[aria-current="page"] { border: 2px solid var(--tk-primary); padding: calc(.65rem - 1px) calc(.8rem - 1px); background: var(--tk-primary-soft); }
  .at .at-tile b { font-size: .9375rem; }
  .at .at-tile span { font-size: .75rem; font-weight: 600; }
  .at .at-tile:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  /* Register: one row per student */
  .at .at-hint { margin: 0; padding: .6rem 1.1rem; font-size: .8125rem; color: var(--tk-ink-2); background: var(--tk-surface-2); border-bottom: 1px solid var(--tk-border); }
  .at .at-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; padding: .6rem 1.1rem; border-bottom: 1px solid var(--tk-border); transition: background-color 160ms ease; }
  .at .at-row:last-child { border-bottom: 0; }
  .at .at-row[data-s="absent"] { background: var(--tk-bad-soft); }
  .at .at-row[data-s="late"] { background: var(--at-late-soft); }
  .at .at-row[data-s="excused"] { background: var(--at-exc-soft); }
  .at .at-row[data-s="half_day"] { background: var(--at-half-soft); }
  .at .at-av { width: 34px; height: 34px; flex: none; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 700; background: var(--tk-primary-soft); color: var(--tk-primary); overflow: hidden; }
  .at .at-av img { width: 100%; height: 100%; object-fit: cover; }
  .at .at-who { flex: 1 1 220px; min-width: 0; }
  .at .at-who b { display: flex; align-items: center; gap: .5rem; font-size: .875rem; font-weight: 600; color: var(--tk-ink); }
  .at .at-who span { font-size: .75rem; color: var(--tk-ink-3); }
  .at fieldset.at-st { display: flex; gap: 4px; margin: 0; padding: 0; border: 0; min-width: 0; flex-wrap: wrap; }
  .at .at-st input { position: absolute; opacity: 0; pointer-events: none; }
  .at .at-st label { display: inline-flex; align-items: center; height: 34px; padding: 0 .65rem; border-radius: 8px; border: 1px solid var(--tk-border); background: var(--tk-surface); color: var(--tk-ink-2); font-size: .8125rem; font-weight: 600; cursor: pointer; user-select: none; transition: background-color 120ms ease, color 120ms ease, border-color 120ms ease; }
  .at .at-st label:hover { border-color: var(--tk-border-strong); color: var(--tk-ink); }
  .at .at-st input:focus-visible + label { outline: 2px solid var(--tk-primary); outline-offset: 2px; }
  .at .at-st input[value="present"]:checked + label { background: var(--tk-ok-soft); color: var(--tk-ok); border-color: var(--tk-ok); }
  .at .at-st input[value="absent"]:checked + label { background: var(--tk-bad-soft); color: var(--tk-bad); border-color: var(--tk-bad); }
  .at .at-st input[value="late"]:checked + label { background: var(--at-late-soft); color: var(--at-late); border-color: var(--at-late); }
  .at .at-st input[value="excused"]:checked + label { background: var(--at-exc-soft); color: var(--at-exc); border-color: var(--at-exc); }
  .at .at-st input[value="half_day"]:checked + label { background: var(--at-half-soft); color: var(--at-half); border-color: var(--at-half); }
  .at .at-st:disabled label { cursor: not-allowed; opacity: .7; }
  .at .at-why { flex: 1 1 100%; margin-left: calc(34px + 1rem); max-width: 520px; }
  .at .at-why[hidden] { display: none; }

  /* Sticky save bar */
  .at .at-save { position: sticky; bottom: 1rem; z-index: 5; margin-top: 1rem; display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; align-items: center; justify-content: space-between; padding: .7rem .8rem .7rem 1.2rem; border-radius: var(--tk-radius); background: var(--tk-ink); color: var(--tk-surface); box-shadow: 0 12px 32px rgba(15,23,42,.22); }
  .at .at-save .counts { display: flex; flex-wrap: wrap; gap: .25rem 1.1rem; font-size: .875rem; }
  .at .at-save .msg { font-size: .8125rem; opacity: .8; }
  .at .at-save .sp-button { background: var(--tk-surface); color: var(--tk-ink) !important; }

  /* Follow-ups */
  .at .at-plan { padding: 1rem 1.1rem; display: grid; grid-template-columns: minmax(220px, 1.2fr) minmax(200px, 1fr) minmax(150px, auto); gap: 1rem 1.5rem; align-items: center; }
  @media (max-width: 900px) { .at .at-plan { grid-template-columns: 1fr; } }
  .at .at-days { display: flex; gap: 3px; margin-top: .4rem; }
  .at .at-days span { flex: 1; height: 10px; border-radius: 3px; background: var(--tk-surface-2); max-width: 28px; }
  .at .at-days .present { background: var(--tk-ok); } .at .at-days .absent { background: var(--tk-bad); } .at .at-days .late { background: var(--at-late); } .at .at-days .excused { background: var(--at-exc); }
  .at .at-plan-foot { grid-column: 1 / -1; display: flex; flex-wrap: wrap; gap: .5rem; align-items: flex-end; padding-top: .9rem; border-top: 1px solid var(--tk-border); }
  .at .at-plan-foot label.f { flex: 1 1 320px; display: flex; flex-direction: column; gap: .3rem; font-size: .75rem; font-weight: 600; color: var(--tk-ink-2); }
  .at .at-check { display: inline-flex; align-items: center; gap: .45rem; height: 40px; padding: 0 .8rem; border-radius: 9px; border: 1px solid var(--tk-border-strong); font-size: .8125rem; font-weight: 600; color: var(--tk-ink); cursor: pointer; }
  .at .at-check input { width: 16px; height: 16px; accent-color: var(--tk-primary); }
</style>
<style>
  /* Plans */
  /* A <form> between .modal-content and .modal-body breaks Bootstrap's scrollable dialog; make the form the flex column so the body scrolls and header/footer stay put. */
  .sp-dialog .modal-dialog-scrollable .modal-content > form { display: flex; flex-direction: column; min-height: 0; max-height: 100%; overflow: hidden; }
  .sp-dialog .modal-dialog-scrollable .modal-content > form > .modal-body { overflow-y: auto; min-height: 0; }
  .modal-backdrop.show { -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px); background: rgba(15, 23, 42, .4); opacity: 1; }
  .at .at-tabs { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: 1rem; }
  .at .at-tabs a { display: inline-flex; align-items: center; gap: .35rem; height: 34px; padding: 0 .9rem; border-radius: 99px; border: 1px solid var(--tk-border-strong); background: var(--tk-surface); color: var(--tk-ink-2); font-size: .8125rem; font-weight: 600; text-decoration: none; }
  .at .at-tabs a:hover { color: var(--tk-ink); }
  .at .at-tabs a[aria-current="page"] { background: var(--tk-ink); border-color: var(--tk-ink); color: var(--tk-surface); }
  .at .at-tabs a span { opacity: .7; font-variant-numeric: tabular-nums; }
  .at .at-prog { position: relative; height: 6px; border-radius: 3px; background: var(--tk-surface-2); margin-top: .4rem; }
  .at .at-prog > span { position: absolute; inset: 0 auto 0 0; border-radius: 3px; }
  .at .at-prog > i { position: absolute; top: -3px; bottom: -3px; width: 2px; background: var(--tk-ink); border-radius: 1px; }
  .at .st-good { background: var(--tk-ok); } .at .st-behind { background: var(--tk-bad); } .at .st-review { background: var(--tk-warn); } .at .st-done, .at .st-paused { background: var(--tk-ink-3); }
  .at .at-pill.muted { background: var(--tk-surface-2); color: var(--tk-ink-2); }
  .sp-dialog .at-rec { padding: .6rem .75rem; border-radius: 10px; font-size: .8125rem; background: var(--tk-surface-2); color: var(--tk-ink); }
  .sp-dialog .at-rec.bad { background: var(--tk-bad-soft); }
  .at .at-strip4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .at .at-strip4 > div { padding: 1rem 1.1rem; border-left: 1px solid var(--tk-border); min-width: 0; }
  .at .at-strip4 > div:first-child { border-left: 0; }
  @media (max-width: 900px) { .at .at-strip4 { grid-template-columns: 1fr 1fr; } .at .at-strip4 > div:nth-child(3) { border-left: 0; } .at .at-strip4 > div:nth-child(n+3) { border-top: 1px solid var(--tk-border); } }
  .at .at-cal { display: grid; grid-template-columns: repeat(auto-fill, minmax(58px, 1fr)); gap: 6px; padding: 1rem 1.1rem; }
  .at .at-cal div { display: flex; flex-direction: column; gap: 4px; }
  .at .at-cal b { height: 32px; border-radius: 7px; display: flex; align-items: center; justify-content: center; font-size: .6875rem; font-weight: 700; }
  .at .at-cal span { font-size: .6875rem; color: var(--tk-ink-3); text-align: center; white-space: nowrap; }
  .at .at-cal .present b { background: var(--tk-ok-soft); color: var(--tk-ok); }
  .at .at-cal .absent b { background: var(--tk-bad-soft); color: var(--tk-bad); }
  .at .at-cal .late b { background: var(--at-late-soft); color: var(--at-late); }
  .at .at-cal .excused b { background: var(--at-exc-soft); color: var(--at-exc); }
  .at ol.at-tl { list-style: none; margin: 0; padding: 0; }
  .at .at-tl li { display: grid; grid-template-columns: 120px 1fr; gap: .75rem; padding: .75rem 1.1rem; border-bottom: 1px solid var(--tk-border); }
  .at .at-tl li:last-child { border-bottom: 0; }
  .at .at-tl time { font-size: .8125rem; color: var(--tk-ink-3); }
  .at .at-tl p { margin: 0; font-size: .875rem; color: var(--tk-ink); white-space: pre-line; }
  .at .at-tl small { display: block; font-size: .75rem; color: var(--tk-ink-3); margin-top: .15rem; }
</style>
