# Deployment Guide (Hostinger shared hosting)

> Phase 0 deliverable from [03-roadmap.md](03-roadmap.md). Items marked **(confirm)** were inferred from the repository and should be checked on the server, then this page updated.

---

## 1. Current server layout

```
~/domains/<your-domain>/public_html/      ← web root (confirm path in hPanel → File Manager)
├── .htaccess        ← root rules: blocks private files, rewrites everything into public/
├── .env             ← production settings (NOT in git)
├── app/ bootstrap/ config/ database/ routes/ resources/ storage/
├── vendor/          ← installed by composer on the server (NOT in git)
└── public/
    ├── .htaccess    ← Laravel's front-controller rules
    ├── index.php
    └── assets/      ← Sneat theme assets; js/css/vendor are built locally and uploaded (NOT in git)
```

- The whole project is inside `public_html`. The root `.htaccess` is the only thing keeping `.env`, `storage/logs` and `vendor` private, so **never delete or overwrite it** from hPanel tools.
- The rules in the root `.htaccess` assume the app is served from the **domain root** (`https://yourdomain/`), not a sub-folder. If it lives in a sub-folder, adjust the `RedirectMatch` paths.
- Long-term the roadmap moves the project to `~/laravel-app` with `public_html` pointing at its `public/` folder.

### Things to confirm on the server

| Check | How |
|---|---|
| SSH is enabled | hPanel → Advanced → SSH Access |
| PHP version (web) | hPanel → Advanced → PHP Configuration. Must be **8.2 or newer** (Laravel 12). Switch it **before** deploying this release |
| PHP version (CLI) | `php -v` over SSH. Must match the web version. If not, use the full path Hostinger shows (for example `/opt/alt/php82/usr/bin/php`) as `PHP=` when running `deploy.sh` |
| Composer available | `composer -V` (Hostinger also has `composer2`) |
| Project is a git clone | `git -C ~/domains/<your-domain>/public_html remote -v` |

---

## 2. First-time setup (new server or staging subdomain)

1. **Create the database** in hPanel → Databases → MySQL Databases. Note the database name, user and password.
2. **Get the code** over SSH:
   ```bash
   cd ~/domains/<your-domain>
   rm -rf public_html/*           # only on a NEW, empty site: check first!
   git clone <repo-url> public_html
   cd public_html
   ```
   If the repository is private, add an SSH deploy key (hPanel → GIT, or `ssh-keygen` on the server and add the public key to the Git host as a read-only deploy key).
3. **Create `.env`** from `.env.example` and fill in:
   ```dotenv
   APP_NAME="Cutz & Curvz Fitness"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://<your-domain>
   LOG_CHANNEL=daily
   LOG_LEVEL=warning
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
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
4. **Install and initialise**:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force      # permissions, Admin role, admin user. No fake data outside "local"
   php artisan storage:link
   chmod -R 775 storage bootstrap/cache
   ```
5. **Upload theme assets** (see section 4).
6. **Remove `ADMIN_PASSWORD`** from `.env` once you have logged in and changed the password.

### Staging

Use the same steps on a subdomain such as `staging.<your-domain>` (hPanel → Domains → Subdomains) with its **own database**. Set `APP_ENV=staging` and a different `APP_KEY`. Deploy there first, then to production.

---

## 3. Every deploy

1. On your PC: make sure the tests pass and the work is merged into `main`.
   ```powershell
   php artisan test
   ```
2. Take a backup: hPanel → Files → Backups (database **and** files), or at least export the database with phpMyAdmin.
3. If theme assets changed, build and upload them (section 4).
4. Over SSH:
   ```bash
   cd ~/domains/<your-domain>/public_html
   ./deploy.sh
   ```
   The script puts the site into maintenance mode, fast-forwards to `origin/main`, runs `composer install --no-dev`, runs migrations, re-syncs permissions (`PermissionSeeder`, safe to repeat), rebuilds caches and brings the site back up. If any step fails, the site **stays in maintenance mode** and the script prints how to bring it back (`php artisan up`).
5. Smoke-test: log in, open Dashboard, Clients, a client profile, Users, Roles, Memberships
   (Overview, All Memberships, Membership Plans).

### One-time step in the combined release: legacy membership backfill

After the migrations have run (MVP 01 adds `membership_plans`, `memberships` and new
`payment_records` columns), link existing payments to legacy memberships:

```bash
php artisan memberships:backfill-legacy            # dry run: prints the report, changes nothing
php artisan memberships:backfill-legacy --execute  # creates the legacy memberships
```

Review the dry-run report first (invalid and overlapping payments are listed and left untouched).
The command is safe to re-run and fails loudly if payment row counts or totals change. Rehearse it
on the staging copy of production data before running it on production.

### One-time step in the combined release: legacy assessment backfill

MVP 02 adds `body_assessments` and `client_notes` and makes the old measurement columns optional.
Copy the old measurements (client initial measurements and progress reports) into assessments:

```bash
php artisan assessments:backfill-legacy            # dry run: lists values that can't be converted
php artisan assessments:backfill-legacy --execute  # creates the assessments
```

Unconvertible values (kg/cm, comma decimals, typos such as 1800) are left empty, kept as original
text and flagged on the client profile; staff correct them in the assessment history. The old
columns and `progress_reports` table are not changed (drop them in a later release). Safe to re-run.

Optional `.env` setting: `GYM_TIMEZONE` (default `America/Jamaica`) controls the business date used
for membership status. Grant the new membership and client-notes permissions to non-Admin roles in
Roles (assessments keep using the existing progress report permissions).

The first time, make the script executable: `chmod +x deploy.sh`.

---

## 4. Theme assets

`public/assets/js`, `public/assets/css` and `public/assets/vendor` are compiled by Laravel Mix and are **not in git**. Shared hosting normally has no Node.js, so build them locally:

```powershell
npm ci
npm run prod
```

Then upload those three folders to `public_html/public/assets/` with hPanel File Manager (zip, upload, extract) or `scp`/SFTP.

---

## 5. Rollback

| Problem | Action |
|---|---|
| Code is broken, no migration ran | Find the last good commit with `git log --oneline -5`. Run `git reset --hard <good-commit>`, then `composer install --no-dev --optimize-autoloader` and `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`. Revert the bad commit in git on your PC before the next deploy |
| A migration damaged data | Put the site in maintenance (`php artisan down`), restore the database from the hPanel backup taken in step 3.2, roll the code back as above, `php artisan up` |
| Site stuck in maintenance mode | `php artisan up` |

---

## 6. Production checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_KEY` set and **backed up somewhere safe** (sessions and encrypted data depend on it)
- [ ] `LOG_CHANNEL=daily`
- [ ] Root `.htaccess` in place. These URLs must return **403 or 404**, never file contents:
  ```
  https://<your-domain>/.env
  https://<your-domain>/composer.json
  https://<your-domain>/storage/logs/laravel.log
  https://<your-domain>/vendor/autoload.php
  https://<your-domain>/.git/config
  ```
- [ ] `ADMIN_PASSWORD` removed from `.env` after first login
- [ ] SMTP settings in `.env`; send a test message to a staff address from a client profile and
      confirm it arrives (failures show on the client's Messages card)
- [ ] `composer install` brought in `barryvdh/laravel-dompdf`; download one receipt PDF
- [ ] Backups enabled in hPanel
- [ ] (Phase 3) Cron job for the scheduler: `* * * * * cd ~/domains/<your-domain>/public_html && php artisan schedule:run >> /dev/null 2>&1`
