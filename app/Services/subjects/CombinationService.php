<?php

namespace App\Services\subjects;

use App\Models\ElectiveRule;
use App\Models\SchoolSubjectSetting;
use App\Models\Scopes\SchoolScope;
use App\Models\Subject;
use App\Models\SubjectCombination;
use App\Models\SubsidiaryRule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A-level combinations: which second subsidiary a combination takes, and
 * keeping combinations in step when the school edits its rules.
 */
class CombinationService
{
  /** Principal subjects that make a combination a science one. */
  public const SCIENCE_CODES = ['PHY', 'CHE', 'BIO', 'AGR'];
  public const MATH_CODES = ['MAT', 'MTC', 'MATH'];
  public const ECONOMICS_CODES = ['ECO', 'ECON'];

  /** Subsidiary subject codes each result maps to. */
  public const RESULT_CODES = ['sub_ict' => ['SICT', 'ICT'], 'sub_math' => ['SM', 'SMTC', 'SUBMATH']];
  public const GENERAL_PAPER_CODES = ['GP'];

  /** Seed the UNEB subsidiary rules, O-level elective rules and settings row if the school has none. */
  public function ensureDefaults(int $schoolId): void
  {
    SchoolSubjectSetting::forSchool($schoolId);

    if (!SubsidiaryRule::forSchool($schoolId)->exists()) {
      foreach (SubsidiaryRule::DEFAULTS as $i => $rule) {
        SubsidiaryRule::create($rule + ['school_id' => $schoolId, 'sort_order' => $i + 1]);
      }
    }

    if (!ElectiveRule::forSchool($schoolId)->exists()) {
      foreach (ElectiveRule::DEFAULTS as $rule) {
        ElectiveRule::create($rule + ['school_id' => $schoolId]);
      }
    }
  }

  /** @param Collection<Subject> $principals */
  public function isScience(Collection $principals): bool
  {
    return $principals->contains(fn($s) => $this->codeIn($s, self::SCIENCE_CODES));
  }

  /**
   * Walk the school's active rules in order; the first match decides.
   *
   * @param Collection<Subject> $principals
   * @return array{result: string, rule_id: ?int}
   */
  public function resolveSubsidiary(Collection $principals, int $schoolId): array
  {
    $rules = SubsidiaryRule::forSchool($schoolId)->where('is_active', true)->orderBy('sort_order')->get();

    foreach ($rules as $rule) {
      if ($this->matches($rule->condition, $principals)) {
        return ['result' => $rule->result, 'rule_id' => $rule->id];
      }
    }

    return ['result' => 'choice', 'rule_id' => null];
  }

  protected function matches(string $condition, Collection $principals): bool
  {
    return match ($condition) {
      'has_principal_math' => $principals->contains(fn($s) => $this->codeIn($s, self::MATH_CODES)),
      'is_science' => $this->isScience($principals),
      'has_economics' => $principals->contains(fn($s) => $this->codeIn($s, self::ECONOMICS_CODES)),
      'otherwise' => true,
      default => false,
    };
  }

  protected function codeIn(Subject $subject, array $codes): bool
  {
    return in_array(strtoupper(trim((string) $subject->code)), $codes, true);
  }

  /** Suggested code: first letter of each principal, e.g. PCM, HEG. */
  public function suggestCode(Collection $principals): string
  {
    return $principals->map(fn($s) => strtoupper(mb_substr(trim($s->name), 0, 1)))->implode('');
  }

