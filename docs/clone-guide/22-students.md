# 22 · Students: hub, profile, adding, import, mass edit, deactivation, statements

Everything about who the students are. Fee information is deliberately kept **off** the Students hub; it lives on the profile's Fees tab and the finance pages.

Main code: `StudentController`, `BulkStudentsController` + `StudentImportService`, `StudentStatementController`, `StudentService`, `StudentFeeChangeService`, `DemotionController`. Views in `resources/views/content/students/`. Menu: **Students → Students Hub, Mass Edit**.

---

## 1. Purpose

- Keep each student's identity, class, section, type, guardian and status.
- Work through a class, stream or section in one place, and act on many ticked students at once.
- Add students one at a time or from a spreadsheet, and correct details in bulk.
- Show one student's whole picture: attendance, results, fees, health, interventions and messages.
- Deactivate students who leave, with a reason, without losing their history.

## 2. Data

| Table | Key columns |
|---|---|
| `students` | Identity: `student_code` (unique), `legacy_code` (old system's code, unique), `first_name`, `surname`, `other_names`, `gender`, `date_of_birth`, `nationality`, `religion`, `district`, `house`, `NIN` (national ID), `LIN` (learner ID), `photo`. Placement: `class_id`, `section` (Day/Boarding), `student_type`, `new_continuing` (New, Continuing, Returning), `combination_id`, `extra_elective_allowed`. Guardian: `parent_guardian`, `parent_guardian_contact`. Status: `deactivated`, `alumni`, reason, dates and who. Fees cache: `fees_balance`, `current_amount_due`, `current_term_id`. |
| `deactivation_logs` | Who was deactivated or reactivated, why, when, by whom |
| `student_imports`, `student_import_items` | Each import and, per student, what was added or changed (for undo) |
| `stream_moves` | Stream move history ([guide 21](21-classes-staff.md)) |
| `student_contacts`, `student_identifiers`, `student_medical_records`, `student_transport_records`, `siblings` | Built, unused on the development copy |

Names are stored in CAPITALS by convention; imports keep the capitals as typed.

## 3. Rules

### Adding one student

1. Required: first name and surname (≤ 100), gender (Male/Female), date of birth (before today), nationality, district, class, term, section (Day/Boarding), New/Continuing/Returning, guardian name (≤ 200) and guardian phone (≤ 20). Optional: other names, religion, student type, LIN, NIN, house.
2. **Student code** = school prefix + 5-digit number, one more than the highest used: `HGH00228`.
3. The student is billed for the chosen term straight away: a debit row "Term fees - New enrollment" (reference `ENR-<time>-<id>`), then the term is calculated.
4. Phone numbers are stored as typed and turned into +256 for texts and WhatsApp (`app/Support/PhoneNumber.php`, country code from `SMS_COUNTRY_CODE`).

### Editing

5. **Changing section, student type or class after billing** posts the difference between the old and new price as a `FEES_STRUCTURE_ADJUSTMENT_` row (a charge or a reduction). Before billing nothing is posted; the term follows the new details when billed. (`StudentFeeChangeService`; applies to single edit, Mass Edit and bulk actions.)
6. NIN and LIN save on edit (an earlier bug sent them in lower case).

### Deactivating and reactivating

7. A reason is required (≤ 255), for one student or many. The student is hidden from active lists, not deleted; all history stays. A log row records who and when. Completed students are marked alumni.
8. Reactivating needs a reason too.

### Import students

9. CSV or Excel. The header row is found automatically (the row among the first six that names the most known columns). If none: "No column names found. The first rows of the file should name the columns, such as first_name, surname and class Name."
10. Values are tidied: "day…" → Day, "board…" → Boarding; m/male/boy → Male, f/female/girl → Female.
11. **Two modes:**
    - **Add:** new students, each billed with a `BULK_UPLOAD_FEES_…` row ("Fees to be paid") for the given balance, so the books classify it as billing.
    - **Update:** matches existing students by student number or legacy code, and may change names, gender, date of birth, nationality, religion, district, house, NIN, LIN, guardian and phone. **Class, section, type and balance are excluded** because they affect fees. **Blank cells never wipe values.**
12. Every row is checked before saving. **Rows that pass are saved; bad rows stay on the page to fix in place or download as CSV.** (It used to be all or nothing.)
13. **Undo the latest import only,** and only while none of its students has anything else recorded since: other statement rows, marks, topic scores, attendance, stream moves, aid, payment plans or promotions. Undoing an add reverses its ledger entries and deletes the students. Undoing an update restores only fields that haven't been changed again since.

### Mass Edit

14. Pick a class; change section or student type per student; **Review changes** lists every change before saving; changes can be undone per student before saving. Values stored in odd forms are shown ("Stored as “BOARDING”. Saving Boarding tidies it.").

### Bulk actions on ticked students (hub)

15. **Transfer** = a real stream move (same level, reason required; [guide 21](21-classes-staff.md)).
16. **Contact** = SMS only, and only shown when texting is connected.
17. **Deactivate** with one reason for all, **Export** to Excel.

### Statements

18. A student's statement lists every ledger row with running balance, receipt links, aid tags; it can be printed, downloaded as PDF or exported.
19. **Repair statements** recomputes the running balances for a student.

## 4. Pages

### 4.1 Students hub — `/students`

Title "Students", lede "Everyone at the school, grouped so you can work through a class, a stream or a section in one place."

- **Left rail, "At a glance":** counts (total, boys, girls, day, boarding, new) and **Students per class** bars. Clicking one filters ("Show only S1").
- **Main table, already grouped** by Class, Stream, Section or Gender (switchable), each group collapsible with its count. Columns: Student (name, code, photo), Class, Section, Type, Guardian phone, Status.
- Search and filters. All students are sent to the page at once (largest school about 1,065) and grouped and filtered in the browser.
- **Ticking** students turns the table's toolbar into the action bar (Transfer, Contact, Deactivate, Export). Ticks in closed groups still count. There is no floating selection bar.
- **Clicking a student** opens a pull-out drawer with their profile summary and actions. It opens only on click.
- **Add / edit** is a centred modal with a blurred backdrop.
- Modals: Deactivate, Reactivate, Export students.
- Empty: "Add your first students".

### 4.2 Student profile — `/students/{id}`

Header: photo, name, code, class, section, status, quick actions (Call, SMS, Edit, Move to another stream, Deactivate).

Tabs:

| Tab | Contents |
|---|---|
| Overview | Identity, guardian, placement; stream move history (Date, Move, Reason, By; undone moves marked) |
| Attendance | Days in school this term, recent registers, attendance plan if any. Empty: "No attendance taken yet" |
| Academics | Results by exam and subject. Empty: "No results recorded" |
| Fees | Balance with hint (and aid notes), a Financial aid card, **By term** table (Term, Expected, Paid, Balance; a carried balance marked "brought forward into the next term's total"), recent rows, payments. Empty: "No current term", "No fee records yet", "No payments yet" |
| Medical | Health notes. Empty: "No medical information" |
| Interventions | Academic intervention plans. Empty: "No intervention plans" |
| Contact | Messages sent to the guardian. Empty: "No messages yet" |

### 4.3 Import students — `/students/bulk/upload`

A full page (not a modal: large preview, onboarding task). Eyebrow "Students", lede "Add new students, or correct the details of students you already have, from a CSV or Excel file. Every row is checked before anything is saved, and the latest import can be undone."
Steps: **Get the file ready** (template plus a Column / What to enter table) or **Download your students** (for update mode), **Choose the file**, **Review and fix**: a table (Line, Student, Class, Section, Type, Fees balance, Born, Gender, Student number, Changes) with problems highlighted and editable in place. Then save the good rows. The latest import shows an Undo.

### 4.4 Mass Edit — `/students/bulk-edit`

Eyebrow "Students", title "Bulk edit students", lede "Change the section or student type for many students in one go. Pick a class, make your changes, then review them before anything is saved." Table: Student, Section, Student type. "Pick a class to begin" until chosen. "Review changes" dialog.

### 4.5 Statement — `/students/{id}/statements`

All ledger rows (date, description, debit, credit, balance), with receipts and aid tags; print, PDF, Excel.

## 5. Automatic work

- After imports and placement changes, the student's term is recalculated (and `RefreshStudentFeesJob` may run).

## 6. Known gaps

- Bulk Contact is SMS only; there is no guardian email column. Hima (school 9) has no guardian phones on the development copy.
- Several student detail tables (contacts, identifiers, medical, transport, siblings) are built but unused.

## 7. Compare with the desktop app

- [ ] Is the student code prefix + running number? Is there a legacy code for an older system?
- [ ] Does adding a student bill them for the current term straight away?
- [ ] Does changing day/boarding or type after billing post the price difference as an adjustment?
- [ ] Does import save the good rows and let you fix the bad ones, instead of all-or-nothing?
- [ ] Can an import be undone safely (only if nothing else was recorded since)?
- [ ] Does import "update" mode protect fee-affecting fields and never blank out values?
- [ ] Is deactivation reason-based and logged, never a delete?
- [ ] Is the list grouped by class/stream/section, with actions on ticked students?
