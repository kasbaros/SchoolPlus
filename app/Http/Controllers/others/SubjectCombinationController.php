<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\ElectiveRule;
use App\Models\SchoolSubjectSetting;
use App\Models\Scopes\SchoolScope;
use App\Models\Subject;
use App\Models\SubjectCombination;
use App\Models\SubsidiaryRule;
use App\Services\subjects\CombinationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A-level combinations, the subsidiary rules that pick each one's second
 * subsidiary, O-level elective counts and the school's subject settings.
 */
class SubjectCombinationController extends Controller
{
  public function __construct(protected CombinationService $service)
  {
  }

  protected function schoolId(): int
  {
    return (int) Auth::user()->school_id;
  }

  protected function canManage(): bool
  {
    $user = Auth::user();
    if (($user->role ?? null) === 'admin') {
      return true;
    }
    try {
      return $user->hasPermissionTo('manage subject combinations');
    } catch (\Throwable $e) {
      return false;
    }
  }

  protected function authorizeManage(): void
  {
    abort_unless($this->canManage(), 403, 'You do not have permission to manage subject combinations.');
  }

  public function index()
  {
    $schoolId = $this->schoolId();
    $this->service->ensureDefaults($schoolId);

    $combinations = SubjectCombination::forSchool($schoolId)
      ->with(['subjects', 'classes', 'rule'])
      ->withCount('students')
      ->orderBy('sort_order')->orderBy('code')
      ->get();

    $principals = Subject::withoutGlobalScope(SchoolScope::class)
      ->where('school_id', $schoolId)
      ->where('is_principal', true)
      ->where('is_active', true)
      ->orderBy('name')
      ->get(['id', 'name', 'code', 'color']);

    $streams = Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('level', [15, 16])
      ->orderBy('level')->orderBy('name')
      ->get();

    $rules = SubsidiaryRule::forSchool($schoolId)->orderBy('sort_order')->get();
    $ruleNumbers = $rules->values()->mapWithKeys(fn($r, $i) => [$r->id => $i + 1]);

    return view('content.subjects.combinations', [
      'combinations' => $combinations,
      'groups' => [
        'science' => $combinations->where('is_science', true)->values(),
        'arts' => $combinations->where('is_science', false)->values(),
      ],
      'stats' => [
        'total' => $combinations->count(),
        'science' => $combinations->where('is_science', true)->count(),
        'arts' => $combinations->where('is_science', false)->count(),
        'overridden' => $combinations->where('subsidiary_overridden', true)->count(),
        'students' => $combinations->sum('students_count'),
      ],
      'principals' => $principals,
      'streams' => $streams,
      'settings' => SchoolSubjectSetting::forSchool($schoolId),
      'rules' => $rules,
      'ruleNumbers' => $ruleNumbers,
      'electiveRules' => ElectiveRule::forSchool($schoolId)->orderBy('level')->get(),
      'preview' => $this->service->previewConfig($schoolId),
      'canManage' => $this->canManage(),
    ]);
  }

  public function store(Request $request)
  {
    return $this->persist($request);
  }

  public function update(Request $request, int $combination)
  {
    return $this->persist($request, $this->find($combination));
  }

  protected function persist(Request $request, ?SubjectCombination $combination = null)
  {
    $this->authorizeManage();

    $data = $request->validate([
      'principal_ids' => ['required', 'array'],
      'principal_ids.*' => ['nullable', 'integer'],
      'code' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9\/-]*$/'],
      'name' => ['nullable', 'string', 'max:120'],
      'capacity' => ['nullable', 'integer', 'min:1', 'max:2000'],
      'fee_per_term' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
      'description' => ['nullable', 'string', 'max:255'],
      'override' => ['nullable', 'in:sub_ict,sub_math,choice'],
      'override_reason' => ['nullable', 'string', 'max:255'],
      'class_ids' => ['nullable', 'array'],
      'class_ids.*' => ['integer'],
    ], [
      'code.regex' => 'Use letters and numbers only for the code.',
    ]);

    $data['principal_ids'] = array_values(array_unique(array_filter(array_map('intval', $data['principal_ids']))));
    $data['is_active'] = $combination?->is_active ?? true;
    if (SchoolSubjectSetting::forSchool($this->schoolId())->per_stream_offerings) {
      $data['class_ids'] = $data['class_ids'] ?? [];
    } else {
      unset($data['class_ids']);
    }

    try {
      $saved = $this->service->save($this->schoolId(), $data, Auth::user(), $combination);
    } catch (ValidationException $e) {
      return back()->withErrors($e->errors())->withInput()
        ->with('open_dialog', $combination ? 'edit-' . $combination->id : 'new');
    }

