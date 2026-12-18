# 25 · Duty roster and daily duty reports

Who is on duty each week of the term, and the short report the team on duty writes each day.

Main code: `DutyController`, `app/Services/duty/DutyRoster.php` (all the rules), `app/Notifications/DutyNotice.php`, `app/Console/Commands/SendDutyReminders.php` (`duty:remind`). Views in `resources/views/content/duty/`. Menu: **Academics → Teachers → Duty roster**. Added 2026-12-16 (commit `d43c0df`).

---

## 1. Purpose

- Hand out duty turns for a whole term fairly, so every teacher gets the same number of weeks.
- Show who is on duty this week, and who is next.
- Let the team on duty write a daily report (assembly, late-comers, incidents, sick bay, grounds, remarks, handover) that the head teacher reads.
- Remind each team before its turn starts.
- Let a school run other duties on the same model: weekend duty, evening prep, games, dining hall.

## 2. Data

| Table | Key columns |
|---|---|
| `duty_types` | `name` (unique per school), `rotation` (`weekly` = Mon–Fri, `weekend` = Sat–Sun), `per_turn` (teachers each turn, 1–6, default 2), `has_report`, `is_active`, `sort_order` |
| `duty_assignments` | `duty_type_id`, `term_id`, `starts_on`, `ends_on`, `teacher_id`, `position` (1 = lead), `created_by`. Unique per duty + start date + teacher. One row per teacher per turn. |
| `duty_reports` | `duty_type_id`, `term_id`, `report_date` (unique per duty), `status` (`draft`/`submitted`), `data` (JSON: the form fields), `incidents` (JSON list), `needs_head`, `written_by`, `submitted_at`, `seen_by`, `seen_at` |

Turns themselves are **not stored**: they are worked out from the term's dates each time (section 3.1). Only who is on each turn is stored.

## 3. Rules

### 3.1 Turns

1. **A turn is one school week (Monday to Friday)** for a weekly duty, or **one Saturday–Sunday** for a weekend duty. Weeks are numbered from the first week of the term.
2. **Turns are clipped to the term.** A term starting on a Wednesday has a short first turn (Wed–Fri); the same at the end.
3. **There is no duty in the holidays,** because turns only exist inside terms.
4. The first teacher on a turn **leads**; the others **assist**.
5. A school's first duty, **"Teacher on duty"** (weekly, 2 per turn, with a report), is created the first time anyone opens the page.
6. A school can add its own duties: name (unique, ignoring case: "There is already a duty called X."), weekly or weekend, teachers each turn, and whether the team writes a daily report.

### 3.2 Filling the term (`fill`)

7. **Teachers take turns in order, so everyone gets the same number of turns,** give or take one when the sums don't divide evenly. The dialog shows the sums before you save: "13 weeks × 2 = 26 turns for 26 teachers. Everyone gets 1 week." or "… for 24 teachers. 2 get 2, the rest get 1."
8. Three orders:
   - **Carry on from last term** (the default): start with the teacher after whoever was last on this duty before the term began, so turns rotate across terms.
   - **Alphabetical.**
   - **Mix them up** (random).
9. **Leave out** any teacher (the head teacher, the DOS, anyone on leave). Only active teachers take turns.
10. **Keep weeks already set** (on by default): only empty turns are filled, and teachers already used in kept turns go to the back of the queue so the spread stays fair. With it off, every turn is refilled.
11. Changing "teachers each turn" in the dialog also changes the duty's setting.
12. **Swap / Set** changes one turn: up to `per_turn` active teachers of the school, first one leads. Refusals: "This duty takes 2 teachers a turn.", "That week is not part of this term.", "Pick active teachers of this school."
13. A teacher who is later deactivated stays on past turns, marked "left"; their future turns need swapping.

### 3.3 Daily reports

14. **A report is for one duty day** that has already happened, inside a term, on a day the duty runs. Refusals: "That day hasn't happened yet.", "The school was on holiday that day, so there is no duty report.", "This duty runs Monday to Friday." / "This duty runs on weekends.", "X has no daily report."
15. **Who can write it:** the teachers on that day's turn (matched through the user's `teacher_id`, or a teacher with the same email), or anyone allowed to edit teachers. Others get a read-only view.
16. **Late-comers and absentees are not typed in.** The report shows the counts from that day's class registers ("From the registers: 7 late, 12 absent. Taken in 3 of 3 classes."), so nobody lists them twice. The team only records what was done about late-comers (warned, kept for work duty, guardians called, nothing).
17. **A section left empty is saved as "nothing to report".** Empty incidents are dropped.
18. **Save draft** any time; **Send** at the end of the day. A sent report can still be corrected until the end of its turn; after that only someone who edits teachers can change it ("This report was sent and its week is over, so it can no longer be changed.").
19. **An incident ticked "The head teacher needs to see this today"** sends an in-app notice to everyone who can edit teachers, the first time the report is sent. A draft sends nothing.
20. **Seen:** the first school leader (not the writer) who opens a sent report marks it "Seen by …".
21. The **handover note** appears only on the last day of a turn. The next team sees it on the roster page as "Last week's handover: …".
22. Every turn set, term filled, duty added, report sent and report corrected is recorded in the audit trail (log `duty`).

