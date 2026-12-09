<?php

namespace App\Services\receipts;

use App\Models\Receipt;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Models\User;
use App\Services\fees\FeesCacheService;
use App\Services\fees\FeesCalculationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Issues, numbers and cancels receipts.
 *
 * Every payment goes through FeesCalculationService::processPayment, which calls
 * issueForPayment() inside the payment's transaction: desk, MSACCO API and bulk
 * uploads all get a receipt, and a payment that fails uses up no number.
 * Payments made before receipts existed get one the first time someone prints them
 * (forStatement), marked as issued late.
 */
class ReceiptService
{
  private static ?bool $enabled = null;

  /** False until the receipts migration has run, so payments keep working before it. */
  public static function enabled(): bool
  {
    // Only a "yes" is remembered, so long-running Octane workers notice the migration.
    if (self::$enabled) {
      return true;
    }

    return self::$enabled = \Illuminate\Support\Facades\Schema::hasTable('receipts');
  }

  /**
   * Issue the receipt for a payment just recorded.
   *
   * $context keys (all optional): channel (desk|api|bulk), method, external_ref,
   * payer_name, payer_phone, received_by (User|int), received_by_label, note.
   */
  public function issueForPayment(Student $student, ?Term $term, StudentStatement $statement, ?StudentStatement $excess, array $context = []): Receipt
  {
    return DB::transaction(function () use ($student, $term, $statement, $excess, $context) {
      $existing = Receipt::where('statement_id', $statement->id)->first();
      if ($existing) {
        return $existing;
      }

      $reference = (string) $statement->reference;
      $channel = $context['channel'] ?? 'desk';
      $method = $context['method'] ?? $this->methodFromReference($reference, $channel);
      $externalRef = $context['external_ref'] ?? $this->externalRefFromReference($reference, $method);
      $receiver = $context['received_by'] ?? null;
      $receiverId = $receiver instanceof User ? $receiver->id : (is_numeric($receiver) ? (int) $receiver : null);
      $receiverLabel = $context['received_by_label']
        ?? ($receiver instanceof User ? $receiver->name : ($channel === 'api' ? 'MSACCO' : null));

      $excessAmount = $excess ? (float) $excess->amount : 0.0;
      [$sequence, $number] = $this->nextNumber($student->school_id);

      $receipt = Receipt::create([
        'school_id' => $student->school_id,
        'sequence' => $sequence,
        'number' => $number,
        'student_id' => $student->id,
        'term_id' => $term?->id ?? $statement->term_id,
        'statement_id' => $statement->id,
        'excess_statement_id' => $excess?->id,
        'amount' => (float) $statement->amount + $excessAmount,
        'excess_amount' => $excessAmount,
        'balance_after' => (float) $statement->balance,
        'paid_on' => Carbon::parse($statement->transaction_date)->toDateString(),
        'method' => $method,
        'method_label' => $this->methodLabelFromReference($reference, $method),
        'external_ref' => $externalRef ? mb_substr(trim($externalRef), 0, 100) : null,
        'payer_name' => isset($context['payer_name']) ? mb_substr(trim($context['payer_name']), 0, 120) ?: null : null,
        'payer_phone' => $this->cleanPhone($context['payer_phone'] ?? $this->phoneFromNarration((string) $statement->narration)),
        'channel' => $channel,
        'received_by' => $receiverId,
        'received_by_label' => $receiverLabel ? mb_substr($receiverLabel, 0, 120) : null,
        'note' => $context['note'] ?? ($statement->narration ?: null),
        'issued_at' => now(),
        'issued_late' => (bool) ($context['issued_late'] ?? false),
      ]);

      Log::info('Receipt issued', ['receipt' => $receipt->number, 'school_id' => $receipt->school_id, 'statement_id' => $statement->id, 'channel' => $channel]);

      return $receipt;
    }, 3);
  }

  /**
   * The receipt for a payment line, issuing one now if the payment predates receipts.
   * An _EXCESS line resolves to the payment it was split from.
   */
  public function forStatement(StudentStatement $line, ?User $by = null): Receipt
  {
    $found = Receipt::where('statement_id', $line->id)->orWhere('excess_statement_id', $line->id)->first();
    if ($found) {
      return $found;
    }

    if ($line->transaction_type !== 'credit' || !$this->isPaymentLine($line)) {
      throw new RuntimeException('That line is not a payment, so it has no receipt.');
    }

    $main = $line;
    $excess = null;
    if (str_ends_with(strtoupper((string) $line->reference), '_EXCESS')) {
      $base = substr((string) $line->reference, 0, -7);
      $main = StudentStatement::withoutGlobalScopes()->where('student_id', $line->student_id)
        ->where('reference', $base)->where('transaction_type', 'credit')
        ->whereDate('transaction_date', Carbon::parse($line->transaction_date)->toDateString())
        ->orderBy('id')->first() ?? $line;
      $excess = $main->id === $line->id ? null : $line;
    } else {
      $excess = StudentStatement::withoutGlobalScopes()->where('student_id', $line->student_id)
        ->where('reference', $line->reference . '_EXCESS')->where('transaction_type', 'credit')
        ->whereDate('transaction_date', Carbon::parse($line->transaction_date)->toDateString())
        ->orderBy('id')->first();
    }

    $student = Student::withoutGlobalScopes()->findOrFail($main->student_id);
    $term = $main->term_id ? Term::withoutGlobalScopes()->find($main->term_id) : null;

    return $this->issueForPayment($student, $term, $main, $excess, [
      'channel' => 'backfill',
      'issued_late' => true,
      'received_by_label' => null,
    ]);
  }

