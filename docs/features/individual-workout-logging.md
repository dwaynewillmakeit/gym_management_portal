# Feature: MVP 10 — Individual workout logging

**Status:** Complete (2026-12-02)

## User outcome
Trainers record what a client actually did in a workout (per exercise and set: reps, weight,
duration, distance), next to what the plan prescribed, so progress can be reviewed later (MVP 12).

## Scope
- **Workout log** for one client on one date: name, notes, ordered exercises, each with notes and
  set rows holding the actual values and (when copied from a plan) the plan's targets.
- **Starting a log** (C54): from a scheduled session of the client's plan (date fixed to the
  session date, exercises from the session's workout), from one of the client's plan workouts, or
  blank.
- **Session completion** (C55): saving a log started from a session marks the session Completed;
  deleting that log puts the session back to Scheduled.
- **Editor** (C56): pre-filled from the plan workout (actual values start as the targets); values
  can be changed, sets added or removed, exercises removed (skipped) and extra active catalogue
  exercises added.
- **Client profile "Workout Logs" card**: recent logs with link to each log, "Log Workout" menu
  (blank or one of the client's current plan workouts).
- **Plan page**: "Log" on each workout of a client plan; "Log workout" on today's and past
  scheduled sessions; completed sessions show a Completed badge and link to their log.
- **Log page**: read-only view (target vs actual per set), edit and delete.

## Deferred
- Group logging (MVP 11; group plans and group sessions can't be logged individually here),
  progress charts and comparisons (MVP 12), personal records, rest timers, attendance / no-shows
  (out of scope), reordering exercises inside a log.

## Dependencies
- MVP 06 (exercises), MVP 08 (plans), MVP 09 (sessions). Decisions C54–C57, R42–R44.

## Business rules
- Permissions and visibility (R42): `view workout logs`, `manage workout logs` (create, edit,
  delete). A log is visible to users who can see its client (`ClientPolicy::view`), so trainers see
  logs of their assigned clients and of members of groups they lead. Trainer role starts with both.
- Rules (R43): new logs need an Active client; date not in the future and not before 2000-01-01
  (fixed to the session date when started from a session); name required (≤ 100), notes ≤ 2000;
  1–50 exercises, 1–20 sets each; each set needs at least one value for a measure the exercise
  tracks; values outside the tracked measures are cleared. Ranges as routines (R34) but reps may
  be 0. Only the client's own (not deleted) plan workouts and scheduled, not-future sessions of the
  client's plans can start a log; a session can have only one log.
- Storage (R44): exercise and set rows are replaced when a log is saved; the targets copied from
  the plan are kept on the set rows (snapshot). Logs soft-delete (`deleted_by`). The trainer is the
  user who logged it (`created_by`).

## UI approach
- Direct implementation (C57). Reference screens: training plan page (cards, set tables), routine
  builder set rows, client profile cards.

## Acceptance criteria
- [x] Log a workout from a session (session becomes Completed), from a plan workout and blank.
- [x] Editor pre-fills targets, allows changing values, adding / removing sets and exercises,
      adding catalogue exercises; validation per set.
- [x] Log page shows targets vs actuals; edit and delete (session back to Scheduled).
- [x] Client profile lists logs; plan page links to logging.
- [x] 403 for logs of clients the user can't see and without the permissions.
- [x] Trainer role starts with both permissions.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Implementation increments
1. Migration (`workout_logs`, `workout_log_exercises`, `workout_log_sets`, session `completed`),
   models, `WorkoutLogPolicy`, permissions.
2. Log editor (create / edit) and save action.
3. Log page, client profile card, plan page and session links.
4. Routes, tests, docs.

## Files
- Migration `2026_12_02_000016_create_workout_logs_tables`.
- `app/Models/{WorkoutLog,WorkoutLogExercise,WorkoutLogSet}.php`, `Client::workoutLogs()`,
  `TrainingSession` (`STATUS_COMPLETED`, `log()`, `isLoggable()`, `scopeNotCancelled`; overlaps
  and the week view now include completed sessions), `app/Policies/WorkoutLogPolicy.php`,
  `app/Actions/WorkoutLogs/SaveWorkoutLog.php` (save and delete).
- `app/Livewire/WorkoutLog/{Editor,Show,ClientLogs}.php` + `resources/views/livewire/workout-log/*`;
  card embedded in `client/show`; "Log" on plan workouts (`training-plan/show`), "Log workout" /
  "View log" in `training-session/partials/session-rows`.
- Routes `/clients/{client}/workout-logs/new`, `/workout-logs/{log}`, `/workout-logs/{log}/edit`;
  `PermissionSeeder` (`view workout logs`, `manage workout logs`, Trainer role).
- Factory `WorkoutLogFactory`. Tests: `tests/Feature/WorkoutLogs/*`, one completed-session test in
  `SessionSchedulingTest`.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **366 passed, 0 failed** (1871 assertions) | In-memory SQLite. 350 at MVP 09; 15 log tests + 1 completed-session test (plan-workout log with edits, added exercise, untracked values cleared, targets kept and aligned after removing a set, validation, locked rows, other clients' workouts / sessions 404, session completed and reopened on delete, future / cancelled / group sessions not loggable, double logging rejected, edit replaces rows, inactive client, visibility and 403s, plan page links, Trainer role) |
| Manual UI check (built-in browser, scratch DB, Trainer) | "Log workout" on today's session opened the editor with the date fixed; empty set showed its error; saved log marked the session Completed (plan page badge + "View log"); plan-workout log pre-filled 1:30 plank and 3 squat sets with targets; log page shows target vs actual; client profile card lists both logs with the Log Workout menu; editor usable on mobile. No server errors | Delete and edit-save tested automatically, not clicked |
| MySQL | Not verified | Staging in MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |
| Template preserved | Existing Sneat components only | Code review + browser check |

## Known limitations
- Assumptions R42–R44 are defaults, easy to change.
- Group plans and group sessions can't be logged until MVP 11.
- Exercises inside a log can't be reordered; added exercises go to the end.
- A log started from a session without a workout starts blank (named "Session").
- Trainer roles created before MVP 10 don't get the log permissions automatically (dev only).
