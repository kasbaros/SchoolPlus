<?php
//
//namespace App\Http\Controllers\others;
//
//use App\Http\Controllers\Controller;
//use App\Models\Classes;
//use App\Models\School;
//use App\Models\Student;
//use App\Models\Term;
//use Illuminate\Contracts\Foundation\Application;
//use Illuminate\Contracts\View\Factory;
//use Illuminate\Contracts\View\View;
//use Illuminate\Http\JsonResponse;
//use Illuminate\Http\RedirectResponse;
//use Illuminate\Http\Request;
//use Illuminate\Support\Facades\Auth;
//use Illuminate\Support\Facades\Log;
//
//class ClassController extends Controller
//{
//
//
//
//  public function index(Request $request): Factory|View|\Illuminate\Foundation\Application|Application
//  {
//    $search = $request->input('search');
//    $sortField = $request->input('sortField', 'name');
//    $sortDirection = $request->input('sortDirection', 'asc');
//
//    $levelToOrder = [
//      'Baby' => 1, 'Middle' => 2, 'Top' => 3,
//      'P1' => 4, 'P2' => 5, 'P3' => 6,
//      'P4' => 7, 'P5' => 8, 'P6' => 9,
//      'P7' => 10, 'S1' => 11, 'S2' => 12,
//      'S3' => 13, 'S4' => 14, 'S5' => 15,
//      'S6' => 16, 'First Year' => 17,
//      'Second Year' => 18, 'Third Year' => 19,
//      'Fourth Year' => 20,
//    ];
//
//    $searchOrder = $search && isset($levelToOrder[$search]) ? $levelToOrder[$search] : null;
//
//    $classes = Classes::withCount('students')->when($search, function ($query) use ($search, $searchOrder) {
//      return $query->where('name', 'like', "%{$search}%")
//        ->orWhere('level', $searchOrder);
//    })
//      ->orderBy($sortField, $sortDirection)
//      ->paginate(10);
//
//    $hasDeactivatedClasses = Classes::where('active', 0)->exists();
//
//    $user = Auth::user();
//    $school = School::findOrFail($user->school_id);
//
//    $levels = is_array($school->levels) ? $school->levels : json_decode($school->levels, true);
//
//    Log::debug('Decoded Levels information', ['levels' => $levels]);
//
//    if (!is_array($levels) || !isset($levels['min']) || !isset($levels['max'])) {
//      Log::error('Unexpected levels format after decoding', ['levels' => $levels]);
//      abort(500, 'Internal Server Error');
//    }
//
//    $allPossibleLevels = [
//      'Baby', 'Middle', 'Top',
//      'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7',
//      'S1', 'S2', 'S3', 'S4', 'S5', 'S6',
//      'First Year', 'Second Year', 'Third Year', 'Fourth Year'
//    ];
//
//    $filteredLevels = array_slice(
//      $allPossibleLevels,
//      array_search($levels['min'], $allPossibleLevels),
//      array_search($levels['max'], $allPossibleLevels) - array_search($levels['min'], $allPossibleLevels) + 1
//    );
//
//    return view('content.classes.index', compact('classes', 'filteredLevels', 'hasDeactivatedClasses', 'sortField', 'sortDirection'));
//  }
//
//  public function deactivated(Request $request): Factory|\Illuminate\Foundation\Application|View|Application
//  {
//    $search = $request->input('search');
//    $sortField = $request->input('sortField', 'name');
//    $sortDirection = $request->input('sortDirection', 'asc');
//
//    $levelToOrder = [
//      'Baby' => 1, 'Middle' => 2, 'Top' => 3,
//      'P1' => 4, 'P2' => 5, 'P3' => 6,
//      'P4' => 7, 'P5' => 8, 'P6' => 9,
//      'P7' => 10, 'S1' => 11, 'S2' => 12,
//      'S3' => 13, 'S4' => 14, 'S5' => 15,
//      'S6' => 16, 'First Year' => 17,
//      'Second Year' => 18, 'Third Year' => 19,
//      'Fourth Year' => 20,
//    ];
//
//    $searchOrder = $search && isset($levelToOrder[$search]) ? $levelToOrder[$search] : null;
//
//    $classes = Classes::withCount('students')->where('active', 0)
//      ->when($search, function ($query) use ($search, $searchOrder) {
//        return $query->where('name', 'like', "%{$search}%")
//          ->orWhere('level', $searchOrder);
//      })
//      ->orderBy($sortField, $sortDirection)
//      ->paginate(10);
//
//    $user = Auth::user();
//    $school = School::findOrFail($user->school_id);
//    $levels = is_array($school->levels) ? $school->levels : json_decode($school->levels, true);
//
//    $allPossibleLevels = [
//      'Baby', 'Middle', 'Top',
//      'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7',
//      'S1', 'S2', 'S3', 'S4', 'S5', 'S6',
//      'First Year', 'Second Year', 'Third Year', 'Fourth Year'
//    ];
//
//    $filteredLevels = array_slice(
//      $allPossibleLevels,
//      array_search($levels['min'], $allPossibleLevels),
//      array_search($levels['max'], $allPossibleLevels) - array_search($levels['min'], $allPossibleLevels) + 1
//    );
//
//    return view('content.classes.index', compact('classes', 'filteredLevels', 'sortField', 'sortDirection'));
//  }
//
//
//
//
//
//  public function store(Request $request)
//  {
//    $user = Auth::user();
//    Log::info('Attempting to store new class', ['request' => $request->all()]);
//    $request->merge(['school_id' => $user->school_id]);
//
//    $validated = $request->validate([
//      'school_id' => 'required|exists:schools,id',
//      'name' => 'required|string|max:255',
//      'level' => 'required|string',
//    ]);
//
//    $levelToOrder = [
//      'Baby' => 1,
//      'Middle' => 2,
//      'Top' => 3,
//      'P1' => 4,
//      'P2' => 5,
//      'P3' => 6,
//      'P4' => 7,
//      'P5' => 8,
//      'P6' => 9,
//      'P7' => 10,
//      'S1' => 11,
//      'S2' => 12,
//      'S3' => 13,
//      'S4' => 14,
//      'S5' => 15,
//      'S6' => 16,
//      'First Year' => 17,
//      'Second Year' => 18,
//      'Third Year' => 19,
//      'Fourth Year' => 20,
//    ];
//
//    $level = $validated['level'];
//    if (!array_key_exists($level, $levelToOrder)) {
//      Log::error('Invalid level provided', ['level' => $level]);
//      return redirect()->back()->withErrors(['level' => 'Invalid level provided.']);
//    }
//
//    $order = $levelToOrder[$level];
//
//    $existingClass = Classes::where('school_id', $validated['school_id'])
//      ->where('name', $validated['name'])
//      ->where('level', $order)
//      ->first();
//
//    if ($existingClass) {
//      return redirect()->back()->withErrors(['duplicate' => 'Duplicate class entry found for the school']);
//    }
//
//    $class = Classes::create([
//      'school_id' => $validated['school_id'],
//      'name' => $validated['name'],
//      'level' => $order,
//      'order' => $order,
//    ]);
//
//    Log::info('Class created successfully', ['class' => $class]);
//    session()->flash('success', 'Class created successfully.');
//
//    if ($request->ajax()) {
//      return response()->json([
//        'message' => 'Class created successfully.',
//        'redirect' => route('classes.index')
//      ]);
//    }
//
//    return redirect()->route('classes.index');
//  }
//
//
//
//  public function create()
//  {
//    $user = Auth::user();
//    $school = School::findOrFail($user->school_id);
//
//    $allPossibleLevels = [
//      'Baby', 'Middle', 'Top',
//      'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7',
//      'S1', 'S2', 'S3', 'S4', 'S5', 'S6',
//      'First Year', 'Second Year', 'Third Year', 'Fourth Year'
//    ];
//
//    $filteredLevels = array_slice(
//      $allPossibleLevels,
//      array_search($school->levels['min'], $allPossibleLevels),
//      array_search($school->levels['max'], $allPossibleLevels) - array_search($school->levels['min'], $allPossibleLevels) + 1
//    );
//
//
//    return view('content . classes . tempView', compact('filteredLevels'));
//  }
//
//
//
//
//  public function update(Request $request, Classes $class)
//  {
//    $validated = $request->validate([
//      'name' => 'required|string|max:255',
//      'level' => 'required|string',
//    ]);
//
//    $levelToOrder = [
//      'Baby' => 1,
//      'Middle' => 2,
//      'Top' => 3,
//      'P1' => 4,
//      'P2' => 5,
//      'P3' => 6,
//      'P4' => 7,
//      'P5' => 8,
//      'P6' => 9,
//      'P7' => 10,
//      'S1' => 11,
//      'S2' => 12,
//      'S3' => 13,
//      'S4' => 14,
//      'S5' => 15,
//      'S6' => 16,
//      'First Year' => 17,
//      'Second Year' => 18,
//      'Third Year' => 19,
//      'Fourth Year' => 20,
//    ];
//
//    $level = $validated['level'];
//    $order = $levelToOrder[$level];
//
//    $existingClass = Classes::where('school_id', $class->school_id)
//      ->where('name', $validated['name'])
//      ->where('level', $order)
//      ->where('id', '!=', $class->id)
//      ->first();
//
//    if ($existingClass) {
//      return redirect()->back()->withErrors(['duplicate' => 'Duplicate class entry found for the school']);
//    }
//
//    $class->update([
//      'name' => $validated['name'],
//      'level' => $order,
//      'order' => $order,
//    ]);
//
//    return redirect()->route('classes.index')->with('success', 'Class updated successfully!');
//  }
//
//
//
//
//  public function deactivate($id): RedirectResponse
//  {
//    $class = Classes::findOrFail($id);
//    if (!$class->active) {
//      session()->flash('error', 'Class is already deactivated.');
//      return redirect()->route('classes.index');
//    }
//
//    $activeClasses = Classes::where('level', $class->level)
//      ->where('active', true)
//      ->where('id', '!=', $class->id)
//      ->orderBy('name')
//      ->get();
//
//    if ($activeClasses->isEmpty()) {
//      session()->flash('error', 'Class cannot be deactivated due to being the only one available at this level. Create another stream under the same level to deactivate this one.');
//      return redirect()->route('classes.index');
//    }
//
//    $targetClass = $activeClasses->first();
//
//    $students = Student::where('class_id', $class->id)->get();
//
//    foreach ($students as $student) {
//      $student->class_id = $targetClass->id;
//      $student->save();
//    }
//
//    $class->active = false;
//    $class->save();
//
//    session()->flash('success', "Class '{$class->name}' at level '{$class->level}' has been deactivated successfully. Students have been moved to '{$targetClass->name}'.");
//    return redirect()->route('classes.index');
//  }
//
//
//
//  public function reactivate($id): RedirectResponse
//  {
//    $class = Classes::findOrFail($id);
//    if ($class->active) {
//      session()->flash('error', 'Class is already active.');
//      return redirect()->route('classes.index');
//    }
//
//    $class->active = true;
//    $class->save();
//
//    session()->flash('success', "Class '{$class->name}' at level '{$class->level}' has been reactivated successfully.");
//    return redirect()->route('classes.index');
//  }
//
//  public function show($id, Request $request): Factory|\Illuminate\Foundation\Application|View|Application
//  {
//    $classroom = Classes::withCount('students')->findOrFail($id);
//
//    $searchQuery = $request->input('search');
//
//    $classes = Classes::all();
//
//    $students = Student::where('class_id', $classroom->id)
//      ->when($searchQuery, function ($query) use ($searchQuery) {
//        if (!empty($searchQuery)) {
//          $query->where(function ($q) use ($searchQuery) {
//            $q->where('first_name', 'LIKE', "%{$searchQuery}%")
//              ->orWhere('surname', 'LIKE', "%{$searchQuery}%")
//              ->orWhereRaw("CONCAT(first_name, ' ', surname,  ' ', other_names) LIKE ?", ["%{$searchQuery}%"])
//              ->orWhere('student_code', 'LIKE', "%{$searchQuery}%")
//              ->orWhere('legacy_code', 'LIKE', "%{$searchQuery}%");
//          });
//        }
//      })
//      ->paginate(10);
//
//    $students->getCollection()->transform(function ($student) {
//      $performancePercentage = rand(50, 100);
//      $performanceColor = $performancePercentage >= 75
//        ? 'success'
//        : ($performancePercentage >= 50 ? 'warning' : 'danger');
//
//      $student->performance_percentage = $performancePercentage;
//      $student->performance_color = $performanceColor;
//
//      return $student;
//    });
//
//    $school = School::first();
//
//    $currentTerm = Term::where('is_current', true)->first();
//
//    $calculateCapacity = Classes::withCount('students')->where('id', $id)->first();
//
//    $capacity = $calculateCapacity->students_count;
//
//    $totalStudents = $classroom->students_count;
//    $presentStudents = $students->filter(fn($student) => $student->present)->count();
//    $attendancePercentage = $totalStudents > 0
//      ? round(($presentStudents / $totalStudents) * 100, 2)
//      : 0;
//
//    $classroom->schedule = $classroom->schedule ?? [
//      [
//        'day' => 'Monday',
//        'subject' => 'Mathematics',
//        'start_time' => '08:00 AM',
//        'end_time' => '09:00 AM'
//      ],
//      [
//        'day' => 'Wednesday',
//        'subject' => 'Science',
//        'start_time' => '10:00 AM',
//        'end_time' => '11:30 AM'
//      ]
//    ];
//
//    $totalStudents = $classroom->students()->count();
//    $males = $classroom->students()->where('gender', 'Male')->count();
//    $females = $classroom->students()->where('gender', 'Female')->count();
//
//    return view('content.classes.class_details', compact(
//      'classroom',
//      'school',
//      'currentTerm',
//      'attendancePercentage',
//      'students',
//      'classes',
//      'capacity',
//      'searchQuery',
//      'totalStudents',
//      'males',
//      'females'
//    ));
//  }
//
//
//
//
//  public function list(Request $request): Factory|\Illuminate\Foundation\Application|View|Application
//  {
//    $search = $request->input('search');
//    $sortField = $request->input('sortField', 'name');
//    $sortDirection = $request->input('sortDirection', 'asc');
//
//    $classes = Classes::withCount([
//      'students',
//      'students as males' => function ($query) {
//        $query->where('gender', 'Male');
//      },
//      'students as females' => function ($query) {
//        $query->where('gender', 'Female');
//      }
//    ])
//      ->where('active', 1)
//      ->when($search, function ($query) use ($search) {
//        $query->where('name', 'like', "%{$search}%");
//      })
//      ->orderBy($sortField, $sortDirection)
//      ->paginate(10);
//
//    $totalStudents = $classes->sum('students_count');
//    $males = $classes->sum('males');
//    $females = $classes->sum('females');
//
//    return view('content.classes.list_classes', compact('classes', 'sortField', 'sortDirection', 'totalStudents', 'males', 'females'));
//  }
//
//
//}


namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Exam;
use App\Models\Result;
use App\Models\ResultSummary;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Term;
use App\Services\dashboard\StudentMetricsService;
use App\Services\students\StreamMoveService;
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
use Illuminate\Support\Facades\Schema;

class ClassController extends Controller
{

  /**
   * Level mapping array - reusable across methods
   */
  private array $levelToOrder = [
    'Baby' => 1, 'Middle' => 2, 'Top' => 3,
    'P1' => 4, 'P2' => 5, 'P3' => 6,
    'P4' => 7, 'P5' => 8, 'P6' => 9,
    'P7' => 10, 'S1' => 11, 'S2' => 12,
    'S3' => 13, 'S4' => 14, 'S5' => 15,
    'S6' => 16, 'First Year' => 17,
    'Second Year' => 18, 'Third Year' => 19,
    'Fourth Year' => 20,
  ];

  /**
   * Display the classes management page with master-detail layout
   */
  public function index(Request $request): Factory|View|\Illuminate\Foundation\Application|Application
  {
    $search = trim((string) $request->input('search', ''));
    $showDeactivated = $request->input('show') === 'deactivated';
    $sortField = in_array($request->input('sortField'), ['name', 'level', 'students_count'], true)
      ? $request->input('sortField') : 'level';
    $sortDirection = $request->input('sortDirection') === 'desc' ? 'desc' : 'asc';

    $user = Auth::user();
    $school = School::findOrFail($user->school_id);

    // Gender values in the data are inconsistent (' Female', 'female'), so compare trimmed and lowercased.
    $classes = Classes::withoutGlobalScope('active')
      ->where('active', $showDeactivated ? 0 : 1)
      ->withCount([
        'students',
        'students as male_count' => fn ($q) => $q->whereRaw("LOWER(TRIM(gender)) = 'male'"),
        'students as female_count' => fn ($q) => $q->whereRaw("LOWER(TRIM(gender)) = 'female'"),
      ])
      ->when($search !== '', function ($query) use ($search) {
        $searchOrder = $this->levelToOrder[strtoupper($search)] ?? $this->levelToOrder[ucwords(strtolower($search))] ?? null;
        $query->where(function ($q) use ($search, $searchOrder) {
          $q->where('name', 'like', "%{$search}%");
          if ($searchOrder) {
            $q->orWhere('level', $searchOrder);
          }
        });
      })
      ->with('classTeacher')
      ->orderBy($sortField, $sortDirection)
      ->orderBy('name')
      ->get();

    $filteredLevels = $this->getFilteredLevels($school);
    $hasDeactivatedClasses = Classes::withoutGlobalScope('active')->where('active', 0)->exists();
    $activeCount = Classes::count();
    $deactivatedCount = Classes::withoutGlobalScope('active')->where('active', 0)->count();

    $currentTerm = Term::where('is_current', true)->first();

    // Attendance over the last 30 days, one query for every class
    $attendanceRates = Attendance::where('school_id', $school->id)
      ->whereIn('class_id', $classes->pluck('id'))
      ->where('date', '>=', Carbon::today()->subDays(30))
      ->selectRaw("class_id, COUNT(*) as total, SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) as attended")
      ->groupBy('class_id')
      ->get()
      ->mapWithKeys(fn ($r) => [$r->class_id => $r->total > 0 ? round($r->attended / $r->total * 100, 1) : null])
      ->all();

    $teachers = Teacher::where('school_id', $school->id)
      ->where('status', 'active')
      ->orderBy('first_name')
      ->get();

    // Levels with two or more active streams can be rebalanced on the streams page
    $streamLevels = Auth::user()->can('promote students')
      ? app(StreamMoveService::class)->levels($school->id)->keys()->map(fn ($l) => (string) $l)->all()
      : [];

    return view('content.classes.index', compact(
      'streamLevels',
      'classes',
      'filteredLevels',
      'hasDeactivatedClasses',
      'showDeactivated',
      'activeCount',
      'deactivatedCount',
      'search',
      'sortField',
      'sortDirection',
      'currentTerm',
      'attendanceRates',
      'teachers'
    ));
  }

