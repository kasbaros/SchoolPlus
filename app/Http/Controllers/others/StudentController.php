<?php

namespace App\Http\Controllers\others;

use App\Exports\StudentsExport;
use App\Http\Controllers\Controller;
use App\Models\AcademicIntervention;
use App\Models\Attendance;
use App\Models\AttendancePlan;
use App\Models\Classes;
use App\Models\Fees;
use App\Models\FeesStructure;
use App\Models\Student;
use App\Models\StudentContact;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Services\classes\ClassSubjectService;
use App\Services\SMS\SMSService;
use App\Services\students\StudentService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
  protected StudentService $studentService;

  public function __construct(StudentService $studentService)
  {
    $this->studentService = $studentService;
  }


  public function index(Request $request): View|\Illuminate\Foundation\Application|Factory|Application
  {
    $school = Auth::user()->school;
    $query = Student::where('school_id', $school->id)
      ->with(['class', 'currentTerm']);

    // Apply filters
    if ($request->filled('class_id')) {
      $query->where('class_id', $request->class_id);
    }

    if ($request->filled('gender')) {
      $query->where('gender', $request->gender);
    }

    if ($request->filled('section')) {
      $query->where('section', $request->section);
    }

    if ($request->filled('new_continuing')) {
      $query->where('new_continuing', $request->new_continuing);
    }

    if ($request->filled('student_type')) {
      $query->where('student_type', $request->student_type);
    }

    // Handle status filter (supports both 'status' and 'search_deactivated' parameters)
    if ($request->filled('status')) {
      if ($request->status === 'active') {
        $query->where('deactivated', false);
      } elseif ($request->status === 'inactive') {
        $query->where('deactivated', true);
      }
      // If status is empty string, show all
    } elseif ($request->has('search_deactivated')) {
      // Legacy parameter support
      $query->where('deactivated', true);
    } else {
      // Default: show only active students
      $query->where('deactivated', false);
    }

    if ($request->filled('search')) {
      $search = $request->search;
      $query->where(function ($q) use ($search) {
        $q->where('first_name', 'like', "%{$search}%")
          ->orWhere('surname', 'like', "%{$search}%")
          ->orWhere('student_code', 'like', "%{$search}%")
          ->orWhere('legacy_code', 'like', "%{$search}%");
      });
    }

    // Default sorting
    $query->orderBy('first_name')->orderBy('surname');

    // Pagination
    $students = $query->paginate(50);

    // Get classes for filter dropdown with level + name
    $classes = Classes::where('school_id', $school->id)
      ->orderBy('order')
      ->get()
      ->map(function ($class) {
        return (object)[
          'id' => $class->id,
          'name' => $class->level_name . ' ' . $class->name,
        ];
      });

    // Get current term
    $currentTerm = Term::where('school_id', $school->id)
      ->where('is_current', true)
      ->first();

    // Stats for the stats bar
    $stats = $this->getStudentStats($school->id);

    return view('content.students.index', compact(
      'students',
      'classes',
      'currentTerm',
      'school'
    ))->with([
      'totalStudents' => $stats['total'],
      'maleStudents' => $stats['male'],
      'femaleStudents' => $stats['female'],
      'newStudents' => $stats['new'],
      'boardingStudents' => $stats['boarding'],
      'dayStudents' => $stats['day'],
    ]);
  }

  /**
   * Get student statistics for the school
   */
  private function getStudentStats($schoolId): array
  {
    $total = Student::where('school_id', $schoolId)->count();
    $active = Student::where('school_id', $schoolId)->where('deactivated', false)->count();
    $inactive = Student::where('school_id', $schoolId)->where('deactivated', true)->count();
    $male = Student::where('school_id', $schoolId)->where('gender', 'Male')->where('deactivated', false)->count();
    $female = Student::where('school_id', $schoolId)->where('gender', 'Female')->where('deactivated', false)->count();
    $day = Student::where('school_id', $schoolId)->where('section', 'Day')->where('deactivated', false)->count();
    $boarding = Student::where('school_id', $schoolId)->where('section', 'Boarding')->where('deactivated', false)->count();
    $newStudents = Student::where('school_id', $schoolId)->where('new_continuing', 'New')->where('deactivated', false)->count();

    return [
      'total' => $total,
      'active' => $active,
      'inactive' => $inactive,
      'male' => $male,
      'female' => $female,
      'day' => $day,
      'boarding' => $boarding,
      'new' => $newStudents,
    ];
  }

  public function export(Request $request): BinaryFileResponse
  {
    $filters = $request->only(['class_id', 'gender']);

    $fileName = 'students';

    if (!empty($filters['class_id'])) {
      $class = Classes::find($filters['class_id']);
      if ($class) {
        $fileName .= '_class-' . Str::slug($class->name);
      }
    }

    if (!empty($filters['gender'])) {
      $fileName .= '_gender-' . $filters['gender'];
    }

    $fileName = Str::slug($fileName) . '.xlsx';

    return Excel::download(new StudentsExport($filters), $fileName);
  }

  public function store(Request $request)
  {
    $validated = $request->validate([
      'first_name' => 'required|string|max:100',
      'surname' => 'required|string|max:100',
      'other_names' => 'nullable|string|max:100',
      'gender' => 'required|in:Male,Female',
      'date_of_birth' => 'required|date|before:today',
      'nationality' => 'required|string|max:50',
      'religion' => 'nullable|string|max:50',
      'district' => 'required|string|max:100',
      'class' => 'required|exists:classes,id',
      'term_id' => 'required|exists:terms,id',
      'section' => 'required|in:Day,Boarding',
      'new_continuing' => 'required|in:New,Continuing,Returning',
      'student_type' => 'nullable|string|max:50',
      'lin' => 'nullable|string|max:50',
      'nin' => 'nullable|string|max:50',
      'house' => 'nullable|string|max:50',
      'parent_guardian' => 'required|string|max:200',
      'parent_guardian_contact' => 'required|string|max:20',
    ]);

    $school = Auth::user()->school;
    $term = Term::find($validated['term_id']);
    $class = Classes::find($validated['class']);

    // Get fees structure for this class and term
    // Match scholar_type (day/boarding) based on student's section
    $scholarType = strtolower($validated['section']); // "Day" -> "day", "Boarding" -> "boarding"
    $studentType = $validated['student_type'] ?? 'Default';

    $feesStructure = FeesStructure::where('school_id', $school->id)
      ->where('term_id', $term->id)
      ->where('class_level', $class->level)
      ->where('scholar_type', $scholarType) // Match day/boarding based on student's section
      ->where(function ($query) use ($studentType) {
        // Match scholar segment if student_type is provided (for secondary school segments)
        $query->where('scholar_segment', $studentType)
          ->orWhere('scholar_segment', 'Default')
          ->orWhere('scholar_segment', 'default')
          ->orWhereNull('scholar_segment');
      })
      ->orderByRaw("CASE
        WHEN scholar_segment = ? THEN 1
        WHEN scholar_segment = 'Default' OR scholar_segment = 'default' THEN 2
        ELSE 3
      END", [$studentType])
      ->first();

    // Calculate initial fees balance with warning if no structure found
    $feesAmount = $feesStructure?->amount ?? 0;
    $feesWarning = null;

    if (!$feesStructure) {
      Log::warning('No fees structure found for new student enrollment', [
        'school_id' => $school->id,
        'term_id' => $term->id,
        'class_level' => $class->level,
        'section' => $validated['section'],
        'scholar_type' => $scholarType,
        'student_type' => $studentType,
        'student_name' => $validated['first_name'] . ' ' . $validated['surname'],
      ]);
      $feesWarning = "Warning: No fees structure found for {$validated['section']} students in {$class->name} for {$term->type} {$term->academic_year}. Student created with zero fees.";
    } elseif ($feesStructure->amount <= 0) {
      Log::warning('Fees structure has zero amount for new student enrollment', [
        'school_id' => $school->id,
        'fees_structure_id' => $feesStructure->id,
        'student_name' => $validated['first_name'] . ' ' . $validated['surname'],
      ]);
      $feesWarning = "Warning: Fees structure for {$validated['section']} students in {$class->name} has zero amount.";
    }

    try {
      $student = DB::transaction(function () use ($validated, $school, $term, $feesAmount) {
        // Generate student code
        $studentCode = $this->generateStudentCode($school);

        // Get term number using Term model accessor (e.g., "3rd Term" -> 3)
        $termNumber = $term->term_number ?? 1;

        $student = Student::create([
          'school_id' => $school->id,
          'student_code' => $studentCode,
          'first_name' => $validated['first_name'],
          'surname' => $validated['surname'],
          'other_names' => $validated['other_names'] ?? null,
          'gender' => $validated['gender'],
          'date_of_birth' => $validated['date_of_birth'],
          'nationality' => $validated['nationality'],
          'religion' => $validated['religion'] ?? null,
          'district' => $validated['district'],
          'class_id' => $validated['class'],
          'current_term_id' => $validated['term_id'],
          'current_study_term' => $termNumber,
          'section' => $validated['section'],
          'new_continuing' => $validated['new_continuing'],
          'student_type' => $validated['student_type'] ?? 'Default',
          'LIN' => $validated['lin'] ?? null,
          'NIN' => $validated['nin'] ?? null,
          'house' => $validated['house'] ?? null,
          'parent_guardian' => $validated['parent_guardian'],
          'parent_guardian_contact' => $validated['parent_guardian_contact'],
          'fees_balance' => $feesAmount,
          'deactivated' => false,
        ]);

        // Create initial fees statement (debit entry)
        if ($feesAmount > 0) {
          $reference = 'ENR-' . now()->format('YmdHis') . '-' . $student->id;

          // Create StudentStatement entry
          StudentStatement::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'term_id' => $validated['term_id'],
            'transaction_date' => now()->toDateString(),
            'transaction_type' => 'debit',
            'category' => 'fee_charge',
            'description' => 'Term fees - New enrollment',
            'amount' => $feesAmount,
            'balance' => $feesAmount,
            'narration' => 'Initial term fees for ' . ($term->type ?? 'current term'),
            'reference' => $reference,
          ]);

          // Create Fees record
          Fees::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'term_id' => $validated['term_id'],
            'amount_due' => $feesAmount,
            'amount_paid' => 0,
            'expected_amount' => $feesAmount,
            'payment_date' => now()->toDateString(),
            'reference' => $reference,
          ]);

          Log::info('Fees assigned to new student', [
            'student_id' => $student->id,
            'student_code' => $studentCode,
            'fees_amount' => $feesAmount,
            'term_id' => $validated['term_id'],
          ]);
        } else {
          Log::warning('No fees structure found for new student', [
            'student_id' => $student->id,
            'class_id' => $validated['class'],
            'term_id' => $validated['term_id'],
          ]);
        }

        return $student;
      });

      if ($request->ajax() || $request->wantsJson()) {
        return response()->json([
          'success' => true,
          'message' => 'Student created successfully' . ($feesAmount > 0 ? ' with fees of UGX ' . number_format($feesAmount) : ''),
          'warning' => $feesWarning,
          'student' => $student->load('class', 'currentTerm'),
          'fees_assigned' => $feesAmount,
        ]);
      }

      $message = 'Student created successfully';
      if ($feesAmount > 0) {
        $message .= '. Fees of UGX ' . number_format($feesAmount) . ' assigned.';
      }

      $redirect = redirect()->route('students.index')->with('success', $message);
      if ($feesWarning) {
        $redirect->with('warning', $feesWarning);
      }
      return $redirect;

    } catch (Exception $e) {
      Log::error('Failed to create student', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      if ($request->ajax() || $request->wantsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Failed to create student: ' . $e->getMessage(),
        ], 500);
      }

      return redirect()->back()
        ->withInput()
        ->with('error', 'Failed to create student: ' . $e->getMessage());
    }
  }


  /**
   * Use the exact same logic as bulk upload – this restores consistency
   */
  private function generateStudentCode($school): string
  {
    // Get the highest number used so far in this school (works with both old and new codes)
    $lastStudent = Student::where('school_id', $school->id)
      ->whereNotNull('student_code')
      ->orderByRaw("CAST(SUBSTRING(student_code, -5) AS UNSIGNED) DESC")
      ->first();

    $lastNumber = $lastStudent ? (int)substr($lastStudent->student_code, -5) : 0;

    // This uses the exact same method bulk upload has always used
    return $this->studentService->generateStudentCode($school, $lastNumber);
  }

  public function create(): Factory|\Illuminate\Foundation\Application|View|RedirectResponse|Application
  {
    $school = Auth::user()->school;
    if (!$school) {
      return redirect()->route('students.index')->with('error', 'No associated school found.');
    }

    $classes = $school->classes->map(function ($class) {
      return [
        'id' => $class->id,
        'display' => $class->level_name . ' - ' . $class->name,
      ];
    });

    $currentTerm = $school->terms()->where('is_current', true)->first();

    return view('content.students._create_students_form', compact('classes', 'currentTerm'));
  }

  public function downloadTemplate(): StreamedResponse
  {
    $user = Auth::user();
    $schoolType = optional($user->school)->type ?? 'unknown';

    $levelToOrder = [
      'Baby' => 1, 'Middle' => 2, 'Top' => 3, 'P1' => 4, 'P2' => 5, 'P3' => 6,
      'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10, 'S1' => 11, 'S2' => 12,
      'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16, 'First Year' => 17,
      'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20,
    ];

    $orderToLevel = array_flip($levelToOrder);
    $classData = Classes::all(['name', 'level']);
    $uniqueClasses = $classData->pluck('name')->unique()->sort()->values();
    $uniqueLevels = $classData->pluck('level')->unique()->map(fn($level) => $orderToLevel[$level] ?? $level)->sort()->values();

    // 👇 NEW HEADERS (legacy_code FIRST!)
    $headers = [
      'legacy_code',
      'class Stream', 'class Name', 'first_name', 'surname', 'other_names',
      'fees_balance', 'new_continuing', 'gender', 'date_of_birth',
      'nationality', 'student_type', 'religion', 'district', 'section',
      'house', 'NIN', 'LIN', 'parent_guardian', 'parent_guardian_contact',
      'Available Streams', 'Available Classes'
    ];

    // 👇 NEW FORMATS (legacy_code FIRST!)
    $dataFormats = [
      'Text [OPTIONAL] - Leave BLANK if not available, for auto-generated code',
      'Text [mandatory] (see Available class Names)', 'Text [mandatory] (see Available class Levels)',
      'Text [mandatory]', 'Text [mandatory]', 'Text [optional]',
      'Number [mandatory]', 'Text [optional] ("New" or "Continuing")', 'Text [mandatory] ("Male" or "Female")',
      'Date [optional] (DD-MM-YYYY)', 'Text (e.g Ugandan)',
      strtolower($schoolType) === 'secondary' ? 'Text ("default", "USE", "Non-USE", "UPOLET", "Non-UPOLET")' : 'Text ("default", "UPE", "Non-UPE")',
      'Text (e.g Christian)', 'Text (e.g Kampala)', 'Text [mandatory] (day / boarding)',
      'Text [optional]', 'Text [optional]', 'Text [optional]', 'Text [optional]',
      'Text [optional]', 'Reference', 'Reference'
    ];

    return response()->stream(function () use ($headers, $dataFormats, $uniqueClasses, $uniqueLevels) {
      $file = fopen('php://output', 'w');
      fputcsv($file, $dataFormats);
      fputcsv($file, $headers);
      $maxRows = max($uniqueClasses->count(), $uniqueLevels->count());
      for ($i = 0; $i < $maxRows; $i++) {
        $row = ['', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '',
          $uniqueClasses[$i] ?? '', $uniqueLevels[$i] ?? ''];
        fputcsv($file, $row);
      }
      fclose($file);
    }, ResponseAlias::HTTP_OK, [
      'Content-Type' => 'text/csv',
      'Content-Disposition' => 'attachment; filename="student_template.csv"',
    ]);
  }


  public function edit($id)
  {
    $school = Auth::user()->school;

    if (!$school) {
      return redirect()->route('students.index')
        ->with('error', 'No associated school found.');
    }

    // CRITICAL: Scope by school_id + eager load relationships
    $student = Student::where('school_id', $school->id)
      ->with(['class', 'currentTerm'])
      ->findOrFail($id);

    $classes = $school->classes()
      ->orderBy('order')
      ->get()
      ->map(fn($class) => [
        'id' => $class->id,
        'display' => $class->level_name . ' - ' . $class->name,
      ]);

    $currentTerm = $school->terms()->where('is_current', true)->first();

    return view('content.students.edit', compact('student', 'classes', 'currentTerm'));
  }

  public function deactivate(Request $request, $id): RedirectResponse
  {
    $request->validate([
      'deactivation_reason' => 'required|string|max:255'
    ]);

    try {
      $student = Student::findOrFail($id);

      $student->deactivateWithAudit(
        $request->deactivation_reason,
        [
          'bulk_operation' => false,
          'user_agent' => $request->header('User-Agent'),
          'ip_address' => $request->ip()
        ]
      );

      return redirect()->route('students.index')->with('success', 'Student deactivated successfully with audit trail');
    } catch (Exception $e) {
      Log::error('Error deactivating student', [
        'student_id' => $id,
        'error' => $e->getMessage(),
      ]);
      return redirect()->route('students.index')->with('error', 'Failed to deactivate student.');
    }
  }


  public function reactivate(Request $request, $id): RedirectResponse
  {
    $validatedData = $request->validate([
      'reactivation_reason' => 'required|string|max:255'
    ]);

    try {
      $student = Student::withDeactivated()->find($id);

      if (!$student) {
        return redirect()->back()->with('error', 'Student not found.');
      }

      if (!$student->deactivated) {
        return redirect()->back()->with('error', 'Student is already active.');
      }

      $student->reactivateWithAudit(
        $validatedData['reactivation_reason'],
        [
          'bulk_operation' => false,
          'user_agent' => $request->header('User-Agent'),
          'ip_address' => $request->ip()
        ]
      );

      return redirect()->back()->with('success', 'Student reactivated successfully with audit trail.');
    } catch (Exception $e) {
      Log::error('Error reactivating student', [
        'student_id' => $id,
        'error' => $e->getMessage(),
      ]);
      return redirect()->back()->with('error', 'Failed to reactivate the student.');
    }
  }

  public function bulkDeactivate(Request $request): RedirectResponse
  {
    $request->validate([
      'student_ids' => 'required|array',
      'student_ids.*' => 'exists:students,id',
      'deactivation_reason' => 'required|string|max:255'
    ]);

    try {
      $students = Student::whereIn('id', $request->student_ids)->get();
      $deactivatedCount = 0;
      $metadata = [
        'bulk_operation' => true,
        'total_students' => $students->count(),
        'user_agent' => $request->header('User-Agent'),
        'ip_address' => $request->ip()
      ];

      foreach ($students as $student) {
        if (!$student->deactivated) {
          $student->deactivateWithAudit($request->deactivation_reason, $metadata);
          $deactivatedCount++;
        }
      }

      if ($deactivatedCount > 0) {
        return redirect()->route('students.index')
          ->with('success', "Successfully deactivated {$deactivatedCount} students with audit trail");
      } else {
        return redirect()->route('students.index')
          ->with('warning', 'No students were deactivated (they may already be deactivated)');
      }
    } catch (Exception $e) {
      Log::error('Error in bulk deactivation', [
        'student_ids' => $request->student_ids,
        'error' => $e->getMessage(),
      ]);
      return redirect()->route('students.index')->with('error', 'Failed to deactivate students.');
    }
  }

  public function show(Student $student)
  {

    // DEBUG: Check if we reach here
    Log::info('Show method reached for student: ' . $student->id);

    $school = Auth::user()->school;

    if ($student->school_id !== $school->id) {
      abort(404);
    }

    // Eager load relationships
    $student->load(['class', 'currentTerm', 'feePayments', 'attendances']);

    // Get classes for edit form (if needed)
    $classes = Classes::where('school_id', $school->id)
      ->orderBy('order')
      ->get();

    // Get current term
    $currentTerm = Term::where('school_id', $school->id)
      ->where('is_current', true)
      ->first();

    // Calculate comprehensive attendance stats
    $attendanceStats = $this->getComprehensiveAttendanceStats($student, $currentTerm);
    $attendanceRate = $attendanceStats['rate'];

    // Get fees data
    $feesData = $this->getFeesData($student, $currentTerm);
    $feesBalance = $feesData['balance'];

    // Get interventions
    $interventions = AcademicIntervention::where('student_id', $student->id)
      ->orderBy('created_at', 'desc')
      ->get();

    // Get student history
    $history = $this->getStudentHistory($student);

    // Get attendance plan if exists
    $attendancePlan = AttendancePlan::where('student_id', $student->id)
      ->where('school_id', $school->id)
      ->whereIn('status', ['active', 'pending'])
      ->first();

    // Get contact history
    $contactHistory = StudentContact::where('student_id', $student->id)
      ->where('school_id', $school->id)
      ->orderBy('created_at', 'desc')
      ->limit(50)
      ->get();

    $aidAwards = $this->profileAidAwards($student, $currentTerm);

    Log::info('About to render view', [
      'student' => $student->id,
      'classes_count' => $classes->count(),
      'currentTerm' => $currentTerm ? $currentTerm->id : 'null'
    ]);

    try {
      $subjects = app(\App\Services\subjects\EnrolmentService::class)->profileData($student);
    } catch (\Throwable $e) {
      Log::warning('Subjects tab data failed', ['student' => $student->id, 'error' => $e->getMessage()]);
      $subjects = null;
    }

    try {
      $sm = app(\App\Services\students\StreamMoveService::class);
      $streamMoves = $sm->history((int) $school->id, (int) $student->id);
      $streamOptions = ($student->class && !$student->deactivated && !$student->alumni) ? $sm->siblings($student->class) : collect();
      $streamUndo = $sm->latestUndoable((int) $school->id, (int) $student->id);
    } catch (\Throwable $e) {
      Log::warning('Stream move data failed', ['student' => $student->id, 'error' => $e->getMessage()]);
      $streamMoves = collect();
      $streamOptions = collect();
      $streamUndo = null;
    }

    return view('content.students.student-profile', compact(
      'student',
      'classes',
      'currentTerm',
      'school',
      'attendanceRate',
      'attendanceStats',
      'feesBalance',
      'feesData',
      'interventions',
      'attendancePlan',
      'history',
      'contactHistory',
      'aidAwards',
      'subjects',
      'streamMoves',
      'streamOptions',
      'streamUndo'
    ));
  }

  /** Financial aid awards for the profile card: coverage, this term, remaining and what happens next. */
  private function profileAidAwards(Student $student, $currentTerm): \Illuminate\Support\Collection
  {
    try {
      $service = app(\App\Services\Financial\FinancialAidService::class);
      return $student->financialAid()
        ->whereIn('status', ['pending', 'approved', 'active', 'suspended'])
        ->with(['disbursements' => fn($q) => $q->where('is_reversed', false)])
        ->latest()
        ->get()
        ->map(function ($aid) use ($service, $currentTerm) {
          $thisTerm = $currentTerm
            ? (float) $aid->disbursements->where('term_id', $currentTerm->id)->sum('amount')
            : 0.0;
          return [
            'id' => $aid->id,
            'name' => $aid->name,
            'type' => $aid->type_label,
            'status' => $aid->status,
            'status_label' => $aid->status_label,
            'coverage' => $aid->coverage_description,
            'this_term' => $thisTerm,
            'applied' => (float) $aid->applied_amount,
            'capped' => (bool) $aid->awarded_amount,
            'remaining' => (float) $aid->remaining_amount,
            'preview' => $service->currentTermPreview($aid),
          ];
        });
    } catch (\Throwable $e) {
      Log::warning('Profile aid card failed', ['student' => $student->id, 'error' => $e->getMessage()]);
      return collect();
    }
  }

  /**
   * Get comprehensive attendance statistics for a student
   */
  private function getComprehensiveAttendanceStats($student, $currentTerm = null): array
  {
    // Base query for current term if available
    $query = Attendance::where('student_id', $student->id)
      ->where('school_id', $student->school_id);

    // Filter by term date range instead of term_id
    if ($currentTerm && $currentTerm->start_date && $currentTerm->end_date) {
      $query->whereBetween('date', [$currentTerm->start_date, $currentTerm->end_date]);
    }

    $totalDays = $query->count();

    // Count by status
    $present = (clone $query)->where('status', Attendance::STATUS_PRESENT)->count();
    $absent = (clone $query)->where('status', Attendance::STATUS_ABSENT)->count();
    $late = (clone $query)->where('status', Attendance::STATUS_LATE)->count();
    $excused = (clone $query)->where('status', Attendance::STATUS_EXCUSED)->count();

    // Calculate rate (present + late count as attended)
    $attended = $present + $late;
    $rate = $totalDays > 0 ? round(($attended / $totalDays) * 100, 1) : 0;

    // Get monthly trend (last 6 months)
    $monthlyTrend = $this->getMonthlyAttendanceTrend($student);

    // Get recent attendance records
    $recentRecords = Attendance::where('student_id', $student->id)
      ->where('school_id', $student->school_id)
      ->orderBy('date', 'desc')
      ->limit(30)
      ->get();

    // Calculate absence patterns (which days of week most absent)
    $absencePatterns = $this->getAbsencePatterns($student);

    // Get streak info
    $streakInfo = $this->getAttendanceStreak($student);

    return [
      'total' => $totalDays,
      'present' => $present,
      'absent' => $absent,
      'late' => $late,
      'excused' => $excused,
      'rate' => $rate,
      'status' => $this->getAttendanceStatus($rate),
      'monthly_trend' => $monthlyTrend,
      'recent_records' => $recentRecords,
      'absence_patterns' => $absencePatterns,
      'streak' => $streakInfo,
    ];
  }

  /**
   * Get monthly attendance trend for student
   */
  private function getMonthlyAttendanceTrend($student): array
  {
    $months = [];
    $rates = [];

    for ($i = 5; $i >= 0; $i--) {
      $date = now()->subMonths($i);
      $monthStart = $date->copy()->startOfMonth();
      $monthEnd = $date->copy()->endOfMonth();

      $records = Attendance::where('student_id', $student->id)
        ->where('school_id', $student->school_id)
        ->whereBetween('date', [$monthStart, $monthEnd])
        ->get();

      $total = $records->count();
      $attended = $records->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])->count();
      $rate = $total > 0 ? round(($attended / $total) * 100, 1) : 0;

      $months[] = $date->format('M');
      $rates[] = $rate;
    }

    return [
      'months' => $months,
      'rates' => $rates,
    ];
  }

  /**
   * Get absence patterns by day of week
   */
  private function getAbsencePatterns($student): array
  {
    $absences = Attendance::where('student_id', $student->id)
      ->where('school_id', $student->school_id)
      ->where('status', Attendance::STATUS_ABSENT)
      ->selectRaw('DAYOFWEEK(date) as day_num, COUNT(*) as count')
      ->groupBy('day_num')
      ->get()
      ->pluck('count', 'day_num')
      ->toArray();

    $dayNames = [1 => 'Sun', 2 => 'Mon', 3 => 'Tue', 4 => 'Wed', 5 => 'Thu', 6 => 'Fri', 7 => 'Sat'];
    $patterns = [];

    foreach ($dayNames as $num => $name) {
      if (isset($absences[$num]) && $absences[$num] > 0) {
        $patterns[] = [
          'day' => $name,
          'count' => $absences[$num],
        ];
      }
    }

    // Sort by count descending
    usort($patterns, fn($a, $b) => $b['count'] - $a['count']);

    return array_slice($patterns, 0, 3); // Top 3 days
  }

  /**
   * Get current attendance streak
   */
  private function getAttendanceStreak($student): array
  {
    $records = Attendance::where('student_id', $student->id)
      ->where('school_id', $student->school_id)
      ->orderBy('date', 'desc')
      ->limit(30)
      ->get();

    $currentStreak = 0;
    $longestStreak = 0;
    $tempStreak = 0;

    foreach ($records as $record) {
      if (in_array($record->status, [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])) {
        $tempStreak++;
        if ($currentStreak === 0 || $currentStreak === $tempStreak - 1) {
          $currentStreak = $tempStreak;
        }
        $longestStreak = max($longestStreak, $tempStreak);
      } else {
        if ($currentStreak > 0 && $tempStreak === $currentStreak) {
          // First absence breaks the current streak
        }
        $tempStreak = 0;
      }
    }

    return [
      'current' => $currentStreak,
      'longest' => $longestStreak,
    ];
  }

  /**
   * Get attendance status label based on rate
   */
  private function getAttendanceStatus($rate): array
  {
    if ($rate >= 95) {
      return ['label' => 'Excellent', 'class' => 'success', 'icon' => 'bx-check-circle'];
    } elseif ($rate >= 90) {
      return ['label' => 'Good', 'class' => 'info', 'icon' => 'bx-check'];
    } elseif ($rate >= 80) {
      return ['label' => 'Fair', 'class' => 'warning', 'icon' => 'bx-error'];
    } elseif ($rate >= 70) {
      return ['label' => 'At Risk', 'class' => 'warning', 'icon' => 'bx-error-circle'];
    } else {
      return ['label' => 'Critical', 'class' => 'danger', 'icon' => 'bx-x-circle'];
    }
  }

  /**
   * Get fees data for student
   */
  private function getFeesData(Student $student, ?Term $currentTerm = null): array
  {
    $money = fn ($v) => 'UGX ' . number_format((float) $v);

    // Current term: same engine the statement page and payments use
    $current = null;
    if ($currentTerm) {
      try {
        $calc = app(\App\Services\fees\FeesCalculationService::class)->calculateTermFees($student, $currentTerm);
        $expected = (float) ($calc['static_total_amount_due'] ?? 0);
        $paid = (float) ($calc['total_paid'] ?? 0);
        $due = (float) ($calc['live_balance_due'] ?? 0);
        $excess = (float) ($calc['excess_carried_forward'] ?? 0);
        $current = [
          'term' => $currentTerm,
          'term_fees' => (float) ($calc['term_specific_fees'] ?? 0),
          'carried' => (float) ($calc['carried_forward'] ?? 0),
          'expected' => $expected,
          'paid' => $paid,
          'due' => $due,
          'credit' => $due > 0 ? 0.0 : $excess,
          'progress' => $expected > 0 ? min(100, round(($paid / $expected) * 100)) : ($paid > 0 ? 100 : 0),
        ];
      } catch (\Throwable $e) {
        Log::warning('Profile fees calc failed', ['student' => $student->id, 'error' => $e->getMessage()]);
      }
    }

    // One row per term, newest first
    $terms = Fees::where('student_id', $student->id)
      ->with('term')
      ->get()
      ->filter(fn ($f) => $f->term)
      ->sortByDesc(fn ($f) => $f->term->start_date)
      ->values()
      ->map(fn ($f) => [
        'id' => $f->term_id,
        'name' => trim(($f->term->type ?? 'Term') . ' · ' . ($f->term->academic_year ?? $f->term->start_date?->format('Y') ?? ''), ' ·'),
        'expected' => (float) $f->expected_amount,
        'paid' => (float) $f->amount_paid,
        'due' => (float) $f->amount_due,
        'excess' => (float) $f->excess_amount,
        'is_current' => $currentTerm && $f->term_id === $currentTerm->id,
      ]);

    // Money received, newest first (the _EXCESS rows are bookkeeping splits of the same receipt)
    $payments = StudentStatement::where('student_id', $student->id)
      ->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%\_EXCESS')
      ->orderByDesc('transaction_date')
      ->orderByDesc('id')
      ->limit(8)
      ->get(['id', 'term_id', 'transaction_date', 'reference', 'description', 'narration', 'amount']);

    $balance = $current ? $current['due'] : (float) ($student->fees_balance ?? 0);
    $credit = $current ? $current['credit'] : max(0, -(float) ($student->fees_balance ?? 0));

    return [
      'current' => $current,
      'terms' => $terms,
      'payments' => $payments,
      'lifetime_paid' => (float) $terms->sum('paid'),
      // Kept for older callers
      'total' => $money($current['expected'] ?? 0),
      'paid' => $money($current['paid'] ?? 0),
      'balance' => $credit > 0 ? $money($credit) . ' credit' : $money($balance),
      'balance_raw' => $credit > 0 ? -$credit : $balance,
    ];
  }

  /**
   * Get student history/activity
   */
  private function getStudentHistory($student)
  {
    // Implement based on your activity log model
    // This is a placeholder
    return [];
  }

  public function showBulkEdit(): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $classes = Classes::all();
    return view('content.students.bulk-edit', compact('classes'));
  }

  /** What Mass Edit or the bulk panel asked to change: [ids, sections, types, statuses]. */
  private function bulkEditInput(Request $request): array
  {
    $validated = $request->validate([
      'student_ids' => 'required|array',
      'student_ids.*' => 'integer',
      // Per student (Mass Edit page) …
      'sections' => 'nullable|array',
      'sections.*' => 'nullable|in:Day,Boarding,day,boarding',
      'student_types' => 'nullable|array',
      'student_types.*' => 'nullable|in:Default,default,USE,Non-USE,UPOLET,Non-UPOLET',
      // … or one value for every ticked student (bulk panel on the Students list).
      'section' => 'nullable|in:Day,Boarding,day,boarding',
      'student_type' => 'nullable|in:Default,default,USE,Non-USE,UPOLET,Non-UPOLET',
      'new_continuing' => 'nullable|in:New,Continuing,Returning',
    ]);

    $studentIds = array_map('intval', $validated['student_ids']);
    $sections = $validated['sections'] ?? [];
    $studentTypes = $validated['student_types'] ?? [];
    $statuses = [];
    foreach ($studentIds as $id) {
      if (!empty($validated['section'])) {
        $sections[$id] ??= $validated['section'];
      }
      if (!empty($validated['student_type'])) {
        $studentTypes[$id] ??= $validated['student_type'];
      }
      if (!empty($validated['new_continuing'])) {
        $statuses[$id] = $validated['new_continuing'];
      }
    }
    // Stored the way most records have them: "Day" / "Boarding".
    $sections = array_map(fn ($v) => $v === null || $v === '' ? $v : ucfirst(strtolower($v)), $sections);

    return [$studentIds, $sections, $studentTypes, $statuses];
  }

  /** Each student's fee change for a proposed Mass Edit, before anything is saved. */
  public function bulkEditPreview(Request $request, \App\Services\fees\StudentFeeChangeService $feeChange): JsonResponse
  {
    [$studentIds, $sections, $studentTypes] = $this->bulkEditInput($request);
    $schoolId = Auth::user()->school_id;
    $term = $feeChange->currentTerm($schoolId);
    $out = [];
    foreach (Student::withoutGlobalScopes()->where('school_id', $schoolId)->whereIn('id', $studentIds)->get() as $s) {
      $p = $feeChange->preview($s, ['section' => $sections[$s->id] ?? null, 'student_type' => $studentTypes[$s->id] ?? null], $term);
      $out[$s->id] = $p;
    }

    return response()->json(['term' => $term ? trim($term->type . ' ' . $term->academic_year) : null, 'students' => $out]);
  }

  public function bulkEdit(Request $request): RedirectResponse|JsonResponse
  {
    [$studentIds, $sections, $studentTypes, $statuses] = $this->bulkEditInput($request);
    $feeChange = app(\App\Services\fees\StudentFeeChangeService::class);
    $fees = ['adjusted' => 0, 'up' => 0.0, 'down' => 0.0, 'notes' => []];

    try {
      $updatedCount = 0;

      $schoolId = Auth::user()->school_id;
      DB::transaction(function () use ($studentIds, $sections, $studentTypes, $statuses, $schoolId, $feeChange, &$fees, &$updatedCount) {
        foreach ($studentIds as $studentId) {
          $student = Student::withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($studentId);
          $before = \App\Services\fees\StudentFeeChangeService::snapshot($student);
          $changed = false;

          if (isset($sections[$studentId]) && $sections[$studentId] !== '') {
            $student->section = $sections[$studentId];
            $changed = true;
          }
          if (isset($studentTypes[$studentId]) && $studentTypes[$studentId] !== '') {
            $student->student_type = $studentTypes[$studentId];
            $changed = true;
          }
          if (isset($statuses[$studentId])) {
            $student->new_continuing = $statuses[$studentId];
            $changed = true;
          }

          // Count only students whose values really changed.
          if ($changed && $student->isDirty()) {
            $student->save();
            $updatedCount++;
            // Section or type decides the term fee: post the difference if already billed.
            $r = $feeChange->apply($student, $before, (int) Auth::id());
            if (!empty($r['statement_id'])) {
              $fees['adjusted']++;
              if ($r['delta'] > 0) {
                $fees['up'] += $r['delta'];
              } else {
                $fees['down'] += -$r['delta'];
              }
            } elseif (!empty($r['note']) && str_starts_with($r['note'], 'No fee structure')) {
              $fees['notes'][] = trim($student->first_name . ' ' . $student->surname) . ': ' . $r['note'];
            }
          }
        }
      });

      $message = $updatedCount > 0
        ? "Successfully updated {$updatedCount} student(s)."
        : 'No changes were made.';
      if ($fees['adjusted']) {
        $bits = array_filter([
          $fees['up'] ? number_format($fees['up']) . ' UGX more' : null,
          $fees['down'] ? number_format($fees['down']) . ' UGX less' : null,
        ]);
        $message .= ' Term fees adjusted for ' . $fees['adjusted'] . ' (' . implode(', ', $bits) . ').';
      }
      if ($fees['notes']) {
        $message .= ' ' . count($fees['notes']) . ' had no matching fee structure, so their fees were left as they were.';
      }

      if ($request->ajax() || $request->wantsJson()) {
        return response()->json([
          'success' => true,
          'message' => $message,
          'updated_count' => $updatedCount,
          'fees' => $fees,
        ]);
      }

      return redirect()->back()->with('success', $message);

    } catch (Exception $e) {
      Log::error('Bulk edit failed', [
        'error' => $e->getMessage(),
        'student_ids' => $studentIds,
      ]);

      if ($request->ajax() || $request->wantsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Failed to update students: ' . $e->getMessage(),
        ], 500);
      }

      return redirect()->back()->with('error', 'Failed to update students. Please try again.');
    }
  }

  public function getStudentsByClass(Request $request): JsonResponse
  {
    try {
      $request->validate([
        'class_id' => 'required|exists:classes,id'
      ]);

      $students = Student::where('class_id', $request->class_id)
        ->select('id', 'first_name', 'surname', 'student_code', 'section', 'student_type')
        ->get();

      return response()->json($students);
    } catch (Exception $e) {
      Log::error('Error fetching students: ' . $e->getMessage());
      return response()->json(['error' => 'Failed to fetch students'], 500);
    }
  }

  public function intervention($id): View
  {
    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)->with('class')->findOrFail($id);

    $existingInterventions = AcademicIntervention::forSchool($school->id)
      ->forStudent($student->id)
      ->with(['createdBy', 'assignedTo', 'progressLogs'])
      ->orderBy('created_at', 'desc')
      ->get();

    $staffMembers = $school->users()
      ->whereHas('roles', function ($query) {
        $query->whereIn('name', ['admin', 'staff', 'teacher']);
      })
      ->orderBy('name')
      ->get();

    $interventionTypes = AcademicIntervention::getInterventionTypes();
    $commonStrategies = AcademicIntervention::getCommonStrategies();

    // Get subjects using the ClassSubjectService
    $classSubjectService = app(ClassSubjectService::class);
    $subjectResult = $classSubjectService->getSubjectsForStudent($student);

    $subjects = $subjectResult['subjects'];
    $subjectsWarning = $subjectResult['warning'];

    return view('content.students.intervention', compact(
      'student',
      'existingInterventions',
      'staffMembers',
      'interventionTypes',
      'commonStrategies',
      'subjects',
      'subjectsWarning'
    ));
  }

  public function createIntervention(Request $request, $id): RedirectResponse|JsonResponse
  {
    $validated = $request->validate([
      'intervention_type' => 'required|string|max:255',
      'priority_level' => 'required|in:low,medium,high,critical',
      'identified_issues' => 'required|string|max:1000',
      'affected_subjects' => 'nullable|array',
      'affected_subjects.*' => 'string',
      'current_performance' => 'nullable|numeric|min:0|max:100',
      'target_performance' => 'nullable|numeric|min:0|max:100',
      'intervention_description' => 'required|string|max:1000',
      'strategies' => 'nullable|array',
      'strategies.*' => 'string',
      'resources_needed' => 'nullable|array',
      'resources_needed.*' => 'string',
      'stakeholders' => 'nullable|array',
      'stakeholders.*' => 'string',
      'start_date' => 'required|date_format:Y-m-d',
      'expected_end_date' => 'required|date_format:Y-m-d|after:start_date',
      'assigned_to' => 'nullable|exists:users,id',
      'milestones' => 'nullable|array',
      'milestones.*.title' => 'required_with:milestones|string|max:255',
      'milestones.*.date' => 'required_with:milestones|date_format:Y-m-d',
      'milestones.*.description' => 'nullable|string|max:500',
    ]);

    try {
      $school = Auth::user()->school;
      $student = Student::where('school_id', $school->id)->findOrFail($id);

      // Using isset() because 0 is a valid performance but is "falsy" in PHP
      if (isset($validated['current_performance']) && isset($validated['target_performance'])) {
        if ((float)$validated['target_performance'] <= (float)$validated['current_performance']) {
          if ($request->expectsJson()) {
            return response()->json([
              'success' => false,
              'message' => 'Target performance must be higher than current performance.'
            ], 422);
          }
          return redirect()->back()
            ->withInput()
            ->with('error', 'Target performance must be higher than current performance.');
        }
      }

      if (!empty($validated['assigned_to'])) {
        $assignedUser = $school->users()->find($validated['assigned_to']);
        if (!$assignedUser) {
          if ($request->expectsJson()) {
            return response()->json([
              'success' => false,
              'message' => 'Selected staff member is not valid for this school.'
            ], 422);
          }
          return redirect()->back()
            ->withInput()
            ->with('error', 'Selected staff member is not valid for this school.');
        }
      }

      $milestones = [];
      if (!empty($validated['milestones'])) {
        foreach ($validated['milestones'] as $milestone) {
          $milestones[] = [
            'title' => $milestone['title'],
            'date' => $milestone['date'],
            'description' => $milestone['description'] ?? '',
            'completed' => false,
            'completed_at' => null,
          ];
        }
      }

      $intervention = AcademicIntervention::create([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'intervention_type' => $validated['intervention_type'],
        'priority_level' => $validated['priority_level'],
        'status' => 'planned',
        'identified_issues' => $validated['identified_issues'],
        'affected_subjects' => $validated['affected_subjects'] ?? [],
        'current_performance' => $validated['current_performance'],
        'target_performance' => $validated['target_performance'],
        'intervention_description' => $validated['intervention_description'],
        'strategies' => $validated['strategies'] ?? [],
        'resources_needed' => array_filter($validated['resources_needed'] ?? []),
        'stakeholders' => array_filter($validated['stakeholders'] ?? []),
        'start_date' => $validated['start_date'],
        'expected_end_date' => $validated['expected_end_date'],
        'milestone_dates' => $milestones,
        'created_by' => Auth::id(),
        'assigned_to' => $validated['assigned_to'],
      ]);

      // Use createFromFormat to avoid malformed date errors
      $formattedStartDate = Carbon::createFromFormat('Y-m-d', $validated['start_date'])->format('M d, Y');

      $intervention->progressLogs()->create([
        'log_date' => now()->toDateString(),
        'log_type' => 'other',
        'notes' => "Intervention plan created and scheduled to begin on {$formattedStartDate}",
        'logged_by' => Auth::id(),
      ]);

      Log::info('Academic intervention created successfully', [
        'intervention_id' => $intervention->id,
        'student_id' => $student->id,
        'assigned_to' => $validated['assigned_to'] ?? null,
        'created_by' => Auth::id()
      ]);

      $successMessage = "Academic intervention plan created successfully for {$student->first_name} {$student->surname}";

      if ($request->expectsJson()) {
        return response()->json([
          'success' => true,
          'message' => $successMessage,
          'intervention_id' => $intervention->id
        ]);
      }

      return redirect()->back()->with('success', $successMessage);

    } catch (Exception $e) {
      Log::error('Error creating academic intervention', [
        'error' => $e->getMessage(),
        'stack' => $e->getTraceAsString(),
        'student_id' => $id,
        'user_id' => Auth::id()
      ]);

      if ($request->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Failed to create intervention plan. Please try again.'
        ], 500);
      }

      return redirect()->back()
        ->withInput()
        ->with('error', 'Failed to create intervention plan. Please try again.');
    }
  }

  public function contact($id): View
  {
    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)->findOrFail($id);

    $recentContacts = StudentContact::forSchool($school->id)
      ->forStudent($student->id)
      ->with('sentBy')
      ->orderBy('created_at', 'desc')
      ->take(10)
      ->get();

    $smsService = app(SMSService::class);
    $templates = $smsService->getTemplates();

    return view('content.students.contact', compact('student', 'recentContacts', 'templates'));
  }

  public function sendContact(Request $request, $id): RedirectResponse
  {
    $validated = $request->validate([
      'contact_type' => 'required|in:sms,email,call',
      'message' => 'required_if:contact_type,sms,email|string|max:500',
      'subject' => 'required_if:contact_type,email|string|max:100',
      'template' => 'nullable|string',
      'use_template' => 'nullable|boolean'
    ]);

    try {
      $school = Auth::user()->school;
      $student = Student::where('school_id', $school->id)->findOrFail($id);

      if ($validated['contact_type'] === 'sms' && !$student->parent_guardian_contact) {
        return redirect()->back()->with('error', 'Student does not have a parent contact number.');
      }

      if ($validated['contact_type'] === 'email' && !$student->email) {
        return redirect()->back()->with('error', 'Student does not have an email address.');
      }

      $message = $validated['message'];
      if (!empty($validated['use_template']) && !empty($validated['template'])) {
        $smsService = app(SMSService::class);
        $templates = $smsService->getTemplates();

        if (isset($templates[$validated['template']])) {
          $templateVariables = [
            'student_name' => $student->first_name . ' ' . $student->surname,
            'school_name' => $school->name,
            'amount' => number_format($student->fees_balance ?? 0, 2),
            'due_date' => now()->addDays(7)->format('M d, Y'),
            'days_overdue' => max(0, now()->diffInDays($student->updated_at, false)),
            'days_absent' => 0,
          ];

          $message = $smsService->processTemplate($templates[$validated['template']]['template'], $templateVariables);
        }
      }

      $contactLog = StudentContact::create([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'contact_type' => $validated['contact_type'],
        'recipient_phone' => $validated['contact_type'] === 'sms' ? $student->parent_guardian_contact : null,
        'recipient_email' => $validated['contact_type'] === 'email' ? $student->email : null,
        'subject' => $validated['subject'] ?? null,
        'message' => $message,
        'status' => 'pending',
        'sent_by' => Auth::id()
      ]);

      switch ($validated['contact_type']) {
        case 'sms':
          $this->sendSMS($contactLog);
          break;

        case 'email':
          $this->sendEmail($contactLog);
          break;

        case 'call':
          $contactLog->markAsSent();
          break;
      }

      Log::info('Contact sent', [
        'student_id' => $student->id,
        'contact_type' => $validated['contact_type'],
        'sent_by' => Auth::id()
      ]);

      return redirect()->back()->with('success',
        ucfirst($validated['contact_type']) . ' sent successfully to ' .
        $student->first_name . ' ' . $student->surname
      );

    } catch (Exception $e) {
      Log::error('Error sending contact', [
        'error' => $e->getMessage(),
        'student_id' => $id,
        'contact_type' => $validated['contact_type'] ?? 'unknown'
      ]);

      return redirect()->back()->with('error', 'Failed to send contact. Please try again.');
    }
  }

  private function sendSMS(StudentContact $contactLog): bool
  {
    $smsService = app(SMSService::class);

    $result = $smsService->send(
      $contactLog->recipient_phone,
      $contactLog->message
    );

    if ($result['success']) {
      $contactLog->markAsSent($result['sid']);
      return true;
    }

    $contactLog->markAsFailed($result['error']);
    return false;
  }

  private function sendEmail(StudentContact $contactLog): void
  {

    Log::info('Email would be sent', [
      'to' => $contactLog->recipient_email,
      'subject' => $contactLog->subject,
      'message' => substr($contactLog->message, 0, 100)
    ]);

    $contactLog->markAsSent('email_' . uniqid('', true));
    $contactLog->markAsDelivered();
  }

  public function getContactHistory($id): JsonResponse
  {
    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)->findOrFail($id);

    $contacts = StudentContact::forSchool($school->id)
      ->forStudent($student->id)
      ->with('sentBy:id,first_name,last_name')
      ->orderBy('created_at', 'desc')
      ->paginate(20);

    return response()->json($contacts);
  }

  public function bulkContact(): View
  {
    $school = Auth::user()->school;

    $classes = $school->classes()->active()->orderBy('name')->get();

    $smsService = app(SMSService::class);
    $templates = $smsService->getTemplates();

    return view('content.students.bulk-contact', compact('classes', 'templates'));
  }

  public function sendBulkContact(Request $request): RedirectResponse|JsonResponse
  {
    $refuse = function (string $msg, int $code = 422) use ($request) {
      return $request->wantsJson() ? response()->json(['message' => $msg], $code) : redirect()->back()->withInput()->with('error', $msg);
    };
    if ($request->input('contact_type') === 'email') {
      return $refuse('Email to guardians isn\'t available: the school has no guardian email addresses on file. Send a text message instead.');
    }
    if (!SMSService::isConnected()) {
      return $refuse('Text messages aren\'t connected for this school yet, so nothing was sent. An SMS provider has to be set up first.');
    }

    $validated = $request->validate([
      'contact_type' => 'required|in:sms,email',
      'message' => 'required|string|max:500',
      'subject' => 'required_if:contact_type,email|string|max:100',
      'template' => 'nullable|string',
      'use_template' => 'nullable|boolean',
      'recipient_filter' => 'required|in:all,class,custom',
      'class_ids' => 'required_if:recipient_filter,class|array',
      'class_ids.*' => 'exists:classes,id',
      'student_ids' => 'required_if:recipient_filter,custom|array',
      'student_ids.*' => 'exists:students,id',
    ]);

    try {
      $school = Auth::user()->school;

      $studentsQuery = Student::where('school_id', $school->id)->active();

      switch ($validated['recipient_filter']) {
        case 'class':
          $studentsQuery->whereIn('class_id', $validated['class_ids']);
          break;
        case 'custom':
          $studentsQuery->whereIn('id', $validated['student_ids']);
          break;
      }

      $students = $studentsQuery->get();

      if ($students->isEmpty()) {
        return $refuse('No current students found matching your choice.');
      }

      $validStudents = $students->filter(function ($student) use ($validated) {
        if ($validated['contact_type'] === 'sms') {
          return !empty($student->parent_guardian_contact);
        } else {
          return !empty($student->email);
        }
      });

      $noPhone = $students->count() - $validStudents->count();
      if ($validStudents->isEmpty()) {
        return $refuse('None of these students has a guardian phone number on file, so nothing was sent.');
      }

      $message = $validated['message'];
      if (!empty($validated['use_template']) && !empty($validated['template'])) {
        $smsService = app(SMSService::class);
        $templates = $smsService->getTemplates();

        if (isset($templates[$validated['template']])) {
          $baseTemplate = $templates[$validated['template']]['template'];
        }
      }

      $results = [
        'total' => $validStudents->count(),
        'successful' => 0,
        'failed' => 0,
        'details' => []
      ];

      foreach ($validStudents as $student) {
        try {
          $personalizedMessage = strtr($message, [
            '{student_name}' => trim($student->first_name . ' ' . $student->surname),
            '{school_name}' => $school->name,
          ]);
          if (isset($baseTemplate)) {
            $templateVariables = [
              'student_name' => $student->first_name . ' ' . $student->surname,
              'school_name' => $school->name,
              'amount' => number_format($student->fees_balance ?? 0, 2),
              'due_date' => now()->addDays(7)->format('M d, Y'),
              'days_overdue' => max(0, now()->diffInDays($student->updated_at, false)),
            ];

            $personalizedMessage = $smsService->processTemplate($baseTemplate, $templateVariables);
          }

          $contactLog = StudentContact::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'contact_type' => $validated['contact_type'],
            'recipient_phone' => $validated['contact_type'] === 'sms' ? $student->parent_guardian_contact : null,
            'recipient_email' => $validated['contact_type'] === 'email' ? $student->email : null,
            'subject' => $validated['subject'] ?? null,
            'message' => $personalizedMessage,
            'status' => 'pending',
            'sent_by' => Auth::id(),
            'metadata' => ['bulk_send' => true]
          ]);

          if (!$this->sendSMS($contactLog)) {
            throw new Exception($contactLog->fresh()->error_message ?? 'The SMS provider refused the message.');
          }

          $results['successful']++;
          $results['details'][] = [
            'student' => $student->first_name . ' ' . $student->surname,
            'status' => 'sent'
          ];

        } catch (Exception $e) {
          $results['failed']++;
          $results['details'][] = [
            'student' => $student->first_name . ' ' . $student->surname,
            'status' => 'failed',
            'error' => $e->getMessage()
          ];

          Log::error('Bulk contact failed for student', [
            'student_id' => $student->id,
            'error' => $e->getMessage()
          ]);
        }
      }

      Log::info('Bulk contact completed', collect($results)->except('details')->all());

      $msg = ($results['successful'] === 1 ? '1 message' : $results['successful'] . ' messages') . ' sent.';
      if ($results['failed']) {
        $msg .= ' ' . $results['failed'] . ' failed.';
      }
      if ($noPhone) {
        $msg .= ' ' . ($noPhone === 1 ? '1 student has' : $noPhone . ' students have') . ' no guardian phone number and ' . ($noPhone === 1 ? 'was' : 'were') . ' skipped.';
      }

      if ($request->wantsJson()) {
        return response()->json(['sent' => $results['successful'], 'failed' => $results['failed'], 'skipped' => $noPhone, 'message' => $msg]);
      }

      return redirect()->back()->with($results['successful'] ? 'success' : 'error', $msg);

    } catch (Exception $e) {
      Log::error('Bulk contact error', ['error' => $e->getMessage()]);
      return $refuse('The messages could not be sent. Please try again.', 500);
    }
  }

  public function getStudentsForBulkContact(Request $request): JsonResponse
  {
    $school = Auth::user()->school;
    $filter = $request->get('filter');
    $classIds = $request->get('class_ids', []);

    $studentsQuery = Student::where('school_id', $school->id)
      ->active()
      ->with('class:id,name');

    if ($filter === 'class' && !empty($classIds)) {
      $studentsQuery->whereIn('class_id', $classIds);
    }

    $students = $studentsQuery->get()->map(function ($student) {
      return [
        'id' => $student->id,
        'name' => $student->first_name . ' ' . $student->surname,
        'class' => $student->class->name ?? 'Not assigned',
        'has_phone' => !empty($student->parent_guardian_contact),
        'has_email' => !empty($student->email),
        'phone' => $student->parent_guardian_contact,
        'email' => $student->email,
      ];
    });

    return response()->json($students);
  }

  public function updateInterventionProgress(Request $request, $interventionId): RedirectResponse|JsonResponse
  {
    $validated = $request->validate([
      'progress_percentage' => 'required|numeric|min:0|max:100',
      'progress_notes' => 'required|string|max:1000',
      'performance_score' => 'nullable|numeric|min:0|max:100',
      'log_type' => 'required|in:progress_update,milestone_reached,strategy_change,resource_added,review_meeting,other',
    ]);

    try {
      $school = Auth::user()->school;
      $intervention = AcademicIntervention::forSchool($school->id)->findOrFail($interventionId);

      $intervention->updateProgress(
        $validated['progress_percentage'],
        $validated['progress_notes'],
        Auth::user()
      );

      if ($validated['log_type'] !== 'progress_update') {
        $intervention->progressLogs()->create([
          'log_date' => now()->toDateString(),
          'log_type' => $validated['log_type'],
          'notes' => $validated['progress_notes'],
          'performance_score' => $validated['performance_score'],
          'logged_by' => Auth::id(),
        ]);
      }

      if ($request->expectsJson()) {
        return response()->json([
          'success' => true,
          'message' => 'Intervention progress updated successfully.',
          'progress_percentage' => $intervention->progress_percentage
        ]);
      }

      return redirect()->back()->with('success', 'Intervention progress updated successfully.');

    } catch (Exception $e) {
      Log::error('Error updating intervention progress', [
        'error' => $e->getMessage(),
        'intervention_id' => $interventionId,
        'user_id' => Auth::id()
      ]);

      if ($request->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Failed to update progress. Please try again.'
        ], 500);
      }

      return redirect()->back()->with('error', 'Failed to update progress. Please try again.');
    }
  }

  public function completeIntervention(Request $request, $interventionId): RedirectResponse
  {
    $validated = $request->validate([
      'final_performance' => 'required|numeric|min:0|max:100',
      'success_level' => 'required|in:unsuccessful,partially_successful,successful,highly_successful',
      'outcome_notes' => 'required|string|max:1000',
    ]);

    try {
      $school = Auth::user()->school;
      $intervention = AcademicIntervention::forSchool($school->id)->findOrFail($interventionId);

      $intervention->markAsCompleted(
        $validated['final_performance'],
        $validated['outcome_notes'],
        $validated['success_level'],
        Auth::user()
      );

      return redirect()->back()->with('success', 'Intervention marked as completed successfully.');

    } catch (Exception $e) {
      Log::error('Error completing intervention', [
        'error' => $e->getMessage(),
        'intervention_id' => $interventionId,
        'user_id' => Auth::id()
      ]);

      return redirect()->back()->with('error', 'Failed to complete intervention. Please try again.');
    }
  }

  public function changeInterventionStatus(Request $request, $interventionId): RedirectResponse
  {
    $validated = $request->validate([
      'status' => 'required|in:planned,active,completed,cancelled,on_hold',
      'reason' => 'nullable|string|max:500',
    ]);

    try {
      $school = Auth::user()->school;
      $intervention = AcademicIntervention::forSchool($school->id)->findOrFail($interventionId);

      $oldStatus = $intervention->status;
      $intervention->update([
        'status' => $validated['status'],
        'last_reviewed_at' => now(),
        'last_reviewed_by' => Auth::id(),
      ]);

      $notes = "Status changed from {$oldStatus} to {$validated['status']}";
      if (!empty($validated['reason'])) {
        $notes .= ". Reason: {$validated['reason']}";
      }

      $intervention->progressLogs()->create([
        'log_date' => now()->toDateString(),
        'log_type' => 'other',
        'notes' => $notes,
        'logged_by' => Auth::id(),
      ]);

      return redirect()->back()->with('success', 'Intervention status updated successfully.');

    } catch (Exception $e) {
      Log::error('Error changing intervention status', [
        'error' => $e->getMessage(),
        'intervention_id' => $interventionId,
        'user_id' => Auth::id()
      ]);

      return redirect()->back()->with('error', 'Failed to update status. Please try again.');
    }
  }

  public function update(Request $request, $id)
  {
    $school = Auth::user()->school;
    $student = Student::where('school_id', $school->id)->findOrFail($id);

    $validated = $request->validate([
      'first_name' => 'required|string|max:100',
      'surname' => 'required|string|max:100',
      'other_names' => 'nullable|string|max:100',
      'gender' => 'required|in:Male,Female',
      'date_of_birth' => 'required|date|before:today',
      'nationality' => 'required|string|max:50',
      'religion' => 'nullable|string|max:50',
      'district' => 'required|string|max:100',
      'class' => 'required|exists:classes,id',
      'term_id' => 'required|exists:terms,id',
      'section' => 'required|in:Day,Boarding',
      'new_continuing' => 'required|in:New,Continuing,Returning',
      'student_type' => 'nullable|string|max:50',
      'lin' => 'nullable|string|max:50',
      'nin' => 'nullable|string|max:50',
      'house' => 'nullable|string|max:50',
      'parent_guardian' => 'required|string|max:200',
      'parent_guardian_contact' => 'required|string|max:20',
    ]);

    $before = \App\Services\fees\StudentFeeChangeService::snapshot($student);
    $student->update([
      'first_name' => $validated['first_name'],
      'surname' => $validated['surname'],
      'other_names' => $validated['other_names'] ?? null,
      'gender' => $validated['gender'],
      'date_of_birth' => $validated['date_of_birth'],
      'nationality' => $validated['nationality'],
      'religion' => $validated['religion'] ?? null,
      'district' => $validated['district'],
      'class_id' => $validated['class'],
      'term_id' => $validated['term_id'],
      'section' => $validated['section'],
      'new_continuing' => $validated['new_continuing'],
      'student_type' => $validated['student_type'] ?? 'Default',
      'lin' => $validated['lin'] ?? null,
      'nin' => $validated['nin'] ?? null,
      'house' => $validated['house'] ?? null,
      'parent_guardian' => $validated['parent_guardian'],
      'parent_guardian_contact' => $validated['parent_guardian_contact'],
    ]);

    // A new section, type or class level changes the term fee: post the difference if already billed.
    $fee = app(\App\Services\fees\StudentFeeChangeService::class)->apply($student, $before, (int) Auth::id());
    $feeNote = !empty($fee['statement_id'])
      ? ' Term fees ' . ($fee['delta'] > 0 ? 'increased' : 'reduced') . ' by ' . number_format(abs($fee['delta'])) . ' UGX for ' . $fee['term'] . '.'
      : (!empty($fee['note']) && str_starts_with($fee['note'], 'No fee structure') ? ' ' . $fee['note'] : '');

    if ($request->ajax() || $request->wantsJson()) {
      return response()->json([
        'success' => true,
        'message' => 'Student updated successfully.' . $feeNote,
        'student' => $student->load('class', 'currentTerm'),
      ]);
    }

    return redirect()->route('students.show', $student->id)
      ->with('success', 'Student updated successfully.' . $feeNote);
  }

  public function getInterventionDetails($interventionId): JsonResponse
  {
    try {
      $school = Auth::user()->school;
      $intervention = AcademicIntervention::forSchool($school->id)
        ->with(['student', 'createdBy', 'assignedTo', 'progressLogs.loggedBy'])
        ->findOrFail($interventionId);

      return response()->json([
        'success' => true,
        'intervention' => $intervention,
        'progress_chart_data' => $this->getInterventionProgressChartData($intervention),
      ]);

    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Intervention not found.'
      ], 404);
    }
  }

  private function getInterventionProgressChartData(AcademicIntervention $intervention): array
  {
    $progressHistory = $intervention->progress_history ?? [];
    $dates = [];
    $progress = [];

    $dates[] = $intervention->start_date->format('Y-m-d');
    $progress[] = 0;

    foreach ($progressHistory as $point) {
      $dates[] = $point['date'];
      $progress[] = $point['progress'];
    }

    if (empty($progressHistory) || end($progressHistory)['progress'] != $intervention->progress_percentage) {
      $dates[] = now()->format('Y-m-d');
      $progress[] = $intervention->progress_percentage;
    }

    return [
      'dates' => $dates,
      'progress' => $progress,
      'target' => $intervention->target_performance,
      'current_performance' => $intervention->current_performance,
    ];
  }

  public function getInterventionsDashboard(): JsonResponse
  {
    $school = Auth::user()->school;

    $activeInterventions = AcademicIntervention::forSchool($school->id)
      ->active()
      ->with(['student', 'assignedTo'])
      ->get();

    $overdueInterventions = AcademicIntervention::forSchool($school->id)
      ->overdue()
      ->with(['student', 'assignedTo'])
      ->get();

    $dueSoonInterventions = AcademicIntervention::forSchool($school->id)
      ->dueSoon()
      ->with(['student', 'assignedTo'])
      ->get();

    $recentlyCompleted = AcademicIntervention::forSchool($school->id)
      ->where('status', 'completed')
      ->where('actual_end_date', '>=', now()->subDays(30))
      ->with(['student'])
      ->orderBy('actual_end_date', 'desc')
      ->take(10)
      ->get();

    $successMetrics = AcademicIntervention::getSuccessMetrics(
      $school->id,
      now()->subMonths(6),
      now()
    );

    return response()->json([
      'active_count' => $activeInterventions->count(),
      'overdue_count' => $overdueInterventions->count(),
      'due_soon_count' => $dueSoonInterventions->count(),
      'active_interventions' => $activeInterventions->take(10),
      'overdue_interventions' => $overdueInterventions,
      'due_soon_interventions' => $dueSoonInterventions,
      'recently_completed' => $recentlyCompleted,
      'success_metrics' => $successMetrics,
    ]);
  }

  /**
   * Search students for Select2 AJAX dropdown
   * Used in attendance plans and other forms
   */
  public function searchStudents(Request $request): JsonResponse
  {
    $school = Auth::user()->school;
    $search = $request->get('q', '');
    $page = $request->get('page', 1);
    $perPage = 15;

    // Build the query
    $query = Student::where('school_id', $school->id)
      ->where('deactivated', false)
      ->with(['class']);

    // Apply search filters
    if (!empty($search)) {
      $query->where(function ($q) use ($search) {
        $q->where('first_name', 'LIKE', "%{$search}%")
          ->orWhere('surname', 'LIKE', "%{$search}%")
          ->orWhere('other_names', 'LIKE', "%{$search}%")
          ->orWhere('student_code', 'LIKE', "%{$search}%")
          ->orWhere('legacy_code', 'LIKE', "%{$search}%");
      });
    }

    // Get total count for pagination
    $total = $query->count();

    // Get paginated results
    $students = $query->orderBy('first_name')
      ->orderBy('surname')
      ->skip(($page - 1) * $perPage)
      ->take($perPage)
      ->get();

    // Calculate attendance rate for each student
    $studentsWithAttendance = $students->map(function ($student) {
      // Calculate attendance for last 30 days
      $attendanceRate = $this->calculateStudentAttendanceRate($student->id, 30);

      return [
        'id' => $student->id,
        'first_name' => $student->first_name,
        'surname' => $student->surname,
        'other_names' => $student->other_names,
        'student_code' => $student->student_code,
        'student_number' => $student->student_code, // Alias for compatibility
        'current_attendance_rate' => $attendanceRate,
        'class' => $student->class ? [
          'id' => $student->class->id,
          'name' => $student->class->name,
          'level' => $student->class->level ?? null
        ] : null,
        // Additional info that might be useful
        'parent_guardian_contact' => $student->parent_guardian_contact,
        'has_active_plan' => $student->attendancePlans()
          ->where('status', 'active')
          ->exists()
      ];
    });

    return response()->json([
      'students' => $studentsWithAttendance,
      'pagination' => [
        'more' => ($page * $perPage) < $total,
        'total' => $total,
        'current_page' => $page,
        'per_page' => $perPage
      ]
    ]);
  }

  /**
   * Calculate student attendance rate for a given period
   *
   * @param int $studentId
   * @param int $days Number of days to look back
   * @return float Attendance rate percentage
   */
  private function calculateStudentAttendanceRate(int $studentId, int $days = 30): float
  {
    $startDate = now()->subDays($days);

    // Get attendance records
    $records = Attendance::where('student_id', $studentId)
      ->where('date', '>=', $startDate)
      ->get();

    $totalDays = $records->count();

    if ($totalDays === 0) {
      return 0.0;
    }

    // Count present days (including late arrivals)
    $presentDays = $records->whereIn('status', ['present', 'late'])->count();

    return round(($presentDays / $totalDays) * 100, 2);
  }

  // ========================================================================
  // PRIVATE HELPER METHODS
  // ========================================================================

