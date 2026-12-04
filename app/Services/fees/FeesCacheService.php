<?php

namespace App\Services\fees;

use App\Models\Classes;
use App\Models\Term;
use Carbon\Carbon;
use DB;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FeesCacheService
{
  private const CACHE_TTL_SHORT = 300;   // 5 minutes
  private const CACHE_TTL_MEDIUM = 1800; // 30 minutes
  private const CACHE_TTL_LONG = 3600;   // 1 hour
  private const LEVEL_TO_ACTUAL_NAME = [
    'Baby' => 1, 'Middle' => 2, 'Top' => 3, 'P1' => 4, 'P2' => 5,
    'P3' => 6, 'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10,
    'S1' => 11, 'S2' => 12, 'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16,
    'First Year' => 17, 'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20,
  ];

  private array $cachePatterns = [
    'transaction' => [
      'current_term_{school_id}',
      'adjustment_options_{school_id}',
      'classes_dropdown_{school_id}',
      'student_fees_{student_id}',
      'student_statements_{student_id}',
      'fees_totals_{school_id}_{term_id}',
    ],
    'structural' => [
      'classes_dropdown_{school_id}',
      'fee_structures_{school_id}_{term_id}',
    ],
    'reporting' => [
      'fees_dashboard_stats_{school_id}_{term_id}',
      'payment_summary_{school_id}_{term_id}_{date}',
    ]
  ];

  public function clearTransactionRelatedCaches(int $schoolId, ?int $studentId = null, string $triggerType = 'transaction'): void
  {
    $clearedKeys = [];

    // Clear transaction-related caches
    foreach ($this->cachePatterns['transaction'] as $pattern) {
      $keys = $this->expandCachePattern($pattern, [
        'school_id' => $schoolId,
        'student_id' => $studentId
      ]);

      foreach ($keys as $key) {
        if (Cache::forget($key)) {
          $clearedKeys[] = $key;
        }
      }
    }

    // Clear reporting caches if significant transaction
    if (in_array($triggerType, ['payment', 'adjustment', 'scheduled_refresh'])) {
      $reportingKeys = $this->expandCachePattern('fees_dashboard_stats_{school_id}_{term_id}', [
        'school_id' => $schoolId,
        'term_id' => '*'  // Clear for all terms of this school
      ]);

      foreach ($reportingKeys as $key) {
        if (Cache::forget($key)) {
          $clearedKeys[] = $key;
        }
      }
    }

    // Log cache clearing for debugging
    if (!empty($clearedKeys)) {
      Log::debug('Fees-related caches cleared', [
        'trigger_type' => $triggerType,
        'school_id' => $schoolId,
        'student_id' => $studentId,
        'cleared_keys' => $clearedKeys,
        'count' => count($clearedKeys)
      ]);
    }

    // Update cache clearing metrics
    $this->updateCacheMetrics($triggerType, count($clearedKeys));
  }

  private function expandCachePattern(string $pattern, array $replacements): array
  {
    $keys = [];

    // Handle wildcard patterns
    if (str_contains($pattern, '*')) {
      // This is a simplified version - in production you might want
      // to use Redis SCAN or maintain a cache key registry
      $basePattern = str_replace(['{school_id}', '{student_id}', '{term_id}'],
        [$replacements['school_id'] ?? '*',
          $replacements['student_id'] ?? '*',
          '*'], $pattern);
      $keys[] = $basePattern;
    } else {
      // Direct replacement
      $key = $pattern;
      foreach ($replacements as $placeholder => $value) {
        if ($value !== null) {
          $key = str_replace("{{$placeholder}}", $value, $key);
        }
      }

      // Only add if no placeholders remain
      if (!str_contains($key, '{')) {
        $keys[] = $key;
      }
    }

    return $keys;
  }

  private function updateCacheMetrics(string $triggerType, int $clearedCount): void
  {
    $today = Carbon::now()->toDateString();
    $metricsKey = "cache_clearing_metrics_{$today}";

    $metrics = Cache::get($metricsKey, []);

    if (!isset($metrics[$triggerType])) {
      $metrics[$triggerType] = ['count' => 0, 'keys_cleared' => 0];
    }

    $metrics[$triggerType]['count']++;
    $metrics[$triggerType]['keys_cleared'] += $clearedCount;

    Cache::put($metricsKey, $metrics, 86400); // Store for 24 hours
  }

  public function warmupCriticalCaches(int $schoolId, ?int $termId = null): void
  {
    $startTime = microtime(true);

    // Warm up frequently accessed caches
    $currentTerm = Cache::remember("current_term_{$schoolId}", self::CACHE_TTL_MEDIUM, function () use ($schoolId) {
      return Term::where('school_id', $schoolId)
        ->where('is_current', 1)
        ->first();
    });

    if ($currentTerm) {
      // Pre-load classes dropdown
      Cache::remember("classes_dropdown_{$schoolId}", self::CACHE_TTL_LONG, function () use ($schoolId) {
        return $this->loadClassesDropdownData($schoolId);
      });

      // Pre-load adjustment options
      Cache::remember("adjustment_options_{$schoolId}", self::CACHE_TTL_MEDIUM, function () use ($schoolId) {
        return $this->loadAdjustmentOptions($schoolId);
      });
    }

    $duration = round(microtime(true) - $startTime, 3);

    Log::info('Critical caches warmed up', [
      'school_id' => $schoolId,
      'term_id' => $termId,
      'duration_seconds' => $duration
    ]);
  }

  private function loadClassesDropdownData(int $schoolId): array
  {
    return Cache::remember("classes_dropdown_{$schoolId}", 1800, function () use ($schoolId) {
      $classNames = Classes::where('school_id', $schoolId)
        ->select('name')
        ->distinct()
        ->get();

      $classLevels = Classes::where('school_id', $schoolId)
        ->select('level')
        ->distinct()
        ->get()
        ->map(function ($class) {
          $class->level_name = array_search($class->level, self::LEVEL_TO_ACTUAL_NAME, true) ?? $class->level;
          return $class;
        });

      $allClasses = Classes::where('school_id', $schoolId)
        ->select('id', 'name', 'level')
        ->orderBy('level')
        ->orderBy('name')
        ->get();

      return [
        'classNames' => $classNames,
        'classLevels' => $classLevels,
        'allClasses' => $allClasses,
      ];
    });
  }

  private function loadAdjustmentOptions(int $schoolId): array
  {
    return Cache::remember("adjustment_options_{$schoolId}", 1800, function () use ($schoolId) {
      $increaseFees = \Illuminate\Support\Facades\DB::table('fee_adjustments')
        ->where('adjustment_type', 'increment')
        ->where('school_id', $schoolId)
        ->select('id', 'fee_name', 'amount')
        ->get()
        ->mapWithKeys(function ($item) {
          return [$item->id => [
            'name' => $item->fee_name,
            'amount' => $item->amount
          ]];
        });

      $decreaseFees = DB::table('fee_adjustments')
        ->where('adjustment_type', 'decrement')
        ->where('school_id', $schoolId)
        ->select('id', 'fee_name', 'amount')
        ->get()
        ->mapWithKeys(function ($item) {
          return [$item->id => [
            'name' => $item->fee_name,
            'amount' => $item->amount
          ]];
        });

      return [
        'increaseFees' => $increaseFees,
        'decreaseFees' => $decreaseFees,
      ];
    });
  }

  /**
   * Handle batch operations more efficiently
   */
  public function handleBatchOperation(int $schoolId, array $affectedStudentIds = []): void
  {
    // Clear student-specific caches
    foreach ($affectedStudentIds as $studentId) {
      Cache::forget("student_fees_{$studentId}");
      Cache::forget("student_statements_{$studentId}");
      Cache::forget("term_fees_{$studentId}");
      Cache::forget("fees_calculation_{$studentId}");
    }

    // Refresh all fees index data
    $this->refreshFeesIndexCache($schoolId);

    Log::info('Cleared caches after batch operation', [
      'school_id' => $schoolId,
      'affected_students_count' => count($affectedStudentIds)
    ]);
  }

  /**
   * Refresh the fees index view data in cache
   */
  public function refreshFeesIndexCache(int $schoolId): void
  {
    $indexCacheKeys = [
      "current_term_{$schoolId}",
      "adjustment_options_{$schoolId}",
      "classes_dropdown_{$schoolId}",
      "fees_index_totals_{$schoolId}",
      "students_fees_data_{$schoolId}",
      "fees_summary_{$schoolId}",
      "fees_statistics_{$schoolId}"
    ];

    foreach ($indexCacheKeys as $key) {
      Cache::forget($key);
    }

    // Clear pagination and filter caches
    $this->clearPaginatedAndFilteredCaches($schoolId);

    Log::info('Refreshed fees index caches', [
      'school_id' => $schoolId,
      'cleared_keys' => $indexCacheKeys
    ]);
  }

  /**
   * Clear paginated and filtered cache variations without Redis dependency
   */
  private function clearPaginatedAndFilteredCaches(int $schoolId): void
  {
    // Define base cache patterns that could have variations
    $basePatterns = [
      "fees_filtered_data_{$schoolId}",
      "fees_pagination_{$schoolId}",
      "students_list_{$schoolId}",
      "fees_totals_{$schoolId}",
    ];

    // Common variations for pagination, filters, and sorting
    $variations = [
      // Pagination variations
      '_page_1', '_page_2', '_page_3', '_page_4', '_page_5',
      '_per_page_10', '_per_page_25', '_per_page_50', '_per_page_100', '_per_page_all',

      // Filter variations
      '_search_', '_filter_', '_status_paid', '_status_partial', '_status_unpaid',
      '_class_', '_level_', '_term_',

      // Sort variations
      '_sort_name_asc', '_sort_name_desc',
      '_sort_amount_asc', '_sort_amount_desc',
      '_sort_class_asc', '_sort_class_desc',
      '_sort_balance_asc', '_sort_balance_desc',
    ];

    foreach ($basePatterns as $pattern) {
      // Clear the base pattern
      Cache::forget($pattern);

      // Clear common variations
      foreach ($variations as $variation) {
        Cache::forget($pattern . $variation);
      }
    }

    // Also try to clear from database cache table if using database driver
    $this->clearDatabaseCacheEntries($schoolId);
  }

  /**
   * Clear database cache entries for fees-related data
   */
  private function clearDatabaseCacheEntries(int $schoolId): void
  {
    try {
      $cacheDriver = config('cache.default');

      if ($cacheDriver === 'database') {
        $cacheTable = config('cache.stores.database.table', 'cache');

        // Patterns to clear from database cache
        $patterns = [
          "fees_%_{$schoolId}%",
          "student_fees_%",
          "classes_dropdown_{$schoolId}%",
          "adjustment_options_{$schoolId}%",
          "current_term_{$schoolId}%",
        ];

        foreach ($patterns as $pattern) {
          DB::table($cacheTable)
            ->where('key', 'like', $pattern)
            ->delete();
        }

        Log::debug('Cleared database cache entries', [
          'school_id' => $schoolId,
          'patterns' => $patterns
        ]);
      }
    } catch (Exception $e) {
      // Don't fail if cache clearing fails, just log it
      Log::debug('Could not clear database cache entries', [
        'school_id' => $schoolId,
        'error' => $e->getMessage()
      ]);
    }
  }

  /**
   * Clear dashboard financial comparison caches for a school.
   */
  public function clearFeeComparisonCache(int $schoolId): void
  {
    $key = "fees_cmp_ver_{$schoolId}";
    $current = (int)(Cache::get($key) ?? 1);
    $next = $current + 1;
    Cache::forever($key, $next);

    Log::info('Invalidated fee comparison cache via version bump', [
      'school_id' => $schoolId,
      'from' => $current,
      'to' => $next
    ]);
  }

  /**
   * Force clear all fees-related caches for a school (nuclear option)
   * This is called automatically after significant operations like term transitions
   */
  public function clearAllFeesRelatedCaches(int $schoolId): void
  {
    // Clear individual student caches efficiently
    try {
      $studentIds = DB::table('students')
        ->where('school_id', $schoolId)
        ->where('deactivated', 0)
        ->pluck('id');

      foreach ($studentIds as $studentId) {
        Cache::forget("student_fees_{$studentId}");
        Cache::forget("student_statements_{$studentId}");
        Cache::forget("term_fees_{$studentId}");
        Cache::forget("fees_calculation_{$studentId}");
      }

    } catch (Exception $e) {
      Log::warning('Could not clear individual student caches', [
        'school_id' => $schoolId,
        'error' => $e->getMessage()
      ]);
    }

    // Clear all school-level caches
    $schoolCaches = [
      "current_term_{$schoolId}",
      "adjustment_options_{$schoolId}",
      "classes_dropdown_{$schoolId}",
      "students_fees_data_{$schoolId}",
      "fees_summary_{$schoolId}",
      "fees_index_totals_{$schoolId}",
      "fees_statistics_{$schoolId}",
      "term_management_{$schoolId}",
      "active_terms_{$schoolId}",
      "fees_cmp_ver_{$schoolId}",
      "fees_structure_data_{$schoolId}"
    ];

    foreach ($schoolCaches as $key) {
      Cache::forget($key);
    }

    // Clear pagination and filter caches
    $this->clearPaginatedAndFilteredCaches($schoolId);

    Log::info('Cleared ALL fees-related caches for school', [
      'school_id' => $schoolId,
      'cleared_school_caches' => count($schoolCaches)
    ]);
  }

  public function getCacheMetrics(): array
  {
    $today = Carbon::now()->toDateString();
    $metricsKey = "cache_clearing_metrics_{$today}";

    return Cache::get($metricsKey, []);
  }
}
