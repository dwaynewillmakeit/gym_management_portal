# Feature: Users, Roles, Audit Log and Settings redesign (Stitch, part 6)

**Status:** Complete (2026-12-04), commit "Admin screens redesign"

## User outcome
The administration pages (Settings, Audit Log, Users, Roles) share one header card with pills to
move between them. Users show their roles and status at a glance and can be filtered by status,
Roles show how many users hold each role, and the Audit Log reads as cards on a phone with the
less used filters folded away.

## Source
Stitch export `stitch_gym_management_ui_redesign (5).zip` (product owner, 2026-12-04): Users,
Roles and Audit Log, desktop and mobile. Tailwind HTML; layout reference only, rebuilt with Sneat
Bootstrap 5 classes and Boxicons. All pages already existed (MVP 02 users / roles, MVP 16 audit
and settings); no schema, permission or audit changes.

## Requirements (from the export, C102)
- Header card on each admin page with Settings / Audit Log / Users / Roles pills
  (`livewire/admin/partials/section-pills`); the Settings page gets the same header (not in the
  export, keeps the four pages consistent).
- Users: header with "N staff accounts · X active, Y disabled" and Add User; search with icon plus
  a status filter (any / active / disabled); table with avatar initials, email, role badges
  ("No role" when none), status badge, Edit and Roles; one card per user on phones.
- Roles: header with the role count and Add Role; table with assigned users, created and updated
  dates; Admin shows "Always has every permission" instead of actions; phone list
  ("2 users · Dec 03"); permissions modal wider and scrollable, two columns of checkboxes.
- Audit Log: header with the entry count; Event and User filters always visible, dates, record
  type and record ID folded behind a button on phones; table on desktop, cards on phones; the
  changed fields open inline (`admin/partials/audit-changes`).

## Business rules
- No permission changes. Pills follow the existing checks: Settings `update` on `Setting`, Audit
  Log `viewAny` on `AuditLog`, Users `view user accounts`, Roles `manage roles`; they show only
  when the user can open two or more of these pages.
- Edit needs `update` on the user, Roles needs `assignRoles`; the Admin role still cannot be
  renamed or have its permissions changed (component rules unchanged).
- Status counts and role names go to view data only (`counts`, eager-loaded `roles:id,name`).

## Assumptions (R64)
- The create-user modal has no role select (as before); roles are set with the Roles button,
  which was labelled "Assign Roles".
- Audit changes open inline under the entry instead of a "Recorded Changes" modal.
- No phone bottom navigation (the app shell stays as it is).
- Roles header subtitle "each user gets the permissions of their roles" (export placeholder text
  replaced).
- The status filter reads "Any status" so it fits next to the search on a phone.

## Acceptance criteria
- [x] Three exported screens laid out as designed, Settings header matched; permissions unchanged.
- [x] Phone layouts (user and audit cards, role list, folding audit filters, pills fit).
- [x] Existing tests pass; new tests for admin pills, user counts / status filter / role badges,
  role assigned counts and the audit header / phone cards.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- New `livewire/admin/partials/section-pills.blade.php`, `admin/partials/audit-changes.blade.php`;
  `admin/settings.blade.php`, `admin/audit-log.blade.php`.
- `app/Livewire/User/All.php` (status filter, counts, roles), `user/all.blade.php`, new
  `user/partials/row-actions.blade.php`.
- `app/Livewire/Role/All.php` (`withCount('users')`), `role/all.blade.php`, new
  `role/partials/row-actions.blade.php`.
- Tests: `tests/Feature/AdminScreensRedesignTest.php` (4).

## Verification (2026-12-04)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **470 passed, 0 failed** | In-memory SQLite; 466 before, +4 new tests |
| Browser, desktop 1440 px | Users, Roles, Audit Log, Settings (admin) | Demo DB |
| Browser, phone 375 px | Pills fit, user cards, role list, audit cards, audit filters fold open | Chrome emulation; fixed the Admin badge wrapping and the cut-off status select |
| Asset build | Not needed | No CSS / JS file changes |

## Deferred
- Role select when creating a user, and a "Recorded Changes" modal (see R64).
