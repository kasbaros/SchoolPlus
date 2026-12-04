<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectChangeRequest;
use App\Services\subjects\EnrolmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Puts students on electives and combinations, and runs the DOS approval
 * queue for changes after the first setup.
 */
class StudentSubjectController extends Controller
{
  public function __construct(protected EnrolmentService $service)
  {
  }

  protected function schoolId(): int
  {
    return (int) Auth::user()->school_id;
  }

  protected function allowed(string $permission): bool
  {
    $user = Auth::user();
    if (($user->role ?? null) === 'admin') {
      return true;
    }
    try {
      return $user->hasPermissionTo($permission);
    } catch (\Throwable $e) {
      return false;
    }
  }

  protected function canManage(): bool
  {
    return $this->allowed('manage subject combinations');
  }

  protected function canApprove(): bool
  {
    return $this->allowed('approve subject changes');
  }

  protected function authorizeManage(): void
  {
    abort_unless($this->canManage(), 403, 'You do not have permission to assign subjects.');
  }

  protected function authorizeApprove(): void
  {
    abort_unless($this->canApprove(), 403, 'Only the Director of Studies can approve subject changes.');
  }

  protected function student(int $id): Student
  {
    return Student::withoutGlobalScopes()->where('school_id', $this->schoolId())->with('class')->findOrFail($id);
  }

  protected function changeRequest(int $id): SubjectChangeRequest
  {
    return $this->service->requests($this->schoolId())->findOrFail($id);
  }

  protected function toProfile(Student $student)
  {
    return redirect()->to(route('students.show', $student->id) . '#subjects');
  }

  protected function failed(ValidationException $e)
  {
    return back()->withErrors($e->errors())->withInput()
      ->with('error', collect($e->errors())->flatten()->first());
  }

  // ------------------------------------------------------------------
  // One student
  // ------------------------------------------------------------------

  public function setElectives(Request $request, int $student)
  {
    $this->authorizeManage();
    $model = $this->student($student);
    $data = $request->validate(['subject_ids' => ['nullable', 'array'], 'subject_ids.*' => ['integer']]);

    try {
      $this->service->setElectives($model, $data['subject_ids'] ?? [], Auth::user());
    } catch (ValidationException $e) {
      return $this->failed($e);
    }

    return $this->toProfile($model)->with('success', 'Electives saved.');
  }

  public function setCombination(Request $request, int $student)
  {
    $this->authorizeManage();
    $model = $this->student($student);
    $data = $request->validate([
      'combination_id' => ['required', 'integer'],
      'subsidiary_id' => ['nullable', 'integer'],
    ], ['combination_id.required' => 'Pick a combination.']);

    try {
      $this->service->setCombination($model, (int) $data['combination_id'], $data['subsidiary_id'] ?? null, Auth::user());
    } catch (ValidationException $e) {
      return $this->failed($e);
    }

    return $this->toProfile($model)->with('success', 'Combination saved.');
  }

  public function requestChange(Request $request, int $student)
  {
    $this->authorizeManage();
    $model = $this->student($student);
    $data = $request->validate([
      'type' => ['required', 'in:add,drop,swap,combination'],
      'from_subject_id' => ['nullable', 'integer'],
      'to_subject_id' => ['nullable', 'integer'],
      'to_combination_id' => ['nullable', 'integer'],
      'subsidiary_id' => ['nullable', 'integer'],
      'effective_date' => ['nullable', 'date'],
      'reason' => ['required', 'string', 'max:500'],
    ], ['reason.required' => 'Say why the student is changing.']);

    $missing = match ($data['type']) {
      'add' => empty($data['to_subject_id']) ? ['to_subject_id' => 'Pick the subject to add.'] : [],
      'drop' => empty($data['from_subject_id']) ? ['from_subject_id' => 'Pick the subject to drop.'] : [],
      'swap' => array_filter([
        'from_subject_id' => empty($data['from_subject_id']) ? 'Pick the subject to drop.' : null,
        'to_subject_id' => empty($data['to_subject_id']) ? 'Pick the subject to take instead.' : null,
      ]),
      'combination' => empty($data['to_combination_id']) ? ['to_combination_id' => 'Pick the new combination.'] : [],
    };
    if ($missing) {
      return $this->failed(ValidationException::withMessages($missing));
    }

    try {
      $change = $this->service->requestChange($model, $data, Auth::user());
    } catch (ValidationException $e) {
      return $this->failed($e);
    }

    if ($this->canApprove() && $request->boolean('approve_now')) {
      try {
        $this->service->approve($change, Auth::user(), 'Approved when requested.');
      } catch (ValidationException $e) {
        return $this->failed($e);
      }

      return $this->toProfile($model)->with('success', 'Change approved. It applies from ' . $change->effective_date->format('j M Y') . '.');
    }

    return $this->toProfile($model)->with('success', 'Change sent to the DOS for approval.');
  }

