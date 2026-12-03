# Feature: MVP 16 — Administration and audit

**Status:** Complete (2026-12-03)

## User outcome
Admins (and staff given the permission) browse an audit history of who changed what and when:
record changes with old and new values, staff logins, role and permission changes and staff
account changes. Admins change the gym details and the payment methods on a Settings page
instead of asking for a config / `.env` change.

## Confirmed requirements (product owner, 2026-12-03)
- Storage (C80): an own `audit_logs` table, written automatically by the existing
  `HasAuditColumns` trait; no new package.
- Scope (C81): create / update / delete / restore of business records with old → new values;
  staff logins, logouts and failed logins; role and permission changes; staff account changes.
- Settings (C82): gym details (name, address, phone, email) and payment methods are editable on a
  Settings page; everything else stays in `config/gym.php`.
- Access (C83): new permission `view audit log` (Admin through `Gate::before`); audit entries are
  kept indefinitely, never edited or deleted.

## Business rules (assumptions R56–R57)
- **Audit entries (R56)**: one row per event: event, record type and id, a readable label (the
  record's name / title when it has one), user (null = System: console commands, seeders,
  migrations), old and new values (JSON), IP address, time.
  - Models with `HasAuditColumns` log `created` (new values), `updated` (only changed fields, old
    and new), `deleted` (soft or hard, old values) and `restored`. `id`, timestamps, the audit
    columns and `remember_token` are left out; `password` is never stored (a password change
    shows as `[hidden]`). An update that only touches left-out columns is not logged. Strings
    longer than 1000 characters are cut.
  - Not logged: child rows written in bulk or replaced on save (routine / plan set rows, workout
    log exercises and sets, position reordering); the parent's own changes are logged.
  - Auth: `login`, `logout`, `login_failed` (attempted email, never the password; the matching
    staff account, if any, as the record; user = System because nobody is signed in).
  - Roles: `role_created`, `role_renamed`, `permissions_changed` (removed / added permissions) on
    the role; `roles_changed` (old / new role names) on the user, also when trainer onboarding
    adds the Trainer role.
  - Settings: one `settings_changed` entry per save listing only the changed gym details or
    methods ("Label (inactive)"), instead of the raw JSON row.
  - Audit page: newest first, 25 per page; filters: event, record type, user, date range, record
    id; each entry expands to an old → new table. Times in the gym timezone.
- **Settings (R57)**: stored in a `settings` table (key, JSON value, audit columns) and applied over
  `config('gym.*')` on every request (cached; the cache is cleared on save), so existing code keeps
  reading `config()`. Without a saved value the `.env` / config default applies.
  - Gym details: name required (max 150), address (max 255), phone (max 50), email (valid, max
    150) optional.
  - Payment methods: label required (max 50), unique; key made from the label on creation and
    never changed (stored records keep it); methods can be renamed and deactivated but not
    deleted; at least one active. Only active methods are offered and accepted for new entries;
    labels of inactive methods still show on old records and reports; editing an old finance entry
    may keep its inactive method.
  - Permission `manage settings` (Admin through `Gate::before`). Saving writes an audit entry.

## Acceptance criteria
- [x] Creating, editing and deleting a client / payment / expense writes audit entries with the
      right user and old → new values; passwords never appear.
- [x] Login, logout and failed login are logged.
- [x] Role created / renamed, permissions changed and user roles changed are logged.
- [x] Audit page lists and filters entries; 403 without `view audit log`.
- [x] Settings page saves gym details and payment methods; receipts / emails use the new details;
      new payment forms offer only active methods; old records keep their labels; 403 without
      `manage settings`.
- [x] Menu shows Administration links only with the permissions.

## Deferred
- Per-record history on each detail page, audit export, retention / pruning, settings for
  membership days and WhatsApp codes, auditing of bulk child rows.

## Dependencies
- Phase 1 audit columns (`HasAuditColumns`), MVP 01 / 03 / 13 / 14 (payment methods, gym
  details). Decisions C80–C83, R56–R57.

## UI approach
- Direct implementation. Reference screens: Finance entries list (filters, table, pagination),
  Finance categories (add / rename / deactivate), card forms.

## Implementation
- Migrations `2026_12_03_000019_create_audit_logs_table`, `2026_12_03_000020_create_settings_table`.
- `App\Models\AuditLog` (append-only), `App\Models\Setting`; `Support\Audit\AuditTrail` (only
  writer); `HasAuditColumns` hooks created / updated / deleted / restored; auth listeners in
  `EventServiceProvider`; role / permission / user-role entries in `Role\All`, `User\All`,
  `Trainer\All`.
- `Support\Settings\GymSettings` (apply in `AppServiceProvider::boot`, save, cache);
  `config/gym.php` gains `payment_method_labels` (labels of every method, used by models and the
  financial report); `payment_methods` stays the active list. Finance entry form keeps an edited
  entry's inactive method.
- `PermissionSeeder`: `view audit log`, `manage settings`; `AuditLogPolicy`, `SettingPolicy`.
- `Livewire\Admin\{AuditLog, Settings}` with views in `resources/views/livewire/admin/`; routes
  `audit.index` (`/audit-log`), `settings.edit` (`/settings`); "Administration" menu group.
- Tests: `tests/Feature/Admin/AuditLogTest.php` (6), `SettingsTest.php` (5).

## Verification
- `php artisan test`: 426 passed, 0 failed (in-memory SQLite).
- Browser check on the scratch database: trainer gets 403 on `/audit-log` and no Administration
  menu; failed login, login and logout entries recorded; Settings page saved gym details and a
  new / deactivated payment method; expense form offers only active methods while the filter
  lists all; audit entry expands to an old → new table; mobile layout (scrolling table). Fixed
  during the check: settings entries showed raw JSON and the row id (now readable
  `settings_changed` entries, `id` left out of diffs). No server errors.
- Not verified: MySQL (JSON columns, cache on Hostinger), audit volume on the production data
  backfills.

## Known limitations
- Bulk child rows and query-builder updates are not audited (R56).
- Console work (backfills, seeders) is recorded with user "System"; the release backfills will add
  many entries at once.
- Existing records have no history before the release.
