<?php

namespace Tests\Feature;

use App\Models\Acara;
use App\Models\MinatAnggota;
use App\Models\User;

trait BantuUji
{
    protected function anggota(string $peran = User::ANGGOTA, array $atribut = []): User
    {
        $u = User::factory()->lengkap()->create($atribut);
        $u->forceFill(['peran' => $peran])->save();
        MinatAnggota::create(['user_id' => $u->id, 'kategori' => 'konten-medsos', 'level' => 'pemula', 'prioritas' => true]);

        return $u;
    }

    protected function acara(array $atribut = []): Acara
    {
        return Acara::factory()->create($atribut);
    }

    /** Isian survei profil yang valid. */
    protected function isianProfil(array $timpa = []): array
    {
        return array_replace([
            'nama' => 'Rina Kartika',
            'nama_sertifikat' => 'Rina Kartika, S.Kom.',
            'wa' => '0812 3456 7890',
            'instagram' => 'https://instagram.com/Rina.K/',
            'provinsi' => '33',
            'kabupaten' => '33.02',
            'kecamatan' => '33.02.27',
            'rentang_usia' => '25-34',
            'profesi' => 'Pelaku UMKM / pengusaha',
            'bio' => 'Jualan kopi.',
            'minat' => ['konten-medsos' => 'pemula', 'bisnis-umkm' => 'menengah'] + array_fill_keys(['produktivitas', 'desain-gambar', 'video-audio', 'coding-aplikasi', 'otomasi-agent', 'pendidikan', 'karier-freelance', 'teknis-riset', 'etika-hukum', 'sehari-hari'], 'tidak'),
            'prioritas' => ['konten-medsos'],
            'tools' => ['ChatGPT', 'Canva AI'],
            'harapan' => 'Belajar bikin konten lebih cepat.',
            'format_meetup' => 'offline',
            'hari' => ['Sabtu'],
            'waktu' => ['Pagi (08.00-11.00)'],
            'bersedia_pemateri' => 'mungkin',
            'bersedia_pengurus' => 'belum',
            'tampil_di_direktori' => '1',
            'setuju_privasi' => '1',
        ], $timpa);
    }
}
