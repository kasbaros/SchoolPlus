# 90 · Desktop comparison worksheet

Take this file to the computer with the Rust app. For each question, note what the desktop app does, then pick a verdict:

- **Same**: both apps do it the same way.
- **Desktop better**: keep the desktop way (and consider bringing it to the web app).
- **Port**: the web app's logic is better; bring it to the desktop app.
- **Not needed**: doesn't apply to a single-school desktop app.

## Worth porting first

Ranked by how much trouble they save. Each was learned the hard way on the web app (see the Known gaps sections).

1. **A ledger of rows as the single source of truth** for what each student owes, with balances worked out from it ([10](10-fees-engine.md)). Everything else (statements, receipts, reversals, reports, books) depends on it.
2. **A proper `kind` column on ledger rows** instead of reference prefixes. The web app's prefix lists drifted apart twice and caused double counting ([00](00-foundations.md) §8). The web app's `LedgerKind` list of kinds ([00](00-foundations.md) §4) is a ready-made enum to copy.
3. **Billing at the switch-over, safe to repeat:** bill the new term only after the old one ends plus a grace period; carry the balance in as its own row; apply credit as its own row; never bill twice ([10](10-fees-engine.md) §3.6).
4. **What was billed beats today's price;** price changes after billing become adjustment rows ([10](10-fees-engine.md) rule 3, [11](11-fee-structures.md)).
5. **Draft → confirmed → billed prices** with a reminder before billing ([11](11-fee-structures.md)).
6. **Receipts: one unbreakable running number, issued with every payment, cancelled only by reversal** ([13](13-receipts.md)).
7. **Duplicate payment guard** and a minimum amount; slip number required for bank and SACCO ([10](10-fees-engine.md) §3.3).
8. **Reliefs can't take a balance below zero** ([12](12-fee-collections.md) rule 15).
9. **Explain why a student wasn't billed** (no section, no type, no price for the class) ([12](12-fee-collections.md) rule 5).
10. **Imports that save the good rows, let you fix the bad ones, and can be undone** ([22](22-students.md)).
11. **Ending-term guards:** read-only ended terms, closed marks entry with audited reopen, no registers on holidays ([20](20-school-calendar.md), [30](30-exams-results.md), [40](40-attendance.md)).
12. **Automatic double-entry books from the fee ledger** if the desktop app needs accounts ([15](15-accounting.md)).

## Mistakes not to repeat

