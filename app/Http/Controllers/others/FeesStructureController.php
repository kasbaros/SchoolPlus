<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\FeeComponent;
use App\Models\FeesAdjustment;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Term;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;


class FeesStructureController extends Controller
{
  private array $classLevelMappings = [
    1 => 'Baby', 2 => 'Middle', 3 => 'Top', 4 => 'P1', 5 => 'P2', 6 => 'P3',
    7 => 'P4', 8 => 'P5', 9 => 'P6', 10 => 'P7', 11 => 'S1', 12 => 'S2',
    13 => 'S3', 14 => 'S4', 15 => 'S5', 16 => 'S6', 17 => 'First Year',
    18 => 'Second Year', 19 => 'Third Year', 20 => 'Fourth Year'
  ];

  private array $schoolTypesClassLevels = [
    'pre-primary' => [1, 2, 3],
    'primary' => [4, 5, 6, 7, 8, 9, 10],
    'secondary' => [11, 12, 13, 14, 15, 16],
    'tertiary' => [17, 18, 19, 20]
  ];

  public function index(Request $request): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $user = Auth::user();

    $schoolId = $user->school_id;

    $school = School::findOrFail($schoolId);

    // Get current term to determine current academic year
    $currentTerm = Term::where('school_id', $schoolId)
      ->where('is_current', 1)
      ->first();

    // Terms of the current academic year and the next one, so next year's
    // fees can be set before the year starts.
    $terms = $currentTerm
      ? Term::where('school_id', $schoolId)->orderBy('start_date')->get()
        ->filter(fn ($t) => $this->isEditableYear($t, $currentTerm))->values()
      : Term::where('school_id', $schoolId)->get();

    $rawAdjustments = FeesAdjustment::where('school_id', $schoolId)
      ->select('id', 'fee_name', 'adjustment_type', 'amount')
      ->get();

    $adjustmentAmounts = $rawAdjustments->pluck('amount', 'id');

    $feesAdjustments = [
      'increaseFees' => [],
      'decreaseFees' => [],
    ];

    foreach ($rawAdjustments as $adjustment) {
      if ($adjustment->adjustment_type === 'increment') {
        $feesAdjustments['increaseFees'][$adjustment->id] = $adjustment->fee_name;
      } elseif ($adjustment->adjustment_type === 'decrement') {
        $feesAdjustments['decreaseFees'][$adjustment->id] = $adjustment->fee_name;
      }
    }

    $distinctLevels = Classes::where('school_id', $schoolId)
      ->distinct('level')
      ->pluck('level');

    $levelMappings = $this->classLevelMappings;

    $schoolType = $user->school->type;

    $search = $request->input('search', '');
    $sortField = $request->input('sort_field', 'term_id');
    $sortOrder = $request->input('sort_order', 'asc');

    // Eager load components and term with fees structures
    $feesStructures = FeesStructure::where('school_id', $schoolId)
      ->with(['components', 'term'])
      ->when($search, function ($query) use ($search, $terms, $levelMappings) {
        return $query->where(function ($q) use ($search, $terms, $levelMappings) {
          $q->where(function ($subQuery) use ($search, $levelMappings) {
            $subQuery->where('class_level', 'LIKE', "%$search%");
            foreach ($levelMappings as $key => $value) {
              if (stripos($value, $search) !== false) {
                $subQuery->orWhere('class_level', $key);
              }
            }
          })
            ->orWhere('amount', 'LIKE', "%$search%")
            ->orWhere('year', 'LIKE', "%$search%")
            ->orWhereIn('term_id', $terms->where('type', 'LIKE', "%$search%")->pluck('id'));
        });
      })
      ->orderBy($sortField, $sortOrder)
      ->paginate(10);

    // Every structure, grouped by term, for the class-by-section schedule grid
    $scheduleStructures = FeesStructure::where('school_id', $schoolId)
      ->with(['components', 'term'])
      ->orderBy('class_level')
      ->get();

    $scheduleTerms = $scheduleStructures->pluck('term')->filter()->unique('id')
      ->when($currentTerm, fn($c) => $c->push($currentTerm)->unique('id'))
      ->sortBy([['start_date', 'asc'], ['id', 'asc']])
      ->values();

