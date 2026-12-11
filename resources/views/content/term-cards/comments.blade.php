@extends('layouts/contentNavbarLayout')

@section('title', 'Report card comments - Academics')

@section('content')
<style>
  .rcc-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; margin-bottom: 1rem; }
  .rcc-bar .sp-ctl { min-width: 200px; }
  .rcc-bar label { display: block; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); margin-bottom: .25rem; }
  .rcc-classes { flex: 1; min-width: 0; overflow-x: auto; scrollbar-width: none; }
  .rcc-classes::-webkit-scrollbar { display: none; }
  .rcc-classes .lvl { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; color: var(--tk-primary); }
  .rcc-classes .n { font-size: .75rem; color: var(--tk-ink-3); font-weight: 500; }

  .rcc-tools { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-bottom: 1rem; }
  .rcc-tools .sp-hint { flex: 1 1 280px; }

  .rcc-list { list-style: none; margin: 0; padding: 0; }
  .rcc-item { display: grid; grid-template-columns: 220px minmax(0, 1fr) minmax(0, 1fr) 150px; gap: 1rem; padding: 1rem; border-bottom: 1px solid var(--tk-border); align-items: start; }
  .rcc-item:last-child { border-bottom: 0; }
  @media (max-width: 1199.98px) { .rcc-item { grid-template-columns: 1fr 1fr; } }
  @media (max-width: 767.98px) { .rcc-item { grid-template-columns: 1fr; } }

  .rcc-who { display: flex; gap: .75rem; align-items: flex-start; }
  .rcc-photo { position: relative; width: 64px; height: 64px; flex: none; }
  .rcc-photo img, .rcc-photo .ph { width: 64px; height: 64px; border-radius: 12px; object-fit: cover; border: 1px solid var(--tk-border); }
  .rcc-photo .ph { display: grid; place-items: center; background: var(--tk-surface-2); color: var(--tk-ink-3); font-weight: 700; }
  .rcc-who strong { display: block; color: var(--tk-ink); font-weight: 600; line-height: 1.25; }
  .rcc-who .meta { display: block; font-size: .75rem; color: var(--tk-ink-3); margin-top: .15rem; }
  .rcc-who .acts { display: flex; gap: .35rem; margin-top: .45rem; flex-wrap: wrap; }
  .rcc-who .acts button, .rcc-who .acts label { font-size: .75rem; padding: .2rem .5rem; }

  .rcc-field label { display: block; font-size: .75rem; font-weight: 600; color: var(--tk-ink-2); margin-bottom: .25rem; }
  .rcc-field textarea { min-height: 76px; resize: vertical; font-size: .875rem; }
  .rcc-field .under { display: flex; justify-content: space-between; gap: .5rem; margin-top: .25rem; font-size: .75rem; color: var(--tk-ink-3); min-height: 1.1rem; }
  .rcc-field .use { border: 0; background: none; padding: 0; color: var(--tk-primary); font-weight: 600; cursor: pointer; }
  .rcc-field .use:hover { text-decoration: underline; }
  .rcc-state.is-ok { color: var(--tk-ok, #1a7f37); }
  .rcc-state.is-bad { color: var(--tk-bad); }
</style>

@php
  $rows = collect($cards);
  $q = fn($extra = []) => array_merge(['term' => $term?->id, 'class' => $class?->id], $extra);
@endphp

<div class="sp-page">
  <x-sp.page-header eyebrow="Academics · Report cards" title="Comments & photos"
    lede="Write each learner's comments for the term and add their photo. Every box saves as you leave it. An empty box shows a suggestion from the learner's results, and the card uses that suggestion until someone writes a comment.">
    <x-slot:actions>
      <a href="{{ route('report-cards.index', $q()) }}" class="sp-button sp-quiet"><i class="bx bx-arrow-back" aria-hidden="true"></i> Report cards</a>
    </x-slot:actions>
  </x-sp.page-header>

  @if ($terms->isEmpty() || $classes->isEmpty())
    <x-sp.empty icon="bx-comment-x" title="Nothing to comment on yet" text="Comments open once the school has terms and classes." />
  @else
    <div class="rcc-bar">
      <form method="GET" action="{{ route('term-cards.comments') }}">
        <input type="hidden" name="class" value="{{ $class?->id }}">
        <label for="rccTerm">Term</label>
        <select id="rccTerm" name="term" class="sp-ctl form-select" onchange="this.form.submit()">
          @foreach ($terms as $t)
            <option value="{{ $t->id }}" @selected($term && $term->id === $t->id)>{{ trim($t->type . ' ' . $t->academic_year) }}{{ $t->is_current ? ' (current)' : '' }}</option>
          @endforeach
        </select>
      </form>
      <div class="rcc-classes">
        <nav class="sp-seg" aria-label="Pick a class">
          @foreach ($classes as $k)
            <a href="{{ route('term-cards.comments', ['term' => $term?->id, 'class' => $k->id]) }}" @if ($class && $class->id === $k->id) aria-current="page" @endif>
              <span class="lvl">{{ $k->level_name }}</span>
              {{ trim(\Illuminate\Support\Str::after($k->display_name, $k->level_name)) ?: '' }}
              <span class="n">{{ $k->students_count }}</span>
            </a>
          @endforeach
        </nav>
      </div>
    </div>

    @if ($rows->isEmpty())
      <x-sp.empty icon="bx-user-x" :title="'No learners in ' . $class->display_name" text="Add learners to this class first." />
    @else
      <div class="rcc-tools">
        <button type="button" class="sp-button sp-quiet sp-sm" data-fill="class">Fill empty class teacher comments with suggestions</button>
        <button type="button" class="sp-button sp-quiet sp-sm" data-fill="head">Fill empty head teacher comments with suggestions</button>
        <p class="sp-hint" id="rccFillMsg" role="status" aria-live="polite">Filling saves the suggestions as written comments, so you can then edit them one by one.</p>
      </div>

      <x-sp.box :title="$class->display_name . ' · ' . trim($term->type . ' ' . $term->academic_year) . ' · ' . $rows->count() . ' ' . str('learner')->plural($rows->count())" id="rccListH">
        <ul class="rcc-list">
          @foreach ($rows as $c)
            @php $st = $c['student']; $rm = $c['remarks']; @endphp
            <li class="rcc-item" data-student="{{ $st->id }}">
              <div class="rcc-who">
                <div class="rcc-photo">
                  @if ($st->photo)
                    <img src="{{ asset('storage/' . $st->photo) }}" alt="Photo of {{ $c['name'] }}">
                  @else
                    <span class="ph" aria-hidden="true">{{ mb_substr($st->first_name, 0, 1) }}{{ mb_substr($st->surname, 0, 1) }}</span>
                  @endif
                </div>
                <div>
                  <strong>{{ $c['name'] }}</strong>
                  <span class="meta">{{ $c['assessed'] ? $c['overall']['headline'] : 'No marks this term' }}</span>
                  @can('edit students')
                    <div class="acts">
                      <label class="sp-button sp-quiet sp-sm" style="margin: 0;">
                        {{ $st->photo ? 'Change photo' : 'Add photo' }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="visually-hidden" data-photo>
                      </label>
                      @if ($st->photo)<button type="button" class="sp-button sp-quiet sp-sm" data-photo-remove>Remove</button>@endif
                    </div>
                  @endcan
                </div>
              </div>

              <div class="rcc-field">
                <label for="ct{{ $st->id }}">Class teacher's comment</label>
                <textarea id="ct{{ $st->id }}" class="sp-ctl form-control" maxlength="600" data-field="class_teacher_comment"
                  placeholder="{{ $rm['suggested']['class'] }}">{{ $rm['class_saved'] ? $rm['class'] : '' }}</textarea>
                <div class="under">
                  @if (!$rm['class_saved'] && $rm['suggested']['class'])<button type="button" class="use" data-use="{{ $rm['suggested']['class'] }}">Use suggestion</button>@else<span></span>@endif
                  <span class="rcc-state" aria-live="polite"></span>
                </div>
              </div>

              <div class="rcc-field">
                <label for="ht{{ $st->id }}">Head teacher's comment</label>
                <textarea id="ht{{ $st->id }}" class="sp-ctl form-control" maxlength="600" data-field="head_teacher_comment"
                  placeholder="{{ $rm['suggested']['head'] }}">{{ $rm['head_saved'] ? $rm['head'] : '' }}</textarea>
                <div class="under">
                  @if (!$rm['head_saved'] && $rm['suggested']['head'])<button type="button" class="use" data-use="{{ $rm['suggested']['head'] }}">Use suggestion</button>@else<span></span>@endif
                  <span class="rcc-state" aria-live="polite"></span>
                </div>
              </div>

              <div class="rcc-field">
                <label for="cd{{ $st->id }}">Conduct</label>
                <select id="cd{{ $st->id }}" class="sp-ctl form-select" data-field="conduct">
                  <option value="">Not shown</option>
                  @foreach ($conducts as $cd)
                    <option @selected($rm['conduct'] === $cd)>{{ $cd }}</option>
                  @endforeach
                </select>
                <div class="under"><span></span><span class="rcc-state" aria-live="polite"></span></div>
              </div>
            </li>
          @endforeach
        </ul>
      </x-sp.box>
    @endif
  @endif
</div>

@if ($term && $class)
<script>
(function () {
  var token = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
  var termId = {{ (int) $term->id }};
  var saveUrl = @json(route('term-cards.comments.save'));
  var photoUrl = @json(route('term-cards.photo', '__ID__'));
  var fillUrl = @json(route('term-cards.comments.fill', $class->id));

  function state(field, text, kind) {
    var el = field.closest('.rcc-field').querySelector('.rcc-state');
    el.textContent = text;
    el.className = 'rcc-state' + (kind ? ' is-' + kind : '');
  }

  function save(field) {
    var li = field.closest('[data-student]');
    if (field.dataset.last === field.value) return;
    state(field, 'Saving…');
    fetch(saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify({ student_id: li.dataset.student, term_id: termId, field: field.dataset.field, value: field.value })
    }).then(function (r) {
      if (!r.ok) throw new Error();
      return r.json();
    }).then(function (j) {
      field.dataset.last = field.value;
      state(field, 'Saved ' + j.saved_at, 'ok');
    }).catch(function () {
      state(field, 'Not saved. Check your connection and try again.', 'bad');
    });
  }

  document.querySelectorAll('[data-field]').forEach(function (f) {
    f.dataset.last = f.value;
    f.addEventListener(f.tagName === 'SELECT' ? 'change' : 'blur', function () { save(f); });
  });

  document.querySelectorAll('[data-use]').forEach(function (b) {
    b.addEventListener('click', function () {
      var ta = b.closest('.rcc-field').querySelector('textarea');
      ta.value = b.dataset.use;
      b.replaceWith(document.createElement('span'));
      save(ta);
      ta.focus();
    });
  });

  document.querySelectorAll('[data-photo]').forEach(function (input) {
    input.addEventListener('change', function () {
      if (!input.files.length) return;
      var li = input.closest('[data-student]');
      var body = new FormData();
      body.append('photo', input.files[0]);
      var label = input.closest('label');
      label.firstChild.textContent = 'Uploading… ';
      fetch(photoUrl.replace('__ID__', li.dataset.student), { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: body })
        .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
        .then(function (j) {
          li.querySelector('.rcc-photo').innerHTML = '<img src="' + j.url + '" alt="">';
          label.firstChild.textContent = 'Change photo ';
        })
        .catch(function () { label.firstChild.textContent = 'Upload failed, try again '; });
    });
  });

  document.querySelectorAll('[data-photo-remove]').forEach(function (b) {
    b.addEventListener('click', function () {
      var li = b.closest('[data-student]');
      fetch(photoUrl.replace('__ID__', li.dataset.student), { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token } })
        .then(function (r) { if (!r.ok) throw new Error(); location.reload(); })
        .catch(function () { b.textContent = 'Failed'; });
    });
  });

  document.querySelectorAll('[data-fill]').forEach(function (b) {
    b.addEventListener('click', function () {
      var msg = document.getElementById('rccFillMsg');
      b.disabled = true;
      msg.textContent = 'Filling…';
      fetch(fillUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify({ term_id: termId, field: b.dataset.fill })
      }).then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
        .then(function (j) { msg.textContent = j.filled + ' comments filled. Reloading…'; location.reload(); })
        .catch(function () { msg.textContent = 'Could not fill the comments. Try again.'; b.disabled = false; });
    });
  });
})();
</script>
@endif
@endsection
