<?php

namespace App\Support;

/**
 * Kategori minat: 12 dari survei komunitas (docs/buat-form-survei-komunitas-ai.gs) + Jaringan & Keamanan Siber (18 Nov 2026).
 * Satu-satunya daftar kategori: dipakai form profil, grafik beranda, saringan direktori, dan blog.
 * Slug jangan diubah setelah ada data (tersimpan di minat_anggota.kategori, acara.kategori).
 */
class Minat
{
    public const LEVEL = ['pemula' => 'Pemula', 'menengah' => 'Menengah', 'lanjut' => 'Lanjut'];

    /** Kategori yang tidak ada di Google Form lama: akun impor yang belum konfirmasi tidak pernah ditanya. */
    public const TIDAK_DI_FORM_LAMA = ['jaringan-keamanan'];

    /** @return array<string, array{label: string, singkat: string, ikon: string}> */
    public static function semua(): array
    {
        return [
            'produktivitas' => ['label' => 'Produktivitas & Kerja Kantor', 'singkat' => 'Produktivitas', 'ikon' => 'briefcase'],
            'bisnis-umkm' => ['label' => 'Bisnis & UMKM', 'singkat' => 'Bisnis', 'ikon' => 'store'],
            'konten-medsos' => ['label' => 'Konten & Media Sosial', 'singkat' => 'Konten', 'ikon' => 'megaphone'],
            'desain-gambar' => ['label' => 'Desain & Gambar AI', 'singkat' => 'Desain', 'ikon' => 'palette'],
            'video-audio' => ['label' => 'Video & Audio AI', 'singkat' => 'Video', 'ikon' => 'clapperboard'],
            'coding-aplikasi' => ['label' => 'Coding & Bikin Aplikasi', 'singkat' => 'Coding', 'ikon' => 'code'],
            'otomasi-agent' => ['label' => 'Otomasi & AI Agent', 'singkat' => 'Otomasi', 'ikon' => 'workflow'],
            'pendidikan' => ['label' => 'Pendidikan & Belajar', 'singkat' => 'Pendidikan', 'ikon' => 'graduation-cap'],
            'karier-freelance' => ['label' => 'Karier & Freelance', 'singkat' => 'Karier', 'ikon' => 'laptop'],
            'teknis-riset' => ['label' => 'Teknis & Riset AI', 'singkat' => 'Riset', 'ikon' => 'cpu'],
            'jaringan-keamanan' => ['label' => 'Jaringan & Keamanan Siber', 'singkat' => 'Keamanan', 'ikon' => 'network'],
            'etika-hukum' => ['label' => 'Etika, Hukum & Dampak AI', 'singkat' => 'Etika', 'ikon' => 'scale'],
            'sehari-hari' => ['label' => 'Kehidupan Sehari-hari', 'singkat' => 'Sehari-hari', 'ikon' => 'coffee'],
        ];
    }

    /** @return list<string> */
    public static function slug(): array
    {
        return array_keys(self::semua());
    }

    public static function label(?string $slug): string
    {
        return self::semua()[$slug]['label'] ?? '';
    }
}
