# Feature: Training screens redesign (Stitch, part 2)

**Status:** Complete (2026-12-03), commit "Training screens redesign"

## User outcome
Trainers log a workout with the session details on the left and the sets on the right, can start
from a plan workout, a routine or a blank workout, and tick each set as done. A training plan
reads as a summary with the next sessions and collapsible workouts. The weekly schedule opens a
small popup for each session, and phones pick one day at a time. Long dropdowns can be searched.

## Source
Stitch export `stitch_gym_management_ui_redesign (1).zip` (product owner, 2026-12-03): Log Workout,
Training Plan and Weekly Schedule, desktop and mobile. Tailwind HTML with Material Symbols; layout
reference only, rebuilt with Sneat Bootstrap 5 classes, Boxicons and Alpine (bundled with Livewire).

## Confirmed requirements (product owner, 2026-12-03)
- Log Workout (C93): two columns on desktop (Session Details card left: template, date, workout
  name, notes; exercises right with the add-exercise bar on top), one column on phones. Each set
  has a **Done** tick that is saved with the set (new nullable column); unticked sets are still
  saved.
- Templates (C94): a new log (not started from a session) can load one of the client's plan
  workouts, one of the routines the user can see, or a blank workout that the user names.
  Loading replaces the exercises on the page (confirmation when some are already entered).
- Searchable dropdowns (C95): dropdowns with many entries can be filtered by typing (templates,
  exercise pickers, routine picker, progress exercise picker). No new package.
- Training plan (C96): summary card left (status, client / group, dates, notes, Edit details,
  Delete); right: sessions showing the next two upcoming with "Show more upcoming & past", then
  workouts with the first one expanded and the others collapsed, each with Log, + Exercise and a
  "⋮" menu (move up / down, rename, remove); exercise rows with Edit and a delete icon.
- Weekly schedule (C97): legend (completed, upcoming, group), session cards open a popup with
  workout, trainer and buttons Open plan, View client / group, Log workout (each only when
  allowed); phones get a Mon–Sun day strip and the selected day's list.

## Business rules
- No permission changes. The Done flag does not change progress figures, targets met or
  validation (a set still needs a value).
- Template loading uses the same rules as the existing `?workout=` start (client's own plan
  workouts) and the routine visibility rule R33 (own routines, all with `manage all routines`).
  A routine-based log has no plan link; targets are copied from the routine's sets.

## Assumptions (R60)
- `workout_log_sets.is_completed` is nullable: `null` for logs saved before this change and for
  group logs (the group editor has no tick); the log page shows a tick only for `true`.
- Template list: workouts of the client's current and upcoming plans, then the user's visible
  active routines; editing an existing log or logging a session keeps its exercises (no picker).
- Choosing "Blank workout" clears the workout name so the user types one (a name is required).
- A new set added with "Add Set" copies the previous set's values but starts unticked.
- Plan workouts: the first workout is open on page load, the expanded state is not remembered.
  On phones the exercise table becomes a list with a "⋮" menu (Edit, Move up / down, Remove).
- Schedule popup buttons follow the existing permissions (`view` on the plan, client / group
  view, `createForClient` / `createForGroup` log rules for a loggable session; "View log" for a
  completed client session). Phones' day strip starts on today in the current week, else Monday,
  and remembers the picked day per week while the page is open.
- Searchable dropdowns: exercise pickers (log editors, routine / plan exercise modal), the plan's
  "Copy from routine", the log template picker and the client progress exercise picker. Short
  lists stay native selects.

## Acceptance criteria
- [x] Log Workout layout, templates (plan workout / routine / blank), Done tick saved and shown.
- [x] Searchable dropdown component used for the long lists; works with keyboard and on phones.
- [x] Training plan layout with collapsed workouts, ⋮ menu and shortened session list.
- [x] Schedule legend, session popup and phone day strip; filters and week navigation unchanged.
- [x] Existing tests pass; new tests for templates, the Done flag and the schedule popup data.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- Migration `2026_12_03_000022_add_is_completed_to_workout_log_sets` (nullable boolean);
  `WorkoutLogSet` cast; `Support\WorkoutLogs\SetEntries` (`done` input → `is_completed`).
- `Livewire/WorkoutLog/Editor.php` (`template`, `loadTemplate()`, `fromRoutine()`,
  `templateOptions()`), `livewire/workout-log/editor.blade.php`, `show.blade.php` (Done column).
- `Routine::choicesFor()` (shared with the plan's "Copy from routine");
  `HasSetTargets::summarizeTargets()` (target summary for any target rows).
- `resources/views/components/searchable-select.blade.php`; used in `exercise-sets-modal`,
  `group-editor`, `client-progress`, `training-plan/show`.
- `livewire/training-plan/show.blade.php`, `training-session/plan-sessions.blade.php`.
- `Livewire/Schedule/Week.php` (`popupDetails()`, `defaultDay`), `livewire/schedule/week.blade.php`.
- Client profile tabs (previous redesign) hardened with `wire:ignore.self` so a re-render can't
  show two tabs at once.
- Tests: `tests/Feature/WorkoutLogs/TrainingScreensRedesignTest.php` (9); one assertion in
  `WorkoutLogEditorTest` now includes the `done` input.

## Verification (2026-12-03)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **451 passed, 0 failed** | In-memory SQLite; 442 before, +9 new tests |
| Migration on the demo SQLite DB | Ran | Not run on MySQL (staging rehearsal) |
| Browser, desktop 1440 px | Template search + load, Done tick saved and shown on the log page, plan page (⋮ menu, expand kept after a Livewire update, Show more sessions, searchable exercise picker in the modal), schedule popup | Admin account; trainer view covered by tests. The routine-switch confirm dialog was not clicked through |
| Browser, phone 375 px | Log editor, plan page list view, schedule day strip (pick a day, next week starts on Monday) | Chrome emulation |
| Asset build | Not needed | No CSS / JS file changes |

## Deferred
- Group workout logging layout (not in the export); other screens.
