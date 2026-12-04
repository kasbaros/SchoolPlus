<?php

namespace App\Http\Controllers\others;

use App\Exceptions\FeesCalculationException;
use App\Exports\StatementsExport;
use App\Http\Controllers\Controller;
use App\Models\Fees;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Models\TermFeesHistory;
use App\Services\fees\FeesCacheService;
use App\Services\fees\FeesCalculationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Spatie\Browsershot\Browsershot;

class StudentStatementController extends Controller
{
  protected FeesCalculationService $feesService;

  public function __construct(FeesCalculationService $feesService)
  {
    $this->feesService = $feesService;
  }


  public function index(Request $request, $studentId): View|\Illuminate\Foundation\Application|Factory|RedirectResponse|Application
  {
    if ($request->has('student_search')) {
      $searchTerm = $request->input('student_search');
      $foundStudent = Student::where('first_name', 'LIKE', "%{$searchTerm}%")
        ->orWhere('surname', 'LIKE', "%{$searchTerm}%")
        ->orWhere('student_code', 'LIKE', "%{$searchTerm}%")
        ->orWhere('legacy_code', 'LIKE', "%{$searchTerm}%")
        ->first();

      if ($foundStudent) {
        return redirect()->route('students.statements', ['student' => $foundStudent->id]);
      }

      return redirect()->back()->with('error', 'Student not found. Please try a different search term.');
    }

    $student = Student::findOrFail($studentId);

    $search = $request->input('search', '');
    $terms = Term::all();

    $sortColumn = $request->input('sort', 'transaction_date');
    $sortDirection = $request->input('direction', 'asc');

    $dateFrom = $request->input('date_from');
    $dateTo = $request->input('date_to');
    $transactionType = $request->input('transaction_type');
    $termId = $request->input('term');

    $currentTerm = $termId ? Term::find($termId) : $this->feesService->getCurrentTerm($student->school_id);

    // CRITICAL FIX: Recalculate balances when page loads if TERM_TRANSITION exists for current term
    if ($currentTerm) {
      $this->ensureBalancesAreCorrect($studentId, $currentTerm);
    }

    $statements = StudentStatement::where('student_id', $studentId)
      ->when($search, function ($query, $search) {
        return $query->where('transaction_type', 'like', "%{$search}%")
          ->orWhere('narration', 'like', "%{$search}%");
      })
      ->when($dateFrom, function ($query, $dateFrom) {
        return $query->where('transaction_date', '>=', $dateFrom);
      })
      ->when($dateTo, function ($query, $dateTo) {
        return $query->where('transaction_date', '<=', $dateTo);
      })
      ->when($transactionType, function ($query, $transactionType) {
        return $query->where('transaction_type', $transactionType);
      })
      ->when($termId, function ($query, $termId) {
        return $query->where('term_id', $termId);
      })
      ->orderBy($sortColumn, $sortDirection)
      ->paginate(10);

    // Calculate summary directly from student statements (source of truth)
    $summaryCalculations = $this->calculateSummaryFromStatements($studentId, $request);

    $totalBilled = $summaryCalculations['total_billed'];
    $totalPaid = $summaryCalculations['total_paid'];
    $currentBalance = $summaryCalculations['current_balance'];

    // Create termFees array for backward compatibility with the view
    $termFees = [
      'static_total_amount_due' => $totalBilled,
      'total_paid' => $totalPaid,
      'live_balance_due' => $currentBalance,
    ];

    $currentTermStart = $currentTerm?->term_start_date;
    $currentTermEnd = $currentTerm?->term_end_date;

    $paymentProgress = $totalBilled > 0 ? ($totalPaid / $totalBilled) * 100 : 0;

    return view('content.studentStatements.index', compact(
      'statements',
      'search',
      'currentBalance',
      'totalPaid',
      'totalBilled',
      'termFees',
      'paymentProgress',
      'currentTermStart',
      'currentTermEnd',
      'terms',
      'dateFrom',
      'dateTo',
      'transactionType',
      'termId',
      'sortColumn',
      'sortDirection',
      'student'
    ));
  }

