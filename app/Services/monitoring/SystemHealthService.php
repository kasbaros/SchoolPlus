<?php

namespace App\Services\monitoring;

use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemHealthService
{
  /**
   * Get all system health metrics
   */
  public function getAllMetrics(): array
  {
    return Cache::remember('monitoring.system_health', config('monitoring.cache_duration'), function () {
      return [
        'infrastructure' => $this->getInfrastructureMetrics(),
        'performance' => $this->getPerformanceMetrics(),
        'stability' => $this->getStabilityMetrics(),
        'availability' => $this->getAvailabilityMetrics(),
      ];
    });
  }

  /**
   * Infrastructure & Scale Metrics
   */
  public function getInfrastructureMetrics(): array
  {
    return [
      'schools' => [
        'total' => School::count(),
        'active' => School::where('is_active', 1)->count(),
        'inactive' => School::where('is_active', 0)->count(),
        'new_this_month' => School::whereMonth('created_at', now()->month)
          ->whereYear('created_at', now()->year)
          ->count(),
        'new_last_month' => School::whereMonth('created_at', now()->subMonth()->month)
          ->whereYear('created_at', now()->subMonth()->year)
          ->count(),
      ],

      'users' => [
        'total' => User::count(),
        'active' => User::where('status', 'active')->count(),
        'by_role' => User::select('role', DB::raw('count(*) as count'))
          ->groupBy('role')
          ->pluck('count', 'role')
          ->toArray(),
        'new_this_week' => User::where('created_at', '>=', now()->startOfWeek())->count(),
        'new_this_month' => User::whereMonth('created_at', now()->month)
          ->whereYear('created_at', now()->year)
          ->count(),
      ],

      'teachers' => [
        'total' => Teacher::count(),
        'active' => Teacher::where('status', 'active')->count(),
        'inactive' => Teacher::where('status', 'inactive')->count(),
      ],

      'students' => [
        'total' => Student::count(),
        'active' => Student::where('deactivated', 0)->where('alumni', 0)->count(),
        'deactivated' => Student::where('deactivated', 1)->count(),
        'alumni' => Student::where('alumni', 1)->count(),
        'new_this_week' => Student::where('created_at', '>=', now()->startOfWeek())->count(),
        'new_this_month' => Student::whereMonth('created_at', now()->month)
          ->whereYear('created_at', now()->year)
          ->count(),
      ],

      'database' => [
        'size_mb' => $this->getDatabaseSize(),
        'table_count' => $this->getTableCount(),
      ],

      'storage' => [
        'profile_photos_count' => Teacher::whereNotNull('profile_photo')->count(),
        'supporting_documents_count' => DB::table('attendance')
          ->whereNotNull('supporting_document')
          ->count(),
      ],
    ];
  }

  /**
   * Helper: Get database size in MB
   */
  private function getDatabaseSize(): float
  {
    $database = config('database.connections.mysql.database');
    $result = DB::select("
            SELECT
                ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
            FROM information_schema.TABLES
            WHERE table_schema = ?
        ", [$database]);

    return $result[0]->size_mb ?? 0;
  }

  /**
   * Helper: Get table count
   */
  private function getTableCount(): int
  {
    $database = config('database.connections.mysql.database');
    $result = DB::select("
            SELECT COUNT(*) as count
            FROM information_schema.TABLES
            WHERE table_schema = ?
        ", [$database]);

    return $result[0]->count ?? 0;
  }

  /**
   * Performance Metrics
   */
  public function getPerformanceMetrics(): array
  {
    return [
      'response_times' => [
        // These would be populated from logs or monitoring service
        'average_24h' => $this->getAverageResponseTime(24),
        'average_7d' => $this->getAverageResponseTime(168),
      ],

      'concurrent_users' => [
        'current' => $this->getCurrentActiveUsers(),
        'peak_24h' => $this->getPeakUsers(24),
      ],

      'queries' => [
        'slow_queries_count' => $this->getSlowQueriesCount(),
        'most_frequent' => $this->getMostFrequentQueries(),
      ],
    ];
  }

  /**
   * Helper: Get average response time
   */
  private function getAverageResponseTime(int $hours): float
  {
    // This would come from application performance monitoring
    return 0.0;
  }

  /**
   * Helper: Get current active users (logged in within last 15 minutes)
   */
  private function getCurrentActiveUsers(): int
  {
    return User::where('last_active_at', '>=', now()->subMinutes(15))->count();
  }

  /**
   * Helper: Get peak users in last X hours
   */
  private function getPeakUsers(int $hours): int
  {
    // This would typically come from a time-series log
    // For now, return active users count
    return User::where('last_active_at', '>=', now()->subHours($hours))->count();
  }

  /**
   * Helper: Get slow queries count
   */
  private function getSlowQueriesCount(): int
  {
    // This would come from slow query log
    // Placeholder implementation
    return 0;
  }

  /**
   * Helper: Get most frequent queries
   */
  private function getMostFrequentQueries(): array
  {
    // This would come from query log
    return [];
  }

  /**
   * Stability Metrics
   */
  public function getStabilityMetrics(): array
  {
    return [
      'errors' => [
        'count_24h' => $this->getErrorCount(24),
        'count_7d' => $this->getErrorCount(168),
        'critical_24h' => $this->getCriticalErrorCount(24),
      ],

      'failed_jobs' => [
        'total' => DB::table('failed_jobs')->count(),
        'oldest_date' => DB::table('failed_jobs')->min('failed_at'),
        'by_type' => DB::table('failed_jobs')
          ->select(DB::raw('JSON_EXTRACT(payload, "$.displayName") as job_type'), DB::raw('count(*) as count'))
          ->groupBy('job_type')
          ->orderByDesc('count')
          ->limit(5)
          ->get(),
      ],

      'sessions' => $this->getSessionMetrics(),
    ];
  }

  /**
   * Helper: Get error count from logs
   */
  private function getErrorCount(int $hours): int
  {
    // This would parse Laravel logs
    // Placeholder for now
    return 0;
  }

  /**
   * Helper: Get critical error count
   */
  private function getCriticalErrorCount(int $hours): int
  {
    // Parse logs for critical/emergency level errors
    return 0;
  }

  /**
   * Helper: Get session metrics safely (sessions table may not exist)
   */
  private function getSessionMetrics(): array
  {
    try {
      // Only query if using database session driver
      if (config('session.driver') !== 'database') {
        return [
          'active_count' => 0,
          'total_count' => 0,
          'note' => 'Not using database sessions',
        ];
      }

      return [
        'active_count' => DB::table('sessions')->where('last_activity', '>=', now()->subMinutes(15)->timestamp)->count(),
        'total_count' => DB::table('sessions')->count(),
      ];
    } catch (\Exception $e) {
      return [
        'active_count' => 0,
        'total_count' => 0,
        'note' => 'Sessions table not available',
      ];
    }
  }

  /**
   * Availability Metrics
   */
  public function getAvailabilityMetrics(): array
  {
    return [
      'uptime_percentage' => $this->calculateUptime(24), // last 24 hours
      'health_score' => $this->calculateHealthScore(),
    ];
  }

  /**
   * Helper: Calculate system uptime
   */
  private function calculateUptime(int $hours): float
  {
    // This would track downtime events
    return 99.9;
  }

  /**
   * Helper: Calculate overall health score
   */
  private function calculateHealthScore(): float
  {
    $metrics = [
      'uptime' => $this->calculateUptime(24),
      'error_rate' => 100 - min(($this->getErrorCount(24) / 100), 100),
      'failed_jobs' => 100 - min((DB::table('failed_jobs')->count() / 10), 100),
    ];

    return round(array_sum($metrics) / count($metrics), 1);
  }
}
