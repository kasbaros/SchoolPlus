<?php


namespace App\Services\dashboard;

use App\Models\Fees;
use App\Models\Student;
use App\Models\Term;
use App\Services\fees\FeesCalculationService;
use Carbon\Carbon;
use DB;
use Exception;
use Illuminate\Support\Facades\Cache;
use Log;

class FinancialMetricsService
{
  private const LEVEL_MAPPINGS = [
    'Baby' => 1, 'Middle' => 2, 'Top' => 3,
    'P1' => 4, 'P2' => 5, 'P3' => 6, 'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10,
    'S1' => 11, 'S2' => 12, 'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16,
    'First Year' => 17, 'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20
  ];

  protected FeesCalculationService $feesCalculationService;


  public function __construct(FeesCalculationService $feesCalculationService)
  {
    $this->feesCalculationService = $feesCalculationService;
  }


  public function getFeeCollectionComparison(int $schoolId, string $timePeriod = 'current_term', bool $forceRefresh = false): array
  {
    if ($forceRefresh) {
      $this->bumpCacheVersion($schoolId);
    }
    $ver = $this->getCacheVersion($schoolId);

    $cacheKey = "fc_v{$ver}_fee_comparison_{$schoolId}_{$timePeriod}";

    return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($schoolId, $timePeriod, $ver) {
      try {
        $termCacheKey = "fc_v{$ver}_current_term_{$schoolId}";
        $currentTerm = Cache::remember($termCacheKey, now()->addMinutes(30), function () use ($schoolId) {
          return Term::where('school_id', $schoolId)
            ->where('is_current', 1)
            ->first();
        });

        if (!$currentTerm) {
          Log::warning('No current term found', ['school_id' => $schoolId]);
          return $this->getEmptyResultStructure();
        }

        $result = $this->getEmptyResultStructure();

        // Which terms and dates the selected period covers.
        $window = $this->resolvePeriodWindow($schoolId, $timePeriod, $currentTerm);
        if (empty($window['term_ids'])) {
          return $result;
        }

        $classLevels = $this->getClassLevelsWithActiveStudents($schoolId, $ver);

        if (empty($classLevels)) {
          return $result;
        }

        foreach ($classLevels as $level => $className) {
          $levelData = $this->getAggregatedFeesDataForLevel($schoolId, $window, $level, $ver);

          if ($levelData['has_data']) {
            $result['classes'][] = $className;
            $result['termFees'][] = (float)$levelData['term_fees'];
            $result['expected'][] = (float)$levelData['expected'];
            $result['collected'][] = (float)$levelData['collected'];
            $result['balance'][] = (float)$levelData['balance'];
          }
        }

        return $result;
      } catch (Exception $e) {
        Log::error('Fee collection comparison failed', [
          'school_id' => $schoolId,
          'error' => $e->getMessage(),
          'trace' => $e->getTraceAsString()
        ]);
        return $this->getEmptyResultStructure();
      }
    });
  }

  private function bumpCacheVersion(int $schoolId): void
  {
    $key = "fees_cmp_ver_{$schoolId}";
    $current = (int)(Cache::get($key) ?? 1);
    $next = $current + 1;
    Cache::forever($key, $next);
  }


  private function getCacheVersion(int $schoolId): int
  {
    return (int)(Cache::get("fees_cmp_ver_{$schoolId}") ?? 1);
  }

  private function getEmptyResultStructure(): array
  {
    return [
      'classes' => [],
      'termFees' => [],
      'expected' => [],
      'collected' => [],
      'balance' => []
    ];
  }


  private function getClassLevelsWithActiveStudents(int $schoolId, int $ver = null): array
  {
    $ver = $ver ?? $this->getCacheVersion($schoolId);
    $cacheKey = "fc_v{$ver}_class_levels_with_students_{$schoolId}";

    return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($schoolId) {
      $levels = DB::table('classes as c')
        ->join('students as s', 's.class_id', '=', 'c.id')
        ->where('c.school_id', $schoolId)
        ->where('c.active', 1)
        ->where('s.deactivated', 0)
        ->where('s.school_id', $schoolId)
        ->select('c.level')
        ->distinct()
        ->orderBy('c.level')
        ->pluck('level')
        ->toArray();

      $result = [];
      foreach ($levels as $level) {
        $className = $this->mapLevelToClassName((int)$level);
        if ($className !== 'Unknown') {
          $result[$level] = $className;
        }
      }

      return $result;
    });
  }

  private function mapLevelToClassName(int $level): string
  {
    $mappings = array_flip(self::LEVEL_MAPPINGS);
    return $mappings[$level] ?? 'Unknown';
  }

  /**
   * The terms and payment dates a dashboard period covers.
   * current_term: the current term, any payment date.
   * last_month / last_quarter: the previous calendar month or quarter; fees billed
   * on the terms that overlap it, and payments dated inside it.
   */
  private function resolvePeriodWindow(int $schoolId, string $timePeriod, Term $currentTerm): array
  {
    if (!in_array($timePeriod, ['last_month', 'last_quarter'], true)) {
      return ['key' => 'term' . $currentTerm->id, 'term_ids' => [$currentTerm->id], 'start' => null, 'end' => null];
    }

    $range = $this->getDateRangeForPeriod($timePeriod, $currentTerm);
    $termIds = Term::where('school_id', $schoolId)
      ->whereDate('start_date', '<=', $range['end'])
      ->whereDate('end_date', '>=', $range['start'])
      ->pluck('id')
      ->all();

    return [
      'key' => $range['start'] . '_' . $range['end'],
      'term_ids' => $termIds,
      'start' => $range['start'],
      'end' => $range['end'],
    ];
  }

  private function getAggregatedFeesDataForLevel(int $schoolId, array $window, int $level, int $ver = null): array
  {
    $ver = $ver ?? $this->getCacheVersion($schoolId);
    $termIds = $window['term_ids'];
    $cacheKey = "fc_v{$ver}_fees_data_level_{$schoolId}_{$window['key']}_{$level}";

    return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($schoolId, $termIds, $window, $level) {
      $studentIds = DB::table('students as s')
        ->join('classes as c', 's.class_id', '=', 'c.id')
        ->where('c.school_id', $schoolId)
        ->where('c.active', 1)
        ->where('s.deactivated', 0)
        ->where('s.school_id', $schoolId)
        ->where('c.level', $level)
        ->pluck('s.id')
        ->toArray();

      if (empty($studentIds)) {
        return [
          'has_data' => false,
          'term_fees' => 0,
          'expected' => 0,
          'collected' => 0,
          'balance' => 0
        ];
      }

      // ✅ FIXED: Use same calculation as fees index (student_statements with term_id filter)
      // Total billed for current term = SUM of DEBIT transactions for current term
      $totalBilled = DB::table('student_statements')
        ->whereIn('student_id', $studentIds)
        ->whereIn('term_id', $termIds)
        ->where('transaction_type', 'debit')
        ->sum('amount');

      // Total paid for current term = SUM of CREDIT transactions for current term (excluding EXCESS)
      $paidQuery = fn() => DB::table('student_statements')
        ->whereIn('student_id', $studentIds)
        ->whereIn('term_id', $termIds)
        ->where('transaction_type', 'credit')
        ->where('reference', 'not like', '%_EXCESS')
        ->where('reference', 'not like', 'EXCESS_USED_%')
        ->where('reference', 'not like', '%EXCESS_APPLICATION%');

      // For a past month or quarter, only payments received inside it count.
      $totalPaid = $window['start']
        ? $paidQuery()->whereBetween(DB::raw('DATE(transaction_date)'), [$window['start'], $window['end']])->sum('amount')
        : $paidQuery()->sum('amount');

      // Get latest statement per student to get current balance (cumulative)
      $latestStatements = DB::table('student_statements as s1')
        ->select('s1.student_id', 's1.balance')
        ->whereIn('s1.student_id', $studentIds)
        ->whereRaw('s1.id = (
              SELECT s2.id
              FROM student_statements s2
              WHERE s2.student_id = s1.student_id
              ORDER BY s2.transaction_date DESC, s2.id DESC
              LIMIT 1
          )')
        ->get();

      // Current term: outstanding balance now (cumulative across all terms).
      // Past period: what is still unpaid on the terms that period covers.
      $totalBalance = $window['start']
        ? $totalBilled - $paidQuery()->sum('amount')
        : $latestStatements->sum('balance');

      $hasData = ($totalBilled > 0 || $totalPaid > 0 || $totalBalance > 0);


      return [
        'has_data' => $hasData,
        'term_fees' => $totalBilled,        // Total billed from statements (current term)
        'expected' => $totalBilled,         // Same as termFees
        'collected' => $totalPaid,          // Total paid for current term
        'balance' => max($totalBalance, 0), // Current outstanding balance (cumulative)
      ];
    });
  }

  private function getFeesDataForStudents(array $studentIds, int $termId): array
  {
    $feesRecords = Fees::whereIn('student_id', $studentIds)
      ->where('term_id', $termId)
      ->get();

    $result = [];

    foreach ($feesRecords as $record) {
      $result[$record->student_id] = [
        'term_specific_fees' => $record->expected_amount,
        'expected_amount' => $record->expected_amount,
        'amount_paid' => $record->amount_paid,
        'amount_due' => $record->amount_due,
      ];
    }

    $missingStudentIds = array_diff($studentIds, array_keys($result));

    if (!empty($missingStudentIds)) {
      $term = Term::find($termId);

      $missingStudents = Student::whereIn('id', $missingStudentIds)->get();

      foreach ($missingStudents as $student) {
        $termFees = $this->feesCalculationService->calculateTermFees($student, $term);

        $result[$student->id] = [
          'term_specific_fees' => $termFees['term_specific_fees'] ?? 0,
          'expected_amount' => $termFees['static_total_amount_due'] ?? 0,
          'amount_paid' => $termFees['total_paid'] ?? 0,
          'amount_due' => $termFees['live_balance_due'] ?? 0,
        ];
      }
    }

    return $result;
  }

  private function getDateRangeForPeriod(string $timePeriod, Term $currentTerm): array
  {
    // Immutable, so each period starts from today rather than a shifted date.
    $now = \Carbon\CarbonImmutable::now();
    $lastMonth = $now->subMonthNoOverflow();
    $lastQuarter = $now->subQuarterNoOverflow();

    return match ($timePeriod) {
      'current_term' => [
        'start' => $currentTerm->start_date,
        'end' => $currentTerm->end_date
      ],
      'this_month' => [
        'start' => $now->startOfMonth()->toDateString(),
        'end' => $now->endOfMonth()->toDateString()
      ],
      'last_month' => [
        'start' => $lastMonth->startOfMonth()->toDateString(),
        'end' => $lastMonth->endOfMonth()->toDateString()
      ],
      'last_quarter' => [
        'start' => $lastQuarter->startOfQuarter()->toDateString(),
        'end' => $lastQuarter->endOfQuarter()->toDateString()
      ],
      default => [
        'start' => $currentTerm->start_date,
        'end' => $currentTerm->end_date
      ]
    };
  }
}
