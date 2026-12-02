# Way Forward: Roadmap Before and Alongside New Features

> Builds on [01-technical-specification.md](01-technical-specification.md) (what exists) and [02-review-findings.md](02-review-findings.md) (what's wrong). Finding IDs (S1, D1, …) refer to the findings document.

## Guiding principles

1. **Make it safe before making it bigger.** Every new feature inherits today's patterns. If the patterns lack authorization, the new features will too.
2. **Upgrade before building.** New features written in Livewire 2 / Laravel 9 would have to be rewritten during the upgrade. Upgrade once, then build in the modern style.
3. **Small, deployable steps.** Each phase ends in a working production deploy on Hostinger.
4. **Tests come with changes.** Each fix or feature adds feature tests, so later upgrades are safe.

---

## Phase overview

```mermaid
flowchart LR
    P0["Phase 0<br/>Safety net<br/>~1–2 days"] --> P1["Phase 1<br/>Security fixes<br/>~3–5 days"]
    P1 --> P2["Phase 2<br/>Clean-up + upgrade<br/>~1–2 weeks"]
    P2 --> P3["Phase 3<br/>Data model + UX refresh<br/>~2–3 weeks"]
    P3 --> P4["Phase 4<br/>New features<br/>ongoing"]
    P1 -. "can deploy" .-> PROD[(Production)]
    P2 -. "can deploy" .-> PROD
    P3 -. "can deploy" .-> PROD
```

Effort estimates assume one developer working part-time. Adjust them to your pace.

---

## Phase 0: Safety net (do first)

| # | Task | Why |
|---|---|---|
| 0.1 | Take a **full backup** of the production DB and files from hPanel and download it locally | Rollback point |
| 0.2 | Uncomment the SQLite `:memory:` lines in `phpunit.xml` (or point at a separate `gym_testing` DB) | Running tests must never wipe real data (C9) |
| 0.3 | Delete or rewrite the failing Breeze tests. Add a smoke test per route (`/`, `/clients`, `/users`, `/roles` return 200 for an admin) | Baseline for refactoring |
| 0.4 | Add `AdminUserSeeder`. Make `DatabaseSeeder` call `PermissionSeeder` and the admin seeder, with fake users only in `local` | Reproducible environments (D11) |
| 0.5 | Create a **staging** subdomain on Hostinger with its own DB | Test upgrades safely (H6) |
| 0.6 | Write a `deploy.sh` and record the current server layout in `docs/deployment.md` | Repeatable deploys (H1) |
| 0.7 | Confirm `APP_DEBUG=false`. Add deny rules to the root `.htaccess` (stop-gap for S6) | Immediate exposure risk |

---

## Phase 1: Security fixes (on the current versions)

> **Status: done** on `feature/gym-app-improvements` (not deployed yet).

These are small, high-value changes. Do them before the upgrade so production is safe while the upgrade is in progress.

| # | Task | Findings |
|---|---|---|
| 1.1 | Add permissions: `manage roles`, `assign roles`, `view/add/edit/delete progress reports`, `delete payment records`, `view dashboard financials`. Ship them as an idempotent seeder (`Permission::firstOrCreate`) | S2 |
| 1.2 | Create Policies for Client, ProgressReport, PaymentRecord, User and Role. Register them in `AuthServiceProvider`. Use `Gate::before` for a super-admin | S1 |
| 1.3 | In each Livewire component: `$this->authorize()` in `mount()` and in every action. Add `can:` middleware on routes | S1, S2 |
| 1.4 | Scope child lookups to the parent: `$this->client->progressReports()->findOrFail($id)` and the same for payments | S4 |
| 1.5 | Enforce `is_active` at login, plus an `EnsureUserIsActive` middleware | S3 |
| 1.6 | Dashboard: compute financial totals only when the user has permission | S5 |
| 1.7 | Change password: require the current password | S8 |
| 1.8 | Remove `/profile` routes and the `/api/user` route | S9 |
| 1.9 | `HasAuditColumns` trait to fix `created_by`/`updated_by` | D1 |
| 1.10 | Feature tests: a user **without** permission X gets 403 for page and action X | C9 |

**Done when:** every route and Livewire action has a passing "forbidden" test and a passing "allowed" test.

### Authorization flow after Phase 1

```mermaid
flowchart TD
    A[Request] --> B{auth + is_active?}
    B -- no --> L[Logout and redirect to /login]
    B -- yes --> C{"Route middleware can:..."}
    C -- no --> F[403 page]
    C -- yes --> D["Component mount(): authorize(view, model)"]
    D -- no --> F
    D -- yes --> E[Render]
    E --> G["Action e.g. savePaymentRecord()"]
    G --> H{"authorize(create/update, model)<br/>+ record belongs to client?"}
    H -- no --> F
    H -- yes --> I[(Validate and save, audit columns via trait)]
```

---

## Phase 2: Clean-up and platform upgrade

> **Status: done** on `feature/gym-app-improvements` (not deployed yet). Now on Laravel 12, Livewire 3.8, spatie/laravel-permission 6, PHPUnit 11 and PHP 8.2+. `composer audit` is clean. Laravel Mix and the prebuilt Sneat assets were kept (no Vite move). Forms use Livewire 3 Form objects; the existing `->extends()` page layouts still work in Livewire 3, so the layouts were not restructured. **Before deploying:** set the Hostinger PHP version to 8.2+ (web and CLI).

### 2a. Remove dead weight
- Delete the template demo controllers and views, the unused Breeze views, Tailwind and Vite config (or Mix, whichever you drop), `default.php`, `ClientController`, `fruitcake/laravel-cors`, the locale middleware (if English only) and the template `config/variables.php` (C1, C2, C3, C5, H5).

### 2b. Upgrade path

Check which PHP versions your Hostinger plan offers in **hPanel → Advanced → PHP Configuration** (8.2 or 8.3 are normally available) and pick the target to match.

```mermaid
flowchart LR
    A["Laravel 9<br/>Livewire 2<br/>PHP 8.0+"] --> B["Laravel 10<br/>PHP 8.1+"]
    B --> C["Laravel 11<br/>PHP 8.2+"]
    C --> D["Laravel 12 (or current)<br/>PHP 8.2/8.3"]
    A2["Livewire 2"] --> B2["Livewire 3"]
    A3["spatie/permission 5"] --> B3["spatie/permission 6"]
    C --> B2
```

| Step | Key changes to expect |
|---|---|
| Laravel 9 → 10 | Mostly dependency bumps. Native return types in the skeleton. Drop fruitcake CORS |
| Laravel 10 → 11 | Optional slim skeleton (keep the existing structure; it is supported). Min PHP 8.2 |
| Laravel 11 → 12 | Small changes (check the official upgrade guide) |
| **Livewire 2 → 3** | The biggest change. `wire:model` is deferred by default (`.live` for live). **Eloquent model property binding (`client.name`) is removed**, so use [Form objects](https://livewire.laravel.com/docs/forms). `$emit` becomes `$dispatch`. `paginationTheme` changes. Layout via the `#[Layout]` attribute instead of `->extends()` |
| Assets | Move to Vite, or keep the prebuilt Sneat assets in `public/assets`. Build locally and deploy the build output |

Tip: Laravel Shift (paid) automates most of the framework steps. Do the Livewire 3 migration by hand per component, since there are only 10.

**Done when:** all Phase 1 tests pass on the new versions on staging, then production.

---

## Phase 3: Data model and UX refresh

### 3.1 Target ERD

Changes: numeric measurements in a single `body_assessments` history, **membership plans** with explicit **memberships**, payments tied to memberships, client status and notes. New tables are marked `NEW`.

```mermaid
erDiagram
    users ||--o{ clients : audits
    clients ||--o{ body_assessments : "has history"
    clients ||--o{ memberships : "subscribes"
    membership_plans ||--o{ memberships : "defines"
    memberships ||--o{ payment_records : "paid by"
    clients ||--o{ payment_records : "pays"
    clients ||--o{ client_notes : "has"
    users ||--o{ client_notes : "writes"
    users }o--o{ roles : model_has_roles
    roles }o--o{ permissions : role_has_permissions

    clients {
        bigint id PK
        string first_name
        string last_name
        string email "nullable, unique"
        string telephone
        date dob
        date start_date
        string status "active | inactive | frozen"
        string street
        string town
        string parish
        string emergency_contact_name
        string emergency_contact_number
        boolean is_on_diet_plan
        text diet_plan_description
        string body_type
        json target_areas
        string workout_plan
        string personal_training
        bigint created_by FK
        bigint updated_by FK
        timestamp deleted_at
    }
    body_assessments {
        bigint id PK "NEW (replaces progress_reports + client measurements)"
        bigint client_id FK
        date assessed_on
        boolean is_initial
        decimal weight
        decimal bmi
        decimal body_fat_pct
        decimal muscle
        decimal bone
        decimal water_pct
        decimal waist
        decimal thigh
        decimal leg
        decimal arm
        decimal bust
        text notes
        bigint created_by FK
        bigint updated_by FK
        timestamp deleted_at
    }
    membership_plans {
        bigint id PK "NEW"
        string name "e.g. Monthly, Quarterly, PT Package"
        int duration_days
        decimal price
        boolean is_active
    }
    memberships {
        bigint id PK "NEW"
        bigint client_id FK
        bigint membership_plan_id FK
        date starts_on
        date ends_on
        string status "active | expired | cancelled"
    }
    payment_records {
        bigint id PK
        bigint client_id FK
        bigint membership_id FK "NEW, nullable"
        date date_paid
        date period_start
        date period_end
        decimal amount
        string method "NEW cash | card | transfer"
        string reference "NEW"
        text notes "NEW"
        bigint created_by FK
        bigint deleted_by FK
        timestamp deleted_at
    }
    client_notes {
        bigint id PK "NEW"
        bigint client_id FK
        bigint user_id FK
        text body
    }
```

**Migration strategy (no data loss):**
1. Create `body_assessments`. Copy each client's initial measurements as `is_initial = true` (dated `start_date`). Copy each `progress_reports` row, converting text to decimals and logging any non-numeric values for manual review.
2. Keep the old columns and tables for one release. Switch the UI to read from `body_assessments`. Then drop the old columns in a later migration.
3. Backfill `memberships` from existing `payment_records` periods.

If plans and memberships are too much for now, a lighter version is just a **computed status** from `MAX(payment_records.period_end)`: Active (≥ today + 7), Expiring (today to +7), Overdue (< today). This gives most of the dashboard value with no schema change.

### 3.2 Target architecture (after Phases 1–3)

```mermaid
flowchart TB
    subgraph Browser
        UI[Sneat UI + Livewire 3 / Alpine]
    end
    subgraph Hostinger["Hostinger shared"]
        PH["public_html → symlink to ~/laravel-app/public"]
        subgraph App["~/laravel-app (outside web root)"]
            RT[Routes + can: middleware]
            LW[Livewire 3 components<br/>+ Form objects]
            POL[Policies]
            ACT[Actions / Services<br/>SaveClient, RecordPayment,<br/>RecordAssessment]
            MOD[Models + casts + HasAuditColumns]
            SCH[Scheduler]
            JOB[Queued jobs: database driver<br/>reminder emails, backups]
        end
        CRON["hPanel cron: every minute<br/>php artisan schedule:run"]
        DB[(MySQL)]
    end
    OFF[(Off-site backup<br/>Google Drive / S3)]
    MAIL[SMTP: Hostinger mail]

    UI --> PH --> RT --> LW
    LW --> POL
    LW --> ACT --> MOD --> DB
    CRON --> SCH --> JOB
    JOB --> MAIL
    JOB --> OFF
```

### 3.3 Page update plan

| Page | Changes | Depends on |
|---|---|---|
| **Layout / menu** | Permission-aware menu, real role in navbar, page titles, gym branding/meta, toasts for flash, fixed typos | Phase 1 |
| **Error pages** | Branded 403 / 404 / 419 / 500 | n/a |
| **Login** | Add "Forgot password" (Sneat style, Hostinger SMTP) | Mail configured |
| **Dashboard** | KPI tiles (active members, expiring in 7 days, overdue, revenue MTD vs last month), revenue chart (ApexCharts), "Expiring soon" and "Overdue" lists with quick "Record payment" | Membership status |
| **Clients list** | Status badge, last payment, filters (status, parish), sort, CSV export, permission-aware actions | Membership status |
| **Add / Edit client** | Sectioned/tabbed form, Form object, enum/config lists, nullable email, phone mask, correct title and permission for edit | Livewire 3 |
| **Client profile** | Header with status and expiry, tabs (Overview / Assessments / Payments / Notes), progress chart, smarter payment defaults, delete payment with reason | `body_assessments`, Livewire 3 |
| **Payments (new)** | All payments, date-range filter, totals, export | n/a |
| **Membership plans (new)** | CRUD for plans and prices | Target ERD |
| **Reports (new)** | Revenue by month, new vs churned members, members by parish | Data model |
| **Users** | Last login, force password change, can't disable yourself | Phase 1 |
| **Roles** | Edit/rename, user counts, grouped permissions with select-all, protected Admin role | Phase 1 |
| **Profile (Breeze)** | Remove; keep Change Password in the Sneat style | n/a |

### 3.4 Operations
- Move the app out of `public_html` (S6). Set up a cron for the scheduler (H2), daily backups (H3), daily logs (H4).

---

## Phase 4: New features (your planned additions)

Once Phases 1–3 are in, every new feature follows this checklist:

- [ ] Migration with proper types, foreign keys and indexes. Add soft deletes and audit trait if the data is business data
- [ ] Model with `$fillable`, `$casts` and relationships
- [ ] Permissions added to the idempotent seeder. Policy written
- [ ] Livewire 3 component + Form object. `authorize()` in mount and actions
- [ ] Route with `can:` middleware. Menu entry with a `permission` key
- [ ] Feature tests: allowed, forbidden, validation
- [ ] Deployed to staging, checked, then production (`deploy.sh`)
- [ ] `docs/01-technical-specification.md` updated (route table, ERD, flowchart)

Feature ideas that fit this codebase and Hostinger shared hosting (cron-driven, no websockets needed):

| Idea | Notes |
|---|---|
| Membership expiry reminders (email/SMS/WhatsApp) | Scheduled daily job. SMS or WhatsApp needs a paid provider API |
| Check-in / attendance log | Simple `attendances` table. Tablet at the front desk, or QR code per client |
| Receipts (PDF) for payments | `barryvdh/laravel-dompdf` works on shared hosting |
| Trainers and class schedules | Trainer users, classes, bookings |
| Audit log viewer | `spatie/laravel-activitylog` |

---

## Deployment flow (target)

```mermaid
flowchart TD
    A[Feature branch] --> B[Tests pass locally]
    B --> C[Merge to main]
    C --> D[Build assets locally: npm run build, commit build output]
    D --> E[SSH to Hostinger staging: ./deploy.sh]
    E --> F{Smoke test staging OK?}
    F -- no --> A
    F -- yes --> G[hPanel backup / php artisan backup:run]
    G --> H[SSH to production: ./deploy.sh]
    H --> I["deploy.sh:<br/>php artisan down<br/>git pull<br/>composer install --no-dev -o<br/>php artisan migrate --force<br/>php artisan optimize<br/>php artisan up"]
```

---

## Decisions needed from you

1. **Which new features are planned?** Share the list so they can be slotted into Phase 4. Some (memberships, attendance) affect the Phase 3 data model.
2. **Membership model:** full plans and memberships, or just a computed status from payments for now?
3. **Upgrade target:** decided: Laravel 12 on PHP 8.2+. Still to confirm on Hostinger: PHP 8.2+ is selectable, and SSH and Composer are available (Premium/Business plans have them).
4. **Assets:** decided: kept Laravel Mix and the prebuilt Sneat assets in Phase 2.
5. **Measurement migration:** OK to merge the initial measurements and progress reports into one `body_assessments` history?
