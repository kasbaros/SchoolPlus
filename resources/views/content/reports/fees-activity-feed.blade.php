<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h4 class="mb-0">Recent Fee Payments</h4>
    <div class="d-flex align-items-center gap-2">
      <select wire:model="limit" wire:change="updateLimit($event.target.value)" class="form-select"
              style="width: 100px;" aria-label="Select number of activities">
        <option value="5">5</option>
        <option value="10">10</option>
        <option value="20">20</option>
        <option value="50">50</option>
      </select>
      <select wire:model="refreshInterval" wire:change="updateRefreshInterval($event.target.value)" class="form-select"
              style="width: 120px;" aria-label="Select refresh interval">
        <option value="10">10 seconds</option>
        <option value="30">30 seconds</option>
        <option value="60">1 minute</option>
        <option value="300">5 minutes</option>
      </select>
      <button wire:click="manualRefresh" class="btn btn-outline-primary btn-sm" aria-label="Refresh activity feed">
        <i class="bx bx-refresh"></i>
      </button>
      <button wire:click="$set('showChart', !showChart)" class="btn btn-outline-primary btn-sm"
              aria-label="Toggle chart">
        <i class="bx bx-{{ $showChart ? 'hide' : 'show' }}"></i> {{ $showChart ? 'Hide' : 'Show' }} Chart
      </button>
      <button wire:click="$set('showChart', !showChart)" class="btn btn-outline-primary btn-sm"
              aria-label="Toggle chart">
        <i class="bx bx-{{ $showChart ? 'hide' : 'show' }}"></i> {{ $showChart ? 'Hide' : 'Show' }} Chart
      </button>
      @if ($showChart && !empty($chartData))
        <div class="mb-4">
          <div id="activityChart" style="height: 300px;" role="img" aria-label="Recent fee payments trend chart"></div>
        </div>
        @push('scripts')
          <script src="{{ asset('vendor/libs/echarts/echarts.min.js') }}"></script>
          <script>
            document.addEventListener('livewire:load', function() {
              @if (!empty($chartData))
              const chartDom = document.getElementById('activityChart');
              const chart = echarts.init(chartDom);
              chart.setOption(@json($chartData['config']));
              window.addEventListener('resize', function() {
                chart.resize();
              });
              window.addEventListener('livewire:update', function() {
                chart.setOption(@json($chartData['config']));
              });
              @endif
            });
          </script>
        @endpush
      @endif
    </div>
  </div>
  <div class="card-body">
    @if ($isLoading)
      <div class="text-center">
        <div class="spinner-border" role="status">
          <span class="visually-hidden">Loading...</span>
        </div>
      </div>
    @else
      @if ($showChart && $chartData)
        <div class="mb-4">
          <div id="activityChart" style="height: 300px;" role="img" aria-label="Recent fee payments trend chart"></div>
        </div>
      @endif
      @if ($activities->isEmpty())
        <div class="spn-note" role="status">
          <i class="bx bx-info-circle"></i><div>No recent payments found.</div>
        </div>
      @else
        <ul class="list-group list-group-flush" role="list" aria-label="Recent fee payments">
          @foreach ($activities as $activity)
            <li class="list-group-item d-flex justify-content-between align-items-center" role="listitem">
              <div>
                <strong>{{ $activity['student_name'] }}</strong> ({{ $activity['class'] }}) paid
                <strong>{{ $this->formatCurrency($activity['amount']) }}</strong>
                <br>
                <small class="text-muted">{{ $activity['narration'] }} (Ref: {{ $activity['reference'] }})
                  - {{ $activity['time_ago'] }}</small>
              </div>
              <div>
                <a
                  href="{{ route('reports.generate', ['type' => 'fee-collection', 'student_id' => $activity['student_id']]) }}"
                  class="btn btn-sm btn-outline-primary"
                  aria-label="Generate report for {{ $activity['student_name'] }}">
                  <i class="bx bxs-report"></i> Report
                </a>
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    @endif
  </div>
</div>

@push('scripts')
  <script src="{{ asset('vendor/libs/echarts/echarts.min.js') }}"></script>
  <script>
    document.addEventListener('livewire:load', function() {
      @if ($chartData && $showChart)
      const chartDom = document.getElementById('activityChart');
      const chart = echarts.init(chartDom);
      chart.setOption(@json($chartData['config']));
      window.addEventListener('resize', function() {
        chart.resize();
      });

      window.addEventListener('livewire:update', function() {
        chart.setOption(@json($chartData['config']));
      });
      @endif
    });
  </script>
@endpush
