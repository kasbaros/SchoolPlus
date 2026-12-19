# 10 · Fees engine and student statements

The heart of the app: how a student is billed each term, how payments and adjustments change what they owe, and how balances move from one term to the next. Every finance page reads from this engine.

Main code: `app/Services/fees/FeesCalculationService.php` (the live class starts at about line 1395; everything above it is commented-out old code), `app/Console/Commands/ManageTerms.php`, `app/Models/StudentStatement.php`, `app/Observers/StudentStatementObserver.php`.

Read [00-foundations.md](00-foundations.md) sections 3–5 first: student classification, the ledger and the reference vocabulary.

---

## 1. Purpose

- Charge each active student the right fees each term, automatically, once the previous term has closed.
- Carry unpaid balances and overpayments from one term to the next.
- Record payments and adjustments as ledger rows, and keep a per-term summary and a headline balance in step.
- Do all of this safely if it is run twice.

## 2. Data

| Table | Role |
|---|---|
| `student_statements` | The ledger. One row per charge, payment, adjustment or carry-over. The truth. |
| `fees` | One summary row per student per term (billed, paid, due, credit). A cache rebuilt from the ledger. |
| `students` | `fees_balance` (headline: positive owed, negative credit), `current_amount_due`, `section`, `student_type`, `class_id` |
| `fees_structures` | The price per term × class level × day/boarding × student type ([guide 11](11-fee-structures.md)) |
| `terms` | Dates and the current flag |
| `payment_allocations`, `fee_components`, `school_fee_settings` | Optional split of each payment across fee components (tuition, boarding…) |

## 3. Rules

### 3.1 Which price applies

1. A student's price for a term is the fee structure with the same term, the student's class `level`, `scholar_type` = the student's `section` in lower case, and, **for secondary schools only**, `scholar_segment` = the student's `student_type` (case-insensitive). Primary schools always match `Default`. (`getFeesStructure`)
2. A secondary student without a `student_type` can't be priced. Their calculation returns zeros with `requires_student_type_update = true`, and the term switch-over refuses to bill them.
3. **What was billed beats today's price.** Once a `TERM_FEES_…` row exists for the term, its amount is the term's fees, even if the structure has been edited since or the student changed class. Editing a structure after billing writes a separate `FEES_STRUCTURE_ADJUSTMENT_…` row instead. (Fixed 2026-12-05 after a repair; see Known gaps.)
4. A `BULK_UPLOAD_FEES…` row for the term overrides both.

### 3.2 Working out a term (`calculateTermFees`)

For one student and one term:

```
brought_forward = the TERM_TRANSITION row for this term, if there is one
                  (negative if it is a credit row)
                  otherwise the running balance of the last row dated before the term start
                  that does not belong to this term
term_fees       = the billed TERM_FEES row, else BULK_UPLOAD_FEES row, else the structure amount
adjustments     = sum of adjustment rows for the term (debits +, credits −),
                  skipping any that were reversed
paid            = payment credits for the term
                  (not _EXCESS, EXCESS_USED_, PRE_TERM_PAYMENTS_, adjustments, or reversed payments)
                + EXCESS_USED_ credits
                − REV-AID- debits (reversed financial aid)

total_billed    = brought_forward + term_fees + adjustments        → fees.expected_amount
balance_due     = max(total_billed − paid, 0)                       → fees.amount_due
credit          = sum of _EXCESS rows (not reversed) − EXCESS_USED_ → fees.excess_amount
```

Rules inside it:

5. Rows already tagged to this term are left out of the brought-forward search, because an early payment tagged to the new term would otherwise be counted twice. (Fixed 2026-12-10.)
6. When two rows share a date, the higher `id` holds the true running balance (TERM_FEES is written before TERM_TRANSITION).
7. Financial aid (`AID-…` credits) counts as money received.
8. A cancelled receipt writes `REVERSAL_<id>_PAYMENT`; the original payment and its `_EXCESS` part stop counting.
9. Payments dated before the term start but tagged to the term are already inside `paid`. They used to be added a second time (bug fixed 2026-12-10). The figure is kept separately only for reports.
10. **Credit is always kept,** however large. A credit more than 10× the term's billed total is only logged ("Unusually large credit kept; please check it") so someone can look at it. (Until 2026-12-16 such credit was dropped; that was a bug.)
11. After calculating, it writes the `fees` row for the term and, **only if no later term has started yet**, the student's headline balance: `fees_balance = balance_due` if anything is owed, otherwise `−credit`.

### 3.3 Recording a payment (`processPayment`)

12. A payment always lands in the current term unless a term is given.
13. It is applied against the student's **whole** balance (the running balance of their latest ledger row), not just this term's.
14. If it is more than what is owed, it is split into two rows: the part that clears the balance (credit, new balance 0) and the rest as `<ref>_EXCESS` (credit, balance 0). The extra is held as credit.
15. **Duplicate guard:** if a credit with the same student, term, date, amount and reference already exists, no new row is written and no receipt is issued. This protects against the bank sending the same payment twice.
16. Every new payment gets a numbered receipt in the same database transaction ([guide 13](13-receipts.md)).
17. Afterwards the term is recalculated and fee caches cleared.

