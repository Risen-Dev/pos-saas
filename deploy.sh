#!/usr/bin/env bash
# GrowPOS deploy with an automatic way back.
#
#   ./deploy.sh            deploy origin/main
#
# Order of work:
#   1. Refuse to run if the checkout has local edits or another deploy is running.
#   2. Remember the running commit (storage/app/private/deploy/previous-release).
#   3. Back up the database BEFORE touching code or schema.
#   4. Enter maintenance mode (cashiers keep selling offline; the queue syncs later).
#   5. Merge, install, build, migrate, optimize, then bring the app back up.
#
# Failure handling:
#   - Merge, install or build fails: code returns to the previous commit and the app comes back up.
#   - Migration fails: the app stays in maintenance mode on the NEW code (its down() methods are
#     needed to undo the migration) and the script lists the choices. The database is never rolled
#     back automatically.
set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/pos-saas}"
STATE_DIR="storage/app/private/deploy"
PREVIOUS=""
STAGE="start"
MIGRATED=0

say() { printf '\n==> %s\n' "$*"; }

rebuild() {
  composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
  npm ci
  npm run build
  php artisan optimize:clear
  php artisan optimize
}

on_error() {
  local line="$1" exit_code="$2"
  trap - ERR
  echo "DEPLOY FAILED during '$STAGE' (line $line, exit $exit_code)." >&2
  if [[ "$exit_code" == 137 ]]; then
    echo "Exit 137 means the command was killed (usually out of memory)." >&2
    echo "Check: free -h; sudo journalctl -k --since '15 min ago' | grep -i -E 'oom|killed'" >&2
  fi

  if [[ "$STAGE" == "migrate" || "$MIGRATED" == "1" ]]; then
    echo "The app stays in maintenance mode on the new code. Choose one:" >&2
    echo "  scripts/rollback.sh --with-migrations $PREVIOUS   undo this release's migrations, then the code" >&2
    echo "  restore the backup in storage/app/private/backups if a down() would lose data" >&2
    echo "  fix forward, then: php artisan migrate --force && php artisan up" >&2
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

# Everything runs inside main(), and the file ends with a single call to it. Bash reads a script
# while it runs, so without this a git merge that rewrites deploy.sh mid-run makes the shell
# continue from the wrong offset of the new file.
main() {
  cd "$APP_DIR"
  trap 'on_error "$LINENO" "$?"' ERR

  mkdir -p "$STATE_DIR"
  exec 9>"$STATE_DIR/deploy.lock"
  if ! flock -n 9; then
    echo "Another deploy is already running." >&2
    exit 1
  fi

  PREVIOUS="$(git rev-parse HEAD)"
  say "DEPLOY START ($PREVIOUS)"

  if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
    echo "Server checkout has local edits. Commit or discard them before deploying." >&2
    exit 1
  fi

  git fetch origin main
  local target
  target="$(git rev-parse origin/main)"
  if [[ "$target" == "$PREVIOUS" ]]; then
    echo "Already on $target; nothing to deploy."
    exit 0
  fi

  mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions \
           storage/framework/views bootstrap/cache
  # fdev and the web server must both be able to write to storage and bootstrap/cache.
  if [[ ! -w storage/logs || ! -w bootstrap/cache ]]; then
    echo "Laravel runtime paths are not writable. Fix fdev/www-data permissions first." >&2
    exit 1
  fi

  STAGE="backup"
  say "Backing up database"
  php artisan growpos:backup
  echo "$PREVIOUS" > "$STATE_DIR/previous-release"

  STAGE="maintenance"
  say "Entering maintenance mode"
  php artisan down --retry=15 --refresh=15

  STAGE="code"
  say "Updating code to $target"
  git merge --ff-only "$target"
  rebuild

  STAGE="migrate"
  say "Running migrations"
  php artisan migrate --force
  MIGRATED=1

  STAGE="finish"
  say "Finishing"
  php artisan optimize   # re-cache after migrations
  php artisan queue:restart
  php artisan up
  echo "$target" > "$STATE_DIR/current-release"
  say "DEPLOY DONE ($PREVIOUS -> $target). Roll back with: scripts/rollback.sh"
}

main "$@"
exit 0
