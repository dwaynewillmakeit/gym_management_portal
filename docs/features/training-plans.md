# Feature: MVP 08 — Training plans

**Status:** Complete (2026-12-02)

## User outcome
A trainer gives a client or a training group a dated training plan made of one or more workouts,
each copied from a routine and adjustable for that plan.

## Scope
- **Plans**: for one client or one training group (C46: a group shares one plan), name, start
  date, optional end date, notes. Status derived from the dates: Upcoming, Current, Finished.
  Edit; delete (soft) for mistakes.
- **Workouts** (C48): an ordered list in the plan (e.g. "Day A", "Day B"). Added by copying a
  routine (C47: a snapshot of its exercises and set targets) or as an empty workout. Rename, move
  up / down, remove.
- **Workout exercises**: same editor as the routine builder (per-set targets, rest, notes); add,
  edit, move, remove. Changes affect only this plan.
- **Training plans card** on the client profile (the client's plans plus read-only links to the
  plans of groups they are currently in) and on the training group page; "New plan" modal opens
  the plan page (`/training-plans/{plan}`).

## Deferred
- Which days workouts happen and sessions (MVP 09), logging (MVP 10/11), per-member adjustments of
  group plans, a list of all plans, copying a plan to another client, plan templates.

## Dependencies
- MVP 05 (groups), MVP 07 (routines). Decisions C46–C49, R36–R38. Resolves O6 (C46).

## Business rules
- Shared group plans (C46): a group plan is one plan for the whole group; members see it on their
  profile while they are current members.
- Snapshot (C47): adding a workout from a routine copies its current exercises and sets; later
  routine edits don't change the plan, and plan edits don't change the routine.
- Structure (C48): start date required (may be in the future, not before 2000-01-01), end date
  optional and not before the start; up to 14 workouts; each workout follows the routine limits
  (R35: up to 50 exercises, 1–20 sets, units and ranges R34).
- Status (R37): Upcoming before the start date, Current from start to end (or with no end),
  Finished after the end date, using `BusinessDate::today()`. Plans for the same client or group
  may overlap.
- Permissions and visibility (R36): `view training plans`, `manage training plans`. A plan is
  visible only to users who can see its client (`ClientPolicy::view`, so trainers only for their
  assigned clients and group members) or its group (`TrainingGroupPolicy::view`). The Trainer role
  starts with both permissions. Routines offered for copying are those the user can see (R33).
- Integrity (R38): new plans need an Active client or an active group; workouts and exercises are
  always loaded through the plan; removed workouts and exercises soft-delete and the rest are
  renumbered; deleted plans soft-delete and their page returns 404.

## UI approach
- Direct implementation (C49). Reference screens: client Trainers card (profile card), routine
  builder (exercise modal and ordered list, reused through a shared partial), Training Group page.

## Acceptance criteria
- [x] Create, edit and delete plans for a client and for a group; dates validated; status shown.
- [x] Add workouts from a routine (snapshot) or empty; rename, reorder, remove.
- [x] Add, edit, reorder and remove workout exercises with per-set targets; plan edits don't
      change the routine and routine edits don't change the plan.
- [x] Client profile shows the client's plans and current group plans; group page shows its plans.
- [x] 403 for plans of clients / groups the user can't see, and without the permissions.
- [x] Trainer role starts with `view training plans` and `manage training plans`.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Implementation increments
1. Migration (`training_plans`, `training_plan_workouts`, `training_plan_exercises`,
   `training_plan_exercise_sets`), models, `TrainingPlanPolicy`, permissions.
2. Training plans card (client profile, group page) with new-plan modal.
3. Plan page: details, workouts (copy from routine), workout exercises (shared editor).
4. Routes, tests, docs.

## Files
- Migration `2026_12_02_000014_create_training_plans_tables`.
- `app/Models/{TrainingPlan,TrainingPlanWorkout,TrainingPlanExercise,TrainingPlanExerciseSet}.php`,
  `app/Models/Concerns/HasSetTargets.php` (target summary shared with `RoutineExercise`),
  `Exercise::choices()` / `groupByCategory()`, `app/Policies/TrainingPlanPolicy.php`,
  `app/Actions/TrainingPlans/{PlanWorkouts,PlanExercises}.php`,
  `app/Livewire/Forms/TrainingPlanForm.php` (exercise rows reuse `RoutineExerciseForm`).
- `app/Livewire/TrainingPlan/{Plans,Show}.php`, `resources/views/livewire/training-plan/*`,
  shared `resources/views/livewire/partials/exercise-sets-modal.blade.php` (also used by the
  routine builder). Card embedded in `client/show` and `training-group/show`.
- Route `/training-plans/{plan}`; `PermissionSeeder` (`view training plans`, `manage training
  plans`, Trainer role).
- Tests: `tests/Feature/TrainingPlans/*`.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **336 passed, 0 failed** (1665 assertions) | In-memory SQLite. 321 at MVP 07; 15 plan tests (incl. snapshot both ways, other-plan rows unreachable) |
| Manual UI check (built-in browser, scratch DB, Trainer) | New Plan from an assigned client's profile opens the plan page; workout copied from a routine (name suggested, 2 exercises with sets); shared exercise editor shows the copied sets; plan listed on the profile with status. No server errors | Group plans, rename/move/remove, delete, 403 cases tested automatically, not clicked. Mobile not checked |
| MySQL | Not verified | Staging in MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |
| Template preserved | Existing Sneat components only | Code review + browser check |

## Known limitations
- Assumptions R36–R38 are defaults, easy to change.
- No list of all plans; plans are reached from the client profile or group page.
- Group plans can't be adjusted per member (C46); members who leave the group stop seeing it.
- Trainer roles created before MVP 08 don't get the plan permissions automatically (dev only).