  /**
   * Ensure balances are correct by recalculating from the beginning chronologically
   * This is called automatically when the statements page loads
   *
   * CRITICAL FIX: Now properly handles statements that were created with dates
   * BEFORE term fees statements. All balances are recalculated in strict chronological order.
   */
  private function ensureBalancesAreCorrect(int $studentId, Term $currentTerm): void
  {
    try {
      // Get ALL statements for this term, ordered STRICTLY by date then by ID
      $statements = StudentStatement::where('student_id', $studentId)
        ->where('term_id', $currentTerm->id)
        ->orderBy('transaction_date', 'asc')
        ->orderBy('id', 'asc')
        ->get();

      if ($statements->isEmpty()) {
        return;
      }

      // Recalculate running balance from scratch in chronological order
      // Starting balance is 0 - any carry forward should be represented by a statement
      $runningBalance = 0.0;
      $needsUpdate = false;
      $updatedStatements = [];

      foreach ($statements as $statement) {
        // Calculate running balance based on transaction type
        if ($statement->transaction_type === 'debit') {
          $runningBalance += (float)$statement->amount;
        } else {
          $runningBalance -= (float)$statement->amount;
        }

        // Ensure balance is never negative
        $expectedBalance = max($runningBalance, 0);

        // Only update if balance is wrong (with floating point tolerance)
        if (abs((float)$statement->balance - $expectedBalance) > 0.01) {
          $oldBalance = $statement->balance;
          $statement->balance = $expectedBalance;
          $statement->save();
          $needsUpdate = true;

          $updatedStatements[] = [
            'id' => $statement->id,
            'reference' => $statement->reference,
            'transaction_date' => $statement->transaction_date,
            'old_balance' => $oldBalance,
            'new_balance' => $expectedBalance,
          ];
        }
      }

      if ($needsUpdate) {
        Log::info('Auto-corrected statement balances on page load', [
          'student_id' => $studentId,
          'term_id' => $currentTerm->id,
          'final_balance' => $runningBalance,
          'statements_updated' => count($updatedStatements),
          'details' => $updatedStatements,
        ]);

        // Update Fees record with correct balance
        $this->updateFeesRecordBalance($studentId, $currentTerm->id, max($runningBalance, 0));

        // Clear cache for this student
        $student = Student::find($studentId);
        if ($student) {
          app(FeesCacheService::class)->handleBatchOperation($student->school_id, [$studentId]);
        }
      }
    } catch (Exception $e) {
      Log::error('Failed to ensure balances are correct', [
        'student_id' => $studentId,
        'term_id' => $currentTerm->id,
        'error' => $e->getMessage()
      ]);
      // Don't throw - just log and continue
    }
  }

  /**
   * Update the Fees record with the correct balance
   */
  private function updateFeesRecordBalance(int $studentId, int $termId, float $balance): void
  {
    $fees = Fees::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->first();

    if ($fees) {
      // Calculate total debits for expected_amount
      $totalDebits = StudentStatement::where('student_id', $studentId)
        ->where('term_id', $termId)
        ->where('transaction_type', 'debit')
        ->sum('amount');

      $fees->update([
        'amount_due' => $balance,
        'expected_amount' => $totalDebits,
      ]);
    }
  }

