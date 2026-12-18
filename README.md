# LeaveDesk: Leave Request & Approval Demo (Laravel 13)

> **Portfolio demo.** This is a showcase project by [Siap Studio](https://siap-studio.github.io), not a product for sale. All company names, people and data are fictional, and it is not affiliated with any employer or real HR product.

A small, complete leave module: employees apply for leave, managers approve or reject it, and balances update automatically. It shows how we structure a Laravel app: thin controllers, one service that owns the business rules, and tests for every rule.

![Tests](https://github.com/siap-studio/leave-desk/actions/workflows/tests.yml/badge.svg)

![Dashboard](docs/screenshots/02-dashboard.png)

## Features

**Employee**
- Dashboard with balance cards per leave type (available, used, pending, total incl. carry-forward)
- Apply for leave with a live summary: working days charged, a mini calendar showing which days count, and the balance left after the request
- Half-day leave (AM/PM) for single-day requests
- My requests: filter by status, see approver remarks, cancel pending or future approved leave (balance refunded)

**Manager**
- Approval queue for direct reports with clash detection (teammates already away on those dates) and balance after approval
- Approve with optional note, decline with required reason, quick-pick notes
- Team calendar (month view, approved vs pending, holidays, weekends)
- Team balance overview with low-balance highlighting

**HR Admin**
- Can approve anyone's leave (except their own) and sees all departments

**Business rules (in `app/Services/LeaveService.php`)**
- Balance check counts pending requests, so staff can't over-book
- Overlapping requests are blocked
- Minimum notice per leave type (e.g. Annual Leave needs 3 days' notice)
- Reason required for some types (Emergency, Unpaid)
- Nobody approves their own leave; only the direct manager or HR can decide
- A decided request can't be decided again; cancel refunds approved days
- Leave crossing into a new year must be split (balances are per year)

## Tech
Laravel 13 · PHP 8.3 · SQLite (works with MySQL too) · Blade · Bootstrap 5 grid/modals with a custom design system (`public/css/leavedesk.css`, Plus Jakarta Sans, bundled locally, no build step) · PHPUnit

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000 and click any demo account on the login page. Password for all accounts: `password`.

| Role | Email |
|---|---|
| HR Admin | hr@leavedesk.test |
| Manager (Engineering) | manager@leavedesk.test |
| Manager (Operations) | ops.manager@leavedesk.test |
| Employee | employee@leavedesk.test |

Seed data is generated relative to today, so there are always past decisions, pending approvals and upcoming leave. Re-seed any time with `php artisan migrate:fresh --seed`.

## Tests

```bash
php artisan test
```

19 tests cover working-day counting, half days, balance limits, overlap, notice period, approval permissions, reject/cancel flows and that every page renders per role.

## Project structure

```
app/
  Casts/DateOnly.php              stores pure dates as Y-m-d
  Enums/LeaveStatus.php, Role.php
  Services/WorkingDayCalculator.php   weekends + public holidays + half days
  Services/LeaveService.php           all leave rules (apply, approve, reject, cancel)
  Http/Controllers/                   thin controllers calling the service
database/seeders/DatabaseSeeder.php   fictional company, people, holidays, requests
resources/views/                      Blade + Bootstrap UI
tests/                                feature + unit tests
```

## Screenshots

| | |
|---|---|
| ![Login](docs/screenshots/01-login.png) | ![Apply](docs/screenshots/03-apply.png) |
| ![Approvals](docs/screenshots/05-approvals.png) | ![Reject](docs/screenshots/06-reject-modal.png) |
| ![Team calendar](docs/screenshots/07-team-calendar.png) | ![HR balances](docs/screenshots/08-hr-balances.png) |
| ![My requests](docs/screenshots/04-my-requests.png) | ![Mobile](docs/screenshots/09-mobile-dashboard.png) |

## Licence

MIT. Feel free to read and learn from the code.

## Ideas for next steps
- Email/WhatsApp notification on apply and decision (Laravel Notifications + queue)
- Attachment upload for medical leave
- Year-end carry-forward job (scheduled command)
- REST API for a mobile app (Sanctum)
