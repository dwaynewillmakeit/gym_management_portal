# Roadmap: Cutz & Curvz Fitness

> Current plan. Supersedes the "Phase 3 / Phase 4" sections of [03-roadmap.md](03-roadmap.md),
> which remains as historical background. Status is tracked in [progress.md](progress.md);
> decisions in [decisions.md](decisions.md).

## Product objectives

Give the staff of one gym a single, permission-controlled tool to run memberships, client fitness
programmes and trainers, and to see how the gym is performing financially and operationally,
on Hostinger shared hosting.

## Confirmed requirements

- Daily, weekly and monthly membership plans.
- Full upfront membership payments.
- Staff-selected renewal start dates.
- PDF payment receipts with optional email delivery.
- Unified body assessments and fitness progress.
- Personal trainer onboarding.
- Individual client and training group assignments to trainers.
- Exercise catalogue.
- Reusable workout routines.
- Individual and group training plans.
- Individual and group training schedules.
- Recording actual workout sets, repetitions, weights, durations and distances.
- Individual and group fitness progress reports.
- Income and expense management.
- Financial reporting.
- Gym operational performance reporting.
- Multiple outbound communication channels.
- Permission-aware dashboards and navigation.
- Administrative audit history.

## Explicit exclusions

General attendance tracking; gym entry check-ins; client accounts, portals or mobile apps; public
APIs; public website; multi-branch management; framework replacement; administrative template
replacement; application-wide visual redesign; infrastructure needing long-running processes
(queue daemons, WebSockets, server-side Node).

## Completed legacy phases (unreleased, on `feature/gym-app-improvements`)

| Phase | Outcome | Commit |
|---|---|---|
| 0 Safety net | In-memory SQLite tests, smoke tests, safe seeders, `deploy.sh`, deployment guide, root `.htaccess` deny rules | `a2a4d4d` |
| 1 Authorization and security | Policies, `can:` route middleware, per-action `authorize()`, record scoping, `is_active` enforcement, current-password check, audit columns trait, 403 tests | `d63c85f` |
| 2 Cleanup and upgrade | Dead code removed; Laravel 9 → 12, Livewire 2 → 3.8 with Form objects, spatie/permission 6, PHPUnit 11, PHP 8.2+ | `d298c4a`…`dc02149` |

## Ordered MVPs

Every MVP covers, where relevant: permissions + policies + `can:` routes, per-action
authorization, audit columns, data-preserving migrations, validation, feature tests
(allowed / forbidden / validation / scoping), and UI built on the existing Sneat Bootstrap 5
template ([ui-guidelines.md](ui-guidelines.md)). "Depends on" lists hard prerequisites only.
Open decisions an MVP depends on ([decisions.md](decisions.md)) must be resolved before that
functionality is implemented.

**Design approach** is a recommendation, not a mandatory dependency. "Direct" means built from
existing screens and patterns; "External design" means a short design phase (e.g. Stitch) whose
output is adapted to Sneat, never imported as code.

