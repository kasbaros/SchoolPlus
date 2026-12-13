<!-- Footer -->
<footer class="content-footer footer sp-footer">
  <div class="{{ (!empty($containerNav) ? $containerNav : 'container-fluid') }} sp-footer-wrap">
    <div class="sp-footer-card">
      <div class="sp-footer-main">
        <div class="sp-footer-brand">
          <span class="sp-footer-logo" aria-hidden="true"><i class="bx bxs-graduation"></i></span>
          <span class="sp-footer-word">
            <b>School<span>Plus</span></b>
            <small>Empowering education through innovative solutions.</small>
          </span>
        </div>

        <nav class="sp-footer-nav" aria-label="Footer">
          <a href="{{ route('school-partials') }}"><i class="bx bx-grid-alt" aria-hidden="true"></i>Dashboard</a>
          <a href="{{ route('support.contact') }}" @if (request()->routeIs('support.contact')) aria-current="page" @endif><i class="bx bx-message-rounded-dots" aria-hidden="true"></i>Contact us</a>
          <a href="{{ route('support.help') }}" @if (request()->routeIs('support.help')) aria-current="page" @endif><i class="bx bx-help-circle" aria-hidden="true"></i>Help Center</a>
          <a href="{{ route('support.privacy') }}" @if (request()->routeIs('support.privacy')) aria-current="page" @endif><i class="bx bx-shield-quarter" aria-hidden="true"></i>Privacy</a>
          <a href="{{ route('support.terms') }}" @if (request()->routeIs('support.terms')) aria-current="page" @endif><i class="bx bx-file" aria-hidden="true"></i>Terms</a>
        </nav>
      </div>

      <div class="sp-footer-bottom">
        <span>© <span id="currentYear">{{ date('Y') }}</span> SchoolPlus</span>
        <span class="sp-footer-credit">
          Made with <i class="bx bxs-heart" aria-label="love"></i> by
          @if (config('variables.creatorUrl'))
            <a href="{{ config('variables.creatorUrl') }}" target="_blank" rel="noopener">{{ config('variables.creatorName', 'SchoolPlus') }}</a>
          @else
            <b>{{ config('variables.creatorName', 'SchoolPlus') }}</b>
          @endif
        </span>
      </div>
    </div>
  </div>

  <!-- Back to Top Button -->
  <button type="button" id="backToTop" class="sp-to-top" aria-label="Back to top">
    <i class="bx bx-up-arrow-alt" aria-hidden="true"></i>
  </button>
</footer>

