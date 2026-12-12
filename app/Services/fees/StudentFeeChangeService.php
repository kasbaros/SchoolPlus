<?php

namespace App\Services\fees;

use App\Models\Classes;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Keeps a student's term fees in step when what they pay by changes:
 * section (day / boarding), student type, or class level.
 *
 * Once a student is billed for the current term, the billed TERM_FEES line is
 * what counts, so changing the section alone leaves them paying the old fee.
 * This posts the difference between the old and the new fee structure as a
 * FEES_STRUCTURE_ADJUSTMENT_ line (a charge or a reduction), which the fee
 * calculation and the books already understand. Before billing nothing is
 * posted: the term's fees follow the student's details when they're billed.
 */
class StudentFeeChangeService
{
  public function __construct(private FeesCalculationService $fees)
  {
  }

  /** The details that decide which fee structure applies. */
  public static function snapshot(Student $s): array
  {
    return ['class_id' => (int) $s->class_id, 'section' => $s->section, 'student_type' => $s->student_type];
  }

  public function currentTerm(int $schoolId): ?Term
  {
    return Term::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_current', 1)->first();
  }

  /**
   * What a change would do to this term's fees, without saving anything.
   *
   * @return array{delta: float, from: ?float, to: ?float, posts: bool, note: ?string, term: ?string}
   */
  public function preview(Student $student, array $new, ?Term $term = null): array
  {
    $term ??= $this->currentTerm((int) $student->school_id);
    $out = ['delta' => 0.0, 'from' => null, 'to' => null, 'posts' => false, 'note' => null, 'term' => $term ? trim($term->type . ' ' . $term->academic_year) : null];
    if (!$term) {
      $out['note'] = 'No current term, so no fees change.';
      return $out;
    }

    $old = self::snapshot($student);
    $new = array_merge($old, array_filter($new, fn ($v) => $v !== null && $v !== ''));
    if ($this->key($old) === $this->key($new)) {
      return $out;
    }

    $from = $this->amount($student, $term, $old);
    $to = $this->amount($student, $term, $new);
    $out['from'] = $from;
    $out['to'] = $to;

    if (!$this->billed($student->id, $term)) {
      $out['note'] = 'Not billed for ' . $out['term'] . ' yet; the new fees apply when the term is billed.';
      return $out;
    }
    if ($from === null || $to === null) {
      $out['note'] = 'No fee structure for the ' . ($from === null ? 'old' : 'new') . ' details in ' . $out['term'] . ', so fees were not changed. Adjust them by hand if needed.';
      return $out;
    }
    $out['delta'] = round($to - $from, 2);
    $out['posts'] = abs($out['delta']) >= 1;

    return $out;
  }

