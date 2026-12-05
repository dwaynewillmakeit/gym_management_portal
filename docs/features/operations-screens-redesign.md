# Feature: Memberships, Expenses, Training Groups and trainer dashboard redesign (Stitch, part 4)

**Status:** Complete (2026-12-04), commit "Operations screens redesign"

## User outcome
Staff get the same header-card layout on the Membership Overview and Expenses pages as on the
Financial Summary, can renew an expiring membership or log a group workout in one click, and can
use these pages on a phone. Trainers see their own clients on the dashboard with a Log button
for each.

## Source
Stitch export `stitch_gym_management_ui_redesign (3).zip` (product owner, 2026-12-04): Membership
Overview, Expenses, Training Groups list, training group page and a trainer's dashboard
("Trainer Hub"), desktop and mobile. Tailwind HTML; layout reference only, rebuilt with Sneat
Bootstrap 5 classes and Boxicons. All pages already existed; no data or calculation changes.

## Requirements (from the export, C100)
- Membership Overview: header card (title, date · upcoming · purchases & renewals this month,
  Purchase button, Overview / All memberships / Membership plans pills); KPI cards with icons
  (Active clients, Expiring soon, Expired, Membership income); Approaching expiry with a Renew
  button; Active by plan bars; recent purchases / renewals as lists with status badges.
- Expenses (and Other Income, same screen): header card with Categories / Add buttons and the
  finance section pills (shared partial `finance/partials/section-pills`); table columns paired
  (description & payee, method & recorded by), category badge, outline Edit / Delete.
- Training Groups: search with icon, Active / All / Inactive pills with counts, member count with a
  capacity bar, Log (group workout), View, Edit, Deactivate.
- Group page: header card (back link, name, status, description, Progress and Log group workout
  buttons, capacity bar); trainers with initials; members list limited to the first 10 with
  "Show all".
- Trainer dashboard: "My assigned clients" card (first 6, initials, Log button each, View all).
- Phones: card lists for expenses, groups, group members and expiring memberships; Expenses
  filters fold behind a "Filters" button showing the date range; short membership income;
  members shown before trainers on the group page.

## Business rules
- No permission changes. Renew needs `renew` (`MembershipPolicy`); Log on groups needs
  `createForGroup` (`WorkoutLogPolicy`, so only active groups) and leads to today's first
  scheduled group session, else the group's current plan (pick a workout there), else no button,
  because a group log starts from a session or plan workout (C58; `TrainingGroup::logUrl()`; fixed
  2026-12-05, the button first opened the editor with neither and got a 404); Log on clients needs
  `createForClient` and an active client; pills and links follow the permission of the page they
  open; trainers with only `view assigned clients` still see just the active groups they lead,
  without status pills.
- Figures still come from the existing queries (`Client::withMembershipStatus`,
  `Client::withCurrentTrainer`, the overview's income sum).

## Assumptions (R62)
- The Membership Overview's separate Upcoming / Purchases / Renewals cards become the header line
  (hidden on phones); the "Expiring memberships" button becomes "View all" on the Approaching
  expiry card; rows the user can't renew show View.
- Group page lists the first 10 current members, then "Show all"; past members stay folded.
- Trainer dashboard: no "Log workout" quick action (logging needs a client), the assigned-clients
  card gives a Log button per client instead; first 6 clients by name.
- Membership income on phones uses `Money::formatCompactCents` (display only).
- Categories page is unchanged (not in the export).

## Acceptance criteria
- [x] Five screens laid out as designed, permissions unchanged.
- [x] Phone layouts (cards, folded filters, short income).
- [x] Existing tests pass; new tests for the trainer clients card, expense pills / actions, Renew on
  the overview, group status counts / Log button, and the member list limit.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- `Livewire/Membership/Overview.php` (`incomeCompact`), `livewire/membership/overview.blade.php`.
- `livewire/finance/transactions.blade.php`, new `finance/partials/section-pills.blade.php` and
  `finance/partials/entry-actions.blade.php`; `finance/summary.blade.php` uses the shared pills.
- `Livewire/TrainingGroup/All.php` (`statusCounts`, `canLog`), `training-group/all.blade.php`;
  `Livewire/TrainingGroup/Show.php` (`canLog`, `MEMBER_PREVIEW`, `showAllMembers`),
  `training-group/show.blade.php`; new partials `capacity`, `row-actions`, `member-name`,
  `remove-member-form`.
- `Livewire/Dashboard.php` (`assigned`, `ASSIGNED_PREVIEW`), `livewire/dashboard.blade.php`.
- Tests: `tests/Feature/OperationsScreensRedesignTest.php` (5).

## Verification (2026-12-04)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **462 passed, 0 failed** | In-memory SQLite; 457 before, +5 new tests |
| Browser, desktop 1440 px | Membership Overview, Expenses, Training Groups, group page (admin); dashboard as trainer (assigned clients, Next up) | Demo DB |
| Browser, phone 375 px | Same pages; status pills fit, Expenses filters fold and stay open while filtering, short income | Chrome emulation |
| Asset build | Not needed | No CSS / JS file changes |

## Deferred
- Categories page pills and other screens not in the export.
