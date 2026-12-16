# 31 · Competence assessment (O-level): activities, projects, UNEB CA export

Uganda's lower secondary curriculum is competence-based: **20% school continuous assessment (CA) + 80% UNEB end-of-cycle exam**. This module tracks the school's 20% and prepares what goes to UNEB.

Main code: `AssessmentRules`, `OLevelTermReport`, `ProjectController` + `ProjectService`, `UnebCaController` + `UnebCaService` + `App\Exports\UnebCaExport`, `UceResultCheck`. Config: `config/assessment.php` (`o_level`). Pages are reached from Exams and Results.

---

## 1. Purpose

- Score each learner's activities of integration (A1–A3) per subject per term.
- Track the single integrated UCE project each learner does across S3 and S4.
- Combine them into each subject's CA, find gaps, and export a workbook per class for UNEB.
- Predict a likely UCE result so problems are caught early.

## 2. Data

| Table | Key columns |
|---|---|
| `exams` / `results` | Activities A1–A3 are exams of kind `activity_of_integration` (max 3); the End-of-term exam is `term_assessment` (max 100) |
| `learner_projects` | `student_id`, `class_id`, `cohort_year` (the learner's S3 year), `theme`, `title`, `group_name`, `supervisor_id`, `stage`, `phase_scores` (JSON, 3 phases), `achievement`, `notes`, `assessed_at` |
| `assessment_topics`, `topic_scores` | Retired topic scoring (kept, unused) |

## 3. Rules

1. Activities are scored **0.9–3.0** and shown as a descriptor (no A–E letter). Their weight is 20; the End-of-term exam's is 80.
2. **Term mark per subject** = CA × 0.2 + End-of-term × 0.8, a missing part adding 0.
3. **The UCE project** is one integrated project per learner across S3–S4 on UNEB's cohort theme (not one per subject). Three phases, each scored 1–4 on NCDC rubric levels; **achievement = total / 12**. (The scale is an assumption: UNEB's checklist isn't published.) A class can set its theme once.
4. **UNEB CA:** five CA terms per candidate (S3 terms 1–3, S4 terms 1–2), matched to the school's terms. Term CA = the activities' average as a %; **subject CA = the mean of the five terms**. Gaps are only reported for terms that have already started.
5. **Likely UCE result** (`UceResultCheck`, rules in `config/assessment.php`): compulsory subjects ENG, MAT, HIS, GEO, PHY, CHE, BIO; 8–9 subjects; pass level D.
   - **Result 2** if a compulsory subject is missing, fewer than 8 subjects, or CA or project missing.
   - **Result 3** if E everywhere.
   - **Result 1** if at least one D or better.
   - Subject level = CA blended 20/80 with the latest end-of-term exam or mock.
   - More than 9 subjects is a warning only (one school's S4 learners take 13).
6. No UNEB index number is stored; LIN is used instead.

## 4. Pages

| Page | Address | Contents |
|---|---|---|
| Projects | `/projects` | Per S3/S4 class: the theme, then each learner's project (title, group, supervisor, stage, three phase scores, achievement). |
| UNEB continuous assessment | `/uneb-ca` | Eyebrow "Academics · UCE", lede "What goes to UNEB for each candidate: continuous assessment for every subject across S3 terms 1–3 and S4 terms 1–2, and the project achievement. UNEB doesn't grade a candidate with any of these missing." Per class: **Candidates** (CA per subject, project, likely result), "To sort out · 4 candidates" (gaps). **Download** the workbook. Empty: "No S3 or S4 classes yet". |

The workbook (our own layout, no UNEB template exists): Read me, Summary, one sheet per subject, Projects, Gaps.

## 5. Known gaps

- Unconfirmed: the 1–3 descriptors, which of S1–S4 feed the 20%, and UNEB's upload format.
- The project scale is an assumption.

## 6. Compare with the desktop app

- [ ] Does the desktop app handle the competence-based O-level (activities scored 1–3, 20/80 blend, no positions)?
- [ ] Does it track the UCE project per learner across S3–S4?
- [ ] Can it produce CA per candidate for UNEB, with gaps flagged?