  /**
   * Create or update a combination from three principal subjects.
   *
   * @param array{code?: string, name?: ?string, principal_ids: int[], capacity?: ?int, description?: ?string,
   *   is_active?: bool, override?: ?string, override_reason?: ?string, class_ids?: int[]} $data
   */
  public function save(int $schoolId, array $data, User $user, ?SubjectCombination $combination = null): SubjectCombination
  {
    $principals = Subject::withoutGlobalScope(SchoolScope::class)
      ->where('school_id', $schoolId)
      ->where('is_principal', true)
      ->whereIn('id', $data['principal_ids'] ?? [])
      ->get();

    if ($principals->count() !== 3) {
      throw ValidationException::withMessages(['principal_ids' => 'Pick exactly three different principal subjects.']);
    }

    // Keep the order the user picked them in.
    $order = array_flip(array_map('intval', $data['principal_ids']));
    $principals = $principals->sortBy(fn($s) => $order[$s->id] ?? 99)->values();

    $code = strtoupper(trim($data['code'] ?? '')) ?: $this->suggestCode($principals);
    $duplicate = SubjectCombination::forSchool($schoolId)->withTrashed()->where('code', $code)
      ->when($combination, fn($q) => $q->where('id', '!=', $combination->id))
      ->exists();
    if ($duplicate) {
      throw ValidationException::withMessages(['code' => "The code {$code} is already used by another combination."]);
    }

    $resolved = $this->resolveSubsidiary($principals, $schoolId);
    $override = $data['override'] ?? null;
    $overridden = $override !== null && $override !== '' && $override !== $resolved['result'];
    if ($overridden && !array_key_exists($override, SubsidiaryRule::RESULTS)) {
      throw ValidationException::withMessages(['override' => 'Unknown subsidiary choice.']);
    }
    if ($overridden && trim((string) ($data['override_reason'] ?? '')) === '') {
      throw ValidationException::withMessages(['override_reason' => 'Say why this combination does not follow the rule.']);
    }

    return DB::transaction(function () use ($schoolId, $data, $user, $combination, $principals, $code, $resolved, $override, $overridden) {
      $before = $combination ? $combination->only(['subsidiary', 'subsidiary_overridden']) : null;

      $combination ??= new SubjectCombination(['school_id' => $schoolId, 'created_by' => $user->id]);
      $combination->fill([
        'code' => $code,
        'name' => $data['name'] ?? null,
        'description' => $data['description'] ?? null,
        'capacity' => $data['capacity'] ?? null,
        'fee_per_term' => array_key_exists('fee_per_term', $data) ? ($data['fee_per_term'] === '' ? null : $data['fee_per_term']) : $combination?->fee_per_term,
        'is_active' => $data['is_active'] ?? true,
        'is_science' => $this->isScience($principals),
        'subsidiary' => $overridden ? $override : $resolved['result'],
        'subsidiary_rule_id' => $overridden ? null : $resolved['rule_id'],
        'subsidiary_overridden' => $overridden,
        'override_reason' => $overridden ? trim($data['override_reason']) : null,
      ]);
      $combination->school_id = $schoolId;
      $combination->save();

      $this->syncSubjects($combination, $principals, $schoolId);

      if (array_key_exists('class_ids', $data)) {
        $classIds = collect($data['class_ids'])->map(fn($id) => (int) $id)->filter()->unique();
        $combination->classes()->sync($classIds->mapWithKeys(fn($id) => [$id => ['school_id' => $schoolId]])->all());
      }

      if ($overridden && ($before === null || $before['subsidiary'] !== $combination->subsidiary || !$before['subsidiary_overridden'])) {
        activity('subjects')
          ->performedOn($combination)
          ->causedBy($user)
          ->withProperties([
            'rule_result' => $resolved['result'],
            'override' => $override,
            'reason' => $combination->override_reason,
          ])
          ->log("Overrode the subsidiary rule for {$combination->code}");
      }

      return $combination->fresh(['subjects']);
    });
  }

  /** Principals, General Paper and the resolved second subsidiary on the pivot. */
  protected function syncSubjects(SubjectCombination $combination, Collection $principals, int $schoolId): void
  {
    $sync = [];
    foreach ($principals as $i => $subject) {
      $sync[$subject->id] = ['role' => 'principal', 'sort_order' => $i + 1];
    }

    $subsidiaryCodes = self::GENERAL_PAPER_CODES;
    if (isset(self::RESULT_CODES[$combination->subsidiary])) {
      $subsidiaryCodes = array_merge($subsidiaryCodes, self::RESULT_CODES[$combination->subsidiary]);
    }
    $subsidiaries = Subject::withoutGlobalScope(SchoolScope::class)
      ->where('school_id', $schoolId)
      ->where('is_subsidiary', true)
      ->whereIn(DB::raw('UPPER(code)'), $subsidiaryCodes)
      ->get()
      ->unique(fn($s) => in_array(strtoupper($s->code), self::GENERAL_PAPER_CODES, true) ? 'gp' : 'sub');
    foreach ($subsidiaries->values() as $i => $subject) {
      $sync[$subject->id] = ['role' => 'subsidiary', 'sort_order' => 10 + $i];
    }

    $combination->subjects()->sync($sync);
  }

  /**
   * After the school edits its rules: re-resolve every combination that follows
   * the rules. Overridden ones are left alone. Returns how many changed.
   */
  public function reapplyRules(int $schoolId): int
  {
    $changed = 0;
    $combinations = SubjectCombination::forSchool($schoolId)->where('subsidiary_overridden', false)->with('principals')->get();

    foreach ($combinations as $combination) {
      $resolved = $this->resolveSubsidiary($combination->principals, $schoolId);
      if ($resolved['result'] !== $combination->subsidiary || $resolved['rule_id'] !== $combination->subsidiary_rule_id) {
        $combination->update(['subsidiary' => $resolved['result'], 'subsidiary_rule_id' => $resolved['rule_id']]);
        $this->syncSubjects($combination, $combination->principals, $schoolId);
        $changed++;
      }
    }

    return $changed;
  }

  /** Rules and subject codes for the page's live preview, so JS mirrors resolveSubsidiary(). */
  public function previewConfig(int $schoolId): array
  {
    return [
      'rules' => SubsidiaryRule::forSchool($schoolId)->where('is_active', true)->orderBy('sort_order')
        ->get(['id', 'condition', 'result'])->toArray(),
      'science' => self::SCIENCE_CODES,
      'math' => self::MATH_CODES,
      'economics' => self::ECONOMICS_CODES,
      'labels' => SubsidiaryRule::RESULTS,
      'conditions' => SubsidiaryRule::CONDITIONS,
    ];
  }
}
