<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\LearnerProject;
use App\Models\Student;
use App\Services\exams\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Tracking each S3–S4 learner's integrated UCE project. */
class ProjectController extends Controller
{
  public function __construct(private ProjectService $projects)
  {
  }

  public function index(Request $request)
  {
    $schoolId = (int) Auth::user()->school_id;
    $year = $this->projects->currentYear($schoolId);
    $classes = $this->projects->classes($schoolId);
    $class = $classes->firstWhere('id', (int) $request->query('class')) ?? $classes->first();

    $roster = $class ? $this->projects->roster($schoolId, $class, $year) : collect();
    $cohort = $class ? ProjectService::cohortYear((int) $class->level, $year) : null;

    $withProject = $roster->filter(fn($r) => $r['project']);
    $theme = $withProject->pluck('project.theme')->filter()->countBy()->sortDesc()->keys()->first();

    return view('content.projects.index', [
      'classes' => $classes,
      'class' => $class,
      'year' => $year,
      'cohort' => $cohort,
      'roster' => $roster,
      'theme' => $theme,
      'counts' => [
        'learners' => $roster->count(),
        'titled' => $withProject->filter(fn($r) => filled($r['project']->title))->count(),
        'assessed' => $withProject->filter(fn($r) => $r['project']->achievement !== null)->count(),
      ],
      'phases' => config('assessment.o_level.project.phases'),
      'levels' => config('assessment.o_level.project.levels'),
      'stages' => config('assessment.o_level.project.stages'),
      'supervisors' => $this->projects->supervisors($schoolId),
      'canEdit' => Auth::user()->can('enter marks'),
    ]);
  }

  /** Create or update one learner's project. */
  public function save(Request $request, int $student): RedirectResponse
  {
    $schoolId = (int) Auth::user()->school_id;
    $learner = Student::withoutGlobalScopes()->with('class')->where('school_id', $schoolId)->findOrFail($student);
    $cohort = ProjectService::cohortYear((int) ($learner->class?->level ?? 0), $this->projects->currentYear($schoolId));
    abort_unless($cohort, 422, 'Projects are for S3 and S4 learners.');

    $phaseKeys = array_keys(config('assessment.o_level.project.phases'));
    $levelKeys = array_keys(config('assessment.o_level.project.levels'));

    $data = $request->validate([
      'theme' => 'nullable|string|max:255',
      'title' => 'nullable|string|max:255',
      'group_name' => 'nullable|string|max:120',
      'supervisor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $schoolId)],
      'stage' => ['required', Rule::in(array_keys(config('assessment.o_level.project.stages')))],
      'phase_scores' => 'nullable|array',
      'phase_scores.*' => ['nullable', 'integer', Rule::in($levelKeys)],
      'notes' => 'nullable|string|max:2000',
    ]);

    $scores = array_filter(
      array_intersect_key($data['phase_scores'] ?? [], array_flip($phaseKeys)),
      fn($v) => $v !== null && $v !== ''
    );
    $scores = array_map('intval', $scores);
    $achievement = LearnerProject::achievementFrom($scores);

    $project = LearnerProject::withoutGlobalScopes()->firstOrNew([
      'school_id' => $schoolId,
      'student_id' => $learner->id,
      'cohort_year' => $cohort,
    ]);

    $project->fill([
      'class_id' => $project->class_id ?? $learner->class_id,
      'theme' => $data['theme'] ?? null,
      'title' => $data['title'] ?? null,
      'group_name' => $data['group_name'] ?? null,
      'supervisor_id' => $data['supervisor_id'] ?? null,
      // A fully scored project is assessed; otherwise keep the stage chosen.
      'stage' => $achievement !== null ? 'assessed' : ($data['stage'] === 'assessed' ? 'report' : $data['stage']),
      'phase_scores' => $scores ?: null,
      'achievement' => $achievement,
      'notes' => $data['notes'] ?? null,
      'assessed_at' => $achievement !== null ? ($project->assessed_at ?? now()) : null,
      'updated_by' => Auth::id(),
    ])->save();

    $name = trim($learner->first_name . ' ' . $learner->surname);
    return back()->with('status', "Saved {$name}'s project.");
  }

  /** Set the cohort's UNEB theme for every learner in a class. */
  public function setTheme(Request $request, int $class): RedirectResponse
  {
    $schoolId = (int) Auth::user()->school_id;
    $data = $request->validate(['theme' => 'required|string|max:255']);

    $klass = $this->projects->classes($schoolId)->firstWhere('id', $class);
    abort_unless($klass, 404);
    $year = $this->projects->currentYear($schoolId);
    $cohort = ProjectService::cohortYear((int) $klass->level, $year);

    $n = 0;
    foreach ($this->projects->roster($schoolId, $klass, $year) as $row) {
      $project = $row['project'] ?? new LearnerProject([
        'school_id' => $schoolId,
        'student_id' => $row['student']->id,
        'cohort_year' => $cohort,
        'class_id' => $klass->id,
        'stage' => 'not_started',
      ]);
      $project->theme = trim($data['theme']);
      $project->updated_by = Auth::id();
      $project->save();
      $n++;
    }

    return back()->with('status', "Theme set for {$n} " . str('learner')->plural($n) . '.');
  }
}