  /**
   * Get filtered levels for a school
   */
  private function getFilteredLevels(School $school): array
  {
    $levels = is_array($school->levels) ? $school->levels : json_decode($school->levels, true);

    if (!is_array($levels) || !isset($levels['min']) || !isset($levels['max'])) {
      Log::error('Unexpected levels format after decoding', ['levels' => $levels]);
      abort(500, 'Internal Server Error');
    }

    $allPossibleLevels = array_keys($this->levelToOrder);

    return array_slice(
      $allPossibleLevels,
      array_search($levels['min'], $allPossibleLevels),
      array_search($levels['max'], $allPossibleLevels) - array_search($levels['min'], $allPossibleLevels) + 1
    );
  }

  /**
   * AJAX endpoint to get detailed class information
   */
  public function getClassDetails(Request $request, $id): JsonResponse
  {
    try {
      $user = Auth::user();
      $school = School::findOrFail($user->school_id);

      // Get class with counts
      $class = Classes::withCount([
        'students',
        'students as male_count' => function ($query) {
          $query->where('gender', 'Male');
        },
        'students as female_count' => function ($query) {
          $query->where('gender', 'Female');
        }
      ])
        ->where('school_id', $school->id)
        ->findOrFail($id);

      // Get current term
      $currentTerm = Term::where('is_current', true)->first();

      // Calculate term attendance rate
      $termAttendanceRate = $this->calculateTermAttendanceRate($class->id, $currentTerm);

      // Get today's attendance by gender
      $todayAttendance = $this->getTodayAttendanceByGender($class->id);

      // Get most absent students (last 30 days)
      $mostAbsentStudents = $this->getMostAbsentStudents($class->id, 30);

      // Get students at risk (attendance below 75%)
      $studentsAtRisk = $this->getStudentsAtRisk($class->id, 30);

      // Get class teacher (if you have this relationship, otherwise null)
      $classTeacher = $this->getClassTeacher($class->id);

      return response()->json([
        'success' => true,
        'data' => [
          'class' => [
            'id' => $class->id,
            'name' => $class->name,
            'level_name' => $class->level_name,
            'full_name' => $class->level_name . ' - ' . $class->name,
            'active' => $class->active,
          ],
          'stats' => [
            'total_students' => $class->students_count,
            'male_count' => $class->male_count,
            'female_count' => $class->female_count,
          ],
          'teacher' => $classTeacher,
          'attendance' => [
            'term_rate' => $termAttendanceRate,
            'today' => $todayAttendance,
          ],
          'most_absent_students' => $mostAbsentStudents,
          'students_at_risk' => $studentsAtRisk,
        ]
      ]);

    } catch (Exception $e) {
      Log::error('Failed to get class details', [
        'class_id' => $id,
        'error' => $e->getMessage()
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Failed to load class details'
      ], 500);
    }
  }


