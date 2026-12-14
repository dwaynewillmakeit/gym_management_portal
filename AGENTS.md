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
| PDF | barryvdh/laravel-dompdf ^3.1 (pure PHP, MVP 14) |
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
  `@livewire('dashboard')`; it is open to all staff, and each card is built only when the user
  holds its permission (MVP 15, C76–C78, R55). New dashboard figures must reuse the shared
  calculations (`FinanceSummary`, `Client::withMembershipStatus`, `TrainingSession::scopeVisibleTo`,
  `Client::scopeAssignedTo`) and stay in view data.
- `app/Livewire/<Area>/<Component>.php` + `resources/views/livewire/<area>/<component>.blade.php`.
  Existing areas: `Auth`, `Client`, `Exercise`, `Finance`, `Membership`, `Progress`, `Reports`, `Communication`, `Admin`, `Role`, `Routine`, `Schedule`, `Trainer`, `TrainingGroup`, `TrainingPlan`, `TrainingSession`, `User`, `WorkoutLog`,
  plus `Dashboard`.
- **Form objects** in `app/Livewire/Forms/` hold fields, `rules()` and a `FIELDS` constant used for
  `forceFill($form->only(Form::FIELDS))`. Models do not use `$fillable` broadly.
- **Child records** (payments, assessments, notes, trainer assignments) are edited inside nested components on the client
  profile and always loaded through the parent relation
  (`$this->client->bodyAssessments()->findOrFail($id)`).
- **Models** (`app/Models`): `User`, `Client` (staff-set `status` Active/Inactive, never deleted),
  `MembershipPlan`, `Membership`, `PaymentRecord`, `BodyAssessment`, `ClientNote`,
  `FinanceCategory` (income/expense, deactivated never deleted), `FinanceTransaction` (other income
  and expenses, single-entry, soft-deleted; membership payments stay in `payment_records`),
  `TrainerProfile` (one per staff `User` with the `Trainer` role; deactivated, never deleted),
  `ClientTrainerAssignment` (current while `ended_on` is null; ended, never deleted),
  `TrainingGroup` (optional capacity; deactivated, never deleted) with `TrainingGroupMember` and
  `TrainingGroupTrainer` (current while `left_on` / `ended_on` is null; never deleted),
  `Exercise` (tick-box measures in `Exercise::MEASURES`; deactivated, never deleted) with
  `ExerciseListItem` (categories, muscle groups, equipment keyed by `App\Enums\ExerciseListType`;
  deactivated, never deleted), `Routine` (owned by one user, private unless `manage all routines`;
  deactivated, never deleted) with `RoutineExercise` (ordered by `position`, soft-deleted) and
  `RoutineExerciseSet` (per-set targets, replaced on save), `TrainingPlan` (one client or one group,
  dated, status derived from the dates; soft-deleted) with `TrainingPlanWorkout`,
  `TrainingPlanExercise` and `TrainingPlanExerciseSet` (copies of routine rows, C47; summary via
  `Concerns\HasSetTargets`, shared with `RoutineExercise`). Plan access follows the client / group
  policies (`TrainingPlanPolicy`). `TrainingSession` (belongs to a plan, optional plan workout,
  trainer, local date + `HH:MM` start / end; Scheduled, Completed (a workout log was saved from it)
  or Cancelled, never deleted; weekly repeats share a `series_id`; `scopeVisibleTo` must stay in
  step with `TrainingSessionPolicy`). `WorkoutLog` (one client, one date, optional plan workout /
  session; soft-deleted) with `WorkoutLogExercise` and `WorkoutLogSet` (actual values plus the
  plan targets copied alongside; rows replaced on save, written only through
  `Actions\WorkoutLogs\SaveWorkoutLog`; group workouts save one ordinary log per member present via
  `SaveGroupWorkoutLogs`, a group session has many logs (`TrainingSession::logs()`) and stays
  Completed until its last log is deleted; a log whose plan is a group plan gets the "Group" badge
  on the client profile (`workout-log/partials/group-badge`, links to the group when allowed) and
  a group link on the log page; set input rules shared in
  `Support\WorkoutLogs\SetEntries`); log access follows `ClientPolicy` (`WorkoutLogPolicy`), plus the legacy
  read-only `ProgressReport` (backfill source; the old client measurement columns are likewise no
  longer written). The `Concerns\HasAuditColumns` trait fills `created_by` / `updated_by` /
  `deleted_by` and writes the audit history (`AuditLog`, MVP 16, R56) for created / updated /
  deleted / restored; give new business models this trait. Other audited events (logins, roles,
  permissions, settings) call `Support\Audit\AuditTrail::record()`, the only writer of
  `audit_logs` (append-only, passwords never stored). Bulk query-builder writes bypass it.
  `Setting` (gym details, payment methods; written only by `Support\Settings\GymSettings`).
  Payments, assessments and notes soft-delete. Memberships are never deleted
  (cancelled instead); plans are deactivated, never deleted. `MembershipRefund` (at most one per
  membership, recorded only by `CancelMembership` with the cancellation, up to the amount paid;
  never edited or deleted; reduces membership revenue on `refunded_on`, cash basis, C66–C67).
