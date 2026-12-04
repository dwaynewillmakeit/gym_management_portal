# Feature: Dashboard and Financial Summary redesign (Stitch, part 3)

**Status:** Complete (2026-12-03), commit "Dashboard and finance redesign"

## User outcome
Staff open a dashboard that says how many sessions are on today, points at the next one, and
keeps the most-used actions to hand. Expiring memberships can be renewed straight from the
dashboard. The Financial Summary has one header with the period, record buttons and links to the
other finance pages, and reads well on a phone.

## Source
Stitch export `stitch_gym_management_ui_redesign (2).zip` (product owner, 2026-12-03): Dashboard
and Financial Summary, desktop and mobile. Tailwind HTML; layout reference only, rebuilt with
Sneat Bootstrap 5 classes and Boxicons. The cards and figures already existed (MVP 15, MVP 03);
no data or calculation changes.

## Requirements (from the export)
- Dashboard (C98): greeting with the date and "N sessions scheduled today"; up to three quick
  actions as buttons (Add client, Sell membership, Record expense), the others under "More";
  schedule rows with time, name, Group / 1-on-1 badge, trainer · workout, and a Log button that is
  solid only for the next session; membership figures as tinted tiles; "Expiring next" with an
  "ends today" badge and a Renew button; money figures in a light strip above the chart.
- Phones: two quick-action buttons plus "More"; only the first expiring membership; money as
  short amounts (Income / Expenses / Net) without the chart; short "Log" / "View" buttons.
- Financial Summary (C99): header card with title, period and currency, period picker, Record
  income / Record expense buttons and Summary / Other Income / Expenses / Categories pills; KPI
  cards with icons and a Surplus / Deficit badge; share bars in the income and expense tables;
  current month marked in the six-month table, which becomes a list with short amounts on phones.

## Business rules
- No permission changes. Every button, pill and link keeps the permission of the page it opens:
  Renew needs `renew` (`MembershipPolicy`), Record income / expense need view + add for that type,
  Categories needs `manage finance categories`.
- Figures still come from `FinanceSummary`, `Client::withMembershipStatus` and
  `TrainingSession::scopeVisibleTo`.

## Assumptions (R61)
- Quick-action order: Add client, Sell membership, Record expense, View clients, Schedule, Record
  other income; the first three the user may use are buttons (two on phones), the rest are under
  "More". Nothing was removed.
- "N sessions scheduled today" counts the sessions the schedule card shows, excluding cancelled
  ones. "Next up" is the first shown session that is neither completed nor cancelled and has not
  ended yet (gym time zone); only its Log button is solid.
- Finance period list gains "Last 6 months" (this month and the five before, matching the table).
- "Record income" / "Record expense" open the Other Income / Expenses pages, where the existing
  Add button opens the form.
- Phones hide the dashboard money chart and the refunds figure (still on the Finance Summary).
- Short amounts (`Money::formatCompactCents`) round down to one decimal: $25.7k, $150k, $1.2M.

## Acceptance criteria
- [x] Dashboard layout as designed, permissions unchanged, Renew from the dashboard.
- [x] Financial Summary header with pills and record buttons, share bars, current month.
- [x] Phone layouts (short amounts, fewer rows, More menu).
- [x] Existing tests pass; new tests for the session count / next session, More menu, Renew,
  finance buttons and pills, the new period and the short amount format.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- `Livewire/Dashboard.php` (quick-action order, `count`, `nextId`), `livewire/dashboard.blade.php`,
  `livewire/dashboard/session-rows.blade.php`.
- `Livewire/Finance/Summary.php` (`last_6_months`, record / categories flags),
  `livewire/finance/summary.blade.php`.
- `Support/Money.php` (`formatCompactCents()`).
- Tests: `tests/Feature/DashboardFinanceRedesignTest.php` (6).

## Verification (2026-12-03)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **457 passed, 0 failed** | In-memory SQLite; 451 before, +6 new tests |
| Browser, desktop 1440 px | Dashboard (counts, badges, Renew, money strip and chart), Financial Summary (header, pills, share bars, Current month) | Admin account on the demo DB; "Next up" not visible because the day's sessions had ended (covered by a test) |
| Browser, phone 375 px | Dashboard (More menu holds Record expense, short Log buttons, one expiring row, short amounts), Financial Summary (scrolling pills, month list) | Chrome emulation |
| Asset build | Not needed | No CSS / JS file changes |

## Deferred
- Other screens not in the export.