  /**
   * Calculate summary totals directly from student statements (source of truth)
   */
  private function calculateSummaryFromStatements(int $studentId, Request $request): array
  {
    // Build query for statements based on filters
    $statementsQuery = StudentStatement::where('student_id', $studentId);

    // Apply the same filters as the main statements query
    if ($request->filled('date_from')) {
      $statementsQuery->where('transaction_date', '>=', $request->input('date_from'));
    }
    if ($request->filled('date_to')) {
      $statementsQuery->where('transaction_date', '<=', $request->input('date_to'));
    }
    if ($request->filled('transaction_type')) {
      $statementsQuery->where('transaction_type', $request->input('transaction_type'));
    }
    if ($request->filled('term')) {
      $statementsQuery->where('term_id', $request->input('term'));
    }

    // Get all matching statements ordered by date
    $statements = $statementsQuery->orderBy('transaction_date', 'asc')
      ->orderBy('id', 'asc')
      ->get();

    if ($statements->isEmpty()) {
      return [
        'total_billed' => 0,
        'total_paid' => 0,
        'current_balance' => 0,
      ];
    }

    // FIXED: Calculate Total Billed from debit transactions only
    $totalBilled = $statements->where('transaction_type', 'debit')->sum('amount');

    // FIXED: Calculate Total Paid from credits, excluding EXCESS_APPLICATION
    $totalPaid = $statements->where('transaction_type', 'credit')
      ->filter(function ($statement) {
        // Exclude excess applications - they're not actual payments
        return !str_contains($statement->reference, 'EXCESS_APPLICATION');
      })
      ->sum('amount');

    // Get the current balance from the latest statement
    $latestStatement = $statements->last();
    $currentBalance = $latestStatement ? $latestStatement->balance : 0;

    // If no filters are applied, default summaries to the current term (to match "Invoiced amount for this term")
    $hasFilters = $request->filled(['date_from', 'date_to', 'transaction_type', 'term']);

    if (!$hasFilters) {
      $student = Student::find($studentId);
      $currentTerm = $student ? $this->feesService->getCurrentTerm($student->school_id) : null;

      if ($currentTerm) {
        // Re-scope to current term only
        $termStatements = StudentStatement::where('student_id', $studentId)
          ->where('term_id', $currentTerm->id)
          ->orderBy('transaction_date', 'asc')
          ->orderBy('id', 'asc')
          ->get();

        // Compute term-scoped totals
        $totalBilled = $termStatements->where('transaction_type', 'debit')->sum('amount');
        $totalPaid = $termStatements->where('transaction_type', 'credit')
          ->filter(function ($statement) {
            return !str_contains($statement->reference, 'EXCESS_APPLICATION');
          })
          ->sum('amount');

        $latestTermStatement = $termStatements->last();
        $currentBalance = $latestTermStatement ? $latestTermStatement->balance : 0;
      } else {
        // Fallback to overall if current term cannot be determined
        $latestOverall = StudentStatement::where('student_id', $studentId)
          ->orderBy('transaction_date', 'desc')
          ->orderBy('id', 'desc')
          ->first();
        $currentBalance = $latestOverall ? $latestOverall->balance : 0;

        $totalBilled = StudentStatement::where('student_id', $studentId)
          ->where('transaction_type', 'debit')
          ->sum('amount');

        $totalPaid = StudentStatement::where('student_id', $studentId)
          ->where('transaction_type', 'credit')
          ->where('reference', 'not like', '%EXCESS_APPLICATION%')
          ->sum('amount');
      }
    }

    Log::info('Statement summary calculated', [
      'student_id' => $studentId,
      'total_billed' => $totalBilled,
      'total_paid' => $totalPaid,
      'current_balance' => $currentBalance,
      'has_filters' => $hasFilters,
      'statement_count' => $statements->count()
    ]);

    return [
      'total_billed' => $totalBilled,
      'total_paid' => $totalPaid,
      'current_balance' => $currentBalance,
    ];
  }

  /**
   * FIXED: Print statements with correct balance calculations
   */
  public function printStatements(Request $request, $studentId): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $user = Auth::user();
    $student = Student::findOrFail($studentId);
    $school = $user->school;

    // ?term= must belong to the student's school; anything else falls back to the current term.
    $term = $request->filled('term')
      ? Term::withoutGlobalScopes()->where('school_id', $student->school_id)->find($request->term)
      : null;
    $term ??= $this->feesService->getCurrentTerm($student->school_id);

