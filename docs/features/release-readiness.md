# Feature: MVP 17 — Release readiness

**Status:** Repository side complete (2026-12-03); server steps pending (owner, runbook section 3
of [deployment.md](../deployment.md))

## User outcome
The gym moves from the old app to this release in one planned, rehearsed step: staging first
with a copy of production data, then production, with backups, a preflight check, the one-time
data backfills reviewed by staff, smoke tests and a rollback plan.

## Confirmed requirements (product owner, 2026-12-03)
- Clean-ups (C84): fix the logo filename case (`logo.JPG` → `logo.jpg`), delete the empty
  `app/Livewire/Expense/` folder, rewrite `docs/deployment.md` as the release runbook. The stale
  Docker files and the PHPUnit schema reference stay (Outstanding 6).
- Preflight (C85): a read-only `php artisan release:check` command run on staging and production
  before and after the deploy.
- Layout (C86): the app stays inside `public_html`, protected by the root `.htaccess`; moving it
  out is a later, separate change.
- Backfills (C87): run by hand from the runbook (dry run, staff review, then `--execute`), after
  `deploy.sh`; no combined release script.
- Starter exercises (C88, added after the first MVP 17 commit): about 50 catalogue exercises
  arrive with the release through migration `2026_12_03_000021_add_starter_exercises`; existing
  names are skipped.
- Server work (hPanel, SSH, backups, staging subdomain, PHP version, SMTP, merging to `main`,
  pushing, deploying) is done or explicitly authorised by the owner; nothing is deployed, merged
  or pushed from this session without that.

## Business rules (assumption R58): `release:check`
Prints one line per check with OK / WARN / FAIL and exits 1 when anything fails. Reads only;
never prints secrets (only "set" / "not set").
- FAIL: PHP older than 8.2; a required PHP extension missing (ctype, dom, fileinfo, filter,
  mbstring, openssl, pdo, tokenizer, xml, plus the driver of the configured database);
  `APP_KEY` missing; `APP_DEBUG` on when `APP_ENV=production`; database unreachable; migrations
  pending; a permission from `PermissionSeeder` missing or no Admin role; no active user with the
  Admin role; `storage` or `bootstrap/cache` not writable; cache store not working; compiled
  theme assets missing; logo file missing (exact case).
- WARN: `APP_ENV` not production / staging; `APP_URL` not https; mail driver not SMTP (or SMTP
  host / from address missing) outside local; `gd` extension missing (images in PDFs);
  payments still to link (`memberships:backfill-legacy`) or legacy measurements still to copy
  (`assessments:backfill-legacy`); config not cached in production.

## Acceptance criteria
- [x] `release:check` reports each check, never prints secret values, and exits 1 on a failure.
- [x] Logo loads on case-sensitive file systems.
- [x] Runbook covers: prerequisites, staging rehearsal with production data, production release
      order, backfills with review, smoke tests, rollback, after-release tasks.
- [x] Full regression passes; the asset build still works.
- [ ] Server checklist done by the owner (below); the release is complete only then.

## Server checklist (owner; tracked in the runbook)
Staging subdomain with its own database and a copy of production data; Hostinger PHP 8.2+ (web
and CLI); backups enabled and taken; SMTP settings and a test send; rehearsal of both backfills
with staff review; MySQL checks; merge `feature/gym-app-improvements` into `main` and push (needs
explicit authorisation); production deploy; smoke tests; after-release role permissions.

## Deferred
- Moving the app outside `public_html` (C86), removing the Docker files / PHPUnit schema update
  (Outstanding 6), dropping legacy measurement columns (Outstanding 12), scheduler cron (no
  scheduled tasks exist yet).

## Dependencies
- All MVPs. Decisions C84–C87, R58.

## Implementation
- `App\Support\Release\ReleaseChecks` and `App\Console\Commands\ReleaseCheck` (`release:check`).
- `public/assets/img/avatars/logo.JPG` renamed to `logo.jpg`; empty `app/Livewire/Expense/` removed.
- `docs/deployment.md` rewritten: server layout, first-time setup, combined release runbook
  (before the day, staging rehearsal with a production copy, release day, after the release),
  later deploys, smoke-test list, assets, rollback (including the combined-release caveat),
  production checklist.
- `tests/Feature/SmokeTest.php` now loads every top-level page; `tests/Feature/Release/ReleaseCheckTest.php` (5).

## Verification
- `php artisan test`: 431 passed, 0 failed (in-memory SQLite); 433 after the starter exercises
  (two new tests; two catalogue tests now start from an empty catalogue).
- Starter exercises migration on the scratch database: 53 added, rerun adds none.
- `npm run prod`: compiled successfully (2 existing webpack warnings).
- `php artisan release:check` on the scratch database: no failures; warnings as expected for a
  local setup (APP_ENV local, debug on, http, no `gd`, scratch legacy measurements not copied).
- Not verified (server, owner): Hostinger PHP / extensions, MySQL, staging rehearsal with
  production data, SMTP, `.htaccess` URL checks, production deploy.
