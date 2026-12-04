{{--
  SP page kit: empty state.
  <x-sp.empty icon="bx-chalkboard" title="Add your first teacher" text="Why this is empty.">
    optional buttons
  </x-sp.empty>
--}}
@props(['icon' => 'bx-search-alt', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'sp-empty']) }}>
  <div class="ico"><i class="bx {{ $icon }}" aria-hidden="true"></i></div>
  <h2>{{ $title }}</h2>
  @if ($text)<p>{{ $text }}</p>@endif
  {{ $slot }}
</div>
