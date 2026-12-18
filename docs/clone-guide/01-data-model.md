# 01 · Data model

Every table the app uses, grouped by module. Generated from the live database on 2026-12-16 and then annotated; the duty roster tables and the `teacher_assignments` count were added on 2026-12-18.

**Reading the column lists**
- `school_id` is left out everywhere. On the web every row carries it; a single-school desktop app does not need it.
- `created_at` and `updated_at` are left out too; almost every table has them.
- `→ table` marks a foreign key. `null` means the column is optional. `def=` is the default.
- Row counts are from the development copy. They show which tables are really used (0 rows = built but unused here).

**Left out on purpose**: sign-in and two-step login tables (`password_*`, `two_factor_*`, `oauth_*`, `personal_access_tokens`, `setup_tokens`), and framework plumbing (`cache*`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `telescope_*`, `fees_audit_logs`).

## Money and dates

- Money is `decimal(15,2)` or `decimal(10,2)` in Uganda shillings (UGX). No currency column. On desktop, store integer shillings or a fixed-point decimal, never floats.
- Dates are `date`; moments are `timestamp`. Term logic compares **dates only** (start of day).
- Booleans are `tinyint(1)`.

## School profile (one row on desktop)

### `schools` — 87 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `msacco_number` | varchar(255) | unique |
| `name` | varchar(255) |  |
| `brand_color` | varchar(7) | optional |
| `brand_updated_at` | timestamp | optional |
| `brand_updated_by` | bigint | optional |
| `logo` | varchar(255) | optional |
| `logo_watermark` | varchar(10) | default faint |
| `email` | varchar(255) | unique |
| `address` | varchar(255) |  |
| `prefix` | varchar(255) | unique |
| `type` | enum('pre-primary','primary','nursery-primary','secondary','tertiary') | optional |
| `is_active` | tinyint(1) | default 1 |
| `levels` | longtext | optional |
| `report_card_settings` | json | optional |

### `setup_progress` — 53 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `setup_assistant_id` | bigint | → `users` |
| `students_uploaded` | tinyint(1) | default 0 |
| `classes_created` | tinyint(1) | default 0 |
| `terms_setup` | tinyint(1) | default 0 |
| `fees_structure_setup` | tinyint(1) | default 0 |
| `last_activity` | timestamp | optional |
| `expires_at` | timestamp | optional |
| `completed_at` | timestamp | optional |
| `completion_method` | varchar(255) | optional |

## Calendar: years and terms

### `academic_years` — 2 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `year` | varchar(255) |  |
| `status` | enum('active','closed') | default active |
| `closed_at` | timestamp | optional |
| `closed_by` | bigint | optional, → `users` |
| `closure_notes` | text | optional |
| `closure_summary` | json | optional |

### `terms` — 143 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `start_date` | date |  |
| `end_date` | date |  |
| `is_current` | tinyint(1) | default 0 |
| `is_provisional` | tinyint(1) | default 0 |
| `type` | varchar(50) |  |
| `academic_year` | varchar(255) | optional |

## Classes, streams, departments, teachers

### `classes` — 785 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `name` | varchar(255) |  |
| `order` | int |  |
| `class_teacher_id` | bigint | optional, → `teachers` |
| `building` | varchar(255) | optional |
| `room` | varchar(100) | optional |
| `capacity` | int | optional |
| `description` | text | optional |
| `level` | int | optional |
| `deleted_at` | timestamp | optional |
| `active` | tinyint(1) | default 1 |

### `departments` — 826 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `name` | varchar(255) |  |
| `code` | varchar(10) | optional |
| `description` | text | optional |
| `head_of_department_id` | bigint | optional, → `teachers` |
| `is_active` | tinyint(1) | default 1 |

### `department_teacher` — 32 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `department_id` | bigint |  |
| `teacher_id` | bigint |  |
| `joined_at` | date | optional |
| `position` | varchar(255) | optional |
| `is_active` | tinyint(1) | default 1 |

### `teachers` — 39 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `first_name` | varchar(255) |  |
| `last_name` | varchar(255) |  |
| `email` | varchar(255) |  |
| `phone_number` | varchar(255) | optional |
| `address` | text | optional |
| `dob` | date | optional |
| `gender` | varchar(255) | optional |
| `hire_date` | date | optional |
| `department_id` | bigint | optional |
| `subject_specialization` | varchar(255) | optional |
| `other_subjects` | json | optional |
| `qualification` | varchar(255) | optional |
| `photo` | varchar(255) | optional |
| `status` | enum('active','inactive') | default active |
| `deactivated_at` | timestamp | optional |
| `deactivation_reason` | text | optional |
| `reactivation_reason` | text | optional |
| `reactivated_at` | timestamp | optional |
| `profile_photo` | varchar(255) | optional |
| `deactivated_by` | bigint | optional, → `users` |
| `reactivated_by` | bigint | optional, → `users` |

### `teacher_assignments` — 54 rows

Who teaches what: one teacher per class + subject + academic year (see [21](21-classes-staff.md)). Filled since 2026-12-16.

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `teacher_id` | bigint | → `teachers` |
| `class_id` | bigint | → `classes` |
| `subject_id` | bigint | → `subjects` |
| `academic_year` | varchar(255) |  |

### `subject_teacher` — 0 rows

An older version of the same link; unused. Leave it out on desktop.

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `subject_id` | bigint | → `subjects` |
| `teacher_id` | bigint | → `teachers` |
| `class_id` | bigint | optional, → `classes` |
| `role` | enum('primary','assistant','substitute','co-teacher') | default primary |
| `academic_year` | varchar(9) | optional |
| `assignment_start_date` | date | optional |
| `assignment_end_date` | date | optional |
| `is_active` | tinyint(1) | default 1 |
| `notes` | text | optional |

