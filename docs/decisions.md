# Decisions

Three kinds of entries, kept separate:
- **Confirmed**: decided by the product owner or already built. Follow them.
- **Recommendations / assumptions**: proposed defaults. Not binding until confirmed; revisit when
  the relevant MVP is specified.
- **Open**: unresolved. Do not silently pick a permanent rule; ask, or use a documented,
  easily changed default and record it here as an assumption.

## Confirmed

| # | Decision | Reasoning | Source |
|---|---|---|---|
| C1 | Staff-only application; clients never log in (no portal, app or client auth) | Scope and security | Product owner |
| C2 | Single gym in Jamaica; no multi-branch | Scope | Product owner |
| C3 | Keep Laravel 12, Livewire 3 + Form objects, spatie/permission 6, Sneat Bootstrap 5, jQuery, Laravel Mix; no framework replacement | Working, recently upgraded stack | Phase 2 |
| C4 | Assets built locally with Mix and uploaded; no Vite move | No Node on the server; minimal churn | Phase 2 |
| C5 | Hostinger shared hosting: cron yes; no queue daemons, WebSockets or server Node | Hosting plan | Product owner |
| C6 | Production requires PHP 8.2+ (web and CLI) | Laravel 12 minimum; enforced in `deploy.sh` | Phase 2 |
| C7 | Authorization in three layers: `can:` route middleware, Policies, `authorize()` in `mount()` and every action; `Admin` role bypasses via `Gate::before` | Blade `@can` alone protected nothing (review finding S1) | Phase 1 |
| C8 | Permissions are defined in the idempotent `PermissionSeeder`, re-run on every deploy | Reproducible environments | Phase 0/1 |
| C9 | Tests always run on in-memory SQLite, never a real database | Earlier tests could wipe live data | Phase 0 |
| C10 | All work on `feature/gym-app-improvements`; one combined production release, no per-MVP deploys | Product owner | Product owner |
| C11 | Memberships: daily, weekly and monthly plans; paid in full upfront; staff choose the renewal start date | Business requirement | Product owner |
| C12 | PDF payment receipts, with optional email delivery | Business requirement | Product owner |
| C13 | Body measurements and progress reports become one unified assessment / progress history | Business requirement (review findings D2, D3) | Product owner |
| C14 | Exclusions: attendance tracking, check-ins, client accounts/portals/apps, public APIs, public website, multi-branch, long-running infrastructure | Scope | Product owner |
| C15 | MVP order 00–17 as in [roadmap.md](roadmap.md) | Dependency order | Product owner |
| C16 | Data migrations must preserve existing production data | Live data exists | Product owner |
| C17 | **Preserve the existing Sneat Bootstrap 5 admin template.** It stays the primary UI foundation: preserve shell, navigation, layouts, typography, colours and component conventions; no other CSS framework, component library or admin template; no redesign of unrelated screens; standard CRUD built directly with existing patterns; external design tools (e.g. Stitch) only for complex workflows, with exports used as reference and adapted to Sneat; significant visual identity or template changes need explicit approval | The app already has an established UI foundation; reusing existing components reduces effort; preserving conventions keeps the UI consistent; replacing the template adds needless regression risk; external design is only worth it where visual planning adds real value | Product owner (2026-12-02) |
| C18 | Each MVP's design approach (direct implementation or external design) is a recommendation recorded in [roadmap.md](roadmap.md), not a mandatory dependency | Avoid blocking standard screens on design work | Product owner (2026-12-02) |
| C19 | Open decisions are documented, not silently decided; they must be resolved before implementing functionality that materially depends on them | Avoid baking in wrong business rules | Product owner (2026-12-02) |
| C20 | Monthly periods: same day n months later minus one day (Dec 2 → Jan 1); if the start day doesn't exist in the target month, end on that month's last day (Jan 31 → Feb 28/29). The end date is only pre-filled: staff can change it when taking the payment, and the membership is flagged `end_date_adjusted`. Resolves O13 | Staff choose the period at the counter; predictable default without date overflow | Product owner (2026-12-02, MVP 01) |
| C21 | "Today" for memberships is the business date in `config('gym.timezone')` (default `America/Jamaica`, env `GYM_TIMEZONE`), via `App\Support\BusinessDate`. `config/app.php` stays UTC; timestamps are converted for display. Resolves R1 | Status flips at local midnight, not 7 pm; no app-wide timezone change to existing timestamps | Product owner (2026-12-02, MVP 01) |
| C22 | The standalone "Record Payment" flow is replaced by Purchase/Renew Membership. Payments linked to a membership cannot be edited or deleted (even by Admin); unlinked legacy payments stay editable | One payment path; payments can't drift from their membership | Product owner (2026-12-02, MVP 01) |
| C23 | Periods are inclusive. Daily: the calendar day of the start date (Dec 2 → Dec 2). Weekly: 7 days (Dec 2 → Dec 8). Resolves O12 | MVP 01 brief examples | Product owner (MVP 01 brief) |
| C24 | Memberships are paid in full; the amount received must equal the agreed price. Overlapping non-cancelled memberships are prevented; a renewal starts the day after the current one ends (or today if expired), changeable by staff | MVP 01 brief: full payment, prohibited overlaps, staff-chosen renewal start | Product owner (MVP 01 brief) |
| C25 | Legacy backfill: payments whose periods overlap another payment of the same client (including exact duplicates), or an existing membership, are **reported and left unlinked**, not migrated. They stay visible and editable as plain payments; staff fix the dates and re-run the backfill. Before release, review the dry-run list on a production copy (MVP 17); if overlaps are numerous, revisit with the real numbers | Merging or shifting overlaps would invent history | Product owner (2026-12-02, MVP 01; was R13) |
| C26 | Measurement units are fixed for everyone: weight, muscle and bone in lb; waist, thigh, leg, arm, bust in inches; body fat and water in %. Resolves O9 | Matches how the gym records today; no per-entry unit mistakes | Product owner (2026-12-02, MVP 02) |
| C27 | Clients have a staff-set status Active / Inactive, separate from the derived membership status. Inactive clients are hidden by default but never deleted | Former clients shouldn't clutter lists; history must be kept | Product owner (2026-12-02, MVP 02) |
| C28 | Client notes are a dated log (one entry per note, with author), not a single overwritten field | Keeps who wrote what and when | Product owner (2026-12-02, MVP 02) |
| C30 | Personal training billing is not built in MVP 04; PT fees keep being recorded as other income under "Personal training". Resolves O2 for now | Billing model not needed for trainer onboarding and assignment | Product owner (2026-12-02, MVP 04) |
| C31 | Trainer compensation is only recorded as an expense ("Trainer pay", R23); no salary, per-session or commission tracking. Resolves O3 | Keep it simple | Product owner (2026-12-02, MVP 04) |
| C32 | Trainers see only the clients assigned to them. Staff with `view clients` still see everyone. Resolves O4 | Client privacy | Product owner (2026-12-02, MVP 04) |
| C33 | A client can have several trainers at the same time. Resolves O5 | Product owner choice | Product owner (2026-12-02, MVP 04) |
| C34 | A training group can have several trainers at the same time | Product owner choice | Product owner (2026-12-02, MVP 05) |
| C35 | Trainers also see current members of the active groups they currently lead (client list, profile, and the group itself) | Trainers need their group rosters | Product owner (2026-12-02, MVP 05) |
| C36 | A client can be in several training groups at the same time | Product owner choice | Product owner (2026-12-02, MVP 05) |
| C37 | Groups have an optional capacity (maximum current members); blank means no limit | Product owner choice | Product owner (2026-12-02, MVP 05) |
| C38 | What an exercise records is a set of tick boxes: reps, weight, duration, distance (at least one) | Covers strength, cardio and timed holds | Product owner (2026-12-02, MVP 06) |
| C39 | Exercises are grouped by a category (type of training) plus an optional primary muscle group | Simple browsing and filtering | Product owner (2026-12-02, MVP 06) |
| C40 | Categories, muscle groups and equipment are editable lists seeded with starter values | Gym can adapt the lists without code changes | Product owner (2026-12-02, MVP 06) |
| C41 | Trainers can view the exercise catalogue; admins manage it. The Trainer role starts with `view exercises` | Trainers need the catalogue for routines | Product owner (2026-12-02, MVP 06) |
| C42 | Workout routines are private to the trainer who created them; admins see all | Product owner choice | Product owner (2026-12-02, MVP 07) |
| C43 | Routine targets are entered per set (one row per set with its own reps / weight / duration / distance) | Allows pyramids and drop sets | Product owner (2026-12-02, MVP 07) |
| C44 | A routine is a simple ordered list of exercises (no sections or supersets) | Keep the builder simple | Product owner (2026-12-02, MVP 07) |
| C45 | The routine builder is built directly from existing Sneat patterns, without an external design phase (roadmap recommendation overridden, see C18) | Faster; a design pass can follow if needed | Product owner (2026-12-02, MVP 07) |
| C46 | A training group gets one shared plan that the whole group follows (no per-member versions). Resolves O6 | Simple; per-member adjustments can come with group logging | Product owner (2026-12-02, MVP 08) |
| C47 | Adding a routine to a plan copies its exercises and set targets (snapshot); later routine edits don't change the plan and plan edits don't change the routine | Plans already given out stay stable | Product owner (2026-12-02, MVP 08) |
| C48 | A plan has a start date, an optional end date and an ordered list of workouts (e.g. Day A, Day B); which days they happen is MVP 09 | Matches common programming without overlapping scheduling | Product owner (2026-12-02, MVP 08) |
| C49 | Training plans are built directly from existing Sneat patterns, without an external design phase (see C18) | Same approach as routines | Product owner (2026-12-02, MVP 08) |
| C29 | One `body_assessments` history holds the 11 current measurements (weight, BMI, body fat %, muscle, bone, water %, waist, thigh, leg, arm, bust), all optional; the client's initial measurements and progress reports are migrated into it | Single numeric history (review D2, D3) | Product owner (2026-12-02, MVP 02) |

