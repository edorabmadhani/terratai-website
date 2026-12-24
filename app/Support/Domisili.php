<?php

namespace App\Support;

/**
 * Area peta sebaran beranda (Banyumas Raya). Kolom users.domisili DITURUNKAN dari kode_wilayah saat disimpan
 * (lihat User::booted); data lama tanpa kecamatan tetap memakai nilai survei lamanya.
 * Posisi dihitung dari koordinat asli dalam kotak bujur 108,9–109,8 dan lintang -7,3 sampai -7,8,
 * lalu ditulis sebagai kelas Tailwind literal (CSP melarang style inline, jadi tidak bisa dinamis).
 */
class Domisili
{
    public const LAINNYA = 'Lainnya';

    /** Kabupaten Banyumas Raya → area peta (empat kecamatan Purwokerto dipisah, lihat Wilayah::PURWOKERTO). */
    public const AREA_KABUPATEN = [
        '33.02' => 'Banyumas (luar Purwokerto)',
        '33.03' => 'Purbalingga',
        '33.01' => 'Cilacap',
        '33.04' => 'Banjarnegara',
        '33.05' => 'Kebumen',
    ];

    /** Pilihan survei lama → kode kabupaten (impor Google Form). */
    public const KODE_LAMA = [
        'Purwokerto' => '33.02',
        'Banyumas (luar Purwokerto)' => '33.02',
        'Purbalingga' => '33.03',
        'Cilacap' => '33.01',
        'Banjarnegara' => '33.04',
        'Kebumen' => '33.05',
    ];

    public static function dariKode(string $kodeKecamatan): string
    {
        if (in_array($kodeKecamatan, Wilayah::PURWOKERTO, true)) {
            return 'Purwokerto';
        }

        return self::AREA_KABUPATEN[substr($kodeKecamatan, 0, 5)] ?? self::LAINNYA;
    }

    /** @return array<string, array{posisi: string|null}> */
    public static function semua(): array
    {
        return [
            'Purwokerto' => ['posisi' => 'left-[38%] top-[24%]'],
            'Banyumas (luar Purwokerto)' => ['posisi' => 'left-[31%] top-[44%]'],
            'Purbalingga' => ['posisi' => 'left-[52%] top-[17%]'],
            'Cilacap' => ['posisi' => 'left-[12%] top-[82%]'],
            'Banjarnegara' => ['posisi' => 'left-[87%] top-[20%]'],
            'Kebumen' => ['posisi' => 'left-[82%] top-[72%]'],
            self::LAINNYA => ['posisi' => null],
        ];
    }

    /** @return list<string> */
    public static function pilihan(): array
    {
        return array_keys(self::semua());
    }

    /** Nama pendek untuk label peta. */
    public static function singkat(string $nama): string
    {
        return $nama === 'Banyumas (luar Purwokerto)' ? 'Banyumas' : $nama;
    }
}