    $termOptions = Term::withoutGlobalScopes()
      ->where('school_id', $student->school_id)
      ->orderByDesc('start_date')
      ->get(['id', 'type', 'academic_year', 'is_current', 'start_date', 'end_date']);

    $query = DB::table('student_statements')
      ->where('student_id', $studentId)
      ->orderBy('transaction_date')
      ->orderBy('id');

    if ($request->has('date_from') && $request->has('date_to')) {
      $query->whereBetween('transaction_date', [$request->date_from, $request->date_to]);
    }

    if ($request->has('transaction_type') && $request->transaction_type != '') {
      $query->where('transaction_type', $request->transaction_type);
    }

    if ($term) {
      $query->where('term_id', $term->id);
    }

    $statementData = $query->get();

    $totalPaid = 0;
    $totalDue = 0;
    $currentBalance = 0;
    $termFees = [];

    if ($term) {
      try {
        $termFees = $this->feesService->calculateTermFees($student, $term);
        $totalPaid = $termFees['total_paid'] ?? 0;
        $totalDue = $termFees['static_total_amount_due'] ?? 0;
        $currentBalance = $termFees['live_balance_due'] ?? 0;
        Log::debug('Term fees for printStatements', [
          'student_id' => $studentId,
          'termFees' => $termFees
        ]);
      } catch (FeesCalculationException $e) {
        Log::error('Fees calculation failed in printStatements', [
          'student_id' => $studentId,
          'error' => $e->getMessage()
        ]);
        return redirect()->back()->with('error', 'Unable to calculate fees: ' . $e->getMessage());
      }
    }

    // FIXED: Properly calculate running balance for all statements
    $runningBalance = 0;

    foreach ($statementData as $statement) {
      $statement->balance_before = $runningBalance;

      // Update running balance based on transaction type
      if ($statement->transaction_type === 'debit') {
        $runningBalance += $statement->amount;
      } else { // credit
        $runningBalance -= $statement->amount;
      }

      $statement->current_balance = $runningBalance;
    }

    // Final balance should match the term fees calculation if available
    if ($statementData->isNotEmpty() && $term && isset($termFees['live_balance_due'])) {
      $statementData->last()->current_balance = $termFees['live_balance_due'];
    }

    $latestFeesRecord = Fees::where('student_id', $studentId)->latest('updated_at')->first();
    $feesHistoricalRecord = TermFeesHistory::where('student_id', $studentId)->latest('updated_at')->first();

    $prevBalance = $statementData->isNotEmpty() && $statementData->count() > 1
      ? $statementData[$statementData->count() - 2]->current_balance
      : 0;