  /** Whether a reference reads like money received (not an adjustment, excess move or reversal). */
  public static function looksLikePayment(string $reference): bool
  {
    $ref = strtoupper(trim($reference));
    foreach (['FEES_ADJUSTMENT_', 'BULK_FEES_ADJUSTMENT_', 'BULK_ADJUSTMENT_CUSTOM', 'CUSTOM_ADJUSTMENT_', 'FEES_STRUCTURE_ADJUSTMENT_',
               'EXCESS_APPLICATION', 'EXCESS_USED_', 'PRE_TERM_PAYMENTS_', 'REVERSAL_', 'TERM_', 'SCHOLARSHIP', 'AID-', 'AID_'] as $not) {
      if (str_starts_with($ref, $not)) {
        return false;
      }
    }

    return !str_contains($ref, 'CARRIED_FORWARD');
  }

  /** A credit that is money received (not an adjustment, excess move or reversal). */
  public function isPaymentLine(StudentStatement $line): bool
  {
    if (!self::looksLikePayment((string) $line->reference)) {
      return false;
    }
    $desc = strtolower((string) $line->description . ' ' . $line->narration);

    return !str_contains($desc, 'balance carried forward') && !str_contains($desc, 'excess amount applied')
      && !str_contains($desc, 'system generated') && $line->category !== 'adjustment' && $line->category !== 'scholarship';
  }

  /**
   * Cancel a receipt: reverse its payment with debit lines (REVERSAL_<id>_PAYMENT),
   * recalculate the term, and keep the receipt with its number, stamped cancelled.
   */
  public function cancel(Receipt $receipt, string $reason, User $by): Receipt
  {
    return DB::transaction(function () use ($receipt, $reason, $by) {
      $receipt = Receipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
      if ($receipt->isCancelled()) {
        throw new RuntimeException('This receipt is already cancelled.');
      }

      $term = $receipt->term_id ? Term::withoutGlobalScopes()->find($receipt->term_id) : null;
      $current = Term::withoutGlobalScopes()->where('school_id', $receipt->school_id)->where('is_current', 1)->first();
      if (!$term || !$current || $term->id !== $current->id) {
        throw new RuntimeException(sprintf('This payment belongs to %s, which is not the current term. Correct it with a fee adjustment instead.',
          $term ? "{$term->type} {$term->academic_year}" : 'an earlier term'));
      }

      if ($receipt->excess_statement_id) {
        $excessUsedLater = StudentStatement::withoutGlobalScopes()->where('student_id', $receipt->student_id)
          ->where('id', '>', $receipt->excess_statement_id)
          ->where(fn ($q) => $q->where('reference', 'like', 'EXCESS\_APPLICATION%')->orWhere('reference', 'like', 'EXCESS\_USED\_%'))
          ->exists();
        if ($excessUsedLater) {
          throw new RuntimeException('The overpaid part of this payment has already been used against fees, so it cannot be cancelled here. Correct it with a fee adjustment.');
        }
      }

      $student = Student::withoutGlobalScopes()->lockForUpdate()->findOrFail($receipt->student_id);
      $lines = StudentStatement::withoutGlobalScopes()->whereIn('id', array_filter([$receipt->statement_id, $receipt->excess_statement_id]))->get();

      $latest = StudentStatement::withoutGlobalScopes()->where('student_id', $student->id)
        ->orderBy('transaction_date', 'desc')->orderBy('id', 'desc')->first();
      $running = (float) ($latest?->balance ?? 0);
      $date = max(now()->toDateString(), Carbon::parse($receipt->paid_on)->toDateString());

      $reversalIds = [];
      foreach ($lines as $line) {
        if ((float) $line->amount <= 0) {
          continue;
        }
        $running += (float) $line->amount;
        $rev = StudentStatement::create([
          'school_id' => $student->school_id,
          'student_id' => $student->id,
          'term_id' => $line->term_id,
          'transaction_date' => $date,
          'transaction_type' => 'debit',
          'amount' => (float) $line->amount,
          'balance' => $running,
          'reference' => 'REVERSAL_' . $line->id . '_PAYMENT',
          'description' => "Payment reversed: receipt {$receipt->number} cancelled",
          'narration' => mb_substr($reason, 0, 255),
        ]);
        $reversalIds[] = $rev->id;
      }

      $student->update(['paid' => DB::raw('GREATEST(paid - ' . (float) $receipt->amount . ', 0)')]);
      app(FeesCalculationService::class)->calculateTermFees($student->fresh(), $term);
      app(FeesCacheService::class)->clearTransactionRelatedCaches($student->school_id, $student->id, 'payment');

      $receipt->update([
        'status' => 'cancelled',
        'cancelled_at' => now(),
        'cancelled_by' => $by->id,
        'cancel_reason' => mb_substr($reason, 0, 255),
        'reversal_statement_ids' => $reversalIds,
      ]);

      Log::info('Receipt cancelled', ['receipt' => $receipt->number, 'school_id' => $receipt->school_id, 'by' => $by->id, 'reversals' => $reversalIds]);

      return $receipt;
    }, 3);
  }

