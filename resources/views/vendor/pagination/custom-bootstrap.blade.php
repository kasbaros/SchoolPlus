@if ($paginator->hasPages())
  <nav aria-label="Page navigation">
    <ul class="pagination pagination-rounded justify-content-end mb-0">
      {{-- Previous Page Link --}}
      @if ($paginator->onFirstPage())
        <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true">
                        <i class="bx bx-chevron-left"></i>
                    </span>
        </li>
      @else
        <li class="page-item">
          <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">
            <i class="bx bx-chevron-left"></i>
          </a>
        </li>
      @endif

      {{-- First Page Link --}}
      @if($paginator->currentPage() > 3)
        <li class="page-item">
          <a class="page-link" href="{{ $paginator->url(1) }}">1</a>
        </li>
      @endif

      {{-- Ellipsis for pages before current --}}
      @if($paginator->currentPage() > 4)
        <li class="page-item disabled">
          <span class="page-link">...</span>
        </li>
      @endif

      {{-- Pagination Elements --}}
      @foreach ($elements as $element)
        {{-- Array Of Links --}}
        @if (is_array($element))
          @foreach ($element as $page => $url)
            @if ($page == $paginator->currentPage())
              <li class="page-item active">
                <span class="page-link">{{ $page }}</span>
              </li>
            @elseif ($page === $paginator->currentPage() + 1 || $page === $paginator->currentPage() - 1 || $page === $paginator->currentPage() + 2 || $page === $paginator->currentPage() - 2)
              <li class="page-item">
                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
              </li>
            @endif
          @endforeach
        @endif
      @endforeach

      {{-- Ellipsis for pages after current --}}
      @if($paginator->currentPage() < $paginator->lastPage() - 3)
        <li class="page-item disabled">
          <span class="page-link">...</span>
        </li>
      @endif

      {{-- Last Page Link --}}
      @if($paginator->currentPage() < $paginator->lastPage() - 2)
        <li class="page-item">
          <a class="page-link" href="{{ $paginator->url($paginator->lastPage()) }}">{{ $paginator->lastPage() }}</a>
        </li>
      @endif

      {{-- Next Page Link --}}
      @if ($paginator->hasMorePages())
        <li class="page-item">
          <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">
            <i class="bx bx-chevron-right"></i>
          </a>
        </li>
      @else
        <li class="page-item disabled">
                    <span class="page-link" aria-hidden="true">
                        <i class="bx bx-chevron-right"></i>
                    </span>
        </li>
      @endif
    </ul>
  </nav>
@endif