  /**
   * Calculate term attendance rate for a class
   */
  private function calculateTermAttendanceRate(int $classId, ?Term $term): float
  {
    if (!$term) {
      return 0;
    }

    $totalRecords = Attendance::where('class_id', $classId)
      ->whereBetween('date', [$term->start_date, $term->end_date])
      ->count();

    if ($totalRecords === 0) {
      return 0;
    }

    $presentRecords = Attendance::where('class_id', $classId)
      ->whereBetween('date', [$term->start_date, $term->end_date])
      ->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])
      ->count();

    return round(($presentRecords / $totalRecords) * 100, 1);
  }


  /**
   * Get today's attendance broken down by gender
   */
  private function getTodayAttendanceByGender(int $classId): array
  {
    $today = Carbon::today()->toDateString();

    // Get all students in class
    $students = Student::where('class_id', $classId)
      ->where('deactivated', false)
      ->get();

    $maleStudents = $students->where('gender', 'Male');
    $femaleStudents = $students->where('gender', 'Female');

    // Get today's attendance records
    $todayAttendance = Attendance::where('class_id', $classId)
      ->whereDate('date', $today)
      ->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])
      ->pluck('student_id')
      ->toArray();

    $malePresent = $maleStudents->whereIn('id', $todayAttendance)->count();
    $femalePresent = $femaleStudents->whereIn('id', $todayAttendance)->count();

    return [
      'male' => [
        'total' => $maleStudents->count(),
        'present' => $malePresent,
        'percentage' => $maleStudents->count() > 0
          ? round(($malePresent / $maleStudents->count()) * 100, 1)
          : 0,
      ],
      'female' => [
        'total' => $femaleStudents->count(),
        'present' => $femalePresent,
        'percentage' => $femaleStudents->count() > 0
          ? round(($femalePresent / $femaleStudents->count()) * 100, 1)
          : 0,
      ],
      'date' => $today,
      'is_marked' => Attendance::where('class_id', $classId)->whereDate('date', $today)->exists(),
    ];
  }


  /**
   * Get students with lowest attendance in the class
   */
  private function getMostAbsentStudents(int $classId, int $days = 30, int $limit = 5): array
  {
    $startDate = Carbon::now()->subDays($days)->toDateString();
    $endDate = Carbon::today()->toDateString();

    $students = Student::where('class_id', $classId)
      ->where('deactivated', false)
      ->get();

    $studentAttendance = [];

    foreach ($students as $student) {
      $totalDays = Attendance::where('student_id', $student->id)
        ->whereBetween('date', [$startDate, $endDate])
        ->count();

      $presentDays = Attendance::where('student_id', $student->id)
        ->whereBetween('date', [$startDate, $endDate])
        ->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])
        ->count();

      $attendanceRate = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;

      $studentAttendance[] = [
        'id' => $student->id,
        'name' => $student->full_name,
        'initials' => $this->getInitials($student->first_name, $student->surname),
        'attendance_rate' => $attendanceRate,
        'days_absent' => $totalDays - $presentDays,
        'total_days' => $totalDays,
      ];
    }

    // Sort by attendance rate (ascending - lowest first)
    usort($studentAttendance, function ($a, $b) {
      return $a['attendance_rate'] <=> $b['attendance_rate'];
    });

    // Return only students with less than 100% attendance
    return array_slice(
      array_filter($studentAttendance, fn($s) => $s['attendance_rate'] < 100),
      0,
      $limit
    );
  }

  /**
   * Get initials from first name and surname
   */
  private function getInitials(string $firstName, string $surname): string
  {
    $firstInitial = !empty($firstName) ? strtoupper(substr($firstName, 0, 1)) : '';
    $surnameInitial = !empty($surname) ? strtoupper(substr($surname, 0, 1)) : '';

    return $firstInitial . $surnameInitial;
  }

  /**
   * Get students at risk (below attendance threshold)
   */
  private function getStudentsAtRisk(int $classId, int $days = 30, float $threshold = 75, int $limit = 5): array
  {
    $startDate = Carbon::now()->subDays($days)->toDateString();
    $endDate = Carbon::today()->toDateString();

    $students = Student::where('class_id', $classId)
      ->where('deactivated', false)
      ->get();

    $atRiskStudents = [];

    foreach ($students as $student) {
      $totalDays = Attendance::where('student_id', $student->id)
        ->whereBetween('date', [$startDate, $endDate])
        ->count();

      if ($totalDays === 0) continue;

      $presentDays = Attendance::where('student_id', $student->id)
        ->whereBetween('date', [$startDate, $endDate])
        ->whereIn('status', [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])
        ->count();

      $attendanceRate = round(($presentDays / $totalDays) * 100, 1);

      if ($attendanceRate < $threshold) {
        $atRiskStudents[] = [
          'id' => $student->id,
          'name' => $student->full_name,
          'initials' => $this->getInitials($student->first_name, $student->surname),
          'attendance_rate' => $attendanceRate,
          'days_absent' => $totalDays - $presentDays,
          'total_days' => $totalDays,
        ];
      }
    }

    // Sort by attendance rate (ascending - most at risk first)
    usort($atRiskStudents, function ($a, $b) {
      return $a['attendance_rate'] <=> $b['attendance_rate'];
    });

    return array_slice($atRiskStudents, 0, $limit);
  }

  /**
   * The class teacher assigned on the class record, if any
   */
  private function getClassTeacher(int $classId): ?array
  {
    $class = Classes::withoutGlobalScope('active')->with('classTeacher')->find($classId);
    $teacher = $class?->classTeacher;

    return $teacher ? ['id' => $teacher->id, 'name' => $teacher->full_name] : null;
  }

  /**
   * AJAX endpoint for searching/filtering classes
   */
  public function searchClasses(Request $request): JsonResponse
  {
    $search = $request->input('search', '');
    $user = Auth::user();

    $classes = Classes::withCount([
      'students',
      'students as male_count' => function ($query) {
        $query->where('gender', 'Male');
      },
      'students as female_count' => function ($query) {
        $query->where('gender', 'Female');
      }
    ])
      ->where('school_id', $user->school_id)
      ->when($search, function ($query) use ($search) {
        $searchOrder = $this->levelToOrder[$search] ?? null;
        return $query->where(function ($q) use ($search, $searchOrder) {
          $q->where('name', 'like', "%{$search}%");
          if ($searchOrder) {
            $q->orWhere('level', $searchOrder);
          }
        });
      })
      ->orderBy('level', 'asc')
      ->orderBy('name', 'asc')
      ->get()
      ->map(function ($class) {
        return [
          'id' => $class->id,
          'name' => $class->name,
          'level_name' => $class->level_name,
          'full_name' => $class->level_name . ' - ' . $class->name,
          'students_count' => $class->students_count,
          'male_count' => $class->male_count,
          'female_count' => $class->female_count,
          'active' => $class->active,
        ];
      });

    return response()->json([
      'success' => true,
      'data' => $classes
    ]);
  }


  // ============================================
  // EXISTING METHODS (kept for compatibility)
  // ============================================

  public function deactivated(Request $request): RedirectResponse
  {
    return redirect()->route('classes.index', array_filter([
      'show' => 'deactivated',
      'search' => $request->input('search'),
    ]));
  }


  public function store(Request $request)
  {
    $user = Auth::user();
    $request->merge(['school_id' => $user->school_id]);
    $wantsJson = $request->ajax() || $request->wantsJson();

    $validated = $request->validate([
      'school_id' => 'required|exists:schools,id',
      'name' => 'required|string|max:255',
      'level' => 'required|string',
      'class_teacher_id' => 'nullable|exists:teachers,id',
      'building' => 'nullable|string|max:255',
      'room' => 'nullable|string|max:100',
      'capacity' => 'nullable|integer|min:1',
      'description' => 'nullable|string|max:500',
    ]);

    $fail = function (string $key, string $message) use ($wantsJson) {
      return $wantsJson
        ? response()->json(['message' => $message, 'errors' => [$key => [$message]]], 422)
        : redirect()->back()->withErrors([$key => $message])->withInput();
    };

    $level = $validated['level'];
    if (!array_key_exists($level, $this->levelToOrder)) {
      return $fail('level', 'Choose a level from the list.');
    }

    $order = $this->levelToOrder[$level];

    $existingClass = Classes::withoutGlobalScope('active')
      ->where('school_id', $validated['school_id'])
      ->where('name', $validated['name'])
      ->where('level', $order)
      ->first();

    if ($existingClass) {
      return $fail('name', $existingClass->active
        ? "{$level} {$validated['name']} already exists."
        : "{$level} {$validated['name']} already exists but is deactivated. Reactivate it instead.");
    }

    $data = [
      'school_id' => $validated['school_id'],
      'name' => $validated['name'],
      'level' => $order,
      'order' => $order,
    ];
    foreach (['class_teacher_id', 'building', 'room', 'capacity', 'description'] as $column) {
      if (Schema::hasColumn('classes', $column)) {
        $data[$column] = $validated[$column] ?? null;
      }
    }

    $class = Classes::create($data);

    Log::info('Class created', ['class_id' => $class->id, 'user_id' => $user->id]);

    if ($wantsJson) {
      session()->flash('success', 'Class created.');
      return response()->json([
        'success' => true,
        'message' => 'Class created.',
        'redirect' => route('classes.index'),
      ]);
    }

    return redirect()->route('classes.index')->with('success', 'Class created.');
  }


  public function create(): RedirectResponse
  {
    return redirect()->route('classes.index', ['panel' => 'create']);
  }


  /**
   * Editing happens in the side panel on the directory page
   */
  public function edit(Classes $class): RedirectResponse
  {
    return redirect()->route('classes.index', ['edit' => $class->id]);
  }


  public function update(Request $request, Classes $class)
  {
    $validated = $request->validate([
      'name' => 'required|string|max:255',
      'level' => 'required|string',
      'class_teacher_id' => 'nullable|exists:teachers,id',
      'building' => 'nullable|string|max:255',
      'room' => 'nullable|string|max:100',
      'capacity' => 'nullable|integer|min:1',
      'description' => 'nullable|string|max:500',
    ]);

    $level = $validated['level'];
    if (!array_key_exists($level, $this->levelToOrder)) {
      if ($request->ajax() || $request->wantsJson()) {
        return response()->json(['message' => 'Invalid level provided.'], 422);
      }
      return redirect()->back()->withErrors(['level' => 'Invalid level provided.'])->withInput();
    }

    $order = $this->levelToOrder[$level];

    // Check for duplicate class (same name and level)
    $existingClass = Classes::withoutGlobalScope('active')
      ->where('school_id', $class->school_id)
      ->where('name', $validated['name'])
      ->where('level', $order)
      ->where('id', '!=', $class->id)
      ->first();

    if ($existingClass) {
      if ($request->ajax() || $request->wantsJson()) {
        return response()->json(['message' => 'A class with this name and level already exists.'], 422);
      }
      return redirect()->back()->withErrors(['duplicate' => 'A class with this name and level already exists.'])->withInput();
    }

    // Build update data - only include columns that exist
    $updateData = [
      'name' => $validated['name'],
      'level' => $order,
      'order' => $order,
    ];

    // Add optional fields if their columns exist
    if (Schema::hasColumn('classes', 'class_teacher_id')) {
      $updateData['class_teacher_id'] = $validated['class_teacher_id'] ?? null;
    }
    if (Schema::hasColumn('classes', 'building')) {
      $updateData['building'] = $validated['building'] ?? null;
    }
    if (Schema::hasColumn('classes', 'room')) {
      $updateData['room'] = $validated['room'] ?? null;
    }
    if (Schema::hasColumn('classes', 'capacity')) {
      $updateData['capacity'] = $validated['capacity'] ?? null;
    }
    if (Schema::hasColumn('classes', 'description')) {
      $updateData['description'] = $validated['description'] ?? null;
    }

    $class->update($updateData);

    if ($request->ajax() || $request->wantsJson()) {
      return response()->json([
        'success' => true,
        'message' => 'Class updated successfully!',
        'class' => $class->fresh()
      ]);
    }

    return redirect()->route('classes.index')->with('success', 'Class updated successfully!');
  }


  /**
   * Delete a class that was created by mistake. A class with any students or
   * marks is kept, because its history matters; deactivate it instead.
   */
  public function destroy(Request $request, $id)
  {
    $class = Classes::withoutGlobalScope('active')->findOrFail($id);
    $wantsJson = $request->ajax() || $request->wantsJson();

    $studentCount = Student::withoutGlobalScope('active')->where('class_id', $class->id)->count();
    $resultCount = Result::where('class_id', $class->id)->count();

    if ($studentCount > 0 || $resultCount > 0) {
      $message = $studentCount > 0
        ? "This class has {$studentCount} student record(s), so it can't be deleted. Deactivate it instead."
        : "This class has marks recorded, so it can't be deleted. Deactivate it instead.";
      return $wantsJson
        ? response()->json(['message' => $message], 422)
        : redirect()->route('classes.index')->with('error', $message);
    }

    $label = trim($class->level_name . ' ' . $class->name);
    $class->delete();

    session()->flash('success', "{$label} was deleted.");
    return $wantsJson
      ? response()->json(['success' => true, 'message' => "{$label} was deleted.", 'redirect' => route('classes.index')])
      : redirect()->route('classes.index');
  }


  public function deactivate($id): RedirectResponse
  {
    $class = Classes::findOrFail($id);
    if (!$class->active) {
      session()->flash('error', 'Class is already deactivated.');
      return redirect()->route('classes.index');
    }

    $activeClasses = Classes::where('level', $class->level)
      ->where('active', true)
      ->where('id', '!=', $class->id)
      ->orderBy('name')
      ->get();

    if ($activeClasses->isEmpty()) {
      session()->flash('error', 'Class cannot be deactivated due to being the only one available at this level. Create another stream under the same level to deactivate this one.');
      return redirect()->route('classes.index');
    }

    $targetClass = $activeClasses->first();

    $students = Student::withoutGlobalScope('active')
      ->where('class_id', $class->id)
      ->get();

    foreach ($students as $student) {
      $student->class_id = $targetClass->id;
      $student->save();
    }

    $class->active = false;
    $class->save();

    session()->flash('success', "Class '{$class->name}' at level '{$class->level}' has been deactivated successfully. Students have been moved to '{$targetClass->name}'.");
    return redirect()->route('classes.index');
  }


  public function reactivate($id): RedirectResponse
  {
    $class = Classes::withoutGlobalScope('active')->findOrFail($id);
    if ($class->active) {
      session()->flash('error', 'Class is already active.');
      return redirect()->route('classes.index');
    }

    $class->active = true;
    $class->save();

    session()->flash('success', "Class '{$class->name}' at level '{$class->level}' has been reactivated successfully.");
    return redirect()->route('classes.index');
  }


  public function show($id, Request $request): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $classroom = Classes::withoutGlobalScope('active')->with('classTeacher')->findOrFail($id);
    $school = School::findOrFail(Auth::user()->school_id);
    $searchQuery = trim((string) $request->input('search', ''));

    $students = Student::where('class_id', $classroom->id)
      ->when($searchQuery !== '', function ($query) use ($searchQuery) {
        $query->where(function ($q) use ($searchQuery) {
          $q->where('first_name', 'LIKE', "%{$searchQuery}%")
            ->orWhere('surname', 'LIKE', "%{$searchQuery}%")
            ->orWhereRaw("CONCAT_WS(' ', first_name, surname, other_names) LIKE ?", ["%{$searchQuery}%"])
            ->orWhere('student_code', 'LIKE', "%{$searchQuery}%")
            ->orWhere('legacy_code', 'LIKE', "%{$searchQuery}%");
        });
      })
      ->orderBy('surname')
      ->orderBy('first_name')
      ->paginate(25)
      ->withQueryString();

    $currentTerm = Term::where('is_current', true)->first();

    $totalStudents = $classroom->students()->count();
    $males = $classroom->students()->whereRaw("LOWER(TRIM(gender)) = 'male'")->count();
    $females = $classroom->students()->whereRaw("LOWER(TRIM(gender)) = 'female'")->count();

    try {
      $metrics = (new StudentMetricsService())->classMetrics((int) $classroom->id);
    } catch (Exception $e) {
      Log::error('Class metrics failed: ' . $e->getMessage(), ['class_id' => $classroom->id]);
      $metrics = null;
    }

    $avgMark = Result::where('class_id', $classroom->id)->whereNotNull('score')->avg('score');

    $filteredLevels = $this->getFilteredLevels($school);
    $teachers = Teacher::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get();
    $siblingClasses = Classes::where('level', $classroom->level)->where('id', '!=', $classroom->id)->orderBy('name')->get();

    return view('content.classes.class_details', compact(
      'classroom',
      'school',
      'currentTerm',
      'students',
      'searchQuery',
      'totalStudents',
      'males',
      'females',
      'metrics',
      'avgMark',
      'filteredLevels',
      'teachers',
      'siblingClasses'
    ));
  }


  public function list(Request $request): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $search = $request->input('search');
    $sortField = $request->input('sortField', 'name');
    $sortDirection = $request->input('sortDirection', 'asc');

    $classes = Classes::withCount([
      'students',
      'students as males' => function ($query) {
        $query->where('gender', 'Male');
      },
      'students as females' => function ($query) {
        $query->where('gender', 'Female');
      }
    ])
      ->where('active', 1)
      ->when($search, function ($query) use ($search) {
        $query->where('name', 'like', "%{$search}%");
      })
      ->orderBy($sortField, $sortDirection)
      ->paginate(10);

    $totalStudents = $classes->sum('students_count');
    $males = $classes->sum('males');
    $females = $classes->sum('females');

    return view('content.classes.list_classes', compact('classes', 'sortField', 'sortDirection', 'totalStudents', 'males', 'females'));
  }

  /**
   * API: Get students for a class (for AJAX loading)
   */
  public function apiGetStudents(Request $request, $classId): JsonResponse
  {
    try {
      $schoolId = Auth::user()->school_id;
      $limit = $request->input('limit', 20);

      $class = Classes::where('school_id', $schoolId)->findOrFail($classId);

      $students = Student::where('class_id', $classId)
        ->where('school_id', $schoolId)
        ->select('id', 'first_name', 'surname', 'other_names', 'student_code', 'gender', 'deactivated')
        ->orderBy('surname')
        ->orderBy('first_name')
        ->limit($limit)
        ->get();

      return response()->json([
        'success' => true,
        'students' => $students,
        'total' => Student::where('class_id', $classId)->where('school_id', $schoolId)->count()
      ]);

    } catch (Exception $e) {
      Log::error('Error fetching class students: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load students'
      ], 500);
    }
  }

  /**
   * API: Get available reports/exams for a class
   */
  public function apiGetReports(Request $request, $classId): JsonResponse
  {
    try {
      $schoolId = Auth::user()->school_id;

      $class = Classes::where('school_id', $schoolId)->findOrFail($classId);

      // Get exams that have results for this class
      $examsWithResults = Exam::where('school_id', $schoolId)
        ->where('is_active', true)
        ->whereHas('results', function ($query) use ($classId) {
          $query->where('class_id', $classId);
        })
        ->with('term:id,type,academic_year')
        ->orderBy('start_date', 'desc')
        ->get();

      $reports = $examsWithResults->map(function ($exam) use ($classId, $schoolId) {
        // Get result statistics for this exam and class
        $results = Result::where('exam_id', $exam->id)
          ->where('class_id', $classId)
          ->where('school_id', $schoolId)
          ->whereNotNull('score')
          ->get();

        $studentCount = $results->pluck('student_id')->unique()->count();
        $avgScore = $results->avg('score');

        // Check if all subjects have been entered (simple heuristic)
        $status = $studentCount > 0 ? 'ready' : 'pending';

        return [
          'exam_id' => $exam->id,
          'exam_name' => $exam->name,
          'term_name' => ($exam->term ? trim(ucfirst((string) $exam->term->type) . ' ' . $exam->term->academic_year) : ''),
          'date' => $exam->start_date?->format('M d, Y') ?? '',
          'students' => $studentCount,
          'average' => $avgScore ? number_format($avgScore, 1) : '-',
          'status' => $status
        ];
      });

      return response()->json([
        'success' => true,
        'reports' => $reports
      ]);

    } catch (Exception $e) {
      Log::error('Error fetching class reports: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load reports',
        'reports' => []
      ], 500);
    }
  }

  /**
   * API: Get comprehensive class metrics (attendance, performance, at-risk students)
   */
  public function apiGetClassMetrics(Request $request, $classId): JsonResponse
  {
    try {
      $schoolId = Auth::user()->school_id;

      // Verify class belongs to school
      $class = Classes::where('school_id', $schoolId)->findOrFail($classId);

      $metricsService = new StudentMetricsService();
      $metrics = $metricsService->classMetrics($classId);

      return response()->json([
        'success' => true,
        'data' => $metrics
      ]);

    } catch (Exception $e) {
      Log::error('Error fetching class metrics: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to load class metrics'
      ], 500);
    }
  }

  /**
   * API: class master sheet for one exam (defaults to the latest exam with marks)
   */
  public function apiGetMarks(Request $request, $classId): JsonResponse
  {
    try {
      $class = Classes::withoutGlobalScope('active')->findOrFail($classId);

      $exams = Exam::whereHas('results', fn ($q) => $q->where('class_id', $class->id))
        ->with('term:id,type,academic_year')
        ->orderBy('start_date', 'desc')
        ->get(['id', 'name', 'term_id', 'start_date'])
        ->map(fn ($e) => [
          'id' => $e->id,
          'name' => $e->name,
          'term' => ($e->term ? trim(ucfirst((string) $e->term->type) . ' ' . $e->term->academic_year) : ''),
        ])->values();

      if ($exams->isEmpty()) {
        return response()->json(['success' => true, 'exams' => [], 'exam_id' => null, 'subjects' => [], 'students' => []]);
      }

      $examId = (int) $request->input('exam_id', 0);
      if (!$exams->contains('id', $examId)) {
        $examId = $exams->first()['id'];
      }

      $sheet = ResultSummary::getClassMasterSheet($examId, (int) $class->id);

      $subjects = collect($sheet['subjects'] ?? [])->map(fn ($s) => [
        'id' => data_get($s, 'id'),
        'name' => data_get($s, 'name'),
        'code' => data_get($s, 'code'),
      ])->values();

      return response()->json([
        'success' => true,
        'exams' => $exams,
        'exam_id' => $examId,
        'subjects' => $subjects,
        'students' => array_values($sheet['students'] ?? []),
      ]);
    } catch (Exception $e) {
      Log::error('Error fetching class marks: ' . $e->getMessage());
      return response()->json(['success' => false, 'message' => 'Marks could not be loaded.'], 500);
    }
  }
}
