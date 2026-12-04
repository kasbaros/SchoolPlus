{{-- Permissions grouped by area. Rendered on load and returned by the AJAX filter. --}}
@php
  $split = function (string $name): array {
    $clean = trim(preg_replace('/[\s_\-]+/', ' ', $name));
    $parts = explode(' ', $clean, 2);
    return count($parts) === 2 ? [ucfirst($parts[1]), ucfirst($parts[0])] : ['General', ucfirst($clean)];
  };
  $verbOrder = ['View' => 0, 'Create' => 1, 'Upload' => 2, 'Edit' => 3, 'Update' => 4, 'Delete' => 5, 'Manage' => 6];
  $areas = $permissions->getCollection()
    ->map(function ($p) use ($split) { [$r, $v] = $split($p->name); return ['resource' => $r, 'verb' => $v, 'p' => $p]; })
    ->groupBy('resource')->sortKeys()
    ->map(fn ($items) => $items->sortBy(fn ($i) => ($verbOrder[$i['verb']] ?? 9) . $i['verb'])->values());
@endphp
@if($areas->isNotEmpty())
  <div class="pm-areas">
    @foreach($areas as $resource => $items)
      @php $used = $items->filter(fn ($i) => $i['p']->roles->isNotEmpty())->count(); @endphp
      <section class="pm-area">
        <header class="pm-area-head">
          <h4 class="pm-area-title">{{ $resource }}</h4>
          <span class="pm-area-meta">{{ $used }} of {{ $items->count() }} in use</span>
        </header>
        <ul class="pm-area-list">
          @foreach($items as $item)
            <li>
              <span class="pm-verb pm-verb-{{ strtolower($item['verb']) }}">{{ $item['verb'] }}</span>
              @if($item['p']->roles->isNotEmpty())
                <span class="pm-area-roles" title="{{ $item['p']->roles->pluck('name')->implode(', ') }}">{{ $item['p']->roles->pluck('name')->implode(', ') }}</span>
              @else
                <span class="pm-none">No role yet</span>
              @endif
            </li>
          @endforeach
        </ul>
      </section>
    @endforeach
  </div>
@else
  @include('content.permissions._empty')
@endif
