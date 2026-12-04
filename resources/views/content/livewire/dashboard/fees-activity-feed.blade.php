<div class="card flex-fill">
  <div id="fees-activity-card">
    <div class="card-header d-flex align-items-center justify-content-between">
      <h4 class="card-title">Recent Fees Payment Activity</h4>
      <div class="d-flex align-items-center">
        <button wire:click="manualRefresh" class="btn btn-icon btn-sm btn-outline-primary me-2" title="Refresh now">
          <i class="bx bx-refresh" wire:loading.class="rotate-animation"></i>
        </button>
        <a href="{{ route('fees.all-past-payments') }}" class="fw-medium">View All</a>
      </div>
    </div>
    <div class="card-body">
      <div class="fees-activity-feed" wire:poll.{{ $refreshInterval }}s>
        @if($isLoading)
          <div class="text-center p-3">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Loading activity feed...</span>
            </div>
            <p class="mt-2">Loading recent payment activities...</p>
          </div>
        @elseif(count($activities) === 0)
          <div class="empty-state text-center p-4">
            <div class="mb-3">
              <i class="ti ti-credit-card fs-48 text-muted"></i>
            </div>
            <h6 class="text-muted">No Payment Activities</h6>
            <p class="text-muted small mb-0">Recent payment activities will appear here</p>
          </div>
        @else
          @foreach($activities as $activity)
            <div class="activity-item d-sm-flex align-items-center justify-content-between mb-3 p-2 rounded">
              <div class="d-flex align-items-center overflow-hidden me-2 mb-2 mb-sm-0">
                                <span
                                  class="bg-success-transparent avatar avatar-md me-3 rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center">
                                    <i class="ti ti-cash fs-18"></i>
                                </span>
                <div class="overflow-hidden">
                  <h6 class="text-truncate mb-1 fw-semibold">{{ $activity['student_name'] }}
                    - {{ $this->formatCurrency($activity['amount']) }}</h6>
                  <p class="mb-1 text-muted small"><i class="ti ti-school me-1"></i>{{ $activity['class'] }}</p>
                  <p class="mb-0 text-muted small"><i
                      class="ti ti-notes me-1"></i>{{ $activity['narration'] ?? 'Fees Payment' }}</p>
                </div>
              </div>
              <div class="text-end flex-shrink-0">
                                <span class="badge bg-light text-dark border">
                                    <i class="ti ti-clock me-1"></i>{{ $activity['time_ago'] }}
                                </span>
              </div>
            </div>
          @endforeach
        @endif
      </div>
    </div>
  </div>

  <style>

    @keyframes rotate {
      0% {
        transform: rotate(0deg);
      }
      100% {
        transform: rotate(360deg);
      }
    }

    .rotate-animation {
      animation: rotate 1s ease-in-out;
    }


    .fees-activity-feed {
      max-height: 400px;
      overflow-y: auto;
      padding: 0 5px;
      position: relative;
    }

    .fees-activity-feed::-webkit-scrollbar {
      width: 6px;
    }

    .fees-activity-feed::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }

    .fees-activity-feed::-webkit-scrollbar-thumb {
      background: #c1c1c1;
      border-radius: 10px;
    }

    .fees-activity-feed::-webkit-scrollbar-thumb:hover {
      background: #999;
    }


    .activity-item {
      transition: all 0.3s ease;
      border: 1px solid transparent;
    }

    .activity-item:hover {
      background-color: rgba(0, 123, 255, 0.05);
      border-color: rgba(0, 123, 255, 0.1);
      transform: translateY(-1px);
    }


    .bg-success-transparent {
      background-color: rgba(40, 167, 69, 0.15);
      color: #28a745;
      transition: all 0.3s ease;
    }

    .activity-item:hover .bg-success-transparent {
      background-color: rgba(40, 167, 69, 0.25);
      transform: scale(1.05);
    }


    .empty-state {
      min-height: 200px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      color: #6c757d;
    }

    .empty-state i {
      opacity: 0.5;
      margin-bottom: 1rem;
    }
  </style>
</div>
