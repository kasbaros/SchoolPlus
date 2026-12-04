<?php

namespace App\Services\subjects;

use App\Models\Classes;
use App\Models\ElectiveRule;
use App\Models\SchoolSubjectSetting;
use App\Models\Scopes\SchoolScope;
use App\Models\Student;
use App\Models\StudentSubject;
use App\Models\Subject;
use App\Models\SubjectChangeRequest;
use App\Models\SubjectCombination;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Puts students on subjects for an academic year.
 *
 * The first setup (O-level electives or an A-level combination) applies
 * straight away. After that every add, drop, swap or combination change is a
 * request the DOS approves; approval ends the old rows and starts new ones on
 * the effective date, so the history stays.
 */
class EnrolmentService
{
  public const O_LEVEL_ELECTIVES = [13, 14];
  public const A_LEVEL = [15, 16];
  public const LOCKED_LEVEL = 16;

  public function currentYear(int $schoolId): string
  {
    $year = Term::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('is_current', true)
      ->value('academic_year');

    return (string) ($year ?: now()->year);
  }

  public function levelOf(Student $student): ?int
  {
    $level = $student->class?->level;

    return $level === null ? null : (int) $level;
  }

  /** 'electives' for S3–S4, 'combination' for S5–S6, null when the class picks nothing. */
  public function stage(?int $level): ?string
  {
    if (in_array($level, self::O_LEVEL_ELECTIVES, true)) {
      return 'electives';
    }
    if (in_array($level, self::A_LEVEL, true)) {
      return 'combination';
    }

    return null;
  }

  public function electiveRule(int $schoolId, int $level): array
  {
    $rule = ElectiveRule::forSchool($schoolId)->where('level', $level)->first();
    $default = collect(ElectiveRule::DEFAULTS)->firstWhere('level', $level) ?? [];

    return [
      'min' => (int) ($rule->min_electives ?? $default['min_electives'] ?? 0),
      'max' => (int) ($rule->max_electives ?? $default['max_electives'] ?? 0),
      'exception' => $rule?->max_with_exception ?? $default['max_with_exception'] ?? null,
    ];
  }

  /** The most electives this student may take, counting a granted exception. */
  public function maxFor(Student $student, array $rule): int
  {
    return $student->extra_elective_allowed && $rule['exception'] !== null
      ? max($rule['max'], (int) $rule['exception'])
      : $rule['max'];
  }

  /**
   * Subjects a class offers, split into compulsory and elective. A class with
   * its own subject list uses that; otherwise the level's subjects apply.
   */
  public function offeredSubjects(Classes $class): array
  {
    $level = (int) $class->level;
    $base = Subject::withoutGlobalScope(SchoolScope::class)
      ->where('subjects.school_id', $class->school_id)
      ->where('subjects.is_active', true);

    $linked = (clone $base)
      ->join('class_subject', 'class_subject.subject_id', '=', 'subjects.id')
      ->where('class_subject.class_id', $class->id)
      ->where('class_subject.is_active', true)
      ->select('subjects.*', 'class_subject.is_compulsory as link_compulsory')
      ->orderBy('class_subject.sort_order')->orderBy('subjects.name')
      ->get();

    if ($linked->isNotEmpty()) {
      [$compulsory, $electives] = $linked->partition(fn($s) => (bool) $s->link_compulsory);
    } else {
      $all = (clone $base)->forClassLevel($level)
        ->when(in_array($level, self::O_LEVEL_ELECTIVES, true), fn($q) => $q->where('education_level', 'o_level'))
        ->when(in_array($level, self::A_LEVEL, true), fn($q) => $q->where('education_level', 'a_level'))
        ->orderBy('sort_order')->orderBy('name')
        ->get();
      [$compulsory, $electives] = $all->partition(fn($s) => in_array($s->category, ['compulsory', 'core'], true));
    }

    return ['compulsory' => $compulsory->values(), 'electives' => $electives->values()];
  }

