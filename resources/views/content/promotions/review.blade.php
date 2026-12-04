@extends('layouts/contentNavbarLayout')

@section('title', 'Review students - Year-end promotion')

@section('content')
@include('content.promotions._style')

@php
  $total = $groups->sum(fn($g) => $g['students']->count());
  $gradTotal = $groups->where('graduate', true)->sum(fn($g) => $g['students']->count());
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Year-end promotion" title="Review students"
    :lede="'Everyone is set to move up to ' . $window['to_year'] . '. Change anyone who should repeat their class or be left out of this run.'">
    <x-slot:actions>
      <a href="{{ route('promotions.index') }}" class="sp-button sp-quiet"><i class="bx bx-left-arrow-alt"></i> Back to plan</a>
    </x-slot:actions>
  </x-sp.page-header>

  <ol class="pr-steps" aria-label="Steps">
    <li class="is-done"><span class="dot"><i class="bx bx-check"></i></span> Plan the classes</li>
    <li aria-current="step"><span class="dot">2</span> Review students</li>
    <li><span class="dot">3</span> Confirm and run</li>
  </ol>

  @if ($errors->any())
    <div class="sp-note" role="alert"><i class="bx bx-error-circle" aria-hidden="true"></i>
      <div><strong>Not run yet</strong><p>{{ $errors->first() }}</p></div>
    </div>
  @endif

  @if ($groups->isEmpty() || $total === 0)
    <x-sp.box title="Nobody left to move">
      <x-sp.empty icon="bx-check-double" title="Everyone in these classes has already moved"
        text="All students in the classes you chose already have a promotion for {{ $window['to_year'] }}. Undo the last run first if you need to redo it." />
    </x-sp.box>
  @else
    <form method="POST" action="{{ route('promotions.run') }}" id="prRun">
      @csrf
      @foreach ($plan as $from => $to)
        <input type="hidden" name="plan[{{ $from }}]" value="{{ $to }}">
      @endforeach

      <div class="pr-tools">
        <div class="sp-search">
          <i class="bx bx-search" aria-hidden="true"></i>
          <label class="visually-hidden" for="prFind">Find a student</label>
          <input type="search" id="prFind" class="sp-ctl" style="padding-left:2.2rem;width:100%" placeholder="Find a student by name or code" autocomplete="off">
        </div>
      </div>

      @foreach ($groups as $g)
        @php $gid = $g['from']->id; @endphp
        <x-sp.box :id="'prG' . $gid" class="pr-group">
          <x-slot:title>
            {{ $g['from']->display_name }}
            <span class="to">→ {{ $g['graduate'] ? 'Graduate' : $g['to']->display_name }}</span>
          </x-slot:title>
          @if ($g['students']->isNotEmpty())
            <x-slot:actions>
              <div class="pr-bulk" role="group" aria-label="Set everyone in {{ $g['from']->display_name }}">
                <button type="button" class="sp-button sp-plain sp-sm" data-all="promote" data-group="{{ $gid }}">All {{ $g['graduate'] ? 'graduate' : 'move up' }}</button>
                <button type="button" class="sp-button sp-plain sp-sm" data-all="repeat" data-group="{{ $gid }}">All repeat</button>
                @if ($g['exit'])
                  <button type="button" class="sp-button sp-plain sp-sm" data-all="graduate" data-group="{{ $gid }}">All finished</button>
                @endif
              </div>
            </x-slot:actions>
          @endif

          @if ($g['students']->isEmpty())
            <p class="pr-done">All {{ $g['done'] }} students here have already moved.</p>
          @else
            @if ($g['exit'])
              <p class="pr-exit"><i class="bx bx-award" aria-hidden="true"></i><span>{{ $g['exit'] }}: mark anyone who is not coming back for {{ $g['to']->display_name }} as <b>Finished</b>. They leave the school as alumni instead of moving up.</span></p>
            @endif
            <ul class="pr-list" data-group="{{ $gid }}">
              @foreach ($g['students'] as $s)
                @php
                  $name = trim($s->first_name . ' ' . $s->surname . ' ' . $s->other_names);
                  $code = $s->student_code ?: $s->legacy_code;
                @endphp
                <li class="pr-stu" data-find="{{ \Illuminate\Support\Str::lower($name . ' ' . $code . ' ' . $s->legacy_code) }}">
                  <div class="who"><strong>{{ $name ?: 'Unnamed student' }}</strong><small>{{ $code ?: 'No code' }}</small></div>
                  <div class="pr-choice" role="radiogroup" aria-label="{{ $name }}">
                    <input type="radio" name="choice[{{ $s->id }}]" id="c{{ $s->id }}p" value="promote" checked><label for="c{{ $s->id }}p">{{ $g['graduate'] ? 'Graduate' : 'Move up' }}</label>
                    <input type="radio" name="choice[{{ $s->id }}]" id="c{{ $s->id }}r" value="repeat"><label for="c{{ $s->id }}r">Repeat</label>
                    @if ($g['exit'])
                      <input type="radio" name="choice[{{ $s->id }}]" id="c{{ $s->id }}f" value="graduate"><label for="c{{ $s->id }}f" title="{{ $g['exit'] }} and leaves the school">Finished</label>
                    @endif
                    <input type="radio" name="choice[{{ $s->id }}]" id="c{{ $s->id }}x" value="exclude"><label for="c{{ $s->id }}x">Leave out</label>
                  </div>
                </li>
              @endforeach
            </ul>
            @if ($g['done'])<p class="pr-done">{{ $g['done'] }} more already moved and are not shown.</p>@endif
          @endif
        </x-sp.box>
      @endforeach

      <div class="pr-bar">
        <div class="pr-tally" aria-live="polite">
          <span><b data-t="promote">{{ $total - $gradTotal }}</b> move up</span>
          <span><b data-t="graduate">{{ $gradTotal }}</b> graduate or finish</span>
          <span><b data-t="repeat">0</b> repeat</span>
          <span><b data-t="exclude">0</b> left out</span>
        </div>
        <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#prConfirm">Run promotion…</button>
      </div>

      <div class="modal fade sp-dialog" id="prConfirm" tabindex="-1" aria-labelledby="prConfirmT" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h2 class="modal-title h5" id="prConfirmT">Run promotion to {{ $window['to_year'] }}?</h2>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <ul class="pr-sum">
                <li><span>Move up a class</span><b data-t="promote">{{ $total - $gradTotal }}</b></li>
                <li><span>Graduate or finish and leave the school</span><b data-t="graduate">{{ $gradTotal }}</b></li>
                <li><span>Repeat their class</span><b data-t="repeat">0</b></li>
                <li><span>Left out of this run</span><b data-t="exclude">0</b></li>
                <li class="total"><span>Students changed</span><b data-t="moved">{{ $total }}</b></li>
              </ul>
              <p class="sp-hint">Each student moves class straight away, and anyone graduating or finishing is marked as alumni. You can undo this run afterwards as long as it is the latest one.</p>
              <label class="pr-confirm"><input type="checkbox" name="confirm" value="1" id="prOk" required> I have checked the list and want to run it.</label>
            </div>
            <div class="modal-footer">
              <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Keep reviewing</button>
              <button type="submit" class="sp-button sp-go" id="prGo" disabled>Run promotion</button>
            </div>
          </div>
        </div>
      </div>
    </form>
  @endif
