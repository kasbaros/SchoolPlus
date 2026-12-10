<?php

namespace App\Services\accounting;

use App\Models\Account;
use App\Models\GlSetting;
use App\Models\JournalEntry;
use App\Models\Receipt;
use App\Models\StudentStatement;
use App\Services\receipts\ReceiptService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Posts the fees side of the school to the general ledger.
 *
 * Every student statement line dated on or after the school's start date becomes
 * one journal entry (source "student_statement", numbered FE-000001…), so the
 * ledger can always be traced back to a student. Lines that only restate money
 * already counted (balances carried forward, earlier overpayments being applied)
 * are skipped; anything unrecognised is left for review rather than guessed.
 */
class GlPostingService
{
  public const SOURCE = 'student_statement';
  public const SPONSOR_SOURCE = 'sponsor_contribution';

  /** Sponsor payment method => payment role. */
  public const SPONSOR_METHODS = ['bank_transfer' => 'pay_bank', 'cheque' => 'pay_bank', 'cash' => 'pay_cash', 'mobile_money' => 'pay_mobile', 'other' => 'pay_other'];

  /** Account roles, their default account codes, and what they are for. */
  public const ROLES = [
    'receivable' => ['1100', 'Student fees receivable', 'What students owe'],
    'prepayments' => ['2100', 'Student prepayments', 'Students in credit (opening balances)'],
    'fee_income' => ['4010', 'Fee income', 'Term fees billed and fee-structure changes'],
    'other_fees' => ['4030', 'Other charges', 'Extra charges added by adjustment'],
    'waivers' => ['4100', 'Reliefs and aid', 'Reliefs, bursaries and financial aid'],
    'sponsor_funds' => ['2150', 'Sponsor funds held', 'Money from sponsors not yet given to students as aid'],
    'opening_equity' => ['3200', 'Opening balance difference', 'Balances brought in on the start date'],
    'pay_cash' => ['1010', 'Cash payments', 'Paid in cash at the desk'],
    'pay_bank' => ['1020', 'Bank deposits', 'Bank slips'],
    'pay_sacco' => ['1040', 'Paid at SACCO', 'SACCO counter payments'],
    'pay_msacco' => ['1040', 'MSACCO payments', 'MSACCO mobile payments'],
    'pay_bulk' => ['1020', 'Bulk uploads', 'Payments loaded from a spreadsheet'],
    'pay_other' => ['1010', 'Other payments', 'Payments of any other kind'],
    'pay_mobile' => ['1030', 'Mobile money', 'Sponsor payments sent by mobile money'],
  ];

  /** Kinds of line, with their effect on what the student owes (+1 raises it). */
  public const KINDS = [
    'billing' => ['Term fees', 1],
    'charge' => ['Extra charge', 1],
    'fee_reduction' => ['Fee structure reduction', -1],
    'waiver' => ['Relief', -1],
    'aid' => ['Financial aid', -1],
    'payment' => ['Payment', -1],
    'payment_reversal' => ['Cancelled payment', 1],
    'aid_reversal' => ['Financial aid reversed', 1],
    'sponsor_payment' => ['Sponsor payment', 0],
    'skip' => ['Not posted (already counted)', 0],
    'review' => ['Needs review', 0],
  ];

  private array $settings = [];
  private array $maps = [];

  public static function available(): bool
  {
    static $ok = false;

    return $ok = $ok || Schema::hasTable('gl_settings');
  }

  public function settings(int $schoolId): ?GlSetting
  {
    return $this->settings[$schoolId] ??= GlSetting::find($schoolId);
  }

  public function forgetCache(): void
  {
    $this->settings = [];
    $this->maps = [];
  }

  /** Whether a line for this school and date should be in the books. */
  public function isLive(int $schoolId, $date): bool
  {
    $s = $this->settings($schoolId);

    return $s && $s->enabled && $s->start_date && Carbon::parse($date)->toDateString() >= $s->start_date->toDateString();
  }

  /** role => account id, from the school's settings, falling back to the default codes. */
  public function accountMap(int $schoolId, ?array $overrides = null): array
  {
    if ($overrides === null && isset($this->maps[$schoolId])) {
      return $this->maps[$schoolId];
    }
    $byCode = Account::forSchool($schoolId)->where('is_active', true)->pluck('id', 'code');
    $saved = $overrides ?? ($this->settings($schoolId)?->accounts ?? []);
    $map = [];
    foreach (self::ROLES as $role => [$code]) {
      $id = (int) ($saved[$role] ?? 0);
      $map[$role] = $id ?: ($byCode[$code] ?? null);
    }

    return $overrides === null ? ($this->maps[$schoolId] = $map) : $map;
  }

