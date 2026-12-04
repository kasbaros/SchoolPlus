{{--
  SP page kit: titled box.
  <x-sp.box title="Contact" id="tchContactH"> body </x-sp.box>
  `id` is the heading id the section is labelled by. Put header buttons in <x-slot:actions>.
--}}
@props(['title', 'id' => null])
@php $hid = $id ?: 'spbox-' . \Illuminate\Support\Str::random(6); @endphp
<section {{ $attributes->merge(['class' => 'sp-box']) }} aria-labelledby="{{ $hid }}">
  <header><h2 id="{{ $hid }}">{{ $title }}</h2>@isset($actions){{ $actions }}@endisset</header>
  <div class="sp-box-body">{{ $slot }}</div>
</section>
