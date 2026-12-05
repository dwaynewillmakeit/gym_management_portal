# Feature: Memberships list, detail, plans, purchase and renew redesign (Stitch, part 7)

**Status:** Complete (2026-12-05), commit "Membership screens redesign"

## User outcome
All Memberships, Membership Plans and the Membership Overview share one header card with pills
to move between them. The list, plans and membership detail read as cards on a phone, and the
Purchase / Renew forms get a back link, a search icon and a short "Previous" line on phones.

## Source
Stitch export `stitch_gym_management_ui_redesign (6).zip` (product owner, 2026-12-05): All
Memberships, Membership detail (active and cancelled), Membership Plans, Purchase and Renew,
desktop and mobile. Tailwind HTML; layout reference only, rebuilt with Sneat Bootstrap 5 classes
and Boxicons. All pages already existed (MVP 03, MVP 14 receipts, refunds); no data, rule or
permission changes.

## Requirements (from the export, C103)
- Shared membership pills (`livewire/membership/partials/section-pills`, Overview / All / Plans,
  "All (N)" on phones) on the Overview, All Memberships and Membership Plans headers.
- All Memberships: header with count and Purchase ("Sell" on phones); search with icon, plan and
  status always visible, sort and date ranges folded behind "Sort and dates" on phones; table with
  outline View icon and Renew; one card per membership on phones ("Monthly · $8,000.00", status,
  period).
- Membership Plans: header with count and Add Plan; search with icon and status; outline Edit /
  Deactivate; phone cards (price, "1 month · 117 sold").
- Membership detail: header card with back arrow, status badge on phones, icon buttons (Receipt
  PDF, Email receipt, Send reminder, Renew, Cancel); client card with initials; fields two per row
  on phones; membership history as a list on phones.
- Purchase / Renew: back arrow (Purchase to All Memberships, Renew to the client profile), search
  with icon, compact "Previous: …" line on phones for renewals.

## Wording (C104)
- Staff sell memberships: "Sell Membership" replaces "Purchase Membership" everywhere staff see
  it (page title, All / Overview buttons, client Memberships and Payments cards, flash
  "Membership sold and payment recorded."). Non-renewal sales are "New memberships" / "new" on
  the Overview, the Membership report (cards, monthly table, chart, CSV rows "New memberships
  sold" and column "New memberships") and the detail Type ("New membership"). Route, permission
  (`purchase memberships`, shown as-is on the Roles page), source value and action class keep
  their names.

## Business rules
- No permission changes. Pills follow `viewAny` on `Membership` (Overview, All) and on
  `MembershipPlan` (Plans) and show only when two or more pages are allowed; Renew, Cancel,
  receipts and reminders keep their existing checks.

## Assumptions (R65)
- The stale note "Receipts (PDF) will be added in a later release" (from the design and the old
  form) is replaced by "The receipt PDF is on the membership page after you confirm." (receipts
  exist since MVP 14).
- Phones show "Expiring soon" instead of "Active" on expiring memberships (desktop shows both).
- The client email stays visible on the phone detail page (the design dropped it).
- No sticky phone summary bar on Purchase / Renew (not in the export); the Summary card follows
  the form as before.

## Acceptance criteria
- [x] Six screens laid out as designed; data, rules and permissions unchanged.
- [x] Phone layouts (cards, folding filters, two-column fields, history list, pills fit).
- [x] Existing tests pass; new tests for pills, list cards / renew permission, plan cards / manage
  actions and the detail / purchase / renew headers.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- New partials in `livewire/membership/partials/`: `section-pills`, `row-actions`,
  `date-filters`, `plan-status`, `plan-actions`.
- `membership/overview|all|plans|show|purchase.blade.php`; `Membership\Overview` (drops
  `canViewPlans`, now in the pills partial).
- Tests: `tests/Feature/Memberships/MembershipScreensRedesignTest.php` (4).

## Verification (2026-12-05)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **475 passed, 0 failed** | In-memory SQLite; 471 before, +4 new tests |
| Browser, desktop 1440 px | All Memberships, Plans, detail, Purchase, Renew (admin) | Demo DB |
| Browser, phone 375 px | Pills, list and plan cards, "Sort and dates" opens, detail (active and cancelled), Renew | Chrome emulation |
| Asset build | Not needed | No CSS / JS file changes |

## Deferred
- Sticky phone summary bar on Purchase / Renew.
