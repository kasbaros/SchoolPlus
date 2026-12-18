# 41 · Dashboard, notifications, search, interventions and texting

The landing page, the in-app notices the system sends, global search, academic interventions and how texts go out.

Main code: dashboard view `resources/views/content/dashboard/dashboards-analytics.blade.php` (opened from `/` via `/partials/school-partials`), `Api\DashboardWidgetsController`, `NotificationController`, `search\SearchController`, `InterventionController`, `app/Services/SMS/SMSService.php`, `app/Support/PhoneNumber.php`.

---

## 1. Dashboard — `/`

Header: eyebrow today's date ("Wednesday, 16 December 2026"), title "Good morning, Jane", lede the school's name.

Sections, top to bottom:

| Section | Contents |
|---|---|
| Fee collection | Collected and still owed this term (UGX), % collected; **How old the balances are** (the aged receivables buckets from [guide 14](14-financial-reports.md)) |
| Attendance | Today's registers and a small calendar of the term's attendance |
| Enrolment by class | Students per class |
| Recent payments | The latest payments (student, amount, reference, when), loaded from `/api/fees/recent-payments` (needs a signed-in user; always the user's own school) |
| Staff & departments | Teaching staff count, qualifications, experience, departments |
| Shortcuts | Quick links to the most-used pages |

Dashboard data feeds (`/api/fees/...`): collection trend, discount impact, payment methods, recent payments, term comparison.

## 2. Notifications — `/notifications`

- In-app notices (Laravel database notifications, `notifications` table) for: term switch-over problems ("No Terms Defined", "Fee Structure Duplication Failed", "Re-onboarding Required"), next-year terms created, unconfirmed fees billed, bulk payment upload finished (with failed rows), and similar.
- The admin also gets the same by email; repeats are suppressed if an identical notice was sent recently.
- The page lists them by period (today, this week…), with mark read/unread and mark all read.

## 3. Global search — `/search`

The header search box finds students (name, code, old code), classes and pages, and jumps to them. Pages can also be found from the side menu's "Search all pages".

## 4. Academic interventions — `/interventions`

Plans for students who are struggling academically (similar in shape to attendance plans): created from the student profile (`/students/{id}/intervention`), with progress updates, status changes and completion. The interventions page lists them with analytics (success rate, average improvement, average duration) and a report. Tables `academic_interventions` and `intervention_progress_logs` are empty on the development copy.

## 5. Texting guardians

1. One service, `SMSService`, used by: attendance (newly absent), student and bulk contact, staff set-up heads-ups.
2. The driver is set by `SMS_DRIVER`: `log` (writes to the log, sends nothing), `twilio`, `array`. Contact options are hidden unless a real driver with credentials is connected.
3. Phone numbers: a local number (07XX XXX XXX) becomes +256 7XX XXX XXX; the country code comes from `SMS_COUNTRY_CODE` (default 256). `PhoneNumber` also builds WhatsApp links.
4. Message templates with placeholders (`getTemplates`, `processTemplate`).

## 6. Compare with the desktop app

- [ ] What does the desktop app's home screen show? Is fee collection with ageing on it?
- [ ] Does the app notify someone when automatic work fails (billing, copying fees)?
- [ ] Is there one search box for students and pages?
- [ ] How does the desktop app send texts (gateway, modem, none)? Are numbers normalised to +256?
