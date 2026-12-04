<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\PaymentPlan;
use App\Models\Student;
use App\Models\Term;
use App\Services\fees\FeesCalculationService;
use Illuminate\Http\JsonResponse;
use Auth;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Log;

class PaymentController extends Controller
{


  /**
   * School-wide list of payment plans with search, status filter and headline counts.
   */
  public function index(Request $request): View
  {
    $schoolId = Auth::user()->school->id;
    $q = trim((string) $request->get('q', ''));
    $status = (string) $request->get('status', '');
    $statuses = ['active', 'overdue', 'paused', 'completed', 'cancelled'];
    if (!in_array($status, $statuses, true)) {
      $status = '';
    }

    $plans = PaymentPlan::forSchool($schoolId)
      ->with('student.class')
      ->when($q !== '', function ($query) use ($q) {
        $query->whereHas('student', fn ($s) => $s->where(function ($w) use ($q) {
          $w->where('first_name', 'like', "%{$q}%")
            ->orWhere('surname', 'like', "%{$q}%")
            ->orWhere('student_code', 'like', "%{$q}%")
            ->orWhereRaw("CONCAT_WS(' ', first_name, surname) LIKE ?", ["%{$q}%"])
            ->orWhereRaw("CONCAT_WS(' ', surname, first_name) LIKE ?", ["%{$q}%"]);
        }));
      })
      ->when($status === 'overdue', fn ($query) => $query->overdue())
      ->when($status !== '' && $status !== 'overdue', fn ($query) => $query->where('status', $status))
      ->orderByRaw("FIELD(status, 'active', 'paused', 'completed', 'cancelled')")
      ->orderBy('next_payment_due')
      ->latest('id')
      ->paginate(20)
      ->withQueryString();

    $base = PaymentPlan::forSchool($schoolId);
    $summary = [
      'active' => (clone $base)->where('status', 'active')->count(),
      'overdue' => (clone $base)->overdue()->count(),
      'completed' => (clone $base)->where('status', 'completed')->count(),
      'outstanding' => (float) (clone $base)->whereIn('status', ['active', 'paused'])
        ->selectRaw('COALESCE(SUM(GREATEST(total_amount - amount_paid, 0)), 0) as v')->value('v'),
    ];

    return view('content.payments.plans-index', compact('plans', 'summary', 'q', 'status', 'statuses'));
  }

  /**
   * Plans are created in a modal on the plans list; the old page link now opens it there.
   */
  public function showPlan(Request $request): RedirectResponse
  {
    return redirect()->route('payments.plans.index', array_filter([
      'new' => 1,
      'student_id' => $request->query('student_id'),
    ]));
  }



  /**
   * Outstanding balance for the payment plan form: the current term's live balance,
   * worked out the same way as the student profile.
   */
  public function studentBalance($student_id): JsonResponse
  {
    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)->findOrFail($student_id);
    $term = Term::where('school_id', $school->id)->where('is_current', true)->first();

    $balance = (float) ($student->fees_balance ?? 0);
    $expected = null;
    $paid = null;
    $credit = 0.0;

    if ($term) {
      try {
        $calc = app(FeesCalculationService::class)->calculateTermFees($student, $term);
        $balance = (float) ($calc['live_balance_due'] ?? 0);
        $expected = (float) ($calc['static_total_amount_due'] ?? 0);
        $paid = (float) ($calc['total_paid'] ?? 0);
        $credit = $balance <= 0 ? (float) ($calc['excess_carried_forward'] ?? 0) : 0.0;
      } catch (Exception $e) {
        Log::warning('Payment plan balance lookup failed', ['student_id' => $student->id, 'error' => $e->getMessage()]);
      }
    }

    return response()->json([
      'balance' => round(max($balance, 0), 2),
      'credit' => round(max($credit, 0), 2),
      'expected' => $expected,
      'paid' => $paid,
      'term' => $term ? \App\Services\Financial\FinancialAidService::termLabel($term) : null,
    ]);
  }

  public function studentPlan($student_id): View
  {
    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)->findOrFail($student_id);

    $existingPlans = PaymentPlan::forSchool($school->id)
      ->where('student_id', $student->id)
      ->orderBy('created_at', 'desc')
      ->get();

    return view('content.payments.student-plan', compact('student', 'existingPlans'));
  }



  public function createPlan(Request $request): RedirectResponse
  {
    $validated = $request->validate([
      'student_id' => 'required|exists:students,id',
      'total_amount' => 'required|numeric|gt:0',
      'installment_amount' => 'required|numeric|gt:0|lte:total_amount',
      'installment_frequency' => 'required|in:weekly,monthly,quarterly',
      'start_date' => 'required|date|after_or_equal:today',
      'notes' => 'nullable|string|max:500'
    ], [
      'student_id.required' => 'Pick a student.',
      'total_amount.gt' => 'The total must be more than zero.',
      'installment_amount.gt' => 'Each installment must be more than zero.',
      'installment_amount.lte' => 'Each installment can\'t be more than the total.',
      'start_date.after_or_equal' => 'The first payment can\'t be in the past.',
    ]);

    try {
      $school = Auth::user()->school;
      $student = Student::where('school_id', $school->id)->findOrFail($validated['student_id']);

      PaymentPlan::create([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'total_amount' => $validated['total_amount'],
        'installment_amount' => $validated['installment_amount'],
        'installment_frequency' => $validated['installment_frequency'],
        'start_date' => $validated['start_date'],
        'notes' => $validated['notes'],
        'status' => 'active',
        'created_by' => Auth::id()
      ]);

      Log::info('Payment plan created', ['student_id' => $student->id, 'user_id' => Auth::id()]);

      return redirect()->back()->with('success', 'Payment plan created successfully for ' . $student->first_name . ' ' . $student->surname);

    } catch (Exception $e) {
      Log::error('Error creating payment plan', ['error' => $e->getMessage(), 'student_id' => $validated['student_id']]);
      return redirect()->back()->withInput()->with('error', 'Failed to create payment plan. Please try again.');
    }
  }
}
