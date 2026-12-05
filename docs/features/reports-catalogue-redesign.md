# Feature: Reports and Exercise Catalogue redesign (Stitch, part 5)

**Status:** Complete (2026-12-04), commit "Reports and catalogue redesign"

## User outcome
The Financial, Membership and Training reports share one header card with the period, CSV,
Print and pills to switch report, show their figures as cards with icons, and read well on a
phone. The Exercise Catalogue shows how many exercises match and works as a card list on phones.

## Source
Stitch export `stitch_gym_management_ui_redesign (4).zip` (product owner, 2026-12-04): Exercises,
Financial Report, Membership Report and Training Report, desktop and mobile. Tailwind HTML;
layout reference only, rebuilt with Sneat Bootstrap 5 classes and Boxicons. All pages already
existed (MVP 06, MVP 13); no data, calculation or CSV changes.

## Requirements (from the export, C101)
- Reports: header card (title, dates, currency on the Financial Report, period, CSV, Print) with
  Financial / Memberships / Training pills; figure cards with icons (`reports/partials/kpi`);
  card headers with a subtitle.
- Financial Report: monthly table plus a phone list (newest first, In / Out / net in short
  amounts); membership revenue by plan and by payment method as net amounts with share bars
  (payments, gross and refunds underneath); other income and expenses by category with share bars
  and totals.
- Membership Report: two groups of figure cards; monthly table and by-plan table become lists on
  phones ("117 sold · 26 active").
- Training Report: by-trainer table becomes one card per trainer on phones.
- Exercises: header with count and status ("53 exercises · Active library"), search with icon,
  category badge, outline View / Edit / Deactivate, cards on phones.

## Business rules
- No permission changes. Report pills follow the report abilities (`view-financial-report`,
  `view-membership-report`, `view-training-report`) and show only when the user can open two or
  more reports; Edit / Deactivate and "Categories & equipment" need `manage exercises`.
- Figures and CSV files still come from `FinancialReport`, `MembershipReport`, `TrainingReport`.

## Assumptions (R63)
- The design's "Report ready" banner and phone bottom navigation are not built (CSV downloads
  straight away; the app shell stays as it is).
- Membership revenue cards show net per plan / method as the headline, with payments, gross and
  refunds in a muted line instead of separate columns; shares use net amounts (negatives count
  as 0).
- Financial figure cards sit six across only from 1400 px (three across below) so seven-figure
  amounts fit; phones show short amounts (`Money::formatCompactCents`, display only).
- Exercise filters stay visible on phones (four selects, as in the design).

## Acceptance criteria
- [x] Four screens laid out as designed, permissions and figures unchanged.
- [x] Phone layouts (lists for wide tables, short amounts, cards).
- [x] Existing tests pass; new tests for report pills, category shares / short amounts, the
  trainer phone list and the catalogue header / manage actions.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- `livewire/reports/partials/header.blade.php` (header card and pills), new
  `reports/partials/kpi.blade.php`; `reports/financial|memberships|training.blade.php`.
- `livewire/exercise/all.blade.php`, new `exercise/partials/row-actions.blade.php`.
- Tests: `tests/Feature/ReportsCatalogueRedesignTest.php` (4).

## Verification (2026-12-04)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **466 passed, 0 failed** | In-memory SQLite; 462 before, +4 new tests |
| Browser, desktop 1440 px | Three reports and the Exercise Catalogue (admin) | Demo DB, small data; seven-figure amounts not seen on screen |
| Browser, phone 375 px | Report pills fit, short amounts, trainer cards, exercise cards | Chrome emulation |
| Asset build | Not needed | No CSS / JS file changes |
| Print | Not checked | Pills and controls are `d-print-none` as before |

## Deferred
- Exercise detail and "Categories & equipment" pages (not in the export).
