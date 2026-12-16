# 21 · Classes, streams, departments and teachers

The school's structure: which classes and streams exist, who teaches, and how teachers are grouped into departments.

Main code: `ClassController`, `StreamMoveController` + `app/Models/StreamMove.php`, `DepartmentController`, `TeacherController`, services in `app/Services/classes/`, `departments/`, `teachers/`. `ClassObserver` reacts when a class is created. Menu: **Academics → Classes, Teachers, Departments**.

---

## 1. Purpose

- List the classes by level, with streams (S1 East, S1 West…) under each level.
- See one class: its students, attendance and results.
- Move students between streams of the same level without touching fees.
- Keep a register of teachers and group them into departments with a head.

## 2. Data

| Table | Key columns |
|---|---|
| `classes` | `name` (the stream name, e.g. "East"), `level` (number, see foundations), `order`, `class_teacher_id` → teachers, `building`, `room`, `capacity`, `description`, `active`; soft-deleted |
| `stream_moves` | `student_id`, `from_class_id`, `to_class_id`, `level`, `academic_year`, `reason`, `note`, `subject_changes` (JSON), `moved_by`, `undone_at/by` |
| `teachers` | Names, email (unique), phone, address, date of birth, gender, hire date, `department_id`, `subject_specialization`, `other_subjects` (JSON), qualification, photo, `status` (active/inactive) with deactivation and reactivation reason, date and person |
| `departments` | `name`, `code` (≤ 10), `description`, `head_of_department_id` → teachers, `is_active` |
| `department_teacher` | Membership: `department_id`, `teacher_id`, `joined_at`, `position`, `is_active` |
| `teacher_assignments`, `subject_teacher` | Teacher ↔ class ↔ subject for a year (built, unused here) |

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

### Departments

13. Name (required), code (≤ 10), description, head of department (must be a teacher in the department; the page offers eligible ones).
14. Add or remove teachers, set a teacher's position in the department, assign subjects to the department.

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Classes | `/classes` | Eyebrow "Academics", title "Classes". Grouped by level; each level lists its streams with student count, class teacher, capacity fill and a **Rebalance** link when it has more than one stream. Search; active/deactivated toggle. New and edit in a side panel ("New class"; "Class status" to deactivate or reactivate). Empty: "No classes yet". |
| Class | `/classes/{id}` | Eyebrow "Class" (or "Class · deactivated"). Students list with search; attendance for the last 30 days ("Attendance not marked yet" if none); "Needs attention" students; "Subject averages, all exams". |
| All classes | `/classes/list` | "Every class in the school with its short summary stats." |
| Rebalance streams | `/streams` | Eyebrow "Classes". Lede "Tick students, then pick the stream they go to. Fees stay the same, past results keep their old stream, and this year's subjects go with the student." One column per stream; tick students; a sticky bar of target-stream buttons previews the new sizes; confirm "Move students" with a reason. **Recent moves** (Student, Move, Reason, By, Undo). On phones the columns become tabs. Empty: "No class has more than one stream", "No moves yet". |
| Teachers | `/teachers` | Title "Teachers". List with search and status; a profile panel (Contact, Employment, Departments); "Add a teacher" modal with the four groups above; bulk deactivate/reactivate. Empty: "Add your first teacher", "No teachers match". |
| Departments | `/departments` | Title "Departments". Cards with head, teachers and subjects; add teachers, set head, assign subjects. Empty: "Create your first department". |

Single-student stream moves are also on the student profile (actions menu → "Move to another stream").

## 5. Known gaps

- `teacher_assignments` and `subject_teacher` are empty: who teaches which subject in which class isn't recorded yet.
- `departments` has 826 rows on the development copy because each school was seeded with defaults.
- Drag-and-drop on Rebalance streams was deferred.

## 6. Compare with the desktop app

- [ ] Are classes modelled as level + stream, with fees by level?
- [ ] Can students be moved between streams in bulk, with a reason and an undo, without touching fees or past results?
- [ ] Are teachers deactivated with a reason rather than deleted?
- [ ] Does the desktop app record which teacher teaches which subject in which class? (Neither does the web app yet.)
