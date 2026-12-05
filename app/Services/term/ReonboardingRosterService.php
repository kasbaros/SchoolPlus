<?php

namespace App\Services\term;

use App\Models\Classes;
use App\Models\School;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the class list a returning school confirms before it is re-onboarded.
 *
 * Every active student is listed with the class they were in when the school
 * stopped using the system and a suggested class for the term it comes back
 * in. The suggestion moves each student up one level per academic year away.
 * A student whose suggested move crosses the end of a stage (P7, S4, S6,
 * Fourth Year) is marked as likely completed, unless the school runs the next
 * stage, in which case the school must say whether they continued.
 *
 * The school corrects the list, fills in balances, and the import applies it.
 */
class ReonboardingRosterService
{
  public const STATUS_STAYING = 'Staying';
  public const STATUS_LEFT = 'Left';
  public const STATUS_COMPLETED = 'Completed';

  public const STATUSES = [self::STATUS_STAYING, self::STATUS_LEFT, self::STATUS_COMPLETED];

  /** Last level of each stage, where students usually leave a school. */
  private const STAGE_ENDS = [10 => 'P7', 14 => 'S4', 16 => 'S6', 20 => 'Fourth Year'];

  public function __construct(private ReonboardingService $reonboarding)
  {
  }

  /**
   * @return array{school: School, check: ?array, last_label: string, resume_label: string,
   *   years: int, classes: Collection, rows: array}
   */
  public function build(School $school): array
  {
    $check = $this->reonboarding->check($school);
    $last = $check['last_term'] ?? null;
    $resume = $check['resume_term'] ?? null;

    $lastYear = $last ? $this->reonboarding->yearOf($last) : (int) Carbon::today()->year;
    $resumeYear = $resume ? $this->reonboarding->yearOf($resume) : (int) Carbon::today()->year + 1;
    $years = max(0, $resumeYear - $lastYear);

    $classes = Classes::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->orderBy('level')->orderBy('name')
      ->get();
    $byLevel = $classes->groupBy('level');

    $students = Student::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('deactivated', 0)
      ->with(['class' => fn ($q) => $q->withoutGlobalScopes()])
      ->get()
      ->sortBy(fn ($s) => sprintf('%03d|%s|%s|%s', $s->class?->level ?? 999, $s->class?->name, $s->surname, $s->first_name))
      ->values();

    $rows = $students->map(function (Student $student) use ($years, $lastYear, $byLevel) {
      $class = $student->class;
      $suggestion = $class
        ? $this->suggest((int) $class->level, (string) $class->name, $years, $lastYear, $byLevel)
        : ['status' => null, 'class' => null, 'note' => 'Check: no class on record'];

      return [
        'id' => $student->id,
        'code' => $student->student_code,
        'name' => trim("{$student->surname} {$student->first_name} {$student->other_names}"),
        'gender' => $student->gender,
        'section' => $student->section ? ucfirst($student->section) : null,
        'class_then' => $class ? $this->label($class) : null,
        'balance_on_record' => (float) $student->fees_balance,
        'suggested_status' => $suggestion['status'],
        'suggested_class' => $suggestion['class'],
        'note' => $suggestion['note'],
      ];
    })->all();

    return [
      'school' => $school,
      'check' => $check,
      'last_label' => $last ? "{$last->type} {$lastYear}" : 'their last term',
      'resume_label' => $resume ? "{$resume->type} {$resumeYear}" : "the next term",
      'years' => $years,
      'classes' => $classes,
      'class_labels' => $classes->map(fn ($c) => $this->label($c))->values()->all(),
      'rows' => $rows,
    ];
  }

  /** "S3 H": level name plus stream letter, the label used in the sheet and the import. */
  public function label(Classes $class): string
  {
    return trim($class->level_name . ' ' . $class->name);
  }

  private function suggest(int $level, string $stream, int $years, int $lastYear, Collection $byLevel): array
  {
    $target = $level + $years;
    $levelName = fn (int $l) => (new Classes(['level' => $l]))->level_name;

    if ($years === 0) {
      return ['status' => self::STATUS_STAYING, 'class' => $this->classAt($level, $stream, $byLevel), 'note' => 'Same academic year'];
    }

    // First stage end crossed on the way to the target level.
    $crossed = null;
    foreach (self::STAGE_ENDS as $end => $name) {
      if ($level <= $end && $end < $target) {
        $crossed = $end;
        break;
      }
    }

    if ($crossed === null) {
      if (!$byLevel->has($target)) {
        return ['status' => null, 'class' => null, 'note' => "Check: school has no {$levelName($target)} class"];
      }
      $class = $this->classAt($target, $stream, $byLevel);
      return [
        'status' => self::STATUS_STAYING,
        'class' => $class,
        'note' => "Moved up {$years} " . ($years === 1 ? 'year' : 'years') . ($class ? '' : '. Pick the stream'),
      ];
    }

    $finishYear = $lastYear + ($crossed - $level);
    $finished = self::STAGE_ENDS[$crossed] . " in {$finishYear}";

    // Still inside the next stage, and the school runs that stage: the school decides.
    $nextEnd = collect(array_keys(self::STAGE_ENDS))->first(fn ($end) => $end > $crossed);
    if ($byLevel->has($target) && $nextEnd !== null && $target <= $nextEnd) {
      return [
        'status' => null,
        'class' => $this->classAt($target, $stream, $byLevel),
        'note' => "Check: finished {$finished}. Continued to {$levelName($target)}?",
      ];
    }

    return ['status' => self::STATUS_COMPLETED, 'class' => null, 'note' => "Likely completed: finished {$finished}"];
  }

  /** The class at this level, keeping the stream when the school has it there. */
  private function classAt(int $level, string $stream, Collection $byLevel): ?string
  {
    $candidates = $byLevel->get($level);
    if (!$candidates || $candidates->isEmpty()) {
      return null;
    }
    $match = $candidates->firstWhere('name', $stream);
    // With several streams and no match, leave the choice to the school.
    if (!$match) {
      return $candidates->count() === 1 ? $this->label($candidates->first()) : null;
    }
    return $this->label($match);
  }
}