### `stream_moves` — 157 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `from_class_id` | bigint | optional, → `classes` |
| `to_class_id` | bigint | optional, → `classes` |
| `level` | smallint | optional |
| `academic_year` | varchar(20) | optional |
| `reason` | varchar(40) |  |
| `note` | text | optional |
| `subject_changes` | json | optional |
| `moved_by` | bigint | optional, → `users` |
| `undone_at` | timestamp | optional |
| `undone_by` | bigint | optional, → `users` |

## Students

### `students` — 31,146 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `class_id` | bigint | → `classes` |
| `current_study_term` | int | default 1 |
| `current_term_id` | bigint | optional, → `terms` |
| `current_amount_due` | decimal(10,2) | default 0.00 |
| `fees_balance` | decimal(10,2) | optional |
| `new_continuing` | varchar(50) | optional |
| `student_code` | varchar(191) | unique, optional |
| `legacy_code` | varchar(191) | unique, optional |
| `first_name` | varchar(255) |  |
| `surname` | varchar(255) |  |
| `other_names` | varchar(255) | optional |
| `gender` | varchar(10) | optional |
| `date_of_birth` | date | optional |
| `student_type` | varchar(255) | optional |
| `nationality` | varchar(255) | optional |
| `religion` | varchar(255) | optional |
| `district` | varchar(255) | optional |
| `section` | varchar(255) | optional |
| `house` | varchar(255) | optional |
| `NIN` | varchar(255) | optional |
| `LIN` | varchar(255) | optional |
| `photo` | varchar(255) | optional |
| `parent_guardian` | varchar(255) | optional |
| `parent_guardian_contact` | varchar(255) | optional |
| `deactivated` | tinyint(1) | default 0 |
| `alumni` | tinyint(1) | default 0 |
| `deactivation_reason` | varchar(255) | optional |
| `deactivated_at` | timestamp | optional |
| `reactivation_reason` | text | optional |
| `reactivated_at` | timestamp | optional |
| `deactivated_by` | bigint | optional, → `users` |
| `reactivated_by` | bigint | optional, → `users` |
| `combination_id` | bigint | optional, → `subject_combinations` |
| `extra_elective_allowed` | tinyint(1) | default 0 |

### `student_contacts` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `contact_type` | enum('sms','email','call','meeting') |  |
| `recipient_phone` | varchar(255) | optional |
| `recipient_email` | varchar(255) | optional |
| `subject` | varchar(255) | optional |
| `message` | text |  |
| `status` | enum('pending','sent','delivered','failed','read') | default pending |
| `external_id` | varchar(255) | optional |
| `metadata` | longtext | optional |
| `sent_at` | timestamp | optional |
| `delivered_at` | timestamp | optional |
| `read_at` | timestamp | optional |
| `error_message` | text | optional |
| `sent_by` | bigint | → `users` |

### `student_identifiers` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `type` | enum('legacy','external','alt') |  |
| `code` | varchar(191) |  |
| `source` | varchar(100) | optional |
| `active` | tinyint(1) | default 1 |
| `metadata` | longtext | optional |
| `preferred_display` | tinyint(1) | default 0 |

### `student_medical_records` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `student_code` | varchar(255) | → `students` |
| `medical_history` | text | optional |
| `allergies` | text | optional |
| `current_medication` | text | optional |

### `student_transport_records` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `transport_mode` | varchar(255) |  |
| `route_number` | varchar(255) | optional |

### `siblings` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `sibling_id` | varchar(255) |  |
| `class_id` | bigint | → `classes` |
| `first_name` | varchar(255) |  |

### `deactivation_logs` — 327 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `entity_type` | varchar(255) |  |
| `entity_id` | bigint |  |
| `entity_name` | varchar(255) |  |
| `action` | enum('deactivate','reactivate') |  |
| `reason` | text | optional |
| `metadata` | longtext | optional |
| `performed_by` | bigint | → `users` |
| `performed_by_name` | varchar(255) |  |
| `performed_at` | timestamp | default CURRENT_TIMESTAMP |

### `student_imports` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `user_id` | bigint | optional |
| `mode` | varchar(10) |  |
| `file_name` | varchar(191) | optional |
| `term_id` | bigint | optional |
| `saved_count` | int | default 0 |
| `skipped_count` | int | default 0 |
| `failed_count` | int | default 0 |
| `undone_at` | timestamp | optional |
| `undone_by` | bigint | optional |

### `student_import_items` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_import_id` | bigint | → `student_imports` |
| `student_id` | bigint | optional |
| `line` | int | optional |
| `action` | varchar(10) |  |
| `before` | json | optional |
| `after` | json | optional |

## Promotions

### `promotions` — 4,756 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `promotion_run_id` | bigint | optional, → `promotion_runs` |
| `from_class_id` | bigint | → `classes` |
| `to_class_id` | bigint | optional, → `classes` |
| `status` | varchar(255) |  |
| `promoted_at` | timestamp | default CURRENT_TIMESTAMP |
| `academic_year` | varchar(9) |  |

### `promotion_runs` — 1 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `term_id` | bigint | optional, → `terms` |
| `from_year` | varchar(20) |  |
| `to_year` | varchar(20) |  |
| `plan` | json | optional |
| `promoted_count` | int | default 0 |
| `retained_count` | int | default 0 |
| `graduated_count` | int | default 0 |
| `run_by` | bigint | optional, → `users` |
| `undone_at` | timestamp | optional |
| `undone_by` | bigint | optional, → `users` |

### `demotions` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `from_class_id` | bigint | → `classes` |
| `to_class_id` | bigint | optional, → `classes` |
| `reason` | varchar(255) |  |
| `status` | varchar(255) | default demoted |
| `demoted_at` | datetime | optional |
| `academic_year` | int | optional |
| `issued_by` | bigint | optional, → `users` |
| `notes` | text | optional |

## Fees: structures, billing, ledger

