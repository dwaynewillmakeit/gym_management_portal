#!/usr/bin/env bash
#
# Deploy the latest code on the Hostinger server.
# Run over SSH from the project root:   ./deploy.sh
#
# Optional overrides:
#   BRANCH=main PHP=php COMPOSER=composer ./deploy.sh
#
# See docs/deployment.md for first-time setup, asset uploads and rollback.

set -euo pipefail

cd "$(dirname "$0")"

BRANCH="${BRANCH:-main}"
PHP="${PHP:-php}"
COMPOSER="${COMPOSER:-composer}"

step() { printf '\n==> %s\n' "$1"; }

on_error() {
  printf '\n!! Deploy failed on line %s. The site is still in maintenance mode.\n' "$1"
  printf '!! Fix the problem and run ./deploy.sh again, or bring the site back with:\n'
  printf '!!   %s artisan up\n' "$PHP"
}
trap 'on_error $LINENO' ERR

step "Checking environment"
if [ ! -f .env ]; then
  echo "No .env file found. See docs/deployment.md (first-time setup)." >&2
  exit 1
fi
"$PHP" -v | head -n 1
# Laravel 12 needs PHP 8.2+. Stop here, before maintenance mode, if the CLI PHP is older.
if ! "$PHP" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);'; then
  echo "PHP 8.2 or newer is required. Set PHP= to the right binary (see docs/deployment.md)." >&2
  exit 1
fi
if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
  echo "There are uncommitted changes to tracked files on the server:" >&2
  git status --short --untracked-files=no >&2
  echo "Commit or discard them before deploying." >&2
  exit 1
fi

step "Entering maintenance mode"
"$PHP" artisan down --retry=15

step "Pulling $BRANCH"
git fetch origin "$BRANCH"
git merge --ff-only "origin/$BRANCH"
git log --oneline -1

step "Installing PHP dependencies"
"$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --prefer-dist

step "Running migrations"
"$PHP" artisan migrate --force

step "Syncing permissions"
"$PHP" artisan db:seed --class=PermissionSeeder --force

step "Rebuilding caches"
"$PHP" artisan optimize:clear
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan view:cache

step "Leaving maintenance mode"
"$PHP" artisan up

printf '\nDeploy complete.\n'
