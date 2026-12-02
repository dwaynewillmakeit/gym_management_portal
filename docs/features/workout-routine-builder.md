# Feature: MVP 07 — Workout routine builder

**Status:** Complete (2026-12-02)

## User outcome
A trainer builds their own reusable workout routines from catalogue exercises, with target values
for each set, ready to be assigned as training plans in MVP 08.

## Scope
- **Routines**: name (unique per owner), description (optional), owner (the user who created it),
  active / inactive; never deleted.
- **Routine list** (`/routines`): the user's own routines ("My Routines"); with `manage all
  routines`, everyone's routines with an owner column and filter. Search, status filter, add
  modal (name, description) that opens the builder.
- **Routine builder** (`/routines/{routine}`): details card (edit, deactivate / reactivate) and an
  ordered exercise list. Add or edit an exercise in a modal: exercise (active catalogue
  exercises), one row per set with targets for the measures the exercise tracks (reps, weight,
  duration, distance), rest between sets and notes. Move up / down, remove.

## Deferred
- Assigning routines to clients or groups (MVP 08), scheduling (MVP 09), logging (MVP 10/11).
- Sharing or copying routines between trainers, changing a routine's owner, sections, supersets
  and circuits (C44), templates or starter routines.

## Dependencies
- MVP 06 (exercise catalogue). Decisions C42–C45, R33–R35.

## Business rules
- Private per trainer (C42): a routine belongs to the user who created it. With `manage routines`
  a user sees and edits only their own routines; `manage all routines` (and Admin) sees and edits
  everyone's (R33).
- Per-set targets (C43): each routine exercise has 1–20 set rows. Each row holds targets only for
  the measures the exercise tracks (C38); all targets are optional (e.g. "choose your weight").
- Simple ordered list (C44): exercises have a position; the same exercise may appear more than
  once; optional rest between sets and a note per exercise.
- Units (R34): weight in lb (C26); duration entered as seconds, `m:ss` or `h:mm:ss`, stored in
  seconds; distance in metres; rest in seconds.
- Ranges (R34): reps 1–1000; weight 0–2000 lb; duration 1 s–6 h; distance 1–100,000 m; rest
  0–3600 s; notes up to 500 characters.
- Integrity (R35): only active catalogue exercises can be added; an existing routine exercise
  keeps its exercise if it is deactivated later. Inactive routines are read only until
  reactivated. At most 50 exercises per routine. Removing an exercise soft-deletes it and
  renumbers the rest. Set rows are replaced
  when the exercise's sets are saved. Names unique per owner.
- MVP 08 must decide whether plans copy a routine's contents or reference it (editing a routine
  would otherwise change existing plans).

## UI approach
- Direct implementation (C45). Reference screens: Training Groups list (list + add modal opening a
  detail page), Training Group page (detail card + managed child list), Exercise list
  (`modal-lg` form).

## Acceptance criteria
- [x] Create, edit, deactivate and reactivate routines; names unique per owner.
- [x] Add, edit, reorder and remove exercises with 1–20 set rows; targets only for tracked
      measures; ranges and duration formats validated.
- [x] A user with `manage routines` sees and edits only their own routines (403 on others' pages
      and actions); `manage all routines` sees all.
- [x] Inactive routines and inactive exercises follow R35.
- [x] 403 for pages and actions without either permission; menu shows Routines only with one.
- [x] Trainer role starts with `manage routines`.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Implementation increments
1. Migration (`routines`, `routine_exercises`, `routine_exercise_sets`), models, `RoutinePolicy`,
   permissions, `Duration` helper.
2. Routine list with add/edit modal and deactivate/reactivate.
3. Builder page: add/edit exercise modal with set rows (`Routines\SaveRoutineExercise`), move,
   remove.
4. Routes, menu, tests, docs.

## Files
- Migration `2026_12_02_000013_create_routines_tables` (`routines`, `routine_exercises`,
  `routine_exercise_sets`).
- `app/Models/{Routine,RoutineExercise,RoutineExerciseSet}.php`, `app/Policies/RoutinePolicy.php`,
  `app/Support/Duration.php`, `app/Actions/Routines/{SaveRoutineExercise,RoutineOrder}.php`,
  `app/Livewire/Forms/{RoutineForm,RoutineExerciseForm}.php`.
- `app/Livewire/Routine/{All,Show}.php`, `resources/views/livewire/routine/*` (shared
  `partials/details-modal`).
- Routes `/routines`, `/routines/{routine}`; menu item "Routines"; `PermissionSeeder`
  (`manage routines`, `manage all routines`, Trainer role).
- Tests: `tests/Feature/Routines/*`, `PageAccessTest`.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **321 passed, 0 failed** (1557 assertions) | In-memory SQLite. 303 at MVP 06; 16 routine tests |
| Manual UI check (built-in browser, scratch DB, Trainer) | "My Routines" empty state; routine created and builder opened; Back squat added with 3 set rows (Add set copies the last row), summary "3 sets: 12 / 10 / 8 reps · 95 lb"; Plank with invalid duration shows the field error, then saved as 1:30; move up reorders. No server errors | Edit, remove, deactivate, other owners' routines (403) and Admin view tested automatically, not clicked. Mobile not checked |
| MySQL | Not verified | Staging in MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |
| Template preserved | Existing Sneat components only | Code review + browser check |

## Known limitations
- Assumptions R33–R35 are defaults, easy to change.
- No sharing, copying or reassigning routines between trainers; an Admin's own routines are
  private to them too (others with `manage all routines` still see them).
- Trainer roles created before MVP 07 don't get `manage routines` automatically; grant it on the
  Roles page (dev databases only).
- MVP 08 must decide whether plans copy or reference a routine.