### `fees_structures` — 1,621 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `term_id` | bigint | → `terms` |
| `amount` | decimal(10,2) |  |
| `needs_review` | tinyint(1) | default 0 |
| `reviewed_at` | timestamp | optional |
| `reviewed_by` | bigint | optional, → `users` |
| `reopened_at` | timestamp | optional |
| `reopened_by` | bigint | optional, → `users` |
| `reopen_reason` | varchar(500) | optional |
| `year` | int |  |
| `deleted_at` | timestamp | optional |
| `class_level` | int |  |
| `scholar_type` | varchar(20) |  |
| `scholar_segment` | varchar(20) | default Default |

### `fee_components` — 7 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `fees_structure_id` | bigint | → `fees_structures` |
| `name` | varchar(100) |  |
| `type` | enum('tuition','boarding','transport','meals','uniform','development','activity','examination','material','medical','ict','library','other') | default other |
| `amount` | decimal(12,2) |  |
| `is_mandatory` | tinyint(1) | default 1 |
| `is_refundable` | tinyint(1) | default 0 |
| `description` | varchar(255) | optional |
| `sort_order` | smallint | default 0 |

### `fees` — 53,672 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `fees_structure_id` | bigint | optional, → `fees_structures` |
| `amount_paid` | decimal(15,2) |  |
| `amount_due` | decimal(15,2) |  |
| `expected_amount` | decimal(15,2) | default 0.00 |
| `excess_amount` | decimal(15,2) | default 0.00 |
| `payment_date` | date |  |
| `term_id` | bigint | optional, → `terms` |

Prepared but **not yet added**: `kind` varchar(24), indexed with `student_id` and `term_id` (migration `2026_12_16_090000`, uncommitted). Values are the `LedgerKind` names in [00](00-foundations.md) §4.

### `term_fees_history` — 870 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `term_id` | bigint | optional, → `terms` |
| `fees_structure_id` | bigint | optional, → `fees_structures` |
| `amount_paid` | decimal(10,2) | default 0.00 |
| `amount_due` | decimal(10,2) | default 0.00 |
| `expected_amount` | decimal(10,2) |  |
| `excess_amount` | decimal(10,2) | default 0.00 |
| `payment_date` | date |  |

### `student_statements` — 83,577 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `transaction_date` | date |  |
| `transaction_type` | enum('credit','debit') |  |
| `category` | varchar(50) | default other |
| `reference` | varchar(255) | optional |
| `description` | varchar(255) | optional |
| `amount` | decimal(10,2) |  |
| `balance` | decimal(10,2) |  |
| `narration` | varchar(255) | optional |
| `term_id` | bigint | optional, → `terms` |

### `fee_adjustments` — 102 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `fee_name` | varchar(255) |  |
| `amount` | decimal(10,2) |  |
| `adjustment_type` | enum('increment','decrement') |  |

### `school_fee_settings` — 2 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `allocation_method` | enum('priority','proportional','oldest_first') | default priority |
| `allocation_order` | json | optional |
| `allow_partial_component_payment` | tinyint(1) | default 1 |
| `auto_allocate_on_payment` | tinyint(1) | default 1 |

### `payment_allocations` — 14 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `statement_id` | bigint | → `student_statements` |
| `fee_component_id` | bigint | → `fee_components` |
| `student_id` | bigint | → `students` |
| `term_id` | bigint | → `terms` |
| `amount` | decimal(15,2) |  |
| `allocation_type` | enum('auto','manual') | default auto |

## Payment plans

### `payment_plans` — 2 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `total_amount` | decimal(10,2) |  |
| `installment_amount` | decimal(10,2) |  |
| `installment_frequency` | enum('weekly','monthly','quarterly') |  |
| `start_date` | date |  |
| `end_date` | date | optional |
| `notes` | text | optional |
| `status` | enum('active','completed','cancelled','paused') | default active |
| `amount_paid` | decimal(10,2) | default 0.00 |
| `payments_made` | int | default 0 |
| `last_payment_date` | date | optional |
| `next_payment_due` | date | optional |
| `created_by` | bigint | → `users` |
| `updated_by` | bigint | optional, → `users` |

### `payment_plan_installments` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `payment_plan_id` | bigint | → `payment_plans` |
| `installment_number` | int |  |
| `amount` | decimal(10,2) |  |
| `due_date` | date |  |
| `paid_date` | date | optional |
| `amount_paid` | decimal(10,2) | default 0.00 |
| `status` | enum('pending','paid','overdue','partial') | default pending |
| `reference` | varchar(255) | optional |
| `notes` | text | optional |

## Receipts

### `receipts` — 7 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `sequence` | bigint |  |
| `number` | varchar(40) |  |
| `student_id` | bigint |  |
| `term_id` | bigint | optional |
| `statement_id` | bigint | unique |
| `excess_statement_id` | bigint | optional |
| `amount` | decimal(15,2) |  |
| `excess_amount` | decimal(15,2) | default 0.00 |
| `balance_after` | decimal(15,2) | optional |
| `paid_on` | date |  |
| `method` | varchar(20) |  |
| `method_label` | varchar(60) | optional |
| `external_ref` | varchar(100) | optional |
| `payer_name` | varchar(120) | optional |
| `payer_phone` | varchar(30) | optional |
| `channel` | varchar(10) |  |
| `received_by` | bigint | optional |
| `received_by_label` | varchar(120) | optional |
| `note` | text | optional |
| `issued_at` | timestamp |  |
| `issued_late` | tinyint(1) | default 0 |
| `status` | varchar(12) | default issued |
| `cancelled_at` | timestamp | optional |
| `cancelled_by` | bigint | optional |
| `cancel_reason` | varchar(255) | optional |
| `reversal_statement_ids` | json | optional |
| `print_count` | int | default 0 |
| `last_printed_at` | timestamp | optional |
| `last_printed_by` | bigint | optional |

