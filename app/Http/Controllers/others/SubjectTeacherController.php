<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Services\exams\SubjectTeachers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Academics → Who teaches what: each subject's teacher per class and year, and the marks rule. */
class SubjectTeacherController extends Controller
{
  public function __construct(private SubjectTeachers $service)
  {
  }

  public function index(Request $request): View
  {
    $schoolId = $this->schoolId();
    $years = $this->service->years($schoolId);
    $year = $this->year($request, $schoolId);
    if (!$years->contains($year)) {
      $years = $years->prepend($year)->unique()->sortDesc()->values();
    }

    $classes = $this->service->classes($schoolId, $year);
    $classId = (int) $request->query('class', 0);
    $class = $classes->firstWhere('id', $classId) ?? $classes->first();

    $teachers = $this->service->teachers($schoolId);
    $loads = $this->service->loads($schoolId, $year);
    $rows = $class ? $this->service->board($schoolId, $class->id, $year, $teachers, $loads) : collect();

    // The latest earlier year with teachers set, to offer "Copy … to …".
    $copyFrom = DB::table('teacher_assignments')->where('school_id', $schoolId)->where('academic_year', '<', $year)
      ->orderByDesc('academic_year')->value('academic_year');

    $heaviest = collect($loads)->sortByDesc('periods')->take(5)
      ->map(fn($l, $id) => (object) ($l + ['teacher' => $teachers[$id] ?? null]))
      ->filter(fn($l) => $l->teacher)->values();

    return view('content.subject-teachers.index', [
      'years' => $years,
      'year' => $year,
      'classes' => $classes,
      'class' => $class,
      'rows' => $rows,
      'teachers' => $teachers,
      'loads' => $loads,
      'heaviest' => $heaviest,
      'noSignIn' => $teachers->where('can_sign_in', false)->count(),
      'ruleOn' => $this->service->ruleOn($schoolId),
      'copyFrom' => $copyFrom,
      'canEdit' => $request->user()->can('edit teachers'),
      'canRule' => $request->user()->can('manage exams'),
      'classTeacher' => $class && $class->class_teacher_id ? ($teachers[$class->class_teacher_id] ?? null) : null,
    ]);
  }

  public function assign(Request $request): RedirectResponse
  {
    $data = $request->validate([
      'class_id' => ['required', 'integer'],
      'subject_id' => ['required', 'integer'],
      'year' => ['required', 'string', 'max:9'],
      'teacher_id' => ['nullable', 'integer'],
    ]);
    $schoolId = $this->schoolId();
    $back = $this->back($data['class_id'], $data['year'], 'sub-' . $data['subject_id']);

    $teacherId = $data['teacher_id'] ? (int) $data['teacher_id'] : null;
    if ($problem = $this->service->assign($schoolId, (int) $data['class_id'], (int) $data['subject_id'], $data['year'], $teacherId, $request->user())) {
      return $back->with('error', $problem);
    }

    $subject = DB::table('subjects')->where('id', $data['subject_id'])->value('name');
    $teacher = $teacherId ? DB::table('teachers')->where('id', $teacherId)->selectRaw("concat(first_name, ' ', last_name) n")->value('n') : null;
    return $back->with('success', $teacher ? "{$subject}: {$teacher}." : "{$subject}: no teacher set.");
  }

  /** Accept every suggestion shown for one class. */
  public function acceptSuggestions(Request $request): RedirectResponse
  {
    $data = $request->validate(['class_id' => ['required', 'integer'], 'year' => ['required', 'string', 'max:9']]);
    $schoolId = $this->schoolId();
    $teachers = $this->service->teachers($schoolId);
    $rows = $this->service->board($schoolId, (int) $data['class_id'], $data['year'], $teachers, $this->service->loads($schoolId, $data['year']));

    $done = 0;
    foreach ($rows->filter(fn($r) => !$r->teacher_id && $r->suggest) as $row) {
      if (!$this->service->assign($schoolId, (int) $data['class_id'], $row->id, $data['year'], $row->suggest->id, $request->user())) {
        $done++;
      }
    }
    return $this->back($data['class_id'], $data['year'])
      ->with('success', $done === 1 ? 'Set 1 subject teacher.' : "Set {$done} subject teachers.");
  }

  public function copyYear(Request $request): RedirectResponse
  {
    $data = $request->validate(['from' => ['required', 'string', 'max:9'], 'to' => ['required', 'string', 'max:9', 'different:from']]);
    $n = $this->service->copyYear($this->schoolId(), $data['from'], $data['to'], $request->user());
    return $this->back((int) $request->input('class_id'), $data['to'])
      ->with('success', $n ? "Copied {$n} subject teachers from {$data['from']}." : "Nothing to copy: every subject {$data['from']} had is already set in {$data['to']}, or its teacher has left.");
  }

  public function rule(Request $request): RedirectResponse
  {
    $on = $request->boolean('on');
    $this->service->setRule($this->schoolId(), $on, $request->user());
    return $this->back((int) $request->input('class_id'), (string) $request->input('year'))
      ->with('success', $on
        ? 'Turned on. Where a subject has a teacher, only they, the DOS and the head teacher enter its marks.'
        : 'Turned off. Anyone allowed to enter marks can enter any subject’s marks.');
  }

  private function back(int $classId, string $year, ?string $anchor = null): RedirectResponse
  {
    $url = route('subject-teachers.index', array_filter(['class' => $classId ?: null, 'year' => $year ?: null]));
    return redirect()->to($url . ($anchor ? '#' . $anchor : ''));
  }

  private function year(Request $request, int $schoolId): string
  {
    $year = (string) $request->query('year', '');
    return preg_match('/^\d{4}(\/\d{4})?$/', $year) ? $year : $this->service->currentYear($schoolId);
  }

  private function schoolId(): int
  {
    $id = Auth::user()?->school_id;
    abort_unless($id, 403, 'Your account is not linked to a school.');
    return (int) $id;
  }
}