//  public function quickView($id): JsonResponse
//  {
//    $school = Auth::user()->school;
//    $student = Student::findForSchool($id);
//
//    // This is the key: make the accessor available in JSON
//    $student->append('formatted_class_name');
//
//    $age = $student->date_of_birth
//      ? Carbon::parse($student->date_of_birth)->age
//      : null;
//
//    $initials = strtoupper(
//      substr($student->first_name ?? '', 0, 1) .
//      substr($student->surname ?? '', 0, 1)
//    );
//
//    $attendanceRate = $this->calculateAttendanceRate($student);
//    $feesBalance = $this->calculateFeesBalance($student);
//
//    $dob = $student->date_of_birth
//      ? Carbon::parse($student->date_of_birth)->format('F j, Y')
//      : null;
//
//    // 👇 ADD THIS: Format date for input (YYYY-MM-DD)
//    $dobInput = $student->date_of_birth
//      ? Carbon::parse($student->date_of_birth)->format('Y-m-d')
//      : null;
//
//    $createdAt = $student->created_at?->format('F j, Y');
//
//    return response()->json([
//      'success' => true,
//      'data' => [
//        'student' => [
//          'id' => $student->id,
//          'student_code' => $student->student_code ?? $student->legacy_code ?? 'N/A',
//          'full_name' => $student->full_name ?? trim("{$student->first_name} {$student->surname}"),
//
//          // 👇 ADD THESE INDIVIDUAL FIELDS FOR THE FORM
//          'first_name' => $student->first_name,
//          'surname' => $student->surname,
//          'other_names' => $student->other_names,
//          'gender' => $student->gender,
//          'date_of_birth' => $dob, // Display format
//          'date_of_birth_input' => $dobInput, // Input format (YYYY-MM-DD)
//          'nationality' => $student->nationality,
//          'religion' => $student->religion,
//          'district' => $student->district,
//          'section' => $student->section,
//          'student_type' => $student->student_type,
//          'new_continuing' => $student->new_continuing,
//          'lin' => $student->lin,
//          'LIN' => $student->lin, // Alias for compatibility
//          'nin' => $student->nin,
//          'NIN' => $student->nin, // Alias for compatibility
//          'house' => $student->house,
//          'parent_guardian' => $student->parent_guardian,
//          'parent_guardian_contact' => $student->parent_guardian_contact,
//          'class_id' => $student->class_id, // 👈 CRITICAL: Add this
//          'term_id' => $student->term_id,
//          'deactivated' => $student->deactivated,
//          'deactivation_reason' => $student->deactivation_reason ?? null,
//          'deactivated_at' => $student->deactivated_at ? Carbon::parse($student->deactivated_at)->format('F j, Y') : null,
//
//          // Original fields for display
//          'initials' => $initials,
//          'age' => $age,
//          'created_at' => $createdAt,
//          'current_study_term' => $student->term->type ?? 'N/A',
//          'formatted_class_name' => $student->formatted_class_name,
//        ],
//        'attendance_rate' => $attendanceRate,
//        'fees_balance' => $feesBalance,
//      ]
//    ]);
//  }


  public function quickView($id): JsonResponse
  {
    $school = Auth::user()->school;
    $student = Student::findForSchool($id);
    $student->load('currentTerm'); // Eager load the currentTerm relationship

    // This is the key: make the accessor available in JSON
    $student->append('formatted_class_name');

    $age = $student->date_of_birth ? Carbon::parse($student->date_of_birth)->age : null;
    $initials = strtoupper(
      substr($student->first_name ?? '', 0, 1) .
      substr($student->surname ?? '', 0, 1)
    );
    $attendanceRate = $this->calculateAttendanceRate($student);
    $feesBalance = $this->calculateFeesBalance($student);
    $dob = $student->date_of_birth ? Carbon::parse($student->date_of_birth)->format('F j, Y') : null;

    // 👇 ADD THIS: Format date for input (YYYY-MM-DD)
    $dobInput = $student->date_of_birth ? Carbon::parse($student->date_of_birth)->format('Y-m-d') : null;
    $createdAt = $student->created_at?->format('F j, Y');

    return response()->json([
      'success' => true,
      'data' => [
        'student' => [
          'id' => $student->id,
          'student_code' => $student->student_code ?? $student->legacy_code ?? 'N/A',
          'full_name' => $student->full_name ?? trim("{$student->first_name} {$student->surname}"),

          // 👇 ADD THESE INDIVIDUAL FIELDS FOR THE FORM
          'first_name' => $student->first_name,
          'surname' => $student->surname,
          'other_names' => $student->other_names,
          'gender' => $student->gender,
          'date_of_birth' => $dob, // Display format
          'date_of_birth_input' => $dobInput, // Input format (YYYY-MM-DD)
          'nationality' => $student->nationality,
          'religion' => $student->religion,
          'district' => $student->district,
          'section' => $student->section,
          'student_type' => $student->student_type,
          'new_continuing' => $student->new_continuing,
          'lin' => $student->lin,
          'LIN' => $student->lin, // Alias for compatibility
          'nin' => $student->nin,
          'NIN' => $student->nin, // Alias for compatibility
          'house' => $student->house,
          'parent_guardian' => $student->parent_guardian,
          'parent_guardian_contact' => $student->parent_guardian_contact,
          'class_id' => $student->class_id, // 👈 CRITICAL: Add this
          'term_id' => $student->current_term_id,

          'deactivated' => $student->deactivated,
          'deactivation_reason' => $student->deactivation_reason ?? null,
          'deactivated_at' => $student->deactivated_at ? Carbon::parse($student->deactivated_at)->format('F j, Y') : null,

          // Original fields for display
          'initials' => $initials,
          'age' => $age,
          'created_at' => $createdAt,
          'current_study_term' => $student->currentTerm->type ?? 'N/A',
          'formatted_class_name' => $student->formatted_class_name,
        ],
        'attendance_rate' => $attendanceRate,
        'fees_balance' => $feesBalance,
      ]
    ]);
  }

  /**
   * Calculate simple attendance rate for quick view
   * (Used by quickView method)
   */
  private function calculateAttendanceRate($student)
  {
    $totalDays = $student->attendances()->count();
    if ($totalDays === 0) return 0;

    $presentDays = $student->attendances()
      ->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])
      ->count();

    return round(($presentDays / $totalDays) * 100);
  }

  /**
   * Calculate simple fees balance for quick view
   * (Used by quickView method)
   */
  private function calculateFeesBalance($student)
  {
    $totalFees = $student->feePayments()->sum('amount_due') ?? 0;
    $paidFees = $student->feePayments()->sum('amount_paid') ?? 0;
    $balance = $totalFees - $paidFees;

    return 'UGX ' . number_format($balance);
  }

  /**
   * Bulk Transfer - Move Students to Another Class
   */
  public function bulkTransfer(Request $request)
  {
    $validated = $request->validate([
      'student_ids' => 'required|array|min:1',
      'student_ids.*' => 'exists:students,id',
      'target_class_id' => 'required|exists:classes,id',
      'update_status' => 'nullable|boolean',
    ]);

    $school = Auth::user()->school;
    $studentIds = $validated['student_ids'];
    $targetClassId = $validated['target_class_id'];

    // Verify target class belongs to school
    $targetClass = Classes::where('school_id', $school->id)
      ->findOrFail($targetClassId);

    // Build update array
    $updates = ['class_id' => $targetClassId];

    if (!empty($validated['update_status'])) {
      $updates['new_continuing'] = 'Continuing';
    }

    // Update students
    $transferred = Student::where('school_id', $school->id)
      ->whereIn('id', $studentIds)
      ->update($updates);

    if ($request->ajax() || $request->wantsJson()) {
      return response()->json([
        'success' => true,
        'message' => "{$transferred} students transferred to {$targetClass->name}",
        'transferred_count' => $transferred,
      ]);
    }

    return redirect()->back()
      ->with('success', "{$transferred} students transferred to {$targetClass->name}");
  }

  protected function getFeeAmountForClass($classId)
  {
    $class = Classes::find($classId);
    if (!$class) {
      Log::error("Class not found for class_id: $classId");
      return null;
    }

    $classLevel = $class->order;
    Log::debug("Class order found for class_id: $classId is $classLevel");

    $feesStructure = FeesStructure::where('class_level', $classLevel)->first();
    if (!$feesStructure) {
      Log::error("Fee structure not found for class level: $classLevel");
      return null;
    }

    Log::debug("Fee structure found: ", $feesStructure->toArray());

    return $feesStructure->amount;
  }


}