    return redirect()->route('subjects.combinations.index', ['highlight' => $saved->id])
      ->with('success', ($combination ? 'Saved changes to ' : 'Added ') . $saved->code . '.');
  }

  public function destroy(int $combination)
  {
    $this->authorizeManage();
    $model = $this->find($combination);
    $model->loadCount('students');

    if ($model->students_count > 0) {
      return back()->with('error', "{$model->code} has {$model->students_count} students. Move them to another combination or switch it off instead.");
    }

    $model->delete();

    return back()->with('success', "Deleted {$model->code}. Its code stays reserved.");
  }

  public function toggle(int $combination)
  {
    $this->authorizeManage();
    $model = $this->find($combination);
    $model->update(['is_active' => !$model->is_active]);

    return back()->with('success', $model->code . ($model->is_active ? ' is open for new students again.' : ' is closed to new students.'));
  }

  public function updateSettings(Request $request)
  {
    $this->authorizeManage();
    $settings = SchoolSubjectSetting::forSchool($this->schoolId());
    $settings->update([
      'subject_fees_enabled' => $request->boolean('subject_fees_enabled'),
      'per_stream_offerings' => $request->boolean('per_stream_offerings'),
    ]);

    return redirect()->route('subjects.combinations.index', ['tab' => 'settings'])->with('success', 'Settings saved.');
  }

  public function updateRules(Request $request)
  {
    $this->authorizeManage();
    $schoolId = $this->schoolId();

    $data = $request->validate([
      'rules' => ['required', 'array'],
      'rules.*.result' => ['required', 'in:sub_ict,sub_math,choice'],
      'rules.*.order' => ['required', 'integer', 'min:1', 'max:20'],
      'rules.*.active' => ['nullable', 'boolean'],
    ]);

    $changed = DB::transaction(function () use ($data, $schoolId) {
      $rules = SubsidiaryRule::forSchool($schoolId)->get()->keyBy('id');
      foreach ($data['rules'] as $id => $row) {
        if ($rule = $rules->get((int) $id)) {
          $rule->update([
            'result' => $row['result'],
            'sort_order' => (int) $row['order'],
            'is_active' => (bool) ($row['active'] ?? false),
          ]);
        }
      }

      return $this->service->reapplyRules($schoolId);
    });

    activity('subjects')->causedBy(Auth::user())
      ->withProperties(['rules' => $data['rules'], 'combinations_changed' => $changed])
      ->log('Updated the subsidiary rules');

    $message = 'Rules saved. ' . ($changed === 0
      ? 'No combination changed.'
      : $changed . ' ' . str('combination')->plural($changed) . ' picked up a new subsidiary.');

    return redirect()->route('subjects.combinations.index', ['tab' => 'rules'])->with('success', $message);
  }

  public function resetRules()
  {
    $this->authorizeManage();
    $schoolId = $this->schoolId();

    $changed = DB::transaction(function () use ($schoolId) {
      SubsidiaryRule::forSchool($schoolId)->delete();
      $this->service->ensureDefaults($schoolId);

      return $this->service->reapplyRules($schoolId);
    });

    activity('subjects')->causedBy(Auth::user())->log('Reset the subsidiary rules to the UNEB default');

    return redirect()->route('subjects.combinations.index', ['tab' => 'rules'])
      ->with('success', 'Rules reset to the UNEB default. ' . ($changed ? "{$changed} " . str('combination')->plural($changed) . ' changed.' : 'No combination changed.'));
  }

  public function updateElectiveRules(Request $request)
  {
    $this->authorizeManage();
    $schoolId = $this->schoolId();

    $data = $request->validate([
      'levels' => ['required', 'array'],
      'levels.*.min' => ['required', 'integer', 'min:0', 'max:10'],
      'levels.*.max' => ['required', 'integer', 'min:0', 'max:10'],
      'levels.*.exception' => ['nullable', 'integer', 'min:0', 'max:10'],
    ]);

    $errors = [];
    foreach ($data['levels'] as $level => $row) {
      $name = Subject::CLASS_LEVELS[(int) $level]['name'] ?? "Level {$level}";
      if ($row['max'] < $row['min']) {
        $errors["levels.{$level}.max"] = "{$name}: the most can't be less than the fewest.";
      }
      if ($row['exception'] !== null && $row['exception'] < $row['max']) {
        $errors["levels.{$level}.exception"] = "{$name}: the exception limit can't be below the normal most.";
      }
    }
    if ($errors) {
      return redirect()->route('subjects.combinations.index', ['tab' => 'electives'])->withErrors($errors)->withInput();
    }

    foreach ($data['levels'] as $level => $row) {
      ElectiveRule::forSchool($schoolId)->updateOrCreate(
        ['school_id' => $schoolId, 'level' => (int) $level],
        ['min_electives' => $row['min'], 'max_electives' => $row['max'], 'max_with_exception' => $row['exception']]
      );
    }

    return redirect()->route('subjects.combinations.index', ['tab' => 'electives'])->with('success', 'Elective rules saved.');
  }

  protected function find(int $id): SubjectCombination
  {
    return SubjectCombination::forSchool($this->schoolId())->findOrFail($id);
  }
}
