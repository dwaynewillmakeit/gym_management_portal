# Feature: MVP 13 — Gym performance reporting

**Status:** Complete (2026-12-02)

## User outcome
Managers see how the gym is doing financially and operationally (revenue, refunds, expenses,
members, renewals, trainer activity) for any period, and download the figures as CSV. Staff can
refund a membership when they cancel it, and refunds reduce revenue everywhere.

## Scope
- **Membership refunds** (C66–C67, resolves O11): cancelling an upcoming or active membership
  can include one refund, full or partial, up to the amount paid (amount, date, method,
  reference). The refund reduces membership revenue on its refund date (cash basis), so past
  periods never change. Shown on the membership page. Refunds are never edited or deleted.
- **Financial report** (`/reports/financial`): membership revenue (gross), refunds, net
  membership revenue, other income, expenses, net; per month table and chart; membership revenue
  by plan and by payment method; other income and expenses by category.
- **Membership report** (`/reports/memberships`): members active, expiring and expired at the end
  of the period; memberships sold (purchases, renewals), cancellations, refunds, new clients in
  the period; renewal rate; per month table and chart; sales by plan and active members by plan.
- **Training report** (`/reports/training`): per trainer: current assigned clients and groups,
  sessions completed / cancelled / not logged in the period, workouts logged, clients trained.
- Separate pages (C68) under a "Reports" menu group, one period filter each (this month, last
  month, this quarter, this year, last year, last 12 months, custom), CSV download per page (C69),
  print layout (MVP 12).

## Deferred
- PDF reports and emailed reports (MVP 14), budgets and forecasts, refunds outside cancellation,
  attendance-based KPIs (out of scope).

## Dependencies
- MVP 01 (memberships), MVP 03 (finance), MVP 04–11 (trainers, sessions, logs). Decisions
  C66–C70, R49–R51.

## UI approach
- Direct implementation (C70): Sneat stat tiles, tables, ApexCharts and the MVP 12 chart / print
  partials.

## Business rules
- Refund (C66, R49): needs `refund memberships`, `cancel memberships` and `view payment records`;
  the membership must have a (non-deleted) payment and no refund yet; amount > 0, at most 2
  decimals, not more than the amount paid; date between the payment date and today; method from
  `gym.payment_methods` (optional); reference up to 100 characters. Recorded in the same
  transaction as the cancellation, under the membership row lock; nothing is saved if any rule
  fails. The payment record is not changed.
- Revenue (C67): membership revenue = payments dated in the period − refunds dated in the period,
  everywhere (`FinanceSummary`: Finance summary, Financial report; Membership Overview income tile
  for non-legacy memberships).
- Periods (R50) and KPI definitions (R51): see [decisions.md](../decisions.md).
- Access (C68, R49): `view reports` plus `view finance summary` / `view memberships` /
  `view trainers` per page, checked on the route, on mount, on every Livewire request and on CSV
  export. The menu and the sibling-report buttons show only the reports the user can open.

## Acceptance criteria
- [x] Cancelling with "Refund" ticked records a full or partial refund; invalid amount, date or
      method shows an error and saves nothing; without `refund memberships` the action is 403.
- [x] A refund lowers income in the month of its refund date only; negative months display as
      "−$x".
- [x] Financial report: totals, by month (table + chart), by plan and method (gross, refunds,
      net), other income and expenses by category.
- [x] Membership report: client status counts, purchases, renewals, cancellations, refunds (amount
      only with payment access), new clients, renewal rate, by month (table + chart), by plan.
- [x] Training report: per trainer current clients / groups, sessions completed / not logged /
      cancelled / to come, logs recorded, clients logged; totals; chart.
- [x] Period presets and custom range (invalid range warns and falls back); state in the URL.
- [x] CSV download per report; formula-like text escaped.
- [x] Pages and actions return 403 without both permissions.

## Implementation
- Migration `2026_12_02_000017_create_membership_refunds_table`; `App\Models\MembershipRefund`;
  `Membership::refund()`.
- `PermissionSeeder`: `refund memberships`, `view reports`. `MembershipPolicy::refund`. Gate
  abilities in `AuthServiceProvider`.
- `Actions\Memberships\CancelMembership` (optional refund); `Livewire\Membership\Show` and view
  (refund fields in the cancel modal, refund alert on the payment card).
- `Support\Finance\FinanceSummary` (gross, refunds, net), `Livewire\Membership\Overview`,
  `views/livewire/finance/summary`, `Support\Money::formatSignedCents`.
- `Support\Reports\{ReportPeriod, FinancialReport, MembershipReport, TrainingReport, Csv}`;
  `config/gym.php` `renewal_grace_days`.
- `Livewire\Reports\{Financial, Memberships, Training}` with `Concerns\WithReportPeriod`; views in
  `views/livewire/reports/` (shared `partials/header`); routes `reports.*`; "Reports" menu group.
- Tests: `tests/Feature/Memberships/MembershipRefundTest.php` (5),
  `tests/Feature/Reports/GymReportsTest.php` (9).

## Verification
- `php artisan test`: 396 passed, 0 failed (in-memory SQLite).
- Manual browser check on a scratch SQLite database as Admin: all three reports with sample data
  (quarter, last 12 months, this month), custom range switch, partial refund through the cancel
  modal, mobile layout of the financial report. Membership tile layout fixed after the check. No
  server errors.
- Not verified: CSV button clicked in a browser (content covered by tests), printing, MySQL.

## Known limitations
- Refunds can't be recorded after a cancellation, edited or deleted (C66).
- Training report counts are by trainer profile; logs saved by staff without a trainer profile
  appear only in the totals. Sessions are attributed to the session's trainer, not who logged them.
- The renewal rate looks at memberships that ended in the period up to today; a renewal sold later
  than the grace period counts as a lapse.
