# Feature: MVP 09 — Training scheduling

**Status:** Complete (2026-12-02)

## User outcome
Trainers schedule individual and group training sessions against a training plan, optionally
repeating weekly, and everyone sees the week's sessions in one schedule.

## Scope
- **Sessions**: belong to a training plan (and so to its client or group), optionally name one of
  the plan's workouts, have a trainer, date, start time, duration and notes. Status Scheduled or
  Cancelled (with reason); never deleted.
- **Plan page "Sessions" card**: upcoming and past sessions of the plan; schedule (optionally
  weekly for 2–26 weeks), reschedule, cancel.
- **Overlap warning** (C51): a session that overlaps another scheduled session of the same trainer,
  client or group shows a warning listing the clashes; staff can save anyway.
- **Schedule page** (`/schedule`): week table (Monday–Sunday) with previous / this / next week,
  trainer filter and an option to show cancelled sessions (C53).

## Deferred
- Trainer working hours / availability (C50), attendance and check-ins (out of scope), completing
  sessions (MVP 10 logging), editing or cancelling a whole series at once, session lists on the
  client profile and group page, reminders (MVP 14).

## Dependencies
- MVP 04 (trainers), MVP 08 (plans). Decisions C50–C53, R39–R41. Resolves O7 (C50).

## Business rules
- No working hours (C50): any time of day; a session must end by midnight.
- Overlaps (C51) are checked against scheduled (not cancelled) sessions on the same date for: the
  same trainer; the same client (their individual plans and the group plans of groups they are
  currently in); the same group (its plans and the individual plans of its current members).
- Weekly repeat (C52): creates separate sessions (sharing a series id) every 7 days; occurrences
  after the plan's end date are not created. Each session is then changed one at a time.
- Rules (R40): date not in the past and within the plan's dates; any start minute; duration
  15–240 minutes; trainer must be assignable (active profile and login); workout optional but must
  belong to the plan; only scheduled sessions dated today or later can be rescheduled or
  cancelled; cancelling records an optional reason, who and when.
- Permissions and visibility (R39): `view training sessions`, `manage training sessions`. A session
  is visible to users who can see its plan's client or group (same rules as plans, R36); the
  schedule page lists only those. Trainer role starts with both.
- Times are the gym's local time (`config('gym.timezone')`), stored as date + `HH:MM` (R41).

## UI approach
- Direct implementation (C53). Reference screens: training plan page (cards + modals), Finance
  list (filters), Sneat cards and badges for the week table; no calendar library.

## Acceptance criteria
- [x] Schedule one-off and weekly sessions from the plan page; reschedule and cancel.
- [x] Overlap warning lists clashes for trainer, client and group; "Save anyway" saves.
- [x] Schedule page shows the week's visible sessions with navigation and trainer filter.
- [x] 403 for sessions of plans the user can't see and without the permissions.
- [x] Trainer role starts with both session permissions; menu shows Schedule with `view training
      sessions`.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Implementation increments
1. Migration (`training_sessions`), model, `TrainingSessionPolicy`, permissions, overlap finder.
2. Plan page Sessions card (schedule / repeat / reschedule / cancel, overlap warning).
3. Schedule week page, route, menu.
4. Tests, docs.

## Files
- Migration `2026_12_02_000015_create_training_sessions_table`.
- `app/Models/TrainingSession.php` (`scopeVisibleTo`, `scopeOverlapping`, `endTime()`),
  `TrainingPlan::sessions()`, `app/Policies/TrainingSessionPolicy.php`,
  `app/Support/Scheduling/SessionOverlaps.php`, `app/Actions/TrainingSessions/ScheduleSessions.php`.
- `app/Livewire/TrainingSession/PlanSessions.php` + `resources/views/livewire/training-session/*`
  (card embedded at the top of the plan page); `app/Livewire/Schedule/Week.php` +
  `resources/views/livewire/schedule/week.blade.php`.
- Route `/schedule`, menu "Schedule"; `PermissionSeeder` (`view training sessions`, `manage
  training sessions`, Trainer role).
- Factories `TrainingSessionFactory`, `TrainingPlanWorkoutFactory`. Tests:
  `tests/Feature/TrainingSessions/*`, `PageAccessTest` (schedule).

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **350 passed, 0 failed** (1769 assertions) | In-memory SQLite. 336 at MVP 08; 12 session tests + 2 page-access cases (one-off, weekly repeat skipping after plan end, validation, trainer / client / group overlaps and "Save anyway", reschedule ignoring itself, cancel, past / cancelled locked, other-plan sessions unreachable, visibility matches policy, week navigation / filters / deleted plans, Trainer role) |
| Manual UI check (built-in browser, scratch DB, Trainer) | Plan page: Schedule modal defaults the trainer to the signed-in trainer; 4-week weekly booking created 4 sessions with Weekly badge; a clashing 18:30 booking showed the overlap warning with "Save anyway" / "Check again"; Schedule page shows the session on today's (highlighted) column, next-week navigation works, mobile stacks the days. No server errors | Reschedule / cancel and group sessions tested automatically, not clicked |
| MySQL | Not verified | `whereDate` / string time comparisons; staging in MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |
| Template preserved | Existing Sneat components only | Code review + browser check |

## Known limitations
- Assumptions R39–R41 are defaults, easy to change.
- A weekly series can only be changed or cancelled one session at a time.
- Sessions are only listed on the plan page and the Schedule page (not on the client profile or
  group page).
- Sessions have no "completed" state yet (MVP 10 logging).
- Trainer roles created before MVP 09 don't get the session permissions automatically (dev only).
