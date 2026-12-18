# 21 · Classes, streams, departments, teachers and who teaches what

The school's structure: which classes and streams exist, who teaches, and how teachers are grouped into departments.

Main code: `ClassController`, `StreamMoveController` + `app/Models/StreamMove.php`, `DepartmentController`, `TeacherController`, `SubjectTeacherController` + `app/Services/exams/SubjectTeachers.php`, services in `app/Services/classes/`, `departments/`, `teachers/`. `ClassObserver` reacts when a class is created. Menu: **Academics → Classes, Departments, Teachers** (the Teachers group holds Teachers, Who teaches what and Duty roster; the roster is in [25](25-duty-roster.md)).

---

## 1. Purpose

- List the classes by level, with streams (S1 East, S1 West…) under each level.
- See one class: its students, attendance and results.
- Move students between streams of the same level without touching fees.
- Keep a register of teachers and group them into departments with a head.
- Record which teacher teaches each subject in each class, per year, and optionally let only that teacher enter the subject's marks.

## 2. Data

| Table | Key columns |
|---|---|
| `classes` | `name` (the stream name, e.g. "East"), `level` (number, see foundations), `order`, `class_teacher_id` → teachers, `building`, `room`, `capacity`, `description`, `active`; soft-deleted |
| `stream_moves` | `student_id`, `from_class_id`, `to_class_id`, `level`, `academic_year`, `reason`, `note`, `subject_changes` (JSON), `moved_by`, `undone_at/by` |
| `teachers` | Names, email (unique), phone, address, date of birth, gender, hire date, `department_id`, `subject_specialization`, `other_subjects` (JSON), qualification, photo, `status` (active/inactive) with deactivation and reactivation reason, date and person |
| `departments` | `name`, `code` (≤ 10), `description`, `head_of_department_id` → teachers, `is_active` |
| `department_teacher` | Membership: `department_id`, `teacher_id`, `joined_at`, `position`, `is_active` |
| `teacher_assignments` | Who teaches what: `teacher_id`, `class_id`, `subject_id`, `academic_year`. One teacher per class + subject + year. Used by Who teaches what since 2026-12-16. |
| `subject_teacher` | An older, richer version of the same link (role, dates, notes). Built but unused; leave it out on desktop. |
| `schools.report_card_settings` | Holds the marks rule switch, key `marks_by_subject_teacher` (off by default) |

A class's display name is the level plus the stream: "S1 East". A level with a single class is just "S1".

## 3. Rules

### Classes