Desk payment form (`FeesController::pay`):

| Field | Rule |
|---|---|
| Amount | required, number, **at least 1,000** |
| Payment date | required date |
| Method (`transaction_type`) | required. Stored as the row's reference: `CASH PAYMENT`, `BANK DEPOSITED`, `PAID AT SACCO`… |
| Slip or transaction number (`external_ref`) | required when the method is `BANK DEPOSITED` or `PAID AT SACCO`; message "Enter the bank slip or SACCO transaction number." |
| Payer name, payer phone | optional |
| Narration | required, up to 255 |

After saving, the page goes to the new receipt ready to print, with: "Payment of 250,000.00 recorded successfully. New cumulative balance: 120,000.00 Receipt HGH-R000123 issued." With an overpayment: "Payment recorded successfully. X applied to balance (including Y to current term). Excess: Z".

**Payments from the bank** (`POST /api/students/update-payment`): fields `student_code`, optional `student_name` and `legacy_code`, `amount_paid`, `reference`, `narration`, optional `payment_date`. If the code matches more than one student, the name is used to narrow it; if still ambiguous the API answers 300 with the candidates and records nothing. Not found → 404.

### 3.4 Adjusting fees for one student (`FeesController::applyTransaction`)

An adjustment is either a **preset** from `fee_adjustments` (name, amount, increment or decrement) or a **custom** one (type, amount ≥ 0.01, description up to 255). It needs a current term and a `fees` row for the student in it.

18. **Increment:** writes a debit `FEES_ADJUSTMENT_<id>` (or `CUSTOM_ADJUSTMENT_…`). If the student holds credit, it is used first and an `EXCESS_USED_<id>` credit is written for the part covered.
19. **Reduction:** writes a credit. If the reduction is bigger than what is owed, the difference becomes credit with an `EXCESS_CREATED_<id>` row.
20. Each adjustment is written to the audit trail ("applied a fee adjustment", with the amount, type and balance after).
21. Message: "Increment of UGX 50,000 applied. Balance: UGX 170,000, Excess: UGX 0".

Bulk adjustments and the preset list have their own pages ([guide 12](12-fee-collections.md)).

### 3.5 Things that happen whenever a ledger row is created

`StudentStatementObserver` and `AppServiceProvider`:

22. A credit row is split across fee components (`PaymentAllocationService`) according to `school_fee_settings` (priority, proportional or oldest first).
23. Payment plans for that student update their progress ([guide 12](12-fee-collections.md)).
24. The row is posted to the general ledger if the school's books have been started ([guide 15](15-accounting.md)).

**Trap:** these only fire for rows created one at a time. Code that bulk-inserts rows (`StudentStatement::insert`) has to post them to the ledger itself, and some places do (`applyTransaction` does).

### 3.6 The term switch-over (`school:manage-terms`, 01:00 and 12:00)

Each run, for the school:

25. **Missed whole terms → stop.** If the school has missed at least one whole term (`TERM_REONBOARD_MIN_MISSED_TERMS`, default 1), it must be re-onboarded from a fresh class list and balances ([guide 20](20-school-calendar.md)). Nothing is billed and the admin is notified.
26. **No terms at all →** notify "No Terms Defined" and stop.
27. **Brand-new school with only a future term →** make it current, copy fee structures, move students onto it. Older schools need `ALLOW_FUTURE_TERM_AS_CURRENT` for this.
28. **The term by date differs from the flagged term →** flag the right one current, move students onto it, and if its fees had to be copied, bill everyone for it. Report fees that were never confirmed.
29. **During the last term of the year →** create next year's terms as provisional copies of this year's dates, copy this year's fees into next year's first term as drafts, and email the admin to check them ([guide 20](20-school-calendar.md)). The provisional flag only warns: it does not stop rule 31's switch-over from billing those dates.
30. **During any other term →** copy this term's fees into the next term of the same year as drafts, if that term isn't billed yet.
31. **Once the current term has ended and the grace period has passed** (default 5 days): find the next term, check it, make sure it has fee structures (copy them if not; if the copy fails, notify "Fee Structure Duplication Failed" and stop), switch `is_current`, then bill every active student with `applyNextTermFees`.

Billing one student for the new term (`applyNextTermFees`):

