# 00 · Foundations

What every module relies on: the stack, the school profile, the student classification that drives fees, the design kit, the conventions, and the work that runs on its own.

Sign-in, two-step login and the way data is kept apart between schools are left out (see the [README](README.md)).

---

## 1. Stack

| Layer | Web app | Notes for the desktop app |
|---|---|---|
| Language and framework | PHP 8.3, Laravel 10 | Business logic lives in `app/Services/<domain>/`; controllers are thin-ish (some older ones are not). |
| Pages | Blade templates, Bootstrap 5, a little Livewire 3 | Most pages are server-rendered HTML with small inline scripts (fetch + JSON). |
| Database | MySQL 8 | 106 tables; see [01-data-model.md](01-data-model.md). |
| Queue and cache | Redis, Laravel queues, Horizon | Long jobs (term switch-over, re-onboarding, fee refresh) run in the background. |
| Spreadsheets | Maatwebsite Excel | Imports and exports (.xlsx). |
| PDFs | DomPDF | Receipts, report cards, statements. |
| Texts | `App\Services\SMS\SMSService` | Driver set by `SMS_DRIVER` (`log` while developing, so nothing is really sent). |

## 2. The school profile

On the web the `schools` table has one row per school. On desktop this is a single settings record. The fields that change behaviour:

| Field | Meaning | Where it matters |
|---|---|---|
| `name`, `address`, `email`, `logo` | Shown on every printed document | Receipts, report cards, statements, page headers |
| `prefix` | Short code, e.g. `HGH` | Receipt numbers (`HGH-R000123`), student codes |
| `type` | `pre-primary`, `primary`, `nursery-primary`, `secondary`, `tertiary` | Fees: secondary schools price by student type (USE, UPOLET…); primary schools don't. Exams: grading rules. Report cards: layout. |
| `levels` | JSON like `{"min":"S1","max":"S6"}` | Which class levels the school runs |
| `brand_color`, `logo_watermark` | The school colour and how faint the logo watermark is | Whole UI and printed documents ([guide 43](43-school-look-help.md)) |
| `report_card_settings` | JSON of report card options | Report cards |
| `msacco_number` | The school's account at the MSACCO bank | Payments arriving from the bank |

### Class levels

Every class has a numeric `level`. Fees are priced per level, not per class, so S1 East and S1 West share one price.

```
Baby 1, Middle 2, Top 3,
P1 4 … P7 10,
S1 11 … S6 16,
First Year 17 … Fourth Year 20
```

Source: `FeesCalculationService::LEVEL_MAPPINGS`.

## 3. How a student is classified (this drives fees)

Three things pick the price a student pays:

| Student field | Values seen | Matches fee structure field |
|---|---|---|
| Class → `level` | 1–20 | `fees_structures.class_level` |
| `section` | `day`, `boarding` (old rows have capitals) | `fees_structures.scholar_type` (compared in lower case) |
| `student_type` | `Default`, `USE`, `Non-USE`, `UPOLET`, `Non-UPOLET` | `fees_structures.scholar_segment` (case-insensitive). **Only for secondary schools.** Primary schools always use `Default`. |

USE and UPOLET are Uganda's government-sponsored secondary programmes, so those students pay a different (lower) amount.

A secondary student with no `student_type` can't be billed. The calculation flags `requires_student_type_update` and stops for that student.

## 4. The student ledger is the source of truth

The most important design decision in the app: **every amount a student owes or pays is a row in `student_statements`**, and balances are worked out from those rows.

- `transaction_type`: `debit` (adds to what is owed) or `credit` (reduces it).
- `amount`: always positive.
- `balance`: the running balance after this row. The latest row by `transaction_date`, then by `id`, is the student's balance across all terms.
- `term_id`: which term the row belongs to. It is **not** always the term whose dates contain `transaction_date`: an early payment for next term carries next term's id.
- `reference`: a coded prefix that says what kind of row it is. **Code recognises rows by this prefix**, so the vocabulary below is effectively part of the schema.

### Reference vocabulary