</div>

<script>
(function () {
  var form = document.getElementById('prRun');
  if (!form) return;
  var grad = {};
  @foreach ($groups as $g) grad[{{ $g['from']->id }}] = {{ $g['graduate'] ? 'true' : 'false' }}; @endforeach

  function tally() {
    var t = { promote: 0, graduate: 0, repeat: 0, exclude: 0 };
    form.querySelectorAll('.pr-list').forEach(function (list) {
      var g = list.dataset.group;
      list.querySelectorAll('.pr-stu').forEach(function (li) {
        var v = (li.querySelector('input:checked') || {}).value || 'promote';
        li.classList.toggle('is-repeat', v === 'repeat');
        li.classList.toggle('is-exclude', v === 'exclude');
        li.classList.toggle('is-finish', v === 'graduate');
        if (v === 'promote' && grad[g]) v = 'graduate';
        t[v]++;
      });
    });
    t.moved = t.promote + t.graduate + t.repeat;
    form.querySelectorAll('[data-t]').forEach(function (el) { el.textContent = t[el.dataset.t]; });
  }

  form.addEventListener('change', function (e) {
    if (e.target.name && e.target.name.indexOf('choice[') === 0) tally();
    if (e.target.id === 'prOk') document.getElementById('prGo').disabled = !e.target.checked;
  });

  form.querySelectorAll('[data-all]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      form.querySelectorAll('.pr-list[data-group="' + btn.dataset.group + '"] input[value="' + btn.dataset.all + '"]')
        .forEach(function (r) { r.checked = true; });
      tally();
    });
  });

  var find = document.getElementById('prFind');
  find.addEventListener('input', function () {
    var q = find.value.trim().toLowerCase();
    form.querySelectorAll('.pr-stu').forEach(function (li) {
      li.hidden = q !== '' && li.dataset.find.indexOf(q) === -1;
    });
  });

  form.addEventListener('submit', function () {
    var go = document.getElementById('prGo');
    go.disabled = true; go.textContent = 'Running…';
  });
  tally();
})();
</script>
@endsection