## Recommendations and assumptions

| # | Recommendation / assumption | Reasoning | Status |
|---|---|---|---|
| R1 | Currency is JMD, stored as `decimal(10,2)`, calculated in integer cents (`App\Support\Money`). Timezone: see C21 | Single Jamaican gym; no float arithmetic on money | Implemented (MVP 01); timezone resolved by C21 |
| R2 | Model memberships as `membership_plans` + `memberships`, linking new payments to a membership while keeping existing `payment_records` (nullable link, backfill from periods) | Fits current schema without data loss | Implemented (MVP 01) |
| R3 | Membership status is derived from dates (active / expiring / expired) rather than maintained by a cron job | No dependence on cron for correctness | Implemented (MVP 01): `warn_from_date` column + scopes |
| R4 | PDF receipts via `barryvdh/laravel-dompdf` (pure PHP) | Works on shared hosting | Recommendation: confirm when adding the dependency |
| R5 | Email sent synchronously, or via the `database` queue drained by a scheduled `queue:work --stop-when-empty` | No persistent workers | Recommendation for MVP 01/14 |
| R6 | Trainers are `User` records with a Trainer role plus a trainer profile, not a separate auth guard | Reuses existing auth and permissions | Implemented (MVP 04) |
| R7 | Simple single-entry income/expense ledger unless double-entry is confirmed | Smallest thing that meets "income and expense management" | Implemented as R21 (MVP 03) |
| R8 | Audit history via a lightweight package (e.g. `spatie/laravel-activitylog`) or an own `audit_logs` table | Existing audit columns only show last change | Recommendation for MVP 16 |
| R9 | Keep the old measurement columns/tables for one release after migrating to the unified assessment table | Safe rollback | Recommendation for MVP 02 |
| R10 | Existing docs `01`–`03` are historical; `AGENTS.md` and `docs/roadmap.md` / `progress.md` / `decisions.md` are current | 01 still describes Laravel 9 / Livewire 2 | Assumption |
| R11 | Prices can be overridden per sale only with `override membership prices` and a reason; the plan's standard price and the agreed price are both snapshotted. Agreed price must be > 0 (no free memberships). Overpayment is rejected like underpayment | Discounts happen at the counter, but must be accountable; no change-giving or credit tracking yet | Assumption (MVP 01), addresses O16; easy to change in `PurchaseMembership` |
| R12 | Backdating (start before today) needs `backdate memberships`; future start dates are allowed; the payment date can't be in the future | Backdating can hide late payments; booking ahead is normal | Assumption (MVP 01) |
| R14 | New membership permissions are granted to the Admin role only; other roles get them through the Roles screen | Don't widen access silently | Assumption (MVP 01) |
| R15 | Cancellation applies only to upcoming or active memberships, needs a reason, keeps the payment and makes no refund. Expiry warning threshold defaults: day 0, week 2, month 7 days (per plan, editable); legacy memberships use `gym.legacy_expiry_warning_days` (7) | Refunds are deferred (O11); thresholds proportional to plan length | Assumption (MVP 01) |
| R16 | Assessments reuse the existing `view/add/edit/delete progress reports` permissions (UI says "assessments") | Roles keep their current access with no reassignment on release | Assumption (MVP 02) |
| R17 | Assessment sanity ranges: weight 40–700 lb, BMI 8–90, body fat and water 1–80 %, muscle 0–400 lb, bone 0–40 lb, circumferences 3–100 in; values ≥ 0 with at most 2 decimals; assessment date not in the future | Catches typos (e.g. 1800 for 180) without blocking real values | Assumption (MVP 02); limits in `App\Support\Assessments\Metrics` |
| R18 | Memberships cannot be purchased or renewed for an Inactive client; reactivate first. Deactivating doesn't change existing memberships | Avoid selling to a client marked as gone by mistake | Assumption (MVP 02) |
| R19 | Notes permissions: `view client notes`, `add client notes`, `manage client notes`; authors can edit or delete their own notes; `manage` covers everyone's. Admin only by default | Notes may hold sensitive health information | Assumption (MVP 02) |
| R20 | Legacy measurement conversion accepts plain numbers optionally followed by the expected unit; blank-like values (`''`, `-`, `n/a`, `none`, `0`) become empty; anything else (incl. kg/cm values, comma decimals) is left empty, stored verbatim in `legacy_unparsed` and reported | Never guess a value; keep the original for review | Assumption (MVP 02) |

