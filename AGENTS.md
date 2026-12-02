# AGENTS.md

Instructions for AI agents and developers working in this repository. Read this first, then
[docs/progress.md](docs/progress.md) for the current focus.

## Project purpose

Cutz & Curvz Fitness is a **staff-only** management application for a **single gym in Jamaica**.
Staff manage clients, body measurements, membership payments, staff accounts and roles.
Clients never log in. There is no client portal, client app, public API or public website.

This is an existing, working application. Extend it incrementally. Do not rewrite it, replace
its architecture or reimplement working functionality.

## Technology stack (verified 2026-12-02)

| Area | Version / tool |
|---|---|
| PHP | ^8.2 (local CLI 8.2.12) |
| Framework | Laravel 12 (12.75.0), classic skeleton kept (`app/Http/Kernel.php`, `app/Console/Kernel.php`, `RouteServiceProvider`) |
| UI | Livewire 3 (3.8.12) with Livewire Form objects, Blade, Sneat Bootstrap 5 admin theme, jQuery, ApexCharts |
| Authorization | spatie/laravel-permission 6 (6.25.0) + Laravel Policies |
| Database | MySQL in production; in-memory SQLite in tests |
| Assets | Laravel Mix 6 (`webpack.mix.js`), compiled locally, compiled output not in git |
| Tests | PHPUnit 11 (11.5.58), feature tests via `php artisan test` |
| Hosting | Hostinger shared hosting, SSH + `deploy.sh`, cron available |

`docker-compose.yml` / `docker/` (Laravel Sail, PHP 8.1 image) are stale leftovers and are not
the supported dev environment.

## Architecture

- **Pages are full-page Livewire components** routed directly in `routes/web.php`, rendered with
  `->extends('layouts.app')`. The dashboard is a Blade view (`welcome.blade.php`) embedding
  `@livewire('dashboard')`.
- `app/Livewire/<Area>/<Component>.php` + `resources/views/livewire/<area>/<component>.blade.php`.
  Existing areas: `Auth`, `Client`, `Payment`, `ProgressReport`, `Role`, `User`, plus `Dashboard`.
- **Form objects** in `app/Livewire/Forms/` hold fields, `rules()` and a `FIELDS` constant used for
  `forceFill($form->only(Form::FIELDS))`. Models do not use `$fillable` broadly.
- **Child records** (payments, progress reports) are edited in Bootstrap modals inside nested
  components on the client profile and always loaded through the parent relation
  (`$this->client->paymentRecords()->findOrFail($id)`).
- **Models** (`app/Models`): `User`, `Client`, `PaymentRecord`, `ProgressReport`. The
  `Concerns\HasAuditColumns` trait fills `created_by` / `updated_by` / `deleted_by`.
  `PaymentRecord` and `ProgressReport` soft-delete.
- **Menu** comes from `resources/menu/verticalMenu.json` via `MenuServiceProvider`. It is not yet
  permission-aware.
- No service/action layer, no scheduler tasks, no queued jobs, no mail sending yet.

## Authorization requirements (mandatory)

Every new page and action must be protected on the server, in three layers:

1. Route middleware: `->middleware('can:<permission>')` on every staff route (all under `auth`).
2. A Policy per model, registered in `AuthServiceProvider::$policies`.
3. In each Livewire component: `$this->authorize()` in `mount()` **and** in every public action
   (save, delete, open-modal). Blade `@can` only hides buttons; it is never the protection.

Also:
- Add new permissions to `PermissionSeeder::PERMISSIONS` (idempotent, run on every deploy).
  Naming: lowercase verb + plural noun, e.g. `view expenses`, `add expenses`.
- `Gate::before` grants the `Admin` role everything. Integrity rules that must hold even for admins
  (record belongs to the parent, the Admin role cannot be renamed, users cannot disable
  themselves) live in components and must be tested.
- Mark IDs that the browser must not change with `#[Locked]`.
- Sensitive figures go into view data, not public component properties (public properties are
  serialized to the browser).
- Users with `is_active = false` cannot log in and are logged out by `EnsureUserIsActive`.

## Coding conventions

- Follow the style of the neighbouring file (Livewire components and views use 2-space indent;
  seeders, policies and tests use 4-space).
- Prefer Laravel built-ins. Do not add Composer or npm packages unless the MVP needs them and the
  reason is recorded in [docs/decisions.md](docs/decisions.md). Packages must work on shared
  hosting (no daemons, no Node at runtime).
- No broad refactors, no speculative abstractions. A service/action class is fine when logic is
  shared by more than one component or is non-trivial (e.g. membership date calculation).
- Hard-coded lists (parishes, body parts) currently live in components; keep new lists in one place.
- Money: `decimal(10,2)` columns, Jamaican dollars (JMD). Dates: `date` columns, app timezone.
- Never put credentials in code, docs, tests or commits. Read secrets only through `config()`.

## Data and migration requirements

- **Never edit an existing migration.** Add new, data-preserving migrations.
- Production holds real data. Migrations that reshape data (e.g. measurement strings to decimals,
  payments to memberships) must copy and keep the old data for at least one release, log values
  that cannot be converted, and be tested against realistic legacy rows.
