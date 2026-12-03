# Feature: MVP 15 — Operational dashboard

**Status:** Complete (2026-12-03)

## User outcome
Every staff member opens the app to a dashboard that shows what matters to their role today
(their sessions, memberships about to expire, this month's money, their clients and recent
workouts), with quick links to the actions they can take. The sidebar menu shows only the pages
they can open.

## Confirmed requirements (product owner, 2026-12-03)
- Approach (C76): one dashboard for everyone; each card appears only for users with the
  permission behind it. No per-role dashboards.
- Cards (C77): Today's schedule; Membership snapshot; This month's money (with a 6-month chart);
  My clients & recent logs; plus quick actions.
- Access (C78): the dashboard opens for every logged-in staff member (no page permission); each
  card checks its own permission. The old "all payments" list and the old client totals are
  removed from the dashboard.
- Design (C79): built from existing Sneat patterns (cards, stat tiles, tables, badges, the MVP 12
  chart partials); no external design phase. The menu clean-up (permission keys on every item,
  "Change Your Password" label, route-name slugs) is part of this MVP.

## Business rules (R55, assumption)
All figures are on the gym's business date (`BusinessDate::today()`) and are computed in the
component's `render()` (view data, never public properties).

- **Quick actions**: buttons shown per permission: Add client (`add clients`), Sell membership
  (`purchase memberships`), View clients (`viewAny` client), Schedule (`view training sessions`),
  Record expense (`add expenses`), Record other income (`add income`).
- **Today's schedule** (`view training sessions`): today's sessions the user may see
  (`TrainingSession::scopeVisibleTo`), cancelled ones included with a badge, ordered by start
  time. Users who run sessions (trainer profile) see theirs under "My sessions". Users who can see
  every client (`view clients`) or every group (`view training groups`) also see the other
  sessions under "Other sessions"; trainers with only `view assigned clients` see just their own.
  Each row links to the plan and offers the same log action as the plan page: Log workout / Log
  group workout / Log missed members / View log, each checked with `WorkoutLogPolicy`.
- **Membership snapshot** (`view memberships`): client counts with the same definitions as the
  Membership Overview (active includes expiring, expiring soon, expired) and the 5 memberships
  expiring soonest (in their warning window), each linked to the membership page.
- **This month's money** (`view finance summary`): `FinanceSummary::forPeriod` for the current
  calendar month: income (membership payments − refunds + other income), refunds, expenses, net;
  plus income vs expenses for the last 6 months (`FinanceSummary::monthly`). Links to the Finance
  summary.
- **My clients & recent logs**: counts appear for users with a trainer profile: clients currently
  assigned to them individually and active groups they currently lead. Recent logs (`view workout
  logs`): the 5 newest workout logs of clients the user can see (all clients with `view clients`,
  otherwise `Client::scopeAssignedTo`), linked to the log. The card is shown when either part
  applies.
- **Empty state**: a user with none of these permissions sees the greeting and a short note to ask
  an administrator for access.
- **Menu**: every link carries a `permission` key matching its route middleware; Dashboard and
  Change Your Password stay visible to everyone. Slugs match route names so the active item is
  highlighted.

## Acceptance criteria
- [x] Dashboard opens (200) for a user with no permissions and shows the empty state.
- [x] Each card and quick action appears only with its permission.
- [x] Trainers see only their own sessions and logs of their clients; managers see all sessions.
- [x] Log buttons appear only where the user may log and the session is loggable.
- [x] Money figures match `FinanceSummary`; no payment list on the dashboard.
- [x] Menu items hidden without permission; label typo fixed; active item highlighted.

## Deferred
- Per-user card layout or hiding cards, date pickers on the dashboard, auto-refresh, trainer
  scoping of membership lists (Outstanding 15 beyond the dashboard).

## Dependencies
- MVP 01 (memberships), MVP 03 (finance summary), MVP 04–11 (trainers, groups, sessions, logs),
  MVP 13 (report definitions). Decisions C76–C79, R55.

## UI approach
- Direct implementation (C79). Reference screens: Membership Overview (stat tiles, expiring
  table), Finance summary, plan page session rows, progress chart partials.

## Implementation
- `App\Livewire\Dashboard` rewritten (no public properties, no actions); view
  `livewire/dashboard.blade.php` and `livewire/dashboard/session-rows.blade.php`.
- `welcome.blade.php`: Sneat demo `dashboards-analytics.js` removed; ApexCharts kept.
- Removed `App\Livewire\Payment\All` and its view (used only by the old dashboard).
- `resources/menu/verticalMenu.json`: permission keys and route-name slugs; label fixed.
- Tests: `tests/Feature/DashboardTest.php` (8); `PaymentAuthorizationTest` dashboard test updated.

## Verification
- `php artisan test`: 415 passed, 0 failed (in-memory SQLite).
- Browser check on the scratch database as Admin and as a trainer (desktop 1280 px and mobile):
  cards, log buttons, counts, chart, filtered menu, active menu item. Fixed during the check: the
  money figures wrapped at 1280 px (now a 2×2 grid below xxl). No server errors; one ApexCharts
  console warning (`translate(NaN, 0)`) after a viewport change, chart unaffected.
- Not verified: MySQL.

## Known limitations
- The membership card isn't limited to assigned clients (Outstanding 15); it needs `view
  memberships`, which the Trainer role doesn't have.
- A trainer's assigned client trained by another trainer doesn't appear in "My sessions" (only
  sessions the user runs); it is on the week schedule.
