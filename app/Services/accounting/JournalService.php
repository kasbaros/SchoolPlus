<?php

namespace App\Services\accounting;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Term;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Double-entry journal.
 *
 * Rules: an entry needs two or more lines, each line carries a debit or a credit
 * (never both), debits equal credits, and only active leaf accounts take postings.
 * Drafts may be edited or deleted. Posted entries are immutable: a mistake is
 * undone by posting a reversing entry that swaps every debit and credit.
 */
class JournalService
{
  public const PER_PAGE = 30;

  /** Accounts that may take postings: active and with no active children. */
  public function postableAccounts(int $schoolId): Collection
  {
    $parents = Account::forSchool($schoolId)->whereNotNull('parent_id')->pluck('parent_id')->unique()->all();

    return Account::forSchool($schoolId)
      ->where('is_active', true)
      ->whereNotIn('id', $parents)
      ->orderBy('code')
      ->get(['id', 'code', 'name', 'type', 'normal_balance']);
  }

  /**
   * Normalise and check submitted lines. Returns the clean lines and totals.
   *
   * @param array<int, array{account_id:mixed, debit:mixed, credit:mixed, memo:mixed}> $lines
   */
  public function validateLines(int $schoolId, array $lines, bool $forPosting): array
  {
    $postable = $this->postableAccounts($schoolId)->keyBy('id');
    $clean = [];
    $errors = [];

    foreach (array_values($lines) as $i => $line) {
      $debit = $this->money($line['debit'] ?? null);
      $credit = $this->money($line['credit'] ?? null);
      $accountId = (int) ($line['account_id'] ?? 0);
      $memo = trim((string) ($line['memo'] ?? ''));

      // A completely empty row is ignored, so the form can keep spare rows.
      if (!$accountId && $debit == 0 && $credit == 0 && $memo === '') {
        continue;
      }

      $n = count($clean) + 1;
      if (!$accountId) {
        $errors["lines.$i.account_id"] = "Line $n: choose an account.";
      } elseif (!$postable->has($accountId)) {
        $errors["lines.$i.account_id"] = "Line $n: that account is a heading or inactive, so it cannot take postings.";
      }
      if ($debit < 0 || $credit < 0) {
        $errors["lines.$i.debit"] = "Line $n: amounts cannot be negative.";
      } elseif ($debit > 0 && $credit > 0) {
        $errors["lines.$i.debit"] = "Line $n: enter a debit or a credit, not both.";
      } elseif ($debit == 0 && $credit == 0) {
        $errors["lines.$i.debit"] = "Line $n: enter an amount.";
      }

      $clean[] = [
        'line_no' => $n,
        'account_id' => $accountId,
        'debit' => $debit,
        'credit' => $credit,
        'memo' => $memo === '' ? null : mb_substr($memo, 0, 255),
      ];
    }

    $debits = round(array_sum(array_column($clean, 'debit')), 2);
    $credits = round(array_sum(array_column($clean, 'credit')), 2);

    if (count($clean) < 2) {
      $errors['lines'] = 'An entry needs at least two lines.';
    } elseif ($forPosting && $debits !== $credits) {
      $errors['lines'] = 'Debits (' . number_format($debits) . ') and credits (' . number_format($credits)
        . ') must be equal before the entry can be posted.';
    }

    if ($errors) {
      throw ValidationException::withMessages($errors);
    }

    return ['lines' => $clean, 'debits' => $debits, 'credits' => $credits];
  }

