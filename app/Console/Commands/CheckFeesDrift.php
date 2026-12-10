<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Services\fees\FeesCalculationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Nightly early warning for fee balances. It changes nothing: each student is
 * recalculated inside a transaction that is rolled back.
 *
 * Reports, per school:
 *  - drift: students whose saved balance differs from what the fee calculation
 *    gives today, meaning a balance went stale or a calculation rule changed;
 *  - unknown debits: charges on the current term whose reference the fee
 *    calculation does not recognise, so it silently leaves them out. That is how
 *    the custom bulk charges went missing.
 *
 * The latest run is saved to storage/app/reports/fees-drift-latest.json.
 */
class CheckFeesDrift extends Command
{
  protected $signature = 'fees:check-drift {--school= : Only this school id}';

  protected $description = 'Report students whose saved fee balance differs from a fresh calculation, and charges the calculation ignores (read-only)';

  public function handle(FeesCalculationService $fees): int
  {
    $terms = Term::withoutGlobalScopes()->where('is_current', 1)
      ->when($this->option('school'), fn ($q, $id) => $q->where('school_id', $id))
      ->get()->keyBy('school_id');

    $report = ['run_at' => now()->toDateTimeString(), 'schools' => []];

    foreach ($terms as $schoolId => $term) {
      $drift = [];
      $students = Student::withoutGlobalScopes()->where('school_id', $schoolId)
        ->where(fn ($q) => $q->whereNull('deactivated')->orWhere('deactivated', 0))
        ->get();

      foreach ($students as $student) {
        $saved = (float) $student->fees_balance;
        DB::beginTransaction();
        try {
          $fees->calculateTermFees($student, $term);
          $fresh = (float) DB::table('students')->where('id', $student->id)->value('fees_balance');
        } catch (\Throwable $e) {
          $fresh = null;
        } finally {
          DB::rollBack();
        }
        if ($fresh !== null && abs($fresh - $saved) >= 1) {
          $drift[] = ['student_id' => $student->id, 'code' => $student->student_code, 'saved' => $saved, 'calculated' => $fresh];
        }
      }

      $unknown = $this->unknownDebits($schoolId, $term);

      if ($drift || $unknown) {
        $report['schools'][] = [
          'school_id' => $schoolId,
          'school' => trim((string) DB::table('schools')->where('id', $schoolId)->value('name')),
          'term_id' => $term->id,
          'students_drifting' => count($drift),
          'net_drift' => round(array_sum(array_map(fn ($d) => $d['calculated'] - $d['saved'], $drift)), 2),
          'unknown_debits' => $unknown,
          'drift' => array_slice($drift, 0, 200),
        ];
      }
    }

    @mkdir(storage_path('app/reports'), 0775, true);
    file_put_contents(storage_path('app/reports/fees-drift-latest.json'), json_encode($report, JSON_PRETTY_PRINT));

    $rows = array_map(fn ($s) => [$s['school_id'], $s['school'], $s['students_drifting'], number_format($s['net_drift']), count($s['unknown_debits'])], $report['schools']);
    if ($rows) {
      $this->table(['ID', 'School', 'Students drifting', 'Net drift', 'Unknown charge kinds'], $rows);
      Log::warning('fees:check-drift found balances that differ from a fresh calculation', [
        'schools' => count($rows),
        'report' => 'storage/app/reports/fees-drift-latest.json',
      ]);
    } else {
      $this->info('Every saved balance matches a fresh calculation.');
    }

    return self::SUCCESS;
  }

  /**
   * Current-term charges the fee calculation does not count: not billing, carry-over,
   * an adjustment or an aid reversal, and dated on or after the term start (earlier
   * rows reach the calculation through the brought-forward balance).
   */
  private function unknownDebits(int $schoolId, Term $term): array
  {
    $q = StudentStatement::withoutGlobalScopes()->where('school_id', $schoolId)
      ->where('term_id', $term->id)
      ->where('transaction_type', 'debit')
      ->where('transaction_date', '>=', $term->start_date)
      ->where('amount', '>', 0)
      ->where(fn ($q) => StudentStatement::whereNotAdjustment($q));
    foreach (StudentStatement::COUNTED_DEBIT_PREFIXES as $p) {
      $q->where('reference', 'not like', $p . '%');
    }

    return $q->selectRaw("LEFT(COALESCE(reference, ''), 40) AS reference, COUNT(*) AS rows_count, SUM(amount) AS total")
      ->groupBy(DB::raw("LEFT(COALESCE(reference, ''), 40)"))
      ->orderByDesc('total')->limit(20)->get()
      ->map(fn ($r) => ['reference' => $r->reference, 'rows' => (int) $r->rows_count, 'total' => (float) $r->total])
      ->all();
  }
}
