#!/usr/bin/env bash
# Verifikasi bahwa seluruh test suite juga lolos di MySQL, bukan hanya SQLite.
#
# Usage:
#   MYSQL_HOST=127.0.0.1 MYSQL_PORT=3306 \
#   MYSQL_DATABASE=sim_klinik_test MYSQL_USERNAME=root MYSQL_PASSWORD=... \
#   bash scripts/test-on-mysql.sh
#
# Variabel opsional:
#   MYSQL_ADMIN_USER / MYSQL_ADMIN_PASSWORD — akun yang boleh CREATE DATABASE
#   SKIP_CREATE_DB=1 — lewati pembuatan database (jika sudah ada)

set -euo pipefail
cd "$(dirname "$0")/.."

MYSQL_HOST="${MYSQL_HOST:-127.0.0.1}"
MYSQL_PORT="${MYSQL_PORT:-3306}"
MYSQL_DATABASE="${MYSQL_DATABASE:-sim_klinik_test}"
MYSQL_USERNAME="${MYSQL_USERNAME:-root}"
MYSQL_PASSWORD="${MYSQL_PASSWORD:-}"
SKIP_CREATE_DB="${SKIP_CREATE_DB:-0}"

export DB_CONNECTION=mysql
export DB_HOST="$MYSQL_HOST"
export DB_PORT="$MYSQL_PORT"
export DB_DATABASE="$MYSQL_DATABASE"
export DB_USERNAME="$MYSQL_USERNAME"
export DB_PASSWORD="$MYSQL_PASSWORD"

echo "== Target: mysql://${MYSQL_HOST}:${MYSQL_PORT}/${MYSQL_DATABASE} =="

if [ "$SKIP_CREATE_DB" != "1" ]; then
    ADMIN_ARGS=(-h "$MYSQL_HOST" -P "$MYSQL_PORT" -u "${MYSQL_ADMIN_USER:-$MYSQL_USERNAME}")
    if [ -n "${MYSQL_ADMIN_PASSWORD:-$MYSQL_PASSWORD}" ]; then
        ADMIN_ARGS+=("-p${MYSQL_ADMIN_PASSWORD:-$MYSQL_PASSWORD}")
    fi
    mysql "${ADMIN_ARGS[@]}" -e \
        "CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" \
        || echo "PERINGATAN: gagal membuat database; pastikan database sudah ada."
fi

echo "== Migrasi =="
php artisan migrate --force --no-interaction

echo "== Test suite =="
php artisan test

echo "== Selesai: test lolos di MySQL =="