  /** Create or update a draft, optionally posting it in the same step. */
  public function saveDraft(int $schoolId, int $userId, array $data, ?JournalEntry $entry = null, bool $post = false): JournalEntry
  {
    if ($entry && !$entry->isDraft()) {
      throw ValidationException::withMessages(['entry' => 'Only drafts can be edited. Reverse a posted entry instead.']);
    }

    $checked = $this->validateLines($schoolId, $data['lines'] ?? [], $post);
    $date = Carbon::parse($data['entry_date'])->toDateString();

    return DB::transaction(function () use ($schoolId, $userId, $data, $entry, $post, $checked, $date) {
      $attrs = [
        'entry_date' => $date,
        'term_id' => $this->termFor($schoolId, $date)?->id,
        'memo' => mb_substr(trim($data['memo']), 0, 255),
        'reference' => filled($data['reference'] ?? null) ? mb_substr(trim($data['reference']), 0, 60) : null,
        'total' => max($checked['debits'], $checked['credits']),
      ];

      if ($entry) {
        $entry->update($attrs);
        $entry->lines()->delete();
      } else {
        $entry = JournalEntry::create($attrs + [
          'school_id' => $schoolId,
          'entry_no' => $this->nextNumber($schoolId),
          'source_type' => 'manual',
          'status' => 'draft',
          'created_by' => $userId,
        ]);
      }

      $entry->lines()->createMany($checked['lines']);

      if ($post) {
        $this->markPosted($entry, $userId);
      }

      return $entry->fresh('lines');
    });
  }

  /** Post a saved draft. */
  public function post(JournalEntry $entry, int $userId): JournalEntry
  {
    if (!$entry->isDraft()) {
      throw ValidationException::withMessages(['entry' => 'This entry is already ' . $entry->status . '.']);
    }

    $lines = $entry->lines->map(fn($l) => [
      'account_id' => $l->account_id, 'debit' => $l->debit, 'credit' => $l->credit, 'memo' => $l->memo,
    ])->all();
    $this->validateLines($entry->school_id, $lines, true);

    return DB::transaction(function () use ($entry, $userId) {
      $this->markPosted($entry, $userId);
      return $entry->fresh('lines');
    });
  }

  /** Post a mirror entry that cancels a posted one. Returns the new reversal. */
  public function reverse(JournalEntry $entry, int $userId, string $date, ?string $reason = null): JournalEntry
  {
    if (!$entry->isPosted()) {
      throw ValidationException::withMessages(['entry' => 'Only posted entries can be reversed.']);
    }
    if ($entry->reversed_by_id) {
      throw ValidationException::withMessages(['entry' => 'This entry has already been reversed.']);
    }
    if ($entry->reverses_id) {
      throw ValidationException::withMessages(['entry' => 'A reversal cannot itself be reversed. Post a new entry instead.']);
    }
    $date = Carbon::parse($date)->toDateString();
    if ($date < $entry->entry_date->toDateString()) {
      throw ValidationException::withMessages(['reverse_date' => 'The reversal date cannot be before the original entry date.']);
    }

    return DB::transaction(function () use ($entry, $userId, $date, $reason) {
      // Lock the original so two clicks cannot both reverse it.
      $locked = JournalEntry::withoutGlobalScopes()->whereKey($entry->id)->lockForUpdate()->first();
      if ($locked->reversed_by_id) {
        throw ValidationException::withMessages(['entry' => 'This entry has already been reversed.']);
      }

      $memo = 'Reversal of ' . $entry->entry_no . ($reason ? ' — ' . trim($reason) : '');
      $reversal = JournalEntry::create([
        'school_id' => $entry->school_id,
        'entry_no' => $this->nextNumber($entry->school_id),
        'entry_date' => $date,
        'term_id' => $this->termFor($entry->school_id, $date)?->id,
        'memo' => mb_substr($memo, 0, 255),
        'reference' => $entry->reference,
        'source_type' => 'reversal',
        'source_id' => $entry->id,
        'status' => 'draft',
        'total' => $entry->total,
        'reverses_id' => $entry->id,
        'created_by' => $userId,
      ]);

      $reversal->lines()->createMany($entry->lines->map(fn($l) => [
        'line_no' => $l->line_no,
        'account_id' => $l->account_id,
        'debit' => $l->credit,
        'credit' => $l->debit,
        'student_id' => $l->student_id,
        'memo' => $l->memo,
      ])->all());

      $this->markPosted($reversal, $userId);
      $locked->update(['reversed_by_id' => $reversal->id]);

      return $reversal->fresh('lines');
    });
  }

