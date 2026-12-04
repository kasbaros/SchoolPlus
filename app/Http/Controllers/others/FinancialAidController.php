<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\FeeComponent;
use App\Models\FeesStructure;
use App\Models\FinancialAidDisbursement;
use App\Models\FinancialAidProgram;
use App\Models\FinancialAidSponsor;
use App\Models\Student;
use App\Models\StudentFinancialAid;
use App\Models\Term;
use App\Models\Classes;
use App\Services\Financial\AidEligibilityService;
use App\Services\Financial\FinancialAidService;
use App\Services\promotions\PromotionService;
use RuntimeException;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class FinancialAidController extends Controller
{
  public function __construct(
    protected FinancialAidService $financialAidService
  )
  {
  }

  // =========================================================================
  // FINANCIAL AID PROGRAMS
  // =========================================================================

  /**
   * Display list of financial aid programs
   */
  public function programsIndex(): View
  {
    $schoolId = auth()->user()->school_id;

    $programs = FinancialAidProgram::where('school_id', $schoolId)
      ->with('sponsor:id,name')
      ->withCount([
        'awards',
        'activeAwards',
        'awards as slot_awards_count' => fn ($q) => $q->whereIn('status', FinancialAidProgram::SLOT_STATUSES),
      ])
      ->orderBy('type')
      ->orderBy('name')
      ->get();

    $summary = $this->financialAidService->getSchoolAidSummary($schoolId);

    $terms = Term::where('school_id', $schoolId)
      ->orderByDesc('academic_year')
      ->orderByDesc('id')
      ->get(['id', 'type', 'academic_year']);

    $eligibility = app(AidEligibilityService::class);

    // JSON for the edit modal: no extra request needed to fill the form.
    $programsEdit = $programs->mapWithKeys(fn (FinancialAidProgram $p) => [$p->id => [
      'id' => $p->id,
      'name' => $p->name,
      'code' => $p->code,
      'description' => $p->description,
      'type' => $p->type,
      'source_type' => $p->source_type,
      'sponsor_id' => $p->sponsor_id,
      'sponsor_name' => $p->sponsor_name,
      'coverage_type' => $p->coverage_type,
      'coverage_value' => $p->coverage_value !== null ? (float) $p->coverage_value : null,
      'covered_components' => $p->covered_components ?? [],
      'max_recipients' => $p->max_recipients,
      'budget_amount' => $p->budget_amount !== null ? (float) $p->budget_amount : null,
      'academic_year' => $p->academic_year,
      'applicable_terms' => $p->applicable_terms ?? [],
      'auto_apply' => (bool) $p->auto_apply,
      'requires_approval' => (bool) $p->requires_approval,
      'renewable' => (bool) $p->renewable,
      'auto_renew' => (bool) $p->auto_renew,
      'renewal_criteria' => $p->renewal_criteria ?? [],
      'eligibility_criteria' => $eligibility->criteria($p),
      'is_active' => (bool) $p->is_active,
      'awards_count' => $p->awards_count,
      'locked' => $p->hasDisbursements(),
      'update_url' => route('financial-aid.programs.update', $p->id),
      'delete_url' => route('financial-aid.programs.destroy', $p->id),
    ]]);

    return view('content.financial-aid.programs.index', [
      'programs' => $programs,
      'programsEdit' => $programsEdit,
      'summary' => $summary,
      'typeOptions' => FinancialAidProgram::getTypeOptions(),
      'sourceTypeOptions' => FinancialAidProgram::getSourceTypeOptions(),
      'coverageTypeOptions' => FinancialAidProgram::getCoverageTypeOptions(),
      'componentOptions' => FeeComponent::TYPES,
      'sponsors' => FinancialAidSponsor::where('school_id', $schoolId)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'total_committed']),
      'terms' => $terms,
      'academicYears' => $terms->pluck('academic_year')->filter()->unique()->values(),
      'termLabels' => $terms->mapWithKeys(fn ($t) => [$t->id => $this->financialAidService->termLabel($t)]),
      'feeEstimateBase' => $this->averageTermFee($schoolId),
      'levelOptions' => $this->levelOptions($schoolId),
      'eligibilitySummaries' => $programs->mapWithKeys(fn ($p) => [$p->id => $eligibility->summary($p)]),
      'sectionOptions' => AidEligibilityService::SECTIONS,
      'genderOptions' => AidEligibilityService::GENDERS,
    ]);
  }

  /** Class levels this school runs, as level => name. */
  private function levelOptions(int $schoolId): array
  {
    $names = app(PromotionService::class)->levelNames();

    return Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereNull('deleted_at')
      ->where('active', true)
      ->whereNotNull('level')
      ->distinct()
      ->orderBy('level')
      ->pluck('level')
      ->mapWithKeys(fn ($l) => [(int) $l => $names[(int) $l] ?? ('Level ' . $l)])
      ->all();
  }

  /** Current students who meet a programme's rules and hold no award yet. */
  public function programsQualifying(int $id): JsonResponse
  {
    $program = FinancialAidProgram::where('school_id', auth()->user()->school_id)->findOrFail($id);
    $eligibility = app(AidEligibilityService::class);

    $students = $eligibility->qualifyingQuery($program)
      ->with('class')
      ->orderBy('classes.level')
      ->orderBy('students.surname')
      ->orderBy('students.first_name')
      ->limit(1000)
      ->get();

    $committed = $program->committedRecipientsCount();
    $remainingBudget = $program->remaining_budget;

    return response()->json([
      'program' => $program->name,
      'active' => (bool) $program->is_active,
      'rules' => $eligibility->summary($program),
      'slots' => $program->max_recipients ? max(0, $program->max_recipients - $committed) : null,
      'budget_left' => $remainingBudget !== null ? (float) $remainingBudget : null,
      'truncated' => $students->count() >= 1000,
      'students' => $students->map(fn (Student $s) => [
        'id' => $s->id,
        'name' => trim("{$s->surname} {$s->first_name}"),
        'code' => $s->student_code,
        'class' => $s->class?->display_name ?? $s->class?->name ?? '',
        'balance' => (float) ($s->fees_balance ?? 0),
      ])->values(),
    ]);
  }

  /** Award a programme to many ticked students; each is checked on its own. */
  public function programsBulkAward(Request $request, int $id): RedirectResponse
  {
    $program = FinancialAidProgram::where('school_id', auth()->user()->school_id)->findOrFail($id);

    $data = $request->validate([
      'student_ids' => ['required', 'array', 'min:1', 'max:1000'],
      'student_ids.*' => ['integer'],
    ], [
      'student_ids.required' => 'Tick at least one student.',
    ]);

    $students = Student::where('school_id', $program->school_id)
      ->whereIn('id', array_unique($data['student_ids']))
      ->with('class')
      ->get();

    $awarded = 0;
    $skipped = [];
    $stopped = null;

    foreach ($students as $student) {
      try {
        $this->financialAidService->awardFromProgram($program->fresh(), $student, auth()->user());
        $awarded++;
      } catch (RuntimeException $e) {
        $msg = $e->getMessage();
        // Cap, budget or programme state: nobody after this one can get it either.
        // (those messages are about the programme and start "Program '").
        if (str_starts_with($msg, "Program '")) {
          $stopped = $msg;
          break;
        }
        $skipped[] = $msg;
      } catch (Throwable $e) {
        Log::error('Bulk aid award failed for a student', ['program' => $program->id, 'student' => $student->id, 'error' => $e->getMessage()]);
        $skipped[] = trim((string) $student->full_name) . ' could not be awarded because of an error.';
      }
    }

    $notReached = $stopped ? $students->count() - $awarded - count($skipped) : 0;
    $verb = $program->requires_approval ? 'awarded (waiting for approval)' : 'awarded';
    $msg = $awarded === 1 ? "1 student {$verb}." : "{$awarded} students {$verb}.";

    $warn = [];
    if ($stopped) {
      $warn[] = 'Stopped early: ' . $stopped . ' ' . $notReached . ' ticked ' . ($notReached === 1 ? 'student was' : 'students were') . ' not awarded.';
    }
    if ($skipped) {
      $warn[] = count($skipped) . ' skipped: ' . implode(' ', array_slice($skipped, 0, 5))
        . (count($skipped) > 5 ? ' And ' . (count($skipped) - 5) . ' more.' : '');
    }

    return redirect()->route('financial-aid.programs.index')
      ->with($awarded ? 'success' : 'error', $awarded ? $msg : 'Nobody was awarded.')
      ->with('warning', $warn ? implode(' ', $warn) : null);
  }

  /**
   * Store a new financial aid program
   */
  public function programsStore(Request $request): RedirectResponse
  {
    $validated = $this->validateProgram($request);

    try {
      $program = FinancialAidProgram::create([
        'school_id' => auth()->user()->school_id,
        ...$validated,
        'is_active' => true,
        'created_by' => auth()->id(),
      ]);

      return redirect()->route('financial-aid.programs.index')
        ->with('success', 'Program "' . $program->name . '" created.')
        ->with('warning', $this->sponsorBudgetWarning($program));
    } catch (Throwable $e) {
      Log::error('Failed to create financial aid program', ['error' => $e->getMessage()]);
      return redirect()->back()
        ->with('error', 'The program could not be saved. Please check the details and try again.')
        ->withInput();
    }
  }

  /**
   * Get program details for editing
   */
  public function programsEdit(int $id): JsonResponse
  {
    $program = FinancialAidProgram::findOrFail($id);

    return response()->json([
      'program' => $program,
      'stats' => $program->getUtilizationStats(),
      'locked' => $program->hasDisbursements(),
    ]);
  }

  /**
   * Update a financial aid program. Coverage changes only affect awards made
   * after the edit, because each award keeps its own copy of the terms.
   */
  public function programsUpdate(Request $request, int $id): RedirectResponse
  {
    $program = FinancialAidProgram::findOrFail($id);

    $validated = $this->validateProgram($request, $program);

    try {
      $program->update($validated);

      return redirect()->route('financial-aid.programs.index')
        ->with('success', 'Program "' . $program->name . '" updated. Existing awards keep their current terms.')
        ->with('warning', $this->sponsorBudgetWarning($program->fresh()));
    } catch (Throwable $e) {
      Log::error('Failed to update financial aid program', ['id' => $id, 'error' => $e->getMessage()]);
      return redirect()->back()
        ->with('error', 'The program could not be updated. Please check the details and try again.')
        ->withInput();
    }
  }

  /**
   * Delete a financial aid program. Only allowed while it has no awards at
   * all; otherwise deactivate it so award history keeps its program link.
   */
  public function programsDestroy(int $id): RedirectResponse
  {
    $program = FinancialAidProgram::findOrFail($id);

    $awards = $program->awards()->count();
    if ($awards > 0) {
      return redirect()->back()
        ->with('error', "\"{$program->name}\" has {$awards} award(s), so it can't be deleted. Deactivate it instead to stop new awards.");
    }

    try {
      $name = $program->name;
      $program->delete();

      return redirect()->route('financial-aid.programs.index')
        ->with('success', "Program \"{$name}\" deleted.");
    } catch (Throwable $e) {
      Log::error('Failed to delete financial aid program', ['id' => $id, 'error' => $e->getMessage()]);
      return redirect()->back()
        ->with('error', 'The program could not be deleted. Please try again.');
    }
  }

  /**
   * Shared create/update validation for programs, plus the business rules
   * that a field-by-field validator can't express.
   */
  private function validateProgram(Request $request, ?FinancialAidProgram $program = null): array
  {
    $schoolId = auth()->user()->school_id;

    // Checkboxes: unticked boxes send nothing, so read them as booleans.
    $bools = ['auto_apply', 'requires_approval', 'renewable', 'auto_renew', 'is_active'];
    $merge = [];
    foreach ($bools as $b) {
      $merge[$b] = $request->boolean($b);
    }
    $merge['code'] = $request->filled('code') ? strtoupper(trim((string) $request->input('code'))) : null;
    $merge['name'] = trim((string) $request->input('name'));
    $request->merge($merge);

    $coverage = $request->input('coverage_type');
    $coverageRules = match ($coverage) {
      'percentage' => ['required', 'numeric', 'gt:0', 'max:100'],
      'fixed_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
      default => ['nullable'],
    };

    $rules = [
      'name' => ['required', 'string', 'max:255',
        Rule::unique('financial_aid_programs', 'name')->where('school_id', $schoolId)->ignore($program?->id)],
      'code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Z0-9._-]+$/',
        Rule::unique('financial_aid_programs', 'code')->where('school_id', $schoolId)->ignore($program?->id)],
      'description' => 'nullable|string|max:2000',
      'type' => ['required', Rule::in(array_keys(FinancialAidProgram::TYPES))],
      'source_type' => ['required', Rule::in(array_keys(FinancialAidProgram::SOURCE_TYPES))],
      'sponsor_id' => ['nullable', 'integer',
        Rule::exists('financial_aid_sponsors', 'id')->where('school_id', $schoolId)],
      'sponsor_name' => 'nullable|string|max:255',
      'coverage_type' => ['required', Rule::in(array_keys(FinancialAidProgram::COVERAGE_TYPES))],
      'coverage_value' => $coverageRules,
      'covered_components' => [$coverage === 'specific_components' ? 'required' : 'nullable', 'array'],
      'covered_components.*' => [Rule::in(array_keys(FeeComponent::TYPES))],
      'max_recipients' => 'nullable|integer|min:1|max:100000',
      'budget_amount' => 'nullable|numeric|gt:0|max:9999999999999',
      'term_scope' => 'nullable|in:ongoing,year,terms',
      'academic_year' => 'nullable|string|max:9',
      'applicable_terms' => 'nullable|array',
      'applicable_terms.*' => ['integer', Rule::exists('terms', 'id')->where('school_id', $schoolId)],
      'renewal_criteria.min_average' => 'nullable|numeric|min:0|max:100',
      'renewal_criteria.min_attendance' => 'nullable|numeric|min:0|max:100',
      'eligibility_criteria' => 'nullable|array',
      'eligibility_criteria.levels' => 'nullable|array',
      'eligibility_criteria.levels.*' => 'integer|min:1|max:20',
      'eligibility_criteria.gender' => 'nullable|in:M,F',
      'eligibility_criteria.sections' => 'nullable|array',
      'eligibility_criteria.sections.*' => ['string', Rule::in(array_keys(AidEligibilityService::SECTIONS))],
      'eligibility_criteria.min_balance' => 'nullable|numeric|min:0|max:9999999999',
      'auto_apply' => 'boolean',
      'requires_approval' => 'boolean',
      'renewable' => 'boolean',
      'auto_renew' => 'boolean',
      'is_active' => 'boolean',
    ];

    $messages = [
      'name.unique' => 'Another program already uses this name.',
      'code.unique' => 'Another program already uses this code.',
      'code.regex' => 'Use letters, numbers, dots, dashes or underscores only in the code.',
      'coverage_value.required' => $coverage === 'percentage' ? 'Enter the percentage this program covers.' : 'Enter the amount this program covers each term.',
      'coverage_value.gt' => 'Coverage must be more than 0.',
      'coverage_value.max' => $coverage === 'percentage' ? 'A percentage can be at most 100.' : 'That amount is too large.',
      'covered_components.required' => 'Pick at least one fee component to cover.',
      'covered_components.*.in' => 'One of the chosen fee components is not recognised.',
      'sponsor_id.exists' => 'Choose a sponsor from this school\'s list.',
      'budget_amount.gt' => 'Budget must be more than 0, or leave it empty for no limit.',
      'applicable_terms.*.exists' => 'One of the chosen terms is not recognised.',
      'eligibility_criteria.levels.*' => 'One of the chosen classes is not recognised.',
      'eligibility_criteria.gender.in' => 'Choose boys, girls or anyone.',
      'eligibility_criteria.sections.*.in' => 'Choose day, boarding or both.',
      'eligibility_criteria.min_balance.numeric' => 'Enter the minimum balance as a number, or leave it empty.',
      'eligibility_criteria.min_balance.min' => 'The minimum balance can\'t be negative.',
    ];

    $validator = Validator::make($request->all(), $rules, $messages);

    $validator->after(function ($v) use ($request, $program, $schoolId) {
      $type = $request->input('type');
      $source = $request->input('source_type');

      if (in_array($type, ['discount', 'waiver'], true) && $source !== 'school') {
        $v->errors()->add('source_type', 'Discounts and waivers are given by the school, so the source must be "School".');
      }
      if ($type === 'sponsorship' && !$request->filled('sponsor_id') && !$request->filled('sponsor_name')) {
        $v->errors()->add('sponsor_id', 'A sponsorship needs a sponsor. Pick one from the list or type the sponsor\'s name.');
      }
      if ($request->boolean('auto_renew') && !$request->boolean('renewable')) {
        $v->errors()->add('auto_renew', 'Auto-renew only works for renewable programs. Tick "Renewable" first.');
      }

      $scope = $request->input('term_scope', 'ongoing');
      if ($scope === 'terms' && empty($request->input('applicable_terms'))) {
        $v->errors()->add('applicable_terms', 'Pick at least one term, or choose "Ongoing".');
      }
      if ($scope === 'year') {
        $year = (string) $request->input('academic_year');
        $known = Term::where('school_id', $schoolId)->where('academic_year', $year)->exists();
        if ($year === '' || !$known) {
          $v->errors()->add('academic_year', 'Pick an academic year that has terms set up.');
        }
      }

      // Once money has gone out, the program's identity is fixed.
      if ($program && $program->hasDisbursements()) {
        if ($type !== $program->type) {
          $v->errors()->add('type', 'The type can\'t change after aid has been disbursed under this program.');
        }
        $newSponsor = $request->filled('sponsor_id') ? (int) $request->input('sponsor_id') : null;
        if ($newSponsor !== ($program->sponsor_id ? (int) $program->sponsor_id : null) || $source !== $program->source_type) {
          $v->errors()->add('sponsor_id', 'The sponsor and source can\'t change after aid has been disbursed under this program.');
        }
      }

      if ($program && $request->filled('max_recipients')
        && (int) $request->input('max_recipients') < $program->committedRecipientsCount()) {
        $v->errors()->add('max_recipients', 'This program already has ' . $program->committedRecipientsCount() . ' pending, approved or active awards. The limit can\'t be lower than that.');
      }
    });

    $data = $validator->validate();

    // Normalise what we store.
    $coverage = $data['coverage_type'];
    $data['coverage_value'] = in_array($coverage, ['percentage', 'fixed_amount'], true) ? (float) $data['coverage_value'] : null;
    $data['covered_components'] = $coverage === 'specific_components' ? array_values(array_unique($data['covered_components'] ?? [])) : null;

    $scope = $data['term_scope'] ?? 'ongoing';
    $data['academic_year'] = $scope === 'year' ? $data['academic_year'] : null;
    $data['applicable_terms'] = $scope === 'terms' ? array_values(array_map('intval', $data['applicable_terms'])) : null;
    unset($data['term_scope']);

    if ($data['renewable']) {
      $criteria = array_filter([
        'min_average' => $request->input('renewal_criteria.min_average'),
        'min_attendance' => $request->input('renewal_criteria.min_attendance'),
      ], fn ($x) => $x !== null && $x !== '');
      $data['renewal_criteria'] = $criteria ? array_map('floatval', $criteria) : null;
    } else {
      $data['renewal_criteria'] = null;
      $data['auto_renew'] = false;
    }
    unset($data['renewal_criteria.min_average'], $data['renewal_criteria.min_attendance']);

    // Who can get it: store only the rules that narrow the field, or null for "anyone".
    $rules = app(AidEligibilityService::class)->criteria(new FinancialAidProgram([
      'eligibility_criteria' => (array) $request->input('eligibility_criteria', []),
    ]));
    foreach (array_keys($data) as $k) {
      if (str_starts_with($k, 'eligibility_criteria.')) {
        unset($data[$k]);
      }
    }
    $data['eligibility_criteria'] = $rules ?: null;

    // A picked sponsor wins; keep its name as a fallback label.
    if (!empty($data['sponsor_id'])) {
      $data['sponsor_name'] = FinancialAidSponsor::whereKey($data['sponsor_id'])->value('name') ?? ($data['sponsor_name'] ?? null);
    } else {
      $data['sponsor_id'] = null;
    }
    // School-funded programs carry no sponsor unless they are sponsorships
    // (the form hides the sponsor fields in that case).
    if (($data['source_type'] ?? 'school') === 'school' && ($data['type'] ?? null) !== 'sponsorship'
      && !($program && $program->hasDisbursements())) {
      $data['sponsor_id'] = null;
      $data['sponsor_name'] = null;
    }

    if (!$program) {
      unset($data['is_active']);
    }

    return $data;
  }

  /** Warn (not block) when a program's budget is more than its sponsor has committed. */
  private function sponsorBudgetWarning(FinancialAidProgram $program): ?string
  {
    if (!$program->sponsor_id || !$program->budget_amount) {
      return null;
    }
    $sponsor = FinancialAidSponsor::find($program->sponsor_id);
    if (!$sponsor || (float) $sponsor->total_committed <= 0) {
      return null;
    }
    if ((float) $program->budget_amount > (float) $sponsor->total_committed) {
      return 'Heads up: the budget (UGX ' . number_format((float) $program->budget_amount) . ') is more than '
        . $sponsor->name . ' has committed (UGX ' . number_format((float) $sponsor->total_committed) . ').';
    }
    return null;
  }

  /** Average total fee per fee structure, used for the "≈ UGX X per student per term" hint. */
  private function averageTermFee(int $schoolId): ?float
  {
    try {
      $latestTerm = FeesStructure::where('school_id', $schoolId)->where('amount', '>', 0)->max('term_id');
      $avg = FeesStructure::where('school_id', $schoolId)->where('amount', '>', 0)
        ->when($latestTerm, fn ($q) => $q->where('term_id', $latestTerm))
        ->avg('amount');
      return $avg ? round((float) $avg) : null;
    } catch (Throwable $e) {
      return null;
    }
  }

  // =========================================================================
  // STUDENT FINANCIAL AID AWARDS
  // =========================================================================

  /**
   * Display list of student financial aid awards
   */
  public function awardsIndex(Request $request): View
  {
    $schoolId = auth()->user()->school_id;

    $query = StudentFinancialAid::where('school_id', $schoolId)
      ->with(['student', 'program', 'approver'])
      ->orderBy('created_at', 'desc');

    // Filters
    if ($request->filled('status')) {
      $query->where('status', $request->status);
    }

    if ($request->filled('type')) {
      $query->where('type', $request->type);
    }

    if ($request->filled('program_id')) {
      $query->where('financial_aid_program_id', $request->program_id);
    }

    if ($request->filled('search')) {
      $search = $request->search;
      $query->whereHas('student', function ($q) use ($search) {
        $q->where('first_name', 'like', "%{$search}%")
          ->orWhere('surname', 'like', "%{$search}%")
          ->orWhere('student_code', 'like', "%{$search}%");
      });
    }

    $awards = $query->paginate(20);

    $programs = FinancialAidProgram::where('school_id', $schoolId)
      ->where('is_active', true)
      ->orderBy('name')
      ->get();

    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', true)
      ->first();

    $summary = $this->financialAidService->getSchoolAidSummary($schoolId, $currentTerm);

    return view('content.financial-aid.awards.index', [
      'awards' => $awards,
      'programs' => $programs,
      'summary' => $summary,
      'currentTerm' => $currentTerm,
      'statusOptions' => StudentFinancialAid::getStatusOptions(),
      'typeOptions' => FinancialAidProgram::getTypeOptions(),
    ]);
  }

  /**
   * Show form to create a new award
   */
  public function awardsCreate(Request $request): View
  {
    $schoolId = auth()->user()->school_id;

    $programs = FinancialAidProgram::where('school_id', $schoolId)
      ->where('is_active', true)
      ->orderBy('name')
      ->get();

    $student = null;
    if ($request->filled('student_id')) {
      $student = Student::where('school_id', $schoolId)
        ->find($request->student_id);
    }

    return view('content.financial-aid.awards.create', [
      'programs' => $programs,
      'student' => $student,
      'typeOptions' => FinancialAidProgram::getTypeOptions(),
      'coverageTypeOptions' => FinancialAidProgram::getCoverageTypeOptions(),
    ]);
  }

  /**
   * Store a new student financial aid award
   */