| Reference | Type | Written by | Meaning |
|---|---|---|---|
| `TERM_FEES_<term>_<year>` | debit | Term switch-over | This term's fees from the fee structure |
| `TERM_TRANSITION_<term>_<year>` | debit (credit if the student opens in credit) | Term switch-over | Balance carried in from the previous term |
| `TERM_INITIAL…` | debit | Older opening rows | Opening balance when a school or student started |
| `BULK_UPLOAD_FEES_…` | debit | Bulk fee upload | Replaces the structure amount for that term |
| `FEES RECORDED AFTER SINGLE STUDENT CREATION` | debit | Adding one student | First bill for a new student |
| `EXCESS_APPLICATION_<term>_<year>` | credit | Term switch-over | Last term's overpayment applied to this term |
| `<method>` e.g. `CASH PAYMENT`, `BANK DEPOSITED`, `PAID AT SACCO`, `BULK_PAYMENT…`, `MSACCO_<id>` or a bank number | credit | Payments | Money received. The amount is only the part that clears what is owed. |
| `<payment ref>_EXCESS` | credit | Payments | The part of a payment beyond what was owed (an overpayment held as credit). Its `balance` is 0. |
| `EXCESS_USED_<id>` | credit | Adjustments | Credit used to cover an added charge |
| `FEES_ADJUSTMENT_<id>` | debit or credit | Fee adjustment from a preset | Increment (debit) or reduction (credit) |
| `CUSTOM_ADJUSTMENT_…` | debit or credit | One-off adjustment | As above, with a typed description |
| `BULK_FEES_ADJUSTMENT_…`, `BULK_ADJUSTMENT_CUSTOM…` | debit or credit | Bulk adjustments | Same, for many students at once |
| `FEES_STRUCTURE_ADJUSTMENT_…` | debit or credit | Editing a fee structure after billing | The difference between the old and new price |
| `AID-…` | credit | Financial aid | Aid applied to the term |
| `REV-AID-…` | debit | Financial aid | Aid reversed |
| `REVERSAL_<statementId>_PAYMENT` | debit | Cancelling a receipt | Undoes a payment row |
| `PRE_TERM_PAYMENTS_…` | credit | Old code | Ignored by the calculation |

The adjustment prefixes are defined once in `StudentStatement::ADJUSTMENT_PREFIXES`, with the helpers `whereAdjustment()` and `whereNotAdjustment()`.

**`App\Support\LedgerKind`** (added 2026-12-16) is the one place that names each row's kind from its reference: term fees, opening balance, uploaded fees, new-student fees, charge, carry-in, adjustment, payment, overpayment, credit applied, credit used, credit created, aid, aid reversal, payment reversal, ignored, and *other* (not recognised: check it). A row with no reference is a charge if it is a debit; a credit is aid if its description mentions a bursary or scholarship, otherwise a payment. It also holds the two different "paid" totals the app uses:

- **Term credits** (`scopeTermCredits`): what the fees engine counts as settled for a term. Includes credit brought forward and aid; leaves out overpayment parts, credit used, old pre-term rows and adjustments.
- **Money received** (`scopeMoneyReceived`): what the fees pages and dashboard count as received. Leaves out credit brought forward and overpayment parts.

The fees calculation, the fees pages and the dashboard now use these two instead of their own copies. About a dozen other files (receipts, GL posting, weekly collections, statements, re-onboarding, payment plans) still test prefixes themselves (see section 8).

A `kind` column is prepared but **not yet added**: migration `2026_12_16_090000_add_kind_to_student_statements` (not committed, not run). Once it exists, every saved row is stamped with its kind, and `php artisan ledger:fill-kinds` previews (or with `--write` fills) the kind of older rows. A dry run on the development copy recognised every row.

**For the desktop app:** use a proper `kind` column (an enum, with the values listed above) instead of reference prefixes. Keep the free-text reference for the human-readable slip number.

### Two summary tables kept in step with the ledger

- `fees`: one row per student per term, with `expected_amount` (total billed including brought forward), `amount_paid`, `amount_due` and `excess_amount`. Rewritten every time `calculateTermFees` runs. It is a cache for fast lists, not the truth.
- `students.fees_balance` and `students.current_amount_due`: the headline balance. Positive means owed; negative means credit held. Only updated from the **latest started term**, so recalculating an old term never overwrites it.

## 5. Terms drive everything

- A term has `type` (`1st Term`, `2nd Term`, `3rd Term`), `academic_year` (e.g. `2027`), `start_date`, `end_date`, `is_current` and `is_provisional`.
- Terms have **no name column**. Display them as `type + ' ' + academic_year`.
- The current term is the one flagged `is_current`, or failing that the one whose dates contain today.
- **Holidays** are the gaps between terms. Several modules refuse work in a holiday: attendance registers, for example.
- **Billing happens at the switch-over, not at term start.** The switch-over runs once the previous term has ended plus a grace period (`TERM_TRANSITION_GRACE_PERIOD_DAYS`, default 5). Details are in [10-fees-engine.md](10-fees-engine.md).

## 6. Design kit

All redesigned pages use one small kit. On desktop, mirror these as shared components.

**Stylesheet:** `glass.css`. Colours are CSS variables named `--tk-*`:

