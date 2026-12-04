<?php

namespace App\Http\Controllers\monitoring;

use App\Http\Controllers\Controller;
use App\Services\monitoring\FinancialMonitoringService;
use App\Services\monitoring\SystemHealthService;
use App\Services\monitoring\UsageAnalyticsService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class CommandCenterController extends Controller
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
   * Display the Command Center
   */
  public function index()
  {
    $metrics = $this->getCommandCenterMetrics();
    $logChannels = $this->getLogChannels();

    return view('content.monitoring.command_center', compact('metrics', 'logChannels'));
  }

  /**
   * Get command center metrics
   */
  private function getCommandCenterMetrics(): array
  {
    return Cache::remember('command_center.metrics', 60, function () {
      return [
        'overview' => $this->getOverviewMetrics(),
        'health' => $this->getHealthMetrics(),
        'activity' => $this->getRecentActivity(),
        'alerts' => $this->getActiveAlerts(),
        'trends' => $this->getTrendData(),
      ];
    });
  }

  /**
   * Overview metrics
   */
  private function getOverviewMetrics(): array
  {
    try {
      $currentTerm = DB::table('terms')->where('is_current', 1)->first();

      return [
        'schools' => [
          'total' => DB::table('schools')->where('is_active', 1)->count(),
          'active_today' => DB::table('schools')
            ->whereExists(function ($query) {
              $query->select(DB::raw(1))
                ->from('users')
                ->whereColumn('users.school_id', 'schools.id')
                ->whereDate('users.last_active_at', today());
            })
            ->count(),
        ],
        'students' => [
          'total' => DB::table('students')->where('deactivated', 0)->where('alumni', 0)->count(),
          'new_this_week' => DB::table('students')
            ->where('created_at', '>=', now()->startOfWeek())
            ->count(),
        ],
        'users' => [
          'online_now' => DB::table('users')
            ->where('last_active_at', '>=', now()->subMinutes(5))
            ->count(),
          'active_today' => DB::table('users')
            ->whereDate('last_active_at', today())
            ->count(),
        ],
        'revenue' => [
          'today' => $currentTerm
            ? (float)DB::table('fees')->where('term_id', $currentTerm->id)->whereDate('payment_date', today())->sum('amount_paid')
            : 0,
          'this_term' => $currentTerm
            ? (float)DB::table('fees')->where('term_id', $currentTerm->id)->sum('amount_paid')
            : 0,
          'outstanding' => (float)DB::table('fees')->sum('amount_due'),
        ],
        'jobs' => [
          'pending' => DB::table('jobs')->count(),
          'failed' => DB::table('failed_jobs')->count(),
        ],
        'database' => [
          'connections' => $this->getActiveConnections(),
          'size_mb' => $this->getDatabaseSize(),
        ],
      ];
    } catch (Exception $e) {
      Log::error('Overview metrics error: ' . $e->getMessage());
      return [
        'schools' => ['total' => 0, 'active_today' => 0],
        'students' => ['total' => 0, 'new_this_week' => 0],
        'users' => ['online_now' => 0, 'active_today' => 0],
        'revenue' => ['today' => 0, 'this_term' => 0, 'outstanding' => 0],
        'jobs' => ['pending' => 0, 'failed' => 0],
        'database' => ['connections' => 0, 'size_mb' => 0],
      ];
    }
  }

  private function getActiveConnections(): int
  {
    try {
      $result = DB::select("SHOW STATUS LIKE 'Threads_connected'");
      return (int)($result[0]->Value ?? 0);
    } catch (Exception $e) {
      return 0;
    }
  }

  private function getDatabaseSize(): float
  {
    try {
      $database = config('database.connections.mysql.database');
      $result = DB::select("
                SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                FROM information_schema.TABLES
                WHERE table_schema = ?
            ", [$database]);

      return (float)($result[0]->size_mb ?? 0);
    } catch (Exception $e) {
      return 0;
    }
  }

  /**
   * Health metrics
   */
  private function getHealthMetrics(): array
  {
    try {
      $failedJobs = DB::table('failed_jobs')->count();
      $pendingJobs = DB::table('jobs')->count();

      // Calculate health score
      $score = 100;
      $score -= min($failedJobs * 5, 30);
      $score -= min($pendingJobs > 100 ? 20 : 0, 20);

      $status = match (true) {
        $score >= 90 => 'healthy',
        $score >= 70 => 'warning',
        default => 'critical',
      };

      return [
        'score' => max(0, $score),
        'status' => $status,
        'uptime' => '99.9%',
        'response_time' => $this->getAverageResponseTime(),
        'memory_usage' => $this->getMemoryUsage(),
        'cpu_load' => $this->getCpuLoad(),
        'disk_usage' => $this->getDiskUsage(),
      ];
    } catch (Exception $e) {
      return [
        'score' => 100,
        'status' => 'healthy',
        'uptime' => '99.9%',
        'response_time' => '< 200ms',
        'memory_usage' => ['current' => '0 MB', 'peak' => '0 MB', 'percentage' => 0],
        'cpu_load' => ['1min' => 0, '5min' => 0, '15min' => 0],
        'disk_usage' => ['total' => '0 GB', 'used' => '0 GB', 'free' => '0 GB', 'percentage' => 0],
      ];
    }
  }

  private function getAverageResponseTime(): string
  {
    return '< 200ms';
  }

  private function getMemoryUsage(): array
  {
    $memoryUsed = memory_get_usage(true);
    $memoryPeak = memory_get_peak_usage(true);

    return [
      'current' => $this->formatBytes($memoryUsed),
      'peak' => $this->formatBytes($memoryPeak),
      'percentage' => $memoryPeak > 0 ? round(($memoryUsed / $memoryPeak) * 100, 1) : 0,
    ];
  }

  private function formatBytes(int $bytes, int $precision = 2): string
  {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);

    return round($bytes, $precision) . ' ' . $units[$pow];
  }

  private function getCpuLoad(): array
  {
    if (function_exists('sys_getloadavg')) {
      $load = sys_getloadavg();
      return [
        '1min' => round($load[0], 2),
        '5min' => round($load[1], 2),
        '15min' => round($load[2], 2),
      ];
    }

    return ['1min' => 0, '5min' => 0, '15min' => 0];
  }

  private function getDiskUsage(): array
  {
    try {
      $path = base_path();
      $total = disk_total_space($path);
      $free = disk_free_space($path);
      $used = $total - $free;

      return [
        'total' => $this->formatBytes($total),
        'used' => $this->formatBytes($used),
        'free' => $this->formatBytes($free),
        'percentage' => $total > 0 ? round(($used / $total) * 100, 1) : 0,
      ];
    } catch (Exception $e) {
      return [
        'total' => '0 GB',
        'used' => '0 GB',
        'free' => '0 GB',
        'percentage' => 0,
      ];
    }
  }

  /**
   * Recent activity feed
   */
  private function getRecentActivity(): array
  {
    $activities = [];

    try {
      // Recent logins
      $recentLogins = DB::table('users')
        ->whereNotNull('last_active_at')
        ->where('last_active_at', '>=', now()->subHours(2))
        ->orderByDesc('last_active_at')
        ->limit(5)
        ->get(['name', 'email', 'role', 'last_active_at']);

      foreach ($recentLogins as $login) {
        $activities[] = [
          'type' => 'login',
          'icon' => 'user',
          'message' => "{$login->name} ({$login->role}) was active",
          'timestamp' => $login->last_active_at,
          'color' => 'blue',
        ];
      }

      // Recent payments
      $recentPayments = DB::table('fees')
        ->join('students', 'fees.student_id', '=', 'students.id')
        ->join('schools', 'fees.school_id', '=', 'schools.id')
        ->whereDate('fees.payment_date', today())
        ->where('fees.amount_paid', '>', 0)
        ->orderByDesc('fees.updated_at')
        ->limit(5)
        ->get(['students.name as student_name', 'schools.name as school_name', 'fees.amount_paid', 'fees.updated_at']);

      foreach ($recentPayments as $payment) {
        $activities[] = [
          'type' => 'payment',
          'icon' => 'credit-card',
          'message' => "UGX " . number_format($payment->amount_paid) . " paid by {$payment->student_name}",
          'meta' => $payment->school_name,
          'timestamp' => $payment->updated_at,
          'color' => 'green',
        ];
      }

      // Recent failed jobs
      $recentFailures = DB::table('failed_jobs')
        ->orderByDesc('failed_at')
        ->limit(3)
        ->get(['payload', 'exception', 'failed_at']);

      foreach ($recentFailures as $failure) {
        $payload = json_decode($failure->payload, true);
        $jobName = $payload['displayName'] ?? 'Unknown Job';

        $activities[] = [
          'type' => 'error',
          'icon' => 'alert-triangle',
          'message' => "Job failed: " . class_basename($jobName),
          'timestamp' => $failure->failed_at,
          'color' => 'red',
        ];
      }

      // Sort by timestamp
      usort($activities, fn($a, $b) => strtotime($b['timestamp'] ?? 'now') - strtotime($a['timestamp'] ?? 'now'));

      return array_slice($activities, 0, 10);
    } catch (Exception $e) {
      Log::error('Recent activity error: ' . $e->getMessage());
      return [];
    }
  }

  /**
   * Active alerts
   */
  private function getActiveAlerts(): array
  {
    $alerts = [];

    try {
      // Failed jobs alert
      $failedJobs = DB::table('failed_jobs')->count();
      if ($failedJobs > 0) {
        $alerts[] = [
          'severity' => $failedJobs > 10 ? 'critical' : 'warning',
          'title' => "{$failedJobs} Failed Jobs",
          'message' => 'Background jobs have failed and need attention',
          'action' => 'View failed jobs',
          'action_url' => '#failed-jobs',
        ];
      }

      // Inactive schools alert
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
          'severity' => 'warning',
          'title' => "{$inactiveSchools} Inactive Schools",
          'message' => 'Schools with no activity in 7+ days',
          'action' => 'View schools',
          'action_url' => '#inactive-schools',
        ];
      }

      // High outstanding balance alert
      $highOutstanding = DB::table('fees')->sum('amount_due');
      $totalExpected = DB::table('fees')->sum('expected_amount');
      if ($totalExpected > 0 && ($highOutstanding / $totalExpected) > 0.5) {
        $alerts[] = [
          'severity' => 'info',
          'title' => 'High Outstanding Balance',
          'message' => 'Over 50% of expected fees are outstanding',
          'action' => 'View report',
          'action_url' => '#financial',
        ];
      }
    } catch (Exception $e) {
      Log::error('Active alerts error: ' . $e->getMessage());
    }

    return $alerts;
  }

  /**
   * Trend data for sparklines
   */
  private function getTrendData(): array
  {
    try {
      // Revenue trend (last 7 days)
      $revenueTrend = [];
      for ($i = 6; $i >= 0; $i--) {
        $date = now()->subDays($i)->toDateString();
        $revenueTrend[] = [
          'date' => $date,
          'value' => (float)DB::table('fees')
            ->whereDate('payment_date', $date)
            ->sum('amount_paid'),
        ];
      }

      // Users active trend (last 7 days)
      $usersTrend = [];
      for ($i = 6; $i >= 0; $i--) {
        $date = now()->subDays($i);
        $usersTrend[] = [
          'date' => $date->toDateString(),
          'value' => DB::table('users')
            ->whereDate('last_active_at', $date)
            ->count(),
        ];
      }

      // New students trend (last 7 days)
      $studentsTrend = [];
      for ($i = 6; $i >= 0; $i--) {
        $date = now()->subDays($i);
        $studentsTrend[] = [
          'date' => $date->toDateString(),
          'value' => DB::table('students')
            ->whereDate('created_at', $date)
            ->count(),
        ];
      }

      return [
        'revenue' => $revenueTrend,
        'users' => $usersTrend,
        'students' => $studentsTrend,
      ];
    } catch (Exception $e) {
      return [
        'revenue' => [],
        'users' => [],
        'students' => [],
      ];
    }
  }

  /**
   * Get log channels from configuration
   */
  private function getLogChannels(): array
  {
    $channels = [];

    $channelMap = [
      'daily' => ['name' => 'Application', 'icon' => 'terminal', 'pattern' => 'school_fees-*.log'],
      'fees_refresh' => ['name' => 'Fees Refresh', 'icon' => 'refresh-cw', 'pattern' => 'fees-refresh-data-*.log'],
      'scheduler' => ['name' => 'Scheduler', 'icon' => 'clock', 'pattern' => 'scheduler-*.log'],
      'worker' => ['name' => 'Queue Worker', 'icon' => 'activity', 'pattern' => 'worker-*.log'],
      'term_update' => ['name' => 'Term Updates', 'icon' => 'calendar', 'pattern' => 'term-update-chain-*.log'],
    ];

    foreach ($channelMap as $key => $info) {
      $files = File::glob(storage_path('logs/' . $info['pattern']));
      $channels[] = [
        'id' => $key,
        'name' => $info['name'],
        'icon' => $info['icon'],
        'pattern' => $info['pattern'],
        'file_count' => count($files),
        'latest_size' => count($files) > 0 ? File::size(end($files)) : 0,
      ];
    }

    // Add Laravel log
    if (File::exists(storage_path('logs/laravel.log'))) {
      $channels[] = [
        'id' => 'laravel',
        'name' => 'Laravel',
        'icon' => 'code',
        'pattern' => 'laravel.log',
        'file_count' => 1,
        'latest_size' => File::size(storage_path('logs/laravel.log')),
      ];
    }

    return $channels;
  }

  /**
   * Get all metrics for command center (AJAX)
   */
  public function metrics(): JsonResponse
  {
    try {
      return response()->json([
        'success' => true,
        'data' => $this->getCommandCenterMetrics(),
        'timestamp' => now()->toISOString(),
      ]);
    } catch (Exception $e) {
      Log::error('Command Center metrics error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Get log files for a channel (AJAX)
   */
  public function logFiles(Request $request): JsonResponse
  {
    try {
      $channel = $request->input('channel', 'daily');

      $patterns = [
        'daily' => 'school_fees-*.log',
        'fees_refresh' => 'fees-refresh-data-*.log',
        'scheduler' => 'scheduler-*.log',
        'worker' => 'worker-*.log',
        'term_update' => 'term-update-chain-*.log',
        'laravel' => 'laravel.log',
      ];

      $pattern = $patterns[$channel] ?? '*.log';
      $files = File::glob(storage_path('logs/' . $pattern));

      $fileList = collect($files)->map(function ($file) {
        return [
          'filename' => basename($file),
          'path' => $file,
          'size' => File::size($file),
          'size_formatted' => $this->formatBytes(File::size($file)),
          'modified' => File::lastModified($file),
          'modified_formatted' => date('Y-m-d H:i:s', File::lastModified($file)),
        ];
      })->sortByDesc('modified')->values()->toArray();

      return response()->json([
        'success' => true,
        'files' => $fileList,
      ]);
    } catch (Exception $e) {
      Log::error('Log files error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
        'files' => [],
      ]);
    }
  }

  /**
   * Get parsed log entries (AJAX)
   */
  public function logEntries(Request $request): JsonResponse
  {
    try {
      $filename = $request->input('file');
      $level = $request->input('level', 'all');
      $search = $request->input('search', '');
      $limit = (int)$request->input('limit', 100);
      $offset = (int)$request->input('offset', 0);

      if (!$filename) {
        return response()->json([
          'success' => false,
          'error' => 'No file specified',
          'entries' => [],
          'total' => 0,
          'has_more' => false,
        ]);
      }

      // Security: Only allow accessing files in logs directory
      $logPath = storage_path('logs/' . basename($filename));

      if (!File::exists($logPath)) {
        return response()->json([
          'success' => false,
          'error' => 'Log file not found',
          'entries' => [],
          'total' => 0,
          'has_more' => false,
        ]);
      }

      $entries = $this->parseLogFile($logPath, $level, $search, $limit, $offset);

      return response()->json([
        'success' => true,
        'entries' => $entries['entries'],
        'total' => $entries['total'],
        'has_more' => $entries['has_more'],
      ]);
    } catch (Exception $e) {
      Log::error('Log entries error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
        'entries' => [],
        'total' => 0,
        'has_more' => false,
      ]);
    }
  }

  // Helper methods

  /**
   * Parse Laravel log file into structured entries
   */
  private function parseLogFile(string $path, string $level, string $search, int $limit, int $offset): array
  {
    $content = File::get($path);
    $entries = [];

    // Laravel log pattern: [YYYY-MM-DD HH:MM:SS] environment.LEVEL: message
    $pattern = '/\[(\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}:\d{2})\]\s+(\w+)\.(\w+):\s+(.*?)(?=\[\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}:\d{2}\]|$)/s';

    preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);

    foreach ($matches as $match) {
      $entryLevel = strtolower($match[3]);
      $message = trim($match[4]);

      // Apply level filter
      if ($level !== 'all' && $entryLevel !== strtolower($level)) {
        continue;
      }

      // Apply search filter
      if ($search && stripos($message, $search) === false) {
        continue;
      }

      // Extract stack trace if present
      $stackTrace = null;
      $mainMessage = $message;

      if (preg_match('/^(.*?)((?:#\d+|Stack trace:).*)/s', $message, $parts)) {
        $mainMessage = trim($parts[1]);
        $stackTrace = trim($parts[2]);
      }

      // Parse context JSON if present
      $context = null;
      if (preg_match('/^(.*?)\s*(\{.*\}|\[.*\])\s*$/s', $mainMessage, $jsonParts)) {
        $mainMessage = trim($jsonParts[1]);
        $jsonStr = $jsonParts[2];
        $decoded = json_decode($jsonStr, true);
        if (json_last_error() === JSON_ERROR_NONE) {
          $context = $decoded;
        }
      }

      $entries[] = [
        'timestamp' => $match[1],
        'environment' => $match[2],
        'level' => $entryLevel,
        'message' => $mainMessage,
        'context' => $context,
        'stack_trace' => $stackTrace,
        'level_class' => $this->getLevelClass($entryLevel),
      ];
    }

    // Reverse to show newest first
    $entries = array_reverse($entries);
    $total = count($entries);

    // Apply pagination
    $paginatedEntries = array_slice($entries, $offset, $limit);

    return [
      'entries' => $paginatedEntries,
      'total' => $total,
      'has_more' => ($offset + $limit) < $total,
    ];
  }

  /**
   * Get CSS class for log level
   */
  private function getLevelClass(string $level): string
  {
    return match (strtolower($level)) {
      'emergency', 'alert', 'critical' => 'critical',
      'error' => 'error',
      'warning' => 'warning',
      'notice' => 'notice',
      'info' => 'info',
      'debug' => 'debug',
      default => 'default',
    };
  }

  /**
   * Get failed jobs (AJAX)
   */
  public function failedJobs(Request $request): JsonResponse
  {
    try {
      $limit = (int)$request->input('limit', 20);
      $offset = (int)$request->input('offset', 0);

      $total = DB::table('failed_jobs')->count();

      $jobs = DB::table('failed_jobs')
        ->orderByDesc('failed_at')
        ->offset($offset)
        ->limit($limit)
        ->get();

      $jobs = $jobs->map(function ($job) {
        $payload = json_decode($job->payload, true) ?? [];

        // Extract exception class and message
        $exceptionLines = explode("\n", $job->exception ?? '');
        $exceptionClass = '';
        $exceptionMessage = '';

        if (!empty($exceptionLines[0]) && preg_match('/^([A-Za-z\\\\]+Exception):?\s*(.*)$/', $exceptionLines[0], $matches)) {
          $exceptionClass = $matches[1];
          $exceptionMessage = $matches[2] ?? '';
        }

        return [
          'id' => $job->id,
          'uuid' => $job->uuid,
          'job_name' => $payload['displayName'] ?? 'Unknown',
          'queue' => $job->queue,
          'connection' => $job->connection,
          'failed_at' => $job->failed_at,
          'exception_class' => $exceptionClass,
          'exception_message' => $exceptionMessage,
          'exception_full' => $job->exception,
          'payload' => $payload,
        ];
      })->toArray();

      return response()->json([
        'success' => true,
        'jobs' => $jobs,
        'total' => $total,
        'has_more' => ($offset + $limit) < $total,
      ]);
    } catch (Exception $e) {
      Log::error('Failed jobs error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
        'jobs' => [],
        'total' => 0,
        'has_more' => false,
      ]);
    }
  }

  /**
   * Retry a failed job (AJAX)
   */
  public function retryJob(Request $request): JsonResponse
  {
    $uuid = $request->input('uuid');

    try {
      Artisan::call('queue:retry', ['id' => [$uuid]]);

      return response()->json([
        'success' => true,
        'message' => 'Job queued for retry',
      ]);
    } catch (Exception $e) {
      Log::error('Retry job error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Delete a failed job (AJAX)
   */
  public function deleteJob(Request $request): JsonResponse
  {
    $uuid = $request->input('uuid');

    try {
      DB::table('failed_jobs')->where('uuid', $uuid)->delete();

      return response()->json([
        'success' => true,
        'message' => 'Job deleted',
      ]);
    } catch (Exception $e) {
      Log::error('Delete job error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Get detailed analytics (AJAX)
   */
  public function detailedAnalytics(Request $request): JsonResponse
  {
    $type = $request->input('type', 'system');

    try {
      $data = match ($type) {
        'system' => $this->systemHealth->getAllMetrics(),
        'usage' => $this->usageAnalytics->getAllMetrics(),
        'financial' => $this->financialMonitoring->getAllMetrics(),
        default => [],
      };

      return response()->json([
        'success' => true,
        'data' => $data,
        'timestamp' => now()->toISOString(),
      ]);
    } catch (Exception $e) {
      Log::error('Detailed analytics error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
        'data' => [],
      ]);
    }
  }

  /**
   * Clear cache (AJAX)
   */
  public function clearCache(): JsonResponse
  {
    try {
      Cache::forget('command_center.metrics');
      Cache::forget('monitoring.system_health');
      Cache::forget('monitoring.usage_analytics');
      Cache::forget('monitoring.financial');

      return response()->json([
        'success' => true,
        'message' => 'Cache cleared successfully',
      ]);
    } catch (Exception $e) {
      Log::error('Clear cache error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'error' => $e->getMessage(),
      ], 500);
    }
  }
}
