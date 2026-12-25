#!/usr/bin/env bash
# Kirim kode ke StackCP. Jalankan dari root proyek: ./scripts/deploy-stackcp.sh
# Aplikasi: ~/laravel/$APLIKASI (di luar docroot) · Docroot: ~/public_html/$DOMAIN · CLI PHP: php84
# TIDAK menyentuh data produksi: .env, database/database.sqlite, storage/app (bukti transfer), public/foto/unggahan.
#
# Alur (sejak 7 Des 2026; lihat juga catatan di scripts/deploy/server.sh):
#   1. Mac: tes, build, kirim bahan ke ~/deploy-staging di server. Situs belum tersentuh sama sekali.
#   2. Mac: jalankan scripts/deploy/server.sh DI DALAM sesi SSH. Proses yang dilepas (setsid nohup) ternyata ikut
#      dimatikan StackCP saat sesi SSH tertutup, jadi skrip tidak lagi dilepas.
#   3. Kalau SSH putus di tengah jalan: sambung lagi dan jalankan ulang server.sh (idempoten) sampai 3 kali.
#   4. Kalau Mac tidak bisa menyambung lagi: perintah terjadwal `deploy:jaga` di server menaikkan situs ±10 menit
#      setelah deploy terhenti.
#   5. Setelah berhasil: cek beranda, /acara, /masuk selama ±40 detik. Ada yang bukan 200 → tampilkan ekor
#      php-error.log & laravel.log, keluar dengan kode 2.
# Tidak ada perintah hak root di mana pun: dilarang di StackCP.
set -euo pipefail
[ -f scripts/deploy/lokal.env ] || { echo "Buat scripts/deploy/lokal.env dari lokal.env.example dulu." >&2; exit 1; }
. scripts/deploy/lokal.env
: "${HOST:?}" "${DOMAIN:?}" "${APLIKASI:?}"
STAGING="deploy-staging-$APLIKASI"   # relatif terhadap home di server (jangan pakai ~ : diperluas di Mac)

# SSH StackCP kadang menolak sesaat ("Permission denied (publickey)"): ulangi perintah idempoten sampai 3 kali
ssh_ulang() {
  local i
  for i in 1 2 3; do
    ssh -o ConnectTimeout=20 "$HOST" "$@" && return 0
    [ "$i" -lt 3 ] && sleep 5
  done
  return 1
}

# Jangan mulai kalau SSH sedang bermasalah (24 Nov 2026: login berhasil tetapi perintah keluar 254)
if ! ssh_ulang 'echo siap' 2>/dev/null | grep -q siap; then
  echo "SSH ke $HOST belum bisa menjalankan perintah. Deploy DIBATALKAN, situs tidak disentuh." >&2
  exit 1
fi

php artisan test --compact
npm run build

STG=$(mktemp -d)
trap 'rm -rf "$STG"' EXIT
rsync -a --exclude-from=scripts/rsync-exclude.txt ./ "$STG/app/"
cp scripts/deploy/env.production.example "$STG/app/.env.production.example"
mkdir -p "$STG/doc"
cp -R public/build "$STG/doc/build"
cp public/favicon.svg public/logo-terratai.svg public/og-terratai.png public/.user.ini "$STG/doc/"
cp public/foto/.htaccess "$STG/doc/foto.htaccess"
sed "s/__APLIKASI__/$APLIKASI/" scripts/deploy/index.php > "$STG/doc/index.php"
cp scripts/deploy/htaccess "$STG/doc/.htaccess"
cp scripts/deploy/server.sh "$STG/server.sh"

# Composer: server StackCP pernah kehilangan composer (24 Nov 2026) → bawa composer.phar dari Mac ini bila belum ada
if ! ssh_ulang 'command -v composer >/dev/null || [ -f "$HOME/bin/composer.phar" ]'; then
  ssh_ulang 'mkdir -p "$HOME/bin"'
  scp -q "$(readlink -f "$(command -v composer)")" "$HOST:bin/composer.phar"
  echo "composer.phar dipasang di ~/bin server"
fi

echo "Kirim bahan ke ~/$STAGING (situs belum disentuh)…"
rsync -az --delete --exclude=/kunci "$STG/" "$HOST:$STAGING/"
ssh_ulang "rm -f $STAGING/log.txt"

# Cek situs setelah deploy: 8 putaran × 3 halaman selama ±40 detik (7 Des 2026 ada 500 sesaat ±14 detik setelah
# situs naik, tanpa jejak di laravel.log). Parameter acak melewati cache Cloudflare.
cek_situs() {
  local i u kode masalah=""
  echo "Cek situs setelah deploy (±40 detik)…"
  for i in $(seq 1 8); do
    for u in / /acara /masuk; do
      kode=$(curl -s -o /dev/null -m 20 -w '%{http_code}' "https://$DOMAIN${u}?cek-deploy=$RANDOM$i") || kode=000
      [ "$kode" = 200 ] || masalah="$masalah $(date '+%H:%M:%S') ${u}=${kode};"
    done
    sleep 5
  done
  if [ -z "$masalah" ]; then
    echo "Cek situs: semua 200."
    return 0
  fi
  echo "PERINGATAN: situs tidak selalu 200 setelah deploy:$masalah" >&2
  echo "--- php-error.log & laravel.log (ekor) ---" >&2
  ssh_ulang "cd ~/laravel/$APLIKASI/storage/logs"' && tail -n 20 php-error.log 2>/dev/null; ls -t laravel*.log 2>/dev/null | head -1 | xargs -r tail -n 5 | cut -c1-400' >&2 || true
  return 1
}

# Jalankan server.sh di sesi SSH. Kode keluar server.sh: 0 berhasil, 1 GAGAL (situs tetap dinaikkan), 3 deploy lain masih
# berjalan, 255 SSH putus. ServerAlive: putus terdeteksi dalam ±1 menit, bukan menggantung.
for coba in 1 2 3; do
  echo "Jalankan deploy di server (percobaan $coba)…"
  set +e
  ssh -o ConnectTimeout=20 -o ServerAliveInterval=15 -o ServerAliveCountMax=4 "$HOST" "APLIKASI=$APLIKASI DOMAIN=$DOMAIN bash $STAGING/server.sh"
  KODE=$?
  set -e
  case "$KODE" in
    0)
      if ! cek_situs; then
        echo "Deploy selesai, tetapi cek situs menemukan galat (lihat di atas)." >&2
        exit 2
      fi
      echo "Selesai. Jika isi situs berubah: purge cache Cloudflare (zona $DOMAIN)."
      exit 0 ;;
    1)
      echo "Deploy GAGAL (situs tetap dinaikkan). Lihat log di atas atau: ssh $HOST cat ~/$STAGING/log.txt" >&2
      exit 1 ;;
    3)
      echo "Deploy sebelumnya masih berjalan di server; tunggu 20 detik…" >&2
      sleep 20 ;;
    *)
      echo "SSH putus (kode $KODE). Sambung lagi dan ulangi deploy (aman diulang)…" >&2
      sleep 10 ;;
  esac
done

echo "Deploy tidak selesai setelah 3 percobaan. Coba naikkan situs langsung…" >&2
ssh_ulang "cd ~/laravel/$APLIKASI && php84 artisan up && rm -f storage/framework/deploy-berjalan" \
  || echo "Gagal menyambung. deploy:jaga di server akan menaikkan situs ±10 menit setelah deploy terhenti." >&2
exit 1
