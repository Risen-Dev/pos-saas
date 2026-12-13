#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/pos-saas}"
cd "$APP_DIR"

STATE_DIR="storage/app/private/deploy"
mkdir -p "$STATE_DIR"

exec 9>"$STATE_DIR/deploy.lock"
if ! flock -n 9; then
    echo "Deploy lain sedang berjalan." >&2
    exit 1
fi

STAGE="preflight"
MAINTENANCE=0

on_error() {
    local line="$1"
    local exit_code="$2"
    trap - ERR

    echo "Deploy gagal pada tahap '$STAGE' (baris $line, exit $exit_code)." >&2

    if [[ "$MAINTENANCE" == "1" ]]; then
        echo "Aplikasi masih dalam maintenance mode." >&2
        echo "Setelah masalah diperbaiki, jalankan: php artisan up" >&2
    fi

    exit "$exit_code"
}
trap 'on_error "$LINENO" "$?"' ERR

if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
    echo "Ada perubahan lokal di server. Bereskan sebelum deploy." >&2
    exit 1
fi

echo "Mengambil kode terbaru..."
git fetch origin main

TARGET="$(git rev-parse origin/main)"
CURRENT="$(git rev-parse HEAD)"

if [[ "$TARGET" == "$CURRENT" ]]; then
    echo "Kode sudah terbaru; tidak ada yang perlu di-deploy."
    exit 0
fi

if [[ ! -w storage/logs || ! -w bootstrap/cache ]]; then
    echo "storage/logs atau bootstrap/cache tidak bisa ditulis." >&2
    exit 1
fi

STAGE="maintenance"
echo "Mengaktifkan maintenance mode..."
php artisan down --retry=15 --refresh=15
MAINTENANCE=1

STAGE="code"
echo "Memperbarui kode..."
git merge --ff-only "$TARGET"

echo "Memasang dependency dan membangun aset..."
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build

echo "Menjalankan migrasi dan optimasi..."
STAGE="release"
php artisan optimize:clear
php artisan migrate --force
php artisan optimize
php artisan queue:restart

echo "Mengaktifkan aplikasi..."
php artisan up
MAINTENANCE=0

echo "Deploy selesai: $CURRENT -> $TARGET"
