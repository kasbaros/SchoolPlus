{{-- Account pickers for each fee posting role. Expects $roles, $map, $postable, $missing; optional $readonly. --}}
@php $readonly = $readonly ?? false; @endphp
<div class="gls-grid">
  @foreach ($roles as $role => [$code, $label, $hint])
    @php $chosen = (int) old('accounts.' . $role, $map[$role] ?? 0); @endphp
    <div class="gls-field">
      <label for="glsAcc-{{ $role }}">{{ $label }}</label>
      <select id="glsAcc-{{ $role }}" name="accounts[{{ $role }}]" class="form-select {{ in_array($role, $missing, true) ? 'is-invalid' : '' }}" @disabled($readonly)>
        <option value="">Choose an account…</option>
        @foreach ($postable as $a)
          <option value="{{ $a->id }}" @selected($chosen === (int) $a->id)>{{ $a->code }} · {{ $a->name }}</option>
        @endforeach
      </select>
      <small>{{ $hint }}</small>
    </div>
  @endforeach
</div>
