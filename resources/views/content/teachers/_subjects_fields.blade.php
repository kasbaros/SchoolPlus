{{-- Main subject + "also teaches" for the add and edit teacher forms.
     Params: $px (id prefix), $main (current main subject), $others (array of names),
             $required (bool), $mainError (string|null) --}}
@php
  $choices = \App\Models\Teacher::subjectChoices((int) auth()->user()->school_id);
  $others  = array_values(array_filter((array) ($others ?? [])));
  $lower   = array_map('mb_strtolower', $choices);
  // Saved names that aren't in today's list still show, ticked.
  foreach ($others as $o) {
    if (!in_array(mb_strtolower($o), $lower, true)) { $choices[] = $o; $lower[] = mb_strtolower($o); }
  }
  $picked  = array_map('mb_strtolower', $others);
  $mainKey = mb_strtolower(trim((string) $main));
@endphp
<div class="sp-fld full">
  <label for="{{ $px }}Spec">Main subject
    @if ($required)<span class="req" aria-hidden="true">*</span>@else<span class="opt">optional</span>@endif
  </label>
  <input class="sp-ctl {{ $mainError ? 'is-bad' : '' }}" id="{{ $px }}Spec" name="subject_specialization" value="{{ $main }}"
         list="{{ $px }}SubjList" maxlength="255" placeholder="For example: Mathematics" autocomplete="off"
         aria-describedby="{{ $px }}SpecHint" data-main-subject @if ($required) required @endif @if ($mainError) aria-invalid="true" @endif>
  <datalist id="{{ $px }}SubjList">@foreach ($choices as $c)<option value="{{ $c }}">@endforeach</datalist>
  <p class="sp-hint" id="{{ $px }}SpecHint">Their major. It decides which department they usually belong in.</p>
  @if ($mainError)<p class="sp-err">{{ $mainError }}</p>@endif
</div>
@if ($choices)
  <fieldset class="sp-fld full tch-also" data-also>
    <legend>Also teaches <span class="opt">optional</span></legend>
    <div class="tch-also-list">
      @foreach ($choices as $c)
        @php $k = mb_strtolower($c); @endphp
        <label class="tch-also-chip">
          <input type="checkbox" name="other_subjects[]" value="{{ $c }}" @checked(in_array($k, $picked, true) && $k !== $mainKey) @disabled($k === $mainKey && $k !== '')>
          <span>{{ $c }}</span>
        </label>
      @endforeach
    </div>
  </fieldset>
@endif

@once
<style>
  .tch-also { border: 0; padding: 0; margin: 0; min-width: 0; }
  .tch-also legend { float: none; width: auto; margin: 0 0 .35rem; font-size: .8125rem; font-weight: 600; color: var(--tk-ink); }
  .tch-also-list { display: flex; flex-wrap: wrap; gap: .4rem; }
  .tch-also-chip { position: relative; display: inline-flex; align-items: center; cursor: pointer; }
  .tch-also-chip input { position: absolute; opacity: 0; width: 1px; height: 1px; }
  .tch-also-chip span { display: inline-flex; align-items: center; gap: .3rem; min-height: 32px; padding: 0 .7rem; border-radius: 999px; border: 1px solid var(--tk-border); background: var(--tk-surface-2); color: var(--tk-ink-2); font-size: .8125rem; font-weight: 500; transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease; }
  .tch-also-chip:hover span { border-color: var(--tk-ink-3); }
  .tch-also-chip input:checked + span { background: var(--brand-50, #eef2ff); border-color: var(--brand-500, #4f46e5); color: var(--brand-700, #3730a3); }
  .tch-also-chip input:checked + span::before { content: "\2713"; font-weight: 700; }
  .tch-also-chip input:focus-visible + span { outline: 2px solid var(--brand-500, #4f46e5); outline-offset: 2px; }
  .tch-also-chip input:disabled + span { opacity: .45; cursor: not-allowed; text-decoration: line-through; }
</style>
<script>
  // The main subject can't also be an "also teaches" subject.
  document.addEventListener('input', function (e) {
    if (!e.target.matches('[data-main-subject]')) return;
    var box = e.target.closest('form') && e.target.closest('form').querySelector('[data-also]');
    if (!box) return;
    var main = e.target.value.trim().toLowerCase();
    box.querySelectorAll('input[type="checkbox"]').forEach(function (c) {
      var same = main !== '' && c.value.toLowerCase() === main;
      if (same) c.checked = false;
      c.disabled = same;
    });
  });
</script>
@endonce