  public function deleteDraft(JournalEntry $entry): void
  {
    if (!$entry->isDraft()) {
      throw ValidationException::withMessages(['entry' => 'Posted entries cannot be deleted. Reverse them instead.']);
    }
    $entry->delete();
  }

  /** Paginated list with filters. */
  public function list(int $schoolId, array $f)
  {
    $q = JournalEntry::forSchool($schoolId)
      ->with(['lines.account:id,code,name', 'creator:id,name'])
      ->withCount('lines');

    if (!empty($f['status'])) $q->where('status', $f['status']);
    if (($f['source'] ?? null) === 'not_fees') $q->where('source_type', '!=', GlPostingService::SOURCE);
    elseif (!empty($f['source'])) $q->where('source_type', $f['source']);
    if (!empty($f['from'])) $q->whereDate('entry_date', '>=', $f['from']);
    if (!empty($f['to'])) $q->whereDate('entry_date', '<=', $f['to']);
    if (!empty($f['account_id'])) {
      $q->whereHas('lines', fn($l) => $l->where('account_id', $f['account_id']));
    }
    if (!empty($f['search'])) {
      $term = '%' . $f['search'] . '%';
      $q->where(fn($w) => $w->where('entry_no', 'like', $term)
        ->orWhere('memo', 'like', $term)
        ->orWhere('reference', 'like', $term));
    }

    return $q->orderByDesc('entry_date')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();
  }

  /** Counts and totals for the header tiles. */
  public function summary(int $schoolId, array $f): array
  {
    $base = JournalEntry::forSchool($schoolId);
    if (!empty($f['from'])) $base->whereDate('entry_date', '>=', $f['from']);
    if (!empty($f['to'])) $base->whereDate('entry_date', '<=', $f['to']);

    $draft = (clone $base)->where('status', 'draft')
      ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total),0) as amount')->first();

    // Posted entries still in effect: a reversed entry and its reversal cancel out,
    // so neither counts towards the posted figure.
    $posted = (clone $base)->where('status', 'posted')
      ->whereNull('reversed_by_id')
      ->whereNull('reverses_id')
      ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total),0) as amount')->first();

    return [
      'posted' => ['count' => (int) $posted->cnt, 'amount' => (float) $posted->amount],
      'draft' => ['count' => (int) $draft->cnt, 'amount' => (float) $draft->amount],
      'reversed' => (int) (clone $base)->whereNotNull('reversed_by_id')->count(),
    ];
  }

  public function nextNumber(int $schoolId): string
  {
    $last = JournalEntry::forSchool($schoolId)->lockForUpdate()
      ->where('entry_no', 'like', 'JE-%')
      ->orderByRaw('CAST(SUBSTRING(entry_no, 4) AS UNSIGNED) DESC')
      ->value('entry_no');
    $n = $last ? ((int) substr($last, 3)) + 1 : 1;
    return 'JE-' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
  }

  public function termFor(int $schoolId, string $date): ?Term
  {
    return Term::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)
      ->orderByDesc('start_date')->first();
  }

  public static function termLabel(?Term $term): string
  {
    if (!$term) return '—';
    $type = trim((string) $term->type);
    $type = $type === '' ? 'Term' : (stripos($type, 'term') === false ? ucfirst($type) . ' Term' : ucfirst($type));
    return trim($type . ' ' . $term->academic_year);
  }

  protected function markPosted(JournalEntry $entry, int $userId): void
  {
    $entry->update(['status' => 'posted', 'posted_at' => now(), 'posted_by' => $userId]);
  }

  protected function money($v): float
  {
    if ($v === null || $v === '') return 0.0;
    $s = preg_replace('/[^0-9.\-]/', '', (string) $v);
    return $s === '' || $s === '-' ? 0.0 : round((float) $s, 2);
  }
}