//  public function awardsStore(Request $request): RedirectResponse
//  {
//    log::info('We are here to store awards');
//
//    // Still good to clean empty → null
//    $request->merge([
//      'effective_date' => $request->input('effective_date') ?: null,
//      'expiry_date' => $request->input('expiry_date') ?: null,
//    ]);
//
//    // Validate everything EXCEPT the dates
//    $validated = $request->validate([
//      'student_id' => 'required|exists:students,id',
//      'financial_aid_program_id' => 'nullable|exists:financial_aid_programs,id',
//      'name' => 'required_without:financial_aid_program_id|string|max:255',
//      'type' => 'required_without:financial_aid_program_id|in:scholarship,bursary,discount,waiver,sponsorship',
//      'coverage_type' => 'required_without:financial_aid_program_id|in:percentage,fixed_amount,full,specific_components',
//      'coverage_value' => 'nullable|numeric|min:0',
//      'covered_components' => 'nullable|array',
//      'awarded_amount' => 'nullable|numeric|min:0',
//      'auto_apply' => 'boolean',
//      'notes' => 'nullable|string',
//    ]);
//
//    log::info('This is what is received inside validated', $validated);
//
//    // Manually add the dates (no validation on them)
//    $validated['effective_date'] = $request->input('effective_date');
//    $validated['expiry_date'] = $request->input('expiry_date');
//
//    try {
//      $student = Student::findOrFail($validated['student_id']);
//
//      log::info('Student found', ['student' => $student]);
//
//      if (!empty($validated['financial_aid_program_id'])) {
//        $program = FinancialAidProgram::findOrFail($validated['financial_aid_program_id']);
//        $award = $this->financialAidService->awardFromProgram(
//          $program,
//          $student,
//          auth()->user(),
//          array_filter([
//            'coverage_value' => $validated['coverage_value'] ?? null,
//            'awarded_amount' => $validated['awarded_amount'] ?? null,
//            'auto_apply' => $validated['auto_apply'] ?? false,
//            'effective_date' => $validated['effective_date'] ?? null,
//            'expiry_date' => $validated['expiry_date'] ?? null,
//            'notes' => $validated['notes'] ?? null,
//          ])
//        );
//      } else {
//        $award = $this->financialAidService->createCustomAward(
//          $student,
//          auth()->user(),
//          $validated
//        );
//      }
//
//      return redirect()->route('financial-aid.awards.show', $award->id)
//        ->with('success', 'Financial aid award created successfully.');
//    } catch (Exception $e) {
//      Log::error('Failed to create financial aid award', ['error' => $e->getMessage()]);
//      return redirect()->back()
//        ->with('error', 'Failed to create award: ' . $e->getMessage())
//        ->withInput();
//    }
//  }

  public function awardsStore(Request $request): RedirectResponse
  {
    $fromProgram = $request->input('award_source', 'program') !== 'custom';

    $request->merge([
      'effective_date' => $request->input('effective_date') ?: null,
      'expiry_date' => $request->input('expiry_date') ?: null,
      'auto_apply' => $request->boolean('auto_apply'),
      'coverage_value' => $request->input('coverage_value') === '' ? null : $request->input('coverage_value'),
      'awarded_amount' => $request->input('awarded_amount') === '' ? null : $request->input('awarded_amount'),
    ]);
    if (!$fromProgram) {
      // A program picked before switching to "Custom" must not win.
      $request->merge(['financial_aid_program_id' => null]);
    }

    $validated = $request->validate([
      'student_id' => 'required|exists:students,id',
      'financial_aid_program_id' => ($fromProgram ? 'required' : 'nullable') . '|exists:financial_aid_programs,id',
      'name' => ($fromProgram ? 'nullable' : 'required') . '|string|max:255',
      'type' => ($fromProgram ? 'nullable' : 'required') . '|in:scholarship,bursary,discount,waiver,sponsorship',
      'coverage_type' => ($fromProgram ? 'nullable' : 'required') . '|in:percentage,fixed_amount,full,specific_components',
      'coverage_value' => 'nullable|numeric|min:0',
      'covered_components' => 'nullable|array',
      'awarded_amount' => 'nullable|numeric|min:0',
      // date_format avoids building a DateTime from a bad string, which
      // crashes under Xdebug 3.2 (DateMalformedStringException::$xdebug_message).
      'effective_date' => 'nullable|date_format:Y-m-d',
      'expiry_date' => 'nullable|date_format:Y-m-d',
      'auto_apply' => 'boolean',
      'apply_now' => 'nullable|boolean',
      'notes' => 'nullable|string',
    ], [
      'financial_aid_program_id.required' => 'Choose a program, or switch to Custom Award.',
      'effective_date.date_format' => 'Enter the effective date as a valid date.',
      'expiry_date.date_format' => 'Enter the expiry date as a valid date.',
    ]);

    // Y-m-d strings compare correctly as plain strings.
    if (!empty($validated['effective_date']) && !empty($validated['expiry_date'])
      && $validated['expiry_date'] < $validated['effective_date']) {
      throw ValidationException::withMessages([
        'expiry_date' => 'Expiry date must be on or after the effective date.',
      ]);
    }

    try {
      $student = Student::findOrFail($validated['student_id']);

      if ($fromProgram) {
        $program = FinancialAidProgram::findOrFail($validated['financial_aid_program_id']);
        $award = $this->financialAidService->awardFromProgram(
          $program,
          $student,
          auth()->user(),
          array_filter([
            'coverage_value' => $validated['coverage_value'] ?? null,
            'awarded_amount' => $validated['awarded_amount'] ?? null,
            'auto_apply' => $validated['auto_apply'],
            'effective_date' => $validated['effective_date'],
            'expiry_date' => $validated['expiry_date'],
            'notes' => $validated['notes'] ?? null,
          ], fn($v) => $v !== null)
        );
      } else {
        $award = $this->financialAidService->createCustomAward($student, auth()->user(), $validated);
      }

      $message = 'Financial aid award created.';
      if ($request->boolean('apply_now')) {
        $message .= ' ' . $this->applyNowMessage($award->fresh());
      }

      return redirect()->route('financial-aid.awards.show', $award->id)
        ->with('success', $message);
    } catch (Throwable $e) {
      Log::error('Failed to create financial aid award', ['error' => $e->getMessage()]);
      return redirect()->back()
        ->with('error', 'Failed to create award: ' . $e->getMessage())
        ->withInput();
    }
  }

  /**
   * Show a specific award
   */
  public function awardsShow(int $id): View
  {
    $award = StudentFinancialAid::with([
      'student',
      'program',
      'approver',
      'creator',
      'disbursements' => fn($q) => $q->with(['term', 'disburser'])->orderBy('disbursement_date', 'desc'),
    ])->findOrFail($id);

    $currentTerm = Term::where('school_id', auth()->user()->school_id)
      ->where('is_current', true)
      ->first();

    return view('content.financial-aid.awards.show', [
      'award' => $award,
      'currentTerm' => $currentTerm,
      'termPreview' => $this->financialAidService->currentTermPreview($award),
    ]);
  }

  /**
   * Approve a pending award
   */
  public function awardsApprove(Request $request, int $id): RedirectResponse
  {
    $award = StudentFinancialAid::findOrFail($id);

    $validated = $request->validate([
      'approval_notes' => 'nullable|string',
      'activate_immediately' => 'boolean',
    ]);

    try {
      $this->financialAidService->approveAward(
        $award,
        auth()->user(),
        $validated['approval_notes'] ?? null,
        $validated['activate_immediately'] ?? false
      );

      $message = 'Financial aid award approved.';
      if ($request->boolean('apply_now')) {
        $message .= ' ' . $this->applyNowMessage($award->fresh());
      }

      return redirect()->back()->with('success', $message);
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to approve award: ' . $e->getMessage());
    }
  }

  /**
   * Activate an approved award
   */
  public function awardsActivate(Request $request, int $id): RedirectResponse
  {
    $award = StudentFinancialAid::findOrFail($id);

    try {
      // Re-activating a suspended award must not give the student a second live award.
      if ($award->status === 'suspended' && $award->student) {
        app(AidEligibilityService::class)->assertNotStacked($award->student, $award->id);
      }
      $award->activate();

      $message = 'Financial aid award activated.';
      if ($request->boolean('apply_now')) {
        $message .= ' ' . $this->applyNowMessage($award->fresh());
      }

      return redirect()->back()->with('success', $message);
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to activate award: ' . $e->getMessage());
    }
  }

  /**
   * Suspend an active award
   */
  public function awardsSuspend(Request $request, int $id): RedirectResponse
  {
    $award = StudentFinancialAid::findOrFail($id);

    $validated = $request->validate([
      'reason' => 'nullable|string',
    ]);

    try {
      $this->financialAidService->suspendAward($award, $validated['reason'] ?? null);

      return redirect()->back()
        ->with('success', 'Financial aid award suspended.');
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to suspend award: ' . $e->getMessage());
    }
  }

  /**
   * Revoke an award
   */
  public function awardsRevoke(Request $request, int $id): RedirectResponse
  {
    $award = StudentFinancialAid::findOrFail($id);

    $validated = $request->validate([
      'reason' => 'required|string',
    ]);

    try {
      $this->financialAidService->revokeAward($award, $validated['reason']);

      return redirect()->back()
        ->with('success', 'Financial aid award revoked.');
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to revoke award: ' . $e->getMessage());
    }
  }

  // =========================================================================
  // DISBURSEMENTS
  // =========================================================================

  /**
   * Apply an award to the current term (fees already charged, not yet applied)
   * and describe the outcome in plain language.
   */
  private function applyNowMessage(StudentFinancialAid $award): string
  {
    $preview = $this->financialAidService->currentTermPreview($award);
    if ($preview['state'] !== 'ready') {
      return $preview['message'];
    }
    try {
      $this->financialAidService->applyToCurrentTerm($award, auth()->user());
      return 'UGX ' . number_format($preview['amount']) . ' was taken off ' . FinancialAidService::termLabel($preview['term']) . ' fees.';
    } catch (Throwable $e) {
      Log::error('Apply-now failed', ['award_id' => $award->id, 'error' => $e->getMessage()]);
      return 'It could not be applied to this term: ' . $e->getMessage();
    }
  }

  /** Apply an active award to the current term (button on award / profile). */
  public function applyToCurrentTerm(int $id): RedirectResponse
  {
    $award = StudentFinancialAid::findOrFail($id);
    $preview = $this->financialAidService->currentTermPreview($award);
    if ($preview['state'] !== 'ready') {
      return redirect()->back()->with('info', $preview['message']);
    }
    return redirect()->back()->with('success', $this->applyNowMessage($award));
  }

  /** JSON preview of what the award takes off the current term. */
  public function currentTermPreview(int $id): JsonResponse
  {
    $award = StudentFinancialAid::findOrFail($id);
    $p = $this->financialAidService->currentTermPreview($award);
    return response()->json([
      'state' => $p['state'], 'amount' => $p['amount'],
      'term' => FinancialAidService::termLabel($p['term']), 'message' => $p['message'],
    ]);
  }

  /** Live preview for the create form: what an unsaved award would take off the current term. */
  public function draftPreview(Request $request): JsonResponse
  {
    $student = Student::find((int) $request->query('student_id'));
    if (!$student) {
      return response()->json(['state' => 'no_student', 'amount' => 0, 'term' => '', 'message' => 'Pick a student to see how much comes off.']);
    }
    $program = $request->query('award_source') !== 'custom' && $request->query('program_id')
      ? FinancialAidProgram::find((int) $request->query('program_id')) : null;
    $num = fn ($v) => is_numeric($v) ? (float) $v : null;

    $aid = new StudentFinancialAid([
      'student_id' => $student->id,
      'school_id' => $student->school_id,
      'type' => $program->type ?? $request->query('type', 'scholarship'),
      'coverage_type' => $program->coverage_type ?? $request->query('coverage_type', 'percentage'),
      'coverage_value' => $num($request->query('coverage_value')) ?? ($program->coverage_value ?? null),
      'awarded_amount' => $num($request->query('awarded_amount')),
      'status' => 'pending',
    ]);
    $aid->setRelation('student', $student);

    try {
      $p = $this->financialAidService->currentTermPreview($aid);
    } catch (\Throwable $e) {
      Log::warning('Award draft preview failed', ['error' => $e->getMessage()]);
      return response()->json(['state' => 'error', 'amount' => 0, 'term' => '', 'message' => 'Could not work out the amount right now.']);
    }
    $label = FinancialAidService::termLabel($p['term']);
    $message = match ($p['state']) {
      'not_active', 'ready' => 'About UGX ' . number_format($p['amount']) . " off {$label} fees.",
      default => $p['message'],
    };

    return response()->json(['state' => $p['state'], 'amount' => $p['amount'], 'term' => $label, 'message' => $message,
      'charged' => in_array($p['state'], ['not_active', 'ready', 'zero'], true)]);
  }

  /**
   * Apply/disburse financial aid to student account
   */
  public function disburse(Request $request, int $awardId): RedirectResponse
  {
    $award = StudentFinancialAid::findOrFail($awardId);

    $validated = $request->validate([
      'term_id' => 'required|exists:terms,id',
      'notes' => 'nullable|string|max:1000',
    ]);

    // The amount is never typed in: it comes from the award's coverage
    // (e.g. 50% of this term's fees), capped by what is left of the award.
    $preview = $this->financialAidService->currentTermPreview($award);
    if ($preview['state'] !== 'ready' || (int) $preview['term']->id !== (int) $validated['term_id']) {
      return redirect()->back()->with('error', $preview['message'] ?? 'This award cannot be applied to that term.');
    }

    try {
      $this->financialAidService->applyToCurrentTerm($award, auth()->user(), $validated['notes'] ?? null);

      return redirect()->back()
        ->with('success', 'UGX ' . number_format($preview['amount']) . ' taken off '
          . FinancialAidService::termLabel($preview['term']) . ' fees.');
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to apply aid: ' . $e->getMessage());
    }
  }

  /**
   * Reverse a disbursement
   */
  public function reverseDisbursement(Request $request, int $id): RedirectResponse
  {
    $disbursement = FinancialAidDisbursement::findOrFail($id);

    $validated = $request->validate([
      'reason' => 'required|string',
    ]);

    try {
      $this->financialAidService->reverseDisbursement(
        $disbursement,
        auth()->user(),
        $validated['reason']
      );

      return redirect()->back()
        ->with('success', 'Disbursement reversed successfully.');
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to reverse disbursement: ' . $e->getMessage());
    }
  }

  // =========================================================================
  // STUDENT-SPECIFIC VIEWS
  // =========================================================================

  /**
   * Get financial aid summary for a specific student (AJAX)
   */
  public function studentSummary(int $studentId): JsonResponse
  {
    $student = Student::findOrFail($studentId);

    $currentTerm = Term::where('school_id', $student->school_id)
      ->where('is_current', true)
      ->first();

    $summary = $this->financialAidService->getStudentAidSummary($student, $currentTerm);

    $awards = $student->financialAid()
      ->with('program')
      ->orderBy('status')
      ->orderBy('created_at', 'desc')
      ->get();

    return response()->json([
      'summary' => $summary,
      'awards' => $awards,
    ]);
  }

  // =========================================================================
  // SEARCH & LOOKUP
  // =========================================================================

  /**
   * Search students for award creation
   */
  public function searchStudents(Request $request): JsonResponse
  {
    $schoolId = auth()->user()->school_id;
    $search = $request->get('q', '');

    if (strlen($search) < 2) {
      return response()->json([]);
    }

    $students = Student::where('school_id', $schoolId)
      ->where('deactivated', false)
      ->where('alumni', false)
      ->where(function ($q) use ($search) {
        $q->where('first_name', 'like', "%{$search}%")
          ->orWhere('surname', 'like', "%{$search}%")
          ->orWhere('student_code', 'like', "%{$search}%");
      })
      ->with('class')
      ->limit(20)
      ->get()
      ->map(fn($s) => [
        'id' => $s->id,
        'text' => "{$s->surname} {$s->first_name} ({$s->student_code}) - {$s->class->name}",
        'name' => "{$s->surname} {$s->first_name}",
        'code' => $s->student_code,
        'class' => $s->class->name,
      ]);

    return response()->json($students);
  }

  /**
   * Get program details for award form
   */
  public function getProgramDetails(int $id): JsonResponse
  {
    $program = FinancialAidProgram::findOrFail($id);

    return response()->json([
      'program' => $program,
      'canAcceptMore' => $program->canAcceptMoreRecipients(),
      'stats' => $program->getUtilizationStats(),
    ]);
  }

  // =========================================================================
  // SPONSOR MANAGEMENT
  // =========================================================================

  /**
   * Display list of sponsors
   */
  public function sponsorsIndex(): View
  {
    $schoolId = auth()->user()->school_id;

    $sponsors = FinancialAidSponsor::where('school_id', $schoolId)
      ->withCount(['programs', 'activePrograms', 'contributions'])
      ->orderBy('name')
      ->get();

    $summary = $this->financialAidService->getSponsorSummary($schoolId);

    return view('content.financial-aid.sponsors.index', [
      'sponsors' => $sponsors,
      'summary' => $summary,
      'typeOptions' => FinancialAidSponsor::getTypeOptions(),
    ]);
  }

  /**
   * Store a new sponsor
   */

  public function sponsorsStore(Request $request): RedirectResponse
  {
    try {
      Log::info('Step 1: Request received', $request->all());

      // Validate WITHOUT date validation first
      $validated = $request->validate([
        'name' => 'required|string|max:255',
        'code' => 'nullable|string|max:50',
        'type' => 'required|in:individual,organization,government,ngo,corporate,religious,other',
        'contact_person' => 'nullable|string|max:255',
        'email' => 'nullable|email|max:255',
        'phone' => 'nullable|string|max:50',
        'address' => 'nullable|string',
        'agreement_reference' => 'nullable|string|max:255',
        'notes' => 'nullable|string',
      ]);

      Log::info('Step 2: Non-date validation passed');

      // Manually add date fields without validation
      $validated['agreement_start_date'] = $request->input('agreement_start_date');
      $validated['agreement_end_date'] = $request->input('agreement_end_date');

      Log::info('Step 3: Date fields added', [
        'agreement_start_date' => $validated['agreement_start_date'],
        'agreement_end_date' => $validated['agreement_end_date']
      ]);

      $this->financialAidService->createSponsor(
        auth()->user()->school_id,
        auth()->user(),
        $validated
      );

      Log::info('Step 4: Sponsor created successfully');

      return redirect()->route('financial-aid.sponsors.index')
        ->with('success', 'Sponsor created successfully.');

    } catch (Throwable $e) {
      Log::error('Failed to create sponsor', [
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'type' => get_class($e),
        'trace' => $e->getTraceAsString()
      ]);

      return redirect()->back()
        ->with('error', 'Failed to create sponsor: ' . $e->getMessage())
        ->withInput();
    }
  }


  /**
   * Get sponsor details for editing
   */
  public function sponsorsEdit(int $id): JsonResponse
  {
    $sponsor = FinancialAidSponsor::findOrFail($id);

    return response()->json([
      'sponsor' => $sponsor,
      'financial_summary' => $sponsor->getFinancialSummary(),
    ]);
  }

  /**
   * Update a sponsor
   */
  public function sponsorsUpdate(Request $request, int $id): RedirectResponse
  {
    $sponsor = FinancialAidSponsor::findOrFail($id);

    // Clean empty date strings to null BEFORE validation (prevents DateMalformedStringException in PHP 8.3+)
    $request->merge([
      'agreement_start_date' => $request->input('agreement_start_date') ?: null,
      'agreement_end_date' => $request->input('agreement_end_date') ?: null,
    ]);

    $validated = $request->validate([
      'name' => 'required|string|max:255',
      'code' => 'nullable|string|max:50',
      'type' => 'required|in:individual,organization,government,ngo,corporate,religious,other',
      'contact_person' => 'nullable|string|max:255',
      'email' => 'nullable|email|max:255',
      'phone' => 'nullable|string|max:50',
      'address' => 'nullable|string',
      'agreement_start_date' => 'nullable|date',
      'agreement_end_date' => 'nullable|date',
      'agreement_reference' => 'nullable|string|max:255',
      'notes' => 'nullable|string',
      'is_active' => 'boolean',
    ]);

    try {
      $sponsor->update($validated);

      return redirect()->route('financial-aid.sponsors.index')
        ->with('success', 'Sponsor updated successfully.');
    } catch (Exception $e) {
      Log::error('Failed to update sponsor', ['error' => $e->getMessage()]);
      return redirect()->back()
        ->with('error', 'Failed to update sponsor: ' . $e->getMessage());
    }
  }

  /**
   * Show sponsor details with financial summary
   */
  public function sponsorsShow(int $id): View
  {
    $sponsor = FinancialAidSponsor::with([
      'programs' => fn($q) => $q->withCount('awards'),
      'contributions' => fn($q) => $q->with(['receivedBy', 'term'])->orderBy('contribution_date', 'desc'),
      'creator',
    ])->findOrFail($id);

    $report = $this->financialAidService->getSponsorReport($sponsor);

    return view('content.financial-aid.sponsors.show', [
      'sponsor' => $sponsor,
      'report' => $report,
    ]);
  }

  /**
   * Delete a sponsor
   */
  public function sponsorsDestroy(int $id): RedirectResponse
  {
    $sponsor = FinancialAidSponsor::findOrFail($id);

    // Check if sponsor has active programs
    if ($sponsor->activePrograms()->exists()) {
      return redirect()->back()
        ->with('error', 'Cannot delete sponsor with active programs. Please deactivate programs first.');
    }

    try {
      $sponsor->delete();

      return redirect()->route('financial-aid.sponsors.index')
        ->with('success', 'Sponsor deleted successfully.');
    } catch (Exception $e) {
      Log::error('Failed to delete sponsor', ['error' => $e->getMessage()]);
      return redirect()->back()
        ->with('error', 'Failed to delete sponsor: ' . $e->getMessage());
    }
  }

  // =========================================================================
  // CONTRIBUTIONS (Commitments & Payments from Sponsors)
  // =========================================================================

  /**
   * Record a commitment from a sponsor
   */
  public function recordCommitment(Request $request, int $sponsorId): RedirectResponse
  {
    $sponsor = FinancialAidSponsor::findOrFail($sponsorId);

    $validated = $request->validate([
      'amount' => 'required|numeric|min:0.01',
      'contribution_date' => 'required|date',
      'academic_year' => 'nullable|string|max:9',
      'term_id' => 'nullable|exists:terms,id',
      'program_id' => 'nullable|exists:financial_aid_programs,id',
      'description' => 'nullable|string',
      'notes' => 'nullable|string',
    ]);

    try {
      $this->financialAidService->recordCommitment($sponsor, auth()->user(), $validated);

      return redirect()->back()
        ->with('success', 'Commitment recorded successfully.');
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to record commitment: ' . $e->getMessage())
        ->withInput();
    }
  }

  /**
   * Record a payment from a sponsor
   */
  public function recordSponsorPayment(Request $request, int $sponsorId): RedirectResponse
  {
    $sponsor = FinancialAidSponsor::findOrFail($sponsorId);

    $validated = $request->validate([
      'amount' => 'required|numeric|min:0.01',
      'contribution_date' => 'required|date',
      'payment_method' => 'required|in:bank_transfer,cheque,cash,mobile_money,other',
      'reference_number' => 'nullable|string|max:100',
      'bank_name' => 'nullable|string|max:255',
      'account_number' => 'nullable|string|max:255',
      'academic_year' => 'nullable|string|max:9',
      'term_id' => 'nullable|exists:terms,id',
      'program_id' => 'nullable|exists:financial_aid_programs,id',
      'receipt_number' => 'nullable|string|max:100',
      'description' => 'nullable|string',
      'notes' => 'nullable|string',
    ]);

    try {
      $this->financialAidService->recordPayment($sponsor, auth()->user(), $validated);

      return redirect()->back()
        ->with('success', 'Payment recorded successfully.');
    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to record payment: ' . $e->getMessage())
        ->withInput();
    }
  }

  /**
   * Get contribution history for a sponsor (AJAX)
   */
  public function getContributionHistory(int $sponsorId): JsonResponse
  {
    $sponsor = FinancialAidSponsor::findOrFail($sponsorId);

    $contributions = $sponsor->contributions()
      ->with(['receivedBy', 'term', 'program'])
      ->orderBy('contribution_date', 'desc')
      ->get();

    return response()->json([
      'contributions' => $contributions,
      'summary' => $sponsor->getFinancialSummary(),
    ]);
  }

  // =========================================================================
  // REPORTS
  // =========================================================================

  /**
   * Sponsor utilization report
   */
  public function sponsorUtilizationReport(Request $request): View
  {
    $schoolId = auth()->user()->school_id;
    $termId = $request->get('term_id');

    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', true)
      ->first();

    $terms = Term::where('school_id', $schoolId)
      ->orderBy('start_date', 'desc')
      ->get();

    $report = $this->financialAidService->getSponsorUtilizationReport(
      $schoolId,
      $termId ?? $currentTerm?->id
    );

    $summary = $this->financialAidService->getSponsorSummary($schoolId);

    return view('content.financial-aid.reports.sponsor-utilization', [
      'report' => $report,
      'summary' => $summary,
      'terms' => $terms,
      'currentTerm' => $currentTerm,
      'selectedTermId' => $termId ?? $currentTerm?->id,
    ]);
  }
}
