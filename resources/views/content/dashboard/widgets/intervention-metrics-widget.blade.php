<!-- Intervention Success Metrics -->
<div class="col-lg-8 col-md-12 col-12 mb-4">
  <div class="card h-100">
    <div class="card-header d-flex align-items-center justify-content-between">
      <div>
        <h5 class="mb-0">Intervention Performance</h5>
        <small class="text-muted">Last 6 months success trends</small>
      </div>
      <div class="btn-group btn-group-sm" role="group">
        <input type="radio" class="btn-check" name="metrics-period" id="metrics-3m" value="3months">
        <label class="btn btn-outline-primary" for="metrics-3m">3M</label>

        <input type="radio" class="btn-check" name="metrics-period" id="metrics-6m" value="6months" checked>
        <label class="btn btn-outline-primary" for="metrics-6m">6M</label>

        <input type="radio" class="btn-check" name="metrics-period" id="metrics-1y" value="1year">
        <label class="btn btn-outline-primary" for="metrics-1y">1Y</label>
      </div>
    </div>
    <div class="card-body">
      <div class="row mb-4">
        <div class="col-md-3 col-6 text-center">
          <div class="d-flex align-items-center justify-content-center mb-2">
            <div class="avatar flex-shrink-0 me-2">
              <div class="avatar-initial bg-label-success rounded">
                <i class="fas fa-trophy"></i>
              </div>
            </div>
            <div>
              <h4 class="mb-0" id="overall-success-rate">--%</h4>
              <small class="text-muted">Success Rate</small>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-6 text-center">
          <div class="d-flex align-items-center justify-content-center mb-2">
            <div class="avatar flex-shrink-0 me-2">
              <div class="avatar-initial bg-label-info rounded">
                <i class="fas fa-chart-line"></i>
              </div>
            </div>
            <div>
              <h4 class="mb-0" id="avg-improvement">--%</h4>
              <small class="text-muted">Avg Improvement</small>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-6 text-center">
          <div class="d-flex align-items-center justify-content-center mb-2">
            <div class="avatar flex-shrink-0 me-2">
              <div class="avatar-initial bg-label-primary rounded">
                <i class="fas fa-clock"></i>
              </div>
            </div>
            <div>
              <h4 class="mb-0" id="avg-duration">-- days</h4>
              <small class="text-muted">Avg Duration</small>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-6 text-center">
          <div class="d-flex align-items-center justify-content-center mb-2">
            <div class="avatar flex-shrink-0 me-2">
              <div class="avatar-initial bg-label-warning rounded">
                <i class="fas fa-users"></i>
              </div>
            </div>
            <div>
              <h4 class="mb-0" id="students-helped">--</h4>
              <small class="text-muted">Students Helped</small>
            </div>
          </div>
        </div>
      </div>

      <!-- Performance Chart -->
      <div id="intervention-performance-chart" style="height: 200px;"></div>
    </div>
  </div>
</div>
