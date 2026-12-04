<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Developer Monitoring Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
<div class="min-h-screen">
  <!-- Header -->
  <header class="bg-gray-900 text-white shadow-lg">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-2xl font-bold">Developer Monitoring Dashboard</h1>
          <p class="text-gray-400 text-sm">Real-time system insights</p>
        </div>
        <div class="flex items-center space-x-4">
          <span class="text-sm text-gray-400" id="last-updated">Last updated: Just now</span>
          <button onclick="refreshAll()" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg text-sm">
            <i class="fas fa-sync-alt mr-2"></i>Refresh
          </button>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="bg-gray-700 hover:bg-gray-600 px-4 py-2 rounded-lg text-sm">
              <i class="fas fa-sign-out-alt mr-2"></i>Logout
            </button>
          </form>
        </div>
      </div>
    </div>
  </header>

  <!-- Hero Metrics -->
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
      <!-- Total Schools -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium">Active Schools</p>
            <p class="text-3xl font-bold text-gray-900">{{ number_format($heroMetrics['total_schools']) }}</p>
          </div>
          <div class="bg-blue-100 rounded-full p-3">
            <i class="fas fa-school text-blue-600 text-2xl"></i>
          </div>
        </div>
      </div>

      <!-- Total Students -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium">Active Students</p>
            <p class="text-3xl font-bold text-gray-900">{{ number_format($heroMetrics['total_students']) }}</p>
          </div>
          <div class="bg-green-100 rounded-full p-3">
            <i class="fas fa-users text-green-600 text-2xl"></i>
          </div>
        </div>
      </div>

      <!-- Revenue This Term -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium">Revenue (This Term)</p>
            <p class="text-3xl font-bold text-gray-900">
              UGX {{ number_format($heroMetrics['total_revenue_this_term']) }}</p>
          </div>
          <div class="bg-purple-100 rounded-full p-3">
            <i class="fas fa-money-bill-wave text-purple-600 text-2xl"></i>
          </div>
        </div>
      </div>

      <!-- Outstanding Fees -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium">Outstanding Fees</p>
            <p class="text-3xl font-bold text-red-600">UGX {{ number_format($heroMetrics['total_outstanding']) }}</p>
          </div>
          <div class="bg-red-100 rounded-full p-3">
            <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
          </div>
        </div>
      </div>

      <!-- System Health -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium">System Health Score</p>
            <p class="text-3xl font-bold"
               style="color: {{ $heroMetrics['system_health_score'] >= 80 ? '#10b981' : ($heroMetrics['system_health_score'] >= 60 ? '#f59e0b' : '#ef4444') }}">
              {{ number_format($heroMetrics['system_health_score'], 1) }}%
            </p>
          </div>
          <div class="rounded-full p-3"
               style="background-color: {{ $heroMetrics['system_health_score'] >= 80 ? '#d1fae5' : ($heroMetrics['system_health_score'] >= 60 ? '#fef3c7' : '#fee2e2') }}">
            <i class="fas fa-heart-pulse text-2xl"
               style="color: {{ $heroMetrics['system_health_score'] >= 80 ? '#10b981' : ($heroMetrics['system_health_score'] >= 60 ? '#f59e0b' : '#ef4444') }}"></i>
          </div>
        </div>
      </div>

      <!-- Active Users Today -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium">Active Users Today</p>
            <p class="text-3xl font-bold text-gray-900">{{ number_format($heroMetrics['active_users_today']) }}</p>
            @php
              $change = $heroMetrics['active_users_yesterday'] > 0
                  ? (($heroMetrics['active_users_today'] - $heroMetrics['active_users_yesterday']) / $heroMetrics['active_users_yesterday']) * 100
                  : 0;
            @endphp
            <p class="text-sm {{ $change >= 0 ? 'text-green-600' : 'text-red-600' }}">
              <i class="fas fa-arrow-{{ $change >= 0 ? 'up' : 'down' }}"></i>
              {{ number_format(abs($change), 1) }}% vs yesterday
            </p>
          </div>
          <div class="bg-indigo-100 rounded-full p-3">
            <i class="fas fa-user-check text-indigo-600 text-2xl"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Critical Alerts -->
    @if(count($heroMetrics['critical_alerts']) > 0)
      <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-8">
        <div class="flex">
          <div class="flex-shrink-0">
            <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
          </div>
          <div class="ml-3 flex-1">
            <p class="text-sm font-medium text-red-800">Critical Alerts</p>
            <ul class="mt-2 space-y-1">
              @foreach($heroMetrics['critical_alerts'] as $alert)
                <li class="text-sm text-red-700">
                  <i class="fas fa-{{ $alert['type'] === 'error' ? 'times-circle' : 'exclamation-triangle' }} mr-2"></i>
                  {{ $alert['message'] }}
                  @if($alert['action'])
                    <a href="{{ $alert['action'] }}" class="ml-2 underline">View details</a>
                  @endif
                </li>
              @endforeach
            </ul>
          </div>
        </div>
      </div>
    @endif

    <!-- Tabs -->
    <div class="bg-white rounded-lg shadow-md mb-8">
      <div class="border-b border-gray-200">
        <nav class="flex -mb-px">
          <button onclick="switchTab('system-health')"
                  class="tab-button active px-6 py-3 border-b-2 border-blue-500 font-medium text-sm text-blue-600">
            <i class="fas fa-server mr-2"></i>System Health
          </button>
          <button onclick="switchTab('usage-analytics')"
                  class="tab-button px-6 py-3 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
            <i class="fas fa-chart-line mr-2"></i>Usage Analytics
          </button>
          <button onclick="switchTab('financial')"
                  class="tab-button px-6 py-3 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
            <i class="fas fa-dollar-sign mr-2"></i>Financial Monitoring
          </button>
        </nav>
      </div>

      <!-- Tab Content -->
      <div class="p-6">
        <!-- System Health Tab -->
        <div id="system-health-tab" class="tab-content">
          <div class="flex items-center justify-center py-12">
            <div class="text-center">
              <i class="fas fa-spinner fa-spin text-4xl text-blue-600 mb-4"></i>
              <p class="text-gray-600">Loading system health metrics...</p>
            </div>
          </div>
        </div>

        <!-- Usage Analytics Tab -->
        <div id="usage-analytics-tab" class="tab-content hidden">
          <div class="flex items-center justify-center py-12">
            <div class="text-center">
              <i class="fas fa-spinner fa-spin text-4xl text-blue-600 mb-4"></i>
              <p class="text-gray-600">Loading usage analytics...</p>
            </div>
          </div>
        </div>

        <!-- Financial Tab -->
        <div id="financial-tab" class="tab-content hidden">
          <div class="flex items-center justify-center py-12">
            <div class="text-center">
              <i class="fas fa-spinner fa-spin text-4xl text-blue-600 mb-4"></i>
              <p class="text-gray-600">Loading financial metrics...</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  // CSRF Token Setup
  axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  // Include Axios for API calls
  const script = document.createElement('script');
  script.src = 'https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js';
  document.head.appendChild(script);

  // Tab Switching
  function switchTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
      tab.classList.add('hidden');
    });

    // Remove active class from all buttons
    document.querySelectorAll('.tab-button').forEach(btn => {
      btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
      btn.classList.add('border-transparent', 'text-gray-500');
    });

    // Show selected tab
    document.getElementById(tabName + '-tab').classList.remove('hidden');

    // Add active class to clicked button
    event.target.closest('button').classList.add('active', 'border-blue-500', 'text-blue-600');
    event.target.closest('button').classList.remove('border-transparent', 'text-gray-500');

    // Load data for tab if not already loaded
    loadTabData(tabName);
  }

  // Load Tab Data
  let loadedTabs = {};

  function loadTabData(tabName) {
    if (loadedTabs[tabName]) return; // Already loaded

    const endpoints = {
      'system-health': '{{ route("developer.api.system.health") }}',
      'usage-analytics': '{{ route("developer.api.usage.analytics") }}',
      'financial': '{{ route("developer.api.financial.monitoring") }}'
    };

    axios.get(endpoints[tabName])
      .then(response => {
        loadedTabs[tabName] = true;
        renderTabContent(tabName, response.data.data);
        updateLastUpdated();
      })
      .catch(error => {
        console.error('Error loading data:', error);
        document.getElementById(tabName + '-tab').innerHTML = `
                        <div class="text-center py-12">
                            <i class="fas fa-exclamation-triangle text-4xl text-red-600 mb-4"></i>
                            <p class="text-red-600">Error loading data. Please try again.</p>
                            <button onclick="loadTabData('${tabName}')" class="mt-4 bg-blue-600 text-white px-4 py-2 rounded-lg">
                                Retry
                            </button>
                        </div>
                    `;
      });
  }

  // Render Tab Content
  function renderTabContent(tabName, data) {
    const container = document.getElementById(tabName + '-tab');

    if (tabName === 'system-health') {
      container.innerHTML = renderSystemHealth(data);
    } else if (tabName === 'usage-analytics') {
      container.innerHTML = renderUsageAnalytics(data);
    } else if (tabName === 'financial') {
      container.innerHTML = renderFinancial(data);
    }
  }

  // Render System Health
  function renderSystemHealth(data) {
    return `
                <div class="space-y-6">
                    <h3 class="text-lg font-semibold text-gray-900">Infrastructure & Scale</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Database Size</p>
                            <p class="text-2xl font-bold text-gray-900">${data.infrastructure.database.size_mb} MB</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Active Sessions</p>
                            <p class="text-2xl font-bold text-gray-900">${data.stability.sessions.active_count}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Failed Jobs</p>
                            <p class="text-2xl font-bold text-red-600">${data.stability.failed_jobs.total}</p>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold text-gray-900 mt-6">User Distribution</h3>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="space-y-2">
                            ${Object.entries(data.infrastructure.users.by_role).map(([role, count]) => `
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-700">${role}</span>
                                    <span class="font-semibold">${count.toLocaleString()}</span>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            `;
  }

  // Render Usage Analytics
  function renderUsageAnalytics(data) {
    return `
                <div class="space-y-6">
                    <h3 class="text-lg font-semibold text-gray-900">Login Patterns</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Logins Today</p>
                            <p class="text-2xl font-bold text-gray-900">${data.user_engagement.login_patterns.logins_today.toLocaleString()}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Logins This Week</p>
                            <p class="text-2xl font-bold text-gray-900">${data.user_engagement.login_patterns.logins_this_week.toLocaleString()}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Unique Users (Month)</p>
                            <p class="text-2xl font-bold text-gray-900">${data.user_engagement.login_patterns.unique_users_month.toLocaleString()}</p>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold text-gray-900 mt-6">Feature Adoption Rates</h3>
                    <div class="space-y-2">
                        ${Object.entries(data.feature_adoption.feature_utilization).map(([feature, stats]) => `
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-700 capitalize">${feature.replace(/_/g, ' ')}</span>
                                    <span class="font-semibold">${stats.adoption_rate}%</span>
                                </div>
                                <div class="mt-2 bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: ${stats.adoption_rate}%"></div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
  }

  // Render Financial
  function renderFinancial(data) {
    return `
                <div class="space-y-6">
                    <h3 class="text-lg font-semibold text-gray-900">Revenue Trends</h3>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Today</p>
                            <p class="text-xl font-bold text-gray-900">UGX ${data.revenue.total_revenue.today.toLocaleString()}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">This Week</p>
                            <p class="text-xl font-bold text-gray-900">UGX ${data.revenue.total_revenue.this_week.toLocaleString()}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">This Month</p>
                            <p class="text-xl font-bold text-gray-900">UGX ${data.revenue.total_revenue.this_month.toLocaleString()}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">This Year</p>
                            <p class="text-xl font-bold text-gray-900">UGX ${data.revenue.total_revenue.this_year.toLocaleString()}</p>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold text-gray-900 mt-6">Outstanding Debt Analysis</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-red-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Total Outstanding</p>
                            <p class="text-2xl font-bold text-red-600">UGX ${data.outstanding.total_outstanding.toLocaleString()}</p>
                        </div>
                        <div class="bg-yellow-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Overdue 90+ Days</p>
                            <p class="text-2xl font-bold text-yellow-600">UGX ${data.outstanding.aging_analysis.overdue_90_plus.toLocaleString()}</p>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold text-gray-900 mt-6">Payment Plans</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Active Plans</p>
                            <p class="text-2xl font-bold text-gray-900">${data.payment_plans.active_plans.count.toLocaleString()}</p>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">On Track</p>
                            <p class="text-2xl font-bold text-green-600">${data.payment_plans.health.on_track.toLocaleString()}</p>
                        </div>
                        <div class="bg-red-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-600">Behind Schedule</p>
                            <p class="text-2xl font-bold text-red-600">${data.payment_plans.health.behind_schedule.toLocaleString()}</p>
                        </div>
                    </div>
                </div>
            `;
  }

  // Update last updated timestamp
  function updateLastUpdated() {
    document.getElementById('last-updated').textContent = `Last updated: ${new Date().toLocaleTimeString()}`;
  }

  // Refresh all data
  function refreshAll() {
    loadedTabs = {};
    const activeTab = document.querySelector('.tab-button.active');
    if (activeTab) {
      const tabName = activeTab.textContent.toLowerCase().trim().replace(/\s+/g, '-').replace('system-health', 'system-health').replace('usage-analytics', 'usage-analytics').replace('financial-monitoring', 'financial');
      loadTabData(tabName);
    }
    location.reload(); // Simple refresh for hero metrics
  }

  // Initial load
  setTimeout(() => {
    loadTabData('system-health');
  }, 500);
</script>
</body>
</html>
