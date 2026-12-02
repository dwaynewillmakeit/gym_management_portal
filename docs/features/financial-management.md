# Feature: MVP 03 — Financial management

**Status:** Complete (2026-12-02), built on documented assumptions R21–R25

## User outcome
Staff record the gym's other income and its expenses by category, and managers see, for any
period, total income (membership payments plus other income), total expenses and the net result,
broken down by category.

## Scope
- **Finance categories**: one list per type (income / expense), seeded with starter categories,
  admin-editable (add, rename, deactivate). Never deleted.
- **Other income**: dated entries (category, amount, method, payer, reference, description,
  notes). Membership payments are *not* re-entered here; they come from `payment_records`.
- **Expenses**: dated entries (category, amount, method, payee, reference, description, notes).
- List screens with date range (default: current month), category, method and text filters, a
  total for the filtered rows, add/edit modal and soft delete.
- **Financial summary** for a period (this month, last month, this year, last year or custom):
  total income, total expenses, net; income by source (membership payments, then each income
  category); expenses by category with share; last 6 months income / expenses / net.

## Deferred
- Double-entry bookkeeping, accounts, bank reconciliation (R21).
- Product sales, stock and inventory (R22). Product sales can be recorded as other income under
  "Product sales".
- Payroll and trainer commission calculation (R23). Pay is recorded as an expense.
- Membership refunds and payment corrections (O11 stays open).
- Receipts/attachments for expenses, recurring expenses, budgets, exports, charts and deeper
  financial reports (MVP 13).

## Dependencies
- MVP 01 (`payment_records.date_paid`, `amount`, `method`), `App\Support\Money`, `BusinessDate`.
- Decisions: R21 (O1), R22 (O8), R23 (O3), R24 (permissions), R25 (edit/delete rules).

## Business rules
- Single-entry records: an entry is income or expense, never both (R21, assumption for O1).
- Amounts are JMD, > 0, at most two decimals, stored `decimal(10,2)`, summed in integer cents.
- Entry date: valid date, not after today (business date), not before 2000-01-01.
- An entry's category must be of the same type and active; an existing entry may keep a category
  that was deactivated later.
- Category names are unique per type. A category's type can't change once entries use it.
- Entries can be edited and soft-deleted by staff with the matching permission; audit columns
  record who created, last changed and deleted each entry (R25).
- Summary income = non-deleted `payment_records` by `date_paid` (membership and legacy payments)
  + non-deleted other income by date. Expenses = non-deleted expenses by date.
- Permissions (Admin only by default, R24): `view finance summary`; `view income`, `add income`,
  `edit income`, `delete income`; `view expenses`, `add expenses`, `edit expenses`,
  `delete expenses`; `manage finance categories`.

## UI approach
- Direct implementation. Reference screens: Membership Plans (list + modal + activate),
  Membership Overview (stat cards, breakdown tables). Sneat cards, tables, badges, modals.

## Acceptance criteria
- [x] Staff with the right permission add, edit and delete income and expense entries; others get
      403 on page and actions; income permissions don't open expenses and vice versa.
- [x] Validation: amount, date (no future), category type and active state, text lengths.
- [x] An expense can't be opened or changed through the income screen (record scoping by type).
- [x] Lists filter by date range, category, method and text, and show the filtered total.
- [x] Categories: starter list present after migrating; add, rename, deactivate; unique per type;
      type locked once used.
- [x] Summary totals match membership payments + other income − expenses for the period;
      soft-deleted rows excluded; period presets and custom range work; invalid range handled.
- [x] Menu shows Finance items only to users with the matching permission.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Implementation increments
1. Categories: migration with starter rows, model, enum, policy, permissions, Categories page.
2. Entries: migration, model, policy, Form object, Income and Expenses pages (shared view).
3. Summary: `FinanceSummary` calculator and Summary page.
4. Routes, menu, tests, docs.

## Files
- Migrations `2026_12_02_000007_create_finance_categories_table` (with starter rows),
  `000008_create_finance_transactions_table`.
- `App\Enums\FinanceType`; models `FinanceCategory`, `FinanceTransaction`; policies
  `FinanceCategoryPolicy`, `FinanceTransactionPolicy` (class abilities take the type:
  `authorize('create', [FinanceTransaction::class, FinanceType::Expense])`).
- Forms `FinanceCategoryForm`, `FinanceTransactionForm` (type passed in by the component, never a
  form field). `App\Support\Finance\FinanceSummary`, `Money::sumToCents()`.
- Livewire `Finance\Transactions` (abstract) with `Income` and `Expenses`; `Finance\Categories`;
  `Finance\Summary`. Routes `/finance`, `/finance/income`, `/finance/expenses`,
  `/finance/categories`; "Finance" menu group.
- Tests `tests/Feature/Finance/` (entries, categories, summary), `PageAccessTest`, `MoneyTest`.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **233 passed, 0 failed** (1046 assertions) | In-memory SQLite. 200 at MVP 02 |
| Automated | Page 403s per permission; add/edit/delete allowed and forbidden; income vs expense permissions separate; expense not reachable through the income screen; locked id; validation (amount, dates, category type/active, method, lengths); inactive category kept on edit; soft delete + `deleted_by`; filters and filtered total; categories add/rename/deactivate, unique per type, type locked once used; summary totals, soft-deleted and out-of-period rows excluded, negative net, 6-month rows, custom/invalid ranges; permission-aware menu | — |
| Manual UI (built-in browser, scratch DB, desktop + 375 px) | Expense add (validation messages, save, flash, list, total), edit pre-fill, income add, summary totals reconcile with the dashboard's membership payments, invalid custom range warning, empty period, categories page, mobile layout | Delete confirmation dialog not clicked through in the browser (covered by tests). Tablet and non-Chromium browsers not checked |
| MySQL | Not verified | Migrations and `SUM()` on MySQL at MVP 17 staging |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |
| Template preserved | Existing Sneat cards, tables, badges, modals only | Code review + browser check |

## Known limitations
- Assumptions R21–R25 are defaults, easy to change; awaiting product owner confirmation.
- O11 (refunds) remains open; membership payments can't be corrected from the finance screens.
- The summary's 6-month table always ends with the current month, independent of the period.
- The old dashboard payment widget is unchanged (MVP 15).
