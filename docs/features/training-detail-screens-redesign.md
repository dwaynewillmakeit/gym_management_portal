# Feature: Workout log, trainer, exercise, routine and group progress detail redesign (Stitch, part 8)

**Status:** Complete (2026-12-05), commit "Training detail screens redesign"

## User outcome
The detail screens behind the training lists share the same header card with a back arrow, and
read as lists or cards on a phone instead of wide tables: the workout log page, Log / Edit
Workout, the trainer page, the exercise page, Exercise Lists, the routine page and group
progress.

## Source
Stitch export `stitch_gym_management_ui_redesign (7).zip` (product owner, 2026-12-05): workout
log detail, log editor, trainer detail, exercise detail, exercise lists, routine detail and group
progress, desktop and mobile. Tailwind HTML; layout reference only, rebuilt with Sneat Bootstrap 5
classes and Boxicons. All pages already existed; no data, rule or permission changes.

## Requirements (from the export, C105)
- Header card with an outline back arrow (`bx-arrow-back`) on every screen: log page and editor to
  the client profile (or where Cancel goes), trainer to All Trainers, exercise and Exercise Lists
  to the catalogue, routine to All Routines, group progress to the group.
- Workout log page: title, date badge, meta line (client, plan, workout, group, session), primary
  Edit and outline Delete; on phones one line per set ("Set 1", "10 reps · 100 lb", "Target …",
  done tick) instead of the table.
- Log / Edit Workout: header in a card; compact Save; Cancel hidden on phones (the arrow replaces it).
- Trainer page: initials avatar, status badges, details grid (two per row on phones); current
  clients, training groups and past assignments as lists on phones ("Since …", "Leading since …").
- Exercise page: fields card (two per row on phones), instructions card with added / changed date.
- Exercise Lists: header card; on phones and tablets (below xl) pills switch between the three
  lists ("Categories (6)"), each list a phone list with Rename / Deactivate under the entry; three
  columns from xl; outline Rename / Deactivate / Activate.
- Routine page: header card with status; details card with outline Edit details / Deactivate;
  one card per exercise like the workout log page (owner request, 2026-12-05): "1. Goblet Squat",
  category · rest, move / Edit / Remove in the card header, then one line per set ("Set 1",
  "12 reps · 35 lb") on phones and a Set / Reps / Weight (lb) table on wider screens, notes
  underneath.
- Training Plan page (owner request, 2026-12-05): each plan workout lists its exercises the same
  way, one bordered block per exercise with one line per set; buttons from md, the "⋮" menu on
  phones (C96); workouts still collapse.
- The set lines and table are one partial, `livewire/partials/set-targets` (expects `$row` with
  `exercise` and `sets`), shared by the routine and plan pages; it reuses
  `WorkoutLogExercise::COLUMNS` and `display()` for the target columns.
- Group progress: back arrow, period select, Print (hidden on phones); one card per member on
  phones (workouts, last date, Progress, metric changes with units).

## Business rules
- No permission changes. Every link and action keeps its existing check (`@can`, policies,
  component `authorize()`).

## Assumptions (R66)
- The log editor keeps its part 2 layout (Add exercise on top, targets as placeholders); only the
  header changes.
- Exercise Lists keep one Add button per list instead of one header Add.
- Group progress phone cards are not printed; the table prints at any width.
- The broken dash in the old routine Rest column ("â€”") is gone; rest now shows in the exercise
  card's subtitle ("Rest 1:30") and is left out when not set.

## Acceptance criteria
- [x] Seven screens laid out as designed; data, rules and permissions unchanged.
- [x] Phone layouts (set lines, trainer lists, list pills and phone lists, routine cards, member cards).
- [x] Existing tests pass; new tests for each screen.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- `workout-log/show|editor`, `trainer/show`, `exercise/show|lists`, `routine/show`,
  `progress/group-progress`, `training-plan/show` (`.blade.php` under `resources/views/livewire/`).
- New partials: `partials/set-targets`, `trainer/partials/client-name`, `trainer/partials/group-name`,
  `routine/partials/exercise-name`, `routine/partials/exercise-actions`,
  `exercise/partials/list-item-actions`.
- Tests: `tests/Feature/TrainingDetailScreensRedesignTest.php` (6).

## Verification (2026-12-05)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **481 passed, 0 failed** | In-memory SQLite; 475 before, +6 new tests |
| Browser, desktop 1024 / 1280 px | All seven screens (admin); Exercise Lists pills at 1024; routine and plan set tables at 1280 | Demo DB; not 1440 |
| Browser, phone 375–458 px | All seven screens; list pills switch; routine and plan set lines | Chrome emulation / narrow pane |
| Print | Not checked in a print preview | Classes covered by a test |
| Asset build | Not needed | No CSS / JS file changes |

## Deferred
- None.
