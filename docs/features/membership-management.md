# Feature: Membership management (MVP 01)

**Status:** Complete (2026-12-02). Concurrency is verified on SQLite only.

## User outcome
Authorized staff define daily, weekly and monthly plans. They sell and renew memberships paid in
full in one atomic step, see each client's derived membership status and expiry, cancel with an
audited reason, and monitor basic membership figures. Existing payment history is preserved and
linked to legacy memberships.

## Scope
- Membership plans: create, edit, activate/deactivate, search and filter. Plans are never deleted.
- Purchase: client search, plan, start date, editable end date, optional price override, full payment.
- Renewal: a new record that starts the day after the current membership ends (or today if expired).
  Staff can change the start date.
- Cancellation with reason. Payment kept, no refund.
- Derived status per membership and per client. Expiring-soon warning thresholds per plan.
- Membership listing, details, client profile summary, client list columns and filter, overview.
- Permission-aware navigation (Memberships group; menu items carry a `permission` key).
- Legacy backfill command creating one legacy membership per unambiguous old payment.

## Deferred
- PDF receipts and receipt email (MVP 14). The purchase screen notes that receipts come later.
- Refunds, partial payments, instalments, recurring or online payments (MVP 03 or later).
- Automated reminders, SMS/WhatsApp (MVP 14). Personal training billing and packages (MVP 04).
- Advanced retention analytics (MVP 13). Attendance, check-ins and QR scanning are out of scope.

## Dependencies
- MVP 00. Decisions C11, C20–C25, R1–R3, R11, R12, R14, R15 in [../decisions.md](../decisions.md).
- No new Composer or npm packages.

## Business rules
- **Business date**: "today" is the date in `config('gym.timezone')` (default `America/Jamaica`,
  env `GYM_TIMEZONE`) via `App\Support\BusinessDate`. `config/app.php` stays UTC (C21).
- **Periods are inclusive** and calculated only in `App\Support\Memberships\MembershipPeriod`:
  - day: start + n − 1 days (Dec 2 → Dec 2); week: start + 7n − 1 days (Dec 2 → Dec 8).
  - month: same day n months later minus one day (Dec 2 → Jan 1). When the start day does not exist
    in the target month, the period ends on that month's last day (Jan 31 → Feb 28/29;
    Jan 30 → Feb 28/29; Mar 31 → Apr 30). No implicit date overflow.
  - Staff may edit the pre-filled end date; the membership is then flagged `end_date_adjusted` (C20).
- **Status** is derived, never stored: Cancelled (wins), Upcoming (start > today), Expired
  (end < today), else Active. Expiring soon = active and today ≥ `warn_from_date`
  (end − plan warning days). The PHP resolver and SQL scopes use the same rules.
- **Client status precedence**: Active (with an upcoming renewal booked, the client is Active, not
  Expiring) → Expiring soon → Active → Upcoming → Expired → No membership. Cancelled records are
  ignored.
- **Full payment**: amount received must equal the agreed price exactly. Less and more are both
  rejected. Agreed price must be > 0. One payment per membership (unique `membership_id`).
- **Price override** needs `override membership prices` and a reason. **Backdating** (start before
  today) needs `backdate memberships`. Future start dates are allowed. Payment date cannot be in
  the future. Method ∈ cash, card, bank transfer, other (`config/gym.php`).
- **No overlaps**: a new period may not overlap any non-cancelled membership of the client.
  Cancelled memberships do not block.
- **Snapshots**: plan name, duration, standard price and agreed price are copied to the membership.
  Later plan edits never change sold memberships.
- **Cancellation**: needs `cancel memberships` and a reason (≥ 3 characters). Only upcoming or
  active memberships. Payment untouched; no refund (refunds deferred, O11).
- **Linked payments are locked**: they cannot be edited or deleted, even by Admin
  (`PaymentRecordPolicy` and a component check). The old standalone "Record Payment" flow is
  replaced by Purchase/Renew (C22). Unlinked legacy payments stay editable.
- Overpayment is rejected like underpayment; agreed price must be > 0 (R11). Cancellation and
  expiry-warning defaults: R15.
- **Legacy backfill** (`php artisan memberships:backfill-legacy`, dry run unless `--execute`):
  one membership per valid, non-deleted, unlinked payment, with `source = legacy`, plan
  "Legacy payment (plan unknown)", no plan or duration, agreed price = amount paid. Invalid,
  soft-deleted and ambiguous payments (overlapping another payment or an existing membership) are
  reported and left unlinked (C25). Idempotent; reconciles payment row count and total before and
  after.
- **Permissions** are granted to Admin only by default (R14).

