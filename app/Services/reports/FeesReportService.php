<?php

namespace App\Services\reports;

use App\Exceptions\Reports\ReportDataException;
use App\Exceptions\Reports\ReportGenerationException;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeesReportService extends ReportService
{
  /**
   * Generate the fee collection report using STATEMENTS as single source of truth
   */
  public function generate(array $filters, bool $includeCharts = false): array
  {
    try {
      $this->validateFilters($filters);

      $schoolId = auth()->user()->school_id;
      $cacheKey = 'fees_report_' . md5(json_encode($filters) . $schoolId);
      $ttl = now()->addHours(6);

      return Cache::remember($cacheKey, $ttl, function () use ($filters, $schoolId, $includeCharts) {
        try {
          // Get data from statements (SINGLE SOURCE OF TRUTH)
          $statementData = $this->getStatementData($filters, $schoolId);

          if ($statementData['students']->isEmpty()) {
            Log::info('No statement data found for filters', ['filters' => $filters]);
            throw ReportDataException::noDataFound($filters);
          }

          $data = $this->processStatementData($statementData, $filters);
          $summary = $this->calculateSummary($statementData, $schoolId);
          $detailedData = $this->generateDetailedData($statementData);
          $collectionTrends = $this->getCollectionTrends($schoolId, $filters);
          $classBreakdown = $this->getClassBreakdown($schoolId, $filters);

          $highRiskStudents = collect($detailedData)
            ->filter(fn($student) => isset($student['risk_level']) && $student['risk_level'] === 'high')
            ->map(fn($student) => [
              'name' => $student['name'] ?? 'Unknown',
              'class' => $student['class'] ?? 'Unknown',
              'days_overdue' => $student['days_since_last_payment'] ?? 0,
              'outstanding' => $student['outstanding'] ?? 0,
              'risk_level' => $student['risk_level'] ?? 'high',
              'risk_score' => $student['completion_rate'] ?? 0,
            ])
            ->take(5)
            ->values()
            ->toArray();

          $result = [
            'title' => $this->generateReportTitle($filters),
            'filters' => $filters,
            'data' => $data,
            'detailed_data' => $detailedData,
            'summary' => $summary,
            'high_risk_students' => $highRiskStudents,
            'collection_trends' => $collectionTrends,
            'class_breakdown' => $classBreakdown,
            'charts' => [],
          ];

          if ($includeCharts && !$data->isEmpty()) {
            $result['charts'] = $this->safeExecute(
              fn() => $this->generateCharts($data, $collectionTrends),
              'chart_generation',
              []
            );
          }

          $this->validateReportData($result);

          return $result;

        } catch (ReportDataException $e) {
          throw $e;
        } catch (Exception $e) {
          Log::error('Error processing fees report data', [
            'filters' => $filters,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
          ]);
          throw ReportGenerationException::forType('fees', $filters, $e);
        }
      });

    } catch (ReportGenerationException|ReportDataException $e) {
      throw $e;
    } catch (Exception $e) {
      Log::error('Unexpected error in fees report generation', [
        'filters' => $filters,
        'error' => $e->getMessage()
      ]);
      throw ReportGenerationException::forType('fees', $filters, $e);
    }
  }

  protected function validateFilters(array $filters): void
  {
    parent::validateFilters($filters);

    if (isset($filters['date_range'])) {
      if (!isset($filters['date_range']['start']) || !isset($filters['date_range']['end'])) {
        throw ReportGenerationException::missingRequiredFilters(['date_range.start', 'date_range.end']);
      }

      try {
        $start = new DateTime($filters['date_range']['start']);
        $end = new DateTime($filters['date_range']['end']);

        if ($start > $end) {
          throw new ReportGenerationException('Start date cannot be after end date', 400, null, [
            'start_date' => $filters['date_range']['start'],
            'end_date' => $filters['date_range']['end']
          ]);
        }
      } catch (DateTime $e) {
        throw new ReportGenerationException('Invalid date format in date_range', 400, $e, $filters['date_range']);
      }
    }
  }

  /**
   * Get data from student_statements (SINGLE SOURCE OF TRUTH)
   */
  protected function getStatementData(array $filters, int $schoolId): array
  {
    $termId = $filters['term_id'] ?? null;

    // If no term specified, get current term
    if (!$termId) {
      $currentTerm = Term::where('school_id', $schoolId)
        ->where('is_current', true)
        ->first();
      $termId = $currentTerm?->id;
    }

    // Get students with their statement summaries
    $query = Student::where('students.school_id', $schoolId)
      ->where('students.deactivated', false)
      ->with(['class:id,name,level']);

    if (!empty($filters['class_id'])) {
      $query->where('class_id', $filters['class_id']);
    }

    $students = $query->get();

    // Get statement aggregates per student for the term
    $statementAggregates = DB::table('student_statements')
      ->select([
        'student_id',
        DB::raw('SUM(CASE WHEN transaction_type = "debit" THEN amount ELSE 0 END) as total_billed'),
        DB::raw('SUM(CASE WHEN transaction_type = "credit" AND reference NOT LIKE "%EXCESS%" THEN amount ELSE 0 END) as total_paid'),
        DB::raw('MAX(CASE WHEN transaction_type = "credit" THEN transaction_date ELSE NULL END) as last_payment_date'),
      ])
      ->where('school_id', $schoolId)
      ->when($termId, fn($q) => $q->where('term_id', $termId))
      ->groupBy('student_id')
      ->get()
      ->keyBy('student_id');

    // Get latest balance per student
    $latestBalances = DB::table('student_statements as ss')
      ->select('ss.student_id', 'ss.balance')
      ->where('ss.school_id', $schoolId)
      ->whereRaw('ss.id = (
        SELECT s2.id FROM student_statements s2
        WHERE s2.student_id = ss.student_id
        ORDER BY s2.transaction_date DESC, s2.id DESC
        LIMIT 1
      )')
      ->get()
      ->keyBy('student_id');

    return [
      'students' => $students,
      'aggregates' => $statementAggregates,
      'balances' => $latestBalances,
      'term_id' => $termId,
    ];
  }

  /**
   * Process statement data into report format
   */
  protected function processStatementData(array $statementData, array $filters): Collection
  {
    $termId = $statementData['term_id'];
    $term = $termId ? Term::find($termId) : null;
    $termName = $term ? $term->type . ' (' . $term->academic_year . ')' : 'All Terms';

    $totalBilled = $statementData['aggregates']->sum('total_billed');
    $totalPaid = $statementData['aggregates']->sum('total_paid');
    $totalBalance = $statementData['balances']->sum('balance');

    return collect([[
      'term' => $termName,
      'total_billed' => $totalBilled,
      'total_collected' => $totalPaid,
      'total_due' => max(0, $totalBalance),
      'completion_rate' => $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 100,
      'students_count' => $statementData['students']->count(),
    ]]);
  }

  /**
   * Calculate summary statistics from statements
   */
  protected function calculateSummary(array $statementData, int $schoolId): array
  {
    $totalBilled = $statementData['aggregates']->sum('total_billed');
    $totalPaid = $statementData['aggregates']->sum('total_paid');
    $totalBalance = $statementData['balances']->filter(fn($b) => $b->balance > 0)->sum('balance');
    $studentsWithBalance = $statementData['balances']->filter(fn($b) => $b->balance > 0)->count();
    $fullyPaid = $statementData['balances']->filter(fn($b) => $b->balance <= 0)->count();

    $completionRate = $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 100;

    // Collection efficiency (how much of payments vs billings)
    $collectionEfficiency = $totalBilled > 0 ? min(100, round(($totalPaid / $totalBilled) * 100, 1)) : 100;

    // Cash flow score (weighted metric)
    $cashFlowScore = min(100, round(
      ($completionRate * 0.4) +
      (($fullyPaid / max(1, $statementData['students']->count())) * 100 * 0.3) +
      ($collectionEfficiency * 0.3)
    ));

    return [
      'total_billed' => $totalBilled,
      'formatted_billed' => 'UGX ' . number_format($totalBilled),
      'total_collected' => $totalPaid,
      'formatted_collected' => 'UGX ' . number_format($totalPaid),
      'total_due' => $totalBalance,
      'formatted_due' => 'UGX ' . number_format($totalBalance),
      'completion_rate' => $completionRate,
      'collection_efficiency' => $collectionEfficiency,
      'total_students' => $statementData['students']->count(),
      'students_with_balance' => $studentsWithBalance,
      'fully_paid_students' => $fullyPaid,
      'cash_flow_score' => $cashFlowScore,
      'overall_completion_rate' => $completionRate,
      'predicted_revenue' => round($totalPaid * 1.1),
    ];
  }

  /**
   * Generate detailed student-level data
   */
  protected function generateDetailedData(array $statementData): array
  {
    $today = Carbon::now();

    return $statementData['students']->map(function ($student) use ($statementData, $today) {
      $aggregate = $statementData['aggregates']->get($student->id);
      $balance = $statementData['balances']->get($student->id);

      $totalBilled = $aggregate->total_billed ?? 0;
      $totalPaid = $aggregate->total_paid ?? 0;
      $outstanding = $balance->balance ?? 0;
      $lastPaymentDate = $aggregate->last_payment_date ?? null;

      $daysSincePayment = $lastPaymentDate
        ? Carbon::parse($lastPaymentDate)->diffInDays($today)
        : 999;

      $completionRate = $totalBilled > 0 ? ($totalPaid / $totalBilled) * 100 : 100;

      return [
        'id' => $student->id,
        'name' => "{$student->first_name} {$student->surname}",
        'student_code' => $student->student_code ?? 'N/A',
        'class' => $student->class?->name ?? 'Unknown',
        'total_fees' => $totalBilled,
        'paid' => $totalPaid,
        'outstanding' => max(0, $outstanding),
        'completion_rate' => round($completionRate, 1),
        'last_payment' => $lastPaymentDate
          ? Carbon::parse($lastPaymentDate)->format('Y-m-d')
          : 'N/A',
        'days_since_last_payment' => $daysSincePayment,
        'risk_level' => $this->calculateRiskLevel($completionRate, $daysSincePayment),
        'risk_score' => round($completionRate),
      ];
    })->toArray();
  }

  /**
   * Calculate risk level based on completion and recency
   */
  protected function calculateRiskLevel(float $completionRate, int $daysSincePayment): string
  {
    if ($completionRate < 30 || $daysSincePayment > 90) {
      return 'high';
    } elseif ($completionRate < 60 || $daysSincePayment > 60) {
      return 'medium';
    }
    return 'low';
  }

  /**
   * Get collection trends over time (STATE-OF-THE-ART FEATURE)
   */
  protected function getCollectionTrends(int $schoolId, array $filters): array
  {
    $endDate = Carbon::now();
    $startDate = $endDate->copy()->subMonths(6);

    $dailyCollections = StudentStatement::where('school_id', $schoolId)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%EXCESS%')
      ->whereBetween('transaction_date', [$startDate, $endDate])
      ->selectRaw('DATE(transaction_date) as date, SUM(amount) as total')
      ->groupBy('date')
      ->orderBy('date')
      ->get();

    // Group by week for trend analysis
    $weeklyTrend = $dailyCollections->groupBy(function ($item) {
      return Carbon::parse($item->date)->startOfWeek()->format('Y-m-d');
    })->map(function ($weekData) {
      return $weekData->sum('total');
    });

    // Group by month
    $monthlyTrend = $dailyCollections->groupBy(function ($item) {
      return Carbon::parse($item->date)->format('Y-m');
    })->map(function ($monthData) {
      return $monthData->sum('total');
    });

    return [
      'daily' => $dailyCollections->pluck('total', 'date')->toArray(),
      'weekly' => $weeklyTrend->toArray(),
      'monthly' => $monthlyTrend->toArray(),
      'monthly_labels' => $monthlyTrend->keys()->map(fn($k) => Carbon::parse($k . '-01')->format('M Y'))->toArray(),
      'monthly_values' => $monthlyTrend->values()->toArray(),
    ];
  }

  /**
   * Get breakdown by class
   */
  protected function getClassBreakdown(int $schoolId, array $filters): array
  {
    $termId = $filters['term_id'] ?? null;

    $breakdown = DB::table('student_statements as ss')
      ->join('students as s', 'ss.student_id', '=', 's.id')
      ->join('classes as c', 's.class_id', '=', 'c.id')
      ->select([
        'c.id as class_id',
        'c.name as class_name',
        DB::raw('COUNT(DISTINCT ss.student_id) as students_count'),
        DB::raw('SUM(CASE WHEN ss.transaction_type = "debit" THEN ss.amount ELSE 0 END) as total_billed'),
        DB::raw('SUM(CASE WHEN ss.transaction_type = "credit" AND ss.reference NOT LIKE "%EXCESS%" THEN ss.amount ELSE 0 END) as total_paid'),
      ])
      ->where('ss.school_id', $schoolId)
      ->where('s.deactivated', false)
      ->when($termId, fn($q) => $q->where('ss.term_id', $termId))
      ->groupBy('c.id', 'c.name')
      ->orderByDesc('total_billed')
      ->get();

    return $breakdown->map(function ($class) {
      $outstanding = max(0, $class->total_billed - $class->total_paid);
      $completionRate = $class->total_billed > 0
        ? round(($class->total_paid / $class->total_billed) * 100, 1)
        : 100;

      return [
        'class_id' => $class->class_id,
        'class_name' => $class->class_name,
        'students_count' => $class->students_count,
        'total_billed' => $class->total_billed,
        'total_paid' => $class->total_paid,
        'outstanding' => $outstanding,
        'formatted_billed' => 'UGX ' . number_format($class->total_billed),
        'formatted_paid' => 'UGX ' . number_format($class->total_paid),
        'formatted_outstanding' => 'UGX ' . number_format($outstanding),
        'completion_rate' => $completionRate,
      ];
    })->toArray();
  }

  protected function generateReportTitle(array $filters): string
  {
    if (isset($filters['status'])) {
      switch ($filters['status']) {
        case 'outstanding':
          return 'Outstanding Balances Report';
        case 'paid':
          return 'Paid Fees Report';
        case 'partial':
          return 'Partial Payments Report';
      }
    }

    if (isset($filters['term_id'])) {
      $term = Term::find($filters['term_id']);
      if ($term) {
        return 'Fee Collection Report - ' . $term->type . ' (' . $term->academic_year . ')';
      }
    }

    return 'Fee Collection Report';
  }

  protected function generateCharts($data, array $collectionTrends): array
  {
    return [
      'fee_collection_chart' => [
        'type' => 'bar',
        'config' => [
          'tooltip' => ['trigger' => 'axis'],
          'legend' => ['data' => ['Collected', 'Due']],
          'grid' => ['left' => '3%', 'right' => '4%', 'bottom' => '3%', 'containLabel' => true],
          'xAxis' => [
            'type' => 'category',
            'data' => $data->pluck('term')->toArray(),
          ],
          'yAxis' => ['type' => 'value', 'name' => 'Amount'],
          'series' => [
            [
              'name' => 'Collected',
              'type' => 'bar',
              'data' => $data->pluck('total_collected')->toArray(),
              'itemStyle' => ['color' => '#28a745'],
            ],
            [
              'name' => 'Due',
              'type' => 'bar',
              'data' => $data->pluck('total_due')->toArray(),
              'itemStyle' => ['color' => '#dc3545'],
            ],
          ],
        ],
      ],
      'collection_trend_chart' => [
        'type' => 'line',
        'config' => [
          'xAxis' => [
            'type' => 'category',
            'data' => $collectionTrends['monthly_labels'] ?? [],
          ],
          'yAxis' => ['type' => 'value'],
          'series' => [
            [
              'name' => 'Collections',
              'type' => 'line',
              'data' => $collectionTrends['monthly_values'] ?? [],
              'smooth' => true,
              'areaStyle' => ['opacity' => 0.3],
            ],
          ],
        ],
      ],
    ];
  }
}
