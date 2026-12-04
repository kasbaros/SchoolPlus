<?php

namespace App\Http\Controllers\monitoring;

use App\Http\Controllers\Controller;
use App\Services\monitoring\FinancialMonitoringService;
use App\Services\monitoring\SystemHealthService;
use App\Services\monitoring\UsageAnalyticsService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
  protected SystemHealthService $systemHealth;
  protected UsageAnalyticsService $usageAnalytics;
  protected FinancialMonitoringService $financialMonitoring;

  public function __construct(
    SystemHealthService        $systemHealth,
    UsageAnalyticsService      $usageAnalytics,
    FinancialMonitoringService $financialMonitoring
  )
  {
    $this->systemHealth = $systemHealth;
    $this->usageAnalytics = $usageAnalytics;
    $this->financialMonitoring = $financialMonitoring;
  }

  /**
   * Display the main dashboard
   */
  public function index()
  {
    // Get hero metrics (lightweight, for immediate display)
    $heroMetrics = $this->getHeroMetrics();

    return view('content.monitoring.developer_dashboard', compact('heroMetrics'));
  }

  /**
   * Get hero metrics for dashboard header
   */
  private function getHeroMetrics(): array
  {
    return [
      'total_schools' => DB::table('schools')->where('is_active', 1)->count(),
      'total_students' => DB::table('students')->where('deactivated', 0)->where('alumni', 0)->count(),
      'total_revenue_this_term' => $this->getCurrentTermRevenue(),
      'total_outstanding' => DB::table('fees')->sum('amount_due'),
      'system_health_score' => $this->calculateQuickHealthScore(),
      'active_users_today' => DB::table('users')
        ->where('last_active_at', '>=', today())
        ->count(),
      'active_users_yesterday' => DB::table('users')
        ->whereBetween('last_active_at', [
          now()->subDay()->startOfDay(),
          now()->subDay()->endOfDay()
        ])
        ->count(),
      'critical_alerts' => $this->getCriticalAlerts(),
    ];
  }

  /**
   * Get current term revenue
   */
  private function getCurrentTermRevenue(): float
  {
    $currentTerm = DB::table('terms')->where('is_current', 1)->first();

    if (!$currentTerm) {
      return 0;
    }

    return DB::table('fees')
      ->where('term_id', $currentTerm->id)
      ->sum('amount_paid');
  }

  /**
   * Calculate quick health score
   */
  private function calculateQuickHealthScore(): float
  {
    $failedJobsCount = DB::table('failed_jobs')->count();

    $inactiveSchools = DB::table('schools')
      ->where('is_active', 1)
      ->whereNotExists(function ($query) {
        $query->select(DB::raw(1))
          ->from('users')
          ->whereColumn('users.school_id', 'schools.id')
          ->where('users.last_active_at', '>=', now()->subDays(7));
      })
      ->count();

    // Simple scoring: deduct points for issues
    $score = 100;
    $score -= min($failedJobsCount * 2, 30); // Max -30 for failed jobs
    $score -= min($inactiveSchools * 5, 30); // Max -30 for inactive schools

    return max(0, $score);
  }

  /**
   * Get critical alerts
   */
  private function getCriticalAlerts(): array
  {
    $alerts = [];

    // Check for failed jobs
    $failedJobs = DB::table('failed_jobs')->count();
    if ($failedJobs > 10) {
      $alerts[] = [
        'type' => 'error',
        'message' => "$failedJobs failed jobs pending",
        'action' => route('developer.api.failed.jobs'),
      ];
    }

    // Check for inactive schools
    $inactiveSchools = DB::table('schools')
      ->where('is_active', 1)
      ->whereNotExists(function ($query) {
        $query->select(DB::raw(1))
          ->from('users')
          ->whereColumn('users.school_id', 'schools.id')
          ->where('users.last_active_at', '>=', now()->subDays(7));
      })
      ->count();

    if ($inactiveSchools > 5) {
      $alerts[] = [
        'type' => 'warning',
        'message' => "$inactiveSchools schools inactive for 7+ days",
        'action' => route('developer.api.schools.inactive', ['days' => 7]),
      ];
    }

    // Check for high outstanding balances
    $highDebt = DB::table('students')
      ->where('fees_balance', '>', config('monitoring.thresholds.high_debt_amount'))
      ->count();

    if ($highDebt > 0) {
      $alerts[] = [
        'type' => 'warning',
        'message' => "$highDebt students with high outstanding debt",
        'action' => null,
      ];
    }

    return $alerts;
  }

  /**
   * Get system health metrics (AJAX endpoint)
   */
  public function systemHealth()
  {
    try {
      $metrics = $this->systemHealth->getAllMetrics();

      return response()->json([
        'success' => true,
        'data' => $metrics,
        'timestamp' => now()->toISOString(),
      ]);
    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Get usage analytics metrics (AJAX endpoint)
   */
  public function usageAnalytics()
  {
    try {
      $metrics = $this->usageAnalytics->getAllMetrics();

      return response()->json([
        'success' => true,
        'data' => $metrics,
        'timestamp' => now()->toISOString(),
      ]);
    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Get financial monitoring metrics (AJAX endpoint)
   */
  public function financialMonitoring()
  {
    try {
      $metrics = $this->financialMonitoring->getAllMetrics();

      return response()->json([
        'success' => true,
        'data' => $metrics,
        'timestamp' => now()->toISOString(),
      ]);
    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Get inactive schools details (AJAX endpoint)
   */
  public function inactiveSchools(Request $request)
  {
    $days = $request->input('days', 7);

    $schools = DB::table('schools')
      ->leftJoin('users', 'schools.id', '=', 'users.school_id')
      ->select(
        'schools.id',
        'schools.name',
        'schools.email',
        'schools.created_at',
        DB::raw('MAX(users.last_active_at) as last_activity')
      )
      ->where('schools.is_active', 1)
      ->groupBy('schools.id', 'schools.name', 'schools.email', 'schools.created_at')
      ->havingRaw('MAX(users.last_active_at) < DATE_SUB(NOW(), INTERVAL ? DAY) OR MAX(users.last_active_at) IS NULL', [$days])
      ->orderBy('last_activity', 'desc')
      ->paginate(20);

    return response()->json([
      'success' => true,
      'data' => $schools,
    ]);
  }

  /**
   * Get recent errors (AJAX endpoint)
   */
  public function recentErrors(Request $request)
  {
    $hours = $request->input('hours', 24);

    // This would typically parse Laravel log files
    // For now, return failed jobs as a proxy
    $errors = DB::table('failed_jobs')
      ->where('failed_at', '>=', now()->subHours($hours))
      ->orderBy('failed_at', 'desc')
      ->paginate(20);

    return response()->json([
      'success' => true,
      'data' => $errors,
    ]);
  }

  /**
   * Get slow queries (AJAX endpoint)
   */
  public function slowQueries()
  {
    // This would parse MySQL slow query log
    // Placeholder implementation
    return response()->json([
      'success' => true,
      'data' => [],
      'message' => 'Slow query monitoring requires log file parsing',
    ]);
  }

  /**
   * Get failed jobs (AJAX endpoint)
   */
  public function failedJobs()
  {
    $jobs = DB::table('failed_jobs')
      ->orderBy('failed_at', 'desc')
      ->paginate(20);

    return response()->json([
      'success' => true,
      'data' => $jobs,
    ]);
  }
}
