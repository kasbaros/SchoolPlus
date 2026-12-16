# 20 · School calendar: terms, academic years, next-year terms, re-onboarding

Terms decide everything else: billing, attendance, exams and report cards all follow the current term.

Main code: `TermController`, `AcademicYearController`, `ReonboardingController`, services in `app/Services/term/` (`TermManagementService`, `NextYearTermsService`, `FeeStructureCarryForwardService`, `ReonboardingService`, `ReonboardingRosterService`, `ReonboardingImportService`), command `ManageTerms`. Menu: **Settings → School calendar**.

---

## 1. Purpose

- Plan the school's terms and say which one is current.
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
2. **New term:** start date not before today ("The start date must not be earlier than today for new terms."), end date after start, academic year a 4-digit year.
3. Terms in the same year may not overlap: "The new term dates overlap with an existing term." (on edit: "…with an existing term in the same academic year.").
4. A school's very first term is made current automatically.
5. **Ended terms are a record and can't be changed.**
6. The current term is the one flagged current, or the one whose dates contain today. The daily job keeps the flag right (see [10-fees-engine.md](10-fees-engine.md), 3.6).
7. **Confirm dates:** a provisional term shows "These dates were copied from last year. Check them with the school calendar." Confirming or editing it clears the flag: "Dates for 1st Term 2027 confirmed."
8. Admin tools on the Terms page ("Term controls"): refresh status, quick sync, full sync, force a term current, and "Run full term update" (runs the daily job now). Forcing and syncing are refused while the school needs re-onboarding.

### Next year's terms

9. Once the **last term of the year** has started (3rd Term, or 2nd Semester), the daily job creates next year's terms by copying the latest dates for each term type, moved one year on, and flags them **provisional**.
10. It also copies this year's fees into next year's **first** term as drafts ([guide 11](11-fee-structures.md)).
11. The admin is emailed: "Next year's terms were set up with copied dates", listing each term's dates and asking them to correct and confirm.
12. A red banner on every page (for people who can edit terms) and a daily email continue until the dates are confirmed. The banner can't be dismissed.

### Academic years

13. A year **can be closed** once its last term has ended (whatever it's called) and none of its terms is current.
14. Missing terms are only a note, never a blocker (a school that joined mid-year must still be able to close its year).
15. Closing checks promotions against the school's next year that has terms, only for students billed in the year being closed.
16. **Closing saves the year's final figures** (students, fees, promotions) into `closure_summary`. It does **not** lock any data (see Known gaps).
17. Reopening is admin-only, with a confirm ("Keep it closed" to back out).

### Re-onboarding (a school back after missing whole terms)

18. If the school has missed at least one whole term (`TERM_REONBOARD_MIN_MISSED_TERMS`, default 1), the daily job and the term actions stop, and the Terms page shows "This school needs re-onboarding". Billing from year-old classes and balances would be wrong.
19. **Step 1, download the class list:** an Excel file of every student with a suggested status. Columns (their letters are the import contract): A Record ID, B Student code, C Name, D Gender, E Section then, F Class then, G Balance on record, H Why this suggestion, I Status, J Class, K Section, L Balance now, M Comment. A second sheet takes **new students**: Surname, First name, Other names, Gender, Class, Section, Balance now, Parent / guardian, Contact.
20. **Step 2, upload it back.** **Step 3, check the preview:** errors to fix in the file ("Fix these in the file, then upload it again"), warnings ("Worth a look"), class moves (From last term → To the resume term, count), leavers.
21. **Apply** (runs in the background, the page shows "Re-onboarding is running" and refreshes every 5 seconds), in one transaction:
    - move staying students to their new classes;
    - deactivate leavers and those who completed (alumni) with a deactivation log;
    - add new students;
    - copy fee structures into the resume term and make it current;
    - write opening ledger rows: `TERM_FEES` for the term; `TERM_TRANSITION` carrying **Balance now − term fees** if positive; if Balance now is below the term fees, the difference is credit (applied as `EXCESS_APPLICATION`, any remainder kept as `REONBOARD_OPENING_…_EXCESS`). **"Balance now" includes the resume term's fees** (an early version billed them twice);
    - recalculate every student.
22. A credit more than 10× the term's fees triggers a warning (the calculator would drop it).

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Academic Terms | `/terms` | Eyebrow "Academic", lede "Plan the school calendar and control which term is current. Fees, attendance and reports all follow the current term." Banners for re-onboarding and for "No current term". A timeline "All terms" grouped by year, each term with dates, current/provisional/ended state; ended terms locked ("Ended terms are kept as a record and can't be changed"). New and Edit open a side panel (type, academic year, start, end). "Term controls" for admins. Empty: "Add your first term". |
| Re-onboard school | `/terms/reonboarding` | Lede "Bring the school back from a current class list, so nobody is billed from last year's classes and balances." Steps 1–3 above, then Apply. When not needed: "Hima Green Hill is up to date" with **Go to Terms**. If the resume term doesn't exist: **Create the term the school comes back in**. |
| Academic years | `/academic-years` | Lede "Each year is made from its terms. Close a year once its fees are settled; closing saves its final figures." One card per year with its terms as a bar, status, and Close / Reopen / "Year closed: final figures". Help: "Years come from terms", "Closing saves final figures", "Reopening is for admins". |
| Close a year | `/academic-years/{year}/closure-preview` | Lede "Go through the checks, look over the final figures, then close the year to save them." Checks list; final figures for Students, Fees and "Moves into 2027"; **Close the year** or **Not now**. |
| One year | `/academic-years/{year}` | Tiles: Total Students, Collection Rate, Promoted, Repeating, Graduated. |

## 5. Automatic work

`school:manage-terms` at 01:00 and 12:00: current term flag, billing at switch-over, next-year terms, draft fees, reminders, re-onboarding block ([10-fees-engine.md](10-fees-engine.md), 3.6).

## 6. Known gaps

- **Closing a year locks nothing.** Lock checks exist in code but are never called. Whether closing should lock data hasn't been decided; if it should, the page wording must change too.
- The development copy is an old snapshot with a future clock, so almost every school shows "needs re-onboarding" locally. That is expected there.
- Re-onboarding's Apply was tested only in rolled-back transactions plus one real repair.

## 7. Compare with the desktop app

- [ ] Does the desktop app know the current term from dates, a flag, or both?
- [ ] Does it create next year's terms itself, marked provisional until someone confirms them?
- [ ] Are ended terms read-only?
- [ ] Does closing a year keep a snapshot of final figures? Should it lock anything?
- [ ] What happens when the app hasn't been used for a whole term? (Here: re-onboarding from a fresh class list rather than billing every missed term.)
