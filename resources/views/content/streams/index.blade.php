@extends('layouts/contentNavbarLayout')

@section('title', 'Rebalance streams')

@section('content')
@include('content.streams._style')

@php
  $lname = fn($lvl) => $names[$lvl] ?? ('Level ' . $lvl);
  $total = $students->flatten(1)->count();
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Classes" title="Rebalance streams"
    lede="Tick students, then pick the stream they go to. Fees stay the same, past results keep their old stream, and this year's subjects go with the student.">
    <x-slot:actions>
      <a href="{{ route('classes.index') }}" class="sp-button sp-quiet"><i class="bx bx-arrow-back" aria-hidden="true"></i> Classes</a>
    </x-slot:actions>
  </x-sp.page-header>

  @if ($levels->isEmpty())
    <x-sp.box title="Streams">
      <x-sp.empty icon="bx-git-branch" title="No class has more than one stream"
        text="Stream moves need at least two active classes at the same level, like S2 East and S2 West. Add a second stream under Classes first." />
    </x-sp.box>
  @else
    <nav aria-label="Class level">
      <ul class="st-levels">
        @foreach ($levels as $lvl => $group)
          <li><a href="{{ route('streams.index', ['level' => $lvl]) }}" @if ($lvl === $level) aria-current="page" @endif>{{ $lname($lvl) }} <small>{{ $group->count() }} streams</small></a></li>
        @endforeach
      </ul>
    </nav>

    <form method="POST" action="{{ route('streams.move') }}" id="stForm">
      @csrf

      <div class="st-tools">
        <div class="sp-search">
          <i class="bx bx-search" aria-hidden="true"></i>
          <label class="visually-hidden" for="stFind">Find a student</label>
          <input type="search" id="stFind" class="sp-ctl" style="padding-left:2.2rem;width:100%" placeholder="Find a student in {{ $lname($level) }}" autocomplete="off">
        </div>
      </div>

      <div class="st-tabs" role="tablist" aria-label="Streams in {{ $lname($level) }}">
        @foreach ($streams as $c)
          <button type="button" role="tab" id="stTab{{ $c->id }}" data-tab="{{ $c->id }}" aria-controls="stCol{{ $c->id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" @unless ($loop->first) tabindex="-1" @endunless>
            {{ $c->display_name }} <span data-tabn="{{ $c->id }}">{{ $students->get($c->id, collect())->count() }}</span>
          </button>
        @endforeach
      </div>

      <div class="st-board">
        @foreach ($streams as $c)
          @php
            $list = $students->get($c->id, collect());
            $boys = $list->filter(fn($s) => in_array(strtolower((string) $s->gender), ['m', 'male']))->count();
            $girls = $list->filter(fn($s) => in_array(strtolower((string) $s->gender), ['f', 'female']))->count();
          @endphp
          <section class="st-col {{ $loop->first ? 'is-shown' : '' }}" id="stCol{{ $c->id }}" data-col="{{ $c->id }}" aria-labelledby="stH{{ $c->id }}">
            <header>
              <div>
                <h2 id="stH{{ $c->id }}">{{ $c->display_name }}</h2>
                <span class="meta">{{ $boys }} boys · {{ $girls }} girls</span>
              </div>
              <div class="st-count" aria-live="polite"><span data-n>{{ $list->count() }}</span><span class="delta" data-d></span></div>
            </header>
            @if ($list->isEmpty())
              <p class="none">No current students in this stream.</p>
            @else
              <div class="sel">
                <label><input type="checkbox" data-all="{{ $c->id }}"> Select all</label>
                <span data-picked="{{ $c->id }}"></span>
              </div>
              <ul class="st-list">
                @foreach ($list as $s)
                  @php
                    $name = trim($s->first_name . ' ' . $s->surname . ' ' . $s->other_names);
                    $code = $s->student_code ?: $s->legacy_code;
                  @endphp
                  <li data-find="{{ \Illuminate\Support\Str::lower($name . ' ' . $code . ' ' . $s->legacy_code) }}">
                    <label>
                      <input type="checkbox" name="students[]" value="{{ $s->id }}" data-from="{{ $c->id }}" data-name="{{ $name ?: 'Unnamed student' }}"
                        @checked(in_array((string) $s->id, (array) old('students', []), true))>
                      <span class="who"><strong>{{ $name ?: 'Unnamed student' }}</strong><small>{{ $code ?: 'No code' }}</small></span>
                      <span class="g">{{ strtoupper(substr((string) $s->gender, 0, 1)) }}</span>
                    </label>
                  </li>
                @endforeach
              </ul>
            @endif
          </section>
        @endforeach
      </div>

      <input type="hidden" name="to" id="stTo" value="">

      <div class="st-bar" role="region" aria-label="Move ticked students">
        <p class="picked m-0" aria-live="polite">
          <span id="stPickedText">Tick students to move them</span>
          <button type="button" class="st-clear" id="stClear" hidden>Clear</button>
        </p>
        <div class="go" role="group" aria-labelledby="stGoL">
          <span class="lbl" id="stGoL">Move to</span>
          @foreach ($streams as $c)
            @php $n = $students->get($c->id, collect())->count(); @endphp
            <button type="button" class="st-target" data-to="{{ $c->id }}" disabled>
              <span class="nm">{{ $c->display_name }}</span>
              <span class="nums" data-nums>{{ $n }}</span>
            </button>
          @endforeach
        </div>
      </div>

      <div class="modal fade sp-dialog" id="stConfirm" tabindex="-1" aria-labelledby="stConfirmT" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h2 class="modal-title h5" id="stConfirmT">Move students</h2>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <ul class="st-who" id="stWho"></ul>
              <div class="st-warn" id="stWarn" hidden></div>
              <div class="st-field">
                <label for="stReason">Reason</label>
                <select name="reason" id="stReason" class="sp-ctl" required>
                  <option value="">Choose a reason</option>
                  @foreach ($reasons as $key => $label)
                    <option value="{{ $key }}" @selected(old('reason') === $key)>{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="st-field">
                <label for="stNote">Note <span class="sp-hint">(optional)</span></label>
                <textarea name="note" id="stNote" class="sp-ctl" rows="2" maxlength="500" placeholder="Anything the next person should know">{{ old('note') }}</textarea>
              </div>
              <p class="sp-hint m-0">Fees don't change. This year's subjects move with each student, and any compulsory subject of the new stream they lack is added. You can undo a student's latest move under Recent moves or on their profile.</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="sp-button sp-go" id="stGo">Move</button>
            </div>
          </div>
        </div>
      </div>
    </form>
  @endif

  <x-sp.box title="Recent moves">
    @if ($recent->isEmpty())
      <x-sp.empty icon="bx-history" title="No moves yet" text="Moves in {{ $level ? $lname($level) : 'this school' }} will be listed here." />
    @else
      <div class="table-responsive">
        <table class="st-moves">
          <thead><tr><th scope="col">Student</th><th scope="col">Move</th><th scope="col" class="hide-sm">Reason</th><th scope="col" class="hide-sm">By</th><th scope="col"><span class="visually-hidden">Status</span></th></tr></thead>
          <tbody>
            @foreach ($recent as $m)
              @php $sn = $m->student ? trim($m->student->first_name . ' ' . $m->student->surname) : 'Removed student'; @endphp
              <tr class="{{ $m->undone_at ? 'is-undone' : '' }}">
                <td>
                  @if ($m->student)<a href="{{ route('students.show', $m->student_id) }}">{{ $sn }}</a>@else<strong>{{ $sn }}</strong>@endif
                  <small>{{ $m->created_at->format('j M Y') }}</small>
                </td>
                <td>{{ $m->fromClass->display_name ?? '—' }} → <strong>{{ $m->toClass->display_name ?? '—' }}</strong></td>
                <td class="hide-sm">{{ $m->reason_label }}@if ($m->note)<small>{{ \Illuminate\Support\Str::limit($m->note, 60) }}</small>@endif</td>
                <td class="hide-sm">{{ $m->mover->name ?? '—' }}</td>
                <td class="act">
                  @if ($m->undone_at)
                    <span class="sp-pill off">Undone</span>
                  @elseif (isset($undoable[$m->id]))
                    <form method="POST" action="{{ route('streams.undo', $m->id) }}" data-confirm="Put {{ $sn }} back in {{ $m->fromClass->display_name ?? 'their old stream' }}?">
                      @csrf
                      <button type="submit" class="st-undo"><i class="bx bx-undo" aria-hidden="true"></i> Undo</button>
                    </form>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </x-sp.box>
</div>

<script>
(function () {
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.dataset.confirm)) { e.preventDefault(); return; }
      var b = f.querySelector('button'); b.disabled = true; b.textContent = 'Undoing…';
    });
  });

  var form = document.getElementById('stForm');
  if (!form) return;
  var to = document.getElementById('stTo');
  var targets = Array.prototype.slice.call(form.querySelectorAll('.st-target'));
  var cols = Array.prototype.slice.call(form.querySelectorAll('.st-col'));
  var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="students[]"]'));
  var names = {};
  cols.forEach(function (col) { names[col.dataset.col] = col.querySelector('h2').textContent; });
  var base = {};
  cols.forEach(function (col) { base[col.dataset.col] = boxes.filter(function (b) { return b.dataset.from === col.dataset.col; }).length; });
  var preview = '';

  function picked() { return boxes.filter(function (b) { return b.checked; }); }
  function movingTo(id) { return picked().filter(function (b) { return b.dataset.from !== id; }); }
  function signed(d) { return d > 0 ? '+' + d : '−' + (-d); }

  function update() {
    var p = picked(), shown = preview || to.value;
    var moving = shown ? movingTo(shown) : [];

    document.getElementById('stPickedText').innerHTML = p.length
      ? '<b>' + p.length + '</b> ticked'
      : 'Tick students to move them';
    document.getElementById('stClear').hidden = p.length === 0;

    targets.forEach(function (t) {
      var id = t.dataset.to, n = movingTo(id).length;
      t.disabled = n === 0;
      t.querySelector('[data-nums]').textContent = n ? base[id] + ' → ' + (base[id] + n) : base[id];
      t.setAttribute('aria-label', n ? 'Move ' + n + ' to ' + names[id] + ', making ' + (base[id] + n) : names[id] + ', ' + base[id] + ' students');
    });

    cols.forEach(function (col) {
      var id = col.dataset.col;
      var out = moving.filter(function (b) { return b.dataset.from === id; }).length;
      var d = (shown === id ? moving.length : 0) - out;
      col.classList.toggle('is-target', !!shown && shown === id);
      col.querySelector('[data-n]').textContent = base[id] + d;
      var del = col.querySelector('[data-d]');
      del.textContent = d ? signed(d) + ' from ' + base[id] : '';
      del.className = 'delta' + (d > 0 ? ' up' : d < 0 ? ' down' : '');
      var tabn = form.querySelector('[data-tabn="' + id + '"]');
      if (tabn) tabn.textContent = base[id] + d;

      var mine = p.filter(function (b) { return b.dataset.from === id; }).length;
      var lab = form.querySelector('[data-picked="' + id + '"]');
      if (lab) lab.textContent = mine ? mine + ' ticked' : '';
      var all = form.querySelector('[data-all="' + id + '"]');
      if (all) {
        all.checked = mine > 0 && mine === base[id];
        all.indeterminate = mine > 0 && mine < base[id];
      }
    });
    boxes.forEach(function (b) { b.closest('li').classList.toggle('is-on', b.checked); });
  }

  form.addEventListener('change', function (e) {
    if (e.target.dataset.all) {
      boxes.forEach(function (b) {
        if (b.dataset.from === e.target.dataset.all && !b.closest('li').hidden) b.checked = e.target.checked;
      });
    }
    update();
  });

  document.getElementById('stClear').addEventListener('click', function () {
    boxes.forEach(function (b) { b.checked = false; });
    update();
  });

  var find = document.getElementById('stFind');
  find.addEventListener('input', function () {
    var q = find.value.trim().toLowerCase();
    form.querySelectorAll('.st-list li').forEach(function (li) { li.hidden = q !== '' && li.dataset.find.indexOf(q) === -1; });
  });

  // Phone tabs: one stream at a time.
  var tabs = Array.prototype.slice.call(form.querySelectorAll('[data-tab]'));
  function showTab(id, focus) {
    tabs.forEach(function (t) {
      var on = t.dataset.tab === id;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      if (on && focus) t.focus();
    });
    cols.forEach(function (c) { c.classList.toggle('is-shown', c.dataset.col === id); });
  }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { showTab(t.dataset.tab); });
    t.addEventListener('keydown', function (e) {
      var j = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : null;
      if (j === null) return;
      e.preventDefault();
      showTab(tabs[(j + tabs.length) % tabs.length].dataset.tab, true);
    });
  });

  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  targets.forEach(function (t) {
    t.addEventListener('mouseenter', function () { if (!t.disabled) { preview = t.dataset.to; update(); } });
    t.addEventListener('focus', function () { if (!t.disabled) { preview = t.dataset.to; update(); } });
    t.addEventListener('mouseleave', function () { preview = ''; update(); });
    t.addEventListener('blur', function () { preview = ''; update(); });
    t.addEventListener('click', function () { openConfirm(t.dataset.to); });
  });

  function openConfirm(target) {
    var moving = movingTo(target);
    if (!moving.length) return;
    // Students already in the target stream are skipped by the server; untick them so the summary is honest.
    picked().forEach(function (b) { if (b.dataset.from === target) b.checked = false; });
    to.value = target;
    preview = '';
    update();

    document.getElementById('stConfirmT').textContent = 'Move ' + moving.length + (moving.length === 1 ? ' student' : ' students') + ' to ' + names[target] + '?';
    document.getElementById('stWho').innerHTML = moving.map(function (b) {
      return '<li>' + esc(b.dataset.name) + '<span>from ' + esc(names[b.dataset.from]) + '</span></li>';
    }).join('');
    document.getElementById('stGo').textContent = 'Move to ' + names[target];

    var warn = document.getElementById('stWarn');
    warn.hidden = true;
    var body = new FormData();
    body.append('_token', form.querySelector('[name=_token]').value);
    body.append('to', target);
    moving.forEach(function (b) { body.append('students[]', b.value); });
    fetch(@json(route('streams.check')), { method: 'POST', body: body, headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : { warnings: {} }; })
      .then(function (res) {
        if (to.value !== target) return;
        var items = [];
        moving.forEach(function (b) {
          (res.warnings[b.value] || []).forEach(function (w) { items.push('<li><b>' + esc(b.dataset.name) + ':</b> ' + esc(w) + '</li>'); });
        });
        if (!items.length) return;
        warn.innerHTML = '<strong><i class="bx bx-error" aria-hidden="true"></i> Check before moving</strong><ul>' + items.join('') + '</ul><p class="m-0 mt-1">You can still move them; sort their subjects out afterwards.</p>';
        warn.hidden = false;
      })
      .catch(function () {});

    bootstrap.Modal.getOrCreateInstance(document.getElementById('stConfirm')).show();
  }

  document.getElementById('stConfirm').addEventListener('hidden.bs.modal', function () {
    if (document.getElementById('stGo').disabled) return;
    to.value = '';
    update();
  });

  form.addEventListener('submit', function (e) {
    if (!to.value) { e.preventDefault(); return; }
    var go = document.getElementById('stGo');
    go.disabled = true; go.textContent = 'Moving…';
  });
  update();
})();
</script>
@endsection