- Payment method stored in the reference instead of its own field.
- Running balances that go wrong when a row is inserted with an earlier date.
- Silently dropping data the code thinks is too large (the web app hid 155 students' credit this way until 2026-12-16): keep it and flag it instead.
- Dropping a large credit as a "data error" instead of keeping it.
- Bulk inserts that skip the side effects (ledger posting, plan progress).
- 1,400 lines of commented-out code left in the main service.
- A "provisional" flag that warns but doesn't actually hold billing: if dates need checking, make the check stop the switch-over.

## Every question, by module

### [10 · Fees engine and student statements](10-fees-engine.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the desktop app keep a ledger of rows with a running balance, or store a balance per student? A ledger is what makes statements, reversals and audits possible. | | |
| How does it tell charge, payment, carry-over, credit and adjustment rows apart? (Here: reference prefixes. Better: an enum.) | | |
| When is a new term billed: at term start, by a button, or automatically after a grace period? Can it run twice without double billing? | | |
| Does an unpaid balance carry into the next term as its own row, so the statement shows "brought forward"? | | |
| What happens to an overpayment? Is it held as credit and applied to the next term automatically? | | |
| Is the price picked by class level, day/boarding and (for secondary) USE/UPOLET type? | | |
| Does editing a price after billing change what students already owe? (Here: no; a separate adjustment row is written.) | | |
| Are adjustments made during the holiday picked up at the next billing? | | |
| Is there a guard against the same payment being recorded twice? | | |
| Is a minimum payment amount enforced (here 1,000)? Is a slip number required for bank and SACCO payments? | | |
| Can a receipt be cancelled, and does that reverse the payment with a new row rather than deleting it? | | |

### [11 · Fee structures, adjustment presets and Sync fees](11-fee-structures.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Is a price keyed by level + day/boarding + student type, or per class? | | |
| Are next term's prices copied forward automatically, and marked as drafts until someone confirms them? | | |
| Is there a reminder before billing if prices aren't confirmed? | | |
| Are prices locked once confirmed or billed? Is there a reopen-with-reason step? | | |
| If a price must change after billing, is the difference written as an adjustment row (not by changing the original charge)? | | |
| Are there reusable adjustment presets? | | |
| Can a price be split into components, and does anything use the split? | | |

### [12 · Fees collections, bulk payments, bulk adjustments, payment plans, payment history](12-fee-collections.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the main fees list explain **why** a student has no charge (no section, no type, no price for the class)? | | |
| Are Brought fwd, Term fees, Adjustments, Paid and Balance shown as separate columns? | | |
| Does taking a payment go straight to a printable receipt? | | |
| Can payments be imported from a bank file, with a per-row failure report? | | |
| Can one adjustment be applied to many students at once, with a preview of each new balance? | | |
| Is a reduction prevented from taking a student below zero? | | |
| Are payment plans tracked from real payments rather than ticked off by hand? | | |
| Is there a weekly collections view? | | |

### [13 · Receipts](13-receipts.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Are receipt numbers one running sequence that can't be duplicated, even with two cashiers? | | |
| Is a receipt created automatically with every payment, including imported ones? | | |
| Does it show balance after payment, or credit held? | | |
| Can a receipt be cancelled only with a reason, and does cancelling add a reversal row rather than delete? | | |
| Is cancelling restricted to the current term? | | |
| Are reprints counted? | | |

### [14 · Financial reports](14-financial-reports.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the collection report separate real cash from credit applied and from reductions? | | |
| Is an overpayment counted once, not twice? | | |
| Are debts aged from the oldest **unpaid** charge? | | |
| Is there a quick way to contact or send a letter to a family that owes? | | |
| Is there a per-class and per-payment-method breakdown? | | |

### [15 · Accounting: chart of accounts, journal, general ledger, trial balance, cash receipts book](15-accounting.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the desktop app keep double-entry books, or only a cash book? | | |
| Do fee charges, payments, reliefs and aid post to the books automatically, each traceable to a student? | | |
| Are carry-overs and credit moves kept **out** of the books (they are not new money)? | | |
| Is there a start date with an opening entry built from students' balances on that day? | | |
| Is there a check that the books agree with the student statements? | | |
| Are posted entries locked and corrected only by reversal? | | |
| Can a non-accountant record an expense in plain words ("paid from bank for utilities")? | | |

### [16 · Financial aid: sponsors, programmes, awards](16-financial-aid.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Is aid a credit row on the statement (so it shows and can be reversed), or a reduced price? | | |
| Are programmes reusable templates with budgets and places? | | |
| Are eligibility rules checked, with "who qualifies" and bulk award? | | |
| Is stacking of awards prevented? | | |
| Is aid applied automatically each term, and can a mid-term award be applied straight away? | | |
| Are sponsors' promises and payments tracked separately, with money held until given out? | | |

### [20 · School calendar: terms, academic years, next-year terms, re-onboarding](20-school-calendar.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the desktop app know the current term from dates, a flag, or both? | | |
| Does it create next year's terms itself, marked provisional until someone confirms them? | | |
| How are terms added: one at a time, or a whole year at once from suggested dates? Where do the suggested dates come from? | | |
| Do unconfirmed (copied) term dates stop billing until someone checks them? | | |
| Are ended terms read-only? | | |
| Does closing a year keep a snapshot of final figures? Should it lock anything? | | |
| What happens when the app hasn't been used for a whole term? (Here: re-onboarding from a fresh class list rather than billing every missed term.) | | |

### [21 · Classes, streams, departments, teachers and who teaches what](21-classes-staff.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Are classes modelled as level + stream, with fees by level? | | |
| Can students be moved between streams in bulk, with a reason and an undo, without touching fees or past results? | | |
| Are teachers deactivated with a reason rather than deleted? | | |
| Does the desktop app record which teacher teaches which subject in which class, per year? Can it suggest teachers and copy last year forward? | | |
| Can a school limit marks entry for a subject to its own teacher (plus the DOS and head teacher)? | | |

### [22 · Students: hub, profile, adding, import, mass edit, deactivation, statements](22-students.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Is the student code prefix + running number? Is there a legacy code for an older system? | | |
| Does adding a student bill them for the current term straight away? | | |
| Does changing day/boarding or type after billing post the price difference as an adjustment? | | |
| Does import save the good rows and let you fix the bad ones, instead of all-or-nothing? | | |
| Can an import be undone safely (only if nothing else was recorded since)? | | |
| Does import "update" mode protect fee-affecting fields and never blank out values? | | |
| Is deactivation reason-based and logged, never a delete? | | |
| Is the list grouped by class/stream/section, with actions on ticked students? | | |

### [23 · Year-end promotion (and demotion)](23-promotions.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Is promotion a single run for the whole school with a reviewable plan? | | |
| Is there an opening window near the end of the year? | | |
| Are graduates marked as alumni at the top level? | | |
| Can the latest run be undone? | | |
| Does promotion leave fees alone and let the next billing price the new class? | | |

### [24 · Subjects, electives and A-level combinations](24-subjects.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Are a student's subjects stored per year, with dated changes instead of overwrites? | | |
| Do changes after setup need approval? | | |
| Are A-level combinations and the subsidiary rule modelled? | | |
| Do marks entry and report cards use each student's own subjects? | | |
| Are subjects carried over on promotion (S3 → S4, S5 → S6)? | | |

### [25 · Duty roster and daily duty reports](25-duty-roster.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the desktop app keep a duty roster at all? If so, by week, by day or by weekend? | | |
| Are turns handed out fairly and carried on across terms, or typed in by hand? | | |
| Is there a daily duty report, and does it reuse the attendance registers for late-comers instead of retyping them? | | |
| Can the head teacher be alerted about a serious incident the same day? | | |
| Does the team get reminded before its turn? | | |
| Can a school run several duties (weekend, prep, games) on the same model? | | |

### [30 · Exams, marks entry, results and grading scales](30-exams-results.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the desktop app know which exam kinds each level should have (and none of BOT/MOT for new-curriculum O-level)? | | |
| Is there a one-click "set up this term's exams"? | | |
| Are marks graded as a percentage of the exam's max, using the highest band reached? | | |
| Are PLE aggregates and divisions, and UACE paper → subject → points, implemented? | | |
| Does marks entry close when the term moves on, with an audited reopen? | | |
| Does the mark sheet list only learners who take the subject? | | |
| Can marks entry for a subject be limited to its own teacher, with the DOS and head teacher as exceptions, on every save path including Excel? | | |
| Is there a progress board of missing marks? | | |

### [31 · Competence assessment (O-level): activities, projects, UNEB CA export](31-competence-assessment.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the desktop app handle the competence-based O-level (activities scored 1–3, 20/80 blend, no positions)? | | |
| Does it track the UCE project per learner across S3–S4? | | |
| Can it produce CA per candidate for UNEB, with gaps flagged? | | |

### [32 · Report cards](32-report-cards.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Is there one card per term combining all the term's exams, per level? | | |
| Does O-level show the 20/80 CA blend with no positions? | | |
| Are comment suggestions generated from results? | | |
| Is there a verification code or QR? | | |
| Can photos be bulk-loaded by file name = student code? | | |

### [40 · Attendance: registers, follow-ups and attendance plans](40-attendance.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the desktop app block registers on holidays, future days and days before the term? | | |
| Does a register start with everyone present? | | |
| Are guardians texted only for newly absent students? | | |
| Is there a "missing a lot" list and a "might need a plan" suggestion? | | |
| Are plans goal-based with a look-again date, a responsible person and dated notes? | | |
| Are plan goals expressed in plain words ("9 of every 10 days")? | | |

### [41 · Dashboard, notifications, search, interventions and texting](41-dashboard-notifications.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| What does the desktop app's home screen show? Is fee collection with ageing on it? | | |
| Does the app notify someone when automatic work fails (billing, copying fees)? | | |
| Is there one search box for students and pages? | | |
| How does the desktop app send texts (gateway, modem, none)? Are numbers normalised to +256? | | |

### [42 · Users, roles, permissions and audit trail (simplified for one school)](42-users-roles-audit.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Does the desktop app have more than one user? If so, are permissions per module ("collect payments", "cancel receipts", "enter marks")? | | |
| Is there an audit trail of money-changing actions? | | |
| Is cancelling receipts or adjusting fees limited to certain people? | | |

### [43 · School colour, logo, and the help and support pages](43-school-look-help.md)

| Question | Desktop app does | Verdict |
|---|---|---|
| Can the school set its colour and logo once, and does everything (screens and printouts) follow it? | | |
| Is dark mode built from the same colour? | | |
| Could the migration API be used to bring a school's web data into the desktop app? | | |