  /** Combinations a class can take, with how many places are left. */
  public function offeredCombinations(Classes $class): Collection
  {
    $settings = SchoolSubjectSetting::forSchool($class->school_id);
    $query = SubjectCombination::forSchool($class->school_id)->active()
      ->with('subjects')
      ->withCount('students')
      ->orderBy('sort_order')->orderBy('code');

    if ($settings->per_stream_offerings) {
      $query->whereHas('classes', fn($q) => $q->where('classes.id', $class->id));
    }

    $streamCaps = $settings->per_stream_offerings
      ? DB::table('class_combination')->where('class_id', $class->id)->pluck('capacity', 'combination_id')
      : collect();
    $streamCounts = $settings->per_stream_offerings
      ? Student::withoutGlobalScopes()->where('class_id', $class->id)->whereNotNull('combination_id')
        ->select('combination_id', DB::raw('count(*) c'))->groupBy('combination_id')->pluck('c', 'combination_id')
      : collect();

    return $query->get()->each(function (SubjectCombination $c) use ($streamCaps, $streamCounts) {
      $left = $c->capacity ? max(0, $c->capacity - $c->students_count) : null;
      if ($cap = $streamCaps->get($c->id)) {
        $streamLeft = max(0, $cap - (int) $streamCounts->get($c->id, 0));
        $left = $left === null ? $streamLeft : min($left, $streamLeft);
      }
      $c->places_left = $left;
    });
  }

  /** Subsidiary subjects a student picks from when a combination leaves it open. */
  public function subsidiaryChoices(int $schoolId): Collection
  {
    $codes = array_merge(...array_values(CombinationService::RESULT_CODES));

    return Subject::withoutGlobalScope(SchoolScope::class)
      ->where('school_id', $schoolId)
      ->where('is_subsidiary', true)
      ->where('is_active', true)
      ->whereIn(DB::raw('UPPER(code)'), $codes)
      ->orderBy('name')
      ->get();
  }

  public function rows(Student $student): \Illuminate\Database\Eloquent\Builder
  {
    return StudentSubject::withoutGlobalScope(SchoolScope::class)
      ->where('student_subjects.school_id', $student->school_id)
      ->where('student_subjects.student_id', $student->id);
  }

  public function activeRows(Student $student, string $year): Collection
  {
    return $this->rows($student)->forYear($year)->active()->with('subject')->get();
  }

  /**
   * Who takes what, for a set of students in one academic year.
   *
   * Returns student_id => ['set' => bool, 'active' => [subject_id => true], 'dropped' => [subject_id => true]].
   * A student with no rows for the year has never been set up (lower classes, or
   * nobody has assigned them yet), so they keep the old behaviour and sit every subject.
   */
  public function subjectMap(int $schoolId, array $studentIds, string $year): array
  {
    $map = [];
    foreach ($studentIds as $id) {
      $map[(int) $id] = ['set' => false, 'active' => [], 'dropped' => []];
    }
    if (!$map) {
      return $map;
    }

    StudentSubject::withoutGlobalScope(SchoolScope::class)
      ->where('student_subjects.school_id', $schoolId)
      ->forYear($year)
      ->whereIn('student_id', array_keys($map))
      ->get(['student_id', 'subject_id', 'status'])
      ->each(function ($row) use (&$map) {
        $sid = (int) $row->student_id;
        $map[$sid]['set'] = true;
        $bucket = $row->status === 'active' ? 'active' : 'dropped';
        $map[$sid][$bucket][(int) $row->subject_id] = true;
      });

    // A subject dropped and then taken again counts as taken.
    foreach ($map as &$entry) {
      $entry['dropped'] = array_diff_key($entry['dropped'], $entry['active']);
    }

    return $map;
  }

  /** Whether a student in a subjectMap() result takes the subject. */
  public static function takes(array $map, int $studentId, int $subjectId): bool
  {
    $entry = $map[$studentId] ?? null;

    return !$entry || !$entry['set'] || isset($entry['active'][$subjectId]);
  }

  /** Whether the student dropped the subject this year (and has not taken it back). */
  public static function dropped(array $map, int $studentId, int $subjectId): bool
  {
    return isset($map[$studentId]['dropped'][$subjectId]);
  }

  public function pendingRequest(Student $student): ?SubjectChangeRequest
  {
    return $this->requests($student->school_id)
      ->where('student_id', $student->id)
      ->pending()
      ->first();
  }

  public function requests(int $schoolId): \Illuminate\Database\Eloquent\Builder
  {
    return SubjectChangeRequest::withoutGlobalScope(SchoolScope::class)
      ->where('subject_change_requests.school_id', $schoolId);
  }

  // ------------------------------------------------------------------
  // First setup: applies straight away
  // ------------------------------------------------------------------

