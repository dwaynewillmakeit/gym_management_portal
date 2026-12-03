# Feature: MVP 06 — Exercise catalogue

**Status:** Complete (2026-12-02)

## User outcome
Staff maintain one catalogue of exercises (category, muscle group, equipment and what is recorded
when the exercise is done) that trainers can browse and, from MVP 07, build routines from.

## Scope
- **Exercises**: name (unique), category (required), primary muscle group (optional), equipment
  (optional), instructions (optional), what is recorded: any of reps, weight, duration, distance
  (at least one, C38). Add, edit, deactivate, reactivate; never deleted.
- **Exercise list** (`/exercises`): search, category / muscle group / equipment / status filters,
  add/edit modal, deactivate/reactivate. **Exercise page** (`/exercises/{exercise}`) with the
  instructions.
- **Lists page** (`/exercises/lists`): categories, muscle groups and equipment, seeded with starter
  values (C40); add, rename, deactivate; never deleted (C41).

## Deferred
- Routines built from exercises (MVP 07), workout logging (MVP 10/11).
- Several pieces of equipment per exercise, images or video links. (Starter exercise data was
  added in MVP 17, C88.)

## Dependencies
- MVP 00. Decisions C38–C41, R31–R32.

## Business rules
- What is recorded is a set of tick boxes (C38): `tracks_reps`, `tracks_weight`,
  `tracks_duration`, `tracks_distance`; at least one. Units follow C26 (lb for weight); duration in
  minutes/seconds and distance units are decided with workout logging (MVP 10).
- Grouping (C39): category = type of training, plus an optional primary muscle group.
- Lists are editable (C40): name unique per list, list type fixed once created, deactivated never
  deleted. New or edited exercises can only use active entries; an existing exercise keeps an entry
  deactivated later.
- One optional equipment entry per exercise (R32); "None (bodyweight)" is a starter entry.
- Permissions (C41, R31): `view exercises`, `manage exercises` (exercises and lists). The Trainer
  role starts with `view exercises` (applied when the role is first created).

## UI approach
- Direct implementation. Reference screens: Membership Plans (list + modal + activate), Finance
  Categories (lists grouped by type).

## Acceptance criteria
- [x] Add, edit, deactivate and reactivate exercises; unique names; at least one measure; only
      active list entries for new choices; inactive entries kept on edit.
- [x] List filters by search, category, muscle group, equipment and status; exercise page shows
      instructions.
- [x] Lists: starter values present; add, rename, deactivate; unique per list; type fixed.
- [x] 403 for pages and actions without `view exercises` / `manage exercises`.
- [x] Menu shows Exercises only with `view exercises`; Trainer role starts with it.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Files
- Migration `2026_12_02_000012_create_exercise_catalogue_tables` (`exercise_list_items` with
  starter rows, `exercises`).
- `app/Enums/ExerciseListType.php`, `app/Models/Exercise.php`, `app/Models/ExerciseListItem.php`,
  `app/Policies/ExercisePolicy.php`, `app/Livewire/Forms/ExerciseForm.php`.
- `app/Livewire/Exercise/{All,Show,Lists}.php`, `resources/views/livewire/exercise/*`.
- Routes `/exercises`, `/exercises/{exercise}`, `/exercises/lists`; menu item "Exercises";
  `PermissionSeeder` (`view exercises`, `manage exercises`, Trainer role).
- Tests: `tests/Feature/Exercises/*`, `PageAccessTest`.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **303 passed, 0 failed** (1434 assertions) | In-memory SQLite. 285 at MVP 05; 18 exercise tests |
| Manual UI check (built-in browser, scratch DB, Admin) | Empty submit shows name, category and measures errors together; exercise saved and listed with measure badges; exercise page; lists page with usage counts; new category added. No server errors | Trainer read-only view, filters, rename and deactivate tested automatically, not clicked. Mobile not checked |
| MySQL | Not verified | Staging in MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |
| Template preserved | Existing Sneat components only | Code review + browser check |

## Known limitations
- Assumptions R31–R32 are defaults, easy to change.
- Trainer roles created before MVP 06 don't get `view exercises` automatically (R31); grant it on
  the Roles page.
- Starter exercises (53) come from migration `2026_12_03_000021_add_starter_exercises` (C88,
  MVP 17). It writes directly, so they have no audit entry or `created_by`. Box Jump has no
  equipment because the starter list has no box.
