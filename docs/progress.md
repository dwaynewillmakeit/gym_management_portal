# Implementation Progress

_Last updated: 2026-12-02_

## Current focus

- **MVP:** 02 — Client management and assessments (next; **not started, awaiting authorization**)
- **Last completed:** MVP 01 — Membership management ([spec](features/membership-management.md))
- **Legacy overlaps:** confirmed: reported and left unlinked (C25 in [decisions.md](decisions.md)).

## Completed

- **Phases 0–2** (unreleased, on `feature/gym-app-improvements`): safety net, authorization and
  security, Laravel 12 / Livewire 3.8 upgrade. See [roadmap.md](roadmap.md).
- **MVP 00 — Project foundation** (2026-12-02): `AGENTS.md`, roadmap, decisions, UI guidelines,
  feature template, verified baseline (70 tests, asset build).
- **MVP 01 — Membership management** (2026-12-02). All ten increments; details, files and tests in
  the [spec](features/membership-management.md):
  1. Plans (CRUD, activate/deactivate, no deletion).
  2. Domain: memberships with price/plan snapshots, derived status, period calculator,
     business date, `DateOnly` cast, integer-cents `Money`, legacy backfill command.
  3. Purchase (atomic membership + full payment, idempotency key, overlap check under row lock).
  4. Renewal (new record, default start the day after the current one ends).
  5. Cancellation with reason; linked payments locked; old "Record Payment" replaced (C22).
  6. Membership listing (search, plan/status/date filters, sort, pagination) and details page.
  7. Client profile membership section; client list status/plan/expiry columns, filter, quick actions.
  8. Overview (client status counts, sales this month, permission-gated income, expiring list, by plan).
  9. Permission-aware Memberships menu group.
  10. Verification and documentation.

## Verification (MVP 01)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **155 passed, 0 failed** (673 assertions, ~9 s) | In-memory SQLite. Up from 70 at baseline; new tests in `tests/Feature/Memberships/`, `tests/Unit/MembershipPeriodTest.php`, `tests/Unit/MoneyTest.php`; `PaymentAuthorizationTest` and `SmokeTest` updated |
| Legacy backfill | Dry run changes nothing; execute creates legacy memberships with payment totals unchanged; re-run creates none; overlaps reported (automated). Manual re-run on scratch DB: 9/9 linked, 0 eligible, totals equal | Not run on production data (rehearse on a production copy in MVP 17) |
| Manual UI check (built-in browser, local server on a scratch SQLite DB with sample data, desktop and 375 px mobile) | Plans, overview, listing, purchase (underpayment and overlap rejected, valid sale saved), details, cancellation, renewal pre-fill, client list, client profile. No horizontal page overflow on mobile | Two defects found and fixed: amounts shown as cents on SQLite (`Money::format`), timestamps shown in UTC. Tablet width and non-Chromium browsers not checked |
| Concurrency on MySQL (row locks, unique-index races) | **Not verified** | Logic covered on SQLite only; verify on MySQL staging in MVP 17 |
| `npm run prod` | Not re-run for MVP 01 | No files under `resources/assets` changed; only Blade views and menu JSON |
| Template preserved | Only existing Sneat classes/components used; no CSS/JS assets added | Code review + browser check |

## Outstanding

Carried over from MVP 00 (not fixed; schedule into the named MVP):

1. **Logo filename case**: views use `logo.jpg`, tracked file is `logo.JPG`; 404 on Linux hosting.
   Small fix, needs approval (by MVP 17).
2. Older menu items have no `permission` key; slugs don't match route names; label typo
   "Change You Password". MVP 15.
3. Dashboard (`/`) has no permission of its own; its `Payment\All` widget lists all payments,
   unchanged by MVP 01. MVP 15.
4. UI inconsistencies on older screens (hard-coded `<title>`, "Admin" in navbar, two shells, mixed
   validation markup). Address only when the screen is touched.
5. Measurements stored as strings; `clients.email` required and unique; no client status. MVP 02.
6. `docs/01..03` are historical; `deployment.md` calls the scheduler cron "Phase 3".
7. `docker-compose.yml` / `docker/` stale. `phpunit.xml` references the PHPUnit 10.5 schema.
8. `deploy.sh` deploys `origin/main`; merge the release branch at MVP 17.
9. Untracked empty `app/Livewire/Expense/` exists locally.
10. Operational: staging subdomain, app outside `public_html`, scheduler cron, backups. MVP 17.

From MVP 01:

11. On a production copy (MVP 17), review the backfill dry-run list of overlapping/invalid
    payments with staff; correct them and re-run. If there are very many, revisit C25.
12. Verify purchase concurrency and the backfill on MySQL staging with a production copy (MVP 17).
13. Assign membership permissions to non-Admin roles after release (R14).

## Blockers

- None for MVP 02 specification. MVP 02 depends on O9 (measurement units).

## Next action

1. When the user authorizes MVP 02: create `docs/features/client-management-assessments.md` from
   the template (client status, nullable email, notes, one numeric assessment history replacing
   string measurements and progress reports, data-preserving migration keeping old columns for a
   release, R9), and ask the product owner to settle O9 (kg/lb, cm/in).

## Repository state

- Branch `feature/gym-app-improvements`. MVP 00 doc completion and MVP 01 are committed on top of
  `274ef11`. Not pushed.
- Pre-existing local items preserved: `.env` (not read), untracked empty `app/Livewire/Expense/`,
  compiled assets in `public/assets` (git-ignored).