  public function setElectives(Student $student, array $subjectIds, User $user, ?string $year = null): void
  {
    $year ??= $this->currentYear($student->school_id);
    $level = $this->levelOf($student);
    if ($this->stage($level) !== 'electives') {
      throw ValidationException::withMessages(['electives' => 'Only S3 and S4 students pick electives.']);
    }
    if ($this->rows($student)->forYear($year)->where('source', 'elective')->exists()) {
      throw ValidationException::withMessages(['electives' => 'Electives for ' . $year . ' are already set. Changes need a request the DOS approves.']);
    }

    $offered = $this->offeredSubjects($student->class);
    $ids = $this->validElectiveIds($student, $subjectIds, $offered['electives']);

    DB::transaction(function () use ($student, $ids, $offered, $user, $year) {
      $this->enrolCompulsory($student, $offered['compulsory'], $user, $year);
      foreach ($ids as $id) {
        $this->createRow($student, $id, 'elective', $user, $year);
      }
    });

    activity('subjects')->causedBy($user)->performedOn($student)
      ->withProperties(['academic_year' => $year, 'electives' => $ids])
      ->log('Set electives');
  }

  public function setCombination(Student $student, int $combinationId, ?int $subsidiaryId, User $user, ?string $year = null): void
  {
    $year ??= $this->currentYear($student->school_id);
    if ($this->stage($this->levelOf($student)) !== 'combination') {
      throw ValidationException::withMessages(['combination' => 'Only S5 and S6 students take a combination.']);
    }
    if ($student->combination_id || $this->rows($student)->forYear($year)->where('source', 'combination')->active()->exists()) {
      throw ValidationException::withMessages(['combination' => 'This student already has a combination. A change needs a request the DOS approves.']);
    }

    $combination = $this->checkCombination($student, $combinationId);
    $subsidiary = $this->checkSubsidiary($student, $combination, $subsidiaryId);
    $offered = $this->offeredSubjects($student->class);

    DB::transaction(function () use ($student, $combination, $subsidiary, $offered, $user, $year) {
      $this->enrolCompulsory($student, $offered['compulsory'], $user, $year);
      $this->enrolCombination($student, $combination, $subsidiary, $user, $year);
    });

    activity('subjects')->causedBy($user)->performedOn($student)
      ->withProperties(['academic_year' => $year, 'combination' => $combination->code, 'subsidiary' => $subsidiary?->code])
      ->log('Set combination');
  }

  /**
   * Applies a first setup to many students in one class. Students who already
   * have theirs are skipped, never changed.
   */
  public function bulkAssign(Classes $class, array $studentIds, array $payload, User $user): array
  {
    $year = $this->currentYear($class->school_id);
    $students = Student::withoutGlobalScopes()
      ->where('school_id', $class->school_id)
      ->where('class_id', $class->id)
      ->whereIn('id', $studentIds)
      ->with('class')
      ->get();

    $done = 0;
    $skipped = [];
    foreach ($students as $student) {
      try {
        if ($this->stage((int) $class->level) === 'electives') {
          $this->setElectives($student, $payload['subject_ids'] ?? [], $user, $year);
        } else {
          $this->setCombination($student, (int) ($payload['combination_id'] ?? 0), $payload['subsidiary_id'] ?? null, $user, $year);
        }
        $done++;
      } catch (ValidationException $e) {
        $skipped[] = trim($student->first_name . ' ' . $student->surname) . ': ' . collect($e->errors())->flatten()->first();
      }
    }

    return ['done' => $done, 'skipped' => $skipped];
  }

  // ------------------------------------------------------------------
  // Changes: go through the DOS
  // ------------------------------------------------------------------

