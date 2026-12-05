/*
 * SP notify: the one alert system for SchoolPlus (plan: docs/alerts-plan.md).
 *
 *   spToast(type, message, opts)      type: success | error | warning | info
 *   spConfirm(opts) -> Promise<bool>  level: normal | danger | strong
 *   spProgress(opts) -> handle        handle.set(done, total, text) / .finish(type, msg) / .close()
 *   spBulk(opts)                      "118 done, 2 failed" + "Show failed rows"
 *
 * Declarative confirm: put data-sp-confirm="Message" on a <form>, a submit
 * button, a link or a button. Optional: data-sp-confirm-level, -title,
 * -button, -summary (JSON array of [label, value] pairs), -fields (JSON array of
 * [label, inputName, "money"?] read from the form when the dialog opens).
 */
(function () {
  'use strict';
  if (window.spToast) return;

  var DURATION = { success: 7000, info: 7000, warning: 0, error: 0 };
  var ICONS = {
    success: 'bx-check', error: 'bx-x',
    warning: 'bx-error', info: 'bx-info-circle'
  };
  // Boxicons has no bare "!" or "i", so those two badges use a text glyph.
  var GLYPHS = { warning: '!', info: 'i' };
  var TITLES = { success: 'Done', error: 'Something went wrong', warning: 'Please note', info: 'Notice' };
  var MAX_VISIBLE = 4;
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  function normType(t) {
    t = String(t || 'info').toLowerCase();
    if (t === 'danger' || t === 'fail' || t === 'failed') return 'error';
    if (t === 'warn') return 'warning';
    if (t === 'ok' || t === 'status') return t === 'ok' ? 'success' : 'info';
    return ICONS[t] ? t : 'info';
  }

  /* ---------------- Toasts ---------------- */
  var host;
  function getHost() {
    if (host && document.body.contains(host)) return host;
    host = el('div', 'spn-host');
    host.setAttribute('role', 'region');
    host.setAttribute('aria-label', 'Notifications');
    document.body.appendChild(host);
    return host;
  }

  function toast(type, message, opts) {
    opts = opts || {};
    type = normType(type);
    if (!message && !opts.title) return null;
    var h = getHost();
    var key = type + '|' + (opts.title || '') + '|' + message;

    // Same message already showing: restart its timer instead of stacking.
    var same = Array.prototype.find.call(h.children, function (t) { return t._key === key && !t._closing; });
    if (same) { same._restart && same._restart(); return same._api; }

    var t = el('div', 'spn-toast spn-' + type);
    t._key = key;
    t.setAttribute('role', type === 'error' ? 'alert' : 'status');
    t.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');

    var icon = el('span', 'spn-icon');
    icon.setAttribute('aria-hidden', 'true');
    if (!opts.icon && GLYPHS[type]) {
      icon.appendChild(el('b', 'spn-glyph', GLYPHS[type]));
    } else {
      icon.innerHTML = '<i class="bx ' + (opts.icon || ICONS[type]) + '"></i>';
    }
    var body = el('div', 'spn-body');
    var title = opts.title === false ? null : el('strong', 'spn-title', opts.title || TITLES[type]);
    if (title) body.appendChild(title);
    var msg = el('div', 'spn-msg');
    if (message) msg.textContent = message;
    body.appendChild(msg);
    if (opts.list && opts.list.length) {
      var ul = el('ul', 'spn-list');
      opts.list.forEach(function (li) { ul.appendChild(el('li', null, li)); });
      body.appendChild(ul);
    }
    var actions = el('div', 'spn-actions');
    var acts = opts.actions || [];
    // One filled button: the one marked primary, else the first of two or more.
    var hasPrimary = acts.some(function (a) { return a.primary; });
    acts.forEach(function (a, i) {
      var primary = hasPrimary ? !!a.primary : (acts.length > 1 && i === 0);
      var b = el('button', 'spn-act ' + (primary ? 'spn-act-primary' : 'spn-act-ghost'), a.label);
      b.type = 'button';
      b.addEventListener('click', function () { a.onClick && a.onClick(api); if (a.close !== false) close(); });
      actions.appendChild(b);
    });
    if (actions.children.length) body.appendChild(actions);

    var x = el('button', 'spn-x');
    x.type = 'button';
    x.setAttribute('aria-label', 'Close');
    x.innerHTML = '<i class="bx bx-x" aria-hidden="true"></i>';
    x.addEventListener('click', function () { close(); });

    var bar = el('span', 'spn-timer');
    t.appendChild(icon); t.appendChild(body); t.appendChild(x); t.appendChild(bar);

    var duration = opts.duration != null ? opts.duration : DURATION[type];
    var left = duration, started = 0, timer = null;

    function run() {
      if (!duration || timer) return;
      started = Date.now();
      timer = setTimeout(close, left);
      bar.style.animationDuration = duration + 'ms';
      bar.style.animationPlayState = 'running';
    }
    function pause() {
      if (!timer) return;
      clearTimeout(timer); timer = null;
      left -= Date.now() - started;
      bar.style.animationPlayState = 'paused';
    }
    function restart() {
      pause(); left = duration;
      bar.classList.remove('is-on'); void bar.offsetWidth; bar.classList.add('is-on');
      run();
    }
    function close() {
      if (t._closing) return;
      t._closing = true;
      clearTimeout(timer);
      if (reduceMotion) { t.remove(); return; }
      t.classList.add('is-leaving');
      setTimeout(function () { t.remove(); }, 180);
    }

    if (duration) {
      t.classList.add('has-timer');
      bar.classList.add('is-on');
      t.addEventListener('mouseenter', pause);
      t.addEventListener('mouseleave', run);
      t.addEventListener('focusin', pause);
      t.addEventListener('focusout', function (e) { if (!t.contains(e.relatedTarget)) run(); });
    }

    var api = {
      el: t, close: close,
      update: function (m, o) {
        o = o || {};
        if (m != null) msg.textContent = m;
        if (o.title && title) title.textContent = o.title;
      }
    };
    t._api = api;
    t._restart = restart;

    h.appendChild(t);
    // Too many: drop the oldest one that is not an error or a running job.
    var live = Array.prototype.filter.call(h.children, function (c) { return !c._closing; });
    if (live.length > MAX_VISIBLE) {
      var drop = live.find(function (c) { return !c.classList.contains('spn-error') && !c.classList.contains('spn-progress'); }) || live[0];
      drop._api && drop._api.close();
    }
    if (!reduceMotion) requestAnimationFrame(function () { t.classList.add('is-in'); }); else t.classList.add('is-in');
    run();
    return api;
  }

  document.addEventListener('visibilitychange', function () {
    if (!host) return;
    Array.prototype.forEach.call(host.children, function (t) {
      t.dispatchEvent(new Event(document.hidden ? 'mouseenter' : 'mouseleave'));
    });
  });

  /* ---------------- Confirm ---------------- */
  var confirmOpen = null;
  function confirmDialog(opts) {
    if (typeof opts === 'string') opts = { message: opts };
    opts = opts || {};
    var level = opts.level || 'normal';
    if (confirmOpen) confirmOpen.cancel();

    return new Promise(function (resolve) {
      var d = el('dialog', 'spn-confirm spn-lv-' + level);
      d.setAttribute('aria-labelledby', 'spn-c-title');
      d.setAttribute('aria-describedby', 'spn-c-msg');
      var iconName = level === 'normal' ? 'bx-help-circle' : (level === 'strong' ? 'bx-shield-x' : 'bx-trash');
      var head = el('div', 'spn-c-head');
      var ic = el('span', 'spn-c-icon');
      ic.innerHTML = '<i class="bx ' + (opts.icon || iconName) + '" aria-hidden="true"></i>';
      var h = el('h2', 'spn-c-title', opts.title || (level === 'normal' ? 'Are you sure?' : level === 'danger' ? 'Delete this?' : 'Please confirm'));
      h.id = 'spn-c-title';
      head.appendChild(ic); head.appendChild(h);
      d.appendChild(head);

      var m = el('p', 'spn-c-msg', opts.message || '');
      m.id = 'spn-c-msg';
      if (opts.message) d.appendChild(m);

      if (opts.summary && opts.summary.length) {
        var dl = el('dl', 'spn-c-sum');
        opts.summary.forEach(function (row) {
          if (!row) return;
          dl.appendChild(el('dt', null, row[0]));
          dl.appendChild(el('dd', null, row[1] == null ? '—' : String(row[1])));
        });
        d.appendChild(dl);
      }
      var note = opts.note != null ? opts.note
        : level === 'danger' ? 'This cannot be undone.'
        : level === 'strong' ? 'Check the details above. This cannot be undone.' : '';
      if (note) d.appendChild(el('p', 'spn-c-note', note));

      var foot = el('div', 'spn-c-foot');
      var no = el('button', 'spn-btn spn-btn-ghost', opts.cancelText || 'Cancel');
      no.type = 'button';
      var yes = el('button', 'spn-btn ' + (level === 'normal' ? 'spn-btn-primary' : 'spn-btn-danger'),
        opts.confirmText || (level === 'danger' ? 'Delete' : 'Confirm'));
      yes.type = 'button';
      foot.appendChild(no); foot.appendChild(yes);
      d.appendChild(foot);

      var done = false;
      function finish(v) {
        if (done) return;
        done = true; confirmOpen = null;
        try { d.close(); } catch (e) {}
        d.remove();
        if (opener && opener.focus && document.contains(opener)) opener.focus();
        resolve(v);
      }
      var opener = document.activeElement;
      no.addEventListener('click', function () { finish(false); });
      yes.addEventListener('click', function () { finish(true); });
      d.addEventListener('cancel', function (e) { e.preventDefault(); finish(false); });
      d.addEventListener('click', function (e) { if (e.target === d) finish(false); });

      // Inside an open Bootstrap modal, live in it so its focus trap leaves us alone.
      var openModal = document.querySelector('.modal.show');
      (openModal || document.body).appendChild(d);
      d.showModal();
      (level === 'normal' ? yes : no).focus();
      confirmOpen = { cancel: function () { finish(false); } };
    });
  }

  /* ---------------- Progress ---------------- */
  function progress(opts) {
    opts = opts || {};
    var t = toast('info', opts.message || 'Working…', {
      title: opts.title || 'Working', duration: 0, icon: 'bx-loader-alt'
    });
    t.el.classList.add('spn-progress');
    t.el.querySelector('.spn-icon i').classList.add('bx-spin');
    var track = el('div', 'spn-track');
    var fill = el('span', 'spn-fill');
    track.appendChild(fill);
    track.setAttribute('role', 'progressbar');
    track.setAttribute('aria-valuemin', '0');
    var row = el('div', 'spn-prog');
    var pctEl = el('span', 'spn-pct');
    row.appendChild(track); row.appendChild(pctEl);
    t.el.querySelector('.spn-body').appendChild(row);
    var count = el('div', 'spn-count');
    t.el.querySelector('.spn-body').appendChild(count);

    function set(doneN, total, text) {
      if (text != null) t.update(text);
      if (total) {
        var pct = Math.max(0, Math.min(100, Math.round(doneN / total * 100)));
        track.classList.remove('is-indet');
        fill.style.width = pct + '%';
        pctEl.textContent = pct + '%';
        track.setAttribute('aria-valuemax', String(total));
        track.setAttribute('aria-valuenow', String(doneN));
        count.textContent = doneN + ' of ' + total;
      } else {
        track.classList.add('is-indet');
        pctEl.textContent = '';
        count.textContent = '';
      }
    }
    set(opts.done || 0, opts.total || 0);

    return {
      set: set,
      close: t.close,
      finish: function (type, message, o) {
        t.close();
        return toast(type || 'success', message, o);
      }
    };
  }

  /* ---------------- Bulk summary ---------------- */
  function rowsDialog(title, rows) {
    var d = el('dialog', 'spn-confirm spn-rows');
    var head = el('div', 'spn-c-head');
    var ic = el('span', 'spn-c-icon');
    ic.innerHTML = '<i class="bx bx-list-ul" aria-hidden="true"></i>';
    head.appendChild(ic);
    head.appendChild(el('h2', 'spn-c-title', title));
    d.appendChild(head);
    var ol = el('ol', 'spn-rowlist');
    rows.forEach(function (r) {
      var li = el('li');
      if (typeof r === 'string') li.textContent = r;
      else {
        li.appendChild(el('strong', null, r.name || r.label || ''));
        li.appendChild(el('span', null, r.reason || r.error || ''));
      }
      ol.appendChild(li);
    });
    d.appendChild(ol);
    var foot = el('div', 'spn-c-foot');
    var copy = el('button', 'spn-btn spn-btn-ghost', 'Copy list');
    copy.type = 'button';
    copy.addEventListener('click', function () {
      var txt = rows.map(function (r) { return typeof r === 'string' ? r : (r.name || '') + ': ' + (r.reason || r.error || ''); }).join('\n');
      if (navigator.clipboard) navigator.clipboard.writeText(txt).then(function () { copy.textContent = 'Copied'; });
    });
    var ok = el('button', 'spn-btn spn-btn-primary', 'Close');
    ok.type = 'button';
    ok.addEventListener('click', function () { d.close(); });
    d.addEventListener('close', function () { d.remove(); });
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
    foot.appendChild(copy); foot.appendChild(ok);
    d.appendChild(foot);
    (document.querySelector('.modal.show') || document.body).appendChild(d);
    d.showModal();
    ok.focus();
  }

  function bulk(opts) {
    opts = opts || {};
    var done = +opts.done || 0;
    var rows = opts.rows || [];
    var failed = opts.failed != null ? +opts.failed : rows.length;
    var noun = opts.noun || 'row';
    var type = failed === 0 ? 'success' : (done === 0 ? 'error' : 'warning');
    var parts = [done + ' done'];
    if (failed) parts.push(failed + ' failed');
    if (opts.skipped) parts.push(opts.skipped + ' skipped');
    var msg = parts.join(', ') + '.' + (opts.message ? ' ' + opts.message : '');
    var actions = rows.length ? [{
      label: 'Show ' + (failed ? 'failed' : 'skipped') + ' ' + noun + (rows.length === 1 ? '' : 's'),
      close: false,
      onClick: function () { rowsDialog((opts.title || 'Results') + ': ' + rows.length + ' ' + noun + (rows.length === 1 ? '' : 's') + ' to check', rows); }
    }] : [];
    return toast(type, msg, { title: opts.title || (failed ? 'Finished with problems' : 'All done'), actions: actions });
  }

  /* ---------------- Declarative confirms ---------------- */
  function readOpts(node) {
    var ds = node.dataset, summary = null;
    if (ds.spConfirmSummary) { try { summary = JSON.parse(ds.spConfirmSummary); } catch (e) {} }
    // Live rows from the form: data-sp-confirm-fields='[["Amount","amount","money"],["Method","payment_method"]]'
    var form = node.form || (node.tagName === 'FORM' ? node : node.closest && node.closest('form'));
    if (ds.spConfirmFields && form) {
      var live = [];
      try { live = JSON.parse(ds.spConfirmFields); } catch (e) {}
      live.forEach(function (f) {
        var els = form.elements[f[1]];
        if (!els) return;
        var el = els.length && !els.tagName ? Array.prototype.find.call(els, function (x) { return x.checked; }) || els[0] : els;
        if (!el) return;
        if (el.disabled || el.value === '' || (el.offsetParent === null && el.type !== 'hidden')) return;
        var v = el.tagName === 'SELECT' ? (el.options[el.selectedIndex] || {}).text || '' : String(el.value || '');
        v = v.trim();
        if (f[2] === 'money') {
          var n = parseFloat(v.replace(/[^0-9.\-]/g, ''));
          if (isNaN(n)) return;
          v = 'UGX ' + n.toLocaleString('en-US', { maximumFractionDigits: 2 });
        }
        if (v) (summary = summary || []).push([f[0], v]);
      });
    }
    return {
      message: ds.spConfirm,
      level: ds.spConfirmLevel || 'normal',
      title: ds.spConfirmTitle,
      confirmText: ds.spConfirmButton,
      note: ds.spConfirmNote,
      summary: summary
    };
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    var sub = e.submitter && e.submitter.hasAttribute('data-sp-confirm') ? e.submitter : null;
    var src = sub || (form.hasAttribute('data-sp-confirm') ? form : null);
    if (!src) return;
    if (form._spOk) { form._spOk = false; return; }
    e.preventDefault();
    e.stopImmediatePropagation();
    confirmDialog(readOpts(src)).then(function (ok) {
      if (!ok) return;
      form._spOk = true;
      if (form.requestSubmit) form.requestSubmit(e.submitter || undefined);
      else { form._spOk = false; form.submit(); }
    });
  }, true);

  document.addEventListener('click', function (e) {
    var n = e.target.closest && e.target.closest('a[data-sp-confirm], button[data-sp-confirm]');
    if (!n) return;
    // Submit buttons inside a form are handled by the submit listener.
    if (n.tagName === 'BUTTON' && n.form && (n.type || 'submit') === 'submit') return;
    if (n._spOk) { n._spOk = false; return; }
    e.preventDefault();
    e.stopImmediatePropagation();
    confirmDialog(readOpts(n)).then(function (ok) {
      if (!ok) return;
      if (n.tagName === 'A' && n.href && !n.hasAttribute('data-bs-toggle')) { window.location.href = n.href; return; }
      n._spOk = true;
      n.click();
    });
  }, true);

  /* ---------------- Flash bridge ---------------- */
  function showFlash(f) {
    if (!f) return;
    ['success', 'error', 'warning', 'info'].forEach(function (k) {
      (f[k] || []).forEach(function (m) { toast(k, m); });
    });
    if (f.errors && f.errors.length) {
      var n = f.errors.length;
      toast('error', n === 1 ? f.errors[0] : null, {
        title: 'Please fix ' + n + ' field' + (n === 1 ? '' : 's'),
        list: n > 1 ? f.errors.slice(0, 4).concat(n > 4 ? ['and ' + (n - 4) + ' more'] : []) : null
      });
    }
    (f.bulk || []).forEach(bulk);
  }

  window.spToast = toast;
  window.spConfirm = confirmDialog;
  window.spProgress = progress;
  window.spBulk = bulk;
  window.spNotify = { toast: toast, confirm: confirmDialog, progress: progress, bulk: bulk, flash: showFlash };

  function boot() { showFlash(window.__spFlash); window.__spFlash = null; }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
