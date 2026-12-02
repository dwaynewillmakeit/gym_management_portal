# Review Findings and Improvement Suggestions

> Reviewed `main` at `4b399aa` on 2026-12-01. Severity: 🔴 Critical, 🟠 High, 🟡 Medium, 🟢 Low.
> Each item has a short **fix** line. The roadmap ([03-roadmap.md](03-roadmap.md)) puts them in order.

---

## 1. Security

### 🔴 S1. Permissions are cosmetic: Livewire actions are not authorized
`@can` in Blade only hides buttons. Any logged-in user can call any public Livewire method from the browser console or with a crafted `/livewire/message/*` request. No component calls `$this->authorize()`, and no Policies or route `can:` middleware exist.

Affected: `Client\Create::save`, `Client\Payment::savePaymentRecord`, `ProgressReport\Show::save/delete`, `User\All::save/assignRolesToUser`, `Role\All::saveRole/assignPermissions`.

**Fix:** add Policies (`ClientPolicy`, `PaymentRecordPolicy`, `ProgressReportPolicy`, `UserPolicy`, `RolePolicy`). Call `$this->authorize(...)` in `mount()` **and** in every action. Add `->middleware('can:...')` to routes.

### 🔴 S2. Privilege escalation through the Roles page
`/roles` (`app/Http/Livewire/Role/All.php`) has **no permission check at all**, not even in the view, and no permission exists for managing roles. Any staff member can open it and give every permission to a role they hold. They can also call `User\All::assignRolesToUser` directly to give themselves `Admin`.

**Fix:** add `manage roles` (and `assign roles`) permissions. Gate the route, the component and both actions. Stop non-admins from editing the `Admin` role or assigning it.

### 🟠 S3. Disabled users can still log in
`users.is_active` is editable in the UI but never checked. `LoginRequest::authenticate()` calls `Auth::attempt()` with email and password only, and existing sessions stay valid after a user is disabled.

**Fix:** `Auth::attempt([...credentials, 'is_active' => true])`. Add a small middleware that logs out inactive users on each request.

### 🟠 S4. Records can be tampered with by ID (IDOR)
- `ProgressReport\Show::delete($id)` runs `ProgressReport::find($id)` with no check that the record belongs to the current client. It can delete any client's report. If `$id` is 0 it crashes on `null->delete()`.
- `Client\Payment::openAddEditPaymentModal(PaymentRecord $p)` loads **any** payment by ID. `savePaymentRecord()` then sets `client_id` to the current client, which **moves another client's payment** onto this client.
- `ProgressReport\Show::openAddEditProgressReportModal` has the same pattern.

**Fix:** always load through the parent relation (`$this->client->progressReports()->findOrFail($id)`) and authorize.

### 🟠 S5. Hidden data still reaches the browser
Livewire 2 serializes public properties into the page HTML. `Dashboard` computes `$totalPaymentAmountThisMonth` and `$numberOfPaymentsThisMonth` for **every** user. They are only hidden visually, so "View source" shows them.

**Fix:** only compute sensitive values when the user has permission. Pass them as `render()` view data, not public properties.

### 🟠 S6. Hosting layout exposes the whole project under the web root
The whole project lives in `public_html`, protected only by the root `.htaccess` rewrite. If `mod_rewrite` is ever disabled or the file is overwritten (for example by a Hostinger tool), `.env` (DB password, APP_KEY), `storage/logs` and `vendor` become downloadable.

**Fix (preferred):** move the project to `~/laravel-app` (outside `public_html`). Point `public_html` at `laravel-app/public` with a symlink, or copy `public/` contents and adjust paths in `index.php`. **Fix (minimum):** add explicit deny rules to the root `.htaccess` for dotfiles, `storage`, `vendor`, `.git`, `composer.*` and `artisan`.

### 🟡 S7. Unsupported framework and runtime versions
Laravel 9 (security fixes ended Feb 2024), Livewire 2 and PHP 8.0/8.1 are all end-of-life, so newly found vulnerabilities will not be patched. **Fix:** upgrade (roadmap Phase 2).

### 🟡 S8. Changing a password does not ask for the current password
`Auth\ChangePassword` changes the password without the current one, so a hijacked or unattended session can lock out the real user. **Fix:** add a `current_password` rule, then regenerate the session.

### 🟢 S9. Smaller hardening items
- `ProfileController::destroy` lets any user delete their own account. Remove the profile routes or the delete action.
- Unused Sanctum `/api/user` route. Remove it or disable the API routes.
- Confirm `APP_DEBUG=false` and `APP_ENV=production` on Hostinger.
- `config/variables.php` puts the template vendor's URL in `<link rel="canonical">`. Set `noindex` instead (it is an internal app).