| Token | Use |
|---|---|
| `--tk-ink`, `--tk-ink-2`, `--tk-ink-3` | Text: main, secondary, faint |
| `--tk-surface`, `--tk-surface-2`, `--tk-raised` | Backgrounds: page, panels, raised cards |
| `--tk-border`, `--tk-border-strong` | Lines |
| `--tk-primary`, `--tk-primary-soft`, `--tk-primary-strong`, `--tk-primary-ink` | The school colour and its tints |
| `--tk-ok`, `--tk-warn`, `--tk-bad` (+ `-soft`) | Status: good, needs attention, problem |
| `--tk-radius`, `--tk-ease` | Corner radius and the standard animation curve |

Dark mode is a second set of the same tokens, switched by `body[data-theme="dark"]`.

**Components** (`resources/views/components/sp/`):

| Component | What it is |
|---|---|
| `x-sp.page-header` | Page title with an optional small label above it (`eyebrow`), a one-line explanation (`lede`) and an action area on the right |
| `x-sp.stat` | A figure tile: label, big number, small note |
| `x-sp.box` | A panel with a title |
| `x-sp.empty` | Empty state: what's missing and the one action that fixes it |
| `x-sp.pager` | Pagination |

Classes: `.sp-page` (page wrapper), `.sp-button` with `sp-go` (main action), `sp-quiet` (secondary), `sp-plain` (text-only), `sp-sm` (small); `.sp-ctl` (form controls); `.sp-dialog` (modals).

### UI conventions used across the redesigned pages

- **Plain words.** Labels say what things are to a school bursar ("Brought forward", "Take a register"), not database terms.
- **One main action per page,** in the header on the right.
- **Ask before anything that writes money.** Payments and adjustments show a confirm step with the amount and the new balance.
- **Show the effect before saving** wherever possible: previews for imports, bulk adjustments, sync fees and re-onboarding.
- **Errors sit next to the field,** and the page scrolls to the first one.
- **Modals for short tasks, full pages for long forms.** A modal must keep its buttons on screen at 1366×768.
- **Numbers are right-aligned,** money shown as `UGX 1,250,000`, a minus for credit.
- **Never offer a destructive action without saying what it undoes.**

## 7. Work that runs on its own

Scheduled in `app/Console/Kernel.php`:

| When | Command | What it does |
|---|---|---|
| 01:00 and 12:00 daily | `school:manage-terms --school-id=all` | The term switch-over: sets the current term, bills the new term, creates next year's provisional terms, copies draft fees, sends reminders. See [10-fees-engine.md](10-fees-engine.md). |
| 02:30 daily | `gl:post-fees` | Posts the day's fee rows into the general ledger (only for schools whose books have been started). |
| 03:00 daily | `fees:check-drift` | Compares the ledger with the fee rows and reports differences. |
| Fridays 14:00, Wednesdays 14:00 | `duty:remind --rotation=weekly` / `weekend` | Reminds each duty team before its turn (text and in-app). See [25-duty-roster.md](25-duty-roster.md). |
| 03:00 daily | `school:update-active-status` | Marks schools active or inactive (multi-school only; desktop can skip). |
| Hourly / 5 min | `telescope:prune`, `horizon:snapshot` | Developer tooling (skip). |

Background jobs (`app/Jobs/`): `RefreshStudentFeesJob` (recalculate a student's fees), `FixTermFeesBalancesJob` (repair balances), `ProcessBulkFeePayments` (bulk payment upload), `ApplyReonboardingJob` (re-onboarding import), `AuditStudentFeesJob` (fee audit).

**For the desktop app:** there is no server clock running at 01:00, so the switch-over has to run when the app opens (and perhaps on a timer while it stays open). It must be safe to run twice; the web version is.

## 8. Known weaknesses worth not copying

1. **Statement kinds are recognised by reference prefixes.** A missed prefix has caused real double counting twice. Since 2026-12-16 the "paid" totals in the fees calculation, fees pages and dashboard share one definition (`LedgerKind`), but receipts, GL posting, weekly collections and several other files still keep their own lists, and the `kind` column isn't added yet. Use an enum column on desktop.
2. **Desk payments store the payment method in `reference`** (`CASH PAYMENT`, `BANK DEPOSITED`). The method should be its own column. Receipts now store `method` separately.
3. **`FeesCalculationService.php` has 1,400 lines of commented-out old code** at the top. Only the class from line ~1395 is live.
4. **The running `balance` column can go wrong** when a row is inserted with an earlier date than existing rows. Some code rebalances later rows (`rebalanceStatementsAfter`), not all. On desktop, either compute balances on read or always rebalance after an insert.
5. ~~An overpayment more than 10× the term's fees is dropped.~~ Fixed 2026-12-16: credit is always kept; an unusually large one (more than 10× what was billed) is only logged as "Unusually large credit kept; please check it". When this went live, 155 students had credit that had been hidden (UGX 16.4 million, 134 of them at one school); it now carries at the next switch-over.