    return view('content.studentStatements.feesReport', compact(
      'statementData',
      'student',
      'totalPaid',
      'totalDue',
      'currentBalance',
      'latestFeesRecord',
      'feesHistoricalRecord',
      'prevBalance',
      'school',
      'term',
      'termOptions',
      'termFees'
    ));
  }

  public function exportStatements(Student $student, $format)
  {
    $term = request('term') ? Term::find(request('term')) : $this->feesService->getCurrentTerm($student->school_id);

    $statements = $student->statements()->where(function ($query) {
      if ($dateFrom = request('date_from')) {
        $query->where('transaction_date', '>=', $dateFrom);
      }
      if ($dateTo = request('date_to')) {
        $query->where('transaction_date', '<=', $dateTo);
      }
      if ($transactionType = request('transaction_type')) {
        $query->where('transaction_type', $transactionType);
      }
      if ($term = request('term')) {
        $query->where('term_id', $term);
      }
    })->get();

    $totalFees = 0;
    $paidAmount = 0;
    $outstandingBalance = 0;
    if ($term) {
      try {
        $termFees = $this->feesService->calculateTermFees($student, $term);
        $totalFees = $termFees['static_total_amount_due'] ?? 0;
        $paidAmount = $termFees['total_paid'] ?? 0;
        $outstandingBalance = $termFees['live_balance_due'] ?? 0;
      } catch (FeesCalculationException $e) {
        Log::error('Fees calculation failed in exportStatements', ['student_id' => $student->id, 'error' => $e->getMessage()]);
        return redirect()->back()->with('error', 'Unable to calculate fees: ' . $e->getMessage());
      }
    }

    if ($format === 'pdf') {
      $html = View::make('exports.statement', compact('student', 'statements', 'totalFees', 'paidAmount', 'outstandingBalance'))->render();

      $pdfPath = storage_path('app/public/student-fees-statement.pdf');

      Browsershot::html($html)
        ->setNodeBinary('/usr/bin/node')
        ->setNpmBinary('/usr/bin/npm')
        ->waitUntilNetworkIdle()
        ->save($pdfPath);

      return response()->download($pdfPath);
    } elseif ($format === 'excel') {
      return Excel::download(new StatementsExport($student, $statements, $totalFees, $paidAmount, $outstandingBalance), 'student-fees-statement.xlsx');
    } else {
      abort(404, 'Format not supported');
    }
  }

  public function download($studentId): Response
  {
    $student = Student::findOrFail($studentId);
    $statements = StudentStatement::where('student_id', $studentId)->get();
    $currentTerm = $this->feesService->getCurrentTerm($student->school_id);

    $termFees = [];
    try {
      if ($currentTerm) {
        $termFees = $this->feesService->calculateTermFees($student, $currentTerm);
      }
    } catch (FeesCalculationException $e) {
      Log::error('Fees calculation failed in download', ['student_id' => $studentId, 'error' => $e->getMessage()]);
      return redirect()->back()->with('error', 'Unable to calculate fees: ' . $e->getMessage());
    }

    $pdf = PDF::loadView('content.studentStatements.viewStudentStatementPDF', compact('student', 'statements', 'termFees'));
    return $pdf->download('student_statement.pdf');
  }

  public function searchStudents(Request $request)
  {
    $searchTerm = $request->input('search_term', '');
    Log::info('Search term received:', ['search_term' => $searchTerm]);

    if (empty($searchTerm) || strlen($searchTerm) < 2) {
      return response()->json([]);
    }

    try {
      $students = Student::where('first_name', 'LIKE', "%{$searchTerm}%")
        ->orWhere('surname', 'LIKE', "%{$searchTerm}%")
        ->orWhere('student_code', 'LIKE', "%{$searchTerm}%")
        ->orWhere('legacy_code', 'LIKE', "%{$searchTerm}%")
        ->select('id', 'first_name', 'surname', 'student_code', 'legacy_code')
        ->take(10)
        ->get();

      Log::info('Search results:', ['students' => $students->toArray()]);

      $results = $students->map(function ($student) {
        return [
          'id' => $student->id,
          'name' => $student->first_name . ' ' . $student->surname,
          'student_code' => $student->student_code ?: $student->legacy_code,
          'url' => route('students.statements', ['student' => $student->id]),
        ];
      });

      return response()->json($results);
    } catch (Exception $e) {
      Log::error('Student search failed:', ['error' => $e->getMessage()]);
      return response()->json(['error' => 'Search failed'], 500);
    }
  }

  public function generateReport(Request $request, Student $student): View|\Illuminate\Foundation\Application|Factory|RedirectResponse|Application
  {
    $validated = $request->validate([
      'report_type' => 'required|string|in:detailed,summary,outstanding',
      'report_format' => 'required|string|in:pdf,excel',
      'date_from' => 'required|date',
      'date_to' => 'required|date',
      'include_transactions' => 'sometimes|boolean',
    ]);

    $term = $request->has('term') && $request->term ? Term::find($request->term) : $this->feesService->getCurrentTerm($student->school_id);

    $statements = $student->statements()
      ->whereBetween('transaction_date', [$validated['date_from'], $validated['date_to']])
      ->when($validated['report_type'] === 'outstanding', function ($query) {
        return $query->where('balance', '>', 0);
      })
      ->get();

    $totalBilled = 0;
    $totalPaid = 0;
    $currentBalance = 0;
    $paymentProgress = 0;
    if ($term) {
      try {
        $termFees = $this->feesService->calculateTermFees($student, $term);
        $totalBilled = $termFees['static_total_amount_due'] ?? 0;
        $totalPaid = $termFees['total_paid'] ?? 0;
        $currentBalance = $termFees['live_balance_due'] ?? 0;
        $paymentProgress = $totalBilled > 0 ? ($totalPaid / $totalBilled) * 100 : 0;
      } catch (FeesCalculationException $e) {
        Log::error('Fees calculation failed in generateReport', ['student_id' => $student->id, 'error' => $e->getMessage()]);
        return redirect()->back()->with('error', 'Unable to calculate fees: ' . $e->getMessage());
      }
    }

    $exportUrl = '';
    DB::beginTransaction();
    try {
      if ($validated['report_format'] === 'pdf') {
        $pdf = PDF::loadView('path.to.your.pdf.view', compact('student', 'statements', 'totalBilled', 'totalPaid', 'currentBalance', 'paymentProgress'));
        $path = 'reports/student-fees-report.pdf';
        $pdf->save(storage_path("app/public/{$path}"));
        $exportUrl = asset("storage/{$path}");
      } elseif ($validated['report_format'] === 'excel') {
        $path = 'reports/student-fees-report.xlsx';
        Excel::store(new StatementsExport($student, $statements, $totalBilled, $totalPaid, $currentBalance), $path, 'public');
        $exportUrl = asset("storage/{$path}");
      } else {
        throw new RuntimeException('Unsupported report format');
      }

      DB::commit();
    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Report generation failed', ['student_id' => $student->id, 'error' => $e->getMessage()]);
      return redirect()->back()->with('error', 'There was an error generating the report: ' . $e->getMessage());
    }

    return view('content.studentStatements.feesReport', compact('student', 'statements', 'totalBilled', 'totalPaid', 'currentBalance', 'paymentProgress', 'exportUrl'));
  }

  /**
   * Repair student statements by removing duplicates and recalculating balances
   * This is useful for fixing corrupted data
   */
  public function repairStatements(Request $request, int $studentId): RedirectResponse
  {
    $student = Student::findOrFail($studentId);
    $currentTerm = $this->feesService->getCurrentTerm($student->school_id);

    if (!$currentTerm) {
      return redirect()->back()->with('error', 'No active term found.');
    }

    try {
      DB::beginTransaction();

      // Step 1: Remove duplicate BULK_ADJUSTMENT_CUSTOM statements
      $duplicatesRemoved = $this->removeDuplicateStatements($studentId, $currentTerm->id);

      // Step 2: Recalculate all balances chronologically
      $this->recalculateAllBalances($studentId, $currentTerm->id);

      // Step 3: Update the fees record
      $this->updateFeesRecordBalance($studentId, $currentTerm->id,
        $this->getLatestBalance($studentId, $currentTerm->id)
      );

      DB::commit();

      $message = "Statements repaired successfully.";
      if ($duplicatesRemoved > 0) {
        $message .= " Removed {$duplicatesRemoved} duplicate statement(s).";
      }

      return redirect()->back()->with('success', $message);

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Failed to repair statements', [
        'student_id' => $studentId,
        'error' => $e->getMessage()
      ]);
      return redirect()->back()->with('error', 'Failed to repair statements: ' . $e->getMessage());
    }
  }

  /**
   * Remove duplicate BULK_ADJUSTMENT statements (same date, amount, type)
   */
  private function removeDuplicateStatements(int $studentId, int $termId): int
  {
    // Find potential duplicates: same student, term, reference pattern, date, amount, type
    $duplicateGroups = StudentStatement::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->where(function ($query) {
        $query->where('reference', 'BULK_ADJUSTMENT_CUSTOM')
          ->orWhere('reference', 'like', 'BULK_FEES_ADJUSTMENT_%');
      })
      ->select('transaction_date', 'amount', 'transaction_type', 'reference', DB::raw('COUNT(*) as cnt'), DB::raw('MIN(id) as keep_id'))
      ->groupBy('transaction_date', 'amount', 'transaction_type', 'reference')
      ->having('cnt', '>', 1)
      ->get();

    $totalRemoved = 0;

    foreach ($duplicateGroups as $group) {
      // Delete all but the first (oldest) statement in each duplicate group
      $deleted = StudentStatement::where('student_id', $studentId)
        ->where('term_id', $termId)
        ->where('transaction_date', $group->transaction_date)
        ->where('amount', $group->amount)
        ->where('transaction_type', $group->transaction_type)
        ->where('reference', $group->reference)
        ->where('id', '!=', $group->keep_id)
        ->delete();

      $totalRemoved += $deleted;

      Log::info('Removed duplicate statements', [
        'student_id' => $studentId,
        'term_id' => $termId,
        'reference' => $group->reference,
        'date' => $group->transaction_date,
        'amount' => $group->amount,
        'removed_count' => $deleted,
        'kept_id' => $group->keep_id,
      ]);
    }

    return $totalRemoved;
  }

  /**
   * Recalculate all balances for a student in a term, in chronological order
   */
  private function recalculateAllBalances(int $studentId, int $termId): void
  {
    $statements = StudentStatement::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->orderBy('transaction_date', 'asc')
      ->orderBy('id', 'asc')
      ->get();

    $runningBalance = 0.0;

    foreach ($statements as $statement) {
      if ($statement->transaction_type === 'debit') {
        $runningBalance += (float)$statement->amount;
      } else {
        $runningBalance -= (float)$statement->amount;
      }

      $expectedBalance = max($runningBalance, 0);

      if (abs((float)$statement->balance - $expectedBalance) > 0.01) {
        $statement->balance = $expectedBalance;
        $statement->save();
      }
    }

    Log::info('Recalculated all balances', [
      'student_id' => $studentId,
      'term_id' => $termId,
      'final_balance' => $runningBalance,
      'statement_count' => $statements->count(),
    ]);
  }

  /**
   * Get the latest balance for a student in a term
   */
  private function getLatestBalance(int $studentId, int $termId): float
  {
    $latestStatement = StudentStatement::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->orderBy('transaction_date', 'desc')
      ->orderBy('id', 'desc')
      ->first();

    return $latestStatement ? (float)$latestStatement->balance : 0.0;
  }

  /**
   * FIXED: Calculate Total Billed directly from debit transactions
   * Total Billed = Sum of all debit (fee) transactions
   */
  private function calculateTotalBilledFromStatements(int $studentId, Request $request): float
  {
    $hasFilters = $request->filled(['date_from', 'date_to', 'term']);

    $query = StudentStatement::where('student_id', $studentId)
      ->where('transaction_type', 'debit'); // Only count debits (fees charged)

    if ($hasFilters) {
      // Apply filters when present
      if ($request->filled('date_from')) {
        $query->where('transaction_date', '>=', $request->input('date_from'));
      }
      if ($request->filled('date_to')) {
        $query->where('transaction_date', '<=', $request->input('date_to'));
      }
      if ($request->filled('term')) {
        $query->where('term_id', $request->input('term'));
      }
    }

    $totalBilled = $query->sum('amount');

    Log::info('Total billed calculation', [
      'student_id' => $studentId,
      'total_billed' => $totalBilled,
      'has_filters' => $hasFilters,
    ]);

    return $totalBilled;
  }

}