---

## 2. Data integrity and model design

| # | Sev | Finding | Fix |
|---|---|---|---|
| D1 | 🟠 | Editing a client, progress report or payment **overwrites `created_by`** with the editor. `updated_by` is never set. | One `HasAuditColumns` trait with `creating`/`updating` hooks. Remove the manual assignments. |
| D2 | 🟡 | Measurements (`bmi`, `bone`, `muscle`, `fat`, `water`, `weight`, `waist`, …) are stored as `VARCHAR`, so they cannot be charted, sorted or compared reliably. | Migrate to `decimal(6,2)` with `$casts`. Validate as `numeric`, `min:0`. |
| D3 | 🟡 | Two different measurement sets: the initial assessment on `clients` (BMI, bone, muscle, fat, water) and progress reports (weight, waist, thigh, leg, arm, bust). There is no single history of the client's body over time. | Use one **`body_assessments`** table holding all metrics. Treat the first one as the "initial" assessment (see target ERD in the roadmap). |
| D4 | 🟡 | Payments: no check that `period_end > period_start`, `amount` can be negative or zero, no payment method or reference, no overlap check. | Rules `after:period_start`, `gt:0`. Add `method`, `reference`, `notes`. |
| D5 | 🟡 | A client has **no membership status**. "Is this member paid up?" can only be answered by reading the payments table. | Derive status from the latest `period_end` (Active / Expiring / Overdue) now. Later add membership plans. |
| D6 | 🟡 | `clients.email` is required and unique. Some members may have no email or share a family email. | Make it nullable and unique when present. Consider making telephone the key contact. |
| D7 | 🟢 | `target_areas` is a CSV string. | Cast to JSON array (`json` column) or use a pivot table if reporting is needed. |
| D8 | 🟢 | Clients cannot be deactivated or deleted. Former members stay in all counts. | Add `status` plus soft deletes on `clients`. |
| D9 | 🟢 | Models have no `$fillable`/`$casts`. Dates are strings and formatted by hand with `date()`/`strtotime()` in Blade. | Add casts (`date`, `decimal:2`, `boolean`) and use Carbon formatting. |
| D10 | 🟢 | `Client::paymentRecords()`, `creator()` and `updater()` relations are missing. | Add them. |
| D11 | 🟢 | `DatabaseSeeder` creates 30 fake users and does not call `PermissionSeeder`. Running `db:seed` in production would add fake accounts. | Call `PermissionSeeder` and an admin seeder. Keep factories for local/testing only. |

---

## 3. Code quality and maintainability

| # | Sev | Finding | Fix |
|---|---|---|---|
| C1 | 🟡 | About 55 **template demo controllers and views** (`app/Http/Controllers/{cards,dashboard,user_interface,…}`, `resources/views/content/*`) are unrouted dead code. | Delete them. |
| C2 | 🟡 | Breeze leftovers: Tailwind views/components, `tailwind.config.js`, `vite.config.js`, auth controllers for removed routes, `ProfileController`, failing tests. | Remove them, or rebuild the needed pieces (password reset) in the Sneat layout. |
| C3 | 🟡 | Two asset pipelines (Mix plus an unused Vite config). | Pick one. Vite is the Laravel default from v10. |
| C4 | 🟡 | Business rules live in components: no service or action classes, no Form Requests, hard-coded lists (parishes, target areas, body types). | Move reference lists to `config/gym.php` or enums. Use Livewire 3 Form objects. Add small Action classes (`RecordPayment`, `SaveClient`). |
| C5 | 🟢 | `Client\Create::buildTargetAreaString()` is unused. There are stray `dd()` comments and an empty `ClientController` stub. `fruitcake/laravel-cors` is redundant. | Clean up. |
| C6 | 🟢 | Duplicate HTML `id`s inside loops (for example `permission-checkbox`), so clicking a label toggles the wrong box. | Use unique ids (`permission-{{ $permission->id }}`). |
| C7 | 🟢 | `Payment\All` lazy-loads `client` per row (N+1). | `PaymentRecord::with('client')`. |
| C8 | 🟢 | Indexes: there is no index on `clients.name` (searched with `LIKE`), `payment_records.date_paid` or `progress_reports.date`. | Add indexes when the data grows. |
| C9 | 🟡 | **No meaningful tests.** The existing tests point at the live DB (see spec section 9). | Use SQLite in memory for tests. Add feature tests for each permission and each action. |

---

## 4. UX and page-level improvements

