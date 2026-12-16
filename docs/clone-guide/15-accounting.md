# 15 · Accounting: chart of accounts, journal, general ledger, trial balance, cash receipts book

Double-entry books for the school. The fees side posts itself from the student ledger; anything else (expenses, salaries, other income) is entered by hand in the journal.

Main code: `app/Services/accounting/` (`GlPostingService`, `JournalService`, `LedgerService`, `ChartOfAccountsService`, `CashReceiptsBookService`), controllers in `app/Http/Controllers/accounting/`, views in `resources/views/content/accounting/`. Menu: **Finance → Accounting**, and **Settings → Accounting setup**. Permission: `manage accounting`.

---

## 1. Purpose

- Keep proper books with balanced entries (total debits = total credits) on a chart of accounts.
- Post every term fee, payment, relief and aid award automatically from the date the books start, each entry traceable to a student.
- Let the bursar record other transactions in plain words ("what happened, how much, from which account to which") without knowing debit and credit rules.
- Show any account's history, a trial balance, and a cash receipts book by channel.
- Check that the books agree with the student statements.

## 2. Data

| Table | Key columns |
|---|---|
| `accounts` | `code` (4 digits), `name`, `type` (asset, liability, equity, income, expense), `parent_id` (headings have children), `normal_balance` (debit/credit), `description`, `is_system` (standard account: can be deactivated, not deleted), `is_active`; soft-deleted |
| `journal_entries` | `entry_no` (`JE-000001` manual, `FE-000001` fees), `entry_date`, `term_id`, `memo`, `reference`, `source_type` (manual, student_statement, sponsor_contribution, opening), `source_id`, `status` (draft, posted, void), `total`, `reverses_id`, `reversed_by_id`, `posted_at/by` |
| `journal_lines` | `journal_entry_id`, `line_no`, `account_id`, `debit`, `credit` (one of them), `student_id`, `sponsor_id`, `memo` |
| `gl_settings` | One row: `enabled`, `start_date`, `opening_entry_id`, `accounts` (JSON: which account plays each role), `last_swept_at` |

## 3. Rules

### 3.1 Chart of accounts

1. **Install defaults** creates a standard Ugandan school chart (codes set the order):

   | Code | Account | Type |
   |---|---|---|
   | 1000 | Cash and bank (heading): 1010 Cash on hand, 1020 Bank account, 1030 Mobile money, 1040 Sacco account | asset |
   | 1100 | Student fees receivable | asset |
   | 1200 | Prepaid expenses | asset |
   | 1500 | Fixed assets (heading): 1510 Land and buildings, 1520 Furniture and equipment, 1530 Motor vehicles | asset |
   | 2000 | Accounts payable | liability |
   | 2100 | Student prepayments | liability |
   | 2150 | Sponsor funds held | liability |
   | 2200 / 2300 / 2400 | Accrued expenses / PAYE and NSSF payable / Loans | liability |
   | 3000 / 3100 / 3200 | Accumulated fund / Current year surplus / Opening balance equity | equity |
   | 4000 | Fee income (heading): 4010 Tuition fees, 4020 Boarding fees, 4030 Other fees | income |
   | 4100 | Bursaries and waivers (runs on the **debit** side: it reduces income) | income |
   | 4200 | Other income | income |
   | 5000–5800 | Salaries and wages, Teaching materials, Food and catering, Utilities, Repairs and maintenance, Transport, Administration, Bank and mobile money charges, Depreciation | expense |

2. Headings and inactive accounts can't take postings.
3. Standard accounts can be deactivated, not deleted. An account with children can't be deleted.
4. An account whose normal side is unusual for its type is marked "Runs on the opposite side to other income".

### 3.2 Journal entries

5. An entry needs **at least two lines**, each with an account and either a debit or a credit (not both, not negative). Totals must match: "Debits (500,000) and credits (450,000) don't match…". Messages name the line: "Line 2: choose an account."
6. Entries are saved as **drafts** or posted straight away. Only drafts can be edited or deleted.
7. **Posted entries are locked.** To correct one, **reverse** it: a new entry with the sides swapped, memo "Reversal of JE-000012 — reason". A reversal can't be dated before the original, can't itself be reversed, and an entry can only be reversed once.
8. Numbers: `JE-` + 6 digits for manual entries (next = highest + 1), `FE-` for fee postings.
9. The entry's term is found from its date.

### 3.3 Posting fees automatically

10. Every new student ledger row dated on or after the start date becomes one fee entry, classified from its reference:

    | Kind | Ledger rows | Debit | Credit |
    |---|---|---|---|
    | Term fees (`billing`) | `TERM_FEES_`, `TERM_INITIAL`, `BULK_UPLOAD_FEES`, first bill, `FEES_STRUCTURE_ADJUSTMENT` debit | 1100 Receivable | 4010 Fee income |
    | Extra charge | adjustment debits | 1100 Receivable | 4030 Other charges |
    | Fee structure reduction | `FEES_STRUCTURE_ADJUSTMENT` credit | 4010 Fee income | 1100 Receivable |
    | Relief | adjustment credits | 4100 Reliefs and aid | 1100 Receivable |
    | Financial aid | `AID-…` credits, scholarships | 4100 (or 2150 Sponsor funds when a sponsor paid) | 1100 Receivable |
    | Payment | money received (and its `_EXCESS` part) | the cash/bank/SACCO/mobile account for its method | 1100 Receivable |
    | Cancelled payment | `REVERSAL_…_PAYMENT` | 1100 Receivable | the payment's account |
    | Aid reversed | `REV-AID-…` | 1100 Receivable | 4100 |
    | Skipped | `TERM_TRANSITION`, `EXCESS_APPLICATION`, `EXCESS_USED_`, `EXCESS_CREATED_`, `PRE_TERM_PAYMENTS` | (not posted: money already counted) | |
    | Needs review | anything unrecognised | (not posted; listed for a person to look at) | |

