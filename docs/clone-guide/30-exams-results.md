# 30 · Exams, marks entry, results and grading scales

Setting up each term's exams, entering marks, grading them, and seeing progress. O-level competence assessment has its own guide ([31](31-competence-assessment.md)); report cards are [32](32-report-cards.md).

Main code: `ExamController`, `ResultController`, `GradingScaleController`; services in `app/Services/exams/` (`AssessmentRules`, `ResultsBoard`, `TermAssessmentSetup`, `MarkEntryWindow`, `ExamWeights`, `BulkMarks`), `app/Services/subjects/UnebGrader.php`; models `Exam`, `Result`, `ResultSummary`, `GradingScale`. Config: `config/assessment.php`. Menu: **Exams & Results → Exams, Results**, and **Settings → School calendar → Grading Scales**.

---

## 1. Purpose

- Create each term's exams for each section of the school, with the right kinds for each level.
- Enter marks quickly (one subject × one class on screen, or a whole class from Excel).
- Grade marks against the school's scales and the national (UNEB) rules, and summarise per learner: total, average, aggregate, division, position.
- Show which classes and subjects still need marks.
- Close marks entry when the term moves on, with a controlled reopen.

## 2. Data

| Table | Key columns |
|---|---|
| `exams` | `term_id`, `grading_scale_id`, `name`, `code`, `type` (see 3.1), `education_level`, `academic_year`, `start_date`, `end_date`, `status`, `max_score`, `pass_score`, `weight`, `description`, `instructions`, publishing (`is_published`, `published_at/by`), reopen (`reopened_until`, `reopened_by`, `reopen_reason`), `is_active` |
| `exam_class`, `exam_subject` | Which classes sit it; per subject: date, times, duration, `max_score`, venue (the timetable) |
| `results` | One mark: `exam_id`, `student_id`, `subject_id`, `class_id` (the class at the time, kept after moves), `score`, `grade`, `grade_label`, `points`, `subject_rank` of `subject_total_students`, `status`, `remarks`, entered and approved by/at |
| `result_papers` | A-level: one row per paper (`paper_no`, `score`, `paper_grade` 1–9) |
| `result_summaries` | Per learner per exam: `subjects_taken`, `total_marks`, `average`, `total_points`, `overall_grade`, `division`, `uace_summary`, `class_rank`, `stream_rank`, remarks, conduct |
| `grading_scales` | `name`, `code`, `education_level`, `type` (e.g. standard, cbc), `is_default`, `is_active` |
| `grade_boundaries` | Per scale: `grade`, `grade_label`, `min_score`, `max_score`, `points`, `competency_descriptor`, colour, order |

## 3. Rules

### 3.1 Which exams each level has (`AssessmentRules`, the single source)

| Level | Exam kinds per term |
|---|---|
| Nursery | Mid-term, End of term |
| Primary (P1–P7) | Beginning of term (BOT), Mid-term (MOT), End of term (EOT); optional P7 mock |
| O-level (S1–S4), competence-based curriculum | Activities of integration **A1, A2, A3** (scored 0.9–3.0, max 3), one **End-of-term exam** (out of 100); S4 mock. No BOT/MOT/EOT. |
| A-level (S5–S6) | BOT, MOT, EOT; optional S6 mock |

1. **Set up a term** adds whatever exams are missing for the term, for every section: e.g. A1–A3 and one End-of-term exam for active S1–S4 classes and O-level subjects. "3 activities per term" is a default, not a UNEB rule.
2. One of each kind per class per term (split sets allowed); only **one O-level end-of-term exam per term**.
3. O-level activities are named A1, A2… automatically per term.

### 3.2 Term mark weights

4. Primary and A-level: how BOT, MOT and EOT combine into the term mark is a per-school setting (default **End of term 100%**), must total 100.
5. O-level is fixed: **term mark = CA × 20% + End-of-term × 80%**, a missing part counting 0.

### 3.3 Guards on exams

6. No new exams, copies or setup in a closed term. A closed exam can't be edited.
7. Exam dates must sit inside the term. An exam's max can't change once marks exist. A class or subject with marks can't be removed. An exam with marks can't be deleted.
8. Editing keeps the exam's own term (it used to move edits to the current term).

### 3.4 Marks entry window (`MarkEntryWindow`)

9. Entry is **closed** when results are published, before the exam's start date, or once the next term starts (if there is no next term: term end + 30 days).
10. An admin (`manage exams`) can **reopen one exam for 7 days** with a reason. Saving into a closed exam is refused (HTTP 423).

### 3.5 Entering marks

