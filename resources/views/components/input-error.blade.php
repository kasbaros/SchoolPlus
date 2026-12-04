@props(['messages'])

@if ($messages)
  <div class="text-danger mt-2">
    @foreach ((array) $messages as $message)
      <small>{{ $message }}</small>
    @endforeach
  </div>
@endif
