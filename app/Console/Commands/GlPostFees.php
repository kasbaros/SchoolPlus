<?php

namespace App\Console\Commands;

use App\Models\GlSetting;
use App\Services\accounting\GlPostingService;
use Illuminate\Console\Command;

/**
 * Catch-up for the general ledger: posts every fee line from each school's start
 * date that is not in the books yet. Safe to run any time; nothing posts twice.
 */
class GlPostFees extends Command
{
  protected $signature = 'gl:post-fees {--school= : One school id (default: every school with the ledger on)} {--dry-run : Show what would post without writing}';

  protected $description = 'Post fee lines that are not in the general ledger yet';

  public function handle(GlPostingService $gl): int
  {
    if (!GlPostingService::available()) {
      $this->warn('The gl_settings table does not exist yet. Run the migration first.');
      return self::SUCCESS;
    }

    $schools = GlSetting::where('enabled', true)
      ->when($this->option('school'), fn ($q, $id) => $q->where('school_id', (int) $id))
      ->pluck('school_id');

    if ($schools->isEmpty()) {
      $this->info('No school has the ledger turned on' . ($this->option('school') ? ' for that id' : '') . '.');
      return self::SUCCESS;
    }

    $dry = (bool) $this->option('dry-run');
    foreach ($schools as $schoolId) {
      $r = $gl->postPending((int) $schoolId, $dry);
      $this->line(sprintf('<info>School %d</info>: %s %d %s, %d %s.', $schoolId, $dry ? 'would post' : 'posted', $r['posted'],
        $r['posted'] === 1 ? 'line' : 'lines', count($r['review']), count($r['review']) === 1 ? 'needs review' : 'need review'));

      if ($r['by_kind']) {
        $this->table(['Kind', 'Lines', 'Amount (UGX)'], collect($r['by_kind'])->map(fn ($v, $k) => [
          GlPostingService::KINDS[$k][0], $v['count'], number_format($v['amount']),
        ])->values()->all());
      }
      if ($dry && $r['by_account']) {
        ksort($r['by_account']);
        $this->table(['Account', 'Debit', 'Credit'], collect($r['by_account'])->map(fn ($v, $code) => [
          $code, number_format($v['dr'] ?? 0), number_format($v['cr'] ?? 0),
        ])->values()->all());
      }
      foreach (array_slice($r['review'], 0, 10) as $l) {
        $this->line(sprintf('  review: line %d, %s %s, %s, "%s"', $l->id, $l->transaction_type, number_format((float) $l->amount), $l->reference ?: '(no reference)', $l->description));
      }
    }

    return self::SUCCESS;
  }
}