### `receipt_sequences` — 2 rows

| Column | Type | Notes |
|---|---|---|
| `next_number` | bigint | default 1 |

## Accounting (general ledger)

### `accounts` — 70 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `code` | varchar(10) |  |
| `name` | varchar(120) |  |
| `type` | enum('asset','liability','equity','income','expense') |  |
| `parent_id` | bigint | optional, → `accounts` |
| `normal_balance` | enum('debit','credit') |  |
| `description` | varchar(255) | optional |
| `is_system` | tinyint(1) | default 0 |
| `is_active` | tinyint(1) | default 1 |
| `created_by` | bigint | optional, → `users` |
| `deleted_at` | timestamp | optional |

### `journal_entries` — 1,997 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `entry_no` | varchar(20) |  |
| `entry_date` | date |  |
| `term_id` | bigint | optional, → `terms` |
| `memo` | varchar(255) |  |
| `reference` | varchar(60) | optional |
| `source_type` | varchar(30) | default manual |
| `source_id` | bigint | optional |
| `status` | enum('draft','posted','void') | default draft |
| `total` | decimal(15,2) | default 0.00 |
| `reverses_id` | bigint | optional, → `journal_entries` |
| `reversed_by_id` | bigint | optional, → `journal_entries` |
| `posted_at` | timestamp | optional |
| `posted_by` | bigint | optional, → `users` |
| `created_by` | bigint | optional, → `users` |

### `journal_lines` — 3,995 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `journal_entry_id` | bigint | → `journal_entries` |
| `line_no` | smallint |  |
| `account_id` | bigint | → `accounts` |
| `debit` | decimal(15,2) | default 0.00 |
| `credit` | decimal(15,2) | default 0.00 |
| `student_id` | bigint | optional, → `students` |
| `sponsor_id` | bigint | optional, → `financial_aid_sponsors` |
| `memo` | varchar(255) | optional |

### `gl_settings` — 1 rows

| Column | Type | Notes |
|---|---|---|
| `enabled` | tinyint(1) | default 0 |
| `start_date` | date | optional |
| `opening_entry_id` | bigint | optional, → `journal_entries` |
| `accounts` | json | optional |
| `enabled_at` | timestamp | optional |
| `enabled_by` | bigint | optional, → `users` |
| `last_swept_at` | timestamp | optional |

## Financial aid

### `financial_aid_sponsors` — 3 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `name` | varchar(255) |  |
| `code` | varchar(50) | optional |
| `type` | enum('individual','organization','government','ngo','corporate','religious','other') | default organization |
| `contact_person` | varchar(255) | optional |
| `email` | varchar(255) | optional |
| `phone` | varchar(50) | optional |
| `address` | text | optional |
| `total_committed` | decimal(15,2) | default 0.00 |
| `total_received` | decimal(15,2) | default 0.00 |
| `total_allocated` | decimal(15,2) | default 0.00 |
| `total_disbursed` | decimal(15,2) | default 0.00 |
| `agreement_start_date` | date | optional |
| `agreement_end_date` | date | optional |
| `agreement_reference` | varchar(255) | optional |
| `is_active` | tinyint(1) | default 1 |
| `notes` | text | optional |
| `created_by` | bigint | optional, → `users` |

### `financial_aid_programs` — 2 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `name` | varchar(255) |  |
| `code` | varchar(50) | optional |
| `description` | text | optional |
| `type` | enum('scholarship','bursary','discount','waiver','sponsorship') |  |
| `source_type` | enum('school','external','individual','corporate','ngo') | default school |
| `sponsor_name` | varchar(255) | optional |
| `sponsor_id` | bigint | optional, → `financial_aid_sponsors` |
| `coverage_type` | enum('percentage','fixed_amount','full','specific_components') |  |
| `coverage_value` | decimal(10,2) | optional |
| `covered_components` | json | optional |
| `eligibility_criteria` | json | optional |
| `max_recipients` | int | optional |
| `budget_amount` | decimal(15,2) | optional |
| `academic_year` | varchar(9) | optional |
| `applicable_terms` | json | optional |
| `auto_apply` | tinyint(1) | default 0 |
| `requires_approval` | tinyint(1) | default 1 |
| `renewable` | tinyint(1) | default 0 |
| `auto_renew` | tinyint(1) | default 0 |
| `renewal_criteria` | json | optional |
| `is_active` | tinyint(1) | default 1 |
| `created_by` | bigint | optional, → `users` |

### `student_financial_aid` — 5 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `financial_aid_program_id` | bigint | optional, → `financial_aid_programs` |
| `name` | varchar(255) |  |
| `type` | enum('scholarship','bursary','discount','waiver','sponsorship') |  |
| `coverage_type` | enum('percentage','fixed_amount','full','specific_components') |  |
| `coverage_value` | decimal(10,2) | optional |
| `covered_components` | json | optional |
| `awarded_amount` | decimal(15,2) | optional |
| `applied_amount` | decimal(15,2) | default 0.00 |
| `applicable_terms` | json | optional |
| `start_term_id` | bigint | optional, → `terms` |
| `end_term_id` | bigint | optional, → `terms` |
| `status` | enum('pending','approved','active','suspended','completed','revoked','expired') | default pending |
| `auto_apply` | tinyint(1) | default 0 |
| `renewable` | tinyint(1) | default 0 |
| `auto_renew` | tinyint(1) | default 0 |
| `renewal_criteria` | json | optional |
| `last_renewal_date` | date | optional |
| `next_renewal_date` | date | optional |
| `award_date` | date | optional |
| `effective_date` | date | optional |
| `expiry_date` | date | optional |
| `approved_by` | bigint | optional, → `users` |
| `approved_at` | timestamp | optional |
| `approval_notes` | text | optional |
| `conditions` | text | optional |
| `conditions_met` | tinyint(1) | default 1 |
| `last_review_date` | date | optional |
| `next_review_date` | date | optional |
| `notes` | text | optional |
| `created_by` | bigint | → `users` |

