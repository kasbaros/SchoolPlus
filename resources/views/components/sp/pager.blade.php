{{--
  SP page kit: "Showing x–y of z" plus compact page links.
  <x-sp.pager :paginator="$teachers" />
--}}
@props(['paginator'])
@php $pg = $paginator; @endphp
<div {{ $attributes->merge(['class' => 'sp-pager']) }}>
  <p>Showing {{ $pg->firstItem() }}–{{ $pg->lastItem() }} of {{ $pg->total() }}</p>
  @if ($pg->lastPage() > 1)
    @php
      $cur = $pg->currentPage(); $last = $pg->lastPage();
      $pages = collect([1, $last, $cur - 1, $cur, $cur + 1])->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
    @endphp
    <nav aria-label="Pages">
      @if ($pg->onFirstPage())
        <span class="dis" aria-hidden="true"><i class="bx bx-chevron-left"></i></span>
      @else
        <a href="{{ $pg->previousPageUrl() }}" aria-label="Previous page"><i class="bx bx-chevron-left" aria-hidden="true"></i></a>
      @endif
      @foreach ($pages as $i => $p)
        @if ($i > 0 && $p - $pages[$i - 1] > 1)<span class="gap" aria-hidden="true">…</span>@endif
        @if ($p === $cur)
          <span class="cur" aria-current="page">{{ $p }}</span>
        @else
          <a href="{{ $pg->url($p) }}">{{ $p }}</a>
        @endif
      @endforeach
      @if ($pg->hasMorePages())
        <a href="{{ $pg->nextPageUrl() }}" aria-label="Next page"><i class="bx bx-chevron-right" aria-hidden="true"></i></a>
      @else
        <span class="dis" aria-hidden="true"><i class="bx bx-chevron-right"></i></span>
      @endif
    </nav>
  @endif
</div>
