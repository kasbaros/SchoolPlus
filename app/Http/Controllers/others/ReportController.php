<?php
//
//namespace App\Http\Controllers\others;
//
//use App\Exports\ReportExport;
//use App\Http\Controllers\Controller;
//use App\Jobs\GenerateScheduledReport;
//use App\Models\Classes;
//use App\Models\ClassModel;
//use App\Models\Report;
//use App\Models\ReportTemplate;
//use App\Models\Student;
//use App\Models\StudentStatement;
//use App\Models\Term;
//use App\Services\reports\AgedReceivablesReportService;
//use App\Services\reports\FeesReportService;
//use App\Services\reports\FeeTypeBreakdownReportService;
//use App\Services\reports\ReportBuilderService;
//use App\Services\reports\StudentAttendanceReportService;
//use App\Services\reports\StudentPerformanceReportService;
//use Barryvdh\DomPDF\Facade\Pdf;
//use Illuminate\Contracts\Foundation\Application;
//use Illuminate\Contracts\View\Factory;
//use Illuminate\Http\JsonResponse;
//use Illuminate\Http\Request;
//use Illuminate\Http\Response;
//use Illuminate\Support\Facades\DB;
//use Illuminate\Support\Facades\Gate;
//use Illuminate\Support\Facades\Log;
//use Illuminate\Support\Facades\Storage;
//use Illuminate\View\View;
//use InvalidArgumentException;
//use Maatwebsite\Excel\Facades\Excel;
//use Symfony\Component\HttpFoundation\BinaryFileResponse;
//
//class ReportController extends Controller
//{
//
//  public function index()
//  {
//    $schoolId = auth()->user()->school_id;
//
//    $currentTerm = Term::where('school_id', $schoolId)
//      ->where('is_current', true)
//      ->first();
//
//    if (!$currentTerm) {
//      // Try to get the most recent term as fallback
//      $currentTerm = Term::where('school_id', $schoolId)
//        ->orderBy('end_date', 'desc')
//        ->first();
//
//      if (!$currentTerm) {
//        return view('content.reports.index', [
//          'summary' => [
//            'total_collected' => 0,
//            'total_due' => 0,
//            'total_billed' => 0,
//            'completion_rate' => 0,
//            'total_students' => 0,
//            'collection_velocity' => 0,
//          ]
//        ])->with('error', 'No terms found. Please create a term first.');
//      }
//    }
//
//    // Use STATEMENTS as single source of truth
//    $totalBilled = StudentStatement::where('school_id', $schoolId)
//      ->where('term_id', $currentTerm->id)
//      ->where('transaction_type', 'debit')
//      ->sum('amount');
//
//    $totalPaid = StudentStatement::where('school_id', $schoolId)
//      ->where('term_id', $currentTerm->id)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->sum('amount');
//
//    // Get outstanding from latest balances (with proper school_id scope)
//    $totalOutstanding = DB::table('student_statements as ss')
//      ->join('students as s', 'ss.student_id', '=', 's.id')
//      ->where('ss.school_id', $schoolId)
//      ->where('s.deactivated', false)
//      ->whereRaw('ss.id = (
//        SELECT s2.id FROM student_statements s2
//        WHERE s2.student_id = ss.student_id
//        AND s2.school_id = ?
//        ORDER BY s2.transaction_date DESC, s2.id DESC
//        LIMIT 1
//      )', [$schoolId])
//      ->where('ss.balance', '>', 0)
//      ->sum('ss.balance');
//
//    // Collection velocity (last 30 days vs previous 30 days)
//    // Note: This is cross-term intentionally to show overall collection momentum
//    // Add term_id filter if you want term-specific velocity
//    $last30Days = StudentStatement::where('school_id', $schoolId)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->where('transaction_date', '>=', now()->subDays(30))
//      ->sum('amount');
//
//    $previous30Days = StudentStatement::where('school_id', $schoolId)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->whereBetween('transaction_date', [now()->subDays(60), now()->subDays(30)])
//      ->sum('amount');
//
//    $velocityChange = $previous30Days > 0
//      ? round((($last30Days - $previous30Days) / $previous30Days) * 100, 1)
//      : ($last30Days > 0 ? 100 : 0); // If no previous but have current, show 100% increase
//
//    $summary = [
//      'total_billed' => $totalBilled,
//      'total_collected' => $totalPaid,
//      'total_due' => $totalOutstanding,
//      'completion_rate' => $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 0, // Return 0 not 100 when no bills
//      'total_students' => Student::where('school_id', $schoolId)
//        ->where('deactivated', 0)
//        ->count(),
//      'collection_velocity' => $velocityChange,
//      'last_30_days' => $last30Days,
//    ];
//
//    return view('content.reports.index', compact('summary', 'currentTerm'));
//  }
//
//  public function builder(Request $request): View
//  {
//    if (!Gate::allows('view-reports') || !Gate::allows('create-reports')) {
//      abort(403, 'Unauthorized action.');
//    }
//
//    if ($request->isMethod('post')) {
//      $validated = $request->validate([
//        'name' => 'required|string|max:255',
//        'type' => 'required|in:fees,attendance,performance',
//        'group_by' => 'required|in:term_id,class_id,student_id',
//        'metrics' => 'required|array|min:1',
//        'metrics.*.name' => 'required|string|max:255',
//        'metrics.*.type' => 'required|in:sum,avg,count',
//        'metrics.*.column' => 'required|string|max:255',
//        'term_id' => 'nullable|exists:terms,id',
//        'class_id' => 'nullable|exists:classes,id',
//        'subject_id' => 'nullable|exists:subjects,id',
//        'date_range.start' => 'nullable|date',
//        'date_range.end' => 'nullable|date|after_or_equal:date_range.start',
//      ]);
//
//      $template = app(ReportBuilderService::class)->createTemplate($validated);
//      return redirect()->route('reports.generate', ['type' => $template->type, 'template_id' => $template->id])
//        ->with('success', 'Report template created successfully.');
//    }
//
//    return view('content.reports.builder', [
//      'templates' => ReportTemplate::where('school_id', auth()->user()->school_id)->get(),
//    ]);
//  }
//
//  public function deleteTemplate(int $id)
//  {
//    $template = ReportTemplate::where('id', $id)
//      ->where('school_id', auth()->user()->school_id)
//      ->firstOrFail();
//
//    $template->delete();
//
//    return response()->json(['success' => true]);
//  }
//
//  /**
//   * Display the Fee Type Breakdown Report
//   */
//  public function feeTypeBreakdown(Request $request)
//  {
//    $filters = $request->only(['term_id', 'academic_year', 'class_level', 'scholar_type', 'component_type']);
//
//    $service = app(FeeTypeBreakdownReportService::class);
//    $data = $service->generate($filters, true);
//
//    return view('content.reports.fee-type-breakdown', compact('data'));
//  }
//
//  public function generate(Request $request, string $type)
//  {
//    if (!Gate::allows("view-{$type}-reports")) {
//      return redirect()->route('reports.index')
//        ->with('error', 'You do not have permission to view ' . str_replace('-', ' ', $type) . ' reports.');
//    }
//
//    $filters = $request->validate([
//      'term_id' => 'nullable|exists:terms,id',
//      'class_id' => 'nullable|exists:classes,id',
//      'student_id' => 'nullable|exists:students,id',
//      'subject_id' => 'nullable|exists:subjects,id',
//      'date_range.start' => 'nullable|date',
//      'date_range.end' => 'nullable|date|after_or_equal:date_range.start',
//      'export_format' => 'nullable|in:pdf,excel,csv',
//      'include_charts' => 'nullable|boolean',
//      'schedule' => 'nullable|in:daily,weekly,monthly',
//      'template_id' => 'nullable|exists:report_templates,id',
//      'status' => 'nullable|in:outstanding,paid,partial',
//      'period' => 'nullable|in:recent_payments,this_month,last_month,this_week',
//      'attendance_below' => 'nullable|numeric|min:0|max:100',
//    ]);
//
//    $includeCharts = filter_var($filters['include_charts'] ?? false, FILTER_VALIDATE_BOOLEAN);
//
//    $report = Report::create([
//      'school_id' => auth()->user()->school_id,
//      'user_id' => auth()->user()->id,
//      'type' => $type,
//      'filters' => array_filter($filters, fn($key) => !in_array($key, ['export_format', 'include_charts', 'schedule', 'template_id']), ARRAY_FILTER_USE_KEY),
//      'export_format' => $filters['export_format'] ?? null,
//      'schedule' => $filters['schedule'] ?? null,
//      'template_id' => $filters['template_id'] ?? null,
//    ]);
//
//    if ($filters['template_id'] ?? false) {
//      $template = ReportTemplate::findOrFail($filters['template_id']);
//      $service = app(ReportBuilderService::class);
//      $data = $service->generateFromTemplate($template, $filters, $includeCharts);
//    } else {
//      $service = match ($type) {
//        'fee-collection' => app(FeesReportService::class),
//        'fee-type-breakdown' => app(FeeTypeBreakdownReportService::class),
//        'aged-receivables' => app(AgedReceivablesReportService::class),
//        'student-performance' => app(StudentPerformanceReportService::class),
//        'student-attendance' => app(StudentAttendanceReportService::class),
//        default => abort(404, 'Invalid report type.'),
//      };
//      $data = $service->generate($filters, $includeCharts);
//    }
//
//    $data['charts'] = $data['charts'] ?? [];
//
//    if (!isset($data['detailed_data'])) {
//      Log::warning("Report service for {$type} did not provide detailed_data");
//      $data['detailed_data'] = [];
//    }
//
//    if ($filters['schedule'] ?? false) {
//      GenerateScheduledReport::dispatch($report)->onQueue('reports');
//      return redirect()->route('reports.index')
//        ->with('success', 'Report scheduled successfully.');
//    }
//
//    if ($filters['export_format'] ?? false) {
//      if (!Gate::allows('export-reports')) {
//        return redirect()->back()
//          ->with('error', 'You do not have permission to export reports.')
//          ->withInput();
//      }
//      return $this->exportReport($report, $data);
//    }
//
//    return view('content.reports.show', [
//      'data' => $data,
//      'report' => $report,
//      'chartScripts' => $this->generateChartScripts($data['charts'], $type),
//    ]);
//  }
//
//  protected function exportReport(Report $report, array $data): BinaryFileResponse
//  {
//    $title = str_replace(' ', '_', $data['title']);
//    switch ($report->export_format) {
//      case 'pdf':
//        $pdf = Pdf::loadView('content.reports.pdf', ['data' => $data]);
//        Storage::put('public/reports/' . $report->id . '.pdf', $pdf->output());
//        return $pdf->download($title . '.pdf');
//      case 'excel':
//        return Excel::download(new ReportExport($data), $title . '.xlsx');
//      case 'csv':
//        return Excel::download(new ReportExport($data), $title . '.csv', \Maatwebsite\Excel\Excel::CSV);
//      default:
//        throw new InvalidArgumentException('Invalid export format');
//    }
//  }
//
//  protected function generateChartScripts(array $charts, string $type): array
//  {
//    $scripts = [];
//    foreach ($charts as $key => $chart) {
//      $chartId = match ($type) {
//        'fee-collection' => 'feeChart',
//        'fee-type-breakdown' => 'feeTypeChart',
//        'aged-receivables' => 'agingChart',
//        'student-performance' => 'performanceChart',
//        'student-attendance' => 'attendanceChart',
//        default => 'customChart-' . $key,
//      };
//      $scripts[$key] = [
//        'id' => $chartId,
//        'config' => json_encode($chart['config']),
//      ];
//    }
//    return $scripts;
//  }
//
//  /**
//   * Export Fee Type Breakdown Report
//   */
//  public function exportFeeTypeBreakdown(Request $request, string $format)
//  {
//    $filters = $request->only(['term_id', 'academic_year', 'class_level', 'scholar_type', 'component_type']);
//
//    $service = app(FeeTypeBreakdownReportService::class);
//    $data = $service->generate($filters, false);
//
//    $title = str_replace(' ', '_', $data['title'] ?? 'Fee_Type_Breakdown_Report');
//
//    if ($format === 'pdf') {
//      $pdf = Pdf::loadView('content.reports.pdf', ['data' => $data]);
//      return $pdf->download($title . '.pdf');
//    }
//
//    return Excel::download(new ReportExport($data), $title . '.xlsx');
//  }
//
//  // ========================================================================
//  // FEE TYPE BREAKDOWN REPORT
//  // ========================================================================
//
//  /**
//   * API endpoint for Fee Type Summary (dashboard widget)
//   */
//  public function feeTypeSummaryApi(Request $request): JsonResponse
//  {
//    $termId = $request->input('term_id');
//
//    $service = app(FeeTypeBreakdownReportService::class);
//    $summary = $service->getDashboardSummary($termId);
//
//    return response()->json([
//      'success' => true,
//      'data' => $summary,
//    ]);
//  }
//
//  /**
//   * Display the Aged Receivables Report
//   */
//  public function agedReceivables(Request $request): \Illuminate\Contracts\View\View|\Illuminate\Foundation\Application|Factory|Application
//  {
//    $filters = $request->only(['term_id', 'academic_year', 'class_id', 'min_outstanding']);
//
//    $service = app(AgedReceivablesReportService::class);
//    $data = $service->generate($filters, true);
//
//    return view('content.reports.aged-receivables', compact('data'));
//  }
//
//  /**
//   * Export Aged Receivables Report
//   */
//  public function exportAgedReceivables(Request $request, string $format): Response|BinaryFileResponse
//  {
//    $filters = $request->only(['term_id', 'academic_year', 'class_id', 'min_outstanding']);
//
//    $service = app(AgedReceivablesReportService::class);
//    $data = $service->generate($filters, false);
//
//    $title = str_replace(' ', '_', $data['title'] ?? 'Aged_Receivables_Report');
//
//    if ($format === 'pdf') {
//      $pdf = Pdf::loadView('content.reports.pdf', ['data' => $data]);
//      return $pdf->download($title . '.pdf');
//    }
//
//    return Excel::download(new ReportExport($data), $title . '.xlsx');
//  }
//
//  // ========================================================================
//  // AGED RECEIVABLES REPORT
//  // ========================================================================
//
//  /**
//   * API endpoint for Aged Receivables Summary (dashboard widget)
//   */
//  public function agedReceivablesSummaryApi(): JsonResponse
//  {
//    $service = app(AgedReceivablesReportService::class);
//    $summary = $service->getDashboardSummary();
//
//    return response()->json([
//      'success' => true,
//      'data' => $summary,
//    ]);
//  }
//
//  /**
//   * Display the Collection Summary Report
//   */
////  public function collectionSummary(Request $request)
////  {
////    $schoolId = auth()->user()->school_id;
////    $termId = $request->input('term_id');
////
////    $currentTerm = $termId
////      ? Term::find($termId)
////      : Term::where('school_id', $schoolId)->where('is_current', 1)->first();
////
////    if (!$currentTerm) {
////      return view('content.reports.collection-summary', [
////        'data' => [
////          'summary' => [],
////          'by_class' => [],
////          'by_payment_method' => [],
////          'daily_collections' => [],
////          'term' => null
////        ]
////      ])->with('error', 'No current term set');
////    }
////
////    // Get overall summary
////    $fees = Fees::where('school_id', $schoolId)
////      ->where('term_id', $currentTerm->id)
////      ->get();
////
////    $summary = [
////      'total_expected' => $fees->sum('expected_amount'),
////      'total_collected' => $fees->sum('amount_paid'),
////      'total_outstanding' => $fees->sum('amount_due'),
////      'collection_rate' => $fees->sum('expected_amount') > 0
////        ? round(($fees->sum('amount_paid') / $fees->sum('expected_amount')) * 100, 1)
////        : 0,
////      'total_students' => $fees->count(),
////      'fully_paid' => $fees->where('amount_due', 0)->count(),
////      'partial_paid' => $fees->where('amount_paid', '>', 0)->where('amount_due', '>', 0)->count(),
////      'not_paid' => $fees->where('amount_paid', 0)->count()
////    ];
////
////    // Get collection by class
////    $byClass = DB::table('fees as f')
////      ->join('students as s', 'f.student_id', '=', 's.id')
////      ->join('classes as c', 's.class_id', '=', 'c.id')
////      ->where('f.school_id', $schoolId)
////      ->where('f.term_id', $currentTerm->id)
////      ->select([
////        'c.name as class_name',
////        DB::raw('SUM(f.expected_amount) as expected'),
////        DB::raw('SUM(f.amount_paid) as collected'),
////        DB::raw('SUM(f.amount_due) as outstanding'),
////        DB::raw('COUNT(DISTINCT f.student_id) as student_count')
////      ])
////      ->groupBy('c.id', 'c.name')
////      ->orderBy('c.level')
////      ->get();
////
////    // Get collection by payment method
////    $byPaymentMethod = DB::table('fees_payments as fp')
////      ->join('students as s', 'fp.student_id', '=', 's.id')
////      ->where('s.school_id', $schoolId)
////      ->where('fp.term_id', $currentTerm->id)
////      ->select([
////        'fp.payment_method',
////        DB::raw('SUM(fp.amount) as total'),
////        DB::raw('COUNT(*) as count')
////      ])
////      ->groupBy('fp.payment_method')
////      ->get();
////
////    // Get daily collections for trend chart (last 30 days)
////    $dailyCollections = DB::table('fees_payments as fp')
////      ->join('students as s', 'fp.student_id', '=', 's.id')
////      ->where('s.school_id', $schoolId)
////      ->where('fp.term_id', $currentTerm->id)
////      ->where('fp.created_at', '>=', now()->subDays(30))
////      ->select([
////        DB::raw('DATE(fp.created_at) as date'),
////        DB::raw('SUM(fp.amount) as total')
////      ])
////      ->groupBy(DB::raw('DATE(fp.created_at)'))
////      ->orderBy('date')
////      ->get();
////
////    // Get available terms for filter
////    $terms = Term::where('school_id', $schoolId)
////      ->orderBy('start_date', 'desc')
////      ->get();
////
////    return view('content.reports.collection-summary', [
////      'data' => [
////        'summary' => $summary,
////        'by_class' => $byClass,
////        'by_payment_method' => $byPaymentMethod,
////        'daily_collections' => $dailyCollections,
////        'term' => $currentTerm,
////        'terms' => $terms
////      ]
////    ]);
////  }
//
//  public function collectionSummary(Request $request)
//  {
//    $schoolId = auth()->user()->school_id;
//    $termId = $request->input('term_id');
//
//    $currentTerm = $termId
//      ? Term::find($termId)
//      : Term::where('school_id', $schoolId)->where('is_current', 1)->first();
//
//    if (!$currentTerm) {
//      // Fallback to most recent term
//      $currentTerm = Term::where('school_id', $schoolId)
//        ->orderBy('end_date', 'desc')
//        ->first();
//
//      if (!$currentTerm) {
//        return redirect()->back()->with('error', 'No terms found. Please create a term first.');
//      }
//    }
//
//    // ============================================
//    // STATEMENTS AS SINGLE SOURCE OF TRUTH
//    // ============================================
//
//    // Total billed = SUM of DEBIT transactions for term
//    $totalBilled = StudentStatement::where('school_id', $schoolId)
//      ->where('term_id', $currentTerm->id)
//      ->where('transaction_type', 'debit')
//      ->sum('amount');
//
//    // Total collected = SUM of CREDIT transactions (excluding EXCESS)
//    $totalCollected = StudentStatement::where('school_id', $schoolId)
//      ->where('term_id', $currentTerm->id)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->sum('amount');
//
//    // Get student payment status from latest balances (with proper school_id scope)
//    $studentBalances = DB::table('student_statements as ss')
//      ->join('students as s', 'ss.student_id', '=', 's.id')
//      ->where('ss.school_id', $schoolId)
//      ->where('s.deactivated', false)
//      ->whereRaw('ss.id = (
//        SELECT s2.id FROM student_statements s2
//        WHERE s2.student_id = ss.student_id
//        AND s2.school_id = ?
//        ORDER BY s2.transaction_date DESC, s2.id DESC
//        LIMIT 1
//      )', [$schoolId])
//      ->select('ss.student_id', 'ss.balance')
//      ->get();
//
//    // Calculate all metrics in single iteration (avoid iterating collection 3 times)
//    $totalOutstanding = 0;
//    $fullyPaid = 0;
//    $withBalance = 0;
//
//    foreach ($studentBalances as $student) {
//      if ($student->balance > 0) {
//        $totalOutstanding += $student->balance;
//        $withBalance++;
//      } else {
//        $fullyPaid++;
//      }
//    }
//
//    // Get students who have made at least one payment
//    $studentsWithPayments = StudentStatement::where('school_id', $schoolId)
//      ->where('term_id', $currentTerm->id)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->distinct('student_id')
//      ->count('student_id');
//
//    $partialPaid = $studentsWithPayments - $fullyPaid;
//    $partialPaid = max(0, $partialPaid);
//
//    // Students with no payments at all
//    $totalStudents = Student::where('school_id', $schoolId)
//      ->where('deactivated', false)
//      ->count();
//    $notPaid = $totalStudents - $studentsWithPayments;
//    $notPaid = max(0, $notPaid);
//
//    // Collection velocity (last 30 days vs previous 30 days)
//    // Note: Cross-term intentionally to show overall collection momentum
//    $last30Days = StudentStatement::where('school_id', $schoolId)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->where('transaction_date', '>=', now()->subDays(30))
//      ->sum('amount');
//
//    $previous30Days = StudentStatement::where('school_id', $schoolId)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->whereBetween('transaction_date', [now()->subDays(60), now()->subDays(30)])
//      ->sum('amount');
//
//    $velocityChange = $previous30Days > 0
//      ? round((($last30Days - $previous30Days) / $previous30Days) * 100, 1)
//      : ($last30Days > 0 ? 100 : 0); // If no previous but have current, show 100%
//
//    $dailyAverage = $last30Days > 0 ? round($last30Days / 30) : 0;
//
//    $summary = [
//      'total_expected' => $totalBilled,
//      'total_billed' => $totalBilled,
//      'total_collected' => $totalCollected,
//      'total_outstanding' => $totalOutstanding,
//      'total_students' => $totalStudents,
//      'fully_paid' => $fullyPaid,
//      'partial_paid' => $partialPaid,
//      'not_paid' => $notPaid,
//      'collection_rate' => $totalBilled > 0
//        ? round(($totalCollected / $totalBilled) * 100, 1)
//        : 0,
//      // New velocity metrics
//      'last_30_days' => $last30Days,
//      'previous_30_days' => $previous30Days,
//      'velocity_change' => $velocityChange,
//      'velocity_trend' => $velocityChange > 0 ? 'up' : ($velocityChange < 0 ? 'down' : 'stable'),
//      'daily_average' => $dailyAverage,
//    ];
//
//    // Component breakdown from payment_allocations (REAL DATA)
//    $byComponentCollected = DB::table('payment_allocations as pa')
//      ->join('fee_components as fc', 'pa.fee_component_id', '=', 'fc.id')
//      ->where('pa.school_id', $schoolId)
//      ->where('pa.term_id', $currentTerm->id)
//      ->select([
//        'fc.type',
//        'fc.name',
//        DB::raw('SUM(pa.amount) as collected'),
//      ])
//      ->groupBy('fc.type', 'fc.name')
//      ->get()
//      ->keyBy(fn($item) => $item->type . '_' . $item->name);
//
//    // Get expected amounts per component
//    $componentExpected = DB::table('fee_components as fc')
//      ->join('fees_structures as fs', 'fc.fees_structure_id', '=', 'fs.id')
//      ->join('fees as f', 'f.fees_structure_id', '=', 'fs.id')
//      ->where('fc.school_id', $schoolId)
//      ->where('fs.term_id', $currentTerm->id)
//      ->select([
//        'fc.type',
//        'fc.name',
//        DB::raw('SUM(fc.amount) as expected'),
//      ])
//      ->groupBy('fc.type', 'fc.name')
//      ->get();
//
//    // Merge expected with collected
//    $componentBreakdown = $componentExpected->map(function ($item) use ($byComponentCollected) {
//      $key = $item->type . '_' . $item->name;
//      $collected = $byComponentCollected->get($key);
//
//      $collectedAmount = $collected->collected ?? 0;
//      $outstanding = $item->expected - $collectedAmount;
//
//      return (object)[
//        'type' => $item->type,
//        'name' => $item->name,
//        'expected' => $item->expected,
//        'collected' => $collectedAmount,
//        'outstanding' => $outstanding,
//        'rate' => $item->expected > 0
//          ? round(($collectedAmount / $item->expected) * 100, 1)
//          : 0,
//      ];
//    })->values();
//
//    // Collection by class - FROM STATEMENTS
//    $byClass = DB::table('student_statements as ss')
//      ->join('students as s', 'ss.student_id', '=', 's.id')
//      ->join('classes as c', 's.class_id', '=', 'c.id')
//      ->where('ss.school_id', $schoolId)
//      ->where('ss.term_id', $currentTerm->id)
//      ->where('s.deactivated', false)
//      ->select([
//        'c.id as class_id',
//        'c.name as class_name',
//        'c.level',
//        DB::raw('SUM(CASE WHEN ss.transaction_type = "debit" THEN ss.amount ELSE 0 END) as expected'),
//        DB::raw('SUM(CASE WHEN ss.transaction_type = "credit" AND ss.reference NOT LIKE "%EXCESS%" THEN ss.amount ELSE 0 END) as collected'),
//        DB::raw('COUNT(DISTINCT ss.student_id) as student_count'),
//      ])
//      ->groupBy('c.id', 'c.name', 'c.level')
//      ->orderBy('c.level')
//      ->get()
//      ->map(function ($class) {
//        $classModel = Classes::find($class->class_id); // Use your actual model name
//        $class->name_level = $classModel ? $classModel->name_level : "{$class->level} - {$class->class_name}";
//        $class->outstanding = max(0, $class->expected - $class->collected);
//        $class->rate = $class->expected > 0
//          ? round(($class->collected / $class->expected) * 100, 1)
//          : 0;
//        return $class;
//      });
//
//    // Payment methods (from statements)
//    $byPaymentMethod = DB::table('student_statements as ss')
//      ->where('ss.school_id', $schoolId)
//      ->where('ss.term_id', $currentTerm->id)
//      ->where('ss.transaction_type', 'credit')
//      ->where('ss.reference', 'not like', 'FEES_ADJUSTMENT_%')
//      ->where('ss.reference', 'not like', 'BULK_FEES_ADJUSTMENT_%')
//      ->where('ss.reference', 'not like', 'TERM_%')
//      ->where('ss.reference', 'not like', 'BULK_UPLOAD_%')
//      ->where('ss.reference', 'not like', 'PRE_TERM_%')
//      ->where('ss.reference', 'not like', '%EXCESS%')
//      ->select([
//        DB::raw("CASE
//                WHEN ss.reference REGEXP '^[0-9]+$' THEN 'Mobile Money'
//                WHEN ss.description LIKE '%MSACCO%' THEN 'Mobile Money'
//                WHEN ss.reference LIKE 'CASH_%' THEN 'Cash'
//                WHEN ss.reference LIKE 'BANK_%' THEN 'Bank Transfer'
//                ELSE 'Other'
//            END as payment_method"),
//        DB::raw('SUM(ss.amount) as total'),
//        DB::raw('COUNT(*) as count'),
//      ])
//      ->groupBy(DB::raw("CASE
//            WHEN ss.reference REGEXP '^[0-9]+$' THEN 'Mobile Money'
//            WHEN ss.description LIKE '%MSACCO%' THEN 'Mobile Money'
//            WHEN ss.reference LIKE 'CASH_%' THEN 'Cash'
//            WHEN ss.reference LIKE 'BANK_%' THEN 'Bank Transfer'
//            ELSE 'Other'
//        END"))
//      ->get();
//
//    // Daily collections trend (last 30 days)
//    $dailyCollections = DB::table('student_statements as ss')
//      ->where('ss.school_id', $schoolId)
//      ->where('ss.transaction_type', 'credit')
//      ->where('ss.reference', 'not like', 'FEES_ADJUSTMENT_%')
//      ->where('ss.reference', 'not like', 'BULK_%')
//      ->where('ss.reference', 'not like', 'TERM_%')
//      ->where('ss.reference', 'not like', 'PRE_TERM_%')
//      ->where('ss.reference', 'not like', '%EXCESS%')
//      ->where('ss.transaction_date', '>=', now()->subDays(30))
//      ->select([
//        DB::raw('DATE(ss.transaction_date) as date'),
//        DB::raw('SUM(ss.amount) as total'),
//      ])
//      ->groupBy(DB::raw('DATE(ss.transaction_date)'))
//      ->orderBy('date')
//      ->get();
//
//    // Monthly collections trend (last 6 months)
//    $monthlyCollections = DB::table('student_statements as ss')
//      ->where('ss.school_id', $schoolId)
//      ->where('ss.transaction_type', 'credit')
//      ->where('ss.reference', 'not like', '%EXCESS%')
//      ->where('ss.transaction_date', '>=', now()->subMonths(6))
//      ->select([
//        DB::raw('DATE_FORMAT(ss.transaction_date, "%Y-%m") as month'),
//        DB::raw('SUM(ss.amount) as total'),
//      ])
//      ->groupBy(DB::raw('DATE_FORMAT(ss.transaction_date, "%Y-%m")'))
//      ->orderBy('month')
//      ->get();
//
//    // High risk students (large balances with no recent payments)
//    // First, get all last payment dates in one query to avoid N+1
//    // Note: We check ALL credit transactions (across all terms) to find when student last paid
//    $lastPaymentDates = DB::table('student_statements')
//      ->where('school_id', $schoolId)
//      ->where('transaction_type', 'credit')
//      // Exclude only system-generated entries, keep actual payments
//      ->where('reference', 'not like', 'FEES_ADJUSTMENT_%')
//      ->where('reference', 'not like', 'BULK_FEES_ADJUSTMENT_%')
//      ->where('reference', 'not like', 'TERM_%')
//      ->where('reference', 'not like', 'PRE_TERM_%')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->select([
//        'student_id',
//        DB::raw('MAX(transaction_date) as last_payment_date')
//      ])
//      ->groupBy('student_id')
//      ->pluck('last_payment_date', 'student_id');
//
//    $highRiskStudents = DB::table('student_statements as ss')
//      ->join('students as s', 'ss.student_id', '=', 's.id')
//      ->leftJoin('classes as c', 's.class_id', '=', 'c.id')
//      ->where('ss.school_id', $schoolId)
//      ->where('s.deactivated', false)
//      ->whereRaw('ss.id = (
//        SELECT s2.id FROM student_statements s2
//        WHERE s2.student_id = ss.student_id
//        AND s2.school_id = ?
//        ORDER BY s2.transaction_date DESC, s2.id DESC
//        LIMIT 1
//      )', [$schoolId])
//      ->where('ss.balance', '>', 100000) // High balance threshold - TODO: move to config
//      ->select([
//        's.id as student_id',
//        DB::raw('CONCAT(s.first_name, " ", s.surname) as student_name'),
//        's.student_code',
//        'c.name as class_name',
//        'c.level as class_level',
//        'ss.balance as outstanding',
//        'ss.transaction_date as last_transaction',
//      ])
//      ->orderByDesc('ss.balance')
//      ->limit(10)
//      ->get()
//      ->map(function ($student) use ($lastPaymentDates) {
//        // Format class name with level
//        $levelMapping = [
//          1 => 'Baby', 2 => 'Middle', 3 => 'Top', 4 => 'P1', 5 => 'P2', 6 => 'P3', 7 => 'P4', 8 => 'P5',
//          9 => 'P6', 10 => 'P7', 11 => 'S1', 12 => 'S2', 13 => 'S3', 14 => 'S4', 15 => 'S5', 16 => 'S6',
//          17 => 'First Year', 18 => 'Second Year', 19 => 'Third Year', 20 => 'Fourth Year'
//        ];
//        $humanReadableLevel = $levelMapping[$student->class_level ?? 0] ?? '';
//        $student->formatted_class_name = $humanReadableLevel
//          ? "{$humanReadableLevel} - {$student->class_name}"
//          : $student->class_name;
//
//        $lastPaymentDate = $lastPaymentDates->get($student->student_id);
//
//        if ($lastPaymentDate) {
//          $daysSincePayment = now()->diffInDays($lastPaymentDate);
//          $student->days_since_payment = $daysSincePayment;
//          $student->days_display = $daysSincePayment . ' days';
//        } else {
//          $student->days_since_payment = 999; // For sorting/risk calculation
//          $student->days_display = 'Never paid';
//        }
//
//        $student->risk_level = $student->days_since_payment > 60 || $student->outstanding > 500000 ? 'high' : 'medium';
//        return $student;
//      });
//
//    $terms = Term::where('school_id', $schoolId)
//      ->orderBy('start_date', 'desc')
//      ->get();
//
//    return view('content.reports.collections-report', [
//      'data' => [
//        'summary' => $summary,
//        'by_component' => $componentBreakdown,
//        'by_class' => $byClass,
//        'by_payment_method' => $byPaymentMethod,
//        'daily_collections' => $dailyCollections,
//        'monthly_collections' => $monthlyCollections,
//        'high_risk_students' => $highRiskStudents,
//        'term' => $currentTerm,
//        'terms' => $terms,
//      ]
//    ]);
//  }
//
//  /**
//   * Export Collection Summary Report
//   * Uses student_statements as single source of truth (matches display view)
//   */
//  public function exportCollectionSummary(Request $request, string $format)
//  {
//    $schoolId = auth()->user()->school_id;
//    $termId = $request->input('term_id');
//
//    $currentTerm = $termId
//      ? Term::find($termId)
//      : Term::where('school_id', $schoolId)->where('is_current', 1)->first();
//
//    if (!$currentTerm) {
//      return back()->with('error', 'No term selected');
//    }
//
//    // Use statements as single source of truth (same as display view)
//    $totalBilled = StudentStatement::where('school_id', $schoolId)
//      ->where('term_id', $currentTerm->id)
//      ->where('transaction_type', 'debit')
//      ->sum('amount');
//
//    $totalCollected = StudentStatement::where('school_id', $schoolId)
//      ->where('term_id', $currentTerm->id)
//      ->where('transaction_type', 'credit')
//      ->where('reference', 'not like', '%EXCESS%')
//      ->sum('amount');
//
//    // Get outstanding from latest balances
//    $totalOutstanding = DB::table('student_statements as ss')
//      ->join('students as s', 'ss.student_id', '=', 's.id')
//      ->where('ss.school_id', $schoolId)
//      ->where('s.deactivated', false)
//      ->whereRaw('ss.id = (
//        SELECT s2.id FROM student_statements s2
//        WHERE s2.student_id = ss.student_id
//        AND s2.school_id = ?
//        ORDER BY s2.transaction_date DESC, s2.id DESC
//        LIMIT 1
//      )', [$schoolId])
//      ->where('ss.balance', '>', 0)
//      ->sum('ss.balance');
//
//    $collectionRate = $totalBilled > 0
//      ? round(($totalCollected / $totalBilled) * 100, 1)
//      : 0;
//
//    $data = [
//      'title' => 'Collection Summary Report - ' . $currentTerm->name,
//      'generated_at' => now()->format('F j, Y'),
//      'summary' => [
//        'Total Billed' => 'UGX ' . number_format($totalBilled),
//        'Total Collected' => 'UGX ' . number_format($totalCollected),
//        'Outstanding' => 'UGX ' . number_format($totalOutstanding),
//        'Collection Rate' => $collectionRate . '%',
//      ]
//    ];
//
//    $title = 'Collection_Summary_' . str_replace(' ', '_', $currentTerm->name);
//
//    if ($format === 'pdf') {
//      $pdf = Pdf::loadView('content.reports.pdf', ['data' => $data]);
//      return $pdf->download($title . '.pdf');
//    }
//
//    return Excel::download(new ReportExport($data), $title . '.xlsx');
//  }
//}


