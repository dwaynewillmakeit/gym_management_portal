# Feature: Client progress redesign (Stitch, part 9)

**Status:** Complete (2026-12-05), commit "Client progress redesign"

## User outcome
The client progress page matches the other detail pages: a header card with a back arrow, the
chart choice in the section header, and on a phone the headline changes first, then short lists
instead of wide tables.

## Source
Stitch export `stitch_gym_management_ui_redesign (8).zip` (product owner, 2026-12-05): client
progress, desktop and mobile. Tailwind HTML; layout reference only, rebuilt with Sneat Bootstrap 5
classes and Boxicons. The page already existed (MVP 13 progress reports, MVP 14 PDF / email); no
data, calculation, rule or permission changes.

## Requirements (from the export, C106)
- Header card: back arrow to the client profile (replaces "Back to client"), "Progress: name",
  period and printed date (hidden on phones, printed), period select, Print (hidden on phones),
  PDF, Email report.
- Phones: three tiles under the header: weight change, body fat change (with units, e.g.
  "−10.7 lb", "−2.1%") and the workouts count; a tile is left out when its figure is missing or
  the user can't see that section.
- Body assessments: count badge and the chart select in the header; on phones the date span
  ("Oct 04 → Nov 29") and one line per measurement ("201.8 → 191.1" with the change badge);
  the table from md; a "Weight (lb) trend" heading with "201.8 lb → 191.1 lb" above the chart.
- Workouts: "15 workouts logged · Last workout …" under the title and the exercise picker in the
  header (replaces the two figure blocks); "<exercise> over time" above the chart; on phones the
  exercise name with the log count and one line per workout (date linking to the log, "3 sets ·
  Heaviest 35 lb · Most reps: 14", targets badge); the table from md.

## Business rules
- No permission changes: sections, tiles and Email follow the existing checks
  (`viewAny` BodyAssessment, `viewForClient` WorkoutLog, `ClientMessagePolicy::send`).
- Figures come from `AssessmentProgress` / `ExerciseProgress` as before (C62–C65).

## Assumptions (R67)
- Change badges stay neutral (`bg-label-primary`); the design colours some changes green, but
  whether a change is good depends on the client's goal.
- Targets met keeps the existing colours: green only when every target was met, otherwise
  amber (the design showed "2 of 3" in green).
- Charts stay on phones (the mobile design left them out).
- Phone tiles and lists are not printed; the tables print at any width.

## Acceptance criteria
- [x] Layout as designed; data, rules and permissions unchanged.
- [x] Phone layout (tiles, measurement lines, workout lines).
- [x] Existing tests pass; a new layout test.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- `resources/views/livewire/progress/client-progress.blade.php`; new partial
  `progress/partials/targets-met.blade.php` (shared by the table and the phone list).
- Tests: `tests/Feature/Progress/ProgressReportTest.php` (+1, `test_client_page_redesign_layout`).

## Verification (2026-12-05)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **482 passed, 0 failed** | In-memory SQLite; 481 before, +1 new test |
| Browser, desktop 1280 px | Header, assessments table and chart, workouts chart and table (admin) | Demo DB |
| Browser, phone 375 px | Tiles, measurement lines, both charts, workout lines | Chrome emulation |
| Print | Not checked in a print preview | Classes covered by the test |
| Asset build | Not needed | No CSS / JS file changes |

## Deferred
- None.