  /** Roles whose account is missing, so posting cannot start. */
  public function missingRoles(int $schoolId, ?array $overrides = null): array
  {
    $postable = app(JournalService::class)->postableAccounts($schoolId)->pluck('id')->all();

    return array_keys(array_filter($this->accountMap($schoolId, $overrides), fn ($id) => !$id || !in_array($id, $postable, true)));
  }

  /**
   * What a statement line is, for the books.
   *
   * @return array{0:string, 1:?string} [kind, payment method or null]
   */
  public function classify(object $line): array
  {
    $ref = strtoupper(trim((string) $line->reference));
    $credit = $line->transaction_type === 'credit';
    $desc = strtolower(trim((string) $line->description . ' ' . $line->narration));
    $category = (string) ($line->category ?? '');

    // Restatements of money already in the books.
    foreach (['TERM_TRANSITION', 'EXCESS_APPLICATION', 'EXCESS_USED_', 'EXCESS_CREATED_', 'PRE_TERM_PAYMENTS'] as $p) {
      if (str_starts_with($ref, $p)) {
        return ['skip', null];
      }
    }
    if (str_contains($ref, 'CARRIED_FORWARD') || str_contains($desc, 'balance carried forward from previous term') || str_contains($desc, 'excess amount applied')) {
      return ['skip', null];
    }

    if (preg_match('/^REVERSAL_\d+_PAYMENT$/', $ref)) {
      return [$credit ? 'review' : 'payment_reversal', null];
    }

    if (!$credit && (str_starts_with($ref, 'REV-AID-') || str_starts_with($ref, 'REV-AID_'))) {
      return ['aid_reversal', null];
    }

    if (!$credit) {
      return match (true) {
        str_starts_with($ref, 'TERM_FEES_'), str_starts_with($ref, 'TERM_INITIAL'), str_starts_with($ref, 'BULK_UPLOAD_FEES'),
        str_starts_with($ref, 'FEES RECORDED AFTER'), str_starts_with($ref, 'FEES_STRUCTURE_ADJUSTMENT'),
        (bool) preg_match('#^TERM_?[^/]*/FEES/#', $ref) => ['billing', null],
        str_starts_with($ref, 'BULK_FEES_ADJUSTMENT'), str_starts_with($ref, 'BULK_ADJUSTMENT_CUSTOM'),
        str_starts_with($ref, 'CUSTOM_ADJUSTMENT_'), str_starts_with($ref, 'FEES_ADJUSTMENT_'),
        $ref === '' && in_array($category, ['fee_charge', 'adjustment', 'other', ''], true) => ['charge', null],
        default => ['review', null],
      };
    }

    // Credits.
    if (str_starts_with($ref, 'AID-') || str_starts_with($ref, 'AID_') || $category === 'scholarship') {
      return ['aid', null];
    }
    if (str_starts_with($ref, 'FEES_STRUCTURE_ADJUSTMENT')) {
      return ['fee_reduction', null];
    }
    foreach (['BULK_FEES_ADJUSTMENT', 'BULK_ADJUSTMENT_CUSTOM', 'CUSTOM_ADJUSTMENT_', 'FEES_ADJUSTMENT_'] as $p) {
      if (str_starts_with($ref, $p)) {
        return ['waiver', null];
      }
    }
    if ($ref === '' && str_contains($desc, 'reduction')) {
      return ['waiver', null];
    }

    $base = preg_replace('/_EXCESS$/', '', $ref);
    if ($base === '') {
      // A few desk payments were saved without a reference; the description names the method.
      $hint = strtoupper((string) $line->description);
      foreach (['CASH' => 'cash', 'BANK' => 'bank', 'SACCO' => 'sacco'] as $word => $method) {
        if (str_contains($hint, $word)) {
          return ['payment', $method];
        }
      }

      return ['review', null];
    }
    if (!ReceiptService::looksLikePayment($base)) {
      return ['review', null];
    }

    return ['payment', $this->methodFor($line, $base)];
  }

