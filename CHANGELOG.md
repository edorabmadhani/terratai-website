# Changelog

Perubahan penting pada situs Terratai, yang terbaru di atas. Situs ini diperbarui bertahap tanpa nomor versi, jadi catatannya dikelompokkan per tanggal. Susunannya mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/).

## 2026-12-27

### Ditambahkan

- API untuk memeriksa apakah sebuah email sudah menjadi anggota, dengan izin token tersendiri yang tidak membuka data lain.
- Dokumentasi API itu di `docs.terratai.ai.id`, yang tidak ditampilkan di mesin pencari.

### Diubah

- Logo di seluruh situs, ikon tab, dan gambar berbagi kini memakai berkas vektor asli pemenang sayembara, termasuk huruf pada tulisan "Terratai".
- Subdomain yang tidak dipakai dialihkan ke domain utama.

## 2026-12-25

### Ditambahkan

- Gambar bawaan saat tautan dibagikan, untuk halaman yang tidak punya foto sendiri.
- Judul dan deskripsi sendiri untuk tiap kategori blog dan karya.
- Logo dan nama lama komunitas di data terstruktur untuk mesin pencari.
- Halaman Program, Chapter, Use Case, Pengurus, dan Tentang Kami di ringkasan untuk asisten AI (`llms.txt`).

### Diubah

- Situs yang tayang kini memakai MariaDB. Pengembangan lokal tetap memakai SQLite.

### Diperbaiki

- Logo tidak lagi tertabrak tombol tema di layar yang sangat sempit.
- Tautan di footer lebih mudah diketuk di HP, dan daftar pengurus di beranda versi HP lebih ringkas.
- Tanggal perubahan profil di sitemap ikut berubah setiap kali anggota masuk.
- Halaman kategori yang masih kosong tidak lagi ditawarkan ke mesin pencari.
- Alamat dengan `www` dialihkan ke alamat tanpa `www`.
- Alamat foto profil Google yang sangat panjang kini muat di MySQL/MariaDB.
- Perintah pindah database membandingkan tanggal dengan benar, dan pesan galatnya tidak lagi memuat isi data.

## 2026-12-24

Rilis pertama situs Terratai, penerus portal Komunitas AI Purwokerto.

### Ditambahkan

- Tampilan baru dengan logo Terratai, tema terang dan gelap, serta peta sebaran anggota di beranda.
- Halaman Program, Chapter, Use Case (UMKM dan sekolah), dan Tentang Kami.
- Pengajuan chapter oleh anggota, dan panel pengurus untuk meninjaunya.
- Logo Terratai sebagai gambar bawaan untuk tulisan blog tanpa foto sampul.
- README dalam Bahasa Indonesia, Inggris, dan Mandarin, panduan kontribusi, dan changelog ini.
- Lisensi MIT untuk kode situs. Nama dan logo Terratai tidak termasuk.

### Dihapus

- Deretan angka jumlah anggota, kabupaten/kota, dan acara di beranda.

### Diperbaiki

- Logo tidak tampil di server karena berkasnya tidak ikut terkirim saat deploy.

### Keamanan

- Memperbarui Laravel, Symfony, Guzzle, phpseclib, dan pustaka PHP lain yang punya celah keamanan yang sudah diketahui.