### `financial_aid_disbursements` — 5 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_financial_aid_id` | bigint | → `student_financial_aid` |
| `student_id` | bigint | → `students` |
| `term_id` | bigint | → `terms` |
| `student_statement_id` | bigint | → `student_statements` |
| `amount` | decimal(15,2) |  |
| `fee_component_id` | bigint | optional, → `fee_components` |
| `disbursement_date` | date |  |
| `reference` | varchar(255) | optional |
| `notes` | text | optional |
| `is_reversed` | tinyint(1) | default 0 |
| `reversed_at` | timestamp | optional |
| `reversed_by` | bigint | optional, → `users` |
| `reversal_reason` | text | optional |
| `reversal_statement_id` | bigint | optional, → `student_statements` |
| `disbursed_by` | bigint | → `users` |

### `sponsor_contributions` — 3 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `sponsor_id` | bigint | → `financial_aid_sponsors` |
| `financial_aid_program_id` | bigint | optional, → `financial_aid_programs` |
| `contribution_type` | enum('commitment','payment') |  |
| `amount` | decimal(15,2) |  |
| `currency` | varchar(3) | default UGX |
| `contribution_date` | date |  |
| `payment_method` | enum('bank_transfer','cheque','cash','mobile_money','other') | optional |
| `reference_number` | varchar(100) | optional |
| `bank_name` | varchar(255) | optional |
| `account_number` | varchar(255) | optional |
| `academic_year` | varchar(9) | optional |
| `term_id` | bigint | optional, → `terms` |
| `receipt_number` | varchar(100) | optional |
| `attachment_path` | varchar(255) | optional |
| `description` | text | optional |
| `notes` | text | optional |
| `is_fulfilled` | tinyint(1) | default 0 |
| `fulfilled_amount` | decimal(15,2) | default 0.00 |
| `received_by` | bigint | → `users` |

## Subjects and combinations

### `subjects` — 70 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `department_id` | bigint | optional, → `departments` |
| `name` | varchar(255) |  |
| `code` | varchar(10) | optional |
| `short_name` | varchar(50) | optional |
| `education_level` | enum('nursery','primary','o_level','a_level','all') | default o_level |
| `category` | enum('compulsory','elective','core','learning_area') | default compulsory |
| `type` | enum('science','humanities','language','practical','arts','religious','physical','vocational','learning_area') | default humanities |
| `is_principal` | tinyint(1) | default 0 |
| `is_subsidiary` | tinyint(1) | default 0 |
| `papers_count` | tinyint | default 1 |
| `max_score` | decimal(5,2) | default 100.00 |
| `pass_score` | decimal(5,2) | default 40.00 |
| `fee_per_term` | decimal(12,2) | optional |
| `applicable_levels` | json | optional |
| `description` | text | optional |
| `color` | varchar(7) | optional |
| `icon` | varchar(50) | optional |
| `sort_order` | int | default 0 |
| `is_active` | tinyint(1) | default 1 |

### `class_subject` — 57 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `class_id` | bigint | → `classes` |
| `subject_id` | bigint | → `subjects` |
| `is_compulsory` | tinyint(1) | default 1 |
| `periods_per_week` | tinyint | optional |
| `stream` | varchar(50) | optional |
| `sort_order` | smallint | default 0 |
| `is_active` | tinyint(1) | default 1 |

### `school_subject_settings` — 3 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `subject_fees_enabled` | tinyint(1) | default 0 |
| `per_stream_offerings` | tinyint(1) | default 0 |

### `subject_combinations` — 3 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `code` | varchar(12) |  |
| `name` | varchar(120) | optional |
| `is_science` | tinyint(1) | default 0 |
| `capacity` | smallint | optional |
| `fee_per_term` | decimal(12,2) | optional |
| `subsidiary` | enum('sub_ict','sub_math','choice') | default choice |
| `subsidiary_rule_id` | bigint | optional, → `subsidiary_rules` |
| `subsidiary_overridden` | tinyint(1) | default 0 |
| `override_reason` | varchar(255) | optional |
| `description` | varchar(255) | optional |
| `sort_order` | smallint | default 0 |
| `is_active` | tinyint(1) | default 1 |
| `created_by` | bigint | optional, → `users` |
| `deleted_at` | timestamp | optional |

### `combination_subject` — 15 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `combination_id` | bigint | → `subject_combinations` |
| `subject_id` | bigint | → `subjects` |
| `role` | enum('principal','subsidiary') | default principal |
| `sort_order` | tinyint | default 0 |

### `class_combination` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `class_id` | bigint | → `classes` |
| `combination_id` | bigint | → `subject_combinations` |
| `capacity` | smallint | optional |

### `student_subjects` — 3,079 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `subject_id` | bigint | → `subjects` |
| `class_id` | bigint | optional, → `classes` |
| `combination_id` | bigint | optional, → `subject_combinations` |
| `academic_year` | varchar(20) |  |
| `source` | enum('compulsory','elective','combination','manual') | default manual |
| `status` | enum('active','dropped') | default active |
| `enrolled_at` | date | optional |
| `dropped_at` | date | optional |
| `change_request_id` | bigint | optional, → `subject_change_requests` |
| `created_by` | bigint | optional, → `users` |

### `elective_rules` — 6 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `level` | tinyint |  |
| `min_electives` | tinyint | default 0 |
| `max_electives` | tinyint | default 0 |
| `max_with_exception` | tinyint | optional |

### `subsidiary_rules` — 12 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `condition` | enum('has_principal_math','is_science','has_economics','otherwise') |  |
| `result` | enum('sub_ict','sub_math','choice') |  |
| `sort_order` | smallint | default 0 |
| `is_active` | tinyint(1) | default 1 |