  public function requestChange(Student $student, array $data, User $user): SubjectChangeRequest
  {
    $year = $this->currentYear($student->school_id);
    if ($this->pendingRequest($student)) {
      throw ValidationException::withMessages(['type' => 'This student already has a change waiting for the DOS. Wait for it, or cancel it first.']);
    }

    $type = $data['type'];
    $request = new SubjectChangeRequest([
      'school_id' => $student->school_id,
      'student_id' => $student->id,
      'academic_year' => $year,
      'type' => $type,
      'reason' => $data['reason'] ?? null,
      'effective_date' => $data['effective_date'] ?? now()->toDateString(),
      'status' => 'pending',
      'requested_by' => $user->id,
    ]);

    if ($type === 'combination') {
      $request->from_combination_id = $student->combination_id;
      $request->to_combination_id = (int) ($data['to_combination_id'] ?? 0);
      $request->to_subject_id = $data['subsidiary_id'] ?? null;
    } else {
      $request->from_subject_id = in_array($type, ['drop', 'swap'], true) ? (int) ($data['from_subject_id'] ?? 0) : null;
      $request->to_subject_id = in_array($type, ['add', 'swap'], true) ? (int) ($data['to_subject_id'] ?? 0) : null;
    }

    $this->checkRequest($student, $request);
    $request->save();

    activity('subjects')->causedBy($user)->performedOn($student)
      ->withProperties($request->only(['type', 'from_subject_id', 'to_subject_id', 'from_combination_id', 'to_combination_id', 'effective_date']))
      ->log('Requested a subject change');

    return $request;
  }

  public function approve(SubjectChangeRequest $request, User $user, ?string $note = null): void
  {
    $this->ensurePending($request);
    $student = Student::withoutGlobalScopes()->with('class')->findOrFail($request->student_id);
    $this->checkRequest($student, $request);
    $date = ($request->effective_date ?? now())->toDateString();
    $year = $request->academic_year;

    DB::transaction(function () use ($request, $student, $user, $note, $date, $year) {
      if ($request->type === 'combination') {
        $this->rows($student)->forYear($year)->active()->where('source', 'combination')
          ->update(['status' => 'dropped', 'dropped_at' => $date, 'change_request_id' => $request->id]);
        $combination = SubjectCombination::forSchool($student->school_id)->findOrFail($request->to_combination_id);
        $subsidiary = $request->to_subject_id ? Subject::withoutGlobalScope(SchoolScope::class)->find($request->to_subject_id) : null;
        $this->enrolCombination($student, $combination, $subsidiary, $user, $year, $date, $request->id);
      } else {
        if ($request->from_subject_id) {
          $this->rows($student)->forYear($year)->active()->where('subject_id', $request->from_subject_id)
            ->update(['status' => 'dropped', 'dropped_at' => $date, 'change_request_id' => $request->id]);
        }
        if ($request->to_subject_id) {
          $this->createRow($student, $request->to_subject_id, 'elective', $user, $year, $date, $request->id);
        }
      }

      $request->update(['status' => 'approved', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => $note]);
    });

    activity('subjects')->causedBy($user)->performedOn($student)
      ->withProperties(['request_id' => $request->id, 'type' => $request->type, 'effective_date' => $date, 'note' => $note])
      ->log('Approved a subject change');
  }

  public function reject(SubjectChangeRequest $request, User $user, ?string $note = null): void
  {
    $this->ensurePending($request);
    $request->update(['status' => 'rejected', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => $note]);

    activity('subjects')->causedBy($user)
      ->withProperties(['request_id' => $request->id, 'student_id' => $request->student_id, 'note' => $note])
      ->log('Rejected a subject change');
  }

  public function cancel(SubjectChangeRequest $request, User $user): void
  {
    $this->ensurePending($request);
    $request->update(['status' => 'cancelled', 'reviewed_by' => $user->id, 'reviewed_at' => now()]);

    activity('subjects')->causedBy($user)
      ->withProperties(['request_id' => $request->id, 'student_id' => $request->student_id])
      ->log('Cancelled a subject change');
  }

  // ------------------------------------------------------------------
  // What the student profile's Subjects tab needs
  // ------------------------------------------------------------------

