# SchoolPlus

School management software for fees, students and academics. One installation serves many schools: every record belongs to a school, and each user only sees their own school's data.

SchoolPlus covers the whole school year. It handles fee structures and collections, promotions and stream moves, exams and report cards, and simple accounting with financial-aid tracking.

> **Status:** personal project. It began as the v1 SchoolPlus codebase and is now a playground for redesigns and new modules. It does not track any production system.

---

## Contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [Configuration](#configuration)
- [Everyday commands](#everyday-commands)
- [Project layout](#project-layout)
- [Documentation](#documentation)
- [Credits](#credits)

---

## Features

### Students
- **Students hub.** Profiles with a fee statement, payments, subjects, results and history. **Mass edit** updates many students at once.
- **Promotions.** A guided flow (plan → review → confirm) moves a class to the next level. Exit classes (P7, S4, S6) can be marked as **finished**. Every run is saved in a history and the latest run can be undone.
- **Stream moves.** Move one student or a whole group to another stream of the same level, with a reason. Subjects follow the student and fee records are left alone. The latest move can be undone.
- **Attendance.** Daily check-in, marking by class, and attendance plans.

### Academics
- Classes, streams, departments and teachers.
- **Subjects.** Compulsory subjects, electives and subject combinations, plus a log of subject changes.
- **Exams and results.** Grading scales, results entry and printable report cards.
- **School calendar.** Academic years and terms. The active term drives all fee calculations.

### Finance
- **Fee structures.** Fees per class and term, and a sync tool that pushes structure changes to students.
- **Fee collection.** A ledger per student (term fees, carry-forwards between terms, payments), payment plans and bulk fee adjustments.
- **Accounting.** Cash receipts book, journal, account ledger, trial balance and chart of accounts.
- **Financial aid.** Sponsors, aid programmes and awards, with sponsor totals kept in step with payouts and a sponsor utilisation report.
- **Reports.** Collection summary, aged receivables, breakdown by fee type and payment history. Exports to Excel and PDF.
- **Fee audit.** Artisan commands that find and fix ledger inconsistencies (see [`FEES_AUDIT_SYSTEM.md`](FEES_AUDIT_SYSTEM.md)).

### Access and security
- Roles and permissions (Spatie Laravel Permission). A legacy `role` column is used as a fallback.
- Two-factor sign-in, by email code or authenticator app (TOTP).
- Audit trail of user actions (Spatie Activitylog).
- An optional read-only mode that keeps the data viewable but blocks changes.

---

## Tech stack

| Layer | What is used |
|---|---|
| Language and framework | PHP 8.3, Laravel 10 |
| UI | Blade with Bootstrap 5, Livewire 3 on some screens. The admin layout is based on the Sneat template. |
| Assets | Laravel Mix (webpack), Sass, jQuery, DataTables, ApexCharts and ECharts |
| Data | MySQL or MariaDB |
| Cache and queues | Redis, with Laravel Horizon to watch the queues |
| Runtime | `php artisan serve` for development, Laravel Octane on RoadRunner for production-like runs |
| Auth and APIs | Sanctum, Passport, Google2FA |
| Exports | Laravel Excel, DomPDF, Browsershot |

---

## Getting started

### Requirements
- PHP 8.3 with the `gd`, `pdo_mysql`, `redis` and `http` extensions
- Composer 2
- Node.js and npm
- MySQL 8 or MariaDB 10.6+
- Redis

### Install

```bash
git clone git@github.com:kasbaros/SchoolPlus.git
cd SchoolPlus
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your database and Redis details (see [Configuration](#configuration)), then:

```bash
php artisan migrate
php artisan db:seed
npm run dev
php artisan serve
```

Then open <http://localhost:8000>.

`db:seed` runs `SchoolSeeder`, which loads the roles and permissions and creates some demo schools with an admin user for each. **Change those accounts' passwords** before you use the app anywhere other than your own machine.

### Background workers

Bulk payments, fee audits and similar heavy tasks run on the queue:

```bash
php artisan queue:work
```

Or, to get the Horizon dashboard as well:

```bash
php artisan horizon
```

### Docker

`docker/` has a Dockerfile (PHP-FPM, nginx and supervisor) and a `docker-compose.yml`. The database service is commented out; uncomment it to run everything locally.

---

## Configuration

These `.env` settings matter most. `.env.example` has the full list.

| Variable | Purpose |
|---|---|
| `DB_*` | Database connection |
| `REDIS_*`, `CACHE_DRIVER`, `QUEUE_CONNECTION` | Cache and queue backend |
| `MAIL_*` | Mail for two-factor codes, invitations and notices |
| `TERM_TRANSITION_GRACE_PERIOD_DAYS` | How long after a term ends its balances are still treated as current |
| `SMS_DRIVER`, `TWILIO_*` | SMS notifications (optional) |
| `READ_ONLY_MODE` | `true` makes the app view-only. `READ_ONLY_MODE_MESSAGE` is the banner text users see. |
| `DEVELOPER_EMAIL` | Who can open the developer monitoring dashboard |

Settings for the fee audit live in `config/fees-audit.php`.

> Never commit a real `.env`. It is in `.gitignore`.

---

## Everyday commands

```bash
npm run dev            # build assets once
npm run watch          # rebuild assets on change
npm run prod           # production build

./vendor/bin/pint      # format PHP code

php artisan permission:cache-reset   # after changing roles or permissions
php artisan view:clear               # after editing Blade views, if a change does not show

# Fee audit
php artisan fees:audit --current-term-only --export=json
php artisan fees:fix-term-balances --dry-run
php artisan fees:auto-fix-from-audit
```

---

## Project layout

```
app/
  Http/Controllers/
    others/                 most screens: students, fees, payments, classes, terms…
    authentications/        sign-in, registration, two-factor
    roles_and_permissions/  roles and permissions
    Api/                    REST endpoints
  Services/                 business logic, one folder per area (fees/, students/,
                            promotions/, Financial/, term/, reports/…)
  Jobs/                     queued work (bulk payments, audits, balance fixes)
  Models/                   Eloquent models; most use the SchoolScope global scope
resources/
  views/content/            Blade pages, grouped by module
  views/components/sp/      shared UI components (page header, boxes, empty states)
  menu/verticalMenu.json    side menu
routes/
  web.php, api.php, migration.php
docs/                       design notes and reports
```

**Multi-school data.** Models that belong to a school use the `SchoolScope` global scope, and the `SetSchoolScope` middleware sets the current school. Queries are filtered to that school automatically. Code that has to work across schools, such as console commands, calls `withoutGlobalScopes()` and filters by `school_id` itself.

---

## Documentation

| Document | What it covers |
|---|---|
| [`FEES_AUDIT_SYSTEM.md`](FEES_AUDIT_SYSTEM.md) | The fee audit and auto-fix commands |
| [`docs/v1-system-report.md`](docs/v1-system-report.md) | How each module works, with known issues |
| [`docs/roles_permissions.md`](docs/roles_permissions.md) | How roles and permissions are set up |
| [`docs/permissions_catalog.md`](docs/permissions_catalog.md) | Every permission and what it allows |
| [`docs/v2-promotions-report.md`](docs/v2-promotions-report.md) | The promotions redesign |
| [`docs/fees-module-investigation.md`](docs/fees-module-investigation.md) | Investigation into fee balance problems |
| [`CLAUDE.md`](CLAUDE.md) | Short guide to the codebase for AI coding assistants |

---

## Credits

- Built on [Laravel](https://laravel.com).
- Admin layout based on the free [Sneat Bootstrap 5 Laravel admin template](https://themeselection.com/item/sneat-free-bootstrap-html-laravel-admin-template/) by ThemeSelection (MIT licence).

## Licence

No licence has been chosen yet. Until one is added, all rights are reserved.
