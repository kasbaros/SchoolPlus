<?php
//
//namespace App\Http\Controllers\others;
//
//use App\Http\Controllers\Controller;
//use App\Models\Attendance;
//use App\Models\Classes;
//use App\Models\Student;
//use App\Models\Term;
//use Barryvdh\DomPDF\Facade\Pdf;
//use Carbon\Carbon;
//use Exception;
//use Illuminate\Http\Request;
//use Illuminate\Http\Response;
//use Illuminate\Support\Facades\Auth;
//use Illuminate\View\View;
//use PhpOffice\PhpSpreadsheet\Spreadsheet;
//use PhpOffice\PhpSpreadsheet\Style\Border;
//use PhpOffice\PhpSpreadsheet\Style\Fill;
//use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
//use Symfony\Component\HttpFoundation\StreamedResponse;
//use Throwable;
//
//class AttendanceReportController extends Controller
//{
//  /**
//   * Reports dashboard/index
//   */
//  public function index(): View
//  {
//    $school = Auth::user()->school;
//
//    $classes = Classes::where('school_id', $school->id)
//      ->orderBy('level')
//      ->orderBy('name')
//      ->get();
//
//    $terms = Term::where('school_id', $school->id)
//      ->orderBy('start_date', 'desc')
//      ->take(5)
//      ->get();
//
//    // Quick stats
//    $todayTotal = Student::where('school_id', $school->id)
//      ->where('deactivated', false)
//      ->count();
//
//    $todayMarked = Attendance::where('school_id', $school->id)
//      ->whereDate('date', now()->toDateString())
//      ->distinct('student_id')
//      ->count('student_id');
//
//    $stats = [
//      'today_total' => $todayTotal,
//      'today_marked' => $todayMarked,
//      'today_pending' => $todayTotal - $todayMarked,
//    ];
//
//    return view('content.attendance.reports.index', compact('classes', 'terms', 'stats'));
//  }
//
//  /**
//   * Class attendance report page
//   */
//  public function classReport(Request $request): View
//  {
//    $school = Auth::user()->school;
//
//    $classes = Classes::where('school_id', $school->id)
//      ->orderBy('level')
//      ->orderBy('name')
//      ->get();
//
//    $reportData = null;
//    $selectedClass = null;
//
//    // === SAFE DATE PARSING ===
//    try {
//      $startDate = $request->filled('date_from')
//        ? Carbon::createFromFormat('Y-m-d', $request->date_from)
//        : now()->startOfWeek();
//
//      $endDate = $request->filled('date_to')
//        ? Carbon::createFromFormat('Y-m-d', $request->date_to)
//        : now();
//
//      if (!$startDate || !$endDate) throw new Exception('Invalid date');
//
//      if ($endDate->lt($startDate)) $endDate = $startDate;
//
//    } catch (Throwable $e) {
//      $startDate = now()->startOfWeek();
//      $endDate = now();
//    }
//
//    $dateFrom = $startDate->toDateString();
//    $dateTo = $endDate->toDateString();
//    // === END SAFE PARSING ===
//
//    if ($request->filled('class_id')) {
//      $selectedClass = Classes::where('school_id', $school->id)
//        ->findOrFail($request->class_id);
//
//      $reportData = $this->generateClassReportData(
//        $selectedClass,
//        $dateFrom,
//        $dateTo
//      );
//    }
//
//    return view('content.attendance.reports.class-report', compact(
//      'classes',
//      'selectedClass',
//      'reportData',
//      'dateFrom',
//      'dateTo'
//    ));
//  }
//
//  /**
//   * Generate class report data
//   */
//  private function generateClassReportData(Classes $class, string $dateFrom, string $dateTo): array
//  {
//    $students = Student::where('class_id', $class->id)
//      ->where('deactivated', false)
//      ->orderBy('first_name')
//      ->orderBy('surname')
//      ->get();
//
//    $startDate = Carbon::parse($dateFrom);
//    $endDate = Carbon::parse($dateTo);
//    $dates = [];
//
//    // Generate date headers
//    $current = $startDate->copy();
//    while ($current->lte($endDate)) {
//      if (!$current->isWeekend()) { // Skip weekends
//        $dates[] = $current->copy();
//      }
//      $current->addDay();
//    }
//
//    // Get all attendance records for the period
//    $attendance = Attendance::where('class_id', $class->id)
//      ->whereBetween('date', [$dateFrom, $dateTo])
//      ->get()
//      ->groupBy(function ($record) {
//        return $record->student_id . '_' . $record->date->format('Y-m-d');
//      });
//
//    // Build student data
//    $studentData = [];
//    foreach ($students as $student) {
//      $studentRecord = [
//        'student' => $student,
//        'attendance' => [],
//        'stats' => [
//          'present' => 0,
//          'absent' => 0,
//          'late' => 0,
//          'excused' => 0,
//          'total' => 0,
//          'rate' => 0,
//        ]
//      ];
//
//      foreach ($dates as $date) {
//        $key = $student->id . '_' . $date->format('Y-m-d');
//        $record = $attendance->get($key)?->first();
//
//        $status = $record?->status ?? null;
//        $studentRecord['attendance'][$date->format('Y-m-d')] = $status;
//
//        if ($status) {
//          $studentRecord['stats']['total']++;
//          switch ($status) {
//            case 'present':
//              $studentRecord['stats']['present']++;
//              break;
//            case 'absent':
//              $studentRecord['stats']['absent']++;
//              break;
//            case 'late':
//              $studentRecord['stats']['late']++;
//              break;
//            case 'excused':
//              $studentRecord['stats']['excused']++;
//              break;
//          }
//        }
//      }
//
//      // Calculate attendance rate
//      if ($studentRecord['stats']['total'] > 0) {
//        $present = $studentRecord['stats']['present'] + $studentRecord['stats']['late'];
//        $studentRecord['stats']['rate'] = round(($present / $studentRecord['stats']['total']) * 100, 1);
//      }
//
//      $studentData[] = $studentRecord;
//    }
//
//    // Calculate class summary
//    $summary = [
//      'total_students' => count($students),
//      'total_school_days' => count($dates),
//      'avg_attendance_rate' => 0,
//      'perfect_attendance' => 0,
//      'chronic_absence' => 0,
//    ];
//
//    $totalRate = 0;
//    foreach ($studentData as $data) {
//      $totalRate += $data['stats']['rate'];
//      if ($data['stats']['absent'] == 0) {
//        $summary['perfect_attendance']++;
//      }
//      if ($data['stats']['rate'] < 80) {
//        $summary['chronic_absence']++;
//      }
//    }
//    $summary['avg_attendance_rate'] = count($studentData) > 0
//      ? round($totalRate / count($studentData), 1)
//      : 0;
//
//    return [
//      'dates' => $dates,
//      'students' => $studentData,
//      'summary' => $summary,
//    ];
//  }
//
//  /**
//   * Student attendance report page
//   */
//  public function studentReport(Request $request): View
//  {
//    $school = Auth::user()->school;
//
//    $student = null;
//    $reportData = null;
//
//    // === SAFE DATE PARSING ===
//    try {
//      $startDate = $request->filled('date_from')
//        ? Carbon::createFromFormat('Y-m-d', $request->date_from)
//        : now()->startOfWeek();
//
//      $endDate = $request->filled('date_to')
//        ? Carbon::createFromFormat('Y-m-d', $request->date_to)
//        : now();
//
//      if (!$startDate || !$endDate) throw new Exception('Invalid date');
//
//      if ($endDate->lt($startDate)) $endDate = $startDate;
//
//    } catch (Throwable $e) {
//      $startDate = now()->startOfWeek();
//      $endDate = now();
//    }
//
//    $dateFrom = $startDate->toDateString();
//    $dateTo = $endDate->toDateString();
//    // === END SAFE PARSING ===
//
//    if ($request->filled('student_id')) {
//      $student = Student::where('school_id', $school->id)
//        ->with('class')
//        ->findOrFail($request->student_id);
//
//      $reportData = $this->generateStudentReportData($student, $dateFrom, $dateTo);
//    }
//
//    return view('content.attendance.reports.student-report', compact(
//      'student',
//      'reportData',
//      'dateFrom',
//      'dateTo'
//    ));
//  }
//
//  /**
//   * Generate student report data
//   */
//  private function generateStudentReportData(Student $student, string $dateFrom, string $dateTo): array
//  {
//    $attendance = Attendance::where('student_id', $student->id)
//      ->whereBetween('date', [$dateFrom, $dateTo])
//      ->orderBy('date', 'desc')
//      ->get();
//
//    $stats = [
//      'total_days' => $attendance->count(),
//      'present' => $attendance->where('status', 'present')->count(),
//      'absent' => $attendance->where('status', 'absent')->count(),
//      'late' => $attendance->where('status', 'late')->count(),
//      'excused' => $attendance->where('status', 'excused')->count(),
//      'attendance_rate' => 0,
//    ];
//
//    if ($stats['total_days'] > 0) {
//      $effectivePresent = $stats['present'] + $stats['late'];
//      $stats['attendance_rate'] = round(($effectivePresent / $stats['total_days']) * 100, 1);
//    }
//
//    // Group by month for trend
//    $monthlyTrend = $attendance->groupBy(function ($record) {
//      return $record->date->format('Y-m');
//    })->map(function ($records) {
//      $total = $records->count();
//      $present = $records->whereIn('status', ['present', 'late'])->count();
//      return [
//        'total' => $total,
//        'present' => $present,
//        'rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
//      ];
//    });
//
//    // Find patterns (most missed day of week)
//    $dayOfWeekAbsences = $attendance->where('status', 'absent')
//      ->groupBy(function ($record) {
//        return $record->date->format('l');
//      })
//      ->map->count()
//      ->sortDesc();
//
//    return [
//      'records' => $attendance,
//      'stats' => $stats,
//      'monthly_trend' => $monthlyTrend,
//      'absence_patterns' => $dayOfWeekAbsences,
//    ];
//  }
//
//  /**
//   * Summary report page
//   */
//  public function summaryReport(Request $request): View
//  {
//    $school = Auth::user()->school;
//
//    // === SAFE DATE PARSING ===
//    try {
//      $startDate = $request->filled('date_from')
//        ? Carbon::createFromFormat('Y-m-d', $request->date_from)
//        : now()->startOfWeek();
//
//      $endDate = $request->filled('date_to')
//        ? Carbon::createFromFormat('Y-m-d', $request->date_to)
//        : now();
//
//      if (!$startDate || !$endDate) throw new Exception('Invalid date');
//
//      if ($endDate->lt($startDate)) $endDate = $startDate;
//
//    } catch (Throwable $e) {
//      $startDate = now()->startOfWeek();
//      $endDate = now();
//    }
//
//    $dateFrom = $startDate->toDateString();
//    $dateTo = $endDate->toDateString();
//    // === END SAFE PARSING ===
//
//    $classes = Classes::where('school_id', $school->id)
//      ->with(['students' => fn($q) => $q->where('deactivated', false)])
//      ->orderBy('level')
//      ->orderBy('name')
//      ->get();
//
//    $reportData = [];
//
//    foreach ($classes as $class) {
//      $totalStudents = $class->students->count();
//
//      $attendance = Attendance::where('class_id', $class->id)
//        ->whereBetween('date', [$dateFrom, $dateTo])
//        ->get();
//
//      $schoolDays = $attendance->pluck('date')->unique()->count();
//
//      $present = $attendance->whereIn('status', ['present', 'late'])->count();
//      $absent = $attendance->where('status', 'absent')->count();
//      $total = $attendance->count();
//
//      $reportData[] = [
//        'class' => $class,
//        'total_students' => $totalStudents,
//        'school_days' => $schoolDays,
//        'total_records' => $total,
//        'present' => $present,
//        'absent' => $absent,
//        'attendance_rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
//      ];
//    }
//
//    // School-wide summary
//    $schoolSummary = [
//      'total_students' => Student::where('school_id', $school->id)->where('deactivated', false)->count(),
//      'total_classes' => $classes->count(),
//      'avg_attendance_rate' => count($reportData) > 0
//        ? round(collect($reportData)->avg('attendance_rate'), 1)
//        : 0,
//    ];
//
//    return view('content.attendance.reports.summary-report', compact(
//      'reportData',
//      'schoolSummary',
//      'dateFrom',
//      'dateTo'
//    ));
//  }
//
//  /**
//   * Export class report to PDF
//   */
//  public function exportClassPdf(Request $request)
//  {
//    $request->validate([
//      'class_id' => 'required|exists:classes,id',
//      'date_from' => 'required|date_format:Y-m-d',
//      'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
//    ]);
//
//    $school = Auth::user()->school;
//    $class = Classes::where('school_id', $school->id)
//      ->findOrFail($request->class_id);
//
//    // SAFELY PARSE DATES – no more exceptions
//    $startDate = $this->parseDate($request->date_from, now()->subMonth());
//    $endDate = $this->parseDate($request->date_to, now());
//
//    // Ensure end >= start
//    if ($endDate->lt($startDate)) {
//      $endDate = $startDate->copy();
//    }
//
//    $reportData = $this->generateClassReportData(
//      $class,
//      $startDate->toDateString(),
//      $endDate->toDateString()
//    );
//
//    $pdf = Pdf::loadView('content.attendance.reports.pdf.class-report', [
//      'class' => $class,
//      'reportData' => $reportData,
//      'dateFrom' => $startDate->toDateString(),
//      'dateTo' => $endDate->toDateString(),
//      'school' => $school,
//    ]);
//
//    $pdf->setPaper('A4', 'landscape');
//    $filename = "attendance_report_{$class->name}_" . now()->format('Y-m-d') . ".pdf";
//
//    return $pdf->download($filename);
//  }
//
//  /**
//   * Safely parse date input and return Carbon instance with fallback
//   */
//  private function parseDate(string $date = null, Carbon $fallback): Carbon
//  {
//    if (!$date) {
//      return $fallback;
//    }
//
//    $parsed = Carbon::createFromFormat('Y-m-d', $date);
//
//    // createFromFormat returns false on failure
//    if ($parsed === false) {
//      return $fallback;
//    }
//
//    return $parsed;
//  }
//
//  /**
//   * Export class report to Excel
//   */
//  public function exportClassExcel(Request $request): StreamedResponse
//  {
//    $request->validate([
//      'class_id' => 'required|exists:classes,id',
//      'date_from' => 'required|date_format:Y-m-d',
//      'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
//    ]);
//
//    $school = Auth::user()->school;
//    $class = Classes::where('school_id', $school->id)
//      ->findOrFail($request->class_id);
//
//    $startDate = $this->parseDate($request->date_from, now()->subMonth());
//    $endDate = $this->parseDate($request->date_to, now());
//
//    if ($endDate->lt($startDate)) {
//      $endDate = $startDate->copy();
//    }
//
//    $reportData = $this->generateClassReportData(
//      $class,
//      $startDate->toDateString(),
//      $endDate->toDateString()
//    );
//
//    $spreadsheet = new Spreadsheet();
//    $sheet = $spreadsheet->getActiveSheet();
//    $sheet->setTitle('Attendance Register');
//
//    // Header
//    $sheet->setCellValue('A1', $school->name);
//    $sheet->setCellValue('A2', "Class: {$class->level_name} - {$class->name}");
//    $sheet->setCellValue('A3', "Period: {$request->date_from} to {$request->date_to}");
//    $sheet->mergeCells('A1:E1');
//    $sheet->mergeCells('A2:E2');
//    $sheet->mergeCells('A3:E3');
//
//    // Column headers
//    $row = 5;
//    $col = 1;
//    $sheet->setCellValueByColumnAndRow($col++, $row, '#');
//    $sheet->setCellValueByColumnAndRow($col++, $row, 'Student Name');
//    $sheet->setCellValueByColumnAndRow($col++, $row, 'Admission No');
//
//    // Date columns
//    foreach ($reportData['dates'] as $date) {
//      $sheet->setCellValueByColumnAndRow($col++, $row, $date->format('d/m'));
//    }
//
//    // Summary columns
//    $sheet->setCellValueByColumnAndRow($col++, $row, 'Present');
//    $sheet->setCellValueByColumnAndRow($col++, $row, 'Absent');
//    $sheet->setCellValueByColumnAndRow($col++, $row, 'Late');
//    $sheet->setCellValueByColumnAndRow($col++, $row, 'Rate %');
//
//    // Style header row
//    $lastCol = $col - 1;
//    $headerRange = "A5:" . $this->getColumnLetter($lastCol) . "5";
//    $sheet->getStyle($headerRange)->applyFromArray([
//      'font' => ['bold' => true],
//      'fill' => [
//        'fillType' => Fill::FILL_SOLID,
//        'startColor' => ['rgb' => 'E2E8F0']
//      ],
//      'borders' => [
//        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
//      ]
//    ]);
//
//    // Data rows
//    $row = 6;
//    $num = 1;
//    foreach ($reportData['students'] as $data) {
//      $col = 1;
//      $sheet->setCellValueByColumnAndRow($col++, $row, $num++);
//      $sheet->setCellValueByColumnAndRow($col++, $row, $data['student']->first_name . ' ' . $data['student']->surname);
//      $sheet->setCellValueByColumnAndRow($col++, $row, $data['student']->admission_no ?? '-');
//
//      // Attendance per date
//      foreach ($reportData['dates'] as $date) {
//        $status = $data['attendance'][$date->format('Y-m-d')] ?? '-';
//        $display = match ($status) {
//          'present' => 'P',
//          'absent' => 'A',
//          'late' => 'L',
//          'excused' => 'E',
//          default => '-'
//        };
//        $sheet->setCellValueByColumnAndRow($col++, $row, $display);
//      }
//
//      // Stats
//      $sheet->setCellValueByColumnAndRow($col++, $row, $data['stats']['present']);
//      $sheet->setCellValueByColumnAndRow($col++, $row, $data['stats']['absent']);
//      $sheet->setCellValueByColumnAndRow($col++, $row, $data['stats']['late']);
//      $sheet->setCellValueByColumnAndRow($col++, $row, $data['stats']['rate'] . '%');
//
//      $row++;
//    }
//
//    // Auto-size columns
//    foreach (range('A', $this->getColumnLetter($lastCol)) as $colLetter) {
//      $sheet->getColumnDimension($colLetter)->setAutoSize(true);
//    }
//
//    $filename = "attendance_register_{$class->name}_" . now()->format('Y-m-d') . ".xlsx";
//
//    return response()->streamDownload(function () use ($spreadsheet) {
//      $writer = new Xlsx($spreadsheet);
//      $writer->save('php://output');
//    }, $filename, [
//      'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
//    ]);
//  }
//
//  /**
//   * Helper to get column letter from number
//   */
//  private function getColumnLetter(int $col): string
//  {
//    $letter = '';
//    while ($col > 0) {
//      $mod = ($col - 1) % 26;
//      $letter = chr(65 + $mod) . $letter;
//      $col = (int)(($col - $mod) / 26);
//    }
//    return $letter;
//  }
//
//  /**
//   * Export student report to PDF
//   */
//  public function exportStudentPdf(Request $request): Response
//  {
//    $request->validate([
//      'student_id' => 'required|exists:students,id',
//      'date_from' => 'required|date_format:Y-m-d',
//      'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
//    ]);
//
//    $school = Auth::user()->school;
//    $student = Student::where('school_id', $school->id)
//      ->with('class')
//      ->findOrFail($request->student_id);
//
//    $startDate = $this->parseDate($request->date_from, now()->subMonth());
//    $endDate = $this->parseDate($request->date_to, now());
//
//    if ($endDate->lt($startDate)) {
//      $endDate = $startDate->copy();
//    }
//
//    $reportData = $this->generateStudentReportData(
//      $student,
//      $startDate->toDateString(),
//      $endDate->toDateString()
//    );
//
//    $pdf = Pdf::loadView('content.attendance.reports.pdf.student-report', [
//      'student' => $student,
//      'reportData' => $reportData,
//      'dateFrom' => $startDate->toDateString(),
//      'dateTo' => $endDate->toDateString(),
//      'school' => $school,
//    ]);
//
//    $filename = "attendance_report_{$student->first_name}_{$student->surname}_" . now()->format('Y-m-d') . ".pdf";
//
//    return $pdf->download($filename);
//  }
//
//
//}


namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Student;
use App\Models\Term;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttendanceReportController extends Controller
{
  /**
   * Reports dashboard/index
   */
  public function index(): View
  {
    $school = Auth::user()->school;

    $classes = Classes::where('school_id', $school->id)
      ->orderBy('level')
      ->orderBy('name')
      ->get();

    $terms = Term::where('school_id', $school->id)
      ->orderBy('start_date', 'desc')
      ->take(5)
      ->get();

    // Quick stats
    $todayTotal = Student::where('school_id', $school->id)
      ->where('deactivated', false)
      ->count();

    $todayMarked = Attendance::where('school_id', $school->id)
      ->whereDate('date', now()->toDateString())
      ->distinct('student_id')
      ->count('student_id');

    $stats = [
      'today_total' => $todayTotal,
      'today_marked' => $todayMarked,
      'today_pending' => $todayTotal - $todayMarked,
    ];

    return view('content.attendance.reports.index', compact('classes', 'terms', 'stats'));
  }

  /**
   * Class attendance report page
   */
  public function classReport(Request $request): View
  {
    $school = Auth::user()->school;

    $classes = Classes::where('school_id', $school->id)
      ->orderBy('level')
      ->orderBy('name')
      ->get();

    $reportData = null;
    $selectedClass = null;
    $dateFrom = $request->get('date_from', now()->startOfWeek()->toDateString());
    $dateTo = $request->get('date_to', now()->toDateString());

    if ($request->filled('class_id')) {
      $selectedClass = Classes::where('school_id', $school->id)
        ->findOrFail($request->class_id);

      $reportData = $this->generateClassReportData(
        $selectedClass,
        $dateFrom,
        $dateTo
      );
    }

    return view('content.attendance.reports.class-report', compact(
      'classes',
      'selectedClass',
      'reportData',
      'dateFrom',
      'dateTo'
    ));
  }

  /**
   * Generate class report data
   */
  private function generateClassReportData(Classes $class, string $dateFrom, string $dateTo): array
  {
    $students = Student::where('class_id', $class->id)
      ->where('deactivated', false)
      ->orderBy('first_name')
      ->orderBy('surname')
      ->get();

    // Safe date parsing
    try {
      $startDate = Carbon::createFromFormat('Y-m-d', $dateFrom);
      $endDate = Carbon::createFromFormat('Y-m-d', $dateTo);

      if (!$startDate || !$endDate) {
        throw new Exception('Invalid date');
      }
    } catch (Throwable $e) {
      $startDate = now()->startOfWeek();
      $endDate = now();
    }

    $dates = [];

    // Generate date headers
    $current = $startDate->copy();
    while ($current->lte($endDate)) {
      if (!$current->isWeekend()) { // Skip weekends
        $dates[] = $current->copy();
      }
      $current->addDay();
    }

    // Get all attendance records for the period
    $attendance = Attendance::where('class_id', $class->id)
      ->whereBetween('date', [$dateFrom, $dateTo])
      ->get()
      ->groupBy(function ($record) {
        return $record->student_id . '_' . $record->date->format('Y-m-d');
      });

    // Build student data
    $studentData = [];
    foreach ($students as $student) {
      $studentRecord = [
        'student' => $student,
        'attendance' => [],
        'stats' => [
          'present' => 0,
          'absent' => 0,
          'late' => 0,
          'excused' => 0,
          'total' => 0,
          'rate' => 0,
        ]
      ];

      foreach ($dates as $date) {
        $key = $student->id . '_' . $date->format('Y-m-d');
        $record = $attendance->get($key)?->first();

        $status = $record?->status ?? null;
        $studentRecord['attendance'][$date->format('Y-m-d')] = $status;

        if ($status) {
          $studentRecord['stats']['total']++;
          switch ($status) {
            case 'present':
              $studentRecord['stats']['present']++;
              break;
            case 'absent':
              $studentRecord['stats']['absent']++;
              break;
            case 'late':
              $studentRecord['stats']['late']++;
              break;
            case 'excused':
              $studentRecord['stats']['excused']++;
              break;
          }
        }
      }

      // Calculate attendance rate
      if ($studentRecord['stats']['total'] > 0) {
        $present = $studentRecord['stats']['present'] + $studentRecord['stats']['late'];
        $studentRecord['stats']['rate'] = round(($present / $studentRecord['stats']['total']) * 100, 1);
      }

      $studentData[] = $studentRecord;
    }

    // Calculate class summary
    $summary = [
      'total_students' => count($students),
      'total_school_days' => count($dates),
      'avg_attendance_rate' => 0,
      'perfect_attendance' => 0,
      'chronic_absence' => 0,
    ];

    $totalRate = 0;
    foreach ($studentData as $data) {
      $totalRate += $data['stats']['rate'];
      if ($data['stats']['absent'] == 0) {
        $summary['perfect_attendance']++;
      }
      if ($data['stats']['rate'] < 80) {
        $summary['chronic_absence']++;
      }
    }
    $summary['avg_attendance_rate'] = count($studentData) > 0
      ? round($totalRate / count($studentData), 1)
      : 0;

    return [
      'dates' => $dates,
      'students' => $studentData,
      'summary' => $summary,
    ];
  }

  /**
   * Student attendance report page
   */
  public function studentReport(Request $request): View
  {
    $school = Auth::user()->school;

    $student = null;
    $reportData = null;
    // Empty or malformed dates fall back to this month, and a reversed range is swapped,
    // so the query never runs with a null or backwards window.
    $parse = function ($value, $fallback) {
      try {
        return $value ? Carbon::createFromFormat('Y-m-d', $value)->toDateString() : $fallback;
      } catch (\Throwable $e) {
        return $fallback;
      }
    };
    $dateFrom = $parse($request->input('date_from'), now()->startOfMonth()->toDateString());
    $dateTo = $parse($request->input('date_to'), now()->toDateString());
    if ($dateFrom > $dateTo) {
      [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
    }

    if ($request->filled('student_id')) {
      $student = Student::where('school_id', $school->id)
        ->with('class')
        ->findOrFail($request->student_id);

      $reportData = $this->generateStudentReportData($student, $dateFrom, $dateTo);
    }

    return view('content.attendance.reports.student-report', compact(
      'student',
      'reportData',
      'dateFrom',
      'dateTo'
    ));
  }

  /**
   * Generate student report data
   */
  private function generateStudentReportData(Student $student, string $dateFrom, string $dateTo): array
  {
    $attendance = Attendance::where('student_id', $student->id)
      ->whereBetween('date', [$dateFrom, $dateTo])
      ->orderBy('date', 'desc')
      ->get();

    $stats = [
      'total_days' => $attendance->count(),
      'present' => $attendance->where('status', 'present')->count(),
      'absent' => $attendance->where('status', 'absent')->count(),
      'late' => $attendance->where('status', 'late')->count(),
      'excused' => $attendance->where('status', 'excused')->count(),
      'attendance_rate' => 0,
    ];

    if ($stats['total_days'] > 0) {
      $effectivePresent = $stats['present'] + $stats['late'];
      $stats['attendance_rate'] = round(($effectivePresent / $stats['total_days']) * 100, 1);
    }

    // Group by month for trend
    $monthlyTrend = $attendance->groupBy(function ($record) {
      return $record->date->format('Y-m');
    })->map(function ($records) {
      $total = $records->count();
      $present = $records->whereIn('status', ['present', 'late'])->count();
      return [
        'total' => $total,
        'present' => $present,
        'rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
      ];
    });

    // Find patterns (most missed day of week)
    $dayOfWeekAbsences = $attendance->where('status', 'absent')
      ->groupBy(function ($record) {
        return $record->date->format('l');
      })
      ->map->count()
      ->sortDesc();

    return [
      'records' => $attendance,
      'stats' => $stats,
      'monthly_trend' => $monthlyTrend,
      'absence_patterns' => $dayOfWeekAbsences,
    ];
  }

  /**
   * Summary report page
   */
  public function summaryReport(Request $request): View
  {
    $school = Auth::user()->school;

    $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
    $dateTo = $request->get('date_to', now()->toDateString());

    $classes = Classes::where('school_id', $school->id)
      ->with(['students' => fn($q) => $q->where('deactivated', false)])
      ->orderBy('level')
      ->orderBy('name')
      ->get();

    $reportData = [];

    foreach ($classes as $class) {
      $totalStudents = $class->students->count();

      $attendance = Attendance::where('class_id', $class->id)
        ->whereBetween('date', [$dateFrom, $dateTo])
        ->get();

      $schoolDays = $attendance->pluck('date')->unique()->count();

      $present = $attendance->whereIn('status', ['present', 'late'])->count();
      $absent = $attendance->where('status', 'absent')->count();
      $total = $attendance->count();

      $reportData[] = [
        'class' => $class,
        'total_students' => $totalStudents,
        'school_days' => $schoolDays,
        'total_records' => $total,
        'present' => $present,
        'absent' => $absent,
        'attendance_rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
      ];
    }

    // School-wide summary
    $schoolSummary = [
      'total_students' => Student::where('school_id', $school->id)->where('deactivated', false)->count(),
      'total_classes' => $classes->count(),
      'avg_attendance_rate' => count($reportData) > 0
        ? round(collect($reportData)->avg('attendance_rate'), 1)
        : 0,
    ];

    return view('content.attendance.reports.summary-report', compact(
      'reportData',
      'schoolSummary',
      'dateFrom',
      'dateTo'
    ));
  }

  /**
   * Export class report to PDF
   */
  public function exportClassPdf(Request $request)
  {
    $request->validate([
      'class_id' => 'required|exists:classes,id',
      'date_from' => 'required|date',
      'date_to' => 'required|date|after_or_equal:date_from',
    ]);

    $school = Auth::user()->school;
    $class = Classes::where('school_id', $school->id)
      ->findOrFail($request->class_id);

    // Safe date parsing
    try {
      $startDate = Carbon::createFromFormat('Y-m-d', $request->date_from);
      $endDate = Carbon::createFromFormat('Y-m-d', $request->date_to);

      if (!$startDate || !$endDate) {
        throw new Exception('Invalid date');
      }
    } catch (Throwable $e) {
      $startDate = now()->startOfWeek();
      $endDate = now();
    }

    $reportData = $this->generateClassReportData(
      $class,
      $startDate->toDateString(),
      $endDate->toDateString()
    );

    $pdf = Pdf::loadView('content.attendance.reports.pdf.class-report', [
      'class' => $class,
      'reportData' => $reportData,
      'dateFrom' => $startDate->format('M d, Y'),
      'dateTo' => $endDate->format('M d, Y'),
      'school' => $school,
    ]);

    $pdf->setPaper('A4', 'landscape');

    $filename = "attendance_report_{$class->name}_" . now()->format('Y-m-d') . ".pdf";

    return $pdf->download($filename);
  }

  /**
   * Export class report to Excel
   */
  public function exportClassExcel(Request $request): StreamedResponse
  {
    $request->validate([
      'class_id' => 'required|exists:classes,id',
      'date_from' => 'required|date',
      'date_to' => 'required|date|after_or_equal:date_from',
    ]);

    $school = Auth::user()->school;
    $class = Classes::where('school_id', $school->id)
      ->findOrFail($request->class_id);

    $reportData = $this->generateClassReportData(
      $class,
      $request->date_from,
      $request->date_to
    );

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Attendance Register');

    // Header
    $sheet->setCellValue('A1', $school->name);
    $sheet->setCellValue('A2', "Class: {$class->level_name} - {$class->name}");
    $sheet->setCellValue('A3', "Period: {$request->date_from} to {$request->date_to}");
    $sheet->mergeCells('A1:E1');
    $sheet->mergeCells('A2:E2');
    $sheet->mergeCells('A3:E3');

    // Column headers
    $row = 5;
    $col = 1;
    $sheet->setCellValueByColumnAndRow($col++, $row, '#');
    $sheet->setCellValueByColumnAndRow($col++, $row, 'Student Name');
    $sheet->setCellValueByColumnAndRow($col++, $row, 'Admission No');

    // Date columns
    foreach ($reportData['dates'] as $date) {
      $sheet->setCellValueByColumnAndRow($col++, $row, $date->format('d/m'));
    }

    // Summary columns
    $sheet->setCellValueByColumnAndRow($col++, $row, 'Present');
    $sheet->setCellValueByColumnAndRow($col++, $row, 'Absent');
    $sheet->setCellValueByColumnAndRow($col++, $row, 'Late');
    $sheet->setCellValueByColumnAndRow($col++, $row, 'Rate %');

    // Style header row
    $lastCol = $col - 1;
    $headerRange = "A5:" . $this->getColumnLetter($lastCol) . "5";
    $sheet->getStyle($headerRange)->applyFromArray([
      'font' => ['bold' => true],
      'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'E2E8F0']
      ],
      'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
      ]
    ]);

    // Data rows
    $row = 6;
    $num = 1;
    foreach ($reportData['students'] as $data) {
      $col = 1;
      $sheet->setCellValueByColumnAndRow($col++, $row, $num++);
      $sheet->setCellValueByColumnAndRow($col++, $row, $data['student']->first_name . ' ' . $data['student']->surname);
      $sheet->setCellValueByColumnAndRow($col++, $row, $data['student']->admission_no ?? '-');

      // Attendance per date
      foreach ($reportData['dates'] as $date) {
        $status = $data['attendance'][$date->format('Y-m-d')] ?? '-';
        $display = match ($status) {
          'present' => 'P',
          'absent' => 'A',
          'late' => 'L',
          'excused' => 'E',
          default => '-'
        };
        $sheet->setCellValueByColumnAndRow($col++, $row, $display);
      }

      // Stats
      $sheet->setCellValueByColumnAndRow($col++, $row, $data['stats']['present']);
      $sheet->setCellValueByColumnAndRow($col++, $row, $data['stats']['absent']);
      $sheet->setCellValueByColumnAndRow($col++, $row, $data['stats']['late']);
      $sheet->setCellValueByColumnAndRow($col++, $row, $data['stats']['rate'] . '%');

      $row++;
    }

    // Auto-size columns
    foreach (range('A', $this->getColumnLetter($lastCol)) as $colLetter) {
      $sheet->getColumnDimension($colLetter)->setAutoSize(true);
    }

    $filename = "attendance_register_{$class->name}_" . now()->format('Y-m-d') . ".xlsx";

    return response()->streamDownload(function () use ($spreadsheet) {
      $writer = new Xlsx($spreadsheet);
      $writer->save('php://output');
    }, $filename, [
      'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ]);
  }

  /**
   * Helper to get column letter from number
   */
  private function getColumnLetter(int $col): string
  {
    $letter = '';
    while ($col > 0) {
      $mod = ($col - 1) % 26;
      $letter = chr(65 + $mod) . $letter;
      $col = (int)(($col - $mod) / 26);
    }
    return $letter;
  }

  /**
   * Export student report to PDF
   */
  public function exportStudentPdf(Request $request)
  {
    $request->validate([
      'student_id' => 'required|exists:students,id',
      'date_from' => 'required|date',
      'date_to' => 'required|date|after_or_equal:date_from',
    ]);

    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)
      ->with('class')
      ->findOrFail($request->student_id);

    // Safe date parsing
    try {
      $startDate = Carbon::createFromFormat('Y-m-d', $request->date_from);
      $endDate = Carbon::createFromFormat('Y-m-d', $request->date_to);

      if (!$startDate || !$endDate) {
        throw new Exception('Invalid date');
      }
    } catch (Throwable $e) {
      $startDate = now()->startOfWeek();
      $endDate = now();
    }

    $reportData = $this->generateStudentReportData(
      $student,
      $startDate->toDateString(),
      $endDate->toDateString()
    );

    $pdf = Pdf::loadView('content.attendance.reports.pdf.student-report', [
      'student' => $student,
      'reportData' => $reportData,
      'dateFrom' => $startDate->format('M d, Y'),
      'dateTo' => $endDate->format('M d, Y'),
      'school' => $school,
    ]);

    $filename = "attendance_report_{$student->first_name}_{$student->surname}_" . now()->format('Y-m-d') . ".pdf";

    return $pdf->download($filename);
  }
}
