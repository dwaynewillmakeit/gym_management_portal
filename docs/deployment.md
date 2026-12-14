# Deployment Guide and Release Runbook (Hostinger shared hosting)

> Items marked **(confirm)** were inferred from the repository; check them on the server and update
> this page. Section 3 is the one-time runbook for the combined release (MVP 17,
> [spec](features/release-readiness.md)); sections 4–7 cover every later deploy.

---

## 1. Server layout

```
~/domains/<your-domain>/public_html/      ← web root (confirm path in hPanel → File Manager)
├── .htaccess        ← root rules: blocks private files, rewrites everything into public/
├── .env             ← production settings (NOT in git)
├── app/ bootstrap/ config/ database/ routes/ resources/ storage/
├── vendor/          ← installed by composer on the server (NOT in git)
└── public/
    ├── .htaccess    ← Laravel's front-controller rules
    ├── index.php
    ├── mix-manifest.json ← built locally and uploaded with the assets (NOT in git)
    └── assets/      ← Sneat theme assets; js/css/vendor are built locally and uploaded (NOT in git)
```

- The whole project stays inside `public_html` for this release (C86). The root `.htaccess` is the
  only thing keeping `.env`, `storage/logs` and `vendor` private, so **never delete or overwrite
  it** from hPanel tools. Moving the app to `~/laravel-app` is a later, separate change.
- The root `.htaccess` assumes the app is served from the **domain root** (`https://yourdomain/`).
  If it lives in a sub-folder, adjust the `RedirectMatch` paths.

### Things to confirm on the server

| Check | How |
|---|---|
| SSH is enabled | hPanel → Advanced → SSH Access |
| PHP version (web) | hPanel → Advanced → PHP Configuration. Must be **8.2 or newer** (Laravel 12). Switch it **before** deploying this release. The setting is per **website**: a subdomain folder inside another site's `public_html` shares that site's version, so first check every other app on it with `/opt/alt/php82/usr/bin/php $(which composer) check-platform-reqs --no-dev` in its folder |
| PHP version (CLI) | `php -v` over SSH. On Hostinger the plain `php` follows the hPanel version (log in again after switching). If not, use the full path (for example `/opt/alt/php82/usr/bin/php`) as `PHP=` for `deploy.sh` and in place of `php` below. Calling a `/opt/alt/...` binary directly skips the extensions ticked in hPanel (it may report `sodium` missing even when the site has it) |
| PHP extensions | Ticked per PHP version in hPanel → PHP Configuration → PHP extensions; re-check them after switching version. `php artisan release:check` lists any that are missing (dompdf needs `dom` and `mbstring`; `gd` for images; `pdo_mysql` is listed as `nd_pdo_mysql`) |
| Composer available | `composer -V`; check that its "PHP version" line is 8.2+ (Hostinger also has `composer2`). If Composer stops with "proc_open is not available", run it as `php -d disable_functions= $(which composer) ...` and pass the same as `COMPOSER=` to `deploy.sh` |
| Project is a git clone | `git -C ~/domains/<your-domain>/public_html remote -v` |

---

## 2. First-time setup (new server or staging subdomain)

