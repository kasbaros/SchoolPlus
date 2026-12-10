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

  /**
   * General ledger summary: every account with an opening balance or activity in the
   * period, grouped by type, with opening, debits, credits and closing. The closing
   * columns total to the trial balance at $to.
   *
   * @return array{groups: array, totals: array, accounts: int}
   */
  public function summary(int $schoolId, ?string $from, string $to): array
  {
    $open = $from
      ? $this->lines($schoolId, $from, null, true)->groupBy('l.account_id')
        ->select('l.account_id', DB::raw('SUM(l.debit) as dr'), DB::raw('SUM(l.credit) as cr'))->get()->keyBy('account_id')
      : collect();
    $period = $this->lines($schoolId, $from, $to)->groupBy('l.account_id')
      ->select('l.account_id', DB::raw('SUM(l.debit) as dr'), DB::raw('SUM(l.credit) as cr'), DB::raw('COUNT(*) as n'))
      ->get()->keyBy('account_id');

    // Day-by-day movement per account, for each account's balance trail.
    $daily = $this->lines($schoolId, $from, $to)->groupBy('l.account_id', 'e.entry_date')
      ->select('l.account_id', 'e.entry_date', DB::raw('SUM(l.debit) - SUM(l.credit) as net'))
      ->orderBy('e.entry_date')->get()->groupBy('account_id');

    $ids = $open->keys()->merge($period->keys())->unique()->all();
    $accounts = Account::withTrashed()->forSchool($schoolId)->whereIn('id', $ids)
      ->orderBy('code')->get(['id', 'code', 'name', 'type', 'normal_balance', 'is_active', 'deleted_at', 'parent_id']);

    $groups = [];
    foreach (Account::TYPES as $type => $label) {
      $groups[$type] = ['label' => $label, 'rows' => [], 'opening' => 0.0, 'debits' => 0.0, 'credits' => 0.0, 'closing' => 0.0, 'net' => 0.0];
    }
    // Totals in Dr/Cr form so they can be checked: period debits = credits, and the
    // closing Dr and Cr columns equal the trial balance.
    $tot = ['open_dr' => 0.0, 'open_cr' => 0.0, 'debits' => 0.0, 'credits' => 0.0, 'close_dr' => 0.0, 'close_cr' => 0.0, 'lines' => 0];
    $shown = 0;

    foreach ($accounts as $a) {
      if (!isset($groups[$a->type])) continue;
      $normal = $a->normal_balance ?: (Account::NORMAL_BALANCE[$a->type] ?? 'debit');
      $o = $open->get($a->id);
      $p = $period->get($a->id);
      $oNet = round((float) ($o->dr ?? 0) - (float) ($o->cr ?? 0), 2);
      $dr = round((float) ($p->dr ?? 0), 2);
      $cr = round((float) ($p->cr ?? 0), 2);
      $cNet = round($oNet + $dr - $cr, 2);
      if (abs($oNet) < 0.005 && $dr < 0.005 && $cr < 0.005) continue;

      $sign = $normal === 'debit' ? 1 : -1;
      $row = [
        'kind' => 'account',
        'depth' => 0,
        'raw_open' => $oNet,
        'raw_close' => $cNet,
        'account' => $a,
        'normal' => $normal,
        'opening' => round($sign * $oNet, 2),
        'debits' => $dr,
        'credits' => $cr,
        'closing' => round($sign * $cNet, 2),
        'lines' => (int) ($p->n ?? 0),
        'trail' => $this->trail($sign * $oNet, $sign, $daily->get($a->id)),
      ];
      $groups[$a->type]['rows'][] = $row;
      foreach (['opening', 'debits', 'credits', 'closing'] as $k) $groups[$a->type][$k] += $row[$k];
      // Raw debit-minus-credit, so an account that runs against its type (such as
      // bursaries kept as a debit under income) nets off instead of adding.
      $groups[$a->type]['net'] += $cNet;

      $tot['open_dr'] += max($oNet, 0);
      $tot['open_cr'] += max(-$oNet, 0);
      $tot['debits'] += $dr;
      $tot['credits'] += $cr;
      $tot['close_dr'] += max($cNet, 0);
      $tot['close_cr'] += max(-$cNet, 0);
      $tot['lines'] += $row['lines'];
      $shown++;
    }

    foreach ($tot as $k => $v) $tot[$k] = is_float($v) ? round($v, 2) : $v;
    $tot['balanced'] = abs($tot['debits'] - $tot['credits']) < 0.005 && abs($tot['close_dr'] - $tot['close_cr']) < 0.005;

    // The accounting equation at the closing date: what the school holds equals what
    // it owes plus what it is worth, with income less expenses not yet closed off.
    $net = fn($t) => round($groups[$t]['net'] ?? 0, 2);
    $tot['equation'] = [
      'assets' => $net('asset'),
      'liabilities' => -$net('liability'),
      'equity' => -$net('equity'),
      'surplus' => round(-$net('income') - $net('expense'), 2),
    ];
    // Group subtotals the same way: in the group's own direction, contra accounts netted off.
    foreach ($groups as $t => $g) {
      $groups[$t]['closing'] = round((Account::NORMAL_BALANCE[$t] ?? 'debit') === 'debit' ? $g['net'] : -$g['net'], 2);
    }

    // Accounts that sit under a parent in the chart (1010 Cash under 1000 Current
    // assets) are listed beneath a parent row that adds them up.
    foreach ($groups as $t => $g) {
      if ($g['rows']) $groups[$t]['rows'] = $this->withParents($schoolId, $g['rows'], $daily);
    }

    return ['groups' => array_filter($groups, fn($g) => $g['rows']), 'totals' => $tot, 'accounts' => $shown];
  }

  /**
   * Insert a parent row before each family of accounts, with the family's totals and a
   * combined balance trail; the accounts under it get depth 1. Accounts with no parent
   * keep their place in code order.
   */
  protected function withParents(int $schoolId, array $rows, Collection $daily): array
  {
    $parentIds = collect($rows)->pluck('account.parent_id')->filter()->unique()->all();
    if (!$parentIds) return $rows;
    $parents = Account::withTrashed()->forSchool($schoolId)->whereIn('id', $parentIds)
      ->get(['id', 'code', 'name', 'type', 'normal_balance', 'is_active', 'deleted_at', 'parent_id'])->keyBy('id');

    // Families sorted by the code they are listed under: the parent's, or the account's own.
    $families = [];
    foreach ($rows as $r) {
      $pid = $r['account']->parent_id;
      $key = $pid && $parents->has($pid) ? 'p' . $pid : 'a' . $r['account']->id;
      $families[$key] ??= ['code' => $pid && $parents->has($pid) ? $parents[$pid]->code : $r['account']->code, 'parent' => $pid && $parents->has($pid) ? $parents[$pid] : null, 'rows' => []];
      $families[$key]['rows'][] = $r;
    }
    uasort($families, fn($x, $y) => strcmp((string) $x['code'], (string) $y['code']));

    $out = [];
    foreach ($families as $f) {
      if (!$f['parent']) {
        array_push($out, ...$f['rows']);
        continue;
      }
      $p = $f['parent'];
      $normal = $p->normal_balance ?: (Account::NORMAL_BALANCE[$p->type] ?? 'debit');
      $sign = $normal === 'debit' ? 1 : -1;
      $kids = collect($f['rows']);
      $rawOpen = $kids->sum('raw_open');
      $days = $kids->flatMap(fn($k) => $daily->get($k['account']->id) ?? [])
        ->groupBy('entry_date')->sortKeys()
        ->map(fn($d) => (object) ['net' => $d->sum('net')])->values();

      $out[] = [
        'kind' => 'parent',
        'depth' => 0,
        'account' => $p,
        'normal' => $normal,
        'children' => $kids->count(),
        'opening' => round($sign * $rawOpen, 2),
        'debits' => round($kids->sum('debits'), 2),
        'credits' => round($kids->sum('credits'), 2),
        'closing' => round($sign * $kids->sum('raw_close'), 2),
        'lines' => $kids->sum('lines'),
        'trail' => $this->trail($sign * $rawOpen, $sign, $days),
      ];
      foreach ($f['rows'] as $r) {
        $r['depth'] = 1;
        $r['parent_id'] = $p->id;
        $out[] = $r;
      }
    }

    return $out;
  }

  /**
   * Closing balance after each day with entries, starting from the opening balance,
   * thinned to at most $max points so the trail stays a small inline drawing.
   *
   * @return float[]
   */
  protected function trail(float $opening, int $sign, ?Collection $days, int $max = 32): array
  {
    $points = [round($opening, 2)];
    $run = $opening;
    foreach ($days ?? [] as $d) {
      $run += $sign * (float) $d->net;
      $points[] = round($run, 2);
    }
    if (count($points) > $max) {
      $step = (count($points) - 1) / ($max - 1);
      $points = array_map(fn($i) => $points[(int) round($i * $step)], range(0, $max - 1));
    }

    return $points;
  }

  /**
   * The full general ledger: the summary plus every line of every account in the
   * period, each account with its own running balance. For printing and export.
   *
   * @return array{groups: array, totals: array, accounts: int}
   */
  public function detail(int $schoolId, ?string $from, string $to): array
  {
    $summary = $this->summary($schoolId, $from, $to);

    $lines = $this->lines($schoolId, $from, $to)
      ->leftJoin('students as s', 's.id', '=', 'l.student_id')
      ->select(
        'l.account_id', 'l.debit', 'l.credit', 'l.memo as line_memo',
        'e.id as entry_id', 'e.entry_no', 'e.entry_date', 'e.memo', 'e.reference',
        DB::raw("TRIM(CONCAT(COALESCE(s.first_name,''),' ',COALESCE(s.surname,''))) as student_name")
      )
      ->orderBy('l.account_id')->orderBy('e.entry_date')->orderBy('e.entry_no')->orderBy('e.id')->orderBy('l.line_no')->orderBy('l.id')
      ->get()->groupBy('account_id');

    foreach ($summary['groups'] as $type => $g) {
      foreach ($g['rows'] as $i => $row) {
        if ($row['kind'] !== 'account') continue;
        $run = $row['opening'];
        $summary['groups'][$type]['rows'][$i]['items'] = ($lines->get($row['account']->id) ?? collect())
          ->map(function ($r) use (&$run, $row) {
            $run = round($run + self::signed((float) $r->debit, (float) $r->credit, $row['normal']), 2);
            $r->balance = $run;
            return $r;
          });
      }
    }

    return $summary;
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