### `subject_change_requests` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `academic_year` | varchar(20) |  |
| `type` | enum('add','drop','swap','combination') |  |
| `from_subject_id` | bigint | optional, → `subjects` |
| `to_subject_id` | bigint | optional, → `subjects` |
| `from_combination_id` | bigint | optional, → `subject_combinations` |
| `to_combination_id` | bigint | optional, → `subject_combinations` |
| `reason` | text | optional |
| `effective_date` | date | optional |
| `status` | enum('pending','approved','rejected','cancelled') | default pending |
| `requested_by` | bigint | optional, → `users` |
| `reviewed_by` | bigint | optional, → `users` |
| `reviewed_at` | timestamp | optional |
| `review_note` | varchar(500) | optional |

## Exams, results, assessment

### `exams` — 13 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `term_id` | bigint | optional, → `terms` |
| `grading_scale_id` | bigint | optional, → `grading_scales` |
| `name` | varchar(255) |  |
| `code` | varchar(30) | optional |
| `type` | varchar(30) |  |
| `education_level` | enum('nursery','primary','o_level','a_level','all') |  |
| `academic_year` | varchar(9) |  |
| `start_date` | date |  |
| `end_date` | date |  |
| `status` | enum('draft','scheduled','in_progress','marking','completed','results_released') | default draft |
| `max_score` | decimal(5,2) | default 100.00 |
| `pass_score` | decimal(5,2) | default 40.00 |
| `weight` | decimal(5,2) | default 100.00 |
| `description` | text | optional |
| `instructions` | text | optional |
| `is_published` | tinyint(1) | default 0 |
| `published_at` | timestamp | optional |
| `published_by` | bigint | optional |
| `reopened_until` | timestamp | optional |
| `reopened_by` | bigint | optional |
| `reopen_reason` | varchar(255) | optional |
| `is_active` | tinyint(1) | default 1 |

### `exam_class` — 48 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `exam_id` | bigint | → `exams` |
| `class_id` | bigint | → `classes` |

### `exam_subject` — 235 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `exam_id` | bigint | → `exams` |
| `subject_id` | bigint | → `subjects` |
| `exam_date` | date | optional |
| `start_time` | time | optional |
| `end_time` | time | optional |
| `duration_minutes` | int | optional |
| `max_score` | decimal(5,2) | optional |
| `venue` | varchar(255) | optional |
| `notes` | text | optional |
| `sort_order` | int | default 0 |

### `results` — 223 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `exam_id` | bigint | → `exams` |
| `student_id` | bigint | → `students` |
| `subject_id` | bigint | → `subjects` |
| `class_id` | bigint | → `classes` |
| `score` | decimal(5,2) | optional |
| `grade` | varchar(5) | optional |
| `grade_label` | varchar(50) | optional |
| `points` | int | optional |
| `color` | varchar(10) | optional |
| `subject_rank` | int | optional |
| `subject_total_students` | int | optional |
| `status` | enum('draft','submitted','approved') | default draft |
| `remarks` | text | optional |
| `entered_by` | bigint | optional |
| `entered_at` | timestamp | optional |
| `approved_by` | bigint | optional |
| `approved_at` | timestamp | optional |

### `result_papers` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `result_id` | bigint | → `results` |
| `paper_no` | tinyint |  |
| `score` | decimal(5,2) |  |
| `paper_grade` | tinyint |  |

### `result_summaries` — 79 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `exam_id` | bigint | → `exams` |
| `student_id` | bigint | → `students` |
| `class_id` | bigint | → `classes` |
| `subjects_taken` | int | default 0 |
| `total_marks` | decimal(8,2) | default 0.00 |
| `average` | decimal(5,2) | optional |
| `total_points` | int | optional |
| `overall_grade` | varchar(10) | optional |
| `division` | varchar(20) | optional |
| `uace_summary` | varchar(60) | optional |
| `class_rank` | int | optional |
| `stream_rank` | int | optional |
| `total_in_class` | int | optional |
| `class_teacher_remarks` | text | optional |
| `head_teacher_remarks` | text | optional |
| `conduct` | enum('excellent','very_good','good','fair','poor') | optional |
| `is_promoted` | tinyint(1) | optional |
| `promoted_to` | varchar(255) | optional |
| `status` | enum('draft','submitted','approved','published') | default draft |

### `grading_scales` — 8 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `name` | varchar(255) |  |
| `code` | varchar(20) |  |
| `education_level` | enum('nursery','primary','o_level','a_level','all') |  |
| `type` | enum('cbc','legacy','ple','alevel','nursery','custom') |  |
| `description` | text | optional |
| `is_default` | tinyint(1) | default 0 |
| `is_active` | tinyint(1) | default 1 |

### `grade_boundaries` — 50 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `grading_scale_id` | bigint | → `grading_scales` |
| `grade` | varchar(10) |  |
| `grade_label` | varchar(50) | optional |
| `min_score` | decimal(5,2) |  |
| `max_score` | decimal(5,2) |  |
| `points` | int | optional |
| `competency_descriptor` | varchar(255) | optional |
| `color` | varchar(7) | optional |
| `sort_order` | int | default 0 |

### `grades` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `class_id` | bigint | → `classes` |
| `teacher_id` | bigint | → `teachers` |
| `subject_id` | bigint | → `subjects` |
| `subject` | varchar(255) |  |
| `grade` | decimal(5,2) |  |
| `max_grade` | decimal(5,2) | default 100.00 |
| `min_passing_grade` | decimal(5,2) | default 50.00 |
| `letter_grade` | varchar(255) | optional |
| `gpa_value` | decimal(3,2) | optional |
| `grade_type` | varchar(255) |  |
| `assessment_type` | enum('quiz','assignment','project','exam','homework','participation') |  |
| `assessment_date` | date |  |
| `grading_period_start` | date | optional |
| `grading_period_end` | date | optional |
| `academic_year` | varchar(255) |  |
| `semester` | varchar(255) | optional |
| `is_final` | tinyint(1) | default 0 |
| `is_published` | tinyint(1) | default 0 |
| `remarks` | text | optional |
| `improvement_areas` | text | optional |
| `strengths` | text | optional |
| `supporting_document` | varchar(255) | optional |
| `graded_by` | bigint | → `users` |
| `verified_by` | bigint | optional, → `users` |
| `verified_at` | timestamp | optional |
| `deleted_at` | timestamp | optional |

