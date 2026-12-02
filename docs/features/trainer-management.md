# Feature: MVP 04 — Trainer management

**Status:** Complete (2026-12-02). O2–O5 settled by the product owner (C30–C33); smaller
defaults recorded as assumptions R26–R28

## User outcome
Admins onboard personal trainers (an existing staff user account plus a trainer profile) and
assign individual clients to them. Trainers see only the clients assigned to them.

## Scope
- **Trainer profiles**: one per staff user (phone, specialties, bio, start date, active flag).
  Onboarding picks an active staff account without a profile, saves the profile and gives the
  user the `Trainer` role. Edit, deactivate, reactivate. Never deleted.
- **Trainers page** (`/trainers`): list with search, status filter and current client count;
  add/edit modal; deactivate/reactivate.
- **Trainer detail page** (`/trainers/{trainer}`): profile, current clients, past assignments.
- **Client assignments**: a client can have several trainers at once (C33). Assign and end
  assignments from the client profile ("Trainers" card). History kept, never deleted.
- **Trainer visibility** (C32): staff with `view clients` see every client; staff with only
  `view assigned clients` see, in the client list and profile, only clients currently assigned
  to them.
- Client list: trainer column and trainer filter for staff who can view trainers.

## Deferred
- Personal training billing (C30): PT fees stay recorded as other income under "Personal
  training" (MVP 03).
- Trainer compensation beyond recording pay as an expense (C31, R23).
- Creating the staff login from the trainer screen (use Users first, R26).
- Assigning clients from the trainer detail page; training groups (MVP 05).
- Ending assignments automatically when a client is marked inactive.

## Dependencies
- MVP 02 (clients, client status), Users/Roles screens, spatie/permission.
- Decisions: R6, C30–C33, R26–R28.

## Business rules
- Trainers are `User` records with a trainer profile and the `Trainer` role, not a separate
  login (R6). One profile per user.
- Several current trainers per client are allowed; a given trainer can't have two open
  assignments for the same client (C33, R28).
- New assignments need an Active client, an active trainer profile and an active user account.
- Assignment start date: not in the future, not before 2000-01-01. Ending sets the end date
  (on or after the start date, not in the future) and an optional reason. An assignment is current
  while it has no end date.
- Deactivating a trainer ends all their current assignments with today's date (reason "Trainer
  deactivated"), in one transaction. Reactivating does not restore them.
- Permissions (R27): `view trainers`, `manage trainers`, `assign trainers`, `view assigned
  clients`. Admin has all. The seeder creates the `Trainer` role with `view assigned clients`
  (only when the role is first created, so later edits on the Roles page are kept).

## UI approach
- Direct implementation. Reference screens: Membership Plans (list + modal + activate), client
  profile cards (Notes, Memberships). Sneat cards, tables, badges, modals.

## Acceptance criteria
- [x] Admin onboards a trainer from an existing active staff account; the user gets the Trainer
      role; users who already have a profile or are inactive can't be picked.
- [x] Edit, deactivate (ends current assignments) and reactivate a trainer.
- [x] Assign a trainer to a client and end the assignment, with history kept; several trainers
      per client; no duplicate open assignment; inactive client or trainer rejected; dates
      validated.
- [x] A user with only `view assigned clients` sees only their current clients in the list,
      can open their profiles and gets 403 for any other client.
- [x] Permissions: 403 for pages and actions without `view trainers`, `manage trainers`,
      `assign trainers`; assignments always loaded through the client.
- [x] Menu shows Trainers only with `view trainers`.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Implementation increments
1. Migrations, models, policies, permissions, Trainer role.
2. Trainers list + onboarding/edit modal + deactivate; trainer detail page.
3. Client profile Trainers card (assign / end).
4. Trainer visibility on the client list and profile; trainer column and filter.
5. Routes, menu, tests, docs.

## Files
- Migrations `2026_12_02_000009_create_trainer_profiles_table`,
  `000010_create_client_trainer_assignments_table`.
- Models `TrainerProfile`, `ClientTrainerAssignment`; `Client::trainerAssignments()`,
  `scopeAssignedTo`, `scopeWithCurrentTrainer`, `isAssignedTo`; `User::trainerProfile()`.
- Policies `TrainerProfilePolicy`, `ClientTrainerAssignmentPolicy`; `ClientPolicy` (`viewAny`,
  `view`, new `viewAll`). Permissions and the `Trainer` role in `PermissionSeeder`.
- Actions `Trainers\AssignTrainer`, `Trainers\DeactivateTrainer`. Form `TrainerProfileForm`.
- Livewire `Trainer\All`, `Trainer\Show`, `Client\Trainers` (profile card); `Client\All` (scoping,
  trainer column and filter). Routes `/trainers`, `/trainers/{trainer}`; client routes now use
  `can:viewAny,App\Models\Client` and `can:view,client`. "Trainers" menu item.
- Tests `tests/Feature/Trainers/` (management, assignments, visibility), `PageAccessTest`;
  `SeederTest` and `RoleManagementTest` adjusted for the seeded Trainer role.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **262 passed, 0 failed** | In-memory SQLite. 233 at MVP 03 |
| Automated | Page 403s; onboarding (role given, inactive / existing rejected, phone format), edit can't change the account, viewer can't manage, locked ids; deactivate ends only that trainer's current assignments, reactivate doesn't restore; list filters; detail page; assign several trainers, duplicate rejected, re-assign after end, inactive client / trainer / disabled login rejected, date rules; end with date rules and history; assignments loaded through the client; `assign trainers` required; trainer sees only current clients in list and profile (ended, others and edit 403); no permission → 403; `view clients` sees all and filters by trainer; filter ignored without `view trainers`; menu; seeder keeps Trainer role edits | — |
| Manual UI (built-in browser, scratch DB) | Admin: onboarding validation and save, list, assign from profile, all-assigned message, inactive client blocks assignment, inline end with reason, past trainers, client list trainer column and filter. Trainer login: list shows only the assigned client with notice, own profile opens (no assign controls), ended/other client, edit and `/trainers` give 403. Mobile 375 px profile card. No server errors | Deactivate confirm dialog not clicked in the browser (tested automatically). Tablet / non-Chromium not checked |
| MySQL | Not verified | Migrations and the `orderBy` subquery on staging at MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |

## Known limitations
- Assumptions R26–R28 are defaults, easy to change.
- The Trainer role starts with `view assigned clients` only, so trainers see the "no permission"
  message on memberships, assessments and notes until an admin grants those permissions to the
  role. Those permissions are not limited to assigned clients by themselves, but the sections
  only render on profiles the trainer may open.
- Marking a client inactive leaves trainer assignments in place.
- The old "Personal Training" free-text field on the client record is unchanged.