  public function profileData(Student $student): array
  {
    $student->loadMissing('class');
    $schoolId = (int) $student->school_id;
    $year = $this->currentYear($schoolId);
    $level = $this->levelOf($student);
    $stage = $this->stage($level);
    $active = $this->activeRows($student, $year);
    $offered = $student->class ? $this->offeredSubjects($student->class) : ['compulsory' => collect(), 'electives' => collect()];
    $rule = $stage === 'electives' ? $this->electiveRule($schoolId, $level) : null;

    $history = $this->rows($student)->with(['subject', 'combination'])
      ->orderByDesc('academic_year')->orderByDesc('enrolled_at')->orderByDesc('id')
      ->get();

    $requests = $this->requests($schoolId)->where('student_id', $student->id)
      ->with(['fromSubject', 'toSubject', 'fromCombination', 'toCombination', 'requester', 'reviewer'])
      ->latest('id')->limit(10)->get();

    $combination = $student->combination_id ? SubjectCombination::forSchool($schoolId)->withTrashed()->with('subjects')->find($student->combination_id) : null;

    return [
      'year' => $year,
      'level' => $level,
      'levelName' => Subject::CLASS_LEVELS[$level]['name'] ?? null,
      'stage' => $stage,
      'locked' => $level === self::LOCKED_LEVEL,
      'active' => $active,
      'bySource' => $active->groupBy('source'),
      'isSet' => $stage === 'electives'
        ? $active->where('source', 'elective')->isNotEmpty() || $this->rows($student)->forYear($year)->where('source', 'elective')->exists()
        : ($stage === 'combination' ? (bool) $student->combination_id : $active->isNotEmpty()),
      'offered' => $offered,
      'rule' => $rule,
      'maxElectives' => $rule ? $this->maxFor($student, $rule) : null,
      'combination' => $combination,
      'fees' => (new SubjectFeeService($this))->expectedFor($student, $active, $combination),
      'combinations' => $stage === 'combination' && $student->class ? $this->offeredCombinations($student->class) : collect(),
      'subsidiaryChoices' => $stage === 'combination' ? $this->subsidiaryChoices($schoolId) : collect(),
      'history' => $history,
      'requests' => $requests,
      'pending' => $requests->firstWhere('status', 'pending'),
    ];
  }

  // ------------------------------------------------------------------
  // Checks and helpers
  // ------------------------------------------------------------------

  protected function validElectiveIds(Student $student, array $subjectIds, Collection $electives): array
  {
    $ids = array_values(array_unique(array_filter(array_map('intval', $subjectIds))));
    $unknown = array_diff($ids, $electives->pluck('id')->all());
    if ($unknown) {
      throw ValidationException::withMessages(['electives' => 'One of those subjects is not an elective this class offers.']);
    }

    $rule = $this->electiveRule($student->school_id, $this->levelOf($student));
    $max = $this->maxFor($student, $rule);
    $count = count($ids);
    if ($count < $rule['min'] || $count > $max) {
      $range = $rule['min'] === $max ? "exactly {$max}" : "between {$rule['min']} and {$max}";
      $extra = $count > $max && !$student->extra_elective_allowed && $rule['exception'] > $rule['max']
        ? ' The DOS can allow one more for this student.' : '';
      throw ValidationException::withMessages(['electives' => "Pick {$range} electives. You picked {$count}.{$extra}"]);
    }

    return $ids;
  }

  protected function checkCombination(Student $student, int $combinationId, ?int $ignoreFor = null): SubjectCombination
  {
    $combination = $this->offeredCombinations($student->class)->firstWhere('id', $combinationId);
    if (!$combination) {
      throw ValidationException::withMessages(['combination' => 'That combination is closed or not offered to this class.']);
    }
    if ($combination->places_left !== null && $combination->places_left <= 0 && $ignoreFor !== $combination->id) {
      throw ValidationException::withMessages(['combination' => "{$combination->code} is full."]);
    }

    return $combination;
  }

  protected function checkSubsidiary(Student $student, SubjectCombination $combination, ?int $subsidiaryId): ?Subject
  {
    if ($combination->subsidiary !== 'choice') {
      return null;
    }
    $subject = $subsidiaryId ? $this->subsidiaryChoices($student->school_id)->firstWhere('id', (int) $subsidiaryId) : null;
    if (!$subject) {
      throw ValidationException::withMessages(['subsidiary_id' => "{$combination->code} leaves the second subsidiary to the student. Pick SubICT or SubMath."]);
    }

    return $subject;
  }

