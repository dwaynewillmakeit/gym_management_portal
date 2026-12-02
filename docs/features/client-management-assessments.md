# Feature: Client management and assessments (MVP 02)

**Status:** Complete (2026-12-02). Backfill not yet run on production data (MVP 17 rehearsal).

## User outcome
Staff keep cleaner client records: email is optional, clients who leave are marked Inactive
instead of cluttering lists, and staff keep a dated notes log per client. Body measurements
(the initial ones on the client record and the progress reports) become one numeric assessment
history, and existing values are migrated without losing anything.

## Scope
- Client email optional (still unique when given).
- Manual client status Active / Inactive, with who/when and an optional reason. Inactive clients
  are hidden from the client list and membership client search by default; nothing is deleted.
- Dated client notes log (author, date), newest first on the profile.
- `body_assessments`: one history holding all 11 current measurements, all optional, numeric.
- Client form: initial measurements become optional numbers and create the client's initial
  assessment; editing measurements happens in the assessment history.
- Profile: Assessments section (initial vs latest summary, history table, add/edit/delete modals)
  replaces the Progress Report section; Notes section; status badge and Deactivate/Reactivate.
- Legacy backfill command copying client initial measurements and progress reports into
  `body_assessments`, with a dry-run report of values that cannot be converted.

## Deferred
- Progress charts and reports (MVP 12). Height, hips, BMI calculation (not requested).
- Dropping the old measurement columns and `progress_reports` table (a release after go-live, R9).
- First/last name split, `target_areas` JSON, body type value clean-up (`ecotomorph`).
- Client photos, documents, medical questionnaires. Frozen status / membership pausing.

## Dependencies
- MVP 00, MVP 01 (membership purchase must respect client status).
- Decisions C26–C29, R9, R16–R20 in [../decisions.md](../decisions.md). No new packages.

## Business rules
- **Units (C26):** weight, muscle and bone in lb; waist, thigh, leg, arm, bust in inches; body fat
  and water in %; BMI unitless. Defined once in `App\Support\Assessments\Metrics`.
- **Assessment:** date (not in the future) plus at least one measurement; each value numeric,
  ≥ 0, max 2 decimals, within a sanity range (R17). Optional notes. Soft-deleted with `deleted_by`.
- **Initial assessment:** at most one per client (`is_initial`). Created from the client form on
  "Add client" when any measurement is entered, dated the client's start date. Can be edited in
  the history like any other assessment.
- **Client status (C27):** Active or Inactive, set by staff with `edit clients`. Deactivating
  records `status_changed_at`, `status_changed_by` and an optional reason. Inactive clients can't
  be sold or renewed a membership until reactivated (R18); existing memberships are not changed.
- **Email:** nullable; unique when present.
- **Notes (C28):** each note has body (max 2000 characters), author and timestamps; soft-deleted.
  Permissions `view client notes`, `add client notes`; authors may edit/delete their own notes,
  `manage client notes` allows editing/deleting anyone's (R19).
- **Permissions (R16):** assessments reuse the existing `view/add/edit/delete progress reports`
  permissions so roles keep their current access; the UI calls them assessments.
- **Legacy migration (C29):** `php artisan assessments:backfill-legacy` (dry run unless
  `--execute`). One initial assessment per client with any measurement (dated `start_date`), one
  assessment per non-deleted progress report. A value converts if it is a plain number, optionally
  followed by its expected unit (`lb`, `lbs`, `in`, `"`, `%` …). Blank-like values (`''`, `-`,
  `n/a`, `0`) become empty. Anything else, or a number outside the sanity range, is left empty,
  kept verbatim in the assessment's `legacy_unparsed` JSON and listed in the report. Idempotent
  (unique `legacy_source` + `legacy_id`). Old columns and table are kept untouched (R9).

## UI approach
- Direct implementation on Sneat Bootstrap 5. References: `Client\Payment` / `ProgressReport\Show`
  (child table + modals on the profile), `Membership\Show` (cancel modal with reason),
  `Client\All` (list filters). Badges via an enum `badgeClass()` as in MVP 01.

## Acceptance criteria
- [x] Client can be saved without email; duplicate emails still rejected.
- [x] Staff with `edit clients` can deactivate/reactivate; others get 403; who/when recorded.
- [x] Inactive clients hidden from client list by default (filter shows them) and from membership
      client search; purchase/renew for an inactive client is rejected server-side.
- [x] Assessments: add/edit/delete with numeric validation, permission checks and client scoping.
- [x] Profile shows initial and latest assessment and the full history.
- [x] New clients' initial measurements land in `body_assessments`; legacy columns not written.
- [x] Backfill: dry run changes nothing; execute copies every convertible value; unconvertible
      values reported and preserved; re-run creates nothing; old data untouched.
- [x] Notes: add, list newest first, edit/delete own or with `manage client notes`; 403 otherwise.
- [x] Existing functionality works; Sneat template preserved; full suite green.

Files: migrations `2026_12_02_000004..6`; `Enums\ClientStatus`; models `BodyAssessment`,
`ClientNote` (+ `Client` changes); policies `BodyAssessmentPolicy`, `ClientNotePolicy`;
`Support\Assessments\{Metrics, LegacyValueParser, LegacyAssessmentBackfill}`;
command `BackfillLegacyAssessments`; `Livewire\Forms\AssessmentForm`; components
`Client\{Assessments, Notes}`, changes to `Client\{Show, All, Create}`, `Membership\Purchase`,
`PurchaseMembership`. Removed (replaced): `ProgressReport\Show`, `ProgressReportForm`, its view
and test. The `ProgressReport` model and table stay as the backfill source (R9).

## Implementation increments
1. Client record: migration (email nullable, status columns, legacy measurement columns nullable),
   model, form, status change, client list filter, membership guard.
2. Assessments: migration, model, policy, `Metrics`, form, profile component; client form initial
   assessment.
3. Legacy assessment backfill command + tests on realistic messy rows.
4. Client notes: migration, model, policy, permissions, profile component.
5. Verification and documentation.

## Verification
| Check | Result | Scope or limitation |
|---|---|---|
| `php artisan test` | 200 passed (882 assertions) | In-memory SQLite. New: `tests/Feature/Clients/*` (client record, assessments, notes, backfill), `AssessmentAuthorizationTest`, `LegacyValueParserTest` (25 cases) |
| Backfill on scratch DB with messy rows | Dry run listed 3 unconvertible values (`50,5`, `85kg`, `1800`); execute created 15 assessments with source checksum unchanged; re-run created 0 | Not run on production data |
| Manual UI check (built-in browser, scratch DB) | Add Client form (optional email, 11 optional measurements with units); profile Assessments (initial/latest, history, legacy warning icon), add assessment; notes add/list; deactivate with reason, membership buttons hidden, reactivate button; client list Active/Inactive filter; 375 px profile without page overflow | Found and fixed: Renew/Purchase button still shown in the Payments section for inactive clients. Tablet width and non-Chromium browsers not checked |
| MySQL migration (`->change()` on `clients`) | Not verified on MySQL | Laravel 12 native column change; verify on staging in MVP 17 |

## Known limitations
- Values in kg/cm, comma decimals and out-of-range numbers in legacy data are not converted; they
  are reported, kept in `legacy_unparsed` and flagged on the profile for manual correction.
- Dashboard "total clients" still counts inactive clients (MVP 15).
- Inactive clients still appear in the membership listing/overview counts if they hold memberships.
