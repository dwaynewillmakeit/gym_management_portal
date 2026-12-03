# Feature: MVP 12 — Fitness progress reporting

**Status:** Complete (2026-12-02)

## User outcome
Staff see how a client is progressing (body assessments and workout performance over a chosen
period) and how a training group's members compare, on screen, and can print it.

## Scope
- **Client progress page** (`/clients/{client}/progress`, "Progress" on the client profile):
  - Period filter: last 30 / 90 (default) / 180 / 365 days or all time.
  - Body assessments: first vs latest value in the period and the change, for every measurement
    with values; a line chart of one chosen measurement over time.
  - Workouts (C63): workouts logged and last workout date; for a chosen exercise logged in the
    period, one row per workout with sets, heaviest weight, most reps, total volume
    (reps × weight), longest duration and longest distance (only the measures the exercise
    tracks), how many sets met their target, and a link to the log; a chart of the main figures.
- **Group progress page** (`/training-groups/{group}/progress`, "Progress" on the group page)
  (C64): one row per current member: first vs latest weight, body fat % and waist in the period
  with change, workouts logged in the period, last workout date, link to the member's page.
- **Print** (C62): a print layout (browser print / Save as PDF) hides the menu, navbar, filters
  and buttons. Generated PDF and email move to MVP 14.

## Deferred
- Generated PDF and email (MVP 14), group average charts, estimated 1RM, personal-record alerts,
  attendance (out of scope).

## Dependencies
- MVP 02 (assessments), MVP 10 / 11 (workout logs). Decisions C62–C65, R47–R48.

## Business rules
- Access (R47): no new permission. The client page needs `view` on the client plus either
  `view progress reports` (assessment section, the existing assessment permission) or
  `view workout logs` (workout section); each section shows only with its permission. The group
  page needs `view` on the group plus either permission; members the user can't see are left out
  and member links show only when the member's page is allowed.
- Figures (R48): a period runs from (today − N days) to today in the gym timezone. First / latest
  are the earliest and latest assessments in the period with a value for that measurement;
  change = latest − first (2-decimal arithmetic in hundredths). Volume = Σ reps × weight over sets
  with both. A set meets its target when every target it has is reached (reps, weight, duration,
  distance ≥ target); sets without targets don't count. Individual and group logs count alike.

## UI approach
- Direct implementation (C65): Sneat cards and tables, ApexCharts (already shipped for the
  dashboard) loaded with Livewire `@assets`.

## Acceptance criteria
- [x] Client page: assessment first vs latest and change per measurement, chart of a chosen
      measurement; workouts per exercise (best set, volume, targets met) with chart and links.
- [x] Period filter (30 / 90 / 180 / 365 days, all time), kept in the URL.
- [x] Group page: member comparison table with links to member pages.
- [x] Print layout hides the app shell and controls.
- [x] Sections and pages follow permissions; 403 without access; trainers limited to their
      clients and groups they lead.
- [x] UI uses existing Sneat Bootstrap 5 components and ApexCharts; no new package.

## Implementation increments
1. Progress calculations (`Support\Progress\*`).
2. Client progress page with charts and print layout.
3. Group progress page.
4. Policies, routes, profile / group buttons, tests, docs.

## Files
- `app/Support/Progress/{Period,AssessmentProgress,ExerciseProgress}.php`.
- `app/Livewire/Progress/{ClientProgress,GroupProgress}.php`;
  `resources/views/livewire/progress/{client-progress,group-progress}.blade.php`,
  `partials/assets.blade.php` (ApexCharts + print CSS), `partials/chart.blade.php`.
- `ClientPolicy::viewProgress`, `TrainingGroupPolicy::viewProgress`.
- Routes `/clients/{client}/progress` (`clients.progress`), `/training-groups/{group}/progress`
  (`training-groups.progress`); "Progress" buttons in `client/show` and `training-group/show`.
- Tests: `tests/Feature/Progress/ProgressReportTest.php` (5 tests).

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | 382 passed (2012 assertions) | In-memory SQLite |
| Browser check (scratch DB, Trainer with `view progress reports`) | Client page tables and charts, chart switch, workout chart with two axes, group table, mobile layout, print CSS loaded; no server or console errors | Printing itself not tried |
| MySQL | Not verified | MVP 17 staging |

## Known limitations
- No generated PDF or email yet (MVP 14, needs a PDF package installed by the user).
- The Trainer role doesn't have `view progress reports`, so trainers see only workout sections
  until an admin grants it (R47).
- The group table compares weight, body fat and waist only; other measurements are on each
  member's page.
- The exercise chart shows one figure family (weight + volume, else reps, duration or distance).
