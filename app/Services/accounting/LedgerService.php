<?php

namespace App\Services\accounting;

use App\Models\Account;
use App\Models\Term;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only balances built from posted journal lines.
 * Drafts never count. A reversal and the entry it cancels are both posted and net to zero.
 */
class LedgerService
{
  public const PER_PAGE = 50;

  /** Posted lines for one school, optionally bounded by entry date. */
  protected function lines(int $schoolId, ?string $from = null, ?string $to = null, bool $before = false): Builder
  {
    $q = DB::table('journal_lines as l')
      ->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
      ->where('e.school_id', $schoolId)
      ->where('e.status', 'posted');

    if ($before) {
      // Everything strictly before $from: the opening balance.
      $q->where('e.entry_date', '<', $from);
    } else {
      if ($from) $q->where('e.entry_date', '>=', $from);
      if ($to) $q->where('e.entry_date', '<=', $to);
    }

    return $q;
  }

  /** Signed balance in the account's own direction: debit-normal is dr − cr, credit-normal is cr − dr. */
  public static function signed(float $debit, float $credit, string $normal): float
  {
    return round($normal === 'debit' ? $debit - $credit : $credit - $debit, 2);
  }

  /**
   * Trial balance as at a date. Each account's net goes in the Dr or Cr column.
   *
   * @return array{groups: array, totals: array{debit: float, credit: float}, balanced: bool, accounts: int, last_entry: ?string}
   */
  public function trialBalance(int $schoolId, string $asOf, bool $hideZero = true): array
  {
    $sums = $this->lines($schoolId, null, $asOf)
      ->groupBy('l.account_id')
      ->select('l.account_id', DB::raw('SUM(l.debit) as dr'), DB::raw('SUM(l.credit) as cr'), DB::raw('COUNT(*) as n'))
      ->get()->keyBy('account_id');

    $parents = Account::forSchool($schoolId)->whereNotNull('parent_id')->pluck('parent_id')->unique()->all();

    // Every account with activity, plus active postable accounts when zeros are shown.
    $accounts = Account::withTrashed()->forSchool($schoolId)
      ->where(function ($q) use ($sums, $parents, $hideZero) {
        $q->whereIn('id', $sums->keys()->all());
        if (!$hideZero) {
          $q->orWhere(fn($q2) => $q2->whereNull('deleted_at')->where('is_active', true)->whereNotIn('id', $parents));
        }
      })
      ->orderBy('code')
      ->get(['id', 'code', 'name', 'type', 'normal_balance', 'is_active', 'deleted_at']);

    $groups = [];
    foreach (Account::TYPES as $type => $label) {
      $groups[$type] = ['label' => $label, 'rows' => [], 'debit' => 0.0, 'credit' => 0.0];
    }

    $totDr = 0.0;
    $totCr = 0.0;
    $shown = 0;

    foreach ($accounts as $a) {
      $s = $sums->get($a->id);
      $dr = (float) ($s->dr ?? 0);
      $cr = (float) ($s->cr ?? 0);
      $net = round($dr - $cr, 2);

      if ($hideZero && abs($net) < 0.005) continue;
      if (!isset($groups[$a->type])) continue;

      $row = [
        'account' => $a,
        'debit' => $net > 0 ? $net : 0.0,
        'credit' => $net < 0 ? -$net : 0.0,
        'lines' => (int) ($s->n ?? 0),
        // Balance sitting on the side opposite to normal, e.g. an overdrawn bank account.
        'contra' => abs($net) >= 0.005 && (($net > 0) !== (($a->normal_balance ?: Account::NORMAL_BALANCE[$a->type] ?? 'debit') === 'debit')),
      ];

      $groups[$a->type]['rows'][] = $row;
      $groups[$a->type]['debit'] += $row['debit'];
      $groups[$a->type]['credit'] += $row['credit'];
      $totDr += $row['debit'];
      $totCr += $row['credit'];
      $shown++;
    }

    $lastEntry = $this->lines($schoolId, null, $asOf)->max('e.entry_date');

    return [
      'groups' => array_filter($groups, fn($g) => $g['rows']),
      'totals' => ['debit' => round($totDr, 2), 'credit' => round($totCr, 2)],
      'balanced' => abs($totDr - $totCr) < 0.005,
      'accounts' => $shown,
      'last_entry' => $lastEntry,
    ];
  }

