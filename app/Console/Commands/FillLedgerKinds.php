<?php

namespace App\Console\Commands;

use App\Models\StudentStatement;
use App\Support\LedgerKind;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Works out the kind of every ledger row (App\Support\LedgerKind).
 * Without --write it only counts them, so you can see what would be stored and
 * which rows are unrecognised. With --write it fills the kind column (added by
 * migration 2026_12_16_090000_add_kind_to_student_statements).
 */
class FillLedgerKinds extends Command
{
  protected $signature = 'ledger:fill-kinds
    {--write : Store the kinds (needs the kind column)}
    {--all : Recalculate rows that already have a kind}
    {--show-other=10 : How many unrecognised rows to list}';

  protected $description = 'Work out and (with --write) store the kind of every student ledger row';

  public function handle(): int
  {
    $write = (bool) $this->option('write');
    if ($write && !StudentStatement::hasKindColumn()) {
      $this->error('The kind column is not there yet. Run the migration first.');
      return self::FAILURE;
    }

    $counts = array_fill_keys(LedgerKind::ALL, ['debit' => 0, 'credit' => 0]);
    $others = [];
    $changed = 0;
    $showOther = (int) $this->option('show-other');

    $query = DB::table('student_statements')->select('id', 'transaction_type', 'reference', 'description');
    if ($write && !$this->option('all')) {
      $query->whereNull('kind');
    }

    $query->orderBy('id')->chunkById(2000, function ($rows) use (&$counts, &$others, &$changed, $write, $showOther) {
      $byKind = [];
      foreach ($rows as $r) {
        $kind = LedgerKind::classify((string) $r->transaction_type, $r->reference, $r->description);
        $side = $r->transaction_type === 'credit' ? 'credit' : 'debit';
        $counts[$kind][$side]++;
        $byKind[$kind][] = $r->id;
        if ($kind === LedgerKind::OTHER && count($others) < $showOther) {
          $others[] = [$r->id, $side, (string) $r->reference, mb_substr((string) $r->description, 0, 40)];
        }
      }
      if ($write) {
        foreach ($byKind as $kind => $ids) {
          $changed += DB::table('student_statements')->whereIn('id', $ids)->update(['kind' => $kind]);
        }
      }
    });

    $this->table(['Kind', 'Debits', 'Credits'], collect($counts)
      ->filter(fn ($c) => $c['debit'] + $c['credit'] > 0)
      ->map(fn ($c, $k) => [LedgerKind::LABELS[$k] . " ($k)", number_format($c['debit']), number_format($c['credit'])])
      ->values()->all());

    if ($others) {
      $this->warn('Unrecognised rows (first ' . count($others) . '):');
      $this->table(['Id', 'Side', 'Reference', 'Description'], $others);
    }

    $this->info($write ? "Stored the kind on {$changed} rows." : 'Counted only. Add --write to store the kinds.');
    return self::SUCCESS;
  }
}
