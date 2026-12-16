<?php

namespace App\Support;

use App\Models\StudentStatement;

/**
 * What kind of row a student_statements line is.
 *
 * The ledger has no kind column yet: code recognises rows by the start of their
 * reference. This class is the one place that knows those references, so new code
 * asks it instead of writing its own `like` list (repeated lists drifted apart and
 * caused double counting twice). Once the `kind` column is added
 * (migration 2026_12_16_090000_add_kind_to_student_statements) every saved row is
 * stamped with classify(), and `php artisan ledger:fill-kinds` fills older rows.
 *
 * Two different totals are both called "paid" in the app, so both are here:
 *  - scopeTermCredits(): what the fees engine counts as settled for a term.
 *    Includes credit brought forward (EXCESS_APPLICATION_) and aid.
 *  - scopeMoneyReceived(): what the fees pages and summaries count as received.
 *    Leaves out credit brought forward.
 * Each is exactly the condition the code used before it moved here.
 */
final class LedgerKind
{
  // Charges (debits)
  public const TERM_FEES = 'term_fees';               // TERM_FEES_…, older TERM…/FEES/…
  public const OPENING_BALANCE = 'opening_balance';   // TERM_INITIAL…
  public const UPLOADED_FEES = 'uploaded_fees';       // BULK_UPLOAD_FEES…
  public const NEW_STUDENT_FEES = 'new_student_fees'; // FEES RECORDED AFTER SINGLE STUDENT CREATION
  public const CHARGE = 'charge';                     // older manual charges with no reference
  public const AID_REVERSAL = 'aid_reversal';         // REV-AID-…
  public const PAYMENT_REVERSAL = 'payment_reversal'; // REVERSAL_<id>_PAYMENT

  // Either side
  public const CARRY_IN = 'carry_in';                 // TERM_TRANSITION_… (credit when the student opens in credit)
  public const ADJUSTMENT = 'adjustment';             // StudentStatement::ADJUSTMENT_PREFIXES

  // Credits
  public const PAYMENT = 'payment';                   // money received: CASH PAYMENT, PAID AT SACCO, MSACCO_…, slip numbers…
  public const OVERPAYMENT = 'overpayment';           // <payment ref>_EXCESS
  public const CREDIT_APPLIED = 'credit_applied';     // EXCESS_APPLICATION_… (last term's credit used on this term)
  public const CREDIT_USED = 'credit_used';           // EXCESS_USED_… (credit used to cover an added charge)
  public const CREDIT_CREATED = 'credit_created';     // EXCESS_CREATED_… (a reduction larger than what was owed)
  public const AID = 'aid';                           // AID-…
  public const IGNORED = 'ignored';                   // PRE_TERM_PAYMENTS_… (old code; never counted)

  public const OTHER = 'other';                       // not recognised: check it

  public const ALL = [
    self::TERM_FEES, self::OPENING_BALANCE, self::UPLOADED_FEES, self::NEW_STUDENT_FEES, self::CHARGE,
    self::AID_REVERSAL, self::PAYMENT_REVERSAL, self::CARRY_IN, self::ADJUSTMENT, self::PAYMENT,
    self::OVERPAYMENT, self::CREDIT_APPLIED, self::CREDIT_USED, self::CREDIT_CREATED, self::AID,
    self::IGNORED, self::OTHER,
  ];

  /** Plain-words names, for screens and reports. */
  public const LABELS = [
    self::TERM_FEES => 'Term fees',
    self::OPENING_BALANCE => 'Opening balance',
    self::UPLOADED_FEES => 'Uploaded fees',
    self::NEW_STUDENT_FEES => 'First bill',
    self::CHARGE => 'Charge',
    self::AID_REVERSAL => 'Aid taken back',
    self::PAYMENT_REVERSAL => 'Cancelled payment',
    self::CARRY_IN => 'Brought forward',
    self::ADJUSTMENT => 'Adjustment',
    self::PAYMENT => 'Payment',
    self::OVERPAYMENT => 'Overpayment held as credit',
    self::CREDIT_APPLIED => 'Credit applied',
    self::CREDIT_USED => 'Credit used',
    self::CREDIT_CREATED => 'Credit from a reduction',
    self::AID => 'Financial aid',
    self::IGNORED => 'Old row (not counted)',
    self::OTHER => 'Unrecognised',
  ];