- **Measurements**: defined once in `App\Support\Assessments\Metrics` (column, label, unit, sanity
  range). Fixed units: lb, inches, %. Don't hard-code measurement lists elsewhere.
- **Actions** (`app/Actions/<Area>/`): multi-step or financial writes that must be atomic, e.g.
  `Memberships\PurchaseMembership` (transaction, client row lock, idempotency key) and
  `CancelMembership`. Components validate input shape, authorize, then call the action.
- **Support** (`app/Support`): shared rules. `BusinessDate` (today in `config('gym.timezone')`),
  `Money` (integer cents; `format()` takes a decimal amount, `formatCents()` takes cents,
  `sumToCents()` takes a database `SUM()`, `formatSignedCents()` for amounts that can be
  negative), `Finance\FinanceSummary` (the only place income / expense totals are calculated;
  membership revenue is payments minus refunds),
  `Reports\{ReportPeriod, FinancialReport, MembershipReport, TrainingReport, Csv}` (report periods,
  gym KPI definitions R51, CSV downloads; report pages are authorized by the Gate abilities
  `view-financial-report` / `view-membership-report` / `view-training-report` in
  `AuthServiceProvider`),
  `Memberships\MembershipPeriod` (the only place membership end dates are calculated),
  `MembershipStatusResolver` (derived status; keep in step with the `Membership` / `Client` scopes),
  `Duration` (durations stored as seconds; set durations are entered in minutes + seconds boxes,
  `toInputs()` / `fromInputs()` with `livewire/partials/duration-input` and set keys
  `duration_min` / `duration_sec`, C107; `parse()` still reads `90`, `1:30`, `1:02:03`),
  `Scheduling\SessionOverlaps` (the only place session clashes for trainer / client / group are
  found), `Progress\{Period, AssessmentProgress, ExerciseProgress}` (the only place progress
  figures are calculated: periods, first vs latest measurement, best set, volume, targets met).
- **Dates**: use the `App\Casts\DateOnly` cast for pure date columns (stores `Y-m-d`, so SQLite
  string comparisons work). Show timestamps with `->copy()->setTimezone(config('gym.timezone'))`.
- **Menu** comes from `resources/menu/verticalMenu.json` via `MenuServiceProvider`. Items may carry
  a `permission` key (a name, or a list meaning "any of"); the menu Blade skips items the user can't
  access and hides empty groups. Every link except Dashboard and Change Your Password has a
  `permission` matching its route middleware, and `slug` is the route name (a group's slug is the
  route-name prefix, or a list of prefixes) so the active item is highlighted. The navbar
  breadcrumb reuses the menu file; detail routes that are not menu items need an entry in the
  route map of `Support\Navigation\Breadcrumbs::for()` (otherwise no breadcrumb is shown).