    $activeTab = $request->hasAny(['search', 'page', 'sort_field']) ? 'list' : null;

    // Copied-forward structures nobody has checked yet, per term
    $reviewCounts = FeesStructure::where('school_id', $schoolId)
      ->where('needs_review', true)
      ->selectRaw('term_id, COUNT(*) as n')
      ->groupBy('term_id')
      ->pluck('n', 'term_id');
    // Not confirmed yet, per term: what "Confirm fees" would lock
    $unconfirmedCounts = FeesStructure::where('school_id', $schoolId)
      ->whereNull('reviewed_at')
      ->selectRaw('term_id, COUNT(*) as n')
      ->groupBy('term_id')
      ->pluck('n', 'term_id');
    $editableTermIds = $terms->pluck('id')->all();


    return view('content.feesStructures.index', [
      'feesStructures' => $feesStructures,
      'terms' => $terms,
      'reviewCounts' => $reviewCounts,
      'unconfirmedCounts' => $unconfirmedCounts,
      'editableTermIds' => $editableTermIds,
      'distinctLevels' => $distinctLevels,
      'levelMappings' => $levelMappings,
      'termsAvailable' => !$terms->isEmpty(),
      'classLevelsAvailable' => !$distinctLevels->isEmpty(),
      'school_id' => $schoolId,
      'search' => $search,
      'sort_field' => $sortField,
      'sort_order' => $sortOrder,
      'schoolType' => $schoolType,
      'feesAdjustments' => $feesAdjustments,
      'adjustmentAmounts' => $adjustmentAmounts,
      'scheduleStructures' => $scheduleStructures,
      'scheduleTerms' => $scheduleTerms,
      'currentTerm' => $currentTerm,
      'activeTab' => $activeTab,
      'currentAcademicYear' => $currentTerm ? $currentTerm->academic_year : null,
      // New: Component types for the form
      'componentTypes' => FeeComponent::getTypeOptions(),
      'componentTypeColors' => FeeComponent::TYPE_COLORS,
      'componentTypeIcons' => FeeComponent::TYPE_ICONS,
    ]);
  }


  public function store(Request $request): RedirectResponse
  {
    $user = Auth::user();
    $schoolId = $user->school_id;
    $schoolType = $user->school->type;

    try {
      // Get current term first to determine valid year range
      $currentTerm = Term::where('school_id', $schoolId)
        ->where('is_current', 1)
        ->first();

      if (!$currentTerm) {
        return redirect()->back()
          ->with('error', 'No current term found. Please activate a term before creating fee structures.')
          ->withInput();
      }

      // Extract the starting year from academic year (e.g., "2025/2026" -> 2025)
      $academicYearParts = explode('/', $currentTerm->academic_year ?? '');
      $minYear = !empty($academicYearParts[0]) ? (int)$academicYearParts[0] : date('Y');

      // Base validation rules
      $rules = [
        'term_id' => 'required|integer',
        'class_level' => 'required|integer',
        'scholar_type' => 'required|string|in:day,boarding',
        'scholar_segment' => $schoolType === 'secondary'
          ? 'required|string|in:Default,USE,Non-USE,UPOLET,Non-UPOLET'
          : 'nullable|string',
        'year' => 'required|integer|min:' . $minYear,
        // Components are optional - if not provided, amount is required
        'components' => 'nullable|array',
        'components.*.name' => 'required_with:components|string|max:100',
        'components.*.type' => ['required_with:components', Rule::in(array_keys(FeeComponent::TYPES))],
        'components.*.amount' => 'required_with:components|numeric|min:0',
        'components.*.is_mandatory' => 'nullable|boolean',
        'components.*.description' => 'nullable|string|max:255',
      ];

      // Amount is required only if no components provided
      if (!$request->has('components') || empty($request->input('components'))) {
        $rules['amount'] = 'required|numeric|min:0';
      } else {
        $rules['amount'] = 'nullable|numeric|min:0';
      }

      $validated = $request->validate($rules);

      // Get the selected term to validate it belongs to the current academic year
      $selectedTerm = Term::where('school_id', $schoolId)
        ->where('id', $validated['term_id'])
        ->first();

      if (!$selectedTerm) {
        return redirect()->back()
          ->with('error', 'Selected term not found.')
          ->withInput();
      }

      // Allow fee structures for terms in the current academic year or the next one
      if (!$this->isEditableYear($selectedTerm, $currentTerm)) {
        return redirect()->back()
          ->with('error', 'Fee structures can only be created for terms in the current academic year (' . $currentTerm->academic_year . ') or the next one.')
          ->withInput();
      }

      // Calculate amount from components if provided
      $hasComponents = !empty($validated['components']);
      $amount = $hasComponents
        ? collect($validated['components'])->sum('amount')
        : $validated['amount'];

      // Derive year from the selected term's academic year to ensure consistency
      // This prevents mismatches when form displays wrong year
      $academicYearParts = explode('/', $selectedTerm->academic_year ?? '');
      $derivedYear = !empty($academicYearParts[0]) ? (int)$academicYearParts[0] : (int)$validated['year'];

      $feesStructureData = [
        'school_id' => $schoolId,
        'term_id' => $validated['term_id'],
        'class_level' => $validated['class_level'],
        'amount' => $amount,
        'year' => $derivedYear,
        'scholar_type' => $validated['scholar_type'],
        'scholar_segment' => $validated['scholar_segment'] ?? 'Default',
      ];

      $duplicateFound = false;
      $feesStructure = null;

      DB::transaction(function () use ($feesStructureData, $validated, $schoolId, $hasComponents, &$duplicateFound, &$feesStructure) {
        $existingFeesStructure = FeesStructure::where('school_id', $feesStructureData['school_id'])
          ->where('term_id', $feesStructureData['term_id'])
          ->where('class_level', $feesStructureData['class_level'])
          ->where('year', $feesStructureData['year'])
          ->where('scholar_type', $feesStructureData['scholar_type'])
          ->where('scholar_segment', $feesStructureData['scholar_segment'])
          ->lockForUpdate()
          ->exists();

        if ($existingFeesStructure) {
          $duplicateFound = true;
          return;
        }

        $feesStructure = FeesStructure::create($feesStructureData);

        // Create components if provided
        if ($hasComponents && $feesStructure) {
          foreach ($validated['components'] as $index => $componentData) {
            FeeComponent::create([
              'fees_structure_id' => $feesStructure->id,
              'school_id' => $schoolId,
              'name' => $componentData['name'],
              'type' => $componentData['type'],
              'amount' => $componentData['amount'],
              'is_mandatory' => $componentData['is_mandatory'] ?? true,
              'description' => $componentData['description'] ?? null,
              'sort_order' => $index,
            ]);
          }
        }
      });

      if ($duplicateFound) {
        return redirect()->back()
          ->with('error', 'Fees structure for this class level, scholar, and segment already exists.')
          ->withInput();
      }

      $successMessage = 'Fees structure created successfully.';
      if ($hasComponents) {
        $componentCount = count($validated['components']);
        $successMessage .= " ({$componentCount} component" . ($componentCount > 1 ? 's' : '') . " added)";
      }

      return redirect()->route('feesStructures.index')
        ->with('success', $successMessage);

    } catch (ValidationException $e) {
      Log::error('Validation Error Details:', ['errors' => $e->errors()]);
      return redirect()->back()->withErrors($e->errors())->withInput();
    } catch (Exception $e) {
      Log::error('Error creating fees structure: ' . $e->getMessage(), [
        'trace' => $e->getTraceAsString()
      ]);
      return redirect()->back()
        ->with('error', 'An error occurred while creating the fees structure.')
        ->withInput();
    }
  }

  public function edit($id): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $feesStructure = FeesStructure::findOrFail($id);
    $school = School::findOrFail($feesStructure->school_id);

    $terms = Term::all();

    $schoolType = $school->school_type;
    $relevantClassLevels = $this->schoolTypesClassLevels[$schoolType] ?? [];

    $distinctLevels = Classes::whereIn('level', $relevantClassLevels)->where('school_id', $school->id)->distinct('level')->pluck('level');

    return view('content.feesStructures.edit', [
      'feesStructure' => $feesStructure,
      'terms' => $terms,
      'distinctLevels' => $distinctLevels,
      'levelMappings' => $this->classLevelMappings,
    ]);
  }

  public function update(Request $request, $id): RedirectResponse
  {
    try {
      $user = Auth::user();
      $schoolId = $user->school_id;
      $schoolType = $user->school->type;

      // Get current term to determine valid year range
      $currentTerm = Term::where('school_id', $schoolId)
        ->where('is_current', 1)
        ->first();

      // Extract the starting year from academic year (e.g., "2025/2026" -> 2025)
      $academicYearParts = $currentTerm ? explode('/', $currentTerm->academic_year ?? '') : [];
      $minYear = !empty($academicYearParts[0]) ? (int)$academicYearParts[0] : date('Y');

      // Base validation rules
      $rules = [
        'term_id' => 'required|integer',
        'class_level' => 'required|integer',
        'scholar_type' => 'required|string|in:day,boarding',
        'scholar_segment' => $schoolType === 'secondary'
          ? 'required|string|in:Default,USE,Non-USE,UPOLET,Non-UPOLET'
          : 'nullable|string',
        'year' => 'required|integer|min:' . $minYear,
        // Components are optional
        'components' => 'nullable|array',
        'components.*.name' => 'required_with:components|string|max:100',
        'components.*.type' => ['required_with:components', Rule::in(array_keys(FeeComponent::TYPES))],
        'components.*.amount' => 'required_with:components|numeric|min:0',
        'components.*.is_mandatory' => 'nullable|boolean',
        'components.*.description' => 'nullable|string|max:255',
      ];

      // Amount is required only if no components provided
      if (!$request->has('components') || empty($request->input('components'))) {
        $rules['amount'] = 'required|numeric|min:0';
      } else {
        $rules['amount'] = 'nullable|numeric|min:0';
      }

      $validated = $request->validate($rules);

      $feesStructure = FeesStructure::findOrFail($id);

      if ($feesStructure->school_id !== $schoolId) {
        return redirect()->back()->with('error', 'Unauthorized action.');
      }

      // Confirmed or billed fees are locked; drafts and unconfirmed fees can change freely.
      if ($reason = $feesStructure->lockReason()) {
        return redirect()->back()->with('error', $reason);
      }

      // Validate term belongs to current academic year if changing term
      if ($feesStructure->term_id != $validated['term_id']) {
        if (!$currentTerm) {
          return redirect()->back()
            ->with('error', 'No current term found. Cannot update fee structure.');
        }

        $selectedTerm = Term::where('school_id', $schoolId)
          ->where('id', $validated['term_id'])
          ->first();

        if (!$selectedTerm) {
          return redirect()->back()
            ->with('error', 'Selected term not found.');
        }

        if (!$this->isEditableYear($selectedTerm, $currentTerm)) {
          return redirect()->back()
            ->with('error', 'Fee structures can only be moved to terms in the current academic year (' . $currentTerm->academic_year . ') or the next one.');
        }

        if (FeesStructure::termIsBilled($selectedTerm)) {
          return redirect()->back()
            ->with('error', 'Students have already been billed for ' . $selectedTerm->type . ' ' . $selectedTerm->academic_year . ', so fees cannot be moved into it.');
        }
      }

      // Calculate amount from components if provided
      $hasComponents = !empty($validated['components']);
      $amount = $hasComponents
        ? collect($validated['components'])->sum('amount')
        : $validated['amount'];

      // Get the term to derive the year from (either new selected term or existing)
      $termForYear = isset($selectedTerm) ? $selectedTerm : $feesStructure->term;
      $academicYearPartsForUpdate = explode('/', $termForYear->academic_year ?? '');
      $derivedYear = !empty($academicYearPartsForUpdate[0]) ? (int)$academicYearPartsForUpdate[0] : (int)$validated['year'];

      DB::transaction(function () use ($feesStructure, $validated, $schoolId, $hasComponents, $amount, $derivedYear) {
        $isChanging =
          $feesStructure->term_id != $validated['term_id'] ||
          $feesStructure->class_level != $validated['class_level'] ||
          $feesStructure->scholar_type != $validated['scholar_type'] ||
          $feesStructure->scholar_segment != $validated['scholar_segment'] ||
          $feesStructure->amount != $amount ||
          $feesStructure->year != $derivedYear;

        if ($isChanging) {
          $duplicateExists = FeesStructure::where('school_id', $schoolId)
            ->where('term_id', $validated['term_id'])
            ->where('class_level', $validated['class_level'])
            ->where('year', $derivedYear)
            ->where('scholar_type', $validated['scholar_type'])
            ->where('scholar_segment', $validated['scholar_segment'])
            ->where('id', '!=', $feesStructure->id)
            ->lockForUpdate()
            ->exists();

          if ($duplicateExists) {
            $validator = validator([], []);
            $validator->getMessageBag()->add('unique', 'A fees structure with these exact details already exists.');

            throw new ValidationException($validator);
          }
        }

        $feesStructure->update([
          'term_id' => $validated['term_id'],
          'class_level' => $validated['class_level'],
          'amount' => $amount,
          'scholar_type' => $validated['scholar_type'],
          'scholar_segment' => $validated['scholar_segment'] ?? 'Default',
          'year' => $derivedYear,
        ]);

        // Handle components if provided
        if ($hasComponents) {
          // Delete existing components
          $feesStructure->components()->delete();

          // Create new components
          foreach ($validated['components'] as $index => $componentData) {
            FeeComponent::create([
              'fees_structure_id' => $feesStructure->id,
              'school_id' => $schoolId,
              'name' => $componentData['name'],
              'type' => $componentData['type'],
              'amount' => $componentData['amount'],
              'is_mandatory' => $componentData['is_mandatory'] ?? true,
              'description' => $componentData['description'] ?? null,
              'sort_order' => $index,
            ]);
          }
        }
      });

      $successMessage = 'Fees structure updated successfully.';
      if ($hasComponents) {
        $componentCount = count($validated['components']);
        $successMessage .= " ({$componentCount} component" . ($componentCount > 1 ? 's' : '') . " saved)";
      }

      return redirect()->route('feesStructures.index')
        ->with('success', $successMessage);

    } catch (ModelNotFoundException $e) {
      Log::error('Model not found exception', ['error' => $e->getMessage()]);
      return redirect()->back()
        ->with('error', 'Fees structure not found.');
    } catch (ValidationException $e) {
      Log::error('Validation exception', ['errors' => $e->errors()]);
      return redirect()->back()
        ->withErrors($e->errors())
        ->withInput();
    } catch (Exception $e) {
      Log::error('General exception in update', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);
      return redirect()->back()
        ->with('error', 'An error occurred while updating the fees structure.')
        ->withInput();
    }
  }

  /**
   * Confirm a term's fees (term_id), or one fee (id): the amounts are final for
   * that term. Confirming locks them; until then they can change freely.
   */
  public function markReviewed(Request $request): RedirectResponse
  {
    $schoolId = Auth::user()->school_id;
    $validated = $request->validate([
      'id' => 'nullable|integer',
      'term_id' => 'required_without:id|nullable|integer',
    ]);

    $termId = $validated['term_id'] ?? FeesStructure::where('school_id', $schoolId)->whereKey($validated['id'] ?? 0)->value('term_id');
    $term = $termId ? Term::where('school_id', $schoolId)->find($termId) : null;
    if (!$term) {
      return redirect()->back()->with('error', 'That term could not be found.');
    }
    if (FeesStructure::termIsBilled($term)) {
      return redirect()->back()->with('error', "Students have already been billed for {$term->type} {$term->academic_year}. Use a fee adjustment to change what they owe.");
    }

    $query = FeesStructure::where('school_id', $schoolId)->where('term_id', $term->id)->whereNull('reviewed_at');
    if (!empty($validated['id'])) {
      $query->whereKey($validated['id']);
    }

    $count = $query->update(FeesStructure::reviewedStamp());

    if ($count) {
      Log::info('Fees confirmed', ['school_id' => $schoolId, 'term_id' => $term->id, 'count' => $count, 'by' => Auth::id()]);
    }

    return redirect()->back()->with(
      $count ? 'success' : 'info',
      $count
        ? "Confirmed {$count} " . ($count === 1 ? 'fee' : 'fees') . " for {$term->type} {$term->academic_year}. "
          . ($count === 1 ? 'It is' : 'They are') . ' locked now; an admin can reopen a fee if it has to change before billing.'
        : 'Those fees are already confirmed.'
    );
  }

  /** The selected term is in the current academic year or the next one. */
  private function isEditableYear(Term $term, Term $currentTerm): bool
  {
    $year = fn (Term $t) => preg_match('/^\d{4}/', (string) $t->academic_year, $m) ? (int) $m[0] : null;
    $current = $year($currentTerm);
    $selected = $year($term);

    return $current !== null && $selected !== null && ($selected === $current || $selected === $current + 1);
  }

  /**
   * Unlock a confirmed fee before its term is billed. It becomes a draft again
   * and needs confirming once more.
   * Admins only; the reason is kept on the structure and in the audit log.
   */
  public function reopen(Request $request, int $id): RedirectResponse
  {
    $user = Auth::user();
    if (!($user->hasRole('admin') || $user->hasRole('super-admin'))) {
      return redirect()->back()->with('error', 'Only an admin can reopen a fee for another edit.');
    }

    $validated = $request->validate([
      'reason' => 'required|string|min:5|max:500',
    ], [
      'reason.required' => 'Say why this fee needs another edit.',
      'reason.min' => 'Say a little more about why this fee needs another edit.',
    ]);

    $feesStructure = FeesStructure::where('school_id', $user->school_id)->with('term')->findOrFail($id);

    if ($feesStructure->isBilled()) {
      return redirect()->back()->with('error', $feesStructure->lockReason());
    }
    if (!$feesStructure->isReviewed()) {
      return redirect()->back()->with('info', 'This fee is not confirmed yet, so it can already be changed.');
    }

    $feesStructure->update([
      'reviewed_at' => null,
      'reviewed_by' => null,
      'needs_review' => true,
      'reopened_at' => now(),
      'reopened_by' => $user->id,
      'reopen_reason' => trim($validated['reason']),
    ]);

    Log::info('Fee structure reopened', [
      'school_id' => $user->school_id,
      'fees_structure_id' => $feesStructure->id,
      'term_id' => $feesStructure->term_id,
      'by' => $user->id,
      'reason' => $validated['reason'],
    ]);

    return redirect()->back()->with('success', 'Reopened. Change the fee, then confirm the term\'s fees again before it is billed.');
  }

  public function destroy($id): RedirectResponse
  {
    $feesStructure = FeesStructure::where('school_id', Auth::user()->school_id)->with('term')->findOrFail($id);

    if ($reason = $feesStructure->lockReason()) {
      return redirect()->back()->with('error', $reason);
    }

    $feesStructure->delete();

    return redirect()->route('feesStructures.index')->with('success', 'Fees structure deleted successfully.');
  }

  // =========================================================================
  // COMPONENT MANAGEMENT (AJAX ENDPOINTS)
  // =========================================================================

  /**
   * Get components for a specific fees structure (AJAX)
   */
  public function getComponents(int $id): JsonResponse
  {
    try {
      $user = Auth::user();
      $feesStructure = FeesStructure::where('school_id', $user->school_id)
        ->with('components')
        ->findOrFail($id);

      return response()->json([
        'success' => true,
        'data' => [
          'structure_id' => $feesStructure->id,
          'structure_amount' => $feesStructure->amount,
          'components' => $feesStructure->components->map(fn($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'type' => $c->type,
            'type_label' => $c->type_label,
            'amount' => $c->amount,
            'formatted_amount' => $c->formatted_amount,
            'is_mandatory' => $c->is_mandatory,
            'description' => $c->description,
            'color' => $c->type_color,
            'icon' => $c->type_icon,
            'sort_order' => $c->sort_order,
          ]),
          'components_total' => $feesStructure->calculateComponentsTotal(),
          'has_components' => $feesStructure->hasComponents(),
        ],
      ]);
    } catch (ModelNotFoundException $e) {
      return response()->json([
        'success' => false,
        'message' => 'Fees structure not found.',
      ], 404);
    } catch (Exception $e) {
      Log::error('Error fetching components', ['error' => $e->getMessage()]);
      return response()->json([
        'success' => false,
        'message' => 'An error occurred while fetching components.',
      ], 500);
    }
  }

  /**
   * Update components for a fees structure (AJAX - replaces all components)
   */
  public function updateComponents(Request $request, int $id): JsonResponse
  {
    try {
      $user = Auth::user();
      $feesStructure = FeesStructure::where('school_id', $user->school_id)
        ->findOrFail($id);

      if ($reason = $feesStructure->lockReason()) {
        return response()->json(['success' => false, 'locked' => true, 'message' => $reason], 423);
      }

      $validated = $request->validate([
        'components' => 'required|array|min:1',
        'components.*.name' => 'required|string|max:100',
        'components.*.type' => ['required', Rule::in(array_keys(FeeComponent::TYPES))],
        'components.*.amount' => 'required|numeric|min:0',
        'components.*.is_mandatory' => 'nullable|boolean',
        'components.*.description' => 'nullable|string|max:255',
      ]);

      DB::transaction(function () use ($feesStructure, $validated, $user) {
        // Delete existing components
        $feesStructure->components()->delete();

        // Create new components
        foreach ($validated['components'] as $index => $componentData) {
          FeeComponent::create([
            'fees_structure_id' => $feesStructure->id,
            'school_id' => $user->school_id,
            'name' => $componentData['name'],
            'type' => $componentData['type'],
            'amount' => $componentData['amount'],
            'is_mandatory' => $componentData['is_mandatory'] ?? true,
            'description' => $componentData['description'] ?? null,
            'sort_order' => $index,
          ]);
        }

        // Sync the total amount
        $feesStructure->syncAmountFromComponents();

      });

      // Reload components
      $feesStructure->load('components');

      return response()->json([
        'success' => true,
        'message' => 'Components updated successfully.',
        'data' => [
          'new_total' => $feesStructure->amount,
          'formatted_total' => $feesStructure->formatted_amount,
          'components_count' => $feesStructure->components->count(),
        ],
      ]);
    } catch (ValidationException $e) {
      return response()->json([
        'success' => false,
        'message' => 'Validation failed.',
        'errors' => $e->errors(),
      ], 422);
    } catch (ModelNotFoundException $e) {
      return response()->json([
        'success' => false,
        'message' => 'Fees structure not found.',
      ], 404);
    } catch (Exception $e) {
      Log::error('Error updating components', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);
      return response()->json([
        'success' => false,
        'message' => 'An error occurred while updating components.',
      ], 500);
    }
  }

  /**
   * Delete all components from a fees structure (AJAX)
   */
  public function deleteComponents(int $id): JsonResponse
  {
    try {
      $user = Auth::user();
      $feesStructure = FeesStructure::where('school_id', $user->school_id)
        ->findOrFail($id);

      if ($reason = $feesStructure->lockReason()) {
        return response()->json(['success' => false, 'locked' => true, 'message' => $reason], 423);
      }

      $deletedCount = $feesStructure->components()->delete();

      return response()->json([
        'success' => true,
        'message' => "Removed {$deletedCount} component(s) from this structure.",
        'data' => [
          'deleted_count' => $deletedCount,
        ],
      ]);
    } catch (ModelNotFoundException $e) {
      return response()->json([
        'success' => false,
        'message' => 'Fees structure not found.',
      ], 404);
    } catch (Exception $e) {
      Log::error('Error deleting components', ['error' => $e->getMessage()]);
      return response()->json([
        'success' => false,
        'message' => 'An error occurred while deleting components.',
      ], 500);
    }
  }

  /**
   * Get fee type breakdown report data for the school (AJAX)
   */
  public function getFeeTypeBreakdown(Request $request): JsonResponse
  {
    try {
      $user = Auth::user();
      $termId = $request->input('term_id');

      $breakdown = FeeComponent::getTypeBreakdownForSchool($user->school_id, $termId);
      $total = $breakdown->sum('total_amount');

      return response()->json([
        'success' => true,
        'data' => [
          'breakdown' => $breakdown->map(function ($item) use ($total) {
            $item['percentage'] = $total > 0 ? round(($item['total_amount'] / $total) * 100, 1) : 0;
            return $item;
          }),
          'total' => $total,
          'formatted_total' => 'UGX ' . number_format($total),
          'term_id' => $termId,
        ],
      ]);
    } catch (Exception $e) {
      Log::error('Error fetching fee type breakdown', ['error' => $e->getMessage()]);
      return response()->json([
        'success' => false,
        'message' => 'An error occurred while fetching the fee type breakdown.',
      ], 500);
    }
  }
}
