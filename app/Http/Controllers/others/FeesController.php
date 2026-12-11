<?php

namespace App\Http\Controllers\others;

use App\Exports\FeesExport;
use App\Exports\StudentsFeesExport;
use App\Http\Controllers\Controller;
use App\Jobs\RefreshStudentFeesJob;
use App\Models\Classes;
use App\Models\Fees;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Services\fees\FeesCacheService;
use App\Services\fees\FeesCalculationService;
use App\Services\fees\WeeklyCollections;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;


class FeesController extends Controller
{
  public const LEVEL_TO_ACTUAL_NAME = [
    'Baby' => 1, 'Middle' => 2, 'Top' => 3, 'P1' => 4, 'P2' => 5,
    'P3' => 6, 'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10,
    'S1' => 11, 'S2' => 12, 'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16,
    'First Year' => 17, 'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20,
  ];

  protected FeesCalculationService $feesCalculationService;

  public function __construct(FeesCalculationService $feesCalculationService)
  {
    $this->feesCalculationService = $feesCalculationService;
  }


  /**
   * Display the fees management index page
   */
  public function index(Request $request): View
  {
    try {
      $schoolId = auth()->user()->school_id;

      // Get current term
      $currentTerm = $this->getCurrentTerm($schoolId);

      if (!$currentTerm) {
        Log::warning('No current term found for school', ['school_id' => $schoolId]);
        return view('content.fees.index', $this->getEmptyViewData());
      }

      // Build and execute query
      $query = $this->buildStudentsQuery($schoolId);
      $this->applyFilters($query, $request, $currentTerm);
      $this->applySorting($query, $request);

      // Weekly collections chart: same students and same "paid" rule as the totals.
      // Runs before pagination, which puts a LIMIT on $query.
      // A failure here only hides the chart; the page still loads.
      $weekly = null;
      try {
        $weekly = app(WeeklyCollections::class)
          ->forTerm($currentTerm, (clone $query)->reorder()->pluck('students.id')->all());
      } catch (\Throwable $e) {
        Log::warning('Weekly collections chart failed', ['error' => $e->getMessage()]);
      }

      // Get pagination data
      $paginationData = $this->getPaginatedStudents($query, $request, $currentTerm);

      // Prepare view data
      $viewData = [
        'studentsData' => $this->prepareStudentsData($paginationData['students'], $currentTerm),
        'classes' => $this->getClassesData($schoolId),
        'students' => $paginationData['students'],
        'studentsCount' => $paginationData['total_count'],
        'totalTermFees' => $paginationData['totals']['termFees'],
        'totalExpectedFees' => $paginationData['totals']['expectedFees'],
        'totalPaidFees' => $paginationData['totals']['paidFees'],
        'totalBalance' => $paginationData['totals']['balance'],
        'totalBroughtForward' => $paginationData['totals']['broughtForward'],
        'totalAdjustments' => $paginationData['totals']['adjustments'],
        'totalCredit' => $paginationData['totals']['credit'],
        'creditCount' => $paginationData['totals']['creditCount'],
        'showAll' => $paginationData['show_all'],
        'adjustments' => $this->getAdjustmentsData($schoolId),
        'currentTerm' => $currentTerm,
        'filterParams' => $this->getFilterParameters(),
        'pageSizes' => [10, 25, 50, 100, 'all'],
        'paginationInfo' => $paginationData['pagination_info'],
        'activeFilters' => $this->getActiveFilters($request),
        'weekly' => $weekly,
        'classPicker' => $this->classPicker($schoolId),
      ];

      return view('content.fees.index', $viewData);

    } catch (Exception $e) {
      Log::error('Error loading fees index', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);

      return view('content.fees.index', $this->getEmptyViewData())
        ->with('error', 'Failed to load fees data. Please try again.');
    }
  }

  /**
   * Get current term for school
   */
  private function getCurrentTerm(int $schoolId): ?Term
  {
    return Term::where('school_id', $schoolId)
      ->where('is_current', 1)
      ->first();
  }

  /**
   * Get empty view data for error states
   */
  private function getEmptyViewData(): array
  {
    return [
      'studentsData' => [],
      'classes' => [
        'classNames' => collect([]),
        'classLevels' => collect([]),
        'allClasses' => collect([])
      ],
      'students' => collect([]),
      'studentsCount' => 0,
      'totalTermFees' => 0,
      'totalExpectedFees' => 0,
      'totalPaidFees' => 0,
      'totalBalance' => 0,
      'totalBroughtForward' => 0,
      'totalAdjustments' => 0,
      'totalCredit' => 0,
      'creditCount' => 0,
      'showAll' => false,
      'adjustments' => [
        'increaseFees' => [],
        'decreaseFees' => []
      ],
      'currentTerm' => null,
      'filterParams' => $this->getFilterParameters(),
      'pageSizes' => [10, 25, 50, 100, 'all'],
      'paginationInfo' => [
        'currentPage' => 1,
        'perPage' => 10,
        'total' => 0,
        'lastPage' => 1,
        'firstItem' => 0,
        'lastItem' => 0,
      ],
      'activeFilters' => []
    ];
  }

  /**
   * Get filter parameters
   */
  private function getFilterParameters(): array
  {
    return [
      'date_fields' => [
        'payment_date' => 'Payment Date',
        'created_at' => 'Created Date',
        'updated_at' => 'Last Updated'
      ],
      'status_options' => [
        'not_paid_yet' => 'Not Paid',
        'partial' => 'Partially Paid',
        'paid' => 'Fully Paid',
        'overdue' => 'Overdue'
      ]
    ];
  }

  /**
   * Build base query for students
   */
  private function buildStudentsQuery(int $schoolId)
  {
    return Student::with([
      'currentTermFees' => function ($query) {
        $query->select('id', 'student_id', 'amount_due', 'expected_amount', 'excess_amount');
      },
      'class' => function ($query) {
        $query->select('id', 'name', 'level');
      }
    ])
      ->select([
        'students.id',
        'students.first_name',
        'students.surname',
        'students.other_names',
        'students.student_code',
        'students.legacy_code',
        'students.class_id',
        'students.school_id',
        'students.student_type'
      ])
      ->where('students.school_id', $schoolId)
      ->where('deactivated', 0);
  }

  /**
   * Apply filters to query
   */
  private function applyFilters($query, Request $request, $currentTerm): void
  {
    // Search filter
    if ($request->filled('search')) {
      $search = $request->input('search');
      $query->where(function ($q) use ($search) {
        $q->where('student_code', 'like', "%{$search}%")
          ->orWhere('legacy_code', 'like', "%{$search}%")
          ->orWhere(DB::raw("CONCAT(first_name, ' ', COALESCE(surname, ''))"), 'LIKE', "%{$search}%");
      });
    }

    // Level filter
    if ($request->filled('level_name')) {
      $levelName = $request->input('level_name');
      if (isset(self::LEVEL_TO_ACTUAL_NAME[$levelName])) {
        $levelValue = self::LEVEL_TO_ACTUAL_NAME[$levelName];
        $query->whereHas('class', function ($q) use ($levelValue) {
          $q->where('level', $levelValue);
        });
      }
    }

    // Class name filter
    if ($request->filled('name')) {
      $className = $request->input('name');
      $query->whereHas('class', function ($q) use ($className) {
        $q->where('name', $className);
      });
    }

    // Payment status filter
    if ($request->filled('status')) {
      $this->applyPaymentStatusFilter($query, $request->input('status'), $currentTerm);
    }

    // Date range filter
    if ($request->filled('start_date') || $request->filled('end_date')) {
      $this->applyDateRangeFilter($query, $request);
    }

    $this->applyClassAndBillingFilters($query, $request, $currentTerm);

    // Amount range filter
    if ($request->filled('min_amount') || $request->filled('max_amount')) {
      $query->whereHas('currentTermFees', function ($q) use ($request) {
        if ($request->filled('min_amount')) {
          $q->where('amount_due', '>=', $request->input('min_amount'));
        }
        if ($request->filled('max_amount')) {
          $q->where('amount_due', '<=', $request->input('max_amount'));
        }
      });
    }
  }
  