- New business tables: foreign keys, indexes on searched/filtered columns, audit columns via
  `HasAuditColumns`, soft deletes where records may be removed.
- Seeders must stay safe on production: `firstOrCreate`, no fake data outside `local`.

## UI/UX and template preservation

The Sneat Bootstrap 5 admin template is the application's primary UI foundation and stays that way.

- Preserve the existing shell, navigation, layouts, typography, colour scheme and component
  conventions (`layouts/app` → `contentNavbarLayout` → `commonMaster`, vertical menu, navbar, footer).
- Before building a new screen, inspect the existing Blade views and Livewire components and reuse
  their patterns and Sneat components (cards, tables, `modal fade`, `btn`, form controls, badges,
  Boxicons `bx bx-*`, ApexCharts).
- Do not introduce another UI framework (Tailwind, another component kit, Vite) or replace the template.
- Do not redesign existing screens unless an approved feature requires it.
- Build standard CRUD screens directly with the established patterns; no design mock-ups needed.
- External design tools (e.g. Stitch) only for complex workflows where visual planning adds real
  value (e.g. routine builder, group workout logging, scheduling). Their exports are references for
  layout, information hierarchy and interaction, **not production code**: adapt the approved design
  to Sneat Bootstrap 5 markup.
- Keep new features visually consistent with existing ones.
- Any significant change to the visual identity or template requires explicit approval from the
  product owner.

## UI conventions

- Flash messages: `session()->flash('success', ...)` then redirect, rendered by the layout.
- Pagination: `WithPagination` with `$paginationTheme = 'bootstrap'` and a named page parameter.
- `wire:model` is deferred by default in Livewire 3; use `.live` only when needed.
- New menu entries go in `resources/menu/verticalMenu.json`.

## Hosting restrictions

Hostinger shared hosting:
- Cron is available (`* * * * * php artisan schedule:run`). Background work must run from the
  scheduler (or the `database` queue processed by a scheduled `queue:work --stop-when-empty`).
- No persistent queue workers, no WebSockets, no server-side Node runtime, no Redis assumption.
- PDF generation must be pure PHP (e.g. dompdf). Email via SMTP.
- Assets are built locally (`npm run prod`) and uploaded; see [docs/deployment.md](docs/deployment.md).
- Production PHP must be set to 8.2+ (web and CLI) before the release.

## Commands

```powershell
composer install
npm ci
npm run dev          # build assets once (development)
npm run prod         # production asset build
php artisan serve
php artisan migrate
php artisan db:seed  # permissions, Admin role, admin user (ADMIN_* env); fake users only in local
php artisan test                         # full suite, in-memory SQLite (phpunit.xml forces it)
php artisan test --filter=ClientAuthorizationTest
```

Tests must never touch a real database; `phpunit.xml` forces `DB_CONNECTION=sqlite` and
`DB_DATABASE=:memory:`. Do not change that.

## Implementation workflow

Work is organised into ordered MVPs ([docs/roadmap.md](docs/roadmap.md)), each split into small
increments that are independently testable.

For each MVP:
1. Read `docs/progress.md`, `docs/decisions.md` and the feature spec in `docs/features/`.
2. Write or expand the feature spec (template in [docs/features/README.md](docs/features/README.md)).
   Do not finalise schemas or rules that depend on an open decision; flag them instead.
3. Implement one increment at a time: migration → model/policy/permissions → Form object and
   component → route and menu → tests.
4. Feature tests for each increment: allowed, forbidden (403 for page and action), validation, and
   record scoping where relevant.
5. Run `php artisan test`. A feature is only "Complete" when its verification passes.
6. Update `docs/progress.md` (and decisions/spec if something changed).

## Documentation requirements

- `docs/progress.md`: current focus, verification results, next action. Update after every increment.
- `docs/decisions.md`: confirmed decisions, recommendations, assumptions, open questions. Keep
  them clearly separated.
- `docs/roadmap.md`: MVP order, outcomes, dependencies, status.
- `docs/features/<nn>-<name>.md`: one spec per MVP.
- `docs/deployment.md`: update when deploy steps, cron or server requirements change.
- `docs/01..03-*.md` are the pre-MVP specification, review and roadmap. They describe the app as of
  Laravel 9 / Livewire 2 and are historical reference, not the current state.

Keep documents concise and current. Never record credentials or `.env` values.

## Agent behaviour and scope controls

- Preserve existing functionality and the unreleased Phase 0–2 work on
  `feature/gym-app-improvements`. All MVP work stays on that branch (no per-MVP branches).
- Preserve unrelated working-tree changes. Look before overwriting or deleting anything.
- Stay within the current MVP increment. Record other issues in `docs/progress.md` under
  Outstanding instead of fixing them on the side.
- Do not silently choose a business rule listed as open in `docs/decisions.md`; ask, or implement
  it behind a clearly documented, easily changed default and record it as an assumption.
- Do not read, print or copy `.env` values or other credentials.
- **Never commit, push, merge, deploy or publish without explicit authorization from the user.**
- There is one combined production release after the planned MVPs; do not deploy individual MVPs.
- Out of scope: attendance / check-ins, client accounts or portals, client mobile apps, public
  APIs, public website, multi-branch support, framework replacement, long-running processes.
