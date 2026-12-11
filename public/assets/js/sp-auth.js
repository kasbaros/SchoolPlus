/* SchoolPlus sign-in screens: password show/hide, caps-lock note, busy submit, theme switch. */
(function () {
  'use strict';

  // Show / hide password: <div class="sp-pw"><input type="password"><button class="spa-eye">
  document.querySelectorAll('.spa-eye').forEach(function (btn) {
    var input = btn.parentElement.querySelector('input');
    var icon = btn.querySelector('i');
    if (!input) return;
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      if (icon) { icon.classList.toggle('bx-show', show); icon.classList.toggle('bx-hide', !show); }
      input.focus({ preventScroll: true });
    });
  });

  // Caps Lock note under password fields that have a .spa-caps sibling
  document.querySelectorAll('.sp-fld .spa-caps').forEach(function (note) {
    var input = note.closest('.sp-fld').querySelector('input');
    if (!input) return;
    function check(e) {
      if (typeof e.getModifierState === 'function') note.classList.toggle('is-on', e.getModifierState('CapsLock'));
    }
    input.addEventListener('keydown', check);
    input.addEventListener('keyup', check);
    input.addEventListener('blur', function () { note.classList.remove('is-on'); });
  });

  // Busy state on submit (forms marked data-spa-busy; the 2FA screens use sp-otp.js instead)
  document.querySelectorAll('form[data-spa-busy]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.busy === '1') { e.preventDefault(); return; }
      form.dataset.busy = '1';
      var btn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
      if (!btn) return;
      btn.setAttribute('aria-busy', 'true');
      var label = btn.getAttribute('data-busy-label');
      if (label) {
        var spin = document.createElement('span');
        spin.className = 'sp-spin';
        spin.setAttribute('aria-hidden', 'true');
        btn.textContent = ' ' + label;
        btn.prepend(spin);
      }
      setTimeout(function () { btn.disabled = true; }, 0);
    });
  });
  // Back/forward cache: undo the busy state if the page is shown again
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('form[data-spa-busy]').forEach(function (form) {
      form.dataset.busy = '';
      form.querySelectorAll('[aria-busy="true"]').forEach(function (b) { b.disabled = false; b.removeAttribute('aria-busy'); });
    });
  });

  // Light / dark switch (same localStorage key as the app shell)
  var themeBtn = document.querySelector('[data-spa-theme]');
  if (themeBtn) {
    var paint = function () {
      var dark = document.body.getAttribute('data-theme') === 'dark';
      var i = themeBtn.querySelector('i');
      if (i) { i.className = 'bx ' + (dark ? 'bx-sun' : 'bx-moon'); }
      themeBtn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    };
    paint();
    themeBtn.addEventListener('click', function () {
      var dark = document.body.getAttribute('data-theme') !== 'dark';
      if (dark) document.body.setAttribute('data-theme', 'dark'); else document.body.removeAttribute('data-theme');
      try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (err) { /* private mode */ }
      paint();
    });
  }
})();
