#!/usr/bin/env bash
# Pemeriksaan akhir sebelum go-live produksi.
# Dijalankan DARI server/hosting dengan file .env produksi sudah terpasang.
#
#   bash scripts/preflight-production.sh

set -uo pipefail
cd "$(dirname "$0")/.."

ENV_FILE="${ENV_FILE:-.env}"

PASS=0
FAIL=0
WARN=0

ok()   { echo "  PASS  $1"; PASS=$((PASS+1)); }
bad()  { echo "  FAIL  $1"; FAIL=$((FAIL+1)); }
warn() { echo "  WARN  $1"; WARN=$((WARN+1)); }

echo "== Preflight produksi SIM-Klinik =="
echo

if [ ! -f "$ENV_FILE" ]; then
    bad "file $ENV_FILE tidak ada"
    echo
    echo "Hasil: $PASS PASS, $FAIL FAIL, $WARN WARN"
    exit 1
fi

CONFIG=$(php artisan tinker --execute="
\$c = [
 'env' => config('app.env'),
 'debug' => config('app.debug'),
 'url' => config('app.url'),
 'key_set' => ! empty(config('app.key')),
 'db' => config('database.default'),
 'db_host' => config('database.connections.mysql.host'),
 'db_name' => config('database.connections.mysql.database'),
 'db_user' => config('database.connections.mysql.username'),
 'db_pass_set' => ! empty(config('database.connections.mysql.password')),
 'filesystem' => config('filesystems.default'),
];
echo json_encode(\$c);
" 2>/dev/null | tail -1)

if [ -z "$CONFIG" ]; then
    bad "tidak dapat membaca konfigurasi Laravel (php artisan tinker gagal)"
    echo
    echo "Hasil: $PASS PASS, $FAIL FAIL, $WARN WARN"
    exit 1
fi

export PREFLIGHT_CONFIG="$CONFIG"
get() { php -r '$c=json_decode(getenv("PREFLIGHT_CONFIG"),true); echo $c[$argv[1]] ?? "";' "$1"; }

[ "$(get env)" = "production" ] && ok "APP_ENV=production" || bad "APP_ENV harus production (aktual: $(get env))"
[ "$(get debug)" = "" ] && ok "APP_DEBUG=false" || bad "APP_DEBUG harus false"
case "$(get url)" in https://*) ok "APP_URL memakai HTTPS" ;; *) bad "APP_URL harus HTTPS (aktual: $(get url))" ;; esac
[ "$(get key_set)" = "1" ] && ok "APP_KEY sudah di-generate" || bad "APP_KEY kosong — jalankan php artisan key:generate"
[ "$(get db)" = "mysql" ] && ok "DB_CONNECTION=mysql" || bad "DB_CONNECTION harus mysql untuk produksi (aktual: $(get db))"
[ -n "$(get db_host)" ] && ok "DB_HOST terisi" || bad "DB_HOST kosong"
[ -n "$(get db_name)" ] && ok "DB_DATABASE terisi" || bad "DB_DATABASE kosong"
[ -n "$(get db_user)" ] && ok "DB_USERNAME terisi" || bad "DB_USERNAME kosong"
[ "$(get db_pass_set)" = "1" ] && ok "DB_PASSWORD terisi" || bad "DB_PASSWORD kosong"
[ "$(get filesystem)" = "local" ] && ok "FILESYSTEM_DISK=local (lampiran privat)" || warn "FILESYSTEM_DISK bukan local: $(get filesystem)"

for dir in storage storage/app/private bootstrap/cache; do
    if [ -w "$dir" ]; then ok "$dir writable"; else bad "$dir tidak writable"; fi
done

if [ -L public/storage ]; then
    ok "public/storage symlink ada"
else
    warn "public/storage symlink belum ada — jalankan php artisan storage:link"
fi

PENDING=$(php artisan migrate:status --pending 2>/dev/null | grep -c 'Pending' || true)
if [ "$PENDING" -eq 0 ]; then ok "tidak ada migrasi tertunda"; else bad "$PENDING migrasi belum dijalankan"; fi

echo
echo "Hasil: $PASS PASS, $FAIL FAIL, $WARN WARN"
[ "$FAIL" -eq 0 ] && exit 0 || exit 1
