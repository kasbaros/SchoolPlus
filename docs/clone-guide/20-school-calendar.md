# 20 · School calendar: terms, academic years, next-year terms, re-onboarding

Terms decide everything else: billing, attendance, exams and report cards all follow the current term.

Main code: `TermController`, `AcademicYearController`, `ReonboardingController`, services in `app/Services/term/` (`TermManagementService`, `TermSetupService`, `NextYearTermsService`, `FeeStructureCarryForwardService`, `ReonboardingService`, `ReonboardingRosterService`, `ReonboardingImportService`), command `ManageTerms`, config `config/school_calendar.php`. Menu: **Settings → School calendar**.

---

## 1. Purpose

- Plan the school's terms and say which one is current.
- Add a whole year's terms in one go from suggested dates.
- Create next year's terms automatically so the school never runs off the end of its calendar.
- Close an academic year and keep its final figures.
- Bring a school back cleanly after it has missed whole terms (re-onboarding).

## 2. Data

| Table | Key columns |
|---|---|
| `terms` | `type`, `academic_year`, `start_date`, `end_date`, `is_current`, `is_provisional` (dates copied from last year, not yet confirmed) |
| `academic_years` | `year`, `status` (active/closed), `closed_at/by`, `closure_notes`, `closure_summary` (JSON of final figures) |

There is no separate year-to-term link: a year is "all terms with that `academic_year`".

## 3. Rules

### Terms

1. Term names: `1st Term`, `2nd Term`, `3rd Term`; tertiary schools use `1st Semester`, `2nd Semester`. The page says "term" or "semester" to match.
2. **Terms are added only through "Add terms"** (a dialog on the Terms page). There is no single "New term" form any more (removed 2026-12-19), and no seeder: terms drive billing and every school's dates differ, so the school always enters or checks them itself.
3. **Add terms, year:** the school picks **this year or next**, nothing else. The dialog opens on this year while one of its terms can still be added, otherwise next year.
4. **Add terms, suggested dates,** for each term of the year, in this order:
   - the school's own dates for the same term in the latest earlier year, moved on by the years between ("Based on your 1st Term 2025 dates");
   - the official dates for that year in `config/school_calendar.php` ("Official 2027 calendar"), entered by hand from the Ministry circular;
   - typical dates from the same file ("Typical dates, check the Ministry calendar"): 1st Term 2 Feb–1 May, 2nd 25 May–21 Aug, 3rd 14 Sep–4 Dec; semesters 19 Jan–15 May and 17 Aug–11 Dec.
   Copied and typical dates are moved to the nearest Monday (start) and Friday (end), at most 3 days either way.
5. **Add terms, what can be ticked:** a term that already exists shows "Already added" with its dates; a term whose suggested start is before today shows "Would have started on 2 Mar 2026. New terms must start today or later." Neither can be ticked. Every other term is ticked by default, with editable start and end dates and its length in weeks.
6. **Add terms, checks** (in the dialog as you type, and again on save):
   - no term may start before today;
   - each term must end after it starts ("1st Term must end after it starts.");
   - each term must start after the previous one ends, counting terms already on record ("3rd Term must start after 1st Term ends (30 Apr 2027)."); the dialog shows "It starts before 1st Term ends." and disables **Add terms**;
   - the term must fall in the chosen year; the dates may not overlap a term of another year;
   - at least one term must be ticked ("Tick at least one term to add.").
7. **Add terms, saving:** all or nothing. Saved terms are **confirmed** (the school has just checked them), not provisional. One audit entry ("Set up 2 term(s) for 2027", log `terms`, event `setup`) lists each term's dates. Message: "Added 1st Term and 3rd Term 2027." plus, if the school needs re-onboarding, "Next, re-onboard the school so the new term starts from a current class list."
8. A school's very first term is made current automatically.
9. Terms in the same year may not overlap; on edit: "The updated term dates overlap with an existing term in the same academic year."
10. **Ended terms are a record and can't be changed.**
11. The current term is the one flagged current, or the one whose dates contain today. The daily job keeps the flag right (see [10-fees-engine.md](10-fees-engine.md), 3.6).
12. **Confirm dates:** a provisional term shows "These dates were copied from last year. Check them with the school calendar." Confirming or editing it clears the flag: "Dates for 1st Term 2027 confirmed."
13. **"Provisional" does not hold billing.** The daily job moves a school into a provisional term and bills it like any other; the flag only drives the banner and reminders. (See Known gaps.)
14. Admin tools on the Terms page ("Term controls"): refresh status, quick sync, full sync, force a term current, and "Run full term update" (runs the daily job now). Forcing and syncing are refused while the school needs re-onboarding.

### Next year's terms

15. Once the **last term of the year** has started (3rd Term, or 2nd Semester), the daily job creates next year's terms by copying the latest dates for each term type, moved one year on, and flags them **provisional**.
16. It also copies this year's fees into next year's **first** term as drafts ([guide 11](11-fee-structures.md)).
17. The admin is emailed: "Next year's terms were set up with copied dates", listing each term's dates and asking them to correct and confirm.
18. A red banner on every page (for people who can edit terms) and a daily email continue until the dates are confirmed. The banner can't be dismissed.

### Academic years