11. Payment methods map to accounts: cash → 1010, bank and bulk uploads → 1020, SACCO and MSACCO → 1040, mobile money → 1030, other → 1010. The method is read from the reference or, failing that, the description.
12. Each fee entry line carries the `student_id`, so any figure can be traced back to a student.
13. Posting happens when the row is created, plus a nightly catch-up at 02:30 (`gl:post-fees`) for anything missed.
14. **Sponsor money**: a sponsor's payment is posted Dr cash/bank, Cr 2150 Sponsor funds held. When aid is given out from it, Dr 2150, Cr Receivable.

### 3.4 Starting the books (Ledger setup)

15. Pick a start date and choose which account plays each role (defaults from the chart). Missing roles: "Choose an account for: Fee income, Bank deposits."
16. Enter what each cash/bank account held on the start date, and sponsor money still held.
17. **Preview**, then **Start the books?**. In one transaction: save settings, post an **opening entry** (students' balances on the start date: owed → Dr Receivable; in credit → Cr Prepayments; cash balances; difference → 3200 Opening balance equity), then post every fee row from the start date.
18. Once started it can't be started again: "The ledger is already running for this school."
19. **Check:** "Do the books agree with the statements?" compares receivable less prepayments in the ledger with the total of students' balances today, and sponsor money held with the aid records. Differences are shown with "Lines that need a look".

### 3.5 Reports

20. **General ledger:** every account with opening balance, movements and closing balance for a period; open an account to see its lines with a running balance. Prints as shown.
21. **Trial balance:** every account's balance on one date in two columns; the totals must agree. Accounts with an unexpected sign are flagged.
22. **Cash receipts book:** every money-in row from the student ledger, by channel (cash, bank, SACCO, MSACCO, bulk…), with a running total. Read-only. The channel is guessed from the narration because the student ledger has no method column. Bulk uploads count as real money even when narrated "Reconciliation". Waivers and other non-cash credits are left out unless asked for.

## 4. Pages

| Page | Address | What it shows |
|---|---|---|
| Cash receipts book | `/accounting/cash-receipts` | "By channel" bar (share per channel), then Receipts: Reference, Student, Class, Channel, Memo, Amount, Running total. Date filters, export. |
| Journal | `/accounting/journal` | Lede "Every entry in the general ledger. Each one balances: total debits equal total credits. Posted entries are locked; to correct one, reverse it." Table: Entry, Date, Description, Accounts, Amount, Status. Filters. Empty states for "isn't set up yet", "Set up the chart of accounts first", "No journal entries yet", "No entries match these filters". |
| New journal entry | `/accounting/journal/create` | Lede "Tell us what happened and how much. We write the debits and credits for you." Step "When, and what for?" (date, description, reference), step "How much, and which accounts?" with two pickers: money **from** (credited) and money **to** (debited). An "Entry lines" mode for split entries. Save draft or post ("Post this entry to the ledger?"). |
| Journal entry | `/accounting/journal/{id}` | Header and lines (Account, Debit, Credit, each account links to its ledger), post, delete draft ("Delete draft JE-000012?"), reverse with date and reason. |
| General ledger | `/accounting/ledger` | Accounts with opening, debits, credits, closing; expand one for its lines (Date, Entry, Description, Debit, Credit, Balance). Print. |
| Trial balance | `/accounting/trial-balance` | Lede "Every account's balance on one date, in two columns. If the books are in order, the debit and credit totals are equal." Code, Account, Debit, Credit; totals; date picker with "Back to today". |
| Chart of accounts | `/accounting/chart-of-accounts` | Lede "Every account the school's books will post to, grouped by what it records. Codes set the order: assets start at 1000, expenses at 5000." Grouped by type; add, edit, deactivate, delete ("Delete account?"). Empty: "Set up your chart of accounts" with **Install defaults**. |
| Ledger setup | `/accounting/setup` | Lede "Start the books on a date, and every term fee, payment, relief and aid award from then on posts to the ledger by itself." Role accounts, opening cash, sponsor money, preview, start; afterwards the agreement check and lines needing review, plus **Post now**. |

Each accounting page has a help panel (`_help`): words used on the page, how-tos, a "Debit or credit?" table (Account type, Goes up with, For example) and worked examples.

## 5. Automatic work

- Every new ledger row and sponsor contribution posts itself (`AppServiceProvider` model events).
- `gl:post-fees` at 02:30 posts anything missed.

## 6. Known gaps

- Only one school has started its books on the development copy (no backup was taken first and no cash opening figures were entered).
- Expenses have no module of their own; they go through manual journal entries.
- The cash receipts book guesses channels from narration.

## 7. Compare with the desktop app

- [ ] Does the desktop app keep double-entry books, or only a cash book?
- [ ] Do fee charges, payments, reliefs and aid post to the books automatically, each traceable to a student?
- [ ] Are carry-overs and credit moves kept **out** of the books (they are not new money)?
- [ ] Is there a start date with an opening entry built from students' balances on that day?
- [ ] Is there a check that the books agree with the student statements?
- [ ] Are posted entries locked and corrected only by reversal?
- [ ] Can a non-accountant record an expense in plain words ("paid from bank for utilities")?
