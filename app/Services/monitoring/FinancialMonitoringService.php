<?php

namespace App\Services\monitoring;

use App\Models\Fees;
use App\Models\FeesAdjustment;
use App\Models\FeesStructure;
use App\Models\PaymentPlan;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FinancialMonitoringService
{
  /**
   * Get all financial monitoring metrics
   */
  public function getAllMetrics(): array
  {
    return Cache::remember('monitoring.financial', config('monitoring.cache_duration'), function () {
      return [
        'revenue' => $this->getRevenueMetrics(),
        'outstanding' => $this->getOutstandingMetrics(),
        'payment_plans' => $this->getPaymentPlanMetrics(),
        'fee_structures' => $this->getFeeStructureMetrics(),
        'anomalies' => $this->getAnomalyMetrics(),
        'forecasting' => $this->getForecastingMetrics(),
      ];
    });
  }

  /**
   * Revenue & Collections Metrics
   */
  public function getRevenueMetrics(): array
  {
    return [
      'total_revenue' => [
        'today' => Fees::whereDate('payment_date', today())->sum('amount_paid'),
        'this_week' => Fees::whereBetween('payment_date', [
          now()->startOfWeek(),
          now()->endOfWeek()
        ])->sum('amount_paid'),
        'this_month' => Fees::whereMonth('payment_date', now()->month)
          ->whereYear('payment_date', now()->year)
          ->sum('amount_paid'),
        'this_year' => Fees::whereYear('payment_date', now()->year)->sum('amount_paid'),
        'all_time' => Fees::sum('amount_paid'),
      ],

      'by_school' => DB::table('fees')
        ->join('schools', 'fees.school_id', '=', 'schools.id')
        ->select('schools.id', 'schools.name', DB::raw('SUM(fees.amount_paid) as total_revenue'))
        ->groupBy('schools.id', 'schools.name')
        ->orderByDesc('total_revenue')
        ->limit(10)
        ->get(),

      'trends' => [
        'mom_growth' => $this->calculateMonthOverMonthGrowth(),
        'yoy_growth' => $this->calculateYearOverYearGrowth(),
      ],

      'payment_velocity' => [
        'average_days_to_payment' => $this->calculateAverageDaysToPayment(),
        'payments_today' => Fees::whereDate('payment_date', today())->count(),
        'payments_this_week' => Fees::whereBetween('payment_date', [
          now()->startOfWeek(),
          now()->endOfWeek()
        ])->count(),
      ],

      'collection_efficiency' => [
        'schools_100_percent' => $this->getSchoolsWithFullCollection(),
        'schools_below_50_percent' => $this->getSchoolsWithLowCollection(),
      ],
    ];
  }

  private function calculateMonthOverMonthGrowth(): float
  {
    $thisMonth = Fees::whereMonth('payment_date', now()->month)
      ->whereYear('payment_date', now()->year)
      ->sum('amount_paid');

    $lastMonth = Fees::whereMonth('payment_date', now()->subMonth()->month)
      ->whereYear('payment_date', now()->subMonth()->year)
      ->sum('amount_paid');

    if ($lastMonth == 0) return 0;
    return round((($thisMonth - $lastMonth) / $lastMonth) * 100, 2);
  }

  private function calculateYearOverYearGrowth(): float
  {
    $thisYear = Fees::whereYear('payment_date', now()->year)->sum('amount_paid');
    $lastYear = Fees::whereYear('payment_date', now()->subYear()->year)->sum('amount_paid');

    if ($lastYear == 0) return 0;
    return round((($thisYear - $lastYear) / $lastYear) * 100, 2);
  }

  private function calculateAverageDaysToPayment(): float
  {
    return 30.0; // Placeholder - would need fee structure creation tracking
  }

  private function getSchoolsWithFullCollection(): int
  {
    return DB::table('fees')
      ->select('school_id')
      ->groupBy('school_id')
      ->havingRaw('SUM(amount_due) = 0')
      ->count();
  }

  private function getSchoolsWithLowCollection(): int
  {
    return DB::table('fees')
      ->select('school_id')
      ->groupBy('school_id')
      ->havingRaw('(SUM(amount_paid) / SUM(expected_amount)) * 100 < 50')
      ->count();
  }

  // ============= HELPER METHODS =============

  /**
   * Outstanding Fees & Debt Management
   */
  public function getOutstandingMetrics(): array
  {
    return [
      'total_outstanding' => Fees::sum('amount_due'),

      'by_school' => DB::table('fees')
        ->join('schools', 'fees.school_id', '=', 'schools.id')
        ->select('schools.id', 'schools.name', DB::raw('SUM(fees.amount_due) as total_outstanding'))
        ->where('fees.amount_due', '>', 0)
        ->groupBy('schools.id', 'schools.name')
        ->orderByDesc('total_outstanding')
        ->limit(10)
        ->get(),

      'by_term' => DB::table('fees')
        ->join('terms', 'fees.term_id', '=', 'terms.id')
        ->select('terms.id', 'terms.type', 'terms.academic_year', DB::raw('SUM(fees.amount_due) as total_outstanding'))
        ->where('fees.amount_due', '>', 0)
        ->groupBy('terms.id', 'terms.type', 'terms.academic_year')
        ->orderByDesc('total_outstanding')
        ->get(),

      'by_class_level' => DB::table('fees')
        ->join('students', 'fees.student_id', '=', 'students.id')
        ->join('classes', 'students.class_id', '=', 'classes.id')
        ->select('classes.level', DB::raw('SUM(fees.amount_due) as total_outstanding'))
        ->where('fees.amount_due', '>', 0)
        ->groupBy('classes.level')
        ->orderByDesc('total_outstanding')
        ->get(),

      'aging_analysis' => [
        'current_term' => $this->getOutstandingByAge(0, 90),
        'overdue_30_60' => $this->getOutstandingByAge(30, 60),
        'overdue_60_90' => $this->getOutstandingByAge(60, 90),
        'overdue_90_plus' => $this->getOutstandingByAge(90, null),
      ],

      'high_risk_accounts' => [
        'students_high_debt' => Student::where('fees_balance', '>', config('monitoring.thresholds.high_debt_amount'))
          ->count(),
        'students_negative_trend' => $this->getStudentsWithNegativeTrend(),
      ],
    ];
  }

  private function getOutstandingByAge(?int $minDays, ?int $maxDays): float
  {
    $query = DB::table('fees')
      ->join('terms', 'fees.term_id', '=', 'terms.id')
      ->where('fees.amount_due', '>', 0);

    if ($minDays !== null) {
      $query->whereRaw('DATEDIFF(CURDATE(), terms.end_date) >= ?', [$minDays]);
    }

    if ($maxDays !== null) {
      $query->whereRaw('DATEDIFF(CURDATE(), terms.end_date) < ?', [$maxDays]);
    }

    return $query->sum('fees.amount_due') ?? 0;
  }

  private function getStudentsWithNegativeTrend(): int
  {
    return Student::where('fees_balance', '>', 0)
      ->whereHas('fees', function ($query) {
        $query->where('created_at', '>=', now()->subMonths(3))
          ->where('amount_due', '>', 0);
      })
      ->count();
  }

  /**
   * Payment Plans Analytics
   */
  public function getPaymentPlanMetrics(): array
  {
    return [
      'active_plans' => [
        'count' => PaymentPlan::where('status', 'active')->count(),
        'total_value' => PaymentPlan::where('status', 'active')->sum('total_amount'),
        'average_amount' => PaymentPlan::where('status', 'active')->avg('total_amount'),
      ],

      'health' => [
        'on_track' => $this->getPlansOnTrack(),
        'behind_schedule' => $this->getPlansBehindSchedule(),
        // Overdue = active plans where next_payment_due has passed
        'overdue_installments_count' => PaymentPlan::where('status', 'active')
          ->whereNotNull('next_payment_due')
          ->where('next_payment_due', '<', today())
          ->count(),
        'overdue_installments_value' => PaymentPlan::where('status', 'active')
          ->whereNotNull('next_payment_due')
          ->where('next_payment_due', '<', today())
          ->sum('installment_amount'),
      ],

      'status_distribution' => PaymentPlan::select('status', DB::raw('COUNT(*) as count'))
        ->groupBy('status')
        ->get(),

      'by_frequency' => PaymentPlan::select('installment_frequency', DB::raw('COUNT(*) as count'))
        ->groupBy('installment_frequency')
        ->get(),
    ];
  }

  private function getPlansOnTrack(): int
  {
    return PaymentPlan::where('status', 'active')
      ->whereRaw('amount_paid >= (total_amount * (DATEDIFF(CURDATE(), start_date) / DATEDIFF(end_date, start_date)))')
      ->count();
  }

  private function getPlansBehindSchedule(): int
  {
    return PaymentPlan::where('status', 'active')
      ->whereRaw('amount_paid < (total_amount * (DATEDIFF(CURDATE(), start_date) / DATEDIFF(end_date, start_date)))')
      ->count();
  }

  /**
   * Fees Structure & Adjustments
   */
  public function getFeeStructureMetrics(): array
  {
    $currentTerm = Term::where('is_current', 1)->first();

    return [
      'coverage' => [
        'terms_without_structures' => Term::whereDoesntHave('feesStructures')->count(),
        'incomplete_structures' => $this->getIncompleteStructures(),
      ],

      'adjustments' => [
        'total_this_term' => FeesAdjustment::when($currentTerm, function ($query) use ($currentTerm) {
          return $query->where('created_at', '>=', $currentTerm->start_date);
        })->count(),
        'by_type' => FeesAdjustment::select('adjustment_type', DB::raw('COUNT(*) as count'))
          ->groupBy('adjustment_type')
          ->get(),
        'most_adjusted_schools' => DB::table('fee_adjustments')
          ->join('schools', 'fee_adjustments.school_id', '=', 'schools.id')
          ->select('schools.name', DB::raw('COUNT(*) as adjustment_count'))
          ->groupBy('schools.id', 'schools.name')
          ->orderByDesc('adjustment_count')
          ->limit(5)
          ->get(),
        'net_impact' => $this->calculateNetAdjustmentImpact(),
      ],

      'scholar_types' => [
        'revenue_by_type' => DB::table('fees')
          ->join('fees_structures', 'fees.fees_structure_id', '=', 'fees_structures.id')
          ->select('fees_structures.scholar_type', DB::raw('SUM(fees.amount_paid) as revenue'))
          ->groupBy('fees_structures.scholar_type')
          ->get(),
        'distribution' => DB::table('fees_structures')
          ->select('scholar_type', DB::raw('COUNT(*) as count'))
          ->groupBy('scholar_type')
          ->get(),
      ],
    ];
  }

  private function getIncompleteStructures(): int
  {
    // Fees structures that don't cover all class levels in a school
    return 0; // Placeholder - would need more complex logic
  }

  private function calculateNetAdjustmentImpact(): float
  {
    $increments = FeesAdjustment::where('adjustment_type', 'increment')->sum('amount');
    $decrements = FeesAdjustment::where('adjustment_type', 'decrement')->sum('amount');

    return $increments - $decrements;
  }

  /**
   * Financial Anomalies
   */
  public function getAnomalyMetrics(): array
  {
    return [
      'transactions' => [
        'overpayments' => Fees::whereRaw('amount_paid > expected_amount * 1.2')->count(),
        'zero_payments' => Fees::where('amount_paid', 0)->count(),
        'potential_duplicates' => $this->findPotentialDuplicatePayments(),
      ],

      'balance_issues' => [
        'negative_dues' => Fees::where('amount_due', '<', 0)->count(),
        'students_with_excess' => Student::where('fees_balance', '<', 0)->count(),
        'total_excess_amount' => Fees::sum('excess_amount'),
      ],

      'refund_indicators' => [
        'students_needing_refunds' => Student::where('fees_balance', '<', 0)
          ->where('alumni', 0)
          ->count(),
        'alumni_with_balances' => Student::where('alumni', 1)
          ->where('fees_balance', '!=', 0)
          ->count(),
      ],
    ];
  }

  private function findPotentialDuplicatePayments(): int
  {
    return DB::table('fees')
      ->select('student_id', 'amount_paid', 'payment_date', DB::raw('COUNT(*) as count'))
      ->groupBy('student_id', 'amount_paid', 'payment_date')
      ->having('count', '>', 1)
      ->count();
  }

  /**
   * Financial Forecasting
   */
  public function getForecastingMetrics(): array
  {
    $currentTerm = Term::where('is_current', 1)->first();

    return [
      'expected_revenue' => [
        'this_term' => $currentTerm ? $this->calculateExpectedRevenue($currentTerm->id) : 0,
        'projected_shortfall' => $currentTerm ? $this->calculateProjectedShortfall($currentTerm->id) : 0,
      ],

      'cash_flow' => [
        'average_daily_collection' => $this->calculateAverageDailyCollection(),
        'next_month_projection' => $this->projectNextMonthCollections(),
      ],

      'seasonal_trends' => [
        'term_start_avg' => $this->getTermStartAverage(),
        'term_mid_avg' => $this->getTermMidAverage(),
        'term_end_avg' => $this->getTermEndAverage(),
      ],
    ];
  }

  private function calculateExpectedRevenue(int $termId): float
  {
    return FeesStructure::where('term_id', $termId)->sum('amount') ?? 0;
  }

  private function calculateProjectedShortfall(int $termId): float
  {
    $expected = $this->calculateExpectedRevenue($termId);
    $collected = Fees::where('term_id', $termId)->sum('amount_paid') ?? 0;

    return max(0, $expected - $collected);
  }

  private function calculateAverageDailyCollection(): float
  {
    $last30Days = Fees::where('payment_date', '>=', now()->subDays(30))->sum('amount_paid');
    return round($last30Days / 30, 2);
  }

  private function projectNextMonthCollections(): float
  {
    // Use correct columns: next_payment_due, installment_amount, status='active'
    return PaymentPlan::where('next_payment_due', '>=', now()->startOfMonth())
      ->where('next_payment_due', '<=', now()->addMonth()->endOfMonth())
      ->where('status', 'active')
      ->sum('installment_amount') ?? 0;
  }

  private function getTermStartAverage(): float
  {
    return 0; // Placeholder - would need historical term data analysis
  }

  private function getTermMidAverage(): float
  {
    return 0; // Placeholder
  }

  private function getTermEndAverage(): float
  {
    return 0; // Placeholder
  }
}
