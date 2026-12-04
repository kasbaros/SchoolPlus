{{-- Footer under the list. Rendered on load and returned by the AJAX filter. --}}
<span>
  @if($permissions->total())
    Showing {{ $permissions->firstItem() }}–{{ $permissions->lastItem() }} of {{ $permissions->total() }} {{ Str::plural('permission', $permissions->total()) }}
  @else
    No permissions to show
  @endif
</span>
@if($permissions->hasPages())
  {{ $permissions->appends(request()->except('page'))->links('vendor.pagination.bootstrap-5') }}
@endif
