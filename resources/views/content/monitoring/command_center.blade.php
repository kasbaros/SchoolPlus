@php use Carbon\Carbon; @endphp
@extends('layouts/blankLayout')

@section('title', 'Command Center')

@section('content')
  <div class="command-center">
    <!-- Header -->
    <header class="cc-header">
      <div class="cc-header-left">
        <a href="{{ route('school-partials') }}" class="cc-back-btn" title="Back to Dashboard">
          <i class="bx bx-arrow-back"></i>
        </a>
        <div class="cc-logo">
          <div class="cc-logo-icon">
            <i class="bx bx-terminal"></i>
          </div>
          <span class="cc-logo-text">Command Center</span>
          <span class="cc-logo-divider">/</span>
          <span class="cc-logo-sub">SchoolPlus</span>
        </div>
        <div class="cc-status-pill {{ ($metrics['health']['status'] ?? 'healthy') }}">
          <span class="cc-status-dot"></span>
          <span>{{ ($metrics['health']['status'] ?? 'healthy') === 'healthy' ? 'All Systems Operational' : 'Issues Detected' }}</span>
        </div>
      </div>

      <nav class="cc-nav">
        <button class="cc-nav-tab active" data-panel="dashboard">
          <i class="bx bx-grid-alt"></i>
          <span>Dashboard</span>
        </button>
        <button class="cc-nav-tab" data-panel="logs">
          <i class="bx bx-file"></i>
          <span>Logs</span>
        </button>
        <button class="cc-nav-tab" data-panel="jobs">
          <i class="bx bx-cog"></i>
          <span>Failed Jobs</span>
          @if(($metrics['overview']['jobs']['failed'] ?? 0) > 0)
            <span class="cc-badge">{{ $metrics['overview']['jobs']['failed'] }}</span>
          @endif
        </button>
        <button class="cc-nav-tab" data-panel="analytics">
          <i class="bx bx-bar-chart-alt-2"></i>
          <span>Analytics</span>
        </button>
      </nav>

      <div class="cc-header-right">
        <span class="cc-timestamp" id="cc-clock"></span>
        <a class="cc-icon-btn" href="{{ url('/logs') }}" target="_blank" rel="noopener" title="System logs" aria-label="System logs">
          <i class="bx bx-file" aria-hidden="true"></i>
        </a>
        <a class="cc-icon-btn" href="{{ route('admin.maintenance.term-jobs') }}" title="Term jobs" aria-label="Term jobs">
          <i class="bx bx-calendar-event" aria-hidden="true"></i>
        </a>
        <button class="cc-icon-btn" id="cc-refresh-btn" title="Refresh (R)">
          <i class="bx bx-refresh"></i>
        </button>
        <button class="cc-icon-btn" id="cc-cache-btn" title="Clear Cache">
          <i class="bx bx-trash"></i>
        </button>
      </div>
    </header>

    <!-- Main Content Area -->
    <main class="cc-main">
      <!-- Dashboard Panel -->
      <section class="cc-panel active" id="panel-dashboard">
        <div class="cc-panel-scroll">
          <!-- Metrics Grid -->
          <div class="cc-metrics-grid">
            <div class="cc-metric-card">
              <div class="cc-metric-header">
                <span class="cc-metric-label">Active Schools</span>
                <div class="cc-metric-icon blue"><i class="bx bx-buildings"></i></div>
              </div>
              <div class="cc-metric-value">{{ number_format($metrics['overview']['schools']['total'] ?? 0) }}</div>
              <div class="cc-metric-sub">{{ $metrics['overview']['schools']['active_today'] ?? 0 }} active today</div>
            </div>

            <div class="cc-metric-card">
              <div class="cc-metric-header">
                <span class="cc-metric-label">Active Students</span>
                <div class="cc-metric-icon green"><i class="bx bx-user-check"></i></div>
              </div>
              <div class="cc-metric-value">{{ number_format($metrics['overview']['students']['total'] ?? 0) }}</div>
              <div class="cc-metric-badge up">
                <i class="bx bx-trending-up"></i> +{{ $metrics['overview']['students']['new_this_week'] ?? 0 }} this
                week
              </div>
            </div>

            <div class="cc-metric-card">
              <div class="cc-metric-header">
                <span class="cc-metric-label">Users Online</span>
                <div class="cc-metric-icon purple"><i class="bx bx-group"></i></div>
              </div>
              <div class="cc-metric-value">{{ number_format($metrics['overview']['users']['online_now'] ?? 0) }}</div>
              <div class="cc-metric-sub">{{ $metrics['overview']['users']['active_today'] ?? 0 }} active today</div>
            </div>

            <div class="cc-metric-card">
              <div class="cc-metric-header">
                <span class="cc-metric-label">Revenue Today</span>
                <div class="cc-metric-icon green"><i class="bx bx-money"></i></div>
              </div>
              <div class="cc-metric-value small">
                UGX {{ number_format($metrics['overview']['revenue']['today'] ?? 0) }}</div>
              <div class="cc-metric-sub">Term:
                UGX {{ number_format($metrics['overview']['revenue']['this_term'] ?? 0) }}</div>
            </div>

            <div class="cc-metric-card">
              <div class="cc-metric-header">
                <span class="cc-metric-label">Outstanding</span>
                <div class="cc-metric-icon yellow"><i class="bx bx-error-circle"></i></div>
              </div>
              <div class="cc-metric-value small warning">
                UGX {{ number_format($metrics['overview']['revenue']['outstanding'] ?? 0) }}</div>
            </div>

            <div class="cc-metric-card">
              <div class="cc-metric-header">
                <span class="cc-metric-label">Queue Jobs</span>
                <div class="cc-metric-icon {{ ($metrics['overview']['jobs']['failed'] ?? 0) > 0 ? 'red' : 'green' }}">
                  <i class="bx bx-loader-circle"></i>
                </div>
              </div>
              <div class="cc-metric-value">{{ $metrics['overview']['jobs']['pending'] ?? 0 }}</div>
              <div class="cc-metric-sub {{ ($metrics['overview']['jobs']['failed'] ?? 0) > 0 ? 'text-danger' : '' }}">
                {{ $metrics['overview']['jobs']['failed'] ?? 0 }} failed
              </div>
            </div>

            <div class="cc-metric-card">
              <div class="cc-metric-header">
                <span class="cc-metric-label">Database</span>
                <div class="cc-metric-icon blue"><i class="bx bx-data"></i></div>
              </div>
              <div class="cc-metric-value small">{{ $metrics['overview']['database']['size_mb'] ?? 0 }} MB</div>
              <div class="cc-metric-sub">{{ $metrics['overview']['database']['connections'] ?? 0 }} connections</div>
            </div>

            <div class="cc-metric-card">
              <div class="cc-metric-header">
                <span class="cc-metric-label">Health Score</span>
                @php $score = $metrics['health']['score'] ?? 100; @endphp
                <div class="cc-metric-icon {{ $score >= 90 ? 'green' : ($score >= 70 ? 'yellow' : 'red') }}">
                  <i class="bx bx-heart"></i>
                </div>
              </div>
              <div
                class="cc-metric-value {{ $score >= 90 ? 'success' : ($score >= 70 ? 'warning' : 'danger') }}">{{ $score }}
                %
              </div>
            </div>
          </div>

          <!-- System Health Row -->
          <div class="cc-card">
            <div class="cc-card-header">
              <i class="bx bx-pulse"></i>
              <span>System Health</span>
            </div>
            <div class="cc-card-body">
              <div class="cc-health-grid">
                <div class="cc-health-item">
                  <div class="cc-health-label">Response Time</div>
                  <div class="cc-health-value success">{{ $metrics['health']['response_time'] ?? '< 200ms' }}</div>
                </div>
                <div class="cc-health-item">
                  <div class="cc-health-label">Memory Usage</div>
                  <div class="cc-health-value">{{ $metrics['health']['memory_usage']['current'] ?? '0 MB' }}</div>
                  <div class="cc-health-bar">
                    <div class="cc-health-bar-fill"
                         style="width: {{ $metrics['health']['memory_usage']['percentage'] ?? 0 }}%"></div>
                  </div>
                </div>
                <div class="cc-health-item">
                  <div class="cc-health-label">CPU Load (1m)</div>
                  <div class="cc-health-value">{{ $metrics['health']['cpu_load']['1min'] ?? 0 }}</div>
                </div>
                <div class="cc-health-item">
                  <div class="cc-health-label">Disk Usage</div>
                  <div class="cc-health-value">{{ $metrics['health']['disk_usage']['percentage'] ?? 0 }}%</div>
                  <div class="cc-health-bar">
                    <div
                      class="cc-health-bar-fill {{ ($metrics['health']['disk_usage']['percentage'] ?? 0) > 80 ? 'danger' : '' }}"
                      style="width: {{ $metrics['health']['disk_usage']['percentage'] ?? 0 }}%"></div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Activity & Alerts Row -->
          <div class="cc-grid-2">
            <div class="cc-card">
              <div class="cc-card-header">
                <i class="bx bx-activity"></i>
                <span>Live Activity</span>
              </div>
              <div class="cc-card-body">
                <div class="cc-activity-list">
                  @forelse($metrics['activity'] ?? [] as $activity)
                    <div class="cc-activity-item">
                      <div class="cc-activity-icon {{ $activity['color'] }}">
                        <i class="bx bx-{{ $activity['icon'] }}"></i>
                      </div>
                      <div class="cc-activity-content">
                        <div class="cc-activity-msg">{{ $activity['message'] }}</div>
                        <div class="cc-activity-time">{{ Carbon::parse($activity['timestamp'])->diffForHumans() }}</div>
                      </div>
                    </div>
                  @empty
                    <div class="cc-empty-small">No recent activity</div>
                  @endforelse
                </div>
              </div>
            </div>

            <div class="cc-card">
              <div class="cc-card-header">
                <i class="bx bx-bell"></i>
                <span>Alerts ({{ count($metrics['alerts'] ?? []) }})</span>
              </div>
              <div class="cc-card-body">
                @forelse($metrics['alerts'] ?? [] as $alert)
                  <div class="cc-alert {{ $alert['severity'] }}">
                    <div class="cc-alert-title">{{ $alert['title'] }}</div>
                    <div class="cc-alert-msg">{{ $alert['message'] }}</div>
                  </div>
                @empty
                  <div class="cc-empty-small success">
                    <i class="bx bx-check-circle"></i> No active alerts
                  </div>
                @endforelse
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Logs Panel -->
      <section class="cc-panel" id="panel-logs">
        <div class="cc-logs-layout">
          <aside class="cc-logs-sidebar">
            <div class="cc-sidebar-header">
              <div class="cc-search-box">
                <i class="bx bx-search"></i>
                <input type="text" placeholder="Search logs..." id="cc-log-search">
              </div>
            </div>
            <div class="cc-channel-list">
              <div class="cc-channel-title">Log Channels</div>
              @foreach($logChannels as $channel)
                <div class="cc-channel-item {{ $loop->first ? 'active' : '' }}" data-channel="{{ $channel['id'] }}">
                  <i class="bx bx-{{ $channel['icon'] }}"></i>
                  <span class="cc-channel-name">{{ $channel['name'] }}</span>
                  <span class="cc-channel-count">{{ $channel['file_count'] }}</span>
                </div>
              @endforeach
            </div>
            <div class="cc-file-list" id="cc-file-list"></div>
          </aside>

          <div class="cc-log-viewer">
            <div class="cc-log-toolbar">
              <div class="cc-log-filters">
                <button class="cc-filter-btn active" data-level="all">All</button>
                <button class="cc-filter-btn" data-level="error">
                  <span class="cc-filter-dot error"></span> Error
                </button>
                <button class="cc-filter-btn" data-level="warning">
                  <span class="cc-filter-dot warning"></span> Warning
                </button>
                <button class="cc-filter-btn" data-level="info">
                  <span class="cc-filter-dot info"></span> Info
                </button>
                <button class="cc-filter-btn" data-level="debug">
                  <span class="cc-filter-dot debug"></span> Debug
                </button>
              </div>
              <div class="cc-log-search">
                <i class="bx bx-filter"></i>
                <input type="text" placeholder="Filter entries..." id="cc-log-filter">
              </div>
              <div class="cc-log-stats" id="cc-log-count">0 entries</div>
            </div>
            <div class="cc-log-entries" id="cc-log-entries">
              <div class="cc-empty-state">
                <i class="bx bx-file-blank"></i>
                <h3>Select a log file</h3>
                <p>Choose a channel and file from the sidebar</p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Jobs Panel -->
      <section class="cc-panel" id="panel-jobs">
        <div class="cc-jobs-toolbar">
          <h2 class="cc-jobs-title">
            <i class="bx bx-error-alt"></i>
            Failed Jobs
            <span id="cc-jobs-count"></span>
          </h2>
          <div class="cc-jobs-actions">
            <button class="cc-btn secondary" id="cc-retry-all">
              <i class="bx bx-refresh"></i> Retry All
            </button>
            <button class="cc-btn danger" id="cc-flush-all">
              <i class="bx bx-trash"></i> Flush All
            </button>
          </div>
        </div>
        <div class="cc-jobs-list" id="cc-jobs-list">
          <div class="cc-loading">
            <div class="cc-spinner"></div>
          </div>
        </div>
      </section>

      <!-- Analytics Panel -->
      <section class="cc-panel" id="panel-analytics">
        <div class="cc-panel-scroll">
          <div class="cc-analytics-grid">
            <div class="cc-card">
              <div class="cc-card-header">
                <i class="bx bx-server"></i>
                <span>System Infrastructure</span>
                <button class="cc-icon-btn small" onclick="loadAnalytics('system')">
                  <i class="bx bx-refresh"></i>
                </button>
              </div>
              <div class="cc-card-body" id="cc-analytics-system">
                <div class="cc-loading">
                  <div class="cc-spinner"></div>
                </div>
              </div>
            </div>

            <div class="cc-card">
              <div class="cc-card-header">
                <i class="bx bx-line-chart"></i>
                <span>Usage Analytics</span>
                <button class="cc-icon-btn small" onclick="loadAnalytics('usage')">
                  <i class="bx bx-refresh"></i>
                </button>
              </div>
              <div class="cc-card-body" id="cc-analytics-usage">
                <div class="cc-loading">
                  <div class="cc-spinner"></div>
                </div>
              </div>
            </div>

            <div class="cc-card">
              <div class="cc-card-header">
                <i class="bx bx-wallet"></i>
                <span>Financial Overview</span>
                <button class="cc-icon-btn small" onclick="loadAnalytics('financial')">
                  <i class="bx bx-refresh"></i>
                </button>
              </div>
              <div class="cc-card-body" id="cc-analytics-financial">
                <div class="cc-loading">
                  <div class="cc-spinner"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>

    <!-- Toast Container -->
    <div class="cc-toast-container" id="cc-toasts"></div>
  </div>

  <style>
    /* =====================================================
       COMMAND CENTER - Professional Dark Theme
       ===================================================== */

    :root {
      --cc-bg-primary: #0f1117;
      --cc-bg-secondary: #161b22;
      --cc-bg-tertiary: #1c2128;
      --cc-bg-elevated: #242b35;
      --cc-bg-hover: #2d3542;
      --cc-border: #30363d;
      --cc-border-light: #3d444d;
      --cc-text-primary: #e6edf3;
      --cc-text-secondary: #8b949e;
      --cc-text-muted: #6e7681;
      --cc-accent: #58a6ff;
      --cc-accent-hover: #79b8ff;
      --cc-success: #3fb950;
      --cc-warning: #d29922;
      --cc-danger: #f85149;
      --cc-info: #58a6ff;
      --cc-purple: #a371f7;
      --cc-radius: 8px;
      --cc-radius-lg: 12px;
      --cc-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
      --cc-transition: 0.2s ease;
      --cc-font-mono: 'SF Mono', 'Cascadia Code', 'Consolas', monospace;
    }

    /* Reset for command center */
    .command-center {
      position: fixed;
      inset: 0;
      display: flex;
      flex-direction: column;
      background: var(--cc-bg-primary);
      color: var(--cc-text-primary);
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      font-size: 14px;
      line-height: 1.5;
      overflow: hidden;
      z-index: 1050;
    }

    .command-center * {
      box-sizing: border-box;
    }

    /* Scrollbar */
    .command-center ::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    .command-center ::-webkit-scrollbar-track {
      background: var(--cc-bg-secondary);
    }

    .command-center ::-webkit-scrollbar-thumb {
      background: var(--cc-border);
      border-radius: 4px;
    }

    .command-center ::-webkit-scrollbar-thumb:hover {
      background: var(--cc-border-light);
    }

    /* ==================== HEADER ==================== */
    .cc-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding: 12px 20px;
      background: var(--cc-bg-secondary);
      border-bottom: 1px solid var(--cc-border);
      flex-shrink: 0;
      flex-wrap: wrap;
    }

    .cc-header-left {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .cc-back-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 36px;
      height: 36px;
      background: var(--cc-bg-tertiary);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius);
      color: var(--cc-text-secondary);
      text-decoration: none;
      transition: var(--cc-transition);
    }

    .cc-back-btn:hover {
      background: var(--cc-bg-hover);
      color: var(--cc-text-primary);
      border-color: var(--cc-border-light);
    }

    .cc-back-btn i {
      font-size: 18px;
    }

    .cc-logo {
      display: flex;
      align-items: center;
      gap: 10px;
      font-weight: 600;
      font-size: 16px;
    }

    .cc-logo-icon {
      width: 32px;
      height: 32px;
      background: linear-gradient(135deg, var(--cc-accent), var(--cc-purple));
      border-radius: var(--cc-radius);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .cc-logo-icon i {
      font-size: 18px;
      color: #fff;
    }

    .cc-logo-divider {
      color: var(--cc-text-muted);
      font-weight: 400;
    }

    .cc-logo-sub {
      color: var(--cc-text-muted);
      font-weight: 400;
    }

    .cc-status-pill {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 6px 12px;
      background: var(--cc-bg-tertiary);
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }

    .cc-status-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--cc-success);
      animation: cc-pulse 2s ease-in-out infinite;
    }

    .cc-status-pill.warning .cc-status-dot {
      background: var(--cc-warning);
    }

    .cc-status-pill.critical .cc-status-dot {
      background: var(--cc-danger);
    }

    @keyframes cc-pulse {
      0%, 100% {
        opacity: 1;
      }
      50% {
        opacity: 0.5;
      }
    }

    /* Navigation Tabs */
    .cc-nav {
      display: flex;
      gap: 4px;
      flex-wrap: wrap;
    }

    .cc-nav-tab {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      background: transparent;
      border: none;
      border-radius: var(--cc-radius);
      color: var(--cc-text-secondary);
      font-size: 13px;
      font-weight: 500;
      cursor: pointer;
      transition: var(--cc-transition);
    }

    .cc-nav-tab:hover {
      background: var(--cc-bg-tertiary);
      color: var(--cc-text-primary);
    }

    .cc-nav-tab.active {
      background: var(--cc-accent);
      color: #fff;
    }

    .cc-nav-tab i {
      font-size: 16px;
    }

    .cc-badge {
      background: var(--cc-danger);
      color: #fff;
      font-size: 10px;
      font-weight: 600;
      padding: 2px 6px;
      border-radius: 10px;
      min-width: 18px;
      text-align: center;
    }

    .cc-header-right {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .cc-timestamp {
      font-family: var(--cc-font-mono);
      font-size: 12px;
      color: var(--cc-text-muted);
      padding: 6px 10px;
      background: var(--cc-bg-tertiary);
      border-radius: var(--cc-radius);
    }

    .cc-icon-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 36px;
      height: 36px;
      background: var(--cc-bg-tertiary);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius);
      color: var(--cc-text-secondary);
      cursor: pointer;
      transition: var(--cc-transition);
    }

    .cc-icon-btn:hover {
      background: var(--cc-bg-hover);
      color: var(--cc-text-primary);
    }

    .cc-icon-btn.small {
      width: 28px;
      height: 28px;
    }

    .cc-icon-btn.small i {
      font-size: 14px;
    }

    .cc-icon-btn i {
      font-size: 18px;
    }

    .cc-icon-btn.spinning i {
      animation: cc-spin 1s linear infinite;
    }

    @keyframes cc-spin {
      to {
        transform: rotate(360deg);
      }
    }

    /* ==================== MAIN CONTENT ==================== */
    .cc-main {
      flex: 1;
      position: relative;
      overflow: hidden;
      min-height: 0;
    }

    .cc-panel {
      position: absolute;
      inset: 0;
      display: none;
      flex-direction: column;
      overflow: hidden;
    }

    .cc-panel.active {
      display: flex;
    }

    .cc-panel-scroll {
      flex: 1;
      overflow-y: auto;
      padding: 20px;
      display: flex;
      flex-direction: column;
      gap: 20px;
    }

    /* ==================== METRICS GRID ==================== */
    .cc-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
    }

    .cc-metric-card {
      background: var(--cc-bg-secondary);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius-lg);
      padding: 16px;
      transition: var(--cc-transition);
    }

    .cc-metric-card:hover {
      border-color: var(--cc-border-light);
      box-shadow: var(--cc-shadow);
    }

    .cc-metric-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }

    .cc-metric-label {
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--cc-text-muted);
    }

    .cc-metric-icon {
      width: 32px;
      height: 32px;
      border-radius: var(--cc-radius);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .cc-metric-icon i {
      font-size: 18px;
    }

    .cc-metric-icon.blue {
      background: rgba(88, 166, 255, 0.15);
      color: var(--cc-info);
    }

    .cc-metric-icon.green {
      background: rgba(63, 185, 80, 0.15);
      color: var(--cc-success);
    }

    .cc-metric-icon.yellow {
      background: rgba(210, 153, 34, 0.15);
      color: var(--cc-warning);
    }

    .cc-metric-icon.red {
      background: rgba(248, 81, 73, 0.15);
      color: var(--cc-danger);
    }

    .cc-metric-icon.purple {
      background: rgba(163, 113, 247, 0.15);
      color: var(--cc-purple);
    }

    .cc-metric-value {
      font-size: 28px;
      font-weight: 700;
      font-family: var(--cc-font-mono);
      letter-spacing: -1px;
      line-height: 1.2;
    }

    .cc-metric-value.small {
      font-size: 20px;
    }

    .cc-metric-value.success {
      color: var(--cc-success);
    }

    .cc-metric-value.warning {
      color: var(--cc-warning);
    }

    .cc-metric-value.danger {
      color: var(--cc-danger);
    }

    .cc-metric-sub {
      font-size: 12px;
      color: var(--cc-text-muted);
      margin-top: 4px;
    }

    .cc-metric-sub.text-danger {
      color: var(--cc-danger);
    }

    .cc-metric-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 11px;
      font-weight: 500;
      padding: 4px 8px;
      border-radius: var(--cc-radius);
      margin-top: 8px;
    }

    .cc-metric-badge.up {
      background: rgba(63, 185, 80, 0.15);
      color: var(--cc-success);
    }

    .cc-metric-badge.down {
      background: rgba(248, 81, 73, 0.15);
      color: var(--cc-danger);
    }

    /* ==================== CARDS ==================== */
    .cc-card {
      background: var(--cc-bg-secondary);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius-lg);
      overflow: hidden;
    }

    .cc-card-header {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 14px 16px;
      border-bottom: 1px solid var(--cc-border);
      font-weight: 600;
      font-size: 13px;
    }

    .cc-card-header i {
      font-size: 18px;
      color: var(--cc-text-secondary);
    }

    .cc-card-header .cc-icon-btn {
      margin-left: auto;
    }

    .cc-card-body {
      padding: 16px;
    }

    .cc-grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 16px;
    }

    /* ==================== HEALTH ==================== */
    .cc-health-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 20px;
    }

    .cc-health-item {
      text-align: center;
    }

    .cc-health-label {
      font-size: 10px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--cc-text-muted);
      margin-bottom: 6px;
    }

    .cc-health-value {
      font-size: 18px;
      font-weight: 600;
      font-family: var(--cc-font-mono);
    }

    .cc-health-value.success {
      color: var(--cc-success);
    }

    .cc-health-bar {
      height: 4px;
      background: var(--cc-bg-tertiary);
      border-radius: 2px;
      margin-top: 8px;
      overflow: hidden;
    }

    .cc-health-bar-fill {
      height: 100%;
      background: var(--cc-success);
      border-radius: 2px;
      transition: width 0.5s ease;
    }

    .cc-health-bar-fill.danger {
      background: var(--cc-danger);
    }

    /* ==================== ACTIVITY ==================== */
    .cc-activity-list {
      max-height: 300px;
      overflow-y: auto;
    }

    .cc-activity-item {
      display: flex;
      gap: 12px;
      padding: 10px 0;
      border-bottom: 1px solid var(--cc-border);
    }

    .cc-activity-item:last-child {
      border-bottom: none;
    }

    .cc-activity-icon {
      width: 32px;
      height: 32px;
      border-radius: var(--cc-radius);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .cc-activity-icon.blue {
      background: rgba(88, 166, 255, 0.15);
      color: var(--cc-info);
    }

    .cc-activity-icon.green {
      background: rgba(63, 185, 80, 0.15);
      color: var(--cc-success);
    }

    .cc-activity-icon.red {
      background: rgba(248, 81, 73, 0.15);
      color: var(--cc-danger);
    }

    .cc-activity-content {
      flex: 1;
      min-width: 0;
    }

    .cc-activity-msg {
      font-size: 13px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .cc-activity-time {
      font-size: 11px;
      color: var(--cc-text-muted);
      margin-top: 2px;
    }

    /* ==================== ALERTS ==================== */
    .cc-alert {
      background: var(--cc-bg-tertiary);
      border-radius: var(--cc-radius);
      padding: 12px;
      margin-bottom: 10px;
      border-left: 3px solid var(--cc-border);
    }

    .cc-alert:last-child {
      margin-bottom: 0;
    }

    .cc-alert.critical {
      border-left-color: var(--cc-danger);
    }

    .cc-alert.warning {
      border-left-color: var(--cc-warning);
    }

    .cc-alert.info {
      border-left-color: var(--cc-info);
    }

    .cc-alert-title {
      font-weight: 600;
      font-size: 13px;
      margin-bottom: 4px;
    }

    .cc-alert-msg {
      font-size: 12px;
      color: var(--cc-text-secondary);
    }

    .cc-empty-small {
      text-align: center;
      padding: 24px;
      color: var(--cc-text-muted);
      font-size: 13px;
    }

    .cc-empty-small.success {
      color: var(--cc-success);
    }

    .cc-empty-small i {
      font-size: 18px;
      vertical-align: middle;
      margin-right: 6px;
    }

    /* ==================== LOGS PANEL ==================== */
    .cc-logs-layout {
      display: flex;
      flex: 1;
      overflow: hidden;
    }

    .cc-logs-sidebar {
      width: 280px;
      background: var(--cc-bg-secondary);
      border-right: 1px solid var(--cc-border);
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
    }

    .cc-sidebar-header {
      padding: 14px;
      border-bottom: 1px solid var(--cc-border);
    }

    .cc-search-box {
      display: flex;
      align-items: center;
      gap: 10px;
      background: var(--cc-bg-tertiary);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius);
      padding: 8px 12px;
    }

    .cc-search-box i {
      color: var(--cc-text-muted);
    }

    .cc-search-box input {
      flex: 1;
      background: none;
      border: none;
      color: var(--cc-text-primary);
      font-size: 13px;
      outline: none;
    }

    .cc-search-box input::placeholder {
      color: var(--cc-text-muted);
    }

    .cc-channel-list {
      flex: 1;
      overflow-y: auto;
      padding: 8px;
    }

    .cc-channel-title {
      font-size: 10px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--cc-text-muted);
      padding: 10px 12px 6px;
    }

    .cc-channel-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: var(--cc-radius);
      cursor: pointer;
      transition: var(--cc-transition);
      font-size: 13px;
    }

    .cc-channel-item:hover {
      background: var(--cc-bg-tertiary);
    }

    .cc-channel-item.active {
      background: var(--cc-accent);
      color: #fff;
    }

    .cc-channel-item i {
      font-size: 16px;
      opacity: 0.7;
    }

    .cc-channel-name {
      flex: 1;
    }

    .cc-channel-count {
      font-size: 11px;
      padding: 2px 8px;
      background: var(--cc-bg-elevated);
      border-radius: 10px;
    }

    .cc-channel-item.active .cc-channel-count {
      background: rgba(255, 255, 255, 0.2);
    }

    .cc-file-list {
      border-top: 1px solid var(--cc-border);
      padding: 8px;
      max-height: 200px;
      overflow-y: auto;
    }

    .cc-file-item {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 8px 10px;
      border-radius: var(--cc-radius);
      cursor: pointer;
      font-size: 12px;
      font-family: var(--cc-font-mono);
      transition: var(--cc-transition);
    }

    .cc-file-item:hover {
      background: var(--cc-bg-tertiary);
    }

    .cc-file-item.active {
      background: var(--cc-bg-hover);
      color: var(--cc-accent);
    }

    .cc-file-item i {
      opacity: 0.5;
    }

    .cc-file-item .cc-file-size {
      color: var(--cc-text-muted);
      margin-left: auto;
    }

    .cc-log-viewer {
      flex: 1;
      display: flex;
      flex-direction: column;
      min-width: 0;
    }

    .cc-log-toolbar {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 16px;
      background: var(--cc-bg-secondary);
      border-bottom: 1px solid var(--cc-border);
      flex-wrap: wrap;
    }

    .cc-log-filters {
      display: flex;
      gap: 4px;
      flex-wrap: wrap;
    }

    .cc-filter-btn {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 6px 10px;
      background: var(--cc-bg-tertiary);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius);
      color: var(--cc-text-secondary);
      font-size: 11px;
      font-weight: 500;
      cursor: pointer;
      transition: var(--cc-transition);
    }

    .cc-filter-btn:hover {
      background: var(--cc-bg-hover);
    }

    .cc-filter-btn.active {
      background: var(--cc-accent);
      border-color: var(--cc-accent);
      color: #fff;
    }

    .cc-filter-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
    }

    .cc-filter-dot.error {
      background: var(--cc-danger);
    }

    .cc-filter-dot.warning {
      background: var(--cc-warning);
    }

    .cc-filter-dot.info {
      background: var(--cc-info);
    }

    .cc-filter-dot.debug {
      background: var(--cc-purple);
    }

    .cc-log-search {
      display: flex;
      align-items: center;
      gap: 8px;
      background: var(--cc-bg-tertiary);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius);
      padding: 6px 12px;
      flex: 1;
      max-width: 280px;
    }

    .cc-log-search i {
      color: var(--cc-text-muted);
      font-size: 14px;
    }

    .cc-log-search input {
      flex: 1;
      background: none;
      border: none;
      color: var(--cc-text-primary);
      font-size: 12px;
      font-family: var(--cc-font-mono);
      outline: none;
    }

    .cc-log-stats {
      font-size: 12px;
      color: var(--cc-text-muted);
      font-family: var(--cc-font-mono);
      margin-left: auto;
    }

    .cc-log-entries {
      flex: 1;
      overflow-y: auto;
      font-family: var(--cc-font-mono);
      font-size: 12px;
    }

    .cc-log-entry {
      display: grid;
      grid-template-columns: 140px 70px 1fr;
      gap: 12px;
      padding: 8px 16px;
      border-bottom: 1px solid var(--cc-border);
      align-items: start;
    }

    .cc-log-entry:hover {
      background: var(--cc-bg-secondary);
    }

    .cc-log-ts {
      color: var(--cc-text-muted);
    }

    .cc-log-level {
      font-weight: 600;
      text-transform: uppercase;
      font-size: 10px;
      padding: 3px 6px;
      border-radius: 4px;
      text-align: center;
    }

    .cc-log-level.error, .cc-log-level.critical {
      background: rgba(248, 81, 73, 0.15);
      color: var(--cc-danger);
    }

    .cc-log-level.warning {
      background: rgba(210, 153, 34, 0.15);
      color: var(--cc-warning);
    }

    .cc-log-level.info, .cc-log-level.notice {
      background: rgba(88, 166, 255, 0.15);
      color: var(--cc-info);
    }

    .cc-log-level.debug {
      background: rgba(163, 113, 247, 0.15);
      color: var(--cc-purple);
    }

    .cc-log-msg {
      word-break: break-word;
    }

    .cc-log-msg .hl {
      background: var(--cc-warning);
      color: var(--cc-bg-primary);
      padding: 0 3px;
      border-radius: 2px;
    }

    .cc-log-expand {
      background: none;
      border: none;
      color: var(--cc-text-muted);
      cursor: pointer;
      padding: 2px 4px;
      margin-left: 8px;
    }

    .cc-log-expand:hover {
      color: var(--cc-text-primary);
    }

    .cc-log-extra {
      grid-column: 1 / -1;
      margin-top: 8px;
      padding: 12px;
      background: var(--cc-bg-tertiary);
      border-radius: var(--cc-radius);
      white-space: pre-wrap;
      font-size: 11px;
      color: var(--cc-text-secondary);
      max-height: 280px;
      overflow: auto;
      display: none;
    }

    .cc-log-entry.expanded .cc-log-extra {
      display: block;
    }

    .cc-log-stack {
      background: rgba(248, 81, 73, 0.1);
      border: 1px solid rgba(248, 81, 73, 0.2);
      color: var(--cc-danger);
    }

    /* ==================== JOBS PANEL ==================== */
    .cc-jobs-toolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 20px;
      background: var(--cc-bg-secondary);
      border-bottom: 1px solid var(--cc-border);
      flex-wrap: wrap;
      gap: 12px;
    }

    .cc-jobs-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 16px;
      font-weight: 600;
      margin: 0;
    }

    .cc-jobs-title i {
      color: var(--cc-danger);
      font-size: 20px;
    }

    .cc-jobs-title span {
      color: var(--cc-text-muted);
      font-weight: 400;
    }

    .cc-jobs-actions {
      display: flex;
      gap: 10px;
    }

    .cc-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: var(--cc-radius);
      font-size: 13px;
      font-weight: 500;
      cursor: pointer;
      border: none;
      transition: var(--cc-transition);
    }

    .cc-btn.secondary {
      background: var(--cc-bg-tertiary);
      border: 1px solid var(--cc-border);
      color: var(--cc-text-primary);
    }

    .cc-btn.secondary:hover {
      background: var(--cc-bg-hover);
    }

    .cc-btn.danger {
      background: var(--cc-danger);
      color: #fff;
    }

    .cc-btn.danger:hover {
      background: #da3633;
    }

    .cc-jobs-list {
      flex: 1;
      overflow-y: auto;
      padding: 16px 20px;
    }

    .cc-job-card {
      background: var(--cc-bg-secondary);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius-lg);
      margin-bottom: 12px;
      overflow: hidden;
    }

    .cc-job-header {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px 16px;
      cursor: pointer;
      transition: var(--cc-transition);
    }

    .cc-job-header:hover {
      background: var(--cc-bg-tertiary);
    }

    .cc-job-icon {
      width: 40px;
      height: 40px;
      background: rgba(248, 81, 73, 0.15);
      color: var(--cc-danger);
      border-radius: var(--cc-radius);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .cc-job-icon i {
      font-size: 20px;
    }

    .cc-job-info {
      flex: 1;
      min-width: 0;
    }

    .cc-job-name {
      font-weight: 600;
      font-size: 14px;
      margin-bottom: 4px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .cc-job-meta {
      display: flex;
      gap: 16px;
      font-size: 12px;
      color: var(--cc-text-muted);
      flex-wrap: wrap;
    }

    .cc-job-meta span {
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .cc-job-actions {
      display: flex;
      gap: 8px;
      flex-shrink: 0;
    }

    .cc-job-details {
      display: none;
      padding: 16px;
      border-top: 1px solid var(--cc-border);
      background: var(--cc-bg-tertiary);
    }

    .cc-job-details.open {
      display: block;
    }

    .cc-job-exception {
      font-family: var(--cc-font-mono);
      font-size: 11px;
      white-space: pre-wrap;
      background: rgba(248, 81, 73, 0.1);
      border: 1px solid rgba(248, 81, 73, 0.2);
      border-radius: var(--cc-radius);
      padding: 14px;
      color: var(--cc-danger);
      max-height: 320px;
      overflow: auto;
    }

    /* ==================== ANALYTICS PANEL ==================== */
    .cc-analytics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 16px;
    }

    .cc-analytics-stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
      gap: 16px;
    }

    .cc-analytics-stat {
      text-align: center;
    }

    .cc-analytics-stat-value {
      font-size: 24px;
      font-weight: 700;
      font-family: var(--cc-font-mono);
    }

    .cc-analytics-stat-value.success {
      color: var(--cc-success);
    }

    .cc-analytics-stat-value.warning {
      color: var(--cc-warning);
    }

    .cc-analytics-stat-label {
      font-size: 10px;
      text-transform: uppercase;
      color: var(--cc-text-muted);
      margin-top: 4px;
    }

    /* ==================== EMPTY & LOADING STATES ==================== */
    .cc-empty-state {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100%;
      min-height: 250px;
      color: var(--cc-text-muted);
      text-align: center;
      padding: 40px;
    }

    .cc-empty-state i {
      font-size: 48px;
      opacity: 0.4;
      margin-bottom: 16px;
    }

    .cc-empty-state h3 {
      font-size: 16px;
      font-weight: 600;
      color: var(--cc-text-secondary);
      margin: 0 0 8px 0;
    }

    .cc-empty-state p {
      font-size: 13px;
      margin: 0;
    }

    .cc-loading {
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 120px;
    }

    .cc-spinner {
      width: 32px;
      height: 32px;
      border: 3px solid var(--cc-border);
      border-top-color: var(--cc-accent);
      border-radius: 50%;
      animation: cc-spin 0.8s linear infinite;
    }

    /* ==================== TOASTS ==================== */
    .cc-toast-container {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 1100;
      pointer-events: none;
    }

    .cc-toast {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px 16px;
      background: var(--cc-bg-elevated);
      border: 1px solid var(--cc-border);
      border-radius: var(--cc-radius);
      box-shadow: var(--cc-shadow);
      margin-top: 10px;
      animation: cc-slide-in 0.3s ease;
      pointer-events: auto;
    }

    .cc-toast.success {
      border-left: 3px solid var(--cc-success);
    }

    .cc-toast.error {
      border-left: 3px solid var(--cc-danger);
    }

    .cc-toast i {
      font-size: 18px;
    }

    .cc-toast.success i {
      color: var(--cc-success);
    }

    .cc-toast.error i {
      color: var(--cc-danger);
    }

    @keyframes cc-slide-in {
      from {
        transform: translateX(100%);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    /* ==================== RESPONSIVE ==================== */
    @media (max-width: 900px) {
      .cc-header {
        padding: 10px 14px;
      }

      .cc-header-left {
        width: 100%;
      }

      .cc-nav {
        width: 100%;
        order: 3;
        margin-top: 10px;
        justify-content: center;
      }

      .cc-nav-tab span {
        display: none;
      }

      .cc-header-right {
        margin-left: auto;
      }

      .cc-logs-sidebar {
        width: 220px;
      }

      .cc-log-entry {
        grid-template-columns: 90px 50px 1fr;
        font-size: 11px;
        gap: 8px;
      }

      .cc-metrics-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .cc-grid-2 {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 600px) {
      .cc-logs-layout {
        flex-direction: column;
      }

      .cc-logs-sidebar {
        width: 100%;
        max-height: 200px;
        border-right: none;
        border-bottom: 1px solid var(--cc-border);
      }

      .cc-channel-list {
        display: flex;
        gap: 4px;
        overflow-x: auto;
        padding: 8px;
      }

      .cc-channel-title {
        display: none;
      }

      .cc-file-list {
        display: none;
      }

      .cc-metrics-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // State management
      const state = {
        panel: 'dashboard',
        channel: 'daily',
        file: null,
        level: 'all',
        search: ''
      };

      // Helpers
      const $ = s => document.querySelector(s);
      const $$ = s => document.querySelectorAll(s);
      const esc = t => {
        const d = document.createElement('div');
        d.textContent = t;
        return d.innerHTML;
      };
      const fmt = n => new Intl.NumberFormat().format(n);

      function timeAgo(date) {
        const s = Math.floor((new Date() - new Date(date)) / 1000);
        const intervals = [
          { l: 'y', s: 31536000 }, { l: 'mo', s: 2592000 }, { l: 'd', s: 86400 },
          { l: 'h', s: 3600 }, { l: 'm', s: 60 }, { l: 's', s: 1 }
        ];
        for (const i of intervals) {
          const c = Math.floor(s / i.s);
          if (c >= 1) return `${c}${i.l} ago`;
        }
        return 'just now';
      }

      function toast(msg, type = 'success') {
        const container = $('#cc-toasts');
        const t = document.createElement('div');
        t.className = `cc-toast ${type}`;
        t.innerHTML = `<i class="bx bx-${type === 'success' ? 'check-circle' : 'x-circle'}"></i><span>${msg}</span>`;
        container.appendChild(t);
        setTimeout(() => t.remove(), 3500);
      }

      // Clock
      function updateClock() {
        const el = $('#cc-clock');
        if (el) el.textContent = new Date().toLocaleTimeString('en-US', { hour12: false });
      }

      setInterval(updateClock, 1000);
      updateClock();

      // Navigation
      $$('.cc-nav-tab').forEach(tab => {
        tab.addEventListener('click', () => {
          $$('.cc-nav-tab').forEach(t => t.classList.remove('active'));
          tab.classList.add('active');
          const panel = tab.dataset.panel;
          state.panel = panel;
          $$('.cc-panel').forEach(p => p.classList.remove('active'));
          $(`#panel-${panel}`).classList.add('active');

          if (panel === 'logs' && !state.file) loadLogFiles(state.channel);
          if (panel === 'jobs') loadFailedJobs();
          if (panel === 'analytics') {
            loadAnalytics('system');
            loadAnalytics('usage');
            loadAnalytics('financial');
          }
        });
      });

      // Channel selection
      $$('.cc-channel-item').forEach(ch => {
        ch.addEventListener('click', () => {
          $$('.cc-channel-item').forEach(c => c.classList.remove('active'));
          ch.classList.add('active');
          state.channel = ch.dataset.channel;
          state.file = null;
          loadLogFiles(state.channel);
        });
      });

      // Level filter
      $$('.cc-filter-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          $$('.cc-filter-btn').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          state.level = btn.dataset.level;
          if (state.file) loadLogEntries(state.file);
        });
      });

      // Log search
      let searchTimeout;
      const filterInput = $('#cc-log-filter');
      if (filterInput) {
        filterInput.addEventListener('input', e => {
          clearTimeout(searchTimeout);
          searchTimeout = setTimeout(() => {
            state.search = e.target.value;
            if (state.file) loadLogEntries(state.file);
          }, 300);
        });
      }

      // API Calls
      async function loadLogFiles(channel) {
        const list = $('#cc-file-list');
        list.innerHTML = '<div class="cc-loading"><div class="cc-spinner"></div></div>';

        try {
          const res = await fetch(`/developer-monitoring/api/log-files?channel=${channel}`);
          if (!res.ok) throw new Error(`HTTP ${res.status}`);
          const data = await res.json();

          if (data.success && data.files && data.files.length > 0) {
            list.innerHTML = data.files.map((f, i) => `
              <div class="cc-file-item ${i === 0 ? 'active' : ''}" data-file="${f.filename}">
                <i class="bx bx-file"></i>
                <span>${f.filename}</span>
                <span class="cc-file-size">${f.size_formatted}</span>
              </div>
            `).join('');

            list.querySelectorAll('.cc-file-item').forEach(item => {
              item.addEventListener('click', () => {
                list.querySelectorAll('.cc-file-item').forEach(i => i.classList.remove('active'));
                item.classList.add('active');
                state.file = item.dataset.file;
                loadLogEntries(state.file);
              });
            });

            state.file = data.files[0].filename;
            loadLogEntries(state.file);
          } else {
            list.innerHTML = '<div class="cc-empty-small">No log files</div>';
            $('#cc-log-entries').innerHTML = '<div class="cc-empty-state"><i class="bx bx-file-blank"></i><h3>No logs</h3><p>No files found for this channel</p></div>';
          }
        } catch (err) {
          list.innerHTML = `<div class="cc-empty-small" style="color:var(--cc-danger)">Error: ${err.message}</div>`;
        }
      }

      async function loadLogEntries(filename) {
        const container = $('#cc-log-entries');
        container.innerHTML = '<div class="cc-loading"><div class="cc-spinner"></div></div>';

        try {
          const params = new URLSearchParams({ file: filename, level: state.level, search: state.search, limit: 200 });
          const res = await fetch(`/developer-monitoring/api/log-entries?${params}`);
          if (!res.ok) throw new Error(`HTTP ${res.status}`);
          const data = await res.json();

          if (data.success) {
            $('#cc-log-count').textContent = `${data.total} entries`;

            if (!data.entries || data.entries.length === 0) {
              container.innerHTML = '<div class="cc-empty-state"><i class="bx bx-search-alt"></i><h3>No entries</h3><p>Try adjusting filters</p></div>';
              return;
            }

            container.innerHTML = data.entries.map((e, i) => `
              <div class="cc-log-entry" data-idx="${i}">
                <div class="cc-log-ts">${e.timestamp}</div>
                <div class="cc-log-level ${e.level_class}">${e.level}</div>
                <div class="cc-log-msg">
                  ${highlight(esc(e.message))}
                  ${e.stack_trace || e.context ? `<button class="cc-log-expand" onclick="toggleLog(${i})"><i class="bx bx-chevron-down"></i></button>` : ''}
                </div>
                ${e.context ? `<div class="cc-log-extra">${JSON.stringify(e.context, null, 2)}</div>` : ''}
                ${e.stack_trace ? `<div class="cc-log-extra cc-log-stack">${esc(e.stack_trace)}</div>` : ''}
              </div>
            `).join('');
          } else {
            container.innerHTML = `<div class="cc-empty-state"><i class="bx bx-error"></i><h3>Error</h3><p>${data.error || 'Failed to load'}</p></div>`;
          }
        } catch (err) {
          container.innerHTML = `<div class="cc-empty-state"><i class="bx bx-error"></i><h3>Error</h3><p>${err.message}</p></div>`;
        }
      }

      function highlight(text) {
        if (!state.search) return text;
        return text.replace(new RegExp(`(${state.search})`, 'gi'), '<span class="hl">$1</span>');
      }

      window.toggleLog = function(idx) {
        const entry = $(`.cc-log-entry[data-idx="${idx}"]`);
        if (entry) entry.classList.toggle('expanded');
      };

      async function loadFailedJobs() {
        const container = $('#cc-jobs-list');
        container.innerHTML = '<div class="cc-loading"><div class="cc-spinner"></div></div>';

        try {
          const res = await fetch('/developer-monitoring/api/failed-jobs');
          if (!res.ok) throw new Error(`HTTP ${res.status}`);
          const data = await res.json();

          if (data.success) {
            $('#cc-jobs-count').textContent = `(${data.total})`;

            if (!data.jobs || data.jobs.length === 0) {
              container.innerHTML = '<div class="cc-empty-state"><i class="bx bx-check-circle" style="color:var(--cc-success)"></i><h3>No Failed Jobs</h3><p>All jobs are running smoothly</p></div>';
              return;
            }

            container.innerHTML = data.jobs.map(job => `
              <div class="cc-job-card" data-uuid="${job.uuid}">
                <div class="cc-job-header" onclick="toggleJob('${job.uuid}')">
                  <div class="cc-job-icon"><i class="bx bx-x"></i></div>
                  <div class="cc-job-info">
                    <div class="cc-job-name">${esc(job.job_name)}</div>
                    <div class="cc-job-meta">
                      <span><i class="bx bx-time"></i> ${timeAgo(job.failed_at)}</span>
                      <span><i class="bx bx-layer"></i> ${job.queue}</span>
                    </div>
                  </div>
                  <div class="cc-job-actions">
                    <button class="cc-btn secondary" onclick="event.stopPropagation();retryJob('${job.uuid}')">Retry</button>
                    <button class="cc-btn danger" onclick="event.stopPropagation();deleteJob('${job.uuid}')"><i class="bx bx-trash"></i></button>
                  </div>
                </div>
                <div class="cc-job-details" id="job-${job.uuid}">
                  <div class="cc-job-exception">${esc(job.exception_full || 'No exception details')}</div>
                </div>
              </div>
            `).join('');
          } else {
            container.innerHTML = `<div class="cc-empty-state"><i class="bx bx-error"></i><h3>Error</h3><p>${data.error || 'Failed to load'}</p></div>`;
          }
        } catch (err) {
          container.innerHTML = `<div class="cc-empty-state"><i class="bx bx-error"></i><h3>Error</h3><p>${err.message}</p></div>`;
        }
      }

      window.toggleJob = function(uuid) {
        const el = $(`#job-${uuid}`);
        if (el) el.classList.toggle('open');
      };

      window.retryJob = async function(uuid) {
        try {
          const res = await fetch('/developer-monitoring/api/retry-job', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ uuid })
          });
          const data = await res.json();
          if (data.success) {
            toast('Job queued for retry');
            loadFailedJobs();
          } else toast(data.error || 'Failed', 'error');
        } catch (err) {
          toast('Error: ' + err.message, 'error');
        }
      };

      window.deleteJob = async function(uuid) {
        try {
          const res = await fetch('/developer-monitoring/api/delete-job', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ uuid })
          });
          const data = await res.json();
          if (data.success) {
            toast('Job deleted');
            loadFailedJobs();
          } else toast(data.error || 'Failed', 'error');
        } catch (err) {
          toast('Error: ' + err.message, 'error');
        }
      };

      window.loadAnalytics = async function(type) {
        const container = $(`#cc-analytics-${type}`);
        container.innerHTML = '<div class="cc-loading"><div class="cc-spinner"></div></div>';

        try {
          const res = await fetch(`/developer-monitoring/api/detailed-analytics?type=${type}`);
          if (!res.ok) throw new Error(`HTTP ${res.status}`);
          const data = await res.json();

          if (data.success && data.data) {
            container.innerHTML = renderAnalytics(type, data.data);
          } else {
            container.innerHTML = `<div style="color:var(--cc-danger);font-size:13px;">Error: ${data.error || 'No data'}</div>`;
          }
        } catch (err) {
          container.innerHTML = `<div style="color:var(--cc-danger);font-size:13px;">Error: ${err.message}</div>`;
        }
      };

      function renderAnalytics(type, data) {
        if (type === 'system') {
          const i = data.infrastructure || {};
          return `<div class="cc-analytics-stats">
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">${fmt(i.schools?.total || 0)}</div><div class="cc-analytics-stat-label">Schools</div></div>
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">${fmt(i.users?.total || 0)}</div><div class="cc-analytics-stat-label">Users</div></div>
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">${fmt(i.students?.total || 0)}</div><div class="cc-analytics-stat-label">Students</div></div>
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">${i.database?.size_mb || 0}MB</div><div class="cc-analytics-stat-label">DB Size</div></div>
          </div>`;
        }
        if (type === 'usage') {
          const e = data.user_engagement || {};
          return `<div class="cc-analytics-stats">
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">${fmt(e.login_patterns?.logins_today || 0)}</div><div class="cc-analytics-stat-label">Logins Today</div></div>
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">${fmt(e.login_patterns?.logins_this_week || 0)}</div><div class="cc-analytics-stat-label">This Week</div></div>
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">${fmt(e.login_patterns?.unique_users_month || 0)}</div><div class="cc-analytics-stat-label">Monthly Users</div></div>
          </div>`;
        }
        if (type === 'financial') {
          const r = data.revenue || {};
          const o = data.outstanding || {};
          return `<div class="cc-analytics-stats">
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value success">UGX ${fmt(r.total_revenue?.today || 0)}</div><div class="cc-analytics-stat-label">Today</div></div>
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">UGX ${fmt(r.total_revenue?.this_week || 0)}</div><div class="cc-analytics-stat-label">This Week</div></div>
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value">UGX ${fmt(r.total_revenue?.this_month || 0)}</div><div class="cc-analytics-stat-label">This Month</div></div>
            <div class="cc-analytics-stat"><div class="cc-analytics-stat-value warning">UGX ${fmt(o.total_outstanding || 0)}</div><div class="cc-analytics-stat-label">Outstanding</div></div>
          </div>`;
        }
        return '<div>No data available</div>';
      }

      // Refresh button
      $('#cc-refresh-btn').addEventListener('click', async () => {
        const btn = $('#cc-refresh-btn');
        btn.classList.add('spinning');
        try {
          if (state.panel === 'dashboard') location.reload();
          else if (state.panel === 'logs' && state.file) await loadLogEntries(state.file);
          else if (state.panel === 'jobs') await loadFailedJobs();
          else if (state.panel === 'analytics') {
            await loadAnalytics('system');
            await loadAnalytics('usage');
            await loadAnalytics('financial');
          }
          toast('Refreshed');
        } catch (err) {
          toast('Error refreshing', 'error');
        }
        btn.classList.remove('spinning');
      });

      // Clear cache
      $('#cc-cache-btn').addEventListener('click', async () => {
        try {
          const res = await fetch('/developer-monitoring/api/clear-cache', { method: 'POST' });
          const data = await res.json();
          if (data.success) {
            toast('Cache cleared');
            location.reload();
          } else toast(data.error || 'Failed', 'error');
        } catch (err) {
          toast('Error clearing cache', 'error');
        }
      });

      // Keyboard shortcuts
      document.addEventListener('keydown', e => {
        if (e.target.tagName === 'INPUT') return;
        if (e.key === '1') $$('.cc-nav-tab')[0]?.click();
        if (e.key === '2') $$('.cc-nav-tab')[1]?.click();
        if (e.key === '3') $$('.cc-nav-tab')[2]?.click();
        if (e.key === '4') $$('.cc-nav-tab')[3]?.click();
        if (e.key === 'r' || e.key === 'R') $('#cc-refresh-btn')?.click();
        if (e.key === 'Escape') window.location.href = '{{ route("school-partials") }}';
      });
    });
  </script>
@endsection
