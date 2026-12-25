<p align="center">
  <img src="public/logo-terratai.svg" alt="Logo Terratai" width="96">
</p>

<h1 align="center">Terratai: Komunitas AI Indonesia</h1>

<p align="center">
  <strong>Bahasa Indonesia</strong> · <a href="README.en.md">English</a> · <a href="README.zh-CN.md">简体中文</a>
</p>

<p align="center">
  Komunitas belajar AI (kecerdasan buatan) yang berpusat di Purwokerto, Banyumas, dan terbuka untuk siapa saja di Indonesia.<br>
  <a href="https://terratai.ai.id"><strong>terratai.ai.id</strong></a> ·
  <a href="https://terratai.ai.id/masuk">Gabung gratis</a> ·
  <a href="https://terratai.ai.id/acara">Acara</a> ·
  <a href="CONTRIBUTING.md">Ikut berkontribusi</a>
</p>

Repo ini berisi kode situs Terratai: halaman publik, portal anggota, dan panel pengurus. Situsnya dipakai sehari-hari oleh komunitas, dan siapa pun boleh ikut memperbaikinya.

## Kenalan dengan Terratai

Terratai, dulu bernama Komunitas AI Purwokerto, adalah tempat belajar AI bareng untuk pemula sampai yang sudah mahir. Kami belajar memakai ChatGPT dan alat AI lain untuk kerja, usaha, sekolah, dan berkarya. Kamu tidak perlu bisa coding, dan keanggotaannya gratis.

Sebagai anggota, kamu bisa:

- ikut acara komunitas, dengan tema yang diambil dari minat anggota;
- menampilkan karya dan tulisanmu di situs;
- melihat contoh pemakaian AI untuk [UMKM](https://terratai.ai.id/use-case/umkm) dan [sekolah](https://terratai.ai.id/use-case/sekolah);
- mengajukan [chapter](https://terratai.ai.id/chapter) di daerahmu.

**[Gabung di terratai.ai.id](https://terratai.ai.id/masuk)** dengan akun Google, lalu isi survei minat supaya kami tahu apa yang ingin kamu pelajari. Sekolah, usaha, atau lembaga yang ingin bekerja sama bisa mengisi [form kemitraan](https://terratai.ai.id/kemitraan).

## Pertanyaan yang sering muncul

**Apakah ada komunitas AI di Indonesia untuk pemula?** Ada. Terratai terbuka untuk pemula, termasuk yang belum pernah memakai AI.

**Apakah harus tinggal di Purwokerto atau Banyumas?** Tidak. Pusatnya di sana, tetapi anggotanya boleh dari daerah mana saja.

**Bagaimana kalau di kotaku belum ada komunitas AI?** Ajukan [chapter Terratai](https://terratai.ai.id/chapter) untuk kabupaten atau kotamu.

**Apakah berbayar?** Keanggotaannya gratis. Sebagian acara bisa berbayar, dan biayanya tertulis di halaman acara.

## Ikut berkontribusi

Kontribusi terbuka untuk umum, termasuk kalau ini pull request pertamamu. Tidak harus kode:

- **Lapor masalah:** ada halaman yang rusak atau membingungkan? [Buka issue](https://github.com/edorabmadhani/terratai-website/issues/new).
- **Usul fitur:** ceritakan kebutuhannya lewat issue sebelum mulai menulis kode.
- **Perbaiki teks:** salah ketik, kalimat yang kurang jelas, atau dokumentasi.
- **Tulis kode:** perbaikan bug, aksesibilitas, tampilan di HP, atau tes.

Cara menjalankan proyek, aturan kode, dan langkah pull request ada di [CONTRIBUTING.md](CONTRIBUTING.md).

## Fitur situs

- **Publik:** beranda dengan peta sebaran anggota, program, acara, use case (UMKM dan sekolah), chapter, karya, blog, direktori anggota, dan cek keaslian sertifikat.
- **Anggota:** masuk dengan Google, survei minat, daftar acara gratis atau berbayar, sertifikat PDF, kirim karya dan tulisan, voting, dan pengajuan chapter.
- **Pengurus:** acara dan presensi, pembayaran manual, moderasi, kepengurusan dengan hak per jabatan, lomba, email ke anggota, dan log audit.
- **API dan MCP:** aksi panel lewat REST dan MCP dengan izin per token. Lihat [docs/API-MCP.md](docs/API-MCP.md).

## Teknologi

Laravel 13, PHP 8.4, Blade, Tailwind CSS 4, dan Vite. Database: SQLite di komputer lokal, MariaDB di situs yang tayang.

## Menjalankan di komputer sendiri

Butuh PHP 8.4 (dengan GD), Composer, dan Node.js.

```bash
./scripts/jalankan-lokal.sh --data-baru
```

Skrip ini memasang dependensi, mengisi data contoh fiktif, mencetak tautan masuk untuk empat akun contoh, lalu membuka situs di http://127.0.0.1:8130. Tanpa `--data-baru`, database yang ada tetap dipakai.

## Deploy

Salin `scripts/deploy/lokal.env.example` menjadi `scripts/deploy/lokal.env`, isi alias SSH, domain, dan nama aplikasi, lalu jalankan `./scripts/deploy-stackcp.sh`. Skripnya ditulis untuk hosting StackCP. File `.env`, database, dan unggahan di server tidak ditimpa.

Setelah deploy pertama:

1. Isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env` server.
2. Jalankan `php artisan db:seed --class=ProgramSeeder --force`.
3. Pasang cron tiap menit untuk `php artisan schedule:run`.
4. Matikan "sembunyikan dari Google" di Pengaturan saat situs siap dibuka.

Jangan simpan ekspor anggota, kunci API, atau `.env` di repo ini.

## Riwayat perubahan

Lihat [CHANGELOG.md](CHANGELOG.md).

## Lisensi

Kode situs ini memakai [lisensi MIT](LICENSE). Nama dan logo Terratai tidak termasuk dalam lisensi itu. Kalau kamu memakai kode ini untuk komunitasmu sendiri, ganti nama dan logonya.
