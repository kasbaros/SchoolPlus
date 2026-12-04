{{-- Old → new table for one entry. Expects $rows: [{field, old, new, was}]. --}}
@php $twoCol = collect($rows)->contains('was', true); @endphp
<table class="atr-diff">
  <thead>
    <tr>
      <th scope="col">Field</th>
      @if ($twoCol)<th scope="col">Before</th>@endif
      <th scope="col">{{ $twoCol ? 'After' : 'Value' }}</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($rows as $r)
      <tr>
        <td>{{ $r['field'] }}</td>
        @if ($twoCol)<td class="old">{{ $r['was'] ? $r['old'] : '—' }}</td>@endif
        <td class="new">{{ $r['new'] }}</td>
      </tr>
    @endforeach
  </tbody>
</table>
