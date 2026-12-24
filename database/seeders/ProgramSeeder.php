<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Seeder;

/**
 * Empat program awal, status "segera" sampai pengurus menandainya berjalan di panel. Aman di produksi:
 * hanya mengisi bila tabel program masih kosong (termasuk yang pernah dihapus).
 * Jalankan: php artisan db:seed --class=ProgramSeeder --force
 */
class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        if (Program::withTrashed()->exists()) {
            return;
        }
        $awal = [
            ['terratai-meetup', 'Terratai Meetup', 'Ketemu langsung, membahas satu tema, lalu praktik bareng. Temanya diambil dari minat anggota.', 'Semua orang', 'Pertemuan rutin, satu tema', 'Kenalan dan ilmu baru', 'users', 'acara'],
            ['terratai-akademi', 'Terratai Akademi', 'Kelas berseri untuk belajar AI bertahap, dari pemula sampai lanjut.', 'Pemula sampai lanjut', 'Kelas berseri per level', 'Sertifikat', 'graduation-cap', 'acara'],
            ['terratai-ngoprek', 'Terratai Ngoprek', 'Bawa laptop dan kerjakan satu proyek AI bareng sampai jadi.', 'Yang mau praktik', 'Mengerjakan satu proyek bersama', 'Karya yang tampil di situs', 'laptop', 'acara'],
            ['terratai-goes-to', 'Terratai Goes To', 'Tim Terratai datang ke sekolah atau kelompok UMKM untuk melatih langsung di tempat.', 'UMKM dan sekolah', 'Pelatihan di tempat kalian', 'Peserta bisa memakai AI untuk pekerjaannya', 'school', 'kemitraan'],
        ];
        foreach ($awal as $i => [$slug, $nama, $ringkasan, $untuk, $bentuk, $hasil, $ikon, $ajakan]) {
            $p = new Program(['nama' => $nama, 'ringkasan' => $ringkasan, 'untuk_siapa' => $untuk, 'bentuk' => $bentuk, 'hasil' => $hasil, 'ikon' => $ikon, 'ajakan' => $ajakan, 'status' => 'segera', 'urutan' => $i + 1]);
            $p->slug = $slug;
            $p->save();
        }
    }
}