| MVP | Name | User outcome | Depends on | Design approach | Status |
|---|---|---|---|---|---|
| 00 | Project foundation | Agents and developers share accurate docs, a verified baseline (tests, assets, UI conventions) and an ordered plan | Phases 0–2 | No external design | Complete |
| 01 | Membership management | Staff define daily/weekly/monthly plans, sell and renew memberships paid in full with a chosen start date, cancel with a reason, see each client's derived membership status and expiry, and monitor basic membership figures; old payments backfilled as legacy memberships. PDF receipts and email moved to MVP 14 ([spec](features/membership-management.md)) | 00 | Direct implementation | Complete (2026-12-02) |
| 02 | Client management and assessments | Staff keep cleaner client records (status, nullable email, notes) and record body assessments in one numeric history, with existing measurements migrated | 00 (01 recommended first) | Direct implementation | Complete (2026-12-02) ([spec](features/client-management-assessments.md)) |
| 03 | Financial management | Staff record income (membership payments plus other income) and expenses by category, and see basic income/expense summaries | 01 | Direct implementation | Complete (2026-12-02) ([spec](features/financial-management.md)) |
| 04 | Trainer management | Admins onboard personal trainers (staff user + trainer profile) and assign individual clients to them; trainers see their assigned clients | 02 | Direct implementation | Complete (2026-12-02) ([spec](features/trainer-management.md)) |
| 05 | Training groups | Staff create training groups, add clients and assign a trainer | 04 | Direct implementation | Complete (2026-12-02) ([spec](features/training-groups.md)) |
| 06 | Exercise catalogue | Staff maintain a catalogue of exercises (category, equipment, measurement type) | 00 | Direct implementation | Complete (2026-12-02) ([spec](features/exercise-catalogue.md)) |
| 07 | Workout routine builder | Trainers build reusable routines from catalogue exercises with target sets/reps/weight/duration/distance | 06 | Direct implementation (C45) | Complete (2026-12-02) ([spec](features/workout-routine-builder.md)) |
| 08 | Training plans | Trainers assign routines to a client or group as a dated training plan | 05, 07 | Direct implementation (C49) | Complete (2026-12-02) ([spec](features/training-plans.md)) |
| 09 | Training scheduling | Trainers schedule individual and group sessions against plans | 08 | Direct implementation (C53) | Complete (2026-12-02) ([spec](features/training-scheduling.md)) |
| 10 | Individual workout logging | Trainers record what a client actually did per exercise (sets, reps, weight, duration, distance) | 09 | Direct implementation (C57) | Complete (2026-12-02) ([spec](features/individual-workout-logging.md)) |
| 11 | Group workout logging | Trainers record a group session efficiently, per participating client | 10 | Direct implementation (C61) | Complete (2026-12-02) ([spec](features/group-workout-logging.md)) |
| 12 | Fitness progress reporting | Staff view individual and group progress (assessments and workout performance over time) on screen and print it | 02, 10, 11 | Direct implementation (C65) | Complete (2026-12-02) ([spec](features/fitness-progress-reporting.md)) |
| 13 | Gym performance reporting | Managers see financial reports and operational KPIs (active/expiring/lapsed members, revenue, expenses, trainer activity) | 01, 03 (04–11 for training KPIs) | Direct implementation (C70) | Complete (2026-12-02) ([spec](features/gym-performance-reporting.md)) |
| 14 | Client communication | Staff generate PDF membership receipts (deferred from MVP 01) and PDF progress reports (deferred from MVP 12, C62), and send receipts, progress reports, expiry reminders and messages by email or open them in WhatsApp (click-to-chat), all logged on the client; reminders are manual (C71–C73) | 01, 12 (dompdf installed by the user, C75) | Direct implementation (C74) | Complete (2026-12-03) ([spec](features/client-communication.md)) |
| 15 | Operational dashboard | Each staff member sees one dashboard whose cards (today's schedule, membership snapshot, this month's money, my clients & recent logs, quick actions) and menu are filtered to their permissions (C76–C79) | 01, 03, 13 | Direct implementation (C79) | Complete (2026-12-03) ([spec](features/operational-dashboard.md)) |
| 16 | Administration and audit | Admins browse an audit history (record changes old → new, logins, role / permission and account changes) and edit the gym details and payment methods on a Settings page (C80–C83) | 01–15 (can start earlier) | Direct implementation | Complete (2026-12-03) ([spec](features/administration-audit.md)) |
| 17 | Release readiness | Data migration rehearsal on a production copy, staging deploy, Hostinger PHP 8.2+, backups, full regression, combined production release; repository side: `release:check` preflight, logo fix, release runbook (C84–C87) | All | No external design | Repository side complete (2026-12-03); **server steps next (owner)** ([spec](features/release-readiness.md)) |

