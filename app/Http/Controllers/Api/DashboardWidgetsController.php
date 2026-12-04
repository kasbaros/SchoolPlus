<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Term;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardWidgetsController extends Controller
{
  /**
   * Get recent fee payments for the activity feed
   */
  public function recentPayments(Request $request): JsonResponse
  {
    try {
      $schoolId = auth()->user()->school_id;
      $limit = min($request->get('limit', 8), 20);

      $cacheKey = "dashboard_recent_payments_{$schoolId}_{$limit}";

      $payments = Cache::remember($cacheKey, now()->addMinutes(2), function () use ($schoolId, $limit) {
        return DB::table('fees_payments as fp')
          ->join('students as s', 'fp.student_id', '=', 's.id')
          ->leftJoin('classes as c', 's.class_id', '=', 'c.id')
          ->where('s.school_id', $schoolId)
          ->select([
            'fp.id',
            'fp.amount',
            'fp.payment_method',
            'fp.created_at',
            DB::raw("CONCAT(s.first_name, ' ', s.surname) as student_name"),
            'c.name as class_name'
          ])
          ->orderBy('fp.created_at', 'desc')
          ->limit($limit)
          ->get()
          ->map(function ($payment) {
            $payment->time_ago = Carbon::parse($payment->created_at)->diffForHumans();
            return $payment;
          });
      });

      return response()->json([
        'success' => true,
        'payments' => $payments
      ]);
    } catch (Exception $e) {
      Log::error('Dashboard recent payments error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load recent payments',
        'payments' => []
      ], 500);
    }
  }

  /**
   * Get fee type breakdown summary for dashboard widget
   */
  public function feeTypeSummary(): JsonResponse
  {
    try {
      $schoolId = auth()->user()->school_id;
      $cacheKey = "dashboard_fee_type_summary_{$schoolId}";

      $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($schoolId) {
        // Get current term
        $currentTerm = Term::where('school_id', $schoolId)
          ->where('is_current', 1)
          ->first();

        if (!$currentTerm) {
          return null;
        }

        // Get fee components grouped by type
        $breakdown = DB::table('fee_components as fc')
          ->join('fees_structures as fs', 'fc.fees_structure_id', '=', 'fs.id')
          ->where('fs.school_id', $schoolId)
          ->where('fs.term_id', $currentTerm->id)
          ->where('fc.is_active', 1)
          ->select([
            'fc.type',
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(fc.amount) as total')
          ])
          ->groupBy('fc.type')
          ->orderByDesc('total')
          ->get();

        $grandTotal = $breakdown->sum('total');

        $typeLabels = [
          'tuition' => 'Tuition',
          'boarding' => 'Boarding',
          'transport' => 'Transport',
          'uniform' => 'Uniform',
          'meals' => 'Meals',
          'books' => 'Books & Materials',
          'exam' => 'Examination',
          'activity' => 'Activities',
          'development' => 'Development',
          'pta' => 'PTA',
          'other' => 'Other'
        ];

        return [
          'breakdown' => $breakdown->map(function ($item) use ($grandTotal, $typeLabels) {
            return [
              'type' => $item->type,
              'type_label' => $typeLabels[$item->type] ?? ucfirst($item->type),
              'count' => $item->count,
              'total' => $item->total,
              'percentage' => $grandTotal > 0 ? round(($item->total / $grandTotal) * 100, 1) : 0
            ];
          }),
          'total' => $grandTotal
        ];
      });

      return response()->json([
        'success' => true,
        'data' => $data
      ]);
    } catch (Exception $e) {
      Log::error('Dashboard fee type summary error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load fee type breakdown'
      ], 500);
    }
  }

  /**
   * Get aged receivables summary for dashboard widget
   */
  public function agedReceivablesSummary(): JsonResponse
  {
    try {
      $schoolId = auth()->user()->school_id;
      $cacheKey = "dashboard_aged_receivables_{$schoolId}";

      $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($schoolId) {
        $now = Carbon::now();

        // Get all active students with outstanding balances
        $students = DB::table('students as s')
          ->join('fees as f', 's.id', '=', 'f.student_id')
          ->leftJoin('classes as c', 's.class_id', '=', 'c.id')
          ->where('s.school_id', $schoolId)
          ->where('s.deactivated', 0)
          ->where('f.amount_due', '>', 0)
          ->select([
            's.id',
            'f.amount_due',
            'f.updated_at as last_activity'
          ])
          ->get();

        // Initialize buckets
        $buckets = [
          'current' => ['amount' => 0, 'students' => 0],
          '31-60' => ['amount' => 0, 'students' => 0],
          '61-90' => ['amount' => 0, 'students' => 0],
          '91-120' => ['amount' => 0, 'students' => 0],
          'over_120' => ['amount' => 0, 'students' => 0]
        ];

        $highRiskCount = 0;

        foreach ($students as $student) {
          $daysPastDue = $now->diffInDays(Carbon::parse($student->last_activity));
          $amount = $student->amount_due;

          if ($daysPastDue <= 30) {
            $buckets['current']['amount'] += $amount;
            $buckets['current']['students']++;
          } elseif ($daysPastDue <= 60) {
            $buckets['31-60']['amount'] += $amount;
            $buckets['31-60']['students']++;
          } elseif ($daysPastDue <= 90) {
            $buckets['61-90']['amount'] += $amount;
            $buckets['61-90']['students']++;
          } elseif ($daysPastDue <= 120) {
            $buckets['91-120']['amount'] += $amount;
            $buckets['91-120']['students']++;
            $highRiskCount++;
          } else {
            $buckets['over_120']['amount'] += $amount;
            $buckets['over_120']['students']++;
            $highRiskCount++;
          }
        }

        return [
          'buckets' => $buckets,
          'total_outstanding' => array_sum(array_column($buckets, 'amount')),
          'total_students' => array_sum(array_column($buckets, 'students')),
          'high_risk_count' => $highRiskCount
        ];
      });

      return response()->json([
        'success' => true,
        'data' => $data
      ]);
    } catch (Exception $e) {
      Log::error('Dashboard aged receivables error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load aged receivables'
      ], 500);
    }
  }

  /**
   * Get payment methods breakdown
   */
  public function paymentMethodsBreakdown(): JsonResponse
  {
    try {
      $schoolId = auth()->user()->school_id;
      $cacheKey = "dashboard_payment_methods_{$schoolId}";

      $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($schoolId) {
        $currentTerm = Term::where('school_id', $schoolId)
          ->where('is_current', 1)
          ->first();

        if (!$currentTerm) {
          return null;
        }

        $breakdown = DB::table('fees_payments as fp')
          ->join('students as s', 'fp.student_id', '=', 's.id')
          ->where('s.school_id', $schoolId)
          ->where('fp.term_id', $currentTerm->id)
          ->select([
            'fp.payment_method',
            DB::raw('SUM(fp.amount) as total'),
            DB::raw('COUNT(*) as count')
          ])
          ->groupBy('fp.payment_method')
          ->get();

        $grandTotal = $breakdown->sum('total');

        $methods = [
          'cash' => ['total' => 0, 'count' => 0, 'percentage' => 0],
          'mobile_money' => ['total' => 0, 'count' => 0, 'percentage' => 0],
          'bank' => ['total' => 0, 'count' => 0, 'percentage' => 0]
        ];

        foreach ($breakdown as $item) {
          $method = strtolower($item->payment_method ?? 'cash');
          if (str_contains($method, 'mobile') || str_contains($method, 'momo') || str_contains($method, 'airtel')) {
            $methods['mobile_money']['total'] += $item->total;
            $methods['mobile_money']['count'] += $item->count;
          } elseif (str_contains($method, 'bank') || str_contains($method, 'transfer')) {
            $methods['bank']['total'] += $item->total;
            $methods['bank']['count'] += $item->count;
          } else {
            $methods['cash']['total'] += $item->total;
            $methods['cash']['count'] += $item->count;
          }
        }

        foreach ($methods as $key => $method) {
          $methods[$key]['percentage'] = $grandTotal > 0
            ? round(($method['total'] / $grandTotal) * 100, 1)
            : 0;
        }

        return [
          'methods' => $methods,
          'total' => $grandTotal
        ];
      });

      return response()->json([
        'success' => true,
        'data' => $data
      ]);
    } catch (Exception $e) {
      Log::error('Dashboard payment methods error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load payment methods'
      ], 500);
    }
  }

  /**
   * Get term comparison data
   */
  public function termComparison(): JsonResponse
  {
    try {
      $schoolId = auth()->user()->school_id;
      $cacheKey = "dashboard_term_comparison_{$schoolId}";

      $data = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($schoolId) {
        // Get current academic year's terms
        $terms = Term::where('school_id', $schoolId)
          ->orderBy('start_date', 'asc')
          ->limit(3)
          ->get();

        $comparison = [];

        foreach ($terms as $index => $term) {
          $collected = DB::table('fees_payments as fp')
            ->join('students as s', 'fp.student_id', '=', 's.id')
            ->where('s.school_id', $schoolId)
            ->where('fp.term_id', $term->id)
            ->sum('fp.amount');

          $comparison[] = [
            'term_id' => $term->id,
            'term_name' => $term->name,
            'is_current' => $term->is_current,
            'collected' => $collected,
            'change_percentage' => 0
          ];
        }

        // Calculate change percentages
        for ($i = 1; $i < count($comparison); $i++) {
          $prev = $comparison[$i - 1]['collected'];
          $current = $comparison[$i]['collected'];
          if ($prev > 0) {
            $comparison[$i]['change_percentage'] = round((($current - $prev) / $prev) * 100, 1);
          }
        }

        return $comparison;
      });

      return response()->json([
        'success' => true,
        'data' => $data
      ]);
    } catch (Exception $e) {
      Log::error('Dashboard term comparison error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load term comparison'
      ], 500);
    }
  }

  /**
   * Get discount/scholarship impact data
   */
  public function discountImpact(): JsonResponse
  {
    try {
      $schoolId = auth()->user()->school_id;
      $cacheKey = "dashboard_discount_impact_{$schoolId}";

      $data = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($schoolId) {
        $currentTerm = Term::where('school_id', $schoolId)
          ->where('is_current', 1)
          ->first();

        if (!$currentTerm) {
          return null;
        }

        // Get discount data from student_discounts or fees table
        $discounts = DB::table('student_discounts as sd')
          ->join('students as s', 'sd.student_id', '=', 's.id')
          ->where('s.school_id', $schoolId)
          ->where('sd.term_id', $currentTerm->id)
          ->select([
            'sd.discount_type',
            DB::raw('SUM(sd.amount) as total'),
            DB::raw('COUNT(DISTINCT sd.student_id) as student_count')
          ])
          ->groupBy('sd.discount_type')
          ->get();

        $totalDiscounts = 0;
        $discountStudents = 0;
        $totalScholarships = 0;
        $scholarshipStudents = 0;

        foreach ($discounts as $discount) {
          if (str_contains(strtolower($discount->discount_type ?? ''), 'scholarship')) {
            $totalScholarships += $discount->total;
            $scholarshipStudents += $discount->student_count;
          } else {
            $totalDiscounts += $discount->total;
            $discountStudents += $discount->student_count;
          }
        }

        // Get expected revenue
        $expectedRevenue = DB::table('fees')
          ->join('students as s', 'fees.student_id', '=', 's.id')
          ->where('s.school_id', $schoolId)
          ->where('fees.term_id', $currentTerm->id)
          ->sum('fees.expected_amount');

        $totalImpact = $totalDiscounts + $totalScholarships;
        $impactPercentage = $expectedRevenue > 0
          ? round(($totalImpact / $expectedRevenue) * 100, 1)
          : 0;

        return [
          'discounts' => [
            'total' => $totalDiscounts,
            'students' => $discountStudents
          ],
          'scholarships' => [
            'total' => $totalScholarships,
            'students' => $scholarshipStudents
          ],
          'expected_revenue' => $expectedRevenue,
          'total_impact' => $totalImpact,
          'impact_percentage' => $impactPercentage
        ];
      });

      return response()->json([
        'success' => true,
        'data' => $data
      ]);
    } catch (Exception $e) {
      Log::error('Dashboard discount impact error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load discount impact'
      ], 500);
    }
  }

  /**
   * Get collection trend data for last N days
   */
  public function collectionTrend(Request $request): JsonResponse
  {
    try {
      $schoolId = auth()->user()->school_id;
      $days = min($request->get('days', 30), 90);
      $cacheKey = "dashboard_collection_trend_{$schoolId}_{$days}";

      $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($schoolId, $days) {
        $startDate = Carbon::now()->subDays($days)->startOfDay();

        $collections = DB::table('fees_payments as fp')
          ->join('students as s', 'fp.student_id', '=', 's.id')
          ->where('s.school_id', $schoolId)
          ->where('fp.created_at', '>=', $startDate)
          ->select([
            DB::raw('DATE(fp.created_at) as date'),
            DB::raw('SUM(fp.amount) as total')
          ])
          ->groupBy(DB::raw('DATE(fp.created_at)'))
          ->orderBy('date', 'asc')
          ->get()
          ->keyBy('date');

        // Fill in missing dates with zero
        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
          $date = Carbon::now()->subDays($i)->format('Y-m-d');
          $trend[] = [
            'date' => $date,
            'label' => Carbon::parse($date)->format('M j'),
            'total' => $collections->get($date)->total ?? 0
          ];
        }

        return $trend;
      });

      return response()->json([
        'success' => true,
        'data' => $data
      ]);
    } catch (Exception $e) {
      Log::error('Dashboard collection trend error: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load collection trend'
      ], 500);
    }
  }
}
