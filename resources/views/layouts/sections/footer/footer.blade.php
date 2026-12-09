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
          <a href="#" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="bx bx-message-rounded-dots" aria-hidden="true"></i>Contact us</a>
          <a href="#"><i class="bx bx-help-circle" aria-hidden="true"></i>Help Center</a>
          <a href="#"><i class="bx bx-shield-quarter" aria-hidden="true"></i>Privacy</a>
          <a href="#"><i class="bx bx-file" aria-hidden="true"></i>Terms</a>
        </nav>

        <div class="sp-footer-social">
          <a href="#" aria-label="Facebook"><i class="bx bxl-facebook"></i></a>
          <a href="#" aria-label="Twitter"><i class="bx bxl-twitter"></i></a>
          <a href="#" aria-label="LinkedIn"><i class="bx bxl-linkedin"></i></a>
        </div>
      </div>

      <div class="sp-footer-bottom">
        <span>© <span id="currentYear">{{ date('Y') }}</span> SchoolPlus</span>
        <span class="sp-footer-credit">
          Made with <i class="bx bxs-heart" aria-label="love"></i> by
          <a href="{{ config('variables.creatorUrl', '#') }}" target="_blank" rel="noopener">{{ config('variables.creatorName', 'SchoolPlus') }}</a>
        </span>
      </div>
    </div>
  </div>

  <!-- Back to Top Button -->
  <button type="button" id="backToTop" class="sp-to-top" aria-label="Back to top">
    <i class="bx bx-up-arrow-alt" aria-hidden="true"></i>
  </button>
</footer>

<!-- Contact Modal -->
<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="contactModalLabel">Contact Us</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="contactForm">
          @csrf
          <div class="mb-3">
            <label for="contactName" class="form-label">Name</label>
            <input type="text" class="form-control" id="contactName" required>
          </div>
          <div class="mb-3">
            <label for="contactEmail" class="form-label">Email</label>
            <input type="email" class="form-control" id="contactEmail" required>
          </div>
          <div class="mb-3">
            <label for="contactMessage" class="form-label">Message</label>
            <textarea class="form-control" id="contactMessage" rows="3" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Send Message</button>
        </form>
      </div>
    </div>
  </div>
</div>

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
  .sp-footer-nav a:hover, .sp-footer-nav a:focus-visible { background: var(--f-soft); color: var(--f-accent); }
  .sp-footer-nav a:active { transform: scale(.96); }

  .sp-footer-social { display: flex; gap: 6px; }
  .sp-footer-social a {
    width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center;
    color: var(--f-muted); font-size: 17px; text-decoration: none;
    background: var(--f-soft);
    transition: background-color 160ms ease, color 160ms ease, transform 160ms cubic-bezier(0.23, 1, 0.32, 1);
  }
  .sp-footer-social a:hover, .sp-footer-social a:focus-visible { color: #fff; background: var(--f-accent); }
  html body[data-theme="dark"] .sp-footer-social a:hover { color: #0f172a; }
  .sp-footer-social a:active { transform: scale(.94); }

  .sp-footer-bottom {
    display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 4px 16px;
    margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--f-line);
    padding-right: 48px; /* room for the back-to-top button */
    color: var(--f-muted); font-size: 12px;
  }
  .sp-footer-credit i { color: #f43f5e; vertical-align: -1px; }
  .sp-footer-credit a { color: var(--f-ink); font-weight: 600; text-decoration: none; }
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
    .sp-footer-nav a, .sp-footer-social a, .sp-to-top { transition: opacity 200ms ease, visibility 200ms; transform: none !important; }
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

    const newsletterForm = document.getElementById('newsletterForm');
    if (newsletterForm) {
      newsletterForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const email = newsletterForm.querySelector('input[type="email"]').value;

        try {
          console.log('Newsletter subscription for:', email);
          newsletterForm.reset();
        } catch (error) {
          console.error('Newsletter subscription error:', error);
        }
      });
    }

    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
      contactForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const modal = bootstrap.Modal.getInstance(document.getElementById('contactModal'));
        modal.hide();


        contactForm.reset();
      });
    }

    const updateActiveUsers = () => {
      const activeUsersElement = document.querySelector('.active-users-count');
      if (activeUsersElement) {
        const randomUsers = Math.floor(Math.random() * 50) + 100;
        activeUsersElement.textContent = randomUsers;
      }
    };

    updateActiveUsers();
    setInterval(updateActiveUsers, 30000);
  });
</script>