32. **Safe to repeat:** if the student already has both a `fees` row and a `TERM_FEES_…` row for the term, do nothing. If only one exists, write the missing one.
33. Work out the previous term with `calculateTermFees`: what is still owed and what credit is held.
34. **Adjustments made in the holiday** (after the previous term's end + grace, before the new term's start, tagged to neither term) are added to what is owed.
35. Price the new term from the structure. No structure → fail for this student with a clear reason (missing day/boarding, or no structure for the level). Price ≤ 0 → fail.
36. Write `TERM_FEES_<type>_<year>` (debit, the new term's fees). If nothing was owed, its balance also includes any adjustments already tagged to the new term.
37. If something was owed, write `TERM_TRANSITION_<type>_<year>` (debit, the amount carried in; its balance is fees + carried + earlier adjustments).
38. If rows were added after payments already existed for the term (early payments), recompute running balances from the transition row onwards.
39. If credit was held, write `EXCESS_APPLICATION_<type>_<year>` (credit, the lesser of the credit and the new total), then rebalance any later rows.
40. All of this for one student is one database transaction. Afterwards, financial aid for the new term is applied automatically ([guide 16](16-financial-aid.md)).
41. One student failing doesn't stop the others; errors are counted and logged, and the admin sees the count.

### 3.7 Worked example

S2 day student, USE, term fees UGX 400,000.

| Date | Row | Debit | Credit | Balance |
|---|---|---|---|---|
| 2 Feb | `TERM_FEES_1st Term_2027` | 400,000 | | 400,000 |
| 2 Feb | `TERM_TRANSITION_1st Term_2027` (owed from last term) | 50,000 | | 450,000 |
| 10 Feb | `CASH PAYMENT` | | 300,000 | 150,000 |
| 20 Mar | `FEES_ADJUSTMENT_7` Lab fee [increment] | 30,000 | | 180,000 |
| 2 Apr | `BANK DEPOSITED` (clears the balance) | | 180,000 | 0 |
| 2 Apr | `BANK DEPOSITED_EXCESS` | | 20,000 | 0 |

Term summary: brought forward 50,000, term fees 400,000, adjustments 30,000, total billed 480,000, paid 480,000, due 0, credit 20,000. Headline balance −20,000. At the next switch-over, 2nd Term bills 400,000 and writes `EXCESS_APPLICATION` for 20,000, opening at 380,000.

## 4. Pages that sit directly on the engine

Full page descriptions are in guides 12 and 22; this is where the engine shows up:

| Page | Address | What it shows from the engine |
|---|---|---|
| Fees collections | `/fees` | One row per student for the current term: Brought fwd, Term fees, Adjustments, Paid, Balance, Status, plus collection figures and weekly collections. Pay and Adjust open modals. |
| Pay fees | `/fees/{student}/pay` | The payment form (3.3). |
| Student statement | from the student profile | Every ledger row with running balance, tags for aid, receipts per payment. |
| Student profile, Fees tab | `/students/{id}` | Balance, per-term breakdown, aid notes. |

## 5. Automatic work

| What | When | Notes |
|---|---|---|
| Term switch-over and billing | 01:00 and 12:00 daily | 3.6 |
| GL posting of fee rows | on create, plus 02:30 daily catch-up | [guide 15](15-accounting.md) |
| Drift check | 03:00 daily | Compares the ledger with fee rows |
| `RefreshStudentFeesJob` | On demand (after imports, edits) | Rebuilds a student's term figures |
| `FixTermFeesBalancesJob`, `fees:fix-term-balances` | On demand | Repairs balances; see `FEES_AUDIT_SYSTEM.md` |

## 6. Known gaps

1. Statement kinds are told apart by reference prefixes. The "paid" totals now share one definition (`LedgerKind`), but other files still keep their own lists and the `kind` column isn't added yet (see foundations, section 8).
2. ~~Large credits (more than 10× the term) are dropped.~~ Fixed 2026-12-16; they are kept and logged.
3. `RefreshStudentFeesJob` builds the carry-over from the latest running balance, so early payments tagged to the new term can be netted in. `applyNextTermFees` is correct; prefer it.
4. **1st Term 2025** at one school was never billed in the ledger; six students there are over-credited. Repair deferred.
5. Seven students at other schools have no `TERM_TRANSITION` row for their current term; their carry-over comes from running balances, which already absorbed an early payment.
6. The payment method is stored in `reference`. Receipts now keep it separately; the ledger doesn't.

## 7. Compare with the desktop app

- [ ] Does the desktop app keep a ledger of rows with a running balance, or store a balance per student? A ledger is what makes statements, reversals and audits possible.
- [ ] How does it tell charge, payment, carry-over, credit and adjustment rows apart? (Here: reference prefixes. Better: an enum.)
- [ ] When is a new term billed: at term start, by a button, or automatically after a grace period? Can it run twice without double billing?
- [ ] Does an unpaid balance carry into the next term as its own row, so the statement shows "brought forward"?
- [ ] What happens to an overpayment? Is it held as credit and applied to the next term automatically?
- [ ] Is the price picked by class level, day/boarding and (for secondary) USE/UPOLET type?
- [ ] Does editing a price after billing change what students already owe? (Here: no; a separate adjustment row is written.)
- [ ] Are adjustments made during the holiday picked up at the next billing?
- [ ] Is there a guard against the same payment being recorded twice?
- [ ] Is a minimum payment amount enforced (here 1,000)? Is a slip number required for bank and SACCO payments?
- [ ] Can a receipt be cancelled, and does that reverse the payment with a new row rather than deleting it?