### `assessment_topics` — 9 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `subject_id` | bigint | → `subjects` |
| `class_level` | tinyint |  |
| `term_number` | tinyint |  |
| `name` | varchar(160) |  |
| `sort_order` | smallint | default 0 |

### `topic_scores` — 35 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `topic_id` | bigint | → `assessment_topics` |
| `student_id` | bigint | → `students` |
| `class_id` | bigint |  |
| `term_id` | bigint | → `terms` |
| `score` | tinyint |  |
| `entered_by` | bigint | optional |

### `learner_projects` — 81 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `class_id` | bigint | optional |
| `cohort_year` | varchar(9) |  |
| `theme` | varchar(255) | optional |
| `title` | varchar(255) | optional |
| `group_name` | varchar(120) | optional |
| `supervisor_id` | bigint | optional |
| `stage` | varchar(20) | default not_started |
| `phase_scores` | json | optional |
| `achievement` | decimal(5,2) | optional |
| `notes` | text | optional |
| `assessed_at` | timestamp | optional |
| `updated_by` | bigint | optional |

## Report cards

### `report_card_issues` — 2 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `term_id` | bigint | → `terms` |
| `code` | varchar(24) | unique |
| `summary` | json |  |
| `issued_by` | bigint | optional, → `users` |
| `issued_at` | timestamp |  |

### `report_card_remarks` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `term_id` | bigint | → `terms` |
| `class_teacher_comment` | text | optional |
| `head_teacher_comment` | text | optional |
| `conduct` | varchar(60) | optional |
| `updated_by` | bigint | optional, → `users` |

### `report_templates` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `user_id` | bigint | → `users` |
| `name` | varchar(255) |  |
| `type` | varchar(255) |  |
| `group_by` | varchar(255) |  |
| `metrics` | longtext |  |
| `filters` | longtext | optional |

### `reports` — 39 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `user_id` | bigint |  |
| `type` | varchar(255) |  |
| `filters` | longtext |  |
| `export_format` | varchar(255) | optional |
| `file_path` | varchar(255) | optional |
| `status` | enum('pending','generated','failed') | default pending |
| `generated_at` | timestamp | optional |

## Attendance

### `attendance` — 470 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `class_id` | bigint | → `classes` |
| `teacher_id` | bigint | → `teachers` |
| `date` | date |  |
| `check_in_time` | time | optional |
| `check_out_time` | time | optional |
| `status` | enum('present','absent','late','excused','half_day') | default present |
| `remarks` | varchar(255) | optional |
| `absence_reason` | varchar(255) | optional |
| `is_approved` | tinyint(1) | default 1 |
| `supporting_document` | varchar(255) | optional |
| `session` | enum('morning','afternoon','full_day') | default full_day |
| `marked_by` | bigint | → `users` |
| `updated_by` | bigint | optional, → `users` |
| `deleted_at` | timestamp | optional |

### `attendance_check_ins` — 1 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `attendance_plan_id` | bigint | → `attendance_plans` |
| `student_id` | bigint | → `students` |
| `check_in_date` | date |  |
| `check_in_time` | time | optional |
| `status` | enum('present','absent','late','excused') |  |
| `reason_for_absence` | text | optional |
| `follow_up_action` | enum('none','parent_call','home_visit','counseling','meeting','support_services') | default none |
| `notes` | text | optional |
| `checked_by` | bigint | → `users` |
| `parent_notified` | tinyint(1) | default 0 |
| `notification_method` | enum('phone','email','sms','app') | optional |
| `notification_time` | timestamp | optional |

### `attendance_plans` — 1 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `current_attendance_rate` | decimal(5,2) |  |
| `target_attendance_rate` | decimal(5,2) |  |
| `plan_type` | enum('improvement','monitoring','intervention','reintegration','early_warning') |  |
| `issues_identified` | text |  |
| `strategies` | longtext | optional |
| `support_required` | longtext | optional |
| `parent_contacted` | tinyint(1) | default 0 |
| `contact_method` | enum('phone','email','meeting','home_visit','letter') | optional |
| `contact_date` | date | optional |
| `follow_up_required` | tinyint(1) | default 1 |
| `next_review_date` | date |  |
| `status` | enum('active','completed','paused','cancelled') | default active |
| `progress_notes` | text | optional |
| `start_date` | date |  |
| `end_date` | date | optional |
| `created_by` | bigint | → `users` |
| `updated_by` | bigint | optional, → `users` |

## Duty roster

See [25](25-duty-roster.md). Added 2026-12-16.

### `duty_types` — 1 row

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `name` | varchar(60) | unique per school |
| `rotation` | varchar(12) | `weekly` (Mon–Fri) or `weekend` (Sat–Sun), default weekly |
| `per_turn` | tinyint | teachers each turn, default 2 |
| `has_report` | tinyint(1) | default 1 |
| `is_active` | tinyint(1) | default 1 |
| `sort_order` | smallint | default 0 |

### `duty_assignments` — 26 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `duty_type_id` | bigint | → `duty_types` |
| `term_id` | bigint | optional, → `terms` |
| `starts_on` | date | first day of the turn |
| `ends_on` | date | last day of the turn |
| `teacher_id` | bigint | → `teachers` |
| `position` | tinyint | 1 = lead, default 1 |
| `created_by` | bigint | optional, → `users` |

