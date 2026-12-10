# Feature: Trainer clients, schedule and change password redesign (Stitch, part 10)

**Status:** Complete (2026-12-10), commit "Trainer screens and change password redesign"

## User outcome
A trainer moves between their dashboard, clients and schedule with one row of pills, sees a
client's emergency contact on the phone without opening the profile, and sees what comes after the
picked day on the phone schedule. Changing a password is one clear card with show / hide buttons.

## Source
Stitch export `stitch_gym_management_ui_redesign (9).zip` (product owner, 2026-12-10): change
password (desktop, mobile), trainer schedule (desktop, mobile), trainer "My Clients" (mobile).
Tailwind HTML; layout reference only, rebuilt with Sneat Bootstrap 5 classes and Boxicons. No
schema, rule or permission changes.

## Requirements (from the export, C108)
- Trainer pills Dashboard / My Clients / Schedule at the bottom of the header card on those pages.
- My Clients (the Clients list for staff limited to their own clients): title "My Clients", count
  badge ("11 active"), "Search assigned clients…"; phone cards with phone number, emergency contact
  and icon buttons (profile, and the existing row action).
- Schedule: header card "Schedule" with the week, session count, week buttons and filters; the
  week in its own card with the legend. Phones: the picked day with its session count, then the
  next day of that week that has sessions; future sessions show "Upcoming" where Log would be; the
  trainer and cancelled filters fold behind a "Filters" button that counts the active ones.
- Change password: centred card with icon, greeting, hints in the fields, show / hide per field,
  full-width button on phones; message "Your password has been updated."

## Business rules
- The pills show only to users with `view assigned clients` and without `view clients`; Schedule
  only when they may view training sessions.
- The emergency contact appears only in that limited list, for clients the user can already open
  (it is on the profile). The full Clients list stays without it (C90).
- Password rules are unchanged.

## Assumptions (R68)
- The schedule layout changes apply to all staff, not only trainers; only the pills are
  trainer-specific.
- Trainer names stay on the desktop session cards and the "All trainers" filter stays (a trainer
  can see other trainers' sessions with shared clients).
- The legend, client status filter and session popup stay, although the design left them out.
- Log stays a filled button on every loggable phone session (the design outlined the second one).
- The success message stays the layout's flash message rather than a box inside the card.

## Acceptance criteria
- [x] Layout as designed; data, rules and permissions unchanged.
- [x] Pills and emergency contact limited as above.
- [x] Existing tests pass; new tests.
- [x] Sneat look preserved; desktop and phone checked in the browser.

## Files
- `app/Livewire/Schedule/Week.php` (`nextDays`, `activeFilters` view data),
  `app/Livewire/Auth/ChangePassword.php` (message).
- Views: `schedule/week`, `client/all`, `dashboard`, `auth/change-password`; new partials
  `trainer/partials/section-pills` and `client/partials/assigned-card`.
- Tests: `tests/Feature/Trainers/TrainerScreensRedesignTest.php` (6).

## Verification (2026-12-10)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **490 passed, 0 failed** | In-memory SQLite; 484 before, +6 new |
| Browser, desktop 1280 px | Dashboard, My Clients, Schedule, Change Password | Trainer account, demo DB |
| Browser, phone 375 px | Same pages; day picking, filter and week change, show / hide and empty-form errors | Emulated viewport; a successful password change is covered by a test only |
| Admin / manager view | Not opened in the browser | Pills and emergency contact hidden: covered by tests |
| Asset build | Not needed | No CSS / JS file changes |

## Deferred
- None.
