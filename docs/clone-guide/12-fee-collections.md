# 12 · Fees collections, bulk payments, bulk adjustments, payment plans, payment history

The bursar's daily screens. They all sit on the engine in [10-fees-engine.md](10-fees-engine.md).

Main code: `FeesController` (index, pay, applyTransaction, exports, getAllPayments), `BulkFeePaymentController` + `ProcessBulkFeePayments` job, `BulkFeeAdjustmentController`, `PaymentController` + `app/Models/PaymentPlan.php`, `WeeklyCollections` service. Menu: **Finance → Fees Collections** and **Financial Reports → Payment History**.

---

## 1. Purpose

- See, for the current term, what each student was billed, has paid and still owes, and why some students weren't billed.
- Take a payment at the desk (and print the receipt), or upload many payments from a file.
- Add or reduce charges for one student, a set of classes, or a list from a file.
- Agree an instalment plan with a family and track whether they keep to it.
- Look back over every payment.

## 2. Data

Reads and writes `student_statements`, `fees`, `students`, `fee_adjustments`, `payment_plans`, `payment_plan_installments` (unused: progress is computed from payments), `receipts`.

## 3. Rules

### Fees collections list

1. Shows the **current term** only. Without a current term the page shows empty figures.
2. Per student: Brought fwd, Term fees, Adjustments, Paid, Balance and Status. Balance = Brought fwd + Term fees + Adjustments − Paid. A minus balance is credit carried into next term.
3. Figures are worked out directly from ledger rows by kind:
   - Brought forward = `TERM_TRANSITION_` and `TERM_INITIAL` rows (debits minus credits).
   - Adjustments = debits that aren't the term charge, bulk-upload charge or carry-over, minus adjustment credits.
   - Paid = credits that aren't carry-over, credit applied, credit used or adjustments.
4. Filters: name or code (also old codes), class level, class (or one stream), payment status (`not_paid_yet`, `partial`, `paid`, `overdue`, and "not billed"), payment dates from/to, balance between min and max. Active filters show as removable chips. Page sizes 10, 25, 50, 100 or all.
5. **Billing health.** Active students with no charge this term are counted and explained, grouped by cause and tone:
   - **Action needed:** "Missed by billing" (a price exists but no charge was posted).
   - **Check records:** "No day/boarding section", "No student type".
   - **Likely by design:** "Class has no structure this term", "Section has no structure", "Student type has no structure", "Structure amount is 0".
   Each cause lists classes and sample students. The notice can be dismissed.
6. Collection summary: total expected, collected, outstanding, the % collected (with a ring), credit held and how many students hold it, and % of active students billed.
7. **Weekly collections** chart: money received per week this term, best week highlighted, with the same figures in a table under it. Carry-over rows are never counted as money received.

### Desk payment

Rules are in [10-fees-engine.md](10-fees-engine.md), 3.3: minimum 1,000; slip number required for bank and SACCO; a confirm step "Record this payment?"; then straight to the printable receipt.

### Bulk payment upload

8. File: CSV with columns `student_code` and `amount_paid` (the downloadable template also has `surname` and `first_name`, and can be limited to chosen class levels). Plus a payment date and a narration (≤ 255) for the whole file.
9. Processed in the background. The uploader is notified when it finishes, with the number done and each failed row (row number, code, reason).
10. A student is found by `student_code` or old `legacy_code`. Rows with a missing code or an amount ≤ 0 fail with "Invalid student code or amount."
11. Each row is a normal payment with reference `BULK_PAYMENT_<time>_<row>`, so receipts and all the rules in 3.3 apply.

### Bulk adjustments

12. **By preset:** pick a preset adjustment, pick classes, tick students, set a date. Each student gets one adjustment row. A preview table shows Balance now, Change and New balance before applying ("Apply adjustment?").
13. **From a file (custom amounts):** pick a class, download a template of its students, fill in amounts, upload it with a date and a type (increment or decrement). CSV ≤ 10 MB. Missing column → "Missing required column: amount". Rows use reference `BULK_ADJUSTMENT_CUSTOM`.
14. **Date before the term starts:** the row is posted on the term's first day instead, with the note "Posted on 2 Feb 2027, the first day of 1st Term 2027, because 25 Jan 2027 is before the term starts."
15. **Relief guard:** a reduction may not take a student below zero.
    - "Has no balance to reduce (balance is UGX 0)."
    - "Balance is UGX 50,000; a relief of UGX 80,000 would leave it at -30,000."
    - "On 3 Feb 2027 the balance was only UGX 0 (it is UGX 400,000 now). Use a later posting date so the relief comes after the charges."
