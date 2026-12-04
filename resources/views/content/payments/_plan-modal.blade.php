{{-- New payment plan modal. Open it with any element carrying [data-plan-new]
     (optional data-student-id + data-student-name). Opens by itself on ?new=1
     or when the last plan submit failed validation. --}}
@php
  $pmFailed = old('_form') === 'plan';
  $pmErr = fn ($k) => $pmFailed ? $errors->first($k) : null;
  $pmStudentId = old('student_id', request('student_id'));
  $pmStudent = $pmStudentId
      ? \App\Models\Student::select('id', 'first_name', 'surname')
          ->where('school_id', auth()->user()->school_id)
          ->find($pmStudentId)
      : null;
  $pmPrefill = $pmStudent ? ['id' => $pmStudent->id, 'name' => trim($pmStudent->first_name . ' ' . $pmStudent->surname)] : null;
  $pmAutoOpen = $pmFailed || request()->filled('new');
@endphp

<div class="modal fade sp-dialog" id="planModal" tabindex="-1" aria-labelledby="planModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
    <div class="modal-content">
      <form action="{{ route('payments.plan.create') }}" method="POST" novalidate>
        @csrf
        <input type="hidden" name="_form" value="plan">

        <div class="modal-header">
          <div>
            <h2 class="modal-title" id="planModalTitle">New payment plan</h2>
            <p>Split a student's balance into regular installments.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          @if($pmFailed && $errors->any())
            <div class="sp-inline-alert" role="alert">
              <i class="bx bx-error-circle" aria-hidden="true"></i>
              <span>{{ $errors->count() === 1 ? 'Please fix the field marked below.' : 'Please fix the ' . $errors->count() . ' fields marked below.' }}</span>
            </div>
          @endif

          <div class="sp-grid">
            <div class="sp-fld full pm-student">
              <label for="pm_student">Student<span class="req" aria-hidden="true">*</span></label>
              <div class="sp-search">
                <i class="bx bx-search" aria-hidden="true"></i>
                <input type="text" id="pm_student" class="sp-ctl {{ $pmErr('student_id') ? 'is-bad' : '' }}"
                       placeholder="Type a name or student code" autocomplete="off"
                       role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="pm_results"
                       aria-describedby="pm_student_err" value="{{ $pmPrefill['name'] ?? '' }}">
              </div>
              <input type="hidden" name="student_id" id="pm_student_id" value="{{ $pmPrefill['id'] ?? '' }}">
              <div id="pm_results" class="pm-results" role="listbox" aria-label="Matching students" hidden></div>
              <p id="pm_student_err" class="sp-err" @if(!$pmErr('student_id')) hidden @endif>{{ $pmErr('student_id') ?: 'Pick a student from the search results.' }}</p>
            </div>

            <div class="sp-fld">
              <label for="pm_total">Total amount due<span class="req" aria-hidden="true">*</span></label>
              <input type="number" name="total_amount" id="pm_total" class="sp-ctl {{ $pmErr('total_amount') ? 'is-bad' : '' }}"
                     step="0.01" min="0" inputmode="decimal" value="{{ old('total_amount') }}" aria-describedby="pm_total_hint" required>
              @if($pmErr('total_amount'))
                <p class="sp-err">{{ $pmErr('total_amount') }}</p>
              @endif
              <p id="pm_total_hint" class="sp-hint pm-hint" aria-live="polite">Pick a student to fill in their balance.</p>
            </div>

            <div class="sp-fld">
              <label for="pm_installment">Each installment<span class="req" aria-hidden="true">*</span></label>
              <input type="number" name="installment_amount" id="pm_installment" class="sp-ctl {{ $pmErr('installment_amount') ? 'is-bad' : '' }}"
                     step="0.01" min="0" inputmode="decimal" value="{{ old('installment_amount') }}" required>
              @if($pmErr('installment_amount'))
                <p class="sp-err">{{ $pmErr('installment_amount') }}</p>
              @endif
            </div>

            <div class="sp-fld">
              <label for="pm_frequency">How often<span class="req" aria-hidden="true">*</span></label>
              <select name="installment_frequency" id="pm_frequency" class="sp-ctl {{ $pmErr('installment_frequency') ? 'is-bad' : '' }}" required>
                @foreach(['weekly' => 'Weekly', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly'] as $v => $l)
                  <option value="{{ $v }}" @selected(old('installment_frequency', 'monthly') === $v)>{{ $l }}</option>
                @endforeach
              </select>
              @if($pmErr('installment_frequency'))
                <p class="sp-err">{{ $pmErr('installment_frequency') }}</p>
              @endif
            </div>

            <div class="sp-fld">
              <label for="pm_start">First payment<span class="req" aria-hidden="true">*</span></label>
              <input type="date" name="start_date" id="pm_start" class="sp-ctl {{ $pmErr('start_date') ? 'is-bad' : '' }}"
                     min="{{ date('Y-m-d') }}" value="{{ old('start_date', date('Y-m-d')) }}" required>
              @if($pmErr('start_date'))
                <p class="sp-err">{{ $pmErr('start_date') }}</p>
              @endif
            </div>

            <div class="sp-fld full">
              <label for="pm_notes">Notes<span class="opt">optional</span></label>
              <textarea name="notes" id="pm_notes" class="sp-ctl {{ $pmErr('notes') ? 'is-bad' : '' }}" rows="2" maxlength="500">{{ old('notes') }}</textarea>
              @if($pmErr('notes'))
                <p class="sp-err">{{ $pmErr('notes') }}</p>
              @endif
            </div>
          </div>

          <p id="pm_summary" class="pm-summary" aria-live="polite" hidden></p>
        </div>

        <div class="modal-footer">
          <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="sp-button sp-go">
            <i class="bx bx-check me-1" aria-hidden="true"></i>Create plan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

@push('scripts')
  <style>
    #planModal .modal-dialog { max-width: 620px; }
    #planModal .modal-content > form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; overflow: hidden; }
    #planModal .modal-body { overflow-y: auto; }
    #planModal .pm-student { position: relative; }
    /* .sp-search is built for toolbar rows (flex-basis 260px); in a column field that basis becomes its height. */
    #planModal .pm-student .sp-search { flex: none; }
    #planModal .pm-results {
      position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 5;
      max-height: 280px; overflow-y: auto; padding: 4px;
      background: var(--tk-raised); border: 1px solid var(--tk-border-strong); border-radius: 10px;
      box-shadow: 0 16px 32px -12px rgba(15, 23, 42, .3);
    }
    #planModal .pm-opt {
      display: flex; width: 100%; align-items: center; justify-content: space-between; gap: .75rem;
      padding: .5rem .65rem; border: 0; border-radius: 7px; background: none; text-align: left; color: var(--tk-ink);
    }
    #planModal .pm-opt:hover, #planModal .pm-opt.is-active { background: var(--tk-primary-soft); }
    #planModal .pm-opt-name { display: block; font-weight: 600; }
    #planModal .pm-opt-meta, #planModal .pm-opt-class { font-size: .8125rem; color: var(--tk-ink-3); }
    #planModal .pm-opt-class { white-space: nowrap; }
    #planModal .pm-msg { padding: .55rem .65rem; font-size: .8125rem; color: var(--tk-ink-3); }
    #planModal .pm-hint.is-warn { color: var(--tk-warn); }
    #planModal .pm-use { padding: 0; border: 0; background: none; color: var(--tk-primary); font: inherit; font-weight: 600; text-decoration: underline; }
    #planModal .pm-summary {
      margin: 1rem 0 0; padding: .7rem .85rem; border-radius: 9px;
      background: var(--tk-surface-2); color: var(--tk-ink-2); font-size: .875rem; font-variant-numeric: tabular-nums;
    }
    #planModal .pm-summary strong { color: var(--tk-ink); }
    @media (max-width: 575.98px) {
      #planModal .modal-content { border-radius: 0; border: 0; }
    }
  </style>
  <script>
    (function () {
      // Scoped: the navbar already declares global searchInput/searchTimeout.
      const modalEl = document.getElementById('planModal');
      if (!modalEl || !window.bootstrap) return;
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      const searchUrl = @json(route('api.students.search'));
      const balanceUrl = @json(route('payments.plan.balance', ['student_id' => '__ID__']));
      const prefill = {{ Js::from($pmPrefill) }};
      const autoOpen = @json($pmAutoOpen);
      const failed = @json($pmFailed);
      const nf = new Intl.NumberFormat('en-UG', { maximumFractionDigits: 2 });

      const form = modalEl.querySelector('form');
      const input = document.getElementById('pm_student');
      const hidden = document.getElementById('pm_student_id');
      const results = document.getElementById('pm_results');
      const studentErr = document.getElementById('pm_student_err');
      const total = document.getElementById('pm_total');
      const installment = document.getElementById('pm_installment');
      const frequency = document.getElementById('pm_frequency');
      const hint = document.getElementById('pm_total_hint');
      const summary = document.getElementById('pm_summary');
      const defaultHint = hint.textContent;
      let searchTimer, searchCtl, balanceCtl, activeIndex = -1;
      // The value we last filled in; the user's own typing is never overwritten.
      let autoFilled = null;

      const studentName = (s) => [s.first_name, s.surname].filter(Boolean).join(' ');
      const jsonGet = (url, signal) => fetch(url, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin', signal,
      }).then((r) => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); });

      function openList() { results.hidden = false; input.setAttribute('aria-expanded', 'true'); }
      function closeList() { results.hidden = true; input.setAttribute('aria-expanded', 'false'); activeIndex = -1; }
      function message(text) {
        const div = document.createElement('div');
        div.className = 'pm-msg';
        div.textContent = text;
        results.replaceChildren(div);
        openList();
      }

      function setHint(text, warn, useAmount) {
        hint.replaceChildren(document.createTextNode(text));
        hint.classList.toggle('is-warn', !!warn);
        if (useAmount != null) {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'pm-use';
          btn.textContent = 'Use it';
          btn.addEventListener('click', () => fillTotal(useAmount));
          hint.append(' ', btn);
        }
      }

      function fillTotal(amount) {
        total.value = amount;
        autoFilled = String(amount);
        updateSummary();
      }

      function loadBalance(id) {
        if (balanceCtl) balanceCtl.abort();
        balanceCtl = new AbortController();
        setHint('Looking up balance…');
        jsonGet(balanceUrl.replace('__ID__', encodeURIComponent(id)), balanceCtl.signal)
          .then((d) => {
            if (hidden.value !== String(id)) return;
            const where = d.term ? ' for ' + d.term : '';
            if (d.balance > 0) {
              const msg = 'Outstanding' + where + ': UGX ' + nf.format(d.balance);
              if (total.value === '' || total.value === autoFilled) {
                fillTotal(d.balance);
                setHint(msg);
              } else {
                setHint(msg + '.', false, d.balance);
              }
            } else {
              if (autoFilled !== null && total.value === autoFilled) {
                total.value = '';
                autoFilled = null;
                updateSummary();
              }
              setHint(d.credit > 0
                ? 'Nothing owed' + where + '. In credit by UGX ' + nf.format(d.credit) + '.'
                : 'Nothing owed' + where + '.', true);
            }
          })
          .catch((e) => {
            if (e.name !== 'AbortError') setHint('Could not look up the balance. Enter the amount yourself.', true);
          });
      }

      function clearBalance() {
        if (balanceCtl) balanceCtl.abort();
        if (autoFilled !== null && total.value === autoFilled) total.value = '';
        autoFilled = null;
        setHint(defaultHint);
      }

      function selectStudent(id, name, keepTotal) {
        hidden.value = id;
        input.value = name;
        input.classList.remove('is-bad');
        studentErr.hidden = true;
        closeList();
        // After a failed submit the typed total is the user's own: only offer the balance.
        if (keepTotal && total.value !== '') autoFilled = null;
        loadBalance(id);
        updateSummary();
      }

      function render(students) {
        if (!students.length) { message('No students found'); return; }
        results.replaceChildren(...students.map((s) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'pm-opt';
          btn.setAttribute('role', 'option');
          const left = document.createElement('span');
          const name = document.createElement('span');
          name.className = 'pm-opt-name';
          name.textContent = studentName(s);
          const meta = document.createElement('span');
          meta.className = 'pm-opt-meta';
          meta.textContent = s.student_code || s.legacy_code || 'No code';
          left.append(name, meta);
          const cls = document.createElement('span');
          cls.className = 'pm-opt-class';
          const c = s.class || {};
          cls.textContent = [c.level_name, c.name && c.name !== 'N/A' ? c.name : ''].filter(Boolean).join(' · ');
          btn.append(left, cls);
          btn.addEventListener('click', () => { selectStudent(s.id, studentName(s)); installment.focus(); });
          return btn;
        }));
        openList();
      }

      function search(q) {
        if (searchCtl) searchCtl.abort();
        searchCtl = new AbortController();
        message('Searching…');
        jsonGet(searchUrl + '?q=' + encodeURIComponent(q), searchCtl.signal)
          .then((data) => { if (input.value.trim() === q) render(data.students || []); })
          .catch((e) => { if (e.name !== 'AbortError') message('Could not search students. Try again.'); });
      }

      input.addEventListener('input', () => {
        const q = input.value.trim();
        // Typing again means the earlier pick no longer matches the box.
        if (hidden.value) clearBalance();
        hidden.value = '';
        updateSummary();
        clearTimeout(searchTimer);
        if (q.length >= 2) {
          searchTimer = setTimeout(() => search(q), 300);
        } else {
          if (searchCtl) searchCtl.abort();
          closeList();
        }
      });

      input.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !results.hidden) {
          // Close the list, not the whole modal.
          e.preventDefault();
          e.stopPropagation();
          closeList();
          return;
        }
        const items = results.querySelectorAll('.pm-opt');
        if (!items.length || results.hidden) return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          activeIndex = e.key === 'ArrowDown'
            ? (activeIndex + 1) % items.length
            : (activeIndex - 1 + items.length) % items.length;
          items.forEach((el, i) => el.classList.toggle('is-active', i === activeIndex));
          items[activeIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
          e.preventDefault();
          if (activeIndex >= 0) items[activeIndex].click();
        }
      });

      modalEl.addEventListener('click', (e) => {
        if (!results.contains(e.target) && e.target !== input) closeList();
      });

      function updateSummary() {
        const t = parseFloat(total.value) || 0;
        const i = parseFloat(installment.value) || 0;
        const f = frequency.value;
        if (!(t > 0 && i > 0 && f)) { summary.hidden = true; return; }
        if (i > t) {
          summary.replaceChildren(document.createTextNode('The installment is bigger than the total.'));
          summary.hidden = false;
          return;
        }
        const n = Math.ceil(t / i);
        const span = f === 'weekly' ? [n, 'week'] : f === 'monthly' ? [n, 'month'] : [n * 3, 'month'];
        const strong = (txt) => { const s = document.createElement('strong'); s.textContent = txt; return s; };
        summary.replaceChildren(
          strong(n + (n === 1 ? ' payment' : ' payments')),
          ' of UGX ' + nf.format(i) + ', ' + f + ' · about ',
          strong(span[0] + ' ' + span[1] + (span[0] === 1 ? '' : 's')),
        );
        summary.hidden = false;
      }
      [total, installment, frequency].forEach((el) => {
        el.addEventListener('input', updateSummary);
        el.addEventListener('change', updateSummary);
      });

      form.addEventListener('submit', (e) => {
        if (!hidden.value) {
          e.preventDefault();
          input.classList.add('is-bad');
          studentErr.textContent = 'Pick a student from the search results.';
          studentErr.hidden = false;
          input.focus();
        }
      });

      function resetForm() {
        form.reset();
        hidden.value = '';
        input.value = '';
        installment.value = '';
        total.value = '';
        frequency.value = 'monthly';
        clearBalance();
        input.classList.remove('is-bad');
        studentErr.hidden = true;
        closeList();
        updateSummary();
      }

      let focusTarget = input;
      function openFor(student) {
        if (student && String(student.id) !== hidden.value) {
          resetForm();
          selectStudent(student.id, student.name);
        }
        focusTarget = hidden.value ? installment : input;
        modal.show();
      }
      modalEl.addEventListener('shown.bs.modal', () => focusTarget.focus());

      document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-plan-new]');
        if (!trigger) return;
        e.preventDefault();
        const id = trigger.dataset.studentId;
        openFor(id ? { id: id, name: trigger.dataset.studentName || '' } : null);
      });

      if (prefill) selectStudent(prefill.id, prefill.name, failed);
      updateSummary();

      if (autoOpen) {
        // Drop ?new and ?student_id so a reload or "back" after saving does not reopen it.
        try {
          const url = new URL(window.location.href);
          url.searchParams.delete('new');
          url.searchParams.delete('student_id');
          history.replaceState(history.state, '', url.pathname + url.search + url.hash);
        } catch (err) {}
        openFor(null);
      }
    })();
  </script>
@endpush
