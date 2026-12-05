<?php

namespace App\Services\term;

use App\Exports\ReonboardingRosterExport;
use App\Models\Classes;
use App\Models\DeactivationLog;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Models\User;
use App\Services\fees\FeeStructureCarryForwardService;
use App\Services\fees\FeesCacheService;
use App\Services\fees\FeesCalculationService;
use App\Services\students\StudentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Reads the class list a returning school sends back (the workbook from
 * ReonboardingRosterExport) and applies it.
 *
 * read() checks every row and returns a plan with errors, warnings and the
 * changes it would make. apply() refuses a plan with errors, then in one
 * transaction: moves staying students to their new class and section,
 * deactivates leavers, adds new students, copies fee structures into the
 * resume term, makes that term current, and opens each active student's
 * ledger for it from "Balance now".
 *
 * Opening ledger per student (all dated the resume term's start):
 *   TERM_FEES        debit F            balance F
 *   TERM_TRANSITION  debit max(B, 0)    balance F + max(B, 0)   (written even at 0, so the
 *                                        old year-old balance is never carried forward)
 *   a credit B < 0 is used against F first (EXCESS_APPLICATION), and any rest
 *   stays as excess (REONBOARD_OPENING_..._EXCESS) for later terms.
 */
class ReonboardingImportService
{
  public function __construct(
    private ReonboardingService $reonboarding,
    private ReonboardingRosterService $roster,
    private FeeStructureCarryForwardService $carryForward,
    private FeesCalculationService $fees,
    private FeesCacheService $feesCache,
    private StudentService $students,
  ) {
  }

  /**
   * @return array{school: School, last_term: ?Term, resume_term: ?Term, errors: string[], warnings: string[],
   *   staying: array, leaving: array, new: array, missing: array, moves: array, totals: array, fee_source: ?string}
   */
  public function read(School $school, string $path): array
  {
    if (!is_file($path)) {
      throw new RuntimeException("File not found: {$path}");
    }

    $plan = [
      'school' => $school,
      'last_term' => null,
      'resume_term' => null,
      'errors' => [],
      'warnings' => [],
      'staying' => [],
      'leaving' => [],
      'new' => [],
      'missing' => [],
      'moves' => [],
      'totals' => ['owed' => 0.0, 'credit' => 0.0],
      'fee_source' => null,
    ];

    $check = $this->reonboarding->check($school);
    if (!$check) {
      $plan['errors'][] = 'This school does not need re-onboarding: its current term is still running or nothing was missed.';
      return $plan;
    }
    $plan['last_term'] = $check['last_term'];
    $plan['resume_term'] = $check['resume_term'];
    if (!$check['resume_term']) {
      $plan['errors'][] = 'Create the term the school comes back in first. There is no term after '
        . $this->termLabel($check['last_term']) . ' that is still running.';
      return $plan;
    }

    $book = IOFactory::createReader('Xlsx')->setReadDataOnly(true)->load($path);
    $studentsSheet = $book->getSheetByName('Students');
    $newSheet = $book->getSheetByName('New students');
    if (!$studentsSheet) {
      $plan['errors'][] = 'The file has no "Students" sheet. Use the class list SchoolPlus generated.';
      return $plan;
    }

    $classes = Classes::withoutGlobalScopes()->where('school_id', $school->id)->get();
    $classByLabel = [];
    foreach ($classes as $class) {
      $classByLabel[$this->norm($this->roster->label($class))] = $class;
    }

    $active = Student::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('deactivated', 0)
      ->with(['class' => fn ($q) => $q->withoutGlobalScopes()])
      ->get()
      ->keyBy('id');

    // Levels and sections with a fee structure where the resume term's fees will come from.
    $feeTerm = $this->feeSourceTerm($school, $check['resume_term']);
    $plan['fee_source'] = $feeTerm ? $this->termLabel($feeTerm) : null;
    if (!$feeTerm) {
      $plan['errors'][] = 'No term has fee structures to copy into ' . $this->termLabel($check['resume_term']) . '. Set up its fees first.';
    }
    $priced = $feeTerm
      ? FeesStructure::withoutGlobalScopes()->whereNull('deleted_at')
        ->where('school_id', $school->id)->where('term_id', $feeTerm->id)
        ->get()
        ->groupBy(fn ($f) => $f->class_level . '|' . strtolower((string) $f->scholar_type))
        ->map(fn ($rows) => $rows->keyBy(fn ($f) => strtolower((string) $f->scholar_segment)))
      : collect();
    $unpriced = [];
    $notePrice = function (Classes $class, string $section, string $segment, string $who) use ($priced, &$unpriced, $school) {
      $key = $class->level . '|' . $section;
      $segments = $priced->get($key);
      $isPrimary = in_array($school->type, ['nursery-primary', 'primary'], true);
      if (!$segments || (!$isPrimary && !$segments->has($segment))) {
        $unpriced[$this->roster->label($class) . ' ' . ucfirst($section)][] = $who;
        return 0.0;
      }
      $structure = $isPrimary ? ($segments->get('default') ?? $segments->first()) : $segments->get($segment);
      return (float) ($structure?->amount ?? 0);
    };
    // The fee calculator ignores excess above 10x a term's fees as a data error, so such a credit would vanish.
    $checkCredit = function (float $balance, float $fee, string $where) use (&$plan) {
      if ($balance < 0 && $fee > 0 && (-$balance - $fee) > 10 * $fee) {
        $plan['warnings'][] = "{$where}: a credit of " . number_format(-$balance) . ' is more than 10 terms of fees ('
          . number_format($fee) . '). The fee calculator treats that as a mistake and ignores it. Check the amount.';
      }
    };

    // Students sheet.
    $seen = [];
    $last = $studentsSheet->getHighestDataRow();
    for ($r = 2; $r <= $last; $r++) {
      $id = $this->cell($studentsSheet, "A{$r}");
      $code = $this->cell($studentsSheet, "B{$r}");
      $name = $this->cell($studentsSheet, "C{$r}");
      if ($id === '' && $code === '' && $name === '') {
        continue;
      }
      $where = "Students row {$r}" . ($name !== '' ? " ({$name})" : '');

      if (!ctype_digit($id)) {
        $plan['errors'][] = "{$where}: Record ID is missing or changed.";
        continue;
      }
      $student = $active->get((int) $id);
      if (!$student) {
        $plan['errors'][] = "{$where}: record {$id} is not an active student of this school.";
        continue;
      }
      if ($code !== '' && (string) $student->student_code !== $code) {
        $plan['errors'][] = "{$where}: Student code {$code} does not match record {$id} ({$student->student_code}).";
        continue;
      }
      if (isset($seen[$student->id])) {
        $plan['errors'][] = "{$where}: record {$id} is listed twice (also row {$seen[$student->id]}).";
        continue;
      }
      $seen[$student->id] = $r;

      $status = $this->matchStatus($this->cell($studentsSheet, "I{$r}"));
      if (!$status) {
        $plan['errors'][] = "{$where}: Status must be Staying, Left or Completed.";
        continue;
      }

      if ($status !== ReonboardingRosterService::STATUS_STAYING) {
        $plan['leaving'][] = ['student' => $student, 'status' => $status, 'comment' => $this->cell($studentsSheet, "M{$r}")];
        continue;
      }

      $class = $classByLabel[$this->norm($this->cell($studentsSheet, "J{$r}"))] ?? null;
      $section = $this->matchSection($this->cell($studentsSheet, "K{$r}"));
      $balance = $this->money($studentsSheet->getCell("L{$r}")->getValue());

      $problems = [];
      if (!$class) {
        $problems[] = 'pick a class from the list';
      }
      if (!$section) {
        $problems[] = 'Section must be Day or Boarding';
      }
      if ($balance === null) {
        $problems[] = 'fill in Balance now (0 if nothing is owed)';
      }
      if ($problems) {
        $plan['errors'][] = "{$where}: " . implode('; ', $problems) . '.';
        continue;
      }

      $fee = $notePrice($class, $section, strtolower($student->student_type ?: 'default'), $student->student_code);
      $checkCredit($balance, $fee, $where);
      $plan['staying'][] = ['student' => $student, 'class' => $class, 'section' => $section, 'balance' => $balance];
      $this->addTotals($plan, $balance);

      $from = $student->class ? $this->roster->label($student->class) : 'no class';
      $to = $this->roster->label($class);
      $plan['moves'][$from][$to] = ($plan['moves'][$from][$to] ?? 0) + 1;
    }

    // New students sheet.
    if ($newSheet) {
      $last = min(1000, $newSheet->getHighestDataRow());
      for ($r = 2; $r <= $last; $r++) {
        $surname = $this->cell($newSheet, "A{$r}");
        $first = $this->cell($newSheet, "B{$r}");
        $other = $this->cell($newSheet, "C{$r}");
        $genderRaw = $this->cell($newSheet, "D{$r}");
        $classRaw = $this->cell($newSheet, "E{$r}");
        $sectionRaw = $this->cell($newSheet, "F{$r}");
        $balanceRaw = $newSheet->getCell("G{$r}")->getValue();
        if ($surname === '' && $first === '' && $other === '' && $classRaw === '' && $genderRaw === '') {
          continue;
        }
        $where = 'New students row ' . $r . ($surname . $first !== '' ? " ({$surname} {$first})" : '');

        $gender = match (strtoupper(substr($genderRaw, 0, 1))) {
          'M' => 'Male',
          'F' => 'Female',
          default => null,
        };
        $class = $classByLabel[$this->norm($classRaw)] ?? null;
        $section = $this->matchSection($sectionRaw);
        $balance = ($balanceRaw === null || trim((string) $balanceRaw) === '') ? 0.0 : $this->money($balanceRaw);

        $problems = [];
        if ($surname === '' || $first === '') {
          $problems[] = 'Surname and First name are required';
        }
        if (!$gender) {
          $problems[] = 'Gender must be M or F';
        }
        if (!$class) {
          $problems[] = 'pick a class from the list';
        }
        if (!$section) {
          $problems[] = 'Section must be Day or Boarding';
        }
        if ($balance === null) {
          $problems[] = 'Balance now must be a number';
        }
        if ($problems) {
          $plan['errors'][] = "{$where}: " . implode('; ', $problems) . '.';
          continue;
        }

        $fee = $notePrice($class, $section, 'default', "new: {$surname} {$first}");
        $checkCredit($balance, $fee, $where);
        $plan['new'][] = [
          'surname' => $surname,
          'first_name' => $first,
          'other_names' => $other ?: null,
          'gender' => $gender,
          'class' => $class,
          'section' => $section,
          'balance' => $balance,
          'parent_guardian' => $this->cell($newSheet, "H{$r}") ?: null,
          'parent_guardian_contact' => $this->cell($newSheet, "I{$r}") ?: null,
        ];
        $this->addTotals($plan, $balance);
      }
    }

    // Active students the file leaves out: the school must say what happened to them.
    foreach ($active as $student) {
      if (!isset($seen[$student->id])) {
        $plan['missing'][] = $student;
      }
    }
    if ($plan['missing']) {
      $plan['errors'][] = count($plan['missing']) . ' active ' . (count($plan['missing']) === 1 ? 'student is' : 'students are')
        . ' not on the Students sheet, e.g. ' . $plan['missing'][0]->student_code
        . '. Every student needs a Status; generate a fresh list if students were added since.';
    }

    foreach ($unpriced as $group => $who) {
      $plan['warnings'][] = "No fee structure for {$group} in " . ($plan['fee_source'] ?? 'the source term')
        . ': ' . count($who) . ' ' . (count($who) === 1 ? 'student' : 'students')
        . ' will be billed 0 until one is added.';
    }

    if (!$plan['staying'] && !$plan['new'] && !$plan['errors']) {
      $plan['errors'][] = 'Nobody is staying and no new students were added. Check the Status column.';
    }

    ksort($plan['moves'], SORT_NATURAL);
    return $plan;
  }

  /**
   * Applies a plan from read(). Everything happens in one transaction; any failure undoes all of it.
   *
   * @return array{moved: int, deactivated: int, added: int, billed: int, fee_copy: array, term: Term}
   */
  public function apply(array $plan, User $by): array
  {
    if ($plan['errors']) {
      throw new RuntimeException('The class list has errors. Fix them and import again.');
    }

    /** @var School $school */
    $school = $plan['school'];
    /** @var Term $term */
    $term = $plan['resume_term'];

    // The plan was read earlier; make sure nothing moved underneath it.
    $check = $this->reonboarding->check($school);
    if (!$check || $check['resume_term']?->id !== $term->id) {
      throw new RuntimeException('The school\'s terms changed since the list was read. Read it again.');
    }

    $termNumber = preg_match('/(\d+)/', (string) $term->type, $m) ? (int) $m[1] : 1;
    $type = str_replace(' ', '_', (string) $term->type);
    $year = $this->reonboarding->yearOf($term);
    $reason = 'Re-onboarding into ' . $this->termLabel($term);

    $result = ['moved' => 0, 'deactivated' => 0, 'added' => 0, 'billed' => 0, 'fee_copy' => [], 'term' => $term];
    $opening = [];   // student id => balance now

    DB::transaction(function () use ($plan, $school, $term, $termNumber, $type, $year, $reason, $by, &$result, &$opening) {
      foreach ($plan['staying'] as $row) {
        $student = Student::withoutGlobalScopes()->lockForUpdate()->findOrFail($row['student']->id);
        if ((int) $student->class_id !== (int) $row['class']->id || $student->section !== $row['section']) {
          $result['moved']++;
        }
        $student->update(['class_id' => $row['class']->id, 'section' => $row['section']]);
        $opening[$student->id] = $row['balance'];
      }

      foreach ($plan['leaving'] as $row) {
        $student = Student::withoutGlobalScopes()->lockForUpdate()->findOrFail($row['student']->id);
        $completed = $row['status'] === ReonboardingRosterService::STATUS_COMPLETED;
        $why = "{$reason}: " . ($completed ? 'completed' : 'left') . ($row['comment'] ? " ({$row['comment']})" : '');
        $student->update([
          'deactivated' => true,
          'deactivation_reason' => $why,
          'deactivated_at' => now(),
          'deactivated_by' => $by->id,
          'alumni' => $completed ? 1 : $student->alumni,
        ]);
        DeactivationLog::create([
          'entity_type' => 'student',
          'entity_id' => $student->id,
          'entity_name' => trim("{$student->surname} {$student->first_name}"),
          'action' => 'deactivate',
          'reason' => $why,
          'metadata' => ['source' => 'reonboarding_import', 'status' => $row['status'], 'term_id' => $term->id,
            'last_balance' => (float) $student->fees_balance],
          'performed_by' => $by->id,
          'performed_by_name' => $by->name ?? 'System',
          'performed_at' => now(),
          'school_id' => $school->id,
        ]);
        $result['deactivated']++;
      }

      if ($plan['new']) {
        $lastNumber = $this->lastCodeNumber($school);
        foreach ($plan['new'] as $row) {
          $code = $this->students->generateStudentCode($school, $lastNumber);
          $lastNumber++;
          $student = Student::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'student_code' => $code,
            'surname' => $row['surname'],
            'first_name' => $row['first_name'],
            'other_names' => $row['other_names'],
            'gender' => $row['gender'],
            'class_id' => $row['class']->id,
            'section' => $row['section'],
            'student_type' => 'default',
            'fees_balance' => 0,
            'parent_guardian' => $row['parent_guardian'],
            'parent_guardian_contact' => $row['parent_guardian_contact'],
          ]);
          $opening[$student->id] = $row['balance'];
          $result['added']++;
        }
      }

      $result['fee_copy'] = $this->carryForward->ensureForTerm($school, $term);

      Term::where('school_id', $school->id)->where('id', '!=', $term->id)->update(['is_current' => 0]);
      Term::where('id', $term->id)->update(['is_current' => 1]);
      Student::withoutGlobalScopes()->whereIn('id', array_keys($opening))
        ->update(['current_term_id' => $term->id, 'current_study_term' => $termNumber]);

      foreach ($opening as $studentId => $balance) {
        $student = Student::withoutGlobalScopes()->with([
          'school',
          'currentClass' => fn ($q) => $q->withoutGlobalScopes(),
        ])->findOrFail($studentId);
        $this->openLedger($student, $term, $type, $year, (float) $balance);
        $result['billed']++;
      }
    });

    Cache::forget("current_term_{$school->id}");
    $this->feesCache->handleBatchOperation($school->id, array_keys($opening));

    Log::info('Re-onboarding import applied', [
      'school_id' => $school->id,
      'term_id' => $term->id,
      'by' => $by->id,
    ] + array_diff_key($result, ['term' => 1, 'fee_copy' => 1]));

    return $result;
  }

  /** Writes the opening rows for the resume term, then lets the fee calculator settle Fees and the balance. */
  private function openLedger(Student $student, Term $term, string $type, int $year, float $balance): void
  {
    // Run twice by mistake: the rows are already there, so only recalculate.
    $billed = StudentStatement::withoutGlobalScopes()->where('student_id', $student->id)
      ->where('term_id', $term->id)->where('reference', 'like', 'TERM\_FEES\_%')->exists();

    if (!$billed) {
      $fees = (float) ($this->structureFor($student, $term)?->amount ?? 0);
      $owed = max($balance, 0.0);
      $credit = max(-$balance, 0.0);
      $base = [
        'school_id' => $student->school_id,
        'student_id' => $student->id,
        'term_id' => $term->id,
        'transaction_date' => $term->start_date,
      ];

      StudentStatement::create($base + [
        'transaction_type' => 'debit',
        'amount' => $fees,
        'balance' => $fees,
        'reference' => "TERM_FEES_{$term->type}_{$term->academic_year}",
        'description' => "Term fees for {$term->type} {$term->academic_year}",
        'narration' => 'System generated term fees entry (re-onboarding)',
      ]);
      StudentStatement::create($base + [
        'transaction_type' => 'debit',
        'amount' => $owed,
        'balance' => $fees + $owed,
        'reference' => "TERM_TRANSITION_{$term->type}_{$term->academic_year}",
        'description' => 'Opening balance confirmed by the school at re-onboarding',
        'narration' => 'System generated entry for term transition (re-onboarding)',
      ]);

      if ($credit > 0) {
        $applied = min($credit, $fees);
        $running = $fees;
        if ($applied > 0) {
          $running -= $applied;
          StudentStatement::create($base + [
            'transaction_type' => 'credit',
            'amount' => $applied,
            'balance' => $running,
            'reference' => "EXCESS_APPLICATION_{$term->type}_{$term->academic_year}",
            'description' => 'Credit confirmed at re-onboarding applied to term fees',
            'narration' => 'System generated excess application (re-onboarding)',
          ]);
        }
        $rest = round($credit - $applied, 2);
        if ($rest > 0) {
          StudentStatement::create($base + [
            'transaction_type' => 'credit',
            'amount' => $rest,
            'balance' => $running - $rest,
            'reference' => "REONBOARD_OPENING_{$type}_{$year}_EXCESS",
            'description' => 'Credit confirmed at re-onboarding, kept for later fees',
            'narration' => 'System generated opening credit (re-onboarding)',
          ]);
        }
      }
    }

    $this->fees->calculateTermFees($student, $term);
  }

  private function structureFor(Student $student, Term $term): ?FeesStructure
  {
    $query = FeesStructure::withoutGlobalScopes()->whereNull('deleted_at')
      ->where('school_id', $student->school_id)
      ->where('term_id', $term->id)
      ->where('class_level', $student->currentClass?->level)
      ->where('scholar_type', strtolower((string) $student->section));
    if (in_array($student->school->type, ['nursery-primary', 'primary'], true)) {
      $query->whereIn('scholar_segment', ['Default', 'default']);
    } else {
      $query->whereRaw('LOWER(scholar_segment) = ?', [strtolower($student->student_type ?: 'default')]);
    }
    return $query->first();
  }

  /** The resume term itself when it already has fees, else the term the carry-forward would copy from. */
  private function feeSourceTerm(School $school, Term $term): ?Term
  {
    $dry = $this->carryForward->ensureForTerm($school, $term, true);
    return $dry['status'] === FeeStructureCarryForwardService::STATUS_EXISTING ? $term : ($dry['source_term'] ?? null);
  }

  private function lastCodeNumber(School $school): int
  {
    $prefix = (string) $school->prefix;
    return (int) Student::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('student_code', 'like', $prefix . '%')
      ->pluck('student_code')
      ->map(fn ($code) => (int) preg_replace('/\D/', '', substr((string) $code, strlen($prefix))))
      ->max();
  }

  private function addTotals(array &$plan, float $balance): void
  {
    if ($balance > 0) {
      $plan['totals']['owed'] += $balance;
    } elseif ($balance < 0) {
      $plan['totals']['credit'] += -$balance;
    }
  }

  private function cell(Worksheet $sheet, string $ref): string
  {
    return trim((string) $sheet->getCell($ref)->getValue());
  }

  /** A number from the sheet: 150000, "150,000", "-20,000" or "(20,000)". Null when it is not one. */
  private function money(mixed $value): ?float
  {
    if (is_int($value) || is_float($value)) {
      return round((float) $value, 2);
    }
    $text = str_replace([',', ' ', 'UGX', 'ugx', "\u{00A0}"], '', trim((string) $value));
    if ($text === '') {
      return null;
    }
    if (preg_match('/^\((\d+(\.\d+)?)\)$/', $text, $m)) {
      return -round((float) $m[1], 2);
    }
    return is_numeric($text) ? round((float) $text, 2) : null;
  }

  private function matchStatus(string $value): ?string
  {
    foreach (ReonboardingRosterService::STATUSES as $status) {
      if (strcasecmp($status, $value) === 0) {
        return $status;
      }
    }
    return null;
  }

  private function matchSection(string $value): ?string
  {
    $v = strtolower($value);
    return in_array($v, ['day', 'boarding'], true) ? $v : null;
  }

  private function norm(string $label): string
  {
    return strtolower(preg_replace('/\s+/', ' ', trim($label)));
  }

  private function termLabel(Term $term): string
  {
    return "{$term->type} {$this->reonboarding->yearOf($term)}";
  }
}