  /**
   * The kind of one ledger line.
   *
   * @param string|null $description used only for older rows saved without a reference
   */
  public static function classify(string $transactionType, ?string $reference, ?string $description = null): string
  {
    $ref = strtoupper(trim((string) $reference));
    $credit = strtolower($transactionType) === 'credit';

    if ($ref === '') {
      if (!$credit) {
        return self::CHARGE;
      }
      $desc = strtoupper((string) $description);
      if (str_contains($desc, 'BURSARY') || str_contains($desc, 'SCHOLARSHIP')) {
        return self::AID;
      }
      foreach (['CASH', 'BANK', 'SACCO', 'PAID'] as $word) {
        if (str_contains($desc, $word)) {
          return self::PAYMENT;
        }
      }
      return (str_contains($desc, 'WAIVER') || str_contains($desc, 'EXEMPTION') || str_contains($desc, 'REDUCTION'))
        ? self::ADJUSTMENT
        : self::OTHER;
    }

    if (str_starts_with($ref, 'TERM_TRANSITION')) {
      return self::CARRY_IN;
    }
    if (StudentStatement::isAdjustment($ref)) {
      return self::ADJUSTMENT;
    }
    if (preg_match('/^REVERSAL_\d+_/', $ref)) {
      return $credit ? self::OTHER : self::PAYMENT_REVERSAL;
    }
    if (str_starts_with($ref, 'REV-AID-') || str_starts_with($ref, 'REV-AID_')) {
      return self::AID_REVERSAL;
    }

    if (!$credit) {
      return match (true) {
        str_starts_with($ref, 'TERM_FEES_'), (bool) preg_match('#^TERM_?[^/]*/FEES/#', $ref) => self::TERM_FEES,
        str_starts_with($ref, 'TERM_INITIAL') => self::OPENING_BALANCE,
        str_starts_with($ref, 'BULK_UPLOAD_FEES') => self::UPLOADED_FEES,
        str_starts_with($ref, 'FEES RECORDED AFTER') => self::NEW_STUDENT_FEES,
        default => self::OTHER,
      };
    }

    return match (true) {
      str_starts_with($ref, 'EXCESS_APPLICATION') => self::CREDIT_APPLIED,
      str_starts_with($ref, 'EXCESS_USED_') => self::CREDIT_USED,
      str_starts_with($ref, 'EXCESS_CREATED_') => self::CREDIT_CREATED,
      str_starts_with($ref, 'PRE_TERM_PAYMENTS') => self::IGNORED,
      str_starts_with($ref, 'AID-') || str_starts_with($ref, 'AID_') => self::AID,
      str_ends_with($ref, '_EXCESS') => self::OVERPAYMENT,
      str_starts_with($ref, 'TERM_') => self::OTHER,
      default => self::PAYMENT,
    };
  }

  /**
   * Credits the fees engine counts as settled for a term: payments, credit brought
   * forward and aid. Leaves out overpayments (held as credit), credit used on a
   * charge (counted on its own), old pre-term rows and adjustments.
   * Callers still leave out reversed rows themselves.
   */
  public static function scopeTermCredits($query)
  {
    return $query->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%_EXCESS')
      ->where('reference', 'not like', 'EXCESS_USED_%')
      ->where('reference', 'not like', 'PRE_TERM_PAYMENTS_%')
      ->where(fn ($q) => StudentStatement::whereNotAdjustment($q));
  }

  /**
   * Credits the fees pages and summaries show as received: every credit except
   * overpayments, credit used on a charge and credit brought forward.
   */
  public static function scopeMoneyReceived($query)
  {
    return $query->where('transaction_type', 'credit')
      ->where('reference', 'not like', '%_EXCESS')
      ->where('reference', 'not like', 'EXCESS_USED_%')
      ->where('reference', 'not like', '%EXCESS_APPLICATION%');
  }
}
