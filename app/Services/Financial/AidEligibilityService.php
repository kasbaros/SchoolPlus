<?php

namespace App\Services\Financial;

use App\Models\FinancialAidProgram;
use App\Models\Student;
use App\Models\StudentFinancialAid;
use App\Services\promotions\PromotionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who a programme is for. A programme's eligibility_criteria may hold:
 *   levels      int[]   class levels (1–20) the student must be in
 *   gender      'M'|'F' boys or girls only
 *   sections    string[] 'day' and/or 'boarding'
 *   min_balance number  the student must owe at least this much
 * Missing or empty keys mean "anyone". A student may hold only one live
 * (pending, approved or active) award at a time, across all programmes.
 */
class AidEligibilityService
{
  public const SECTIONS = ['day' => 'Day', 'boarding' => 'Boarding'];
  public const GENDERS = ['M' => 'Boys', 'F' => 'Girls'];

  /** The programme's rules with empty keys dropped. */
  public function criteria(FinancialAidProgram $program): array
  {
    $c = is_array($program->eligibility_criteria) ? $program->eligibility_criteria : [];
    $out = [];
    $levels = array_values(array_unique(array_map('intval', (array) ($c['levels'] ?? []))));
    if ($levels) {
      sort($levels);
      $out['levels'] = $levels;
    }
    $gender = strtoupper((string) ($c['gender'] ?? ''));
    if (isset(self::GENDERS[$gender])) {
      $out['gender'] = $gender;
    }
    $sections = array_values(array_intersect(array_keys(self::SECTIONS), (array) ($c['sections'] ?? [])));
    if ($sections && count($sections) < count(self::SECTIONS)) {
      $out['sections'] = $sections;
    }
    if (isset($c['min_balance']) && is_numeric($c['min_balance']) && (float) $c['min_balance'] > 0) {
      $out['min_balance'] = (float) $c['min_balance'];
    }
    return $out;
  }

  /** Plain-language reasons the student does not meet the rules; empty means they do. */
  public function reasons(FinancialAidProgram $program, Student $student): array
  {
    $c = $this->criteria($program);
    $reasons = [];

    if (isset($c['levels'])) {
      $level = (int) ($student->class?->level ?? 0);
      if (!in_array($level, $c['levels'], true)) {
        $reasons[] = ($level ? 'they are in ' . $this->levelName($level) : 'they have no class') . ', but the programme is for ' . $this->levelList($c['levels']);
      }
    }
    if (isset($c['gender'])) {
      $g = self::normaliseGender($student->gender);
      if ($g !== $c['gender']) {
        $reasons[] = 'the programme is for ' . strtolower(self::GENDERS[$c['gender']]) . ' only'
          . ($g === null ? ' and the student has no gender recorded' : '');
      }
    }
    if (isset($c['sections'])) {
      $s = self::normaliseSection($student->section);
      if (!in_array($s, $c['sections'], true)) {
        $reasons[] = 'the programme is for ' . strtolower(self::SECTIONS[$c['sections'][0]]) . ' students'
          . ($s === null ? ' and the student has no section recorded' : '');
      }
    }
    if (isset($c['min_balance'])) {
      $owed = (float) ($student->fees_balance ?? 0);
      if ($owed < $c['min_balance']) {
        $reasons[] = 'they owe ' . self::money(max($owed, 0)) . ', less than the ' . self::money($c['min_balance']) . ' the programme requires';
      }
    }

    return $reasons;
  }

  /** Why the student cannot take another award, or null if they hold none. */
  public function stackingReason(Student $student, ?int $ignoreAwardId = null): ?string
  {
    $other = StudentFinancialAid::withoutGlobalScopes()
      ->where('student_id', $student->id)
      ->whereIn('status', FinancialAidProgram::SLOT_STATUSES)
      ->when($ignoreAwardId, fn ($q) => $q->where('id', '!=', $ignoreAwardId))
      ->orderBy('id')
      ->first(['id', 'name', 'status']);

    return $other
      ? 'they already have ' . (in_array($other->status, ['active', 'approved']) ? 'an ' : 'a ') . $other->status . ' award (' . $other->name . '), and a student can hold only one award at a time'
      : null;
  }

  /** Throws with every reason the award is not allowed. */
  public function assertCanAward(FinancialAidProgram $program, Student $student, ?int $ignoreAwardId = null): void
  {
    $reasons = $this->reasons($program, $student);
    if ($stack = $this->stackingReason($student, $ignoreAwardId)) {
      $reasons[] = $stack;
    }
    if ($reasons) {
      throw new \RuntimeException(self::sentence($student, $reasons));
    }
  }

