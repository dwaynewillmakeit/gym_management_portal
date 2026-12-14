# Implementation Progress

_Last updated: 2026-12-14_

## Current focus

- **MVP:** 17 — Release readiness: repository side complete, commits `e0b094d` and `ab7a02f` (starter exercises); **server steps
  next (owner)**, following the runbook in [deployment.md](deployment.md) section 3
  ([spec](features/release-readiness.md))
- **Staff user guide:** [PDF](user-guide/Cutz-and-Curvz-User-Guide.pdf) written 2026-12-10 from the current screens.
  Also fixed: the client profile Overview counted days left without today (one fewer than the
  Membership & Payments tab); both now use `Membership::remainingDays()`. Suite 491 passed.
- **Hosting readiness check (2026-12-13):** `public/mix-manifest.json` (git-ignored, read by
  `mix()` in the layout) was missing from the asset upload steps; it is now in
  `ReleaseChecks::ASSETS` and [deployment.md](deployment.md) sections 1, 3.1 and 5. Suite 492 passed.
- **Staging site (2026-12-14):** set up by the owner on a Hostinger subdomain (folder inside
  another site's `public_html`, PHP 8.2, own database, `APP_ENV=staging`) from the pushed
  `feature/gym-app-improvements`, fresh data (no production copy). `release:check`: all OK.
  Server pitfalls met on the way (shared per-site PHP version, `proc_open` disabled for Composer,
  `DB_HOST=localhost`, `$` in `.env` values, hPanel extracting zips into a subfolder) are now in
  [deployment.md](deployment.md) sections 1, 2, 4 and 5. Next (owner): log in, change the admin
  password and clear `ADMIN_PASSWORD`, check the private URLs return 403/404 (section 7), and run
  the smoke test (section 4.2). The other app on that site pins PHP below 8.3 (Firebase /
  nette packages), so the site stays on 8.2 until it is updated; PHP 8.2 security support ends
  2026-12-31.
- **Staging sample data (2026-12-14):** `Database\Seeders\DemoDataSeeder` (run with
  `--class`, [deployment.md](deployment.md) section 2 step 8): 24 clients, memberships in every
  state through `PurchaseMembership`, monthly assessments, notes, two trainers (logins printed
  once), a bootcamp group, two routines, three plans with weekly sessions (past ones logged,
  group logs per member present), three months of other income / expenses. Refused in
  production, runs once, no Faker. `DemoDataSeederTest` (6 tests, including a 31 March run and
  page loads as admin and trainer). Suite 498 passed. Next (owner): push, `deploy.sh` on staging
  with `BRANCH=`, then run the seeder there.
- **Last completed:** Trainer clients, schedule and change password redesign (Stitch part 10), commit "Trainer screens and change password redesign"
  ([spec](features/trainer-screens-redesign.md)).
  Before that: set durations entered in minutes + seconds boxes (C107), commit "Enter set durations in minutes and seconds",
  client progress redesign (Stitch part 9), commit "Client progress redesign"
  ([spec](features/client-progress-redesign.md)), and workout log, trainer, exercise, routine and group progress detail redesign
  (Stitch part 8), commit "Training detail screens redesign" ([spec](features/training-detail-screens-redesign.md)), and
  memberships list, detail, plans, purchase and renew redesign (Stitch part 7),
  commit "Membership screens redesign" ([spec](features/membership-screens-redesign.md)), and group Log
  button fix plus a "Group" badge and group links on client workout logs, commit "Fix group Log
  buttons and link group workout logs"; Users, Roles, Audit Log and Settings redesign (Stitch part 6), commit "Admin screens redesign"
  ([spec](features/admin-screens-redesign.md)). Before that: Reports and Exercise Catalogue redesign (Stitch part 5), commit "Reports and catalogue redesign"
  ([spec](features/reports-catalogue-redesign.md)), Memberships, Expenses, Training
  Groups and trainer dashboard redesign (Stitch part 4), commit "Operations screens redesign"
  ([spec](features/operations-screens-redesign.md)), dashboard and Financial Summary redesign (Stitch part 3), commit
  "Dashboard and finance redesign" ([spec](features/dashboard-finance-redesign.md)), training screens
  redesign (Stitch part 2), commit "Training screens redesign"
  ([spec](features/training-screens-redesign.md)), client screens redesign
  (Stitch; navbar, Clients list, Add / Edit Client, client profile), commit "Client screens
  redesign" ([spec](features/client-screens-redesign.md)), and MVP 16 — Administration and audit ([spec](features/administration-audit.md)), commit `d7a74c2`

## Completed

- **Phases 0–2** (unreleased, on `feature/gym-app-improvements`): safety net, authorization and
  security, Laravel 12 / Livewire 3.8 upgrade. See [roadmap.md](roadmap.md).
- **MVP 00 — Project foundation** (2026-12-02): `AGENTS.md`, roadmap, decisions, UI guidelines,
  feature template, verified baseline (70 tests, asset build).
- **MVP 01 — Membership management** (2026-12-02, commit `79b291e`): plans, purchase with full
  payment, renewal, cancellation, derived status, listing/details/overview, client integration,
  permission-aware menu, legacy payment backfill. See the [spec](features/membership-management.md).
- **MVP 02 — Client management and assessments** (2026-12-02, commit `119de4c`). Details, files and tests in the
  [spec](features/client-management-assessments.md):
  1. Client record: email optional (unique when given); staff-set Active/Inactive status with
     who/when/reason; inactive hidden from client list (filter) and membership search; memberships
     can't be sold to inactive clients (R18).
  2. Assessments: `body_assessments` with the 11 measurements in fixed units (C26), `Metrics` as the
     single definition; profile section with initial vs latest, history, add/edit/delete; Add
     Client creates the initial assessment. Replaces the progress report section.
  3. `assessments:backfill-legacy` (dry run / `--execute`, idempotent, source checksum check,
     unconvertible values preserved and flagged).
  4. Client notes log with author/manager rules (C28, R19).
  5. Verification and docs.
- **MVP 03 — Financial management** (2026-12-02, commit `8afe498`). Built on documented defaults
  because O1/O8/O3 were unresolved: single-entry (R21), no inventory (R22), pay as an expense
  (R23), permissions (R24), entry/category rules (R25). Details in the
  [spec](features/financial-management.md):
  1. Finance categories (income/expense) with starter list seeded by the migration; add, rename,
     deactivate; Categories page.
  2. Other income and expenses (`finance_transactions`): list with date/category/method/text
     filters and filtered total, add/edit modal, soft delete; one shared component for both types.
  3. Financial summary: income (membership payments + other income), expenses, net, breakdowns
     with share, last 6 months; period presets and custom range.
  4. Routes, permission-aware "Finance" menu, tests, docs.
- **MVP 04 — Trainer management** (2026-12-02, commit `ad662af`). Product owner settled O2–O5: PT
  billing deferred (C30), trainer pay as an expense only (C31), trainers see only assigned clients
  (C32), several trainers per client (C33). Smaller defaults R26–R28. Details in the
  [spec](features/trainer-management.md):
  1. `trainer_profiles` (one per staff user) and `client_trainer_assignments` (current while not
     ended; never deleted); `Trainer` role seeded with `view assigned clients`.
  2. Trainers page: onboarding from an existing staff account, edit, deactivate (ends current
     assignments), reactivate; trainer detail page with current and past clients.
  3. Client profile "Trainers" card: assign (several trainers), end with date and reason, history.
  4. Client list and profile limited to assigned clients for `view assigned clients`; trainer
     column and filter.
  5. Routes, permission-aware "Trainers" menu item, tests, docs.
- **MVP 05 — Training groups** (2026-12-02, commit `4725655`). Product owner rules: several trainers
  per group (C34), trainers see members of groups they lead (C35), clients in several groups
  (C36), optional capacity (C37). Defaults R29–R30. Details in the
  [spec](features/training-groups.md):
  1. `training_groups`, `training_group_members`, `training_group_trainers` (history kept, never
     deleted); permissions `view training groups`, `manage training groups`.
  2. Groups page (add/edit modal, deactivate/reactivate, "My Training Groups" for trainers) and
     group page (assign/remove trainers, search/add/remove members, capacity, history).
  3. Trainer visibility extended to members of active groups they lead; groups listed on the client
     profile and trainer page; deactivating a trainer also ends their group roles.
  4. Menu `permission` may be a list ("any of"); routes, tests, docs.
- **MVP 06 — Exercise catalogue** (2026-12-02, commit `975ddd7`). Product owner rules: tick boxes
  for what is recorded (C38), category + optional muscle group (C39), editable lists (C40),
  trainers view / admins manage (C41). Defaults R31–R32. Details in the
  [spec](features/exercise-catalogue.md):
  1. `exercise_list_items` (categories, muscle groups, equipment; starter rows in the migration)
     and `exercises`; permissions `view exercises`, `manage exercises`; Trainer role starts with
     `view exercises`.
  2. Exercise list (search and filters in the URL, add/edit modal, deactivate/reactivate) and
     exercise page.
  3. Lists page: add, rename, deactivate entries, usage counts.
  4. Routes, "Exercises" menu item, tests, docs.
- **MVP 07 — Workout routine builder** (2026-12-02, commit `8b3b2b3`). Product owner rules:
  private per trainer (C42), per-set targets (C43), simple ordered list (C44), built from
  existing patterns without an external design (C45). Defaults R33–R35. Details in the
  [spec](features/workout-routine-builder.md):
  1. `routines`, `routine_exercises` (soft-deleted), `routine_exercise_sets`; permissions
     `manage routines`, `manage all routines`; Trainer role starts with `manage routines`;
     `App\Support\Duration` (seconds / m:ss / h:mm:ss).
  2. Routine list ("My Routines", or all with an owner filter) and new-routine modal.
  3. Builder: details, add/edit exercise with set rows, move up/down, remove, deactivate.
  4. Routes, "Routines" menu item, tests, docs.
- **MVP 08 — Training plans** (2026-12-02, commit `93a06ff`). Product owner rules: one shared
  group plan (C46, resolves O6), routines copied into plans (C47), dated plans with several
  workouts (C48), built from existing patterns (C49). Defaults R36–R38. Details in the
  [spec](features/training-plans.md):
  1. `training_plans` (client or group), `training_plan_workouts`, `training_plan_exercises`,
     `training_plan_exercise_sets` (all soft-delete except set rows); permissions `view training
     plans`, `manage training plans`; Trainer role starts with both.
  2. "Training Plans" card on the client profile (own plans + current group plans) and group page,
     with a New Plan modal.
  3. Plan page: details, delete, workouts copied from routines or empty (rename, move, remove),
     workout exercises via the routine builder's editor, now a shared partial.
  4. Route, tests, docs.
- **MVP 09 — Training scheduling** (2026-12-02, commit `10a28e5`). Product owner rules: no
  working hours (C50, resolves O7), overlaps warn but can be saved (C51), weekly repeat (C52), week
  table from existing patterns (C53). Defaults R39–R41. Details in the
  [spec](features/training-scheduling.md):
  1. `training_sessions` (plan, optional plan workout, trainer, date, `HH:MM` start / end,
     duration, notes, series id, cancel reason / who / when; never deleted); permissions `view
     training sessions`, `manage training sessions`; Trainer role starts with both.
  2. Plan page "Sessions" card: schedule (optionally weekly, skipping dates after the plan end),
     reschedule, cancel with reason; overlap warning for the same trainer, client or group with
     "Save anyway" (`Support\Scheduling\SessionOverlaps`).
  3. Schedule page (`/schedule`): Monday–Sunday week table with navigation, trainer filter and
     "Show cancelled"; lists only sessions the user can see.
  4. Route, "Schedule" menu item, tests, docs.
- **MVP 10 — Individual workout logging** (2026-12-02, commit `04ef3f0`). Product owner rules:
  start from a session, a plan workout or blank (C54), logging a session marks it Completed (C55),
  pre-filled and fully editable (C56), built from existing patterns (C57). Defaults R42–R44.
  Details in the [spec](features/individual-workout-logging.md):
  1. `workout_logs` (soft-deleted), `workout_log_exercises`, `workout_log_sets` (actuals plus copied
     targets); session status `completed`; permissions `view workout logs`, `manage workout logs`;
     Trainer role starts with both.
  2. Log editor (create / edit): pre-filled from the plan workout, change values, add / remove
     sets, remove exercises, add catalogue exercises; `SaveWorkoutLog` (one log per session, row
     lock).
  3. Log page (target vs actual, edit, delete reopens the session), client profile "Workout Logs"
     card with a Log Workout menu, "Log" on plan workouts, "Log workout" / "View log" on sessions.
  4. Routes, tests, docs.
- **MVP 11 — Group workout logging** (2026-12-02, commit `437e65f`). Product owner rules: one
  screen with attendance and a tab per member, one log per member present (C58), start from a
  group session or group plan workout (C59), edit per member and reopen to log missed members
  (C60), built from existing patterns (C61). Defaults R45–R46. Details in the
  [spec](features/group-workout-logging.md):
  1. Shared set rules extracted to `Support\WorkoutLogs\SetEntries` (individual editor uses it).
  2. Group log screen (`WorkoutLog\GroupEditor`): attendance, member tabs, copy to all present,
     shared exercises; `SaveGroupWorkoutLogs` (session row lock, no duplicate member logs).
  3. Session `logs()` / `isGroupLoggable()`; deleting a member's log reschedules the session only
     after the last one; plan page links ("Log group workout", "Log missed members", logged names).
  4. Route, `WorkoutLogPolicy::createForGroup`, tests, docs. No migration, no new permission.
- **MVP 12 — Fitness progress reporting** (2026-12-02, commit `7f2699e`). Product owner rules:
  on screen with a print layout, PDF and email moved to MVP 14 (C62, resolves O10), best set +
  volume per exercise (C63), group member comparison table (C64), built from existing patterns
  (C65). Defaults R47–R48. Details in the [spec](features/fitness-progress-reporting.md):
  1. `Support\Progress\{Period, AssessmentProgress, ExerciseProgress}` (the only place progress
     figures are calculated).
  2. Client progress page (`/clients/{client}/progress`): period filter, assessment first vs
     latest with chart, workouts per exercise with chart and table, print layout.
  3. Group progress page (`/training-groups/{group}/progress`): member comparison table.
  4. "Progress" buttons on the client profile and group page; `viewProgress` on the client and
     group policies; routes; tests; docs. No migration, no new permission, no new package.
- **MVP 13 — Gym performance reporting** (2026-12-02, commit `d94544f`). Product owner rules:
  refunds only when cancelling, one per membership, up to the amount paid (C66, resolves O11);
  cash basis (C67); separate report pages with a new `view reports` permission (C68); CSV
  download (C69); built from existing patterns (C70). Defaults R49–R51. Details in the
  [spec](features/gym-performance-reporting.md):
  1. Refunds: `membership_refunds` table and `MembershipRefund` model; `refund memberships`
     permission; refund fields in the cancel modal (`CancelMembership` records it under the
     membership row lock); refund shown on the membership page.
  2. Revenue net of refunds: `FinanceSummary` (Finance summary page, reports) and the Membership
     Overview income tile; `Money::formatSignedCents`.
  3. `Support\Reports\{ReportPeriod, FinancialReport, MembershipReport, TrainingReport, Csv}`.
  4. Report pages `/reports/financial`, `/reports/memberships`, `/reports/training` with period
     filter, stat tiles, charts, tables, CSV and print; Gate abilities; "Reports" menu group;
     `gym.renewal_grace_days` setting; tests; docs. No new package.
- **MVP 14 — Client communication** (2026-12-03, commit `7030d1f`). Product owner rules: receipts,
  progress reports, reminders and free-text messages (C71); email plus WhatsApp click-to-chat
  links, no SMS provider (C72); manual reminders (C73); existing patterns (C74); dompdf added
  (C75). Defaults R52–R54. Details in the [spec](features/client-communication.md):
  1. `client_messages` log and `ClientMessage` model; `view client messages` / `send client
     messages` permissions; `ClientMessagePolicy`; `MembershipPolicy::viewReceipt`.
  2. PDFs: `Support\Documents\{ReceiptPdf, ProgressPdf}`, `views/documents/*`,
     `DocumentController` (`memberships.receipt`, `clients.progress.pdf`).
  3. Email and WhatsApp: `Actions\Communication\SendClientMessage`, `Mail\ClientMessageMail`,
     `Support\Communication\{WhatsApp, Templates}`; `Livewire\Communication\Compose` (button +
     modal) on the membership page (receipt, reminder), progress page (report) and client profile
     (message); `Communication\ClientMessages` history card; error flash in `layouts/app`.
  4. `config/gym.php` gym details (`GYM_*`) and WhatsApp codes; deployment notes for SMTP; tests;
     docs.
- **MVP 15 — Operational dashboard** (2026-12-03, commit `96f37dc`). Product owner rules: one
  dashboard with cards by permission (C76); today's schedule, membership snapshot, this month's
  money, my clients & recent logs, quick actions (C77); open to all staff, payment list and client
  totals removed (C78); existing patterns plus the menu clean-up (C79). Defaults R55. Details in
  the [spec](features/operational-dashboard.md):
  1. `Livewire\Dashboard` rewritten: every card built only with its permission, figures as view
     data; session rows with the plan page's log actions (`livewire/dashboard/session-rows`);
     money chart through the progress chart partial; demo `dashboards-analytics.js` dropped from
     `welcome.blade.php`; unused `Livewire\Payment\All` removed.
  2. Menu: permission keys on Client Management and User Management links, route-name slugs (active
     item highlighted), "Change Your Password".
  3. Tests (`DashboardTest`, 8) and docs.
- **MVP 16 — Administration and audit** (2026-12-03, commit `d7a74c2`). Product owner rules: own
  `audit_logs` table, no package (C80); record changes, logins, role / permission and account
  changes (C81); gym details and payment methods on a Settings page (C82); `view audit log`
  permission, entries kept forever (C83). Defaults R56–R57. Details in the
  [spec](features/administration-audit.md):
  1. Audit history: `audit_logs`, `AuditLog`, `Support\Audit\AuditTrail`; `HasAuditColumns` logs
     created / updated / deleted / restored; login / logout / failed login listeners; role,
     permission and user-role entries; Audit Log page with filters and old → new tables.
  2. Settings: `settings`, `Setting`, `Support\Settings\GymSettings` applied over `config('gym.*')`;
     Settings page (gym details, payment methods: add, rename, deactivate);
     `gym.payment_method_labels` for labels of inactive methods; finance form keeps an edited
     entry's inactive method.
  3. Permissions `view audit log`, `manage settings`; policies; routes; "Administration" menu
     group; tests (`AuditLogTest` 6, `SettingsTest` 5); docs.
- **MVP 17 — Release readiness, repository side** (2026-12-03, commit `e0b094d`). Product owner
  rules: logo fix, empty folder removed, runbook (C84); `release:check` preflight (C85); app stays
  in `public_html` (C86); backfills by hand from the runbook (C87). Default R58. Details in the
  [spec](features/release-readiness.md):
  1. `php artisan release:check` (`Support\Release\ReleaseChecks`): read-only OK / WARN / FAIL
     checks, exit 1 on failure, no secrets printed.
  2. `logo.JPG` → `logo.jpg`; `app/Livewire/Expense/` removed.
  3. `docs/deployment.md` rewritten as the release runbook; `SmokeTest` covers every top-level
     page; `ReleaseCheckTest` (5).
  4. Starter exercises (C88, commit `ab7a02f`): 53 catalogue exercises added by
     migration `2026_12_03_000021_add_starter_exercises` (skips existing names).
- **Client screens redesign** (2026-12-03, commit "Client screens redesign"). Stitch export adapted to Sneat:
  app-wide navbar breadcrumb and user name / role (C89), Clients list (C90), three-step Add / Edit
  Client (C91), client profile header + tabs + Overview (C92). Defaults R59. No data, permission
  or validation changes. 442 tests pass; desktop and phone checked in the browser. Details in the
  [spec](features/client-screens-redesign.md).
- **Training screens redesign** (2026-12-03, commit "Training screens redesign"). Stitch export part 2 adapted to
  Sneat: Log Workout in two columns with a saved Done tick per set (C93, migration
  `2026_12_03_000022`), templates from plan workouts, routines or blank (C94), searchable
  dropdowns `x-searchable-select` (C95), Training Plan summary / sessions / collapsible workouts
  (C96), Weekly Schedule legend, session popup and phone day strip (C97). Defaults R60. 451 tests
  pass; desktop and phone checked in the browser. Details in the
  [spec](features/training-screens-redesign.md).
- **Dashboard and Financial Summary redesign** (2026-12-03, commit "Dashboard and finance redesign"). Stitch export
  part 3 adapted to Sneat, no data or permission changes: dashboard session count, focused quick
  actions with "More", next session highlighted, Renew on expiring memberships, phone layout
  (C98); finance header with period, record buttons and section pills, share bars, current month,
  phone list, new "Last 6 months" period (C99); `Money::formatCompactCents()`. Defaults R61. 457
  tests pass; desktop and phone checked in the browser. Details in the
  [spec](features/dashboard-finance-redesign.md).
- **Memberships, Expenses, Training Groups and trainer dashboard redesign** (2026-12-04, commit
  "Operations screens redesign"). Stitch export part 4 adapted to Sneat, no data or permission changes (C100):
  Membership Overview header with pills, KPI icons and Renew; Expenses / Other Income header with
  shared finance pills, paired columns and phone cards with folding filters; Training Groups status
  pills with counts, capacity bars and a group Log button; group page header card, members first on
  phones, "Show all" after 10; trainer dashboard "My assigned clients" with Log buttons. Defaults
  R62. 462 tests pass; desktop and phone checked in the browser. Details in the
  [spec](features/operations-screens-redesign.md).
- **Reports and Exercise Catalogue redesign** (2026-12-04, commit "Reports and catalogue redesign"). Stitch export part 5
  adapted to Sneat, no data, permission or CSV changes (C101): report header card with report
  pills, figure cards with icons, share bars on the Financial Report breakdowns, phone lists for
  the monthly, plan and trainer tables, short amounts on phones; Exercise Catalogue header with
  count, phone cards. Defaults R63. 466 tests pass; desktop and phone checked in the browser.
  Details in the [spec](features/reports-catalogue-redesign.md).
- **Users, Roles, Audit Log and Settings redesign** (2026-12-04, commit "Admin screens redesign"). Stitch export
  part 6 adapted to Sneat, no schema or permission changes (C102): admin header card with
  Settings / Audit Log / Users / Roles pills; users with initials, role badges, status badge and a
  status filter; roles with assigned-user counts and a wider permissions modal; audit cards on
  phones with folding filters and inline changes. Defaults R64. 470 tests pass; desktop and phone
  checked in the browser. Details in the [spec](features/admin-screens-redesign.md).
- **Fix: group Log buttons** (2026-12-05, commit "Fix group Log buttons and link group workout logs"). The Log buttons on the Training
  Groups list and group page (part 4) opened the group editor without a session or plan workout,
  which returns 404. They now lead to today's first scheduled group session, else the group's
  current plan, and are hidden when there is neither (`TrainingGroup::logUrl()`). 470 tests pass
  (the two group Log tests now follow the link); checked in the browser.
- **Group badge and link on client workout logs** (2026-12-05, commit "Fix group Log buttons and link group workout logs"). Logs saved from
  a group workout (their plan is a group plan) show a "Group" badge in the client profile's
  Workouts list and Overview "Recent Workout Logs" (`workout-log/partials/group-badge`), and the
  log page names the group; both link to the group when the user may open it
  (`TrainingGroupPolicy::view`), otherwise plain text. 471 tests pass (+1); checked in the browser.
- **Memberships list, detail, plans, purchase and renew redesign** (2026-12-05, commit "Membership screens redesign").
  Stitch export part 7 adapted to Sneat, no data, rule or permission changes (C103): shared
  membership pills on the Overview, All Memberships and Plans; phone cards for memberships and
  plans with folding sort / date filters; detail header with back arrow and icon buttons, history
  list on phones; back links and a compact "Previous" line on Purchase / Renew; the stale
  "receipts later" note replaced; staff wording "Sell membership" / "New memberships" instead of
  "Purchase" (C104). Defaults R65. 475 tests pass; desktop and phone checked in the
  browser. Details in the [spec](features/membership-screens-redesign.md).
- **Workout log, trainer, exercise, routine and group progress detail redesign** (2026-12-05, commit "Training detail screens redesign").
  Stitch export part 8 adapted to Sneat, no data, rule or permission changes (C105): header cards
  with a back arrow on the log page, Log / Edit Workout, trainer, exercise, Exercise Lists,
  routine and group progress; phone set lines on the log page, phone lists on the trainer page,
  Exercise Lists as pills below xl with phone lists, routine and training plan exercises with one
  line per set (like the log page), group progress member cards (the table still prints). Defaults R66. 481 tests pass;
  desktop and phone checked in the browser. Details in the
  [spec](features/training-detail-screens-redesign.md).
- **Client progress redesign** (2026-12-05, commit "Client progress redesign"). Stitch export part 9 adapted to
  Sneat, no data, rule or permission changes (C106): header card with a back arrow, chart and
  exercise pickers in the section headers, phone tiles (weight change, body fat change,
  workouts), phone lists for measurements and workouts (the tables still print). Defaults R67.
  482 tests pass; desktop and phone checked in the browser. Details in the
  [spec](features/client-progress-redesign.md).
- **Minutes and seconds boxes for set durations** (2026-12-05, commit "Enter set durations in minutes and seconds"). Owner request
  (C107): Log Workout, the group workout editor and the routine / plan set targets take a set
  duration in two number boxes (minutes : seconds, number pad on phones) instead of one "s or
  m:ss" text box; plan targets fill the boxes or show as placeholders. Shared partial
  `livewire/partials/duration-input`, `Duration::toInputs()` / `fromInputs()`, set keys
  `duration_min` / `duration_sec` with rules in `SetEntries::durationRules()` /
  `durationErrors()` (0:00 and over 6 hours refused). Storage unchanged (seconds). 484 tests pass
  (`DurationEntryTest` +2, duration cases in the routine and log tests updated); routine modal and
  log editor checked on a phone in the browser.
- **Trainer clients, schedule and change password redesign** (2026-12-10, commit "Trainer screens and change password redesign"). Stitch export part 10
  adapted to Sneat, no schema, rule or permission changes (C108): Dashboard / My Clients / Schedule
  pills for staff limited to their own clients, My Clients phone cards with the emergency contact,
  phone schedule with the next day that has sessions and folding filters, change password card
  with show / hide buttons. Defaults R68. 490 tests pass; desktop and phone checked in the browser
  as a trainer. Details in the [spec](features/trainer-screens-redesign.md).

## Verification (MVP 17, repository side)

| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | **433 passed, 0 failed** | In-memory SQLite. 426 at MVP 16; new `ReleaseCheckTest` (5); `SmokeTest` extended to 29 pages; 2 starter exercise tests |
| Starter exercises (scratch DB) | 53 added, rerun adds none | Not checked on MySQL (staging rehearsal) |
| `npm run prod` | Compiled successfully | 2 existing webpack warnings |
| `php artisan release:check` (scratch DB) | No failures | Warnings expected locally: APP_ENV local, debug on, http, no `gd`, scratch measurements not backfilled |
| Server steps | Not done | Owner: staging rehearsal with a production copy, MySQL, SMTP, PHP 8.2+, backups, merge / push / deploy (runbook section 3) |

MVP 02–16 verification is recorded in their specs
([02](features/client-management-assessments.md), [03](features/financial-management.md),
[04](features/trainer-management.md), [05](features/training-groups.md),
[06](features/exercise-catalogue.md), [07](features/workout-routine-builder.md),
[08](features/training-plans.md), [09](features/training-scheduling.md),
[10](features/individual-workout-logging.md), [11](features/group-workout-logging.md),
[12](features/fitness-progress-reporting.md), [13](features/gym-performance-reporting.md),
[14](features/client-communication.md), [15](features/operational-dashboard.md),
[16](features/administration-audit.md)).

## Outstanding

1. Resolved in MVP 17: logo file renamed to `logo.jpg` (C84).
2. Resolved in MVP 15: every menu link has a `permission` key, slugs match route names, label fixed.
3. Resolved in MVP 15: the dashboard stays open to all staff (C78), but every card checks its own
   permission; the payment list and client totals were removed.
4. UI inconsistencies on older screens (hard-coded `<title>`, "Admin" in navbar, two shells, mixed
   validation markup, `span.error` on the client form). Address only when the screen is touched.
5. `docs/01..03` are historical (the deployment guide's "Phase 3" wording was removed in MVP 17).
6. `docker-compose.yml` / `docker/` stale. `phpunit.xml` references the PHPUnit 10.5 schema. Kept
   out of the release (C84); remove / update later with approval.
7. `deploy.sh` deploys `origin/main`: merging `feature/gym-app-improvements` into `main` and pushing
   need the owner's explicit authorisation (runbook 3.1 step 4).
8. Resolved in MVP 17: empty `app/Livewire/Expense/` removed (C84).
9. Server (owner, runbook section 3): staging subdomain, PHP 8.2+, backups. The app stays in
   `public_html` (C86); scheduler cron not needed until a scheduled task exists.
10. Staging rehearsal on a production copy (runbook 3.2): review both backfill dry-run reports
    (payments C25, measurements R20) with staff; verify purchase concurrency, the `clients` column
    change, JSON columns and the settings cache on MySQL; note the audit entry count.
11. After release: assign membership, client-notes, finance and trainer permissions to non-Admin
    roles (R14, R19, R24, R27); decide which client-section permissions the Trainer role gets.
12. A release after go-live: drop the legacy measurement columns on `clients` and the
    `progress_reports` table (R9), after confirming the backfill.
13. Deferred client clean-up: body type value `ecotomorph` typo, `target_areas` CSV, first/last name.
14. Product owner to confirm MVP 03 assumptions R21 (single-entry), R22 (no inventory), R23 (pay as
    expense), R24, R25 and the starter category list. (O11 refunds resolved in MVP 13: C66, C67.)
15. Trainer scoping (C32) covers the client list and profile, and the dashboard's schedule and
    log cards (MVP 15). All Memberships, the Membership Overview and the dashboard's membership
    card aren't limited to assigned clients, so don't grant `view memberships` to the Trainer role
    without reviewing this.
16. Product owner to confirm MVP 04 assumptions R26 (onboard from existing staff account), R27
    (permissions), R28 (assignment rules, deactivation ends assignments).
17. Product owner to confirm MVP 05 assumptions R29 (group permissions) and R30 (group rules,
    reversible group deactivation).
18. Product owner to confirm MVP 06 assumptions R31 (exercise permissions) and R32 (one equipment
    entry per exercise, list rules) and the starter lists. Trainer roles created before MVP 06
    (dev databases only) need `view exercises` granted on the Roles page.
19. Product owner to confirm MVP 07 assumptions R33 (routine permissions, owner fixed), R34 (units:
    lb, seconds, metres; ranges) and R35 (routine rules). Trainer roles created before MVP 07 (dev
    only) need `manage routines` granted on the Roles page.
20. Product owner to confirm MVP 08 assumptions R36 (plan permissions and visibility), R37 (status
    from dates, overlaps allowed) and R38 (plan rules, delete for mistakes). Trainer roles created
    before MVP 08 (dev only) need the plan permissions granted on the Roles page.
21. Product owner to confirm MVP 09 assumptions R39 (session permissions and visibility), R40
    (session rules: within plan dates, 15–240 min, ends by midnight, only future scheduled sessions
    changeable, never deleted) and R41 (local date + `HH:MM` times). Trainer roles created before
    MVP 09 (dev only) need the session permissions granted on the Roles page.
22. Product owner to confirm MVP 10 assumptions R42 (log permissions; any user who can manage logs
    may edit or delete any visible log), R43 (log rules, reps may be 0, one log per session) and
    R44 (rows replaced on save, targets copied, delete reopens the session). Trainer roles created
    before MVP 10 (dev only) need the log permissions granted on the Roles page.
23. Product owner to confirm MVP 11 assumptions R45 (group logging permissions) and R46 (current
    members only, all start ticked, shared exercises with per-member sets, no duplicate member
    logs per session).
24. Product owner to confirm MVP 12 assumptions R47 (progress access via existing permissions;
    Trainer role lacks `view progress reports`, so trainers see workouts only until it's granted)
    and R48 (periods and figure definitions). (PDF progress reports added in MVP 14, C75.)
25. Product owner to confirm MVP 13 assumptions R49 (`refund memberships` and `view reports`, not
    given to the Trainer role; refund amounts on the membership report need `view payment
    records`), R50 (report periods) and R51 (KPI definitions, 14-day renewal grace). After release,
    grant `view reports` / `refund memberships` to manager roles on the Roles page.
26. `Money::formatCents()` prints negative amounts wrongly (pre-existing); refund-affected totals use
    `Money::formatSignedCents()`. Fix `formatCents` only with approval.
27. Product owner to confirm MVP 14 assumptions R52 (message permissions, not given to the Trainer
    role), R53 (log every email / WhatsApp opening, no automatic retry) and R54 (receipt numbering,
    WhatsApp number rules, reminders for active memberships only, template wording). Before the
    release: real SMTP settings in `.env` and a test send (deployment checklist); optional `GYM_*`
    details for receipts. The Membership Overview "Approaching expiry" list doesn't show who was
    already reminded (the membership page does).
28. Product owner to confirm MVP 15 assumption R55 (which permission shows each dashboard card,
    "My sessions" vs "Other sessions", 5-row lists, quick action set).
29. Product owner to confirm MVP 16 assumptions R56 (what is audited and left out, System entries,
    page filters) and R57 (settings rules, payment method keys fixed, deactivate not delete).
    Audit volume: the release backfills (payments C25, measurements R20) will write many "System"
    entries; check the count during the MVP 17 rehearsal. After release, grant `view audit log` /
    `manage settings` to manager roles if wanted.
30. Product owner to confirm the client screens redesign defaults R59 (breadcrumb, Overview
    contents, Message button opens the Notes & Messages tab, hidden tabs instead of notices).
    Further Stitch screens follow the same approach (spec "Deferred").
31. The body-type value `ecotomorph` is a legacy misspelling stored in existing client rows. The
    screens now show "Ectomorph"; correcting the stored value would need a data migration
    (not planned).
32. Product owner to confirm the training screens defaults R60 (Done tick not recorded for group
    logs and older logs, template list contents, Blank clears the name). The group workout log
    page keeps its old layout (not in the export).
33. Product owner to confirm the dashboard / finance defaults R61 (quick-action order and "More",
    "Next up" rule, "Last 6 months" period, phones without the dashboard chart).
34. Product owner to confirm the operations screens defaults R62 (overview header line instead of
    the Upcoming / sales cards, member list limit, assigned clients instead of a "Log workout"
    quick action). The Finance Categories page has no section pills yet (not in the export).
35. Product owner to confirm the reports / catalogue defaults R63 (net-first membership revenue
    cards, no "Report ready" banner, report pills only with two or more reports). Report printing
    was not rechecked after the redesign.
36. Product owner to confirm the admin screens defaults R64 (no role select when creating a user,
    inline audit changes instead of a modal, admin pills only with two or more admin pages).
37. Product owner to confirm the membership screens defaults R65 (receipt note wording, "Expiring
    soon" instead of "Active" on phones, no sticky phone summary on Purchase / Renew).
38. Product owner to confirm the training detail screens defaults R66 (log editor layout kept,
    one Add per exercise list, group progress phone cards not printed).
39. Product owner to confirm the client progress defaults R67 (neutral change badges, targets met
    green only when all met, charts kept on phones).
40. Product owner to confirm the trainer screens defaults R68 (schedule layout for all staff,
    trainer names, filter and legend kept, emergency contact only in the limited client list).

## Blockers

- The release needs owner-provided server prerequisites: Hostinger PHP 8.2+ (web and CLI), a
  staging subdomain with its own database and a copy of production data, backups, SMTP settings
  in `.env`.

## Next action

0. Adapt any further Stitch exports the same way (specs `client-screens-redesign.md`,
   `training-screens-redesign.md`, `dashboard-finance-redesign.md`,
   `operations-screens-redesign.md`, `reports-catalogue-redesign.md`, `admin-screens-redesign.md`,
   `membership-screens-redesign.md`, `training-detail-screens-redesign.md`, `client-progress-redesign.md`,
   `trainer-screens-redesign.md`).
1. Owner: follow [deployment.md](deployment.md) section 3. Start with 3.1 (PHP 8.2+, staging
   site, production data copy, asset build), then the staging rehearsal in 3.2 with
   `php artisan release:check` and both backfill dry runs reviewed with staff. Fix anything the
   rehearsal finds in the repository and rehearse again until it runs clean.
2. Merge `feature/gym-app-improvements` into `main` and push only with the owner's explicit
   authorisation (runbook 3.1 step 4). Production (3.3) only after a clean rehearsal.
3. After the release: the 3.4 tasks, then the owner confirmations (Outstanding 14–29). Dropping the
   legacy measurement columns (Outstanding 12) goes in a later release.

## Repository state

- Branch `feature/gym-app-improvements`. MVP 01 committed as `79b291e`, MVP 02 as `119de4c`,
  MVP 03 as `8afe498`, MVP 04 as `ad662af`, MVP 05 as `4725655`, MVP 06 as `975ddd7`, MVP 07 as `8b3b2b3`, MVP 08 as `93a06ff`. MVP 09 as `10a28e5`. MVP 10 as `04ef3f0`. MVP 11 as `437e65f`. MVP 12 as `7f2699e`. MVP 13 as `d94544f`. MVP 14 as `7030d1f`. MVP 15 as `96f37dc`. MVP 16 as `d7a74c2`. MVP 17 (repository side) as `e0b094d`; starter exercises (C88) as `ab7a02f`; client screens redesign in the commit "Client screens redesign (Stitch, adapted to Sneat)". Not pushed.
- Pre-existing local items preserved: `.env` (not read), compiled assets in `public/assets`
  (git-ignored).
