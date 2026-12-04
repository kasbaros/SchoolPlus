{{--
  SP page kit: page header. Styles: .sp-head in public/assets/css/glass.css.
  <x-sp.page-header eyebrow="Staff" title="Teachers" lede="Short sentence.">
    <x-slot:actions> buttons </x-slot:actions>
  </x-sp.page-header>
  Put anything extra under the title in the default slot.
  For a title with markup, pass <x-slot:heading> instead of title.
--}}
@props(['eyebrow' => null, 'title' => null, 'lede' => null])
<header {{ $attributes->merge(['class' => 'sp-head']) }}>
  <div>
    @if ($eyebrow)<p class="sp-eyebrow">{{ $eyebrow }}</p>@endif
    <h1 class="sp-title">{{ $heading ?? $title }}</h1>
    @if ($lede)<p class="sp-lede">{{ $lede }}</p>@endif
    {{ $slot }}
  </div>
  @isset($actions)
    <div class="sp-head-actions">{{ $actions }}</div>
  @endisset
</header>