| R21 | Finance is single-entry: each `finance_transactions` row is income or expense with one category; no accounts, journals or reconciliation. Membership payments stay in `payment_records` and are added to income in the summary. Addresses O1 | Meets "income and expense management" with the least complexity; double-entry can be layered on later | Assumption (MVP 03), awaiting product owner confirmation |
| R22 | No product sales or inventory in MVP 03; product sales are recorded as other income under "Product sales". Addresses O8 | No stock requirement captured; keeps scope small | Assumption (MVP 03), awaiting product owner confirmation |
| R23 | Staff and trainer pay are recorded as expenses ("Staff wages", "Trainer pay"); no payroll, per-session or commission calculation. Addresses the MVP 03 part of O3 | Pay arrangements are unknown (O3 stays open for MVP 04) | Assumption (MVP 03) |
| R24 | Finance permissions: `view finance summary`; `view/add/edit/delete income`; `view/add/edit/delete expenses`; `manage finance categories`. Admin only by default (as R14) | Income and expenses may be handled by different staff; the summary shows gym-wide figures | Assumption (MVP 03) |
| R25 | Finance entries: amount > 0 (JMD, 2 decimals), date not in the future and not before 2000-01-01, category of the same type and active (an edited entry may keep a category deactivated later). Entries can be edited and soft-deleted with permission; audit columns record who. Categories: seeded starter list (in the migration), names unique per type, type locked once used, deactivated never deleted | Simple corrections without losing who changed what | Assumption (MVP 03); rules in `FinanceTransactionForm`, `FinanceCategoryForm` |
| R26 | Onboarding picks an existing active staff account (created on the Users page) and adds a trainer profile (phone, specialties, bio, start date); the user gets the `Trainer` role. The seeder creates the `Trainer` role with `view assigned clients` only when the role is first created, so later Roles-page changes are kept | Reuses the existing account and password flow; no duplicate user form | Assumption (MVP 04) |
| R27 | Trainer permissions: `view trainers`, `manage trainers` (onboard, edit, deactivate), `assign trainers` (assign and end), `view assigned clients` (C32). Admin only by default, apart from the Trainer role's starting permission | Separate who manages trainers from who assigns clients | Assumption (MVP 04) |
| R28 | Assignments need an Active client, an active trainer profile and an active login; one current assignment per client and trainer; start date not in the future and not before 2000-01-01; ending records date (start ≤ end ≤ today), optional reason and who. Never deleted. Deactivating a trainer ends their current assignments today ("Trainer deactivated"); reactivating does not restore them. Marking a client inactive does not end assignments | Keeps history; avoids inactive trainers still seeing clients | Assumption (MVP 04); rules in `AssignTrainer`, `DeactivateTrainer`, `Client\Trainers` |
| R29 | Group permissions: `view training groups`, `manage training groups` (create, edit, deactivate, members, trainers). Trainers with only `view assigned clients` see the active groups they lead, read only. Admin only by default | Few staff manage groups; trainers need read access to their rosters | Assumption (MVP 05) |
| R30 | Group rules: unique names; members need an Active client and an active group, trainers an assignable trainer and an active group; no duplicate current member or trainer; join/start dates not in the future or before 2000-01-01; leaving/ending date between start and today, optional reason, who; never deleted. Capacity can't be set below current members. Deactivating a group keeps members and trainers but blocks additions and trainer visibility until reactivated. Deactivating a trainer also ends their group assignments | Keeps history; reversible deactivation | Assumption (MVP 05); rules in `AddGroupMember`, `AssignGroupTrainer`, `TrainingGroupForm`, `TrainingGroup\Show` |
| R31 | Exercise permissions: `view exercises`, `manage exercises` (exercises and the three lists). Trainer role gets `view exercises` only when the role is first created (as R26); existing Trainer roles need it granted on the Roles page | Matches C41 with two permissions | Assumption (MVP 06) |
| R32 | Exercise rules: unique names; one optional equipment entry per exercise; list names unique per list; a list entry's type can't change; entries and exercises deactivated, never deleted; new choices only from active entries, but an existing exercise keeps an entry deactivated later. Starter lists inserted by the migration | Simple, history-preserving; several equipment items deferred | Assumption (MVP 06); rules in `ExerciseForm`, `Exercise\Lists` |
| R33 | Routine permissions: `manage routines` (create and edit own routines), `manage all routines` (see and edit everyone's). Trainer role starts with `manage routines` (only when the role is first created, as R26). A routine's owner is the user who created it and can't be changed yet | Implements C42 with two permissions | Assumption (MVP 07) |
| R34 | Routine units and ranges: weight in lb (C26), duration typed as seconds, `m:ss` or `h:mm:ss` and stored in seconds (`App\Support\Duration`), distance in whole metres, rest in seconds. Reps 1–1000, weight 0–2000 lb, duration 1 s–6 h, distance 1–100,000 m, rest 0–3600 s; all targets optional | Metres and seconds cover track, rowing and timed work; reusable for workout logging | Assumption (MVP 07) |
| R35 | Routine rules: names unique per owner; 1–20 sets per exercise, at most 50 exercises; the same exercise may appear twice; only active catalogue exercises can be added, existing rows keep a later-deactivated exercise; targets for measures the exercise doesn't track are cleared; inactive routines are read only; removed exercises soft-delete and the rest are renumbered; set rows are replaced on save; routines are deactivated, never deleted | Simple, history-preserving | Assumption (MVP 07); rules in `RoutineExerciseForm`, `SaveRoutineExercise`, `RoutineOrder` |
| R36 | Plan permissions: `view training plans`, `manage training plans` (create, edit, delete, workouts). A plan is only visible to users who can see its client (`ClientPolicy::view`) or group (`TrainingGroupPolicy::view`), so trainers reach plans of their assigned clients, members of groups they lead, and those groups. Trainer role starts with both (only when the role is first created). Routines offered for copying are the user's own active ones (all with `manage all routines`) | Reuses the existing client / group visibility rules | Assumption (MVP 08) |
| R37 | Plan status comes from the dates and `BusinessDate::today()`: Upcoming before the start, Current until the end date (or with none), Finished after it. Plans for the same client or group may overlap. Start not before 2000-01-01 and may be in the future; end not before start. Plans are ended by setting an end date | Simple; no extra status column to keep in sync | Assumption (MVP 08) |
| R38 | Plan rules: new plans need an Active client or an active group; up to 14 workouts per plan, routine limits (R35) per workout; workouts and exercises always loaded through the plan; removed workouts / exercises soft-delete and the rest are renumbered; deleting a plan (for mistakes) soft-deletes it; client profiles list current and upcoming plans of the groups the client is currently in | Keeps history; delete only for mistakes | Assumption (MVP 08); rules in `Plans`, `PlanWorkouts`, `PlanExercises` |

## Open decisions

| # | Question | Needed by |
|---|---|---|
| O7 | Trainer availability and scheduling rules (working hours, conflicts, capacity) | MVP 09 |
| O10 | Client progress report delivery: on-screen only, PDF, email? | MVP 12 / 14 |
| O11 | Refund policy for memberships (cancellation without refund is implemented, R15). Not built in MVP 03; membership payments stay immutable | Before MVP 13 (affects revenue figures) |
| O14 | SMS and WhatsApp provider selection (and budget) | MVP 14 |

Resolved in MVP 01: O12 → C23, O13 → C20, O15 → C24 (no overlaps; early renewal starts after the
current period), O16 → R11 (assumption). O2 did not affect MVP 01: plans are generic, no personal
training billing. Resolved in MVP 02: O9 → C26. Addressed in MVP 03 by documented defaults,
awaiting product owner confirmation: O1 → R21 (single-entry), O8 → R22 (no inventory); O3 partly
(R23, pay as an expense). Resolved in MVP 04: O2 → C30 (billing deferred), O3 → C31, O4 → C32,
O5 → C33. MVP 05 group rules decided by the product owner as C34–C37; O6 (shared or individual
group prescriptions) stays open for MVP 08. MVP 06 catalogue rules decided by the product owner as
C38–C41; MVP 07 routine rules as C42–C45. Resolved in MVP 08: O6 → C46 (one shared group plan);
plan rules C47–C49.
