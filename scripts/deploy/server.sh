#!/usr/bin/env bash
# Dijalankan DI SERVER oleh scripts/deploy-stackcp.sh, di dalam sesi SSH (bukan terlepas).
#
# Pelajaran 7 Des 2026: StackCP menaruh tiap sesi SSH di cgroup session-*.scope. Proses yang dilepas dengan
# `setsid nohup` IKUT DIMATIKAN (SIGKILL, trap tidak jalan) begitu sesi SSH ditutup. Deploy lama melepas skrip ini
# lalu menutup SSH, sehingga skrip mati di tengah jalan dan situs tertahan di mode perawatan ±10 menit.
# systemd-run --user, crontab, at, dan screen/tmux tidak tersedia, jadi tidak ada cara melepas proses dari SSH.
#
# Karena itu:
#   1. Semua yang lambat (composer) dikerjakan di folder staging SEBELUM situs diturunkan.
#   2. Jendela mode perawatan hanya berisi salin berkas + migrasi + cache (±30 dtk).
#   3. Skrip ini idempoten: kalau SSH putus, deploy-stackcp.sh menyambung lagi dan menjalankannya ulang.
#   4. Penanda storage/framework/deploy-berjalan: kalau Mac juga tidak bisa menyambung lagi, perintah terjadwal
#      `deploy:jaga` (cron schedule:run tiap menit) menaikkan situs bila penanda berumur > 10 menit.
set -uo pipefail
: "${APLIKASI:?}" "${DOMAIN:?}"
APP="$HOME/laravel/$APLIKASI"
DOC="$HOME/public_html/$DOMAIN"
STG="$HOME/deploy-staging-$APLIKASI"
PENANDA="$APP/storage/framework/deploy-berjalan"

exec > >(tee -a "$STG/log.txt") 2>&1

langkah() { echo "[$(date '+%H:%M:%S')] $*"; }

# Satu deploy dalam satu waktu (mis. sambungan lama belum benar-benar mati saat Mac menjalankan ulang)
exec 9>"$STG/kunci"
if ! flock -n 9; then langkah "SIBUK: deploy lain masih berjalan"; exit 3; fi

TURUN=0
gagal() { langkah "GAGAL: $1"; exit 1; }
akhir() {
  if [ "$TURUN" = 1 ]; then
    (cd "$APP" && php84 artisan up -q) || true
    rm -f "$PENANDA"
  fi
  langkah "server: AKHIR (situs naik)"
}
trap akhir EXIT

KOMPOSER=$(command -v composer || echo "$HOME/bin/composer.phar")

# ---- Tahap 1: situs belum disentuh ----
langkah "composer (di staging)"
# --no-scripts: package:discover dijalankan nanti di folder aplikasi (butuh .env produksi)
# COMPOSER_ALLOW_SUPERUSER=1: cegah Composer memanggil `sudo -K` (dilarang di server; bukan memberi hak root)
(cd "$STG/app" && COMPOSER_ALLOW_SUPERUSER=1 php84 "$KOMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-scripts -q) \
  || gagal "composer install"

mkdir -p "$APP" "$DOC/foto/unggahan"
cd "$APP" || gagal "masuk folder aplikasi"

# ---- Tahap 2: mode perawatan (sesingkat mungkin) ----
if [ -f artisan ] && [ -d vendor ]; then
  mkdir -p storage/framework && touch "$PENANDA"
  TURUN=1
  php84 artisan down --retry=15 -q || true
fi

langkah "salin kode & aset"
rsync -a --exclude=/.env --exclude=/vendor/ "$STG/app/" "$APP/" || gagal "salin kode"
rsync -a --delete "$STG/app/vendor/" "$APP/vendor/" || gagal "salin vendor"
# Aset publik (foto/unggahan = data produksi: jangan ditimpa/dihapus)
rsync -a --delete "$STG/doc/build" "$DOC/" || gagal "salin aset build"
cp "$STG/doc/favicon.svg" "$STG/doc/logo-terratai.svg" "$STG/doc/og-terratai.png" "$STG/doc/index.php" "$STG/doc/.htaccess" "$DOC/" || gagal "salin berkas docroot"
# Galat PHP di luar Laravel (fatal sebelum aplikasi jalan) dicatat ke berkas privat, bukan hilang di log server.
# Jalurnya absolut dan khusus server, jadi ditambahkan di sini, bukan di public/.user.ini repo.
# Berlaku setelah user_ini.cache_ttl (±5 menit).
{ cat "$STG/doc/.user.ini"; printf '\n; Ditambahkan scripts/deploy/server.sh\nlog_errors = On\nerror_log = %s\n' "$APP/storage/logs/php-error.log"; } \
  > "$DOC/.user.ini" || gagal "tulis .user.ini"
cp "$STG/doc/foto.htaccess" "$DOC/foto/.htaccess" || gagal "salin .htaccess foto"

# Deploy pertama: siapkan .env, database, folder storage
if [ ! -f .env ]; then cp .env.production.example .env; chmod 600 .env; sed -i "s#__HOME__#$HOME#g; s#__APLIKASI__#$APLIKASI#g; s#__DOMAIN__#$DOMAIN#g" .env; langkah ".env dibuat dari contoh"; fi
mkdir -p database storage/app/private/bukti storage/app/private/lomba storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
[ -f database/database.sqlite ] || touch database/database.sqlite

langkah "cache & migrasi"
rm -f bootstrap/cache/*.php storage/framework/views/*.php
php84 artisan package:discover -q || gagal "package:discover"
grep -q '^APP_KEY=base64' .env || php84 artisan key:generate --force -q
php84 artisan migrate --force || gagal "migrate"
php84 artisan config:cache -q || gagal "config:cache"
php84 artisan route:cache -q || gagal "route:cache"
php84 artisan view:cache -q || gagal "view:cache"

# Izin: data hanya untuk akun pemilik (PHP berjalan sebagai akun yang sama)
chmod 600 .env database/database.sqlite* 2>/dev/null || true
chmod 700 storage/app/private storage/app/private/* storage/framework/sessions storage/logs 2>/dev/null || true
# Folder database (berkas -wal/-shm SQLite lahir 644) & cache (berisi pengaturan, mis. tautan grup WA) hanya untuk pemilik
chmod 700 database storage/framework/cache 2>/dev/null || true

# opcache server memeriksa ulang berkas tiap 10 detik (revalidate_freq=10): tahan mode perawatan sampai semua
# proses PHP memakai berkas baru, agar tidak ada 500 sesaat dari kode lama yang memanggil kelas yang sudah dihapus
sleep 15
langkah "server: selesai"