  protected function checkRequest(Student $student, SubjectChangeRequest $request): void
  {
    $level = $this->levelOf($student);
    $stage = $this->stage($level);
    $year = $request->academic_year;

    if ($request->type === 'combination') {
      if ($stage !== 'combination') {
        throw ValidationException::withMessages(['type' => 'Only S5 and S6 students take a combination.']);
      }
      if ($level === self::LOCKED_LEVEL) {
        throw ValidationException::withMessages(['type' => 'Combinations are locked in S6.']);
      }
      if (!$student->combination_id) {
        throw ValidationException::withMessages(['type' => 'Set the first combination directly; it needs no approval.']);
      }
      if ((int) $request->to_combination_id === (int) $student->combination_id) {
        throw ValidationException::withMessages(['to_combination_id' => 'Pick a different combination.']);
      }
      $combination = $this->checkCombination($student, (int) $request->to_combination_id);
      $this->checkSubsidiary($student, $combination, $request->to_subject_id);

      return;
    }

    if ($stage !== 'electives') {
      throw ValidationException::withMessages(['type' => 'Only S3 and S4 electives change one subject at a time.']);
    }
    $active = $this->rows($student)->forYear($year)->active()->get();
    $electiveIds = $active->where('source', 'elective')->pluck('subject_id')->map(fn($id) => (int) $id);
    $offered = $this->offeredSubjects($student->class)['electives']->pluck('id');
    $rule = $this->electiveRule($student->school_id, $level);
    $max = $this->maxFor($student, $rule);

    if ($request->from_subject_id && !$electiveIds->contains((int) $request->from_subject_id)) {
      throw ValidationException::withMessages(['from_subject_id' => 'That subject is not one of this student\'s current electives.']);
    }
    if ($request->to_subject_id) {
      if (!$offered->contains((int) $request->to_subject_id)) {
        throw ValidationException::withMessages(['to_subject_id' => 'That subject is not an elective this class offers.']);
      }
      if ($electiveIds->contains((int) $request->to_subject_id)) {
        throw ValidationException::withMessages(['to_subject_id' => 'The student already takes that subject.']);
      }
    }
    $after = $electiveIds->count() + ($request->to_subject_id ? 1 : 0) - ($request->from_subject_id ? 1 : 0);
    if ($request->type === 'drop' && $after < $rule['min']) {
      throw ValidationException::withMessages(['from_subject_id' => "Dropping it leaves {$after} electives; the least is {$rule['min']}. Swap it instead."]);
    }
    if ($request->type === 'add' && $after > $max) {
      throw ValidationException::withMessages(['to_subject_id' => "Adding it makes {$after} electives; the most is {$max}."
        . (!$student->extra_elective_allowed && $rule['exception'] > $rule['max'] ? ' Allow an extra elective first.' : '')]);
    }
  }

  protected function ensurePending(SubjectChangeRequest $request): void
  {
    if ($request->status !== 'pending') {
      throw ValidationException::withMessages(['request' => 'That request was already ' . $request->status . '.']);
    }
  }

  protected function enrolCompulsory(Student $student, Collection $compulsory, User $user, string $year): void
  {
    $have = $this->rows($student)->forYear($year)->active()->pluck('subject_id')->map(fn($id) => (int) $id);
    foreach ($compulsory as $subject) {
      if (!$have->contains((int) $subject->id)) {
        $this->createRow($student, $subject->id, 'compulsory', $user, $year);
      }
    }
  }

  protected function enrolCombination(Student $student, SubjectCombination $combination, ?Subject $subsidiary, User $user, string $year, ?string $date = null, ?int $requestId = null): void
  {
    $combination->loadMissing('subjects');
    $have = $this->rows($student)->forYear($year)->active()->pluck('subject_id')->map(fn($id) => (int) $id);
    $ids = $combination->subjects->pluck('id')->map(fn($id) => (int) $id);
    if ($subsidiary) {
      $ids->push((int) $subsidiary->id);
    }
    foreach ($ids->unique() as $id) {
      if (!$have->contains($id)) {
        $this->createRow($student, $id, 'combination', $user, $year, $date, $requestId, $combination->id);
      }
    }
    Student::withoutGlobalScopes()->whereKey($student->id)->update(['combination_id' => $combination->id]);
    $student->combination_id = $combination->id;
  }

  protected function createRow(Student $student, int $subjectId, string $source, User $user, string $year, ?string $date = null, ?int $requestId = null, ?int $combinationId = null): void
  {
    StudentSubject::withoutGlobalScope(SchoolScope::class)->create([
      'school_id' => $student->school_id,
      'student_id' => $student->id,
      'subject_id' => $subjectId,
      'class_id' => $student->class_id,
      'combination_id' => $combinationId,
      'academic_year' => $year,
      'source' => $source,
      'status' => 'active',
      'enrolled_at' => $date ?? now()->toDateString(),
      'change_request_id' => $requestId,
      'created_by' => $user->id,
    ]);
  }
}