  public function markPrinted(Receipt $receipt, ?User $by): void
  {
    Receipt::whereKey($receipt->id)->update([
      'print_count' => DB::raw('print_count + 1'),
      'last_printed_at' => now(),
      'last_printed_by' => $by?->id,
    ]);
  }

  /** [sequence, "AZ-R000123"], taken under a row lock so numbers are unique and gap-free. */
  private function nextNumber(int $schoolId): array
  {
    DB::table('receipt_sequences')->insertOrIgnore(['school_id' => $schoolId, 'next_number' => 1, 'created_at' => now(), 'updated_at' => now()]);
    $row = DB::table('receipt_sequences')->where('school_id', $schoolId)->lockForUpdate()->first();
    $sequence = (int) $row->next_number;
    DB::table('receipt_sequences')->where('school_id', $schoolId)->update(['next_number' => $sequence + 1, 'updated_at' => now()]);

    $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) School::whereKey($schoolId)->value('prefix'))) ?: 'SP';

    return [$sequence, $prefix . '-R' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT)];
  }

  public function methodFromReference(string $reference, string $channel = 'desk'): string
  {
    $ref = strtoupper(trim($reference));
    return match (true) {
      $channel === 'api', $ref === 'MSACCO', (bool) preg_match('/^\d{8,}$/', $ref) => 'msacco',
      $channel === 'bulk', str_starts_with($ref, 'BULK_PAYMENT') => 'bulk',
      str_contains($ref, 'CASH') => 'cash',
      str_contains($ref, 'BANK') => 'bank',
      str_contains($ref, 'SACCO') => 'sacco',
      default => 'other',
    };
  }

  private function methodLabelFromReference(string $reference, string $method): ?string
  {
    if ($method === 'msacco' || $method === 'bulk') {
      return Receipt::METHODS[$method];
    }

    return $reference !== '' ? mb_substr(ucwords(strtolower($reference)), 0, 60) : null;
  }

  private function externalRefFromReference(string $reference, string $method): ?string
  {
    return $method === 'msacco' && preg_match('/^\d{6,}$/', trim($reference)) ? trim($reference) : null;
  }

  /** MSACCO narrations end with "Phone: 2567…". */
  private function phoneFromNarration(string $narration): ?string
  {
    return preg_match('/Phone:\s*(\+?\d{9,15})/i', $narration, $m) ? $m[1] : null;
  }

  private function cleanPhone(?string $phone): ?string
  {
    $phone = $phone ? preg_replace('/[^\d+]/', '', $phone) : null;

    return $phone ? mb_substr($phone, 0, 30) : null;
  }

  /** "Five hundred thousand shillings only" */
  public static function amountInWords(float $amount): string
  {
    $n = (int) round($amount);
    if ($n === 0) {
      return 'Zero shillings only';
    }
    $ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve',
      'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
    $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
    $chunk = function (int $x) use ($ones, $tens): string {
      $out = [];
      if ($x >= 100) {
        $out[] = $ones[intdiv($x, 100)] . ' hundred';
        $x %= 100;
        if ($x) {
          $out[] = 'and';
        }
      }
      if ($x >= 20) {
        $out[] = $tens[intdiv($x, 10)] . ($x % 10 ? '-' . $ones[$x % 10] : '');
      } elseif ($x > 0) {
        $out[] = $ones[$x];
      }
      return implode(' ', $out);
    };
    $parts = [];
    foreach ([1000000000 => 'billion', 1000000 => 'million', 1000 => 'thousand'] as $size => $name) {
      if ($n >= $size) {
        $parts[] = $chunk(intdiv($n, $size)) . ' ' . $name;
        $n %= $size;
      }
    }
    if ($n > 0) {
      $parts[] = ($parts && $n < 100 ? 'and ' : '') . $chunk($n);
    }

    return ucfirst(implode(' ', $parts)) . ' shillings only';
  }
}
