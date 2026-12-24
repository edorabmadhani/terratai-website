<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Isi SVG ikon dari resources/ikon/ (disalin dari npm oleh scripts/salin-ikon.mjs).
 * lucide/ = ikon garis, merek/ = logo isi penuh (tautan ke akun komunitas sendiri & tombol bagikan).
 */
class Ikon
{
    /** @var array<string, array{isi: string, merek: bool}> */
    private static array $memo = [];

    /** @return array{isi: string, merek: bool} */
    public static function ambil(string $nama): array
    {
        if (isset(self::$memo[$nama])) {
            return self::$memo[$nama];
        }
        if (! preg_match('/^[a-z0-9-]+$/', $nama)) {
            throw new InvalidArgumentException("Nama ikon tidak valid: {$nama}");
        }
        foreach (['lucide' => false, 'merek' => true] as $folder => $merek) {
            $berkas = resource_path("ikon/{$folder}/{$nama}.svg");
            if (is_file($berkas)) {
                return self::$memo[$nama] = ['isi' => trim((string) file_get_contents($berkas)), 'merek' => $merek];
            }
        }

        throw new InvalidArgumentException("Ikon tidak ada: {$nama}. Tambahkan di scripts/salin-ikon.mjs lalu jalankan ulang.");
    }
}