  /**
   * The page's class picker ("class" = "level-13" for a whole level, or a
   * class id for one stream) and the "not billed" status: no term charge on
   * the statement for the term.
   */
  private function applyClassAndBillingFilters($query, Request $request, $currentTerm): void
  {
    $pick = (string) $request->input('class', '');
    if (preg_match('/^level-(\d+)$/', $pick, $m)) {
      $query->whereHas('class', fn($q) => $q->where('level', (int) $m[1]));
    } elseif (ctype_digit($pick)) {
      $query->where('students.class_id', (int) $pick);
    }

    if ($request->input('status') === 'not_billed' && $currentTerm) {
      $query->whereNotExists(function ($q) use ($currentTerm) {
        $q->select(DB::raw(1))->from('student_statements as nb')
          ->whereColumn('nb.student_id', 'students.id')
          ->where('nb.term_id', $currentTerm->id)
          ->where('nb.transaction_type', 'debit');
      });
    }
  }

  /** Options for the class picker: each level, then its streams. */
  private function classPicker(int $schoolId): array
  {
    $out = [];
    foreach (Classes::where('school_id', $schoolId)->orderBy('level')->orderBy('name')->get() as $c) {
      $levelName = array_search((int) $c->level, self::LEVEL_TO_ACTUAL_NAME, true) ?: ('Level ' . $c->level);
      $out[$levelName]['value'] ??= 'level-' . $c->level;
      $out[$levelName]['streams'][(string) $c->id] = $c->display_name ?: trim($levelName . ' ' . $c->name);
    }
    return $out;
  }

  /**
   * Apply payment status filter
   */
  private function applyPaymentStatusFilter($query, string $status, $currentTerm): void
  {
    switch ($status) {
      case 'not_paid_yet':
        $query->whereDoesntHave('statements', function ($q) use ($currentTerm) {
          $q->where('student_statements.transaction_type', 'credit')
            ->where('student_statements.term_id', $currentTerm->id);
        });
        break;

      case 'partial':
        $query->whereHas('currentTermFees', function ($q) {
          $q->where('fees.amount_due', '>', 0);
        })
          ->whereHas('statements', function ($q) use ($currentTerm) {
            $q->where('student_statements.transaction_type', 'credit')
              ->where('student_statements.term_id', $currentTerm->id);
          });
        break;

      case 'paid':
        $query->whereHas('currentTermFees', function ($q) {
          $q->where('fees.amount_due', '<=', 0);
        });
        break;

      case 'overdue':
        $query->whereHas('currentTermFees', function ($q) {
          $q->where('fees.amount_due', '>', 0)
            ->where('fees.payment_due_date', '<', now());
        });
        break;
    }
  }


  /**
   * Apply date range filter
   */
  private function applyDateRangeFilter($query, Request $request): void
  {
    try {
      // Either end may be left open.
      $startDate = $request->filled('start_date') ? Carbon::parse($request->input('start_date'))->startOfDay() : Carbon::create(2000, 1, 1);
      $endDate = $request->filled('end_date') ? Carbon::parse($request->input('end_date'))->endOfDay() : now()->addYears(5);

      if ($startDate->gt($endDate)) {
        throw new InvalidArgumentException('Start date must be before end date.');
      }

      $dateField = $request->input('date_field', 'transaction_date');
      $allowedDateFields = ['transaction_date', 'created_at', 'updated_at'];

      if (in_array($dateField, $allowedDateFields)) {
        $query->whereHas('statements', function ($q) use ($startDate, $endDate, $dateField) {
          $q->where('transaction_type', 'credit')
            ->whereBetween($dateField, [$startDate, $endDate]);
        });
      }
    } catch (InvalidArgumentException $e) {
      Log::warning('Invalid date range filter', ['error' => $e->getMessage()]);
    }
  }

  /**
   * Apply sorting to query
   */
  private function applySorting($query, Request $request): void
  {
    if ($request->filled('sort')) {
      $sortField = $request->input('sort');
      $sortDirection = $request->input('direction', 'asc');
      $sortField = str_starts_with($sortField, 'students.') ? $sortField : "students.{$sortField}";
      $query->orderBy($sortField, $sortDirection);
    } else {
      $query->orderBy('students.first_name', 'asc');
    }
  }

  /**
   * Get paginated students with totals
   */
  private function getPaginatedStudents($query, Request $request, $currentTerm): array
  {
    $perPage = $request->input('per_page', 25);
    $showAll = $perPage === 'all';

    // Calculate totals from current query
    $totals = $this->calculateTotals(clone $query, $currentTerm);

    if ($showAll) {
      $students = $query->get();
      $totalCount = $students->count();

      return [
        'students' => $students,
        'total_count' => $totalCount,
        'show_all' => true,
        'totals' => $totals,
        'pagination_info' => [
          'currentPage' => 1,
          'perPage' => 'all',
          'total' => $totalCount,
          'lastPage' => 1,
          'firstItem' => $totalCount > 0 ? 1 : 0,
          'lastItem' => $totalCount,
        ]
      ];
    }

    // Regular pagination
    $students = $query->paginate((int)$perPage)->withQueryString();

    return [
      'students' => $students,
      'total_count' => $students->total(),
      'show_all' => false,
      'totals' => $totals,
      'pagination_info' => [
        'currentPage' => $students->currentPage(),
        'perPage' => $perPage,
        'total' => $students->total(),
        'lastPage' => $students->lastPage(),
        'firstItem' => $students->firstItem() ?? 0,
        'lastItem' => $students->lastItem() ?? 0,
      ]
    ];
  }

  /**
   * Break each student's statement rows for a term into the parts the table
   * shows, so every row adds up: brought forward + term fees + adjustments
   * - paid = balance. Values are signed; a negative balance is credit.
   *
   * - Brought forward: TERM_TRANSITION / TERM_INITIAL rows, less the credit
   *   applied at term start (EXCESS_APPLICATION).
   * - Term fees: the billed TERM_FEES / BULK_UPLOAD_FEES rows.
   * - Adjustments: every other debit, less credit adjustments.
   * - Paid: money received this term, including the overpaid part
   *   (<ref>_EXCESS). EXCESS_USED rows only move that overpayment onto an
   *   adjustment, so they are not counted again.
   */
  private function termLedgerByStudent(array $studentIds, $term): array
  {
    if (empty($studentIds) || !$term) {
      return [];
    }

    $adjustmentCredit = "(reference LIKE 'FEES_ADJUSTMENT_%' OR reference LIKE 'BULK_FEES_ADJUSTMENT_%'"
      . " OR reference LIKE 'CUSTOM_ADJUSTMENT_%' OR reference LIKE 'FEES_STRUCTURE_ADJUSTMENT_%'"
      . " OR reference LIKE 'REVERSAL_%')";

    $rows = DB::table('student_statements')
      ->whereIn('student_id', $studentIds)
      ->where('term_id', $term->id)
      ->groupBy('student_id')
      ->select('student_id')
      ->selectRaw("SUM(CASE WHEN transaction_type = 'debit' AND (reference LIKE 'TERM_FEES_%' OR reference LIKE 'BULK_UPLOAD_FEES_%') THEN amount ELSE 0 END) AS term_fees")
      ->selectRaw("SUM(CASE WHEN (reference LIKE 'TERM_TRANSITION_%' OR reference LIKE 'TERM_INITIAL%') THEN (CASE WHEN transaction_type = 'debit' THEN amount ELSE -amount END)
                            WHEN transaction_type = 'credit' AND reference LIKE 'EXCESS_APPLICATION_%' THEN -amount ELSE 0 END) AS brought_forward")
      ->selectRaw("SUM(CASE WHEN transaction_type = 'debit' AND NOT (reference LIKE 'TERM_FEES_%' OR reference LIKE 'BULK_UPLOAD_FEES_%' OR reference LIKE 'TERM_TRANSITION_%' OR reference LIKE 'TERM_INITIAL%') THEN amount
                            WHEN transaction_type = 'credit' AND {$adjustmentCredit} THEN -amount ELSE 0 END) AS adjustments")
      ->selectRaw("SUM(CASE WHEN transaction_type = 'credit' AND NOT (reference LIKE 'TERM_INITIAL%' OR reference LIKE 'TERM_TRANSITION_%' OR reference LIKE 'EXCESS_APPLICATION_%' OR reference LIKE 'EXCESS_USED_%' OR {$adjustmentCredit}) THEN amount ELSE 0 END) AS paid")
      ->selectRaw("SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) AS debits")
      ->get();

    $ledger = [];
    foreach ($rows as $r) {
      $bf = (float) $r->brought_forward;
      $fees = (float) $r->term_fees;
      $adj = (float) $r->adjustments;
      $paid = (float) $r->paid;
      $ledger[$r->student_id] = [
        'brought_forward' => $bf,
        'term_fees' => $fees,
        'adjustments' => $adj,
        'paid' => $paid,
        'due' => $bf + $fees + $adj,
        'balance' => $bf + $fees + $adj - $paid,
        'debits' => (float) $r->debits,
      ];
    }

    return $ledger;
  }

