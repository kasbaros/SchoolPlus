<!-- Academic Interventions Widget -->
<div class="col-lg-6 col-md-12 col-12 mb-4">
  <div class="card h-100">
    <div class="card-header d-flex align-items-center justify-content-between pb-0">
      <div class="card-title mb-0">
        <h5 class="m-0 me-2">Academic Interventions</h5>
        <small class="text-muted">Active student support programs</small>
      </div>
      <div class="dropdown">
        <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" id="interventionOptions"
                data-bs-toggle="dropdown">
          <i class="fas fa-ellipsis-v"></i>
        </button>
        <ul class="dropdown-menu" aria-labelledby="interventionOptions">
          <li><a class="dropdown-item" href="{{ route('interventions.index') }}"><i class="fas fa-list me-2"></i>View
              All</a></li>
          <li><a class="dropdown-item" href="#" onclick="refreshInterventionWidget()"><i class="fas fa-sync me-2"></i>Refresh</a>
          </li>
          <li>
            <hr class="dropdown-divider">
          </li>
          <li><a class="dropdown-item" href="{{ route('interventions.report') }}"><i class="fas fa-chart-bar me-2"></i>Reports</a>
          </li>
        </ul>
      </div>
    </div>
    <div class="card-body">
      <div class="row mb-3" id="intervention-stats">
        <div class="col-3 text-center">
          <div class="avatar mx-auto mb-2">
            <div class="avatar-initial bg-primary rounded">
              <i class="fas fa-play"></i>
            </div>
          </div>
          <h6 class="mb-0" id="active-interventions-count">-</h6>
          <small class="text-muted">Active</small>
        </div>
        <div class="col-3 text-center">
          <div class="avatar mx-auto mb-2">
            <div class="avatar-initial bg-danger rounded">
              <i class="fas fa-exclamation-triangle"></i>
            </div>
          </div>
          <h6 class="mb-0" id="overdue-interventions-count">-</h6>
          <small class="text-muted">Overdue</small>
        </div>
        <div class="col-3 text-center">
          <div class="avatar mx-auto mb-2">
            <div class="avatar-initial bg-warning rounded">
              <i class="fas fa-calendar-alt"></i>
            </div>
          </div>
          <h6 class="mb-0" id="due-soon-interventions-count">-</h6>
          <small class="text-muted">Due Soon</small>
        </div>
        <div class="col-3 text-center">
          <div class="avatar mx-auto mb-2">
            <div class="avatar-initial bg-success rounded">
              <i class="fas fa-check-circle"></i>
            </div>
          </div>
          <h6 class="mb-0" id="success-rate">-</h6>
          <small class="text-muted">Success</small>
        </div>
      </div>

      <!-- Recent Interventions List -->
      <div class="mb-3">
        <h6 class="mb-2">Recent Activity</h6>
        <div id="recent-interventions" style="max-height: 200px; overflow-y: auto;">
          <div class="text-center py-3">
            <div class="spinner-border spinner-border-sm" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="d-flex gap-2">
        <a href="{{ route('interventions.index') }}" class="btn btn-primary btn-sm flex-fill">
          <i class="fas fa-eye me-1"></i>View All
        </a>
        <button class="btn btn-outline-success btn-sm flex-fill" onclick="showCreateInterventionModal()">
          <i class="fas fa-plus me-1"></i>New Plan
        </button>
      </div>
    </div>
  </div>
</div>