  public function toggleExtraElective(int $student)
  {
    $this->authorizeApprove();
    $model = $this->student($student);
    $allowed = !$model->extra_elective_allowed;
    Student::withoutGlobalScopes()->whereKey($model->id)->update(['extra_elective_allowed' => $allowed]);

    activity('subjects')->causedBy(Auth::user())->performedOn($model)
      ->withProperties(['extra_elective_allowed' => $allowed])
      ->log($allowed ? 'Allowed an extra elective' : 'Removed the extra elective allowance');

    return $this->toProfile($model)->with('success', $allowed
      ? 'This student may take one extra elective.'
      : 'Extra elective allowance removed.');
  }

  // ------------------------------------------------------------------
  // Whole class
  // ------------------------------------------------------------------

  public function assign(Request $request)
  {
    $this->authorizeManage();
    $schoolId = $this->schoolId();
    $year = $this->service->currentYear($schoolId);

    $classes = Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('level', array_merge(EnrolmentService::O_LEVEL_ELECTIVES, EnrolmentService::A_LEVEL))
      ->withCount(['students' => fn($q) => $q->withoutGlobalScopes()->where('students.school_id', $schoolId)])
      ->orderBy('level')->orderBy('name')
      ->get();

    // Students per class still waiting for electives (S3/S4) or a combination (S5/S6).
    $openCounts = $this->openCounts($schoolId, $year, $classes);

    $class = $request->filled('class') ? $classes->firstWhere('id', (int) $request->query('class')) : null;
    $students = collect();
    $setIds = collect();
    $offered = null;
    $combinations = collect();
    $rule = null;

    if ($class) {
      $students = Student::withoutGlobalScopes()
        ->where('school_id', $schoolId)
        ->where('class_id', $class->id)
        ->with('combination')
        ->orderBy('first_name')->orderBy('surname')
        ->get();
      $stage = $this->service->stage((int) $class->level);
      $setIds = $stage === 'electives'
        ? \App\Models\StudentSubject::withoutGlobalScope(\App\Models\Scopes\SchoolScope::class)
          ->where('school_id', $schoolId)->forYear($year)->where('source', 'elective')
          ->whereIn('student_id', $students->pluck('id'))
          ->distinct()->pluck('student_id')
        : $students->whereNotNull('combination_id')->pluck('id');
      $offered = $this->service->offeredSubjects($class);
      if ($stage === 'electives') {
        $rule = $this->service->electiveRule($schoolId, (int) $class->level);
      } else {
        $combinations = $this->service->offeredCombinations($class);
      }
    }

    return view('content.subjects.assign', [
      'year' => $year,
      'classes' => $classes,
      'openCounts' => $openCounts,
      'class' => $class,
      'stage' => $class ? $this->service->stage((int) $class->level) : null,
      'students' => $students,
      'setIds' => $setIds->map(fn($id) => (int) $id)->all(),
      'offered' => $offered,
      'rule' => $rule,
      'combinations' => $combinations,
      'subsidiaryChoices' => $this->service->subsidiaryChoices($schoolId),
      'pendingCount' => $this->service->requests($schoolId)->pending()->count(),
      'canApprove' => $this->canApprove(),
    ]);
  }

