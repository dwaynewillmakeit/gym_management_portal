# Progress

_Last updated: 2026-12-02_

## Current focus

| | |
|---|---|
| MVP | 01 — Membership management (next) |
| Feature | Membership plans, memberships, upfront payments, receipts |
| Current increment | Not started: write `docs/features/01-membership-management.md` |
| Status | MVP 00 complete; MVP 01 not started |

## Completed

- Phase 0 (safety net), Phase 1 (authorization and security), Phase 2 (Laravel 12 / Livewire 3.8
  upgrade and cleanup). Unreleased, on `feature/gym-app-improvements`. See [roadmap.md](roadmap.md).
- **MVP 00 — Project foundation** (2026-12-02): repository inspected; baseline tests run;
  `AGENTS.md`, `docs/roadmap.md`, `docs/progress.md`, `docs/decisions.md` and
  `docs/features/` (template) created. No application code changed.

### Implementation baseline (as inspected)

| Area | Current state |
|---|---|
| Routes (`routes/web.php`, `auth.php`) | `/` dashboard, `/clients`, `/clients/create`, `/clients/{client}`, `/clients/{client}/edit`, `/users`, `/roles`, `/change-password`, `login`/`logout`. All staff routes use `auth` + `can:` (except dashboard and change-password, which need only `auth`). `routes/api.php` empty |
| Models | `User` (HasRoles, `is_active`), `Client` (hasMany progress reports, payment records), `PaymentRecord` (soft deletes), `ProgressReport` (soft deletes); all use `HasAuditColumns` |
| Tables | `users`, `clients` (measurements `bmi/bone/muscle/fat/water` as strings, `email` required unique, `target_areas` string), `progress_reports` (`weight/waist/thigh/leg/arm/bust` as strings), `payment_records` (`date_paid`, `period_start`, `period_end`, `amount decimal(10,2)`), spatie permission tables, `password_resets`, `failed_jobs`, `personal_access_tokens` |
| Livewire | `Dashboard`, `Client\{All,Create,Show,Payment}`, `ProgressReport\Show`, `Payment\All` (embedded in dashboard), `User\All`, `Role\All`, `Auth\ChangePassword`; Forms: `ClientForm`, `PaymentForm`, `ProgressReportForm`, `UserForm` |
| Policies | `ClientPolicy`, `PaymentRecordPolicy`, `ProgressReportPolicy`, `UserPolicy`, `RolePolicy`; `Gate::before` for `Admin` |
| Permissions (16) | view/add/edit clients; view/add/edit/delete progress reports; view/add/edit/delete payment records; view/add/edit user accounts; assign roles; manage roles |
| Layouts | `layouts/app` → `contentNavbarLayout` → `commonMaster`; sections for menu, navbar, footer, scripts; JSON menu `resources/menu/verticalMenu.json` |
| Scheduler / queue / mail | Scheduler empty, no jobs, no mail sending |
| Assets | Laravel Mix; `public/assets/{js,css,vendor}` built locally and git-ignored |
| Deployment | `deploy.sh` (maintenance mode, ff-only pull of `origin/main`, composer, migrate, `PermissionSeeder`, caches); guide in `deployment.md` |
| Tests | 12 test files: Auth, 8 Authorization files, Seeder, Smoke, 1 Unit example |

## Verification

| Check | Result | Scope or limitation |
|---|---|---|
| `php -v` | PHP 8.2.12 (CLI, Windows) | Local machine only |
| `php artisan --version` | Laravel Framework 12.75.0 | |
| `vendor/bin/phpunit --version` | PHPUnit 11.5.58 | |
| `composer.lock` | livewire/livewire 3.8.12, spatie/laravel-permission 6.25.0 | |
| `php artisan test` | **70 passed, 0 failed, 0 skipped** (171 assertions, ~5 s) | In-memory SQLite; MySQL-specific behaviour not exercised |
| Working tree | Clean before MVP 00 | |
| `npm run prod` | Not run | Asset build not part of this milestone; Node 22.14.0 is installed |
| Browser / manual check | Not run | No functional change in this milestone |
| `deploy.sh` | Not run | Requires the Hostinger server |

## Outstanding

Existing issues found during inspection (not fixed in MVP 00; schedule into the relevant MVP):

1. **Logo filename case**: views reference `assets/img/avatars/logo.jpg` but the tracked file is
   `logo.JPG`. Works on Windows; will 404 on Hostinger's case-sensitive Linux filesystem.
   Small fix, suggest MVP 15 or earlier with user approval.
2. `config/app.php` timezone is `UTC`; membership dates need the Jamaican local date (decisions R1).
   Resolve in MVP 01.
3. Menu (`verticalMenu.json`) is not permission-aware: staff see links that return 403. MVP 15.
   Menu label typo "Change You Password".
4. Dashboard (`/`) has no permission of its own; any active staff user sees client counts.
   Payment figures are already gated. MVP 15.
5. Measurements stored as strings on `clients` and `progress_reports`; `clients.email` required and
   unique; no client status or soft deletes. MVP 02.
6. Payment records have no method, reference or membership link. MVP 01.
7. `docs/01-technical-specification.md` and `02-review-findings.md` describe the Laravel 9 /
   Livewire 2 app; `deployment.md` says the scheduler cron is "Phase 3". Historical; update
   deployment notes when the scheduler is introduced.
8. `docker-compose.yml` / `docker/` (Sail, PHP 8.1) are stale and cannot run Laravel 12.
9. `phpunit.xml` references the PHPUnit 10.5 schema while PHPUnit 11 is installed (no failures).
10. `deploy.sh` deploys `origin/main`; the release branch must be merged to `main` at MVP 17.
11. Untracked empty directory `app/Livewire/Expense/` exists locally (not in git).
12. Operational items from the old roadmap still open: staging subdomain, moving the app out of
    `public_html`, scheduler cron, application backups. MVP 17.

## Blockers

None for MVP 01 specification. MVP 01 implementation needs answers (or approved defaults) for
decisions O12, O13, O15, O16 and the timezone (R1); O2 and O11 affect plan types and refunds.
See [decisions.md](decisions.md).

## Next action

Start **MVP 01 — Membership management**:
1. Create `docs/features/01-membership-management.md` from the template in
   [features/README.md](features/README.md): plans (daily/weekly/monthly), memberships with
   staff-chosen start date, full upfront payment, derived status, PDF receipt with optional email,
   and how existing `payment_records` are linked/backfilled without data loss.
2. Ask the product owner to settle O12, O13, O15, O16 and the timezone, or approve documented defaults.
3. Implement increment 1: `membership_plans` migration, model, policy, permissions in
   `PermissionSeeder`, Livewire CRUD page with `can:` route and menu entry, feature tests.

## Repository state

- Branch: `feature/gym-app-improvements`, HEAD `dc02149` (Phase 2 docs). Not pushed or merged by MVP 00.
- MVP 00 changes (uncommitted): new `AGENTS.md`, `docs/roadmap.md`, `docs/progress.md`,
  `docs/decisions.md`, `docs/features/README.md`; `docs/README.md` index updated.
- No application code, config, migrations or tests changed.
