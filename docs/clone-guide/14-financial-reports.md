# 14 · Financial reports

Three fee reports for the head teacher and bursar: what came in against what was owed, who owes and for how long, and how fees are made up. Payment History is in [guide 12](12-fee-collections.md).

Main code: `app/Http/Controllers/others/ReportController.php` (live methods from about line 950; the top half is commented-out old code), views in `resources/views/content/reports/`. Menu: **Finance → Financial Reports**.

Every report page has a "What This Report Shows" and a "How To Use This Report" panel, and exports to Excel or PDF (`/export/{format}`).

---

## 1. Collection Summary — `/fee-reports/collection-summary`

Eyebrow "Reports", title "Collection Summary", lede "1st Term 2027 • What was owed this term, what came in, and what is still unpaid". Pick a term (defaults to the current one).

### How the figures are worked out (`collectionFigures`)

Every ledger row for the term is classified once:

| Figure | Meaning |
|---|---|
| Brought forward | Carried in from earlier terms |
| Total billed | This term's charges |
| Total due | Brought forward + billed |
| Adjustments | Reductions and write-offs (not cash) |
| Excess applied | Earlier credit used this term (not new money) |
| Collectible | Due − adjustments − excess applied |
| Total collected | Real cash received |
| Overpaid | Cash beyond what was owed (the `_EXCESS` rows), held as credit |
| Collected against fees | Collected − overpaid |
| Outstanding | What is still owed |
| Collection rate | Share of collectible that was collected |
| Students | Count with a balance, fully paid, partly paid, not paid at all |

Rules:
1. Excess applied and adjustments are never counted as cash.
2. An overpayment split into a main row and an `_EXCESS` row counts as **one** transaction.
3. Payment methods are read from the payment reference (cash, bank, SACCO, MSACCO API, bulk).

### Sections

- Headline figures (above).
- **By class:** Class, Students, Due, Cash collected, Outstanding, Rate, Progress bar.
- **By payment method:** Method, Transactions, Amount, % of Total.
- **Daily collections** line.
- **Students owing:** Student, Code, Contact, Outstanding.
- Empty: "No Collection Data".

## 2. Aged Receivables — `/fee-reports/aged-receivables`

Title "Aged Receivables", lede "Outstanding balances as of 16 Dec 2026 • 1st Term 2027". Filters: term, class, age bucket, minimum balance, search.

### Rules

4. A student's outstanding amount is their closing balance at the end of the chosen term.
5. **Age is counted from the oldest unpaid charge,** not the first charge ever. Payments clear the oldest charges first, so the report walks the student's charges from newest to oldest until the outstanding amount is used up; the charge where it stops gives the age. (The very first charge is usually long paid, so using it would make every debt look ancient.)
6. Three ages are shown: days since the term started ("Term"), days since that unpaid charge ("Fee"), and days since the last payment ("Payment").
7. Buckets, by the "Fee" age: **Current (0–30)** green, **Warning (31–60)** yellow, **Overdue (61–90)** orange, **Critical (91+)** red. Each has a count, an amount and a percentage.
8. Phone numbers are turned into +256 links for WhatsApp.

### Sections

- **Age Distribution** bar with the four buckets.
- Table: Student, Class, Parent / Guardian, Phone, Outstanding, Term, Fee, Payment (ages in days), Status (bucket) and Actions: **WhatsApp** (or "No phone number") and **Generate Letter** (a printable demand letter).
- Nothing owed: "All Clear!".

## 3. Fee Type Breakdown — `/fee-reports/fee-type-breakdown`

Title "Fee Structure Analysis", lede "Understanding how your school fees are structured". Filters: term (defaults to current), academic year, class level, day/boarding, component type.

- **By class level:** Class Level, Components, Total Amount, % of Total, Avg per Component.
- **Components:** Component Name, Type, Amount, Status (mandatory/optional).
- Empty: "No fee breakdowns yet", or "No fee breakdowns match these filters".

Only useful when prices have been split into components ([guide 11](11-fee-structures.md)).

## 4. Known gaps

- The controller still contains a commented-out copy of the old reports and an unused report builder (`builder`, `generate`, `reports` table).
- Fee Type Breakdown is mostly empty because few schools use components.

## 5. Compare with the desktop app

- [ ] Does the collection report separate real cash from credit applied and from reductions?
- [ ] Is an overpayment counted once, not twice?
- [ ] Are debts aged from the oldest **unpaid** charge?
- [ ] Is there a quick way to contact or send a letter to a family that owes?
- [ ] Is there a per-class and per-payment-method breakdown?
