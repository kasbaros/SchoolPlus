# 24 · Subjects, electives and A-level combinations

Which subjects the school teaches, which each class offers, which each student takes each year, and the A-level combination rules (Uganda's UNEB system).

Main code: `SubjectController`, `StudentSubjectController`, `SubjectCombinationController`, services in `app/Services/subjects/`. Views in `resources/views/content/subjects/`. Menu: **Academics → Subjects** and **Settings → Subjects setup → Combinations**.

---

## 1. Purpose

- Keep the subject list for every education level (nursery learning areas, primary, O-level, A-level).
- Set what each class (or stream) offers, compulsory or elective.
- Record each student's subjects for each academic year, so marks and report cards only expect the subjects a student actually takes.
- Manage A-level combinations (e.g. PCM, HEG) and their subsidiary subjects.
- Route every change after the first setup through the Director of Studies.

## 2. Data

| Table | Key columns |
|---|---|
| `subjects` | `name`, `code`, `short_name`, `education_level` (nursery, primary, o_level, a_level, all), `category` (compulsory, elective, core, learning_area), `type` (science, humanities, language, practical, arts, religious, physical, vocational, learning_area), `is_principal`, `is_subsidiary`, `papers_count`, `max_score`, `pass_score`, `fee_per_term`, `applicable_levels`, `department_id`, colour, icon, order, active |
| `class_subject` | What a class offers: `class_id`, `subject_id`, `is_compulsory`, `periods_per_week`, `stream`, order, active |
| `school_subject_settings` | `subject_fees_enabled` (off by default), `per_stream_offerings` (off: one offering per level) |
| `elective_rules` | Per level: `min_electives`, `max_electives`, `max_with_exception` |
| `subject_combinations` | `code` (e.g. PCM), `name`, `is_science`, `capacity`, `fee_per_term`, `subsidiary` (sub_ict, sub_math, choice), override with reason, active; soft-deleted |
| `combination_subject` | Subjects in a combination, each `principal` or `subsidiary` |
| `subsidiary_rules` | Ordered rules: condition (has_principal_math, is_science, has_economics, otherwise) → result (sub_ict, sub_math, choice) |
| `student_subjects` | **The core.** `student_id`, `subject_id`, `class_id`, `combination_id`, `academic_year`, `source` (compulsory, elective, combination, manual), `status` (active/dropped), `enrolled_at`, `dropped_at`, `change_request_id` |
| `subject_change_requests` | `type` (add, drop, swap, combination), from/to subject or combination, reason, effective date, `status` (pending, approved, rejected, cancelled), requested and reviewed by, review note |

## 3. Rules

1. **A student's subjects are set per academic year.** Changes are dated: the old row is ended (`dropped`, `dropped_at`) and a new one started. Nothing is overwritten.
2. **Every add, drop, swap or combination change after the first setup** becomes a change request that waits for **Director of Studies approval**, then applies from its effective date.
3. **Electives:** each level has a minimum and maximum number of electives; an "extra elective" exception can be allowed per student (`extra_elective_allowed`), up to `max_with_exception`.
4. **Per-stream offerings** are optional: a school either has one offering per level or lets each stream differ.
5. **Subject fees** are optional and off by default. A fee per term can be set on a subject or combination; it is shown as a **preview only** (nothing is written to the ledger).
6. **A-level combinations:**
   - A combination has principal subjects and a subsidiary.
   - The **second subsidiary** is set by ordered rules, editable per school. Seeded default: Principal Maths → SubICT; science or Economics without Principal Maths → SubMath; otherwise the student chooses. A combination can override the rule with a reason.
   - A student can change combination during S5 with approval; it **locks once they're promoted to S6**.
   - A combination with students can't be deleted ("Has students. Close it instead."); it can be closed to new students.
   - Capacity per combination.
7. **On promotion:** S3 → S4 and S5 → S6 copy the student's subjects into the new year (and S6 locks the combination); S4 → S5 produces a "needs a combination" list.
8. **Stream moves** carry this year's subjects with the student ([guide 21](21-classes-staff.md)).
9. **Default subjects** can be seeded for a school (`seed-defaults`).

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Subjects | `/subjects` | Eyebrow "Academics", title "Subjects Management", lede "Manage subjects for all education levels - Nursery, Primary, O-Level & A-Level". Subjects by level with category, type, papers, pass score; add, edit, reorder, activate/deactivate, seed defaults. |
| Subject | `/subjects/{id}` | Details, which classes offer it, how many students take it. |
| Assign subjects | `/subjects/assign` | Eyebrow "Subjects · 2026". Per class: the offering (compulsory and electives), then each student's electives or combination, with a "Still to set up" list. Bulk assign per class. |
| Subject changes | `/subjects/changes` | Lede "Adds, drops, swaps and combination changes after a student's first setup. Each one waits here until the Director of Studies approves it, then applies from its effective date." Tabs by status (pending, approved, rejected, cancelled); approve, reject, cancel. Empty: "Nothing waiting". |
| A-level combinations | `/subjects/combinations` | Eyebrow "Settings · Subjects setup", lede "The subject combinations S5 and S6 students can take, and the rules that set each one's second subsidiary." Cards per combination (subjects, subsidiary, streams offered, capacity, "Charge per term (preview only)"), edit, close/reopen, delete. Elective rules per level, subsidiary rules (edit, reset), settings (subject fees, per-stream offerings). |

The student profile has a Subjects section with the student's choices, combination, and a request-change action.

## 5. Known gaps

- The "Still to set up" list on Assign subjects was never seen with real data.
- Subject fees are preview only by design; charging them is not built.

## 6. Compare with the desktop app

- [ ] Are a student's subjects stored per year, with dated changes instead of overwrites?
- [ ] Do changes after setup need approval?
- [ ] Are A-level combinations and the subsidiary rule modelled?
- [ ] Do marks entry and report cards use each student's own subjects?
- [ ] Are subjects carried over on promotion (S3 → S4, S5 → S6)?
