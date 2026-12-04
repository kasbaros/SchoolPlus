<?php

namespace App\Services\accounting;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cash receipts book: every money-in entry posted to the student ledger
 * (student_statements, credit side, see receiptSql()), classified by channel.
 *
 * Read-only. The channel is inferred from the narration because the ledger has
 * no payment-method column. Bulk uploads (reference BULK_PAYMENT_…) are real money
 * even when narrated "Reconciliation". Entries that are not real money (waivers,
 * bursaries, exemptions, system adjustments) are flagged "non_cash" and left out unless asked.
 */
class CashReceiptsBookService
{
  public const CHANNELS = [
    'mobile_money' => 'Mobile money',
    'sacco' => 'Sacco',
    'bank' => 'Bank',
    'counter' => 'Counter / manual',
    'bulk' => 'Bulk upload',
    'non_cash' => 'Non-cash credit',
  ];

  public const PER_PAGE = 50;

  /** SQL expression that classifies a ledger row into one of CHANNELS. */
  public static function channelSql(string $col = 'ss.narration', string $refCol = 'ss.reference'): string
  {
    $n = "LOWER(COALESCE($col, ''))";
    $ref = "UPPER(COALESCE($refCol, ''))";

    $nonCash = collect([
      'waiver', 'bursar', 'exempt', 'scholarship', 'discount', 'system generated',
      'adjustment', 'reconcil', 'sponsor', 'write off', 'write-off', 'reversal',
    ])->map(fn($w) => "$n LIKE '%$w%'")->implode(' OR ');

    return "CASE
      WHEN $ref LIKE 'BULK\\_PAYMENT%' THEN 'bulk'
      WHEN $nonCash THEN 'non_cash'
      WHEN $n LIKE '%phone:%' OR $n LIKE '%transaction id%' OR $n LIKE '%mobile money%' OR $n LIKE '%momo%' THEN 'mobile_money'
      WHEN $n LIKE '%sacco%' THEN 'sacco'
      WHEN $n LIKE '%bank%' THEN 'bank'
      ELSE 'counter'
    END";
  }

