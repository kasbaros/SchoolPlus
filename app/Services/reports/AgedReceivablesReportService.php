<?php

namespace App\Services\reports;

use App\Models\StudentStatement;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AgedReceivablesReportService
{
  /**
   * Age buckets configuration (in days)
   */
  protected array $ageBuckets = [
    'current' => ['min' => 0, 'max' => 30, 'label' => 'Current (0-30 days)'],
    '31_60' => ['min' => 31, 'max' => 60, 'label' => '31-60 days'],
    '61_90' => ['min' => 61, 'max' => 90, 'label' => '61-90 days'],
    '91_120' => ['min' => 91, 'max' => 120, 'label' => '91-120 days'],
    'over_120' => ['min' => 121, 'max' => 99999, 'label' => 'Over 120 days'],
  ];

  /**
   * Get dashboard widget data
   */
  public function getDashboardSummary(): array
  {
    $schoolId = auth()->user()->school_id;
    $cacheKey = "aged_receivables_dashboard_{$schoolId}";

    return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($schoolId) {
      $filters = [];
      $data = $this->generate($filters, false);

      return [
        'total_outstanding' => $data['summary']['total_outstanding'],
        'formatted_total' => $data['summary']['formatted_total'],
        'students_count' => $data['summary']['students_with_balance'],
        'high_risk_count' => $data['summary']['high_risk_count'],
        'overdue_total' => $data['summary']['overdue_total'],
        'bucket_summary' => array_map(function ($b) {
          return [
            'label' => $b['label'],
            'amount' => $b['formatted_amount'],
            'percentage' => $b['percentage'],
            'color' => $b['color'],
          ];
        }, $data['bucket_summary']),
      ];
    });
  }

  /**
   * Generate the aged receivables report using STATEMENTS as single source of truth
   */
  public function generate(array $filters, bool $includeCharts = true): array
  {
    try {
      $schoolId = auth()->user()->school_id;
      $cacheKey = 'aged_receivables_v2_' . md5(self::class . json_encode($filters) . $schoolId);
      $ttl = now()->addHours(1);

      return Cache::remember($cacheKey, $ttl, function () use ($filters, $schoolId, $includeCharts) {
        // Get outstanding balances from statements (SINGLE SOURCE OF TRUTH)
        $outstandingData = $this->getOutstandingFromStatements($filters, $schoolId);

        if ($outstandingData->isEmpty()) {
          return $this->emptyReportStructure($filters);
        }

        // Calculate aging for each record
        $agedData = $this->calculateAging($outstandingData);

        // Generate bucket summary
        $bucketSummary = $this->generateBucketSummary($agedData);

        // Generate class breakdown
        $classBreakdown = $this->generateClassBreakdown($agedData, $schoolId);

        // Generate student details
        $studentDetails = $this->generateStudentDetails($agedData);

        // Calculate summary statistics
        $summary = $this->calculateSummary($agedData, $bucketSummary);

        // Get high-risk students
        $highRiskStudents = $this->getHighRiskStudents($agedData);

        // Get collection velocity metrics (state-of-the-art feature)
        $collectionMetrics = $this->getCollectionVelocityMetrics($schoolId);

        // Build result
        $result = [
          'title' => $this->generateReportTitle($filters),
          'generated_at' => Carbon::now()->format('F d, Y H:i'),
          'as_of_date' => Carbon::now()->format('F d, Y'),
          'filters' => $filters,
          'summary' => $summary,
          'bucket_summary' => $bucketSummary,
          'class_breakdown' => $classBreakdown,
          'student_details' => $studentDetails,
          'high_risk_students' => $highRiskStudents,
          'collection_metrics' => $collectionMetrics,
          'charts' => [],
        ];

        if ($includeCharts) {
          $result['charts'] = $this->generateCharts($bucketSummary, $classBreakdown);
        }

        return $result;
      });
    } catch (Exception $e) {
      Log::error('Aged Receivables Report Error', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      throw $e;
    }
  }

  /**
   * Get outstanding balances from student_statements (SINGLE SOURCE OF TRUTH)
   * Uses the latest statement balance per student to get current outstanding
   */
  protected function getOutstandingFromStatements(array $filters, int $schoolId): Collection
  {
    // Get latest statement per student with positive balance
    $query = DB::table('student_statements as ss')
      ->select([
        'ss.student_id',
        'ss.term_id',
        'ss.balance as outstanding_amount',
        'ss.transaction_date as last_transaction_date',
        's.first_name',
        's.surname',
        's.student_code',
        's.class_id',
        's.parent_guardian_contact',
        'c.name as class_name',
        'c.level as class_level',
        't.type as term_type',
        't.academic_year',
        't.start_date as term_start_date',
      ])
      ->join('students as s', 'ss.student_id', '=', 's.id')
      ->leftJoin('classes as c', 's.class_id', '=', 'c.id')
      ->leftJoin('terms as t', 'ss.term_id', '=', 't.id')
      ->where('ss.school_id', $schoolId)
      ->where('s.deactivated', false)
      ->whereRaw('ss.id = (
        SELECT s2.id FROM student_statements s2
        WHERE s2.student_id = ss.student_id
        ORDER BY s2.transaction_date DESC, s2.id DESC
        LIMIT 1
      )')
      ->where('ss.balance', '>', 0);

    // Apply term filter
    if (!empty($filters['term_id'])) {
      $query->where('ss.term_id', $filters['term_id']);
    }

    // Apply academic year filter
    if (!empty($filters['academic_year'])) {
      $query->where('t.academic_year', $filters['academic_year']);
    }

    // Apply class filter
    if (!empty($filters['class_id'])) {
      $query->where('s.class_id', $filters['class_id']);
    }

    // Apply minimum outstanding amount filter
    if (!empty($filters['min_outstanding'])) {
      $query->where('ss.balance', '>=', $filters['min_outstanding']);
    }

    // classes.name is the stream ("A", often "N/A"); lead with the level label (S1, P5…)
    return $query->get()->each(function ($row) {
      $row->class_name = $this->classLabel($row->class_level, $row->class_name);
    });
  }

  protected function classLabel($level, ?string $stream): string
  {
    if ($level === null) {
      return 'No class';
    }

    $label = (new \App\Models\Classes(['level' => (int) $level]))->level_name;
    $label = $label !== 'Unknown' ? $label : "Level {$level}";
    $stream = trim((string) $stream);

    return in_array(strtoupper($stream), ['', 'N/A', 'NA', '-'], true) ? $label : "{$label} {$stream}";
  }

  protected function emptyReportStructure(array $filters): array
  {
    return [
      'title' => $this->generateReportTitle($filters),
      'generated_at' => Carbon::now()->format('F d, Y H:i'),
      'as_of_date' => Carbon::now()->format('F d, Y'),
      'filters' => $filters,
      'summary' => [
        'total_outstanding' => 0,
        'formatted_total' => 'UGX 0',
        'students_with_balance' => 0,
        'total_records' => 0,
        'average_outstanding' => 0,
        'formatted_average' => 'UGX 0',
        'high_risk_count' => 0,
        'medium_risk_count' => 0,
        'low_risk_count' => 0,
        'oldest_debt_days' => 0,
        'current_bucket_total' => 0,
        'overdue_total' => 0,
      ],
      'bucket_summary' => [],
      'class_breakdown' => [],
      'student_details' => [],
      'high_risk_students' => [],
      'collection_metrics' => [
        'last_30_days' => 0,
        'formatted_last_30' => 'UGX 0',
        'previous_30_days' => 0,
        'velocity_change' => 0,
        'velocity_trend' => 'stable',
        'daily_average' => 0,
        'formatted_daily_average' => 'UGX 0',
        'projected_monthly' => 0,
        'formatted_projected' => 'UGX 0',
      ],
      'charts' => [],
      'is_empty' => true,
      'message' => 'No outstanding fees found. All students are up to date with their payments!',
    ];
  }

  protected function generateReportTitle(array $filters): string
  {
    $parts = ['Aged Receivables Report'];

    if (!empty($filters['academic_year'])) {
      $parts[] = "Year {$filters['academic_year']}";
    }

    return implode(' - ', $parts);
  }

  /**
   * Calculate aging for each record
   */
  protected function calculateAging(Collection $data): Collection
  {
    $today = Carbon::now();

    return $data->map(function ($item) use ($today) {
      $referenceDate = $item->term_start_date
        ? Carbon::parse($item->term_start_date)
        : Carbon::parse($item->last_transaction_date);

      $daysOutstanding = $referenceDate->diffInDays($today);
      $bucket = $this->determineBucket($daysOutstanding);

      return (object)array_merge((array)$item, [
        'days_outstanding' => $daysOutstanding,
        'age_bucket' => $bucket,
        'bucket_label' => $this->ageBuckets[$bucket]['label'],
        'student_name' => "{$item->first_name} {$item->surname}",
        'risk_level' => $this->calculateRiskLevel($daysOutstanding, $item->outstanding_amount),
      ]);
    });
  }

  protected function determineBucket(int $days): string
  {
    foreach ($this->ageBuckets as $key => $bucket) {
      if ($days >= $bucket['min'] && $days <= $bucket['max']) {
        return $key;
      }
    }
    return 'over_120';
  }

  protected function calculateRiskLevel(int $days, float $amount): string
  {
    if ($days > 90 || $amount > 500000) {
      return 'high';
    } elseif ($days > 60 || $amount > 200000) {
      return 'medium';
    }
    return 'low';
  }

  protected function generateBucketSummary(Collection $agedData): array
  {
    $grouped = $agedData->groupBy('age_bucket');
    $total = $agedData->sum('outstanding_amount');

    $summary = [];
    foreach ($this->ageBuckets as $key => $bucket) {
      $items = $grouped->get($key, collect());
      $bucketTotal = $items->sum('outstanding_amount');

      $summary[] = [
        'bucket' => $key,
        'label' => $bucket['label'],
        'count' => $items->count(),
        'total_amount' => $bucketTotal,
        'formatted_amount' => 'UGX ' . number_format($bucketTotal),
        'percentage' => $total > 0 ? round(($bucketTotal / $total) * 100, 1) : 0,
        'color' => $this->getBucketColor($key),
      ];
    }

    return $summary;
  }

  protected function getBucketColor(string $bucket): string
  {
    $colors = [
      'current' => '#10b981',
      '31_60' => '#f59e0b',
      '61_90' => '#f97316',
      '91_120' => '#ef4444',
      'over_120' => '#7f1d1d',
    ];

    return $colors[$bucket] ?? '#6b7280';
  }

  protected function generateClassBreakdown(Collection $agedData, int $schoolId): array
  {
    $grouped = $agedData->groupBy('class_id');
    $total = $agedData->sum('outstanding_amount');

    $breakdown = [];
    foreach ($grouped as $classId => $items) {
      $classTotal = $items->sum('outstanding_amount');
      $className = $items->first()->class_name ?? 'Unknown Class';

      $breakdown[] = [
        'class_id' => $classId,
        'class_name' => $className,
        'students_count' => $items->unique('student_id')->count(),
        'total_outstanding' => $classTotal,
        'formatted_amount' => 'UGX ' . number_format($classTotal),
        'percentage' => $total > 0 ? round(($classTotal / $total) * 100, 1) : 0,
        'average_per_student' => $items->unique('student_id')->count() > 0
          ? round($classTotal / $items->unique('student_id')->count())
          : 0,
        'high_risk_count' => $items->where('risk_level', 'high')->count(),
      ];
    }

    usort($breakdown, fn($a, $b) => $b['total_outstanding'] <=> $a['total_outstanding']);

    return $breakdown;
  }

  protected function generateStudentDetails(Collection $agedData): array
  {
    return $agedData
      ->sortByDesc('outstanding_amount')
      ->map(function ($item) {
        return [
          'student_id' => $item->student_id,
          'student_name' => $item->student_name,
          'student_code' => $item->student_code,
          'class_name' => $item->class_name ?? 'Unknown',
          'term' => $item->term_type ?? 'Unknown',
          'academic_year' => $item->academic_year ?? '',
          'outstanding' => $item->outstanding_amount,
          'formatted_outstanding' => 'UGX ' . number_format($item->outstanding_amount),
          'days_outstanding' => $item->days_outstanding,
          'age_bucket' => $item->age_bucket,
          'bucket_label' => $item->bucket_label,
          'risk_level' => $item->risk_level,
          'contact_phone' => $item->parent_guardian_contact ?? 'N/A',
          'last_transaction' => Carbon::parse($item->last_transaction_date)->format('M d, Y'),
        ];
      })
      ->values()
      ->toArray();
  }

  protected function calculateSummary(Collection $agedData, array $bucketSummary): array
  {
    $totalOutstanding = $agedData->sum('outstanding_amount');
    $studentsCount = $agedData->unique('student_id')->count();
    $currentBucket = collect($bucketSummary)->firstWhere('bucket', 'current');

    return [
      'total_outstanding' => $totalOutstanding,
      'formatted_total' => 'UGX ' . number_format($totalOutstanding),
      'students_with_balance' => $studentsCount,
      'total_records' => $agedData->count(),
      'average_outstanding' => $studentsCount > 0 ? round($totalOutstanding / $studentsCount) : 0,
      'formatted_average' => 'UGX ' . number_format($studentsCount > 0 ? round($totalOutstanding / $studentsCount) : 0),
      'high_risk_count' => $agedData->where('risk_level', 'high')->unique('student_id')->count(),
      'medium_risk_count' => $agedData->where('risk_level', 'medium')->unique('student_id')->count(),
      'low_risk_count' => $agedData->where('risk_level', 'low')->unique('student_id')->count(),
      'oldest_debt_days' => $agedData->max('days_outstanding') ?? 0,
      'current_bucket_total' => $currentBucket['total_amount'] ?? 0,
      'overdue_total' => $totalOutstanding - ($currentBucket['total_amount'] ?? 0),
    ];
  }

  protected function getHighRiskStudents(Collection $agedData): array
  {
    return $agedData
      ->where('risk_level', 'high')
      ->sortByDesc('outstanding_amount')
      ->take(10)
      ->map(function ($item) {
        return [
          'student_name' => $item->student_name,
          'student_code' => $item->student_code,
          'class_name' => $item->class_name ?? 'Unknown',
          'outstanding' => $item->outstanding_amount,
          'formatted_outstanding' => 'UGX ' . number_format($item->outstanding_amount),
          'days_outstanding' => $item->days_outstanding,
          'bucket_label' => $item->bucket_label,
          'contact_phone' => $item->parent_guardian_contact ?? 'N/A',
        ];
      })
      ->values()
      ->toArray();
  }

  /**
   * Get collection velocity metrics (STATE-OF-THE-ART FEATURE)
   */
  protected function getCollectionVelocityMetrics(int $schoolId): array
  {
    $today = Carbon::now();
    $thirtyDaysAgo = $today->copy()->subDays(30);
    $sixtyDaysAgo = $today->copy()->subDays(60);

    $last30Days = StudentStatement::where('school_id', $schoolId)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%EXCESS%')
      ->whereBetween('transaction_date', [$thirtyDaysAgo, $today])
      ->sum('amount');

    $previous30Days = StudentStatement::where('school_id', $schoolId)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%EXCESS%')
      ->whereBetween('transaction_date', [$sixtyDaysAgo, $thirtyDaysAgo])
      ->sum('amount');

    $velocityChange = $previous30Days > 0
      ? round((($last30Days - $previous30Days) / $previous30Days) * 100, 1)
      : 0;

    $dailyAverage = round($last30Days / 30);
    $projectedMonthly = $dailyAverage * 30;

    return [
      'last_30_days' => $last30Days,
      'formatted_last_30' => 'UGX ' . number_format($last30Days),
      'previous_30_days' => $previous30Days,
      'velocity_change' => $velocityChange,
      'velocity_trend' => $velocityChange > 0 ? 'up' : ($velocityChange < 0 ? 'down' : 'stable'),
      'daily_average' => $dailyAverage,
      'formatted_daily_average' => 'UGX ' . number_format($dailyAverage),
      'projected_monthly' => $projectedMonthly,
      'formatted_projected' => 'UGX ' . number_format($projectedMonthly),
    ];
  }

  protected function generateCharts(array $bucketSummary, array $classBreakdown): array
  {
    return [
      'aging' => [
        'type' => 'doughnut',
        'title' => 'Outstanding Fees by Age',
        'labels' => array_column($bucketSummary, 'label'),
        'data' => array_column($bucketSummary, 'total_amount'),
        'colors' => array_column($bucketSummary, 'color'),
      ],
      'class' => [
        'type' => 'bar',
        'title' => 'Outstanding Fees by Class',
        'labels' => array_column(array_slice($classBreakdown, 0, 10), 'class_name'),
        'data' => array_column(array_slice($classBreakdown, 0, 10), 'total_outstanding'),
      ],
    ];
  }

  public function clearCache(?int $schoolId = null): void
  {
    $schoolId = $schoolId ?? auth()->user()->school_id;
    Cache::forget("aged_receivables_dashboard_{$schoolId}");
  }
}
