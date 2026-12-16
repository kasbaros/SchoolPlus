# 40 · Attendance: registers, follow-ups and attendance plans

Daily class registers, following up on absent students, and longer plans for students who miss a lot.

Main code: `app/Services/attendance/AttendanceBoard.php` (all figures and the closed-day rule), `AttendanceController`, `AttendancePlanController`. Views in `resources/views/content/attendance/` (shared styles in `_styles.blade.php`). Menu: **Students → Attendance** (Overview, Take a register, Plan follow-ups, Attendance plans).

---

## 1. Purpose

- See at a glance which classes have taken today's register, and who is missing a lot this term.
- Take a class register quickly: everyone starts present, mark the exceptions.
- Follow up on students on a plan: record that you called the guardian, visited, or met.
- Run an attendance plan for a student with a goal, a look-again date and a person responsible, and see whether it's working.

## 2. Data

| Table | Key columns |
|---|---|
| `attendance` | `student_id`, `class_id`, `teacher_id`, `date`, `session` (morning, afternoon, full_day), `status` (present, absent, late, excused, half_day), `check_in_time`, `check_out_time`, `remarks`, `absence_reason`, `is_approved`, `supporting_document`, `marked_by`, `updated_by`; soft-deleted. Unique per student + date + session (saved with update-or-create). |
| `attendance_check_ins` | A follow-up on a plan: `attendance_plan_id`, `student_id`, `check_in_date`, time, `status`, `reason_for_absence`, `follow_up_action` (none, parent_call, home_visit, counseling, meeting, support_services), `notes`, `checked_by`, `parent_notified`, `notification_method` (phone, email, sms, app), `notification_time` |
| `attendance_plans` | `student_id`, `current_attendance_rate`, `target_attendance_rate`, `plan_type` (improvement, monitoring, intervention, reintegration, early_warning), `issues_identified` (why), `strategies` and `support_required` (JSON lists), `parent_contacted`, `contact_method`, `contact_date`, `next_review_date`, `status` (active, completed, paused, cancelled), `progress_notes` (dated notes), `start_date`, `end_date` |

