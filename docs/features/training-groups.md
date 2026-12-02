# Feature: MVP 05 — Training groups

**Status:** Complete (2026-12-02). Product owner rules C34–C37; defaults R29–R30

## User outcome
Staff create training groups, add clients to them and assign one or more trainers. Trainers see
the groups they lead and the clients in them.

## Scope
- **Groups**: name (unique), description, optional capacity, active flag. Add, edit, deactivate,
  reactivate; never deleted.
- **Groups page** (`/training-groups`): list with search and status filter, current trainers,
  member count / capacity; add/edit modal; deactivate/reactivate.
- **Group page** (`/training-groups/{group}`): details; trainers (assign several, end with date
  and reason, history); members (search and add active clients, remove with date and reason,
  history).
- Client profile Trainers card lists the client's current groups; trainer detail page lists the
  trainer's current groups.
- **Visibility** (C35): a trainer with `view assigned clients` also sees current members of the
  active groups they currently lead (client list and profile), and those groups.

## Deferred
- Group training plans and schedules (MVP 08 / 09; O6 open).
- Group workout logging (MVP 11). Group billing.
- Ending group memberships automatically when a client is marked inactive.

## Dependencies
- MVP 04 (`TrainerProfile`, `Client::scopeAssignedTo`, `DeactivateTrainer`), MVP 02 (client
  status). Decisions C34–C37, R29–R30.

## Business rules
- A group can have several current trainers (C34); a trainer can't be on the same group twice at
  once.
- A client can be in several groups (C36); not twice in the same group at once.
- Optional capacity (C37): adding a member is blocked when current members reach it; capacity
  can't be set below the current member count.
- New members need an Active client and an active group; new trainers need an assignable trainer
  and an active group.
- Join / start dates: not in the future, not before 2000-01-01. Leaving / ending: on or after
  the start, not in the future, optional reason, who recorded it. History never deleted.
- Deactivating a group stops new members and trainers and removes trainer visibility through it
  (R30); members and trainers stay recorded and come back into effect on reactivation.
- Deactivating a trainer (MVP 04) also ends their current group assignments.
- Permissions (R29): `view training groups`, `manage training groups`. Trainers with only `view
  assigned clients` can open the groups they currently lead (read only).

## UI approach
- Direct implementation. Reference screens: Trainers list (list + modal + deactivate), client
  Trainers card (assign, inline end, history), membership purchase client search.

## Acceptance criteria
- [x] Create, edit, deactivate and reactivate groups; names unique; capacity rules.
- [x] Assign several trainers to a group and end assignments, with history.
- [x] Add clients (search) and remove them with history; capacity, duplicates, inactive client /
      group rejected; dates validated.
- [x] Trainer sees members of their active groups in the client list and profiles, and those
      groups; nothing from groups they don't lead, ended assignments or inactive groups.
- [x] 403 for pages and actions without the permissions; members and trainers always loaded
      through the group.
- [x] Menu shows Training Groups to users who can view groups.
- [x] UI uses existing Sneat Bootstrap 5 layouts and component patterns.

## Implementation increments
1. Migrations, models, policy, permissions, actions.
2. Groups list + modal; group page with trainers and members.
3. Visibility (client scope, group policy), client profile and trainer page lists.
4. Routes, menu, tests, docs.

## Files
- Migration `2026_12_02_000011_create_training_groups_tables` (`training_groups`,
  `training_group_members`, `training_group_trainers`).
- Models `TrainingGroup` (`scopeLedBy`, `isLedBy`, `isFull`), `TrainingGroupMember`,
  `TrainingGroupTrainer`; `Client::groupMemberships()` and `scopeAssignedTo` (now includes group
  members); `TrainerProfile::groupAssignments()`.
- `TrainingGroupPolicy`; permissions in `PermissionSeeder`. Actions `TrainingGroups\AddGroupMember`,
  `TrainingGroups\AssignGroupTrainer`; `Trainers\DeactivateTrainer` also ends group assignments.
- Form `TrainingGroupForm`. Livewire `TrainingGroup\All`, `TrainingGroup\Show`; groups listed on the
  client Trainers card and the trainer page. Routes `/training-groups`, `/training-groups/{group}`;
  "Training Groups" menu item (menu `permission` may now be a list meaning "any of").
- Tests `tests/Feature/TrainingGroups/` (management, members and trainers, visibility),
  `PageAccessTest`, `TrainerVisibilityTest` notice text.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **285 passed, 0 failed** (1347 assertions) | In-memory SQLite. 262 at MVP 04 |
| Automated | Page 403s; create/edit/deactivate/reactivate; unique name; capacity min and not below members; viewers can't manage; locked ids; filters; menu for viewers and trainers; members: search excludes inactive, several groups, duplicate / full / inactive client / inactive group rejected, join date rules, remove with history and rejoin; trainers: several, duplicate / inactive trainer / inactive group rejected, end with history; rows loaded through the group; trainer deactivation ends group roles; client profile and trainer page list groups; trainer visibility through led active groups only (not ended, inactive or others'), read only; individual assignments still work | — |
| Manual UI (built-in browser, scratch DB) | Trainer before: "My Training Groups" empty state, menu link. Admin: create group with capacity, redirect to group page, assign trainer, search and add member, second member fills group ("full" notice). Trainer after: client list shows individual client plus both group members, group page and member profile open, other client 403. No server errors | Remove member / end trainer forms and the deactivate dialog not clicked in the browser (tested automatically). Mobile not re-checked |
| MySQL | Not verified | Staging in MVP 17 |
| `npm run prod` | Not re-run | No files under `resources/assets` changed |

## Known limitations
- Assumptions R29–R30 are defaults, easy to change.
- Members of an inactive client stay in the group (shown with an Inactive badge) until removed.
- O6 (shared vs individual group prescriptions) is still open for MVP 08.
