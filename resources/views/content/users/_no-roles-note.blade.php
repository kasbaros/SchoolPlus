{{-- Empty state shown in the user modals when the school has no roles yet. Expects $action. --}}
<div class="usr-empty-note">
  <i class="bx bx-shield-x" aria-hidden="true"></i>
  <div>
    <strong>Your school has no roles yet</strong>
    <p>A role is a named set of permissions, such as Bursar or Class teacher. Create at least one before you can
      {{ $action }}.</p>
    @can('view roles')
      @if(Route::has('roles.index'))
        <a href="{{ route('roles.index') }}" class="usr-empty-link">Create roles <i class="bx bx-right-arrow-alt"></i></a>
      @endif
    @else
      <p class="mb-0">Ask an administrator to set up roles for your school.</p>
    @endcan
  </div>
</div>
