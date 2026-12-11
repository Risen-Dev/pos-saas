#!/usr/bin/env bash
# GrowPOS deploy with an automatic way back.
#
#   ./deploy.sh            deploy origin/main
#
# What it does, in order:
#   1. Refuses to run if the server checkout has local edits (they would be lost on rollback).
#   2. Remembers the running commit in storage/app/private/deploy/previous-release.
#   3. Backs up the database (php artisan growpos:backup) BEFORE touching code or schema.
#   4. Puts the app in maintenance mode (cashiers keep selling offline; the queue syncs later).
#   5. Pulls, installs, builds, migrates, optimizes, then brings the app back up.
# If pulling, installing or building fails, the code goes back to the previous commit by itself and
# the app comes back up. If a migration fails, the app stays in maintenance mode on the new code
# (whose down() methods are needed to undo it) and the script prints the choices: undo with
# scripts/rollback.sh --with-migrations, restore the backup from step 3, or fix forward.
# The database is never rolled back automatically.
set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/pos-saas}"
cd "$APP_DIR"

STATE_DIR="storage/app/private/deploy"
mkdir -p "$STATE_DIR"
PREVIOUS="$(git rev-parse HEAD)"
STAGE="start"
MIGRATED=0

rebuild() {
  composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
  npm ci
  npm run build
  php artisan optimize:clear
  php artisan optimize
}

on_error() {
  local exit_code=$?
  trap - ERR
  echo "DEPLOY FAILED during '$STAGE' (line $1, exit $exit_code)." >&2
  if [[ "$STAGE" == "migrate" || "$MIGRATED" == "1" ]]; then
    # The new release's migrations may be half applied, and their down() methods only exist in the
    # new code. Stay on the new code, in maintenance mode, and let a person choose.
    echo "The app stays in maintenance mode on the new code. Choose one:" >&2
    echo "  scripts/rollback.sh --with-migrations $PREVIOUS   undo this release's migrations, then the code" >&2
    echo "  restore the backup taken above (storage/app/private/backups) if a down() would lose data" >&2
    echo "  or fix forward and run php artisan migrate --force && php artisan up" >&2
    exit "$exit_code"
  fi
  if [[ "$STAGE" == "code" ]]; then
    echo "Returning code to $PREVIOUS ..." >&2
    if git reset --hard "$PREVIOUS" && rebuild; then
      php artisan queue:restart || true
    else
      echo "Automatic code rollback failed; run scripts/rollback.sh $PREVIOUS" >&2
      exit "$exit_code"
    fi
  fi
  php artisan up || true
  exit "$exit_code"
}
trap 'on_error "$LINENO"' ERR

echo "=== DEPLOY START ($PREVIOUS) ==="
if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
  echo "Server checkout has local edits. Commit or discard them before deploying." >&2
  exit 1
fi
git fetch origin main
TARGET="$(git rev-parse origin/main)"
if [[ "$TARGET" == "$PREVIOUS" ]]; then
  echo "Already on $TARGET; nothing to deploy."
  exit 0
fi

mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
# fdev and the web server must both be able to write to storage and bootstrap/cache.
if [[ ! -w storage/logs || ! -w bootstrap/cache ]]; then
  echo 'Laravel runtime paths are not writable. Fix fdev/www-data permissions before deploying.' >&2
  exit 1
fi

STAGE="backup"
echo "Backup database..."
php artisan growpos:backup
echo "$PREVIOUS" > "$STATE_DIR/previous-release"

STAGE="maintenance"
php artisan down --retry=15 --refresh=15

STAGE="code"
git merge --ff-only "$TARGET"
rebuild

STAGE="migrate"
php artisan migrate --force
MIGRATED=1

STAGE="finish"
php artisan optimize
php artisan queue:restart
php artisan up
echo "$TARGET" > "$STATE_DIR/current-release"
echo "=== DEPLOY DONE ($PREVIOUS -> $TARGET). Roll back with: scripts/rollback.sh ==="
