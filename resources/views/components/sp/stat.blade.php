{{--
  SP page kit: one summary figure. Wrap several in <section class="sp-stats" aria-label="Summary">.
  <x-sp.stat :value="number_format($n)" label="Active teachers" />
  The default slot goes under the label (a split bar, a link with class sp-key).
--}}
@props(['value', 'label'])
<div {{ $attributes->merge(['class' => 'sp-stat']) }}>
  <span class="sp-num">{{ $value }}</span>
  <span class="sp-lbl">{{ $label }}</span>
  {{ $slot }}
</div>