**Notes format.** `progress_notes` holds dated chunks separated by blank lines: `[2027-02-10 08:30] text`. Special notes:
- `[stamp] Followed up by: Mrs Kabugho`: the latest one names who follows up (there's no owner column).
- `[stamp] Plan details` followed by `Root causes: …`, `Barriers to attendance: …`, `Parent involvement: …`, `Success criteria: …` lines: the written details.
- "Plan started. Goal: …", "Goal changed to: …", "Look again on 4 January 2027.", "Plan paused.", "Plan resumed.", "Plan finished. In school X of Y days (Z%); goal N%, met/not met."

## 3. Rules

### 3.1 When registers are closed (`AttendanceBoard::closedReason`)

1. **No attendance can be recorded while the school is on holiday** (no current term covers the day): "The school is on holiday, so registers are closed. They open again on Monday 1 February 2027."
2. Never for a future day; never for a day before the current term began.
3. **Every save path checks this first:** the register, "everyone present", follow-up check-ins and plan check-ins. A refused save returns 422 with the reason.
4. On a closed day pages are read-only and show the reason; they never show 0% or "poor".

### 3.2 Registers

5. Everyone starts **present**; you mark the exceptions. Labelled marks: Present, Absent, Late, Excused, Half day.
6. A reason is asked only for absent and excused.
7. Saving again updates the same register (one mark per student per day and session; registers are full day by default). The page shows "Taken by Test Admin at 08:30" and the button becomes **Update register**.
8. **Guardians are texted only about students newly marked absent**, not every time the register is saved.
9. Dates are limited to the current term and not after today. On a closed day the page prefers a class that has a register and otherwise shows "No register was taken…".
10. Students on a plan are marked in the register.

### 3.3 Figures

11. **One mark per day:** if a student has more than one session mark on a day, the worst wins.
12. "In school" = present, late or half day.
13. **Missing a lot** = 3 or more absent days this term. **Might need a plan** = 4 or more absent days and no running plan.
14. Rate = days in school ÷ days marked.

### 3.4 Follow-ups

15. Only for students on a running plan. Record the day's status, reason, and the follow-up done.
16. "Called the guardian" records the guardian as notified (method call, time now). A text is sent **only** if the follow-up chosen is "send SMS".
17. A follow-up no longer overwrites the class register; it only fills a gap when no register exists for that day.

### 3.5 Attendance plans

18. **Goals** in plain words: 95% "In school 19 of every 20 days", 90% "In school 9 of every 10 days", 85% "In school 17 of every 20 days", 80% "In school 4 of every 5 days".
19. **Starting a plan** needs: the student, a goal, a look-again date (after today), why (required) and who follows up. Optional details: kind of plan, end date, "What we'll do" (strategies), "Support needed", guardian contact (how and when), and the four written details.
20. **One running plan per student.** Starting a second sends you to the existing one with an error.
21. **Plan state:** good (on track), behind (below goal), review (look-again date reached), paused, done. Figures since the plan started: days, in school of, rate, rate before the plan, goal met or not.
22. Changing goal, look-again date (must be after today), why or who follows up each adds a dated note. Saving unchanged details adds no note.
23. **Finishing** stamps the result: "Plan finished. In school 34 of 40 days (85%); goal 90%, not met."
24. A finished plan's details can't be edited (redirects with "This plan is finished…").
25. Old plans with free-text strategies keep them as ticked extra options.

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Overview | `/attendance` | Today's registers: one tile per class (taken by whom and when, or not yet), today's in-school count; **Missing a lot** list; a school-days trend for the term; recent registers. On holiday: the closed reason and the last term's figures, read-only. |
| Take a register | `/attendance/mark` | Class tiles to pick from; the date (limited to the term); the roster with everyone present and a labelled mark per student; reason box for absent/excused; plan badges; **Save register** / **Update register**; "Taken by … at …". |
| Plan follow-ups | `/attendance/daily-check-in` | Students on running plans with today's status; a card per student to record status, reason and the follow-up (call guardian, home visit, counselling, meeting, support services, send SMS); notes. |
| Attendance plans | `/attendance/plans` | Tabs: Running, Behind, Look again, Finished, All. Table: student, goal, figures, state, look-again date, who follows up. **Might need a plan** section. **Start a plan** modal with five questions (student, goal, look again, why, who follows up) showing the student's term record as you pick them, plus a link "Add more detail on a full page" that carries the student across. |
| Start a plan with details | `/attendance/plans/create` | A full page. Left (sticky): student and their record, goal, look again, ends on, why, who follows up, kind of plan. Right: "What we'll do" and "Support needed" as tick tags with counts; "The guardian" (contacted by, on, how they'll help); "Understanding it" (what's behind it, what gets in the way, what success looks like). A sticky bar with Cancel and Start plan. Errors scroll to the first field; ticks are kept; a warning before leaving with unsaved changes. |
| Plan | `/attendance/plans/{id}` | Figures strip (days, in school, rate, before, goal); school days since the plan started; notes timeline with **Add note**; side panel: why, guardian, who follows up (change), look-again date; **Plan details** panel with Edit/Add details; earlier plans for the student; pause/resume; **Finish plan** modal. |
| Edit details | `/attendance/plans/{id}/details` | The same full page filled in; also changes goal, look again, why and who follows up. |

## 5. Automatic work

- Texts to guardians for newly absent students (through the SMS service).

## 6. Known gaps

- Who follows up is stored in notes rather than a column (avoided a migration).
- The edit-details page for a running plan was checked by rendering, not clicked through (no running plans on the development copy).

## 7. Compare with the desktop app

- [ ] Does the desktop app block registers on holidays, future days and days before the term?
- [ ] Does a register start with everyone present?
- [ ] Are guardians texted only for newly absent students?
- [ ] Is there a "missing a lot" list and a "might need a plan" suggestion?
- [ ] Are plans goal-based with a look-again date, a responsible person and dated notes?
- [ ] Are plan goals expressed in plain words ("9 of every 10 days")?