### Global / layout
- **Menu ignores permissions.** Every user sees User Management, Roles and so on, then hits "no permission" text. Filter menu items by a `permission` key in `verticalMenu.json`.
- Navbar user dropdown **always says "Admin"** (hard-coded in `navbar.blade.php`). Show the user's actual role(s).
- Typos: "Change **You** Password" (menu), "You **done** have permission" (client views). Menu slug for change-password is `dashboard-analytics`, so the wrong item highlights.
- Page `<title>` is "Dashboard" on every page, and meta tags show template branding. Set a title per page and the gym's name.
- Flash messages appear above the navbar. Move them into the content area or use toasts.
- Replace "no permission" text blocks with a proper **403 page**.
- Currency: show `J$` with `number_format`.

### Dashboard
- Add useful widgets: **memberships expiring in the next 7 days**, **overdue members**, revenue this month vs last month, new clients trend (ApexCharts is already loaded but unused).
- "Latest payments" table: limit to 5–10 rows with a "View all" link to a dedicated Payments page.

### Clients list
- Add a **membership status badge** (Active / Expiring / Overdue) and the last payment date.
- Filters: status, parish, start-date range. Sortable columns.
- Respect `edit clients` for the edit icon. Make the whole row clickable.
- Export to CSV.

### Add / Edit client
- The form is one long page. Split it into **sections or tabs** (Personal → Contact/Emergency → Health & Diet → Assessment → Plan).
- On edit, the title should say "Edit Client" and use `edit clients`.
- Validate phone numbers with a Jamaican format mask. Make DOB a date with an age display.
- `workout_plan` and `personal_training` are free text. Consider choosing from a list of plans or trainers.

### Client profile
- Header with name, age, status badge, membership expiry and quick actions (Record payment, Add progress).
- Tabs: Overview | Progress | Payments | Notes.
- **Progress chart** (weight, waist, etc. over time) once measurements are numeric.
- Progress modal title still says "Modal title". The Save button sits outside the `<form>`, so pressing Enter does nothing.
- Pre-fill a new payment's `period_start` with the day after the last `period_end`, and `period_end` with +1 month.
- Permissions for progress reports (view/add/edit/delete) do not exist yet.
- Allow deleting payments (soft delete exists in the DB but is not in the UI) with a reason.

### Users and roles
- Roles page: edit or rename a role, show the user count per role, protect the `Admin` role.
- Group permissions by area with "select all" in the permissions modal.
- Users: force a password change on first login, show last login time.

### Missing pages
- **Payments** index (all payments, filter by date range, export): the component exists but has no route.
- **Forgot password / reset** in the Sneat style (needs working mail on Hostinger).
- **Reports** page (revenue by month, active members by month).
- **403 / 404 / 500** error pages in the gym's branding.

---

## 5. Hosting and operations (Hostinger shared)

| # | Finding | Suggestion |
|---|---|---|
| H1 | No documented deploy process. `vendor/` and compiled assets are not in git. | Write a deploy script (SSH): `git pull && composer install --no-dev -o && php artisan migrate --force && php artisan optimize`. Build assets locally and commit them, or upload them. Hostinger shared plans usually have no Node. |
| H2 | No scheduler or queue. | Add one hPanel cron: `* * * * * cd ~/laravel-app && php artisan schedule:run >> /dev/null 2>&1`. Use the `database` queue driver, processed by `queue:work --stop-when-empty` from the scheduler. Long-running workers are not allowed on shared hosting. |
| H3 | No application-level backups. | Hostinger's backups depend on the plan. Add `spatie/laravel-backup` (DB dump, scheduled daily, copied off-site to Google Drive/S3/email), or at least a weekly mysqldump cron. |
| H4 | No error visibility in production. | Use the `daily` log channel with a 14-day retention. Optionally email on errors or use a free Sentry/Flare tier. |
| H5 | `default.php` (Hostinger placeholder) committed. | Delete it. |
| H6 | No staging. | Use a Hostinger subdomain (for example `staging.yourdomain`) with its own DB to test upgrades before production. |

---

## 6. Top 10 summary

1. 🔴 Authorize every Livewire action with Policies (S1)
2. 🔴 Lock down Roles / role assignment (S2)
3. 🟠 Block inactive users (S3)
4. 🟠 Scope record lookups to the client (S4)
5. 🟠 Move the app out of `public_html`, or at least harden `.htaccess` (S6)
6. 🟠 Fix the audit columns (D1)
7. 🟡 Make tests safe, then add tests for permissions (C9)
8. 🟡 Remove template and Breeze dead code (C1, C2)
9. 🟡 Upgrade Laravel, Livewire and PHP (S7)
10. 🟡 Membership status plus a permission-aware menu: the biggest UX wins (D5, section 4)