<style>
  /* Footer: floating glass card, same material as the navbar (tokens in glass.css) */
  html body .sp-footer {
    --f-ink: #0f172a; --f-muted: #64748b; --f-soft: rgba(var(--brand-500-rgb), .08); --f-accent: var(--brand); --f-line: rgba(15, 23, 42, .07);
    background: transparent !important; border: 0; box-shadow: none; padding: 0 0 1.25rem; position: relative;
  }
  html body[data-theme="dark"] .sp-footer {
    --f-ink: #e2e8f0; --f-muted: #94a3b8; --f-soft: rgba(var(--brand-400-rgb), .12); --f-accent: var(--brand-300); --f-line: rgba(148, 163, 184, .12);
  }
  .sp-footer-card {
    background: var(--glass-fill);
    -webkit-backdrop-filter: var(--glass-blur); backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border); border-radius: 16px;
    box-shadow: var(--glass-highlight), var(--glass-shadow);
    padding: 18px 20px 14px;
  }
  .sp-footer-main { display: flex; align-items: center; gap: 16px 24px; flex-wrap: wrap; }

  .sp-footer-brand { display: flex; align-items: center; gap: 12px; min-width: 0; margin-right: auto; }
  .sp-footer-logo {
    width: 36px; height: 36px; border-radius: 11px; flex-shrink: 0;
    display: grid; place-items: center; color: var(--brand-ink); font-size: 1.2rem;
    background: linear-gradient(135deg, var(--brand-500) 0%, var(--brand) 45%, #10B981 100%);
    box-shadow: 0 6px 18px -6px rgba(var(--brand-500-rgb), .55), inset 0 1px 0 rgba(255, 255, 255, .25);
  }
  .sp-footer-word { display: flex; flex-direction: column; line-height: 1.2; min-width: 0; }
  .sp-footer-word b { color: var(--f-ink); font-size: .975rem; font-weight: 700; letter-spacing: -.01em; }
  .sp-footer-word b span { color: var(--f-accent); }
  .sp-footer-word small { color: var(--f-muted); font-size: 12px; }

  .sp-footer-nav { display: flex; flex-wrap: wrap; gap: 4px; }
  .sp-footer-nav a {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 11px; border-radius: 999px;
    color: var(--f-muted); font-size: 13px; font-weight: 500; text-decoration: none;
    transition: background-color 160ms ease, color 160ms ease, transform 160ms cubic-bezier(0.23, 1, 0.32, 1);
  }
  .sp-footer-nav a i { font-size: 15px; opacity: .8; }
  .sp-footer-nav a:hover, .sp-footer-nav a:focus-visible, .sp-footer-nav a[aria-current="page"] { background: var(--f-soft); color: var(--f-accent); }
  .sp-footer-nav a:active { transform: scale(.96); }

  .sp-footer-bottom {
    display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 4px 16px;
    margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--f-line);
    padding-right: 48px; /* room for the back-to-top button */
    color: var(--f-muted); font-size: 12px;
  }
  .sp-footer-credit i { color: #f43f5e; vertical-align: -1px; }
  .sp-footer-credit b, .sp-footer-credit a { color: var(--f-ink); font-weight: 600; text-decoration: none; }
  .sp-footer-credit a:hover { color: var(--f-accent); }

  .sp-footer :focus-visible { outline: 2px solid var(--f-accent); outline-offset: 2px; }

  /* Back to top: small glass button */
  .sp-to-top {
    position: fixed; right: 1.5rem; bottom: 1.5rem; z-index: 1000;
    width: 42px; height: 42px; border-radius: 50%; display: grid; place-items: center;
    color: var(--f-accent); font-size: 22px; cursor: pointer;
    background: var(--glass-fill-strong);
    -webkit-backdrop-filter: var(--glass-blur); backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    box-shadow: var(--glass-highlight), var(--glass-shadow);
    opacity: 0; visibility: hidden; transform: translateY(8px);
    transition: opacity 200ms ease, transform 200ms cubic-bezier(0.23, 1, 0.32, 1), visibility 200ms;
  }
  .sp-to-top.visible { opacity: 1; visibility: visible; transform: none; }
  .sp-to-top:hover { color: var(--brand-ink); background: var(--brand); }
  .sp-to-top:active { transform: scale(.94); }

  @media (max-width: 767.98px) {
    .sp-footer-card { padding: 16px; }
    .sp-footer-brand { margin-right: 0; flex-basis: 100%; }
    .sp-footer-nav { flex-basis: 100%; margin-left: -11px; }
    .sp-footer-bottom { flex-direction: column; align-items: flex-start; padding-right: 52px; }
    .sp-to-top { right: 1rem; bottom: 1rem; }
  }
  @media (prefers-reduced-motion: reduce) {
    .sp-footer-nav a, .sp-to-top { transition: opacity 200ms ease, visibility 200ms; transform: none !important; }
  }
  @media print { .sp-footer, .sp-to-top { display: none !important; } }
</style>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('currentYear').textContent = new Date().getFullYear();

    const backToTop = document.getElementById('backToTop');

    window.addEventListener('scroll', () => {
      if (window.pageYOffset > 300) {
        backToTop.classList.add('visible');
      } else {
        backToTop.classList.remove('visible');
      }
    });

    backToTop.addEventListener('click', (e) => {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

  });
</script>