1. **Create the database** in hPanel → Databases → MySQL Databases. Note the name, user and password.
2. **Get the code** over SSH:
   ```bash
   cd ~/domains/<your-domain>
   rm -rf public_html/*           # only on a NEW, empty site: check first!
   git clone <repo-url> public_html
   cd public_html
   ```
   If the repository is private, add a read-only SSH deploy key for the server (GitHub repo →
   Settings → Deploy keys, write access off) and test it with `ssh -T git@github.com`. A key that
   already exists in `~/.ssh` can be reused unless GitHub says it is already in use; never
   overwrite it. The branch must be pushed first, or the clone fails with "Remote branch ... not
   found".

   **Staging subdomain:** hPanel usually creates its folder inside the main site, for example
   `~/domains/<main-domain>/public_html/<subdomain-folder>`. Clone into that folder instead
   (`cd` into it, remove Hostinger's `default.php`, then `git clone -b <branch> <repo-url> .`), and
   never run the `rm -rf public_html/*` above from the main site's folder. The main site's
   `.htaccess` also applies to the subfolder.
3. **Create `.env`** from `.env.example` and fill in (never commit it). The hPanel File Manager
   editor is fine for this (turn on hidden files to see `.env`), but reopen the file before each
   edit: saving an older copy puts back an empty `APP_KEY=`. After every edit run
   `php artisan config:clear` (and `config:cache` again once set up).
   ```dotenv
   APP_NAME="Cutz & Curvz Fitness"
   APP_ENV=production            # staging on the staging subdomain; never "local" on a server
   APP_DEBUG=false
   APP_URL=https://<your-domain>
   LOG_CHANNEL=daily
   LOG_LEVEL=warning
   DB_HOST=localhost             # not srv….hstgr.io: database users only accept local connections
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD='...'             # single quotes: an unquoted $ or # silently changes the value
   ADMIN_NAME="Your Name"
   ADMIN_EMAIL=you@example.com
   ADMIN_PASSWORD=          # leave empty to get a random one printed once
   # Client emails (MVP 14): the gym's SMTP account (Hostinger email works)
   MAIL_MAILER=smtp
   MAIL_HOST=...
   MAIL_PORT=465
   MAIL_USERNAME=...
   MAIL_PASSWORD=...
   MAIL_ENCRYPTION=ssl
   MAIL_FROM_ADDRESS=...
   MAIL_FROM_NAME="Cutz & Curvz Fitness"
   # Optional gym details printed on receipts, reports and emails (defaults only: once an admin
   # saves them on the Settings page, the saved values win)
   GYM_ADDRESS="..."
   GYM_PHONE="..."
   GYM_EMAIL=...
   ```
   Optional: `GYM_TIMEZONE` (default `America/Jamaica`) sets the business date.
4. **Install and initialise**:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force      # permissions, Admin role, admin user. No fake data outside "local"
   chmod -R 775 storage bootstrap/cache
   chmod +x deploy.sh
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   If `db:seed` stops in `UserFactory` with "Call to a member function name() on null", `.env`
   still says `APP_ENV=local` (fake users need Faker, which `--no-dev` leaves out). Fix `APP_ENV`,
   `config:clear` and seed again; it skips what already exists.
   Database "Access denied": `using password: NO` means the password did not reach Laravel
   (quoting, or a stale config cache); `using password: YES` with `Host: srv….hstgr.io` means
   `DB_HOST` must be `localhost`.
5. **Upload theme assets** (section 5).
6. Run `php artisan release:check` and fix every FAIL.
7. **Remove `ADMIN_PASSWORD`** from `.env` once you have logged in and changed the password.
8. **Staging only, optional: sample data** for trying the screens (24 clients with assessment
   history, memberships active / expiring / expired / renewed, two trainers, a group, routines,
   plans, sessions with workout logs, three months of other income and expenses):
   ```bash
   php artisan db:seed --class=DemoDataSeeder --force
   ```
   It prints the two demo trainer logins once, refuses to run when `APP_ENV=production`, and adds
   nothing if the demo trainers already exist. Use an empty database for it, not one holding a
   production copy (section 3.2): start a new database, or drop the tables with
   `php artisan migrate:fresh --force` then `php artisan db:seed --force` **on staging only**.

---

## 3. Combined release runbook (one time, MVP 17)

All work since the current production version (Phases 0–2, MVPs 01–16) goes live in one release.
Do every step on **staging first** with a copy of production data, then repeat on production.
Nothing here is run from a developer session without the owner's explicit go-ahead.

### 3.1 Before the release day

1. **PHP 8.2+** for the web and the CLI on both sites (section 1).
2. **Staging site**: subdomain such as `staging.<your-domain>` (hPanel → Domains → Subdomains) with
   its **own database**, set up as in section 2 with `APP_ENV=staging` and its own `APP_KEY`.
3. **Production data copy**: export the production database (phpMyAdmin or hPanel backup) and
   import it into the staging database. Treat the copy as live client data: staging stays
   private, and delete the copy when the rehearsal is done.
4. **Merge and push** (owner authorises): merge `feature/gym-app-improvements` into `main` on the PC,
   run `php artisan test`, push `main`. `deploy.sh` deploys `origin/main`.
5. **Build assets** on the PC (`npm ci`, `npm run prod`) and keep the three folders and
   `public/mix-manifest.json` ready to upload (section 5).

### 3.2 Rehearsal on staging (with the production copy)

1. `php artisan release:check`: note the starting state (pending migrations are expected).
2. Upload the theme assets (section 5), then `./deploy.sh` (migrations, permissions, caches).
3. `php artisan release:check`: no FAIL allowed; the two backfill lines will WARN.
4. **Membership backfill** dry run, review with staff, then execute:
   ```bash
   php artisan memberships:backfill-legacy            # dry run: report only, changes nothing
   php artisan memberships:backfill-legacy --execute  # creates the legacy memberships
   ```
   Invalid and overlapping payments are listed and left untouched; agree with staff how to fix
   them. The command fails loudly if payment counts or totals change, and is safe to re-run.
5. **Assessment backfill** dry run, review, execute:
   ```bash
   php artisan assessments:backfill-legacy            # dry run: lists values that can't be converted
   php artisan assessments:backfill-legacy --execute
   ```
   Unconvertible values (kg/cm, comma decimals, typos such as 1800) stay empty, are kept as the
   original text and are flagged on the client profile for staff to correct. The old columns and
   the `progress_reports` table are not changed. Safe to re-run.
6. `php artisan release:check`: backfill lines now OK.
7. **Smoke test** (section 4.2) and these MySQL checks: purchase a membership twice quickly from
   two tabs (only one is created); a client with legacy measurements shows them in the assessment
   history; the Audit Log lists the backfill entries as "System" (note how many); Settings saves.
8. Write down anything that failed, fix it in the repository, and rehearse again until clean.

### 3.3 Release day (production)

1. Tell staff the app will be unavailable for about 30 minutes.
2. **Back up** database and files (hPanel → Files → Backups, or at least a phpMyAdmin export).
   Do not continue without a backup.
3. `php artisan release:check` (pending migrations expected).
4. Upload the theme assets, then `./deploy.sh`.
5. `php artisan release:check`: no FAIL.
6. Both backfills: dry run, compare with the staging report, then `--execute` (section 3.2 steps 4–5).
7. `php artisan release:check`: no FAIL, backfill lines OK.
8. Smoke test (section 4.2), then the production checklist (section 7).

### 3.4 After the release

1. Settings page: enter the gym details and check the payment methods.
2. Roles page: give non-Admin roles the new permissions they need (memberships, client notes,
   finance, trainers, groups, exercises, routines, plans, sessions, workout logs, reports,
   client messages, audit log, settings). The Trainer role is seeded with its starting set.
3. Send a test email from a client profile to a staff address and confirm it arrives.
4. Staff correct the flagged legacy measurements and the backfill exceptions.
5. Delete the production data copy from staging.

---

## 4. Every later deploy

1. On the PC: tests pass and the work is merged into `main` and pushed.
   ```powershell
   php artisan test
   ```
2. Back up (hPanel → Files → Backups, or a database export).
3. If theme assets changed, build and upload them (section 5).
4. Over SSH:
   ```bash
   cd ~/domains/<your-domain>/public_html
   ./deploy.sh
   php artisan release:check
   ```
   Where `proc_open` is disabled (section 1), and on a staging site that tracks the working branch:
   ```bash
   BRANCH=feature/gym-app-improvements COMPOSER="php -d disable_functions= $(which composer)" ./deploy.sh
   ```
   `deploy.sh` puts the site into maintenance mode, fast-forwards to `origin/main`, runs
   `composer install --no-dev`, migrations and `PermissionSeeder` (safe to repeat), clears and
   rebuilds caches (this also refreshes the saved settings) and brings the site back up. If a
   step fails the site **stays in maintenance mode** and the script prints how to bring it back.

### 4.2 Smoke test

Log in as an admin and open: Dashboard; Clients, a client profile (assessments, notes, trainers,
memberships, messages, workout logs), its Progress page; Memberships (Overview, All, Plans,
Purchase, one membership page and its receipt PDF); Finance (Summary, Other Income, Expenses,
Categories); Reports (Financial, Memberships, Training); Trainers; Training Groups; Exercises;
Routines; Schedule; Users; Roles; Audit Log; Settings. Then log in as a trainer and check the
dashboard and menu show only their areas. The automated version of this list is
`tests/Feature/SmokeTest.php`.

---

## 5. Theme assets

`public/assets/js`, `public/assets/css` and `public/assets/vendor` are compiled by Laravel Mix and
are **not in git**. Shared hosting has no Node.js, so build them locally:

```powershell
npm ci
npm run prod
```

Then upload those three folders to `public_html/public/assets/`, **and** `public/mix-manifest.json`
to `public_html/public/` (hPanel File Manager: zip, upload, extract; or SFTP). The layout loads
scripts through `mix()`, so without the manifest every page fails with "Mix manifest not found".
Upload it every time the assets are rebuilt (it holds their version ids). `release:check` fails if
any of these are missing.

Make the zip with `tar` (forward-slash paths that Linux unpacks correctly), then check its size
before uploading (about 2.5 MB; a 0-byte zip shows as "damaged or incomplete" on the server):

```powershell
tar -a -C public -cf "$env:USERPROFILE\Desktop\assets-upload.zip" assets mix-manifest.json
tar -tf "$env:USERPROFILE\Desktop\assets-upload.zip" | Measure-Object
```

hPanel's Extract may unpack into a new `public/assets-upload/` folder instead of `public/`. Either
unzip over SSH (`cd public && unzip -o assets-upload.zip && rm assets-upload.zip`) or move the
files up: `cp -r assets-upload/assets/. assets/ && cp assets-upload/mix-manifest.json . && rm -rf
assets-upload assets-upload.zip`.

---

## 6. Rollback

| Problem | Action |
|---|---|
| Code is broken, no migration ran | Find the last good commit with `git log --oneline -5`. Run `git reset --hard <good-commit>`, then `composer install --no-dev --optimize-autoloader` and `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`. Revert the bad commit in git on the PC before the next deploy |
| A migration or backfill damaged data | `php artisan down`, restore the database from the backup taken before the deploy, roll the code back as above, `php artisan up` |
| Site stuck in maintenance mode | `php artisan up` |

For the combined release, rolling back means restoring the pre-release backup **and** the
previous code: the old app can't read the new tables' data, so any work staff did after the
release would be lost. Decide within the first hour.

---

## 7. Production checklist

- [ ] `php artisan release:check` shows no FAIL
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=daily`
- [ ] `APP_KEY` set and **backed up somewhere safe** (sessions and encrypted data depend on it)
- [ ] Root `.htaccess` in place. These URLs must return **403 or 404**, never file contents:
  ```
  https://<your-domain>/.env
  https://<your-domain>/composer.json
  https://<your-domain>/storage/logs/laravel.log
  https://<your-domain>/vendor/autoload.php
  https://<your-domain>/.git/config
  ```
- [ ] `ADMIN_PASSWORD` removed from `.env` after first login
- [ ] SMTP settings in `.env`; a test message from a client profile arrived (failures show on the
      client's Messages card)
- [ ] One receipt PDF downloads (dompdf installed by `composer install`)
- [ ] Logo shows in the sidebar and on the login page
- [ ] Backups enabled in hPanel
- [ ] Cron: not needed yet (the app has no scheduled tasks). When one is added:
      `* * * * * cd ~/domains/<your-domain>/public_html && php artisan schedule:run >> /dev/null 2>&1`