- **Redesigned screens** (Stitch exports, layout reference only): Clients list, three-step Add /
  Edit Client (`ClientForm::STEP_FIELDS`, `validateStep()`), client profile with Alpine tabs and
  an Overview tab whose figures are gated per permission (`Client\Show::render`). See
  `docs/features/client-screens-redesign.md` and the patterns in `docs/ui-guidelines.md`.
  Part 2 (`docs/features/training-screens-redesign.md`): Log Workout templates
  (`Editor::loadTemplate()`; routines via `Routine::choicesFor()`, also used by the plan page),
  the saved per-set Done tick (`workout_log_sets.is_completed`, nullable = not recorded; only the
  individual editor sends `done`), collapsible plan workouts, schedule popup data
  (`Schedule\Week::popupDetails()`, links gated per permission).
  Part 3 (`docs/features/dashboard-finance-redesign.md`): dashboard quick actions (first three
  as buttons, the rest under "More"), next-session highlight, Renew on expiring memberships;
  Financial Summary header with finance section pills; short phone amounts via
  `Money::formatCompactCents()` (display only, never for stored values).
  Part 4 (`docs/features/operations-screens-redesign.md`): finance section pills are one partial
  (`livewire/finance/partials/section-pills`, permission-aware, used by Summary and the entry
  pages); Membership Overview header with pills and Renew; training group partials (`capacity`,
  `row-actions`) and a group Log button gated by `createForGroup` that links to
  `TrainingGroup::logUrl()` (the group editor always needs `?session=` or `?workout=`); trainer dashboard
  "My assigned clients" (`Dashboard::ASSIGNED_PREVIEW`).
  Part 5 (`docs/features/reports-catalogue-redesign.md`): report pages share the header card
  (`livewire/reports/partials/header`, report pills per Gate ability) and figure cards
  (`reports/partials/kpi`); wide report tables get a `d-md-none` list twin; Exercise Catalogue
  row actions in `exercise/partials/row-actions`.
  Part 6 (`docs/features/admin-screens-redesign.md`): admin pages share the pills partial
  (`livewire/admin/partials/section-pills`, permission-aware); Users status filter and counts in
  view data; Roles `withCount('users')`; audit changed fields in `admin/partials/audit-changes`.
  Part 7 (`docs/features/membership-screens-redesign.md`): Overview, All Memberships and Plans
  share `livewire/membership/partials/section-pills` (permission-aware); membership row actions,
  date filters and plan status / actions are partials in `membership/partials/`.
  Part 8 (`docs/features/training-detail-screens-redesign.md`): detail pages open with a header
  card and an outline back arrow (`bx-arrow-back`); Exercise Lists switch lists with Alpine pills
  below xl; the routine and training plan pages show one line per set, like the workout log page,
  through `livewire/partials/set-targets` (reuses `WorkoutLogExercise::COLUMNS` / `display()`);
  exercise list actions are a partial shared by the table and its phone twin.
  Part 9 (`docs/features/client-progress-redesign.md`): client progress uses the back-arrow
  header, phone tiles and phone lists (`d-md-none d-print-none`; tables `d-print-block`);
  progress change badges stay neutral (R67); targets met is `progress/partials/targets-met`.
  Part 10 (`docs/features/trainer-screens-redesign.md`): dashboard, Clients list and Schedule share
  `livewire/trainer/partials/section-pills` (only for staff with `view assigned clients` and not
  `view clients`); their phone client card is `client/partials/assigned-card` (emergency contact);
  the phone schedule also lists the next day with sessions (`Schedule\Week` `nextDays`).