namespace App\Http\Controllers\others;

use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateScheduledReport;
use App\Models\Report;
use App\Models\ReportTemplate;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Services\reports\AgedReceivablesReportService;
use App\Services\reports\FeesReportService;
use App\Services\reports\FeeTypeBreakdownReportService;
use App\Services\reports\ReportBuilderService;
use App\Services\reports\StudentAttendanceReportService;
use App\Services\reports\StudentPerformanceReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{

  public function index()
  {
    $schoolId = auth()->user()->school_id;

    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', true)
      ->first();

    if (!$currentTerm) {
      // Try to get the most recent term as fallback
      $currentTerm = Term::where('school_id', $schoolId)
        ->orderBy('end_date', 'desc')
        ->first();

      if (!$currentTerm) {
        return view('content.reports.index', [
          'summary' => [
            'total_collected' => 0,
            'total_due' => 0,
            'total_billed' => 0,
            'completion_rate' => 0,
            'total_students' => 0,
            'collection_velocity' => 0,
          ]
        ])->with('error', 'No terms found. Please create a term first.');
      }
    }

    // Use STATEMENTS as single source of truth
    $totalBilled = StudentStatement::where('school_id', $schoolId)
      ->where('term_id', $currentTerm->id)
      ->where('transaction_type', 'debit')
      ->sum('amount');

    $totalPaid = StudentStatement::where('school_id', $schoolId)
      ->where('term_id', $currentTerm->id)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%EXCESS%')
      ->sum('amount');

    // Get outstanding from latest balances (with proper school_id scope)
    $totalOutstanding = DB::table('student_statements as ss')
      ->join('students as s', 'ss.student_id', '=', 's.id')
      ->where('ss.school_id', $schoolId)
      ->where('s.deactivated', false)
      ->whereRaw('ss.id = (
        SELECT s2.id FROM student_statements s2
        WHERE s2.student_id = ss.student_id
        AND s2.school_id = ?
        ORDER BY s2.transaction_date DESC, s2.id DESC
        LIMIT 1
      )', [$schoolId])
      ->where('ss.balance', '>', 0)
      ->sum('ss.balance');

    // Collection velocity (last 30 days vs previous 30 days)
    // Note: This is cross-term intentionally to show overall collection momentum
    // Add term_id filter if you want term-specific velocity
    $last30Days = StudentStatement::where('school_id', $schoolId)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%EXCESS%')
      ->where('transaction_date', '>=', now()->subDays(30))
      ->sum('amount');

    $previous30Days = StudentStatement::where('school_id', $schoolId)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%EXCESS%')
      ->whereBetween('transaction_date', [now()->subDays(60), now()->subDays(30)])
      ->sum('amount');

    $velocityChange = $previous30Days > 0
      ? round((($last30Days - $previous30Days) / $previous30Days) * 100, 1)
      : ($last30Days > 0 ? 100 : 0); // If no previous but have current, show 100% increase

    $summary = [
      'total_billed' => $totalBilled,
      'total_collected' => $totalPaid,
      'total_due' => $totalOutstanding,
      'completion_rate' => $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 0, // Return 0 not 100 when no bills
      'total_students' => Student::where('school_id', $schoolId)
        ->where('deactivated', 0)
        ->count(),
      'collection_velocity' => $velocityChange,
      'last_30_days' => $last30Days,
    ];

    return view('content.reports.index', compact('summary', 'currentTerm'));
  }

  public function builder(Request $request): View
  {
    if (!Gate::allows('view-reports') || !Gate::allows('create-reports')) {
      abort(403, 'Unauthorized action.');
    }

    if ($request->isMethod('post')) {
      $validated = $request->validate([
        'name' => 'required|string|max:255',
        'type' => 'required|in:fees,attendance,performance',
        'group_by' => 'required|in:term_id,class_id,student_id',
        'metrics' => 'required|array|min:1',
        'metrics.*.name' => 'required|string|max:255',
        'metrics.*.type' => 'required|in:sum,avg,count',
        'metrics.*.column' => 'required|string|max:255',
        'term_id' => 'nullable|exists:terms,id',
        'class_id' => 'nullable|exists:classes,id',
        'subject_id' => 'nullable|exists:subjects,id',
        'date_range.start' => 'nullable|date',
        'date_range.end' => 'nullable|date|after_or_equal:date_range.start',
      ]);

      $template = app(ReportBuilderService::class)->createTemplate($validated);
      return redirect()->route('reports.generate', ['type' => $template->type, 'template_id' => $template->id])
        ->with('success', 'Report template created successfully.');
    }

    return view('content.reports.builder', [
      'templates' => ReportTemplate::where('school_id', auth()->user()->school_id)->get(),
    ]);
  }

  public function deleteTemplate(int $id)
  {
    $template = ReportTemplate::where('id', $id)
      ->where('school_id', auth()->user()->school_id)
      ->firstOrFail();

    $template->delete();

    return response()->json(['success' => true]);
  }

  /**
   * Display the Fee Type Breakdown Report
   */
  public function feeTypeBreakdown(Request $request)
  {
    $filters = $this->resolveFeeTypeFilters($request);

    $service = app(FeeTypeBreakdownReportService::class);
    $data = $service->generate($filters, true);

    $schoolId = auth()->user()->school_id;
    $terms = Term::where('school_id', $schoolId)->orderBy('start_date', 'desc')->get();
    $filterOptions = [
      'terms' => $terms,
      'years' => DB::table('fees_structures')->where('school_id', $schoolId)
        ->whereNotNull('year')->distinct()->orderBy('year', 'desc')->pluck('year'),
      'classes' => \App\Models\Classes::where('school_id', $schoolId)->whereNotNull('level')
        ->orderBy('level')->get(['name', 'level'])->unique('level')
        ->map(fn ($c) => (object) ['level' => $c->level, 'name' => $c->level_name])->values(),
      'component_types' => \App\Models\FeeComponent::TYPES,
    ];

    return view('content.reports.fee-type-breakdown', compact('data', 'filters', 'filterOptions'));
  }

  /**
   * Fee type breakdown filters. With no term chosen the report opens on the current term;
   * term_id=all widens it to every term on record.
   */
  protected function resolveFeeTypeFilters(Request $request): array
  {
    $filters = array_filter(
      $request->only(['term_id', 'academic_year', 'class_level', 'scholar_type', 'component_type']),
      fn($v) => $v !== null && $v !== ''
    );

    if (!$request->has('term_id') && empty($filters['academic_year'])) {
      $current = Term::where('school_id', auth()->user()->school_id)->where('is_current', 1)->first();
      if ($current) {
        $filters['term_id'] = $current->id;
      }
    }

    if (($filters['term_id'] ?? null) === 'all') {
      unset($filters['term_id']);
    }

    if (!empty($filters['scholar_type']) && !in_array($filters['scholar_type'], ['day', 'boarding'], true)) {
      unset($filters['scholar_type']);
    }

    return $filters;
  }

  public function generate(Request $request, string $type)
  {
    if (!Gate::allows("view-{$type}-reports")) {
      return redirect()->route('reports.index')
        ->with('error', 'You do not have permission to view ' . str_replace('-', ' ', $type) . ' reports.');
    }

    $filters = $request->validate([
      'term_id' => 'nullable|exists:terms,id',
      'class_id' => 'nullable|exists:classes,id',
      'student_id' => 'nullable|exists:students,id',
      'subject_id' => 'nullable|exists:subjects,id',
      'date_range.start' => 'nullable|date',
      'date_range.end' => 'nullable|date|after_or_equal:date_range.start',
      'export_format' => 'nullable|in:pdf,excel,csv',
      'include_charts' => 'nullable|boolean',
      'schedule' => 'nullable|in:daily,weekly,monthly',
      'template_id' => 'nullable|exists:report_templates,id',
      'status' => 'nullable|in:outstanding,paid,partial',
      'period' => 'nullable|in:recent_payments,this_month,last_month,this_week',
      'attendance_below' => 'nullable|numeric|min:0|max:100',
    ]);

    $includeCharts = filter_var($filters['include_charts'] ?? false, FILTER_VALIDATE_BOOLEAN);

    $report = Report::create([
      'school_id' => auth()->user()->school_id,
      'user_id' => auth()->user()->id,
      'type' => $type,
      'filters' => array_filter($filters, fn($key) => !in_array($key, ['export_format', 'include_charts', 'schedule', 'template_id']), ARRAY_FILTER_USE_KEY),
      'export_format' => $filters['export_format'] ?? null,
      'schedule' => $filters['schedule'] ?? null,
      'template_id' => $filters['template_id'] ?? null,
    ]);

    if ($filters['template_id'] ?? false) {
      $template = ReportTemplate::findOrFail($filters['template_id']);
      $service = app(ReportBuilderService::class);
      $data = $service->generateFromTemplate($template, $filters, $includeCharts);
    } else {
      $service = match ($type) {
        'fee-collection' => app(FeesReportService::class),
        'fee-type-breakdown' => app(FeeTypeBreakdownReportService::class),
        'aged-receivables' => app(AgedReceivablesReportService::class),
        'student-performance' => app(StudentPerformanceReportService::class),
        'student-attendance' => app(StudentAttendanceReportService::class),
        default => abort(404, 'Invalid report type.'),
      };
      $data = $service->generate($filters, $includeCharts);
    }

    $data['charts'] = $data['charts'] ?? [];

    if (!isset($data['detailed_data'])) {
      Log::warning("Report service for {$type} did not provide detailed_data");
      $data['detailed_data'] = [];
    }

    if ($filters['schedule'] ?? false) {
      GenerateScheduledReport::dispatch($report)->onQueue('reports');
      return redirect()->route('reports.index')
        ->with('success', 'Report scheduled successfully.');
    }

    if ($filters['export_format'] ?? false) {
      if (!Gate::allows('export-reports')) {
        return redirect()->back()
          ->with('error', 'You do not have permission to export reports.')
          ->withInput();
      }
      return $this->exportReport($report, $data);
    }

    return view('content.reports.show', [
      'data' => $data,
      'report' => $report,
      'chartScripts' => $this->generateChartScripts($data['charts'], $type),
    ]);
  }

  protected function exportReport(Report $report, array $data): BinaryFileResponse
  {
    $title = $this->reportFilename($data['title'] ?? 'Report');
    switch ($report->export_format) {
      case 'pdf':
        $pdf = Pdf::loadView('content.reports.pdf', ['data' => $data]);
        Storage::put('public/reports/' . $report->id . '.pdf', $pdf->output());
        return $pdf->download($title . '.pdf');
      case 'excel':
        return Excel::download(new ReportExport($data), $title . '.xlsx');
      case 'csv':
        return Excel::download(new ReportExport($data), $title . '.csv', \Maatwebsite\Excel\Excel::CSV);
      default:
        throw new InvalidArgumentException('Invalid export format');
    }
  }

  protected function generateChartScripts(array $charts, string $type): array
  {
    $scripts = [];
    foreach ($charts as $key => $chart) {
      $chartId = match ($type) {
        'fee-collection' => 'feeChart',
        'fee-type-breakdown' => 'feeTypeChart',
        'aged-receivables' => 'agingChart',
        'student-performance' => 'performanceChart',
        'student-attendance' => 'attendanceChart',
        default => 'customChart-' . $key,
      };
      $scripts[$key] = [
        'id' => $chartId,
        'config' => json_encode($chart['config']),
      ];
    }
    return $scripts;
  }

  /**
   * Export Fee Type Breakdown Report
   */
  public function exportFeeTypeBreakdown(Request $request, string $format)
  {
    $filters = $this->resolveFeeTypeFilters($request);

    $service = app(FeeTypeBreakdownReportService::class);
    $data = $service->generate($filters, false);

    $title = $this->reportFilename($data['title'] ?? 'Report');

    if ($format === 'pdf') {
      $pdf = Pdf::loadView('content.reports.pdf', ['data' => $data]);
      return $pdf->download($title . '.pdf');
    }

    return Excel::download(new ReportExport($data), $title . '.xlsx');
  }

  // ========================================================================
  // FEE TYPE BREAKDOWN REPORT
  // ========================================================================

  /**
   * API endpoint for Fee Type Summary (dashboard widget)
   */
  public function feeTypeSummaryApi(Request $request): JsonResponse
  {
    $termId = $request->input('term_id');

    $service = app(FeeTypeBreakdownReportService::class);
    $summary = $service->getDashboardSummary($termId);

    return response()->json([
      'success' => true,
      'data' => $summary,
    ]);
  }

  /**
   * Display the Aged Receivables Report - Actionable Version
   * Designed for bursars to actually collect fees
   */
  public function agedReceivables(Request $request): \Illuminate\Contracts\View\View|\Illuminate\Foundation\Application|Factory|Application
  {
    $data = $this->agedReceivablesData($request);

    return view('content.reports.aged-receivables', compact('data'));
  }

  /**
   * Aged receivables figures, shared by the page and its exports so both always agree
   */
  protected function agedReceivablesData(Request $request): array
  {
    $schoolId = auth()->user()->school_id;

    // Get filter inputs
    $filters = [
      'term_id' => $request->input('term_id'),
      'class_id' => $request->input('class_id'),
      'age_bucket' => $request->input('age_bucket'), // 'all', '0-30', '31-60', '61-90', '91+'
      'min_balance' => $request->input('min_balance'),
      'search' => $request->input('search'),
    ];

    // Get current term
    $currentTerm = $filters['term_id']
      ? Term::find($filters['term_id'])
      : Term::where('school_id', $schoolId)->where('is_current', 1)->first();

    if (!$currentTerm) {
      $currentTerm = Term::where('school_id', $schoolId)
        ->orderBy('end_date', 'desc')
        ->first();
    }

    // Get terms and classes for filter dropdowns
    $terms = Term::where('school_id', $schoolId)
      ->orderBy('start_date', 'desc')
      ->get();

    $classes = DB::table('classes')
      ->where('school_id', $schoolId)
      ->orderBy('level')
      ->select('id', 'name', 'level')
      ->get()
      ->map(function ($class) {
        $levelMapping = [
          1 => 'Baby', 2 => 'Middle', 3 => 'Top', 4 => 'P1', 5 => 'P2', 6 => 'P3', 7 => 'P4', 8 => 'P5',
          9 => 'P6', 10 => 'P7', 11 => 'S1', 12 => 'S2', 13 => 'S3', 14 => 'S4', 15 => 'S5', 16 => 'S6',
        ];
        $class->display_name = ($levelMapping[$class->level] ?? '') . ' - ' . $class->name;
        return $class;
      });

    // Build main query - students with outstanding balances
    $query = DB::table('student_statements as ss')
      ->join('students as s', 'ss.student_id', '=', 's.id')
      ->leftJoin('classes as c', 's.class_id', '=', 'c.id')
      ->where('ss.school_id', $schoolId)
      ->where('s.deactivated', false)
      // Closing balance within the selected term (the term filter used to be ignored)
      ->whereRaw('ss.id = (
        SELECT s2.id FROM student_statements s2
        WHERE s2.student_id = ss.student_id
        AND s2.school_id = ?
        AND s2.term_id = ?
        ORDER BY s2.transaction_date DESC, s2.id DESC
        LIMIT 1
      )', [$schoolId, $currentTerm?->id ?? 0])
      ->where('ss.balance', '>', 0)
      ->select([
        's.id as student_id',
        's.first_name',
        's.surname',
        's.student_code',
        's.parent_guardian',
        's.parent_guardian_contact',
        's.class_id',
        'c.name as class_name',
        'c.level as class_level',
        'ss.balance as outstanding',
        'ss.transaction_date as last_statement_date',
        'ss.term_id',
      ]);

    // Apply class filter
    if (!empty($filters['class_id'])) {
      $query->where('s.class_id', $filters['class_id']);
    }

    // Apply min balance filter
    if (!empty($filters['min_balance'])) {
      $query->where('ss.balance', '>=', $filters['min_balance']);
    }

    // Apply search filter
    if (!empty($filters['search'])) {
      $search = $filters['search'];
      $query->where(function ($q) use ($search) {
        $q->where('s.first_name', 'like', "%{$search}%")
          ->orWhere('s.surname', 'like', "%{$search}%")
          ->orWhere('s.student_code', 'like', "%{$search}%")
          ->orWhere('s.parent_guardian', 'like', "%{$search}%")
          ->orWhere('s.parent_guardian_contact', 'like', "%{$search}%");
      });
    }

    $students = $query->orderByDesc('ss.balance')->get();

    // Age each balance from its oldest UNPAID charge. Payments clear the oldest
    // charges first, so walk the student's charges (up to this term) from newest
    // to oldest until the outstanding amount is used up. The first charge ever
    // posted is the wrong date: it is usually long paid.
    $charges = DB::table('student_statements as d')
      ->join('terms as t', 'd.term_id', '=', 't.id')
      ->where('d.school_id', $schoolId)
      ->where('d.transaction_type', 'debit')
      ->whereRaw("COALESCE(d.reference,'') NOT LIKE 'TERM\\_TRANSITION%'")
      ->when($currentTerm, fn ($q) => $q->where('t.start_date', '<=', $currentTerm->start_date))
      ->whereIn('d.student_id', $students->pluck('student_id'))
      ->orderByDesc('d.transaction_date')
      ->orderByDesc('d.id')
      ->get(['d.student_id', 'd.amount', 'd.transaction_date'])
      ->groupBy('student_id');

    $firstDebitDates = $students->mapWithKeys(function ($student) use ($charges) {
      $remaining = (float) $student->outstanding;
      $date = null;
      foreach ($charges->get($student->student_id, []) as $charge) {
        $date = $charge->transaction_date;
        $remaining -= (float) $charge->amount;
        if ($remaining <= 0) {
          break;
        }
      }
      return [$student->student_id => $date];
    })->filter();

    // Get last payment date per student
    $lastPaymentDates = DB::table('student_statements')
      ->where('school_id', $schoolId)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', 'FEES_ADJUSTMENT_%')
      ->where('reference', 'not like', 'BULK_FEES_ADJUSTMENT_%')
      ->where('reference', 'not like', 'TERM_%')
      ->where('reference', 'not like', 'PRE_TERM_%')
      ->where('reference', 'not like', '%EXCESS%')
      ->whereIn('student_id', $students->pluck('student_id'))
      ->select('student_id', DB::raw('MAX(transaction_date) as last_payment_date'))
      ->groupBy('student_id')
      ->pluck('last_payment_date', 'student_id');

    // Process students with age calculations
    $termStartDate = $currentTerm ? Carbon::parse($currentTerm->start_date) : now();
    $today = now();

    $levelMapping = [
      1 => 'Baby', 2 => 'Middle', 3 => 'Top', 4 => 'P1', 5 => 'P2', 6 => 'P3', 7 => 'P4', 8 => 'P5',
      9 => 'P6', 10 => 'P7', 11 => 'S1', 12 => 'S2', 13 => 'S3', 14 => 'S4', 15 => 'S5', 16 => 'S6',
    ];

    $processedStudents = $students->map(function ($student) use ($termStartDate, $today, $firstDebitDates, $lastPaymentDates, $levelMapping) {
      // Format class name
      $levelName = $levelMapping[$student->class_level ?? 0] ?? '';
      $student->formatted_class = $levelName ? "{$levelName} - {$student->class_name}" : $student->class_name;
      $student->student_name = trim($student->first_name . ' ' . $student->surname);

      // Format phone for WhatsApp (Uganda format)
      $phone = preg_replace('/[^0-9]/', '', $student->parent_guardian_contact ?? '');
      if (strlen($phone) === 9) {
        $phone = '256' . $phone; // Add country code
      } elseif (strlen($phone) === 10 && str_starts_with($phone, '0')) {
        $phone = '256' . substr($phone, 1);
      }
      $student->whatsapp_phone = $phone;
      $student->whatsapp_link = $phone ? "https://wa.me/{$phone}" : null;

      // Calculate 3 age metrics
      // 1. Days since term start
      $student->days_since_term = $termStartDate->diffInDays($today);

      // 2. Days since the oldest unpaid charge was posted
      $firstDebit = $firstDebitDates->get($student->student_id);
      $student->days_since_fee_posted = $firstDebit
        ? Carbon::parse($firstDebit)->diffInDays($today)
        : $student->days_since_term;

      // 3. Days since last payment
      $lastPayment = $lastPaymentDates->get($student->student_id);
      if ($lastPayment) {
        $student->days_since_payment = Carbon::parse($lastPayment)->diffInDays($today);
        $student->last_payment_date = Carbon::parse($lastPayment)->format('M d, Y');
      } else {
        $student->days_since_payment = 999;
        $student->last_payment_date = 'Never';
      }

      // Determine age bucket (based on days since fee posted - most accurate)
      $days = $student->days_since_fee_posted;
      if ($days <= 30) {
        $student->age_bucket = '0-30';
        $student->age_bucket_label = 'Current';
        $student->age_bucket_color = 'success';
      } elseif ($days <= 60) {
        $student->age_bucket = '31-60';
        $student->age_bucket_label = 'Warning';
        $student->age_bucket_color = 'warning';
      } elseif ($days <= 90) {
        $student->age_bucket = '61-90';
        $student->age_bucket_label = 'Overdue';
        $student->age_bucket_color = 'orange';
      } else {
        $student->age_bucket = '91+';
        $student->age_bucket_label = 'Critical';
        $student->age_bucket_color = 'danger';
      }

      // Recommended action
      if ($days <= 30) {
        $student->recommended_action = 'No action needed';
      } elseif ($days <= 60) {
        $student->recommended_action = 'Send WhatsApp reminder';
      } elseif ($days <= 90) {
        $student->recommended_action = 'Send formal letter';
      } else {
        $student->recommended_action = 'Escalate - consider send home';
      }

      return $student;
    });

    // Apply age bucket filter
    if (!empty($filters['age_bucket']) && $filters['age_bucket'] !== 'all') {
      $processedStudents = $processedStudents->filter(function ($student) use ($filters) {
        return $student->age_bucket === $filters['age_bucket'];
      });
    }

    // Calculate summary stats
    $totalOutstanding = $processedStudents->sum('outstanding');
    $studentCount = $processedStudents->count();
    $avgBalance = $studentCount > 0 ? round($totalOutstanding / $studentCount) : 0;

    // Bucket counts
    $bucketCounts = [
      '0-30' => ['count' => 0, 'amount' => 0, 'label' => 'Current (0-30)', 'color' => '#12b886'],
      '31-60' => ['count' => 0, 'amount' => 0, 'label' => 'Warning (31-60)', 'color' => '#fab005'],
      '61-90' => ['count' => 0, 'amount' => 0, 'label' => 'Overdue (61-90)', 'color' => '#fd7e14'],
      '91+' => ['count' => 0, 'amount' => 0, 'label' => 'Critical (91+)', 'color' => '#fa5252'],
    ];

    foreach ($processedStudents as $student) {
      $bucket = $student->age_bucket;
      if (isset($bucketCounts[$bucket])) {
        $bucketCounts[$bucket]['count']++;
        $bucketCounts[$bucket]['amount'] += $student->outstanding;
      }
    }

    // Calculate percentages
    foreach ($bucketCounts as $key => $bucket) {
      $bucketCounts[$key]['percentage'] = $totalOutstanding > 0
        ? round(($bucket['amount'] / $totalOutstanding) * 100, 1)
        : 0;
      $bucketCounts[$key]['formatted_amount'] = 'UGX ' . number_format($bucket['amount']);
    }

    $data = [
      'students' => $processedStudents->values(),
      'summary' => [
        'total_outstanding' => $totalOutstanding,
        'formatted_total' => 'UGX ' . number_format($totalOutstanding),
        'student_count' => $studentCount,
        'avg_balance' => $avgBalance,
        'formatted_avg' => 'UGX ' . number_format($avgBalance),
      ],
      'buckets' => $bucketCounts,
      'filters' => $filters,
      'current_term' => $currentTerm,
      'terms' => $terms,
      'classes' => $classes,
      'as_of_date' => now()->format('F d, Y'),
      'thresholds' => [
        'warning' => 31,
        'overdue' => 61,
        'critical' => 91,
      ],
    ];

    return $data;
  }

  /**
   * Export Aged Receivables Report
   */
  public function exportAgedReceivables(Request $request, string $format): Response|BinaryFileResponse
  {
    // Same figures and filters as the page (the old service export ignored the page's filters)
    $f = $this->agedReceivablesData($request);
    $students = $f['students'];

    // "Export selected" sends the ticked student ids
    if ($request->filled('students')) {
      $ids = array_map('intval', explode(',', (string) $request->input('students')));
      $students = $students->whereIn('student_id', $ids)->values();
    }

    $termLabel = $f['current_term'] ? $this->termLabel($f['current_term']) : 'No term';
    $total = $students->sum('outstanding');

    $data = [
      'title' => 'Aged Receivables - ' . $termLabel,
      'generated_at' => now()->format('F j, Y H:i'),
      'sections' => [
        [
          'title' => 'Summary',
          'headings' => ['Measure', 'Value'],
          'rows' => [
            ['Term', $termLabel],
            ['As of', $f['as_of_date']],
            ['Students with a balance', $students->count()],
            ['Total outstanding (UGX)', (float) $total],
            ['Average balance (UGX)', $students->count() ? round($total / $students->count()) : 0],
          ],
        ],
        [
          'title' => 'By age (days since the oldest unpaid charge)',
          'headings' => ['Bucket', 'Students', 'Outstanding (UGX)', 'Share (%)'],
          'rows' => collect($f['buckets'])->keys()->map(function ($key) use ($f, $students, $total) {
            $in = $students->where('age_bucket', $key);
            return [
              $f['buckets'][$key]['label'],
              $in->count(),
              (float) $in->sum('outstanding'),
              $total > 0 ? round($in->sum('outstanding') / $total * 100, 1) : 0.0,
            ];
          })->all(),
        ],
        [
          'title' => 'Students',
          'headings' => ['Student', 'Code', 'Class', 'Parent / guardian', 'Contact', 'Outstanding (UGX)', 'Days outstanding', 'Bucket', 'Last payment', 'Recommended action'],
          'rows' => $students->map(fn ($s) => [
            trim($s->first_name . ' ' . $s->surname),
            (string) $s->student_code,
            (string) $s->formatted_class,
            (string) $s->parent_guardian,
            (string) $s->parent_guardian_contact,
            (float) $s->outstanding,
            (int) $s->days_since_fee_posted,
            $s->age_bucket_label,
            $s->last_payment_date,
            $s->recommended_action,
          ])->all(),
        ],
      ],
    ];

    $title = $this->reportFilename($data['title']);

    if ($format === 'pdf') {
      $pdf = Pdf::loadView('content.reports.pdf', ['data' => $data]);
      return $pdf->download($title . '.pdf');
    }

    return Excel::download(new ReportExport($data), $title . '.xlsx');
  }

  // ========================================================================
  // AGED RECEIVABLES REPORT
  // ========================================================================

  /**
   * API endpoint for Aged Receivables Summary (dashboard widget)
   */
  public function agedReceivablesSummaryApi(): JsonResponse
  {
    $service = app(AgedReceivablesReportService::class);
    $summary = $service->getDashboardSummary();

    return response()->json([
      'success' => true,
      'data' => $summary,
    ]);
  }

  /**
   * Display the Collection Summary Report
   */
//  public function collectionSummary(Request $request)
//  {
//    $schoolId = auth()->user()->school_id;
//    $termId = $request->input('term_id');
//
//    $currentTerm = $termId
//      ? Term::find($termId)
//      : Term::where('school_id', $schoolId)->where('is_current', 1)->first();
//
//    if (!$currentTerm) {
//      return view('content.reports.collection-summary', [
//        'data' => [
//          'summary' => [],
//          'by_class' => [],
//          'by_payment_method' => [],
//          'daily_collections' => [],
//          'term' => null
//        ]
//      ])->with('error', 'No current term set');
//    }
//
//    // Get overall summary
//    $fees = Fees::where('school_id', $schoolId)
//      ->where('term_id', $currentTerm->id)
//      ->get();
//
//    $summary = [
//      'total_expected' => $fees->sum('expected_amount'),
//      'total_collected' => $fees->sum('amount_paid'),
//      'total_outstanding' => $fees->sum('amount_due'),
//      'collection_rate' => $fees->sum('expected_amount') > 0
//        ? round(($fees->sum('amount_paid') / $fees->sum('expected_amount')) * 100, 1)
//        : 0,
//      'total_students' => $fees->count(),
//      'fully_paid' => $fees->where('amount_due', 0)->count(),
//      'partial_paid' => $fees->where('amount_paid', '>', 0)->where('amount_due', '>', 0)->count(),
//      'not_paid' => $fees->where('amount_paid', 0)->count()
//    ];
//
//    // Get collection by class
//    $byClass = DB::table('fees as f')
//      ->join('students as s', 'f.student_id', '=', 's.id')
//      ->join('classes as c', 's.class_id', '=', 'c.id')
//      ->where('f.school_id', $schoolId)
//      ->where('f.term_id', $currentTerm->id)
//      ->select([
//        'c.name as class_name',
//        DB::raw('SUM(f.expected_amount) as expected'),
//        DB::raw('SUM(f.amount_paid) as collected'),
//        DB::raw('SUM(f.amount_due) as outstanding'),
//        DB::raw('COUNT(DISTINCT f.student_id) as student_count')
//      ])
//      ->groupBy('c.id', 'c.name')
//      ->orderBy('c.level')
//      ->get();
//
//    // Get collection by payment method
//    $byPaymentMethod = DB::table('fees_payments as fp')
//      ->join('students as s', 'fp.student_id', '=', 's.id')
//      ->where('s.school_id', $schoolId)
//      ->where('fp.term_id', $currentTerm->id)
//      ->select([
//        'fp.payment_method',
//        DB::raw('SUM(fp.amount) as total'),
//        DB::raw('COUNT(*) as count')
//      ])
//      ->groupBy('fp.payment_method')
//      ->get();
//
//    // Get daily collections for trend chart (last 30 days)
//    $dailyCollections = DB::table('fees_payments as fp')
//      ->join('students as s', 'fp.student_id', '=', 's.id')
//      ->where('s.school_id', $schoolId)
//      ->where('fp.term_id', $currentTerm->id)
//      ->where('fp.created_at', '>=', now()->subDays(30))
//      ->select([
//        DB::raw('DATE(fp.created_at) as date'),
//        DB::raw('SUM(fp.amount) as total')
//      ])
//      ->groupBy(DB::raw('DATE(fp.created_at)'))
//      ->orderBy('date')
//      ->get();
//
//    // Get available terms for filter
//    $terms = Term::where('school_id', $schoolId)
//      ->orderBy('start_date', 'desc')
//      ->get();
//
//    return view('content.reports.collection-summary', [
//      'data' => [
//        'summary' => $summary,
//        'by_class' => $byClass,
//        'by_payment_method' => $byPaymentMethod,
//        'daily_collections' => $dailyCollections,
//        'term' => $currentTerm,
//        'terms' => $terms
//      ]
//    ]);
//  }

  /**
   * Collection Summary for one term, read from that term's ledger rows.
   * due = arrears brought forward + this term's charges; collectible = due - adjustments - excess applied;
   * collection rate = (collectible - outstanding) / collectible.
   */
  public function collectionSummary(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    $terms = Term::where('school_id', $schoolId)->orderByDesc('start_date')->get();
    $term = $this->resolveReportTerm($schoolId, $request->input('term_id'));

    $data = $term ? $this->collectionFigures($schoolId, $term) : [];
    $data['term'] = $term;
    $data['term_label'] = $term ? $this->termLabel($term) : 'No term';
    $data['terms'] = $terms->map(fn ($t) => (object) ['id' => $t->id, 'label' => $this->termLabel($t), 'is_current' => (bool) $t->is_current]);

    return view('content.reports.collections-report', ['data' => $data]);
  }

  /** Export the Collection Summary (pdf or excel) with the same figures the page shows. */
  public function exportCollectionSummary(Request $request, string $format)
  {
    $schoolId = (int) auth()->user()->school_id;
    $term = $this->resolveReportTerm($schoolId, $request->input('term_id'));

    if (!$term) {
      return back()->with('error', 'There is no term to report on yet.');
    }

    $f = $this->collectionFigures($schoolId, $term);
    $termLabel = $this->termLabel($term);

    $data = [
      'title' => 'Collection Summary - ' . $termLabel,
      'generated_at' => now()->format('F j, Y H:i'),
      'sections' => [
        [
          'title' => 'Summary',
          'headings' => ['Measure', 'Value'],
          'rows' => [
            ['Term', $termLabel],
            ['Brought forward from earlier terms (UGX)', $f['brought_forward']],
            ['Charged this term (UGX)', $f['total_billed']],
            ['Total due (UGX)', $f['total_due']],
            ['Less adjustments and bursaries (UGX)', $f['adjustments']],
            ['Less earlier overpayments applied (UGX)', $f['excess_applied']],
            ['Collectible (UGX)', $f['collectible']],
            ['Cash collected this term (UGX)', $f['total_collected']],
            ['  of which overpaid, held as credit (UGX)', $f['overpaid']],
            ['Outstanding (UGX)', $f['total_outstanding']],
            ['Collection rate (%)', $f['collection_rate']],
            ['Students billed', $f['students_count']],
            ['Fully paid', $f['fully_paid']],
            ['Partly paid', $f['partly_paid']],
            ['No payment yet', $f['not_paid']],
          ],
        ],
        [
          'title' => 'By class',
          'headings' => ['Class', 'Students', 'Due (UGX)', 'Adjusted / applied (UGX)', 'Cash collected (UGX)', 'Outstanding (UGX)', 'Collection rate (%)'],
          'rows' => collect($f['class_breakdown'])->map(fn ($c) => [
            $c->class_name, $c->students, $c->total_due, $c->offsets, $c->total_collected, $c->outstanding, $c->rate,
          ])->all(),
        ],
        [
          'title' => 'Payment methods',
          'headings' => ['Method', 'Transactions', 'Amount (UGX)', 'Share (%)'],
          'rows' => collect($f['payment_methods'])->map(fn ($m) => [
            $m->payment_method, $m->count, $m->total, $f['total_collected'] > 0 ? round($m->total / $f['total_collected'] * 100, 1) : 0.0,
          ])->all(),
        ],
        [
          'title' => 'Daily cash collections',
          'headings' => ['Date', 'Amount (UGX)'],
          'rows' => collect($f['daily_collections'])->map(fn ($d) => [$d['date'], $d['amount']])->all(),
        ],
        [
          'title' => 'Largest outstanding balances',
          'headings' => ['Student', 'Code', 'Class', 'Contact', 'Outstanding (UGX)'],
          'rows' => collect($f['top_balances'])->map(fn ($s) => [$s->name, $s->code, $s->class_name, $s->contact, $s->outstanding])->all(),
        ],
      ],
    ];

    $title = $this->reportFilename('Collection Summary ' . $termLabel);

    if ($format === 'pdf') {
      return Pdf::loadView('content.reports.pdf', ['data' => $data])->download($title . '.pdf');
    }

    return Excel::download(new ReportExport($data), $title . '.xlsx');
  }

  /** The requested term (this school only), else the current term, else the latest one. */
  private function resolveReportTerm(int $schoolId, $termId): ?Term
  {
    $q = fn () => Term::where('school_id', $schoolId);

    return ($termId ? $q()->find($termId) : null)
      ?? $q()->where('is_current', 1)->orderByDesc('start_date')->first()
      ?? $q()->orderByDesc('end_date')->first();
  }

  private function termLabel(Term $term): string
  {
    return trim($term->type . ' ' . ($term->academic_year ?: $term->start_date?->format('Y')));
  }

  /** Figures for the Collection Summary, from the term's own ledger rows. */
  private function collectionFigures(int $schoolId, Term $term): array
  {
    // Classify each ledger row once. Credits: excess applied is not new money, adjustments are write-offs, the rest is cash.
    $bf = "ss.transaction_type = 'debit' AND ss.reference LIKE 'TERM\\_TRANSITION%'";
    $charge = "ss.transaction_type = 'debit' AND (ss.reference IS NULL OR ss.reference NOT LIKE 'TERM\\_TRANSITION%')";
    $applied = "ss.transaction_type = 'credit' AND (ss.reference LIKE 'EXCESS\\_APPLICATION%' OR ss.reference LIKE 'EXCESS\\_USED%')";
    $adjust = "ss.transaction_type = 'credit' AND (ss.reference LIKE '%ADJUSTMENT%' OR ss.reference LIKE 'EXCESS\\_CREATED%')";
    $cash = "ss.transaction_type = 'credit' AND NOT (COALESCE(ss.reference, '') LIKE 'EXCESS\\_APPLICATION%' OR COALESCE(ss.reference, '') LIKE 'EXCESS\\_USED%' OR COALESCE(ss.reference, '') LIKE '%ADJUSTMENT%' OR COALESCE(ss.reference, '') LIKE 'EXCESS\\_CREATED%')";

    $students = collect(DB::select("
      SELECT t.student_id, t.brought_forward, t.charges, t.applied, t.adjusted, t.cash, t.overpaid, lb.balance AS closing,
             s.first_name, s.surname, s.other_names, s.student_code, s.parent_guardian_contact, c.level AS class_level
      FROM (
        SELECT ss.student_id,
               SUM(CASE WHEN $bf THEN ss.amount ELSE 0 END) AS brought_forward,
               SUM(CASE WHEN $charge THEN ss.amount ELSE 0 END) AS charges,
               SUM(CASE WHEN $applied THEN ss.amount ELSE 0 END) AS applied,
               SUM(CASE WHEN $adjust THEN ss.amount ELSE 0 END) AS adjusted,
               SUM(CASE WHEN $cash THEN ss.amount ELSE 0 END) AS cash,
               SUM(CASE WHEN $cash AND ss.reference LIKE '%\\_EXCESS' THEN ss.amount ELSE 0 END) AS overpaid
        FROM student_statements ss
        WHERE ss.school_id = ? AND ss.term_id = ?
        GROUP BY ss.student_id
      ) t
      JOIN (
        SELECT student_id, balance FROM (
          SELECT ss.student_id, ss.balance,
                 ROW_NUMBER() OVER (PARTITION BY ss.student_id ORDER BY ss.transaction_date DESC, ss.id DESC) AS rn
          FROM student_statements ss
          WHERE ss.school_id = ? AND ss.term_id = ?
        ) x WHERE rn = 1
      ) lb ON lb.student_id = t.student_id
      JOIN students s ON s.id = t.student_id
      LEFT JOIN classes c ON c.id = s.class_id
    ", [$schoolId, $term->id, $schoolId, $term->id]));

    $levelName = fn ($level) => $level === null ? 'Unassigned' : (new \App\Models\Classes(['level' => (int) $level]))->level_name;
    $rate = fn ($collectible, $outstanding) => $collectible > 0 ? round(($collectible - $outstanding) / $collectible * 100, 1) : 0.0;

    $broughtForward = (float) $students->sum('brought_forward');
    $charges = (float) $students->sum('charges');
    $applied = (float) $students->sum('applied');
    $adjusted = (float) $students->sum('adjusted');
    $cashTotal = (float) $students->sum('cash');
    // Money paid beyond what was owed; the ledger keeps it as credit for later terms (the *_EXCESS rows)
    $overpaid = (float) $students->sum('overpaid');
    $due = $broughtForward + $charges;
    $collectible = $due - $applied - $adjusted;
    $outstanding = (float) $students->sum(fn ($s) => max(0, (float) $s->closing));

    $classBreakdown = $students->groupBy(fn ($s) => $s->class_level === null ? 999 : (int) $s->class_level)
      ->sortKeys()
      ->map(function ($rows, $level) use ($levelName, $rate) {
        $due = (float) $rows->sum(fn ($s) => $s->brought_forward + $s->charges);
        $offsets = (float) $rows->sum(fn ($s) => $s->applied + $s->adjusted);
        $out = (float) $rows->sum(fn ($s) => max(0, (float) $s->closing));
        return (object) [
          'class_name' => $levelName($level === 999 ? null : $level),
          'students' => $rows->count(),
          'total_due' => $due,
          'offsets' => $offsets,
          'total_collected' => (float) $rows->sum('cash'),
          'outstanding' => $out,
          'rate' => $rate($due - $offsets, $out),
        ];
      })->values()->all();

    // Payment methods: group cash credits by reference, then name the channel
    $methods = collect(DB::select("
      SELECT ss.reference, COUNT(*) AS n, SUM(ss.amount) AS total
      FROM student_statements ss
      WHERE ss.school_id = ? AND ss.term_id = ? AND $cash
      GROUP BY ss.reference
    ", [$schoolId, $term->id]))
      ->groupBy(fn ($r) => $this->paymentMethodOf($r->reference))
      ->map(fn ($rows, $method) => (object) [
        'payment_method' => $method,
        // An overpayment is split into a main row and a *_EXCESS row; count the payment once
        'count' => (int) $rows->reject(fn ($r) => (bool) preg_match('/_EXCESS$/i', (string) $r->reference))->sum('n'),
        'total' => (float) $rows->sum('total'),
      ])->sortByDesc('total')->values()->all();

    $daily = collect(DB::select("
      SELECT DATE(ss.transaction_date) AS d, SUM(ss.amount) AS amount
      FROM student_statements ss
      WHERE ss.school_id = ? AND ss.term_id = ? AND $cash
      GROUP BY DATE(ss.transaction_date) ORDER BY d
    ", [$schoolId, $term->id]))
      ->map(fn ($r) => ['date' => $r->d, 'amount' => (float) $r->amount])->all();

    $topBalances = $students->filter(fn ($s) => $s->closing > 0)->sortByDesc(fn ($s) => (float) $s->closing)->take(10)
      ->map(fn ($s) => (object) [
        'name' => trim(preg_replace('/\s+/', ' ', $s->first_name . ' ' . $s->other_names . ' ' . $s->surname)),
        'code' => $s->student_code,
        'class_name' => $levelName($s->class_level),
        'contact' => $s->parent_guardian_contact,
        'outstanding' => (float) $s->closing,
      ])->values()->all();

    return [
      'brought_forward' => $broughtForward,
      'total_billed' => $charges,
      'total_due' => $due,
      'adjustments' => $adjusted,
      'excess_applied' => $applied,
      'collectible' => $collectible,
      'total_collected' => $cashTotal,
      'overpaid' => $overpaid,
      'collected_against_fees' => $cashTotal - $overpaid,
      'total_outstanding' => $outstanding,
      'collection_rate' => $rate($collectible, $outstanding),
      'students_count' => $students->count(),
      'students_with_balance' => $students->filter(fn ($s) => $s->closing > 0)->count(),
      'fully_paid' => $students->filter(fn ($s) => $s->closing <= 0)->count(),
      'partly_paid' => $students->filter(fn ($s) => $s->closing > 0 && $s->cash > 0)->count(),
      'not_paid' => $students->filter(fn ($s) => $s->closing > 0 && $s->cash <= 0)->count(),
      'class_breakdown' => $classBreakdown,
      'payment_methods' => $methods,
      'daily_collections' => $daily,
      'top_balances' => $topBalances,
    ];
  }

  /** Name the payment channel from a ledger reference. */
  private function paymentMethodOf(?string $reference): string
  {
    $ref = strtoupper(trim((string) preg_replace('/_EXCESS$/i', '', (string) $reference)));

    return match (true) {
      $ref === '' || str_contains($ref, 'BANK') => 'Bank',
      ctype_digit($ref) => 'Mobile money',
      str_contains($ref, 'CASH') => 'Cash',
      str_contains($ref, 'SACCO') || (bool) preg_match('/^(?=.*[A-Z])[A-Z0-9]{10}$/', $ref) => 'SACCO',
      str_starts_with($ref, 'BULK') => 'Bulk upload',
      str_starts_with($ref, 'PRE_TERM') => 'Paid before term',
      default => 'Other',
    };
  }

  /** A download-safe file name from a report title. */
  private function reportFilename(string $title): string
  {
    $name = trim(preg_replace('/[^A-Za-z0-9-]+/', '_', $title), '_');

    return $name !== '' ? $name : 'Report';
  }
}