19. A year **can be closed** once its last term has ended (whatever it's called) and none of its terms is current.
20. Missing terms are only a note, never a blocker (a school that joined mid-year must still be able to close its year).
21. Closing checks promotions against the school's next year that has terms, only for students billed in the year being closed.
22. **Closing saves the year's final figures** (students, fees, promotions) into `closure_summary`. It does **not** lock any data (see Known gaps).
23. Reopening is admin-only, with a confirm ("Keep it closed" to back out).

### Re-onboarding (a school back after missing whole terms)

24. If the school has missed at least one whole term (`TERM_REONBOARD_MIN_MISSED_TERMS`, default 1), the daily job and the term actions stop, and the Terms page shows "This school needs re-onboarding". Billing from year-old classes and balances would be wrong.
25. **Step 1, download the class list:** an Excel file of every student with a suggested status. Columns (their letters are the import contract): A Record ID, B Student code, C Name, D Gender, E Section then, F Class then, G Balance on record, H Why this suggestion, I Status, J Class, K Section, L Balance now, M Comment. A second sheet takes **new students**: Surname, First name, Other names, Gender, Class, Section, Balance now, Parent / guardian, Contact.
26. **Step 2, upload it back.** **Step 3, check the preview:** errors to fix in the file ("Fix these in the file, then upload it again"), warnings ("Worth a look"), class moves (From last term → To the resume term, count), leavers.
27. **Apply** (runs in the background, the page shows "Re-onboarding is running" and refreshes every 5 seconds), in one transaction:
    - move staying students to their new classes;
    - deactivate leavers and those who completed (alumni) with a deactivation log;
    - add new students;
    - copy fee structures into the resume term and make it current;
    - write opening ledger rows: `TERM_FEES` for the term; `TERM_TRANSITION` carrying **Balance now − term fees** if positive; if Balance now is below the term fees, the difference is credit (applied as `EXCESS_APPLICATION`, any remainder kept as `REONBOARD_OPENING_…_EXCESS`). **"Balance now" includes the resume term's fees** (an early version billed them twice);
    - recalculate every student.
28. A credit more than 10× the term's fees triggers a warning (the calculator would drop it).

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Academic Terms | `/terms` | Eyebrow "Academic", lede "Plan the school calendar and control which term is current. Fees, attendance and reports all follow the current term." Banners for re-onboarding, for "No current term", and "No terms ahead" (every term on record has ended) with **Add 2027 terms**. Header button **Add terms**. A timeline "All terms" grouped by year, each term with dates, current/provisional/ended state; ended terms locked ("Ended terms are kept as a record and can't be changed"). **Edit** opens a side panel (type, academic year, start, end). **Add terms** opens a dialog: year switch ("2026 · nothing to add", "2027 · 3 to add"), one row per term (tick, name and where the dates came from, start, end, weeks), notes on typical dates and re-onboarding, a live count ("3 terms will be added to 2027."), **Cancel** / **Add terms**. `/terms?setup=1` opens it directly (used by the dashboard's "Set up next term" and Academic years' "Add terms"; the old `?panel=create` also opens it). "Term controls" for admins. Empty: "Add your first terms" with **Add terms**. |
| Re-onboard school | `/terms/reonboarding` | Lede "Bring the school back from a current class list, so nobody is billed from last year's classes and balances." Steps 1–3 above, then Apply. When not needed: "Hima Green Hill is up to date" with **Go to Terms**. If the resume term doesn't exist: **Create the term the school comes back in** (opens Add terms). |
| Academic years | `/academic-years` | Lede "Each year is made from its terms. Close a year once its fees are settled; closing saves its final figures." One card per year with its terms as a bar, status, and Close / Reopen / "Year closed: final figures". Help: "Years come from terms", "Closing saves final figures", "Reopening is for admins". |
| Close a year | `/academic-years/{year}/closure-preview` | Lede "Go through the checks, look over the final figures, then close the year to save them." Checks list; final figures for Students, Fees and "Moves into 2027"; **Close the year** or **Not now**. |
| One year | `/academic-years/{year}` | Tiles: Total Students, Collection Rate, Promoted, Repeating, Graduated. |

## 5. Automatic work

`school:manage-terms` at 01:00 and 12:00: current term flag, billing at switch-over, next-year terms, draft fees, reminders, re-onboarding block ([10-fees-engine.md](10-fees-engine.md), 3.6).

## 6. Known gaps

- **Closing a year locks nothing.** Lock checks exist in code but are never called. Whether closing should lock data hasn't been decided; if it should, the page wording must change too.
- The development copy is an old snapshot with a future clock, so almost every school shows "needs re-onboarding" locally. That is expected there.
- Re-onboarding's Apply was tested only in rolled-back transactions plus one real repair.
- **Provisional terms still bill.** Next-year terms copied by the daily job are flagged provisional, but nothing in the switch-over checks the flag, so unchecked dates can start a term and bill it. Whether billing should wait for confirmed dates hasn't been decided.
- **A term already under way can't be added.** Both the model and Add terms refuse a start before today, so a school that comes back mid-term can't record the term it is in. (Re-onboarding needs that term.)
- `config/school_calendar.php` has no official years yet; until someone enters the Ministry dates, schools without history get typical dates.
- Add terms was tested with rolled-back saves and in a static copy of the page, not yet signed in.

## 7. Compare with the desktop app

- [ ] Does the desktop app know the current term from dates, a flag, or both?
- [ ] Does it create next year's terms itself, marked provisional until someone confirms them?
- [ ] How are terms added: one at a time, or a whole year at once from suggested dates? Where do the suggested dates come from?
- [ ] Do unconfirmed (copied) term dates stop billing until someone checks them?
- [ ] Are ended terms read-only?
- [ ] Does closing a year keep a snapshot of final figures? Should it lock anything?
- [ ] What happens when the app hasn't been used for a whole term? (Here: re-onboarding from a fresh class list rather than billing every missed term.)
