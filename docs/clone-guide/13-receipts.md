# 13 · Receipts

Every payment gets a numbered receipt that can be printed, reprinted and, under strict conditions, cancelled.

Main code: `app/Services/receipts/ReceiptService.php`, `app/Http/Controllers/receipts/ReceiptController.php`, `app/Models/Receipt.php`, views in `resources/views/content/receipts/`. Menu: **Finance → Fees Collections → Receipts**.

---

## 1. Purpose

- Give every payment a receipt number that runs in order and never resets.
- Print it on A5, with an optional school copy, and as a PDF.
- Show who received the money, how it came in and what the balance was afterwards.
- Cancel a wrong receipt by reversing the payment, never by deleting it.

## 2. Data

| Table | Key columns |
|---|---|
| `receipts` | `number`, `sequence`, `student_id`, `term_id`, `statement_id` (the payment row, unique), `excess_statement_id` (the overpayment row), `amount`, `excess_amount`, `balance_after`, `paid_on`, `method`, `method_label`, `external_ref` (slip number), `payer_name`, `payer_phone`, `channel` (desk, api, bulk, backfill), `received_by` + `received_by_label`, `note`, `issued_at`, `issued_late`, `status` (issued/cancelled), `cancelled_at/by`, `cancel_reason`, `reversal_statement_ids`, `print_count`, `last_printed_at/by` |
| `receipt_sequences` | One counter: `next_number` |

## 3. Rules

1. **Number format:** school prefix (letters and digits only, upper case; `SP` if none) + `-R` + a 6-digit running number: `HGH-R000123`. The counter is locked while a number is taken, so two cashiers can never get the same number. It never resets (not per year or per term).
2. **When:** issued in the same database transaction as the payment, for every channel: desk, bank API and bulk upload. If the payment was a duplicate (no new row), no receipt is issued.
3. One receipt covers a payment and its overpayment part (`_EXCESS`) together.
4. **Old payments** recorded before receipts existed get a receipt the first time someone opens or prints them, marked **issued late** (channel `backfill`).
5. Only real money received can have a receipt. Adjustments, carry-overs, credit moves, reversals, aid and scholarships can't: "That line is not a payment, so it has no receipt."
6. **Printing** counts prints and records who printed last.
7. **Cancelling:**
   - needs a reason of 5–255 characters;
   - "This receipt is already cancelled." if done twice;
   - only for payments in the **current term**: "This payment belongs to 3rd Term 2026, which is not the current term. Correct it with a fee adjustment instead.";
   - refused if the overpaid part has since been used: "The overpaid part of this payment has already been used against fees, so it cannot be cancelled here. Correct it with a fee adjustment.";
   - writes a `REVERSAL_<rowId>_PAYMENT` debit for each payment row (description "Payment reversed: receipt HGH-R000123 cancelled", narration = the reason), marks the receipt cancelled, and recalculates the student;
   - success: "Receipt HGH-R000123 cancelled. The payment was reversed on the student's statement."
8. Permissions: bursars can view, print and cancel; the head teacher can view and print.

## 4. Pages

### 4.1 Receipts — `/receipts`

Eyebrow "Fees", title "Receipts", lede "Every payment's receipt, numbered in order. Find one to print it again or cancel it."
- **Find receipts** form: Paid from / to (default the last 30 days), Method, Received by (cashier), Status (issued/cancelled), and a search box for a receipt number or student. **Find** and **Clear**.
- Table: Receipt, Paid, Student, Paid by, Method, Received by, Amount (UGX). Cancelled ones are tagged **Cancelled**.
- Empty: "No receipts here".

### 4.2 One receipt — `/receipts/{id}`

Title "Receipt HGH-R000123", lede "Jane Akello · UGX 250,000 paid 10 Feb 2027".
- The receipt itself as it will print.
- Buttons: **Print**, **Print with school copy**, PDF, **Statement** (the student's statement), **All receipts**.
- "About this receipt" panel: Status (Issued/Cancelled), Issued (and "issued late" if so), Printed (count and last), Came in by (channel), Cancelled (who, when, why).
- "Cancel this receipt" opens a confirm "Cancel receipt HGH-R000123?" with a **Reason** box and **Cancel receipt**.
- After a desk payment the app lands here with `?print=1`, which opens the print dialog.

### 4.3 The paper (`_paper.blade.php`)

A5. School header (logo, name, address), receipt number and date, then: Student, Class, Paid by, Method (and slip number), "Being" (what for), the amount in figures and words, then either "Balance remaining after this payment" or "Credit held for next fees", and "Received by". With a school copy, two copies print on one sheet. Faint logo watermark, as set in the school profile.

### 4.4 Other addresses

- `/receipts/statement/{row}`: open (or issue late) the receipt for a statement row; used from the student statement.
- `/receipts/{id}/print`: print-only view. `/receipts/{id}/pdf`: PDF download.

## 5. Automatic work

None of its own; it runs inside each payment.

## 6. Known gaps (deferred on purpose)

80 mm thermal printing, receipts by SMS or email, batch printing, a cashier's day-end report, fee component breakdown on the receipt, one receipt for siblings paid together, clearance slips and refund vouchers.

## 7. Compare with the desktop app

- [ ] Are receipt numbers one running sequence that can't be duplicated, even with two cashiers?
- [ ] Is a receipt created automatically with every payment, including imported ones?
- [ ] Does it show balance after payment, or credit held?
- [ ] Can a receipt be cancelled only with a reason, and does cancelling add a reversal row rather than delete?
- [ ] Is cancelling restricted to the current term?
- [ ] Are reprints counted?
