# Decisions

Three kinds of entries, kept separate:
- **Confirmed**: decided by the product owner or already built. Follow them.
- **Recommendations / assumptions**: proposed defaults. Not binding until confirmed; revisit when
  the relevant MVP is specified.
- **Open**: unresolved. Do not silently pick a permanent rule; ask, or use a documented,
  easily changed default and record it here as an assumption.

## Confirmed

| # | Decision | Reasoning | Source |
|---|---|---|---|
| C1 | Staff-only application; clients never log in (no portal, app or client auth) | Scope and security | Product owner |
| C2 | Single gym in Jamaica; no multi-branch | Scope | Product owner |
| C3 | Keep Laravel 12, Livewire 3 + Form objects, spatie/permission 6, Sneat Bootstrap 5, jQuery, Laravel Mix; no framework replacement | Working, recently upgraded stack | Phase 2 |
| C4 | Assets built locally with Mix and uploaded; no Vite move | No Node on the server; minimal churn | Phase 2 |
| C5 | Hostinger shared hosting: cron yes; no queue daemons, WebSockets or server Node | Hosting plan | Product owner |
| C6 | Production requires PHP 8.2+ (web and CLI) | Laravel 12 minimum; enforced in `deploy.sh` | Phase 2 |
| C7 | Authorization in three layers: `can:` route middleware, Policies, `authorize()` in `mount()` and every action; `Admin` role bypasses via `Gate::before` | Blade `@can` alone protected nothing (review finding S1) | Phase 1 |
| C8 | Permissions are defined in the idempotent `PermissionSeeder`, re-run on every deploy | Reproducible environments | Phase 0/1 |
| C9 | Tests always run on in-memory SQLite, never a real database | Earlier tests could wipe live data | Phase 0 |
| C10 | All work on `feature/gym-app-improvements`; one combined production release, no per-MVP deploys | Product owner | Product owner |
| C11 | Memberships: daily, weekly and monthly plans; paid in full upfront; staff choose the renewal start date | Business requirement | Product owner |
| C12 | PDF payment receipts, with optional email delivery | Business requirement | Product owner |
| C13 | Body measurements and progress reports become one unified assessment / progress history | Business requirement (review findings D2, D3) | Product owner |
| C14 | Exclusions: attendance tracking, check-ins, client accounts/portals/apps, public APIs, public website, multi-branch, long-running infrastructure | Scope | Product owner |
| C15 | MVP order 00–17 as in [roadmap.md](roadmap.md) | Dependency order | Product owner |
| C16 | Data migrations must preserve existing production data | Live data exists | Product owner |
| C17 | Sneat Bootstrap 5 remains the primary UI foundation: preserve shell, navigation, layouts, typography, colours and component conventions; no other UI framework; no redesign of existing screens without an approved feature; standard CRUD built directly with existing patterns; design tools (e.g. Stitch) only for complex workflows, exports used as reference and adapted to Sneat; significant visual identity or template changes need explicit approval | Visual consistency, minimal churn | Product owner (2026-12-02) |

## Recommendations and assumptions

| # | Recommendation / assumption | Reasoning | Status |
|---|---|---|---|
| R1 | Currency is JMD, stored as `decimal(10,2)`. App timezone should be `America/Jamaica` (currently `UTC` in `config/app.php`, so "today" rolls over at 7 pm local) | Single Jamaican gym; date-based membership status depends on the local date | Recommendation: decide in MVP 01 before date logic is written |
| R2 | Model memberships as `membership_plans` + `memberships`, linking new payments to a membership while keeping existing `payment_records` (nullable link, backfill from periods) | Fits current schema without data loss | Recommendation for MVP 01 |
| R3 | Membership status is derived from dates (active / expiring / expired) rather than maintained by a cron job | No dependence on cron for correctness | Recommendation |
| R4 | PDF receipts via `barryvdh/laravel-dompdf` (pure PHP) | Works on shared hosting | Recommendation: confirm when adding the dependency |
| R5 | Email sent synchronously, or via the `database` queue drained by a scheduled `queue:work --stop-when-empty` | No persistent workers | Recommendation for MVP 01/14 |
| R6 | Trainers are `User` records with a Trainer role plus a trainer profile, not a separate auth guard | Reuses existing auth and permissions | Recommendation for MVP 04 |
| R7 | Simple single-entry income/expense ledger unless double-entry is confirmed | Smallest thing that meets "income and expense management" | Pending open decision O1 |
| R8 | Audit history via a lightweight package (e.g. `spatie/laravel-activitylog`) or an own `audit_logs` table | Existing audit columns only show last change | Recommendation for MVP 16 |
| R9 | Keep the old measurement columns/tables for one release after migrating to the unified assessment table | Safe rollback | Recommendation for MVP 02 |
| R10 | Existing docs `01`–`03` are historical; `AGENTS.md` and `docs/roadmap.md` / `progress.md` / `decisions.md` are current | 01 still describes Laravel 9 / Livewire 2 | Assumption |

## Open decisions

| # | Question | Needed by |
|---|---|---|
| O1 | Depth of accounting: simple income/expense records, or double-entry bookkeeping? | MVP 03 |
| O2 | Personal training billing: included in membership, separate packages, per session? | MVP 01 (plan types) / MVP 04 |
| O3 | Trainer compensation arrangements (salary, per session, commission) and whether the app tracks them | MVP 03 / 04 |
| O4 | Can trainers see clients not assigned to them? | MVP 04 |
| O5 | Can a client have more than one trainer at a time? | MVP 04 |
| O6 | Group training: one shared prescription, or individualised per member? | MVP 05 / 08 |
| O7 | Trainer availability and scheduling rules (working hours, conflicts, capacity) | MVP 09 |
| O8 | Product sales and inventory: needed, and if so in which MVP? | MVP 03 |
| O9 | Measurement units: kg or lb, cm or inches; one unit or per-client choice? | MVP 02 |
| O10 | Client progress report delivery: on-screen only, PDF, email? | MVP 12 / 14 |
| O11 | Refund and cancellation policies for memberships | MVP 01 / 03 |
| O12 | Daily membership validity: calendar day of purchase, or 24 hours? | MVP 01 |
| O13 | Monthly membership dates: same day next month, 30 days, or calendar month? Handling of 29th–31st | MVP 01 |
| O14 | SMS and WhatsApp provider selection (and budget) | MVP 14 |
| O15 | Can a new membership overlap an active one (early renewal), and what happens to the remaining days? | MVP 01 |
| O16 | Membership plan prices: fixed per plan, or overridable per sale (discounts)? | MVP 01 |
