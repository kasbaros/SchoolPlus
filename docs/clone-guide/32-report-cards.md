# 32 · Report cards

One term report card per learner, for every level, matching what Ugandan schools expect. Printed on A4 with a QR code that proves the card is genuine.

Main code: `TermReportCardController`, `app/Services/reports/TermReportCards.php` (engine), `OLevelTermReport`, `RemarkWriter` (suggested comments), `UnebGrader`. Views in `resources/views/content/term-cards/` (`pdf/` for the printed card). Menu: **Exams & Results → Report Cards**.

---

## 1. Purpose

- Bring together everything for one learner's term: every mark, the level's grading, attendance, comments, conduct, next term's dates and the fees balance.
- Let class teachers and the head teacher write comments quickly, with suggestions from results.
- Print a whole class at once, with a class summary sheet.
- Let anyone check that a card is genuine by scanning its QR code.

## 2. Data

| Table | Key columns |
|---|---|
| `report_card_remarks` | `student_id`, `term_id`, `class_teacher_comment`, `head_teacher_comment`, `conduct`, `updated_by` |
| `report_card_issues` | `student_id`, `term_id`, `code` (for the QR), `summary` (JSON snapshot of the card), `issued_by`, `issued_at` |
| `students.photo` | `student-photos/{school}/{STUDENT_CODE}.jpg` |
| `schools.report_card_settings` | JSON: options for the card, plus `exam_weights` (term mark weights) |

Marks come from `results`, `result_papers` and `result_summaries` ([guide 30](30-exams-results.md)).

## 3. Rules

1. **Shared parts on every card:** school header (logo, name, address, colour), learner (name, code, class, photo, LIN), attendance for the term, comments and conduct, next term's start date, fees balance, verification QR.
2. **Level part:**
   - **O-level:** per subject, activities on the 1–3 scale, CA out of 20, end of term out of 80, total, A–E level and descriptor. **No positions.** A single "UCE project" block.
   - **A-level:** papers under each subject with D1–F9 grades, the subject letter and points; principal and subsidiary subjects shown apart; UACE points out of 20.
   - **Primary:** each exam of the term (BOT, MOT, EOT), the final mark (by the school's weights), D1–F9, aggregate of the four core subjects, division and position.
3. Subjects with no mark show "Not assessed" (never 0.00). Charts from the sample cards were dropped on purpose.
4. **Comments:** each box saves when you leave it (≤ 600 characters). An empty box shows a suggestion from the learner's results ("Very good work, Jane. Keep aiming higher."), and the card uses that suggestion until someone writes one. "Fill suggestions" fills a whole class.
5. **Photos:** upload one per learner (JPEG/PNG/WebP, ≤ 4 MB) or many at once, matched by file name to student code (tolerant of case, spaces and "(1)"). The browser shrinks photos to 720 px JPEG before sending (the server's upload limit is 2 MB, 20 files).
6. **Verification:** printing a card records an issue with a code; `/verify/report/{code}` (public, rate-limited to 30 per minute) shows the snapshot so a parent or another school can confirm it.
7. **A4:** the sheet is 210 × 297 mm; the footer block (comments, next term, stamp, QR) sits at the bottom of the page even on short cards.

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Report cards | `/report-cards` | Eyebrow "Academics", lede "Each learner's term report: every mark of the term, comments, attendance, next term and fees balance, with a QR code that proves the card is genuine." Pick term and class; learners listed with card status; open one, download a learner PDF, download the whole class PDF, class summary. Empty: "Nothing to report yet". |
| Learner card | `/report-cards/learner/{id}` | The card on screen as it will print; PDF. |
| Comments & photos | `/report-cards/comments` | Eyebrow "Academics · Report cards", lede "Write each learner's comments for the term and add their photo. Every box saves as you leave it. An empty box shows a suggestion from the learner's results, and the card uses that suggestion until someone writes a comment." One row per learner with photo, class teacher comment, head teacher comment, conduct. Bulk photo upload. |
| Class summary | `/report-cards/class/{id}/summary` | One sheet with every learner's results for the class (the O-level summary sheet). |
| Verify | `/verify/report/{code}` | Public check page. |

Settings (`POST /report-cards/settings`): card options and the term mark weights.

## 5. Known gaps

- No nursery card yet.
- Settings for which parts to show are limited.

## 6. Compare with the desktop app

- [ ] Is there one card per term combining all the term's exams, per level?
- [ ] Does O-level show the 20/80 CA blend with no positions?
- [ ] Are comment suggestions generated from results?
- [ ] Is there a verification code or QR?
- [ ] Can photos be bulk-loaded by file name = student code?
