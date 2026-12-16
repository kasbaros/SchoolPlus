# 23 · Year-end promotion (and demotion)

Moving the whole school up a class for the new year in one go, with the latest run undoable. Stream moves within a level are in [guide 21](21-classes-staff.md).

Main code: `app/Services/promotions/PromotionService.php`, `app/Http/Controllers/promotions/PromotionController.php`, `DemotionController`. Views in `resources/views/content/promotions/`. Menu: **Students → Promotions**.

---

## 1. Purpose

- At the end of the year, decide where each class goes (S1 East → S2 East), check each student (promote, repeat, graduate, leave out), and move everyone at once.
- Mark finishing students as graduates (alumni).
- Undo the run if it was wrong.

## 2. Data

| Table | Key columns |
|---|---|
| `promotion_runs` | `term_id`, `from_year`, `to_year`, `plan` (JSON: class → class), counts promoted / retained / graduated, `run_by`, `undone_at/by` |
| `promotions` | One row per student moved: `student_id`, `promotion_run_id`, `from_class_id`, `to_class_id` (null for graduates), `status`, `academic_year` |
| `demotions` | `student_id`, from/to class, `reason`, `notes`, `issued_by` (unused on the development copy) |

## 3. Rules

1. **When:** only in **3rd term**, from **14 days before it ends**. Otherwise the page explains why:
   - "There is no current term. Set one on the Terms page first."
   - "Promotion opens in 3rd term. The current term is 2nd Term."
   - "Promotion opens on 15 Nov 2026, two weeks before 3rd term ends."
2. The target year is the current academic year + 1.
3. **Suggested plan:** each class goes to the class one level up with the **same stream name**, or the level-up class with no stream name. The top level of the school **graduates**.
4. Exit levels are named after Uganda's national exams: P7 → PLE, S4 → UCE, S6 → UACE ("UCE and leaves the school").
5. **Choices per student:** promote, repeat, graduate, exclude. Everyone starts as "promote".
6. Only active, non-alumni students are included. Students already moved for the target year are skipped ("Everyone in these classes has already moved").
7. Running locks the school's students so two runs can't overlap. Each move is saved one student at a time so subject carry-over runs (S3 → S4 and S5 → S6 keep their subjects).
8. Graduates are marked alumni.
9. "Nobody was left to move. Every student is either excluded or already moved for 2027." if the run is empty.
10. **Fees are not touched** by promotion. Students are billed at their new level when the next term is billed.
11. **Undo the latest run only:** "Only the latest promotion run can be undone." Undo puts students back in their old classes, clears alumni for graduates, and removes the subjects copied into the new class.

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Year-end promotion | `/promotions` | Eyebrow "Students", lede "Move the whole school up a class for the new year in one go. Choose where each class goes, check the students, then run it. The latest run can be undone." The opening state (open, or why not). **Where each class goes**: This year, Next year (a picker, pre-filled from the suggestion), Students. **Past runs**: Run, Promoted, Repeating, Graduated, By, Status. Empty: "No classes yet", "No runs yet". |
| Review students | `/promotions/review` | Eyebrow "Year-end promotion", title "Review students", lede "Everyone is set to move up to 2027. Change anyone who should repeat their class or be left out of this run." Grouped by class with each student's choice. Confirm "Run promotion to 2027?". |
| A run | `/promotions/runs/{id}` | "Run 2026 → 2027", "Run by Jane on 28 Nov 2026 at 10:15." Students grouped by class with counts; **Undo this run?** for the latest. |

Demotion of one student (`POST /students/{id}/demote`) records a reason and moves them down.

## 5. Known gaps

- The 14-day opening window is fixed in code (`OPEN_DAYS_BEFORE_END`).
- Demotion has no page of its own.

## 6. Compare with the desktop app

- [ ] Is promotion a single run for the whole school with a reviewable plan?
- [ ] Is there an opening window near the end of the year?
- [ ] Are graduates marked as alumni at the top level?
- [ ] Can the latest run be undone?
- [ ] Does promotion leave fees alone and let the next billing price the new class?
