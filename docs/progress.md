# Implementation Progress

_Last updated: 2026-12-02_

## Current focus

- **MVP:** 06 — Exercise catalogue (next; **not started, awaiting authorization**)
- **Last completed:** MVP 05 — Training groups ([spec](features/training-groups.md)), not yet
  committed

## Completed

- **Phases 0–2** (unreleased, on `feature/gym-app-improvements`): safety net, authorization and
  security, Laravel 12 / Livewire 3.8 upgrade. See [roadmap.md](roadmap.md).
- **MVP 00 — Project foundation** (2026-12-02): `AGENTS.md`, roadmap, decisions, UI guidelines,
  feature template, verified baseline (70 tests, asset build).
- **MVP 01 — Membership management** (2026-12-02, commit `79b291e`): plans, purchase with full
  payment, renewal, cancellation, derived status, listing/details/overview, client integration,
  permission-aware menu, legacy payment backfill. See the [spec](features/membership-management.md).
- **MVP 02 — Client management and assessments** (2026-12-02, commit `119de4c`). Details, files and tests in the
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
- **MVP 03 — Financial management** (2026-12-02, commit `8afe498`). Built on documented defaults
  because O1/O8/O3 were unresolved: single-entry (R21), no inventory (R22), pay as an expense
  (R23), permissions (R24), entry/category rules (R25). Details in the
  [spec](features/financial-management.md):
  1. Finance categories (income/expense) with starter list seeded by the migration; add, rename,
     deactivate; Categories page.
  2. Other income and expenses (`finance_transactions`): list with date/category/method/text
     filters and filtered total, add/edit modal, soft delete; one shared component for both types.
  3. Financial summary: income (membership payments + other income), expenses, net, breakdowns
     with share, last 6 months; period presets and custom range.
  4. Routes, permission-aware "Finance" menu, tests, docs.
- **MVP 04 — Trainer management** (2026-12-02, commit `ad662af`). Product owner settled O2–O5: PT
  billing deferred (C30), trainer pay as an expense only (C31), trainers see only assigned clients
  (C32), several trainers per client (C33). Smaller defaults R26–R28. Details in the
  [spec](features/trainer-management.md):
  1. `trainer_profiles` (one per staff user) and `client_trainer_assignments` (current while not
     ended; never deleted); `Trainer` role seeded with `view assigned clients`.
  2. Trainers page: onboarding from an existing staff account, edit, deactivate (ends current
     assignments), reactivate; trainer detail page with current and past clients.
  3. Client profile "Trainers" card: assign (several trainers), end with date and reason, history.
  4. Client list and profile limited to assigned clients for `view assigned clients`; trainer
     column and filter.
  5. Routes, permission-aware "Trainers" menu item, tests, docs.
- **MVP 05 — Training groups** (2026-12-02, uncommitted). Product owner rules: several trainers
  per group (C34), trainers see members of groups they lead (C35), clients in several groups
  (C36), optional capacity (C37). Defaults R29–R30. Details in the
  [spec](features/training-groups.md):
  1. `training_groups`, `training_group_members`, `training_group_trainers` (history kept, never
     deleted); permissions `view training groups`, `manage training groups`.
  2. Groups page (add/edit modal, deactivate/reactivate, "My Training Groups" for trainers) and
     group page (assign/remove trainers, search/add/remove members, capacity, history).
  3. Trainer visibility extended to members of active groups they lead; groups listed on the client
     profile and trainer page; deactivating a trainer also ends their group roles.
  4. Menu `permission` may be a list ("any of"); routes, tests, docs.

## Verification (MVP 05)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **285 passed, 0 failed** (1347 assertions) | In-memory SQLite. 262 at MVP 04 |
| Manual UI check (built-in browser, scratch DB) | Admin: create group with capacity, assign trainer, search/add members, full state. Trainer: empty "My Training Groups" before; after, client list shows group members plus individual client, group page and member profile open, other client 403. No server errors | Remove/end forms and deactivate dialog not clicked in browser (tested automatically). Mobile not re-checked |
| MySQL | Not verified | Staging in MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |
| Template preserved | Existing Sneat components only | Code review + browser check |

MVP 02–04 verification is recorded in their specs
([02](features/client-management-assessments.md), [03](features/financial-management.md),
[04](features/trainer-management.md)).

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
8. Untracked empty `app/Livewire/Expense/` exists locally (superseded by `app/Livewire/Finance/`;
   safe to delete with the user's OK).
9. Operational: staging subdomain, app outside `public_html`, scheduler cron, backups. MVP 17.
10. MVP 17 rehearsal on a production copy: review both backfill dry-run reports (payments C25,
    measurements R20) with staff; verify purchase concurrency and the `clients` column change on
    MySQL.
11. After release: assign membership, client-notes, finance and trainer permissions to non-Admin
    roles (R14, R19, R24, R27); decide which client-section permissions the Trainer role gets.
12. A release after go-live: drop the legacy measurement columns on `clients` and the
    `progress_reports` table (R9), after confirming the backfill.
13. Deferred client clean-up: body type value `ecotomorph` typo, `target_areas` CSV, first/last name.
14. Product owner to confirm MVP 03 assumptions R21 (single-entry), R22 (no inventory), R23 (pay as
    expense), R24, R25 and the starter category list; O11 (refunds) still open, needed before MVP 13.
15. Trainer scoping (C32) covers the client list and profile only. Pages listing clients
    elsewhere (All Memberships, Membership Overview, dashboard widgets) aren't limited to assigned
    clients, so don't grant `view memberships` to the Trainer role without reviewing this (MVP 15).
16. Product owner to confirm MVP 04 assumptions R26 (onboard from existing staff account), R27
    (permissions), R28 (assignment rules, deactivation ends assignments).
17. Product owner to confirm MVP 05 assumptions R29 (group permissions) and R30 (group rules,
    reversible group deactivation).

## Blockers

- None for MVP 06. O6 (shared or individual group prescriptions) is needed by MVP 08. See
  [decisions.md](decisions.md).

## Next action

1. Get authorization to commit MVP 05 (files listed in the spec's Files section).
2. When the user authorizes MVP 06: create `docs/features/exercise-catalogue.md` from the template
   (exercises with category, equipment, measurement type; confirm the category / equipment lists
   and measurement types — reps, weight, duration, distance — with the product owner).

## Repository state

- Branch `feature/gym-app-improvements`. MVP 01 committed as `79b291e`, MVP 02 as `119de4c`,
  MVP 03 as `8afe498`, MVP 04 as `ad662af`; MVP 05 in the working tree, uncommitted. Not pushed.
- Pre-existing local items preserved: `.env` (not read), untracked empty `app/Livewire/Expense/`,
  compiled assets in `public/assets` (git-ignored).
