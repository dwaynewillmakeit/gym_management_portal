# Implementation Progress

_Last updated: 2026-12-02_

## Current focus

- **MVP:** 03 — Financial management (next; **not started, awaiting authorization**)
- **Last completed:** MVP 02 — Client management and assessments
  ([spec](features/client-management-assessments.md))

## Completed

- **Phases 0–2** (unreleased, on `feature/gym-app-improvements`): safety net, authorization and
  security, Laravel 12 / Livewire 3.8 upgrade. See [roadmap.md](roadmap.md).
- **MVP 00 — Project foundation** (2026-12-02): `AGENTS.md`, roadmap, decisions, UI guidelines,
  feature template, verified baseline (70 tests, asset build).
- **MVP 01 — Membership management** (2026-12-02, commit `79b291e`): plans, purchase with full
  payment, renewal, cancellation, derived status, listing/details/overview, client integration,
  permission-aware menu, legacy payment backfill. See the [spec](features/membership-management.md).
- **MVP 02 — Client management and assessments** (2026-12-02). Details, files and tests in the
  [spec](features/client-management-assessments.md):
  1. Client record: email optional (unique when given); staff-set Active/Inactive status with
     who/when/reason; inactive hidden from client list (filter) and membership search; memberships
     can't be sold to inactive clients (R18).
  2. Assessments: `body_assessments` with the 11 measurements in fixed units (C26), `Metrics` as the
     single definition; profile section with initial vs latest, history, add/edit/delete; Add
     Client creates the initial assessment. Replaces the progress report section.
  3. `assessments:backfill-legacy` (dry run / `--execute`, idempotent, source checksum check,
     unconvertible values preserved and flagged).
  4. Client notes log with author/manager rules (C28, R19).
  5. Verification and docs.

## Verification (MVP 02)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **200 passed, 0 failed** (882 assertions) | In-memory SQLite. 155 at MVP 01; old progress report tests replaced by assessment tests |
| Assessment backfill | Automated: dry run unchanged, execute copies values, keeps unconvertible text, skips soft-deleted reports, idempotent, deleted migrated rows not recreated. Scratch DB: 15 created, 3 values flagged, re-run 0, source checksum equal | Not run on production data (MVP 17 rehearsal) |
| Manual UI check (built-in browser, scratch DB, desktop + 375 px) | Add Client form, profile assessments/notes/status, client list filter, inactive guard | One defect found and fixed (membership buttons in the Payments section for inactive clients). Tablet and non-Chromium browsers not checked |
| MySQL | Not verified (`->change()` migration, row locks) | Verify on staging in MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |
| Template preserved | Existing Sneat components only | Code review + browser check |

## Outstanding

1. **Logo filename case**: views use `logo.jpg`, tracked file is `logo.JPG`; 404 on Linux hosting.
   Small fix, needs approval (by MVP 17).
2. Older menu items have no `permission` key; slugs don't match route names; label typo
   "Change You Password". MVP 15.
3. Dashboard (`/`) has no permission of its own; its `Payment\All` widget lists all payments and its
   client totals include inactive clients. MVP 15.
4. UI inconsistencies on older screens (hard-coded `<title>`, "Admin" in navbar, two shells, mixed
   validation markup, `span.error` on the client form). Address only when the screen is touched.
5. `docs/01..03` are historical; `deployment.md` calls the scheduler cron "Phase 3".
6. `docker-compose.yml` / `docker/` stale. `phpunit.xml` references the PHPUnit 10.5 schema.
7. `deploy.sh` deploys `origin/main`; merge the release branch at MVP 17.
8. Untracked empty `app/Livewire/Expense/` exists locally.
9. Operational: staging subdomain, app outside `public_html`, scheduler cron, backups. MVP 17.
10. MVP 17 rehearsal on a production copy: review both backfill dry-run reports (payments C25,
    measurements R20) with staff; verify purchase concurrency and the `clients` column change on
    MySQL.
11. After release: assign membership and client-notes permissions to non-Admin roles (R14, R19).
12. A release after go-live: drop the legacy measurement columns on `clients` and the
    `progress_reports` table (R9), after confirming the backfill.
13. Deferred client clean-up: body type value `ecotomorph` typo, `target_areas` CSV, first/last name.

## Blockers

- MVP 03 depends on open decisions O1 (simple income/expense vs double-entry), O8 (product sales
  and inventory) and O3 (trainer pay tracking). See [decisions.md](decisions.md).

## Next action

1. When the user authorizes MVP 03: create `docs/features/financial-management.md` from the
   template (income = membership payments + other income, expenses by category, summaries;
   reuse `payment_records` and `Money`), and ask the product owner to settle O1, O8 and O3 before
   designing tables.

## Repository state

- Branch `feature/gym-app-improvements`. MVP 01 committed as `79b291e`. **MVP 02 uncommitted.**
  Not pushed.
- Pre-existing local items preserved: `.env` (not read), untracked empty `app/Livewire/Expense/`,
  compiled assets in `public/assets` (git-ignored).