  /** Throws if the student already holds another live award. */
  public function assertNotStacked(Student $student, ?int $ignoreAwardId = null): void
  {
    if ($stack = $this->stackingReason($student, $ignoreAwardId)) {
      throw new \RuntimeException(self::sentence($student, [$stack]));
    }
  }

  /** Current students who meet the rules and hold no live award. */
  public function qualifyingQuery(FinancialAidProgram $program): Builder
  {
    $c = $this->criteria($program);

    return Student::withoutGlobalScopes()
      ->from('students')
      ->select('students.*')
      ->join('classes', 'classes.id', '=', 'students.class_id')
      ->where('students.school_id', $program->school_id)
      ->where(fn ($q) => $q->where('students.deactivated', false)->orWhereNull('students.deactivated'))
      ->where(fn ($q) => $q->where('students.alumni', false)->orWhereNull('students.alumni'))
      ->when(isset($c['levels']), fn ($q) => $q->whereIn('classes.level', $c['levels']))
      ->when(isset($c['gender']), fn ($q) => $q->whereRaw('LOWER(LEFT(TRIM(students.gender), 1)) = ?', [strtolower($c['gender'])]))
      ->when(isset($c['sections']), function ($q) use ($c) {
        $s = $c['sections'][0];
        $s === 'boarding'
          ? $q->whereRaw("LOWER(TRIM(students.section)) LIKE 'board%'")
          : $q->whereRaw("LOWER(TRIM(students.section)) = 'day'");
      })
      ->when(isset($c['min_balance']), fn ($q) => $q->where('students.fees_balance', '>=', $c['min_balance']))
      ->whereNotExists(function ($q) {
        $q->selectRaw('1')->from('student_financial_aid as sfa')
          ->whereColumn('sfa.student_id', 'students.id')
          ->whereIn('sfa.status', FinancialAidProgram::SLOT_STATUSES);
      });
  }

  /** Short summary for cards, e.g. "P5–P7 · Girls · Boarding · Owes ≥ UGX 200,000". */
  public function summary(FinancialAidProgram $program): array
  {
    $c = $this->criteria($program);
    $parts = [];
    if (isset($c['levels'])) {
      $parts[] = $this->levelList($c['levels']);
    }
    if (isset($c['gender'])) {
      $parts[] = self::GENDERS[$c['gender']];
    }
    if (isset($c['sections'])) {
      $parts[] = self::SECTIONS[$c['sections'][0]];
    }
    if (isset($c['min_balance'])) {
      $parts[] = 'Owes ' . self::money($c['min_balance']) . '+';
    }
    return $parts;
  }

  public function levelName(int $level): string
  {
    static $names;
    $names ??= app(PromotionService::class)->levelNames();
    return $names[$level] ?? ('Level ' . $level);
  }

  /** "P5–P7, S1" style list; runs of 3+ consecutive levels collapse. */
  public function levelList(array $levels): string
  {
    sort($levels);
    $runs = [];
    foreach ($levels as $l) {
      $last = count($runs) - 1;
      if ($last >= 0 && end($runs[$last]) === $l - 1) {
        $runs[$last][] = $l;
      } else {
        $runs[] = [$l];
      }
    }
    return collect($runs)->map(function ($r) {
      if (count($r) >= 3) {
        return $this->levelName($r[0]) . '–' . $this->levelName(end($r));
      }
      return collect($r)->map(fn ($l) => $this->levelName($l))->implode(', ');
    })->implode(', ');
  }

  public static function normaliseGender(?string $g): ?string
  {
    $g = strtolower(trim((string) $g));
    return match (true) {
      $g === '' => null,
      $g[0] === 'm' => 'M',
      $g[0] === 'f' => 'F',
      default => null,
    };
  }

  public static function normaliseSection(?string $s): ?string
  {
    $s = strtolower(trim((string) $s));
    return match (true) {
      $s === 'day' => 'day',
      str_starts_with($s, 'board') => 'boarding',
      default => null,
    };
  }

  public static function money(float $n): string
  {
    return 'UGX ' . number_format($n);
  }

  private static function sentence(Student $student, array $reasons): string
  {
    $name = trim((string) $student->full_name) ?: 'This student';
    return $name . ' cannot get this award: ' . implode('; ', $reasons) . '.';
  }
}