  /** @return array<int,int> class_id => students not yet set up */
  protected function openCounts(int $schoolId, string $year, $classes): array
  {
    $counts = [];
    foreach ($classes as $c) {
      $students = Student::withoutGlobalScopes()->where('school_id', $schoolId)->where('class_id', $c->id);
      if ($this->service->stage((int) $c->level) === 'electives') {
        $counts[$c->id] = (clone $students)->whereNotExists(function ($q) use ($schoolId, $year) {
          $q->selectRaw('1')->from('student_subjects')
            ->whereColumn('student_subjects.student_id', 'students.id')
            ->where('student_subjects.school_id', $schoolId)
            ->where('student_subjects.academic_year', $year)
            ->where('student_subjects.source', 'elective');
        })->count();
      } else {
        $counts[$c->id] = (clone $students)->whereNull('combination_id')->count();
      }
    }

    return $counts;
  }

  public function bulkAssign(Request $request, int $class)
  {
    $this->authorizeManage();
    $model = Classes::withoutGlobalScopes()->where('school_id', $this->schoolId())->findOrFail($class);
    $data = $request->validate([
      'student_ids' => ['required', 'array', 'min:1'],
      'student_ids.*' => ['integer'],
      'subject_ids' => ['nullable', 'array'],
      'subject_ids.*' => ['integer'],
      'combination_id' => ['nullable', 'integer'],
      'subsidiary_id' => ['nullable', 'integer'],
    ], ['student_ids.required' => 'Tick at least one student.']);

    $result = $this->service->bulkAssign($model, $data['student_ids'], $data, Auth::user());
    $name = $model->display_name ?: 'the class';
    $message = $result['done'] . ' ' . str('student')->plural($result['done']) . ' in ' . $name . ' set up.';

    return redirect()->route('subjects.assign', ['class' => $model->id])
      ->with($result['done'] ? 'success' : 'error', $result['done'] ? $message : 'Nobody was set up.')
      ->with('skipped', $result['skipped']);
  }

  // ------------------------------------------------------------------
  // DOS queue
  // ------------------------------------------------------------------

  public function changes(Request $request)
  {
    abort_unless($this->canApprove() || $this->canManage(), 403);
    $schoolId = $this->schoolId();
    $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'cancelled', 'all'], true)
      ? $request->query('status') : 'pending';

    $base = $this->service->requests($schoolId);
    $counts = (clone $base)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

    $requests = (clone $base)
      ->when($status !== 'all', fn($q) => $q->where('status', $status))
      ->with([
        'student' => fn($q) => $q->withoutGlobalScopes()->with(['class' => fn($c) => $c->withoutGlobalScopes()]),
        'fromSubject', 'toSubject', 'fromCombination', 'toCombination', 'requester', 'reviewer',
      ])
      ->orderByRaw("status = 'pending' desc")
      ->latest('id')
      ->paginate(25)->withQueryString();

    return view('content.subjects.changes', [
      'requests' => $requests,
      'status' => $status,
      'counts' => $counts,
      'canApprove' => $this->canApprove(),
    ]);
  }

  public function approve(Request $request, int $change)
  {
    $this->authorizeApprove();
    $model = $this->changeRequest($change);
    try {
      $this->service->approve($model, Auth::user(), $request->input('note'));
    } catch (ValidationException $e) {
      return $this->failed($e);
    }

    return back()->with('success', 'Approved. It applies from ' . $model->effective_date?->format('j M Y') . '.');
  }

  public function reject(Request $request, int $change)
  {
    $this->authorizeApprove();
    $data = $request->validate(['note' => ['required', 'string', 'max:500']], ['note.required' => 'Say why, so the teacher knows.']);
    try {
      $this->service->reject($this->changeRequest($change), Auth::user(), $data['note']);
    } catch (ValidationException $e) {
      return $this->failed($e);
    }

    return back()->with('success', 'Rejected.');
  }

  public function cancel(int $change)
  {
    $model = $this->changeRequest($change);
    abort_unless($this->canApprove() || ($this->canManage() && (int) $model->requested_by === (int) Auth::id()), 403);
    try {
      $this->service->cancel($model, Auth::user());
    } catch (ValidationException $e) {
      return $this->failed($e);
    }

    return back()->with('success', 'Request cancelled.');
  }
}