  /** Post one statement line. Returns the entry, or null when the line does not post. */
  public function postLine(StudentStatement $line, ?int $userId = null, ?string $studentLabel = null): ?JournalEntry
  {
    $schoolId = (int) $line->school_id;
    if (!$this->isLive($schoolId, $line->transaction_date) || (float) $line->amount <= 0) {
      return null;
    }
    $existing = JournalEntry::forSchool($schoolId)->where('source_type', self::SOURCE)->where('source_id', $line->id)->first();
    if ($existing) {
      return $existing;
    }

    [$kind, $method] = $this->classify($line);
    if ($kind === 'skip' || $kind === 'review') {
      return null;
    }
    if ($kind === 'payment_reversal') {
      return $this->postPaymentReversal($line, $userId, $studentLabel);
    }

    $map = $this->accountMap($schoolId);
    $amount = round((float) $line->amount, 2);
    [$dr, $cr] = match ($kind) {
      'billing' => [$map['receivable'], $map['fee_income']],
      'charge' => [$map['receivable'], $map['other_fees']],
      'fee_reduction' => [$map['fee_income'], $map['receivable']],
      'waiver', 'aid' => [$map['waivers'], $map['receivable']],
      'aid_reversal' => [$map['receivable'], $map['waivers']],
      'payment' => [$map['pay_' . $method] ?? $map['pay_other'], $map['receivable']],
    };
    // Aid paid for by a sponsor uses up that sponsor's held money instead of being the school's own cost.
    $sponsorId = null;
    if (($kind === 'aid' || $kind === 'aid_reversal') && ($sponsorId = $this->sponsorForAidLine($line))) {
      $kind === 'aid' ? $dr = $map['sponsor_funds'] : $cr = $map['sponsor_funds'];
    }
    if (!$dr || !$cr) {
      throw new RuntimeException('An account for ' . self::KINDS[$kind][0] . ' is not set in the ledger settings.');
    }

    return $this->write($line, $kind, $dr, $cr, $amount, $userId, $studentLabel, $sponsorId);
  }

  /** Safe wrapper for the automatic hook: never lets the ledger stop a fee from being saved. */
  public function postQuietly(StudentStatement $line): void
  {
    try {
      if (self::available()) {
        $this->postLine($line, auth()->id());
      }
    } catch (\Throwable $e) {
      Log::warning('GL posting skipped for statement ' . $line->id . ': ' . $e->getMessage());
    }
  }

  /**
   * Post every line from the start date that is not in the books yet.
   *
   * @return array{posted:int, by_kind:array, by_account:array, review:array}
   */
  public function postPending(int $schoolId, bool $dryRun = false, ?int $userId = null): array
  {
    $s = $this->settings($schoolId);
    if (!$s || !$s->start_date) {
      throw new RuntimeException('The ledger has not been started for this school.');
    }

    $out = ['posted' => 0, 'by_kind' => [], 'by_account' => [], 'review' => []];
    $names = $this->studentNames($schoolId);
    $map = $this->accountMap($schoolId);
    $codes = Account::forSchool($schoolId)->pluck('code', 'id');

    $this->pendingQuery($schoolId, $s->start_date->toDateString())
      ->chunkById(500, function ($lines) use (&$out, $dryRun, $userId, $names, $map, $codes) {
        foreach ($lines as $line) {
          [$kind, $method] = $this->classify($line);
          if ($kind === 'skip') {
            continue;
          }
          if ($kind === 'review') {
            $out['review'][] = $line;
            continue;
          }
          $amt = round((float) $line->amount, 2);
          $out['by_kind'][$kind] = ($out['by_kind'][$kind] ?? ['count' => 0, 'amount' => 0.0]);
          $out['by_kind'][$kind]['count']++;
          $out['by_kind'][$kind]['amount'] += $amt;

          if ($dryRun) {
            [$dr, $cr] = $this->sides($kind, $method, $map);
            foreach ([[$dr, 'dr'], [$cr, 'cr']] as [$acc, $side]) {
              $code = $codes[$acc] ?? '?';
              $out['by_account'][$code][$side] = ($out['by_account'][$code][$side] ?? 0) + $amt;
            }
            $out['posted']++;
            continue;
          }

          DB::transaction(function () use ($line, $userId, $names, &$out) {
            if ($this->postLine($line, $userId, $names[$line->student_id] ?? null)) {
              $out['posted']++;
            }
          });
        }
      });

    // Sponsor payments from the start date.
    foreach ($this->pendingSponsorPayments($schoolId, $s->start_date->toDateString()) as $c) {
      $out['by_kind']['sponsor_payment'] = ($out['by_kind']['sponsor_payment'] ?? ['count' => 0, 'amount' => 0.0]);
      $out['by_kind']['sponsor_payment']['count']++;
      $out['by_kind']['sponsor_payment']['amount'] += (float) $c->amount;
      if (!$dryRun && DB::transaction(fn () => $this->postSponsorPayment($c, $userId))) {
        $out['posted']++;
      } elseif ($dryRun) {
        $out['posted']++;
      }
    }

    if (!$dryRun) {
      $s->forceFill(['last_swept_at' => now()])->save();
    }

    return $out;
  }

