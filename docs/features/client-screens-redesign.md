# Feature: Client screens redesign (Stitch, after MVP 17)

**Status:** Complete (2026-12-03), commit "Client screens redesign (Stitch, adapted to Sneat)"

## User outcome
Staff find clients faster, add a client in three short steps, and see a client's essentials on one
Overview tab instead of scrolling nine stacked sections. Every page shows where you are
(breadcrumb) and who is signed in.

## Source
Stitch export `stitch_gym_management_ui_redesign.zip` (product owner, 2026-12-03): Clients list,
Add Client and Client Profile, desktop and mobile. The export is Tailwind HTML with Material
Symbols and a slightly different palette; it is a layout reference only (AGENTS.md). Everything is
rebuilt with the existing Sneat Bootstrap 5 classes, Boxicons and the Sneat colours.

## Confirmed requirements (product owner, 2026-12-03)
- Navbar (C89): app-wide breadcrumb on the left; signed-in user's name and role with an initials
  avatar on the right (replaces the logo avatar and the hard-coded "Admin").
- Clients list (C90): columns Client, Contact (phone + email), Membership, Plan, Actions. Expiry
  shown under the plan and current trainer(s) under the name; emergency contact columns and the
  Edit button dropped (Edit stays on the profile). One context action per row: Renew (has a
  membership), Sell (none), or Log workout. Cards instead of a table on phones.
- Add / Edit Client (C91): three steps (Contact & Address, Measurements, Training Goals; Edit has
  no Measurements step). "Next" validates the current step's fields; earlier steps can be clicked
  any time; Save validates everything and opens the first step with an error. One save, same
  rules and fields as before.
- Client profile (C92): header card (initials, name, status, membership summary, trainer, joined
  date, Message / Edit / Log Workout) and tabs Overview, Training & Logs, Assessments,
  Membership & Payments, Notes & Messages. The open tab is remembered per client for the visit,
  so a save on a tab returns to that tab.

## Business rules
- No data, permission or validation changes. Every card and button keeps its current permission
  check; a tab whose content the user can't see is not shown.
- Overview figures reuse the shared calculations (`MembershipStatusResolver`,
  `AssessmentProgress`, existing relations) and stay in view data.

## Assumptions (R59)
- Breadcrumb: group / page from `verticalMenu.json`; detail pages add the record (client name,
  plan name, ...) from a fixed route map in `Support\Navigation\Breadcrumbs`. Parent links only
  when the user can open them. Unknown routes show no breadcrumb.
- Role shown in the navbar is the user's first role name ("Staff" when none). Phones show the
  last two crumbs only.
- Overview shows: contact & details (with Mark as inactive / Reactivate), training profile,
  membership (status, dates, days left, Renew or Sell), the client's current plan (else the next
  upcoming one), progress snapshot (latest value and change since the first assessment for the
  first four measurements that have values), the three most recent workout logs and the latest
  note. Each card only with the permission of the section it summarises.
- "Add Assessment", "View history", "All notes" and the header's "Message" button switch to the
  matching tab (the Message button opens the Notes & Messages tab, where the existing compose
  button is), so no second compose modal is added.
- The header shows the client-status badge only for inactive clients and labels the membership
  badge ("Membership: Active"), so two "Active" badges never sit side by side.
- A tab whose sections the user can't see is left out, instead of the old "You don't have
  permission to view …" notices (the data stays hidden either way).
- The tab is remembered in the browser's `sessionStorage` (`client-tab-{id}`), not the URL.
- The list's client-count badge in the design's navbar is not added (the list shows its total).
- Stored body-type values are unchanged; the legacy value `ecotomorph` is shown as "Ectomorph".

## Acceptance criteria
- [x] Breadcrumb and user name/role on every staff page; correct for list and detail pages.
- [x] Clients list matches C90 on desktop and phone; filters, paging and permissions unchanged.
- [x] Add Client: steps, per-step validation, Save jumps to the first step with an error; Edit works.
- [x] Profile header, tabs and Overview; tab remembered after a reload; hidden tabs for missing
      permissions.
- [x] Existing tests pass; new tests for breadcrumb, step validation, list actions and tabs.
- [x] Sneat look preserved (no Tailwind, no new colours); desktop and phone checked in the browser.

## Files
- Navbar: `layouts/sections/navbar/navbar.blade.php`, `app/Support/Navigation/Breadcrumbs.php`.
- List: `Livewire/Client/All.php` (`canLog`, `canAdd`), `livewire/client/all.blade.php`.
- Stepper: `Livewire/Forms/ClientForm.php` (`STEP_FIELDS`, `validateStep()`, `stepForError()`),
  `Livewire/Client/Create.php` (`step`, `steps()`, `next()`, `back()`, `goToStep()`),
  `livewire/client/create.blade.php`.
- Profile: `Livewire/Client/Show.php` (overview view data), `livewire/client/show.blade.php`.
- Tests: `tests/Feature/Clients/ClientScreensRedesignTest.php` (9); two notice assertions in
  `AssessmentAuthorizationTest` and `ClientNotesTest` changed to "tab not shown".

## Verification (2026-12-03)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **442 passed, 0 failed** | In-memory SQLite; 433 before, +9 new tests |
| Browser, demo data, desktop 1440 px | List, Add Client (empty Next shows errors on step 1), Edit (Training Goals step with saved values), profile Overview, Assessments tab + Add Assessment modal, tab kept after reload | Admin account only; trainer (assigned-only) view covered by tests, not clicked through |
| Browser, phone 375 px | List cards, compact stepper, profile header and scrolling tab bar, two-crumb breadcrumb | Chrome emulation, no real device |
| Asset build | Not needed | No CSS / JS changes; only existing Sneat classes and Alpine (bundled with Livewire) |

## Deferred
- Redesigns of other screens (send later Stitch exports the same way).
