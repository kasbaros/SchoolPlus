# SchoolPlus clone guide

A developer manual for rebuilding SchoolPlus module by module, page by page, without having to read the PHP. It is written so each module can be laid next to the matching part of the Rust desktop app to see which logic is better, missing or different.

**Scope.** This guide describes the web app as it stands on branch `schoolplus-v2-playground` (December 2026; last updated 2026-12-19 for Add terms, and 2026-12-18 for the duty roster, Who teaches what and the 2026-12-16 fixes). Two areas are left out on purpose because the desktop app works differently:

- **Sign-in and account security** (login, two-step login, password resets, invitations, set-up links).
- **Keeping schools' data apart** (the web app serves many schools from one database and filters every query by school). The desktop app serves one school, so wherever this guide mentions a school, read it as "the school".

## How each module guide is laid out

Every module file uses the same sections, so they compare cleanly with the desktop app:

1. **Purpose**: what the module is for, in plain words.
2. **Data**: the tables it reads and writes (full columns are in [01-data-model.md](01-data-model.md)).
3. **Rules**: the business rules as numbered statements, each with a pointer to the code that enforces it. These are the parts worth porting.
4. **Pages**: every screen, with its address, what it shows, its fields, validation, actions and messages.
5. **Automatic work**: scheduled jobs, background jobs and side effects (texts, ledger postings, notes).
6. **Known gaps**: problems found and work that was deferred.
7. **Compare with the desktop app**: questions to answer on the other computer, to decide what to port.

## Contents

| # | Guide |
|---|---|
| 00 | [Foundations](00-foundations.md): stack, school profile, how students are classified, the ledger vocabulary, design kit, scheduled work, weaknesses |
| 01 | [Data model](01-data-model.md): every table and column, grouped by module |
| 10 | [Fees engine and statements](10-fees-engine.md): pricing, term calculation, payments, adjustments, term switch-over, worked example |
| 11 | [Fee structures, adjustment presets and Sync fees](11-fee-structures.md) |
| 12 | [Fees collections, bulk payments, bulk adjustments, payment plans, payment history](12-fee-collections.md) |
| 13 | [Receipts](13-receipts.md) |
| 14 | [Financial reports](14-financial-reports.md): collection summary, aged receivables, fee type breakdown |
| 15 | [Accounting](15-accounting.md): chart of accounts, journal, general ledger, trial balance, cash receipts book, ledger setup |
| 16 | [Financial aid](16-financial-aid.md): sponsors, programmes, eligibility, awards |
| 20 | [School calendar](20-school-calendar.md): terms, academic years, next-year terms, re-onboarding |
| 21 | [Classes, streams and stream moves, departments, teachers, who teaches what](21-classes-staff.md) |
| 22 | [Students](22-students.md): hub, profile, adding, import, mass edit, deactivation, statements |
| 23 | [Year-end promotion and demotion](23-promotions.md) |
| 24 | [Subjects, electives and A-level combinations](24-subjects.md) |
| 25 | [Duty roster and daily duty reports](25-duty-roster.md) |
| 30 | [Exams, marks entry, results and grading scales](30-exams-results.md) |
| 31 | [Competence assessment (O-level)](31-competence-assessment.md): activities, projects, UNEB CA export |
| 32 | [Report cards](32-report-cards.md) |
| 40 | [Attendance](40-attendance.md): registers, follow-ups, attendance plans |
| 41 | [Dashboard, notifications, search, interventions, texting](41-dashboard-notifications.md) |
| 42 | [Users, roles, permissions and audit trail (simplified for one school)](42-users-roles-audit.md) |
| 43 | [School colour and logo, help and support pages, developer-only parts](43-school-look-help.md) |
| 90 | [Desktop comparison worksheet](90-desktop-comparison.md): what to port first, mistakes not to repeat, and all 118 questions in one place |

## Suggested reading order

1. [00-foundations](00-foundations.md) and [10-fees-engine](10-fees-engine.md): the two that everything else leans on.
2. The module you want to compare next.
3. Fill in [90-desktop-comparison](90-desktop-comparison.md) as you go.

## Where each menu page is described

| Menu | Page | Address | Guide |
|---|---|---|---|
| Dashboard | Dashboard | `/` | [41](41-dashboard-notifications.md) |
| Academics | Classes | `/classes` | [21](21-classes-staff.md) |
| Academics | Subjects | `/subjects` | [24](24-subjects.md) |
| Academics | Departments | `/departments` | [21](21-classes-staff.md) |
| Academics | Teachers → Teachers, Who teaches what | `/teachers`, `/subject-teachers` | [21](21-classes-staff.md) |
| Academics | Teachers → Duty roster | `/duty`, `/duty/report` | [25](25-duty-roster.md) |
| Students | Students Hub, Mass Edit | `/students`, `/students/bulk-edit` | [22](22-students.md) |
| Students | Promotions | `/promotions` | [23](23-promotions.md) |
| Students | Attendance (4 pages) | `/attendance…` | [40](40-attendance.md) |
| Exams & Results | Exams, Results | `/exams`, `/results` | [30](30-exams-results.md) |
| Exams & Results | Report Cards | `/report-cards` | [32](32-report-cards.md) |
| Finance | Allocations (Fees collections), Bulk Adjustments, Payment Plans | `/fees`, `/bulk-fee-adjustments`, `/payments/plans` | [12](12-fee-collections.md) |
| Finance | Receipts | `/receipts` | [13](13-receipts.md) |
| Finance | Cash Receipts Book, Journal, General Ledger, Trial Balance | `/accounting/…` | [15](15-accounting.md) |
| Finance | Collection Summary, Aged Receivables, Fee Type Breakdown | `/fee-reports/…` | [14](14-financial-reports.md) |
| Finance | Payment History | `/fees/all-past-payments` | [12](12-fee-collections.md) |
| Finance | Sponsors, Awards, Sponsor Reports | `/financial-aid/…` | [16](16-financial-aid.md) |
| Settings | Academic Years, Terms | `/academic-years`, `/terms` | [20](20-school-calendar.md) |
| Settings | Grading Scales | `/grading-scales` | [30](30-exams-results.md) |
| Settings | Combinations | `/subjects/combinations` | [24](24-subjects.md) |
| Settings | Fee Structures, Sync Fees | `/feesStructures`, `/fees/structure-sync` | [11](11-fee-structures.md) |
| Settings | Aid Programs | `/financial-aid/programs` | [16](16-financial-aid.md) |
| Settings | Chart of Accounts, Ledger Setup | `/accounting/chart-of-accounts`, `/accounting/setup` | [15](15-accounting.md) |
| Settings | School colour | `/settings/branding` | [43](43-school-look-help.md) |
| Settings | Users, Roles, Permissions, Audit trail | `/users`, `/roles`, `/permissions`, `/audit-trail` | [42](42-users-roles-audit.md) |
| (pages without a menu entry) | Projects, UNEB CA | `/projects`, `/uneb-ca` | [31](31-competence-assessment.md) |

## How this guide was made

Written on 2026-12-16 by reading the code, the database (table lists and row counts are from the development copy) and the decisions recorded while the pages were rebuilt. Where the code and an earlier plan disagree, the guide follows the code. Rules marked as assumptions (for example the UNEB project scale) are flagged in their guide.
