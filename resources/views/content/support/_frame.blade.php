{{-- Shared tabs + styles for the Help Center, Contact, Privacy and Terms pages. --}}
@php
  $spxTabs = [
    'support.help' => ['bx-help-circle', 'Help Center'],
    'support.contact' => ['bx-message-rounded-dots', 'Contact'],
    'support.privacy' => ['bx-shield-quarter', 'Privacy'],
    'support.terms' => ['bx-file', 'Terms'],
  ];
@endphp
<nav class="spx-tabs" aria-label="Help and legal pages">
  @foreach ($spxTabs as $name => [$icon, $label])
    <a href="{{ route($name) }}" @if (request()->routeIs($name)) aria-current="page" @endif>
      <i class="bx {{ $icon }}" aria-hidden="true"></i>{{ $label }}
    </a>
  @endforeach
</nav>

@once
<style>
  .spx-tabs { display: flex; flex-wrap: wrap; gap: 2px; padding: 3px; margin: 0 0 1.25rem; width: fit-content; max-width: 100%; border-radius: 10px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); }
  .spx-tabs a { display: inline-flex; align-items: center; gap: .4rem; padding: .4rem .8rem; border-radius: 8px; font-size: .8125rem; font-weight: 600; color: var(--tk-ink-2); text-decoration: none; transition: background-color 160ms ease, color 160ms ease; }
  .spx-tabs a:hover { color: var(--tk-ink); }
  .spx-tabs a[aria-current="page"] { background: var(--tk-raised); color: var(--tk-primary); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
  .spx-tabs a:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: 2px; }

  .spx-ph { background: var(--tk-warn-soft); color: var(--tk-warn); border: 1px dashed currentColor; border-radius: 5px; padding: 0 .3rem; font-size: .92em; font-weight: 600; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
  .spx-draft { margin-bottom: 1rem; }
  .spx-draft i { font-size: 1.1rem; flex-shrink: 0; }

  .spx-topics { display: grid; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); gap: .9rem; }
  .spx-topic { display: flex; flex-direction: column; gap: .5rem; padding: 1.1rem 1.15rem; background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); }
  .spx-topic h2 { display: flex; align-items: center; gap: .55rem; font-size: .9375rem; font-weight: 700; color: var(--tk-ink); margin: 0; }
  .spx-topic h2 i { width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; font-size: 1.05rem; background: var(--tk-primary-soft); color: var(--tk-primary); flex-shrink: 0; }
  .spx-topic ul { margin: 0; padding-left: 1.1rem; color: var(--tk-ink-2); font-size: .875rem; display: grid; gap: .25rem; }
  .spx-topic .spx-links { display: flex; flex-wrap: wrap; gap: .25rem .9rem; margin-top: auto; padding-top: .35rem; }
  .spx-topic .spx-links a { font-size: .8125rem; font-weight: 600; color: var(--tk-primary); text-decoration: none; }
  .spx-topic .spx-links a:hover { text-decoration: underline; }

  .spx-cols { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 1rem; align-items: start; }
  .spx-facts { grid-template-columns: 120px minmax(0, 1fr); }
  .spx-facts dd { font-size: .9rem; }

  .spx-doc { max-width: 72ch; }
  .spx-doc .sp-box + .sp-box { margin-top: .9rem; }
  .spx-doc p, .spx-doc li { color: var(--tk-ink-2); font-size: .9rem; line-height: 1.6; }
  .spx-doc p { margin: 0 0 .6rem; }
  .spx-doc p:last-child, .spx-doc ul:last-child { margin-bottom: 0; }
  .spx-doc ul { padding-left: 1.15rem; margin: 0 0 .6rem; }
  .spx-doc strong { color: var(--tk-ink); }
  .spx-toc { display: flex; flex-wrap: wrap; gap: .35rem; margin: 0 0 1rem; padding: 0; list-style: none; }
  .spx-toc a { display: inline-flex; height: 26px; align-items: center; padding: 0 .6rem; border-radius: 999px; background: var(--tk-surface-2); border: 1px solid var(--tk-border); color: var(--tk-ink-2); font-size: .75rem; font-weight: 600; text-decoration: none; }
  .spx-toc a:hover { color: var(--tk-primary); border-color: var(--tk-border-strong); }
  .spx-doc section { scroll-margin-top: 90px; }

  @media (max-width: 767.98px) { .spx-cols { grid-template-columns: minmax(0, 1fr); } }
</style>
@endonce
