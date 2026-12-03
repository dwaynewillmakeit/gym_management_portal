# Feature: MVP 11 — Group workout logging

**Status:** Complete (2026-12-02)

## User outcome
Trainers record a group class in one go: tick who attended, enter each member's sets on one
screen (pre-filled from the group plan), and save one workout log per member. MVP 12 progress
then reads every client's logs from the same table, individual or group.

## Scope
- **Group log screen** (C58): attendance tick-boxes for the group's current members, then one tab
  per member present showing the MVP 10 set editor pre-filled from the plan workout. "Copy to all
  present" copies the shown member's sets for one exercise to the other members. Exercises are
  shared (added or removed for everyone); sets are per member. One Save writes one workout log per
  member present.
- **Starting points** (C59): "Log group workout" on a group session dated today or earlier (date
  fixed to the session date; marks the session Completed), or "Log" on a workout of a group plan
  (date chosen, no session).
- **After saving** (C60): each member's log is edited or deleted with the MVP 10 editor and log
  page. The group screen can be reopened from a completed session to log members who were missed;
  members already logged are shown with a link to their log. The session stays Completed until
  every log from it is deleted.
- **Plan page**: group sessions list the members logged, with links to their logs.

## Deferred
- Attendance records or no-show tracking (out of scope: absent members simply get no log), former
  members, per-member exercise lists, group progress charts (MVP 12).

## Dependencies
- MVP 05 (groups), MVP 08 (plans), MVP 09 (sessions), MVP 10 (logs). Decisions C58–C61, R45–R46.

## Business rules
- Permissions (R45): logging a group needs `view workout logs` + `manage workout logs`, the group
  visible to the user (`TrainingGroupPolicy::view`, so trainers only for groups they lead) and the
  group active. Each member saved must also pass `createForClient` (visible, Active client).
- Members (R46): the group's current members are listed; members whose client is inactive or not
  visible are shown but can't be ticked. All eligible members start ticked. At least one member
  must be present. Members already logged for the session can't be logged again (checked under a
  row lock when saving). Validation per member and set is the MVP 10 rule set (R43).
- Each member's log is an ordinary `workout_logs` row: client, plan, plan workout, session (when
  from a session), date, name; member notes go on that member's log.

## UI approach
- Direct implementation from existing patterns (C61): MVP 10 editor cards and set tables, Sneat
  nav pills for members, checkbox list for attendance.

## Acceptance criteria
- [x] Log a group session for the members present; absent members get no log; session Completed.
- [x] Log a group plan workout without a session.
- [x] Reopen a completed group session to log a missed member; logged members not loggable twice.
- [x] Copy one member's sets to all present members.
- [x] Deleting one member's log keeps the session Completed while other logs remain.
- [x] 403 for groups the user can't see, inactive groups and without the permissions; 404 for
      sessions / workouts of other groups, cancelled or future sessions.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Implementation increments
1. Extract the shared set rules (`Support\WorkoutLogs\SetEntries`) from the MVP 10 editor.
2. Group log screen and `SaveGroupWorkoutLogs`; delete keeps the session Completed while logs remain.
3. Plan page and session links; route and policy; tests; docs.

## Files
- No migration and no new permission: each member's log is a `workout_logs` row (C58, R45).
- `app/Support/WorkoutLogs/SetEntries.php` (set rules, empty-set check, values, inputs; used by
  `WorkoutLog\Editor` and `GroupEditor`).
- `app/Livewire/WorkoutLog/GroupEditor.php` + `resources/views/livewire/workout-log/group-editor.blade.php`.
- `app/Actions/WorkoutLogs/SaveGroupWorkoutLogs.php`; `SaveWorkoutLog::delete` reschedules a
  session only when its last log goes. `WorkoutLog\Show` words the delete confirmation to match.
- `TrainingSession::logs()`, `isGroupLoggable()`; `WorkoutLogPolicy::createForGroup`.
- `TrainingSession\PlanSessions` + `session-rows` partial ("Log group workout", "Log missed
  members", logged member names); `TrainingPlan\Show` + view ("Log" on group plan workouts).
- Route `/training-groups/{group}/workout-logs/new` (`workout-logs.group-create`,
  `can:createForGroup,App\Models\WorkoutLog,group`).
- Tests: `tests/Feature/WorkoutLogs/GroupWorkoutLogTest.php` (11 tests); the MVP 10 plan-page test
  now expects the group link.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | 377 passed (1960 assertions) | In-memory SQLite |
| Browser check (scratch DB, Trainer) | Session logged for 2 of 3 eligible members with copy to all; inactive member disabled; session Completed with names; reopened on mobile to log the third; member log page correct; no server errors | Plan-workout start and delete covered by automated tests only |
| MySQL | Not verified | MVP 17 staging |

## Known limitations
- Former members (left the group) can't be logged from the group screen; their existing logs stay
  visible. A member who left after a past session can't be added to it later.
- Exercises are shared: one member can't skip an exercise others did except by entering what they
  did (remove sets) or by editing their log afterwards in the MVP 10 editor.
- "Log missed members" shows on every completed group session, even when everyone is logged (the
  screen then says so).
- Group plan workouts logged without a session aren't grouped together; each member's log simply
  points at the plan workout and date.