  /**
   * SQL condition (credit rows assumed) that keeps real money in.
   *
   * Most receipts are category "payment", but counter, bank and Sacco payments
   * recorded from the student profile are stored as category "other", together
   * with the overpayment part of the same receipt (reference "…_EXCESS"). Both are
   * real money. The term-transition credits ("Excess amount applied from previous
   * term", "Balance carried forward") are also category "other" but only move a
   * balance between terms, so they are left out.
   */
  public static function receiptSql(string $a = 'ss'): string
  {
    $ref = "UPPER(COALESCE($a.reference, ''))";
    $desc = "LOWER(COALESCE($a.description, ''))";
    $narr = "LOWER(COALESCE($a.narration, ''))";

    return "($a.category = 'payment' OR ($a.category = 'other'
      AND $ref NOT LIKE 'EXCESS\\_APPLICATION%'
      AND $ref NOT LIKE '%CARRIED\\_FORWARD%'
      AND $desc NOT LIKE 'excess amount applied%'
      AND $desc NOT LIKE 'balance carried forward%'
      AND $narr NOT LIKE 'system generated%'))";
  }

  /**
   * Base query: receipts for a school, filtered, not yet ordered.
   *
   * @param array{from:string,to:string,channel:?string,search:?string,include_non_cash:bool,class_id:?int} $f
   */
  public function baseQuery(int $schoolId, array $f): Builder
  {
    $channel = self::channelSql();

    $q = DB::table('student_statements as ss')
      ->leftJoin('students as s', 's.id', '=', 'ss.student_id')
      ->leftJoin('classes as c', 'c.id', '=', 's.class_id')
      ->where('ss.school_id', $schoolId)
      ->where('ss.transaction_type', 'credit')
      ->whereRaw(self::receiptSql())
      ->whereBetween('ss.transaction_date', [$f['from'] . ' 00:00:00', $f['to'] . ' 23:59:59']);

    if (!empty($f['channel'])) {
      $q->whereRaw("($channel) = ?", [$f['channel']]);
    } elseif (empty($f['include_non_cash'])) {
      $q->whereRaw("($channel) <> 'non_cash'");
    }

    if (!empty($f['class_id'])) {
      $q->where('s.class_id', $f['class_id']);
    }

    if (!empty($f['search'])) {
      $term = '%' . trim($f['search']) . '%';
      $q->where(function ($w) use ($term) {
        $w->where('s.first_name', 'like', $term)
          ->orWhere('s.surname', 'like', $term)
          ->orWhere('s.other_names', 'like', $term)
          ->orWhereRaw("CONCAT_WS(' ', s.first_name, s.surname) LIKE ?", [$term])
          ->orWhereRaw("CONCAT_WS(' ', s.surname, s.first_name) LIKE ?", [$term])
          ->orWhere('s.student_code', 'like', $term)
          ->orWhere('s.legacy_code', 'like', $term)
          ->orWhere('ss.reference', 'like', $term);
      });
    }

    return $q;
  }

  protected function selectRows(Builder $q): Builder
  {
    return $q->select([
      'ss.id', 'ss.transaction_date', 'ss.reference', 'ss.narration', 'ss.description', 'ss.amount',
      's.id as student_id', 's.student_code', 's.legacy_code',
      DB::raw("TRIM(REGEXP_REPLACE(CONCAT_WS(' ', NULLIF(TRIM(s.first_name),''), NULLIF(TRIM(s.other_names),''), NULLIF(TRIM(s.surname),'')), ' +', ' ')) as student_name"),
      'c.name as class_name', 'c.level as class_level',
      DB::raw(self::channelSql() . ' as channel'),
    ]);
  }

  /** Totals for the summary tiles: overall + per channel (respecting all filters). */
  public function summary(int $schoolId, array $f): array
  {
    $rows = $this->baseQuery($schoolId, $f)
      ->selectRaw(self::channelSql() . ' as channel, COUNT(*) as cnt, COALESCE(SUM(ss.amount),0) as total')
      ->groupBy('channel')
      ->get()
      ->keyBy('channel');

    $byChannel = [];
    foreach (self::CHANNELS as $key => $label) {
      $byChannel[$key] = [
        'label' => $label,
        'count' => (int) ($rows[$key]->cnt ?? 0),
        'total' => (float) ($rows[$key]->total ?? 0),
      ];
    }

    $cashKeys = ['mobile_money', 'sacco', 'bank', 'counter', 'bulk'];
    $total = array_sum(array_map(fn($k) => $byChannel[$k]['total'], $cashKeys))
      + (!empty($f['include_non_cash']) || ($f['channel'] ?? null) === 'non_cash' ? $byChannel['non_cash']['total'] : 0);
    $count = array_sum(array_map(fn($k) => $byChannel[$k]['count'], $cashKeys))
      + (!empty($f['include_non_cash']) || ($f['channel'] ?? null) === 'non_cash' ? $byChannel['non_cash']['count'] : 0);

    // Non-cash credits in range, always shown as a side note so nobody mistakes them for cash.
    $nonCashFilters = array_merge($f, ['channel' => 'non_cash']);
    $nonCash = $this->baseQuery($schoolId, $nonCashFilters)
      ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(ss.amount),0) as total')->first();

    $days = max(1, Carbon::parse($f['from'])->diffInDays(Carbon::parse($f['to'])) + 1);

    return [
      'total' => $total,
      'count' => $count,
      'average' => $count ? $total / $count : 0,
      'per_day' => $total / $days,
      'days' => $days,
      'by_channel' => $byChannel,
      'non_cash' => ['count' => (int) $nonCash->cnt, 'total' => (float) $nonCash->total],
    ];
  }

  /**
   * One page of the book, oldest first, with a running total that carries
   * across pages (opening = sum of every filtered row before this page).
   */
  public function page(int $schoolId, array $f, int $page): array
  {
    $base = $this->baseQuery($schoolId, $f);
    $total = (clone $base)->count();
    $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
    $page = min(max(1, $page), $lastPage);
    $offset = ($page - 1) * self::PER_PAGE;

    $rows = $this->selectRows(clone $base)
      ->orderBy('ss.transaction_date')->orderBy('ss.id')
      ->offset($offset)->limit(self::PER_PAGE)
      ->get();

    $opening = 0.0;
    if ($offset > 0 && $rows->isNotEmpty()) {
      $first = $rows->first();
      $opening = (float) (clone $base)
        ->where(function ($w) use ($first) {
          $w->where('ss.transaction_date', '<', $first->transaction_date)
            ->orWhere(function ($w2) use ($first) {
              $w2->where('ss.transaction_date', '=', $first->transaction_date)->where('ss.id', '<', $first->id);
            });
        })
        ->sum('ss.amount');
    }

    $running = $opening;
    $days = [];
    foreach ($rows as $r) {
      $running += (float) $r->amount;
      $r->running = $running;
      $r->class_label = $this->classLabel($r->class_level, $r->class_name);
      $r->channel_label = self::CHANNELS[$r->channel] ?? $r->channel;
      $r->memo = $this->memo($r);
      $day = substr($r->transaction_date, 0, 10);
      $days[$day] ??= ['date' => $day, 'rows' => [], 'subtotal' => 0.0, 'count' => 0];
      $days[$day]['rows'][] = $r;
      $days[$day]['subtotal'] += (float) $r->amount;
      $days[$day]['count']++;
    }

    return [
      'days' => array_values($days),
      'opening' => $opening,
      'closing' => $running,
      'page' => $page,
      'last_page' => $lastPage,
      'total_rows' => $total,
      'from_row' => $total ? $offset + 1 : 0,
      'to_row' => $offset + $rows->count(),
    ];
  }

  /** Streams every filtered row (for CSV). */
  public function cursor(int $schoolId, array $f)
  {
    return $this->selectRows($this->baseQuery($schoolId, $f))
      ->orderBy('ss.transaction_date')->orderBy('ss.id')
      ->cursor();
  }

  public function classLabel($level, $name): string
  {
    $map = [1 => 'Baby', 2 => 'Middle', 3 => 'Top', 4 => 'P1', 5 => 'P2', 6 => 'P3', 7 => 'P4', 8 => 'P5',
      9 => 'P6', 10 => 'P7', 11 => 'S1', 12 => 'S2', 13 => 'S3', 14 => 'S4', 15 => 'S5', 16 => 'S6'];
    $prefix = $map[$level] ?? null;
    if (!$name || in_array(strtolower(trim($name)), ['n/a', 'na', '-', 'none'], true)) return $prefix ?? '—';
    return $prefix && stripos($name, $prefix) === false ? "$prefix · $name" : $name;
  }

  /** Short, human memo: drop the boilerplate the mobile-money gateway puts in every narration. */
  public function memo(object $r): string
  {
    $text = trim((string) ($r->narration ?: $r->description ?: ''));
    if ($r->channel === 'mobile_money' && preg_match('/Phone:\s*([0-9+]+)/i', $text, $m)) {
      $phone = $m[1];
      $masked = strlen($phone) > 6 ? substr($phone, 0, 5) . str_repeat('•', max(0, strlen($phone) - 8)) . substr($phone, -3) : $phone;
      return 'From ' . $masked;
    }
    if ($r->channel === 'sacco' && preg_match('/Account:\s*(\S+)/i', $text, $m)) {
      return 'Sacco account ' . $m[1];
    }
    return $text === '' ? '—' : \Illuminate\Support\Str::limit($text, 70);
  }
}
