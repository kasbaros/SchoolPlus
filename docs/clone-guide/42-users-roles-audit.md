# 42 · Users, roles, permissions and audit trail (simplified for one school)

Who can use the app and what each person may do. Sign-in itself (passwords, two-step login, resets, invitations by link) is **out of scope** for this guide, as agreed. What's left is the part a single-school desktop app still needs if more than one person uses it.

Main code: `users\UserController`, `roles_and_permissions\RolesController`, `PermissionController`, `AuditTrailController`, `app/Services/audit/AuditTrail.php`, `database/seeders/ModulePermissionsSeeder.php`, Spatie Laravel Permission. Menu: **Settings → Users & access**.

---

## 1. Data

| Table | Purpose |
|---|---|
| `users` | Staff accounts: name, email, phone, a legacy `role` text column, active flag |
| `roles`, `permissions`, `role_has_permissions`, `model_has_roles`, `model_has_permissions` | Roles, their permissions and who has which role |
| `activity_log` | The audit trail: who did what to which record, with before/after details |

## 2. Rules

1. Permissions are named **"verb noun"** and grouped by module. The full list (`ModulePermissionsSeeder`):
   - **Students:** view, create, edit, delete, upload, deactivate, reactivate, promote, demote students; view student statements; view student contacts; contact parents; manage stream moves.
   - **Teachers / departments / classes:** view, create, edit, delete, deactivate teachers; view, manage departments; view, create, edit, delete, activate, deactivate classes.
   - **Subjects / exams / results:** view, create, edit, delete subjects; manage subject combinations; approve subject changes; view, manage exams; publish exam results; view results; enter marks; view report cards; grading scales.
   - **Interventions / attendance:** view, create, edit, complete interventions; view, mark attendance; view, create, edit attendance plans.
   - **Calendar:** view, create, edit terms; reonboard school; view, close academic years.
   - **Fees:** view, manage fees; collect payments; upload bulk payments; manage fee adjustments; view, create, edit fee structures; view, create payment plans; view reports; view, print, cancel receipts.
   - **Accounting / aid:** view, manage accounting; view, manage, disburse financial aid.
   - **Settings / users / roles / audit:** edit school settings; view, create, edit, delete, invite, deactivate, reactivate users; view, create, edit, delete, assign, manage roles; view activity logs.
2. Roles are sets of permissions, named by the school (seen: admin, Head Teacher, Bursar, Class teacher, Director of Studies, Head of Academics). Typical defaults: bursars get fees, receipts (view, print, cancel) and payments; the head teacher views and prints receipts; the DOS approves subject changes.
3. **Admin passes every check.** Pages and buttons a person can't use are hidden; routes are guarded too.
4. Permission checks fall back to the legacy `users.role` text when no role is assigned (a transition aid; don't copy it).
5. Users are deactivated, not deleted, when they have history. A role can be changed per user.
6. **Audit trail:** important actions are recorded with who, when, what and details, e.g. "applied a fee adjustment" with amount, type and balance after; deactivations; receipt cancellations; plan changes. The page lists them with filters (module, person, date).

## 3. Pages

| Page | Address | Contents |
|---|---|---|
| Users | `/users` | Staff list with role and status; add a person (name, email, phone, role), change role, deactivate/activate. |
| Roles | `/roles` | Roles with their permissions grouped by module; create, edit, delete; assign roles to users. |
| Permissions | `/permissions` | The full permission list (read-only reference). |
| Audit trail | `/audit-trail` | Every recorded action, filterable. |

## 4. Known gaps

- **API keys (since 2026-12-16).** The bank's routes (student lookup, payment update, school list) need the partner key in an `X-Api-Key` header or as a Bearer token, once `PARTNER_API_KEY` is set; until then they stay open and log a warning. The V1 data export needs `MIGRATION_API_KEY` and is switched off while it is unset. Fee posting and recent payments need a signed-in user, and recent payments only ever show that user's own school. Still to do: set the partner key and give it to MSACCO.
- No standard "Teacher" role exists for legacy teacher accounts.

## 5. Compare with the desktop app

- [ ] Does the desktop app have more than one user? If so, are permissions per module ("collect payments", "cancel receipts", "enter marks")?
- [ ] Is there an audit trail of money-changing actions?
- [ ] Is cancelling receipts or adjusting fees limited to certain people?