- **Searchable dropdowns**: `<x-searchable-select>` (`resources/views/components/`) for lists with
  many entries; no select package. Any element whose visibility or classes Alpine changes needs
  `wire:ignore.self` (see `docs/ui-guidelines.md`, JavaScript and Livewire).
- **Gym settings** live in `config/gym.php` (timezone, currency, payment methods, legacy warning days,
  renewal grace days for the membership report, gym details `GYM_*` for PDFs and emails, WhatsApp
  country / area codes). Gym details and payment methods saved on the Settings page (MVP 16, R57)
  are applied over `config('gym.*')` on every request by `Support\Settings\GymSettings::apply()`
  (cached, cleared on save), so keep reading them through `config()`. `gym.payment_methods` holds
  the active methods (offer and validate new entries); `gym.payment_method_labels` holds every
  method (labels on old records and reports).
- **Client communication** (MVP 14): `ClientMessage` log (every email sent / failed and every
  WhatsApp link opened; never edited or deleted), written only by
  `Actions\Communication\SendClientMessage`; emails are `Mail\ClientMessageMail`, sent immediately
  over SMTP (no queue). The shared `Livewire\Communication\Compose` button + modal handles the
  types in `ClientMessage::TYPES` (authorize with `ClientMessagePolicy::send`; embed it only
  where the user can send, its mount authorizes). WhatsApp is click-to-chat only
  (`Support\Communication\WhatsApp`), no provider. PDFs (dompdf) come from
  `Support\Documents\{ReceiptPdf, ProgressPdf}` with views in `resources/views/documents/`
  (plain HTML + inline CSS, DejaVu Sans, font subsetting on); downloads go through
  `Http\Controllers\DocumentController`. Data rules such as "receipt needs a non-deleted payment"
  (`Membership::hasReceipt()`) are checked outside policies too, because `Gate::before` passes
  admins through every policy.
- No scheduler tasks and no queued jobs yet.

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
- Client visibility: `view clients` sees every client; `view assigned clients` alone limits the
  client list and profiles to the user's current trainer assignments and the current members of
  active groups they lead (`ClientPolicy::view` / `viewAll`, `Client::scopeAssignedTo`), and the
  group list to groups they lead (`TrainingGroupPolicy`). New client-related pages must respect this.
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
- Money: `decimal(10,2)` columns, Jamaican dollars (JMD), arithmetic in integer cents via
  `App\Support\Money` (never floats). Dates: `date` columns with the `DateOnly` cast; "today" is
  `BusinessDate::today()`, not `now()` (app timezone is UTC).
- Never put credentials in code, docs, tests or commits. Read secrets only through `config()`.

## Data and migration requirements

- **Never edit an existing migration.** Add new, data-preserving migrations.
- Production holds real data. Migrations that reshape data (e.g. measurement strings to decimals,
  payments to memberships) must copy and keep the old data for at least one release, log values
  that cannot be converted, and be tested against realistic legacy rows.
- New business tables: foreign keys, indexes on searched/filtered columns, audit columns via
  `HasAuditColumns`, soft deletes where records may be removed.
- Seeders must stay safe on production: `firstOrCreate`, no fake data outside `local`. The one
  exception is `DemoDataSeeder` (staging sample data): never called by `DatabaseSeeder`, refuses
  `production`, uses no Faker (not installed with `--no-dev`) and writes through the actions.
  Keep it working when those actions change (`DemoDataSeederTest`).

## UI/UX and template preservation

**Sneat Bootstrap 5 is the application's established UI foundation and must not be replaced.**
It remains the primary UI foundation for every MVP. The conventions actually in use are documented
in [docs/ui-guidelines.md](docs/ui-guidelines.md); read it before building any screen.

Mandatory:
- Preserve the existing shell, sidebar, header, navigation and layout conventions
  (`layouts/commonMaster` with `layouts/app` for Livewire pages; `verticalMenu`, `navbar`, `footer`).
- Preserve the colour scheme, typography (Public Sans), spacing, visual identity and the existing
  responsive behaviour.