1. Fields: level (from the school's level list: "Choose a level from the list."), name, class teacher, building, room (≤ 100), capacity (≥ 1), description (≤ 500).
2. Level + name is unique: "S1 East already exists." If the existing one is deactivated: "S1 East already exists but is deactivated. Reactivate it instead."
3. Classes are **deactivated**, not deleted, when they have history. Deactivated classes have their own list.
4. Fees are priced by **level**, so all streams of a level pay the same.

### Stream moves

5. **Same level only, current students only.** At most 500 students per move.
6. A reason is required: Balancing class sizes, Subject or results grouping, Wrong placement, Parent request, Discipline or social reasons, Start-of-year re-streaming, Other. A note is optional.
7. **The ledger is never touched.** Past results keep their old class. This year's subject choices go with the student; missing compulsory subjects of the new stream are added only if the student already has subject rows.
8. Warnings (e.g. the new stream is over capacity) are shown but never block.
9. **Undo** only the latest move, and only while the student is still in the stream they were moved to. "Move undone. The student is back in S1 East." Otherwise: "The move could not be undone. Nothing was changed."
10. Every move is kept as history, shown on the student's profile and under Recent moves.

### Teachers

11. Fields grouped as: Who they are (first and last name, gender, date of birth, photo), Contact (email, unique; phone ≤ 20; address), Teaching (specialisation, other subjects, qualification, hire date), Departments.
12. **Deactivate** with a reason (≤ 500); reactivate with a reason. Both are recorded with who and when. Can be done one at a time or in bulk. "Teacher is already deactivated." / "Teacher is already active."

### Who teaches what

13. **One teacher per subject per class per year.** Only subjects the class actually takes (`class_subject`) can be given a teacher ("That subject is not taught in this class."), and only active teachers of the school ("That teacher is not an active teacher at this school."). Clearing the teacher is allowed.
14. **Suggestions:** for a subject with no teacher, the page suggests a teacher whose specialisation or other subjects match the subject's name ("Math" matches "Mathematics"), picking the one with the **lightest load** that year (periods a week from `class_subject.periods_per_week`). **Use all N suggestions** accepts every suggestion for the class at once.
15. **Copy a year forward:** "Copy 2026 to 2027" copies the latest earlier year's teachers, only where the class still takes the subject, nothing is set yet, and the teacher is still active.
16. **Loads:** each teacher's subjects and periods a week for the year; the five heaviest are listed.
17. Teachers who **can't sign in yet** (no user account linked by `teacher_id` or the same email) are flagged: "None of your 26 teachers can sign in yet. Until they have an account, the DOS or an admin enters marks for them."
18. **The marks rule** (off by default, switched by anyone who can manage exams): when on, a subject that has a teacher for the class and year can only have its marks entered by that teacher, or by anyone who can manage exams (the DOS, the head teacher) and admins. A subject with no teacher stays open. The refusal reads: "Only Okello Patrick enters Mathematics marks for this class. The DOS or the head teacher can also enter them." See [30](30-exams-results.md) §3.5 for where it is checked.
19. Every assignment, copy and rule change is recorded in the audit trail (log `academics`).

### Departments

20. Name (required), code (≤ 10), description, head of department (must be a teacher in the department; the page offers eligible ones).
21. Add or remove teachers, set a teacher's position in the department, assign subjects to the department.

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Classes | `/classes` | Eyebrow "Academics", title "Classes". Grouped by level; each level lists its streams with student count, class teacher, capacity fill and a **Rebalance** link when it has more than one stream. Search; active/deactivated toggle. New and edit in a side panel ("New class"; "Class status" to deactivate or reactivate). Empty: "No classes yet". |
| Class | `/classes/{id}` | Eyebrow "Class" (or "Class · deactivated"). Students list with search; attendance for the last 30 days ("Attendance not marked yet" if none); "Needs attention" students; "Subject averages, all exams". |
| All classes | `/classes/list` | "Every class in the school with its short summary stats." |
| Rebalance streams | `/streams` | Eyebrow "Classes". Lede "Tick students, then pick the stream they go to. Fees stay the same, past results keep their old stream, and this year's subjects go with the student." One column per stream; tick students; a sticky bar of target-stream buttons previews the new sizes; confirm "Move students" with a reason. **Recent moves** (Student, Move, Reason, By, Undo). On phones the columns become tabs. Empty: "No class has more than one stream", "No moves yet". |
| Teachers | `/teachers` | Title "Teachers". List with search and status; a profile panel (Contact, Employment, Departments); "Add a teacher" modal with the four groups above; bulk deactivate/reactivate. Empty: "Add your first teacher", "No teachers match". |
| Who teaches what | `/subject-teachers?class=&year=` | Eyebrow "Academics · Teachers". Header: year picker, **Copy 2026 to 2027**. Left: the classes that have subjects ("12 of 19 subjects set") and **Heaviest loads**. Main: the marks rule bar ("Marks entry rule: off" or "…: only the subject’s teacher", with Turn on / Turn off), then a table per class: Subject (code), Teacher (avatar, name, **Change** picker grouped "Teaches Mathematics" / "Other teachers", or a **Use Nakato Sarah** suggestion button), Periods, Marks entry ("Only Okello" when the rule is on; "Anyone allowed to enter marks" for a subject with no teacher; "Anyone allowed (rule off)"; a "No sign-in yet" flag for a teacher without an account). "No teacher lists this subject" when nothing matches. **Use all N suggestions** accepts every suggestion. Empty: "No class has subjects yet" with a link to Subjects. |
| Departments | `/departments` | Title "Departments". Cards with head, teachers and subjects; add teachers, set head, assign subjects. Empty: "Create your first department". |

Single-student stream moves are also on the student profile (actions menu → "Move to another stream").

## 5. Known gaps

- Report cards don't yet print the subject teacher's initials from `teacher_assignments`.
- Only one teacher per subject per class; shared or split subjects (two teachers for one subject) can't be recorded.
- `subject_teacher` duplicates `teacher_assignments` and is unused.
- `departments` has 826 rows on the development copy because each school was seeded with defaults.
- Drag-and-drop on Rebalance streams was deferred.

## 6. Compare with the desktop app

- [ ] Are classes modelled as level + stream, with fees by level?
- [ ] Can students be moved between streams in bulk, with a reason and an undo, without touching fees or past results?
- [ ] Are teachers deactivated with a reason rather than deleted?
- [ ] Does the desktop app record which teacher teaches which subject in which class, per year? Can it suggest teachers and copy last year forward?
- [ ] Can a school limit marks entry for a subject to its own teacher (plus the DOS and head teacher)?