16. Result: "Processed 42 student fee adjustments." plus the date note if any.

### Payment plans

17. Fields: student, total (> 0), instalment (> 0 and ≤ total), frequency (weekly, monthly, quarterly), start date (today or later), notes (≤ 500).
18. **Progress comes from real payments.** Every payment row for the student created after the plan was made counts towards it (overpayment parts excluded). When paid ≥ total, the plan becomes **completed**; if a payment is reversed it goes back to **active**.
19. **Next due date** = start + (number of whole instalments covered × frequency). Paying early or more than one instalment moves it forward; paying late doesn't.
20. Statuses: active, paused, completed, cancelled. A plan never blocks or changes a payment.

### Payment history

21. Lists every payment received, newest first, with student, class, amount, reference, date and time, and can be exported.

## 4. Pages

### 4.1 Fees collections — `/fees`

Header: eyebrow "Payments", title "Fees collections", lede "What each student was billed, has paid and still owes this term."

Layout from top to bottom:
1. **Collection summary** strip (rule 6).
2. **Billing notice** when students weren't billed (rule 5), dismissible.
3. **Weekly collections** chart and table (rule 7).
4. **Toolbar:** title "Student fees" with the count, search box ("Name or code"), class picker, payment status, payment date range, active filter chips, page size, Export (balances to Excel).
5. **Table:** Code, Student, Class, Section, Type, Brought fwd, Term fees, Adjustments, Paid, Balance, Status. Column headers explain themselves on hover (e.g. Balance: "Brought fwd + Term fees + Adjustments − Paid. A minus is credit carried into next term."). Unbilled students show a reason tag.
6. **Row actions:** Pay fees, View statement, Fees adjustment, Edit student.

Modals:
- **Pay fees**: amount ("Enter amount"), date, method, slip number ("As printed on the slip"), payer name (pre-filled with the guardian), payer phone ("07XX XXX XXX"), details, then a confirm step.
- **Fees adjustment** (`#creditDebitModal`): pick a preset or Custom; custom needs type, amount and a description ("Enter a clear description for this adjustment"); confirm "Apply this fee adjustment?".
- **Bulk payment upload** (`#bulkPaymentUploadModal`): template download with level choice, file drop, payment date, narration ("e.g. Term 2 payments via bank deposit").

### 4.2 Bulk adjustments — `/bulk-fee-adjustments`

Eyebrow "Fees", title "Bulk adjustments". Two ways in:
- **By preset:** three numbered sections: "Choose the adjustment", "Pick the classes", "Tick the students". The student table shows Student, Class, Balance now, Change, New balance. Confirm modal "Apply adjustment?". If no presets exist: "No adjustments set up yet" with a link to create them.
- **From a file:** three steps: "Set it up" (class, type, date), "Get the template", "Upload it".

### 4.3 Payment plans — `/payments/plans`

A list of plans: Student, Total, Installment, Progress (bar + amount), Next due, Status. Filters by status. Empty: "No payment plans yet"; no match: "No plans match". Creating a plan uses a modal (`_plan-modal`) that shows the student's balance (`/payments/plan/balance/{student}`). A student's plan page is `/payments/plan/{student}`.

### 4.4 Payment History — `/fees/all-past-payments`

Eyebrow "Payments", title "Payment History", lede "Track and review all fee transactions in the system." Table: Student, Class, Amount, Reference, Date, Time. Empty: "No payment records found".

## 5. Automatic work

- Bulk payment upload runs as a background job and notifies the uploader.
- Every payment row updates the student's payment plans and is posted to the ledger ([10-fees-engine.md](10-fees-engine.md), 3.5).

## 6. Known gaps

- `payment_plan_installments` exists but is unused; instalments are computed, not stored.
- Bulk payment upload accepts CSV only, while other imports accept Excel.
- Bulk payments' reference is a timestamp, so the duplicate guard won't catch the same file uploaded twice.

## 7. Compare with the desktop app

- [ ] Does the main fees list explain **why** a student has no charge (no section, no type, no price for the class)?
- [ ] Are Brought fwd, Term fees, Adjustments, Paid and Balance shown as separate columns?
- [ ] Does taking a payment go straight to a printable receipt?
- [ ] Can payments be imported from a bank file, with a per-row failure report?
- [ ] Can one adjustment be applied to many students at once, with a preview of each new balance?
- [ ] Is a reduction prevented from taking a student below zero?
- [ ] Are payment plans tracked from real payments rather than ticked off by hand?
- [ ] Is there a weekly collections view?
