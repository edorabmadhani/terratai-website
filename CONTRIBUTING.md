# Berkontribusi ke situs Terratai

Terima kasih sudah mau membantu. Panduan ini berlaku untuk laporan masalah, usulan, dan pull request.

## Lapor masalah atau usul fitur

Buka [issue](https://github.com/edorabmadhani/terratai-website/issues) dan sertakan:

- halaman atau fitur yang dimaksud;
- apa yang terjadi, dan apa yang seharusnya terjadi;
- perangkat dan peramban yang dipakai, kalau masalahnya soal tampilan.

Tutupi nama, email, dan nomor HP orang lain di tangkapan layar.

**Menemukan celah keamanan?** Jangan buka issue, karena semua orang bisa membacanya. Kirim ke help@terratai.ai.id.

## Menjalankan proyek

Butuh PHP 8.4 (dengan GD), Composer, dan Node.js.

```bash
git clone https://github.com/edorabmadhani/terratai-website.git
cd terratai-website
./scripts/jalankan-lokal.sh --data-baru
```

Situs terbuka di http://127.0.0.1:8130 dengan data contoh fiktif. Skrip mencetak tautan masuk untuk akun superadmin, admin, pengurus, dan anggota, jadi kamu tidak perlu menyiapkan login Google.

`--data-baru` mengosongkan database lokal. Jalankan tanpa opsi itu kalau datanya ingin dipertahankan.

## Mengirim pull request

1. Untuk perubahan besar, buka issue dulu supaya arahnya disepakati.
2. Fork repo ini, lalu buat branch dari `main`.
3. Kerjakan satu hal per pull request.
4. Tambahkan tes untuk perilaku baru atau bug yang diperbaiki.
5. Pastikan dua perintah ini lolos:

   ```bash
   php artisan test
   ./vendor/bin/pint --test
   ```

6. Kalau perubahannya terasa oleh pengguna, tambahkan satu baris di [CHANGELOG.md](CHANGELOG.md).
7. Buka pull request. Jelaskan apa yang berubah dan alasannya, dan lampirkan tangkapan layar kalau tampilannya berubah.

Format pesan commit: `<jenis>: <deskripsi>`, misalnya `fix: tombol daftar tertutup menu di HP`. Jenis yang dipakai: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`.

## Aturan kode

- **Bahasa:** teks antarmuka, komentar, dan nama domain memakai Bahasa Indonesia.
- **Hak akses:** hanya lewat Gate di `AppServiceProvider`. Jangan memeriksa peran langsung di view atau controller.
- **Status:** pendaftaran, pembayaran, chapter, dan jabatan hanya diubah lewat kelas di `app/Services`.
- **CSP:** tidak boleh ada `style="…"`, `onclick="…"`, skrip inline, atau aset dari CDN.
- **Unggahan gambar:** selalu lewat `App\Services\PemrosesFoto`.
- **Data pribadi:** email, nomor WA, dan usia anggota tidak boleh tampil di halaman publik.
- **Tampilan:** cek tema terang dan gelap, layar HP, dan navigasi dengan keyboard.
- **Rute:** jangan memakai closure di `routes/`, supaya `route:cache` tetap jalan.

## Yang tidak boleh masuk repo

`.env`, kunci API, database, ekspor anggota, dan data pribadi siapa pun. Untuk contoh dan tes, pakai data fiktif.

## Lisensi kontribusi

Dengan mengirim pull request, kamu setuju kontribusimu dirilis dengan [lisensi MIT](LICENSE) yang sama dengan proyek ini.
