<!-- High Priority Intervention Alerts -->
<div class="col-lg-4 col-md-6 col-12 mb-4">
  <div class="card h-100">
    <div class="card-header d-flex align-items-center justify-content-between pb-0">
      <div class="card-title mb-0">
        <h5 class="m-0 me-2 text-danger">
          <i class="fas fa-exclamation-triangle me-2"></i>Priority Alerts
        </h5>
        <small class="text-muted">Interventions requiring immediate attention</small>
      </div>
      <span class="badge bg-danger" id="alert-count">0</span>
    </div>
    <div class="card-body p-0">
      <div id="priority-alerts" style="max-height: 300px; overflow-y: auto;">
        <div class="text-center py-4">
          <div class="spinner-border spinner-border-sm text-danger" role="status">
            <span class="visually-hidden">Loading alerts...</span>
          </div>
        </div>
      </div>
    </div>
    <div class="card-footer text-center">
      <a href="{{ route('interventions.index') }}?priority=high,critical" class="text-danger text-decoration-none">
        <small><i class="fas fa-eye me-1"></i>View All High Priority</small>
      </a>
    </div>
  </div>
</div>