  /**
   * Post the difference after the student's details were saved.
   * $before is snapshot() taken before the change. Returns the preview with the
   * statement id when a line was posted.
   */
  public function apply(Student $student, array $before, int $userId): array
  {
    $student = $student->fresh();
    $term = $this->currentTerm((int) $student->school_id);
    $after = self::snapshot($student);

    // Preview from the old details towards the new ones.
    $probe = (clone $student)->forceFill($before);
    $result = $this->preview($probe, $after, $term);
    if (!$result['posts']) {
      if ($term && $this->key($before) !== $this->key($after)) {
        $this->refresh($student, $term);
      }
      return $result;
    }

    $delta = $result['delta'];
    $what = $this->describe($before, $after);
    $date = max(now()->toDateString(), Carbon::parse($term->start_date)->toDateString());

    $statement = DB::transaction(function () use ($student, $term, $delta, $what, $date, $userId) {
      // Running balance at the posting date; anything dated later moves with it.
      $prev = StudentStatement::withoutGlobalScopes()->where('student_id', $student->id)
        ->where('transaction_date', '<=', $date)->orderBy('transaction_date', 'desc')->orderBy('id', 'desc')->lockForUpdate()->first();
      $balance = round((float) ($prev?->balance ?? 0) + $delta, 2);

      $line = StudentStatement::create([
        'school_id' => $student->school_id,
        'student_id' => $student->id,
        'term_id' => $term->id,
        'transaction_date' => $date,
        'transaction_type' => $delta > 0 ? 'debit' : 'credit',
        'amount' => abs($delta),
        'balance' => $balance,
        'reference' => FeesStructureSyncService::ADJUSTMENT_REFERENCE . '_' . $term->type . '_' . $term->academic_year,
        'description' => ($delta > 0 ? 'Fees increase: ' : 'Fees reduction: ') . $what,
        'narration' => 'Term fees ' . ($delta > 0 ? '+' : '-') . number_format(abs($delta)) . ' UGX: ' . $what . '. Changed by user #' . $userId . '.',
        'category' => 'adjustment',
      ]);

      StudentStatement::withoutGlobalScopes()->where('student_id', $student->id)
        ->where('id', '!=', $line->id)->where('transaction_date', '>', $date)
        ->update(['balance' => DB::raw('balance + ' . ((float) $delta))]);

      return $line;
    });

    $this->refresh($student, $term);
    Log::info('Fees adjusted after a change of details', ['student' => $student->id, 'term' => $term->id, 'delta' => $delta, 'statement' => $statement->id]);

    return $result + ['statement_id' => $statement->id];
  }

  /** Recalculate the term summary and the student's headline balance. */
  private function refresh(Student $student, Term $term): void
  {
    try {
      $this->fees->calculateTermFees($student->fresh(), $term);
    } catch (\Throwable $e) {
      Log::warning('Fee refresh after detail change failed', ['student' => $student->id, 'error' => $e->getMessage()]);
    }
  }

  private function billed(int $studentId, Term $term): bool
  {
    return StudentStatement::withoutGlobalScopes()->where('student_id', $studentId)->where('term_id', $term->id)
      ->where('reference', 'like', 'TERM_FEES\_%')->where('transaction_type', 'debit')->exists();
  }

  /** The structure amount for a set of details, found the way billing finds it. */
  private function amount(Student $student, Term $term, array $details): ?float
  {
    $class = Classes::withoutGlobalScopes()->find($details['class_id']);
    if (!$class) {
      return null;
    }
    $probe = (clone $student)->forceFill([
      'section' => $this->section($details['section']),
      'student_type' => $details['student_type'] ?: 'Default',
    ]);
    $structure = $this->fees->getFeesStructure($probe, $term, $class);

    return $structure ? (float) $structure->amount : null;
  }

  private function section(?string $s): string
  {
    $s = strtolower(trim((string) $s));

    return str_starts_with($s, 'board') ? 'boarding' : ($s === '' ? '' : 'day');
  }

  private function key(array $d): string
  {
    return $d['class_id'] . '|' . $this->section($d['section']) . '|' . strtolower(trim((string) ($d['student_type'] ?: 'Default')));
  }

  private function describe(array $a, array $b): string
  {
    $parts = [];
    if ($this->section($a['section']) !== $this->section($b['section'])) {
      $parts[] = 'section ' . ucfirst($this->section($a['section']) ?: 'not set') . ' → ' . ucfirst($this->section($b['section']));
    }
    if (strtolower(trim((string) ($a['student_type'] ?: 'Default'))) !== strtolower(trim((string) ($b['student_type'] ?: 'Default')))) {
      $parts[] = 'type ' . ($a['student_type'] ?: 'Default') . ' → ' . ($b['student_type'] ?: 'Default');
    }
    if ((int) $a['class_id'] !== (int) $b['class_id']) {
      $names = Classes::withoutGlobalScopes()->whereIn('id', [$a['class_id'], $b['class_id']])->get()->keyBy('id');
      $parts[] = 'class ' . ($names[$a['class_id']]->display_name ?? '?') . ' → ' . ($names[$b['class_id']]->display_name ?? '?');
    }

    return implode(', ', $parts) ?: 'details changed';
  }
}