```mermaid
flowchart LR
  M00[00 Foundation] --> M01[01 Memberships]
  M00 --> M02[02 Clients & assessments]
  M00 --> M06[06 Exercises]
  M01 --> M03[03 Finance]
  M02 --> M04[04 Trainers] --> M05[05 Groups]
  M06 --> M07[07 Routines]
  M05 --> M08[08 Plans]
  M07 --> M08 --> M09[09 Scheduling] --> M10[10 Individual logging] --> M11[11 Group logging]
  M02 --> M12[12 Progress reports]
  M11 --> M12
  M01 --> M13[13 Gym performance]
  M03 --> M13
  M01 --> M14[14 Communication]
  M13 --> M15[15 Dashboard]
  M15 --> M16[16 Admin & audit] --> M17[17 Release]
```

**After MVP 17 — Client screens redesign** (Complete 2026-12-03, commit "Client screens redesign"): the product
owner's Stitch export for the navbar, Clients list, Add / Edit Client and client profile,
adapted to Sneat with no data or permission changes. Part of the same combined release.
[Spec](features/client-screens-redesign.md).

**After MVP 17 — Training screens redesign** (Complete 2026-12-03, commit "Training screens redesign"): Stitch export
part 2 for Log Workout (templates, saved Done tick), Training Plan and Weekly Schedule, plus
searchable dropdowns. One additive migration; part of the same combined release.
[Spec](features/training-screens-redesign.md).

**After MVP 17 — Dashboard and Financial Summary redesign** (Complete 2026-12-03, commit
"Dashboard and finance redesign"): Stitch export part 3, layout only, no data or permission changes; part of the same
combined release. [Spec](features/dashboard-finance-redesign.md).

**After MVP 17 — Memberships, Expenses, Training Groups and trainer dashboard redesign** (Complete
2026-12-04, commit "Operations screens redesign"): Stitch export part 4, layout only, no data or permission changes;
part of the same combined release. [Spec](features/operations-screens-redesign.md).

**After MVP 17 — Reports and Exercise Catalogue redesign** (Complete 2026-12-04, commit
"Reports and catalogue redesign"): Stitch export part 5, layout only, no data, permission or CSV changes; part of the
same combined release. [Spec](features/reports-catalogue-redesign.md).

**After MVP 17 — Users, Roles, Audit Log and Settings redesign** (Complete 2026-12-04, commit
"Admin screens redesign"): Stitch export part 6, layout only, no schema or permission changes; part of the same
combined release. [Spec](features/admin-screens-redesign.md).

**After MVP 17 — Memberships list, detail, plans, purchase and renew redesign** (Complete
2026-12-05, commit "Membership screens redesign"): Stitch export part 7, layout only, no data, rule or permission
changes; part of the same combined release. [Spec](features/membership-screens-redesign.md).

**After MVP 17 — Workout log, trainer, exercise, routine and group progress detail redesign**
(Complete 2026-12-05, commit "Training detail screens redesign"): Stitch export part 8, layout only, no data, rule or
permission changes; part of the same combined release. [Spec](features/training-detail-screens-redesign.md).

**After MVP 17 — Client progress redesign** (Complete 2026-12-05, commit "Client progress redesign"): Stitch
export part 9, layout only, no data, rule or permission changes; part of the same combined
release. [Spec](features/client-progress-redesign.md).

**After MVP 17 — Trainer clients, schedule and change password redesign** (Complete 2026-12-10, commit "Trainer screens and change password redesign"):
Stitch export part 10, layout only, no schema, rule or permission changes; part of the same
combined release. [Spec](features/trainer-screens-redesign.md).

## Combined release strategy

- All MVPs are development milestones on `feature/gym-app-improvements`. Nothing is deployed
  individually.
- One production release after MVP 17: merge to `main`, deploy to a staging subdomain with a copy of
  production data, verify data migrations and smoke tests, back up production, then run
  `deploy.sh` on production. See [deployment.md](deployment.md).
- Production must be on PHP 8.2+ (web and CLI) before the release. The scheduler cron is not
  needed until a scheduled task exists.