  /**
   * Calculate totals from query, using the same breakdown as the table rows.
   */
  private function calculateTotals($query, $currentTerm): array
  {
    $empty = [
      'termFees' => 0, 'broughtForward' => 0, 'adjustments' => 0, 'expectedFees' => 0,
      'paidFees' => 0, 'balance' => 0, 'credit' => 0, 'creditCount' => 0,
    ];

    if (!$currentTerm) {
      return $empty;
    }

    $studentIds = $query->pluck('students.id')->toArray();
    $totals = $empty;

    foreach (array_chunk($studentIds, 2000) as $chunk) {
      foreach ($this->termLedgerByStudent($chunk, $currentTerm) as $l) {
        $totals['termFees'] += $l['term_fees'];
        $totals['broughtForward'] += $l['brought_forward'];
        $totals['adjustments'] += $l['adjustments'];
        // What is owed this term: never less than zero for one student.
        $totals['expectedFees'] += max($l['due'], 0);
        $totals['paidFees'] += $l['paid'];
        if ($l['balance'] > 0) {
          $totals['balance'] += $l['balance'];
        } elseif ($l['balance'] < 0) {
          $totals['credit'] += -$l['balance'];
          $totals['creditCount']++;
        }
      }
    }

    return $totals;
  }

  /**
   * Prepare students data for display
   */
  private function prepareStudentsData($students, $currentTerm): array
  {
    if ($students->isEmpty()) {
      return [];
    }

    $studentIds = $students->pluck('id')->toArray();

    $ledger = $this->termLedgerByStudent($studentIds, $currentTerm);

    // Students with no statement rows for this term yet get them created.
    $missingStudentIds = array_diff($studentIds, array_keys($ledger));
    if (!empty($missingStudentIds)) {
      $this->initializeMissingStatements($missingStudentIds, $currentTerm);
      $ledger = $this->termLedgerByStudent($studentIds, $currentTerm);
    }

    $studentsData = [];

    foreach ($students as $student) {
      $l = $ledger[$student->id] ?? [
        'brought_forward' => 0, 'term_fees' => 0, 'adjustments' => 0,
        'paid' => 0, 'due' => 0, 'balance' => 0, 'debits' => 0,
      ];

      $classNameAndLevel = $student->class && isset($student->class->name_level)
        ? $student->class->name_level
        : 'Unknown';

      $studentsData[] = [
        'student' => $student,
        'first_name' => $student->first_name,
        'surname' => $student->surname,
        'student_code' => $student->student_code,
        'legacy_code' => $student->legacy_code ?? $student->legacy_code_display,
        'display_code' => $student->student_code ?: ($student->legacy_code ?? $student->legacy_code_display ?? 'N/A'),
        'student_type' => $student->student_type ?? 'Unknown',
        // Signed: below zero means the student is in credit.
        'due_amount' => $l['balance'],
        'paid_amount' => $l['paid'],
        'total_amount_due' => $l['debits'],
        'expected_amount' => $l['due'],
        'term_specific_fees' => $l['term_fees'],
        'carried_forward_amount' => $l['brought_forward'],
        'brought_forward' => $l['brought_forward'],
        'term_fees' => $l['term_fees'],
        'adjustments_net' => $l['adjustments'],
        'balance' => $l['balance'],
        'class_formatted' => $student->class ? $student->class->name : 'N/A',
        'class_name' => $classNameAndLevel,
        'level' => $classNameAndLevel,
        'term' => $currentTerm->type ?? 'N/A',
        'adjustments' => [],
      ];
    }

    return $studentsData;
  }


//  public function index(Request $request): View
//  {
//    $schoolId = auth()->user()->school_id;
//
//    $currentTerm = Term::where('school_id', $schoolId)
//      ->where('is_current', 1)
//      ->first();
//
//    if (!$currentTerm) {
//      Log::warning('No current term found for school', ['school_id' => $schoolId]);
//      return view('content.fees.index', $this->getDefaultViewData([]));
//    }
//
//    $query = $this->buildOptimizedQuery($schoolId);
//
//    $this->applyOptimizedFilters($query, $request, $currentTerm);
//
//    $this->applySorting($query, $request);
//
//    $adjustments = $this->getCachedAdjustmentOptions($schoolId);
//
//    $totals = $this->calculateOptimizedTotals(clone $query, $request, $currentTerm);
//
//    $paginationData = $this->handlePagination($query, $request);
//
//    $studentsData = $this->prepareOptimizedStudentsData($paginationData['students'], $currentTerm);
//
//    $classes = $this->getCachedClassesForDropdown($schoolId);
//    $filterParams = $this->getFilterParameters();
//
//    return view('content.fees.index', [
//      'studentsData' => $studentsData,
//      'classes' => $classes,
//      'students' => $paginationData['students'],
//      'studentsCount' => $paginationData['count'],
//      'totalTermFees' => $totals['termFees'],
//      'totalExpectedFees' => $totals['expectedFees'],
//      'totalPaidFees' => $totals['paidFees'],
//      'totalBalance' => $totals['balance'],
//      'showAll' => $paginationData['showAll'],
//      'adjustments' => $adjustments,
//      'currentTerm' => $currentTerm,
//      'filterParams' => $filterParams,
//      'pageSizes' => [10, 25, 50, 100, 'all'],
//      'paginationInfo' => $paginationData['info'],
//      'activeFilters' => array_filter($request->only([
//        'search', 'level_name', 'name', 'status',
//        'start_date', 'end_date', 'date_field',
//        'min_amount', 'max_amount', 'term_id'
//      ]))
//    ]);
//  }

  /**
   * Initialize missing statements for students
   */
  private function initializeMissingStatements(array $studentIds, $currentTerm): void
  {
    Log::info('Initializing missing statements', [
      'count' => count($studentIds),
      'term_id' => $currentTerm->id
    ]);

    $chunks = array_chunk($studentIds, 50);

    foreach ($chunks as $chunk) {
      try {
        RefreshStudentFeesJob::dispatchSync($chunk, $currentTerm->id);
      } catch (Exception $e) {
        Log::error('Failed to initialize statements', [
          'chunk' => $chunk,
          'error' => $e->getMessage()
        ]);
      }
    }
  }