  /** Statement lines from the start date with no journal entry yet. */
  public function pendingQuery(int $schoolId, string $from)
  {
    return StudentStatement::withoutGlobalScopes()
      ->where('student_statements.school_id', $schoolId)
      ->whereDate('transaction_date', '>=', $from)
      ->where('amount', '>', 0)
      ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('journal_entries as je')
        ->where('je.school_id', $schoolId)->where('je.source_type', self::SOURCE)->whereColumn('je.source_id', 'student_statements.id'))
      ->orderBy('id');
  }

  /**
   * Opening balances on the start date, worked back from today's balances: each
   * student's balance now, less everything that will post from the start date on.
   * Balances are recalculated first, because a stored balance can lag behind the
   * statement (for example after a new term was billed); $persist saves them.
   */
  public function openingPreview(int $schoolId, string $start, bool $persist = false): array
  {
    $effect = [];
    $review = 0;
    StudentStatement::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereDate('transaction_date', '>=', $start)->where('amount', '>', 0)
      ->select(['id', 'student_id', 'transaction_type', 'reference', 'description', 'narration', 'category', 'amount'])
      ->chunkById(2000, function ($lines) use (&$effect, &$review) {
        foreach ($lines as $l) {
          [$kind] = $this->classify($l);
          if ($kind === 'review') {
            $review++;
          }
          $effect[$l->student_id] = ($effect[$l->student_id] ?? 0) + self::KINDS[$kind][1] * (float) $l->amount;
        }
      });

    $owed = 0.0;
    $credit = 0.0;
    $students = 0;
    [$fresh, $stale] = $this->freshBalances($schoolId, $persist);
    foreach ($fresh as $id => $balance) {
      $open = round($balance - ($effect[$id] ?? 0), 2);
      if ($open > 0.5) {
        $owed += $open;
        $students++;
      } elseif ($open < -0.5) {
        $credit += -$open;
        $students++;
      }
    }

    return ['receivable' => round($owed, 2), 'prepayments' => round($credit, 2), 'students' => $students, 'review' => $review,
      'sponsors' => $this->sponsorOpening($schoolId, $start),
      'stale' => count($stale), 'stale_net' => round(array_sum($stale), 2)];
  }

  /**
   * Start the books: save the settings, post the opening entry, then post every
   * fee line from the start date. All in one transaction.
   *
   * @param array<string, float> $cash role => balance for pay_* asset accounts (by account id)
   */
  public function start(int $schoolId, string $start, array $accounts, array $cashByAccount, int $userId): array
  {
    if ($this->settings($schoolId)?->enabled) {
      throw new RuntimeException('The ledger is already running for this school.');
    }
    if ($missing = $this->missingRoles($schoolId, $accounts)) {
      throw new RuntimeException('Choose an account for: ' . implode(', ', array_map(fn ($r) => self::ROLES[$r][1], $missing)) . '.');
    }

    return DB::transaction(function () use ($schoolId, $start, $accounts, $cashByAccount, $userId) {
      $setting = GlSetting::updateOrCreate(['school_id' => $schoolId], [
        'enabled' => true, 'start_date' => $start, 'accounts' => $accounts, 'enabled_at' => now(), 'enabled_by' => $userId,
      ]);
      $this->forgetCache();
      $map = $this->accountMap($schoolId);

      $opening = $this->openingPreview($schoolId, $start, true);
      $lines = [];
      $add = function ($account, $debit, $credit, $memo) use (&$lines) {
        if (round($debit, 2) == 0 && round($credit, 2) == 0) {
          return;
        }
        $lines[] = ['line_no' => count($lines) + 1, 'account_id' => $account, 'debit' => round($debit, 2), 'credit' => round($credit, 2), 'memo' => $memo];
      };
      $add($map['receivable'], $opening['receivable'], 0, 'Owed by students on the start date');
      $add($map['prepayments'], 0, $opening['prepayments'], 'Students in credit on the start date');
      foreach ($cashByAccount as $accountId => $amount) {
        $amount = round((float) $amount, 2);
        $add((int) $accountId, max($amount, 0), max(-$amount, 0), 'Balance on the start date');
      }
      foreach ($opening['sponsors'] as $sp) {
        if (abs($sp['held']) > 0.5) {
          $add($map['sponsor_funds'], max(-$sp['held'], 0), max($sp['held'], 0), 'Held for ' . $sp['name'] . ' on the start date');
          $lines[count($lines) - 1]['sponsor_id'] = $sp['id'];
        }
      }
      $dr = array_sum(array_column($lines, 'debit'));
      $cr = array_sum(array_column($lines, 'credit'));
      $add($map['opening_equity'], max($cr - $dr, 0), max($dr - $cr, 0), 'Difference: the school\'s accumulated fund on the start date');

      if (count($lines) >= 2) {
        $entry = JournalEntry::create([
          'school_id' => $schoolId,
          'entry_no' => app(JournalService::class)->nextNumber($schoolId),
          'entry_date' => $start,
          'term_id' => app(JournalService::class)->termFor($schoolId, $start)?->id,
          'memo' => 'Opening balances',
          'source_type' => 'opening',
          'source_id' => $schoolId,
          'status' => 'posted',
          'total' => max(array_sum(array_column($lines, 'debit')), array_sum(array_column($lines, 'credit'))),
          'posted_at' => now(),
          'posted_by' => $userId,
          'created_by' => $userId,
        ]);
        $entry->lines()->createMany($lines);
        $setting->update(['opening_entry_id' => $entry->id]);
      }

      $result = $this->postPending($schoolId, false, $userId);

      return ['opening' => $opening, 'posted' => $result['posted'], 'review' => count($result['review'])];
    });
  }

  /**
   * Do the books agree with the student statements? Compares what the ledger says
   * students owe (receivable less prepayments, every posted entry) with the total
   * of today's student balances.
   */
  public function check(int $schoolId): ?array
  {
    $s = $this->settings($schoolId);
    if (!$s || !$s->enabled) {
      return null;
    }
    $map = $this->accountMap($schoolId);
    $ledger = (float) DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
      ->where('e.school_id', $schoolId)->where('e.status', 'posted')
      ->whereIn('l.account_id', array_filter([$map['receivable'], $map['prepayments']]))
      ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS net')->value('net');
    $students = array_sum($this->balances($schoolId));
    $pending = 0;
    $this->pendingQuery($schoolId, $s->start_date->toDateString())
      ->select(['id', 'transaction_type', 'reference', 'description', 'narration', 'category'])
      ->chunkById(2000, function ($lines) use (&$pending) {
        foreach ($lines as $l) {
          $pending += $this->classify($l)[0] !== 'skip' ? 1 : 0;
        }
      });

    $pending += $this->pendingSponsorPayments($schoolId, $s->start_date->toDateString())->count();

    return [
      'ledger' => round($ledger, 2),
      'students' => round($students, 2),
      'difference' => round($ledger - $students, 2),
      'pending' => $pending,
      'sponsors' => $this->sponsorCheck($schoolId),
    ];
  }

  /** Lines from the start date that were not posted because they need a person to look at them. */
  public function reviewLines(int $schoolId, int $limit = 50): array
  {
    $s = $this->settings($schoolId);
    if (!$s || !$s->start_date) {
      return [];
    }
    $out = [];
    $this->pendingQuery($schoolId, $s->start_date->toDateString())->chunkById(1000, function ($lines) use (&$out, $limit) {
      foreach ($lines as $l) {
        if ($this->classify($l)[0] === 'review') {
          $out[] = $l;
          if (count($out) >= $limit) {
            return false;
          }
        }
      }
    });

    return $out;
  }

  // ------------------------------------------------------------------------

  /** Post one sponsor payment: the money arrives, and is held for the sponsor's students. */
  public function postSponsorPayment(\App\Models\SponsorContribution $c, ?int $userId = null): ?JournalEntry
  {
    $schoolId = (int) $c->school_id;
    if ($c->contribution_type !== 'payment' || (float) $c->amount <= 0 || !$this->isLive($schoolId, $c->contribution_date)) {
      return null;
    }
    $existing = JournalEntry::forSchool($schoolId)->where('source_type', self::SPONSOR_SOURCE)->where('source_id', $c->id)->first();
    if ($existing) {
      return $existing;
    }
    $map = $this->accountMap($schoolId);
    $dr = $map[self::SPONSOR_METHODS[$c->payment_method] ?? 'pay_other'] ?? $map['pay_other'];
    $cr = $map['sponsor_funds'];
    if (!$dr || !$cr) {
      throw new RuntimeException('Choose the accounts for sponsor payments in the ledger settings.');
    }
    $sponsor = DB::table('financial_aid_sponsors')->where('id', $c->sponsor_id)->value('name') ?? 'Sponsor #' . $c->sponsor_id;
    $amount = round((float) $c->amount, 2);
    $date = Carbon::parse($c->contribution_date)->toDateString();

    $entry = JournalEntry::create([
      'school_id' => $schoolId,
      'entry_no' => $this->nextNumber($schoolId),
      'entry_date' => $date,
      'term_id' => $c->term_id ?: app(JournalService::class)->termFor($schoolId, $date)?->id,
      'memo' => mb_substr('Sponsor payment: ' . $sponsor . ($c->description ? ' — ' . $c->description : ''), 0, 255),
      'reference' => $c->reference_number ? mb_substr((string) $c->reference_number, 0, 60) : null,
      'source_type' => self::SPONSOR_SOURCE,
      'source_id' => $c->id,
      'status' => 'posted',
      'total' => $amount,
      'posted_at' => now(),
      'posted_by' => $userId,
      'created_by' => $userId,
    ]);
    $entry->lines()->createMany([
      ['line_no' => 1, 'account_id' => $dr, 'debit' => $amount, 'credit' => 0, 'sponsor_id' => $c->sponsor_id, 'memo' => 'Received from ' . $sponsor],
      ['line_no' => 2, 'account_id' => $cr, 'debit' => 0, 'credit' => $amount, 'sponsor_id' => $c->sponsor_id, 'memo' => 'Held for ' . $sponsor],
    ]);

    return $entry;
  }

  public function postSponsorQuietly(\App\Models\SponsorContribution $c): void
  {
    try {
      if (self::available()) {
        $this->postSponsorPayment($c, auth()->id());
      }
    } catch (\Throwable $e) {
      Log::warning('GL posting skipped for sponsor contribution ' . $c->id . ': ' . $e->getMessage());
    }
  }

  /** The sponsor paying for an aid line (AID-{award}-… or REV-AID-{award}-…), or null for the school's own bursary. */
  public function sponsorForAidLine(object $line): ?int
  {
    if (!preg_match('/^(?:REV-)?AID[-_](\d+)/i', (string) $line->reference, $m)) {
      return null;
    }
    $sponsorId = DB::table('student_financial_aid as a')->join('financial_aid_programs as p', 'p.id', '=', 'a.financial_aid_program_id')
      ->where('a.id', (int) $m[1])->value('p.sponsor_id');

    return $sponsorId ? (int) $sponsorId : null;
  }

  private function pendingSponsorPayments(int $schoolId, string $from)
  {
    return \App\Models\SponsorContribution::withoutGlobalScopes()->where('school_id', $schoolId)->where('contribution_type', 'payment')
      ->whereDate('contribution_date', '>=', $from)->where('amount', '>', 0)
      ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('journal_entries as je')
        ->where('je.school_id', $schoolId)->where('je.source_type', self::SPONSOR_SOURCE)->whereColumn('je.source_id', 'sponsor_contributions.id'))
      ->orderBy('id')->get();
  }

  /**
   * Each sponsor's money still held on the start date: paid in before it, less
   * their aid applied to students before it (net of reversals).
   */
  private function sponsorOpening(int $schoolId, string $start): array
  {
    $out = [];
    foreach (DB::table('financial_aid_sponsors')->where('school_id', $schoolId)->get(['id', 'name']) as $sp) {
      $out[$sp->id] = ['id' => (int) $sp->id, 'name' => $sp->name, 'held' => 0.0];
    }
    foreach (DB::table('sponsor_contributions')->where('school_id', $schoolId)->where('contribution_type', 'payment')
      ->whereDate('contribution_date', '<', $start)->groupBy('sponsor_id')->selectRaw('sponsor_id, SUM(amount) amt')->get() as $r) {
      if (isset($out[$r->sponsor_id])) {
        $out[$r->sponsor_id]['held'] += (float) $r->amt;
      }
    }
    StudentStatement::withoutGlobalScopes()->where('school_id', $schoolId)->whereDate('transaction_date', '<', $start)
      ->where(fn ($q) => $q->where('reference', 'like', 'AID-%')->orWhere('reference', 'like', 'REV-AID-%'))
      ->get(['id', 'reference', 'transaction_type', 'amount'])
      ->each(function ($l) use (&$out) {
        $sid = $this->sponsorForAidLine($l);
        if ($sid && isset($out[$sid])) {
          $out[$sid]['held'] += ($l->transaction_type === 'credit' ? -1 : 1) * (float) $l->amount;
        }
      });

    return array_values(array_filter($out, fn ($sp) => abs($sp['held']) > 0.5));
  }

  /** Per sponsor: money held according to the ledger vs the aid module (received − disbursed). */
  public function sponsorCheck(int $schoolId): array
  {
    $map = $this->accountMap($schoolId);
    $ledger = $map['sponsor_funds'] ? DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
      ->where('e.school_id', $schoolId)->where('e.status', 'posted')->where('l.account_id', $map['sponsor_funds'])
      ->groupBy('l.sponsor_id')->selectRaw('l.sponsor_id, SUM(l.credit - l.debit) held')->pluck('held', 'sponsor_id') : collect();

    return DB::table('financial_aid_sponsors')->where('school_id', $schoolId)->orderBy('name')
      ->get(['id', 'name', 'total_received', 'total_disbursed'])
      ->map(fn ($sp) => [
        'id' => (int) $sp->id,
        'name' => $sp->name,
        'ledger' => round((float) ($ledger[$sp->id] ?? 0), 2),
        'aid_module' => round((float) $sp->total_received - (float) $sp->total_disbursed, 2),
      ])->map(fn ($r) => $r + ['difference' => round($r['ledger'] - $r['aid_module'], 2)])
      ->filter(fn ($r) => abs($r['ledger']) > 0.5 || abs($r['aid_module']) > 0.5)->values()->all();
  }


  private function postPaymentReversal(StudentStatement $line, ?int $userId, ?string $studentLabel): ?JournalEntry
  {
    preg_match('/^REVERSAL_(\d+)_PAYMENT$/', strtoupper((string) $line->reference), $m);
    $original = JournalEntry::forSchool((int) $line->school_id)->where('source_type', self::SOURCE)->where('source_id', (int) $m[1])->first();

    if ($original) {
      // Mirror the payment's entry, linked to this reversal line so it posts once.
      $original->loadMissing('lines');
      $date = max(Carbon::parse($line->transaction_date)->toDateString(), $original->entry_date->toDateString());
      $entry = JournalEntry::create([
        'school_id' => $original->school_id,
        'entry_no' => $this->nextNumber((int) $original->school_id),
        'entry_date' => $date,
        'term_id' => $line->term_id ?: $original->term_id,
        'memo' => mb_substr('Cancelled payment: reversal of ' . $original->entry_no . ' — ' . preg_replace('/^Payment: /', '', $original->memo), 0, 255),
        'reference' => $line->reference,
        'source_type' => self::SOURCE,
        'source_id' => $line->id,
        'status' => 'posted',
        'total' => $original->total,
        'reverses_id' => $original->id,
        'posted_at' => now(),
        'posted_by' => $userId,
        'created_by' => $userId,
      ]);
      $entry->lines()->createMany($original->lines->map(fn ($l) => [
        'line_no' => $l->line_no, 'account_id' => $l->account_id, 'debit' => $l->credit, 'credit' => $l->debit,
        'student_id' => $l->student_id, 'sponsor_id' => $l->sponsor_id, 'memo' => 'Cancelled payment',
      ])->all());
      $original->update(['reversed_by_id' => $entry->id]);

      return $entry;
    }

    // The payment came before the books started: undo it against cash directly.
    $paid = StudentStatement::withoutGlobalScopes()->find((int) $m[1]);
    [, $method] = $paid ? $this->classify($paid) : [null, 'other'];
    $map = $this->accountMap((int) $line->school_id);

    return $this->write($line, 'payment_reversal', $map['receivable'], $map['pay_' . ($method ?? 'other')] ?? $map['pay_other'], round((float) $line->amount, 2), $userId, $studentLabel);
  }

  private function write(StudentStatement $line, string $kind, int $dr, int $cr, float $amount, ?int $userId, ?string $studentLabel, ?int $sponsorId = null): JournalEntry
  {
    $schoolId = (int) $line->school_id;
    $studentLabel ??= $this->studentNames($schoolId, (int) $line->student_id)[$line->student_id] ?? 'Student #' . $line->student_id;
    $what = self::KINDS[$kind][0];
    $detail = trim((string) $line->description);
    $memo = mb_substr($what . ': ' . $studentLabel . ($detail !== '' && strcasecmp($detail, (string) $line->reference) !== 0 ? ' — ' . $detail : ''), 0, 255);
    $date = Carbon::parse($line->transaction_date)->toDateString();

    $entry = JournalEntry::create([
      'school_id' => $schoolId,
      'entry_no' => $this->nextNumber($schoolId),
      'entry_date' => $date,
      'term_id' => $line->term_id ?: app(JournalService::class)->termFor($schoolId, $date)?->id,
      'memo' => $memo,
      'reference' => $line->reference ? mb_substr((string) $line->reference, 0, 60) : null,
      'source_type' => self::SOURCE,
      'source_id' => $line->id,
      'status' => 'posted',
      'total' => $amount,
      'posted_at' => now(),
      'posted_by' => $userId,
      'created_by' => $userId,
    ]);
    $entry->lines()->createMany([
      ['line_no' => 1, 'account_id' => $dr, 'debit' => $amount, 'credit' => 0, 'student_id' => $line->student_id, 'sponsor_id' => $sponsorId, 'memo' => $what],
      ['line_no' => 2, 'account_id' => $cr, 'debit' => 0, 'credit' => $amount, 'student_id' => $line->student_id, 'sponsor_id' => $sponsorId, 'memo' => $what],
    ]);

    return $entry;
  }

  private function sides(string $kind, ?string $method, array $map): array
  {
    return match ($kind) {
      'billing' => [$map['receivable'], $map['fee_income']],
      'charge' => [$map['receivable'], $map['other_fees']],
      'fee_reduction' => [$map['fee_income'], $map['receivable']],
      'waiver', 'aid' => [$map['waivers'], $map['receivable']],
      'aid_reversal' => [$map['receivable'], $map['waivers']],
      'payment' => [$map['pay_' . $method] ?? $map['pay_other'], $map['receivable']],
      'payment_reversal' => [$map['receivable'], $map['pay_other']],
    };
  }

  private function methodFor(object $line, string $base): string
  {
    $receipt = Schema::hasTable('receipts') && isset($line->id)
      ? Receipt::where('statement_id', $line->id)->orWhere('excess_statement_id', $line->id)->value('method')
      : null;
    if ($receipt) {
      return $receipt;
    }
    if (str_starts_with($base, 'MSACCO')) {
      return 'msacco';
    }

    return app(ReceiptService::class)->methodFromReference($base, '');
  }

  private function nextNumber(int $schoolId): string
  {
    $last = JournalEntry::forSchool($schoolId)->lockForUpdate()->where('entry_no', 'like', 'FE-%')
      ->orderByRaw('CAST(SUBSTRING(entry_no, 4) AS UNSIGNED) DESC')->value('entry_no');

    return 'FE-' . str_pad((string) ($last ? ((int) substr($last, 3)) + 1 : 1), 6, '0', STR_PAD_LEFT);
  }

  /** student id => "Name (code)" for one school, or one student. */
  private function studentNames(int $schoolId, ?int $only = null): array
  {
    return DB::table('students')->where('school_id', $schoolId)->when($only, fn ($q) => $q->where('id', $only))
      ->selectRaw("id, TRIM(CONCAT_WS(' ', first_name, surname, CONCAT('(', student_code, ')'))) AS label")
      ->pluck('label', 'id')->all();
  }

  /**
   * Every student's balance as the fee calculation works it out for the current
   * term, and how much each stored balance was off by. Without $persist the
   * recalculation is rolled back, so nothing changes.
   *
   * @return array{0: array<int, float>, 1: array<int, float>}
   */
  public function freshBalances(int $schoolId, bool $persist = false): array
  {
    $before = $this->balances($schoolId);
    $term = \App\Models\Term::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_current', 1)->first();
    if (!$term) {
      return [$before, []];
    }

    $fees = app(\App\Services\fees\FeesCalculationService::class);
    DB::beginTransaction();
    try {
      foreach (\App\Models\Student::withoutGlobalScopes()->where('school_id', $schoolId)->cursor() as $student) {
        try {
          $fees->calculateTermFees($student, $term);
        } catch (\Throwable $e) {
          Log::warning('GL opening: could not recalculate student ' . $student->id . ': ' . $e->getMessage());
        }
      }
      $after = $this->balances($schoolId);
      $persist ? DB::commit() : DB::rollBack();
    } catch (\Throwable $e) {
      DB::rollBack();
      throw $e;
    }

    $stale = [];
    foreach ($after as $id => $v) {
      if (abs($v - ($before[$id] ?? 0)) > 0.5) {
        $stale[$id] = $v - ($before[$id] ?? 0);
      }
    }

    return [$after, $stale];
  }

  /** student id => headline balance (what they owe; negative = in credit). */
  private function balances(int $schoolId): array
  {
    // Every student, including ones who have left: their lines are in the books too.
    return DB::table('students')->where('school_id', $schoolId)
      ->pluck('fees_balance', 'id')->map(fn ($v) => (float) $v)->all();
  }
}