11. The mark sheet is one subject for one class: learner number, name, mark (and per paper for A-level). Search, "missing only" filter, previous/next subject, Ctrl+S to save. **Only changed learners are saved.** Marks above the exam's max are rejected with a message.
12. Only learners **who take the subject** that year are listed ([guide 24](24-subjects.md)). A learner who no longer takes it keeps their old mark, shown read-only ("No longer takes this subject…").
13. **Whole-class Excel entry:** download a template for a class, fill marks for every subject, upload, check, then save.
14. **The subject-teacher marks rule** (optional, off by default; set on Who teaches what, [guide 21](21-classes-staff.md) rule 18). When on, every way of saving marks checks it first, using the teacher set for the exam's class, subject and academic year:
    - opening the mark sheet: sent back to Results with "Only Okello Patrick enters Mathematics marks for this class. The DOS or the head teacher can also enter them.";
    - saving the sheet or a single mark: refused with the same message (HTTP 403);
    - Excel upload: the subjects the person may not enter are left out and listed as "Not saved: Only …"; the rest are saved. If nothing is left, the whole upload is refused.
    It never blocks people who can manage exams, admins, or subjects with no teacher set.

### 3.6 Grading

15. Scales are in **percent**. A mark is converted to a percentage of the exam's max (papers out of 100), then given the **highest band whose minimum is reached** (no gaps like 79.99).
16. Competence-based (CBC) scales give no points and no division.
17. **Primary (PLE style):** aggregate of the 4 core subjects' points (D1 = 1 … F9 = 9). Divisions: 4–12 Division 1, ≤ 23 Division 2, ≤ 29 Division 3, ≤ 34 Division 4, otherwise Ungraded. Ranked by lower aggregate, then higher average.
18. **O-level:** never ranked under the new curriculum; best 8 subjects, "Incomplete" below 8. (Old UCE divisions: ≤ 32 Div 1, ≤ 45 Div 2, ≤ 58 Div 3, ≤ 72 Div 4.)
19. **A-level (`UnebGrader`):** each paper graded 1–9 (D1 85+, D2 80+, C3 75+, C4 70+, C5 65+, C6 60+, P7 50+, P8 40+, F9 below). Papers combine into a subject letter A–E (principal pass), O (subsidiary pass) or F, using UNEB's two-paper and many-paper rules (science subjects differ). Subsidiaries pass at paper grade ≤ 6 (C6). Points: A 6, B 5, C 4, D 3, E 2, O 1, F 0. UACE total = best 3 principals + one subsidiary, out of 20.
20. A command `results:regrade` regrades an exam after a scale change.

### 3.7 Progress

21. The Results board counts, per exam, class × subject, how many learners who take the subject have marks, exactly matching the mark sheet. A "Still to do" list shows the gaps.

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Exams | `/exams` | Grouped by term in collapsible sections (current term open, 4 terms per page, opens on the current term's page). A section switch (nursery/primary/O-level/A-level, remembered). Each exam with marks progress, status, entry window. **Set up a term**, **New exam** (modal; hides End-of-term when the term already has one), edit, copy, publish/unpublish, close/reopen entry (reason), timetable, term mark weights. Errors are shown, not swallowed. |
| Results | `/results` | A term → exam progress board: classes × subjects with counts, "Still to do", links to mark sheets and O-level pages. |
| Mark sheet | `/results/marks-entry?exam=&class=&subject=` | Eyebrow "Results · {exam}", title "Physics · S2 East". Subject switcher, learner rows, papers for A-level ("Average of the papers entered"), each mark's share of the exam's weight, grade label, save. |
| Class summary | `/results/class-summary` | Title "S2 East - Results Summary". Per learner: each subject's mark (or "Doesn't take…"), average %, aggregate, division ("Fewer subjects than the division needs"), position. |
| Grading scales | `/grading-scales` | Title "Grading Scales Hub", lede "Configure and manage grade boundaries for all education levels". Scales by level with their bands (grade, label, min–max, points, descriptor, colour), set default, activate, seed defaults. |

## 5. Known gaps

- Old exams keep stored subject ranks out of a larger number of learners than the class has now.
- Topic scores (an earlier O-level idea) are retired: `/topic-scores` redirects; the tables remain.
- The subject-teacher marks rule is off by default; until a school turns it on (and its teachers can sign in), anyone with permission can enter any subject's marks.

## 6. Compare with the desktop app

- [ ] Does the desktop app know which exam kinds each level should have (and none of BOT/MOT for new-curriculum O-level)?
- [ ] Is there a one-click "set up this term's exams"?
- [ ] Are marks graded as a percentage of the exam's max, using the highest band reached?
- [ ] Are PLE aggregates and divisions, and UACE paper → subject → points, implemented?
- [ ] Does marks entry close when the term moves on, with an audited reopen?
- [ ] Does the mark sheet list only learners who take the subject?
- [ ] Can marks entry for a subject be limited to its own teacher, with the DOS and head teacher as exceptions, on every save path including Excel?
- [ ] Is there a progress board of missing marks?