## UI approach
- Direct implementation on Sneat Bootstrap 5. References: `User\All` (list + modal) for plans,
  `Client\Show` / `Client\Payment` for profile sections. New patterns recorded in
  [../ui-guidelines.md](../ui-guidelines.md): `bg-label-*` status badges, permission-aware menu,
  `wire:loading` on submit buttons, summary card on the purchase screen.

## Acceptance criteria
- [x] Authorized staff can create and manage plans; viewers cannot change them (403).
- [x] Daily, weekly and monthly memberships; periods consistent (unit tests incl. leap years).
- [x] Status derived accurately; client-level precedence correct.
- [x] Purchase requires full payment; membership and payment created atomically (rollback test).
- [x] Duplicate submissions protected (idempotency key, unique index, client row lock).
- [x] Overlaps prevented; staff can select renewal start dates; renewals keep history.
- [x] Historical prices unchanged after plan price edits.
- [x] Cancellation authorized and audited (who, when, why); payment not refunded or deleted.
- [x] Linked payments cannot be edited or deleted independently.
- [x] Existing payment records preserved; backfill safe and repeatable.
- [x] Listing search/filters, client profile, client list status, overview metrics correct.
- [x] Navigation respects permissions; Sneat template preserved.
- [x] Existing functionality works (full suite green).
- [x] Verification limitations documented (below).

## Implementation increments
| # | Increment | Main files | Tests |
|---|---|---|---|
| 1 | Plans | migration `…000001`, `MembershipPlan`, `MembershipPlanPolicy`, `MembershipPlanForm`, `Membership\Plans` | `MembershipPlanManagementTest` |
| 2 | Domain + legacy backfill | migrations `…000002/3`, `Membership`, `MembershipPeriod`, `MembershipStatusResolver`, `BusinessDate`, `DateOnly` cast, `Money`, `LegacyBackfill`, `BackfillLegacyMemberships` command | `MembershipPeriodTest`, `MoneyTest`, `MembershipStatusTest`, `LegacyBackfillTest` |
| 3 | Purchase | `Actions\Memberships\PurchaseMembership`, `MembershipPurchaseForm`, `Membership\Purchase` | `MembershipPurchaseTest` |
| 4 | Renewal | `Membership\Renew` (extends Purchase) | `MembershipRenewalCancellationTest` |
| 5 | Cancellation + linked-payment protection | `Actions\Memberships\CancelMembership`, `Membership\Show`, `PaymentRecordPolicy`, `Client\Payment` | `MembershipRenewalCancellationTest`, `PaymentAuthorizationTest` |
| 6 | Listing and details | `Membership\All`, `Membership\Show` | `MembershipScreensTest` |
| 7 | Client integration | `Client\Memberships`, `Client\All`, `client/show.blade.php` | `MembershipScreensTest` |
| 8 | Overview | `Membership\Overview` | `MembershipScreensTest` |
| 9 | Navigation | `verticalMenu.json`, `verticalMenu.blade.php`, `submenu.blade.php` | `MembershipScreensTest`, `SmokeTest` |
| 10 | Verification and docs | this file, progress, roadmap, decisions, deployment, ui-guidelines | full suite |

Routes (`routes/web.php`): `memberships.plans`, `memberships.overview`, `memberships.purchase`,
`memberships.show`, `memberships.all`, `memberships.renew` (`/clients/{client}/renew-membership`),
each with `can:` middleware.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | 155 passed (673 assertions) | In-memory SQLite |
| Backfill dry run / execute / re-run | Tested (`LegacyBackfillTest`); manual run on a scratch DB: second run found 0 eligible, totals unchanged | Not run on production data. Rehearse on a production copy in MVP 17 |
| Manual UI check (built-in browser, scratch SQLite DB with sample data) | Plans list, overview, listing, purchase (underpayment rejected, overlap rejected, valid sale), details, cancel, renew pre-fill, client list and profile; mobile 375 px without page overflow | Found and fixed: payment amounts read as cents on SQLite (`$75.00` instead of `$7,500.00`); recorded/cancelled times shown in UTC |
| MySQL concurrency (row locks, unique index races) | **Not verified** | SQLite serialises writes; verify on MySQL staging in MVP 17 |
| Tablet layout, browsers other than Chromium | Not checked | |

## Known limitations
- Overlapping legacy payments stay unlinked until staff correct them (C25); affected clients may
  show a wrong status until then. Review the dry-run list on a production copy in MVP 17.
- Concurrency behaviour verified on SQLite only.
- Legacy memberships have no plan or duration; they show as "Legacy payment (plan unknown)".
- New permissions are granted only to Admin; other roles need them assigned in Roles.
- Dashboard payment widget (`Payment\All`) is unchanged and still lists all payments.
