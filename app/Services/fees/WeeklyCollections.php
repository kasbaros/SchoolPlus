<?php

namespace App\Services\fees;

use App\Models\Term;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Money received in a term, bucketed by week, for the Fees collections chart.
 *
 * "Received" uses the same rule as the page's Paid / Collected figure
 * (FeesController::termLedgerByStudent): every credit on the term's statements
 * except brought-forward, excess moves and adjustment credits. So the bars
 * always add up to the Collected number above them.
 *
 * Weeks run Monday to Sunday, starting with the week the term starts in.
 * Money dated before the term starts goes in one "Before term" bucket, money
 * dated after it ends in one "After term" bucket.
 */
class WeeklyCollections
{
  private const NOT_RECEIVED = "reference LIKE 'TERM_INITIAL%' OR reference LIKE 'TERM_TRANSITION_%'"
    . " OR reference LIKE 'EXCESS_APPLICATION_%' OR reference LIKE 'EXCESS_USED_%'"
    . " OR reference LIKE 'FEES_ADJUSTMENT_%' OR reference LIKE 'BULK_FEES_ADJUSTMENT_%'"
    . " OR reference LIKE 'CUSTOM_ADJUSTMENT_%' OR reference LIKE 'FEES_STRUCTURE_ADJUSTMENT_%'"
    . " OR reference LIKE 'REVERSAL_%'";

  /**
   * @param  int[]  $studentIds  the students the page is showing (after its filters)
   * @return array{
   *   bars: list<array{key:string,label:string,title:string,amount:float,count:int,future:bool,now:bool}>,
   *   total: float, count: int, max: float, best: ?array, thisWeek: ?array, weeks: int
   * }
   */
  public function forTerm(Term $term, array $studentIds): array
  {
    $start = CarbonImmutable::parse($term->start_date)->startOfDay();
    $end = CarbonImmutable::parse($term->end_date)->endOfDay();
    $firstMonday = $start->startOfWeek(Carbon::MONDAY);
    $weeks = max(1, (int) floor($firstMonday->diffInDays($end) / 7) + 1);

    // Sum by day first (a term has ~100 days), then bucket in PHP.
    $byDay = [];
    foreach (array_chunk($studentIds, 2000) as $chunk) {
      $rows = DB::table('student_statements')
        ->where('term_id', $term->id)
        ->whereIn('student_id', $chunk)
        ->where('transaction_type', 'credit')
        ->whereRaw('NOT (' . self::NOT_RECEIVED . ')')
        ->selectRaw('DATE(COALESCE(transaction_date, created_at)) AS d, SUM(amount) AS amt, COUNT(*) AS n')
        ->groupBy('d')
        ->get();
      foreach ($rows as $r) {
        $byDay[$r->d]['amt'] = ($byDay[$r->d]['amt'] ?? 0) + (float) $r->amt;
        $byDay[$r->d]['n'] = ($byDay[$r->d]['n'] ?? 0) + (int) $r->n;
      }
    }

    $today = CarbonImmutable::today();
    $buckets = ['before' => ['amt' => 0.0, 'n' => 0], 'after' => ['amt' => 0.0, 'n' => 0]];
    for ($w = 1; $w <= $weeks; $w++) {
      $buckets[$w] = ['amt' => 0.0, 'n' => 0];
    }

    foreach ($byDay as $day => $v) {
      $d = CarbonImmutable::parse($day);
      if ($d->lt($start)) {
        $key = 'before';
      } elseif ($d->gt($end)) {
        $key = 'after';
      } else {
        $key = min($weeks, (int) floor($firstMonday->diffInDays($d) / 7) + 1);
      }
      $buckets[$key]['amt'] += $v['amt'];
      $buckets[$key]['n'] += $v['n'];
    }

    $bars = [];
    if ($buckets['before']['n'] > 0) {
      $bars[] = $this->bar('before', 'Before', 'Before the term started (before ' . $start->format('j M') . ')', $buckets['before']);
    }
    for ($w = 1; $w <= $weeks; $w++) {
      $from = $firstMonday->addWeeks($w - 1);
      $to = $from->addDays(6);
      $bar = $this->bar((string) $w, 'W' . $w, 'Week ' . $w . ' · ' . $from->format('j M') . ' – ' . $to->format('j M'), $buckets[$w]);
      $bar['future'] = $from->gt($today);
      $bar['now'] = $today->betweenIncluded($from, $to);
      $bars[] = $bar;
    }
    if ($buckets['after']['n'] > 0) {
      $bars[] = $this->bar('after', 'After', 'After the term ended (' . $end->format('j M') . ')', $buckets['after']);
    }

    $total = array_sum(array_column($bars, 'amount'));
    $count = array_sum(array_column($bars, 'count'));
    $max = $bars ? max(array_column($bars, 'amount')) : 0.0;

    $best = null;
    foreach ($bars as $b) {
      if (is_numeric($b['key']) && $b['amount'] > 0 && (!$best || $b['amount'] > $best['amount'])) {
        $best = $b;
      }
    }
    $thisWeek = collect($bars)->firstWhere('now', true);

    return compact('bars', 'total', 'count', 'max', 'best', 'thisWeek', 'weeks');
  }

  private function bar(string $key, string $label, string $title, array $bucket): array
  {
    return [
      'key' => $key,
      'label' => $label,
      'title' => $title,
      'amount' => round($bucket['amt'], 2),
      'count' => $bucket['n'],
      'future' => false,
      'now' => false,
    ];
  }
}
