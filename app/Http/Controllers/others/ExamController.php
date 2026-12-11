<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Exam;
use App\Models\GradingScale;
use App\Models\School;
use App\Models\Subject;
use App\Models\Term;
use App\Services\exams\AssessmentRules;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ExamController extends Controller
{
  /**
   * Display exams index page
   */
  public function index(Request $request)
  {
    $schoolId = Auth::user()->school_id;
    $school = School::find($schoolId);

    // Get school's applicable education levels
    $schoolType = $school->type ?? '';
    $schoolEducationLevels = Subject::getEducationLevelsForSchoolType($schoolType);

    if (empty($schoolEducationLevels)) {
      $schoolEducationLevels = ['nursery', 'primary', 'o_level', 'a_level'];
    }

    // Get filter parameters
    $academicYear = $request->get('academic_year');
    $termId = $request->get('term_id');
    $type = $request->get('type');
    $status = $request->get('status');
    // The section switch remembers its choice.
    if ($request->has('education_level')) {
      session(['exams.section' => in_array($request->get('education_level'), $schoolEducationLevels, true) ? $request->get('education_level') : null]);
    }
    $educationLevel = session('exams.section');
    if ($educationLevel && !in_array($educationLevel, $schoolEducationLevels, true)) {
      $educationLevel = null;
    }

    // Build query
    $query = Exam::with(['term', 'classes', 'subjects', 'gradingScale'])
      ->where('school_id', $schoolId);

    if ($academicYear) {
      $query->forAcademicYear($academicYear);
    }

    if ($termId) {
      $query->forTerm($termId);
    }

    if ($type) {
      $query->ofType($type);
    }

    if ($status) {
      $query->withStatus($status);
    }

    if ($educationLevel) {
      $query->forEducationLevel($educationLevel);
    }

    $allExams = $query->ordered()->get();

    // One page holds a few terms; newest term first, exams without a term last.
    $termKeys = $allExams->groupBy(fn($e) => $e->term_id ?: 0)
      ->sortByDesc(fn($list, $key) => $key ? (string) ($list->first()->term?->start_date ?? '0000') : '')
      ->keys()->values();
    $perPage = 4;
    $currentTermId = Term::where('school_id', $schoolId)->where('is_current', true)->value('id');
    // Without an explicit page, start on the page holding the current term.
    $page = max(1, (int) $request->get('page', $currentTermId && $termKeys->search($currentTermId) !== false ? intdiv($termKeys->search($currentTermId), $perPage) + 1 : 1));
    $termPages = new \Illuminate\Pagination\LengthAwarePaginator(
      $termKeys->forPage($page, $perPage)->values(),
      $termKeys->count(),
      $perPage,
      $page,
      ['path' => $request->url(), 'query' => $request->except('page')]
    );
    $pageKeys = $termPages->getCollection()->all();
    $exams = $allExams->filter(fn($e) => in_array($e->term_id ?: 0, $pageKeys, true))->values();

    // Auto-update exam statuses based on current dates
    foreach ($exams as $exam) {
      $exam->updateStatusFromDates();
    }

    // Marks entered so far for each exam listed (same counting as the results board),
    // and whether it still takes marks.
    $boards = app(\App\Services\exams\ResultsBoard::class);
    $entry = app(\App\Services\exams\MarkEntryWindow::class);
    $progress = [];
    $windows = [];
    foreach ($exams as $exam) {
      $b = $boards->board($exam);
      $progress[$exam->id] = ['entered' => $b['entered'], 'expected' => $b['expected']];
      $windows[$exam->id] = $entry->state($exam);
    }

    // Get statistics
    $stats = [
      'total' => Exam::where('school_id', $schoolId)->count(),
      'upcoming' => Exam::where('school_id', $schoolId)->upcoming()->count(),
      'ongoing' => Exam::where('school_id', $schoolId)->ongoing()->count(),
      'completed' => Exam::where('school_id', $schoolId)->whereIn('status', ['completed', 'results_released'])->count(),
    ];

    // Get all terms for filter dropdown
    $terms = Term::where('school_id', $schoolId)
      ->orderBy('academic_year', 'desc')
      ->orderBy('id', 'desc')
      ->get();

    // Get ONLY current term for the create/edit modal
    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', true)
      ->first();

    $academicYears = Term::where('school_id', $schoolId)
      ->select('academic_year')
      ->distinct()
      ->orderBy('academic_year', 'desc')
      ->pluck('academic_year');

    // Get classes with education level mapping
    // Get classes with education level computed
    $classes = Classes::where('school_id', $schoolId)
      ->orderBy('level')
      ->orderBy('name')
      ->get();

    // Get subjects (already have education_level column)
    $subjects = Subject::where('school_id', $schoolId)
      ->where('is_active', true)
      ->ordered()
      ->get();

    // Get grading scales (already have education_level column)
    $gradingScales = GradingScale::where('school_id', $schoolId)
      ->where('is_active', true)
      ->orderBy('education_level')
      ->orderBy('is_default', 'desc')
      ->get();

    // Filter education levels for this school
    $educationLevelLabels = [];
    foreach ($schoolEducationLevels as $level) {
      $educationLevelLabels[$level] = Subject::EDUCATION_LEVELS[$level] ?? $level;
    }

    // Get all exam types with their applicable education levels
    $allExamTypes = AssessmentRules::forForm();

    // Filter exam types for this school (for display)
    $examTypes = AssessmentRules::forSchool($schoolEducationLevels);
    $examStatuses = Exam::STATUSES;

    // School info for display
    $schoolInfo = [
      'type' => $schoolType,
      'type_label' => ucwords(str_replace('-', ' & ', $schoolType)),
      'levels' => $schoolEducationLevels,
      'level_labels' => $educationLevelLabels,
    ];

    // Helper function reference for mapping
    $getEducationLevel = fn($level) => $this->getEducationLevelForClassLevel($level);

    // Prepare JSON data for JavaScript filtering
    $filterData = [
      'educationLevels' => $schoolEducationLevels,
      'examTypes' => $allExamTypes,
      'classes' => $classes->map(fn($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'level' => $c->level,
        'level_name' => $c->level_name,
        'education_level' => $getEducationLevel($c->level),
      ]),
      'subjects' => $subjects->map(fn($s) => [
        'id' => $s->id,
        'name' => $s->name,
        'code' => $s->code,
        'education_level' => $s->education_level,
      ]),
      'gradingScales' => $gradingScales->map(fn($g) => [
        'id' => $g->id,
        'name' => $g->name,
        'education_level' => $g->education_level,
        'is_default' => $g->is_default,
      ]),
    ];

    $termExams = Exam::where('school_id', $schoolId)->where('education_level', 'o_level')
      ->where('type', 'term_assessment')->whereNotNull('term_id')->pluck('id', 'term_id');

    // Sections the school has classes in, for the switch and the term setup.
    $sections = collect(\App\Services\exams\TermAssessmentSetup::ORDER)
      ->filter(fn($l) => in_array($l, $schoolEducationLevels, true))
      ->filter(fn($l) => Classes::where('school_id', $schoolId)->whereIn('level', Classes::EDUCATION_LEVELS[$l] ?? [])->exists())
      ->values()->all();
    $examWeights = collect(\App\Services\exams\ExamWeights::all($school))->only($sections)->all();

    return view('content.exams.index', compact(
      'sections',
      'examWeights',
      'exams',
      'termKeys',
      'termPages',
      'windows',
      'termExams',
      'progress',
      'stats',
      'terms',
      'currentTerm',
      'academicYears',
      'classes',
      'subjects',
      'gradingScales',
      'educationLevelLabels',
      'examTypes',
      'examStatuses',
      'schoolEducationLevels',
      'schoolInfo',
      'filterData',
      'academicYear',
      'termId',
      'type',
      'status',
      'educationLevel'
    ));
  }

  /**
   * Get exams for a specific term (API)
   */
  public function forTerm(Request $request): JsonResponse
  {
    $termId = $request->get('term_id');
    $schoolId = Auth::user()->school_id;

    $exams = Exam::with(['classes', 'subjects'])
      ->where('school_id', $schoolId)
      ->where('is_active', true)
      ->forTerm($termId)
      ->ordered()
      ->get();

    return response()->json([
      'success' => true,
      'exams' => $exams
    ]);
  }

  /**
   * Map class level to education level
   */
  private function getEducationLevelForClassLevel(int $level): string
  {
    return AssessmentRules::levelForClassLevel($level) ?? 'primary';
  }

  /**
   * Check the exam type against the level's assessment rules and each chosen
   * class (e.g. no beginning-of-term exams for S1–S4, project work only in
   * S3–S4). Returns a message when something doesn't fit.
   */
  private function typeRuleProblem(array $validated, int $schoolId, ?int $examId = null): ?string
  {
    $type = $validated['type'];
    $level = $validated['education_level'];
    $label = AssessmentRules::label($type);

    if ($level === 'all' && !AssessmentRules::typesForLevel('all')) {
      return 'Levels assess differently (O-level uses competence-based assessment), so set up each level\'s exam separately.';
    }

    if (!AssessmentRules::allows($level, $type)) {
      $levelLabel = Subject::EDUCATION_LEVELS[$level] ?? $level;
      return "{$label} isn't used for {$levelLabel}. Pick one of: "
        . implode(', ', array_map([AssessmentRules::class, 'label'], AssessmentRules::typesForLevel($level))) . '.';
    }

    $classes = Classes::where('school_id', $schoolId)
      ->whereIn('id', $validated['class_ids'] ?? [])
      ->get(['id', 'name', 'level']);

    $misfits = $classes->filter(fn($c) => !AssessmentRules::allowsForClass((int) $c->level, $type));
    if ($misfits->isNotEmpty()) {
      return "{$label} doesn't apply to " . $misfits->pluck('name')->implode(', ') . '.';
    }

    // O-level has one end-of-term exam per term; extra assessments are activities.
    if ($level === 'o_level' && $type === 'term_assessment' && $this->termExamFor($schoolId, $validated['term_id'] ?? null, $examId)) {
      return 'This term already has its end-of-term exam. Add another activity of integration instead.';
    }

    // Beginning, Mid-term, End of term and mocks: one of each per class per term.
    if (!empty($validated['term_id']) && in_array($type, AssessmentRules::oncePerTerm(), true) && $classes->isNotEmpty()) {
      $taken = DB::table('exam_class')
        ->join('exams', 'exams.id', '=', 'exam_class.exam_id')
        ->where('exams.school_id', $schoolId)
        ->where('exams.term_id', $validated['term_id'])
        ->where('exams.type', $type)
        ->when($examId, fn($q) => $q->where('exams.id', '!=', $examId))
        ->whereIn('exam_class.class_id', $classes->pluck('id'))
        ->pluck('exam_class.class_id')->unique();
      if ($taken->isNotEmpty()) {
        $names = Classes::where('school_id', $schoolId)->whereIn('id', $taken->all())->get()->map(fn($c) => $c->display_name ?: $c->name)->implode(', ');
        return "{$label} is already set for {$names} this term. Each class sits one {$label} per term; use Continuous Assessment or Other for extra sittings.";
      }
    }

    return null;
  }

  /** Dates outside the term, or a term that no longer takes marks. */
  private function termProblem(array $validated, int $schoolId): ?string
  {
    $term = !empty($validated['term_id']) ? Term::where('school_id', $schoolId)->find($validated['term_id']) : null;
    if (!$term) {
      return null;
    }
    $label = trim($term->type . ' ' . $term->academic_year);
    if (app(\App\Services\exams\MarkEntryWindow::class)->termClosed($term)) {
      return $label . ' is closed: the next term has started, so it can\'t get new exams or changes.';
    }
    $start = $term->start_date ? Carbon::parse($term->start_date)->startOfDay() : null;
    $end = $term->end_date ? Carbon::parse($term->end_date)->endOfDay() : null;
    $from = Carbon::parse($validated['start_date']);
    $to = Carbon::parse($validated['end_date']);
    if (($start && $from->lt($start)) || ($end && $to->gt($end))) {
      return 'The dates must fall inside ' . $label . ' (' . ($start?->format('j M Y') ?? '…') . ' – ' . ($end?->format('j M Y') ?? '…') . ').';
    }
    return null;
  }

  /** Reopen a closed exam's mark entry for a few days (admins). */
  public function reopenEntry(Request $request, Exam $exam): JsonResponse
  {
    $validated = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
    $window = app(\App\Services\exams\MarkEntryWindow::class);
    $state = $window->state($exam->load('term'));
    if ($state['code'] !== 'closed' && $state['code'] !== 'reopened') {
      return response()->json(['success' => false, 'message' => $state['open'] ? 'Mark entry for ' . $exam->name . ' is already open.' : $state['message']], 422);
    }
    $until = now()->addDays(\App\Services\exams\MarkEntryWindow::REOPEN_DAYS);
    $exam->update(['reopened_until' => $until, 'reopened_by' => Auth::id(), 'reopen_reason' => $validated['reason']]);
    Log::info('Exam mark entry reopened', ['exam_id' => $exam->id, 'by' => Auth::id(), 'until' => $until->toDateTimeString(), 'reason' => $validated['reason']]);
    return response()->json(['success' => true, 'message' => $exam->name . ' is open for marks until ' . $until->format('j M Y, H:i') . '.']);
  }

  /** Close a reopened exam again before its time runs out. */
  public function closeEntry(Exam $exam): JsonResponse
  {
    $exam->update(['reopened_until' => null]);
    return response()->json(['success' => true, 'message' => 'Mark entry for ' . $exam->name . ' is closed again.']);
  }

  /** The O-level end-of-term exam already set for a term, if any. */
  private function termExamFor(int $schoolId, $termId, ?int $exceptId = null): ?Exam
  {
    if (!$termId) {
      return null;
    }
    return Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('term_id', $termId)
      ->where('education_level', 'o_level')
      ->where('type', 'term_assessment')
      ->when($exceptId, fn($q) => $q->whereKeyNot($exceptId))
      ->first();
  }

  /** What "Set up this term" would add to a term (JSON). */
  public function termSetupPlan(Request $request, \App\Services\exams\TermAssessmentSetup $setup): JsonResponse
  {
    $term = Term::where('school_id', Auth::user()->school_id)->findOrFail((int) $request->get('term_id'));
    return response()->json(['success' => true, 'plan' => $setup->plan((int) $term->school_id, $term)]);
  }

  /** Create the term's standard exams that are missing, for every section (or the picked ones). */
  public function setupTerm(Request $request, \App\Services\exams\TermAssessmentSetup $setup): JsonResponse
  {
    $term = Term::where('school_id', Auth::user()->school_id)->findOrFail((int) $request->input('term_id'));
    if (app(\App\Services\exams\MarkEntryWindow::class)->termClosed($term)) {
      return response()->json(['success' => false, 'message' => trim($term->type . ' ' . $term->academic_year) . ' is closed: the next term has started.'], 422);
    }
    $keys = $request->has('items') ? array_values(array_filter((array) $request->input('items'), 'is_string')) : null;
    try {
      $created = $setup->apply((int) $term->school_id, $term, $keys);
    } catch (Exception $e) {
      Log::error('Term assessment setup failed: ' . $e->getMessage());
      return response()->json(['success' => false, 'message' => 'The exams could not be created.'], 500);
    }
    $label = trim($term->type . ' ' . $term->academic_year);
    $said = collect($created)->map(fn($names, $section) => $section . ': ' . implode(', ', $names))->implode('; ');
    return response()->json([
      'success' => true,
      'created' => $created,
      'message' => $created ? 'Added to ' . $label . ' — ' . $said . '.' : $label . ' already has these exams.',
    ]);
  }

  /** Save how a section's exams make the term mark. */
  public function saveWeights(Request $request): JsonResponse
  {
    $school = School::findOrFail(Auth::user()->school_id);
    $level = (string) $request->input('level');
    $problem = \App\Services\exams\ExamWeights::save($school, $level, (array) $request->input('weights', []));
    if ($problem) {
      return response()->json(['success' => false, 'message' => $problem], 422);
    }
    $label = Subject::EDUCATION_LEVELS[$level] ?? $level;
    Log::info('Exam weights saved', ['school_id' => $school->id, 'level' => $level, 'by' => Auth::id()]);
    return response()->json([
      'success' => true,
      'message' => $label . ' term mark: ' . \App\Services\exams\ExamWeights::describe(\App\Services\exams\ExamWeights::for($school->fresh(), $level)) . '.',
    ]);
  }

  /**
   * Get a single exam with all relations
   */
  public function show(Exam $exam): JsonResponse
  {
    $exam->load(['term', 'classes', 'subjects', 'gradingScale']);
    $exam->append('type_label');

    return response()->json([
      'success' => true,
      'exam' => $exam,
      'statistics' => $exam->getStatistics()
    ]);
  }

  /**
   * Store a new exam
   */
  public function store(Request $request): JsonResponse
  {
    $schoolId = Auth::user()->school_id;

    $validated = $request->validate([
      'name' => ['nullable', 'string', 'max:255'],
      'type' => ['required', Rule::in(array_keys(Exam::TYPES))],
      'education_level' => ['required', Rule::in(['nursery', 'primary', 'o_level', 'a_level', 'all'])],
      'term_id' => ['nullable', 'exists:terms,id'],
      'grading_scale_id' => ['nullable', 'exists:grading_scales,id'],
      'academic_year' => ['required', 'string', 'max:9'],
      'start_date' => ['required', 'date_format:Y-m-d'],
      'end_date' => ['required', 'date_format:Y-m-d'],
      'max_score' => ['nullable', 'numeric', 'min:1', 'max:1000'],
      'pass_score' => ['nullable', 'numeric', 'min:0'],
      'weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
      'description' => ['nullable', 'string', 'max:1000'],
      'instructions' => ['nullable', 'string', 'max:2000'],
      'class_ids' => ['nullable', 'array'],
      'class_ids.*' => ['exists:classes,id'],
      'subject_ids' => ['nullable', 'array'],
      'subject_ids.*' => ['exists:subjects,id'],
    ]);

    // Additional date validation after both dates are confirmed valid
    $startDate = Carbon::parse($validated['start_date']);
    $endDate = Carbon::parse($validated['end_date']);

    if ($endDate->lt($startDate)) {
      return response()->json([
        'success' => false,
        'message' => 'End date must be after or equal to start date'
      ], 422);
    }

    if ($problem = $this->typeRuleProblem($validated, (int) $schoolId)) {
      return response()->json(['success' => false, 'message' => $problem], 422);
    }

    if ($problem = $this->termProblem($validated, (int) $schoolId)) {
      return response()->json(['success' => false, 'message' => $problem], 422);
    }

    $validated = AssessmentRules::applyFormat($validated, (int) $schoolId);
    if (blank($validated['name'] ?? null)) {
      return response()->json(['success' => false, 'message' => 'Give the exam a name.'], 422);
    }

    try {
      DB::beginTransaction();

      // Generate code
      $code = Exam::generateCode($validated['type'], $validated['academic_year'], $schoolId);

      // Determine initial status (reuse $startDate from above)
      $status = $startDate->gt(now()) ? 'scheduled' : 'draft';

      $exam = Exam::create([
        'school_id' => $schoolId,
        'term_id' => $validated['term_id'] ?? null,
        'grading_scale_id' => $validated['grading_scale_id'] ?? null,
        'name' => $validated['name'],
        'code' => $code,
        'type' => $validated['type'],
        'education_level' => $validated['education_level'],
        'academic_year' => $validated['academic_year'],
        'start_date' => $validated['start_date'],
        'end_date' => $validated['end_date'],
        'status' => $status,
        'max_score' => $validated['max_score'] ?? 100,
        'pass_score' => $validated['pass_score'] ?? 40,
        'weight' => $validated['weight'] ?? 100,
        'description' => $validated['description'] ?? null,
        'instructions' => $validated['instructions'] ?? null,
        'is_active' => true,
      ]);

      // Attach classes
      if (!empty($validated['class_ids'])) {
        $exam->classes()->attach($validated['class_ids']);
      }

      // Attach subjects
      if (!empty($validated['subject_ids'])) {
        foreach ($validated['subject_ids'] as $index => $subjectId) {
          $exam->subjects()->attach($subjectId, ['sort_order' => $index]);
        }
      }

      DB::commit();

      return response()->json([
        'success' => true,
        'message' => 'Exam created successfully',
        'exam' => $exam->load(['term', 'classes', 'subjects'])
      ]);

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Exam creation failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to create exam: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Update exam status
   */
  public function updateStatus(Request $request, Exam $exam): JsonResponse
  {
    $validated = $request->validate([
      'status' => ['required', Rule::in(array_keys(Exam::STATUSES))],
    ]);

    $availableTransitions = $exam->getAvailableStatusTransitions();

    if (!in_array($validated['status'], $availableTransitions)) {
      return response()->json([
        'success' => false,
        'message' => "Cannot change status from '{$exam->status_label}' to '{$validated['status']}'"
      ], 422);
    }

    try {
      $exam->update(['status' => $validated['status']]);

      return response()->json([
        'success' => true,
        'message' => "Exam status updated to {$exam->status_label}",
        'status' => $exam->status,
        'status_label' => $exam->status_label,
        'status_color' => $exam->status_color
      ]);

    } catch (Exception $e) {
      Log::error('Exam status update failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to update status'
      ], 500);
    }
  }

  /**
   * Update an exam
   */
  public function update(Request $request, Exam $exam): JsonResponse
  {
    $validated = $request->validate([
      'name' => ['nullable', 'string', 'max:255'],
      'type' => ['required', Rule::in(array_keys(Exam::TYPES))],
      'education_level' => ['required', Rule::in(['nursery', 'primary', 'o_level', 'a_level', 'all'])],
      'term_id' => ['nullable', 'exists:terms,id'],
      'grading_scale_id' => ['nullable', 'exists:grading_scales,id'],
      'academic_year' => ['required', 'string', 'max:9'],
      'start_date' => ['required', 'date_format:Y-m-d'],
      'end_date' => ['required', 'date_format:Y-m-d'],
      'max_score' => ['nullable', 'numeric', 'min:1', 'max:1000'],
      'pass_score' => ['nullable', 'numeric', 'min:0'],
      'weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
      'description' => ['nullable', 'string', 'max:1000'],
      'instructions' => ['nullable', 'string', 'max:2000'],
      'class_ids' => ['nullable', 'array'],
      'class_ids.*' => ['exists:classes,id'],
      'subject_ids' => ['nullable', 'array'],
      'subject_ids.*' => ['exists:subjects,id'],
    ]);

    // Additional date validation after both dates are confirmed valid
    $startDate = Carbon::parse($validated['start_date']);
    $endDate = Carbon::parse($validated['end_date']);

    if ($endDate->lt($startDate)) {
      return response()->json([
        'success' => false,
        'message' => 'End date must be after or equal to start date'
      ], 422);
    }

    if ($problem = $this->typeRuleProblem($validated, (int) $exam->school_id, (int) $exam->id)) {
      return response()->json(['success' => false, 'message' => $problem], 422);
    }

    $window = app(\App\Services\exams\MarkEntryWindow::class);
    if ($window->state($exam->load('term'))['code'] === 'closed') {
      return response()->json(['success' => false, 'message' => 'Its term is closed, so ' . $exam->name . ' can\'t be changed. Reopen it first.'], 423);
    }
    if ($problem = $this->termProblem($validated, (int) $exam->school_id)) {
      // A reopened exam keeps its closed term; only the dates still have to fit.
      if (!str_contains($problem, 'is closed')) {
        return response()->json(['success' => false, 'message' => $problem], 422);
      }
    }
    // Classes or subjects that already have marks can't be taken off.
    $marked = \App\Models\Result::withoutGlobalScopes()->where('exam_id', $exam->id)->whereNotNull('score');
    $lostClasses = (clone $marked)->whereNotIn('class_id', $validated['class_ids'] ?? [])->distinct()->pluck('class_id');
    $lostSubjects = (clone $marked)->whereNotIn('subject_id', $validated['subject_ids'] ?? [])->distinct()->pluck('subject_id');
    if ($lostClasses->isNotEmpty() || $lostSubjects->isNotEmpty()) {
      $names = Classes::whereIn('id', $lostClasses)->get()->toBase()->map(fn($c) => $c->display_name ?: $c->name)
        ->merge(Subject::whereIn('id', $lostSubjects)->pluck('name')->all());
      return response()->json(['success' => false, 'message' => 'These already have marks in ' . $exam->name . ', so they can\'t be removed: ' . $names->implode(', ') . '.'], 422);
    }

    $validated = AssessmentRules::applyFormat($validated, (int) $exam->school_id, (int) $exam->id);
    if (blank($validated['name'] ?? null)) {
      return response()->json(['success' => false, 'message' => 'Give the exam a name.'], 422);
    }
    // Marks already entered were typed against the old maximum.
    $newMax = (float) ($validated['max_score'] ?? 100);
    if (abs($newMax - (float) $exam->max_score) > 0.001 && \App\Models\Result::withoutGlobalScopes()->where('exam_id', $exam->id)->exists()) {
      return response()->json([
        'success' => false,
        'message' => 'This exam already has marks out of ' . rtrim(rtrim(number_format((float) $exam->max_score, 2), '0'), '.')
          . '. Its maximum (and whether it is an activity, scored out of 3) can\'t change now. Create a new exam instead.',
      ], 422);
    }

    try {
      DB::beginTransaction();

      $exam->update([
        'term_id' => $validated['term_id'] ?? null,
        'grading_scale_id' => $validated['grading_scale_id'] ?? null,
        'name' => $validated['name'],
        'type' => $validated['type'],
        'education_level' => $validated['education_level'],
        'academic_year' => $validated['academic_year'],
        'start_date' => $validated['start_date'],
        'end_date' => $validated['end_date'],
        'max_score' => $validated['max_score'] ?? 100,
        'pass_score' => $validated['pass_score'] ?? 40,
        'weight' => $validated['weight'] ?? 100,
        'description' => $validated['description'] ?? null,
        'instructions' => $validated['instructions'] ?? null,
      ]);

      // Sync classes
      $exam->classes()->sync($validated['class_ids'] ?? []);

      // Sync subjects
      if (!empty($validated['subject_ids'])) {
        $subjectData = [];
        foreach ($validated['subject_ids'] as $index => $subjectId) {
          $subjectData[$subjectId] = ['sort_order' => $index];
        }
        $exam->subjects()->sync($subjectData);
      } else {
        $exam->subjects()->detach();
      }

      DB::commit();

      return response()->json([
        'success' => true,
        'message' => 'Exam updated successfully',
        'exam' => $exam->fresh()->load(['term', 'classes', 'subjects'])
      ]);

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Exam update failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to update exam: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Publish exam results
   */
  public function publishResults(Exam $exam): JsonResponse
  {
    if (!in_array($exam->status, ['completed', 'results_released'])) {
      return response()->json([
        'success' => false,
        'message' => 'Exam must be completed before publishing results'
      ], 422);
    }

    try {
      $exam->publishResults(Auth::id());

      return response()->json([
        'success' => true,
        'message' => 'Results published successfully'
      ]);

    } catch (Exception $e) {
      Log::error('Publish results failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to publish results'
      ], 500);
    }
  }

  /**
   * Unpublish exam results
   */
  public function unpublishResults(Exam $exam): JsonResponse
  {
    try {
      $exam->unpublishResults();

      return response()->json([
        'success' => true,
        'message' => 'Results unpublished'
      ]);

    } catch (Exception $e) {
      Log::error('Unpublish results failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to unpublish results'
      ], 500);
    }
  }

  /**
   * Delete an exam
   */
  public function destroy(Exam $exam): JsonResponse
  {
    if (\App\Models\Result::withoutGlobalScopes()->where('exam_id', $exam->id)->exists()) {
      return response()->json(['success' => false, 'message' => $exam->name . ' has marks, so it can\'t be deleted.'], 422);
    }
    if (!$exam->canBeDeleted()) {
      return response()->json([
        'success' => false,
        'message' => 'Cannot delete an exam that has started or has results'
      ], 422);
    }

    try {
      $exam->delete();

      return response()->json([
        'success' => true,
        'message' => 'Exam deleted successfully'
      ]);

    } catch (Exception $e) {
      Log::error('Exam deletion failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to delete exam'
      ], 500);
    }
  }

  /**
   * Duplicate an exam
   */
  public function duplicate(Exam $exam): JsonResponse
  {
    if (app(\App\Services\exams\MarkEntryWindow::class)->termClosed($exam->term)) {
      return response()->json(['success' => false, 'message' => 'Its term is closed, so it can\'t get a copy.'], 422);
    }
    try {
      DB::beginTransaction();

      $newExam = $exam->replicate();
      $newExam->name = $exam->name . ' (Copy)';
      // A copy of an exam type the level no longer uses becomes its replacement.
      if (!AssessmentRules::allows($exam->education_level, $exam->type)) {
        $newExam->type = AssessmentRules::REPLACED[$exam->education_level][$exam->type] ?? $exam->type;
      }
      if ($exam->education_level === 'o_level' && $newExam->type === 'term_assessment') {
        DB::rollBack();
        return response()->json(['success' => false, 'message' => 'A term has one end-of-term exam. Add an activity of integration instead.'], 422);
      }
      if ($exam->term_id && in_array($newExam->type, AssessmentRules::oncePerTerm(), true)) {
        DB::rollBack();
        $label = AssessmentRules::label($newExam->type);
        return response()->json(['success' => false, 'message' => "Each class sits one {$label} per term, so it can't be copied. Use New exam with Continuous Assessment or Other for an extra sitting."], 422);
      }
      if (AssessmentRules::isActivity($exam->education_level, $newExam->type)) {
        $newExam->name = AssessmentRules::nextActivityName((int) $exam->school_id, $exam->term_id);
      }
      $newExam->code = Exam::generateCode($newExam->type, $exam->academic_year, $exam->school_id);
      $newExam->status = 'draft';
      $newExam->is_published = false;
      $newExam->published_at = null;
      $newExam->published_by = null;
      $newExam->save();

      // Copy class and subject assignments
      $newExam->classes()->attach($exam->classes->pluck('id'));

      foreach ($exam->subjects as $subject) {
        $newExam->subjects()->attach($subject->id, [
          'exam_date' => $subject->pivot->exam_date,
          'start_time' => $subject->pivot->start_time,
          'end_time' => $subject->pivot->end_time,
          'duration_minutes' => $subject->pivot->duration_minutes,
          'max_score' => $subject->pivot->max_score,
          'venue' => $subject->pivot->venue,
          'notes' => $subject->pivot->notes,
          'sort_order' => $subject->pivot->sort_order,
        ]);
      }

      DB::commit();

      return response()->json([
        'success' => true,
        'message' => 'Exam duplicated successfully',
        'exam' => $newExam->load(['term', 'classes', 'subjects'])
      ]);

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Exam duplication failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to duplicate exam'
      ], 500);
    }
  }

  /**
   * Update exam timetable (subject schedules)
   */
  public function updateTimetable(Request $request, Exam $exam): JsonResponse
  {
    $validated = $request->validate([
      'subjects' => ['required', 'array'],
      'subjects.*.subject_id' => ['required', 'exists:subjects,id'],
      'subjects.*.exam_date' => ['nullable', 'date'],
      'subjects.*.start_time' => ['nullable', 'date_format:H:i'],
      'subjects.*.end_time' => ['nullable', 'date_format:H:i'],
      'subjects.*.duration_minutes' => ['nullable', 'integer', 'min:1'],
      'subjects.*.venue' => ['nullable', 'string', 'max:100'],
      'subjects.*.notes' => ['nullable', 'string', 'max:500'],
    ]);

    try {
      DB::beginTransaction();

      foreach ($validated['subjects'] as $index => $subjectData) {
        $exam->subjects()->updateExistingPivot($subjectData['subject_id'], [
          'exam_date' => $subjectData['exam_date'] ?? null,
          'start_time' => $subjectData['start_time'] ?? null,
          'end_time' => $subjectData['end_time'] ?? null,
          'duration_minutes' => $subjectData['duration_minutes'] ?? null,
          'venue' => $subjectData['venue'] ?? null,
          'notes' => $subjectData['notes'] ?? null,
          'sort_order' => $index,
        ]);
      }

      DB::commit();

      return response()->json([
        'success' => true,
        'message' => 'Timetable updated successfully',
        'exam' => $exam->fresh()->load('subjects')
      ]);

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('Timetable update failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Failed to update timetable'
      ], 500);
    }
  }
}
