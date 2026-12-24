#!/usr/bin/env bash
# Menjalankan situs di komputer sendiri untuk dicek: http://127.0.0.1:8130
#
#   ./scripts/jalankan-lokal.sh              # pakai database yang ada
#   ./scripts/jalankan-lokal.sh --data-baru  # kosongkan database lalu isi data contoh FIKTIF
#
# Mencetak tautan masuk sekali pakai (24 jam) untuk 4 akun contoh, menjalankan penjadwal
# (kedaluwarsa tagihan, daftar tunggu, pengingat), lalu server. Hentikan dengan Ctrl+C.
set -euo pipefail
cd "$(dirname "$0")/.."
PORT="${PORT:-8130}"

[ -f .env ] || { cp .env.example .env; php artisan key:generate; }
[ -d vendor ] || COMPOSER_ALLOW_SUPERUSER=1 composer install   # cegah Composer memanggil sudo -K
[ -d node_modules ] || npm install --ignore-scripts
[ -f database/database.sqlite ] || touch database/database.sqlite

if [ "${1:-}" = "--data-baru" ]; then
    php artisan migrate:fresh --force
    php artisan db:seed --class=DemoSeeder --force
else
    php artisan migrate --force
fi
npm run build >/dev/null
php artisan optimize:clear >/dev/null

echo
echo "Situs: http://127.0.0.1:${PORT}"
echo "Tautan masuk (sekali pakai, berlaku 24 jam). Buat lagi: php artisan masuk:tautan <email> --menit=1440"
for peran in superadmin admin pengurus anggota; do
    printf '  %-11s ' "$peran"
    php artisan masuk:tautan "${peran}@contoh.test" --menit=1440 2>/dev/null | head -1 || echo "(akun belum ada, jalankan dengan --data-baru)"
done
echo "Email terkirim dicatat di storage/logs/laravel.log (MAIL_MAILER=log)."
echo

php artisan schedule:work >storage/logs/jadwal.log 2>&1 &
JADWAL=$!
trap 'kill $JADWAL 2>/dev/null' EXIT
# Server PHP bawaan langsung (bukan `artisan serve`) agar batas unggah sama dengan produksi (public/.user.ini)
# server.php Laravel memakai getcwd() sebagai folder public, jadi jalankan dari dalam public/
cd public
PHP_CLI_SERVER_WORKERS=4 php -d upload_max_filesize=12M -d post_max_size=14M -d memory_limit=256M \
    -S "127.0.0.1:${PORT}" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