  /**
   * Get classes data for dropdowns
   */
  private function getClassesData(int $schoolId): array
  {
    $cacheKey = "classes_dropdown_{$schoolId}";

    return Cache::remember($cacheKey, 1800, function () use ($schoolId) {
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

  /**
   * Get adjustments data (always returns arrays, never Collections)
   */
  private function getAdjustmentsData(int $schoolId): array
  {
    $cacheKey = "adjustment_options_{$schoolId}";

    $adjustments = Cache::remember($cacheKey, 1800, function () use ($schoolId) {
      $increaseFees = DB::table('fee_adjustments')
        ->where('adjustment_type', 'increment')
        ->where('school_id', $schoolId)
        ->select('id', 'fee_name', 'amount')
        ->get()
        ->mapWithKeys(function ($item) {
          return [$item->id => [
            'name' => $item->fee_name,
            'amount' => $item->amount
          ]];
        })
        ->toArray(); // Convert to array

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
        })
        ->toArray(); // Convert to array

      return [
        'increaseFees' => $increaseFees,
        'decreaseFees' => $decreaseFees,
      ];
    });

    // Ensure we always return arrays
    return [
      'increaseFees' => is_array($adjustments['increaseFees']) ? $adjustments['increaseFees'] : [],
      'decreaseFees' => is_array($adjustments['decreaseFees']) ? $adjustments['decreaseFees'] : [],
    ];
  }

  /**
   * Get active filters from request
   */
  private function getActiveFilters(Request $request): array
  {
    return array_filter($request->only([
      'search',
      'level_name',
      'name',
      'status',
      'start_date',
      'end_date',
      'date_field',
      'min_amount',
      'max_amount',
      'term_id'
    ]));
  }

  public function payForm($studentId): View
  {
    $student = Student::findOrFail($studentId);
    return view('content.fees.partials._fees_payment_form', ['data' => ['student' => $student]]);
  }

  public function store(Request $request): RedirectResponse
  {
    return $this->pay($request, $request->input('student_id'));
  }

  public function pay(Request $request, $studentId): RedirectResponse
  {
    $request->validate([
      'amount_paid' => 'required|numeric|min:1000',
      'payment_date' => 'required|date',
      'transaction_type' => 'required|string',
      'narration' => 'required|string|max:255',
      // Bank and SACCO payments name the slip or transaction they came with.
      'external_ref' => ['nullable', 'string', 'max:100', \Illuminate\Validation\Rule::requiredIf(fn () => in_array(strtoupper((string) $request->input('transaction_type')), ['BANK DEPOSITED', 'PAID AT SACCO'], true))],
      'payer_name' => 'nullable|string|max:120',
      'payer_phone' => 'nullable|string|max:30',
    ], [
      'external_ref.required' => 'Enter the bank slip or SACCO transaction number.',
    ]);

    try {
      return DB::transaction(function () use ($request, $studentId) {
        $student = Student::findOrFail($studentId);
        $currentTerm = Term::where('school_id', $student->school_id)
          ->where('is_current', 1)
          ->firstOrFail();

        $paymentResult = $this->feesCalculationService->processPayment(
          $student,
          (float)$request->input('amount_paid'),
          $request->input('transaction_type'),
          $request->input('narration'),
          $currentTerm,
          $request->input('payment_date'),
          [
            'channel' => 'desk',
            'external_ref' => $request->input('external_ref'),
            'payer_name' => $request->input('payer_name'),
            'payer_phone' => $request->input('payer_phone'),
            'received_by' => auth()->user(),
          ]
        );


        $message = $paymentResult['excess_amount'] > 0
          ? sprintf(
            'Payment recorded successfully. %s applied to balance (including %s to current term). Excess: %s',
            number_format($paymentResult['current_payment'], 2),
            number_format($paymentResult['payment_for_current_term'], 2),
            number_format($paymentResult['excess_amount'], 2)
          )
          : sprintf(
            'Payment of %s recorded successfully. New cumulative balance: %s',
            number_format($paymentResult['current_payment'], 2),
            number_format($paymentResult['new_balance'], 2)
          );

        // Straight to the receipt, ready to print and hand over.
        if (!empty($paymentResult['receipt'])) {
          return redirect()->route('receipts.show', ['receipt' => $paymentResult['receipt']->id, 'print' => 1])
            ->with('success', $message . ' Receipt ' . $paymentResult['receipt']->number . ' issued.');
        }

        return redirect()->route('fees.index')->with('success', $message);
      }, 5);
    } catch (Exception $e) {
      Log::error('Payment processing failed', [
        'student_id' => $studentId,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      return redirect()->route('fees.index')->with('error', 'Payment Error: ' . $e->getMessage());
    }
  }

  public function applyTransaction(Request $request): RedirectResponse
  {
    try {
      $transactionType = $request->input('transaction_type');
      $isCustom = $transactionType === 'custom';

      $validationRules = [
        'student_id' => 'required|integer|exists:students,id',
        'transaction_type' => [
          'required',
          Rule::in(['custom', ...DB::table('fee_adjustments')->pluck('id')->toArray()]),
        ],
        'payment_date' => 'required|date',
      ];

      if ($isCustom) {
        $validationRules['custom_adjustment_type'] = 'required|in:increment,decrement';
        $validationRules['custom_amount'] = 'required|numeric|min:0.01';
        $validationRules['custom_description'] = 'required|string|max:255';
      }

      $validated = $request->validate($validationRules);

      return DB::transaction(function () use ($validated, $request, $isCustom) {
        $student = Student::findOrFail($validated['student_id']);
        $currentTerm = Term::where('school_id', $student->school_id)
          ->where('is_current', 1)
          ->firstOrFail();

        $fees = Fees::where('student_id', $student->id)
          ->where('term_id', $currentTerm->id)
          ->lockForUpdate()
          ->firstOrFail();

        $adjustment = new stdClass();
        if ($isCustom) {
          $adjustment->adjustment_type = $validated['custom_adjustment_type'];
          $adjustment->amount = $validated['custom_amount'];
          $adjustment->fee_name = $validated['custom_description'];
          $adjustment->id = 'custom_' . time();
        } else {
          $adjustment = DB::table('fee_adjustments')
            ->where('id', $validated['transaction_type'])
            ->first();
          if (!$adjustment) {
            throw new RuntimeException('Invalid fee adjustment selected.');
          }
        }

        // Batch load current excess and balance
        $currentExcess = $fees->excess_amount ?? 0;
        if ($currentExcess == 0) {
          $currentExcess = StudentStatement::where('student_id', $student->id)
            ->where('term_id', $currentTerm->id)
            ->where('transaction_type', 'credit')
            ->where('reference', 'like', '%_EXCESS')
            ->sum('amount');
        }

        $latestStatement = StudentStatement::where('student_id', $student->id)
          ->orderBy('transaction_date', 'desc')
          ->orderBy('id', 'desc')
          ->select('balance')
          ->first();

        $currentBalance = $latestStatement ? $latestStatement->balance : $fees->amount_due;

        $adjustmentAmount = ($adjustment->adjustment_type === 'increment' ? 1 : -1) * $adjustment->amount;
        $newBalance = $currentBalance;
        $newExcess = $currentExcess;

        // Batch process student statements
        $statements = [];

        if ($adjustment->adjustment_type === 'increment') {
          $excessToUse = min($currentExcess, $adjustment->amount);
          $remainingAdjustment = $adjustment->amount - $excessToUse;
          $newBalance += $remainingAdjustment;
          $newExcess -= $excessToUse;

          $statements[] = [
            'school_id' => $fees->school_id,
            'student_id' => $fees->student_id,
            'term_id' => $currentTerm->id,
            'transaction_date' => $validated['payment_date'],
            'transaction_type' => 'debit',
            'amount' => $adjustment->amount,
            'balance' => $currentBalance + $adjustment->amount,
            'reference' => ($isCustom ? 'CUSTOM_ADJUSTMENT_' : 'FEES_ADJUSTMENT_') . $adjustment->id,
            'description' => "{$adjustment->fee_name} [increment]",
            'narration' => 'Fee adjustment increment',
            'created_at' => now(),
            'updated_at' => now(),
          ];

          if ($excessToUse > 0) {
            $statements[] = [
              'school_id' => $fees->school_id,
              'student_id' => $fees->student_id,
              'term_id' => $currentTerm->id,
              'transaction_date' => $validated['payment_date'],
              'transaction_type' => 'credit',
              'amount' => $excessToUse,
              'balance' => $newBalance,
              'reference' => 'EXCESS_USED_' . $adjustment->id,
              'description' => "Using excess payment of UGX " . number_format($excessToUse),
              'narration' => 'Excess applied to adjustment',
              'created_at' => now(),
              'updated_at' => now(),
            ];
          }
        } else {
          $newBalance = max($currentBalance - $adjustment->amount, 0);
          $newExcess += ($currentBalance < $adjustment->amount) ? ($adjustment->amount - $currentBalance) : 0;

          $statements[] = [
            'school_id' => $fees->school_id,
            'student_id' => $fees->student_id,
            'term_id' => $currentTerm->id,
            'transaction_date' => $validated['payment_date'],
            'transaction_type' => 'credit',
            'amount' => $adjustment->amount,
            'balance' => $newBalance,
            'reference' => ($isCustom ? 'CUSTOM_ADJUSTMENT_' : 'FEES_ADJUSTMENT_') . $adjustment->id,
            'description' => "{$adjustment->fee_name} [reduction]",
            'narration' => 'Fee adjustment reduction',
            'created_at' => now(),
            'updated_at' => now(),
          ];

          if ($currentBalance < $adjustment->amount) {
            $excessCreated = $adjustment->amount - $currentBalance;
            $statements[] = [
              'school_id' => $fees->school_id,
              'student_id' => $fees->student_id,
              'term_id' => $currentTerm->id,
              'transaction_date' => $validated['payment_date'],
              'transaction_type' => 'credit',
              'amount' => $excessCreated,
              'balance' => 0,
              'reference' => 'EXCESS_CREATED_' . $adjustment->id,
              'description' => "Excess created from decrement of UGX " . number_format($excessCreated),
              'narration' => 'Excess from fee reduction',
              'created_at' => now(),
              'updated_at' => now(),
            ];
          }
        }

        // Batch insert statements
        StudentStatement::insert($statements);
        // insert() skips model events, so post the new lines to the ledger here.
        $gl = app(\App\Services\accounting\GlPostingService::class);
        StudentStatement::withoutGlobalScopes()->where('student_id', $fees->student_id)
          ->whereIn('reference', array_column($statements, 'reference'))->where('created_at', '>=', now()->subMinute())
          ->get()->each(fn ($line) => $gl->postQuietly($line));

        // insert() skips model events, so record the adjustment here.
        \App\Services\audit\AuditTrail::record('fee-adjustments', 'applied', 'applied a fee adjustment', $student, [
          'fee_name' => $adjustment->fee_name,
          'amount' => $adjustment->amount,
          'adjustment_type' => $adjustment->adjustment_type,
          'custom' => (bool) $isCustom,
          'payment_date' => $validated['payment_date'],
          'balance_after' => $newBalance,
        ]);

        // Update student record
        $this->feesCalculationService->updateStudentRecord($student, $newBalance, $newExcess);

        // ✅ FIX: Recalculate term fees from statements and update fees table
        // This ensures fees table is always in sync with statements after adjustment
        $termFees = $this->feesCalculationService->calculateTermFees($student, $currentTerm);

        // No need for consistency check anymore - fees table is updated from statements

        // Optimized cache clearing instead of direct Cache::forget calls
        app(FeesCacheService::class)->clearTransactionRelatedCaches(
          $student->school_id,
          $student->id,
          'adjustment'
        );

        return redirect()->back()->with('success', sprintf(
          '%s of UGX %s applied. Balance: UGX %s, Excess: UGX %s',
          $adjustment->adjustment_type === 'increment' ? 'Increment' : 'Reduction',
          number_format(abs($adjustment->amount)),
          number_format($termFees['live_balance_due']),
          number_format($termFees['excess_carried_forward'])
        ));
      }, 5);
    } catch (Exception $e) {
      Log::error('Error applying transaction', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      return redirect()->back()->with('error', $e->getMessage())->withInput();
    }
  }

  public function export(Request $request): BinaryFileResponse|RedirectResponse
  {
    $studentIds = $request->input('students', []);
    if (empty($studentIds)) {
      return back()->with('status', 'No students selected for export.');
    }
    return Excel::download(new StudentsFeesExport($studentIds), 'students_fees.xlsx');
  }

  public function exportBalances(Request $request): BinaryFileResponse|RedirectResponse
  {
    $schoolId = auth()->user()->school_id;
    $query = $this->buildOptimizedQuery($schoolId);
    // The school's own current term (an unscoped lookup could pick another school's).
    $currentTerm = $this->getCurrentTerm($schoolId);
    $this->applyOptimizedFilters($query, $request, $currentTerm);

    $exportData = [];
    $query->cursor()->each(function ($student) use (&$exportData, $request, $currentTerm) {
      try {
        if (!$currentTerm) {
          return;
        }

        $feesCalculation = $this->feesCalculationService->calculateTermFees($student, $currentTerm);

        $exportData[] = [
          'Student Code' => $student->student_code ?? $student->legacy_code,
          'First Name' => $student->first_name,
          'Surname' => $student->surname,
          'Class' => $student->class ? $student->class->name : 'N/A',
          'Balance' => $feesCalculation['live_balance_due'] ?? 0,
          'Amount Paid' => $feesCalculation['total_paid'] ?? 0,
          'Date' => $feesCalculation['payment_due_date'] ?? now()->toDateString(),
        ];
      } catch (Exception $e) {
        Log::warning('Error processing student for export', [
          'student_id' => $student->id,
          'error' => $e->getMessage()
        ]);
      }
    });

    if (empty($exportData)) {
      return back()->with('status', 'No valid student data available for export after processing.');
    }

    return Excel::download(new FeesExport($exportData), 'student_balances.xlsx');
  }

  private function buildOptimizedQuery(int $schoolId)
  {
    return Student::with([
      'currentTermFees' => function ($query) {
        $query->select('id', 'student_id', 'amount_due', 'expected_amount', 'excess_amount');
      },
      'class' => function ($query) {
        $query->select('id', 'name', 'level');
      }
    ])
      ->select([
        'students.id',
        'students.first_name',
        'students.surname',
        'students.other_names',
        'students.student_code',
        'students.legacy_code',
        'students.class_id',
        'students.school_id',
        'students.student_type'
      ])
      ->where('students.school_id', $schoolId)
      ->where('deactivated', 0);
  }

  private function applyOptimizedFilters($query, Request $request, $currentTerm): void
  {
    if ($request->filled('search')) {
      $search = $request->input('search');
      $query->where(function ($q) use ($search) {
        $q->where('student_code', 'like', "%{$search}%")
          ->orWhere('legacy_code', 'like', "%{$search}%")
          ->orWhere(DB::raw("CONCAT(first_name, ' ', COALESCE(surname, ''))"), 'LIKE', "%{$search}%");
      });
    }

    if ($request->filled('level_name')) {
      $levelName = $request->input('level_name');
      if (isset(self::LEVEL_TO_ACTUAL_NAME[$levelName])) {
        $levelValue = self::LEVEL_TO_ACTUAL_NAME[$levelName];
        $query->whereHas('class', function ($q) use ($levelValue) {
          $q->where('level', $levelValue);
        });
      }
    }

    if ($request->filled('name')) {
      $className = $request->input('name');
      $query->whereHas('class', function ($q) use ($className) {
        $q->where('name', $className);
      });
    }

    if ($request->filled('status')) {
      $this->applyPaymentStatusFilter($query, $request->input('status'), $currentTerm);
    }

    if ($request->filled('start_date') || $request->filled('end_date')) {
      $this->applyDateRangeFilter($query, $request);
    }

    $this->applyClassAndBillingFilters($query, $request, $currentTerm);

    if ($request->filled('min_amount') || $request->filled('max_amount')) {
      $query->whereHas('currentTermFees', function ($q) use ($request) {
        if ($request->filled('min_amount')) {
          $q->where('amount_due', '>=', $request->input('min_amount'));
        }
        if ($request->filled('max_amount')) {
          $q->where('amount_due', '<=', $request->input('max_amount'));
        }
      });
    }

    if ($request->filled('term_id')) {
      $query->whereHas('fees', function ($q) use ($request) {
        $q->where('term_id', $request->input('term_id'));
      });
    }
  }

  public function getAllPayments($schoolId = null): Factory|View|Application|StreamedResponse|RedirectResponse
  {
    try {
      if (!$schoolId && auth()->check() && auth()->user()->school) {
        $schoolId = auth()->user()->school->id;
      }

      if (!$schoolId) {
        if (request('download') === 'csv') {
          return redirect()->back()->with('error', 'School ID is required to download payments');
        }
        return view('content.fees.all_past_payments', [
          'success' => false,
          'message' => 'School ID is required to fetch payments',
          'payments' => collect([]),
          'schoolId' => null,
          'todayCount' => 0,
          'weekCount' => 0,
          'totalAmount' => 0,
        ]);
      }

      $currentTerm = Cache::remember("current_term_{$schoolId}", 600, function () use ($schoolId) {
        return Term::where('school_id', $schoolId)
          ->where('is_current', true)
          ->first();
      });

      // Main query for all payments (used for pagination and download)
      $query = StudentStatement::with([
        'student' => function ($query) {
          $query->select('id', 'first_name', 'surname', 'class_id');
        },
        'student.class' => function ($query) {
          $query->select('id', 'name', 'level');
        }
      ])
        ->where('transaction_type', 'credit')
        ->where('school_id', $schoolId);

      // Clone the base query for statistics (without filters)
      $statsQuery = StudentStatement::where('transaction_type', 'credit')
        ->where('school_id', $schoolId);

      // Apply filters to main query (but not to stats query)
      if ($studentName = request('studentName')) {
        $query->whereHas('student', function ($q) use ($studentName) {
          $q->whereRaw("CONCAT(first_name, ' ', surname) LIKE ?", ['%' . $studentName . '%']);
        });
      }

      $filterStartDate = null;
      $filterEndDate = null;

      if (($startDate = request('startDate')) && ($endDate = request('endDate'))) {
        $filterStartDate = Carbon::parse($startDate)->startOfDay();
        $filterEndDate = Carbon::parse($endDate)->endOfDay();
        $query->whereBetween('transaction_date', [$filterStartDate, $filterEndDate]);
      }

      // Calculate statistics
      $todayCount = $statsQuery->clone()
        ->whereDate('transaction_date', Carbon::today())
        ->count();

      $weekCount = $statsQuery->clone()
        ->whereBetween('transaction_date', [
          Carbon::now()->startOfWeek(),
          Carbon::now()->endOfWeek()
        ])
        ->count();

      // If date filters are applied, calculate total amount within filtered range
      if ($filterStartDate && $filterEndDate) {
        $totalAmount = $statsQuery->clone()
          ->whereBetween('transaction_date', [$filterStartDate, $filterEndDate])
          ->sum('amount');
      } else {
        // Otherwise calculate total amount for all payments
        $totalAmount = $statsQuery->sum('amount');
      }

      if (request('download') === 'csv') {
        return $this->downloadPastPayments($query, $schoolId);
      }

      $limit = request('limit', 10);
      $payments = $query->select([
        'id', 'student_id', 'amount', 'reference', 'narration', 'transaction_date', 'created_at'
      ])
        ->orderBy('created_at', 'desc')
        ->paginate($limit);

      $payments->getCollection()->transform(function ($payment) {
        return [
          'id' => $payment->id,
          'student_name' => $payment->student ? "{$payment->student->first_name} {$payment->student->surname}" : 'Unknown Student',
          'class' => $payment->student && method_exists($payment->student, 'getFormattedClassNameAttribute') ?
            $payment->student->getFormattedClassNameAttribute() :
            ($payment->student && $payment->student->class ? $payment->student->class->name : 'Unknown Class'),
          'amount' => $payment->amount,
          'reference' => $payment->reference,
          'narration' => $payment->narration,
          'date' => $payment->transaction_date,
          'timestamp' => $payment->created_at,
          'time_ago' => $payment->created_at->diffForHumans()
        ];
      });

      return view('content.fees.all_past_payments', [
        'success' => true,
        'payments' => $payments,
        'currentTerm' => $currentTerm,
        'schoolId' => $schoolId,
        'todayCount' => $todayCount,
        'weekCount' => $weekCount,
        'totalAmount' => $totalAmount ?? 0,
      ]);
    } catch (Exception $e) {
      Log::error('Error fetching payments', ['error' => $e->getMessage()]);

      if (request('download') === 'csv') {
        return redirect()->back()->with('error', 'Failed to download payments: ' . $e->getMessage());
      }

      return view('content.fees.all_past_payments', [
        'success' => false,
        'message' => 'Failed to retrieve payments',
        'payments' => collect([]),
        'schoolId' => $schoolId,
        'todayCount' => 0,
        'weekCount' => 0,
        'totalAmount' => 0,
      ]);
    }
  }

  private function downloadPastPayments($query, $schoolId): StreamedResponse
  {
    $headers = [
      "Content-type" => "text/csv",
      "Content-Disposition" => "attachment; filename=past_payments_" . date('Y-m-d_H-i-s') . ".csv",
      "Pragma" => "no-cache",
      "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
      "Expires" => "0"
    ];

    $columns = ['Student Name', 'Class', 'Amount (UGX)', 'Reference', 'Narration', 'Date', 'Time Created'];

    $callback = function () use ($columns, $query) {
      $file = fopen('php://output', 'w');
      fputcsv($file, $columns);

      $downloadQuery = clone $query;

      $downloadQuery->select([
        'student_statements.id',
        'student_statements.student_id',
        'student_statements.amount',
        'student_statements.reference',
        'student_statements.narration',
        'student_statements.transaction_date',
        'student_statements.created_at'
      ])
        ->orderBy('student_statements.created_at', 'desc')
        ->chunk(1000, function ($payments) use ($file) {
          foreach ($payments as $payment) {
            $studentName = $payment->student ?
              "{$payment->student->first_name} {$payment->student->surname}" :
              'Unknown Student';

            $className = 'Unknown Class';
            if ($payment->student && $payment->student->class) {
              if (method_exists($payment->student, 'getFormattedClassNameAttribute')) {
                $className = $payment->student->getFormattedClassNameAttribute();
              } else {
                $className = $payment->student->class->name;
              }
            }

            fputcsv($file, [
              $studentName,
              $className,
              number_format($payment->amount),
              $payment->reference,
              $payment->narration,
              date('Y-m-d', strtotime($payment->transaction_date)),
              $payment->created_at->format('Y-m-d H:i:s')
            ]);
          }
        });

      fclose($file);
    };

    return Response::stream($callback, 200, $headers);
  }

  private function getDefaultViewData(array $studentsData): array
  {
    return [
      'studentsData' => $studentsData,
      'classes' => ['classNames' => [], 'classLevels' => []],
      'students' => collect([]),
      'studentsCount' => 0,
      'totalTermFees' => 0,
      'totalExpectedFees' => 0,
      'totalPaidFees' => 0,
      'totalBalance' => 0,
      'showAll' => false,
      'adjustments' => ['increaseFees' => [], 'decreaseFees' => []],
      'currentTerm' => null,
      'filterParams' => $this->getFilterParameters(),
      'pageSizes' => [10, 25, 50, 100, 'all'],
      'paginationInfo' => [
        'currentPage' => 1,
        'perPage' => 10,
        'total' => 0,
        'lastPage' => 1,
        'firstItem' => 0,
        'lastItem' => 0,
      ],
      'activeFilters' => []
    ];
  }

  private function getCachedAdjustmentOptions(int $schoolId): array
  {
    return Cache::remember("adjustment_options_{$schoolId}", 1800, function () use ($schoolId) {
      $increaseFees = DB::table('fee_adjustments')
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

  private function calculateOptimizedTotals($query, Request $request, $currentTerm): array
  {
    if (!$currentTerm) {
      Log::warning('No current term found for totals calculation', ['school_id' => auth()->user()->school_id]);
      return [
        'termFees' => 0,
        'expectedFees' => 0,
        'paidFees' => 0,
        'balance' => 0
      ];
    }

    $studentIds = (clone $query)->pluck('students.id')->toArray();

    if (empty($studentIds)) {
      return [
        'termFees' => 0,
        'expectedFees' => 0,
        'paidFees' => 0,
        'balance' => 0
      ];
    }

    // ✅ FIX: Calculate from student_statements (single source of truth)
    // Total billed = SUM of all DEBIT transactions for current term
    $totalBilled = StudentStatement::whereIn('student_id', $studentIds)
      ->where('term_id', $currentTerm->id)
      ->where('transaction_type', 'debit')
      ->sum('amount');

    // Total paid = SUM of all CREDIT transactions for current term (excluding EXCESS)
    $totalPaid = StudentStatement::whereIn('student_id', $studentIds)
      ->where('term_id', $currentTerm->id)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%_EXCESS')
      ->where('reference', 'not like', 'EXCESS_USED_%')
      ->where('reference', 'not like', '%EXCESS_APPLICATION%')
      ->sum('amount');

//    // Get latest statement per student to get current balance
//    $latestStatements = DB::table('student_statements as s1')
//      ->select('s1.student_id', 's1.balance')
//      ->whereIn('s1.student_id', $studentIds)
//      ->whereRaw('s1.id = (
//            SELECT s2.id
//            FROM student_statements s2
//            WHERE s2.student_id = s1.student_id
//            ORDER BY s2.transaction_date DESC, s2.id DESC
//            LIMIT 1
//        )')
//      ->get();
//
//    // Current outstanding balance (cumulative across all terms)
//    $totalBalance = $latestStatements->sum('balance');

    $termSpecificBalance = $totalBilled - $totalPaid;

    return [
      'termFees' => $totalBilled,            // Total billed from statements (includes everything)
      'expectedFees' => $totalBilled,        // Same as termFees
      'paidFees' => $totalPaid,             // Total paid for current term
//      'balance' => max($totalBalance, 0),    // Current outstanding balance (cumulative)
      'balance' => max($termSpecificBalance, 0),  // ← now correct and consistent
    ];
  }

  private function handlePagination($query, Request $request): array
  {
    $perPage = $request->input('per_page', 10);
    $showAll = $perPage === 'all';

    if ($showAll) {
      $students = $query->get();
      return [
        'students' => $students,
        'count' => $students->count(),
        'showAll' => true,
        'info' => [
          'currentPage' => 1,
          'perPage' => 'all',
          'total' => $students->count(),
          'lastPage' => 1,
          'firstItem' => 1,
          'lastItem' => $students->count(),
        ]
      ];
    }

    $students = $query->paginate((int)$perPage)->withQueryString();
    return [
      'students' => $students,
      'count' => $students->total(),
      'showAll' => false,
      'info' => [
        'currentPage' => $students->currentPage(),
        'perPage' => $perPage,
        'total' => $students->total(),
        'lastPage' => $students->lastPage(),
        'firstItem' => $students->firstItem(),
        'lastItem' => $students->lastItem(),
      ]
    ];
  }

//  public function getAllPayments($schoolId = null): Factory|View|Application|StreamedResponse|RedirectResponse
//  {
//    try {
//      if (!$schoolId && auth()->check() && auth()->user()->school) {
//        $schoolId = auth()->user()->school->id;
//      }
//
//      if (!$schoolId) {
//        if (request('download') === 'csv') {
//          return redirect()->back()->with('error', 'School ID is required to download payments');
//        }
//        return view('content.fees.all_past_payments', [
//          'success' => false,
//          'message' => 'School ID is required to fetch payments',
//          'payments' => collect([]),
//          'schoolId' => null,
//        ]);
//      }
//
//      $currentTerm = Cache::remember("current_term_{$schoolId}", 600, function () use ($schoolId) {
//        return Term::where('school_id', $schoolId)
//          ->where('is_current', true)
//          ->first();
//      });
//
//      $query = StudentStatement::with([
//        'student' => function ($query) {
//          $query->select('id', 'first_name', 'surname', 'class_id');
//        },
//        'student.class' => function ($query) {
//          $query->select('id', 'name', 'level');
//        }
//      ])
//        ->where('transaction_type', 'credit')
//        ->where('school_id', $schoolId);
//
//      if ($studentName = request('studentName')) {
//        $query->whereHas('student', function ($q) use ($studentName) {
//          $q->whereRaw("CONCAT(first_name, ' ', surname) LIKE ?", ['%' . $studentName . '%']);
//        });
//      }
//
//      if (($startDate = request('startDate')) && ($endDate = request('endDate'))) {
//        $query->whereBetween('transaction_date', [
//          Carbon::parse($startDate)->startOfDay(),
//          Carbon::parse($endDate)->endOfDay()
//        ]);
//      }
//
//      if (request('download') === 'csv') {
//        return $this->downloadPastPayments($query, $schoolId);
//      }
//
//      $limit = request('limit', 10);
//      $payments = $query->select([
//        'id', 'student_id', 'amount', 'reference', 'narration', 'transaction_date', 'created_at'
//      ])
//        ->orderBy('created_at', 'desc')
//        ->paginate($limit);
//
//      $payments->getCollection()->transform(function ($payment) {
//        return [
//          'id' => $payment->id,
//          'student_name' => $payment->student ? "{$payment->student->first_name} {$payment->student->surname}" : 'Unknown Student',
//          'class' => $payment->student && method_exists($payment->student, 'getFormattedClassNameAttribute') ?
//            $payment->student->getFormattedClassNameAttribute() :
//            ($payment->student && $payment->student->class ? $payment->student->class->name : 'Unknown Class'),
//          'amount' => $payment->amount,
//          'reference' => $payment->reference,
//          'narration' => $payment->narration,
//          'date' => $payment->transaction_date,
//          'timestamp' => $payment->created_at,
//          'time_ago' => $payment->created_at->diffForHumans()
//        ];
//      });
//
//      return view('content.fees.all_past_payments', [
//        'success' => true,
//        'payments' => $payments,
//        'currentTerm' => $currentTerm,
//        'schoolId' => $schoolId,
//      ]);
//    } catch (Exception $e) {
//      Log::error('Error fetching payments', ['error' => $e->getMessage()]);
//
//      if (request('download') === 'csv') {
//        return redirect()->back()->with('error', 'Failed to download payments: ' . $e->getMessage());
//      }
//
//      return view('content.fees.all_past_payments', [
//        'success' => false,
//        'message' => 'Failed to retrieve payments',
//        'payments' => collect([]),
//        'schoolId' => $schoolId,
//      ]);
//    }
//  }

  private function prepareOptimizedStudentsData($students, $currentTerm): array
  {
    if ($students->isEmpty()) {
      return [];
    }

    $studentIds = $students->pluck('id')->toArray();

    // ✅ DISPLAY: Calculate from student_statements (single source of truth)
    // Total billed per student (all DEBIT transactions for current term)
    $totalBilledPerStudent = DB::table('student_statements')
      ->whereIn('student_id', $studentIds)
      ->where('term_id', $currentTerm->id)
      ->where('transaction_type', 'debit')
      ->groupBy('student_id')
      ->select('student_id', DB::raw('SUM(amount) as total_billed'))
      ->pluck('total_billed', 'student_id')
      ->toArray();

    // Total paid per student (all CREDIT transactions excluding EXCESS)
    $totalPaidPerStudent = DB::table('student_statements')
      ->whereIn('student_id', $studentIds)
      ->where('term_id', $currentTerm->id)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%_EXCESS')
      ->where('reference', 'not like', 'EXCESS_USED_%')
      ->where('reference', 'not like', '%EXCESS_APPLICATION%')
      ->groupBy('student_id')
      ->select('student_id', DB::raw('SUM(amount) as total_paid'))
      ->pluck('total_paid', 'student_id')
      ->toArray();

    // Get latest balance per student (cumulative across all terms)
    $latestBalances = DB::table('student_statements as s1')
      ->select('s1.student_id', 's1.balance')
      ->whereIn('s1.student_id', $studentIds)
      ->whereRaw('s1.id = (
            SELECT s2.id
            FROM student_statements s2
            WHERE s2.student_id = s1.student_id
            ORDER BY s2.transaction_date DESC, s2.id DESC
            LIMIT 1
        )')
      ->pluck('balance', 'student_id')
      ->toArray();

    // Get base term fees per student (TERM_FEES_ or BULK_UPLOAD_FEES_ statements only)
    $baseTermFees = DB::table('student_statements')
      ->whereIn('student_id', $studentIds)
      ->where('term_id', $currentTerm->id)
      ->where(function ($query) {
        $query->where('reference', 'like', 'TERM_FEES_%')
          ->orWhere('reference', 'like', 'BULK_UPLOAD_FEES_%');
      })
      ->groupBy('student_id')
      ->select('student_id', DB::raw('SUM(amount) as base_fee'))
      ->pluck('base_fee', 'student_id')
      ->toArray();

    // Check for missing statements
    $missingStudentIds = [];
    foreach ($studentIds as $studentId) {
      if (!isset($totalBilledPerStudent[$studentId])) {
        $missingStudentIds[] = $studentId;
      }
    }

    // Initialize missing records if needed
    if (!empty($missingStudentIds)) {
      Log::info('Found students without statements, initializing...', [
        'count' => count($missingStudentIds),
        'student_ids' => $missingStudentIds,
        'term_id' => $currentTerm->id
      ]);

      $chunks = array_chunk($missingStudentIds, 50);
      foreach ($chunks as $chunk) {
        try {
          RefreshStudentFeesJob::dispatchSync($chunk, $currentTerm->id);
        } catch (Exception $e) {
          Log::error('Failed to initialize statements in batch', [
            'chunk' => $chunk,
            'error' => $e->getMessage()
          ]);
        }
      }

      // Reload statement data after initialization
      $totalBilledPerStudent = DB::table('student_statements')
        ->whereIn('student_id', $studentIds)
        ->where('term_id', $currentTerm->id)
        ->where('transaction_type', 'debit')
        ->groupBy('student_id')
        ->select('student_id', DB::raw('SUM(amount) as total_billed'))
        ->pluck('total_billed', 'student_id')
        ->toArray();

      $totalPaidPerStudent = DB::table('student_statements')
        ->whereIn('student_id', $studentIds)
        ->where('term_id', $currentTerm->id)
        ->where('transaction_type', 'credit')
        ->where('reference', 'not like', '%_EXCESS')
        ->where('reference', 'not like', 'EXCESS_USED_%')
        ->where('reference', 'not like', '%EXCESS_APPLICATION%')
        ->groupBy('student_id')
        ->select('student_id', DB::raw('SUM(amount) as total_paid'))
        ->pluck('total_paid', 'student_id')
        ->toArray();

      $latestBalances = DB::table('student_statements as s1')
        ->select('s1.student_id', 's1.balance')
        ->whereIn('s1.student_id', $studentIds)
        ->whereRaw('s1.id = (
              SELECT s2.id
              FROM student_statements s2
              WHERE s2.student_id = s1.student_id
              ORDER BY s2.transaction_date DESC, s2.id DESC
              LIMIT 1
          )')
        ->pluck('balance', 'student_id')
        ->toArray();

      $baseTermFees = DB::table('student_statements')
        ->whereIn('student_id', $studentIds)
        ->where('term_id', $currentTerm->id)
        ->where(function ($query) {
          $query->where('reference', 'like', 'TERM_FEES_%')
            ->orWhere('reference', 'like', 'BULK_UPLOAD_FEES_%');
        })
        ->groupBy('student_id')
        ->select('student_id', DB::raw('SUM(amount) as base_fee'))
        ->pluck('base_fee', 'student_id')
        ->toArray();
    }

    $studentsData = [];
    foreach ($students as $student) {
      try {
        $studentId = $student->id;

        // ✅ DISPLAY: Use values from student_statements
        $totalBilled = $totalBilledPerStudent[$studentId] ?? 0;
        $totalPaid = $totalPaidPerStudent[$studentId] ?? 0;
        $currentBalance = $latestBalances[$studentId] ?? 0;
        $baseTermFee = $baseTermFees[$studentId] ?? 0;

        $classNameAndLevel = $student->class && isset($student->class->name_level)
          ? $student->class->name_level
          : 'Unknown';

        $studentsData[] = [
          'student' => $student,
          'first_name' => $student->first_name,
          'surname' => $student->surname,
          'student_code' => $student->student_code,
          'legacy_code' => $student->legacy_code ?? $student->legacy_code_display,
          'display_code' => $student->student_code ?: ($student->legacy_code ?? $student->legacy_code_display ?? 'N/A'),
          'student_type' => $student->student_type ?? 'Unknown',
          'due_amount' => max($currentBalance, 0),              // From latest statement balance (cumulative)
          'paid_amount' => $totalPaid,                          // From statements (CREDIT transactions)
          'total_amount_due' => $totalBilled,                   // ✅ From statements (all DEBIT transactions)
          'expected_amount' => $totalBilled,                    // Same as total_amount_due
          'term_specific_fees' => $baseTermFee,                 // Just the base class fee (TERM_FEES statements)
          'carried_forward_amount' => max($totalBilled - $baseTermFee, 0), // Adjustments + carried forward
          'class_formatted' => $student->class ? $student->class->name : 'N/A',
          'class_name' => $classNameAndLevel,
          'level' => $classNameAndLevel,
          'term' => $currentTerm->type ?? 'N/A',
          'adjustments' => [],
        ];
      } catch (Exception $e) {
        Log::warning('Error processing student in fees data preparation', [
          'student_id' => $student->id,
          'error' => $e->getMessage(),
          'trace' => $e->getTraceAsString()
        ]);
        continue;
      }
    }

    return $studentsData;
  }

  private function getCachedClassesForDropdown(int $schoolId): array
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

  private function batchLoadFeesData(array $studentIds, int $termId): array
  {
    return Fees::whereIn('student_id', $studentIds)
      ->where('term_id', $termId)
      ->select('id', 'student_id', 'term_id', 'amount_due', 'expected_amount', 'excess_amount', 'amount_paid')
      ->get()
      ->keyBy('student_id')
      ->toArray();
  }

  private function calculateFeesFromBatchData($student, $feesData, array $paymentsData, $currentTerm): array
  {
    if (!$feesData) {
      Log::warning('No fees data found for student', ['student_id' => $student->id]);
      return [
        'term_specific_fees' => 0,
        'static_total_amount_due' => 0,
        'total_paid' => 0,
        'live_balance_due' => 0,
        'excess_carried_forward' => 0,
        'payment_due_date' => $currentTerm->end_date ?? null
      ];
    }

    $amountDue = $feesData['amount_due'] ?? 0;
    $expectedAmount = $feesData['expected_amount'] ?? 0;
    $excessAmount = $feesData['excess_amount'] ?? 0;
    $amountPaid = $feesData['amount_paid'] ?? 0;

    return [
      'term_specific_fees' => $expectedAmount,
      'static_total_amount_due' => $expectedAmount,
      'total_paid' => $amountPaid,
      'live_balance_due' => max($expectedAmount - $amountPaid, 0),
      'excess_carried_forward' => $excessAmount,
      'payment_due_date' => $currentTerm->end_date ?? null
    ];
  }
}