- Inspect existing Blade views, Livewire components and interaction patterns before implementing a
  new screen, and reuse layouts, partials and Bootstrap/Sneat components: form controls, tables,
  cards, badges, alerts, modals, pagination and validation styles, Boxicons, ApexCharts.
- Extend navigation only as needed for approved features.
- Introduce custom components only when existing ones cannot support the workflow.
- Keep new and existing features visually consistent.
- Do not introduce another CSS framework, component library or admin template (no Tailwind, no
  Vite switch), a new colour scheme or visual identity.
- Do not redesign unrelated screens, and do not upgrade or replace the installed template without
  explicit authorization.
- Handle loading, empty, validation, error and retry states where applicable.

External design tools (Stitch or similar) are optional:
- Standard CRUD screens, configuration screens, tables and conventional forms are implemented
  directly from existing patterns, with no external design.
- Complex workflows may get a separate design phase: workout routine builder, training plan
  builder, training calendar, individual and group workout logging, complex progress
  visualisation, advanced operational dashboards.
- Design exports are references for information hierarchy, layout and interaction only, **not
  production code**. Adapt approved designs to Sneat Bootstrap 5; never import generated
  HTML/CSS/JS wholesale where it conflicts with existing conventions. Do not redesign the app shell.
- Written requirements and confirmed business rules take precedence over placeholder content in
  design exports.

Any significant change to the application's visual identity requires explicit approval from the
product owner.

## UI conventions (summary)

- Flash messages: `session()->flash('success', ...)` then redirect, rendered by `layouts/app`.
- Validation errors: `@error('form.x') <span class="text-danger">{{ $message }}</span> @enderror`.
- Pagination: `WithPagination` with `$paginationTheme = 'bootstrap'` and a named page parameter.
- `wire:model` is deferred by default in Livewire 3; use `.live` / `.blur` only when needed.
- Modals: Bootstrap markup with `wire:ignore.self`, opened by `data-bs-toggle` + `wire:click`.
- New menu entries go in `resources/menu/verticalMenu.json`.

## Hosting restrictions

Hostinger shared hosting:
- Cron is available (`* * * * * php artisan schedule:run`). Background work must run from the
  scheduler (or the `database` queue processed by a scheduled `queue:work --stop-when-empty`).
- No persistent queue workers, no WebSockets, no server-side Node runtime, no Redis assumption.
- PDF generation must be pure PHP (e.g. dompdf). Email via SMTP.
- Assets are built locally (`npm run prod`) and uploaded; see [docs/deployment.md](docs/deployment.md)
  (section 3 is the combined release runbook).
