# UI Guidelines

How the existing UI is actually built, as inspected on 2026-12-02. Use it as the reference for new
screens. It documents current conventions; it is **not** a new design system. Inconsistencies are
listed under [Observations](#observations) and are not to be "fixed" unless an approved feature
requires it.

## Template

- **Sneat Bootstrap 5 HTML Laravel Admin Template (Free)**, vertical-menu variant
  (`data-template="vertical-menu-laravel-template-free"`). The exact Sneat release is not recorded;
  `package.json` names the template package `sneat-bootstrap-html-laravel-admin-template-free` 1.0.0.
- Bootstrap ~5.1.3, jQuery ~3.5.1, Popper, perfect-scrollbar, ApexCharts (`apexcharts-clevision`),
  Boxicons ~2.0.9, Highlight.js and Masonry (installed, unused by app screens).
- Theme: `light-style`, `theme-default`. Font **Public Sans** (Google Fonts). Colours from Sneat
  defaults (`resources/assets/js/config.js`, `vendor/scss/_bootstrap-extended/_variables.scss`):
  primary `#696cff`, secondary `#8592a3`, success `#71dd37`, info `#03c3ec`, warning `#ffab00`,
  danger `#ff3e1d`, dark `#233446`. Do not change them.
- Sneat source is in `resources/assets/` (SCSS, JS, vendor libs); do not edit it for app features.

## Application shell

| Piece | File |
|---|---|
| HTML document, styles, scripts, `@livewireStyles` / `@livewireScripts` | `resources/views/layouts/commonMaster.blade.php` |
| Shell for Livewire pages (menu + navbar + content + footer + `success` flash) | `resources/views/layouts/app.blade.php` |
| Same shell without the flash alert (used by the dashboard view) | `resources/views/layouts/contentNavbarLayout.blade.php` |
| Login and other bare pages | `resources/views/layouts/blankLayout.blade.php` |
| Sidebar | `layouts/sections/menu/verticalMenu.blade.php` (+ `submenu.blade.php`), data in `resources/menu/verticalMenu.json` |
| Header (menu toggle, breadcrumb, user name / role / initials avatar, logout; C89) | `layouts/sections/navbar/navbar.blade.php`, crumbs from `App\Support\Navigation\Breadcrumbs` |
| Footer | `layouts/sections/footer/footer.blade.php` |
| CSS / JS includes | `layouts/sections/styles.blade.php`, `scripts.blade.php`, `scriptsIncludes.blade.php` |

Content sits in `div.container-xxl.flex-grow-1.container-p-y`. Layouts expose
`@section('vendor-style')`, `page-style`, `vendor-script`, `page-script` for per-page assets.

## Page composition

- New pages: full-page Livewire component, `render()` returns
  `view('livewire.<area>.<name>')->extends('layouts.app')`; route in `routes/web.php` with
  `auth` + `can:` middleware.
- The view has a single root `<div>`. Content is grouped in Sneat **cards**: `div.card` with
  `h5.card-header` (list pages) or `div.card-body` with `h5.card-title`.
- Detail pages use a grid: `row` → `col-md-4` summary card + `col` detail card, then nested child
  components (`@livewire('client.payment', ['client' => $client])`), each in its own card.
- **Header + tabs** (client profile, C92): a header card (`avatar avatar-xl` with
  `avatar-initial rounded-circle bg-label-primary` initials, name, badges, meta line with Boxicons,
  action buttons right), then `nav-align-top` → `ul.nav.nav-pills.flex-nowrap.overflow-auto`
  (scrolls sideways on phones). Tabs are switched client-side with Alpine (`x-data`, `x-show`,
  first paint `style="display: none"` on hidden panes) so nested components and their Bootstrap
  modals keep working; the open tab is kept in `sessionStorage` per record. Leave out a tab
  whose sections the user can't see. An Overview tab summarises the other tabs with small cards
  whose buttons switch tab.
- **Stepper form** (Add / Edit Client, C91): step buttons in the card header (`avatar-initial`
  number, title, subtitle hidden on phones; active `border-primary bg-label-primary`, step with
  errors `bg-danger`), one step's fields in the body, card footer with Back, "Step x of y" and
  Next / Save. The component validates the step on Next (form object `validateStep()`), Save
  validates everything and opens the first step with an error.
- **Builder / logger pages** (Log Workout, Training Plan, C93 / C96): `col-lg-4` summary or
  details card (header with title + muted subtitle, `dl` body, actions in `card-footer`) and
  `col-lg-8` content. Repeated item cards have a numbered `avatar-initial` or "1." title, a muted
  summary line, the main actions as small buttons and the rest in a "⋮" `dropdown`
  (`bx-dots-vertical-rounded`); long item lists collapse (first open, chevron toggle). Tables that
  get cramped on phones get a `list-group` twin in `d-md-none`.
- **List with phone cards** (Clients list, C90): card header with title, subtitle and primary
  button; a filter row (`input-group-merge` search + selects); the table in `d-none d-md-block`
  and a `list-group` of cards in `d-md-none` with the same data and actions; at most one context
  action per row next to View (`btn-outline-*`; Sneat free has no `btn-label-*`).
- **Back-arrow header card** (detail pages, C103 / C105): a card whose body starts with
  `a.btn.btn-icon.btn-sm.btn-outline-secondary` (`bx-arrow-back`, `title` + `aria-label` naming
  the target) leading to the parent page, then an `h4` title with status badges and a muted meta
  line; page actions sit right. Add `d-print-none` to the arrow on printable pages.
- Several short lists on one page (Exercise Lists, C105): side by side from xl; below that Alpine
  pills in the header card switch between them (`wire:ignore.self` on pills and columns).
- Primary page action sits top-right of the card: `div.text-end` with `btn btn-secondary`
  ("Record Payment", "Add User").

## Forms

- Livewire Form object bound with `wire:model="form.<field>"`. Full-page forms use
  `wire:model.blur` (live validation on blur); modal forms use deferred `wire:model`.
- Markup: `div.mb-3` → `label.form-label` + `input.form-control` / `select.form-select` /
  `div.form-check` (+ `form-check-inline`) for radios and checkboxes. Grid with `row` / `col`
  (`col-md-6` in modals).
- Durations: two `type="number" inputmode="numeric"` boxes (minutes : seconds) in an
  `input-group-sm`, via `livewire/partials/duration-input` (C107); a target shows as the
  placeholders. Never a free-text "m:ss" box.
- Submit with `<form wire:submit="save">` or a `btn btn-primary` calling the action.
- On success: `session()->flash('success', '...')` and `redirect()->route(...)`. The flash renders as
  a dismissible `alert alert-success` at the top of `layouts/app`.

## Validation and error states

- Server-side validation in the Form object's `rules()` / `messages()`.
- Errors shown under the field: `@error('form.x') <span class="text-danger">{{ $message }}</span> @enderror`
  (most screens). Use this form for new screens.
- Authorization failures return Laravel's 403 page. Inside a page, missing view permission shows an
  inline muted heading, e.g. `h5.text-center.text-secondary` "You don't have permission to ...".
- Login errors use `alert alert-danger`.

## Tables and pagination

- `div.table-responsive.text-nowrap` → `table.table` (list pages add `table-hover table-sm`),
  `tbody.table-border-bottom-0` on some.
- Row actions: icon buttons `btn btn-icon btn-primary` + `span.tf-icons.bx.bx-*`, or small text
  buttons `btn btn-sm btn-warning` (edit) / `btn-primary` / `btn-danger` (delete), each wrapped in
  `@can`.
- Search: `div.input-group` with `input.form-control` bound `wire:model.live.debounce.500ms`.
- Pagination: `WithPagination`, `$paginationTheme = 'bootstrap'`, named page parameter
  (`paginate(10, ['*'], 'paymentRecordPage')`), `{{ $items->links() }}` below the table.

## Empty states

- Child tables use `@forelse` with a full-width row: `td.text-center.h3` "No record found".
- List pages (clients, users) have no empty state yet. For new tables use the `@forelse` row.

## Modals and confirmation

- Bootstrap modal markup in the same view: `div.modal.fade` with `wire:ignore.self`,
  `modal-dialog modal-dialog-centered`, `modal-header` / `modal-body` / `modal-footer`.
- Opened by a button with `data-bs-toggle="modal" data-bs-target="#id"` **and**
  `wire:click="openXModal(id)"`, which authorizes and loads the record into the Form object.
- Footer: `btn btn-outline-secondary` Close/Cancel (`data-bs-dismiss`) + `btn btn-primary` Save.
- Saving redirects to the page (closes the modal and shows the flash).
- Delete confirmation: separate modal with a short question and `btn btn-danger` Delete
  (reference: `livewire/progress-report/show.blade.php`).

## Status indicators

- Account status: coloured text `span.text-success` "Active" / `span.text-danger` "Disabled".
- Labels: Sneat `badge bg-label-secondary` (Admin role note on Roles page).
- Status values use Sneat `badge bg-label-*`. Membership convention (MVP 01, defined once in
  `App\Enums\MembershipStatus` / `ClientMembershipStatus::badgeClass()`): Active `success`,
  Expiring soon `warning`, Upcoming `info`, Expired `danger`, Cancelled / No membership `secondary`.
  Reuse the enum method rather than repeating class names in views. Client status
  (`App\Enums\ClientStatus`): Active `primary`, Inactive `dark`; only Inactive is badged in lists.
  Finance type (`App\Enums\FinanceType`): Income `success`, Expense `danger`; income totals in
  `text-success`, expense totals in `text-danger`, a negative net in `text-danger` with a `−` sign.
- Measurements are shown with `Metrics::format()` (`180.5 lb`, `24%`, `32 in`); empty values as `—`.
- Dates are shown as `M d, Y` (e.g. Dec 02, 2026) and amounts with `Money::format()` (`$7,500.00`)
  on membership screens; use the same on new screens.

## Alerts and notifications

- Flash `success` and `error` alerts in `layouts/app` (`alert-success` / `alert-danger`,
  dismissible); use `error` for an action that ran but failed (e.g. an email the mail server
  refused, MVP 14). No toasts are wired up (Sneat `ui-toasts.js` is compiled but unused).

## Loading states

- Submit buttons that create records use `wire:loading.attr="disabled"` plus a
  `spinner-border spinner-border-sm` shown with `wire:loading` (reference: purchase and cancel
  buttons in `membership/purchase.blade.php`, `membership/show.blade.php`). Use the same for slow
  actions (PDF, email, reports).

## Dashboard

- Stitch part 3 (C98, R61): greeting `h4` with date and today's session count; quick actions show
  the first three permitted as buttons (first `btn-primary`, others `btn-outline-secondary`; two on
  phones) and the rest in a "More" `dropdown`. Membership figures are tinted tiles
  (`bg-label-success|warning|danger`), money figures sit in a `bg-lighter` strip; phones hide the
  chart and use `Money::formatCompactCents()`. Only the next session's Log button is solid.
- MVP 15 (C76–C79): greeting card (`h5.card-title.text-primary`, business date) with quick-action
  buttons (first `btn-primary`, the rest `btn-outline-primary`, Boxicon + label), then a
  `row` of `col-lg-6` cards, each built only when the user has its permission: card header with
  title and an outline "go to page" button, compact centred figures (`h3` + `small` caption),
  and short `list-unstyled` lists with `border-bottom` rows. Empty state: centred muted text with
  a Boxicon when no card applies.
- Session rows: `livewire/dashboard/session-rows` (time, target link, status badge, trainer /
  workout line, one log button). Money chart via `livewire/progress/partials/chart`;
  `welcome.blade.php` loads ApexCharts in its vendor sections (the Sneat demo script is no longer
  loaded).

## Charts

ApexCharts is the installed chart library (`assets/vendor/libs/apex-charts`). In full-page
Livewire components (MVP 12) include `livewire/progress/partials/assets` (loads ApexCharts with
`@assets`, plus the print layout) and render each chart with `livewire/progress/partials/chart`:
build the ApexCharts options in PHP, pass a `key` that changes with the data, and the
`wire:ignore` + Alpine `x-init` element is replaced and redrawn when filters change. Colours:
primary `#696cff`, info `#03c3ec`, then danger `#ff3e1d` and success `#71dd37` for further
series; font Public Sans. Column charts for period reports come from
`Reports\Concerns\WithReportPeriod::barChart()` (MVP 13). Blade pages (the dashboard) load it through
`@section('vendor-style')` / `@section('vendor-script')`.

## Print

Report pages hide the menu, navbar, footer, flash alerts and anything with `d-print-none` when
printed (rules in `livewire/progress/partials/assets`), with a "Print" button calling
`window.print()`. Filters and action buttons get `d-print-none`; show the chosen filter values as
text in the header so the printout says what it covers.

## CSV downloads

Report pages offer a "CSV" button (`bx-download`, `btn-outline-primary`, next to Print) that calls
a Livewire action returning `Support\Reports\Csv::download()` (UTF-8 with BOM for Excel, amounts as
plain decimals, formula-like text escaped). File name: `<report>-report-<from>-to-<to>.csv`.

## PDFs and messages

- PDF downloads are plain links (`btn-outline-secondary`, `bx-receipt` / `bxs-file-pdf`) to a
  controller route, never Livewire actions. PDF views (`resources/views/documents/`) extend
  `documents/layout` (gym name in primary `#696cff`, DejaVu Sans, simple bordered tables); no
  charts or images (dompdf runs no JavaScript).
- Contacting a client always goes through `@livewire('communication.compose', [...])`: a button
  plus a `modal-lg` with subject, message, attachment note, "WhatsApp" (`btn-outline-success`,
  `bxl-whatsapp`, only for messages / reminders with a usable phone) and "Send email". Give each
  instance a `key()` that includes whatever changes its content (e.g. the progress period).

## Icons

Boxicons only: `bx bx-<name>` (menu icons `menu-icon tf-icons bx bx-*`, buttons `tf-icons bx bx-*`).

## JavaScript and Livewire

- Load order: `helpers.js`, `config.js` in `<head>`; jQuery, Popper, Bootstrap, perfect-scrollbar,
  `menu.js`, page vendor scripts, `main.js` (menu init), page scripts at the end of `<body>`, then
  `@livewireScripts`.
- Livewire 3 manages Alpine (bundled; no separate script). Alpine is used for purely client-side
  UI state: profile tabs, collapsible workout cards, "Show more" lists, the schedule popup and
  phone day strip, the searchable select. Server data and permissions still come from the
  component. No `wire:navigate` (full page loads keep Sneat's menu JS working).
- **An element whose visibility or classes Alpine changes (`x-show`, `:class`) gets
  `wire:ignore.self`** (or `wire:ignore` for Alpine-owned text such as `x-text`). Otherwise a
  Livewire re-render puts the server's `style="display: none"` / classes back and the state Alpine
  set is lost. Keep a first-paint `style="display: none"` on panes that start hidden.
- Popups filled on the client (schedule session popup): put the data on the trigger as
  `data-*="{{ json_encode(...) }}"` and read it on click (`JSON.parse($el.dataset.x)`), so it is
  always the latest render; the modal itself is `wire:ignore`.
- Bootstrap components are driven by `data-bs-*` attributes; DOM that Bootstrap controls (modals)
  needs `wire:ignore.self`. Use `wire:key` in loops.
- Avoid jQuery plugins that rewrite DOM Livewire owns, or isolate them with `wire:ignore`.

## Responsive behaviour

- Sneat `layout-menu-fixed`: sidebar is fixed on ≥1200px (`xl`); below that it collapses and opens
  from the navbar toggle (`bx-menu`) with an overlay and swipe target.
- Tables scroll horizontally in `table-responsive`. Use breakpoint columns (`col-md-*`) for form
  grids so fields stack on phones.
- Money on phones: where full amounts don't fit, show `Money::formatCompactCents()` ($25.7k) and
  keep the full amount on wider screens or on the detail page. Summary tables with several money
  columns become a `list-group` on phones (e.g. Financial Summary "Last 6 months").
- Section pills (Financial Summary, C99): `ul.nav.nav-pills.flex-nowrap.overflow-auto` at the
  bottom of the page header card, the current page `active`, each link only when the user may open
  that page; they scroll sideways on phones. Finance pages include
  `livewire/finance/partials/section-pills` (`active` = summary | income | expenses | categories);
  the membership pages include `livewire/membership/partials/section-pills` (`active` = overview |
  all | plans, C100, C103); admin pages include
  `livewire/admin/partials/section-pills` (`active` = settings | audit | users | roles, C102); trainer pages include
  `livewire/trainer/partials/section-pills` (`active` = dashboard | clients | schedule, C108; shown
  only to staff limited to their own clients). Shorten pill labels on
  phones when they don't fit ("All", "Plans").
- Status filter as pills with counts (Training Groups, C100): `nav-pills` buttons calling
  `$set('statusFilter', ...)`, each with a `badge rounded-pill` count; `px-2 px-sm-3` so three fit
  on a phone.
- Filters on phones (Expenses, C100): a full-width outline "Filters" button (`d-md-none`) showing
  the current range toggles a Bootstrap `collapse d-md-flex` filter row; the row needs
  `wire:ignore.self` so it stays open while Livewire re-renders. The Schedule (C108) uses a small
  button with the number of active filters: "Filters (1)".
- Password fields with show / hide (Change Password, C108): Alpine `show` per field, `input` with
  `wire:ignore.self` and `:type`, toggle button as `input-group-text` with `wire:ignore`.
- Don't put an inline `@php(...)` above a `@php ... @endphp` block in the same view: Blade treats
  everything between them as PHP.
- Figure cards (reports, C101): `reports/partials/kpi` — uppercase muted label, `avatar-sm`
  icon in `bg-label-*` (hidden on phones), `h4` value, muted hint; optional short phone value.
  Report pages start with `reports/partials/header` (pills only when two or more reports are
  allowed).
- Breakdown lists: name with share %, amount right, 6 px `progress` bar underneath (Financial
  Report categories, plans and payment methods; Membership Overview plans).
- Capacity: count / capacity with a 6 px `progress` bar (warning colour when full), partial
  `training-group/partials/capacity`.

## Assets

- Source in `resources/assets`, compiled by Laravel Mix (`webpack.mix.js`) into `public/assets/{js,css,vendor}`
  (git-ignored) and loaded with `asset(mix('...'))`. Static images in `public/assets/img` (tracked).
- Build locally: `npm run dev` / `npm run prod`; upload build output to the server (no Node there).
- Per-page JS/CSS: put source in `resources/assets/js` (picked up by the `js/**/*.js` glob) and
  include it via `@section('page-script')`.

## Navigation rules

- Add entries to `resources/menu/verticalMenu.json` only for approved features: top-level item or a
  `submenu` group, Boxicons `icon`, `url`, and a `slug` matching the route-name prefix so the active
  state works.
- Every menu target must also be protected by `can:` middleware. Add a `"permission": "<name>"` key
  to the menu item so it is hidden from users without it (a group with no visible child is hidden).
  The key may also be a list, meaning "any of" (e.g. Training Groups: `["view training groups",
  "view assigned clients"]`).
  Items without the key are always shown; the older entries get keys in MVP 15.
- The navbar breadcrumb (C89, R59) is built from the same menu file (group / item by route name).
  Detail pages not in the menu get their crumbs from the route map in
  `App\Support\Navigation\Breadcrumbs::for()`; add an entry there for a new detail route.

## New reusable components

- Prefer copying the existing pattern from a reference screen. Extract a Blade component
  (`resources/views/components/`) only when the same markup is needed on three or more screens,
  using Sneat classes inside it. No new CSS framework or component library.
- `<x-searchable-select>` (C95): a `form-select`-styled button with a filter box and a Bootstrap
  `dropdown-menu` list, Alpine only. Use it for dropdowns with many entries (exercises, routines,
  templates). Props: `model` (Livewire property, entangled; `live` to send each pick), `options`
  (`[value => label]`, or `[group => [value => label]]` with `grouped`), `placeholder`, `id`,
  `invalid`, `size`. Fires a `picked` DOM event. Keyboard: ↓ opens, type to filter, ↑/↓, Enter,
  Esc (does not close a surrounding modal). Short lists (statuses, trainers, periods) stay native
  `<select>`.

## Reference screens

| Pattern | Reference |
|---|---|
| List + search + pagination + add/edit modal | `Livewire/User/All.php`, `views/livewire/user/all.blade.php` |
| Simple list + modals + permission checkboxes | `Livewire/Role/All.php`, `views/livewire/role/all.blade.php` |
| Full-page create/edit form | `Livewire/Client/Create.php`, `views/livewire/client/create.blade.php` |
| Detail page with nested child tables | `Livewire/Client/Show.php`, `views/livewire/client/show.blade.php` |
| Child table + add/edit modal + record scoping | `Livewire/Client/Payment.php`, `views/livewire/client/payment.blade.php` |
| Delete confirmation modal | `views/livewire/client/assessments.blade.php` |
| Statistic tiles | `views/livewire/membership/overview.blade.php` (full tiles), `views/livewire/dashboard.blade.php` (compact figures inside a card) |
| Permission-gated summary cards + quick actions | `Livewire/Dashboard.php`, `views/livewire/dashboard.blade.php` |
| Filterable list with URL-bound filters | `Livewire/Membership/All.php` (`#[Url]` properties, clear filters, empty state) |
| Transaction form with live summary card | `Livewire/Membership/Purchase.php`, `views/livewire/membership/purchase.blade.php` |
| Detail page with cancel modal (reason required) | `Livewire/Membership/Show.php`, `views/livewire/membership/show.blade.php` |
| Child table + add/edit/delete modals on the profile (current) | `Livewire/Client/Assessments.php`, `views/livewire/client/assessments.blade.php` |
| Dated log with inline edit (author/manager rules) | `Livewire/Client/Notes.php`, `views/livewire/client/notes.blade.php` |
| Record status with reason modal + reactivate | `Livewire/Client/Show.php` (`deactivate` / `reactivate`) |
| One list screen shared by two record types (abstract base + thin subclasses), date-range filters, filtered total | `Livewire/Finance/Transactions.php` (`Income`, `Expenses`), `views/livewire/finance/transactions.blade.php` |
| Period summary: stat cards, breakdown tables with share %, monthly table | `Livewire/Finance/Summary.php`, `views/livewire/finance/summary.blade.php` |
| Lookup list grouped by type + activate/deactivate | `Livewire/Finance/Categories.php`, `views/livewire/finance/categories.blade.php` |
| Profile card with inline assign form, inline "end" form (date + reason) and collapsible history (`<details>`) | `Livewire/Client/Trainers.php`, `views/livewire/client/trainers.blade.php` |
| List + onboarding modal that picks an existing record + deactivate with side effects (`wire:confirm`) | `Livewire/Trainer/All.php`, `views/livewire/trainer/all.blade.php` |
| Detail page with two managed child lists: live client search to add, inline remove row (date + reason), capacity / full state, history in `<details>` | `Livewire/TrainingGroup/Show.php`, `views/livewire/training-group/show.blade.php` |
| List with several `#[Url]` filters + clear, `modal-lg` add/edit form with selects and a tick-box group validated as one field (`form.measures`) | `Livewire/Exercise/All.php`, `views/livewire/exercise/all.blade.php` |
| Several small lookup lists on one page (one card each, shared rename modal, usage counts) | `Livewire/Exercise/Lists.php`, `views/livewire/exercise/lists.blade.php` |
| Ordered child list with move up/down, and a `modal-lg` form with repeatable rows (add row copies the last, remove row, per-row errors, columns depend on a live select) | `Livewire/Routine/Show.php`, `views/livewire/routine/show.blade.php` |
| One modal partial reused for add (list page) and edit (detail page) | `views/livewire/routine/partials/details-modal.blade.php` |
| Exercise + per-set targets editor shared by routines and plans (component supplies `$form`, `$selected`, `$choiceGroups`, `addSet`, `removeSet`) | `views/livewire/partials/exercise-sets-modal.blade.php` |
| One nested card component used on two parent pages (client profile and group page) | `Livewire/TrainingPlan/Plans.php`, `views/livewire/training-plan/plans.blade.php` |
| Detail page with a stack of child cards, each with its own ordered rows | `Livewire/TrainingPlan/Show.php`, `views/livewire/training-plan/show.blade.php` |
| Week table (Monday–Sunday columns that stack on mobile, previous / this / next week, `#[Url]` filters, today highlighted); no calendar library | `Livewire/Schedule/Week.php`, `views/livewire/schedule/week.blade.php` |
| Full-page editor for a record with several child cards (one card per exercise, inline set table with "Target" hints, add-row select at the bottom); locked structure, editable values | `Livewire/WorkoutLog/Editor.php`, `views/livewire/workout-log/editor.blade.php` |
| Read-only target vs actual table per child | `views/livewire/workout-log/show.blade.php` |
| Report page: header card with period select (`#[Url]`), Print and Back; section cards with a first / latest / change table, a chart selector and an ApexCharts line chart | `Livewire/Progress/ClientProgress.php`, `views/livewire/progress/client-progress.blade.php` |
| Comparison table, one row per person, "first → latest (change)" cells | `views/livewire/progress/group-progress.blade.php` |
| Period report page: shared header (title with dates, buttons to sibling reports, period preset select with custom From / To, CSV, Print), rows of stat tiles, a card with a column chart above its table, `tfoot` totals | `Livewire/Reports/Financial.php`, `views/livewire/reports/partials/header.blade.php`, `views/livewire/reports/financial.blade.php` |
| Optional extra fields inside a confirmation modal, revealed by a `wire:model.live` checkbox and pre-filled when ticked (refund on cancel) | `views/livewire/membership/show.blade.php` |
| Reusable button + modal component embedded in several pages (compose message) and a log card with icon per channel and status badges | `Livewire/Communication/Compose.php`, `views/livewire/communication/compose.blade.php`, `views/livewire/communication/client-messages.blade.php` |
| Several people on one screen: checkbox attendance list (disabled with a reason when not allowed), then Sneat `nav nav-pills` (one pill per person, error icon on pills with problems, switched by `wire:click`), one shared Save; "Copy to all present" per child card | `Livewire/WorkoutLog/GroupEditor.php`, `views/livewire/workout-log/group-editor.blade.php` |
| Card header dropdown that starts a record from one of several sources (links, no modal) | `views/livewire/workout-log/client-logs.blade.php` |
| Read-only log list with `#[Url]` filters and a per-row Bootstrap `collapse` (`wire:ignore.self`) showing a Field / Old / New table | `Livewire/Admin/AuditLog.php`, `views/livewire/admin/audit-log.blade.php` |
| Settings page: two side-by-side card forms, each with its own Save; an editable list of rows (name + Active switch) where saved rows can only be deactivated and new rows can be removed | `Livewire/Admin/Settings.php`, `views/livewire/admin/settings.blade.php` |
| Warn-then-confirm modal: validation passes but a soft rule fails, an `alert-warning` lists the problems with "Save anyway" next to the submit (now "Check again") | `Livewire/TrainingSession/PlanSessions.php`, `views/livewire/training-session/plan-sessions.blade.php` |

## Observations

Existing inconsistencies, recorded only (not fixed in MVP 00):

1. Two nearly identical shells: `layouts/app` (with flash) and `contentNavbarLayout` (dashboard, no flash).
2. `<title>` is hard-coded "Gym Management"; `@section('title')` is never yielded.
3. Navbar user dropdown shows a hard-coded "Admin" role for every user.
4. Fixed in MVP 17: the logo file is now `logo.jpg`, matching the views (`release:check` checks
   the exact case).
5. Client form errors use `span.error`; other screens use `span.text-danger`. No `is-invalid` styling.
6. Client form uses breakpoint-less `col`, so fields stay side by side on phones.
7. Status shown as coloured text on Users, badge on Roles; no badge convention for statuses yet.
8. Empty states only on child tables; permission messages vary in heading size.
9. Dates formatted in Blade with `date()/strtotime()` on some screens, raw on the client profile.
   Amounts shown as `$` + raw number without thousands separators.
10. Fixed in MVP 15: menu slugs match route names, every link has a `permission` key, label
    "Change Your Password".
11. `client/all.blade.php` opens `@can` inside one `div` and closes it in another (works, fragile).
12. Duplicate `for="name"` labels in the payment modal.
13. Viewport meta disables zoom (`user-scalable=no`).
14. Fixed in MVP 15: the dashboard renders a chart and no longer loads the Sneat demo script.
15. Sass build prints 6 deprecation warnings from Sneat SCSS (build still succeeds).