  /**
   * One account's history between two dates, with opening, running and closing balances.
   * The running balance carries across pages.
   */
  public function ledger(int $schoolId, Account $account, ?string $from, string $to, int $page = 1): array
  {
    $normal = $account->normal_balance ?: (Account::NORMAL_BALANCE[$account->type] ?? 'debit');

    $openSums = $from
      ? $this->lines($schoolId, $from, null, true)->where('l.account_id', $account->id)
        ->selectRaw('COALESCE(SUM(l.debit),0) as dr, COALESCE(SUM(l.credit),0) as cr')->first()
      : (object) ['dr' => 0, 'cr' => 0];
    $opening = self::signed((float) $openSums->dr, (float) $openSums->cr, $normal);

    $range = fn() => $this->lines($schoolId, $from, $to)->where('l.account_id', $account->id);

    $periodSums = $range()->selectRaw('COALESCE(SUM(l.debit),0) as dr, COALESCE(SUM(l.credit),0) as cr, COUNT(*) as n')->first();
    $total = (int) $periodSums->n;
    $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
    $page = min(max(1, $page), $lastPage);
    $offset = ($page - 1) * self::PER_PAGE;

    $ordered = fn(Builder $q) => $q->orderBy('e.entry_date')->orderBy('e.entry_no')->orderBy('e.id')->orderBy('l.line_no')->orderBy('l.id');

    // Balance brought forward to the top of this page.
    $carry = $opening;
    if ($offset > 0) {
      $prior = DB::query()->fromSub($ordered($range()->select('l.debit', 'l.credit'))->limit($offset), 'p')
        ->selectRaw('COALESCE(SUM(p.debit),0) as dr, COALESCE(SUM(p.credit),0) as cr')->first();
      $carry = round($opening + self::signed((float) $prior->dr, (float) $prior->cr, $normal), 2);
    }

    $rows = $ordered($range()
      ->leftJoin('students as s', 's.id', '=', 'l.student_id')
      ->select(
        'l.id', 'l.line_no', 'l.debit', 'l.credit', 'l.memo as line_memo',
        'e.id as entry_id', 'e.entry_no', 'e.entry_date', 'e.memo', 'e.reference', 'e.source_type', 'e.reversed_by_id', 'e.reverses_id',
        DB::raw("TRIM(CONCAT(COALESCE(s.first_name,''),' ',COALESCE(s.surname,''))) as student_name")
      ))
      ->offset($offset)->limit(self::PER_PAGE)->get();

    $run = $carry;
    $rows = $rows->map(function ($r) use (&$run, $normal) {
      $run = round($run + self::signed((float) $r->debit, (float) $r->credit, $normal), 2);
      $r->balance = $run;
      return $r;
    });

    $movement = self::signed((float) $periodSums->dr, (float) $periodSums->cr, $normal);

    return [
      'normal' => $normal,
      'opening' => $opening,
      'carry' => $carry,
      'debits' => round((float) $periodSums->dr, 2),
      'credits' => round((float) $periodSums->cr, 2),
      'movement' => $movement,
      'closing' => round($opening + $movement, 2),
      'rows' => new LengthAwarePaginator($rows, $total, self::PER_PAGE, $page, [
        'path' => request()->url(),
        'query' => request()->except('page'),
      ]),
    ];
  }

  /** Terms for the period picker, newest first. */
  public function terms(int $schoolId): Collection
  {
    return Term::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereNotNull('start_date')->whereNotNull('end_date')
      ->orderByDesc('start_date')->limit(12)
      ->get(['id', 'type', 'academic_year', 'start_date', 'end_date']);
  }
}
