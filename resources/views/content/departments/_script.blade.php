{{-- Shared departments behaviour for the list and show pages.
     Every action button carries data-act and lives inside a [data-dept] element holding that department's data and URLs.
     Param: $afterDelete (URL to go to once a department is deleted) --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var afterDelete = @json($afterDelete ?? route('departments.index'));

  /* ---- Helpers ---- */
  function send(url, method, body) {
    return fetch(url, {
      method: method,
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: body ? JSON.stringify(body) : undefined,
      credentials: 'same-origin'
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) { return { ok: r.ok && data.success !== false, status: r.status, data: data }; });
    });
  }

  function done(message, deptId, url) {
    if (url) { window.location.href = url; return; }
    var u = new URL(window.location.href);
    if (deptId) u.searchParams.set('d', deptId);
    window.location.href = u.toString();
  }

  function say(form, text, bad) {
    var m = form.querySelector('[data-form-msg]');
    if (!m) return;
    m.textContent = text || '';
    m.style.color = bad ? 'var(--tk-bad)' : '';
  }

  function mark(el, bad) {
    el.classList.toggle('is-bad', bad);
    el.setAttribute('aria-invalid', bad ? 'true' : 'false');
  }

  function busy(btn, on, label) {
    if (!btn) return;
    if (on) { btn.dataset.label = btn.textContent; btn.textContent = label; btn.disabled = true; }
    else { btn.textContent = btn.dataset.label || btn.textContent; btn.disabled = false; }
  }

  function failText(res) {
    var d = res.data || {};
    if (d.errors) { var k = Object.keys(d.errors)[0]; if (k) return d.errors[k][0]; }
    if (res.status === 419) return 'Your session expired. Reload the page and try again.';
    if (res.status === 403) return 'You don’t have permission to do that.';
    return d.message || 'Something went wrong. Try again.';
  }

  function modal(id) {
    var el = document.getElementById(id);
    if (!el) return null;
    if (el.parentElement !== document.body) document.body.appendChild(el);
    return el;
  }

  function fillName(el, name) { el.querySelectorAll('[data-fill="name"]').forEach(function (n) { n.textContent = name; }); }

  function parse(json, fallback) { try { return JSON.parse(json || ''); } catch (e) { return fallback; } }

  var current = null; // the [data-dept] element the open modal works on

  /* ---- Create / edit ---- */
  var formModal = modal('dptFormModal');
  var form = document.getElementById('dptForm');
  var mode = 'create';
  if (form) {
    var fName = document.getElementById('dptName'), fCode = document.getElementById('dptCode');
    var fDesc = document.getElementById('dptDesc'), fActive = document.getElementById('dptActive');
    var codes = {};
    document.querySelectorAll('#dptCommonList option').forEach(function (o) { codes[o.value.toLowerCase()] = o.dataset.code; });
    var codeTouched = false;
    fCode.addEventListener('input', function () { codeTouched = fCode.value.trim() !== ''; });
    fName.addEventListener('input', function () {
      if (fName.classList.contains('is-bad')) mark(fName, !fName.value.trim());
      var c = codes[fName.value.trim().toLowerCase()];
      if (c && !codeTouched) fCode.value = c;
    });

    window.dptOpenForm = function (dept) {
      mode = dept ? 'edit' : 'create';
      current = dept || null;
      form.reset(); codeTouched = !!dept; mark(fName, false); say(form, '');
      document.getElementById('dptFormTitle').textContent = dept ? 'Edit department' : 'New department';
      form.querySelector('[data-fill="lede"]').textContent = dept ? 'Change the name, code, description or status.' : 'Group teachers and subjects, then choose a head.';
      form.querySelector('[data-fill="submit"]').textContent = dept ? 'Save changes' : 'Create department';
      if (dept) {
        fName.value = dept.dataset.name || '';
        fCode.value = dept.dataset.code || '';
        fDesc.value = dept.dataset.description || '';
        fActive.checked = dept.dataset.active === '1';
      } else {
        fActive.checked = true;
      }
      bootstrap.Modal.getOrCreateInstance(formModal).show();
    };
    formModal.addEventListener('shown.bs.modal', function () { fName.focus(); });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var name = fName.value.trim();
      mark(fName, !name);
      if (!name) { say(form, 'Give the department a name.', true); fName.focus(); return; }
      var body = { name: name, code: fCode.value.trim().toUpperCase() || null, description: fDesc.value.trim() || null, is_active: fActive.checked };
      var btn = form.querySelector('[type="submit"]');
      busy(btn, true, mode === 'edit' ? 'Saving…' : 'Creating…'); say(form, '');
      var url = mode === 'edit' ? current.dataset.urlUpdate : form.dataset.store;
      send(url, mode === 'edit' ? 'PUT' : 'POST', body).then(function (res) {
        if (!res.ok) {
          busy(btn, false);
          var errs = (res.data && res.data.errors) || {};
          if (errs.name) mark(fName, true);
          if (errs.code) mark(fCode, true);
          say(form, failText(res), true);
          return;
        }
        var id = mode === 'edit' ? current.dataset.id : (res.data.data && res.data.data.id);
        done(res.data.message, id);
      }).catch(function () { busy(btn, false); say(form, 'Couldn’t reach the server. Check your connection and try again.', true); });
    });
  }

  /* ---- Add teachers ---- */
  var tModal = modal('dptTeachersModal');
  var tForm = document.getElementById('dptTeachersForm');
  function tRefresh() {
    if (!tForm) return;
    var q = ((tForm.querySelector('[data-filter]') || {}).value || '').trim().toLowerCase();
    var shown = 0;
    tForm.querySelectorAll('.sp-pick').forEach(function (p) {
      var member = p.dataset.member === '1';
      var hit = !q || (p.dataset.search || '').indexOf(q) !== -1;
      p.hidden = member || !hit;
      if (!p.hidden) shown++;
    });
    var none = tForm.querySelector('[data-none]');
    if (none) {
      none.hidden = shown > 0;
      none.textContent = q ? 'No teachers match “' + q + '”.' : 'Everyone is already in this department.';
    }
    var n = tForm.querySelector('[data-picked]');
    if (n) n.textContent = tForm.querySelectorAll('input[name="teachers[]"]:checked').length;
  }
  if (tForm) {
    tForm.addEventListener('input', tRefresh);
    tForm.addEventListener('change', tRefresh);
    tModal.addEventListener('shown.bs.modal', function () { var f = tForm.querySelector('[data-filter]'); if (f) f.focus(); });
    tForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var ids = Array.prototype.map.call(tForm.querySelectorAll('input[name="teachers[]"]:checked'), function (c) { return c.value; });
      if (!ids.length) { say(tForm, 'Tick at least one teacher.', true); return; }
      var btn = tForm.querySelector('[type="submit"]');
      busy(btn, true, 'Adding…'); say(tForm, '');
      send(current.dataset.urlTeachers, 'POST', { teachers: ids }).then(function (res) {
        if (!res.ok) { busy(btn, false); say(tForm, failText(res), true); return; }
        done(res.data.message, current.dataset.id);
      }).catch(function () { busy(btn, false); say(tForm, 'Couldn’t reach the server. Try again.', true); });
    });
  }
  function openTeachers(dept) {
    if (!tModal) return;
    current = dept;
    fillName(tModal, dept.dataset.name);
    var members = parse(dept.dataset.members, []).map(function (m) { return String(m.id); });
    if (tForm) {
      tForm.reset(); say(tForm, '');
      tForm.querySelectorAll('.sp-pick').forEach(function (p) { p.dataset.member = members.indexOf(p.dataset.tid) !== -1 ? '1' : '0'; });
      tRefresh();
    }
    bootstrap.Modal.getOrCreateInstance(tModal).show();
  }

  /* ---- Subjects ---- */
  var sModal = modal('dptSubjectsModal');
  var sForm = document.getElementById('dptSubjectsForm');
  function sRefresh() {
    var q = (sForm.querySelector('[data-filter]').value || '').trim().toLowerCase();
    var shown = 0;
    sForm.querySelectorAll('[data-list] .sp-pick').forEach(function (p) {
      p.hidden = !!q && (p.dataset.search || '').indexOf(q) === -1;
      if (!p.hidden) shown++;
    });
    var none = sForm.querySelector('[data-none]');
    var loaded = sForm.querySelector('[data-loading]').hidden;
    none.hidden = !loaded || shown > 0;
    sForm.querySelector('[data-picked]').textContent = sForm.querySelectorAll('[data-list] input:checked:not(:disabled)').length;
  }
  if (sForm) {
    sForm.addEventListener('input', sRefresh);
    sForm.addEventListener('change', sRefresh);
    sForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var ids = Array.prototype.map.call(sForm.querySelectorAll('[data-list] input:checked:not(:disabled)'), function (c) { return c.value; });
      if (!ids.length) { say(sForm, 'Tick at least one subject to add.', true); return; }
      var btn = sForm.querySelector('[type="submit"]');
      busy(btn, true, 'Adding…'); say(sForm, '');
      send(current.dataset.urlSubjects, 'POST', { subject_ids: ids }).then(function (res) {
        if (!res.ok) { busy(btn, false); say(sForm, failText(res), true); return; }
        done(res.data.message, current.dataset.id);
      }).catch(function () { busy(btn, false); say(sForm, 'Couldn’t reach the server. Try again.', true); });
    });
  }
  function openSubjects(dept) {
    if (!sModal) return;
    current = dept;
    fillName(sModal, dept.dataset.name);
    var list = sForm.querySelector('[data-list]'), loading = sForm.querySelector('[data-loading]');
    var btn = sForm.querySelector('[type="submit"]');
    list.replaceChildren(); loading.hidden = false; loading.textContent = 'Loading subjects…';
    sForm.querySelector('[data-filter]').value = ''; say(sForm, ''); btn.disabled = true;
    sRefresh();
    bootstrap.Modal.getOrCreateInstance(sModal).show();
    fetch(dept.dataset.urlAssignable, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (current !== dept) return;
        var subs = (data && data.subjects) || [];
        loading.hidden = true;
        if (!subs.length) { loading.hidden = false; loading.textContent = 'There are no active subjects yet. Add subjects first.'; return; }
        subs.forEach(function (s) {
          var pick = document.createElement('div');
          pick.className = 'sp-pick' + (s.is_assigned ? ' is-locked' : '');
          pick.dataset.search = ((s.name || '') + ' ' + (s.code || '')).toLowerCase();
          var lab = document.createElement('label'); lab.className = 'sp-pick-head';
          var cb = document.createElement('input'); cb.type = 'checkbox'; cb.value = s.id;
          if (s.is_assigned) { cb.checked = true; cb.disabled = true; }
          var nm = document.createElement('span'); nm.textContent = s.name;
          lab.append(cb, nm);
          if (s.code || s.is_assigned) {
            var sub = document.createElement('span'); sub.className = 'sub';
            sub.textContent = [s.code, s.is_assigned ? 'Already linked' : ''].filter(Boolean).join(' · ');
            lab.appendChild(sub);
          }
          pick.appendChild(lab);
          list.appendChild(pick);
        });
        btn.disabled = false;
        sRefresh();
        sForm.querySelector('[data-filter]').focus();
      })
      .catch(function () { loading.hidden = false; loading.textContent = 'Couldn’t load subjects. Close this and try again.'; });
  }

  /* ---- Head of department ---- */
  var hModal = modal('dptHodModal');
  var hForm = document.getElementById('dptHodForm');
  if (hForm) {
    hForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var picked = hForm.querySelector('input[name="teacher_id"]:checked');
      if (!picked) { say(hForm, 'Choose a teacher, or “No head”.', true); return; }
      var tid = picked.value === '' ? null : picked.value;
      if (String(tid || '') === String(current.dataset.hod || '')) { bootstrap.Modal.getInstance(hModal).hide(); return; }
      var btn = hForm.querySelector('[type="submit"]');
      busy(btn, true, 'Saving…'); say(hForm, '');
      send(current.dataset.urlHod, 'POST', { teacher_id: tid }).then(function (res) {
        if (!res.ok) { busy(btn, false); say(hForm, failText(res), true); return; }
        done(res.data.message, current.dataset.id);
      }).catch(function () { busy(btn, false); say(hForm, 'Couldn’t reach the server. Try again.', true); });
    });
  }
  function openHod(dept) {
    if (!hModal) return;
    current = dept;
    fillName(hModal, dept.dataset.name);
    var list = hForm.querySelector('[data-list]');
    list.replaceChildren(); say(hForm, '');
    var hod = String(dept.dataset.hod || '');
    var members = parse(dept.dataset.members, []);
    function option(value, title, sub, disabled) {
      var pick = document.createElement('div');
      pick.className = 'sp-pick' + (disabled ? ' is-locked' : '');
      var lab = document.createElement('label'); lab.className = 'sp-pick-head';
      var r = document.createElement('input'); r.type = 'radio'; r.name = 'teacher_id'; r.value = value;
      r.checked = String(value) === hod; r.disabled = !!disabled;
      var nm = document.createElement('span'); nm.textContent = title;
      lab.append(r, nm);
      if (sub) { var s = document.createElement('span'); s.className = 'sub'; s.textContent = sub; lab.appendChild(s); }
      pick.appendChild(lab);
      list.appendChild(pick);
    }
    members.forEach(function (m) {
      option(String(m.id), m.name, m.heads ? 'Heads ' + m.heads : (String(m.id) === hod ? 'Current head' : (m.pos || '')), !!m.heads);
    });
    option('', 'No head', hod ? 'Remove the current head' : 'Leave without a head', false);
    bootstrap.Modal.getOrCreateInstance(hModal).show();
    var first = list.querySelector('input:checked') || list.querySelector('input:not(:disabled)');
    hModal.addEventListener('shown.bs.modal', function f() { hModal.removeEventListener('shown.bs.modal', f); if (first) first.focus(); });
  }

  /* ---- Confirm (delete / remove) ---- */
  var cModal = modal('dptConfirmModal');
  var cBtn = cModal && cModal.querySelector('[data-confirm]');
  var pending = null;
  function confirmThen(title, body, label, run) {
    cModal.querySelector('[data-fill="title"]').textContent = title;
    cModal.querySelector('[data-fill="body"]').textContent = body;
    cBtn.textContent = label; cBtn.disabled = false;
    say(cModal, '');
    pending = run;
    bootstrap.Modal.getOrCreateInstance(cModal).show();
  }
  if (cBtn) {
    cModal.addEventListener('shown.bs.modal', function () { cModal.querySelector('.sp-plain').focus(); });
    cBtn.addEventListener('click', function () {
      if (!pending) return;
      busy(cBtn, true, 'Working…');
      pending().then(function (res) {
        if (!res.ok) { busy(cBtn, false); say(cModal, failText(res), true); }
      }).catch(function () { busy(cBtn, false); say(cModal, 'Couldn’t reach the server. Try again.', true); });
    });
  }

  /* ---- One listener for every data-act button ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]');
    if (!b) return;
    var act = b.dataset.act;
    if (act === 'create') { e.preventDefault(); if (window.dptOpenForm) window.dptOpenForm(null); return; }
    var dept = b.closest('[data-dept]') || (b.dataset.for && document.querySelector('[data-dept][data-id="' + CSS.escape(b.dataset.for) + '"]'));
    if (!dept) return;
    e.preventDefault();
    var name = dept.dataset.name;
    if (act === 'edit' && window.dptOpenForm) window.dptOpenForm(dept);
    else if (act === 'teachers') openTeachers(dept);
    else if (act === 'subjects') openSubjects(dept);
    else if (act === 'hod') openHod(dept);
    else if (act === 'delete') {
      var tc = parse(dept.dataset.members, []).length;
      confirmThen('Delete ' + name + '?',
        (tc ? 'Its ' + tc + ' teacher' + (tc === 1 ? '' : 's') + ' stay on the staff list but leave this department. ' : '') + 'Subjects are unlinked. This can’t be undone.',
        'Delete department',
        function () { return send(dept.dataset.urlDestroy, 'DELETE').then(function (res) { if (res.ok) done(res.data.message, null, afterDelete); return res; }); });
    } else if (act === 'remove-teacher') {
      confirmThen('Remove ' + b.dataset.label + '?',
        b.dataset.label + ' leaves ' + name + ' but stays on the staff list. If they are the head, the department will have no head.',
        'Remove teacher',
        function () { return send(b.dataset.url, 'DELETE').then(function (res) { if (res.ok) done(res.data.message, dept.dataset.id); return res; }); });
    } else if (act === 'remove-subject') {
      confirmThen('Unlink ' + b.dataset.label + '?',
        b.dataset.label + ' will no longer belong to ' + name + '. The subject itself is kept.',
        'Unlink subject',
        function () { return send(b.dataset.url, 'DELETE').then(function (res) { if (res.ok) done(res.data.message, dept.dataset.id); return res; }); });
    }
  });

  window.dptReady = true;
});
</script>
