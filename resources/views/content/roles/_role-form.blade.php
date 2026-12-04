{{--
  Name + grouped permission picker shared by the create and edit role modals.
  Expects: $prefix (string), $groups (resource => [[id, verb, name], ...]), $checked (int[]), $nameValue (string)
--}}
@php $total = collect($groups)->flatten(1)->count(); @endphp
<div class="rf" data-role-form>
  <div class="rf-name">
    <label class="acc-label" for="{{ $prefix }}_name">Role name <span class="req">*</span></label>
    <input type="text" name="name" id="{{ $prefix }}_name" class="acc-input @error('name') is-invalid @enderror"
           value="{{ $nameValue }}" placeholder="e.g. Bursar" required minlength="2" maxlength="50"
           pattern="[A-Za-z0-9 _\-]+" title="Letters, numbers, spaces, - and _ only" autocomplete="off" data-rf-name>
    @error('name')<div class="acc-error">{{ $message }}</div>@else
      <div class="acc-hint">2–50 characters. Letters, numbers, spaces, hyphens and underscores.</div>
    @enderror
  </div>

  <div class="rf-perm-head">
    <div>
      <div class="acc-label mb-0">What can this role do? <span class="req">*</span></div>
      <div class="rf-count" aria-live="polite"><span data-rf-count>0</span> of {{ $total }} selected</div>
    </div>
    @if($total > 8)
      <div class="acc-search rf-filter">
        <i class="bx bx-search" aria-hidden="true"></i>
        <input type="search" class="acc-input" placeholder="Filter permissions" aria-label="Filter permissions" data-rf-filter>
      </div>
    @endif
  </div>

  @if($total === 0)
    <div class="rf-none">No permissions exist yet, so there is nothing to grant. Ask your system administrator to set them up.</div>
  @else
    <div class="rf-groups">
      @foreach($groups as $resource => $items)
        @php $gid = $prefix . '_g' . $loop->index; @endphp
        <fieldset class="rf-group" data-rf-group>
          <legend class="rf-group-head">
            <label class="rf-group-toggle" for="{{ $gid }}">
              <input type="checkbox" id="{{ $gid }}" data-rf-all>
              <span class="rf-group-name">{{ $resource }}</span>
            </label>
            <span class="rf-group-count" data-rf-gcount></span>
          </legend>
          <div class="rf-options">
            @foreach($items as $p)
              <label class="rf-option" for="{{ $prefix }}_perm_{{ $p['id'] }}" title="{{ $p['name'] }}" data-rf-search="{{ strtolower($p['name']) }}">
                <input type="checkbox" name="permissions[]" value="{{ $p['id'] }}" id="{{ $prefix }}_perm_{{ $p['id'] }}"
                       @checked(in_array($p['id'], $checked))>
                <span>{{ $p['verb'] }}</span>
              </label>
            @endforeach
          </div>
        </fieldset>
      @endforeach
      <div class="rf-nomatch" hidden data-rf-nomatch>No permissions match that filter.</div>
    </div>
  @endif
  @error('permissions')<div class="acc-error">{{ $message }}</div>@enderror
  @error('permissions.*')<div class="acc-error">{{ $message }}</div>@enderror
</div>