### 3.4 Who can do what

| Who | Can |
|---|---|
| Anyone signed in | See the roster and read sent reports |
| The team on duty | Write that day's report |
| Anyone with "edit teachers" | Fill the term, swap turns, add duties, write or correct any report |

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Duty roster | `/duty?type=&term=` | Eyebrow "Teachers · Duty", title "Duty roster". Header: term picker, **Print roster**, **Fill the term**. Duty tabs plus "+ Add a duty". **On duty this week**: the lead and assisting teacher (with phone), a Mon–Fri strip of report states (sent ✓, today, missing), **Write today's report**, last week's handover. Outside a turn it shows **Next on duty**; after the term, "This term is over". **Fair turns**: "26 of 26 teachers have a turn this term, 1 each", teachers with none, weeks that need someone, weeks with a missing report, who gets the next reminder. **Term table**: one row per week (dates; lead; assisting; reports "5 of 5 reports" / "4 of 5 · Thu missing" / "This week · 1 of 5 so far" / "Not started"; **Reports** and **Swap** or **Set**). Empty: "No term set up yet". Printing hides everything but the table. |
| Fill the term | dialog | Teachers each week; order (carry on / alphabetical / mix); leave out (ticks); keep weeks already set; live sums; "Each team gets a text and an in-app reminder a few days before their week starts." Success: "Filled 13 weeks." Nothing to do: "Nothing filled: every turn already has a team, or no teacher is left to take turns." |
| Swap | dialog | Lead and assisting selects, each teacher shown with "(N this term)". |
| Add a duty | dialog | Name; weekly or weekends; teachers each turn; "The team writes a daily report". |
| Duty report | `/duty/report?type=&date=` | Title "Duty report · Tuesday 10 March", the team in the lede, a day switcher for the turn. Sections: **Morning** (assembly time, led by, prefects present, the register counts, what was done about late-comers); **Incidents** (what happened, learners involved, action taken, "head teacher needs to see this today"; add or remove more); **Sick bay and visitors** (seen, sent home, visitors, notes); **School grounds** (compound, classrooms, toilets, dining hall rated Good / Fair / Poor; what needs fixing); **Staff and general remarks** (teachers absent or late, remarks, handover on the last day). Footer: **Save draft**, **Send today's report** (or **Save correction**). Side: the day before's sent report in brief, and "Who reads it". Read-only view for others; "No report for this day" when none. |

## 5. Automatic work

| What | When | Notes |
|---|---|---|
| `duty:remind --rotation=weekly` | Fridays 14:00 | Every teacher whose weekly turn starts in the next 3 days gets a text and an in-app notice: "Hello Faith, you are on Teacher on duty (leading) from Monday 8 to Friday 12 March." |
| `duty:remind --rotation=weekend` | Wednesdays 14:00 | The same for weekend duties (split so a weekend team isn't reminded twice). |
| Head-teacher notice | When a report is first sent | Only if an incident is ticked. In-app only, no email. |

`duty:remind --dry-run` counts who would be reminded without sending anything.

## 6. Known gaps

- Turns are by the week only; there is no daily rotation and no rotation that skips a week.
- A teacher who leaves keeps their future turns until someone swaps them; the page flags them as "left" but doesn't refill automatically.
- The report form is the same for every school. Boarding schools may want meals, prep and night roll-call; making the sections a per-school choice was left for later.
- Opening a notice in the bell goes to the notifications page, not straight to the report.
- Not yet connected: cover and substitution, invigilation rosters, a staff calendar.

## 7. Compare with the desktop app

- [ ] Does the desktop app keep a duty roster at all? If so, by week, by day or by weekend?
- [ ] Are turns handed out fairly and carried on across terms, or typed in by hand?
- [ ] Is there a daily duty report, and does it reuse the attendance registers for late-comers instead of retyping them?
- [ ] Can the head teacher be alerted about a serious incident the same day?
- [ ] Does the team get reminded before its turn?
- [ ] Can a school run several duties (weekend, prep, games) on the same model?
