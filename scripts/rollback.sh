#!/usr/bin/env bash
# Return GrowPOS to an earlier release.
#
#   scripts/rollback.sh                          code only, to the release before the last deploy
#   scripts/rollback.sh <commit>                 code only, to a given commit
#   scripts/rollback.sh --with-migrations [...]  also undo the last migration batch first
#
# Code-only is the safe default: every GrowPOS migration so far only adds columns, tables or
# data, so older code keeps working on the newer schema. Use --with-migrations only when the new
# schema breaks the old code, and read each migration's down() first: a down() that drops a column
# drops its data. When in doubt, restore the backup that deploy.sh took instead
# (storage/app/private/backups, verify with php artisan growpos:verify-mysql-backup <file>).
set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/pos-saas}"
cd "$APP_DIR"

WITH_MIGRATIONS=0
if [[ "${1:-}" == "--with-migrations" ]]; then
  WITH_MIGRATIONS=1
  shift
fi
TARGET="${1:-$(cat storage/app/private/deploy/previous-release 2>/dev/null || true)}"
if [[ -z "$TARGET" ]]; then
  echo "No target commit given and no previous-release recorded." >&2
  exit 1
fi
git cat-file -e "$TARGET^{commit}"

trap 'php artisan up || true' EXIT
echo "=== ROLLBACK to $TARGET (migrations: $WITH_MIGRATIONS) ==="
php artisan growpos:backup
php artisan down --retry=15 --refresh=15

if [[ "$WITH_MIGRATIONS" == "1" ]]; then
  # down() methods live in the code being left, so roll back the schema before switching code.
  php artisan migrate:rollback --force
fi

git reset --hard "$TARGET"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan optimize:clear
php artisan optimize
php artisan queue:restart
echo "$TARGET" > storage/app/private/deploy/current-release
echo "=== ROLLBACK DONE ($TARGET) ==="
