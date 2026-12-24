# Terratai: situs dan portal anggota

Situs Terratai, komunitas belajar AI yang berpusat di Banyumas, Jawa Tengah. Satu aplikasi untuk halaman publik, portal anggota, dan panel pengurus.

## Fitur

- **Publik:** beranda dengan peta sebaran anggota, program, acara, use case (UMKM dan sekolah), chapter, karya, blog, direktori anggota, dan cek keaslian sertifikat.
- **Anggota:** masuk dengan Google, survei minat, daftar acara gratis atau berbayar, sertifikat PDF, kirim karya dan tulisan, voting, dan pengajuan chapter.
- **Pengurus:** acara dan presensi, pembayaran manual, moderasi, kepengurusan dengan hak per jabatan, lomba, email ke anggota, dan log audit.
- **API dan MCP:** aksi panel lewat REST dan MCP dengan izin per token. Lihat [docs/API-MCP.md](docs/API-MCP.md).

## Teknologi

Laravel 13, PHP 8.4, SQLite, Blade, Tailwind CSS 4, dan Vite.

## Menjalankan di komputer sendiri

Butuh PHP 8.4 (dengan GD), Composer, dan Node.js.

```bash
./scripts/jalankan-lokal.sh --data-baru
```

Skrip ini memasang dependensi, mengisi data contoh fiktif, mencetak tautan masuk untuk empat akun contoh, lalu membuka situs di http://127.0.0.1:8130. Tanpa `--data-baru`, database yang ada tetap dipakai.

## Tes

```bash
php artisan test
./vendor/bin/pint --test
```

## Deploy

Salin `scripts/deploy/lokal.env.example` menjadi `scripts/deploy/lokal.env`, isi alias SSH, domain, dan nama aplikasi, lalu jalankan `./scripts/deploy-stackcp.sh`. Skripnya ditulis untuk hosting StackCP. File `.env`, database, dan unggahan di server tidak ditimpa.

Setelah deploy pertama:

1. Isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env` server.
2. Jalankan `php artisan db:seed --class=ProgramSeeder --force`.
3. Pasang cron tiap menit untuk `php artisan schedule:run`.
4. Matikan "sembunyikan dari Google" di Pengaturan saat situs siap dibuka.

Jangan simpan ekspor anggota, kunci API, atau `.env` di repo ini.
