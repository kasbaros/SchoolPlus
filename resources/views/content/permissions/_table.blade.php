{{-- Permission rows. Rendered on load and returned by the AJAX filter. --}}
@php
  $split = function (string $name): array {
    $clean = trim(preg_replace('/[\s_\-]+/', ' ', $name));
    $parts = explode(' ', $clean, 2);
    return count($parts) === 2 ? [ucfirst($parts[1]), ucfirst($parts[0])] : ['General', ucfirst($clean)];
  };
@endphp
@if($permissions->count())
  <div class="acc-table-wrap">
    <table class="acc-table pm-table">
      <thead>
      <tr>
        <th scope="col">Permission</th>
        <th scope="col">Granted to</th>
        <th scope="col">Status</th>
      </tr>
      </thead>
      <tbody>
      @foreach($permissions as $permission)
        @php [$resource, $verb] = $split($permission->name); $roleCount = $permission->roles->count(); @endphp
        <tr>
          <td>
            <div class="pm-name">
              <span class="pm-verb pm-verb-{{ strtolower($verb) }}">{{ $verb }}</span>
              <span class="pm-resource">{{ $resource }}</span>
            </div>
            <code class="pm-key">{{ $permission->name }}</code>
          </td>
          <td>
            @if($roleCount)
              <div class="acc-chips">
                @foreach($permission->roles->take(4) as $role)
                  <span class="acc-chip is-primary">{{ $role->name }}</span>
                @endforeach
                @if($roleCount > 4)
                  <span class="acc-chip" title="{{ $permission->roles->skip(4)->pluck('name')->implode(', ') }}">+{{ $roleCount - 4 }} more</span>
                @endif
              </div>
            @else
              <span class="pm-none">No role yet</span>
            @endif
          </td>
          <td>
            @if($roleCount)
              <span class="acc-chip is-ok"><i class="bx bx-check" aria-hidden="true"></i> In use</span>
            @else
              <span class="acc-chip is-warn"><i class="bx bx-minus" aria-hidden="true"></i> Unused</span>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
@else
  @include('content.permissions._empty')
@endif
