{{--
  Aged Receivables Summary Widget
  Shows outstanding fees distribution by age buckets
  Include in dashboard: @include('content.dashboard.widgets.aged-receivables-widget')
--}}

<div class="card h-100" id="aged-receivables-widget">
  <div class="card-header d-flex align-items-center justify-content-between pb-2">
    <div class="d-flex align-items-center gap-2">
      <div class="avatar avatar-sm flex-shrink-0" style="background: rgba(220, 38, 38, 0.15);">
        <span class="avatar-initial rounded" style="background: rgba(220, 38, 38, 0.15); color: #dc2626;">
          <i class="bx bx-time-five fs-5"></i>
        </span>
      </div>
      <h5 class="card-title mb-0">Aged Receivables</h5>
    </div>
    <a href="{{ route('fee-reports.aged-receivables') }}" class="btn btn-sm btn-outline-danger">
      View Report
    </a>
  </div>
  <div class="card-body pt-2">
    <!-- Loading State -->
    <div id="agedReceivablesLoading" class="text-center py-4">
      <div class="spinner-border spinner-border-sm text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
      <p class="text-muted small mt-2 mb-0">Loading receivables...</p>
    </div>

    <!-- Content -->
    <div id="agedReceivablesContent" style="display: none;">
      <!-- Summary Stats -->
      <div class="row g-2 mb-3">
        <div class="col-6">
          <div class="bg-danger bg-opacity-10 rounded p-3 text-center">
            <div id="arTotalOutstanding" class="h5 mb-1 text-danger">UGX 0</div>
            <small class="text-muted">Total Outstanding</small>
          </div>
        </div>
        <div class="col-6">
          <div class="bg-warning bg-opacity-10 rounded p-3 text-center">
            <div id="arStudentsCount" class="h5 mb-1 text-warning">0</div>
            <small class="text-muted">Students</small>
          </div>
        </div>
      </div>

      <!-- Age Buckets -->
      <div id="agedReceivablesBuckets">
        <!-- Populated by JavaScript -->
      </div>

      <!-- High Risk Alert -->
      <div id="arHighRiskAlert" class="mt-3 p-3 bg-danger bg-opacity-10 rounded" style="display: none;">
        <div class="d-flex align-items-center gap-2">
          <i class="bx bx-error-circle text-danger"></i>
          <span class="small">
            <strong id="arHighRiskCount">0</strong> high-risk students need attention
          </span>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div id="agedReceivablesEmpty" style="display: none;" class="text-center py-4">
      <i class="bx bx-check-circle fs-1 text-success mb-2"></i>
      <p class="text-muted small mb-0">All fees collected! No outstanding balances.</p>
    </div>
  </div>
</div>

<style>
  #aged-receivables-widget .bucket-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    border-radius: 8px;
    margin-bottom: 8px;
    transition: all 0.2s ease;
  }

  #aged-receivables-widget .bucket-item:hover {
    transform: translateX(4px);
  }

  #aged-receivables-widget .bucket-item:last-child {
    margin-bottom: 0;
  }

  #aged-receivables-widget .bucket-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 500;
  }

  #aged-receivables-widget .bucket-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
  }

  #aged-receivables-widget .bucket-stats {
    text-align: right;
  }

  #aged-receivables-widget .bucket-amount {
    font-size: 13px;
    font-weight: 600;
    color: #111827;
  }

  #aged-receivables-widget .bucket-percentage {
    font-size: 11px;
    color: #6b7280;
  }

  /* Bucket Colors */
  #aged-receivables-widget .bucket-current {
    background: rgba(16, 185, 129, 0.1);
  }

  #aged-receivables-widget .bucket-31-60 {
    background: rgba(245, 158, 11, 0.1);
  }

  #aged-receivables-widget .bucket-61-90 {
    background: rgba(249, 115, 22, 0.1);
  }

  #aged-receivables-widget .bucket-91-120 {
    background: rgba(239, 68, 68, 0.1);
  }

  #aged-receivables-widget .bucket-over-120 {
    background: rgba(127, 29, 29, 0.1);
  }

  #aged-receivables-widget .dot-current {
    background: #10b981;
  }

  #aged-receivables-widget .dot-31-60 {
    background: #f59e0b;
  }

  #aged-receivables-widget .dot-61-90 {
    background: #f97316;
  }

  #aged-receivables-widget .dot-91-120 {
    background: #ef4444;
  }

  #aged-receivables-widget .dot-over-120 {
    background: #7f1d1d;
  }
</style>

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      loadAgedReceivablesSummary();
    });

    async function loadAgedReceivablesSummary() {
      const loading = document.getElementById('agedReceivablesLoading');
      const content = document.getElementById('agedReceivablesContent');
      const empty = document.getElementById('agedReceivablesEmpty');

      try {
        const response = await fetch('{{ route("fee-reports.api.aged-receivables-summary") }}');
        const result = await response.json();

        loading.style.display = 'none';

        if (!result.success || result.data.total_outstanding === 0) {
          empty.style.display = 'block';
          return;
        }

        content.style.display = 'block';

        // Update summary stats
        document.getElementById('arTotalOutstanding').textContent = result.data.formatted_total;
        document.getElementById('arStudentsCount').textContent = result.data.students_count;

        // Render buckets
        const bucketsContainer = document.getElementById('agedReceivablesBuckets');
        if (result.data.bucket_summary && result.data.bucket_summary.length > 0) {
          bucketsContainer.innerHTML = result.data.bucket_summary.map(bucket => {
            const bucketClass = bucket.label.toLowerCase()
              .replace('current (0-30 days)', 'current')
              .replace(' days', '')
              .replace('-', '-')
              .replace('over 120', 'over-120');

            return `
          <div class="bucket-item bucket-${bucketClass}">
            <div class="bucket-label">
              <span class="bucket-dot dot-${bucketClass}"></span>
              <span>${bucket.label}</span>
            </div>
            <div class="bucket-stats">
              <div class="bucket-amount">${bucket.amount}</div>
              <div class="bucket-percentage">${bucket.percentage}%</div>
            </div>
          </div>
        `;
          }).join('');
        }

        // Show high risk alert if needed
        if (result.data.high_risk_count > 0) {
          document.getElementById('arHighRiskAlert').style.display = 'block';
          document.getElementById('arHighRiskCount').textContent = result.data.high_risk_count;
        }

      } catch (error) {
        console.error('Error loading aged receivables:', error);
        loading.style.display = 'none';
        empty.style.display = 'block';
      }
    }
  </script>
@endpush