Unique: `duty_type_id` + `starts_on` + `teacher_id`.

### `duty_reports` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `duty_type_id` | bigint | → `duty_types` |
| `term_id` | bigint | optional, → `terms` |
| `report_date` | date | unique per duty |
| `status` | varchar(10) | `draft` or `submitted`, default draft |
| `data` | json | optional: assembly time and leader, prefects, late-comer action, sick bay, visitors, grounds ratings, what needs fixing, staff absent, remarks, handover |
| `incidents` | json | optional: list of {what, who, action, urgent} |
| `needs_head` | tinyint(1) | default 0; set when an incident is marked urgent |
| `written_by` | bigint | optional, → `users` |
| `submitted_at` | timestamp | optional |
| `seen_by` | bigint | optional, → `users` |
| `seen_at` | timestamp | optional |

## Interventions

### `academic_interventions` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `student_id` | bigint | → `students` |
| `intervention_type` | varchar(255) |  |
| `priority_level` | enum('low','medium','high','critical') | default medium |
| `status` | enum('planned','active','completed','cancelled','on_hold') | default planned |
| `identified_issues` | text |  |
| `affected_subjects` | longtext | optional |
| `current_performance` | decimal(5,2) | optional |
| `target_performance` | decimal(5,2) | optional |
| `intervention_description` | text |  |
| `strategies` | longtext | optional |
| `resources_needed` | longtext | optional |
| `stakeholders` | longtext | optional |
| `start_date` | date |  |
| `expected_end_date` | date |  |
| `actual_end_date` | date | optional |
| `milestone_dates` | longtext | optional |
| `progress_notes` | text | optional |
| `progress_percentage` | decimal(5,2) | default 0.00 |
| `progress_history` | longtext | optional |
| `final_performance` | decimal(5,2) | optional |
| `outcome_notes` | text | optional |
| `success_level` | enum('unsuccessful','partially_successful','successful','highly_successful') | optional |
| `created_by` | bigint | → `users` |
| `assigned_to` | bigint | optional, → `users` |
| `last_reviewed_at` | timestamp | optional |
| `last_reviewed_by` | bigint | optional, → `users` |

### `intervention_progress_logs` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `intervention_id` | bigint | → `academic_interventions` |
| `log_date` | date |  |
| `log_type` | enum('progress_update','milestone_reached','strategy_change','resource_added','review_meeting','other') |  |
| `notes` | text |  |
| `performance_score` | decimal(5,2) | optional |
| `data` | longtext | optional |
| `logged_by` | bigint | → `users` |

## Users, roles, audit (simplified on desktop)

### `users` — 152 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `name` | varchar(255) |  |
| `gender` | varchar(255) | optional |
| `phone_number` | varchar(255) | optional |
| `date_of_birth` | date | optional |
| `address` | text | optional |
| `is_teacher` | tinyint(1) | default 0 |
| `teacher_id` | bigint | optional, → `teachers` |
| `username` | varchar(255) | unique, optional |
| `email` | varchar(255) | unique |
| `is_developer` | tinyint(1) | default 0 |
| `status` | varchar(255) | default active |
| `password` | varchar(255) |  |
| `role` | varchar(100) | default teacher |
| `email_verified_at` | timestamp | optional |
| `last_login_ip` | varchar(45) | optional |
| `last_active_at` | timestamp | optional |
| `locked_at` | timestamp | optional |
| `lock_reason` | varchar(255) | optional |
| `remember_token` | varchar(100) | optional |
| `deleted_at` | timestamp | optional |
| `deactivated_at` | timestamp | optional |
| `login_count` | int | default 0 |
| `expires_at` | timestamp | optional |

### `roles` — 12 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `created_by` | bigint | optional, → `users` |
| `name` | varchar(255) |  |
| `guard_name` | varchar(255) |  |

### `permissions` — 93 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `name` | varchar(255) |  |
| `guard_name` | varchar(255) |  |

### `model_has_roles` — 115 rows

| Column | Type | Notes |
|---|---|---|
| `role_id` | bigint | primary key, → `roles` |
| `model_type` | varchar(255) | primary key |
| `model_id` | bigint | primary key |

### `role_has_permissions` — 346 rows

| Column | Type | Notes |
|---|---|---|
| `permission_id` | bigint | primary key, → `permissions` |
| `role_id` | bigint | primary key, → `roles` |

### `model_has_permissions` — 0 rows

| Column | Type | Notes |
|---|---|---|
| `permission_id` | bigint | primary key, → `permissions` |
| `model_type` | varchar(255) | primary key |
| `model_id` | bigint | primary key |

### `activity_log` — 11,365 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `log_name` | varchar(255) | optional |
| `description` | text |  |
| `subject_type` | varchar(255) | optional |
| `event` | varchar(255) | optional |
| `subject_id` | bigint | optional |
| `causer_type` | varchar(255) | optional |
| `causer_id` | bigint | optional |
| `properties` | longtext | optional |
| `batch_uuid` | char(36) | optional |

### `notifications` — 858 rows

| Column | Type | Notes |
|---|---|---|
| `id` | varchar(36) | primary key |
| `type` | varchar(255) |  |
| `data` | longtext |  |
| `read_at` | timestamp | optional |
| `notifiable_id` | bigint |  |
| `notifiable_type` | varchar(255) |  |
| `is_read` | tinyint(1) | default 0 |
| `dedupe_id` | varchar(32) | optional |

### `invitations` — 8 rows

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | primary key |
| `teacher_id` | bigint | optional, → `teachers` |
| `email` | varchar(255) |  |
| `token` | varchar(255) | unique |
| `expires_at` | timestamp | default CURRENT_TIMESTAMP |
| `accepted_at` | timestamp | optional |
| `role_id` | bigint | optional, → `roles` |
