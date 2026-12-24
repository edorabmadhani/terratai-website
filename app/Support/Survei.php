<?php

namespace App\Support;

/**
 * Pilihan jawaban survei profil (sama dengan docs/buat-form-survei-komunitas-ai.gs).
 * Kategori minat ada di App\Support\Minat, domisili di App\Support\Domisili.
 */
class Survei
{
    public const VERSI_PRIVASI = '2026-11';

    public const DI_BAWAH_18 = 'Di bawah 18';

    public const USIA = [self::DI_BAWAH_18, '18-24', '25-34', '35-44', '45 ke atas'];

    public const PROFESI = [
        'Pelajar', 'Mahasiswa', 'Karyawan swasta', 'ASN / pegawai pemerintah', 'Pelaku UMKM / pengusaha',
        'Freelancer / kreator konten', 'Guru / dosen', 'Developer / IT', 'Ibu rumah tangga', 'Lainnya',
    ];

    public const TOOLS = [
        'ChatGPT', 'Claude', 'Gemini', 'Meta AI (WA/IG)', 'Copilot', 'Canva AI', 'Midjourney / generator gambar lain',
        'CapCut AI', 'Generator video AI', 'n8n / Make / Zapier', 'Belum pernah pakai',
    ];

    public const FORMAT = ['offline' => 'Offline (tatap muka)', 'online' => 'Online (Zoom/Meet)', 'keduanya' => 'Dua-duanya oke'];

    public const HARI = ['Senin-Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public const WAKTU = ['Pagi (08.00-11.00)', 'Siang (13.00-15.00)', 'Sore (15.30-17.30)', 'Malam (19.00-21.00)'];

    public const KESEDIAAN_PEMATERI = ['ya' => 'Ya, bersedia', 'mungkin' => 'Mungkin, kalau topiknya pas', 'belum' => 'Belum dulu'];

    public const KESEDIAAN_PENGURUS = ['ya' => 'Ya, bersedia', 'mungkin' => 'Mungkin, kalau tugasnya cocok', 'belum' => 'Belum dulu'];

    /** 0812…, +62812…, 62812… → 62812… */
    public static function normalWa(string $wa): string
    {
        $angka = preg_replace('/\D/', '', $wa);

        return str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka;
    }

    /** @namakamu, instagram.com/namakamu, https://www.instagram.com/namakamu/?x → namakamu */
    public static function normalInstagram(?string $ig): ?string
    {
        $ig = trim((string) $ig);
        if ($ig === '') {
            return null;
        }
        if (preg_match('#instagram\.com/([A-Za-z0-9._]{1,30})#i', $ig, $m)) {
            return strtolower($m[1]);
        }

        return strtolower(ltrim($ig, '@'));
    }
}
