# Technical Specification: Gym Management System (as-built)

> Status: describes the code on `main` at commit `4b399aa` (reviewed 2026-12-01).
> Diagrams use [Mermaid](https://mermaid.js.org/). They render on GitHub, in VS Code (Markdown Preview Mermaid extension) and in PhpStorm (Mermaid plugin).

---

## 1. Purpose and scope

An internal back-office web app for **Cutz & Curvz Fitness** (Jamaica). Staff use it to:

- register gym **clients**, recording personal details, an initial body assessment and a training profile
- record **progress reports**: body measurements over time
- record **payments** for membership periods
- see a **dashboard** of monthly client and payment totals
- manage **staff user accounts**, **roles** and **permissions**

Clients do not log in. Only staff users do. There is no public website, self-service portal or public API.

---

## 2. Technology stack

| Layer | Technology | Version (composer/package.json) | Notes |
|---|---|---|---|
| Language | PHP | `^8.0.2` (local CLI is 8.2.12) | PHP 8.0 and 8.1 are end-of-life |
| Framework | Laravel | `^9.0` | Laravel 9 no longer gets security fixes (ended Feb 2024) |
| UI reactivity | Livewire | `^2.12` | v2 is superseded by v3 |
| Authorization | spatie/laravel-permission | `^5.10` | Roles and permissions tables |
| Auth scaffolding | Laravel Breeze (dev) | `^1.19` | Only login and logout are routed. The rest is leftover |
| API tokens | Laravel Sanctum | `^2.14` | Installed but not used |
| CORS | fruitcake/laravel-cors | `^2.0.5` | Deprecated. Laravel 9 has CORS built in |
| UI theme | Sneat Bootstrap 5 admin template (free) | Bootstrap 5.1 | jQuery, Boxicons, ApexCharts, Perfect Scrollbar |
| Asset build | Laravel Mix (webpack) | `^6.0.6` | `vite.config.js` and Tailwind config also exist as Breeze leftovers |
| Database | MySQL / MariaDB | n/a | Provided by Hostinger |
| Sessions, cache, queue | File driver / sync | Laravel defaults | No queue workers or scheduler in use |
| Hosting | Hostinger shared hosting (Apache + `.htaccess`) | n/a | See section 4 |

---

## 3. Architecture

### 3.1 Logical architecture

The app is a server-rendered **monolith**. Almost all screens are **full-page Livewire components**. Livewire renders Blade on the server and sends AJAX "actions" back to the same component class. No traditional controllers handle business logic (`ClientController` exists but is an empty stub with no routes).

```mermaid
flowchart TB
    subgraph Browser["Staff browser"]
        UI["Sneat Bootstrap UI<br/>Blade HTML + Bootstrap JS modals"]
        LWJS["Livewire JS runtime<br/>(AJAX POST /livewire/message/*)"]
    end

    subgraph Server["Hostinger shared hosting: Apache + PHP"]
        HT["Root .htaccess<br/>rewrite to /public"]
        IDX["public/index.php<br/>Laravel front controller"]
        subgraph Laravel["Laravel 9 application"]
            MW["Middleware: web group<br/>session, CSRF, auth, locale"]
            RT["routes/web.php + routes/auth.php"]
            AUTH["Breeze AuthenticatedSessionController<br/>+ LoginRequest (rate limited)"]
            subgraph LW["Livewire components (app/Http/Livewire)"]
                D["Dashboard"]
                CA["Client/All"]
                CC["Client/Create (create + edit)"]
                CS["Client/Show"]
                PR["ProgressReport/Show (nested)"]
                CP["Client/Payment (nested)"]
                PA["Payment/All (nested in Dashboard)"]
                UA["User/All"]
                RA["Role/All"]
                CPW["Auth/ChangePassword"]
            end
            M["Eloquent models<br/>User, Client, ProgressReport, PaymentRecord<br/>Spatie Role, Permission"]
            MENU["MenuServiceProvider<br/>resources/menu/verticalMenu.json"]
        end
        FS[("storage/<br/>sessions, cache, logs, views")]
    end

    DB[("MySQL database")]

    UI --> HT --> IDX --> MW --> RT
    LWJS --> HT
    RT --> AUTH
    RT --> LW
    CS --> PR
    CS --> CP
    D --> PA
    LW --> M --> DB
    AUTH --> M
    MW --> FS
    MENU -.shares menuData.-> LW
```

### 3.2 Request lifecycle (Livewire page and action)

```mermaid
sequenceDiagram
    autonumber
    actor Staff
    participant Apache as Apache (.htaccess)
    participant Laravel as Laravel (web middleware)
    participant Comp as Livewire component
    participant DB as MySQL

    Staff->>Apache: GET /clients/5
    Apache->>Laravel: rewrite to public/index.php
    Laravel->>Laravel: StartSession, VerifyCsrfToken, auth
    Laravel->>Comp: mount(Client #5) via route-model binding
    Comp->>DB: SELECT client, progress_reports, payment_records
    Comp-->>Staff: Full HTML page with component state embedded (wire:initial-data)

    Staff->>Apache: Clicks "Save changes" in modal
    Apache->>Laravel: POST /livewire/message/progress-report.show
    Laravel->>Comp: hydrate state, call save()
    Comp->>Comp: validate() against $rules
    Comp->>DB: INSERT/UPDATE progress_reports
    Comp-->>Staff: redirect to clients.show with a flash message
```

> **Important for later sections:** in Livewire 2 every `public` property is serialized into the HTML and every public method can be called by the browser. Blade `@can` only hides buttons. It does **not** protect the action. See [02-review-findings.md](02-review-findings.md).

### 3.3 Deployment architecture (Hostinger shared hosting)

```mermaid
flowchart LR
    Dev["Developer PC<br/>Windows, PHP 8.2, Node"] -- "git push" --> GH[("Git remote")]
    Dev -. "npm run prod<br/>(build assets locally)" .-> Dev

    subgraph Hostinger["Hostinger shared plan"]
        direction TB
        PH["public_html/  (web root)<br/>= whole Laravel project"]
        RHT[".htaccess (root)<br/>RewriteRule ^(.*)$ public/$1"]
        PUB["public/  (index.php, assets)"]
        APP["app/, vendor/, storage/, .env ..."]
        MYSQL[("MySQL (hPanel)")]
        CRON["hPanel Cron Jobs<br/>(not configured yet)"]
        PH --> RHT --> PUB
        PH --- APP
        PUB --> MYSQL
    end

    GH -- "git pull / upload via SSH or File Manager<br/>composer install on server" --> PH
```

How it works today (inferred from the repo, so confirm on the server):

- The **whole project sits inside `public_html`**. A root `.htaccess` (added in `4b399aa`) rewrites every request into `public/`. Laravel's own `public/.htaccess` then sends it to `index.php`.
- `default.php` is Hostinger's placeholder page and was committed by accident.
- `vendor/`, `.env` and compiled assets (`public/assets/js|css|vendor`) are git-ignored. They must be built or uploaded separately.
- No cron job, so the Laravel scheduler and queue workers do not run.

---

## 4. Modules and features

### 4.1 Route map

All routes except `login` need an authenticated session (`auth` middleware). No route uses `can:` middleware.

| Method | URI | Name | Handler | Purpose |
|---|---|---|---|---|
| GET | `/login` | `login` | `Auth\AuthenticatedSessionController@create` | Login form (guest only) |
| POST | `/login` | n/a | `AuthenticatedSessionController@store` | Authenticate. Throttled to 5 attempts per email+IP |
| POST | `/logout` | `logout` | `AuthenticatedSessionController@destroy` | Log out |
| GET | `/` | n/a | Closure, then `welcome.blade.php`, then `@livewire('dashboard')` | Dashboard |
| GET | `/clients` | `clients.all` | `Livewire\Client\All` | List and search clients |
| GET | `/clients/create` | `clients.create` | `Livewire\Client\Create` | New client form |
| GET | `/clients/{client}` | `clients.show` | `Livewire\Client\Show` | Client profile, progress and payments |
| GET | `/clients/{client}/edit` | `clients.edit` | `Livewire\Client\Create` | Edit client (same component) |
| GET | `/users` | `users.all` | `Livewire\User\All` | Staff users: CRUD and role assignment |
| GET | `/roles` | `roles.all` | `Livewire\Role\All` | Roles: create and assign permissions |
| GET | `/change-password` | `change-password` | `Livewire\Auth\ChangePassword` | Change own password |
| GET/PATCH/DELETE | `/profile` | `profile.*` | `ProfileController` (Breeze) | Leftover. Uses Tailwind `<x-app-layout>` and is not linked in the menu |
| GET | `/api/user` | n/a | Closure (Sanctum) | Unused default |

### 4.2 Livewire components

| Component | Route / parent | Public actions | Permission check (view layer only) |
|---|---|---|---|
| `Dashboard` | `/` | none (computes counts in `mount`) | Payment tiles wrapped in `@can('view payment records')` |
| `Payment\All` | inside Dashboard | pagination | `@can('view payment records')` |
| `Client\All` | `/clients` | search (`clientName`), pagination | `@can('view clients')`. Edit button is not gated |
| `Client\Create` | `/clients/create`, `/clients/{id}/edit` | `save()`, live `updated()` validation | `@can('add clients')`, also used for edit |
| `Client\Show` | `/clients/{id}` | none | `@can('view clients')`, Edit link `@can('edit clients')` |
| `ProgressReport\Show` | inside Client\Show | `save()`, `delete($id)`, open/close modal helpers | **none** |
| `Client\Payment` | inside Client\Show | `savePaymentRecord()`, `openAddEditPaymentModal($id)` | `@can('view/add/edit payment records')` |
| `User\All` | `/users` | `save()`, `assignRolesToUser()`, modal helpers | `@can('view/add/edit user accounts')` |
| `Role\All` | `/roles` | `saveRole()`, `assignPermissions()` | **none** |
| `Auth\ChangePassword` | `/change-password` | `save()` | n/a (own account) |

### 4.3 Authorization model

- **Spatie laravel-permission**, guard `web`.
- Permissions are seeded by `database/seeders/PermissionSeeder.php`:

| Area | Permissions |
|---|---|
| Clients | `view clients`, `add clients`, `edit clients` |
| User accounts | `view user accounts`, `add user accounts`, `edit user accounts` |
| Payments | `view payment records`, `add payment records`, `edit payment records` |
| *(missing)* | progress reports, roles/permissions management, dashboard |

- One role is seeded, `Admin`, with all permissions.
- Checks live **only in Blade** (`@can`). No Policies, Gates, route middleware or `$this->authorize()` calls exist.
- Sidebar menu (`resources/menu/verticalMenu.json`) is static. Every user sees every item.

### 4.4 Auditing

- `created_by` / `updated_by` columns exist on `clients`, `progress_reports`, `payment_records` and `users`. `deleted_by` exists on `progress_reports` and `payment_records`.
- `User` sets `created_by`/`updated_by` in model events. The other models set `created_by` manually in components, which **overwrites it on every edit**. `updated_by` is never set for clients, progress reports or payments.
- `ProgressReport` and `PaymentRecord` use **soft deletes** and record `deleted_by` in a `deleting` hook.

---

## 5. Data model

### 5.1 Entity relationship diagram (current)

```mermaid
erDiagram
    users ||--o{ clients : "created_by / updated_by"
    users ||--o{ progress_reports : "created_by / updated_by / deleted_by"
    users ||--o{ payment_records : "created_by / updated_by / deleted_by"
    users ||--o{ users : "created_by / updated_by"
    clients ||--o{ progress_reports : "has many"
    clients ||--o{ payment_records : "has many"

    users }o--o{ roles : "model_has_roles"
    users }o--o{ permissions : "model_has_permissions"
    roles }o--o{ permissions : "role_has_permissions"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        boolean is_active "default true, NOT enforced at login"
        bigint created_by FK
        bigint updated_by FK
        timestamps created_updated
    }
    clients {
        bigint id PK
        string name
        date start_date
        string telephone
        date dob
        string email UK
        string emergency_contact_name
        string emergency_contact_number
        string street
        string town
        string parish
        boolean is_on_diet_plan
        string diet_plan_description "nullable"
        string bmi "stored as text"
        string bone "stored as text"
        string muscle "stored as text"
        string fat "stored as text"
        string water "stored as text"
        string body_type
        string workout_plan
        string target_areas "CSV list"
        string personal_training
        bigint created_by FK
        bigint updated_by FK
        timestamps created_updated
    }
    progress_reports {
        bigint id PK
        bigint client_id FK
        date date
        string weight "stored as text"
        string waist
        string thigh
        string leg
        string arm
        string bust
        bigint created_by FK
        bigint updated_by FK
        bigint deleted_by FK
        timestamp deleted_at
        timestamps created_updated
    }
    payment_records {
        bigint id PK
        bigint client_id FK
        date date_paid
        date period_start
        date period_end
        decimal amount "10,2"
        bigint created_by FK
        bigint updated_by FK
        bigint deleted_by FK
        timestamp deleted_at
        timestamps created_updated
    }
    roles {
        bigint id PK
        string name
        string guard_name
    }
    permissions {
        bigint id PK
        string name
        string guard_name
    }
```

Framework tables not shown: `password_resets`, `failed_jobs`, `personal_access_tokens`. The pivot tables `model_has_roles`, `model_has_permissions` and `role_has_permissions` appear as the many-to-many links above.

### 5.2 Eloquent relationships

| Model | Relationship | Defined? |
|---|---|---|
| `Client` | `progressReports()` hasMany | yes |
| `Client` | `paymentRecords()` hasMany | **no** (queried manually) |
| `ProgressReport` | `client()` belongsTo | yes |
| `PaymentRecord` | `client()` belongsTo | yes |
| any | `creator()` / `updater()` belongsTo User | **no** |
| `User` | roles/permissions via `HasRoles` | yes |

No model declares `$fillable` or `$casts` apart from `User`, so dates and numbers come back as strings.

### 5.3 Reference data that is hard-coded

- **Parishes** (14 Jamaican parishes) in `Client\Create::mount()`
- **Target areas** (Arms, Back, Chest, Core, Glutes, Legs, Shoulders) in `Client\Create::mount()`
- **Body types** in the Blade view
- **Currency** shown as `$` with no formatting

---

## 6. Process flowcharts

### 6.1 Login

```mermaid
flowchart TD
    A([Staff opens any URL]) --> B{Authenticated?}
    B -- yes --> Z([Requested page])
    B -- no --> C[Redirect to /login]
    C --> D[Submit email + password]
    D --> E{More than 5 failed attempts<br/>for this email+IP?}
    E -- yes --> F[Show throttle message] --> C
    E -- no --> G{Credentials valid?}
    G -- no --> H[RateLimiter hit, show 'auth.failed'] --> C
    G -- yes --> I[Regenerate session]
    I --> J([Redirect to intended page / dashboard])
    G -. "is_active is NOT checked" .-> I
```

### 6.2 Create or edit client

```mermaid
flowchart TD
    A([Menu: Add Client<br/>or Edit button]) --> B{Route}
    B -- "/clients/create" --> C["mount with empty Client<br/>defaults: body_type=endomorph, start_date=today"]
    B -- "/clients/{id}/edit" --> D["mount with existing Client<br/>split target_areas CSV into array"]
    C --> E{"@can('add clients')"}
    D --> E
    E -- no --> X[Show 'no permission' text]
    E -- yes --> F[Form: personal, address, diet,<br/>initial measurements, plan, target areas]
    F --> G[Each field change: validateOnly]
    G --> H[Click Save]
    H --> I[Append client id to email unique rule]
    I --> J{validate}
    J -- fails --> F
    J -- passes --> K[target_areas = implode CSV<br/>created_by = current user]
    K --> L[(INSERT / UPDATE clients)]
    L --> M([Redirect to clients.show + flash 'stored successfully'])
```

### 6.3 Client profile: progress reports and payments

```mermaid
flowchart TD
    A(["/clients/{id}"]) --> B["Client/Show: profile + initial measurements"]
    B --> C["ProgressReport/Show<br/>paginated, newest first"]
    B --> D["Client/Payment<br/>paginated by date_paid desc"]

    C --> C1[Add / Edit button opens Bootstrap modal]
    C1 --> C2[openAddEditProgressReportModal id]
    C2 --> C3[Enter date, weight, waist, thigh, leg, arm, bust]
    C3 --> C4{validate: all required}
    C4 -- ok --> C5[(save, set created_by)] --> R([Redirect back to profile + flash])
    C --> C6[Delete button, confirm modal]
    C6 --> C7[delete id: soft delete + deleted_by] --> R

    D --> D0{"@can('view payment records')"}
    D0 -- no --> DX[No-permission text]
    D0 -- yes --> D1["Record Payment (add) / Edit (edit) modal"]
    D1 --> D2[date_paid, period_start, period_end, amount]
    D2 --> D3{validate: required, numeric}
    D3 -- ok --> D4[(save, client_id = this client, created_by)] --> R
```

### 6.4 User and role management

```mermaid
flowchart TD
    subgraph Users["/users: User\All"]
        U1[Search + paginated list] --> U2{Add or Edit?}
        U2 -- Add --> U3[name, email, password] --> U4[(Hash password, save, created_by via model event)]
        U2 -- Edit --> U5[name, email, active/disabled,<br/>optional password change] --> U6[(save, updated_by)]
        U1 --> U7[Roles modal: tick roles] --> U8[(syncRoles)]
    end

    subgraph Roles["/roles: Role\All"]
        R1[List all roles] --> R2[Add Role modal: name] --> R3[(save role)]
        R1 --> R4[Permissions modal: tick permissions] --> R5[(syncPermissions)]
    end

    U8 -. "user gets the role's permissions" .-> R5
```

### 6.5 Dashboard

```mermaid
flowchart LR
    A(["/ (dashboard)"]) --> B["Dashboard::mount"]
    B --> C[(COUNT clients)]
    B --> D[(COUNT clients started this month)]
    B --> E[(SUM + COUNT payments this month)]
    C & D & E --> F[Render tiles]
    F --> G{"@can('view payment records')"}
    G -- yes --> H[Show payment tiles + Payment\All table]
    G -- no --> I[Hide payment tiles<br/>values are still in page source]
```

---

## 7. Screens (page inventory)

| # | Page | URL | Main UI elements |
|---|---|---|---|
| 1 | Login | `/login` | Email, password, remember me |
| 2 | Dashboard | `/` | Greeting, 4 stat tiles, latest payments table |
| 3 | Clients list | `/clients` | Debounced search, table (name, tel, email, emergency contact), view/edit icons, pagination |
| 4 | Add / Edit client | `/clients/create`, `/clients/{id}/edit` | Long single-page form |
| 5 | Client profile | `/clients/{id}` | Details card, initial measurements card, progress table + modals, payments table + modal |
| 6 | Users | `/users` | Search, table with status badge, add/edit modal, roles modal |
| 7 | Roles | `/roles` | Role table, add-role modal, permissions modal |
| 8 | Change password | `/change-password` | New password + confirm |
| 9 | Profile (orphan) | `/profile` | Breeze Tailwind page. Probably broken with the Sneat layout |

The navigation menu has Dashboard, Client Management (Add Client, View Clients), User Management (Users, Roles) and Change Your Password. Logout is in the avatar dropdown.

---

## 8. Configuration and environment

| Item | Current | Notes |
|---|---|---|
| `SESSION_DRIVER` | `file` (default) | Fine for shared hosting |
| `SESSION_LIFETIME` | 120 min | n/a |
| `QUEUE_CONNECTION` | `sync` presumed | No background jobs |
| `MAIL_*` | configured in `.env` | Not used by any feature (password reset routes removed) |
| Locale | `LocaleMiddleware` supports en/fr/de/pt from session | Template leftover. Only `lang/en` exists |
| `config/variables.php` | ThemeSelection template metadata | Feeds page `<meta>` description, keywords and canonical URL |

---

## 9. Testing

- `tests/` holds only the **Breeze default tests** (registration, password reset, email verification, profile). Most of those routes were removed, so these tests will fail.
- `phpunit.xml` has the SQLite in-memory lines **commented out**, and the tests use `RefreshDatabase`. **Running `php artisan test` would wipe the database configured in `.env`.** Do not run the tests until this is fixed (see roadmap Phase 0).
- No tests cover clients, progress, payments, users or roles.
