<div class="card">
  <div class="d-flex justify-content-between align-items-center">
    <div class="card-body">
      <span class="fw-semibold d-block mb-1">999</span>
      <h3 class="card-title mb-2">{{ $amount }}</h3>
      <small class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ $percent }}</small>
    </div>
    <div class="card-icon">
      <span class="badge bg-label-success rounded p-2">
        <img src="{{ $icon }}" alt="{{ $title }}">
      </span>
    </div>
  </div>
</div>
