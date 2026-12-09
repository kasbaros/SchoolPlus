{{--
  Fee Type Summary Widget
  Displays a pie chart breakdown of fee types with quick stats
  Include in dashboard: @include('content.dashboard.widgets.fee-type-summary-widget')
--}}

<div class="card h-100" id="fee-type-summary-widget">
  <div class="card-header d-flex align-items-center justify-content-between pb-2">
    <div class="d-flex align-items-center gap-2">
      <div class="avatar avatar-sm flex-shrink-0" style="background: rgba(var(--brand-rgb), 0.15);">
        <span class="avatar-initial rounded" style="background: rgba(var(--brand-rgb), 0.15); color: var(--brand-text);">
          <i class="bx bx-pie-chart-alt-2 fs-5"></i>
        </span>
      </div>
      <h5 class="card-title mb-0">Fee Type Breakdown</h5>
    </div>
    <a href="{{ route('fee-reports.fee-type-breakdown') }}" class="btn btn-sm btn-outline-primary">
      View Report
    </a>
  </div>
  <div class="card-body pt-2">
    <!-- Loading State -->
    <div id="feeTypeSummaryLoading" class="text-center py-4">
      <div class="spinner-border spinner-border-sm text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
      <p class="text-muted small mt-2 mb-0">Loading fee breakdown...</p>
    </div>

    <!-- Content -->
    <div id="feeTypeSummaryContent" style="display: none;">
      <!-- Total -->
      <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <span class="text-muted small">Total Fee Components</span>
        <strong id="feeTypeSummaryTotal" class="h5 mb-0">UGX 0</strong>
      </div>

      <!-- Chart -->
      <div id="feeTypeSummaryChart" style="height: 200px;"></div>

      <!-- Legend/Breakdown -->
      <div id="feeTypeSummaryBreakdown" class="mt-3">
        <!-- Populated by JavaScript -->
      </div>
    </div>

    <!-- Empty State -->
    <div id="feeTypeSummaryEmpty" style="display: none;" class="text-center py-4">
      <i class="bx bx-pie-chart-alt-2 fs-1 text-muted mb-2"></i>
      <p class="text-muted small mb-2">No fee components defined yet.</p>
      <a href="{{ route('feesStructures.index') }}" class="btn btn-sm btn-primary">
        Add Fee Breakdown
      </a>
    </div>
  </div>
</div>

<style>
  #fee-type-summary-widget .breakdown-item {
    display: flex;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #f3f4f6;
  }

  #fee-type-summary-widget .breakdown-item:last-child {
    border-bottom: none;
  }

  #fee-type-summary-widget .breakdown-color {
    width: 10px;
    height: 10px;
    border-radius: 3px;
    margin-right: 10px;
  }

  #fee-type-summary-widget .breakdown-label {
    flex: 1;
    font-size: 13px;
    color: #374151;
  }

  #fee-type-summary-widget .breakdown-amount {
    font-size: 13px;
    font-weight: 600;
    color: #111827;
  }

  #fee-type-summary-widget .breakdown-percentage {
    font-size: 11px;
    color: #6b7280;
    margin-left: 8px;
    min-width: 40px;
    text-align: right;
  }
</style>

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      loadFeeTypeSummary();
    });

    async function loadFeeTypeSummary() {
      const loading = document.getElementById('feeTypeSummaryLoading');
      const content = document.getElementById('feeTypeSummaryContent');
      const empty = document.getElementById('feeTypeSummaryEmpty');

      try {
        const response = await fetch('{{ route("fee-reports.api.fee-type-summary") }}');
        const result = await response.json();

        loading.style.display = 'none';

        if (!result.success || !result.data.breakdown || result.data.breakdown.length === 0) {
          empty.style.display = 'block';
          return;
        }

        content.style.display = 'block';

        // Update total
        document.getElementById('feeTypeSummaryTotal').textContent = result.data.formatted_total;

        // Render breakdown list
        const breakdownContainer = document.getElementById('feeTypeSummaryBreakdown');
        breakdownContainer.innerHTML = result.data.breakdown.map(item => `
      <div class="breakdown-item">
        <div class="breakdown-color" style="background: ${item.color};"></div>
        <span class="breakdown-label">${item.label}</span>
        <span class="breakdown-amount">${item.formatted_amount}</span>
        <span class="breakdown-percentage">${item.percentage}%</span>
      </div>
    `).join('');

        // Render chart if echarts is available
        if (typeof echarts !== 'undefined') {
          const chartDom = document.getElementById('feeTypeSummaryChart');
          const chart = echarts.init(chartDom);

          const chartOption = {
            tooltip: {
              trigger: 'item',
              formatter: '{b}: {d}%'
            },
            series: [{
              type: 'pie',
              radius: ['45%', '75%'],
              avoidLabelOverlap: false,
              itemStyle: {
                borderRadius: 6,
                borderColor: '#fff',
                borderWidth: 2
              },
              label: { show: false },
              emphasis: {
                label: {
                  show: true,
                  fontSize: '14',
                  fontWeight: 'bold'
                }
              },
              data: result.data.breakdown.map(item => ({
                name: item.label,
                value: item.total_amount,
                itemStyle: { color: item.color }
              }))
            }]
          };

          chart.setOption(chartOption);

          // Responsive
          window.addEventListener('resize', () => chart.resize());
        }

      } catch (error) {
        console.error('Error loading fee type summary:', error);
        loading.style.display = 'none';
        empty.style.display = 'block';
      }
    }
  </script>
@endpush