- `php artisan release:check` (`Support\Release\ReleaseChecks`) is the read-only preflight run
  before and after every deploy. Keep its `ASSETS` list in step with the theme assets the layout
  loads, and add new required PHP extensions or one-time backfills to it.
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
php artisan db:seed --class=DemoDataSeeder   # staging / local sample data, refused in production
php artisan test                         # full suite, in-memory SQLite (phpunit.xml forces it)
php artisan test --filter=ClientAuthorizationTest
php artisan release:check                # read-only release preflight (OK / WARN / FAIL), MVP 17
```

Tests must never touch a real database; `phpunit.xml` forces `DB_CONNECTION=sqlite` and
`DB_DATABASE=:memory:`. Do not change that.

## Implementation workflow

Work is organised into ordered MVPs ([docs/roadmap.md](docs/roadmap.md)). Every MVP delivers a
complete, useful user outcome through small, independently testable increments. Resolve open
decisions ([docs/decisions.md](docs/decisions.md)) before implementing functionality that
materially depends on them.

**Step 1 — Define.** In `docs/features/<name>.md` (template in
[docs/features/README.md](docs/features/README.md)): user outcome, confirmed requirements, business
rules, dependencies, acceptance criteria, deferred functionality, and whether external design is
needed. Do not finalise schemas or rules that depend on an open decision.

**Step 2 — Design when necessary.** Standard screens: inspect existing screens, pick the reference
screen and reusable components from `docs/ui-guidelines.md`, follow template conventions, go
straight to implementation. Complex workflows: establish behaviour and data requirements, prepare a
focused design brief, review the design, resolve missing states and inconsistent interactions,
then adapt the approved design to the template.

**Step 3 — Implement.** For each authorized increment:
1. Read the relevant project documentation.
2. Inspect the affected code and tests.
3. Briefly state the implementation approach.
4. Implement the smallest useful change (typically migration → model/policy/permissions → Form
   object and component → route and menu → tests).
5. Verify the affected functionality.
6. Fix failures introduced by the change.
7. Update the relevant documentation.
8. Continue to the next authorized increment. Do not stop after planning when implementation is
   requested.

**Step 4 — Verify.** Functional acceptance criteria, server-side validation, authorization and
data ownership (403 for page and action, record scoping), data integrity, edge cases, regression
(`php artisan test`), UI consistency, responsive behaviour where applicable. Distinguish automated
checks from manual ones and never claim an unperformed check passed. A feature is only "Complete"
when its verification passes.

**Step 5 — Document and hand over.** Update `docs/roadmap.md`, `docs/progress.md`, the feature
spec, `docs/decisions.md` (significant decisions) and this file (durable engineering
instructions). Record the exact next implementation action so a fresh chat can continue without
prior conversation history.

## Engineering rules

- Follow existing repository conventions; avoid broad refactors and unnecessary abstractions or
  dependencies.
- Reuse shared components and calculations. Keep clear boundaries between presentation
  (Livewire/Blade), business logic (Form objects, small service/action classes when shared or
  non-trivial) and persistence (models, migrations).
- Maintain server-side authorization. Preserve historical financial and client records (soft
  deletes, no destructive rewrites).
- Test meaningful behaviour and edge cases.
- Update existing documentation instead of appending conflicting summaries.

## Documentation requirements

- `docs/progress.md`: current focus, verification results, next action. Update after every increment.
- `docs/decisions.md`: confirmed decisions, recommendations, assumptions, open questions. Keep
  them clearly separated.
- `docs/roadmap.md`: MVP order, outcomes, dependencies, design approach, status.
- `docs/features/<name>.md`: one spec per MVP (e.g. `membership-management.md`).
- `docs/ui-guidelines.md`: actual UI conventions and reference screens. Update when a new shared
  UI pattern is introduced.
- `docs/deployment.md`: update when deploy steps, cron or server requirements change.
- `docs/01..03-*.md` are the pre-MVP specification, review and roadmap. They describe the app as of
  Laravel 9 / Livewire 2 and are historical reference, not the current state.

Keep documents concise and current. Never record credentials or `.env` values.

## Agent behaviour and scope controls

- Preserve existing functionality and the unreleased Phase 0–2 work on
  `feature/gym-app-improvements`. All MVP work stays on that branch (no per-MVP branches).
- Preserve unrelated working-tree changes. Look before overwriting or deleting anything.
- Do not begin an MVP's implementation until the user explicitly authorizes it.
- Stay within the current MVP increment. Record other issues in `docs/progress.md` under
  Outstanding instead of fixing them on the side.
- Do not silently choose a business rule listed as open in `docs/decisions.md`; ask, or implement
  it behind a clearly documented, easily changed default and record it as an assumption.
- Do not read, print or copy `.env` values or other credentials.
- **Never commit, push, merge, deploy or publish without explicit authorization from the user.**
- There is one combined production release after the planned MVPs; do not deploy individual MVPs.
- Out of scope: attendance / check-ins, client accounts or portals, client mobile apps, public
  APIs, public website, multi-branch support, framework replacement, admin template replacement,
  application-wide visual redesign, long-running processes.
